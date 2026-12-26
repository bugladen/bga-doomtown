<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Dt2;

use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\dt2\_24110;
use Bga\Games\doomtown\world\events\Event;
use Bga\Games\doomtown\world\events\EventCardInfluenceChanged;

/**
 * Hustings (_24110) — opposing unbooted dudes at home have −1 influence.
 */
class _24110_Test extends TestCase
{
    public function name(): string
    {
        return '_24110 Hustings';
    }

    private function game(array $players = []): FrameworkActionsGame
    {
        $game = new FrameworkActionsGame();
        $game->seedPlayers($players !== [] ? $players : [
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

        return $game;
    }

    private function putHustings(
        FrameworkActionsGame $game,
        int $playerId,
        string $side = 'left',
        bool $refresh = true
    ): _24110 {
        $location = $side === 'right'
            ? $game->getPlayerStreetRightName($playerId)
            : $game->getPlayerStreetLeftName($playerId);
        $deed = $game->createCardInLocation('24110', $location, $playerId, $playerId);
        Assert::instanceOf(_24110::class, $deed, 'hustings');
        $order = (int) $game->cards->countCardsInLocation($location);
        $game->moveCard($deed->Id, $location, max(1, $order), $deed);
        $deed->Booted = false;
        $game->updateCardObjectInDb($deed);
        $game->world->addCardToWorld($deed);
        if ($refresh) {
            $game->refreshAllInPlayDudeAttachmentBonuses($deed->Id);
        }

        return $deed;
    }

    private function putDude(
        FrameworkActionsGame $game,
        int $playerId,
        string $location,
        string $code = '24070',
        bool $booted = false
    ): Dude {
        $dude = $game->createCardInLocation($code, $location, $playerId, $playerId);
        Assert::instanceOf(Dude::class, $dude, 'dude');
        $dude->Booted = $booted;
        $game->updateCardObjectInDb($dude);
        $game->world->addCardToWorld($dude);
        $game->refreshDudeAttachmentBonuses($dude, $dude->Id);

        return $game->getCardObjectFromDb($dude->Id);
    }

    /**
     * @return Dude&object{influenceChanged: list<EventCardInfluenceChanged>}
     */
    private function influenceSpy(FrameworkActionsGame $game): Dude
    {
        $spy = new class extends Dude {
            /** @var list<EventCardInfluenceChanged> */
            public array $influenceChanged = [];

            public function handleEvent(Event $event): void
            {
                parent::handleEvent($event);
                if ($event instanceof EventCardInfluenceChanged) {
                    $this->influenceChanged[] = $event;
                }
            }
        };
        $spy->Id = 999110;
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
            'Constructor stats match DTDB (Cost 4 / Control 1 / Production 2)' => function () {
                $deed = new _24110();
                Assert::same(4, $deed->Cost, 'cost');
                Assert::same(1, $deed->Control, 'control');
                Assert::same(2, $deed->Production, 'production');
                Assert::true($deed->hasKeyword('Public'), 'Public');
                Assert::true($deed->hasKeyword('Government'), 'Government');
                Assert::true(str_contains($deed->Text, 'unbooted at home'), 'printed unbooted');
            },

            'Opposing unbooted dude at home loses 1 influence' => function () {
                $game = $this->game();
                $dude = $this->putDude($game, 2, $game->getPlayerHomeName(2));
                $printed = (int) $dude->Influence;
                $this->putHustings($game, 1);

                $fresh = $game->getCardObjectFromDb($dude->Id);
                Assert::same($printed - 1, (int) $fresh->ModifiedInfluence, 'hustings -1');
                Assert::same(-1, (int) $fresh->AppliedDeedInfluenceBonus, 'applied');
                Assert::same($printed - 1, $game->getTotalInfluenceForPlayer(2), 'panel total');
            },

            'Controller own unbooted dude at home is unaffected' => function () {
                $game = $this->game();
                $dude = $this->putDude($game, 1, $game->getPlayerHomeName(1));
                $printed = (int) $dude->Influence;
                $this->putHustings($game, 1);

                $fresh = $game->getCardObjectFromDb($dude->Id);
                Assert::same($printed, (int) $fresh->ModifiedInfluence, 'own dude');
                Assert::same(0, (int) $fresh->AppliedDeedInfluenceBonus, 'no deed bonus');
            },

            'Booted opposing dude at home is unaffected' => function () {
                $game = $this->game();
                $dude = $this->putDude($game, 2, $game->getPlayerHomeName(2), '24070', true);
                $printed = (int) $dude->Influence;
                $this->putHustings($game, 1);

                $fresh = $game->getCardObjectFromDb($dude->Id);
                Assert::same($printed, (int) $fresh->ModifiedInfluence, 'booted');
            },

            'Opposing unbooted dude away from home is unaffected' => function () {
                $game = $this->game();
                $dude = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE);
                $printed = (int) $dude->Influence;
                $this->putHustings($game, 1);

                $fresh = $game->getCardObjectFromDb($dude->Id);
                Assert::same($printed, (int) $fresh->ModifiedInfluence, 'town square');
            },

            'Unbooted at an opponent home still counts as at home' => function () {
                $game = $this->game();
                $dude = $this->putDude($game, 2, $game->getPlayerHomeName(1));
                $printed = (int) $dude->Influence;
                $this->putHustings($game, 1);

                $fresh = $game->getCardObjectFromDb($dude->Id);
                Assert::same($printed - 1, (int) $fresh->ModifiedInfluence, 'any Home-*');
            },

            'Booted Hustings still applies the trait' => function () {
                $game = $this->game();
                $dude = $this->putDude($game, 2, $game->getPlayerHomeName(2));
                $printed = (int) $dude->Influence;
                $deed = $this->putHustings($game, 1);
                $deed->Booted = true;
                $game->updateCardObjectInDb($deed);
                $game->refreshAllInPlayDudeAttachmentBonuses($deed->Id);

                $fresh = $game->getCardObjectFromDb($dude->Id);
                Assert::same($printed - 1, (int) $fresh->ModifiedInfluence, 'deed booted');
            },

            'Zero-influence dude floors at 0' => function () {
                $game = $this->game();
                $dude = $this->putDude($game, 2, $game->getPlayerHomeName(2), '24078');
                Assert::same(0, (int) $dude->Influence, 'printed 0');
                $this->putHustings($game, 1);

                $fresh = $game->getCardObjectFromDb($dude->Id);
                Assert::same(0, (int) $fresh->ModifiedInfluence, 'floored');
                Assert::same(-1, (int) $fresh->AppliedDeedInfluenceBonus, 'raw -1 kept');
            },

            'Booting the dude lifts the penalty and unboot restores it' => function () {
                $game = $this->game();
                $dude = $this->putDude($game, 2, $game->getPlayerHomeName(2));
                $printed = (int) $dude->Influence;
                $this->putHustings($game, 1);
                $spy = $this->influenceSpy($game);

                $game->notify->messages = [];
                $game->world->queueEvent(EventFactory::createCardBootedEvent(2, $dude->Id));
                $game->world->runEvents(true);

                $booted = $game->getCardObjectFromDb($dude->Id);
                Assert::true($booted->Booted, 'booted');
                Assert::same($printed, (int) $booted->ModifiedInfluence, 'penalty lifted');
                Assert::true(count($spy->influenceChanged) >= 1, 'InfluenceChanged on boot');

                $game->world->queueEvent(EventFactory::createCardUnbootedEvent(2, $dude->Id));
                $game->world->runEvents(true);

                $unbooted = $game->getCardObjectFromDb($dude->Id);
                Assert::false($unbooted->Booted, 'unbooted');
                Assert::same($printed - 1, (int) $unbooted->ModifiedInfluence, 'penalty restored');
                Assert::true(count($game->notifsOfType('dudeInfluenceChanged')) >= 1, 'badge notify');
            },

            'Leaving home lifts the penalty; returning unbooted restores it' => function () {
                $game = $this->game();
                $dude = $this->putDude($game, 2, $game->getPlayerHomeName(2));
                $printed = (int) $dude->Influence;
                $this->putHustings($game, 1);

                $game->moveCard($dude->Id, Game::LOCATION_TOWN_SQUARE, 2);
                $away = $game->getCardObjectFromDb($dude->Id);
                Assert::same($printed, (int) $away->ModifiedInfluence, 'left home');

                $game->moveCard($dude->Id, $game->getPlayerHomeName(2), 2);
                $home = $game->getCardObjectFromDb($dude->Id);
                Assert::same($printed - 1, (int) $home->ModifiedInfluence, 'back home');
            },

            'Hustings leaving play restores influence' => function () {
                $game = $this->game();
                $dude = $this->putDude($game, 2, $game->getPlayerHomeName(2));
                $printed = (int) $dude->Influence;
                $deed = $this->putHustings($game, 1);
                Assert::same(
                    $printed - 1,
                    (int) $game->getCardObjectFromDb($dude->Id)->ModifiedInfluence,
                    'applied'
                );

                $game->world->queueEvent(EventFactory::createCardDiscardedFromPlayEvent(
                    1,
                    $deed->Id,
                    $deed->Location
                ));
                $game->world->runEvents(true);

                $fresh = $game->getCardObjectFromDb($dude->Id);
                Assert::same($printed, (int) $fresh->ModifiedInfluence, 'restored');
                Assert::same(0, (int) $fresh->AppliedDeedInfluenceBonus, 'cleared');
            },

            'Control flip swaps which home dudes are penalized' => function () {
                $game = $this->game();
                $alice = $this->putDude($game, 1, $game->getPlayerHomeName(1));
                $bob = $this->putDude($game, 2, $game->getPlayerHomeName(2));
                $alicePrinted = (int) $alice->Influence;
                $bobPrinted = (int) $bob->Influence;
                $deed = $this->putHustings($game, 1);

                Assert::same($alicePrinted, (int) $game->getCardObjectFromDb($alice->Id)->ModifiedInfluence, 'alice immune');
                Assert::same($bobPrinted - 1, (int) $game->getCardObjectFromDb($bob->Id)->ModifiedInfluence, 'bob hit');

                $deed->ControllerId = 2;
                $game->updateCardObjectInDb($deed);
                $game->world->addCardToWorld($deed);
                $game->refreshAllInPlayDudeAttachmentBonuses($deed->Id);

                Assert::same($alicePrinted - 1, (int) $game->getCardObjectFromDb($alice->Id)->ModifiedInfluence, 'alice hit');
                Assert::same($bobPrinted, (int) $game->getCardObjectFromDb($bob->Id)->ModifiedInfluence, 'bob immune');
            },

            'Two Hustings from different owners stack in a 3-player game' => function () {
                $game = $this->game([
                    1 => ['player_name' => 'Alice', 'player_color' => 'aa0000'],
                    2 => ['player_name' => 'Bob', 'player_color' => '0000aa'],
                    3 => ['player_name' => 'Carol', 'player_color' => '00aa00'],
                ]);
                $carol = $this->putDude($game, 3, $game->getPlayerHomeName(3), '24071');
                $printed = (int) $carol->Influence;
                $this->putHustings($game, 1, 'left');
                $this->putHustings($game, 2, 'left');

                $fresh = $game->getCardObjectFromDb($carol->Id);
                Assert::same(max(0, $printed - 2), (int) $fresh->ModifiedInfluence, 'stacked -2');
                Assert::same(-2, (int) $fresh->AppliedDeedInfluenceBonus, 'applied -2');
            },

            'Public seat is not Private' => function () {
                $game = $this->game();
                $deed = $this->putHustings($game, 1, 'left', false);
                $seat = $game->getDeedLocationName($deed->Id);
                Assert::false($game->isPrivateLocation($seat), 'public seat');
            },

            'Miranda While log does not fire when Hustings applies' => function () {
                $game = $this->game();
                $miranda = $this->putDude($game, 2, $game->getPlayerHomeName(2), '24082');
                $game->notify->messages = [];
                $this->putHustings($game, 1);

                $mirandaLogs = array_values(array_filter(
                    $game->notify->messages,
                    static fn(array $m) => $m['type'] === 'message'
                        && str_contains((string) ($m['message'] ?? ''), 'gets +1 influence')
                ));
                Assert::same(0, count($mirandaLogs), 'Miranda while log silent');
                $fresh = $game->getCardObjectFromDb($miranda->Id);
                Assert::same((int) $miranda->Influence - 1, (int) $fresh->ModifiedInfluence, 'printed -1');
            },
        ];
    }
}
