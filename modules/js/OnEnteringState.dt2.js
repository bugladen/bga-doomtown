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
            case 'highNoon24009':
                this.showHighNoon24009(stateArgs);
                break;
            case 'highNoon24009Boot':
                this.showHighNoon24009Boot(stateArgs);
                break;
            case 'highNoon24012':
                this.showHighNoon24012(stateArgs);
                break;
            case 'highNoon24078':
                this.showHighNoon24078(stateArgs);
                break;
            case 'shootoutResolution24085':
                this.showShootoutResolution24085(stateArgs);
                break;
            case 'shootout24181':
                this.showShootout24181(stateArgs);
                break;
            case 'shootout24181Joker':
                this.showShootout24181Joker(stateArgs);
                break;
            case 'shootout24086':
                this.showShootout24086(stateArgs);
                break;
            case 'nightfallBegin24012':
                this.showNightfallBegin24012(stateArgs);
                break;
        }
    }

    /**
     * Highlight Law Dogs bounty targets (single-select).
     *
     * @param {object} args
     */
    showHighNoon24009(args) {
        this.clearActinDudeUi();
        this.clearLawDogsBootUi();
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const ids = Array.isArray(args?.actinDudeIds)
            ? args.actinDudeIds.map((id) => Number(id))
            : [];
        this._actinDudeSelectableIds = new Set(ids);
        this._actinDudeSelectedId = null;
        this._actinDudeRefreshButtons = () => this.refreshHighNoon24009Buttons();
        this.applyActinDudeHighlights();
        this.refreshHighNoon24009Buttons();
    }

    clearHighNoon24009() {
        this.clearActinDudeUi();
    }

    /**
     * Multi-select Law Dogs booters until influence exceeds the target.
     *
     * @param {object} args
     */
    showHighNoon24009Boot(args) {
        this.clearActinDudeUi();
        this.clearLawDogsBootUi();
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const ids = Array.isArray(args?.booterIds) ? args.booterIds.map((id) => Number(id)) : [];
        this._lawDogsBooterIds = new Set(ids);
        this._lawDogsBooterInfluence = args?.booterInfluence || {};
        this._lawDogsTargetInfluence = Number(args?.targetInfluence || 0);
        this._lawDogsTargetDudeId = Number(args?.targetDudeId || 0) || null;
        this._lawDogsSelectedBooterIds = new Set();
        this.applyLawDogsBootHighlights();
        this.refreshHighNoon24009BootButtons();
    }

    clearHighNoon24009Boot() {
        this.clearLawDogsBootUi();
    }

    clearLawDogsBootUi() {
        document.querySelectorAll('.dt-actin-selectable, .dt-actin-selected').forEach((el) => {
            el.classList.remove('dt-actin-selectable', 'dt-actin-selected');
            if (el._dtLawDogsBootClick) {
                el.removeEventListener('click', el._dtLawDogsBootClick);
                delete el._dtLawDogsBootClick;
            }
        });
        document.querySelectorAll('.dt-lawdogs-target').forEach((el) => {
            el.classList.remove('dt-lawdogs-target');
        });
        this._lawDogsBooterIds = null;
        this._lawDogsBooterInfluence = null;
        this._lawDogsTargetInfluence = null;
        this._lawDogsTargetDudeId = null;
        this._lawDogsSelectedBooterIds = null;
    }

    applyLawDogsBootHighlights() {
        const selectable = this._lawDogsBooterIds || new Set();
        const selected = this._lawDogsSelectedBooterIds || new Set();
        selectable.forEach((id) => {
            const target = this.getDudeHighlightElement(id);
            if (!target) {
                return;
            }
            target.classList.add('dt-actin-selectable');
            if (selected.has(id)) {
                target.classList.add('dt-actin-selected');
            }
            const handler = (event) => {
                event.preventDefault();
                event.stopPropagation();
                if (selected.has(id)) {
                    selected.delete(id);
                    target.classList.remove('dt-actin-selected');
                } else {
                    selected.add(id);
                    target.classList.add('dt-actin-selected');
                }
                this.refreshHighNoon24009BootButtons();
            };
            target._dtLawDogsBootClick = handler;
            target.addEventListener('click', handler);
        });

        // WHY: Crimson reminder on the step-1 mark so it stays visible next to gold booters.
        if (this._lawDogsTargetDudeId) {
            const mark = this.getDudeHighlightElement(this._lawDogsTargetDudeId);
            mark?.classList.add('dt-lawdogs-target');
        }
    }

    lawDogsSelectedInfluence() {
        const selected = this._lawDogsSelectedBooterIds || new Set();
        const influenceMap = this._lawDogsBooterInfluence || {};
        let total = 0;
        selected.forEach((id) => {
            total += Number(influenceMap[String(id)] ?? influenceMap[id] ?? 0);
        });
        return total;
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
        this._actinDudeRefreshButtons = () => this.refreshHighNoon24012Buttons();
        this.applyActinDudeHighlights();
        this.refreshHighNoon24012Buttons();
    }

    clearHighNoon24012() {
        this.clearActinDudeUi();
    }

    /**
     * Highlight Allie Hensman (self-target Noon Boot) — no pick required.
     *
     * @param {object} args
     */
    showHighNoon24078(args) {
        this.clearActinDudeUi();
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const dudeId = Number(args?.dudeId || 0);
        // WHY: Confirm-only — pre-select Allie so the status bar can show Confirm immediately.
        this._actinDudeSelectableIds = dudeId > 0 ? new Set([dudeId]) : new Set();
        this._actinDudeSelectedId = dudeId > 0 ? dudeId : null;
        this._actinDudeRefreshButtons = () => this.refreshHighNoon24078Buttons();
        this.applyActinDudeHighlights();
        this.refreshHighNoon24078Buttons();
    }

    clearHighNoon24078() {
        this.clearActinDudeUi();
    }

    /**
     * Baker Andrews Resolution confirm (self-target).
     *
     * @param {object} args
     */
    showShootoutResolution24085(args) {
        this.clearActinDudeUi();
        if (args?.shootout && typeof this.showShootoutPanel === 'function') {
            this.showShootoutPanel(args.shootout);
        }
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const dudeId = Number(args?.dudeId || 0);
        // WHY: Confirm-only — pre-select Baker so Confirm is available immediately.
        this._actinDudeSelectableIds = dudeId > 0 ? new Set([dudeId]) : new Set();
        this._actinDudeSelectedId = dudeId > 0 ? dudeId : null;
        this._actinDudeRefreshButtons = () => this.refreshShootoutResolution24085Buttons();
        this.applyActinDudeHighlights();
        this.refreshShootoutResolution24085Buttons();
    }

    clearShootoutResolution24085() {
        this.clearActinDudeUi();
        ['actConfirmBakerAndrews-btn', 'actBack-resolution-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
    }

    /**
     * Soul Blast — pick opposing Dude (grit = Hex difficulty).
     *
     * @param {object} args
     */
    showShootout24181(args) {
        this.clearActinDudeUi();
        if (args?.shootout && typeof this.showShootoutPanel === 'function') {
            this.showShootoutPanel(args.shootout);
        }
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const ids = Array.isArray(args?.opposingDudeIds)
            ? args.opposingDudeIds.map((id) => Number(id))
            : [];
        this._actinDudeSelectableIds = new Set(ids);
        this._actinDudeSelectedId = null;
        this._actinDudeRefreshButtons = () => this.refreshShootout24181Buttons();
        // WHY: Opposing posse targets live in the overlay — board seats stay inert
        // (same as shooter / casualty / flee picks).
        this.applyShootout24181Highlights();
        this.refreshShootout24181Buttons();
    }

    clearShootout24181() {
        this.clearActinDudeUi();
        ['actConfirmSoulBlast-btn', 'actBack-shootout-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
    }

    /**
     * Highlight opposing posse Dudes inside the shootout panel only.
     */
    applyShootout24181Highlights() {
        const selectable = this._actinDudeSelectableIds || new Set();
        const panel = document.getElementById('dt-shootout-overlay');
        if (!panel) {
            return;
        }
        selectable.forEach((id) => {
            const target = panel.querySelector(`.dt-shootout-dude[data-card-id="${id}"]`);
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
                panel.querySelectorAll('.dt-actin-selected').forEach((node) => {
                    node.classList.remove('dt-actin-selected');
                });
                target.classList.add('dt-actin-selected');
                if (typeof this._actinDudeRefreshButtons === 'function') {
                    this._actinDudeRefreshButtons();
                }
            };
            target._dtActinClick = handler;
            target.addEventListener('click', handler);
        });
    }

    /**
     * Soul Blast — choose Joker pull value 1–13.
     *
     * @param {object} args
     */
    showShootout24181Joker(args) {
        this.clearShootout24181Joker();
        if (args?.shootout && typeof this.showShootoutPanel === 'function') {
            this.showShootoutPanel(args.shootout);
        }
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.refreshShootout24181JokerButtons();
    }

    clearShootout24181Joker() {
        document.querySelectorAll('[id^="actSoulBlastJoker-"]').forEach((el) => el.remove());
    }

    /**
     * Dave Gorman React — discard Hex → all Draw this round (confirm / decline).
     *
     * @param {object} args
     */
    showShootout24086(args) {
        this.clearShootout24086();
        if (args?.shootout && typeof this.showShootoutPanel === 'function') {
            this.showShootoutPanel(args.shootout);
        }
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.refreshShootout24086Buttons();
    }

    clearShootout24086() {
        ['actConfirmDaveGormanReact-btn', 'actDeclineDaveGormanReact-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
    }

    clearActinDudeUi() {
        document.querySelectorAll('.dt-actin-selectable, .dt-actin-selected').forEach((el) => {
            el.classList.remove('dt-actin-selectable', 'dt-actin-selected');
            if (el._dtActinClick) {
                el.removeEventListener('click', el._dtActinClick);
                delete el._dtActinClick;
            }
        });
        document.querySelectorAll('.dt-lawdogs-target').forEach((el) => {
            el.classList.remove('dt-lawdogs-target');
        });
        this._actinDudeSelectableIds = null;
        this._actinDudeSelectedId = null;
        this._actinDudeRefreshButtons = null;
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
                if (typeof this._actinDudeRefreshButtons === 'function') {
                    this._actinDudeRefreshButtons();
                }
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
