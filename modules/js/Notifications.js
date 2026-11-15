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
 * Client handlers for server notifications (7s5s Notifications.js pattern, ES-module style).
 *
 */

import { Utilities } from './Utilities.js';

/**
 * Notification subscriptions and `notif_*` handlers.
 * Game extends this so handlers remain available as `this.*`.
 *
 * Expects the host instance to provide: bga, gamedatas, updateGhostRock.
 */
export class Notifications extends Utilities {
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
