/* Formulaire d'une question (création et modification) */
// Nombre maximal de réponses (la même limite est vérifiée par le serveur)
const MAX_REPONSES = 5;

const conteneur = document.getElementById("new-question-answers");
const boutonAjouterReponse = document.getElementById("new-add-answer");
const instructions = document.getElementById("new-question-instructions");
const champEnonce = document.getElementById("new-question-text");
const boutonsTypes = document.querySelectorAll(".question-types button");

// Crée une ligne de réponse avec une lettre (A, B, C…)
function creerReponse(texte = "", numero = 0, vraiFaux = false) {
    const ligne = document.createElement("div");
    ligne.className = "new-answer-row";

    const lettre = String.fromCharCode(65 + numero);

    ligne.innerHTML = `
        <span class="new-answer-letter">${lettre}</span>
        <input 
            type="text" 
            class="new-answer-text" 
            placeholder="Réponse ${numero + 1}"
            ${vraiFaux ? 'readonly' : ''}
        >
        <label class="new-answer-correct">
            <input type="${vraiFaux ? 'radio' : 'checkbox'}" name="new-correct-answer">
            Bonne réponse
        </label>
    `;

    const champ = ligne.querySelector(".new-answer-text");
    champ.value = texte;

    // Vrai/Faux : texte non modifiable et une seule bonne réponse
    if (vraiFaux) {
        champ.onmousedown = (e) => e.preventDefault();
        ligne.querySelector(".new-answer-correct input").checked = numero === 0;
    }

    conteneur.appendChild(ligne);
}

// Sélectionne le type de question et reconstruit les réponses
function choisirType(type) {
    boutonsTypes.forEach((b) => b.classList.toggle("selected", b.dataset.type === type));
    conteneur.innerHTML = "";

    if (type === "vrai_faux") {
        creerReponse("Vrai", 0, true);
        creerReponse("Faux", 1, true);
        instructions.textContent = "Choisissez la bonne réponse.";
        boutonAjouterReponse.hidden = true;
    } else {
        creerReponse("", 0);
        creerReponse("", 1);
        instructions.textContent = "Entrez 2 à 5 réponses possibles et choisissez la bonne.";
        boutonAjouterReponse.hidden = false;
    }
}

// Prépare le formulaire au chargement de la page
export function initFormulaireQuestion() {
    if (!conteneur || !boutonAjouterReponse || !instructions) return;

    creerReponse("", 0);
    creerReponse("", 1);

    boutonAjouterReponse.addEventListener("click", function () {
        const nombre = conteneur.children.length;
        if (nombre < MAX_REPONSES) creerReponse("", nombre);
        if (nombre + 1 >= MAX_REPONSES) boutonAjouterReponse.hidden = true;
    });

    boutonsTypes.forEach(function (bouton) {
        bouton.addEventListener("click", () => choisirType(bouton.dataset.type));
    });
}

// Vide le formulaire
export function reinitialiserFormulaire() {
    champEnonce.value = "";
    choisirType("choix_multiple");
}

// Remplit le formulaire avec une question existante
export function remplirFormulaire(question) {
    champEnonce.value = question.enonce;
    choisirType(question.type);

    conteneur.innerHTML = "";
    question.reponses.forEach(function (r, i) {
        creerReponse(r.texte, i, question.type === "vrai_faux");
    });
    conteneur.querySelectorAll(".new-answer-correct input").forEach(function (choix, i) {
        choix.checked = question.reponses[i].est_correcte;
    });

    if (question.type === "choix_multiple") {
        boutonAjouterReponse.hidden = question.reponses.length >= MAX_REPONSES;
    }
}

// Retourne la question saisie, ou null (avec un message) si elle est incomplète
export function lireFormulaire() {
    const enonce = champEnonce.value.trim();
    const type = document.querySelector(".question-types button.selected").dataset.type;

    if (enonce === "") {
        alert("Veuillez écrire une question.");
        return null;
    }

    const reponses = Array.from(conteneur.querySelectorAll(".new-answer-row"), (ligne) => ({
        texte: ligne.querySelector(".new-answer-text").value.trim(),
        est_correcte: ligne.querySelector(".new-answer-correct input").checked,
    }));

    if (reponses.some((r) => r.texte === "")) {
        alert("Veuillez remplir toutes les réponses.");
        return null;
    }

    return { enonce, type, reponses };
}
