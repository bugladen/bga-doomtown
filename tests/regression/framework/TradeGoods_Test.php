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
 * DT2e 4.3 Trade Goods — any number of goods among Dudes at a controlled location.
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
        $game->globals->set(Game::TRADE_LOCATION, '');
        $game->globals->set(Game::TRADE_MOVES_THIS_PLAY, 0);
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

    private function lockTradeLocation(
        FrameworkActionsGame $game,
        Dude $anchor
    ): void {
        $game->globals->set(Game::TRADE_LOCATION, $anchor->Location);
        $game->globals->set(Game::TRADE_MOVES_THIS_PLAY, 0);
    }

    public function tests(): array
    {
        return [
            'actTradeGoods enters select-location when a legal pair exists' => function () {
                $game = $this->highNoonGame();
                $home = $game->getPlayerHomeName(1);
                $a = $this->putDudeAt($game, 1, $home);
                $b = $this->putDudeAt($game, 1, $home, '24071');
                $this->attachGoods($game, $a, 1);

                $game->actTradeGoods();

                Assert::same(['tradeGoods'], $game->gamestate->transitions, 'to select location');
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

            'actSelectTradeLocation locks location and enters move-goods' => function () {
                $game = $this->highNoonGame();
                $home = $game->getPlayerHomeName(1);
                $a = $this->putDudeAt($game, 1, $home);
                $b = $this->putDudeAt($game, 1, $home, '24071');
                $this->attachGoods($game, $a, 1);

                $game->actSelectTradeLocation($home);

                Assert::same($home, (string) $game->globals->get(Game::TRADE_LOCATION, ''), 'location');
                Assert::same(['moveGoods'], $game->gamestate->transitions, 'to move');
                unset($b);
            },

            'booted Dude may give goods to an unbooted partner' => function () {
                $game = $this->highNoonGame();
                $home = $game->getPlayerHomeName(1);
                $giver = $this->putDudeAt($game, 1, $home, '24070', true);
                $receiver = $this->putDudeAt($game, 1, $home, '24071', false);
                $goods = $this->attachGoods($game, $giver, 1, '24149', true);

                $game->actSelectTradeLocation($home);
                $game->gamestate->transitions = [];
                $game->actTradeMoveGoods($goods->Id, $receiver->Id);

                $placed = $game->getCardObjectFromDb($goods->Id);
                Assert::same(
                    $game->getDudeAttachmentLocationName($receiver->Id),
                    $placed->Location,
                    'moved'
                );
                Assert::true($placed->Booted, 'boot preserved');
                // Sole legal move → auto-finish Noon play.
                Assert::same(['next'], $game->gamestate->transitions, 'play complete');
            },

            'actTradeMoveGoods rejects giving to a booted Dude' => function () {
                $game = $this->highNoonGame();
                $home = $game->getPlayerHomeName(1);
                $giver = $this->putDudeAt($game, 1, $home, '24070', false);
                $receiver = $this->putDudeAt($game, 1, $home, '24071', true);
                $goodsOnReceiver = $this->attachGoods($game, $receiver, 1, '24143');
                $goodsOnGiver = $this->attachGoods($game, $giver, 1, '24149');

                $this->lockTradeLocation($game, $giver);

                Assert::throws(
                    fn() => $game->actTradeMoveGoods($goodsOnGiver->Id, $receiver->Id),
                    'booted and cannot attach',
                    'receiver booted'
                );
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

                $this->lockTradeLocation($game, $a);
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

                $this->lockTradeLocation($game, $a);
                $game->actTradeMoveGoods($goods->Id, $b->Id);
                // Simulate a later Trade Goods play the same turn.
                $game->activePlayerId = 1;
                $game->currentPlayerId = 1;
                $this->lockTradeLocation($game, $b);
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
                $this->attachGoods($game, $a, 1, '24143');
                $neutralizer = $this->attachGoods($game, $a, 1, '24176');
                Assert::false($neutralizer->canBeTraded(), 'card rule');

                $this->lockTradeLocation($game, $a);
                Assert::throws(
                    fn() => $game->actTradeMoveGoods($neutralizer->Id, $b->Id),
                    'cannot be traded',
                    'neutralizer'
                );
            },

            'multiple goods can move in one Noon play then Done' => function () {
                $game = $this->highNoonGame();
                $home = $game->getPlayerHomeName(1);
                $a = $this->putDudeAt($game, 1, $home);
                $b = $this->putDudeAt($game, 1, $home, '24071');
                $g1 = $this->attachGoods($game, $a, 1, '24143');
                $g2 = $this->attachGoods($game, $a, 1, '24149');
                $this->lockTradeLocation($game, $a);
                $game->globals->set(Game::PASS_COUNT, 2);
                $game->gamestate->transitions = [];

                $game->actTradeMoveGoods($g1->Id, $b->Id);
                Assert::same(['continue'], $game->gamestate->transitions, 'stay for more');
                Assert::same(1, (int) $game->globals->get(Game::TRADE_MOVES_THIS_PLAY, 0), 'one move');

                $game->gamestate->transitions = [];
                $game->actTradeMoveGoods($g2->Id, $b->Id);
                // No further legal transfers → auto Done / next.
                Assert::same(['next'], $game->gamestate->transitions, 'auto finish');
                Assert::same(0, (int) $game->globals->get(Game::PASS_COUNT, 0), 'pass reset');
                Assert::same('', (string) $game->globals->get(Game::TRADE_LOCATION, ''), 'cleared loc');
            },

            'actDoneTradeGoods finishes after a move while more remain' => function () {
                $game = $this->highNoonGame();
                $home = $game->getPlayerHomeName(1);
                $a = $this->putDudeAt($game, 1, $home);
                $b = $this->putDudeAt($game, 1, $home, '24071');
                $g1 = $this->attachGoods($game, $a, 1, '24143');
                $this->attachGoods($game, $a, 1, '24149');
                $this->lockTradeLocation($game, $a);
                $game->gamestate->transitions = [];

                $game->actTradeMoveGoods($g1->Id, $b->Id);
                Assert::same(['continue'], $game->gamestate->transitions, 'more remain');

                $game->gamestate->transitions = [];
                $game->actDoneTradeGoods();
                Assert::same(['next'], $game->gamestate->transitions, 'done ends play');
                Assert::same('', (string) $game->globals->get(Game::TRADE_LOCATION, ''), 'cleared');
            },

            'actDoneTradeGoods rejects with zero moves' => function () {
                $game = $this->highNoonGame();
                $home = $game->getPlayerHomeName(1);
                $a = $this->putDudeAt($game, 1, $home);
                $b = $this->putDudeAt($game, 1, $home, '24071');
                $this->attachGoods($game, $a, 1);
                $this->lockTradeLocation($game, $a);

                Assert::throws(
                    fn() => $game->actDoneTradeGoods(),
                    'at least one goods',
                    'need a move'
                );
                unset($b);
            },

            'three Dudes at a location can trade among any receivers' => function () {
                $game = $this->highNoonGame();
                $home = $game->getPlayerHomeName(1);
                $a = $this->putDudeAt($game, 1, $home, '24070');
                $b = $this->putDudeAt($game, 1, $home, '24071');
                $c = $this->putDudeAt($game, 1, $home, '24072');
                $goods = $this->attachGoods($game, $a, 1, '24149');

                $transfers = $game->getMovableTradeTransfersAtLocation($home, 1);
                $toIds = array_values(array_unique(array_map(
                    static fn($t) => (int) $t['toDudeId'],
                    array_filter(
                        $transfers,
                        static fn($t) => (int) $t['goodsId'] === $goods->Id
                    )
                )));
                sort($toIds);
                Assert::same([$b->Id, $c->Id], $toIds, 'A may give to B or C');

                $this->lockTradeLocation($game, $c);
                $game->actTradeMoveGoods($goods->Id, $c->Id);
                $placed = $game->getCardObjectFromDb($goods->Id);
                Assert::same(
                    $game->getDudeAttachmentLocationName($c->Id),
                    $placed->Location,
                    'to third dude'
                );
            },

            'argHighNoon exposes canTradeGoods and tradeLocations' => function () {
                $game = $this->highNoonGame();
                $args = $game->argHighNoon();
                Assert::false($args['canTradeGoods'], 'none yet');

                $home = $game->getPlayerHomeName(1);
                $a = $this->putDudeAt($game, 1, $home);
                $b = $this->putDudeAt($game, 1, $home, '24071');
                $this->attachGoods($game, $a, 1);
                $args = $game->argHighNoon();
                Assert::true($args['canTradeGoods'], 'ready');
                $listed = array_column($args['tradeLocations'], 'location');
                Assert::true(in_array($home, $listed, true), 'home listed');
                unset($b);
            },

            'argHighNoonTradeSelectLocation lists tradeable seats' => function () {
                $game = $this->highNoonGame();
                $home = $game->getPlayerHomeName(1);
                $a = $this->putDudeAt($game, 1, $home);
                $b = $this->putDudeAt($game, 1, $home, '24071');
                $this->attachGoods($game, $a, 1);

                $args = $game->argHighNoonTradeSelectLocation();
                $listed = array_column($args['tradeLocations'], 'location');
                Assert::same([$home], $listed, 'one location');
                unset($b);
            },

            'argHighNoonTradeMoveGoods lists location pool' => function () {
                $game = $this->highNoonGame();
                $home = $game->getPlayerHomeName(1);
                $a = $this->putDudeAt($game, 1, $home);
                $b = $this->putDudeAt($game, 1, $home, '24071');
                $goods = $this->attachGoods($game, $a, 1, '24149');
                $this->lockTradeLocation($game, $a);

                $args = $game->argHighNoonTradeMoveGoods();
                Assert::same($home, $args['location'], 'loc');
                Assert::true(in_array($a->Id, $args['dudeIds'], true), 'a');
                Assert::true(in_array($b->Id, $args['dudeIds'], true), 'b');
                Assert::same(0, $args['movesThisPlay'], 'no moves yet');
                Assert::true(
                    in_array(
                        ['goodsId' => $goods->Id, 'fromDudeId' => $a->Id, 'toDudeId' => $b->Id],
                        $args['movableGoods'],
                        true
                    ),
                    'transfer listed'
                );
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
                $this->attachGoods($game, $a, 1);
                Assert::false(
                    $game->canTradeGoodsBetweenDudes($a, $b, 1),
                    'different / uncontrolled'
                );
            },
        ];
    }
}
