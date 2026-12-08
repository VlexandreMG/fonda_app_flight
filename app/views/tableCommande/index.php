<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tables de commande</title>
</head>
<body>
    <h1>Tables de commande</h1>
    <p><a href="/tableCommande/create">Ajouter une table</a></p>

    <?php if (empty($tables)): ?>
        <p>Aucune table n'a encore été créée.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Numéro</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($tables as $table): ?>
                    <tr>
                        <td><?= htmlspecialchars((string) $table['id'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars((string) $table['numero'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td>
                            <a href="/tableCommande/<?= (int) $table['id'] ?>/edit">Modifier</a>
                            <form action="/tableCommande/<?= (int) $table['id'] ?>/delete" method="post" style="display:inline">
                                <button type="submit">Supprimer</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</body>
</html>
