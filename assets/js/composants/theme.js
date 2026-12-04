/* Mode clair / sombre */
import { url } from "../core/chemins.js";

export function initTheme() {
    const bouton = document.getElementById("theme-toggle");
    if (!bouton) return;
    const image = bouton.querySelector("img");

    function appliquer(sombre) {
        document.body.classList.toggle("dark-mode", sombre);
        image.src = url("assets/images/" + (sombre ? "light-mode.png" : "dark-mode.png"));
    }

    // Au chargement : reprendre le thème sauvegardé
    appliquer(localStorage.getItem("theme") === "dark");

    // Au clic : inverser le thème et mémoriser le choix dans le navigateur
    bouton.addEventListener("click", function () {
        const sombre = !document.body.classList.contains("dark-mode");
        appliquer(sombre);
        localStorage.setItem("theme", sombre ? "dark" : "light");
    });
}
