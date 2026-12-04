/* Quiz déjà enregistré dans la base de données (quiz.php?id=…) */
import { enregistrerQuestion, supprimerQuestion, supprimerQuiz, pendantEnvoi } from "../core/api.js";
import { url } from "../core/chemins.js";
import { confirmer } from "../composants/confirmation.js";
import { lireFormulaire, reinitialiserFormulaire } from "../questions/formulaire.js";

// Suppression d'une question (effet immédiat dans la base de données)
function initSuppressionQuestion() {
    const liste = document.getElementById("questions-list");
    if (!liste) return;

    liste.addEventListener("click", async function (e) {
        if (!e.target.classList.contains("q-supprimer")) return;

        // Seules les questions déjà enregistrées ont un data-id
        const bloc = e.target.closest(".question-block");
        if (!bloc || !bloc.dataset.id) return;

        const numero = bloc.querySelector(".q-numero").textContent;
        const ok = await confirmer(
            "Supprimer cette question ?",
            "La question " + numero + " et toutes ses réponses seront supprimées définitivement."
        );
        if (!ok) return;

        pendantEnvoi(e.target, async function () {
            if (!(await supprimerQuestion(Number(bloc.dataset.id)))) return false;
            // Recharger : numéros, compteurs et statut « Brouillon » à jour
            window.location.reload();
            return true;
        });
    });
}

// Suppression du quiz au complet, puis retour au tableau de bord
function initSuppressionQuiz() {
    const bouton = document.getElementById("supprimer-quiz");
    if (!bouton) return;

    bouton.addEventListener("click", async function () {
        const titre = document.querySelector(".quiz-banner h1").textContent;
        const ok = await confirmer(
            "Supprimer ce quiz ?",
            "Le quiz « " + titre + " », ses questions et ses réponses seront supprimés définitivement."
        );
        if (!ok) return;

        pendantEnvoi(bouton, async function () {
            if (!(await supprimerQuiz(Number(bouton.dataset.id)))) return false;
            window.location.href = url("index.php");
            return true;
        });
    });
}

// Bouton « Modifier le quiz » : ouvre les paramètres (titre et description)
function initModificationQuiz() {
    const bouton = document.getElementById("modifier-quiz");
    if (!bouton) return;

    bouton.addEventListener("click", function () {
        const parametres = document.querySelector(".quiz-options");
        parametres.open = true;
        parametres.scrollIntoView({ behavior: "smooth", block: "center" });
        document.getElementById("title").focus({ preventScroll: true });
    });
}

// Ajout d'une question à un quiz déjà enregistré
function initAjoutQuestion() {
    const boutonSupprimerQuiz = document.getElementById("supprimer-quiz");
    const boutonAjouter = document.querySelector(".add-question");
    if (!boutonSupprimerQuiz || !boutonAjouter) return;

    const panneau = document.getElementById("new-question-panel");
    const boutonValider = document.getElementById("new-save-question");
    const messageVide = document.querySelector(".questions-empty");
    const sansQuestion = !messageVide.hidden;

    function afficherPanneau(visible) {
        panneau.hidden = !visible;
        boutonAjouter.hidden = visible;
        messageVide.hidden = visible || !sansQuestion;
    }

    boutonAjouter.addEventListener("click", function () {
        afficherPanneau(true);
        document.getElementById("new-question-text").focus();
    });

    document.getElementById("new-cancel-question").addEventListener("click", function () {
        reinitialiserFormulaire();
        afficherPanneau(false);
    });

    boutonValider.addEventListener("click", function () {
        const question = lireFormulaire();
        if (!question) return;

        pendantEnvoi(boutonValider, async function () {
            const quizId = Number(boutonSupprimerQuiz.dataset.id);
            if (!(await enregistrerQuestion({ quiz_id: quizId, ...question }))) return false;
            window.location.reload();
            return true;
        });
    });
}

export function initQuizEnregistre() {
    initModificationQuiz();
    initAjoutQuestion();
    initSuppressionQuestion();
    initSuppressionQuiz();
}
