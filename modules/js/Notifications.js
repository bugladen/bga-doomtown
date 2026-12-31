/**
 *------
 * BGA framework: Gregory Isabelli & Emmanuel Colin & BoardGameArena
 * doomtown implementation : © BugLaden
 *
 * This code has been produced on the BGA studio platform for use on http://boardgamearena.com.
 * See http://en.boardgamearena.com/#!doc/Studio for more information.
 * -----
 *
 * modules/js/Notifications.js
 *
 * Client handlers for server notifications (7s5s dojo.subscribe pattern).
 *
 */

import { Utilities } from './Utilities.js';

/**
 * Notification subscriptions and `notif_*` handlers.
 * Game extends this so handlers remain available as `this.*`.
 *
 * Expects the host instance to provide: bga, gamedatas, updateStash, notifqueue.
 */
export class Notifications extends Utilities {
    setupNotifications() {
        debug('notifications subscriptions setup');

        /** @type {Array<[string, number]>} */
        const notifs = [
            ['deckChosen', 1],
            ['playOutfit', 500],
            // stash: dynamic when outfit_id+amount fly GR into Stash (e.g. Action_24012)
            ['stash', null],
            // dealer / bankDebtRepay / production / upkeep / ante: dynamic duration (see handlers)
            ['dealer', null],
            ['bankDebtRepay', null],
            ['newDay', 500],
            ['phaseChange', 500],
            ['ante', null],
            ['production', null],
            ['upkeep', null],
            // discard-from-*: dynamic when a card flies into the pile icon
            ['cardDiscardedFromPlay', null],
            ['cardDiscardedFromHand', null],
            ['cardDiscardedFromDeck', null],
            ['cardPulled', 600],
            ['nightfallHandRefill', 400],
            ['cardBooted', 600],
            ['cardUnbooted', 600],
            ['actionUsed', 1],
            ['actionAdded', 1],
            ['actionRemoved', 1],
            ['actionCardPlayed', 500],
            ['jobAnnounced', 1],
            ['jobSucceeded', 1],
            ['jobStarted', 1],
            // WHY: Every notif_* needs a row here (dojo.subscribe list) — without it the
            // handler never fires and the leader star only appeared after a refresh.
            ['jobLeaderChosen', 1],
            ['jobLeaderCleared', 1],
            ['jobMarkChosen', 1],
            ['jobMarkCleared', 1],
            ['jobPosseUpdated', 1],
            ['reactAdded', 1],
            ['reactRemoved', 1],
            ['cardConditionAdded', 650],
            ['cardConditionRemoved', 650],
            ['condition24012Started', 1],
            ['condition24012Ended', 1],
            ['condition24079Started', 1],
            ['condition24079Ended', 1],
            ['condition24103Started', 1],
            ['condition24103Ended', 1],
            ['condition24116Started', 1],
            ['condition24116Ended', 1],
            ['condition24226Started', 1],
            ['condition24226Ended', 1],
            ['condition24236Started', 1],
            ['condition24236Ended', 1],
            ['startingChoiceHand', 500],
            // startingGangConfirmed: dynamic when unpicked cards slide into Draw deck
            ['startingGangConfirmed', null],
            // startingGang: dynamic when hired dudes fly onto the Outfit
            ['startingGang', null],
            // playDeed: dynamic when hand→street/OoT flight runs
            ['playDeed', null],
            // attachGoods: dynamic when hand→dude-goods flight runs
            ['attachGoods', null],
            // attachSpell: dynamic when hand→dude-spell flight runs
            ['attachSpell', null],
            ['tradeGoods', 650],
            // recruitDude: dynamic when hand→home flight runs
            ['recruitDude', null],
            // moveDude: dynamic duration (flight animation)
            ['moveDude', null],
            // UI-only: Rattler influence-as-bullets reminder (empty log)
            ['dudeBulletsForControlChanged', 1],
            ['deedControlChanged', 500],
            // Cattle Market (_24122): continuous deed CP amount (not controller flip)
            ['deedControlPointsChanged', 650],
            ['deedProductionChanged', 650],
            // ModifiedValue delta → log + Tippy Current Value (EventCardValueChanged / hub)
            ['cardValueChanged', 650],
            ['dudeControlChanged', 650],
            ['dudeInfluenceChanged', 650],
            // Covers bullet badge pulse (~0.55s) on Charlie's Place ±2 and Nightfall expiry
            ['dudeBulletsChanged', 650],
            // Board Stud/Draw badge pulse after EventCardBulletTypeChanged
            ['dudeBulletTypeChanged', 650],
            ['sundownCheck', 500],
            ['victoryPoints', 500],
            ['victory', 500],
            // playHand: dynamic so initial 5-card draw from deck finishes before Lowball
            ['playHand', null],
            // drawCard: dynamic so deck→hand slide (Nightfall refill, card effects) completes in order
            ['drawCard', null],
            // gamblingHand: dynamic for deck-to-hand draw and draw-bonus exchange
            ['gamblingHand', null],
            ['lowballHandReveal', 800],
            ['lowballTie', 500],
            // Dynamic: Lowball / shootout hands slide into the discard icon.
            ['gamblingHandsDiscarded', null],
            ['playerDeckCount', 1],
            ['playerDiscardShuffled', 500],
            ['callOutIssued', 500],
            ['callOutAccepted', 500],
            ['callOutRefused', 500],
            ['shootoutStarted', 800],
            ['shootoutEnded', 500],
            ['posseJoined', 500],
            ['posseLeft', 500],
            ['posseFormed', 500],
            ['tokenEnteredPlay', 400],
            ['tokenRemovedFromGame', 400],
            ['dudeBountyChanged', 650],
            // Hover keywords after a grant (Studio debug_AddKeywordToCard)
            ['cardKeywordsChanged', 1],
            // UI-only status edges (empty log): wanted flag + private hand-cost sync
            ['dudeWantedChanged', 1],
            ['handCostsChanged', 1],
            ['shootoutShooterChosen', 500],
            ['shootoutHandReveal', 800],
            ['shootoutHandRankChanged', 500],
            ['drawHandsExchanged', null],
            ['drawHandCardsReplaced', 800],
            ['shootoutRoundResult', 800],
            // Panel-only Stud/Draw reminder — covers pulse-then-swap (~0.55s)
            ['shootoutPanelBulletTypes', 650],
            // cardAced: dynamic when a non-Dude card flies into Boot Hill
            ['cardAced', null],
            ['bountyCollected', 500],
            // cast24181: dynamic (shootout-panel bolt animation)
            ['cast24181', null],
        ];

        const queue = this.notifqueue || this.bga?.gameui?.notifqueue;
        const animationsOn =
            typeof this.bga?.gameui?.bgaAnimationsActive === 'function'
                ? this.bga.gameui.bgaAnimationsActive()
                : true;

        const supportsDynamic =
            queue && typeof queue.setSynchronousDuration === 'function';

        notifs.forEach(([name, duration]) => {
            dojo.subscribe(name, this, `notif_${name}`);
            if (queue && typeof queue.setSynchronous === 'function') {
                if (duration === null && supportsDynamic) {
                    // Handler must call setSynchronousDuration (awaits Promise animations).
                    queue.setSynchronous(name);
                } else {
                    const fallbackMs = duration === null ? 900 : duration;
                    queue.setSynchronous(name, animationsOn ? fallbackMs : 1);
                }
            }
        });
    }

    /**
     * Release a dynamic synchronous notif after an awaited animation (or immediately).
     *
     * @param {number} [ms]
     */
    releaseNotifQueue(ms = 1) {
        const queue = this.notifqueue || this.bga?.gameui?.notifqueue;
        if (queue && typeof queue.setSynchronousDuration === 'function') {
            queue.setSynchronousDuration(
                this.areAnimationsActive?.() === false ? 1 : Math.max(1, ms)
            );
        }
    }

    /**
     * @param {{ args: object }} notif
     */
    notif_deckChosen(notif) {
        debug('notif_deckChosen');
        debug(notif);

        const args = notif.args;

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
     * @param {{ args: object }} notif
     */
    notif_playOutfit(notif) {
        debug('notif_playOutfit');
        debug(notif);

        const args = notif.args;

        if (this.gamedatas.players[args.player_id]) {
            this.gamedatas.players[args.player_id].gang = args.gang;
            if (!this.gamedatas.players[args.player_id].discard) {
                this.gamedatas.players[args.player_id].discard = [];
            }
        }
        // Catalog size only — never touch the visible icon map. Staging notifs
        // own the icon once chooseStartingDudes begins.
        if (args.deckCount !== undefined) {
            const player = this.getGamedatasPlayer(args.player_id);
            if (player) {
                player.deckCount = args.deckCount;
            }
        }
        if (args.stash !== undefined) {
            this.updateStash(args.player_id, args.stash, args.bank_debt);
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
     * Stash total update. When `outfit_id` + `amount` are set, fly Ghost Rock
     * from that outfit card into the player's panel Stash first.
     *
     * @param {{ args: object }} notif
     */
    async notif_stash(notif) {
        debug('notif_stash');
        debug(notif);

        const args = notif.args;
        const amount = Number(args.amount ?? 0);
        const flyFromCard =
            args.card_id !== undefined &&
            args.card_id !== null &&
            Number(args.card_id) > 0 &&
            Number.isFinite(amount) &&
            amount > 0;
        const flyFromOutfit =
            !flyFromCard &&
            args.outfit_id !== undefined &&
            args.outfit_id !== null &&
            Number.isFinite(amount) &&
            amount > 0;
        try {
            if (
                flyFromCard &&
                typeof this.animateGhostRockFromCard === 'function'
            ) {
                await this.animateGhostRockFromCard(
                    args.player_id,
                    amount,
                    args.card_id
                );
            } else if (
                flyFromOutfit &&
                typeof this.animateGhostRockFromOutfit === 'function'
            ) {
                await this.animateGhostRockFromOutfit(
                    args.player_id,
                    amount,
                    args.outfit_id
                );
            }
            this.updateStash(args.player_id, args.stash, args.bank_debt);
        } finally {
            this.releaseNotifQueue(flyFromCard || flyFromOutfit ? 150 : 1);
        }
    }

    /**
     * @param {{ args: object }} notif
     */
    async notif_dealer(notif) {
        debug('notif_dealer');
        debug(notif);

        const args = notif.args;
        this.gamedatas.dealer = args.player_id;
        this.updateDealerChip(args.player_id);
        const potAmount = Number(args.amount ?? 0);
        try {
            if (
                potAmount > 0 &&
                typeof this.animateGhostRockFromAnte === 'function'
            ) {
                await this.animateGhostRockFromAnte(args.player_id, potAmount);
            }
            if (args.stash !== undefined) {
                this.updateStash(args.player_id, args.stash, args.bank_debt);
            }
            if (args.ante !== undefined && typeof this.updateAnteDisplay === 'function') {
                this.updateAnteDisplay(args.ante);
            }
        } finally {
            // WHY: dynamic sync — wait for pot flight (or a short beat for coin-toss dealer).
            this.releaseNotifQueue(potAmount > 0 ? 200 : 400);
        }
    }

    /**
     * @param {{ args: object }} notif
     */
    notif_newDay(notif) {
        debug('notif_newDay');
        debug(notif);

        const args = notif.args;
        if (typeof this.updateDayPhaseDisplay === 'function') {
            this.updateDayPhaseDisplay(args.day, args.phase);
        }
    }

    /**
     * Mid-day phase change (e.g. Gamblin' → Production); day stays the same.
     *
     * @param {{ args: object }} notif
     */
    notif_phaseChange(notif) {
        debug('notif_phaseChange');
        debug(notif);

        const args = notif.args;
        if (typeof this.updateDayPhaseDisplay === 'function') {
            const day =
                args.day !== undefined ? args.day : this.gamedatas?.day;
            this.updateDayPhaseDisplay(day, args.phase);
        }
    }

    /**
     * Player antes 1 Ghost Rock into the Town Square pot.
     *
     * @param {{ args: object }} notif
     */
    async notif_ante(notif) {
        debug('notif_ante');
        debug(notif);

        const args = notif.args;
        try {
            if (typeof this.animateGhostRockToAnte === 'function') {
                await this.animateGhostRockToAnte(args.player_id);
            }
            this.updateStash(args.player_id, args.stash, args.bank_debt);
            if (typeof this.updateAnteDisplay === 'function') {
                this.updateAnteDisplay(args.ante);
            }
        } finally {
            this.releaseNotifQueue(150);
        }
    }

    /**
     * Player repays borrowed ante Ghost Rock to the bank during Upkeep.
     *
     * @param {{ args: object }} notif
     */
    async notif_bankDebtRepay(notif) {
        debug('notif_bankDebtRepay');
        debug(notif);

        const args = notif.args;
        try {
            this.updateStash(args.player_id, args.stash, args.bank_debt);
        } finally {
            this.releaseNotifQueue(200);
        }
    }

    /**
     * Outfit production: fly Ghost Rock from the outfit into Stash.
     *
     * @param {{ args: object }} notif
     */
    async notif_production(notif) {
        debug('notif_production');
        debug(notif);

        const args = notif.args;
        try {
            if (typeof this.animateGhostRockFromOutfit === 'function') {
                await this.animateGhostRockFromOutfit(
                    args.player_id,
                    args.amount,
                    args.outfit_id
                );
            }
            this.updateStash(args.player_id, args.stash, args.bank_debt);
        } finally {
            this.releaseNotifQueue(150);
        }
    }

    /**
     * Play-hand card moved to discard (Nightfall optional / discard-down).
     * Slides into the discard-pile icon when HandStock + pile chrome are live.
     *
     * @param {{ args: object }} notif
     */
    async notif_cardDiscardedFromHand(notif) {
        debug('notif_cardDiscardedFromHand');
        debug(notif);

        const args = notif.args || {};
        const cardId = Number(args.card_id);
        let played = false;
        try {
            if (Array.isArray(this.gamedatas.hand)) {
                this.gamedatas.hand = this.gamedatas.hand.filter((c) => Number(c.id) !== cardId);
            }
            if (this.startingHand && typeof this.startingHand.getCards === 'function') {
                const inHand = (this.startingHand.getCards() || []).find(
                    (c) => Number(c.id) === cardId
                );
                if (inHand && typeof this.startingHand.removeCards === 'function') {
                    const discardEl =
                        args.player_id !== undefined
                            ? document.getElementById(`${args.player_id}-discard`)
                            : null;
                    const removeSettings = discardEl
                        ? { slideTo: discardEl }
                        : { fadeOut: true };
                    if (typeof this.queueStartingHandMutation === 'function') {
                        await this.queueStartingHandMutation(async () => {
                            await this.startingHand.removeCards([inHand], removeSettings);
                        });
                    } else {
                        if (typeof this.pinStartingHandMeasureWidth === 'function') {
                            this.pinStartingHandMeasureWidth();
                        }
                        await this.startingHand.removeCards([inHand], removeSettings);
                        if (typeof this.syncStartingHandFanWidth === 'function') {
                            this.syncStartingHandFanWidth();
                        }
                    }
                    played = !!discardEl && this.areAnimationsActive?.() !== false;
                }
            }
            if (args.player_id !== undefined) {
                this.updateDiscardCountDisplay(args.player_id, args.discard ?? []);
            }
        } finally {
            this.releaseNotifQueue(played ? 150 : 1);
        }
    }

    /**
     * Top-of-deck mill (Mahogany, Arnold, …). Flies the revealed face from the
     * deck count glyph into the discard pile; deck count arrives via playerDeckCount.
     *
     * @param {{ args: object }} notif
     */
    async notif_cardDiscardedFromDeck(notif) {
        debug('notif_cardDiscardedFromDeck');
        debug(notif);

        const args = notif.args || {};
        let played = false;
        try {
            if (args.player_id !== undefined) {
                this.updateDiscardCountDisplay(args.player_id, args.discard ?? []);
            }
            const card = args.card;
            const playerId = args.player_id;
            if (card && playerId !== undefined && typeof this.animateCardToDiscardPile === 'function') {
                const deckEl =
                    document.getElementById(`${playerId}-deck-count`) ||
                    document.getElementById(`${String(playerId)}-deck-count`);
                const fromRect = deckEl?.getBoundingClientRect?.();
                if (fromRect && fromRect.width > 0) {
                    played = await this.animateCardToDiscardPile(card, fromRect, playerId);
                }
            }
        } finally {
            this.releaseNotifQueue(played ? 150 : 1);
        }
    }

    /**
     * Skill-test / pull reveal (still on top of deck until finishPull).
     *
     * @param {{ args: object }} notif
     */
    notif_cardPulled(notif) {
        debug('notif_cardPulled');
        debug(notif);
    }

    /**
     * Public Nightfall refill log (draws use private drawCard for the owner).
     *
     * @param {{ args: object }} notif
     */
    notif_nightfallHandRefill(notif) {
        debug('notif_nightfallHandRefill');
        debug(notif);
    }

    /**
     * Card left play into the owner's discard pile (upkeep unpaid, effects, Hex
     * React, sidekick casualty, …). Flies the face into the pile icon.
     *
     * @param {{ args: object }} notif
     */
    async notif_cardDiscardedFromPlay(notif) {
        debug('notif_cardDiscardedFromPlay');
        debug(notif);

        const args = notif.args || {};
        const cardId = args.card_id;
        const card =
            args.card ||
            (cardId !== undefined ? this.cardProperties?.[cardId] : null) ||
            null;
        const boardCard =
            cardId !== undefined ? document.getElementById('card-' + cardId) : null;
        const shootoutAttach =
            cardId !== undefined
                ? document.getElementById(`dt-shootout-attach-${cardId}`)
                : null;
        const goodsStack = boardCard?.closest?.('.dt-goods-stack') || null;
        const locationStack = boardCard?.closest?.('.dt-location-stack') || null;

        // WHY: Prefer the shootout-panel clone as flight origin when it's on-
        // screen — that's where the player is looking mid-shootout (Dave Hex).
        // Collapsed panel / Noon discard → board seat / goods face instead.
        const shootoutRect = shootoutAttach?.getBoundingClientRect?.();
        const boardRect = boardCard?.getBoundingClientRect?.();
        const fromRect =
            shootoutRect && shootoutRect.width > 0
                ? shootoutRect
                : boardRect && boardRect.width > 0
                  ? boardRect
                  : null;
        const wasBooted = !!(
            card?.booted ||
            shootoutAttach?.classList?.contains('dt-booted') ||
            boardCard?.classList?.contains('dt-booted')
        );

        let played = false;
        try {
            if (cardId !== undefined && typeof this.removeCardNode === 'function') {
                this.removeCardNode(cardId);
                // WHY: Goods/spells live in a .dt-goods-stack, not a location stack —
                // refresh tuck metrics so remaining attachments re-pack after remove.
                if (goodsStack?.isConnected && typeof this.refreshGoodsStackMetrics === 'function') {
                    this.refreshGoodsStackMetrics(goodsStack);
                }
                if (
                    locationStack?.isConnected &&
                    typeof this.refreshLocationStackMetrics === 'function'
                ) {
                    this.refreshLocationStackMetrics(locationStack);
                }
            }

            if (Array.isArray(this.gamedatas.homeCards)) {
                this.gamedatas.homeCards = this.gamedatas.homeCards.filter(
                    (c) => Number(c.id) !== Number(cardId)
                );
            }
            if (Array.isArray(this.gamedatas.streetCards)) {
                this.gamedatas.streetCards = this.gamedatas.streetCards.filter(
                    (c) => Number(c.id) !== Number(cardId)
                );
            }
            // WHY: Attachments (goods/spells) are listed here for board + shootout
            // rebuilds. Drop them so a later showShootoutPanel doesn't resurrect a
            // discarded Hex/goods on the posse clone.
            if (Array.isArray(this.gamedatas?.dudeAttachments)) {
                this.gamedatas.dudeAttachments = this.gamedatas.dudeAttachments.filter(
                    (c) => Number(c.id) !== Number(cardId)
                );
            }
            if (this.cardProperties && cardId !== undefined) {
                delete this.cardProperties[cardId];
            }

            // WHY: Shootout attach faces are DOM copies (`dt-shootout-attach-{id}`),
            // not `#card-{id}` — same split as boot sync. Discard must peel the
            // panel clone or Dave's Hex / sidekick casualties leave a ghost face.
            this.syncShootoutPanelAttachmentRemoved(cardId);

            if (args.player_id !== undefined) {
                this.updateDiscardCountDisplay(args.player_id, args.discard ?? []);
            }

            // WHY: Casualty / leave-play must refresh panel Influence and Control.
            if (args.influence !== undefined || args.control !== undefined) {
                const panelPlayerId = Number(args.controller_id ?? args.player_id);
                const player = this.gamedatas.players?.[panelPlayerId] || {};
                if (typeof this.updateControlInfluence === 'function') {
                    this.updateControlInfluence(
                        panelPlayerId,
                        args.control !== undefined
                            ? Number(args.control)
                            : Number(player.control ?? 0),
                        args.influence !== undefined
                            ? Number(args.influence)
                            : Number(player.influence ?? 0)
                    );
                }
            }

            // WHY: Discarding attached goods can drop host influence / Stud (Erik _24070,
            // Fancy New Hat, Pearl-Handled Revolver). Attach/trade already ship dude props.
            if (args.dude && typeof this.updateDudeInPlayStats === 'function') {
                this.updateDudeInPlayStats(args.dude, { pulseChanged: true });
            }

            if (
                card &&
                fromRect &&
                args.player_id !== undefined &&
                typeof this.animateCardToDiscardPile === 'function'
            ) {
                played = await this.animateCardToDiscardPile(card, fromRect, args.player_id, {
                    wasBooted,
                });
            }
        } finally {
            this.releaseNotifQueue(played ? 150 : 1);
        }
    }

    /**
     * Card boots (sideways). CSS transition on .dt-card handles the rotate.
     *
     * @param {{ args: object }} notif
     */
    notif_cardBooted(notif) {
        debug('notif_cardBooted');
        debug(notif);

        const args = notif.args || {};
        const cardId = args.card_id;
        const card = this.cardProperties?.[cardId];
        if (card) {
            card.booted = true;
        }

        const cardElement = document.getElementById('card-' + cardId);
        if (cardElement) {
            cardElement.classList.add('dt-booted');
            const stack = cardElement.closest?.('.dt-location-stack');
            if (stack && typeof this.refreshLocationStackMetrics === 'function') {
                this.refreshLocationStackMetrics(stack);
            }
        }

        // WHY: Shootout posse / attach faces are DOM copies, not `#card-{id}`.
        this.syncShootoutPanelBooted(cardId, true);
    }

    /**
     * Card unboots (upright). CSS transition on .dt-card handles the rotate.
     *
     * @param {{ args: object }} notif
     */
    notif_cardUnbooted(notif) {
        debug('notif_cardUnbooted');
        debug(notif);

        const args = notif.args || {};
        const cardId = args.card_id;
        const card = this.cardProperties?.[cardId];
        if (card) {
            card.booted = false;
        }

        const cardElement = document.getElementById('card-' + cardId);
        if (cardElement) {
            cardElement.classList.remove('dt-booted');
            const stack = cardElement.closest?.('.dt-location-stack');
            if (stack && typeof this.refreshLocationStackMetrics === 'function') {
                this.refreshLocationStackMetrics(stack);
            }
        }

        this.syncShootoutPanelBooted(cardId, false);
    }

    /**
     * Keep Shootout panel clones + gamedatas.shootout booted flags in sync.
     * No-op when there is no active shootout / no matching panel node.
     *
     * @param {number|string} cardId
     * @param {boolean} booted
     */
    syncShootoutPanelBooted(cardId, booted) {
        const id = Number(cardId);
        if (!id) {
            return;
        }

        const markBooted = (list) => {
            if (!Array.isArray(list)) {
                return list;
            }
            return list.map((d) => (Number(d.id) === id ? { ...d, booted: !!booted } : d));
        };

        if (this.gamedatas?.shootout) {
            this.gamedatas.shootout.leaderPosse = markBooted(this.gamedatas.shootout.leaderPosse);
            this.gamedatas.shootout.markPosse = markBooted(this.gamedatas.shootout.markPosse);
        }

        if (Array.isArray(this.gamedatas?.dudeAttachments)) {
            this.gamedatas.dudeAttachments = this.gamedatas.dudeAttachments.map((c) =>
                Number(c.id) === id ? { ...c, booted: !!booted } : c
            );
        }

        const posseDude = document.querySelector(
            `#dt-shootout-overlay .dt-shootout-dude[data-card-id="${id}"]`
        );
        if (posseDude) {
            posseDude.classList.toggle('dt-shootout-dude-booted', !!booted);
        }

        const attach = document.getElementById(`dt-shootout-attach-${id}`);
        if (attach) {
            attach.classList.toggle('dt-booted', !!booted);
            const stack = attach.closest?.('.dt-goods-stack');
            if (stack && typeof this.refreshGoodsStackMetrics === 'function') {
                this.refreshGoodsStackMetrics(stack);
            }
        }
    }

    /**
     * Remove a discarded goods/spell from the Shootout panel attach clone.
     * No-op when there is no matching `#dt-shootout-attach-{id}` (Noon discard,
     * or Dude not in posse). Avoids a full panel rebuild so shooter/casualty
     * selection handlers stay alive — same WHY as syncShootoutPanelBooted.
     *
     * @param {number|string} cardId
     */
    syncShootoutPanelAttachmentRemoved(cardId) {
        const id = Number(cardId);
        if (!id) {
            return;
        }

        const attach = document.getElementById(`dt-shootout-attach-${id}`);
        if (!attach) {
            return;
        }

        if (attach._tippy && !attach._tippy.state?.isDestroyed) {
            attach._tippy.destroy();
        }
        const stack = attach.closest?.('.dt-goods-stack');
        attach.remove();
        if (stack && typeof this.refreshGoodsStackMetrics === 'function') {
            this.refreshGoodsStackMetrics(stack);
        }
    }

    /**
     * Printed Action/React used/refreshed — update hover strikethrough (7s5s actionUsed).
     * Reacts reuse the same notif until a dedicated reactUsed is needed.
     *
     * @param {{ args: object }} notif
     */
    notif_actionUsed(notif) {
        debug('notif_actionUsed');
        debug(notif);

        const args = notif.args || {};
        const card = this.cardProperties?.[args.ownerId];
        if (!card) {
            return;
        }
        const ability =
            (Array.isArray(card.actions)
                ? card.actions.find((a) => a.id === args.actionId)
                : null) ||
            (Array.isArray(card.reacts)
                ? card.reacts.find((r) => r.id === args.actionId)
                : null);
        if (!ability) {
            return;
        }
        ability.available = !args.used;
        this.createTooltipForCard(card);
    }

    /**
     * @param {{ args: object }} notif
     */
    notif_actionCardPlayed(notif) {
        debug('notif_actionCardPlayed');
        debug(notif);
        const args = notif.args || {};
        if (args.card && args.card_id) {
            this.cardProperties = this.cardProperties || {};
            this.cardProperties[args.card_id] = args.card;
        }
        if (args.stash !== undefined && args.player_id) {
            this.scoreCtrl?.[args.player_id]?.toValue?.(Number(args.stash));
            // Stash counter may live on player panel — refresh if helper exists.
            if (typeof this.updatePlayerStash === 'function') {
                this.updatePlayerStash(args.player_id, Number(args.stash));
            }
        }
    }

    /**
     * Job announced — log-only; hydrate hover props for hand Jobs opponents never saw.
     *
     * @param {{ args: object }} notif
     */
    notif_jobAnnounced(notif) {
        debug('notif_jobAnnounced');
        debug(notif);
        const args = notif.args || {};
        if (args.card && args.card_id) {
            this.cardProperties = this.cardProperties || {};
            this.cardProperties[args.card_id] = {
                ...(this.cardProperties[args.card_id] || {}),
                ...args.card,
            };
        }
    }

    /**
     * Job succeeded — log-only; hydrate hover props for the Job card.
     *
     * @param {{ args: object }} notif
     */
    notif_jobSucceeded(notif) {
        debug('notif_jobSucceeded');
        debug(notif);
        const args = notif.args || {};
        if (args.card && args.card_id) {
            this.cardProperties = this.cardProperties || {};
            this.cardProperties[args.card_id] = {
                ...(this.cardProperties[args.card_id] || {}),
                ...args.card,
            };
        }
    }

    /**
     * @param {{ args: object }} notif
     */
    notif_jobStarted(notif) {
        debug('notif_jobStarted');
        debug(notif);
    }

    /**
     * Job leader chosen — hydrate props and paint the leader icon.
     *
     * @param {{ args: object }} notif
     */
    notif_jobLeaderChosen(notif) {
        debug('notif_jobLeaderChosen');
        debug(notif);
        const args = notif.args || {};
        if (args.card && args.card_id) {
            this.cardProperties = this.cardProperties || {};
            this.cardProperties[args.card_id] = {
                ...(this.cardProperties[args.card_id] || {}),
                ...args.card,
            };
        }
        this.setJobLeaderIcon(Number(args.leader_dude_id || args.card_id || 0));
    }

    /**
     * Job ended — remove the leader icon.
     *
     * @param {{ args: object }} notif
     */
    notif_jobLeaderCleared(notif) {
        debug('notif_jobLeaderCleared');
        debug(notif);
        this.setJobLeaderIcon(0);
    }

    /**
     * Job mark chosen — hydrate props and paint the crosshairs icon.
     *
     * @param {{ args: object }} notif
     */
    notif_jobMarkChosen(notif) {
        debug('notif_jobMarkChosen');
        debug(notif);
        const args = notif.args || {};
        if (args.card && args.card_id) {
            this.cardProperties = this.cardProperties || {};
            this.cardProperties[args.card_id] = {
                ...(this.cardProperties[args.card_id] || {}),
                ...args.card,
            };
        }
        this.setJobMarkIcon(Number(args.mark_dude_id || args.card_id || 0));
    }

    /**
     * Job ended — remove the crosshairs icon.
     *
     * @param {{ args: object }} notif
     */
    notif_jobMarkCleared(notif) {
        debug('notif_jobMarkCleared');
        debug(notif);
        this.setJobMarkIcon(0);
    }

    /**
     * @param {{ args: object }} notif
     */
    notif_jobPosseUpdated(notif) {
        debug('notif_jobPosseUpdated');
        debug(notif);
    }

    /**
     * @param {{ args: object }} notif
     */
    notif_actionAdded(notif) {
        debug('notif_actionAdded');
        debug(notif);

        const args = notif.args || {};
        const card = this.cardProperties?.[args.cardId];
        if (!card || !args.action) {
            return;
        }
        if (!Array.isArray(card.actions)) {
            card.actions = [];
        }
        card.actions.push(args.action);
        card.numberofActions = card.actions.length;
        this.createTooltipForCard(card);
    }

    /**
     * @param {{ args: object }} notif
     */
    notif_actionRemoved(notif) {
        debug('notif_actionRemoved');
        debug(notif);

        const args = notif.args || {};
        const card = this.cardProperties?.[args.cardId];
        if (!card?.actions) {
            return;
        }
        card.actions = card.actions.filter((a) => a.id !== args.actionId);
        card.numberofActions = card.actions.length;
        this.createTooltipForCard(card);
    }

    /**
     * @param {{ args: object }} notif
     */
    notif_reactAdded(notif) {
        debug('notif_reactAdded');
        debug(notif);

        const args = notif.args || {};
        const card = this.cardProperties?.[args.cardId];
        if (!card || !args.react) {
            return;
        }
        if (!Array.isArray(card.reacts)) {
            card.reacts = [];
        }
        card.reacts.push(args.react);
        card.numberofReacts = card.reacts.length;
        this.createTooltipForCard(card);
    }

    /**
     * @param {{ args: object }} notif
     */
    notif_reactRemoved(notif) {
        debug('notif_reactRemoved');
        debug(notif);

        const args = notif.args || {};
        const card = this.cardProperties?.[args.cardId];
        if (!card?.reacts) {
            return;
        }
        card.reacts = card.reacts.filter((r) => r.id !== args.reactId);
        card.numberofReacts = card.reacts.length;
        this.createTooltipForCard(card);
    }

    /**
     * Generic Condition added to any in-play card: sync card.conditions, show/pulse
     * the upper-right Condition badge, and refresh hover.
     *
     * @param {{ args: object }} notif
     */
    notif_cardConditionAdded(notif) {
        debug('notif_cardConditionAdded');
        debug(notif);

        const args = notif.args || {};
        const card = this.cardProperties?.[Number(args.cardId)];
        if (!card) {
            return;
        }
        if (Array.isArray(args.conditions)) {
            card.conditions = [...args.conditions];
        } else if (typeof args.condition === 'string' && args.condition) {
            if (!Array.isArray(card.conditions)) {
                card.conditions = [];
            }
            if (!card.conditions.includes(args.condition)) {
                card.conditions.push(args.condition);
            }
        }
        this.updateCardConditionBadge(card, { pulse: true });
        this.refreshTooltipForCard(card);
    }

    /**
     * Generic Condition removed from any in-play card: sync card.conditions, remove
     * (or keep if other conditions remain) the upper-right Condition badge, and refresh hover.
     *
     * @param {{ args: object }} notif
     */
    notif_cardConditionRemoved(notif) {
        debug('notif_cardConditionRemoved');
        debug(notif);

        const args = notif.args || {};
        const card = this.cardProperties?.[Number(args.cardId)];
        if (!card) {
            return;
        }
        if (Array.isArray(args.conditions)) {
            card.conditions = [...args.conditions];
        } else if (typeof args.condition === 'string' && args.condition) {
            card.conditions = (card.conditions || []).filter((c) => c !== args.condition);
        }
        this.updateCardConditionBadge(card, { pulse: true });
        this.refreshTooltipForCard(card);
    }

    /**
     * The Sloane Gang Nightfall-pending Condition stamped on a Dude (7s Tomoe pattern).
     *
     * @param {{ args: object }} notif
     */
    notif_condition24012Started(notif) {
        debug('notif_condition24012Started');
        debug(notif);

        const args = notif.args || {};
        const card = this.cardProperties?.[args.cardId];
        if (!card) {
            return;
        }
        if (!Array.isArray(card.conditions)) {
            card.conditions = [];
        }
        if (!card.conditions.includes(this.SLOANE_GANG_CONDITION)) {
            card.conditions.push(this.SLOANE_GANG_CONDITION);
        }
        this.updateCardConditionBadge(card);
        this.refreshTooltipForCard(card);
    }

    /**
     * @param {{ args: object }} notif
     */
    notif_condition24012Ended(notif) {
        debug('notif_condition24012Ended');
        debug(notif);

        const args = notif.args || {};
        const card = this.cardProperties?.[args.cardId];
        if (!card) {
            return;
        }
        card.conditions = (card.conditions || []).filter(
            (c) => c !== this.SLOANE_GANG_CONDITION
        );
        this.updateCardConditionBadge(card);
        this.refreshTooltipForCard(card);
    }

    /**
     * Ike Clanton (_24079): temporary Rowdy Condition on a deed + board icon.
     *
     * @param {{ args: object }} notif
     */
    notif_condition24079Started(notif) {
        debug('notif_condition24079Started');
        debug(notif);

        const args = notif.args || {};
        const cardId = Number(args.cardId || args.deed?.id || 0);
        let card = this.cardProperties?.[cardId];
        if (!card && args.deed) {
            card = { ...args.deed };
            this.cardProperties[cardId] = card;
        }
        if (!card) {
            return;
        }
        if (!Array.isArray(card.conditions)) {
            card.conditions = [];
        }
        if (!card.conditions.includes(this.ROWDY_CONDITION)) {
            card.conditions.push(this.ROWDY_CONDITION);
        }
        if (args.deed) {
            Object.assign(card, args.deed);
            card.conditions = Array.isArray(args.deed.conditions)
                ? [...args.deed.conditions]
                : card.conditions;
        }
        this.updateDeedRowdyBadge(card);
        this.updateCardConditionBadge(card);
        this.refreshTooltipForCard(card);
    }

    /**
     * @param {{ args: object }} notif
     */
    notif_condition24079Ended(notif) {
        debug('notif_condition24079Ended');
        debug(notif);

        const args = notif.args || {};
        const cardId = Number(args.cardId || args.deed?.id || 0);
        const card = this.cardProperties?.[cardId];
        if (!card) {
            return;
        }
        card.conditions = (card.conditions || []).filter(
            (c) => c !== this.ROWDY_CONDITION
        );
        if (args.deed) {
            Object.assign(card, args.deed);
            card.conditions = Array.isArray(args.deed.conditions)
                ? [...args.deed.conditions]
                : card.conditions;
        }
        this.updateDeedRowdyBadge(card);
        this.updateCardConditionBadge(card);
        this.refreshTooltipForCard(card);
    }

    /**
     * Jacqueline Isham (_24103): hover Condition while she is a stud until the
     * shootout ends. WHY: Job posse formation has no Shootout panel, so the panel
     * badge swap cannot show it yet.
     *
     * @param {{ args: object }} notif
     */
    notif_condition24103Started(notif) {
        debug('notif_condition24103Started');
        debug(notif);

        const args = notif.args || {};
        const cardId = Number(args.cardId || args.dude?.id || 0);
        let card = this.cardProperties?.[cardId];
        if (!card && args.dude) {
            card = { ...args.dude };
            this.cardProperties = this.cardProperties || {};
            this.cardProperties[cardId] = card;
        }
        if (!card) {
            return;
        }
        if (!Array.isArray(card.conditions)) {
            card.conditions = [];
        }
        if (!card.conditions.includes(this.STUD_UNTIL_END_CONDITION)) {
            card.conditions.push(this.STUD_UNTIL_END_CONDITION);
        }
        this.updateCardConditionBadge(card);
        this.refreshTooltipForCard(card);
        this.repaintDudeBulletsAfterStudCondition(card);
    }

    /**
     * @param {{ args: object }} notif
     */
    notif_condition24103Ended(notif) {
        debug('notif_condition24103Ended');
        debug(notif);

        const args = notif.args || {};
        const cardId = Number(args.cardId || args.dude?.id || 0);
        const card = this.cardProperties?.[cardId];
        if (!card) {
            return;
        }
        card.conditions = (card.conditions || []).filter(
            (c) => c !== this.STUD_UNTIL_END_CONDITION
        );
        this.updateCardConditionBadge(card);
        this.refreshTooltipForCard(card);
        this.repaintDudeBulletsAfterStudCondition(card);
    }

    /**
     * Charlie's Place (_24116): hover Condition while ±2 bullets lasts until Nightfall.
     *
     * @param {{ args: object }} notif
     */
    notif_condition24116Started(notif) {
        debug('notif_condition24116Started');
        debug(notif);

        const args = notif.args || {};
        const card = this.cardProperties?.[Number(args.cardId)];
        const condition = typeof args.condition === 'string' ? args.condition : '';
        if (!card || !condition) {
            return;
        }
        if (!Array.isArray(card.conditions)) {
            card.conditions = [];
        }
        if (!card.conditions.includes(condition)) {
            card.conditions.push(condition);
        }
        this.updateCardConditionBadge(card);
        this.refreshTooltipForCard(card);
    }

    /**
     * @param {{ args: object }} notif
     */
    notif_condition24116Ended(notif) {
        debug('notif_condition24116Ended');
        debug(notif);

        const args = notif.args || {};
        const card = this.cardProperties?.[Number(args.cardId)];
        if (!card) {
            return;
        }
        card.conditions = (card.conditions || []).filter(
            (c) =>
                c !== this.CHARLIES_PLACE_PLUS_BULLETS_CONDITION &&
                c !== this.CHARLIES_PLACE_MINUS_BULLETS_CONDITION
        );
        this.updateCardConditionBadge(card);
        this.refreshTooltipForCard(card);
    }

    /**
     * @param {{ args: object }} notif
     */
    notif_condition24226Started(notif) {
        debug('notif_condition24226Started');
        debug(notif);

        const args = notif.args || {};
        const card = this.cardProperties?.[Number(args.cardId)];
        const condition = typeof args.condition === 'string' ? args.condition : '';
        if (!card || !condition) {
            return;
        }
        if (!Array.isArray(card.conditions)) {
            card.conditions = [];
        }
        if (!card.conditions.includes(condition)) {
            card.conditions.push(condition);
        }
        this.updateCardConditionBadge(card);
        this.refreshTooltipForCard(card);
    }

    /**
     * @param {{ args: object }} notif
     */
    notif_condition24226Ended(notif) {
        debug('notif_condition24226Ended');
        debug(notif);

        const args = notif.args || {};
        const card = this.cardProperties?.[Number(args.cardId)];
        if (!card) {
            return;
        }
        card.conditions = (card.conditions || []).filter(
            (c) => c !== this.HIDING_IN_THE_SHADOWS_CONDITION
        );
        this.updateCardConditionBadge(card);
        this.refreshTooltipForCard(card);
    }

    /**
     * @param {{ args: object }} notif
     */
    notif_condition24236Started(notif) {
        debug('notif_condition24236Started');
        debug(notif);

        const args = notif.args || {};
        const card = this.cardProperties?.[Number(args.cardId)];
        const condition = typeof args.condition === 'string' ? args.condition : '';
        if (!card || !condition) {
            return;
        }
        if (!Array.isArray(card.conditions)) {
            card.conditions = [];
        }
        if (!card.conditions.includes(condition)) {
            card.conditions.push(condition);
        }
        this.updateCardConditionBadge(card);
        this.refreshTooltipForCard(card);
    }

    /**
     * @param {{ args: object }} notif
     */
    notif_condition24236Ended(notif) {
        debug('notif_condition24236Ended');
        debug(notif);

        const args = notif.args || {};
        const card = this.cardProperties?.[Number(args.cardId)];
        if (!card) {
            return;
        }
        card.conditions = (card.conditions || []).filter(
            (c) => c !== this.PINNED_DOWN_CONDITION
        );
        this.updateCardConditionBadge(card);
        this.refreshTooltipForCard(card);
    }

    /**
     * Repaint board seat (and panel copy) so the Stud/Draw icon follows the Condition,
     * then pop the board badge so the change is noticed.
     *
     * @param {object} card
     */
    repaintDudeBulletsAfterStudCondition(card) {
        if (typeof this.refreshDudeStatBadges === 'function') {
            this.refreshDudeStatBadges(card);
        }
        const badge = document.querySelector(`#card-${card.id} > .dt-card-bullets`);
        if (badge && typeof this.pulseShootoutPanelBulletBadge === 'function') {
            this.pulseShootoutPanelBulletBadge(badge);
        }
    }

    /**
     * Dude upkeep: fly Ghost Rock from Stash onto the Dude.
     *
     * @param {{ args: object }} notif
     */
    async notif_upkeep(notif) {
        debug('notif_upkeep');
        debug(notif);

        const args = notif.args;
        try {
            if (typeof this.animateGhostRockToDude === 'function') {
                await this.animateGhostRockToDude(
                    args.player_id,
                    args.amount,
                    args.card_id
                );
            }
            this.updateStash(args.player_id, args.stash, args.bank_debt);
        } finally {
            this.releaseNotifQueue(150);
        }
    }

    /**
     * Private five-card Lowball / gambling hand (above the play hand).
     * Draw-bonus path sends discarded+drawn so cards fly pile→hand / hand→discard
     * instead of a full hand refresh.
     *
     * @param {{ args: object }} notif
     */
    async notif_gamblingHand(notif) {
        debug('notif_gamblingHand');
        debug(notif);

        const args = notif.args || {};
        const hand = Array.isArray(args.hand) ? args.hand : [];
        const discarded = Array.isArray(args.discarded) ? args.discarded : [];
        const drawn = Array.isArray(args.drawn) ? args.drawn : [];
        this.gamedatas.gamblingHand = hand;
        if (args.deckCount !== undefined) {
            const currentId = this.bga.players.getCurrentPlayerId();
            this.updateDeckCountDisplay(currentId, args.deckCount);
        }
        if (args.label && typeof this.setGamblingHandLabel === 'function') {
            this.setGamblingHandLabel(args.label);
        }

        try {
            if (
                discarded.length > 0 &&
                typeof this.exchangeGamblingHandCards === 'function' &&
                this.gamblingHand
            ) {
                await this.exchangeGamblingHandCards(discarded, drawn, hand);
            } else if (typeof this.showGamblingHand === 'function') {
                await this.showGamblingHand(hand, { fromDeck: true });
            }

            // WHY after the slide: Tippy / count badge update once discarded cards
            // have left the row (same order as notif_gamblingHandsDiscarded).
            if (args.discard !== undefined) {
                const currentId = this.bga.players.getCurrentPlayerId();
                this.updateDiscardCountDisplay(currentId, args.discard);
            }

            // Draw-bonus redraw mid-prepare: restore multi-select + Confirm gate.
            // Skip when the hand was just locked in (actConfirmShootoutHand).
            if (
                !args.locked &&
                this._shootoutPrepareHandActive &&
                typeof this.wireShootoutPrepareHandSelection === 'function'
            ) {
                this.wireShootoutPrepareHandSelection();
                if (typeof this.refreshShootoutPrepareHandButtons === 'function') {
                    this.refreshShootoutPrepareHandButtons();
                }
            }
        } finally {
            this.releaseNotifQueue(150);
        }
    }

    /**
     * Public Lowball reveal — log carries faces + rank; refresh own gambling row.
     *
     * @param {{ args: object }} notif
     */
    notif_lowballHandReveal(notif) {
        debug('notif_lowballHandReveal');
        debug(notif);

        const args = notif.args;
        if (!this.gamedatas.lowballReveals) {
            this.gamedatas.lowballReveals = {};
        }
        this.gamedatas.lowballReveals[args.player_id] = {
            cards: args.cards,
            handRank: args.hand_rank,
            hand: args.hand,
        };

        const currentId = Number(this.bga.players.getCurrentPlayerId());
        if (Number(args.player_id) === currentId && Array.isArray(args.hand)) {
            this.gamedatas.gamblingHand = args.hand;
            if (typeof this.showGamblingHand === 'function') {
                void this.showGamblingHand(args.hand);
            }
        }
    }

    /**
     * Identical Lowball hands — tied players will redraw.
     *
     * @param {{ args: object }} notif
     */
    notif_lowballTie(notif) {
        debug('notif_lowballTie');
        debug(notif);
    }

    /**
     * Lowball / shootout draw hands discarded — slide the visible gambling row
     * into the local discard icon, then refresh all discard counts.
     *
     * @param {{ args: object }} notif
     */
    async notif_gamblingHandsDiscarded(notif) {
        debug('notif_gamblingHandsDiscarded');
        debug(notif);

        let played = false;
        try {
            if (typeof this.hideGamblingHand === 'function') {
                played = !!(await this.hideGamblingHand({ toDiscard: true }));
            } else {
                this.gamedatas.gamblingHand = [];
            }
            // WHY after the slide: Tippy / count badge update once cards have left
            // the row (same order as notif_cardDiscardedFromHand).
            const discards = notif.args?.discards || {};
            Object.keys(discards).forEach((playerId) => {
                this.updateDiscardCountDisplay(playerId, discards[playerId] || []);
            });
        } finally {
            this.releaseNotifQueue(played ? 150 : 1);
        }
    }

    /**
     * Private hand of candidates from this player's chosen deck.
     * Staging pulls those cards out of Deck-{id} — refresh the deck icon here
     * (do not wait for a later public notif / state-args race).
     *
     * @param {{ args: object }} notif
     */
    notif_startingChoiceHand(notif) {
        debug('notif_startingChoiceHand');
        debug(notif);

        const args = notif.args;
        const hand = Array.isArray(args.hand) ? args.hand : [];
        this.gamedatas.hand = hand;

        const playerId =
            args.player_id ?? this.bga.players.getCurrentPlayerId();
        if (args.deckCount !== undefined) {
            this.updateDeckCountDisplay(playerId, args.deckCount);
        }

        if (typeof this.showPlayerPileIcons === 'function') {
            this.showPlayerPileIcons();
        }
        if (typeof this.showStartingHand === 'function') {
            void this.showStartingHand({
                hand,
                stash: args.stash,
            });
        }
    }

    /**
     * Private: this player finished choosing — slide unpicked candidates into the
     * Draw deck while keeping the hired starting gang visible in the hand fan
     * until every player confirms.
     * Public Ghost Rock / board reveal waits for notif_startingGang.
     *
     * @param {{ args: object }} notif
     */
    async notif_startingGangConfirmed(notif) {
        debug('notif_startingGangConfirmed');
        debug(notif);

        const args = notif.args;
        let played = false;
        try {
            const currentId = this.bga.players.getCurrentPlayerId();
            if (Number(args.player_id) !== Number(currentId)) {
                return;
            }
            if (typeof this.returnUnpickedStartingHandCards === 'function') {
                played = !!(await this.returnUnpickedStartingHandCards(
                    Array.isArray(args.returned_ids) ? args.returned_ids : []
                ));
            }
            this.gamedatas.hand = args.pending_deed ? [args.pending_deed] : [];
            // WHY after the slide: count badge updates once cards have left the fan
            // (same order as gamblingHandsDiscarded / cardDiscardedFromHand).
            if (args.deckCount !== undefined) {
                this.updateDeckCountDisplay(currentId, args.deckCount);
            }
        } finally {
            this.releaseNotifQueue(played ? 150 : 1);
        }
    }

    /**
     * Public reveal after every player has hired a starting gang.
     *
     * @param {{ args: object }} notif
     */
    async notif_startingGang(notif) {
        debug('notif_startingGang');
        debug(notif);

        const args = notif.args || {};
        let played = false;
        try {
            if (args.stash !== undefined) {
                this.updateStash(args.player_id, args.stash, args.bank_debt);
            }

            if (args.influence !== undefined) {
                const player = this.gamedatas.players?.[args.player_id] || {};
                const control =
                    args.control !== undefined
                        ? Number(args.control)
                        : Number(player.control ?? 0);
                this.updateControlInfluence(
                    args.player_id,
                    control,
                    Number(args.influence)
                );
            }

            const currentId = this.bga.players.getCurrentPlayerId();
            const isSelf = Number(args.player_id) === Number(currentId);
            if (isSelf) {
                if (typeof this.captureStartingHandCardRects === 'function') {
                    this.captureStartingHandCardRects();
                }
                if (typeof this.hideStartingHand === 'function') {
                    await this.hideStartingHand();
                    this.gamedatas.hand = args.pending_deed ? [args.pending_deed] : [];
                } else if (typeof this.clearStartingHandStock === 'function') {
                    await this.clearStartingHandStock();
                    this.gamedatas.hand = args.pending_deed ? [args.pending_deed] : [];
                }
            }

            const dudes = Array.isArray(args.dudes) ? args.dudes : [];
            if (!this.gamedatas.homeCards) {
                this.gamedatas.homeCards = [];
            }

            // Fallback origin when a player's starting hand wasn't on screen
            // (opponents, spectators, or reconnect between confirm and reveal).
            const fallbackEl =
                document.getElementById(`${args.player_id}-deck-count`) ||
                document.getElementById(`overall_player_board_${args.player_id}`);
            const fallbackRaw = fallbackEl?.getBoundingClientRect?.();
            const fallbackRect =
                fallbackRaw && fallbackRaw.width > 0 && fallbackRaw.height > 0
                    ? {
                          left: fallbackRaw.left,
                          top: fallbackRaw.top,
                          width: fallbackRaw.width,
                          height: fallbackRaw.height,
                      }
                    : null;

            const flights = [];
            dudes.forEach((card, index) => {
                const dudeId = Number(card?.id);
                if (
                    dudeId &&
                    !this.gamedatas.homeCards.some((c) => Number(c.id) === dudeId)
                ) {
                    this.gamedatas.homeCards.push(card);
                }
                this.placeDudeOnOutfit(card, index);

                const toEl = dudeId
                    ? document.getElementById('card-' + dudeId)
                    : null;
                const savedRect =
                    isSelf && this._startingGangFromRects?.has(dudeId)
                        ? this._startingGangFromRects.get(dudeId)
                        : null;
                if (savedRect) {
                    this._startingGangFromRects.delete(dudeId);
                }
                const fromRect = savedRect || fallbackRect;
                if (toEl && fromRect) {
                    flights.push({
                        card,
                        toEl,
                        fromRect,
                        fromDeck: !savedRect,
                    });
                }
            });

            if (isSelf && this._startingGangFromRects) {
                this._startingGangFromRects.clear();
            }

            if (
                flights.length > 0 &&
                this.areAnimationsActive?.() !== false &&
                typeof this.animateCardOntoBoard === 'function'
            ) {
                // Hide all arriving dudes up front so later staggered cards don't
                // sit visible on the Outfit before their flight begins.
                flights.forEach(({ toEl }) => {
                    toEl.style.visibility = 'hidden';
                });
                const STAGGER_MS = 90;
                try {
                    const results = await Promise.all(
                        flights.map(async ({ card, toEl, fromRect, fromDeck }, idx) => {
                            if (idx > 0) {
                                await new Promise((resolve) =>
                                    setTimeout(resolve, idx * STAGGER_MS)
                                );
                            }
                            return this.animateCardOntoBoard(card, fromRect, toEl, {
                                fromDeck,
                            });
                        })
                    );
                    played = results.some(Boolean);
                } finally {
                    flights.forEach(({ toEl }) => {
                        toEl.style.visibility = '';
                    });
                }
            }
        } finally {
            this.releaseNotifQueue(played ? 150 : 1);
        }
    }

    /**
     * Private five-card play hand after setup shuffle (reuses starting HandStock).
     *
     * @param {{ args: object }} notif
     */
    async notif_playHand(notif) {
        debug('notif_playHand');
        debug(notif);

        const args = notif.args;
        const hand = Array.isArray(args.hand) ? args.hand : [];
        this.gamedatas.hand = hand;
        if (args.deckCount !== undefined) {
            const currentId = this.bga.players.getCurrentPlayerId();
            this.updateDeckCountDisplay(currentId, args.deckCount);
        }
        try {
            if (typeof this.showPlayHand === 'function') {
                await this.showPlayHand(hand, { fromDeck: true });
            }
        } finally {
            this.releaseNotifQueue(150);
        }
    }

    /**
     * Add one card to the private play hand (Nightfall refill, card draws, debug).
     * Slides from the player's deck icon when HandStock + deck chrome are live.
     *
     * @param {{ args: object }} notif
     */
    async notif_drawCard(notif) {
        debug('notif_drawCard');
        debug(notif);

        let played = false;
        try {
            const card = notif.args?.card;
            if (!card || card.id === undefined) {
                return;
            }

            this.cardProperties[card.id] = card;
            if (!Array.isArray(this.gamedatas.hand)) {
                this.gamedatas.hand = [];
            }
            if (!this.gamedatas.hand.some((c) => Number(c.id) === Number(card.id))) {
                this.gamedatas.hand.push(card);
            }

            if (typeof this.ensureStartingHandStock === 'function') {
                await this.ensureStartingHandStock();
            }
            if (!this.startingHand || typeof this.startingHand.addCards !== 'function') {
                return;
            }
            const already = (this.startingHand.getCards() || []).some(
                (c) => Number(c.id) === Number(card.id)
            );
            if (already) {
                return;
            }

            const playerId = this.bga.players.getCurrentPlayerId();
            const deckEl =
                playerId !== undefined && playerId !== null
                    ? document.getElementById(`${playerId}-deck-count`)
                    : null;
            const deckRect = deckEl?.getBoundingClientRect?.();
            const hasDeckEl = !!deckRect && deckRect.width > 0;
            const addSettings = hasDeckEl ? { fromElement: deckEl } : {};

            if (typeof this.queueStartingHandMutation === 'function') {
                await this.queueStartingHandMutation(async () => {
                    // WHY: pin holds the pre-draw width; bump to the post-draw fan
                    // before addCards so the grow placeholder cannot tighten overlap.
                    if (typeof this.syncStartingHandFanWidth === 'function') {
                        const nextCount =
                            (this.startingHand.getCards() || []).length + 1;
                        this.syncStartingHandFanWidth(nextCount);
                    }
                    await this.startingHand.addCards([card], addSettings);
                });
            } else {
                if (typeof this.syncStartingHandFanWidth === 'function') {
                    const nextCount =
                        (this.startingHand.getCards() || []).length + 1;
                    this.syncStartingHandFanWidth(nextCount);
                }
                await this.startingHand.addCards([card], addSettings);
                if (typeof this.syncStartingHandFanWidth === 'function') {
                    this.syncStartingHandFanWidth();
                }
            }
            played = hasDeckEl && this.areAnimationsActive?.() !== false;
        } finally {
            this.releaseNotifQueue(played ? 150 : 1);
        }
    }

    /**
     * @param {{ args: object }} notif
     */
    notif_playerDeckCount(notif) {
        debug('notif_playerDeckCount');
        debug(notif);

        const args = notif.args || {};
        if (args.player_id !== undefined && args.deckCount !== undefined) {
            this.updateDeckCountDisplay(args.player_id, args.deckCount);
        }
    }

    /**
     * @param {{ args: object }} notif
     */
    notif_playerDiscardShuffled(notif) {
        debug('notif_playerDiscardShuffled');
        debug(notif);

        const args = notif.args;
        if (args.player_id === undefined) {
            return;
        }
        if (args.deckCount !== undefined) {
            this.updateDeckCountDisplay(args.player_id, args.deckCount);
        }
        this.updateDiscardCountDisplay(args.player_id, args.discard ?? []);
    }

    /**
     * @param {{ args: object }} notif
     */
    /**
     * Public: every client places the deed on the builder's street / Out of Town.
     * Private hand removal only runs for the player who actually holds that card.
     *
     * @param {{ args: object }} notif
     */
    async notif_playDeed(notif) {
        debug('notif_playDeed');
        debug(notif);

        const args = notif.args;
        if (!args.deed) {
            this.releaseNotifQueue(1);
            return;
        }

        const playerId = Number(args.player_id ?? args.deed.ownerId ?? args.deed.controllerId);
        // Streets are public — stamp owner so every client can target the right row.
        const deed = {
            ...args.deed,
            ownerId: Number(args.deed.ownerId || playerId),
            controllerId: Number(args.deed.controllerId || playerId),
        };
        const side = deed.streetSide || 'left';
        const deedId = Number(deed.id);
        let played = false;

        try {
            if (args.player_id !== undefined && args.stash !== undefined) {
                this.updateStash(args.player_id, args.stash);
            }

            if (args.control !== undefined) {
                const player = this.gamedatas.players?.[playerId] || {};
                this.updateControlInfluence(
                    playerId,
                    Number(args.control),
                    Number(player.influence ?? 0)
                );
            }

            // Capture hand origin before remove — only the builder has this node.
            let fromRect = null;
            let inHand = null;
            if (this.startingHand && typeof this.startingHand.getCards === 'function') {
                inHand = (this.startingHand.getCards() || []).find(
                    (c) => Number(c.id) === deedId
                );
                if (inHand) {
                    const handEl =
                        typeof this.getHandCardElement === 'function'
                            ? this.getHandCardElement(inHand)
                            : null;
                    const rect = handEl?.getBoundingClientRect?.();
                    if (rect && rect.width > 0 && rect.height > 0) {
                        fromRect = {
                            left: rect.left,
                            top: rect.top,
                            width: rect.width,
                            height: rect.height,
                        };
                    }
                }
            }

            // Board update for ALL players (streets are not private).
            if (side === 'outOfTown') {
                if (!this.gamedatas.outOfTownCards) {
                    this.gamedatas.outOfTownCards = [];
                }
                if (!this.gamedatas.outOfTownCards.some((c) => Number(c.id) === deedId)) {
                    this.gamedatas.outOfTownCards.push(deed);
                }
                this.placeDeedOutOfTown(deed);
            } else {
                if (!this.gamedatas.streetCards) {
                    this.gamedatas.streetCards = [];
                }
                if (!this.gamedatas.streetCards.some((c) => Number(c.id) === deedId)) {
                    this.gamedatas.streetCards.push(deed);
                }
                this.placeDeedOnStreet(deed, side);
            }

            // Hand is private — only the builder has this card in HandStock.
            if (Array.isArray(this.gamedatas.hand)) {
                this.gamedatas.hand = this.gamedatas.hand.filter((c) => Number(c.id) !== deedId);
            }
            if (inHand && typeof this.startingHand.removeCards === 'function') {
                // WHY: fadeOut false — flight owns the motion; HandStock slide would
                // look like a fan card, not a street deed face.
                const removeSettings = { fadeOut: false };
                if (typeof this.queueStartingHandMutation === 'function') {
                    await this.queueStartingHandMutation(async () => {
                        await this.startingHand.removeCards([inHand], removeSettings);
                    });
                } else {
                    await this.startingHand.removeCards([inHand], removeSettings);
                }
            }

            const toEl = document.getElementById('card-' + deedId);
            if (
                fromRect &&
                toEl &&
                typeof this.animateCardOntoBoard === 'function'
            ) {
                played = await this.animateCardOntoBoard(deed, fromRect, toEl);
            }

            if (typeof this.clearHandBuildDeedHighlights === 'function') {
                this.clearHandBuildDeedHighlights();
            }
        } finally {
            this.releaseNotifQueue(played ? 150 : 1);
        }
    }

    /**
     * Public: put a recruited Dude into play at home (unbooted).
     * Hand removal only for the recruiter who holds that card.
     *
     * @param {{ args: object }} notif
     */
    async notif_recruitDude(notif) {
        debug('notif_recruitDude');
        debug(notif);

        const args = notif.args || {};
        if (!args.dude) {
            this.releaseNotifQueue(1);
            return;
        }

        const playerId = Number(args.player_id ?? args.dude.ownerId ?? args.dude.controllerId);
        const dude = {
            ...args.dude,
            ownerId: Number(args.dude.ownerId || playerId),
            controllerId: Number(args.dude.controllerId || playerId),
            location: args.dude.location || `Home-${playerId}`,
            booted: false,
        };
        const dudeId = Number(dude.id);
        let played = false;

        try {
            if (args.player_id !== undefined && args.stash !== undefined) {
                this.updateStash(args.player_id, args.stash);
            }

            if (args.influence !== undefined || args.control !== undefined) {
                const player = this.gamedatas.players?.[playerId] || {};
                this.updateControlInfluence(
                    playerId,
                    args.control !== undefined ? Number(args.control) : Number(player.control ?? 0),
                    args.influence !== undefined ? Number(args.influence) : Number(player.influence ?? 0)
                );
            }

            // Capture hand origin before remove — only the recruiter has this node.
            let fromRect = null;
            let inHand = null;
            if (this.startingHand && typeof this.startingHand.getCards === 'function') {
                inHand = (this.startingHand.getCards() || []).find(
                    (c) => Number(c.id) === dudeId
                );
                if (inHand) {
                    const handEl =
                        typeof this.getHandCardElement === 'function'
                            ? this.getHandCardElement(inHand)
                            : null;
                    const rect = handEl?.getBoundingClientRect?.();
                    if (rect && rect.width > 0 && rect.height > 0) {
                        fromRect = {
                            left: rect.left,
                            top: rect.top,
                            width: rect.width,
                            height: rect.height,
                        };
                    }
                }
            }

            this.cardProperties[dudeId] = dude;
            if (!this.gamedatas.homeCards) {
                this.gamedatas.homeCards = [];
            }
            if (!this.gamedatas.homeCards.some((c) => Number(c.id) === dudeId)) {
                this.gamedatas.homeCards.push(dude);
            }
            if (typeof this.placeDudeAtLocation === 'function') {
                this.placeDudeAtLocation(dude);
            } else if (typeof this.placeDudeOnOutfit === 'function') {
                this.placeDudeOnOutfit(dude);
            }

            if (Array.isArray(this.gamedatas.hand)) {
                this.gamedatas.hand = this.gamedatas.hand.filter((c) => Number(c.id) !== dudeId);
            }
            if (inHand && typeof this.startingHand.removeCards === 'function') {
                // WHY: fadeOut false — flight owns the motion (same as playDeed).
                const removeSettings = { fadeOut: false };
                if (typeof this.queueStartingHandMutation === 'function') {
                    await this.queueStartingHandMutation(async () => {
                        await this.startingHand.removeCards([inHand], removeSettings);
                    });
                } else {
                    await this.startingHand.removeCards([inHand], removeSettings);
                }
            }

            const toEl = document.getElementById('card-' + dudeId);
            if (
                fromRect &&
                toEl &&
                typeof this.animateCardOntoBoard === 'function'
            ) {
                played = await this.animateCardOntoBoard(dude, fromRect, toEl);
            }

            if (typeof this.clearHandRecruitDudeHighlights === 'function') {
                this.clearHandRecruitDudeHighlights();
            }
        } finally {
            this.releaseNotifQueue(played ? 150 : 1);
        }
    }

    /**
     * Public: attach bought goods under the Dude (left tuck / click-to-splay).
     * Hand removal only for the buyer who holds that card.
     *
     * @param {{ args: object }} notif
     */
    async notif_attachGoods(notif) {
        debug('notif_attachGoods');
        debug(notif);

        const args = notif.args || {};
        if (!args.goods || !args.dude_id) {
            this.releaseNotifQueue(1);
            return;
        }

        const goods = {
            ...args.goods,
            attachedToDudeId: Number(args.dude_id),
            ownerId: Number(args.goods.ownerId || args.player_id || 0),
            controllerId: Number(args.goods.controllerId || args.player_id || 0),
        };
        const goodsId = Number(goods.id);
        const dudeId = Number(args.dude_id);
        let played = false;

        try {
            if (args.player_id !== undefined && args.stash !== undefined) {
                this.updateStash(args.player_id, args.stash);
            }

            if (args.influence !== undefined || args.control !== undefined) {
                const playerId = Number(args.player_id);
                const player = this.gamedatas.players?.[playerId] || {};
                this.updateControlInfluence(
                    playerId,
                    args.control !== undefined ? Number(args.control) : Number(player.control ?? 0),
                    args.influence !== undefined ? Number(args.influence) : Number(player.influence ?? 0)
                );
            }

            if (args.dude && typeof this.updateDudeInPlayStats === 'function') {
                this.updateDudeInPlayStats(args.dude, { pulseChanged: true });
            }

            if (!Array.isArray(this.gamedatas.dudeAttachments)) {
                this.gamedatas.dudeAttachments = [];
            }
            if (!this.gamedatas.dudeAttachments.some((c) => Number(c.id) === goodsId)) {
                this.gamedatas.dudeAttachments.push(goods);
            }

            // Capture hand origin before remove — only the buyer has this node.
            let fromRect = null;
            let inHand = null;
            if (this.startingHand && typeof this.startingHand.getCards === 'function') {
                inHand = (this.startingHand.getCards() || []).find(
                    (c) => Number(c.id) === goodsId
                );
                if (inHand) {
                    const handEl =
                        typeof this.getHandCardElement === 'function'
                            ? this.getHandCardElement(inHand)
                            : null;
                    const rect = handEl?.getBoundingClientRect?.();
                    if (rect && rect.width > 0 && rect.height > 0) {
                        fromRect = {
                            left: rect.left,
                            top: rect.top,
                            width: rect.width,
                            height: rect.height,
                        };
                    }
                }
            }

            const isActor =
                Number(args.player_id) === Number(this.bga.players.getCurrentPlayerId());
            this.placeGoodsOnDude(goods, dudeId, undefined, { openSplay: isActor });

            if (Array.isArray(this.gamedatas.hand)) {
                this.gamedatas.hand = this.gamedatas.hand.filter((c) => Number(c.id) !== goodsId);
            }
            if (inHand && typeof this.startingHand.removeCards === 'function') {
                // WHY: fadeOut false — flight owns the motion (same as playDeed / recruit).
                const removeSettings = { fadeOut: false };
                if (typeof this.queueStartingHandMutation === 'function') {
                    await this.queueStartingHandMutation(async () => {
                        await this.startingHand.removeCards([inHand], removeSettings);
                    });
                } else {
                    await this.startingHand.removeCards([inHand], removeSettings);
                }
            }

            const toEl = document.getElementById('card-' + goodsId);
            if (
                fromRect &&
                toEl &&
                typeof this.animateCardOntoBoard === 'function'
            ) {
                played = await this.animateCardOntoBoard(goods, fromRect, toEl);
            }

            if (typeof this.clearHandBuyGoodsHighlights === 'function') {
                this.clearHandBuyGoodsHighlights();
            }
        } finally {
            this.releaseNotifQueue(played ? 150 : 1);
        }
    }

    /**
     * Public: attach a learned spell under the Dude (same left tuck / splay as goods).
     *
     * @param {{ args: object }} notif
     */
    async notif_attachSpell(notif) {
        debug('notif_attachSpell');
        debug(notif);

        const args = notif.args || {};
        if (!args.spell || !args.dude_id) {
            this.releaseNotifQueue(1);
            return;
        }

        const spell = {
            ...args.spell,
            attachedToDudeId: Number(args.dude_id),
            ownerId: Number(args.spell.ownerId || args.player_id || 0),
            controllerId: Number(args.spell.controllerId || args.player_id || 0),
        };
        const spellId = Number(spell.id);
        const dudeId = Number(args.dude_id);
        let played = false;

        try {
            if (args.player_id !== undefined && args.stash !== undefined) {
                this.updateStash(args.player_id, args.stash);
            }

            if (args.influence !== undefined || args.control !== undefined) {
                const playerId = Number(args.player_id);
                const player = this.gamedatas.players?.[playerId] || {};
                this.updateControlInfluence(
                    playerId,
                    args.control !== undefined ? Number(args.control) : Number(player.control ?? 0),
                    args.influence !== undefined ? Number(args.influence) : Number(player.influence ?? 0)
                );
            }

            if (args.dude && typeof this.updateDudeInPlayStats === 'function') {
                this.updateDudeInPlayStats(args.dude, { pulseChanged: true });
            }

            if (!Array.isArray(this.gamedatas.dudeAttachments)) {
                this.gamedatas.dudeAttachments = [];
            }
            if (!this.gamedatas.dudeAttachments.some((c) => Number(c.id) === spellId)) {
                this.gamedatas.dudeAttachments.push(spell);
            }

            // Capture hand origin before remove — only the learner has this node.
            let fromRect = null;
            let inHand = null;
            if (this.startingHand && typeof this.startingHand.getCards === 'function') {
                inHand = (this.startingHand.getCards() || []).find(
                    (c) => Number(c.id) === spellId
                );
                if (inHand) {
                    const handEl =
                        typeof this.getHandCardElement === 'function'
                            ? this.getHandCardElement(inHand)
                            : null;
                    const rect = handEl?.getBoundingClientRect?.();
                    if (rect && rect.width > 0 && rect.height > 0) {
                        fromRect = {
                            left: rect.left,
                            top: rect.top,
                            width: rect.width,
                            height: rect.height,
                        };
                    }
                }
            }

            const isActor =
                Number(args.player_id) === Number(this.bga.players.getCurrentPlayerId());
            this.placeGoodsOnDude(spell, dudeId, undefined, { openSplay: isActor });

            if (Array.isArray(this.gamedatas.hand)) {
                this.gamedatas.hand = this.gamedatas.hand.filter((c) => Number(c.id) !== spellId);
            }
            if (inHand && typeof this.startingHand.removeCards === 'function') {
                // WHY: fadeOut false — flight owns the motion (same as Buy Goods).
                const removeSettings = { fadeOut: false };
                if (typeof this.queueStartingHandMutation === 'function') {
                    await this.queueStartingHandMutation(async () => {
                        await this.startingHand.removeCards([inHand], removeSettings);
                    });
                } else {
                    await this.startingHand.removeCards([inHand], removeSettings);
                }
            }

            const toEl = document.getElementById('card-' + spellId);
            if (
                fromRect &&
                toEl &&
                typeof this.animateCardOntoBoard === 'function'
            ) {
                played = await this.animateCardOntoBoard(spell, fromRect, toEl);
            }

            if (typeof this.clearHandLearnSpellHighlights === 'function') {
                this.clearHandLearnSpellHighlights();
            }
        } finally {
            this.releaseNotifQueue(played ? 150 : 1);
        }
    }

    /**
     * Public: move traded goods from one Dude to another (left tuck stack).
     *
     * @param {{ args: object }} notif
     */
    notif_tradeGoods(notif) {
        debug('notif_tradeGoods');
        debug(notif);

        const args = notif.args || {};
        if (!args.goods || !args.to_dude_id) {
            return;
        }

        const goods = {
            ...args.goods,
            attachedToDudeId: Number(args.to_dude_id),
            ownerId: Number(args.goods.ownerId || args.player_id || 0),
            controllerId: Number(args.goods.controllerId || args.player_id || 0),
        };
        const goodsId = Number(goods.id);
        const dudeId = Number(args.to_dude_id);

        if (args.influence !== undefined || args.control !== undefined) {
            const playerId = Number(args.player_id);
            const player = this.gamedatas.players?.[playerId] || {};
            this.updateControlInfluence(
                playerId,
                args.control !== undefined ? Number(args.control) : Number(player.control ?? 0),
                args.influence !== undefined ? Number(args.influence) : Number(player.influence ?? 0)
            );
        }

        if (args.from_dude && typeof this.updateDudeInPlayStats === 'function') {
            this.updateDudeInPlayStats(args.from_dude, { pulseChanged: true });
        }
        if (args.to_dude && typeof this.updateDudeInPlayStats === 'function') {
            this.updateDudeInPlayStats(args.to_dude, { pulseChanged: true });
        } else if (args.dude && typeof this.updateDudeInPlayStats === 'function') {
            this.updateDudeInPlayStats(args.dude, { pulseChanged: true });
        }

        if (!Array.isArray(this.gamedatas.dudeAttachments)) {
            this.gamedatas.dudeAttachments = [];
        }
        const existing = this.gamedatas.dudeAttachments.find((c) => Number(c.id) === goodsId);
        if (existing) {
            Object.assign(existing, goods);
        } else {
            this.gamedatas.dudeAttachments.push(goods);
        }

        const isActor =
            Number(args.player_id) === Number(this.bga.players.getCurrentPlayerId());
        this.placeGoodsOnDude(goods, dudeId, undefined, { openSplay: isActor });

        if (typeof this.refreshHighNoonTradeMoveGoodsButtons === 'function') {
            this.refreshHighNoonTradeMoveGoodsButtons();
        }
    }

    /**
     * Dude moved to a new play location (home / Town Square / deed seat).
     * Flies the card, then refreshes the origin location stack if it was piled.
     *
     * @param {{ args: object }} notif
     */
    async notif_moveDude(notif) {
        debug('notif_moveDude');
        debug(notif);

        const args = notif.args || {};
        const dude = args.dude;
        if (!dude?.id) {
            this.releaseNotifQueue(1);
            return;
        }

        const cardId = Number(dude.id);
        const fromLocation = args.from_location || '';
        const toLocation = args.to_location || dude.location || '';

        // Drop from previous gamedatas buckets.
        if (Array.isArray(this.gamedatas.homeCards)) {
            this.gamedatas.homeCards = this.gamedatas.homeCards.filter(
                (c) => Number(c.id) !== cardId
            );
        }
        if (Array.isArray(this.gamedatas.townSquareCards)) {
            this.gamedatas.townSquareCards = this.gamedatas.townSquareCards.filter(
                (c) => Number(c.id) !== cardId
            );
        }
        if (Array.isArray(this.gamedatas.deedOccupants)) {
            this.gamedatas.deedOccupants = this.gamedatas.deedOccupants.filter(
                (c) => Number(c.id) !== cardId
            );
        }

        dude.location = toLocation;
        if (args.booted !== undefined) {
            dude.booted = !!args.booted;
        }

        if (toLocation === 'Town Square') {
            if (!this.gamedatas.townSquareCards) {
                this.gamedatas.townSquareCards = [];
            }
            this.gamedatas.townSquareCards.push(dude);
        } else if (/^Home-\d+$/.test(toLocation)) {
            if (!this.gamedatas.homeCards) {
                this.gamedatas.homeCards = [];
            }
            this.gamedatas.homeCards.push(dude);
        } else if (/^Deed-\d+$/.test(toLocation)) {
            if (!this.gamedatas.deedOccupants) {
                this.gamedatas.deedOccupants = [];
            }
            this.gamedatas.deedOccupants.push(dude);
        }

        try {
            if (typeof this.animateDudeMove === 'function') {
                await this.animateDudeMove(dude, fromLocation);
            } else if (typeof this.placeDudeAtLocation === 'function') {
                const existing = document.getElementById('card-' + cardId);
                const fromStack = existing?.closest?.('.dt-location-stack') || null;
                this.placeDudeAtLocation(dude);
                if (typeof this.refreshOriginLocationStack === 'function') {
                    this.refreshOriginLocationStack(fromStack);
                }
                const toEl = document.getElementById('card-' + cardId);
                const toStack = toEl?.closest?.('.dt-location-stack') || null;
                if (typeof this.followLocationSplayOnDudeMove === 'function') {
                    this.followLocationSplayOnDudeMove(fromStack, toStack);
                }
            }
            // WHY: Influence-as-bullets / reminder token depend on location; recreate
            // during place may race the earlier dudeBulletsForControlChanged notif, so
            // always repaint from final props after the seat settles.
            if (typeof this.updateDudeInPlayStats === 'function') {
                this.updateDudeInPlayStats(dude);
            }
        } finally {
            this.releaseNotifQueue(150);
        }
    }

    /**
     * Rattler (_24094): enter/leave a deed toggles bullets-for-control UI
     * (influence chip shows bullets + reminder token). Empty log.
     *
     * @param {{ args: object }} notif
     */
    notif_dudeBulletsForControlChanged(notif) {
        debug('notif_dudeBulletsForControlChanged');
        debug(notif);

        const args = notif.args || {};
        const dude = args.dude;
        if (!dude?.id || typeof this.updateDudeInPlayStats !== 'function') {
            return;
        }
        this.updateDudeInPlayStats(dude, { pulseChanged: true });
    }

    /**
     * Deed controller changed after influence at the location shifted.
     * Updates the deed's color chip and panel Control totals.
     *
     * @param {{ args: object }} notif
     */
    notif_sundownCheck(notif) {
        debug('notif_sundownCheck');
        const args = notif.args || {};
        const control = args.control || {};
        const influence = args.influence || {};
        const playerIds = new Set([
            ...Object.keys(control),
            ...Object.keys(influence),
        ]);
        playerIds.forEach((playerId) => {
            if (typeof this.updateControlInfluence === 'function') {
                this.updateControlInfluence(
                    playerId,
                    Number(control[playerId] ?? 0),
                    Number(influence[playerId] ?? 0)
                );
            }
        });
    }

    notif_victoryPoints(notif) {
        debug('notif_victoryPoints');
        const args = notif.args || {};
        const playerId = args.player_id;
        const total = Number(args.total ?? 0);
        if (playerId && this.gamedatas?.players?.[playerId]) {
            this.gamedatas.players[playerId].score = total;
        }
        const scoreEl = document.getElementById('player_score_' + playerId);
        if (scoreEl) {
            scoreEl.textContent = String(total);
        }
    }

    notif_victory(notif) {
        debug('notif_victory');
    }

    /**
     * Permanent / modified Control on an in-play Dude (e.g. Sloane Gang Nightfall).
     * Repaints the dude CP badge and the controller's panel Control total.
     *
     * @param {{ args: object }} notif
     */
    notif_dudeControlChanged(notif) {
        debug('notif_dudeControlChanged');
        debug(notif);

        const args = notif.args || {};
        if (args.dude && typeof this.updateDudeInPlayStats === 'function') {
            this.updateDudeInPlayStats(args.dude, { pulseChanged: true });
        }

        if (args.player_id !== undefined && args.control !== undefined) {
            const playerId = Number(args.player_id);
            const player = this.gamedatas.players?.[playerId] || {};
            // Prefer server influence when present — CP changes can unlock continuous
            // influence bonuses (Miranda _24082); stale gamedatas.players.influence would lie.
            const influence = args.influence !== undefined
                ? Number(args.influence)
                : Number(player.influence ?? 0);
            if (typeof this.updateControlInfluence === 'function') {
                this.updateControlInfluence(
                    playerId,
                    Number(args.control),
                    influence
                );
            }
        }
    }

    /**
     * Repaints a Dude's influence badge and the controller's panel Influence total
     * (e.g. Yan Li's Tailoring _24112 +1 influence / Nightfall end).
     *
     * @param {{ args: object }} notif
     */
    notif_dudeInfluenceChanged(notif) {
        debug('notif_dudeInfluenceChanged');
        debug(notif);

        const args = notif.args || {};
        if (args.dude && typeof this.updateDudeInPlayStats === 'function') {
            this.updateDudeInPlayStats(args.dude, { pulseChanged: true });
        }

        if (args.player_id !== undefined && args.influence !== undefined) {
            const playerId = Number(args.player_id);
            const player = this.gamedatas.players?.[playerId] || {};
            const control = args.control !== undefined
                ? Number(args.control)
                : Number(player.control ?? 0);
            if (typeof this.updateControlInfluence === 'function') {
                this.updateControlInfluence(
                    playerId,
                    control,
                    Number(args.influence)
                );
            }
        }
    }

    /**
     * Repaints a Dude's bullets badge and pulses it (e.g. Charlie's Place _24116
     * +2/-2 bullets and Nightfall expiry).
     *
     * @param {{ args: object }} notif
     */
    notif_dudeBulletsChanged(notif) {
        debug('notif_dudeBulletsChanged');
        debug(notif);

        const args = notif.args || {};
        if (args.dude && typeof this.updateDudeInPlayStats === 'function') {
            this.updateDudeInPlayStats(args.dude);
            const dudeId = Number(args.dude.id || args.card_id || 0);
            if (dudeId && this.gamedatas?.shootout) {
                const syncPosse = (posse) =>
                    Array.isArray(posse)
                        ? posse.map((d) =>
                              Number(d?.id) === dudeId ? { ...d, ...args.dude } : d
                          )
                        : posse;
                this.gamedatas.shootout.leaderPosse = syncPosse(this.gamedatas.shootout.leaderPosse);
                this.gamedatas.shootout.markPosse = syncPosse(this.gamedatas.shootout.markPosse);
            }
            if (dudeId) {
                if (typeof this.refreshTooltipForCard === 'function') {
                    // WHY pass the card object: refreshTooltipForCard ignores a bare id.
                    this.refreshTooltipForCard(this.cardProperties?.[dudeId] || args.dude);
                }
                this.pulseDudeBulletBadges(dudeId);
            }
        }
    }

    /**
     * Scale-pop a Dude's bullets badge on the board seat (and Shootout panel copy,
     * if present) so bullet value changes are immediately visible.
     *
     * @param {number} dudeId
     */
    pulseDudeBulletBadges(dudeId) {
        if (!dudeId || typeof this.pulseShootoutPanelBulletBadge !== 'function') {
            return;
        }
        const boardBadge = document.querySelector(`#card-${dudeId} > .dt-card-bullets`);
        if (boardBadge) {
            this.pulseShootoutPanelBulletBadge(boardBadge);
        }
        const panelBadge = document.querySelector(
            `.dt-shootout-dude[data-card-id="${dudeId}"] .dt-shootout-dude-art > .dt-card-bullets`
        );
        if (panelBadge) {
            this.pulseShootoutPanelBulletBadge(panelBadge);
        }
    }

    /**
     * ModifiedValue changed (EventCardValueChanged → EventHub). Sync props + Tippy.
     *
     * @param {{ args: object }} notif
     */
    notif_cardValueChanged(notif) {
        debug('notif_cardValueChanged');
        debug(notif);

        const args = notif.args || {};
        const card = args.card;
        if (!card?.id) {
            return;
        }
        const cardId = Number(card.id);
        const existing = this.cardProperties?.[cardId];
        // WHY: cardValueChanged can fire inside refreshDudeAttachmentBonuses() BEFORE
        // attachGoods / tradeGoods / cardDiscardedFromPlay arrives. Spreading the full
        // `card` payload into cardProperties would overwrite modifiedBullets / Influence /
        // Control / Upkeep before updateDudeInPlayStats(..., { pulseChanged: true }) runs,
        // causing its prev-vs-next diff to see no change and skip the badge pulse.
        // Only merge value fields when the card is already tracked.
        const merged = existing
            ? {
                  ...existing,
                  ...(card.value !== undefined ? { value: card.value } : {}),
                  ...(card.modifiedValue !== undefined
                      ? { modifiedValue: card.modifiedValue }
                      : {}),
                  id: cardId,
              }
            : {
                  ...card,
                  id: cardId,
              };
        this.cardProperties = this.cardProperties || {};
        this.cardProperties[cardId] = merged;

        const prevValue = existing ? existing.modifiedValue ?? existing.rank : null;
        const nextValue = merged.modifiedValue ?? merged.rank;

        if (typeof this.syncDudePropsInGamedatas === 'function' && merged.type === 'dude') {
            this.syncDudePropsInGamedatas(merged);
            if (typeof this.refreshDudeStatBadges === 'function') {
                this.refreshDudeStatBadges(merged);
            }
            if (
                existing &&
                nextValue !== null &&
                nextValue !== undefined &&
                nextValue !== '' &&
                Number(prevValue) !== Number(nextValue) &&
                typeof this.pulseDudeStatBadge === 'function'
            ) {
                this.pulseDudeStatBadge(cardId, '> .dt-card-value');
            }
        }
        if (typeof this.syncDeedPropsInGamedatas === 'function' && merged.type === 'deed') {
            this.syncDeedPropsInGamedatas(merged);
        }
        if (typeof this.refreshTooltipForCard === 'function') {
            this.refreshTooltipForCard(merged);
        }
    }

    /**
     * Continuous deed ModifiedControl amount change (Cattle Market _24122 Ranch CP).
     * Distinct from deedControlChanged (controller flip).
     *
     * @param {{ args: object }} notif
     */
    notif_deedControlPointsChanged(notif) {
        debug('notif_deedControlPointsChanged');
        debug(notif);

        const args = notif.args || {};
        if (args.deed && typeof this.updateDeedInPlayStats === 'function') {
            this.updateDeedInPlayStats(args.deed, { pulseChanged: true });
        }

        if (args.player_id !== undefined && args.control !== undefined) {
            const playerId = Number(args.player_id);
            const player = this.gamedatas.players?.[playerId] || {};
            const influence = args.influence !== undefined
                ? Number(args.influence)
                : Number(player.influence ?? 0);
            if (typeof this.updateControlInfluence === 'function') {
                this.updateControlInfluence(playerId, Number(args.control), influence);
            }
        }
    }

    notif_deedProductionChanged(notif) {
        debug('notif_deedProductionChanged');
        debug(notif);

        const args = notif.args || {};
        if (args.deed && typeof this.updateDeedInPlayStats === 'function') {
            this.updateDeedInPlayStats(args.deed, { pulseChanged: true });
        }
    }

    notif_deedControlChanged(notif) {
        debug('notif_deedControlChanged');
        debug(notif);

        const args = notif.args || {};
        const deedId = Number(args.deed_id || args.deed?.id || 0);
        const controllerId = Number(args.controller_id || 0);
        if (!deedId || !controllerId) {
            return;
        }

        const deed = args.deed || { id: deedId, controllerId };
        deed.controllerId = controllerId;

        if (this.cardProperties?.[deedId]) {
            this.cardProperties[deedId].controllerId = controllerId;
        }

        const syncList = (list) => {
            if (!Array.isArray(list)) {
                return;
            }
            list.forEach((card) => {
                if (Number(card.id) === deedId) {
                    card.controllerId = controllerId;
                }
            });
        };
        syncList(this.gamedatas.streetCards);
        syncList(this.gamedatas.outOfTownCards);

        if (typeof this.updateDeedControlMarker === 'function') {
            this.updateDeedControlMarker(deed);
        } else {
            const marker = document.getElementById('card-' + deedId + '-player-color');
            const player =
                this.getGamedatasPlayer?.(controllerId) ||
                this.bga?.players?.getPlayerById?.(controllerId) ||
                null;
            const color = player?.color || player?.player_color || '';
            if (marker && color) {
                marker.style.setProperty('--player-color', '#' + color);
            }
        }

        const controls = args.control_by_player || {};
        Object.keys(controls).forEach((pid) => {
            const playerId = Number(pid);
            const control = Number(controls[pid]);
            const influence =
                this.gamedatas?.players?.[playerId]?.influence ??
                Number(document.getElementById('influence-' + playerId)?.textContent || 0);
            if (typeof this.updateControlInfluence === 'function') {
                this.updateControlInfluence(playerId, control, influence);
            }
        });
    }

    notif_callOutIssued(notif) {
        debug('notif_callOutIssued', notif);
    }

    notif_callOutAccepted(notif) {
        debug('notif_callOutAccepted', notif);
    }

    notif_callOutRefused(notif) {
        debug('notif_callOutRefused', notif);
        const dude = notif.args?.dude;
        if (dude?.id && typeof this.placeDudeAtLocation === 'function') {
            this.placeDudeAtLocation(dude);
        }
    }

    notif_shootoutStarted(notif) {
        debug('notif_shootoutStarted', notif);
        const args = notif.args || {};
        if (!this.gamedatas) {
            this.gamedatas = {};
        }
        this.gamedatas.shootout = {
            active: true,
            location: args.shootout_location || '',
            // WHY: Prefer flat locationLabel — args.location may be nested log/args for homes.
            locationLabel: args.locationLabel || '',
            locationHomePlayerId: Number(args.locationHomePlayerId || 0),
            locationHomePlayerName: args.locationHomePlayerName || '',
            leaderPlayerId: Number(args.leader_player_id || 0),
            markPlayerId: Number(args.mark_player_id || 0),
            leaderDudeId: Number(args.leader_dude_id || 0),
            markDudeId: Number(args.mark_dude_id || 0),
            leaderShooterId: 0,
            markShooterId: 0,
            leaderPosse: args.leader_posse || [],
            markPosse: args.mark_posse || [],
            // WHY: Job opposition reuses shootoutStarted — panel needs job chrome.
            job: !!args.job,
            jobTitle: args.jobTitle || '',
            // WHY: Hand Jobs need props so opponents can Tippy the subtitle.
            jobCard: args.jobCard || null,
            // WHY: Panel-only Stud/Draw reminders (Jacqueline, Dave) must survive this
            // wholesale rebuild — auto-join notifs can arrive before shootoutStarted.
            allDrawRound: !!args.all_draw_round,
            panelBulletTypes: args.bullet_types || {},
        };
        if (typeof this.showShootoutPanel === 'function') {
            this.showShootoutPanel(this.gamedatas.shootout);
        }
    }

    notif_shootoutHandReveal(notif) {
        debug('notif_shootoutHandReveal', notif);
        const args = notif.args || {};
        const currentId = Number(this.bga.players.getCurrentPlayerId());
        if (Number(args.player_id) === currentId && Array.isArray(args.hand)) {
            this.gamedatas.gamblingHand = args.hand;
            if (typeof this.setGamblingHandLabel === 'function') {
                this.setGamblingHandLabel(_('Shootout'));
            }
            if (typeof this.showGamblingHand === 'function') {
                void this.showGamblingHand(args.hand);
            }
        }
    }

    notif_shootoutShooterChosen(notif) {
        debug('notif_shootoutShooterChosen', notif);
        const args = notif.args || {};
        if (!this.gamedatas.shootout) {
            this.gamedatas.shootout = { active: true };
        }
        const side = args.side;
        const shooterId = Number(args.card_id || 0);
        if (side === 'leader') {
            this.gamedatas.shootout.leaderShooterId = shooterId;
        } else if (side === 'mark') {
            this.gamedatas.shootout.markShooterId = shooterId;
        }
        if (args.dude && shooterId) {
            const syncPosse = (posse) =>
                Array.isArray(posse)
                    ? posse.map((d) =>
                          Number(d?.id) === shooterId ? { ...d, ...args.dude } : d
                      )
                    : posse;
            this.gamedatas.shootout.leaderPosse = syncPosse(this.gamedatas.shootout.leaderPosse);
            this.gamedatas.shootout.markPosse = syncPosse(this.gamedatas.shootout.markPosse);
        }
        if (typeof this.showShootoutPanel === 'function') {
            this.showShootoutPanel(this.gamedatas.shootout);
        }
    }

    notif_shootoutRoundResult(notif) {
        debug('notif_shootoutRoundResult', notif);
    }

    async notif_cardAced(notif) {
        debug('notif_cardAced', notif);
        const args = notif.args || {};
        const cardId = args.card_id;
        const card =
            args.card ||
            (cardId !== undefined ? this.cardProperties?.[cardId] : null) ||
            null;
        const isDude = card?.type === 'dude';
        // WHY: The acting player may differ from the owner (Mugging aces the mark's
        // goods); Boot Hill belongs to the owner. Casualty aces already send owner as player_id.
        const pileOwnerId = args.owner_id ?? args.player_id;

        // Capture the flight origin before the node is removed.
        const boardCard = cardId ? document.getElementById('card-' + cardId) : null;
        const shootoutAttach = cardId
            ? document.getElementById(`dt-shootout-attach-${cardId}`)
            : null;
        const shootoutRect = shootoutAttach?.getBoundingClientRect?.();
        const boardRect = boardCard?.getBoundingClientRect?.();
        const fromRect =
            shootoutRect && shootoutRect.width > 0
                ? shootoutRect
                : boardRect && boardRect.width > 0
                  ? boardRect
                  : null;
        const wasBooted = !!(
            card?.booted ||
            shootoutAttach?.classList?.contains('dt-booted') ||
            boardCard?.classList?.contains('dt-booted')
        );
        const goodsStack = boardCard?.closest?.('.dt-goods-stack') || null;
        const locationStack = boardCard?.closest?.('.dt-location-stack') || null;

        let played = false;
        try {
            if (cardId) {
                // WHY: Every ace (attachments from Mugging, aced Jokers, and Dudes aced
                // by a Job such as Jessica _24090) must peel the board node, goods/location
                // stack, and shootout panel clone just like a discard-from-play. The old
                // Dude branch only removed the first [data-card-id] match and never
                // re-measured the location stack, so a splayed location kept a ghost
                // gap/seat where the Dude stood. removeCardNode also lifts the Dude's
                // goods wrapper so it is not orphaned.
                if (typeof this.removeCardNode === 'function') {
                    this.removeCardNode(cardId);
                }
                if (goodsStack?.isConnected && typeof this.refreshGoodsStackMetrics === 'function') {
                    this.refreshGoodsStackMetrics(goodsStack);
                }
                if (
                    locationStack?.isConnected &&
                    typeof this.refreshLocationStackMetrics === 'function'
                ) {
                    this.refreshLocationStackMetrics(locationStack);
                }
                for (const key of ['homeCards', 'streetCards', 'dudeAttachments']) {
                    if (Array.isArray(this.gamedatas?.[key])) {
                        this.gamedatas[key] = this.gamedatas[key].filter(
                            (c) => Number(c.id) !== Number(cardId)
                        );
                    }
                }
                if (this.cardProperties) {
                    delete this.cardProperties[cardId];
                }
                if (typeof this.syncShootoutPanelAttachmentRemoved === 'function') {
                    this.syncShootoutPanelAttachmentRemoved(cardId);
                }
            }

            if (Array.isArray(args.bootHill) && pileOwnerId) {
                if (typeof this.updateBootHillCountDisplay === 'function') {
                    this.updateBootHillCountDisplay(pileOwnerId, args.bootHill);
                } else if (this.gamedatas.players[pileOwnerId]) {
                    this.gamedatas.players[pileOwnerId].bootHill = args.bootHill;
                }
            }
            // Only sent when the aced card came out of a discard pile.
            if (Array.isArray(args.discard) && pileOwnerId) {
                this.updateDiscardCountDisplay(pileOwnerId, args.discard);
            }

            if (
                card &&
                fromRect &&
                pileOwnerId &&
                typeof this.animateCardToBootHill === 'function'
            ) {
                played = await this.animateCardToBootHill(card, fromRect, pileOwnerId, {
                    wasBooted,
                });
            }
        } finally {
            // Flight already paces the queue; Dudes with no flight (animations off, hidden
            // seat) keep the old 600ms beat so the removal is still readable.
            this.releaseNotifQueue(played ? 150 : isDude ? 600 : 1);
        }

        // WHY: Casualty ace must refresh panel Influence and Control.
        if (args.influence !== undefined || args.control !== undefined) {
            const panelPlayerId = Number(args.controller_id ?? args.player_id);
            const player = this.gamedatas.players?.[panelPlayerId] || {};
            if (typeof this.updateControlInfluence === 'function') {
                this.updateControlInfluence(
                    panelPlayerId,
                    args.control !== undefined ? Number(args.control) : Number(player.control ?? 0),
                    args.influence !== undefined ? Number(args.influence) : Number(player.influence ?? 0)
                );
            }
        }
    }

    notif_bountyCollected(notif) {
        debug('notif_bountyCollected', notif);
        const args = notif.args || {};
        if (args.player_id != null && args.stash != null && this.gamedatas?.players?.[args.player_id]) {
            this.gamedatas.players[args.player_id].stash = args.stash;
            if (typeof this.updatePlayerStashDisplay === 'function') {
                this.updatePlayerStashDisplay(args.player_id, args.stash);
            }
        }
    }

    notif_shootoutEnded(notif) {
        debug('notif_shootoutEnded', notif);
        if (this.gamedatas) {
            this.gamedatas.shootout = { active: false };
        }
        if (typeof this.hideShootoutPanel === 'function') {
            this.hideShootoutPanel();
        }
    }

    notif_posseJoined(notif) {
        debug('notif_posseJoined', notif);
        // WHY: Panel may be collapsed so board dudes stay clickable during form-
        // posse; reopen when someone joins so the new member is visible. Set the
        // flag before applyPosseNotif — showShootoutPanel rebuilds from it.
        this._shootoutPanelCollapsed = false;
        this.applyPosseNotif(notif.args || {});
    }

    notif_posseLeft(notif) {
        debug('notif_posseLeft', notif);
        this._shootoutPanelCollapsed = false;
        this.applyPosseNotif(notif.args || {});
    }

    notif_posseFormed(notif) {
        debug('notif_posseFormed', notif);
        // WHY: Same as posseJoined — after Done Forming Posse, show the final
        // posse composition even if the panel was collapsed for board picking.
        this._shootoutPanelCollapsed = false;
        this.applyPosseNotif(notif.args || {});
    }

    notif_tokenEnteredPlay(notif) {
        debug('notif_tokenEnteredPlay', notif);
        const args = notif.args || {};
        if (!args.dude) {
            return;
        }
        const playerId = Number(args.player_id ?? args.dude.controllerId ?? args.dude.ownerId);
        const dude = {
            ...args.dude,
            ownerId: Number(args.dude.ownerId || playerId),
            controllerId: Number(args.dude.controllerId || playerId),
            location: args.location || args.dude.location,
            booted: !!args.dude.booted,
        };
        const dudeId = Number(dude.id);
        this.cardProperties[dudeId] = dude;
        if (typeof this.placeDudeAtLocation === 'function') {
            this.placeDudeAtLocation(dude);
        }
    }

    notif_tokenRemovedFromGame(notif) {
        debug('notif_tokenRemovedFromGame', notif);
        const args = notif.args || {};
        const cardId = args.card_id;
        if (cardId !== undefined && typeof this.removeCardNode === 'function') {
            this.removeCardNode(cardId);
        }
        if (cardId !== undefined && this.cardProperties) {
            delete this.cardProperties[cardId];
        }
    }

    /**
     * @param {object} args
     */
    applyPosseNotif(args) {
        if (!this.gamedatas) {
            this.gamedatas = {};
        }
        if (!this.gamedatas.shootout) {
            this.gamedatas.shootout = { active: true };
        }
        this.gamedatas.shootout.active = true;
        if (Array.isArray(args.leader_posse)) {
            this.gamedatas.shootout.leaderPosse = args.leader_posse;
        }
        if (Array.isArray(args.mark_posse)) {
            this.gamedatas.shootout.markPosse = args.mark_posse;
        }
        if (typeof this.showShootoutPanel === 'function') {
            this.showShootoutPanel(this.gamedatas.shootout);
        }
    }

    /**
     * Two players swapped draw hands — repaint the local draw-hand row.
     *
     * @param {{ args: object }} notif
     */
    async notif_drawHandsExchanged(notif) {
        debug('notif_drawHandsExchanged', notif);
        const args = notif.args || {};
        const hands = Array.isArray(args.hands) ? args.hands : [];
        const currentId = Number(this.bga.players.getCurrentPlayerId());
        try {
            for (const entry of hands) {
                const hand = Array.isArray(entry?.hand) ? entry.hand : [];
                if (args.lowball) {
                    this.gamedatas.lowballReveals = this.gamedatas.lowballReveals || {};
                    this.gamedatas.lowballReveals[entry.player_id] = {
                        cards: entry.cards,
                        handRank: entry.hand_rank,
                        hand,
                    };
                }
                if (Number(entry?.player_id) === currentId && typeof this.showGamblingHand === 'function') {
                    await this.showGamblingHand(hand);
                }
            }
        } finally {
            this.releaseNotifQueue(600);
        }
    }

    notif_drawHandCardsReplaced(notif) {
        debug('notif_drawHandCardsReplaced', notif);
        const args = notif.args || {};
        const hand = Array.isArray(args.hand) ? args.hand : [];
        if (args.lowball) {
            this.gamedatas.lowballReveals = this.gamedatas.lowballReveals || {};
            this.gamedatas.lowballReveals[args.player_id] = {
                cards: args.cards,
                handRank: args.hand_rank,
                hand,
            };
        }
        const discards = args.discards || {};
        Object.keys(discards).forEach((playerId) => {
            this.updateDiscardCountDisplay(playerId, discards[playerId] || []);
        });
        const currentId = Number(this.bga.players.getCurrentPlayerId());
        if (Number(args.player_id) === currentId && typeof this.showGamblingHand === 'function') {
            void this.showGamblingHand(hand);
        }
    }

    notif_shootoutHandRankChanged(notif) {
        // Log-only for now — compare uses server-side deltas; no board chrome yet.
        debug('notif_shootoutHandRankChanged', notif);
    }

    /**
     * Current Stud/Draw on the board seat and hover (EventCardBulletTypeChanged).
     * Panel pulse-then-swap stays on notif_shootoutPanelBulletTypes.
     *
     * @param {{ args: object }} notif
     */
    notif_dudeBulletTypeChanged(notif) {
        debug('notif_dudeBulletTypeChanged', notif);
        const args = notif.args || {};
        const dude = args.dude;
        const dudeId = Number(dude?.id || args.card_id || 0);
        if (!dudeId) {
            return;
        }
        const merged = {
            ...(this.cardProperties?.[dudeId] || {}),
            ...(dude || {}),
            id: dudeId,
            type: 'dude',
        };
        this.cardProperties[dudeId] = merged;
        if (typeof this.syncDudePropsInGamedatas === 'function') {
            this.syncDudePropsInGamedatas(merged);
        }
        const boardHost = document.getElementById('card-' + dudeId);
        if (boardHost && typeof this.paintDudeStatBadges === 'function') {
            this.paintDudeStatBadges(boardHost, merged);
        }
        if (typeof this.refreshTooltipForCard === 'function') {
            this.refreshTooltipForCard(merged);
        }
        const boardBadge = document.querySelector(`#card-${dudeId} > .dt-card-bullets`);
        if (boardBadge && typeof this.pulseShootoutPanelBulletBadge === 'function') {
            this.pulseShootoutPanelBulletBadge(boardBadge);
        } else if (boardBadge && typeof this.pulseBadge === 'function') {
            this.pulseBadge(boardBadge);
        }
    }

    /**
     * Temporary Stud/Draw for Shootout panel posse clones.
     * Server: ShootoutTrait::notifyShootoutPanelBulletTypes after effective-type changes.
     *
     * Sequence: pulse the *current* icon, then swap type (visual hold during pulse).
     * showShootoutPanel restarts the transition if it rebuilds mid-anim.
     *
     * @param {{ args: object }} notif
     */
    notif_shootoutPanelBulletTypes(notif) {
        debug('notif_shootoutPanelBulletTypes', notif);
        const args = notif.args || {};
        if (!this.gamedatas) {
            this.gamedatas = {};
        }
        if (!this.gamedatas.shootout) {
            this.gamedatas.shootout = { active: true };
        }
        const prevAllDraw = !!this.gamedatas.shootout.allDrawRound;
        const prevTypes = this.gamedatas.shootout.panelBulletTypes || {};
        const nextAllDraw = !!args.all_draw_round;
        const nextTypes = args.bullet_types || {};
        const changed =
            prevAllDraw !== nextAllDraw
            || JSON.stringify(prevTypes) !== JSON.stringify(nextTypes);

        this.gamedatas.shootout.allDrawRound = nextAllDraw;
        this.gamedatas.shootout.panelBulletTypes = nextTypes;

        if (!changed) {
            return;
        }
        // WHY: Only pulse dudes whose visible Stud/Draw changed (Rattler vs lone opposing).
        const changedIds =
            typeof this.getShootoutPanelBulletTypeChanges === 'function'
                ? this.getShootoutPanelBulletTypeChanges(
                    prevAllDraw,
                    prevTypes,
                    nextAllDraw,
                    nextTypes
                )
                : [];
        if (
            changedIds.length > 0
            && typeof this.beginShootoutPanelBulletTypeTransition === 'function'
        ) {
            this.beginShootoutPanelBulletTypeTransition(changedIds);
        } else if (typeof this.applyShootoutPanelBulletTypes === 'function') {
            this.applyShootoutPanelBulletTypes();
        }
    }

    /**
     * A Dude crossed the wanted line (bounty 0 ↔ positive). Public, empty log.
     * Hand prices follow via the private handCostsChanged.
     *
     * @param {{ args: object }} notif
     */
    notif_dudeWantedChanged(notif) {
        debug('notif_dudeWantedChanged', notif);
        const args = notif.args || {};
        const cardId = Number(args.card_id || 0);
        if (!cardId || !this.cardProperties?.[cardId]) {
            return;
        }
        this.cardProperties[cardId].bounty = Number(args.bounty || 0);
    }

    /**
     * Private: current price of each card in my hand after my wanted count changed.
     * `effectiveCost` is null when the printed cost applies (clears the overlay).
     *
     * @param {{ args: object }} notif
     */
    notif_handCostsChanged(notif) {
        debug('notif_handCostsChanged', notif);
        const costs = Array.isArray(notif.args?.costs) ? notif.args.costs : [];
        const changedIds = [];
        costs.forEach((entry) => {
            const cardId = Number(entry.id);
            const card = this.cardProperties?.[cardId];
            if (!card) {
                return;
            }
            const prevCost = card.effectiveCost !== undefined ? Number(card.effectiveCost) : Number(card.cost);
            if (entry.effectiveCost === null || entry.effectiveCost === undefined) {
                delete card.effectiveCost;
                if (prevCost !== Number(card.cost)) {
                    changedIds.push(cardId);
                }
            } else {
                const nextCost = Number(entry.effectiveCost);
                card.effectiveCost = nextCost;
                if (prevCost !== nextCost) {
                    changedIds.push(cardId);
                }
            }
        });
        // Keep gamedatas.hand in step so a hand re-mount doesn't resurrect the old price.
        if (Array.isArray(this.gamedatas?.hand)) {
            this.gamedatas.hand.forEach((card) => {
                const props = this.cardProperties?.[Number(card.id)];
                if (!props) {
                    return;
                }
                if (props.effectiveCost === undefined) {
                    delete card.effectiveCost;
                } else {
                    card.effectiveCost = props.effectiveCost;
                }
            });
        }
        if (typeof this.syncHandCostOverlays === 'function') {
            this.syncHandCostOverlays();
        }
        changedIds.forEach((cardId) => {
            const front = document.querySelector(
                `#starting-hand .dt-hand-card-front[data-card-id="${cardId}"]`
            );
            const props = this.cardProperties?.[cardId];
            if (front && props && typeof this.createTooltipForCard === 'function') {
                const cardEl = front.closest('.bga-cards_card');
                const tippyId = cardEl?.id || front.id;
                if (tippyId) {
                    this.createTooltipForCard(props, tippyId, Utilities.STOCK_CARD_TOOLTIP_DELAY);
                }
            }
            if (typeof this.pulseBadge === 'function') {
                const badge = front?.querySelector(':scope > .dt-hand-cost-overlay');
                if (badge) {
                    this.pulseBadge(badge);
                }
            }
        });
    }

    /**
     * In-play card gained a keyword (GrantedKeywords). Merge shipped props and
     * rebuild Tippy so hover shows the new label without a hard refresh.
     *
     * @param {{ args: object }} notif
     */
    notif_cardKeywordsChanged(notif) {
        debug('notif_cardKeywordsChanged', notif);
        const args = notif.args || {};
        const cardId = Number(args.card_id || args.card?.id || 0);
        if (!cardId) {
            return;
        }
        const incoming = args.card && typeof args.card === 'object' ? args.card : null;
        if (incoming) {
            const prev = this.cardProperties?.[cardId] || {};
            this.cardProperties[cardId] = {
                ...prev,
                ...incoming,
                id: cardId,
            };
            if (incoming.type === 'dude' && typeof this.updateDudeInPlayStats === 'function') {
                this.updateDudeInPlayStats(this.cardProperties[cardId]);
            }
        } else if (this.cardProperties?.[cardId] && Array.isArray(args.keywords)) {
            this.cardProperties[cardId].keywords = [...args.keywords];
        }
        const card = this.cardProperties?.[cardId];
        if (card && typeof this.refreshTooltipForCard === 'function') {
            this.refreshTooltipForCard(card);
        }
    }

    notif_dudeBountyChanged(notif) {
        debug('notif_dudeBountyChanged', notif);
        const dude = notif.args?.dude;
        if (!dude?.id) {
            return;
        }
        const cardId = Number(dude.id);
        const prevBounty = this.cardProperties?.[cardId]
            ? Number(this.cardProperties[cardId].bounty ?? 0)
            : null;
        const nextBounty = Number(dude.bounty ?? 0);
        const bountyChanged = prevBounty === null || prevBounty !== nextBounty;

        if (typeof this.updateDudeInPlayStats === 'function') {
            this.updateDudeInPlayStats(dude, { pulseChanged: true });
        } else if (this.cardProperties?.[cardId]) {
            this.cardProperties[cardId].bounty = nextBounty;
        }
        if (typeof this.refreshTooltipForCard === 'function') {
            this.refreshTooltipForCard(this.cardProperties?.[cardId] || dude);
        }
        if (this.gamedatas?.shootout?.active && typeof this.showShootoutPanel === 'function') {
            const sync = (list) => {
                if (!Array.isArray(list)) {
                    return list;
                }
                return list.map((d) =>
                    Number(d.id) === cardId ? { ...d, ...dude, bounty: dude.bounty } : d
                );
            };
            this.gamedatas.shootout.leaderPosse = sync(this.gamedatas.shootout.leaderPosse);
            this.gamedatas.shootout.markPosse = sync(this.gamedatas.shootout.markPosse);
            this.showShootoutPanel(this.gamedatas.shootout);
            if (bountyChanged && nextBounty > 0 && typeof this.pulseBadge === 'function') {
                const panelBadge = document.querySelector(
                    `.dt-shootout-dude[data-card-id="${cardId}"] .dt-shootout-dude-art > .dt-card-wanted > .dt-card-wanted-gr`
                );
                if (panelBadge) {
                    this.pulseBadge(panelBadge);
                }
            }
        }
    }

    /**
     * Soul Blast cast — log line + cyan bolt from Hex attach → target in panel.
     *
     * @param {{ args: object }} notif
     */
    async notif_cast24181(notif) {
        debug('notif_cast24181');
        debug(notif);

        const args = notif.args || {};
        const spellId = Number(args.spell_id || 0);
        const dudeId = Number(args.dude_id || 0);
        let played = false;
        if (
            spellId > 0 &&
            dudeId > 0 &&
            typeof this.animate24181Bolt === 'function' &&
            this.areAnimationsActive?.() !== false
        ) {
            await this.animate24181Bolt(spellId, dudeId);
            played = true;
        }
        this.releaseNotifQueue(played ? 120 : 1);
    }
}
