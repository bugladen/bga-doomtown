<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Framework;

use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\Tests\Harness\ZombieTraitGame;

class ZombieTrait_Test extends TestCase
{
    public function name(): string
    {
        return 'ZombieTrait';
    }

    public function tests(): array
    {
        return [
            'deckPicker auto-picks first available starter' => function () {
                $game = new ZombieTraitGame();
                $game->runZombieTurn(
                    ['type' => 'multipleactiveplayer', 'name' => 'deckPicker'],
                    1
                );
                Assert::true($game->players[1]['deck_source'] !== null, 'deck written');
                $deck = json_decode($game->players[1]['deck_source']);
                Assert::same('SDSloaneGang', $deck->id, 'first available');
                Assert::count(0, $game->notifsOfType('deckChosen'), 'no public announce yet');
                Assert::same(
                    [['playerId' => 1, 'transition' => 'deckPicked']],
                    $game->gamestate->nonMultiactive,
                    'released'
                );
            },

            'deckPicker may reuse a starter already chosen' => function () {
                $game = new ZombieTraitGame();
                $game->setPlayerDeckSource(1, $game->findStarterDeckById('SDSloaneGang'));
                $game->runZombieTurn(
                    ['type' => 'multipleactiveplayer', 'name' => 'deckPicker'],
                    2
                );
                Assert::true($game->players[2]['deck_source'] !== null, 'deck written');
                $deck = json_decode($game->players[2]['deck_source']);
                Assert::same('SDSloaneGang', $deck->id, 'same first available');
                Assert::same(
                    [['playerId' => 2, 'transition' => 'deckPicked']],
                    $game->gamestate->nonMultiactive,
                    'released'
                );
            },

            'playerReaction zombie skips via done' => function () {
                $game = new ZombieTraitGame();
                $game->gamestate->transitions = [];
                $game->runZombieTurn(
                    ['type' => 'activeplayer', 'name' => 'playerReaction'],
                    1
                );
                Assert::same(['done'], $game->gamestate->transitions, 'done');
            },

            'playerPayForReaction zombie backs out' => function () {
                $game = new ZombieTraitGame();
                $game->gamestate->transitions = [];
                $game->runZombieTurn(
                    ['type' => 'activeplayer', 'name' => 'playerPayForReaction'],
                    1
                );
                Assert::same(['back'], $game->gamestate->transitions, 'back');
            },

            'highNoonRecruitDude zombie backs out' => function () {
                $game = new ZombieTraitGame();
                $game->gamestate->transitions = [];
                $game->runZombieTurn(
                    ['type' => 'activeplayer', 'name' => 'highNoonRecruitDude'],
                    1
                );
                Assert::same(['back'], $game->gamestate->transitions, 'back');
            },

            'chooseNextReaction zombie resumes events hub' => function () {
                $game = new ZombieTraitGame();
                $game->gamestate->transitions = [];
                $game->runZombieTurn(
                    ['type' => 'activeplayer', 'name' => 'chooseNextReaction'],
                    1
                );
                Assert::same([''], $game->gamestate->transitions, 'empty');
            },

            'activeplayer unsupported states throw feException' => function () {
                $game = new ZombieTraitGame();
                Assert::throws(
                    fn() => $game->runZombieTurn(
                        ['type' => 'activeplayer', 'name' => 'someState'],
                        1
                    ),
                    'Zombie mode not supported',
                    'activeplayer'
                );
            },

            'unknown multiactive state throws feException' => function () {
                $game = new ZombieTraitGame();
                Assert::throws(
                    fn() => $game->runZombieTurn(
                        ['type' => 'multipleactiveplayer', 'name' => 'other'],
                        1
                    ),
                    'Zombie mode not supported',
                    'multiactive'
                );
            },

            'game-type state throws feException' => function () {
                $game = new ZombieTraitGame();
                Assert::throws(
                    fn() => $game->runZombieTurn(
                        ['type' => 'game', 'name' => 'buildTable'],
                        1
                    ),
                    'Zombie mode not supported',
                    'game type'
                );
            },

            'gamblin auto-confirms without needing a current player' => function () {
                $game = new ZombieTraitGame();
                $game->runZombieTurn(
                    ['type' => 'multipleactiveplayer', 'name' => 'gamblin'],
                    2
                );
                Assert::same(
                    [['playerId' => 2, 'transition' => 'gamblinDone']],
                    $game->gamestate->nonMultiactive,
                    'released'
                );
            },

            'shootoutPrepareHand zombie keeps five and logs the cards it discards' => function () {
                $game = new ZombieTraitGame();
                $location = $game->getPlayerGamblingHandName(2);
                foreach (['24095', '24096', '24097', '24070', '24071', '24078', '24085'] as $code) {
                    $game->createCardInLocation($code, $location, 2, 2);
                }
                $game->notify->messages = [];

                $game->runZombieTurn(
                    ['type' => 'multipleactiveplayer', 'name' => 'shootoutPrepareHand'],
                    2
                );

                Assert::same(5, $game->cards->countCardsInLocation($location), 'five kept');
                Assert::same(2, $game->cards->countCardsInLocation($game->getPlayerDiscardName(2)), 'two discarded');
                $logs = $game->notifsOfType('cardsDiscarded');
                Assert::count(1, $logs, 'one discard log');
                Assert::count(2, $logs[0]['args']['cards'], 'both discarded cards named');
                Assert::same(2, $logs[0]['args']['player_id'], 'player');
            },

            'shootoutCasualties zombie aces a lone dude facing 2 (no stopping short)' => function () {
                $game = new ZombieTraitGame();
                $dude = $game->createCardInLocation('24037', Game::LOCATION_TOWN_SQUARE, 2, 2);
                $game->globals->set(Game::SHOOTOUT_MARK_POSSE, json_encode([$dude->Id]));
                $game->globals->set(Game::SHOOTOUT_ACTIVE_SIDE, 'mark');
                $game->globals->set(Game::SHOOTOUT_CASUALTIES_REMAINING, 2);
                $game->globals->set(Game::SHOOTOUT_MARK_CASUALTIES, 2);
                $game->globals->set(Game::SHOOTOUT_LEADER_CASUALTIES, 0);
                $game->globals->set(Game::SHOOTOUT_MARK_PLAYER_ID, 2);
                $game->globals->set(Game::SHOOTOUT_LEADER_PLAYER_ID, 1);
                $game->activePlayerId = 2;

                $game->runZombieTurn(['type' => 'activeplayer', 'name' => 'shootoutCasualties'], 2);

                Assert::same([], $game->getPosseIds(Game::SHOOTOUT_MARK_POSSE), 'posse emptied');
                Assert::same(
                    $game->getPlayerBootHillName(2),
                    $game->getCardObjectFromDb($dude->Id)->Location,
                    'aced (covers 2), not discarded'
                );
            },

            'shootoutChooseShooter zombie ends the shootout when a posse is empty' => function () {
                $game = new ZombieTraitGame();
                $game->seedPlayers([
                    1 => ['player_name' => 'Alice', 'player_color' => 'aa0000'],
                    2 => ['player_name' => 'Bob', 'player_color' => '0000aa'],
                ]);
                $game->globals->set(Game::SHOOTOUT_ACTIVE, 1);
                $game->globals->set(Game::SHOOTOUT_LEADER_POSSE, '[]');
                $game->globals->set(Game::SHOOTOUT_MARK_POSSE, json_encode([99]));
                $game->globals->set(Game::SHOOTOUT_CHOOSING_SHOOTER_SIDE, 'leader');
                $game->gamestate->transitions = [];

                $game->runZombieTurn(['type' => 'activeplayer', 'name' => 'shootoutChooseShooter'], 1);

                Assert::same(['end'], $game->gamestate->transitions, 'empty posse ends instead of draw');
            },

            'shootoutCasualties zombie discards a lone Harrowed dude facing 2 (ace would be excess)' => function () {
                $game = new ZombieTraitGame();
                $dude = $game->createCardInLocation('24048', Game::LOCATION_TOWN_SQUARE, 2, 2);
                $game->globals->set(Game::SHOOTOUT_MARK_POSSE, json_encode([$dude->Id]));
                $game->globals->set(Game::SHOOTOUT_ACTIVE_SIDE, 'mark');
                $game->globals->set(Game::SHOOTOUT_CASUALTIES_REMAINING, 2);
                $game->globals->set(Game::SHOOTOUT_MARK_CASUALTIES, 2);
                $game->globals->set(Game::SHOOTOUT_LEADER_CASUALTIES, 0);
                $game->globals->set(Game::SHOOTOUT_MARK_PLAYER_ID, 2);
                $game->globals->set(Game::SHOOTOUT_LEADER_PLAYER_ID, 1);
                $game->activePlayerId = 2;

                $game->runZombieTurn(['type' => 'activeplayer', 'name' => 'shootoutCasualties'], 2);

                Assert::same([], $game->getPosseIds(Game::SHOOTOUT_MARK_POSSE), 'posse emptied');
                Assert::same(
                    $game->getPlayerDiscardName(2),
                    $game->getCardObjectFromDb($dude->Id)->Location,
                    'discarded (covers exactly 2)'
                );
            },
        ];
    }
}
