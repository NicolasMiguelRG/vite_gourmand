import { Controller } from '@hotwired/stimulus';

/**
 * Compte les caractères d'un champ de texte.
 *
 * @extends {Controller<HTMLElement>}
 */
export default class extends Controller {
    static targets = ['champ', 'affichage'];

    /**
     * Affiche le total dès l'ouverture de la page.
     */
    connect() {
        this.compter();
    }

    /**
     * Compte les caractères et met à jour l'affichage.
     */
    compter() {
        const nombre = this.champTarget.value.length;
        const maximum = this.champTarget.maxLength;

        this.affichageTarget.textContent = nombre + ' / ' + maximum + ' caractères';
    }
}