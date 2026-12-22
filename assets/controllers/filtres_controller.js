import { Controller } from '@hotwired/stimulus';


/**
 * Contrôleur du formulaire de filtres des menus.
 * 
 * @extends {Controller<HTMLFormElement>}
 */
export default class extends Controller {
    /**
     * Envoie les filtres du formulaire au serveur en AJAX et remplace la liste des menus par le HTML reçu.
     * 
     * @returns {Promise<void>}
     */
    async filtrer() {
        const champs = new FormData(this.element)
        const adresse = new URLSearchParams(champs);

        // Synchroniser le compteur avec le formulaire
        this.compterFiltres();

        // Cet en-tête permet au serveur de reconnaître une requête AJAX
        const reponse = await fetch(this.element.action + '?' + adresse, {
            headers: { 'X-Requested-With' : 'XMLHttpRequest'}
        });
        const html = await reponse.text();
        document.getElementById('liste-menus').innerHTML = html;
    }

    /**
     * Réinitialise le formulaire de filtres à ses valeurs par défaut, puis met à jour les prix affichés et la liste des menus.
     * 
     * @returns {void}
     */
    reinitialiser() {
        this.element.reset();
        this.afficherPrix();
        this.filtrer();
    }

    /**
     * Empêche les deux curseurs de prix de se croiser : celui que l'on bouge pousse l'autre.
     * 
     * @param {Event} evenement l'évenement envoyé par le curseur que l'on bouge.
     * @returns {void} 
     */
    limiterFourchette(evenement) {
        const curseurMin = document.getElementById('fourchetteMin');
        const curseurMax = document.getElementById('fourchetteMax');

        //Number() transforme le texte du curseur en nombre, pour bien comparer
        if (Number(curseurMin.value) > Number(curseurMax.value)) {
            //La poignée que le visiteur bouge entraîne l'autre avec elle
            if (evenement.target === curseurMin) {
                curseurMax.value = curseurMin.value;
            } else {
                curseurMin.value = curseurMax.value;
            }
        }
    }
    /**
     * Affiche les prix minimum et maximum choisis à côté des curseurs de la fourchette de prix.
     * 
     * @returns {void}
     */
    afficherPrix() {
        document.getElementById('valeurMin').textContent = document.getElementById('fourchetteMin').value;
        document.getElementById('valeurMax').textContent = document.getElementById('fourchetteMax').value;
    }

    /**
     * Compte les filtres utilisés et affiche leur nombre sur le bouton.
     * 
     * @returns {void}
     */
    compterFiltres() {
        const champs = new FormData(this.element);
        let nombre = 0;
        //Un champ vide ne compte pas
        for (const filtres of ['theme', 'regime', 'personnes', 'prixMaximum']) {
            if (champs.get(filtres) !== '') {
                nombre++;
            }
        }

        const curseurMin = document.getElementById('fourchetteMin');
        const curseurMax = document.getElementById('fourchetteMax');
        // Le prix min et max compte pour un seul critère, dès qu'une poignée a bougé.
        if (curseurMin.value !== curseurMin.defaultValue || curseurMax.value !== curseurMax.defaultValue) {
            nombre++;
        }
        document.getElementById('nombreFiltres').textContent = nombre;
    }
}