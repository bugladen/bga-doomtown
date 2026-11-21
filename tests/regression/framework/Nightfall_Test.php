<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Framework;

use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\StatesTraitGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\world\events\EventNightfallBegin;
use Bga\Games\doomtown\world\events\EventNightfallEnd;
use Bga\Games\doomtown\world\events\EventNightfallHandRefilled;
use Bga\Games\doomtown\world\events\EventNightfallRefresh;
use Bga\Games\doomtown\world\events\EventCardUnbooted;

class Nightfall_Test extends TestCase
{
    public function name(): string
    {
        return 'Nightfall phase';
    }

    private function nightfallGame(): StatesTraitGame
    {
        $game = new StatesTraitGame();
        $game->seedPlayers([
            1 => ['player_name' => 'Alice', 'player_color' => 'aa0000'],
            2 => ['player_name' => 'Bob', 'player_color' => '0000aa'],
        ]);
        $game->setPlayerDeckSource(1, $game->findStarterDeckById('SDSloaneGang'));
        $game->setPlayerDeckSource(2, $game->findStarterDeckById('SDLawDogs'));
        $game->buildDecks();
        $game->globals->set(Game::DEALER, 1);
        $game->globals->set(Game::NIGHTFALL_PLAYER, 0);
        $game->notify->messages = [];
        $game->eventRows = [];
        $game->gamestate->transitions = [];
        $game->activePlayerId = 1;

        return $game;
    }

    private function actionsGame(): FrameworkActionsGame
    {
        $game = new FrameworkActionsGame();
        $game->seedPlayers([
            1 => ['player_name' => 'Alice', 'player_color' => 'aa0000'],
            2 => ['player_name' => 'Bob', 'player_color' => '0000aa'],
        ]);
        $game->setPlayerDeckSource(1, $game->findStarterDeckById('SDSloaneGang'));
        $game->setPlayerDeckSource(2, $game->findStarterDeckById('SDLawDogs'));
        $game->buildDecks();
        $game->globals->set(Game::DEALER, 1);
        $game->globals->set(Game::NIGHTFALL_PLAYER, 1);
        $game->activePlayerId = 1;
        $game->currentPlayerId = 1;
        $game->notify->messages = [];
        $game->eventRows = [];
        $game->gamestate->transitions = [];

        return $game;
    }

    /** @return list<object> */
    private function putCardsInHand(StatesTraitGame|FrameworkActionsGame $game, int $playerId, int $count): array
    {
        $drawn = [];
        for ($i = 0; $i < $count; $i++) {
            $drawn[] = $game->playerDrawCard($playerId);
        }

        return $drawn;
    }

    public function tests(): array
    {
        return [
            'stNightfallBegin sets phase and queues EventNightfallBegin' => function () {
                $game = $this->nightfallGame();
                $game->globals->set(Game::PHASE, Game::PHASE_SUNDOWN);

                $game->stNightfallBegin();

                Assert::same(Game::PHASE_NIGHTFALL, $game->globals->get(Game::PHASE), 'phase');
                Assert::same(0, (int) $game->globals->get(Game::NIGHTFALL_PLAYER, -1), 'player cleared');
                $notif = $game->notifsOfType('phaseChange')[0];
                Assert::same('Nightfall', $notif['args']['phase'], 'notif');
                Assert::contains('IT IS', $notif['message'], 'announcement');
                Assert::count(1, $game->eventRows, 'queued event');
                $event = unserialize(array_values($game->eventRows)[0]['event_serialized']);
                Assert::instanceOf(EventNightfallBegin::class, $event, 'begin event');
                Assert::same([''], $game->gamestate->transitions, 'events hub');
            },

            'stNightfallPlayer starts at Dealer with discard when hand has cards' => function () {
                $game = $this->nightfallGame();
                $this->putCardsInHand($game, 1, 3);

                $game->stNightfallPlayer();

                Assert::same(1, (int) $game->globals->get(Game::NIGHTFALL_PLAYER), 'dealer first');
                Assert::same(1, $game->activePlayerId, 'active');
                Assert::same(['discard'], $game->gamestate->transitions, 'optional discard');
            },

            'stNightfallPlayer skips discard when hand empty' => function () {
                $game = $this->nightfallGame();

                $game->stNightfallPlayer();

                Assert::same(1, (int) $game->globals->get(Game::NIGHTFALL_PLAYER), 'dealer');
                Assert::same(['refill'], $game->gamestate->transitions, 'skip discard');
            },

            'stNightfallPlayer advances past finished player then ends' => function () {
                $game = $this->nightfallGame();
                $game->globals->set(Game::NIGHTFALL_PLAYER, 1);

                $game->stNightfallPlayer();
                Assert::same(2, (int) $game->globals->get(Game::NIGHTFALL_PLAYER), 'bob next');
                Assert::same(['refill'], $game->gamestate->transitions, 'bob refill');

                $game->gamestate->transitions = [];
                $game->stNightfallPlayer();
                Assert::same(0, (int) $game->globals->get(Game::NIGHTFALL_PLAYER), 'cleared');
                Assert::same(['done'], $game->gamestate->transitions, 'phase done');
            },

            'stNightfallRefill draws up to hand size and queues HandRefilled' => function () {
                $game = $this->nightfallGame();
                $game->globals->set(Game::NIGHTFALL_PLAYER, 1);
                $this->putCardsInHand($game, 1, 3);

                $game->stNightfallRefill();

                Assert::same(5, $game->cards->countCardsInLocation($game->getPlayerHandName(1)), 'hand size');
                Assert::same(['refillEvents'], $game->gamestate->transitions, 'events');
                $event = unserialize(array_values($game->eventRows)[0]['event_serialized']);
                Assert::instanceOf(EventNightfallHandRefilled::class, $event, 'refilled');
                Assert::same(1, $event->playerId, 'player');
                Assert::count(1, $game->notifsOfType('nightfallHandRefill'), 'public refill');
                Assert::count(2, $game->notifsOfType('drawCard'), 'two draws');
            },

            'stNightfallRefill opens discardDown when over max' => function () {
                $game = $this->nightfallGame();
                $game->globals->set(Game::NIGHTFALL_PLAYER, 1);
                $this->putCardsInHand($game, 1, 7);

                $game->stNightfallRefill();

                Assert::same(['discardDown'], $game->gamestate->transitions, 'must discard');
                Assert::same(7, $game->cards->countCardsInLocation($game->getPlayerHandName(1)), 'unchanged');
            },

            'stNightfallUnboot queues unboot for booted cards' => function () {
                $game = $this->nightfallGame();
                $game->globals->set(Game::NIGHTFALL_PLAYER, 1);
                $dude = $game->createCardInLocation('24070', $game->getPlayerHomeName(1), 1, 1);
                $dude->Booted = true;
                $game->updateCardObjectInDb($dude);

                $game->stNightfallUnboot();

                Assert::same([''], $game->gamestate->transitions, 'events');
                Assert::count(1, $game->eventRows, 'one unboot');
                $event = unserialize(array_values($game->eventRows)[0]['event_serialized']);
                Assert::instanceOf(EventCardUnbooted::class, $event, 'unboot');
                Assert::same($dude->Id, $event->cardId, 'dude');
            },

            'stNightfallRefresh queues EventNightfallRefresh' => function () {
                $game = $this->nightfallGame();
                $game->globals->set(Game::NIGHTFALL_PLAYER, 1);

                $game->stNightfallRefresh();

                $event = unserialize(array_values($game->eventRows)[0]['event_serialized']);
                Assert::instanceOf(EventNightfallRefresh::class, $event, 'refresh');
                Assert::same(1, $event->playerId, 'player');
                Assert::same([''], $game->gamestate->transitions, 'events');
            },

            'stNightfallEnd clears turn globals and queues EventNightfallEnd' => function () {
                $game = $this->nightfallGame();
                $game->globals->set(Game::NIGHTFALL_PLAYER, 2);
                $game->globals->set(Game::TRADED_GOODS_THIS_TURN, '[9]');

                $game->stNightfallEnd();

                Assert::same('[]', $game->globals->get(Game::TRADED_GOODS_THIS_TURN), 'trades cleared');
                Assert::same(0, (int) $game->globals->get(Game::NIGHTFALL_PLAYER), 'player cleared');
                $event = unserialize(array_values($game->eventRows)[0]['event_serialized']);
                Assert::instanceOf(EventNightfallEnd::class, $event, 'end');
            },

            'actNightfallDiscard moves selected card to discard' => function () {
                $game = $this->actionsGame();
                $cards = $this->putCardsInHand($game, 1, 2);
                $discardId = $cards[0]->Id;

                $game->actNightfallDiscard((string) $discardId);

                Assert::same(1, $game->cards->countCardsInLocation($game->getPlayerHandName(1)), 'hand');
                Assert::same(
                    $game->getPlayerDiscardName(1),
                    $game->getCardObjectFromDb($discardId)->Location,
                    'discard pile'
                );
                Assert::same(['discardEvents'], $game->gamestate->transitions, 'next');
                Assert::count(1, $game->notifsOfType('cardDiscardedFromHand'), 'notif');
            },

            'actNightfallDiscard rejects over allowance' => function () {
                $game = $this->actionsGame();
                $cards = $this->putCardsInHand($game, 1, 2);

                Assert::throws(
                    fn() => $game->actNightfallDiscard($cards[0]->Id . ',' . $cards[1]->Id),
                    'at most',
                    'over allowance'
                );
            },

            'actNightfallDiscard allows empty selection' => function () {
                $game = $this->actionsGame();
                $this->putCardsInHand($game, 1, 2);

                $game->actNightfallDiscard('');

                Assert::same(2, $game->cards->countCardsInLocation($game->getPlayerHandName(1)), 'kept');
                Assert::same(['discardEvents'], $game->gamestate->transitions, 'next');
            },

            'actNightfallDiscardDown requires exact excess count' => function () {
                $game = $this->actionsGame();
                $cards = $this->putCardsInHand($game, 1, 7);

                Assert::throws(
                    fn() => $game->actNightfallDiscardDown((string) $cards[0]->Id),
                    'exactly',
                    'need two'
                );

                $game->gamestate->transitions = [];
                $game->actNightfallDiscardDown($cards[0]->Id . ',' . $cards[1]->Id);
                Assert::same(5, $game->cards->countCardsInLocation($game->getPlayerHandName(1)), 'at max');
                Assert::same(['discardEvents'], $game->gamestate->transitions, 'next');
            },

            'argNightfallDiscard exposes allowance and private hand' => function () {
                $game = $this->actionsGame();
                $this->putCardsInHand($game, 1, 3);

                $args = $game->argNightfallDiscard();

                Assert::same(1, $args['playerId'], 'player');
                Assert::same(1, $args['allowance'], 'base allowance');
                Assert::same(5, $args['maxHandSize'], 'max');
                Assert::same(3, $args['handCount'], 'count');
                Assert::count(3, $args['_private'][1]['hand'], 'private hand');
            },

            'argNightfallDiscardDown reports mustDiscard' => function () {
                $game = $this->actionsGame();
                $this->putCardsInHand($game, 1, 7);

                $args = $game->argNightfallDiscardDown();

                Assert::same(2, $args['mustDiscard'], 'excess');
                Assert::same(7, $args['handCount'], 'count');
            },
        ];
    }
}
