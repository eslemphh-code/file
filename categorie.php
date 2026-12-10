```php
<?php
require_once "../config/database.php";

$message = "";
$type_message = "success";
$nom = "";
$description = "";
$id_modification = 0;

// Ajouter une catégorie
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["ajouter"])) {
    $nom = trim($_POST["nom"]);
    $description = trim($_POST["description"]);

    if ($nom === "") {
        $message = "Le nom de la catégorie est obligatoire.";
        $type_message = "error";
    } else {
        $stmt = $conn->prepare("INSERT INTO categories (nom, description) VALUES (?, ?)");
        $stmt->bind_param("ss", $nom, $description);

        if ($stmt->execute()) {
            $message = "Catégorie ajoutée avec succès !";
            $nom = "";
            $description = "";
        } else {
            $message = "Erreur : cette catégorie existe peut-être déjà.";
            $type_message = "error";
        }
        $stmt->close();
    }
}

// Modifier une catégorie
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["modifier"])) {
    $id = (int) $_POST["id"];
    $nom = trim($_POST["nom"]);
    $description = trim($_POST["description"]);

    if ($nom === "") {
        $message = "Le nom de la catégorie est obligatoire.";
        $type_message = "error";
        $id_modification = $id;
    } else {
        $stmt = $conn->prepare("UPDATE categories SET nom = ?, description = ? WHERE id = ?");
        $stmt->bind_param("ssi", $nom, $description, $id);

        if ($stmt->execute()) {
            $message = "Catégorie modifiée avec succès !";
        } else {
            $message = "Erreur pendant la modification.";
            $type_message = "error";
            $id_modification = $id;
        }
        $stmt->close();
    }
}

// Supprimer une catégorie
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["supprimer"])) {
    $id = (int) $_POST["id"];

    $stmt = $conn->prepare("SELECT COUNT(*) AS total FROM plats WHERE categorie_id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $resultat = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($resultat["total"] > 0) {
        $message = "Impossible de supprimer cette catégorie : elle est utilisée par des plats.";
        $type_message = "error";
    } else {
        $stmt = $conn->prepare("DELETE FROM categories WHERE id = ?");
        $stmt->bind_param("i", $id);

        if ($stmt->execute() && $stmt->affected_rows > 0) {
            $message = "Catégorie supprimée avec succès !";
        } else {
            $message = "Catégorie introuvable ou suppression impossible.";
            $type_message = "error";
        }
        $stmt->close();
    }
}

// Charger une catégorie à modifier
if (isset($_GET["modifier"])) {
    $id_modification = (int) $_GET["modifier"];

    $stmt = $conn->prepare("SELECT * FROM categories WHERE id = ?");
    $stmt->bind_param("i", $id_modification);
    $stmt->execute();
    $categorie = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if ($categorie) {
        $nom = $categorie["nom"];
        $description = $categorie["description"];
    } else {
        $id_modification = 0;
    }
}

// Liste des catégories
$categories = $conn->query("
    SELECT c.*, COUNT(p.id) AS nombre_plats
    FROM categories c
    LEFT JOIN plats p ON p.categorie_id = c.id
    GROUP BY c.id
    ORDER BY c.id DESC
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
    <title>Gestion des catégories - RestoCare</title>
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

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 15px;
        }

        .form-grid input,
        .form-grid textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #eadfd2;
            border-radius: 9px;
            font-size: 14px;
            box-sizing: border-box;
        }

        .form-grid textarea {
            min-height: 45px;
            resize: vertical;
        }

        .btn-add {
            background: #F28C28;
            color: white;
            border: none;
            padding: 12px 22px;
            border-radius: 9px;
            cursor: pointer;
            font-weight: bold;
            margin-top: 15px;
        }

        .btn-add:hover {
            background: #C83E27;
        }

        .categories-table {
            width: 100%;
            border-collapse: collapse;
        }

        .categories-table th,
        .categories-table td {
            padding: 14px;
            text-align: left;
            border-bottom: 1px solid #f0e8df;
        }

        .categories-table th {
            color: #526B45;
            background: #FFF8EF;
        }

        .btn-edit, .btn-delete {
            padding: 8px 12px;
            border: none;
            border-radius: 7px;
            cursor: pointer;
            text-decoration: none;
            font-size: 13px;
        }

        .btn-edit {
            background: #F4C542;
            color: #352A24;
        }

        .btn-delete {
            background: #C83E27;
            color: white;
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

        .actions {
            display: flex;
            gap: 8px;
            align-items: center;
        }

        @media (max-width: 700px) {
            .form-grid {
                grid-template-columns: 1fr;
            }

            .table-container {
                overflow-x: auto;
            }
        }
    </style>
</head>

<body>

<div class="sidebar">
    <h2>RestoCare</h2>
    <a href="../index.php">Tableau de bord</a>
    <a href="plats.php">Gestion des plats</a>
    <a href="categories.php">Gestion des catégories</a>
    <a href="commandes.php">Commandes</a>
    <a href="clients.php">Clients</a>
    <a href="reservations.php">Réservations</a>
    <a href="facturation.php">Facturation</a>
</div>

<div class="main-content">

    <div class="topbar">
        <h1>Gestion des catégories</h1>
    </div>

    <?php if ($message !== ""): ?>
        <div class="message <?= e($type_message) ?>">
            <?= e($message) ?>
        </div>
    <?php endif; ?>

    <div class="page-card">
        <h2>
            <?= $id_modification > 0 ? "Modifier une catégorie" : "Ajouter une catégorie" ?>
        </h2>

        <form method="POST" action="categories.php<?= $id_modification > 0 ? '?modifier=' . $id_modification : '' ?>">
            <?php if ($id_modification > 0): ?>
                <input type="hidden" name="id" value="<?= $id_modification ?>">
            <?php endif; ?>

            <div class="form-grid">
                <input
                    type="text"
                    name="nom"
                    placeholder="Nom de la catégorie"
                    value="<?= e($nom) ?>"
                    required
                >

                <textarea
                    name="description"
                    placeholder="Description de la catégorie"
                ><?= e($description) ?></textarea>
            </div>

            <?php if ($id_modification > 0): ?>
                <button type="submit" name="modifier" class="btn-add">Enregistrer les modifications</button>
                <a href="categories.php" class="btn-edit">Annuler</a>
            <?php else: ?>
                <button type="submit" name="ajouter" class="btn-add">Ajouter la catégorie</button>
            <?php endif; ?>
        </form>
    </div>

    <div class="page-card">
        <h2>Liste des catégories</h2>

        <div class="table-container">
            <table class="categories-table">
                <thead>
                    <tr>
                        <th>Nom</th>
                        <th>Description</th>
                        <th>Nombre de plats</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if ($categories && $categories->num_rows > 0): ?>
                        <?php while ($cat = $categories->fetch_assoc()): ?>
                            <tr>
                                <td><?= e($cat["nom"]) ?></td>
                                <td><?= e($cat["description"]) ?></td>
                                <td><?= (int)$cat["nombre_plats"] ?></td>
                                <td>
                                    <div class="actions">
                                        <a
                                            href="categories.php?modifier=<?= (int)$cat["id"] ?>"
                                            class="btn-edit"
                                        >Modifier</a>

                                        <form method="POST" action="categories.php"
                                              onsubmit="return confirm('Voulez-vous vraiment supprimer cette catégorie ?');">
                                            <input type="hidden" name="id" value="<?= (int)$cat["id"] ?>">
                                            <button type="submit" name="supprimer" class="btn-delete">
                                                Supprimer
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4">Aucune catégorie disponible.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

</body>
</html>
```