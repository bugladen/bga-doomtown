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
use Bga\Games\doomtown\cards\dt2\_24261;

/**
 * Gunslinger token (_24261) — Token • Non-Unique.
 * "Cannot be included in decks. Remove this token from the game after this shootout."
 *
 * Spawn + casualty routing live in _24118_Test; this suite covers the card's own printed
 * facts and the end-of-shootout removal edge cases.
 */
class _24261_Test extends TestCase
{
    public function name(): string
    {
        return '_24261 Gunslinger token';
    }

    public function tests(): array
    {
        return [
            'printed stats and keywords match card art' => fn () => $this->testPrintedStatsAndKeywords(),
            'Non-Unique so several copies can share a posse' => fn () => $this->testNonUnique(),
            'shootout end removes token even if it fled home' => fn () => $this->testRemovedEvenIfFledHome(),
            'shootout end leaves real dudes in the posse alone' => fn () => $this->testRealDudesUntouched(),
            'EventShootoutEnded removes token via card handleEvent' => fn () => $this->testEventShootoutEndedRemovesViaCardHandleEvent(),
            'casualty-removed token does not double-notify on shootout end' => fn () => $this->testAlreadyRemovedTokenDoesNotDoubleNotify(),
        ];
    }

    private function game(): FrameworkActionsGame
    {
        $game = new FrameworkActionsGame();
        $game->seedPlayers([
            1 => ['player_name' => 'Alice', 'player_color' => 'aa0000'],
            2 => ['player_name' => 'Bob', 'player_color' => '0000aa'],
        ]);
        $game->globals->set(Game::DEALER, 1);
        $game->globals->set(Game::PHASE, Game::PHASE_HIGH_NOON);
        $game->globals->set(Game::PASS_COUNT, 0);
        $game->activePlayerId = 1;
        $game->currentPlayerId = 1;
        $game->gamestate->transitions = [];
        $game->notify->messages = [];
        $game->eventRows = [];
        $game->players[1]['player_stash'] = 5;
        $game->players[2]['player_stash'] = 5;

        $game->globals->set(Game::SHOOTOUT_ACTIVE, 1);
        $game->globals->set(Game::SHOOTOUT_LEADER_PLAYER_ID, 1);
        $game->globals->set(Game::SHOOTOUT_MARK_PLAYER_ID, 2);
        $game->globals->set(Game::SHOOTOUT_CALLER_PLAYER_ID, 1);
        $game->globals->set(Game::SHOOTOUT_PASS_COUNT, 0);
        $game->globals->set(Game::SHOOTOUT_STUD_UNTIL_END, '[]');
        $game->globals->set(Game::SHOOTOUT_ALL_DRAW_ROUND, 0);

        return $game;
    }

    private function putDude(FrameworkActionsGame $game, int $playerId, string $location, string $code): Dude
    {
        $dude = $game->createCardInLocation($code, $location, $playerId, $playerId);
        Assert::true($dude instanceof Dude, 'dude seeded');
        $dude->Booted = false;
        $game->updateCardObjectInDb($dude);
        $game->world->addCardToWorld($dude);

        return $dude;
    }

    public function testPrintedStatsAndKeywords(): void
    {
        $card = new _24261();
        Assert::same('24261', $card->Code, 'Code');
        Assert::same('Gunslinger', $card->Title, 'Title');
        Assert::same('Spades1', $card->Value, 'Value');
        Assert::same(1, $card->Rank, 'Rank');
        Assert::same(0, $card->Cost, 'Cost');
        Assert::same(2, $card->Bullets, 'Bullets (2-stud)');
        Assert::same(0, $card->Influence, 'Influence');
        Assert::same(0, $card->Upkeep, 'Upkeep');
        Assert::same('Stud', $card->Shooter, 'Shooter');
        Assert::true($card->hasKeyword('Token'), 'Token keyword');
        Assert::true($card->hasKeyword('Non-Unique'), 'Non-Unique keyword');
        Assert::contains('Cannot be included in decks', $card->Text, 'deck exclusion text');
    }

    public function testNonUnique(): void
    {
        $token = new _24261();
        Assert::false($token->isUnique(), 'token is not Unique');

        $dude = new _24095();
        Assert::true($dude->isUnique(), 'a normal dude stays Unique');
    }

    public function testRemovedEvenIfFledHome(): void
    {
        // WHY: the token can flee to Home mid-shootout; removal keys on Code, not on location,
        // so it must still leave the game at shootout end.
        $game = $this->game();
        $shootoutLoc = Game::LOCATION_TOWN_SQUARE;
        $game->globals->set(Game::SHOOTOUT_LOCATION, $shootoutLoc);
        $game->globals->set(Game::SHOOTOUT_LEADER_POSSE, '[]');
        $game->globals->set(Game::SHOOTOUT_MARK_POSSE, '[]');

        $token = $game->spawnGunslingerTokenInPosse(1, $shootoutLoc);
        $game->moveCard($token->Id, 'Home-1', 1, $token);

        $game->notify->messages = [];
        $game->stShootoutEnd();

        Assert::same('removed', $game->getCardObjectFromDb($token->Id)->Location, 'fled token removed');
        $types = array_map(static fn (array $m) => $m['type'], $game->notify->messages);
        Assert::true(in_array('tokenRemovedFromGame', $types, true), 'tokenRemovedFromGame notified');
    }

    public function testRealDudesUntouched(): void
    {
        $game = $this->game();
        $shootoutLoc = Game::LOCATION_TOWN_SQUARE;
        $game->globals->set(Game::SHOOTOUT_LOCATION, $shootoutLoc);

        $leaderDude = $this->putDude($game, 1, $shootoutLoc, '24095');
        $game->globals->set(Game::SHOOTOUT_LEADER_POSSE, json_encode([$leaderDude->Id]));
        $game->globals->set(Game::SHOOTOUT_MARK_POSSE, '[]');

        $token = $game->spawnGunslingerTokenInPosse(1, $shootoutLoc);
        $game->stShootoutEnd();

        Assert::same('removed', $game->getCardObjectFromDb($token->Id)->Location, 'token removed');
        Assert::same(
            $shootoutLoc,
            $game->getCardObjectFromDb($leaderDude->Id)->Location,
            'real dude stays at the shootout location'
        );
    }

    public function testEventShootoutEndedRemovesViaCardHandleEvent(): void
    {
        $game = $this->game();
        $shootoutLoc = Game::LOCATION_TOWN_SQUARE;
        $game->globals->set(Game::SHOOTOUT_LOCATION, $shootoutLoc);
        $game->globals->set(Game::SHOOTOUT_LEADER_POSSE, '[]');
        $game->globals->set(Game::SHOOTOUT_MARK_POSSE, '[]');

        $token = $game->spawnGunslingerTokenInPosse(1, $shootoutLoc);
        $game->notify->messages = [];

        $game->world->queueEvent(EventFactory::createShootoutEndedEvent($shootoutLoc, 1, 2));
        $game->world->runEvents(true);

        Assert::same('removed', $game->getCardObjectFromDb($token->Id)->Location, 'token removed by handleEvent');
        $types = array_map(static fn (array $m) => $m['type'], $game->notify->messages);
        Assert::true(in_array('tokenRemovedFromGame', $types, true), 'tokenRemovedFromGame notified');
    }

    public function testAlreadyRemovedTokenDoesNotDoubleNotify(): void
    {
        $game = $this->game();
        $shootoutLoc = Game::LOCATION_TOWN_SQUARE;
        $game->globals->set(Game::SHOOTOUT_LOCATION, $shootoutLoc);
        $game->globals->set(Game::SHOOTOUT_LEADER_POSSE, '[]');
        $game->globals->set(Game::SHOOTOUT_MARK_POSSE, '[]');

        $token = $game->spawnGunslingerTokenInPosse(1, $shootoutLoc);
        // Simulate casualty removal before the shootout ends.
        $game->world->queueEvent(EventFactory::createDudeDiscardedEvent(1, $token->Id, $shootoutLoc, 0, false));
        $game->world->runEvents(true);
        Assert::same('removed', $game->getCardObjectFromDb($token->Id)->Location, 'removed on casualty');

        $game->notify->messages = [];
        $game->stShootoutEnd();

        $removedNotifs = array_filter(
            $game->notify->messages,
            static fn (array $m) => $m['type'] === 'tokenRemovedFromGame'
        );
        Assert::same(0, count($removedNotifs), 'no duplicate tokenRemovedFromGame notification');
    }
}
