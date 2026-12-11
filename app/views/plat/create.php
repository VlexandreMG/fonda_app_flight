<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Creation de plat</title>
</head>
<body>
    <a href="/commande">Retour aux commandes</a>
    <h1>Creation d'un plat</h1>
    <form action="/plat/create" method="post">
        <label for="categorieId">Categorie du plat:</label>
        <br>
        <select name="categorieId" id="">
            <?php foreach($categories as $categorie){?>
                  <option value="<?= htmlspecialchars($categorie["id"])?>"><?=htmlspecialchars($categorie["nom"]) ?></option>
          <?php  }?>
          
        </select>
        <br>
        <label for="nomPlat">Nom du plat:</label>
        <br>
        <input type="text" name="nomPlat" id="">
        <br>
        <label for="prixPlat">Prix du plat</label>
        <br>
        <input type="number" name="prixPlat" id="">
        <br>
        <input type="submit" value="Inserer">
        
    </form>
    
</body>
</html>