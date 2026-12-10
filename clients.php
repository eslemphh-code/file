
<?php
require_once "../config/database.php";

$message = "";
$client_a_modifier = null;
$type_message = "";

// Ajouter un client
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["ajouter_client"])) {
    $nom = trim($_POST["nom"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $mot_de_passe = $_POST["mot_de_passe"] ?? "";

    if ($nom === "" || $email === "" || $mot_de_passe === "") {
        $message = "Veuillez remplir tous les champs.";
        $type_message = "error";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Adresse email invalide.";
        $type_message = "error";
    } else {
        $hash = password_hash($mot_de_passe, PASSWORD_DEFAULT);

        $stmt = $conn->prepare(
            "INSERT INTO utilisateurs (nom, email, mot_de_passe, role)
             VALUES (?, ?, ?, 'client')"
        );

        $stmt->bind_param("sss", $nom, $email, $hash);

        if ($stmt->execute()) {
            $message = "Client ajouté avec succès !";
            $type_message = "success";
        } else {
            $message = $conn->errno === 1062
                ? "Cette adresse email existe déjà."
                : "Erreur lors de l'ajout du client.";
            $type_message = "error";
        }

        $stmt->close();
    }
}

// Modifier un client
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["modifier_client"])) {

    $id = (int)($_POST["id"] ?? 0);
    $nom = trim($_POST["nom"] ?? "");
    $email = trim($_POST["email"] ?? "");
    $mot_de_passe = $_POST["mot_de_passe"] ?? "";

    if ($id <= 0 || $nom === "" || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = "Veuillez vérifier les informations.";
        $type_message = "error";
    } else {
        $stmt = $conn->prepare(
            "SELECT id FROM utilisateurs
             WHERE email = ? AND id != ?"
        );
        $stmt->bind_param("si", $email, $id);
        $stmt->execute();
        $existant = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($existant) {
            $message = "Cette adresse email est déjà utilisée.";
            $type_message = "error";
        } else {
            if ($mot_de_passe !== "") {
                $hash = password_hash($mot_de_passe, PASSWORD_DEFAULT);

                $stmt = $conn->prepare(
                    "UPDATE utilisateurs
                     SET nom = ?, email = ?, mot_de_passe = ?
                     WHERE id = ? AND role = 'client'"
                );
                $stmt->bind_param("sssi", $nom, $email, $hash, $id);
            } else {
                $stmt = $conn->prepare(
                    "UPDATE utilisateurs
                     SET nom = ?, email = ?
                     WHERE id = ? AND role = 'client'"
                );
                $stmt->bind_param("ssi", $nom, $email, $id);
            }

            if ($stmt->execute()) {
                $message = "Client modifié avec succès !";
                $type_message = "success";
            } else {
                $message = "Erreur lors de la modification.";
                $type_message = "error";
            }

            $stmt->close();
        }
    }
}

// Supprimer un client
if (isset($_GET["supprimer"])) {
    $id = (int) $_GET["supprimer"];

    $stmt = $conn->prepare(
        "DELETE FROM utilisateurs WHERE id = ? AND role = 'client'"
    );
    $stmt->bind_param("i", $id);

    if ($stmt->execute() && $stmt->affected_rows > 0) {
        $message = "Client supprimé avec succès.";
        $type_message = "success";
    } else {
        $message = "Impossible de supprimer ce client. Il possède peut-être des commandes.";
        $type_message = "error";
    }

    $stmt->close();
}

// Récupérer le client à modifier
if (isset($_GET["modifier"])) {
    $id = (int)$_GET["modifier"];

    $stmt = $conn->prepare("
        SELECT id, nom, email
        FROM utilisateurs
        WHERE id = ? AND role = 'client'
    ");

    $stmt->bind_param("i", $id);
    $stmt->execute();

    $client_a_modifier = $stmt->get_result()->fetch_assoc();

    $stmt->close();
}

$clients = $conn->query("
    SELECT u.id, u.nom, u.email, u.date_creation,
           COUNT(c.id) AS nombre_commandes
    FROM utilisateurs u
    LEFT JOIN commandes c ON c.utilisateur_id = u.id
    WHERE u.role = 'client'
    GROUP BY u.id, u.nom, u.email, u.date_creation
    ORDER BY u.id DESC
");

?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestion des clients - RestoCare</title>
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
            margin-top: 0;
            color: #352A24;
        }

        .client-form {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
        }

        .client-form input {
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
            padding: 11px 18px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: bold;
        }

        .btn-delete {
            color: #C83E27;
            font-weight: bold;
            text-decoration: none;
        }

        .clients-table {
            width: 100%;
            border-collapse: collapse;
        }

        .clients-table th,
        .clients-table td {
            padding: 14px;
            border-bottom: 1px solid #eee;
            text-align: left;
        }

        .clients-table th {
            background: #FFF8EF;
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

        @media (max-width: 800px) {
            .client-form {
                grid-template-columns: 1fr;
            }

            .page-card {
                overflow-x: auto;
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
    <a href="clients.php" class="active">👥 Clients</a>
    <a href="reservations.php">📅 Réservations</a>
    <a href="factures.php">🧾 Facturation</a>

    <div class="sidebar-footer">
        <span>RestoCare</span>
        <small>Gestion intelligente de restaurant</small>
    </div>
</div>

<main class="main-content">

    <header class="topbar">
        <div>
            <h1>Gestion des clients</h1>
            <p>Gérez les clients de votre restaurant.</p>
        </div>
        <div class="admin">👤 Administrateur</div>
    </header>

    <?php if ($message !== ""): ?>
        <div class="message <?= htmlspecialchars($type_message) ?>">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <div class="page-card">
    <?php if ($client_a_modifier): ?>

        <h2>Modifier le client</h2>

        <form method="POST" class="client-form">
            <input type="hidden" name="id"
                   value="<?= (int)$client_a_modifier['id'] ?>">

            <input type="text" name="nom"
                   value="<?= htmlspecialchars($client_a_modifier['nom']) ?>"
                   placeholder="Nom du client" required>

            <input type="email" name="email"
                   value="<?= htmlspecialchars($client_a_modifier['email']) ?>"
                   placeholder="Adresse email" required>

            <input type="password" name="mot_de_passe"
                   placeholder="Nouveau mot de passe (facultatif)">

            <button type="submit" name="modifier_client" class="btn-action">
                Enregistrer les modifications
            </button>
        </form>

        <p><a href="clients.php">Annuler</a></p>

    <?php else: ?>

        <h2>Ajouter un nouveau client</h2>

        <form method="POST" class="client-form">
            <input type="text" name="nom" placeholder="Nom du client" required>
            <input type="email" name="email" placeholder="Adresse email" required>
            <input type="password" name="mot_de_passe" placeholder="Mot de passe" required>
            <button type="submit" name="ajouter_client" class="btn-action">
                + Ajouter le client
            </button>
        </form>
    <?php endif; ?>
</div>

<input
    type="text"
    id="rechercheClient"
    placeholder="🔍 Rechercher un client par nom ou email..."
    style="width:100%; padding:13px; margin-bottom:20px;
    border:1px solid #eadfd2; border-radius:9px; box-sizing:border-box;"
>

        <table class="clients-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nom</th>
                    <th>Email</th>
                    <th>Date de création</th>
<th>Commandes</th>
<th>Action</th>
                </tr>
            </thead>

            <tbody>
                <?php if ($clients && $clients->num_rows > 0): ?>
                    <?php while ($client = $clients->fetch_assoc()): ?>
                        <tr>
                            <td><?= (int)$client["id"] ?></td>
                            <td><?= htmlspecialchars($client["nom"]) ?></td>
                            <td><?= htmlspecialchars($client["email"]) ?></td>
                            <td><?= htmlspecialchars($client["date_creation"]) ?></td>
                            <td><?= (int)$client["nombre_commandes"] ?></td>
                            <td>
                              
<a class="btn-action"
   href="clients.php?modifier=<?= (int)$client['id'] ?>"
   style="text-decoration:none;">
    Modifier
</a>

<a class="btn-delete"
   href="clients.php?supprimer=<?= (int)$client['id'] ?>"
   onclick="return confirm('Voulez-vous vraiment supprimer ce client ?')">
    Supprimer
</a>
</td>
</tr>

<?php endwhile; ?>

<?php else: ?>
<tr>
    <td colspan="6">Aucun client enregistré.</td>
</tr>
<?php endif; ?>

</tbody>
</table>
</div>

</main>

<script>
document.getElementById("rechercheClient").addEventListener("input", function() {
    const recherche = this.value.toLowerCase().trim();

    document.querySelectorAll(".clients-table tbody tr").forEach(ligne => {
        ligne.style.display = ligne.textContent.toLowerCase().includes(recherche)
            ? ""
            : "none";
    });
});
</script>
</body>
</html>
 

