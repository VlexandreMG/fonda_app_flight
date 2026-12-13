<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Liste des plats</title>
</head>
<body>
    
    <h3>Liste des plats</h3>

    <?php if (empty($plats)): ?>
        <p>Aucun plat dans la liste.</p>
    <?php else: ?>
        <table border=2px>
            <thead>
                <tr>
                    <th>Plat</th>
                    <th>Categorie</th>
                    <th>Prix</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($plats as $plat): ?>
                    <tr>
                        <td><?= htmlspecialchars($plat['nom'])?></td>
                        <td><?= htmlspecialchars($plat['categorie'])?></td>
                        <td><?= htmlspecialchars($plat['prix'])?></td>

                        <td><a href="/plat/<?= $plat['id'] ?>/edit">Modifier</a></td>

                        <td><a href="/plat/<?= (int) $plat['id'] ?>">Detail</a></td>
                        

                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    <?php endif; ?>
</body>
</html>