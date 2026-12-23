/**
 *------
 * BGA framework: Gregory Isabelli & Emmanuel Colin & BoardGameArena
 * doomtown implementation : © BugLaden
 *
 * This code has been produced on the BGA studio platform for use on http://boardgamearena.com.
 * See http://en.boardgamearena.com/#!doc/Studio for more information.
 * -----
 *
 * modules/js/OnLeavingState.js
 *
 * Client onLeavingState cleanup (7s5s OnLeavingState.js pattern).
 *
 */

import { OnEnteringState } from './OnEnteringState.dt2.js';

/**
 * State-leave cleanup.
 */
export class OnLeavingState extends OnEnteringState {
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
                // WHY not hideStartingHand() here: onLeavingState runs before
                // notif_startingGang, so clearing here wipes the visible hired
                // gang and forces notif_startingGang to fall back to flying from
                // the deck icon. notif_startingGang captures their live rects
                // and calls hideStartingHand() right before flying them onto the Outfit.
                break;
            case 'gamblin':
                this.setBoardBlurred(false);
                this.setPlayHandBlurred(false);
                break;
            case 'gamblinResolution':
                // Notif usually owns the slide-to-discard; leave is the race fallback.
                // WHY toDiscard: whichever of notif / leave drains the stock first still
                // animates (mutation queue serializes; the second call finds an empty hand).
                void this.hideGamblingHand({ toDiscard: true });
                break;
            case 'upkeepDiscardDudes':
                this.hideUpkeepDiscardPanel();
                break;
            case 'nightfallDiscard':
            case 'nightfallDiscardDown':
                this.clearNightfallDiscardHand();
                break;
            case 'highNoon':
                this.clearHighNoonHandSelection();
                break;
            case 'highNoonActinChooseAction':
                this.clearHighNoonActinChooseAction();
                break;
            case 'highNoonInHandActionChooseLeader':
                this.clearHighNoonInHandActionChooseLeader();
                break;
            case 'jobFormLeaderPosse':
            case 'jobFormMarkPosse':
                this.clearJobFormPosse();
                break;
            case 'highNoonBuildDeed':
                this.clearHighNoonBuildDeedHand();
                break;
            case 'highNoonBuyGoodsSelectGoods':
                this.clearHighNoonBuyGoodsHand();
                break;
            case 'highNoonBuyGoodsSelectDude':
                this.clearHighNoonBuyGoodsSelectDude();
                break;
            case 'highNoonLearnSpellSelectSpell':
                this.clearHighNoonLearnSpellHand();
                break;
            case 'highNoonLearnSpellSelectDude':
                this.clearHighNoonLearnSpellSelectDude();
                break;
            case 'highNoonInventGadgetSelectGadget':
                this.clearHighNoonInventGadgetHand();
                break;
            case 'highNoonInventGadgetSelectInventor':
                this.clearHighNoonInventGadgetSelectInventor();
                break;
            case 'highNoonInventGadgetJoker':
                this.clearHighNoonInventGadgetJoker();
                break;
            case 'highNoonInventGadgetPlaceDeed':
                this.clearHighNoonInventGadgetPlaceDeed();
                break;
            case 'highNoonRecruitDude':
                this.clearHighNoonRecruitDudeHand();
                break;
            case 'highNoonMoveSelectDude':
                this.clearHighNoonMoveSelectDude();
                break;
            case 'highNoonMoveSelectDestination':
                this.clearHighNoonMoveSelectDestination();
                break;
            case 'highNoonTradeSelectLocation':
                this.clearHighNoonTradeSelectLocation();
                break;
            case 'highNoonTradeMoveGoods':
                this.clearHighNoonTradeMoveGoods();
                break;
            case 'highNoonCallOutSelectLeader':
                this.clearHighNoonCallOutSelectLeader();
                break;
            case 'highNoonCallOutSelectMark':
                this.clearHighNoonCallOutSelectMark();
                break;
            case 'highNoonCallOutRespond':
                this.clearHighNoonCallOutRespond();
                break;
            case 'shootoutFormLeaderPosse':
            case 'shootoutFormMarkPosse':
                this.clearShootoutFormPosse();
                break;
            case 'shootoutPlays':
                this.clearShootoutPlays();
                break;
            case 'shootoutChooseShooter':
                this.clearShootoutChooseShooter();
                break;
            case 'shootoutPrepareHand':
                this.clearShootoutPrepareHand();
                break;
            case 'shootoutResolution':
                this.clearShootoutResolution();
                break;
            case 'gamblinCheatinResolution':
                this.clearGamblinCheatinResolution();
                break;
            case 'shootoutCasualties':
                this.clearShootoutCasualties();
                break;
            case 'shootoutFleeOrFight':
                this.clearShootoutFleeOrFight();
                break;
        }
    }
}
