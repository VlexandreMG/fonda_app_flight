<?php
$nonce = Flight::get('csp_nonce');
$e = fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Liste des commandes</title>
</head>
<body>
    <a href="/commande/create">Créer une nouvelle commande</a>
    <h1>Liste de toutes les commandes</h1>
    <form action="/commande/filter" method="get">
        <label for="dateMin">Date Min:</label>
        <input type="date" name="dateMin" id="" placeholder="dateMin" default="">
        <label for="dateMax">Date Max: </label>
        <input type="date" name="dateMax" id="" placeholder="dateMax" default="">
        <label for="idClient">Client: </label>
        <select name="idClient" id="">
            <option value="">-- Choisir un client --</option>
            <?php foreach($clients as $client){ ?>
            <option value="<?=$client["id"] ?>"><?= $client["nom"]?></option>
            <?php } ?>
        </select>
        <input type="submit" value="Filtrer">
    </form>
    <table border= 1>
        <thead>
            <tr>
                <th>Date</th>
                <th>Client</th>
                <th>Table</th>
                <th>Prix total</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($commandes as $commande): ?>
            <tr>
                <td><?php echo $commande['date']; ?></td>
                <td><?php echo $commande['client']; ?></td>
                <td><?php echo $commande['tableCommande']; ?></td>
                <td><?php echo $commande['prixTotal']; ?></td>
                <td>
                    <a href="/commande/<?= $commande['id'] ?>">Détail</a>
                    <?php if (($user['role'] ?? null) === 'admin'): ?>
                        <a href="/commande/update/<?= (int) $commande['id'] ?>">Modifier</a>
                        <form class="delete-commande-form" action="/commande/<?= (int) $commande['id'] ?>/delete" method="post" style="display:inline">
                            <button type="submit">Supprimer</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <?php if ($totalPages > 1): ?>
        <nav aria-label="Pagination des commandes">
            <?php if ($page > 1): ?>
                <a href="/commande?page=<?= $page - 1 ?>" rel="prev">Précédent</a>
            <?php endif; ?>

            <?php for ($numeroPage = 1; $numeroPage <= $totalPages; $numeroPage++): ?>
                <?php if ($numeroPage === $page): ?>
                    <span aria-current="page"><?= $numeroPage ?></span>
                <?php else: ?>
                    <a href="/commande?page=<?= $numeroPage ?>"><?= $numeroPage ?></a>
                <?php endif; ?>
            <?php endfor; ?>

            <?php if ($page < $totalPages): ?>
                <a href="/commande?page=<?= $page + 1 ?>" rel="next">Suivant</a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
    <script nonce="<?= $e($nonce) ?>">
        document.querySelectorAll('.delete-commande-form').forEach(function (form) {
            form.addEventListener('submit', function (event) {
                if (!window.confirm('Êtes-vous sûr de vouloir supprimer cette commande ?')) {
                    event.preventDefault();
                }
            });
        });
    </script>
</body>
</html>