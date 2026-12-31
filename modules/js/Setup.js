/**
 *------
 * BGA framework: Gregory Isabelli & Emmanuel Colin & BoardGameArena
 * doomtown implementation : © BugLaden
 *
 * This code has been produced on the BGA studio platform for use on http://boardgamearena.com.
 * See http://en.boardgamearena.com/#!doc/Studio for more information.
 * -----
 *
 * modules/js/Setup.js
 *
 * Board / hand / deck-picker setup (7s5s Setup.js pattern, ES-module style).
 *
 */

/** @type {typeof globalThis.BgaAnimations} */
const BgaAnimations = await globalThis.importEsmLib('bga-animations', '1.x');
/** @type {typeof globalThis.BgaCards} */
const BgaCards = await globalThis.importEsmLib('bga-cards', '1.x');
/** @type {typeof globalThis.BgaJumpTo} */
const BgaJumpTo = await globalThis.importEsmLib('bga-jump-to', '1.x');

/** Persist fold state for the jump-to strip (per-device). */
const LOCAL_STORAGE_JUMP_TO_FOLDED_KEY = 'doomtown-jump-to-folded';

import { Notifications } from './Notifications.js';
import { Utilities } from './Utilities.js';

/**
 * Initial table setup plus hand/deck-picker UI helpers.
 * Game extends this (via state/action mixins) so helpers remain available as `this.*`.
 *
 * Expects the host instance to provide: bga, tippy, gamedatas, cardProperties.
 */
export class Setup extends Notifications {
    /**
     * @param {object} gamedatas
     */
    setup(gamedatas) {

        this.gamedatas = gamedatas;

        this.bga.gameArea.getElement().insertAdjacentHTML(
            'beforeend',
            `<div id="doomtown-table" class="doomtown-table">
                <div id="day-phase-chrome" class="day-phase-chrome">
                    <div id="day-indicator" class="day-indicator" title="${_('Day')}" aria-label="${_('Day')}">0</div>
                    <div id="day-phase" class="day-phase" title="${_('Phase')}"></div>
                    <div id="ante-pot" class="ante-pot ante-pot-hidden" title="${_('Ante')}" aria-label="${_('Ante')}">0</div>
                </div>
                <div id="town-square" class="town-square" data-location="Town Square">
                    <div class="town-square-header">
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
                        <div id="dt-24240-cheatin-hand" class="dt-24240-cheatin-hand" style="display: none;"></div>
                        <div id="gambling-hand-row" class="gambling-hand-row gambling-hand-row-hidden" style="display: none;">
                            <div class="gambling-hand-label" id="gambling-hand-label">${_("Lowball")}</div>
                            <div id="gambling-hand" class="gambling-hand"></div>
                        </div>
                        <div id="starting-hand-container" class="starting-hand-container">
                            <div class="play-hand-label">${_("Play Hand")}</div>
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
        this.setupOutOfTownCards(gamedatas);
        // Occupants after deed / outfit anchors exist.
        this.setupTownSquareCards(gamedatas);
        this.setupDeedOccupants(gamedatas);
        this.setupDudeAttachments(gamedatas);
        this.setupPlayerBoards(gamedatas);
        this.updateDayPhaseDisplay(gamedatas.day, gamedatas.phase);
        this.updateAnteDisplay(gamedatas.ante);
        // Refresh mid/post chooseStartingDudes: pile icons stay visible once shown.
        if (this.shouldShowPlayerPileIcons(gamedatas)) {
            this.showPlayerPileIcons();
        }
        // Streets exist before jump targets are registered.
        this.setupJumpTo(gamedatas);
        this.setupNotifications();
        this.setupLogCardInjection();

        // Refresh after setup draw (or mid-game): reuse the same HandStock UI.
        const hand = this.asCardList(gamedatas.hand);
        if (hand.length > 0) {
            void this.showPlayHand(hand);
        }
        const gamblingHand = this.asCardList(gamedatas.gamblingHand);
        if (gamblingHand.length > 0) {
            // Dim play hand only while Lowball / shootout prep is the focus —
            // shootoutResolution needs the play hand for Resolution cards.
            const stateName = gamedatas.gamestate?.name || '';
            const blurPlayHand =
                stateName === 'gamblin' || stateName === 'shootoutPrepareHand';
            this.setPlayHandBlurred(blurPlayHand);
            void this.showGamblingHand(gamblingHand);
        }
        if (gamedatas.shootout?.active) {
            this.showShootoutPanel(gamedatas.shootout);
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
                this.refreshSplayedStacksForViewport?.();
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
                this.syncStartingHandFanWidth(cards.length);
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
            this.syncStartingHandFanWidth(cards.length);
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
        this.applyHandCostOverlay(div, card);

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
     * Cover the printed Cost (bottom-left of the card art) with the current cost when a
     * cost-modifier effect applies (server ships `effectiveCost` only then — e.g. Jessica
     * _24090 reduction or Sherman Mortgage _24124 deed increase).
     *
     * @param {HTMLElement} front hand card front face
     * @param {object} card
     */
    applyHandCostOverlay(front, card) {
        if (!front) {
            return;
        }
        front.querySelectorAll(':scope > .dt-hand-cost-overlay').forEach((el) => el.remove());
        const effective = card?.effectiveCost;
        if (effective === undefined || effective === null || Number(effective) === Number(card.cost)) {
            return;
        }
        const badge = document.createElement('div');
        badge.className = 'dt-hand-cost-overlay';
        badge.textContent = String(Number(effective));
        front.appendChild(badge);
    }

    /**
     * Re-apply cost overlays on cards already mounted in the hand (populateStartingHand
     * skips re-creating fronts when the hand ids are unchanged, so setupFrontDiv won't rerun).
     */
    syncHandCostOverlays() {
        const cards = this.startingHand?.getCards?.() || [];
        cards.forEach((handCard) => {
            const props = this.cardProperties?.[handCard.id] || handCard;
            const front = document.querySelector(
                `#starting-hand .dt-hand-card-front[data-card-id="${handCard.id}"]`
            );
            this.applyHandCostOverlay(front, props);
        });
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
     * @param {object} gamedatas
     */
    setupOutOfTownCards(gamedatas) {
        (gamedatas.outOfTownCards || []).forEach((card) => {
            this.placeDeedOutOfTown(card);
        });
    }

    /**
     * Dudes already at the Town Square (page refresh) — flat row, no stack.
     *
     * @param {object} gamedatas
     */
    setupTownSquareCards(gamedatas) {
        const slot = document.getElementById('town-square-cards');
        if (slot && typeof this.flattenTownSquareStacks === 'function') {
            this.flattenTownSquareStacks(slot);
        }
        (gamedatas.townSquareCards || []).forEach((card) => {
            if (card?.type === 'dude') {
                this.placeDudeAtTownSquare(card);
            }
        });
    }

    /**
     * Dudes seated at deeds (page refresh — after deed anchors exist).
     *
     * @param {object} gamedatas
     */
    setupDeedOccupants(gamedatas) {
        (gamedatas.deedOccupants || []).forEach((card, index) => {
            if (card?.type !== 'dude') {
                return;
            }
            const deedId = Number(card.deedId || 0);
            if (deedId > 0) {
                this.placeDudeAtDeed(card, deedId, index);
            } else {
                this.placeDudeAtLocation(card, index);
            }
        });
    }

    /**
     * Goods attached to Dudes (page refresh — after dudes are on the board).
     *
     * @param {object} gamedatas
     */
    setupDudeAttachments(gamedatas) {
        const list = gamedatas.dudeAttachments || [];
        const byDude = new Map();
        list.forEach((card) => {
            const dudeId = Number(card.attachedToDudeId || 0);
            if (!dudeId) {
                return;
            }
            if (!byDude.has(dudeId)) {
                byDude.set(dudeId, []);
            }
            byDude.get(dudeId).push(card);
        });
        byDude.forEach((cards, dudeId) => {
            cards.forEach((card, index) => {
                // Page load — keep tucked (openSplay defaults false).
                this.placeGoodsOnDude(card, dudeId, index);
            });
        });
    }

    /**
     * Tiny scroll anchor at the page content root.
     * WHY: bga-jump-to uses scrollIntoView (historically block:center). Targeting
     * a tall node like #doomtown-table centers mid-board, so the real page top
     * stays above the viewport. A 1px sentinel near document Y≈0 clamps scroll
     * to the top of the screen instead.
     *
     * @returns {string} element id
     */
    ensureJumpPageTopAnchor() {
        const id = 'dt-jump-page-top';
        let el = document.getElementById(id);
        if (el) {
            return id;
        }
        el = document.createElement('div');
        el.id = id;
        el.className = 'dt-jump-page-top';
        el.setAttribute('aria-hidden', 'true');
        const host =
            document.getElementById('overall-content') ||
            document.getElementById('game_play_area_wrap') ||
            document.body;
        host.insertAdjacentElement('afterbegin', el);
        return id;
    }

    /**
     * Floating jump-to strip: page top + each player street.
     * WHY: Multi-street boards rarely fit one viewport; Studio bga-jump-to is
     * the supported shortcut. Player order matches getStreetPlayerOrder so the
     * strip mirrors on-table street order (viewer first), not seat order alone.
     *
     * @param {object} gamedatas
     */
    setupJumpTo(gamedatas) {
        const topId = this.ensureJumpPageTopAnchor();
        const entries = [
            new BgaJumpTo.Entry(_('Top'), topId, {
                color: '#5c3d22',
            }),
        ];
        const playerOrder = this.getStreetPlayerOrder(gamedatas).map(Number);
        entries.push(
            ...BgaJumpTo.BgaPlayerEntries(this.bga, {
                entryTarget: (playerId) => `player-street-${playerId}`,
                playerOrder,
            })
        );
        this.jumpToManager = new BgaJumpTo.Manager({
            localStorageFoldedKey: LOCAL_STORAGE_JUMP_TO_FOLDED_KEY,
            entries,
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
        this._deckPickerSelectedId = null;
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
        const dayPhase = document.getElementById('day-phase-chrome');
        if (dayPhase) {
            dayPhase.style.display = display;
        }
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
     * Soft-blur + disable the play hand during Gamblin' so Lowball is the focus.
     * Gambling row stays sharp (sibling of #starting-hand-container).
     *
     * @param {boolean} blurred
     */
    setPlayHandBlurred(blurred) {
        const container = document.getElementById('starting-hand-container');
        if (!container) {
            return;
        }
        container.classList.toggle('play-hand-blurred', !!blurred);
        if (blurred && this.startingHand) {
            this.startingHand.setSelectionMode('none');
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

        // WHY: Multi-active updates rebuild this list. Drop a stale id if that
        // starter is no longer pickable; otherwise restore the chosen look.
        if (
            this._deckPickerSelectedId &&
            availableIds.indexOf(this._deckPickerSelectedId) === -1
        ) {
            this._deckPickerSelectedId = null;
        }

        container.innerHTML = '';

        catalog.forEach((deck) => {
            const canPick = isActive && availableIds.indexOf(deck.id) !== -1;
            const isSelected = canPick && this._deckPickerSelectedId === deck.id;
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.id = 'deck-' + deck.id;
            btn.className = 'deck-button ' + this.gangCssClass(deck.gang);
            if (isSelected) {
                btn.classList.add('deck-button-selected');
            }
            btn.dataset.deckId = deck.id;
            btn.disabled = !canPick;
            btn.setAttribute('aria-pressed', isSelected ? 'true' : 'false');
            btn.innerHTML =
                '<span class="deck-button-gang"></span>' +
                '<span class="deck-button-name"></span>' +
                '<span class="deck-button-flavor"></span>';
            btn.querySelector('.deck-button-gang').textContent = _(deck.gang);
            btn.querySelector('.deck-button-name').textContent = _(deck.name);
            btn.querySelector('.deck-button-flavor').textContent = this.gangFlavor(deck.gang);
            btn.addEventListener('click', () => this.onSelectDeck(deck.id));
            container.appendChild(btn);
        });
    }

    /**
     * Highlight a starter deck without locking it in. Confirm on the status bar
     * is what calls actPickDeck.
     *
     * @param {string} deckId
     */
    onSelectDeck(deckId) {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this._deckPickerSelectedId = deckId;
        const container = document.getElementById('deck-picker-buttons');
        if (container) {
            container.querySelectorAll('.deck-button').forEach((btn) => {
                const selected = btn.dataset.deckId === deckId;
                btn.classList.toggle('deck-button-selected', selected);
                btn.setAttribute('aria-pressed', selected ? 'true' : 'false');
            });
        }
        this.syncDeckPickerConfirmButton();
    }

    /**
     * Keep Confirm visible; BGA `disabled` greys it out until a deck is selected.
     */
    syncDeckPickerConfirmButton() {
        const btn = document.getElementById('actConfirmDeckPick-btn');
        if (!btn) {
            return;
        }
        btn.classList.toggle('disabled', !this._deckPickerSelectedId);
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
        const next = previous.catch(() => {}).then(async () => {
            // WHY: HandStock overlap is computed from inner clientWidth. Discard/draw
            // placeholders shrink that shrink-wrapped box, overlap climbs toward 100%,
            // and the fan can lock as a pile. Pin the pre-mutation width for the
            // animation, then resync to the settled card count.
            this.pinStartingHandMeasureWidth();
            try {
                await fn();
            } finally {
                this.syncStartingHandFanWidth();
            }
        });
        this._startingHandMutation = next;
        return next;
    }

    /**
     * Natural HandStock fan width at the current min overlap (37% of 108px).
     *
     * @param {number} cardCount
     * @returns {number}
     */
    startingHandFanWidth(cardCount) {
        const cardWidth = 108;
        const n = Math.max(0, Number(cardCount) || 0);
        if (n <= 1) {
            return cardWidth;
        }
        const minOverlap = ((this.startingHandOverlapPct || 37) * cardWidth) / 100;
        return Math.ceil(cardWidth + (n - 1) * (cardWidth - minOverlap));
    }

    /**
     * Desktop HandStock measures overlap from inner clientWidth. Keep that box
     * at least as wide as the natural fan so Nightfall discard/draw cannot
     * collapse the hand into a pile. Mobile LineStock is a scrolling row.
     *
     * @param {number | null} cardCount
     */
    syncStartingHandFanWidth(cardCount = null) {
        const inner = document.querySelector('#starting-hand .card-stock.hand-stock');
        if (!inner) {
            return;
        }
        if (this.isStartingHandMobile() || this.startingHandIsMobile) {
            inner.style.removeProperty('min-width');
            return;
        }
        const n =
            cardCount !== null && cardCount !== undefined
                ? Number(cardCount)
                : (this.startingHand?.getCards?.() || []).length;
        const fan = this.startingHandFanWidth(n);
        const cap = Math.floor((window.innerWidth || fan) * 0.96);
        inner.style.minWidth = `${Math.min(fan, Math.max(cap, 108))}px`;
    }

    /**
     * Hold the current measured width across a HandStock add/remove animation.
     */
    pinStartingHandMeasureWidth() {
        const inner = document.querySelector('#starting-hand .card-stock.hand-stock');
        if (!inner || this.isStartingHandMobile() || this.startingHandIsMobile) {
            return;
        }
        const n = (this.startingHand?.getCards?.() || []).length;
        const pinned = Math.max(inner.clientWidth || 0, this.startingHandFanWidth(n));
        const cap = Math.floor((window.innerWidth || pinned) * 0.96);
        inner.style.minWidth = `${Math.min(pinned, Math.max(cap, 108))}px`;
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
        // Coalesce concurrent setup + onEnteringState + onUpdateActionButtons.
        // WHY: Callers (High Noon highlight flows) must await the *final* populate;
        // an early return left them painting classes onto an empty/stale hand that
        // setup's in-flight showPlayHand then replaced without highlights.
        this._pendingStartingHandArgs = args || {};
        if (!this._showStartingHandPromise) {
            this._showStartingHandPromise = (async () => {
                try {
                    while (this._pendingStartingHandArgs) {
                        const nextArgs = this._pendingStartingHandArgs;
                        this._pendingStartingHandArgs = null;
                        await this.showStartingHandOnce(nextArgs);
                    }
                } finally {
                    this._showStartingHandPromise = null;
                }
            })();
        }
        await this._showStartingHandPromise;
        // Race: another caller may have queued after drain cleared the promise.
        if (this._pendingStartingHandArgs) {
            await this.showStartingHand(this._pendingStartingHandArgs);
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
        await this.populateStartingHand(resolved.hand, {
            fromDeck: !!args?.fromDeck,
        });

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
     * @param {{ fromDeck?: boolean }} [options]
     * @returns {Promise<void>}
     */
    showPlayHand(handOrArgs, options = {}) {
        const hand = Array.isArray(handOrArgs)
            ? handOrArgs
            : this.asCardList(handOrArgs?.hand);
        this.gamedatas.hand = hand;
        return this.showStartingHand({
            hand,
            selectionMode: 'none',
            updateStartingDudesTitle: false,
            fromDeck: !!options?.fromDeck,
        });
    }

    /**
     * Resolve High Noon private/public args (hand, stash, buildable deeds, movable dudes).
     * Play Deed is offered only when at least one hand deed is affordable.
     *
     * @param {object} args
     * @returns {{
     *   hand: object[],
     *   stash: number,
     *   buildableDeedIds: number[],
     *   buyableGoodsIds: number[],
     *   learnableSpellIds: number[],
     *   recruitableDudeIds: number[],
     *   canPlayDeed: boolean,
     *   canBuyGoods: boolean,
     *   canLearnSpell: boolean,
     *   canRecruitDude: boolean,
     *   canMoveDude: boolean,
     *   canTradeGoods: boolean,
     *   canCallOutDude: boolean,
     *   movableDudeIds: number[],
     *   tradeLocations: Array<{location: string, label?: string}>,
     *   callOutLeaderIds: number[]
     * }}
     */
    /**
     * React window args. PHP nests them at `_private.active.args` (7s).
     * `alwaysMergePrivate()` flattens that onto the state args, so the live
     * client sees `{ buttons, descriptionmyturn }`. `onEnteringState` wraps
     * the same payload as `args.args`.
     *
     * @param {object | null} raw
     * @returns {{ buttons?: Array<{text?: string, react?: string}>, descriptionmyturn?: string }}
     */
    resolvePlayerReactionArgs(raw) {
        const buckets = [
            raw,
            raw?.args,
            raw?.args?.args,
            raw?._private,
            raw?._private?.args,
            raw?._private?.active,
            raw?._private?.active?.args,
            raw?.args?._private,
            raw?.args?._private?.args,
            raw?.args?._private?.active,
            raw?.args?._private?.active?.args,
        ];
        for (const bucket of buckets) {
            if (!bucket || typeof bucket !== 'object') {
                continue;
            }
            if (Array.isArray(bucket.buttons) || typeof bucket.descriptionmyturn === 'string') {
                return bucket;
            }
        }

        return {};
    }

    /**
     * Paint the playerReaction prompt. PHP leaves states.inc descriptionmyturn
     * empty; the React fills it in private args.
     *
     * WHY setTitle, not updatePageTitle: this project uses the new BGA Game
     * class (`this.bga`). The 7s `updatePageTitle()` helper is not on that
     * object, so the Gazette bar stayed blank while Boot / Pass still appeared.
     *
     * @param {object | null} raw
     */
    applyPlayerReactionTitle(raw) {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const reactArgs = this.resolvePlayerReactionArgs(raw);
        if (!reactArgs.descriptionmyturn) {
            return;
        }
        this.bga.statusBar.setTitle(_(reactArgs.descriptionmyturn));
    }

    resolveHighNoonArgs(args) {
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
        let buildableDeedIds;
        let buyableGoodsIds;
        let learnableSpellIds;
        let inventableGadgetIds;
        let recruitableDudeIds;
        let movableDudeIds;
        let tradeLocations;
        let callOutLeaderIds;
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
            if (stash === undefined && bucket.stash !== undefined && bucket.stash !== null) {
                stash = Number(bucket.stash);
            }
            if (
                buildableDeedIds === undefined &&
                Array.isArray(bucket.buildableDeedIds)
            ) {
                buildableDeedIds = bucket.buildableDeedIds.map((id) => Number(id));
            }
            if (
                buyableGoodsIds === undefined &&
                Array.isArray(bucket.buyableGoodsIds)
            ) {
                buyableGoodsIds = bucket.buyableGoodsIds.map((id) => Number(id));
            }
            if (
                learnableSpellIds === undefined &&
                Array.isArray(bucket.learnableSpellIds)
            ) {
                learnableSpellIds = bucket.learnableSpellIds.map((id) => Number(id));
            }
            if (
                inventableGadgetIds === undefined &&
                Array.isArray(bucket.inventableGadgetIds)
            ) {
                inventableGadgetIds = bucket.inventableGadgetIds.map((id) => Number(id));
            }
            if (
                recruitableDudeIds === undefined &&
                Array.isArray(bucket.recruitableDudeIds)
            ) {
                recruitableDudeIds = bucket.recruitableDudeIds.map((id) => Number(id));
            }
            if (
                movableDudeIds === undefined &&
                Array.isArray(bucket.movableDudeIds)
            ) {
                movableDudeIds = bucket.movableDudeIds.map((id) => Number(id));
            }
            if (
                tradeLocations === undefined &&
                Array.isArray(bucket.tradeLocations)
            ) {
                tradeLocations = bucket.tradeLocations;
            }
            if (
                callOutLeaderIds === undefined &&
                Array.isArray(bucket.callOutLeaderIds)
            ) {
                callOutLeaderIds = bucket.callOutLeaderIds.map((id) => Number(id));
            }
        }

        if (stash === undefined) {
            const panelStash = this.gamedatas?.players?.[playerId]?.stash;
            stash = panelStash !== undefined ? Number(panelStash) : 0;
        }
        if (hand.length === 0) {
            hand = this.asCardList(this.gamedatas?.hand);
        }

        // Server list preferred; fall back to deeds in hand the stash can cover.
        if (!Array.isArray(buildableDeedIds)) {
            buildableDeedIds = hand
                .filter(
                    (card) =>
                        card?.type === 'deed' &&
                        Number(card.cost ?? 0) <= stash
                )
                .map((card) => Number(card.id));
        }
        if (!Array.isArray(buyableGoodsIds)) {
            buyableGoodsIds = hand
                .filter(
                    (card) =>
                        card?.type === 'goods' &&
                        Number(card.cost ?? 0) <= stash
                )
                .map((card) => Number(card.id));
        }
        if (!Array.isArray(learnableSpellIds)) {
            learnableSpellIds = hand
                .filter(
                    (card) =>
                        card?.type === 'spell' &&
                        Number(card.cost ?? 0) <= stash
                )
                .map((card) => Number(card.id));
        }
        if (!Array.isArray(recruitableDudeIds)) {
            recruitableDudeIds = hand
                .filter(
                    (card) =>
                        card?.type === 'dude' &&
                        Number(card.cost ?? 0) <= stash
                )
                .map((card) => Number(card.id));
        }
        if (!Array.isArray(movableDudeIds)) {
            movableDudeIds = Array.isArray(args?.movableDudeIds)
                ? args.movableDudeIds.map((id) => Number(id))
                : [];
        }
        if (!Array.isArray(tradeLocations)) {
            tradeLocations = Array.isArray(args?.tradeLocations)
                ? args.tradeLocations
                : [];
        }
        if (!Array.isArray(callOutLeaderIds)) {
            callOutLeaderIds = Array.isArray(args?.callOutLeaderIds)
                ? args.callOutLeaderIds.map((id) => Number(id))
                : [];
        }
        // Drop empties / NaN so a stale or malformed list cannot force the button on.
        movableDudeIds = movableDudeIds.filter((id) => Number.isFinite(id) && id > 0);
        tradeLocations = tradeLocations
            .map((entry) => {
                if (typeof entry === 'string') {
                    return { location: entry, label: entry };
                }
                const location = String(entry?.location || '').trim();
                if (!location) {
                    return null;
                }
                return {
                    location,
                    label: String(entry?.label || location),
                };
            })
            .filter(Boolean);
        callOutLeaderIds = callOutLeaderIds.filter((id) => Number.isFinite(id) && id > 0);
        buyableGoodsIds = buyableGoodsIds.filter((id) => Number.isFinite(id) && id > 0);
        learnableSpellIds = learnableSpellIds.filter((id) => Number.isFinite(id) && id > 0);
        recruitableDudeIds = recruitableDudeIds.filter((id) => Number.isFinite(id) && id > 0);

        const canPlayDeed =
            args?.canPlayDeed === true ||
            args?.canPlayDeed === 1 ||
            buildableDeedIds.length > 0;
        // WHY: Require the server flag — affordability alone is not enough (need a Dude).
        const canBuyGoods =
            (args?.canBuyGoods === true || args?.canBuyGoods === 1) &&
            buyableGoodsIds.length > 0;
        // WHY: Require the server flag — need a matching spellcaster, not just stash.
        const canLearnSpell =
            (args?.canLearnSpell === true || args?.canLearnSpell === 1) &&
            learnableSpellIds.length > 0;
        if (!Array.isArray(inventableGadgetIds)) {
            inventableGadgetIds = [];
        }
        // WHY: Require the server flag — need an unbooted Mad Scientist at a controlled location.
        const canInventGadget =
            (args?.canInventGadget === true || args?.canInventGadget === 1) &&
            inventableGadgetIds.length > 0;
        // WHY: Prefer the server flag; fall back to a non-empty recruitable list.
        const canRecruitDude =
            args?.canRecruitDude === true ||
            args?.canRecruitDude === 1 ||
            recruitableDudeIds.length > 0;
        // WHY: Only show Move Dude when the server listed a real movable Dude.
        // Do not OR a loose canMoveDude flag that can linger from a prior active player.
        const canMoveDude =
            (args?.canMoveDude === true || args?.canMoveDude === 1) &&
            movableDudeIds.length > 0;
        const canTradeGoods =
            (args?.canTradeGoods === true || args?.canTradeGoods === 1) &&
            tradeLocations.length > 0;
        const canCallOutDude =
            (args?.canCallOutDude === true || args?.canCallOutDude === 1) &&
            callOutLeaderIds.length > 0;
        const canActin = args?.canActin === true || args?.canActin === 1;

        return {
            hand,
            stash,
            buildableDeedIds,
            buyableGoodsIds,
            learnableSpellIds,
            inventableGadgetIds,
            recruitableDudeIds,
            canPlayDeed,
            canBuyGoods,
            canLearnSpell,
            canInventGadget,
            canRecruitDude,
            canMoveDude,
            canTradeGoods,
            canCallOutDude,
            canActin,
            movableDudeIds,
            tradeLocations,
            callOutLeaderIds,
        };
    }

    /**
     * High Noon main action: play hand with no selection until Play Deed.
     *
     * @param {object} args
     * @returns {Promise<void>}
     */
    async showHighNoonHand(args) {
        const resolved = this.resolveHighNoonArgs(args || {});
        this._highNoonArgs = args || {};
        this._highNoonBuildableIds = new Set(resolved.buildableDeedIds);
        this._highNoonBuyableGoodsIds = new Set(resolved.buyableGoodsIds);
        this._highNoonLearnableSpellIds = new Set(resolved.learnableSpellIds);
        this._highNoonInventableGadgetIds = new Set(resolved.inventableGadgetIds);
        this._highNoonRecruitableDudeIds = new Set(resolved.recruitableDudeIds);
        this._highNoonCanPlayDeed = resolved.canPlayDeed;
        this._highNoonCanBuyGoods = resolved.canBuyGoods;
        this._highNoonCanLearnSpell = resolved.canLearnSpell;
        this._highNoonCanInventGadget = resolved.canInventGadget;
        this._highNoonCanRecruitDude = resolved.canRecruitDude;
        this._highNoonCanMoveDude = resolved.canMoveDude;
        this._highNoonCanTradeGoods = resolved.canTradeGoods;
        this._highNoonCanCallOutDude = resolved.canCallOutDude;
        this._highNoonCanActin = resolved.canActin;
        this._highNoonMovableDudeIds = new Set(resolved.movableDudeIds);
        this._highNoonCallOutLeaderIds = new Set(resolved.callOutLeaderIds);
        this._highNoonTradeLocations = resolved.tradeLocations;
        await this.showPlayHand(resolved.hand);
        if (!this.startingHand) {
            return;
        }
        this.clearHandBuildDeedHighlights();
        this.clearHandBuyGoodsHighlights();
        this.clearHandLearnSpellHighlights();
        this.clearHandInventGadgetHighlights();
        this.clearHandRecruitDudeHighlights();
        this.startingHand.setSelectionMode('none');
        this.startingHand.onSelectionChange = () => {
            this.updateStartingDudesTitle();
        };
    }

    clearHighNoonHandSelection() {
        this._highNoonArgs = null;
        this._highNoonCanPlayDeed = false;
        this._highNoonCanBuyGoods = false;
        this._highNoonCanLearnSpell = false;
        this._highNoonCanInventGadget = false;
        this._highNoonCanRecruitDude = false;
        this._highNoonCanMoveDude = false;
        this._highNoonCanTradeGoods = false;
        this._highNoonCanActin = false;
        this.clearHandBuildDeedHighlights();
        this.clearHandBuyGoodsHighlights();
        this.clearHandLearnSpellHighlights();
        this.clearHandInventGadgetHighlights();
        this.clearHandRecruitDudeHighlights();
        if (this.startingHand) {
            this.startingHand.setSelectionMode('none');
            this.startingHand.onSelectionChange = () => {
                this.updateStartingDudesTitle();
            };
            if (typeof this.startingHand.unselectAll === 'function') {
                this.startingHand.unselectAll();
            }
        }
        this._highNoonBuildableIds = null;
        this._highNoonBuyableGoodsIds = null;
        this._highNoonLearnableSpellIds = null;
        this._highNoonRecruitableDudeIds = null;
        this._highNoonMovableDudeIds = null;
        this._highNoonTradeLocations = null;
    }

    /**
     * highNoonBuildDeed: active player only — highlight buildable deeds and
     * disable the rest (7s5s: wrap factionHand selection in isCurrentPlayerActive).
     * Opponents just see their normal play hand.
     *
     * @param {object} args
     * @returns {Promise<void>}
     */
    async showHighNoonBuildDeedHand(args) {
        const resolved = this.resolveHighNoonArgs(args || {});
        await this.showPlayHand(resolved.hand);
        if (!this.startingHand) {
            return;
        }

        // WHY: Every client enters this state; only the active builder may select.
        if (!this.bga.players.isCurrentPlayerActive()) {
            this.clearHandBuildDeedHighlights();
            this.startingHand.setSelectionMode('none');
            this.startingHand.onSelectionChange = () => {
                this.updateStartingDudesTitle();
            };
            this._highNoonArgs = null;
            this._highNoonBuildableIds = null;
            this._highNoonCanPlayDeed = false;
            return;
        }

        this._highNoonArgs = args || {};
        this._highNoonBuildableIds = new Set(resolved.buildableDeedIds);
        this._highNoonCanPlayDeed = resolved.canPlayDeed;
        this.startingHand.setSelectionMode('single');
        this.applyHandBuildDeedHighlights();
        this.startingHand.onSelectionChange = () => {
            // Reject non-buildable selections (non-deeds are disabled visually too).
            const selected = this.startingHand.getSelection?.() || [];
            if (
                selected.length === 1 &&
                this._highNoonBuildableIds &&
                !this._highNoonBuildableIds.has(Number(selected[0].id))
            ) {
                if (typeof this.startingHand.unselectCard === 'function') {
                    this.startingHand.unselectCard(selected[0]);
                } else if (typeof this.startingHand.unselectAll === 'function') {
                    this.startingHand.unselectAll();
                }
                return;
            }
            this.refreshHighNoonBuildDeedButtons();
        };
    }

    clearHighNoonBuildDeedHand() {
        this.clearHandBuildDeedHighlights();
        if (this.startingHand) {
            this.startingHand.setSelectionMode('none');
            this.startingHand.onSelectionChange = () => {
                this.updateStartingDudesTitle();
            };
            if (typeof this.startingHand.unselectAll === 'function') {
                this.startingHand.unselectAll();
            }
        }
        this._highNoonArgs = null;
        this._highNoonBuildableIds = null;
        this._highNoonCanPlayDeed = false;
    }

    /**
     * Mark buildable deeds; dim and block non-deeds / unaffordable cards.
     * Active player only — never touch an opponent's private hand chrome.
     */
    applyHandBuildDeedHighlights() {
        if (!this.startingHand || !this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const buildable = this._highNoonBuildableIds || new Set();
        const cards = this.startingHand.getCards?.() || [];
        cards.forEach((card) => {
            const el = this.getHandCardElement(card);
            if (!el) {
                return;
            }
            const ok = buildable.has(Number(card.id));
            el.classList.toggle('dt-hand-buildable', ok);
            el.classList.toggle('dt-hand-disabled', !ok);
            if (ok) {
                el.removeAttribute('aria-disabled');
            } else {
                el.setAttribute('aria-disabled', 'true');
            }
        });
    }

    clearHandBuildDeedHighlights() {
        if (!this.startingHand) {
            return;
        }
        const cards = this.startingHand.getCards?.() || [];
        cards.forEach((card) => {
            const el = this.getHandCardElement(card);
            if (!el) {
                return;
            }
            el.classList.remove('dt-hand-buildable', 'dt-hand-disabled');
            el.removeAttribute('aria-disabled');
        });
    }

    /**
     * highNoonRecruitDude: highlight recruitable Dudes; disable the rest.
     *
     * @param {object} args
     * @returns {Promise<void>}
     */
    async showHighNoonRecruitDudeHand(args) {
        const resolved = this.resolveHighNoonArgs(args || {});
        await this.showPlayHand(resolved.hand);
        if (!this.startingHand) {
            return;
        }

        if (!this.bga.players.isCurrentPlayerActive()) {
            this.clearHandRecruitDudeHighlights();
            this.startingHand.setSelectionMode('none');
            this.startingHand.onSelectionChange = () => {
                this.updateStartingDudesTitle();
            };
            this._highNoonArgs = null;
            this._highNoonRecruitableDudeIds = null;
            this._highNoonCanRecruitDude = false;
            return;
        }

        this._highNoonArgs = args || {};
        this._highNoonRecruitableDudeIds = new Set(resolved.recruitableDudeIds);
        this._highNoonCanRecruitDude = resolved.canRecruitDude;
        this.startingHand.setSelectionMode('single');
        this.applyHandRecruitDudeHighlights();
        this.startingHand.onSelectionChange = () => {
            const selected = this.startingHand.getSelection?.() || [];
            if (
                selected.length === 1 &&
                this._highNoonRecruitableDudeIds &&
                !this._highNoonRecruitableDudeIds.has(Number(selected[0].id))
            ) {
                if (typeof this.startingHand.unselectCard === 'function') {
                    this.startingHand.unselectCard(selected[0]);
                } else if (typeof this.startingHand.unselectAll === 'function') {
                    this.startingHand.unselectAll();
                }
                return;
            }
            this.refreshHighNoonRecruitDudeButtons();
        };
    }

    clearHighNoonRecruitDudeHand() {
        this.clearHandRecruitDudeHighlights();
        if (this.startingHand) {
            this.startingHand.setSelectionMode('none');
            this.startingHand.onSelectionChange = () => {
                this.updateStartingDudesTitle();
            };
            if (typeof this.startingHand.unselectAll === 'function') {
                this.startingHand.unselectAll();
            }
        }
        this._highNoonArgs = null;
        this._highNoonRecruitableDudeIds = null;
        this._highNoonCanRecruitDude = false;
    }

    applyHandRecruitDudeHighlights() {
        if (!this.startingHand || !this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const recruitable = this._highNoonRecruitableDudeIds || new Set();
        const cards = this.startingHand.getCards?.() || [];
        cards.forEach((card) => {
            const el = this.getHandCardElement(card);
            if (!el) {
                return;
            }
            const ok = recruitable.has(Number(card.id));
            el.classList.toggle('dt-hand-buildable', ok);
            el.classList.toggle('dt-hand-disabled', !ok);
            if (ok) {
                el.removeAttribute('aria-disabled');
            } else {
                el.setAttribute('aria-disabled', 'true');
            }
        });
    }

    clearHandRecruitDudeHighlights() {
        if (!this.startingHand) {
            return;
        }
        const cards = this.startingHand.getCards?.() || [];
        cards.forEach((card) => {
            const el = this.getHandCardElement(card);
            if (!el) {
                return;
            }
            el.classList.remove('dt-hand-buildable', 'dt-hand-disabled');
            el.removeAttribute('aria-disabled');
        });
    }

    /**
     * Cancel + Confirm once a recruitable Dude is selected.
     */
    refreshHighNoonRecruitDudeButtons() {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }

        ['actSelectRecruitDude-btn', 'actCancelRecruitDude-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });

        this.bga.statusBar.addActionButton(_('Cancel'), () => this.onCancelRecruitDude(), {
            id: 'actCancelRecruitDude-btn',
            color: 'alert',
        });

        const selected = this.startingHand?.getSelection?.() || [];
        if (selected.length !== 1) {
            return;
        }
        const card = selected[0];
        if (card?.type !== 'dude') {
            return;
        }
        if (
            this._highNoonRecruitableDudeIds &&
            !this._highNoonRecruitableDudeIds.has(Number(card.id))
        ) {
            return;
        }

        this.bga.statusBar.addActionButton(_('Confirm'), () => this.onSelectRecruitDude(), {
            id: 'actSelectRecruitDude-btn',
        });
    }

    /**
     * highNoonBuyGoodsSelectGoods: highlight buyable goods; disable the rest.
     *
     * @param {object} args
     * @returns {Promise<void>}
     */
    async showHighNoonBuyGoodsHand(args) {
        const resolved = this.resolveHighNoonArgs(args || {});
        await this.showPlayHand(resolved.hand);
        if (!this.startingHand) {
            return;
        }

        if (!this.bga.players.isCurrentPlayerActive()) {
            this.clearHandBuyGoodsHighlights();
            this.startingHand.setSelectionMode('none');
            this.startingHand.onSelectionChange = () => {
                this.updateStartingDudesTitle();
            };
            this._highNoonArgs = null;
            this._highNoonBuyableGoodsIds = null;
            this._highNoonCanBuyGoods = false;
            return;
        }

        this._highNoonArgs = args || {};
        this._highNoonBuyableGoodsIds = new Set(resolved.buyableGoodsIds);
        this._highNoonCanBuyGoods = resolved.canBuyGoods;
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
            this.refreshHighNoonBuyGoodsSelectGoodsButtons();
        };
    }

    clearHighNoonBuyGoodsHand() {
        this.clearHandBuyGoodsHighlights();
        if (this.startingHand) {
            this.startingHand.setSelectionMode('none');
            this.startingHand.onSelectionChange = () => {
                this.updateStartingDudesTitle();
            };
            if (typeof this.startingHand.unselectAll === 'function') {
                this.startingHand.unselectAll();
            }
        }
        this._highNoonArgs = null;
        this._highNoonBuyableGoodsIds = null;
        this._highNoonCanBuyGoods = false;
    }

    applyHandBuyGoodsHighlights() {
        if (!this.startingHand || !this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const buyable = this._highNoonBuyableGoodsIds || new Set();
        const cards = this.startingHand.getCards?.() || [];
        cards.forEach((card) => {
            const el = this.getHandCardElement(card);
            if (!el) {
                return;
            }
            const ok = buyable.has(Number(card.id));
            el.classList.toggle('dt-hand-buildable', ok);
            el.classList.toggle('dt-hand-disabled', !ok);
            if (ok) {
                el.removeAttribute('aria-disabled');
            } else {
                el.setAttribute('aria-disabled', 'true');
            }
        });
    }

    clearHandBuyGoodsHighlights() {
        if (!this.startingHand) {
            return;
        }
        const cards = this.startingHand.getCards?.() || [];
        cards.forEach((card) => {
            const el = this.getHandCardElement(card);
            if (!el) {
                return;
            }
            el.classList.remove('dt-hand-buildable', 'dt-hand-disabled', 'dt-hand-staged');
            el.removeAttribute('aria-disabled');
        });
    }

    /**
     * Cancel + Confirm once a buyable goods is selected.
     */
    refreshHighNoonBuyGoodsSelectGoodsButtons() {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }

        ['actSelectBuyGoods-btn', 'actCancelBuyGoods-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });

        this.bga.statusBar.addActionButton(_('Cancel'), () => this.onCancelBuyGoods(), {
            id: 'actCancelBuyGoods-btn',
            color: 'alert',
        });

        const selected = this.startingHand?.getSelection?.() || [];
        if (selected.length !== 1) {
            return;
        }
        const card = selected[0];
        if (card.type !== 'goods') {
            return;
        }
        if (
            this._highNoonBuyableGoodsIds &&
            !this._highNoonBuyableGoodsIds.has(Number(card.id))
        ) {
            return;
        }

        this.bga.statusBar.addActionButton(_('Confirm'), () => this.onSelectBuyGoods(), {
            id: 'actSelectBuyGoods-btn',
        });
    }

    /**
     * Highlight attachable Dudes; keep the staged hand goods selected-looking.
     *
     * @param {object} args
     * @returns {Promise<void>}
     */
    async showHighNoonBuyGoodsSelectDude(args) {
        this.clearBuyGoodsDudeUi();
        if (!this.bga.players.isCurrentPlayerActive()) {
            this.clearHandStagedBuyGoodsHighlight();
            return;
        }

        // WHY: onEnteringState and onUpdateActionButtons both invoke this async method.
        // A sequence token drops any superseded or post-leave continuation after await.
        const seq = (this._buyGoodsDudeUiSeq = (this._buyGoodsDudeUiSeq || 0) + 1);

        // Keep / remount play hand so refresh mid-state still shows the staged goods.
        const hand = this.asCardList(this.gamedatas?.hand);
        if (hand.length > 0) {
            await this.showPlayHand(hand);
        }
        if (this._buyGoodsDudeUiSeq !== seq || !this.bga.players.isCurrentPlayerActive()) {
            return;
        }

        const ids = Array.isArray(args?.attachableDudeIds)
            ? args.attachableDudeIds.map((id) => Number(id))
            : [];
        this._buyGoodsAttachableIds = new Set(ids);
        this._buyGoodsSelectedDudeId = null;
        this._buyGoodsStagedGoodsId = Number(args?.goodsId || 0) || null;
        this.applyHandStagedBuyGoodsHighlight();
        this.applyBuyGoodsDudeHighlights();
        this.refreshHighNoonBuyGoodsSelectDudeButtons();
    }

    clearHighNoonBuyGoodsSelectDude() {
        this.clearBuyGoodsDudeUi();
        this.clearHandStagedBuyGoodsHighlight();
    }

    clearBuyGoodsDudeUi() {
        this._buyGoodsDudeUiSeq = (this._buyGoodsDudeUiSeq || 0) + 1;
        document.querySelectorAll('.dt-buy-goods-selectable, .dt-buy-goods-selected').forEach((el) => {
            el.classList.remove('dt-buy-goods-selectable', 'dt-buy-goods-selected');
            if (el._dtBuyGoodsClick) {
                el.removeEventListener('click', el._dtBuyGoodsClick);
                delete el._dtBuyGoodsClick;
            }
        });
        this._buyGoodsAttachableIds = null;
        this._buyGoodsSelectedDudeId = null;
        this._buyGoodsStagedGoodsId = null;
    }

    /**
     * Staged goods stays lifted/glowing; other hand cards are dimmed (non-interactive).
     */
    applyHandStagedBuyGoodsHighlight() {
        if (!this.startingHand || !this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const stagedId = Number(this._buyGoodsStagedGoodsId || 0);
        if (stagedId <= 0) {
            this.clearHandStagedBuyGoodsHighlight();
            return;
        }
        this.startingHand.setSelectionMode('none');
        const cards = this.startingHand.getCards?.() || [];
        cards.forEach((card) => {
            const el = this.getHandCardElement(card);
            if (!el) {
                return;
            }
            const isStaged = Number(card.id) === stagedId;
            el.classList.toggle('dt-hand-staged', isStaged);
            el.classList.toggle('dt-hand-disabled', !isStaged);
            el.classList.remove('dt-hand-buildable');
            if (isStaged) {
                el.removeAttribute('aria-disabled');
            } else {
                el.setAttribute('aria-disabled', 'true');
            }
        });
    }

    clearHandStagedBuyGoodsHighlight() {
        if (!this.startingHand) {
            return;
        }
        const cards = this.startingHand.getCards?.() || [];
        cards.forEach((card) => {
            const el = this.getHandCardElement(card);
            if (!el) {
                return;
            }
            el.classList.remove('dt-hand-staged', 'dt-hand-disabled', 'dt-hand-buildable');
            el.removeAttribute('aria-disabled');
        });
    }

    applyBuyGoodsDudeHighlights() {
        const selectable = this._buyGoodsAttachableIds || new Set();
        selectable.forEach((id) => {
            // Visual on the card so booted rotate is in the glow silhouette.
            const target = this.getDudeHighlightElement(id);
            if (!target) {
                return;
            }
            // WHY: Never overwrite _dtBuyGoodsClick without removing any prior
            // listener first, or leaving the state leaves an orphaned click handler
            // that keeps re-applying the yellow selection border.
            if (target._dtBuyGoodsClick) {
                target.removeEventListener('click', target._dtBuyGoodsClick);
                delete target._dtBuyGoodsClick;
            }
            target.classList.add('dt-buy-goods-selectable');
            if (this._buyGoodsSelectedDudeId === id) {
                target.classList.add('dt-buy-goods-selected');
            }
            const handler = (event) => {
                event.preventDefault();
                event.stopPropagation();
                this._buyGoodsSelectedDudeId = id;
                document.querySelectorAll('.dt-buy-goods-selected').forEach((node) => {
                    node.classList.remove('dt-buy-goods-selected');
                });
                target.classList.add('dt-buy-goods-selected');
                this.refreshHighNoonBuyGoodsSelectDudeButtons();
            };
            target._dtBuyGoodsClick = handler;
            target.addEventListener('click', handler);
        });
    }

    refreshHighNoonBuyGoodsSelectDudeButtons() {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.statusBar.removeActionButtons();
        this.bga.statusBar.addActionButton(_('Cancel'), () => this.onCancelBuyGoods(), {
            id: 'actCancelBuyGoodsDude-btn',
            color: 'alert',
        });
        if (this._buyGoodsSelectedDudeId) {
            this.bga.statusBar.addActionButton(_('Confirm'), () => this.onAttachBuyGoods(), {
                id: 'actAttachBuyGoods-btn',
            });
        }
    }

    /**
     * highNoonLearnSpellSelectSpell: highlight learnable spells; disable the rest.
     *
     * @param {object} args
     * @returns {Promise<void>}
     */
    async showHighNoonLearnSpellHand(args) {
        const resolved = this.resolveHighNoonArgs(args || {});
        await this.showPlayHand(resolved.hand);
        if (!this.startingHand) {
            return;
        }
        if (!this.bga.players.isCurrentPlayerActive()) {
            this.clearHandLearnSpellHighlights();
            this.startingHand.setSelectionMode('none');
            this.startingHand.onSelectionChange = () => {
                this.updateStartingDudesTitle();
            };
            this._highNoonArgs = args || {};
            this._highNoonLearnableSpellIds = new Set(resolved.learnableSpellIds);
            this._highNoonCanLearnSpell = false;
            return;
        }

        this._highNoonArgs = args || {};
        this._highNoonLearnableSpellIds = new Set(resolved.learnableSpellIds);
        this._highNoonCanLearnSpell = resolved.canLearnSpell;
        this.startingHand.setSelectionMode('single');
        this.applyHandLearnSpellHighlights();
        this.startingHand.onSelectionChange = () => {
            const selected = this.startingHand.getSelection?.() || [];
            if (
                selected.length === 1 &&
                this._highNoonLearnableSpellIds &&
                !this._highNoonLearnableSpellIds.has(Number(selected[0].id))
            ) {
                if (typeof this.startingHand.unselectCard === 'function') {
                    this.startingHand.unselectCard(selected[0]);
                } else if (typeof this.startingHand.unselectAll === 'function') {
                    this.startingHand.unselectAll();
                }
                return;
            }
            this.refreshHighNoonLearnSpellSelectSpellButtons();
        };
    }

    clearHighNoonLearnSpellHand() {
        this.clearHandLearnSpellHighlights();
        if (this.startingHand) {
            this.startingHand.setSelectionMode('none');
            this.startingHand.onSelectionChange = () => {
                this.updateStartingDudesTitle();
            };
            if (typeof this.startingHand.unselectAll === 'function') {
                this.startingHand.unselectAll();
            }
        }
        this._highNoonArgs = null;
        this._highNoonLearnableSpellIds = null;
        this._highNoonCanLearnSpell = false;
    }

    applyHandLearnSpellHighlights() {
        if (!this.startingHand || !this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const learnable = this._highNoonLearnableSpellIds || new Set();
        const cards = this.startingHand.getCards?.() || [];
        cards.forEach((card) => {
            const el = this.getHandCardElement(card);
            if (!el) {
                return;
            }
            const ok = learnable.has(Number(card.id));
            el.classList.toggle('dt-hand-buildable', ok);
            el.classList.toggle('dt-hand-disabled', !ok);
            if (ok) {
                el.removeAttribute('aria-disabled');
            } else {
                el.setAttribute('aria-disabled', 'true');
            }
        });
    }

    clearHandLearnSpellHighlights() {
        if (!this.startingHand) {
            return;
        }
        const cards = this.startingHand.getCards?.() || [];
        cards.forEach((card) => {
            const el = this.getHandCardElement(card);
            if (!el) {
                return;
            }
            el.classList.remove('dt-hand-buildable', 'dt-hand-disabled', 'dt-hand-staged');
            el.removeAttribute('aria-disabled');
        });
    }

    /**
     * Cancel + Confirm once a learnable spell is selected.
     */
    refreshHighNoonLearnSpellSelectSpellButtons() {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }

        ['actSelectLearnSpell-btn', 'actCancelLearnSpell-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });

        this.bga.statusBar.addActionButton(_('Cancel'), () => this.onCancelLearnSpell(), {
            id: 'actCancelLearnSpell-btn',
            color: 'alert',
        });

        const selected = this.startingHand?.getSelection?.() || [];
        if (selected.length !== 1) {
            return;
        }
        const card = selected[0];
        if (card.type !== 'spell') {
            return;
        }
        if (
            this._highNoonLearnableSpellIds &&
            !this._highNoonLearnableSpellIds.has(Number(card.id))
        ) {
            return;
        }

        this.bga.statusBar.addActionButton(_('Confirm'), () => this.onSelectLearnSpell(), {
            id: 'actSelectLearnSpell-btn',
        });
    }

    /**
     * Highlight matching spellcasters; keep the staged hand spell selected-looking.
     *
     * @param {object} args
     * @returns {Promise<void>}
     */
    async showHighNoonLearnSpellSelectDude(args) {
        this.clearLearnSpellDudeUi();
        if (!this.bga.players.isCurrentPlayerActive()) {
            this.clearHandStagedLearnSpellHighlight();
            return;
        }

        // WHY: onEnteringState and onUpdateActionButtons both invoke this async method.
        // A sequence token drops any superseded or post-leave continuation after await.
        const seq = (this._learnSpellDudeUiSeq = (this._learnSpellDudeUiSeq || 0) + 1);

        const hand = this.asCardList(this.gamedatas?.hand);
        if (hand.length > 0) {
            await this.showPlayHand(hand);
        }
        if (this._learnSpellDudeUiSeq !== seq || !this.bga.players.isCurrentPlayerActive()) {
            return;
        }

        const ids = Array.isArray(args?.attachableDudeIds)
            ? args.attachableDudeIds.map((id) => Number(id))
            : [];
        this._learnSpellAttachableIds = new Set(ids);
        this._learnSpellSelectedDudeId = null;
        this._learnSpellStagedSpellId = Number(args?.spellId || 0) || null;
        this.applyHandStagedLearnSpellHighlight();
        this.applyLearnSpellDudeHighlights();
        this.refreshHighNoonLearnSpellSelectDudeButtons();
    }

    clearHighNoonLearnSpellSelectDude() {
        this.clearLearnSpellDudeUi();
        this.clearHandStagedLearnSpellHighlight();
    }

    clearLearnSpellDudeUi() {
        this._learnSpellDudeUiSeq = (this._learnSpellDudeUiSeq || 0) + 1;
        document.querySelectorAll('.dt-learn-spell-selectable, .dt-learn-spell-selected').forEach((el) => {
            el.classList.remove('dt-learn-spell-selectable', 'dt-learn-spell-selected');
            if (el._dtLearnSpellClick) {
                el.removeEventListener('click', el._dtLearnSpellClick);
                delete el._dtLearnSpellClick;
            }
        });
        this._learnSpellAttachableIds = null;
        this._learnSpellSelectedDudeId = null;
        this._learnSpellStagedSpellId = null;
    }

    applyHandStagedLearnSpellHighlight() {
        if (!this.startingHand || !this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const stagedId = Number(this._learnSpellStagedSpellId || 0);
        if (stagedId <= 0) {
            this.clearHandStagedLearnSpellHighlight();
            return;
        }
        this.startingHand.setSelectionMode('none');
        const cards = this.startingHand.getCards?.() || [];
        cards.forEach((card) => {
            const el = this.getHandCardElement(card);
            if (!el) {
                return;
            }
            const isStaged = Number(card.id) === stagedId;
            el.classList.toggle('dt-hand-staged', isStaged);
            el.classList.toggle('dt-hand-disabled', !isStaged);
            el.classList.remove('dt-hand-buildable');
            if (isStaged) {
                el.removeAttribute('aria-disabled');
            } else {
                el.setAttribute('aria-disabled', 'true');
            }
        });
    }

    clearHandStagedLearnSpellHighlight() {
        if (!this.startingHand) {
            return;
        }
        const cards = this.startingHand.getCards?.() || [];
        cards.forEach((card) => {
            const el = this.getHandCardElement(card);
            if (!el) {
                return;
            }
            el.classList.remove('dt-hand-staged', 'dt-hand-disabled', 'dt-hand-buildable');
            el.removeAttribute('aria-disabled');
        });
    }

    applyLearnSpellDudeHighlights() {
        const selectable = this._learnSpellAttachableIds || new Set();
        selectable.forEach((id) => {
            const target = this.getDudeHighlightElement(id);
            if (!target) {
                return;
            }
            if (target._dtLearnSpellClick) {
                target.removeEventListener('click', target._dtLearnSpellClick);
                delete target._dtLearnSpellClick;
            }
            target.classList.add('dt-learn-spell-selectable');
            if (this._learnSpellSelectedDudeId === id) {
                target.classList.add('dt-learn-spell-selected');
            }
            const handler = (event) => {
                event.preventDefault();
                event.stopPropagation();
                this._learnSpellSelectedDudeId = id;
                document.querySelectorAll('.dt-learn-spell-selected').forEach((node) => {
                    node.classList.remove('dt-learn-spell-selected');
                });
                target.classList.add('dt-learn-spell-selected');
                this.refreshHighNoonLearnSpellSelectDudeButtons();
            };
            target._dtLearnSpellClick = handler;
            target.addEventListener('click', handler);
        });
    }

    refreshHighNoonLearnSpellSelectDudeButtons() {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.statusBar.removeActionButtons();
        this.bga.statusBar.addActionButton(_('Cancel'), () => this.onCancelLearnSpell(), {
            id: 'actCancelLearnSpellDude-btn',
            color: 'alert',
        });
        if (this._learnSpellSelectedDudeId) {
            this.bga.statusBar.addActionButton(_('Confirm'), () => this.onAttachLearnSpell(), {
                id: 'actAttachLearnSpell-btn',
            });
        }
    }

    /**
     * highNoonInventGadgetSelectGadget: highlight inventable Gadgets in hand; disable the rest.
     */
    async showHighNoonInventGadgetHand(args) {
        const resolved = this.resolveHighNoonArgs(args || {});
        await this.showPlayHand(resolved.hand);
        if (!this.startingHand) {
            return;
        }
        this._highNoonArgs = args || {};
        this._highNoonInventableGadgetIds = new Set(resolved.inventableGadgetIds);
        this._highNoonCanInventGadget = resolved.canInventGadget;

        if (!this.bga.players.isCurrentPlayerActive()) {
            this.clearHandInventGadgetHighlights();
            this.startingHand.setSelectionMode?.('none');
            return;
        }

        if (typeof this.startingHand.setSelectionMode === 'function') {
            // WHY: Replace onSelectionChange before setSelectionMode/unselectAll so a stale
            // default handler (updateStartingDudesTitle) cannot fire and clobber the state title.
            this.startingHand.onSelectionChange = () => {
                const selected = this.startingHand.getSelection?.() || [];
                if (
                    selected.length === 1 &&
                    this._highNoonInventableGadgetIds &&
                    !this._highNoonInventableGadgetIds.has(Number(selected[0].id))
                ) {
                    if (typeof this.startingHand.unselectCard === 'function') {
                        this.startingHand.unselectCard(selected[0]);
                    } else if (typeof this.startingHand.unselectAll === 'function') {
                        this.startingHand.unselectAll();
                    }
                    return;
                }
                this.refreshHighNoonInventGadgetSelectGadgetButtons();
            };
            this.startingHand.setSelectionMode('single');
            this.startingHand.unselectAll?.();
        }
        this.applyHandInventGadgetHighlights();
        this.refreshHighNoonInventGadgetSelectGadgetButtons();
    }

    clearHighNoonInventGadgetHand() {
        this.clearHandInventGadgetHighlights();
        if (this.startingHand) {
            this.startingHand.onSelectionChange = null;
            this.startingHand.setSelectionMode?.('none');
            this.startingHand.unselectAll?.();
        }
        ['actSelectInventGadget-btn', 'actCancelInventGadget-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
        this._highNoonCanInventGadget = false;
    }

    applyHandInventGadgetHighlights() {
        if (!this.startingHand || typeof this.startingHand.getCards !== 'function') {
            return;
        }
        const inventable = this._highNoonInventableGadgetIds || new Set();
        (this.startingHand.getCards() || []).forEach((card) => {
            const el = this.getHandCardElement(card);
            if (!el) {
                return;
            }
            const ok = inventable.has(Number(card.id));
            el.classList.toggle('dt-hand-buildable', ok);
            el.classList.toggle('dt-hand-disabled', !ok);
            if (ok) {
                el.removeAttribute('aria-disabled');
            } else {
                el.setAttribute('aria-disabled', 'true');
                this.startingHand.unselectCard?.(card);
            }
        });
    }

    clearHandInventGadgetHighlights() {
        if (!this.startingHand || typeof this.startingHand.getCards !== 'function') {
            return;
        }
        (this.startingHand.getCards() || []).forEach((card) => {
            const el = this.getHandCardElement(card);
            if (el) {
                el.classList.remove('dt-hand-buildable', 'dt-hand-disabled', 'dt-hand-staged');
                el.removeAttribute('aria-disabled');
            }
        });
    }

    refreshHighNoonInventGadgetSelectGadgetButtons() {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        ['actSelectInventGadget-btn', 'actCancelInventGadget-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
        this.bga.statusBar.addActionButton(_('Cancel'), () => this.onCancelInventGadget(), {
            id: 'actCancelInventGadget-btn',
            color: 'alert',
        });
        const selected = this.startingHand?.getSelection?.() || [];
        const inventable = this._highNoonInventableGadgetIds || new Set();
        if (selected.length === 1 && inventable.has(Number(selected[0].id))) {
            this.bga.statusBar.addActionButton(_('Confirm'), () => this.onSelectInventGadget(), {
                id: 'actSelectInventGadget-btn',
            });
        }
    }

    async showHighNoonInventGadgetSelectInventor(args) {
        this.clearInventGadgetInventorUi();
        this.clearHandStagedInventGadgetHighlight();
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const seq = (this._inventGadgetUiSeq = (this._inventGadgetUiSeq || 0) + 1);
        const hand = this.asCardList(this.gamedatas?.hand);
        if (hand.length > 0) {
            await this.showPlayHand(hand);
        }
        if (this._inventGadgetUiSeq !== seq || !this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const ids = Array.isArray(args?.inventorDudeIds)
            ? args.inventorDudeIds.map((id) => Number(id)).filter((id) => id > 0)
            : [];
        this._inventGadgetInventorIds = new Set(ids);
        this._inventGadgetSelectedDudeId = null;
        this._inventGadgetStagedId = Number(args?.gadgetId || 0) || null;
        this.applyHandStagedInventGadgetHighlight();
        this.applyInventGadgetInventorHighlights();
        this.refreshHighNoonInventGadgetSelectInventorButtons();
    }

    clearHighNoonInventGadgetSelectInventor() {
        this.clearInventGadgetInventorUi();
        this.clearHandStagedInventGadgetHighlight();
    }

    clearInventGadgetInventorUi() {
        this._inventGadgetUiSeq = (this._inventGadgetUiSeq || 0) + 1;
        document.querySelectorAll('.dt-learn-spell-selectable, .dt-learn-spell-selected').forEach((el) => {
            if (el._dtInventGadgetClick) {
                el.removeEventListener('click', el._dtInventGadgetClick);
                delete el._dtInventGadgetClick;
            }
            el.classList.remove('dt-learn-spell-selectable', 'dt-learn-spell-selected');
        });
        ['actConfirmInventGadget-btn', 'actCancelInventGadgetInventor-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
        this._inventGadgetInventorIds = null;
        this._inventGadgetSelectedDudeId = null;
        this._inventGadgetStagedId = null;
    }

    applyHandStagedInventGadgetHighlight() {
        if (!this.startingHand || typeof this.startingHand.getCards !== 'function') {
            return;
        }
        const stagedId = Number(this._inventGadgetStagedId || 0);
        if (!stagedId) {
            this.clearHandStagedInventGadgetHighlight();
            return;
        }
        (this.startingHand.getCards() || []).forEach((card) => {
            const el = this.getHandCardElement(card);
            if (!el) {
                return;
            }
            const isStaged = Number(card.id) === stagedId;
            el.classList.toggle('dt-hand-staged', isStaged);
            el.classList.toggle('dt-hand-disabled', !isStaged);
            if (isStaged) {
                el.removeAttribute('aria-disabled');
            } else {
                el.setAttribute('aria-disabled', 'true');
            }
        });
    }

    clearHandStagedInventGadgetHighlight() {
        if (!this.startingHand || typeof this.startingHand.getCards !== 'function') {
            return;
        }
        (this.startingHand.getCards() || []).forEach((card) => {
            const el = this.getHandCardElement(card);
            if (el) {
                el.classList.remove('dt-hand-staged', 'dt-hand-disabled');
                el.removeAttribute('aria-disabled');
            }
        });
    }

    applyInventGadgetInventorHighlights() {
        const selectable = this._inventGadgetInventorIds || new Set();
        selectable.forEach((id) => {
            const target = this.getDudeHighlightElement?.(id);
            if (!target) {
                return;
            }
            // WHY: onEnteringState and onUpdateActionButtons both invoke async
            // showHighNoonInventGadgetSelectInventor; remove any prior listener
            // before re-binding so two handlers don't stack and immediately
            // toggle the selection back off on a single click.
            if (target._dtInventGadgetClick) {
                target.removeEventListener('click', target._dtInventGadgetClick);
                delete target._dtInventGadgetClick;
            }
            target.classList.add('dt-learn-spell-selectable');
            if (this._inventGadgetSelectedDudeId === id) {
                target.classList.add('dt-learn-spell-selected');
            }
            const handler = (evt) => {
                evt.preventDefault();
                evt.stopPropagation();
                if (this._inventGadgetSelectedDudeId === id) {
                    this._inventGadgetSelectedDudeId = null;
                    target.classList.remove('dt-learn-spell-selected');
                    this.refreshHighNoonInventGadgetSelectInventorButtons();
                    return;
                }
                this._inventGadgetSelectedDudeId = id;
                document.querySelectorAll('.dt-learn-spell-selected').forEach((node) => {
                    node.classList.remove('dt-learn-spell-selected');
                });
                target.classList.add('dt-learn-spell-selected');
                this.refreshHighNoonInventGadgetSelectInventorButtons();
            };
            target._dtInventGadgetClick = handler;
            target.addEventListener('click', handler);
        });
    }

    refreshHighNoonInventGadgetSelectInventorButtons() {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        ['actConfirmInventGadget-btn', 'actCancelInventGadgetInventor-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
        this.bga.statusBar.addActionButton(_('Cancel'), () => this.onCancelInventGadget(), {
            id: 'actCancelInventGadgetInventor-btn',
            color: 'alert',
        });
        if (this._inventGadgetSelectedDudeId) {
            this.bga.statusBar.addActionButton(_('Confirm'), () => this.onConfirmInventGadget(), {
                id: 'actConfirmInventGadget-btn',
            });
        }
    }

    showHighNoonInventGadgetJoker(args) {
        this.clearHighNoonInventGadgetJoker();
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const labels = ['A', '2', '3', '4', '5', '6', '7', '8', '9', '10', 'J', 'Q', 'K'];
        labels.forEach((label, idx) => {
            const val = idx + 1;
            this.bga.statusBar.addActionButton(label, () => this.onChooseInventGadgetJokerValue(val), {
                id: `actInventGadgetJoker-${val}-btn`,
            });
        });
    }

    clearHighNoonInventGadgetJoker() {
        for (let v = 1; v <= 13; v++) {
            document.getElementById(`actInventGadgetJoker-${v}-btn`)?.remove();
        }
    }

    showHighNoonInventGadgetPlaceDeed(args) {
        this.clearHighNoonInventGadgetPlaceDeed();
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.statusBar.addActionButton(_('Left of Outfit'), () => this.onPlaceInventedDeed('left'), {
            id: 'actPlaceInventedDeedLeft-btn',
        });
        this.bga.statusBar.addActionButton(_('Right of Outfit'), () => this.onPlaceInventedDeed('right'), {
            id: 'actPlaceInventedDeedRight-btn',
        });
    }

    clearHighNoonInventGadgetPlaceDeed() {
        ['actPlaceInventedDeedLeft-btn', 'actPlaceInventedDeedRight-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
    }

    /**
     * @param {object} card
     * @returns {HTMLElement|null}
     */
    getHandCardElement(card) {
        if (!card) {
            return null;
        }
        if (this.startingHand?.getCardElement) {
            const el = this.startingHand.getCardElement(card);
            if (el) {
                return el;
            }
        }
        if (this.cardsManager?.getCardElement) {
            const el = this.cardsManager.getCardElement(card);
            if (el) {
                return el;
            }
        }
        return (
            document.getElementById('bga-cards_card_' + card.id) ||
            document.querySelector(`[data-card-id="${card.id}"]`) ||
            null
        );
    }

    /**
     * Play Deed / Buy Goods / Recruit Dude / Move Dude (when legal) + Pass.
     */
    refreshHighNoonActionButtons() {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }

        [
            'actPlayDeed-btn',
            'actBuyGoods-btn',
            'actLearnSpell-btn',
            'actInventGadget-btn',
            'actRecruitDude-btn',
            'actMoveDude-btn',
            'actTradeGoods-btn',
            'actCallOutDude-btn',
            'actActin-btn',
            'actHighNoonPass-btn',
        ].forEach((id) => {
            document.getElementById(id)?.remove();
        });

        if (this._highNoonArgs) {
            const resolved = this.resolveHighNoonArgs(this._highNoonArgs);
            this._highNoonBuildableIds = new Set(resolved.buildableDeedIds);
            this._highNoonBuyableGoodsIds = new Set(resolved.buyableGoodsIds);
            this._highNoonLearnableSpellIds = new Set(resolved.learnableSpellIds);
            this._highNoonInventableGadgetIds = new Set(resolved.inventableGadgetIds);
            this._highNoonRecruitableDudeIds = new Set(resolved.recruitableDudeIds);
            this._highNoonCanPlayDeed = resolved.canPlayDeed;
            this._highNoonCanBuyGoods = resolved.canBuyGoods;
            this._highNoonCanLearnSpell = resolved.canLearnSpell;
            this._highNoonCanInventGadget = resolved.canInventGadget;
            this._highNoonCanRecruitDude = resolved.canRecruitDude;
            this._highNoonCanMoveDude = resolved.canMoveDude;
            this._highNoonCanTradeGoods = resolved.canTradeGoods;
            this._highNoonCanCallOutDude = resolved.canCallOutDude;
            this._highNoonCanActin = resolved.canActin;
            this._highNoonMovableDudeIds = new Set(resolved.movableDudeIds);
            this._highNoonTradeLocations = resolved.tradeLocations;
            this._highNoonCallOutLeaderIds = new Set(resolved.callOutLeaderIds);
        }

        const canPlayDeed =
            this._highNoonCanPlayDeed === true ||
            (this._highNoonBuildableIds?.size ?? 0) > 0;
        // WHY: Require both the server flag and a non-empty buyable list.
        const canBuyGoods =
            this._highNoonCanBuyGoods === true &&
            (this._highNoonBuyableGoodsIds?.size ?? 0) > 0;
        // WHY: Require both the server flag and a non-empty learnable list.
        const canLearnSpell =
            this._highNoonCanLearnSpell === true &&
            (this._highNoonLearnableSpellIds?.size ?? 0) > 0;
        // WHY: Require both the server flag and a non-empty inventable list.
        const canInventGadget =
            this._highNoonCanInventGadget === true &&
            (this._highNoonInventableGadgetIds?.size ?? 0) > 0;
        // WHY: Require both the server flag and a non-empty recruitable list.
        const canRecruitDude =
            this._highNoonCanRecruitDude === true &&
            (this._highNoonRecruitableDudeIds?.size ?? 0) > 0;
        // WHY: Require both the server flag and a non-empty id list.
        const canMoveDude =
            this._highNoonCanMoveDude === true &&
            (this._highNoonMovableDudeIds?.size ?? 0) > 0;
        const canTradeGoods =
            this._highNoonCanTradeGoods === true &&
            (this._highNoonTradeLocations?.length ?? 0) > 0;
        const canCallOutDude =
            this._highNoonCanCallOutDude === true &&
            (this._highNoonCallOutLeaderIds?.size ?? 0) > 0;
        const canActin = this._highNoonCanActin === true;

        // WHY: No deed in hand, or none affordable → no Play Deed button.
        if (canPlayDeed) {
            this.bga.statusBar.addActionButton(_('Play Deed'), () => this.onPlayDeed(), {
                id: 'actPlayDeed-btn',
            });
        }
        if (canBuyGoods) {
            this.bga.statusBar.addActionButton(_('Buy Goods'), () => this.onBuyGoods(), {
                id: 'actBuyGoods-btn',
            });
        }
        if (canLearnSpell) {
            this.bga.statusBar.addActionButton(_('Learn Spell'), () => this.onLearnSpell(), {
                id: 'actLearnSpell-btn',
            });
        }
        if (canInventGadget) {
            this.bga.statusBar.addActionButton(_('Invent Gadget'), () => this.onInventGadget(), {
                id: 'actInventGadget-btn',
            });
        }
        if (canRecruitDude) {
            this.bga.statusBar.addActionButton(_('Recruit Dude'), () => this.onRecruitDude(), {
                id: 'actRecruitDude-btn',
            });
        }
        if (canMoveDude) {
            this.bga.statusBar.addActionButton(_('Move Dude'), () => this.onMoveDude(), {
                id: 'actMoveDude-btn',
            });
        }
        if (canTradeGoods) {
            this.bga.statusBar.addActionButton(_('Trade Goods'), () => this.onTradeGoods(), {
                id: 'actTradeGoods-btn',
            });
        }
        if (canCallOutDude) {
            this.bga.statusBar.addActionButton(_('Call Out'), () => this.onCallOutDude(), {
                id: 'actCallOutDude-btn',
            });
        }
        if (canActin) {
            this.bga.statusBar.addActionButton(_("Actin'"), () => this.onActin(), {
                id: 'actActin-btn',
            });
        }
        this.bga.statusBar.addActionButton(_('Pass'), () => this.onConfirmHighNoonPass(), {
            id: 'actHighNoonPass-btn',
            color: 'alert',
        });
    }

    /**
     * Actin' choose-action list (7s highDramaInPlayActionChooseAction).
     * WHY: onUpdateActionButtons gets `_private` flattened from `_private.active`.
     *
     * @param {object} args
     */
    refreshHighNoonActinChooseActionButtons(args) {
        this.clearHighNoonActinChooseAction();
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }

        // 7s: args._private.actions (BGA merges active private for the acting player).
        const actions = Array.isArray(args?._private?.actions)
            ? args._private.actions
            : Array.isArray(args?.actions)
              ? args.actions
              : [];
        this.bga.statusBar.addActionButton(_('Back'), () => this.onCancelActin(), {
            id: 'actBack-actin-choose-btn',
            color: 'alert',
        });
        actions.forEach((action) => {
            const id = String(action?.id || '');
            if (!id) {
                return;
            }
            let label = action?.name || action?.shortName || id;
            if (action?.fromHand) {
                const cost = Number(action?.cost || 0);
                label = `${label} (${cost} GR)`;
            }
            this.bga.statusBar.addActionButton(_(label), () => this.onHighNoonActinChosen(id), {
                id: `actHighNoonActinChosen-${id}-btn`,
            });
        });
    }

    /**
     * Hand Action — choose Job leader (unbooted Dude).
     *
     * @param {object} args
     */
    showHighNoonInHandActionChooseLeader(args) {
        this.clearHighNoonInHandActionChooseLeader();
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const ids = Array.isArray(args?.leaderIds) ? args.leaderIds.map((id) => Number(id)) : [];
        this._inHandLeaderIds = new Set(ids);
        this._inHandLeaderSelectedId = null;
        // WHY: Cost lives on Confirm here — no separate pay seat (stash deduct is atomic).
        this._inHandActionCost = Number(args?.cost || 0);
        // WHY: The Action card is still in hand until pay+announce — white = locked-in context
        // (same vocabulary as Call Out leader/mark), so the player sees which card they're playing.
        this.applyHandActionContextHighlight(args?.cardId);
        ids.forEach((id) => {
            const target = this.getDudeHighlightElement(id);
            if (!target) {
                return;
            }
            target.classList.add('dt-actin-selectable');
            const handler = (event) => {
                event.preventDefault();
                event.stopPropagation();
                this._inHandLeaderSelectedId = id;
                document.querySelectorAll('.dt-actin-selected').forEach((node) => {
                    node.classList.remove('dt-actin-selected');
                });
                target.classList.add('dt-actin-selected');
                this.refreshHighNoonInHandActionChooseLeaderButtons();
            };
            target._dtInHandLeaderClick = handler;
            target.addEventListener('click', handler);
        });
        this.refreshHighNoonInHandActionChooseLeaderButtons();
    }

    refreshHighNoonInHandActionChooseLeaderButtons() {
        ['actSelectInHandActionLeader-btn', 'actBack-inhand-leader-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const cost = Number(this._inHandActionCost || 0);
        const label =
            cost > 0
                ? _('Pay ${cost} Ghost Rock').replace('${cost}', String(cost))
                : _('Confirm');
        this.bga.statusBar.addActionButton(label, () => this.onSelectInHandActionLeader(), {
            id: 'actSelectInHandActionLeader-btn',
        });
        // WHY: Keep the button visible; BGA `disabled` class greys it out until a leader is picked.
        if (!this._inHandLeaderSelectedId) {
            document.getElementById('actSelectInHandActionLeader-btn')?.classList.add('disabled');
        }
        this.bga.statusBar.addActionButton(_('Back'), () => this.onCancelActin(), {
            id: 'actBack-inhand-leader-btn',
            color: 'alert',
        });
    }

    /**
     * White-highlight the hand Action card being played (not clickable context).
     * Active player only — never touch an opponent's private hand chrome.
     *
     * @param {number|string|null|undefined} cardId
     */
    applyHandActionContextHighlight(cardId, remounted = false) {
        this.clearHandActionContextHighlight();
        const id = Number(cardId);
        if (!id || !this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const card = (this.startingHand?.getCards?.() || []).find((c) => Number(c.id) === id);
        const el = card ? this.getHandCardElement(card) : null;
        if (!el) {
            // WHY: Reconnect straight into this state — hand stock may not be mounted yet.
            // Mount once from gamedatas, then retry; `remounted` stops an endless loop.
            const hand = this.asCardList(this.gamedatas?.hand);
            if (!remounted && hand.some((c) => Number(c.id) === id)) {
                void this.showPlayHand(hand).then(() => {
                    if (this._inHandLeaderIds) {
                        this.applyHandActionContextHighlight(id, true);
                    }
                });
            }
            return;
        }
        el.classList.add('dt-hand-action-context');
        this._handActionContextCardId = id;
    }

    clearHandActionContextHighlight() {
        document.querySelectorAll('.dt-hand-action-context').forEach((el) => {
            el.classList.remove('dt-hand-action-context');
        });
        this._handActionContextCardId = null;
    }

    clearHighNoonInHandActionChooseLeader() {
        this.clearHandActionContextHighlight();
        document.querySelectorAll('.dt-actin-selectable, .dt-actin-selected').forEach((el) => {
            el.classList.remove('dt-actin-selectable', 'dt-actin-selected');
            if (el._dtInHandLeaderClick) {
                el.removeEventListener('click', el._dtInHandLeaderClick);
                delete el._dtInHandLeaderClick;
            }
        });
        ['actSelectInHandActionLeader-btn', 'actBack-inhand-leader-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
        this._inHandLeaderIds = null;
        this._inHandLeaderSelectedId = null;
        this._inHandActionCost = 0;
    }

    /**
     * Job posse formation (leader steps or mark oppose).
     *
     * @param {object} args
     */
    showJobFormPosse(args) {
        this.clearJobFormPosse();
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const ids = Array.isArray(args?.joinableDudeIds)
            ? args.joinableDudeIds.map((id) => Number(id))
            : [];
        this._jobPosseJoinableIds = new Set(ids);
        this._jobPosseSelectedId = null;
        this._jobPosseRemoveId = null;

        // Dudes already in the forming side's posse: white (locked-in context, same cue as
        // Call Out). The job leader is white but not removable (not in removableDudeIds).
        const posseSource = (args?.side || 'leader') === 'mark' ? args?.mark_posse : args?.leader_posse;
        const posseIds = Array.isArray(posseSource) ? posseSource.map((id) => Number(id)) : [];
        const removableIds = new Set(
            Array.isArray(args?.removableDudeIds)
                ? args.removableDudeIds.map((id) => Number(id))
                : []
        );
        this._jobPosseRemovableIds = removableIds;
        const clearPicks = () => {
            document.querySelectorAll('.dt-actin-selected').forEach((node) => {
                node.classList.remove('dt-actin-selected');
            });
        };
        posseIds.forEach((id) => {
            const target = this.getDudeHighlightElement(id);
            if (!target) {
                return;
            }
            target.classList.add('dt-job-posse-member');
            if (!removableIds.has(id)) {
                return;
            }
            const handler = (event) => {
                event.preventDefault();
                event.stopPropagation();
                clearPicks();
                this._jobPosseSelectedId = null;
                this._jobPosseRemoveId = id;
                target.classList.add('dt-actin-selected');
                this.refreshJobFormPosseButtons(args);
            };
            target._dtJobPosseClick = handler;
            target.addEventListener('click', handler);
        });

        ids.forEach((id) => {
            const target = this.getDudeHighlightElement(id);
            if (!target) {
                return;
            }
            target.classList.add('dt-actin-selectable');
            const handler = (event) => {
                event.preventDefault();
                event.stopPropagation();
                clearPicks();
                this._jobPosseRemoveId = null;
                this._jobPosseSelectedId = id;
                target.classList.add('dt-actin-selected');
                this.refreshJobFormPosseButtons(args);
            };
            target._dtJobPosseClick = handler;
            target.addEventListener('click', handler);
        });
        this.refreshJobFormPosseButtons(args);
    }

    refreshJobFormPosseButtons(args) {
        ['actJoinJobPosse-btn', 'actLeaveJobPosse-btn', 'actDoneFormingJobPosse-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const posseSource = (args?.side || 'leader') === 'mark' ? args?.mark_posse : args?.leader_posse;
        const posseCount = Array.isArray(posseSource) ? posseSource.length : 0;
        // WHY: The done button is added last so it is always the final button on the row.
        const doneLabel = _('Confirm Posse Choices (${count})').replace('${count}', String(posseCount));
        // WHY: Always show Join Posse (like shootout form) so new players see the
        // action; BGA `disabled` greys it until a Dude is picked.
        this.bga.statusBar.addActionButton(_('Join Posse'), () => this.onJoinJobPosse(), {
            id: 'actJoinJobPosse-btn',
        });
        if (!this._jobPosseSelectedId) {
            document.getElementById('actJoinJobPosse-btn')?.classList.add('disabled');
        }
        // Take a picked posse member back out (never the job leader).
        if (this._jobPosseRemovableIds?.size) {
            this.bga.statusBar.addActionButton(
                _('Remove from Posse'),
                () => this.onLeaveJobPosse(),
                { id: 'actLeaveJobPosse-btn', color: 'secondary' }
            );
            if (!this._jobPosseRemoveId) {
                document.getElementById('actLeaveJobPosse-btn')?.classList.add('disabled');
            }
        }
        this.bga.statusBar.addActionButton(doneLabel, () => this.onDoneFormingJobPosse(), {
            id: 'actDoneFormingJobPosse-btn',
            color: 'alert',
        });
    }

    clearJobFormPosse() {
        document
            .querySelectorAll('.dt-actin-selectable, .dt-actin-selected, .dt-job-posse-member')
            .forEach((el) => {
                el.classList.remove('dt-actin-selectable', 'dt-actin-selected', 'dt-job-posse-member');
                if (el._dtJobPosseClick) {
                    el.removeEventListener('click', el._dtJobPosseClick);
                    delete el._dtJobPosseClick;
                }
            });
        ['actJoinJobPosse-btn', 'actLeaveJobPosse-btn', 'actDoneFormingJobPosse-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
        this._jobPosseJoinableIds = null;
        this._jobPosseRemovableIds = null;
        this._jobPosseSelectedId = null;
        this._jobPosseRemoveId = null;
    }

    clearHighNoonActinChooseAction() {
        document.querySelectorAll('[id^="actHighNoonActinChosen-"]').forEach((el) => el.remove());
        document.getElementById('actBack-actin-choose-btn')?.remove();
    }

    /**
     * Highlight movable Dudes; Confirm once one is selected.
     *
     * @param {object} args
     */
    showHighNoonMoveSelectDude(args) {
        this.clearMoveDudeUi();
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const ids = Array.isArray(args?.movableDudeIds)
            ? args.movableDudeIds.map((id) => Number(id))
            : [];
        this._moveDudeSelectableIds = new Set(ids);
        this._moveDudeSelectedId = null;
        this.applyMoveDudeHighlights();
        this.refreshHighNoonMoveSelectDudeButtons();
    }

    clearHighNoonMoveSelectDude() {
        this.clearMoveDudeUi();
    }

    /**
     * Highlight legal destinations for the staged Dude.
     *
     * @param {object} args
     */
    showHighNoonMoveSelectDestination(args) {
        this.clearMoveDudeUi();
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const destinations = Array.isArray(args?.destinations) ? args.destinations : [];
        this._moveDudeDestinations = destinations;
        this._moveDudeSelectedDestination = null;
        this._moveDudeSelectedId = Number(args?.dudeId || 0) || null;
        // WHY: Keep the staged mover yellow while picking a location (Buy Goods
        // staged-hand pattern). Separate from destination .dt-move-selected so
        // clicking a seat does not clear the Dude outline.
        this.applyMoveDudeContextHighlight();
        this.applyMoveDestinationHighlights();
        this.refreshHighNoonMoveSelectDestinationButtons();
    }

    clearHighNoonMoveSelectDestination() {
        this.clearMoveDudeUi();
    }

    clearMoveDudeUi() {
        // Include [data-move-location] so destination *seats* (click hosts) clear
        // even when the yellow outline lives on the deed/Outfit card instead.
        document
            .querySelectorAll(
                '.dt-move-selectable, .dt-move-selected, .dt-move-context, [data-move-location]'
            )
            .forEach((el) => {
                el.classList.remove('dt-move-selectable', 'dt-move-selected', 'dt-move-context');
                el.removeAttribute('data-move-location');
                if (el._dtMoveClick) {
                    el.removeEventListener('click', el._dtMoveClick);
                    delete el._dtMoveClick;
                }
            });
        this._moveDudeSelectableIds = null;
        this._moveDudeSelectedId = null;
        this._moveDudeDestinations = null;
        this._moveDudeSelectedDestination = null;
    }

    /** Yellow reminder on the locked-in mover during destination pick. */
    applyMoveDudeContextHighlight() {
        const id = this._moveDudeSelectedId;
        if (!id) {
            return;
        }
        const target = this.getDudeHighlightElement(id);
        if (!target) {
            return;
        }
        target.classList.add('dt-move-context');
    }

    applyMoveDudeHighlights() {
        const selectable = this._moveDudeSelectableIds || new Set();
        selectable.forEach((id) => {
            // Visual on the card so booted rotate is in the outline silhouette.
            const target = this.getDudeHighlightElement(id);
            if (!target) {
                return;
            }
            target.classList.add('dt-move-selectable');
            if (this._moveDudeSelectedId === id) {
                target.classList.add('dt-move-selected');
            }
            const handler = (event) => {
                event.preventDefault();
                event.stopPropagation();
                this._moveDudeSelectedId = id;
                document.querySelectorAll('.dt-move-selected').forEach((node) => {
                    node.classList.remove('dt-move-selected');
                });
                target.classList.add('dt-move-selected');
                this.refreshHighNoonMoveSelectDudeButtons();
            };
            target._dtMoveClick = handler;
            target.addEventListener('click', handler);
        });
    }

    applyMoveDestinationHighlights() {
        const destinations = this._moveDudeDestinations || [];
        destinations.forEach((dest) => {
            // Seat = click host (stack / TS frame). Paint = rounded card face when
            // a deed/Outfit anchor exists — see getPlayLocationHighlightElement WHY.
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
                // Only destination paints — leave .dt-move-context on the Dude.
                document.querySelectorAll('[data-move-location].dt-move-selected').forEach((node) => {
                    node.classList.remove('dt-move-selected');
                });
                paint.classList.add('dt-move-selected');
                this.refreshHighNoonMoveSelectDestinationButtons();
            };
            if (seat._dtMoveClick) {
                seat.removeEventListener('click', seat._dtMoveClick);
            }
            seat._dtMoveClick = handler;
            seat.addEventListener('click', handler);
        });
    }

    refreshHighNoonMoveSelectDudeButtons() {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        // WHY: removeActionButtons — getElementById only drops one node when the same
        // id was added twice (enter+update both called show); leftovers stay visible.
        this.bga.statusBar.removeActionButtons();
        this.bga.statusBar.addActionButton(_('Cancel'), () => this.onCancelMoveDude(), {
            id: 'actCancelMoveDude-btn',
            color: 'alert',
        });
        if (this._moveDudeSelectedId) {
            this.bga.statusBar.addActionButton(_('Confirm'), () => this.onSelectMoveDude(), {
                id: 'actSelectMoveDude-btn',
            });
        }
    }

    refreshHighNoonMoveSelectDestinationButtons() {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.statusBar.removeActionButtons();
        this.bga.statusBar.addActionButton(_('Cancel'), () => this.onCancelMoveDude(), {
            id: 'actCancelMoveDestination-btn',
            color: 'alert',
        });
        const dest = this._moveDudeSelectedDestination;
        if (!dest) {
            return;
        }
        const label = dest.willBoot ? _('Move (boots)') : _('Move (no boot)');
        this.bga.statusBar.addActionButton(label, () => this.onSelectMoveDestination(), {
            id: 'actSelectMoveDestination-btn',
        });
    }

    /**
     * Highlight locations that can start a Trade Goods play.
     *
     * @param {object} args
     */
    showHighNoonTradeSelectLocation(args) {
        this.clearTradeGoodsUi();
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this._tradeSelectableLocations = Array.isArray(args?.tradeLocations)
            ? args.tradeLocations
            : [];
        this._tradeSelectedLocation = null;
        this.applyTradeLocationHighlights();
        this.refreshHighNoonTradeSelectLocationButtons();
    }

    clearHighNoonTradeSelectLocation() {
        this.clearTradeGoodsUi();
    }

    /**
     * Highlight movable goods among all Dudes at the locked location.
     * Confirm moves one goods; Done ends the Noon play after ≥1 move.
     *
     * @param {object} args
     */
    showHighNoonTradeMoveGoods(args) {
        this.clearTradeGoodsUi();
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this._tradeMovableGoods = Array.isArray(args?.movableGoods) ? args.movableGoods : [];
        this._tradeMovesThisPlay = Number(args?.movesThisPlay || 0);
        this._tradeSelectedGoods = null;
        this.applyTradeGoodsHighlights();
        this.refreshHighNoonTradeMoveGoodsButtons();
    }

    clearHighNoonTradeMoveGoods() {
        this.clearTradeGoodsUi();
    }

    clearTradeGoodsUi() {
        this.clearTradeDestinationHighlightsOnly();
        // Include [data-trade-location] so seat click-hosts clear when paint is on the card.
        document
            .querySelectorAll('.dt-trade-selectable, .dt-trade-selected, [data-trade-location]')
            .forEach((el) => {
                el.classList.remove('dt-trade-selectable', 'dt-trade-selected');
                el.removeAttribute('data-trade-location');
                if (el._dtTradeClick) {
                    el.removeEventListener('click', el._dtTradeClick);
                    delete el._dtTradeClick;
                }
            });
        this._tradeSelectableLocations = null;
        this._tradeSelectedLocation = null;
        this._tradeMovableGoods = null;
        this._tradeSelectedGoods = null;
        this._tradeMovesThisPlay = 0;
    }

    applyTradeLocationHighlights() {
        const locations = this._tradeSelectableLocations || [];
        locations.forEach((entry) => {
            const location = String(entry?.location || '').trim();
            if (!location) {
                return;
            }
            const seat = this.getPlayLocationElement(location);
            const paint = this.getPlayLocationHighlightElement(location) || seat;
            if (!seat || !paint) {
                return;
            }
            paint.classList.add('dt-trade-selectable');
            seat.dataset.tradeLocation = location;
            paint.dataset.tradeLocation = location;
            if (this._tradeSelectedLocation === location) {
                paint.classList.add('dt-trade-selected');
            }
            const handler = (event) => {
                event.preventDefault();
                event.stopPropagation();
                this._tradeSelectedLocation = location;
                document.querySelectorAll('.dt-trade-selected').forEach((node) => {
                    node.classList.remove('dt-trade-selected');
                });
                paint.classList.add('dt-trade-selected');
                this.refreshHighNoonTradeSelectLocationButtons();
            };
            // WHY: Replace any prior bind — overwriting _dtTradeClick without removeEventListener
            // leaves a ghost listener that double-fires refresh (Cancel/Confirm ×2).
            if (seat._dtTradeClick) {
                seat.removeEventListener('click', seat._dtTradeClick);
            }
            seat._dtTradeClick = handler;
            seat.addEventListener('click', handler);
        });
    }

    /**
     * Group flat {goodsId, toDudeId} rows; click goods, then destination if needed.
     */
    applyTradeGoodsHighlights() {
        const movable = this._tradeMovableGoods || [];
        /** @type {Map<number, {fromDudeId: number, toDudeIds: number[]}>} */
        const byGoods = new Map();
        movable.forEach((entry) => {
            const goodsId = Number(entry.goodsId);
            const fromDudeId = Number(entry.fromDudeId);
            const toDudeId = Number(entry.toDudeId);
            if (!goodsId || !toDudeId) {
                return;
            }
            const row = byGoods.get(goodsId) || { fromDudeId, toDudeIds: [] };
            if (!row.toDudeIds.includes(toDudeId)) {
                row.toDudeIds.push(toDudeId);
            }
            byGoods.set(goodsId, row);
        });

        const selectedGoodsId = Number(this._tradeSelectedGoods?.goodsId || 0);
        const selectedToDudeId = Number(this._tradeSelectedGoods?.toDudeId || 0);

        byGoods.forEach((info, goodsId) => {
            const el = document.getElementById('card-' + goodsId);
            if (!el) {
                return;
            }
            el.classList.add('dt-trade-selectable');
            if (selectedGoodsId === goodsId) {
                el.classList.add('dt-trade-selected');
            }
            const handler = (event) => {
                event.preventDefault();
                event.stopPropagation();
                const toDudeIds = info.toDudeIds;
                if (toDudeIds.length === 1) {
                    this._tradeSelectedGoods = {
                        goodsId,
                        fromDudeId: info.fromDudeId,
                        toDudeId: toDudeIds[0],
                    };
                } else {
                    this._tradeSelectedGoods = {
                        goodsId,
                        fromDudeId: info.fromDudeId,
                        toDudeId: null,
                    };
                }
                this.clearTradeDestinationHighlightsOnly();
                document.querySelectorAll('.dt-trade-selected').forEach((node) => {
                    node.classList.remove('dt-trade-selected');
                });
                el.classList.add('dt-trade-selected');
                if (toDudeIds.length > 1) {
                    this.applyTradeDestinationHighlights(toDudeIds);
                }
                this.refreshHighNoonTradeMoveGoodsButtons();
            };
            if (el._dtTradeClick) {
                el.removeEventListener('click', el._dtTradeClick);
            }
            el._dtTradeClick = handler;
            el.addEventListener('click', handler);
        });

        if (selectedGoodsId && !selectedToDudeId) {
            const info = byGoods.get(selectedGoodsId);
            if (info?.toDudeIds?.length > 1) {
                this.applyTradeDestinationHighlights(info.toDudeIds);
            }
        } else if (selectedToDudeId) {
            this.applyTradeDestinationHighlights([selectedToDudeId], selectedToDudeId);
        }
    }

    clearTradeDestinationHighlightsOnly() {
        document.querySelectorAll('.dt-card.dt-trade-dest, .dt-dude-art.dt-trade-dest').forEach((el) => {
            el.classList.remove('dt-trade-selectable', 'dt-trade-selected', 'dt-trade-dest');
            if (el._dtTradeDestClick) {
                el.removeEventListener('click', el._dtTradeDestClick);
                delete el._dtTradeDestClick;
            }
        });
    }

    /**
     * @param {number[]} toDudeIds
     * @param {number} [selectedId]
     */
    applyTradeDestinationHighlights(toDudeIds, selectedId = 0) {
        toDudeIds.forEach((id) => {
            const target = this.getDudeHighlightElement(id);
            if (!target) {
                return;
            }
            target.classList.add('dt-trade-selectable', 'dt-trade-dest');
            if (selectedId === id) {
                target.classList.add('dt-trade-selected');
            }
            const handler = (event) => {
                event.preventDefault();
                event.stopPropagation();
                if (!this._tradeSelectedGoods?.goodsId) {
                    return;
                }
                this._tradeSelectedGoods = {
                    ...this._tradeSelectedGoods,
                    toDudeId: id,
                };
                document.querySelectorAll('.dt-trade-dest.dt-trade-selected').forEach((node) => {
                    node.classList.remove('dt-trade-selected');
                });
                target.classList.add('dt-trade-selected');
                this.refreshHighNoonTradeMoveGoodsButtons();
            };
            if (target._dtTradeDestClick) {
                target.removeEventListener('click', target._dtTradeDestClick);
            }
            target._dtTradeDestClick = handler;
            target.addEventListener('click', handler);
        });
    }

    refreshHighNoonTradeSelectLocationButtons() {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        // WHY: removeActionButtons — getElementById only drops one node when the same
        // id was added twice (enter+update both called show); leftovers stay visible.
        this.bga.statusBar.removeActionButtons();
        this.bga.statusBar.addActionButton(_('Cancel'), () => this.onCancelTradeGoods(), {
            id: 'actCancelTradeGoods-btn',
            color: 'alert',
        });
        if (this._tradeSelectedLocation) {
            this.bga.statusBar.addActionButton(_('Confirm'), () => this.onSelectTradeLocation(), {
                id: 'actSelectTradeLocation-btn',
            });
        }
    }

    refreshHighNoonTradeMoveGoodsButtons() {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.statusBar.removeActionButtons();
        const moves = Number(this._tradeMovesThisPlay || 0);
        if (moves > 0) {
            this.bga.statusBar.addActionButton(_('Done'), () => this.onDoneTradeGoods(), {
                id: 'actDoneTradeGoods-btn',
            });
        } else {
            this.bga.statusBar.addActionButton(_('Cancel'), () => this.onCancelTradeGoods(), {
                id: 'actCancelTradeMove-btn',
                color: 'alert',
            });
        }
        if (this._tradeSelectedGoods?.goodsId && this._tradeSelectedGoods?.toDudeId) {
            this.bga.statusBar.addActionButton(_('Confirm'), () => this.onTradeMoveGoods(), {
                id: 'actTradeMoveGoods-btn',
            });
        }
    }

    /**
     * Cancel + Left/Right or Confirm once a buildable deed is selected.
     */
    refreshHighNoonBuildDeedButtons() {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }

        [
            'actBuildDeed-btn',
            'actBuildDeed-left-btn',
            'actBuildDeed-right-btn',
            'actCancelBuildDeed-btn',
        ].forEach((id) => {
            document.getElementById(id)?.remove();
        });

        this.bga.statusBar.addActionButton(_('Cancel'), () => this.onCancelBuildDeed(), {
            id: 'actCancelBuildDeed-btn',
            color: 'alert',
        });

        const selected = this.startingHand?.getSelection?.() || [];
        if (selected.length !== 1) {
            return;
        }
        const card = selected[0];
        if (card.type !== 'deed') {
            return;
        }
        if (this._highNoonBuildableIds && !this._highNoonBuildableIds.has(Number(card.id))) {
            return;
        }

        if (this.isOutOfTownDeed(card)) {
            this.bga.statusBar.addActionButton(_('Confirm'), () => this.onBuildDeed('outOfTown'), {
                id: 'actBuildDeed-btn',
            });
            return;
        }

        this.bga.statusBar.addActionButton(_('Left of Outfit'), () => this.onBuildDeed('left'), {
            id: 'actBuildDeed-left-btn',
        });
        this.bga.statusBar.addActionButton(_('Right of Outfit'), () => this.onBuildDeed('right'), {
            id: 'actBuildDeed-right-btn',
        });
    }

    /**
     * @param {object} card
     * @returns {boolean}
     */
    isOutOfTownDeed(card) {
        const keywords = card?.keywords || [];
        return keywords.some(
            (kw) => kw === 'Out of Town' || String(kw).startsWith('Out of Town ')
        );
    }

    /**
     * Show play hand + gambling (Lowball) hand stacked above it.
     *
     * @param {object} args
     * @returns {Promise<void>}
     */
    async showGamblinHands(args) {
        this.setPlayHandBlurred(true);
        const playHand = this.asCardList(args?.hand ?? this.gamedatas?.hand);
        const gamblingHand = this.asCardList(
            args?.gamblingHand ?? this.gamedatas?.gamblingHand
        );
        if (playHand.length > 0) {
            await this.showPlayHand(playHand);
            // showPlayHand may remount selection; keep Lowball-only interaction.
            this.setPlayHandBlurred(true);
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
     * @param {{ fromDeck?: boolean }} [options]
     * @returns {Promise<void>}
     */
    showGamblingHand(handOrArgs, options = {}) {
        const hand = Array.isArray(handOrArgs)
            ? handOrArgs
            : this.asCardList(handOrArgs?.hand ?? handOrArgs?.gamblingHand);
        const fromDeck = !!options?.fromDeck;
        this.gamedatas.gamblingHand = hand;
        return this.queueGamblingHandMutation(async () => {
            const row = document.getElementById('gambling-hand-row');
            if (row) {
                const open = hand.length > 0;
                row.style.display = open ? 'flex' : 'none';
                row.classList.toggle('gambling-hand-row-hidden', !open);
            }
            if (hand.length === 0) {
                return;
            }

            const wantsMobile = this.isStartingHandMobile();
            if (
                !this.gamblingHand ||
                wantsMobile !== this.gamblingHandIsMobile
            ) {
                await this.rebuildGamblingHandStock(hand, { fromDeck });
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
            const deckEl = fromDeck
                ? document.getElementById(
                      `${this.bga.players.getCurrentPlayerId()}-deck-count`
                  )
                : null;
            if (deckEl) {
                // Numeric shift (ms) staggers each card from the deck without waiting
                // for the prior card to finish (true chains sequentially and feels slow).
                await this.gamblingHand.addCards(
                    hand,
                    { fromElement: deckEl },
                    75
                );
            } else {
                await this.gamblingHand.addCards(hand);
            }
        });
    }

    /**
     * Draw-bonus exchange: slide discarded cards to the discard pile icon, then
     * draw replacements from the deck icon into the gambling hand.
     *
     * WHY not showGamblingHand: a full remove+re-add refreshes the whole fan and
     * loses the "cards leave / cards arrive" motion the player expects.
     *
     * @param {object[]} discarded
     * @param {object[]} drawn
     * @param {object[]} [finalHand]
     * @returns {Promise<void>}
     */
    exchangeGamblingHandCards(discarded, drawn, finalHand) {
        const leave = this.asCardList(discarded);
        const arrive = this.asCardList(drawn);
        const wanted = Array.isArray(finalHand) ? this.asCardList(finalHand) : null;

        // No live stock yet — fall back to a full mount (setup / race), not nested
        // inside the mutation queue (showGamblingHand also queues).
        if (!this.gamblingHand) {
            if (wanted) {
                return this.showGamblingHand(wanted);
            }
            return Promise.resolve();
        }

        return this.queueGamblingHandMutation(async () => {
            if (!this.gamblingHand) {
                if (wanted) {
                    await this.rebuildGamblingHandStock(wanted);
                }
                return;
            }

            const playerId = this.bga.players.getCurrentPlayerId();
            const discardEl = document.getElementById(`${playerId}-discard`);
            const deckEl = document.getElementById(`${playerId}-deck-count`);

            // Clear selection so remove/add doesn't fight multi-select chrome.
            if (typeof this.gamblingHand.unselectAll === 'function') {
                this.gamblingHand.unselectAll();
            }
            this.gamblingHand.setSelectionMode('none');

            const current = this.gamblingHand.getCards() || [];
            const leaveIds = new Set(leave.map((card) => Number(card.id)));
            const toRemove = current.filter((card) => leaveIds.has(Number(card.id)));

            if (toRemove.length > 0) {
                const removeSettings = discardEl
                    ? { slideTo: discardEl }
                    : { fadeOut: true };
                await this.gamblingHand.removeCards(toRemove, removeSettings);
            }

            arrive.forEach((card) => {
                this.cardProperties[card.id] = card;
            });

            if (arrive.length > 0) {
                const addSettings = deckEl ? { fromElement: deckEl } : {};
                // Numeric shift (ms) staggers each replacement draw from the deck.
                await this.gamblingHand.addCards(arrive, addSettings, 75);
            } else if (toRemove.length > 0) {
                // WHY: HandStock.removeCards without a subsequent addCards leaves
                // the remaining fan with stale overlap/spacing (squished cards).
                // Rebuilding the stock after the discard slide restores the clean
                // 5-card fan without re-flying cards from the deck.
                const kept = wanted || this.gamblingHand.getCards() || [];
                if (kept.length > 0) {
                    await this.rebuildGamblingHandStock(kept);
                }
            }

            this.gamedatas.gamblingHand =
                wanted || this.gamblingHand.getCards() || [];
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
     * @param {{ fromDeck?: boolean }} [options]
     * @returns {Promise<void>}
     */
    async rebuildGamblingHandStock(cards, options = {}) {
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
            const deckEl = options?.fromDeck
                ? document.getElementById(
                      `${this.bga.players.getCurrentPlayerId()}-deck-count`
                  )
                : null;
            if (deckEl) {
                // Numeric shift (ms) staggers each card from the deck without waiting
                // for the prior card to finish (true chains sequentially and feels slow).
                await this.gamblingHand.addCards(
                    cards,
                    { fromElement: deckEl },
                    75
                );
            } else {
                await this.gamblingHand.addCards(cards);
            }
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

    /**
     * Clear the Lowball / shootout gambling row after hands are discarded.
     *
     * @param {{ toDiscard?: boolean }} [options]
     *   toDiscard: slide remaining cards into the local player's discard icon
     *   (same HandStock slideTo path as draw-bonus exchange).
     * @returns {Promise<boolean>} true when a discard slide ran
     */
    hideGamblingHand(options = {}) {
        this.gamedatas.gamblingHand = [];
        this.setPlayHandBlurred(false);
        return this.queueGamblingHandMutation(async () => {
            let played = false;
            const oldStock = this.gamblingHand;
            if (oldStock) {
                const current = oldStock.getCards() || [];
                if (current.length) {
                    // WHY HandStock slideTo (not animateCardToDiscardPile): stock owns
                    // the card nodes — same as exchangeGamblingHandCards / hand discard.
                    const animate =
                        options.toDiscard === true &&
                        this.areAnimationsActive?.() !== false;
                    const playerId = this.bga.players.getCurrentPlayerId();
                    const discardEl = animate
                        ? document.getElementById(`${playerId}-discard`)
                        : null;
                    const removeSettings = discardEl
                        ? { slideTo: discardEl }
                        : {};
                    await oldStock.removeCards(current, removeSettings);
                    played = !!discardEl;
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
                row.classList.add('gambling-hand-row-hidden');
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
            return played;
        });
    }

    /**
     * @param {{
     *   toDeck?: boolean,
     *   returnIds?: Array<number|string>,
     * }} [options]
     *   toDeck + returnIds: slide those cards into the Draw deck icon; fade the rest
     *   (hired gang / pending Core deed — they do not go back into the deck).
     * @returns {Promise<boolean>} true when a deck slide ran
     */
    async hideStartingHand(options = {}) {
        let played = false;
        if (this.startingHand) {
            this.startingHand.setSelectionMode('none');
            played = !!(await this.clearStartingHandStock(options));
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
        return played;
    }

    /**
     * Snapshot viewport rects of starting-hand cards before clearing the stock so
     * notif_startingGang can animate hired dudes from their hand slots onto the Outfit.
     *
     * @param {Set<number>|null} [excludeIds] Card ids to skip (e.g. unpicked cards returning to deck)
     */
    captureStartingHandCardRects(excludeIds = null) {
        if (!this.startingHand || typeof this.startingHand.getCards !== 'function') {
            return;
        }
        const cards = this.startingHand.getCards() || [];
        if (!cards.length) {
            return;
        }
        if (!this._startingGangFromRects) {
            this._startingGangFromRects = new Map();
        }
        cards.forEach((card) => {
            const id = Number(card?.id);
            if (!id || (excludeIds && excludeIds.has(id))) {
                return;
            }
            const cardEl =
                typeof this.getHandCardElement === 'function'
                    ? this.getHandCardElement(card)
                    : null;
            const rect = cardEl?.getBoundingClientRect?.();
            if (rect && rect.width > 0 && rect.height > 0) {
                this._startingGangFromRects.set(id, {
                    left: rect.left,
                    top: rect.top,
                    width: rect.width,
                    height: rect.height,
                });
            }
        });
    }

    /**
     * Slide unpicked starting-gang candidates back into the Draw deck while
     * keeping the hired starting gang (and any pending Core deed) visible in
     * the starting hand until all players confirm and notif_startingGang flies
     * them onto the Outfit.
     *
     * @param {Array<number|string>} [returnIds]
     * @returns {Promise<boolean>} true when a deck slide ran
     */
    returnUnpickedStartingHandCards(returnIds = []) {
        return this.queueStartingHandMutation(async () => {
            if (!this.startingHand) {
                return false;
            }
            if (typeof this.startingHand.unselectAll === 'function') {
                this.startingHand.unselectAll();
            }
            this.startingHand.setSelectionMode('none');

            const current = this.startingHand.getCards() || [];
            if (!current.length) {
                return false;
            }
            const returnIdSet = new Set(
                (Array.isArray(returnIds) ? returnIds : []).map((id) =>
                    Number(id)
                )
            );
            const toReturn = current.filter((c) =>
                returnIdSet.has(Number(c.id))
            );
            if (!toReturn.length) {
                return false;
            }

            const animate = this.areAnimationsActive?.() !== false;
            const playerId = this.bga.players.getCurrentPlayerId();
            const deckEl = animate
                ? document.getElementById(`${playerId}-deck-count`)
                : null;
            if (deckEl) {
                await this.startingHand.removeCards(toReturn, {
                    slideTo: deckEl,
                });
                return true;
            }
            await this.startingHand.removeCards(toReturn);
            return false;
        });
    }

    /**
     * @param {{
     *   toDeck?: boolean,
     *   returnIds?: Array<number|string>,
     * }} [options]
     * @returns {Promise<boolean>} true when a deck slide ran
     */
    clearStartingHandStock(options = {}) {
        return this.queueStartingHandMutation(async () => {
            if (!this.startingHand) {
                return false;
            }
            const current = this.startingHand.getCards() || [];
            let played = false;
            if (current.length) {
                // WHY HandStock slideTo (not a WAAPI flyer): stock owns the nodes —
                // same as hideGamblingHand / cardDiscardedFromHand.
                const animate =
                    options.toDeck === true &&
                    this.areAnimationsActive?.() !== false;
                const returnIdSet =
                    animate && Array.isArray(options.returnIds)
                        ? new Set(options.returnIds.map((id) => Number(id)))
                        : null;
                if (animate) {
                    // WHY capture here (not in notif_startingGang): private confirm
                    // clears HandStock immediately while other players may still be
                    // choosing; public startingGang reveals and places dudes later.
                    this.captureStartingHandCardRects(returnIdSet);
                }
                const playerId = this.bga.players.getCurrentPlayerId();
                const deckEl =
                    returnIdSet && returnIdSet.size > 0
                        ? document.getElementById(`${playerId}-deck-count`)
                        : null;

                if (deckEl && returnIdSet) {
                    const toReturn = current.filter((c) =>
                        returnIdSet.has(Number(c.id))
                    );
                    const toDrop = current.filter(
                        (c) => !returnIdSet.has(Number(c.id))
                    );
                    // Fade hired first so only deck-bound cards fly.
                    if (toDrop.length) {
                        await this.startingHand.removeCards(toDrop, {
                            fadeOut: true,
                        });
                    }
                    if (toReturn.length) {
                        await this.startingHand.removeCards(toReturn, {
                            slideTo: deckEl,
                        });
                        played = true;
                    }
                } else {
                    await this.startingHand.removeCards(current);
                }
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
            return played;
        });
    }

    /**
     * @param {object[]} cards
     * @param {{ fromDeck?: boolean }} [options]
     * @returns {Promise<void>}
     */
    populateStartingHand(cards, options = {}) {
        const fromDeck = !!options?.fromDeck;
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
                // WHY: fronts aren't rebuilt here, so a changed effectiveCost
                // (wanted dudes came or went) must be repainted explicitly.
                this.syncHandCostOverlays();
                // Recover a fan that collapsed during a prior discard/draw animation.
                this.syncStartingHandFanWidth(wanted.length);
                return;
            }

            // Already mounted — skip replace (remove→re-add orphans deleted-* ids).
            if (current.length > 0) {
                this.syncStartingHandFanWidth(current.length);
                return;
            }

            wanted.forEach((card) => {
                this.cardProperties[card.id] = card;
            });
            this.startingHand.setSelectionMode('none');
            const deckEl = fromDeck
                ? document.getElementById(
                      `${this.bga.players.getCurrentPlayerId()}-deck-count`
                  )
                : null;
            this.syncStartingHandFanWidth(wanted.length);
            if (deckEl) {
                // Match showGamblingHand: 75ms stagger slides cards from deck cleanly.
                await this.startingHand.addCards(
                    wanted,
                    { fromElement: deckEl },
                    75
                );
            } else {
                await this.startingHand.addCards(wanted);
            }
            this.gamedatas.hand = wanted;
        });
    }

    updateStartingDudesTitle() {
        if (
            !this.startingHand ||
            !this.bga.players.isCurrentPlayerActive() ||
            this.gamedatas?.gamestate?.name !== 'chooseStartingDudes'
        ) {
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

    ///////////////////////////////////////////////////
    //// Nightfall discard (optional or discard-down to hand size)
    /**
     * Multi-select play hand for Nightfall discard / discard-down.
     *
     * @param {object} args
     * @param {boolean} discardDown
     * @returns {Promise<void>}
     */
    async showNightfallDiscardHand(args, discardDown) {
        this.clearNightfallDiscardHand();
        this._nightfallDiscardDown = !!discardDown;
        this._nightfallDiscardArgs = args || {};
        const privateArgs = args?._private || args;
        const hand = this.asCardList(privateArgs?.hand ?? args?.hand ?? this.gamedatas?.hand);
        await this.showPlayHand(hand);
        if (!this.bga.players.isCurrentPlayerActive() || !this.startingHand) {
            this.refreshNightfallDiscardButtons();
            return;
        }
        this.startingHand.setSelectionMode('multiple');
        this.startingHand.onSelectionChange = () => {
            this.refreshNightfallDiscardButtons();
        };
        this.refreshNightfallDiscardButtons();
    }

    clearNightfallDiscardHand() {
        this._nightfallDiscardDown = false;
        this._nightfallDiscardArgs = null;
        ['actNightfallDiscard-btn', 'actNightfallDiscardDown-btn', 'actNightfallDiscardPass-btn'].forEach(
            (id) => document.getElementById(id)?.remove()
        );
        if (this.startingHand) {
            this.startingHand.setSelectionMode('none');
            this.startingHand.onSelectionChange = () => {};
            if (typeof this.startingHand.unselectAll === 'function') {
                this.startingHand.unselectAll();
            }
        }
    }

    refreshNightfallDiscardButtons() {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        ['actNightfallDiscard-btn', 'actNightfallDiscardDown-btn', 'actNightfallDiscardPass-btn'].forEach(
            (id) => document.getElementById(id)?.remove()
        );
        const selected = this.startingHand?.getSelection?.() || [];
        const args = this._nightfallDiscardArgs || {};
        if (this._nightfallDiscardDown) {
            const needed = Number(args.mustDiscard ?? 0);
            this.bga.statusBar.addActionButton(_('Confirm Discard'), () => this.onConfirmNightfallDiscardDown(), {
                id: 'actNightfallDiscardDown-btn',
                color: 'primary',
            });
            if (selected.length !== needed) {
                document.getElementById('actNightfallDiscardDown-btn')?.classList.add('disabled');
            }
            return;
        }
        const allowance = Number(args.allowance ?? 1);
        this.bga.statusBar.addActionButton(_('Discard Selected'), () => this.onConfirmNightfallDiscard(), {
            id: 'actNightfallDiscard-btn',
            color: 'primary',
        });
        if (selected.length === 0 || selected.length > allowance) {
            document.getElementById('actNightfallDiscard-btn')?.classList.add('disabled');
        }
        this.bga.statusBar.addActionButton(_('Keep Hand'), () => {
            this.bga.actions.performAction('actNightfallDiscard', { card_ids: '' });
        }, {
            id: 'actNightfallDiscardPass-btn',
            color: 'secondary',
        });
    }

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
            const upkeep = this.getUpkeepDiscardPayable(dude);
            const surcharge = Number(dude.factionUpkeepSurcharge ?? 0);
            const baseUpkeep = Math.max(0, upkeep - surcharge);
            const selectable = isActive && upkeep > 0;
            const wrap = document.createElement('div');
            wrap.className =
                'dt-upkeep-discard-card' +
                (selectable ? ' dt-upkeep-discard-selectable' : ' dt-upkeep-discard-locked');
            wrap.dataset.cardId = String(dude.id);
            wrap.dataset.upkeep = String(upkeep);

            const upkeepLabel =
                surcharge > 0
                    ? `${_('Upkeep')}: ${upkeep} (${baseUpkeep} + ${surcharge} ${_('other faction')})`
                    : `${_('Upkeep')}: ${upkeep}`;

            const image = this.getCardImageUrl(dude.image);
            wrap.innerHTML =
                (image
                    ? `<img class="dt-upkeep-discard-img" src="${this.escapeAttr(image)}" alt="" />`
                    : `<div class="dt-upkeep-discard-fallback">${this.escapeHtml(_(dude.title || ''))}</div>`) +
                `<div class="dt-upkeep-discard-upkeep">${upkeepLabel}</div>`;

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
     * Payable upkeep for the discard panel (includes other-faction influence).
     *
     * @param {object} dude
     * @returns {number}
     */
    getUpkeepDiscardPayable(dude) {
        return Number(dude?.payableUpkeep ?? dude?.modifiedUpkeep ?? dude?.upkeep ?? 0);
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
            remainingUpkeep += this.getUpkeepDiscardPayable(dude);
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

    // --- Call Out (DT2e 4.9) ---

    /**
     * @param {object} args
     */
    showHighNoonCallOutSelectLeader(args) {
        this.clearCallOutUi();
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const ids = Array.isArray(args?.callOutLeaderIds)
            ? args.callOutLeaderIds.map((id) => Number(id))
            : [];
        this._callOutSelectableIds = new Set(ids);
        this._callOutSelectedId = null;
        this.applyCallOutDudeHighlights();
        this.refreshHighNoonCallOutSelectLeaderButtons();
    }

    clearHighNoonCallOutSelectLeader() {
        this.clearCallOutUi();
    }

    /**
     * @param {object} args
     */
    showHighNoonCallOutSelectMark(args) {
        this.clearCallOutUi();
        this._callOutLeaderId = Number(args?.leaderId || 0) || null;
        // WHY: White context is public — everyone should see who is calling out.
        // Cyan mark picks + buttons stay active-player only.
        this._callOutContextIds = this._callOutLeaderId
            ? new Set([this._callOutLeaderId])
            : new Set();
        if (this.bga.players.isCurrentPlayerActive()) {
            const ids = Array.isArray(args?.markIds)
                ? args.markIds.map((id) => Number(id))
                : [];
            this._callOutSelectableIds = new Set(ids);
            this._callOutSelectedId = null;
            this.applyCallOutDudeHighlights();
            this.refreshHighNoonCallOutSelectMarkButtons();
            return;
        }
        this.applyCallOutDudeHighlights();
    }

    clearHighNoonCallOutSelectMark() {
        this.clearCallOutUi();
    }

    /**
     * @param {object} args
     */
    showHighNoonCallOutRespond(args) {
        this.clearCallOutUi();
        const leaderId = Number(args?.leaderId || 0);
        const markId = Number(args?.markId || 0);
        // WHY: White context is public — caller + mark for every seat/spectator.
        this._callOutContextIds = new Set(
            [leaderId, markId].filter((id) => Number.isFinite(id) && id > 0)
        );
        this.applyCallOutDudeHighlights();
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this._callOutCanRefuse = args?.canRefuse !== false && args?.canRefuse !== 0;
        this.refreshHighNoonCallOutRespondButtons();
    }

    clearHighNoonCallOutRespond() {
        this.clearCallOutUi();
    }

    clearCallOutUi() {
        document
            .querySelectorAll(
                '.dt-callout-selectable, .dt-callout-selected, .dt-callout-context'
            )
            .forEach((el) => {
                el.classList.remove(
                    'dt-callout-selectable',
                    'dt-callout-selected',
                    'dt-callout-context'
                );
                if (el._dtCallOutClick) {
                    el.removeEventListener('click', el._dtCallOutClick);
                    delete el._dtCallOutClick;
                }
            });
        this._callOutSelectableIds = null;
        this._callOutSelectedId = null;
        this._callOutLeaderId = null;
        this._callOutContextIds = null;
        [
            'actSelectCallOutLeader-btn',
            'actSelectCallOutMark-btn',
            'actCancelCallOut-btn',
            'actAcceptCallOut-btn',
            'actRefuseCallOut-btn',
        ].forEach((id) => document.getElementById(id)?.remove());
    }

    applyCallOutDudeHighlights() {
        const contextIds = this._callOutContextIds || new Set();
        contextIds.forEach((id) => {
            const contextEl = this.getDudeHighlightElement(id);
            if (contextEl) {
                contextEl.classList.add('dt-callout-context');
            }
        });

        const selectable = this._callOutSelectableIds || new Set();
        selectable.forEach((id) => {
            // Visual on the card so booted rotate is in the outline silhouette.
            const target = this.getDudeHighlightElement(id);
            if (!target) {
                return;
            }
            target.classList.add('dt-callout-selectable');
            if (this._callOutSelectedId === id) {
                target.classList.add('dt-callout-selected');
            }
            const handler = (event) => {
                event.preventDefault();
                event.stopPropagation();
                this._callOutSelectedId = id;
                document.querySelectorAll('.dt-callout-selected').forEach((node) => {
                    node.classList.remove('dt-callout-selected');
                });
                target.classList.add('dt-callout-selected');
                if (this._callOutLeaderId) {
                    this.refreshHighNoonCallOutSelectMarkButtons();
                } else {
                    this.refreshHighNoonCallOutSelectLeaderButtons();
                }
            };
            target._dtCallOutClick = handler;
            target.addEventListener('click', handler);
        });
    }

    refreshHighNoonCallOutSelectLeaderButtons() {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        ['actSelectCallOutLeader-btn', 'actCancelCallOut-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
        this.bga.statusBar.addActionButton(_('Cancel'), () => this.onCancelCallOut(), {
            id: 'actCancelCallOut-btn',
            color: 'alert',
        });
        if (this._callOutSelectedId) {
            this.bga.statusBar.addActionButton(_('Confirm'), () => this.onSelectCallOutLeader(), {
                id: 'actSelectCallOutLeader-btn',
            });
        }
    }

    refreshHighNoonCallOutSelectMarkButtons() {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        ['actSelectCallOutMark-btn', 'actCancelCallOut-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
        this.bga.statusBar.addActionButton(_('Cancel'), () => this.onCancelCallOut(), {
            id: 'actCancelCallOut-btn',
            color: 'alert',
        });
        if (this._callOutSelectedId) {
            this.bga.statusBar.addActionButton(_('Call Out'), () => this.onSelectCallOutMark(), {
                id: 'actSelectCallOutMark-btn',
            });
        }
    }

    refreshHighNoonCallOutRespondButtons() {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        ['actAcceptCallOut-btn', 'actRefuseCallOut-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
        this.bga.statusBar.addActionButton(_('Accept'), () => this.onAcceptCallOut(), {
            id: 'actAcceptCallOut-btn',
        });
        if (this._callOutCanRefuse) {
            this.bga.statusBar.addActionButton(_('Refuse'), () => this.onRefuseCallOut(), {
                id: 'actRefuseCallOut-btn',
                color: 'alert',
            });
        }
    }

    // --- Shootout panel + posse formation ---

    /**
     * @param {object} shootout
     */
    showShootoutPanel(shootout) {
        if (!shootout?.active) {
            this.hideShootoutPanel();
            return;
        }
        // WHY: posseJoined / bounty syncs omit allDrawRound — preserve panel-only
        // Stud/Draw reminders until the server explicitly clears them.
        if (!this.gamedatas) {
            this.gamedatas = {};
        }
        const prev = this.gamedatas.shootout || {};
        const merged = { ...prev, ...shootout };
        if (!Object.prototype.hasOwnProperty.call(shootout, 'allDrawRound')
            && Object.prototype.hasOwnProperty.call(prev, 'allDrawRound')
        ) {
            merged.allDrawRound = prev.allDrawRound;
        }
        if (!Object.prototype.hasOwnProperty.call(shootout, 'panelBulletTypes')
            && Object.prototype.hasOwnProperty.call(prev, 'panelBulletTypes')
        ) {
            merged.panelBulletTypes = prev.panelBulletTypes;
        }
        // WHY: Partial posse/shooter notifs omit job — keep job chrome until cleared.
        if (!Object.prototype.hasOwnProperty.call(shootout, 'job')
            && Object.prototype.hasOwnProperty.call(prev, 'job')
        ) {
            merged.job = prev.job;
        }
        if (!Object.prototype.hasOwnProperty.call(shootout, 'jobTitle')
            && Object.prototype.hasOwnProperty.call(prev, 'jobTitle')
        ) {
            merged.jobTitle = prev.jobTitle;
        }
        if (!Object.prototype.hasOwnProperty.call(shootout, 'jobCard')
            && Object.prototype.hasOwnProperty.call(prev, 'jobCard')
        ) {
            merged.jobCard = prev.jobCard;
        }
        if (!Object.prototype.hasOwnProperty.call(shootout, 'locationHomePlayerId')
            && Object.prototype.hasOwnProperty.call(prev, 'locationHomePlayerId')
        ) {
            merged.locationHomePlayerId = prev.locationHomePlayerId;
        }
        if (!Object.prototype.hasOwnProperty.call(shootout, 'locationHomePlayerName')
            && Object.prototype.hasOwnProperty.call(prev, 'locationHomePlayerName')
        ) {
            merged.locationHomePlayerName = prev.locationHomePlayerName;
        }
        this.gamedatas.shootout = merged;
        shootout = merged;

        let overlay = document.getElementById('dt-shootout-overlay');
        if (!overlay) {
            overlay = document.createElement('div');
            overlay.id = 'dt-shootout-overlay';
            overlay.className = 'dt-shootout-overlay';
            const table = document.getElementById('doomtown-table');
            (table || this.bga.gameArea.getElement()).appendChild(overlay);
        }
        // WHY: Panel sits over Town Square; players collapse it to click board
        // dudes into a posse. Keep preference across posse/notify rebuilds.
        const collapsed = !!this._shootoutPanelCollapsed;
        overlay.classList.toggle('dt-shootout-overlay-collapsed', collapsed);
        const leaderName = this.formatShootoutPlayerName(shootout.leaderPlayerId, _('Leader'));
        const markName = this.formatShootoutPlayerName(shootout.markPlayerId, _('Mark'));
        const locationLabel = this.formatShootoutLocationLabel(shootout);
        const isJob = !!shootout.job;
        // WHY: Call-out shootouts stay "Shootout"; job opposition must read as a Job.
        const panelTitle = isJob ? _('Job Shootout') : _('Shootout');
        const jobCard = isJob && shootout.jobCard && typeof shootout.jobCard === 'object'
            ? shootout.jobCard
            : null;
        const jobTitleText = jobCard?.title
            || (isJob && shootout.jobTitle ? String(shootout.jobTitle) : '');
        const jobSubtitle = jobTitleText
            ? this.escapeHtml(_(jobTitleText))
            : '';
        const toggleTitle = collapsed ? _('Show shootout panel') : _('Hide shootout panel');
        const toggleGlyph = collapsed ? '▾' : '▴';
        // WHY: Panel rebuild replaces DOM — destroy Tippy on the job name first.
        const prevJobName = document.getElementById('dt-shootout-job-card');
        if (prevJobName?._tippy && !prevJobName._tippy.state?.isDestroyed) {
            prevJobName._tippy.destroy();
        }
        // WHY: Keep .dt-shootout-panel and its .dt-shootout-tumbleweeds layer
        // mounted across posse/shooter rebuilds so rolling tumbleweeds do not
        // reset or vanish mid-flight; only replace .dt-shootout-content.
        let panel = overlay.querySelector('.dt-shootout-panel');
        let content = panel?.querySelector('.dt-shootout-content');
        if (!panel || !content) {
            overlay.innerHTML =
                `<div class="dt-shootout-panel">` +
                `<div class="dt-shootout-tumbleweeds" aria-hidden="true"></div>` +
                `<div class="dt-shootout-content"></div>` +
                `</div>`;
            panel = overlay.querySelector('.dt-shootout-panel');
            content = panel.querySelector('.dt-shootout-content');
        }
        panel.classList.toggle('dt-shootout-panel-collapsed', collapsed);
        panel.classList.toggle('dt-shootout-panel-job', isJob);
        content.innerHTML =
            `<div class="dt-shootout-header">` +
            `<div class="dt-shootout-title">${panelTitle}</div>` +
            `<button type="button" id="dt-shootout-toggle" class="dt-shootout-toggle"` +
            ` title="${this.escapeAttr(toggleTitle)}"` +
            ` aria-label="${this.escapeAttr(toggleTitle)}"` +
            ` aria-expanded="${collapsed ? 'false' : 'true'}">` +
            `<span class="dt-shootout-toggle-icon" aria-hidden="true">${toggleGlyph}</span>` +
            `</button>` +
            `</div>` +
            `<div class="dt-shootout-body">` +
            (jobSubtitle
                ? `<div class="dt-shootout-job">` +
                  `<span id="dt-shootout-job-card" class="dt-shootout-job-name">${jobSubtitle}</span>` +
                  `</div>`
                : '') +
            `<div class="dt-shootout-location">${locationLabel}</div>` +
            `<div class="dt-shootout-columns">` +
            `<div class="dt-shootout-column dt-shootout-leader">` +
            `<div class="dt-shootout-side-label">${_('Leader')}: ${leaderName}</div>` +
            `<div id="dt-shootout-leader-posse" class="dt-shootout-posse"></div>` +
            `</div>` +
            `<div class="dt-shootout-column dt-shootout-mark">` +
            `<div class="dt-shootout-side-label">${_('Mark')}: ${markName}</div>` +
            `<div id="dt-shootout-mark-posse" class="dt-shootout-posse"></div>` +
            `</div>` +
            `</div>` +
            `</div>`;
        this.renderShootoutPosse(
            'dt-shootout-leader-posse',
            shootout.leaderPosse || [],
            Number(shootout.leaderShooterId || 0)
        );
        this.renderShootoutPosse(
            'dt-shootout-mark-posse',
            shootout.markPosse || [],
            Number(shootout.markShooterId || 0)
        );
        this.bindShootoutJobCardTooltip(jobCard);
        this.bindShootoutPanelToggle();
        this._shootoutState = shootout;
        this.highlightShootoutLocation(shootout.location || shootout.shootout_location || '');
        if (!collapsed) {
            this.startShootoutTumbleweeds();
        }
        // WHY: Rebuild mid-transition detaches pulsing nodes — restart pulse-then-swap
        // on the fresh badges while visual hold still suppresses the new type.
        if (
            this._shootoutPanelBulletTypePending
            && typeof this.beginShootoutPanelBulletTypeTransition === 'function'
        ) {
            this.beginShootoutPanelBulletTypeTransition();
        }
    }

    /**
     * Tippy the Job subtitle with the Job host card hover (Action/Deed/Dude).
     *
     * @param {object|null} jobCard
     */
    bindShootoutJobCardTooltip(jobCard) {
        if (!jobCard?.id) {
            return;
        }
        this.cardProperties = this.cardProperties || {};
        const cardId = Number(jobCard.id);
        const props = {
            ...(this.cardProperties[cardId] || {}),
            ...jobCard,
            id: cardId,
            type: jobCard.type || this.cardProperties[cardId]?.type || 'action',
        };
        this.cardProperties[cardId] = props;
        this.createTooltipForCard(props, 'dt-shootout-job-card', Utilities.CARD_TOOLTIP_DELAY);
    }

    /**
     * Wire the Shootout panel show/hide control (rebound after each rebuild).
     */
    bindShootoutPanelToggle() {
        const btn = document.getElementById('dt-shootout-toggle');
        if (!btn) {
            return;
        }
        btn.addEventListener('click', (event) => {
            event.preventDefault();
            event.stopPropagation();
            this.setShootoutPanelCollapsed(!this._shootoutPanelCollapsed);
        });
    }

    /**
     * Collapse the Shootout panel so Town Square / streets stay clickable.
     * Body stays in the DOM (display:none) so posse pick handlers survive.
     *
     * @param {boolean} collapsed
     */
    setShootoutPanelCollapsed(collapsed) {
        this._shootoutPanelCollapsed = !!collapsed;
        const overlay = document.getElementById('dt-shootout-overlay');
        const panel = overlay?.querySelector('.dt-shootout-panel');
        const btn = document.getElementById('dt-shootout-toggle');
        if (!overlay || !panel) {
            return;
        }
        overlay.classList.toggle('dt-shootout-overlay-collapsed', this._shootoutPanelCollapsed);
        panel.classList.toggle('dt-shootout-panel-collapsed', this._shootoutPanelCollapsed);
        if (this._shootoutPanelCollapsed) {
            this.stopShootoutTumbleweeds();
        } else {
            this.startShootoutTumbleweeds();
        }
        if (!btn) {
            return;
        }
        const title = this._shootoutPanelCollapsed
            ? _('Show shootout panel')
            : _('Hide shootout panel');
        btn.title = title;
        btn.setAttribute('aria-label', title);
        btn.setAttribute('aria-expanded', this._shootoutPanelCollapsed ? 'false' : 'true');
        const icon = btn.querySelector('.dt-shootout-toggle-icon');
        if (icon) {
            icon.textContent = this._shootoutPanelCollapsed ? '▾' : '▴';
        }
    }

    /**
     * Colored player name for the Shootout panel (BGA formatted name).
     *
     * @param {number|string|undefined} playerId
     * @param {string} fallback
     * @returns {string}
     */
    formatShootoutPlayerName(playerId, fallback) {
        const id = Number(playerId);
        if (id > 0 && typeof this.bga?.players?.getFormattedPlayerName === 'function') {
            return this.bga.players.getFormattedPlayerName(id);
        }
        const player = this.gamedatas?.players?.[playerId];
        const name = player?.name || player?.player_name || fallback;
        const color = player?.color || player?.player_color || '';
        if (color) {
            return `<span style="color:#${this.escapeAttr(color)};font-weight:700">${this.escapeHtml(name)}</span>`;
        }
        return this.escapeHtml(name);
    }

    /**
     * Shared shootout panel location line — homes name the owner (not "opponent's home").
     *
     * @param {object} shootout
     * @returns {string} HTML-safe label (may include colored player name)
     */
    formatShootoutLocationLabel(shootout) {
        const homeId = Number(shootout?.locationHomePlayerId || 0);
        if (homeId > 0) {
            const fallback = shootout.locationHomePlayerName || _('Home');
            const colored = this.formatShootoutPlayerName(homeId, fallback);
            const tpl = _('${player_name}\'s home');
            if (tpl.includes('${player_name}')) {
                return tpl.split('${player_name}').join(colored);
            }
            return `${colored}'s home`;
        }
        return this.escapeHtml(_(shootout?.locationLabel || shootout?.location || ''));
    }

    hideShootoutPanel() {
        this.stopShootoutTumbleweeds();
        document.getElementById('dt-shootout-overlay')?.remove();
        this.clearShootoutLocationHighlight();
        this._shootoutState = null;
        // WHY: Next shootout should open expanded so posse/location updates are visible.
        this._shootoutPanelCollapsed = false;
    }

    /**
     * Start spawning background rolling tumbleweeds across the shootout panel.
     * Idempotent so showShootoutPanel rebuilds keep the existing cadence.
     */
    startShootoutTumbleweeds() {
        this._shootoutTumbleweedsRunning = true;
        if (this._shootoutTumbleweedTimer) {
            return;
        }
        const layer = document.querySelector('#dt-shootout-overlay .dt-shootout-tumbleweeds');
        if (layer && layer.childElementCount > 0) {
            return;
        }
        this.scheduleNextShootoutTumbleweed(1500, 4000);
    }

    /**
     * Schedule the next tumbleweed after a random delay.
     *
     * @param {number} minMs
     * @param {number} maxMs
     */
    scheduleNextShootoutTumbleweed(minMs, maxMs) {
        if (!this._shootoutTumbleweedsRunning || this._shootoutTumbleweedTimer) {
            return;
        }
        const delay = minMs + Math.random() * (maxMs - minMs);
        this._shootoutTumbleweedTimer = window.setTimeout(() => {
            this._shootoutTumbleweedTimer = null;
            if (!this._shootoutTumbleweedsRunning || this._shootoutPanelCollapsed) {
                return;
            }
            const layer = document.querySelector('#dt-shootout-overlay .dt-shootout-tumbleweeds');
            if (!layer) {
                return;
            }
            this.spawnShootoutTumbleweed(layer);
        }, delay);
    }

    /**
     * Stop scheduling new shootout panel tumbleweeds.
     */
    stopShootoutTumbleweeds() {
        this._shootoutTumbleweedsRunning = false;
        if (this._shootoutTumbleweedTimer) {
            window.clearTimeout(this._shootoutTumbleweedTimer);
            this._shootoutTumbleweedTimer = null;
        }
    }

    /**
     * Spawn one randomized rolling tumbleweed crossing left-to-right behind panel content.
     * Next tumbleweed timer starts only after this one leaves the panel.
     *
     * @param {HTMLElement} layer
     */
    spawnShootoutTumbleweed(layer) {
        if (!layer || layer.childElementCount > 0) {
            return;
        }
        const panelWidth = layer.clientWidth || 920;
        const size = Math.round(48 + Math.random() * 42);
        const startX = -(size + 12);
        const endX = panelWidth + size + 16;
        const distance = endX - startX;
        const durationSec = 7 + ((size - 48) / 42) * 3 + Math.random() * 4.5;
        // Match rotation speed to wheel circumference / travel speed with slight wind slip.
        const rawSpin = (Math.PI * size * durationSec) / Math.max(distance, 200);
        const spinSec = Math.max(0.7, Math.min(4.5, rawSpin * (0.88 + Math.random() * 0.24)));
        const hopSec = 0.9 + Math.random() * 0.95;
        const hopHeight = -Math.round(6 + Math.random() * 12);
        const topPct = (4 + Math.random() * 74).toFixed(1);
        const driftY = Math.round((Math.random() - 0.5) * 48);
        const startRot = Math.round(Math.random() * 360);
        const easings = [
            'linear',
            'cubic-bezier(0.25, 0.1, 0.75, 0.9)',
            'cubic-bezier(0.4, 0.05, 0.6, 0.95)',
            'cubic-bezier(0.2, 0.35, 0.7, 0.85)',
        ];
        const easing = easings[Math.floor(Math.random() * easings.length)];
        const variant = Math.floor(Math.random() * 3);

        const node = document.createElement('div');
        node.className = 'dt-shootout-tumbleweed';
        node.style.setProperty('--tw-size', `${size}px`);
        node.style.setProperty('--tw-top', `${topPct}%`);
        node.style.setProperty('--tw-start-x', `${startX}px`);
        node.style.setProperty('--tw-end-x', `${endX}px`);
        node.style.setProperty('--tw-drift-y', `${driftY}px`);
        node.style.setProperty('--tw-duration', `${durationSec.toFixed(2)}s`);
        node.style.setProperty('--tw-easing', easing);
        node.style.setProperty('--tw-hop-duration', `${hopSec.toFixed(2)}s`);
        node.style.setProperty('--tw-hop-height', `${hopHeight}px`);
        node.style.setProperty('--tw-spin-duration', `${spinSec.toFixed(2)}s`);
        node.style.setProperty('--tw-start-rot', `${startRot}deg`);

        node.innerHTML =
            `<div class="dt-shootout-tumbleweed-hop">` +
            this.buildTumbleweedSvg(variant) +
            `</div>`;

        let finished = false;
        const cleanup = () => {
            if (finished) {
                return;
            }
            finished = true;
            if (node.isConnected) {
                node.remove();
            }
            if (this._shootoutTumbleweedsRunning && !this._shootoutPanelCollapsed) {
                this.scheduleNextShootoutTumbleweed(6000, 15000);
            }
        };
        node.addEventListener('animationend', (event) => {
            if (event.target === node && event.animationName === 'dt-tumbleweed-cross') {
                cleanup();
            }
        });
        window.setTimeout(cleanup, Math.ceil((durationSec + 1.5) * 1000));
        layer.appendChild(node);
    }

    /**
     * Inline SVG tangled desert tumbleweed silhouette (3 organic variants).
     *
     * @param {number} variant
     * @returns {string}
     */
    buildTumbleweedSvg(variant) {
        const variants = [
            // Variant 0: classic round tangled bramble with gnarled outer wisps
            `<svg class="dt-shootout-tumbleweed-spin" viewBox="0 0 100 100" aria-hidden="true">` +
            `<g fill="none" stroke-linecap="round" stroke-linejoin="round">` +
            `<path d="M50 52 C38 38, 22 40, 14 54 C10 66, 20 82, 36 86 C56 90, 78 82, 86 64 C92 46, 80 22, 60 16 C40 10, 18 22, 16 42" stroke="#4a2f15" stroke-width="2.6"/>` +
            `<path d="M48 48 C62 34, 78 38, 84 52 C88 68, 72 86, 50 88 C30 88, 12 72, 14 50 C18 28, 36 12, 58 14" stroke="#5f3e1d" stroke-width="2.1"/>` +
            `<path d="M24 34 C38 20, 62 20, 76 34 C88 48, 84 72, 66 80 C48 88, 26 78, 22 58 C18 42, 32 28, 50 30" stroke="#3a230e" stroke-width="1.8"/>` +
            `<path d="M52 50 C42 64, 28 66, 20 56 M50 50 C60 62, 74 62, 82 48 M50 50 C46 34, 54 20, 68 18 M50 50 C34 46, 22 34, 28 20" stroke="#4a2f15" stroke-width="2"/>` +
            `<path d="M30 72 C42 60, 58 58, 72 70 M28 46 C44 40, 58 42, 74 36 M40 24 C48 38, 52 56, 44 76 M62 24 C56 42, 58 58, 66 78" stroke="#5f3e1d" stroke-width="1.6"/>` +
            `<path d="M16 54 L7 50 M22 28 L13 20 M48 14 L46 5 M74 22 L83 14 M86 50 L95 46 M78 76 L87 84 M48 88 L44 96 M24 78 L15 86 M64 14 L70 6 M14 40 L6 36 M88 64 L95 70 M34 86 L28 94" stroke="#3a230e" stroke-width="1.3"/>` +
            `</g></svg>`,
            // Variant 1: slightly lopsided windswept bramble
            `<svg class="dt-shootout-tumbleweed-spin" viewBox="0 0 100 100" aria-hidden="true">` +
            `<g fill="none" stroke-linecap="round" stroke-linejoin="round">` +
            `<path d="M46 50 C32 36, 18 44, 14 58 C12 74, 28 88, 48 88 C68 88, 86 74, 88 54 C90 34, 74 14, 52 14 C32 14, 16 28, 18 48" stroke="#4a2f15" stroke-width="2.5"/>` +
            `<path d="M54 50 C66 36, 80 42, 82 58 C84 74, 66 86, 46 84 C26 82, 14 66, 20 46 C26 26, 46 16, 68 22" stroke="#5f3e1d" stroke-width="2"/>` +
            `<path d="M26 64 C36 46, 54 36, 76 42 M24 38 C42 48, 60 56, 76 68 M44 20 C38 40, 40 60, 52 80 M64 20 C68 38, 64 58, 50 76" stroke="#3a230e" stroke-width="1.7"/>` +
            `<path d="M32 28 C48 22, 66 28, 76 44 C82 58, 74 76, 56 80 C38 84, 22 72, 22 54" stroke="#4a2f15" stroke-width="1.6"/>` +
            `<path d="M14 58 L5 60 M18 36 L9 30 M36 16 L32 7 M62 16 L68 7 M84 36 L93 30 M88 56 L96 60 M76 78 L84 87 M52 88 L56 96 M26 82 L18 90 M46 14 L44 5" stroke="#3a230e" stroke-width="1.3"/>` +
            `</g></svg>`,
            // Variant 2: airy spindly desert bush ball
            `<svg class="dt-shootout-tumbleweed-spin" viewBox="0 0 100 100" aria-hidden="true">` +
            `<g fill="none" stroke-linecap="round" stroke-linejoin="round">` +
            `<path d="M50 48 C40 30, 20 30, 14 48 C10 66, 26 86, 48 88 C70 90, 88 72, 86 50 C84 28, 66 12, 44 14 C26 16, 16 32, 20 50" stroke="#4a2f15" stroke-width="2.4"/>` +
            `<path d="M50 52 C64 40, 78 48, 80 62 C80 76, 64 86, 46 84 C28 82, 16 66, 22 48 C28 30, 48 20, 68 28" stroke="#5f3e1d" stroke-width="2"/>` +
            `<path d="M22 52 C38 42, 62 42, 78 52 M34 24 C46 42, 54 58, 66 78 M68 26 C56 44, 44 58, 32 76 M28 68 C44 62, 58 62, 74 68" stroke="#3a230e" stroke-width="1.7"/>` +
            `<path d="M36 36 C48 28, 62 32, 68 46 C72 58, 64 70, 50 72 C36 74, 28 62, 30 48" stroke="#5f3e1d" stroke-width="1.5"/>` +
            `<path d="M14 48 L5 44 M24 24 L16 15 M48 14 L52 5 M74 20 L84 12 M86 48 L95 44 M82 72 L91 79 M54 88 L58 96 M28 80 L20 89 M16 64 L7 70 M64 84 L68 94" stroke="#3a230e" stroke-width="1.3"/>` +
            `</g></svg>`,
        ];
        return variants[variant % variants.length];
    }

    /**
     * Glow the board seat where the shootout is happening.
     *
     * @param {string} location
     */
    highlightShootoutLocation(location) {
        this.clearShootoutLocationHighlight();
        if (!location) {
            return;
        }
        const target = this.getPlayLocationHighlightElement(location);
        if (!target) {
            return;
        }
        target.classList.add('dt-shootout-location-highlight');
        this._shootoutLocationEl = target;
    }

    clearShootoutLocationHighlight() {
        document.querySelectorAll('.dt-shootout-location-highlight').forEach((el) => {
            el.classList.remove('dt-shootout-location-highlight');
        });
        this._shootoutLocationEl = null;
    }

    /**
     * @param {string} containerId
     * @param {object[]} dudes
     * @param {number} [shooterId]
     */
    renderShootoutPosse(containerId, dudes, shooterId = 0) {
        const el = document.getElementById(containerId);
        if (!el) {
            return;
        }
        // Destroy tippies on outgoing panel cards / attachments before replace.
        el.querySelectorAll('.dt-shootout-dude, .dt-shootout-attach').forEach((node) => {
            if (node._tippy && !node._tippy.state?.isDestroyed) {
                node._tippy.destroy();
            }
        });
        el.innerHTML = '';
        const sixgunUrl = this.getCardImageUrl('img/icons/shooter_sixgun.png');
        (dudes || []).forEach((dude) => {
            const dudeId = Number(dude.id);
            const isShooter = Number(shooterId) > 0 && dudeId === Number(shooterId);
            const tippyId = `dt-shootout-dude-${dudeId}`;
            const card = document.createElement('div');
            card.id = tippyId;
            card.className =
                'dt-shootout-dude' +
                (dude.booted ? ' dt-shootout-dude-booted' : '') +
                (isShooter ? ' dt-shootout-dude-shooter' : '');
            card.dataset.cardId = String(dudeId);
            const image = this.getCardImageUrl(dude.image);
            const title = this.escapeHtml(_(dude.title || ''));
            // Same bullets / influence / control / upkeep / color chips as board seats.
            const props = {
                ...(this.cardProperties?.[dudeId] || {}),
                ...dude,
                id: dudeId,
                type: dude.type || this.cardProperties?.[dudeId]?.type || 'dude',
            };
            this.cardProperties[dudeId] = props;
            // WHY: Panel may show temporary Stud/Draw (Dave all-Draw); board seats do not.
            const panelProps = this.withShootoutPanelBulletType(props);
            const badges =
                this.createDudeBulletsBadgeHtml(panelProps) +
                this.createDudeValueBadgeHtml(props) +
                this.createDudeInfluenceBadgeHtml(props) +
                this.createDudeControlBadgeHtml(props) +
                this.createDudeUpkeepBadgeHtml(props) +
                this.createDudeWantedBadgeHtml(props) +
                this.createDudeJobLeaderBadgeHtml(props) +
                this.createDudeJobMarkBadgeHtml(props) +
                this.createDudeBulletsForControlBadgeHtml(props) +
                this.createCardConditionBadgeHtml(props) +
                this.createControlMarkerHtml(props, {
                    id: `dt-shootout-dude-${dudeId}-player-color`,
                });
            card.innerHTML =
                `<div class="dt-shootout-dude-art" data-card-id="${dudeId}">` +
                (image
                    ? `<img class="dt-shootout-dude-img" src="${this.escapeAttr(image)}" alt="" />`
                    : `<div class="dt-shootout-dude-fallback">${title}</div>`) +
                badges +
                (isShooter
                    ? `<span class="dt-shootout-shooter-badge" title="${this.escapeAttr(_('Shooter'))}">` +
                      `<img src="${this.escapeAttr(sixgunUrl)}" alt="${this.escapeAttr(_('Shooter'))}" />` +
                      `</span>`
                    : '') +
                `</div>` +
                `<div class="dt-shootout-dude-name">${title}</div>`;
            el.appendChild(card);
            this.createTooltipForCard(props, tippyId, Utilities.CARD_TOOLTIP_DELAY);
            // WHY: Panel dudes are copies, not `#card-{id}` — wrap + place a
            // shootout-sized attachment stack so board ids never collide.
            const stack = this.ensureShootoutDudeGoodsStack(card, dudeId);
            this.placeShootoutAttachmentsOnDude(dudeId, stack);
        });
    }

    /**
     * @param {object} args
     */
    showShootoutFormPosse(args) {
        this.clearPosseJoinUi();
        if (args?.shootout) {
            this.showShootoutPanel(args.shootout);
        }
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const joinable = Array.isArray(args?.joinable) ? args.joinable : [];
        const removable = Array.isArray(args?.removableDudeIds)
            ? args.removableDudeIds.map((id) => Number(id))
            : [];
        this._posseJoinOptions = joinable;
        this._posseJoinSelectedId = null;
        this._posseJoinSelectableIds = new Set(joinable.map((j) => Number(j.dudeId)));
        this._posseRemovableIds = new Set(removable);
        this._posseRemoveSelectedId = null;
        this.applyPosseJoinHighlights();
        this.applyPosseRemoveHighlights();
        this.refreshShootoutFormPosseButtons();
    }

    clearShootoutFormPosse() {
        this.clearPosseJoinUi();
    }

    /**
     * @param {object} args
     */
    showShootoutPlays(args) {
        this.clearPosseJoinUi();
        if (args?.shootout) {
            this.showShootoutPanel(args.shootout);
        }
        this.refreshShootoutPlaysButtons(args || {});
    }

    clearShootoutPlays() {
        document.querySelectorAll('[id^="actShootoutPlayChosen-"]').forEach((el) => el.remove());
        document.getElementById('actShootoutPass-btn')?.remove();
    }

    clearPosseJoinUi() {
        document
            .querySelectorAll('.dt-posse-selectable, .dt-posse-removable, .dt-posse-selected')
            .forEach((el) => {
                el.classList.remove('dt-posse-selectable', 'dt-posse-removable', 'dt-posse-selected');
                if (el._dtPosseClick) {
                    el.removeEventListener('click', el._dtPosseClick);
                    delete el._dtPosseClick;
                }
                if (el._dtPosseRemoveClick) {
                    el.removeEventListener('click', el._dtPosseRemoveClick);
                    delete el._dtPosseRemoveClick;
                }
            });
        this._posseJoinOptions = null;
        this._posseJoinSelectableIds = null;
        this._posseJoinSelectedId = null;
        this._posseRemovableIds = null;
        this._posseRemoveSelectedId = null;
        ['actJoinPosse-btn', 'actLeavePosse-btn', 'actDoneFormingPosse-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
    }

    applyPosseJoinHighlights() {
        const selectable = this._posseJoinSelectableIds || new Set();
        selectable.forEach((id) => {
            // Visual on the card so booted rotate is in the outline silhouette.
            const target = this.getDudeHighlightElement(id);
            if (!target) {
                return;
            }
            target.classList.add('dt-posse-selectable');
            if (this._posseJoinSelectedId === id) {
                target.classList.add('dt-posse-selected');
            }
            const handler = (event) => {
                event.preventDefault();
                event.stopPropagation();
                this._posseRemoveSelectedId = null;
                this._posseJoinSelectedId = id;
                document.querySelectorAll('.dt-posse-selected').forEach((node) => {
                    node.classList.remove('dt-posse-selected');
                });
                target.classList.add('dt-posse-selected');
                this.refreshShootoutFormPosseButtons();
            };
            target._dtPosseClick = handler;
            target.addEventListener('click', handler);
        });
    }

    applyPosseRemoveHighlights() {
        const removable = this._posseRemovableIds || new Set();
        removable.forEach((id) => {
            // Dudes already in the posse are selected in the shootout panel (not board seats).
            const target = document.querySelector(
                `#dt-shootout-overlay .dt-shootout-dude[data-card-id="${id}"]`
            );
            if (!target) {
                return;
            }
            target.classList.add('dt-posse-removable');
            if (this._posseRemoveSelectedId === id) {
                target.classList.add('dt-posse-selected');
            }
            const handler = (event) => {
                event.preventDefault();
                event.stopPropagation();
                this._posseJoinSelectedId = null;
                this._posseRemoveSelectedId = id;
                document.querySelectorAll('.dt-posse-selected').forEach((node) => {
                    node.classList.remove('dt-posse-selected');
                });
                target.classList.add('dt-posse-selected');
                this.refreshShootoutFormPosseButtons();
            };
            target._dtPosseRemoveClick = handler;
            target.addEventListener('click', handler);
        });
    }

    refreshShootoutFormPosseButtons() {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        ['actJoinPosse-btn', 'actLeavePosse-btn', 'actDoneFormingPosse-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
        this.bga.statusBar.addActionButton(_('Done Forming Posse'), () => this.onDoneFormingPosse(), {
            id: 'actDoneFormingPosse-btn',
            color: 'alert',
        });
        const opt = this._posseJoinSelectedId
            ? (this._posseJoinOptions || []).find(
                  (j) => Number(j.dudeId) === Number(this._posseJoinSelectedId)
              )
            : null;
        const label = opt?.needsBoot ? _('Join Posse (boots)') : _('Join Posse');
        this.bga.statusBar.addActionButton(label, () => this.onJoinPosse(), {
            id: 'actJoinPosse-btn',
        });
        // WHY: Keep the button visible; BGA `disabled` class greys it out until a Dude is picked.
        if (!this._posseJoinSelectedId) {
            document.getElementById('actJoinPosse-btn')?.classList.add('disabled');
        }
        if (this._posseRemovableIds?.size) {
            this.bga.statusBar.addActionButton(_('Remove from Posse'), () => this.onLeavePosse(), {
                id: 'actLeavePosse-btn',
                color: 'secondary',
            });
            if (!this._posseRemoveSelectedId) {
                document.getElementById('actLeavePosse-btn')?.classList.add('disabled');
            }
        }
    }

    /**
     * @param {object} [args]
     */
    refreshShootoutPlaysButtons(args) {
        this.clearShootoutPlays();
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const actions = Array.isArray(args?.actions) ? args.actions : [];
        actions.forEach((action) => {
            const id = String(action?.id || '');
            if (!id) {
                return;
            }
            let label = action?.name || action?.shortName || id;
            if (action?.fromHand) {
                const cost = Number(action?.cost || 0);
                label = `${label} (${cost} GR)`;
            }
            this.bga.statusBar.addActionButton(_(label), () => this.onShootoutPlayChosen(id), {
                id: `actShootoutPlayChosen-${id}-btn`,
            });
        });
        this.bga.statusBar.addActionButton(_('Pass'), () => this.onShootoutPass(), {
            id: 'actShootoutPass-btn',
            color: 'alert',
        });
    }

    /**
     * @param {string} label
     */
    setGamblingHandLabel(label) {
        const el = document.getElementById('gambling-hand-label');
        if (el) {
            el.textContent = _(label) || label;
        }
    }

    /**
     * @param {object} args
     */
    showShootoutChooseShooter(args) {
        this.clearShootoutChooseShooter();
        if (args?.shootout) {
            this.showShootoutPanel(args.shootout);
        }
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const ids = Array.isArray(args?.posseDudeIds) ? args.posseDudeIds.map(Number) : [];
        this._shooterSelectableIds = new Set(ids);
        this._shooterSelectedId = null;
        this.applyShooterHighlights();
        this.refreshShootoutChooseShooterButtons();
    }

    clearShootoutChooseShooter() {
        document.querySelectorAll('.dt-shooter-selectable, .dt-shooter-selected').forEach((el) => {
            el.classList.remove('dt-shooter-selectable', 'dt-shooter-selected');
            if (el._dtShooterClick) {
                el.removeEventListener('click', el._dtShooterClick);
                delete el._dtShooterClick;
            }
        });
        this._shooterSelectableIds = null;
        this._shooterSelectedId = null;
        document.getElementById('actChooseShooter-btn')?.remove();
    }

    applyShooterHighlights() {
        const selectable = this._shooterSelectableIds || new Set();
        // WHY: Shooter pick happens in the overlay posse — leave board dudes alone.
        const panel = document.getElementById('dt-shootout-overlay');
        if (!panel) {
            return;
        }
        selectable.forEach((id) => {
            const target = panel.querySelector(`.dt-shootout-dude[data-card-id="${id}"]`);
            if (!target) {
                return;
            }
            target.classList.add('dt-shooter-selectable');
            const handler = (event) => {
                event.preventDefault();
                event.stopPropagation();
                this._shooterSelectedId = id;
                panel.querySelectorAll('.dt-shooter-selected').forEach((node) => {
                    node.classList.remove('dt-shooter-selected');
                });
                target.classList.add('dt-shooter-selected');
                this.refreshShootoutChooseShooterButtons();
            };
            target._dtShooterClick = handler;
            target.addEventListener('click', handler);
        });
    }

    refreshShootoutChooseShooterButtons() {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        document.getElementById('actChooseShooter-btn')?.remove();
        this.bga.statusBar.addActionButton(_('Choose Shooter'), () => this.onChooseShooter(), {
            id: 'actChooseShooter-btn',
        });
        if (!this._shooterSelectedId) {
            document.getElementById('actChooseShooter-btn')?.classList.add('disabled');
        }
    }

    /**
     * @param {object} args
     */
    showShootoutPrepareHand(args) {
        this.clearShootoutPrepareHand();
        if (args?.shootout) {
            this.showShootoutPanel(args.shootout);
        }
        this.setGamblingHandLabel(_('Shootout'));
        this.setPlayHandBlurred(true);
        this._shootoutPrepareHandActive = true;
        const privateArgs = args?._private || args;
        const hand = this.getSortedShootoutHand(
            this.asCardList(privateArgs?.gamblingHand ?? this.gamedatas?.gamblingHand),
            'rank'
        );
        if (!this.bga.players.isCurrentPlayerActive()) {
            void this.showGamblingHand(hand);
            return;
        }
        this._shootoutDrawBonus = Number(privateArgs?.drawBonus || 0);
        this._shootoutDrawBonusUsed = !!privateArgs?.drawBonusUsed;
        void this.showGamblingHand(hand)
            .then(() => this.sortShootoutHandByRank())
            .then(() => {
                this.wireShootoutPrepareHandSelection();
                this.refreshShootoutPrepareHandButtons();
            });
    }

    /**
     * Multi-select on the Lowball/shootout gambling row; Confirm needs exactly 5.
     */
    wireShootoutPrepareHandSelection() {
        if (!this.gamblingHand || !this._shootoutPrepareHandActive) {
            return;
        }
        this.gamblingHand.setSelectionMode('multiple');
        this.gamblingHand.onSelectionChange = () => {
            this.refreshShootoutPrepareHandButtons();
        };
    }

    clearShootoutPrepareHand() {
        this._shootoutPrepareHandActive = false;
        [
            'actToggleShootoutHandSelection-btn',
            'actSortShootoutHandByRank-btn',
            'actSortShootoutHandBySuit-btn',
            'actUseDrawBonus-btn',
            'actConfirmShootoutHand-btn',
        ].forEach((id) => {
            document.getElementById(id)?.remove();
        });
        if (this.gamblingHand) {
            this.gamblingHand.setSelectionMode('none');
            this.gamblingHand.onSelectionChange = () => {};
            if (typeof this.gamblingHand.unselectAll === 'function') {
                this.gamblingHand.unselectAll();
            }
        }
        this.setPlayHandBlurred(false);
    }

    /**
     * Toggle every card in the shootout gambling row selected ↔ unselected.
     * Client-only — no server action.
     */
    onToggleShootoutHandSelection() {
        if (!this.gamblingHand || !this._shootoutPrepareHandActive) {
            return;
        }
        const cards = this.gamblingHand.getCards?.() || [];
        if (cards.length === 0) {
            return;
        }
        const selected = this.gamblingHand.getSelection?.() || [];
        const allSelected = selected.length === cards.length;
        if (allSelected) {
            if (typeof this.gamblingHand.unselectAll === 'function') {
                this.gamblingHand.unselectAll();
            }
        } else if (typeof this.gamblingHand.selectCard === 'function') {
            // WHY: bga-cards has no selectAll; selectCard is mode-gated and must
            // run while setSelectionMode('multiple') is already active here.
            cards.forEach((card) => this.gamblingHand.selectCard(card));
        }
        this.refreshShootoutPrepareHandButtons();
    }

    /**
     * Client-only sort of the shootout gambling row by poker rank (Ace low 1..13,
     * Jokers last; tie-broken by suit then id).
     *
     * @returns {Promise<void>}
     */
    sortShootoutHandByRank() {
        return this.sortShootoutHand('rank');
    }

    /**
     * Client-only sort of the shootout gambling row by suit (Spades, Hearts,
     * Clubs, Diams, Jokers last; tie-broken by rank then id).
     *
     * @returns {Promise<void>}
     */
    sortShootoutHandBySuit() {
        return this.sortShootoutHand('suit');
    }

    /**
     * Return a shallow copy of cards sorted by poker rank or suit.
     *
     * @param {object[]} cards
     * @param {'rank'|'suit'} mode
     * @returns {object[]}
     */
    getSortedShootoutHand(cards, mode) {
        const list = Array.isArray(cards) ? cards : [];
        if (list.length <= 1) {
            return [...list];
        }
        // WHY: Matches PokerHand::SUITS (Spades, Hearts, Clubs, Diams); Jokers have
        // null suit/rank and sort to the end so numbered runs and flushes stay contiguous.
        const suitWeight = (card) => {
            const full = this.cardProperties?.[card.id] || card;
            const key = String(full.suit ?? '').toLowerCase();
            if (key === 'spades') {
                return 0;
            }
            if (key === 'hearts') {
                return 1;
            }
            if (key === 'clubs') {
                return 2;
            }
            if (key === 'diams' || key === 'diamonds') {
                return 3;
            }
            return 99;
        };
        const rankWeight = (card) => {
            const full = this.cardProperties?.[card.id] || card;
            const raw = full.rank;
            if (raw === null || raw === undefined || raw === '') {
                return 99;
            }
            const num = Number(raw);
            return Number.isFinite(num) ? num : 99;
        };
        return [...list].sort((a, b) => {
            const rankDiff = rankWeight(a) - rankWeight(b);
            const suitDiff = suitWeight(a) - suitWeight(b);
            if (mode === 'suit') {
                if (suitDiff !== 0) {
                    return suitDiff;
                }
                if (rankDiff !== 0) {
                    return rankDiff;
                }
            } else {
                if (rankDiff !== 0) {
                    return rankDiff;
                }
                if (suitDiff !== 0) {
                    return suitDiff;
                }
            }
            return Number(a.id) - Number(b.id);
        });
    }

    /**
     * Reorder the live shootout gambling hand stock visually while keeping any
     * currently selected cards selected.
     *
     * @param {'rank'|'suit'} mode
     * @returns {Promise<void>}
     */
    sortShootoutHand(mode) {
        if (!this.gamblingHand || !this._shootoutPrepareHandActive) {
            return Promise.resolve();
        }

        return this.queueGamblingHandMutation(async () => {
            if (!this.gamblingHand || !this._shootoutPrepareHandActive) {
                return;
            }
            const current = this.gamblingHand.getCards?.() || [];
            if (current.length <= 1) {
                return;
            }
            const sorted = this.getSortedShootoutHand(current, mode);
            const alreadyOrdered = current.every(
                (card, idx) => Number(card.id) === Number(sorted[idx].id)
            );
            if (alreadyOrdered) {
                return;
            }
            const selectedIds = new Set(
                (this.gamblingHand.getSelection?.() || []).map((card) =>
                    Number(card.id)
                )
            );

            // WHY: Gambling stock has no bga-cards sort comparator; rebuilding via
            // rebuildGamblingHandStock preserves clean HandStock fan geometry.
            await this.rebuildGamblingHandStock(sorted);
            this.gamedatas.gamblingHand = sorted;

            if (!this._shootoutPrepareHandActive || !this.gamblingHand) {
                return;
            }
            this.gamblingHand.setSelectionMode('multiple');
            this.gamblingHand.onSelectionChange = () => {};
            if (
                selectedIds.size > 0 &&
                typeof this.gamblingHand.selectCard === 'function'
            ) {
                sorted.forEach((card) => {
                    if (selectedIds.has(Number(card.id))) {
                        this.gamblingHand.selectCard(card);
                    }
                });
            }
            this.gamblingHand.onSelectionChange = () => {
                this.refreshShootoutPrepareHandButtons();
            };
            this.refreshShootoutPrepareHandButtons();
        });
    }

    refreshShootoutPrepareHandButtons() {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        [
            'actToggleShootoutHandSelection-btn',
            'actSortShootoutHandByRank-btn',
            'actSortShootoutHandBySuit-btn',
            'actUseDrawBonus-btn',
            'actConfirmShootoutHand-btn',
        ].forEach((id) => {
            document.getElementById(id)?.remove();
        });
        const cards = this.gamblingHand?.getCards?.() || [];
        const selected = this.gamblingHand?.getSelection?.() || [];
        const allSelected = cards.length > 0 && selected.length === cards.length;
        // WHY: secondary = grey in BGA statusBar; keeps these helpers visually quieter
        // than Confirm (primary) / Draw Bonus (default).
        this.bga.statusBar.addActionButton(
            allSelected ? _('Deselect All') : _('Select All'),
            () => this.onToggleShootoutHandSelection(),
            {
                id: 'actToggleShootoutHandSelection-btn',
                color: 'secondary',
            }
        );
        if (cards.length === 0) {
            document.getElementById('actToggleShootoutHandSelection-btn')?.classList.add('disabled');
        }
        this.bga.statusBar.addActionButton(
            _('Sort by Rank'),
            () => this.sortShootoutHandByRank(),
            {
                id: 'actSortShootoutHandByRank-btn',
                color: 'secondary',
            }
        );
        this.bga.statusBar.addActionButton(
            _('Sort by Suit'),
            () => this.sortShootoutHandBySuit(),
            {
                id: 'actSortShootoutHandBySuit-btn',
                color: 'secondary',
            }
        );
        if (cards.length <= 1) {
            document.getElementById('actSortShootoutHandByRank-btn')?.classList.add('disabled');
            document.getElementById('actSortShootoutHandBySuit-btn')?.classList.add('disabled');
        }
        if (this._shootoutDrawBonus > 0 && !this._shootoutDrawBonusUsed) {
            // WHY: Show the max discard count as a reminder; the same ${max} placeholder
            // pattern as Confirm Hand keeps the string translatable.
            this.bga.statusBar.addActionButton(
                _('Use Draw Bonus (${max})').replace('${max}', String(this._shootoutDrawBonus)),
                () => this.onUseDrawBonus(),
                {
                    id: 'actUseDrawBonus-btn',
                }
            );
            // WHY: Disable empty or over-bonus selections so Select All cannot fire a
            // doomed actUseDrawBonus (server still validates; this is UX only).
            if (selected.length === 0 || selected.length > this._shootoutDrawBonus) {
                document.getElementById('actUseDrawBonus-btn')?.classList.add('disabled');
            }
        }
        // WHY: Live count on the button so players see progress toward the required 5
        // without scanning the selection chrome; refresh already rebuilds on every change.
        this.bga.statusBar.addActionButton(
            _('Confirm Hand (${selected}/5)').replace('${selected}', String(selected.length)),
            () => this.onConfirmShootoutHand(),
            {
                id: 'actConfirmShootoutHand-btn',
                color: 'primary',
            }
        );
        // WHY: Final shootout hand is always five cards — keep Confirm grey until then.
        if (selected.length !== 5) {
            document.getElementById('actConfirmShootoutHand-btn')?.classList.add('disabled');
        }
    }

    /**
     * @param {object} args
     */
    showShootoutResolution(args) {
        if (args?.shootout) {
            this.showShootoutPanel(args.shootout);
        }
        // WHY: Resolution Action cards may come from the play hand; in-play Resolutions
        // (Baker) also use this hub. Unblur so hand Resolutions stay playable later.
        this.setPlayHandBlurred(false);
        this.refreshShootoutResolutionButtons(args || {});
    }

    /**
     * @param {object} args
     */
    refreshShootoutResolutionButtons(args) {
        this.clearShootoutResolution();
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const actions = Array.isArray(args?.actions) ? args.actions : [];
        actions.forEach((action) => {
            const id = String(action?.id || '');
            if (!id) {
                return;
            }
            const label = action?.name || action?.shortName || id;
            this.bga.statusBar.addActionButton(_(label), () => this.onShootoutResolutionChosen(id), {
                id: `actShootoutResolutionChosen-${id}-btn`,
            });
        });
        this.bga.statusBar.addActionButton(_('Pass'), () => this.onShootoutResolutionPass(), {
            id: 'actShootoutResolutionPass-btn',
            color: 'alert',
        });
    }

    clearShootoutResolution() {
        document.querySelectorAll('[id^="actShootoutResolutionChosen-"]').forEach((el) => el.remove());
        document.getElementById('actShootoutResolutionPass-btn')?.remove();
    }

    /**
     * @param {object} args
     */
    refreshGamblinCheatinResolutionButtons(args) {
        this.clearGamblinCheatinResolution();
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const actions = Array.isArray(args?.actions) ? args.actions : [];
        actions.forEach((action) => {
            const id = String(action?.id || '');
            if (!id) {
                return;
            }
            const label = action?.name || action?.shortName || id;
            this.bga.statusBar.addActionButton(_(label), () => this.onGamblinCheatinResolutionChosen(id), {
                id: `actGamblinCheatinResolutionChosen-${id}-btn`,
            });
        });
        this.bga.statusBar.addActionButton(_('Pass'), () => this.onGamblinCheatinResolutionPass(), {
            id: 'actGamblinCheatinResolutionPass-btn',
            color: 'alert',
        });
    }

    clearGamblinCheatinResolution() {
        document.querySelectorAll('[id^="actGamblinCheatinResolutionChosen-"]').forEach((el) => el.remove());
        document.getElementById('actGamblinCheatinResolutionPass-btn')?.remove();
    }

    /**
     * @param {object} args
     */
    showShootoutCasualties(args) {
        this.clearShootoutCasualties();
        if (args?.shootout) {
            this.showShootoutPanel(args.shootout);
        }
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const ids = Array.isArray(args?.posseDudeIds) ? args.posseDudeIds.map(Number) : [];
        this._casualtySelectableIds = new Set(ids);
        this._casualtySelectedId = null;
        this._casualtyRemaining = Number(args?.casualties_remaining || 0);
        this._casualtyModes = args?.casualtyModes || {};
        this.applyCasualtyHighlights();
        this.refreshShootoutCasualtyButtons();
    }

    clearShootoutCasualties() {
        document.querySelectorAll('.dt-casualty-selectable, .dt-casualty-selected').forEach((el) => {
            el.classList.remove('dt-casualty-selectable', 'dt-casualty-selected');
            if (el._dtCasualtyClick) {
                el.removeEventListener('click', el._dtCasualtyClick);
                delete el._dtCasualtyClick;
            }
        });
        this._casualtySelectableIds = null;
        this._casualtySelectedId = null;
        [
            'actShootoutCasualtyDiscard-btn',
            'actShootoutCasualtyAce-btn',
            'actShootoutCasualtySendHome-btn',
        ].forEach((id) => document.getElementById(id)?.remove());
    }

    applyCasualtyHighlights() {
        const selectable = this._casualtySelectableIds || new Set();
        // WHY: Casualty picks are on the overlay posse — leave board dudes alone.
        const panel = document.getElementById('dt-shootout-overlay');
        if (!panel) {
            return;
        }
        selectable.forEach((id) => {
            const target = panel.querySelector(`.dt-shootout-dude[data-card-id="${id}"]`);
            if (!target) {
                return;
            }
            target.classList.add('dt-casualty-selectable');
            const handler = (event) => {
                event.preventDefault();
                event.stopPropagation();
                this._casualtySelectedId = id;
                panel.querySelectorAll('.dt-casualty-selected').forEach((node) => {
                    node.classList.remove('dt-casualty-selected');
                });
                target.classList.add('dt-casualty-selected');
                this.refreshShootoutCasualtyButtons();
            };
            target._dtCasualtyClick = handler;
            target.addEventListener('click', handler);
        });
    }

    /**
     * @param {object|null|undefined} card
     * @param {string} keyword
     * @returns {boolean}
     */
    cardHasKeyword(card, keyword) {
        const keywords = card?.keywords || [];
        return keywords.some(
            (kw) => kw === keyword || String(kw).startsWith(keyword + ' ')
        );
    }

    refreshShootoutCasualtyButtons() {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        [
            'actShootoutCasualtyDiscard-btn',
            'actShootoutCasualtyAce-btn',
            'actShootoutCasualtySendHome-btn',
        ].forEach((id) => document.getElementById(id)?.remove());
        this.bga.statusBar.addActionButton(_('Discard (1)'), () => this.onShootoutCasualtyDiscard(), {
            id: 'actShootoutCasualtyDiscard-btn',
        });
        this.bga.statusBar.addActionButton(_('Ace (2)'), () => this.onShootoutCasualtyAce(), {
            id: 'actShootoutCasualtyAce-btn',
            color: 'alert',
        });
        this.bga.statusBar.addActionButton(
            _('Send Home (Harrowed)'),
            () => this.onShootoutCasualtySendHome(),
            { id: 'actShootoutCasualtySendHome-btn' }
        );
        const selectedId = this._casualtySelectedId;
        if (!selectedId) {
            [
                'actShootoutCasualtyDiscard-btn',
                'actShootoutCasualtyAce-btn',
                'actShootoutCasualtySendHome-btn',
            ].forEach((id) => document.getElementById(id)?.classList.add('disabled'));
            return;
        }
        // WHY: Send Home is a Harrowed-only casualty option (rulebook / server check).
        const selected = this.cardProperties?.[selectedId];
        if (!this.cardHasKeyword(selected, 'Harrowed')) {
            document.getElementById('actShootoutCasualtySendHome-btn')?.classList.add('disabled');
        }
        // WHY: rulebook — you must suffer as many casualties as you can (a lone Dude facing
        // 2 casualties must be aced). Server sends which modes stay legal per Dude.
        const modes = this._casualtyModes?.[selectedId];
        if (Array.isArray(modes)) {
            [
                ['discard', 'actShootoutCasualtyDiscard-btn'],
                ['ace', 'actShootoutCasualtyAce-btn'],
                ['sendHome', 'actShootoutCasualtySendHome-btn'],
            ].forEach(([mode, btnId]) => {
                if (!modes.includes(mode)) {
                    document.getElementById(btnId)?.classList.add('disabled');
                }
            });
        }
    }

    /**
     * @param {object} args
     */
    showShootoutFleeOrFight(args) {
        this.clearShootoutFleeOrFight();
        if (args?.shootout) {
            this.showShootoutPanel(args.shootout);
        }
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const ids = Array.isArray(args?.posseDudeIds) ? args.posseDudeIds.map(Number) : [];
        this._fleeSelectableIds = new Set(ids);
        this._fleeSelectedIds = new Set();
        this.applyFleeHighlights();
        this.refreshShootoutFleeButtons();
    }

    clearShootoutFleeOrFight() {
        document.querySelectorAll('.dt-flee-selectable, .dt-flee-selected').forEach((el) => {
            el.classList.remove('dt-flee-selectable', 'dt-flee-selected');
            if (el._dtFleeClick) {
                el.removeEventListener('click', el._dtFleeClick);
                delete el._dtFleeClick;
            }
        });
        this._fleeSelectableIds = null;
        this._fleeSelectedIds = null;
        ['actShootoutStand-btn', 'actShootoutFlee-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
    }

    applyFleeHighlights() {
        const selectable = this._fleeSelectableIds || new Set();
        // WHY: Flee picks are on the overlay posse — leave board dudes alone.
        const panel = document.getElementById('dt-shootout-overlay');
        if (!panel) {
            return;
        }
        selectable.forEach((id) => {
            const target = panel.querySelector(`.dt-shootout-dude[data-card-id="${id}"]`);
            if (!target) {
                return;
            }
            target.classList.add('dt-flee-selectable');
            const handler = (event) => {
                event.preventDefault();
                event.stopPropagation();
                if (!this._fleeSelectedIds) {
                    this._fleeSelectedIds = new Set();
                }
                if (this._fleeSelectedIds.has(id)) {
                    this._fleeSelectedIds.delete(id);
                    target.classList.remove('dt-flee-selected');
                } else {
                    this._fleeSelectedIds.add(id);
                    target.classList.add('dt-flee-selected');
                }
                this.refreshShootoutFleeButtons();
            };
            target._dtFleeClick = handler;
            target.addEventListener('click', handler);
        });
    }

    refreshShootoutFleeButtons() {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        ['actShootoutStand-btn', 'actShootoutFlee-btn'].forEach((id) => {
            document.getElementById(id)?.remove();
        });
        this.bga.statusBar.addActionButton(_('Stand and Fight'), () => this.onShootoutStandAndFight(), {
            id: 'actShootoutStand-btn',
            color: 'primary',
        });
        const fleeCount = this._fleeSelectedIds?.size || 0;
        this.bga.statusBar.addActionButton(
            fleeCount > 0 ? _('Flee Selected') : _('Flee (select Dudes)'),
            () => this.onShootoutFleeSelected(),
            { id: 'actShootoutFlee-btn', color: 'alert' }
        );
        if (fleeCount === 0) {
            document.getElementById('actShootoutFlee-btn')?.classList.add('disabled');
        }
    }
}
