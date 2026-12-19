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
 * DT2e p. 29 — Inventing Gadgets & Inventing via Card Effect:
 * - Normal Noon inventing requires an unbooted Mad Scientist at a controlled location.
 * - Inventing via card effect allows an unbooted Mad Scientist at any location allowed
 *   by the card, without needing to control that location.
 * - Card effects that say "without booting" can opt out of the unbooted requirement.
 */
final class Inventing_Test extends TestCase
{
    public function name(): string
    {
        return 'LocationTrait::getEligibleMadScientistsForPlayer (DT2e p. 29 Inventing)';
    }

    private function makeGame(): FrameworkActionsGame
    {
        $game = new FrameworkActionsGame();
        $game->seedPlayers([
            10 => ['player_name' => 'Alice', 'player_color' => 'aa0000'],
            20 => ['player_name' => 'Bob', 'player_color' => '0000aa'],
        ]);
        $game->globals->set(Game::DEALER, 10);
        $game->globals->set(Game::PHASE, Game::PHASE_HIGH_NOON);
        $game->activePlayerId = 10;
        $game->currentPlayerId = 10;

        return $game;
    }

    private function putDude(FrameworkActionsGame $game, int $controllerId, string $location, string $code): Dude
    {
        $dude = $game->createCardInLocation($code, $location, $controllerId, $controllerId);
        Assert::true($dude instanceof Dude, 'dude created');
        $game->moveCard($dude->Id, $location, 1, $dude);
        $game->updateCardObjectInDb($dude);
        $game->world->addCardToWorld($dude);

        return $dude;
    }

    private function putDeed(FrameworkActionsGame $game, int $controllerId, string $code = '24112'): Deed
    {
        $street = $game->getPlayerStreetLeftName($controllerId);
        $deed = $game->createCardInLocation($code, $street, $controllerId, $controllerId);
        Assert::true($deed instanceof Deed, 'deed created');
        $game->moveCard($deed->Id, $street, 1, $deed);
        $game->updateCardObjectInDb($deed);
        $game->world->addCardToWorld($deed);

        return $deed;
    }

    /**
     * @param list<Dude> $dudes
     * @return list<int>
     */
    private function ids(array $dudes): array
    {
        $ids = array_map(static fn(Dude $d) => $d->Id, $dudes);
        sort($ids);
        return $ids;
    }

    public function tests(): array
    {
        return [
            'Card-effect inventing (default): allows unbooted Mad Scientists at controlled and uncontrolled locations' => function () {
                $game = $this->makeGame();
                $bobDeed = $this->putDeed($game, 20);
                $bobDeedLoc = $game->getDeedLocationName($bobDeed->Id);

                $atHome = $this->putDude($game, 10, $game->getPlayerHomeName(10), '24027'); // Mad Scientist 1
                $atTown = $this->putDude($game, 10, Game::LOCATION_TOWN_SQUARE, '24027'); // uncontrolled
                $atOppDeed = $this->putDude($game, 10, $bobDeedLoc, '24027'); // opponent-controlled deed
                $booted = $this->putDude($game, 10, $game->getPlayerHomeName(10), '24027');
                $booted->Booted = true;
                $game->updateCardObjectInDb($booted);
                $nonMadSci = $this->putDude($game, 10, $game->getPlayerHomeName(10), '24095');
                $oppMadSci = $this->putDude($game, 20, $game->getPlayerHomeName(20), '24027');

                $expected = [$atHome->Id, $atTown->Id, $atOppDeed->Id];
                sort($expected);

                Assert::same(
                    $expected,
                    $this->ids($game->getEligibleMadScientistsForPlayer(10)),
                    'default includes Home, Town Square, and opponent deed; excludes booted, non-MS, opponent MS'
                );
                Assert::false(in_array($nonMadSci->Id, $expected, true), 'non-Mad Scientist excluded');
                Assert::false(in_array($oppMadSci->Id, $expected, true), 'opponent Mad Scientist excluded');
            },

            'Normal Noon inventing ($requireControlledLocation = true): restricts to controlled locations' => function () {
                $game = $this->makeGame();
                $bobDeed = $this->putDeed($game, 20);
                $bobDeedLoc = $game->getDeedLocationName($bobDeed->Id);

                $atHome = $this->putDude($game, 10, $game->getPlayerHomeName(10), '24027');
                $this->putDude($game, 10, Game::LOCATION_TOWN_SQUARE, '24027');
                $this->putDude($game, 10, $bobDeedLoc, '24027');

                Assert::same(
                    [$atHome->Id],
                    $this->ids($game->getEligibleMadScientistsForPlayer(10, true)),
                    'only Mad Scientist at controlled location is eligible for normal Noon inventing'
                );
            },

            'Card-effect inventing with $allowedLocations: restricts to card-allowed locations without requiring control' => function () {
                $game = $this->makeGame();
                $bobDeed = $this->putDeed($game, 20);
                $bobDeedLoc = $game->getDeedLocationName($bobDeed->Id);

                $this->putDude($game, 10, $game->getPlayerHomeName(10), '24027');
                $atTown = $this->putDude($game, 10, Game::LOCATION_TOWN_SQUARE, '24027');
                $atOppDeed = $this->putDude($game, 10, $bobDeedLoc, '24027');

                $expected = [$atTown->Id, $atOppDeed->Id];
                sort($expected);

                Assert::same(
                    $expected,
                    $this->ids($game->getEligibleMadScientistsForPlayer(10, false, [Game::LOCATION_TOWN_SQUARE, $bobDeedLoc])),
                    'filters to allowedLocations while still not requiring control'
                );
            },

            'Card-effect inventing without booting ($requireUnbooted = false): includes booted Mad Scientists' => function () {
                $game = $this->makeGame();
                $unbooted = $this->putDude($game, 10, Game::LOCATION_TOWN_SQUARE, '24027');
                $booted = $this->putDude($game, 10, Game::LOCATION_TOWN_SQUARE, '24027');
                $booted->Booted = true;
                $game->updateCardObjectInDb($booted);

                $expected = [$unbooted->Id, $booted->Id];
                sort($expected);

                Assert::same(
                    $expected,
                    $this->ids($game->getEligibleMadScientistsForPlayer(10, false, null, false)),
                    'includes booted Mad Scientist when $requireUnbooted = false'
                );
            },
        ];
    }
}
