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
                    <div class="deck-picker-buttons" id="deck-picker-buttons"></div>
                </div>

                <div id="player-streets" class="player-streets"></div>
            </div>`
        );

        document.getElementById('deck-picker-title').textContent = _('Choose your starter deck');

        this.setupPlayerBoards(gamedatas);
        this.setupNotifications();
        console.log('Ending game setup');
    }

    /**
     * Fill each BGA player-panel game-specific-content slot (7s5s / Studio pattern).
     *
     * @param {object} gamedatas
     */
    setupPlayerBoards(gamedatas) {
        for (const playerId in gamedatas.players) {
            const panel = this.bga.playerPanels.getElement(Number(playerId));
            if (!panel) {
                continue;
            }
            const player = gamedatas.players[playerId];
            const control = Number(player.control ?? 0);
            const influence = Number(player.influence ?? 0);
            panel.insertAdjacentHTML(
                'beforeend',
                `<div id="player-board-${playerId}" class="dt-player-board">
                    <div id="control-${playerId}" class="control-counter" title="${_('Control')}" aria-label="${_('Control')}">${control}</div>
                    <div id="influence-${playerId}" class="influence-counter" title="${_('Influence')}" aria-label="${_('Influence')}">${influence}</div>
                    <div id="dealer-chip-${playerId}" class="dealer-chip dealer-chip-hidden" title="${_('Dealer')}" aria-label="${_('Dealer')}"></div>
                </div>`
            );
        }
        this.updateDealerChip(gamedatas.dealer);
    }

    /**
     * @param {number|string} playerId
     * @param {number} control
     * @param {number} influence
     */
    updateControlInfluence(playerId, control, influence) {
        const controlEl = document.getElementById('control-' + playerId);
        const influenceEl = document.getElementById('influence-' + playerId);
        if (controlEl) {
            controlEl.textContent = String(control);
        }
        if (influenceEl) {
            influenceEl.textContent = String(influence);
        }
        if (this.gamedatas.players[playerId]) {
            this.gamedatas.players[playerId].control = control;
            this.gamedatas.players[playerId].influence = influence;
        }
    }

    /**
     * Show dealer.png on the current Dealer's player panel; hide elsewhere.
     *
     * @param {number|string|null|undefined} dealerId
     */
    updateDealerChip(dealerId) {
        document.querySelectorAll('.dealer-chip').forEach((el) => {
            el.classList.add('dealer-chip-hidden');
        });

        const id = Number(dealerId);
        if (!id) {
            return;
        }

        const chip = document.getElementById('dealer-chip-' + id);
        if (chip) {
            chip.classList.remove('dealer-chip-hidden');
        }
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
     * Multi-active clients often only get this after another player acts — rebuild
     * picker availability here (same pattern as 7s5s pickDecks).
     *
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
                this.showDeckPicker(args || {});
                (args?.availableDecks || []).forEach((deck) => {
                    this.bga.statusBar.addActionButton(_(deck.gang), () => this.onPickDeck(deck.id), {
                        id: 'actPickDeck-' + deck.id + '-btn',
                    });
                });
                break;
        }
    }

    ///////////////////////////////////////////////////
    //// Utility methods

    /**
     * @param {string} gang
     * @returns {string}
     */
    gangCssClass(gang) {
        const slug = String(gang || '')
            .toLowerCase()
            .replace(/[^a-z0-9]+/g, '-')
            .replace(/^-|-$/g, '');
        return 'deck-' + slug;
    }

    /**
     * @param {string} gang
     * @returns {string}
     */
    gangFlavor(gang) {
        switch (gang) {
            case 'Law Dogs':
                return _('Badge, grit, and a loaded scattergun');
            case 'Outlaws':
                return _('Dust, blood, and stolen ghost rock');
            default:
                return '';
        }
    }

    /**
     * @param {object} args
     */
    showDeckPicker(args) {
        const panel = document.getElementById('deck-picker');
        if (panel) {
            panel.style.display = 'block';
        }
        this.renderDeckButtons(args);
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
    renderDeckButtons(args) {
        const container = document.getElementById('deck-picker-buttons');
        if (!container) {
            return;
        }

        const catalog = this.gamedatas.starterDecks || [];
        const availableIds = (args.availableDecks || []).map((d) => d.id);
        const isActive = this.bga.players.isCurrentPlayerActive();

        container.innerHTML = '';

        catalog.forEach((deck) => {
            const canPick = isActive && availableIds.indexOf(deck.id) !== -1;
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.id = 'deck-' + deck.id;
            btn.className = 'deck-button ' + this.gangCssClass(deck.gang);
            btn.dataset.deckId = deck.id;
            btn.disabled = !canPick;
            btn.innerHTML =
                '<span class="deck-button-gang"></span>' +
                '<span class="deck-button-name"></span>' +
                '<span class="deck-button-flavor"></span>';
            btn.querySelector('.deck-button-gang').textContent = _(deck.gang);
            btn.querySelector('.deck-button-name').textContent = _(deck.name);
            btn.querySelector('.deck-button-flavor').textContent = this.gangFlavor(deck.gang);
            btn.addEventListener('click', () => this.onPickDeck(deck.id));
            container.appendChild(btn);
        });
    }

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

    ///////////////////////////////////////////////////
    //// Reaction to cometD notifications

    setupNotifications() {
        console.log('notifications subscriptions setup');
        this.bga.notifications.setupPromiseNotifications();
    }

    /**
     * @param {object} args
     */
    notif_deckChosen(args) {
        console.log('notif_deckChosen', args);

        if (this.gamedatas.players[args.player_id]) {
            this.gamedatas.players[args.player_id].outfit = args.outfit;
            this.gamedatas.players[args.player_id].deck_id = args.deck_id;
            this.gamedatas.players[args.player_id].gang = args.gang;
        }

        const btn = document.getElementById('deck-' + args.deck_id);
        if (btn) {
            btn.disabled = true;
        }
    }

    /**
     * Outfit placed at home during BUILD_TABLE.
     *
     * @param {object} args
     */
    notif_playOutfit(args) {
        console.log('notif_playOutfit', args);

        if (this.gamedatas.players[args.player_id]) {
            this.gamedatas.players[args.player_id].ghost_rock = args.ghost_rock;
            this.gamedatas.players[args.player_id].deckCount = args.deckCount;
            this.gamedatas.players[args.player_id].gang = args.gang;
        }

        if (args.outfit) {
            if (!this.gamedatas.homeCards) {
                this.gamedatas.homeCards = [];
            }
            this.gamedatas.homeCards.push(args.outfit);
        }
    }

    /**
     * Opening-turn Dealer from the coin toss.
     *
     * @param {object} args
     */
    notif_dealer(args) {
        console.log('notif_dealer', args);
        this.gamedatas.dealer = args.player_id;
        this.updateDealerChip(args.player_id);
    }
}
