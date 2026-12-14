<?php
// MON COMPTE
//   - pas connecté : formulaires "Se connecter" et "Créer un compte"
//   - connecté     : mes recettes, mes favoris et le bouton de déconnexion
require "outils.php";

$erreurs = [];


// ===== 1. Un formulaire a été envoyé =====
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST["action"];   // champ caché : "connexion", "inscription" ou "deconnexion"

    if ($action === "deconnexion") {
        session_destroy();                 // on oublie le membre
        header("Location: index.php");
        exit;
    }

    if ($action === "connexion") {
        $requete = $pdo->prepare("SELECT * FROM utilisateurs WHERE pseudo = ?");
        $requete->execute([trim($_POST["pseudo"])]);
        $utilisateur = $requete->fetch();

        // password_verify compare le mot de passe tapé avec celui (chiffré) de la base
        if ($utilisateur && password_verify($_POST["mot_de_passe"], $utilisateur["mot_de_passe"])) {
            session_regenerate_id(true);
            $_SESSION["utilisateur_id"] = $utilisateur["id"];   // on retient qui est connecté
            header("Location: compte.php");
            exit;
        }
        $erreurs[] = "Pseudo ou mot de passe incorrect.";
    }

    if ($action === "inscription") {
        $pseudo     = trim($_POST["pseudo"]);
        $email      = trim($_POST["email"]);
        $motDePasse = $_POST["mot_de_passe"];

        if (strlen($pseudo) < 3) {
            $erreurs[] = "Le pseudo doit faire au moins 3 caractères.";
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $erreurs[] = "L'adresse e-mail n'est pas valide.";
        }
        if (strlen($motDePasse) < 8) {
            $erreurs[] = "Le mot de passe doit faire au moins 8 caractères.";
        }

        $requete = $pdo->prepare("SELECT id FROM utilisateurs WHERE pseudo = ? OR email = ?");
        $requete->execute([$pseudo, $email]);
        if ($requete->fetch()) {
            $erreurs[] = "Ce pseudo ou cet e-mail est déjà utilisé.";
        }

        if (count($erreurs) === 0) {
            // Le mot de passe n'est jamais enregistré en clair : password_hash le chiffre
            $requete = $pdo->prepare("INSERT INTO utilisateurs (pseudo, email, mot_de_passe) VALUES (?, ?, ?)");
            $requete->execute([$pseudo, $email, password_hash($motDePasse, PASSWORD_DEFAULT)]);

            session_regenerate_id(true);
            $_SESSION["utilisateur_id"] = (int) $pdo->lastInsertId();   // connecté directement
            header("Location: compte.php");
            exit;
        }
    }
}


// ===== 2. Pas connecté : les deux formulaires =====
if (!estConnecte()) {
    afficherHaut("Mon compte");
    ?>
    <div class="centre">
        <?php afficherErreurs($erreurs); ?>

        <div class="deux-colonnes">
            <form method="post" class="formulaire">
                <h1>Se connecter</h1>
                <input type="hidden" name="action" value="connexion">
                <label for="pseudo">Pseudo</label>
                <input type="text" id="pseudo" name="pseudo" required>
                <label for="mot_de_passe">Mot de passe</label>
                <input type="password" id="mot_de_passe" name="mot_de_passe" required>
                <button type="submit">Se connecter</button>
            </form>

            <form method="post" class="formulaire">
                <h1>Créer un compte</h1>
                <input type="hidden" name="action" value="inscription">
                <label for="nouveau_pseudo">Pseudo</label>
                <input type="text" id="nouveau_pseudo" name="pseudo" required>
                <label for="email">E-mail</label>
                <input type="email" id="email" name="email" required>
                <label for="nouveau_mot_de_passe">Mot de passe (8 caractères minimum)</label>
                <input type="password" id="nouveau_mot_de_passe" name="mot_de_passe" required minlength="8">
                <button type="submit">Créer mon compte</button>
            </form>
        </div>
    </div>
    <?php
    afficherBas();
    exit;   // la suite n'est que pour les membres connectés
}


// ===== 3. Connecté : mon profil =====
$moi = $_SESSION["utilisateur_id"];

$requete = $pdo->prepare("SELECT * FROM utilisateurs WHERE id = ?");
$requete->execute([$moi]);
$utilisateur = $requete->fetch();

// Mes recettes
$requete = $pdo->prepare("
    SELECT recettes.*, categories.nom AS categorie
    FROM recettes JOIN categories ON categories.id = recettes.categorie_id
    WHERE recettes.utilisateur_id = ?
");
$requete->execute([$moi]);
$mesRecettes = $requete->fetchAll();

// Mes favoris (la table "favoris" relie un membre à une recette)
$requete = $pdo->prepare("
    SELECT recettes.*, categories.nom AS categorie
    FROM favoris
    JOIN recettes   ON recettes.id   = favoris.recette_id
    JOIN categories ON categories.id = recettes.categorie_id
    WHERE favoris.utilisateur_id = ?
");
$requete->execute([$moi]);
$mesFavoris = $requete->fetchAll();

afficherHaut("Mon compte");
?>

<div class="centre">
    <h1>Bonjour <?php echo securiser($utilisateur["pseudo"]); ?> !</h1>
    <form method="post">
        <input type="hidden" name="action" value="deconnexion">
        <button type="submit" class="bouton-clair">Se déconnecter</button>
    </form>

    <h2>Mes recettes (<?php echo count($mesRecettes); ?>)</h2>
    <div class="grille">
        <?php foreach ($mesRecettes as $recette) {
            afficherCarte($recette);
        } ?>
    </div>

    <h2>Mes favoris (<?php echo count($mesFavoris); ?>)</h2>
    <div class="grille">
        <?php foreach ($mesFavoris as $recette) {
            afficherCarte($recette);
        } ?>
    </div>
</div>

<?php afficherBas(); ?>
