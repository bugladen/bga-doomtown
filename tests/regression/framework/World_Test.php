<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Framework;

use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\DeckTraitHost;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\world\events\Event;
use Bga\Games\doomtown\world\events\EventTableSetup;

class World_Test extends TestCase
{
    public function name(): string
    {
        return 'World / DB';
    }

    public function tests(): array
    {
        return [
            'queueEvent persists and getNextEvent is FIFO by priority then id' => function () {
                $game = new Game();
                $low = EventFactory::createTableSetupEvent();
                $low->priority = Event::LOW_PRIORITY;
                $high = EventFactory::createTableSetupEvent();
                $high->priority = Event::HIGH_PRIORITY;

                $game->world->queueEvent($low);
                $game->world->queueEvent($high);

                Assert::count(2, $game->eventRows, 'queued');
                $first = $game->world->getDBObject()->getNextEvent();
                Assert::same(Event::HIGH_PRIORITY, $first->priority, 'high first');
                $second = $game->world->getDBObject()->getNextEvent();
                Assert::same(Event::LOW_PRIORITY, $second->priority, 'low second');
                Assert::same(null, $game->world->getDBObject()->getNextEvent(), 'empty');
            },

            'stackEvent inserts ahead of existing priorities' => function () {
                $game = new Game();
                $base = EventFactory::createTableSetupEvent();
                $base->priority = Event::MEDIUM_PRIORITY;
                $game->world->queueEvent($base);

                $stacked = EventFactory::createTableSetupEvent();
                $game->world->stackEvent($stacked);

                Assert::true($stacked->wasStacked, 'flag');
                Assert::same(Event::MEDIUM_PRIORITY - 1, $stacked->priority, 'priority');
                $next = $game->world->getDBObject()->getNextEvent();
                Assert::true($next->wasStacked, 'stacked drains first');
            },

            'runImmediately events drain before normal queue' => function () {
                $game = new Game();
                $normal = EventFactory::createTableSetupEvent();
                $normal->priority = Event::HIGHEST_PRIORITY;
                $immediate = EventFactory::createTableSetupEvent();
                $immediate->priority = Event::LOWEST_PRIORITY;
                $immediate->runImmediately = true;

                $game->world->queueEvent($normal);
                $game->world->queueEvent($immediate);

                $first = $game->world->getDBObject()->getNextEventByRunImmediately();
                Assert::true($first->runImmediately, 'immediate first');
            },

            'runEvents empty queue transitions endOfEvents' => function () {
                $game = new Game();
                $game->world->runEvents();
                Assert::same(['endOfEvents'], $game->gamestate->transitions, 'end');
            },

            'runEvents honors EventTransition early return' => function () {
                $game = new Game();
                $transition = EventFactory::createTransitionEvent(2, 0, 'go');
                $game->world->queueEvent($transition);
                $game->world->runEvents();
                Assert::same(['go'], $game->gamestate->transitions, 'transition');
                Assert::same([2], $game->gamestate->activePlayerChanges, 'active');
            },

            'orphaned reaction transition is fail-closed' => function () {
                $game = new Game();
                $game->world->queueEvent(
                    EventFactory::createReactionTransitionEvent(2, 0, 'missing')
                );
                $game->world->runEvents();
                Assert::same(['endOfEvents'], $game->gamestate->transitions, 'skipped orphan');
            },

            'nested runEvents(false) still drains a later event hub' => function () {
                $game = new Game();
                $spy = new class extends \Bga\Games\doomtown\cards\Dude {
                    /** @var list<string> */
                    public array $seen = [];

                    public function handleEvent(Event $event): void
                    {
                        parent::handleEvent($event);
                        $this->seen[] = $event::class;
                    }
                };
                $spy->Id = 91002;
                $spy->Location = Game::LOCATION_TOWN_SQUARE;
                $game->world->buildWorld();
                $game->world->addCardToWorld($spy);

                $game->world->queueEvent(EventFactory::createTableSetupEvent());

                $game->gamestate = new class extends \Bga\Games\doomtown\Tests\Harness\FakeGamestate {
                    public int $hubEnds = 0;

                    public function nextState(?string $transition = null): void
                    {
                        parent::nextState($transition);
                        if ($transition !== 'endOfEvents' || $this->hubEnds > 0 || $this->game === null) {
                            return;
                        }
                        $this->hubEnds++;
                        // BGA nextState runs the next game-state action immediately.
                        $this->game->world->queueEvent(EventFactory::createTableSetupEvent());
                        $this->game->world->runEvents();
                    }
                };
                $game->gamestate->game = $game;

                $game->world->runEvents();

                Assert::same(2, count($spy->seen), 'later hub still delivered');
                Assert::same(['endOfEvents', 'endOfEvents'], $game->gamestate->transitions, 'both hubs transitioned');
            },

            'nested runEvents does not steal the next queued event' => function () {
                $game = new Game();
                $seen = [];
                $spy = new class extends \Bga\Games\doomtown\cards\Dude {
                    /** @var list<string> */
                    public array $seen = [];

                    public function handleEvent(Event $event): void
                    {
                        parent::handleEvent($event);
                        $this->seen[] = $event::class;
                        if (count($this->seen) === 1) {
                            $event->world->runEvents(true);
                        }
                    }
                };
                $spy->Id = 91001;
                $spy->Location = Game::LOCATION_TOWN_SQUARE;
                $game->world->buildWorld();
                $game->world->addCardToWorld($spy);

                $first = EventFactory::createTableSetupEvent();
                $second = EventFactory::createTableSetupEvent();
                $game->world->queueEvent($first);
                $game->world->queueEvent($second);
                $game->world->runEvents(true);

                Assert::same(2, count($spy->seen), 'both events delivered');
            },

            'skipTransitions leaves EventTransition queued' => function () {
                $game = new Game();
                $game->world->queueEvent(
                    EventFactory::createReactionTransitionEvent(1, 10, '1_React_24126')
                );
                $game->world->runEvents(true);
                Assert::true($game->world->hasQueuedReactionTransition(), 'transition kept');
                Assert::same([], $game->gamestate->transitions, 'no reaction hop');
            },

            'skipTransitions still consumes a non-reaction EventTransition' => function () {
                $game = new Game();
                $game->world->queueEvent(EventFactory::createTransitionEvent(1, 0, '24216'));
                $game->world->runEvents(true);
                Assert::false($game->world->hasQueuedReactionTransition(), 'not a react');
                Assert::same([], $game->gamestate->transitions, 'skip does not hop');
                $game->world->runEvents();
                Assert::same(['endOfEvents'], $game->gamestate->transitions, 'consumed');
            },

            'runEvents honors EventChangeActivePlayer' => function () {
                $game = new Game();
                $game->world->queueEvent(EventFactory::createChangeActivePlayerEvent(2));
                $game->world->runEvents();
                Assert::same([2], $game->gamestate->activePlayerChanges, 'changed');
                Assert::same(['endOfEvents'], $game->gamestate->transitions, 'then end');
            },

            'buildWorld loads home cards once' => function () {
                $host = new DeckTraitHost();
                $host->seedPlayers([1 => ['player_name' => 'A']]);
                $host->setPlayerDeckSource(1, $host->findStarterDeckById('SDSloaneGang'));
                $host->buildDecks();
                $cards = $host->world->getAllCards();
                Assert::true(count($cards) >= 1, 'loaded');
                $again = $host->world->getAllCards();
                Assert::same(count($cards), count($again), 'cached');
            },

            'buildWorld loads Dude attachment stacks' => function () {
                $host = new DeckTraitHost();
                $host->seedPlayers([1 => ['player_name' => 'A']]);
                $host->setPlayerDeckSource(1, $host->findStarterDeckById('SDSloaneGang'));
                $host->buildDecks();
                $dude = $host->createCardInLocation('24081', 'Home-1', 1, 1);
                $hat = $host->createCardInLocation(
                    '24179',
                    $host->getDudeAttachmentLocationName($dude->Id),
                    1,
                    1
                );
                $cards = $host->world->getAllCards();
                Assert::true(isset($cards[$dude->Id]), 'dude in world');
                Assert::true(isset($cards[$hat->Id]), 'attached hat in world');
            },

            'buildWorld includes Boot Hill cards' => function () {
                $host = new DeckTraitHost();
                $host->seedPlayers([1 => ['player_name' => 'A']]);
                $host->setPlayerDeckSource(1, $host->findStarterDeckById('SDSloaneGang'));
                $host->buildDecks();
                $aced = $host->createCardInLocation('24095', $host->getPlayerBootHillName(1), 1, 1);
                $cards = $host->world->getAllCards();
                Assert::true(isset($cards[$aced->Id]), 'Boot Hill card in world');
                Assert::same($host->getPlayerBootHillName(1), $cards[$aced->Id]->Location, 'location');
            },

            'EventCardDiscardedFromPlay moves card to owner discard not Boot Hill' => function () {
                $host = new DeckTraitHost();
                $host->seedPlayers([1 => ['player_name' => 'A']]);
                $host->setPlayerDeckSource(1, $host->findStarterDeckById('SDSloaneGang'));
                $host->buildDecks();
                $dude = null;
                foreach ($host->cards->getCardsInLocation('Deck-1') as $row) {
                    $card = $host->getCardObjectFromDb((int) $row['id']);
                    if ($card instanceof \Bga\Games\doomtown\cards\Dude) {
                        $host->moveCard($card->Id, 'Home-1', 1, $card);
                        $dude = $card;
                        break;
                    }
                }
                Assert::true($dude !== null, 'dude seated');
                $host->notify->messages = [];
                $host->eventRows = [];
                $host->gamestate->transitions = [];

                $host->world->queueEvent(EventFactory::createCardDiscardedFromPlayEvent(
                    1,
                    $dude->Id,
                    'Home-1'
                ));
                $host->world->runEvents();

                $after = $host->getCardObjectFromDb($dude->Id);
                Assert::same('Discard-1', $after->Location, 'discard pile');
                Assert::same(
                    0,
                    $host->cards->countCardsInLocation('BootHill-1'),
                    'not Boot Hill'
                );
                $notifs = $host->notifsOfType('cardDiscardedFromPlay');
                Assert::count(1, $notifs, 'discard notif');
                Assert::same((int) $dude->Id, (int) $notifs[0]['args']['card_id'], 'card id');
                Assert::same(['endOfEvents'], $host->gamestate->transitions, 'drained');
            },

            'EventDudeDiscarded moves Dude to discard and notifies' => function () {
                $host = new DeckTraitHost();
                $host->seedPlayers([1 => ['player_name' => 'A']]);
                $host->setPlayerDeckSource(1, $host->findStarterDeckById('SDSloaneGang'));
                $host->buildDecks();
                $dude = null;
                foreach ($host->cards->getCardsInLocation('Deck-1') as $row) {
                    $card = $host->getCardObjectFromDb((int) $row['id']);
                    if ($card instanceof \Bga\Games\doomtown\cards\Dude) {
                        $host->moveCard($card->Id, 'Home-1', 1, $card);
                        $dude = $card;
                        break;
                    }
                }
                Assert::true($dude !== null, 'dude seated');
                $host->notify->messages = [];
                $host->eventRows = [];
                $host->gamestate->transitions = [];

                $host->world->queueEvent(EventFactory::createDudeDiscardedEvent(
                    1,
                    $dude->Id,
                    'Home-1'
                ));
                $host->world->runEvents();

                $after = $host->getCardObjectFromDb($dude->Id);
                Assert::same('Discard-1', $after->Location, 'discard pile');
                Assert::same(
                    0,
                    $host->cards->countCardsInLocation('BootHill-1'),
                    'not Boot Hill'
                );
                $notifs = $host->notifsOfType('cardDiscardedFromPlay');
                Assert::count(1, $notifs, 'discard notif');
                Assert::same((int) $dude->Id, (int) $notifs[0]['args']['card_id'], 'card id');
                Assert::true(isset($notifs[0]['args']['influence']), 'influence arg');
                Assert::true(isset($notifs[0]['args']['control']), 'control arg');
            },

            'EventDudeAced moves Dude to Boot Hill and notifies' => function () {
                $host = new DeckTraitHost();
                $host->seedPlayers([1 => ['player_name' => 'A']]);
                $host->setPlayerDeckSource(1, $host->findStarterDeckById('SDSloaneGang'));
                $host->buildDecks();
                $dude = null;
                foreach ($host->cards->getCardsInLocation('Deck-1') as $row) {
                    $card = $host->getCardObjectFromDb((int) $row['id']);
                    if ($card instanceof \Bga\Games\doomtown\cards\Dude) {
                        $host->moveCard($card->Id, 'Home-1', 1, $card);
                        $dude = $card;
                        break;
                    }
                }
                Assert::true($dude !== null, 'dude seated');
                $host->notify->messages = [];
                $host->eventRows = [];
                $host->gamestate->transitions = [];

                $host->world->queueEvent(EventFactory::createDudeAcedEvent(
                    1,
                    $dude->Id,
                    'Home-1'
                ));
                $host->world->runEvents();

                $after = $host->getCardObjectFromDb($dude->Id);
                Assert::same('BootHill-1', $after->Location, 'Boot Hill');
                Assert::same(
                    0,
                    $host->cards->countCardsInLocation('Discard-1'),
                    'not discard'
                );
                $notifs = $host->notifsOfType('cardAced');
                Assert::count(1, $notifs, 'aced notif');
                Assert::same((int) $dude->Id, (int) $notifs[0]['args']['card_id'], 'card id');
                Assert::true(isset($notifs[0]['args']['influence']), 'influence arg');
                Assert::true(isset($notifs[0]['args']['control']), 'control arg');
            },

            'EventCardBooted sets Booted and notifies' => function () {
                $host = new DeckTraitHost();
                $host->seedPlayers([1 => ['player_name' => 'A']]);
                $host->setPlayerDeckSource(1, $host->findStarterDeckById('SDSloaneGang'));
                $host->buildDecks();
                $dude = null;
                foreach ($host->cards->getCardsInLocation('Deck-1') as $row) {
                    $card = $host->getCardObjectFromDb((int) $row['id']);
                    if ($card instanceof \Bga\Games\doomtown\cards\Dude) {
                        $host->moveCard($card->Id, 'Home-1', 1, $card);
                        $dude = $card;
                        break;
                    }
                }
                Assert::true($dude !== null, 'dude seated');
                $host->notify->messages = [];
                $host->eventRows = [];
                $host->gamestate->transitions = [];

                $host->world->queueEvent(EventFactory::createCardBootedEvent(1, $dude->Id));
                $host->world->runEvents();

                $after = $host->getCardObjectFromDb($dude->Id);
                Assert::true($after->Booted, 'booted');
                $notifs = $host->notifsOfType('cardBooted');
                Assert::count(1, $notifs, 'boot notif');
                Assert::same((int) $dude->Id, (int) $notifs[0]['args']['card_id'], 'card id');
            },

            'EventCardUnbooted clears Booted and notifies' => function () {
                $host = new DeckTraitHost();
                $host->seedPlayers([1 => ['player_name' => 'A']]);
                $host->setPlayerDeckSource(1, $host->findStarterDeckById('SDSloaneGang'));
                $host->buildDecks();
                $dude = null;
                foreach ($host->cards->getCardsInLocation('Deck-1') as $row) {
                    $card = $host->getCardObjectFromDb((int) $row['id']);
                    if ($card instanceof \Bga\Games\doomtown\cards\Dude) {
                        $host->moveCard($card->Id, 'Home-1', 1, $card);
                        $dude = $card;
                        break;
                    }
                }
                Assert::true($dude !== null, 'dude seated');
                $dude->Booted = true;
                $host->updateCardObjectInDb($dude);
                $host->notify->messages = [];
                $host->eventRows = [];
                $host->gamestate->transitions = [];

                $host->world->queueEvent(EventFactory::createCardUnbootedEvent(1, $dude->Id));
                $host->world->runEvents();

                $after = $host->getCardObjectFromDb($dude->Id);
                Assert::false($after->Booted, 'unbooted');
                $notifs = $host->notifsOfType('cardUnbooted');
                Assert::count(1, $notifs, 'unboot notif');
            },

            'createEvent instantiates by short name' => function () {
                $game = new Game();
                Assert::instanceOf(
                    EventTableSetup::class,
                    $game->world->createEvent('EventTableSetup'),
                    'create'
                );
            },

            'getCardById returns null for missing card' => function () {
                $game = new Game();
                $game->world->getAllCards();
                Assert::same(null, $game->world->getCardById(999999), 'missing');
                Assert::same(null, $game->world->getCardById(0), 'zero');
            },

            'queueEvent swallows veto exceptions as message notif' => function () {
                $game = new Game();
                $game->world->getAllCards(); // build empty world (locks cache)
                $veto = new \Bga\Games\doomtown\Tests\Harness\VetoCard();
                $veto->Id = 5001;
                $veto->Location = Game::LOCATION_TOWN_SQUARE;
                $game->world->addCardToWorld($veto);

                $game->world->queueEvent(EventFactory::createTableSetupEvent());
                Assert::count(0, $game->eventRows, 'not queued');
                Assert::count(1, $game->notifsOfType('message'), 'message');
                Assert::contains('blocked by card', $game->notifsOfType('message')[0]['message'], 'text');
            },
        ];
    }
}
