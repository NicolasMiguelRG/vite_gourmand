import { Controller } from '@hotwired/stimulus';

/**
 * Affiche ou cache le mot de passe tapé.
 *
 * @extends {Controller<HTMLElement>}
 */
export default class extends Controller {
    static targets = ['champ', 'bouton'];

    /**
     * Change le type du champ, puis met à jour le bouton.
     */
    basculer() {
        const cache = this.champTarget.type === 'password';

        this.champTarget.type = cache ? 'text' : 'password';
        this.boutonTarget.setAttribute('aria-pressed', cache);
    }
}