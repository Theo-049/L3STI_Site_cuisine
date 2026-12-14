<?php
// OUTILS COMMUNS : chargé en haut de chaque page avec  require "outils.php";


// ===== 1. La session : se souvenir du visiteur d'une page à l'autre =====
session_start();


// ===== 2. La connexion à MySQL (réglages de XAMPP : "root", sans mot de passe) =====
try {
    $pdo = new PDO("mysql:host=127.0.0.1;dbname=manghja;charset=utf8mb4", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $erreur) {
    die("Impossible de se connecter à la base de données. MySQL est-il démarré dans XAMPP ?");
}


// ===== 3. Petites fonctions =====

// Protège un texte avant de l'afficher (empêche d'injecter du HTML ou du JavaScript)
function securiser($texte)
{
    return htmlspecialchars($texte ?? "");
}

// Le visiteur est-il connecté ?
function estConnecte()
{
    return isset($_SESSION["utilisateur_id"]);
}

// Page réservée aux membres : sinon, direction la page de connexion
function exigerConnexion()
{
    if (!estConnecte()) {
        header("Location: compte.php");
        exit;
    }
}

// 90 → "1 h 30" ; 45 → "45 min"
function afficherDuree($minutes)
{
    if ($minutes === null) {
        return "À préciser";
    }
    if ($minutes < 60) {
        return $minutes . " min";
    }
    $heures = intdiv($minutes, 60);   // 90 / 60 = 1
    $reste  = $minutes % 60;          // il reste 30
    if ($reste === 0) {
        return $heures . " h";
    }
    return $heures . " h " . str_pad($reste, 2, "0", STR_PAD_LEFT);
}

// 2.50 → "2,5" ; 200.00 → "200"
function afficherQuantite($quantite)
{
    if ($quantite === null || $quantite === "") {
        return "";
    }
    return str_replace(".", ",", (string) (float) $quantite);
}

// Efface une photo envoyée par un membre (seulement celles du dossier uploads/)
function supprimerPhoto($photo)
{
    if (str_starts_with($photo, "uploads/") && file_exists($photo)) {
        unlink($photo);
    }
}


// ===== 4. Morceaux de HTML réutilisés =====

// Le haut de chaque page : logo et menu
function afficherHaut($titre)
{
    ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo securiser($titre); ?> — MANGHJA !</title>
    <link href="https://fonts.googleapis.com/css2?family=Anton&family=DM+Sans:wght@400;700&display=swap" rel="stylesheet">
    <link rel="icon" href="images/favicon.png">
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header class="entete">
    <a href="index.php"><img src="images/logo-manghja.png" alt="MANGHJA ! — accueil"></a>
    <nav class="menu">
        <a href="index.php">Accueil</a>
        <a href="recettes.php">Les recettes</a>
        <a href="editer-recette.php">Partager une recette</a>
        <a href="compte.php" class="bouton"><?php echo estConnecte() ? "Mon compte" : "Se connecter"; ?></a>
    </nav>
</header>

<main>
    <?php
}

// Le bas de chaque page
function afficherBas()
{
    ?>
</main>

<footer class="pied">
    <img src="images/logo-manghja-clair.png" alt="MANGHJA !">
    <p>« Manghja » veut dire « mange » en corse. Projet L3 Informatique — <?php echo date("Y"); ?></p>
</footer>

<script src="script.js"></script>
</body>
</html>
    <?php
}

// Une carte de recette (photo, catégorie, titre), utilisée dans toutes les listes
function afficherCarte($recette)
{
    ?>
    <article class="carte">
        <a href="recettes.php?id=<?php echo $recette["id"]; ?>">
            <img src="<?php echo securiser($recette["photo"]); ?>" alt="">
        </a>
        <p class="etiquette"><?php echo securiser($recette["categorie"]); ?></p>
        <h3><a href="recettes.php?id=<?php echo $recette["id"]; ?>"><?php echo securiser($recette["titre"]); ?></a></h3>
    </article>
    <?php
}

// Les erreurs d'un formulaire (rien si la liste est vide)
function afficherErreurs($erreurs)
{
    foreach ($erreurs as $erreur) {
        echo '<p class="erreurs">' . securiser($erreur) . '</p>';
    }
}
