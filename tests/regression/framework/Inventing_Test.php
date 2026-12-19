<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Framework;

use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Deed;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\Goods;
use Bga\GameFramework\UserException;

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

            'argHighNoon exposes canInventGadget only with affordable Gadget + controlled unbooted Mad Scientist' => function () {
                $game = $this->makeGame();
                $game->DbQuery('UPDATE player SET player_stash = 10 WHERE player_id = 10');
                // Put a Gadget Goods (_24150 = Gadget 3, cost 2) in Alice's hand.
                $gadget = $game->createCardInLocation('24150', $game->getPlayerHandName(10), 10, 10);

                // No Mad Scientist yet -> false.
                $args = $game->argHighNoon();
                Assert::false($args['canInventGadget'], 'false without Mad Scientist');

                // Mad Scientist in Town Square (uncontrolled) -> still false.
                $this->putDude($game, 10, Game::LOCATION_TOWN_SQUARE, '24027');
                $args = $game->argHighNoon();
                Assert::false($args['canInventGadget'], 'false when Mad Scientist is at uncontrolled location');

                // Mad Scientist at Home (controlled) -> true!
                $this->putDude($game, 10, $game->getPlayerHomeName(10), '24027');
                $args = $game->argHighNoon();
                Assert::true($args['canInventGadget'], 'true with Gadget + controlled Mad Scientist');
                Assert::same([$gadget->Id], $args['_private'][10]['inventableGadgetIds'], 'lists gadget id');
            },

            'Inventing Gadget Goods (success): pays GR, boots Mad Scientist, attaches to inventor' => function () {
                $game = $this->makeGame();
                $game->DbQuery('UPDATE player SET player_stash = 10 WHERE player_id = 10');
                $inventor = $this->putDude($game, 10, $game->getPlayerHomeName(10), '24027'); // Mad Scientist 1
                $gadget = $game->createCardInLocation('24150', $game->getPlayerHandName(10), 10, 10); // Gadget 3
                Assert::true($gadget instanceof Goods, 'gadget goods');
                $cost = (int) ($gadget->Cost ?? 0);

                // Seed deck with high-value card (Rank >= 3 so 1 + Rank >= 3 succeeds).
                $pullCard = $game->createCardInLocation('24095', $game->getPlayerDeckName(10), 10, 10);
                $game->moveCard($pullCard->Id, $game->getPlayerDeckName(10), 1, $pullCard);

                $game->actInventGadget();
                Assert::same(['inventGadget'], $game->gamestate->transitions, 'enters select gadget');

                $game->actSelectInventGadget($gadget->Id);
                Assert::same($gadget->Id, (int) $game->globals->get(Game::INVENT_GADGET_CARD_ID, 0), 'staged gadget');

                $game->actConfirmInventGadget($inventor->Id);

                Assert::same(10 - $cost, (int) $game->getUniqueValueFromDB('SELECT player_stash FROM player WHERE player_id = 10'), 'paid ghost rock');
                $inventorAfter = $game->getCardObjectFromDb($inventor->Id);
                Assert::true($inventorAfter instanceof Dude && $inventorAfter->Booted, 'inventor booted');
                $gadgetAfter = $game->getCardObjectFromDb($gadget->Id);
                Assert::same(
                    $game->getDudeAttachmentLocationName($inventor->Id),
                    $gadgetAfter->Location,
                    'gadget attached to inventor'
                );
                Assert::same(0, (int) $game->globals->get(Game::INVENT_GADGET_CARD_ID, 0), 'staging cleared');
            },

            'Inventing Gadget Goods (failure): pays GR, boots Mad Scientist, discards Gadget' => function () {
                $game = $this->makeGame();
                $game->DbQuery('UPDATE player SET player_stash = 10 WHERE player_id = 10');
                $inventor = $this->putDude($game, 10, $game->getPlayerHomeName(10), '24028'); // Mad Scientist 0
                $gadget = $game->createCardInLocation('24171', $game->getPlayerHandName(10), 10, 10); // Gadget 9
                $cost = (int) ($gadget->Cost ?? 0);

                // Seed deck with low-value card (Rank < 9 so 0 + Rank < 9 fails).
                $pullCard = $game->createCardInLocation('24027', $game->getPlayerDeckName(10), 10, 10); // 2 of Spades
                $game->moveCard($pullCard->Id, $game->getPlayerDeckName(10), 1, $pullCard);

                $game->globals->set(Game::INVENT_GADGET_CARD_ID, $gadget->Id);
                $game->actConfirmInventGadget($inventor->Id);

                Assert::same(10 - $cost, (int) $game->getUniqueValueFromDB('SELECT player_stash FROM player WHERE player_id = 10'), 'ghost rock still spent on failure');
                $inventorAfter = $game->getCardObjectFromDb($inventor->Id);
                Assert::true($inventorAfter instanceof Dude && $inventorAfter->Booted, 'inventor booted on failure');
                $gadgetAfter = $game->getCardObjectFromDb($gadget->Id);
                Assert::same($game->getPlayerDiscardName(10), $gadgetAfter->Location, 'gadget discarded on failure');
            },

            'Inventing Gadget Dude (success): enters play at inventor location (not Home)' => function () {
                $game = $this->makeGame();
                $game->DbQuery('UPDATE player SET player_stash = 15 WHERE player_id = 10');
                $deed = $this->putDeed($game, 10);
                $deedLoc = $game->getDeedLocationName($deed->Id);
                $inventor = $this->putDude($game, 10, $deedLoc, '24029'); // Mad Scientist 2 at own deed
                $gadgetDude = $game->createCardInLocation('24037', $game->getPlayerHandName(10), 10, 10); // POST-A-TRON Gadget 6
                Assert::true($gadgetDude instanceof Dude, 'gadget dude');

                // Seed deck with high-value card (2 + Rank >= 6).
                $pullCard = $game->createCardInLocation('24095', $game->getPlayerDeckName(10), 10, 10);
                $game->moveCard($pullCard->Id, $game->getPlayerDeckName(10), 1, $pullCard);

                $game->globals->set(Game::INVENT_GADGET_CARD_ID, $gadgetDude->Id);
                $game->actConfirmInventGadget($inventor->Id);

                $after = $game->getCardObjectFromDb($gadgetDude->Id);
                Assert::same($deedLoc, $after->Location, 'Gadget Dude enters at inventor location');
                Assert::false($after->Booted, 'Gadget Dude enters unbooted');
            },

            'Inventing Gadget rejects Mad Scientist at uncontrolled location' => function () {
                $game = $this->makeGame();
                $game->DbQuery('UPDATE player SET player_stash = 10 WHERE player_id = 10');
                $atTown = $this->putDude($game, 10, Game::LOCATION_TOWN_SQUARE, '24027');
                $gadget = $game->createCardInLocation('24150', $game->getPlayerHandName(10), 10, 10);

                $game->globals->set(Game::INVENT_GADGET_CARD_ID, $gadget->Id);
                Assert::throws(
                    fn() => $game->actConfirmInventGadget($atTown->Id),
                    'location you control',
                    'uncontrolled location rejected for normal Noon inventing'
                );
            },
        ];
    }
}
