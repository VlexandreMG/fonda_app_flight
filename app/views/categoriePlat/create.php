<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Création du catégorie Plat</title>
</head>
<body>
    <h1>Création du catégorie Plat</h1>
    <form action="/categoriePlat/create" method="POST">
        <label for="nomCategorie">Nom du catégorie Plat:</label>
        <input type="text" id="nomCategorie" name="nomCategorie" required>
        <button type="submit">Créer</button>
    </form>
    
</body>
</html>