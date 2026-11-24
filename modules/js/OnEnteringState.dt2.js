/**
 *------
 * BGA framework: Gregory Isabelli & Emmanuel Colin & BoardGameArena
 * doomtown implementation : © BugLaden
 *
 * This code has been produced on the BGA studio platform for use on http://boardgamearena.com.
 * See http://en.boardgamearena.com/#!doc/Studio for more information.
 * -----
 *
 * modules/js/OnEnteringState.dt2.js
 *
 * Weird West Edition (dt2) card-specific onEnteringState handlers
 * (7s5s OnEnteringState.7s5s.js pattern).
 *
 */

import { OnEnteringState as OnEnteringStateCore } from './OnEnteringState.js';

/**
 * Core High Noon / Nightfall enter, then dt2 card states.
 */
export class OnEnteringState extends OnEnteringStateCore {
    /**
     * @param {string} stateName
     * @param {{ args?: object } | null} args
     */
    onEnteringState(stateName, args) {
        super.onEnteringState(stateName, args);
        this.onEnteringState_dt2(stateName, args);
    }

    /**
     * @param {string} stateName
     * @param {{ args?: object } | null} args
     */
    onEnteringState_dt2(stateName, args) {
        const stateArgs = args?.args ?? args ?? {};
        switch (stateName) {
            case 'highNoon24012':
                this.showHighNoon24012(stateArgs);
                break;
            case 'nightfallBegin24012':
                this.showNightfallBegin24012(stateArgs);
                break;
        }
    }

    /**
     * Highlight Actin' target Dudes (Sloane Gang Town Square boot).
     *
     * @param {object} args
     */
    showHighNoon24012(args) {
        this.clearActinDudeUi();
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const ids = Array.isArray(args?.actinDudeIds)
            ? args.actinDudeIds.map((id) => Number(id))
            : [];
        this._actinDudeSelectableIds = new Set(ids);
        this._actinDudeSelectedId = null;
        this.applyActinDudeHighlights();
        this.refreshHighNoon24012Buttons();
    }

    clearHighNoon24012() {
        this.clearActinDudeUi();
    }

    clearActinDudeUi() {
        document.querySelectorAll('.dt-actin-selectable, .dt-actin-selected').forEach((el) => {
            el.classList.remove('dt-actin-selectable', 'dt-actin-selected');
            if (el._dtActinClick) {
                el.removeEventListener('click', el._dtActinClick);
                delete el._dtActinClick;
            }
        });
        this._actinDudeSelectableIds = null;
        this._actinDudeSelectedId = null;
    }

    applyActinDudeHighlights() {
        const selectable = this._actinDudeSelectableIds || new Set();
        selectable.forEach((id) => {
            const target = this.getDudeHighlightElement(id);
            if (!target) {
                return;
            }
            target.classList.add('dt-actin-selectable');
            if (this._actinDudeSelectedId === id) {
                target.classList.add('dt-actin-selected');
            }
            const handler = (event) => {
                event.preventDefault();
                event.stopPropagation();
                this._actinDudeSelectedId = id;
                document.querySelectorAll('.dt-actin-selected').forEach((node) => {
                    node.classList.remove('dt-actin-selected');
                });
                target.classList.add('dt-actin-selected');
                this.refreshHighNoon24012Buttons();
            };
            target._dtActinClick = handler;
            target.addEventListener('click', handler);
        });
    }

    /**
     * Nightfall Sloane Gang reward UI.
     *
     * @param {object} args
     */
    showNightfallBegin24012(args) {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.refreshNightfallBegin24012Buttons(args || {});
    }

    clearNightfallBegin24012() {
        ['actSloaneGangGainGhostRock-btn', 'actSloaneGangGainControlPoint-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
    }
}
