<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Dt2;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States\dt2\State_highNoon24111;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Deed;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\dt2\_24111;
use Bga\Games\doomtown\cards\dt2\actions\Action_24111;
use Bga\Games\doomtown\world\events\Event;
use Bga\Games\doomtown\world\events\EventCardControlChanged;
use Bga\Games\doomtown\world\events\EventCardProductionChanged;

/**
 * The Orphanage (_24111) — Private • Government deed:
 * Controller Noon, Boot: All deeds with 2 or more control points get -1 control
 * points and +2 production until after the next Production phase.
 */
class _24111_Test extends TestCase
{
    public function name(): string
    {
        return '_24111 The Orphanage';
    }

    public function tests(): array
    {
        return [
            'metadata, keywords, and private seat' => fn() => $this->testMetadataAndKeywords(),
            'availability gates (2+ CP deed, booted, controller)' => fn() => $this->testAvailabilityGates(),
            'actin discovery from street' => fn() => $this->testActinDiscoveryFromStreet(),
            'resolve stamps condition, shifts CP/production, fires events' => fn() => $this->testResolveShiftsStatsAndEvents(),
            '1-CP deeds stay unchanged' => fn() => $this->testOneControlDeedUnchanged(),
            'opponent 2-CP deed is affected' => fn() => $this->testOpponentDeedAffected(),
            'Cattle Market refresh does not wipe Orphanage CP' => fn() => $this->testAbilityRefreshKeepsTimedControl(),
            'Long Strides production refresh does not wipe Orphanage production' => fn() => $this->testAbilityRefreshKeepsTimedProduction(),
            'Production pays +2 then ProductionPhaseEnd restores stats' => fn() => $this->testProductionPayoutThenExpiry(),
            'Nightfall keeps the Orphanage effect' => fn() => $this->testNightfallKeepsEffect(),
            '3-player second Orphanage stacks on a 3-CP deed' => fn() => $this->testThreePlayerStack(),
            'rejects resolve when no deed has 2 control' => fn() => $this->testRejectsWhenNoEligibleDeed(),
            'State_highNoon24111 getArgs()' => fn() => $this->testGetArgs(),
            'affected deeds logged on apply and expiry' => fn() => $this->testAffectedDeedsLoggedOnApplyAndExpiry(),
        ];
    }

    private function makeGame(bool $threePlayer = false): FrameworkActionsGame
    {
        $game = new FrameworkActionsGame();
        $players = [
            1 => ['player_name' => 'Alice', 'player_color' => 'aa0000'],
            2 => ['player_name' => 'Bob', 'player_color' => '0000aa'],
        ];
        if ($threePlayer) {
            $players[3] = ['player_name' => 'Carol', 'player_color' => '00aa00'];
        }
        $game->seedPlayers($players);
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
        if ($threePlayer) {
            $game->players[3]['player_stash'] = 5;
        }

        return $game;
    }

    private function putDeed(
        FrameworkActionsGame $game,
        string $code,
        int $ownerId,
        ?int $controllerId = null,
        string $side = 'left'
    ): Deed {
        $street = $side === 'right'
            ? $game->getPlayerStreetRightName($ownerId)
            : $game->getPlayerStreetLeftName($ownerId);
        $deed = $game->createCardInLocation($code, $street, $ownerId, $controllerId ?? $ownerId);
        Assert::true($deed instanceof Deed, 'expected Deed instance');
        $order = (int) $game->cards->countCardsInLocation($street);
        $game->moveCard($deed->Id, $street, max(1, $order), $deed);
        $game->updateCardObjectInDb($deed);
        $game->world->addCardToWorld($deed);

        return $deed;
    }

    private function putOrphanage(FrameworkActionsGame $game, int $ownerId): _24111
    {
        $deed = $this->putDeed($game, '24111', $ownerId);
        Assert::true($deed instanceof _24111, 'expected _24111');

        return $deed;
    }

    /**
     * @return Dude&object{controlChanged: list<EventCardControlChanged>, productionChanged: list<EventCardProductionChanged>}
     */
    private function statSpy(FrameworkActionsGame $game): Dude
    {
        $spy = new class extends Dude {
            /** @var list<EventCardControlChanged> */
            public array $controlChanged = [];
            /** @var list<EventCardProductionChanged> */
            public array $productionChanged = [];

            public function handleEvent(Event $event): void
            {
                parent::handleEvent($event);
                if ($event instanceof EventCardControlChanged) {
                    $this->controlChanged[] = $event;
                }
                if ($event instanceof EventCardProductionChanged) {
                    $this->productionChanged[] = $event;
                }
            }
        };
        $spy->Id = 999111;
        $spy->ControllerId = 1;
        $spy->OwnerId = 1;
        $spy->Location = Game::LOCATION_TOWN_SQUARE;
        $game->world->buildWorld();
        $game->world->addCardToWorld($spy);

        return $spy;
    }

    private function testMetadataAndKeywords(): void
    {
        $game = $this->makeGame();
        $deed = $this->putOrphanage($game, 1);

        Assert::same('24111', $deed->Code, 'Code');
        Assert::same(111, $deed->Number, 'Number');
        Assert::same('24111.jpg', $deed->Image, 'Image');
        Assert::same(2, $deed->Cost, 'Cost');
        Assert::same(1, $deed->Control, 'Control');
        Assert::same(1, $deed->ModifiedControl, 'ModifiedControl');
        Assert::same(1, $deed->Production, 'Production');
        Assert::same(1, $deed->ModifiedProduction, 'ModifiedProduction');
        Assert::same(3, $deed->Rank, 'Rank');
        Assert::same('Diams3', $deed->Value, 'Value');
        Assert::true($deed->hasKeyword('Private'), 'Private');
        Assert::true($deed->hasKeyword('Government'), 'Government');
        Assert::true($game->isPrivateLocation($game->getDeedLocationName($deed->Id)), 'deed seat is Private');

        $props = $deed->getPropertyArray($game);
        Assert::count(1, $props['actions'] ?? [], 'hover exposes 1 action');
        Assert::true((bool) ($props['actions'][0]['available'] ?? false), 'action starts unused');
    }

    private function testAvailabilityGates(): void
    {
        $game = $this->makeGame();
        $orphanage = $this->putOrphanage($game, 1);
        $action = $orphanage->getActions()[0];
        Assert::true($action instanceof Action_24111, 'expected Action_24111');

        Assert::false($action->isAvailableToPlayer(1, $game), 'unavailable with only 1-CP deeds');

        $mayor = $this->putDeed($game, '24105', 1, 1, 'right');
        Assert::same(2, (int) $mayor->ModifiedControl, 'Mayor Office has 2 CP');
        Assert::true($action->isAvailableToPlayer(1, $game), 'available when a 2-CP deed is in play');

        Assert::false($action->isAvailableToPlayer(2, $game), 'unavailable to non-controller');

        $orphanage->Booted = true;
        $orphanage->IsUpdated = true;
        $game->updateCardObjectInDb($orphanage);
        $game->world->addCardToWorld($orphanage);
        Assert::false($action->isAvailableToPlayer(1, $game), 'unavailable when booted');
    }

    private function testActinDiscoveryFromStreet(): void
    {
        $game = $this->makeGame();
        $orphanage = $this->putOrphanage($game, 1);
        $this->putDeed($game, '24105', 1, 1, 'right');
        $action = $orphanage->getActions()[0];

        $available = $game->getAvailableNoonActionsForPlayer(1);
        $found = false;
        foreach ($available as $entry) {
            if ($entry['action'] instanceof Action_24111 && $entry['action']->Id === $action->Id) {
                $found = true;
            }
        }
        Assert::true($found, 'Action_24111 discovered via Actin from street');

        $game->actHighNoonActinChosen($action->Id);
        Assert::same(['24111'], $game->gamestate->transitions, 'transitions to 24111 state');
    }

    private function testResolveShiftsStatsAndEvents(): void
    {
        $game = $this->makeGame();
        $orphanage = $this->putOrphanage($game, 1);
        $mayor = $this->putDeed($game, '24105', 1, 1, 'right');
        $spy = $this->statSpy($game);
        $action = $orphanage->getActions()[0];
        Assert::true($action instanceof Action_24111, 'expected Action_24111');

        $action->resolveNoonBoot($game);

        $reloadedOrphanage = $game->getCardObjectFromDb($orphanage->Id);
        $reloadedMayor = $game->getCardObjectFromDb($mayor->Id);
        Assert::true($reloadedOrphanage instanceof _24111, 'reloaded Orphanage');
        Assert::true($reloadedMayor instanceof Deed, 'reloaded Mayor');
        Assert::true($reloadedOrphanage->Booted, 'Orphanage booted');
        Assert::true($reloadedOrphanage->getActions()[0]->Used, 'Used');
        Assert::same(1, (int) $reloadedOrphanage->ModifiedControl, 'Orphanage stays 1 CP');
        Assert::false($reloadedOrphanage->hasCondition(Game::ORPHANAGE_CONDITION), '1-CP Orphanage unstamped');
        Assert::same(1, (int) $reloadedMayor->ModifiedControl, 'Mayor 2 → 1 CP');
        Assert::same(4, (int) $reloadedMayor->ModifiedProduction, 'Mayor 2 → 4 production');
        Assert::same(1, (int) $reloadedMayor->OrphanageStacks, 'one stack');
        Assert::true($reloadedMayor->hasCondition(Game::ORPHANAGE_CONDITION), 'Condition stamped');

        Assert::count(1, $game->notifsOfType('cardBooted'), 'one cardBooted');
        Assert::count(1, $game->notifsOfType('deedControlPointsChanged'), 'CP badge notify');
        Assert::count(1, $game->notifsOfType('deedProductionChanged'), 'production badge notify');
        $this->assertDeedAnnouncedOnApply($game, $mayor, $orphanage);
        $this->assertDeedNotAnnounced($game, $orphanage);
        Assert::true(
            in_array(Game::ORPHANAGE_CONDITION, $reloadedMayor->getPropertyArray($game)['conditions'] ?? [], true),
            'hover ships Condition'
        );

        $mayorControl = array_values(array_filter(
            $spy->controlChanged,
            static fn(EventCardControlChanged $e) => $e->cardId === $mayor->Id
        ));
        $mayorProd = array_values(array_filter(
            $spy->productionChanged,
            static fn(EventCardProductionChanged $e) => $e->cardId === $mayor->Id
        ));
        Assert::count(1, $mayorControl, 'EventCardControlChanged for Mayor');
        Assert::same(2, $mayorControl[0]->previousControl, 'CP from 2');
        Assert::same(1, $mayorControl[0]->control, 'CP to 1');
        Assert::same($orphanage->Id, $mayorControl[0]->sourceId, 'CP source Orphanage');
        Assert::count(1, $mayorProd, 'EventCardProductionChanged for Mayor');
        Assert::same(2, $mayorProd[0]->previousProduction, 'prod from 2');
        Assert::same(4, $mayorProd[0]->production, 'prod to 4');
        Assert::same($orphanage->Id, $mayorProd[0]->sourceId, 'prod source Orphanage');

        $props = $reloadedOrphanage->getPropertyArray($game);
        Assert::false((bool) ($props['actions'][0]['available'] ?? true), 'hover Used');

        $game->world->queueEvent(EventFactory::createNightfallRefreshEvent(1));
        $game->world->runEvents(true);
        $afterNightfall = $game->getCardObjectFromDb($orphanage->Id);
        Assert::false($afterNightfall->getActions()[0]->Used, 'Nightfall clears Used');
    }

    private function testOneControlDeedUnchanged(): void
    {
        $game = $this->makeGame();
        $orphanage = $this->putOrphanage($game, 1);
        $this->putDeed($game, '24105', 1, 1, 'right');
        $orphanage->getActions()[0]->resolveNoonBoot($game);

        $fresh = $game->getCardObjectFromDb($orphanage->Id);
        Assert::same(1, (int) $fresh->ModifiedControl, '1-CP unchanged');
        Assert::same(1, (int) $fresh->ModifiedProduction, 'production unchanged');
        Assert::same(0, (int) $fresh->OrphanageStacks, 'no stack');
    }

    private function testOpponentDeedAffected(): void
    {
        $game = $this->makeGame();
        $orphanage = $this->putOrphanage($game, 1);
        $bobMayor = $this->putDeed($game, '24105', 2);
        $orphanage->getActions()[0]->resolveNoonBoot($game);

        $fresh = $game->getCardObjectFromDb($bobMayor->Id);
        Assert::same(1, (int) $fresh->ModifiedControl, 'opponent Mayor 2 → 1');
        Assert::same(4, (int) $fresh->ModifiedProduction, 'opponent production +2');
        Assert::true($fresh->hasCondition(Game::ORPHANAGE_CONDITION), 'opponent stamped');
        $this->assertDeedAnnouncedOnApply($game, $bobMayor, $orphanage);
    }

    private function testAbilityRefreshKeepsTimedControl(): void
    {
        $game = $this->makeGame();
        $orphanage = $this->putOrphanage($game, 1);
        $mayor = $this->putDeed($game, '24105', 1, 1, 'right');
        $orphanage->getActions()[0]->resolveNoonBoot($game);

        $this->putDeed($game, '24122', 2);
        $this->putDeed($game, '24114', 2, 2, 'right');
        $game->refreshAllDeedAbilityControl($orphanage->Id);

        $fresh = $game->getCardObjectFromDb($mayor->Id);
        Assert::same(1, (int) $fresh->ModifiedControl, 'Orphanage −1 survives Ranch CP refresh');
        Assert::same(1, (int) $fresh->OrphanageStacks, 'stack kept');
    }

    private function testAbilityRefreshKeepsTimedProduction(): void
    {
        $game = $this->makeGame();
        $orphanage = $this->putOrphanage($game, 1);
        $mayor = $this->putDeed($game, '24105', 1, 1, 'right');
        $orphanage->getActions()[0]->resolveNoonBoot($game);

        $game->refreshDeedAbilityProduction($game->getCardObjectFromDb($mayor->Id), $orphanage->Id);

        $fresh = $game->getCardObjectFromDb($mayor->Id);
        Assert::same(4, (int) $fresh->ModifiedProduction, 'Orphanage +2 survives production refresh');
    }

    private function testProductionPayoutThenExpiry(): void
    {
        $game = $this->makeGame();
        $outfit1 = $game->createCardInLocation('24012', $game->getPlayerHomeName(1), 1, 1);
        $outfit2 = $game->createCardInLocation('24012', $game->getPlayerHomeName(2), 2, 2);
        $game->players[1]['outfit_card_id'] = $outfit1->Id;
        $game->players[2]['outfit_card_id'] = $outfit2->Id;

        $orphanage = $this->putOrphanage($game, 1);
        $mayor = $this->putDeed($game, '24105', 1, 1, 'right');
        $orphanage->getActions()[0]->resolveNoonBoot($game);

        $outfitProd = (int) $game->getCardObjectFromDb($outfit1->Id)->ModifiedProduction;
        $before = (int) $game->players[1]['player_stash'];
        $game->notify->messages = [];
        $game->stProductionPhase();

        $alice = null;
        foreach ($game->notifsOfType('production') as $notif) {
            if ((int) ($notif['args']['player_id'] ?? 0) === 1) {
                $alice = $notif;
                break;
            }
        }
        Assert::true($alice !== null, 'alice production');
        // Orphanage 1 + Mayor 4 + outfit
        Assert::same($outfitProd + 1 + 4, (int) $alice['args']['amount'], 'payout includes +2');
        Assert::same($before + $outfitProd + 5, (int) $game->players[1]['player_stash'], 'stash');

        $game->notify->messages = [];
        $game->world->queueEvent(EventFactory::createProductionPhaseEndEvent());
        $game->world->runEvents(true);

        $freshMayor = $game->getCardObjectFromDb($mayor->Id);
        Assert::same(2, (int) $freshMayor->ModifiedControl, 'CP restored');
        Assert::same(2, (int) $freshMayor->ModifiedProduction, 'production restored');
        Assert::same(0, (int) $freshMayor->OrphanageStacks, 'stacks cleared');
        Assert::false($freshMayor->hasCondition(Game::ORPHANAGE_CONDITION), 'Condition cleared');
        $this->assertDeedAnnouncedOnExpiry($game, $mayor);
        $this->assertDeedNotAnnounced($game, $orphanage);
    }

    private function testNightfallKeepsEffect(): void
    {
        $game = $this->makeGame();
        $orphanage = $this->putOrphanage($game, 1);
        $mayor = $this->putDeed($game, '24105', 1, 1, 'right');
        $orphanage->getActions()[0]->resolveNoonBoot($game);

        $game->world->queueEvent(EventFactory::createNightfallRefreshEvent(1));
        $game->world->runEvents(true);

        $fresh = $game->getCardObjectFromDb($mayor->Id);
        Assert::same(1, (int) $fresh->ModifiedControl, 'Nightfall keeps −1 CP');
        Assert::same(4, (int) $fresh->ModifiedProduction, 'Nightfall keeps +2 production');
        Assert::true($fresh->hasCondition(Game::ORPHANAGE_CONDITION), 'Nightfall keeps Condition');
    }

    private function testThreePlayerStack(): void
    {
        $game = $this->makeGame(true);
        $alice = $this->putOrphanage($game, 1);
        $bob = $this->putDeed($game, '24111', 2);
        Assert::true($bob instanceof _24111, 'Bob Orphanage');
        $mayor = $this->putDeed($game, '24105', 3);
        // WHY bump printed Control: this set has no printed 3-CP deed, and refresh
        // rebuilds from printed Control + timed stacks.
        $mayor->Control = 3;
        $mayor->ModifiedControl = 3;
        $mayor->IsUpdated = true;
        $game->updateCardObjectInDb($mayor);
        $game->world->addCardToWorld($mayor);

        $alice->getActions()[0]->resolveNoonBoot($game);
        $afterFirst = $game->getCardObjectFromDb($mayor->Id);
        Assert::same(2, (int) $afterFirst->ModifiedControl, 'first stack 3 → 2');
        Assert::same(4, (int) $afterFirst->ModifiedProduction, 'first stack +2');
        Assert::same(1, (int) $afterFirst->OrphanageStacks, 'one stack');
        $this->assertDeedAnnouncedOnApply($game, $mayor, $alice);

        $game->notify->messages = [];
        $game->activePlayerId = 2;
        $game->currentPlayerId = 2;
        $bobFresh = $game->getCardObjectFromDb($bob->Id);
        $bobFresh->getActions()[0]->resolveNoonBoot($game);

        $afterSecond = $game->getCardObjectFromDb($mayor->Id);
        Assert::same(1, (int) $afterSecond->ModifiedControl, 'second stack 2 → 1');
        Assert::same(6, (int) $afterSecond->ModifiedProduction, 'second stack +4 total');
        Assert::same(2, (int) $afterSecond->OrphanageStacks, 'two stacks');
        Assert::true($afterSecond->hasCondition(Game::ORPHANAGE_CONDITION), 'Condition still once');
        $this->assertDeedAnnouncedOnApply($game, $mayor, $bobFresh);

        $game->notify->messages = [];
        $game->world->queueEvent(EventFactory::createProductionPhaseEndEvent());
        $game->world->runEvents(true);
        $this->assertDeedAnnouncedOnExpiry($game, $mayor);
        Assert::count(1, $this->expiryLogsForDeed($game, $mayor), 'stacked expiry logs once');
    }

    private function testRejectsWhenNoEligibleDeed(): void
    {
        $game = $this->makeGame();
        $orphanage = $this->putOrphanage($game, 1);
        $threw = false;
        try {
            $orphanage->getActions()[0]->resolveNoonBoot($game);
        } catch (UserException) {
            $threw = true;
        }
        Assert::true($threw, 'resolve rejects with no 2-CP deed');
        $fresh = $game->getCardObjectFromDb($orphanage->Id);
        Assert::false($fresh->Booted, 'not booted on rejection');
    }

    private function testGetArgs(): void
    {
        $game = $this->makeGame();
        $orphanage = $this->putOrphanage($game, 1);
        $this->putDeed($game, '24105', 1, 1, 'right');
        $game->globals->set(Game::CHOSEN_ACTION, $orphanage->getActions()[0]->Id);

        $args = (new State_highNoon24111($game))->getArgs();
        Assert::same($orphanage->Id, (int) ($args['deedId'] ?? 0), 'getArgs deedId');
        Assert::false(array_key_exists('hand', $args), 'hand is not leaked in public args');
    }

    private function testAffectedDeedsLoggedOnApplyAndExpiry(): void
    {
        $game = $this->makeGame();
        $orphanage = $this->putOrphanage($game, 1);
        $aliceMayor = $this->putDeed($game, '24105', 1, 1, 'right');
        $bobMayor = $this->putDeed($game, '24105', 2);
        $orphanage->getActions()[0]->resolveNoonBoot($game);

        $this->assertDeedAnnouncedOnApply($game, $aliceMayor, $orphanage);
        $this->assertDeedAnnouncedOnApply($game, $bobMayor, $orphanage);
        $this->assertDeedNotAnnounced($game, $orphanage);
        Assert::count(2, $this->applyLogs($game), 'one apply log per affected deed');

        $game->notify->messages = [];
        $game->world->queueEvent(EventFactory::createProductionPhaseEndEvent());
        $game->world->runEvents(true);

        $this->assertDeedAnnouncedOnExpiry($game, $aliceMayor);
        $this->assertDeedAnnouncedOnExpiry($game, $bobMayor);
        $this->assertDeedNotAnnounced($game, $orphanage);
        Assert::count(2, $this->expiryLogs($game), 'one expiry log per affected deed');
    }

    /**
     * @return list<array{channel:string,type:string,message:string,args:array}>
     */
    private function applyLogs(FrameworkActionsGame $game): array
    {
        return array_values(array_filter(
            $game->notifsOfType('message'),
            static fn(array $m): bool => str_contains(
                (string) ($m['message'] ?? ''),
                'gets -1 control and +2 production'
            )
        ));
    }

    /**
     * @return list<array{channel:string,type:string,message:string,args:array}>
     */
    private function expiryLogs(FrameworkActionsGame $game): array
    {
        return array_values(array_filter(
            $game->notifsOfType('message'),
            static fn(array $m): bool => str_contains(
                (string) ($m['message'] ?? ''),
                'no longer affected by'
            )
        ));
    }

    /**
     * @return list<array{channel:string,type:string,message:string,args:array}>
     */
    private function expiryLogsForDeed(FrameworkActionsGame $game, Deed $deed): array
    {
        return array_values(array_filter(
            $this->expiryLogs($game),
            static fn(array $m): bool => (int) ($m['args']['deed_id'] ?? 0) === $deed->Id
        ));
    }

    private function assertDeedAnnouncedOnApply(
        FrameworkActionsGame $game,
        Deed $deed,
        _24111 $source
    ): void {
        $found = false;
        foreach ($this->applyLogs($game) as $log) {
            if ((int) ($log['args']['deed_id'] ?? 0) !== $deed->Id) {
                continue;
            }
            Assert::same($deed->getInjectCode(), $log['args']['deed_inject_code'] ?? '', 'apply deed inject');
            Assert::same($source->getInjectCode(), $log['args']['source_inject_code'] ?? '', 'apply source inject');
            $found = true;
        }
        Assert::true($found, 'affected deed announced on apply');
    }

    private function assertDeedAnnouncedOnExpiry(FrameworkActionsGame $game, Deed $deed): void
    {
        $found = false;
        foreach ($this->expiryLogs($game) as $log) {
            if ((int) ($log['args']['deed_id'] ?? 0) !== $deed->Id) {
                continue;
            }
            Assert::same($deed->getInjectCode(), $log['args']['deed_inject_code'] ?? '', 'expiry deed inject');
            Assert::same('The Orphanage', $log['args']['effect_name'] ?? '', 'expiry effect name');
            Assert::true(
                in_array('effect_name', $log['args']['i18n'] ?? [], true),
                'expiry effect_name is i18n'
            );
            $found = true;
        }
        Assert::true($found, 'affected deed announced on expiry');
    }

    private function assertDeedNotAnnounced(FrameworkActionsGame $game, Deed $deed): void
    {
        foreach ($game->notifsOfType('message') as $log) {
            Assert::true(
                (int) ($log['args']['deed_id'] ?? 0) !== $deed->Id,
                'unaffected deed is not announced'
            );
        }
    }
}
