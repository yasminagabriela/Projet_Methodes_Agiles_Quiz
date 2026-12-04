/* Affichage de la liste des questions */

// Met à jour l'onglet et le badge ; retourne le nombre de questions affichées
export function mettreAJourCompteurs(liste) {
    const n = liste.querySelectorAll(".question-block").length;

    document.getElementById("tab-questions").textContent = "Questions (" + n + ")";
    document.querySelector(".quiz-badges span:nth-child(2)").textContent =
        n + (n > 1 ? " questions" : " question");

    return n;
}

// Construit une réponse. textContent évite d'interpréter du HTML saisi par l'utilisateur.
function creerLigneReponse(reponse, index) {
    const ligne = document.createElement("div");
    ligne.className = "reponse-row";
    if (reponse.est_correcte) ligne.classList.add("correcte");

    const lettre = document.createElement("span");
    lettre.className = "reponse-lettre";
    lettre.textContent = String.fromCharCode(65 + index);

    const contenu = document.createElement("span");
    contenu.textContent = reponse.texte;

    ligne.append(lettre, contenu);

    if (reponse.est_correcte) {
        const indication = document.createElement("span");
        indication.className = "bonne-reponse";
        indication.textContent = "✓ Bonne réponse";
        ligne.appendChild(indication);
    }

    return ligne;
}

// Redessine les questions pas encore enregistrées avec le modèle (template)
export function afficherQuestions(liste, questions) {
    const modele = document.getElementById("question-template");

    liste.querySelectorAll('.question-block[data-temporaire="true"]').forEach((q) => q.remove());

    questions.forEach(function (q, i) {
        const carte = modele.content.cloneNode(true);
        carte.querySelector(".question-block").dataset.temporaire = "true";

        carte.querySelector(".q-numero").textContent = i + 1;
        carte.querySelector(".q-enonce").textContent = q.enonce;
        carte.querySelector(".q-type").textContent = q.type === "choix_multiple" ? "QCM" : "Vrai/Faux";
        carte.querySelector(".q-reponses").append(...q.reponses.map(creerLigneReponse));

        liste.appendChild(carte);
    });

    const n = mettreAJourCompteurs(liste);
    const panneauOuvert = !document.getElementById("new-question-panel").hidden;
    document.querySelector(".questions-empty").hidden = n > 0 || panneauOuvert;
}
