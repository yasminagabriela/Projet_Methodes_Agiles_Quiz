/* Boîtes de dialogue */

// Cliquer en dehors de la boîte = annuler
export function fermerAuClicExterieur(dialogue) {
    dialogue.addEventListener("click", function (e) {
        if (e.target === dialogue) dialogue.close();
    });
}

// La boîte de confirmation de la page (si elle existe)
const dialogue = document.getElementById("confirm-dialog");
if (dialogue) fermerAuClicExterieur(dialogue);

// Retourne true si l'utilisateur confirme la suppression, false sinon
export function confirmer(titre, message) {
    // Si la boîte n'existe pas dans la page, on utilise celle du navigateur
    if (!dialogue) {
        return Promise.resolve(window.confirm(message));
    }

    document.getElementById("confirm-title").textContent = titre;
    document.getElementById("confirm-message").textContent = message;
    dialogue.returnValue = "";   // sinon la touche Échap garderait la valeur du dernier clic

    // La réponse arrive plus tard, à la fermeture de la boîte : on retourne une promesse
    return new Promise(function (resolve) {
        dialogue.addEventListener("close", function () {
            resolve(dialogue.returnValue === "supprimer");
        }, { once: true });
        dialogue.showModal();
    });
}
