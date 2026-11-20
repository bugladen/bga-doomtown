<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Framework;

use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\Goods;

/**
 * DT2e 4.2 Buy a Goods — High Noon play from hand onto an eligible Dude.
 */
class BuyGoods_Test extends TestCase
{
    public function name(): string
    {
        return 'Buy a Goods (High Noon 4.2)';
    }

    private function highNoonGame(): FrameworkActionsGame
    {
        $game = new FrameworkActionsGame();
        $game->seedPlayers([
            1 => ['player_name' => 'Alice', 'player_color' => 'aa0000'],
            2 => ['player_name' => 'Bob', 'player_color' => '0000aa'],
        ]);
        $game->globals->set(Game::DEALER, 1);
        $game->globals->set(Game::PHASE, Game::PHASE_HIGH_NOON);
        $game->globals->set(Game::PASS_COUNT, 0);
        $game->globals->set(Game::BUY_GOODS_CARD_ID, 0);
        $game->activePlayerId = 1;
        $game->currentPlayerId = 1;
        $game->gamestate->transitions = [];
        $game->notify->messages = [];

        return $game;
    }

    private function putDudeAtHome(FrameworkActionsGame $game, int $playerId, string $code = '24070'): Dude
    {
        $dude = $game->createCardInLocation($code, $game->getPlayerHomeName($playerId), $playerId, $playerId);
        Assert::true($dude instanceof Dude, 'dude seeded');
        $dude->Booted = false;
        $game->updateCardObjectInDb($dude);

        return $dude;
    }

    private function putGoodsInHand(FrameworkActionsGame $game, int $playerId, string $code = '24143'): Goods
    {
        $goods = $game->createCardInLocation($code, $game->getPlayerHandName($playerId), $playerId, $playerId);
        Assert::true($goods instanceof Goods, 'goods seeded');

        return $goods;
    }

    public function tests(): array
    {
        return [
            'actBuyGoods enters select-goods when affordable goods and attachable Dude exist' => function () {
                $game = $this->highNoonGame();
                $goods = $this->putGoodsInHand($game, 1);
                $this->putDudeAtHome($game, 1);
                $game->players[1]['player_stash'] = (int) ($goods->Cost ?? 0);

                $game->actBuyGoods();

                Assert::same(['buyGoods'], $game->gamestate->transitions, 'to choose goods');
            },

            'actBuyGoods rejects when no affordable goods in hand' => function () {
                $game = $this->highNoonGame();
                $this->putDudeAtHome($game, 1);
                $game->players[1]['player_stash'] = 99;
                Assert::throws(
                    fn() => $game->actBuyGoods(),
                    'no goods',
                    'empty hand'
                );

                $goods = $this->putGoodsInHand($game, 1);
                $game->players[1]['player_stash'] = 0;
                Assert::throws(
                    fn() => $game->actBuyGoods(),
                    'no goods',
                    'broke'
                );
                unset($goods);
            },

            'actBuyGoods rejects when no unbooted Dude at a controlled location' => function () {
                $game = $this->highNoonGame();
                $goods = $this->putGoodsInHand($game, 1);
                $game->players[1]['player_stash'] = (int) ($goods->Cost ?? 0);
                Assert::throws(
                    fn() => $game->actBuyGoods(),
                    'unbooted Dude',
                    'no dudes'
                );

                $dude = $this->putDudeAtHome($game, 1);
                $dude->Booted = true;
                $game->updateCardObjectInDb($dude);
                Assert::throws(
                    fn() => $game->actBuyGoods(),
                    'unbooted Dude',
                    'all booted'
                );
            },

            'actBuyGoods rejects Gadget-only hand' => function () {
                $game = $this->highNoonGame();
                $this->putDudeAtHome($game, 1);
                // 24152 Disingenuine Currency Press — Gadget 5
                $gadget = $this->putGoodsInHand($game, 1, '24152');
                $game->players[1]['player_stash'] = 99;
                Assert::true($gadget->hasKeyword('Gadget'), 'gadget');
                Assert::throws(
                    fn() => $game->actBuyGoods(),
                    'no goods',
                    'gadget not buyable'
                );
            },

            'actSelectBuyGoods stages goods and enters select-dude' => function () {
                $game = $this->highNoonGame();
                $goods = $this->putGoodsInHand($game, 1);
                $this->putDudeAtHome($game, 1);
                $game->players[1]['player_stash'] = (int) ($goods->Cost ?? 0);

                $game->actSelectBuyGoods($goods->Id);

                Assert::same($goods->Id, (int) $game->globals->get(Game::BUY_GOODS_CARD_ID, 0), 'staged');
                Assert::same(['selectDude'], $game->gamestate->transitions, 'to choose dude');
            },

            'actSelectBuyGoods rejects unaffordable goods' => function () {
                $game = $this->highNoonGame();
                $goods = $this->putGoodsInHand($game, 1);
                $this->putDudeAtHome($game, 1);
                $game->players[1]['player_stash'] = 0;

                Assert::throws(
                    fn() => $game->actSelectBuyGoods($goods->Id),
                    'Ghost Rock',
                    'cannot afford'
                );
            },

            'actAttachBuyGoods pays Ghost Rock and attaches under Dude' => function () {
                $game = $this->highNoonGame();
                $goods = $this->putGoodsInHand($game, 1, '24149');
                $dude = $this->putDudeAtHome($game, 1);
                $cost = (int) ($goods->Cost ?? 0);
                Assert::true($cost > 0, 'has cost');
                $game->players[1]['player_stash'] = $cost + 4;
                $game->globals->set(Game::BUY_GOODS_CARD_ID, $goods->Id);
                $handBefore = $game->getPlayerHandName(1);

                $game->actAttachBuyGoods($dude->Id);

                $placed = $game->getCardObjectFromDb($goods->Id);
                Assert::same($game->getDudeAttachmentLocationName($dude->Id), $placed->Location, 'on dude');
                Assert::true($placed->Location !== $handBefore, 'left hand');
                Assert::same(1, $placed->OwnerId, 'owner');
                Assert::same(1, $placed->ControllerId, 'controller');
                Assert::false($placed->Booted, 'unbooted');
                Assert::same($cost + 4 - $cost, (int) $game->players[1]['player_stash'], 'paid');
                Assert::same(0, (int) $game->globals->get(Game::PASS_COUNT, 0), 'pass reset');
                Assert::same(0, (int) $game->globals->get(Game::BUY_GOODS_CARD_ID, 0), 'cleared');
                Assert::same(['next'], $game->gamestate->transitions, 'next player');

                $updatedDude = $game->getCardObjectFromDb($dude->Id);
                Assert::true($updatedDude instanceof Dude, 'dude reloaded');
                Assert::same(
                    $dude->Bullets + (int) $goods->Bullets,
                    $updatedDude->ModifiedBullets,
                    'bowie knife bullet bonus'
                );

                $attachNotifs = array_values(array_filter(
                    $game->notify->messages,
                    static fn($m) => ($m['type'] ?? '') === 'attachGoods'
                ));
                Assert::true($attachNotifs !== [], 'attachGoods notify');
                $notifArgs = $attachNotifs[0]['args'] ?? [];
                Assert::true(isset($notifArgs['dude']['modifiedBullets']), 'dude stats in notify');
                Assert::same(
                    $updatedDude->ModifiedBullets,
                    (int) $notifArgs['dude']['modifiedBullets'],
                    'notify modifiedBullets'
                );
                Assert::true(isset($notifArgs['influence']), 'influence panel total');
                Assert::true(isset($notifArgs['control']), 'control panel total');
            },

            'actAttachBuyGoods applies influence bonus from Fancy New Hat' => function () {
                $game = $this->highNoonGame();
                $goods = $this->putGoodsInHand($game, 1, '24179');
                $dude = $this->putDudeAtHome($game, 1);
                $game->players[1]['player_stash'] = (int) ($goods->Cost ?? 0);
                $game->globals->set(Game::BUY_GOODS_CARD_ID, $goods->Id);

                $game->actAttachBuyGoods($dude->Id);

                $updatedDude = $game->getCardObjectFromDb($dude->Id);
                Assert::true($updatedDude instanceof Dude, 'dude reloaded');
                Assert::same(
                    $dude->Influence + 1,
                    $updatedDude->ModifiedInfluence,
                    'hat influence bonus'
                );
                Assert::same($dude->Bullets, $updatedDude->ModifiedBullets, 'bullets unchanged');
            },

            'actAttachBuyGoods rejects Dude at Town Square' => function () {
                $game = $this->highNoonGame();
                $goods = $this->putGoodsInHand($game, 1);
                $dude = $game->createCardInLocation(
                    '24070',
                    Game::LOCATION_TOWN_SQUARE,
                    1,
                    1
                );
                Assert::true($dude instanceof Dude, 'dude at TS');
                $dude->Booted = false;
                $game->updateCardObjectInDb($dude);
                $game->players[1]['player_stash'] = 99;
                $game->globals->set(Game::BUY_GOODS_CARD_ID, $goods->Id);

                Assert::throws(
                    fn() => $game->actAttachBuyGoods($dude->Id),
                    'location you control',
                    'town square never controlled'
                );
            },

            'actAttachBuyGoods rejects booted Dude' => function () {
                $game = $this->highNoonGame();
                $goods = $this->putGoodsInHand($game, 1);
                $dude = $this->putDudeAtHome($game, 1);
                $dude->Booted = true;
                $game->updateCardObjectInDb($dude);
                $game->players[1]['player_stash'] = 99;
                $game->globals->set(Game::BUY_GOODS_CARD_ID, $goods->Id);

                Assert::throws(
                    fn() => $game->actAttachBuyGoods($dude->Id),
                    'booted',
                    'booted dude'
                );
            },

            'argHighNoon exposes canBuyGoods and buyable ids' => function () {
                $game = $this->highNoonGame();
                $args = $game->argHighNoon();
                Assert::false($args['canBuyGoods'], 'no goods yet');

                $goods = $this->putGoodsInHand($game, 1);
                $this->putDudeAtHome($game, 1);
                $game->players[1]['player_stash'] = (int) ($goods->Cost ?? 0);
                $args = $game->argHighNoon();
                Assert::true($args['canBuyGoods'], 'ready');
                Assert::true(
                    in_array($goods->Id, $args['_private'][1]['buyableGoodsIds'], true),
                    'listed'
                );
            },

            'argHighNoon canBuyGoods false when only Dude is booted' => function () {
                $game = $this->highNoonGame();
                $goods = $this->putGoodsInHand($game, 1);
                $dude = $this->putDudeAtHome($game, 1);
                $dude->Booted = true;
                $game->updateCardObjectInDb($dude);
                $game->players[1]['player_stash'] = 99;
                $args = $game->argHighNoon();
                Assert::false($args['canBuyGoods'], 'no attachable dude');
            },

            'argHighNoonBuyGoodsSelectDude lists attachable ids' => function () {
                $game = $this->highNoonGame();
                $goods = $this->putGoodsInHand($game, 1);
                $dude = $this->putDudeAtHome($game, 1);
                $game->players[1]['player_stash'] = 99;
                $game->globals->set(Game::BUY_GOODS_CARD_ID, $goods->Id);

                $args = $game->argHighNoonBuyGoodsSelectDude();
                Assert::same($goods->Id, $args['goodsId'], 'goods id');
                Assert::true($args['goods'] !== null, 'goods props');
                Assert::same([$dude->Id], $args['attachableDudeIds'], 'attachable');
            },

            'playerControlsLocation: home yes, town square no, opponent home no' => function () {
                $game = $this->highNoonGame();
                Assert::true(
                    $game->playerControlsLocation(1, $game->getPlayerHomeName(1)),
                    'own home'
                );
                Assert::false(
                    $game->playerControlsLocation(1, Game::LOCATION_TOWN_SQUARE),
                    'town square'
                );
                Assert::false(
                    $game->playerControlsLocation(1, $game->getPlayerHomeName(2)),
                    'opponent home'
                );
            },

            'canBuyGoods false for Gadgets' => function () {
                $game = $this->highNoonGame();
                $gadget = $this->putGoodsInHand($game, 1, '24152');
                Assert::false($game->canBuyGoods($gadget, 1, 99), 'gadget');
            },
        ];
    }
}
