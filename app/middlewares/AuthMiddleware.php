<?php

declare(strict_types=1);

namespace app\middlewares;

use app\models\User;
use flight\Engine;

/**
 * Protège les routes :
 *   new AuthMiddleware($app)            -> il faut être connecté
 *   new AuthMiddleware($app, 'admin')   -> il faut en plus avoir le rôle admin
 *
 * L'utilisateur est relu en base à chaque requête (compte supprimé ou rôle
 * modifié = pris en compte tout de suite), puis rangé dans $app->get('user').
 */
class AuthMiddleware
{
	/** Déconnexion automatique après 30 minutes sans activité. */
	private const TIMEOUT = 1800;

	private Engine $app;
	private ?string $requiredRole;

	public function __construct(Engine $app, ?string $requiredRole = null)
	{
		$this->app = $app;
		$this->requiredRole = $requiredRole;
	}

	public function before(array $params): void
	{
		// Session expirée ?
		if (isset($_SESSION['user_id']) && time() - ($_SESSION['last_activity'] ?? 0) > self::TIMEOUT) {
			$_SESSION = [];
			session_regenerate_id(true);
			$this->redirectToLogin('Votre session a expiré après 30 minutes d\'inactivité. Reconnectez-vous.');
		}

		// Connecté ? (et le compte existe toujours ?)
		$user = isset($_SESSION['user_id'])
			? (new User($this->app->db()))->findById((int) $_SESSION['user_id'])
			: null;

		if ($user === null) {
			$_SESSION = [];
			$this->redirectToLogin('Connectez-vous pour accéder à cette page.');
		}

		// Bon rôle ? Le rôle vient de la base, jamais du navigateur.
		if ($this->requiredRole !== null && $user['role'] !== $this->requiredRole) {
			$this->app->halt(403, 'Accès refusé : votre compte n\'a pas les droits pour cette page.');
		}

		$_SESSION['last_activity'] = time();
		$this->app->set('user', $user);
	}

	private function redirectToLogin(string $message): void
	{
		$_SESSION['flash'] = ['type' => 'info', 'message' => $message];
		$this->app->redirect('/login');
		exit;
	}
}
