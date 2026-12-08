<?php
/**
 * @var callable $e
 * @var string $base
 * @var string $csrf
 * @var array{username: string, idrole: string} $old
 * @var array<string, string> $errors
 * @var list<array{id: int, nom: string}> $roles
 */

// Affiche l'erreur d'un champ (ou rien)
$fieldError = static function (string $field) use ($errors, $e): string {
	return isset($errors[$field])
		? '<p class="field-error" id="' . $field . '-error">' . $e($errors[$field]) . '</p>'
		: '';
};
$invalid = static fn (string $field): string => isset($errors[$field])
	? 'aria-invalid="true" aria-describedby="' . $field . '-error"'
	: '';
?>
<section class="card card-narrow">
	<h1>Créer un compte</h1>

	<?php if ($errors !== []): ?>
		<div class="alert alert-error" role="alert">
			<strong>Erreur :</strong> le compte n'a pas été créé. Corrigez les champs indiqués ci-dessous.
		</div>
	<?php endif; ?>

	<form method="post" action="<?= $e($base) ?>/register" novalidate>
		<input type="hidden" name="csrf_token" value="<?= $e($csrf) ?>">

		<div class="field">
			<label for="username">Nom d'utilisateur</label>
			<input type="text" id="username" name="username" value="<?= $e($old['username']) ?>"
				autocomplete="off" minlength="3" maxlength="30" pattern="[A-Za-z0-9_.]+" required <?= $invalid('username') ?>>
			<p class="field-help">3 à 30 caractères : lettres sans accent, chiffres, « _ » ou « . ».</p>
			<?= $fieldError('username') ?>
		</div>

		<div class="field">
			<label for="password">Mot de passe</label>
			<input type="password" id="password" name="password"
				autocomplete="new-password" minlength="8" maxlength="72" required <?= $invalid('password') ?>>
			<p class="field-help">8 caractères minimum.</p>
			<?= $fieldError('password') ?>
		</div>

		<div class="field">
			<label for="password_confirm">Confirmer le mot de passe</label>
			<input type="password" id="password_confirm" name="password_confirm"
				autocomplete="new-password" maxlength="72" required <?= $invalid('password_confirm') ?>>
			<?= $fieldError('password_confirm') ?>
		</div>

		<div class="field">
			<label for="idrole">Rôle</label>
			<select id="idrole" name="idrole" required <?= $invalid('idrole') ?>>
				<option value="">— Choisir —</option>
				<?php foreach ($roles as $role): ?>
					<option value="<?= (int) $role['id'] ?>" <?= (string) $role['id'] === $old['idrole'] ? 'selected' : '' ?>>
						<?= $e($role['nom']) ?>
					</option>
				<?php endforeach; ?>
			</select>
			<?= $fieldError('idrole') ?>
		</div>

		<div class="actions">
			<a href="<?= $e($base) ?>/" class="btn btn-ghost">Annuler</a>
			<button type="submit" class="btn btn-primary">Créer le compte</button>
		</div>
	</form>
</section>
