<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Dt2;

use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Deed;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\dt2\_24118;
use Bga\Games\doomtown\cards\dt2\_24261;
use Bga\Games\doomtown\cards\dt2\actions\Action_24118;

/**
 * Shane & Graves Security (_24118) — Controller Shootout, Boot:
 * A 2-stud Gunslinger token joins your posse at a nearby deed.
 */
class _24118_Test extends TestCase
{
    public function name(): string
    {
        return '_24118 Shane & Graves Security';
    }

    public function tests(): array
    {
        return [
            'printed stats and Shootout action' => fn () => $this->testPrintedStatsAndAction(),
            'available at self and adjacent deed only' => fn () => $this->testAvailableAtSelfAndAdjacentDeedOnly(),
            'confirm boots deed, spawns Gunslinger token, marks Used, removes after shootout' => fn () => $this->testConfirmBootsDeedSpawnsTokenAndMarksUsed(),
            'token casualty removed from game instead of Discard or Boot Hill' => fn () => $this->testTokenCasualtyRemovedInsteadOfDiscardOrBootHill(),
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

        return $game;
    }

    private function shootoutGame(): FrameworkActionsGame
    {
        $game = $this->game();
        $game->globals->set(Game::SHOOTOUT_ACTIVE, 1);
        $game->globals->set(Game::SHOOTOUT_LEADER_PLAYER_ID, 1);
        $game->globals->set(Game::SHOOTOUT_MARK_PLAYER_ID, 2);
        $game->globals->set(Game::SHOOTOUT_CALLER_PLAYER_ID, 1);
        $game->globals->set(Game::SHOOTOUT_PASS_COUNT, 0);
        $game->globals->set(Game::SHOOTOUT_STUD_UNTIL_END, '[]');
        $game->globals->set(Game::SHOOTOUT_ALL_DRAW_ROUND, 0);

        return $game;
    }

    private function putDeed(
        FrameworkActionsGame $game,
        int $ownerId,
        int $controllerId,
        string $streetLocation,
        string $code,
        int $order = 1
    ): Deed {
        $deed = $game->createCardInLocation($code, $streetLocation, $ownerId, $controllerId);
        Assert::true($deed instanceof Deed, 'deed seeded');
        $game->cards->moveCard($deed->Id, $streetLocation, $order);
        $deed->Booted = false;
        $game->updateCardObjectInDb($deed);
        $game->world->addCardToWorld($deed);

        return $deed;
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
        $game->updateCardObjectInDb($dude);
        $game->world->addCardToWorld($dude);

        return $dude;
    }

    private function findAction(_24118 $deed): Action_24118
    {
        foreach ($deed->getActions() as $action) {
            if ($action instanceof Action_24118) {
                return $action;
            }
        }
        Assert::true(false, 'Action_24118 must exist on _24118');
        throw new \RuntimeException('Unreachable');
    }

    public function testPrintedStatsAndAction(): void
    {
        $card = new _24118();
        Assert::same('24118', $card->Code, 'Code');
        Assert::same('Diams5', $card->Value, 'Value');
        Assert::same(5, $card->Rank, 'Rank');
        Assert::same(2, $card->Cost, 'Cost');
        Assert::same(1, $card->Control, 'Control');
        Assert::same(1, $card->Production, 'Production');
        Assert::true($card->hasKeyword('Private'), 'Private keyword');
        $action = $this->findAction($card);
        Assert::true($action->isShootoutAction(), 'isShootoutAction');
    }

    public function testAvailableAtSelfAndAdjacentDeedOnly(): void
    {
        $game = $this->shootoutGame();
        $sgs = $this->putDeed($game, 1, 1, 'StreetLeft-1', '24118', 1);
        Assert::instanceOf(_24118::class, $sgs, 'sgs deed');
        $adjDeed = $this->putDeed($game, 1, 1, 'StreetLeft-1', '24113', 2);
        $farDeed = $this->putDeed($game, 1, 1, 'StreetLeft-1', '24114', 3);
        $oppDeed = $this->putDeed($game, 2, 2, 'StreetLeft-2', '24112', 1);

        $action = $this->findAction($sgs);

        // At Shane & Graves Security itself → available.
        $game->globals->set(Game::SHOOTOUT_LOCATION, 'Deed-' . $sgs->Id);
        Assert::true($action->isAvailableToPlayer(1, $game), 'available at self deed');
        Assert::false($action->isAvailableToPlayer(2, $game), 'not available to non-controller');

        // At adjacent deed → available.
        $game->globals->set(Game::SHOOTOUT_LOCATION, 'Deed-' . $adjDeed->Id);
        Assert::true($action->isAvailableToPlayer(1, $game), 'available at adjacent deed');

        // At non-adjacent deed on same street → NOT available.
        $game->globals->set(Game::SHOOTOUT_LOCATION, 'Deed-' . $farDeed->Id);
        Assert::false($action->isAvailableToPlayer(1, $game), 'not available at non-adjacent deed');

        // At opponent's deed → NOT available.
        $game->globals->set(Game::SHOOTOUT_LOCATION, 'Deed-' . $oppDeed->Id);
        Assert::false($action->isAvailableToPlayer(1, $game), 'not available at opponent deed');

        // At Town Square (adjacent, but not a deed) → NOT available.
        $game->globals->set(Game::SHOOTOUT_LOCATION, 'TownSquare');
        Assert::false($action->isAvailableToPlayer(1, $game), 'not available at Town Square');

        // At Home (adjacent, but not a deed) → NOT available.
        $game->globals->set(Game::SHOOTOUT_LOCATION, 'Home-1');
        Assert::false($action->isAvailableToPlayer(1, $game), 'not available at Home');

        // Booted → NOT available even at self deed.
        $game->globals->set(Game::SHOOTOUT_LOCATION, 'Deed-' . $sgs->Id);
        $sgs->Booted = true;
        $game->updateCardObjectInDb($sgs);
        Assert::false($action->isAvailableToPlayer(1, $game), 'not available when booted');
    }

    public function testConfirmBootsDeedSpawnsTokenAndMarksUsed(): void
    {
        $game = $this->shootoutGame();
        $sgs = $this->putDeed($game, 1, 1, 'StreetLeft-1', '24118', 1);
        Assert::instanceOf(_24118::class, $sgs, 'sgs deed');
        $adjDeed = $this->putDeed($game, 1, 1, 'StreetLeft-1', '24113', 2);
        $shootoutLoc = 'Deed-' . $adjDeed->Id;
        $game->globals->set(Game::SHOOTOUT_LOCATION, $shootoutLoc);

        $leaderDude = $this->putDude($game, 1, $shootoutLoc, '24095');
        $markDude = $this->putDude($game, 2, $shootoutLoc, '24094');
        $game->globals->set(Game::SHOOTOUT_LEADER_POSSE, json_encode([$leaderDude->Id]));
        $game->globals->set(Game::SHOOTOUT_MARK_POSSE, json_encode([$markDude->Id]));

        $action = $this->findAction($sgs);
        $action->resolveConfirm($game);

        // Deed is booted and action is Used.
        $reloadedSgs = $game->getCardObjectFromDb($sgs->Id);
        Assert::instanceOf(_24118::class, $reloadedSgs, 'reloaded sgs');
        Assert::true($reloadedSgs->Booted, 'deed booted');
        $reloadedAction = $this->findAction($reloadedSgs);
        Assert::true($reloadedAction->Used, 'action marked Used');
        $actionsArr = $reloadedSgs->getActionsArray($game);
        Assert::false($actionsArr[0]['available'], 'hover shows unavailable');

        // Posse now includes the Gunslinger token.
        $leaderPosse = $game->getPosseIds(Game::SHOOTOUT_LEADER_POSSE);
        Assert::same(2, count($leaderPosse), 'leader posse has 2 dudes');
        $tokenId = $leaderPosse[1];
        $token = $game->getCardObjectFromDb($tokenId);
        Assert::instanceOf(_24261::class, $token, 'spawned card is Gunslinger token');
        Assert::same($shootoutLoc, $token->Location, 'token is at shootout location');
        Assert::same(2, $token->Bullets, 'token has 2 bullets');
        Assert::same('Stud', $token->Shooter, 'token is a Stud');

        // Expected notifications fired.
        $notifTypes = array_map(static fn (array $m) => $m['type'], $game->notify->messages);
        Assert::true(in_array('tokenEnteredPlay', $notifTypes, true), 'tokenEnteredPlay notified');
        Assert::true(in_array('posseFormed', $notifTypes, true), 'posseFormed notified');
        Assert::true(in_array('actionUsed', $notifTypes, true), 'actionUsed notified');

        // Shootout end removes the Gunslinger token from the game.
        $game->notify->messages = [];
        $game->stShootoutEnd();
        $afterToken = $game->getCardObjectFromDb($tokenId);
        Assert::same('removed', $afterToken->Location, 'token removed from game after shootout');
        $endNotifTypes = array_map(static fn (array $m) => $m['type'], $game->notify->messages);
        Assert::true(in_array('tokenRemovedFromGame', $endNotifTypes, true), 'tokenRemovedFromGame notified');

        // Nightfall refresh restores Used → false.
        $game->world->buildWorld();
        $game->world->queueEvent(EventFactory::createNightfallRefreshEvent(1));
        $game->world->runEvents(true);
        $refreshed = $game->getCardObjectFromDb($sgs->Id);
        Assert::instanceOf(_24118::class, $refreshed, 'refreshed sgs');
        $refreshedAction = $this->findAction($refreshed);
        Assert::false($refreshedAction->Used, 'Nightfall clears Used');
        Assert::true($refreshed->getActionsArray($game)[0]['available'], 'hover available after Nightfall');
    }

    public function testTokenCasualtyRemovedInsteadOfDiscardOrBootHill(): void
    {
        $game = $this->shootoutGame();
        $sgs = $this->putDeed($game, 1, 1, 'StreetLeft-1', '24118', 1);
        $shootoutLoc = 'Deed-' . $sgs->Id;
        $game->globals->set(Game::SHOOTOUT_LOCATION, $shootoutLoc);
        $game->globals->set(Game::SHOOTOUT_LEADER_POSSE, '[]');
        $game->globals->set(Game::SHOOTOUT_MARK_POSSE, '[]');

        $token1 = $game->spawnGunslingerTokenInPosse(1, $shootoutLoc);
        $token2 = $game->spawnGunslingerTokenInPosse(1, $shootoutLoc);

        // Discard token1 → removed, not in Discard-1.
        $game->world->queueEvent(EventFactory::createDudeDiscardedEvent(1, $token1->Id, $shootoutLoc, 0, false));
        $game->world->runEvents(true);
        Assert::same('removed', $game->getCardObjectFromDb($token1->Id)->Location, 'discarded token removed');
        Assert::same([], $game->getCardPropertiesInPlayerDiscard(1), 'token not in discard pile');

        // Ace token2 → removed, not in BootHill-1.
        $game->world->queueEvent(EventFactory::createDudeAcedEvent(1, $token2->Id, $shootoutLoc, 0, false));
        $game->world->runEvents(true);
        Assert::same('removed', $game->getCardObjectFromDb($token2->Id)->Location, 'aced token removed');
    }
}
