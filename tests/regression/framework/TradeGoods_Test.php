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
 * DT2e 4.3 Trade Goods — High Noon play between two Dudes at a controlled location.
 */
class TradeGoods_Test extends TestCase
{
    public function name(): string
    {
        return 'Trade Goods (High Noon 4.3)';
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
        $game->globals->set(Game::TRADE_DUDE_A_ID, 0);
        $game->globals->set(Game::TRADE_DUDE_B_ID, 0);
        $game->globals->set(Game::TRADED_GOODS_THIS_TURN, '[]');
        $game->activePlayerId = 1;
        $game->currentPlayerId = 1;
        $game->gamestate->transitions = [];
        $game->notify->messages = [];

        return $game;
    }

    private function putDudeAt(
        FrameworkActionsGame $game,
        int $playerId,
        string $location,
        string $code = '24070',
        bool $booted = false
    ): Dude {
        $dude = $game->createCardInLocation($code, $location, $playerId, $playerId);
        Assert::true($dude instanceof Dude, 'dude seeded');
        $dude->Booted = $booted;
        $game->updateCardObjectInDb($dude);

        return $dude;
    }

    private function attachGoods(
        FrameworkActionsGame $game,
        Dude $dude,
        int $playerId,
        string $code = '24143',
        bool $booted = false
    ): Goods {
        $goods = $game->createCardInLocation(
            $code,
            $game->getDudeAttachmentLocationName($dude->Id),
            $playerId,
            $playerId
        );
        Assert::true($goods instanceof Goods, 'goods seeded');
        $goods->Booted = $booted;
        $game->updateCardObjectInDb($goods);
        $game->refreshDudeAttachmentBonuses($dude);

        return $goods;
    }

    public function tests(): array
    {
        return [
            'actTradeGoods enters select-first when a legal pair exists' => function () {
                $game = $this->highNoonGame();
                $home = $game->getPlayerHomeName(1);
                $a = $this->putDudeAt($game, 1, $home);
                $b = $this->putDudeAt($game, 1, $home, '24071');
                $this->attachGoods($game, $a, 1);

                $game->actTradeGoods();

                Assert::same(['tradeGoods'], $game->gamestate->transitions, 'to first dude');
                unset($b);
            },

            'actTradeGoods rejects when only one Dude at a controlled location' => function () {
                $game = $this->highNoonGame();
                $home = $game->getPlayerHomeName(1);
                $dude = $this->putDudeAt($game, 1, $home);
                $this->attachGoods($game, $dude, 1);

                Assert::throws(
                    fn() => $game->actTradeGoods(),
                    'no Dudes that can trade',
                    'need two dudes'
                );
            },

            'actTradeGoods rejects when both Dudes are booted' => function () {
                $game = $this->highNoonGame();
                $home = $game->getPlayerHomeName(1);
                $a = $this->putDudeAt($game, 1, $home, '24070', true);
                $b = $this->putDudeAt($game, 1, $home, '24071', true);
                $this->attachGoods($game, $a, 1);

                Assert::throws(
                    fn() => $game->actTradeGoods(),
                    'no Dudes that can trade',
                    'no receiver'
                );
                unset($b);
            },

            'actTradeGoods rejects Town Square (never controlled)' => function () {
                $game = $this->highNoonGame();
                $a = $this->putDudeAt($game, 1, Game::LOCATION_TOWN_SQUARE);
                $b = $this->putDudeAt($game, 1, Game::LOCATION_TOWN_SQUARE, '24071');
                $this->attachGoods($game, $a, 1);

                Assert::throws(
                    fn() => $game->actTradeGoods(),
                    'no Dudes that can trade',
                    'town square'
                );
                unset($b);
            },

            'booted Dude may give goods to an unbooted partner' => function () {
                $game = $this->highNoonGame();
                $home = $game->getPlayerHomeName(1);
                $giver = $this->putDudeAt($game, 1, $home, '24070', true);
                $receiver = $this->putDudeAt($game, 1, $home, '24071', false);
                $goods = $this->attachGoods($game, $giver, 1, '24149', true);

                $game->actSelectTradeFirstDude($giver->Id);
                $game->actSelectTradeSecondDude($receiver->Id);
                $game->gamestate->transitions = [];
                $game->actTradeMoveGoods($goods->Id, $receiver->Id);

                $placed = $game->getCardObjectFromDb($goods->Id);
                Assert::same(
                    $game->getDudeAttachmentLocationName($receiver->Id),
                    $placed->Location,
                    'moved'
                );
                Assert::true($placed->Booted, 'boot preserved');
                Assert::same(['next'], $game->gamestate->transitions, 'play complete');
            },

            'actTradeMoveGoods rejects giving to a booted Dude' => function () {
                $game = $this->highNoonGame();
                $home = $game->getPlayerHomeName(1);
                $giver = $this->putDudeAt($game, 1, $home, '24070', false);
                $receiver = $this->putDudeAt($game, 1, $home, '24071', true);
                // Unbooted third so a trade pair exists via giver receiving… but pair
                // giver+receiver alone cannot trade toward receiver. Seed goods on
                // receiver so giver (unbooted) can receive — then try illegal give.
                $goodsOnReceiver = $this->attachGoods($game, $receiver, 1, '24143');
                $goodsOnGiver = $this->attachGoods($game, $giver, 1, '24149');

                $game->globals->set(Game::TRADE_DUDE_A_ID, $giver->Id);
                $game->globals->set(Game::TRADE_DUDE_B_ID, $receiver->Id);

                Assert::throws(
                    fn() => $game->actTradeMoveGoods($goodsOnGiver->Id, $receiver->Id),
                    'booted and cannot attach',
                    'receiver booted'
                );
                // Legal reverse direction still works.
                $game->actTradeMoveGoods($goodsOnReceiver->Id, $giver->Id);
                $placed = $game->getCardObjectFromDb($goodsOnReceiver->Id);
                Assert::same(
                    $game->getDudeAttachmentLocationName($giver->Id),
                    $placed->Location,
                    'reverse ok'
                );
            },

            'actTradeMoveGoods transfers Modified* bonuses with the goods' => function () {
                $game = $this->highNoonGame();
                $home = $game->getPlayerHomeName(1);
                $a = $this->putDudeAt($game, 1, $home);
                $b = $this->putDudeAt($game, 1, $home, '24071');
                $goods = $this->attachGoods($game, $a, 1, '24149');
                Assert::same($a->Bullets + 1, $a->ModifiedBullets, 'giver has knife bonus');

                $game->globals->set(Game::TRADE_DUDE_A_ID, $a->Id);
                $game->globals->set(Game::TRADE_DUDE_B_ID, $b->Id);
                $game->actTradeMoveGoods($goods->Id, $b->Id);

                $from = $game->getCardObjectFromDb($a->Id);
                $to = $game->getCardObjectFromDb($b->Id);
                Assert::true($from instanceof Dude && $to instanceof Dude, 'dudes');
                Assert::same($from->Bullets, $from->ModifiedBullets, 'giver lost bonus');
                Assert::same($to->Bullets + 1, $to->ModifiedBullets, 'receiver gained bonus');

                $tradeNotifs = array_values(array_filter(
                    $game->notify->messages,
                    static fn($m) => ($m['type'] ?? '') === 'tradeGoods'
                ));
                Assert::true($tradeNotifs !== [], 'tradeGoods notify');
                $args = $tradeNotifs[0]['args'] ?? [];
                Assert::same(
                    $from->ModifiedBullets,
                    (int) ($args['from_dude']['modifiedBullets'] ?? -1),
                    'from_dude in notify'
                );
                Assert::same(
                    $to->ModifiedBullets,
                    (int) ($args['to_dude']['modifiedBullets'] ?? -1),
                    'to_dude in notify'
                );
            },

            'goods cannot be traded more than once in a turn' => function () {
                $game = $this->highNoonGame();
                $home = $game->getPlayerHomeName(1);
                $a = $this->putDudeAt($game, 1, $home);
                $b = $this->putDudeAt($game, 1, $home, '24071');
                $goods = $this->attachGoods($game, $a, 1, '24149');

                $game->globals->set(Game::TRADE_DUDE_A_ID, $a->Id);
                $game->globals->set(Game::TRADE_DUDE_B_ID, $b->Id);
                $game->actTradeMoveGoods($goods->Id, $b->Id);
                // Simulate a later Trade Goods play the same turn.
                $game->activePlayerId = 1;
                $game->currentPlayerId = 1;
                $game->globals->set(Game::TRADE_DUDE_A_ID, $b->Id);
                $game->globals->set(Game::TRADE_DUDE_B_ID, $a->Id);
                Assert::throws(
                    fn() => $game->actTradeMoveGoods($goods->Id, $a->Id),
                    'already traded this turn',
                    'once per turn'
                );
            },

            'Bio-Charge Neutralizer cannot be traded' => function () {
                $game = $this->highNoonGame();
                $home = $game->getPlayerHomeName(1);
                $a = $this->putDudeAt($game, 1, $home);
                $b = $this->putDudeAt($game, 1, $home, '24071');
                // Also attach a normal goods so a legal trade exists for entering.
                $this->attachGoods($game, $a, 1, '24143');
                $neutralizer = $this->attachGoods($game, $a, 1, '24176');
                Assert::false($neutralizer->canBeTraded(), 'card rule');

                $game->globals->set(Game::TRADE_DUDE_A_ID, $a->Id);
                $game->globals->set(Game::TRADE_DUDE_B_ID, $b->Id);
                Assert::throws(
                    fn() => $game->actTradeMoveGoods($neutralizer->Id, $b->Id),
                    'cannot be traded',
                    'neutralizer'
                );
            },

            'actTradeMoveGoods finishes the Noon play' => function () {
                $game = $this->highNoonGame();
                $home = $game->getPlayerHomeName(1);
                $a = $this->putDudeAt($game, 1, $home);
                $b = $this->putDudeAt($game, 1, $home, '24071');
                $goods = $this->attachGoods($game, $a, 1, '24149');
                $game->globals->set(Game::TRADE_DUDE_A_ID, $a->Id);
                $game->globals->set(Game::TRADE_DUDE_B_ID, $b->Id);
                $game->globals->set(Game::PASS_COUNT, 2);
                $game->gamestate->transitions = [];

                $game->actTradeMoveGoods($goods->Id, $b->Id);

                Assert::same(0, (int) $game->globals->get(Game::PASS_COUNT, 0), 'pass reset');
                Assert::same(0, (int) $game->globals->get(Game::TRADE_DUDE_A_ID, 0), 'cleared a');
                Assert::same(0, (int) $game->globals->get(Game::TRADE_DUDE_B_ID, 0), 'cleared b');
                Assert::same(['next'], $game->gamestate->transitions, 'next player');

                $tradeNotifs = array_values(array_filter(
                    $game->notify->messages,
                    static fn($m) => ($m['type'] ?? '') === 'tradeGoods'
                ));
                Assert::true($tradeNotifs !== [], 'tradeGoods notify');
            },

            'argHighNoon exposes canTradeGoods' => function () {
                $game = $this->highNoonGame();
                $args = $game->argHighNoon();
                Assert::false($args['canTradeGoods'], 'none yet');

                $home = $game->getPlayerHomeName(1);
                $a = $this->putDudeAt($game, 1, $home);
                $b = $this->putDudeAt($game, 1, $home, '24071');
                $this->attachGoods($game, $a, 1);
                $args = $game->argHighNoon();
                Assert::true($args['canTradeGoods'], 'ready');
                Assert::true(in_array($a->Id, $args['tradeDudeIds'], true), 'a listed');
                Assert::true(in_array($b->Id, $args['tradeDudeIds'], true), 'b listed');
            },

            'stHighNoonBegin clears traded-this-turn list' => function () {
                $game = $this->highNoonGame();
                $game->globals->set(Game::TRADED_GOODS_THIS_TURN, '[42,99]');
                $game->stHighNoonBegin();
                Assert::same([], $game->getTradedGoodsThisTurn(), 'cleared');
            },

            'dudes at different locations cannot pair' => function () {
                $game = $this->highNoonGame();
                $a = $this->putDudeAt($game, 1, $game->getPlayerHomeName(1));
                $b = $this->putDudeAt($game, 1, $game->getPlayerHomeName(2), '24071');
                // Opponent home is never controlled by player 1.
                $this->attachGoods($game, $a, 1);
                Assert::false(
                    $game->canTradeGoodsBetweenDudes($a, $b, 1),
                    'different / uncontrolled'
                );
            },
        ];
    }
}
