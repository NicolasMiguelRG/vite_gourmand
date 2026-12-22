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
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });

        // SI le serveur répond par une erreur, on prévient le visiteur et on s'arrête là
        if (!reponse.ok) {
            document.getElementById('liste-menus').textContent = 'Erreur : les menus n\'ont pas pu être chargés. Réessayez dans quelques minutes.';
            return;
        }

        const html = await reponse.text();
        document.getElementById('liste-menus').innerHTML = html;

        // Annonce le nombre de menus aux lecteurs d'écran
        const nombreMenus = document.querySelectorAll('.carte-menu').length;
        document.getElementById('messageResultat').textContent = nombreMenus + ' menu(s) affiché(s)';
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

        // La dernière poignée bougée passe devant, pour pouvoir séparer les deux
        if (evenement.target === curseurMin) {
            curseurMin.style.zIndex = 1;
            curseurMax.style.zIndex = 0;
        } else if (evenement.target === curseurMax) {
            curseurMin.style.zIndex = 0;
            curseurMax.style.zIndex = 1;
        }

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

        // Position de chaque poignée sur la barre, en pourcentage
        const curseurMin = document.getElementById('fourchetteMin');
        const curseurMax = document.getElementById('fourchetteMax');
        const etendue = curseurMin.max - curseurMin.min;
        const debut = (curseurMin.value - curseurMin.min) / etendue * 100;
        const fin = (curseurMax.value - curseurMin.min) / etendue * 100;

        // Transmet les positions aux variables CSS de la barre
        const barre = document.querySelector('.curseur-double');
        barre.style.setProperty('--debut', debut + '%');
        barre.style.setProperty('--fin', fin + '%');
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