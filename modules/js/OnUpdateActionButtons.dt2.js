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
            case 'shootoutResolution24085':
                this.refreshShootoutResolution24085Buttons();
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
            case 'nightfallBegin24012':
                this.refreshNightfallBegin24012Buttons(args || {});
                break;
        }
    }

    refreshShootout24086Buttons() {
        ['actConfirmDaveGormanReact-btn', 'actDeclineDaveGormanReact-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.statusBar.addActionButton(_('Discard Hex'), () => this.onConfirmDaveGormanReact(), {
            id: 'actConfirmDaveGormanReact-btn',
        });
        this.bga.statusBar.addActionButton(_('Decline'), () => this.onDeclineDaveGormanReact(), {
            id: 'actDeclineDaveGormanReact-btn',
            color: 'alert',
        });
    }

    refreshShootout24181Buttons() {
        ['actConfirmSoulBlast-btn', 'actBack-shootout-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        if (this._actinDudeSelectedId) {
            this.bga.statusBar.addActionButton(_('Confirm'), () => this.onConfirmSoulBlast(), {
                id: 'actConfirmSoulBlast-btn',
            });
        }
        this.bga.statusBar.addActionButton(_('Back'), () => this.onCancelActin(), {
            id: 'actBack-shootout-btn',
            color: 'alert',
        });
    }

    refreshShootout24181JokerButtons() {
        document.querySelectorAll('[id^="actSoulBlastJoker-"]').forEach((el) => el.remove());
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
            this.bga.statusBar.addActionButton(label, () => this.onChooseSoulBlastJokerValue(v), {
                id: `actSoulBlastJoker-${v}-btn`,
            });
        }
    }

    refreshShootoutResolution24085Buttons() {
        ['actConfirmBakerAndrews-btn', 'actBack-resolution-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.statusBar.addActionButton(_('Confirm'), () => this.onConfirmBakerAndrews(), {
            id: 'actConfirmBakerAndrews-btn',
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
        ['actConfirmLawDogsBoot-btn', 'actBack-lawdogs-boot-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const selectedInfluence = typeof this.lawDogsSelectedInfluence === 'function'
            ? this.lawDogsSelectedInfluence()
            : 0;
        const targetInfluence = Number(this._lawDogsTargetInfluence || 0);
        // WHY: Keep Confirm visible; BGA `disabled` greys it out until sum(influence) > target.
        this.bga.statusBar.addActionButton(_('Confirm'), () => this.onConfirmLawDogsBoot(), {
            id: 'actConfirmLawDogsBoot-btn',
        });
        if (!(selectedInfluence > targetInfluence)) {
            document.getElementById('actConfirmLawDogsBoot-btn')?.classList.add('disabled');
        }
        this.bga.statusBar.addActionButton(_('Back'), () => this.onCancelLawDogsBoot(), {
            id: 'actBack-lawdogs-boot-btn',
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
        ['actConfirmAllieHensman-btn', 'actBack-actin-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.statusBar.addActionButton(_('Confirm'), () => this.onConfirmAllieHensman(), {
            id: 'actConfirmAllieHensman-btn',
        });
        this.bga.statusBar.addActionButton(_('Back'), () => this.onCancelActin(), {
            id: 'actBack-actin-btn',
            color: 'alert',
        });
    }

    /**
     * @param {object} args
     */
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
        this.bga.statusBar.addActionButton(grLabel, () => this.onSloaneGangGainGhostRock(), {
            id: 'actSloaneGangGainGhostRock-btn',
        });
        if (args?.canGainControl === true || args?.canGainControl === 1) {
            this.bga.statusBar.addActionButton(
                _('Gain permanent control point'),
                () => this.onSloaneGangGainControlPoint(),
                { id: 'actSloaneGangGainControlPoint-btn' }
            );
        }
    }
}
