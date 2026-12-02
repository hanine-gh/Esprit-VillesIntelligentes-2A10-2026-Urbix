<?php

class UserModel {
	private PDO $db;

	public function __construct(?PDO $pdo = null) {
		if ($pdo instanceof PDO) {
			$this->db = $pdo;
		} elseif (class_exists('\App\Config\Database')) {
			$this->db = \App\Config\Database::getInstance()->getConnection();
		} else {
			$this->db = new PDO(
				'mysql:host=127.0.0.1;dbname=urbix_db;charset=utf8mb4',
				'root',
				'',
				[
					PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
					PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
				]
			);
		}
	}

	public function findByEmail(string $email): ?array {
		$stmt = $this->db->prepare(
			'SELECT * FROM users WHERE email = :email LIMIT 1'
		);
		$stmt->execute([':email' => $email]);
		$user = $stmt->fetch(PDO::FETCH_ASSOC);

		return $user ?: null;
	}

	public function verifierConnexion(string $email, string $password): ?array {
		$user = $this->findByEmail($email);
		if (!$user) {
			return null;
		}

		$hash = $user['password_hash'] ?? ($user['mot_de_passe'] ?? ($user['password'] ?? ''));
		if ($hash === '' || !password_verify($password, $hash)) {
			return null;
		}

		return $user;
	}
}