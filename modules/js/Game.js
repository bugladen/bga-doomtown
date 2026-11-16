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

/** @type {typeof globalThis.BgaAnimations} */
const BgaAnimations = await globalThis.importEsmLib('bga-animations', '1.x');
/** @type {typeof globalThis.BgaCards} */
const BgaCards = await globalThis.importEsmLib('bga-cards', '1.x');

import { Tippy } from './Tippy.js';
import { Utilities } from './Utilities.js';
import { Notifications } from './Notifications.js';

// 7s5s pattern: studio host or #debug hash enables console logging helpers.
window.isDebug =
    window.location.host === 'studio.boardgamearena.com' ||
    window.location.hash.indexOf('debug') > -1;
window.debug = window.isDebug
    ? console.info.bind(window.console)
    : function () {};

export class Game extends Notifications {
    constructor(bga) {
        super();
        this.bga = bga;
        this.tippy = new Tippy();
        /** @type {Object.<string|number, object>} */
        this.cardProperties = {};
        /** @type {number} */
        this.startingChoiceAvailableGhostRock = 0;
        /** @type {Promise<void> | null} */
        this._startingHandMutation = null;
    }

    /**
     * @param {object} gamedatas
     */
    setup(gamedatas) {

        this.gamedatas = gamedatas;

        this.bga.gameArea.getElement().insertAdjacentHTML(
            'beforeend',
            `<div id="doomtown-table" class="doomtown-table">
                <div id="town-square" class="town-square" data-location="Town Square">
                    <div class="town-square-header">
                        <div id="day-indicator" class="day-indicator" title="${_('Day')}" aria-label="${_('Day')}">0</div>
                        <div id="day-phase" class="day-phase" title="${_('Phase')}"></div>
                        <div class="location-label">${_('Town Square')}</div>
                    </div>
                    <div id="town-square-cards" class="town-square-cards"></div>
                </div>

                <div id="deck-picker" class="deck-picker" style="display: none;">
                    <div class="deck-picker-title" id="deck-picker-title"></div>
                    <div class="deck-picker-buttons" id="deck-picker-buttons"></div>
                </div>

                <div id="starting-hand-placeholder" class="starting-hand-placeholder" style="display: none;">
                    <div id="starting-hand-wrapper" class="starting-hand-wrapper starting-hand-not-floating">
                        <div id="starting-hand-container" class="starting-hand-container">
                            <div id="starting-hand" class="starting-hand"></div>
                        </div>
                    </div>
                </div>

                <div id="player-streets" class="player-streets"></div>
            </div>`
        );

        document.getElementById('deck-picker-title').textContent = _('Choose your starter deck');

        this.tippy.init();
        this.setupCardManager();
        this.setupStreets(gamedatas);
        this.setupOutfitCards(gamedatas);
        this.setupStreetCards(gamedatas);
        this.setupPlayerBoards(gamedatas);
        this.updateDayPhaseDisplay(gamedatas.day, gamedatas.phase);
        this.setupNotifications();

        // Refresh after setup draw (or mid-game): reuse the same HandStock UI.
        const hand = this.asCardList(gamedatas.hand);
        if (hand.length > 0) {
            void this.showPlayHand(hand);
        }
    }

    /**
     * bga-cards manager + HandStock/LineStock (7s5s faction-hand pattern).
     * cardWidth/cardHeight are required on the Manager.
     * HandStock.cardOverlap is a *percent of card width* (number), not a CSS length.
     */
    setupCardManager() {
        this.animationManager = new BgaAnimations.Manager({
            animationsActive: () => this.bga.gameui.bgaAnimationsActive(),
        });

        // ESM bga-cards requires AnimationManager — never pass undefined (throws).
        this.cardsManager = new BgaCards.Manager({
            animationManager: this.animationManager,
            type: 'dt-hand-card',
            getId: (card) => card.id,
            // Match 7s5s floating hand (wholeCard 72×98 at 1.5x → 108×147).
            cardWidth: 108,
            cardHeight: 147,
            isCardVisible: () => true,
            setupFrontDiv: (card, div) => {
                this.setupHandCardFront(card, div);
            },
            // Do not use outlineSize: 0 — the lib treats 0 as falsy and falls back to
            // the default 5px outline. Transparent + size 1 disables the ring; CSS
            // box-shadow on .bga-cards_selected-card is the real selection cue.
            selectedCardStyle: {
                outlineColor: 'transparent',
                outlineSize: 1,
            },
            selectableCardStyle: {
                outlineColor: 'transparent',
                outlineSize: 1,
            },
        });

        // Match 7s5s HandStock cardOverlap: '40px' on 108px cards → ~37%.
        // WHY lazy: constructing HandStock while #starting-hand-placeholder is
        // display:none makes live addCards fail; refresh "works" after layout exists.
        this.startingHandOverlapPct = 37;
        this.startingHand = null;
        this.startingHandIsMobile = this.isStartingHandMobile();

        window.addEventListener(
            'resize',
            () => {
                void this.swapStartingHandStockIfNeeded();
                this.updateStartingHandFloating();
            },
            { passive: true }
        );
    }

    /**
     * Same breakpoint as 7s5s faction hand: portrait ≤768px or short landscape.
     *
     * @returns {boolean}
     */
    isStartingHandMobile() {
        return (
            window.innerWidth <= 768 ||
            (window.innerHeight <= 500 && window.innerWidth > window.innerHeight)
        );
    }

    /**
     * Desktop: fan HandStock. Mobile: flat LineStock (7s5s createFactionHandStock).
     *
     * @returns {object}
     */
    createStartingHandStock() {
        const handEl = document.getElementById('starting-hand');
        const sort = (a, b) => {
            // Deeds after dudes, then by id.
            const weightA = a.type === 'deed' ? 2 : 1;
            const weightB = b.type === 'deed' ? 2 : 1;
            if (weightA !== weightB) {
                return weightA - weightB;
            }
            return Number(a.id) - Number(b.id);
        };

        let stock;
        if (this.isStartingHandMobile()) {
            // Single row + CSS overflow-x scroll (no fan, no wrap).
            stock = new BgaCards.LineStock(this.cardsManager, handEl, {
                center: false,
                sort,
            });
        } else {
            // cardOverlap = % of card width covered by the next card (default 25).
            // 7s5s uses pixel '40px' on the older API; 1.x wants a number percent.
            const overlapPct = this.startingHandOverlapPct || 37;
            stock = new BgaCards.HandStock(this.cardsManager, handEl, {
                cardOverlap: overlapPct,
                fanShaped: true,
                floatZIndex: 200,
                sort,
            });
        }

        stock.onSelectionChange = () => {
            this.updateStartingDudesTitle();
        };
        return stock;
    }

    /**
     * @param {number} cardCount
     * @returns {number} HandStock cardOverlap percent (higher = denser)
     */
    overlapPercentForCount(cardCount) {
        // Base 37 ≈ 7s5s' 40px overlap on 108px cards; tighten only for huge pools.
        if (cardCount >= 24) {
            return 48;
        }
        if (cardCount >= 18) {
            return 42;
        }
        return 37;
    }

    /**
     * Desktop: pin the hand to the bottom of the viewport (7s5s floating hand).
     * Mobile: keep it parked in document flow.
     */
    updateStartingHandFloating() {
        const placeholder = document.getElementById('starting-hand-placeholder');
        const wrapper = document.getElementById('starting-hand-wrapper');
        if (!placeholder || !wrapper) {
            return;
        }

        const visible = placeholder.style.display !== 'none';
        if (!visible || this.isStartingHandMobile()) {
            wrapper.classList.add('starting-hand-not-floating');
            placeholder.classList.remove('starting-hand-placeholder-floating');
            return;
        }

        wrapper.classList.remove('starting-hand-not-floating');
        placeholder.classList.add('starting-hand-placeholder-floating');
    }

    /**
     * Swap HandStock ↔ LineStock when the viewport crosses the mobile breakpoint.
     * Sibling-container approach from 7s5s so card divs are moved, not recreated.
     *
     * @returns {Promise<void>}
     */
    async swapStartingHandStockIfNeeded() {
        const wantsMobile = this.isStartingHandMobile();
        if (wantsMobile === this.startingHandIsMobile) {
            return;
        }
        if (!this.startingHand || !this.cardsManager) {
            return;
        }

        await this.queueStartingHandMutation(async () => {
            if (wantsMobile === this.startingHandIsMobile) {
                return;
            }

            const cards = this.startingHand.getCards() || [];
            const selectionMode = this.bga.players.isCurrentPlayerActive()
                ? 'multiple'
                : 'none';
            const oldStock = this.startingHand;
            const oldEl = document.getElementById('starting-hand');
            if (!oldEl || !oldEl.parentNode) {
                return;
            }

            const freshEl = oldEl.cloneNode(false);
            freshEl.className = oldEl.className;
            oldEl.id = 'starting-hand-pre-swap';
            freshEl.id = 'starting-hand';
            oldEl.parentNode.insertBefore(freshEl, oldEl);
            oldEl.style.display = 'none';

            this.startingHand = this.createStartingHandStock();
            this.startingHandIsMobile = wantsMobile;

            if (cards.length) {
                await this.startingHand.addCards(cards);
            }
            this.startingHand.setSelectionMode(selectionMode);
            this.adjustStartingHandOverlap(cards.length);

            if (oldEl.parentNode) {
                oldEl.parentNode.removeChild(oldEl);
            }
            if (typeof this.cardsManager.removeStock === 'function') {
                this.cardsManager.removeStock(oldStock);
            }
        });
    }

    /**
     * Desktop HandStock: raise overlap % with card count (rebuild stock — settings
     * are applied at construction). Mobile LineStock: --card-overlap CSS margin.
     *
     * @param {number} cardCount
     * @param {object[] | null} cardsOverride pass the cards to re-add; do not rely on
     *   getCards() right after addCards — it can still be empty and wipe the hand.
     * @returns {Promise<void>}
     */
    async adjustStartingHandOverlap(cardCount, cardsOverride = null) {
        const handEl = document.getElementById('starting-hand');
        if (!handEl || !this.startingHand) {
            return;
        }

        if (this.isStartingHandMobile()) {
            // Mobile is a spaced line with horizontal scroll — no overlap packing.
            handEl.style.removeProperty('--card-overlap');
            return;
        }

        handEl.style.removeProperty('--card-overlap');

        const overlapPct = this.overlapPercentForCount(cardCount);
        if (overlapPct === this.startingHandOverlapPct) {
            return;
        }

        const cards =
            cardsOverride !== null && cardsOverride !== undefined
                ? cardsOverride
                : this.startingHand.getCards() || [];

        // WHY: right after addCards, getCards() can still be []. Rebuilding then
        // creates an empty HandStock and the live transition looks like "no hand".
        if (cardCount > 0 && cards.length === 0) {
            this.startingHandOverlapPct = overlapPct;
            return;
        }

        // Rebuild HandStock with the denser percent (constructor-only setting).
        this.startingHandOverlapPct = overlapPct;
        const selectionMode = this.bga.players.isCurrentPlayerActive()
            ? 'multiple'
            : 'none';
        const oldStock = this.startingHand;
        const oldEl = handEl;
        if (!oldEl.parentNode) {
            return;
        }

        const freshEl = oldEl.cloneNode(false);
        freshEl.className = oldEl.className;
        oldEl.id = 'starting-hand-pre-overlap';
        freshEl.id = 'starting-hand';
        oldEl.parentNode.insertBefore(freshEl, oldEl);
        oldEl.style.display = 'none';

        this.startingHand = this.createStartingHandStock();
        if (cards.length) {
            await this.startingHand.addCards(cards);
        }
        this.startingHand.setSelectionMode(selectionMode);

        if (oldEl.parentNode) {
            oldEl.parentNode.removeChild(oldEl);
        }
        if (typeof this.cardsManager.removeStock === 'function') {
            this.cardsManager.removeStock(oldStock);
        }
    }

    /**
     * @param {object} card
     * @param {HTMLElement} div front face from bga-cards
     */
    setupHandCardFront(card, div) {
        const imageUrl = this.getCardImageUrl(card.image);
        div.classList.add('dt-hand-card-front');
        if (imageUrl) {
            div.style.backgroundImage = `url('${imageUrl}')`;
        }
        div.dataset.cardId = String(card.id);
        div.dataset.code = card.code || '';
        this.cardProperties[card.id] = card;

        // Keep bga-cards' id (`{type}-{id}-front`). Renaming it makes
        // getCardSideElementsFromCardElement return null sides, and HandStock
        // unselectCard then crashes on cardSideDiv.classList during addCard.
        //
        // Tippy on the card root (not the front face): selection toggles classes
        // on the face, and the outer card is the hover/hit target in the fan.
        // Attach synchronously — createCardElement only mounts on document.body
        // during setupFrontDiv; after removeChild, getElementById misses.
        const cardEl = div.closest('.bga-cards_card');
        const tippyId = cardEl?.id || div.id;
        this.createTooltipForCard(card, tippyId, Utilities.STOCK_CARD_TOOLTIP_DELAY);
    }

    /**
     * One street row per player under Town Square. Outfit sits in the middle;
     * deed slots grow left and right (DT2e street layout).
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
                        <div id="street-outfit-${playerId}" class="street-outfit" data-location="Home-${playerId}" aria-label="${_('Outfit')}"></div>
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
     * Place outfits / starting dudes already at the Outfit (page refresh).
     * Outfits first so the location stack anchor exists before occupants.
     *
     * @param {object} gamedatas
     */
    setupOutfitCards(gamedatas) {
        const homeCards = gamedatas.homeCards || [];
        homeCards.forEach((card) => {
            if (card?.type === 'outfit') {
                this.placeOutfitOnStreet(card);
            }
        });
        homeCards.forEach((card) => {
            if (card?.type === 'dude') {
                this.placeDudeOnOutfit(card);
            }
        });
    }

    /**
     * @param {object} gamedatas
     */
    setupStreetCards(gamedatas) {
        (gamedatas.streetCards || []).forEach((card) => {
            this.placeDeedOnStreet(card, card.streetSide || 'left');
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
     * Town Square day/phase chrome (globals mirrored in gamedatas).
     *
     * @param {number|string|null|undefined} day
     * @param {string|null|undefined} phase
     */
    updateDayPhaseDisplay(day, phase) {
        const dayValue = day === undefined || day === null ? 0 : Number(day);
        const phaseKey =
            phase === undefined || phase === null || phase === ''
                ? 'Selecting Starting Gang'
                : String(phase);
        // Literals for BGA i18n extraction; unknown phases fall back to raw text.
        let phaseName;
        switch (phaseKey) {
            case "Gamblin'":
                phaseName = _("Gamblin'");
                break;
            case 'Selecting Starting Gang':
                phaseName = _('Selecting Starting Gang');
                break;
            default:
                phaseName = phaseKey;
                break;
        }

        const dayEl = document.getElementById('day-indicator');
        if (dayEl) {
            dayEl.textContent = String(dayValue);
        }
        const phaseEl = document.getElementById('day-phase');
        if (phaseEl) {
            phaseEl.textContent = phaseName;
        }

        this.gamedatas.day = dayValue;
        this.gamedatas.phase = phaseKey;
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
        switch (stateName) {
            case 'deckPicker':
                this.showDeckPicker(args?.args || {});
                break;
            case 'chooseStartingDudes':
                void this.showStartingHand(args?.args || {});
                break;
        }
    }

    /**
     * @param {string} stateName
     */
    onLeavingState(stateName) {
        switch (stateName) {
            case 'deckPicker':
                this.hideDeckPicker();
                break;
            case 'chooseStartingDudes':
                void this.hideStartingHand();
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
            case 'chooseStartingDudes':
                // Multi-active: private args are reliable here. Always try mount;
                // populateStartingHand ignores empty/stale overwrites.
                void this.showStartingHand(args || {});
                this.updateStartingDudesTitle();
                this.bga.statusBar.addActionButton(_('Confirm starting gang'), () => this.onConfirmStartingDudes(), {
                    id: 'actChooseStartingDudes-btn',
                });
                break;
            case 'chooseCoreDeedSide':
                this.bga.statusBar.addActionButton(_('Left of Outfit'), () => this.onChooseCoreDeedSide('left'), {
                    id: 'actChooseCoreDeedSide-left-btn',
                });
                this.bga.statusBar.addActionButton(_('Right of Outfit'), () => this.onChooseCoreDeedSide('right'), {
                    id: 'actChooseCoreDeedSide-right-btn',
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
        this.setBoardLocationsVisible(false);
        this.renderDeckButtons(args);
    }

    hideDeckPicker() {
        const panel = document.getElementById('deck-picker');
        if (panel) {
            panel.style.display = 'none';
        }
        this.setBoardLocationsVisible(true);
    }

    /**
     * Town Square and player streets are empty during deck pick — hide the
     * empty board chrome so the picker is the focus.
     *
     * @param {boolean} visible
     */
    setBoardLocationsVisible(visible) {
        const display = visible ? '' : 'none';
        const townSquare = document.getElementById('town-square');
        if (townSquare) {
            townSquare.style.display = display;
        }
        const streets = document.getElementById('player-streets');
        if (streets) {
            streets.style.display = display;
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
    //// Starting dudes (from the deck this player chose)

    /**
     * Serialize HandStock mutations — removeCards/addCards are async; overlapping
     * calls leave DOM nodes that the manager no longer associates with a stock.
     *
     * @param {() => Promise<void>} fn
     * @returns {Promise<void>}
     */
    queueStartingHandMutation(fn) {
        const previous = this._startingHandMutation || Promise.resolve();
        const next = previous.catch(() => {}).then(fn);
        this._startingHandMutation = next;
        return next;
    }

    /**
     * Hearts/BGA often deliver hands as id→card maps; HandStock needs an array.
     *
     * @param {unknown} hand
     * @returns {object[]}
     */
    asCardList(hand) {
        if (!hand) {
            return [];
        }
        if (Array.isArray(hand)) {
            return hand.filter(Boolean);
        }
        if (typeof hand === 'object') {
            return Object.values(hand).filter(Boolean);
        }
        return [];
    }

    /**
     * Resolve private/public starting-dude args for the viewing player.
     * BGA may leave hand under args.hand (merged), args._private.hand, or
     * args._private[playerId].hand depending on merge settings.
     *
     * @param {object} args
     * @returns {{ hand: object[], availableGhostRock: number|undefined }}
     */
    resolveStartingHandArgs(args) {
        const playerId = this.bga.players.getCurrentPlayerId();
        const buckets = [
            args,
            args?._private?.[playerId],
            args?._private?.[String(playerId)],
            args?._private,
            this.gamedatas,
        ];

        let hand = [];
        let availableGhostRock;
        for (const bucket of buckets) {
            if (!bucket || typeof bucket !== 'object') {
                continue;
            }
            if (hand.length === 0) {
                const list = this.asCardList(bucket.hand);
                if (list.length > 0) {
                    hand = list;
                }
            }
            if (
                availableGhostRock === undefined &&
                bucket.availableGhostRock !== undefined &&
                bucket.availableGhostRock !== null
            ) {
                availableGhostRock = bucket.availableGhostRock;
            }
        }

        return { hand, availableGhostRock };
    }

    /**
     * Build HandStock only after the placeholder is visible (layout metrics ready).
     *
     * @returns {Promise<void>}
     */
    ensureStartingHandStock() {
        return this.queueStartingHandMutation(async () => {
            if (this.startingHand) {
                return;
            }
            this.startingHandIsMobile = this.isStartingHandMobile();
            this.startingHand = this.createStartingHandStock();
            this.startingHand.setSelectionMode('none');
        });
    }

    /**
     * @param {object} args
     * @returns {Promise<void>}
     */
    async showStartingHand(args) {
        // Coalesce concurrent notif + onEnteringState + onUpdateActionButtons.
        this._pendingStartingHandArgs = args || {};
        if (this._showingStartingHand) {
            return;
        }
        this._showingStartingHand = true;
        try {
            while (this._pendingStartingHandArgs) {
                const nextArgs = this._pendingStartingHandArgs;
                this._pendingStartingHandArgs = null;
                await this.showStartingHandOnce(nextArgs);
            }
        } finally {
            this._showingStartingHand = false;
        }
    }

    /**
     * @param {object} args
     * @returns {Promise<void>}
     */
    async showStartingHandOnce(args) {
        const placeholder = document.getElementById('starting-hand-placeholder');
        if (placeholder) {
            placeholder.style.display = 'block';
        }
        this.updateStartingHandFloating();
        await new Promise((resolve) => requestAnimationFrame(resolve));

        const resolved = this.resolveStartingHandArgs(args || {});
        this.startingChoiceAvailableGhostRock = Number(
            resolved.availableGhostRock ??
                this.gamedatas.players[this.bga.players.getCurrentPlayerId()]
                    ?.available_ghost_rock ??
                0
        );

        // Fixed 7s-matched overlap — avoid remount-after-addCards (deleted-* id crash).
        this.startingHandOverlapPct = 37;
        await this.ensureStartingHandStock();
        await this.populateStartingHand(resolved.hand);

        const selectionMode =
            args?.selectionMode ??
            (this.bga.players.isCurrentPlayerActive() ? 'multiple' : 'none');
        if (this.startingHand) {
            this.startingHand.setSelectionMode(selectionMode);
        }
        if (args?.updateStartingDudesTitle !== false) {
            this.updateStartingDudesTitle();
        }
    }

    /**
     * Reuse the starting-gang HandStock for the private play hand (no multi-select).
     *
     * @param {object[]|object} handOrArgs
     * @returns {Promise<void>}
     */
    showPlayHand(handOrArgs) {
        const hand = Array.isArray(handOrArgs)
            ? handOrArgs
            : this.asCardList(handOrArgs?.hand);
        this.gamedatas.hand = hand;
        return this.showStartingHand({
            hand,
            selectionMode: 'none',
            updateStartingDudesTitle: false,
        });
    }

    /**
     * @returns {Promise<void>}
     */
    async hideStartingHand() {
        if (this.startingHand) {
            this.startingHand.setSelectionMode('none');
            await this.clearStartingHandStock();
        }
        const placeholder = document.getElementById('starting-hand-placeholder');
        if (placeholder) {
            placeholder.style.display = 'none';
            placeholder.classList.remove('starting-hand-placeholder-floating');
        }
        const wrapper = document.getElementById('starting-hand-wrapper');
        if (wrapper) {
            wrapper.classList.add('starting-hand-not-floating');
        }
    }

    /**
     * @returns {Promise<void>}
     */
    clearStartingHandStock() {
        return this.queueStartingHandMutation(async () => {
            if (!this.startingHand) {
                return;
            }
            const current = this.startingHand.getCards() || [];
            if (current.length) {
                await this.startingHand.removeCards(current);
            }
            // Drop the stock so the next show starts clean (no deleted-* orphans).
            const oldStock = this.startingHand;
            this.startingHand = null;
            if (oldStock && typeof this.cardsManager.removeStock === 'function') {
                this.cardsManager.removeStock(oldStock);
            }
            const handEl = document.getElementById('starting-hand');
            if (handEl) {
                handEl.innerHTML = '';
            }
        });
    }

    /**
     * @param {object[]} cards
     * @returns {Promise<void>}
     */
    populateStartingHand(cards) {
        return this.queueStartingHandMutation(async () => {
            if (!this.startingHand) {
                return;
            }

            let wanted = this.asCardList(cards);
            if (wanted.length === 0) {
                wanted = this.asCardList(this.gamedatas?.hand);
            }
            if (wanted.length === 0) {
                return;
            }

            const current = this.startingHand.getCards() || [];
            const currentIds = current
                .map((card) => String(card.id))
                .sort()
                .join(',');
            const wantedIds = wanted
                .map((card) => String(card.id))
                .sort()
                .join(',');

            if (currentIds === wantedIds) {
                wanted.forEach((card) => {
                    this.cardProperties[card.id] = card;
                });
                this.gamedatas.hand = wanted;
                return;
            }

            // Already mounted — skip replace (remove→re-add orphans deleted-* ids).
            if (current.length > 0) {
                return;
            }

            wanted.forEach((card) => {
                this.cardProperties[card.id] = card;
            });
            this.startingHand.setSelectionMode('none');
            await this.startingHand.addCards(wanted);
            this.gamedatas.hand = wanted;
        });
    }

    updateStartingDudesTitle() {
        if (!this.startingHand || !this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const selected = this.startingHand.getSelection() || [];
        const spent = selected.reduce((sum, card) => sum + Number(card.cost || 0), 0);
        const available = this.startingChoiceAvailableGhostRock;
        this.bga.statusBar.setTitle(
            _('Choose starting dudes spending (${spent}/${available} Ghost Rock)')
                .replace('${spent}', String(spent))
                .replace('${available}', String(available))
        );
    }

    onConfirmStartingDudes() {
        const selected = this.startingHand?.getSelection() || [];
        const cardIds = selected.map((card) => card.id).join(',');
        this.bga.actions.performAction('actChooseStartingDudes', {
            card_ids: cardIds,
        });
    }

    /**
     * @param {'left'|'right'} side
     */
    onChooseCoreDeedSide(side) {
        this.bga.actions.performAction('actChooseCoreDeedSide', {
            side,
        });
    }
}
