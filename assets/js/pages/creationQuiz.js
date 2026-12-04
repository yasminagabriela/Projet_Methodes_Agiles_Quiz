/* Création d'un nouveau quiz (quiz.php sans identifiant) */
import { enregistrerQuiz, pendantEnvoi } from "../core/api.js";
import { url } from "../core/chemins.js";
import { confirmer } from "../composants/confirmation.js";
import { lireFormulaire, remplirFormulaire, reinitialiserFormulaire } from "../questions/formulaire.js";
import { afficherQuestions } from "../questions/liste.js";

// Rien n'est envoyé au serveur avant le clic sur « Enregistrer le quiz »
export function initCreationQuiz() {
    const boutonAjouter = document.querySelector(".add-question");
    const liste = document.getElementById("questions-list");
    // Seulement pour un nouveau quiz (le bouton « Enregistrer le quiz » est présent)
    if (!boutonAjouter || !liste || !document.getElementById("save-quiz")) return;

    const panneau = document.getElementById("new-question-panel");
    const titrePanneau = panneau.querySelector("h3");
    const boutonValider = document.getElementById("new-save-question");
    const boutonAnnuler = document.getElementById("new-cancel-question");
    const boutonEnregistrerQuiz = document.getElementById("save-quiz");
    const messageVide = document.querySelector(".questions-empty");

    // Les questions gardées en mémoire jusqu'au clic sur « Enregistrer le quiz »
    const questions = [];
    // Position de la question en cours de modification (null = aucune)
    let indexEnModification = null;

    const positionDe = (bloc) => Array.from(liste.children).indexOf(bloc);

    function ouvrirPanneau() {
        panneau.hidden = false;
        messageVide.hidden = true;
        boutonAjouter.hidden = true;
        document.getElementById("new-question-text").focus();
    }

    // Ferme le formulaire et le remet en mode « Nouvelle question »
    function fermerPanneau() {
        if (indexEnModification !== null) {
            indexEnModification = null;
            titrePanneau.textContent = "Nouvelle question";
            boutonValider.textContent = "Ajouter la question";
            reinitialiserFormulaire();
        }
        panneau.hidden = true;
        boutonAjouter.hidden = false;
    }

    boutonAjouter.addEventListener("click", ouvrirPanneau);

    boutonAnnuler.addEventListener("click", function () {
        fermerPanneau();
        if (liste.querySelectorAll(".question-block").length === 0) {
            messageVide.hidden = false;
        }
    });

    // Ajouter une question, ou remplacer celle qu'on modifie
    boutonValider.addEventListener("click", function () {
        const question = lireFormulaire();
        if (!question) return;

        if (indexEnModification === null) {
            questions.push(question);
            reinitialiserFormulaire();
        } else {
            questions[indexEnModification] = question;
        }

        fermerPanneau();
        afficherQuestions(liste, questions);
    });

    // Un seul écouteur pour les boutons de toutes les questions
    liste.addEventListener("click", async function (e) {
        const bloc = e.target.closest(".question-block");
        if (!bloc) return;
        const index = positionDe(bloc);

        if (e.target.classList.contains("q-modifier")) {
            indexEnModification = index;
            titrePanneau.textContent = "Modifier la question " + (index + 1);
            boutonValider.textContent = "Enregistrer la modification";
            remplirFormulaire(questions[index]);
            ouvrirPanneau();
        }

        if (e.target.classList.contains("q-supprimer")) {
            const ok = await confirmer(
                "Supprimer cette question ?",
                "La question " + (index + 1) + " sera retirée du quiz."
            );
            if (!ok) return;

            // Si on était en train de modifier une question, fermer le formulaire
            if (indexEnModification !== null) boutonAnnuler.click();

            questions.splice(index, 1);
            afficherQuestions(liste, questions);
        }
    });

    // Envoi du quiz complet, après vérification du titre et des questions
    boutonEnregistrerQuiz.addEventListener("click", function () {
        const quiz = {
            titre: document.getElementById("title").value.trim(),
            description: document.getElementById("description").value.trim(),
            questions,
        };

        if (quiz.titre === "") {
            document.querySelector(".quiz-options").open = true;
            document.getElementById("title").focus();
            alert("Le quiz doit avoir un titre.");
            return;
        }
        if (questions.length === 0) {
            alert("Ajoutez au moins une question.");
            return;
        }

        pendantEnvoi(boutonEnregistrerQuiz, async function () {
            if (!(await enregistrerQuiz(quiz))) return false;
            window.location.href = url("index.php");
            return true;
        });
    });
}
