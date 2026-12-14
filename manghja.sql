-- =========================================================
-- MANGHJA ! — Création de la base de données
-- À importer dans phpMyAdmin (onglet "Importer").
-- Attention : ce script efface puis recrée toutes les tables.
-- =========================================================

SET NAMES utf8mb4;   -- les textes du script sont en UTF-8 (accents)

CREATE DATABASE IF NOT EXISTS manghja CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE manghja;

-- On supprime d'abord les tables qui dépendent des autres
DROP TABLE IF EXISTS avis;
DROP TABLE IF EXISTS favoris;
DROP TABLE IF EXISTS etapes;
DROP TABLE IF EXISTS ingredients;
DROP TABLE IF EXISTS recettes;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS utilisateurs;


-- ---------- Les membres du site ----------
CREATE TABLE utilisateurs (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    pseudo           VARCHAR(50)  NOT NULL UNIQUE,
    email            VARCHAR(150) NOT NULL UNIQUE,
    mot_de_passe     VARCHAR(255) NOT NULL,          -- le mot de passe chiffré par password_hash()
    date_inscription DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ---------- Les catégories (Entrées, Plats…) ----------
CREATE TABLE categories (
    id  INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(50) NOT NULL
);

-- ---------- Les recettes ----------
-- Les temps sont en minutes. NULL = information pas encore renseignée.
CREATE TABLE recettes (
    id                INT AUTO_INCREMENT PRIMARY KEY,
    titre             VARCHAR(150) NOT NULL,
    description       TEXT         NOT NULL,
    photo             VARCHAR(255) NOT NULL,
    temps_preparation INT          NULL,
    temps_cuisson     INT          NULL,
    difficulte        VARCHAR(20)  NULL,
    personnes         INT          NULL,
    categorie_id      INT          NOT NULL,
    utilisateur_id    INT          NOT NULL,
    date_creation     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (categorie_id)   REFERENCES categories(id),
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
);

-- ---------- Les ingrédients d'une recette ----------
-- Une ligne = un ingrédient d'une recette, avec sa quantité.
CREATE TABLE ingredients (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    recette_id INT           NOT NULL,
    nom        VARCHAR(100)  NOT NULL,
    quantite   DECIMAL(10,2) NULL,                   -- NULL pour "sel", "poivre"…
    unite      VARCHAR(30)   NULL,                   -- g, cl, cuillère…
    FOREIGN KEY (recette_id) REFERENCES recettes(id) ON DELETE CASCADE
);

-- ---------- Les étapes de préparation ----------
CREATE TABLE etapes (
    id         INT AUTO_INCREMENT PRIMARY KEY,
    recette_id INT  NOT NULL,
    numero     INT  NOT NULL,
    texte      TEXT NOT NULL,
    FOREIGN KEY (recette_id) REFERENCES recettes(id) ON DELETE CASCADE
);

-- ---------- Les favoris : quel membre a sauvegardé quelle recette ----------
CREATE TABLE favoris (
    utilisateur_id INT NOT NULL,
    recette_id     INT NOT NULL,
    PRIMARY KEY (utilisateur_id, recette_id),        -- impossible d'ajouter 2 fois le même favori
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
    FOREIGN KEY (recette_id)     REFERENCES recettes(id)     ON DELETE CASCADE
);

-- ---------- Les avis : une note de 1 à 5 et un commentaire ----------
CREATE TABLE avis (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id INT      NOT NULL,
    recette_id     INT      NOT NULL,
    note           TINYINT  NOT NULL CHECK (note BETWEEN 1 AND 5),
    commentaire    TEXT     NOT NULL,
    date_avis      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE (utilisateur_id, recette_id),             -- un seul avis par membre et par recette
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
    FOREIGN KEY (recette_id)     REFERENCES recettes(id)     ON DELETE CASCADE
);


-- =========================================================
-- Contenu de départ
-- =========================================================

-- Compte de démonstration, propriétaire des premières recettes.
-- Pseudo : MANGHJA — Mot de passe : manghja2026 (à changer pour une vraie mise en ligne)
INSERT INTO utilisateurs (id, pseudo, email, mot_de_passe) VALUES
(1, 'MANGHJA', 'contact@manghja.test', '$2y$10$qcubY5XkVnB48NdubJZZQOQEm9Wy4jBBLYeBgh8Qs9wmVMxFQH04O');

INSERT INTO categories (id, nom) VALUES
(1, 'Entrées'),
(2, 'Plats principaux'),
(3, 'Desserts'),
(4, 'Cuisine de fête');

-- Les temps, la difficulté et le nombre de personnes restent vides (NULL)
-- tant qu'ils ne sont pas définis : ils se rempliront depuis le site.
INSERT INTO recettes (id, titre, description, photo, categorie_id, utilisateur_id) VALUES
(1, 'Sauté de veau',
    'Un grand classique de la cuisine familiale française. Des morceaux de veau mijotés lentement dans une sauce généreuse et parfumée. Une viande tendre et savoureuse, idéale pour un repas convivial.',
    'https://images.unsplash.com/photo-1603105037880-880cd4edfb0d?w=1100&q=80', 2, 1),
(2, 'Foie gras maison en terrine',
    'Une terrine de foie gras maison, délicatement assaisonnée et cuite doucement au bain-marie. Après refroidissement et repos au frais, elle développe une texture fondante et des arômes délicats. À servir en tranches avec du pain toasté.',
    'https://images.unsplash.com/photo-1758972574371-57cf8c42bae8?w=1100&q=80', 4, 1),
(3, 'Magret de canard laqué au jus de clémentine',
    'Un magret de canard laqué accompagné d''un jus de clémentine. Une association gourmande entre la richesse du canard, la douceur des agrumes et leur légère acidité. Une recette élégante et parfumée.',
    'https://images.unsplash.com/photo-1504973960431-1c467e159aa4?w=1100&q=80', 2, 1),
(4, 'Tiramisu aux agrumes',
    'Une revisite fruitée du célèbre tiramisu italien. Une crème douce et onctueuse au mascarpone associée à la fraîcheur et aux notes acidulées des agrumes. Un dessert gourmand et rafraîchissant.',
    'https://images.unsplash.com/photo-1571877227200-a0d98ea607e9?w=1100&q=80', 3, 1),
(5, 'Joue de bœuf confite, sauce au vin rouge et écrasé de pommes de terre',
    'Une joue de bœuf longuement confite pour obtenir une texture fondante. Elle est accompagnée d''une sauce au vin rouge riche en saveurs et d''un écrasé de pommes de terre généreux. Une recette traditionnelle et gastronomique.',
    'https://images.unsplash.com/photo-1534939561126-855b8675edd7?w=1100&q=80', 2, 1),
(6, 'Véritables pâtes à la carbonara',
    'La recette traditionnelle italienne préparée avec des œufs, du guanciale, du pecorino romano et du poivre noir. Une sauce crémeuse obtenue grâce à l''émulsion des ingrédients et à l''eau de cuisson des pâtes, sans crème fraîche.',
    'https://images.unsplash.com/photo-1612874742237-6526221588e3?w=1100&q=80', 2, 1);

-- Ingrédients cités dans les descriptions (quantités à compléter depuis le site)
INSERT INTO ingredients (recette_id, nom) VALUES
(2, 'Foie gras'),
(3, 'Magret de canard'),
(3, 'Clémentines'),
(4, 'Mascarpone'),
(5, 'Joues de bœuf'),
(5, 'Vin rouge'),
(5, 'Pommes de terre'),
(6, 'Pâtes'),
(6, 'Œufs'),
(6, 'Guanciale'),
(6, 'Pecorino romano'),
(6, 'Poivre noir'),
(1, 'Veau');

-- Recette ajoutée ensuite : osso buco
INSERT INTO recettes (id, titre, description, photo, temps_preparation, temps_cuisson, difficulte, personnes, categorie_id, utilisateur_id) VALUES
(7, 'Osso buco de veau à l''italienne',
    'Un grand classique de la cuisine italienne : de belles tranches de jarret de veau mijotées lentement dans une sauce au vin blanc, aux tomates et aux petits légumes. La viande devient extrêmement tendre et la sauce riche en saveurs. À servir avec un risotto crémeux, des pâtes fraîches ou une bonne purée maison.',
    'images/osso-buco.jpg', 25, 120, 'Moyen', 4, 2, 1);

INSERT INTO ingredients (recette_id, quantite, unite, nom) VALUES
(7, 4, 'Tranches', 'Jarret de veau avec os'),
(7, 2, 'Pièces', 'Carottes'),
(7, 2, 'Branches', 'Céleri'),
(7, 1, 'Pièce', 'Oignon'),
(7, 2, 'Gousses', 'Ail'),
(7, 400, 'g', 'Tomates concassées'),
(7, 20, 'cl', 'Vin blanc sec'),
(7, 25, 'cl', 'Bouillon de veau'),
(7, 2, 'C. à soupe', 'Farine'),
(7, 3, 'C. à soupe', 'Huile d''olive'),
(7, 20, 'g', 'Beurre'),
(7, 1, 'Feuille', 'Laurier'),
(7, 1, 'Branche', 'Thym'),
(7, 1, 'Pincée', 'Sel'),
(7, 1, 'Pincée', 'Poivre'),
(7, 1, 'Bouquet', 'Persil Frais'),
(7, 1, 'Pièce', 'Citron non traité');

INSERT INTO etapes (recette_id, numero, texte) VALUES
(7, 1, 'Éplucher les carottes, l''oignon et l''ail. Laver le céleri puis couper tous les légumes en petits dés.'),
(7, 2, 'Fariner légèrement les tranches de jarret de veau des deux côtés et retirer l''excédent de farine.'),
(7, 3, 'Dans une grande cocotte, faire chauffer l''huile d''olive et le beurre. Faire dorer les morceaux de veau sur chaque face pendant quelques minutes. Réserver la viande.'),
(7, 4, 'Dans la même cocotte, faire revenir l''oignon, les carottes et le céleri pendant environ 5 minutes. Ajouter l''ail et mélanger.'),
(7, 5, 'Verser le vin blanc et gratter le fond de la cocotte avec une cuillère en bois pour récupérer tous les sucs de cuisson. Laisser réduire quelques minutes.'),
(7, 6, 'Ajouter les tomates concassées, le bouillon de veau, le thym et le laurier. Mélanger puis remettre les morceaux de viande dans la cocotte.'),
(7, 7, 'Couvrir et laisser mijoter à feu doux pendant environ 1 h 45 à 2 h. Retourner délicatement les morceaux de viande de temps en temps et vérifier qu''il reste suffisamment de sauce.'),
(7, 8, 'Pendant la cuisson, préparer la gremolata : hacher finement le persil et l''ail, puis ajouter le zeste d''un citron. Mélanger.'),
(7, 9, 'Vérifier que la viande est bien tendre et se détache facilement à la fourchette. Rectifier l''assaisonnement en sel et en poivre si nécessaire.'),
(7, 10, 'Servir bien chaud avec une généreuse cuillère de sauce et parsemer de gremolata juste avant de déguster.');
