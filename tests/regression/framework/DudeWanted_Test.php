<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Framework;

use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\world\events\Event;
use Bga\Games\doomtown\world\events\EventDudeBecameWanted;
use Bga\Games\doomtown\world\events\EventDudeBountyChanged;
use Bga\Games\doomtown\world\events\EventDudeNoLongerWanted;

/**
 * Wanted-status edges + bounty amount changes: EventDudeBecameWanted /
 * EventDudeNoLongerWanted / EventDudeBountyChanged and the dudeWantedChanged +
 * private handCostsChanged notifies that keep hand prices live
 * (Jessica _24090 is the first card whose hand cost depends on wanted dudes).
 *
 * Fixtures: 24078 Allie, 24085 Baker (any dude works); 24090 Jessica in hand.
 */
class DudeWanted_Test extends TestCase
{
    public function name(): string
    {
        return 'DudeWanted events';
    }

    private function game(): FrameworkActionsGame
    {
        $game = new FrameworkActionsGame();
        $game->seedPlayers([
            1 => ['player_name' => 'Alice', 'player_color' => 'aa0000'],
            2 => ['player_name' => 'Bob', 'player_color' => '0000aa'],
        ]);
        $game->globals->set(Game::DEALER, 1);
        $game->globals->set(Game::PHASE, Game::PHASE_HIGH_NOON);
        $game->activePlayerId = 1;
        $game->currentPlayerId = 1;
        $game->gamestate->transitions = [];
        $game->notify->messages = [];
        $game->eventRows = [];
        $outfit = $game->createCardInLocation('24012', $game->getPlayerHomeName(1), 1, 1);
        $game->players[1]['outfit_card_id'] = $outfit->Id;

        return $game;
    }

    private function putDude(FrameworkActionsGame $game, string $code, int $playerId, string $location): Dude
    {
        $dude = $game->createCardInLocation($code, $location, $playerId, $playerId);
        Assert::instanceOf(Dude::class, $dude, 'dude');
        $game->world->addCardToWorld($dude);

        return $dude;
    }

    /** @return list<array<string, mixed>> */
    private function wantedNotifs(FrameworkActionsGame $game): array
    {
        return $game->notifsOfType('dudeWantedChanged');
    }

    /** Last private handCostsChanged payload for $playerId, keyed by card id. */
    private function lastHandCosts(FrameworkActionsGame $game, int $playerId): ?array
    {
        $found = null;
        foreach ($game->notifsOfType('handCostsChanged') as $m) {
            if ($m['channel'] === 'player:' . $playerId) {
                $found = [];
                foreach ($m['args']['costs'] as $entry) {
                    $found[(int) $entry['id']] = $entry['effectiveCost'];
                }
            }
        }

        return $found;
    }

    /**
     * In-play spy that records bounty / Wanted events cards would see.
     *
     * @return Dude&object{bountyChanged: list<EventDudeBountyChanged>, becameWanted: list<EventDudeBecameWanted>, noLongerWanted: list<EventDudeNoLongerWanted>}
     */
    private function bountySpy(FrameworkActionsGame $game): Dude
    {
        $spy = new class extends Dude {
            /** @var list<EventDudeBountyChanged> */
            public array $bountyChanged = [];
            /** @var list<EventDudeBecameWanted> */
            public array $becameWanted = [];
            /** @var list<EventDudeNoLongerWanted> */
            public array $noLongerWanted = [];

            public function handleEvent(Event $event): void
            {
                parent::handleEvent($event);
                if ($event instanceof EventDudeBountyChanged) {
                    $this->bountyChanged[] = $event;
                } elseif ($event instanceof EventDudeBecameWanted) {
                    $this->becameWanted[] = $event;
                } elseif ($event instanceof EventDudeNoLongerWanted) {
                    $this->noLongerWanted[] = $event;
                }
            }
        };
        $spy->Id = 999090;
        $spy->ControllerId = 1;
        $spy->OwnerId = 1;
        $spy->Location = Game::LOCATION_TOWN_SQUARE;
        // WHY: build first — an unbuilt world wipes ad-hoc cards on setBountyOnDude / queueEvent.
        $game->world->buildWorld();
        $game->world->addCardToWorld($spy);

        return $spy;
    }

    public function tests(): array
    {
        return [
            'First bounty fires Became-wanted once and syncs hand costs privately' => function () {
                $game = $this->game();
                $jessica = $game->createCardInLocation('24090', $game->getPlayerHandName(1), 1, 1);
                $dude = $this->putDude($game, '24078', 1, Game::LOCATION_TOWN_SQUARE);
                $spy = $this->bountySpy($game);

                $game->addBountyToDude($dude, 1);
                $game->world->runEvents(true);

                $wanted = $this->wantedNotifs($game);
                Assert::count(1, $wanted, 'one status notify');
                Assert::true($wanted[0]['args']['wanted'], 'became wanted');
                Assert::same($dude->Id, (int) $wanted[0]['args']['card_id'], 'which dude');
                Assert::same(1, (int) $wanted[0]['args']['controller_id'], 'controller');
                Assert::same('all', $wanted[0]['channel'], 'public');

                $costs = $this->lastHandCosts($game, 1);
                Assert::true($costs !== null, 'private hand costs sent to the controller');
                Assert::same(9, $costs[$jessica->Id], 'Jessica 10 → 9');
                Assert::true($this->lastHandCosts($game, 2) === null, 'opponent gets nothing');

                Assert::count(1, $spy->bountyChanged, 'BountyChanged once');
                Assert::same(0, $spy->bountyChanged[0]->previousBounty, 'from 0');
                Assert::same(1, $spy->bountyChanged[0]->bounty, 'to 1');
                Assert::count(1, $spy->becameWanted, 'BecameWanted once');
                Assert::same($dude->Id, $spy->becameWanted[0]->dudeId, 'became dude');
            },

            'Extra bounty on an already-wanted dude re-fires BountyChanged but not Became-wanted' => function () {
                $game = $this->game();
                $game->createCardInLocation('24090', $game->getPlayerHandName(1), 1, 1);
                $dude = $this->putDude($game, '24078', 1, Game::LOCATION_TOWN_SQUARE);
                $spy = $this->bountySpy($game);

                $game->addBountyToDude($dude, 1);
                $game->world->runEvents(true);
                $spy->bountyChanged = [];
                $spy->becameWanted = [];
                $game->addBountyToDude($dude, 2);
                $game->world->runEvents(true);

                Assert::count(1, $this->wantedNotifs($game), 'only the 0 → wanted edge');
                Assert::same(3, (int) $game->getCardObjectFromDb($dude->Id)->Bounty, 'bounty still stacks');
                Assert::count(1, $spy->bountyChanged, 'amount change still fires BountyChanged');
                Assert::same(1, $spy->bountyChanged[0]->previousBounty, 'from 1');
                Assert::same(3, $spy->bountyChanged[0]->bounty, 'to 3');
                Assert::count(0, $spy->becameWanted, 'no second BecameWanted');
            },

            'setBountyOnDude absolute replace fires BountyChanged and Wanted edges' => function () {
                $game = $this->game();
                $dude = $this->putDude($game, '24078', 1, Game::LOCATION_TOWN_SQUARE);
                $spy = $this->bountySpy($game);

                $game->setBountyOnDude($dude, 2);
                $game->world->runEvents(true);
                Assert::count(1, $spy->bountyChanged, 'set fires BountyChanged');
                Assert::count(1, $spy->becameWanted, '0→2 BecameWanted');
                Assert::same(2, $spy->bountyChanged[0]->bounty, 'to 2');

                $spy->bountyChanged = [];
                $spy->becameWanted = [];
                $spy->noLongerWanted = [];
                $game->notify->messages = [];
                $game->setBountyOnDude($game->getCardObjectFromDb($dude->Id), 0);
                $game->world->runEvents(true);

                Assert::count(1, $spy->bountyChanged, 'clear fires BountyChanged');
                Assert::same(2, $spy->bountyChanged[0]->previousBounty, 'from 2');
                Assert::same(0, $spy->bountyChanged[0]->bounty, 'to 0');
                Assert::count(1, $spy->noLongerWanted, 'NoLongerWanted');
                Assert::count(0, $spy->becameWanted, 'no BecameWanted on clear');
                Assert::count(1, $this->wantedNotifs($game), 'hub status notify on clear');
                Assert::false($this->wantedNotifs($game)[0]['args']['wanted'], 'no longer');
            },

            'Zero or negative amount is a no-op' => function () {
                $game = $this->game();
                $dude = $this->putDude($game, '24078', 1, Game::LOCATION_TOWN_SQUARE);

                $game->addBountyToDude($dude, 0);
                $game->world->runEvents(true);

                Assert::count(0, $this->wantedNotifs($game), 'no notify');
                Assert::same(0, (int) $game->getCardObjectFromDb($dude->Id)->Bounty, 'unchanged');
            },

            'Aceing a wanted dude fires No-longer-wanted and restores the printed cost' => function () {
                $game = $this->game();
                $jessica = $game->createCardInLocation('24090', $game->getPlayerHandName(1), 1, 1);
                $dude = $this->putDude($game, '24078', 1, Game::LOCATION_TOWN_SQUARE);
                $spy = $this->bountySpy($game);
                $game->addBountyToDude($dude, 2);
                $game->world->runEvents(true);
                $game->notify->messages = [];
                $spy->bountyChanged = [];
                $spy->noLongerWanted = [];

                $game->aceDudeFromPlayByEffect(
                    $game->getCardObjectFromDb($dude->Id),
                    2,
                    0
                );

                $wanted = $this->wantedNotifs($game);
                Assert::count(1, $wanted, 'one status notify');
                Assert::false($wanted[0]['args']['wanted'], 'no longer wanted');
                Assert::same(0, (int) $wanted[0]['args']['bounty'], 'bounty cleared in payload');
                Assert::same(1, (int) $wanted[0]['args']['controller_id'], 'controller kept');
                $costs = $this->lastHandCosts($game, 1);
                Assert::true($costs !== null && array_key_exists($jessica->Id, $costs), 'costs resent');
                Assert::true($costs[$jessica->Id] === null, 'printed cost applies again (null)');
                Assert::count(1, $spy->bountyChanged, 'leave-play BountyChanged');
                Assert::same(2, $spy->bountyChanged[0]->previousBounty, 'lost bounty');
                Assert::same(0, $spy->bountyChanged[0]->bounty, 'now 0');
                Assert::count(1, $spy->noLongerWanted, 'NoLongerWanted');
            },

            'Discarding a wanted dude also fires No-longer-wanted' => function () {
                $game = $this->game();
                $game->createCardInLocation('24090', $game->getPlayerHandName(1), 1, 1);
                $dude = $this->putDude($game, '24078', 1, Game::LOCATION_TOWN_SQUARE);
                $spy = $this->bountySpy($game);
                $game->addBountyToDude($dude, 1);
                $game->world->runEvents(true);
                $game->notify->messages = [];
                $spy->bountyChanged = [];
                $spy->noLongerWanted = [];

                $game->world->queueEvent(EventFactory::createDudeDiscardedEvent(
                    1,
                    $dude->Id,
                    Game::LOCATION_TOWN_SQUARE,
                    0,
                    true
                ));
                $game->world->runEvents(true);

                $wanted = $this->wantedNotifs($game);
                Assert::count(1, $wanted, 'one status notify');
                Assert::false($wanted[0]['args']['wanted'], 'no longer wanted');
                Assert::count(1, $spy->bountyChanged, 'leave-play BountyChanged');
                Assert::count(1, $spy->noLongerWanted, 'NoLongerWanted');
            },

            'Generic discard-from-play of a wanted dude fires No-longer-wanted' => function () {
                $game = $this->game();
                $dude = $this->putDude($game, '24078', 1, Game::LOCATION_TOWN_SQUARE);
                $game->addBountyToDude($dude, 1);
                $game->world->runEvents(true);
                $game->notify->messages = [];

                $game->world->queueEvent(EventFactory::createCardDiscardedFromPlayEvent(
                    1,
                    $dude->Id,
                    Game::LOCATION_TOWN_SQUARE
                ));
                $game->world->runEvents(true);

                Assert::count(1, $this->wantedNotifs($game), 'status edge fired');
            },

            'Dude leaving play without bounty fires nothing' => function () {
                $game = $this->game();
                $dude = $this->putDude($game, '24078', 1, Game::LOCATION_TOWN_SQUARE);

                $game->world->queueEvent(EventFactory::createDudeAcedEvent(
                    1,
                    $dude->Id,
                    Game::LOCATION_TOWN_SQUARE
                ));
                $game->world->runEvents(true);

                Assert::count(0, $this->wantedNotifs($game), 'not wanted → no edge');
                Assert::count(0, $game->notifsOfType('handCostsChanged'), 'no hand sync');
            },

            'Two wanted dudes: losing one steps the cost back up by one' => function () {
                $game = $this->game();
                $jessica = $game->createCardInLocation('24090', $game->getPlayerHandName(1), 1, 1);
                $a = $this->putDude($game, '24078', 1, Game::LOCATION_TOWN_SQUARE);
                $b = $this->putDude($game, '24085', 1, Game::LOCATION_TOWN_SQUARE);
                $game->addBountyToDude($a, 1);
                $game->addBountyToDude($b, 1);
                $game->world->runEvents(true);
                Assert::same(8, $this->lastHandCosts($game, 1)[$jessica->Id], 'two wanted → 8');

                $game->aceDudeFromPlayByEffect($game->getCardObjectFromDb($a->Id), 2, 0);

                Assert::same(9, $this->lastHandCosts($game, 1)[$jessica->Id], 'one wanted left → 9');
            },

            'Private shootout bounty goes through the wanted edge' => function () {
                $game = $this->game();
                $jessica = $game->createCardInLocation('24090', $game->getPlayerHandName(1), 1, 1);
                $dude = $this->putDude($game, '24078', 1, Game::LOCATION_TOWN_SQUARE);

                // Player 2's home is Private and player 1 does not own it.
                $game->applyPrivateShootoutBounty($dude, $game->getPlayerHomeName(2));

                Assert::count(1, $game->notifsOfType('dudeBountyChanged'), 'log notify kept');
                $wanted = $this->wantedNotifs($game);
                Assert::count(1, $wanted, 'status edge fired');
                Assert::true($wanted[0]['args']['wanted'], 'became wanted');
                Assert::same(9, $this->lastHandCosts($game, 1)[$jessica->Id], 'hand repriced');
            },

            'Opposing player gets handCostsChanged when a dude becomes or stops being wanted (Bass _24077)' => function () {
                $game = $this->game();
                $lawDogsOutfit = $game->createCardInLocation('24009', $game->getPlayerHomeName(2), 2, 2);
                $game->players[2]['outfit_card_id'] = $lawDogsOutfit->Id;
                $bass = $game->createCardInLocation('24077', $game->getPlayerHandName(2), 2, 2);
                $p1Dude = $this->putDude($game, '24078', 1, Game::LOCATION_TOWN_SQUARE);

                $game->notify->messages = [];
                $game->addBountyToDude($p1Dude, 1);
                $game->world->runEvents(true);

                $costs = $this->lastHandCosts($game, 2);
                Assert::true($costs !== null && array_key_exists($bass->Id, $costs), 'opponent receives handCostsChanged on Became-wanted');
                Assert::same(8, $costs[$bass->Id], 'Bass 9 → 8');

                $game->notify->messages = [];
                $game->setBountyOnDude($game->getCardObjectFromDb($p1Dude->Id), 0);
                $game->world->runEvents(true);

                $costsAfterClear = $this->lastHandCosts($game, 2);
                Assert::true($costsAfterClear !== null && array_key_exists($bass->Id, $costsAfterClear), 'opponent receives handCostsChanged on No-longer-wanted');
                Assert::true($costsAfterClear[$bass->Id] === null, 'Bass back to printed cost (null)');
            },
        ];
    }
}
