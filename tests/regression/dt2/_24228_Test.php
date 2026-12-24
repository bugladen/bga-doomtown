<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Dt2;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States\dt2\State_shootout24228;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\dt2\actions\Action_24228;

/**
 * Pistol Whip (_24228) — Shootout: Boot your dude in this posse to send a dude in
 * the other posse home booted. Your dude gets -1 bullets (minimum 0).
 */
final class _24228_Test extends TestCase
{
    public function name(): string
    {
        return 'dt2/_24228 (Pistol Whip)';
    }

    public function tests(): array
    {
        return [
            'availability, booted own dude, and Hiding in the Shadows protection' => fn () => $this->testAvailabilityAndProtection(),
            'play boots own dude, gives -1 bullets (min 0), sends opposing dude home booted, and clears at shootout end' => fn () => $this->testPlayAndClearAtShootoutEnd(),
            'sending last opposing posse dude home ends the shootout' => fn () => $this->testSendingLastOpposingDudeHomeEndsShootout(),
            'rejects invalid selections' => fn () => $this->testRejectsInvalidSelections(),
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

        /** @var Dude $aliceDude */
        $aliceDude = $game->createCardInLocation('24021', 'Town Square', 101, 101);
        /** @var Dude $bobDude1 */
        $bobDude1 = $game->createCardInLocation('24022', 'Town Square', 102, 102);
        /** @var Dude $bobDude2 */
        $bobDude2 = $game->createCardInLocation('24023', 'Town Square', 102, 102);
        $pistolWhip = $game->createCardInLocation('24228', 'Hand-101', 101, 101);

        $game->globals->set(Game::SHOOTOUT_LOCATION, 'Town Square');
        $game->globals->set(Game::SHOOTOUT_LEADER_PLAYER_ID, 101);
        $game->globals->set(Game::SHOOTOUT_MARK_PLAYER_ID, 102);
        $game->globals->set(Game::SHOOTOUT_LEADER_POSSE, json_encode([$aliceDude->Id]));
        $game->globals->set(Game::SHOOTOUT_MARK_POSSE, json_encode([$bobDude1->Id, $bobDude2->Id]));

        return [$game, $aliceDude, $bobDude1, $bobDude2, $pistolWhip];
    }

    public function testAvailabilityAndProtection(): void
    {
        [$game, $aliceDude, $bobDude1, $bobDude2, $pistolWhip] = $this->setupShootout();

        $available = $game->getAvailableShootoutActionsForPlayer(101);
        Assert::same(1, count($available), 'Pistol Whip should be available in Shootout plays');
        Assert::true($available[0]['action'] instanceof Action_24228, 'Action must be Action_24228');

        /** @var Action_24228 $action */
        $action = $available[0]['action'];
        Assert::same([$aliceDude->Id], $action->getOwnEligibleDudeIds($game, 101), 'Own eligible dude list');
        Assert::same([$bobDude1->Id, $bobDude2->Id], $action->getOpposingTargetDudeIds($game, 101), 'Opposing target list');

        // Hiding in the Shadows protects bobDude1 from opposing Shootout abilities.
        $bobDude1->addCondition(Game::HIDING_IN_THE_SHADOWS_CONDITION);
        $game->updateCardObjectInDb($bobDude1);
        Assert::same([$bobDude2->Id], $action->getOpposingTargetDudeIds($game, 101), 'Protected opposing dude excluded');

        // Booting Alice's only posse dude makes Pistol Whip unavailable.
        $aliceDude->Booted = true;
        $game->updateCardObjectInDb($aliceDude);
        Assert::false($action->isAvailableToPlayer(101, $game), 'Unavailable when own posse dudes are booted');

        // Unbooting restores availability; leaving shootout disables it.
        $aliceDude->Booted = false;
        $game->updateCardObjectInDb($aliceDude);
        Assert::true($action->isAvailableToPlayer(101, $game), 'Available when unbooted');

        $game->globals->set(Game::SHOOTOUT_LOCATION, '');
        Assert::false($action->isAvailableToPlayer(101, $game), 'Unavailable outside shootout');
    }

    public function testPlayAndClearAtShootoutEnd(): void
    {
        [$game, $aliceDude, $bobDude1, $bobDude2, $pistolWhip] = $this->setupShootout();
        $initialBullets = $aliceDude->ModifiedBullets;

        $available = $game->getAvailableShootoutActionsForPlayer(101);
        /** @var Action_24228 $action */
        $action = $available[0]['action'];
        $game->globals->set(Game::CHOSEN_ACTION, $action->Id);

        $state = new State_shootout24228($game);
        $state->actConfirm24228($aliceDude->Id, $bobDude1->Id);

        // Pistol Whip is discarded.
        $freshCard = $game->getCardObjectFromDb($pistolWhip->Id);
        Assert::same('Discard-101', $freshCard->Location, 'Pistol Whip must be discarded on play');

        // Alice's dude is booted and gets -1 bullets (minimum 0).
        /** @var Dude $freshAlice */
        $freshAlice = $game->getCardObjectFromDb($aliceDude->Id);
        Assert::true($freshAlice->Booted, 'Own posse dude must be booted');
        Assert::same(-1, $freshAlice->ShootoutBullets, 'Own posse dude should have -1 ShootoutBullets');
        Assert::same(max(0, $initialBullets - 1), $freshAlice->ModifiedBullets, 'ModifiedBullets reduced by 1 (min 0)');

        // Bob's target dude is sent home booted and removed from posse.
        /** @var Dude $freshBob1 */
        $freshBob1 = $game->getCardObjectFromDb($bobDude1->Id);
        Assert::true($freshBob1->Booted, 'Opposing dude must be booted');
        Assert::same('Home-102', $freshBob1->Location, 'Opposing dude must be sent home');
        Assert::same([$bobDude2->Id], $game->getPosseIds(Game::SHOOTOUT_MARK_POSSE), 'Only bobDude2 remains in mark posse');

        // Shootout continues because Bob still has bobDude2 in posse.
        Assert::same('next', end($game->gamestate->transitions), 'Shootout plays should advance');

        // Notifications emitted: actionCardPlayed, dudeBulletsChanged, cardBooted, moveDude.
        $types = array_column($game->notify->messages, 'type');
        Assert::true(in_array('actionCardPlayed', $types, true), 'actionCardPlayed notify expected');
        Assert::true(in_array('dudeBulletsChanged', $types, true), 'dudeBulletsChanged notify expected');
        Assert::true(in_array('cardBooted', $types, true), 'cardBooted notify expected');
        Assert::true(in_array('moveDude', $types, true), 'moveDude notify expected');

        // Shootout end clears ShootoutBullets and restores ModifiedBullets.
        $game->clearShootoutState();
        /** @var Dude $restoredAlice */
        $restoredAlice = $game->getCardObjectFromDb($aliceDude->Id);
        Assert::same(0, $restoredAlice->ShootoutBullets, 'ShootoutBullets must clear at shootout end');
        Assert::same($initialBullets, $restoredAlice->ModifiedBullets, 'ModifiedBullets must be restored at shootout end');
    }

    public function testSendingLastOpposingDudeHomeEndsShootout(): void
    {
        [$game, $aliceDude, $bobDude1, , $pistolWhip] = $this->setupShootout();
        $game->globals->set(Game::SHOOTOUT_MARK_POSSE, json_encode([$bobDude1->Id]));

        $available = $game->getAvailableShootoutActionsForPlayer(101);
        /** @var Action_24228 $action */
        $action = $available[0]['action'];
        $game->globals->set(Game::CHOSEN_ACTION, $action->Id);

        $state = new State_shootout24228($game);
        $state->actConfirm24228($aliceDude->Id, $bobDude1->Id);

        Assert::same('end', end($game->gamestate->transitions), 'Emptying opposing posse must end the shootout');
        Assert::same([], $game->getPosseIds(Game::SHOOTOUT_MARK_POSSE), 'Mark posse should be empty');
    }

    public function testRejectsInvalidSelections(): void
    {
        [$game, $aliceDude, $bobDude1, $bobDude2] = $this->setupShootout();
        $bobDude1->addCondition(Game::HIDING_IN_THE_SHADOWS_CONDITION);
        $game->updateCardObjectInDb($bobDude1);

        $available = $game->getAvailableShootoutActionsForPlayer(101);
        /** @var Action_24228 $action */
        $action = $available[0]['action'];
        $game->globals->set(Game::CHOSEN_ACTION, $action->Id);
        $state = new State_shootout24228($game);

        // Protected opposing dude rejected.
        Assert::throws(
            fn () => $state->actConfirm24228($aliceDude->Id, $bobDude1->Id),
            'opposing posse',
            'Protected opposing dude must be rejected'
        );

        // Choosing an opposing dude as own dude rejected.
        Assert::throws(
            fn () => $state->actConfirm24228($bobDude2->Id, $bobDude2->Id),
            'your posse',
            'Opposing dude cannot be chosen as own dude'
        );
    }
}
