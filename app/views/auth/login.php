<?php
/**
 * @var callable $e
 * @var string $base
 * @var string $csrf
 * @var string $username   valeur déjà tapée (réaffichée après une erreur)
 * @var string|null $error
 */
?>
<section class="card card-narrow">
	<h1>Connexion</h1>

	<?php if ($error !== null): ?>
		<div class="alert alert-error" role="alert"><strong>Erreur :</strong> <?= $e($error) ?></div>
	<?php endif; ?>

	<form method="post" action="<?= $e($base) ?>/login" novalidate>
		<input type="hidden" name="csrf_token" value="<?= $e($csrf) ?>">

		<div class="field">
			<label for="username">Nom d'utilisateur</label>
			<input type="text" id="username" name="username" value="<?= $e($username) ?>"
				autocomplete="username" maxlength="50" required <?= $username === '' ? 'autofocus' : '' ?>>
		</div>

		<div class="field">
			<label for="password">Mot de passe</label>
			<input type="password" id="password" name="password"
				autocomplete="current-password" maxlength="72" required <?= $username !== '' ? 'autofocus' : '' ?>>
		</div>

		<button type="submit" class="btn btn-primary btn-block">Se connecter</button>
	</form>

	<p class="hint">Pas de compte ? Demandez à un administrateur de vous en créer un.</p>
</section>
