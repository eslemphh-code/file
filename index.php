```php

<?php
require_once "config/database.php";

function compter($conn, $sql) {
    $resultat = $conn->query($sql);
    return $resultat ? $resultat->fetch_row()[0] : 0;
}

// Statistiques générales
$commandes = compter($conn, "SELECT COUNT(*) FROM commandes");
$plats = compter($conn, "SELECT COUNT(*) FROM plats WHERE disponible = 1");
$clients = compter($conn, "SELECT COUNT(*) FROM utilisateurs WHERE role = 'client'");

// Chiffre d'affaires sans les commandes annulées
// Chiffre d'affaires des commandes livrées
$resultat = $conn->query("
    SELECT COALESCE(SUM(total), 0) AS chiffre_affaires
    FROM commandes
    WHERE statut = 'livrée'
");

$chiffre_affaires = $resultat
    ? $resultat->fetch_assoc()['chiffre_affaires']
    : 0;

// Commandes des six derniers mois
$commandes_mois = $conn->query("
    SELECT DATE_FORMAT(date_commande, '%m/%Y') AS mois,
           COUNT(*) AS nombre
    FROM commandes
    WHERE date_commande >= DATE_SUB(CURDATE(), INTERVAL 5 MONTH)
    GROUP BY YEAR(date_commande), MONTH(date_commande)
    ORDER BY YEAR(date_commande), MONTH(date_commande)
");

$labels_mois = [];
$valeurs_commandes = [];

if ($commandes_mois) {
    while ($ligne = $commandes_mois->fetch_assoc()) {
        $labels_mois[] = $ligne['mois'];
        $valeurs_commandes[] = (int)$ligne['nombre'];
    }
}

// Les cinq plats les plus commandés
$top_plats = $conn->query("
    SELECT p.nom, SUM(d.quantite) AS quantite_totale
    FROM details_commandes d
    INNER JOIN plats p ON p.id = d.plat_id
    INNER JOIN commandes c ON c.id = d.commande_id
    WHERE c.statut != 'annulée'
    GROUP BY p.id, p.nom
    ORDER BY quantite_totale DESC
    LIMIT 5
");

$labels_plats = [];
$valeurs_plats = [];

if ($top_plats) {
    while ($ligne = $top_plats->fetch_assoc()) {
        $labels_plats[] = $ligne['nom'];
        $valeurs_plats[] = (int)$ligne['quantite_totale'];
    }
}
?>


<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>chez moi - Tableau de bord</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<div class="sidebar">
    <div class="logo">🍽️ chez moi</div>
    <p class="menu-title">MENU PRINCIPAL</p>

    <a href="index.php" class="active">🏠 Tableau de bord</a>
    <a href="pages/plats.php">🍕 Gestion des plats</a>
    <a href="pages/commandes.php">🛒 Commandes</a>
    <a href="pages/clients.php">👥 Clients</a>
    <a href="pages/reservations.php">📅 Réservations</a>
    <a href="pages/factures.php">🧾 Facturation</a>

    <div class="sidebar-footer">
        <span>chez moi</span>
        <small>Gestion intelligente de chez moiaurant</small>
    </div>
</div>

<main class="main-content">

    <header class="topbar">
        <div>
            <h1>Tableau de bord</h1>
            <p>Bienvenue dans votre espace de gestion !</p>
        </div>
        <div class="admin">👤 Administrateur</div>
    </header>

    <section class="welcome">
        <div>
            <h2>Bienvenue chez moi !</h2>
            <p>Gérez votre chez moiaurant simplement et efficacement.</p>
        </div>
        <span class="welcome-icon">🍽️</span>
    </section>

    <h2 class="section-title">Vue générale</h2>

    <section class="stats">
        <div class="stat-card red">
            <span class="stat-icon">🛒</span>
            <p>Total des commandes</p>
            <h2><?= $commandes ?></h2>
        </div>

        <div class="stat-card orange">
            <span class="stat-icon">🍕</span>
            <p>Plats disponibles</p>
            <h2><?= $plats ?></h2>
        </div>

        <div class="stat-card yellow">
            <span class="stat-icon">👥</span>
            <p>Utilisateurs</p>
            <h2><?= $clients ?></h2>
        </div>

        <div class="stat-card green">
            <span class="stat-icon">💰</span>
            <p>Chiffre d'affaires</p>
            <h2><?= number_format((float)$chiffre_affaires, 2, ',', ' ') ?> DT</h2>
        </div>
    </section>

<section class="bottom-section">
    <div class="info-card">
        <h3>📈 Commandes par mois</h3>
        <canvas id="graphiqueCommandes"></canvas>
    </div>

    <div class="info-card">
        <h3>🏆 Plats les plus commandés</h3>
        <canvas id="graphiquePlats"></canvas>
    </div>
</section>

    <section class="bottom-section">
        <div class="info-card">
            <h3>📊 Activité du restaurant</h3>
            <p>Voici le résumé de votre activité actuelle.</p>
            <ul>
                <li>Commandes enregistrées : <strong><?= $commandes ?></strong></li>
                <li>Plats dans le menu : <strong><?= $plats ?></strong></li>
                <li>Utilisateurs inscrits : <strong><?= $clients ?></strong></li>
            </ul>
        </div>

        <div class="info-card">
            <h3>✨ chez moi</h3>
            <p>Votre espace centralisé pour gérer les activités de votre restaurant.</p>
            <div class="status">● Système opérationnel</div>
        </div>
    </section>

    <footer>© 2026 chez moi - Tous droits réservés</footer>

</main>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
const labelsMois = <?= json_encode($labels_mois, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
const valeursCommandes = <?= json_encode($valeurs_commandes) ?>;

const labelsPlats = <?= json_encode($labels_plats, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
const valeursPlats = <?= json_encode($valeurs_plats) ?>;

new Chart(document.getElementById('graphiqueCommandes'), {
    type: 'bar',
    data: {
        labels: labelsMois,
        datasets: [{
            label: 'Nombre de commandes',
            data: valeursCommandes,
            backgroundColor: '#2586d9',
            borderRadius: 6
        }]
    },
    options: {
        responsive: true,
        plugins: {
            legend: { display: false }
        }
    }
});

new Chart(document.getElementById('graphiquePlats'), {
    type: 'doughnut',
    data: {
        labels: labelsPlats,
        datasets: [{
            data: valeursPlats,
            backgroundColor: [
                '#2586d9',
                '#f39c12',
                '#e74c3c',
                '#2ecc71',
                '#9b59b6'
            ]
        }]
    },
    options: {
        responsive: true
    }
});
</script>
</body>
</html>
```