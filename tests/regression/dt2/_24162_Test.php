<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Dt2;

use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\PokerHand;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\dt2\_24162;
use Bga\Games\doomtown\cards\dt2\actions\Action_24162;
use Bga\Games\doomtown\cards\dt2\actions\Action_24162Cheatin;
use Bga\Games\doomtown\EventFactory;

/**
 * LeMat Revolver (_24162) — +1 Bonus Weapon; Cheatin' Resolution (boot to raise
 * hand rank by host's bullets) and Resolution (boot when host is Stud + shooter
 * and draw hand + top discard has 3 pairs of different values).
 */
class _24162_Test extends TestCase
{
    public function name(): string
    {
        return '_24162 LeMat Revolver';
    }

    public function tests(): array
    {
        return [
            'printed stats and +1 Bonus bullets' => fn () => $this->testPrintedStatsAndBonusBullets(),
            'Cheatin Resolution requires opponent cheatin and max 1 per round' => fn () => $this->testCheatinResolutionRequiresOpponentCheatinAndOnePerRound(),
            'Resolution requires Stud + shooter + 3 distinct pairs with top discard' => fn () => $this->testThreePairsResolutionRequiresStudShooterAndThreeDistinctPairs(),
            'four of a kind + pair is not 3 distinct pairs' => fn () => $this->testFourOfAKindPlusPairIsNotThreeDistinctPairs(),
            'Nightfall refresh clears Used' => fn () => $this->testNightfallRefreshClearsUsed(),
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
        $game->globals->set(Game::SHOOTOUT_ACTIVE, 1);
        $game->globals->set(Game::SHOOTOUT_LEADER_PLAYER_ID, 1);
        $game->globals->set(Game::SHOOTOUT_MARK_PLAYER_ID, 2);
        // WHY: empty-posse end is real; a shootout fixture needs both sides occupied.
        $leaderDude = $game->createCardInLocation('24070', $game->getPlayerBootHillName(1), 1, 1);
        $markDude = $game->createCardInLocation('24071', $game->getPlayerBootHillName(2), 2, 2);
        $game->globals->set(Game::SHOOTOUT_LEADER_POSSE, json_encode([$leaderDude->Id]));
        $game->globals->set(Game::SHOOTOUT_MARK_POSSE, json_encode([$markDude->Id]));
        $game->globals->set(Game::SHOOTOUT_RESOLUTION_PASS_COUNT, 0);
        $game->globals->set(Game::SHOOTOUT_HAND_RANK_DELTAS, '{}');
        $game->globals->set(Game::SHOOTOUT_HAND_RANK_MODIFIED, '[]');
        $game->globals->set(Game::SHOOTOUT_CHEATIN_RESOLUTION_USED_AGAINST, '[]');
        $game->activePlayerId = 1;
        $game->currentPlayerId = 1;
        $game->gamestate->transitions = [];
        $game->notify->messages = [];

        return $game;
    }

    private function putHostWithLeMat(
        FrameworkActionsGame $game,
        int $playerId,
        string $dudeCode = '24090',
        bool $inPosse = true
    ): array {
        $dude = $game->createCardInLocation($dudeCode, 'Town Square', $playerId, $playerId);
        Assert::instanceOf(Dude::class, $dude, 'host dude');
        $dude->Booted = false;
        $game->updateCardObjectInDb($dude);

        $lemat = $game->createCardInLocation('24162', 'Dude-' . $dude->Id, $playerId, $playerId);
        Assert::instanceOf(_24162::class, $lemat, 'lemat');
        $lemat->Booted = false;
        $game->updateCardObjectInDb($lemat);

        $game->refreshDudeAttachmentBonuses($dude);
        $dude = $game->getCardObjectFromDb($dude->Id);
        Assert::instanceOf(Dude::class, $dude, 'refreshed host dude');
        $game->world->addCardToWorld($dude);
        $game->world->addCardToWorld($lemat);

        if ($inPosse) {
            $posseKey = $playerId === 1 ? Game::SHOOTOUT_LEADER_POSSE : Game::SHOOTOUT_MARK_POSSE;
            $posse = json_decode((string) $game->globals->get($posseKey, '[]'), true) ?: [];
            $posse[] = $dude->Id;
            $game->globals->set($posseKey, json_encode($posse));
        }

        return [$dude, $lemat];
    }

    private function cheatinActionOf(_24162 $lemat): Action_24162Cheatin
    {
        foreach ($lemat->getActions() as $action) {
            if ($action instanceof Action_24162Cheatin) {
                return $action;
            }
        }
        Assert::true(false, 'Action_24162Cheatin missing');
        throw new \RuntimeException('unreachable');
    }

    private function resolutionActionOf(_24162 $lemat): Action_24162
    {
        foreach ($lemat->getActions() as $action) {
            if ($action instanceof Action_24162) {
                return $action;
            }
        }
        Assert::true(false, 'Action_24162 missing');
        throw new \RuntimeException('unreachable');
    }

    /**
     * @param list<array{0:string,1:int}> $faces
     */
    private function seedGamblingHand(
        FrameworkActionsGame $game,
        int $playerId,
        array $faces
    ): void {
        $loc = $game->getPlayerGamblingHandName($playerId);
        foreach ($faces as [$suit, $rank]) {
            $card = $game->createCardInLocation('24216', $loc, $playerId, $playerId);
            $card->Suit = $suit;
            $card->Rank = $rank;
            $card->ModifiedValue = $rank;
            $game->updateCardObjectInDb($card);
        }
    }

    private function putTopDiscard(
        FrameworkActionsGame $game,
        int $playerId,
        string $suit,
        int $rank
    ): void {
        $loc = $game->getPlayerDiscardName($playerId);
        $card = $game->createCardInLocation('24216', $loc, $playerId, $playerId);
        $card->Suit = $suit;
        $card->Rank = $rank;
        $card->ModifiedValue = $rank;
        $game->updateCardObjectInDb($card);
    }

    public function testPrintedStatsAndBonusBullets(): void
    {
        $game = $this->game();
        [$host, $lemat] = $this->putHostWithLeMat($game, 1, '24090', true);

        Assert::same('LeMat Revolver', $lemat->Title, 'title');
        Assert::same(2, $lemat->Cost, 'cost');
        Assert::same(7, $lemat->Rank, 'rank');
        Assert::same('Hearts', $lemat->Suit, 'suit');
        Assert::same(1, $lemat->Bullets, 'printed bullets');
        Assert::same('Bonus', $lemat->Shooter, 'bonus shooter');
        Assert::true($lemat->hasKeyword('Weapon'), 'Weapon keyword');
        Assert::same($host->Bullets + 1, $host->ModifiedBullets, 'host gains +1 bullets');
    }

    public function testCheatinResolutionRequiresOpponentCheatinAndOnePerRound(): void
    {
        $game = $this->game();
        [$host, $lemat] = $this->putHostWithLeMat($game, 1, '24090', true);
        $action = $this->cheatinActionOf($lemat);

        // Player 1 has a legal hand (Pair of 2s), Player 2 has a legal hand.
        $this->seedGamblingHand($game, 1, [
            ['Spades', 2], ['Hearts', 2], ['Clubs', 5], ['Diams', 8], ['Spades', 11],
        ]);
        $this->seedGamblingHand($game, 2, [
            ['Spades', 3], ['Hearts', 4], ['Clubs', 6], ['Diams', 9], ['Spades', 12],
        ]);

        Assert::false($action->isAvailableToPlayer(1, $game), 'unavailable when opponent is not cheatin');

        // Make Player 2's hand cheatin' (duplicate Spades 3).
        $game->setForcedCheatinHand(2, true);
        Assert::true($action->isAvailableToPlayer(1, $game), 'available when opponent is cheatin');

        // Choose and resolve.
        $game->actShootoutResolutionChosen($action->Id);
        Assert::same(['24162_cheatin'], $game->gamestate->transitions, 'transitioned to 24162_cheatin');

        $game->gamestate->transitions = [];
        $game->notify->messages = [];
        $action->resolveResolution($game);

        $reloaded = $game->getCardObjectFromDb($lemat->Id);
        Assert::instanceOf(_24162::class, $reloaded, 'reloaded lemat');
        Assert::true($reloaded->Booted, 'lemat booted');
        $reloadedAction = $this->cheatinActionOf($reloaded);
        Assert::true($reloadedAction->Used, 'action marked Used');

        $expectedRank = min(11, PokerHand::RANK_PAIR + $host->ModifiedBullets);
        $handWithMods = $game->evaluateGamblingHandWithMods(1);
        Assert::true($handWithMods !== null, 'evaluated hand');
        Assert::same($expectedRank, $handWithMods->handRank, 'hand rank raised by host bullets');
        Assert::true($game->hasCheatinResolutionBeenUsedAgainst(2), 'opponent marked as having had Cheatin Resolution used');
        Assert::same(['next'], $game->gamestate->transitions, 'advanced resolution');

        // Second copy of LeMat cannot use Cheatin' Resolution against Player 2 in the same round.
        [, $lemat2] = $this->putHostWithLeMat($game, 1, '24090', true);
        $action2 = $this->cheatinActionOf($lemat2);
        Assert::false($action2->isAvailableToPlayer(1, $game), 'second Cheatin Resolution blocked against same opponent');

        // Verify shootoutHandRankChanged and actionUsed notifications were emitted.
        $types = array_column($game->notify->messages, 'type');
        Assert::true(in_array('shootoutHandRankChanged', $types, true), 'shootoutHandRankChanged emitted');
        Assert::true(in_array('actionUsed', $types, true), 'actionUsed emitted');
        $rankNotifs = $game->notifsOfType('shootoutHandRankChanged');
        Assert::same(PokerHand::RANK_PAIR, $rankNotifs[0]['args']['oldHandRank'], 'old rank in LeMat notify');
        Assert::same($expectedRank, $rankNotifs[0]['args']['handRank'], 'new rank in LeMat notify');
        Assert::true(
            str_contains($rankNotifs[0]['message'], '${old_hand_rank} → ${hand_rank}'),
            'LeMat rank change log shows old → new hand rank'
        );
    }

    public function testThreePairsResolutionRequiresStudShooterAndThreeDistinctPairs(): void
    {
        $game = $this->game();
        // _24090 is a Stud dude; attach LeMat (+1 Bonus).
        [$host, $lemat] = $this->putHostWithLeMat($game, 1, '24090', true);
        $action = $this->resolutionActionOf($lemat);

        // Draw hand: 2, 2, 5, 5, 9 (Two Pair).
        $this->seedGamblingHand($game, 1, [
            ['Spades', 2], ['Hearts', 2], ['Clubs', 5], ['Diams', 5], ['Spades', 9],
        ]);
        $this->seedGamblingHand($game, 2, [
            ['Spades', 3], ['Hearts', 4], ['Clubs', 6], ['Diams', 8], ['Spades', 12],
        ]);

        // Not shooter yet → unavailable.
        $this->putTopDiscard($game, 1, 'Hearts', 9);
        Assert::false($action->isAvailableToPlayer(1, $game), 'unavailable when host is not shooter');

        // Make host the shooter.
        $game->globals->set(Game::SHOOTOUT_LEADER_SHOOTER_ID, $host->Id);
        Assert::true($action->isAvailableToPlayer(1, $game), 'available when Stud + shooter + 3 distinct pairs');

        // If all-Draw round is active (Dave _24086), host is no longer a Stud → unavailable.
        $game->globals->set(Game::SHOOTOUT_ALL_DRAW_ROUND, 1);
        Assert::false($action->isAvailableToPlayer(1, $game), 'unavailable when host is effectively Draw');
        $game->globals->set(Game::SHOOTOUT_ALL_DRAW_ROUND, 0);

        // Resolve!
        $game->actShootoutResolutionChosen($action->Id);
        Assert::same(['24162'], $game->gamestate->transitions, 'transitioned to 24162');

        $game->gamestate->transitions = [];
        $game->notify->messages = [];
        $action->resolveResolution($game);

        $reloaded = $game->getCardObjectFromDb($lemat->Id);
        Assert::instanceOf(_24162::class, $reloaded, 'reloaded lemat');
        Assert::true($reloaded->Booted, 'lemat booted');
        Assert::true($this->resolutionActionOf($reloaded)->Used, 'resolution action marked Used');

        $expectedRank = min(11, PokerHand::RANK_TWO_PAIR + $host->ModifiedBullets);
        $handWithMods = $game->evaluateGamblingHandWithMods(1);
        Assert::true($handWithMods !== null, 'evaluated hand');
        Assert::same($expectedRank, $handWithMods->handRank, 'hand rank raised by host bullets');
        Assert::same(['next'], $game->gamestate->transitions, 'advanced resolution');
    }

    public function testFourOfAKindPlusPairIsNotThreeDistinctPairs(): void
    {
        $game = $this->game();
        [$host, $lemat] = $this->putHostWithLeMat($game, 1, '24090', true);
        $game->globals->set(Game::SHOOTOUT_LEADER_SHOOTER_ID, $host->Id);

        // 2, 2, 2, 2, 5 + top discard 5 → only 2 distinct values (2 and 5).
        $this->seedGamblingHand($game, 1, [
            ['Spades', 2], ['Hearts', 2], ['Clubs', 2], ['Diams', 2], ['Spades', 5],
        ]);
        $this->putTopDiscard($game, 1, 'Hearts', 5);

        Assert::false(
            Action_24162::hasThreePairsWithTopDiscard($game, 1),
            'four-of-a-kind + pair is only 2 distinct values, not 3 pairs of different values'
        );
        Assert::false($this->resolutionActionOf($lemat)->isAvailableToPlayer(1, $game), 'action unavailable');
    }

    public function testNightfallRefreshClearsUsed(): void
    {
        $game = $this->game();
        [, $lemat] = $this->putHostWithLeMat($game, 1, '24090', true);
        $action = $this->resolutionActionOf($lemat);

        $game->world->buildWorld();
        $action->setUsed($game, true);
        $game->world->runEvents(true);

        $reloaded = $game->getCardObjectFromDb($lemat->Id);
        Assert::instanceOf(_24162::class, $reloaded, 'reloaded');
        Assert::true($this->resolutionActionOf($reloaded)->Used, 'Used before Nightfall');

        $game->world->queueEvent(EventFactory::createNightfallRefreshEvent(1));
        $game->world->runEvents(true);

        $after = $game->getCardObjectFromDb($lemat->Id);
        Assert::instanceOf(_24162::class, $after, 'after Nightfall');
        Assert::false($this->resolutionActionOf($after)->Used, 'Used cleared after Nightfall');
    }
}
