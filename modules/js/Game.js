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
    /** DoomtownDB card scans — filename only lives on the card object (`image`). */
    static CARD_IMAGE_URL = 'https://dtdb.co/images/cards/en/';

    constructor(bga) {
        this.bga = bga;
    }

    /**
     * @param {string|null|undefined} image filename from card.image (e.g. 24009.jpg)
     * @returns {string}
     */
    getCardImageUrl(image) {
        if (!image) {
            return '';
        }
        // Local theme assets (img/...) keep g_gamethemeurl; everything else is DTDB.
        if (String(image).startsWith('img/')) {
            return (typeof g_gamethemeurl !== 'undefined' ? g_gamethemeurl : '') + image;
        }
        return Game.CARD_IMAGE_URL + image;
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
                        <span class="street-home-tag">${_('Home')}</span>
                    </div>
                    <div class="street-row">
                        <div id="street-left-${playerId}" class="street-deeds street-deeds-left" aria-label="${_('Deeds')}"></div>
                        <div id="street-home-${playerId}" class="street-home" data-location="Home-${playerId}"></div>
                        <div id="street-right-${playerId}" class="street-deeds street-deeds-right" aria-label="${_('Deeds')}"></div>
                    </div>
                </div>`
            );
        });
    }

    /**
     * Current player last (closest to hand); otherwise table seat order.
     *
     * @param {object} gamedatas
     * @returns {string[]}
     */
    getStreetPlayerOrder(gamedatas) {
        const ids = (gamedatas.playerorder || Object.keys(gamedatas.players)).map(String);
        const currentId = String(this.bga.players.getCurrentPlayerId());
        if (!ids.includes(currentId) || this.bga.players.isCurrentPlayerSpectator()) {
            return ids;
        }
        return [...ids.filter((id) => id !== currentId), currentId];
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
     * @param {object} card
     */
    placeOutfitOnStreet(card) {
        const playerId = card.ownerId || card.controllerId;
        if (!playerId) {
            return;
        }

        const home = document.getElementById('street-home-' + playerId);
        if (!home) {
            return;
        }

        const existing = document.getElementById('card-' + card.id);
        if (existing) {
            existing.remove();
        }

        home.insertAdjacentHTML('beforeend', this.createCardHtml(card));
    }

    /**
     * In-play card face. Art URL = common root + card.image filename.
     *
     * @param {object} card
     * @returns {string}
     */
    createCardHtml(card) {
        const title = _(card.title || '');
        const gang = card.gang ? _(card.gang) : '';
        const imageUrl = this.getCardImageUrl(card.image);
        const faceStyle = imageUrl ? ` style="background-image:url('${imageUrl}')"` : '';
        const gangClass = card.gangCode ? ' dt-card-gang-' + card.gangCode : '';

        return `<div id="card-${card.id}" class="dt-card dt-card-${card.type || 'unknown'}${gangClass}" data-card-id="${card.id}" data-code="${card.code || ''}" title="${this.escapeAttr(title)}">
            <div class="dt-card-face"${faceStyle}>
                <div class="dt-card-fallback">
                    <span class="dt-card-fallback-gang">${this.escapeHtml(gang)}</span>
                    <span class="dt-card-fallback-title">${this.escapeHtml(title)}</span>
                </div>
            </div>
        </div>`;
    }

    /**
     * @param {string} text
     * @returns {string}
     */
    escapeHtml(text) {
        return String(text)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    /**
     * @param {string} text
     * @returns {string}
     */
    escapeAttr(text) {
        return this.escapeHtml(text).replace(/'/g, '&#39;');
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
            this.placeOutfitOnStreet(args.outfit);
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
