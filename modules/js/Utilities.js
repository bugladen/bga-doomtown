/**
 *------
 * BGA framework: Gregory Isabelli & Emmanuel Colin & BoardGameArena
 * doomtown implementation : © BugLaden
 *
 * This code has been produced on the BGA studio platform for use on http://boardgamearena.com.
 * See http://en.boardgamearena.com/#!doc/Studio for more information.
 * -----
 *
 * modules/js/Utilities.js
 *
 * Shared client helpers mixed into Game via Notifications (card HTML, tooltips,
 * street order, escaping).
 *
 */

/**
 * Utility methods for the Doomtown client. Notifications (then Game) extend this
 * so helpers remain available as `this.*` (same shape as 7s5s utilities,
 * ES-module style).
 *
 * Expects the host instance to provide: bga, tippy, gamedatas, cardProperties.
 */
export class Utilities {
    /** DoomtownDB card scans — filename only lives on the card object (`image`). */
    static CARD_IMAGE_URL = 'https://dtdb.co/images/cards/en/';

    /** Delay before showing in-play card hover tippies (ms). */
    static CARD_TOOLTIP_DELAY = 1000;

    /** Delay before showing hand/stock card hover tippies (ms) — matches 7s5s. */
    static STOCK_CARD_TOOLTIP_DELAY = 500;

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
        return Utilities.CARD_IMAGE_URL + image;
    }

    /**
     * Viewing player first (top of the board). Spectators keep seat order.
     *
     * @param {object} gamedatas
     * @returns {string[]}
     */
    getStreetPlayerOrder(gamedatas) {
        const ids = (gamedatas.playerorder || Object.keys(gamedatas.players)).map(String);
        if (this.bga.players.isCurrentPlayerSpectator()) {
            return ids;
        }
        const currentId = String(this.bga.players.getCurrentPlayerId());
        if (!ids.includes(currentId)) {
            return ids;
        }
        return [currentId, ...ids.filter((id) => id !== currentId)];
    }

    /**
     * Place the Outfit in the middle street slot (location stack anchor).
     *
     * @param {object} card
     */
    placeOutfitOnStreet(card) {
        const playerId = card.ownerId || card.controllerId;
        if (!playerId) {
            return;
        }

        const outfitSlot = document.getElementById('street-outfit-' + playerId);
        if (!outfitSlot) {
            return;
        }

        this.ensureLocationStack(outfitSlot, card);
    }

    /**
     * Place a starting-gang dude under the Outfit (collapsed stack).
     * Click the Outfit to splay occupants fully visible.
     *
     * @param {object} card
     * @param {number} [index]
     */
    placeDudeOnOutfit(card, index) {
        const playerId = card.ownerId || card.controllerId;
        if (!playerId) {
            return;
        }

        const outfitSlot = document.getElementById('street-outfit-' + playerId);
        if (!outfitSlot) {
            return;
        }

        const stack = this.getOrCreateLocationStackSlot(outfitSlot);
        this.placeOccupantInLocationStack(card, stack, index);
    }

    /**
     * Deed on the street — wrapped in a location stack so dudes can tuck under
     * it later with the same click-to-splay pattern as the Outfit.
     *
     * @param {object} card
     * @param {'left'|'right'} side
     */
    placeDeedOnStreet(card, side) {
        const playerId = card.ownerId || card.controllerId;
        if (!playerId) {
            return;
        }

        const container = document.getElementById(
            side === 'right' ? 'street-right-' + playerId : 'street-left-' + playerId
        );
        if (!container) {
            return;
        }

        this.ensureLocationStack(container, card);
    }

    /**
     * Ensure a `.dt-location-stack` exists for an anchor card (outfit / deed)
     * inside a board slot. Occupants tuck under the anchor; clicking the
     * anchor toggles a full splay. Reusable for Outfit and street deeds.
     *
     * @param {HTMLElement} boardSlot
     * @param {object} anchorCard
     * @returns {HTMLElement}
     */
    ensureLocationStack(boardSlot, anchorCard) {
        let stack = boardSlot.querySelector(
            `.dt-location-stack[data-anchor-id="${anchorCard.id}"]`
        );
        if (stack) {
            return stack;
        }

        // Occupants may have been placed before the anchor (refresh race).
        const orphanStack = boardSlot.querySelector(
            '.dt-location-stack:not([data-anchor-id])'
        );
        if (orphanStack) {
            stack = orphanStack;
            stack.dataset.anchorId = String(anchorCard.id);
        } else {
            const existingAnchor = document.getElementById('card-' + anchorCard.id);
            if (existingAnchor && boardSlot.contains(existingAnchor)) {
                stack = document.createElement('div');
                stack.className = 'dt-location-stack';
                stack.dataset.anchorId = String(anchorCard.id);
                existingAnchor.classList.add('dt-location-anchor');
                existingAnchor.replaceWith(stack);
                stack.prepend(existingAnchor);
                this.bindLocationStackSplay(stack);
                this.refreshLocationStackMetrics(stack);
                return stack;
            }

            stack = document.createElement('div');
            stack.className = 'dt-location-stack';
            stack.dataset.anchorId = String(anchorCard.id);
            boardSlot.appendChild(stack);
        }

        this.removeCardNode(anchorCard.id);
        stack.insertAdjacentHTML('afterbegin', this.createCardHtml(anchorCard));
        const anchorEl = document.getElementById('card-' + anchorCard.id);
        if (anchorEl) {
            anchorEl.classList.add('dt-location-anchor');
        }
        this.cardProperties[anchorCard.id] = anchorCard;
        this.createTooltipForCard(anchorCard);
        this.bindLocationStackSplay(stack);
        this.refreshLocationStackMetrics(stack);
        return stack;
    }

    /**
     * Board-slot stack without a known anchor yet (dudes before outfit on refresh).
     *
     * @param {HTMLElement} boardSlot
     * @returns {HTMLElement}
     */
    getOrCreateLocationStackSlot(boardSlot) {
        let stack = boardSlot.querySelector('.dt-location-stack');
        if (stack) {
            return stack;
        }
        stack = document.createElement('div');
        stack.className = 'dt-location-stack';
        boardSlot.appendChild(stack);
        this.bindLocationStackSplay(stack);
        this.refreshLocationStackMetrics(stack);
        return stack;
    }

    /**
     * Tuck a card under a location stack (Outfit or deed). Collapsed by default.
     *
     * @param {object} card
     * @param {HTMLElement} stack
     * @param {number} [index]
     */
    placeOccupantInLocationStack(card, stack, index) {
        this.removeCardNode(card.id);
        stack.insertAdjacentHTML('beforeend', this.createCardHtml(card));
        const el = document.getElementById('card-' + card.id);
        if (el) {
            el.classList.add('dt-location-occupant');
            const stackIndex =
                index !== undefined
                    ? index
                    : stack.querySelectorAll('.dt-location-occupant').length - 1;
            el.style.setProperty('--stack-index', String(Math.max(0, stackIndex)));
        }
        this.cardProperties[card.id] = card;
        this.createTooltipForCard(card);
        this.refreshLocationStackMetrics(stack);
    }

    /**
     * @param {HTMLElement} stack
     */
    refreshLocationStackMetrics(stack) {
        const occupants = [...stack.querySelectorAll('.dt-location-occupant')];
        stack.style.setProperty('--occupant-count', String(occupants.length));
        occupants.forEach((el, i) => {
            el.style.setProperty('--stack-index', String(i));
        });
        stack.classList.toggle('dt-location-stack-has-occupants', occupants.length > 0);
    }

    /**
     * Click the anchor card to toggle occupant splay.
     *
     * @param {HTMLElement} stack
     */
    bindLocationStackSplay(stack) {
        if (stack.dataset.splayBound === '1') {
            return;
        }
        stack.dataset.splayBound = '1';
        stack.addEventListener('click', (event) => {
            const target = event.target;
            if (!(target instanceof Element)) {
                return;
            }
            const anchor = stack.querySelector(':scope > .dt-location-anchor');
            if (!anchor || !anchor.contains(target)) {
                return;
            }
            if (!stack.classList.contains('dt-location-stack-has-occupants')) {
                return;
            }
            this.toggleLocationStackSplay(stack);
        });
    }

    /**
     * @param {HTMLElement} stack
     */
    toggleLocationStackSplay(stack) {
        stack.classList.toggle('dt-location-stack-splayed');
    }

    /**
     * @param {HTMLElement} stack
     */
    openLocationStackSplay(stack) {
        stack.classList.add('dt-location-stack-splayed');
    }

    /**
     * @param {HTMLElement} stack
     */
    closeLocationStackSplay(stack) {
        stack.classList.remove('dt-location-stack-splayed');
    }

    /**
     * @param {number|string} cardId
     */
    removeCardNode(cardId) {
        const existing = document.getElementById('card-' + cardId);
        if (!existing) {
            return;
        }
        if (existing._tippy) {
            existing._tippy.destroy();
        }
        existing.remove();
    }

    /**
     * In-play card face. Art URL = common root + card.image filename.
     * Native title tooltips are omitted — Tippy shows the full card hover.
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

        return `<div id="card-${card.id}" class="dt-card dt-card-${card.type || 'unknown'}${gangClass}" data-card-id="${card.id}" data-code="${card.code || ''}">
            <div class="dt-card-face"${faceStyle}>
                <div class="dt-card-fallback">
                    <span class="dt-card-fallback-gang">${this.escapeHtml(gang)}</span>
                    <span class="dt-card-fallback-title">${this.escapeHtml(title)}</span>
                </div>
            </div>
        </div>`;
    }

    /**
     * Attach Tippy hover: full card art (and type-specific tables when available).
     *
     * @param {object} card
     * @param {string} [nodeId] defaults to in-play `card-{id}`
     * @param {number} [delay] defaults to CARD_TOOLTIP_DELAY; hand/stock use STOCK_CARD_TOOLTIP_DELAY
     */
    createTooltipForCard(card, nodeId, delay = Utilities.CARD_TOOLTIP_DELAY) {
        if (!card?.id) {
            return;
        }

        const targetId = nodeId ?? 'card-' + card.id;

        if (card.type === 'outfit') {
            this.createTextTooltipForOutfit(card, targetId, delay);
            return;
        }
        if (card.type === 'dude') {
            this.createTextTooltipForDude(card, targetId, delay);
            return;
        }
        if (card.type === 'deed') {
            this.createTextTooltipForDeed(card, targetId, delay);
            return;
        }
        if (card.type === 'goods') {
            this.createTextTooltipForGoods(card, targetId, delay);
            return;
        }
        if (card.type === 'spell') {
            this.createTextTooltipForSpell(card, targetId, delay);
            return;
        }
        if (card.type === 'action') {
            this.createTextTooltipForAction(card, targetId, delay);
            return;
        }
        if (card.type === 'joker') {
            this.createTextTooltipForJoker(card, targetId, delay);
            return;
        }

        // Fallback for unknown types: image only.
        const imageUrl = this.getCardImageUrl(card.image);
        if (!imageUrl) {
            return;
        }
        this.tippy.addTooltip(
            targetId,
            `<img class="dt-card-tooltip-img" src="${this.escapeAttr(imageUrl)}" alt="" />`,
            delay
        );
    }

    /**
     * Shared Tippy table helpers (outfit / dude / deed image+props layout).
     *
     * @returns {{
     *   row: (label: string, value: string|number, vtop?: boolean) => string,
     *   blank: string,
     *   keywords: string
     * }}
     */
    tooltipTableHelpers(card) {
        return {
            row: (label, value, vtop) =>
                `<tr><td style="padding-right:10px;${vtop ? 'vertical-align:top;' : ''}">${label}</td><td>${value}</td></tr>`,
            blank: '<tr><td colspan="2"><br></td></tr>',
            keywords: Array.isArray(card.keywords)
                ? card.keywords.map((k) => _(k)).filter(Boolean).join(', ')
                : '',
        };
    }

    /**
     * @param {object} card
     * @param {string[]} rows
     * @param {string} targetId
     * @param {number} [delay]
     */
    attachImageTextTooltip(card, rows, targetId, delay = Utilities.CARD_TOOLTIP_DELAY) {
        const textHtml =
            `<div class="dt-basic-tooltip"><table style="border:none;border-collapse:collapse;">${rows.join('')}</table></div>`;
        const html = this.prependCardImageToTextTooltip(card, textHtml);
        this.tippy.addTooltip(targetId, html, delay);
    }

    /**
     * Outfit (faction) hover: image + title / gang / production / wealth / text.
     *
     * @param {object} card
     * @param {string} [nodeId]
     * @param {number} [delay]
     */
    createTextTooltipForOutfit(card, nodeId, delay = Utilities.CARD_TOOLTIP_DELAY) {
        const targetId = nodeId ?? 'card-' + card.id;
        const { row, blank, keywords } = this.tooltipTableHelpers(card);

        const rows = [
            row(_('Title'), _(card.title || '')),
            row(_('Type'), this.cardTypeLabel(card.type)),
            row(_('Gang'), card.gang ? _(card.gang) : ''),
            blank,
            row(_('Production'), card.production ?? ''),
            row(_('Current&nbsp;Production'), card.modifiedProduction ?? ''),
            row(_('Wealth'), card.wealth ?? ''),
        ];

        if (keywords) {
            rows.push(row(_('Keywords'), keywords, true));
        }
        if (card.text) {
            rows.push(blank, row(_('Text'), _(card.text), true));
        }
        if (card.code) {
            rows.push(row(_('Card&nbsp;#'), card.code));
        }

        this.attachImageTextTooltip(card, rows, targetId, delay);
    }

    /**
     * Dude hover: image + bullets / influence / upkeep / shooter / cost / text.
     *
     * @param {object} card
     * @param {string} [nodeId]
     * @param {number} [delay]
     */
    createTextTooltipForDude(card, nodeId, delay = Utilities.CARD_TOOLTIP_DELAY) {
        const targetId = nodeId ?? 'card-' + card.id;
        const { row, blank, keywords } = this.tooltipTableHelpers(card);

        const rows = [
            row(_('Title'), _(card.title || '')),
            row(_('Type'), this.cardTypeLabel(card.type)),
            row(_('Gang'), card.gang ? _(card.gang) : ''),
            blank,
            row(_('Bullets'), card.bullets ?? ''),
            row(_('Influence'), card.influence ?? ''),
            row(_('Upkeep'), card.upkeep ?? ''),
            row(_('Shooter'), card.shooter ? _(card.shooter) : ''),
            row(_('Cost'), card.cost ?? ''),
        ];

        if (keywords) {
            rows.push(row(_('Keywords'), keywords, true));
        }
        if (card.text) {
            rows.push(blank, row(_('Text'), _(card.text), true));
        }
        if (card.code) {
            rows.push(row(_('Card&nbsp;#'), card.code));
        }

        this.attachImageTextTooltip(card, rows, targetId, delay);
    }

    /**
     * Deed hover: image + control / production / cost / text.
     *
     * @param {object} card
     * @param {string} [nodeId]
     * @param {number} [delay]
     */
    createTextTooltipForDeed(card, nodeId, delay = Utilities.CARD_TOOLTIP_DELAY) {
        const targetId = nodeId ?? 'card-' + card.id;
        const { row, blank, keywords } = this.tooltipTableHelpers(card);

        const rows = [
            row(_('Title'), _(card.title || '')),
            row(_('Type'), this.cardTypeLabel(card.type)),
            row(_('Gang'), card.gang ? _(card.gang) : ''),
            blank,
            row(_('Control'), card.control ?? ''),
            row(_('Production'), card.production ?? ''),
            row(_('Cost'), card.cost ?? ''),
        ];

        if (keywords) {
            rows.push(row(_('Keywords'), keywords, true));
        }
        if (card.text) {
            rows.push(blank, row(_('Text'), _(card.text), true));
        }
        if (card.code) {
            rows.push(row(_('Card&nbsp;#'), card.code));
        }

        this.attachImageTextTooltip(card, rows, targetId, delay);
    }

    /**
     * Goods hover: image + bullets / influence / shooter / cost / text.
     *
     * @param {object} card
     * @param {string} [nodeId]
     * @param {number} [delay]
     */
    createTextTooltipForGoods(card, nodeId, delay = Utilities.CARD_TOOLTIP_DELAY) {
        const targetId = nodeId ?? 'card-' + card.id;
        const { row, blank, keywords } = this.tooltipTableHelpers(card);

        const rows = [
            row(_('Title'), _(card.title || '')),
            row(_('Type'), this.cardTypeLabel(card.type)),
            row(_('Gang'), card.gang ? _(card.gang) : ''),
            blank,
            row(_('Bullets'), card.bullets ?? ''),
            row(_('Influence'), card.influence ?? ''),
            row(_('Shooter'), card.shooter ? _(card.shooter) : ''),
            row(_('Cost'), card.cost ?? ''),
        ];

        if (keywords) {
            rows.push(row(_('Keywords'), keywords, true));
        }
        if (card.text) {
            rows.push(blank, row(_('Text'), _(card.text), true));
        }
        if (card.code) {
            rows.push(row(_('Card&nbsp;#'), card.code));
        }

        this.attachImageTextTooltip(card, rows, targetId, delay);
    }

    /**
     * Spell hover: image + cost / keywords / text.
     *
     * @param {object} card
     * @param {string} [nodeId]
     * @param {number} [delay]
     */
    createTextTooltipForSpell(card, nodeId, delay = Utilities.CARD_TOOLTIP_DELAY) {
        const targetId = nodeId ?? 'card-' + card.id;
        const { row, blank, keywords } = this.tooltipTableHelpers(card);

        const rows = [
            row(_('Title'), _(card.title || '')),
            row(_('Type'), this.cardTypeLabel(card.type)),
            row(_('Gang'), card.gang ? _(card.gang) : ''),
            blank,
            row(_('Cost'), card.cost ?? ''),
        ];

        if (keywords) {
            rows.push(row(_('Keywords'), keywords, true));
        }
        if (card.text) {
            rows.push(blank, row(_('Text'), _(card.text), true));
        }
        if (card.code) {
            rows.push(row(_('Card&nbsp;#'), card.code));
        }

        this.attachImageTextTooltip(card, rows, targetId, delay);
    }

    /**
     * Action hover: image + cost / keywords / text.
     *
     * @param {object} card
     * @param {string} [nodeId]
     * @param {number} [delay]
     */
    createTextTooltipForAction(card, nodeId, delay = Utilities.CARD_TOOLTIP_DELAY) {
        const targetId = nodeId ?? 'card-' + card.id;
        const { row, blank, keywords } = this.tooltipTableHelpers(card);

        const rows = [
            row(_('Title'), _(card.title || '')),
            row(_('Type'), this.cardTypeLabel(card.type)),
            row(_('Gang'), card.gang ? _(card.gang) : ''),
            blank,
            row(_('Cost'), card.cost ?? ''),
        ];

        if (keywords) {
            rows.push(row(_('Keywords'), keywords, true));
        }
        if (card.text) {
            rows.push(blank, row(_('Text'), _(card.text), true));
        }
        if (card.code) {
            rows.push(row(_('Card&nbsp;#'), card.code));
        }

        this.attachImageTextTooltip(card, rows, targetId, delay);
    }

    /**
     * Joker hover: image + text (draw-hand / pull only).
     *
     * @param {object} card
     * @param {string} [nodeId]
     * @param {number} [delay]
     */
    createTextTooltipForJoker(card, nodeId, delay = Utilities.CARD_TOOLTIP_DELAY) {
        const targetId = nodeId ?? 'card-' + card.id;
        const { row, blank, keywords } = this.tooltipTableHelpers(card);

        const rows = [
            row(_('Title'), _(card.title || '')),
            row(_('Type'), this.cardTypeLabel(card.type)),
            row(_('Gang'), card.gang ? _(card.gang) : ''),
        ];

        if (keywords) {
            rows.push(row(_('Keywords'), keywords, true));
        }
        if (card.text) {
            rows.push(blank, row(_('Text'), _(card.text), true));
        }
        if (card.code) {
            rows.push(row(_('Card&nbsp;#'), card.code));
        }

        this.attachImageTextTooltip(card, rows, targetId, delay);
    }

    /**
     * Places card art beside a text-tooltip body (image left, table right).
     *
     * @param {object} card
     * @param {string} textHtml
     * @returns {string}
     */
    prependCardImageToTextTooltip(card, textHtml) {
        const imageUrl = this.getCardImageUrl(card?.image);
        if (!imageUrl) {
            return textHtml;
        }
        const img = `<img class="dt-card-tooltip-img" src="${this.escapeAttr(imageUrl)}" alt="" />`;
        return `<div class="dt-text-tooltip-with-image">${img}${textHtml}</div>`;
    }

    /**
     * @param {string|null|undefined} typeCode
     * @returns {string}
     */
    cardTypeLabel(typeCode) {
        switch (typeCode) {
            case 'outfit':
                return _('Outfit');
            case 'dude':
                return _('Dude');
            case 'deed':
                return _('Deed');
            case 'goods':
                return _('Goods');
            case 'spell':
                return _('Spell');
            case 'action':
                return _('Action');
            case 'joker':
                return _('Joker');
            default:
                return typeCode ? _(typeCode) : '';
        }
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

    /**
     * Show deck/discard icons once chooseStartingDudes (or later) is live.
     * Early setup states stay without pile chrome.
     *
     * @param {object} [gamedatas]
     * @returns {boolean}
     */
    shouldShowPlayerPileIcons(gamedatas) {
        const data = gamedatas || this.gamedatas || {};
        const stateName =
            data.gamestate?.name ||
            this.bga?.gameui?.gamedatas?.gamestate?.name ||
            '';
        const early = new Set([
            'gameSetup',
            'deckPicker',
            'buildTable',
            'setupTable',
            'setupTableEvents',
            'tossCoin',
        ]);
        if (stateName) {
            return !early.has(stateName);
        }
        // Fallback when gamestate name is missing: outfits already on the street.
        return (data.homeCards || []).some((card) => card?.type === 'outfit');
    }

    /**
     * Resolve a player row in gamedatas.players across string/number id shapes.
     *
     * @param {string|number} playerId
     * @returns {object|null}
     */
    getGamedatasPlayer(playerId) {
        const players = this.gamedatas?.players;
        if (!players) {
            return null;
        }
        const id = String(playerId);
        if (players[id]) {
            return players[id];
        }
        if (players[playerId]) {
            return players[playerId];
        }
        const asNum = Number(playerId);
        for (const key of Object.keys(players)) {
            if (String(key) === id || Number(key) === asNum) {
                return players[key];
            }
        }
        return null;
    }

    /**
     * Reveal deck/discard/Boot Hill icons left of each Outfit and wire hover/click (7s5s).
     * Counts are painted from gamedatas (updated by startingChoiceHand /
     * playerDeckCount notifs — not from state args).
     */
    showPlayerPileIcons() {
        if (!this.gamedatas?.players) {
            return;
        }

        for (const playerId of Object.keys(this.gamedatas.players)) {
            const piles = document.getElementById('street-piles-' + playerId);
            if (!piles) {
                continue;
            }
            piles.classList.remove('street-pile-icons-hidden');
            piles.setAttribute('aria-hidden', 'false');

            if (!this.gamedatas.players[playerId].discard) {
                this.gamedatas.players[playerId].discard = [];
            }
            if (!this.gamedatas.players[playerId].bootHill) {
                this.gamedatas.players[playerId].bootHill = [];
            }

            this.updateDeckCountDisplay(
                playerId,
                this.gamedatas.players[playerId].deckCount ?? 0
            );
            this.updateDiscardCountDisplay(playerId);
            this.updateBootHillCountDisplay(playerId);

            const deckEl = document.getElementById(`${playerId}-deck-count`);
            if (deckEl && !deckEl.dataset.pileTippyBound) {
                deckEl.dataset.pileTippyBound = '1';
                this.tippy.addTooltip(
                    `${playerId}-deck-count`,
                    `<div class="dt-basic-tooltip">${_('Cards remaining in deck')}</div>`
                );
                this.tippy.addTooltip(
                    `${playerId}-discard`,
                    `<div class="dt-basic-tooltip">${_('Discard pile')}</div>`
                );
                this.tippy.addTooltip(
                    `${playerId}-boothill`,
                    `<div class="dt-basic-tooltip">${_('Boot Hill')}</div>`
                );
            }

            const discardEl = document.getElementById(`${playerId}-discard`);
            if (discardEl && !discardEl.dataset.pileBound) {
                discardEl.dataset.pileBound = '1';
                discardEl.addEventListener('click', (event) => this.onPlayerDiscardClicked(event));
            }

            const bootHillEl = document.getElementById(`${playerId}-boothill`);
            if (bootHillEl && !bootHillEl.dataset.pileBound) {
                bootHillEl.dataset.pileBound = '1';
                bootHillEl.addEventListener('click', (event) => this.onPlayerBootHillClicked(event));
            }
        }
    }

    /**
     * @param {string|number} playerId
     * @param {number} deckCount
     */
    updateDeckCountDisplay(playerId, deckCount) {
        const id = String(playerId);
        const count = Number(deckCount ?? 0);
        if (Number.isNaN(count)) {
            return;
        }

        const player = this.getGamedatasPlayer(playerId);
        if (player) {
            player.deckCount = count;
        }

        const el =
            document.getElementById(`${id}-deck-count`) ||
            document.getElementById(`${playerId}-deck-count`);
        if (el) {
            el.textContent = String(count);
        }
    }

    /**
     * @param {string|number} playerId
     * @param {object[]|undefined} [discard]
     */
    updateDiscardCountDisplay(playerId, discard) {
        const id = String(playerId);
        const player = this.getGamedatasPlayer(playerId);
        if (!player) {
            return;
        }
        if (discard !== undefined) {
            player.discard = Array.isArray(discard) ? discard : [];
        }
        const pile = player.discard || [];
        const el =
            document.getElementById(`${id}-discard`) ||
            document.getElementById(`${playerId}-discard`);
        if (el) {
            el.textContent = String(pile.length);
        }
    }

    /**
     * @param {string|number} playerId
     * @param {object[]|undefined} [bootHill]
     */
    updateBootHillCountDisplay(playerId, bootHill) {
        const id = String(playerId);
        const player = this.getGamedatasPlayer(playerId);
        if (!player) {
            return;
        }
        if (bootHill !== undefined) {
            player.bootHill = Array.isArray(bootHill) ? bootHill : [];
        }
        const pile = player.bootHill || [];
        const el =
            document.getElementById(`${id}-boothill`) ||
            document.getElementById(`${playerId}-boothill`);
        if (el) {
            el.textContent = String(pile.length);
        }
    }

    /**
     * Open a read-only overlay of a player's discard pile (7s5s pattern).
     *
     * @param {Event} event
     */
    onPlayerDiscardClicked(event) {
        this.openPlayerPileDialog(event, {
            idSuffix: '-discard',
            cardsKey: 'discard',
            titleTemplate: _('${playerName} Discard Pile'),
        });
    }

    /**
     * Open a read-only overlay of a player's Boot Hill (aced cards).
     *
     * @param {Event} event
     */
    onPlayerBootHillClicked(event) {
        this.openPlayerPileDialog(event, {
            idSuffix: '-boothill',
            cardsKey: 'bootHill',
            titleTemplate: _('${playerName} Boot Hill'),
        });
    }

    /**
     * Shared discard / Boot Hill card-list overlay.
     *
     * @param {Event} event
     * @param {{ idSuffix: string, cardsKey: string, titleTemplate: string }} options
     */
    openPlayerPileDialog(event, options) {
        const target = event.currentTarget || event.target;
        const suffix = options.idSuffix;
        const playerId =
            target?.getAttribute?.('data-player-id') ||
            (typeof target?.id === 'string' && target.id.endsWith(suffix)
                ? target.id.slice(0, -suffix.length)
                : null);
        if (!playerId || !this.gamedatas?.players?.[playerId]) {
            return;
        }

        const playerName =
            this.bga?.players?.getFormattedPlayerName?.(Number(playerId)) ||
            this.gamedatas.players[playerId].name ||
            playerId;
        const cards = this.gamedatas.players[playerId][options.cardsKey] || [];

        let cardsHtml = '';
        cards.forEach((card) => {
            const image = this.getCardImageUrl(card.image);
            if (!image) {
                return;
            }
            cardsHtml += `<img class="dt-discard-pile-card" src="${this.escapeAttr(image)}" alt="" />`;
        });

        const title =
            typeof dojo !== 'undefined' && dojo.string?.substitute
                ? dojo.string.substitute(options.titleTemplate, { playerName })
                : options.titleTemplate.replace('${playerName}', playerName);

        const overlay = document.createElement('div');
        overlay.className = 'dt-confirm-overlay';

        const dialog = document.createElement('div');
        dialog.className = 'dt-confirm-dialog dt-discard-dialog';
        dialog.innerHTML =
            `<div class="dt-confirm-text">${title}</div>` +
            `<div class="dt-discard-cards">${cardsHtml}</div>` +
            `<div class="dt-confirm-buttons">` +
            `<button type="button" class="dt-confirm-btn dt-confirm-close">${_('Close')}</button>` +
            `</div>`;

        overlay.appendChild(dialog);
        document.body.appendChild(overlay);

        const close = () => overlay.remove();
        dialog.querySelector('.dt-confirm-close')?.addEventListener('click', close);
        overlay.addEventListener('click', (e) => {
            if (e.target === overlay) {
                close();
            }
        });
    }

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
}
