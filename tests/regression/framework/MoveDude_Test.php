<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Framework;

use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Deed;
use Bga\Games\doomtown\cards\Dude;

/**
 * DT2e 4.6 Move Your Dude — select Dude, select destination, Noon boot rules.
 */
class MoveDude_Test extends TestCase
{
    public function name(): string
    {
        return 'Move Your Dude (High Noon 4.6)';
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
        $game->globals->set(Game::MOVE_DUDE_CARD_ID, 0);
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

    private function putDeedOnStreet(
        FrameworkActionsGame $game,
        int $playerId,
        string $side,
        string $code = '24125'
    ): Deed {
        $location = $side === 'right'
            ? $game->getPlayerStreetRightName($playerId)
            : $game->getPlayerStreetLeftName($playerId);
        $deed = $game->createCardInLocation($code, $location, $playerId, $playerId);
        Assert::true($deed instanceof Deed, 'deed seeded');
        $order = (int) $game->cards->countCardsInLocation($location);
        $game->moveCard($deed->Id, $location, max(1, $order), $deed);

        return $deed;
    }

    public function tests(): array
    {
        return [
            'actMoveDude enters select-dude when an unbooted Dude is in play' => function () {
                $game = $this->highNoonGame();
                $this->putDudeAtHome($game, 1);

                $game->actMoveDude();

                Assert::same(['moveDude'], $game->gamestate->transitions, 'to select dude');
            },

            'actMoveDude rejects when no unbooted Dude' => function () {
                $game = $this->highNoonGame();
                Assert::throws(
                    fn() => $game->actMoveDude(),
                    'unbooted',
                    'no dudes'
                );

                $dude = $this->putDudeAtHome($game, 1);
                $dude->Booted = true;
                $game->updateCardObjectInDb($dude);
                Assert::throws(
                    fn() => $game->actMoveDude(),
                    'unbooted',
                    'all booted'
                );
            },

            'actSelectMoveDude stages Dude and enters destination state' => function () {
                $game = $this->highNoonGame();
                $dude = $this->putDudeAtHome($game, 1);
                $game->actMoveDude();
                $game->gamestate->transitions = [];

                $game->actSelectMoveDude($dude->Id);

                Assert::same($dude->Id, (int) $game->globals->get(Game::MOVE_DUDE_CARD_ID, 0), 'staged');
                Assert::same(['destination'], $game->gamestate->transitions, 'to destination');
            },

            'actSelectMoveDude rejects booted Dude' => function () {
                $game = $this->highNoonGame();
                $dude = $this->putDudeAtHome($game, 1);
                $dude->Booted = true;
                $game->updateCardObjectInDb($dude);
                $game->globals->set(Game::MOVE_DUDE_CARD_ID, 0);

                Assert::throws(
                    fn() => $game->actSelectMoveDude($dude->Id),
                    'booted',
                    'booted cannot be selected'
                );
            },

            'home to Town Square does not boot' => function () {
                $game = $this->highNoonGame();
                $dude = $this->putDudeAtHome($game, 1);
                $game->globals->set(Game::MOVE_DUDE_CARD_ID, $dude->Id);

                $game->actSelectMoveDestination(Game::LOCATION_TOWN_SQUARE);

                $moved = $game->getCardObjectFromDb($dude->Id);
                Assert::same(Game::LOCATION_TOWN_SQUARE, $moved->Location, 'at TS');
                Assert::false($moved->Booted, 'no boot home→TS');
                Assert::count(0, $game->notifsOfType('cardBooted'), 'no boot notif');
                Assert::count(1, $game->notifsOfType('moveDude'), 'moved');
                Assert::same(['next'], $game->gamestate->transitions, 'next player');
                Assert::same(0, (int) $game->globals->get(Game::MOVE_DUDE_CARD_ID, 0), 'cleared');
            },

            'home to adjacent deed does not boot' => function () {
                $game = $this->highNoonGame();
                $dude = $this->putDudeAtHome($game, 1);
                $deed = $this->putDeedOnStreet($game, 1, 'left');
                $dest = $game->getDeedLocationName($deed->Id);
                Assert::false($game->doesNoonMoveBoot($dude->Location, $dest, 1), 'rule helper');
                $game->globals->set(Game::MOVE_DUDE_CARD_ID, $dude->Id);

                $game->actSelectMoveDestination($dest);

                $moved = $game->getCardObjectFromDb($dude->Id);
                Assert::same($dest, $moved->Location, 'at deed');
                Assert::false($moved->Booted, 'no boot home→adjacent deed');
            },

            'Town Square to in-town deed does not boot' => function () {
                $game = $this->highNoonGame();
                $dude = $this->putDudeAtHome($game, 1);
                $game->moveCard($dude->Id, Game::LOCATION_TOWN_SQUARE, 1, $dude);
                $deed = $this->putDeedOnStreet($game, 2, 'right');
                $dest = $game->getDeedLocationName($deed->Id);
                Assert::false($game->doesNoonMoveBoot(Game::LOCATION_TOWN_SQUARE, $dest, 1), 'TS→deed free');
                $game->globals->set(Game::MOVE_DUDE_CARD_ID, $dude->Id);

                $game->actSelectMoveDestination($dest);

                $moved = $game->getCardObjectFromDb($dude->Id);
                Assert::same($dest, $moved->Location, 'at opposing deed');
                Assert::false($moved->Booted, 'no boot');
            },

            'Town Square to own home boots' => function () {
                $game = $this->highNoonGame();
                $dude = $this->putDudeAtHome($game, 1);
                $home = $game->getPlayerHomeName(1);
                $game->moveCard($dude->Id, Game::LOCATION_TOWN_SQUARE, 1, $dude);
                Assert::true($game->doesNoonMoveBoot(Game::LOCATION_TOWN_SQUARE, $home, 1), 'TS→home boots');
                $game->globals->set(Game::MOVE_DUDE_CARD_ID, $dude->Id);

                $game->actSelectMoveDestination($home);

                $moved = $game->getCardObjectFromDb($dude->Id);
                Assert::same($home, $moved->Location, 'home');
                Assert::true($moved->Booted, 'booted');
                Assert::count(1, $game->notifsOfType('cardBooted'), 'boot notif');
            },

            'Town Square to opponent home does not boot' => function () {
                $game = $this->highNoonGame();
                $dude = $this->putDudeAtHome($game, 1);
                $game->moveCard($dude->Id, Game::LOCATION_TOWN_SQUARE, 1, $dude);
                $oppHome = $game->getPlayerHomeName(2);
                Assert::false(
                    $game->doesNoonMoveBoot(Game::LOCATION_TOWN_SQUARE, $oppHome, 1),
                    'TS→opp home free'
                );
                $game->globals->set(Game::MOVE_DUDE_CARD_ID, $dude->Id);

                $game->actSelectMoveDestination($oppHome);

                $moved = $game->getCardObjectFromDb($dude->Id);
                Assert::same($oppHome, $moved->Location, 'opp home');
                Assert::false($moved->Booted, 'no boot');
            },

            'deed to Town Square boots' => function () {
                $game = $this->highNoonGame();
                $dude = $this->putDudeAtHome($game, 1);
                $deed = $this->putDeedOnStreet($game, 1, 'left');
                $seat = $game->getDeedLocationName($deed->Id);
                $game->moveCard($dude->Id, $seat, $deed->Id, $dude);
                Assert::true(
                    $game->doesNoonMoveBoot($seat, Game::LOCATION_TOWN_SQUARE, 1),
                    'deed→TS boots'
                );
                $game->globals->set(Game::MOVE_DUDE_CARD_ID, $dude->Id);

                $game->actSelectMoveDestination(Game::LOCATION_TOWN_SQUARE);

                $moved = $game->getCardObjectFromDb($dude->Id);
                Assert::true($moved->Booted, 'booted');
                Assert::same(Game::LOCATION_TOWN_SQUARE, $moved->Location, 'TS');
            },

            'argHighNoon exposes canMoveDude and movable ids' => function () {
                $game = $this->highNoonGame();
                $args = $game->argHighNoon();
                Assert::false($args['canMoveDude'] === true, 'none yet');

                $dude = $this->putDudeAtHome($game, 1);
                $args = $game->argHighNoon();
                Assert::true($args['canMoveDude'] === true, 'can move');
                Assert::true(in_array($dude->Id, $args['movableDudeIds'], true), 'id listed');
            },

            'argHighNoon canMoveDude false when only Dude is booted' => function () {
                $game = $this->highNoonGame();
                $dude = $this->putDudeAtHome($game, 1);
                $dude->Booted = true;
                $game->updateCardObjectInDb($dude);

                $args = $game->argHighNoon();

                Assert::false($args['canMoveDude'] === true, 'no Move Dude');
                Assert::same([], $args['movableDudeIds'], 'empty list');
            },

            'argHighNoonMoveSelectDestination lists willBoot flags' => function () {
                $game = $this->highNoonGame();
                $dude = $this->putDudeAtHome($game, 1);
                $deed = $this->putDeedOnStreet($game, 1, 'left');
                $game->globals->set(Game::MOVE_DUDE_CARD_ID, $dude->Id);

                $args = $game->argHighNoonMoveSelectDestination();

                Assert::same($dude->Id, $args['dudeId'], 'dude id');
                $byLoc = [];
                foreach ($args['destinations'] as $dest) {
                    $byLoc[$dest['location']] = $dest;
                }
                Assert::true(isset($byLoc[Game::LOCATION_TOWN_SQUARE]), 'TS dest');
                Assert::false($byLoc[Game::LOCATION_TOWN_SQUARE]['willBoot'], 'TS free');
                $deedLoc = $game->getDeedLocationName($deed->Id);
                Assert::true(isset($byLoc[$deedLoc]), 'deed dest');
                Assert::false($byLoc[$deedLoc]['willBoot'], 'adjacent deed free');
                $oppHome = $game->getPlayerHomeName(2);
                Assert::true(isset($byLoc[$oppHome]), 'opp home');
                Assert::true($byLoc[$oppHome]['willBoot'], 'home→opp home boots');
            },

            'actBack from select dude clears staged id' => function () {
                $game = $this->highNoonGame();
                $dude = $this->putDudeAtHome($game, 1);
                $game->globals->set(Game::MOVE_DUDE_CARD_ID, $dude->Id);

                $game->actBack();

                Assert::same(0, (int) $game->globals->get(Game::MOVE_DUDE_CARD_ID, 0), 'cleared');
                Assert::same(['back'], $game->gamestate->transitions, 'back');
            },

            'moving onto opposing deed with influence takes control' => function () {
                $game = $this->highNoonGame();
                $dude = $this->putDudeAtHome($game, 1);
                Assert::true($dude->ModifiedInfluence > 0, 'has influence');
                $deed = $this->putDeedOnStreet($game, 2, 'left');
                Assert::same(2, (int) $deed->ControllerId, 'owner controls empty deed');
                $dest = $game->getDeedLocationName($deed->Id);
                $game->globals->set(Game::MOVE_DUDE_CARD_ID, $dude->Id);

                $game->actSelectMoveDestination($dest);

                $controlled = $game->getCardObjectFromDb($deed->Id);
                Assert::same(1, (int) $controlled->ControllerId, 'Alice controls');
                $notifs = $game->notifsOfType('deedControlChanged');
                Assert::count(1, $notifs, 'control notif');
                Assert::same(1, (int) $notifs[0]['args']['controller_id'], 'new controller');
                Assert::same(2, (int) $notifs[0]['args']['previous_controller_id'], 'old controller');
                Assert::contains('takes control', $notifs[0]['message'], 'log');
                Assert::same(
                    $controlled->getInjectCode(),
                    $notifs[0]['args']['deed_inject_code'],
                    'deed_inject_code'
                );
                Assert::same(
                    $deed->Control,
                    (int) ($notifs[0]['args']['control_by_player']['1'] ?? -1),
                    'Alice panel control'
                );
                Assert::same(
                    0,
                    (int) ($notifs[0]['args']['control_by_player']['2'] ?? -1),
                    'Bob panel control'
                );
            },

            'leaving a deed with no influence returns control to owner' => function () {
                $game = $this->highNoonGame();
                $dude = $this->putDudeAtHome($game, 1);
                $deed = $this->putDeedOnStreet($game, 2, 'right');
                $seat = $game->getDeedLocationName($deed->Id);
                $game->moveCard($dude->Id, $seat, $deed->Id, $dude);
                Assert::true($game->applyDeedControlCheck($deed->Id), 'Alice took control');
                $game->notify->messages = [];
                $game->globals->set(Game::MOVE_DUDE_CARD_ID, $dude->Id);

                $game->actSelectMoveDestination(Game::LOCATION_TOWN_SQUARE);

                $controlled = $game->getCardObjectFromDb($deed->Id);
                Assert::same(2, (int) $controlled->ControllerId, 'owner again');
                $notifs = $game->notifsOfType('deedControlChanged');
                Assert::count(1, $notifs, 'control reverts');
                Assert::same(2, (int) $notifs[0]['args']['controller_id'], 'Bob');
            },

            'zero influence at deed leaves owner in control' => function () {
                $game = $this->highNoonGame();
                // WHY 24078: moveCard now rebuilds ModifiedInfluence, so a manual
                // ModifiedInfluence=0 poke would be overwritten from printed Influence.
                $dude = $this->putDudeAtHome($game, 1, '24078');
                Assert::same(0, (int) $dude->Influence, 'printed 0 influence');
                $deed = $this->putDeedOnStreet($game, 2, 'left');
                $seat = $game->getDeedLocationName($deed->Id);
                $game->moveCard($dude->Id, $seat, $deed->Id, $dude);

                Assert::same(2, $game->resolveDeedControllerId($deed), 'owner keeps');
                Assert::false($game->applyDeedControlCheck($deed->Id), 'no change');
            },

            'tied influence at deed leaves owner in control' => function () {
                $game = $this->highNoonGame();
                $alice = $this->putDudeAtHome($game, 1);
                $bob = $this->putDudeAtHome($game, 2);
                $deed = $this->putDeedOnStreet($game, 2, 'left');
                $seat = $game->getDeedLocationName($deed->Id);
                $game->moveCard($alice->Id, $seat, $deed->Id, $alice);
                $game->moveCard($bob->Id, $seat, $deed->Id, $bob);
                Assert::same($alice->ModifiedInfluence, $bob->ModifiedInfluence, 'same influence');

                Assert::same(2, $game->resolveDeedControllerId($deed), 'tie → owner');
            },
        ];
    }
}
