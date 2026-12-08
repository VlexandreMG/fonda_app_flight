<?php
/**
 * @var callable    $e       échappement HTML
 * @var string      $base    préfixe des URL
 * @var string      $csrf    jeton CSRF
 * @var array|null  $user    utilisateur connecté
 * @var string      $title
 * @var string      $content la vue, déjà rendue
 * @var array|null  $flash   ['type' => 'success|error|info', 'message' => '...']
 */
$flashLabels = ['success' => 'Succès', 'error' => 'Erreur', 'info' => 'Information'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<title><?= $e($title) ?> · Gargotte</title>
	<link rel="stylesheet" href="<?= $e($base) ?>/css/app.css">
</head>
<body>
	<header class="topbar">
		<a class="brand" href="<?= $e($base) ?>/">Gargotte</a>

		<?php if ($user !== null): ?>
			<nav class="topbar-nav">
				<?php if ($user['role'] === 'admin'): ?>
					<a href="<?= $e($base) ?>/register">Créer un compte</a>
				<?php endif; ?>
				<span class="who"><?= $e($user['username']) ?> <span class="badge"><?= $e($user['role']) ?></span></span>
				<form method="post" action="<?= $e($base) ?>/logout" class="inline">
					<input type="hidden" name="csrf_token" value="<?= $e($csrf) ?>">
					<button type="submit" class="btn btn-ghost">Déconnexion</button>
				</form>
			</nav>
		<?php endif; ?>
	</header>

	<main class="container">
		<?php if ($flash !== null): ?>
			<div class="alert alert-<?= $e($flash['type']) ?>" role="<?= $flash['type'] === 'error' ? 'alert' : 'status' ?>">
				<strong><?= $e($flashLabels[$flash['type']] ?? '') ?> :</strong> <?= $e($flash['message']) ?>
			</div>
		<?php endif; ?>

		<?= $content /* déjà échappé par la vue */ ?>
	</main>
</body>
</html>
