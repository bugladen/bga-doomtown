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
 * Expects the host instance to provide: bga, gamedatas, updateGhostRock, notifqueue.
 */
export class Notifications extends Utilities {
    setupNotifications() {
        debug('notifications subscriptions setup');

        /** @type {Array<[string, number]>} */
        const notifs = [
            ['deckChosen', 1],
            ['playOutfit', 500],
            ['ghostRock', 1],
            ['dealer', 500],
            ['newDay', 500],
            ['phaseChange', 500],
            ['ante', 600],
            ['production', 700],
            ['upkeep', 700],
            ['cardDiscardedFromPlay', 600],
            ['startingChoiceHand', 500],
            ['startingGangConfirmed', 1],
            ['startingGang', 1000],
            ['playDeed', 500],
            ['playHand', 500],
            ['gamblingHand', 500],
            ['lowballHandReveal', 800],
            ['lowballTie', 500],
            ['gamblingHandsDiscarded', 500],
            ['playerDeckCount', 1],
            ['playerDiscardShuffled', 500],
        ];

        const queue = this.notifqueue || this.bga?.gameui?.notifqueue;
        const animationsOn =
            typeof this.bga?.gameui?.bgaAnimationsActive === 'function'
                ? this.bga.gameui.bgaAnimationsActive()
                : true;

        notifs.forEach(([name, duration]) => {
            dojo.subscribe(name, this, `notif_${name}`);
            if (queue && typeof queue.setSynchronous === 'function') {
                queue.setSynchronous(name, animationsOn ? duration : 1);
            }
        });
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
     * @param {{ args: object }} notif
     */
    notif_ghostRock(notif) {
        debug('notif_ghostRock');
        debug(notif);

        const args = notif.args;
        this.updateGhostRock(
            args.player_id,
            args.ghost_rock,
            args.available_ghost_rock
        );
    }

    /**
     * @param {{ args: object }} notif
     */
    notif_dealer(notif) {
        debug('notif_dealer');
        debug(notif);

        const args = notif.args;
        this.gamedatas.dealer = args.player_id;
        this.updateDealerChip(args.player_id);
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
        if (typeof this.animateGhostRockToAnte === 'function') {
            await this.animateGhostRockToAnte(args.player_id);
        }
        this.updateGhostRock(
            args.player_id,
            args.ghost_rock,
            args.available_ghost_rock
        );
        if (typeof this.updateAnteDisplay === 'function') {
            this.updateAnteDisplay(args.ante);
        }
    }

    /**
     * Outfit production: fly Ghost Rock from the outfit into Available GR.
     *
     * @param {{ args: object }} notif
     */
    async notif_production(notif) {
        debug('notif_production');
        debug(notif);

        const args = notif.args;
        if (typeof this.animateGhostRockFromOutfit === 'function') {
            await this.animateGhostRockFromOutfit(
                args.player_id,
                args.amount,
                args.outfit_id
            );
        }
        this.updateGhostRock(
            args.player_id,
            args.ghost_rock,
            args.available_ghost_rock
        );
    }

    /**
     * Dude upkeep: fly Ghost Rock from Available GR onto the Dude.
     *
     * @param {{ args: object }} notif
     */
    /**
     * Card left play into the owner's discard pile (upkeep unpaid, effects, etc.).
     *
     * @param {{ args: object }} notif
     */
    async notif_cardDiscardedFromPlay(notif) {
        debug('notif_cardDiscardedFromPlay');
        debug(notif);

        const args = notif.args || {};
        const cardId = args.card_id;
        if (cardId !== undefined && typeof this.removeCardNode === 'function') {
            const stack = document.getElementById('card-' + cardId)?.closest?.('.dt-location-stack');
            this.removeCardNode(cardId);
            if (stack && typeof this.refreshLocationStackMetrics === 'function') {
                this.refreshLocationStackMetrics(stack);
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
        if (this.cardProperties && cardId !== undefined) {
            delete this.cardProperties[cardId];
        }

        if (args.player_id !== undefined) {
            this.updateDiscardCountDisplay(args.player_id, args.discard ?? []);
        }
    }

    async notif_upkeep(notif) {
        debug('notif_upkeep');
        debug(notif);

        const args = notif.args;
        if (typeof this.animateGhostRockToDude === 'function') {
            await this.animateGhostRockToDude(
                args.player_id,
                args.amount,
                args.card_id
            );
        }
        this.updateGhostRock(
            args.player_id,
            args.ghost_rock,
            args.available_ghost_rock
        );
    }

    /**
     * Private five-card Lowball / gambling hand (above the play hand).
     *
     * @param {{ args: object }} notif
     */
    notif_gamblingHand(notif) {
        debug('notif_gamblingHand');
        debug(notif);

        const args = notif.args;
        const hand = Array.isArray(args.hand) ? args.hand : [];
        this.gamedatas.gamblingHand = hand;
        if (args.deckCount !== undefined) {
            const currentId = this.bga.players.getCurrentPlayerId();
            this.updateDeckCountDisplay(currentId, args.deckCount);
        }
        if (typeof this.showGamblingHand === 'function') {
            void this.showGamblingHand(hand);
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
     * Lowball resolved — draw hands move to discard piles; clear the gambling row.
     *
     * @param {{ args: object }} notif
     */
    notif_gamblingHandsDiscarded(notif) {
        debug('notif_gamblingHandsDiscarded');
        debug(notif);

        const discards = notif.args?.discards || {};
        Object.keys(discards).forEach((playerId) => {
            this.updateDiscardCountDisplay(playerId, discards[playerId] || []);
        });
        if (typeof this.hideGamblingHand === 'function') {
            void this.hideGamblingHand();
        } else {
            this.gamedatas.gamblingHand = [];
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
                availableGhostRock: args.availableGhostRock,
            });
        }
    }

    /**
     * Private: this player finished choosing — clear the candidate hand only.
     * Public Ghost Rock / board reveal waits for notif_startingGang.
     *
     * @param {{ args: object }} notif
     */
    async notif_startingGangConfirmed(notif) {
        debug('notif_startingGangConfirmed');
        debug(notif);

        const args = notif.args;
        const currentId = this.bga.players.getCurrentPlayerId();
        if (Number(args.player_id) !== Number(currentId)) {
            return;
        }
        if (typeof this.clearStartingHandStock === 'function') {
            await this.clearStartingHandStock();
        }
        this.gamedatas.hand = args.pending_deed ? [args.pending_deed] : [];
    }

    /**
     * Public reveal after every player has hired a starting gang.
     *
     * @param {{ args: object }} notif
     */
    async notif_startingGang(notif) {
        debug('notif_startingGang');
        debug(notif);

        const args = notif.args;

        if (args.ghost_rock !== undefined) {
            this.updateGhostRock(
                args.player_id,
                args.ghost_rock,
                args.available_ghost_rock
            );
        }

        const currentId = this.bga.players.getCurrentPlayerId();
        if (
            Number(args.player_id) === Number(currentId) &&
            typeof this.clearStartingHandStock === 'function'
        ) {
            await this.clearStartingHandStock();
            this.gamedatas.hand = args.pending_deed ? [args.pending_deed] : [];
        }

        (args.dudes || []).forEach((card, index) => {
            if (!this.gamedatas.homeCards) {
                this.gamedatas.homeCards = [];
            }
            this.gamedatas.homeCards.push(card);
            this.placeDudeOnOutfit(card, index);
        });
    }

    /**
     * Private five-card play hand after setup shuffle (reuses starting HandStock).
     *
     * @param {{ args: object }} notif
     */
    notif_playHand(notif) {
        debug('notif_playHand');
        debug(notif);

        const args = notif.args;
        const hand = Array.isArray(args.hand) ? args.hand : [];
        this.gamedatas.hand = hand;
        if (args.deckCount !== undefined) {
            const currentId = this.bga.players.getCurrentPlayerId();
            this.updateDeckCountDisplay(currentId, args.deckCount);
        }
        if (typeof this.showPlayHand === 'function') {
            void this.showPlayHand(hand);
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
    notif_playDeed(notif) {
        debug('notif_playDeed');
        debug(notif);

        const args = notif.args;
        if (!args.deed) {
            return;
        }
        if (!this.gamedatas.streetCards) {
            this.gamedatas.streetCards = [];
        }
        this.gamedatas.streetCards.push(args.deed);
        this.placeDeedOnStreet(args.deed, args.deed.streetSide || 'left');
    }
}
