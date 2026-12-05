/* Choix du rôle étudiant / enseignant (page de connexion) */
export function initChoixRole() {
    const etudiant = document.getElementById("etudiant-label");
    const enseignant = document.getElementById("enseignant-label");
    const erreur = document.querySelector(".error-text");
    if (!etudiant || !enseignant) return;

    // Met en évidence le rôle sélectionné
    function choisir(choisi, autre) {
        choisi.classList.add("selected");
        autre.classList.remove("selected");
        // Cacher le message d'erreur quand on change de rôle
        if (erreur) erreur.style.display = "none";
    }

    etudiant.addEventListener("click", () => choisir(etudiant, enseignant));
    enseignant.addEventListener("click", () => choisir(enseignant, etudiant));
}
