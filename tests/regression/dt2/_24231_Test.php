<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Dt2;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States\dt2\State_shootout24231;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\dt2\_24231;
use Bga\Games\doomtown\cards\dt2\actions\Action_24231;

/**
 * Faster on the Draw (_24231) — Shootout: Give your dude +1 bullets. If they
 * are a Deputy, they become a stud. Give one opposing dude -2 bullets.
 */
final class _24231_Test extends TestCase
{
    public function name(): string
    {
        return 'dt2/_24231 (Faster on the Draw)';
    }

    public function tests(): array
    {
        return [
            'printed stats match card art' => fn () => $this->testPrintedStatsMatchCardArt(),
            'availability, booted own dude, and Hiding in the Shadows protection' => fn () => $this->testAvailabilityAndProtection(),
            'non-Deputy play gives +1 / -2 and clears at shootout end' => fn () => $this->testNonDeputyPlayAndClearAtShootoutEnd(),
            'printed Deputy Draw becomes a stud until shootout end' => fn () => $this->testPrintedDeputyBecomesStud(),
            'granted Deputy on a Draw dude becomes a stud' => fn () => $this->testGrantedDeputyBecomesStud(),
            'opposing -2 clamps at 0' => fn () => $this->testOpposingBulletsClampAtZero(),
            'rejects invalid selections' => fn () => $this->testRejectsInvalidSelections(),
        ];
    }

    /**
     * @return array{FrameworkActionsGame, Dude, Dude, Dude, \Bga\Games\doomtown\cards\Card}
     */
    private function setupShootout(string $ownDudeCode = '24021'): array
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
        $aliceDude = $game->createCardInLocation($ownDudeCode, 'Town Square', 101, 101);
        /** @var Dude $bobDude1 */
        $bobDude1 = $game->createCardInLocation('24022', 'Town Square', 102, 102);
        /** @var Dude $bobDude2 */
        $bobDude2 = $game->createCardInLocation('24023', 'Town Square', 102, 102);
        $card = $game->createCardInLocation('24231', 'Hand-101', 101, 101);

        $game->globals->set(Game::SHOOTOUT_LOCATION, 'Town Square');
        $game->globals->set(Game::SHOOTOUT_LEADER_PLAYER_ID, 101);
        $game->globals->set(Game::SHOOTOUT_MARK_PLAYER_ID, 102);
        $game->globals->set(Game::SHOOTOUT_LEADER_POSSE, json_encode([$aliceDude->Id]));
        $game->globals->set(Game::SHOOTOUT_MARK_POSSE, json_encode([$bobDude1->Id, $bobDude2->Id]));

        return [$game, $aliceDude, $bobDude1, $bobDude2, $card];
    }

    private function play(FrameworkActionsGame $game, int $ownDudeId, int $targetDudeId): void
    {
        $available = $game->getAvailableShootoutActionsForPlayer(101);
        /** @var Action_24231 $action */
        $action = $available[0]['action'];
        $game->globals->set(Game::CHOSEN_ACTION, $action->Id);

        $state = new State_shootout24231($game);
        $state->actConfirm24231($ownDudeId, $targetDudeId);
    }

    public function testPrintedStatsMatchCardArt(): void
    {
        $card = new _24231();
        Assert::same('24231', $card->Code, 'code');
        Assert::same(0, $card->Cost, 'cost');
        Assert::same(6, $card->Rank, 'rank');
        Assert::same('Clubs6', $card->Value, 'value');
        Assert::same(2, $card->Quantity, 'quantity');
        Assert::true($card instanceof \Bga\Games\doomtown\cards\IHasActions, 'IHasActions');
        Assert::true($card->getActions()[0] instanceof Action_24231, 'Action_24231');
        Assert::true($card->getActions()[0]->isShootoutAction(), 'Shootout Action');
    }

    public function testAvailabilityAndProtection(): void
    {
        [$game, $aliceDude, $bobDude1, $bobDude2] = $this->setupShootout();

        $available = $game->getAvailableShootoutActionsForPlayer(101);
        Assert::same(1, count($available), 'Faster on the Draw should be available in Shootout plays');
        Assert::true($available[0]['action'] instanceof Action_24231, 'Action must be Action_24231');

        /** @var Action_24231 $action */
        $action = $available[0]['action'];
        Assert::same([$aliceDude->Id], $action->getOwnEligibleDudeIds($game, 101), 'Own eligible dude list');
        Assert::same([$bobDude1->Id, $bobDude2->Id], $action->getOpposingTargetDudeIds($game, 101), 'Opposing target list');

        $bobDude1->addCondition(Game::HIDING_IN_THE_SHADOWS_CONDITION);
        $game->updateCardObjectInDb($bobDude1);
        Assert::same([$bobDude2->Id], $action->getOpposingTargetDudeIds($game, 101), 'Protected opposing dude excluded');

        // WHY booted stays legal: this card does not boot "your dude".
        $aliceDude->Booted = true;
        $game->updateCardObjectInDb($aliceDude);
        Assert::true($action->isAvailableToPlayer(101, $game), 'Available when own posse dude is booted');
        Assert::same([$aliceDude->Id], $action->getOwnEligibleDudeIds($game, 101), 'Booted own dude still listed');

        $game->globals->set(Game::SHOOTOUT_LOCATION, '');
        Assert::false($action->isAvailableToPlayer(101, $game), 'Unavailable outside shootout');
    }

    public function testNonDeputyPlayAndClearAtShootoutEnd(): void
    {
        [$game, $aliceDude, $bobDude1, , $card] = $this->setupShootout();
        $ownBefore = (int) $aliceDude->ModifiedBullets;
        $oppBefore = (int) $bobDude1->ModifiedBullets;

        $this->play($game, $aliceDude->Id, $bobDude1->Id);

        $freshCard = $game->getCardObjectFromDb($card->Id);
        Assert::same('Discard-101', $freshCard->Location, 'Faster on the Draw must be discarded on play');

        $usedFlags = array_map(
            fn (array $n) => (bool) ($n['args']['used'] ?? false),
            $game->notifsOfType('actionUsed')
        );
        Assert::same([true, false], $usedFlags, 'actionUsed true then false');

        /** @var Dude $freshAlice */
        $freshAlice = $game->getCardObjectFromDb($aliceDude->Id);
        Assert::same(1, $freshAlice->ShootoutBullets, 'Own dude +1 ShootoutBullets');
        Assert::same($ownBefore + 1, $freshAlice->ModifiedBullets, 'Own ModifiedBullets +1');
        Assert::false($game->isDudeStudUntilShootoutEnd($aliceDude->Id), 'Non-Deputy is not marked Stud until end');

        /** @var Dude $freshBob */
        $freshBob = $game->getCardObjectFromDb($bobDude1->Id);
        Assert::same(-2, $freshBob->ShootoutBullets, 'Opposing dude -2 ShootoutBullets');
        Assert::same(max(0, $oppBefore - 2), $freshBob->ModifiedBullets, 'Opposing ModifiedBullets -2 (min 0)');

        Assert::same('next', end($game->gamestate->transitions), 'Shootout plays should advance');

        $types = array_column($game->notify->messages, 'type');
        Assert::true(in_array('actionCardPlayed', $types, true), 'actionCardPlayed notify expected');
        Assert::true(in_array('dudeBulletsChanged', $types, true), 'dudeBulletsChanged notify expected');

        $game->clearShootoutState();
        /** @var Dude $restoredAlice */
        $restoredAlice = $game->getCardObjectFromDb($aliceDude->Id);
        /** @var Dude $restoredBob */
        $restoredBob = $game->getCardObjectFromDb($bobDude1->Id);
        Assert::same(0, $restoredAlice->ShootoutBullets, 'Own ShootoutBullets clear at shootout end');
        Assert::same($ownBefore, $restoredAlice->ModifiedBullets, 'Own ModifiedBullets restored');
        Assert::same(0, $restoredBob->ShootoutBullets, 'Opposing ShootoutBullets clear at shootout end');
        Assert::same($oppBefore, $restoredBob->ModifiedBullets, 'Opposing ModifiedBullets restored');
    }

    public function testPrintedDeputyBecomesStud(): void
    {
        [$game, $aliceDude, $bobDude1] = $this->setupShootout('24066');
        Assert::true($aliceDude->hasKeyword('Deputy'), 'Philip is a printed Deputy');
        Assert::same('Draw', $game->getEffectiveBulletType($aliceDude), 'Philip is printed Draw');

        $this->play($game, $aliceDude->Id, $bobDude1->Id);

        /** @var Dude $freshAlice */
        $freshAlice = $game->getCardObjectFromDb($aliceDude->Id);
        Assert::same(1, $freshAlice->ShootoutBullets, 'Deputy still gets +1 bullets');
        Assert::true($game->isDudeStudUntilShootoutEnd($aliceDude->Id), 'Deputy marked Stud until end');
        Assert::same('Stud', $game->getEffectiveBulletType($freshAlice), 'effective Stud');
        Assert::same('Stud', $freshAlice->getPropertyArray($game)['shooter'], 'board seat shows Stud');

        $typeNotifs = $game->notifsOfType('dudeBulletTypeChanged');
        Assert::count(1, $typeNotifs, 'board type notify');

        $game->clearShootoutState();
        /** @var Dude $restored */
        $restored = $game->getCardObjectFromDb($aliceDude->Id);
        Assert::false($game->isDudeStudUntilShootoutEnd($aliceDude->Id), 'Stud flag cleared');
        Assert::same('Draw', $game->getEffectiveBulletType($restored), 'printed Draw restored');
    }

    public function testGrantedDeputyBecomesStud(): void
    {
        [$game, $aliceDude, $bobDude1] = $this->setupShootout('24070');
        Assert::false($aliceDude->hasKeyword('Deputy'), 'Erik is not a printed Deputy');
        Assert::same('Draw', $game->getEffectiveBulletType($aliceDude), 'Erik is printed Draw');

        $game->grantKeywordToDude($aliceDude, 'Deputy');
        /** @var Dude $granted */
        $granted = $game->getCardObjectFromDb($aliceDude->Id);
        Assert::true($granted->hasKeyword('Deputy'), 'granted Deputy');

        $this->play($game, $aliceDude->Id, $bobDude1->Id);

        /** @var Dude $fresh */
        $fresh = $game->getCardObjectFromDb($aliceDude->Id);
        Assert::true($game->isDudeStudUntilShootoutEnd($aliceDude->Id), 'granted Deputy becomes Stud until end');
        Assert::same('Stud', $game->getEffectiveBulletType($fresh), 'effective Stud');
    }

    public function testOpposingBulletsClampAtZero(): void
    {
        [$game, $aliceDude, $bobDude1] = $this->setupShootout();
        Assert::same(1, (int) $bobDude1->Bullets, 'He Fang printed bullets');

        $this->play($game, $aliceDude->Id, $bobDude1->Id);

        /** @var Dude $freshBob */
        $freshBob = $game->getCardObjectFromDb($bobDude1->Id);
        Assert::same(0, $freshBob->ModifiedBullets, 'ModifiedBullets clamp at 0');
    }

    public function testRejectsInvalidSelections(): void
    {
        [$game, $aliceDude, $bobDude1, $bobDude2] = $this->setupShootout();
        $bobDude1->addCondition(Game::HIDING_IN_THE_SHADOWS_CONDITION);
        $game->updateCardObjectInDb($bobDude1);

        $available = $game->getAvailableShootoutActionsForPlayer(101);
        /** @var Action_24231 $action */
        $action = $available[0]['action'];
        $game->globals->set(Game::CHOSEN_ACTION, $action->Id);
        $state = new State_shootout24231($game);

        Assert::throws(
            fn () => $state->actConfirm24231($aliceDude->Id, $bobDude1->Id),
            'opposing posse',
            'Protected opposing dude must be rejected'
        );

        Assert::throws(
            fn () => $state->actConfirm24231($bobDude2->Id, $bobDude2->Id),
            'your posse',
            'Opposing dude cannot be chosen as own dude'
        );
    }
}
