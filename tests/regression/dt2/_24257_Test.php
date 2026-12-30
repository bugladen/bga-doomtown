<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Dt2;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States\dt2\State_shootoutResolution24257;
use Bga\Games\doomtown\States\dt2\State_shootoutResolution24257Ace;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\dt2\_24257;
use Bga\Games\doomtown\cards\dt2\actions\Action_24257;

/**
 * Point Blank (_24257) — Resolution: Boot your non-token stud dude in this
 * posse. Opponent must ace a posse dude with lower bullets.
 */
final class _24257_Test extends TestCase
{
    public function name(): string
    {
        return 'dt2/_24257 (Point Blank)';
    }

    public function tests(): array
    {
        return [
            'printed stats match card art' => fn () => $this->testPrintedStatsMatchCardArt(),
            'listed on Resolution, not Actin, Shootout plays, or Gamblin' => fn () => $this->testListedOnlyOnShootoutResolution(),
            'availability gates stud, token, boot, and lower-bullet ace' => fn () => $this->testAvailabilityGates(),
            'Hiding in the Shadows does not block a Resolution ace' => fn () => $this->testHidingDoesNotBlockResolutionAce(),
            'back leaves the card in hand' => fn () => $this->testBackLeavesCardInHand(),
            'confirm boots the stud and opponent aces a lower-bullet dude' => fn () => $this->testConfirmBootsAndOpponentAces(),
            'acing the last opposing dude ends the shootout' => fn () => $this->testAceLastOpposingDudeEndsShootout(),
            'wanted ace pays bounty to the Point Blank caster' => fn () => $this->testWantedAcePaysBountyToCaster(),
            'rejects illegal boot and ace targets' => fn () => $this->testRejectsIllegalTargets(),
        ];
    }

    /**
     * @return array{FrameworkActionsGame, Dude, Dude, Dude, \Bga\Games\doomtown\cards\Card}
     */
    private function setupShootout(): array
    {
        $game = new FrameworkActionsGame();
        $game->seedPlayers([
            101 => ['player_name' => 'Alice', 'player_color' => 'aa0000'],
            102 => ['player_name' => 'Bob', 'player_color' => '0000aa'],
        ]);
        $game->activePlayerId = 101;
        $game->currentPlayerId = 101;
        $game->players[101]['player_stash'] = 5;
        $game->players[102]['player_stash'] = 5;

        /** @var Dude $aliceStud */
        $aliceStud = $game->createCardInLocation('24046', 'Town Square', 101, 101);
        /** @var Dude $bobLow */
        $bobLow = $game->createCardInLocation('24021', 'Town Square', 102, 102);
        /** @var Dude $bobDraw */
        $bobDraw = $game->createCardInLocation('24023', 'Town Square', 102, 102);
        $card = $game->createCardInLocation('24257', 'Hand-101', 101, 101);

        $game->globals->set(Game::SHOOTOUT_ACTIVE, 1);
        $game->globals->set(Game::SHOOTOUT_LOCATION, 'Town Square');
        $game->globals->set(Game::SHOOTOUT_LEADER_PLAYER_ID, 101);
        $game->globals->set(Game::SHOOTOUT_MARK_PLAYER_ID, 102);
        $game->globals->set(Game::SHOOTOUT_LEADER_POSSE, json_encode([$aliceStud->Id]));
        $game->globals->set(Game::SHOOTOUT_MARK_POSSE, json_encode([$bobLow->Id, $bobDraw->Id]));
        $game->globals->set(Game::POINT_BLANK_CONTEXT, '');
        $game->gamestate->transitions = [];
        $game->notify->messages = [];

        return [$game, $aliceStud, $bobLow, $bobDraw, $card];
    }

    private function choosePointBlank(FrameworkActionsGame $game): Action_24257
    {
        $available = $game->getAvailableResolutionActionsForPlayer(101);
        Assert::true($available !== [], 'Point Blank available');
        /** @var Action_24257 $action */
        $action = $available[0]['action'];
        $game->globals->set(Game::CHOSEN_ACTION, $action->Id);
        $game->transitionToChosenResolutionAction($action);

        return $action;
    }

    public function testPrintedStatsMatchCardArt(): void
    {
        $card = new _24257();
        Assert::same('24257', $card->Code, 'code');
        Assert::same(0, $card->Cost, 'cost');
        Assert::same(13, $card->Rank, 'rank');
        Assert::same('Clubs13', $card->Value, 'value');
        Assert::same(2, $card->Quantity, 'quantity');
        Assert::true($card instanceof \Bga\Games\doomtown\cards\IHasActions, 'IHasActions');
        Assert::true($card->getActions()[0] instanceof Action_24257, 'Action_24257');
        Assert::true($card->getActions()[0]->isResolutionAction(), 'Resolution Action');
        Assert::false($card->getActions()[0]->isCheatinResolutionAction(), 'not Cheatin Resolution');
    }

    public function testListedOnlyOnShootoutResolution(): void
    {
        [$game] = $this->setupShootout();

        Assert::same(1, count($game->getAvailableResolutionActionsForPlayer(101)), 'listed on Resolution hub');
        Assert::same([], $game->getAvailableNoonActionsForPlayer(101), 'not listed in Actin');
        Assert::same([], $game->getAvailableShootoutActionsForPlayer(101), 'not listed in Shootout plays');
        Assert::same([], $game->getAvailableGamblinCheatinResolutionActionsForPlayer(101), 'not listed in Gamblin');

        $game->globals->set(Game::SHOOTOUT_LOCATION, '');
        Assert::same([], $game->getAvailableResolutionActionsForPlayer(101), 'not available outside shootout');
    }

    public function testAvailabilityGates(): void
    {
        [$game, $aliceStud, $bobLow, $bobDraw] = $this->setupShootout();

        /** @var Action_24257 $action */
        $action = $game->getAvailableResolutionActionsForPlayer(101)[0]['action'];
        Assert::same([$aliceStud->Id], $action->getEligibleStudDudeIds($game, 101), 'unbooted non-token stud listed');
        Assert::same([$bobLow->Id], $action->getAceTargetDudeIds($game, 101, $aliceStud->Id), 'only strictly lower bullets');

        $aliceStud->Booted = true;
        $game->updateCardObjectInDb($aliceStud);
        Assert::false($action->isAvailableToPlayer(101, $game), 'booted stud cannot pay Boot');

        $aliceStud->Booted = false;
        $game->updateCardObjectInDb($aliceStud);

        $drawDude = $game->createCardInLocation('24023', 'Town Square', 101, 101);
        $game->globals->set(Game::SHOOTOUT_LEADER_POSSE, json_encode([$drawDude->Id]));
        Assert::false($action->isAvailableToPlayer(101, $game), 'Draw dude is not a stud');

        $token = $game->createCardInLocation('24261', 'Town Square', 101, 101);
        $game->globals->set(Game::SHOOTOUT_LEADER_POSSE, json_encode([$token->Id]));
        Assert::false($action->isAvailableToPlayer(101, $game), 'token stud cannot be booted');

        $game->globals->set(Game::SHOOTOUT_LEADER_POSSE, json_encode([$aliceStud->Id]));
        $bobLow->ModifiedBullets = 3;
        $bobLow->Bullets = 3;
        $game->updateCardObjectInDb($bobLow);
        $bobDraw->ModifiedBullets = 3;
        $game->updateCardObjectInDb($bobDraw);
        Assert::false($action->isAvailableToPlayer(101, $game), 'equal bullets are not a legal ace');
    }

    public function testHidingDoesNotBlockResolutionAce(): void
    {
        [$game, $aliceStud, $bobLow] = $this->setupShootout();

        $bobLow->addCondition(Game::HIDING_IN_THE_SHADOWS_CONDITION);
        $game->updateCardObjectInDb($bobLow);

        /** @var Action_24257 $action */
        $action = $game->getAvailableResolutionActionsForPlayer(101)[0]['action'];
        Assert::true($action->isAvailableToPlayer(101, $game), 'Resolution still available vs protected dude');
        Assert::same([$bobLow->Id], $action->getAceTargetDudeIds($game, 101, $aliceStud->Id), 'protected opposing dude still aceable');
    }

    public function testBackLeavesCardInHand(): void
    {
        [$game, , , , $card] = $this->setupShootout();
        $this->choosePointBlank($game);
        Assert::same('24257', end($game->gamestate->transitions), 'entered stud pick');

        $state = new State_shootoutResolution24257($game);
        $state->actBack();

        $reloaded = $game->getCardObjectFromDb($card->Id);
        Assert::same('Hand-101', $reloaded->Location, 'card stays in hand on Back');
        Assert::same('back', end($game->gamestate->transitions), 'Back returns to Resolution hub');
    }

    public function testConfirmBootsAndOpponentAces(): void
    {
        [$game, $aliceStud, $bobLow, $bobDraw, $card] = $this->setupShootout();
        $this->choosePointBlank($game);

        $state = new State_shootoutResolution24257($game);
        $args = $state->getArgs();
        Assert::same([$aliceStud->Id], $args['dudeIds'], 'stud pick args');
        Assert::same($card->Id, $args['cardId'], 'hand card id for highlight');

        $state->actConfirm24257($aliceStud->Id);

        $reloadedCard = $game->getCardObjectFromDb($card->Id);
        Assert::same('Discard-101', $reloadedCard->Location, 'discarded on confirm');
        $usedFlags = array_map(
            static fn (array $n): bool => (bool) ($n['args']['used'] ?? false),
            $game->notifsOfType('actionUsed')
        );
        Assert::same([true, false], $usedFlags, 'actionUsed true then false');

        $reloadedStud = $game->getCardObjectFromDb($aliceStud->Id);
        Assert::true((bool) $reloadedStud->Booted, 'stud booted');
        Assert::same(102, (int) $game->getActivePlayerId(), 'opponent chooses the ace');
        Assert::same('ace', end($game->gamestate->transitions), 'entered ace pick');

        $aceState = new State_shootoutResolution24257Ace($game);
        $aceArgs = $aceState->getArgs();
        Assert::same([$bobLow->Id], $aceArgs['dudeIds'], 'Draw 3 is not lower than Stud 3');
        Assert::false(in_array($bobDraw->Id, $aceArgs['dudeIds'], true), 'equal bullets excluded');

        $aceState->actSelect24257Ace($bobLow->Id);

        $aced = $game->getCardObjectFromDb($bobLow->Id);
        Assert::same($game->getPlayerBootHillName(102), $aced->Location, 'chosen dude aced');
        Assert::false(in_array($bobLow->Id, $game->getPosseIds(Game::SHOOTOUT_MARK_POSSE), true), 'aced dude left the posse');
        // WHY: restore caster first, then advanceShootoutResolutionAfterPlay calls
        // activeNextPlayer — in a 2-player game that lands on the opponent.
        Assert::same(102, (int) $game->getActivePlayerId(), 'Resolution advances to the next player');
        Assert::same('next', end($game->gamestate->transitions), 'returns through Resolution check');
        Assert::same('', (string) $game->globals->get(Game::POINT_BLANK_CONTEXT, ''), 'context cleared');
    }

    public function testAceLastOpposingDudeEndsShootout(): void
    {
        [$game, $aliceStud, $bobLow] = $this->setupShootout();
        $game->globals->set(Game::SHOOTOUT_MARK_POSSE, json_encode([$bobLow->Id]));
        $this->choosePointBlank($game);

        $state = new State_shootoutResolution24257($game);
        $state->actConfirm24257($aliceStud->Id);

        $aceState = new State_shootoutResolution24257Ace($game);
        $aceState->actSelect24257Ace($bobLow->Id);

        Assert::same('end', end($game->gamestate->transitions), 'empty posse ends the shootout');
    }

    public function testWantedAcePaysBountyToCaster(): void
    {
        [$game, $aliceStud, $bobLow] = $this->setupShootout();
        $bobLow->Bounty = 3;
        $game->updateCardObjectInDb($bobLow);
        $game->players[101]['player_stash'] = 5;
        $game->players[102]['player_stash'] = 5;

        $this->choosePointBlank($game);
        $state = new State_shootoutResolution24257($game);
        $state->actConfirm24257($aliceStud->Id);

        $aceState = new State_shootoutResolution24257Ace($game);
        $aceState->actSelect24257Ace($bobLow->Id);

        Assert::same(8, (int) $game->players[101]['player_stash'], 'caster collects bounty');
        Assert::same(5, (int) $game->players[102]['player_stash'], 'chooser does not collect own bounty');
        $collected = $game->notifsOfType('bountyCollected');
        Assert::count(1, $collected, 'bounty notify');
        Assert::same(101, (int) $collected[0]['args']['player_id'], 'collector is caster');
        Assert::same(3, (int) $collected[0]['args']['bounty'], 'amount');
    }

    public function testRejectsIllegalTargets(): void
    {
        [$game, $aliceStud, $bobLow, $bobDraw] = $this->setupShootout();
        $this->choosePointBlank($game);

        $state = new State_shootoutResolution24257($game);
        Assert::throws(
            static fn () => $state->actConfirm24257($bobLow->Id),
            'non-token stud',
            'cannot boot an opposing dude'
        );

        $state->actConfirm24257($aliceStud->Id);
        $aceState = new State_shootoutResolution24257Ace($game);
        Assert::throws(
            static fn () => $aceState->actSelect24257Ace($bobDraw->Id),
            'lower bullets',
            'cannot ace equal-bullet dude'
        );
        Assert::throws(
            static fn () => $aceState->actSelect24257Ace($aliceStud->Id),
            'lower bullets',
            'opponent cannot ace the caster stud'
        );
    }
}
