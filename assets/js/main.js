// Point d'entrée : chaque fonction ne fait rien si ses éléments ne sont pas dans la page
import { initTheme } from "./composants/theme.js";
import { initChoixRole } from "./composants/choixRole.js";
import { initOnglets } from "./composants/onglets.js";
import { initFormulaireQuestion } from "./questions/formulaire.js";
import { initCreationQuiz } from "./pages/creationQuiz.js";
import { initQuizEnregistre } from "./pages/quizEnregistre.js";
import { initModifierQuestion } from "./pages/modifierQuestion.js";
import { initPasserQuiz } from "./pages/passerQuiz.js";

initTheme();
initChoixRole();
initOnglets();
initFormulaireQuestion();   // doit être appelé avant les pages qui remplissent le formulaire
initCreationQuiz();
initQuizEnregistre();
initModifierQuestion();
initPasserQuiz();
