<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Config\Database;
use App\Models\UserModel;
use App\Services\MailService;
use PDO;
use PDOException;

/**
 * AuthController : TOUTE la logique d'authentification
 * (connexion BD, requêtes préparées, hachage, validation, sessions, CSRF, rôles).
 *
 * Les méthodes "...Action()" sont appelées par le routeur (app/routes.php) :
 * elles jouent le rôle des "case" du switch de index.php dans l'énoncé.
 */
class AuthController extends Controller
{
    // Contrôle de saisie + CSRF partagés avec DriverController (même règles partout)
    use UserFormTrait;

    protected string $title     = 'Urbix';
    protected string $bodyClass = 'no-sidebar is-preload';

    // Valeurs autorisées (liste blanche) : identiques aux ENUM de la table users
    public const GENRES = [
        'homme' => 'Homme',
        'femme' => 'Femme',
    ];

    public const TYPES_SERVICE = [
        'utilisateur_normal'  => 'Utilisateur normal',
        'chauffeur_bus'       => 'Chauffeur bus',
        'chauffeur_train'     => 'Chauffeur train',
        'louage'              => 'Louage',
        'covoiturage'         => 'Covoiturage',
        'location'            => 'Location',
        'reparation_vehicule' => 'Réparation de véhicule',
    ];

    // Vérification de l'adresse e-mail à l'inscription (code à 6 chiffres envoyé par e-mail)
    private const CODE_MINUTES      = 10; // durée de validité du code
    private const CODE_ESSAIS       = 5;  // nombre d'essais avant de devoir redemander un code
    private const CODE_DELAI_RENVOI = 60; // secondes entre deux envois

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    // =====================================
    // OUTILS
    // =====================================

    /** Redirige l'utilisateur connecté vers son espace selon son rôle. */
    private static function redirectToSpace(): void
    {
        self::redirect(($_SESSION['role'] ?? '') === 'admin' ? 'admin' : 'dashboard');
    }

    /**
     * Ouvre la popup de connexion/inscription : les messages sont gardés
     * en session (message "flash"), puis on revient sur la page d'accueil
     * où la popup s'affiche automatiquement sur le bon onglet.
     * $tab : 'login' ou 'register'
     */
    private static function openPopup(string $tab, array $errors = [], array $old = [], ?string $success = null, ?string $info = null): void
    {
        $_SESSION['auth_popup'] = [
            'tab'     => $tab,
            'errors'  => $errors,
            'old'     => $old,
            'success' => $success,
            'info'    => $info,
        ];
        self::redirect('home');
    }

    // =====================================
    // REGISTER
    // =====================================
    public function register(array $post): array
    {
        $errors = [];

        if (!$this->verifyCsrfToken(is_string($post['csrf_token'] ?? null) ? $post['csrf_token'] : null)) {
            $errors[] = "Jeton de sécurité invalide. Veuillez réessayer.";
            return $errors;
        }

        $d        = $this->readUserInput($post);
        $password = is_string($post['password'] ?? null) ? $post['password'] : '';
        $confirm  = is_string($post['password_confirm'] ?? null) ? $post['password_confirm'] : '';

        // --- Validation des entrées (1re barrière contre XSS / données invalides) ---
        $errors = array_merge($this->validateUserInput($d), $this->validatePassword($password, $confirm));
        if (!empty($errors)) {
            return $errors;
        }

        if ($this->findByEmail($d['email'])) {
            $errors[] = "Cette adresse email est déjà utilisée.";
            return $errors;
        }

        // Le compte n'est PAS encore créé : il le sera après la vérification du code reçu par e-mail.
        // Les données (mot de passe déjà haché) attendent en session.
        $_SESSION['inscription'] = [
            'donnees'  => $d,
            'password' => password_hash($password, PASSWORD_DEFAULT), // hachage irréversible
        ];

        return [];
    }

    /** Crée le compte une fois l'adresse e-mail vérifiée. Retourne la liste des erreurs. */
    private function creerCompte(array $d, string $passwordHash): array
    {
        $errors = [];

        if ($this->findByEmail($d['email'])) {
            return ["Cette adresse email est déjà utilisée."];
        }

        // --- Construction du Model ---
        $user = new UserModel();
        $this->fillUser($user, $d);
        $user->setPassword($passwordHash);

        // --- Insertion : requête préparée (protection injection SQL) ---
        // La colonne "role" n'est PAS envoyée : la base met 'user' par défaut.
        // Le visiteur ne peut donc jamais se donner lui-même le rôle admin.
        try {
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
                $errors[] = "Cette adresse email est déjà utilisée.";
            } else {
                error_log('Register error: ' . $e->getMessage());
                $errors[] = "Une erreur est survenue lors de l'inscription. Veuillez réessayer.";
            }
        }

        return $errors;
    }

    // =====================================
    // LOGIN
    // =====================================
    private function findByEmail(string $email): ?UserModel
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);
        $row = $stmt->fetch();
        return $row ? UserModel::fromArray($row) : null;
    }

    public function login(array $post): array
    {
        $errors = [];

        if (!$this->verifyCsrfToken(is_string($post['csrf_token'] ?? null) ? $post['csrf_token'] : null)) {
            $errors[] = "Jeton de sécurité invalide. Veuillez réessayer.";
            return $errors;
        }

        $email    = $this->field($post, 'email');
        $password = is_string($post['password'] ?? null) ? $post['password'] : '';

        if ($email === '' || $password === '') {
            $errors[] = "Veuillez saisir votre email et votre mot de passe.";
            return $errors;
        }

        $user = $this->findByEmail($email);

        // Message volontairement générique (ne jamais révéler si l'email existe)
        if (!$user || !password_verify($password, $user->getPassword())) {
            $errors[] = "Email ou mot de passe incorrect.";
            return $errors;
        }

        // Nouvel identifiant de session : protection contre la fixation de session
        session_regenerate_id(true);

        $_SESSION['user_id']       = $user->getId();
        $_SESSION['nom']           = $user->getNom();
        $_SESSION['prenom']        = $user->getPrenom();
        $_SESSION['role']          = $user->getRole();
        $_SESSION['admin_scope']   = $user->getAdminScope();
        $_SESSION['type_service']  = $user->getTypeService();
        $_SESSION['last_activity'] = time();

        return []; // succès
    }

    // =====================================
    // LOGOUT
    // =====================================
    public function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }
        session_destroy();
    }

    // =====================================
    // USER SPACE (frontoffice)
    // =====================================
    public function findById(int $id): ?UserModel
    {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? UserModel::fromArray($row) : null;
    }

    /**
     * Modification du profil de l'utilisateur connecté.
     * - L'id vient de la SESSION, jamais du formulaire (impossible de modifier le compte d'un autre).
     * - Mêmes contrôles de saisie que l'inscription.
     * - Le rôle n'est jamais modifiable ici.
     * - Changement de mot de passe facultatif : exige le mot de passe actuel.
     */
    public function updateProfile(int $id, array $post): array
    {
        $errors = [];

        if (!$this->verifyCsrfToken(is_string($post['csrf_token'] ?? null) ? $post['csrf_token'] : null)) {
            return ["Jeton de sécurité invalide. Veuillez réessayer."];
        }

        $user = $this->findById($id);
        if (!$user) {
            return ["Compte introuvable."];
        }

        $d = $this->readUserInput($post);
        $errors = $this->validateUserInput($d);

        // Mot de passe : seulement si l'utilisateur veut le changer
        $current = is_string($post['current_password'] ?? null) ? $post['current_password'] : '';
        $new     = is_string($post['password'] ?? null) ? $post['password'] : '';
        $confirm = is_string($post['password_confirm'] ?? null) ? $post['password_confirm'] : '';
        $changePassword = ($new !== '' || $confirm !== '');

        if ($changePassword) {
            if ($current === '' || !password_verify($current, $user->getPassword())) {
                $errors[] = "Le mot de passe actuel est incorrect.";
            }
            $errors = array_merge($errors, $this->validatePassword($new, $confirm));
        }

        if (!empty($errors)) {
            return $errors;
        }

        // Email unique (sauf s'il s'agit de son propre email)
        $existing = $this->findByEmail($d['email']);
        if ($existing && $existing->getId() !== $user->getId()) {
            return ["Cette adresse email est déjà utilisée."];
        }

        $this->fillUser($user, $d);
        if ($changePassword) {
            $user->setPassword(password_hash($new, PASSWORD_DEFAULT));
        }

        try {
            $stmt = $this->db->prepare(
                'UPDATE users SET nom = :nom, prenom = :prenom, email = :email, password = :password,
                        date_naissance = :date_naissance, genre = :genre, telephone = :telephone,
                        type_service = :type_service
                 WHERE id = :id'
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
            ]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                return ["Cette adresse email est déjà utilisée."];
            }
            error_log('Profile update error: ' . $e->getMessage());
            return ["Une erreur est survenue lors de la mise à jour. Veuillez réessayer."];
        }

        // La session reflète les nouvelles données
        $_SESSION['nom']          = $user->getNom();
        $_SESSION['prenom']       = $user->getPrenom();
        $_SESSION['type_service'] = $user->getTypeService();

        return [];
    }

    public static function isAuthenticated(): bool
    {
        return isset($_SESSION['user_id']);
    }

    /** Ouvre la popup de connexion et arrête l'exécution si l'utilisateur n'est pas authentifié. */
    public static function requireAuth(): void
    {
        if (!self::isAuthenticated()) {
            self::openPopup('login', [], [], null, "Veuillez vous connecter pour accéder à cette page.");
        }
    }

    // =====================================
    // ADMIN SPACE (backoffice)
    // =====================================

    /** Autorisation : bloque (403) si le rôle en session n'est pas celui demandé. */
    public static function requireRole(string $role): void
    {
        self::requireAuth();
        if (($_SESSION['role'] ?? '') !== $role) {
            http_response_code(403);
            exit("Accès refusé : vous n'avez pas les permissions nécessaires.");
        }
    }

    /** @return UserModel[] */
    public function getAllUsers(): array
    {
        $stmt = $this->db->query('SELECT * FROM users ORDER BY id ASC');
        return array_map([UserModel::class, 'fromArray'], $stmt->fetchAll());
    }

    public function countAllUsers(): int
    {
        return (int) $this->db->query('SELECT COUNT(*) FROM users')->fetchColumn();
    }

    public function countByRole(string $role): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM users WHERE role = :role');
        $stmt->execute(['role' => $role]);
        return (int) $stmt->fetchColumn();
    }

    public function countByTypeService(string $type): int
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM users WHERE type_service = :type AND role = :role');
        $stmt->execute(['type' => $type, 'role' => 'user']);
        return (int) $stmt->fetchColumn();
    }

    // =====================================
    // CSRF
    // =====================================
    public static function getCsrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    // =====================================
    // ACTIONS (appelées par le routeur)
    // =====================================

    // index.php?page=register  (formulaire "Sign in" de la popup)
    public function registerAction(): void
    {
        if (self::isAuthenticated()) {
            self::redirectToSpace();
        }

        // GET : pas de page d'inscription séparée, on ouvre la popup
        // (sur l'étape « code » si une vérification est en cours)
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            self::openPopup(!empty($_SESSION['inscription']['code_hash']) ? 'verify' : 'register');
        }

        $errors = $this->register($_POST);

        if (!empty($errors)) {
            $old = [];
            foreach (['nom', 'prenom', 'email', 'date_naissance', 'genre', 'telephone', 'type_service'] as $key) {
                $old[$key] = $this->field($_POST, $key);
            }
            self::openPopup('register', $errors, $old);
        }

        // Formulaire valide : on envoie le code de vérification à l'adresse saisie
        $this->envoyerCodeInscription();
    }

    /** Génère un code, le garde haché en session et l'envoie par e-mail, puis ouvre l'étape « vérification ». */
    private function envoyerCodeInscription(): void
    {
        $code = (string) random_int(100000, 999999);
        $_SESSION['inscription']['code_hash'] = password_hash($code, PASSWORD_DEFAULT);
        $_SESSION['inscription']['expire']    = time() + self::CODE_MINUTES * 60;
        $_SESSION['inscription']['essais']    = 0;
        $_SESSION['inscription']['envoye_at'] = time();

        $d  = $_SESSION['inscription']['donnees'];
        $ok = MailService::envoyer(
            $d['email'],
            $d['prenom'] . ' ' . $d['nom'],
            'Votre code de vérification Urbix : ' . $code,
            MailService::htmlCodeInscription($d['prenom'], $code)
        );

        if (!$ok) {
            self::openPopup('verify', ["L'e-mail n'a pas pu être envoyé. Vérifiez l'adresse ou cliquez sur « Renvoyer le code »."]);
        }
        if (MailService::modeTest()) {
            self::openPopup('verify', [], [], null, "MODE TEST (aucun e-mail envoyé) — votre code est : {$code}");
        }
        self::openPopup('verify', [], [], "Un code à 6 chiffres a été envoyé à {$d['email']}. Vérifiez aussi le dossier Spam.");
    }

    // index.php?page=register-verify  (POST : code reçu par e-mail)
    public function registerVerifyAction(): void
    {
        if (self::isAuthenticated()) {
            self::redirectToSpace();
        }
        $insc = $_SESSION['inscription'] ?? null;
        if (!is_array($insc) || empty($insc['code_hash'])) {
            self::openPopup('register', ["Votre demande d'inscription a expiré. Veuillez remplir à nouveau le formulaire."]);
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            self::openPopup('verify');
        }
        if (!$this->verifyCsrfToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
            self::openPopup('verify', ["Jeton de sécurité invalide. Veuillez réessayer."]);
        }

        $code = preg_replace('/\s+/', '', $this->field($_POST, 'code'));
        if (!preg_match('/^\d{6}$/', $code)) {
            self::openPopup('verify', ["Le code contient 6 chiffres."]);
        }
        if (time() > $insc['expire']) {
            self::openPopup('verify', ["Ce code a expiré. Cliquez sur « Renvoyer le code »."]);
        }
        if ($insc['essais'] >= self::CODE_ESSAIS) {
            self::openPopup('verify', ["Trop d'essais. Cliquez sur « Renvoyer le code »."]);
        }
        if (!password_verify($code, $insc['code_hash'])) {
            $_SESSION['inscription']['essais']++;
            $reste = self::CODE_ESSAIS - $_SESSION['inscription']['essais'];
            self::openPopup('verify', ["Code incorrect. Il vous reste {$reste} essai(s)."]);
        }

        // Code correct : création du compte
        $errors = $this->creerCompte($insc['donnees'], $insc['password']);
        $email  = $insc['donnees']['email'];
        unset($_SESSION['inscription']);
        if (!empty($errors)) {
            self::openPopup('register', $errors, $insc['donnees']);
        }

        // Succès : la popup s'ouvre sur l'onglet Connexion avec un message vert
        self::openPopup('login', [], ['email' => $email],
            "Adresse e-mail vérifiée : votre compte est créé, vous pouvez maintenant vous connecter.");
    }

    // index.php?page=register-resend  (POST : renvoyer un nouveau code)
    public function registerResendAction(): void
    {
        $insc = $_SESSION['inscription'] ?? null;
        if (!is_array($insc) || empty($insc['code_hash'])) {
            self::openPopup('register', ["Votre demande d'inscription a expiré. Veuillez remplir à nouveau le formulaire."]);
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST'
            || !$this->verifyCsrfToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
            self::openPopup('verify', ["Jeton de sécurité invalide. Veuillez réessayer."]);
        }
        $attente = $insc['envoye_at'] + self::CODE_DELAI_RENVOI - time();
        if ($attente > 0) {
            self::openPopup('verify', ["Patientez encore {$attente} secondes avant de demander un nouveau code."]);
        }
        $this->envoyerCodeInscription();
    }

    // index.php?page=register-modifier  (revenir au formulaire pour corriger l'adresse e-mail)
    public function registerModifierAction(): void
    {
        $old = $_SESSION['inscription']['donnees'] ?? [];
        unset($_SESSION['inscription']);
        self::openPopup('register', [], $old);
    }

    // =====================================
    // MOT DE PASSE OUBLIÉ (code à 6 chiffres envoyé par e-mail)
    // =====================================

    // index.php?page=password-forgot  (GET : ouvre l'étape ; POST : adresse e-mail saisie)
    public function passwordForgotAction(): void
    {
        if (self::isAuthenticated()) {
            self::redirectToSpace();
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            self::openPopup('forgot');
        }
        if (!$this->verifyCsrfToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
            self::openPopup('forgot', ["Jeton de sécurité invalide. Veuillez réessayer."]);
        }

        $email = $this->field($_POST, 'email');
        if ($email === '') {
            self::openPopup('forgot', ["Veuillez saisir votre adresse e-mail."], ['email' => $email]);
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            self::openPopup('forgot', ["Adresse e-mail invalide."], ['email' => $email]);
        }

        // Même suite que le compte existe ou non : on ne révèle jamais si une adresse est inscrite
        $user = $this->findByEmail($email);
        $_SESSION['reinit_mdp'] = [
            'user_id' => $user ? $user->getId() : null,
            'email'   => $email,
            'prenom'  => $user ? $user->getPrenom() : '',
        ];
        $this->envoyerCodeReinit();
    }

    /** Génère le code (gardé haché en session), l'envoie si le compte existe, puis ouvre l'étape « nouveau mot de passe ». */
    private function envoyerCodeReinit(): void
    {
        $code = (string) random_int(100000, 999999);
        $_SESSION['reinit_mdp']['code_hash'] = password_hash($code, PASSWORD_DEFAULT);
        $_SESSION['reinit_mdp']['expire']    = time() + self::CODE_MINUTES * 60;
        $_SESSION['reinit_mdp']['essais']    = 0;
        $_SESSION['reinit_mdp']['envoye_at'] = time();

        $r = $_SESSION['reinit_mdp'];
        if ($r['user_id'] !== null) {
            $ok = MailService::envoyer(
                $r['email'],
                $r['prenom'],
                'Réinitialisation de votre mot de passe Urbix : ' . $code,
                MailService::htmlCodeMotDePasse($r['prenom'], $code)
            );
            if (!$ok) {
                self::openPopup('reset', ["L'e-mail n'a pas pu être envoyé. Cliquez sur « Renvoyer le code »."]);
            }
            if (MailService::modeTest()) {
                self::openPopup('reset', [], [], null, "MODE TEST (aucun e-mail envoyé) — votre code est : {$code}");
            }
        }
        self::openPopup('reset', [], [], "Si un compte existe pour {$r['email']}, un code à 6 chiffres vient d'y être envoyé. Vérifiez aussi le dossier Spam.");
    }

    // index.php?page=password-reset  (POST : code + nouveau mot de passe)
    public function passwordResetAction(): void
    {
        $r = $_SESSION['reinit_mdp'] ?? null;
        if (!is_array($r) || empty($r['code_hash'])) {
            self::openPopup('forgot', ["Votre demande a expiré. Saisissez à nouveau votre adresse e-mail."]);
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            self::openPopup('reset');
        }
        if (!$this->verifyCsrfToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
            self::openPopup('reset', ["Jeton de sécurité invalide. Veuillez réessayer."]);
        }

        $code     = preg_replace('/\s+/', '', $this->field($_POST, 'code'));
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $confirm  = is_string($_POST['password_confirm'] ?? null) ? $_POST['password_confirm'] : '';

        if (!preg_match('/^\d{6}$/', $code)) {
            self::openPopup('reset', ["Le code contient 6 chiffres."]);
        }
        $erreursMdp = $this->validatePassword($password, $confirm);
        if (!empty($erreursMdp)) {
            self::openPopup('reset', $erreursMdp);
        }
        if (time() > $r['expire']) {
            self::openPopup('reset', ["Ce code a expiré. Cliquez sur « Renvoyer le code »."]);
        }
        if ($r['essais'] >= self::CODE_ESSAIS) {
            self::openPopup('reset', ["Trop d'essais. Cliquez sur « Renvoyer le code »."]);
        }
        // Compte inexistant : le code est toujours refusé (même message qu'un mauvais code)
        if ($r['user_id'] === null || !password_verify($code, $r['code_hash'])) {
            $_SESSION['reinit_mdp']['essais']++;
            $reste = self::CODE_ESSAIS - $_SESSION['reinit_mdp']['essais'];
            self::openPopup('reset', ["Code incorrect. Il vous reste {$reste} essai(s)."]);
        }

        $stmt = $this->db->prepare('UPDATE users SET password = :p WHERE id = :id');
        $stmt->execute(['p' => password_hash($password, PASSWORD_DEFAULT), 'id' => $r['user_id']]);
        unset($_SESSION['reinit_mdp']);

        self::openPopup('login', [], ['email' => $r['email']],
            "Votre mot de passe a été modifié. Vous pouvez maintenant vous connecter.");
    }

    // index.php?page=password-resend  (POST : renvoyer un nouveau code)
    public function passwordResendAction(): void
    {
        $r = $_SESSION['reinit_mdp'] ?? null;
        if (!is_array($r) || empty($r['code_hash'])) {
            self::openPopup('forgot', ["Votre demande a expiré. Saisissez à nouveau votre adresse e-mail."]);
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST'
            || !$this->verifyCsrfToken(is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : null)) {
            self::openPopup('reset', ["Jeton de sécurité invalide. Veuillez réessayer."]);
        }
        $attente = $r['envoye_at'] + self::CODE_DELAI_RENVOI - time();
        if ($attente > 0) {
            self::openPopup('reset', ["Patientez encore {$attente} secondes avant de demander un nouveau code."]);
        }
        $this->envoyerCodeReinit();
    }

    // index.php?page=password-annuler  (abandonner et revenir à la connexion)
    public function passwordAnnulerAction(): void
    {
        unset($_SESSION['reinit_mdp']);
        self::openPopup('login');
    }

    // index.php?page=login  (formulaire "Login" de la popup)
    public function loginAction(): void
    {
        if (self::isAuthenticated()) {
            self::redirectToSpace();
        }

        // GET : on ouvre la popup (avec un message si la session a expiré)
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            self::openPopup('login', [], [], null, isset($_GET['expired'])
                ? "Votre session a expiré après une période d'inactivité. Veuillez vous reconnecter."
                : null);
        }

        $errors = $this->login($_POST);

        if (!empty($errors)) {
            self::openPopup('login', $errors, ['email' => $this->field($_POST, 'email')]);
        }

        self::redirectToSpace(); // admin -> backoffice, user -> frontoffice
    }

    // index.php?page=logout
    public function logoutAction(): void
    {
        $this->logout();
        self::redirect('home');
    }

    // index.php?page=dashboard  (rôle user = frontoffice)
    public function dashboardAction(): void
    {
        self::requireAuth();

        $user = $this->findById((int) $_SESSION['user_id']);
        if (!$user) { // compte supprimé alors que la session est encore active
            $this->logout();
            self::redirect('home');
        }
        $_SESSION['role'] = $user->getRole(); // rôle toujours synchronisé avec la base
        $_SESSION['admin_scope'] = $user->getAdminScope();

        // Message "flash" après une modification (succès ou erreurs)
        $flash = $_SESSION['profile_flash'] ?? [];
        unset($_SESSION['profile_flash']);

        $this->page  = 'dashboard';
        $this->title = 'Mon profil | Urbix';
        $this->render('user_space', [
            'user'           => $user,
            'editMode'       => isset($_GET['edit']) || !empty($flash['errors']),
            'profileErrors'  => $flash['errors'] ?? [],
            'profileOld'     => $flash['old'] ?? [],
            'profileSuccess' => $flash['success'] ?? null,
        ]);
    }

    // index.php?page=profile-update  (POST du formulaire "Modifier mon profil")
    public function profileUpdateAction(): void
    {
        self::requireAuth();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            self::redirect('dashboard');
        }

        $errors = $this->updateProfile((int) $_SESSION['user_id'], $_POST);

        if (!empty($errors)) {
            $_SESSION['profile_flash'] = [
                'errors' => $errors,
                'old'    => $this->readUserInput($_POST), // jamais les mots de passe
            ];
            self::redirect('dashboard', ['edit' => 1]);
        }

        $_SESSION['profile_flash'] = ['success' => "Vos informations ont été mises à jour avec succès."];
        self::redirect('dashboard');
    }

    // index.php?page=admin  (rôle admin uniquement = backoffice)
    public function adminAction(): void
    {
        self::requireRole('admin');

        $user = $this->findById((int) $_SESSION['user_id']);
        if (!$user) {
            $this->logout();
            self::redirect('home');
        }
        // Le rôle est re-vérifié en base à chaque requête :
        // un admin rétrogradé perd l'accès immédiatement, même avec une session ouverte.
        if ($user->getRole() !== 'admin') {
            $_SESSION['role'] = $user->getRole();
            http_response_code(403);
            exit("Accès refusé : vous n'avez pas les permissions nécessaires.");
        }

        $_SESSION['admin_scope'] = $user->getAdminScope();

        $this->page  = 'admin';
        $this->title = 'Backoffice | Urbix';
        $this->render('admin_space', [
            'user'         => $user,
            'allUsers'     => $this->getAllUsers(),
            'totalUsers'   => $this->countAllUsers(),
            'totalAdmins'  => $this->countByRole('admin'),
            'totalRegular' => $this->countByRole('user'),
            'totalDrivers' => $this->countByTypeService('chauffeur_bus'),
        ], 'layout_admin');
    }
}
