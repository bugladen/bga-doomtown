/**
 *------
 * BGA framework: Gregory Isabelli & Emmanuel Colin & BoardGameArena
 * doomtown implementation : © BugLaden
 *
 * This code has been produced on the BGA studio platform for use on http://boardgamearena.com.
 * See http://en.boardgamearena.com/#!doc/Studio for more information.
 * -----
 *
 * modules/js/OnEnteringState.js
 *
 * Client onEnteringState dispatch (7s5s OnEnteringState.js pattern).
 *
 */

import { Setup } from './Setup.js';

/**
 * State-enter UI. Extends Setup so hand/deck helpers stay on `this`.
 */
export class OnEnteringState extends Setup {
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
                // Refresh mid-wait: inactive players already chose — board, not picker.
                if (this.bga.players.isCurrentPlayerActive()) {
                    this.showDeckPicker(args?.args || {});
                } else {
                    this.hideDeckPicker();
                }
                break;
            case 'chooseStartingDudes':
                // Deck counts: startingChoiceHand / playerDeckCount notifs only.
                this.showPlayerPileIcons();
                void this.showStartingHand(args?.args ?? args ?? {});
                break;
            case 'gamblin':
                this.setBoardBlurred(true);
                this.setPlayHandBlurred(true);
                this.updateAnteDisplay(args?.args?.ante);
                void this.showGamblinHands(args?.args || {});
                break;
            case 'upkeepDiscardDudes':
                this.showUpkeepDiscardPanel(args?.args ?? args ?? {});
                break;
            case 'nightfallDiscard':
                void this.showNightfallDiscardHand(args?.args ?? args ?? {}, false);
                break;
            case 'nightfallDiscardDown':
                void this.showNightfallDiscardHand(args?.args ?? args ?? {}, true);
                break;
            case 'highNoon':
                void this.showHighNoonHand(args?.args ?? args ?? {});
                break;
            case 'highNoonActinChooseAction':
                // Buttons only — list comes from onUpdateActionButtons (7s pattern).
                break;
            case 'highNoonInHandActionChooseLeader':
                this.showHighNoonInHandActionChooseLeader(args?.args ?? args ?? {});
                break;
            case 'jobFormLeaderPosse':
            case 'jobFormMarkPosse':
                this.showJobFormPosse(args?.args ?? args ?? {});
                break;
            case 'highNoonBuildDeed':
                // 7s5s: hand selection/highlight only when isCurrentPlayerActive().
                void this.showHighNoonBuildDeedHand(args?.args ?? args ?? {});
                break;
            case 'highNoonBuyGoodsSelectGoods':
                void this.showHighNoonBuyGoodsHand(args?.args ?? args ?? {});
                break;
            case 'highNoonBuyGoodsSelectDude':
                void this.showHighNoonBuyGoodsSelectDude(args?.args ?? args ?? {});
                break;
            case 'highNoonLearnSpellSelectSpell':
                void this.showHighNoonLearnSpellHand(args?.args ?? args ?? {});
                break;
            case 'highNoonLearnSpellSelectDude':
                void this.showHighNoonLearnSpellSelectDude(args?.args ?? args ?? {});
                break;
            case 'highNoonInventGadgetSelectGadget':
                void this.showHighNoonInventGadgetHand(args?.args ?? args ?? {});
                break;
            case 'highNoonInventGadgetSelectInventor':
                void this.showHighNoonInventGadgetSelectInventor(args?.args ?? args ?? {});
                break;
            case 'highNoonInventGadgetJoker':
                this.showHighNoonInventGadgetJoker(args?.args ?? args ?? {});
                break;
            case 'highNoonInventGadgetPlaceDeed':
                this.showHighNoonInventGadgetPlaceDeed(args?.args ?? args ?? {});
                break;
            case 'highNoonRecruitDude':
                void this.showHighNoonRecruitDudeHand(args?.args ?? args ?? {});
                break;
            case 'highNoonMoveSelectDude':
                this.showHighNoonMoveSelectDude(args?.args ?? args ?? {});
                break;
            case 'highNoonMoveSelectDestination':
                this.showHighNoonMoveSelectDestination(args?.args ?? args ?? {});
                break;
            case 'highNoonTradeSelectLocation':
                this.showHighNoonTradeSelectLocation(args?.args ?? args ?? {});
                break;
            case 'highNoonTradeMoveGoods':
                this.showHighNoonTradeMoveGoods(args?.args ?? args ?? {});
                break;
            case 'highNoonCallOutSelectLeader':
                this.showHighNoonCallOutSelectLeader(args?.args ?? args ?? {});
                break;
            case 'highNoonCallOutSelectMark':
                this.showHighNoonCallOutSelectMark(args?.args ?? args ?? {});
                break;
            case 'highNoonCallOutRespond':
                this.showHighNoonCallOutRespond(args?.args ?? args ?? {});
                break;
            case 'shootoutFormLeaderPosse':
            case 'shootoutFormMarkPosse':
                this.showShootoutFormPosse(args?.args ?? args ?? {});
                break;
            case 'shootoutPlays':
                this.showShootoutPlays(args?.args ?? args ?? {});
                break;
            case 'shootoutResolution':
                this.showShootoutResolution(args?.args ?? args ?? {});
                break;
            case 'playerReaction':
                this.applyPlayerReactionTitle(args);
                break;
        }
    }
}
