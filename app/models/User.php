<?php

declare(strict_types=1);

namespace app\models;

use flight\database\PdoWrapper;

/**
 * Accès aux tables user, role et login_attempt.
 * Toutes les requêtes sont préparées (les « ? ») : pas d'injection SQL possible.
 */
class User
{
	/** Limite : 5 échecs par (username tapé, IP) en 15 minutes. */
	public const MAX_ATTEMPTS = 5;
	public const WINDOW = '-15 minutes';

	private PdoWrapper $db;

	public function __construct(PdoWrapper $db)
	{
		$this->db = $db;
	}

	// ---------------------------------------------------------------
	// Utilisateurs
	// ---------------------------------------------------------------

	/** Avec le hash du mot de passe : pour la connexion uniquement. */
	public function findByUsername(string $username): ?array
	{
		$row = $this->db->fetchRow(
			'SELECT u.id, u.username, u.password, r.nom AS role
			 FROM user u JOIN role r ON r.id = u.idrole
			 WHERE u.username = ?',
			[$username]
		);
		return count($row) > 0 ? $row->getData() : null;
	}

	/** Sans le hash : pour la session et les vues. */
	public function findById(int $id): ?array
	{
		$row = $this->db->fetchRow(
			'SELECT u.id, u.username, r.nom AS role
			 FROM user u JOIN role r ON r.id = u.idrole
			 WHERE u.id = ?',
			[$id]
		);
		return count($row) > 0 ? $row->getData() : null;
	}

	public function usernameExists(string $username): bool
	{
		return $this->db->fetchField('SELECT COUNT(*) FROM user WHERE username = ?', [$username]) > 0;
	}

	/** Le mot de passe est hashé ici : il n'est jamais stocké en clair. */
	public function create(string $username, string $password, int $idrole): void
	{
		$this->db->runQuery(
			'INSERT INTO user (username, password, idrole) VALUES (?, ?, ?)',
			[$username, password_hash($password, PASSWORD_DEFAULT), $idrole]
		);
	}

	public function updatePassword(int $id, string $password): void
	{
		$this->db->runQuery(
			'UPDATE user SET password = ? WHERE id = ?',
			[password_hash($password, PASSWORD_DEFAULT), $id]
		);
	}

	// ---------------------------------------------------------------
	// Rôles
	// ---------------------------------------------------------------

	public function roles(): array
	{
		return array_map(
			static fn ($row) => $row->getData(),
			$this->db->fetchAll('SELECT id, nom FROM role ORDER BY nom')
		);
	}

	public function roleExists(int $id): bool
	{
		return $this->db->fetchField('SELECT COUNT(*) FROM role WHERE id = ?', [$id]) > 0;
	}

	// ---------------------------------------------------------------
	// Tentatives de connexion échouées
	// ---------------------------------------------------------------

	public function isBlocked(string $username, string $ip): bool
	{
		// On en profite pour supprimer les tentatives trop anciennes pour compter
		$this->db->runQuery("DELETE FROM login_attempt WHERE date <= datetime('now', ?)", [self::WINDOW]);

		$count = $this->db->fetchField(
			'SELECT COUNT(*) FROM login_attempt WHERE username = ? AND ip = ?',
			[mb_strtolower($username), $ip]
		);
		return $count >= self::MAX_ATTEMPTS;
	}

	public function recordFailedLogin(string $username, string $ip): void
	{
		$this->db->runQuery(
			'INSERT INTO login_attempt (username, ip) VALUES (?, ?)',
			[mb_strtolower($username), $ip]
		);
	}

	public function clearFailedLogins(string $username, string $ip): void
	{
		$this->db->runQuery(
			'DELETE FROM login_attempt WHERE username = ? AND ip = ?',
			[mb_strtolower($username), $ip]
		);
	}
}
