<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Modifier un plat</title>
</head>
<body>
    <h1>Modifier un plat</h1>

    <form action="/plat/<?= $plat['id'] ?>/edit" method="post">
        <label for="nomPlat">Nom du plat :</label>
        <input type="text" id="nomPlat" name="nomPlat" value="<?= htmlspecialchars($plat['nomPlat']) ?>">

        <label for="prixPlat">Prix du plat :</label>
        <input type="number" id="prixPlat" name="prixPlat" value="<?= htmlspecialchars($plat['prixPlat']) ?>">
        
        <label for="catPlat">Categorie du plat :</label>
        <select id="catPlat" name="catPlat">
            <?php foreach($categorie as $cat): ?>
                <option value="<?= $cat['id'] ?>" <?= $cat['id'] == $plat['idCategorie'] ? 'selected' : '' ?>><?=htmlspecialchars($cat['nom']) ?></option>
            <?php endforeach; ?>
        </select>

        <button type="submit">Enregistrer</button>
        <a href="/plat">Annuler</a>
    </form>
</body>
</html>