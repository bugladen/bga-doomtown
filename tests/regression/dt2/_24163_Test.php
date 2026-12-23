<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Dt2;

use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States\dt2\State_shootout24163;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\dt2\_24163;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;

class _24163_Test extends TestCase
{
    public function name(): string
    {
        return 'DT2 _24163 Pinto';
    }

    public function tests(): array
    {
        return [
            'metadata & Horse keyword' => fn() => $this->testMetadata(),
            'availability gates' => fn() => $this->testAvailabilityGates(),
            'join from outside without booting host & Nightfall refresh' => fn() => $this->testJoinUnbootedHostAndNightfallRefresh(),
            'join from outside even when host is already booted' => fn() => $this->testJoinAlreadyBootedHost(),
            'two copies resolve exact CHOSEN_ACTION' => fn() => $this->testTwoCopiesResolveExactChosenAction(),
        ];
    }

    private function makeGame(): FrameworkActionsGame
    {
        $game = new FrameworkActionsGame();
        $game->seedPlayers([
            1 => ['player_name' => 'Leader', 'player_color' => 'aa0000'],
            2 => ['player_name' => 'Mark', 'player_color' => '0000aa'],
        ]);
        $game->activePlayerId = 1;
        $game->globals->set(Game::DEALER, 1);
        $game->globals->set(Game::PHASE, Game::PHASE_HIGH_NOON);
        $game->globals->set(Game::SHOOTOUT_ACTIVE, 1);
        $game->globals->set(Game::SHOOTOUT_LEADER_PLAYER_ID, 1);
        $game->globals->set(Game::SHOOTOUT_MARK_PLAYER_ID, 2);
        $game->globals->set(Game::SHOOTOUT_LOCATION, Game::LOCATION_TOWN_SQUARE);
        $game->globals->set(Game::SHOOTOUT_PASS_COUNT, 0);
        $game->globals->set(Game::CHOSEN_ACTION, '');

        return $game;
    }

    private function addDude(FrameworkActionsGame $game, string $code, int $playerId, string $location): Dude
    {
        $dude = $game->createCardInLocation($code, $location, $playerId, $playerId);
        Assert::true($dude instanceof Dude, 'created card is a Dude');
        /** @var Dude $dude */
        $dude->ControllerId = $playerId;
        $game->updateCardObjectInDb($dude);

        return $dude;
    }

    private function attachPinto(FrameworkActionsGame $game, Dude $host, int $playerId): _24163
    {
        $attachLoc = $game->getDudeAttachmentLocationName($host->Id);
        $horse = $game->createCardInLocation('24163', $attachLoc, $playerId, $host->Id);
        Assert::true($horse instanceof _24163, 'created card is Pinto');
        /** @var _24163 $horse */
        $horse->ControllerId = $playerId;
        $game->updateCardObjectInDb($horse);
        $game->refreshDudeAttachmentBonuses($host, $horse->Id);

        return $horse;
    }

    public function testMetadata(): void
    {
        $horse = new _24163();

        Assert::same('24163', $horse->Code, 'Code is 24163');
        Assert::same('Pinto', $horse->Title, 'Title is Pinto');
        Assert::same(2, $horse->Cost, 'Cost is 2');
        Assert::same('Hearts', $horse->Suit, 'Suit is Hearts');
        Assert::same(7, $horse->Rank, 'Rank is 7');
        Assert::same('Hearts7', $horse->Value, 'Value is Hearts7');
        Assert::same(['Horse'], $horse->Keywords, 'Keywords is [Horse]');
        Assert::same(null, $horse->Bullets, 'no printed Bullets');
        Assert::same(null, $horse->Influence, 'no printed Influence');
        Assert::same(null, $horse->Control, 'no printed Control');
        Assert::same('', $horse->Shooter, 'no printed Shooter');
        Assert::count(1, $horse->getActions(), 'Pinto has 1 action');
    }

    public function testAvailabilityGates(): void
    {
        $game = $this->makeGame();
        $inPosse = $this->addDude($game, '24041', 1, Game::LOCATION_TOWN_SQUARE);
        $outside = $this->addDude($game, '24042', 1, 'Home-1');
        $enemy = $this->addDude($game, '24043', 2, Game::LOCATION_TOWN_SQUARE);
        $game->globals->set(Game::SHOOTOUT_LEADER_POSSE, [$inPosse->Id]);
        $game->globals->set(Game::SHOOTOUT_MARK_POSSE, [$enemy->Id]);

        // In hand: never available
        $inHand = $game->createCardInLocation('24163', 'Hand-1', 1, 1);
        Assert::true($inHand instanceof _24163, 'created in-hand Pinto');
        /** @var _24163 $inHand */
        Assert::false($inHand->getActions()[0]->isAvailableToPlayer(1, $game), 'in-hand Pinto is not available');

        // Attached to dude outside posse: available
        $horse = $this->attachPinto($game, $outside, 1);
        $action = $horse->getActions()[0];
        Assert::true($action->isAvailableToPlayer(1, $game), 'available when unbooted host is outside posse');
        Assert::false($action->isAvailableToPlayer(2, $game), 'not available to opponent');

        // Host booted outside posse: still available
        $outside->Booted = true;
        $game->updateCardObjectInDb($outside);
        Assert::true($action->isAvailableToPlayer(1, $game), 'available even when host is booted');

        // Pinto booted: not available
        $horse->Booted = true;
        $game->updateCardObjectInDb($horse);
        Assert::false($action->isAvailableToPlayer(1, $game), 'not available when Pinto itself is booted');
        $horse->Booted = false;
        $game->updateCardObjectInDb($horse);

        // Host already in posse: not available (no secondary effect)
        $game->globals->set(Game::SHOOTOUT_LEADER_POSSE, json_encode([$inPosse->Id, $outside->Id]));
        Assert::false($action->isAvailableToPlayer(1, $game), 'not available when host is already in posse');
    }

    public function testJoinUnbootedHostAndNightfallRefresh(): void
    {
        $game = $this->makeGame();
        $inPosse = $this->addDude($game, '24041', 1, Game::LOCATION_TOWN_SQUARE);
        $outside = $this->addDude($game, '24042', 1, 'Home-1');
        $enemy = $this->addDude($game, '24043', 2, Game::LOCATION_TOWN_SQUARE);
        $game->globals->set(Game::SHOOTOUT_LEADER_POSSE, [$inPosse->Id]);
        $game->globals->set(Game::SHOOTOUT_MARK_POSSE, [$enemy->Id]);

        $horse = $this->attachPinto($game, $outside, 1);
        $action = $horse->getActions()[0];

        $game->transitionToChosenShootoutAction($action);
        Assert::same(['24163'], $game->gamestate->transitions, 'transitionToChosenShootoutAction routes to 24163');

        $game->globals->set(Game::CHOSEN_ACTION, $action->Id);
        $state = new State_shootout24163($game);
        $state->actConfirm24163();

        $freshHorse = $game->getCardObjectFromDb($horse->Id);
        $freshHost = $game->getCardObjectFromDb($outside->Id);
        Assert::true($freshHorse instanceof _24163 && $freshHorse->Booted, 'Pinto is booted');
        Assert::true($freshHost instanceof Dude && !$freshHost->Booted, 'host dude joins without booting');
        Assert::same(Game::LOCATION_TOWN_SQUARE, $freshHost->Location, 'host moved to shootout location');
        Assert::true($game->isDudeInPlayerPosse($outside->Id, 1), 'host added to leader posse');

        $freshAction = $freshHorse->getActionById($action->Id);
        Assert::true($freshAction !== null && $freshAction->Used, 'action marked Used');
        Assert::false($freshHorse->getActionsArray($game)[0]['available'], 'hover reports available: false');

        $usedNotifs = array_values(array_filter(
            $game->notify->messages,
            static fn(array $m): bool => $m['type'] === 'actionUsed' && ($m['args']['used'] ?? null) === true
        ));
        Assert::true(count($usedNotifs) >= 1, 'actionUsed notification emitted');

        // Nightfall refresh clears Used
        $game->world->buildWorld();
        $game->world->addCardToWorld($freshHorse);
        $game->world->queueEvent(EventFactory::createNightfallRefreshEvent(1));
        $game->world->runEvents(true);

        $refreshed = $game->getCardObjectFromDb($horse->Id);
        Assert::true($refreshed instanceof _24163, 'reloaded Pinto');
        /** @var _24163 $refreshed */
        Assert::false($refreshed->getActions()[0]->Used, 'Nightfall refresh clears Used');
        Assert::true($refreshed->getActionsArray($game)[0]['available'], 'hover reports available: true after Nightfall');
    }

    public function testJoinAlreadyBootedHost(): void
    {
        $game = $this->makeGame();
        $inPosse = $this->addDude($game, '24041', 1, Game::LOCATION_TOWN_SQUARE);
        $outside = $this->addDude($game, '24042', 1, 'Home-1');
        $outside->Booted = true;
        $game->updateCardObjectInDb($outside);
        $enemy = $this->addDude($game, '24043', 2, Game::LOCATION_TOWN_SQUARE);
        $game->globals->set(Game::SHOOTOUT_LEADER_POSSE, [$inPosse->Id]);
        $game->globals->set(Game::SHOOTOUT_MARK_POSSE, [$enemy->Id]);

        $horse = $this->attachPinto($game, $outside, 1);
        $action = $horse->getActions()[0];
        $game->globals->set(Game::CHOSEN_ACTION, $action->Id);

        $state = new State_shootout24163($game);
        $state->actConfirm24163();

        $freshHorse = $game->getCardObjectFromDb($horse->Id);
        $freshHost = $game->getCardObjectFromDb($outside->Id);
        Assert::true($freshHorse instanceof _24163 && $freshHorse->Booted, 'Pinto is booted');
        Assert::true($freshHost instanceof Dude && $freshHost->Booted, 'already-booted host remains booted');
        Assert::same(Game::LOCATION_TOWN_SQUARE, $freshHost->Location, 'booted host moved to shootout location');
        Assert::true($game->isDudeInPlayerPosse($outside->Id, 1), 'booted host added to leader posse');

        // Attempting to confirm again when host is already in posse throws
        $horse->Booted = false;
        $game->updateCardObjectInDb($horse);
        Assert::throws(
            static fn() => $action->resolveConfirm($game),
            'already in your posse',
            'rejects when host is already in posse'
        );
    }

    public function testTwoCopiesResolveExactChosenAction(): void
    {
        $game = $this->makeGame();
        $inPosse = $this->addDude($game, '24041', 1, Game::LOCATION_TOWN_SQUARE);
        $hostA = $this->addDude($game, '24042', 1, 'Home-1');
        $hostB = $this->addDude($game, '24044', 1, 'Home-1');
        $enemy = $this->addDude($game, '24043', 2, Game::LOCATION_TOWN_SQUARE);
        $game->globals->set(Game::SHOOTOUT_LEADER_POSSE, [$inPosse->Id]);
        $game->globals->set(Game::SHOOTOUT_MARK_POSSE, [$enemy->Id]);

        $pintoA = $this->attachPinto($game, $hostA, 1);
        $pintoB = $this->attachPinto($game, $hostB, 1);

        $actionB = $pintoB->getActions()[0];
        $game->globals->set(Game::CHOSEN_ACTION, $actionB->Id);

        $state = new State_shootout24163($game);
        $state->actConfirm24163();

        $freshA = $game->getCardObjectFromDb($pintoA->Id);
        $freshB = $game->getCardObjectFromDb($pintoB->Id);
        Assert::true($freshA instanceof _24163 && !$freshA->Booted, 'first Pinto stays unbooted');
        Assert::true($freshB instanceof _24163 && $freshB->Booted, 'chosen second Pinto is booted');
        Assert::false($game->isDudeInPlayerPosse($hostA->Id, 1), 'first host did not join posse');
        Assert::true($game->isDudeInPlayerPosse($hostB->Id, 1), 'chosen second host joined posse');
    }
}
