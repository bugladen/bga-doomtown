<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Dt2;

use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\dt2\_24095;

/**
 * "Mahogany" Jackson (_24095) — Whenever he joins a posse, mill top 2 of deck.
 */
class _24095_Test extends TestCase
{
    public function name(): string
    {
        return '_24095 "Mahogany" Jackson';
    }

    private function shootoutGame(): FrameworkActionsGame
    {
        $game = new FrameworkActionsGame();
        $game->seedPlayers([
            1 => ['player_name' => 'Alice', 'player_color' => 'aa0000'],
            2 => ['player_name' => 'Bob', 'player_color' => '0000aa'],
        ]);
        $game->globals->set(Game::DEALER, 1);
        $game->globals->set(Game::PHASE, Game::PHASE_HIGH_NOON);
        $game->globals->set(Game::PASS_COUNT, 0);
        $game->globals->set(Game::CALL_OUT_LEADER_ID, 0);
        $game->globals->set(Game::CALL_OUT_MARK_ID, 0);
        $game->clearShootoutState();
        $game->activePlayerId = 1;
        $game->currentPlayerId = 1;
        $game->gamestate->transitions = [];
        $game->notify->messages = [];
        $game->eventRows = [];

        return $game;
    }

    private function putDude(
        FrameworkActionsGame $game,
        int $playerId,
        string $location,
        string $code
    ): Dude {
        $dude = $game->createCardInLocation($code, $location, $playerId, $playerId);
        Assert::true($dude instanceof Dude, 'dude seeded');
        $dude->Booted = false;
        $dude->Bounty = 0;
        $game->updateCardObjectInDb($dude);
        $game->world->addCardToWorld($dude);

        return $dude;
    }

    /**
     * @return list<Dude>
     */
    private function seedDeck(FrameworkActionsGame $game, int $playerId, int $count): array
    {
        $deck = $game->getPlayerDeckName($playerId);
        $cards = [];
        for ($i = 0; $i < $count; $i++) {
            $cards[] = $game->createCardInLocation('24096', $deck, $playerId, $playerId);
        }

        return $cards;
    }

    public function tests(): array
    {
        return [
            'EventDudeJoinedPosse mills top two of controller deck' => function () {
                $game = $this->shootoutGame();
                $mahogany = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE, '24095');
                Assert::instanceOf(_24095::class, $mahogany, 'mahogany');
                $deckCards = $this->seedDeck($game, 1, 3);
                $top = $deckCards[2];
                $mid = $deckCards[1];
                $bottom = $deckCards[0];
                $discard = $game->getPlayerDiscardName(1);

                $game->world->queueEvent(
                    EventFactory::createDudeJoinedPosseEvent($mahogany->Id, 1, 'leader')
                );
                $game->world->runEvents(true);

                Assert::same($discard, $game->cards->getCard($top->Id)['location'], 'top milled');
                Assert::same($discard, $game->cards->getCard($mid->Id)['location'], 'mid milled');
                Assert::same(
                    $game->getPlayerDeckName(1),
                    $game->cards->getCard($bottom->Id)['location'],
                    'bottom stays'
                );
                Assert::count(2, $game->notifsOfType('cardDiscardedFromDeck'), 'mill notifs');
            },

            'Wrong dude joining does not mill Mahogany controller deck' => function () {
                $game = $this->shootoutGame();
                $mahogany = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE, '24095');
                $other = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE, '24070');
                $this->seedDeck($game, 1, 2);
                $deckBefore = $game->cards->countCardsInLocation($game->getPlayerDeckName(1));

                $game->world->queueEvent(
                    EventFactory::createDudeJoinedPosseEvent($other->Id, 1, 'leader')
                );
                $game->world->runEvents(true);

                Assert::same(
                    $deckBefore,
                    $game->cards->countCardsInLocation($game->getPlayerDeckName(1)),
                    'deck untouched'
                );
                Assert::count(0, $game->notifsOfType('cardDiscardedFromDeck'), 'no mill');
                unset($mahogany);
            },

            'Auto-join as leader mills on stShootoutBegin' => function () {
                $game = $this->shootoutGame();
                $leader = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE, '24095');
                $mark = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24071');
                $deckCards = $this->seedDeck($game, 1, 2);
                $game->globals->set(Game::CALL_OUT_LEADER_ID, $leader->Id);
                $game->globals->set(Game::CALL_OUT_MARK_ID, $mark->Id);
                $game->notify->messages = [];

                $game->stShootoutBegin();

                $discard = $game->getPlayerDiscardName(1);
                Assert::same($discard, $game->cards->getCard($deckCards[1]->Id)['location'], 'top');
                Assert::same($discard, $game->cards->getCard($deckCards[0]->Id)['location'], 'second');
                Assert::same(0, $game->cards->countCardsInLocation($game->getPlayerDeckName(1)), 'deck empty');
                Assert::count(2, $game->notifsOfType('cardDiscardedFromDeck'), 'two milled');
            },

            'actJoinPosse mills when Mahogany joins as backup' => function () {
                $game = $this->shootoutGame();
                $leader = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE, '24070');
                $mahogany = $this->putDude($game, 1, $game->getPlayerHomeName(1), '24095');
                $mark = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24071');
                $deckCards = $this->seedDeck($game, 1, 2);
                $game->globals->set(Game::CALL_OUT_LEADER_ID, $leader->Id);
                $game->globals->set(Game::CALL_OUT_MARK_ID, $mark->Id);
                $game->stShootoutBegin();
                $game->gamestate->transitions = [];
                $game->notify->messages = [];
                $game->activePlayerId = 1;
                $game->currentPlayerId = 1;

                $game->actJoinPosse($mahogany->Id);

                $discard = $game->getPlayerDiscardName(1);
                Assert::same($discard, $game->cards->getCard($deckCards[1]->Id)['location'], 'top');
                Assert::same($discard, $game->cards->getCard($deckCards[0]->Id)['location'], 'second');
                Assert::count(1, $game->notifsOfType('posseJoined'), 'joined');
                Assert::count(2, $game->notifsOfType('cardDiscardedFromDeck'), 'milled');
            },
        ];
    }
}
