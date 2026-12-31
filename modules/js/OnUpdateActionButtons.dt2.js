/**
 *------
 * BGA framework: Gregory Isabelli & Emmanuel Colin & BoardGameArena
 * doomtown implementation : © BugLaden
 *
 * This code has been produced on the BGA studio platform for use on http://boardgamearena.com.
 * See http://en.boardgamearena.com/#!doc/Studio for more information.
 * -----
 *
 * modules/js/OnUpdateActionButtons.dt2.js
 *
 * Weird West Edition (dt2) card-specific onUpdateActionButtons handlers
 * (7s5s OnUpdateActionButtons.7s5s.js pattern).
 *
 */

import { OnUpdateActionButtons as OnUpdateActionButtonsCore } from './OnUpdateActionButtons.js';

/**
 * Core status-bar buttons, then dt2 card states.
 */
export class OnUpdateActionButtons extends OnUpdateActionButtonsCore {
    /**
     * @param {string} stateName
     * @param {object | null} args
     */
    onUpdateActionButtons(stateName, args) {
        super.onUpdateActionButtons(stateName, args);
        this.onUpdateActionButtons_dt2(stateName, args);
    }

    /**
     * @param {string} stateName
     * @param {object | null} args
     */
    onUpdateActionButtons_dt2(stateName, args) {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }

        switch (stateName) {
            case 'highNoon24009':
                // WHY: Only refresh buttons here — re-running show* would wipe the click selection.
                this.refreshHighNoon24009Buttons();
                break;
            case 'highNoon24009Boot':
                this.refreshHighNoon24009BootButtons();
                break;
            case 'highNoon24012':
                this.refreshHighNoon24012Buttons();
                break;
            case 'highNoon24078':
                // WHY: Only refresh buttons here — re-running show* would wipe selection chrome.
                this.refreshHighNoon24078Buttons();
                break;
            case 'highNoon24079':
                this.refreshHighNoon24079Buttons();
                break;
            case 'highNoon24081':
                // WHY: Only refresh buttons here — re-running show* would wipe selection chrome.
                this.refreshHighNoon24081Buttons();
                break;
            case 'highNoon24112':
                this.refreshHighNoon24112Buttons();
                break;
            case 'highNoon24223_1':
            case 'highNoon24223_2':
            case 'highNoon24226':
            case 'highNoon24238':
                this.refreshHighNoon24223Buttons();
                break;
            case 'highNoon24123':
                this.refreshHighNoon24123Buttons();
                break;
            case 'highNoon24121':
                this.refreshHighNoon24121Buttons();
                break;
            case 'highNoon24141':
                this.refreshHighNoon24141Buttons();
                break;
            case 'highNoon24117':
                this.refreshHighNoon24117Buttons();
                break;
            case 'highNoon24117Dude':
                this.refreshHighNoon24117DudeButtons();
                break;
            case 'highNoon24117Inventor':
                this.refreshHighNoon24117InventorButtons();
                break;
            case 'highNoon24117Joker':
                this.refreshHighNoon24117JokerButtons();
                break;
            case 'highNoon24113':
                this.refreshHighNoon24113Buttons();
                break;
            case 'highNoon24113Mode':
                this.refreshHighNoon24113ModeButtons();
                break;
            case 'highNoon24111':
                this.refreshHighNoon24111Buttons();
                break;
            case 'highNoon24114':
                this.refreshHighNoon24114Buttons();
                break;
            case 'highNoon24125':
                this.refreshHighNoon24125Buttons();
                break;
            case 'highNoon24105':
                this.refreshHighNoon24105Buttons();
                break;
            case 'highNoon24105Mode':
                this.refreshHighNoon24105ModeButtons();
                break;
            case 'highNoon24116':
                this.refreshHighNoon24116Buttons();
                break;
            case 'highNoon24116Mode':
                this.refreshHighNoon24116ModeButtons();
                break;
            case 'highNoon24090':
                this.refreshHighNoon24090Buttons();
                break;
            case 'highNoon24073':
                this.refreshHighNoon24073Buttons();
                break;
            case 'highNoon24216':
                this.refreshHighNoon24216Buttons();
                break;
            case 'highNoon24216Boot':
                this.refreshHighNoon24216BootButtons();
                break;
            case 'highNoon24216Ace':
                this.refreshHighNoon24216AceButtons();
                break;
            case 'highNoon24235':
                this.refreshHighNoon24235Buttons();
                break;
            case 'shootoutResolution24085':
                this.refreshShootoutResolution24085Buttons();
                break;
            case 'shootoutResolution24162Cheatin':
                this.refreshShootoutResolution24162CheatinButtons();
                break;
            case 'shootoutResolution24162':
                this.refreshShootoutResolution24162Buttons();
                break;
            case 'cheatinResolution24165':
                this.refreshCheatinResolution24165Buttons();
                break;
            case 'cheatinResolution24224':
                this.refreshCheatinResolution24224Buttons();
                break;
            case 'cheatinResolution24240':
                this.refreshCheatinResolution24240Buttons();
                break;
            case 'cheatinResolution24240Pay':
                this.refreshCheatinResolution24240PayButtons();
                break;
            case 'shootoutResolution24257':
                this.refreshShootoutResolution24257Buttons();
                break;
            case 'shootoutResolution24257Ace':
                this.refreshShootoutResolution24257AceButtons();
                break;
            case 'shootout24181':
                this.refreshShootout24181Buttons();
                break;
            case 'shootout24181Joker':
                this.refreshShootout24181JokerButtons();
                break;
            case 'shootout24086':
                this.refreshShootout24086Buttons();
                break;
            case 'shootout24094':
                this.refreshShootout24094Buttons();
                break;
            case 'shootout24071':
                this.refreshShootout24071Buttons();
                break;
            case 'shootout24076':
                this.refreshShootout24076Buttons();
                break;
            case 'shootout24118':
                this.refreshShootout24118Buttons();
                break;
            case 'shootout24145':
                this.refreshShootout24145Buttons();
                break;
            case 'shootout24163':
                this.refreshShootout24163Buttons();
                break;
            case 'shootout24149':
                this.refreshShootout24149Buttons();
                break;
            case 'shootout24151':
                this.refreshShootout24151Buttons();
                break;
            case 'shootout24160':
                this.refreshShootout24160Buttons();
                break;
            case 'shootout24236':
                this.refreshShootout24236Buttons();
                break;
            case 'shootout24228':
                this.refreshShootout24228Buttons();
                break;
            case 'shootout24231':
                this.refreshShootout24231Buttons();
                break;
            case 'shootout24221':
                this.refreshShootout24221Buttons();
                break;
            case 'shootout24220':
                this.refreshShootout24220Buttons();
                break;
            case 'shootout24153':
                this.refreshShootout24153Buttons();
                break;
            case 'shootout24153Joker':
                this.refreshShootout24153JokerButtons();
                break;
            case 'shootout24153Choice':
                this.refreshShootout24153ChoiceButtons();
                break;
            case 'cheatinReveal24066':
                this.refreshCheatinReveal24066Buttons();
                break;
            case 'highNoon24015':
                this.refreshHighNoon24015Buttons();
                break;
            case 'highNoon24077':
                this.refreshHighNoon24077Buttons();
                break;
            case 'highNoon24155':
                this.refreshHighNoon24155Buttons();
                break;
            case 'nightfallBegin24012':
                this.refreshNightfallBegin24012Buttons(args || {});
                break;
            case 'joinPosse24093':
                this.refreshJoinPosse24093Buttons(args || {});
                break;
        }
    }

    refreshShootout24086Buttons() {
        ['actConfirm24086-btn', 'actDecline24086-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.statusBar.addActionButton(_('Discard Hex'), () => this.onConfirm24086(), {
            id: 'actConfirm24086-btn',
        });
        this.bga.statusBar.addActionButton(_('Decline'), () => this.onDecline24086(), {
            id: 'actDecline24086-btn',
            color: 'alert',
        });
    }

    refreshShootout24094Buttons() {
        ['actConfirm24094-btn', 'actBack-shootout-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.statusBar.addActionButton(_('Confirm'), () => this.onConfirm24094(), {
            id: 'actConfirm24094-btn',
        });
        this.bga.statusBar.addActionButton(_('Back'), () => this.onCancelActin(), {
            id: 'actBack-shootout-btn',
            color: 'alert',
        });
    }

    refreshShootout24071Buttons() {
        ['actConfirm24071-btn', 'actBack-shootout-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.statusBar.addActionButton(_('Confirm'), () => this.onConfirm24071(), {
            id: 'actConfirm24071-btn',
        });
        this.bga.statusBar.addActionButton(_('Back'), () => this.onCancelActin(), {
            id: 'actBack-shootout-btn',
            color: 'alert',
        });
    }

    refreshShootout24076Buttons() {
        ['actConfirm24076-btn', 'actBack-shootout-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        if (this._actinDudeSelectedId) {
            this.bga.statusBar.addActionButton(_('Confirm'), () => this.onConfirm24076(), {
                id: 'actConfirm24076-btn',
            });
        }
        this.bga.statusBar.addActionButton(_('Back'), () => this.onCancelActin(), {
            id: 'actBack-shootout-btn',
            color: 'alert',
        });
    }

    refreshShootout24118Buttons() {
        ['actConfirm24118-btn', 'actBack-shootout-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.statusBar.addActionButton(_('Confirm'), () => this.onConfirm24118(), {
            id: 'actConfirm24118-btn',
        });
        this.bga.statusBar.addActionButton(_('Back'), () => this.onCancelActin(), {
            id: 'actBack-shootout-btn',
            color: 'alert',
        });
    }

    refreshShootout24163Buttons() {
        ['actConfirm24163-btn', 'actBack-shootout-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.statusBar.addActionButton(_('Confirm'), () => this.onConfirm24163(), {
            id: 'actConfirm24163-btn',
        });
        this.bga.statusBar.addActionButton(_('Back'), () => this.onCancelActin(), {
            id: 'actBack-shootout-btn',
            color: 'alert',
        });
    }

    refreshShootout24149Buttons() {
        ['actConfirm24149-btn', 'actBack-shootout-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        if (this._actinDudeSelectedId) {
            this.bga.statusBar.addActionButton(_('Confirm'), () => this.onConfirm24149(), {
                id: 'actConfirm24149-btn',
            });
        }
        this.bga.statusBar.addActionButton(_('Back'), () => this.onCancelActin(), {
            id: 'actBack-shootout-btn',
            color: 'alert',
        });
    }

    refreshShootout24151Buttons() {
        ['actConfirm24151-btn', 'actBack-shootout-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        if (this._actinDudeSelectedId) {
            this.bga.statusBar.addActionButton(_('Confirm'), () => this.onConfirm24151(), {
                id: 'actConfirm24151-btn',
            });
        }
        this.bga.statusBar.addActionButton(_('Back'), () => this.onCancelActin(), {
            id: 'actBack-shootout-btn',
            color: 'alert',
        });
    }

    refreshShootout24160Buttons() {
        ['actConfirm24160-btn', 'actBack-shootout-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.statusBar.addActionButton(_('Confirm'), () => this.onConfirm24160(), {
            id: 'actConfirm24160-btn',
        });
        this.bga.statusBar.addActionButton(_('Back'), () => this.onCancelActin(), {
            id: 'actBack-shootout-btn',
            color: 'alert',
        });
    }

    refreshShootout24181Buttons() {
        ['actConfirm24181-btn', 'actBack-shootout-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        if (this._actinDudeSelectedId) {
            this.bga.statusBar.addActionButton(_('Confirm'), () => this.onConfirm24181(), {
                id: 'actConfirm24181-btn',
            });
        }
        this.bga.statusBar.addActionButton(_('Back'), () => this.onCancelActin(), {
            id: 'actBack-shootout-btn',
            color: 'alert',
        });
    }

    refreshShootout24236Buttons() {
        ['actConfirm24236-btn', 'actBack-shootout-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        if (this._actinDudeSelectedId) {
            this.bga.statusBar.addActionButton(_('Confirm'), () => this.onConfirm24236(), {
                id: 'actConfirm24236-btn',
            });
        }
        this.bga.statusBar.addActionButton(_('Back'), () => this.onCancelActin(), {
            id: 'actBack-shootout-btn',
            color: 'alert',
        });
    }

    refreshShootout24228Buttons() {
        ['actConfirm24228-btn', 'actBack-shootout-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        if (this._shootout24228OwnDudeId && this._shootout24228TargetDudeId) {
            this.bga.statusBar.addActionButton(_('Confirm'), () => this.onConfirm24228(), {
                id: 'actConfirm24228-btn',
            });
        }
        this.bga.statusBar.addActionButton(_('Back'), () => this.onCancelActin(), {
            id: 'actBack-shootout-btn',
            color: 'alert',
        });
    }

    refreshShootout24231Buttons() {
        ['actConfirm24231-btn', 'actBack-shootout-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        if (this._shootout24231OwnDudeId && this._shootout24231TargetDudeId) {
            this.bga.statusBar.addActionButton(_('Confirm'), () => this.onConfirm24231(), {
                id: 'actConfirm24231-btn',
            });
        }
        this.bga.statusBar.addActionButton(_('Back'), () => this.onCancelActin(), {
            id: 'actBack-shootout-btn',
            color: 'alert',
        });
    }

    refreshShootout24221Buttons() {
        [
            'act24221Bullets-btn',
            'act24221Draw-btn',
            'act24221Both-btn',
            'actBack-shootout-btn',
        ].forEach((id) => {
            document.getElementById(id)?.remove();
        });
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const selectedId = this._actinDudeSelectedId;
        if (selectedId) {
            const modes = this._shootout24221ModesByDudeId?.[String(selectedId)] || [];
            if (modes.includes('bullets')) {
                this.bga.statusBar.addActionButton(_('-2 bullets'), () => this.onConfirm24221('bullets'), {
                    id: 'act24221Bullets-btn',
                });
            }
            if (modes.includes('draw')) {
                this.bga.statusBar.addActionButton(_('Become a draw'), () => this.onConfirm24221('draw'), {
                    id: 'act24221Draw-btn',
                });
            }
            if (modes.includes('both')) {
                this.bga.statusBar.addActionButton(_('Both (1 Ghost Rock)'), () => this.onConfirm24221('both'), {
                    id: 'act24221Both-btn',
                });
            }
        }
        this.bga.statusBar.addActionButton(_('Back'), () => this.onCancelActin(), {
            id: 'actBack-shootout-btn',
            color: 'alert',
        });
    }

    refreshShootout24220Buttons() {
        ['actConfirm24220-btn', 'actBack-shootout-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        if (this._actinDudeSelectedId) {
            this.bga.statusBar.addActionButton(_('Confirm'), () => this.onConfirm24220(), {
                id: 'actConfirm24220-btn',
            });
        }
        this.bga.statusBar.addActionButton(_('Back'), () => this.onCancelActin(), {
            id: 'actBack-shootout-btn',
            color: 'alert',
        });
    }

    /**
     * Reusable A–K (1–13) Joker pull value button bar for skill tests.
     *
     * @param {string} idPrefix
     * @param {(value: number) => void} onChoose
     */
    renderJokerPullValueButtons(idPrefix, onChoose) {
        this.clearJokerPullValueButtons(idPrefix);
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const labels = {
            1: _('A'),
            11: _('J'),
            12: _('Q'),
            13: _('K'),
        };
        for (let v = 1; v <= 13; v++) {
            const label = labels[v] || String(v);
            this.bga.statusBar.addActionButton(label, () => onChoose(v), {
                id: `${idPrefix}${v}-btn`,
            });
        }
    }

    /**
     * @param {string} idPrefix
     */
    clearJokerPullValueButtons(idPrefix) {
        document.querySelectorAll(`[id^="${idPrefix}"]`).forEach((el) => el.remove());
    }

    refreshShootout24181JokerButtons() {
        this.renderJokerPullValueButtons('act24181Joker-', (v) => this.onChoose24181JokerValue(v));
    }

    refreshShootout24145Buttons() {
        ['actConfirm24145-btn', 'actSkipBoot24145-btn', 'actBack-shootout-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        if (this._actinDudeSelectedId) {
            this.bga.statusBar.addActionButton(_('Confirm'), () => this.onConfirm24145(this._actinDudeSelectedId), {
                id: 'actConfirm24145-btn',
            });
        }
        if (this._shootout24145CanSkipBoot) {
            this.bga.statusBar.addActionButton(
                _("Join Posse (don't boot)"),
                () => this.onConfirm24145(0),
                {
                    id: 'actSkipBoot24145-btn',
                    color: 'secondary',
                }
            );
        }
        this.bga.statusBar.addActionButton(_('Back'), () => this.onCancelActin(), {
            id: 'actBack-shootout-btn',
            color: 'alert',
        });
    }

    refreshShootout24153Buttons() {
        ['actConfirm24153-btn', 'actBack-shootout-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        if (this._actinDudeSelectedId) {
            this.bga.statusBar.addActionButton(_('Confirm'), () => this.onConfirm24153(), {
                id: 'actConfirm24153-btn',
            });
        }
        this.bga.statusBar.addActionButton(_('Back'), () => this.onCancelActin(), {
            id: 'actBack-shootout-btn',
            color: 'alert',
        });
    }

    refreshShootout24153JokerButtons() {
        this.renderJokerPullValueButtons('act24153Joker-', (v) => this.onChoose24153JokerValue(v));
    }

    refreshShootout24153ChoiceButtons() {
        ['act24153Boot-btn', 'act24153Discard-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.statusBar.addActionButton(_('Boot Goods'), () => this.on24153Boot(), {
            id: 'act24153Boot-btn',
        });
        this.bga.statusBar.addActionButton(
            _('Discard Faithful Hound to Discard Goods'),
            () => this.on24153Discard(),
            {
                id: 'act24153Discard-btn',
                color: 'alert',
            }
        );
    }

    refreshShootoutResolution24085Buttons() {
        ['actConfirm24085-btn', 'actBack-resolution-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.statusBar.addActionButton(_('Confirm'), () => this.onConfirm24085(), {
            id: 'actConfirm24085-btn',
        });
        this.bga.statusBar.addActionButton(_('Back'), () => this.onCancelActin(), {
            id: 'actBack-resolution-btn',
            color: 'alert',
        });
    }

    refreshCheatinResolution24165Buttons() {
        ['actConfirm24165-btn', 'actBack-resolution-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.statusBar.addActionButton(_('Confirm'), () => this.onConfirm24165(), {
            id: 'actConfirm24165-btn',
        });
        this.bga.statusBar.addActionButton(_('Back'), () => this.onCancelActin(), {
            id: 'actBack-resolution-btn',
            color: 'alert',
        });
    }

    refreshShootoutResolution24162CheatinButtons() {
        ['actConfirm24162Cheatin-btn', 'actBack-resolution-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.statusBar.addActionButton(_('Confirm'), () => this.onConfirm24162Cheatin(), {
            id: 'actConfirm24162Cheatin-btn',
        });
        this.bga.statusBar.addActionButton(_('Back'), () => this.onCancelActin(), {
            id: 'actBack-resolution-btn',
            color: 'alert',
        });
    }

    refreshShootoutResolution24162Buttons() {
        ['actConfirm24162-btn', 'actBack-resolution-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.statusBar.addActionButton(_('Confirm'), () => this.onConfirm24162(), {
            id: 'actConfirm24162-btn',
        });
        this.bga.statusBar.addActionButton(_('Back'), () => this.onCancelActin(), {
            id: 'actBack-resolution-btn',
            color: 'alert',
        });
    }

    refreshHighNoon24009Buttons() {
        ['actSelectActinDude-btn', 'actBack-actin-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        if (this._actinDudeSelectedId) {
            this.bga.statusBar.addActionButton(_('Confirm'), () => this.onSelectActinDude(), {
                id: 'actSelectActinDude-btn',
            });
        }
        this.bga.statusBar.addActionButton(_('Back'), () => this.onCancelActin(), {
            id: 'actBack-actin-btn',
            color: 'alert',
        });
    }

    refreshHighNoon24009BootButtons() {
        ['actConfirm24009Boot-btn', 'actBack-24009-boot-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const selectedInfluence = typeof this.selected24009BootInfluence === 'function'
            ? this.selected24009BootInfluence()
            : 0;
        const targetInfluence = Number(this._24009TargetInfluence || 0);
        // WHY: Keep Confirm visible; BGA `disabled` greys it out until sum(influence) > target.
        this.bga.statusBar.addActionButton(_('Confirm'), () => this.onConfirm24009Boot(), {
            id: 'actConfirm24009Boot-btn',
        });
        if (!(selectedInfluence > targetInfluence)) {
            document.getElementById('actConfirm24009Boot-btn')?.classList.add('disabled');
        }
        this.bga.statusBar.addActionButton(_('Back'), () => this.onCancel24009Boot(), {
            id: 'actBack-24009-boot-btn',
            color: 'alert',
        });
    }

    refreshHighNoon24012Buttons() {
        ['actSelectActinDude-btn', 'actBack-actin-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        if (this._actinDudeSelectedId) {
            this.bga.statusBar.addActionButton(_('Confirm'), () => this.onSelectActinDude(), {
                id: 'actSelectActinDude-btn',
            });
        }
        this.bga.statusBar.addActionButton(_('Back'), () => this.onCancelActin(), {
            id: 'actBack-actin-btn',
            color: 'alert',
        });
    }

    refreshHighNoon24078Buttons() {
        ['actConfirm24078-btn', 'actBack-actin-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.statusBar.addActionButton(_('Confirm'), () => this.onConfirm24078(), {
            id: 'actConfirm24078-btn',
        });
        this.bga.statusBar.addActionButton(_('Back'), () => this.onCancelActin(), {
            id: 'actBack-actin-btn',
            color: 'alert',
        });
    }

    refreshHighNoon24081Buttons() {
        ['actConfirm24081-btn', 'actBack-actin-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.statusBar.addActionButton(_('Confirm'), () => this.onConfirm24081(), {
            id: 'actConfirm24081-btn',
        });
        this.bga.statusBar.addActionButton(_('Back'), () => this.onCancelActin(), {
            id: 'actBack-actin-btn',
            color: 'alert',
        });
    }

    refreshHighNoon24111Buttons() {
        ['actConfirm24111-btn', 'actBack-actin-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.statusBar.addActionButton(_('Confirm'), () => this.onConfirm24111(), {
            id: 'actConfirm24111-btn',
        });
        this.bga.statusBar.addActionButton(_('Back'), () => this.onCancelActin(), {
            id: 'actBack-actin-btn',
            color: 'alert',
        });
    }

    refreshHighNoon24114Buttons() {
        ['actConfirm24114-btn', 'actBack-actin-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.statusBar.addActionButton(_('Confirm'), () => this.onConfirm24114(), {
            id: 'actConfirm24114-btn',
        });
        this.bga.statusBar.addActionButton(_('Back'), () => this.onCancelActin(), {
            id: 'actBack-actin-btn',
            color: 'alert',
        });
    }

    refreshHighNoon24125Buttons() {
        ['actConfirm24125-btn', 'actBack-actin-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.statusBar.addActionButton(_('Confirm'), () => this.onConfirm24125(), {
            id: 'actConfirm24125-btn',
        });
        this.bga.statusBar.addActionButton(_('Back'), () => this.onCancelActin(), {
            id: 'actBack-actin-btn',
            color: 'alert',
        });
    }

    refreshHighNoon24223Buttons() {
        document.getElementById('actSelectActinDude-btn')?.remove();
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        if (this._actinDudeSelectedId) {
            this.bga.statusBar.addActionButton(_('Confirm'), () => this.onSelectActinDude(), {
                id: 'actSelectActinDude-btn',
            });
        }
    }

    refreshHighNoon24112Buttons() {
        ['actSelectActinDude-btn', 'actBack-actin-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        if (this._actinDudeSelectedId) {
            this.bga.statusBar.addActionButton(_('Confirm'), () => this.onSelectActinDude(), {
                id: 'actSelectActinDude-btn',
            });
        }
        this.bga.statusBar.addActionButton(_('Back'), () => this.onCancelActin(), {
            id: 'actBack-actin-btn',
            color: 'alert',
        });
    }

    refreshHighNoon24123Buttons() {
        ['actSelectActinDude-btn', 'actBack-actin-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        if (this._actinDudeSelectedId) {
            this.bga.statusBar.addActionButton(_('Confirm'), () => this.onSelectActinDude(), {
                id: 'actSelectActinDude-btn',
            });
        }
        this.bga.statusBar.addActionButton(_('Back'), () => this.onCancelActin(), {
            id: 'actBack-actin-btn',
            color: 'alert',
        });
    }

    refreshHighNoon24121Buttons() {
        ['actSelectActinDude-btn', 'actBack-actin-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        if (this._actinDudeSelectedId) {
            this.bga.statusBar.addActionButton(_('Confirm'), () => this.onSelectActinDude(), {
                id: 'actSelectActinDude-btn',
            });
        }
        this.bga.statusBar.addActionButton(_('Back'), () => this.onCancelActin(), {
            id: 'actBack-actin-btn',
            color: 'alert',
        });
    }

    refreshHighNoon24141Buttons() {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.statusBar.removeActionButtons();
        this.bga.statusBar.addActionButton(_('Back'), () => this.onCancelActin(), {
            id: 'actBack24141-btn',
            color: 'secondary',
        });
        const dudeId = Number(this._actinDudeSelectedId || 0);
        const dest = this._moveDudeSelectedDestination;
        if (!dudeId || !dest) {
            return;
        }
        this.bga.statusBar.addActionButton(
            _('Move (no boot)'),
            () => this.onConfirm24141(dudeId, dest.location),
            { id: 'actConfirm24141-btn' }
        );
    }

    refreshHighNoon24117Buttons() {
        ['actSelectHorse24117-btn', 'actBack-actin-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const selected = this.startingHand?.getSelection?.() || [];
        if (
            selected.length === 1 &&
            this._highNoonBuyableGoodsIds?.has(Number(selected[0].id))
        ) {
            this.bga.statusBar.addActionButton(_('Confirm'), () => this.onSelectHorse24117(), {
                id: 'actSelectHorse24117-btn',
            });
        }
        this.bga.statusBar.addActionButton(_('Back'), () => this.onCancelActin(), {
            id: 'actBack-actin-btn',
            color: 'alert',
        });
    }

    refreshHighNoon24117DudeButtons() {
        ['actAttachHorse24117-btn', 'actBack-24117-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        if (this._actinDudeSelectedId) {
            this.bga.statusBar.addActionButton(_('Confirm'), () => this.onAttachHorse24117(), {
                id: 'actAttachHorse24117-btn',
            });
        }
        this.bga.statusBar.addActionButton(_('Back'), () => this.onCancel24117Dude(), {
            id: 'actBack-24117-btn',
            color: 'alert',
        });
    }

    refreshHighNoon24117InventorButtons() {
        ['actSelectInventor24117-btn', 'actBack-24117-inventor-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        if (this._actinDudeSelectedId) {
            this.bga.statusBar.addActionButton(_('Confirm'), () => this.onSelectInventor24117(), {
                id: 'actSelectInventor24117-btn',
            });
        }
        this.bga.statusBar.addActionButton(_('Back'), () => this.onCancel24117Inventor(), {
            id: 'actBack-24117-inventor-btn',
            color: 'alert',
        });
    }

    refreshHighNoon24117JokerButtons() {
        this.renderJokerPullValueButtons('act24117Joker-', (v) => this.onChoose24117JokerValue(v));
    }

    refreshHighNoon24113Buttons() {
        ['actSelectActinDude-btn', 'actBack-actin-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        if (this._actinDudeSelectedId) {
            this.bga.statusBar.addActionButton(_('Confirm'), () => this.onSelectActinDude(), {
                id: 'actSelectActinDude-btn',
            });
        }
        this.bga.statusBar.addActionButton(_('Back'), () => this.onCancelActin(), {
            id: 'actBack-actin-btn',
            color: 'alert',
        });
    }

    refreshHighNoon24113ModeButtons() {
        ['actAddBounty24113-btn', 'actRemoveBounty24113-btn', 'actBack-24113-mode-btn'].forEach(
            (id) => {
                document.getElementById(id)?.remove();
            }
        );
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.statusBar.addActionButton(_('Give 1 bounty'), () => this.onAddBounty24113(), {
            id: 'actAddBounty24113-btn',
        });
        this.bga.statusBar.addActionButton(_('Remove 1 bounty'), () => this.onRemoveBounty24113(), {
            id: 'actRemoveBounty24113-btn',
        });
        this.bga.statusBar.addActionButton(_('Back'), () => this.onCancel24113Mode(), {
            id: 'actBack-24113-mode-btn',
            color: 'alert',
        });
    }

    refreshHighNoon24105Buttons() {
        ['actSelectActinDude-btn', 'actBack-actin-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        if (this._actinDudeSelectedId) {
            this.bga.statusBar.addActionButton(_('Confirm'), () => this.onSelectActinDude(), {
                id: 'actSelectActinDude-btn',
            });
        }
        this.bga.statusBar.addActionButton(_('Back'), () => this.onCancelActin(), {
            id: 'actBack-actin-btn',
            color: 'alert',
        });
    }

    refreshHighNoon24105ModeButtons() {
        ['actPlusInfluence24105-btn', 'actMinusInfluence24105-btn', 'actBack-24105-mode-btn'].forEach(
            (id) => {
                document.getElementById(id)?.remove();
            }
        );
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.statusBar.addActionButton(_('+1 influence'), () => this.onPlusInfluence24105(), {
            id: 'actPlusInfluence24105-btn',
        });
        this.bga.statusBar.addActionButton(_('-1 influence'), () => this.onMinusInfluence24105(), {
            id: 'actMinusInfluence24105-btn',
        });
        this.bga.statusBar.addActionButton(_('Back'), () => this.onCancel24105Mode(), {
            id: 'actBack-24105-mode-btn',
            color: 'alert',
        });
    }

    refreshHighNoon24116Buttons() {
        ['actSelectActinDude-btn', 'actBack-actin-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        if (this._actinDudeSelectedId) {
            this.bga.statusBar.addActionButton(_('Confirm'), () => this.onSelectActinDude(), {
                id: 'actSelectActinDude-btn',
            });
        }
        this.bga.statusBar.addActionButton(_('Back'), () => this.onCancelActin(), {
            id: 'actBack-actin-btn',
            color: 'alert',
        });
    }

    refreshHighNoon24116ModeButtons() {
        ['actPlusBullets24116-btn', 'actMinusBullets24116-btn', 'actBack-24116-mode-btn'].forEach(
            (id) => {
                document.getElementById(id)?.remove();
            }
        );
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.statusBar.addActionButton(_('+2 bullets'), () => this.onPlusBullets24116(), {
            id: 'actPlusBullets24116-btn',
        });
        this.bga.statusBar.addActionButton(_('-2 bullets'), () => this.onMinusBullets24116(), {
            id: 'actMinusBullets24116-btn',
        });
        this.bga.statusBar.addActionButton(_('Back'), () => this.onCancel24116Mode(), {
            id: 'actBack-24116-mode-btn',
            color: 'alert',
        });
    }

    refreshHighNoon24079Buttons() {
        ['actSelectActinDeed-btn', 'actBack-actin-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        if (this._actinDeedSelectedId) {
            this.bga.statusBar.addActionButton(_('Confirm'), () => this.onSelectActinDeed(), {
                id: 'actSelectActinDeed-btn',
            });
        }
        this.bga.statusBar.addActionButton(_('Back'), () => this.onCancelActin(), {
            id: 'actBack-actin-btn',
            color: 'alert',
        });
    }

    /**
     * @param {object} args
     */
    refreshJoinPosse24093Buttons(args) {
        ['actPay24093-btn', 'actDiscard24093-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        if (args?.canPay === true || args?.canPay === 1) {
            this.bga.statusBar.addActionButton(_('Pay 1 Ghost Rock'), () => this.onPay24093(), {
                id: 'actPay24093-btn',
            });
        }
        this.bga.statusBar.addActionButton(_('Discard Ramiro'), () => this.onDiscard24093(), {
            id: 'actDiscard24093-btn',
            color: 'alert',
        });
    }

    refreshNightfallBegin24012Buttons(args) {
        this.clearNightfallBegin24012();
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const amount = Number(args?.ghostRockAmount || 0);
        const grLabel =
            amount > 0
                ? _('Gain ${amount} Ghost Rock').replace('${amount}', String(amount))
                : _('Gain Ghost Rock');
        this.bga.statusBar.addActionButton(grLabel, () => this.onGainGhostRock24012(), {
            id: 'actGainGhostRock24012-btn',
        });
        if (args?.canGainControl === true || args?.canGainControl === 1) {
            this.bga.statusBar.addActionButton(
                _('Gain permanent control point'),
                () => this.onGainControlPoint24012(),
                { id: 'actGainControlPoint24012-btn' }
            );
        }
    }

    refreshHighNoon24090Buttons() {
        ['actSelect24090Mark-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.statusBar.addActionButton(_('Confirm'), () => this.onSelect24090Mark(), {
            id: 'actSelect24090Mark-btn',
        });
        // WHY: Keep Confirm visible; BGA `disabled` greys it out until a mark is picked.
        if (!this._actinDudeSelectedId) {
            document.getElementById('actSelect24090Mark-btn')?.classList.add('disabled');
        }
    }

    refreshHighNoon24073Buttons() {
        ['actSelect24073Mark-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.statusBar.addActionButton(_('Confirm'), () => this.onSelect24073Mark(), {
            id: 'actSelect24073Mark-btn',
        });
        if (!this._actinDudeSelectedId) {
            document.getElementById('actSelect24073Mark-btn')?.classList.add('disabled');
        }
    }

    refreshHighNoon24216Buttons() {
        ['actSelect24216Mark-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.statusBar.addActionButton(_('Confirm'), () => this.onSelect24216Mark(), {
            id: 'actSelect24216Mark-btn',
        });
        // WHY: Keep Confirm visible; BGA `disabled` greys it out until a mark is picked.
        if (!this._actinDudeSelectedId) {
            document.getElementById('actSelect24216Mark-btn')?.classList.add('disabled');
        }
    }

    refreshHighNoon24235Buttons() {
        ['actSelect24235Mark-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.statusBar.addActionButton(_('Confirm'), () => this.onSelect24235Mark(), {
            id: 'actSelect24235Mark-btn',
        });
        if (!this._actinDudeSelectedId) {
            document.getElementById('actSelect24235Mark-btn')?.classList.add('disabled');
        }
    }

    refreshHighNoon24216BootButtons() {
        ['actConfirm24216Boot-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const count = this._muggingSelectedAttachmentIds?.size ?? 0;
        const label = count > 0 ? _('Boot selected') : _('Done');
        this.bga.statusBar.addActionButton(label, () => this.onConfirm24216Boot(), {
            id: 'actConfirm24216Boot-btn',
        });
    }

    refreshHighNoon24216AceButtons() {
        ['actConfirm24216Ace-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const count = this._muggingSelectedAttachmentIds?.size ?? 0;
        const label = count > 0 ? _('Ace selected') : _('Done');
        this.bga.statusBar.addActionButton(label, () => this.onConfirm24216Ace(), {
            id: 'actConfirm24216Ace-btn',
        });
    }

    refreshHighNoon24015Buttons() {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.statusBar.removeActionButtons();
        this.bga.statusBar.addActionButton(_('Back'), () => this.onCancelActin(), {
            id: 'actBack24015-btn',
            color: 'secondary',
        });
        const selectedHand = this.startingHand?.getSelection?.() || [];
        const discardCardId = selectedHand.length === 1 ? Number(selectedHand[0]?.id || 0) : 0;
        const dudeId = Number(this._actinDudeSelectedId || 0);
        const dest = this._moveDudeSelectedDestination;
        if (!discardCardId || !dudeId || !dest) {
            return;
        }
        this.bga.statusBar.addActionButton(
            _('Discard & Move (no boot)'),
            () => this.onConfirm24015(discardCardId, dudeId, dest.location),
            { id: 'actConfirm24015-btn' }
        );
    }

    /**
     * Bass Reeves (_24077): Back always; Call out / Boot appear for the staged nearby dude
     * when that mode is legal for it.
     */
    refreshHighNoon24077Buttons() {
        this.bga.statusBar.removeActionButtons();
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.statusBar.addActionButton(_('Back'), () => this.onCancelActin(), {
            id: 'actBack24077-btn',
            color: 'secondary',
        });
        const dudeId = Number(this._actinDudeSelectedId || 0);
        if (!dudeId) {
            return;
        }
        if (this._24077CallOutIds?.has(dudeId)) {
            this.bga.statusBar.addActionButton(_('Call out'), () => this.onConfirm24077(dudeId, 'callOut'), {
                id: 'actCallOut24077-btn',
            });
        }
        if (this._24077BootIds?.has(dudeId)) {
            this.bga.statusBar.addActionButton(_('Boot'), () => this.onConfirm24077(dudeId, 'boot'), {
                id: 'actBoot24077-btn',
            });
        }
    }

    refreshHighNoon24155Buttons() {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.statusBar.removeActionButtons();
        this.bga.statusBar.addActionButton(_('Back'), () => this.onCancelActin(), {
            id: 'actBack24155-btn',
            color: 'secondary',
        });
        const dest = this._moveDudeSelectedDestination;
        if (!dest) {
            return;
        }
        this.bga.statusBar.addActionButton(_('Move (no boot)'), () => this.onConfirm24155(dest.location), {
            id: 'actConfirm24155-btn',
        });
    }

    refreshCheatinReveal24066Buttons() {
        ['actConfirm24066-btn', 'actDecline24066-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.statusBar.addActionButton(_('Decline'), () => this.onDecline24066(), {
            id: 'actDecline24066-btn',
            color: 'alert',
        });
        const selectedHand = this.startingHand?.getSelection?.() || [];
        const discardCardId = selectedHand.length === 1 ? Number(selectedHand[0]?.id || 0) : 0;
        if (!discardCardId) {
            return;
        }
        this.bga.statusBar.addActionButton(
            _('Discard & draw'),
            () => this.onConfirm24066(discardCardId),
            { id: 'actConfirm24066-btn' }
        );
    }

    refreshCheatinResolution24224Buttons() {
        document.getElementById('actSelect24224Dude-confirm-btn')?.remove();
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const selectedId = this._selected24224DudeId;
        if (!selectedId) {
            return;
        }
        const label = this._cheatin24224Mode === 'shootout' ? _('Ace dude') : _('Boot dude');
        this.bga.statusBar.addActionButton(label, () => this.onSelect24224Dude(selectedId), {
            id: 'actSelect24224Dude-confirm-btn',
        });
    }

    refreshCheatinResolution24240Buttons() {
        document.getElementById('actConfirm24240-btn')?.remove();
        const canPick = !!this.bga.players.isCurrentPlayerActive();
        const selected = Array.isArray(this._selected24240CardIds) ? this._selected24240CardIds : [];
        // WHY painted here: onUpdateActionButtons also lands here, so the cards become
        // selectable even if this player was not marked active yet on state entry.
        (this._cheatin24240Nodes || []).forEach(({ node, cardId }) => {
            const isSelected = selected.includes(cardId);
            const capped = canPick && !isSelected && selected.length >= 2;
            node.classList.toggle('dt-actin-selectable', canPick && !capped);
            node.classList.toggle('dt-actin-selected', isSelected);
            node.classList.toggle('dt-24240-capped', capped);
        });
        if (!canPick) {
            return;
        }
        if (selected.length < 1 || selected.length > 2) {
            return;
        }
        this.bga.statusBar.addActionButton(_('Discard selected'), () => this.onConfirm24240(), {
            id: 'actConfirm24240-btn',
        });
    }

    refreshCheatinResolution24240PayButtons() {
        ['actPay24240-btn', 'actAce24240-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        if (this._cheatin24240CanPay) {
            this.bga.statusBar.addActionButton(_('Pay 1 Ghost Rock'), () => this.onPay24240(), {
                id: 'actPay24240-btn',
            });
        }
        this.bga.statusBar.addActionButton(_('Ace the card'), () => this.onAce24240(), {
            id: 'actAce24240-btn',
        });
    }

    refreshShootoutResolution24257Buttons() {
        ['actConfirm24257-btn', 'actBack-resolution-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        if (this._actinDudeSelectedId) {
            this.bga.statusBar.addActionButton(_('Boot dude'), () => this.onConfirm24257(), {
                id: 'actConfirm24257-btn',
            });
        }
        this.bga.statusBar.addActionButton(_('Back'), () => this.onCancelActin(), {
            id: 'actBack-resolution-btn',
            color: 'alert',
        });
    }

    refreshShootoutResolution24257AceButtons() {
        document.getElementById('actSelect24257Ace-btn')?.remove();
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        if (this._actinDudeSelectedId) {
            this.bga.statusBar.addActionButton(_('Ace dude'), () => this.onSelect24257Ace(this._actinDudeSelectedId), {
                id: 'actSelect24257Ace-btn',
            });
        }
    }
}
