<?php
/**
 *------
 * BGA framework: Gregory Isabelli & Emmanuel Colin & BoardGameArena
 * doomtown implementation : © BugLaden
 *
 * This code has been produced on the BGA studio platform for use on http://boardgamearena.com.
 * See http://en.boardgamearena.com/#!doc/Studio for more information.
 * -----
 *
 * StatesTrait.php
 *
 * Game-state enter handlers (st* from states.inc.php).
 *
 */
declare(strict_types=1);

namespace Bga\Games\doomtown;

use Bga\GameFramework\SystemException;
use Bga\GameFramework\UserException;
use Bga\Games\doomtown\cards\Card;
use Bga\Games\doomtown\cards\Deed;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\Outfit;

trait StatesTrait
{
    /**
     * @return array<int, int>
     */
    private function pendingCoreDeedPlayerIds(): array
    {
        return array_keys($this->getPendingCoreDeeds());
    }

    /**
     * Resolve Player Decks table option (gameoptions 101).
     * Manual / missing option → picker. Random unique → assign then BUILD_TABLE.
     */
    public function stDeckAssignment(): void
    {
        // WHY: tables created before option 101 existed return null; keep the picker.
        $choice = $this->bga->tableOptions->get(Game::OPTIONS_PLAYER_DECKS)
            ?? Game::OPTIONS_PLAYER_DECKS_MANUAL;

        if ((int) $choice === Game::OPTIONS_PLAYER_DECKS_MANUAL) {
            $this->gamestate->nextState('pickDecks');
            return;
        }

        $players = $this->loadPlayersBasicInfos();
        // WHY: visible catalog only. Hidden starters are incomplete; catalog `set`
        // is "Weird West Edition", so a 7s-style set === "Core" filter would empty the pool.
        // Dedupe by deck id so uniqueness holds even if the catalog lists a starter twice.
        $pool = $this->getRandomAssignableStarterDeckCatalog();

        if (count($pool) < count($players)) {
            throw new UserException(clienttranslate(
                'Not enough unique starter decks to assign one to each player.'
            ));
        }

        $assignedIds = [];
        foreach ($players as $playerId => $player) {
            unset($player);
            $playerId = (int) $playerId;
            if ($pool === []) {
                throw new UserException(clienttranslate(
                    'Not enough unique starter decks to assign one to each player.'
                ));
            }

            $randomIndex = array_rand($pool);
            $chosen = $pool[$randomIndex];
            $chosenId = (string) ($chosen->id ?? '');
            if ($chosenId === '' || isset($assignedIds[$chosenId])) {
                throw new UserException(clienttranslate(
                    'Not enough unique starter decks to assign one to each player.'
                ));
            }
            $assignedIds[$chosenId] = true;
            // WHY: drop by deck id, not index — leftover copies of the same starter must leave the pool.
            $pool = array_values(array_filter(
                $pool,
                static fn($deck) => (string) ($deck->id ?? '') !== $chosenId
            ));

            $deckJson = addslashes(json_encode($chosen));
            $safeOutfit = addslashes((string) $chosen->outfit);
            self::DbQuery(
                "UPDATE player SET deck_source = '{$deckJson}', player_outfit = '{$safeOutfit}' WHERE player_id = {$playerId}"
            );

            // WHY: Keep assignments private until buildDecks announces every pick together.
            $this->notifyPlayer(
                $playerId,
                'message',
                clienttranslate('Private: You have been randomly assigned ${deck_name} as your starter deck.'),
                [
                    'i18n' => ['deck_name'],
                    'deck_name' => $chosen->name,
                ]
            );
        }

        $this->gamestate->nextState('buildTable');
    }

    /**
     * Make every player active so each can pick a starter deck.
     */
    public function stDeckPicker(): void
    {
        $this->gamestate->setAllPlayersMultiactive();
    }

    /**
     * BUILD_TABLE — create outfits, draw decks, and starting ghost rock.
     */
    public function stBuildDecks(): void
    {
        $this->buildDecks();
        $this->gamestate->nextState('');
    }

    /**
     * SETUP_TABLE — re-check every deck_source, grant starting Ghost Rock from
     * outfit Wealth, then queue EventTableSetup for cards with "during setup" text.
     */
    public function stSetupTable(): void
    {
        $players = $this->loadPlayersBasicInfos();
        foreach ($players as $playerId => $player) {
            $playerId = (int) $playerId;
            $row = $this->getObjectFromDB(
                "SELECT deck_source, outfit_card_id FROM player WHERE player_id = {$playerId}"
            );
            $deck = json_decode($row['deck_source'] ?? '');
            $errors = [];
            if (!DeckValidator::validate($this, $deck, $errors)) {
                $detail = implode(' ', $errors);
                throw new UserException(sprintf(
                    clienttranslate('A deck failed validation during setup: %s'),
                    $detail
                ));
            }

            $outfitCardId = (int) ($row['outfit_card_id'] ?? 0);
            if ($outfitCardId <= 0) {
                throw new SystemException("Player {$playerId} has no outfit_card_id during setup");
            }
            $outfit = $this->getCardObjectFromDb($outfitCardId);
            if (!$outfit instanceof Outfit) {
                throw new SystemException("Player {$playerId} outfit_card_id is not an Outfit");
            }

            $stash = $outfit->Wealth;
            $this->DbQuery(
                "UPDATE player SET player_stash = {$stash} WHERE player_id = {$playerId}"
            );
            $this->notifyAllPlayers(
                'stash',
                clienttranslate('${player_name} starts with ${stash} Ghost Rock'),
                [
                    'player_id' => $playerId,
                    'player_name' => $player['player_name'],
                    'stash' => $stash,
                ]
            );
        }

        $event = EventFactory::createTableSetupEvent();
        $this->world->queueEvent($event);
        $this->gamestate->nextState('');
    }

    /**
     * Event-resolution hub (setup, and later Gamblin'/Noon/shootout drains).
     */
    public function stRunEvents(): void
    {
        $this->world->runEvents();
    }

    /**
     * After the mid-play React hub drains, resume the interrupted window.
     */
    public function stReactPlayResume(): void
    {
        $resume = (string) $this->globals->get(Game::REACT_RESUME, '');
        $this->globals->set(Game::REACT_RESUME, '');

        if ($resume === Game::REACT_RESUME_HIGH_NOON_AFTER_PLAY) {
            $this->advanceHighNoonAfterPlay(true);
            return;
        }
        if ($resume === Game::REACT_RESUME_SHOOTOUT_PLAYS_AFTER_PLAY) {
            $ended = (int) $this->globals->get(Game::REACT_RESUME_SHOOTOUT_ENDED, 0) === 1;
            $this->globals->set(Game::REACT_RESUME_SHOOTOUT_ENDED, 0);
            $this->advanceShootoutPlaysAfterPlay($ended, true);
            return;
        }
        if ($resume === Game::REACT_RESUME_SHOOTOUT_RESOLUTION_AFTER_PLAY) {
            $this->advanceShootoutResolutionAfterPlay(true);
            return;
        }
        if ($resume === Game::REACT_RESUME_SHOOTOUT_BEGIN) {
            if ($this->endShootoutIfAnyPosseEmpty('shootoutEnd')) {
                return;
            }
            $leaderPlayerId = (int) $this->globals->get(Game::SHOOTOUT_LEADER_PLAYER_ID, 0);
            if ($leaderPlayerId > 0) {
                $this->gamestate->changeActivePlayer($leaderPlayerId);
                $this->giveExtraTime($leaderPlayerId);
            }
            $this->gamestate->nextState('shootoutFormLeader');
            return;
        }
        if ($resume === Game::REACT_RESUME_JOB_SHOOTOUT_BEGIN) {
            if ($this->endShootoutIfAnyPosseEmpty('shootoutEnd')) {
                return;
            }
            $leaderPlayerId = (int) $this->globals->get(Game::SHOOTOUT_LEADER_PLAYER_ID, 0);
            if ($leaderPlayerId > 0) {
                $this->gamestate->changeActivePlayer($leaderPlayerId);
                $this->giveExtraTime($leaderPlayerId);
            }
            $this->gamestate->nextState('shootoutPlaysCheck');
            return;
        }
        if ($resume === Game::REACT_RESUME_SHOOTOUT_FORM_POSSE) {
            if ($this->endShootoutIfAnyPosseEmpty('shootoutEnd')) {
                return;
            }
            $side = (string) $this->globals->get(Game::SHOOTOUT_FORMING_SIDE, 'leader');
            $this->gamestate->nextState($side === 'mark' ? 'shootoutFormMark' : 'shootoutFormLeader');
            return;
        }
        if ($resume === Game::REACT_RESUME_JOB_FORM_POSSE) {
            $side = (string) $this->globals->get(Game::JOB_FORMING_SIDE, 'leader');
            $this->gamestate->nextState($side === 'mark' ? 'jobFormMark' : 'jobFormLeader');
            return;
        }

        $this->gamestate->nextState('highNoon');
    }

    /**
     * TOSS_COIN — pick a random Dealer for the opening turn (DT2e setup step 2).
     * Only matters through the first Gamblin' phase; Lowball chooses Dealer thereafter.
     */
    public function stTossCoin(): void
    {
        $players = $this->loadPlayersBasicInfos();
        $playerIds = array_map('intval', array_keys($players));
        if ($playerIds === []) {
            throw new SystemException('stTossCoin: no players at the table');
        }

        $dealerId = $playerIds[bga_rand(0, count($playerIds) - 1)];
        $this->globals->set(Game::DEALER, $dealerId);
        $this->gamestate->changeActivePlayer($dealerId);

        $this->notifyAllPlayers(
            'dealer',
            clienttranslate('${player_name} wins the coin toss and is the ${role}'),
            [
                'i18n' => ['role'],
                'player_id' => $dealerId,
                'player_name' => $players[$dealerId]['player_name'],
                'role' => clienttranslate('Dealer'),
            ]
        );

        $this->gamestate->nextState('');
    }

    /**
     * CHOOSE_STARTING_DUDES — move each player's eligible deck cards into their
     * private hand (own-faction/drifter starting Dudes + Core Deeds; Unique once).
     */
    public function stChooseStartingDudes(): void
    {
        $players = $this->loadPlayersBasicInfos();
        foreach (array_keys($players) as $playerId) {
            $playerId = (int) $playerId;
            $handLocation = $this->getPlayerHandName($playerId);
            $handProps = [];
            foreach ($this->getStartingChoiceCardsFromDeck($playerId) as $card) {
                $this->moveCard($card->Id, $handLocation, $playerId, $card);
                $handProps[] = $card->getPropertyArray($this);
            }

            $stash = (int) $this->getUniqueValueFromDB(
                "SELECT player_stash FROM player WHERE player_id = {$playerId}"
            );
            $deckCount = (int) $this->cards->countCardsInLocation($this->getPlayerDeckName($playerId));

            $this->notifyPlayer(
                $playerId,
                'startingChoiceHand',
                clienttranslate('Look through your deck for a starting gang'),
                [
                    'player_id' => $playerId,
                    'hand' => $handProps,
                    'stash' => $stash,
                    // Absolute remaining Deck-{id} size after staging candidates.
                    'deckCount' => $deckCount,
                ]
            );

            // Public: every client (incl. opponents/spectators) refreshes the icon.
            $this->notifyPlayerDeckCount($playerId);
        }

        $this->globals->set(Game::PENDING_CORE_DEEDS, '{}');
        $this->globals->set(Game::STARTING_GANGS_REVEALED, 0);
        $this->gamestate->setAllPlayersMultiactive();
    }

    /**
     * AFTER_STARTING_DUDES — reveal every starting gang once, then send players
     * with a pending Core deed to side choice.
     */
    public function stAfterStartingDudes(): void
    {
        $this->revealStartingGangsIfNeeded();

        $pendingPlayers = $this->pendingCoreDeedPlayerIds();
        if ($pendingPlayers === []) {
            $this->gamestate->nextState('done');
            return;
        }

        $this->gamestate->nextState('needSide');
    }

    /**
     * Public log + Ghost Rock panel + home dudes — only after all players chose.
     * Guarded so re-entry from CHOOSE_CORE_DEED_SIDE does not re-announce.
     */
    private function revealStartingGangsIfNeeded(): void
    {
        if ((int) $this->globals->get(Game::STARTING_GANGS_REVEALED, 0) === 1) {
            return;
        }

        $players = $this->loadPlayersBasicInfos();
        $pending = $this->getPendingCoreDeeds();

        foreach ($players as $playerId => $player) {
            $playerId = (int) $playerId;
            $home = $this->getPlayerHomeName($playerId);
            $dudeProps = [];
            $totalCost = 0;

            foreach ($this->cards->getCardsInLocation($home) as $row) {
                $card = $this->getCardObjectFromDb((int) $row['id']);
                if (!$card instanceof Dude) {
                    continue;
                }
                $dudeProps[] = $card->getPropertyArray($this);
                $totalCost += (int) ($card->Cost ?? 0);
            }

            $pendingDeed = null;
            if (isset($pending[$playerId])) {
                $deed = $this->getCardObjectFromDb((int) $pending[$playerId]);
                if ($deed instanceof Deed) {
                    $pendingDeed = $deed->getPropertyArray($this);
                    $totalCost += (int) ($deed->Cost ?? 0);
                }
            }

            $stash = (int) $this->getUniqueValueFromDB(
                "SELECT player_stash FROM player WHERE player_id = {$playerId}"
            );
            // DT2e: panel totals = sum of in-play ModifiedInfluence / ModifiedControl.
            $influence = $this->getTotalInfluenceForPlayer($playerId);
            $control = $this->getTotalControlForPlayer($playerId);

            $this->notifyAllPlayers(
                'startingGang',
                clienttranslate('${player_name} hires a starting gang for ${cost} Ghost Rock (Stash: ${stash})'),
                [
                    'player_id' => $playerId,
                    'player_name' => $player['player_name'],
                    'cost' => $totalCost,
                    'stash' => $stash,
                    'influence' => $influence,
                    'control' => $control,
                    'dudes' => $dudeProps,
                    'pending_deed' => $pendingDeed,
                ]
            );
        }

        $this->globals->set(Game::STARTING_GANGS_REVEALED, 1);
    }

    /**
     * CHOOSE_CORE_DEED_SIDE — only players who still have a pending Core deed act.
     */
    public function stChooseCoreDeedSide(): void
    {
        $pendingPlayers = $this->pendingCoreDeedPlayerIds();
        if ($pendingPlayers === []) {
            $this->gamestate->nextState('coreDeedPlaced');
            return;
        }

        $this->gamestate->setPlayersMultiactive($pendingPlayers, 'coreDeedPlaced', true);
    }

    /**
     * DRAW_PLAY_HANDS — DT2e setup step 5: shuffle each deck, draw five into Hand-{id}.
     */
    public function stDrawPlayHands(): void
    {
        $players = $this->loadPlayersBasicInfos();

        $this->notifyAllPlayers(
            'message',
            clienttranslate('Players shuffle their decks and draw play hands'),
            []
        );

        foreach (array_keys($players) as $playerId) {
            $playerId = (int) $playerId;
            $drawn = $this->drawPlayHand($playerId, 5);
            $handProps = [];
            foreach ($drawn as $card) {
                $handProps[] = $card->getHandPropertyArray($this, $playerId);
            }

            $deckCount = (int) $this->cards->countCardsInLocation($this->getPlayerDeckName($playerId));

            $this->notifyPlayer(
                $playerId,
                'playHand',
                clienttranslate('You draw your play hand'),
                [
                    'hand' => $handProps,
                    'deckCount' => $deckCount,
                ]
            );

            $this->notifyPlayerDeckCount($playerId);
        }

        $this->gamestate->nextState('');
    }

    /**
     * NEW_DAY — advance the day, set Phase to Gamblin', queue EventNewDay.
     */
    public function stNewDay(): void
    {
        $day = (int) $this->globals->get(Game::DAY, 0) + 1;
        $this->globals->set(Game::DAY, $day);
        $this->globals->set(Game::PHASE, Game::PHASE_GAMBLIN);

        $this->notifyAllPlayers(
            'newDay',
            clienttranslate('IT IS DAY ${day}: ${phase}'),
            [
                'i18n' => ['phase'],
                'day' => $day,
                'phase' => clienttranslate("Gamblin'"),
            ]
        );

        $this->world->queueEvent(EventFactory::createNewDayEvent($day));
        $this->gamestate->nextState('');
    }

    /**
     * GAMBLIN_PHASE_BEGIN — queue EventGamblinPhaseBegin before ante / Lowball.
     */
    public function stGamblinPhaseBegin(): void
    {
        $this->world->queueEvent(EventFactory::createGamblinPhaseBeginEvent());
        $this->gamestate->nextState('');
    }

    /**
     * GAMBLIN_PHASE_END — queue EventGamblinPhaseEnd after Lowball resolution reacts.
     */
    public function stGamblinPhaseEnd(): void
    {
        if ((int) $this->globals->get(Game::GAMBLIN_LOWBALL_PENDING, 0) === 1) {
            $this->settlePendingLowball();
        }
        $this->world->queueEvent(EventFactory::createGamblinPhaseEndEvent());
        $this->gamestate->nextState('');
    }

    /**
     * PRODUCTION_PHASE_BEGIN — set Phase, queue EventProductionPhaseBegin.
     */
    public function stProductionPhaseBegin(): void
    {
        $this->globals->set(Game::PHASE, Game::PHASE_PRODUCTION);

        $this->notifyAllPlayers(
            'phaseChange',
            clienttranslate('IT IS ${phase}'),
            [
                'i18n' => ['phase'],
                'phase' => clienttranslate('Production'),
            ]
        );

        $this->world->queueEvent(EventFactory::createProductionPhaseBeginEvent());
        $this->gamestate->nextState('');
    }

    /**
     * PRODUCTION_PHASE — collect Ghost Rock from outfit + controlled deeds in play.
     * DT2e: Dealer order; outfit production plus deeds you own and control.
     */
    public function stProductionPhase(): void
    {
        $players = $this->loadPlayersBasicInfos();

        foreach ($this->getPlayersInDealerOrder() as $playerId) {
            $playerId = (int) $playerId;
            $outfitCardId = (int) $this->getUniqueValueFromDB(
                "SELECT outfit_card_id FROM player WHERE player_id = {$playerId}"
            );
            if ($outfitCardId <= 0) {
                throw new SystemException("Player {$playerId} has no outfit_card_id during Production");
            }
            $outfit = $this->getCardObjectFromDb($outfitCardId);
            if (!$outfit instanceof Outfit) {
                throw new SystemException("Player {$playerId} outfit_card_id is not an Outfit");
            }

            $outfitAmount = $outfit->ModifiedProduction;
            $deedAmount = 0;
            $deedIds = [];
            $playerName = $players[$playerId]['player_name'];

            // WHY per-card logs: the player total does not show which outfit/deed
            // contributed, and ModifiedProduction can differ from printed Production.
            $this->notifyCardProduced($playerId, $playerName, $outfit, $outfitAmount);
            foreach ($this->getInPlayDeedsControlledByPlayer($playerId) as $deed) {
                $deedAmount += $deed->ModifiedProduction;
                $deedIds[] = $deed->Id;
                $this->notifyCardProduced(
                    $playerId,
                    $playerName,
                    $deed,
                    (int) $deed->ModifiedProduction
                );
            }
            $amount = $outfitAmount + $deedAmount;

            $row = $this->getObjectFromDB(
                "SELECT player_stash, player_bank_debt " .
                "FROM player WHERE player_id = {$playerId}"
            );
            $stash = (int) ($row['player_stash'] ?? 0) + $amount;
            $bankDebt = (int) ($row['player_bank_debt'] ?? 0);
            $this->DbQuery(
                "UPDATE player SET player_stash = {$stash} WHERE player_id = {$playerId}"
            );

            $this->notifyAllPlayers(
                'production',
                $bankDebt > 0
                    ? clienttranslate('${player_name} produces ${amount} Ghost Rock (Stash: ${stash}, debt: ${bank_debt})')
                    : clienttranslate('${player_name} produces ${amount} Ghost Rock (Stash: ${stash})'),
                [
                    'player_id' => $playerId,
                    'player_name' => $players[$playerId]['player_name'],
                    'amount' => $amount,
                    'outfit_amount' => $outfitAmount,
                    'deed_amount' => $deedAmount,
                    'deed_ids' => $deedIds,
                    'outfit_id' => $outfit->Id,
                    'stash' => $stash,
                    'bank_debt' => $bankDebt,
                ]
            );
        }

        $this->gamestate->nextState('');
    }

    /**
     * Log one producing card's Ghost Rock. Skip zero — several deeds print Production 0.
     */
    private function notifyCardProduced(
        int $playerId,
        string $playerName,
        Card $card,
        int $amount
    ): void {
        if ($amount === 0) {
            return;
        }

        $this->notifyAllPlayers(
            'message',
            clienttranslate('${player_name} produces ${amount} Ghost Rock from ${card_inject_code}'),
            [
                'player_id' => $playerId,
                'player_name' => $playerName,
                'amount' => $amount,
                'card_id' => $card->Id,
                'card_inject_code' => $card->getInjectCode(),
            ]
        );
    }

    /**
     * PRODUCTION_PHASE_END — queue EventProductionPhaseEnd after collecting Ghost Rock.
     */
    public function stProductionPhaseEnd(): void
    {
        $this->world->queueEvent(EventFactory::createProductionPhaseEndEvent());
        $this->gamestate->nextState('');
    }

    /**
     * UPKEEP_PHASE_BEGIN — set Phase, queue EventUpkeepPhaseBegin.
     */
    public function stUpkeepPhaseBegin(): void
    {
        $this->globals->set(Game::PHASE, Game::PHASE_UPKEEP);

        $this->notifyAllPlayers(
            'phaseChange',
            clienttranslate('IT IS ${phase}'),
            [
                'i18n' => ['phase'],
                'phase' => clienttranslate('Upkeep'),
            ]
        );

        $this->world->queueEvent(EventFactory::createUpkeepPhaseBeginEvent());
        $this->gamestate->nextState('');
    }

    /**
     * UPKEEP_REPAY_BANK — pay back ante borrowed from the bank (Dealer order).
     * Runs before discard / Dude upkeep so the log and panel update first.
     */
    public function stUpkeepRepayBank(): void
    {
        $players = $this->loadPlayersBasicInfos();

        foreach ($this->getPlayersInDealerOrder() as $playerId) {
            $playerId = (int) $playerId;
            $row = $this->getObjectFromDB(
                "SELECT player_stash, player_bank_debt " .
                "FROM player WHERE player_id = {$playerId}"
            );
            $stash = (int) ($row['player_stash'] ?? 0);
            $bankDebt = (int) ($row['player_bank_debt'] ?? 0);
            if ($bankDebt <= 0) {
                continue;
            }

            $repay = min($bankDebt, $stash);
            if ($repay <= 0) {
                continue;
            }

            $stash -= $repay;
            $bankDebt -= $repay;
            $this->DbQuery(
                "UPDATE player SET player_stash = {$stash}, " .
                "player_bank_debt = {$bankDebt} WHERE player_id = {$playerId}"
            );
            $this->notifyAllPlayers(
                'bankDebtRepay',
                clienttranslate('${player_name} repays ${amount} Ghost Rock to the bank (debt: ${bank_debt}, Stash: ${stash})'),
                [
                    'player_id' => $playerId,
                    'player_name' => $players[$playerId]['player_name'],
                    'amount' => $repay,
                    'stash' => $stash,
                    'bank_debt' => $bankDebt,
                ]
            );
        }

        $this->gamestate->nextState('');
    }

    /**
     * UPKEEP_CHECK — Dealer-order affordability pass (after bank repayment).
     * If Stash cannot cover ModifiedUpkeep, open discard UI. Otherwise pay.
     */
    public function stUpkeepCheck(): void
    {
        $order = $this->getPlayersInDealerOrder();
        $resumeId = (int) $this->globals->get(Game::UPKEEP_CHECK_PLAYER, 0);
        $started = $resumeId === 0;

        foreach ($order as $playerId) {
            $playerId = (int) $playerId;
            if (!$started) {
                if ($playerId !== $resumeId) {
                    continue;
                }
                $started = true;
            }

            $totalUpkeep = $this->getTotalModifiedUpkeepForPlayer($playerId);
            $row = $this->getObjectFromDB(
                "SELECT player_stash, player_bank_debt " .
                "FROM player WHERE player_id = {$playerId}"
            );
            $stash = (int) ($row['player_stash'] ?? 0);
            $bankDebt = (int) ($row['player_bank_debt'] ?? 0);
            // WHY: DT2e — unresolved bank debt blocks paying Dude upkeep.
            $stashForDudes = $bankDebt > 0 ? 0 : $stash;

            if ($totalUpkeep > $stashForDudes) {
                $players = $this->loadPlayersBasicInfos();
                $this->notifyAllPlayers(
                    'message',
                    $bankDebt > 0
                        ? clienttranslate('${player_name} must discard Dudes to afford upkeep (Stash: ${stash}, Debt: ${bank_debt}, Upkeep: ${upkeep})')
                        : clienttranslate('${player_name} must discard Dudes to afford upkeep (Stash: ${stash}, Upkeep: ${upkeep})'),
                    [
                        'player_id' => $playerId,
                        'player_name' => $players[$playerId]['player_name'],
                        'stash' => $stash,
                        'bank_debt' => $bankDebt,
                        'upkeep' => $totalUpkeep,
                    ]
                );
                $this->globals->set(Game::UPKEEP_CHECK_PLAYER, $playerId);
                $this->gamestate->changeActivePlayer($playerId);
                // WHY: Forced upkeep discard is a major decision window — bank thinking time.
                $this->giveExtraTime($playerId);
                $this->gamestate->nextState('discard');
                return;
            }
        }

        $this->globals->set(Game::UPKEEP_CHECK_PLAYER, 0);
        $this->gamestate->nextState('pay');
    }

    /**
     * UPKEEP_PHASE — pay payable upkeep for each in-play Dude (Dealer order).
     * Other-faction Dudes add ModifiedInfluence. Skips players who still owe the bank.
     */
    public function stUpkeepPhase(): void
    {
        $players = $this->loadPlayersBasicInfos();

        foreach ($this->getPlayersInDealerOrder() as $playerId) {
            $playerId = (int) $playerId;
            $row = $this->getObjectFromDB(
                "SELECT player_stash, player_bank_debt " .
                "FROM player WHERE player_id = {$playerId}"
            );
            $stash = (int) ($row['player_stash'] ?? 0);
            $bankDebt = (int) ($row['player_bank_debt'] ?? 0);

            // WHY: DT2e — unresolved bank debt blocks paying any other upkeep.
            if ($bankDebt > 0) {
                continue;
            }

            foreach ($this->getInPlayDudesForPlayer($playerId) as $dude) {
                $baseUpkeep = $dude->ModifiedUpkeep;
                $factionSurcharge = $this->getOtherFactionUpkeepSurcharge($dude, $playerId);
                $amount = $baseUpkeep + $factionSurcharge;
                if ($amount <= 0) {
                    continue;
                }
                $stash -= $amount;
                $this->DbQuery(
                    "UPDATE player SET player_stash = {$stash} WHERE player_id = {$playerId}"
                );

                // WHY: DT2e — other-faction upkeep + influence must be visible in the log.
                $message = $factionSurcharge > 0
                    ? clienttranslate('${player_name} pays ${amount} Ghost Rock upkeep for ${card_inject_code} (${base_upkeep} + ${faction_surcharge} influence for other faction, Stash: ${stash})')
                    : clienttranslate('${player_name} pays ${amount} Ghost Rock upkeep for ${card_inject_code} (Stash: ${stash})');

                $this->notifyAllPlayers(
                    'upkeep',
                    $message,
                    [
                        'player_id' => $playerId,
                        'player_name' => $players[$playerId]['player_name'],
                        'amount' => $amount,
                        'base_upkeep' => $baseUpkeep,
                        'faction_surcharge' => $factionSurcharge,
                        'card_id' => $dude->Id,
                        'card_inject_code' => $dude->getInjectCode(),
                        'stash' => $stash,
                        'bank_debt' => $bankDebt,
                    ]
                );
            }
        }

        $this->gamestate->nextState('');
    }

    /**
     * UPKEEP_PHASE_END — queue EventUpkeepPhaseEnd after paying Dude upkeep.
     */
    public function stUpkeepPhaseEnd(): void
    {
        $this->world->queueEvent(EventFactory::createUpkeepPhaseEndEvent());
        $this->gamestate->nextState('');
    }

    /**
     * HIGH_NOON_BEGIN — set Phase, make Dealer active, queue EventHighNoonBegin.
     */
    public function stHighNoonBegin(): void
    {
        $this->globals->set(Game::PHASE, Game::PHASE_HIGH_NOON);
        $this->globals->set(Game::PASS_COUNT, 0);
        // WHY: DT2e 4.3 — "a goods can't be moved ... more than once in a turn."
        $this->globals->set(Game::TRADED_GOODS_THIS_TURN, '[]');
        $this->globals->set(Game::TRADE_DUDE_A_ID, 0);
        $this->globals->set(Game::TRADE_LOCATION, '');
        $this->globals->set(Game::TRADE_MOVES_THIS_PLAY, 0);

        $this->notifyAllPlayers(
            'phaseChange',
            clienttranslate('IT IS ${phase}'),
            [
                'i18n' => ['phase'],
                'phase' => clienttranslate('High Noon'),
            ]
        );

        $dealerId = (int) $this->globals->get(Game::DEALER, 0);
        if ($dealerId <= 0) {
            throw new SystemException('No Dealer set at High Noon begin');
        }
        $this->gamestate->changeActivePlayer($dealerId);
        // WHY: First Noon actor needs clock for the phase's opening decision window.
        $this->giveExtraTime($dealerId);

        $this->world->queueEvent(EventFactory::createHighNoonBeginEvent());
        $this->gamestate->nextState('');
    }

    /**
     * HIGH_NOON_END — queue EventHighNoonEnd after sequential passes, before Sundown.
     */
    public function stHighNoonEnd(): void
    {
        $this->world->queueEvent(EventFactory::createHighNoonEndEvent());
        $this->gamestate->nextState('');
    }

    /**
     * SUNDOWN_BEGIN — set Phase, queue EventSundownBegin ("during sundown" traits).
     */
    public function stSundownBegin(): void
    {
        $this->globals->set(Game::PHASE, Game::PHASE_SUNDOWN);
        $this->globals->set(Game::PASS_COUNT, 0);

        $this->notifyAllPlayers(
            'phaseChange',
            clienttranslate('IT IS ${phase}'),
            [
                'i18n' => ['phase'],
                'phase' => clienttranslate('Sundown'),
            ]
        );

        $this->world->queueEvent(EventFactory::createSundownBeginEvent());
        $this->gamestate->nextState('');
    }

    /**
     * SUNDOWN — DT2e §5 victory check after "during sundown" events drain.
     * Winner → END_GAME; otherwise → SUNDOWN_END.
     */
    public function stSundown(): void
    {
        $winnerId = $this->resolveSundownWinner();
        if ($winnerId !== null) {
            $this->finishGameWithWinner($winnerId);
            $this->gamestate->nextState('endOfGame');
            return;
        }

        $this->notifyAllPlayers(
            'message',
            clienttranslate('Nobody controls the town yet. Sundown continues.'),
            []
        );
        $this->gamestate->nextState('continue');
    }

    /**
     * SUNDOWN_END — queue EventSundownEnd ("after sundown" traits/abilities).
     */
    public function stSundownEnd(): void
    {
        $this->world->queueEvent(EventFactory::createSundownEndEvent());
        $this->gamestate->nextState('');
    }

    /**
     * DT2e victory at Sundown.
     *
     * 2-player: more control than the opponent's influence wins; if both qualify,
     * most control wins; equal control → no winner.
     * Multiplayer: score 1 Victory Point per opponent whose influence you beat;
     * win at VP ≥ opponents. Multi-winner tie-break: most total VP, then most VP
     * this turn; still tied → no winner (day continues).
     */
    protected function resolveSundownWinner(): ?int
    {
        $players = $this->loadPlayersBasicInfos();
        $playerIds = array_map('intval', array_keys($players));
        $playerCount = count($playerIds);
        if ($playerCount < 2) {
            return null;
        }

        $control = [];
        $influence = [];
        foreach ($playerIds as $playerId) {
            $control[$playerId] = $this->getTotalControlForPlayer($playerId);
            $influence[$playerId] = $this->getTotalInfluenceForPlayer($playerId);
        }

        $this->notifyAllPlayers(
            'sundownCheck',
            clienttranslate('Victory check: control versus influence'),
            [
                'control' => $control,
                'influence' => $influence,
            ]
        );

        if ($playerCount === 2) {
            return $this->resolveTwoPlayerSundownWinner($playerIds, $control, $influence);
        }

        return $this->resolveMultiplayerSundownWinner($playerIds, $control, $influence);
    }

    /**
     * @param list<int> $playerIds
     * @param array<int, int> $control
     * @param array<int, int> $influence
     */
    protected function resolveTwoPlayerSundownWinner(
        array $playerIds,
        array $control,
        array $influence
    ): ?int {
        [$a, $b] = $playerIds;
        $aBeatsB = $control[$a] > $influence[$b];
        $bBeatsA = $control[$b] > $influence[$a];

        if ($aBeatsB && !$bBeatsA) {
            return $a;
        }
        if ($bBeatsA && !$aBeatsB) {
            return $b;
        }
        if ($aBeatsB && $bBeatsA) {
            if ($control[$a] > $control[$b]) {
                return $a;
            }
            if ($control[$b] > $control[$a]) {
                return $b;
            }
            // WHY: DT2e — equal control when both beat influence → nobody wins.
            return null;
        }

        return null;
    }

    /**
     * @param list<int> $playerIds
     * @param array<int, int> $control
     * @param array<int, int> $influence
     */
    protected function resolveMultiplayerSundownWinner(
        array $playerIds,
        array $control,
        array $influence
    ): ?int {
        $opponentsNeeded = count($playerIds) - 1;
        $gainedThisTurn = [];

        foreach ($playerIds as $playerId) {
            $gained = 0;
            foreach ($playerIds as $opponentId) {
                if ($opponentId === $playerId) {
                    continue;
                }
                if ($control[$playerId] > $influence[$opponentId]) {
                    ++$gained;
                }
            }
            $gainedThisTurn[$playerId] = $gained;
            if ($gained > 0) {
                $total = $this->getPlayerVictoryPoints($playerId) + $gained;
                $this->setPlayerVictoryPoints($playerId, $total);
                $this->notifyAllPlayers(
                    'victoryPoints',
                    clienttranslate('${player_name} scores ${gained} Victory Point(s) (now ${total})'),
                    [
                        'player_id' => $playerId,
                        'player_name' => $this->getPlayerNameById($playerId),
                        'gained' => $gained,
                        'total' => $total,
                    ]
                );
            }
        }

        $candidates = [];
        foreach ($playerIds as $playerId) {
            if ($this->getPlayerVictoryPoints($playerId) >= $opponentsNeeded) {
                $candidates[] = $playerId;
            }
        }

        if ($candidates === []) {
            return null;
        }
        if (count($candidates) === 1) {
            return $candidates[0];
        }

        $bestTotal = -1;
        $byTotal = [];
        foreach ($candidates as $playerId) {
            $total = $this->getPlayerVictoryPoints($playerId);
            if ($total > $bestTotal) {
                $bestTotal = $total;
                $byTotal = [$playerId];
            } elseif ($total === $bestTotal) {
                $byTotal[] = $playerId;
            }
        }
        if (count($byTotal) === 1) {
            return $byTotal[0];
        }

        $bestGained = -1;
        $byGained = [];
        foreach ($byTotal as $playerId) {
            $gained = $gainedThisTurn[$playerId] ?? 0;
            if ($gained > $bestGained) {
                $bestGained = $gained;
                $byGained = [$playerId];
            } elseif ($gained === $bestGained) {
                $byGained[] = $playerId;
            }
        }
        if (count($byGained) === 1) {
            return $byGained[0];
        }

        // WHY: DT2e multiplayer — unresolved VP ties continue into another day.
        return null;
    }

    protected function getPlayerVictoryPoints(int $playerId): int
    {
        return (int) $this->bga->playerScore->get($playerId);
    }

    protected function setPlayerVictoryPoints(int $playerId, int $points): void
    {
        $this->bga->playerScore->set($playerId, $points);
    }

    /**
     * BGA end ranking: 2p → winner 1 / others 0; multiplayer keeps Victory Point totals.
     */
    protected function finishGameWithWinner(int $winnerId): void
    {
        $players = $this->loadPlayersBasicInfos();
        if (count($players) === 2) {
            foreach (array_keys($players) as $playerId) {
                $playerId = (int) $playerId;
                $this->bga->playerScore->set($playerId, $playerId === $winnerId ? 1 : 0);
            }
        }

        $this->notifyAllPlayers(
            'victory',
            clienttranslate('${player_name} controls the town and wins!'),
            [
                'player_id' => $winnerId,
                'player_name' => $this->getPlayerNameById($winnerId),
            ]
        );
    }

    /**
     * Sum of payable upkeep for in-play Dudes (includes other-faction influence).
     */
    protected function getTotalModifiedUpkeepForPlayer(int $playerId): int
    {
        $total = 0;
        foreach ($this->getInPlayDudesForPlayer($playerId) as $dude) {
            $total += $this->getPayableUpkeepForDude($dude, $playerId);
        }

        return $total;
    }

    /**
     * Player influence total for the panel / Sundown checks: sum of ModifiedInfluence
     * on Dudes they control in play.
     */
    public function getTotalInfluenceForPlayer(int $playerId): int
    {
        $total = 0;
        foreach ($this->getInPlayDudesForPlayer($playerId) as $dude) {
            $total += $dude->ModifiedInfluence;
        }

        return $total;
    }

    /**
     * Player control total for the panel / Sundown checks: sum of ModifiedControl
     * on Deeds and Dudes they control in play (ownership not required).
     */
    public function getTotalControlForPlayer(int $playerId): int
    {
        $total = 0;
        foreach ($this->getInPlayDeedsForPlayer($playerId) as $deed) {
            $total += $deed->ModifiedControl;
        }
        foreach ($this->getInPlayDudesForPlayer($playerId) as $dude) {
            $total += $dude->ModifiedControl;
        }

        return $total;
    }

    /**
     * In-play Dudes controlled by a player (any home, deed seat, or Town Square).
     *
     * @return list<Dude>
     */
    public function getInPlayDudesForPlayer(int $playerId): array
    {
        $dudes = [];
        foreach ($this->getAllInPlayDudes() as $dude) {
            if ((int) $dude->ControllerId !== $playerId) {
                continue;
            }
            $dudes[] = $dude;
        }

        return $dudes;
    }

    /**
     * In-play Deeds controlled by a player (any street / Out of Town).
     * Control points use controller only — ownership is not required.
     *
     * @return list<Deed>
     */
    protected function getInPlayDeedsForPlayer(int $playerId): array
    {
        $locations = [];
        foreach (array_keys($this->loadPlayersBasicInfos()) as $pid) {
            $pid = (int) $pid;
            $locations[] = $this->getPlayerStreetLeftName($pid);
            $locations[] = $this->getPlayerStreetRightName($pid);
            $locations[] = $this->getPlayerOutOfTownName($pid);
        }

        $deeds = [];
        foreach ($locations as $location) {
            foreach ($this->cards->getCardsInLocation($location) as $row) {
                $card = $this->getCardObjectFromDb((int) $row['id']);
                if (!$card instanceof Deed) {
                    continue;
                }
                if ((int) $card->ControllerId !== $playerId) {
                    continue;
                }
                $deeds[] = $card;
            }
        }

        return $deeds;
    }

    /**
     * In-play Deeds a player owns and controls (any street / Out of Town).
     * DT2e Production: deeds you own and control.
     *
     * @return list<Deed>
     */
    protected function getInPlayDeedsControlledByPlayer(int $playerId): array
    {
        $deeds = [];
        foreach ($this->getInPlayDeedsForPlayer($playerId) as $deed) {
            // WHY: DT2e — production from deeds you own and control.
            if ((int) $deed->OwnerId !== $playerId) {
                continue;
            }
            $deeds[] = $deed;
        }

        return $deeds;
    }

    /**
     * Player ids starting with the Dealer, then clockwise (player_no order).
     *
     * @return list<int>
     */
    protected function getPlayersInDealerOrder(): array
    {
        $players = $this->loadPlayersBasicInfos();
        $count = count($players);
        if ($count === 0) {
            return [];
        }

        $dealerId = (int) $this->globals->get(Game::DEALER, 0);
        if ($dealerId <= 0 || !isset($players[$dealerId])) {
            return array_map('intval', array_keys($players));
        }

        $order = [];
        $current = $dealerId;
        do {
            $order[] = $current;
            $current = (int) $this->getPlayerAfter($current);
        } while ($current !== $dealerId && count($order) < $count);

        return $order;
    }

    /**
     * GAMBLIN — each player antes 1 Ghost Rock into the pot, then draws a
     * five-card Lowball hand kept separate from their play hand.
     */
    public function stGamblin(): void
    {
        $players = $this->loadPlayersBasicInfos();
        $this->globals->set(Game::ANTE, 0);

        foreach ($players as $playerId => $player) {
            $playerId = (int) $playerId;
            $row = $this->getObjectFromDB(
                "SELECT player_stash, player_bank_debt " .
                "FROM player WHERE player_id = {$playerId}"
            );
            $stash = (int) ($row['player_stash'] ?? 0);
            $bankDebt = (int) ($row['player_bank_debt'] ?? 0);
            $borrowed = false;

            // WHY: DT2e — broke players borrow ante from the bank and repay in Upkeep.
            if ($stash >= 1) {
                $stash -= 1;
            } else {
                $stash = 0;
                $bankDebt += 1;
                $borrowed = true;
            }

            $this->DbQuery(
                "UPDATE player SET player_stash = {$stash}, " .
                "player_bank_debt = {$bankDebt} WHERE player_id = {$playerId}"
            );

            $ante = (int) $this->globals->get(Game::ANTE, 0) + 1;
            $this->globals->set(Game::ANTE, $ante);

            $this->notifyAllPlayers(
                'ante',
                $borrowed
                    ? clienttranslate('${player_name} borrows 1 Ghost Rock from the bank to ante (pot: ${ante}, debt: ${bank_debt})')
                    : clienttranslate('${player_name} antes 1 Ghost Rock (pot: ${ante})'),
                [
                    'player_id' => $playerId,
                    'player_name' => $player['player_name'],
                    'stash' => $stash,
                    'bank_debt' => $bankDebt,
                    'borrowed' => $borrowed,
                    'ante' => $ante,
                ]
            );
        }

        foreach (array_keys($players) as $playerId) {
            $playerId = (int) $playerId;
            $drawn = $this->drawGamblingHand($playerId, 5);
            $handProps = [];
            foreach ($drawn as $card) {
                $handProps[] = $card->getPropertyArray($this);
            }

            $deckCount = (int) $this->cards->countCardsInLocation($this->getPlayerDeckName($playerId));

            $this->notifyPlayer(
                $playerId,
                'gamblingHand',
                clienttranslate('You draw a Lowball hand'),
                [
                    'hand' => $handProps,
                    'deckCount' => $deckCount,
                ]
            );

            $this->notifyPlayerDeckCount($playerId);
        }

        $this->gamestate->setAllPlayersMultiactive();
    }

    /**
     * GAMBLIN_RESOLUTION — reveal Lowball hands, compare via Tied Hand Ranks
     * (lowest wins), redraw identical winning hands, then set the Dealer.
     */
    public function stGamblinResolution(): void
    {
        $players = $this->loadPlayersBasicInfos();
        $allPlayerIds = array_map('intval', array_keys($players));
        $redrawIds = [];
        $this->globals->set(Game::GAMBLIN_LOWBALL_PENDING, 0);
        $this->clearDrawHandsConsideredLegal();

        for ($attempt = 1; $attempt <= 20; $attempt++) {
            if ($redrawIds !== []) {
                foreach ($redrawIds as $playerId) {
                    $this->discardGamblingHand($playerId);
                    $drawn = $this->drawGamblingHand($playerId, 5);
                    $handProps = [];
                    foreach ($drawn as $card) {
                        $handProps[] = $card->getPropertyArray($this);
                    }
                    $this->notifyPlayer(
                        $playerId,
                        'gamblingHand',
                        clienttranslate('Identical Lowball hands — you draw a new hand'),
                        [
                            'hand' => $handProps,
                            'deckCount' => (int) $this->cards->countCardsInLocation(
                                $this->getPlayerDeckName($playerId)
                            ),
                        ]
                    );
                    $this->notifyPlayerDeckCount($playerId);
                }
            }

            $evaluated = [];
            foreach ($allPlayerIds as $playerId) {
                // Re-announce only freshly drawn hands after a tie redraw.
                if ($attempt > 1 && !in_array($playerId, $redrawIds, true)) {
                    $cards = [];
                    foreach ($this->cards->getCardsInLocation($this->getPlayerGamblingHandName($playerId)) as $row) {
                        $cards[] = $this->getCardObjectFromDb((int) $row['id']);
                    }
                    $hand = PokerHand::fromCards($cards, true);
                    // WHY: Honor Studio force-cheatin' / force-legal during Lowball.
                    // fromCards (not evaluateGamblingHand) so a short deck still ranks.
                    $hand = $this->applyDebugGamblingHandOverrides($playerId, $hand);
                    $evaluated[$playerId] = $hand;
                    continue;
                }

                $cards = [];
                foreach ($this->cards->getCardsInLocation($this->getPlayerGamblingHandName($playerId)) as $row) {
                    $cards[] = $this->getCardObjectFromDb((int) $row['id']);
                }
                $hand = PokerHand::fromCards($cards, true);
                $hand = $this->applyDebugGamblingHandOverrides($playerId, $hand);
                $evaluated[$playerId] = $hand;

                $handProps = [];
                foreach ($cards as $card) {
                    $handProps[] = $card->getPropertyArray($this);
                }

                $cheatin = $hand->isCheatin();
                $this->notifyAllPlayers(
                    'lowballHandReveal',
                    $cheatin
                        ? clienttranslate('${player_name} reveals ${cards} (${hand_rank}) — Cheatin\'!')
                        : clienttranslate('${player_name} reveals ${cards} (${hand_rank})'),
                    [
                        'i18n' => ['hand_rank'],
                        'player_id' => $playerId,
                        'player_name' => $players[$playerId]['player_name'],
                        'cards' => $hand->formatCards(),
                        'hand_rank' => $hand->rankLabel(),
                        'handRank' => $hand->handRank,
                        'cheatin' => $cheatin,
                        'hand' => $handProps,
                    ]
                );
            }

            $lowestIds = $this->lowestLowballPlayerIds($evaluated);
            if (count($lowestIds) === 1) {
                $this->finishGamblinResolution($lowestIds[0], $players, $evaluated);
                return;
            }

            $this->notifyAllPlayers(
                'lowballTie',
                clienttranslate('Identical Lowball hands — drawing again'),
                []
            );
            $redrawIds = $lowestIds;
        }

        // WHY: DT2e — if redraws can never break a Lowball identity tie, choose randomly.
        $winnerId = $redrawIds[bga_rand(0, count($redrawIds) - 1)];
        $this->finishGamblinResolution($winnerId, $players, $evaluated);
    }

    /**
     * Queue EventCheatinHand for each cheatin' reveal (Dealer order). With no cheatin'
     * hand, settle Lowball now; otherwise hold the hands until GAMBLIN_PHASE_END.
     *
     * @param array<int, array<string, mixed>> $players
     * @param array<int, PokerHand> $evaluated
     */
    private function finishGamblinResolution(int $dealerId, array $players, array $evaluated): void
    {
        // WHY: Gamblin' cheatin' traits start with the previous turn's Dealer.
        $this->globals->set(
            Game::GAMBLIN_TRAIT_DEALER,
            (int) $this->globals->get(Game::DEALER, 0)
        );

        $legalPlayers = [];
        foreach ($evaluated as $playerId => $hand) {
            if (!$hand->isCheatin()) {
                $legalPlayers[] = (int) $playerId;
            }
        }
        $this->globals->set(Game::GAMBLIN_HAND_LEGAL, json_encode(array_values($legalPlayers)));
        $this->globals->set(Game::CHEATIN_REVEAL_TRAIT_CONTEXT, 'gamblin');
        $this->clearCheatinRevealTraitQueue();

        // WHY: DT2e Cheatin' While Gamblin' — traits / Cheatin' Resolutions fire per
        // revealed cheatin' hand, starting with the previous Dealer and going clockwise.
        $cheatinPlayers = [];
        foreach ($this->getPlayersInDealerOrder() as $playerId) {
            $hand = $evaluated[$playerId] ?? null;
            if ($hand === null || !$hand->isCheatin()) {
                continue;
            }
            $cheatinPlayers[] = (int) $playerId;
            $this->world->queueEvent(
                EventFactory::createCheatinHandEvent($playerId, $hand->handRank)
            );
        }
        $this->globals->set(Game::GAMBLIN_CHEATIN_PLAYERS, json_encode($cheatinPlayers));
        $this->clearShootoutCheatinResolutions();

        if ($cheatinPlayers !== []) {
            // WHY hold: Cheatin' Resolutions such as Quickdraw Handgun _24165 change the
            // draw hands, so the Lowball winner can only be chosen after that window.
            $this->globals->set(Game::GAMBLIN_LOWBALL_PENDING, 1);
            $this->gamestate->nextState('');
            return;
        }

        $this->settleLowball($dealerId, $players, $evaluated);
        $this->gamestate->nextState('');
    }

    /**
     * Choose the Lowball winner from the hands left after Cheatin' Resolutions.
     */
    private function settlePendingLowball(): void
    {
        $this->globals->set(Game::GAMBLIN_LOWBALL_PENDING, 0);
        $players = $this->loadPlayersBasicInfos();
        $allPlayerIds = array_map('intval', array_keys($players));
        $redrawIds = [];
        $evaluated = [];

        for ($attempt = 1; $attempt <= 20; $attempt++) {
            foreach ($redrawIds as $playerId) {
                $this->discardGamblingHand($playerId);
                $drawn = $this->drawGamblingHand($playerId, 5);
                $this->notifyPlayer(
                    $playerId,
                    'gamblingHand',
                    clienttranslate('Identical Lowball hands — you draw a new hand'),
                    [
                        'hand' => array_map(fn($card): array => $card->getPropertyArray($this), $drawn),
                        'deckCount' => (int) $this->cards->countCardsInLocation(
                            $this->getPlayerDeckName($playerId)
                        ),
                    ]
                );
                $this->notifyPlayerDeckCount($playerId);
            }

            foreach ($allPlayerIds as $playerId) {
                $cards = $this->getGamblingHandCards($playerId);
                $hand = $this->applyDrawHandLegalityOverrides($playerId, PokerHand::fromCards($cards, true));
                $evaluated[$playerId] = $hand;
                if (!in_array($playerId, $redrawIds, true)) {
                    continue;
                }
                $cheatin = $hand->isCheatin();
                $this->notifyAllPlayers(
                    'lowballHandReveal',
                    $cheatin
                        ? clienttranslate('${player_name} reveals ${cards} (${hand_rank}) — Cheatin\'!')
                        : clienttranslate('${player_name} reveals ${cards} (${hand_rank})'),
                    [
                        'i18n' => ['hand_rank'],
                        'player_id' => $playerId,
                        'player_name' => $players[$playerId]['player_name'],
                        'cards' => $hand->formatCards(),
                        'hand_rank' => $hand->rankLabel(),
                        'handRank' => $hand->handRank,
                        'cheatin' => $cheatin,
                        'hand' => array_map(fn($card): array => $card->getPropertyArray($this), $cards),
                    ]
                );
            }

            $lowestIds = $this->lowestLowballPlayerIds($evaluated);
            if (count($lowestIds) === 1) {
                $this->settleLowball($lowestIds[0], $players, $evaluated);
                return;
            }

            $this->notifyAllPlayers(
                'lowballTie',
                clienttranslate('Identical Lowball hands — drawing again'),
                []
            );
            $redrawIds = $lowestIds;
        }

        $winnerId = $redrawIds[bga_rand(0, count($redrawIds) - 1)];
        $this->settleLowball($winnerId, $players, $evaluated);
    }

    /**
     * Set Dealer, discard Lowball hands, and queue EventGamblinResolution.
     *
     * @param array<int, array<string, mixed>> $players
     * @param array<int, PokerHand> $evaluated
     */
    private function settleLowball(int $dealerId, array $players, array $evaluated): void
    {
        $this->notifyLowballTiebreakerIfNeeded($dealerId, $players, $evaluated);
        $this->setDealerFromLowball($dealerId, $players);

        $handRanks = [];
        foreach ($evaluated as $playerId => $hand) {
            $handRanks[(int) $playerId] = $hand->handRank;
        }

        // WHY: DT2e — once Lowball is decided, everyone discards their draw hands.
        $discards = [];
        foreach (array_keys($players) as $playerId) {
            $playerId = (int) $playerId;
            $this->discardGamblingHand($playerId);
        }
        // WHY second pass: exchanged cards land in their owner's discard pile.
        foreach (array_keys($players) as $playerId) {
            $playerId = (int) $playerId;
            $discards[$playerId] = $this->getCardPropertiesInPlayerDiscard($playerId);
        }
        $this->notifyAllPlayers(
            'gamblingHandsDiscarded',
            // WHY silent: discardGamblingHand already logged each player's discarded cards.
            '',
            [
                'discards' => $discards,
            ]
        );

        $this->world->queueEvent(
            EventFactory::createGamblinResolutionEvent($dealerId, $handRanks)
        );
    }

    /**
     * After Gamblin' cheatin' traits drain, open the Cheatin' Resolution window
     * only if at least one player revealed a cheatin' hand.
     */
    public function stGamblinCheatinResolutionCheck(): void
    {
        $cheatinPlayers = $this->getJsonIntList(Game::GAMBLIN_CHEATIN_PLAYERS);
        if (empty($cheatinPlayers)) {
            $this->gamestate->nextState('done');
            return;
        }

        $dealerId = (int) $this->globals->get(Game::DEALER, 0);
        if ($dealerId > 0) {
            $this->gamestate->changeActivePlayer($dealerId);
        }
        $this->globals->set(Game::GAMBLIN_CHEATIN_RESOLUTION_PASS_COUNT, 0);
        $this->gamestate->nextState('play');
    }

    /**
     * Game-state gate before GAMBLIN_CHEATIN_RESOLUTION: auto-pass any active player
     * who has no available Gamblin' Cheatin' Resolution plays. Runs in a type="game"
     * state so activeNextPlayer() settles before BGA sends the activeplayer state
     * change to clients.
     */
    public function stGamblinCheatinResolutionNext(): void
    {
        $playerCount = count($this->loadPlayersBasicInfos());
        if ($playerCount <= 0) {
            $this->gamestate->nextState('done');
            return;
        }

        while (true) {
            $activeId = (int) $this->getActivePlayerId();
            if (!empty($this->getAvailableGamblinCheatinResolutionActionsForPlayer($activeId))) {
                $this->gamestate->nextState('play');
                return;
            }

            $passCount = (int) $this->globals->get(Game::GAMBLIN_CHEATIN_RESOLUTION_PASS_COUNT, 0) + 1;
            $this->globals->set(Game::GAMBLIN_CHEATIN_RESOLUTION_PASS_COUNT, $passCount);
            if ($passCount >= $playerCount) {
                $this->gamestate->nextState('done');
                return;
            }

            $this->activeNextPlayer();
        }
    }

    /**
     * Pass during the Gamblin' Cheatin' Resolution window.
     */
    public function actGamblinCheatinResolutionPass(): void
    {
        $this->checkAction('actGamblinCheatinResolutionPass');

        $playerId = (int) $this->getActivePlayerId();
        if ((int) $this->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $this->notifyAllPlayers(
            'message',
            clienttranslate('${player_name} passes on Cheatin\' Resolution'),
            [
                'player_id' => $playerId,
                'player_name' => $this->getActivePlayerName(),
            ]
        );

        $passCount = (int) $this->globals->get(Game::GAMBLIN_CHEATIN_RESOLUTION_PASS_COUNT, 0) + 1;
        $this->globals->set(Game::GAMBLIN_CHEATIN_RESOLUTION_PASS_COUNT, $passCount);
        $playerCount = count($this->loadPlayersBasicInfos());
        if ($passCount >= $playerCount) {
            $this->gamestate->nextState('done');
            return;
        }

        $this->giveExtraTime($playerId);
        $this->activeNextPlayer();
        $this->gamestate->nextState('next');
    }

    /**
     * Choose a Cheatin' Resolution ability during Gamblin'.
     */
    public function actGamblinCheatinResolutionChosen(string $actionId): void
    {
        $this->checkAction('actGamblinCheatinResolutionChosen');

        $playerId = (int) $this->getActivePlayerId();
        if ((int) $this->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $actionId = trim($actionId);
        if ($actionId === '') {
            throw new UserException(clienttranslate('Choose a Cheatin\' Resolution'));
        }

        $action = $this->findAvailableGamblinCheatinResolutionActionById($playerId, $actionId);
        if ($action === null) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $this->globals->set(Game::CHOSEN_ACTION, $action->Id);
        $this->transitionToChosenResolutionAction($action, 'gamblin');
    }

    /**
     * After a Gamblin' Cheatin' Resolution resolves: reset pass streak and advance.
     */
    public function advanceGamblinCheatinResolutionAfterPlay(): void
    {
        $this->giveExtraTime((int) $this->getActivePlayerId());
        $this->globals->set(Game::GAMBLIN_CHEATIN_RESOLUTION_PASS_COUNT, 0);
        $this->activeNextPlayer();
        $this->gamestate->nextState('next_gamblin');
    }

    /**
     * @param array<int, PokerHand> $evaluated
     * @return list<int>
     */
    private function lowestLowballPlayerIds(array $evaluated): array
    {
        $bestIds = [];
        $bestHand = null;
        foreach ($evaluated as $playerId => $hand) {
            if ($bestHand === null) {
                $bestHand = $hand;
                $bestIds = [$playerId];
                continue;
            }

            // Lowball: lower poker strength wins. compareTo > 0 means current is stronger.
            $cmp = $hand->compareTo($bestHand);
            if ($cmp < 0) {
                $bestHand = $hand;
                $bestIds = [$playerId];
            } elseif ($cmp === 0) {
                $bestIds[] = $playerId;
            }
        }

        return $bestIds;
    }

    /**
     * When Lowball was decided between hands of the same rank, log which tiebreaker won.
     *
     * @param array<int, array<string, mixed>> $players
     * @param array<int, PokerHand> $evaluated
     */
    private function notifyLowballTiebreakerIfNeeded(int $dealerId, array $players, array $evaluated): void
    {
        $winnerHand = $evaluated[$dealerId] ?? null;
        if ($winnerHand === null) {
            return;
        }

        $closestHand = null;
        foreach ($evaluated as $playerId => $hand) {
            if ((int) $playerId === $dealerId || $hand->handRank !== $winnerHand->handRank) {
                continue;
            }
            if ($closestHand === null || $hand->compareTo($closestHand) < 0) {
                $closestHand = $hand;
            }
        }
        if ($closestHand === null) {
            return;
        }

        $tb = $winnerHand->getTiebreakerDetail($closestHand);
        if ($tb === null) {
            return;
        }

        if ($tb['type'] === 'modified') {
            $this->notifyAllPlayers(
                'message',
                clienttranslate('${player_name} wins the Lowball tiebreaker (${hand_rank} — modified hand is lower than unmodified hand)'),
                [
                    'i18n' => ['hand_rank'],
                    'player_id' => $dealerId,
                    'player_name' => $players[$dealerId]['player_name'] ?? '',
                    'hand_rank' => $winnerHand->rankLabel(),
                ]
            );
            return;
        }

        $this->notifyAllPlayers(
            'message',
            clienttranslate('${player_name} wins the Lowball tiebreaker (${hand_rank} — ${tiebreaker_label} ${winner_tb} beats ${loser_tb})'),
            [
                'i18n' => ['hand_rank', 'tiebreaker_label'],
                'player_id' => $dealerId,
                'player_name' => $players[$dealerId]['player_name'] ?? '',
                'hand_rank' => $winnerHand->rankLabel(),
                'tiebreaker_label' => $tb['label'],
                'winner_tb' => $tb['selfValue'],
                'loser_tb' => $tb['otherValue'],
            ]
        );
    }

    /**
     * Award the ante pot to the Lowball winner, set them as Dealer, and announce both.
     *
     * @param array<int, array<string, mixed>> $players
     */
    private function setDealerFromLowball(int $dealerId, array $players): void
    {
        $this->globals->set(Game::DEALER, $dealerId);
        $this->gamestate->changeActivePlayer($dealerId);

        $amount = (int) $this->globals->get(Game::ANTE, 0);
        $row = $this->getObjectFromDB(
            "SELECT player_stash, player_bank_debt " .
            "FROM player WHERE player_id = {$dealerId}"
        );
        $stash = (int) ($row['player_stash'] ?? 0) + $amount;
        $bankDebt = (int) ($row['player_bank_debt'] ?? 0);
        $this->DbQuery(
            "UPDATE player SET player_stash = {$stash} WHERE player_id = {$dealerId}"
        );
        $this->globals->set(Game::ANTE, 0);

        $this->notifyAllPlayers(
            'dealer',
            $bankDebt > 0
                ? clienttranslate('${player_name} wins Lowball, collects ${amount} Ghost Rock from the pot, and is the ${role} (Stash: ${stash}, debt: ${bank_debt})')
                : clienttranslate('${player_name} wins Lowball, collects ${amount} Ghost Rock from the pot, and is the ${role} (Stash: ${stash})'),
            [
                'i18n' => ['role'],
                'player_id' => $dealerId,
                'player_name' => $players[$dealerId]['player_name'],
                'role' => clienttranslate('Dealer'),
                'amount' => $amount,
                'stash' => $stash,
                'bank_debt' => $bankDebt,
                'ante' => 0,
            ]
        );
    }

}

