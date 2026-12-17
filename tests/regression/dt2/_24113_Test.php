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
use Bga\Games\doomtown\cards\dt2\_24113;
use Bga\Games\doomtown\cards\dt2\actions\Action_24113;

/**
 * B & B Attorneys (_24113) Controller Noon Boot — adjust Wanted bounty.
 */
class _24113_Test extends TestCase
{
    public function name(): string
    {
        return '_24113 B & B Attorneys';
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

    private function putDeed(FrameworkActionsGame $game, int $playerId): _24113
    {
        $location = $game->getPlayerStreetLeftName($playerId);
        $deed = $game->createCardInLocation('24113', $location, $playerId, $playerId);
        Assert::instanceOf(_24113::class, $deed, 'deed');
        $order = (int) $game->cards->countCardsInLocation($location);
        $game->moveCard($deed->Id, $location, max(1, $order), $deed);
        $deed->Booted = false;
        $deed->TargetDudeId = 0;
        $game->updateCardObjectInDb($deed);
        $game->world->addCardToWorld($deed);

        return $deed;
    }

    private function putDude(
        FrameworkActionsGame $game,
        int $playerId,
        string $location,
        int $bounty = 0,
        string $code = '24070'
    ): Dude {
        $dude = $game->createCardInLocation($code, $location, $playerId, $playerId);
        Assert::true($dude instanceof Dude, 'dude');
        $dude->Booted = false;
        $dude->Bounty = $bounty;
        $game->updateCardObjectInDb($dude);
        $game->world->addCardToWorld($dude);

        return $dude;
    }

    private function actionOf(_24113 $deed): Action_24113
    {
        foreach ($deed->getActions() as $action) {
            if ($action instanceof Action_24113) {
                return $action;
            }
        }
        Assert::true(false, 'Action_24113 missing');
        throw new \RuntimeException('unreachable');
    }

    public function tests(): array
    {
        return [
            'Private keyword feeds isPrivateLocation' => function () {
                $game = $this->game();
                $deed = $this->putDeed($game, 1);
                Assert::true($deed->hasKeyword('Private'), 'keyword');
                $seat = $game->getDeedLocationName($deed->Id);
                Assert::true($game->isPrivateLocation($seat), 'private seat');
            },

            'Action unavailable when deed booted' => function () {
                $game = $this->game();
                $deed = $this->putDeed($game, 1);
                $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, 1);
                $deed->Booted = true;
                $game->updateCardObjectInDb($deed);

                Assert::false(
                    $this->actionOf($game->getCardObjectFromDb($deed->Id))->isAvailableToPlayer(1, $game),
                    'booted'
                );
            },

            'Action unavailable when no Wanted dudes' => function () {
                $game = $this->game();
                $deed = $this->putDeed($game, 1);
                $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, 0);

                Assert::false(
                    $this->actionOf($deed)->isAvailableToPlayer(1, $game),
                    'no wanted'
                );
            },

            'Action available for any Wanted dude (including elsewhere / opponent)' => function () {
                $game = $this->game();
                $deed = $this->putDeed($game, 1);
                $wanted = $this->putDude(
                    $game,
                    2,
                    $game->getPlayerHomeName(2),
                    2
                );

                Assert::true(
                    $this->actionOf($deed)->isAvailableToPlayer(1, $game),
                    'available'
                );
                $args = $this->actionOf($deed)->getArgsFromAction(
                    $game,
                    States::HIGH_NOON_24113,
                    'highNoon24113'
                );
                Assert::same([$wanted->Id], $args['actinDudeIds'], 'wanted ids');
            },

            'Action unavailable to non-controller' => function () {
                $game = $this->game();
                $deed = $this->putDeed($game, 1);
                $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, 1);

                Assert::false(
                    $this->actionOf($deed)->isAvailableToPlayer(2, $game),
                    'not controller'
                );
            },

            'HIGH_NOON_24113 and MODE state ids are unique' => function () {
                Assert::same(4024113, States::HIGH_NOON_24113, 'target id');
                Assert::same(5024113, States::HIGH_NOON_24113_MODE, 'mode id');
                Assert::true(
                    States::HIGH_NOON_24113 !== States::HIGH_NOON_24113_MODE,
                    'target vs mode'
                );
                Assert::true(
                    States::HIGH_NOON_24113 !== States::HIGH_NOON_24009,
                    'vs law dogs'
                );
            },

            'actHighNoonActinChosen enters highNoon24113' => function () {
                $game = $this->game();
                $deed = $this->putDeed($game, 1);
                $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, 1);
                $action = $this->actionOf($deed);

                $game->actHighNoonActinChosen($action->Id);

                Assert::same(['24113'], $game->gamestate->transitions, 'transition');
                Assert::same($action->Id, (string) $game->globals->get(Game::CHOSEN_ACTION, ''), 'chosen');
            },

            'Select target stashes TargetDudeId and enters mode state' => function () {
                $game = $this->game();
                $deed = $this->putDeed($game, 1);
                $target = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, 1);
                $action = $this->actionOf($deed);

                $game->gamestate->transitions = [];
                $action->resolveSelectTarget($game, $target->Id);

                $deed = $game->getCardObjectFromDb($deed->Id);
                Assert::instanceOf(_24113::class, $deed, 'deed');
                Assert::same($target->Id, $deed->TargetDudeId, 'target stashed');
                Assert::false($deed->Booted, 'not booted yet');
                Assert::same(['mode'], $game->gamestate->transitions, 'mode transition');
            },

            'Reject select when dude is not Wanted' => function () {
                $game = $this->game();
                $deed = $this->putDeed($game, 1);
                $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, 1);
                $clean = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE, 0, '24078');
                $action = $this->actionOf($deed);

                $threw = false;
                try {
                    $action->resolveSelectTarget($game, $clean->Id);
                } catch (UserException $e) {
                    $threw = true;
                }
                Assert::true($threw, 'rejected');
            },

            'Add bounty boots deed, Used, +1 bounty' => function () {
                $game = $this->game();
                $deed = $this->putDeed($game, 1);
                $target = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, 1);
                $action = $this->actionOf($deed);

                $deed->TargetDudeId = $target->Id;
                $game->updateCardObjectInDb($deed);
                $game->world->addCardToWorld($deed);

                $game->notify->messages = [];
                $game->gamestate->transitions = [];
                $action->resolveBountyMode($game, Action_24113::MODE_ADD);

                $deed = $game->getCardObjectFromDb($deed->Id);
                $target = $game->getCardObjectFromDb($target->Id);
                Assert::instanceOf(_24113::class, $deed, 'deed');
                Assert::true($deed->Booted, 'deed booted');
                Assert::same(0, $deed->TargetDudeId, 'target cleared');
                Assert::same(2, $target->Bounty, 'bounty +1');
                Assert::true($this->actionOf($deed)->Used, 'used');
                Assert::same(['next'], $game->gamestate->transitions, 'advance noon');

                // WHY: EventHub cardBooted is the sole boot log — no extra message notify.
                $bootNotifs = $game->notifsOfType('cardBooted');
                Assert::same(1, count($bootNotifs), 'exactly one cardBooted');
                Assert::same($deed->Id, (int) ($bootNotifs[0]['args']['card_id'] ?? 0), 'boot deed id');
                $duplicateBootMessages = array_values(array_filter(
                    $game->notify->messages,
                    static function (array $m) use ($deed): bool {
                        if (($m['type'] ?? '') !== 'message') {
                            return false;
                        }
                        $args = $m['args'] ?? [];
                        return isset($args['deed_inject_code'])
                            || (isset($args['card_inject_code']) && (int) ($args['card_id'] ?? 0) === $deed->Id);
                    }
                ));
                Assert::same([], $duplicateBootMessages, 'no duplicate boots message');

                $bountyNotifs = array_values(array_filter(
                    $game->notify->messages,
                    static fn($m) => ($m['type'] ?? '') === 'dudeBountyChanged'
                ));
                Assert::true($bountyNotifs !== [], 'dudeBountyChanged');
                Assert::same(2, (int) ($bountyNotifs[0]['args']['bounty'] ?? 0), 'bounty arg');
                Assert::same(2, (int) ($bountyNotifs[0]['args']['dude']['bounty'] ?? -1), 'dude.bounty');

                $usedNotifs = array_values(array_filter(
                    $game->notify->messages,
                    static fn($m) => ($m['type'] ?? '') === 'actionUsed'
                ));
                Assert::true($usedNotifs !== [], 'actionUsed');
                Assert::true((bool) ($usedNotifs[0]['args']['used'] ?? false), 'used true');
            },

            'Remove bounty can clear Wanted (1 → 0)' => function () {
                $game = $this->game();
                $deed = $this->putDeed($game, 1);
                $target = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE, 1);
                $action = $this->actionOf($deed);

                $deed->TargetDudeId = $target->Id;
                $game->updateCardObjectInDb($deed);
                $game->world->addCardToWorld($deed);

                $game->notify->messages = [];
                $action->resolveBountyMode($game, Action_24113::MODE_REMOVE);

                $target = $game->getCardObjectFromDb($target->Id);
                Assert::same(0, $target->Bounty, 'bounty cleared');

                $wanted = array_values(array_filter(
                    $game->notify->messages,
                    static fn($m) => ($m['type'] ?? '') === 'dudeWantedChanged'
                ));
                Assert::true($wanted !== [], 'wanted status');
                Assert::false((bool) ($wanted[0]['args']['wanted'] ?? true), 'no longer wanted');
            },

            'Remove bounty leaves remaining Wanted (3 → 2)' => function () {
                $game = $this->game();
                $deed = $this->putDeed($game, 1);
                $target = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, 3);
                $action = $this->actionOf($deed);

                $deed->TargetDudeId = $target->Id;
                $game->updateCardObjectInDb($deed);
                $game->world->addCardToWorld($deed);

                $action->resolveBountyMode($game, Action_24113::MODE_REMOVE);

                $target = $game->getCardObjectFromDb($target->Id);
                Assert::same(2, $target->Bounty, 'bounty -1');
            },

            'Nightfall refresh clears Used' => function () {
                $game = $this->game();
                $deed = $this->putDeed($game, 1);
                $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, 1);
                $action = $this->actionOf($deed);
                $action->Used = true;
                $deed->IsUpdated = true;
                $game->updateCardObjectInDb($deed);
                $game->world->addCardToWorld($deed);

                $game->world->queueEvent(EventFactory::createNightfallRefreshEvent(1));
                $game->world->runEvents(true);

                $deed = $game->getCardObjectFromDb($deed->Id);
                Assert::false($this->actionOf($deed)->Used, 'refreshed');
                Assert::true(
                    $this->actionOf($deed)->isAvailableToPlayer(1, $game),
                    'available again'
                );
            },

            'getPropertyArray exposes actions for hover' => function () {
                $game = $this->game();
                $deed = $this->putDeed($game, 1);
                $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, 1);
                $props = $deed->getPropertyArray($game);
                Assert::true(isset($props['actions']), 'actions key');
                Assert::same(1, (int) ($props['numberofActions'] ?? 0), 'count');
                Assert::true((bool) ($props['actions'][0]['available'] ?? false), 'available');
            },

            'clearTargetDude drops mid-flow stash' => function () {
                $game = $this->game();
                $deed = $this->putDeed($game, 1);
                $target = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, 1);
                $deed->TargetDudeId = $target->Id;
                $game->updateCardObjectInDb($deed);
                $game->world->addCardToWorld($deed);

                $this->actionOf($deed)->clearTargetDude($game);

                $deed = $game->getCardObjectFromDb($deed->Id);
                Assert::same(0, $deed->TargetDudeId, 'cleared');
            },
        ];
    }
}
