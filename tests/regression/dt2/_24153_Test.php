<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Dt2;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\States\dt2\State_shootout24153;
use Bga\Games\doomtown\States\dt2\State_shootout24153Choice;
use Bga\Games\doomtown\States\dt2\State_shootout24153Joker;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\Goods;
use Bga\Games\doomtown\cards\Joker;
use Bga\Games\doomtown\cards\dt2\_24153;
use Bga\Games\doomtown\cards\dt2\actions\Action_24153;

/**
 * Faithful Hound (_24153) Shootout, Boot:
 * Target a goods in the opposing posse. Pull. If the pull is lower than the value
 * of the goods, boot it. You may discard Faithful Hound to discard the goods instead.
 */
class _24153_Test extends TestCase
{
    public function name(): string
    {
        return '_24153 Faithful Hound';
    }

    public function tests(): array
    {
        return [
            'metadata and Sidekick keyword' => fn() => $this->testMetadataAndSidekickKeyword(),
            'availability gates' => fn() => $this->testAvailabilityGates(),
            'pull lower than goods value then boot target' => fn() => $this->testPullLowerThanGoodsValueThenBootTarget(),
            'pull lower than goods value then discard instead' => fn() => $this->testPullLowerThanGoodsValueThenDiscardInstead(),
            'pull equal or higher fails and marks Used' => fn() => $this->testPullEqualOrHigherFailsAndMarksUsed(),
            'Joker pull transitions to Joker state and aces Joker' => fn() => $this->testJokerPullTransitionsToJokerStateAndAcesJoker(),
            'Nightfall refreshes Used flag' => fn() => $this->testNightfallRefreshesUsedFlag(),
            'two Hounds in posse resolve chosen copy' => fn() => $this->testTwoHoundsInPosseResolveChosenCopy(),
            'already-booted target does not duplicate boot and rejects invalid target' => fn() => $this->testAlreadyBootedTargetDoesNotDuplicateBootAndRejectsInvalidTarget(),
            'Hiding in the Shadows protects goods on the protected dude' => fn() => $this->testHidingInTheShadowsProtectsGoodsOnProtectedDude(),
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
        $game->globals->set(Game::SHOOTOUT_PASS_COUNT, 0);
        $game->globals->set(Game::SHOOTOUT_ABILITY_TARGET_ID, 0);
        $game->globals->set(Game::PULL_CARD_ID, 0);
        $game->globals->set(Game::CHOSEN_ACTION, '');
        $game->activePlayerId = 1;
        $game->currentPlayerId = 1;
        $game->gamestate->transitions = [];
        $game->notify->messages = [];
        $game->players[1]['player_stash'] = 5;
        $game->players[2]['player_stash'] = 5;

        return $game;
    }

    private function putDude(FrameworkActionsGame $game, string $code, int $playerId, string $location): Dude
    {
        $dude = $game->createCardInLocation($code, $location, $playerId, $playerId);
        Assert::instanceOf(Dude::class, $dude, 'dude');
        $dude->Booted = false;
        $game->updateCardObjectInDb($dude);
        $game->world->addCardToWorld($dude);

        return $dude;
    }

    private function attachGoods(FrameworkActionsGame $game, string $code, Dude $host): Goods
    {
        $loc = $game->getDudeAttachmentLocationName($host->Id);
        $goods = $game->createCardInLocation($code, $loc, (int) $host->ControllerId, (int) $host->ControllerId);
        Assert::instanceOf(Goods::class, $goods, 'goods');
        $goods->Booted = false;
        $game->updateCardObjectInDb($goods);
        $game->world->addCardToWorld($goods);
        $game->refreshDudeAttachmentBonuses($host, $goods->Id);

        return $goods;
    }

    private function attachHound(FrameworkActionsGame $game, Dude $host): _24153
    {
        $goods = $this->attachGoods($game, '24153', $host);
        Assert::instanceOf(_24153::class, $goods, 'Faithful Hound');

        return $goods;
    }

    private function setPosses(FrameworkActionsGame $game, array $leaderIds, array $markIds): void
    {
        $game->globals->set(Game::SHOOTOUT_LEADER_POSSE, json_encode($leaderIds));
        $game->globals->set(Game::SHOOTOUT_MARK_POSSE, json_encode($markIds));
    }

    public function testMetadataAndSidekickKeyword(): void
    {
        $hound = new _24153();
        Assert::same('24153', $hound->Code, 'code');
        Assert::same(4, $hound->Rank, 'rank');
        Assert::same(2, $hound->Cost, 'cost');
        Assert::true($hound->hasKeyword('Sidekick'), 'Faithful Hound has Sidekick keyword');
        Assert::count(1, $hound->getActions(), 'Faithful Hound has one Action');
        Assert::instanceOf(Action_24153::class, $hound->getActions()[0], 'Action_24153');
        Assert::true($hound->getActions()[0]->isShootoutAction(), 'Action_24153 is a Shootout action');
    }

    public function testAvailabilityGates(): void
    {
        $game = $this->game();
        $host = $this->putDude($game, '24095', 1, 'Town Square');
        $enemy = $this->putDude($game, '24086', 2, 'Town Square');
        $bystander = $this->putDude($game, '24085', 2, 'Home-2');

        $hound = $this->attachHound($game, $host);
        $action = $hound->getActions()[0];
        Assert::instanceOf(Action_24153::class, $action, 'Action_24153');

        // Neither in posse yet → unavailable.
        $this->setPosses($game, [], []);
        Assert::false($action->isAvailableToPlayer(1, $game), 'unavailable when host not in posse');

        // Both in posse, but enemy has no goods (only a Spell) → unavailable.
        $this->setPosses($game, [$host->Id], [$enemy->Id]);
        $spellLoc = $game->getDudeAttachmentLocationName($enemy->Id);
        $game->createCardInLocation('24181', $spellLoc, 2, 2);
        // Bystander outside posse has goods → still unavailable.
        $this->attachGoods($game, '24156', $bystander);
        Assert::false($action->isAvailableToPlayer(1, $game), 'unavailable when opposing posse has only Spells or goods outside posse');

        // Attach a goods to enemy in opposing posse → available.
        $revolver = $this->attachGoods($game, '24156', $enemy);
        Assert::true($action->isAvailableToPlayer(1, $game), 'available when host in posse and opposing posse has goods');
        Assert::same([$revolver->Id], $action->getOpposingTargetGoodsIds($game, 1), 'opposing target goods');

        // Booted Hound → unavailable.
        $hound->Booted = true;
        $game->updateCardObjectInDb($hound);
        Assert::false($action->isAvailableToPlayer(1, $game), 'unavailable when Faithful Hound is booted');

        // In-play gate: Hound in hand → unavailable.
        $handHound = $game->createCardInLocation('24153', 'Hand-1', 1, 1);
        Assert::instanceOf(_24153::class, $handHound, 'hand Hound');
        Assert::false($handHound->getActions()[0]->isAvailableToPlayer(1, $game), 'unavailable while in hand');
    }

    /**
     * Ruling (2026-12-23): Hiding in the Shadows (_24226) protects the dude, and goods attached
     * to that dude cannot be targeted by an opposing Shootout ability either.
     */
    public function testHidingInTheShadowsProtectsGoodsOnProtectedDude(): void
    {
        $game = $this->game();
        $host = $this->putDude($game, '24095', 1, 'Town Square');
        $enemy = $this->putDude($game, '24086', 2, 'Town Square');
        $hound = $this->attachHound($game, $host);
        $revolver = $this->attachGoods($game, '24156', $enemy);
        $this->setPosses($game, [$host->Id], [$enemy->Id]);

        $action = $hound->getActions()[0];
        Assert::same([$revolver->Id], $action->getOpposingTargetGoodsIds($game, 1), 'before protection: goods listed');

        // Stamp the protection on the enemy dude (the goods' host).
        $enemy->addCondition(Game::HIDING_IN_THE_SHADOWS_CONDITION);
        $game->updateCardObjectInDb($enemy);
        $game->world->addCardToWorld($enemy);

        Assert::same([], $action->getOpposingTargetGoodsIds($game, 1), 'protected host: goods not listed');
        Assert::false($action->isAvailableToPlayer(1, $game), 'protected host: Hound unavailable with no other target');

        // The act re-check must also reject the goods, not only the list.
        $game->globals->set(Game::CHOSEN_ACTION, $action->Id);
        Assert::throws(
            fn () => (new State_shootout24153($game))->actConfirm24153($revolver->Id),
            'Choose a goods in the opposing posse',
            'act re-check rejects goods on a protected dude'
        );
    }

    public function testPullLowerThanGoodsValueThenBootTarget(): void
    {
        $game = $this->game();
        $host = $this->putDude($game, '24095', 1, 'Town Square');
        $enemy = $this->putDude($game, '24086', 2, 'Town Square');
        $hound = $this->attachHound($game, $host);
        // Pearl-Handled Revolver: Rank 5.
        $revolver = $this->attachGoods($game, '24156', $enemy);
        $this->setPosses($game, [$host->Id], [$enemy->Id]);

        // Put a Rank 1 card (Soul Blast, Hearts 1) on top of player 1's deck → 1 < 5.
        $game->createCardInLocation('24181', 'Deck-1', 1, 1);

        $action = $hound->getActions()[0];
        $game->globals->set(Game::CHOSEN_ACTION, $action->Id);

        $state = new State_shootout24153($game);
        $args = $state->getArgs();
        Assert::same([$revolver->Id], $args['opposingGoodsIds'], 'opposingGoodsIds');

        $state->actConfirm24153($revolver->Id);

        // Faithful Hound booted as cost; pull succeeded → transitioned to 'choice'.
        $reloadedHound = $game->getCardObjectFromDb($hound->Id);
        Assert::true($reloadedHound->Booted, 'Faithful Hound booted as cost');
        Assert::same(['choice'], $game->gamestate->transitions, 'transitions to choice state');

        // Choose Boot Goods.
        $choiceState = new State_shootout24153Choice($game);
        $choiceArgs = $choiceState->getArgs();
        Assert::same($revolver->Id, $choiceArgs['targetGoodsId'], 'targetGoodsId');
        Assert::same(5, $choiceArgs['targetValue'], 'targetValue');

        $choiceState->act24153Boot();

        $reloadedRevolver = $game->getCardObjectFromDb($revolver->Id);
        Assert::true($reloadedRevolver->Booted, 'target goods is booted');

        $reloadedHound = $game->getCardObjectFromDb($hound->Id);
        Assert::same($game->getDudeAttachmentLocationName($host->Id), $reloadedHound->Location, 'Faithful Hound stays in play');
        Assert::true($reloadedHound->getActions()[0]->Used, 'Action_24153 marked Used');
        Assert::false($reloadedHound->getActions()[0]->getPropertyArray($game)['available'], 'hover shows unavailable');
        Assert::same(['choice', 'next'], $game->gamestate->transitions, 'advances shootout plays');
    }

    public function testPullLowerThanGoodsValueThenDiscardInstead(): void
    {
        $game = $this->game();
        $host = $this->putDude($game, '24095', 1, 'Town Square');
        $enemy = $this->putDude($game, '24086', 2, 'Town Square');
        $baseEnemyBullets = (int) $enemy->Bullets;

        $hound = $this->attachHound($game, $host);
        // Shotgun: Rank 3, +1 Bullets.
        $shotgun = $this->attachGoods($game, '24151', $enemy);
        $reloadedEnemy = $game->getCardObjectFromDb($enemy->Id);
        Assert::same($baseEnemyBullets + 1, (int) $reloadedEnemy->ModifiedBullets, 'Shotgun grants +1 bullet before discard');

        $this->setPosses($game, [$host->Id], [$enemy->Id]);

        // Pull Rank 1 < 3.
        $game->createCardInLocation('24181', 'Deck-1', 1, 1);

        $action = $hound->getActions()[0];
        $game->globals->set(Game::CHOSEN_ACTION, $action->Id);

        (new State_shootout24153($game))->actConfirm24153($shotgun->Id);
        Assert::same(['choice'], $game->gamestate->transitions, 'transitions to choice');

        (new State_shootout24153Choice($game))->act24153Discard();

        $reloadedHound = $game->getCardObjectFromDb($hound->Id);
        $reloadedShotgun = $game->getCardObjectFromDb($shotgun->Id);
        Assert::same('Discard-1', $reloadedHound->Location, 'Faithful Hound discarded to owner discard');
        Assert::same('Discard-2', $reloadedShotgun->Location, 'target goods discarded to owner discard');

        // Host Dude's ModifiedBullets refreshed after Shotgun discarded.
        $reloadedEnemy = $game->getCardObjectFromDb($enemy->Id);
        Assert::same($baseEnemyBullets, (int) $reloadedEnemy->ModifiedBullets, 'enemy loses Shotgun +1 bullet after discard');

        Assert::same(['choice', 'next'], $game->gamestate->transitions, 'advances shootout plays');
    }

    public function testPullEqualOrHigherFailsAndMarksUsed(): void
    {
        $game = $this->game();
        $host = $this->putDude($game, '24095', 1, 'Town Square');
        $enemy = $this->putDude($game, '24086', 2, 'Town Square');
        $hound = $this->attachHound($game, $host);
        // Pearl-Handled Revolver: Rank 5.
        $revolver = $this->attachGoods($game, '24156', $enemy);
        $this->setPosses($game, [$host->Id], [$enemy->Id]);

        // Pull Rank 5 (equal — NOT strictly lower).
        $game->createCardInLocation('24156', 'Deck-1', 1, 1);

        $action = $hound->getActions()[0];
        $game->globals->set(Game::CHOSEN_ACTION, $action->Id);

        (new State_shootout24153($game))->actConfirm24153($revolver->Id);

        $reloadedHound = $game->getCardObjectFromDb($hound->Id);
        $reloadedRevolver = $game->getCardObjectFromDb($revolver->Id);
        Assert::true($reloadedHound->Booted, 'Faithful Hound still booted as cost');
        Assert::false($reloadedRevolver->Booted, 'target goods NOT booted on failed pull');
        Assert::true($reloadedHound->getActions()[0]->Used, 'Action_24153 marked Used on fail');
        Assert::same(['next'], $game->gamestate->transitions, 'skips choice and advances shootout plays');
    }

    public function testJokerPullTransitionsToJokerStateAndAcesJoker(): void
    {
        $game = $this->game();
        $host = $this->putDude($game, '24095', 1, 'Town Square');
        $enemy = $this->putDude($game, '24086', 2, 'Town Square');
        $hound = $this->attachHound($game, $host);
        // Pearl-Handled Revolver: Rank 5.
        $revolver = $this->attachGoods($game, '24156', $enemy);
        $this->setPosses($game, [$host->Id], [$enemy->Id]);

        // Put a Joker on top of player 1's deck.
        $joker = $game->createCardInLocation('24258', 'Deck-1', 1, 1);
        Assert::instanceOf(Joker::class, $joker, 'Joker');

        $action = $hound->getActions()[0];
        $game->globals->set(Game::CHOSEN_ACTION, $action->Id);

        (new State_shootout24153($game))->actConfirm24153($revolver->Id);
        Assert::same(['joker'], $game->gamestate->transitions, 'Joker pull transitions to joker state');

        // Pre-pull description + target value must appear right before cardPulled.
        $prePullIdx = null;
        $cardPulledIdx = null;
        foreach ($game->notify->messages as $idx => $m) {
            if (($m['type'] ?? '') === 'message' && isset($m['args']['target_value'])) {
                $prePullIdx = $idx;
                Assert::same(5, $m['args']['target_value'], 'pre-pull target value matches goods value');
            }
            if (($m['type'] ?? '') === 'cardPulled') {
                $cardPulledIdx = $idx;
            }
        }
        Assert::true($prePullIdx !== null, 'pre-pull description logged');
        Assert::true($cardPulledIdx !== null, 'cardPulled logged');
        Assert::same($cardPulledIdx - 1, $prePullIdx, 'pre-pull description appears immediately before cardPulled');

        $jokerState = new State_shootout24153Joker($game);
        $jokerArgs = $jokerState->getArgs();
        Assert::same($joker->Id, $jokerArgs['pullCardId'], 'pullCardId');
        Assert::same(5, $jokerArgs['targetValue'], 'targetValue');

        // Out-of-range value rejected.
        Assert::throws(
            static fn() => $jokerState->actChoose24153JokerValue(0),
            'Choose a value from 1 to 13',
            'rejects value < 1'
        );
        Assert::throws(
            static fn() => $jokerState->actChoose24153JokerValue(14),
            'Choose a value from 1 to 13',
            'rejects value > 13'
        );

        // Choose value 2 (< 5) → Joker aced to Boot Hill, transitions to choice.
        $jokerState->actChoose24153JokerValue(2);
        $reloadedJoker = $game->getCardObjectFromDb($joker->Id);
        Assert::same('BootHill-1', $reloadedJoker->Location, 'Joker aced to Boot Hill after pull');
        Assert::same(['joker', 'choice'], $game->gamestate->transitions, 'transitions to choice after Joker');
    }

    public function testNightfallRefreshesUsedFlag(): void
    {
        $game = $this->game();
        $host = $this->putDude($game, '24095', 1, 'Town Square');
        $enemy = $this->putDude($game, '24086', 2, 'Town Square');
        $hound = $this->attachHound($game, $host);
        $revolver = $this->attachGoods($game, '24156', $enemy);
        $this->setPosses($game, [$host->Id], [$enemy->Id]);

        // Pull Rank 5 (fail) to mark Used.
        $game->createCardInLocation('24156', 'Deck-1', 1, 1);
        $action = $hound->getActions()[0];
        $game->globals->set(Game::CHOSEN_ACTION, $action->Id);
        (new State_shootout24153($game))->actConfirm24153($revolver->Id);

        $reloaded = $game->getCardObjectFromDb($hound->Id);
        Assert::true($reloaded->getActions()[0]->Used, 'Used before Nightfall');

        $game->world->buildWorld();
        $game->world->addCardToWorld($reloaded);
        $game->world->queueEvent(EventFactory::createNightfallRefreshEvent(1));
        $game->world->runEvents(true);

        $after = $game->getCardObjectFromDb($hound->Id);
        Assert::false($after->getActions()[0]->Used, 'Nightfall clears Used');
        Assert::true($after->getActions()[0]->getPropertyArray($game)['available'], 'hover available after Nightfall');
    }

    public function testTwoHoundsInPosseResolveChosenCopy(): void
    {
        $game = $this->game();
        $host1 = $this->putDude($game, '24095', 1, 'Town Square');
        $host2 = $this->putDude($game, '24085', 1, 'Town Square');
        $enemy = $this->putDude($game, '24086', 2, 'Town Square');

        $hound1 = $this->attachHound($game, $host1);
        $hound2 = $this->attachHound($game, $host2);
        $revolver = $this->attachGoods($game, '24156', $enemy);
        $this->setPosses($game, [$host1->Id, $host2->Id], [$enemy->Id]);

        // Pull Rank 5 (fail) so we can check which Hound was booted & Used.
        $game->createCardInLocation('24156', 'Deck-1', 1, 1);

        $action2 = $hound2->getActions()[0];
        $game->globals->set(Game::CHOSEN_ACTION, $action2->Id);

        (new State_shootout24153($game))->actConfirm24153($revolver->Id);

        $reloaded1 = $game->getCardObjectFromDb($hound1->Id);
        $reloaded2 = $game->getCardObjectFromDb($hound2->Id);
        Assert::false($reloaded1->Booted, 'first Hound untouched');
        Assert::true($reloaded2->Booted, 'second (chosen) Hound booted');
        Assert::true($reloaded2->getActions()[0]->Used, 'second (chosen) Hound Used');
    }

    public function testAlreadyBootedTargetDoesNotDuplicateBootAndRejectsInvalidTarget(): void
    {
        $game = $this->game();
        $host = $this->putDude($game, '24095', 1, 'Town Square');
        $enemy = $this->putDude($game, '24086', 2, 'Town Square');
        $hound = $this->attachHound($game, $host);
        $revolver = $this->attachGoods($game, '24156', $enemy);
        $revolver->Booted = true;
        $game->updateCardObjectInDb($revolver);
        $this->setPosses($game, [$host->Id], [$enemy->Id]);

        $action = $hound->getActions()[0];
        $game->globals->set(Game::CHOSEN_ACTION, $action->Id);
        $state = new State_shootout24153($game);

        // Targeting own Hound rejected.
        Assert::throws(
            static fn() => $state->actConfirm24153($hound->Id),
            'Choose a goods in the opposing posse',
            'rejects targeting own goods'
        );

        // Pull Rank 1 < 5 against already-booted revolver.
        $game->createCardInLocation('24181', 'Deck-1', 1, 1);
        $state->actConfirm24153($revolver->Id);
        $game->notify->messages = [];

        (new State_shootout24153Choice($game))->act24153Boot();

        $bootNotifs = array_filter(
            $game->notify->messages,
            static fn(array $m) => ($m['type'] ?? '') === 'cardBooted'
        );
        Assert::count(0, $bootNotifs, 'no duplicate cardBooted when target already booted');
        Assert::same(['choice', 'next'], $game->gamestate->transitions, 'advances shootout plays');
    }
}
