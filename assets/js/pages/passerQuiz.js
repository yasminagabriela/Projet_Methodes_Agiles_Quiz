/* Répondre à un quiz (passerQuiz.php) */
import { fermerAuClicExterieur } from "../composants/confirmation.js";

// La correction se fait sur le serveur ; ici on gère seulement l'affichage et la confirmation
export function initPasserQuiz() {
    const formulaire = document.getElementById("quiz-public-form");
    if (!formulaire) return;

    const dialogue = document.getElementById("soumettre-dialog");
    const cartes = formulaire.querySelectorAll(".quiz-question-card");

    // Nombre de questions qui ont au moins une réponse cochée
    const compterRepondues = () =>
        Array.from(cartes).filter((carte) => carte.querySelector("input:checked")).length;

    // Barre de progression
    formulaire.addEventListener("change", function () {
        const repondues = compterRepondues();
        document.getElementById("progress-text").textContent = repondues + " / " + cartes.length + " réponses";
        document.getElementById("progress-fill").style.width = (repondues / cartes.length * 100) + "%";
    });

    formulaire.addEventListener("submit", function (e) {
        // On bloque l'envoi pour d'abord demander la confirmation
        e.preventDefault();

        const repondues = compterRepondues();
        const total = cartes.length;
        const erreur = document.getElementById("quiz-erreur");

        erreur.hidden = repondues >= total;
        if (repondues < total) return;

        document.getElementById("soumettre-message").textContent =
            "Vous avez répondu à " + repondues + " question" + (repondues > 1 ? "s" : "") +
            " sur " + total + ". Une fois envoyées, vos réponses ne pourront plus être modifiées.";

        dialogue.returnValue = "";
        dialogue.showModal();
    });

    // On envoie seulement si l'étudiant a cliqué « Soumettre »
    dialogue.addEventListener("close", function () {
        if (dialogue.returnValue === "envoyer") formulaire.submit();
    });

    fermerAuClicExterieur(dialogue);
}
