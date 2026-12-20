<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Dt2;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Deed;
use Bga\Games\doomtown\cards\dt2\_24124;

/**
 * Sherman Mortgage (_24124):
 * - When a shootout starts, boot this deed.
 * - While unbooted, increase the cost of each other player's deeds by 1 for every
 *   four deeds that player owns (round down).
 */
class _24124_Test extends TestCase
{
    public function name(): string
    {
        return '_24124 Sherman Mortgage';
    }

    public function tests(): array
    {
        return [
            'printed stats & keywords' => fn() => $this->testPrintedStatsAndKeywords(),
            'shootout start boots unbooted Sherman Mortgage' => fn() => $this->testShootoutStartBootsUnbootedShermanMortgage(),
            'cost increase scales per 4 owned deeds for other players' => fn() => $this->testCostIncreaseScalesPerFourOwnedDeedsForOtherPlayers(),
            'two Shermans from different owners stack & boot together (3 players)' => fn() => $this->testTwoShermansFromDifferentOwnersStackAndBootTogether(),
            'per-owner Unique check allows opponent copy and enforces own Boot Hill' => fn() => $this->testPerOwnerUniqueAllowsOpponentCopyAndBlocksOwnBootHill(),
            'actBuildDeed enforces/pays increased cost & hand overlay syncs' => fn() => $this->testActBuildDeedEnforcesAndPaysIncreasedCostAndHandOverlaySyncs(),
            'live handCostsChanged on 4th deed build, discard, unboot, control flip & Nightfall draw' => fn() => $this->testLiveHandCostOverlayEdges(),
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
        $game->activePlayerId = 2;
        $game->currentPlayerId = 2;
        $game->gamestate->transitions = [];
        $game->notify->messages = [];
        $game->eventRows = [];
        $game->players[1]['player_stash'] = 10;
        $game->players[2]['player_stash'] = 10;

        return $game;
    }

    private function putSherman(FrameworkActionsGame $game, int $controllerId, bool $booted = false): _24124
    {
        $location = $game->getPlayerStreetLeftName($controllerId);
        $deed = $game->createCardInLocation('24124', $location, $controllerId, $controllerId);
        Assert::instanceOf(_24124::class, $deed, 'sherman mortgage');
        $order = (int) $game->cards->countCardsInLocation($location);
        $game->moveCard($deed->Id, $location, max(1, $order), $deed);
        $deed->Booted = $booted;
        $game->updateCardObjectInDb($deed);
        $game->world->addCardToWorld($deed);

        return $deed;
    }

    private function putDeed(
        FrameworkActionsGame $game,
        int $ownerId,
        ?int $controllerId = null,
        string $code = '24112'
    ): Deed {
        $controllerId = $controllerId ?? $ownerId;
        $location = $game->getPlayerStreetRightName($ownerId);
        $deed = $game->createCardInLocation($code, $location, $ownerId, $controllerId);
        Assert::instanceOf(Deed::class, $deed, 'deed');
        $order = (int) $game->cards->countCardsInLocation($location);
        $game->moveCard($deed->Id, $location, max(1, $order), $deed);
        $deed->OwnerId = $ownerId;
        $deed->ControllerId = $controllerId;
        $game->updateCardObjectInDb($deed);
        $game->world->addCardToWorld($deed);

        return $deed;
    }

    public function testPrintedStatsAndKeywords(): void
    {
        $card = new _24124();
        Assert::same('24124', $card->Code, 'code');
        Assert::same('Sherman Mortgage', $card->Title, 'title');
        Assert::same('Diams7', $card->Value, 'value');
        Assert::same(7, $card->Rank, 'rank');
        Assert::same(2, $card->Cost, 'cost');
        Assert::same(1, $card->Control, 'control');
        Assert::same(1, $card->Production, 'production');
        Assert::true($card->hasKeyword('Public'), 'Public keyword');
    }

    public function testShootoutStartBootsUnbootedShermanMortgage(): void
    {
        $game = $this->game();
        $sherman = $this->putSherman($game, 1, false);
        $inHand = $game->createCardInLocation('24124', $game->getPlayerHandName(1), 1, 1);

        $game->notify->messages = [];
        $game->world->queueEvent(EventFactory::createShootoutStartedEvent('Town Square', 1, 2, false));
        $game->world->runEvents(true);

        $reloaded = $game->getCardObjectFromDb($sherman->Id);
        Assert::true($reloaded->Booted, 'in-play Sherman Mortgage boots when a shootout starts');

        $reloadedHand = $game->getCardObjectFromDb($inHand->Id);
        Assert::false($reloadedHand->Booted, 'Sherman Mortgage in hand does not boot');

        $bootNotifs = array_values(array_filter(
            $game->notify->messages,
            fn(array $m): bool => $m['type'] === 'cardBooted' && ($m['args']['card_id'] ?? 0) === $sherman->Id
        ));
        Assert::same(1, count($bootNotifs), 'one cardBooted notify for Sherman Mortgage');

        // Second shootout while already booted does not re-boot.
        $game->notify->messages = [];
        $game->world->queueEvent(EventFactory::createShootoutStartedEvent('Town Square', 1, 2, true));
        $game->world->runEvents(true);
        $bootNotifs2 = array_values(array_filter(
            $game->notify->messages,
            fn(array $m): bool => $m['type'] === 'cardBooted' && ($m['args']['card_id'] ?? 0) === $sherman->Id
        ));
        Assert::same(0, count($bootNotifs2), 'already-booted Sherman Mortgage does not double-boot');
    }

    public function testCostIncreaseScalesPerFourOwnedDeedsForOtherPlayers(): void
    {
        $game = $this->game();
        $sherman = $this->putSherman($game, 1, false);

        // Bob's deed in hand (printed cost 2 — _24112 Yan Li's Tailoring).
        $handDeed = $game->createCardInLocation('24113', $game->getPlayerHandName(2), 2, 2);
        Assert::instanceOf(Deed::class, $handDeed, 'hand deed');
        $printed = (int) $handDeed->Cost;

        // 0..3 owned deeds → +0
        for ($i = 0; $i < 3; $i++) {
            $this->putDeed($game, 2);
            Assert::same($printed, $handDeed->getEffectiveCost($game, 2), "with " . ($i + 1) . " owned deeds → +0");
        }

        // 4th owned deed (even if controlled by Alice!) → +1
        $this->putDeed($game, 2, 1);
        Assert::same($printed + 1, $handDeed->getEffectiveCost($game, 2), '4 owned deeds (incl. opponent-controlled) → +1');

        // 5..7 owned deeds → still +1
        for ($i = 0; $i < 3; $i++) {
            $this->putDeed($game, 2);
            Assert::same($printed + 1, $handDeed->getEffectiveCost($game, 2), '5..7 owned deeds → +1');
        }

        // 8th owned deed → +2
        $this->putDeed($game, 2);
        Assert::same($printed + 2, $handDeed->getEffectiveCost($game, 2), '8 owned deeds → +2');

        // Alice (controller of Sherman Mortgage) is NOT affected even with 4+ owned deeds.
        for ($i = 0; $i < 4; $i++) {
            $this->putDeed($game, 1);
        }
        $aliceHandDeed = $game->createCardInLocation('24112', $game->getPlayerHandName(1), 1, 1);
        Assert::instanceOf(Deed::class, $aliceHandDeed, 'alice hand deed');
        Assert::same((int) $aliceHandDeed->Cost, $aliceHandDeed->getEffectiveCost($game, 1), 'controller own deeds unaffected');

        // Booting Sherman Mortgage removes the increase.
        $sherman->Booted = true;
        $game->updateCardObjectInDb($sherman);
        Assert::same($printed, $handDeed->getEffectiveCost($game, 2), 'booted Sherman Mortgage adds +0');
    }

    /**
     * Deeds are Unique by default (rulebook: each player may have one copy in play), so two
     * Shermans can only come from two different owners. Each one taxes every other player's
     * deeds independently, so a third player's deed rises by +1 per Sherman.
     */
    public function testTwoShermansFromDifferentOwnersStackAndBootTogether(): void
    {
        $game = $this->game3();
        $aliceSherman = $this->putSherman($game, 1, false);
        $bobSherman = $this->putSherman($game, 2, false);

        // Carol (3) owns 4 deeds → each Sherman adds +1 to her deeds.
        for ($i = 0; $i < 4; $i++) {
            $this->putDeed($game, 3, 3, '24112');
        }
        $carolHand = $game->createCardInLocation('24113', $game->getPlayerHandName(3), 3, 3);
        Assert::instanceOf(Deed::class, $carolHand, 'carol hand deed');
        Assert::same((int) $carolHand->Cost + 2, $carolHand->getEffectiveCost($game, 3), 'two Shermans from other owners → +2');

        // Alice's own Sherman never taxes Alice; Bob's Sherman does (Alice owns 4 with her Sherman counted).
        for ($i = 0; $i < 3; $i++) {
            $this->putDeed($game, 1, 1, '24112');
        }
        $aliceHand = $game->createCardInLocation('24113', $game->getPlayerHandName(1), 1, 1);
        Assert::instanceOf(Deed::class, $aliceHand, 'alice hand deed');
        Assert::same((int) $aliceHand->Cost + 1, $aliceHand->getEffectiveCost($game, 1), 'Alice taxed only by Bob\'s Sherman');

        // Both fire on shootout start.
        $game->world->queueEvent(EventFactory::createShootoutStartedEvent('Town Square', 1, 3, false));
        $game->world->runEvents(true);
        Assert::true($game->getCardObjectFromDb($aliceSherman->Id)->Booted, 'Alice Sherman boots');
        Assert::true($game->getCardObjectFromDb($bobSherman->Id)->Booted, 'Bob Sherman boots');
        Assert::same((int) $carolHand->Cost, $carolHand->getEffectiveCost($game, 3), 'both booted → printed cost for Carol');
    }

    public function testPerOwnerUniqueAllowsOpponentCopyAndBlocksOwnBootHill(): void
    {
        $game = $this->game();
        // Alice has Sherman Mortgage in play; Bob can still build his own copy.
        $this->putSherman($game, 1, false);
        $bobShermanHand = $game->createCardInLocation('24124', $game->getPlayerHandName(2), 2, 2);
        Assert::instanceOf(Deed::class, $bobShermanHand, 'bob sherman in hand');
        Assert::true($game->canBuildDeed($bobShermanHand, 2, 10), 'Bob can build his own Unique Sherman Mortgage');
        $game->actBuildDeed($bobShermanHand->Id, 'left');

        // Bob cannot build a second copy of his own Sherman Mortgage.
        $bobSecondCopy = $game->createCardInLocation('24124', $game->getPlayerHandName(2), 2, 2);
        Assert::instanceOf(Deed::class, $bobSecondCopy, 'bob second sherman');
        Assert::false($game->canBuildDeed($bobSecondCopy, 2, 10), 'Bob cannot own two Unique copies in play');

        // Copy in Bob's own Boot Hill blocks Bob, but copy in Alice's Boot Hill does not block Bob.
        $game2 = $this->game();
        $game2->createCardInLocation('24124', $game2->getPlayerBootHillName(1), 1, 1);
        $bobCopy = $game2->createCardInLocation('24124', $game2->getPlayerHandName(2), 2, 2);
        Assert::instanceOf(Deed::class, $bobCopy, 'bob copy');
        Assert::true($game2->canBuildDeed($bobCopy, 2, 10), 'Alice Boot Hill does not block Bob');

        $game2->createCardInLocation('24124', $game2->getPlayerBootHillName(2), 2, 2);
        Assert::false($game2->canBuildDeed($bobCopy, 2, 10), 'Bob own Boot Hill blocks Bob');
    }

    private function game3(): FrameworkActionsGame
    {
        $game = new FrameworkActionsGame();
        $game->seedPlayers([
            1 => ['player_name' => 'Alice', 'player_color' => 'aa0000'],
            2 => ['player_name' => 'Bob', 'player_color' => '0000aa'],
            3 => ['player_name' => 'Carol', 'player_color' => '00aa00'],
        ]);
        $game->globals->set(Game::DEALER, 1);
        $game->globals->set(Game::PHASE, Game::PHASE_HIGH_NOON);
        $game->globals->set(Game::PASS_COUNT, 0);
        $game->activePlayerId = 3;
        $game->currentPlayerId = 3;
        $game->gamestate->transitions = [];
        $game->notify->messages = [];
        $game->eventRows = [];
        foreach ([1, 2, 3] as $pid) {
            $game->players[$pid]['player_stash'] = 10;
        }

        return $game;
    }

    public function testActBuildDeedEnforcesAndPaysIncreasedCostAndHandOverlaySyncs(): void
    {
        $game = $this->game();
        $sherman = $this->putSherman($game, 1, false);
        for ($i = 0; $i < 4; $i++) {
            $this->putDeed($game, 2);
        }

        $handDeed = $game->createCardInLocation('24113', $game->getPlayerHandName(2), 2, 2);
        Assert::instanceOf(Deed::class, $handDeed, 'hand deed');
        $printed = (int) $handDeed->Cost;
        $effective = $printed + 1;

        // Hand properties ship effectiveCost when increased.
        $handProps = $game->getCardPropertiesInPlayerHand(2);
        Assert::same($effective, $handProps[0]['effectiveCost'] ?? null, 'hand overlay carries increased effectiveCost');

        // Stash equal to printed cost is rejected.
        $game->players[2]['player_stash'] = $printed;
        Assert::false($game->canBuildDeed($handDeed, 2, $printed), 'cannot build with only printed cost');
        Assert::throws(
            fn() => $game->actBuildDeed($handDeed->Id, 'left'),
            'not have enough Ghost Rock',
            'actBuildDeed rejects when stash < effective cost'
        );

        // Stash equal to effective cost succeeds, deducts effective cost, and logs the source.
        $game->players[2]['player_stash'] = $effective;
        $game->notify->messages = [];
        $game->actBuildDeed($handDeed->Id, 'left');
        Assert::same(0, $game->players[2]['player_stash'], 'deducted increased effective cost');

        $playDeedNotifs = $game->notifsOfType('playDeed');
        Assert::count(1, $playDeedNotifs, 'one playDeed notify');
        Assert::same(1, $playDeedNotifs[0]['args']['cost_increase'] ?? null, 'playDeed logs cost_increase');
        Assert::same(
            $sherman->getInjectCode(),
            $playDeedNotifs[0]['args']['cost_source_inject_code'] ?? null,
            'playDeed logs Sherman Mortgage inject code as cost source'
        );

        // Booting Sherman Mortgage on shootout start notifies handCostsChanged for remaining hand deeds.
        $handDeed2 = $game->createCardInLocation('24112', $game->getPlayerHandName(2), 2, 2);
        $game->notify->messages = [];
        $game->world->queueEvent(EventFactory::createShootoutStartedEvent('Town Square', 1, 2, false));
        $game->world->runEvents(true);

        $costNotifs = array_values(array_filter(
            $game->notify->messages,
            fn(array $m): bool => $m['type'] === 'handCostsChanged' && ($m['channel'] ?? '') === 'player:2'
        ));
        Assert::true(count($costNotifs) >= 1, 'handCostsChanged sent to Bob when Sherman Mortgage boots');
        $lastCosts = $costNotifs[count($costNotifs) - 1]['args']['costs'] ?? [];
        Assert::true(array_key_exists('effectiveCost', $lastCosts[0]), 'effectiveCost key present');
        Assert::same(null, $lastCosts[0]['effectiveCost'], 'effectiveCost clears to null after boot');
        unset($sherman, $handDeed2);
    }

    /** Last private handCostsChanged payload for $playerId, keyed by card id. */
    private function lastHandCosts(FrameworkActionsGame $game, int $playerId): ?array
    {
        $found = null;
        foreach ($game->notifsOfType('handCostsChanged') as $m) {
            if (($m['channel'] ?? '') === 'player:' . $playerId) {
                $found = [];
                foreach ($m['args']['costs'] as $entry) {
                    $found[(int) $entry['id']] = $entry['effectiveCost'];
                }
            }
        }

        return $found;
    }

    public function testLiveHandCostOverlayEdges(): void
    {
        $game = $this->game();
        $sherman = $this->putSherman($game, 1, false);

        // Bob has 3 owned deeds in play and two deeds in hand: building the 4th raises the other's hand cost.
        $owned = [];
        for ($i = 0; $i < 3; $i++) {
            $owned[] = $this->putDeed($game, 2, 2, '24113');
        }
        $fourthDeed = $game->createCardInLocation('24122', $game->getPlayerHandName(2), 2, 2);
        $otherHandDeed = $game->createCardInLocation('24114', $game->getPlayerHandName(2), 2, 2);
        Assert::instanceOf(Deed::class, $otherHandDeed, 'other hand deed');
        $printedOther = (int) $otherHandDeed->Cost;

        $game->notify->messages = [];
        $game->actBuildDeed($fourthDeed->Id, 'left');
        $costsAfterBuild = $this->lastHandCosts($game, 2);
        Assert::true($costsAfterBuild !== null, 'handCostsChanged sent to Bob when 4th deed built');
        Assert::same($printedOther + 1, $costsAfterBuild[$otherHandDeed->Id] ?? null, 'other hand deed rises to printed + 1');

        // Discarding one of Bob's owned deeds (4 → 3) clears the overlay back to null.
        $game->notify->messages = [];
        $game->world->queueEvent(EventFactory::createCardDiscardedFromPlayEvent(
            2,
            $owned[0]->Id,
            $owned[0]->Location
        ));
        $game->world->runEvents(true);
        $costsAfterDiscard = $this->lastHandCosts($game, 2);
        Assert::true($costsAfterDiscard !== null && array_key_exists($otherHandDeed->Id, $costsAfterDiscard), 'handCostsChanged sent on discard');
        Assert::same(null, $costsAfterDiscard[$otherHandDeed->Id], 'overlay clears when owned deeds drop below 4');

        // Restore Bob to 4 owned deeds, boot Sherman Mortgage, then unboot via EventCardUnbooted (Nightfall).
        $this->putDeed($game, 2, 2, '24113');
        $sherman->Booted = true;
        $game->updateCardObjectInDb($sherman);
        $game->world->addCardToWorld($sherman);

        $game->notify->messages = [];
        $game->world->queueEvent(EventFactory::createCardUnbootedEvent(1, $sherman->Id));
        $game->world->runEvents(true);
        $costsAfterUnboot = $this->lastHandCosts($game, 2);
        Assert::same($printedOther + 1, $costsAfterUnboot[$otherHandDeed->Id] ?? null, 'overlay re-applies when Sherman Mortgage unboots');

        // Flipping control of Sherman Mortgage from Alice to Bob clears Bob's increase and taxes Alice (4+ owned).
        for ($i = 0; $i < 4; $i++) {
            $this->putDeed($game, 1, 1, '24113');
        }
        $aliceHandDeed = $game->createCardInLocation('24114', $game->getPlayerHandName(1), 1, 1);
        Assert::instanceOf(Deed::class, $aliceHandDeed, 'alice hand deed');
        $bobDude = $game->createCardInLocation('24082', 'Deed-' . $sherman->Id, 2, 2);
        $game->world->addCardToWorld($bobDude);

        $game->notify->messages = [];
        $game->applyDeedControlCheck($sherman->Id);
        $bobCostsAfterFlip = $this->lastHandCosts($game, 2);
        $aliceCostsAfterFlip = $this->lastHandCosts($game, 1);
        Assert::same(null, $bobCostsAfterFlip[$otherHandDeed->Id], 'Bob no longer taxed once he controls Sherman Mortgage');
        Assert::same((int) $aliceHandDeed->Cost + 1, $aliceCostsAfterFlip[$aliceHandDeed->Id] ?? null, 'Alice now taxed by Bob-controlled Sherman Mortgage');

        // Nightfall hand refill drawCard ships effectiveCost directly on a newly drawn deed for Alice.
        $deckDeed = $game->createCardInLocation('24114', $game->getPlayerDeckName(1), 1, 1);
        $game->globals->set(Game::NIGHTFALL_PLAYER, 1);
        $game->notify->messages = [];
        $game->stNightfallRefill();
        $drawNotifs = array_values(array_filter(
            $game->notify->messages,
            fn(array $m): bool => $m['type'] === 'drawCard'
                && ($m['channel'] ?? '') === 'player:1'
                && (int) ($m['args']['card']['id'] ?? 0) === $deckDeed->Id
        ));
        Assert::same(1, count($drawNotifs), 'Nightfall refill emitted drawCard for deck deed');
        Assert::same(
            (int) $deckDeed->Cost + 1,
            $drawNotifs[0]['args']['card']['effectiveCost'] ?? null,
            'drawCard ships increased effectiveCost immediately'
        );
    }
}
