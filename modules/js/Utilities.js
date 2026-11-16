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

        // Fallback for other types until type-specific tables land.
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
