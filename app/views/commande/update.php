<?php
$e = fn($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$nonce = Flight::get('csp_nonce');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Modifier la commande n°<?= (int) $commande['id'] ?></title>
</head>
<body>
    <h1>Modifier la commande n°<?= (int) $commande['id'] ?></h1>

    <form id="updateCommandeForm" action="/commande/update/<?= (int) $commande['id'] ?>" method="post">
        <p>
            <label for="date">Date :</label>
            <input type="date" name="date" id="date" value="<?= $e($commande['date']) ?>" required>
        </p>

        <p>
            <label for="idClient">Client :</label>
            <select name="idClient" id="idClient" required>
                <?php foreach ($clients as $client): ?>
                    <option value="<?= (int) $client['id'] ?>" <?= (int) $client['id'] === (int) $commande['idClient'] ? 'selected' : '' ?>>
                        <?= $e($client['nom']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </p>

        <p>
            <label for="idTable">Table :</label>
            <select name="idTable" id="idTable" required>
                <?php foreach ($tables as $table): ?>
                    <option value="<?= (int) $table['id'] ?>" <?= (int) $table['id'] === (int) $commande['idTable'] ? 'selected' : '' ?>>
                        Table <?= $e($table['numero']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </p>

        <h2>Plats commandés</h2>
        <?php foreach ($commandeDetails as $index => $detail): ?>
            <div class="ligne-commande">
                <input type="hidden" name="idDetail[]" value="<?= (int) $detail['id'] ?>">
                <label for="idPlat<?= (int) $index ?>">Plat :</label>
                <select name="idPlat[]" id="idPlat<?= (int) $index ?>" required>
                    <?php foreach ($plats as $plat): ?>
                        <option value="<?= (int) $plat['id'] ?>" <?= (int) $plat['id'] === (int) $detail['idPlat'] ? 'selected' : '' ?>>
                            <?= $e($plat['nom']) ?> (<?= $e($plat['prix']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>

                <label for="quantite<?= (int) $index ?>">Quantité :</label>
                <input type="number" name="quantite[]" id="quantite<?= (int) $index ?>" min="1" value="<?= (int) $detail['quantite'] ?>" required>
            </div>
        <?php endforeach; ?>

        <button type="submit">Enregistrer les modifications</button>
    </form>

    <script nonce="<?= $e($nonce) ?>">
        document.getElementById('updateCommandeForm').addEventListener('submit', function (event) {
            if (!window.confirm('Confirmer la modification de cette commande ?')) {
                event.preventDefault();
            }
        });
    </script>
</body>
</html>
