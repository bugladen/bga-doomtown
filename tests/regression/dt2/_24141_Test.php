<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Dt2;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\States\dt2\State_highNoon24141;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Deed;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\dt2\_24141;
use Bga\Games\doomtown\cards\dt2\actions\Action_24141;

/**
 * Railroad Station (_24141) — Private deed:
 * Controller Noon, Boot: Move your dude from this location to another location (without booting).
 */
class _24141_Test extends TestCase
{
    public function name(): string
    {
        return '_24141 Railroad Station';
    }

    public function tests(): array
    {
        return [
            'metadata, keywords, and private seat' => fn() => $this->testMetadataAndKeywords(),
            'availability: own dude here, including booted' => fn() => $this->testAvailabilityAndTargeting(),
            'actin discovery from street and getArgs' => fn() => $this->testActinDiscoveryAndGetArgs(),
            'rejects ineligible dudes and destinations' => fn() => $this->testRejectsIneligible(),
            'resolve boots deed, moves without booting, marks Used' => fn() => $this->testResolveUnbooted(),
            'already-booted dude stays booted after the move' => fn() => $this->testResolveAlreadyBooted(),
            'control flip: new controller moves their dude' => fn() => $this->testControlFlip(),
            'nightfall clears Used' => fn() => $this->testNightfallClearsUsed(),
        ];
    }

    private function makeGame(): FrameworkActionsGame
    {
        $game = new FrameworkActionsGame();
        $game->seedPlayers([
            1 => ['player_name' => 'Alice', 'player_color' => 'aa0000'],
            2 => ['player_name' => 'Bob', 'player_color' => '0000aa'],
        ]);
        $game->globals->set(Game::DEALER, 1);
        $game->globals->set(Game::PHASE, Game::PHASE_HIGH_NOON);
        $game->globals->set(Game::PASS_COUNT, 0);
        $game->globals->set(Game::CHOSEN_ACTION, '');
        $game->activePlayerId = 1;
        $game->currentPlayerId = 1;
        $game->gamestate->transitions = [];
        $game->notify->messages = [];
        $game->eventRows = [];
        $game->players[1]['player_stash'] = 5;
        $game->players[2]['player_stash'] = 5;

        return $game;
    }

    private function putDeed(FrameworkActionsGame $game, int $ownerId, ?int $controllerId = null): _24141
    {
        $street = $game->getPlayerStreetLeftName($ownerId);
        $card = $game->createCardInLocation('24141', $street, $ownerId, $ownerId);
        $order = (int) $game->cards->countCardsInLocation($street);
        $game->moveCard($card->Id, $street, max(1, $order), $card);
        $deed = $game->getCardObjectFromDb($card->Id);
        Assert::instanceOf(_24141::class, $deed, 'Expected _24141 instance');
        $deed->Booted = false;
        $game->updateCardObjectInDb($deed);
        $game->world->addCardToWorld($deed);
        if ($controllerId !== null && $controllerId !== $ownerId) {
            $deed->ControllerId = $controllerId;
            $deed->IsUpdated = true;
            $game->updateCardObjectInDb($deed);
            $game->world->addCardToWorld($deed);
        }

        return $deed;
    }

    private function putStreetDeed(
        FrameworkActionsGame $game,
        int $ownerId,
        string $code
    ): Deed {
        $street = $game->getPlayerStreetRightName($ownerId);
        $card = $game->createCardInLocation($code, $street, $ownerId, $ownerId);
        Assert::instanceOf(Deed::class, $card, 'street deed ' . $code);
        $order = (int) $game->cards->countCardsInLocation($street);
        $game->moveCard($card->Id, $street, max(1, $order), $card);
        $deed = $game->getCardObjectFromDb($card->Id);
        Assert::instanceOf(Deed::class, $deed, 'reloaded street deed ' . $code);
        $game->world->addCardToWorld($deed);

        return $deed;
    }

    private function putDude(
        FrameworkActionsGame $game,
        int $ownerId,
        string $location,
        bool $booted = false
    ): Dude {
        $card = $game->createCardInLocation('24078', $location, $ownerId, $ownerId);
        $game->moveCard($card->Id, $location, $ownerId, $card);
        $dude = $game->getCardObjectFromDb($card->Id);
        Assert::instanceOf(Dude::class, $dude, 'Expected Dude instance');
        $dude->Booted = $booted;
        $game->updateCardObjectInDb($dude);
        $game->world->addCardToWorld($dude);

        return $dude;
    }

    private function actionOf(_24141 $deed): Action_24141
    {
        foreach ($deed->getActions() as $action) {
            if ($action instanceof Action_24141) {
                return $action;
            }
        }
        Assert::true(false, 'Action_24141 missing');
        throw new \RuntimeException('unreachable');
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function notificationsByType(FrameworkActionsGame $game, string $type): array
    {
        return array_values(array_filter(
            $game->notify->messages,
            static fn(array $m) => ($m['type'] ?? '') === $type
        ));
    }

    private function testMetadataAndKeywords(): void
    {
        $game = $this->makeGame();
        $deed = $this->putDeed($game, 1);

        Assert::same('24141', $deed->Code, 'Code');
        Assert::same(141, $deed->Number, 'Number');
        Assert::same('24141.jpg', $deed->Image, 'Image');
        Assert::same('Diams', $deed->Suit, 'Suit');
        Assert::same(13, $deed->Rank, 'Rank');
        Assert::same('Diams13', $deed->Value, 'Value');
        Assert::same(3, $deed->Cost, 'Cost');
        Assert::same(1, $deed->Control, 'Control');
        Assert::same(2, $deed->Production, 'Production');
        Assert::true($deed->hasKeyword('Private'), 'Railroad Station is Private');
        Assert::true($game->isPrivateLocation($game->getDeedLocationName($deed->Id)), 'deed seat is Private');

        $props = $deed->getPropertyArray($game);
        Assert::count(1, $props['actions'] ?? [], 'hover exposes 1 action');
        Assert::true((bool) ($props['actions'][0]['available'] ?? false), 'action starts available');
    }

    private function testAvailabilityAndTargeting(): void
    {
        $game = $this->makeGame();
        $deed = $this->putDeed($game, 1);
        $action = $this->actionOf($deed);
        $seat = $game->getDeedLocationName($deed->Id);

        Assert::false($action->isAvailableToPlayer(1, $game), 'unavailable with no dude here');

        $away = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE);
        Assert::false(
            $this->actionOf($game->getCardObjectFromDb($deed->Id))->isAvailableToPlayer(1, $game),
            'your dude elsewhere is not at this location'
        );

        $oppHere = $this->putDude($game, 2, $seat);
        Assert::false(
            $this->actionOf($game->getCardObjectFromDb($deed->Id))->isAvailableToPlayer(1, $game),
            'opponent dude at this location is not yours'
        );

        $here = $this->putDude($game, 1, $seat);
        $action = $this->actionOf($game->getCardObjectFromDb($deed->Id));
        $ids = $action->getEligibleDudeIds($game, $game->getCardObjectFromDb($deed->Id), 1);
        Assert::true(in_array($here->Id, $ids, true), 'your dude at this location is eligible');
        Assert::false(in_array($away->Id, $ids, true), 'your dude in Town Square is not eligible');
        Assert::false(in_array($oppHere->Id, $ids, true), 'opponent dude here is not eligible');
        Assert::true($action->isAvailableToPlayer(1, $game), 'available to controller');
        Assert::false($action->isAvailableToPlayer(2, $game), 'unavailable to non-controller');

        $destinations = $action->getDestinations($game, $game->getCardObjectFromDb($deed->Id), 1);
        Assert::true(count($destinations) > 0, 'destinations exist');
        $destLocs = array_map(static fn(array $d) => $d['location'], $destinations);
        Assert::false(in_array($seat, $destLocs, true), 'current seat is not a destination');
        Assert::true(in_array(Game::LOCATION_TOWN_SQUARE, $destLocs, true), 'Town Square is a destination');
        Assert::true(in_array($game->getPlayerHomeName(1), $destLocs, true), 'own Home is a destination');
        Assert::true(in_array($game->getPlayerHomeName(2), $destLocs, true), 'opponent Home is a destination');
        foreach ($destinations as $dest) {
            Assert::false((bool) $dest['willBoot'], 'Railroad Station never boots the moved dude');
        }

        $here->Booted = true;
        $game->updateCardObjectInDb($here);
        $game->world->addCardToWorld($here);
        $idsBooted = $this->actionOf($game->getCardObjectFromDb($deed->Id))
            ->getEligibleDudeIds($game, $game->getCardObjectFromDb($deed->Id), 1);
        Assert::true(in_array($here->Id, $idsBooted, true), 'booted dude at this location stays eligible');
        Assert::true(
            $this->actionOf($game->getCardObjectFromDb($deed->Id))->isAvailableToPlayer(1, $game),
            'available when the only eligible dude is already booted'
        );

        $deed->Booted = true;
        $game->updateCardObjectInDb($deed);
        $game->world->addCardToWorld($deed);
        Assert::false(
            $this->actionOf($game->getCardObjectFromDb($deed->Id))->isAvailableToPlayer(1, $game),
            'unavailable when deed is booted'
        );

        foreach ([
            $game->getPlayerHandName(1),
            $game->getPlayerDeckName(1),
            $game->getPlayerDiscardName(1),
        ] as $outOfPlayLocation) {
            $out = $game->createCardInLocation('24141', $outOfPlayLocation, 1, 1);
            Assert::instanceOf(_24141::class, $out, 'deed in ' . $outOfPlayLocation);
            Assert::false($out->isInPlay(), 'not in play: ' . $outOfPlayLocation);
            Assert::false(
                $this->actionOf($out)->isAvailableToPlayer(1, $game),
                'action unavailable in ' . $outOfPlayLocation
            );
        }
    }

    private function testActinDiscoveryAndGetArgs(): void
    {
        $game = $this->makeGame();
        $deed = $this->putDeed($game, 1);
        $here = $this->putDude($game, 1, $game->getDeedLocationName($deed->Id));
        $action = $this->actionOf($deed);

        $found = false;
        foreach ($game->getAvailableNoonActionsForPlayer(1) as $entry) {
            if ($entry['action'] instanceof Action_24141 && $entry['action']->Id === $action->Id) {
                $found = true;
            }
        }
        Assert::true($found, 'Action_24141 discovered in Actin from the street');

        $game->actHighNoonActinChosen($action->Id);
        Assert::same(['24141'], $game->gamestate->transitions, 'Actin chosen transitions to 24141');

        $state = new State_highNoon24141($game);
        $args = $state->getArgs();
        Assert::same([$here->Id], $args['actinDudeIds'], 'eligible ids in state args');
        Assert::same($deed->Id, $args['deedId'], 'deedId in state args');
        Assert::true(count($args['destinations']) > 0, 'destinations in state args');
        Assert::false(array_key_exists('hand', $args), 'no public hand leak');
    }

    private function testRejectsIneligible(): void
    {
        $game = $this->makeGame();
        $deed = $this->putDeed($game, 1);
        $seat = $game->getDeedLocationName($deed->Id);
        $action = $this->actionOf($deed);

        $legal = $this->putDude($game, 1, $seat);
        $away = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE);
        $opp = $this->putDude($game, 2, $seat);
        $handDude = $game->createCardInLocation('24078', $game->getPlayerHandName(1), 1, 1);

        $rejectedDudes = [
            'your dude elsewhere' => $away->Id,
            'opponent dude here' => $opp->Id,
            'hand dude' => $handDude->Id,
        ];
        foreach ($rejectedDudes as $label => $dudeId) {
            $threw = false;
            try {
                $action->resolveNoonMove($game, $dudeId, Game::LOCATION_TOWN_SQUARE);
            } catch (UserException) {
                $threw = true;
            }
            Assert::true($threw, "resolveNoonMove must reject {$label}");
        }

        $rejectedDest = [
            'same seat' => $seat,
            'invalid location' => 'NotALocation',
        ];
        foreach ($rejectedDest as $label => $location) {
            $threw = false;
            try {
                $action->resolveNoonMove($game, $legal->Id, $location);
            } catch (UserException) {
                $threw = true;
            }
            Assert::true($threw, "resolveNoonMove must reject {$label}");
        }

        $freshDeed = $game->getCardObjectFromDb($deed->Id);
        Assert::false($freshDeed->Booted, 'rejections never boot the deed');
        Assert::false($freshDeed->getActions()[0]->Used, 'rejections never mark Used');
        Assert::same($seat, $game->getCardObjectFromDb($legal->Id)->Location, 'legal dude stays put');
    }

    private function testResolveUnbooted(): void
    {
        $game = $this->makeGame();
        $deed = $this->putDeed($game, 1);
        $other = $this->putStreetDeed($game, 1, '24113');
        $dest = $game->getDeedLocationName($other->Id);
        $dude = $this->putDude($game, 1, $game->getDeedLocationName($deed->Id), false);
        $action = $this->actionOf($deed);

        $game->notify->messages = [];
        $action->resolveNoonMove($game, $dude->Id, $dest);

        $freshDeed = $game->getCardObjectFromDb($deed->Id);
        $freshDude = $game->getCardObjectFromDb($dude->Id);
        Assert::true($freshDeed->Booted, 'deed booted as the Controller Noon cost');
        Assert::same($dest, $freshDude->Location, 'dude moved to the chosen deed');
        Assert::false($freshDude->Booted, 'unbooted dude stays unbooted');
        Assert::true($freshDeed->getActions()[0]->Used, 'Action marked Used');
        Assert::false($freshDeed->getPropertyArray($game)['actions'][0]['available'], 'hover shows Used');

        $bootNotifs = $this->notificationsByType($game, 'cardBooted');
        Assert::count(1, $bootNotifs, 'exactly one cardBooted for the deed');
        Assert::same($deed->Id, $bootNotifs[0]['args']['card_id'] ?? $bootNotifs[0]['args']['id'] ?? 0, 'booted card is the deed');

        $moveNotifs = $this->notificationsByType($game, 'moveDude');
        Assert::count(1, $moveNotifs, 'moveDude emitted');
        Assert::same($dude->Id, $moveNotifs[0]['args']['card_id'], 'moved card_id');
        Assert::same($dest, $moveNotifs[0]['args']['to_location'], 'moved to_location');
        Assert::false((bool) $moveNotifs[0]['args']['booted'], 'moved dude booted flag');

        $genericBootMessages = array_values(array_filter(
            $game->notify->messages,
            static fn(array $m): bool => ($m['type'] ?? '') === 'message'
                && str_contains((string) ($m['message'] ?? ''), 'boots')
        ));
        Assert::count(0, $genericBootMessages, 'no duplicate generic boots message');

        $usedNotifs = array_values(array_filter(
            $game->notify->messages,
            static fn(array $m): bool => $m['type'] === 'actionUsed' && ($m['args']['used'] ?? null) === true
        ));
        Assert::count(1, $usedNotifs, 'actionUsed(used: true) emitted');
    }

    private function testResolveAlreadyBooted(): void
    {
        $game = $this->makeGame();
        $deed = $this->putDeed($game, 1);
        $dude = $this->putDude($game, 1, $game->getDeedLocationName($deed->Id), true);
        $this->actionOf($deed)->resolveNoonMove($game, $dude->Id, Game::LOCATION_TOWN_SQUARE);

        $freshDude = $game->getCardObjectFromDb($dude->Id);
        Assert::same(Game::LOCATION_TOWN_SQUARE, $freshDude->Location, 'booted dude moved to Town Square');
        Assert::true($freshDude->Booted, 'already-booted dude remains booted');
        Assert::true($game->getCardObjectFromDb($deed->Id)->Booted, 'deed still boots as cost');
    }

    private function testControlFlip(): void
    {
        $game = $this->makeGame();
        $deed = $this->putDeed($game, 1, 2);
        $seat = $game->getDeedLocationName($deed->Id);
        $aliceDude = $this->putDude($game, 1, $seat);
        $bobDude = $this->putDude($game, 2, $seat);

        $action = $this->actionOf($game->getCardObjectFromDb($deed->Id));
        Assert::false($action->isAvailableToPlayer(1, $game), 'former controller cannot use the deed');
        Assert::true($action->isAvailableToPlayer(2, $game), 'new controller can use the deed');

        $ids = $action->getEligibleDudeIds($game, $game->getCardObjectFromDb($deed->Id), 2);
        Assert::true(in_array($bobDude->Id, $ids, true), 'new controller moves their dude');
        Assert::false(in_array($aliceDude->Id, $ids, true), 'original owner dude is not yours for the new controller');

        $game->activePlayerId = 2;
        $game->currentPlayerId = 2;
        $action->resolveNoonMove($game, $bobDude->Id, $game->getPlayerHomeName(2));

        Assert::same($game->getPlayerHomeName(2), $game->getCardObjectFromDb($bobDude->Id)->Location, 'Bob dude moved home');
        Assert::same($seat, $game->getCardObjectFromDb($aliceDude->Id)->Location, 'Alice dude stays');
        Assert::true($game->getCardObjectFromDb($deed->Id)->Booted, 'deed booted by the new controller');
    }

    private function testNightfallClearsUsed(): void
    {
        $game = $this->makeGame();
        $deed = $this->putDeed($game, 1);
        $dude = $this->putDude($game, 1, $game->getDeedLocationName($deed->Id));
        $this->actionOf($deed)->resolveNoonMove($game, $dude->Id, Game::LOCATION_TOWN_SQUARE);

        $game->world->queueEvent(EventFactory::createNightfallRefreshEvent(1));
        $game->world->runEvents(true);

        $afterDeed = $game->getCardObjectFromDb($deed->Id);
        Assert::true($afterDeed instanceof _24141, 'deed reloaded after Nightfall');
        Assert::false($afterDeed->getActions()[0]->Used, 'Nightfall clears Used');
        Assert::true((bool) ($afterDeed->getPropertyArray($game)['actions'][0]['available'] ?? false), 'hover shows available again');
    }
}
