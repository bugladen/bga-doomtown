/**
 *------
 * BGA framework: Gregory Isabelli & Emmanuel Colin & BoardGameArena
 * doomtown implementation : © BugLaden
 *
 * This code has been produced on the BGA studio platform for use on http://boardgamearena.com.
 * See http://en.boardgamearena.com/#!doc/Studio for more information.
 * -----
 *
 * modules/js/PlayerActions.js
 *
 * Player action submitters (7s5s PlayerActions.js pattern).
 *
 */

import { OnUpdateActionButtons } from './OnUpdateActionButtons.js';

/**
 * Client → server `act*` calls. Game extends this so handlers remain `this.*`.
 */
export class PlayerActions extends OnUpdateActionButtons {
    ///////////////////////////////////////////////////
    //// Player's action

    /**
     * @param {string} deckId
     */
    onPickDeck(deckId) {
        this.bga.actions.performAction('actPickDeck', {
            deck_type: 'starter',
            deck_id: deckId,
            deck_json: '',
        });
    }

    onConfirmGamblin() {
        this.bga.actions.performAction('actConfirmGamblin', {});
    }

    onConfirmStartingDudes() {
        const selected = this.startingHand?.getSelection() || [];
        const cardIds = selected.map((card) => card.id).join(',');
        this.bga.actions.performAction('actChooseStartingDudes', {
            card_ids: cardIds,
        });
    }

    /**
     * @param {'left'|'right'} side
     */
    onChooseCoreDeedSide(side) {
        this.bga.actions.performAction('actChooseCoreDeedSide', {
            side,
        });
    }

    onConfirmUpkeepDiscard() {
        if (!this._upkeepDiscardSelected || !this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const cardIds = [...this._upkeepDiscardSelected].join(',');
        this.bga.actions.performAction('actConfirmUpkeepDiscard', {
            card_ids: cardIds,
        });
    }
}
