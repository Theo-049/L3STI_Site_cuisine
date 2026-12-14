// 1. Liste des recettes : cache les recettes qui ne contiennent pas le texte tapé
const champFiltre = document.querySelector("#filtre");

if (champFiltre) {
    champFiltre.addEventListener("input", function () {
        const texte = champFiltre.value.toLowerCase();
        let nombreVisibles = 0;

        document.querySelectorAll("#liste-recettes .carte").forEach(function (carte) {
            const visible = carte.textContent.toLowerCase().includes(texte);
            carte.hidden = !visible;
            if (visible) {
                nombreVisibles++;
            }
        });

        document.querySelector("#aucun-resultat").hidden = nombreVisibles > 0;
    });
}


// 2. Formulaire de recette : "+ Ajouter un ingrédient" copie la dernière ligne, vidée
const boutonIngredient = document.querySelector("#ajouter-ingredient");

if (boutonIngredient) {
    boutonIngredient.addEventListener("click", function () {
        const liste = document.querySelector("#liste-ingredients");
        const nouvelleLigne = liste.lastElementChild.cloneNode(true);

        nouvelleLigne.querySelectorAll("input").forEach(function (champ) {
            champ.value = "";
        });
        liste.appendChild(nouvelleLigne);
    });
}


// 3. Page d'une recette : recalcule les quantités selon le nombre de personnes
const champPersonnes = document.querySelector("#nombre-personnes");

if (champPersonnes) {
    champPersonnes.addEventListener("input", function () {
        const personnesDeBase = Number(champPersonnes.dataset.origine);
        const personnesVoulues = Number(champPersonnes.value);
        if (personnesVoulues < 1) {
            return;
        }

        document.querySelectorAll(".quantite").forEach(function (quantite) {
            // Règle de trois, arrondie à 2 chiffres après la virgule
            let nouvelle = Number(quantite.dataset.quantite) / personnesDeBase * personnesVoulues;
            nouvelle = Math.round(nouvelle * 100) / 100;
            quantite.textContent = String(nouvelle).replace(".", ",");
        });
    });
}
