<?php
/**
 * @var callable $e
 * @var string $base
 * @var array $user
 */
?>
<section class="card">
	<h1>Bonjour, <?= $e($user['username']) ?></h1>
	<p>Vous êtes connecté avec le rôle <span class="badge"><?= $e($user['role']) ?></span>.</p>

	<?php if ($user['role'] === 'admin'): ?>
		<p><a href="<?= $e($base) ?>/register" class="btn btn-primary">Créer un compte</a></p>
	<?php endif; ?>
</section>
