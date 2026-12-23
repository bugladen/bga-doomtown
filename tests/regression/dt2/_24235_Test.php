<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Dt2;

use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\dt2\_24235;
use Bga\Games\doomtown\cards\dt2\actions\Action_24235;

/**
 * Kidnappin' (_24235) — Noon Job, Boot: mark opposing dude; posse must have more
 * total bullets than mark; +1 bounty to each dude joining leader posse; on success
 * discard the mark.
 */
class _24235_Test extends TestCase
{
    public function name(): string
    {
        return '_24235 Kidnappin\'';
    }

    public function tests(): array
    {
        return [
            'available in Actin only with leader and opposing dude' => fn() => $this->testAvailableInActinOnlyWithLeaderAndOpposingDude(),
            'boot cost, bounty on join, and discard mark on success' => fn() => $this->testBootCostBountyOnJoinAndDiscardMarkOnSuccess(),
            'joiner gets bounty and leave refunds bounty' => fn() => $this->testJoinerGetsBountyAndLeaveRefundsBounty(),
            'fails when posse does not have more bullets than mark' => fn() => $this->testFailsWhenPosseDoesNotHaveMoreBulletsThanMark(),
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
        $game->globals->set(Game::CHOSEN_ACTION, '');
        $game->globals->set(Game::JOB_ACTIVE, 0);
        $game->globals->set(Game::JOB_SUCCESS, 0);
        $game->globals->set(Game::JOB_ACTION_ID, '');
        $game->globals->set(Game::JOB_CARD_ID, 0);
        $game->globals->set(Game::JOB_LEADER_ID, 0);
        $game->globals->set(Game::JOB_LEADER_PLAYER_ID, 0);
        $game->globals->set(Game::JOB_MARK_ID, 0);
        $game->globals->set(Game::JOB_MARK_LOCATION, '');
        $game->globals->set(Game::JOB_FORM_STEP, 0);
        $game->globals->set(Game::JOB_FORMING_SIDE, '');
        $game->globals->set(Game::JOB_LEADER_POSSE, '[]');
        $game->globals->set(Game::JOB_MARK_POSSE, '[]');
        $game->activePlayerId = 1;
        $game->currentPlayerId = 1;
        $game->gamestate->transitions = [];
        $game->notify->messages = [];
        $game->eventRows = [];
        $game->players[1]['player_stash'] = 5;
        $game->players[2]['player_stash'] = 5;

        return $game;
    }

    private function putDude(
        FrameworkActionsGame $game,
        string $code,
        int $playerId,
        string $location,
        int $bullets = 1
    ): Dude {
        $dude = $game->createCardInLocation($code, $location, $playerId, $playerId);
        Assert::instanceOf(Dude::class, $dude, 'dude');
        $dude->Booted = false;
        $dude->Bullets = $bullets;
        $dude->ModifiedBullets = $bullets;
        $game->updateCardObjectInDb($dude);
        $game->world->addCardToWorld($dude);

        return $dude;
    }

    private function putKidnappinInHand(FrameworkActionsGame $game, int $playerId): _24235
    {
        $hand = $game->getPlayerHandName($playerId);
        $card = $game->createCardInLocation('24235', $hand, $playerId, $playerId);
        Assert::instanceOf(_24235::class, $card, 'kidnappin');
        $game->world->addCardToWorld($card);
        return $card;
    }

    public function testAvailableInActinOnlyWithLeaderAndOpposingDude(): void
    {
        $game = $this->game();
        $kidnappin = $this->putKidnappinInHand($game, 1);
        $action = $kidnappin->getActions()[0];
        Assert::instanceOf(Action_24235::class, $action, 'Action_24235');

        // No leader and no opposing dude
        Assert::false($action->isAvailableToPlayer(1, $game), 'unavailable without leader or mark');

        // Add leader only
        $leader = $this->putDude($game, '24078', 1, Game::LOCATION_TOWN_SQUARE, 2);
        Assert::false($action->isAvailableToPlayer(1, $game), 'unavailable without opposing dude');

        // Add opposing dude
        $this->putDude($game, '24078', 2, Game::LOCATION_TOWN_SQUARE, 1);
        Assert::true($action->isAvailableToPlayer(1, $game), 'available with unbooted leader and opposing dude');

        // Boot leader -> no unbooted leader
        $leader->Booted = true;
        $game->updateCardObjectInDb($leader);
        Assert::false($action->isAvailableToPlayer(1, $game), 'unavailable when no unbooted leader');
    }

    public function testBootCostBountyOnJoinAndDiscardMarkOnSuccess(): void
    {
        $game = $this->game();
        $kidnappin = $this->putKidnappinInHand($game, 1);
        $action = $kidnappin->getActions()[0];

        $leader = $this->putDude($game, '24078', 1, Game::LOCATION_TOWN_SQUARE, 3);
        $mark = $this->putDude($game, '24078', 2, $game->getPlayerHomeName(2), 1);
        $mark->Bounty = 2;
        $game->updateCardObjectInDb($mark);

        // Choose action -> chooseLeader
        $game->actHighNoonActinChosen($action->Id);
        Assert::same('chooseLeader', $game->gamestate->transitions[count($game->gamestate->transitions) - 1], 'chooseLeader');

        // Select leader -> pays, boots leader, discards action, transitions to 24235
        $game->actSelectInHandActionLeader($leader->Id);
        $reloadedLeader = $game->getCardObjectFromDb($leader->Id);
        Assert::instanceOf(Dude::class, $reloadedLeader, 'reloaded leader');
        Assert::true($reloadedLeader->Booted, 'leader booted for Noon Job, Boot cost');

        $reloadedCard = $game->getCardObjectFromDb($kidnappin->Id);
        Assert::same($game->getPlayerDiscardName(1), $reloadedCard->Location, 'hand Action discarded on announce');
        Assert::same('24235', $game->gamestate->transitions[count($game->gamestate->transitions) - 1], 'transitions to 24235');

        // Select mark -> leader joins posse (+1 bounty) -> no other dudes -> offerMarkJobOpposition
        $jobAction = $game->getActiveJobAction();
        Assert::instanceOf(Action_24235::class, $jobAction, 'active job action');
        $jobAction->resolveSelectMark($game, $mark->Id);

        $reloadedLeader = $game->getCardObjectFromDb($leader->Id);
        Assert::same(1, (int) $reloadedLeader->Bounty, 'leader gains 1 bounty on joining posse');

        // Unopposed -> job succeeds -> leader home booted, mark discarded (not aced), bounty collected
        $game->activePlayerId = 2;
        $game->currentPlayerId = 2;
        $game->actDoneFormingJobPosse();
        $game->stJobCheckOpposition();
        $game->stJobResolve();

        $finalLeader = $game->getCardObjectFromDb($leader->Id);
        Assert::same($game->getPlayerHomeName(1), $finalLeader->Location, 'leader sent home');
        Assert::true($finalLeader->Booted, 'leader booted');

        $finalMark = $game->getCardObjectFromDb($mark->Id);
        Assert::same($game->getPlayerDiscardName(2), $finalMark->Location, 'mark discarded to owner discard pile');
        Assert::same(7, (int) $game->players[1]['player_stash'], 'leader controller collects mark bounty');
    }

    public function testJoinerGetsBountyAndLeaveRefundsBounty(): void
    {
        $game = $this->game();
        $kidnappin = $this->putKidnappinInHand($game, 1);
        $action = $kidnappin->getActions()[0];

        $leader = $this->putDude($game, '24078', 1, Game::LOCATION_TOWN_SQUARE, 1);
        $ally = $this->putDude($game, '24079', 1, Game::LOCATION_TOWN_SQUARE, 2);
        $mark = $this->putDude($game, '24078', 2, $game->getPlayerHomeName(2), 2);

        $game->actHighNoonActinChosen($action->Id);
        $game->actSelectInHandActionLeader($leader->Id);
        $jobAction = $game->getActiveJobAction();
        Assert::instanceOf(Action_24235::class, $jobAction, 'active job action');
        $jobAction->resolveSelectMark($game, $mark->Id);

        // Ally joins at step 1 -> gains 1 bounty
        $game->actJoinJobPosse($ally->Id);
        $reloadedAlly = $game->getCardObjectFromDb($ally->Id);
        Assert::same(1, (int) $reloadedAlly->Bounty, 'ally gains 1 bounty on join');

        // Ally leaves -> 1 bounty refunded
        $game->actLeaveJobPosse($ally->Id);
        $reloadedAlly = $game->getCardObjectFromDb($ally->Id);
        Assert::same(0, (int) $reloadedAlly->Bounty, 'ally bounty refunded on leave');

        // Ally rejoins -> total bullets 1+2=3 > 2 -> valid
        $game->actJoinJobPosse($ally->Id);
        $reloadedAlly = $game->getCardObjectFromDb($ally->Id);
        Assert::same(1, (int) $reloadedAlly->Bounty, 'ally gains 1 bounty on rejoin');
        Assert::true($jobAction->isJobLeaderPosseValid($game), 'posse bullets (3) > mark bullets (2)');
    }

    public function testFailsWhenPosseDoesNotHaveMoreBulletsThanMark(): void
    {
        $game = $this->game();
        $kidnappin = $this->putKidnappinInHand($game, 1);
        $action = $kidnappin->getActions()[0];

        // Leader has 2 bullets, mark has 2 bullets (not strictly more) and no other dudes to join
        $leader = $this->putDude($game, '24078', 1, Game::LOCATION_TOWN_SQUARE, 2);
        $mark = $this->putDude($game, '24078', 2, $game->getPlayerHomeName(2), 2);

        $game->actHighNoonActinChosen($action->Id);
        $game->actSelectInHandActionLeader($leader->Id);
        $jobAction = $game->getActiveJobAction();
        Assert::instanceOf(Action_24235::class, $jobAction, 'active job action');
        $jobAction->resolveSelectMark($game, $mark->Id);

        // Job failed cleanly and cleared job state
        Assert::same(0, (int) $game->globals->get(Game::JOB_ACTIVE, 0), 'job cleared after failing bullet check');
        $finalMark = $game->getCardObjectFromDb($mark->Id);
        Assert::same($game->getPlayerHomeName(2), $finalMark->Location, 'mark remains in play');
    }
}
