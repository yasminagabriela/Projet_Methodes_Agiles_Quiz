/* Onglets « Questions » et « Résultats » */
export function initOnglets() {
    const ongletQuestions = document.getElementById("tab-questions");
    const ongletResultats = document.getElementById("tab-results");
    const sectionQuestions = document.querySelector(".quiz-questions");
    const sectionResultats = document.querySelector(".quiz-results");
    if (!ongletQuestions || !ongletResultats || !sectionQuestions || !sectionResultats) return;

    // Affiche une section et cache l'autre
    function afficher(resultats) {
        sectionQuestions.hidden = resultats;
        sectionResultats.hidden = !resultats;
        ongletQuestions.classList.toggle("active", !resultats);
        ongletResultats.classList.toggle("active", resultats);
    }

    ongletResultats.addEventListener("click", () => afficher(true));
    ongletQuestions.addEventListener("click", () => afficher(false));
}
