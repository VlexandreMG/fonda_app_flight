<?php $nonce = Flight::get('csp_nonce'); ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard</title>
    <style>
        .plat-vendu { max-width: 420px; margin: 0 auto; }
    </style>
</head>
<body>

    <h1>Dashboard</h1>

    <?php if (!empty($commandes)): ?>
        <section class="plat-vendu">
            <h2>Plats les plus vendus</h2>
            <canvas id="platVendu" role="img" aria-label="Graphique des plats les plus vendus"></canvas>
        </section>

        <script nonce="<?= htmlspecialchars((string) $nonce, ENT_QUOTES, 'UTF-8') ?>" src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
        <script nonce="<?= htmlspecialchars((string) $nonce, ENT_QUOTES, 'UTF-8') ?>">
            <?php $nonce = Flight::get('csp_nonce'); ?>
            const platsVendus = <?= json_encode(
                $commandes,
                JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE
            ) ?>;

            new Chart(document.getElementById('platVendu'), {
                type: 'pie',
                data: {
                    labels: platsVendus.map(c => c.nomPlat),
                    datasets: [{
                        data: platsVendus.map(c => Number(c.quantiteTotale)),
                        backgroundColor: [
                            '#2e7d32', '#f9a825', '#c62828', '#1565c0',
                            '#6a1b9a', '#00838f', '#ef6c00', '#546e7a'
                        ]
                    }]
                },
                options: {
                    responsive: true,
                    plugins: { legend: { position: 'bottom' } }
                }
            });
        </script>
    <?php else: ?>
        <p>Aucune commande disponible.</p>
    <?php endif; ?>
</body>
</html>