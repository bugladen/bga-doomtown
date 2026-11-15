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
 * doomtown user interface
 *
 */

export class Game {
    constructor(bga) {
        this.bga = bga;
    }

    /**
     * @param {object} gamedatas
     */
    setup(gamedatas) {
        console.log('Starting game setup', gamedatas);

        this.gamedatas = gamedatas;

        this.bga.gameArea.getElement().insertAdjacentHTML(
            'beforeend',
            `<div id="doomtown-table" class="doomtown-table">
                <div id="town-square" class="town-square">
                    <div class="town-brand">Doomtown</div>
                    <div class="town-tagline">Weird West · Ghost Rock · Shootouts</div>
                </div>

                <div id="deck-picker" class="deck-picker" style="display: none;">
                    <div class="deck-picker-title" id="deck-picker-title"></div>
                    <div class="deck-picker-buttons">
                        <button type="button" id="outfit-law_dogs" class="outfit-button outfit-law-dogs" data-outfit="law_dogs">
                            <span class="outfit-button-name"></span>
                            <span class="outfit-button-flavor">Badge, grit, and a loaded scattergun</span>
                        </button>
                        <button type="button" id="outfit-outlaws" class="outfit-button outfit-outlaws" data-outfit="outlaws">
                            <span class="outfit-button-name"></span>
                            <span class="outfit-button-flavor">Dust, blood, and stolen ghost rock</span>
                        </button>
                    </div>
                </div>

                <div id="player-streets" class="player-streets"></div>
            </div>`
        );

        const lawDogsBtn = document.getElementById('outfit-law_dogs');
        const outlawsBtn = document.getElementById('outfit-outlaws');

        if (lawDogsBtn) {
            lawDogsBtn.querySelector('.outfit-button-name').textContent = _('Law Dogs');
            lawDogsBtn.addEventListener('click', () => this.onChooseOutfit('law_dogs'));
        }
        if (outlawsBtn) {
            outlawsBtn.querySelector('.outfit-button-name').textContent = _('Outlaws');
            outlawsBtn.addEventListener('click', () => this.onChooseOutfit('outlaws'));
        }

        document.getElementById('deck-picker-title').textContent = _('Choose your outfit');

        this.setupNotifications();
        console.log('Ending game setup');
    }

    ///////////////////////////////////////////////////
    //// Game & client states

    /**
     * @param {string} stateName
     * @param {{ args?: object } | null} args
     */
    onEnteringState(stateName, args) {
        console.log('Entering state: ' + stateName, args);

        switch (stateName) {
            case 'deckPicker':
                this.showDeckPicker(args?.args || {});
                break;
        }
    }

    /**
     * @param {string} stateName
     */
    onLeavingState(stateName) {
        console.log('Leaving state: ' + stateName);

        switch (stateName) {
            case 'deckPicker':
                this.hideDeckPicker();
                break;
        }
    }

    /**
     * @param {string} stateName
     * @param {object | null} args
     */
    onUpdateActionButtons(stateName, args) {
        console.log('onUpdateActionButtons: ' + stateName, args);

        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }

        switch (stateName) {
            case 'deckPicker':
                this.refreshOutfitButtons(args || {});
                (args?.availableOutfits || []).forEach((outfit) => {
                    this.bga.statusBar.addActionButton(_(outfit.name), () => this.onChooseOutfit(outfit.id), {
                        id: 'actChooseOutfit-' + outfit.id + '-btn',
                    });
                });
                break;
        }
    }

    ///////////////////////////////////////////////////
    //// Utility methods

    /**
     * @param {object} args
     */
    showDeckPicker(args) {
        const panel = document.getElementById('deck-picker');
        if (panel) {
            panel.style.display = 'block';
        }
        this.refreshOutfitButtons(args);
    }

    hideDeckPicker() {
        const panel = document.getElementById('deck-picker');
        if (panel) {
            panel.style.display = 'none';
        }
    }

    /**
     * @param {object} args
     */
    refreshOutfitButtons(args) {
        const availableIds = (args.availableOutfits || []).map((o) => o.id);
        const isActive = this.bga.players.isCurrentPlayerActive();

        ['law_dogs', 'outlaws'].forEach((outfitId) => {
            const btn = document.getElementById('outfit-' + outfitId);
            if (!btn) {
                return;
            }
            const canPick = isActive && availableIds.indexOf(outfitId) !== -1;
            btn.disabled = !canPick;
        });
    }

    ///////////////////////////////////////////////////
    //// Player's action

    /**
     * @param {string} outfitId
     */
    onChooseOutfit(outfitId) {
        this.bga.actions.performAction('actChooseOutfit', {
            outfitId: outfitId,
        });
    }

    ///////////////////////////////////////////////////
    //// Reaction to cometD notifications

    setupNotifications() {
        console.log('notifications subscriptions setup');
        this.bga.notifications.setupPromiseNotifications();
    }

    /**
     * @param {object} args
     */
    notif_outfitChosen(args) {
        console.log('notif_outfitChosen', args);

        if (this.gamedatas.players[args.player_id]) {
            this.gamedatas.players[args.player_id].outfit = args.outfit_id;
        }

        const btn = document.getElementById('outfit-' + args.outfit_id);
        if (btn) {
            btn.disabled = true;
        }
    }
}
