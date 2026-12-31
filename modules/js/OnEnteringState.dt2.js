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
            case 'highNoon24079':
                this.showHighNoon24079(stateArgs);
                break;
            case 'highNoon24081':
                this.showHighNoon24081(stateArgs);
                break;
            case 'highNoon24112':
                this.showHighNoon24112(stateArgs);
                break;
            case 'highNoon24223_1':
            case 'highNoon24223_2':
            case 'highNoon24226':
            case 'highNoon24238':
                this.showHighNoon24223(stateArgs);
                break;
            case 'highNoon24113':
                this.showHighNoon24113(stateArgs);
                break;
            case 'highNoon24113Mode':
                this.showHighNoon24113Mode(stateArgs);
                break;
            case 'highNoon24111':
                this.showHighNoon24111(stateArgs);
                break;
            case 'highNoon24114':
                this.showHighNoon24114(stateArgs);
                break;
            case 'highNoon24125':
                this.showHighNoon24125(stateArgs);
                break;
            case 'highNoon24123':
                this.showHighNoon24123(stateArgs);
                break;
            case 'highNoon24121':
                this.showHighNoon24121(stateArgs);
                break;
            case 'highNoon24141':
                this.showHighNoon24141(stateArgs);
                break;
            case 'highNoon24117':
                void this.showHighNoon24117(stateArgs);
                break;
            case 'highNoon24117Dude':
                this.showHighNoon24117Dude(stateArgs);
                break;
            case 'highNoon24117Inventor':
                this.showHighNoon24117Inventor(stateArgs);
                break;
            case 'highNoon24117Joker':
                this.showHighNoon24117Joker(stateArgs);
                break;
            case 'highNoon24105':
                this.showHighNoon24105(stateArgs);
                break;
            case 'highNoon24105Mode':
                this.showHighNoon24105Mode(stateArgs);
                break;
            case 'highNoon24116':
                this.showHighNoon24116(stateArgs);
                break;
            case 'highNoon24116Mode':
                this.showHighNoon24116Mode(stateArgs);
                break;
            case 'highNoon24090':
                this.showHighNoon24090(stateArgs);
                break;
            case 'highNoon24073':
                this.showHighNoon24073(stateArgs);
                break;
            case 'highNoon24216':
                this.showHighNoon24216(stateArgs);
                break;
            case 'highNoon24216Boot':
                this.showHighNoon24216Boot(stateArgs);
                break;
            case 'highNoon24216Ace':
                this.showHighNoon24216Ace(stateArgs);
                break;
            case 'highNoon24235':
                this.showHighNoon24235(stateArgs);
                break;
            case 'shootoutResolution24085':
                this.showShootoutResolution24085(stateArgs);
                break;
            case 'shootoutResolution24162Cheatin':
                this.showShootoutResolution24162Cheatin(stateArgs);
                break;
            case 'shootoutResolution24162':
                this.showShootoutResolution24162(stateArgs);
                break;
            case 'cheatinResolution24165':
                this.showCheatinResolution24165(stateArgs);
                break;
            case 'cheatinResolution24224':
                this.showCheatinResolution24224(stateArgs);
                break;
            case 'cheatinResolution24240':
                this.showCheatinResolution24240(stateArgs);
                break;
            case 'cheatinResolution24240Pay':
                this.showCheatinResolution24240Pay(stateArgs);
                break;
            case 'shootoutResolution24257':
                this.showShootoutResolution24257(stateArgs);
                break;
            case 'shootoutResolution24257Ace':
                this.showShootoutResolution24257Ace(stateArgs);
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
            case 'shootout24094':
                this.showShootout24094(stateArgs);
                break;
            case 'shootout24071':
                this.showShootout24071(stateArgs);
                break;
            case 'shootout24076':
                this.showShootout24076(stateArgs);
                break;
            case 'shootout24118':
                this.showShootout24118(stateArgs);
                break;
            case 'shootout24145':
                this.showShootout24145(stateArgs);
                break;
            case 'shootout24163':
                this.showShootout24163(stateArgs);
                break;
            case 'shootout24149':
                this.showShootout24149(stateArgs);
                break;
            case 'shootout24151':
                this.showShootout24151(stateArgs);
                break;
            case 'shootout24160':
                this.showShootout24160(stateArgs);
                break;
            case 'shootout24236':
                this.showShootout24236(stateArgs);
                break;
            case 'shootout24228':
                this.showShootout24228(stateArgs);
                break;
            case 'shootout24231':
                this.showShootout24231(stateArgs);
                break;
            case 'shootout24221':
                this.showShootout24221(stateArgs);
                break;
            case 'shootout24220':
                this.showShootout24220(stateArgs);
                break;
            case 'shootout24153':
                this.showShootout24153(stateArgs);
                break;
            case 'shootout24153Joker':
                this.showShootout24153Joker(stateArgs);
                break;
            case 'shootout24153Choice':
                this.showShootout24153Choice(stateArgs);
                break;
            case 'highNoon24015':
                this.showHighNoon24015(stateArgs);
                break;
            case 'cheatinReveal24066':
                void this.showCheatinReveal24066(stateArgs);
                break;
            case 'highNoon24077':
                this.showHighNoon24077(stateArgs);
                break;
            case 'highNoon24155':
                this.showHighNoon24155(stateArgs);
                break;
            case 'nightfallBegin24012':
                this.showNightfallBegin24012(stateArgs);
                break;
            case 'joinPosse24093':
                this.showJoinPosse24093(stateArgs);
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
        this.clear24009BootUi();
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
        this.clear24009BootUi();
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const ids = Array.isArray(args?.booterIds) ? args.booterIds.map((id) => Number(id)) : [];
        this._24009BooterIds = new Set(ids);
        this._24009BooterInfluence = args?.booterInfluence || {};
        this._24009TargetInfluence = Number(args?.targetInfluence || 0);
        this._24009TargetDudeId = Number(args?.targetDudeId || 0) || null;
        this._24009SelectedBooterIds = new Set();
        this.apply24009BootHighlights();
        this.refreshHighNoon24009BootButtons();
    }

    clearHighNoon24009Boot() {
        this.clear24009BootUi();
    }

    clear24009BootUi() {
        document.querySelectorAll('.dt-actin-selectable, .dt-actin-selected').forEach((el) => {
            el.classList.remove('dt-actin-selectable', 'dt-actin-selected');
            if (el._dt24009BootClick) {
                el.removeEventListener('click', el._dt24009BootClick);
                delete el._dt24009BootClick;
            }
        });
        document.querySelectorAll('.dt-24009-target').forEach((el) => {
            el.classList.remove('dt-24009-target');
        });
        this._24009BooterIds = null;
        this._24009BooterInfluence = null;
        this._24009TargetInfluence = null;
        this._24009TargetDudeId = null;
        this._24009SelectedBooterIds = null;
    }

    apply24009BootHighlights() {
        const selectable = this._24009BooterIds || new Set();
        const selected = this._24009SelectedBooterIds || new Set();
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
            target._dt24009BootClick = handler;
            target.addEventListener('click', handler);
        });

        // WHY: Crimson reminder on the step-1 mark so it stays visible next to gold booters.
        if (this._24009TargetDudeId) {
            const mark = this.getDudeHighlightElement(this._24009TargetDudeId);
            mark?.classList.add('dt-24009-target');
        }
    }

    selected24009BootInfluence() {
        const selected = this._24009SelectedBooterIds || new Set();
        const influenceMap = this._24009BooterInfluence || {};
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
     * Highlight Lawrence Blackwood (self-target Noon Boot) — no pick required.
     *
     * @param {object} args
     */
    showHighNoon24081(args) {
        this.clearActinDudeUi();
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const dudeId = Number(args?.dudeId || 0);
        // WHY: Confirm-only — pre-select Lawrence so the status bar can show Confirm immediately.
        this._actinDudeSelectableIds = dudeId > 0 ? new Set([dudeId]) : new Set();
        this._actinDudeSelectedId = dudeId > 0 ? dudeId : null;
        this._actinDudeRefreshButtons = () => this.refreshHighNoon24081Buttons();
        this.applyActinDudeHighlights();
        this.refreshHighNoon24081Buttons();
    }

    clearHighNoon24081() {
        this.clearActinDudeUi();
    }

    /**
     * Confirm booting The Orphanage (_24111) to shift control and production.
     *
     * @param {object} _args
     */
    showHighNoon24111(_args) {
        this.clearActinDudeUi();
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.refreshHighNoon24111Buttons();
    }

    clearHighNoon24111() {
        this.clearActinDudeUi();
    }

    /**
     * Confirm booting Clanton Ranch (_24114) to gain 1 Ghost Rock.
     *
     * @param {object} _args
     */
    showHighNoon24114(_args) {
        this.clearActinDudeUi();
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.refreshHighNoon24114Buttons();
    }

    clearHighNoon24114() {
        this.clearActinDudeUi();
    }

    /**
     * Confirm booting Circle M Ranch (_24125) to draw a card.
     *
     * @param {object} _args
     */
    showHighNoon24125(_args) {
        this.clearActinDudeUi();
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.refreshHighNoon24125Buttons();
    }

    clearHighNoon24125() {
        this.clearActinDudeUi();
    }

    /**
     * Highlight in-play Dudes for Yan Li's Tailoring +1 influence (single-select).
     *
     * @param {object} args
     */
    showHighNoon24112(args) {
        this.clearActinDudeUi();
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const ids = Array.isArray(args?.actinDudeIds)
            ? args.actinDudeIds.map((id) => Number(id))
            : [];
        this._actinDudeSelectableIds = new Set(ids);
        this._actinDudeSelectedId = null;
        this._actinDudeRefreshButtons = () => this.refreshHighNoon24112Buttons();
        this.applyActinDudeHighlights();
        this.refreshHighNoon24112Buttons();
    }

    clearHighNoon24112() {
        this.clearActinDudeUi();
    }

    /**
     * Belligerence (_24223): highlight eligible Dudes for Ability 1 (wanted) or Ability 2 (booted).
     *
     * @param {object} args
     */
    showHighNoon24223(args) {
        this.clearActinDudeUi();
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const ids = Array.isArray(args?.actinDudeIds)
            ? args.actinDudeIds.map((id) => Number(id))
            : [];
        this._actinDudeSelectableIds = new Set(ids);
        this._actinDudeSelectedId = null;
        this._actinDudeRefreshButtons = () => this.refreshHighNoon24223Buttons();
        this.applyActinDudeHighlights();
        this.refreshHighNoon24223Buttons();
    }

    clearHighNoon24223() {
        this.clearActinDudeUi();
    }

    /**
     * Highlight your unbooted Dudes without a control point at this deed (single-select).
     *
     * @param {object} args
     */
    showHighNoon24123(args) {
        this.clearActinDudeUi();
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const ids = Array.isArray(args?.actinDudeIds)
            ? args.actinDudeIds.map((id) => Number(id))
            : [];
        this._actinDudeSelectableIds = new Set(ids);
        this._actinDudeSelectedId = null;
        this._actinDudeRefreshButtons = () => this.refreshHighNoon24123Buttons();
        this.applyActinDudeHighlights();
        this.refreshHighNoon24123Buttons();
    }

    clearHighNoon24123() {
        this.clearActinDudeUi();
    }

    /**
     * Highlight nearby unbooted Dudes of value 3 or less for Nickel Night Inn (_24121).
     *
     * @param {object} args
     */
    showHighNoon24121(args) {
        this.clearActinDudeUi();
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const ids = Array.isArray(args?.actinDudeIds)
            ? args.actinDudeIds.map((id) => Number(id))
            : [];
        this._actinDudeSelectableIds = new Set(ids);
        this._actinDudeSelectedId = null;
        this._actinDudeRefreshButtons = () => this.refreshHighNoon24121Buttons();
        this.applyActinDudeHighlights();
        this.refreshHighNoon24121Buttons();
    }

    clearHighNoon24121() {
        this.clearActinDudeUi();
    }

    /**
     * Railroad Station (_24141) Noon, Boot: pick your dude here, then a destination.
     *
     * @param {object} args
     */
    showHighNoon24141(args) {
        this.clearHighNoon24141();
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const ids = Array.isArray(args?.actinDudeIds)
            ? args.actinDudeIds.map((id) => Number(id))
            : [];
        this._actinDudeSelectableIds = new Set(ids);
        this._actinDudeSelectedId = ids.length === 1 ? ids[0] : null;
        this._actinDudeRefreshButtons = () => this.refreshHighNoon24141Buttons();
        this.applyActinDudeHighlights();

        const destinations = Array.isArray(args?.destinations) ? args.destinations : [];
        this._moveDudeDestinations = destinations;
        this._moveDudeSelectedDestination = null;
        this.applyHighNoon24141DestinationHighlights();
        this.refreshHighNoon24141Buttons();
    }

    applyHighNoon24141DestinationHighlights() {
        const destinations = this._moveDudeDestinations || [];
        destinations.forEach((dest) => {
            const seat = this.getPlayLocationElement(dest.location);
            const paint = this.getPlayLocationHighlightElement(dest.location) || seat;
            if (!seat || !paint) {
                return;
            }
            paint.classList.add('dt-move-selectable');
            seat.dataset.moveLocation = dest.location;
            paint.dataset.moveLocation = dest.location;
            const handler = (event) => {
                event.preventDefault();
                event.stopPropagation();
                this._moveDudeSelectedDestination = dest;
                document.querySelectorAll('[data-move-location].dt-move-selected').forEach((node) => {
                    node.classList.remove('dt-move-selected');
                });
                paint.classList.add('dt-move-selected');
                this.refreshHighNoon24141Buttons();
            };
            if (seat._dtMoveClick) {
                seat.removeEventListener('click', seat._dtMoveClick);
            }
            seat._dtMoveClick = handler;
            seat.addEventListener('click', handler);
        });
    }

    clearHighNoon24141() {
        this.clearActinDudeUi();
        this.clearMoveDudeUi();
        ['actBack24141-btn', 'actConfirm24141-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
    }

    /**
     * Highlight eligible Horses in hand for Long Strides Ranch (_24117) step 1.
     *
     * @param {object} args
     */
    async showHighNoon24117(args) {
        const resolved = this.resolveHighNoonArgs(args || {});
        await this.showPlayHand(resolved.hand);
        if (!this.startingHand) {
            return;
        }
        if (!this.bga.players.isCurrentPlayerActive()) {
            this.clearHighNoonBuyGoodsHand();
            return;
        }
        const playerId = this.bga.players.getCurrentPlayerId();
        const privateBucket =
            args?._private?.[playerId] ||
            args?._private?.[String(playerId)] ||
            args?._private ||
            {};
        const rawIds = Array.isArray(privateBucket?.horseIds)
            ? privateBucket.horseIds
            : Array.isArray(args?.horseIds)
              ? args.horseIds
              : [];
        const ids = rawIds.map((id) => Number(id));
        this._highNoonBuyableGoodsIds = new Set(ids);
        this.startingHand.setSelectionMode('single');
        this.applyHandBuyGoodsHighlights();
        this.startingHand.onSelectionChange = () => {
            const selected = this.startingHand.getSelection?.() || [];
            if (
                selected.length === 1 &&
                this._highNoonBuyableGoodsIds &&
                !this._highNoonBuyableGoodsIds.has(Number(selected[0].id))
            ) {
                if (typeof this.startingHand.unselectCard === 'function') {
                    this.startingHand.unselectCard(selected[0]);
                } else if (typeof this.startingHand.unselectAll === 'function') {
                    this.startingHand.unselectAll();
                }
                return;
            }
            this.refreshHighNoon24117Buttons();
        };
        this.refreshHighNoon24117Buttons();
    }

    clearHighNoon24117() {
        this.clearHighNoonBuyGoodsHand();
    }

    /**
     * Highlight your in-play Dudes for Long Strides Ranch (_24117) step 2.
     *
     * @param {object} args
     */
    showHighNoon24117Dude(args) {
        this.clearActinDudeUi();
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const ids = Array.isArray(args?.actinDudeIds)
            ? args.actinDudeIds.map((id) => Number(id))
            : [];
        this._actinDudeSelectableIds = new Set(ids);
        this._actinDudeSelectedId = null;
        this._actinDudeRefreshButtons = () => this.refreshHighNoon24117DudeButtons();
        this.applyActinDudeHighlights();
        this.refreshHighNoon24117DudeButtons();
    }

    clearHighNoon24117Dude() {
        this.clearActinDudeUi();
    }

    /**
     * Highlight unbooted Mad Scientists for Long Strides Ranch (_24117) Gadget invention.
     *
     * @param {object} args
     */
    showHighNoon24117Inventor(args) {
        this.clearActinDudeUi();
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const ids = Array.isArray(args?.actinDudeIds)
            ? args.actinDudeIds.map((id) => Number(id))
            : [];
        this._actinDudeSelectableIds = new Set(ids);
        this._actinDudeSelectedId = null;
        this._actinDudeRefreshButtons = () => this.refreshHighNoon24117InventorButtons();
        this.applyActinDudeHighlights();
        this.refreshHighNoon24117InventorButtons();
    }

    clearHighNoon24117Inventor() {
        this.clearActinDudeUi();
    }

    showHighNoon24117Joker() {
        this.clearHighNoon24117Joker();
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.refreshHighNoon24117JokerButtons();
    }

    clearHighNoon24117Joker() {
        this.clearJokerPullValueButtons('act24117Joker-');
    }

    /**
     * Highlight Wanted Dudes for B & B Attorneys bounty adjust (single-select).
     *
     * @param {object} args
     */
    showHighNoon24113(args) {
        this.clearActinDudeUi();
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const ids = Array.isArray(args?.actinDudeIds)
            ? args.actinDudeIds.map((id) => Number(id))
            : [];
        this._actinDudeSelectableIds = new Set(ids);
        this._actinDudeSelectedId = null;
        this._actinDudeRefreshButtons = () => this.refreshHighNoon24113Buttons();
        this.applyActinDudeHighlights();
        this.refreshHighNoon24113Buttons();
    }

    clearHighNoon24113() {
        this.clearActinDudeUi();
    }

    /**
     * Remind which Wanted Dude was chosen; Add / Remove bounty buttons.
     *
     * @param {object} args
     */
    showHighNoon24113Mode(args) {
        this.clearActinDudeUi();
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const targetId = Number(args?.targetDudeId || 0);
        // WHY: Pre-select the stashed target as a board reminder (no second pick).
        this._actinDudeSelectableIds = targetId > 0 ? new Set([targetId]) : new Set();
        this._actinDudeSelectedId = targetId > 0 ? targetId : null;
        this._actinDudeRefreshButtons = () => this.refreshHighNoon24113ModeButtons();
        this.applyActinDudeHighlights();
        this.refreshHighNoon24113ModeButtons();
    }

    clearHighNoon24113Mode() {
        this.clearActinDudeUi();
    }

    /**
     * Highlight nearby Dudes for The Mayor's Office (_24105) +1 or -1 influence.
     *
     * @param {object} args
     */
    showHighNoon24105(args) {
        this.clearActinDudeUi();
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const ids = Array.isArray(args?.actinDudeIds)
            ? args.actinDudeIds.map((id) => Number(id))
            : [];
        this._actinDudeSelectableIds = new Set(ids);
        this._actinDudeSelectedId = null;
        this._actinDudeRefreshButtons = () => this.refreshHighNoon24105Buttons();
        this.applyActinDudeHighlights();
        this.refreshHighNoon24105Buttons();
    }

    clearHighNoon24105() {
        this.clearActinDudeUi();
    }

    /**
     * Remind which Dude was chosen for The Mayor's Office; +1 / -1 influence buttons.
     *
     * @param {object} args
     */
    showHighNoon24105Mode(args) {
        this.clearActinDudeUi();
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const targetId = Number(args?.targetDudeId || 0);
        // WHY: Pre-select the stashed target as a board reminder (no second pick).
        this._actinDudeSelectableIds = targetId > 0 ? new Set([targetId]) : new Set();
        this._actinDudeSelectedId = targetId > 0 ? targetId : null;
        this._actinDudeRefreshButtons = () => this.refreshHighNoon24105ModeButtons();
        this.applyActinDudeHighlights();
        this.refreshHighNoon24105ModeButtons();
    }

    clearHighNoon24105Mode() {
        this.clearActinDudeUi();
    }

    /**
     * Highlight Dudes at Charlie's Place (_24116) for +2 or -2 bullets.
     *
     * @param {object} args
     */
    showHighNoon24116(args) {
        this.clearActinDudeUi();
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const ids = Array.isArray(args?.actinDudeIds)
            ? args.actinDudeIds.map((id) => Number(id))
            : [];
        this._actinDudeSelectableIds = new Set(ids);
        this._actinDudeSelectedId = null;
        this._actinDudeRefreshButtons = () => this.refreshHighNoon24116Buttons();
        this.applyActinDudeHighlights();
        this.refreshHighNoon24116Buttons();
    }

    clearHighNoon24116() {
        this.clearActinDudeUi();
    }

    /**
     * Remind which Dude was chosen at Charlie's Place; +2 / -2 bullets buttons.
     *
     * @param {object} args
     */
    showHighNoon24116Mode(args) {
        this.clearActinDudeUi();
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const targetId = Number(args?.targetDudeId || 0);
        // WHY: Pre-select the stashed target as a board reminder (no second pick).
        this._actinDudeSelectableIds = targetId > 0 ? new Set([targetId]) : new Set();
        this._actinDudeSelectedId = targetId > 0 ? targetId : null;
        this._actinDudeRefreshButtons = () => this.refreshHighNoon24116ModeButtons();
        this.applyActinDudeHighlights();
        this.refreshHighNoon24116ModeButtons();
    }

    clearHighNoon24116Mode() {
        this.clearActinDudeUi();
    }

    /**
     * Highlight deeds Ike can make Rowdy (single-select).
     *
     * @param {object} args
     */
    showHighNoon24079(args) {
        this.clearActinDeedUi();
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const ids = Array.isArray(args?.actinDeedIds)
            ? args.actinDeedIds.map((id) => Number(id))
            : [];
        this._actinDeedSelectableIds = new Set(ids);
        this._actinDeedSelectedId = null;
        this._actinDeedRefreshButtons = () => this.refreshHighNoon24079Buttons();
        this.applyActinDeedHighlights();
        this.refreshHighNoon24079Buttons();
    }

    clearHighNoon24079() {
        this.clearActinDeedUi();
    }

    clearActinDeedUi() {
        document.querySelectorAll('.dt-actin-deed-selectable, .dt-actin-deed-selected').forEach((el) => {
            el.classList.remove('dt-actin-deed-selectable', 'dt-actin-deed-selected');
            if (el._dtActinDeedClick) {
                el.removeEventListener('click', el._dtActinDeedClick);
                delete el._dtActinDeedClick;
            }
        });
        this._actinDeedSelectableIds = null;
        this._actinDeedSelectedId = null;
        this._actinDeedRefreshButtons = null;
    }

    applyActinDeedHighlights() {
        const selectable = this._actinDeedSelectableIds || new Set();
        selectable.forEach((id) => {
            const target = document.getElementById('card-' + id);
            if (!target) {
                return;
            }
            target.classList.add('dt-actin-deed-selectable');
            if (this._actinDeedSelectedId === id) {
                target.classList.add('dt-actin-deed-selected');
            }
            const handler = (event) => {
                event.preventDefault();
                event.stopPropagation();
                this._actinDeedSelectedId = id;
                document.querySelectorAll('.dt-actin-deed-selected').forEach((node) => {
                    node.classList.remove('dt-actin-deed-selected');
                });
                target.classList.add('dt-actin-deed-selected');
                if (typeof this._actinDeedRefreshButtons === 'function') {
                    this._actinDeedRefreshButtons();
                }
            };
            target._dtActinDeedClick = handler;
            target.addEventListener('click', handler);
        });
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
        ['actConfirm24085-btn', 'actBack-resolution-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
    }

    showShootoutResolution24162Cheatin(args) {
        this.clearActinDudeUi();
        if (args?.shootout && typeof this.showShootoutPanel === 'function') {
            this.showShootoutPanel(args.shootout);
        }
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.refreshShootoutResolution24162CheatinButtons();
    }

    showShootoutResolution24162(args) {
        this.clearActinDudeUi();
        if (args?.shootout && typeof this.showShootoutPanel === 'function') {
            this.showShootoutPanel(args.shootout);
        }
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.refreshShootoutResolution24162Buttons();
    }

    clearShootoutResolution24162() {
        this.clearActinDudeUi();
        ['actConfirm24162Cheatin-btn', 'actConfirm24162-btn', 'actBack-resolution-btn'].forEach((id) => {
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
        ['actConfirm24181-btn', 'actBack-shootout-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
    }

    showShootout24236(args) {
        this.clearActinDudeUi();
        if (args?.shootout && typeof this.showShootoutPanel === 'function') {
            this.showShootoutPanel(args.shootout);
        }
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        if (typeof this.applyHandActionContextHighlight === 'function') {
            this.applyHandActionContextHighlight(args?.cardId);
        }
        const ids = Array.isArray(args?.targetDudeIds)
            ? args.targetDudeIds.map((id) => Number(id))
            : [];
        this._actinDudeSelectableIds = new Set(ids);
        this._actinDudeSelectedId = null;
        this._actinDudeRefreshButtons = () => this.refreshShootout24236Buttons();
        this.applyShootout24181Highlights();
        this.refreshShootout24236Buttons();
    }

    clearShootout24236() {
        this.clearActinDudeUi();
        if (typeof this.clearHandActionContextHighlight === 'function') {
            this.clearHandActionContextHighlight();
        }
        ['actConfirm24236-btn', 'actBack-shootout-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
    }

    showShootout24228(args) {
        this.clearActinDudeUi();
        if (args?.shootout && typeof this.showShootoutPanel === 'function') {
            this.showShootoutPanel(args.shootout);
        }
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        if (typeof this.applyHandActionContextHighlight === 'function') {
            this.applyHandActionContextHighlight(args?.cardId);
        }
        const ownIds = Array.isArray(args?.ownDudeIds)
            ? args.ownDudeIds.map((id) => Number(id))
            : [];
        const opposingIds = Array.isArray(args?.opposingDudeIds)
            ? args.opposingDudeIds.map((id) => Number(id))
            : [];
        const ownSet = new Set(ownIds);
        const opposingSet = new Set(opposingIds);
        this._shootout24228OwnDudeId = null;
        this._shootout24228TargetDudeId = null;
        this._actinDudeSelectableIds = new Set([...ownIds, ...opposingIds]);

        const panel = document.getElementById('dt-shootout-overlay');
        if (panel) {
            const bindGroup = (idSet, isOwn) => {
                idSet.forEach((id) => {
                    const target = panel.querySelector(`.dt-shootout-dude[data-card-id="${id}"]`);
                    if (!target) {
                        return;
                    }
                    target.classList.add('dt-actin-selectable');
                    const handler = (event) => {
                        event.preventDefault();
                        event.stopPropagation();
                        if (isOwn) {
                            this._shootout24228OwnDudeId = id;
                        } else {
                            this._shootout24228TargetDudeId = id;
                        }
                        idSet.forEach((otherId) => {
                            const node = panel.querySelector(
                                `.dt-shootout-dude[data-card-id="${otherId}"]`
                            );
                            if (node) {
                                node.classList.toggle('dt-actin-selected', otherId === id);
                            }
                        });
                        this.refreshShootout24228Buttons();
                    };
                    target._dtActinClick = handler;
                    target.addEventListener('click', handler);
                });
            };
            bindGroup(ownSet, true);
            bindGroup(opposingSet, false);
        }

        this.refreshShootout24228Buttons();
    }

    clearShootout24228() {
        this._shootout24228OwnDudeId = null;
        this._shootout24228TargetDudeId = null;
        this.clearActinDudeUi();
        if (typeof this.clearHandActionContextHighlight === 'function') {
            this.clearHandActionContextHighlight();
        }
        ['actConfirm24228-btn', 'actBack-shootout-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
    }

    showShootout24231(args) {
        this.clearActinDudeUi();
        if (args?.shootout && typeof this.showShootoutPanel === 'function') {
            this.showShootoutPanel(args.shootout);
        }
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        if (typeof this.applyHandActionContextHighlight === 'function') {
            this.applyHandActionContextHighlight(args?.cardId);
        }
        const ownIds = Array.isArray(args?.ownDudeIds)
            ? args.ownDudeIds.map((id) => Number(id))
            : [];
        const opposingIds = Array.isArray(args?.opposingDudeIds)
            ? args.opposingDudeIds.map((id) => Number(id))
            : [];
        const ownSet = new Set(ownIds);
        const opposingSet = new Set(opposingIds);
        this._shootout24231OwnDudeId = null;
        this._shootout24231TargetDudeId = null;
        this._actinDudeSelectableIds = new Set([...ownIds, ...opposingIds]);

        const panel = document.getElementById('dt-shootout-overlay');
        if (panel) {
            const bindGroup = (idSet, isOwn) => {
                idSet.forEach((id) => {
                    const target = panel.querySelector(`.dt-shootout-dude[data-card-id="${id}"]`);
                    if (!target) {
                        return;
                    }
                    target.classList.add('dt-actin-selectable');
                    const handler = (event) => {
                        event.preventDefault();
                        event.stopPropagation();
                        if (isOwn) {
                            this._shootout24231OwnDudeId = id;
                        } else {
                            this._shootout24231TargetDudeId = id;
                        }
                        idSet.forEach((otherId) => {
                            const node = panel.querySelector(
                                `.dt-shootout-dude[data-card-id="${otherId}"]`
                            );
                            if (node) {
                                node.classList.toggle('dt-actin-selected', otherId === id);
                            }
                        });
                        this.refreshShootout24231Buttons();
                    };
                    target._dtActinClick = handler;
                    target.addEventListener('click', handler);
                });
            };
            bindGroup(ownSet, true);
            bindGroup(opposingSet, false);
        }

        this.refreshShootout24231Buttons();
    }

    clearShootout24231() {
        this._shootout24231OwnDudeId = null;
        this._shootout24231TargetDudeId = null;
        this.clearActinDudeUi();
        if (typeof this.clearHandActionContextHighlight === 'function') {
            this.clearHandActionContextHighlight();
        }
        ['actConfirm24231-btn', 'actBack-shootout-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
    }

    showShootout24221(args) {
        this.clearActinDudeUi();
        if (args?.shootout && typeof this.showShootoutPanel === 'function') {
            this.showShootoutPanel(args.shootout);
        }
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        if (typeof this.applyHandActionContextHighlight === 'function') {
            this.applyHandActionContextHighlight(args?.cardId);
        }
        const ids = Array.isArray(args?.targetDudeIds)
            ? args.targetDudeIds.map((id) => Number(id))
            : [];
        this._actinDudeSelectableIds = new Set(ids);
        this._actinDudeSelectedId = null;
        this._shootout24221ModesByDudeId = args?.modesByDudeId || {};
        this._actinDudeRefreshButtons = () => this.refreshShootout24221Buttons();
        this.applyShootout24181Highlights();
        this.refreshShootout24221Buttons();
    }

    clearShootout24221() {
        this._shootout24221ModesByDudeId = {};
        this.clearActinDudeUi();
        if (typeof this.clearHandActionContextHighlight === 'function') {
            this.clearHandActionContextHighlight();
        }
        [
            'act24221Bullets-btn',
            'act24221Draw-btn',
            'act24221Both-btn',
            'actBack-shootout-btn',
        ].forEach((id) => {
            document.getElementById(id)?.remove();
        });
    }

    showShootout24220(args) {
        this.clearActinDudeUi();
        if (args?.shootout && typeof this.showShootoutPanel === 'function') {
            this.showShootoutPanel(args.shootout);
        }
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        if (typeof this.applyHandActionContextHighlight === 'function') {
            this.applyHandActionContextHighlight(args?.cardId);
        }
        const ids = Array.isArray(args?.targetDudeIds)
            ? args.targetDudeIds.map((id) => Number(id))
            : [];
        this._actinDudeSelectableIds = new Set(ids);
        this._actinDudeSelectedId = null;
        this._actinDudeRefreshButtons = () => this.refreshShootout24220Buttons();
        // WHY board seats: the chosen dude is not yet a panel posse member.
        this.applyActinDudeHighlights();
        this.refreshShootout24220Buttons();
    }

    clearShootout24220() {
        this.clearActinDudeUi();
        if (typeof this.clearHandActionContextHighlight === 'function') {
            this.clearHandActionContextHighlight();
        }
        ['actConfirm24220-btn', 'actBack-shootout-btn'].forEach((id) => {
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
        document.querySelectorAll('[id^="act24181Joker-"]').forEach((el) => el.remove());
    }

    /**
     * La Quema (_24145) — join posse & optionally pick an opposing posse dude to boot
     * inside the shootout panel.
     *
     * @param {object} args
     */
    showShootout24145(args) {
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
        this._shootout24145CanSkipBoot = Boolean(args?.canSkipBoot);
        this._actinDudeSelectableIds = new Set(ids);
        this._actinDudeSelectedId = null;
        this._actinDudeRefreshButtons = () => this.refreshShootout24145Buttons();
        // WHY: Opposing posse dudes live in the overlay — board seats stay inert.
        this.applyShootout24145Highlights();
        this.refreshShootout24145Buttons();
    }

    clearShootout24145() {
        this.clearActinDudeUi();
        this._shootout24145CanSkipBoot = false;
        ['actConfirm24145-btn', 'actSkipBoot24145-btn', 'actBack-shootout-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
    }

    applyShootout24145Highlights() {
        const overlay = document.getElementById('dt-shootout-overlay');
        if (!overlay || !this._actinDudeSelectableIds) {
            return;
        }
        this._actinDudeSelectableIds.forEach((id) => {
            const el = overlay.querySelector(`.dt-shootout-dude[data-card-id="${id}"]`);
            if (!el) {
                return;
            }
            el.classList.add('dt-actin-selectable');
            if (el._dtActinClick) {
                el.removeEventListener('click', el._dtActinClick);
            }
            const handler = (ev) => {
                ev.stopPropagation();
                if (this._actinDudeSelectedId === id) {
                    this._actinDudeSelectedId = null;
                } else {
                    this._actinDudeSelectedId = id;
                }
                overlay.querySelectorAll('.dt-shootout-dude.dt-actin-selected').forEach((node) => {
                    node.classList.remove('dt-actin-selected');
                });
                if (this._actinDudeSelectedId === id) {
                    el.classList.add('dt-actin-selected');
                }
                if (typeof this._actinDudeRefreshButtons === 'function') {
                    this._actinDudeRefreshButtons();
                }
            };
            el._dtActinClick = handler;
            el.addEventListener('click', handler);
        });
    }

    /**
     * Faithful Hound — pick opposing posse goods inside the shootout panel.
     *
     * @param {object} args
     */
    showShootout24153(args) {
        this.clearActinDudeUi();
        if (args?.shootout && typeof this.showShootoutPanel === 'function') {
            this.showShootoutPanel(args.shootout);
        }
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const ids = Array.isArray(args?.opposingGoodsIds)
            ? args.opposingGoodsIds.map((id) => Number(id))
            : [];
        this._actinDudeSelectableIds = new Set(ids);
        this._actinDudeSelectedId = null;
        this._actinDudeRefreshButtons = () => this.refreshShootout24153Buttons();
        // WHY: Opposing posse goods live in the overlay — board seats stay inert
        // (same as shooter / casualty / Soul Blast picks).
        this.applyShootout24153Highlights();
        this.refreshShootout24153Buttons();
    }

    clearShootout24153() {
        this.clearActinDudeUi();
        ['actConfirm24153-btn', 'actBack-shootout-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
    }

    /**
     * Highlight opposing posse Goods inside the shootout panel only, and auto-splay
     * their host stacks so attached goods are immediately visible and clickable.
     */
    applyShootout24153Highlights() {
        const selectable = this._actinDudeSelectableIds || new Set();
        const panel = document.getElementById('dt-shootout-overlay');
        if (!panel) {
            return;
        }
        const stacksToRefresh = new Set();
        selectable.forEach((id) => {
            const target = panel.querySelector(`#dt-shootout-attach-${id}`);
            if (!target) {
                return;
            }
            const stack = target.closest('.dt-goods-stack');
            if (stack) {
                stack.classList.add('dt-goods-stack-splayed');
                stacksToRefresh.add(stack);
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
        if (typeof this.refreshGoodsStackMetrics === 'function') {
            stacksToRefresh.forEach((stack) => this.refreshGoodsStackMetrics(stack));
        }
    }

    /**
     * Faithful Hound — choose Joker pull value 1–13.
     *
     * @param {object} args
     */
    showShootout24153Joker(args) {
        this.clearShootout24153Joker();
        if (args?.shootout && typeof this.showShootoutPanel === 'function') {
            this.showShootoutPanel(args.shootout);
        }
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.refreshShootout24153JokerButtons();
    }

    clearShootout24153Joker() {
        document.querySelectorAll('[id^="act24153Joker-"]').forEach((el) => el.remove());
    }

    /**
     * Faithful Hound — after successful pull, boot opposing goods or discard Faithful Hound to discard it instead.
     *
     * @param {object} args
     */
    showShootout24153Choice(args) {
        this.clearShootout24153Choice();
        if (args?.shootout && typeof this.showShootoutPanel === 'function') {
            this.showShootoutPanel(args.shootout);
        }
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.refreshShootout24153ChoiceButtons();
    }

    clearShootout24153Choice() {
        ['act24153Boot-btn', 'act24153Discard-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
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
        ['actConfirm24086-btn', 'actDecline24086-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
    }

    /**
     * Rattler Young 'Un — confirm-only become a stud (opposing posse size 1).
     *
     * @param {object} args
     */
    showShootout24094(args) {
        this.clearShootout24094();
        if (args?.shootout && typeof this.showShootoutPanel === 'function') {
            this.showShootoutPanel(args.shootout);
        }
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        // WHY: Confirm/Back only — no board actin seats (posse pick rule); self-target.
        this.refreshShootout24094Buttons();
    }

    clearShootout24094() {
        ['actConfirm24094-btn', 'actBack-shootout-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
    }

    /**
     * "Thunder Boy" Nabbe (_24071) — Shootout Repeat, confirm-only (self-target).
     *
     * @param {object} args
     */
    showShootout24071(args) {
        this.clearShootout24071();
        if (args?.shootout && typeof this.showShootoutPanel === 'function') {
            this.showShootoutPanel(args.shootout);
        }
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        // WHY: Confirm/Back only — no board actin seats (posse pick rule); self-target.
        this.refreshShootout24071Buttons();
    }

    clearShootout24071() {
        ['actConfirm24071-btn', 'actBack-shootout-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
    }

    /**
     * Hattie DeLorre (_24076) — pick one opposing wanted Dude in the shootout panel.
     *
     * @param {object} args
     */
    showShootout24076(args) {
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
        this._actinDudeRefreshButtons = () => this.refreshShootout24076Buttons();
        // WHY: Opposing posse targets live in the overlay — board seats stay inert
        // (same as Soul Blast / shooter / casualty picks).
        this.applyShootout24181Highlights();
        this.refreshShootout24076Buttons();
    }

    clearShootout24076() {
        this.clearActinDudeUi();
        ['actConfirm24076-btn', 'actBack-shootout-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
    }

    showShootout24118(args) {
        this.clearShootout24118();
        if (args?.shootout && typeof this.showShootoutPanel === 'function') {
            this.showShootoutPanel(args.shootout);
        }
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.refreshShootout24118Buttons();
    }

    clearShootout24118() {
        ['actConfirm24118-btn', 'actBack-shootout-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
    }

    showShootout24163(args) {
        this.clearShootout24163();
        if (args?.shootout && typeof this.showShootoutPanel === 'function') {
            this.showShootoutPanel(args.shootout);
        }
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.refreshShootout24163Buttons();
    }

    clearShootout24163() {
        ['actConfirm24163-btn', 'actBack-shootout-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
    }

    showShootout24149(args) {
        this.clearShootout24149();
        if (args?.shootout && typeof this.showShootoutPanel === 'function') {
            this.showShootoutPanel(args.shootout);
        }
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        if (typeof this.applyHandActionContextHighlight === 'function') {
            this.applyHandActionContextHighlight(args?.cardId);
        }
        const ids = Array.isArray(args?.dudeIds) ? args.dudeIds.map((id) => Number(id)) : [];
        this._actinDudeSelectableIds = new Set(ids);
        this._actinDudeSelectedId = null;
        this._actinDudeRefreshButtons = () => this.refreshShootout24149Buttons();
        const panel = document.getElementById('dt-shootout-overlay');
        if (panel) {
            ids.forEach((id) => {
                const target = panel.querySelector(`.dt-shootout-dude[data-card-id="${id}"]`);
                if (!target) {
                    return;
                }
                target.classList.add('dt-actin-selectable');
                const handler = (event) => {
                    event.preventDefault();
                    event.stopPropagation();
                    this._actinDudeSelectedId = id;
                    panel.querySelectorAll('.dt-shootout-dude.dt-actin-selected').forEach((node) => {
                        node.classList.remove('dt-actin-selected');
                    });
                    target.classList.add('dt-actin-selected');
                    this.refreshShootout24149Buttons();
                };
                target._dtActinClick = handler;
                target.addEventListener('click', handler);
            });
        }
        this.refreshShootout24149Buttons();
    }

    clearShootout24149() {
        this.clearActinDudeUi();
        if (typeof this.clearHandActionContextHighlight === 'function') {
            this.clearHandActionContextHighlight();
        }
        ['actConfirm24149-btn', 'actBack-shootout-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
    }

    /**
     * Shotgun — pick an opposing posse Dude whose value is lower than the host's bullet rating.
     *
     * @param {object} args
     */
    showShootout24151(args) {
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
        this._actinDudeRefreshButtons = () => this.refreshShootout24151Buttons();
        // WHY: Opposing posse targets live in the overlay — board seats stay inert.
        this.applyShootout24181Highlights();
        this.refreshShootout24151Buttons();
    }

    clearShootout24151() {
        this.clearActinDudeUi();
        ['actConfirm24151-btn', 'actBack-shootout-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
    }

    /**
     * Winchester Model 1873 (_24160) — confirm-only boot host for +1 bullets and Stud.
     *
     * @param {object} args
     */
    showShootout24160(args) {
        this.clearShootout24160();
        if (args?.shootout && typeof this.showShootoutPanel === 'function') {
            this.showShootoutPanel(args.shootout);
        }
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        // WHY: Confirm/Back only — "this dude" is the host already in the panel.
        this.refreshShootout24160Buttons();
    }

    clearShootout24160() {
        ['actConfirm24160-btn', 'actBack-shootout-btn'].forEach((id) => {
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
        document.querySelectorAll('.dt-24009-target').forEach((el) => {
            el.classList.remove('dt-24009-target');
        });
        this._actinDudeSelectableIds = null;
        this._actinDudeSelectedId = null;
        this._actinDudeRefreshButtons = null;
    }

    /**
     * Jessica Patchett — tie-break pick among the highest-bullets opposing Dudes.
     * WHY same actin-dude chrome as Mugging: board seats are the right surface here
     * (no shootout panel exists yet during Job setup).
     *
     * @param {object} args
     */
    showHighNoon24090(args) {
        this.clearActinDudeUi();
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const ids = Array.isArray(args?.markIds) ? args.markIds.map((id) => Number(id)) : [];
        this._actinDudeSelectableIds = new Set(ids);
        this._actinDudeSelectedId = null;
        this._actinDudeRefreshButtons = () => this.refreshHighNoon24090Buttons();
        this.applyActinDudeHighlights();
        this.refreshHighNoon24090Buttons();
    }

    clearHighNoon24090() {
        this.clearActinDudeUi();
    }

    /**
     * Judge Harry Somerset — pick a wanted Dude mark.
     * WHY same actin-dude chrome as Jessica: board seats are the right surface here
     * (no shootout panel exists yet during Job setup).
     *
     * @param {object} args
     */
    showHighNoon24073(args) {
        this.clearActinDudeUi();
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const ids = Array.isArray(args?.markIds) ? args.markIds.map((id) => Number(id)) : [];
        this._actinDudeSelectableIds = new Set(ids);
        this._actinDudeSelectedId = null;
        this._actinDudeRefreshButtons = () => this.refreshHighNoon24073Buttons();
        this.applyActinDudeHighlights();
        this.refreshHighNoon24073Buttons();
    }

    clearHighNoon24073() {
        this.clearActinDudeUi();
    }

    /**
     * Mugging — pick opposing Dude mark.
     *
     * @param {object} args
     */
    showHighNoon24216(args) {
        this.clearActinDudeUi();
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const ids = Array.isArray(args?.markIds) ? args.markIds.map((id) => Number(id)) : [];
        this._actinDudeSelectableIds = new Set(ids);
        this._actinDudeSelectedId = null;
        this._actinDudeRefreshButtons = () => this.refreshHighNoon24216Buttons();
        this.applyActinDudeHighlights();
        this.refreshHighNoon24216Buttons();
    }

    clearHighNoon24216() {
        this.clearActinDudeUi();
    }

    /**
     * Kidnappin' (_24235): choose opposing Dude mark.
     *
     * @param {object} args
     */
    showHighNoon24235(args) {
        this.clearActinDudeUi();
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const ids = Array.isArray(args?.markIds) ? args.markIds.map((id) => Number(id)) : [];
        this._actinDudeSelectableIds = new Set(ids);
        this._actinDudeSelectedId = null;
        this._actinDudeRefreshButtons = () => this.refreshHighNoon24235Buttons();
        this.applyActinDudeHighlights();
        this.refreshHighNoon24235Buttons();
    }

    clearHighNoon24235() {
        this.clearActinDudeUi();
    }

    /**
     * Mugging — multi-select up to 2 attachments to boot.
     *
     * @param {object} args
     */
    showHighNoon24216Boot(args) {
        this.clearMuggingAttachmentUi();
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const ids = Array.isArray(args?.attachmentIds)
            ? args.attachmentIds.map((id) => Number(id))
            : [];
        this._muggingAttachmentIds = new Set(ids);
        this._muggingSelectedAttachmentIds = new Set();
        this._muggingMaxAttachments = Number(args?.maxAttachments || 2);
        this._muggingAttachmentMode = 'boot';
        this.applyMuggingAttachmentHighlights();
        this.refreshHighNoon24216BootButtons();
    }

    clearHighNoon24216Boot() {
        this.clearMuggingAttachmentUi();
    }

    /**
     * Mugging — multi-select up to 2 booted attachments to ace.
     *
     * @param {object} args
     */
    showHighNoon24216Ace(args) {
        this.clearMuggingAttachmentUi();
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const ids = Array.isArray(args?.attachmentIds)
            ? args.attachmentIds.map((id) => Number(id))
            : [];
        this._muggingAttachmentIds = new Set(ids);
        this._muggingSelectedAttachmentIds = new Set();
        this._muggingMaxAttachments = Number(args?.maxAttachments || 2);
        this._muggingAttachmentMode = 'ace';
        this.applyMuggingAttachmentHighlights();
        this.refreshHighNoon24216AceButtons();
    }

    clearHighNoon24216Ace() {
        this.clearMuggingAttachmentUi();
    }

    clearMuggingAttachmentUi() {
        document.querySelectorAll('.dt-mugging-att-selectable, .dt-mugging-att-selected').forEach((el) => {
            el.classList.remove('dt-mugging-att-selectable', 'dt-mugging-att-selected');
            if (el._dtMuggingAttClick) {
                el.removeEventListener('click', el._dtMuggingAttClick);
                delete el._dtMuggingAttClick;
            }
        });
        this._muggingAttachmentIds = null;
        this._muggingSelectedAttachmentIds = null;
        this._muggingMaxAttachments = 2;
        this._muggingAttachmentMode = null;
    }

    applyMuggingAttachmentHighlights() {
        const selectable = this._muggingAttachmentIds || new Set();
        const selected = this._muggingSelectedAttachmentIds || new Set();
        const max = this._muggingMaxAttachments || 2;
        selectable.forEach((id) => {
            const target = document.getElementById(`card-${id}`);
            if (!target) {
                return;
            }
            target.classList.add('dt-mugging-att-selectable');
            if (selected.has(id)) {
                target.classList.add('dt-mugging-att-selected');
            }
            const handler = (event) => {
                event.preventDefault();
                event.stopPropagation();
                if (selected.has(id)) {
                    selected.delete(id);
                } else if (selected.size < max) {
                    selected.add(id);
                }
                this._muggingSelectedAttachmentIds = selected;
                document.querySelectorAll('.dt-mugging-att-selected').forEach((node) => {
                    node.classList.remove('dt-mugging-att-selected');
                });
                selected.forEach((sid) => {
                    document.getElementById(`card-${sid}`)?.classList.add('dt-mugging-att-selected');
                });
                if (this._muggingAttachmentMode === 'ace') {
                    this.refreshHighNoon24216AceButtons();
                } else {
                    this.refreshHighNoon24216BootButtons();
                }
            };
            target._dtMuggingAttClick = handler;
            target.addEventListener('click', handler);
        });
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

    /**
     * Ramiro Mendoza (_24093): pay 1 Ghost Rock or discard him after a posse join.
     *
     * @param {object} args
     */
    showJoinPosse24093(args) {
        if (args?.shootout?.active && typeof this.showShootoutPanel === 'function') {
            this.showShootoutPanel(args.shootout);
        }
        const dudeId = Number(args?.dudeId || 0);
        if (args?.shootout?.active) {
            const panelNode = document.querySelector(
                `#dt-shootout-overlay .dt-shootout-dude[data-card-id="${dudeId}"]`
            );
            panelNode?.classList.add('dt-actin-selected');
        } else if (dudeId > 0) {
            this.getDudeHighlightElement?.(dudeId)?.classList.add('dt-actin-selected');
        }
        this.refreshJoinPosse24093Buttons(args || {});
    }

    clearJoinPosse24093() {
        document.querySelectorAll('.dt-actin-selected').forEach((node) => {
            node.classList.remove('dt-actin-selected');
        });
        ['actPay24093-btn', 'actDiscard24093-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
    }

    clearNightfallBegin24012() {
        ['actGainGhostRock24012-btn', 'actGainControlPoint24012-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
    }

    /**
     * Mustang (_24155) Noon, Boot: highlight host dude + valid destinations.
     *
     * @param {object} args
     */
    async showHighNoon24015(args) {
        this.clearHighNoon24015();
        const privateArgs = args?._private || args;
        const hand = this.asCardList(privateArgs?.hand ?? args?.hand ?? this.gamedatas?.hand);
        await this.showPlayHand(hand);
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        if (this.startingHand) {
            this.startingHand.setSelectionMode('single');
            this.startingHand.onSelectionChange = () => {
                this.refreshHighNoon24015Buttons();
            };
        }
        const ids = Array.isArray(args?.actinDudeIds)
            ? args.actinDudeIds.map((id) => Number(id))
            : [];
        this._actinDudeSelectableIds = new Set(ids);
        this._actinDudeSelectedId = ids.length === 1 ? ids[0] : null;
        this._actinDudeRefreshButtons = () => this.refreshHighNoon24015Buttons();
        this.applyActinDudeHighlights();

        const destinations = Array.isArray(args?.destinations) ? args.destinations : [];
        this._moveDudeDestinations = destinations;
        this._moveDudeSelectedDestination = null;
        this.applyHighNoon24015DestinationHighlights();
        this.refreshHighNoon24015Buttons();
    }

    applyHighNoon24015DestinationHighlights() {
        const destinations = this._moveDudeDestinations || [];
        destinations.forEach((dest) => {
            const seat = this.getPlayLocationElement(dest.location);
            const paint = this.getPlayLocationHighlightElement(dest.location) || seat;
            if (!seat || !paint) {
                return;
            }
            paint.classList.add('dt-move-selectable');
            seat.dataset.moveLocation = dest.location;
            paint.dataset.moveLocation = dest.location;
            const handler = (event) => {
                event.preventDefault();
                event.stopPropagation();
                this._moveDudeSelectedDestination = dest;
                document.querySelectorAll('[data-move-location].dt-move-selected').forEach((node) => {
                    node.classList.remove('dt-move-selected');
                });
                paint.classList.add('dt-move-selected');
                this.refreshHighNoon24015Buttons();
            };
            if (seat._dtMoveClick) {
                seat.removeEventListener('click', seat._dtMoveClick);
            }
            seat._dtMoveClick = handler;
            seat.addEventListener('click', handler);
        });
    }

    /**
     * Philip Swinford (_24066): undim the play hand so a discard card can be chosen.
     * The poker draw hand stays visible but is not selectable.
     *
     * @param {object} args
     */
    async showCheatinReveal24066(args) {
        this.clearCheatinReveal24066();
        if (args?.shootout?.active && typeof this.showShootoutPanel === 'function') {
            this.showShootoutPanel(args.shootout);
        }
        if (this.gamblingHand && typeof this.gamblingHand.setSelectionMode === 'function') {
            this.gamblingHand.setSelectionMode('none');
            if (typeof this.gamblingHand.unselectAll === 'function') {
                this.gamblingHand.unselectAll();
            }
        }
        // WHY: Only the acting player discards. Never undim or remount an opponent's hand.
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        // WHY: Gamblin' / shootout prep blur the play hand; this trait discards from it.
        if (typeof this.setPlayHandBlurred === 'function') {
            this.setPlayHandBlurred(false);
        }
        const privateArgs = args?._private || args;
        const hand = this.asCardList(privateArgs?.hand ?? args?.hand ?? this.gamedatas?.hand);
        await this.showPlayHand(hand);
        if (this.startingHand) {
            this.startingHand.setSelectionMode('single');
            this.startingHand.onSelectionChange = () => {
                this.refreshCheatinReveal24066Buttons();
            };
        }
        this.refreshCheatinReveal24066Buttons();
    }

    clearCheatinReveal24066() {
        if (this.startingHand) {
            this.startingHand.setSelectionMode('none');
            this.startingHand.onSelectionChange = () => {};
            if (typeof this.startingHand.unselectAll === 'function') {
                this.startingHand.unselectAll();
            }
        }
        ['actConfirm24066-btn', 'actDecline24066-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
    }

    clearHighNoon24015() {
        if (this.startingHand) {
            this.startingHand.setSelectionMode('none');
            this.startingHand.onSelectionChange = () => {};
            if (typeof this.startingHand.unselectAll === 'function') {
                this.startingHand.unselectAll();
            }
        }
        this.clearActinDudeUi();
        this.clearMoveDudeUi();
        ['actBack24015-btn', 'actConfirm24015-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
    }

    /**
     * Bass Reeves (_24077) Noon: pick a nearby wanted dude (highlighted), then choose
     * Call out or Boot. Both buttons are the confirm, so there is no separate Confirm step.
     *
     * @param {object} args
     */
    showHighNoon24077(args) {
        this.clearHighNoon24077();
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const ids = Array.isArray(args?.actinDudeIds)
            ? args.actinDudeIds.map((id) => Number(id))
            : [];
        this._actinDudeSelectableIds = new Set(ids);
        this._actinDudeSelectedId = null;
        this._24077CallOutIds = new Set(
            (Array.isArray(args?.callOutDudeIds) ? args.callOutDudeIds : []).map((id) => Number(id))
        );
        this._24077BootIds = new Set(
            (Array.isArray(args?.bootDudeIds) ? args.bootDudeIds : []).map((id) => Number(id))
        );
        this._actinDudeRefreshButtons = () => this.refreshHighNoon24077Buttons();
        this.applyActinDudeHighlights();
        this.refreshHighNoon24077Buttons();
    }

    clearHighNoon24077() {
        this.clearActinDudeUi();
        this._24077CallOutIds = null;
        this._24077BootIds = null;
        ['actBack24077-btn', 'actCallOut24077-btn', 'actBoot24077-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
    }

    showHighNoon24155(args) {
        this.clearMoveDudeUi();
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const destinations = Array.isArray(args?.destinations) ? args.destinations : [];
        this._moveDudeDestinations = destinations;
        this._moveDudeSelectedDestination = null;
        this._moveDudeSelectedId = Number(args?.dudeId || 0) || null;
        this.applyMoveDudeContextHighlight();
        this.applyHighNoon24155DestinationHighlights();
        this.refreshHighNoon24155Buttons();
    }

    applyHighNoon24155DestinationHighlights() {
        const destinations = this._moveDudeDestinations || [];
        destinations.forEach((dest) => {
            const seat = this.getPlayLocationElement(dest.location);
            const paint = this.getPlayLocationHighlightElement(dest.location) || seat;
            if (!seat || !paint) {
                return;
            }
            paint.classList.add('dt-move-selectable');
            seat.dataset.moveLocation = dest.location;
            paint.dataset.moveLocation = dest.location;
            const handler = (event) => {
                event.preventDefault();
                event.stopPropagation();
                this._moveDudeSelectedDestination = dest;
                document.querySelectorAll('[data-move-location].dt-move-selected').forEach((node) => {
                    node.classList.remove('dt-move-selected');
                });
                paint.classList.add('dt-move-selected');
                this.refreshHighNoon24155Buttons();
            };
            if (seat._dtMoveClick) {
                seat.removeEventListener('click', seat._dtMoveClick);
            }
            seat._dtMoveClick = handler;
            seat.addEventListener('click', handler);
        });
    }

    clearHighNoon24155() {
        this.clearMoveDudeUi();
        ['actBack24155-btn', 'actConfirm24155-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
    }

    /**
     * Coachwhip! (_24224) — select a dude to boot (Gamblin') or ace (Shootout).
     * WHY: Coachwhip! can target any dude controlled by the cheatin' player
     * (both posse and non-posse), so during a shootout eligible dudes are
     * selectable on both the game board and in the shootout panel.
     *
     * @param {object} args
     */
    showCheatinResolution24165(args) {
        this.clearActinDudeUi();
        if (args?.mode === 'shootout' && args?.shootout && typeof this.showShootoutPanel === 'function') {
            this.showShootoutPanel(args.shootout);
        }
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.refreshCheatinResolution24165Buttons();
    }

    clearCheatinResolution24165() {
        this.clearActinDudeUi();
        ['actConfirm24165-btn', 'actBack-resolution-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
    }

    showCheatinResolution24224(args) {
        this.clearCheatinResolution24224();
        this._cheatin24224Mode = String(args?.mode || '');
        this._selected24224DudeId = null;
        this._cheatin24224Nodes = [];

        if (this._cheatin24224Mode === 'shootout' && args?.shootout) {
            this.showShootoutPanel(args.shootout);
        }

        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }

        const dudeIds = Array.isArray(args?.dudeIds) ? args.dudeIds.map((id) => Number(id)) : [];
        dudeIds.forEach((id) => {
            if (!id) {
                return;
            }
            const targets = [];
            const boardNode = this.getDudeHighlightElement(id);
            if (boardNode) {
                targets.push(boardNode);
            }
            if (this._cheatin24224Mode === 'shootout') {
                const panelNode = document.querySelector(`#dt-shootout-overlay .dt-shootout-dude[data-card-id="${id}"]`);
                if (panelNode && panelNode !== boardNode) {
                    targets.push(panelNode);
                }
            }
            targets.forEach((targetEl) => {
                targetEl.classList.add('dt-actin-selectable');
                const handler = (ev) => {
                    ev.stopPropagation();
                    this._selected24224DudeId = id;
                    this._cheatin24224Nodes.forEach(({ el, dudeId }) => {
                        el.classList.toggle('dt-actin-selected', dudeId === id);
                    });
                    this.refreshCheatinResolution24224Buttons();
                };
                targetEl.addEventListener('click', handler);
                this._cheatin24224Nodes.push({ el: targetEl, dudeId: id, handler });
            });
        });

        this.refreshCheatinResolution24224Buttons();
    }

    clearCheatinResolution24224() {
        (this._cheatin24224Nodes || []).forEach(({ el, handler }) => {
            el.classList.remove('dt-actin-selectable', 'dt-actin-selected');
            el.removeEventListener('click', handler);
        });
        this._cheatin24224Nodes = [];
        this._selected24224DudeId = null;
        this._cheatin24224Mode = '';
        document.getElementById('actSelect24224Dude-confirm-btn')?.remove();
    }

    /**
     * Open the _24240 panel above the local hands and mount the given cards in it.
     * WHY a dedicated row: after reveal the opponent's cards are public in the log, but
     * `#gambling-hand` is the local player's own draw hand.
     *
     * @param {string} label
     * @param {object[]} cards
     * @returns {{ node: HTMLElement, cardId: number }[]}
     */
    mount24240Panel(label, cards) {
        const panel = document.getElementById('dt-24240-cheatin-hand');
        if (!panel || cards.length === 0) {
            return [];
        }

        // WHY: The hand placeholder is hidden when the local player has no play hand
        // (refresh, or after the Lowball row closes), which would hide this panel too.
        const placeholder = document.getElementById('starting-hand-placeholder');
        if (placeholder && placeholder.style.display === 'none') {
            this._24240OpenedPlaceholder = true;
            placeholder.style.display = 'block';
            this.updateStartingHandFloating();
            const container = document.getElementById('starting-hand-container');
            if (container) {
                container.style.visibility = 'hidden';
            }
        }

        const title = document.createElement('div');
        title.className = 'gambling-hand-label';
        title.textContent = label;
        const row = document.createElement('div');
        row.className = 'dt-24240-cheatin-cards';
        panel.replaceChildren(title, row);
        panel.style.display = 'flex';

        const nodes = [];
        cards.forEach((card) => {
            const id = Number(card?.id || 0);
            if (!id) {
                return;
            }
            this.cardProperties[id] = card;
            const el = document.createElement('div');
            // WHY not `card-{id}`: board lookups and removeCardNode own that id.
            el.id = `dt-24240-card-${id}`;
            el.className = 'dt-card';
            el.dataset.cardId = String(id);
            const face = document.createElement('div');
            face.className = 'dt-card-face';
            const imageUrl = this.getCardImageUrl(card.image);
            if (imageUrl) {
                face.style.backgroundImage = `url('${imageUrl}')`;
            } else {
                const fallback = document.createElement('div');
                fallback.className = 'dt-card-fallback';
                const fallbackTitle = document.createElement('div');
                fallbackTitle.className = 'dt-card-fallback-title';
                fallbackTitle.textContent = _(card.title || '');
                fallback.appendChild(fallbackTitle);
                face.appendChild(fallback);
            }
            el.appendChild(face);
            row.appendChild(el);
            // Same delay as hand cards, so the tooltip does not cover neighbors mid-pick.
            this.createTooltipForCard(card, el.id, 500);
            nodes.push({ node: el, cardId: id });
        });

        if (this.isStartingHandMobile()) {
            panel.scrollIntoView?.({ block: 'nearest' });
        }

        return nodes;
    }

    unmount24240Panel() {
        const panel = document.getElementById('dt-24240-cheatin-hand');
        if (panel) {
            panel.querySelectorAll('.dt-card').forEach((node) => node._tippy?.destroy());
            panel.replaceChildren();
            panel.style.display = 'none';
        }

        if (!this._24240OpenedPlaceholder) {
            return;
        }
        this._24240OpenedPlaceholder = false;
        const container = document.getElementById('starting-hand-container');
        if (container) {
            container.style.visibility = '';
        }
        const placeholder = document.getElementById('starting-hand-placeholder');
        const hasCards =
            this.asCardList(this.gamedatas?.hand).length > 0 ||
            this.asCardList(this.gamedatas?.gamblingHand).length > 0;
        if (placeholder && !hasCards) {
            placeholder.style.display = 'none';
            this.updateStartingHandFloating();
        }
    }

    /**
     * This'll Hurt in the Mornin' (_24240) — pick 1–2 cards from the revealed cheatin' hand.
     *
     * @param {object} args
     */
    showCheatinResolution24240(args) {
        this.clearCheatinResolution24240();

        if (args?.mode === 'shootout' && args?.shootout && typeof this.showShootoutPanel === 'function') {
            this.showShootoutPanel(args.shootout);
        }

        const nodes = this.mount24240Panel(_("Cheatin' hand"), this.asCardList(args?.handCards));
        this._cheatin24240Nodes = nodes.map(({ node, cardId }) => {
            const handler = (ev) => {
                if (!this.bga.players.isCurrentPlayerActive()) {
                    return;
                }
                ev.stopPropagation();
                const selected = this._selected24240CardIds;
                const idx = selected.indexOf(cardId);
                if (idx >= 0) {
                    selected.splice(idx, 1);
                } else if (selected.length < 2) {
                    selected.push(cardId);
                }
                this.refreshCheatinResolution24240Buttons();
            };
            node.addEventListener('click', handler);
            return { node, cardId, handler };
        });

        this.refreshCheatinResolution24240Buttons();
    }

    clearCheatinResolution24240() {
        (this._cheatin24240Nodes || []).forEach(({ node, handler }) => {
            node.removeEventListener('click', handler);
        });
        this._cheatin24240Nodes = [];
        this._selected24240CardIds = [];
        this.unmount24240Panel();
        document.getElementById('actConfirm24240-btn')?.remove();
    }

    /**
     * Opponent chooses pay 1 Ghost Rock or ace the discarded card.
     *
     * @param {object} args
     */
    showCheatinResolution24240Pay(args) {
        this.clearCheatinResolution24240Pay();
        this._cheatin24240CanPay = !!args?.canPay;

        if (args?.mode === 'shootout' && args?.shootout && typeof this.showShootoutPanel === 'function') {
            this.showShootoutPanel(args.shootout);
        }

        if (args?.card) {
            this.mount24240Panel(_('Discarded card'), [args.card]);
        }

        this.refreshCheatinResolution24240PayButtons();
    }

    clearCheatinResolution24240Pay() {
        this._cheatin24240CanPay = false;
        this.unmount24240Panel();
        ['actPay24240-btn', 'actAce24240-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
    }

    /**
     * Point Blank (_24257) — choose a non-token stud in this posse to boot.
     *
     * @param {object} args
     */
    showShootoutResolution24257(args) {
        this.clearShootoutResolution24257();
        if (args?.shootout && typeof this.showShootoutPanel === 'function') {
            this.showShootoutPanel(args.shootout);
        }
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        if (typeof this.applyHandActionContextHighlight === 'function') {
            this.applyHandActionContextHighlight(args?.cardId);
        }
        const ids = Array.isArray(args?.dudeIds) ? args.dudeIds.map((id) => Number(id)) : [];
        this._actinDudeSelectableIds = new Set(ids);
        this._actinDudeSelectedId = null;
        this._actinDudeRefreshButtons = () => this.refreshShootoutResolution24257Buttons();
        this.applyShootout24181Highlights();
        this.refreshShootoutResolution24257Buttons();
    }

    clearShootoutResolution24257() {
        this.clearActinDudeUi();
        if (typeof this.clearHandActionContextHighlight === 'function') {
            this.clearHandActionContextHighlight();
        }
        ['actConfirm24257-btn', 'actBack-resolution-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
    }

    /**
     * Point Blank (_24257) — opponent aces a posse dude with lower bullets.
     *
     * @param {object} args
     */
    showShootoutResolution24257Ace(args) {
        this.clearShootoutResolution24257Ace();
        if (args?.shootout && typeof this.showShootoutPanel === 'function') {
            this.showShootoutPanel(args.shootout);
        }
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const ids = Array.isArray(args?.dudeIds) ? args.dudeIds.map((id) => Number(id)) : [];
        this._actinDudeSelectableIds = new Set(ids);
        this._actinDudeSelectedId = null;
        this._actinDudeRefreshButtons = () => this.refreshShootoutResolution24257AceButtons();
        this.applyShootout24181Highlights();
        this.refreshShootoutResolution24257AceButtons();
    }

    clearShootoutResolution24257Ace() {
        this.clearActinDudeUi();
        document.getElementById('actSelect24257Ace-btn')?.remove();
    }
}
