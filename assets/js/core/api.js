// Tous les échanges avec le serveur passent par ce fichier
import { url } from "./chemins.js";

// Envoie du JSON à un fichier du dossier api/
async function envoyer(fichier, donnees) {
    const res = await fetch(url("api/" + fichier), {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify(donnees),
    });
    return { ok: res.ok, result: await res.json() };
}

// Retourne le résultat, ou null (avec un message) si le serveur refuse
async function appeler(fichier, donnees) {
    const { ok, result } = await envoyer(fichier, donnees);
    if (!ok) {
        alert(result.erreur);
        return null;
    }
    return result;
}

// Une fonction par action, utilisée par les pages
export const enregistrerQuiz = (quiz) => appeler("enregistrerQuiz.php", quiz);
export const enregistrerQuestion = (question) => appeler("enregistrerQuestion.php", question);
export const supprimerQuestion = (id) => appeler("supprimerQuestion.php", { id });
export const supprimerQuiz = (id) => appeler("supprimerQuiz.php", { id });

// Désactive le bouton pendant l'appel (évite un double envoi).
// L'action retourne true si la page change : le bouton reste alors désactivé.
export async function pendantEnvoi(bouton, action) {
    bouton.disabled = true;
    try {
        if (await action()) return;
    } catch (err) {
        alert("Erreur de connexion avec le serveur.");
    }
    bouton.disabled = false;
}
