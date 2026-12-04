/* Modification d'une question enregistrée (modifierQuestion.php) */
import { enregistrerQuestion, pendantEnvoi } from "../core/api.js";
import { url } from "../core/chemins.js";
import { lireFormulaire, remplirFormulaire } from "../questions/formulaire.js";

export function initModifierQuestion() {
    const panneau = document.getElementById("edit-question-panel");
    if (!panneau) return;

    // Les données de la question sont placées dans la page par PHP
    const question = JSON.parse(panneau.dataset.question);
    const boutonEnregistrer = document.getElementById("new-save-question");
    const retourAuQuiz = (id) => {
        window.location.href = url("pages/enseignant/quiz.php?id=" + id);
    };

    remplirFormulaire(question);

    document.getElementById("new-cancel-question")
        .addEventListener("click", () => retourAuQuiz(question.quizId));

    boutonEnregistrer.addEventListener("click", function () {
        const saisie = lireFormulaire();
        if (!saisie) return;

        pendantEnvoi(boutonEnregistrer, async function () {
            const result = await enregistrerQuestion({ id: question.id, ...saisie });
            if (!result) return false;
            retourAuQuiz(result.quiz_id);
            return true;
        });
    });
}
