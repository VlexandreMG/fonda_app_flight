<?php
/**
 * @var array      $commande
 * @var array      $details
 * @var array|false $client
 * @var array|false $table
 */
$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Commande n°<?= (int) $commande['id'] ?></title>
</head>
<body>
    <h1>Commande n°<?= (int) $commande['id'] ?></h1>

    <p><strong>Date :</strong> <?= $e($commande['date']) ?></p>
    <p><strong>Client :</strong> <?= $client ? $e($client['nom']) : $e($commande['idClient']) ?></p>
    <p><strong>Table :</strong> <?= $table ? 'Table ' . $e($table['numero']) : $e($commande['idTable']) ?></p>

    <h2>Plats commandés</h2>
    <?php if (empty($details)): ?>
        <p>Aucun plat pour cette commande.</p>
    <?php else: ?>
        <table border="1">
            <thead>
                <tr>
                    <th>Plat</th>
                    <th>Quantité</th>
                    <th>Prix unitaire</th>
                    <th>Sous-total</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($details as $detail): ?>
                    <tr>
                        <td><?= $e($detail['nomPlat']) ?></td>
                        <td><?= (int) $detail['quantite'] ?></td>
                        <td><?= $e($detail['pu']) ?></td>
                        <td><?= $e((float) $detail['pu'] * (int) $detail['quantite']) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="3">Total</th>
                    <th><?= $e($commande['prixTotal']) ?></th>
                </tr>
            </tfoot>
        </table>
    <?php endif; ?>

    <p><a href="/commande/create">Nouvelle commande</a></p>
</body>
</html>
