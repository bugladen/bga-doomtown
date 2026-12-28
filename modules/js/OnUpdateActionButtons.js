/**
 *------
 * BGA framework: Gregory Isabelli & Emmanuel Colin & BoardGameArena
 * doomtown implementation : © BugLaden
 *
 * This code has been produced on the BGA studio platform for use on http://boardgamearena.com.
 * See http://en.boardgamearena.com/#!doc/Studio for more information.
 * -----
 *
 * modules/js/OnUpdateActionButtons.js
 *
 * Client onUpdateActionButtons (7s5s OnUpdateActionButtons.js pattern).
 *
 */

import { OnLeavingState } from './OnLeavingState.dt2.js';

/**
 * Status-bar action buttons for interactive states.
 */
export class OnUpdateActionButtons extends OnLeavingState {
    /**
     * Multi-active clients often only get this after another player acts — rebuild
     * picker availability here (same pattern as 7s5s pickDecks).
     *
     * @param {string} stateName
     * @param {object | null} args
     */
    onUpdateActionButtons(stateName, args) {
        debug('onUpdateActionButtons: ' + stateName, args);

        // Multi-active: after a pick, only this hook runs for the waiting player —
        // hide the picker and restore the board (7s5s pickDecks pattern).
        if (stateName === 'deckPicker') {
            if (this.bga.players.isCurrentPlayerActive()) {
                this.showDeckPicker(args || {});
                // WHY: Keep Confirm visible; greys out until a picker button is pressed.
                this.bga.statusBar.addActionButton(_('Confirm'), () => this.onConfirmDeckPick(), {
                    id: 'actConfirmDeckPick-btn',
                });
                this.syncDeckPickerConfirmButton();
            } else {
                this.hideDeckPicker();
            }
            return;
        }

        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }

        switch (stateName) {
            case 'chooseStartingDudes':
                this.showPlayerPileIcons();
                void this.showStartingHand(args || {});
                this.updateStartingDudesTitle();
                this.bga.statusBar.addActionButton(_('Confirm starting gang'), () => this.onConfirmStartingDudes(), {
                    id: 'actChooseStartingDudes-btn',
                });
                break;
            case 'chooseCoreDeedSide':
                this.bga.statusBar.addActionButton(_('Left of Outfit'), () => this.onChooseCoreDeedSide('left'), {
                    id: 'actChooseCoreDeedSide-left-btn',
                });
                this.bga.statusBar.addActionButton(_('Right of Outfit'), () => this.onChooseCoreDeedSide('right'), {
                    id: 'actChooseCoreDeedSide-right-btn',
                });
                break;
            case 'gamblin':
                void this.showGamblinHands(args || {});
                this.bga.statusBar.addActionButton(_('Confirm Lowball hand'), () => this.onConfirmGamblin(), {
                    id: 'actConfirmGamblin-btn',
                });
                break;
            case 'upkeepDiscardDudes':
                this.showUpkeepDiscardPanel(args || {});
                break;
            case 'nightfallDiscard':
                void this.showNightfallDiscardHand(args || {}, false);
                break;
            case 'nightfallDiscardDown':
                void this.showNightfallDiscardHand(args || {}, true);
                break;
            case 'highNoon': {
                const noonArgs = args || {};
                this._highNoonArgs = noonArgs;
                const resolved = this.resolveHighNoonArgs(noonArgs);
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
                this._highNoonCanTradeGoods = resolved.canTradeGoods;
                this._highNoonTradeLocations = resolved.tradeLocations;
                this._highNoonCanCallOutDude = resolved.canCallOutDude;
                this._highNoonCanActin = resolved.canActin;
                this._highNoonCallOutLeaderIds = new Set(resolved.callOutLeaderIds);
                this.refreshHighNoonActionButtons();
                void this.showHighNoonHand(noonArgs).then(() => {
                    this.refreshHighNoonActionButtons();
                });
                break;
            }
            case 'highNoonActinChooseAction':
                this.refreshHighNoonActinChooseActionButtons(args || {});
                break;
            case 'highNoonInHandActionChooseLeader':
                this.showHighNoonInHandActionChooseLeader(args || {});
                break;
            case 'jobFormLeaderPosse':
            case 'jobFormMarkPosse':
                this.showJobFormPosse(args || {});
                break;
            case 'highNoonBuildDeed': {
                // onUpdateActionButtons already gated to current active player.
                const buildArgs = args || {};
                this._highNoonArgs = buildArgs;
                const resolved = this.resolveHighNoonArgs(buildArgs);
                this._highNoonBuildableIds = new Set(resolved.buildableDeedIds);
                this._highNoonCanPlayDeed = resolved.canPlayDeed;
                this.refreshHighNoonBuildDeedButtons();
                void this.showHighNoonBuildDeedHand(buildArgs).then(() => {
                    if (this.bga.players.isCurrentPlayerActive()) {
                        this.applyHandBuildDeedHighlights();
                        this.refreshHighNoonBuildDeedButtons();
                    }
                });
                break;
            }
            case 'highNoonBuyGoodsSelectGoods': {
                const buyArgs = args || {};
                this._highNoonArgs = buyArgs;
                const resolved = this.resolveHighNoonArgs(buyArgs);
                this._highNoonBuyableGoodsIds = new Set(resolved.buyableGoodsIds);
                this._highNoonCanBuyGoods = resolved.canBuyGoods;
                this.refreshHighNoonBuyGoodsSelectGoodsButtons();
                void this.showHighNoonBuyGoodsHand(buyArgs).then(() => {
                    if (this.bga.players.isCurrentPlayerActive()) {
                        this.applyHandBuyGoodsHighlights();
                        this.refreshHighNoonBuyGoodsSelectGoodsButtons();
                    }
                });
                break;
            }
            case 'highNoonBuyGoodsSelectDude': {
                const dudeArgs = args || {};
                void this.showHighNoonBuyGoodsSelectDude(dudeArgs).then(() => {
                    if (this._buyGoodsAttachableIds && this.bga.players.isCurrentPlayerActive()) {
                        // Hand may remount after paint; re-stage glow only (dude binds are once).
                        this.applyHandStagedBuyGoodsHighlight();
                        this.refreshHighNoonBuyGoodsSelectDudeButtons();
                    }
                });
                break;
            }
            case 'highNoonLearnSpellSelectSpell': {
                const learnArgs = args || {};
                this._highNoonArgs = learnArgs;
                const resolved = this.resolveHighNoonArgs(learnArgs);
                this._highNoonLearnableSpellIds = new Set(resolved.learnableSpellIds);
                this._highNoonCanLearnSpell = resolved.canLearnSpell;
                this.refreshHighNoonLearnSpellSelectSpellButtons();
                void this.showHighNoonLearnSpellHand(learnArgs).then(() => {
                    if (this.bga.players.isCurrentPlayerActive()) {
                        this.applyHandLearnSpellHighlights();
                        this.refreshHighNoonLearnSpellSelectSpellButtons();
                    }
                });
                break;
            }
            case 'highNoonLearnSpellSelectDude': {
                const dudeArgs = args || {};
                void this.showHighNoonLearnSpellSelectDude(dudeArgs).then(() => {
                    if (this._learnSpellAttachableIds && this.bga.players.isCurrentPlayerActive()) {
                        this.applyHandStagedLearnSpellHighlight();
                        this.refreshHighNoonLearnSpellSelectDudeButtons();
                    }
                });
                break;
            }
            case 'highNoonInventGadgetSelectGadget': {
                const inventArgs = args || {};
                this._highNoonArgs = inventArgs;
                const resolved = this.resolveHighNoonArgs(inventArgs);
                this._highNoonInventableGadgetIds = new Set(resolved.inventableGadgetIds);
                this._highNoonCanInventGadget = resolved.canInventGadget;
                this.refreshHighNoonInventGadgetSelectGadgetButtons();
                void this.showHighNoonInventGadgetHand(inventArgs).then(() => {
                    if (this.bga.players.isCurrentPlayerActive()) {
                        this.applyHandInventGadgetHighlights();
                        this.refreshHighNoonInventGadgetSelectGadgetButtons();
                    }
                });
                break;
            }
            case 'highNoonInventGadgetSelectInventor': {
                const invArgs = args || {};
                void this.showHighNoonInventGadgetSelectInventor(invArgs).then(() => {
                    if (this._inventGadgetInventorIds && this.bga.players.isCurrentPlayerActive()) {
                        this.applyHandStagedInventGadgetHighlight();
                        this.refreshHighNoonInventGadgetSelectInventorButtons();
                    }
                });
                break;
            }
            case 'highNoonInventGadgetJoker': {
                this.showHighNoonInventGadgetJoker(args || {});
                break;
            }
            case 'highNoonInventGadgetPlaceDeed': {
                this.showHighNoonInventGadgetPlaceDeed(args || {});
                break;
            }
            case 'highNoonRecruitDude': {
                const recruitArgs = args || {};
                this._highNoonArgs = recruitArgs;
                const resolved = this.resolveHighNoonArgs(recruitArgs);
                this._highNoonRecruitableDudeIds = new Set(resolved.recruitableDudeIds);
                this._highNoonCanRecruitDude = resolved.canRecruitDude;
                this.refreshHighNoonRecruitDudeButtons();
                void this.showHighNoonRecruitDudeHand(recruitArgs).then(() => {
                    if (this.bga.players.isCurrentPlayerActive()) {
                        // Re-apply after hand stock settles (page-refresh race with setup).
                        this.applyHandRecruitDudeHighlights();
                        this.refreshHighNoonRecruitDudeButtons();
                    }
                });
                break;
            }
            case 'highNoonMoveSelectDude':
                this.showHighNoonMoveSelectDude(args || {});
                break;
            case 'highNoonMoveSelectDestination':
                this.showHighNoonMoveSelectDestination(args || {});
                break;
            case 'highNoonTradeSelectLocation':
                // WHY: Only refresh buttons — enter owns highlights. Calling show*
                // again re-adds Cancel/Confirm (duplicate status-bar pair).
                this.refreshHighNoonTradeSelectLocationButtons();
                break;
            case 'highNoonTradeMoveGoods':
                // WHY: Sync movesThisPlay from args (update runs before enter), then
                // buttons only — enter re-binds goods/destination highlights.
                if (args && Object.prototype.hasOwnProperty.call(args, 'movesThisPlay')) {
                    this._tradeMovesThisPlay = Number(args.movesThisPlay || 0);
                }
                if (Array.isArray(args?.movableGoods)) {
                    this._tradeMovableGoods = args.movableGoods;
                }
                this.refreshHighNoonTradeMoveGoodsButtons();
                break;
            case 'highNoonCallOutSelectLeader':
                this.showHighNoonCallOutSelectLeader(args || {});
                break;
            case 'highNoonCallOutSelectMark':
                this.showHighNoonCallOutSelectMark(args || {});
                break;
            case 'highNoonCallOutRespond':
                this.showHighNoonCallOutRespond(args || {});
                break;
            case 'shootoutFormLeaderPosse':
            case 'shootoutFormMarkPosse':
                this.showShootoutFormPosse(args || {});
                break;
            case 'shootoutPlays':
                // WHY: Only refresh buttons — enter owns posse panel / join cleanup.
                this.refreshShootoutPlaysButtons(args || {});
                break;
            case 'shootoutChooseShooter':
                this.showShootoutChooseShooter(args || {});
                break;
            case 'shootoutPrepareHand':
                this.showShootoutPrepareHand(args || {});
                break;
            case 'shootoutResolution':
                // WHY: Only refresh buttons — enter owns panel / hand blur setup.
                this.refreshShootoutResolutionButtons(args || {});
                break;
            case 'gamblinCheatinResolution':
                this.refreshGamblinCheatinResolutionButtons(args || {});
                break;
            case 'shootoutCasualties':
                this.showShootoutCasualties(args || {});
                break;
            case 'shootoutFleeOrFight':
                this.showShootoutFleeOrFight(args || {});
                break;
            case 'playerReaction': {
                // WHY before buttons: ACTIVE_PLAYER calls this before onEnteringState.
                this.applyPlayerReactionTitle(args);
                const reactArgs = this.resolvePlayerReactionArgs(args);
                (reactArgs.buttons || []).forEach((button, index) => {
                    const buttonId = `actReact-${index}`;
                    const reactId = button.react;
                    const onClick = () => this.onReactForState(reactId);
                    if (reactId === 'pass' || reactId === 'decline') {
                        this.bga.statusBar.addActionButton(_(button.text), onClick, {
                            id: buttonId,
                            color: 'alert',
                        });
                    } else {
                        this.bga.statusBar.addActionButton(_(button.text), onClick, { id: buttonId });
                    }
                });
                break;
            }
        }
    }
}
