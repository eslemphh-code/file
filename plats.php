```php
<?php
require_once "../config/database.php";

$message = "";

function televerserImage($fichier, &$erreur) {
    if (!isset($fichier) || $fichier['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($fichier['error'] !== UPLOAD_ERR_OK) {
        $erreur = "Erreur lors du téléchargement de la photo.";
        return null;
    }

    if ($fichier['size'] > 5 * 1024 * 1024) {
        $erreur = "La photo ne doit pas dépasser 5 Mo.";
        return null;
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $type = $finfo->file($fichier['tmp_name']);

    $extensions = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp'
    ];

    if (!isset($extensions[$type])) {
        $erreur = "Formats acceptés : JPG, PNG et WEBP.";
        return null;
    }

    $dossier = __DIR__ . "/../assets/images/";

    if (!is_dir($dossier)) {
        mkdir($dossier, 0755, true);
    }

    $nomImage = uniqid("plat_", true) . "." . $extensions[$type];

    if (move_uploaded_file($fichier['tmp_name'], $dossier . $nomImage)) {
        return $nomImage;
    }

    $erreur = "Impossible d'enregistrer la photo.";
    return null;
}

function supprimerImage($nomImage) {
    if (!empty($nomImage)) {
        $chemin = __DIR__ . "/../assets/images/" . basename($nomImage);

        if (is_file($chemin)) {
            unlink($chemin);
        }
    }
}

// SUPPRIMER UN PLAT

// SUPPRIMER UN PLAT
if (isset($_POST['supprimer'])) {

    $id = (int) $_POST['id'];

    // Vérifier si le plat existe et récupérer sa photo
    $stmt = $conn->prepare("SELECT image FROM plats WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $plat = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$plat) {
        $message = "Plat introuvable.";
    } else {

        // Vérifier si le plat existe dans l'historique des commandes
        $stmt = $conn->prepare("
            SELECT COUNT(*) AS total
            FROM details_commandes
            WHERE plat_id = ?
        ");

        $stmt->bind_param("i", $id);
        $stmt->execute();
        $resultat = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ((int)$resultat['total'] > 0) {

            // Plat déjà commandé : le rendre indisponible
            $stmt = $conn->prepare("
                UPDATE plats
                SET disponible = 0
                WHERE id = ?
            ");

            $stmt->bind_param("i", $id);

            if ($stmt->execute()) {
                $message = "Ce plat a déjà été commandé. Il est maintenant indisponible.";
            } else {
                $message = "Erreur lors de la modification du statut du plat.";
            }

            $stmt->close();

        } else {

            // Plat jamais commandé : suppression définitive
            $stmt = $conn->prepare("DELETE FROM plats WHERE id = ?");
            $stmt->bind_param("i", $id);

            if ($stmt->execute() && $stmt->affected_rows > 0) {
                supprimerImage($plat['image']);
                $message = "Plat supprimé avec succès.";
            } else {
                $message = "Impossible de supprimer ce plat.";
            }

            $stmt->close();
        }
    }
}



       
// MODIFIER UN PLAT
if (isset($_POST['modifier'])) {
    $id = (int) $_POST['id'];
    $nom = trim($_POST['nom']);
    $description = trim($_POST['description']);
    $prix = (float) $_POST['prix'];
    $categorie_id = (int) $_POST['categorie_id'];

    $stmt = $conn->prepare("SELECT image FROM plats WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $resultat = $stmt->get_result();
    $ancienPlat = $resultat->fetch_assoc();
    $stmt->close();

    if (!$ancienPlat) {
        $message = "Plat introuvable.";
    } elseif ($nom === "" || $prix <= 0 || $categorie_id <= 0) {
        $message = "Veuillez remplir correctement les champs.";
    } else {
        $erreurImage = "";
        $nouvelleImage = televerserImage($_FILES['image'], $erreurImage);

        if ($erreurImage !== "") {
            $message = $erreurImage;
        } else {
            $image = $nouvelleImage ?? $ancienPlat['image'];

            $stmt = $conn->prepare(
                "UPDATE plats
                 SET nom = ?, description = ?, prix = ?,
                     categorie_id = ?, image = ?
                 WHERE id = ?"
            );

            $stmt->bind_param(
                "ssdisi",
                $nom,
                $description,
                $prix,
                $categorie_id,
                $image,
                $id
            );

            if ($stmt->execute()) {
                if ($nouvelleImage !== null) {
                    supprimerImage($ancienPlat['image']);
                }

                $message = "Plat modifié avec succès !";
            } else {
                if ($nouvelleImage !== null) {
                    supprimerImage($nouvelleImage);
                }

                $message = "Erreur lors de la modification.";
            }

            $stmt->close();
        }
    }
}

// AJOUTER UN PLAT
if (isset($_POST['ajouter'])) {
    $nom = trim($_POST['nom']);
    $description = trim($_POST['description']);
    $prix = (float) $_POST['prix'];
    $categorie_id = (int) $_POST['categorie_id'];

    if ($nom === "" || $prix <= 0 || $categorie_id <= 0) {
        $message = "Veuillez remplir correctement les champs.";
    } else {
        $erreurImage = "";
        $image = televerserImage($_FILES['image'], $erreurImage);

        if ($erreurImage !== "") {
            $message = $erreurImage;
        } else {
            $image = $image ?? "";

            $stmt = $conn->prepare(
                "INSERT INTO plats (nom, description, prix, categorie_id, image)
                 VALUES (?, ?, ?, ?, ?)"
            );

            $stmt->bind_param(
                "ssdis",
                $nom,
                $description,
                $prix,
                $categorie_id,
                $image
            );

            if ($stmt->execute()) {
                $message = "Plat ajouté avec succès !";
            } else {
                supprimerImage($image);
                $message = "Erreur lors de l'ajout du plat.";
            }

            $stmt->close();
        }
    }
}

// CHARGER LE PLAT À MODIFIER
$platModification = null;

if (isset($_GET['modifier'])) {
    $idModification = (int) $_GET['modifier'];

    $stmt = $conn->prepare("SELECT * FROM plats WHERE id = ?");
    $stmt->bind_param("i", $idModification);
    $stmt->execute();
    $resultat = $stmt->get_result();
    $platModification = $resultat->fetch_assoc();
    $stmt->close();
}

// CATÉGORIES ET LISTE DES PLATS
$categories = $conn->query("SELECT * FROM categories ORDER BY nom");

$plats = $conn->query("
    SELECT p.id, p.nom, p.description, p.prix,
           p.categorie_id, p.image,
           p.disponible AS disponible,
           c.nom AS categorie
    FROM plats p
    LEFT JOIN categories c ON p.categorie_id = c.id
    ORDER BY p.id DESC
");
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RestoCare - Gestion des plats</title>
    <link rel="stylesheet" href="../assets/css/style.css">

    <style>
        .page-card {
            background: white;
            padding: 25px;
            border-radius: 14px;
            margin-bottom: 25px;
            box-shadow: 0 4px 15px #352A240D;
        }

        .page-card h2 {
            margin-bottom: 20px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 18px;
        }

        .form-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .form-group label {
            font-weight: 600;
        }

        .form-group input,
        .form-group textarea,
        .form-group select {
            padding: 12px;
            border: 1px solid #E5D9CE;
            border-radius: 8px;
            font-size: 14px;
            font-family: inherit;
        }

        .form-group textarea {
            resize: vertical;
            min-height: 80px;
        }

        .form-group.full {
            grid-column: 1 / -1;
        }

        .btn-add {
            background: #F28C28;
            color: white;
            border: none;
            padding: 13px 22px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: bold;
            margin-top: 18px;
        }

        .btn-add:hover {
            background: #C83E27;
        }

        .btn-cancel {
            display: inline-block;
            margin-left: 10px;
            color: #8B7B70;
            text-decoration: none;
        }

        .message {
            padding: 13px;
            background: #FFF0DD;
            color: #526B45;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .table-container {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 14px;
            text-align: left;
            border-bottom: 1px solid #F0E7DE;
        }

        th {
            background: #FFF8EF;
            color: #352A24;
        }

        .price {
            color: #C83E27;
            font-weight: bold;
        }

        .plat-image {
            width: 65px;
            height: 55px;
            object-fit: cover;
            border-radius: 8px;
        }

        .btn-edit, .btn-delete {
            display: inline-block;
            border: none;
            padding: 8px 11px;
            border-radius: 7px;
            text-decoration: none;
            cursor: pointer;
            font-size: 13px;
            margin: 2px;
        }

        .btn-edit {
            background: #FFF0DD;
            color: #C87520;
        }

        .btn-delete {
            background: #FCE7E3;
            color: #C83E27;
        }

        .current-image {
            width: 100px;
            height: 75px;
            object-fit: cover;
            border-radius: 8px;
        }

        @media (max-width: 700px) {
            .form-grid {
                grid-template-columns: 1fr;
            }

            .form-group.full {
                grid-column: auto;
            }
        }
    </style>
</head>

<body>

<div class="sidebar">
    <div class="logo">🍽️ RestoCare</div>
    <p class="menu-title">MENU PRINCIPAL</p>

    <a href="../index.php">🏠 Tableau de bord</a>
    <a href="plats.php" class="active">🍕 Gestion des plats</a>
    <a href="commandes.php">🛒 Commandes</a>
    <a href="clients.php">👥 Clients</a>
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
            <h1>Gestion des plats</h1>
            <p>Ajoutez, modifiez et consultez les plats de votre restaurant.</p>
        </div>
        <div class="admin">👤 Administrateur</div>
    </header>

    <?php if ($message !== ""): ?>
        <div class="message">
            <?= htmlspecialchars($message) ?>
        </div>
    <?php endif; ?>

    <section class="page-card">

        <?php if ($platModification): ?>
            <h2>✏️ Modifier un plat</h2>
        <?php else: ?>
            <h2>➕ Ajouter un nouveau plat</h2>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data">

            <div class="form-grid">

                <div class="form-group">
                    <label>Nom du plat</label>
                    <input type="text" name="nom" required
                        value="<?= htmlspecialchars($platModification['nom'] ?? '') ?>"
                        placeholder="Exemple : Pizza Margherita">
                </div>

                <div class="form-group">
                    <label>Prix (DT)</label>
                    <input type="number" name="prix" step="0.01"
                        min="0.01" required
                        value="<?= htmlspecialchars($platModification['prix'] ?? '') ?>"
                        placeholder="18.00">
                </div>

                <div class="form-group">
                    <label>Catégorie</label>
                    <select name="categorie_id" required>
                        <option value="">Choisir une catégorie</option>

                        <?php if ($categories): ?>
                            <?php while ($cat = $categories->fetch_assoc()): ?>
                                <option value="<?= (int)$cat['id'] ?>"
                                    <?= isset($platModification['categorie_id']) &&
                                        $platModification['categorie_id'] == $cat['id']
                                        ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cat['nom']) ?>
                                </option>
                            <?php endwhile; ?>
                        <?php endif; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Photo du plat</label>

                    <?php if (!empty($platModification['image'])): ?>
                        <img class="current-image"
                            src="../assets/images/<?= rawurlencode(basename($platModification['image'])) ?>"
                            alt="Photo actuelle">
                        <small>Choisissez une nouvelle photo uniquement si vous souhaitez la remplacer.</small>
                    <?php endif; ?>

                    <input type="file" name="image"
                        accept=".jpg,.jpeg,.png,.webp">
                </div>

                <div class="form-group full">
                    <label>Description</label>
                    <textarea name="description"
                        placeholder="Description du plat..."><?= htmlspecialchars($platModification['description'] ?? '') ?></textarea>
                </div>

            </div>

            <?php if ($platModification): ?>
                <input type="hidden" name="id"
                    value="<?= (int)$platModification['id'] ?>">

                <button type="submit" name="modifier" class="btn-add">
                    Enregistrer les modifications
                </button>

                <a href="plats.php" class="btn-cancel">Annuler</a>
            <?php else: ?>
                <button type="submit" name="ajouter" class="btn-add">
                    Ajouter le plat
                </button>
            <?php endif; ?>

        </form>
    </section>

    <section class="page-card">
        <h2>🍽️ Liste des plats</h2>

        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>Photo</th>
                        <th>ID</th>
                        <th>Nom du plat</th>
                        <th>Catégorie</th>
                        <th>Prix</th>
                        <th>Description</th>
                        <th>Disponibilité</th>
                        <th>Actions</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if ($plats && $plats->num_rows > 0): ?>

                        <?php while ($plat = $plats->fetch_assoc()): ?>
                            <tr>
                                <td>
                                    <?php if (!empty($plat['image'])): ?>
                                        <img class="plat-image"
                                            src="../assets/images/<?= rawurlencode(basename($plat['image'])) ?>"
                                            alt="Photo du plat">
                                    <?php else: ?>
                                        Aucune photo
                                    <?php endif; ?>
                                </td>
                                 <td><?= htmlspecialchars($plat['description'] ?? '') ?></td>
                                 <td>
    <?php if (isset($plat['disponible']) && (int)$plat['disponible'] === 1): ?>
        <span style="color:#chezmoi26B45;font-weight:bold;">Disponible</span>
    <?php else: ?>
        <span style="color:#C83E27;font-weight:bold;">Indisponible</span>
    <?php endif; ?>
</td>
                                <td><?= (int)$plat['id'] ?></td>
                                <td><?= htmlspecialchars($plat['nom']) ?></td>
                                <td><?= htmlspecialchars($plat['categorie'] ?? 'Non classé') ?></td>

                                <td class="price">
                                    <?= number_format((float)$plat['prix'], 2, ',', ' ') ?> DT
                                </td>

                                <td><?= htmlspecialchars($plat['description'] ?? '') ?></td>

                                <td>
                                    <a class="btn-edit"
                                        href="plats.php?modifier=<?= (int)$plat['id'] ?>">
                                        ✏️ Modifier
                                    </a>

                                    <form method="POST" style="display:inline"
                                        onsubmit="return confirm('Voulez-vous vraiment supprimer ce plat ?');">

                                        <input type="hidden" name="id"
                                            value="<?= (int)$plat['id'] ?>">

                                        <button type="submit" name="supprimer"
                                            class="btn-delete">
                                            🗑️ Supprimer
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>

                    <?php else: ?>
                        <tr>
                            <td colspan="8">Aucun plat enregistré pour le moment.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <footer>© 2026 chez moi - Tous droits réservés</footer>

</main>

</body>
</html>
```