<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Framework;

use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Deed;

/**
 * DT2e 4.5 Build a Deed — High Noon play from hand with left/right or Out of Town.
 */
class BuildDeed_Test extends TestCase
{
    public function name(): string
    {
        return 'Build a Deed (High Noon 4.5)';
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
        $game->activePlayerId = 1;
        $game->currentPlayerId = 1;
        $game->gamestate->transitions = [];
        $game->notify->messages = [];

        return $game;
    }

    private function putDeedInHand(FrameworkActionsGame $game, int $playerId, string $code): Deed
    {
        $deed = $game->createCardInLocation($code, $game->getPlayerHandName($playerId), $playerId, $playerId);
        Assert::true($deed instanceof Deed, 'deed seeded');

        return $deed;
    }

    public function tests(): array
    {
        return [
            'actPlayDeed enters build-deed state when an affordable deed is in hand' => function () {
                $game = $this->highNoonGame();
                $deed = $this->putDeedInHand($game, 1, '24125');
                $game->players[1]['player_stash'] = (int) ($deed->Cost ?? 0);

                $game->actPlayDeed();

                Assert::same(['buildDeed'], $game->gamestate->transitions, 'to choose deed');
            },

            'actPlayDeed rejects when no affordable deed in hand' => function () {
                $game = $this->highNoonGame();
                $game->players[1]['player_stash'] = 99;
                Assert::throws(
                    fn() => $game->actPlayDeed(),
                    'no deed',
                    'empty hand'
                );

                $deed = $this->putDeedInHand($game, 1, '24125');
                $game->players[1]['player_stash'] = 0;
                Assert::throws(
                    fn() => $game->actPlayDeed(),
                    'no deed',
                    'broke'
                );
                unset($deed);
            },

            'actBuildDeed places in-town deed left of Outfit and spends Ghost Rock' => function () {
                $game = $this->highNoonGame();
                // 24125 Circle M Ranch — in-town Neutral deed
                $deed = $this->putDeedInHand($game, 1, '24125');
                $cost = (int) ($deed->Cost ?? 0);
                Assert::true($cost > 0, 'has cost');
                Assert::false($deed->hasKeyword('Out of Town'), 'in-town');
                $game->players[1]['player_stash'] = $cost + 3;
                $handBefore = $game->getPlayerHandName(1);

                $game->actBuildDeed($deed->Id, 'left');

                $placed = $game->getCardObjectFromDb($deed->Id);
                Assert::same($game->getPlayerStreetLeftName(1), $placed->Location, 'left street');
                Assert::true($placed->Location !== $handBefore, 'not in hand location');
                Assert::same(1, $placed->OwnerId, 'owner');
                Assert::same(1, $placed->ControllerId, 'controller');
                Assert::same($cost + 3 - $cost, (int) $game->players[1]['player_stash'], 'paid');
                Assert::same(0, (int) $game->globals->get(Game::PASS_COUNT, 0), 'pass reset');
                Assert::same(['next'], $game->gamestate->transitions, 'next player');
                Assert::same(2, $game->activePlayerId, 'advanced to Bob');
                $notifs = $game->notifsOfType('playDeed');
                Assert::count(1, $notifs, 'playDeed');
                Assert::same('all', $notifs[0]['channel'] ?? 'all', 'public channel');
                Assert::same('left', $notifs[0]['args']['deed']['streetSide'], 'streetSide');
                Assert::same(1, (int) $notifs[0]['args']['player_id'], 'builder id');
                Assert::same(1, (int) $notifs[0]['args']['deed']['ownerId'], 'deed owner public');
                Assert::same($deed->Control, (int) $notifs[0]['args']['control'], 'control total');
                Assert::same($deed->Control, (int) $notifs[0]['args']['control_gained'], 'control gained');
                Assert::contains('builds', $notifs[0]['message'], 'log visible');
                Assert::contains('Control', $notifs[0]['message'], 'log announces control');
                Assert::contains('control_gained', $notifs[0]['message'], 'log has control gain placeholder');
                // Card no longer listed in the play hand location.
                $stillInHand = false;
                foreach ($game->cards->getCardsInLocation($handBefore) as $row) {
                    if ((int) $row['id'] === $deed->Id) {
                        $stillInHand = true;
                        break;
                    }
                }
                Assert::false($stillInHand, 'removed from hand');
            },

            'actBuildDeed places in-town deed right of Outfit' => function () {
                $game = $this->highNoonGame();
                $deed = $this->putDeedInHand($game, 1, '24125');
                $game->players[1]['player_stash'] = 99;

                $game->actBuildDeed($deed->Id, 'right');

                Assert::same(
                    $game->getPlayerStreetRightName(1),
                    $game->getCardObjectFromDb($deed->Id)->Location,
                    'right street'
                );
                Assert::same(
                    'right',
                    $game->notifsOfType('playDeed')[0]['args']['deed']['streetSide'],
                    'streetSide'
                );
            },

            'actBuildDeed Out of Town auto-places with no side choice' => function () {
                $game = $this->highNoonGame();
                // 24127 Pat's Perch — Out of Town
                $deed = $this->putDeedInHand($game, 1, '24127');
                Assert::true($deed->hasKeyword('Out of Town'), 'OoT keyword');
                $game->players[1]['player_stash'] = 99;

                // Empty side — server must not ask left/right.
                $game->actBuildDeed($deed->Id, '');

                Assert::same(
                    $game->getPlayerOutOfTownName(1),
                    $game->getCardObjectFromDb($deed->Id)->Location,
                    'out of town'
                );
                $notifs = $game->notifsOfType('playDeed');
                Assert::count(1, $notifs, 'playDeed');
                Assert::same('outOfTown', $notifs[0]['args']['deed']['streetSide'], 'streetSide');
            },

            'actBuildDeed Out of Town ignores a leftover left/right side' => function () {
                $game = $this->highNoonGame();
                $deed = $this->putDeedInHand($game, 1, '24127');
                $game->players[1]['player_stash'] = 99;

                $game->actBuildDeed($deed->Id, 'left');

                Assert::same(
                    $game->getPlayerOutOfTownName(1),
                    $game->getCardObjectFromDb($deed->Id)->Location,
                    'still OoT'
                );
            },

            'actBuildDeed rejects in-town deed without left/right' => function () {
                $game = $this->highNoonGame();
                $deed = $this->putDeedInHand($game, 1, '24125');
                $game->players[1]['player_stash'] = 99;

                Assert::throws(
                    fn() => $game->actBuildDeed($deed->Id, ''),
                    'left or right',
                    'needs side'
                );
            },

            'actBuildDeed rejects unaffordable deed' => function () {
                $game = $this->highNoonGame();
                $deed = $this->putDeedInHand($game, 1, '24125');
                $game->players[1]['player_stash'] = 0;

                Assert::throws(
                    fn() => $game->actBuildDeed($deed->Id, 'left'),
                    'Ghost Rock',
                    'too poor'
                );
            },

            'actBuildDeed rejects Unique title already in play' => function () {
                $game = $this->highNoonGame();
                $first = $this->putDeedInHand($game, 1, '24125');
                $game->moveCard($first->Id, $game->getPlayerStreetLeftName(1), 1, $first);
                $dup = $this->putDeedInHand($game, 1, '24125');
                $game->players[1]['player_stash'] = 99;

                Assert::throws(
                    fn() => $game->actBuildDeed($dup->Id, 'right'),
                    'already in play',
                    'unique'
                );
            },

            'actHighNoonPass advances; second pass ends High Noon' => function () {
                $game = $this->highNoonGame();

                $game->actHighNoonPass();
                Assert::same(1, (int) $game->globals->get(Game::PASS_COUNT, 0), 'one pass');
                Assert::same(['next'], $game->gamestate->transitions, 'still noon');
                Assert::same(2, $game->activePlayerId, 'Bob');

                $game->gamestate->transitions = [];
                $game->actHighNoonPass();
                Assert::same(['done'], $game->gamestate->transitions, 'high noon end');
            },

            'argHighNoon lists buildable deeds for the active stash' => function () {
                $game = $this->highNoonGame();
                $deed = $this->putDeedInHand($game, 1, '24125');
                $game->players[1]['player_stash'] = (int) ($deed->Cost ?? 0);

                $args = $game->argHighNoon();
                Assert::true(isset($args['_private'][1]['buildableDeedIds']), 'ids');
                Assert::true(
                    in_array($deed->Id, $args['_private'][1]['buildableDeedIds'], true),
                    'affordable listed'
                );
                Assert::true($args['canPlayDeed'] === true, 'canPlayDeed when affordable');

                $game->players[1]['player_stash'] = 0;
                $args = $game->argHighNoon();
                Assert::false(
                    in_array($deed->Id, $args['_private'][1]['buildableDeedIds'], true),
                    'unaffordable hidden'
                );
                Assert::false($args['canPlayDeed'] === true, 'canPlayDeed false when broke');
            },

            'argHighNoon canPlayDeed false with no deed in hand' => function () {
                $game = $this->highNoonGame();
                $game->players[1]['player_stash'] = 99;
                $args = $game->argHighNoon();
                Assert::same([], $args['_private'][1]['buildableDeedIds'], 'empty');
                Assert::false($args['canPlayDeed'] === true, 'no Play Deed');
            },

            'actBuildDeed control totals sum of in-play deeds for the controller' => function () {
                $game = $this->highNoonGame();
                // 24125 Circle M Ranch — Control 1
                $first = $game->createCardInLocation(
                    '24125',
                    $game->getPlayerStreetLeftName(1),
                    1,
                    1
                );
                Assert::true($first instanceof Deed, 'seeded deed');
                $second = $this->putDeedInHand($game, 1, '24124');
                Assert::same(1, $second->Control, 'Sherman Mortgage control');
                $game->players[1]['player_stash'] = 99;

                $game->actBuildDeed($second->Id, 'right');

                $expected = $first->Control + $second->Control;
                $notif = $game->notifsOfType('playDeed')[0];
                Assert::same($expected, (int) $notif['args']['control'], 'summed control');
                Assert::same($second->Control, (int) $notif['args']['control_gained'], 'gain from built deed');
                Assert::contains('Control', $notif['message'], 'log announces control');
            },

            'actBuildDeed places subsequent deeds on the outside of both left and right streets' => function () {
                $game = $this->highNoonGame();
                $game->players[1]['player_stash'] = 99;

                $left1 = $this->putDeedInHand($game, 1, '24125');
                $left2 = $this->putDeedInHand($game, 1, '24124');
                $right1 = $this->putDeedInHand($game, 1, '24123');
                $right2 = $this->putDeedInHand($game, 1, '24122');

                $game->actBuildDeed($left1->Id, 'left');
                $game->activePlayerId = 1;
                $game->currentPlayerId = 1;
                $game->actBuildDeed($left2->Id, 'left');
                $game->activePlayerId = 1;
                $game->currentPlayerId = 1;
                $game->actBuildDeed($right1->Id, 'right');
                $game->activePlayerId = 1;
                $game->currentPlayerId = 1;
                $game->actBuildDeed($right2->Id, 'right');

                Assert::same(
                    [
                        $game->getDeedLocationName($left2->Id),
                        $game->getDeedLocationName($left1->Id),
                        $game->getPlayerHomeName(1),
                        $game->getDeedLocationName($right1->Id),
                        $game->getDeedLocationName($right2->Id),
                    ],
                    $game->getStreetLocationSequence(1),
                    'new deeds sit on the outer edge of both left and right streets'
                );

                // Discarding inner deed and building another on the left must not collide with left2's order.
                $game->moveCard($left1->Id, $game->getPlayerDiscardName(1), 1, $left1);
                $left3 = $this->putDeedInHand($game, 1, '24118');
                $game->activePlayerId = 1;
                $game->currentPlayerId = 1;
                $game->actBuildDeed($left3->Id, 'left');

                Assert::same(
                    [
                        $game->getDeedLocationName($left3->Id),
                        $game->getDeedLocationName($left2->Id),
                        $game->getPlayerHomeName(1),
                        $game->getDeedLocationName($right1->Id),
                        $game->getDeedLocationName($right2->Id),
                    ],
                    $game->getStreetLocationSequence(1),
                    'new deed after inner discard still lands on the outer left edge'
                );
            },
        ];
    }
}
