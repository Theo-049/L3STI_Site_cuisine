<?php
// AJOUTER OU MODIFIER UNE RECETTE
//   editer-recette.php       → nouvelle recette
//   editer-recette.php?id=3  → modifier la recette n°3 (seulement si c'est la mienne)
require "outils.php";
exigerConnexion();

$moi = $_SESSION["utilisateur_id"];
$id  = (int) ($_GET["id"] ?? 0);
$erreurs = [];


// ===== 1. Ce qu'on met dans le formulaire au départ =====
if ($id > 0) {
    // Modifier : on charge la recette, seulement si elle est à moi
    $requete = $pdo->prepare("SELECT * FROM recettes WHERE id = ? AND utilisateur_id = ?");
    $requete->execute([$id, $moi]);
    $recette = $requete->fetch();
    if (!$recette) {
        header("Location: recettes.php");
        exit;
    }

    $requete = $pdo->prepare("SELECT quantite, unite, nom FROM ingredients WHERE recette_id = ? ORDER BY id");
    $requete->execute([$id]);
    $ingredients = $requete->fetchAll();

    // Les étapes vont dans une zone de texte : une étape par ligne
    $requete = $pdo->prepare("SELECT texte FROM etapes WHERE recette_id = ? ORDER BY numero");
    $requete->execute([$id]);
    $etapes = implode("\n", $requete->fetchAll(PDO::FETCH_COLUMN));
} else {
    // Nouvelle recette : tout est vide
    $recette = ["titre" => "", "description" => "", "categorie_id" => 0, "photo" => "images/photo-a-venir.svg",
                "temps_preparation" => null, "temps_cuisson" => null, "difficulte" => null, "personnes" => null];
    $ingredients = [];
    $etapes = "";
}


// ===== 2. Le formulaire a été envoyé =====
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // Les champs du formulaire ("" devient null pour les champs facultatifs)
    $recette["titre"]             = trim($_POST["titre"]);
    $recette["description"]       = trim($_POST["description"]);
    $recette["categorie_id"]      = (int) $_POST["categorie_id"];
    $recette["difficulte"]        = $_POST["difficulte"] ?: null;
    $recette["temps_preparation"] = $_POST["temps_preparation"] ?: null;
    $recette["temps_cuisson"]     = $_POST["temps_cuisson"] ?: null;
    $recette["personnes"]         = $_POST["personnes"] ?: null;
    $etapes                       = trim($_POST["etapes"]);

    // Les ingrédients arrivent en 3 listes : la ligne n°$i de chaque liste va ensemble
    $ingredients = [];
    for ($i = 0; $i < count($_POST["ingredient_nom"]); $i++) {
        $nom      = trim($_POST["ingredient_nom"][$i]);
        $quantite = str_replace(",", ".", $_POST["ingredient_quantite"][$i]);   // "2,5" → "2.5"
        if ($nom !== "") {
            $ingredients[] = [
                "nom"      => $nom,
                "quantite" => is_numeric($quantite) ? $quantite : null,
                "unite"    => trim($_POST["ingredient_unite"][$i]),
            ];
        }
    }

    // Vérifications
    if ($recette["titre"] === "" || $recette["description"] === "") {
        $erreurs[] = "Le titre et la description sont obligatoires.";
    }
    if ($recette["categorie_id"] === 0) {
        $erreurs[] = "Choisissez une catégorie.";
    }

    // La photo (facultative)
    $photo = $_FILES["photo"];
    if ($photo["error"] === UPLOAD_ERR_OK) {
        $extension = strtolower(pathinfo($photo["name"], PATHINFO_EXTENSION));
        if (!in_array($extension, ["jpg", "jpeg", "png", "webp"]) || getimagesize($photo["tmp_name"]) === false) {
            $erreurs[] = "La photo doit être une image JPG, PNG ou WEBP.";
        } elseif (count($erreurs) === 0) {
            $nouvellePhoto = "uploads/" . uniqid() . "." . $extension;   // nom unique
            move_uploaded_file($photo["tmp_name"], $nouvellePhoto);
            supprimerPhoto($recette["photo"]);                          // on efface l'ancienne
            $recette["photo"] = $nouvellePhoto;
        }
    }

    // Tout est bon : on enregistre
    if (count($erreurs) === 0) {
        $valeurs = [$recette["titre"], $recette["description"], $recette["photo"],
                    $recette["temps_preparation"], $recette["temps_cuisson"], $recette["difficulte"],
                    $recette["personnes"], $recette["categorie_id"]];

        if ($id > 0) {
            $requete = $pdo->prepare("
                UPDATE recettes
                SET titre = ?, description = ?, photo = ?, temps_preparation = ?, temps_cuisson = ?,
                    difficulte = ?, personnes = ?, categorie_id = ?
                WHERE id = ?
            ");
            $valeurs[] = $id;
            $requete->execute($valeurs);

            // Le plus simple : on efface les anciens ingrédients et étapes, puis on remet les nouveaux
            $pdo->prepare("DELETE FROM ingredients WHERE recette_id = ?")->execute([$id]);
            $pdo->prepare("DELETE FROM etapes WHERE recette_id = ?")->execute([$id]);
        } else {
            $requete = $pdo->prepare("
                INSERT INTO recettes (titre, description, photo, temps_preparation, temps_cuisson,
                                      difficulte, personnes, categorie_id, utilisateur_id)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $valeurs[] = $moi;
            $requete->execute($valeurs);
            $id = $pdo->lastInsertId();   // le numéro de la nouvelle recette
        }

        $requete = $pdo->prepare("INSERT INTO ingredients (recette_id, nom, quantite, unite) VALUES (?, ?, ?, ?)");
        foreach ($ingredients as $ingredient) {
            $requete->execute([$id, $ingredient["nom"], $ingredient["quantite"], $ingredient["unite"]]);
        }

        // Une ligne de texte = une étape
        $requete = $pdo->prepare("INSERT INTO etapes (recette_id, numero, texte) VALUES (?, ?, ?)");
        $numero = 1;
        foreach (explode("\n", $etapes) as $ligne) {
            if (trim($ligne) !== "") {
                $requete->execute([$id, $numero, trim($ligne)]);
                $numero++;
            }
        }

        header("Location: recettes.php?id=$id");
        exit;
    }
}


// ===== 3. Le formulaire =====
$categories = $pdo->query("SELECT * FROM categories ORDER BY id")->fetchAll();

// 3 lignes d'ingrédients vides en plus
for ($i = 0; $i < 3; $i++) {
    $ingredients[] = ["quantite" => "", "unite" => "", "nom" => ""];
}

afficherHaut("Ma recette");
?>

<div class="centre">
    <!-- enctype="multipart/form-data" est obligatoire pour envoyer une photo -->
    <form method="post" enctype="multipart/form-data" class="formulaire">
        <h1><?php echo $id > 0 ? "Modifier la recette" : "Partager une recette"; ?></h1>

        <?php afficherErreurs($erreurs); ?>

        <label for="titre">Titre</label>
        <input type="text" id="titre" name="titre" value="<?php echo securiser($recette["titre"]); ?>" required>

        <label for="description">Description</label>
        <textarea id="description" name="description" rows="3" required><?php echo securiser($recette["description"]); ?></textarea>

        <label for="categorie_id">Catégorie</label>
        <select id="categorie_id" name="categorie_id" required>
            <option value="">Choisir…</option>
            <?php foreach ($categories as $categorie) { ?>
                <option value="<?php echo $categorie["id"]; ?>" <?php if ($categorie["id"] === $recette["categorie_id"]) echo "selected"; ?>>
                    <?php echo securiser($categorie["nom"]); ?>
                </option>
            <?php } ?>
        </select>

        <label for="difficulte">Difficulté</label>
        <select id="difficulte" name="difficulte">
            <option value="">À préciser</option>
            <?php foreach (["Facile", "Moyen", "Difficile"] as $niveau) { ?>
                <option <?php if ($niveau === $recette["difficulte"]) echo "selected"; ?>><?php echo $niveau; ?></option>
            <?php } ?>
        </select>

        <label for="temps_preparation">Préparation (en minutes)</label>
        <input type="number" id="temps_preparation" name="temps_preparation" min="0" value="<?php echo $recette["temps_preparation"]; ?>">

        <label for="temps_cuisson">Cuisson (en minutes)</label>
        <input type="number" id="temps_cuisson" name="temps_cuisson" min="0" value="<?php echo $recette["temps_cuisson"]; ?>">

        <label for="personnes">Nombre de personnes</label>
        <input type="number" id="personnes" name="personnes" min="1" value="<?php echo $recette["personnes"]; ?>">

        <label for="photo">Photo (JPG, PNG ou WEBP)</label>
        <input type="file" id="photo" name="photo" accept=".jpg,.jpeg,.png,.webp">

        <label>Ingrédients (quantité, unité, nom)</label>
        <div id="liste-ingredients">
            <?php foreach ($ingredients as $ingredient) { ?>
                <div class="ligne-ingredient">
                    <input type="text" name="ingredient_quantite[]" placeholder="200" value="<?php echo afficherQuantite($ingredient["quantite"]); ?>">
                    <input type="text" name="ingredient_unite[]" placeholder="g" value="<?php echo securiser($ingredient["unite"]); ?>">
                    <input type="text" name="ingredient_nom[]" placeholder="farine" value="<?php echo securiser($ingredient["nom"]); ?>">
                </div>
            <?php } ?>
        </div>
        <button type="button" id="ajouter-ingredient" class="bouton-clair">+ Ajouter un ingrédient</button>

        <label for="etapes">Étapes (une étape par ligne)</label>
        <textarea id="etapes" name="etapes" rows="6"><?php echo securiser($etapes); ?></textarea>

        <button type="submit"><?php echo $id > 0 ? "Enregistrer" : "Publier ma recette"; ?></button>
    </form>
</div>

<?php afficherBas(); ?>
