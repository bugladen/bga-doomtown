<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Dt2;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States\dt2\State_shootout24221;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\dt2\_24221;
use Bga\Games\doomtown\cards\dt2\actions\Action_24221;

/**
 * Sun in Yer Eyes (_24221) — Shootout: Target dude in this shootout gets -2
 * bullets or becomes a draw. You may spend 1 ghost rock to give both effects.
 */
final class _24221_Test extends TestCase
{
    public function name(): string
    {
        return 'dt2/_24221 (Sun in Yer Eyes)';
    }

    public function tests(): array
    {
        return [
            'printed stats match card art' => fn () => $this->testPrintedStatsMatchCardArt(),
            'availability, own targets, and Hiding in the Shadows protection' => fn () => $this->testAvailabilityAndProtection(),
            'bullets mode gives -2 and clears at shootout end' => fn () => $this->testBulletsModeAndClearAtShootoutEnd(),
            'draw mode makes a Stud dude a draw until shootout end' => fn () => $this->testDrawModeUntilShootoutEnd(),
            'both mode spends 1 ghost rock and applies both effects' => fn () => $this->testBothModeSpendsGhostRock(),
            'legal modes skip no-op effects and unpaid both' => fn () => $this->testLegalModesSkipNoOps(),
            'rejects invalid selections' => fn () => $this->testRejectsInvalidSelections(),
            'Back leaves the card in hand' => fn () => $this->testBackLeavesCardInHand(),
            'Draw-until-end overrides Stud-until-end' => fn () => $this->testDrawUntilEndOverridesStudUntilEnd(),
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
        /** @var Dude $bobDraw */
        $bobDraw = $game->createCardInLocation('24023', 'Town Square', 102, 102);
        $card = $game->createCardInLocation('24221', 'Hand-101', 101, 101);

        $game->globals->set(Game::SHOOTOUT_LOCATION, 'Town Square');
        $game->globals->set(Game::SHOOTOUT_ACTIVE, 1);
        $game->globals->set(Game::SHOOTOUT_LEADER_PLAYER_ID, 101);
        $game->globals->set(Game::SHOOTOUT_MARK_PLAYER_ID, 102);
        $game->globals->set(Game::SHOOTOUT_LEADER_POSSE, json_encode([$aliceDude->Id]));
        $game->globals->set(Game::SHOOTOUT_MARK_POSSE, json_encode([$bobDude1->Id, $bobDraw->Id]));
        $game->globals->set(Game::SHOOTOUT_STUD_UNTIL_END, '[]');
        $game->globals->set(Game::SHOOTOUT_DRAW_UNTIL_END, '[]');
        $game->globals->set(Game::SHOOTOUT_ALL_DRAW_ROUND, 0);

        return [$game, $aliceDude, $bobDude1, $bobDraw, $card];
    }

    private function play(FrameworkActionsGame $game, int $dudeId, string $mode): void
    {
        $available = $game->getAvailableShootoutActionsForPlayer(101);
        /** @var Action_24221 $action */
        $action = $available[0]['action'];
        $game->globals->set(Game::CHOSEN_ACTION, $action->Id);

        $state = new State_shootout24221($game);
        $state->actConfirm24221($dudeId, $mode);
    }

    public function testPrintedStatsMatchCardArt(): void
    {
        $card = new _24221();
        Assert::same('24221', $card->Code, 'code');
        Assert::same(0, $card->Cost, 'cost');
        Assert::same(3, $card->Rank, 'rank');
        Assert::same('Clubs3', $card->Value, 'value');
        Assert::same(2, $card->Quantity, 'quantity');
        Assert::true($card instanceof \Bga\Games\doomtown\cards\IHasActions, 'IHasActions');
        Assert::true($card->getActions()[0] instanceof Action_24221, 'Action_24221');
        Assert::true($card->getActions()[0]->isShootoutAction(), 'Shootout Action');
    }

    public function testAvailabilityAndProtection(): void
    {
        [$game, $aliceDude, $bobDude1, $bobDraw] = $this->setupShootout();

        $available = $game->getAvailableShootoutActionsForPlayer(101);
        Assert::same(1, count($available), 'Sun in Yer Eyes should be available in Shootout plays');
        Assert::true($available[0]['action'] instanceof Action_24221, 'Action must be Action_24221');
        Assert::same([], $game->getAvailableNoonActionsForPlayer(101), 'Not listed by Actin');
        Assert::same([], $game->getAvailableResolutionActionsForPlayer(101), 'Not listed by Resolution');

        /** @var Action_24221 $action */
        $action = $available[0]['action'];
        $targets = $action->getTargetDudeIds($game, 101);
        Assert::true(in_array($aliceDude->Id, $targets, true), 'Own posse dude is targetable');
        Assert::true(in_array($bobDude1->Id, $targets, true), 'Opposing Stud dude is targetable');
        Assert::true(in_array($bobDraw->Id, $targets, true), 'Opposing Draw dude with bullets is targetable');

        $bobDude1->addCondition(Game::HIDING_IN_THE_SHADOWS_CONDITION);
        $game->updateCardObjectInDb($bobDude1);
        $targets = $action->getTargetDudeIds($game, 101);
        Assert::false(in_array($bobDude1->Id, $targets, true), 'Protected opposing dude excluded');
        Assert::true(in_array($bobDraw->Id, $targets, true), 'Unprotected opposing dude still listed');
        Assert::true(in_array($aliceDude->Id, $targets, true), 'Own dude stays listed');

        $aliceDude->Booted = true;
        $game->updateCardObjectInDb($aliceDude);
        Assert::true($action->isAvailableToPlayer(101, $game), 'Available when own posse dude is booted');
        Assert::true(in_array($aliceDude->Id, $action->getTargetDudeIds($game, 101), true), 'Booted own dude still listed');

        $game->globals->set(Game::SHOOTOUT_LOCATION, '');
        Assert::false($action->isAvailableToPlayer(101, $game), 'Unavailable outside shootout');
    }

    public function testBulletsModeAndClearAtShootoutEnd(): void
    {
        [$game, , $bobDude1, , $card] = $this->setupShootout();
        $before = (int) $bobDude1->ModifiedBullets;
        $typeBefore = $game->getEffectiveBulletType($bobDude1);

        $this->play($game, $bobDude1->Id, Action_24221::MODE_BULLETS);

        $freshCard = $game->getCardObjectFromDb($card->Id);
        Assert::same('Discard-101', $freshCard->Location, 'Sun in Yer Eyes must be discarded on play');

        $usedFlags = array_map(
            fn (array $n) => (bool) ($n['args']['used'] ?? false),
            $game->notifsOfType('actionUsed')
        );
        Assert::same([true, false], $usedFlags, 'actionUsed true then false');

        /** @var Dude $fresh */
        $fresh = $game->getCardObjectFromDb($bobDude1->Id);
        Assert::same(-2, $fresh->ShootoutBullets, '-2 ShootoutBullets');
        Assert::same(max(0, $before - 2), $fresh->ModifiedBullets, 'ModifiedBullets -2 (min 0)');
        Assert::same($typeBefore, $game->getEffectiveBulletType($fresh), 'Bullets mode does not change Stud/Draw');
        Assert::false($game->isDudeDrawUntilShootoutEnd($fresh->Id), 'Not marked Draw');
        Assert::same(5, $game->getPlayerStash(101), 'Bullets mode does not spend ghost rock');
        Assert::same('next', end($game->gamestate->transitions), 'Shootout plays should advance');

        $game->clearShootoutState();
        /** @var Dude $restored */
        $restored = $game->getCardObjectFromDb($bobDude1->Id);
        Assert::same(0, $restored->ShootoutBullets, 'ShootoutBullets clear at shootout end');
        Assert::same($before, $restored->ModifiedBullets, 'ModifiedBullets restored');
    }

    public function testDrawModeUntilShootoutEnd(): void
    {
        [$game, , $bobDude1, , $card] = $this->setupShootout();
        $before = (int) $bobDude1->ModifiedBullets;
        Assert::same('Stud', $game->getEffectiveBulletType($bobDude1), 'printed Stud');

        $this->play($game, $bobDude1->Id, Action_24221::MODE_DRAW);

        Assert::same('Discard-101', $game->getCardObjectFromDb($card->Id)->Location, 'discarded on play');
        /** @var Dude $fresh */
        $fresh = $game->getCardObjectFromDb($bobDude1->Id);
        Assert::same($before, $fresh->ModifiedBullets, 'Draw mode does not change bullets');
        Assert::true($game->isDudeDrawUntilShootoutEnd($fresh->Id), 'Marked Draw until end');
        Assert::same('Draw', $game->getEffectiveBulletType($fresh), 'Effective type Draw');
        Assert::same('Draw', $fresh->getPropertyArray($game)['shooter'], 'Board/hover follow current Draw');
        Assert::same(5, $game->getPlayerStash(101), 'Draw mode does not spend ghost rock');

        $game->clearShootoutState();
        /** @var Dude $restored */
        $restored = $game->getCardObjectFromDb($bobDude1->Id);
        Assert::false($game->isDudeDrawUntilShootoutEnd($restored->Id), 'Draw flag cleared');
        Assert::same('Stud', $game->getEffectiveBulletType($restored), 'Printed Stud restored');
    }

    public function testBothModeSpendsGhostRock(): void
    {
        [$game, , $bobDude1] = $this->setupShootout();
        $before = (int) $bobDude1->ModifiedBullets;

        $this->play($game, $bobDude1->Id, Action_24221::MODE_BOTH);

        /** @var Dude $fresh */
        $fresh = $game->getCardObjectFromDb($bobDude1->Id);
        Assert::same(4, $game->getPlayerStash(101), 'Both mode spends 1 ghost rock');
        Assert::same(-2, $fresh->ShootoutBullets, 'Both mode -2 bullets');
        Assert::same(max(0, $before - 2), $fresh->ModifiedBullets, 'ModifiedBullets -2');
        Assert::same('Draw', $game->getEffectiveBulletType($fresh), 'Both mode becomes Draw');
        Assert::true($game->isDudeDrawUntilShootoutEnd($fresh->Id), 'Draw flag set');
    }

    public function testLegalModesSkipNoOps(): void
    {
        [$game, $aliceDude, , $bobDraw] = $this->setupShootout();
        $available = $game->getAvailableShootoutActionsForPlayer(101);
        /** @var Action_24221 $action */
        $action = $available[0]['action'];

        $studModes = $action->getLegalModesForDude($game, 101, $aliceDude);
        Assert::same(
            [Action_24221::MODE_BULLETS, Action_24221::MODE_DRAW, Action_24221::MODE_BOTH],
            $studModes,
            'Stud dude with bullets can take every mode'
        );

        $drawModes = $action->getLegalModesForDude($game, 101, $bobDraw);
        Assert::same(
            [Action_24221::MODE_BULLETS],
            $drawModes,
            'Already-Draw dude cannot choose become-a-draw or both'
        );

        $game->players[101]['player_stash'] = 0;
        $noPayModes = $action->getLegalModesForDude($game, 101, $aliceDude);
        Assert::same(
            [Action_24221::MODE_BULLETS, Action_24221::MODE_DRAW],
            $noPayModes,
            'Both mode hidden when stash is 0'
        );
        Assert::true($action->isAvailableToPlayer(101, $game), 'Card stays available at 0 stash');

        $game->players[101]['player_stash'] = 5;
        $bobDraw->Bullets = 0;
        $bobDraw->ModifiedBullets = 0;
        $game->updateCardObjectInDb($bobDraw);
        Assert::same([], $action->getLegalModesForDude($game, 101, $bobDraw), '0-bullet Draw dude has no legal mode');
        Assert::false(
            in_array($bobDraw->Id, $action->getTargetDudeIds($game, 101), true),
            '0-bullet Draw dude excluded from targets'
        );

        $aliceDude->Bullets = 0;
        $aliceDude->ModifiedBullets = 0;
        $game->updateCardObjectInDb($aliceDude);
        Assert::same(
            [Action_24221::MODE_DRAW],
            $action->getLegalModesForDude($game, 101, $aliceDude),
            '0-bullet Stud dude can still become a draw; both is hidden'
        );

        $args = $action->getArgsFromAction($game, 4024221, 'shootout24221');
        Assert::same(
            [Action_24221::MODE_DRAW],
            $args['modesByDudeId'][(string) $aliceDude->Id] ?? [],
            'State args omit Both when only one effect is legal'
        );
        Assert::same(
            [Action_24221::MODE_BULLETS, Action_24221::MODE_DRAW, Action_24221::MODE_BOTH],
            $args['modesByDudeId'][(string) ($game->getPosseIds(Game::SHOOTOUT_MARK_POSSE)[0] ?? 0)] ?? [],
            'Stud dude with bullets still lists Both'
        );
    }

    public function testRejectsInvalidSelections(): void
    {
        [$game, , $bobDude1, $bobDraw] = $this->setupShootout();
        $available = $game->getAvailableShootoutActionsForPlayer(101);
        $game->globals->set(Game::CHOSEN_ACTION, $available[0]['action']->Id);
        $state = new State_shootout24221($game);

        $threw = false;
        try {
            $state->actConfirm24221(999999, Action_24221::MODE_BULLETS);
        } catch (UserException $e) {
            $threw = true;
        }
        Assert::true($threw, 'Unknown dude rejected');

        $threw = false;
        try {
            $state->actConfirm24221($bobDraw->Id, Action_24221::MODE_DRAW);
        } catch (UserException $e) {
            $threw = true;
        }
        Assert::true($threw, 'Become-a-draw on an already Draw dude rejected');

        $threw = false;
        try {
            $state->actConfirm24221($bobDraw->Id, Action_24221::MODE_BOTH);
        } catch (UserException $e) {
            $threw = true;
        }
        Assert::true($threw, 'Both mode on an already Draw dude rejected');

        $game->players[101]['player_stash'] = 0;
        $threw = false;
        try {
            $state->actConfirm24221($bobDude1->Id, Action_24221::MODE_BOTH);
        } catch (UserException $e) {
            $threw = true;
        }
        Assert::true($threw, 'Both mode rejected when stash is 0');
        Assert::same('Hand-101', $game->getCardObjectFromDb(
            $game->getAvailableShootoutActionsForPlayer(101)[0]['card']->Id
        )->Location, 'Rejected confirm leaves the card in hand');
    }

    public function testBackLeavesCardInHand(): void
    {
        [$game, , , , $card] = $this->setupShootout();
        $available = $game->getAvailableShootoutActionsForPlayer(101);
        $game->globals->set(Game::CHOSEN_ACTION, $available[0]['action']->Id);

        $state = new State_shootout24221($game);
        $state->actBack();

        Assert::same('Hand-101', $game->getCardObjectFromDb($card->Id)->Location, 'Back leaves card in hand');
        Assert::same('back', end($game->gamestate->transitions), 'Back returns to Shootout plays');
    }

    public function testDrawUntilEndOverridesStudUntilEnd(): void
    {
        [$game, , , $bobDraw] = $this->setupShootout();
        $game->markDudeStudUntilShootoutEnd($bobDraw->Id, $bobDraw->Id);
        Assert::same('Stud', $game->getEffectiveBulletType($bobDraw), 'Stud-until-end first');

        $this->play($game, $bobDraw->Id, Action_24221::MODE_DRAW);

        /** @var Dude $fresh */
        $fresh = $game->getCardObjectFromDb($bobDraw->Id);
        Assert::false($game->isDudeStudUntilShootoutEnd($fresh->Id), 'Stud-until-end dropped');
        Assert::true($game->isDudeDrawUntilShootoutEnd($fresh->Id), 'Draw-until-end set');
        Assert::same('Draw', $game->getEffectiveBulletType($fresh), 'Later Draw wins');
    }
}
