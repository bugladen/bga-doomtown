<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Framework;

use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\PokerHand;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\StatesTraitGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\world\events\EventCheatinHand;
use Bga\Games\doomtown\world\events\EventGamblinPhaseBegin;
use Bga\Games\doomtown\world\events\EventGamblinPhaseEnd;
use Bga\Games\doomtown\world\events\EventGamblinResolution;
use Bga\Games\doomtown\world\events\EventNewDay;
use Bga\Games\doomtown\cards\Deed;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\world\events\EventProductionPhaseBegin;
use Bga\Games\doomtown\world\events\EventProductionPhaseEnd;
use Bga\Games\doomtown\world\events\EventTableSetup;
use Bga\Games\doomtown\world\events\EventHighNoonBegin;
use Bga\Games\doomtown\world\events\EventHighNoonEnd;
use Bga\Games\doomtown\world\events\EventSundownBegin;
use Bga\Games\doomtown\world\events\EventSundownEnd;
use Bga\Games\doomtown\world\events\EventUpkeepPhaseBegin;
use Bga\Games\doomtown\world\events\EventUpkeepPhaseEnd;

class StatesTrait_Test extends TestCase
{
    public function name(): string
    {
        return 'StatesTrait';
    }

    private function gameWithBuiltDecks(): StatesTraitGame
    {
        $game = new StatesTraitGame();
        $game->seedPlayers([
            1 => ['player_name' => 'Alice', 'player_color' => 'aa0000'],
            2 => ['player_name' => 'Bob', 'player_color' => '0000aa'],
        ]);
        $game->setPlayerDeckSource(1, $game->findStarterDeckById('SDSloaneGang'));
        $game->setPlayerDeckSource(2, $game->findStarterDeckById('SDLawDogs'));
        $game->buildDecks();
        $game->notify->messages = [];
        $game->gamestate->transitions = [];
        return $game;
    }

    public function tests(): array
    {
        return [
            'stDeckPicker makes all players multiactive' => function () {
                $game = new StatesTraitGame();
                $game->stDeckPicker();
                Assert::same(1, $game->gamestate->allMultiactiveCalls, 'multiactive');
            },

            'stDeckAssignment manual goes to picker without writing decks' => function () {
                $game = new StatesTraitGame();
                $game->seedPlayers([
                    1 => ['player_name' => 'Alice', 'player_color' => 'aa0000'],
                    2 => ['player_name' => 'Bob', 'player_color' => '0000aa'],
                ]);
                $game->bga->tableOptions->set(
                    Game::OPTIONS_PLAYER_DECKS,
                    Game::OPTIONS_PLAYER_DECKS_MANUAL
                );

                $game->stDeckAssignment();

                Assert::same(['pickDecks'], $game->gamestate->transitions, 'picker');
                Assert::true(($game->players[1]['deck_source'] ?? null) === null, 'alice unset');
                Assert::true(($game->players[2]['deck_source'] ?? null) === null, 'bob unset');
            },

            'stDeckAssignment missing option falls back to picker' => function () {
                $game = new StatesTraitGame();
                $game->seedPlayers([
                    1 => ['player_name' => 'Alice', 'player_color' => 'aa0000'],
                    2 => ['player_name' => 'Bob', 'player_color' => '0000aa'],
                ]);
                $game->bga->tableOptions->set(Game::OPTIONS_PLAYER_DECKS, null);

                $game->stDeckAssignment();

                Assert::same(['pickDecks'], $game->gamestate->transitions, 'picker');
            },

            'stDeckAssignment random unique writes visible starters and builds' => function () {
                $game = new StatesTraitGame();
                $game->seedPlayers([
                    1 => ['player_name' => 'Alice', 'player_color' => 'aa0000'],
                    2 => ['player_name' => 'Bob', 'player_color' => '0000aa'],
                ]);
                $game->bga->tableOptions->set(
                    Game::OPTIONS_PLAYER_DECKS,
                    Game::OPTIONS_PLAYER_DECKS_RANDOM_CORE
                );

                $game->stDeckAssignment();

                $visibleIds = array_map(
                    static fn($deck) => $deck->id,
                    $game->getVisibleStarterDeckCatalog()
                );
                $alice = json_decode((string) $game->players[1]['deck_source']);
                $bob = json_decode((string) $game->players[2]['deck_source']);
                Assert::true(in_array($alice->id, $visibleIds, true), 'alice visible');
                Assert::true(in_array($bob->id, $visibleIds, true), 'bob visible');
                Assert::true($alice->id !== $bob->id, 'unique');
                Assert::same((string) $alice->outfit, $game->players[1]['player_outfit'], 'alice outfit');
                Assert::same((string) $bob->outfit, $game->players[2]['player_outfit'], 'bob outfit');
                Assert::same(['buildTable'], $game->gamestate->transitions, 'build');

                $private = array_values(array_filter(
                    $game->notify->messages,
                    static fn(array $m) => $m['type'] === 'message'
                        && str_starts_with($m['channel'], 'player:')
                ));
                Assert::count(2, $private, 'private assigns');
                Assert::count(0, $game->notifsOfType('deckChosen'), 'no public announce yet');
            },

            'stDeckAssignment random unique rejects too few visible starters' => function () {
                $game = new StatesTraitGame();
                $visibleCount = count($game->getRandomAssignableStarterDeckCatalog());
                $players = [];
                for ($i = 1; $i <= $visibleCount + 1; $i++) {
                    $players[$i] = ['player_name' => 'P' . $i];
                }
                $game->seedPlayers($players);
                $game->bga->tableOptions->set(
                    Game::OPTIONS_PLAYER_DECKS,
                    Game::OPTIONS_PLAYER_DECKS_RANDOM_CORE
                );

                Assert::throws(
                    fn() => $game->stDeckAssignment(),
                    'Not enough unique starter decks',
                    'pool smaller than player count'
                );
            },

            'stDeckAssignment random unique never repeats a deck at 2-4 players' => function () {
                $pool = [];
                foreach (['A', 'B', 'C', 'D'] as $i => $letter) {
                    $pool[] = (object) [
                        'id' => 'SD' . $letter,
                        'name' => 'Deck ' . $letter,
                        'gang' => 'Gang' . $letter,
                        'outfit' => (string) (24000 + $i),
                    ];
                }

                foreach ([2, 3, 4] as $playerCount) {
                    $game = new class extends StatesTraitGame {
                        /** @var list<object> */
                        public array $assignableDecks = [];

                        public function getRandomAssignableStarterDeckCatalog(): array
                        {
                            return $this->assignableDecks !== []
                                ? $this->assignableDecks
                                : parent::getRandomAssignableStarterDeckCatalog();
                        }
                    };
                    $game->assignableDecks = $pool;
                    $players = [];
                    for ($i = 1; $i <= $playerCount; $i++) {
                        $players[$i] = ['player_name' => 'P' . $i];
                    }
                    $game->seedPlayers($players);
                    $game->bga->tableOptions->set(
                        Game::OPTIONS_PLAYER_DECKS,
                        Game::OPTIONS_PLAYER_DECKS_RANDOM_CORE
                    );

                    $game->stDeckAssignment();

                    $ids = [];
                    foreach ($players as $playerId => $_info) {
                        $deck = json_decode((string) $game->players[$playerId]['deck_source']);
                        $ids[] = $deck->id;
                    }
                    Assert::same($playerCount, count(array_unique($ids)), "unique at {$playerCount}p");
                    Assert::same(['buildTable'], $game->gamestate->transitions, "build at {$playerCount}p");
                }
            },

            'stDeckAssignment random unique drops duplicate catalog ids' => function () {
                $sloane = (object) [
                    'id' => 'SDSloaneGang',
                    'name' => 'Outlaws',
                    'gang' => 'Outlaws',
                    'outfit' => '24012',
                ];
                $lawDogs = (object) [
                    'id' => 'SDLawDogs',
                    'name' => 'Law Dogs',
                    'gang' => 'Law Dogs',
                    'outfit' => '24009',
                ];
                $game = new class extends StatesTraitGame {
                    /** @var list<object> */
                    public array $assignableDecks = [];

                    public function getRandomAssignableStarterDeckCatalog(): array
                    {
                        return $this->assignableDecks !== []
                            ? $this->assignableDecks
                            : parent::getRandomAssignableStarterDeckCatalog();
                    }
                };
                // Duplicate Sloane rows must not let both players receive Outlaws.
                $game->assignableDecks = [$sloane, $sloane, $lawDogs];
                $game->seedPlayers([
                    1 => ['player_name' => 'Alice'],
                    2 => ['player_name' => 'Bob'],
                ]);
                $game->bga->tableOptions->set(
                    Game::OPTIONS_PLAYER_DECKS,
                    Game::OPTIONS_PLAYER_DECKS_RANDOM_CORE
                );

                $game->stDeckAssignment();

                $alice = json_decode((string) $game->players[1]['deck_source']);
                $bob = json_decode((string) $game->players[2]['deck_source']);
                Assert::true($alice->id !== $bob->id, 'duplicate catalog rows still unique');
            },

            'stBuildDecks builds then transitions' => function () {
                $game = new StatesTraitGame();
                $game->seedPlayers([1 => ['player_name' => 'Alice']]);
                $game->setPlayerDeckSource(1, $game->findStarterDeckById('SDSloaneGang'));
                $game->stBuildDecks();
                Assert::same(1, $game->cards->countCardsInLocation('Home-1'), 'outfit');
                Assert::same([''], $game->gamestate->transitions, 'next');
            },

            'stSetupTable grants ghost rock, queues TableSetup, transitions' => function () {
                $game = $this->gameWithBuiltDecks();
                $game->stSetupTable();
                Assert::count(2, $game->notifsOfType('stash'), 'stash notifs');
                Assert::count(1, $game->eventRows, 'queued event');
                $event = unserialize(array_values($game->eventRows)[0]['event_serialized']);
                Assert::instanceOf(EventTableSetup::class, $event, 'table setup');
                Assert::same([''], $game->gamestate->transitions, 'next');
            },

            'stSetupTable rejects invalid deck_source' => function () {
                $game = new StatesTraitGame();
                $game->seedPlayers([1 => ['player_name' => 'Alice']]);
                $game->players[1]['deck_source'] = json_encode(['name' => 'Bad', 'gang' => 'Nope']);
                $game->players[1]['outfit_card_id'] = 1;
                Assert::throws(
                    fn() => $game->stSetupTable(),
                    'failed validation',
                    'invalid deck'
                );
            },

            'stSetupTable rejects missing outfit_card_id' => function () {
                $game = new StatesTraitGame();
                $game->seedPlayers([1 => ['player_name' => 'Alice']]);
                $game->setPlayerDeckSource(1, $game->findStarterDeckById('SDSloaneGang'));
                Assert::throws(
                    fn() => $game->stSetupTable(),
                    'no outfit_card_id',
                    'missing outfit id'
                );
            },

            'stRunEvents drains queue to endOfEvents' => function () {
                $game = new StatesTraitGame();
                $game->stRunEvents();
                Assert::same(['endOfEvents'], $game->gamestate->transitions, 'empty queue');
            },

            'stTossCoin picks a dealer among players' => function () {
                $game = new StatesTraitGame();
                $game->seedPlayers([
                    1 => ['player_name' => 'Alice'],
                    2 => ['player_name' => 'Bob'],
                ]);
                $game->stTossCoin();
                $dealer = (int) $game->globals->get(Game::DEALER);
                Assert::true(in_array($dealer, [1, 2], true), 'dealer is a player');
                Assert::same([$dealer], $game->gamestate->activePlayerChanges, 'active');
                Assert::count(1, $game->notifsOfType('dealer'), 'notif');
                Assert::same([''], $game->gamestate->transitions, 'next to choose starting dudes');
            },

            'stChooseStartingDudes stages deck cards into private hands' => function () {
                $game = $this->gameWithBuiltDecks();
                $game->stChooseStartingDudes();
                Assert::true(
                    $game->cards->countCardsInLocation('Hand-1') > 0,
                    'alice hand from her deck'
                );
                Assert::true(
                    $game->cards->countCardsInLocation('Hand-2') > 0,
                    'bob hand from his deck'
                );
                Assert::same(1, $game->gamestate->allMultiactiveCalls, 'multiactive');
            },

            'stDrawPlayHands shuffles, draws five each, notifies privately' => function () {
                $game = $this->gameWithBuiltDecks();
                $before1 = $game->cards->countCardsInLocation('Deck-1');
                $before2 = $game->cards->countCardsInLocation('Deck-2');
                $game->deckShuffles = [];
                $game->notify->messages = [];
                $game->gamestate->transitions = [];

                $game->stDrawPlayHands();

                Assert::same(5, $game->cards->countCardsInLocation('Hand-1'), 'alice hand');
                Assert::same(5, $game->cards->countCardsInLocation('Hand-2'), 'bob hand');
                Assert::same($before1 - 5, $game->cards->countCardsInLocation('Deck-1'), 'alice deck');
                Assert::same($before2 - 5, $game->cards->countCardsInLocation('Deck-2'), 'bob deck');
                Assert::true(count($game->deckShuffles) >= 2, 'both decks shuffled');

                $privateHands = array_values(array_filter(
                    $game->notify->messages,
                    static fn(array $m) => $m['type'] === 'playHand'
                ));
                Assert::count(2, $privateHands, 'private playHand notifs');
                Assert::same(5, count($privateHands[0]['args']['hand']), 'five props');
                Assert::same([''], $game->gamestate->transitions, 'next (Grifter placeholder)');
            },

            'stTossCoin throws with no players' => function () {
                $game = new StatesTraitGame();
                $game->players = [];
                Assert::throws(
                    fn() => $game->stTossCoin(),
                    'no players',
                    'empty table'
                );
            },

            'stNewDay increments Day, sets Gamblin phase, notifies and queues NewDay' => function () {
                $game = new StatesTraitGame();
                $game->globals->set(Game::DAY, 0);
                $game->globals->set(Game::PHASE, Game::PHASE_SELECTING_STARTING_GANG);
                $game->notify->messages = [];
                $game->gamestate->transitions = [];
                $game->eventRows = [];

                $game->stNewDay();

                Assert::same(1, (int) $game->globals->get(Game::DAY), 'day');
                Assert::same(Game::PHASE_GAMBLIN, $game->globals->get(Game::PHASE), 'phase');
                $notifs = $game->notifsOfType('newDay');
                Assert::count(1, $notifs, 'newDay notif');
                Assert::same(1, $notifs[0]['args']['day'], 'notif day');
                Assert::same("Gamblin'", $notifs[0]['args']['phase'], 'notif phase');
                Assert::contains('IT IS DAY', $notifs[0]['message'], 'capitalized day announcement');
                Assert::count(1, $game->eventRows, 'queued event');
                $event = unserialize(array_values($game->eventRows)[0]['event_serialized']);
                Assert::instanceOf(EventNewDay::class, $event, 'new day event');
                Assert::same(1, $event->dayNumber, 'event day number');
                Assert::same([''], $game->gamestate->transitions, 'next');
            },

            'stGamblinPhaseBegin queues EventGamblinPhaseBegin' => function () {
                $game = new StatesTraitGame();
                $game->eventRows = [];
                $game->gamestate->transitions = [];

                $game->stGamblinPhaseBegin();

                Assert::count(1, $game->eventRows, 'queued event');
                $event = unserialize(array_values($game->eventRows)[0]['event_serialized']);
                Assert::instanceOf(EventGamblinPhaseBegin::class, $event, 'gamblin begin');
                Assert::same([''], $game->gamestate->transitions, 'next');
            },

            'stGamblinPhaseEnd queues EventGamblinPhaseEnd' => function () {
                $game = new StatesTraitGame();
                $game->eventRows = [];
                $game->gamestate->transitions = [];

                $game->stGamblinPhaseEnd();

                Assert::count(1, $game->eventRows, 'queued event');
                $event = unserialize(array_values($game->eventRows)[0]['event_serialized']);
                Assert::instanceOf(EventGamblinPhaseEnd::class, $event, 'gamblin end');
                Assert::same([''], $game->gamestate->transitions, 'next');
            },

            'stProductionPhaseBegin sets phase and queues EventProductionPhaseBegin' => function () {
                $game = new StatesTraitGame();
                $game->eventRows = [];
                $game->gamestate->transitions = [];
                $game->notify->messages = [];
                $game->globals->set(Game::PHASE, Game::PHASE_GAMBLIN);

                $game->stProductionPhaseBegin();

                Assert::same(Game::PHASE_PRODUCTION, $game->globals->get(Game::PHASE), 'phase');
                $notifs = $game->notifsOfType('phaseChange');
                Assert::count(1, $notifs, 'phaseChange notif');
                Assert::same('Production', $notifs[0]['args']['phase'], 'notif phase');
                Assert::contains('IT IS', $notifs[0]['message'], 'capitalized phase announcement');
                Assert::count(1, $game->eventRows, 'queued event');
                $event = unserialize(array_values($game->eventRows)[0]['event_serialized']);
                Assert::instanceOf(EventProductionPhaseBegin::class, $event, 'production begin');
                Assert::same([''], $game->gamestate->transitions, 'next');
            },

            'stProductionPhase adds outfit ModifiedProduction in Dealer order' => function () {
                $game = $this->gameWithBuiltDecks();
                $game->globals->set(Game::DEALER, 2);
                $game->players[1]['player_stash'] = 10;
                $game->players[2]['player_stash'] = 7;
                $game->notify->messages = [];
                $game->gamestate->transitions = [];

                $outfit1 = $game->getCardObjectFromDb((int) $game->players[1]['outfit_card_id']);
                $outfit2 = $game->getCardObjectFromDb((int) $game->players[2]['outfit_card_id']);
                $prod1 = $outfit1->ModifiedProduction;
                $prod2 = $outfit2->ModifiedProduction;

                $game->stProductionPhase();

                Assert::same(10 + $prod1, (int) $game->players[1]['player_stash'], 'alice stash');
                Assert::same(10 + $prod1, (int) $game->players[1]['player_stash'], 'alice stash');
                Assert::same(7 + $prod2, (int) $game->players[2]['player_stash'], 'bob stash');
                Assert::same(7 + $prod2, (int) $game->players[2]['player_stash'], 'bob stash');

                $notifs = $game->notifsOfType('production');
                Assert::count(2, $notifs, 'one production notif per player');
                Assert::same(2, (int) $notifs[0]['args']['player_id'], 'dealer first');
                Assert::same($prod2, (int) $notifs[0]['args']['amount'], 'bob amount');
                Assert::same((int) $outfit2->Id, (int) $notifs[0]['args']['outfit_id'], 'bob outfit');
                Assert::same(1, (int) $notifs[1]['args']['player_id'], 'alice second');
                Assert::same($prod1, (int) $notifs[1]['args']['amount'], 'alice amount');
                Assert::contains('produces', $notifs[0]['message'], 'log announces production');
                Assert::contains('Stash:', $notifs[0]['message'], 'log announces stash');
                Assert::true(!str_contains($notifs[0]['message'], 'debt:'), 'no debt note when clear');
                Assert::same(7 + $prod2, (int) $notifs[0]['args']['stash'], 'bob stash in log');
                Assert::same([''], $game->gamestate->transitions, 'next');
            },

            'stProductionPhase notes bank debt in the log when owing' => function () {
                $game = $this->gameWithBuiltDecks();
                $game->globals->set(Game::DEALER, 1);
                $game->players[1]['player_bank_debt'] = 2;
                $game->notify->messages = [];
                $game->gamestate->transitions = [];

                $game->stProductionPhase();

                $alice = null;
                foreach ($game->notifsOfType('production') as $notif) {
                    if ((int) $notif['args']['player_id'] === 1) {
                        $alice = $notif;
                        break;
                    }
                }
                Assert::true($alice !== null, 'alice production notif');
                Assert::same(2, (int) $alice['args']['bank_debt'], 'debt in args');
                Assert::contains('debt:', $alice['message'], 'debt note in log');
            },

            'stProductionPhase uses ModifiedProduction not printed Production' => function () {
                $game = $this->gameWithBuiltDecks();
                $game->globals->set(Game::DEALER, 1);
                $outfitId = (int) $game->players[1]['outfit_card_id'];
                $outfit = $game->getCardObjectFromDb($outfitId);
                $outfit->ModifiedProduction = $outfit->Production + 2;
                $game->updateCardObjectInDb($outfit);
                $before = (int) $game->players[1]['player_stash'];
                $game->notify->messages = [];
                $game->gamestate->transitions = [];

                $game->stProductionPhase();

                $alice = $game->notifsOfType('production')[0];
                Assert::same($outfit->ModifiedProduction, (int) $alice['args']['amount'], 'modified amount');
                Assert::same(
                    $before + $outfit->ModifiedProduction,
                    (int) $game->players[1]['player_stash'],
                    'available increased by modified'
                );
            },

            'stProductionPhase adds ModifiedProduction from controlled deeds in play' => function () {
                $game = $this->gameWithBuiltDecks();
                $game->globals->set(Game::DEALER, 1);
                $game->players[1]['player_stash'] = 5;
                $game->notify->messages = [];
                $game->gamestate->transitions = [];

                $outfit = $game->getCardObjectFromDb((int) $game->players[1]['outfit_card_id']);
                $deed = $game->createCardInLocation(
                    '24125',
                    $game->getPlayerStreetLeftName(1),
                    1,
                    1
                );
                Assert::true($deed instanceof Deed, 'deed');
                Assert::true($deed->ModifiedProduction > 0, 'deed produces');

                $game->stProductionPhase();

                $expected = $outfit->ModifiedProduction + $deed->ModifiedProduction;
                Assert::same(5 + $expected, (int) $game->players[1]['player_stash'], 'outfit+deed');
                $alice = $game->notifsOfType('production')[0];
                Assert::same($expected, (int) $alice['args']['amount'], 'total amount');
                Assert::same($outfit->ModifiedProduction, (int) $alice['args']['outfit_amount'], 'outfit');
                Assert::same($deed->ModifiedProduction, (int) $alice['args']['deed_amount'], 'deeds');
                Assert::same([$deed->Id], $alice['args']['deed_ids'], 'deed ids');
            },

            'stProductionPhase skips deeds controlled by another player' => function () {
                $game = $this->gameWithBuiltDecks();
                $game->globals->set(Game::DEALER, 1);
                $game->players[1]['player_stash'] = 5;
                $game->notify->messages = [];
                $game->gamestate->transitions = [];

                $outfit = $game->getCardObjectFromDb((int) $game->players[1]['outfit_card_id']);
                // Alice owns the deed but Bob controls it — no production for Alice.
                $deed = $game->createCardInLocation(
                    '24125',
                    $game->getPlayerStreetLeftName(1),
                    1,
                    2
                );
                Assert::true($deed instanceof Deed, 'deed');

                $game->stProductionPhase();

                Assert::same(
                    5 + $outfit->ModifiedProduction,
                    (int) $game->players[1]['player_stash'],
                    'outfit only'
                );
                $alice = $game->notifsOfType('production')[0];
                Assert::same(0, (int) $alice['args']['deed_amount'], 'no deed GR');
                Assert::same([], $alice['args']['deed_ids'], 'no deed ids');
            },

            'stProductionPhase logs each producing card before the player total' => function () {
                $game = $this->gameWithBuiltDecks();
                $game->globals->set(Game::DEALER, 1);
                $game->notify->messages = [];
                $game->gamestate->transitions = [];

                $outfit = $game->getCardObjectFromDb((int) $game->players[1]['outfit_card_id']);
                $deed = $game->createCardInLocation(
                    '24125',
                    $game->getPlayerStreetLeftName(1),
                    1,
                    1
                );
                Assert::true($deed instanceof Deed, 'deed');
                $deed->ModifiedProduction = $deed->Production + 2;
                $game->updateCardObjectInDb($deed);

                $zeroDeed = $game->createCardInLocation(
                    '24104',
                    $game->getPlayerStreetRightName(1),
                    1,
                    1
                );
                Assert::true($zeroDeed instanceof Deed, 'zero deed');
                Assert::same(0, (int) $zeroDeed->ModifiedProduction, 'zero production');

                $stolen = $game->createCardInLocation(
                    '24125',
                    $game->getPlayerStreetLeftName(1),
                    1,
                    2
                );
                Assert::true($stolen instanceof Deed, 'stolen deed');

                $game->stProductionPhase();

                $cardLogs = [];
                foreach ($game->notifsOfType('message') as $notif) {
                    if (!str_contains($notif['message'], 'Ghost Rock from')) {
                        continue;
                    }
                    $cardLogs[] = $notif;
                }

                $outfitLog = null;
                $deedLog = null;
                foreach ($cardLogs as $notif) {
                    if ((int) $notif['args']['player_id'] !== 1) {
                        continue;
                    }
                    if ((int) $notif['args']['card_id'] === (int) $outfit->Id) {
                        $outfitLog = $notif;
                    }
                    if ((int) $notif['args']['card_id'] === (int) $deed->Id) {
                        $deedLog = $notif;
                    }
                    Assert::true(
                        (int) $notif['args']['card_id'] !== (int) $zeroDeed->Id,
                        'zero-production deed skipped'
                    );
                    Assert::true(
                        (int) $notif['args']['card_id'] !== (int) $stolen->Id,
                        'deed owned by another player skipped'
                    );
                }

                Assert::true($outfitLog !== null, 'outfit production log');
                Assert::same((int) $outfit->ModifiedProduction, (int) $outfitLog['args']['amount'], 'outfit amount');
                Assert::same($outfit->getInjectCode(), $outfitLog['args']['card_inject_code'], 'outfit inject');
                Assert::contains('${card_inject_code}', $outfitLog['message'], 'outfit inject token');

                Assert::true($deedLog !== null, 'deed production log');
                Assert::same((int) $deed->ModifiedProduction, (int) $deedLog['args']['amount'], 'modified deed amount');
                Assert::same($deed->getInjectCode(), $deedLog['args']['card_inject_code'], 'deed inject');

                $messages = $game->notify->messages;
                $outfitIndex = null;
                $deedIndex = null;
                $totalIndex = null;
                foreach ($messages as $i => $notif) {
                    if (
                        $notif['type'] === 'message'
                        && (int) ($notif['args']['player_id'] ?? 0) === 1
                        && (int) ($notif['args']['card_id'] ?? 0) === (int) $outfit->Id
                    ) {
                        $outfitIndex = $i;
                    }
                    if (
                        $notif['type'] === 'message'
                        && (int) ($notif['args']['player_id'] ?? 0) === 1
                        && (int) ($notif['args']['card_id'] ?? 0) === (int) $deed->Id
                    ) {
                        $deedIndex = $i;
                    }
                    if (
                        $notif['type'] === 'production'
                        && (int) ($notif['args']['player_id'] ?? 0) === 1
                    ) {
                        $totalIndex = $i;
                    }
                }
                Assert::true($outfitIndex !== null && $deedIndex !== null && $totalIndex !== null, 'log indexes');
                Assert::true($outfitIndex < $deedIndex, 'outfit before deed');
                Assert::true($deedIndex < $totalIndex, 'card logs before player total');
            },

            'getAllDatas control sums ModifiedControl of deeds the player controls' => function () {
                $game = $this->gameWithBuiltDecks();
                // Circle M Ranch — Control 1; Alice owns, Bob controls → Bob's CP.
                $deed = $game->createCardInLocation(
                    '24125',
                    $game->getPlayerStreetLeftName(1),
                    1,
                    2
                );
                Assert::true($deed instanceof Deed, 'deed');
                Assert::true($deed->Control > 0, 'printed control');
                $deed->ModifiedControl = $deed->Control + 2;
                $game->updateCardObjectInDb($deed);

                $data = $game->getAllDatas();
                Assert::same(0, (int) $data['players'][1]['control'], 'owner without control');
                Assert::same(
                    $deed->ModifiedControl,
                    (int) $data['players'][2]['control'],
                    'controller gets modified control'
                );
            },

            'getAllDatas control includes ModifiedControl of dudes the player controls' => function () {
                $game = $this->gameWithBuiltDecks();
                $deed = $game->createCardInLocation(
                    '24125',
                    $game->getPlayerStreetLeftName(1),
                    1,
                    1
                );
                Assert::true($deed instanceof Deed, 'deed');
                $deed->ModifiedControl = $deed->Control;
                $game->updateCardObjectInDb($deed);

                $dude = $game->createCardInLocation('24070', 'Home-1', 1, 1);
                Assert::true($dude instanceof Dude, 'dude');
                $dude->Control = 0;
                $dude->ModifiedControl = 2;
                $game->updateCardObjectInDb($dude);

                $opponentDude = $game->createCardInLocation('24070', 'Home-2', 2, 2);
                Assert::true($opponentDude instanceof Dude, 'opponent dude');
                $opponentDude->ModifiedControl = 5;
                $game->updateCardObjectInDb($opponentDude);

                $data = $game->getAllDatas();
                Assert::same(
                    $deed->ModifiedControl + $dude->ModifiedControl,
                    (int) $data['players'][1]['control'],
                    'deed + dude control'
                );
                Assert::same(
                    $opponentDude->ModifiedControl,
                    (int) $data['players'][2]['control'],
                    'opponent dude only'
                );
            },

            'stProductionPhaseEnd queues EventProductionPhaseEnd' => function () {
                $game = new StatesTraitGame();
                $game->eventRows = [];
                $game->gamestate->transitions = [];

                $game->stProductionPhaseEnd();

                Assert::count(1, $game->eventRows, 'queued event');
                $event = unserialize(array_values($game->eventRows)[0]['event_serialized']);
                Assert::instanceOf(EventProductionPhaseEnd::class, $event, 'production end');
                Assert::same([''], $game->gamestate->transitions, 'next');
            },

            'stUpkeepPhaseBegin sets phase and queues EventUpkeepPhaseBegin' => function () {
                $game = new StatesTraitGame();
                $game->eventRows = [];
                $game->gamestate->transitions = [];
                $game->notify->messages = [];
                $game->globals->set(Game::PHASE, Game::PHASE_PRODUCTION);

                $game->stUpkeepPhaseBegin();

                Assert::same(Game::PHASE_UPKEEP, $game->globals->get(Game::PHASE), 'phase');
                $notifs = $game->notifsOfType('phaseChange');
                Assert::count(1, $notifs, 'phaseChange notif');
                Assert::same('Upkeep', $notifs[0]['args']['phase'], 'notif phase');
                Assert::contains('IT IS', $notifs[0]['message'], 'capitalized phase announcement');
                Assert::count(1, $game->eventRows, 'queued event');
                $event = unserialize(array_values($game->eventRows)[0]['event_serialized']);
                Assert::instanceOf(EventUpkeepPhaseBegin::class, $event, 'upkeep begin');
                Assert::same([''], $game->gamestate->transitions, 'next');
            },

            'stUpkeepCheck pays when every player can afford total upkeep' => function () {
                $game = $this->gameWithBuiltDecks();
                $game->globals->set(Game::DEALER, 1);
                $game->globals->set(Game::UPKEEP_CHECK_PLAYER, 0);
                $dude = $this->moveFirstDudeFromDeckToHome($game, 1);
                $dude->ModifiedUpkeep = 2;
                $game->updateCardObjectInDb($dude);
                $game->players[1]['player_stash'] = 5;
                $game->players[2]['player_stash'] = 5;
                $game->gamestate->transitions = [];
                $game->gamestate->activePlayerChanges = [];

                $game->stUpkeepCheck();

                Assert::same(['pay'], $game->gamestate->transitions, 'to pay');
                Assert::same(0, (int) $game->globals->get(Game::UPKEEP_CHECK_PLAYER), 'cleared');
            },

            'stUpkeepCheck opens discard for broke player in Dealer order' => function () {
                $game = $this->gameWithBuiltDecks();
                $game->globals->set(Game::DEALER, 2);
                $game->globals->set(Game::UPKEEP_CHECK_PLAYER, 0);
                $dude2 = $this->moveFirstDudeFromDeckToHome($game, 2);
                $dude2->ModifiedUpkeep = 5;
                $game->updateCardObjectInDb($dude2);
                $game->players[2]['player_stash'] = 1;
                $game->players[1]['player_stash'] = 10;
                $game->gamestate->transitions = [];
                $game->gamestate->activePlayerChanges = [];
                $game->notify->messages = [];

                $game->stUpkeepCheck();

                Assert::same(['discard'], $game->gamestate->transitions, 'to discard');
                Assert::same(2, (int) $game->globals->get(Game::UPKEEP_CHECK_PLAYER), 'resume bob');
                Assert::same([2], $game->gamestate->activePlayerChanges, 'bob active');
                $log = $game->notifsOfType('message');
                Assert::count(1, $log, 'must-discard log');
                Assert::same(2, (int) $log[0]['args']['player_id'], 'bob in log');
                Assert::contains('must discard', $log[0]['message'], 'log text');
                Assert::same(1, (int) $log[0]['args']['stash'], 'stash in log');
                Assert::same(5, (int) $log[0]['args']['upkeep'], 'upkeep in log');
            },

            'stUpkeepCheck resumes after prior player and continues clockwise' => function () {
                $game = $this->gameWithBuiltDecks();
                $game->globals->set(Game::DEALER, 2);
                $game->globals->set(Game::UPKEEP_CHECK_PLAYER, 2);
                $dude2 = $this->moveFirstDudeFromDeckToHome($game, 2);
                $dude2->ModifiedUpkeep = 1;
                $game->updateCardObjectInDb($dude2);
                $dude1 = $this->moveFirstDudeFromDeckToHome($game, 1);
                $dude1->ModifiedUpkeep = 4;
                $game->updateCardObjectInDb($dude1);
                $game->players[2]['player_stash'] = 5;
                $game->players[1]['player_stash'] = 1;
                $game->gamestate->transitions = [];
                $game->gamestate->activePlayerChanges = [];

                $game->stUpkeepCheck();

                Assert::same(['discard'], $game->gamestate->transitions, 'alice needs discard');
                Assert::same(1, (int) $game->globals->get(Game::UPKEEP_CHECK_PLAYER), 'resume alice');
                Assert::same([1], $game->gamestate->activePlayerChanges, 'alice active');
            },

            'stUpkeepPhase pays ModifiedUpkeep in Dealer order and announces Stash' => function () {
                $game = $this->gameWithBuiltDecks();
                $game->globals->set(Game::DEALER, 2);
                $dude2 = $this->moveFirstDudeFromDeckToHome($game, 2);
                $dude1 = $this->moveFirstDudeFromDeckToHome($game, 1);
                $dude2->ModifiedUpkeep = 2;
                $dude1->ModifiedUpkeep = 1;
                $game->updateCardObjectInDb($dude2);
                $game->updateCardObjectInDb($dude1);

                $game->players[1]['player_stash'] = 10;
                $game->players[2]['player_stash'] = 7;
                $game->notify->messages = [];
                $game->gamestate->transitions = [];

                $game->stUpkeepPhase();

                Assert::same(7 - 2, (int) $game->players[2]['player_stash'], 'bob stash');
                Assert::same(7 - 2, (int) $game->players[2]['player_stash'], 'bob stash');
                Assert::same(10 - 1, (int) $game->players[1]['player_stash'], 'alice stash');
                Assert::same(10 - 1, (int) $game->players[1]['player_stash'], 'alice stash');

                $notifs = $game->notifsOfType('upkeep');
                Assert::count(2, $notifs, 'one upkeep notif per dude');
                Assert::same(2, (int) $notifs[0]['args']['player_id'], 'dealer first');
                Assert::same(2, (int) $notifs[0]['args']['amount'], 'bob amount');
                Assert::same((int) $dude2->Id, (int) $notifs[0]['args']['card_id'], 'bob dude');
                Assert::same(5, (int) $notifs[0]['args']['stash'], 'bob stash in log');
                Assert::same(1, (int) $notifs[1]['args']['player_id'], 'alice second');
                Assert::same(1, (int) $notifs[1]['args']['amount'], 'alice amount');
                Assert::contains('upkeep', $notifs[0]['message'], 'log announces upkeep');
                Assert::contains('Stash:', $notifs[0]['message'], 'log announces stash');
                Assert::same([''], $game->gamestate->transitions, 'next');
            },

            'stUpkeepPhase uses ModifiedUpkeep not printed Upkeep' => function () {
                $game = $this->gameWithBuiltDecks();
                $game->globals->set(Game::DEALER, 1);
                $dude = $this->moveFirstDudeFromDeckToHome($game, 1);
                $dude->ModifiedUpkeep = $dude->Upkeep + 3;
                $game->updateCardObjectInDb($dude);
                $before = (int) $game->players[1]['player_stash'];
                $game->notify->messages = [];
                $game->gamestate->transitions = [];

                $game->stUpkeepPhase();

                $notif = $game->notifsOfType('upkeep')[0];
                Assert::same($dude->ModifiedUpkeep, (int) $notif['args']['amount'], 'modified amount');
                Assert::same(
                    $before - $dude->ModifiedUpkeep,
                    (int) $game->players[1]['player_stash'],
                    'available decreased by modified'
                );
            },

            'stUpkeepPhase adds influence and explains other-faction upkeep in the log' => function () {
                $game = $this->gameWithBuiltDecks();
                $game->globals->set(Game::DEALER, 1);
                // Player 1 is Sloane (Outlaws); seat a Law Dogs dude.
                $dude = $game->createCardInLocation('24070', 'Home-1', 1, 1);
                $dude->ModifiedUpkeep = 1;
                $dude->ModifiedInfluence = 2;
                $game->updateCardObjectInDb($dude);
                $game->players[1]['player_stash'] = 10;
                $game->notify->messages = [];
                $game->gamestate->transitions = [];

                $game->stUpkeepPhase();

                Assert::same(7, (int) $game->players[1]['player_stash'], '1+2 paid');
                $notif = $game->notifsOfType('upkeep')[0];
                Assert::same(3, (int) $notif['args']['amount'], 'payable amount');
                Assert::same(1, (int) $notif['args']['base_upkeep'], 'base');
                Assert::same(2, (int) $notif['args']['faction_surcharge'], 'surcharge');
                Assert::contains('other faction', $notif['message'], 'log explains surcharge');
                Assert::contains('influence', $notif['message'], 'log mentions influence');
            },

            'stUpkeepPhaseEnd queues EventUpkeepPhaseEnd' => function () {
                $game = new StatesTraitGame();
                $game->eventRows = [];
                $game->gamestate->transitions = [];

                $game->stUpkeepPhaseEnd();

                Assert::count(1, $game->eventRows, 'queued event');
                $event = unserialize(array_values($game->eventRows)[0]['event_serialized']);
                Assert::instanceOf(EventUpkeepPhaseEnd::class, $event, 'upkeep end');
                Assert::same([''], $game->gamestate->transitions, 'next');
            },

            'stHighNoonBegin sets phase, Dealer active, and queues EventHighNoonBegin' => function () {
                $game = new StatesTraitGame();
                $game->eventRows = [];
                $game->gamestate->transitions = [];
                $game->gamestate->activePlayerChanges = [];
                $game->notify->messages = [];
                $game->globals->set(Game::PHASE, Game::PHASE_UPKEEP);
                $game->globals->set(Game::DEALER, 2);

                $game->stHighNoonBegin();

                Assert::same(Game::PHASE_HIGH_NOON, $game->globals->get(Game::PHASE), 'phase');
                Assert::same(0, (int) $game->globals->get(Game::PASS_COUNT, -1), 'pass streak cleared');
                $notifs = $game->notifsOfType('phaseChange');
                Assert::count(1, $notifs, 'phaseChange notif');
                Assert::same('High Noon', $notifs[0]['args']['phase'], 'notif phase');
                Assert::contains('IT IS', $notifs[0]['message'], 'capitalized phase announcement');
                Assert::same([2], $game->gamestate->activePlayerChanges, 'dealer active');
                Assert::count(1, $game->eventRows, 'queued event');
                $event = unserialize(array_values($game->eventRows)[0]['event_serialized']);
                Assert::instanceOf(EventHighNoonBegin::class, $event, 'high noon begin');
                Assert::same([''], $game->gamestate->transitions, 'next');
            },

            'stHighNoonEnd queues EventHighNoonEnd' => function () {
                $game = new StatesTraitGame();
                $game->eventRows = [];
                $game->gamestate->transitions = [];

                $game->stHighNoonEnd();

                Assert::count(1, $game->eventRows, 'queued event');
                $event = unserialize(array_values($game->eventRows)[0]['event_serialized']);
                Assert::instanceOf(EventHighNoonEnd::class, $event, 'high noon end');
                Assert::same([''], $game->gamestate->transitions, 'next');
            },

            'High Noon end chain drains Sundown begin events (GS1 2200)' => function () {
                $game = $this->gameWithBuiltDecks();
                $game->gamestate = new class extends \Bga\Games\doomtown\Tests\Harness\FakeGamestate {
                    public int $state = 214;

                    public function nextState(?string $transition = null): void
                    {
                        parent::nextState($transition);
                        if ($this->game === null) {
                            return;
                        }
                        $host = $this->game;
                        if ($this->state === 214) {
                            $this->state = 2140;
                            $host->stRunEvents();
                            return;
                        }
                        if ($this->state === 2140 && $transition === 'endOfEvents') {
                            $this->state = 220;
                            $host->stSundownBegin();
                            return;
                        }
                        if ($this->state === 220) {
                            $this->state = 2200;
                            $host->stRunEvents();
                            return;
                        }
                        if ($this->state === 2200 && $transition === 'endOfEvents') {
                            $this->state = 230;
                        }
                    }
                };
                $game->gamestate->game = $game;
                $game->eventRows = [];
                $game->notify->messages = [];

                $game->stHighNoonEnd();

                Assert::same(230, $game->gamestate->state, 'reached Sundown check');
                Assert::same(0, count($game->eventRows), 'sundown begin drained');
                Assert::true(
                    in_array('endOfEvents', $game->gamestate->transitions, true),
                    'sundown begin hub transitioned'
                );
            },

            'stSundownBegin sets phase and queues EventSundownBegin' => function () {
                $game = new StatesTraitGame();
                $game->eventRows = [];
                $game->gamestate->transitions = [];
                $game->notify->messages = [];
                $game->globals->set(Game::PHASE, Game::PHASE_HIGH_NOON);
                $game->globals->set(Game::PASS_COUNT, 2);

                $game->stSundownBegin();

                Assert::same(Game::PHASE_SUNDOWN, $game->globals->get(Game::PHASE), 'phase');
                Assert::same(0, (int) $game->globals->get(Game::PASS_COUNT, -1), 'pass cleared');
                $sundownNotif = $game->notifsOfType('phaseChange')[0];
                Assert::same('Sundown', $sundownNotif['args']['phase'], 'notif');
                Assert::contains('IT IS', $sundownNotif['message'], 'capitalized phase announcement');
                Assert::count(1, $game->eventRows, 'queued event');
                $event = unserialize(array_values($game->eventRows)[0]['event_serialized']);
                Assert::instanceOf(EventSundownBegin::class, $event, 'sundown begin');
                Assert::same([''], $game->gamestate->transitions, 'events hub');
            },

            'stSundown continues when nobody beats influence' => function () {
                $game = $this->gameWithBuiltDecks();
                $game->gamestate->transitions = [];
                $game->notify->messages = [];

                $game->stSundown();

                Assert::same(['continue'], $game->gamestate->transitions, 'no winner');
                Assert::count(1, $game->notifsOfType('sundownCheck'), 'check notif');
                Assert::contains(
                    'Nobody controls the town',
                    $game->notifsOfType('message')[0]['message'],
                    'continue log'
                );
            },

            'stSundown ends game when control beats opponent influence' => function () {
                $game = $this->gameWithBuiltDecks();
                $game->gamestate->transitions = [];
                $game->notify->messages = [];

                $deed = $game->createCardInLocation(
                    '24125',
                    $game->getPlayerStreetLeftName(1),
                    1,
                    1
                );
                Assert::true($deed instanceof Deed, 'deed');
                $deed->ModifiedControl = 5;
                $game->updateCardObjectInDb($deed);

                $opponentDude = $game->createCardInLocation('24070', 'Home-2', 2, 2);
                Assert::true($opponentDude instanceof Dude, 'dude');
                $opponentDude->ModifiedInfluence = 1;
                $game->updateCardObjectInDb($opponentDude);

                $game->stSundown();

                Assert::same(['endOfGame'], $game->gamestate->transitions, 'winner');
                Assert::same(1, (int) $game->players[1]['player_score'], 'alice score');
                Assert::same(0, (int) $game->players[2]['player_score'], 'bob score');
                Assert::count(1, $game->notifsOfType('victory'), 'victory notif');
            },

            'stSundown mutual beat with equal control continues' => function () {
                $game = $this->gameWithBuiltDecks();
                $game->gamestate->transitions = [];
                $game->notify->messages = [];

                $deedA = $game->createCardInLocation(
                    '24125',
                    $game->getPlayerStreetLeftName(1),
                    1,
                    1
                );
                Assert::true($deedA instanceof Deed, 'deed A');
                $deedA->ModifiedControl = 3;
                $game->updateCardObjectInDb($deedA);

                $deedB = $game->createCardInLocation(
                    '24125',
                    $game->getPlayerStreetLeftName(2),
                    2,
                    2
                );
                Assert::true($deedB instanceof Deed, 'deed B');
                $deedB->ModifiedControl = 3;
                $game->updateCardObjectInDb($deedB);

                // Influence 0 for both → each CP 3 beats the other's influence.
                $game->stSundown();

                Assert::same(['continue'], $game->gamestate->transitions, 'tied control');
            },

            'stSundown mutual beat awards most control' => function () {
                $game = $this->gameWithBuiltDecks();
                $game->gamestate->transitions = [];
                $game->notify->messages = [];

                $deedA = $game->createCardInLocation(
                    '24125',
                    $game->getPlayerStreetLeftName(1),
                    1,
                    1
                );
                Assert::true($deedA instanceof Deed, 'deed A');
                $deedA->ModifiedControl = 4;
                $game->updateCardObjectInDb($deedA);

                $deedB = $game->createCardInLocation(
                    '24125',
                    $game->getPlayerStreetLeftName(2),
                    2,
                    2
                );
                Assert::true($deedB instanceof Deed, 'deed B');
                $deedB->ModifiedControl = 2;
                $game->updateCardObjectInDb($deedB);

                $game->stSundown();

                Assert::same(['endOfGame'], $game->gamestate->transitions, 'alice more CP');
                Assert::same(1, (int) $game->players[1]['player_score'], 'alice wins');
            },

            'stSundownEnd queues EventSundownEnd' => function () {
                $game = new StatesTraitGame();
                $game->eventRows = [];
                $game->gamestate->transitions = [];

                $game->stSundownEnd();

                Assert::count(1, $game->eventRows, 'queued event');
                $event = unserialize(array_values($game->eventRows)[0]['event_serialized']);
                Assert::instanceOf(EventSundownEnd::class, $event, 'sundown end');
                Assert::same([''], $game->gamestate->transitions, 'events hub');
            },

            'stSundown multiplayer awards VP and ends when threshold met' => function () {
                $game = new StatesTraitGame();
                $game->seedPlayers([
                    1 => ['player_name' => 'Alice', 'player_color' => 'aa0000'],
                    2 => ['player_name' => 'Bob', 'player_color' => '0000aa'],
                    3 => ['player_name' => 'Carol', 'player_color' => '00aa00'],
                ]);
                $game->setPlayerDeckSource(1, $game->findStarterDeckById('SDSloaneGang'));
                $game->setPlayerDeckSource(2, $game->findStarterDeckById('SDLawDogs'));
                $game->setPlayerDeckSource(3, $game->findStarterDeckById('SDSloaneGang'));
                $game->buildDecks();
                $game->notify->messages = [];
                $game->gamestate->transitions = [];

                $deed = $game->createCardInLocation(
                    '24125',
                    $game->getPlayerStreetLeftName(1),
                    1,
                    1
                );
                Assert::true($deed instanceof Deed, 'deed');
                $deed->ModifiedControl = 5;
                $game->updateCardObjectInDb($deed);

                foreach ([2, 3] as $pid) {
                    $dude = $game->createCardInLocation('24070', 'Home-' . $pid, $pid, $pid);
                    Assert::true($dude instanceof Dude, 'dude ' . $pid);
                    $dude->ModifiedInfluence = 1;
                    $game->updateCardObjectInDb($dude);
                }

                $game->stSundown();

                // 3 players → need 2 VP; Alice beats both → 2 VP kept as BGA score.
                Assert::same(['endOfGame'], $game->gamestate->transitions, 'alice wins');
                Assert::same(2, (int) $game->players[1]['player_score'], 'alice VP score');
                Assert::same(0, (int) $game->players[2]['player_score'], 'bob VP');
                Assert::same(0, (int) $game->players[3]['player_score'], 'carol VP');
                Assert::count(1, $game->notifsOfType('victoryPoints'), 'VP notif');
            },

            'stHighNoonBegin rejects missing Dealer' => function () {
                $game = new StatesTraitGame();
                $game->globals->set(Game::DEALER, 0);
                $threw = false;
                try {
                    $game->stHighNoonBegin();
                } catch (\Throwable $e) {
                    $threw = true;
                    Assert::contains('Dealer', $e->getMessage(), 'mentions dealer');
                }
                Assert::true($threw, 'threw');
            },

            'stUpkeepCheck requires discard when other-faction surcharge exceeds Stash' => function () {
                $game = $this->gameWithBuiltDecks();
                $game->globals->set(Game::DEALER, 1);
                $game->globals->set(Game::UPKEEP_CHECK_PLAYER, 0);
                $dude = $game->createCardInLocation('24070', 'Home-1', 1, 1);
                $dude->ModifiedUpkeep = 1;
                $dude->ModifiedInfluence = 2;
                $game->updateCardObjectInDb($dude);
                $game->players[1]['player_stash'] = 2;
                $game->players[2]['player_stash'] = 10;
                $game->gamestate->transitions = [];
                $game->notify->messages = [];

                $game->stUpkeepCheck();

                Assert::same(['discard'], $game->gamestate->transitions, 'cannot afford 3');
                $log = $game->notifsOfType('message');
                Assert::same(3, (int) $log[0]['args']['upkeep'], 'payable total in log');
            },

            'stGamblin antes 1 GR each, stores ANTE, draws gambling hands' => function () {
                $game = $this->gameWithBuiltDecks();
                $game->drawPlayHand(1, 5);
                $game->drawPlayHand(2, 5);
                $before1 = (int) $game->players[1]['player_stash'];
                $before2 = (int) $game->players[2]['player_stash'];
                $playHand1 = $game->cards->countCardsInLocation('Hand-1');
                $deckBefore1 = $game->cards->countCardsInLocation('Deck-1');
                $game->notify->messages = [];
                $game->gamestate->allMultiactiveCalls = 0;

                $game->stGamblin();

                Assert::same(2, (int) $game->globals->get(Game::ANTE), 'ante pot');
                Assert::same($before1 - 1, (int) $game->players[1]['player_stash'], 'alice GR');
                Assert::same($before2 - 1, (int) $game->players[2]['player_stash'], 'bob GR');
                Assert::same(
                    $before1 - 1,
                    (int) $game->players[1]['player_stash'],
                    'alice stash'
                );
                Assert::same(5, $game->cards->countCardsInLocation('GamblingHand-1'), 'alice Lowball');
                Assert::same(5, $game->cards->countCardsInLocation('GamblingHand-2'), 'bob Lowball');
                Assert::same($playHand1, $game->cards->countCardsInLocation('Hand-1'), 'play hand intact');
                Assert::same($deckBefore1 - 5, $game->cards->countCardsInLocation('Deck-1'), 'deck drew 5');

                $antes = $game->notifsOfType('ante');
                Assert::count(2, $antes, 'ante notifs');
                Assert::same(1, $antes[0]['args']['ante'], 'first ante total');
                Assert::same(2, $antes[1]['args']['ante'], 'second ante total');

                $privateHands = array_values(array_filter(
                    $game->notify->messages,
                    static fn(array $m) => $m['type'] === 'gamblingHand'
                ));
                Assert::count(2, $privateHands, 'private gamblingHand notifs');
                Assert::same(5, count($privateHands[0]['args']['hand']), 'five props');
                Assert::same(1, $game->gamestate->allMultiactiveCalls, 'multiactive');
            },

            'stGamblin allows borrowing when a player has 0 Ghost Rock' => function () {
                $game = $this->gameWithBuiltDecks();
                $game->players[1]['player_stash'] = 0;
                $game->players[1]['player_bank_debt'] = 0;
                $game->notify->messages = [];

                $game->stGamblin();

                Assert::same(0, (int) $game->players[1]['player_stash'], 'stash stays 0');
                Assert::same(0, (int) $game->players[1]['player_stash'], 'stash stays 0');
                Assert::same(1, (int) $game->players[1]['player_bank_debt'], 'owes bank 1');
                Assert::same(2, (int) $game->globals->get(Game::ANTE), 'pot still full');
                $antes = $game->notifsOfType('ante');
                $aliceAnte = null;
                foreach ($antes as $notif) {
                    if ((int) $notif['args']['player_id'] === 1) {
                        $aliceAnte = $notif;
                        break;
                    }
                }
                Assert::true($aliceAnte !== null, 'alice ante notif');
                Assert::true((bool) $aliceAnte['args']['borrowed'], 'borrowed flag');
                Assert::same(1, (int) $aliceAnte['args']['bank_debt'], 'debt in notif');
                Assert::contains('borrows', $aliceAnte['message'], 'borrow log');
            },

            'stGamblin accumulates bank debt across days' => function () {
                $game = $this->gameWithBuiltDecks();
                $game->players[1]['player_stash'] = 0;
                $game->players[1]['player_bank_debt'] = 1;

                $game->stGamblin();

                Assert::same(2, (int) $game->players[1]['player_bank_debt'], 'debt accumulates');
                Assert::same(0, (int) $game->players[1]['player_stash'], 'stash still 0');
            },

            'stGamblinResolution notes bank debt when Lowball winner still owes' => function () {
                $game = $this->gameWithBuiltDecks();
                $game->globals->set(Game::DEALER, 2);
                $game->players[1]['player_stash'] = 0;
                $game->players[1]['player_bank_debt'] = 0;
                $game->stGamblin();
                Assert::same(1, (int) $game->players[1]['player_bank_debt'], 'borrowed ante');
                $this->forceGamblingHandFaces($game, 1, [
                    [1, 'Clubs'], [3, 'Diams'], [7, 'Spades'], [11, 'Clubs'], [13, 'Spades'],
                ]);
                $this->forceGamblingHandFaces($game, 2, [
                    [10, 'Hearts'], [10, 'Clubs'], [2, 'Spades'], [4, 'Diams'], [6, 'Hearts'],
                ]);
                $game->notify->messages = [];
                $game->eventRows = [];
                $game->gamestate->transitions = [];

                $game->stGamblinResolution();

                Assert::same(1, (int) $game->globals->get(Game::DEALER), 'alice wins');
                Assert::same(1, (int) $game->players[1]['player_bank_debt'], 'debt uncleared by pot');
                $dealer = $game->notifsOfType('dealer')[0];
                Assert::same(1, (int) $dealer['args']['bank_debt'], 'debt in args');
                Assert::contains('debt:', $dealer['message'], 'debt note in Lowball win log');
            },

            'stUpkeepRepayBank announces repayment and updates stash before discard' => function () {
                $game = $this->gameWithBuiltDecks();
                $game->globals->set(Game::DEALER, 1);
                $game->players[1]['player_stash'] = 5;
                $game->players[1]['player_bank_debt'] = 1;
                $game->players[2]['player_stash'] = 3;
                $game->players[2]['player_bank_debt'] = 2;
                $game->notify->messages = [];
                $game->gamestate->transitions = [];

                $game->stUpkeepRepayBank();

                Assert::same(0, (int) $game->players[1]['player_bank_debt'], 'alice cleared');
                Assert::same(4, (int) $game->players[1]['player_stash'], 'alice stash');
                Assert::same(0, (int) $game->players[2]['player_bank_debt'], 'bob cleared');
                Assert::same(1, (int) $game->players[2]['player_stash'], 'bob stash');
                $repay = $game->notifsOfType('bankDebtRepay');
                Assert::count(2, $repay, 'both repay notifs');
                Assert::same(1, (int) $repay[0]['args']['player_id'], 'dealer first');
                Assert::same(1, (int) $repay[0]['args']['amount'], 'alice amount');
                Assert::same(4, (int) $repay[0]['args']['stash'], 'alice stash in notif');
                Assert::same([''], $game->gamestate->transitions, 'to check');
            },

            'stUpkeepRepayBank partially repays when stash is short' => function () {
                $game = $this->gameWithBuiltDecks();
                $game->globals->set(Game::DEALER, 1);
                $game->players[1]['player_stash'] = 1;
                $game->players[1]['player_bank_debt'] = 2;
                $game->notify->messages = [];
                $game->gamestate->transitions = [];

                $game->stUpkeepRepayBank();

                Assert::same(1, (int) $game->players[1]['player_bank_debt'], 'debt remains');
                Assert::same(0, (int) $game->players[1]['player_stash'], 'stash emptied');
                Assert::count(1, $game->notifsOfType('bankDebtRepay'), 'partial repay');
            },

            'stUpkeepRepayBank skips players with no debt' => function () {
                $game = $this->gameWithBuiltDecks();
                $game->globals->set(Game::DEALER, 1);
                $game->players[1]['player_stash'] = 5;
                $game->players[1]['player_bank_debt'] = 0;
                $game->notify->messages = [];

                $game->stUpkeepRepayBank();

                Assert::same(5, (int) $game->players[1]['player_stash'], 'unchanged');
                Assert::count(0, $game->notifsOfType('bankDebtRepay'), 'no repay');
            },

            'stUpkeepPhase pays dudes after debt already cleared' => function () {
                $game = $this->gameWithBuiltDecks();
                $game->globals->set(Game::DEALER, 1);
                $dude = $this->moveFirstDudeFromDeckToHome($game, 1);
                $dude->ModifiedUpkeep = 2;
                $game->updateCardObjectInDb($dude);
                $game->players[1]['player_stash'] = 4;
                $game->players[1]['player_bank_debt'] = 0;
                $game->notify->messages = [];
                $game->gamestate->transitions = [];

                $game->stUpkeepPhase();

                Assert::same(2, (int) $game->players[1]['player_stash'], 'stash after upkeep');
                Assert::count(0, $game->notifsOfType('bankDebtRepay'), 'no repay in pay phase');
                $upkeep = $game->notifsOfType('upkeep');
                Assert::count(1, $upkeep, 'dude upkeep');
                Assert::same(2, (int) $upkeep[0]['args']['amount'], 'dude amount');
            },

            'stUpkeepPhase skips dude upkeep when debt remains' => function () {
                $game = $this->gameWithBuiltDecks();
                $game->globals->set(Game::DEALER, 1);
                $dude = $this->moveFirstDudeFromDeckToHome($game, 1);
                $dude->ModifiedUpkeep = 1;
                $game->updateCardObjectInDb($dude);
                $game->players[1]['player_stash'] = 0;
                $game->players[1]['player_bank_debt'] = 1;
                $game->notify->messages = [];

                $game->stUpkeepPhase();

                Assert::same(1, (int) $game->players[1]['player_bank_debt'], 'debt persists');
                Assert::count(0, $game->notifsOfType('upkeep'), 'dude upkeep blocked');
            },

            'stUpkeepCheck requires discard after bank repay left insufficient stash' => function () {
                $game = $this->gameWithBuiltDecks();
                $game->globals->set(Game::DEALER, 1);
                $game->globals->set(Game::UPKEEP_CHECK_PLAYER, 0);
                $dude = $this->moveFirstDudeFromDeckToHome($game, 1);
                $dude->ModifiedUpkeep = 2;
                $game->updateCardObjectInDb($dude);
                // After repay: stash 1, debt 0 — cannot cover upkeep 2.
                $game->players[1]['player_stash'] = 1;
                $game->players[1]['player_bank_debt'] = 0;
                $game->players[2]['player_stash'] = 10;
                $game->gamestate->transitions = [];
                $game->gamestate->activePlayerChanges = [];
                $game->notify->messages = [];

                $game->stUpkeepCheck();

                Assert::same(['discard'], $game->gamestate->transitions, 'must discard');
                Assert::same(1, (int) $game->globals->get(Game::UPKEEP_CHECK_PLAYER), 'alice resume');
                $log = $game->notifsOfType('message')[0];
                Assert::same(1, (int) $log['args']['stash'], 'stash in log');
                Assert::same(0, (int) $log['args']['bank_debt'], 'debt already repaid');
            },

            'stUpkeepCheck forces discard when residual debt blocks dude upkeep' => function () {
                $game = $this->gameWithBuiltDecks();
                $game->globals->set(Game::DEALER, 1);
                $game->globals->set(Game::UPKEEP_CHECK_PLAYER, 0);
                $dude = $this->moveFirstDudeFromDeckToHome($game, 1);
                $dude->ModifiedUpkeep = 1;
                $game->updateCardObjectInDb($dude);
                $game->players[1]['player_stash'] = 0;
                $game->players[1]['player_bank_debt'] = 1;
                $game->players[2]['player_stash'] = 10;
                $game->gamestate->transitions = [];
                $game->notify->messages = [];

                $game->stUpkeepCheck();

                Assert::same(['discard'], $game->gamestate->transitions, 'must discard');
                $log = $game->notifsOfType('message')[0];
                Assert::same(1, (int) $log['args']['bank_debt'], 'residual debt in log');
            },

            'stGamblinResolution announces hands and sets Lowball winner as Dealer' => function () {
                $game = $this->gameWithBuiltDecks();
                $game->globals->set(Game::DEALER, 2);
                $game->stGamblin();
                $aliceAfterAnte = (int) $game->players[1]['player_stash'];
                $bobAfterAnte = (int) $game->players[2]['player_stash'];
                $this->forceGamblingHandFaces($game, 1, [
                    [1, 'Clubs'], [3, 'Diams'], [7, 'Spades'], [11, 'Clubs'], [13, 'Spades'],
                ]);
                $this->forceGamblingHandFaces($game, 2, [
                    [10, 'Hearts'], [10, 'Clubs'], [2, 'Spades'], [4, 'Diams'], [6, 'Hearts'],
                ]);
                $game->notify->messages = [];
                $game->eventRows = [];
                $game->gamestate->transitions = [];
                $game->gamestate->activePlayerChanges = [];

                $game->stGamblinResolution();

                $reveals = $game->notifsOfType('lowballHandReveal');
                Assert::count(2, $reveals, 'both hands revealed');
                Assert::same(PokerHand::RANK_HIGH_CARD, $reveals[0]['args']['handRank'], 'alice high card');
                Assert::same(PokerHand::RANK_PAIR, $reveals[1]['args']['handRank'], 'bob pair');
                Assert::same('High Card', $reveals[0]['args']['hand_rank'], 'alice label');
                Assert::same(1, (int) $game->globals->get(Game::DEALER), 'alice wins Lowball');
                Assert::same(0, (int) $game->globals->get(Game::ANTE), 'pot cleared');
                Assert::same(
                    $aliceAfterAnte + 2,
                    (int) $game->players[1]['player_stash'],
                    'alice collects pot'
                );
                Assert::same(
                    $bobAfterAnte,
                    (int) $game->players[2]['player_stash'],
                    'bob stash unchanged'
                );
                $dealerNotifs = $game->notifsOfType('dealer');
                Assert::count(1, $dealerNotifs, 'dealer notif');
                Assert::same(1, $dealerNotifs[0]['args']['player_id'], 'dealer id');
                Assert::same(2, (int) $dealerNotifs[0]['args']['amount'], 'pot amount');
                Assert::same(
                    $aliceAfterAnte + 2,
                    (int) $dealerNotifs[0]['args']['stash'],
                    'stash in log'
                );
                Assert::contains('collects', $dealerNotifs[0]['message'], 'pot log');
                Assert::contains('Stash:', $dealerNotifs[0]['message'], 'available log');
                Assert::true(!str_contains($dealerNotifs[0]['message'], 'debt:'), 'no debt note when clear');
                Assert::same([1], $game->gamestate->activePlayerChanges, 'active dealer');
                Assert::count(1, $game->eventRows, 'queued resolution event only (no cheatin\')');
                $event = unserialize(array_values($game->eventRows)[0]['event_serialized']);
                Assert::instanceOf(EventGamblinResolution::class, $event, 'resolution event');
                Assert::same(1, $event->dealerId, 'event dealer');
                Assert::same(
                    [1 => PokerHand::RANK_HIGH_CARD, 2 => PokerHand::RANK_PAIR],
                    $event->handRanks,
                    'event ranks'
                );
                Assert::same([''], $game->gamestate->transitions, 'next to resolution events');
                Assert::same(0, $game->cards->countCardsInLocation('GamblingHand-1'), 'alice Lowball discarded');
                Assert::same(0, $game->cards->countCardsInLocation('GamblingHand-2'), 'bob Lowball discarded');
                Assert::same(5, $game->cards->countCardsInLocation('Discard-1'), 'alice discard pile');
                Assert::same(5, $game->cards->countCardsInLocation('Discard-2'), 'bob discard pile');
                $discardNotifs = $game->notifsOfType('gamblingHandsDiscarded');
                Assert::count(1, $discardNotifs, 'discard notif');
                Assert::same(5, count($discardNotifs[0]['args']['discards'][1]), 'alice discard props');
                Assert::same(5, count($discardNotifs[0]['args']['discards'][2]), 'bob discard props');
                // Cards are named per player; the summary notif is silent to avoid a duplicate line.
                Assert::same('', $discardNotifs[0]['message'], 'summary silent');
                $logs = $game->notifsOfType('cardsDiscarded');
                Assert::count(2, $logs, 'discard log per player');
                Assert::same(5, count($logs[0]['args']['cards']), 'alice cards named');
                Assert::same(5, count($logs[1]['args']['cards']), 'bob cards named');
            },

            'stGamblinResolution uses Tied Hand Ranks when ranks match' => function () {
                $game = $this->gameWithBuiltDecks();
                $game->stGamblin();
                // Same trips; Alice's 10 kicker beats Bob's 8 → Bob wins Lowball (weaker hand).
                $this->forceGamblingHandFaces($game, 1, [
                    [6, 'Diams'], [6, 'Clubs'], [6, 'Spades'], [9, 'Spades'], [10, 'Diams'],
                ]);
                $this->forceGamblingHandFaces($game, 2, [
                    [6, 'Hearts'], [6, 'Clubs'], [6, 'Diams'], [4, 'Spades'], [8, 'Diams'],
                ]);
                $game->notify->messages = [];
                $game->eventRows = [];
                $game->gamestate->transitions = [];

                $game->stGamblinResolution();

                Assert::same(2, (int) $game->globals->get(Game::DEALER), 'weaker trips wins Lowball');
                $event = unserialize(array_values($game->eventRows)[0]['event_serialized']);
                Assert::instanceOf(EventGamblinResolution::class, $event, 'resolution event');
                Assert::same(2, $event->dealerId, 'event dealer');
                Assert::same(0, $game->cards->countCardsInLocation('GamblingHand-1'), 'alice Lowball discarded');
                Assert::same(0, $game->cards->countCardsInLocation('GamblingHand-2'), 'bob Lowball discarded');
            },

            'stGamblinResolution queues EventCheatinHand for each cheatin\' reveal' => function () {
                $game = $this->gameWithBuiltDecks();
                $game->stGamblin();
                // Alice: legal high card (wins Lowball). Bob: cheatin' quads (duplicate 6♣).
                $this->forceGamblingHandFaces($game, 1, [
                    [1, 'Clubs'], [3, 'Diams'], [7, 'Spades'], [11, 'Clubs'], [13, 'Spades'],
                ]);
                $this->forceGamblingHandFaces($game, 2, [
                    [6, 'Clubs'], [6, 'Clubs'], [6, 'Hearts'], [6, 'Diams'], [12, 'Hearts'],
                ]);
                $game->notify->messages = [];
                $game->eventRows = [];
                $game->gamestate->transitions = [];

                $game->stGamblinResolution();

                $reveals = $game->notifsOfType('lowballHandReveal');
                Assert::false((bool) $reveals[0]['args']['cheatin'], 'alice legal');
                Assert::true((bool) $reveals[1]['args']['cheatin'], 'bob cheatin\'');
                Assert::contains('Cheatin', $reveals[1]['message'], 'cheatin\' announced');

                $events = [];
                foreach ($game->eventRows as $row) {
                    $events[] = unserialize($row['event_serialized']);
                }
                Assert::count(1, $events, 'only cheatin\' until Lowball settles');
                Assert::instanceOf(EventCheatinHand::class, $events[0], 'cheatin\' first');
                Assert::same(2, $events[0]->playerId, 'cheatin\' player');
                Assert::same(PokerHand::RANK_FOUR_OF_A_KIND, $events[0]->handRank, 'cheatin\' rank');
                Assert::same(1, (int) $game->globals->get(Game::GAMBLIN_LOWBALL_PENDING), 'Lowball held');
                Assert::same(5, $game->cards->countCardsInLocation('GamblingHand-1'), 'hands stay for Cheatin\' Resolutions');
                Assert::count(0, $game->notifsOfType('dealer'), 'no Dealer yet');

                $game->eventRows = [];
                $game->stGamblinPhaseEnd();

                $events = [];
                foreach ($game->eventRows as $row) {
                    $events[] = unserialize($row['event_serialized']);
                }
                Assert::count(2, $events, 'resolution then phase end');
                Assert::instanceOf(EventGamblinResolution::class, $events[0], 'resolution at phase end');
                Assert::same(1, $events[0]->dealerId, 'dealer after Lowball');
                Assert::same(1, (int) $game->globals->get(Game::DEALER), 'alice wins Lowball');
                Assert::same(0, (int) $game->globals->get(Game::GAMBLIN_LOWBALL_PENDING), 'Lowball settled');
                Assert::same(0, $game->cards->countCardsInLocation('GamblingHand-1'), 'hands discarded');
            },

            'stGamblinPhaseEnd redraws identical held Lowball hands' => function () {
                $game = $this->gameWithBuiltDecks();
                $game->stGamblin();
                $faces = [[1, 'Clubs'], [3, 'Diams'], [7, 'Spades'], [11, 'Clubs'], [13, 'Spades']];
                $this->forceGamblingHandFaces($game, 1, $faces);
                $this->forceGamblingHandFaces($game, 2, $faces);
                $game->globals->set(Game::GAMBLIN_LOWBALL_PENDING, 1);
                $game->notify->messages = [];

                $game->stGamblinPhaseEnd();

                Assert::true(count($game->notifsOfType('lowballTie')) >= 1, 'tie announced');
                Assert::true(count($game->notifsOfType('lowballHandReveal')) >= 2, 'redrawn hands revealed');
                Assert::count(1, $game->notifsOfType('dealer'), 'one Dealer chosen');
                Assert::same(0, $game->cards->countCardsInLocation('GamblingHand-2'), 'hands discarded');
            },

            'stGamblinResolution honors forced cheatin\' hand and opens Cheatin\' Resolution window' => function () {
                $game = $this->gameWithBuiltDecks();
                $game->stGamblin();
                // Both hands are naturally legal.
                $this->forceGamblingHandFaces($game, 1, [
                    [1, 'Clubs'], [3, 'Diams'], [7, 'Spades'], [11, 'Clubs'], [13, 'Spades'],
                ]);
                $this->forceGamblingHandFaces($game, 2, [
                    [2, 'Clubs'], [2, 'Hearts'], [5, 'Diams'], [9, 'Spades'], [12, 'Hearts'],
                ]);
                $game->setForcedCheatinHand(2, true);
                $game->notify->messages = [];
                $game->eventRows = [];
                $game->gamestate->transitions = [];

                $game->stGamblinResolution();

                $reveals = $game->notifsOfType('lowballHandReveal');
                Assert::false((bool) $reveals[0]['args']['cheatin'], 'alice legal');
                Assert::true((bool) $reveals[1]['args']['cheatin'], 'bob forced cheatin\'');
                Assert::contains('Cheatin', $reveals[1]['message'], 'cheatin\' announced');

                Assert::same('[2]', (string) $game->globals->get(Game::GAMBLIN_CHEATIN_PLAYERS, '[]'), 'cheatin\' player recorded');

                $events = [];
                foreach ($game->eventRows as $row) {
                    $events[] = unserialize($row['event_serialized']);
                }
                Assert::count(1, $events, 'cheatin\' only while Lowball is held');
                Assert::instanceOf(EventCheatinHand::class, $events[0], 'cheatin\' event queued');
                Assert::same(2, $events[0]->playerId, 'forced cheatin\' player');

                $game->gamestate->transitions = [];
                $game->stGamblinCheatinResolutionCheck();
                Assert::same(['play'], $game->gamestate->transitions, 'opens Gamblin Cheatin Resolution window');
            },

            'stGamblinResolution honors forced legal hand and skips Cheatin\' Resolution window' => function () {
                $game = $this->gameWithBuiltDecks();
                $game->stGamblin();
                // Alice: legal high card. Bob: naturally cheatin' quads.
                $this->forceGamblingHandFaces($game, 1, [
                    [1, 'Clubs'], [3, 'Diams'], [7, 'Spades'], [11, 'Clubs'], [13, 'Spades'],
                ]);
                $this->forceGamblingHandFaces($game, 2, [
                    [6, 'Clubs'], [6, 'Clubs'], [6, 'Hearts'], [6, 'Diams'], [12, 'Hearts'],
                ]);
                $game->setForcedLegalHand(2, true);
                $game->notify->messages = [];
                $game->eventRows = [];
                $game->gamestate->transitions = [];

                $game->stGamblinResolution();

                $reveals = $game->notifsOfType('lowballHandReveal');
                Assert::false((bool) $reveals[0]['args']['cheatin'], 'alice legal');
                Assert::false((bool) $reveals[1]['args']['cheatin'], 'bob forced legal');

                Assert::same('[]', (string) $game->globals->get(Game::GAMBLIN_CHEATIN_PLAYERS, '[]'), 'no cheatin\' player');
                Assert::true($game->isGamblinHandLegal(2), 'bob snapshotted legal');

                $events = [];
                foreach ($game->eventRows as $row) {
                    $events[] = unserialize($row['event_serialized']);
                }
                Assert::count(1, $events, 'resolution only');
                Assert::instanceOf(EventGamblinResolution::class, $events[0], 'no cheatin\' event');

                $game->gamestate->transitions = [];
                $game->stGamblinCheatinResolutionCheck();
                Assert::same(['done'], $game->gamestate->transitions, 'skips Gamblin Cheatin Resolution window');
            },

            'stGamblinCheatinResolutionNext skips straight to done when neither player has plays' => function () {
                $game = new FrameworkActionsGame();
                $game->globals->set(Game::GAMBLIN_CHEATIN_PLAYERS, '[1]');
                $game->globals->set(Game::GAMBLIN_CHEATIN_RESOLUTION_PASS_COUNT, 0);
                $game->activePlayerId = 1;
                $game->gamestate->transitions = [];

                $game->stGamblinCheatinResolutionNext();

                Assert::same(['done'], $game->gamestate->transitions, 'auto-skipped to GAMBLIN_PHASE_END');
                Assert::same(2, (int) $game->globals->get(Game::GAMBLIN_CHEATIN_RESOLUTION_PASS_COUNT, 0), 'both players auto-passed');
            },

            'stGamblinCheatinResolutionNext skips player with no plays and stops on player with Coachwhip!' => function () {
                $game = new FrameworkActionsGame();
                $game->globals->set(Game::GAMBLIN_CHEATIN_PLAYERS, '[1]');
                $game->globals->set(Game::GAMBLIN_CHEATIN_RESOLUTION_PASS_COUNT, 0);
                $game->createCardInLocation('24042', Game::LOCATION_TOWN_SQUARE, 1, 1);
                $game->createCardInLocation('24224', 'Hand-2', 2, 2);
                $game->activePlayerId = 1;
                $game->gamestate->transitions = [];

                $game->stGamblinCheatinResolutionNext();

                Assert::same(['play'], $game->gamestate->transitions, 'enters gamblinCheatinResolution for player 2');
                Assert::same(2, $game->activePlayerId, 'advanced active player to player 2');
                Assert::same(1, (int) $game->globals->get(Game::GAMBLIN_CHEATIN_RESOLUTION_PASS_COUNT, 0), 'player 1 auto-passed');
            },
        ];
    }

    /**
     * @param list<array{0:int,1:string}> $faces
     */
    private function forceGamblingHandFaces(StatesTraitGame $game, int $playerId, array $faces): void
    {
        $rows = array_values($game->cards->getCardsInLocation('GamblingHand-' . $playerId));
        Assert::same(5, count($rows), "player {$playerId} gambling hand size");
        Assert::same(5, count($faces), 'face count');

        foreach ($rows as $i => $row) {
            $card = $game->getCardObjectFromDb((int) $row['id']);
            $card->Rank = $faces[$i][0];
            $card->Suit = $faces[$i][1];
            $card->Value = $faces[$i][1] . $faces[$i][0];
            $game->updateCardObjectInDb($card);
        }
    }

    private function moveFirstDudeFromDeckToHome(StatesTraitGame $game, int $playerId): Dude
    {
        foreach ($game->cards->getCardsInLocation('Deck-' . $playerId) as $row) {
            $card = $game->getCardObjectFromDb((int) $row['id']);
            if (!$card instanceof Dude) {
                continue;
            }
            $game->moveCard($card->Id, 'Home-' . $playerId, $playerId, $card);
            return $card;
        }

        Assert::true(false, "player {$playerId} has a dude in deck");
        throw new \RuntimeException('unreachable');
    }
}
