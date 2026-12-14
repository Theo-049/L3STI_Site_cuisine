<?php
// PAGE D'ACCUEIL
require "outils.php";

// Les 6 dernières recettes publiées
$recettes = $pdo->query("
    SELECT recettes.*, categories.nom AS categorie
    FROM recettes
    JOIN categories ON categories.id = recettes.categorie_id
    ORDER BY recettes.id DESC
    LIMIT 6
")->fetchAll();

afficherHaut("Accueil");
?>

<!-- Titre et recherche -->
<section class="accueil">
    <h1>Ce soir, on <span class="orange">mange</span> quoi&nbsp;?</h1>
    <p>Cherchez une idée, gardez vos préférées et partagez les vôtres.</p>

    <form class="recherche" action="recettes.php">
        <input type="search" name="q" placeholder="Une recette, un ingrédient…">
        <button type="submit">Rechercher</button>
    </form>
</section>

<!-- Catégories -->
<section class="centre">
    <h2>Par où commencer&nbsp;?</h2>
    <div class="categories">
        <a href="recettes.php?categorie=1">Entrées</a>
        <a href="recettes.php?categorie=2">Plats principaux</a>
        <a href="recettes.php?categorie=3">Desserts</a>
        <a href="recettes.php?categorie=4">Cuisine de fête</a>
    </div>
</section>

<!-- Dernières recettes -->
<section class="centre">
    <h2>Dernières recettes</h2>
    <div class="grille">
        <?php foreach ($recettes as $recette) {
            afficherCarte($recette);
        } ?>
    </div>
</section>

<?php afficherBas(); ?>
