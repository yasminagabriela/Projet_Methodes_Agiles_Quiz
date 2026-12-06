// Construit une adresse à partir de la racine du projet,
// peu importe le dossier de la page affichée
export function url(chemin) {
    return new URL("../../../" + chemin, import.meta.url).href;
}
