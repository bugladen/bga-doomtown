<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Dt2;

use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\States\dt2\State_shootout24151;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\Goods;
use Bga\Games\doomtown\cards\dt2\_24151;
use Bga\Games\doomtown\cards\dt2\actions\Action_24151;

/**
 * Shotgun (_24151) Shootout, Boot:
 * Ace an opposing dude with value lower than this dude's bullet rating.
 */
class _24151_Test extends TestCase
{
    public function name(): string
    {
        return '_24151 Shotgun';
    }

    public function tests(): array
    {
        return [
            'metadata and Weapon keyword' => fn() => $this->testMetadataAndWeaponKeyword(),
            'availability gates' => fn() => $this->testAvailabilityGates(),
            'only strictly lower value is a legal target' => fn() => $this->testOnlyStrictlyLowerValueIsLegalTarget(),
            'Tusk raises opposing value out of range' => fn() => $this->testTuskRaisesOpposingValueOutOfRange(),
            'confirm aces target boots shotgun and marks Used' => fn() => $this->testConfirmAcesTargetBootsShotgunAndMarksUsed(),
            'acing last opposing dude ends the shootout' => fn() => $this->testAcingLastOpposingDudeEndsTheShootout(),
            'Hiding in the Shadows excludes protected dude' => fn() => $this->testHidingInTheShadowsExcludesProtectedDude(),
            'Nightfall refreshes Used flag' => fn() => $this->testNightfallRefreshesUsedFlag(),
            'two Shotguns in posse resolve chosen copy' => fn() => $this->testTwoShotgunsInPosseResolveChosenCopy(),
            'rejects invalid targets' => fn() => $this->testRejectsInvalidTargets(),
            'actShootoutPlayChosen enters shootout24151' => fn() => $this->testActShootoutPlayChosenEntersShootout24151(),
            'SHOOTOUT_24151 state id is unique' => fn() => $this->testStateIdIsUnique(),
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

    private function attachShotgun(FrameworkActionsGame $game, Dude $host): _24151
    {
        $goods = $this->attachGoods($game, '24151', $host);
        Assert::instanceOf(_24151::class, $goods, 'Shotgun');

        return $goods;
    }

    private function setPosses(FrameworkActionsGame $game, array $leaderIds, array $markIds): void
    {
        $game->globals->set(Game::SHOOTOUT_LEADER_POSSE, json_encode($leaderIds));
        $game->globals->set(Game::SHOOTOUT_MARK_POSSE, json_encode($markIds));
    }

    private function actionOf(_24151 $shotgun): Action_24151
    {
        $action = $shotgun->getActions()[0];
        Assert::instanceOf(Action_24151::class, $action, 'Action_24151');

        return $action;
    }

    public function testMetadataAndWeaponKeyword(): void
    {
        $shotgun = new _24151();
        Assert::same('24151', $shotgun->Code, 'code');
        Assert::same(3, $shotgun->Rank, 'rank');
        Assert::same(3, $shotgun->Cost, 'cost');
        Assert::same(1, $shotgun->Bullets, 'bullets');
        Assert::same('Bonus', $shotgun->Shooter, 'shooter');
        Assert::true($shotgun->hasKeyword('Weapon'), 'Shotgun has Weapon keyword');
        Assert::count(1, $shotgun->getActions(), 'Shotgun has one Action');
        Assert::instanceOf(Action_24151::class, $shotgun->getActions()[0], 'Action_24151');
        Assert::true($shotgun->getActions()[0]->isShootoutAction(), 'Action_24151 is a Shootout action');
    }

    public function testAvailabilityGates(): void
    {
        $game = $this->game();
        $host = $this->putDude($game, '24077', 1, 'Town Square');
        $low = $this->putDude($game, '24078', 2, 'Town Square');
        $bystander = $this->putDude($game, '24026', 2, 'Home-2');

        $shotgun = $this->attachShotgun($game, $host);
        $reloadedHost = $game->getCardObjectFromDb($host->Id);
        Assert::same((int) $host->Bullets + 1, (int) $reloadedHost->ModifiedBullets, 'Shotgun grants +1 bullet');

        $action = $this->actionOf($shotgun);

        $this->setPosses($game, [], []);
        Assert::false($action->isAvailableToPlayer(1, $game), 'unavailable when host not in posse');

        $this->setPosses($game, [$host->Id], [$low->Id]);
        Assert::true($action->isAvailableToPlayer(1, $game), 'available when host in posse and opposing posse has a lower-value dude');
        Assert::same([$low->Id], $action->getOpposingTargetIds($game, 1), 'low-value opposing dude is listed');
        Assert::false(in_array($bystander->Id, $action->getOpposingTargetIds($game, 1), true), 'out-of-posse dude is not listed');

        $found = $game->getAvailableShootoutActionsForPlayer(1);
        Assert::same(1, count($found), 'shootout scanner finds Shotgun');
        Assert::instanceOf(Action_24151::class, $found[0]['action'], 'scanner action type');
        Assert::same([], $game->getAvailableNoonActionsForPlayer(1), 'Noon Actin does not list Shootout Shotgun');

        $host->Booted = true;
        $game->updateCardObjectInDb($host);
        Assert::true($action->isAvailableToPlayer(1, $game), 'booted host may still use Shotgun');
        $host->Booted = false;
        $game->updateCardObjectInDb($host);

        $shotgun->Booted = true;
        $game->updateCardObjectInDb($shotgun);
        Assert::false($action->isAvailableToPlayer(1, $game), 'unavailable when Shotgun is booted');
        $shotgun->Booted = false;
        $game->updateCardObjectInDb($shotgun);

        $handShotgun = $game->createCardInLocation('24151', 'Hand-1', 1, 1);
        Assert::instanceOf(_24151::class, $handShotgun, 'hand Shotgun');
        Assert::false($handShotgun->getActions()[0]->isAvailableToPlayer(1, $game), 'unavailable while in hand');
    }

    public function testOnlyStrictlyLowerValueIsLegalTarget(): void
    {
        $game = $this->game();
        $host = $this->putDude($game, '24077', 1, 'Town Square');
        $low = $this->putDude($game, '24078', 2, 'Town Square');
        $high = $this->putDude($game, '24095', 2, 'Town Square');
        $shotgun = $this->attachShotgun($game, $host);
        $this->setPosses($game, [$host->Id], [$low->Id, $high->Id]);

        $hostReloaded = $game->getCardObjectFromDb($host->Id);
        Assert::instanceOf(Dude::class, $hostReloaded, 'host');
        $bulletRating = (int) $hostReloaded->ModifiedBullets;
        Assert::true($low->getValueForCardEffect($game, 1) < $bulletRating, 'Allie value is lower than host bullets');
        Assert::false($high->getValueForCardEffect($game, 1) < $bulletRating, 'Mahogany value is not lower than host bullets');

        $action = $this->actionOf($shotgun);
        Assert::same([$low->Id], $action->getOpposingTargetIds($game, 1), 'only strictly lower value is listed');
        Assert::true($action->isAvailableToPlayer(1, $game), 'available while a lower-value target remains');

        $low->ModifiedValue = $bulletRating;
        $game->updateCardObjectInDb($low);
        $game->world->addCardToWorld($low);
        Assert::same([], $action->getOpposingTargetIds($game, 1), 'equal value is not a legal target');
        Assert::false($action->isAvailableToPlayer(1, $game), 'unavailable when no opposing dude has lower value');
    }

    public function testTuskRaisesOpposingValueOutOfRange(): void
    {
        $game = $this->game();
        $host = $this->putDude($game, '24077', 1, 'Town Square');
        $low = $this->putDude($game, '24078', 2, 'Town Square');
        $shotgun = $this->attachShotgun($game, $host);
        $this->setPosses($game, [$host->Id], [$low->Id]);

        $action = $this->actionOf($shotgun);
        Assert::same([$low->Id], $action->getOpposingTargetIds($game, 1), 'before Tusk: Allie is listed');

        $this->attachGoods($game, '24154', $low);
        Assert::same(1, $low->getValueForCardEffect($game, 2), 'Tusk does not raise value for the host controller');
        Assert::same(6, $low->getValueForCardEffect($game, 1), 'Tusk +5 makes Allie value 6 for the Shotgun controller');
        Assert::same([], $action->getOpposingTargetIds($game, 1), 'Tusk host is out of Shotgun range');
        Assert::false($action->isAvailableToPlayer(1, $game), 'unavailable when Tusk pushes the only target out of range');
    }

    public function testConfirmAcesTargetBootsShotgunAndMarksUsed(): void
    {
        $game = $this->game();
        $host = $this->putDude($game, '24077', 1, 'Town Square');
        $low = $this->putDude($game, '24078', 2, 'Town Square');
        $spare = $this->putDude($game, '24026', 2, 'Town Square');
        $revolver = $this->attachGoods($game, '24156', $low);
        $shotgun = $this->attachShotgun($game, $host);
        $this->setPosses($game, [$host->Id], [$low->Id, $spare->Id]);

        $action = $this->actionOf($shotgun);
        $game->globals->set(Game::CHOSEN_ACTION, $action->Id);

        $state = new State_shootout24151($game);
        $args = $state->getArgs();
        Assert::true(in_array($low->Id, $args['opposingDudeIds'], true), 'Allie listed');
        Assert::true(in_array($spare->Id, $args['opposingDudeIds'], true), 'spare listed');

        $state->actConfirm24151($low->Id);

        $reloadedShotgun = $game->getCardObjectFromDb($shotgun->Id);
        Assert::true($reloadedShotgun->Booted, 'Shotgun booted as cost');
        Assert::true($reloadedShotgun->getActions()[0]->Used, 'Action_24151 marked Used');
        Assert::false($reloadedShotgun->getActions()[0]->getPropertyArray($game)['available'], 'hover shows unavailable');

        $reloadedTarget = $game->getCardObjectFromDb($low->Id);
        Assert::same('BootHill-2', $reloadedTarget->Location, 'target aced to owner Boot Hill');
        $reloadedRevolver = $game->getCardObjectFromDb($revolver->Id);
        Assert::same('Discard-2', $reloadedRevolver->Location, 'target attachments discarded to owner');

        $used = array_filter(
            $game->notifsOfType('actionUsed'),
            static fn(array $m): bool => ($m['args']['used'] ?? null) === true
        );
        Assert::count(1, $used, 'actionUsed notify');
        Assert::same(['next'], $game->gamestate->transitions, 'advances shootout plays');
    }

    public function testAcingLastOpposingDudeEndsTheShootout(): void
    {
        $game = $this->game();
        $host = $this->putDude($game, '24077', 1, 'Town Square');
        $low = $this->putDude($game, '24078', 2, 'Town Square');
        $shotgun = $this->attachShotgun($game, $host);
        $this->setPosses($game, [$host->Id], [$low->Id]);

        $game->globals->set(Game::CHOSEN_ACTION, $this->actionOf($shotgun)->Id);
        (new State_shootout24151($game))->actConfirm24151($low->Id);

        $reloadedTarget = $game->getCardObjectFromDb($low->Id);
        Assert::same('BootHill-2', $reloadedTarget->Location, 'last opposing dude aced');
        Assert::same(['end'], $game->gamestate->transitions, 'empty posse ends the shootout');
    }

    public function testHidingInTheShadowsExcludesProtectedDude(): void
    {
        $game = $this->game();
        $host = $this->putDude($game, '24077', 1, 'Town Square');
        $low = $this->putDude($game, '24078', 2, 'Town Square');
        $shotgun = $this->attachShotgun($game, $host);
        $this->setPosses($game, [$host->Id], [$low->Id]);

        $action = $this->actionOf($shotgun);
        Assert::same([$low->Id], $action->getOpposingTargetIds($game, 1), 'before protection: listed');

        $low->addCondition(Game::HIDING_IN_THE_SHADOWS_CONDITION);
        $game->updateCardObjectInDb($low);
        $game->world->addCardToWorld($low);

        Assert::same([], $action->getOpposingTargetIds($game, 1), 'protected dude is not listed');
        Assert::false($action->isAvailableToPlayer(1, $game), 'protected dude: Shotgun unavailable');

        $game->globals->set(Game::CHOSEN_ACTION, $action->Id);
        Assert::throws(
            fn () => (new State_shootout24151($game))->actConfirm24151($low->Id),
            'Choose an opposing dude with lower value than this dude\'s bullet rating',
            'act re-check rejects a protected dude'
        );
    }

    public function testNightfallRefreshesUsedFlag(): void
    {
        $game = $this->game();
        $host = $this->putDude($game, '24077', 1, 'Town Square');
        $low = $this->putDude($game, '24078', 2, 'Town Square');
        $spare = $this->putDude($game, '24026', 2, 'Town Square');
        $shotgun = $this->attachShotgun($game, $host);
        $this->setPosses($game, [$host->Id], [$low->Id, $spare->Id]);

        $game->globals->set(Game::CHOSEN_ACTION, $this->actionOf($shotgun)->Id);
        (new State_shootout24151($game))->actConfirm24151($low->Id);

        $reloaded = $game->getCardObjectFromDb($shotgun->Id);
        Assert::true($reloaded->getActions()[0]->Used, 'Used before Nightfall');

        $game->world->buildWorld();
        $game->world->addCardToWorld($reloaded);
        $game->world->queueEvent(EventFactory::createNightfallRefreshEvent(1));
        $game->world->runEvents(true);

        $after = $game->getCardObjectFromDb($shotgun->Id);
        Assert::false($after->getActions()[0]->Used, 'Nightfall clears Used');
        Assert::true($after->getActions()[0]->getPropertyArray($game)['available'], 'hover available after Nightfall');
    }

    public function testTwoShotgunsInPosseResolveChosenCopy(): void
    {
        $game = $this->game();
        $host1 = $this->putDude($game, '24077', 1, 'Town Square');
        $host2 = $this->putDude($game, '24085', 1, 'Town Square');
        $low = $this->putDude($game, '24078', 2, 'Town Square');
        $spare = $this->putDude($game, '24026', 2, 'Town Square');

        $gun1 = $this->attachShotgun($game, $host1);
        $gun2 = $this->attachShotgun($game, $host2);
        $this->setPosses($game, [$host1->Id, $host2->Id], [$low->Id, $spare->Id]);

        $action2 = $this->actionOf($gun2);
        $game->globals->set(Game::CHOSEN_ACTION, $action2->Id);
        (new State_shootout24151($game))->actConfirm24151($low->Id);

        $reloaded1 = $game->getCardObjectFromDb($gun1->Id);
        $reloaded2 = $game->getCardObjectFromDb($gun2->Id);
        Assert::false($reloaded1->Booted, 'first Shotgun untouched');
        Assert::true($reloaded2->Booted, 'second (chosen) Shotgun booted');
        Assert::true($reloaded2->getActions()[0]->Used, 'second (chosen) Shotgun Used');
    }

    public function testRejectsInvalidTargets(): void
    {
        $game = $this->game();
        $host = $this->putDude($game, '24077', 1, 'Town Square');
        $low = $this->putDude($game, '24078', 2, 'Town Square');
        $high = $this->putDude($game, '24095', 2, 'Town Square');
        $bystander = $this->putDude($game, '24026', 2, 'Home-2');
        $shotgun = $this->attachShotgun($game, $host);
        $this->setPosses($game, [$host->Id], [$low->Id, $high->Id]);

        $game->globals->set(Game::CHOSEN_ACTION, $this->actionOf($shotgun)->Id);
        $state = new State_shootout24151($game);

        Assert::throws(
            static fn() => $state->actConfirm24151($host->Id),
            'Choose an opposing dude with lower value than this dude\'s bullet rating',
            'rejects own dude'
        );
        Assert::throws(
            static fn() => $state->actConfirm24151($high->Id),
            'Choose an opposing dude with lower value than this dude\'s bullet rating',
            'rejects higher-value opposing dude'
        );
        Assert::throws(
            static fn() => $state->actConfirm24151($bystander->Id),
            'Choose an opposing dude with lower value than this dude\'s bullet rating',
            'rejects out-of-posse dude'
        );
        Assert::same([], $game->gamestate->transitions, 'failed confirm does not advance');
        $reloaded = $game->getCardObjectFromDb($shotgun->Id);
        Assert::false($reloaded->Booted, 'failed confirm does not boot Shotgun');
    }

    public function testActShootoutPlayChosenEntersShootout24151(): void
    {
        $game = $this->game();
        $host = $this->putDude($game, '24077', 1, 'Town Square');
        $low = $this->putDude($game, '24078', 2, 'Town Square');
        $shotgun = $this->attachShotgun($game, $host);
        $this->setPosses($game, [$host->Id], [$low->Id]);

        $action = $this->actionOf($shotgun);
        $game->actShootoutPlayChosen($action->Id);

        Assert::same(['24151'], $game->gamestate->transitions, 'transition');
        Assert::same($action->Id, (string) $game->globals->get(Game::CHOSEN_ACTION, ''), 'chosen');
    }

    public function testStateIdIsUnique(): void
    {
        Assert::same(4024151, States::SHOOTOUT_24151, 'select id');
        Assert::true(States::SHOOTOUT_24151 !== States::SHOOTOUT_PLAYS, 'not hub');
        Assert::true(States::SHOOTOUT_24151 !== States::SHOOTOUT_24153, 'not Faithful Hound');
    }
}
