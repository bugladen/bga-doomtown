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
 * street order, escaping, day/phase/stash chrome, Ghost Rock flight animations).
 *
 */

/**
 * Utility methods for the Doomtown client. Notifications → Setup → … → Game
 * extend this so helpers remain available as `this.*` (same shape as 7s5s
 * utilities, ES-module style).
 *
 * Expects the host instance to provide: bga, tippy, gamedatas, cardProperties.
 */
export class Utilities {
    /** DoomtownDB card scans — filename only lives on the card object (`image`). */
    static CARD_IMAGE_URL = 'https://dtdb.co/images/cards/en/';

    /** Delay before showing in-play card hover tippies (ms). */
    static CARD_TOOLTIP_DELAY = 1000;

    /** Min px gap between a splayed fan and the viewport left/right edge. */
    static SPLAY_EDGE_MARGIN = 8;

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
        // WHY: the seat is the Dude's *location* (Home-{playerId}), not its owner.
        // A Dude who moves to an opponent's home (Job posse, call out, Move) must
        // render at that player's outfit; owner/controller is only a fallback for
        // legacy cards without a Home-N location.
        const homeMatch = /^Home-(\d+)$/.exec(card.location || '');
        const playerId = homeMatch
            ? homeMatch[1]
            : card.ownerId || card.controllerId;
        if (!playerId) {
            return;
        }

        const outfitSlot = document.getElementById('street-outfit-' + playerId);
        if (!outfitSlot) {
            return;
        }

        const stack = this.getOrCreateLocationStackSlot(outfitSlot);
        this.placeOccupantInLocationStack(card, stack, index);
        this.ensureDudeGoodsStack(card);
    }

    /**
     * Place a Dude in the Town Square row (no tuck/splay stack — open line).
     *
     * @param {object} card
     * @param {number} [index] unused; kept for call-site parity with other place helpers
     */
    placeDudeAtTownSquare(card, _index) {
        const slot = document.getElementById('town-square-cards');
        if (!slot) {
            return;
        }
        this.flattenTownSquareStacks(slot);
        this.removeCardNode(card.id);
        slot.insertAdjacentHTML('beforeend', this.createCardHtml(card));
        const el = document.getElementById('card-' + card.id);
        if (el) {
            el.classList.add('dt-town-square-dude');
        }
        this.cardProperties[card.id] = card;
        this.createTooltipForCard(card);
        this.ensureDudeGoodsStack(card);
    }

    /**
     * Unwrap any legacy location stacks inside Town Square into a flat row.
     *
     * @param {HTMLElement} slot
     */
    flattenTownSquareStacks(slot) {
        if (!slot) {
            return;
        }
        slot.querySelectorAll(':scope > .dt-location-stack').forEach((stack) => {
            [...stack.children].forEach((child) => {
                if (!(child instanceof HTMLElement)) {
                    return;
                }
                child.classList.remove('dt-location-occupant', 'dt-location-anchor');
                child.style.removeProperty('--stack-index');
                child.style.removeProperty('--splay-x');
                if (child.classList.contains('dt-card')) {
                    child.classList.add('dt-town-square-dude');
                }
                slot.appendChild(child);
            });
            stack.remove();
        });
    }

    /**
     * Place a Dude under a deed's location stack.
     *
     * @param {object} card
     * @param {number} deedId
     * @param {number} [index]
     */
    placeDudeAtDeed(card, deedId, index) {
        const stack = document.querySelector(
            `.dt-location-stack[data-anchor-id="${deedId}"]`
        );
        if (!stack) {
            return;
        }
        this.placeOccupantInLocationStack(card, stack, index);
        this.ensureDudeGoodsStack(card);
    }

    /**
     * Route a Dude card to home / Town Square / deed seat from its location string.
     *
     * @param {object} card
     * @param {number} [index]
     */
    placeDudeAtLocation(card, index) {
        const location = card?.location || '';
        if (location === 'Town Square') {
            this.placeDudeAtTownSquare(card, index);
            return;
        }
        const deedMatch = /^Deed-(\d+)$/.exec(location);
        if (deedMatch) {
            this.placeDudeAtDeed(card, Number(deedMatch[1]), index);
            return;
        }
        if (/^Home-\d+$/.test(location)) {
            this.placeDudeOnOutfit(card, index);
        }
    }

    /**
     * Board slot / stack for a play location key (home / Town Square / Deed-{id}).
     *
     * @param {string} location
     * @returns {HTMLElement|null}
     */
    getPlayLocationElement(location) {
        if (location === 'Town Square') {
            // WHY: Prefer the location frame — not the occupant stack (card-sized
            // when a Dude is already there), so the move highlight covers TS.
            return (
                document.getElementById('town-square') ||
                document.getElementById('town-square-cards')
            );
        }
        const homeMatch = /^Home-(\d+)$/.exec(location || '');
        if (homeMatch) {
            return document.getElementById('street-outfit-' + homeMatch[1]);
        }
        const deedMatch = /^Deed-(\d+)$/.exec(location || '');
        if (deedMatch) {
            return (
                document.querySelector(`.dt-location-stack[data-anchor-id="${deedMatch[1]}"]`) ||
                document.getElementById('card-' + deedMatch[1])
            );
        }
        return null;
    }

    /**
     * Element that should wear the selection / seat outline for a play location.
     *
     * WHY: Deed/Outfit seats are `.dt-location-stack` boxes (square AABB). Painting
     * outline+glow on the stack sits *behind* the rounded `.dt-card-face` and reads
     * as a weird plate (Move destination / Trade / shootout seat). Call Out paints
     * on the card face — do the same when an anchor card exists. Town Square has no
     * single card; keep the frame from getPlayLocationElement.
     *
     * @param {string} location
     * @returns {HTMLElement|null}
     */
    getPlayLocationHighlightElement(location) {
        const deedMatch = /^Deed-(\d+)$/.exec(location || '');
        if (deedMatch) {
            const deedCard = document.getElementById('card-' + deedMatch[1]);
            if (deedCard) {
                return deedCard;
            }
        }
        const homeMatch = /^Home-(\d+)$/.exec(location || '');
        if (homeMatch) {
            const outfitSlot = document.getElementById('street-outfit-' + homeMatch[1]);
            const anchor =
                outfitSlot?.querySelector?.(':scope > .dt-location-stack > .dt-location-anchor.dt-card') ||
                outfitSlot?.querySelector?.('.dt-location-anchor.dt-card');
            if (anchor) {
                return anchor;
            }
        }
        return this.getPlayLocationElement(location);
    }

    /**
     * After an occupant leaves a location stack, re-index peeks / clear empty splay.
     *
     * @param {HTMLElement|null} stack
     */
    refreshOriginLocationStack(stack) {
        if (!stack || !stack.isConnected) {
            return;
        }
        this.refreshLocationStackMetrics(stack);
        if (!stack.querySelector('.dt-location-occupant')) {
            stack.classList.remove('dt-location-stack-splayed');
            stack.classList.remove('dt-location-stack-has-occupants');
        }
    }

    /**
     * After a Dude moves: collapse the origin location stack and open the
     * destination (deed / Outfit). Town Square has no stack — only the
     * origin closes when leaving one.
     *
     * WHY: Board focus should follow the mover. Leaving origin open shows a
     * stale fan; arriving tucked hides who just landed. Always transfer —
     * High Noon Move already collapses on Confirm, so destination would never
     * open under the old “only if origin was still splayed” rule.
     *
     * @param {HTMLElement|null} fromStack
     * @param {HTMLElement|null} toStack
     */
    followLocationSplayOnDudeMove(fromStack, toStack) {
        if (fromStack?.isConnected && fromStack !== toStack) {
            this.closeLocationStackSplay(fromStack);
        }
        if (toStack) {
            this.openLocationStackSplay(toStack);
        }
    }

    /**
     * Place a Dude at its new location and fly a clone from the old card rect.
     * Attached goods / spells ride the same flyer so they do not pop in at the
     * destination while the Dude is still in the air.
     * Refreshes the origin stack when the Dude left a tucked/splayed pile.
     *
     * @param {object} dude
     * @param {string} [fromLocation]
     * @returns {Promise<void>}
     */
    async animateDudeMove(dude, fromLocation) {
        const cardId = Number(dude?.id);
        if (!cardId) {
            return;
        }

        const existing = document.getElementById('card-' + cardId);
        let fromStack = existing?.closest?.('.dt-location-stack') || null;
        if (!fromStack && fromLocation) {
            const originEl = this.getPlayLocationElement(fromLocation);
            fromStack =
                originEl?.classList?.contains('dt-location-stack')
                    ? originEl
                    : originEl?.querySelector?.('.dt-location-stack') || null;
        }
        const fromRect = existing ? existing.getBoundingClientRect() : null;
        const wasBooted = !!(dude.booted || existing?.classList.contains('dt-booted'));
        // WHY: Snapshot before place — TS rebuilds the goods stack, and deed/home
        // re-homes the existing wrapper, so dest attachments are the source of truth
        // after the seat settles, but gamedatas is stable across both paths.
        const attachments =
            typeof this.getAttachmentsForDude === 'function'
                ? this.getAttachmentsForDude(cardId)
                : [];

        this.placeDudeAtLocation(dude);
        this.placeAttachmentsForDude(cardId);
        this.refreshOriginLocationStack(fromStack);

        const toEl = document.getElementById('card-' + cardId);
        if (!toEl) {
            return;
        }

        const toStack = toEl.closest('.dt-location-stack');
        this.followLocationSplayOnDudeMove(fromStack, toStack);
        if (toStack && !toStack.classList.contains('dt-location-stack-splayed')) {
            this.refreshLocationStackMetrics(toStack);
        }

        if (!fromRect || fromRect.width <= 0 || !this.areAnimationsActive()) {
            return;
        }

        const toRect = toEl.getBoundingClientRect();
        if (toRect.width <= 0) {
            return;
        }

        // WHY: Goods live as siblings of the Dude inside `.dt-goods-stack`. Hiding
        // only `#card-{id}` leaves the attachments painted at the destination for
        // the whole flight. Hide the wrapper (visibility keeps layout / toRect).
        const hideTarget = toEl.closest('.dt-goods-stack') || toEl;
        hideTarget.style.visibility = 'hidden';

        const flyer = document.createElement('div');
        try {
            const cardW =
                parseFloat(getComputedStyle(toEl).getPropertyValue('--dt-card-width')) ||
                toEl.offsetWidth ||
                100;
            const cardH =
                parseFloat(getComputedStyle(toEl).getPropertyValue('--dt-card-height')) ||
                toEl.offsetHeight ||
                140;

            flyer.className = 'dt-card-move-flyer' + (wasBooted ? ' dt-booted' : '');
            flyer.setAttribute('aria-hidden', 'true');
            flyer.style.width = cardW + 'px';
            flyer.style.height = cardH + 'px';
            // Position by visual center so booted AABB and upright layout both land cleanly.
            const startX = fromRect.left + fromRect.width / 2 - cardW / 2;
            const startY = fromRect.top + fromRect.height / 2 - cardH / 2;
            const endX = toRect.left + toRect.width / 2 - cardW / 2;
            const endY = toRect.top + toRect.height / 2 - cardH / 2;
            flyer.style.left = startX + 'px';
            flyer.style.top = startY + 'px';

            const flyerCard = { ...dude, id: 'flyer-' + cardId };
            flyer.insertAdjacentHTML('afterbegin', this.createCardHtml(flyerCard));
            const inner = flyer.firstElementChild;
            if (inner) {
                inner.style.width = '100%';
                inner.style.height = '100%';
                inner.style.transform = 'none';
                inner.style.position = 'relative';
                inner.style.zIndex = '20';
                inner.classList.remove('dt-location-occupant', 'dt-booted');
            }
            // Collapsed tuck on the flyer: dest splay is a seated look, not a flight look.
            attachments.forEach((att, index) => {
                if (!att?.id) {
                    return;
                }
                const flyerAtt = {
                    ...att,
                    id: 'flyer-att-' + cardId + '-' + att.id,
                    booted: false,
                };
                flyer.insertAdjacentHTML('beforeend', this.createCardHtml(flyerAtt));
                const attEl = flyer.lastElementChild;
                if (attEl) {
                    attEl.classList.add('dt-goods-occupant');
                    attEl.style.setProperty('--stack-index', String(index));
                    attEl.style.width = cardW + 'px';
                    attEl.style.height = cardH + 'px';
                    attEl.style.transform = 'none';
                    attEl.classList.remove('dt-booted', 'dt-location-occupant');
                }
            });
            document.body.appendChild(flyer);

            await flyer.animate(
                [
                    {
                        transform: wasBooted ? 'rotate(90deg)' : 'rotate(0deg)',
                        offset: 0,
                    },
                    {
                        transform:
                            `translate(${endX - startX}px, ${endY - startY}px) ` +
                            (wasBooted ? 'rotate(90deg)' : 'rotate(0deg)'),
                    },
                ],
                {
                    duration: 550,
                    easing: 'ease-in-out',
                    fill: 'forwards',
                }
            ).finished;
        } catch (e) {
            // Aborted on leave / replay — still settle the board card.
        } finally {
            flyer.remove();
            hideTarget.style.visibility = '';
        }
    }

    /**
     * Fly a clone from fromRect onto an already-placed board card node.
     * Hides toEl during flight so only the flyer is visible.
     *
     * WHY: Hand→board plays (Build a Deed) need the street/OoT face, not a
     * HandStock slide — destination chrome is createCardHtml + location stack.
     *
     * @param {object} card
     * @param {DOMRect|{left:number,top:number,width:number,height:number}} fromRect
     * @param {HTMLElement} toEl
     * @param {{ fromDeck?: boolean }} [options]
     *   fromDeck: start scaled down & translucent at a small deck icon and expand
     *   to full size on arrival (mirror of animateCardToDiscardPile).
     * @returns {Promise<boolean>} true when a flight ran
     */
    async animateCardOntoBoard(card, fromRect, toEl, options = {}) {
        if (!card || !fromRect || !toEl || !this.areAnimationsActive()) {
            return false;
        }
        if (fromRect.width <= 0 || fromRect.height <= 0) {
            return false;
        }

        const toRect = toEl.getBoundingClientRect();
        if (toRect.width <= 0 || toRect.height <= 0) {
            return false;
        }

        toEl.style.visibility = 'hidden';

        const cardW =
            parseFloat(getComputedStyle(toEl).getPropertyValue('--dt-card-width')) ||
            toEl.offsetWidth ||
            100;
        const cardH =
            parseFloat(getComputedStyle(toEl).getPropertyValue('--dt-card-height')) ||
            toEl.offsetHeight ||
            140;

        const flyer = document.createElement('div');
        flyer.className = 'dt-card-move-flyer';
        flyer.setAttribute('aria-hidden', 'true');
        flyer.style.width = cardW + 'px';
        flyer.style.height = cardH + 'px';

        const startX = fromRect.left + fromRect.width / 2 - cardW / 2;
        const startY = fromRect.top + fromRect.height / 2 - cardH / 2;
        const endX = toRect.left + toRect.width / 2 - cardW / 2;
        const endY = toRect.top + toRect.height / 2 - cardH / 2;
        flyer.style.left = startX + 'px';
        flyer.style.top = startY + 'px';

        const flyerCard = { ...card, id: 'flyer-onto-' + (card.id || 'x') };
        flyer.insertAdjacentHTML('afterbegin', this.createCardHtml(flyerCard));
        const inner = flyer.firstElementChild;
        if (inner) {
            inner.style.width = '100%';
            inner.style.height = '100%';
            inner.style.transform = 'none';
            inner.classList.remove('dt-location-occupant', 'dt-location-anchor', 'dt-booted');
        }
        document.body.appendChild(flyer);

        const fromDeck = !!options?.fromDeck;
        const startScale = fromDeck
            ? Math.max(0.35, Math.min(fromRect.width / cardW, fromRect.height / cardH, 1))
            : 1;
        const keyframes = fromDeck
            ? [
                  {
                      transform: `translate(0px, 0px) scale(${startScale})`,
                      opacity: 0.4,
                      offset: 0,
                  },
                  {
                      transform: `translate(${endX - startX}px, ${endY - startY}px) scale(1)`,
                      opacity: 1,
                  },
              ]
            : [
                  { transform: 'translate(0px, 0px)', offset: 0 },
                  {
                      transform: `translate(${endX - startX}px, ${endY - startY}px)`,
                  },
              ];

        try {
            await flyer.animate(keyframes, {
                duration: 550,
                easing: 'ease-in-out',
                fill: 'forwards',
            }).finished;
        } catch (e) {
            // Aborted on leave / replay — still settle the board card.
        }

        flyer.remove();
        toEl.style.visibility = '';
        return true;
    }

    /**
     * Fly a card face into a player's discard-pile icon (WAAPI).
     * Caller removes the source node first and passes its pre-remove rect.
     *
     * @param {object} card
     * @param {DOMRect|{left:number,top:number,width:number,height:number}} fromRect
     * @param {number|string} playerId
     * @param {{ wasBooted?: boolean, pile?: 'discard'|'boothill' }} [options]
     *   pile 'boothill' flies into the Boot Hill icon instead (aced cards).
     * @returns {Promise<boolean>} true when a flight ran
     */
    async animateCardToDiscardPile(card, fromRect, playerId, options = {}) {
        if (!card || !fromRect || !this.areAnimationsActive()) {
            return false;
        }
        if (fromRect.width <= 0 || fromRect.height <= 0) {
            return false;
        }

        const id = String(playerId);
        // WHY: Same flight as discard, different target icon — aced cards go to Boot Hill.
        const pileSuffix = options.pile === 'boothill' ? 'boothill' : 'discard';
        const toEl =
            document.getElementById(`${id}-${pileSuffix}`) ||
            document.getElementById(`${playerId}-${pileSuffix}`);
        if (!toEl) {
            return false;
        }

        const toRect = toEl.getBoundingClientRect();
        if (toRect.width <= 0 || toRect.height <= 0) {
            return false;
        }

        const wasBooted = !!options.wasBooted;
        const cardW = fromRect.width;
        const cardH = fromRect.height;

        const flyer = document.createElement('div');
        flyer.className = 'dt-card-move-flyer' + (wasBooted ? ' dt-booted' : '');
        flyer.setAttribute('aria-hidden', 'true');
        flyer.style.width = cardW + 'px';
        flyer.style.height = cardH + 'px';

        const startX = fromRect.left + fromRect.width / 2 - cardW / 2;
        const startY = fromRect.top + fromRect.height / 2 - cardH / 2;
        const endX = toRect.left + toRect.width / 2 - cardW / 2;
        const endY = toRect.top + toRect.height / 2 - cardH / 2;
        flyer.style.left = startX + 'px';
        flyer.style.top = startY + 'px';

        const flyerCard = { ...card, id: 'flyer-discard-' + (card.id || 'x') };
        flyer.insertAdjacentHTML('afterbegin', this.createCardHtml(flyerCard));
        const inner = flyer.firstElementChild;
        if (inner) {
            inner.style.width = '100%';
            inner.style.height = '100%';
            inner.style.transform = 'none';
            inner.classList.remove(
                'dt-location-occupant',
                'dt-goods-occupant',
                'dt-booted',
                'dt-shootout-attach'
            );
        }
        document.body.appendChild(flyer);

        // WHY: Shrink + fade into the pile glyph so the icon "receives" the card
        // (dude-move keeps full size; discard pile is a small count badge).
        const endScale = Math.min(toRect.width / cardW, toRect.height / cardH, 0.35);
        try {
            await flyer.animate(
                [
                    {
                        transform: wasBooted ? 'rotate(90deg) scale(1)' : 'rotate(0deg) scale(1)',
                        opacity: 1,
                        offset: 0,
                    },
                    {
                        transform:
                            `translate(${endX - startX}px, ${endY - startY}px) ` +
                            (wasBooted
                                ? `rotate(90deg) scale(${endScale})`
                                : `rotate(0deg) scale(${endScale})`),
                        opacity: 0.25,
                    },
                ],
                {
                    duration: 550,
                    easing: 'ease-in',
                    fill: 'forwards',
                }
            ).finished;
        } catch (e) {
            // Aborted on leave / replay — still clean up the flyer.
        }

        flyer.remove();
        return true;
    }

    /**
     * Fly a card face into a player's Boot Hill icon (aced cards).
     *
     * @param {object} card
     * @param {DOMRect|{left:number,top:number,width:number,height:number}} fromRect
     * @param {number|string} playerId Boot Hill owner
     * @param {{ wasBooted?: boolean }} [options]
     * @returns {Promise<boolean>}
     */
    animateCardToBootHill(card, fromRect, playerId, options = {}) {
        return this.animateCardToDiscardPile(card, fromRect, playerId, {
            ...options,
            pile: 'boothill',
        });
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

        if (side === 'outOfTown') {
            this.placeDeedOutOfTown(card);
            return;
        }

        const container = document.getElementById(
            side === 'right' ? 'street-right-' + playerId : 'street-left-' + playerId
        );
        if (!container) {
            return;
        }

        this.ensureLocationStack(container, card, {
            prepend: side === 'left',
        });
    }

    /**
     * Out-of-Town deed — off the street, not adjacent to anything.
     *
     * @param {object} card
     */
    placeDeedOutOfTown(card) {
        const playerId = card.ownerId || card.controllerId;
        if (!playerId) {
            return;
        }

        const container = document.getElementById('street-out-of-town-' + playerId);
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
    ensureLocationStack(boardSlot, anchorCard, options = {}) {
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
            // WHY: Left-street flex is justify-content:flex-end, so new deeds
            // must prepend to land on the outer left edge rather than inserting
            // between existing deeds and the Outfit. Right-street appends to the
            // outer right edge.
            if (options.prepend) {
                boardSlot.prepend(stack);
            } else {
                boardSlot.appendChild(stack);
            }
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
        // If this Dude already has a goods wrapper, move the wrapper as the occupant.
        const existingGoodsStack = document.querySelector(
            `.dt-goods-stack[data-anchor-id="${card.id}"]`
        );
        if (existingGoodsStack && card?.type === 'dude') {
            existingGoodsStack.classList.add('dt-location-occupant');
            const stackIndex =
                index !== undefined
                    ? index
                    : stack.querySelectorAll('.dt-location-occupant').length;
            existingGoodsStack.style.setProperty('--stack-index', String(Math.max(0, stackIndex)));
            stack.appendChild(existingGoodsStack);
            this.cardProperties[card.id] = card;
            this.refreshLocationStackMetrics(stack);
            this.refreshGoodsStackMetrics(existingGoodsStack);
            return;
        }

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
     * Wrap a Dude card in a goods stack so attachments can tuck left and
     * click-to-splay like an Outfit. Safe to call repeatedly.
     *
     * @param {object} dudeCard
     * @returns {HTMLElement|null}
     */
    ensureDudeGoodsStack(dudeCard) {
        const dudeId = Number(dudeCard?.id);
        if (!dudeId) {
            return null;
        }
        const dudeEl = document.getElementById('card-' + dudeId);
        if (!dudeEl) {
            return null;
        }

        let stack = dudeEl.closest('.dt-goods-stack');
        if (stack) {
            stack.dataset.anchorId = String(dudeId);
            dudeEl.classList.add('dt-goods-anchor');
            this.bindGoodsStackSplay(stack);
            this.refreshGoodsStackMetrics(stack);
            return stack;
        }

        stack = document.createElement('div');
        stack.className = 'dt-goods-stack';
        stack.dataset.anchorId = String(dudeId);
        // Preserve location-occupant / town-square role on the wrapper.
        if (dudeEl.classList.contains('dt-location-occupant')) {
            stack.classList.add('dt-location-occupant');
            const stackIndex = dudeEl.style.getPropertyValue('--stack-index');
            if (stackIndex) {
                stack.style.setProperty('--stack-index', stackIndex);
            }
            dudeEl.classList.remove('dt-location-occupant');
        }
        if (dudeEl.classList.contains('dt-town-square-dude')) {
            stack.classList.add('dt-town-square-dude');
            dudeEl.classList.remove('dt-town-square-dude');
        }
        dudeEl.classList.add('dt-goods-anchor');
        dudeEl.replaceWith(stack);
        stack.prepend(dudeEl);
        this.bindGoodsStackSplay(stack);
        this.refreshGoodsStackMetrics(stack);

        const parentStack = stack.closest('.dt-location-stack');
        if (parentStack) {
            this.refreshLocationStackMetrics(parentStack);
        }
        return stack;
    }

    /**
     * Attach a goods card under a Dude, tucked left; click Dude to splay.
     *
     * @param {object} goodsCard
     * @param {number} dudeId
     * @param {number} [index]
     * @param {{ openSplay?: boolean }} [options]
     *   openSplay — true only for the attaching player's client so they see
     *   the new attachment; opponents keep the stack tucked.
     */
    placeGoodsOnDude(goodsCard, dudeId, index, options = {}) {
        const dudeProps = this.cardProperties?.[dudeId] || { id: dudeId };
        const stack = this.ensureDudeGoodsStack(dudeProps);
        if (!stack) {
            return;
        }

        this.removeCardNode(goodsCard.id);
        stack.insertAdjacentHTML('beforeend', this.createCardHtml(goodsCard));
        const el = document.getElementById('card-' + goodsCard.id);
        if (el) {
            el.classList.add('dt-goods-occupant');
            const stackIndex =
                index !== undefined
                    ? index
                    : stack.querySelectorAll('.dt-goods-occupant').length - 1;
            el.style.setProperty('--stack-index', String(Math.max(0, stackIndex)));
        }
        this.cardProperties[goodsCard.id] = goodsCard;
        this.createTooltipForCard(goodsCard);
        this.refreshGoodsStackMetrics(stack);
        // WHY: Auto-splay only for the actor — opponents' boards stay tucked so
        // a Buy Goods / Learn a Spell on the other side doesn't fan open and
        // cover neighboring dudes. Actor still gets an immediate look.
        if (options.openSplay) {
            this.openGoodsStackSplay(stack);
        } else {
            const parentStack = stack.closest('.dt-location-stack');
            if (parentStack) {
                this.refreshLocationStackMetrics(parentStack);
            }
        }
    }

    /**
     * @param {HTMLElement} stack
     */
    refreshGoodsStackMetrics(stack) {
        const occupants = [...stack.querySelectorAll(':scope > .dt-goods-occupant')];
        stack.style.setProperty('--goods-count', String(occupants.length));

        const styles = getComputedStyle(stack);
        const uprightW = parseFloat(styles.getPropertyValue('--dt-card-width')) || 100;
        const bootedW = parseFloat(styles.getPropertyValue('--dt-card-height')) || 140;
        // WHY: Match --splay-gap — selection outline+offset needs ~14px clear between faces.
        const gap = parseFloat(styles.getPropertyValue('--splay-gap')) || 16;

        const widths = occupants.map((el) =>
            el.classList.contains('dt-booted') ? bootedW : uprightW
        );
        const total =
            widths.reduce((sum, w) => sum + w, 0) + Math.max(0, occupants.length - 1) * gap;

        // Same as Outfit location splay: one card centered under the Dude;
        // multiple cards side-by-side, group centered on the Dude.
        // Edge clamp only when the goods stack is not inside a location fan —
        // the location fan already accounts for (and shifts) nested goods width.
        const edgeShift =
            occupants.length > 0 && !stack.closest('.dt-location-stack')
                ? this.getSplayEdgeShift(stack, total)
                : 0;

        let cursor = -total / 2 + edgeShift;
        occupants.forEach((el, i) => {
            el.style.setProperty('--stack-index', String(i));
            const center = cursor + widths[i] / 2;
            el.style.setProperty('--splay-x', `${center}px`);
            cursor += widths[i] + gap;
        });

        stack.classList.toggle('dt-goods-stack-has-occupants', occupants.length > 0);
    }

    /**
     * Board Dude highlight host: the card itself (so boot rotation is included
     * in outline / drop-shadow), not the upright .dt-goods-stack wrapper.
     *
     * @param {number|string} dudeId
     * @returns {HTMLElement|null}
     */
    getDudeHighlightElement(dudeId) {
        return document.getElementById('card-' + dudeId);
    }

    /**
     * Attachments known for a Dude (goods / spells from gamedatas).
     *
     * @param {number|string} dudeId
     * @returns {object[]}
     */
    getAttachmentsForDude(dudeId) {
        const id = Number(dudeId);
        const list = Array.isArray(this.gamedatas?.dudeAttachments)
            ? this.gamedatas.dudeAttachments
            : [];
        return list.filter((card) => Number(card.attachedToDudeId) === id);
    }

    /**
     * Shootout-panel attachment face — same look as board goods, but a distinct
     * DOM id so it never collides with the in-play `#card-{id}` copy.
     *
     * @param {object} card
     * @returns {string}
     */
    createShootoutAttachmentHtml(card) {
        const tippyId = `dt-shootout-attach-${card.id}`;
        const title = _(card.title || '');
        const gang = card.gang ? _(card.gang) : '';
        const imageUrl = this.getCardImageUrl(card.image);
        const faceStyle = imageUrl ? ` style="background-image:url('${imageUrl}')"` : '';
        const gangClass = card.gangCode ? ' dt-card-gang-' + card.gangCode : '';
        const bootedClass = card.booted ? ' dt-booted' : '';
        let badges = '';
        if (card.type === 'goods') {
            badges =
                this.createGoodsBulletsBadgeHtml(card) +
                this.createGoodsInfluenceBadgeHtml(card) +
                this.createGoodsControlBadgeHtml(card);
        }
        badges += this.createCardConditionBadgeHtml(card);
        return (
            `<div id="${tippyId}" class="dt-card dt-card-${card.type || 'goods'}` +
            `${gangClass}${bootedClass} dt-goods-occupant dt-shootout-attach"` +
            ` data-card-id="${card.id}" data-code="${card.code || ''}">` +
            `<div class="dt-card-face" data-card-id="${card.id}"${faceStyle}>` +
            `<div class="dt-card-fallback">` +
            `<span class="dt-card-fallback-gang">${this.escapeHtml(gang)}</span>` +
            `<span class="dt-card-fallback-title">${this.escapeHtml(title)}</span>` +
            `</div></div>${badges}</div>`
        );
    }

    /**
     * Wrap a Shootout posse dude for left-tuck / click-to-splay attachments.
     * Always wraps (even with zero goods) so layout + selection stay consistent.
     *
     * @param {HTMLElement} dudeEl
     * @param {number} dudeId
     * @returns {HTMLElement}
     */
    ensureShootoutDudeGoodsStack(dudeEl, dudeId) {
        let stack = dudeEl.closest('.dt-goods-stack');
        if (stack) {
            stack.dataset.anchorId = String(dudeId);
            dudeEl.classList.add('dt-goods-anchor');
            this.bindGoodsStackSplay(stack);
            this.refreshGoodsStackMetrics(stack);
            return stack;
        }
        stack = document.createElement('div');
        stack.className = 'dt-goods-stack dt-shootout-goods-stack';
        stack.dataset.anchorId = String(dudeId);
        dudeEl.classList.add('dt-goods-anchor');
        dudeEl.replaceWith(stack);
        stack.prepend(dudeEl);
        this.bindGoodsStackSplay(stack);
        this.refreshGoodsStackMetrics(stack);
        return stack;
    }

    /**
     * Place known attachments under a Shootout posse dude (tucked; click to splay).
     *
     * @param {number} dudeId
     * @param {HTMLElement} stack
     */
    placeShootoutAttachmentsOnDude(dudeId, stack) {
        if (!stack) {
            return;
        }
        const attached = this.getAttachmentsForDude(dudeId);
        attached.forEach((card, index) => {
            const tippyId = `dt-shootout-attach-${card.id}`;
            document.getElementById(tippyId)?.remove();
            stack.insertAdjacentHTML('beforeend', this.createShootoutAttachmentHtml(card));
            const el = document.getElementById(tippyId);
            if (el) {
                el.style.setProperty('--stack-index', String(index));
            }
            this.cardProperties[card.id] = {
                ...(this.cardProperties?.[card.id] || {}),
                ...card,
            };
            this.createTooltipForCard(card, tippyId, Utilities.CARD_TOOLTIP_DELAY);
        });
        this.refreshGoodsStackMetrics(stack);
    }

    /**
     * Click the Dude (goods anchor) to toggle attachment splay.
     *
     * Board seats (deed / Outfit / Town Square) and Shootout posse stacks also
     * accept a click on a Dude with no attachments: close any sibling goods fan
     * so this Dude undims. Sibling dudes stay full opacity — dimming is only
     * for an open goods fan.
     *
     * @param {HTMLElement} stack
     */
    bindGoodsStackSplay(stack) {
        if (stack.dataset.goodsSplayBound === '1') {
            return;
        }
        stack.dataset.goodsSplayBound = '1';
        // WHY: capture phase so the splay still fires when the Dude is selectable /
        // selected. Selection handlers sit on the anchor and stopPropagation in the
        // bubble phase; a bubble listener here would never see those clicks. We do
        // not stop the event, so the pick itself still goes through.
        stack.addEventListener('click', (event) => {
            const target = event.target;
            if (!(target instanceof Element)) {
                return;
            }
            const anchor = stack.querySelector(':scope > .dt-goods-anchor');
            if (!anchor || !anchor.contains(target)) {
                return;
            }
            if (!stack.classList.contains('dt-goods-stack-has-occupants')) {
                const onBoardLocation =
                    !!stack.closest('.dt-location-stack') ||
                    !!stack.closest('#town-square-cards, .town-square-cards');
                const onShootoutPosse = !!stack.closest('.dt-shootout-posse');
                if (!onBoardLocation && !onShootoutPosse) {
                    return;
                }
                // WHY: a bare Dude is not a fan focus. Closing the other splay
                // undims this Dude; leaving the splay mark off keeps siblings lit.
                this.releaseBareDudeLocationFocus(stack);
                return;
            }
            this.toggleGoodsStackSplay(stack);
        }, true);
    }

    /**
     * Close goods fans at this Dude's location without marking the bare stack
     * as splayed (which would dim the other dudes).
     *
     * @param {HTMLElement} stack
     */
    releaseBareDudeLocationFocus(stack) {
        stack.classList.remove('dt-goods-stack-splayed');
        this.closeOtherGoodsSplaysAtLocation(stack);
        this.closeOtherGoodsSplaysInShootoutPosse(stack);
        const parentStack = stack.closest('.dt-location-stack');
        if (parentStack) {
            this.refreshLocationStackMetrics(parentStack);
        } else {
            this.refreshGoodsStackMetrics(stack);
        }
        // WHY: Faithful Hound auto-splays opposing goods for the pick. A bare
        // posse click closes those fans too; restore them so the attachments
        // stay visible and clickable. Other shootout picks select dudes, not
        // goods, so they have no attach nodes and the posse stays undimmed.
        this.restoreShootout24153AutoSplay();
    }

    /**
     * Re-open Faithful Hound auto-splay after a bare posse click closed it.
     */
    restoreShootout24153AutoSplay() {
        if (typeof this.applyShootout24153Highlights !== 'function') {
            return;
        }
        const panel = document.getElementById('dt-shootout-overlay');
        const selectable = this._actinDudeSelectableIds;
        if (!panel || !(selectable instanceof Set) || selectable.size === 0) {
            return;
        }
        const hasHoundGoods = [...selectable].some((id) =>
            panel.querySelector(`#dt-shootout-attach-${id}`)
        );
        if (!hasHoundGoods) {
            return;
        }
        // applyShootout24153Highlights adds click listeners; strip the old
        // ones first so a restore does not stack handlers.
        panel.querySelectorAll('.dt-shootout-attach').forEach((el) => {
            if (el._dtActinClick) {
                el.removeEventListener('click', el._dtActinClick);
                delete el._dtActinClick;
            }
        });
        this.applyShootout24153Highlights();
    }

    /**
     * Collapse other open attachment fans that share this Dude's location
     * (same deed/Outfit stack, or Town Square row).
     *
     * WHY: One goods splay per location keeps the board readable — two fans
     * at the same seat cover each other and neighboring peeks. Mirrors
     * openLocationStackSplay collapsing sibling location fans on a street.
     * Shootout posse fans are closed separately on a bare-dude click so
     * occupied-dude toggle still leaves sibling posse fans as they were.
     *
     * @param {HTMLElement} stack
     */
    closeOtherGoodsSplaysAtLocation(stack) {
        const location = stack.closest('.dt-location-stack');
        const townSquare = !location
            ? stack.closest('#town-square-cards, .town-square-cards')
            : null;
        const container = location || townSquare;
        if (!container) {
            return;
        }
        container
            .querySelectorAll('.dt-goods-stack.dt-goods-stack-splayed')
            .forEach((other) => {
                if (other === stack) {
                    return;
                }
                other.classList.remove('dt-goods-stack-splayed');
                // Location parent gets one refresh after open/toggle; TS stacks
                // measure themselves.
                if (!location) {
                    this.refreshGoodsStackMetrics(other);
                }
            });
    }

    /**
     * Collapse open attachment fans that share this Dude's Shootout posse.
     *
     * WHY: Bare-dude clicks in the panel must close the fan that dimmed the
     * posse. Occupied-dude toggle still does not close sibling posse fans
     * (panel layout was left on its own "one fan" rule).
     *
     * @param {HTMLElement} stack
     */
    closeOtherGoodsSplaysInShootoutPosse(stack) {
        const posse = stack.closest('.dt-shootout-posse');
        if (!posse) {
            return;
        }
        posse
            .querySelectorAll('.dt-goods-stack.dt-goods-stack-splayed')
            .forEach((other) => {
                if (other === stack) {
                    return;
                }
                other.classList.remove('dt-goods-stack-splayed');
                this.refreshGoodsStackMetrics(other);
            });
    }

    /**
     * @param {HTMLElement} stack
     */
    toggleGoodsStackSplay(stack) {
        const isOpen = stack.classList.contains('dt-goods-stack-splayed');
        if (isOpen) {
            stack.classList.remove('dt-goods-stack-splayed');
        } else {
            this.closeOtherGoodsSplaysAtLocation(stack);
            stack.classList.add('dt-goods-stack-splayed');
        }
        const parentStack = stack.closest('.dt-location-stack');
        if (parentStack) {
            this.refreshLocationStackMetrics(parentStack);
        } else {
            this.refreshGoodsStackMetrics(stack);
        }
    }

    /**
     * @param {HTMLElement} stack
     */
    openGoodsStackSplay(stack) {
        this.closeOtherGoodsSplaysAtLocation(stack);
        stack.classList.add('dt-goods-stack-splayed');
        const parentStack = stack.closest('.dt-location-stack');
        if (parentStack) {
            this.refreshLocationStackMetrics(parentStack);
        } else {
            this.refreshGoodsStackMetrics(stack);
        }
    }

    /**
     * @param {HTMLElement} stack
     */
    closeGoodsStackSplay(stack) {
        if (!stack?.classList?.contains('dt-goods-stack-splayed')) {
            return;
        }
        stack.classList.remove('dt-goods-stack-splayed');
        const parentStack = stack.closest('.dt-location-stack');
        if (parentStack) {
            this.refreshLocationStackMetrics(parentStack);
        } else {
            this.refreshGoodsStackMetrics(stack);
        }
    }

    /**
     * Re-place all known attachments for a Dude after board moves / refresh.
     *
     * @param {number} dudeId
     */
    placeAttachmentsForDude(dudeId) {
        const list = Array.isArray(this.gamedatas?.dudeAttachments)
            ? this.gamedatas.dudeAttachments
            : [];
        const attached = list.filter(
            (card) => Number(card.attachedToDudeId) === Number(dudeId)
        );
        attached.forEach((card, index) => {
            // Setup / move refresh — keep tucked (openSplay defaults false).
            this.placeGoodsOnDude(card, dudeId, index);
        });
    }

    /**
     * Visual footprint of a location occupant for splay spacing.
     * --splay-x centers the Dude/stack box; left overhang (collapsed Goods
     * peek) is reserved before that center so attachments don't cover neighbors.
     *
     * @param {HTMLElement} el
     * @param {number} uprightW
     * @param {number} bootedW
     * @returns {{ cardW: number, left: number, right: number, total: number }}
     */
    getLocationOccupantSplayMetrics(el, uprightW, bootedW) {
        const anchor = el.classList.contains('dt-goods-stack')
            ? el.querySelector(':scope > .dt-goods-anchor')
            : el;
        const isBooted =
            el.classList.contains('dt-booted') ||
            !!(anchor && anchor.classList.contains('dt-booted'));
        const cardW = isBooted ? bootedW : uprightW;

        if (!el.classList.contains('dt-goods-stack')) {
            return { cardW, left: 0, right: 0, total: cardW };
        }

        const goods = [...el.querySelectorAll(':scope > .dt-goods-occupant')];
        if (goods.length === 0) {
            return { cardW, left: 0, right: 0, total: cardW };
        }

        const peek =
            parseFloat(getComputedStyle(el).getPropertyValue('--goods-peek')) || 19;

        if (el.classList.contains('dt-goods-stack-splayed')) {
            // Open fan is centered under the Dude — overhang splits both sides.
            const goodsGap =
                parseFloat(getComputedStyle(el).getPropertyValue('--splay-gap')) || 16;
            const goodsWidths = goods.map((g) =>
                g.classList.contains('dt-booted') ? bootedW : uprightW
            );
            const fan =
                goodsWidths.reduce((sum, w) => sum + w, 0) +
                Math.max(0, goods.length - 1) * goodsGap;
            const extra = Math.max(0, fan - cardW);
            const left = extra / 2;
            const right = extra / 2;
            return { cardW, left, right, total: cardW + left + right };
        }

        // Collapsed attachments tuck left only.
        const left = goods.length * peek;
        return { cardW, left, right: 0, total: cardW + left };
    }

    /**
     * Horizontal shift (layout px, relative to the stack) that keeps a fan of
     * `total` px — centered on `stack` — inside the viewport.
     *
     * Left edge wins if the fan is wider than the viewport. Returns 0 when the
     * stack has no layout (hidden) so we never "clamp" against a 0,0 rect.
     *
     * @param {HTMLElement} stack
     * @param {number} total fan width in layout px
     * @returns {number}
     */
    getSplayEdgeShift(stack, total) {
        const rect = stack.getBoundingClientRect();
        if (!rect.width) {
            return 0;
        }
        // Ancestor transforms (zoom) make rect px != layout px.
        const scale = stack.offsetWidth ? rect.width / stack.offsetWidth : 1;
        const viewW = document.documentElement.clientWidth || window.innerWidth;
        const margin = Utilities.SPLAY_EDGE_MARGIN;
        const centerX = rect.left + rect.width / 2;
        const half = (total / 2) * scale;

        const overLeft = margin - (centerX - half);
        const overRight = centerX + half - (viewW - margin);
        let shift = 0;
        if (overLeft > 0) {
            shift = overLeft;
        } else if (overRight > 0) {
            shift = -overRight;
        }
        return shift / (scale || 1);
    }

    /**
     * Re-clamp every open fan after a viewport resize.
     */
    refreshSplayedStacksForViewport() {
        document
            .querySelectorAll('.dt-location-stack.dt-location-stack-splayed')
            .forEach((stack) => this.refreshLocationStackMetrics(stack));
        document
            .querySelectorAll('.dt-goods-stack.dt-goods-stack-splayed')
            .forEach((stack) => {
                const parent = stack.closest('.dt-location-stack');
                if (!parent) {
                    this.refreshGoodsStackMetrics(stack);
                }
            });
    }

    /**
     * @param {HTMLElement} stack
     */
    refreshLocationStackMetrics(stack) {
        const occupants = [...stack.querySelectorAll(':scope > .dt-location-occupant')];
        stack.style.setProperty('--occupant-count', String(occupants.length));

        const styles = getComputedStyle(stack);
        const uprightW = parseFloat(styles.getPropertyValue('--dt-card-width')) || 100;
        const bootedW = parseFloat(styles.getPropertyValue('--dt-card-height')) || 140;
        // WHY: Match --splay-gap — selection outline+offset needs ~14px clear between faces.
        const gap = parseFloat(styles.getPropertyValue('--splay-gap')) || 16;

        const metrics = occupants.map((el) =>
            this.getLocationOccupantSplayMetrics(el, uprightW, bootedW)
        );
        const total =
            metrics.reduce((sum, m) => sum + m.total, 0) +
            Math.max(0, occupants.length - 1) * gap;

        // WHY: The fan is centered on the location; a deed near the left/right
        // viewport edge would push Dudes off-screen. Shift the whole fan inward.
        const edgeShift = occupants.length > 0 ? this.getSplayEdgeShift(stack, total) : 0;

        let cursor = -total / 2 + edgeShift;
        occupants.forEach((el, i) => {
            const m = metrics[i];
            el.style.setProperty('--stack-index', String(i));
            // Center the Dude card box; left overhang sits in the reserved strip.
            const center = cursor + m.left + m.cardW / 2;
            el.style.setProperty('--splay-x', `${center}px`);
            cursor += m.total + gap;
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
                // WHY: an empty deed / Outfit is not a fan focus. Closing a
                // neighbor's splay undims this anchor; leaving the splay mark
                // off keeps the rest of the row lit — same as a bare Dude.
                this.releaseBareLocationFocus(stack);
                return;
            }
            this.toggleLocationStackSplay(stack);
        });
    }

    /**
     * Close other splayed locations on this seat's street without opening
     * this empty deed / Outfit (which would dim the rest of the row).
     *
     * @param {HTMLElement} stack
     */
    releaseBareLocationFocus(stack) {
        this.collectSplayedLocationsToClose(stack).forEach((other) => {
            if (other !== stack) {
                this.closeLocationStackSplay(other);
            }
        });
    }

    /**
     * Splayed location stacks that should collapse when this stack takes
     * street focus: other fans on the same player street, plus other
     * players' Outfit fans when this stack is an Outfit.
     *
     * @param {HTMLElement} stack
     * @returns {Set<HTMLElement>}
     */
    collectSplayedLocationsToClose(stack) {
        const street = stack.closest('.player-street');
        const toClose = new Set();

        if (street) {
            street
                .querySelectorAll('.dt-location-stack.dt-location-stack-splayed')
                .forEach((other) => toClose.add(other));
        }

        if (stack.closest('.street-outfit')) {
            document
                .querySelectorAll(
                    '.street-outfit .dt-location-stack.dt-location-stack-splayed'
                )
                .forEach((other) => toClose.add(other));
        }

        return toClose;
    }

    /**
     * Outfit / deed location splay. Closing collapses nested Goods first, then
     * the Dudes, in a single click.
     *
     * @param {HTMLElement} stack
     */
    toggleLocationStackSplay(stack) {
        const isOpen = stack.classList.contains('dt-location-stack-splayed');
        if (isOpen) {
            this.closeLocationStackSplay(stack);
            return;
        }
        this.openLocationStackSplay(stack);
    }

    /**
     * Collapse every open goods stack nested under a location stack.
     *
     * @param {HTMLElement} stack
     * @returns {boolean} true when at least one goods splay was closed
     */
    closeSplayedGoodsInLocationStack(stack) {
        const openGoods = [...stack.querySelectorAll('.dt-goods-stack.dt-goods-stack-splayed')];
        if (openGoods.length === 0) {
            return false;
        }
        openGoods.forEach((goodsStack) => {
            goodsStack.classList.remove('dt-goods-stack-splayed');
        });
        return true;
    }

    /**
     * Open a location stack splay. Collapses every other splayed location on
     * that player's street. Opening an Outfit also collapses other players'
     * Outfit splays.
     *
     * @param {HTMLElement} stack
     */
    openLocationStackSplay(stack) {
        this.collectSplayedLocationsToClose(stack).forEach((other) => {
            if (other !== stack) {
                this.closeLocationStackSplay(other);
            }
        });

        // Remeasure now — setup may have collapsed Goods after an open-splay
        // metrics pass that reserved no left peek overhang.
        this.refreshLocationStackMetrics(stack);
        stack.classList.add('dt-location-stack-splayed');
    }

    /**
     * @param {HTMLElement} stack
     */
    closeLocationStackSplay(stack) {
        this.closeSplayedGoodsInLocationStack(stack);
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
        // WHY: Removing a Dude must lift its goods wrapper so attachments are not orphaned.
        const goodsStack = existing.closest?.('.dt-goods-stack');
        if (
            goodsStack &&
            existing.classList.contains('dt-goods-anchor') &&
            String(goodsStack.dataset.anchorId) === String(cardId)
        ) {
            goodsStack.remove();
            return;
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
        const bootedClass = card.booted ? ' dt-booted' : '';
        let badges = '';
        if (card.type === 'dude') {
            badges =
                this.createDudeBulletsBadgeHtml(card) +
                this.createDudeValueBadgeHtml(card) +
                this.createDudeInfluenceBadgeHtml(card) +
                this.createDudeControlBadgeHtml(card) +
                this.createDudeUpkeepBadgeHtml(card) +
                this.createDudeWantedBadgeHtml(card) +
                this.createDudeJobLeaderBadgeHtml(card) +
                this.createDudeJobMarkBadgeHtml(card) +
                this.createDudeBulletsForControlBadgeHtml(card) +
                this.createControlMarkerHtml(card);
        } else if (card.type === 'goods') {
            badges =
                this.createGoodsBulletsBadgeHtml(card) +
                this.createGoodsInfluenceBadgeHtml(card) +
                this.createGoodsControlBadgeHtml(card);
        } else if (card.type === 'deed') {
            badges =
                this.createDeedControlBadgeHtml(card) +
                this.createProductionBadgeHtml(card) +
                this.createDeedRowdyBadgeHtml(card) +
                this.createControlMarkerHtml(card);
        } else if (card.type === 'outfit') {
            badges =
                this.createProductionBadgeHtml(card) +
                this.createControlMarkerHtml(card);
        }
        badges += this.createCardConditionBadgeHtml(card);

        // id / data-card-id = DB card_id (Studio debug_BootCard etc.). Face also
        // carries data-card-id so DevTools "inspect" on the art shows it immediately.
        return `<div id="card-${card.id}" class="dt-card dt-card-${card.type || 'unknown'}${gangClass}${bootedClass}" data-card-id="${card.id}" data-code="${card.code || ''}">
            <div class="dt-card-face" data-card-id="${card.id}"${faceStyle}>
                <div class="dt-card-fallback">
                    <span class="dt-card-fallback-gang">${this.escapeHtml(gang)}</span>
                    <span class="dt-card-fallback-title">${this.escapeHtml(title)}</span>
                </div>
            </div>
            ${badges}
        </div>`;
    }

    /**
     * Stud/Draw bullet icon + ModifiedBullets in the upper-left of an in-play Dude.
     *
     * @param {object} card
     * @returns {string}
     */
    createDudeBulletsBadgeHtml(card) {
        const bullets = Number(card.modifiedBullets ?? card.bullets ?? 0);
        const shooterRaw = String(card.shooter || '');
        // WHY: Jacqueline (_24103) Stud-until-end can start during Job posse formation.
        // Board shooter now follows getDudeCurrentBulletType; the Condition is a backup
        // if a stale client prop still has printed Draw. Panel overrides set
        // _bulletTypeOverridden and win.
        const condStud =
            !card._bulletTypeOverridden &&
            Array.isArray(card.conditions) &&
            card.conditions.includes(this.STUD_UNTIL_END_CONDITION);
        const isStud = condStud || /stud/i.test(shooterRaw);
        const isDraw = !condStud && /draw/i.test(shooterRaw);
        if (!isStud && !isDraw) {
            return '';
        }
        const kind = isStud ? 'stud' : 'draw';
        const shooterLabel = _(isStud ? 'Stud' : 'Draw');
        const label = _('Bullets');
        return `<div class="dt-card-bullets dt-card-bullets-${kind}" title="${this.escapeAttr(`${shooterLabel} · ${label}`)}" aria-label="${this.escapeAttr(`${shooterLabel} ${label}: ${bullets}`)}">${bullets}</div>`;
    }

    /**
     * Current value + suit badge to the right of the bullets badge on an in-play Dude.
     * Rank sits above the suit, matching the printed card corner.
     *
     * @param {object} card
     * @returns {string}
     */
    createDudeValueBadgeHtml(card) {
        const rawValue = card.modifiedValue ?? card.rank;
        if (rawValue === null || rawValue === undefined || rawValue === '') {
            return '';
        }
        const value = Number(rawValue);
        if (Number.isNaN(value)) {
            return '';
        }
        const suitKey = String(card.suit ?? '').toLowerCase();
        let glyph = '';
        let colorClass = 'dt-suit-black';
        let suitLabel = '';
        if (suitKey === 'spades') {
            glyph = '♠';
            suitLabel = _('Spades');
        } else if (suitKey === 'clubs') {
            glyph = '♣';
            suitLabel = _('Clubs');
        } else if (suitKey === 'hearts') {
            glyph = '♥';
            colorClass = 'dt-suit-red';
            suitLabel = _('Hearts');
        } else if (suitKey === 'diams' || suitKey === 'diamonds') {
            glyph = '♦';
            colorClass = 'dt-suit-red';
            suitLabel = _('Diamonds');
        }
        const valueLabel = _('Value');
        const title = suitLabel
            ? `${valueLabel}: ${value} ${suitLabel}`
            : `${valueLabel}: ${value}`;
        const suitHtml = glyph
            ? `<span class="dt-card-value-suit">${glyph}</span>`
            : '';
        // WHY: Printed Doomtown cards stack rank over suit. Number first so a
        // column flex (or no-flex fallback) still reads top-to-bottom that way.
        return `<div class="dt-card-value ${colorClass}" title="${this.escapeAttr(title)}" aria-label="${this.escapeAttr(title)}"><span class="dt-card-value-num">${value}</span>${suitHtml}</div>`;
    }

    /**
     * True when this Dude contests deed control with bullets instead of influence
     * (Rattler _24094) and is currently at a deed seat.
     *
     * @param {object} card
     * @returns {boolean}
     */
    isDudeUsingBulletsForDeedControl(card) {
        if (!card || !card.contributesBulletsToDeedControl) {
            return false;
        }
        return /^Deed-\d+$/.test(card.location || '');
    }

    /**
     * Influence chip under the bullets badge on an in-play Dude.
     * While a bullets-for-control Dude is at a deed, the chip shows ModifiedBullets
     * (same metric the contest loop uses) so the board matches deed control.
     *
     * @param {object} card
     * @returns {string}
     */
    createDudeInfluenceBadgeHtml(card) {
        const usesBullets = this.isDudeUsingBulletsForDeedControl(card);
        const influence = usesBullets
            ? Number(card.modifiedBullets ?? card.bullets ?? 0)
            : Number(card.modifiedInfluence ?? card.influence ?? 0);
        const label = usesBullets
            ? _('Influence (bullets for deed control)')
            : _('Influence');
        const extraClass = usesBullets ? ' dt-card-influence-uses-bullets' : '';
        return `<div class="dt-card-influence${extraClass}" title="${this.escapeAttr(label)}" aria-label="${this.escapeAttr(`${label}: ${influence}`)}">${influence}</div>`;
    }

    /**
     * Reminder token when a Dude is using bullets for deed control (rowdy.png art —
     * same "control with bullets" cue as deed Rowdy, titled differently).
     *
     * @param {object} card
     * @returns {string}
     */
    createDudeBulletsForControlBadgeHtml(card) {
        if (!this.isDudeUsingBulletsForDeedControl(card)) {
            return '';
        }
        const label = _('Uses bullets for deed control');
        return `<div class="dt-card-bullets-for-control" title="${this.escapeAttr(label)}" aria-label="${this.escapeAttr(label)}"></div>`;
    }

    /**
     * Control chip + ModifiedControl under the influence badge on an in-play Dude
     * when that value is positive.
     *
     * @param {object} card
     * @returns {string}
     */
    createDudeControlBadgeHtml(card) {
        const control = Number(card.modifiedControl ?? card.control ?? 0);
        if (!(control > 0)) {
            return '';
        }
        const label = _('Control');
        return `<div class="dt-card-control" title="${this.escapeAttr(label)}" aria-label="${this.escapeAttr(`${label}: ${control}`)}">${control}</div>`;
    }

    /**
     * Merge updated Dude props (e.g. after goods attach/trade) and repaint badges.
     * When `options.pulseChanged` is true, scale-pop any stat badge whose value changed.
     *
     * @param {object} dude
     * @param {{ pulseChanged?: boolean }} [options]
     */
    updateDudeInPlayStats(dude, options = {}) {
        if (!dude?.id) {
            return;
        }
        const dudeId = Number(dude.id);
        const prev = this.cardProperties?.[dudeId]
            ? { ...this.cardProperties[dudeId] }
            : null;
        const merged = {
            ...(prev || {}),
            ...dude,
            id: dudeId,
            type: 'dude',
        };
        this.cardProperties[dudeId] = merged;
        this.syncDudePropsInGamedatas(merged);
        this.refreshDudeStatBadges(merged);

        if (options.pulseChanged && prev) {
            const prevBullets = Number(prev.modifiedBullets ?? prev.bullets ?? 0);
            const nextBullets = Number(merged.modifiedBullets ?? merged.bullets ?? 0);
            if (
                prevBullets !== nextBullets ||
                String(prev.shooter ?? '') !== String(merged.shooter ?? '')
            ) {
                this.pulseDudeStatBadge(dudeId, '> .dt-card-bullets');
            }
            const prevUsesBullets = this.isDudeUsingBulletsForDeedControl(prev);
            const nextUsesBullets = this.isDudeUsingBulletsForDeedControl(merged);
            const prevInfluence = prevUsesBullets
                ? prevBullets
                : Number(prev.modifiedInfluence ?? prev.influence ?? 0);
            const nextInfluence = nextUsesBullets
                ? nextBullets
                : Number(merged.modifiedInfluence ?? merged.influence ?? 0);
            if (
                prevInfluence !== nextInfluence ||
                prevUsesBullets !== nextUsesBullets
            ) {
                this.pulseDudeStatBadge(dudeId, '> .dt-card-influence');
            }
            if (
                Number(prev.modifiedControl ?? prev.control ?? 0) !==
                Number(merged.modifiedControl ?? merged.control ?? 0)
            ) {
                this.pulseDudeStatBadge(dudeId, '> .dt-card-control');
            }
            if (
                Number(prev.modifiedUpkeep ?? prev.upkeep ?? 0) !==
                Number(merged.modifiedUpkeep ?? merged.upkeep ?? 0)
            ) {
                this.pulseDudeStatBadge(dudeId, '> .dt-card-upkeep');
            }
            if (
                Number(prev.bounty ?? 0) !== Number(merged.bounty ?? 0) &&
                Number(merged.bounty ?? 0) > 0
            ) {
                this.pulseDudeStatBadge(dudeId, '> .dt-card-wanted > .dt-card-wanted-gr');
            }
            const prevValue = prev.modifiedValue ?? prev.rank;
            const nextValue = merged.modifiedValue ?? merged.rank;
            if (
                nextValue !== null &&
                nextValue !== undefined &&
                nextValue !== '' &&
                Number(prevValue) !== Number(nextValue)
            ) {
                this.pulseDudeStatBadge(dudeId, '> .dt-card-value');
            }
        }
    }

    /**
     * Merge updated Deed props (e.g. Cattle Market continuous CP) and repaint badges.
     * When `options.pulseChanged` is true, scale-pop any stat badge whose value changed.
     *
     * @param {object} deed
     * @param {{ pulseChanged?: boolean }} [options]
     */
    updateDeedInPlayStats(deed, options = {}) {
        if (!deed?.id) {
            return;
        }
        const deedId = Number(deed.id);
        const prev = this.cardProperties?.[deedId]
            ? { ...this.cardProperties[deedId] }
            : null;
        const merged = {
            ...(prev || {}),
            ...deed,
            id: deedId,
            type: 'deed',
        };
        this.cardProperties[deedId] = merged;
        this.syncDeedPropsInGamedatas(merged);
        this.refreshDeedStatBadges(merged);

        if (options.pulseChanged && prev) {
            if (
                Number(prev.modifiedControl ?? prev.control ?? 0) !==
                Number(merged.modifiedControl ?? merged.control ?? 0)
            ) {
                this.pulseDeedStatBadge(deedId, '> .dt-card-control');
            }
            if (
                Number(prev.modifiedProduction ?? prev.production ?? 0) !==
                Number(merged.modifiedProduction ?? merged.production ?? 0)
            ) {
                this.pulseDeedStatBadge(deedId, '> .dt-card-production');
            }
        }
    }

    /**
     * Scale-pop a stat badge on a Dude's board seat and Shootout panel copy (if present).
     *
     * @param {number} dudeId
     * @param {string} childSelector e.g. `> .dt-card-control`
     */
    pulseDudeStatBadge(dudeId, childSelector) {
        if (!dudeId || !childSelector) {
            return;
        }
        const boardBadge = document.querySelector(`#card-${dudeId} ${childSelector}`);
        if (boardBadge) {
            this.pulseBadge(boardBadge);
        }
        const panelBadge = document.querySelector(
            `.dt-shootout-dude[data-card-id="${dudeId}"] .dt-shootout-dude-art ${childSelector}`
        );
        if (panelBadge) {
            this.pulseBadge(panelBadge);
        }
    }

    /**
     * Scale-pop a stat badge on an in-play Deed's board seat.
     *
     * @param {number} deedId
     * @param {string} childSelector e.g. `> .dt-card-production`
     */
    pulseDeedStatBadge(deedId, childSelector) {
        if (!deedId || !childSelector) {
            return;
        }
        const badge = document.querySelector(`#card-${deedId} ${childSelector}`);
        if (badge) {
            this.pulseBadge(badge);
        }
    }

    /**
     * Brief scale pop on any stat badge element whose value changed.
     *
     * @param {HTMLElement} badge
     * @param {() => void} [onDone]
     */
    pulseBadge(badge, onDone) {
        if (!badge) {
            if (typeof onDone === 'function') {
                onDone();
            }
            return;
        }
        badge.classList.remove('dt-badge-pop');
        // WHY: Force reflow so re-adding the class restarts the keyframes.
        void badge.offsetWidth;
        badge.classList.add('dt-badge-pop');
        let finished = false;
        const finish = () => {
            if (finished) {
                return;
            }
            finished = true;
            badge.classList.remove('dt-badge-pop');
            if (typeof onDone === 'function') {
                onDone();
            }
        };
        badge.addEventListener('animationend', finish, { once: true });
        setTimeout(finish, 700);
    }

    /**
     * Keep street / OoT deed lists in sync with Modified* props.
     *
     * @param {object} deed
     */
    syncDeedPropsInGamedatas(deed) {
        const deedId = Number(deed.id);
        const syncList = (list) => {
            if (!Array.isArray(list)) {
                return;
            }
            const idx = list.findIndex((c) => Number(c.id) === deedId);
            if (idx >= 0) {
                list[idx] = { ...list[idx], ...deed };
            }
        };
        syncList(this.gamedatas?.streetCards);
        syncList(this.gamedatas?.outOfTownCards);
    }

    /**
     * Repaint Control / Production / Rowdy badges on an in-play Deed host.
     *
     * @param {object} card
     */
    refreshDeedStatBadges(card) {
        if (!card?.id) {
            return;
        }
        const host = document.getElementById('card-' + card.id);
        if (!host) {
            return;
        }
        host
            .querySelectorAll(
                ':scope > .dt-card-control, :scope > .dt-card-production, :scope > .dt-card-rowdy'
            )
            .forEach((el) => el.remove());

        const badges =
            this.createDeedControlBadgeHtml(card) +
            this.createProductionBadgeHtml(card) +
            this.createDeedRowdyBadgeHtml(card);
        if (!badges) {
            return;
        }

        const colorMarker = host.querySelector(':scope > .dt-card-player-color');
        if (colorMarker) {
            colorMarker.insertAdjacentHTML('beforebegin', badges);
        } else {
            host.insertAdjacentHTML('beforeend', badges);
        }
    }

    /**
     * Keep home / street / town-square dude lists in sync with Modified* props.
     *
     * @param {object} dude
     */
    syncDudePropsInGamedatas(dude) {
        const dudeId = Number(dude.id);
        const syncList = (list) => {
            if (!Array.isArray(list)) {
                return;
            }
            const idx = list.findIndex((c) => Number(c.id) === dudeId);
            if (idx >= 0) {
                list[idx] = { ...list[idx], ...dude };
            }
        };
        syncList(this.gamedatas?.homeCards);
        syncList(this.gamedatas?.streetCards);
        syncList(this.gamedatas?.townSquareCards);
    }

    /**
     * Apply temporary shootout Stud/Draw overrides for panel badges.
     * Board seats read card.shooter from getDudeCurrentBulletType (same live type).
     *
     * WHY: Panel pulse-then-swap still keys off allDrawRound / panelBulletTypes.
     * While `_shootoutPanelBulletVisualHold` is set, keep the *previous* icon
     * on screen so the pulse plays before the Stud/Draw swap.
     *
     * @param {object} card
     * @returns {object}
     */
    withShootoutPanelBulletType(card) {
        if (!card?.id) {
            return card;
        }
        // During pulse-then-swap, keep the icon that was on screen when the
        // transition started (survives showShootoutPanel rebuilds).
        if (this._shootoutPanelBulletVisualHold) {
            const held =
                this._shootoutPanelBulletHoldTypes?.[card.id]
                ?? this._shootoutPanelBulletHoldTypes?.[String(card.id)];
            if (held) {
                return { ...card, shooter: held, _bulletTypeOverridden: true };
            }
            return card;
        }
        const shootout = this.gamedatas?.shootout;
        if (!shootout?.active) {
            return card;
        }
        // WHY _bulletTypeOverridden: stops the Stud-until-end Condition from re-forcing
        // Stud over an explicit panel type (e.g. Dave's all-Draw round).
        if (shootout.allDrawRound) {
            return { ...card, shooter: 'Draw', _bulletTypeOverridden: true };
        }
        const id = Number(card.id);
        const types = shootout.panelBulletTypes || {};
        const override = types[id] ?? types[String(id)];
        if (!override) {
            return card;
        }
        return { ...card, shooter: override, _bulletTypeOverridden: true };
    }

    /**
     * Rebuild bullets / influence / control / upkeep / wanted badges on an in-play Dude node
     * (board seat and Shootout panel copy, when present).
     *
     * @param {object} card
     */
    refreshDudeStatBadges(card) {
        if (!card?.id) {
            return;
        }
        const boardHost = document.getElementById('card-' + card.id);
        if (boardHost) {
            // Board uses current shooter from card props (includes shootout overrides).
            this.paintDudeStatBadges(boardHost, card);
        }
        const shootoutArt = document.querySelector(
            `.dt-shootout-dude[data-card-id="${card.id}"] .dt-shootout-dude-art`
        );
        if (shootoutArt) {
            this.paintDudeStatBadges(shootoutArt, this.withShootoutPanelBulletType(card));
        }
    }

    /**
     * Repaint Stud/Draw badges on every Shootout panel Dude from gamedatas overrides.
     * No-op when the overlay is absent. Does not touch board `#card-{id}` seats.
     */
    applyShootoutPanelBulletTypes() {
        const overlay = document.getElementById('dt-shootout-overlay');
        if (!overlay) {
            return;
        }
        overlay.querySelectorAll('.dt-shootout-dude').forEach((node) => {
            const dudeId = Number(node.dataset.cardId || 0);
            if (!dudeId) {
                return;
            }
            const art = node.querySelector('.dt-shootout-dude-art');
            if (!art) {
                return;
            }
            const props = {
                ...(this.cardProperties?.[dudeId] || {}),
                id: dudeId,
                type: 'dude',
            };
            this.paintDudeStatBadges(art, this.withShootoutPanelBulletType(props));
        });
    }

    /**
     * Brief scale pop on a Shootout panel bullet badge (old type still showing).
     *
     * @param {HTMLElement} badge
     * @param {() => void} [onDone]
     */
    pulseShootoutPanelBulletBadge(badge, onDone) {
        if (!badge) {
            if (typeof onDone === 'function') {
                onDone();
            }
            return;
        }
        badge.classList.remove('dt-shootout-bullet-type-pop');
        // WHY: Force reflow so re-adding the class restarts the keyframes.
        void badge.offsetWidth;
        badge.classList.add('dt-shootout-bullet-type-pop');
        let finished = false;
        const finish = () => {
            if (finished) {
                return;
            }
            finished = true;
            badge.classList.remove('dt-shootout-bullet-type-pop');
            if (typeof onDone === 'function') {
                onDone();
            }
        };
        badge.addEventListener('animationend', finish, { once: true });
        // Safety if the node is detached mid-anim (panel rebuild).
        setTimeout(finish, 700);
    }

    /**
     * Snapshot the Stud/Draw currently painted on panel dudes (pre-swap).
     *
     * @returns {Record<string, string>}
     */
    snapshotShootoutPanelBulletHoldTypes() {
        const holdTypes = { ...(this._shootoutPanelBulletHoldTypes || {}) };
        document
            .querySelectorAll('#dt-shootout-overlay .dt-shootout-dude')
            .forEach((node) => {
                const id = String(node.dataset.cardId || '');
                if (!id || holdTypes[id]) {
                    return;
                }
                const badge = node.querySelector(
                    '.dt-shootout-dude-art > .dt-card-bullets'
                );
                if (!badge?.classList) {
                    return;
                }
                if (badge.classList.contains('dt-card-bullets-stud')) {
                    holdTypes[id] = 'Stud';
                } else if (badge.classList.contains('dt-card-bullets-draw')) {
                    holdTypes[id] = 'Draw';
                }
            });
        return holdTypes;
    }

    /**
     * Visual Stud/Draw for a panel dude under a given override snapshot.
     * Prefer override / all-Draw; else printed shooter from cardProperties.
     *
     * @param {string|number} dudeId
     * @param {boolean} allDrawRound
     * @param {Record<string, string>} bulletTypes
     * @returns {string|null}
     */
    getShootoutPanelBulletVisualType(dudeId, allDrawRound, bulletTypes) {
        if (allDrawRound) {
            return 'Draw';
        }
        const id = String(dudeId);
        const types = bulletTypes || {};
        const override = types[id] ?? types[Number(id)];
        if (override) {
            return override;
        }
        const props =
            this.cardProperties?.[id] || this.cardProperties?.[Number(id)] || null;
        return props?.shooter || null;
    }

    /**
     * Dude ids whose panel Stud/Draw icon actually changes between two snapshots.
     * WHY: Pulse only those badges — Rattler (_24094) must not pop the lone opposing Draw.
     *
     * @param {boolean} prevAllDraw
     * @param {Record<string, string>} prevTypes
     * @param {boolean} nextAllDraw
     * @param {Record<string, string>} nextTypes
     * @returns {string[]}
     */
    getShootoutPanelBulletTypeChanges(prevAllDraw, prevTypes, nextAllDraw, nextTypes) {
        const ids = new Set();
        document
            .querySelectorAll('#dt-shootout-overlay .dt-shootout-dude')
            .forEach((node) => {
                const id = String(node.dataset.cardId || '');
                if (id) {
                    ids.add(id);
                }
            });
        Object.keys(prevTypes || {}).forEach((id) => ids.add(String(id)));
        Object.keys(nextTypes || {}).forEach((id) => ids.add(String(id)));

        const changed = [];
        ids.forEach((id) => {
            const before = this.getShootoutPanelBulletVisualType(
                id,
                prevAllDraw,
                prevTypes || {}
            );
            const after = this.getShootoutPanelBulletVisualType(
                id,
                nextAllDraw,
                nextTypes || {}
            );
            if (before !== after) {
                changed.push(id);
            }
        });
        return changed;
    }

    /**
     * Pulse current (pre-change) panel bullet badges, then swap Stud/Draw.
     * WHY: Telegraph the change on the old icon; apply overrides only after the pop.
     * Only badges for `changedIds` pulse — hold still covers the whole panel so
     * rebuilds mid-anim do not flash unchanged dudes.
     *
     * @param {string[]|number[]} [changedIds] Ids whose visual type changed.
     *   Omitted on panel-rebuild restart → reuse `_shootoutPanelBulletPulseIds`.
     */
    beginShootoutPanelBulletTypeTransition(changedIds) {
        const gen = (this._shootoutPanelBulletTransitionGen || 0) + 1;
        this._shootoutPanelBulletTransitionGen = gen;
        this._shootoutPanelBulletTypePending = true;
        if (Array.isArray(changedIds)) {
            this._shootoutPanelBulletPulseIds = changedIds.map(String);
        }
        // Snapshot once; rebuilds reuse it so the old icon survives innerHTML replace.
        this._shootoutPanelBulletHoldTypes = this.snapshotShootoutPanelBulletHoldTypes();
        this._shootoutPanelBulletVisualHold = true;

        const start = () => {
            if (gen !== this._shootoutPanelBulletTransitionGen) {
                return;
            }
            const pulseIds = new Set(this._shootoutPanelBulletPulseIds || []);
            const badges = [
                ...document.querySelectorAll(
                    '#dt-shootout-overlay .dt-shootout-dude-art > .dt-card-bullets'
                ),
            ].filter((badge) => {
                if (pulseIds.size === 0) {
                    return false;
                }
                const dude = badge.closest('.dt-shootout-dude');
                const id = String(dude?.dataset.cardId || '');
                return pulseIds.has(id);
            });
            if (badges.length === 0) {
                this.finishShootoutPanelBulletTypeTransition(gen);
                return;
            }
            let remaining = badges.length;
            const oneDone = () => {
                remaining -= 1;
                if (remaining <= 0) {
                    this.finishShootoutPanelBulletTypeTransition(gen);
                }
            };
            badges.forEach((badge) => this.pulseShootoutPanelBulletBadge(badge, oneDone));
        };

        requestAnimationFrame(() => requestAnimationFrame(start));
    }

    /**
     * Release the visual hold and paint the new Stud/Draw icons.
     *
     * @param {number} gen
     */
    finishShootoutPanelBulletTypeTransition(gen) {
        if (gen !== this._shootoutPanelBulletTransitionGen) {
            return;
        }
        this._shootoutPanelBulletVisualHold = false;
        this._shootoutPanelBulletTypePending = false;
        this._shootoutPanelBulletHoldTypes = null;
        this._shootoutPanelBulletPulseIds = null;
        this.applyShootoutPanelBulletTypes();
    }

    /**
     * Replace direct-child stat badges on a Dude host (board card or Shootout art).
     *
     * @param {HTMLElement} host
     * @param {object} card
     */
    paintDudeStatBadges(host, card) {
        if (!host || !card) {
            return;
        }
        host
            .querySelectorAll(
                ':scope > .dt-card-bullets, :scope > .dt-card-value, :scope > .dt-card-influence, :scope > .dt-card-control, :scope > .dt-card-upkeep, :scope > .dt-card-wanted, :scope > .dt-card-job-leader, :scope > .dt-card-job-mark, :scope > .dt-card-bullets-for-control, :scope > .dt-card-condition'
            )
            .forEach((el) => el.remove());

        const badges =
            this.createDudeBulletsBadgeHtml(card) +
            this.createDudeValueBadgeHtml(card) +
            this.createDudeInfluenceBadgeHtml(card) +
            this.createDudeControlBadgeHtml(card) +
            this.createDudeUpkeepBadgeHtml(card) +
            this.createDudeWantedBadgeHtml(card) +
            this.createDudeJobLeaderBadgeHtml(card) +
            this.createDudeJobMarkBadgeHtml(card) +
            this.createDudeBulletsForControlBadgeHtml(card) +
            this.createCardConditionBadgeHtml(card);
        if (!badges) {
            return;
        }

        const colorMarker = host.querySelector(':scope > .dt-card-player-color');
        if (colorMarker) {
            colorMarker.insertAdjacentHTML('beforebegin', badges);
        } else {
            host.insertAdjacentHTML('beforeend', badges);
        }
    }

    /**
     * Wanted poster strip + Ghost Rock value when a Dude has bounty (> 0 ⇒ Wanted).
     * Uses img/tokens/wanted_base.png with bounty overlaid on the GR icon (empty right side).
     *
     * @param {object} card
     * @returns {string}
     */
    createDudeWantedBadgeHtml(card) {
        const bounty = Number(card.bounty ?? 0);
        if (!(bounty > 0)) {
            return '';
        }
        const label = _('Wanted');
        const bountyLabel = _('Bounty');
        return (
            `<div class="dt-card-wanted" title="${this.escapeAttr(`${label} · ${bountyLabel}: ${bounty}`)}" ` +
            `aria-label="${this.escapeAttr(`${label}: ${bounty}`)}">` +
            `<span class="dt-card-wanted-gr">${bounty}</span>` +
            `</div>`
        );
    }

    /**
     * Sheriff-star marker on the Dude leading the current Job.
     * WHY gamedatas.jobLeaderId (not a per-card flag): the leader is a game-wide role
     * that must survive card re-renders (moves, splay rebuilds, shootout panel copies)
     * and reconnects; every Dude builder asks this one source.
     *
     * @param {object} card
     * @returns {string}
     */
    createDudeJobLeaderBadgeHtml(card) {
        const leaderId = Number(this.gamedatas?.jobLeaderId || 0);
        if (!(leaderId > 0) || Number(card?.id) !== leaderId) {
            return '';
        }
        const label = _('Leader');
        return `<div class="dt-card-job-leader" title="${this.escapeAttr(label)}" aria-label="${this.escapeAttr(label)}"></div>`;
    }

    /**
     * Move the Job leader icon to a new Dude (or clear it with 0) on board + panel.
     *
     * @param {number} leaderId 0 clears
     */
    setJobLeaderIcon(leaderId) {
        const id = Number(leaderId) || 0;
        if (this.gamedatas) {
            this.gamedatas.jobLeaderId = id;
        }
        document.querySelectorAll('.dt-card-job-leader').forEach((el) => el.remove());
        if (!(id > 0)) {
            return;
        }
        const card = { ...(this.cardProperties?.[id] || {}), id };
        const html = this.createDudeJobLeaderBadgeHtml(card);
        const board = document.getElementById('card-' + id);
        if (board) {
            board.insertAdjacentHTML('beforeend', html);
        }
        const art = document.querySelector(
            `#dt-shootout-overlay .dt-shootout-dude[data-card-id="${id}"] .dt-shootout-dude-art`
        );
        if (art) {
            art.insertAdjacentHTML('beforeend', html);
        }
    }

    /**
     * Crosshairs marker on the Dude marked by the current Job.
     * WHY gamedatas.jobMarkId: same reasoning as the leader star — one game-wide source
     * survives re-renders and reconnects.
     *
     * @param {object} card
     * @returns {string}
     */
    createDudeJobMarkBadgeHtml(card) {
        const markId = Number(this.gamedatas?.jobMarkId || 0);
        if (!(markId > 0) || Number(card?.id) !== markId) {
            return '';
        }
        const label = _('Mark');
        return `<div class="dt-card-job-mark" title="${this.escapeAttr(label)}" aria-label="${this.escapeAttr(label)}"></div>`;
    }

    /**
     * Move the Job mark icon to a new Dude (or clear it with 0) on board + panel.
     *
     * @param {number} markId 0 clears
     */
    setJobMarkIcon(markId) {
        const id = Number(markId) || 0;
        if (this.gamedatas) {
            this.gamedatas.jobMarkId = id;
        }
        document.querySelectorAll('.dt-card-job-mark').forEach((el) => el.remove());
        if (!(id > 0)) {
            return;
        }
        const card = { ...(this.cardProperties?.[id] || {}), id };
        const html = this.createDudeJobMarkBadgeHtml(card);
        const board = document.getElementById('card-' + id);
        if (board) {
            board.insertAdjacentHTML('beforeend', html);
        }
        const art = document.querySelector(
            `#dt-shootout-overlay .dt-shootout-dude[data-card-id="${id}"] .dt-shootout-dude-art`
        );
        if (art) {
            art.insertAdjacentHTML('beforeend', html);
        }
    }

    /**
     * Signed bonus text for goods / production icons (DT2e plus-sign anatomy).
     * Positive and zero → +N; negative → -N.
     *
     * @param {number} value
     * @returns {string}
     */
    formatBonusDisplay(value) {
        const n = Number(value);
        if (!Number.isFinite(n)) {
            return '';
        }
        if (n > 0) {
            return `+${n}`;
        }
        if (n === 0) {
            return '+0';
        }
        return String(n);
    }

    /**
     * Same as formatBonusDisplay, with the sign in a span for tighter glyph spacing.
     *
     * @param {number} value
     * @returns {string}
     */
    formatBonusDisplayHtml(value) {
        const n = Number(value);
        if (!Number.isFinite(n)) {
            return '';
        }
        if (n > 0) {
            return `<span class="dt-bonus-sign">+</span>${n}`;
        }
        if (n === 0) {
            return `<span class="dt-bonus-sign">+</span>0`;
        }
        return `<span class="dt-bonus-sign">-</span>${Math.abs(n)}`;
    }

    /**
     * Bullets badge on in-play Goods — same position as Dudes.
     * Shown whenever bullets is non-null (including 0). Icon follows shooter:
     * Stud → silver glyph; Draw / Bonus → brass glyph (Bonus matches owner type).
     * No shooter → no badge. Value is signed (+N / -N).
     *
     * @param {object} card
     * @returns {string}
     */
    createGoodsBulletsBadgeHtml(card) {
        // WHY: null = no printed bullet rating; 0 still shows (e.g. Pearl-Handled Revolver).
        if (card.bullets === null || card.bullets === undefined) {
            return '';
        }
        const bullets = Number(card.bullets);
        if (!Number.isFinite(bullets)) {
            return '';
        }
        const shooterRaw = String(card.shooter || '');
        const isStud = /stud/i.test(shooterRaw);
        const isDraw = /draw/i.test(shooterRaw);
        const isBonus = /bonus/i.test(shooterRaw);
        // WHY: Horses / attire without a shooter type must not get a bullet badge.
        if (!isStud && !isDraw && !isBonus) {
            return '';
        }
        // WHY: Printed Bonus bullets are brass (same art as Draw); silver = Stud only.
        const kind = isStud ? 'stud' : 'draw';
        const shooterLabel = _(isStud ? 'Stud' : isDraw ? 'Draw' : 'Bonus');
        const label = _('Bullets');
        const display = this.formatBonusDisplay(bullets);
        const displayHtml = this.formatBonusDisplayHtml(bullets);
        return `<div class="dt-card-bullets dt-card-bullets-${kind} dt-card-bonus" title="${this.escapeAttr(`${shooterLabel} · ${label}`)}" aria-label="${this.escapeAttr(`${shooterLabel} ${label}: ${display}`)}">${displayHtml}</div>`;
    }

    /**
     * Influence badge on in-play Goods — signed bonus; hidden when 0 / null.
     *
     * @param {object} card
     * @returns {string}
     */
    createGoodsInfluenceBadgeHtml(card) {
        if (card.influence === null || card.influence === undefined) {
            return '';
        }
        const influence = Number(card.influence);
        if (!Number.isFinite(influence) || influence === 0) {
            return '';
        }
        const label = _('Influence');
        const display = this.formatBonusDisplay(influence);
        const displayHtml = this.formatBonusDisplayHtml(influence);
        return `<div class="dt-card-influence dt-card-bonus" title="${this.escapeAttr(label)}" aria-label="${this.escapeAttr(`${label}: ${display}`)}">${displayHtml}</div>`;
    }

    /**
     * Control badge on in-play Goods — same position as Dudes; signed; hidden when 0 / null.
     *
     * @param {object} card
     * @returns {string}
     */
    createGoodsControlBadgeHtml(card) {
        if (card.control === null || card.control === undefined) {
            return '';
        }
        const control = Number(card.control);
        if (!Number.isFinite(control) || control === 0) {
            return '';
        }
        const label = _('Control');
        const display = this.formatBonusDisplay(control);
        const displayHtml = this.formatBonusDisplayHtml(control);
        return `<div class="dt-card-control dt-card-bonus" title="${this.escapeAttr(label)}" aria-label="${this.escapeAttr(`${label}: ${display}`)}">${displayHtml}</div>`;
    }

    /**
     * Ghost Rock icon + ModifiedUpkeep in the bottom-right of an in-play Dude.
     *
     * @param {object} card
     * @returns {string}
     */
    createDudeUpkeepBadgeHtml(card) {
        const upkeep = Number(card.modifiedUpkeep ?? card.upkeep ?? 0);
        const label = _('Upkeep');
        return `<div class="dt-card-upkeep" title="${this.escapeAttr(label)}" aria-label="${this.escapeAttr(`${label}: ${upkeep}`)}">${upkeep}</div>`;
    }

    /**
     * Colored controller chip in the bottom-center of an in-play Dude, Deed, or Outfit
     * (7s5s character marker pattern / Doomtown control marker).
     *
     * @param {object} card
     * @param {{ id?: string }} [options] — override marker id (Shootout panel avoids board id clash)
     * @returns {string}
     */
    createControlMarkerHtml(card, options = {}) {
        const playerId = card.controllerId || card.ownerId;
        if (!playerId) {
            return '';
        }
        const player =
            this.getGamedatasPlayer(playerId) ||
            this.bga?.players?.getPlayerById?.(Number(playerId)) ||
            null;
        const color = player?.color || player?.player_color || '';
        if (!color) {
            return '';
        }
        const markerId = options.id || `card-${card.id}-player-color`;
        return `<div id="${markerId}" class="dt-card-player-color" style="--player-color:#${color}" aria-hidden="true"></div>`;
    }

    /**
     * Repaint a deed's controller color chip after control changes.
     *
     * @param {object} card
     */
    updateDeedControlMarker(card) {
        if (!card?.id) {
            return;
        }
        const playerId = card.controllerId || card.ownerId;
        const player =
            this.getGamedatasPlayer(playerId) ||
            this.bga?.players?.getPlayerById?.(Number(playerId)) ||
            null;
        const color = player?.color || player?.player_color || '';
        if (!color) {
            return;
        }

        let marker = document.getElementById('card-' + card.id + '-player-color');
        const host = document.getElementById('card-' + card.id);
        if (!marker && host) {
            host.insertAdjacentHTML('beforeend', this.createControlMarkerHtml(card));
            marker = document.getElementById('card-' + card.id + '-player-color');
        }
        if (marker) {
            marker.style.setProperty('--player-color', '#' + color);
        }
    }

    /**
     * Control chip + ModifiedControl in the center of an in-play Deed.
     *
     * @param {object} card
     * @returns {string}
     */
    createDeedControlBadgeHtml(card) {
        const control = Number(card.modifiedControl ?? card.control ?? 0);
        const label = _('Control');
        return `<div class="dt-card-control" title="${this.escapeAttr(label)}" aria-label="${this.escapeAttr(`${label}: ${control}`)}">${control}</div>`;
    }

    /**
     * True when the deed contests control with bullets (printed keyword or Condition).
     *
     * @param {object} card
     * @returns {boolean}
     */
    isDeedRowdy(card) {
        if (!card) {
            return false;
        }
        const condition = this.ROWDY_CONDITION || 'Rowdy';
        if (Array.isArray(card.conditions) && card.conditions.includes(condition)) {
            return true;
        }
        const keywords = Array.isArray(card.keywords) ? card.keywords : [];
        return keywords.some(
            (kw) => kw === 'Rowdy' || String(kw).startsWith('Rowdy ')
        );
    }

    /**
     * Rowdy token on in-play deeds (control contested with bullets).
     *
     * @param {object} card
     * @returns {string}
     */
    createDeedRowdyBadgeHtml(card) {
        if (!this.isDeedRowdy(card)) {
            return '';
        }
        const label = _('Rowdy');
        return `<div class="dt-card-rowdy" title="${this.escapeAttr(label)}" aria-label="${this.escapeAttr(label)}"></div>`;
    }

    /**
     * Add or remove the Rowdy board icon after Condition / keyword changes.
     *
     * @param {object} card
     */
    updateDeedRowdyBadge(card) {
        if (!card?.id || card.type !== 'deed') {
            return;
        }
        const host = document.getElementById('card-' + card.id);
        if (!host) {
            return;
        }
        const existing = host.querySelector(':scope > .dt-card-rowdy');
        const shouldShow = this.isDeedRowdy(card);
        if (shouldShow && !existing) {
            host.insertAdjacentHTML('beforeend', this.createDeedRowdyBadgeHtml(card));
        } else if (!shouldShow && existing) {
            existing.remove();
        }
    }

    /**
     * Generic Condition indicator badge in the upper-right corner of any in-play card
     * with one or more active Conditions (cues the player to check the hover).
     *
     * @param {object} card
     * @returns {string}
     */
    createCardConditionBadgeHtml(card) {
        const conditions = Array.isArray(card?.conditions) ? card.conditions : [];
        if (!conditions.length) {
            return '';
        }
        const label = _('Conditions');
        const list = conditions.map((c) => _(c)).join(' · ');
        return `<div class="dt-card-condition" aria-label="${this.escapeAttr(`${label}: ${list}`)}">!</div>`;
    }

    /**
     * Add or remove the generic Condition badge on every in-play DOM copy of a card
     * (board seat, Shootout panel dude art, and Shootout panel attachment).
     *
     * @param {object} card
     * @param {{ pulse?: boolean }} [options]
     */
    updateCardConditionBadge(card, { pulse = false } = {}) {
        if (!card?.id) {
            return;
        }
        const id = Number(card.id);
        const hosts = [
            document.getElementById('card-' + id),
            document.querySelector(
                `#dt-shootout-overlay .dt-shootout-dude[data-card-id="${id}"] .dt-shootout-dude-art`
            ),
            document.getElementById('dt-shootout-attach-' + id),
        ].filter(Boolean);

        if (!hosts.length) {
            return;
        }

        const html = this.createCardConditionBadgeHtml(card);
        for (const host of hosts) {
            const existing = Array.from(host.querySelectorAll(':scope > .dt-card-condition'));
            if (!html) {
                if (pulse && existing.length && typeof this.pulseBadge === 'function') {
                    for (const el of existing) {
                        this.pulseBadge(el, () => el.remove());
                    }
                } else {
                    existing.forEach((el) => el.remove());
                }
                continue;
            }
            existing.forEach((el) => el.remove());
            const colorMarker = host.querySelector(':scope > .dt-card-player-color');
            if (colorMarker) {
                colorMarker.insertAdjacentHTML('beforebegin', html);
            } else {
                host.insertAdjacentHTML('beforeend', html);
            }
            if (pulse && typeof this.pulseBadge === 'function') {
                const badge = host.querySelector(':scope > .dt-card-condition');
                if (badge) {
                    this.pulseBadge(badge);
                }
            }
        }
    }

    /**
     * Ghost Rock icon + ModifiedProduction (+N) in the bottom-right of an
     * in-play Outfit or Deed.
     *
     * @param {object} card
     * @returns {string}
     */
    createProductionBadgeHtml(card) {
        const production = Number(card.modifiedProduction ?? card.production ?? 0);
        const display = this.formatBonusDisplay(production);
        const label = _('Production');
        return `<div class="dt-card-production" title="${this.escapeAttr(label)}" aria-label="${this.escapeAttr(`${label}: ${display}`)}">${display}</div>`;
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
        // WHY: Shared footer for every type tippy — avoid duplicating Illustrator
        // in outfit/dude/deed/goods/spell/action/joker builders. Name is a
        // proper credit (do not _() the value).
        if (card.illustrator) {
            const { row } = this.tooltipTableHelpers(card);
            rows.push(row(_('Illustrator'), card.illustrator));
        }
        this.appendConditionsRow(card, rows);
        this.appendAbilityRows(card, rows);
        const textHtml =
            `<div class="dt-basic-tooltip"><table style="border:none;border-collapse:collapse;">${rows.join('')}</table></div>`;
        const html = this.prependCardImageToTextTooltip(card, textHtml);
        this.tippy.addTooltip(targetId, html, delay);
    }

    /**
     * Append rules Text + Flavor rows when present (shared by every type tippy).
     *
     * @param {object} card
     * @param {string[]} rows
     * @param {(label: string, value: string|number, vtop?: boolean) => string} row
     * @param {string} blank
     */
    appendTextAndFlavorRows(card, rows, row, blank) {
        const text = typeof card?.text === 'string' ? card.text.trim() : '';
        const flavor = typeof card?.flavor === 'string' ? card.flavor.trim() : '';
        if (!text && !flavor) {
            return;
        }
        rows.push(blank);
        if (text) {
            rows.push(row(_('Text'), _(text), true));
        }
        if (flavor) {
            // WHY: Italic class matches printed card flavor styling vs rules text.
            rows.push(
                row(
                    _('Flavor'),
                    `<span class="dt-card-tooltip-flavor">${_(flavor)}</span>`,
                    true
                )
            );
        }
    }

    /**
     * Printed Rank + current ModifiedValue for in-play hover (Cattle Market etc.).
     * Skips when the card has no poker value (outfits / null Rank and no modifiedValue).
     *
     * @param {object} card
     * @param {string[]} rows
     * @param {(label: string, value: string|number, vtop?: boolean) => string} row
     */
    appendValueRows(card, rows, row) {
        const hasRank = card.rank !== null && card.rank !== undefined && card.rank !== '';
        const hasModified =
            card.modifiedValue !== null &&
            card.modifiedValue !== undefined &&
            card.modifiedValue !== '';
        if (!hasRank && !hasModified) {
            return;
        }
        if (hasRank) {
            rows.push(row(_('Printed&nbsp;Value'), card.rank));
        }
        // WHY always show Current Value when present: in-play value can differ from Rank
        // (Kung Fu, Cattle Market) and Tippy must not lie after cardValueChanged.
        if (hasModified) {
            rows.push(row(_('Current&nbsp;Value'), card.modifiedValue));
        }
    }

    /**
     * Append Conditions to the hover table (7s5s conditionsRow pattern).
     *
     * @param {object} card
     * @param {string[]} rows
     */
    appendConditionsRow(card, rows) {
        const conditions = Array.isArray(card?.conditions) ? card.conditions : [];
        if (!conditions.length) {
            return;
        }
        const row = (label, value, vtop) =>
            `<tr><td style="padding-right:10px;${vtop ? 'vertical-align:top;' : ''}">${label}</td><td>${value}</td></tr>`;
        rows.push('<tr><td colspan="2"><hr></td></tr>');
        rows.push(
            row(
                _('Conditions'),
                conditions.map((c) => _(c)).join('<br>'),
                true
            )
        );
    }

    /**
     * Rebuild Tippy after mutating card.conditions / actions (7s refreshTooltipForCard).
     *
     * @param {object} card
     */
    refreshTooltipForCard(card) {
        if (!card?.id) {
            return;
        }
        this.createTooltipForCard(card);
        const panelDudeId = `dt-shootout-dude-${card.id}`;
        if (document.getElementById(panelDudeId)) {
            this.createTooltipForCard(card, panelDudeId, Utilities.CARD_TOOLTIP_DELAY);
        }
        const panelAttachId = `dt-shootout-attach-${card.id}`;
        if (document.getElementById(panelAttachId)) {
            this.createTooltipForCard(card, panelAttachId, Utilities.CARD_TOOLTIP_DELAY);
        }
    }

    /**
     * Append Actions + Reacts to the hover table (7s5s Available Actions pattern).
     * Used abilities render with <s> strikethrough via .available === false.
     *
     * @param {object} card
     * @param {string[]} rows
     */
    appendAbilityRows(card, rows) {
        if (!card?.controllerId || card.location === 'hand') {
            return;
        }
        const actions = Array.isArray(card.actions) ? card.actions : [];
        const reacts = Array.isArray(card.reacts) ? card.reacts : [];
        if (!actions.length && !reacts.length) {
            return;
        }

        const strikeIf = (used, text) => (used ? `<s>${text}</s>` : text);
        const row = (label, value, vtop) =>
            `<tr><td style="padding-right:10px;${vtop ? 'vertical-align:top;' : ''}">${label}</td><td>${value}</td></tr>`;
        const labelOf = (a) => _(a.shortName || a.name || '');

        const lines = [
            ...actions.map((a) => strikeIf(!a.available, labelOf(a))),
            ...reacts.map((r) => strikeIf(!r.available, labelOf(r))),
        ];

        rows.push('<tr><td colspan="2"><hr></td></tr>');
        rows.push(row(_('Abilities'), lines.join('<br>'), true));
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
        this.appendTextAndFlavorRows(card, rows, row, blank);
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
            // WHY current bullets: badge shows ModifiedBullets (Bobo Huckster bonus, goods).
            // Printed stays visible when they differ so the bonus is readable in hover.
            row(_('Bullets'), card.modifiedBullets ?? card.bullets ?? ''),
            ...(
                card.modifiedBullets !== undefined
                && card.modifiedBullets !== null
                && Number(card.modifiedBullets) !== Number(card.bullets ?? 0)
                    ? [row(_('Printed&nbsp;Bullets'), card.bullets ?? '')]
                    : []
            ),
            row(_('Influence'), card.influence ?? ''),
        ];

        if (Number(card.modifiedControl ?? 0) > 0) {
            rows.push(row(_('Control'), card.modifiedControl));
        }

        if (Number(card.bounty ?? 0) > 0) {
            // Rulebook: while a dude has bounty, they are wanted.
            rows.push(row(_('Wanted'), `${_('Bounty')}: ${Number(card.bounty)}`));
        }

        rows.push(
            row(_('Upkeep'), card.upkeep ?? ''),
            row(_('Shooter'), card.shooter ? _(card.shooter) : ''),
            row(_('Cost'), card.cost ?? ''),
        );
        if (card.effectiveCost !== undefined && card.effectiveCost !== null && Number(card.effectiveCost) !== Number(card.cost)) {
            rows.push(row(_('Current&nbsp;Cost'), card.effectiveCost));
        }
        this.appendValueRows(card, rows, row);

        if (keywords) {
            rows.push(row(_('Keywords'), keywords, true));
        }
        this.appendTextAndFlavorRows(card, rows, row, blank);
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
            row(_('Current&nbsp;Production'), card.modifiedProduction ?? ''),
            row(_('Cost'), card.cost ?? ''),
        ];
        if (card.effectiveCost !== undefined && card.effectiveCost !== null && Number(card.effectiveCost) !== Number(card.cost)) {
            rows.push(row(_('Current&nbsp;Cost'), card.effectiveCost));
        }
        this.appendValueRows(card, rows, row);

        if (keywords) {
            rows.push(row(_('Keywords'), keywords, true));
        }
        this.appendTextAndFlavorRows(card, rows, row, blank);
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

        const bonusOrBlank = (value) =>
            value === null || value === undefined || value === ''
                ? ''
                : this.formatBonusDisplay(value);

        const rows = [
            row(_('Title'), _(card.title || '')),
            row(_('Type'), this.cardTypeLabel(card.type)),
            row(_('Gang'), card.gang ? _(card.gang) : ''),
            blank,
            row(_('Bullets'), bonusOrBlank(card.bullets)),
            row(_('Influence'), bonusOrBlank(card.influence)),
            row(_('Control'), bonusOrBlank(card.control)),
            row(_('Shooter'), card.shooter ? _(card.shooter) : ''),
            row(_('Cost'), card.cost ?? ''),
        ];
        this.appendValueRows(card, rows, row);

        if (keywords) {
            rows.push(row(_('Keywords'), keywords, true));
        }
        this.appendTextAndFlavorRows(card, rows, row, blank);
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
        this.appendValueRows(card, rows, row);

        if (keywords) {
            rows.push(row(_('Keywords'), keywords, true));
        }
        this.appendTextAndFlavorRows(card, rows, row, blank);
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
        this.appendValueRows(card, rows, row);

        if (keywords) {
            rows.push(row(_('Keywords'), keywords, true));
        }
        this.appendTextAndFlavorRows(card, rows, row, blank);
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
        this.appendTextAndFlavorRows(card, rows, row, blank);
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
     * Hook BGA log formatting so card inject tokens become hoverable badges
     * (7s5s format_string_recursive_with_injection pattern).
     */
    setupLogCardInjection() {
        const gameui = this.bga?.gameui;
        if (!gameui || typeof gameui.format_string_recursive !== 'function') {
            return;
        }

        if (!this._format_string_recursive_original) {
            this._format_string_recursive_original =
                gameui.format_string_recursive.bind(gameui);
            gameui.format_string_recursive = (log, args) =>
                this.format_string_recursive_with_injection(log, args);
        }

        const queue = this.notifqueue || gameui.notifqueue;
        if (queue && !this._logTooltipHooked) {
            this._logTooltipHooked = true;
            dojo.connect(queue, 'addToLog', () => {
                this.addTooltipsToLog();
            });
        }
    }

    /**
     * @param {string} log
     * @param {object} args
     * @returns {string}
     */
    format_string_recursive_with_injection(log, args) {
        if (args) {
            // WHY also scan arrays: multi-card notifies pass cards[] for hover hydration.
            const cacheCard = (item) => {
                if (
                    item &&
                    typeof item === 'object' &&
                    !Array.isArray(item) &&
                    item.id &&
                    item.type &&
                    !this.logCardCache[item.id]
                ) {
                    this.logCardCache[item.id] = item;
                }
            };
            for (const key in args) {
                const val = args[key];
                if (Array.isArray(val)) {
                    for (const item of val) {
                        cacheCard(item);
                    }
                } else {
                    cacheCard(val);
                }
            }
        }

        const result = this._format_string_recursive_original(log, args);
        return this.logInject(result);
    }

    /**
     * Replace `[id:type:Title(image)]` tokens with log badge spans.
     *
     * @param {string} log_entry
     * @returns {string}
     */
    logInject(log_entry) {
        if (!log_entry || typeof log_entry !== 'string') {
            return log_entry;
        }

        // Image is the last `(…)` group ending in a filename; titles may contain (Exp.1).
        const typed_regex =
            /\[(\d+):([^:\[\]]+):([^\[\]]+)\(([^()]+\.(?:jpe?g|png|webp|gif))\)\]/gi;
        const withBadges = log_entry.replace(
            typed_regex,
            (_match, cardId, cardType, cardName, cardImage) =>
                this.getHTMLForLog(cardId, cardName, cardImage, cardType)
        );

        // WHY: PHP sends plain ♥/♦ glyphs in ${cards} / ${card_face} (shared with
        // translated strings); colouring happens here so hearts/diamonds read red
        // in every log line without sending HTML from the server.
        return withBadges.replace(
            /[♥♦]/g,
            (glyph) => `<span class="dt-log-suit-red">${glyph}</span>`
        );
    }

    /**
     * @param {string|null} cardId
     * @param {string} cardName
     * @param {string} cardImage
     * @param {string} [cardType]
     * @returns {string}
     */
    getHTMLForLog(cardId, cardName, cardImage, cardType) {
        this.log_span_num = (this.log_span_num || 0) + 1;
        const spanId = `${this.log_span_num}_dt-card_tt`;
        let dataAttrs = `image="${this.escapeAttr(cardImage)}"`;
        if (cardId) {
            dataAttrs += ` data-card-id="${this.escapeAttr(String(cardId))}"`;
            const cardData = this.cardProperties?.[cardId];
            if (cardData && !this.logCardCache[cardId]) {
                this.logCardCache[cardId] = Object.assign({}, cardData);
            }
        }
        if (cardType) {
            dataAttrs += ` data-card-type="${this.escapeAttr(cardType)}"`;
        }
        const label = _(cardName);
        return `<span id="${spanId}" ${dataAttrs} class="dt-card_tt dt-log-tooltip"><strong>${this.escapeHtml(label)}</strong></span>`;
    }

    /**
     * Attach Tippy hovers to newly added log card badges.
     */
    addTooltipsToLog() {
        document.querySelectorAll('.dt-log-tooltip:not(.tt_processed)').forEach((ele) => {
            ele.classList.add('tt_processed');
            const cardId = ele.getAttribute('data-card-id');
            const cardImage = ele.getAttribute('image');
            const card = cardId
                ? (this.cardProperties?.[cardId] ?? this.logCardCache?.[cardId])
                : null;

            if (card) {
                this.createTooltipForCard(card, ele.id, Utilities.CARD_TOOLTIP_DELAY);
                return;
            }

            const imageUrl = this.getCardImageUrl(cardImage);
            if (!imageUrl) {
                return;
            }
            this.tippy.addTooltip(
                ele.id,
                `<img class="dt-card-tooltip-img" src="${this.escapeAttr(imageUrl)}" alt="" />`,
                Utilities.CARD_TOOLTIP_DELAY
            );
        });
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
            case 'Entrepreneurs':
                return _('Cattle, steam, and cold hard ghost rock');
            case 'Anarchists':
                return _('Kung fu, fire, and freedom for the folk');
            case 'Fearmongers':
                return _('Hexes, horrors, and deals in the dark');
            case 'First Peoples':
                return _('Spirits, shamans, and ancestral wrath');
            default:
                return '';
        }
    }

    /**
     * Day / phase board chrome (globals mirrored in gamedatas).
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
        }

    catch (e) {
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
     * Fly Ghost Rock from an in-play card (e.g. a Deed) into the player's Stash.
     *
     * @param {number|string} playerId
     * @param {number|string} amount
     * @param {number|string} cardId
     * @returns {Promise<void>}
     */
    async animateGhostRockFromCard(playerId, amount, cardId) {
        const value = Number(amount);
        if (!Number.isFinite(value) || value <= 0) {
            return;
        }

        const toEl = document.getElementById('ghostrock-' + playerId);
        const fromEl =
            cardId !== undefined && cardId !== null
                ? document.getElementById('card-' + cardId)
                : null;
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

    /**
     * Soul Blast — blue energy bolt in the shootout panel from Hex → target Dude.
     * Matches card art (cyan bolt). Expands a collapsed panel for the flight.
     *
     * @param {number|string} spellId
     * @param {number|string} targetDudeId
     * @returns {Promise<void>}
     */
    async animate24181Bolt(spellId, targetDudeId) {
        if (!this.areAnimationsActive()) {
            return;
        }

        const spellKey = String(spellId);
        const targetKey = String(targetDudeId);
        if (!spellKey || spellKey === '0' || !targetKey || targetKey === '0') {
            return;
        }

        // WHY: Collapsed body is display:none — zero rects. Open for the cast FX.
        const wasCollapsed = !!this._shootoutPanelCollapsed;
        if (wasCollapsed && typeof this.setShootoutPanelCollapsed === 'function') {
            this.setShootoutPanelCollapsed(false);
            await new Promise((resolve) => requestAnimationFrame(() => resolve()));
        }

        const overlay = document.getElementById('dt-shootout-overlay');
        const fromEl =
            document.getElementById(`dt-shootout-attach-${spellKey}`) ||
            document.getElementById(`card-${spellKey}`);
        const toEl =
            overlay?.querySelector(`.dt-shootout-dude[data-card-id="${targetKey}"]`) ||
            document.getElementById(`card-${targetKey}`);
        if (!fromEl || !toEl) {
            return;
        }

        const fromRect = fromEl.getBoundingClientRect();
        const toRect = toEl.getBoundingClientRect();
        if (fromRect.width <= 0 || toRect.width <= 0) {
            return;
        }

        const x1 = fromRect.left + fromRect.width / 2;
        const y1 = fromRect.top + fromRect.height / 2;
        const x2 = toRect.left + toRect.width / 2;
        const y2 = toRect.top + toRect.height / 2;
        const pathD = this.build24181BoltPath(x1, y1, x2, y2);
        const length = Math.hypot(x2 - x1, y2 - y1);
        if (length < 4) {
            return;
        }

        const layer = document.createElement('div');
        layer.className = 'dt-soul-blast-fx';
        layer.setAttribute('aria-hidden', 'true');
        layer.innerHTML =
            `<svg class="dt-soul-blast-svg" xmlns="http://www.w3.org/2000/svg">` +
            `<defs>` +
            `<filter id="dt-soul-blast-glow" x="-50%" y="-50%" width="200%" height="200%">` +
            `<feGaussianBlur stdDeviation="3.5" result="blur"/>` +
            `<feMerge><feMergeNode in="blur"/><feMergeNode in="SourceGraphic"/></feMerge>` +
            `</filter>` +
            `</defs>` +
            `<path class="dt-soul-blast-bolt-glow" d="${pathD}" pathLength="100"/>` +
            `<path class="dt-soul-blast-bolt" d="${pathD}" pathLength="100"/>` +
            `<circle class="dt-soul-blast-origin" cx="${x1}" cy="${y1}" r="7"/>` +
            `<circle class="dt-soul-blast-impact" cx="${x2}" cy="${y2}" r="10"/>` +
            `</svg>`;
        document.body.appendChild(layer);

        const bolt = layer.querySelector('.dt-soul-blast-bolt');
        const glow = layer.querySelector('.dt-soul-blast-bolt-glow');
        const origin = layer.querySelector('.dt-soul-blast-origin');
        const impact = layer.querySelector('.dt-soul-blast-impact');
        toEl.classList.add('dt-soul-blast-target-hit');

        const duration = 720;
        try {
            const animations = [];
            if (bolt) {
                animations.push(
                    bolt.animate(
                        [
                            { strokeDashoffset: 100, opacity: 0.2 },
                            { strokeDashoffset: 0, opacity: 1, offset: 0.45 },
                            { strokeDashoffset: 0, opacity: 1, offset: 0.75 },
                            { strokeDashoffset: -20, opacity: 0 },
                        ],
                        { duration, easing: 'ease-out', fill: 'forwards' }
                    ).finished
                );
            }
            if (glow) {
                animations.push(
                    glow.animate(
                        [
                            { strokeDashoffset: 100, opacity: 0 },
                            { strokeDashoffset: 0, opacity: 0.85, offset: 0.45 },
                            { strokeDashoffset: 0, opacity: 0.7, offset: 0.75 },
                            { strokeDashoffset: -20, opacity: 0 },
                        ],
                        { duration, easing: 'ease-out', fill: 'forwards' }
                    ).finished
                );
            }
            if (origin) {
                animations.push(
                    origin.animate(
                        [
                            { transform: 'scale(0.4)', opacity: 0.4 },
                            { transform: 'scale(1.35)', opacity: 1, offset: 0.25 },
                            { transform: 'scale(0.8)', opacity: 0 },
                        ],
                        { duration: Math.round(duration * 0.55), easing: 'ease-out', fill: 'forwards' }
                    ).finished
                );
            }
            if (impact) {
                animations.push(
                    impact.animate(
                        [
                            { transform: 'scale(0.2)', opacity: 0, offset: 0 },
                            { transform: 'scale(0.2)', opacity: 0, offset: 0.42 },
                            { transform: 'scale(1.6)', opacity: 1, offset: 0.58 },
                            { transform: 'scale(0.6)', opacity: 0 },
                        ],
                        { duration, easing: 'ease-out', fill: 'forwards' }
                    ).finished
                );
            }
            await Promise.all(animations);
        } catch (e) {
            // Aborted on leave / replay — still clean up.
        }

        layer.remove();
        toEl.classList.remove('dt-soul-blast-target-hit');
    }

    /**
     * Jagged cyan bolt polyline between two viewport points (card-art style).
     *
     * @param {number} x1
     * @param {number} y1
     * @param {number} x2
     * @param {number} y2
     * @returns {string}
     */
    build24181BoltPath(x1, y1, x2, y2) {
        const dx = x2 - x1;
        const dy = y2 - y1;
        const len = Math.hypot(dx, dy) || 1;
        const nx = -dy / len;
        const ny = dx / len;
        const segments = Math.max(5, Math.min(11, Math.round(len / 42)));
        const amp = Math.min(18, Math.max(8, len * 0.08));
        let d = `M ${x1.toFixed(1)} ${y1.toFixed(1)}`;
        for (let i = 1; i < segments; i++) {
            const t = i / segments;
            // Alternate zig-zag; taper amplitude toward the tip.
            const side = i % 2 === 0 ? 1 : -1;
            const taper = Math.sin(Math.PI * t);
            const jitter = amp * side * taper * (0.55 + ((i * 37) % 10) / 20);
            const px = x1 + dx * t + nx * jitter;
            const py = y1 + dy * t + ny * jitter;
            d += ` L ${px.toFixed(1)} ${py.toFixed(1)}`;
        }
        d += ` L ${x2.toFixed(1)} ${y2.toFixed(1)}`;
        return d;
    }

    ///////////////////////////////////////////////////
    //// Game & client states

    /**
     * @param {string} stateName
     * @param {{ args?: object } | null} args
     */
}
