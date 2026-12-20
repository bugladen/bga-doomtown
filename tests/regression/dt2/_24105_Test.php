<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Dt2;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States\dt2\State_highNoon24105;
use Bga\Games\doomtown\States\dt2\State_highNoon24105Mode;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Card;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\dt2\_24105;
use Bga\Games\doomtown\cards\dt2\actions\Action_24105;
use Bga\Games\doomtown\world\events\Event;
use Bga\Games\doomtown\world\events\EventCardInfluenceChanged;

/**
 * The Mayor's Office (_24105) — Private Government deed:
 * Controller Noon, Boot: Give +1 or -1 influence to a nearby dude.
 */
final class _24105_Test extends TestCase
{
    public function name(): string
    {
        return "_24105 The Mayor's Office";
    }

    public function tests(): array
    {
        return [
            'metadata, Private seat, and hover action' => fn() => $this->testMetadataAndPrivateSeat(),
            'nearby targeting and availability' => fn() => $this->testNearbyTargetingAndAvailability(),
            'street Actin discovery, getArgs, and step-2 Back' => fn() => $this->testStreetActinDiscoveryAndStateArgs(),
            '+1 influence resolve and Nightfall refresh' => fn() => $this->testPlusInfluenceResolveAndNightfallRefresh(),
            '-1 influence on opposing nearby dude' => fn() => $this->testMinusInfluenceOnOpposingNearbyDude(),
        ];
    }

    private function makeGame(): FrameworkActionsGame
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

        $game->createCardInLocation('24012', $game->getPlayerHomeName(1), 1, 1);
        $game->createCardInLocation('24009', $game->getPlayerHomeName(2), 2, 2);

        return $game;
    }

    private function putDeed(FrameworkActionsGame $game, int $ownerId, ?int $controllerId = null): _24105
    {
        $street = $game->getPlayerStreetLeftName($ownerId);
        $card = $game->createCardInLocation('24105', $street, $ownerId, $controllerId ?? $ownerId);
        Assert::true($card instanceof _24105, 'Expected _24105 Deed');
        $game->cards->moveCard($card->Id, $street, 1);
        $card->Location = $street;
        $game->updateCardObjectInDb($card);

        return $card;
    }

    public function testMetadataAndPrivateSeat(): void
    {
        $game = $this->makeGame();
        $deed = $this->putDeed($game, 1, 1);

        Assert::same('24105', $deed->Code, 'Code');
        Assert::same("The Mayor's Office", $deed->Title, 'Title');
        Assert::same(4, $deed->Cost, 'Cost');
        Assert::same(2, $deed->Control, 'Control');
        Assert::same(2, $deed->Production, 'Production');
        Assert::true($deed->hasKeyword('Private'), 'Private keyword');
        Assert::true($deed->hasKeyword('Government'), 'Government keyword');
        Assert::true($game->isPrivateLocation($game->getDeedLocationName($deed->Id)), 'Private deed seat');

        $props = $deed->getPropertyArray($game);
        Assert::same(1, count($props['actions']), 'One hover action');
        Assert::true($props['actions'][0]['available'], 'Action initially available');
    }

    public function testNearbyTargetingAndAvailability(): void
    {
        $game = $this->makeGame();
        $deed = $this->putDeed($game, 1, 1);
        $seat = $game->getDeedLocationName($deed->Id);
        $action = $deed->getActions()[0];
        Assert::true($action instanceof Action_24105, 'Expected Action_24105');

        // Opponent's Home is not adjacent to player 1's in-town deed.
        $farDude = $game->createCardInLocation('24078', $game->getPlayerHomeName(2), 2, 2);
        Assert::false($action->isAvailableToPlayer(1, $game), 'Unavailable with no nearby dudes');

        // Dudes at this deed, own Home (adjacent on street), and Town Square (adjacent to in-town deeds) are nearby.
        $hereDude = $game->createCardInLocation('24078', $seat, 1, 1);
        $homeDude = $game->createCardInLocation('24079', $game->getPlayerHomeName(1), 1, 1);
        $tsDude = $game->createCardInLocation('24081', Game::LOCATION_TOWN_SQUARE, 2, 2);

        $eligibleIds = array_map(static fn(Dude $d) => $d->Id, $action->getEligibleTargets($game));
        Assert::true(in_array($hereDude->Id, $eligibleIds, true), 'Dude at deed is nearby');
        Assert::true(in_array($homeDude->Id, $eligibleIds, true), 'Dude at adjacent Home is nearby');
        Assert::true(in_array($tsDude->Id, $eligibleIds, true), 'Dude at Town Square is nearby');
        Assert::false(in_array($farDude->Id, $eligibleIds, true), 'Dude at opponent Home is not nearby');

        Assert::true($action->isAvailableToPlayer(1, $game), 'Available to controller');
        Assert::false($action->isAvailableToPlayer(2, $game), 'Unavailable to non-controller');

        // Booted deed is unavailable.
        $deed->Booted = true;
        $game->updateCardObjectInDb($deed);
        Assert::false($action->isAvailableToPlayer(1, $game), 'Unavailable when booted');
    }

    public function testStreetActinDiscoveryAndStateArgs(): void
    {
        $game = $this->makeGame();
        $deed = $this->putDeed($game, 1, 1);
        $tsDude = $game->createCardInLocation('24078', Game::LOCATION_TOWN_SQUARE, 1, 1);
        $action = $deed->getActions()[0];

        $game->actHighNoonActinChosen($action->Id);
        Assert::same('24105', end($game->gamestate->transitions), 'Actin transitions to 24105');

        $state1 = new State_highNoon24105($game);
        $args1 = $state1->getArgs();
        Assert::same([$tsDude->Id], $args1['actinDudeIds'], 'Step 1 eligible ids');
        Assert::same($deed->Id, $args1['deedId'], 'Step 1 deedId');

        // Reject non-nearby dude.
        $farDude = $game->createCardInLocation('24079', $game->getPlayerHomeName(2), 2, 2);
        $threw = false;
        try {
            $state1->actSelectActinDude($farDude->Id);
        } catch (UserException) {
            $threw = true;
        }
        Assert::true($threw, 'Rejects non-nearby dude');

        // Step 1 stashes target without booting and transitions to mode.
        $state1->actSelectActinDude($tsDude->Id);
        Assert::same('mode', end($game->gamestate->transitions), 'Step 1 transitions to mode');
        $reloadedDeed = $game->getCardObjectFromDb($deed->Id);
        Assert::true($reloadedDeed instanceof _24105, 'Reloaded deed');
        Assert::same($tsDude->Id, $reloadedDeed->TargetDudeId, 'TargetDudeId stashed');
        Assert::false($reloadedDeed->Booted, 'Deed not booted on target pick');

        $state2 = new State_highNoon24105Mode($game);
        $args2 = $state2->getArgs();
        Assert::same($tsDude->Id, $args2['targetDudeId'], 'Step 2 targetDudeId');
        Assert::same($deed->Id, $args2['deedId'], 'Step 2 deedId');
        Assert::same($tsDude->ModifiedInfluence, $args2['influence'], 'Step 2 influence');

        // Step 2 Back clears TargetDudeId and returns to step 1 without booting.
        $state2->actBack();
        Assert::same('back', end($game->gamestate->transitions), 'Step 2 Back transitions to back');
        $reloadedDeed = $game->getCardObjectFromDb($deed->Id);
        Assert::true($reloadedDeed instanceof _24105, 'Reloaded deed after Back');
        Assert::same(0, $reloadedDeed->TargetDudeId, 'TargetDudeId cleared on Back');
        Assert::false($reloadedDeed->Booted, 'Deed still unbooted after Back');
    }

    public function testPlusInfluenceResolveAndNightfallRefresh(): void
    {
        $game = $this->makeGame();
        $deed = $this->putDeed($game, 1, 1);
        $seat = $game->getDeedLocationName($deed->Id);
        $dude = $game->createCardInLocation('24078', $seat, 1, 1);
        $baseInfluence = $dude->ModifiedInfluence;

        $seenInfluenceEvents = [];
        $game->world->buildWorld();
        $spy = new class($seenInfluenceEvents) extends Card {
            /** @var array<int, EventCardInfluenceChanged> */
            public array $events;

            /** @param array<int, EventCardInfluenceChanged> $events */
            public function __construct(array &$events)
            {
                parent::__construct();
                $this->Id = 999991;
                $this->events = &$events;
            }

            public function handleEvent(Event $event): void
            {
                if ($event instanceof EventCardInfluenceChanged) {
                    $this->events[] = $event;
                }
            }
        };
        $game->world->addCardToWorld($spy);

        $state1 = new State_highNoon24105($game);
        $state1->actSelectActinDude($dude->Id);

        $game->notify->messages = [];
        $state2 = new State_highNoon24105Mode($game);
        $state2->actPlusInfluence24105();

        $reloadedDeed = $game->getCardObjectFromDb($deed->Id);
        Assert::true($reloadedDeed instanceof _24105, 'Reloaded deed');
        Assert::true($reloadedDeed->Booted, 'Deed booted on resolve');
        Assert::true($reloadedDeed->getActions()[0]->Used, 'Action marked Used');
        Assert::false($reloadedDeed->getPropertyArray($game)['actions'][0]['available'], 'Hover shows Used');

        $reloadedDude = $game->getCardObjectFromDb($dude->Id);
        Assert::true($reloadedDude instanceof Dude, 'Reloaded dude');
        Assert::same(1, $reloadedDude->TurnInfluence, 'TurnInfluence +1');
        Assert::same($baseInfluence + 1, $reloadedDude->ModifiedInfluence, 'ModifiedInfluence +1');

        Assert::same(1, count($seenInfluenceEvents), 'One EventCardInfluenceChanged fired');
        Assert::same($dude->Id, $seenInfluenceEvents[0]->cardId, 'Event cardId');
        Assert::same($deed->Id, $seenInfluenceEvents[0]->sourceId, 'Event sourceId');

        $bootNotifs = array_values(array_filter(
            $game->notify->messages,
            static fn(array $n) => $n['type'] === 'cardBooted'
        ));
        Assert::same(1, count($bootNotifs), 'Exactly one cardBooted notify');

        $usedNotifs = array_values(array_filter(
            $game->notify->messages,
            static fn(array $n) => $n['type'] === 'actionUsed' && ($n['args']['used'] ?? false) === true
        ));
        Assert::same(1, count($usedNotifs), 'One actionUsed notify');

        $infNotifs = array_values(array_filter(
            $game->notify->messages,
            static fn(array $n) => $n['type'] === 'dudeInfluenceChanged'
        ));
        Assert::same(1, count($infNotifs), 'One dudeInfluenceChanged notify');
        Assert::same(1, $infNotifs[0]['args']['player_id'], 'Notify targets controller 1');

        // Nightfall refresh clears Used and TurnInfluence.
        $game->notify->messages = [];
        $game->world->queueEvent(EventFactory::createNightfallRefreshEvent(1));
        $game->world->runEvents(true);

        $afterDeed = $game->getCardObjectFromDb($deed->Id);
        Assert::true($afterDeed instanceof _24105, 'Reloaded deed after Nightfall');
        Assert::false($afterDeed->getActions()[0]->Used, 'Used cleared at Nightfall');
        Assert::true($afterDeed->getPropertyArray($game)['actions'][0]['available'], 'Hover available after Nightfall');

        $afterDude = $game->getCardObjectFromDb($dude->Id);
        Assert::true($afterDude instanceof Dude, 'Reloaded dude after Nightfall');
        Assert::same(0, $afterDude->TurnInfluence, 'TurnInfluence cleared at Nightfall');
        Assert::same($baseInfluence, $afterDude->ModifiedInfluence, 'ModifiedInfluence restored at Nightfall');
    }

    public function testMinusInfluenceOnOpposingNearbyDude(): void
    {
        $game = $this->makeGame();
        $deed = $this->putDeed($game, 1, 1);
        $seat = $game->getDeedLocationName($deed->Id);

        $oppDude = $game->createCardInLocation('24081', $seat, 2, 2);
        $oppBaseInf = $oppDude->ModifiedInfluence;

        $state1 = new State_highNoon24105($game);
        $state1->actSelectActinDude($oppDude->Id);

        $game->notify->messages = [];
        $state2 = new State_highNoon24105Mode($game);
        $state2->actMinusInfluence24105();

        $reloadedOpp = $game->getCardObjectFromDb($oppDude->Id);
        Assert::true($reloadedOpp instanceof Dude, 'Reloaded opposing dude');
        Assert::same(-1, $reloadedOpp->TurnInfluence, 'TurnInfluence -1');
        Assert::same($oppBaseInf - 1, $reloadedOpp->ModifiedInfluence, 'ModifiedInfluence -1');

        $infNotifs = array_values(array_filter(
            $game->notify->messages,
            static fn(array $n) => $n['type'] === 'dudeInfluenceChanged'
        ));
        Assert::same(1, count($infNotifs), 'One dudeInfluenceChanged notify');
        // Must report target controller (2), not actor (1).
        Assert::same(2, $infNotifs[0]['args']['player_id'], 'Notify targets opposing controller 2');
    }
}
