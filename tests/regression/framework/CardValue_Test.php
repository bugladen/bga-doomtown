<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Framework;

use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\dt2\_24122;
use Bga\Games\doomtown\world\events\Event;
use Bga\Games\doomtown\world\events\EventCardValueChanged;

/**
 * EventCardValueChanged — ModifiedValue amount deltas via refreshDudeLocationValue
 * / commitCardValueChange (Cattle Market location ±3 today).
 */
class CardValue_Test extends TestCase
{
    public function name(): string
    {
        return 'CardValue events';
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

    private function putCattleMarket(FrameworkActionsGame $game, int $playerId): _24122
    {
        $location = $game->getPlayerStreetLeftName($playerId);
        $deed = $game->createCardInLocation('24122', $location, $playerId, $playerId);
        Assert::instanceOf(_24122::class, $deed, 'cattle market');
        $game->moveCard($deed->Id, $location, 1, $deed);
        $game->world->addCardToWorld($deed);

        return $deed;
    }

    private function putDude(FrameworkActionsGame $game, string $code, int $playerId, string $location): Dude
    {
        $dude = $game->createCardInLocation($code, $location, $playerId, $playerId);
        Assert::instanceOf(Dude::class, $dude, 'dude');
        $game->world->addCardToWorld($dude);

        return $dude;
    }

    /**
     * @return Dude&object{valueChanged: list<EventCardValueChanged>}
     */
    private function valueSpy(FrameworkActionsGame $game): Dude
    {
        $spy = new class extends Dude {
            /** @var list<EventCardValueChanged> */
            public array $valueChanged = [];

            public function handleEvent(Event $event): void
            {
                parent::handleEvent($event);
                if ($event instanceof EventCardValueChanged) {
                    $this->valueChanged[] = $event;
                }
            }
        };
        $spy->Id = 999122;
        $spy->ControllerId = 1;
        $spy->OwnerId = 1;
        $spy->Location = Game::LOCATION_TOWN_SQUARE;
        $game->world->buildWorld();
        $game->world->addCardToWorld($spy);

        return $spy;
    }

    public function tests(): array
    {
        return [
            'Entering Cattle Market fires ValueChanged + cardValueChanged notify' => function () {
                $game = $this->game();
                $market = $this->putCattleMarket($game, 1);
                $seat = $game->getDeedLocationName($market->Id);
                $dude = $this->putDude($game, '24078', 1, Game::LOCATION_TOWN_SQUARE);
                $printed = (int) ($dude->Rank ?? 0);
                $spy = $this->valueSpy($game);
                $game->notify->messages = [];

                $game->moveCard($dude->Id, $seat, $market->Id);

                Assert::same($printed + 3, (int) $game->getCardObjectFromDb($dude->Id)->ModifiedValue, 'value');
                Assert::count(1, $spy->valueChanged, 'ValueChanged once');
                Assert::same($printed, $spy->valueChanged[0]->previousValue, 'from printed');
                Assert::same($printed + 3, $spy->valueChanged[0]->value, 'to +3');
                Assert::same($dude->Id, $spy->valueChanged[0]->cardId, 'card');

                $notifs = $game->notifsOfType('cardValueChanged');
                Assert::count(1, $notifs, 'log + hover notify');
                Assert::true(
                    str_contains((string) ($notifs[0]['message'] ?? ''), 'gets +${delta} value at'),
                    'log names Cattle Market cause'
                );
                Assert::same(3, (int) ($notifs[0]['args']['delta'] ?? -1), 'delta');
                Assert::same($market->Id, (int) ($notifs[0]['args']['source_id'] ?? -1), 'source deed');
                Assert::true(
                    isset($notifs[0]['args']['source_inject_code'])
                        && (string) $notifs[0]['args']['source_inject_code'] !== '',
                    'source inject'
                );
                Assert::same($printed + 3, (int) ($notifs[0]['args']['value'] ?? -1), 'notify value');
                Assert::same($printed + 3, (int) ($notifs[0]['args']['card']['modifiedValue'] ?? -1), 'card props');
            },

            'Leaving Cattle Market fires ValueChanged clear' => function () {
                $game = $this->game();
                $market = $this->putCattleMarket($game, 1);
                $seat = $game->getDeedLocationName($market->Id);
                $dude = $this->putDude($game, '24078', 1, $seat);
                $printed = (int) ($dude->Rank ?? 0);
                $game->refreshDudeLocationValue($dude);
                $spy = $this->valueSpy($game);
                $game->notify->messages = [];

                $game->moveCard($dude->Id, Game::LOCATION_TOWN_SQUARE, 1);

                Assert::same($printed, (int) $game->getCardObjectFromDb($dude->Id)->ModifiedValue, 'cleared');
                Assert::count(1, $spy->valueChanged, 'ValueChanged once');
                Assert::same($printed + 3, $spy->valueChanged[0]->previousValue, 'from +3');
                Assert::same($printed, $spy->valueChanged[0]->value, 'to printed');
                Assert::same($market->Id, $spy->valueChanged[0]->sourceId, 'source still Cattle Market');

                $notifs = $game->notifsOfType('cardValueChanged');
                Assert::count(1, $notifs, 'hover notify');
                Assert::true(
                    str_contains((string) ($notifs[0]['message'] ?? ''), 'no longer gets +${delta} value from'),
                    'log names lost Cattle Market bonus'
                );
                Assert::same($market->Id, (int) ($notifs[0]['args']['source_id'] ?? -1), 'source deed');
            },

            'refreshDudeLocationValue no-op when unchanged' => function () {
                $game = $this->game();
                $dude = $this->putDude($game, '24078', 1, Game::LOCATION_TOWN_SQUARE);
                $spy = $this->valueSpy($game);
                $game->notify->messages = [];

                Assert::false($game->refreshDudeLocationValue($dude), 'no change');
                Assert::count(0, $spy->valueChanged, 'no event');
                Assert::count(0, $game->notifsOfType('cardValueChanged'), 'no notify');
            },
        ];
    }
}
