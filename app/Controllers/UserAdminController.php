<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Config\Database;
use App\Models\UserModel;
use PDO;
use PDOException;

/**
 * UserAdminController : gestion des comptes utilisateurs par l'administrateur (backoffice).
 * CRUD complet : consulter (liste + recherche + filtre + détails), créer, modifier, supprimer.
 *
 * Règles métier et sécurité :
 * - Toutes les actions exigent le rôle admin (re-vérifié en base, AdminTrait::requireAdmin).
 * - Seuls les comptes de rôle "user" sont gérés ici : un compte administrateur
 *   ne peut jamais être modifié ou supprimé depuis cette page.
 * - adminBus (admin_scope = 'bus') ne gère que les comptes liés au Bus
 *   (voyageurs et chauffeurs de bus) ; le super admin gère tous les types de compte.
 * - Requêtes préparées uniquement (injection SQL), jeton CSRF sur chaque formulaire,
 *   mêmes contrôles de saisie que l'inscription (UserFormTrait), mot de passe haché.
 */
class UserAdminController extends Controller
{
    use UserFormTrait;
    use AdminTrait;   // requireAdmin(), flash(), popFlash(), intFromQuery(), intFromPost(), csrfOk()

    /** Types de compte gérés par l'admin Bus. */
    private const TYPES_BUS = ['utilisateur_normal', 'chauffeur_bus'];

    protected string $title = 'Utilisateurs | Backoffice';

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    // =====================================
    // DROITS
    // =====================================

    /** Types de compte que l'admin connecté a le droit de gérer (code => libellé). */
    private function typesAutorises(): array
    {
        $tous = AuthController::TYPES_SERVICE;
        if (($_SESSION['admin_scope'] ?? 'tout') === 'bus') {
            return array_intersect_key($tous, array_flip(self::TYPES_BUS));
        }
        return $tous;
    }

    // =====================================
    // ACCÈS AUX DONNÉES (requêtes préparées)
    // =====================================

    /** @return UserModel[] */
    public function getUsers(string $search = '', string $type = ''): array
    {
        $types  = array_keys($this->typesAutorises());
        $params = ['role' => 'user'];

        // Placeholders nommés pour la liste des types autorisés (IN (...))
        $in = [];
        foreach ($types as $i => $t) {
            $in[] = ':t' . $i;
            $params['t' . $i] = $t;
        }
        $sql = 'SELECT * FROM users WHERE role = :role AND type_service IN (' . implode(', ', $in) . ')';

        if ($type !== '') {
            $sql .= ' AND type_service = :type';
            $params['type'] = $type;
        }
        if ($search !== '') {
            $sql .= ' AND (nom LIKE :q1 OR prenom LIKE :q2 OR email LIKE :q3 OR telephone LIKE :q4)';
            $like = '%' . $search . '%';
            $params += ['q1' => $like, 'q2' => $like, 'q3' => $like, 'q4' => $like];
        }
        $sql .= ' ORDER BY created_at DESC, id DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return array_map([UserModel::class, 'fromArray'], $stmt->fetchAll());
    }

    /** Un compte "user" que l'admin connecté a le droit de gérer, sinon null. */
    public function findUser(int $id): ?UserModel
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE id = :id AND role = :role LIMIT 1');
        $stmt->execute(['id' => $id, 'role' => 'user']);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        $user = UserModel::fromArray($row);
        return array_key_exists((string) $user->getTypeService(), $this->typesAutorises()) ? $user : null;
    }

    private function emailTakenByOther(string $email, int $exceptId = 0): bool
    {
        $stmt = $this->db->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);
        $id = $stmt->fetchColumn();
        return $id !== false && (int) $id !== $exceptId;
    }

    /** Activité Bus du compte : demandes de STOP et tickets (statistiques de la fiche). */
    private function activite(int $userId): array
    {
        $stmt = $this->db->prepare(
            "SELECT
                (SELECT COUNT(*) FROM demandes_stop WHERE user_id = :u1) AS demandes,
                (SELECT COUNT(*) FROM tickets WHERE user_id = :u2) AS tickets,
                (SELECT COUNT(*) FROM tickets WHERE user_id = :u3 AND statut IN ('payee', 'utilisee')) AS tickets_payes,
                (SELECT COALESCE(SUM(montant), 0) FROM tickets WHERE user_id = :u4 AND statut IN ('payee', 'utilisee')) AS depense"
        );
        try {
            $stmt->execute(['u1' => $userId, 'u2' => $userId, 'u3' => $userId, 'u4' => $userId]);
            return $stmt->fetch() ?: [];
        } catch (PDOException $e) {
            // Tables Bus pas encore importées : la fiche reste consultable
            error_log('User activity error: ' . $e->getMessage());
            return [];
        }
    }

    /** Le type de compte choisi doit faire partie des types que cet admin peut gérer. */
    private function validateType(array $d): array
    {
        // Type inexistant : déjà signalé par validateUserInput()
        if (!array_key_exists($d['type_service'], AuthController::TYPES_SERVICE)) {
            return [];
        }
        return array_key_exists($d['type_service'], $this->typesAutorises())
            ? []
            : ["Type de compte non autorisé."];
    }

    // =====================================
    // CRÉER
    // =====================================
    public function createUser(array $post): array
    {
        if (!$this->csrfOk()) {
            return ["Jeton de sécurité invalide. Veuillez réessayer."];
        }

        $d = $this->readUserInput($post);
        $password = is_string($post['password'] ?? null) ? $post['password'] : '';
        $confirm  = is_string($post['password_confirm'] ?? null) ? $post['password_confirm'] : '';

        $errors = array_merge(
            $this->validateUserInput($d),
            $this->validateType($d),
            $this->validatePassword($password, $confirm)
        );
        if (!empty($errors)) {
            return $errors;
        }
        if ($this->emailTakenByOther($d['email'])) {
            return ["Cette adresse email est déjà utilisée."];
        }

        $user = new UserModel();
        $this->fillUser($user, $d);
        $user->setPassword(password_hash($password, PASSWORD_DEFAULT));

        try {
            // Le rôle n'est jamais envoyé : la base met 'user' par défaut (pas de création d'admin ici)
            $stmt = $this->db->prepare(
                'INSERT INTO users (nom, prenom, email, password, date_naissance, genre, telephone, type_service)
                 VALUES (:nom, :prenom, :email, :password, :date_naissance, :genre, :telephone, :type_service)'
            );
            $stmt->execute([
                'nom'            => $user->getNom(),
                'prenom'         => $user->getPrenom(),
                'email'          => $user->getEmail(),
                'password'       => $user->getPassword(),
                'date_naissance' => $user->getDateNaissance(),
                'genre'          => $user->getGenre(),
                'telephone'      => $user->getTelephone(),
                'type_service'   => $user->getTypeService(),
            ]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                return ["Cette adresse email est déjà utilisée."];
            }
            error_log('User create error: ' . $e->getMessage());
            return ["Une erreur est survenue lors de la création. Veuillez réessayer."];
        }
        return [];
    }

    // =====================================
    // MODIFIER
    // =====================================
    public function updateUser(UserModel $user, array $post): array
    {
        if (!$this->csrfOk()) {
            return ["Jeton de sécurité invalide. Veuillez réessayer."];
        }

        $d = $this->readUserInput($post);
        $errors = array_merge($this->validateUserInput($d), $this->validateType($d));

        // Nouveau mot de passe facultatif (laisser vide pour le conserver)
        $password = is_string($post['password'] ?? null) ? $post['password'] : '';
        $confirm  = is_string($post['password_confirm'] ?? null) ? $post['password_confirm'] : '';
        $changePassword = ($password !== '' || $confirm !== '');
        if ($changePassword) {
            $errors = array_merge($errors, $this->validatePassword($password, $confirm));
        }

        if (!empty($errors)) {
            return $errors;
        }
        if ($this->emailTakenByOther($d['email'], (int) $user->getId())) {
            return ["Cette adresse email est déjà utilisée."];
        }

        $this->fillUser($user, $d);
        if ($changePassword) {
            $user->setPassword(password_hash($password, PASSWORD_DEFAULT));
        }

        try {
            $stmt = $this->db->prepare(
                'UPDATE users SET nom = :nom, prenom = :prenom, email = :email, password = :password,
                        date_naissance = :date_naissance, genre = :genre, telephone = :telephone,
                        type_service = :type_service
                 WHERE id = :id AND role = :role'
            );
            $stmt->execute([
                'nom'            => $user->getNom(),
                'prenom'         => $user->getPrenom(),
                'email'          => $user->getEmail(),
                'password'       => $user->getPassword(),
                'date_naissance' => $user->getDateNaissance(),
                'genre'          => $user->getGenre(),
                'telephone'      => $user->getTelephone(),
                'type_service'   => $user->getTypeService(),
                'id'             => $user->getId(),
                'role'           => 'user',
            ]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                return ["Cette adresse email est déjà utilisée."];
            }
            error_log('User update error: ' . $e->getMessage());
            return ["Une erreur est survenue lors de la modification. Veuillez réessayer."];
        }
        return [];
    }

    // =====================================
    // SUPPRIMER
    // =====================================
    public function deleteUser(UserModel $user): bool
    {
        // Les demandes de STOP et tickets du compte sont supprimés en cascade (clés étrangères) ;
        // un chauffeur supprimé libère ses trajets et son bus (ON DELETE SET NULL).
        $stmt = $this->db->prepare('DELETE FROM users WHERE id = :id AND role = :role');
        $stmt->execute(['id' => $user->getId(), 'role' => 'user']);
        return $stmt->rowCount() === 1;
    }

    // =====================================
    // ACTIONS (appelées par le routeur)
    // =====================================

    // index.php?page=admin-users&q=...&type=...  (liste + recherche + filtre par type)
    public function indexAction(): void
    {
        $this->requireAdmin();

        $types  = $this->typesAutorises();
        $search = isset($_GET['q']) && is_string($_GET['q']) ? trim($_GET['q']) : '';
        $type   = isset($_GET['type']) && is_string($_GET['type']) && array_key_exists($_GET['type'], $types)
            ? $_GET['type'] : '';

        $this->page = 'admin-users';
        $this->render('admin_users', [
            'users'      => $this->getUsers($search, $type),
            'search'     => $search,
            'type'       => $type,
            'typesListe' => $types,
            'flash'      => $this->popFlash(),
        ], 'layout_admin');
    }

    // index.php?page=admin-user-show&id=...  (fiche détaillée + activité)
    public function showAction(): void
    {
        $this->requireAdmin();

        $user = $this->findUser($this->intFromQuery());
        if (!$user) {
            $this->flash('danger', "Utilisateur introuvable.");
            self::redirect('admin-users');
        }

        $this->page = 'admin-users';
        $this->render('admin_user_show', [
            'u'        => $user,
            'activite' => $this->activite((int) $user->getId()),
            'flash'    => $this->popFlash(),
        ], 'layout_admin');
    }

    // index.php?page=admin-user-create  (GET : formulaire, POST : création)
    public function createAction(): void
    {
        $this->requireAdmin();

        $errors = [];
        $old    = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $this->createUser($_POST);
            if (empty($errors)) {
                $this->flash('success', "Le compte utilisateur a été créé avec succès.");
                self::redirect('admin-users');
            }
            $old = $this->readUserInput($_POST); // jamais les mots de passe
        }

        $this->page = 'admin-users';
        $this->render('admin_user_form', [
            'mode'       => 'create',
            'u'          => null,
            'errors'     => $errors,
            'old'        => $old,
            'typesListe' => $this->typesAutorises(),
        ], 'layout_admin');
    }

    // index.php?page=admin-user-edit&id=...  (GET : formulaire, POST : modification)
    public function editAction(): void
    {
        $this->requireAdmin();

        $user = $this->findUser($this->intFromQuery());
        if (!$user) {
            $this->flash('danger', "Utilisateur introuvable.");
            self::redirect('admin-users');
        }

        $errors = [];
        $old    = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $errors = $this->updateUser($user, $_POST);
            if (empty($errors)) {
                $this->flash('success', "Le compte utilisateur a été mis à jour.");
                self::redirect('admin-user-show', ['id' => $user->getId()]);
            }
            $old = $this->readUserInput($_POST);
        }

        $this->page = 'admin-users';
        $this->render('admin_user_form', [
            'mode'       => 'edit',
            'u'          => $user,
            'errors'     => $errors,
            'old'        => $old,
            'typesListe' => $this->typesAutorises(),
        ], 'layout_admin');
    }

    // index.php?page=admin-user-delete  (POST uniquement + CSRF)
    public function deleteAction(): void
    {
        $this->requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            self::redirect('admin-users');
        }
        if (!$this->csrfOk()) {
            $this->flash('danger', "Jeton de sécurité invalide. Veuillez réessayer.");
            self::redirect('admin-users');
        }

        $user = $this->findUser($this->intFromPost('id'));
        if ($user && $this->deleteUser($user)) {
            $this->flash('success', "Le compte de " . $user->getPrenom() . ' ' . $user->getNom() . " a été supprimé.");
        } else {
            $this->flash('danger', "Suppression impossible : utilisateur introuvable.");
        }
        self::redirect('admin-users');
    }
}
