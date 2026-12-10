```php
<?php
require_once "../config/database.php";

$message = "";
$type_message = "";

// Ajouter une réservation
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["ajouter_reservation"])) {

    $client_id = (int)($_POST["client_id"] ?? 0);
    $date = $_POST["date_reservation"] ?? "";
    $heure = $_POST["heure_reservation"] ?? "";
    $nombre = (int)($_POST["nombre_personnes"] ?? 0);

    if ($client_id <= 0 || $date === "" || $heure === "" || $nombre <= 0) {
        $message = "Veuillez remplir tous les champs correctement.";
        $type_message = "error";
    } else {
        $stmt = $conn->prepare("
            SELECT id FROM utilisateurs
            WHERE id = ? AND role = 'client'
        ");
        $stmt->bind_param("i", $client_id);
        $stmt->execute();
        $client = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$client) {
            $message = "Client introuvable.";
            $type_message = "error";
        } else {
            $stmt = $conn->prepare("
                INSERT INTO reservations
                (utilisateur_id, date_reservation, heure_reservation, nombre_personnes)
                VALUES (?, ?, ?, ?)
            ");

            $stmt->bind_param("issi", $client_id, $date, $heure, $nombre);

            if ($stmt->execute()) {
                $message = "Réservation ajoutée avec succès !";
                $type_message = "success";
            } else {
                $message = "Erreur lors de l'ajout.";
                $type_message = "error";
            }

            $stmt->close();
        }
    }
}

// Modifier le statut
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["modifier_statut"])) {

    $id = (int)($_POST["id"] ?? 0);
    $statut = $_POST["statut"] ?? "";

    $statuts = ["en attente", "confirmée", "annulée"];

    if ($id > 0 && in_array($statut, $statuts, true)) {
        $stmt = $conn->prepare("
            UPDATE reservations SET statut = ? WHERE id = ?
        ");
        $stmt->bind_param("si", $statut, $id);

        if ($stmt->execute()) {
            $message = "Statut modifié avec succès !";
            $type_message = "success";
        } else {
            $message = "Erreur lors de la modification.";
            $type_message = "error";
        }

        $stmt->close();
    }
}

// Supprimer une réservation
if (isset($_GET["supprimer"])) {
    $id = (int)$_GET["supprimer"];

    $stmt = $conn->prepare("
        DELETE FROM reservations WHERE id = ?
    ");
    $stmt->bind_param("i", $id);

    if ($stmt->execute() && $stmt->affected_rows > 0) {
        $message = "Réservation supprimée avec succès.";
        $type_message = "success";
    } else {
        $message = "Impossible de supprimer cette réservation.";
        $type_message = "error";
    }

    $stmt->close();
}

// Récupérer les clients
$clients = $conn->query("
    SELECT id, nom FROM utilisateurs
    WHERE role = 'client'
    ORDER BY nom ASC
");

// Récupérer les réservations
$reservations = $conn->query("
    SELECT r.*, u.nom AS client
    FROM reservations r
    INNER JOIN utilisateurs u ON r.utilisateur_id = u.id
    ORDER BY r.date_reservation DESC, r.heure_reservation DESC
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
<title>Gestion des réservations - RestoCare</title>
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
    margin-bottom: 20px;
}

.reservation-form {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 15px;
}

.reservation-form input,
.reservation-form select {
    width: 100%;
    box-sizing: border-box;
    padding: 12px;
    border: 1px solid #ddd;
    border-radius: 8px;
}

.btn-action {
    background: #F28C28;
    color: white;
    border: none;
    padding: 11px 16px;
    border-radius: 8px;
    cursor: pointer;
    font-weight: bold;
}

.btn-action:hover {
    background: #C83E27;
}

.btn-delete {
    color: #C83E27;
    text-decoration: none;
    font-weight: bold;
}

.reservations-table {
    width: 100%;
    border-collapse: collapse;
}

.reservations-table th,
.reservations-table td {
    padding: 14px;
    text-align: left;
    border-bottom: 1px solid #eee;
}

.reservations-table th {
    background: #FFF8EF;
    color: #526B45;
}

.message {
    padding: 12px;
    border-radius: 8px;
    margin-bottom: 20px;
}

.success {
    background: #e6f5e9;
    color: #26733b;
}

.error {
    background: #fde8e5;
    color: #a52d20;
}

.form-statut {
    display: flex;
    gap: 7px;
    align-items: center;
}

.form-statut select {
    padding: 9px;
    border: 1px solid #ddd;
    border-radius: 8px;
}

.table-container {
    overflow-x: auto;
}

@media(max-width: 900px) {
    .reservation-form {
        grid-template-columns: 1fr 1fr;
    }
}

@media(max-width: 600px) {
    .reservation-form {
        grid-template-columns: 1fr;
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
    <a href="reservations.php" class="active">📅 Réservations</a>
    <a href="factures.php">🧾 Facturation</a>

    <div class="sidebar-footer">
        <span>RestoCare</span>
        <small>Gestion intelligente de restaurant</small>
    </div>
</div>

<main class="main-content">

<header class="topbar">
    <div>
        <h1>Gestion des réservations</h1>
        <p>Gérez les réservations de votre restaurant.</p>
    </div>
    <div class="admin">👤 Administrateur</div>
</header>

<?php if ($message !== ""): ?>
    <div class="message <?= e($type_message) ?>">
        <?= e($message) ?>
    </div>
<?php endif; ?>

<div class="page-card">
    <h2>Ajouter une réservation</h2>

    <form method="POST" class="reservation-form">

        <select name="client_id" required>
            <option value="">-- Choisir un client --</option>

            <?php if ($clients): ?>
                <?php while ($client = $clients->fetch_assoc()): ?>
                    <option value="<?= (int)$client["id"] ?>">
                        <?= e($client["nom"]) ?>
                    </option>
                <?php endwhile; ?>
            <?php endif; ?>
        </select>

        <input type="date" name="date_reservation"
               min="<?= date('Y-m-d') ?>" required>

        <input type="time" name="heure_reservation" required>

        <input type="number" name="nombre_personnes"
               min="1" max="30" placeholder="Nombre de personnes" required>

        <button type="submit" name="ajouter_reservation" class="btn-action">
            + Ajouter la réservation
        </button>

    </form>
</div>

<div class="page-card">
    <h2>Liste des réservations</h2>
<div style="display:flex; gap:15px; margin-bottom:20px; flex-wrap:wrap;">

    <input
        type="text"
        id="rechercheReservation"
        placeholder="🔍 Rechercher par nom du client..."
        style="flex:1; min-width:220px; padding:12px;
        border:1px solid #ddd; border-radius:8px;"
    >

    <select
        id="filtreStatut"
        style="padding:12px; border:1px solid #ddd;
        border-radius:8px; min-width:180px;"
    >
        <option value="">Tous les statuts</option>
        <option value="en attente">En attente</option>
        <option value="confirmée">Confirmée</option>
        <option value="annulée">Annulée</option>
    </select>

</div>
    <div class="table-container">
        <table class="reservations-table">
            <thead>
                <tr>
                    <th>N°</th>
                    <th>Client</th>
                    <th>Date</th>
                    <th>Période</th>
                    <th>Heure</th>
                    <th>Personnes</th>
                    <th>Statut</th>
                    <th>Modifier</th>
                    <th>Action</th>
                </tr>
            </thead>

            <tbody>
            <?php if ($reservations && $reservations->num_rows > 0): ?>

                <?php while ($reservation = $reservations->fetch_assoc()): ?>
                    <tr>
                        <td>#<?= (int)$reservation["id"] ?></td>
                        <td><?= e($reservation["client"]) ?></td>
                        <td><?= e($reservation["date_reservation"]) ?></td>

<td>
    <?php
    $aujourdhui = date("Y-m-d");
    $date_res = $reservation["date_reservation"];

    if ($date_res < $aujourdhui) {
        echo '<span style="color:#C83E27;font-weight:bold;">Passée</span>';
    } elseif ($date_res === $aujourdhui) {
        echo '<span style="color:#F28C28;font-weight:bold;">Aujourd’hui</span>';
    } else {
        echo '<span style="color:#526B45;font-weight:bold;">À venir</span>';
    }
    ?>
</td>
                        <td><?= e(substr($reservation["heure_reservation"], 0, 5)) ?></td>
                        <td><?= (int)$reservation["nombre_personnes"] ?></td>
                        <td><?= e($reservation["statut"]) ?></td>

                        <td>
                            <form method="POST" class="form-statut">
                                <input type="hidden" name="id"
                                       value="<?= (int)$reservation["id"] ?>">

                                <select name="statut">
                                    <?php foreach (["en attente", "confirmée", "annulée"] as $s): ?>
                                        <option value="<?= e($s) ?>"
                                            <?= $reservation["statut"] === $s ? "selected" : "" ?>>
                                            <?= e($s) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>

                                <button type="submit" name="modifier_statut"
                                        class="btn-action">
                                    OK
                                </button>
                            </form>
                        </td>

                        <td>
                            <a class="btn-delete"
                               href="reservations.php?supprimer=<?= (int)$reservation["id"] ?>"
                               onclick="return confirm('Supprimer cette réservation ?')">
                                Supprimer
                            </a>
                        </td>
                    </tr>
                <?php endwhile; ?>

            <?php else: ?>
                <tr>
                    <td colspan="9">Aucune réservation enregistrée.</td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

</main>
<script>
const recherche = document.getElementById("rechercheReservation");
const filtre = document.getElementById("filtreStatut");

function filtrerReservations() {
    const texte = recherche.value.toLowerCase().trim();
    const statut = filtre.value.toLowerCase();

    document.querySelectorAll(".reservations-table tbody tr").forEach(ligne => {
        const cellules = ligne.querySelectorAll("td");

        if (cellules.length < 8) return;

        const client = cellules[1].textContent.toLowerCase();
        const statutReservation = cellules[5].textContent.toLowerCase().trim();

        const correspondRecherche = client.includes(texte);
        const correspondStatut = statut === "" || statutReservation === statut;

        ligne.style.display =
            correspondRecherche && correspondStatut ? "" : "none";
    });
}

recherche.addEventListener("input", filtrerReservations);
filtre.addEventListener("change", filtrerReservations);
</script>
</body>
</html>
```