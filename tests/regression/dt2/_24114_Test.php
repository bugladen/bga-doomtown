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
use Bga\Games\doomtown\cards\dt2\_24114;
use Bga\Games\doomtown\cards\dt2\actions\Action_24114;

/**
 * Clanton Ranch (_24114) — Private • Ranch • Out of Town deed:
 * Controller Noon, Boot: If you are not the Dealer, gain 1 ghost rock.
 */
class _24114_Test extends TestCase
{
    public function name(): string
    {
        return '_24114 Clanton Ranch';
    }

    public function tests(): array
    {
        return [
            'metadata, keywords, and private seat' => fn() => $this->testMetadataAndKeywords(),
            'availability gates (dealer, booted, controller)' => fn() => $this->testAvailabilityGates(),
            'actin discovery from street' => fn() => $this->testActinDiscoveryFromStreet(),
            'resolve boots, marks used, gains 1 GR, and nightfall refreshes' => fn() => $this->testResolveAndNightfallRefresh(),
            'rejects resolve when controller is dealer' => fn() => $this->testRejectsWhenDealer(),
        ];
    }

    private function makeGame(): FrameworkActionsGame
    {
        $game = new FrameworkActionsGame();
        $game->seedPlayers([
            1 => ['player_name' => 'Alice', 'player_color' => 'aa0000'],
            2 => ['player_name' => 'Bob', 'player_color' => '0000aa'],
        ]);
        // Default: Bob (2) is Dealer, Alice (1) is active non-Dealer.
        $game->globals->set(Game::DEALER, 2);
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

    private function putDeed(FrameworkActionsGame $game, int $ownerId, ?int $controllerId = null): _24114
    {
        $street = $game->getPlayerOutOfTownName($ownerId);
        $deed = $game->createCardInLocation('24114', $street, $ownerId, $ownerId);
        Assert::true($deed instanceof _24114, 'expected _24114 instance');
        if ($controllerId !== null) {
            $deed->ControllerId = $controllerId;
            $deed->IsUpdated = true;
            $game->updateCardObjectInDb($deed);
        }
        $game->world->addCardToWorld($deed);

        return $deed;
    }

    private function testMetadataAndKeywords(): void
    {
        $game = $this->makeGame();
        $deed = $this->putDeed($game, 1);

        Assert::same('24114', $deed->Code, 'Code');
        Assert::same(114, $deed->Number, 'Number');
        Assert::same('24114.jpg', $deed->Image, 'Image');
        Assert::same(2, $deed->Cost, 'Cost');
        Assert::same(0, $deed->Control, 'Control');
        Assert::same(0, $deed->ModifiedControl, 'ModifiedControl');
        Assert::same(1, $deed->Production, 'Production');
        Assert::same(1, $deed->ModifiedProduction, 'ModifiedProduction');
        Assert::same(4, $deed->Rank, 'Rank');
        Assert::same('Diams4', $deed->Value, 'Value');
        Assert::true($deed->hasKeyword('Private'), 'Clanton Ranch is Private');
        Assert::true($deed->hasKeyword('Ranch'), 'Clanton Ranch is a Ranch');
        Assert::true($deed->hasKeyword('Out of Town'), 'Clanton Ranch is Out of Town');
        Assert::true($game->isPrivateLocation($game->getDeedLocationName($deed->Id)), 'deed seat is Private');

        $props = $deed->getPropertyArray($game);
        Assert::count(1, $props['actions'] ?? [], 'hover exposes 1 action');
        Assert::true((bool) ($props['actions'][0]['available'] ?? false), 'action starts available');
    }

    private function testAvailabilityGates(): void
    {
        $game = $this->makeGame();
        $deed = $this->putDeed($game, 1);
        $action = $deed->getActions()[0];
        Assert::true($action instanceof Action_24114, 'expected Action_24114');

        // Non-dealer controller, unbooted => available.
        Assert::true($action->isAvailableToPlayer(1, $game), 'available to non-dealer controller');

        // Non-controller => unavailable (even if not Dealer).
        $game->globals->set(Game::DEALER, 1);
        Assert::false($action->isAvailableToPlayer(2, $game), 'unavailable to non-controller');

        // Controller IS Dealer => unavailable.
        Assert::false($action->isAvailableToPlayer(1, $game), 'unavailable when controller is Dealer');

        // Restore non-dealer, then boot => unavailable.
        $game->globals->set(Game::DEALER, 2);
        $deed->Booted = true;
        $deed->IsUpdated = true;
        $game->updateCardObjectInDb($deed);
        $game->world->addCardToWorld($deed);
        Assert::false($action->isAvailableToPlayer(1, $game), 'unavailable when booted');
    }

    private function testActinDiscoveryFromStreet(): void
    {
        $game = $this->makeGame();
        $deed = $this->putDeed($game, 1);
        $action = $deed->getActions()[0];

        $available = $game->getAvailableNoonActionsForPlayer(1);
        $found = false;
        foreach ($available as $entry) {
            if ($entry['action'] instanceof Action_24114 && $entry['action']->Id === $action->Id) {
                $found = true;
            }
        }
        Assert::true($found, 'Action_24114 discovered via Actin from Out of Town');

        $game->actHighNoonActinChosen($action->Id);
        Assert::same(['24114'], $game->gamestate->transitions, 'transitions to 24114 state');
    }

    private function testResolveAndNightfallRefresh(): void
    {
        $game = $this->makeGame();
        $deed = $this->putDeed($game, 1);
        $action = $deed->getActions()[0];
        Assert::true($action instanceof Action_24114, 'expected Action_24114');

        $action->resolveNoonBoot($game);

        $reloaded = $game->getCardObjectFromDb($deed->Id);
        Assert::true($reloaded instanceof _24114, 'reloaded _24114');
        Assert::true($reloaded->Booted, 'Clanton Ranch is booted after resolve');
        Assert::true($reloaded->getActions()[0]->Used, 'Action_24114 is marked Used');
        Assert::same(6, (int) $game->players[1]['player_stash'], 'non-dealer gains 1 Ghost Rock');

        $bootNotifs = array_values(array_filter(
            $game->notify->messages,
            static fn(array $m): bool => $m['type'] === 'cardBooted'
        ));
        Assert::count(1, $bootNotifs, 'exactly one cardBooted notify');

        $usedNotifs = array_values(array_filter(
            $game->notify->messages,
            static fn(array $m): bool => $m['type'] === 'actionUsed' && ($m['args']['used'] ?? null) === true
        ));
        Assert::count(1, $usedNotifs, 'actionUsed(used: true) emitted');

        $stashNotifs = array_values(array_filter(
            $game->notify->messages,
            static fn(array $m): bool => $m['type'] === 'stash'
        ));
        Assert::count(1, $stashNotifs, 'stash notify emitted');
        Assert::same(1, (int) ($stashNotifs[0]['args']['amount'] ?? 0), 'stash amount');
        Assert::same(6, (int) ($stashNotifs[0]['args']['stash'] ?? 0), 'stash total');
        Assert::same($reloaded->Id, (int) ($stashNotifs[0]['args']['card_id'] ?? 0), 'stash card_id for GR flight');
        Assert::same($reloaded->getInjectCode(), $stashNotifs[0]['args']['deed_inject_code'] ?? '', 'deed inject code');

        $props = $reloaded->getPropertyArray($game);
        Assert::false((bool) ($props['actions'][0]['available'] ?? true), 'hover shows action Used');

        // Nightfall refresh clears Used.
        $game->world->queueEvent(EventFactory::createNightfallRefreshEvent(1));
        $game->world->runEvents(true);

        $afterNightfall = $game->getCardObjectFromDb($deed->Id);
        Assert::true($afterNightfall instanceof _24114, 'reloaded after Nightfall');
        Assert::false($afterNightfall->getActions()[0]->Used, 'Nightfall clears Used');
        $afterProps = $afterNightfall->getPropertyArray($game);
        Assert::true((bool) ($afterProps['actions'][0]['available'] ?? false), 'hover shows action available after Nightfall');
    }

    private function testRejectsWhenDealer(): void
    {
        $game = $this->makeGame();
        $game->globals->set(Game::DEALER, 1);
        $deed = $this->putDeed($game, 1);
        $action = $deed->getActions()[0];
        Assert::true($action instanceof Action_24114, 'expected Action_24114');

        $threw = false;
        try {
            $action->resolveNoonBoot($game);
        } catch (UserException) {
            $threw = true;
        }
        Assert::true($threw, 'resolveNoonBoot rejects when controller is Dealer');
        Assert::same(5, (int) $game->players[1]['player_stash'], 'stash unchanged on rejection');
    }
}
