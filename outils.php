
<?php
// Fichier commun utilisé sur les différentes pages du site.
// Je le charge avec require "outils.php" quand j'en ai besoin.


// ===== 1. On démarre la session pour garder les infos du visiteur =====
session_start();


// ===== 2. Connexion à la base de données (avec les réglages XAMPP) =====
try {
    $pdo = new PDO("mysql:host=127.0.0.1;dbname=manghja;charset=utf8mb4", "root", "");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch (PDOException $erreur) {
    die("Impossible de se connecter à la base de données. MySQL est-il démarré dans XAMPP ?");
}


// ===== 3. Quelques fonctions que je réutilise sur le site =====

// Pour éviter qu'un texte saisi par un membre soit interprété comme du code HTML
function securiser($texte)
{
    return htmlspecialchars($texte ?? "");
}

// Vérifie si le visiteur est connecté
function estConnecte()
{
    return isset($_SESSION["utilisateur_id"]);
}

// Si le membre n'est pas connecté, on le renvoie vers la page du compte
function exigerConnexion()
{
    if (!estConnecte()) {
        header("Location: compte.php");
        exit;
    }
}

// Convertit les minutes en un format plus lisible (ex : 90 → "1 h 30")
function afficherDuree($minutes)
{
    if ($minutes === null) {
        return "À préciser";
    }
    if ($minutes < 60) {
        return $minutes . " min";
    }
    $heures = intdiv($minutes, 60);   // Je récupère le nombre d'heures
    $reste  = $minutes % 60;          // Et les minutes restantes
    if ($reste === 0) {
        return $heures . " h";
    }
    return $heures . " h " . str_pad($reste, 2, "0", STR_PAD_LEFT);
}

// Évite d'afficher les quantités avec des zéros inutiles après la virgule
function afficherQuantite($quantite)
{
    if ($quantite === null || $quantite === "") {
        return "";
    }
    return str_replace(".", ",", (string) (float) $quantite);
}

// Supprime une photo envoyée par un membre, uniquement si elle se trouve dans uploads/
function supprimerPhoto($photo)
{
    if (str_starts_with($photo, "uploads/") && file_exists($photo)) {
        unlink($photo);
    }
}


// ===== 4. Les parties de page que je réutilise =====

// En-tête commun : logo, menu et début du contenu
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

// Pied de page, identique sur toutes les pages
function afficherBas()
{
    ?>
</main>

<footer class="pied">
    <img src="images/Logo-clair.png" alt="MANGHJA !">
    <p>« Manghja » veut dire « mange » en corse. Projet L3 Informatique — <?php echo date("Y"); ?></p>
</footer>

<script src="script.js"></script>
</body>
</html>
    <?php
}

// Affiche une recette sous forme de carte dans les listes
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

// Affiche les messages d'erreur du formulaire s'il y en a
function afficherErreurs($erreurs)
{
    foreach ($erreurs as $erreur) {
        echo '<p class="erreurs">' . securiser($erreur) . '</p>';
    }
}
