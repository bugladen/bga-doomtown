<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Dt2;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\dt2\_24112;
use Bga\Games\doomtown\cards\dt2\actions\Action_24112;
use Bga\Games\doomtown\world\events\Event;
use Bga\Games\doomtown\world\events\EventCardInfluenceChanged;

/**
 * Yan Li's Tailoring (_24112) Controller Noon Boot — Give a dude +1 influence until Nightfall.
 */
class _24112_Test extends TestCase
{
    public function name(): string
    {
        return '_24112 Yan Li\'s Tailoring';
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

    private function putDeed(FrameworkActionsGame $game, int $playerId, string $code = '24112'): _24112
    {
        $location = $game->getPlayerStreetLeftName($playerId);
        $deed = $game->createCardInLocation($code, $location, $playerId, $playerId);
        Assert::instanceOf(_24112::class, $deed, 'deed');
        $order = (int) $game->cards->countCardsInLocation($location);
        $game->moveCard($deed->Id, $location, max(1, $order), $deed);
        $deed->Booted = false;
        $game->updateCardObjectInDb($deed);
        $game->world->addCardToWorld($deed);

        return $deed;
    }

    private function putDude(
        FrameworkActionsGame $game,
        int $playerId,
        string $location,
        string $code = '24070'
    ): Dude {
        $dude = $game->createCardInLocation($code, $location, $playerId, $playerId);
        Assert::true($dude instanceof Dude, 'dude');
        $dude->Booted = false;
        $game->updateCardObjectInDb($dude);
        $game->world->addCardToWorld($dude);

        return $dude;
    }

    private function actionOf(_24112 $deed): Action_24112
    {
        foreach ($deed->getActions() as $action) {
            if ($action instanceof Action_24112) {
                return $action;
            }
        }
        Assert::true(false, 'Action_24112 missing');
        throw new \RuntimeException('unreachable');
    }

    public function tests(): array
    {
        return [
            'Printed stats and Private keyword match card art' => function () {
                $game = $this->game();
                $deed = $this->putDeed($game, 1);

                Assert::same(3, $deed->Cost, 'Cost 3');
                Assert::same(1, $deed->Control, 'Control 1');
                Assert::same(2, $deed->Production, 'Production 2');
                Assert::true($deed->hasKeyword('Private'), 'Private keyword');
                Assert::true($game->isPrivateLocation($game->getDeedLocationName($deed->Id)), 'private seat');
            },

            'Action unavailable when deed booted, wrong controller, or no in-play dudes' => function () {
                $game = $this->game();
                $deed = $this->putDeed($game, 1);

                // No in-play dudes
                Assert::false(
                    $this->actionOf($game->getCardObjectFromDb($deed->Id))->isAvailableToPlayer(1, $game),
                    'no dudes'
                );

                // Add a dude, check wrong controller
                $this->putDude($game, 2, $game->getPlayerHomeName(2));
                Assert::false(
                    $this->actionOf($game->getCardObjectFromDb($deed->Id))->isAvailableToPlayer(2, $game),
                    'wrong controller'
                );

                // Controller can target opponent dude at opponent home (no nearby/own filter)
                Assert::true(
                    $this->actionOf($game->getCardObjectFromDb($deed->Id))->isAvailableToPlayer(1, $game),
                    'opponent dude at home is legal'
                );

                // Booted deed unavailable
                $deed->Booted = true;
                $game->updateCardObjectInDb($deed);
                Assert::false(
                    $this->actionOf($game->getCardObjectFromDb($deed->Id))->isAvailableToPlayer(1, $game),
                    'booted'
                );
            },

            'Action unavailable and omitted from Actin when Yan Li\'s Tailoring is not in play' => function () {
                $game = $this->game();
                $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE);

                foreach ([
                    $game->getPlayerHandName(1),
                    $game->getPlayerDeckName(1),
                    $game->getPlayerDiscardName(1),
                ] as $outOfPlayLocation) {
                    $deed = $game->createCardInLocation('24112', $outOfPlayLocation, 1, 1);
                    Assert::instanceOf(_24112::class, $deed, 'deed in ' . $outOfPlayLocation);
                    Assert::false($deed->isInPlay(), 'not in play: ' . $outOfPlayLocation);
                    Assert::false(
                        $this->actionOf($deed)->isAvailableToPlayer(1, $game),
                        'action unavailable in ' . $outOfPlayLocation
                    );
                }

                $offeredIds = array_map(
                    static fn(array $entry) => $entry['card']->Code,
                    $game->getAvailableNoonActionsForPlayer(1)
                );
                Assert::false(
                    in_array('24112', $offeredIds, true),
                    'out-of-play Yan Li\'s Tailoring must not appear in Actin'
                );
            },

            'Street deed appears in Actin and transitions to 24112' => function () {
                $game = $this->game();
                $deed = $this->putDeed($game, 1);
                $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE);

                $action = $this->actionOf($game->getCardObjectFromDb($deed->Id));
                $game->actHighNoonActinChosen($action->Id);

                Assert::same(['24112'], $game->gamestate->transitions, 'hub transition to 24112');
            },

            'Resolve boots deed once, marks Used, grants +1 TurnInfluence, emits EventCardInfluenceChanged and dudeInfluenceChanged' => function () {
                $game = $this->game();
                $deed = $this->putDeed($game, 1);
                $target = $this->putDude($game, 2, $game->getPlayerHomeName(2));
                $baseInf = (int) $target->ModifiedInfluence;

                $action = $this->actionOf($game->getCardObjectFromDb($deed->Id));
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
                $spy->Id = 999112;
                $spy->ControllerId = 1;
                $spy->OwnerId = 1;
                $spy->Location = Game::LOCATION_TOWN_SQUARE;
                $game->world->buildWorld();
                $game->world->addCardToWorld($spy);

                $game->notify->messages = [];
                $game->eventRows = [];

                $action->actFromActionWithId($game, States::HIGH_NOON_24112, 'highNoon24112', $target->Id);

                $freshDeed = $game->getCardObjectFromDb($deed->Id);
                Assert::instanceOf(_24112::class, $freshDeed, 'deed');
                Assert::true($freshDeed->Booted, 'deed booted');

                $freshAction = $this->actionOf($freshDeed);
                Assert::true($freshAction->Used, 'action marked Used');

                $props = $freshDeed->getPropertyArray($game);
                Assert::true(isset($props['actions'][0]), 'hover actions present');
                Assert::false($props['actions'][0]['available'], 'hover Used strikethrough');

                $freshTarget = $game->getCardObjectFromDb($target->Id);
                Assert::true($freshTarget instanceof Dude, 'target dude');
                Assert::same(1, $freshTarget->TurnInfluence, 'TurnInfluence +1');
                Assert::same($baseInf + 1, $freshTarget->ModifiedInfluence, 'ModifiedInfluence +1');

                // Exactly one cardBooted notify (no duplicate boots log)
                $bootNotifs = array_values(array_filter(
                    $game->notify->messages,
                    static fn(array $m) => $m['type'] === 'cardBooted'
                ));
                Assert::same(1, count($bootNotifs), 'single cardBooted notify');

                // actionUsed notify fired
                $usedNotifs = array_values(array_filter(
                    $game->notify->messages,
                    static fn(array $m) => $m['type'] === 'actionUsed' && !empty($m['args']['used'])
                ));
                Assert::same(1, count($usedNotifs), 'actionUsed notify');

                // dudeInfluenceChanged targets opponent's player_id and updated influence
                $infNotifs = array_values(array_filter(
                    $game->notify->messages,
                    static fn(array $m) => $m['type'] === 'dudeInfluenceChanged'
                ));
                Assert::same(1, count($infNotifs), 'dudeInfluenceChanged notify');
                Assert::same(2, (int) $infNotifs[0]['args']['player_id'], 'target controller player_id');
                Assert::same($baseInf + 1, (int) $infNotifs[0]['args']['influence'], 'panel influence updated');
                Assert::same($baseInf + 1, (int) $infNotifs[0]['args']['dude']['modifiedInfluence'], 'dude props modifiedInfluence');

                // EventCardInfluenceChanged delivered to World listeners
                Assert::same(1, count($spy->influenceChanged), 'EventCardInfluenceChanged fired');
                Assert::same($target->Id, $spy->influenceChanged[0]->cardId, 'event cardId');
                Assert::same($baseInf, $spy->influenceChanged[0]->previousInfluence, 'event previousInfluence');
                Assert::same($baseInf + 1, $spy->influenceChanged[0]->influence, 'event influence');
                Assert::same($deed->Id, $spy->influenceChanged[0]->sourceId, 'event sourceId');
            },

            'Giving +1 influence at a contested deed flips deed control, and Nightfall reverts both' => function () {
                $game = $this->game();
                $deed = $this->putDeed($game, 1);
                $seat = $game->getDeedLocationName($deed->Id);

                // Player 1 and Player 2 each have an identical dude at the deed -> tied -> owner (1) controls
                $d1 = $this->putDude($game, 1, $seat, '24070');
                $d2 = $this->putDude($game, 2, $seat, '24070');
                Assert::same(1, (int) $game->getCardObjectFromDb($deed->Id)->ControllerId, 'owner controls on tie');

                // Player 1 uses Yan Li's Tailoring on Player 2's dude -> Player 2 now has higher influence -> controls deed
                $action = $this->actionOf($game->getCardObjectFromDb($deed->Id));
                $action->actFromActionWithId($game, States::HIGH_NOON_24112, 'highNoon24112', $d2->Id);

                Assert::same(2, (int) $game->getCardObjectFromDb($deed->Id)->ControllerId, 'deed control flipped to 2');

                // Nightfall refresh for Player 2 clears TurnInfluence and flips control back to owner (1)
                $game->notify->messages = [];
                $game->world->queueEvent(EventFactory::createNightfallRefreshEvent(2));
                $game->world->queueEvent(EventFactory::createNightfallRefreshEvent(1));
                $game->world->runEvents(true);

                $d2After = $game->getCardObjectFromDb($d2->Id);
                Assert::true($d2After instanceof Dude, 'd2');
                Assert::same(0, $d2After->TurnInfluence, 'TurnInfluence cleared at Nightfall');
                Assert::same($d2After->Influence, $d2After->ModifiedInfluence, 'ModifiedInfluence restored');
                Assert::same(1, (int) $game->getCardObjectFromDb($deed->Id)->ControllerId, 'deed control reverted to owner');

                $deedAfter = $game->getCardObjectFromDb($deed->Id);
                Assert::instanceOf(_24112::class, $deedAfter, 'deed');
                Assert::false($this->actionOf($deedAfter)->Used, 'Used cleared at Nightfall');
                Assert::true($deedAfter->getPropertyArray($game)['actions'][0]['available'], 'hover available after Nightfall');

                $infNotifs = array_values(array_filter(
                    $game->notify->messages,
                    static fn(array $m) => $m['type'] === 'dudeInfluenceChanged'
                ));
                Assert::same(1, count($infNotifs), 'Nightfall emitted dudeInfluenceChanged');
            },

            'Rejects invalid or off-board target id' => function () {
                $game = $this->game();
                $deed = $this->putDeed($game, 1);
                $handDude = $game->createCardInLocation('24070', $game->getPlayerHandName(1), 1, 1);
                $action = $this->actionOf($game->getCardObjectFromDb($deed->Id));

                $threw = false;
                try {
                    $action->actFromActionWithId($game, States::HIGH_NOON_24112, 'highNoon24112', $handDude->Id);
                } catch (UserException $e) {
                    $threw = true;
                }
                Assert::true($threw, 'hand dude rejected');
            },
        ];
    }
}
