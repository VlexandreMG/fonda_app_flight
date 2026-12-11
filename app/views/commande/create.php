<?php
/**
 * @var array       $tables
 * @var array       $plats
 * @var array       $clients
 * @var array       $old
 * @var string|null $error
 */
$e = fn($v) => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$nonce = Flight::get('csp_nonce');
$oldIdPlats = isset($old['idPlat']) && is_array($old['idPlat']) ? array_values($old['idPlat']) : [''];
$oldQuantites = isset($old['quantite']) && is_array($old['quantite']) ? array_values($old['quantite']) : [''];
$nbLignes = max(count($oldIdPlats), 1);
$listePlats = [];
foreach ($plats as $plat) {
    $listePlats[] = [
        'id' => (int) $plat['id'],
        'nom' => (string) $plat['nom'],
        'prix' => (string) $plat['prix'],
    ];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nouvelle commande</title>
</head>
<body>
    <h1>Nouvelle commande</h1>

    <?php if ($error !== null): ?>
        <p role="alert"><?= $e($error) ?></p>
    <?php endif; ?>

    <form action="/commande/create" method="post">
        <p>
            <label for="idClient">Client :</label>
            <select id="idClient" name="idClient" required>
                <option value="">-- Choisir un client --</option>
                <?php foreach ($clients as $client): ?>
                    <option value="<?= (int) $client['id'] ?>" <?= (string) ($old['idClient'] ?? '') === (string) $client['id'] ? 'selected' : '' ?>>
                        <?= $e($client['nom']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </p>

        <p>
            <label for="idTable">Table :</label>
            <select id="idTable" name="idTable" required>
                <option value="">-- Choisir une table --</option>
                <?php foreach ($tables as $table): ?>
                    <option value="<?= (int) $table['id'] ?>" <?= (string) ($old['idTable'] ?? '') === (string) $table['id'] ? 'selected' : '' ?>>
                        Table <?= $e($table['numero']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </p>

        <h2>Plats commandés</h2>
        <div id="lignes">
            <?php for ($i = 0; $i < $nbLignes; $i++): ?>
                <?php $idPlatCourant = (string) ($oldIdPlats[$i] ?? ''); ?>
                <?php $quantiteCourante = (string) ($oldQuantites[$i] ?? '1'); ?>
                <div class="ligne">
                    <select name="idPlat[]" required>
                        <option value="">-- Choisir un plat --</option>
                        <?php foreach ($plats as $plat): ?>
                            <option value="<?= (int) $plat['id'] ?>" <?= $idPlatCourant === (string) $plat['id'] ? 'selected' : '' ?>>
                                <?= $e($plat['nom']) ?> (<?= $e($plat['prix']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <input type="number" name="quantite[]" min="1" value="<?= $e($quantiteCourante) ?>" required>
                    <button type="button" class="supprimer">Supprimer</button>
                </div>
            <?php endfor; ?>
        </div>
        <p>
            <button type="button" id="ajouter">Ajouter un plat</button>
        </p>

        <p>
            <button type="submit">Enregistrer la commande</button>
        </p>
    </form>

    <script nonce="<?= $e($nonce) ?>">
        const plats = <?= json_encode($listePlats, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

        function creerLigne() {
            const ligne = document.createElement('div');
            ligne.className = 'ligne';

            const choixPlat = document.createElement('select');
            choixPlat.name = 'idPlat[]';
            choixPlat.required = true;

            const optionVide = document.createElement('option');
            optionVide.value = '';
            optionVide.textContent = '-- Choisir un plat --';
            choixPlat.appendChild(optionVide);

            for (const plat of plats) {
                const option = document.createElement('option');
                option.value = plat.id;
                option.textContent = plat.nom + ' (' + plat.prix + ')';
                choixPlat.appendChild(option);
            }

            const quantite = document.createElement('input');
            quantite.type = 'number';
            quantite.name = 'quantite[]';
            quantite.min = '1';
            quantite.value = '1';
            quantite.required = true;

            const boutonSupprimer = document.createElement('button');
            boutonSupprimer.type = 'button';
            boutonSupprimer.className = 'supprimer';
            boutonSupprimer.textContent = 'Supprimer';

            ligne.appendChild(choixPlat);
            ligne.appendChild(quantite);
            ligne.appendChild(boutonSupprimer);

            return ligne;
        }

        const lignes = document.getElementById('lignes');

        document.getElementById('ajouter').addEventListener('click', function () {
            lignes.appendChild(creerLigne());
        });

        lignes.addEventListener('click', function (event) {
            if (!event.target.classList.contains('supprimer')) {
                return;
            }
            if (lignes.querySelectorAll('.ligne').length > 1) {
                event.target.closest('.ligne').remove();
            }
        });
    </script>
</body>
</html>
