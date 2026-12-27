<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Dt2;

use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States\dt2\State_shootout24149;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\Goods;
use Bga\Games\doomtown\cards\dt2\_24149;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;

class _24149_Test extends TestCase
{
    public function name(): string
    {
        return 'DT2 _24149 Bowie Knife';
    }

    public function tests(): array
    {
        return [
            'metadata and printed combat stats' => fn() => $this->testMetadata(),
            'attached knife makes a Draw dude a Stud with +1 outside a shootout' => fn() => $this->testNoonAttachStudAndBullets(),
            'opposing unbooted non-Melee Weapon shuts off Stud and bullets' => fn() => $this->testOpposingGunShutoff(),
            'booted opposing gun, opposing Melee Weapon, and shootout end do not shut off' => fn() => $this->testShutoffExceptionsAndShootoutEnd(),
            'boot of opposing gun restores knife via EventCardBooted' => fn() => $this->testBootOpposingGunRestoresKnife(),
            'availability: hand only, posse hosts, cost, Weapon limit, Noon hidden' => fn() => $this->testAvailabilityGates(),
            'shootout play pays cost and attaches even to a booted dude' => fn() => $this->testShootoutAttachToBootedHost(),
            'two copies resolve the exact CHOSEN_ACTION' => fn() => $this->testTwoCopiesResolveExactChosenAction(),
            'rejects a dude who already has a Weapon' => fn() => $this->testRejectsDudeWithWeapon(),
        ];
    }

    private function makeGame(): FrameworkActionsGame
    {
        $game = new FrameworkActionsGame();
        $game->seedPlayers([
            1 => ['player_name' => 'Leader', 'player_color' => 'aa0000'],
            2 => ['player_name' => 'Mark', 'player_color' => '0000aa'],
        ]);
        $game->activePlayerId = 1;
        $game->currentPlayerId = 1;
        $game->players[1]['player_stash'] = 5;
        $game->players[2]['player_stash'] = 5;
        $game->globals->set(Game::DEALER, 1);
        $game->globals->set(Game::PHASE, Game::PHASE_HIGH_NOON);
        $game->globals->set(Game::CHOSEN_ACTION, '');

        return $game;
    }

    private function startShootout(FrameworkActionsGame $game, array $leaderIds, array $markIds): void
    {
        $game->globals->set(Game::SHOOTOUT_ACTIVE, 1);
        $game->globals->set(Game::SHOOTOUT_LEADER_PLAYER_ID, 1);
        $game->globals->set(Game::SHOOTOUT_MARK_PLAYER_ID, 2);
        $game->globals->set(Game::SHOOTOUT_LOCATION, Game::LOCATION_TOWN_SQUARE);
        $game->globals->set(Game::SHOOTOUT_LEADER_POSSE, json_encode($leaderIds));
        $game->globals->set(Game::SHOOTOUT_MARK_POSSE, json_encode($markIds));
        $game->globals->set(Game::SHOOTOUT_PASS_COUNT, 0);
    }

    private function addDude(FrameworkActionsGame $game, string $code, int $playerId): Dude
    {
        $dude = $game->createCardInLocation($code, Game::LOCATION_TOWN_SQUARE, $playerId, $playerId);
        Assert::true($dude instanceof Dude, 'dude');
        /** @var Dude $dude */
        $dude->Booted = false;
        $dude->ControllerId = $playerId;
        $game->updateCardObjectInDb($dude);

        return $dude;
    }

    private function attachGoods(FrameworkActionsGame $game, string $code, Dude $host): Goods
    {
        $goods = $game->createCardInLocation(
            $code,
            $game->getDudeAttachmentLocationName($host->Id),
            (int) $host->ControllerId,
            (int) $host->ControllerId
        );
        Assert::true($goods instanceof Goods, 'goods');
        /** @var Goods $goods */
        $game->world->addCardToWorld($goods);
        $game->refreshDudeAttachmentBonuses($host, $goods->Id);

        return $goods;
    }

    public function testMetadata(): void
    {
        $knife = new _24149();
        Assert::same('24149', $knife->Code, 'Code');
        Assert::same('Bowie Knife', $knife->Title, 'Title');
        Assert::same(1, $knife->Cost, 'Cost');
        Assert::same('Hearts', $knife->Suit, 'Suit');
        Assert::same(3, $knife->Rank, 'Rank');
        Assert::same('Hearts3', $knife->Value, 'Value');
        Assert::same(1, $knife->Bullets, 'Bullets');
        Assert::same(null, $knife->Influence, 'Influence');
        Assert::same(null, $knife->Control, 'Control');
        Assert::same('Bonus', $knife->Shooter, 'printed Bonus bullet');
        Assert::true($knife->hasKeyword('Melee'), 'Melee');
        Assert::true($knife->hasKeyword('Weapon'), 'Weapon');
        Assert::count(1, $knife->getActions(), 'hand shootout play');
        Assert::true($knife->canBeTraded(), 'tradable');
    }

    public function testNoonAttachStudAndBullets(): void
    {
        $game = $this->makeGame();
        $dude = $this->addDude($game, '24078', 1);
        Assert::same('Draw', $dude->Shooter, 'printed Draw');
        $printed = $dude->Bullets;
        $this->attachGoods($game, '24149', $dude);

        $fresh = $game->getCardObjectFromDb($dude->Id);
        Assert::true($fresh instanceof Dude, 'reloaded');
        Assert::same($printed + 1, $fresh->ModifiedBullets, '+1 bullets');
        Assert::same('Stud', $fresh->getPropertyArray($game)['shooter'], 'board Stud');
        Assert::same('Stud', $game->getEffectiveBulletType($fresh), 'shootout type Stud');
    }

    public function testOpposingGunShutoff(): void
    {
        $game = $this->makeGame();
        $host = $this->addDude($game, '24078', 1);
        $enemy = $this->addDude($game, '24041', 2);
        $this->attachGoods($game, '24149', $host);
        $this->attachGoods($game, '24151', $enemy);
        $this->startShootout($game, [$host->Id], [$enemy->Id]);
        $game->refreshConditionalGoodsAttachmentBonuses();

        $fresh = $game->getCardObjectFromDb($host->Id);
        Assert::true($fresh instanceof Dude, 'reloaded');
        Assert::same($host->Bullets, $fresh->ModifiedBullets, 'no knife bullet bonus');
        Assert::same('Draw', $fresh->getPropertyArray($game)['shooter'], 'knife does not make Stud');
    }

    public function testShutoffExceptionsAndShootoutEnd(): void
    {
        $game = $this->makeGame();
        $host = $this->addDude($game, '24078', 1);
        $enemy = $this->addDude($game, '24041', 2);
        $this->attachGoods($game, '24149', $host);
        $gun = $this->attachGoods($game, '24151', $enemy);
        $gun->Booted = true;
        $game->updateCardObjectInDb($gun);
        $this->startShootout($game, [$host->Id], [$enemy->Id]);
        $game->refreshConditionalGoodsAttachmentBonuses();

        $fresh = $game->getCardObjectFromDb($host->Id);
        Assert::true($fresh instanceof Dude, 'booted gun host');
        Assert::same($host->Bullets + 1, $fresh->ModifiedBullets, 'booted gun does not shut off');
        Assert::same('Stud', $fresh->getPropertyArray($game)['shooter'], 'still Stud vs booted gun');

        $game->moveCard($gun->Id, $game->getPlayerDiscardName(2), 0, $gun);
        $this->attachGoods($game, '24149', $enemy);
        $game->refreshConditionalGoodsAttachmentBonuses();
        $fresh = $game->getCardObjectFromDb($host->Id);
        Assert::true($fresh instanceof Dude, 'melee host');
        Assert::same($host->Bullets + 1, $fresh->ModifiedBullets, 'opposing Melee Weapon does not shut off');

        $game->clearShootoutState();
        $fresh = $game->getCardObjectFromDb($host->Id);
        Assert::true($fresh instanceof Dude, 'after end');
        Assert::same('Stud', $fresh->getPropertyArray($game)['shooter'], 'Stud after shootout end');
    }

    public function testBootOpposingGunRestoresKnife(): void
    {
        $game = $this->makeGame();
        $host = $this->addDude($game, '24078', 1);
        $enemy = $this->addDude($game, '24041', 2);
        $this->attachGoods($game, '24149', $host);
        $gun = $this->attachGoods($game, '24151', $enemy);
        $this->startShootout($game, [$host->Id], [$enemy->Id]);
        $game->refreshConditionalGoodsAttachmentBonuses();

        $fresh = $game->getCardObjectFromDb($host->Id);
        Assert::same($host->Bullets, $fresh->ModifiedBullets, 'shut off before boot');

        $game->world->buildWorld();
        $game->world->addCardToWorld($gun);
        $game->world->queueEvent(EventFactory::createCardBootedEvent(2, $gun->Id));
        $game->world->runEvents(true);

        $fresh = $game->getCardObjectFromDb($host->Id);
        Assert::true($fresh instanceof Dude, 'after boot');
        Assert::same($host->Bullets + 1, $fresh->ModifiedBullets, 'bonus restored');
        Assert::same('Stud', $fresh->getPropertyArray($game)['shooter'], 'Stud restored');
    }

    public function testAvailabilityGates(): void
    {
        $game = $this->makeGame();
        $host = $this->addDude($game, '24078', 1);
        $enemy = $this->addDude($game, '24041', 2);
        $knife = $game->createCardInLocation('24149', $game->getPlayerHandName(1), 1, 1);
        Assert::true($knife instanceof _24149, 'knife in hand');
        /** @var _24149 $knife */
        $action = $knife->getActions()[0];

        Assert::false($action->isAvailableToPlayer(1, $game), 'unavailable outside shootout');

        $this->startShootout($game, [$host->Id], [$enemy->Id]);
        Assert::true($action->isAvailableToPlayer(1, $game), 'available from hand in shootout');
        Assert::false($action->isAvailableToPlayer(2, $game), 'opponent cannot play it');

        $noon = $game->getAvailableNoonActionsForPlayer(1);
        foreach ($noon as $entry) {
            Assert::false(
                $entry['action'] instanceof \Bga\Games\doomtown\cards\dt2\actions\Action_24149,
                'Noon Actin does not list the shootout attach'
            );
        }

        $host->Booted = true;
        $game->updateCardObjectInDb($host);
        Assert::true($action->isAvailableToPlayer(1, $game), 'booted posse dude is still a legal host');

        $game->players[1]['player_stash'] = 0;
        Assert::false($action->isAvailableToPlayer(1, $game), 'unaffordable');
        $game->players[1]['player_stash'] = 5;

        $this->attachGoods($game, '24151', $host);
        Assert::false($action->isAvailableToPlayer(1, $game), 'host already has a Weapon');

        $attached = $this->attachGoods($game, '24149', $enemy);
        Assert::false($attached->getActions()[0]->isAvailableToPlayer(2, $game), 'in-play knife cannot be played from hand');
        Assert::same([], $attached->getActionsArray($game), 'in-play hover hides the hand play');
    }

    public function testShootoutAttachToBootedHost(): void
    {
        $game = $this->makeGame();
        $host = $this->addDude($game, '24078', 1);
        $enemy = $this->addDude($game, '24041', 2);
        $host->Booted = true;
        $game->updateCardObjectInDb($host);
        $knife = $game->createCardInLocation('24149', $game->getPlayerHandName(1), 1, 1);
        Assert::true($knife instanceof _24149, 'knife');
        /** @var _24149 $knife */
        $this->startShootout($game, [$host->Id], [$enemy->Id]);

        $action = $knife->getActions()[0];
        $game->transitionToChosenShootoutAction($action);
        Assert::same(['24149'], $game->gamestate->transitions, 'routes to 24149');

        $game->globals->set(Game::CHOSEN_ACTION, $action->Id);
        $state = new State_shootout24149($game);
        $args = $state->getArgs();
        Assert::same([$host->Id], $args['dudeIds'], 'booted host listed');

        $stashBefore = (int) $game->players[1]['player_stash'];
        $state->actSelect24149($host->Id);

        $freshKnife = $game->getCardObjectFromDb($knife->Id);
        $freshHost = $game->getCardObjectFromDb($host->Id);
        Assert::true($freshKnife instanceof _24149, 'knife attached');
        Assert::same($game->getDudeAttachmentLocationName($host->Id), $freshKnife->Location, 'on dude');
        Assert::false($freshKnife->Booted, 'knife enters unbooted');
        Assert::true($freshHost instanceof Dude && $freshHost->Booted, 'host stays booted');
        Assert::same($stashBefore - 1, (int) $game->players[1]['player_stash'], 'paid 1 GR');
        Assert::same($host->Bullets + 1, $freshHost->ModifiedBullets, '+1 after attach');
        Assert::same('Stud', $freshHost->getPropertyArray($game)['shooter'], 'Stud after attach');

        $attachNotifs = array_values(array_filter(
            $game->notify->messages,
            static fn($m) => ($m['type'] ?? '') === 'attachGoods'
        ));
        Assert::true($attachNotifs !== [], 'attachGoods notify');
    }

    public function testTwoCopiesResolveExactChosenAction(): void
    {
        $game = $this->makeGame();
        $host = $this->addDude($game, '24078', 1);
        $enemy = $this->addDude($game, '24041', 2);
        $first = $game->createCardInLocation('24149', $game->getPlayerHandName(1), 1, 1);
        $second = $game->createCardInLocation('24149', $game->getPlayerHandName(1), 1, 1);
        Assert::true($first instanceof _24149 && $second instanceof _24149, 'two knives');
        $this->startShootout($game, [$host->Id], [$enemy->Id]);

        $game->globals->set(Game::CHOSEN_ACTION, $second->getActions()[0]->Id);
        $state = new State_shootout24149($game);
        $state->actSelect24149($host->Id);

        $freshFirst = $game->getCardObjectFromDb($first->Id);
        $freshSecond = $game->getCardObjectFromDb($second->Id);
        Assert::same($game->getPlayerHandName(1), $freshFirst->Location, 'first copy stays in hand');
        Assert::same($game->getDudeAttachmentLocationName($host->Id), $freshSecond->Location, 'chosen copy attaches');
    }

    public function testRejectsDudeWithWeapon(): void
    {
        $game = $this->makeGame();
        $host = $this->addDude($game, '24078', 1);
        $enemy = $this->addDude($game, '24041', 2);
        $this->attachGoods($game, '24151', $host);
        $knife = $game->createCardInLocation('24149', $game->getPlayerHandName(1), 1, 1);
        Assert::true($knife instanceof _24149, 'knife');
        $this->startShootout($game, [$host->Id], [$enemy->Id]);
        $game->globals->set(Game::CHOSEN_ACTION, $knife->getActions()[0]->Id);

        $state = new State_shootout24149($game);
        Assert::throws(
            fn() => $state->actSelect24149($host->Id),
            'not available',
            'cannot attach onto a dude who already has a Weapon'
        );
    }
}
