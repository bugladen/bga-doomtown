/**
 *------
 * BGA framework: Gregory Isabelli & Emmanuel Colin & BoardGameArena
 * doomtown implementation : © BugLaden
 *
 * This code has been produced on the BGA studio platform for use on http://boardgamearena.com.
 * See http://en.boardgamearena.com/#!doc/Studio for more information.
 * -----
 *
 * modules/js/Game.js
 *
 * doomtown user interface — thin hub composing Setup / state / action mixins.
 *
 */

import { Tippy } from './Tippy.js';
import { PlayerActions } from './PlayerActions.js';

// 7s5s pattern: studio host or #debug hash enables console logging helpers.
window.isDebug =
    window.location.host === 'studio.boardgamearena.com' ||
    window.location.hash.indexOf('debug') > -1;
window.debug = window.isDebug
    ? console.info.bind(window.console)
    : function () {};
// WHY: Overlay is CSS `attr(data-card-id)` on `html.dt-debug`. Class lives on
// <html> because discard/move flyers mount on document.body, outside #game_play_area.
if (window.isDebug) {
    document.documentElement.classList.add('dt-debug');
}

/**
 * Inheritance chain (7s5s dojo mixins → ES classes):
 * Utilities → Notifications → Setup → OnEnteringState → OnEnteringState.dt2
 *   → OnLeavingState → OnLeavingState.dt2 → OnUpdateActionButtons
 *   → OnUpdateActionButtons.dt2 → PlayerActions → Game
 */
export class Game extends PlayerActions {
    constructor(bga) {
        super();
        this.bga = bga;
        this.tippy = new Tippy();
        /** @type {Object.<string|number, object>} */
        this.cardProperties = {};
        /** @type {Object.<string|number, object>} */
        this.logCardCache = {};
        /** @type {number} */
        this.log_span_num = 0;
        /** @type {number} */
        this.startingChoiceStash = 0;
        /** @type {Promise<void> | null} */
        this._startingHandMutation = null;
        /** @type {Promise<void> | null} */
        this._gamblingHandMutation = null;
        /** @type {object | null} */
        this.gamblingHand = null;
        /** @type {boolean} */
        this.gamblingHandIsMobile = false;

        // Conditions — must match Game::…_CONDITION PHP string constants
        this.SLOANE_GANG_CONDITION = 'The Sloane Gang (Town Square at Nightfall)';
        this.ROWDY_CONDITION = 'Rowdy';
        this.STUD_UNTIL_END_CONDITION = 'Stud until the end of the shootout';
        this.CHARLIES_PLACE_PLUS_BULLETS_CONDITION = "Charlie's Place (+2 bullets until Nightfall)";
        this.CHARLIES_PLACE_MINUS_BULLETS_CONDITION = "Charlie's Place (-2 bullets until Nightfall)";
        this.HIDING_IN_THE_SHADOWS_CONDITION =
            'Hiding in the Shadows (cannot be targeted or affected by opposing Shootout abilities)';
        this.PINNED_DOWN_CONDITION =
            'Pinned Down (must be selected as first casualty; -3 bullets if chosen as shooter)';
    }
}
