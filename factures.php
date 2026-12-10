```php
<?php
require_once "../config/database.php";

$message = "";

// Récupérer les commandes pour la facturation
$factures = $conn->query("
    SELECT c.id, c.date_commande, c.statut, c.total,
           u.nom AS client, u.email
    FROM commandes c
    INNER JOIN utilisateurs u ON c.utilisateur_id = u.id
    WHERE c.statut != 'annulée'
    ORDER BY c.date_commande DESC
");

function e($valeur) {
    return htmlspecialchars((string)$valeur, ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Facturation - RestoCare</title>

<link rel="stylesheet" href="../assets/css/style.css">

<style>
.page-card {
    background: white;
    padding: 25px;
    border-radius: 15px;
    margin-bottom: 25px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.05);
}

.page-card h2 {
    color: #352A24;
    margin-top: 0;
}

.factures-table {
    width: 100%;
    border-collapse: collapse;
}

.factures-table th,
.factures-table td {
    padding: 15px;
    text-align: left;
    border-bottom: 1px solid #eee;
}

.factures-table th {
    background: #FFF8EF;
    color: #526B45;
}

.montant {
    color: #526B45;
    font-weight: bold;
}

.statut-facture {
    background: #e7f0df;
    color: #526B45;
    padding: 7px 11px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: bold;
}

.btn-imprimer {
    background: #F28C28;
    color: white;
    border: none;
    padding: 9px 14px;
    border-radius: 8px;
    cursor: pointer;
    font-weight: bold;
}

.btn-imprimer:hover {
    background: #C83E27;
}

.statistiques {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 20px;
    margin-bottom: 25px;
}

.stat-box {
    background: white;
    padding: 20px;
    border-radius: 14px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.05);
}

.stat-box h3 {
    color: #777;
    font-size: 14px;
}

.stat-box p {
    color: #526B45;
    font-size: 24px;
    font-weight: bold;
    margin: 8px 0;
}

.table-container {
    overflow-x: auto;
}

@media(max-width: 1000px) {
    .statistiques {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media(max-width: 600px) {
    .statistiques {
        grid-template-columns: 1fr;
    }
}

@media print {
    .sidebar,
    .topbar,
    .statistiques,
    .page-card,
    .btn-imprimer {
        display: none !important;
    }

    #facture-impression {
        display: block !important;
    }
}
</style>
</head>

<body>

<div class="sidebar">
    <div class="logo">🍽️ RestoCare</div>

    <p class="menu-title">MENU PRINCIPAL</p>

    <a href="../index.php">🏠 Tableau de bord</a>
    <a href="plats.php">🍕 Gestion des plats</a>
    <a href="commandes.php">🛒 Commandes</a>
    <a href="clients.php">👥 Clients</a>
    <a href="reservations.php">📅 Réservations</a>
    <a href="factures.php" class="active">🧾 Facturation</a>

    <div class="sidebar-footer">
        <span>RestoCare</span>
        <small>Gestion intelligente de restaurant</small>
    </div>
</div>

<main class="main-content">

<header class="topbar">
    <div>
        <h1>Gestion de la facturation</h1>
        <p>Consultez et imprimez les factures de vos clients.</p>
    </div>

    <div class="admin">👤 Administrateur</div>
</header>

<?php
$nombre_factures = $factures ? $factures->num_rows : 0;
$total_factures = 0;
?>

<?php
$nombre_factures = $factures ? $factures->num_rows : 0;

$total_factures = 0;
$commandes_livrees = 0;
$commandes_non_livrees = 0;
$montant_livre = 0;

if ($factures) {
    while ($f = $factures->fetch_assoc()) {

        $total_factures += (float)$f["total"];

        if ($f["statut"] === "livrée") {
            $commandes_livrees++;
            $montant_livre += (float)$f["total"];
        } else {
            $commandes_non_livrees++;
        }
    }

    $factures->data_seek(0);
}
?>


<div class="statistiques">

    <div class="stat-box">
        <h3>Nombre total de factures</h3>
        <p><?= $nombre_factures ?></p>
    </div>

    <div class="stat-box">
        <h3>Commandes livrées</h3>
        <p><?= $commandes_livrees ?></p>
    </div>

    <div class="stat-box">
        <h3>Commandes non livrées</h3>
        <p><?= $commandes_non_livrees ?></p>
    </div>

    <div class="stat-box">
        <h3>Montant des commandes livrées</h3>
        <p><?= number_format($montant_livre, 2) ?> DT</p>
    </div>

</div>

    <div class="stat-box">
        <h3>Nombre de factures</h3>
        <p><?= $nombre_factures ?></p>
    </div>

    <div class="stat-box">
        <h3>Montant total</h3>
        <p><?= number_format($total_factures, 2) ?> DT</p>
    </div>

    <div class="stat-box">
        <h3>Restaurant</h3>
        <p>RestoCare</p>
    </div>

</div>

<div class="page-card">
    <h2>Liste des factures</h2>
<div style="display:flex; gap:15px; margin-bottom:20px; flex-wrap:wrap;">

    <input
        type="text"
        id="rechercheFacture"
        placeholder="🔍 Rechercher par numéro ou nom du client..."
        style="flex:1; min-width:220px; padding:12px;
        border:1px solid #ddd; border-radius:8px;"
    >

    <select
        id="filtreFacture"
        style="padding:12px; border:1px solid #ddd;
        border-radius:8px; min-width:180px;"
    >
        <option value="">Tous les statuts</option>
        <option value="en attente">En attente</option>
        <option value="en préparation">En préparation</option>
        <option value="prête">Prête</option>
        <option value="livrée">Livrée</option>
    </select>

</div>
    <div class="table-container">

        <table class="factures-table">

            <thead>
                <tr>
                    <th>N° Facture</th>
                    <th>Client</th>
                    <th>Email</th>
                    <th>Date</th>
                    <th>Montant</th>
                    <th>Statut</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>

            <?php if ($factures && $nombre_factures > 0): ?>

                <?php while ($facture = $factures->fetch_assoc()): ?>
                    <?php
$details = [];

$stmt = $conn->prepare("
    SELECT p.nom, d.quantite, d.prix_unitaire
    FROM details_commandes d
    INNER JOIN plats p ON d.plat_id = p.id
    WHERE d.commande_id = ?
");

$stmt->bind_param("i", $facture["id"]);
$stmt->execute();

$resultat_details = $stmt->get_result();

while ($detail = $resultat_details->fetch_assoc()) {
    $details[] = $detail;
}

$stmt->close();
?>

                    <tr>
                        <td>FAC-<?= str_pad($facture["id"], 4, "0", STR_PAD_LEFT) ?></td>

                        <td><?= e($facture["client"]) ?></td>

                        <td><?= e($facture["email"]) ?></td>

                        <td><?= e($facture["date_commande"]) ?></td>

                        <td class="montant">
                            <?= number_format((float)$facture["total"], 2) ?> DT
                        </td>

                        <td>
                            <span class="statut-facture">
                                <?= e($facture["statut"]) ?>
                            </span>
                        </td>

                        <td>
                            <button class="btn-imprimer"
    data-facture="<?= e(json_encode([
        "id" => $facture["id"],
        "client" => $facture["client"],
        "email" => $facture["email"],
        "date" => $facture["date_commande"],
        "total" => $facture["total"],
        "details" => $details
    ], JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_HEX_TAG)) ?>">
    🖨️ Imprimer
</button>
                        </td>
                    </tr>

                <?php endwhile; ?>

            <?php else: ?>

                <tr>
                    <td colspan="7">
                        Aucune facture disponible.
                    </td>
                </tr>

            <?php endif; ?>

            </tbody>

        </table>

    </div>
</div>

<div id="facture-impression" style="display:none;"></div>

</main>

<script>
function echapper(texte) {
    return String(texte).replace(/[&<>"']/g, function(c) {
        return {
            "&": "&amp;",
            "<": "&lt;",
            ">": "&gt;",
            '"': "&quot;",
            "'": "&#39;"
        }[c];
    });
}
document.querySelectorAll(".btn-imprimer").forEach(bouton => {
    bouton.addEventListener("click", function() {
        const data = JSON.parse(this.dataset.facture);
        const lignes = data.details.map(detail => {
            const quantite = Number(detail.quantite);
            const prix = Number(detail.prix_unitaire);
            const sousTotal = quantite * prix;
            return `
                <tr>
                    <td>${echapper(detail.nom)}</td>
                    <td>${quantite}</td>
                    <td>${prix.toFixed(2)} DT</td>
                    <td>${sousTotal.toFixed(2)} DT</td>
                </tr>
            `;
        }).join("");
        const facture = document.getElementById("facture-impression");
        facture.innerHTML = `
            <div style="font-family:Arial;padding:35px;color:#352A24;">
                <h1 style="color:#526B45;text-align:center;">🍽️ RestoCare</h1>
                <h2 style="text-align:center;">FACTURE</h2>
                <hr>
                <p><strong>Numéro :</strong> FAC-${String(data.id).padStart(4, "0")}</p>
                <p><strong>Date :</strong> ${echapper(data.date)}</p>
                <h3>Informations du client</h3>
                <p><strong>Nom :</strong> ${echapper(data.client)}</p>
                <p><strong>Email :</strong> ${echapper(data.email)}</p>
                <h3>Détails de la commande</h3>
                <table style="width:100%;border-collapse:collapse;">
                    <thead>
                        <tr style="background:#FFF1DC;">
                            <th style="padding:12px;">Plat</th>
                            <th style="padding:12px;">Quantité</th>
                            <th style="padding:12px;">Prix unitaire</th>
                            <th style="padding:12px;">Sous-total</th>
                        </tr>
                    </thead>
                    <tbody>${lignes}</tbody>
                </table>
                <h2 style="text-align:right;color:#526B45;margin-top:30px;">
                    Total : ${Number(data.total).toFixed(2)} DT
                </h2>
                <hr>
                <p style="text-align:center;margin-top:50px;">
                    Merci pour votre confiance !
                </p>
            </div>
        `;
        window.print();
    });
});
        </script>
    <script>
const rechercheFacture = document.getElementById("rechercheFacture");
const filtreFacture = document.getElementById("filtreFacture");

function filtrerFactures() {
    const texte = rechercheFacture.value.toLowerCase().trim();
    const statut = filtreFacture.value.toLowerCase();

    document.querySelectorAll(".factures-table tbody tr").forEach(ligne => {
        const cellules = ligne.querySelectorAll("td");

        if (cellules.length < 7) return;

        const contenu = ligne.textContent.toLowerCase();
        const statutLigne = cellules[5].textContent.toLowerCase().trim();

        const correspondRecherche = contenu.includes(texte);
        const correspondStatut = statut === "" || statutLigne === statut;

        ligne.style.display =
            correspondRecherche && correspondStatut ? "" : "none";
    });
}

rechercheFacture.addEventListener("input", filtrerFactures);
filtreFacture.addEventListener("change", filtrerFactures);
</script>    
</body>
</html>
