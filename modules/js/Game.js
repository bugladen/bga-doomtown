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

import { Tippy } from './Tippy.js';
import { Utilities } from './Utilities.js';

export class Game extends Utilities {
    constructor(bga) {
        super();
        this.bga = bga;
        this.tippy = new Tippy();
        /** @type {Object.<string|number, object>} */
        this.cardProperties = {};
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
                <div id="town-square" class="town-square" data-location="Town Square">
                    <div class="location-label">${_('Town Square')}</div>
                    <div id="town-square-cards" class="town-square-cards"></div>
                </div>

                <div id="deck-picker" class="deck-picker" style="display: none;">
                    <div class="deck-picker-title" id="deck-picker-title"></div>
                    <div class="deck-picker-buttons" id="deck-picker-buttons"></div>
                </div>

                <div id="player-streets" class="player-streets"></div>
            </div>`
        );

        document.getElementById('deck-picker-title').textContent = _('Choose your starter deck');

        this.tippy.init();
        this.setupStreets(gamedatas);
        this.setupOutfitCards(gamedatas);
        this.setupPlayerBoards(gamedatas);
        this.setupNotifications();
        console.log('Ending game setup');
    }

    /**
     * One street row per player under Town Square. Outfit/home sits in the
     * middle; deed slots grow left and right (DT2e street layout).
     *
     * @param {object} gamedatas
     */
    setupStreets(gamedatas) {
        const container = document.getElementById('player-streets');
        if (!container) {
            return;
        }

        container.innerHTML = '';

        this.getStreetPlayerOrder(gamedatas).forEach((playerId) => {
            const player = this.bga.players.getPlayerById(Number(playerId)) || gamedatas.players[playerId];
            const color = player?.color || player?.player_color || '000000';
            const nameHtml = this.bga.players.getFormattedPlayerName(Number(playerId));

            container.insertAdjacentHTML(
                'beforeend',
                `<div id="player-street-${playerId}" class="player-street" data-player-id="${playerId}" style="--player-color:#${color}">
                    <div class="street-label">
                        <span class="street-player-name">${nameHtml}</span>
                        <span class="street-tag">${_('Street')}</span>
                    </div>
                    <div class="street-row">
                        <div id="street-left-${playerId}" class="street-deeds street-deeds-left" aria-label="${_('Deeds')}"></div>
                        <div id="street-home-${playerId}" class="street-home" data-location="Home-${playerId}"></div>
                        <div id="street-right-${playerId}" class="street-deeds street-deeds-right" aria-label="${_('Deeds')}"></div>
                    </div>
                    <div class="out-of-town">
                        <div class="out-of-town-label">${_('Out-of-town Deeds')}</div>
                        <div id="street-out-of-town-${playerId}" class="out-of-town-deeds" aria-label="${_('Out-of-town Deeds')}"></div>
                    </div>
                </div>`
            );
        });
    }

    /**
     * Place outfits already at home (page refresh after BUILD_TABLE).
     *
     * @param {object} gamedatas
     */
    setupOutfitCards(gamedatas) {
        (gamedatas.homeCards || []).forEach((card) => {
            if (card?.type === 'outfit') {
                this.placeOutfitOnStreet(card);
            }
        });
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
            const ghostRock = Number(
                player.available_ghost_rock ?? player.ghost_rock ?? 0
            );
            panel.insertAdjacentHTML(
                'beforeend',
                `<div id="player-board-${playerId}" class="dt-player-board">
                    <div id="control-${playerId}" class="control-counter" title="${_('Control')}" aria-label="${_('Control')}">${control}</div>
                    <div id="influence-${playerId}" class="influence-counter" title="${_('Influence')}" aria-label="${_('Influence')}">${influence}</div>
                    <div id="ghostrock-${playerId}" class="ghostrock-counter" title="${_('Ghost Rock')}" aria-label="${_('Ghost Rock')}">${ghostRock}</div>
                    <div id="dealer-chip-${playerId}" class="dealer-chip dealer-chip-hidden" title="${_('Dealer')}" aria-label="${_('Dealer')}"></div>
                </div>`
            );
        }
        this.updateDealerChip(gamedatas.dealer);
    }

    /**
     * @param {number|string} playerId
     * @param {number} ghostRock
     * @param {number} [availableGhostRock]
     */
    updateGhostRock(playerId, ghostRock, availableGhostRock) {
        const available =
            availableGhostRock !== undefined ? availableGhostRock : ghostRock;
        const el = document.getElementById('ghostrock-' + playerId);
        if (el) {
            el.textContent = String(available);
        }
        if (this.gamedatas.players[playerId]) {
            this.gamedatas.players[playerId].ghost_rock = ghostRock;
            this.gamedatas.players[playerId].available_ghost_rock = available;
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
    //// Deck picker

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
            this.gamedatas.players[args.player_id].deckCount = args.deckCount;
            this.gamedatas.players[args.player_id].gang = args.gang;
        }
        if (args.ghost_rock !== undefined) {
            this.updateGhostRock(
                args.player_id,
                args.ghost_rock,
                args.available_ghost_rock
            );
        }

        if (args.outfit) {
            if (!this.gamedatas.homeCards) {
                this.gamedatas.homeCards = [];
            }
            this.gamedatas.homeCards.push(args.outfit);
            this.placeOutfitOnStreet(args.outfit);
        }
    }

    /**
     * Starting Ghost Rock from outfit Wealth (SETUP_TABLE).
     *
     * @param {object} args
     */
    notif_ghostRock(args) {
        console.log('notif_ghostRock', args);
        this.updateGhostRock(
            args.player_id,
            args.ghost_rock,
            args.available_ghost_rock
        );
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
