<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Dt2;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\States\dt2\State_highNoon24121;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Deed;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\Goods;
use Bga\Games\doomtown\cards\dt2\_24121;
use Bga\Games\doomtown\cards\dt2\actions\Action_24121;

/**
 * Nickel Night Inn (_24121) — Private Saloon deed:
 * Controller Noon, Boot: Boot a dude with a value of 3 or less at a nearby location.
 */
class _24121_Test extends TestCase
{
    public function name(): string
    {
        return '_24121 Nickel Night Inn';
    }

    public function tests(): array
    {
        return [
            'metadata, keywords, and private seat' => fn() => $this->testMetadataAndKeywords(),
            'nearby, value, boot, and controller availability' => fn() => $this->testAvailabilityAndTargeting(),
            'Tusk and Cattle Market change card-effect value' => fn() => $this->testCardEffectValueGates(),
            'actin discovery from street and getArgs' => fn() => $this->testActinDiscoveryAndGetArgs(),
            'rejects ineligible dudes' => fn() => $this->testRejectsIneligibleDudes(),
            'resolve boots deed and dude, marks Used' => fn() => $this->testResolve(),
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
        $game->activePlayerId = 1;
        $game->currentPlayerId = 1;
        $game->gamestate->transitions = [];
        $game->notify->messages = [];
        $game->eventRows = [];
        $game->players[1]['player_stash'] = 5;
        $game->players[2]['player_stash'] = 5;

        return $game;
    }

    private function putDeed(FrameworkActionsGame $game, int $ownerId, ?int $controllerId = null): _24121
    {
        $street = $game->getPlayerStreetLeftName($ownerId);
        $card = $game->createCardInLocation('24121', $street, $ownerId, $ownerId);
        $order = (int) $game->cards->countCardsInLocation($street);
        $game->moveCard($card->Id, $street, max(1, $order), $card);
        $deed = $game->getCardObjectFromDb($card->Id);
        Assert::instanceOf(_24121::class, $deed, 'Expected _24121 instance');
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
        $street = $game->getPlayerStreetLeftName($ownerId);
        $card = $game->createCardInLocation($code, $street, $ownerId, $ownerId);
        Assert::instanceOf(Deed::class, $card, 'street deed ' . $code);
        $order = (int) $game->cards->countCardsInLocation($street);
        $game->moveCard($card->Id, $street, max(1, $order), $card);
        $deed = $game->getCardObjectFromDb($card->Id);
        Assert::instanceOf(Deed::class, $deed, 'reloaded street deed ' . $code);
        $game->world->addCardToWorld($deed);

        return $deed;
    }

    /**
     * Allie Hensman (_24078) is printed value 1; Asakichi Cooke (_24015) is 3;
     * Erik Samson (_24070) is 6.
     */
    private function putDude(
        FrameworkActionsGame $game,
        int $ownerId,
        string $location,
        string $code = '24078'
    ): Dude {
        $card = $game->createCardInLocation($code, $location, $ownerId, $ownerId);
        $game->moveCard($card->Id, $location, $ownerId, $card);
        $dude = $game->getCardObjectFromDb($card->Id);
        Assert::instanceOf(Dude::class, $dude, 'Expected Dude instance');
        $dude->Booted = false;
        $game->updateCardObjectInDb($dude);
        $game->world->addCardToWorld($dude);

        return $dude;
    }

    private function attachTusk(FrameworkActionsGame $game, Dude $host): Goods
    {
        $goods = $game->createCardInLocation(
            '24154',
            $game->getDudeAttachmentLocationName($host->Id),
            (int) $host->ControllerId,
            (int) $host->ControllerId
        );
        Assert::instanceOf(Goods::class, $goods, 'Tusk');
        $game->refreshDudeAttachmentBonuses($host, $goods->Id);
        $game->world->addCardToWorld($goods);

        return $goods;
    }

    private function actionOf(_24121 $deed): Action_24121
    {
        foreach ($deed->getActions() as $action) {
            if ($action instanceof Action_24121) {
                return $action;
            }
        }
        Assert::true(false, 'Action_24121 missing');
        throw new \RuntimeException('unreachable');
    }

    /**
     * @return list<int>
     */
    private function eligibleIds(Action_24121 $action, FrameworkActionsGame $game): array
    {
        return array_map(
            static fn(Dude $dude) => $dude->Id,
            $action->getEligibleTargets($game)
        );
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

        Assert::same('24121', $deed->Code, 'Code');
        Assert::same(121, $deed->Number, 'Number');
        Assert::same('24121.jpg', $deed->Image, 'Image');
        Assert::same('Diams', $deed->Suit, 'Suit');
        Assert::same(6, $deed->Rank, 'Rank');
        Assert::same('Diams6', $deed->Value, 'Value');
        Assert::same(4, $deed->Cost, 'Cost');
        Assert::same(1, $deed->Control, 'Control');
        Assert::same(2, $deed->Production, 'Production');
        Assert::true($deed->hasKeyword('Private'), 'Nickel Night Inn is Private');
        Assert::true($deed->hasKeyword('Saloon'), 'Nickel Night Inn is Saloon');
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

        Assert::false($action->isAvailableToPlayer(1, $game), 'unavailable with no nearby low-value dude');

        $farDude = $this->putDude($game, 2, $game->getPlayerHomeName(2));
        Assert::false($action->isAvailableToPlayer(1, $game), 'opponent Home is not nearby');

        $hereDude = $this->putDude($game, 1, $seat, '24078');
        $homeDude = $this->putDude($game, 1, $game->getPlayerHomeName(1), '24015');
        $tsOpp = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24078');
        $highValue = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE, '24070');

        $ids = $this->eligibleIds($this->actionOf($game->getCardObjectFromDb($deed->Id)), $game);
        Assert::true(in_array($hereDude->Id, $ids, true), 'dude at this deed is nearby');
        Assert::true(in_array($homeDude->Id, $ids, true), 'value 3 dude at adjacent Home is nearby');
        Assert::true(in_array($tsOpp->Id, $ids, true), 'opposing dude at Town Square is nearby');
        Assert::false(in_array($farDude->Id, $ids, true), 'dude at opponent Home is not nearby');
        Assert::false(in_array($highValue->Id, $ids, true), 'value 6 dude is too high');

        Assert::true($action->isAvailableToPlayer(1, $game), 'available to controller');
        Assert::false($action->isAvailableToPlayer(2, $game), 'unavailable to non-controller');

        $hereDude->Booted = true;
        $game->updateCardObjectInDb($hereDude);
        $game->world->addCardToWorld($hereDude);
        $idsAfterBoot = $this->eligibleIds($this->actionOf($game->getCardObjectFromDb($deed->Id)), $game);
        Assert::false(in_array($hereDude->Id, $idsAfterBoot, true), 'already-booted dude is not a boot target');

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
            $out = $game->createCardInLocation('24121', $outOfPlayLocation, 1, 1);
            Assert::instanceOf(_24121::class, $out, 'deed in ' . $outOfPlayLocation);
            Assert::false($out->isInPlay(), 'not in play: ' . $outOfPlayLocation);
            Assert::false(
                $this->actionOf($out)->isAvailableToPlayer(1, $game),
                'action unavailable in ' . $outOfPlayLocation
            );
        }
    }

    private function testCardEffectValueGates(): void
    {
        $game = $this->makeGame();
        $deed = $this->putDeed($game, 1);
        $action = $this->actionOf($deed);

        $ownLow = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE, '24078');
        $this->attachTusk($game, $ownLow);
        $idsOwn = $this->eligibleIds($this->actionOf($game->getCardObjectFromDb($deed->Id)), $game);
        Assert::true(in_array($ownLow->Id, $idsOwn, true), 'Tusk does not raise value for own controller');

        $oppLow = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24078');
        $this->attachTusk($game, $oppLow);
        Assert::same(
            6,
            $oppLow->getValueForCardEffect($game, 1),
            'opposing Tusk host is value 6 for the Inn controller'
        );
        $idsOpp = $this->eligibleIds($this->actionOf($game->getCardObjectFromDb($deed->Id)), $game);
        Assert::false(in_array($oppLow->Id, $idsOpp, true), 'Tusk +5 makes opposing value 1 illegal');

        $market = $this->putStreetDeed($game, 1, '24122');
        $marketSeat = $game->getDeedLocationName($market->Id);
        Assert::true(
            $game->areLocationsAdjacent($game->getDeedLocationName($deed->Id), $marketSeat),
            'second StreetLeft deed is adjacent to the Inn'
        );
        $marketDude = $this->putDude($game, 1, $marketSeat, '24078');
        $marketDude->getInPlayValue($game);
        Assert::same(4, (int) $game->getCardObjectFromDb($marketDude->Id)->ModifiedValue, 'Cattle Market +3 value');
        $idsMarket = $this->eligibleIds($this->actionOf($game->getCardObjectFromDb($deed->Id)), $game);
        Assert::false(in_array($marketDude->Id, $idsMarket, true), 'location +3 value pushes printed 1 over 3');
    }

    private function testActinDiscoveryAndGetArgs(): void
    {
        $game = $this->makeGame();
        $deed = $this->putDeed($game, 1);
        $target = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24078');
        $action = $this->actionOf($deed);

        $found = false;
        foreach ($game->getAvailableNoonActionsForPlayer(1) as $entry) {
            if ($entry['action'] instanceof Action_24121 && $entry['action']->Id === $action->Id) {
                $found = true;
            }
        }
        Assert::true($found, 'Action_24121 discovered in Actin from the street');

        $game->actHighNoonActinChosen($action->Id);
        Assert::same(['24121'], $game->gamestate->transitions, 'Actin chosen transitions to 24121');

        $state = new State_highNoon24121($game);
        $args = $state->getArgs();
        Assert::same([$target->Id], $args['actinDudeIds'], 'eligible ids in state args');
        Assert::same($deed->Id, $args['deedId'], 'deedId in state args');
        Assert::false(array_key_exists('hand', $args), 'no public hand leak');
    }

    private function testRejectsIneligibleDudes(): void
    {
        $game = $this->makeGame();
        $deed = $this->putDeed($game, 1);
        $seat = $game->getDeedLocationName($deed->Id);
        $action = $this->actionOf($deed);

        $legal = $this->putDude($game, 1, $seat, '24078');
        $far = $this->putDude($game, 2, $game->getPlayerHomeName(2), '24078');
        $high = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE, '24070');
        $booted = $this->putDude($game, 1, $seat, '24015');
        $booted->Booted = true;
        $game->updateCardObjectInDb($booted);
        $game->world->addCardToWorld($booted);
        $handDude = $game->createCardInLocation('24078', $game->getPlayerHandName(1), 1, 1);

        $rejected = [
            'dude at opponent Home' => $far->Id,
            'value 6 dude' => $high->Id,
            'already-booted dude' => $booted->Id,
            'hand dude' => $handDude->Id,
        ];
        foreach ($rejected as $label => $dudeId) {
            $threw = false;
            try {
                $action->resolveBootDude($game, $dudeId);
            } catch (UserException) {
                $threw = true;
            }
            Assert::true($threw, "resolveBootDude must reject {$label}");
        }

        $freshDeed = $game->getCardObjectFromDb($deed->Id);
        Assert::false($freshDeed->Booted, 'rejections never boot the deed');
        Assert::false($freshDeed->getActions()[0]->Used, 'rejections never mark Used');
        Assert::false((bool) $game->getCardObjectFromDb($legal->Id)->Booted, 'legal dude untouched');
    }

    private function testResolve(): void
    {
        $game = $this->makeGame();
        $deed = $this->putDeed($game, 1);
        $target = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24078');
        $action = $this->actionOf($deed);

        $game->notify->messages = [];
        $action->resolveBootDude($game, $target->Id);

        $freshDeed = $game->getCardObjectFromDb($deed->Id);
        $freshDude = $game->getCardObjectFromDb($target->Id);
        Assert::true($freshDeed->Booted, 'deed booted as the Controller Noon cost');
        Assert::true($freshDude->Booted, 'chosen dude booted as the effect');
        Assert::true($freshDeed->getActions()[0]->Used, 'Action marked Used');
        Assert::false($freshDeed->getPropertyArray($game)['actions'][0]['available'], 'hover shows Used');

        $bootNotifs = $this->notificationsByType($game, 'cardBooted');
        Assert::count(2, $bootNotifs, 'one cardBooted for the deed and one for the dude');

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

    private function testNightfallClearsUsed(): void
    {
        $game = $this->makeGame();
        $deed = $this->putDeed($game, 1);
        $target = $this->putDude($game, 1, $game->getDeedLocationName($deed->Id), '24078');
        $this->actionOf($deed)->resolveBootDude($game, $target->Id);

        $game->world->queueEvent(EventFactory::createNightfallRefreshEvent(1));
        $game->world->runEvents(true);

        $afterDeed = $game->getCardObjectFromDb($deed->Id);
        Assert::true($afterDeed instanceof _24121, 'deed reloaded after Nightfall');
        Assert::false($afterDeed->getActions()[0]->Used, 'Nightfall clears Used');
        Assert::true((bool) ($afterDeed->getPropertyArray($game)['actions'][0]['available'] ?? false), 'hover shows available again');
    }
}
