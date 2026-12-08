<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ajouter une table</title>
</head>
<body>
    <h1>Ajouter une table</h1>

    <?php if ($error !== null): ?>
        <p role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <form action="/tableCommande/create" method="post">
        <label for="numero">Numéro de table :</label>
        <input
            type="number"
            id="numero"
            name="numero"
            min="1"
            required
            value="<?= htmlspecialchars((string) $numero, ENT_QUOTES, 'UTF-8') ?>"
        >
        <button type="submit">Créer</button>
    </form>

    <p><a href="/tableCommande">Retour à la liste</a></p>
</body>
</html>
