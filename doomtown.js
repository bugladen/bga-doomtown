/**
 *------
 * BGA framework: Gregory Isabelli & Emmanuel Colin & BoardGameArena
 * doomtown implementation : © BugLaden
 *
 * This code has been produced on the BGA studio platform for use on http://boardgamearena.com.
 * See http://en.boardgamearena.com/#!doc/Studio for more information.
 * -----
 *
 * doomtown.js
 *
 * doomtown user interface script
 *
 */

define([
    "dojo",
    "dojo/_base/declare",
    "ebg/core/gamegui",
    "ebg/counter"
],
function (dojo, declare) {
    return declare("bgagame.doomtown", ebg.core.gamegui, {
        constructor: function () {
            console.log('doomtown constructor');
        },

        setup: function (gamedatas) {
            console.log("Starting game setup", gamedatas);

            this.gamedatas = gamedatas;

            const lawDogsBtn = document.getElementById('outfit-law_dogs');
            const outlawsBtn = document.getElementById('outfit-outlaws');

            if (lawDogsBtn) {
                lawDogsBtn.querySelector('.outfit-button-name').textContent = _('Law Dogs');
                lawDogsBtn.addEventListener('click', () => this.onChooseOutfit('law_dogs'));
            }
            if (outlawsBtn) {
                outlawsBtn.querySelector('.outfit-button-name').textContent = _('Outlaws');
                outlawsBtn.addEventListener('click', () => this.onChooseOutfit('outlaws'));
            }

            document.getElementById('deck-picker-title').textContent = _('Choose your outfit');

            this.setupNotifications();
            console.log("Ending game setup");
        },

        ///////////////////////////////////////////////////
        //// Game & client states

        onEnteringState: function (stateName, args) {
            console.log('Entering state: ' + stateName, args);

            switch (stateName) {
                case 'deckPicker':
                    this.showDeckPicker(args.args || {});
                    break;
            }
        },

        onLeavingState: function (stateName) {
            console.log('Leaving state: ' + stateName);

            switch (stateName) {
                case 'deckPicker':
                    this.hideDeckPicker();
                    break;
            }
        },

        onUpdateActionButtons: function (stateName, args) {
            console.log('onUpdateActionButtons: ' + stateName, args);

            if (!this.isCurrentPlayerActive()) {
                return;
            }

            switch (stateName) {
                case 'deckPicker':
                    this.refreshOutfitButtons(args || {});
                    (args.availableOutfits || []).forEach((outfit) => {
                        this.addActionButton(
                            'actChooseOutfit-' + outfit.id + '-btn',
                            _(outfit.name),
                            () => this.onChooseOutfit(outfit.id)
                        );
                    });
                    break;
            }
        },

        ///////////////////////////////////////////////////
        //// Utility methods

        showDeckPicker: function (args) {
            const panel = document.getElementById('deck-picker');
            if (panel) {
                panel.style.display = 'block';
            }
            this.refreshOutfitButtons(args);
        },

        hideDeckPicker: function () {
            const panel = document.getElementById('deck-picker');
            if (panel) {
                panel.style.display = 'none';
            }
        },

        refreshOutfitButtons: function (args) {
            const availableIds = (args.availableOutfits || []).map((o) => o.id);
            const isActive = this.isCurrentPlayerActive();

            ['law_dogs', 'outlaws'].forEach((outfitId) => {
                const btn = document.getElementById('outfit-' + outfitId);
                if (!btn) {
                    return;
                }
                const canPick = isActive && availableIds.indexOf(outfitId) !== -1;
                btn.disabled = !canPick;
            });
        },

        ///////////////////////////////////////////////////
        //// Player's action

        onChooseOutfit: function (outfitId) {
            if (!this.checkAction('actChooseOutfit', true)) {
                return;
            }

            this.bgaPerformAction('actChooseOutfit', {
                outfitId: outfitId,
            });
        },

        ///////////////////////////////////////////////////
        //// Reaction to cometD notifications

        setupNotifications: function () {
            console.log('notifications subscriptions setup');
            dojo.subscribe('outfitChosen', this, 'notif_outfitChosen');
        },

        notif_outfitChosen: function (notif) {
            console.log('notif_outfitChosen', notif);

            if (this.gamedatas.players[notif.args.player_id]) {
                this.gamedatas.players[notif.args.player_id].outfit = notif.args.outfit_id;
            }

            const btn = document.getElementById('outfit-' + notif.args.outfit_id);
            if (btn) {
                btn.disabled = true;
            }
        },
    });
});
