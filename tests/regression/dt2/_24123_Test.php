<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Dt2;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\dt2\_24123;
use Bga\Games\doomtown\cards\dt2\actions\Action_24123;

/**
 * Hunter Protections (_24123) — Private deed:
 * Controller Noon, Boot: Boot your dude without a control point at this location.
 * Raise their bounty by 2. They get 1 permanent control point.
 */
class _24123_Test extends TestCase
{
    public function name(): string
    {
        return '_24123 Hunter Protections';
    }

    public function tests(): array
    {
        return [
            'metadata, keywords, and private seat' => fn() => $this->testMetadataAndKeywords(),
            'availability gates' => fn() => $this->testAvailabilityGates(),
            'actin discovery from street' => fn() => $this->testActinDiscoveryFromStreet(),
            'rejects ineligible dudes' => fn() => $this->testRejectsIneligibleDudes(),
            'resolve boots deed and dude, +2 bounty, +1 permanent CP, marks Used' => fn() => $this->testResolve(),
            'nightfall clears Used and keeps permanent CP' => fn() => $this->testNightfallKeepsPermanentControl(),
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

    private function putDeed(FrameworkActionsGame $game, int $ownerId, ?int $controllerId = null): _24123
    {
        $street = $game->getPlayerStreetLeftName($ownerId);
        $card = $game->createCardInLocation('24123', $street, $ownerId, $ownerId);
        $game->moveCard($card->Id, $street, $ownerId, $card);
        $deed = $game->getCardObjectFromDb($card->Id);
        Assert::instanceOf(_24123::class, $deed, 'Expected _24123 instance');
        if ($controllerId !== null && $controllerId !== $ownerId) {
            $deed->ControllerId = $controllerId;
            $deed->IsUpdated = true;
            $game->updateCardObjectInDb($deed);
            $game->world->addCardToWorld($deed);
        }

        return $deed;
    }

    /**
     * Mahogany "Jackson" (_24095) has no printed control point, so it is the no-CP fixture.
     */
    private function putDude(FrameworkActionsGame $game, int $ownerId, string $location, string $code = '24095'): Dude
    {
        $card = $game->createCardInLocation($code, $location, $ownerId, $ownerId);
        $game->moveCard($card->Id, $location, $ownerId, $card);
        $dude = $game->getCardObjectFromDb($card->Id);
        Assert::instanceOf(Dude::class, $dude, 'Expected Dude instance');

        return $dude;
    }

    private function actionOf(_24123 $deed): Action_24123
    {
        foreach ($deed->getActions() as $action) {
            if ($action instanceof Action_24123) {
                return $action;
            }
        }
        Assert::true(false, 'Action_24123 missing');
        throw new \RuntimeException('unreachable');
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

    private function testMetadataAndKeywords(): void
    {
        $game = $this->makeGame();
        $deed = $this->putDeed($game, 1);

        Assert::same('24123', $deed->Code, 'Code');
        Assert::same(123, $deed->Number, 'Number');
        Assert::same('24123.jpg', $deed->Image, 'Image');
        Assert::same('Diams', $deed->Suit, 'Suit');
        Assert::same(7, $deed->Rank, 'Rank');
        Assert::same('Diams7', $deed->Value, 'Value');
        Assert::same(3, $deed->Cost, 'Cost');
        Assert::same(1, $deed->Control, 'Control');
        Assert::same(1, $deed->Production, 'Production');
        Assert::true($deed->hasKeyword('Private'), 'Hunter Protections is Private');
        Assert::true($game->isPrivateLocation($game->getDeedLocationName($deed->Id)), 'deed seat is Private');

        $props = $deed->getPropertyArray($game);
        Assert::count(1, $props['actions'] ?? [], 'hover exposes 1 action');
        Assert::true((bool) ($props['actions'][0]['available'] ?? false), 'action starts available');
    }

    private function testAvailabilityGates(): void
    {
        $game = $this->makeGame();
        $deed = $this->putDeed($game, 1);
        $action = $this->actionOf($deed);
        $seat = $game->getDeedLocationName($deed->Id);

        // No dudes at the deed -> unavailable
        Assert::false($action->isAvailableToPlayer(1, $game), 'unavailable with no dude at this location');

        // Own dude at the deed without a control point -> available
        $dude = $this->putDude($game, 1, $seat);
        Assert::same(0, $dude->ModifiedControl, 'fixture dude has no control point');
        Assert::true($action->isAvailableToPlayer(1, $game), 'available to controller with own CP-less dude here');

        // Non-controller -> unavailable
        Assert::false($action->isAvailableToPlayer(2, $game), 'unavailable to non-controller');

        // Booted deed -> unavailable
        $deed->Booted = true;
        $game->updateCardObjectInDb($deed);
        $game->world->addCardToWorld($deed);
        Assert::false($action->isAvailableToPlayer(1, $game), 'unavailable when deed is booted');
    }

    private function testActinDiscoveryFromStreet(): void
    {
        $game = $this->makeGame();
        $deed = $this->putDeed($game, 1);
        $this->putDude($game, 1, $game->getDeedLocationName($deed->Id));
        $action = $this->actionOf($deed);

        $found = false;
        foreach ($game->getAvailableNoonActionsForPlayer(1) as $entry) {
            if ($entry['action'] instanceof Action_24123 && $entry['action']->Id === $action->Id) {
                $found = true;
            }
        }
        Assert::true($found, 'Action_24123 discovered in Actin from the street');

        $game->actHighNoonActinChosen($action->Id);
        Assert::same(['24123'], $game->gamestate->transitions, 'Actin chosen transitions to 24123');
    }

    private function testRejectsIneligibleDudes(): void
    {
        $game = $this->makeGame();
        $deed = $this->putDeed($game, 1);
        $seat = $game->getDeedLocationName($deed->Id);
        $action = $this->actionOf($deed);

        // Has a control point already (BonusControl)
        $withCp = $this->putDude($game, 1, $seat);
        $game->addBonusControlToDude($withCp, 1, $deed->Id);
        $game->world->runEvents(true);

        // Opponent's dude at this deed
        $opp = $this->putDude($game, 2, $seat);

        // Own CP-less dude elsewhere
        $elsewhere = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE);

        // Own CP-less dude already booted at this deed
        $booted = $this->putDude($game, 1, $seat);
        $booted->Booted = true;
        $game->updateCardObjectInDb($booted);
        $game->world->addCardToWorld($booted);

        $rejected = [
            'dude with a control point' => $withCp->Id,
            'opponent dude at this location' => $opp->Id,
            'dude in Town Square' => $elsewhere->Id,
            'booted dude' => $booted->Id,
        ];
        foreach ($rejected as $label => $dudeId) {
            $threw = false;
            try {
                $action->resolveBootDude($game, $dudeId);
            } catch (UserException) {
                $threw = true;
            }
            Assert::true($threw, "resolveBootDude must reject {$label}");
        }

        // Rejection never boots the deed or changes the dudes
        $freshDeed = $game->getCardObjectFromDb($deed->Id);
        Assert::false($freshDeed->Booted, 'rejections never boot the deed');
        Assert::false($freshDeed->getActions()[0]->Used, 'rejections never mark Used');
        Assert::same(0, (int) $game->getCardObjectFromDb($opp->Id)->Bounty, 'opponent dude untouched');
    }

    private function testResolve(): void
    {
        $game = $this->makeGame();
        $deed = $this->putDeed($game, 1);
        $seat = $game->getDeedLocationName($deed->Id);
        $dude = $this->putDude($game, 1, $seat);
        $printedControl = (int) $dude->Control;
        $action = $this->actionOf($deed);

        $game->notify->messages = [];
        $action->resolveBootDude($game, $dude->Id);

        $freshDeed = $game->getCardObjectFromDb($deed->Id);
        $freshDude = $game->getCardObjectFromDb($dude->Id);
        Assert::true($freshDeed->Booted, 'deed booted as the Controller Noon cost');
        Assert::true($freshDude->Booted, 'chosen dude booted as the effect');
        Assert::true($freshDeed->getActions()[0]->Used, 'Action marked Used');
        Assert::false($freshDeed->getPropertyArray($game)['actions'][0]['available'], 'hover shows Used');

        Assert::same(2, (int) $freshDude->Bounty, 'bounty raised by 2');
        Assert::true($freshDude->Bounty > 0, 'dude is Wanted');
        Assert::same(1, (int) $freshDude->BonusControl, 'permanent control point on BonusControl');
        Assert::same($printedControl + 1, (int) $freshDude->ModifiedControl, 'ModifiedControl gained +1');

        $bootNotifs = $this->notificationsByType($game, 'cardBooted');
        Assert::count(2, $bootNotifs, 'one cardBooted for the deed and one for the dude');

        $usedNotifs = array_values(array_filter(
            $game->notify->messages,
            static fn(array $m): bool => $m['type'] === 'actionUsed' && ($m['args']['used'] ?? null) === true
        ));
        Assert::count(1, $usedNotifs, 'actionUsed(used: true) emitted');

        $bountyNotifs = $this->notificationsByType($game, 'dudeBountyChanged');
        Assert::count(1, $bountyNotifs, 'dudeBountyChanged emitted once');
        Assert::same(2, (int) $bountyNotifs[0]['args']['bounty'], 'bounty payload');
        Assert::same($dude->Id, (int) $bountyNotifs[0]['args']['card_id'], 'bounty payload card_id');

        $controlNotifs = $this->notificationsByType($game, 'dudeControlChanged');
        Assert::count(1, $controlNotifs, 'dudeControlChanged emitted once for the CP badge');
        Assert::same($dude->Id, (int) $controlNotifs[0]['args']['card_id'], 'control payload card_id');

        // The dude now has a control point, so it is no longer a legal target.
        Assert::count(0, $action->getEligibleTargets($game), 'booted, CP-holding dude is no longer eligible');
    }

    private function testNightfallKeepsPermanentControl(): void
    {
        $game = $this->makeGame();
        $deed = $this->putDeed($game, 1);
        $seat = $game->getDeedLocationName($deed->Id);
        $dude = $this->putDude($game, 1, $seat);
        $this->actionOf($deed)->resolveBootDude($game, $dude->Id);

        $game->world->queueEvent(EventFactory::createNightfallRefreshEvent(1));
        $game->world->runEvents(true);

        $afterDeed = $game->getCardObjectFromDb($deed->Id);
        Assert::true($afterDeed instanceof _24123, 'deed reloaded after Nightfall');
        Assert::false($afterDeed->getActions()[0]->Used, 'Nightfall clears Used');
        Assert::true((bool) ($afterDeed->getPropertyArray($game)['actions'][0]['available'] ?? false), 'hover shows available again');

        $afterDude = $game->getCardObjectFromDb($dude->Id);
        Assert::same(1, (int) $afterDude->BonusControl, 'permanent control point survives Nightfall');
    }
}
