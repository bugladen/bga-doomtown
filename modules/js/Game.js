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
        this.startingChoiceStash = 0;
        /** @type {Promise<void> | null} */
        this._startingHandMutation = null;
        /** @type {Promise<void> | null} */
        this._gamblingHandMutation = null;
        /** @type {object | null} */
        this.gamblingHand = null;
        /** @type {boolean} */
        this.gamblingHandIsMobile = false;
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
                        <div id="ante-pot" class="ante-pot ante-pot-hidden" title="${_('Ante')}" aria-label="${_('Ante')}">0</div>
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
                        <div id="gambling-hand-row" class="gambling-hand-row" style="display: none;">
                            <div class="gambling-hand-label">${_("Lowball")}</div>
                            <div id="gambling-hand" class="gambling-hand"></div>
                        </div>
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
        this.updateAnteDisplay(gamedatas.ante);
        // Refresh mid/post chooseStartingDudes: pile icons stay visible once shown.
        if (this.shouldShowPlayerPileIcons(gamedatas)) {
            this.showPlayerPileIcons();
        }
        this.setupNotifications();

        // Refresh after setup draw (or mid-game): reuse the same HandStock UI.
        const hand = this.asCardList(gamedatas.hand);
        if (hand.length > 0) {
            void this.showPlayHand(hand);
        }
        const gamblingHand = this.asCardList(gamedatas.gamblingHand);
        if (gamblingHand.length > 0) {
            void this.showGamblingHand(gamblingHand);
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
                void this.swapGamblingHandStockIfNeeded();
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
                        <div class="street-home">
                            <div id="street-piles-${playerId}" class="street-pile-icons street-pile-icons-hidden" aria-hidden="true">
                                <div id="${playerId}-deck-count" class="dt-home-deck-count"></div>
                                <div id="${playerId}-discard" data-player-id="${playerId}" class="dt-home-discard"></div>
                                <div id="${playerId}-boothill" data-player-id="${playerId}" class="dt-home-boothill"></div>
                            </div>
                            <div id="street-outfit-${playerId}" class="street-outfit" data-location="Home-${playerId}" aria-label="${_('Outfit')}"></div>
                        </div>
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
            const stash = Number(player.stash ?? 0);
            const bankDebt = Number(player.bank_debt ?? 0);
            const stashTitle = this.stashCounterTitle(bankDebt);
            const stashClass =
                'ghostrock-counter' +
                (bankDebt > 0 ? ' ghostrock-counter-debt' : '');
            panel.insertAdjacentHTML(
                'beforeend',
                `<div id="player-board-${playerId}" class="dt-player-board">
                    <div id="control-${playerId}" class="control-counter" title="${_('Control')}" aria-label="${_('Control')}">${control}</div>
                    <div id="influence-${playerId}" class="influence-counter" title="${_('Influence')}" aria-label="${_('Influence')}">${influence}</div>
                    <div id="ghostrock-${playerId}" class="${stashClass}" title="${this.escapeAttr(stashTitle)}" aria-label="${this.escapeAttr(stashTitle)}">${stash}</div>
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
            case 'Production':
                phaseName = _('Production');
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
     * @param {number} stash
     * @param {number} [bankDebt]
     */
    updateStash(playerId, stash, bankDebt) {
        const value = Number(stash ?? 0);
        if (this.gamedatas.players[playerId]) {
            this.gamedatas.players[playerId].stash = value;
            if (bankDebt !== undefined) {
                this.gamedatas.players[playerId].bank_debt = Number(bankDebt);
            }
        }
        const debt = Number(
            bankDebt !== undefined
                ? bankDebt
                : this.gamedatas.players[playerId]?.bank_debt ?? 0
        );
        const el = document.getElementById('ghostrock-' + playerId);
        if (el) {
            el.textContent = String(value);
            el.classList.toggle('ghostrock-counter-debt', debt > 0);
            const title = this.stashCounterTitle(debt);
            el.title = title;
            el.setAttribute('aria-label', title);
        }
    }

    /**
     * @param {number} bankDebt
     * @returns {string}
     */
    stashCounterTitle(bankDebt) {
        if (!(bankDebt > 0)) {
            return _('Stash');
        }
        const template = _('Stash (bank debt: ${debt})');
        if (typeof dojo !== 'undefined' && dojo.string?.substitute) {
            return dojo.string.substitute(template, { debt: String(bankDebt) });
        }
        return template.replace('${debt}', String(bankDebt));
    }

    /**
     * Town Square ante pot (Gamblin' pot size from globals.ANTE).
     *
     * @param {number|string|null|undefined} ante
     */
    updateAnteDisplay(ante) {
        const value = ante === undefined || ante === null ? 0 : Number(ante);
        const el = document.getElementById('ante-pot');
        if (el) {
            el.textContent = String(value);
            el.classList.toggle('ante-pot-hidden', value <= 0);
        }
        this.gamedatas.ante = value;
    }

    /**
     * Whether BGA / AnimationManager currently wants motion.
     *
     * @returns {boolean}
     */
    areAnimationsActive() {
        if (
            this.animationManager &&
            typeof this.animationManager.animationsActive === 'function'
        ) {
            return this.animationManager.animationsActive();
        }
        if (typeof this.bga?.gameui?.bgaAnimationsActive === 'function') {
            return this.bga.gameui.bgaAnimationsActive();
        }
        return true;
    }

    /**
     * Fly a Ghost Rock chip from `fromEl` to `toEl` (Web Animations).
     *
     * @param {Element} fromEl
     * @param {Element} toEl
     * @param {number|string} amount
     * @returns {Promise<void>}
     */
    async animateGhostRockFlight(fromEl, toEl, amount) {
        if (!fromEl || !toEl || !this.areAnimationsActive()) {
            return;
        }

        const fromRect = fromEl.getBoundingClientRect();
        const toRect = toEl.getBoundingClientRect();
        if (fromRect.width <= 0 || toRect.width <= 0) {
            return;
        }

        const flyer = document.createElement('div');
        flyer.className = 'ghostrock-counter ghostrock-flyer';
        flyer.textContent = String(amount);
        flyer.setAttribute('aria-hidden', 'true');
        document.body.appendChild(flyer);

        const startX = fromRect.left + fromRect.width / 2 - 15;
        const startY = fromRect.top + fromRect.height / 2 - 15.5;
        const endX = toRect.left + toRect.width / 2 - 15;
        const endY = toRect.top + toRect.height / 2 - 15.5;
        flyer.style.left = `${startX}px`;
        flyer.style.top = `${startY}px`;

        try {
            await flyer.animate(
                [
                    {
                        transform: 'translate(0, 0) scale(1)',
                        opacity: 1,
                    },
                    {
                        transform: `translate(${endX - startX}px, ${endY - startY}px) scale(1.15)`,
                        opacity: 1,
                        offset: 0.85,
                    },
                    {
                        transform: `translate(${endX - startX}px, ${endY - startY}px) scale(0.85)`,
                        opacity: 0.35,
                    },
                ],
                {
                    duration: 550,
                    easing: 'ease-in-out',
                    fill: 'forwards',
                }
            ).finished;
        } catch (e) {
            // Animation may be aborted on leave / replay — still clean up.
        }
        flyer.remove();
    }

    /**
     * Fly a Ghost Rock chip from a player panel into the Town Square ante pot.
     * Mirrors 7s5s Web Animations “pulse / fly” token style.
     *
     * @param {number|string} playerId
     * @returns {Promise<void>}
     */
    async animateGhostRockToAnte(playerId) {
        const fromEl = document.getElementById('ghostrock-' + playerId);
        const toEl = document.getElementById('ante-pot');
        if (!fromEl || !toEl) {
            return;
        }

        // Reveal pot before measuring so the destination rect is valid.
        toEl.classList.remove('ante-pot-hidden');
        await this.animateGhostRockFlight(fromEl, toEl, 1);
    }

    /**
     * Fly the Town Square ante pot into the Lowball winner's Stash.
     *
     * @param {number|string} playerId
     * @param {number|string} amount
     * @returns {Promise<void>}
     */
    async animateGhostRockFromAnte(playerId, amount) {
        const value = Number(amount);
        if (!Number.isFinite(value) || value <= 0) {
            return;
        }

        const fromEl = document.getElementById('ante-pot');
        const toEl = document.getElementById('ghostrock-' + playerId);
        if (!fromEl || !toEl) {
            return;
        }

        // WHY: pot may be display:none — unhide, stamp amount, and reflow before measure.
        fromEl.classList.remove('ante-pot-hidden');
        fromEl.textContent = String(value);
        void fromEl.offsetWidth;
        await new Promise((resolve) => requestAnimationFrame(() => resolve()));
        await this.animateGhostRockFlight(fromEl, toEl, value);
    }

    /**
     * Fly production Ghost Rock from the outfit card to Stash in the panel.
     *
     * @param {number|string} playerId
     * @param {number|string} amount
     * @param {number|string} [outfitId]
     * @returns {Promise<void>}
     */
    async animateGhostRockFromOutfit(playerId, amount, outfitId) {
        const value = Number(amount);
        if (!Number.isFinite(value) || value <= 0) {
            return;
        }

        const toEl = document.getElementById('ghostrock-' + playerId);
        let fromEl =
            outfitId !== undefined && outfitId !== null
                ? document.getElementById('card-' + outfitId)
                : null;
        if (!fromEl) {
            fromEl = document.getElementById('street-outfit-' + playerId);
        }
        if (!fromEl || !toEl) {
            return;
        }

        await this.animateGhostRockFlight(fromEl, toEl, value);
    }

    /**
     * Fly upkeep Ghost Rock from Stash in the panel onto an in-play Dude.
     *
     * @param {number|string} playerId
     * @param {number|string} amount
     * @param {number|string} cardId
     * @returns {Promise<void>}
     */
    async animateGhostRockToDude(playerId, amount, cardId) {
        const value = Number(amount);
        if (!Number.isFinite(value) || value <= 0) {
            return;
        }

        const fromEl = document.getElementById('ghostrock-' + playerId);
        const toEl =
            cardId !== undefined && cardId !== null
                ? document.getElementById('card-' + cardId)
                : null;
        if (!fromEl || !toEl) {
            return;
        }

        await this.animateGhostRockFlight(fromEl, toEl, value);
    }

    ///////////////////////////////////////////////////
    //// Game & client states

    /**
     * @param {string} stateName
     * @param {{ args?: object } | null} args
     */
    onEnteringState(stateName, args) {
        debug('Entering state: ' + stateName, args);

        switch (stateName) {
            case 'deckPicker':
                this.showDeckPicker(args?.args || {});
                break;
            case 'chooseStartingDudes':
                // Deck counts: startingChoiceHand / playerDeckCount notifs only.
                this.showPlayerPileIcons();
                void this.showStartingHand(args?.args ?? args ?? {});
                break;
            case 'gamblin':
                this.setBoardBlurred(true);
                this.updateAnteDisplay(args?.args?.ante);
                void this.showGamblinHands(args?.args || {});
                break;
            case 'upkeepDiscardDudes':
                this.showUpkeepDiscardPanel(args?.args ?? args ?? {});
                break;
        }
    }

    /**
     * @param {string} stateName
     */
    onLeavingState(stateName) {
        debug('Leaving state: ' + stateName);

        switch (stateName) {
            case 'deckPicker':
                this.hideDeckPicker();
                break;
            case 'chooseStartingDudes':
                void this.hideStartingHand();
                break;
            case 'gamblin':
                this.setBoardBlurred(false);
                break;
            case 'gamblinResolution':
                // Server discards Lowball hands as the state finishes; clear the row if the notif raced.
                void this.hideGamblingHand();
                break;
            case 'upkeepDiscardDudes':
                this.hideUpkeepDiscardPanel();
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
        debug('onUpdateActionButtons: ' + stateName, args);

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
                this.showPlayerPileIcons();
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
            case 'gamblin':
                void this.showGamblinHands(args || {});
                this.bga.statusBar.addActionButton(_('Confirm Lowball hand'), () => this.onConfirmGamblin(), {
                    id: 'actConfirmGamblin-btn',
                });
                break;
            case 'upkeepDiscardDudes':
                this.showUpkeepDiscardPanel(args || {});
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
     * Soft-blur Town Square + streets so the Lowball / play hand is the focus.
     * Hand chrome is a sibling (and often fixed), so it stays sharp.
     *
     * @param {boolean} blurred
     */
    setBoardBlurred(blurred) {
        const table = document.getElementById('doomtown-table');
        if (!table) {
            return;
        }
        table.classList.toggle('board-blurred', !!blurred);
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
     * @returns {{ hand: object[], stash: number|undefined }}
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
        let stash;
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
                stash === undefined &&
                bucket.stash !== undefined &&
                bucket.stash !== null
            ) {
                stash = bucket.stash;
            }
        }

        return { hand, stash };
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
        this.startingChoiceStash = Number(
            resolved.stash ??
                this.gamedatas.players[this.bga.players.getCurrentPlayerId()]
                    ?.stash ??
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
     * Show play hand + gambling (Lowball) hand stacked above it.
     *
     * @param {object} args
     * @returns {Promise<void>}
     */
    async showGamblinHands(args) {
        const playHand = this.asCardList(args?.hand ?? this.gamedatas?.hand);
        const gamblingHand = this.asCardList(
            args?.gamblingHand ?? this.gamedatas?.gamblingHand
        );
        if (playHand.length > 0) {
            await this.showPlayHand(playHand);
        } else {
            // Still open the hand chrome so the gambling row has a place to sit.
            const placeholder = document.getElementById('starting-hand-placeholder');
            if (placeholder) {
                placeholder.style.display = 'block';
                placeholder.classList.add('starting-hand-placeholder-floating');
            }
            const wrapper = document.getElementById('starting-hand-wrapper');
            if (wrapper) {
                wrapper.classList.remove('starting-hand-not-floating');
            }
        }
        if (gamblingHand.length > 0) {
            await this.showGamblingHand(gamblingHand);
        }
    }

    /**
     * @param {object[]|object} handOrArgs
     * @returns {Promise<void>}
     */
    showGamblingHand(handOrArgs) {
        const hand = Array.isArray(handOrArgs)
            ? handOrArgs
            : this.asCardList(handOrArgs?.hand ?? handOrArgs?.gamblingHand);
        this.gamedatas.gamblingHand = hand;
        return this.queueGamblingHandMutation(async () => {
            const row = document.getElementById('gambling-hand-row');
            if (row) {
                row.style.display = hand.length > 0 ? 'flex' : 'none';
            }
            if (hand.length === 0) {
                return;
            }

            const wantsMobile = this.isStartingHandMobile();
            if (
                !this.gamblingHand ||
                wantsMobile !== this.gamblingHandIsMobile
            ) {
                await this.rebuildGamblingHandStock(hand);
                return;
            }

            const current = this.gamblingHand.getCards() || [];
            const currentIds = current
                .map((card) => String(card.id))
                .sort()
                .join(',');
            const wantedIds = hand
                .map((card) => String(card.id))
                .sort()
                .join(',');
            if (currentIds === wantedIds) {
                hand.forEach((card) => {
                    this.cardProperties[card.id] = card;
                });
                return;
            }
            if (current.length > 0) {
                await this.gamblingHand.removeCards(current);
            }
            hand.forEach((card) => {
                this.cardProperties[card.id] = card;
            });
            this.gamblingHand.setSelectionMode('none');
            await this.gamblingHand.addCards(hand);
        });
    }

    createGamblingHandStock() {
        const handEl = document.getElementById('gambling-hand');
        const mobile = this.isStartingHandMobile();
        this.gamblingHandIsMobile = mobile;
        let stock;
        if (mobile) {
            // Flat spaced row (matches play hand); own panel scrolls horizontally.
            stock = new BgaCards.LineStock(this.cardsManager, handEl, {
                center: false,
            });
        } else {
            // Same fan settings as the play hand so the arc matches.
            stock = new BgaCards.HandStock(this.cardsManager, handEl, {
                cardOverlap: this.startingHandOverlapPct || 37,
                fanShaped: true,
                floatZIndex: 210,
            });
        }
        stock.setSelectionMode('none');
        return stock;
    }

    /**
     * Drop and recreate the gambling stock (HandStock ↔ LineStock), then refill.
     *
     * @param {object[]} cards
     * @returns {Promise<void>}
     */
    async rebuildGamblingHandStock(cards) {
        const handEl = document.getElementById('gambling-hand');
        if (!handEl || !handEl.parentNode) {
            return;
        }

        const oldStock = this.gamblingHand;
        if (oldStock) {
            const existing = oldStock.getCards() || [];
            if (existing.length) {
                await oldStock.removeCards(existing);
            }
        }

        const freshEl = handEl.cloneNode(false);
        freshEl.className = handEl.className;
        handEl.id = 'gambling-hand-pre-swap';
        freshEl.id = 'gambling-hand';
        handEl.parentNode.insertBefore(freshEl, handEl);
        handEl.style.display = 'none';

        this.gamblingHand = this.createGamblingHandStock();
        (cards || []).forEach((card) => {
            this.cardProperties[card.id] = card;
        });
        if (cards?.length) {
            await this.gamblingHand.addCards(cards);
        }
        this.gamblingHand.setSelectionMode('none');

        if (handEl.parentNode) {
            handEl.parentNode.removeChild(handEl);
        }
        if (oldStock && typeof this.cardsManager.removeStock === 'function') {
            this.cardsManager.removeStock(oldStock);
        }
    }

    /**
     * @returns {Promise<void>}
     */
    async swapGamblingHandStockIfNeeded() {
        if (!this.gamblingHand) {
            return;
        }
        const wantsMobile = this.isStartingHandMobile();
        if (wantsMobile === this.gamblingHandIsMobile) {
            return;
        }
        const cards = this.gamblingHand.getCards() || [];
        await this.queueGamblingHandMutation(async () => {
            if (wantsMobile === this.gamblingHandIsMobile) {
                return;
            }
            await this.rebuildGamblingHandStock(cards);
        });
    }

    /**
     * @param {() => Promise<void>} work
     * @returns {Promise<void>}
     */
    queueGamblingHandMutation(work) {
        const prior = this._gamblingHandMutation || Promise.resolve();
        const next = prior.catch(() => {}).then(work);
        this._gamblingHandMutation = next;
        return next;
    }

    onConfirmGamblin() {
        this.bga.actions.performAction('actConfirmGamblin', {});
    }

    /**
     * Clear the Lowball row after hands are discarded (DT2e end of Gambling).
     *
     * @returns {Promise<void>}
     */
    hideGamblingHand() {
        this.gamedatas.gamblingHand = [];
        return this.queueGamblingHandMutation(async () => {
            const oldStock = this.gamblingHand;
            if (oldStock) {
                const current = oldStock.getCards() || [];
                if (current.length) {
                    await oldStock.removeCards(current);
                }
                this.gamblingHand = null;
                if (typeof this.cardsManager.removeStock === 'function') {
                    this.cardsManager.removeStock(oldStock);
                }
            }
            const handEl = document.getElementById('gambling-hand');
            if (handEl) {
                handEl.innerHTML = '';
            }
            const row = document.getElementById('gambling-hand-row');
            if (row) {
                row.style.display = 'none';
            }

            // Placeholder was opened only for Lowball when the play hand was empty.
            const playCards = this.asCardList(this.gamedatas?.hand);
            const stockCards = this.startingHand?.getCards?.() || [];
            if (playCards.length === 0 && stockCards.length === 0) {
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
        const stash = this.startingChoiceStash;
        this.bga.statusBar.setTitle(
            _('Choose starting dudes spending (${spent}/${stash} Ghost Rock)')
                .replace('${spent}', String(spent))
                .replace('${stash}', String(stash))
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

    ///////////////////////////////////////////////////
    //// Upkeep discard (cannot afford all Dude upkeep)

    /**
     * Middle-screen panel: selectable in-play Dudes + running GR / upkeep balance.
     *
     * @param {object} args
     */
    showUpkeepDiscardPanel(args) {
        this.hideUpkeepDiscardPanel();
        this.setBoardBlurred(true);

        const stash = Number(args.stash ?? 0);
        const bankDebt = Number(args.bankDebt ?? 0);
        const dudes = Array.isArray(args.dudes) ? args.dudes : [];
        const playerId = Number(args.playerId ?? this.bga.players.getActivePlayerId?.() ?? 0);
        const isActive = this.bga.players.isCurrentPlayerActive();
        this._upkeepDiscardSelected = new Set();
        this._upkeepDiscardArgs = { stash, bankDebt, dudes };

        const playerName =
            (playerId && this.bga?.players?.getFormattedPlayerName?.(playerId)) ||
            this.gamedatas?.players?.[playerId]?.name ||
            String(playerId || '');
        const titleTemplate = isActive
            ? _('Discard Dudes to afford upkeep')
            : _('${playerName} is discarding Dudes to afford upkeep');
        const title =
            typeof dojo !== 'undefined' && dojo.string?.substitute
                ? dojo.string.substitute(titleTemplate, { playerName })
                : titleTemplate.replace('${playerName}', playerName);

        const overlay = document.createElement('div');
        overlay.id = 'upkeep-discard-overlay';
        overlay.className = 'dt-upkeep-discard-overlay';

        const panel = document.createElement('div');
        panel.className = 'dt-upkeep-discard-panel';
        panel.innerHTML =
            `<div class="dt-upkeep-discard-title">${title}</div>` +
            `<div id="upkeep-discard-balance" class="dt-upkeep-discard-balance"></div>` +
            `<div id="upkeep-discard-cards" class="dt-upkeep-discard-cards"></div>` +
            (isActive
                ? `<div class="dt-upkeep-discard-buttons">` +
                  `<button type="button" id="upkeep-discard-confirm" class="dt-confirm-btn" disabled>${_('Confirm')}</button>` +
                  `</div>`
                : '');

        overlay.appendChild(panel);
        document.body.appendChild(overlay);

        const cardsEl = document.getElementById('upkeep-discard-cards');
        dudes.forEach((dude) => {
            const upkeep = Number(dude.modifiedUpkeep ?? dude.upkeep ?? 0);
            const selectable = isActive && upkeep > 0;
            const wrap = document.createElement('div');
            wrap.className =
                'dt-upkeep-discard-card' +
                (selectable ? ' dt-upkeep-discard-selectable' : ' dt-upkeep-discard-locked');
            wrap.dataset.cardId = String(dude.id);
            wrap.dataset.upkeep = String(upkeep);

            const image = this.getCardImageUrl(dude.image);
            wrap.innerHTML =
                (image
                    ? `<img class="dt-upkeep-discard-img" src="${this.escapeAttr(image)}" alt="" />`
                    : `<div class="dt-upkeep-discard-fallback">${this.escapeHtml(_(dude.title || ''))}</div>`) +
                `<div class="dt-upkeep-discard-upkeep">${_('Upkeep')}: ${upkeep}</div>`;

            if (selectable) {
                wrap.addEventListener('click', () => this.toggleUpkeepDiscardSelection(dude.id));
            }
            cardsEl?.appendChild(wrap);
        });

        if (isActive) {
            document
                .getElementById('upkeep-discard-confirm')
                ?.addEventListener('click', () => this.onConfirmUpkeepDiscard());
        }

        this.refreshUpkeepDiscardBalance();
    }

    hideUpkeepDiscardPanel() {
        document.getElementById('upkeep-discard-overlay')?.remove();
        this.setBoardBlurred(false);
        this._upkeepDiscardSelected = null;
        this._upkeepDiscardArgs = null;
    }

    /**
     * @param {number|string} cardId
     */
    toggleUpkeepDiscardSelection(cardId) {
        if (!this._upkeepDiscardSelected) {
            return;
        }
        const id = String(cardId);
        if (this._upkeepDiscardSelected.has(id)) {
            this._upkeepDiscardSelected.delete(id);
        } else {
            this._upkeepDiscardSelected.add(id);
        }
        document
            .querySelectorAll('#upkeep-discard-cards .dt-upkeep-discard-card')
            .forEach((el) => {
                el.classList.toggle(
                    'dt-upkeep-discard-selected',
                    this._upkeepDiscardSelected.has(el.dataset.cardId)
                );
            });
        this.refreshUpkeepDiscardBalance();
    }

    refreshUpkeepDiscardBalance() {
        const args = this._upkeepDiscardArgs;
        const selected = this._upkeepDiscardSelected;
        const balanceEl = document.getElementById('upkeep-discard-balance');
        if (!args || !balanceEl) {
            return;
        }

        const stash = Number(args.stash ?? 0);
        const bankDebt = Number(args.bankDebt ?? 0);
        let remainingUpkeep = 0;
        (args.dudes || []).forEach((dude) => {
            if (selected?.has(String(dude.id))) {
                return;
            }
            remainingUpkeep += Number(dude.modifiedUpkeep ?? dude.upkeep ?? 0);
        });

        // Unresolved bank debt blocks Dude upkeep (repay runs before this panel).
        const stashForDudes = bankDebt > 0 ? 0 : stash;
        const canConfirm = remainingUpkeep <= stashForDudes;
        balanceEl.innerHTML =
            `<span>${_('Stash')}: <b>${stash}</b></span>` +
            (bankDebt > 0
                ? `<span>${_('Bank debt')}: <b>${bankDebt}</b></span>`
                : '') +
            `<span>${_('Remaining upkeep')}: <b>${remainingUpkeep}</b></span>` +
            (canConfirm
                ? `<span class="dt-upkeep-discard-ok">${_('You can afford the rest')}</span>`
                : `<span class="dt-upkeep-discard-short">${_('Discard more Dudes')}</span>`);

        const confirmBtn = document.getElementById('upkeep-discard-confirm');
        if (confirmBtn) {
            confirmBtn.disabled = !canConfirm || !this.bga.players.isCurrentPlayerActive();
        }
    }

    onConfirmUpkeepDiscard() {
        if (!this._upkeepDiscardSelected || !this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const cardIds = [...this._upkeepDiscardSelected].join(',');
        this.bga.actions.performAction('actConfirmUpkeepDiscard', {
            card_ids: cardIds,
        });
    }
}
