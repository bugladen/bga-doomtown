<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Dt2;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\dt2\_24116;
use Bga\Games\doomtown\cards\dt2\actions\Action_24116;
use Bga\Games\doomtown\world\events\Event;
use Bga\Games\doomtown\world\events\EventCardBulletsChanged;

/**
 * Charlie's Place (_24116) — Public Saloon deed:
 * Controller Noon, Boot: Give a dude at this location +2 or -2 bullets (until Nightfall).
 */
class _24116_Test extends TestCase
{
    public function name(): string
    {
        return "_24116 Charlie's Place";
    }

    public function tests(): array
    {
        return [
            'metadata and keywords' => fn() => $this->testMetadataAndKeywords(),
            'availability gates' => fn() => $this->testAvailabilityGates(),
            'actin discovery from street' => fn() => $this->testActinDiscoveryFromStreet(),
            'rejects dude not at location' => fn() => $this->testRejectsDudeNotAtLocation(),
            'two-step +2 bullets and back does not boot' => fn() => $this->testTwoStepPlusBulletsAndBackDoesNotBoot(),
            '-2 bullets on opponent and nightfall refresh' => fn() => $this->testMinusBulletsOnOpponentAndNightfallRefresh(),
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

        return $game;
    }

    private function putDeed(FrameworkActionsGame $game, int $ownerId, ?int $controllerId = null): _24116
    {
        $street = $game->getPlayerStreetLeftName($ownerId);
        $card = $game->createCardInLocation('24116', $street, $ownerId, $ownerId);
        $game->moveCard($card->Id, $street, $ownerId, $card);
        $deed = $game->getCardObjectFromDb($card->Id);
        Assert::instanceOf(_24116::class, $deed, 'Expected _24116 instance');
        if ($controllerId !== null && $controllerId !== $ownerId) {
            $deed->ControllerId = $controllerId;
            $deed->IsUpdated = true;
            $game->updateCardObjectInDb($deed);
            $game->world->addCardToWorld($deed);
        }

        return $deed;
    }

    private function putDude(FrameworkActionsGame $game, int $ownerId, string $location, string $code = '24095'): Dude
    {
        $card = $game->createCardInLocation($code, $location, $ownerId, $ownerId);
        $game->moveCard($card->Id, $location, $ownerId, $card);
        $dude = $game->getCardObjectFromDb($card->Id);
        Assert::instanceOf(Dude::class, $dude, 'Expected Dude instance');

        return $dude;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function notificationsByType(FrameworkActionsGame $game, string $type): array
    {
        return array_values(array_filter(
            $game->notify->messages,
            static fn(array $m) => ($m['type'] ?? '') === $type
        ));
    }

    /**
     * @return Dude&object{bulletsChanged: list<EventCardBulletsChanged>}
     */
    private function addBulletsSpy(FrameworkActionsGame $game, int $id = 999116): Dude
    {
        $spy = new class extends Dude {
            /** @var list<EventCardBulletsChanged> */
            public array $bulletsChanged = [];

            public function handleEvent(Event $event): void
            {
                parent::handleEvent($event);
                if ($event instanceof EventCardBulletsChanged) {
                    $this->bulletsChanged[] = $event;
                }
            }
        };
        $spy->Id = $id;
        $spy->ControllerId = 1;
        $spy->OwnerId = 1;
        $spy->Location = Game::LOCATION_TOWN_SQUARE;
        $game->world->buildWorld();
        $game->world->addCardToWorld($spy);

        return $spy;
    }

    public function testMetadataAndKeywords(): void
    {
        $game = $this->makeGame();
        $deed = $this->putDeed($game, 1);

        Assert::same('24116', $deed->Code, 'Code');
        Assert::same("Charlie's Place", $deed->Title, 'Title');
        Assert::same('Diams', $deed->Suit, 'Suit');
        Assert::same(5, $deed->Rank, 'Rank');
        Assert::same(3, $deed->Cost, 'Cost');
        Assert::same(1, $deed->Control, 'Control');
        Assert::same(2, $deed->Production, 'Production');
        Assert::true($deed->hasKeyword('Public'), 'Charlie\'s Place is Public');
        Assert::true($deed->hasKeyword('Saloon'), 'Charlie\'s Place is a Saloon');
        Assert::false($game->isPrivateLocation($game->getDeedLocationName($deed->Id)), 'Public deed seat is not private');

        $props = $deed->getPropertyArray($game);
        Assert::count(1, $props['actions'], 'Property array exposes the Controller Noon Action');
        Assert::true($props['actions'][0]['available'], 'Action starts available');
    }

    public function testAvailabilityGates(): void
    {
        $game = $this->makeGame();
        $deed = $this->putDeed($game, 1);
        $action = $deed->getActions()[0];
        Assert::instanceOf(Action_24116::class, $action, 'Action_24116');

        // No dudes at Charlie's Place -> unavailable (even if dude is in Town Square)
        $this->putDude($game, 1, 'Town Square');
        Assert::false($action->isAvailableToPlayer(1, $game), 'Unavailable with no dude at Charlie\'s Place');

        // Opponent dude at Charlie's Place -> available to controller
        $seat = $game->getDeedLocationName($deed->Id);
        $this->putDude($game, 2, $seat);
        Assert::true($action->isAvailableToPlayer(1, $game), 'Available when any dude is at Charlie\'s Place');
        Assert::false($action->isAvailableToPlayer(2, $game), 'Unavailable to non-controller');

        // Booted -> unavailable
        $deed->Booted = true;
        $game->updateCardObjectInDb($deed);
        $game->world->addCardToWorld($deed);
        Assert::false($action->isAvailableToPlayer(1, $game), 'Unavailable when booted');
    }

    public function testActinDiscoveryFromStreet(): void
    {
        $game = $this->makeGame();
        $deed = $this->putDeed($game, 1);
        $this->putDude($game, 1, $game->getDeedLocationName($deed->Id));
        $action = $deed->getActions()[0];

        $game->actHighNoonActinChosen($action->Id);

        Assert::same(['24116'], $game->gamestate->transitions, 'Actin chosen transitions to 24116');
    }

    public function testRejectsDudeNotAtLocation(): void
    {
        $game = $this->makeGame();
        $deed = $this->putDeed($game, 1);
        $this->putDude($game, 1, $game->getDeedLocationName($deed->Id));
        $tsDude = $this->putDude($game, 2, 'Town Square');
        $action = $deed->getActions()[0];
        Assert::instanceOf(Action_24116::class, $action, 'Action_24116');

        $threw = false;
        try {
            $action->actFromActionWithId($game, States::HIGH_NOON_24116, 'highNoon24116', $tsDude->Id);
        } catch (UserException $e) {
            $threw = true;
        }
        Assert::true($threw, 'Dude not at Charlie\'s Place must be rejected');
    }

    public function testTwoStepPlusBulletsAndBackDoesNotBoot(): void
    {
        $game = $this->makeGame();
        $deed = $this->putDeed($game, 1);
        $seat = $game->getDeedLocationName($deed->Id);
        $dude = $this->putDude($game, 1, $seat);
        $printedBullets = $dude->Bullets;
        $action = $deed->getActions()[0];
        Assert::instanceOf(Action_24116::class, $action, 'Action_24116');

        // Step 1 stashes target without booting
        $action->actFromActionWithId($game, States::HIGH_NOON_24116, 'highNoon24116', $dude->Id);
        Assert::same('mode', end($game->gamestate->transitions), 'Step 1 transitions to mode');
        $freshDeed = $game->getCardObjectFromDb($deed->Id);
        Assert::instanceOf(_24116::class, $freshDeed, 'Fresh deed');
        Assert::same($dude->Id, $freshDeed->TargetDudeId, 'TargetDudeId stashed');
        Assert::false($freshDeed->Booted, 'Step 1 must not boot the deed');

        // Back from step 2 clears stash without booting
        $action->clearTargetDude($game);
        $freshDeed = $game->getCardObjectFromDb($deed->Id);
        Assert::same(0, $freshDeed->TargetDudeId, 'clearTargetDude clears stash');
        Assert::false($freshDeed->Booted, 'Back from step 2 must not boot the deed');

        // Re-select and resolve +2 bullets
        $spy = $this->addBulletsSpy($game);
        $action->actFromActionWithId($game, States::HIGH_NOON_24116, 'highNoon24116', $dude->Id);
        $game->notify->messages = [];
        $action->resolveBulletsMode($game, Action_24116::MODE_PLUS);

        $freshDeed = $game->getCardObjectFromDb($deed->Id);
        $freshDude = $game->getCardObjectFromDb($dude->Id);
        Assert::true($freshDeed->Booted, 'Deed is booted on mode resolve');
        Assert::same(0, $freshDeed->TargetDudeId, 'TargetDudeId cleared');
        Assert::true($freshDeed->getActions()[0]->Used, 'Action marked Used');
        Assert::false($freshDeed->getPropertyArray($game)['actions'][0]['available'], 'Hover shows Used');

        Assert::same(2, $freshDude->TurnBullets, 'TurnBullets is +2');
        Assert::same($printedBullets + 2, $freshDude->ModifiedBullets, 'ModifiedBullets is printed + 2');
        Assert::true($freshDude->hasCondition(Game::CHARLIES_PLACE_PLUS_BULLETS_CONDITION), '+2 bullets condition stamped');

        Assert::count(1, $spy->bulletsChanged, 'EventCardBulletsChanged fired on +2 bullets');
        Assert::same($dude->Id, $spy->bulletsChanged[0]->cardId, 'Event cardId');
        Assert::same($printedBullets, $spy->bulletsChanged[0]->previousBullets, 'Event previousBullets');
        Assert::same($printedBullets + 2, $spy->bulletsChanged[0]->bullets, 'Event bullets');
        Assert::same($deed->Id, $spy->bulletsChanged[0]->sourceId, 'Event sourceId');

        $bootNotifs = $this->notificationsByType($game, 'cardBooted');
        Assert::count(1, $bootNotifs, 'Exactly one cardBooted notification');
        $condStartedNotifs = $this->notificationsByType($game, 'condition24116Started');
        Assert::count(1, $condStartedNotifs, 'condition24116Started notification sent on +2');
        Assert::same($dude->Id, $condStartedNotifs[0]['args']['cardId'], 'condition24116Started cardId');
        Assert::same(
            Game::CHARLIES_PLACE_PLUS_BULLETS_CONDITION,
            $condStartedNotifs[0]['args']['condition'],
            'condition24116Started +2 condition'
        );
        $bulletNotifs = $this->notificationsByType($game, 'dudeBulletsChanged');
        Assert::count(1, $bulletNotifs, 'dudeBulletsChanged notification sent');
        Assert::same($printedBullets + 2, $bulletNotifs[0]['args']['dude']['modifiedBullets'], 'Notify carries updated modifiedBullets');
    }

    public function testMinusBulletsOnOpponentAndNightfallRefresh(): void
    {
        $game = $this->makeGame();
        $deed = $this->putDeed($game, 1);
        $seat = $game->getDeedLocationName($deed->Id);
        $oppDude = $this->putDude($game, 2, $seat);
        $printedBullets = $oppDude->Bullets;
        $action = $deed->getActions()[0];
        Assert::instanceOf(Action_24116::class, $action, 'Action_24116');

        $action->actFromActionWithId($game, States::HIGH_NOON_24116, 'highNoon24116', $oppDude->Id);
        $game->notify->messages = [];
        $action->resolveBulletsMode($game, Action_24116::MODE_MINUS);

        $freshOpp = $game->getCardObjectFromDb($oppDude->Id);
        Assert::same(-2, $freshOpp->TurnBullets, 'TurnBullets is -2');
        Assert::same(max(0, $printedBullets - 2), $freshOpp->ModifiedBullets, 'ModifiedBullets floors at 0');
        Assert::true($freshOpp->hasCondition(Game::CHARLIES_PLACE_MINUS_BULLETS_CONDITION), '-2 bullets condition stamped');
        $condStartedNotifs = $this->notificationsByType($game, 'condition24116Started');
        Assert::count(1, $condStartedNotifs, 'condition24116Started notification sent on -2');
        Assert::same($oppDude->Id, $condStartedNotifs[0]['args']['cardId'], 'condition24116Started cardId on -2');
        Assert::same(
            Game::CHARLIES_PLACE_MINUS_BULLETS_CONDITION,
            $condStartedNotifs[0]['args']['condition'],
            'condition24116Started -2 condition'
        );

        // Nightfall refresh for P1 clears Used on deed; Nightfall refresh for P2 clears TurnBullets on oppDude
        $spy = $this->addBulletsSpy($game, 999117);
        $game->notify->messages = [];
        $game->world->queueEvent(EventFactory::createNightfallRefreshEvent(1));
        $game->world->queueEvent(EventFactory::createNightfallRefreshEvent(2));
        $game->world->runEvents(true);

        $freshDeed = $game->getCardObjectFromDb($deed->Id);
        $freshOpp = $game->getCardObjectFromDb($oppDude->Id);
        Assert::false($freshDeed->getActions()[0]->Used, 'Nightfall clears Used');
        Assert::true($freshDeed->getPropertyArray($game)['actions'][0]['available'], 'Hover shows available after Nightfall');
        Assert::same(0, $freshOpp->TurnBullets, 'Nightfall clears TurnBullets');
        Assert::same($printedBullets, $freshOpp->ModifiedBullets, 'ModifiedBullets restored at Nightfall');
        Assert::false($freshOpp->hasCondition(Game::CHARLIES_PLACE_MINUS_BULLETS_CONDITION), 'Nightfall clears -2 bullets condition');
        Assert::count(1, $spy->bulletsChanged, 'EventCardBulletsChanged fired on Nightfall clear');
        Assert::same(max(0, $printedBullets - 2), $spy->bulletsChanged[0]->previousBullets, 'Nightfall previousBullets');
        Assert::same($printedBullets, $spy->bulletsChanged[0]->bullets, 'Nightfall restored bullets');
        Assert::count(1, $this->notificationsByType($game, 'dudeBulletsChanged'), 'Nightfall notifies dudeBulletsChanged');
        $condEndedNotifs = $this->notificationsByType($game, 'condition24116Ended');
        Assert::count(1, $condEndedNotifs, 'Nightfall notifies condition24116Ended');
        Assert::same($oppDude->Id, $condEndedNotifs[0]['args']['cardId'], 'condition24116Ended cardId');
    }
}
