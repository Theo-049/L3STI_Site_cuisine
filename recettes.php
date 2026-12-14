<?php
// LES RECETTES — cette page a deux façons de s'afficher :
//   recettes.php          → la LISTE de toutes les recettes (avec recherche)
//   recettes.php?id=3     → UNE SEULE recette en détail (la n°3)
require "outils.php";

$id = (int) ($_GET["id"] ?? 0);   // 0 s'il n'y a pas d'id dans l'adresse


// =====================================================================
// PARTIE 1 : un bouton a été cliqué sur une recette (favori, avis, supprimer)
// =====================================================================
if ($_SERVER["REQUEST_METHOD"] === "POST" && estConnecte()) {
    $moi    = $_SESSION["utilisateur_id"];
    $action = $_POST["action"];   // champ caché du formulaire

    if ($action === "favori") {
        // Déjà en favori ? On le retire. Sinon on l'ajoute.
        $requete = $pdo->prepare("SELECT * FROM favoris WHERE utilisateur_id = ? AND recette_id = ?");
        $requete->execute([$moi, $id]);
        if ($requete->fetch()) {
            $requete = $pdo->prepare("DELETE FROM favoris WHERE utilisateur_id = ? AND recette_id = ?");
        } else {
            $requete = $pdo->prepare("INSERT INTO favoris (utilisateur_id, recette_id) VALUES (?, ?)");
        }
        $requete->execute([$moi, $id]);
    }

    if ($action === "avis") {
        $note        = (int) $_POST["note"];
        $commentaire = trim($_POST["commentaire"]);
        if ($note >= 1 && $note <= 5 && $commentaire !== "") {
            // Un seul avis par membre : s'il en a déjà un, on le remplace
            $requete = $pdo->prepare("
                INSERT INTO avis (utilisateur_id, recette_id, note, commentaire) VALUES (?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE note = VALUES(note), commentaire = VALUES(commentaire)
            ");
            $requete->execute([$moi, $id, $note, $commentaire]);
        }
    }

    if ($action === "supprimer") {
        // Seulement si la recette est à moi. Ses ingrédients, étapes, avis… partent avec.
        $requete = $pdo->prepare("SELECT photo FROM recettes WHERE id = ? AND utilisateur_id = ?");
        $requete->execute([$id, $moi]);
        $recette = $requete->fetch();
        if ($recette) {
            $pdo->prepare("DELETE FROM recettes WHERE id = ?")->execute([$id]);
            supprimerPhoto($recette["photo"]);
        }
        header("Location: compte.php");
        exit;
    }

    header("Location: recettes.php?id=$id");   // on recharge la recette
    exit;
}


// =====================================================================
// PARTIE 2 : UNE SEULE RECETTE (quand il y a ?id= dans l'adresse)
// =====================================================================
if ($id > 0) {

    // La recette, avec sa catégorie et son auteur
    $requete = $pdo->prepare("
        SELECT recettes.*, categories.nom AS categorie, utilisateurs.pseudo AS auteur
        FROM recettes
        JOIN categories   ON categories.id   = recettes.categorie_id
        JOIN utilisateurs ON utilisateurs.id = recettes.utilisateur_id
        WHERE recettes.id = ?
    ");
    $requete->execute([$id]);
    $recette = $requete->fetch();

    if (!$recette) {                  // n'existe pas : retour à la liste
        header("Location: recettes.php");
        exit;
    }

    $requete = $pdo->prepare("SELECT * FROM ingredients WHERE recette_id = ? ORDER BY id");
    $requete->execute([$id]);
    $ingredients = $requete->fetchAll();

    $requete = $pdo->prepare("SELECT * FROM etapes WHERE recette_id = ? ORDER BY numero");
    $requete->execute([$id]);
    $etapes = $requete->fetchAll();

    $requete = $pdo->prepare("
        SELECT avis.*, utilisateurs.pseudo
        FROM avis JOIN utilisateurs ON utilisateurs.id = avis.utilisateur_id
        WHERE avis.recette_id = ?
        ORDER BY avis.date_avis DESC
    ");
    $requete->execute([$id]);
    $listeAvis = $requete->fetchAll();

    // Est-ce ma recette ? Est-elle dans mes favoris ?
    $estAuteur = false;
    $enFavori  = false;
    if (estConnecte()) {
        $estAuteur = ($_SESSION["utilisateur_id"] === $recette["utilisateur_id"]);

        $requete = $pdo->prepare("SELECT * FROM favoris WHERE utilisateur_id = ? AND recette_id = ?");
        $requete->execute([$_SESSION["utilisateur_id"], $id]);
        $enFavori = (bool) $requete->fetch();
    }

    afficherHaut($recette["titre"]);
    ?>

    <div class="centre">

        <!-- Photo à gauche, informations à droite -->
        <div class="recette-haut">
            <img src="<?php echo securiser($recette["photo"]); ?>" alt="">

            <div>
                <p class="etiquette"><?php echo securiser($recette["categorie"]); ?></p>
                <h1><?php echo securiser($recette["titre"]); ?></h1>
                <p><?php echo securiser($recette["description"]); ?></p>
                <p>Publiée par <?php echo securiser($recette["auteur"]); ?></p>

                <ul class="infos">
                    <li><strong>Préparation</strong> <?php echo afficherDuree($recette["temps_preparation"]); ?></li>
                    <li><strong>Cuisson</strong> <?php echo afficherDuree($recette["temps_cuisson"]); ?></li>
                    <li><strong>Difficulté</strong> <?php echo securiser($recette["difficulte"] ?? "À préciser"); ?></li>
                    <li><strong>Personnes</strong> <?php echo $recette["personnes"] ?? "À préciser"; ?></li>
                </ul>

                <div class="boutons">
                    <?php if (estConnecte()) { ?>
                        <form method="post">
                            <input type="hidden" name="action" value="favori">
                            <button type="submit"><?php echo $enFavori ? "Retirer des favoris" : "Ajouter aux favoris"; ?></button>
                        </form>
                    <?php } ?>

                    <?php if ($estAuteur) { ?>
                        <a href="editer-recette.php?id=<?php echo $id; ?>" class="bouton bouton-clair">Modifier</a>
                        <form method="post" onsubmit="return confirm('Supprimer cette recette ?');">
                            <input type="hidden" name="action" value="supprimer">
                            <button type="submit" class="bouton-clair">Supprimer</button>
                        </form>
                    <?php } ?>
                </div>
            </div>
        </div>

        <!-- Ingrédients à gauche, étapes à droite -->
        <div class="recette-colonnes">
            <section>
                <h2>Ingrédients</h2>

                <?php if ($recette["personnes"] !== null) { ?>
                    <!-- Le JavaScript recalcule les quantités quand on change ce nombre -->
                    <p>Pour <input type="number" id="nombre-personnes" min="1" style="width: 70px"
                                   value="<?php echo $recette["personnes"]; ?>"
                                   data-origine="<?php echo $recette["personnes"]; ?>"> personne(s)</p>
                <?php } ?>

                <ul>
                    <?php foreach ($ingredients as $ingredient) { ?>
                        <li>
                            <?php if ($ingredient["quantite"] !== null) { ?>
                                <span class="quantite" data-quantite="<?php echo (float) $ingredient["quantite"]; ?>"><?php echo afficherQuantite($ingredient["quantite"]); ?></span>
                            <?php } ?>
                            <?php echo securiser($ingredient["unite"] . " " . $ingredient["nom"]); ?>
                        </li>
                    <?php } ?>
                </ul>
                <?php if (count($ingredients) === 0) echo "<p>À compléter.</p>"; ?>
            </section>

            <section>
                <h2>Préparation</h2>
                <ol>
                    <?php foreach ($etapes as $etape) { ?>
                        <li><?php echo securiser($etape["texte"]); ?></li>
                    <?php } ?>
                </ol>
                <?php if (count($etapes) === 0) echo "<p>À compléter.</p>"; ?>
            </section>
        </div>

        <!-- Les avis -->
        <section>
            <h2>Avis (<?php echo count($listeAvis); ?>)</h2>

            <?php if (estConnecte()) { ?>
                <form method="post" class="avis">
                    <input type="hidden" name="action" value="avis">
                    <label for="note">Ma note</label>
                    <select id="note" name="note">
                        <option value="5">★★★★★</option>
                        <option value="4">★★★★</option>
                        <option value="3">★★★</option>
                        <option value="2">★★</option>
                        <option value="1">★</option>
                    </select>
                    <label for="commentaire">Mon commentaire</label>
                    <textarea id="commentaire" name="commentaire" rows="3" required></textarea>
                    <button type="submit" style="margin-top: 1rem">Publier mon avis</button>
                </form>
            <?php } else { ?>
                <p><a href="compte.php">Connectez-vous</a> pour laisser un avis.</p>
            <?php } ?>

            <?php foreach ($listeAvis as $avis) { ?>
                <div class="avis">
                    <strong><?php echo securiser($avis["pseudo"]); ?></strong>
                    <span class="orange"><?php echo str_repeat("★", $avis["note"]); ?></span>
                    <p><?php echo securiser($avis["commentaire"]); ?></p>
                </div>
            <?php } ?>
        </section>

    </div>

    <?php
    afficherBas();
    exit;   // fini : on n'affiche pas la liste en dessous
}


// =====================================================================
// PARTIE 3 : LA LISTE DE TOUTES LES RECETTES (recherche + catégorie)
// =====================================================================
$motCle      = trim($_GET["q"] ?? "");            // texte cherché
$idCategorie = (int) ($_GET["categorie"] ?? 0);   // 0 = toutes les catégories

// On construit la requête SQL morceau par morceau ("WHERE 1 = 1" est toujours vrai)
$sql = "
    SELECT recettes.*, categories.nom AS categorie
    FROM recettes
    JOIN categories ON categories.id = recettes.categorie_id
    WHERE 1 = 1
";
$valeurs = [];

if ($motCle !== "") {
    // On cherche dans le titre et dans les ingrédients (% = n'importe quel texte)
    $sql .= " AND (recettes.titre LIKE ? OR recettes.id IN (SELECT recette_id FROM ingredients WHERE nom LIKE ?))";
    $valeurs[] = "%$motCle%";
    $valeurs[] = "%$motCle%";
}
if ($idCategorie > 0) {
    $sql .= " AND recettes.categorie_id = ?";
    $valeurs[] = $idCategorie;
}

$requete = $pdo->prepare($sql . " ORDER BY recettes.titre");
$requete->execute($valeurs);
$recettes = $requete->fetchAll();

$categories = $pdo->query("SELECT * FROM categories ORDER BY id")->fetchAll();

afficherHaut("Les recettes");
?>

<div class="centre">
    <h1>Toutes les recettes</h1>

    <form class="recherche" action="recettes.php" style="margin: 0">
        <input type="search" id="filtre" name="q" value="<?php echo securiser($motCle); ?>" placeholder="Canard, mascarpone…">
        <button type="submit">Rechercher</button>
    </form>

    <div class="filtres">
        <a href="recettes.php" class="bouton bouton-clair">Toutes</a>
        <?php foreach ($categories as $categorie) { ?>
            <a href="recettes.php?categorie=<?php echo $categorie["id"]; ?>" class="bouton bouton-clair"><?php echo securiser($categorie["nom"]); ?></a>
        <?php } ?>
    </div>

    <p><?php echo count($recettes); ?> recette(s)</p>

    <div class="grille" id="liste-recettes">
        <?php foreach ($recettes as $recette) {
            afficherCarte($recette);
        } ?>
    </div>

    <p id="aucun-resultat" <?php if (count($recettes) > 0) echo "hidden"; ?>>Aucune recette trouvée.</p>
</div>

<?php afficherBas(); ?>
