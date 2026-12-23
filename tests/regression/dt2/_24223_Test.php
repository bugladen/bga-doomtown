<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Dt2;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States\dt2\State_highNoon24223_1;
use Bga\Games\doomtown\States\dt2\State_highNoon24223_2;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\dt2\_24223;
use Bga\Games\doomtown\cards\dt2\actions\Action_24223_1;
use Bga\Games\doomtown\cards\dt2\actions\Action_24223_2;

/**
 * Regression suite for Belligerence (_24223):
 * - Noon: Give a wanted dude +1 bullets and +1 influence until Noon next turn.
 * - Noon, Pay 1 Ghost Rock: Give a dude 1 bounty to unboot them.
 */
final class _24223_Test extends TestCase
{
    public function name(): string
    {
        return 'Belligerence (_24223)';
    }

    public function tests(): array
    {
        return [
            'availability gates wanted dude and booted dude with stash' => fn () => $this->testAvailabilityGatesWantedDudeAndBootedDudeWithStash(),
            'ability 1 grants +1 bullets and +1 influence until Noon next turn' => fn () => $this->testAbility1GrantsBulletsAndInfluenceUntilNoonNextTurn(),
            'ability 2 pays 1 GR, gives 1 bounty, and unboots' => fn () => $this->testAbility2PaysOneGhostRockGivesBountyAndUnboots(),
            'invalid targets throw UserException' => fn () => $this->testInvalidTargetsThrowUserException(),
        ];
    }

    private function seedTwoPlayerGame(int $p1Stash = 5): FrameworkActionsGame
    {
        $game = new FrameworkActionsGame();
        $game->seedPlayers([
            1 => ['player_name' => 'Alice', 'player_color' => 'aa0000'],
            2 => ['player_name' => 'Bob', 'player_color' => '0000aa'],
        ]);
        $game->activePlayerId = 1;
        $game->currentPlayerId = 1;
        $game->players[1]['player_stash'] = $p1Stash;
        $game->players[2]['player_stash'] = 5;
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
        $game->gamestate->transitions = [];
        $game->notify->messages = [];
        $game->eventRows = [];

        return $game;
    }

    private function seedHandBelligerence(FrameworkActionsGame $game, int $ownerId): _24223
    {
        $hand = $game->getPlayerHandName($ownerId);
        $card = $game->createCardInLocation('24223', $hand, $ownerId, $ownerId);
        Assert::instanceOf(_24223::class, $card, 'belligerence');

        return $card;
    }

    private function seedDude(
        FrameworkActionsGame $game,
        int $controllerId,
        bool $booted = false,
        int $bounty = 0
    ): Dude {
        $dude = $game->createCardInLocation('24078', Game::LOCATION_TOWN_SQUARE, $controllerId, $controllerId);
        Assert::instanceOf(Dude::class, $dude, 'dude');
        $dude->Booted = $booted;
        $dude->Bounty = $bounty;
        $game->updateCardObjectInDb($dude);
        $game->world->addCardToWorld($dude);

        return $dude;
    }

    public function testAvailabilityGatesWantedDudeAndBootedDudeWithStash(): void
    {
        $game = $this->seedTwoPlayerGame(0);
        $belligerence = $this->seedHandBelligerence($game, 1);
        $unbootedClean = $this->seedDude($game, 1, false, 0);

        $actions = $belligerence->getActions();
        Assert::same(2, count($actions), 'two actions');
        $a1 = $actions[0];
        $a2 = $actions[1];
        Assert::true($a1 instanceof Action_24223_1, 'a1 class');
        Assert::true($a2 instanceof Action_24223_2, 'a2 class');

        // Neither available yet (no wanted dude, no booted dude, 0 stash).
        Assert::false($a1->isAvailableToPlayer(1, $game), 'a1 unavailable without wanted dude');
        Assert::false($a2->isAvailableToPlayer(1, $game), 'a2 unavailable without booted dude');

        // Add a wanted dude -> Ability 1 available even with 0 stash.
        $this->seedDude($game, 2, false, 1);
        Assert::true($a1->isAvailableToPlayer(1, $game), 'a1 available with wanted dude');
        Assert::false($a2->isAvailableToPlayer(1, $game), 'a2 still unavailable');

        // Boot a dude -> Ability 2 still unavailable with 0 stash.
        $unbootedClean->Booted = true;
        $game->updateCardObjectInDb($unbootedClean);
        Assert::false($a2->isAvailableToPlayer(1, $game), 'a2 unavailable with 0 stash');

        // Give 1 GR stash -> Ability 2 now available, cost reported as 1.
        $game->players[1]['player_stash'] = 1;
        Assert::true($a2->isAvailableToPlayer(1, $game), 'a2 available with 1 stash');
        Assert::same(0, $a1->getPropertyArray($game)['cost'], 'a1 cost 0');
        Assert::same(1, $a2->getPropertyArray($game)['cost'], 'a2 cost 1');
    }

    public function testAbility1GrantsBulletsAndInfluenceUntilNoonNextTurn(): void
    {
        $game = $this->seedTwoPlayerGame(0);
        $belligerence = $this->seedHandBelligerence($game, 1);
        $wanted = $this->seedDude($game, 2, false, 2);
        $baseBullets = $wanted->ModifiedBullets;
        $baseInfluence = $wanted->ModifiedInfluence;

        $a1 = $belligerence->getActions()[0];
        $game->actHighNoonActinChosen($a1->Id);

        // Card discarded on announce, transitions to 24223_1.
        Assert::same('24223_1', end($game->gamestate->transitions), 'transition to 24223_1');
        $reloadedCard = $game->getCardObjectFromDb($belligerence->Id);
        Assert::same($game->getPlayerDiscardName(1), $reloadedCard->Location, 'discarded on announce');

        // Resolve target selection.
        $state = new State_highNoon24223_1($game);
        $args = $state->getArgs();
        Assert::same([$wanted->Id], $args['actinDudeIds'], 'eligible wanted dude');

        $state->actSelectActinDude($wanted->Id);

        $updated = $game->getCardObjectFromDb($wanted->Id);
        Assert::true($updated instanceof Dude, 'updated dude');
        Assert::same($baseBullets + 1, $updated->ModifiedBullets, '+1 bullets');
        Assert::same($baseInfluence + 1, $updated->ModifiedInfluence, '+1 influence');
        Assert::same(1, $updated->NextNoonBullets, 'NextNoonBullets set');
        Assert::same(1, $updated->NextNoonInfluence, 'NextNoonInfluence set');

        // Survives Nightfall!
        $game->world->buildWorld();
        $game->world->queueEvent(EventFactory::createNightfallRefreshEvent(2));
        $game->world->runEvents(true);

        $afterNightfall = $game->getCardObjectFromDb($wanted->Id);
        Assert::true($afterNightfall instanceof Dude, 'after nightfall dude');
        Assert::same($baseBullets + 1, $afterNightfall->ModifiedBullets, 'bullets survive nightfall');
        Assert::same($baseInfluence + 1, $afterNightfall->ModifiedInfluence, 'influence survives nightfall');

        // Expires at High Noon next turn!
        $game->world->queueEvent(EventFactory::createHighNoonBeginEvent());
        $game->world->runEvents(true);

        $afterNextNoon = $game->getCardObjectFromDb($wanted->Id);
        Assert::true($afterNextNoon instanceof Dude, 'after next noon dude');
        Assert::same($baseBullets, $afterNextNoon->ModifiedBullets, 'bullets revert at next noon');
        Assert::same($baseInfluence, $afterNextNoon->ModifiedInfluence, 'influence reverts at next noon');
        Assert::same(0, $afterNextNoon->NextNoonBullets, 'NextNoonBullets cleared');
        Assert::same(0, $afterNextNoon->NextNoonInfluence, 'NextNoonInfluence cleared');
    }

    public function testAbility2PaysOneGhostRockGivesBountyAndUnboots(): void
    {
        $game = $this->seedTwoPlayerGame(3);
        $belligerence = $this->seedHandBelligerence($game, 1);
        $booted = $this->seedDude($game, 1, true, 0);

        $a2 = $belligerence->getActions()[1];
        $game->actHighNoonActinChosen($a2->Id);

        // Paid 1 GR, discarded on announce, transitioned to 24223_2.
        Assert::same(2, $game->getPlayerStash(1), '1 GR deducted');
        Assert::same('24223_2', end($game->gamestate->transitions), 'transition to 24223_2');
        Assert::same($game->getPlayerDiscardName(1), $game->getCardObjectFromDb($belligerence->Id)->Location, 'discarded on announce');

        $state = new State_highNoon24223_2($game);
        Assert::same([$booted->Id], $state->getArgs()['actinDudeIds'], 'eligible booted dude');

        $state->actSelectActinDude($booted->Id);

        $updated = $game->getCardObjectFromDb($booted->Id);
        Assert::true($updated instanceof Dude, 'updated dude');
        Assert::false($updated->Booted, 'dude unbooted');
        Assert::same(1, $updated->Bounty, 'dude gained 1 bounty');

        $notifTypes = array_column($game->notify->messages, 'type');
        Assert::true(in_array('cardUnbooted', $notifTypes, true), 'cardUnbooted notif');
        Assert::true(in_array('dudeBountyChanged', $notifTypes, true), 'dudeBountyChanged notif');
    }

    public function testInvalidTargetsThrowUserException(): void
    {
        $game = $this->seedTwoPlayerGame(3);
        $belligerence = $this->seedHandBelligerence($game, 1);
        $cleanUnbooted = $this->seedDude($game, 1, false, 0);
        $wantedBooted = $this->seedDude($game, 1, true, 1);

        $a1 = $belligerence->getActions()[0];
        $game->globals->set(Game::JOB_CARD_ID, $belligerence->Id);
        $game->globals->set(Game::JOB_ACTION_ID, $a1->Id);
        $state1 = new State_highNoon24223_1($game);

        Assert::throws(
            static function () use ($state1, $cleanUnbooted): void {
                $state1->actSelectActinDude($cleanUnbooted->Id);
            },
            'not a valid target',
            'non-wanted dude rejected'
        );

        $a2 = $belligerence->getActions()[1];
        $game->globals->set(Game::JOB_ACTION_ID, $a2->Id);
        $state2 = new State_highNoon24223_2($game);

        Assert::throws(
            static function () use ($state2, $cleanUnbooted): void {
                $state2->actSelectActinDude($cleanUnbooted->Id);
            },
            'not a valid target',
            'unbooted dude rejected'
        );

        // Sanity: valid target still works.
        Assert::same([$wantedBooted->Id], $state2->getArgs()['actinDudeIds'], 'valid target listed');
    }
}
