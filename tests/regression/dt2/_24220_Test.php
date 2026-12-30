<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Dt2;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\States\dt2\State_shootout24220;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\dt2\_24220;
use Bga\Games\doomtown\cards\dt2\actions\Action_24220;

/**
 * The Stakes Just Rose (_24220) — Shootout: One of your dudes joins your posse
 * and becomes a stud.
 */
final class _24220_Test extends TestCase
{
    public function name(): string
    {
        return 'dt2/_24220 (The Stakes Just Rose)';
    }

    public function tests(): array
    {
        return [
            'printed stats match card art' => fn () => $this->testPrintedStatsMatchCardArt(),
            'availability and ability-join gates' => fn () => $this->testAvailabilityAndAbilityJoinGates(),
            'play joins a Draw dude, makes them Stud, and clears at shootout end' => fn () => $this->testPlayJoinsAndBecomesStud(),
            'adjacent join moves without booting' => fn () => $this->testAdjacentJoinMovesWithoutBooting(),
            'far join moves without booting' => fn () => $this->testFarJoinMovesWithoutBooting(),
            'already-booted adjacent dude joins still booted' => fn () => $this->testBootedAdjacentDudeJoinsStillBooted(),
            'rejects invalid selections' => fn () => $this->testRejectsInvalidSelections(),
            'Back leaves the card in hand' => fn () => $this->testBackLeavesCardInHand(),
            'Ramiro join opens the pay-or-discard window' => fn () => $this->testRamiroJoinOpensPayWindow(),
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

        /** @var Dude $aliceLeader */
        $aliceLeader = $game->createCardInLocation('24021', 'Town Square', 101, 101);
        /** @var Dude $aliceDraw */
        $aliceDraw = $game->createCardInLocation('24023', 'Town Square', 101, 101);
        /** @var Dude $bobDude */
        $bobDude = $game->createCardInLocation('24022', 'Town Square', 102, 102);
        $card = $game->createCardInLocation('24220', 'Hand-101', 101, 101);

        $game->globals->set(Game::SHOOTOUT_LOCATION, 'Town Square');
        $game->globals->set(Game::SHOOTOUT_ACTIVE, 1);
        $game->globals->set(Game::SHOOTOUT_LEADER_PLAYER_ID, 101);
        $game->globals->set(Game::SHOOTOUT_MARK_PLAYER_ID, 102);
        $game->globals->set(Game::SHOOTOUT_LEADER_POSSE, json_encode([$aliceLeader->Id]));
        $game->globals->set(Game::SHOOTOUT_MARK_POSSE, json_encode([$bobDude->Id]));
        $game->globals->set(Game::SHOOTOUT_STUD_UNTIL_END, '[]');
        $game->globals->set(Game::SHOOTOUT_DRAW_UNTIL_END, '[]');
        $game->globals->set(Game::SHOOTOUT_ALL_DRAW_ROUND, 0);
        $game->globals->set(Game::SHOOTOUT_JOIN_BOOTED_IDS, '[]');
        $game->globals->set(Game::JOIN_POSSE_PAY_24093, '');
        $game->globals->set(Game::JOIN_POSSE_24093_RESUME, '');

        return [$game, $aliceLeader, $aliceDraw, $bobDude, $card];
    }

    private function play(FrameworkActionsGame $game, int $dudeId): void
    {
        $available = $game->getAvailableShootoutActionsForPlayer(101);
        /** @var Action_24220 $action */
        $action = $available[0]['action'];
        $game->globals->set(Game::CHOSEN_ACTION, $action->Id);

        $state = new State_shootout24220($game);
        $state->actConfirm24220($dudeId);
    }

    public function testPrintedStatsMatchCardArt(): void
    {
        $card = new _24220();
        Assert::same('24220', $card->Code, 'code');
        Assert::same(0, $card->Cost, 'cost');
        Assert::same(3, $card->Rank, 'rank');
        Assert::same('Clubs3', $card->Value, 'value');
        Assert::same(2, $card->Quantity, 'quantity');
        Assert::true($card instanceof \Bga\Games\doomtown\cards\IHasActions, 'IHasActions');
        Assert::true($card->getActions()[0] instanceof Action_24220, 'Action_24220');
        Assert::true($card->getActions()[0]->isShootoutAction(), 'Shootout Action');
    }

    public function testAvailabilityAndAbilityJoinGates(): void
    {
        [$game, $aliceLeader, $aliceDraw, $bobDude] = $this->setupShootout();

        $available = $game->getAvailableShootoutActionsForPlayer(101);
        Assert::same(1, count($available), 'The Stakes Just Rose should be available in Shootout plays');
        Assert::true($available[0]['action'] instanceof Action_24220, 'Action must be Action_24220');
        Assert::same([], $game->getAvailableNoonActionsForPlayer(101), 'Not listed by Actin');
        Assert::same([], $game->getAvailableResolutionActionsForPlayer(101), 'Not listed by Resolution');

        /** @var Action_24220 $action */
        $action = $available[0]['action'];
        $targets = $action->getJoinableDudeIds($game, 101);
        Assert::true(in_array($aliceDraw->Id, $targets, true), 'Own dude at the shootout is joinable');
        Assert::false(in_array($aliceLeader->Id, $targets, true), 'Dude already in the posse is not joinable');
        Assert::false(in_array($bobDude->Id, $targets, true), 'Opposing dude is not joinable');

        $aliceDraw->Booted = true;
        $game->updateCardObjectInDb($aliceDraw);
        Assert::true(
            in_array($aliceDraw->Id, $action->getJoinableDudeIds($game, 101), true),
            'Booted own dude at the shootout location can still join'
        );

        /** @var Dude $adjacent */
        $adjacent = $game->createCardInLocation('24042', 'Home-101', 101, 101);
        Assert::true(
            in_array($adjacent->Id, $action->getJoinableDudeIds($game, 101), true),
            'Unbooted adjacent dude can join'
        );
        $adjacent->Booted = true;
        $game->updateCardObjectInDb($adjacent);
        Assert::true(
            in_array($adjacent->Id, $action->getJoinableDudeIds($game, 101), true),
            'Booted adjacent dude can join by ability'
        );

        $game->globals->set(Game::SHOOTOUT_LOCATION, 'Home-101');
        $aliceLeader->Location = 'Home-101';
        $game->updateCardObjectInDb($aliceLeader);
        /** @var Dude $far */
        $far = $game->createCardInLocation('24015', 'Home-102', 101, 101);
        Assert::true(
            in_array($far->Id, $action->getJoinableDudeIds($game, 101), true),
            'Dude farther than adjacent can join by ability'
        );

        $game->globals->set(Game::SHOOTOUT_LOCATION, '');
        Assert::false($action->isAvailableToPlayer(101, $game), 'Unavailable outside shootout');
    }

    public function testPlayJoinsAndBecomesStud(): void
    {
        [$game, , $aliceDraw, , $card] = $this->setupShootout();
        Assert::same('Draw', $game->getEffectiveBulletType($aliceDraw), 'printed Draw');

        $this->play($game, $aliceDraw->Id);

        $freshCard = $game->getCardObjectFromDb($card->Id);
        Assert::same('Discard-101', $freshCard->Location, 'The Stakes Just Rose must be discarded on play');

        $usedFlags = array_map(
            fn (array $n) => (bool) ($n['args']['used'] ?? false),
            $game->notifsOfType('actionUsed')
        );
        Assert::same([true, false], $usedFlags, 'actionUsed true then false');

        /** @var Dude $fresh */
        $fresh = $game->getCardObjectFromDb($aliceDraw->Id);
        Assert::true(
            in_array($fresh->Id, $game->getPosseIds(Game::SHOOTOUT_LEADER_POSSE), true),
            'Dude joined the leader posse'
        );
        Assert::true($game->isDudeStudUntilShootoutEnd($fresh->Id), 'Became Stud until shootout end');
        Assert::same('Stud', $game->getEffectiveBulletType($fresh), 'Effective type is Stud');
        Assert::false($fresh->Booted, 'At-location join does not boot');
        Assert::same('next', end($game->gamestate->transitions), 'Shootout plays should advance');

        $game->clearShootoutState();
        /** @var Dude $restored */
        $restored = $game->getCardObjectFromDb($aliceDraw->Id);
        Assert::false($game->isDudeStudUntilShootoutEnd($restored->Id), 'Stud-until-end clears');
        Assert::same('Draw', $game->getEffectiveBulletType($restored), 'Printed Draw restored');
    }

    public function testAdjacentJoinMovesWithoutBooting(): void
    {
        [$game] = $this->setupShootout();
        /** @var Dude $adjacent */
        $adjacent = $game->createCardInLocation('24042', 'Home-101', 101, 101);

        $this->play($game, $adjacent->Id);

        /** @var Dude $fresh */
        $fresh = $game->getCardObjectFromDb($adjacent->Id);
        Assert::false($fresh->Booted, 'Ability join does not boot an adjacent dude');
        Assert::same('Town Square', $fresh->Location, 'Adjacent dude moved into the shootout');
        Assert::true(
            in_array($fresh->Id, $game->getPosseIds(Game::SHOOTOUT_LEADER_POSSE), true),
            'Adjacent dude joined the posse'
        );
        Assert::false(
            in_array($fresh->Id, $game->getPosseIds(Game::SHOOTOUT_JOIN_BOOTED_IDS), true),
            'Ability join is not recorded as a formation join-boot'
        );
        Assert::true($game->isDudeStudUntilShootoutEnd($fresh->Id), 'Adjacent joiner becomes Stud');
    }

    public function testFarJoinMovesWithoutBooting(): void
    {
        [$game] = $this->setupShootout();
        $game->globals->set(Game::SHOOTOUT_LOCATION, 'Home-101');
        /** @var Dude $far */
        $far = $game->createCardInLocation('24015', 'Home-102', 101, 101);

        $this->play($game, $far->Id);

        /** @var Dude $fresh */
        $fresh = $game->getCardObjectFromDb($far->Id);
        Assert::false($fresh->Booted, 'Far ability join does not boot the dude');
        Assert::same('Home-101', $fresh->Location, 'Far dude moved into the shootout');
        Assert::true(
            in_array($fresh->Id, $game->getPosseIds(Game::SHOOTOUT_LEADER_POSSE), true),
            'Far dude joined the posse'
        );
        Assert::true($game->isDudeStudUntilShootoutEnd($fresh->Id), 'Far joiner becomes Stud');
    }

    public function testBootedAdjacentDudeJoinsStillBooted(): void
    {
        [$game] = $this->setupShootout();
        /** @var Dude $adjacent */
        $adjacent = $game->createCardInLocation('24042', 'Home-101', 101, 101);
        $adjacent->Booted = true;
        $game->updateCardObjectInDb($adjacent);

        $this->play($game, $adjacent->Id);

        /** @var Dude $fresh */
        $fresh = $game->getCardObjectFromDb($adjacent->Id);
        Assert::true($fresh->Booted, 'Already-booted dude stays booted');
        Assert::same('Town Square', $fresh->Location, 'Booted adjacent dude moved into the shootout');
        Assert::true(
            in_array($fresh->Id, $game->getPosseIds(Game::SHOOTOUT_LEADER_POSSE), true),
            'Booted adjacent dude joined the posse'
        );
        Assert::true($game->isDudeStudUntilShootoutEnd($fresh->Id), 'Booted joiner becomes Stud');
    }

    public function testRejectsInvalidSelections(): void
    {
        [$game, $aliceLeader, $aliceDraw] = $this->setupShootout();
        $available = $game->getAvailableShootoutActionsForPlayer(101);
        $game->globals->set(Game::CHOSEN_ACTION, $available[0]['action']->Id);
        $state = new State_shootout24220($game);

        $threw = false;
        try {
            $state->actConfirm24220(999999);
        } catch (UserException $e) {
            $threw = true;
        }
        Assert::true($threw, 'Unknown dude rejected');

        $threw = false;
        try {
            $state->actConfirm24220($aliceLeader->Id);
        } catch (UserException $e) {
            $threw = true;
        }
        Assert::true($threw, 'Dude already in the posse rejected');

        Assert::same(
            'Hand-101',
            $game->getCardObjectFromDb(
                $game->getAvailableShootoutActionsForPlayer(101)[0]['card']->Id
            )->Location,
            'Rejected confirm leaves the card in hand'
        );
        Assert::true(
            in_array($aliceDraw->Id, $available[0]['action']->getJoinableDudeIds($game, 101), true),
            'Legal Draw dude still joinable after rejects'
        );
    }

    public function testBackLeavesCardInHand(): void
    {
        [$game, , , , $card] = $this->setupShootout();
        $available = $game->getAvailableShootoutActionsForPlayer(101);
        $game->globals->set(Game::CHOSEN_ACTION, $available[0]['action']->Id);

        $state = new State_shootout24220($game);
        $state->actBack();

        Assert::same('Hand-101', $game->getCardObjectFromDb($card->Id)->Location, 'Back leaves card in hand');
        Assert::same('back', end($game->gamestate->transitions), 'Back returns to Shootout plays');
    }

    public function testRamiroJoinOpensPayWindow(): void
    {
        [$game] = $this->setupShootout();
        /** @var Dude $ramiro */
        $ramiro = $game->createCardInLocation('24093', 'Town Square', 101, 101);

        $this->play($game, $ramiro->Id);

        Assert::true(
            in_array($ramiro->Id, $game->getPosseIds(Game::SHOOTOUT_LEADER_POSSE), true),
            'Ramiro joined before the choice'
        );
        Assert::true($game->isDudeStudUntilShootoutEnd($ramiro->Id), 'Ramiro is Stud before the choice');
        Assert::true($game->peekJoinPossePay24093() !== null, 'Ramiro offer pending');
        Assert::same(
            [States::JOIN_POSSE_24093],
            $game->gamestate->jumpedStates,
            'choice window'
        );
    }
}
