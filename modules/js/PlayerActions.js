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

    /** Enter High Noon Build a Deed sub-state. */
    onPlayDeed() {
        this.bga.actions.performAction('actPlayDeed', {});
    }

    /** Enter High Noon Move Your Dude — select Dude. */
    onMoveDude() {
        this.bga.actions.performAction('actMoveDude', {});
    }

    onSelectMoveDude() {
        if (!this.bga.players.isCurrentPlayerActive() || !this._moveDudeSelectedId) {
            return;
        }
        this.bga.actions.performAction('actSelectMoveDude', {
            card_id: Number(this._moveDudeSelectedId),
        });
    }

    onSelectMoveDestination() {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const dest = this._moveDudeSelectedDestination;
        if (!dest?.location) {
            return;
        }
        this.bga.actions.performAction('actSelectMoveDestination', {
            location: String(dest.location),
        });
    }

    onCancelMoveDude() {
        this.bga.actions.performAction('actBack', {});
    }

    /**
     * Confirm build: server checks affordability, pays, moves deed from hand
     * onto the chosen street end / Out of Town.
     *
     * @param {'left'|'right'|'outOfTown'} side
     */
    onBuildDeed(side) {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const selected = this.startingHand?.getSelection?.() || [];
        if (selected.length !== 1) {
            return;
        }
        const card = selected[0];
        if (card?.type !== 'deed') {
            return;
        }
        // Server re-checks cost / Unique / Gadget before moving the card.
        this.bga.actions.performAction('actBuildDeed', {
            card_id: Number(card.id),
            side: side || 'outOfTown',
        });
    }

    onHighNoonPass() {
        this.bga.actions.performAction('actHighNoonPass', {});
    }

    onCancelBuildDeed() {
        this.bga.actions.performAction('actBack', {});
    }
}
