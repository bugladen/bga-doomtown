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

            $ghostRock = $outfit->Wealth;
            $this->DbQuery(
                "UPDATE player SET player_ghost_rock = {$ghostRock}, " .
                "player_available_ghost_rock = {$ghostRock} WHERE player_id = {$playerId}"
            );
            $this->notifyAllPlayers(
                'ghostRock',
                clienttranslate('${player_name} starts with ${ghost_rock} Ghost Rock'),
                [
                    'player_id' => $playerId,
                    'player_name' => $player['player_name'],
                    'ghost_rock' => $ghostRock,
                    'available_ghost_rock' => $ghostRock,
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
     * private hand (legal starting Dudes + Core Deeds; Unique titles once).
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

            $available = (int) $this->getUniqueValueFromDB(
                "SELECT player_available_ghost_rock FROM player WHERE player_id = {$playerId}"
            );
            $deckCount = (int) $this->cards->countCardsInLocation($this->getPlayerDeckName($playerId));

            $this->notifyPlayer(
                $playerId,
                'startingChoiceHand',
                clienttranslate('Look through your deck for a starting gang'),
                [
                    'player_id' => $playerId,
                    'hand' => $handProps,
                    'availableGhostRock' => $available,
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

            $remaining = (int) $this->getUniqueValueFromDB(
                "SELECT player_available_ghost_rock FROM player WHERE player_id = {$playerId}"
            );

            $this->notifyAllPlayers(
                'startingGang',
                clienttranslate('${player_name} hires a starting gang for ${cost} Ghost Rock (Available: ${available_ghost_rock})'),
                [
                    'player_id' => $playerId,
                    'player_name' => $player['player_name'],
                    'cost' => $totalCost,
                    'ghost_rock' => $remaining,
                    'available_ghost_rock' => $remaining,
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
                $handProps[] = $card->getPropertyArray($this);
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
            clienttranslate('It is Day ${day}: ${phase}'),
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
            clienttranslate('It is ${phase}'),
            [
                'i18n' => ['phase'],
                'phase' => clienttranslate('Production'),
            ]
        );

        $this->world->queueEvent(EventFactory::createProductionPhaseBeginEvent());
        $this->gamestate->nextState('');
    }

    /**
     * PRODUCTION_PHASE — collect Ghost Rock from outfits (deeds / other producers later).
     * DT2e: starting with the Dealer, clockwise; add ModifiedProduction to stash.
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

            $amount = $outfit->ModifiedProduction;
            $row = $this->getObjectFromDB(
                "SELECT player_ghost_rock, player_available_ghost_rock FROM player WHERE player_id = {$playerId}"
            );
            $ghostRock = (int) ($row['player_ghost_rock'] ?? 0) + $amount;
            $available = (int) ($row['player_available_ghost_rock'] ?? 0) + $amount;
            $this->DbQuery(
                "UPDATE player SET player_ghost_rock = {$ghostRock}, " .
                "player_available_ghost_rock = {$available} WHERE player_id = {$playerId}"
            );

            $this->notifyAllPlayers(
                'production',
                clienttranslate('${player_name} produces ${amount} Ghost Rock from their outfit (Available: ${available_ghost_rock})'),
                [
                    'player_id' => $playerId,
                    'player_name' => $players[$playerId]['player_name'],
                    'amount' => $amount,
                    'outfit_id' => $outfit->Id,
                    'ghost_rock' => $ghostRock,
                    'available_ghost_rock' => $available,
                ]
            );
        }

        $this->gamestate->nextState('');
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
            clienttranslate('It is ${phase}'),
            [
                'i18n' => ['phase'],
                'phase' => clienttranslate('Upkeep'),
            ]
        );

        $this->world->queueEvent(EventFactory::createUpkeepPhaseBeginEvent());
        $this->gamestate->nextState('');
    }

    /**
     * UPKEEP_CHECK — Dealer-order affordability pass.
     * If a player's ModifiedUpkeep sum exceeds Available Ghost Rock, open discard UI.
     * Otherwise continue to UPKEEP_PHASE payment.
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
            $available = (int) $this->getUniqueValueFromDB(
                "SELECT player_available_ghost_rock FROM player WHERE player_id = {$playerId}"
            );

            if ($totalUpkeep > $available) {
                $players = $this->loadPlayersBasicInfos();
                $this->notifyAllPlayers(
                    'message',
                    clienttranslate('${player_name} must discard Dudes to afford upkeep (Available: ${available_ghost_rock}, Upkeep: ${upkeep})'),
                    [
                        'player_id' => $playerId,
                        'player_name' => $players[$playerId]['player_name'],
                        'available_ghost_rock' => $available,
                        'upkeep' => $totalUpkeep,
                    ]
                );
                $this->globals->set(Game::UPKEEP_CHECK_PLAYER, $playerId);
                $this->gamestate->changeActivePlayer($playerId);
                $this->gamestate->nextState('discard');
                return;
            }
        }

        $this->globals->set(Game::UPKEEP_CHECK_PLAYER, 0);
        $this->gamestate->nextState('pay');
    }

    /**
     * UPKEEP_PHASE — pay ModifiedUpkeep for each in-play Dude (Dealer order).
     * Decrements Available Ghost Rock; client flies GR from the panel to each Dude.
     */
    public function stUpkeepPhase(): void
    {
        $players = $this->loadPlayersBasicInfos();

        foreach ($this->getPlayersInDealerOrder() as $playerId) {
            $playerId = (int) $playerId;
            foreach ($this->getInPlayDudesForPlayer($playerId) as $dude) {
                $amount = $dude->ModifiedUpkeep;
                $row = $this->getObjectFromDB(
                    "SELECT player_ghost_rock, player_available_ghost_rock FROM player WHERE player_id = {$playerId}"
                );
                $ghostRock = (int) ($row['player_ghost_rock'] ?? 0) - $amount;
                $available = (int) ($row['player_available_ghost_rock'] ?? 0) - $amount;
                $this->DbQuery(
                    "UPDATE player SET player_ghost_rock = {$ghostRock}, " .
                    "player_available_ghost_rock = {$available} WHERE player_id = {$playerId}"
                );

                $this->notifyAllPlayers(
                    'upkeep',
                    clienttranslate('${player_name} pays ${amount} Ghost Rock upkeep for ${card_name} (Available: ${available_ghost_rock})'),
                    [
                        'i18n' => ['card_name'],
                        'player_id' => $playerId,
                        'player_name' => $players[$playerId]['player_name'],
                        'amount' => $amount,
                        'card_id' => $dude->Id,
                        'card_name' => $dude->Title,
                        'ghost_rock' => $ghostRock,
                        'available_ghost_rock' => $available,
                    ]
                );
            }
        }

        $this->gamestate->nextState('');
    }

    /**
     * Sum of ModifiedUpkeep for in-play Dudes controlled by the player.
     */
    protected function getTotalModifiedUpkeepForPlayer(int $playerId): int
    {
        $total = 0;
        foreach ($this->getInPlayDudesForPlayer($playerId) as $dude) {
            $total += $dude->ModifiedUpkeep;
        }

        return $total;
    }

    /**
     * In-play Dudes controlled by a player (home, streets, town square).
     *
     * @return list<Dude>
     */
    protected function getInPlayDudesForPlayer(int $playerId): array
    {
        $locations = [
            $this->getPlayerHomeName($playerId),
            $this->getPlayerStreetLeftName($playerId),
            $this->getPlayerStreetRightName($playerId),
            Game::LOCATION_TOWN_SQUARE,
        ];

        $dudes = [];
        foreach ($locations as $location) {
            foreach ($this->cards->getCardsInLocation($location) as $row) {
                $card = $this->getCardObjectFromDb((int) $row['id']);
                if (!$card instanceof Dude) {
                    continue;
                }
                if ((int) $card->ControllerId !== $playerId) {
                    continue;
                }
                $dudes[] = $card;
            }
        }

        return $dudes;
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
                "SELECT player_ghost_rock, player_available_ghost_rock FROM player WHERE player_id = {$playerId}"
            );
            $ghostRock = (int) ($row['player_ghost_rock'] ?? 0) - 1;
            $available = (int) ($row['player_available_ghost_rock'] ?? 0) - 1;
            // WHY: DT2e lets a broke player borrow the ante from the bank (repay in Upkeep).
            $this->DbQuery(
                "UPDATE player SET player_ghost_rock = {$ghostRock}, " .
                "player_available_ghost_rock = {$available} WHERE player_id = {$playerId}"
            );

            $ante = (int) $this->globals->get(Game::ANTE, 0) + 1;
            $this->globals->set(Game::ANTE, $ante);

            $this->notifyAllPlayers(
                'ante',
                clienttranslate('${player_name} antes 1 Ghost Rock (pot: ${ante})'),
                [
                    'player_id' => $playerId,
                    'player_name' => $player['player_name'],
                    'ghost_rock' => $ghostRock,
                    'available_ghost_rock' => $available,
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
                    $evaluated[$playerId] = PokerHand::fromCards($cards, true);
                    continue;
                }

                $cards = [];
                foreach ($this->cards->getCardsInLocation($this->getPlayerGamblingHandName($playerId)) as $row) {
                    $cards[] = $this->getCardObjectFromDb((int) $row['id']);
                }
                $hand = PokerHand::fromCards($cards, true);
                $evaluated[$playerId] = $hand;

                $handProps = [];
                foreach ($cards as $card) {
                    $handProps[] = $card->getPropertyArray($this);
                }

                $this->notifyAllPlayers(
                    'lowballHandReveal',
                    clienttranslate('${player_name} reveals ${cards} (${hand_rank})'),
                    [
                        'i18n' => ['hand_rank'],
                        'player_id' => $playerId,
                        'player_name' => $players[$playerId]['player_name'],
                        'cards' => $hand->formatCards(),
                        'hand_rank' => $hand->rankLabel(),
                        'handRank' => $hand->handRank,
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
     * Set Dealer, discard Lowball hands, queue EventGamblinResolution for card Reacts,
     * then drain via events state.
     *
     * @param array<int, array<string, mixed>> $players
     * @param array<int, PokerHand> $evaluated
     */
    private function finishGamblinResolution(int $dealerId, array $players, array $evaluated): void
    {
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
            $discards[$playerId] = $this->getCardPropertiesInPlayerDiscard($playerId);
        }
        $this->notifyAllPlayers(
            'gamblingHandsDiscarded',
            clienttranslate('Everyone discards their Lowball hands'),
            [
                'discards' => $discards,
            ]
        );

        $this->world->queueEvent(
            EventFactory::createGamblinResolutionEvent($dealerId, $handRanks)
        );
        $this->gamestate->nextState('');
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
     * @param array<int, array<string, mixed>> $players
     */
    private function setDealerFromLowball(int $dealerId, array $players): void
    {
        $this->globals->set(Game::DEALER, $dealerId);
        $this->gamestate->changeActivePlayer($dealerId);

        $this->notifyAllPlayers(
            'dealer',
            clienttranslate('${player_name} wins Lowball and is the ${role}'),
            [
                'i18n' => ['role'],
                'player_id' => $dealerId,
                'player_name' => $players[$dealerId]['player_name'],
                'role' => clienttranslate('Dealer'),
            ]
        );
    }

    /** Move GamblingHand-{id} cards into Discard-{id}. */
    private function discardGamblingHand(int $playerId): void
    {
        $from = $this->getPlayerGamblingHandName($playerId);
        $to = $this->getPlayerDiscardName($playerId);
        foreach ($this->cards->getCardsInLocation($from) as $row) {
            $card = $this->getCardObjectFromDb((int) $row['id']);
            $this->moveCard($card->Id, $to, $playerId, $card);
        }
    }
}

