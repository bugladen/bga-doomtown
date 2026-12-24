<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Dt2;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States\dt2\State_shootout24236;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\dt2\actions\Action_24236;

/**
 * Pinned Down (_24236) — Shootout: Target dude must be selected as the first casualty.
 * If they are chosen as a shooter, they get -3 bullets.
 */
final class _24236_Test extends TestCase
{
    public function name(): string
    {
        return 'dt2/_24236 (Pinned Down)';
    }

    public function tests(): array
    {
        return [
            'availability and Hiding in the Shadows protection' => fn () => $this->testAvailabilityAndHidingInTheShadowsProtection(),
            'play discards card, applies condition, and reduces shooter bullets' => fn () => $this->testPlayDiscardsCardAppliesConditionAndReducesShooterBullets(),
            'must be selected as first casualty and clears at shootout end' => fn () => $this->testMustBeSelectedAsFirstCasualtyAndClearsAtShootoutEnd(),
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
        $aliceDude = $game->createCardInLocation('24021', 'TownSquare', 101, 101);
        /** @var Dude $bobDude1 */
        $bobDude1 = $game->createCardInLocation('24022', 'TownSquare', 102, 102);
        /** @var Dude $bobDude2 */
        $bobDude2 = $game->createCardInLocation('24023', 'TownSquare', 102, 102);
        $pinnedCard = $game->createCardInLocation('24236', 'Hand-101', 101, 101);

        $game->globals->set(Game::SHOOTOUT_LOCATION, 'TownSquare');
        $game->globals->set(Game::SHOOTOUT_LEADER_PLAYER_ID, 101);
        $game->globals->set(Game::SHOOTOUT_MARK_PLAYER_ID, 102);
        $game->globals->set(Game::SHOOTOUT_LEADER_POSSE, json_encode([$aliceDude->Id]));
        $game->globals->set(Game::SHOOTOUT_MARK_POSSE, json_encode([$bobDude1->Id, $bobDude2->Id]));
        $game->globals->set(Game::SHOOTOUT_PINNED_DOWN_DUDES, '[]');

        return [$game, $aliceDude, $bobDude1, $bobDude2, $pinnedCard];
    }

    public function testAvailabilityAndHidingInTheShadowsProtection(): void
    {
        [$game, $aliceDude, $bobDude1, $bobDude2, $pinnedCard] = $this->setupShootout();

        // Available in Shootout, not in Noon Actin'.
        $shootoutActions = $game->getAvailableShootoutActionsForPlayer(101);
        Assert::same(1, count($shootoutActions), 'Pinned Down should be available in Shootout');
        Assert::true($shootoutActions[0]['action'] instanceof Action_24236, 'Action should be Action_24236');
        Assert::same([], $game->getAvailableNoonActionsForPlayer(101), 'Pinned Down should not appear in Noon Actin');

        // Protect bobDude1 with Hiding in the Shadows -> excluded from targets.
        $bobDude1->addCondition(Game::HIDING_IN_THE_SHADOWS_CONDITION);
        $game->updateCardObjectInDb($bobDude1);

        /** @var Action_24236 $action */
        $action = $shootoutActions[0]['action'];
        $targets = $action->getTargetDudeIds($game, 101);
        Assert::true(in_array($aliceDude->Id, $targets, true), 'Own posse dude should be targetable');
        Assert::false(in_array($bobDude1->Id, $targets, true), 'Protected opposing dude should be excluded');
        Assert::true(in_array($bobDude2->Id, $targets, true), 'Unprotected opposing dude should be targetable');

        // Outside a shootout -> not available.
        $game->globals->set(Game::SHOOTOUT_LOCATION, '');
        Assert::same([], $game->getAvailableShootoutActionsForPlayer(101), 'Not available outside shootout');
    }

    public function testPlayDiscardsCardAppliesConditionAndReducesShooterBullets(): void
    {
        [$game, $aliceDude, $bobDude1, $bobDude2, $pinnedCard] = $this->setupShootout();

        // Give bobDude1 4 Stud bullets so -3 leaves 1 Stud bullet (+1 backup from bobDude2).
        $bobDude1->Bullets = 4;
        $bobDude1->ModifiedBullets = 4;
        $bobDude1->Shooter = 'Stud';
        $game->updateCardObjectInDb($bobDude1);

        $bobDude2->Bullets = 1;
        $bobDude2->ModifiedBullets = 1;
        $bobDude2->Shooter = 'Draw';
        $game->updateCardObjectInDb($bobDude2);

        $actions = $game->getAvailableShootoutActionsForPlayer(101);
        $game->globals->set(Game::CHOSEN_ACTION, $actions[0]['action']->Id);

        $state = new State_shootout24236($game);
        $state->actConfirm24236($bobDude1->Id);

        // Card discarded to Discard-101.
        $reloadedCard = $game->getCardObjectFromDb($pinnedCard->Id);
        Assert::same('Discard-101', $reloadedCard->Location, 'Pinned Down should be discarded on play');

        // Condition added to target dude.
        $reloadedBob1 = $game->getCardObjectFromDb($bobDude1->Id);
        Assert::true(
            $reloadedBob1 instanceof Dude && $reloadedBob1->hasCondition(Game::PINNED_DOWN_CONDITION),
            'Target dude should have Pinned Down condition'
        );

        // Transitioned to next (SHOOTOUT_PLAYS_CHECK).
        Assert::same('next', end($game->gamestate->transitions), 'Should transition to next (SHOOTOUT_PLAYS_CHECK)');

        // Choosing bobDude1 as shooter applies -3 bullets to ModifiedBullets and notifies clients.
        $game->activePlayerId = 102;
        $game->currentPlayerId = 102;
        $game->globals->set(Game::SHOOTOUT_CHOOSING_SHOOTER_SIDE, 'mark');
        $game->actChooseShooter($bobDude1->Id);

        $reloadedAfterShooter = $game->getCardObjectFromDb($bobDude1->Id);
        Assert::same(1, $reloadedAfterShooter->ModifiedBullets, 'Pinned shooter ModifiedBullets should drop by 3 (4 -> 1)');
        Assert::same(-3, $reloadedAfterShooter->ShootoutBullets, 'Pinned shooter ShootoutBullets should be -3');
        Assert::same(1, (int) $game->globals->get(Game::SHOOTOUT_MARK_STUD_BONUS, 0), 'Mark stud bonus should be 1');
        Assert::same(1, (int) $game->globals->get(Game::SHOOTOUT_MARK_DRAW_BONUS, 0), 'Mark draw bonus should be 1 (backup)');

        $bulletsNotifs = array_values(array_filter(
            $game->notify->messages,
            static fn(array $m) => ($m['type'] ?? '') === 'dudeBulletsChanged' && (int) ($m['args']['card_id'] ?? 0) === $bobDude1->Id
        ));
        Assert::same(1, count($bulletsNotifs), 'Should emit dudeBulletsChanged when pinned dude is chosen as shooter');
        Assert::same(1, (int) ($bulletsNotifs[0]['args']['dude']['modifiedBullets'] ?? -1), 'Notify should carry updated modifiedBullets');

        // Clearing shootout state restores ShootoutBullets and ModifiedBullets.
        $game->clearShootoutState();
        $reloadedAfterShootout = $game->getCardObjectFromDb($bobDude1->Id);
        Assert::same(0, $reloadedAfterShootout->ShootoutBullets, 'ShootoutBullets should clear at shootout end');
        Assert::same(4, $reloadedAfterShootout->ModifiedBullets, 'ModifiedBullets should restore to 4 at shootout end');
    }

    public function testMustBeSelectedAsFirstCasualtyAndClearsAtShootoutEnd(): void
    {
        [$game, $aliceDude, $bobDude1, $bobDude2, $pinnedCard] = $this->setupShootout();

        $game->markDudePinnedDown($bobDude1);

        // Bob suffers 2 casualties.
        $game->activePlayerId = 102;
        $game->currentPlayerId = 102;
        $game->globals->set(Game::SHOOTOUT_ACTIVE_SIDE, 'mark');
        $game->globals->set(Game::SHOOTOUT_CASUALTIES_REMAINING, 2);
        $game->globals->set(Game::SHOOTOUT_MARK_CASUALTIES, 2);

        // Args disallow bobDude2 while bobDude1 is pinned down.
        $args = $game->argShootoutCasualties();
        Assert::same([], $args['casualtyModes'][$bobDude2->Id], 'Non-pinned dude should have no allowed modes');
        Assert::true(!empty($args['casualtyModes'][$bobDude1->Id]), 'Pinned dude should have allowed modes');

        // Trying to discard bobDude2 first throws.
        Assert::throws(function () use ($game, $bobDude2) {
            $game->actShootoutCasualtyDiscard($bobDude2->Id);
        }, 'Pinned Down', 'Selecting non-pinned dude as first casualty must throw');

        // Discarding bobDude1 first succeeds.
        $game->actShootoutCasualtyDiscard($bobDude1->Id);
        Assert::same(1, (int) $game->globals->get(Game::SHOOTOUT_CASUALTIES_REMAINING, 0), '1 casualty should remain');

        // Now bobDude2 can be discarded for the 2nd casualty.
        $game->actShootoutCasualtyDiscard($bobDude2->Id);
        Assert::same(0, (int) $game->globals->get(Game::SHOOTOUT_CASUALTIES_REMAINING, 0), '0 casualties should remain');

        // Clear shootout state removes condition from any surviving pinned dude.
        $game->markDudePinnedDown($aliceDude);
        $game->clearShootoutState();
        $reloadedAlice = $game->getCardObjectFromDb($aliceDude->Id);
        Assert::false(
            $reloadedAlice instanceof Dude && $reloadedAlice->hasCondition(Game::PINNED_DOWN_CONDITION),
            'Pinned Down condition should clear at shootout end'
        );
        Assert::same(0, $game->getPinnedDownCountForDude($aliceDude->Id), 'Pinned Down count should reset to 0');
    }
}
