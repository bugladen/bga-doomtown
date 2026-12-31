/**
 *------
 * BGA framework: Gregory Isabelli & Emmanuel Colin & BoardGameArena
 * doomtown implementation : © BugLaden
 *
 * This code has been produced on the BGA studio platform for use on http://boardgamearena.com.
 * See http://en.boardgamearena.com/#!doc/Studio for more information.
 * -----
 *
 * modules/js/PlayerActions.js
 *
 * Player action submitters (7s5s PlayerActions.js pattern).
 *
 */

import { OnUpdateActionButtons } from './OnUpdateActionButtons.dt2.js';

/**
 * Client → server `act*` calls. Game extends this so handlers remain `this.*`.
 */
export class PlayerActions extends OnUpdateActionButtons {
    ///////////////////////////////////////////////////
    //// Player's action

    /**
     * Lock in the starter chosen on the deck picker.
     */
    onConfirmDeckPick() {
        if (!this._deckPickerSelectedId) {
            return;
        }
        this.onPickDeck(this._deckPickerSelectedId);
    }

    /**
     * @param {string} deckId
     */
    onPickDeck(deckId) {
        this.bga.actions.performAction('actPickDeck', {
            deck_type: 'starter',
            deck_id: deckId,
            deck_json: '',
        });
    }

    onConfirmGamblin() {
        this.bga.actions.performAction('actConfirmGamblin', {});
    }

    onConfirmStartingDudes() {
        const selected = this.startingHand?.getSelection() || [];
        const cardIds = selected.map((card) => card.id).join(',');
        this.bga.actions.performAction('actChooseStartingDudes', {
            card_ids: cardIds,
        });
    }

    /**
     * @param {'left'|'right'} side
     */
    onChooseCoreDeedSide(side) {
        this.bga.actions.performAction('actChooseCoreDeedSide', {
            side,
        });
    }

    onConfirmUpkeepDiscard() {
        if (!this._upkeepDiscardSelected || !this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const cardIds = [...this._upkeepDiscardSelected].join(',');
        this.bga.actions.performAction('actConfirmUpkeepDiscard', {
            card_ids: cardIds,
        });
    }

    onConfirmNightfallDiscard() {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const selected = this.startingHand?.getSelection?.() || [];
        const cardIds = selected.map((c) => c.id).join(',');
        this.bga.actions.performAction('actNightfallDiscard', {
            card_ids: cardIds,
        });
    }

    onConfirmNightfallDiscardDown() {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const selected = this.startingHand?.getSelection?.() || [];
        const cardIds = selected.map((c) => c.id).join(',');
        this.bga.actions.performAction('actNightfallDiscardDown', {
            card_ids: cardIds,
        });
    }

    /** Enter High Noon Build a Deed sub-state. */
    onPlayDeed() {
        this.bga.actions.performAction('actPlayDeed', {});
    }

    /** Enter High Noon Buy a Goods — select goods from hand. */
    onBuyGoods() {
        this.bga.actions.performAction('actBuyGoods', {});
    }

    /** Enter High Noon Learn a Spell — select spell from hand. */
    onLearnSpell() {
        this.bga.actions.performAction('actLearnSpell', {});
    }

    /** Enter High Noon Inventing Gadgets — select Gadget from hand. */
    onInventGadget() {
        this.bga.actions.performAction('actInventGadget', {});
    }

    /** Enter High Noon Recruit a Dude — select Dude from hand. */
    onRecruitDude() {
        this.bga.actions.performAction('actRecruitDude', {});
    }

    onSelectRecruitDude() {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const selected = this.startingHand?.getSelection?.() || [];
        if (selected.length !== 1 || selected[0]?.type !== 'dude') {
            return;
        }
        this.bga.actions.performAction('actSelectRecruitDude', {
            card_id: Number(selected[0].id),
        });
    }

    onCancelRecruitDude() {
        this.bga.actions.performAction('actBack', {});
    }

    onSelectBuyGoods() {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const selected = this.startingHand?.getSelection?.() || [];
        if (selected.length !== 1 || selected[0]?.type !== 'goods') {
            return;
        }
        this.bga.actions.performAction('actSelectBuyGoods', {
            card_id: Number(selected[0].id),
        });
    }

    onAttachBuyGoods() {
        if (!this.bga.players.isCurrentPlayerActive() || !this._buyGoodsSelectedDudeId) {
            return;
        }
        this.bga.actions.performAction('actAttachBuyGoods', {
            dude_id: Number(this._buyGoodsSelectedDudeId),
        });
    }

    onCancelBuyGoods() {
        this.bga.actions.performAction('actBack', {});
    }

    onSelectLearnSpell() {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const selected = this.startingHand?.getSelection?.() || [];
        if (selected.length !== 1 || selected[0]?.type !== 'spell') {
            return;
        }
        this.bga.actions.performAction('actSelectLearnSpell', {
            card_id: Number(selected[0].id),
        });
    }

    onAttachLearnSpell() {
        if (!this.bga.players.isCurrentPlayerActive() || !this._learnSpellSelectedDudeId) {
            return;
        }
        this.bga.actions.performAction('actAttachLearnSpell', {
            dude_id: Number(this._learnSpellSelectedDudeId),
        });
    }

    onCancelLearnSpell() {
        this.bga.actions.performAction('actBack', {});
    }

    onSelectInventGadget() {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const selected = this.startingHand?.getSelection?.() || [];
        if (selected.length !== 1) {
            return;
        }
        this.bga.actions.performAction('actSelectInventGadget', {
            card_id: Number(selected[0].id),
        });
    }

    onConfirmInventGadget() {
        if (!this.bga.players.isCurrentPlayerActive() || !this._inventGadgetSelectedDudeId) {
            return;
        }
        this.bga.actions.performAction('actConfirmInventGadget', {
            dude_id: Number(this._inventGadgetSelectedDudeId),
        });
    }

    onChooseInventGadgetJokerValue(value) {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.actions.performAction('actChooseInventGadgetJokerValue', {
            value: Number(value),
        });
    }

    onPlaceInventedDeed(side) {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.actions.performAction('actPlaceInventedDeed', {
            side: String(side),
        });
    }

    onCancelInventGadget() {
        this.bga.actions.performAction('actBack', {});
    }

    /** Enter High Noon Actin' (printed Noon Actions). */
    onActin() {
        this.bga.actions.performAction('actActin', {});
    }

    /**
     * Pick one Action from the Actin' list.
     *
     * @param {string} actionId
     */
    onHighNoonActinChosen(actionId) {
        this.bga.actions.performAction('actHighNoonActinChosen', {
            actionId: String(actionId || ''),
        });
    }

    onSelectActinDude() {
        if (!this.bga.players.isCurrentPlayerActive() || !this._actinDudeSelectedId) {
            return;
        }
        this.bga.actions.performAction('actSelectActinDude', {
            dude_id: Number(this._actinDudeSelectedId),
        });
    }

    onCancelActin() {
        this.bga.actions.performAction('actBack', {});
    }

    onSelectInHandActionLeader() {
        if (!this.bga.players.isCurrentPlayerActive() || !this._inHandLeaderSelectedId) {
            return;
        }
        this.bga.actions.performAction('actSelectInHandActionLeader', {
            dude_id: Number(this._inHandLeaderSelectedId),
        });
    }

    onJoinJobPosse() {
        if (!this.bga.players.isCurrentPlayerActive() || !this._jobPosseSelectedId) {
            return;
        }
        this.bga.actions.performAction('actJoinJobPosse', {
            dude_id: Number(this._jobPosseSelectedId),
        });
    }

    onLeaveJobPosse() {
        if (!this.bga.players.isCurrentPlayerActive() || !this._jobPosseRemoveId) {
            return;
        }
        this.bga.actions.performAction('actLeaveJobPosse', {
            dude_id: Number(this._jobPosseRemoveId),
        });
    }

    onDoneFormingJobPosse() {
        this.bga.actions.performAction('actDoneFormingJobPosse', {});
    }

    onSelect24090Mark() {
        if (!this.bga.players.isCurrentPlayerActive() || !this._actinDudeSelectedId) {
            return;
        }
        this.bga.actions.performAction('actSelect24090Mark', {
            dude_id: Number(this._actinDudeSelectedId),
        });
    }

    onSelect24073Mark() {
        if (!this.bga.players.isCurrentPlayerActive() || !this._actinDudeSelectedId) {
            return;
        }
        this.bga.actions.performAction('actSelect24073Mark', {
            dude_id: Number(this._actinDudeSelectedId),
        });
    }

    onSelect24216Mark() {
        if (!this.bga.players.isCurrentPlayerActive() || !this._actinDudeSelectedId) {
            return;
        }
        this.bga.actions.performAction('actSelect24216Mark', {
            dude_id: Number(this._actinDudeSelectedId),
        });
    }

    onSelect24235Mark() {
        if (!this.bga.players.isCurrentPlayerActive() || !this._actinDudeSelectedId) {
            return;
        }
        this.bga.actions.performAction('actSelect24235Mark', {
            dude_id: Number(this._actinDudeSelectedId),
        });
    }

    onConfirm24216Boot() {
        const ids = Array.from(this._muggingSelectedAttachmentIds || []);
        this.bga.actions.performAction('actConfirm24216Boot', {
            card_ids: JSON.stringify(ids),
        });
    }

    onConfirm24216Ace() {
        const ids = Array.from(this._muggingSelectedAttachmentIds || []);
        this.bga.actions.performAction('actConfirm24216Ace', {
            card_ids: JSON.stringify(ids),
        });
    }

    onConfirm24078() {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.actions.performAction('actConfirm24078', {});
    }

    onConfirm24081() {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.actions.performAction('actConfirm24081', {});
    }

    onConfirm24111() {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.actions.performAction('actConfirm24111', {});
    }

    onConfirm24114() {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.actions.performAction('actConfirm24114', {});
    }

    onConfirm24125() {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.actions.performAction('actConfirm24125', {});
    }

    onAddBounty24113() {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.actions.performAction('actAddBounty24113', {});
    }

    onRemoveBounty24113() {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.actions.performAction('actRemoveBounty24113', {});
    }

    onCancel24113Mode() {
        // WHY: Dedicated Back so step-2 clears TargetDudeId via State_highNoon24113Mode::actBack
        // (same pattern as Law Dogs boot step — not Game::actBack).
        this.bga.actions.performAction('actBack', {});
    }

    onPlusInfluence24105() {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.actions.performAction('actPlusInfluence24105', {});
    }

    onMinusInfluence24105() {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.actions.performAction('actMinusInfluence24105', {});
    }

    onCancel24105Mode() {
        // WHY: Dedicated Back so step-2 clears TargetDudeId via State_highNoon24105Mode::actBack.
        this.bga.actions.performAction('actBack', {});
    }

    onPlusBullets24116() {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.actions.performAction('actPlusBullets24116', {});
    }

    onMinusBullets24116() {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.actions.performAction('actMinusBullets24116', {});
    }

    onCancel24116Mode() {
        // WHY: Dedicated Back so step-2 clears TargetDudeId via State_highNoon24116Mode::actBack.
        this.bga.actions.performAction('actBack', {});
    }

    onSelectHorse24117() {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const selected = this.startingHand?.getSelection?.() || [];
        if (selected.length !== 1) {
            return;
        }
        this.bga.actions.performAction('actSelectHorse24117', {
            card_id: Number(selected[0].id),
        });
    }

    onAttachHorse24117() {
        if (!this.bga.players.isCurrentPlayerActive() || !this._actinDudeSelectedId) {
            return;
        }
        this.bga.actions.performAction('actAttachHorse24117', {
            dude_id: Number(this._actinDudeSelectedId),
        });
    }

    onCancel24117Dude() {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.actions.performAction('actBack', {});
    }

    onSelectInventor24117() {
        if (!this.bga.players.isCurrentPlayerActive() || !this._actinDudeSelectedId) {
            return;
        }
        this.bga.actions.performAction('actSelectInventor24117', {
            dude_id: Number(this._actinDudeSelectedId),
        });
    }

    onCancel24117Inventor() {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.actions.performAction('actBack', {});
    }

    onChoose24117JokerValue(value) {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.actions.performAction('actChoose24117JokerValue', {
            value: Number(value),
        });
    }

    onSelectActinDeed() {
        if (!this.bga.players.isCurrentPlayerActive() || !this._actinDeedSelectedId) {
            return;
        }
        this.bga.actions.performAction('actSelectActinDeed', {
            deed_id: Number(this._actinDeedSelectedId),
        });
    }

    onConfirm24009Boot() {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const selected = this._24009SelectedBooterIds;
        if (!(selected instanceof Set) || selected.size === 0) {
            return;
        }
        const selectedInfluence =
            typeof this.selected24009BootInfluence === 'function'
                ? this.selected24009BootInfluence()
                : 0;
        if (selectedInfluence <= Number(this._24009TargetInfluence || 0)) {
            return;
        }
        this.bga.actions.performAction('actConfirm24009Boot', {
            dude_ids: Array.from(selected).join(','),
        });
    }

    onCancel24009Boot() {
        this.bga.actions.performAction('actBack', {});
    }

    onGainGhostRock24012() {
        this.bga.actions.performAction('actGainGhostRock24012', {});
    }

    onPay24093() {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.actions.performAction('actPay24093', {});
    }

    onDiscard24093() {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.actions.performAction('actDiscard24093', {});
    }

    onGainControlPoint24012() {
        this.bga.actions.performAction('actGainControlPoint24012', {});
    }

    /** Enter High Noon Move Your Dude — select Dude. */
    onMoveDude() {
        this.bga.actions.performAction('actMoveDude', {});
    }

    onSelectMoveDude() {
        if (!this.bga.players.isCurrentPlayerActive() || !this._moveDudeSelectedId) {
            return;
        }
        // WHY: Move often opens a location fan to reach a tucked Dude.
        // Collapse on Confirm so the fan stays open while picking, then
        // clears before destination highlights.
        const dudeEl = this.getDudeHighlightElement(this._moveDudeSelectedId);
        const locationStack = dudeEl?.closest?.('.dt-location-stack');
        if (locationStack) {
            this.closeLocationStackSplay(locationStack);
        }
        this.bga.actions.performAction('actSelectMoveDude', {
            card_id: Number(this._moveDudeSelectedId),
        });
    }

    onSelectMoveDestination() {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const dest = this._moveDudeSelectedDestination;
        if (!dest?.location) {
            return;
        }
        this.bga.actions.performAction('actSelectMoveDestination', {
            location: String(dest.location),
        });
    }

    onCancelMoveDude() {
        this.bga.actions.performAction('actBack', {});
    }

    /** Enter High Noon Trade Goods — select a location to trade at. */
    onTradeGoods() {
        this.bga.actions.performAction('actTradeGoods', {});
    }

    onSelectTradeLocation() {
        if (!this.bga.players.isCurrentPlayerActive() || !this._tradeSelectedLocation) {
            return;
        }
        this.bga.actions.performAction('actSelectTradeLocation', {
            location: String(this._tradeSelectedLocation),
        });
    }

    onTradeMoveGoods() {
        if (!this.bga.players.isCurrentPlayerActive() || !this._tradeSelectedGoods) {
            return;
        }
        const goodsId = Number(this._tradeSelectedGoods.goodsId);
        const toDudeId = Number(this._tradeSelectedGoods.toDudeId);
        if (!goodsId || !toDudeId) {
            return;
        }
        this.bga.actions.performAction('actTradeMoveGoods', {
            goods_id: goodsId,
            to_dude_id: toDudeId,
        });
    }

    onDoneTradeGoods() {
        this.bga.actions.performAction('actDoneTradeGoods', {});
    }

    onCancelTradeGoods() {
        this.bga.actions.performAction('actBack', {});
    }

    /** Enter High Noon Call Out a Dude — select leader. */
    onCallOutDude() {
        this.bga.actions.performAction('actCallOutDude', {});
    }

    onSelectCallOutLeader() {
        if (!this.bga.players.isCurrentPlayerActive() || !this._callOutSelectedId) {
            return;
        }
        // WHY: Selecting a leader with attachments splays their goods stack,
        // which can obscure other dudes at the same location for the mark pick.
        // Collapse the leader's goods splay on Confirm while leaving any parent
        // location splay open.
        const dudeEl = this.getDudeHighlightElement(this._callOutSelectedId);
        const goodsStack = dudeEl?.closest?.('.dt-goods-stack');
        if (goodsStack) {
            this.closeGoodsStackSplay(goodsStack);
        }
        this.bga.actions.performAction('actSelectCallOutLeader', {
            dude_id: Number(this._callOutSelectedId),
        });
    }

    onSelectCallOutMark() {
        if (!this.bga.players.isCurrentPlayerActive() || !this._callOutSelectedId) {
            return;
        }
        this.bga.actions.performAction('actSelectCallOutMark', {
            dude_id: Number(this._callOutSelectedId),
        });
    }

    onCancelCallOut() {
        this.bga.actions.performAction('actBack', {});
    }

    onAcceptCallOut() {
        this.bga.actions.performAction('actAcceptCallOut', {});
    }

    onRefuseCallOut() {
        this.bga.actions.performAction('actRefuseCallOut', {});
    }

    onJoinPosse() {
        if (!this.bga.players.isCurrentPlayerActive() || !this._posseJoinSelectedId) {
            return;
        }
        this.bga.actions.performAction('actJoinPosse', {
            dude_id: Number(this._posseJoinSelectedId),
        });
    }

    onLeavePosse() {
        if (!this.bga.players.isCurrentPlayerActive() || !this._posseRemoveSelectedId) {
            return;
        }
        this.bga.actions.performAction('actLeavePosse', {
            dude_id: Number(this._posseRemoveSelectedId),
        });
    }

    onDoneFormingPosse() {
        this.bga.actions.performAction('actDoneFormingPosse', {});
    }

    onShootoutPass() {
        this.bga.actions.performAction('actShootoutPass', {});
    }

    /**
     * Pick one in-play Shootout Action from the Shootout plays hub.
     *
     * @param {string} actionId
     */
    onShootoutPlayChosen(actionId) {
        this.bga.actions.performAction('actShootoutPlayChosen', {
            actionId: String(actionId || ''),
        });
    }

    onConfirm24181() {
        if (!this.bga.players.isCurrentPlayerActive() || !this._actinDudeSelectedId) {
            return;
        }
        this.bga.actions.performAction('actConfirm24181', {
            dude_id: Number(this._actinDudeSelectedId),
        });
    }

    onConfirm24151() {
        if (!this.bga.players.isCurrentPlayerActive() || !this._actinDudeSelectedId) {
            return;
        }
        this.bga.actions.performAction('actConfirm24151', {
            dude_id: Number(this._actinDudeSelectedId),
        });
    }

    onConfirm24160() {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.actions.performAction('actConfirm24160', {});
    }

    onConfirm24236() {
        if (!this.bga.players.isCurrentPlayerActive() || !this._actinDudeSelectedId) {
            return;
        }
        this.bga.actions.performAction('actConfirm24236', {
            dude_id: Number(this._actinDudeSelectedId),
        });
    }

    onConfirm24228() {
        if (
            !this.bga.players.isCurrentPlayerActive() ||
            !this._shootout24228OwnDudeId ||
            !this._shootout24228TargetDudeId
        ) {
            return;
        }
        this.bga.actions.performAction('actConfirm24228', {
            own_dude_id: Number(this._shootout24228OwnDudeId),
            target_dude_id: Number(this._shootout24228TargetDudeId),
        });
    }

    onConfirm24231() {
        if (
            !this.bga.players.isCurrentPlayerActive() ||
            !this._shootout24231OwnDudeId ||
            !this._shootout24231TargetDudeId
        ) {
            return;
        }
        this.bga.actions.performAction('actConfirm24231', {
            own_dude_id: Number(this._shootout24231OwnDudeId),
            target_dude_id: Number(this._shootout24231TargetDudeId),
        });
    }

    onConfirm24221(mode) {
        if (!this.bga.players.isCurrentPlayerActive() || !this._actinDudeSelectedId || !mode) {
            return;
        }
        this.bga.actions.performAction('actConfirm24221', {
            dude_id: Number(this._actinDudeSelectedId),
            mode: String(mode),
        });
    }

    onConfirm24220() {
        if (!this.bga.players.isCurrentPlayerActive() || !this._actinDudeSelectedId) {
            return;
        }
        this.bga.actions.performAction('actConfirm24220', {
            dude_id: Number(this._actinDudeSelectedId),
        });
    }

    /**
     * @param {number} value
     */
    onChoose24181JokerValue(value) {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.actions.performAction('actChoose24181JokerValue', {
            value: Number(value),
        });
    }

    /**
     * @param {number} dudeId 0 to join posse without booting an opposing dude
     */
    onConfirm24145(dudeId = 0) {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.actions.performAction('actConfirm24145', {
            dude_id: Number(dudeId || 0),
        });
    }

    onConfirm24153() {
        if (!this.bga.players.isCurrentPlayerActive() || !this._actinDudeSelectedId) {
            return;
        }
        this.bga.actions.performAction('actConfirm24153', {
            goods_id: Number(this._actinDudeSelectedId),
        });
    }

    /**
     * @param {number} value
     */
    onChoose24153JokerValue(value) {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.actions.performAction('actChoose24153JokerValue', {
            value: Number(value),
        });
    }

    on24153Boot() {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.actions.performAction('act24153Boot', {});
    }

    on24153Discard() {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.actions.performAction('act24153Discard', {});
    }

    onChooseShooter() {
        if (!this.bga.players.isCurrentPlayerActive() || !this._shooterSelectedId) {
            return;
        }
        this.bga.actions.performAction('actChooseShooter', {
            dude_id: Number(this._shooterSelectedId),
        });
    }

    onUseDrawBonus() {
        if (!this.bga.players.isCurrentPlayerActive() || !this.gamblingHand) {
            return;
        }
        const selected = this.gamblingHand.getSelection?.() || [];
        if (!selected.length) {
            return;
        }
        // WHY: Hide Use Draw Bonus immediately to block double-submit; must roll back
        // if the server rejects (e.g. Select All discarded more than the bonus).
        // Without the catch, Deselect All → refresh leaves the button gone forever.
        this._shootoutDrawBonusUsed = true;
        if (typeof this.refreshShootoutPrepareHandButtons === 'function') {
            this.refreshShootoutPrepareHandButtons();
        }
        this.bga.actions
            .performAction('actUseDrawBonus', {
                card_ids: selected.map((c) => c.id).join(','),
            })
            .catch(() => {
                this._shootoutDrawBonusUsed = false;
                if (typeof this.refreshShootoutPrepareHandButtons === 'function') {
                    this.refreshShootoutPrepareHandButtons();
                }
            });
    }

    onConfirmShootoutHand() {
        if (!this.bga.players.isCurrentPlayerActive() || !this.gamblingHand) {
            return;
        }
        const selected = this.gamblingHand.getSelection?.() || [];
        if (selected.length !== 5) {
            return;
        }
        this.bga.actions.performAction('actConfirmShootoutHand', {
            card_ids: selected.map((c) => c.id).join(','),
        });
    }

    onShootoutResolutionPass() {
        this.bga.actions.performAction('actShootoutResolutionPass', {});
    }

    /**
     * Pick one in-play Resolution Action from the Resolution hub.
     *
     * @param {string} actionId
     */
    onShootoutResolutionChosen(actionId) {
        this.bga.actions.performAction('actShootoutResolutionChosen', {
            actionId: String(actionId || ''),
        });
    }

    onGamblinCheatinResolutionPass() {
        this.bga.actions.performAction('actGamblinCheatinResolutionPass', {});
    }

    /**
     * @param {string} actionId
     */
    onGamblinCheatinResolutionChosen(actionId) {
        this.bga.actions.performAction('actGamblinCheatinResolutionChosen', {
            actionId: String(actionId || ''),
        });
    }

    /**
     * @param {number} dudeId
     */
    onSelect24224Dude(dudeId) {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.actions.performAction('actSelect24224Dude', {
            dudeId: Number(dudeId),
        });
    }

    onConfirm24240() {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const selected = Array.isArray(this._selected24240CardIds) ? this._selected24240CardIds : [];
        if (selected.length < 1 || selected.length > 2) {
            return;
        }
        this.bga.actions.performAction('actConfirm24240', {
            card_ids: selected.map((id) => Number(id)).join(','),
        });
    }

    onPay24240() {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.actions.performAction('actPay24240', {});
    }

    onAce24240() {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.actions.performAction('actAce24240', {});
    }

    onConfirm24085() {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.actions.performAction('actConfirm24085', {});
    }

    onConfirm24257() {
        if (!this.bga.players.isCurrentPlayerActive() || !this._actinDudeSelectedId) {
            return;
        }
        this.bga.actions.performAction('actConfirm24257', {
            dude_id: Number(this._actinDudeSelectedId),
        });
    }

    onSelect24257Ace(dudeId) {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.actions.performAction('actSelect24257Ace', {
            dude_id: Number(dudeId),
        });
    }

    onConfirm24162Cheatin() {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.actions.performAction('actConfirm24162Cheatin', {});
    }

    onConfirm24165() {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.actions.performAction('actConfirm24165', {});
    }

    onConfirm24162() {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.actions.performAction('actConfirm24162', {});
    }

    onConfirm24086() {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.actions.performAction('actConfirm24086', {});
    }

    onConfirm24094() {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.actions.performAction('actConfirm24094', {});
    }

    onConfirm24071() {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.actions.performAction('actConfirm24071', {});
    }

    onConfirm24076() {
        if (!this.bga.players.isCurrentPlayerActive() || !this._actinDudeSelectedId) {
            return;
        }
        this.bga.actions.performAction('actConfirm24076', {
            dude_id: Number(this._actinDudeSelectedId),
        });
    }

    onConfirm24118() {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.actions.performAction('actConfirm24118', {});
    }

    onConfirm24163() {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.actions.performAction('actConfirm24163', {});
    }

    onConfirm24149() {
        if (!this.bga.players.isCurrentPlayerActive() || !this._actinDudeSelectedId) {
            return;
        }
        this.bga.actions.performAction('actSelect24149', {
            dude_id: Number(this._actinDudeSelectedId),
        });
    }

    onDecline24086() {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.actions.performAction('actDecline24086', {});
    }

    onShootoutCasualtyDiscard() {
        if (!this.bga.players.isCurrentPlayerActive() || !this._casualtySelectedId) {
            return;
        }
        this.bga.actions.performAction('actShootoutCasualtyDiscard', {
            card_id: Number(this._casualtySelectedId),
        });
    }

    onShootoutCasualtyAce() {
        if (!this.bga.players.isCurrentPlayerActive() || !this._casualtySelectedId) {
            return;
        }
        this.bga.actions.performAction('actShootoutCasualtyAce', {
            card_id: Number(this._casualtySelectedId),
        });
    }

    onShootoutCasualtySendHome() {
        if (!this.bga.players.isCurrentPlayerActive() || !this._casualtySelectedId) {
            return;
        }
        this.bga.actions.performAction('actShootoutCasualtySendHome', {
            card_id: Number(this._casualtySelectedId),
        });
    }

    onShootoutStandAndFight() {
        this.bga.actions.performAction('actShootoutFleeOrFight', {
            dude_ids: '',
        });
    }

    onShootoutFleeSelected() {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const ids = Array.from(this._fleeSelectedIds || []);
        this.bga.actions.performAction('actShootoutFleeOrFight', {
            dude_ids: ids.join(','),
        });
    }

    /**
     * Confirm build: server checks affordability, pays, moves deed from hand
     * onto the chosen street end / Out of Town.
     *
     * @param {'left'|'right'|'outOfTown'} side
     */
    onBuildDeed(side) {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        const selected = this.startingHand?.getSelection?.() || [];
        if (selected.length !== 1) {
            return;
        }
        const card = selected[0];
        if (card?.type !== 'deed') {
            return;
        }
        // Server re-checks cost / Unique / Gadget before moving the card.
        this.bga.actions.performAction('actBuildDeed', {
            card_id: Number(card.id),
            side: side || 'outOfTown',
        });
    }

    /**
     * High Noon Pass — confirm first (7s5s onConfirmPass pattern).
     */
    onConfirmHighNoonPass() {
        const overlay = document.createElement('div');
        overlay.className = 'dt-confirm-overlay';

        const dialog = document.createElement('div');
        dialog.className = 'dt-confirm-dialog';
        dialog.innerHTML =
            `<div class="dt-confirm-text">${_('Are you sure you want to pass?')}</div>` +
            `<div class="dt-confirm-buttons">` +
            `<button type="button" class="dt-confirm-btn dt-confirm-yes bgabutton bgabutton_blue">${_('Yes')}</button>` +
            `<button type="button" class="dt-confirm-btn dt-confirm-no bgabutton bgabutton_red">${_('No')}</button>` +
            `</div>`;

        overlay.appendChild(dialog);
        document.body.appendChild(overlay);

        const close = () => overlay.remove();

        dialog.querySelector('.dt-confirm-yes')?.addEventListener('click', () => {
            close();
            this.onHighNoonPass();
        });
        dialog.querySelector('.dt-confirm-no')?.addEventListener('click', close);
        overlay.addEventListener('click', (e) => {
            if (e.target === overlay) {
                close();
            }
        });
    }

    onHighNoonPass() {
        this.bga.actions.performAction('actHighNoonPass', {});
    }

    onCancelBuildDeed() {
        this.bga.actions.performAction('actBack', {});
    }

    onConfirm24015(discardCardId, dudeId, location) {
        this.bga.actions.performAction('actConfirm24015', { discardCardId, dudeId, location });
    }

    onConfirm24066(discardCardId) {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.actions.performAction('actConfirm24066', { discardCardId });
    }

    onDecline24066() {
        if (!this.bga.players.isCurrentPlayerActive()) {
            return;
        }
        this.bga.actions.performAction('actDecline24066', {});
    }

    onConfirm24077(dudeId, mode) {
        this.bga.actions.performAction('actConfirm24077', { dudeId, mode });
    }

    onConfirm24155(location) {
        this.bga.actions.performAction('actConfirm24155', { location });
    }

    onConfirm24141(dudeId, location) {
        this.bga.actions.performAction('actConfirm24141', { dudeId, location });
    }

    onReactForState(reactionId) {
        this.bga.actions.performAction('actReactionForState', { reactionId });
    }
}
