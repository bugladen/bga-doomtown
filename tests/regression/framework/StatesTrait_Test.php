<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Framework;

use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\StatesTraitGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\world\events\EventGamblinPhaseBegin;
use Bga\Games\doomtown\world\events\EventNewDay;
use Bga\Games\doomtown\world\events\EventTableSetup;

class StatesTrait_Test extends TestCase
{
    public function name(): string
    {
        return 'StatesTrait';
    }

    private function gameWithBuiltDecks(): StatesTraitGame
    {
        $game = new StatesTraitGame();
        $game->seedPlayers([
            1 => ['player_name' => 'Alice', 'player_color' => 'aa0000'],
            2 => ['player_name' => 'Bob', 'player_color' => '0000aa'],
        ]);
        $game->setPlayerDeckSource(1, $game->findStarterDeckById('SDSloaneGang'));
        $game->setPlayerDeckSource(2, $game->findStarterDeckById('SDLawDogs'));
        $game->buildDecks();
        $game->notify->messages = [];
        $game->gamestate->transitions = [];
        return $game;
    }

    public function tests(): array
    {
        return [
            'stDeckPicker makes all players multiactive' => function () {
                $game = new StatesTraitGame();
                $game->stDeckPicker();
                Assert::same(1, $game->gamestate->allMultiactiveCalls, 'multiactive');
            },

            'stBuildDecks builds then transitions' => function () {
                $game = new StatesTraitGame();
                $game->seedPlayers([1 => ['player_name' => 'Alice']]);
                $game->setPlayerDeckSource(1, $game->findStarterDeckById('SDSloaneGang'));
                $game->stBuildDecks();
                Assert::same(1, $game->cards->countCardsInLocation('Home-1'), 'outfit');
                Assert::same([''], $game->gamestate->transitions, 'next');
            },

            'stSetupTable grants ghost rock, queues TableSetup, transitions' => function () {
                $game = $this->gameWithBuiltDecks();
                $game->stSetupTable();
                Assert::count(2, $game->notifsOfType('ghostRock'), 'ghost rock notifs');
                Assert::count(1, $game->eventRows, 'queued event');
                $event = unserialize(array_values($game->eventRows)[0]['event_serialized']);
                Assert::instanceOf(EventTableSetup::class, $event, 'table setup');
                Assert::same([''], $game->gamestate->transitions, 'next');
            },

            'stSetupTable rejects invalid deck_source' => function () {
                $game = new StatesTraitGame();
                $game->seedPlayers([1 => ['player_name' => 'Alice']]);
                $game->players[1]['deck_source'] = json_encode(['name' => 'Bad', 'gang' => 'Nope']);
                $game->players[1]['outfit_card_id'] = 1;
                Assert::throws(
                    fn() => $game->stSetupTable(),
                    'failed validation',
                    'invalid deck'
                );
            },

            'stSetupTable rejects missing outfit_card_id' => function () {
                $game = new StatesTraitGame();
                $game->seedPlayers([1 => ['player_name' => 'Alice']]);
                $game->setPlayerDeckSource(1, $game->findStarterDeckById('SDSloaneGang'));
                Assert::throws(
                    fn() => $game->stSetupTable(),
                    'no outfit_card_id',
                    'missing outfit id'
                );
            },

            'stRunEvents drains queue to endOfEvents' => function () {
                $game = new StatesTraitGame();
                $game->stRunEvents();
                Assert::same(['endOfEvents'], $game->gamestate->transitions, 'empty queue');
            },

            'stTossCoin picks a dealer among players' => function () {
                $game = new StatesTraitGame();
                $game->seedPlayers([
                    1 => ['player_name' => 'Alice'],
                    2 => ['player_name' => 'Bob'],
                ]);
                $game->stTossCoin();
                $dealer = (int) $game->globals->get(Game::DEALER);
                Assert::true(in_array($dealer, [1, 2], true), 'dealer is a player');
                Assert::same([$dealer], $game->gamestate->activePlayerChanges, 'active');
                Assert::count(1, $game->notifsOfType('dealer'), 'notif');
                Assert::same([''], $game->gamestate->transitions, 'next to choose starting dudes');
            },

            'stChooseStartingDudes stages deck cards into private hands' => function () {
                $game = $this->gameWithBuiltDecks();
                $game->stChooseStartingDudes();
                Assert::true(
                    $game->cards->countCardsInLocation('Hand-1') > 0,
                    'alice hand from her deck'
                );
                Assert::true(
                    $game->cards->countCardsInLocation('Hand-2') > 0,
                    'bob hand from his deck'
                );
                Assert::same(1, $game->gamestate->allMultiactiveCalls, 'multiactive');
            },

            'stDrawPlayHands shuffles, draws five each, notifies privately' => function () {
                $game = $this->gameWithBuiltDecks();
                $before1 = $game->cards->countCardsInLocation('Deck-1');
                $before2 = $game->cards->countCardsInLocation('Deck-2');
                $game->deckShuffles = [];
                $game->notify->messages = [];
                $game->gamestate->transitions = [];

                $game->stDrawPlayHands();

                Assert::same(5, $game->cards->countCardsInLocation('Hand-1'), 'alice hand');
                Assert::same(5, $game->cards->countCardsInLocation('Hand-2'), 'bob hand');
                Assert::same($before1 - 5, $game->cards->countCardsInLocation('Deck-1'), 'alice deck');
                Assert::same($before2 - 5, $game->cards->countCardsInLocation('Deck-2'), 'bob deck');
                Assert::true(count($game->deckShuffles) >= 2, 'both decks shuffled');

                $privateHands = array_values(array_filter(
                    $game->notify->messages,
                    static fn(array $m) => $m['type'] === 'playHand'
                ));
                Assert::count(2, $privateHands, 'private playHand notifs');
                Assert::same(5, count($privateHands[0]['args']['hand']), 'five props');
                Assert::same([''], $game->gamestate->transitions, 'next (Grifter placeholder)');
            },

            'stTossCoin throws with no players' => function () {
                $game = new StatesTraitGame();
                $game->players = [];
                Assert::throws(
                    fn() => $game->stTossCoin(),
                    'no players',
                    'empty table'
                );
            },

            'stNewDay increments Day, sets Gamblin phase, notifies and queues NewDay' => function () {
                $game = new StatesTraitGame();
                $game->globals->set(Game::DAY, 0);
                $game->globals->set(Game::PHASE, Game::PHASE_SELECTING_STARTING_GANG);
                $game->notify->messages = [];
                $game->gamestate->transitions = [];
                $game->eventRows = [];

                $game->stNewDay();

                Assert::same(1, (int) $game->globals->get(Game::DAY), 'day');
                Assert::same(Game::PHASE_GAMBLIN, $game->globals->get(Game::PHASE), 'phase');
                $notifs = $game->notifsOfType('newDay');
                Assert::count(1, $notifs, 'newDay notif');
                Assert::same(1, $notifs[0]['args']['day'], 'notif day');
                Assert::same("Gamblin'", $notifs[0]['args']['phase'], 'notif phase');
                Assert::count(1, $game->eventRows, 'queued event');
                $event = unserialize(array_values($game->eventRows)[0]['event_serialized']);
                Assert::instanceOf(EventNewDay::class, $event, 'new day event');
                Assert::same(1, $event->dayNumber, 'event day number');
                Assert::same([''], $game->gamestate->transitions, 'next');
            },

            'stGamblinPhaseBegin queues EventGamblinPhaseBegin' => function () {
                $game = new StatesTraitGame();
                $game->eventRows = [];
                $game->gamestate->transitions = [];

                $game->stGamblinPhaseBegin();

                Assert::count(1, $game->eventRows, 'queued event');
                $event = unserialize(array_values($game->eventRows)[0]['event_serialized']);
                Assert::instanceOf(EventGamblinPhaseBegin::class, $event, 'gamblin begin');
                Assert::same([''], $game->gamestate->transitions, 'next');
            },

            'stGamblin antes 1 GR each, stores ANTE, draws gambling hands' => function () {
                $game = $this->gameWithBuiltDecks();
                $game->drawPlayHand(1, 5);
                $game->drawPlayHand(2, 5);
                $before1 = (int) $game->players[1]['player_ghost_rock'];
                $before2 = (int) $game->players[2]['player_ghost_rock'];
                $playHand1 = $game->cards->countCardsInLocation('Hand-1');
                $deckBefore1 = $game->cards->countCardsInLocation('Deck-1');
                $game->notify->messages = [];
                $game->gamestate->allMultiactiveCalls = 0;

                $game->stGamblin();

                Assert::same(2, (int) $game->globals->get(Game::ANTE), 'ante pot');
                Assert::same($before1 - 1, (int) $game->players[1]['player_ghost_rock'], 'alice GR');
                Assert::same($before2 - 1, (int) $game->players[2]['player_ghost_rock'], 'bob GR');
                Assert::same(
                    $before1 - 1,
                    (int) $game->players[1]['player_available_ghost_rock'],
                    'alice available'
                );
                Assert::same(5, $game->cards->countCardsInLocation('GamblingHand-1'), 'alice Lowball');
                Assert::same(5, $game->cards->countCardsInLocation('GamblingHand-2'), 'bob Lowball');
                Assert::same($playHand1, $game->cards->countCardsInLocation('Hand-1'), 'play hand intact');
                Assert::same($deckBefore1 - 5, $game->cards->countCardsInLocation('Deck-1'), 'deck drew 5');

                $antes = $game->notifsOfType('ante');
                Assert::count(2, $antes, 'ante notifs');
                Assert::same(1, $antes[0]['args']['ante'], 'first ante total');
                Assert::same(2, $antes[1]['args']['ante'], 'second ante total');

                $privateHands = array_values(array_filter(
                    $game->notify->messages,
                    static fn(array $m) => $m['type'] === 'gamblingHand'
                ));
                Assert::count(2, $privateHands, 'private gamblingHand notifs');
                Assert::same(5, count($privateHands[0]['args']['hand']), 'five props');
                Assert::same(1, $game->gamestate->allMultiactiveCalls, 'multiactive');
            },

            'stGamblin allows borrowing when a player has 0 Ghost Rock' => function () {
                $game = $this->gameWithBuiltDecks();
                $game->players[1]['player_ghost_rock'] = 0;
                $game->players[1]['player_available_ghost_rock'] = 0;
                $game->notify->messages = [];

                $game->stGamblin();

                Assert::same(-1, (int) $game->players[1]['player_ghost_rock'], 'borrowed');
                Assert::same(2, (int) $game->globals->get(Game::ANTE), 'pot still full');
            },
        ];
    }
}
