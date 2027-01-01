import { Controller } from '@hotwired/stimulus';

/**
 * Passe une carte de la lecture à la modification.
 *
 * @extends {Controller<HTMLElement>}
 */
export default class extends Controller {
    static targets = ['lecture', 'modification', 'crayon', 'actions'];

    /**
     * Rouvre la carte si un de ses champs contient une erreur.
     */
    connect() {
        if (this.modificationTarget.querySelector('.is-invalid')) {
            this.ouvrir();
        }
    }

    /**
     * Cache le texte et le crayon, puis montre les champs et les boutons.
     */
    ouvrir() {
        this.lectureTarget.hidden = true;
        this.crayonTarget.hidden = true;
        this.modificationTarget.hidden = false;
        this.actionsTarget.hidden = false;

        this.modificationTarget.querySelector('input').focus();
    }
}