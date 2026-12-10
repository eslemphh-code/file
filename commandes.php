```php
<?php
require_once "../config/database.php";

$message = "";
$type_message = "success";

// Modifier le statut d'une commande
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["modifier_statut"])) {
    $id = (int) $_POST["id"];
    $statut = $_POST["statut"];

    $statuts_autorises = [
        "en attente",
        "en préparation",
        "prête",
        "livrée",
        "annulée"
    ];

    if (in_array($statut, $statuts_autorises, true)) {
        $stmt = $conn->prepare("UPDATE commandes SET statut = ? WHERE id = ?");
        $stmt->bind_param("si", $statut, $id);

        if ($stmt->execute() && $stmt->affected_rows >= 0) {
            $message = "Statut de la commande mis à jour !";
        } else {
            $message = "Erreur pendant la modification.";
            $type_message = "error";
        }

        $stmt->close();
    } else {
        $message = "Statut invalide.";
        $type_message = "error";
    }
}

// Ajouter une nouvelle commande
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["ajouter_commande"])) {

    $client_id = (int)($_POST["client_id"] ?? 0);
    $plats_ids = $_POST["plat_id"] ?? [];
    $quantites = $_POST["quantite"] ?? [];

    if ($client_id <= 0 || empty($plats_ids)) {
        $message = "Veuillez choisir un client et au moins un plat.";
        $type_message = "error";
    } else {
        try {
            // Vérifier le client
            $stmt = $conn->prepare(
                "SELECT id FROM utilisateurs WHERE id = ? AND role = 'client'"
            );
            $stmt->bind_param("i", $client_id);
            $stmt->execute();
            $client = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$client) {
                throw new Exception("Client introuvable.");
            }

            $articles = [];
            $total = 0;

            // Vérifier les plats et calculer le total
            foreach ($plats_ids as $i => $plat_id) {
                $plat_id = (int)$plat_id;
                $qte = (int)($quantites[$i] ?? 0);

                if ($plat_id <= 0 || $qte <= 0) {
                    throw new Exception("Plat ou quantité invalide.");
                }

                $stmt = $conn->prepare(
                    "SELECT prix FROM plats WHERE id = ? AND disponible = 1"
                );
                $stmt->bind_param("i", $plat_id);
                $stmt->execute();
                $plat = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if (!$plat) {
                    throw new Exception("Un plat sélectionné est indisponible.");
                }

                $prix = (float)$plat["prix"];
                $total += $prix * $qte;

                $articles[] = [
                    "plat_id" => $plat_id,
                    "quantite" => $qte,
                    "prix" => $prix
                ];
            }

            // Enregistrer la commande et ses détails
            $conn->begin_transaction();

            $stmt = $conn->prepare(
                "INSERT INTO commandes (utilisateur_id, date_commande, statut, total)
                 VALUES (?, NOW(), 'en attente', ?)"
            );
            $stmt->bind_param("id", $client_id, $total);
            $stmt->execute();

            $commande_id = $conn->insert_id;
            $stmt->close();

            $stmt = $conn->prepare(
                "INSERT INTO details_commandes
                 (commande_id, plat_id, quantite, prix_unitaire)
                 VALUES (?, ?, ?, ?)"
            );

            foreach ($articles as $article) {
                $stmt->bind_param(
                    "iiid",
                    $commande_id,
                    $article["plat_id"],
                    $article["quantite"],
                    $article["prix"]
                );
                $stmt->execute();
            }

            $stmt->close();
            $conn->commit();

            $message = "Commande ajoutée avec succès !";
            $type_message = "success";

        } catch (Throwable $e) {
            $conn->rollback();
            $message = "Erreur : " . $e->getMessage();
            $type_message = "error";
        }
    }
}

// Supprimer une commande
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["supprimer_commande"])) {

    $id = (int)($_POST["id"] ?? 0);

    if ($id > 0) {
        try {
            $conn->begin_transaction();

            // Supprimer les détails de la commande
            $stmt = $conn->prepare(
                "DELETE FROM details_commandes WHERE commande_id = ?"
            );
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $stmt->close();

            // Supprimer la commande
            $stmt = $conn->prepare(
                "DELETE FROM commandes WHERE id = ?"
            );
            $stmt->bind_param("i", $id);
            $stmt->execute();

            if ($stmt->affected_rows > 0) {
                $conn->commit();
                $message = "Commande supprimée avec succès !";
                $type_message = "success";
            } else {
                $conn->rollback();
                $message = "Commande introuvable.";
                $type_message = "error";
            }

            $stmt->close();

        } catch (Throwable $e) {
            $conn->rollback();
            $message = "Impossible de supprimer cette commande.";
            $type_message = "error";
        }
    }
}

// Récupérer les commandes

$sql = "
    SELECT c.id, c.date_commande, c.statut, c.total,
           u.nom AS client
    FROM commandes c
    LEFT JOIN utilisateurs u ON c.utilisateur_id = u.id
    ORDER BY c.date_commande DESC
";

$commandes = $conn->query($sql);

function e($valeur) {
    return htmlspecialchars((string)$valeur, ENT_QUOTES, "UTF-8");
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des commandes - RestoCare</title>
    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        .page-card {
            background: white;
            padding: 25px;
            border-radius: 16px;
            margin-bottom: 25px;
            box-shadow: 0 4px 15px rgba(53,42,36,0.06);
        }

        .page-card h2 {
            color: #352A24;
            margin-bottom: 20px;
        }

        .commandes-table {
            width: 100%;
            border-collapse: collapse;
        }

        .commandes-table th,
        .commandes-table td {
            padding: 14px;
            text-align: left;
            border-bottom: 1px solid #f0e8df;
        }

        .commandes-table th {
            color: #526B45;
            background: #FFF8EF;
        }

        .statut {
            display: inline-block;
            padding: 7px 11px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }

        .attente {
            background: #fff1c9;
            color: #8b6500;
        }

        .preparation {
            background: #ffe3ce;
            color: #b45a18;
        }

        .prete {
            background: #e7f0df;
            color: #526B45;
        }

        .livree {
            background: #dff2e7;
            color: #26734d;
        }

        .annulee {
            background: #fde4df;
            color: #C83E27;
        }

        .form-statut {
            display: flex;
            gap: 7px;
            align-items: center;
        }

        .form-statut select {
            padding: 9px;
            border: 1px solid #eadfd2;
            border-radius: 8px;
            background: white;
        }

        .btn-update {
            background: #F28C28;
            color: white;
            border: none;
            padding: 9px 12px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: bold;
        }

        .btn-update:hover {
            background: #C83E27;
        }

        .message {
            padding: 13px;
            border-radius: 9px;
            margin-bottom: 20px;
        }

        .success {
            background: #edf5e9;
            color: #526B45;
        }

        .error {
            background: #fdebe7;
            color: #C83E27;
        }

        .details-btn {
            background: #FFF1DC;
            color: #A85D1B;
            border: none;
            padding: 8px 12px;
            border-radius: 8px;
            cursor: pointer;
        }

        .details-content {
            display: none;
            background: #FFF8EF;
            padding: 15px;
            border-radius: 10px;
            margin-top: 10px;
        }

        .details-content p {
            margin: 7px 0;
        }

        .table-container {
            overflow-x: auto;
        }

        @media (max-width: 700px) {
            .form-statut {
                flex-direction: column;
                align-items: flex-start;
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
    <a href="commandes.php" class="active">🛒 Commandes</a>
    <a href="clients.php">👥 Clients</a>
    <a href="reservations.php">📅 Réservations</a>
    <a href="factures.php">🧾 Facturation</a>

    <div class="sidebar-footer">
        <span>RestoCare</span>
        <small>Gestion intelligente de restaurant</small>
    </div>
</div>


<div class="main-content">

   
<header class="topbar">
    <div>
        <h1>Gestion des commandes</h1>
        <p>Gérez et suivez les commandes de votre restaurant.</p>
    </div>
    <div class="admin">👤 Administrateur</div>
</header>

    <?php if ($message !== ""): ?>
        <div class="message <?= e($type_message) ?>">
            <?= e($message) ?>
        </div>
    <?php endif; ?>

<?php
$clients = $conn->query("
    SELECT id, nom
    FROM utilisateurs
    WHERE role = 'client'
    ORDER BY nom ASC
");

$plats = $conn->query("
    SELECT id, nom, prix
    FROM plats
    WHERE disponible = 1
    ORDER BY nom ASC
");
?>

<div class="page-card">
    <h2>Ajouter une nouvelle commande</h2>

    <form method="POST" action="commandes.php">

        <label>Choisir le client</label>
        <select name="client_id" required>
            <option value="">-- Sélectionner un client --</option>
            <?php if ($clients): ?>
                <?php while ($client = $clients->fetch_assoc()): ?>
                    <option value="<?= (int)$client['id'] ?>">
                        <?= e($client['nom']) ?>
                    </option>
                <?php endwhile; ?>
            <?php endif; ?>
        </select>

        <div id="liste-plats">
            <div class="ligne-plat">
                <label>Choisir un plat</label>
                <select name="plat_id[]" required>
                    <option value="">-- Sélectionner un plat --</option>
                    <?php if ($plats): ?>
                        <?php while ($plat = $plats->fetch_assoc()): ?>
                            <option value="<?= (int)$plat['id'] ?>">
                                <?= e($plat['nom']) ?> -
                                <?= number_format((float)$plat['prix'], 2) ?> DT
                            </option>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </select>

                <label>Quantité</label>
                <input type="number" name="quantite[]" min="1" value="1" required>
            </div>
        </div>

     <button type="button" class="btn-update"
        onclick="alert('Le bouton fonctionne !'); ajouterLignePlat();">
    + Ajouter un autre plat
</button>

        <br><br>

        <button type="submit" name="ajouter_commande" class="btn-update">
            Ajouter la commande
        </button>

    </form>
</div>

    <div class="page-card">
    <h2>Liste des commandes</h2>

    <input
        type="text"
        id="rechercheCommande"
        placeholder="🔍 Rechercher par numéro ou nom du client..."
        style="width:100%; padding:13px; margin-bottom:20px;
        border:1px solid #eadfd2; border-radius:9px; box-sizing:border-box;"
    >

<select id="filtreStatut"
    style="width:100%; padding:13px; margin-bottom:20px;
    border:1px solid #eadfd2; border-radius:9px;">

    <option value="">Tous les statuts</option>
    <option value="en attente">En attente</option>
    <option value="en préparation">En préparation</option>
    <option value="prête">Prête</option>
    <option value="livrée">Livrée</option>
    <option value="annulée">Annulée</option>
</select>

        <div class="table-container">
            <table class="commandes-table">
                <thead>
                    <tr>
                        <th>N°</th>
                        <th>Client</th>
                        <th>Date</th>
                        <th>Total</th>
                        <th>Statut</th>
                        <th>Modifier le statut</th>
                        <th>Détails</th>
                         <th>Action</th>
                    </tr>
                </thead>

                <tbody>
                <?php if ($commandes && $commandes->num_rows > 0): ?>

                    <?php while ($commande = $commandes->fetch_assoc()): ?>

                        <?php
                        $classes = [
                            "en attente" => "attente",
                            "en préparation" => "preparation",
                            "prête" => "prete",
                            "livrée" => "livree",
                            "annulée" => "annulee"
                        ];

                        $classe = $classes[$commande["statut"]] ?? "attente";
                        ?>

                        <tr>
                            <td>#<?= (int)$commande["id"] ?></td>

                            <td><?= e($commande["client"] ?? "Client inconnu") ?></td>

                            <td><?= e($commande["date_commande"]) ?></td>

                            <td><?= number_format((float)$commande["total"], 2) ?> DT</td>

                            <td>
                                <span class="statut <?= $classe ?>">
                                    <?= e($commande["statut"]) ?>
                                </span>
                            </td>

                            <td>
                                <form method="POST" action="commandes.php" class="form-statut">
                                    <input type="hidden" name="id" value="<?= (int)$commande["id"] ?>">

                                    <select name="statut">
                                        <?php foreach ([
                                            "en attente",
                                            "en préparation",
                                            "prête",
                                            "livrée",
                                            "annulée"
                                        ] as $s): ?>
                                            <option value="<?= e($s) ?>"
                                                <?= $commande["statut"] === $s ? "selected" : "" ?>>
                                                <?= e($s) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>

                                    <button type="submit" name="modifier_statut" class="btn-update">
                                        Enregistrer
                                    </button>
                                </form>
                            </td>

                            <td>
                                <button
                                    type="button"
                                    class="details-btn"
                                    onclick="afficherDetails(<?= (int)$commande['id'] ?>)">
                                    Voir détails
                                </button>

                                <div class="details-content" id="details-<?= (int)$commande['id'] ?>">
                                    <?php
                                    $stmt = $conn->prepare("
                                        SELECT d.quantite, d.prix_unitaire, p.nom
                                        FROM details_commandes d
                                        LEFT JOIN plats p ON d.plat_id = p.id
                                        WHERE d.commande_id = ?
                                    ");

                                    $id_commande = (int)$commande["id"];
                                    $stmt->bind_param("i", $id_commande);
                                    $stmt->execute();
                                    $details = $stmt->get_result();

                                    if ($details->num_rows > 0):
                                        while ($detail = $details->fetch_assoc()):
                                    ?>
                                            <p>
                                                <?= e($detail["nom"] ?? "Plat supprimé") ?>
                                                — Quantité : <?= (int)$detail["quantite"] ?>
                                                — Prix : <?= number_format((float)$detail["prix_unitaire"], 2) ?> DT
                                            </p>
                                    <?php
                                        endwhile;
                                    else:
                                    ?>
                                        <p>Aucun détail disponible pour cette commande.</p>
                                    <?php
                                    endif;
                                    $stmt->close();
                                    ?>
                                </div>
                            </td>

<td>
    <form method="POST" action="commandes.php"
          onsubmit="return confirm('Voulez-vous vraiment supprimer cette commande ?');">

        <input type="hidden" name="id"
               value="<?= (int)$commande['id'] ?>">

        <button type="submit" name="supprimer_commande"
                class="btn-update"
                style="background:#C83E27;">
            🗑️ Supprimer
        </button>

    </form>
</td>

                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>
                    <tr>
                        <td colspan="8">Aucune commande enregistrée pour le moment.</td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<script>


// Ajouter plusieurs plats dans une commande
function ajouterLignePlat() {
    const liste = document.getElementById("liste-plats");
    const modele = liste.querySelector(".ligne-plat");

    if (!liste || !modele) {
        alert("Erreur : formulaire des plats introuvable.");
        return;
    }

    const nouvelleLigne = modele.cloneNode(true);

    const select = nouvelleLigne.querySelector('select[name="plat_id[]"]');
    const quantite = nouvelleLigne.querySelector('input[name="quantite[]"]');

    select.selectedIndex = 0;
    quantite.value = 1;

    const bouton = document.createElement("button");
    bouton.type = "button";
    bouton.className = "btn-update";
    bouton.style.background = "#C83E27";
    bouton.style.marginTop = "10px";
    bouton.textContent = "❌ Supprimer ce plat";

    bouton.onclick = function () {
        nouvelleLigne.remove();
    };

    nouvelleLigne.appendChild(bouton);
    nouvelleLigne.style.marginTop = "15px";
    liste.appendChild(nouvelleLigne);
}

// Afficher les détails d'une commande
function afficherDetails(id) {
    const details = document.getElementById("details-" + id);

    if (details) {
        details.style.display =
            details.style.display === "block" ? "none" : "block";
    }
}

// Recherche et filtre des commandes
const rechercheCommande = document.getElementById("rechercheCommande");
const filtreStatut = document.getElementById("filtreStatut");

function filtrerCommandes() {
    const recherche = rechercheCommande.value.toLowerCase().trim();
    const statut = filtreStatut.value.toLowerCase();

    const lignes = document.querySelectorAll(".commandes-table tbody tr");

    lignes.forEach(ligne => {
        const contenu = ligne.textContent.toLowerCase();
        const celluleStatut = ligne.querySelector(".statut");

        const statutCommande = celluleStatut
            ? celluleStatut.textContent.trim().toLowerCase()
            : "";

        const correspondRecherche = contenu.includes(recherche);
        const correspondStatut = statut === "" || statutCommande === statut;

        ligne.style.display =
            correspondRecherche && correspondStatut ? "" : "none";
    });
}

rechercheCommande.addEventListener("input", filtrerCommandes);
filtreStatut.addEventListener("change", filtrerCommandes);


</script>

</body>
</html>
```