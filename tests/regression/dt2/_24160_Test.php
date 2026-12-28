<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Dt2;

use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\States\dt2\State_shootout24160;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\Goods;
use Bga\Games\doomtown\cards\dt2\_24160;
use Bga\Games\doomtown\cards\dt2\actions\Action_24160;
use Bga\Games\doomtown\world\events\EventCardBulletTypeChanged;

/**
 * Winchester Model 1873 (_24160) Shootout, Boot:
 * Boot this dude to give them +1 bullets and make them a stud.
 */
class _24160_Test extends TestCase
{
    public function name(): string
    {
        return '_24160 Winchester Model 1873';
    }

    public function tests(): array
    {
        return [
            'metadata and Weapon keyword' => fn() => $this->testMetadataAndWeaponKeyword(),
            'availability gates' => fn() => $this->testAvailabilityGates(),
            'confirm boots both, +1 bullets, Stud, Used' => fn() => $this->testConfirmBootsBothGivesBulletsAndStud(),
            'already Stud host still gains +1' => fn() => $this->testAlreadyStudHostStillGainsBullets(),
            'booted host confirm is rejected' => fn() => $this->testBootedHostConfirmIsRejected(),
            'shootout end clears bonus and Stud; Used remains' => fn() => $this->testShootoutEndClearsBonusAndStudUsedRemains(),
            'Nightfall refreshes Used flag' => fn() => $this->testNightfallRefreshesUsedFlag(),
            'two Winchesters in posse resolve chosen copy' => fn() => $this->testTwoWinchestersInPosseResolveChosenCopy(),
            'actShootoutPlayChosen enters shootout24160' => fn() => $this->testActShootoutPlayChosenEntersShootout24160(),
            'SHOOTOUT_24160 state id is unique' => fn() => $this->testStateIdIsUnique(),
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
        $game->eventHistory = [];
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

    private function attachWinchester(FrameworkActionsGame $game, Dude $host): _24160
    {
        $goods = $this->attachGoods($game, '24160', $host);
        Assert::instanceOf(_24160::class, $goods, 'Winchester');

        return $goods;
    }

    private function setPosses(FrameworkActionsGame $game, array $leaderIds, array $markIds): void
    {
        $game->globals->set(Game::SHOOTOUT_LEADER_POSSE, json_encode($leaderIds));
        $game->globals->set(Game::SHOOTOUT_MARK_POSSE, json_encode($markIds));
    }

    private function actionOf(_24160 $winchester): Action_24160
    {
        $action = $winchester->getActions()[0];
        Assert::instanceOf(Action_24160::class, $action, 'Action_24160');

        return $action;
    }

    public function testMetadataAndWeaponKeyword(): void
    {
        $winchester = new _24160();
        Assert::same('24160', $winchester->Code, 'code');
        Assert::same(6, $winchester->Rank, 'rank');
        Assert::same(1, $winchester->Cost, 'cost');
        Assert::same(1, $winchester->Bullets, 'bullets');
        Assert::same('Bonus', $winchester->Shooter, 'shooter');
        Assert::true($winchester->hasKeyword('Weapon'), 'Winchester has Weapon keyword');
        Assert::count(1, $winchester->getActions(), 'Winchester has one Action');
        Assert::instanceOf(Action_24160::class, $winchester->getActions()[0], 'Action_24160');
        Assert::true($winchester->getActions()[0]->isShootoutAction(), 'Action_24160 is a Shootout action');
    }

    public function testAvailabilityGates(): void
    {
        $game = $this->game();
        $host = $this->putDude($game, '24078', 1, 'Town Square');
        $opposing = $this->putDude($game, '24077', 2, 'Town Square');
        $winchester = $this->attachWinchester($game, $host);

        $reloadedHost = $game->getCardObjectFromDb($host->Id);
        Assert::same((int) $host->Bullets + 1, (int) $reloadedHost->ModifiedBullets, 'Winchester grants +1 bullet');

        $action = $this->actionOf($winchester);

        $this->setPosses($game, [], [$opposing->Id]);
        Assert::false($action->isAvailableToPlayer(1, $game), 'unavailable when host not in posse');

        $this->setPosses($game, [$host->Id], [$opposing->Id]);
        Assert::true($action->isAvailableToPlayer(1, $game), 'available when unbooted host is in posse');

        $found = $game->getAvailableShootoutActionsForPlayer(1);
        Assert::same(1, count($found), 'shootout scanner finds Winchester');
        Assert::instanceOf(Action_24160::class, $found[0]['action'], 'scanner action type');
        $noonActions = $game->getAvailableNoonActionsForPlayer(1);
        $noonWinchester = array_filter(
            $noonActions,
            static fn(array $entry): bool => ($entry['action'] ?? null) instanceof Action_24160
        );
        Assert::same([], array_values($noonWinchester), 'Noon Actin does not list Shootout Winchester');

        $host->Booted = true;
        $game->updateCardObjectInDb($host);
        Assert::false($action->isAvailableToPlayer(1, $game), 'unavailable when host is booted');
        $host->Booted = false;
        $game->updateCardObjectInDb($host);

        $winchester->Booted = true;
        $game->updateCardObjectInDb($winchester);
        Assert::false($action->isAvailableToPlayer(1, $game), 'unavailable when Winchester is booted');
        $winchester->Booted = false;
        $game->updateCardObjectInDb($winchester);

        $handWinchester = $game->createCardInLocation('24160', 'Hand-1', 1, 1);
        Assert::instanceOf(_24160::class, $handWinchester, 'hand Winchester');
        Assert::false($this->actionOf($handWinchester)->isAvailableToPlayer(1, $game), 'hand copy is unavailable');
    }

    public function testConfirmBootsBothGivesBulletsAndStud(): void
    {
        $game = $this->game();
        $host = $this->putDude($game, '24078', 1, 'Town Square');
        $opposing = $this->putDude($game, '24077', 2, 'Town Square');
        $winchester = $this->attachWinchester($game, $host);
        $this->setPosses($game, [$host->Id], [$opposing->Id]);

        $before = $game->getCardObjectFromDb($host->Id);
        Assert::same('Draw', $game->getEffectiveBulletType($before), 'printed Draw');
        $beforeBullets = (int) $before->ModifiedBullets;

        $action = $this->actionOf($winchester);
        $game->globals->set(Game::CHOSEN_ACTION, $action->Id);

        $state = new State_shootout24160($game);
        $args = $state->getArgs();
        Assert::same($winchester->Id, $args['goodsId'], 'args goodsId');
        Assert::same($host->Id, $args['hostDudeId'], 'args hostDudeId');

        $state->actConfirm24160();

        $reloadedWinchester = $game->getCardObjectFromDb($winchester->Id);
        Assert::true($reloadedWinchester->Booted, 'Winchester booted as cost');
        Assert::true($reloadedWinchester->getActions()[0]->Used, 'Action_24160 marked Used');
        Assert::false($reloadedWinchester->getActions()[0]->getPropertyArray($game)['available'], 'hover shows unavailable');

        $reloadedHost = $game->getCardObjectFromDb($host->Id);
        Assert::true($reloadedHost->Booted, 'host booted as cost');
        Assert::same(1, (int) $reloadedHost->ShootoutBullets, 'ShootoutBullets +1');
        Assert::same($beforeBullets + 1, (int) $reloadedHost->ModifiedBullets, 'ModifiedBullets +1');
        Assert::true($game->isDudeStudUntilShootoutEnd($host->Id), 'stud flag');
        Assert::same('Stud', $game->getEffectiveBulletType($reloadedHost), 'effective Stud');
        Assert::same('Draw', $game->getDudeAttachmentBulletType($reloadedHost), 'attachment type stays printed Draw');
        Assert::same('Stud', $reloadedHost->getPropertyArray($game)['shooter'], 'board seat shows current Stud');
        $typeNotifs = $game->notifsOfType('dudeBulletTypeChanged');
        Assert::count(1, $typeNotifs, 'board type notify');
        Assert::same('Stud', $typeNotifs[0]['args']['dude']['shooter'] ?? '', 'notify ships Stud');

        $overrides = $game->getShootoutPanelBulletTypeOverrides();
        Assert::same('Stud', $overrides[(string) $host->Id] ?? '', 'panel override Stud');

        $typeEvents = [];
        foreach ($game->eventHistory as $serialized) {
            $event = @unserialize($serialized);
            if ($event instanceof EventCardBulletTypeChanged && (int) $event->cardId === $host->Id) {
                $typeEvents[] = $event;
            }
        }
        Assert::count(1, $typeEvents, 'Winchester raises bullet-type event');
        Assert::same('Draw', $typeEvents[0]->previousBulletType, 'was Draw');
        Assert::same('Stud', $typeEvents[0]->bulletType, 'now Stud');
        Assert::true($typeEvents[0]->shootoutOnly, 'shootout only');
        Assert::same($winchester->Id, $typeEvents[0]->sourceId, 'Winchester is the source');

        $used = array_filter(
            $game->notifsOfType('actionUsed'),
            static fn(array $m): bool => ($m['args']['used'] ?? null) === true
        );
        Assert::count(1, $used, 'actionUsed notify');
        Assert::same(['next'], $game->gamestate->transitions, 'advances shootout plays');
    }

    public function testAlreadyStudHostStillGainsBullets(): void
    {
        $game = $this->game();
        $host = $this->putDude($game, '24077', 1, 'Town Square');
        $opposing = $this->putDude($game, '24078', 2, 'Town Square');
        $winchester = $this->attachWinchester($game, $host);
        $this->setPosses($game, [$host->Id], [$opposing->Id]);

        $before = $game->getCardObjectFromDb($host->Id);
        Assert::same('Stud', $game->getEffectiveBulletType($before), 'printed Stud');
        $beforeBullets = (int) $before->ModifiedBullets;
        Assert::true($this->actionOf($winchester)->isAvailableToPlayer(1, $game), 'already Stud still available');

        $game->globals->set(Game::CHOSEN_ACTION, $this->actionOf($winchester)->Id);
        (new State_shootout24160($game))->actConfirm24160();

        $reloadedHost = $game->getCardObjectFromDb($host->Id);
        Assert::same($beforeBullets + 1, (int) $reloadedHost->ModifiedBullets, 'already Stud still +1');
        Assert::same('Stud', $game->getEffectiveBulletType($reloadedHost), 'still Stud');

        $typeEvents = [];
        foreach ($game->eventHistory as $serialized) {
            $event = @unserialize($serialized);
            if ($event instanceof EventCardBulletTypeChanged && (int) $event->cardId === $host->Id) {
                $typeEvents[] = $event;
            }
        }
        Assert::same([], $typeEvents, 'already Stud host raises no type event');
    }

    public function testBootedHostConfirmIsRejected(): void
    {
        $game = $this->game();
        $host = $this->putDude($game, '24078', 1, 'Town Square');
        $opposing = $this->putDude($game, '24077', 2, 'Town Square');
        $winchester = $this->attachWinchester($game, $host);
        $this->setPosses($game, [$host->Id], [$opposing->Id]);

        $host->Booted = true;
        $game->updateCardObjectInDb($host);

        $game->globals->set(Game::CHOSEN_ACTION, $this->actionOf($winchester)->Id);
        Assert::throws(
            static fn() => (new State_shootout24160($game))->actConfirm24160(),
            'This dude is already booted',
            'booted host cannot pay Boot this dude'
        );
        Assert::same([], $game->gamestate->transitions, 'failed confirm does not advance');
        $reloaded = $game->getCardObjectFromDb($winchester->Id);
        Assert::false($reloaded->Booted, 'failed confirm does not boot Winchester');
    }

    public function testShootoutEndClearsBonusAndStudUsedRemains(): void
    {
        $game = $this->game();
        $host = $this->putDude($game, '24078', 1, 'Town Square');
        $opposing = $this->putDude($game, '24077', 2, 'Town Square');
        $winchester = $this->attachWinchester($game, $host);
        $this->setPosses($game, [$host->Id], [$opposing->Id]);

        $game->globals->set(Game::CHOSEN_ACTION, $this->actionOf($winchester)->Id);
        (new State_shootout24160($game))->actConfirm24160();

        $game->clearShootoutState();

        $afterHost = $game->getCardObjectFromDb($host->Id);
        Assert::same(0, (int) $afterHost->ShootoutBullets, 'bullet bonus cleared');
        Assert::false($game->isDudeStudUntilShootoutEnd($host->Id), 'stud cleared');
        Assert::same('Draw', $game->getEffectiveBulletType($afterHost), 'back to Draw');

        $afterWinchester = $game->getCardObjectFromDb($winchester->Id);
        Assert::true($afterWinchester->getActions()[0]->Used, 'Used remains until Nightfall');
    }

    public function testNightfallRefreshesUsedFlag(): void
    {
        $game = $this->game();
        $host = $this->putDude($game, '24078', 1, 'Town Square');
        $opposing = $this->putDude($game, '24077', 2, 'Town Square');
        $winchester = $this->attachWinchester($game, $host);
        $this->setPosses($game, [$host->Id], [$opposing->Id]);

        $game->globals->set(Game::CHOSEN_ACTION, $this->actionOf($winchester)->Id);
        (new State_shootout24160($game))->actConfirm24160();

        $reloaded = $game->getCardObjectFromDb($winchester->Id);
        Assert::true($reloaded->getActions()[0]->Used, 'Used before Nightfall');

        $game->world->buildWorld();
        $game->world->addCardToWorld($reloaded);
        $game->world->queueEvent(EventFactory::createNightfallRefreshEvent(1));
        $game->world->runEvents(true);

        $after = $game->getCardObjectFromDb($winchester->Id);
        Assert::false($after->getActions()[0]->Used, 'Nightfall clears Used');
        Assert::true($after->getActions()[0]->getPropertyArray($game)['available'], 'hover available after Nightfall');
    }

    public function testTwoWinchestersInPosseResolveChosenCopy(): void
    {
        $game = $this->game();
        $host1 = $this->putDude($game, '24078', 1, 'Town Square');
        $host2 = $this->putDude($game, '24085', 1, 'Town Square');
        $opposing = $this->putDude($game, '24077', 2, 'Town Square');

        $gun1 = $this->attachWinchester($game, $host1);
        $gun2 = $this->attachWinchester($game, $host2);
        $this->setPosses($game, [$host1->Id, $host2->Id], [$opposing->Id]);

        $action2 = $this->actionOf($gun2);
        $game->globals->set(Game::CHOSEN_ACTION, $action2->Id);
        (new State_shootout24160($game))->actConfirm24160();

        $reloaded1 = $game->getCardObjectFromDb($gun1->Id);
        $reloaded2 = $game->getCardObjectFromDb($gun2->Id);
        Assert::false($reloaded1->Booted, 'first Winchester untouched');
        Assert::true($reloaded2->Booted, 'second (chosen) Winchester booted');
        Assert::true($reloaded2->getActions()[0]->Used, 'second (chosen) Winchester Used');

        $reloadedHost1 = $game->getCardObjectFromDb($host1->Id);
        $reloadedHost2 = $game->getCardObjectFromDb($host2->Id);
        Assert::false($reloadedHost1->Booted, 'first host untouched');
        Assert::true($reloadedHost2->Booted, 'chosen copy boots its host');
    }

    public function testActShootoutPlayChosenEntersShootout24160(): void
    {
        $game = $this->game();
        $host = $this->putDude($game, '24078', 1, 'Town Square');
        $opposing = $this->putDude($game, '24077', 2, 'Town Square');
        $winchester = $this->attachWinchester($game, $host);
        $this->setPosses($game, [$host->Id], [$opposing->Id]);

        $action = $this->actionOf($winchester);
        $game->actShootoutPlayChosen($action->Id);

        Assert::same(['24160'], $game->gamestate->transitions, 'transition');
        Assert::same($action->Id, (string) $game->globals->get(Game::CHOSEN_ACTION, ''), 'chosen');
    }

    public function testStateIdIsUnique(): void
    {
        Assert::same(4024160, States::SHOOTOUT_24160, 'select id');
        Assert::true(States::SHOOTOUT_24160 !== States::SHOOTOUT_PLAYS, 'not hub');
        Assert::true(States::SHOOTOUT_24160 !== States::SHOOTOUT_24151, 'not Shotgun');
    }
}
