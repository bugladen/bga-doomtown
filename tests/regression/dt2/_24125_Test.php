<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Dt2;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States\dt2\State_highNoon24125;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\dt2\_24125;
use Bga\Games\doomtown\cards\dt2\actions\Action_24125;

/**
 * Circle M Ranch (_24125) — Private • Ranch deed:
 * Controller Noon, Boot: If you have 3 or fewer cards in your hand, draw a card.
 */
class _24125_Test extends TestCase
{
    public function name(): string
    {
        return '_24125 Circle M Ranch';
    }

    public function tests(): array
    {
        return [
            'metadata, keywords, and private seat' => fn() => $this->testMetadataAndKeywords(),
            'availability gates (hand size, piles, booted, controller)' => fn() => $this->testAvailabilityGates(),
            'actin discovery from street' => fn() => $this->testActinDiscoveryFromStreet(),
            'resolve boots, marks used, draws, and nightfall refreshes' => fn() => $this->testResolveAndNightfallRefresh(),
            'empty deck reshuffles discard then draws' => fn() => $this->testReshuffleDiscardThenDraw(),
            'rejects resolve when hand has more than 3 cards' => fn() => $this->testRejectsWhenHandTooLarge(),
            'State_highNoon24125 getArgs()' => fn() => $this->testGetArgs(),
        ];
    }

    private function makeGame(): FrameworkActionsGame
    {
        $game = new FrameworkActionsGame();
        $game->seedPlayers([
            1 => ['player_name' => 'Alice', 'player_color' => 'aa0000'],
            2 => ['player_name' => 'Bob', 'player_color' => '0000aa'],
        ]);
        $game->globals->set(Game::DEALER, 2);
        $game->globals->set(Game::PHASE, Game::PHASE_HIGH_NOON);
        $game->globals->set(Game::PASS_COUNT, 0);
        $game->activePlayerId = 1;
        $game->currentPlayerId = 1;
        $game->gamestate->transitions = [];
        $game->notify->messages = [];
        $game->eventRows = [];

        return $game;
    }

    private function putDeed(FrameworkActionsGame $game, int $ownerId, ?int $controllerId = null): _24125
    {
        $street = $game->getPlayerStreetLeftName($ownerId);
        $deed = $game->createCardInLocation('24125', $street, $ownerId, $ownerId);
        Assert::true($deed instanceof _24125, 'expected _24125 instance');
        if ($controllerId !== null) {
            $deed->ControllerId = $controllerId;
            $deed->IsUpdated = true;
            $game->updateCardObjectInDb($deed);
        }
        $game->world->addCardToWorld($deed);

        return $deed;
    }

    private function putHandCards(FrameworkActionsGame $game, int $playerId, int $count): void
    {
        for ($i = 0; $i < $count; $i++) {
            $game->createCardInLocation('24156', $game->getPlayerHandName($playerId), $playerId, $playerId);
        }
    }

    private function putDeckCard(FrameworkActionsGame $game, int $playerId): object
    {
        return $game->createCardInLocation('24156', $game->getPlayerDeckName($playerId), $playerId, $playerId);
    }

    private function testMetadataAndKeywords(): void
    {
        $game = $this->makeGame();
        $deed = $this->putDeed($game, 1);

        Assert::same('24125', $deed->Code, 'Code');
        Assert::same(125, $deed->Number, 'Number');
        Assert::same('24125.jpg', $deed->Image, 'Image');
        Assert::same(3, $deed->Cost, 'Cost');
        Assert::same(1, $deed->Control, 'Control');
        Assert::same(1, $deed->ModifiedControl, 'ModifiedControl');
        Assert::same(2, $deed->Production, 'Production');
        Assert::same(2, $deed->ModifiedProduction, 'ModifiedProduction');
        Assert::same(8, $deed->Rank, 'Rank');
        Assert::same('Diams8', $deed->Value, 'Value');
        Assert::true($deed->hasKeyword('Private'), 'Circle M Ranch is Private');
        Assert::true($deed->hasKeyword('Ranch'), 'Circle M Ranch is a Ranch');
        Assert::false($deed->hasKeyword('Out of Town'), 'Circle M Ranch is in-town');
        Assert::true($game->isPrivateLocation($game->getDeedLocationName($deed->Id)), 'deed seat is Private');

        $props = $deed->getPropertyArray($game);
        Assert::count(1, $props['actions'] ?? [], 'hover exposes 1 action');
        Assert::true((bool) ($props['actions'][0]['available'] ?? false), 'action starts available');
    }

    private function testAvailabilityGates(): void
    {
        $game = $this->makeGame();
        $deed = $this->putDeed($game, 1);
        $this->putDeckCard($game, 1);
        $action = $deed->getActions()[0];
        Assert::true($action instanceof Action_24125, 'expected Action_24125');

        Assert::true($action->isAvailableToPlayer(1, $game), 'available with empty play hand and a deck card');

        $this->putHandCards($game, 1, 3);
        Assert::true($action->isAvailableToPlayer(1, $game), 'available with 3 play-hand cards');

        $this->putHandCards($game, 1, 1);
        Assert::false($action->isAvailableToPlayer(1, $game), 'unavailable with 4 play-hand cards');

        // Draw-hand cards are not "your hand" for this gate.
        $game2 = $this->makeGame();
        $deed2 = $this->putDeed($game2, 1);
        $this->putDeckCard($game2, 1);
        for ($i = 0; $i < 5; $i++) {
            $game2->createCardInLocation('24156', $game2->getPlayerGamblingHandName(1), 1, 1);
        }
        $action2 = $deed2->getActions()[0];
        Assert::true($action2 instanceof Action_24125, 'expected Action_24125');
        Assert::true($action2->isAvailableToPlayer(1, $game2), 'gambling hand does not count as play hand');

        Assert::false($action->isAvailableToPlayer(2, $game), 'unavailable to non-controller');

        $game3 = $this->makeGame();
        $deed3 = $this->putDeed($game3, 1);
        $action3 = $deed3->getActions()[0];
        Assert::true($action3 instanceof Action_24125, 'expected Action_24125');
        Assert::false($action3->isAvailableToPlayer(1, $game3), 'unavailable when deck and discard are empty');

        $game3->createCardInLocation('24156', $game3->getPlayerDiscardName(1), 1, 1);
        Assert::true($action3->isAvailableToPlayer(1, $game3), 'available when discard can reshuffle');

        $deed->Booted = true;
        $deed->IsUpdated = true;
        $game->updateCardObjectInDb($deed);
        $game->world->addCardToWorld($deed);
        Assert::false($action->isAvailableToPlayer(1, $game), 'unavailable when booted');
    }

    private function testActinDiscoveryFromStreet(): void
    {
        $game = $this->makeGame();
        $deed = $this->putDeed($game, 1);
        $this->putDeckCard($game, 1);
        $action = $deed->getActions()[0];

        $available = $game->getAvailableNoonActionsForPlayer(1);
        $found = false;
        foreach ($available as $entry) {
            if ($entry['action'] instanceof Action_24125 && $entry['action']->Id === $action->Id) {
                $found = true;
            }
        }
        Assert::true($found, 'Action_24125 discovered via Actin from the street');

        $game->actHighNoonActinChosen($action->Id);
        Assert::same(['24125'], $game->gamestate->transitions, 'transitions to 24125 state');
    }

    private function testResolveAndNightfallRefresh(): void
    {
        $game = $this->makeGame();
        $deed = $this->putDeed($game, 1);
        $this->putHandCards($game, 1, 3);
        $deckCard = $this->putDeckCard($game, 1);
        $action = $deed->getActions()[0];
        Assert::true($action instanceof Action_24125, 'expected Action_24125');

        $action->resolveNoonBoot($game);

        $reloaded = $game->getCardObjectFromDb($deed->Id);
        Assert::true($reloaded instanceof _24125, 'reloaded _24125');
        Assert::true($reloaded->Booted, 'Circle M Ranch is booted after resolve');
        Assert::true($reloaded->getActions()[0]->Used, 'Action_24125 is marked Used');
        Assert::same(4, (int) $game->cards->countCardsInLocation($game->getPlayerHandName(1)), 'drew to 4 play-hand cards');
        Assert::same($game->getPlayerHandName(1), $game->getCardObjectFromDb($deckCard->Id)->Location, 'deck card is now in hand');

        $bootNotifs = array_values(array_filter(
            $game->notify->messages,
            static fn(array $m): bool => $m['type'] === 'cardBooted'
        ));
        Assert::count(1, $bootNotifs, 'exactly one cardBooted notify');

        $usedNotifs = array_values(array_filter(
            $game->notify->messages,
            static fn(array $m): bool => $m['type'] === 'actionUsed' && ($m['args']['used'] ?? null) === true
        ));
        Assert::count(1, $usedNotifs, 'actionUsed(used: true) emitted');

        $drawNotif = null;
        $logNotif = null;
        foreach ($game->notify->messages as $msg) {
            if (($msg['type'] ?? '') === 'drawCard' && ($msg['channel'] ?? '') === 'player:1') {
                $drawNotif = $msg;
            }
            if (($msg['type'] ?? '') === 'message' && str_contains((string) ($msg['message'] ?? ''), 'drew a card')) {
                $logNotif = $msg;
            }
        }
        Assert::true($drawNotif !== null, 'Private drawCard notify sent to controller');
        Assert::same($deckCard->Id, (int) ($drawNotif['args']['card']['id'] ?? 0), 'drawCard carries drawn card id');
        Assert::same($deckCard->getInjectCode(), $drawNotif['args']['card_inject_code'] ?? '', 'Private log uses drawn card inject code');
        Assert::same($reloaded->getInjectCode(), $drawNotif['args']['source_inject_code'] ?? '', 'Private log uses deed source inject code');
        Assert::true($logNotif !== null, 'Public log message sent for Circle M draw');
        Assert::same($reloaded->getInjectCode(), $logNotif['args']['deed_inject_code'] ?? '', 'Public log uses deed inject code');

        $props = $reloaded->getPropertyArray($game);
        Assert::false((bool) ($props['actions'][0]['available'] ?? true), 'hover shows action Used');

        $game->world->queueEvent(EventFactory::createNightfallRefreshEvent(1));
        $game->world->runEvents(true);

        $afterNightfall = $game->getCardObjectFromDb($deed->Id);
        Assert::true($afterNightfall instanceof _24125, 'reloaded after Nightfall');
        Assert::false($afterNightfall->getActions()[0]->Used, 'Nightfall clears Used');
        $afterProps = $afterNightfall->getPropertyArray($game);
        Assert::true((bool) ($afterProps['actions'][0]['available'] ?? false), 'hover shows action available after Nightfall');
    }

    private function testReshuffleDiscardThenDraw(): void
    {
        $game = $this->makeGame();
        $deed = $this->putDeed($game, 1);
        $discardCard = $game->createCardInLocation('24156', $game->getPlayerDiscardName(1), 1, 1);
        $action = $deed->getActions()[0];
        Assert::true($action instanceof Action_24125, 'expected Action_24125');

        $action->resolveNoonBoot($game);

        Assert::same(1, (int) $game->cards->countCardsInLocation($game->getPlayerHandName(1)), 'drew the reshuffled discard card');
        Assert::same($game->getPlayerHandName(1), $game->getCardObjectFromDb($discardCard->Id)->Location, 'former discard card is in hand');
        Assert::count(1, $game->notifsOfType('playerDiscardShuffled'), 'empty deck reshuffled discard');
    }

    private function testRejectsWhenHandTooLarge(): void
    {
        $game = $this->makeGame();
        $deed = $this->putDeed($game, 1);
        $this->putHandCards($game, 1, 4);
        $this->putDeckCard($game, 1);
        $action = $deed->getActions()[0];
        Assert::true($action instanceof Action_24125, 'expected Action_24125');

        $threw = false;
        try {
            $action->resolveNoonBoot($game);
        } catch (UserException) {
            $threw = true;
        }
        Assert::true($threw, 'resolveNoonBoot rejects when play hand has 4 cards');
        Assert::false($game->getCardObjectFromDb($deed->Id)->Booted, 'deed stays unbooted on rejection');
        Assert::same(4, (int) $game->cards->countCardsInLocation($game->getPlayerHandName(1)), 'hand size unchanged on rejection');
    }

    private function testGetArgs(): void
    {
        $game = $this->makeGame();
        $deed = $this->putDeed($game, 1);
        $this->putDeckCard($game, 1);
        $action = $deed->getActions()[0];
        $game->globals->set(Game::CHOSEN_ACTION, $action->Id);

        $args = (new State_highNoon24125($game))->getArgs();
        Assert::same($deed->Id, (int) ($args['deedId'] ?? 0), 'getArgs deedId');
        Assert::false(array_key_exists('hand', $args), 'hand is not leaked in public args');
    }
}
