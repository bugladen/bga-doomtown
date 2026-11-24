<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Framework;

use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\StatesTraitGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Deed;
use Bga\Games\doomtown\cards\Dude;

/**
 * BGA Table::giveExtraTime banks thinking time at major turn hubs (7s5s stNextPlayer pattern).
 */
class GiveExtraTime_Test extends TestCase
{
    public function name(): string
    {
        return 'giveExtraTime major-action hubs';
    }

    private function twoPlayerActions(): FrameworkActionsGame
    {
        $game = new FrameworkActionsGame();
        $game->seedPlayers([
            1 => ['player_name' => 'Alice', 'player_color' => 'aa0000'],
            2 => ['player_name' => 'Bob', 'player_color' => '0000aa'],
        ]);
        $game->globals->set(Game::DEALER, 1);
        $game->activePlayerId = 1;
        $game->currentPlayerId = 1;
        $game->gamestate->transitions = [];
        $game->extraTimeGiven = [];

        return $game;
    }

    private function twoPlayerStates(): StatesTraitGame
    {
        $game = new StatesTraitGame();
        $game->seedPlayers([
            1 => ['player_name' => 'Alice', 'player_color' => 'aa0000'],
            2 => ['player_name' => 'Bob', 'player_color' => '0000aa'],
        ]);
        $game->globals->set(Game::DEALER, 1);
        $game->activePlayerId = 1;
        $game->currentPlayerId = 1;
        $game->gamestate->transitions = [];
        $game->extraTimeGiven = [];

        return $game;
    }

    private function putDude(StatesTraitGame|FrameworkActionsGame $game, int $playerId, string $location, string $code): Dude
    {
        $dude = $game->createCardInLocation($code, $location, $playerId, $playerId);
        Assert::true($dude instanceof Dude, 'dude');

        return $dude;
    }

    public function tests(): array
    {
        return [
            'advanceHighNoonAfterPlay banks time for the acting player' => function () {
                $game = $this->twoPlayerActions();
                $game->globals->set(Game::PHASE, Game::PHASE_HIGH_NOON);
                $game->globals->set(Game::PASS_COUNT, 2);

                $game->advanceHighNoonAfterPlay();

                Assert::same([1], $game->extraTimeGiven, 'Alice banked before handoff');
                Assert::same(2, $game->activePlayerId, 'Bob active');
                Assert::same(0, (int) $game->globals->get(Game::PASS_COUNT, -1), 'pass cleared');
            },

            'actHighNoonPass banks time when advancing; not when ending phase' => function () {
                $game = $this->twoPlayerActions();
                $game->globals->set(Game::PHASE, Game::PHASE_HIGH_NOON);
                $game->globals->set(Game::PASS_COUNT, 0);

                $game->actHighNoonPass();
                Assert::same([1], $game->extraTimeGiven, 'passer banked');
                Assert::same(['next'], $game->gamestate->transitions, 'still noon');

                $game->extraTimeGiven = [];
                $game->gamestate->transitions = [];
                $game->actHighNoonPass();
                Assert::same([], $game->extraTimeGiven, 'phase end skips bank');
                Assert::same(['done'], $game->gamestate->transitions, 'high noon end');
            },

            'actBuildDeed (Noon play) banks via advanceHighNoonAfterPlay' => function () {
                $game = $this->twoPlayerActions();
                $game->globals->set(Game::PHASE, Game::PHASE_HIGH_NOON);
                $game->globals->set(Game::PASS_COUNT, 0);
                $deed = $game->createCardInLocation('24125', $game->getPlayerHandName(1), 1, 1);
                Assert::true($deed instanceof Deed, 'deed');
                $game->players[1]['player_stash'] = 99;

                $game->actBuildDeed($deed->Id, 'left');

                Assert::same([1], $game->extraTimeGiven, 'builder banked');
            },

            'stHighNoonBegin banks time for Dealer' => function () {
                $game = $this->twoPlayerStates();
                $game->globals->set(Game::PHASE, Game::PHASE_UPKEEP);
                $game->globals->set(Game::DEALER, 2);

                $game->stHighNoonBegin();

                Assert::same([2], $game->extraTimeGiven, 'dealer banked');
            },

            'stNightfallPlayer banks time for the Nightfall actor' => function () {
                $game = $this->twoPlayerStates();
                $game->setPlayerDeckSource(1, $game->findStarterDeckById('SDSloaneGang'));
                $game->setPlayerDeckSource(2, $game->findStarterDeckById('SDLawDogs'));
                $game->buildDecks();
                $game->globals->set(Game::NIGHTFALL_PLAYER, 0);

                $game->stNightfallPlayer();

                Assert::same([1], $game->extraTimeGiven, 'dealer nightfall banked');
            },

            'stUpkeepCheck banks time when opening forced discard' => function () {
                $game = $this->twoPlayerStates();
                $game->setPlayerDeckSource(1, $game->findStarterDeckById('SDSloaneGang'));
                $game->setPlayerDeckSource(2, $game->findStarterDeckById('SDLawDogs'));
                $game->buildDecks();
                $game->globals->set(Game::DEALER, 1);
                $game->globals->set(Game::UPKEEP_CHECK_PLAYER, 0);
                $dude = $this->putDude($game, 1, $game->getPlayerHomeName(1), '24037');
                $dude->ModifiedUpkeep = 5;
                $game->updateCardObjectInDb($dude);
                $game->players[1]['player_stash'] = 1;
                $game->players[2]['player_stash'] = 99;

                $game->stUpkeepCheck();

                Assert::same([1], $game->extraTimeGiven, 'broke player banked');
                Assert::same(['discard'], $game->gamestate->transitions, 'to discard');
            },

            'actShootoutPass banks time when advancing; not when entering shooters' => function () {
                $game = $this->twoPlayerActions();
                $leader = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE, '24037');
                $mark = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24070');
                $game->globals->set(Game::CALL_OUT_LEADER_ID, $leader->Id);
                $game->globals->set(Game::CALL_OUT_MARK_ID, $mark->Id);
                $game->stShootoutBegin();
                $game->globals->set(Game::SHOOTOUT_PASS_COUNT, 0);
                $game->activePlayerId = 1;
                $game->currentPlayerId = 1;
                $game->extraTimeGiven = [];
                $game->gamestate->transitions = [];

                $game->actShootoutPass();
                Assert::same([1], $game->extraTimeGiven, 'shootout passer banked');
                Assert::same(['next'], $game->gamestate->transitions, 'still plays');

                $game->extraTimeGiven = [];
                $game->gamestate->transitions = [];
                $game->activePlayerId = 2;
                $game->currentPlayerId = 2;
                $game->actShootoutPass();
                // Final pass does not bank the passer; beginChooseShooters banks the first chooser.
                Assert::same([1], $game->extraTimeGiven, 'first shooter chooser banked');
                Assert::same(['done'], $game->gamestate->transitions, 'to choose shooter');
            },

            'actShootoutResolutionPass banks time when advancing' => function () {
                $game = $this->twoPlayerActions();
                $game->globals->set(Game::SHOOTOUT_RESOLUTION_PASS_COUNT, 0);
                $game->activePlayerId = 1;
                $game->currentPlayerId = 1;

                $game->actShootoutResolutionPass();

                Assert::same([1], $game->extraTimeGiven, 'resolution passer banked');
                Assert::same(['next'], $game->gamestate->transitions, 'still resolution');
            },
        ];
    }
}
