<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\User;
use flight\Engine;

class AuthController
{
	/**
	 * Hash d'un mot de passe aléatoire que personne ne connaît.
	 * Si le username n'existe pas, on vérifie quand même contre ce hash :
	 * la réponse prend le même temps qu'avec un vrai compte.
	 */
	private const DUMMY_HASH = '$2y$12$iSu7AkdXwe/P4K4FdtLEm.m62IFkPBjQ/BlxbdQLco.mgxmS3jIsm';

	private Engine $app;

	public function __construct(Engine $app)
	{
		$this->app = $app;
	}

	// ---------------------------------------------------------------
	// Connexion / déconnexion
	// ---------------------------------------------------------------

	public function showLogin(): void
	{
		if (isset($_SESSION['user_id'])) {
			$this->app->redirect('/');
			return;
		}
		$this->render('auth/login', 'Connexion', ['username' => '', 'error' => null]);
	}

	public function login(): void
	{
		if (!$this->checkCsrf()) {
			$this->app->redirect('/login');
			return;
		}

		$username = trim($this->input('username'));
		$password = $this->input('password');
		$ip = $this->app->request()->ip;
		$users = new User($this->app->db());

		// 1. Champs remplis ? (bcrypt ignore tout ce qui dépasse 72 caractères)
		if ($username === '' || $password === '' || mb_strlen($username) > 50 || strlen($password) > 72) {
			$this->loginError($username, 'Identifiants incorrects.', 422);
			return;
		}

		// 2. Trop de tentatives ?
		if ($users->isBlocked($username, $ip)) {
			$this->loginError($username, 'Trop de tentatives échouées. Réessayez dans 15 minutes.', 429);
			return;
		}

		// 3. Bon mot de passe ?
		// password_verify relit l'algorithme, le coût et le sel DANS le hash,
		// refait le calcul avec le mot de passe tapé et compare.
		$user = $users->findByUsername($username);
		$passwordOk = password_verify($password, $user['password'] ?? self::DUMMY_HASH);

		if ($user === null || !$passwordOk) {
			$users->recordFailedLogin($username, $ip);
			$this->loginError($username, 'Identifiants incorrects.', 401); // même message dans les 2 cas
			return;
		}

		// 4. Connexion réussie
		$users->clearFailedLogins($username, $ip);
		if (password_needs_rehash($user['password'], PASSWORD_DEFAULT)) {
			$users->updatePassword((int) $user['id'], $password);
		}

		session_regenerate_id(true); // nouvel identifiant de session : l'ancien devient inutilisable
		$_SESSION['user_id'] = (int) $user['id'];
		$_SESSION['last_activity'] = time();

		$this->flash('success', 'Bienvenue, ' . $user['username'] . ' !');
		$this->app->redirect('/');
	}

	public function logout(): void
	{
		if (!$this->checkCsrf()) {
			$this->app->redirect('/');
			return;
		}

		$_SESSION = [];
		session_regenerate_id(true);

		$this->flash('success', 'Vous êtes déconnecté.');
		$this->app->redirect('/login');
	}

	// ---------------------------------------------------------------
	// Création de compte (admin uniquement, voir routes.php)
	// ---------------------------------------------------------------

	public function showRegister(): void
	{
		$this->renderRegister(['username' => '', 'idrole' => ''], []);
	}

	public function register(): void
	{
		if (!$this->checkCsrf()) {
			$this->app->redirect('/register');
			return;
		}

		$username = trim($this->input('username'));
		$password = $this->input('password');
		$confirm = $this->input('password_confirm');
		$idrole = $this->input('idrole');
		$users = new User($this->app->db());

		// Validation côté serveur : une seule erreur par champ
		$errors = [];

		if (!preg_match('/^[A-Za-z0-9_.]{3,30}$/', $username)) {
			$errors['username'] = '3 à 30 caractères : lettres sans accent, chiffres, « _ » ou « . ».';
		} elseif ($users->usernameExists($username)) {
			$errors['username'] = 'Ce nom d\'utilisateur est déjà pris.';
		}

		if (strlen($password) < 8 || strlen($password) > 72) {
			$errors['password'] = 'Le mot de passe doit faire entre 8 et 72 caractères.';
		}

		if ($confirm !== $password) {
			$errors['password_confirm'] = 'Les deux mots de passe ne sont pas identiques.';
		}

		// Le rôle doit exister EN BASE : on ne fait pas confiance à la liste envoyée par le navigateur
		if (filter_var($idrole, FILTER_VALIDATE_INT) === false || !$users->roleExists((int) $idrole)) {
			$errors['idrole'] = 'Choisissez un rôle dans la liste.';
		}

		if ($errors !== []) {
			// On réaffiche le formulaire, rempli (sauf les mots de passe)
			$this->renderRegister(['username' => $username, 'idrole' => $idrole], $errors, 422);
			return;
		}

		$users->create($username, $password, (int) $idrole);

		// Redirection après POST : rafraîchir la page ne recrée pas le compte
		$this->flash('success', 'Le compte « ' . $username . ' » a été créé.');
		$this->app->redirect('/register');
	}

	// ---------------------------------------------------------------
	// Outils
	// ---------------------------------------------------------------

	/** Affiche une vue dans le layout commun. */
	public function render(string $view, string $title, array $data = [], int $status = 200): void
	{
		$this->app->response()->status($status);

		$common = [
			'base'  => rtrim((string) $this->app->get('flight.base_url'), '/'),
			'csrf'  => $this->csrfToken(),
			'user'  => $this->app->get('user'),
			// Dans les vues, $e($texte) échappe le texte avant de l'afficher (protection XSS)
			'e'     => static fn ($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'),
		];

		$flash = $_SESSION['flash'] ?? null;
		unset($_SESSION['flash']);

		$this->app->render($view, $common + $data, 'content');
		$this->app->render('layout', $common + ['title' => $title, 'flash' => $flash]);
	}

	/** Valeur d'un champ POST, toujours en texte. */
	private function input(string $name): string
	{
		$value = $this->app->request()->data[$name] ?? '';
		return is_string($value) ? $value : '';
	}

	/** Message affiché une seule fois, sur la page suivante. */
	private function flash(string $type, string $message): void
	{
		$_SESSION['flash'] = ['type' => $type, 'message' => $message];
	}

	private function csrfToken(): string
	{
		if (empty($_SESSION['csrf_token'])) {
			$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
		}
		return $_SESSION['csrf_token'];
	}

	/** Le formulaire vient-il bien de notre site ? */
	private function checkCsrf(): bool
	{
		$token = $this->input('csrf_token');
		$ok = isset($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
		if (!$ok) {
			$this->flash('error', 'Le formulaire a expiré. Merci de réessayer.');
		}
		return $ok;
	}

	private function loginError(string $username, string $message, int $status): void
	{
		$this->render('auth/login', 'Connexion', ['username' => $username, 'error' => $message], $status);
	}

	private function renderRegister(array $old, array $errors, int $status = 200): void
	{
		$this->render('auth/register', 'Créer un compte', [
			'old'    => $old,
			'errors' => $errors,
			'roles'  => (new User($this->app->db()))->roles(),
		], $status);
	}
}
