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
use Bga\Games\doomtown\cards\dt2\_24009;
use Bga\Games\doomtown\cards\dt2\actions\Action_24009;

/**
 * Law Dogs (_24009) Noon Boot — influence booters place bounty.
 */
class _24009_Test extends TestCase
{
    public function name(): string
    {
        return '_24009 Law Dogs';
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

    private function putOutfit(FrameworkActionsGame $game, int $playerId): _24009
    {
        $home = $game->getPlayerHomeName($playerId);
        $outfit = $game->createCardInLocation('24009', $home, $playerId, $playerId);
        Assert::instanceOf(_24009::class, $outfit, 'outfit');
        $outfit->Booted = false;
        $outfit->TargetDudeId = 0;
        $game->updateCardObjectInDb($outfit);
        $game->world->addCardToWorld($outfit);

        return $outfit;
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
        $dude->Bounty = 0;
        $game->updateCardObjectInDb($dude);
        $game->world->addCardToWorld($dude);

        return $dude;
    }

    private function actionOf(_24009 $outfit): Action_24009
    {
        foreach ($outfit->getActions() as $action) {
            if ($action instanceof Action_24009) {
                return $action;
            }
        }
        Assert::true(false, 'Action_24009 missing');
        throw new \RuntimeException('unreachable');
    }

    public function tests(): array
    {
        return [
            'Action unavailable when outfit booted' => function () {
                $game = $this->game();
                $outfit = $this->putOutfit($game, 1);
                $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE, '24073'); // inf 3
                $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24070'); // inf 1
                $outfit->Booted = true;
                $game->updateCardObjectInDb($outfit);

                Assert::false(
                    $this->actionOf($game->getCardObjectFromDb($outfit->Id))->isAvailableToPlayer(1, $game),
                    'booted outfit'
                );
                Assert::same([], $game->getAvailableNoonActionsForPlayer(1), 'no actin');
            },

            'Action unavailable when influence cannot exceed any target' => function () {
                $game = $this->game();
                $outfit = $this->putOutfit($game, 1);
                // Only a 0-influence dude — cannot exceed any target's influence.
                $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE, '24078');
                $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24070');

                Assert::false(
                    $this->actionOf($outfit)->isAvailableToPlayer(1, $game),
                    'no excess influence'
                );
            },

            'actActin enters actin choose-action list when legal' => function () {
                $game = $this->game();
                $this->putOutfit($game, 1);
                $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE, '24073');
                $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24070');

                $game->actActin();

                Assert::same(['actin'], $game->gamestate->transitions, 'transition');
            },

            'argHighNoonActinChooseAction lists Law Dogs Action' => function () {
                $game = $this->game();
                $outfit = $this->putOutfit($game, 1);
                $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE, '24073');
                $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24070');

                $args = $game->argHighNoonActinChooseAction();
                $actions = $args['_private']['active']['actions'] ?? null;
                Assert::true(is_array($actions), 'private actions');
                Assert::same(1, count($actions), 'one action');
                Assert::same($outfit->Id, (int) $actions[0]['sourceId'], 'source');
                Assert::true($actions[0]['available'] === true, 'available');
            },

            'HIGH_NOON_24009 and BOOT state ids are unique' => function () {
                Assert::true(
                    States::HIGH_NOON_24009 !== States::HIGH_NOON_24009_BOOT,
                    'target vs boot'
                );
                Assert::true(
                    States::HIGH_NOON_24009 !== States::HIGH_NOON_24012,
                    'vs sloane'
                );
                Assert::same(4024009, States::HIGH_NOON_24009, 'target id');
                Assert::same(5024009, States::HIGH_NOON_24009_BOOT, 'boot id');
            },

            'actHighNoonActinChosen enters highNoon24009' => function () {
                $game = $this->game();
                $outfit = $this->putOutfit($game, 1);
                $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE, '24073');
                $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24070');
                $action = $this->actionOf($outfit);

                $game->actHighNoonActinChosen($action->Id);

                Assert::same(['24009'], $game->gamestate->transitions, 'transition');
                Assert::same($action->Id, (string) $game->globals->get(Game::CHOSEN_ACTION, ''), 'chosen');
            },

            'Select target stashes TargetDudeId and enters boot state' => function () {
                $game = $this->game();
                $outfit = $this->putOutfit($game, 1);
                $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE, '24073');
                $target = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24070');
                $action = $this->actionOf($outfit);

                $game->gamestate->transitions = [];
                $action->resolveSelectTarget($game, $target->Id);

                $outfit = $game->getCardObjectFromDb($outfit->Id);
                Assert::instanceOf(_24009::class, $outfit, 'outfit');
                Assert::same($target->Id, $outfit->TargetDudeId, 'target stashed');
                Assert::same(['boot'], $game->gamestate->transitions, 'boot transition');
            },

            'Noon resolve boots outfit and booters and adds bounty' => function () {
                $game = $this->game();
                $outfit = $this->putOutfit($game, 1);
                $booter = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE, '24073'); // inf 3
                $target = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24070'); // inf 1
                $action = $this->actionOf($outfit);

                $outfit->TargetDudeId = $target->Id;
                $game->updateCardObjectInDb($outfit);
                $game->world->addCardToWorld($outfit);

                $game->notify->messages = [];
                $game->gamestate->transitions = [];
                $action->resolveBootDudes($game, [$booter->Id]);

                $outfit = $game->getCardObjectFromDb($outfit->Id);
                $booter = $game->getCardObjectFromDb($booter->Id);
                $target = $game->getCardObjectFromDb($target->Id);
                Assert::instanceOf(_24009::class, $outfit, 'outfit');
                Assert::true($outfit->Booted, 'outfit booted');
                Assert::true($booter->Booted, 'booter booted');
                Assert::same(0, $outfit->TargetDudeId, 'target cleared');
                Assert::same(1, $target->Bounty, 'bounty +1');
                Assert::true($this->actionOf($outfit)->Used, 'used');
                Assert::same(['next'], $game->gamestate->transitions, 'advance noon');

                $bountyNotifs = array_values(array_filter(
                    $game->notify->messages,
                    static fn($m) => ($m['type'] ?? '') === 'dudeBountyChanged'
                ));
                Assert::true($bountyNotifs !== [], 'dudeBountyChanged notify');
                $args = $bountyNotifs[0]['args'] ?? [];
                Assert::same($target->Id, (int) ($args['card_id'] ?? 0), 'card_id');
                Assert::same(1, (int) ($args['bounty'] ?? 0), 'bounty arg');
                Assert::same(1, (int) ($args['dude']['bounty'] ?? -1), 'dude.bounty');
            },

            'Resolve rejects when selected influence is not greater' => function () {
                $game = $this->game();
                $outfit = $this->putOutfit($game, 1);
                $booter = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE, '24070'); // inf 1
                // Need a second dude so Action is available against someone else, then
                // stash a high-influence target that this single booter cannot beat.
                $this->putDude($game, 1, $game->getPlayerHomeName(1), '24073'); // inf 3 at home
                $target = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24074'); // inf 2
                $action = $this->actionOf($outfit);

                $outfit->TargetDudeId = $target->Id;
                $game->updateCardObjectInDb($outfit);
                $game->world->addCardToWorld($outfit);

                $threw = false;
                try {
                    $action->resolveBootDudes($game, [$booter->Id]);
                } catch (UserException $e) {
                    $threw = true;
                }
                Assert::true($threw, 'rejected low influence');

                $target = $game->getCardObjectFromDb($target->Id);
                Assert::same(0, $target->Bounty, 'no bounty');
            },

            'Clear target on abandon mid-flow' => function () {
                $game = $this->game();
                $outfit = $this->putOutfit($game, 1);
                $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE, '24073');
                $target = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24070');
                $action = $this->actionOf($outfit);

                $outfit->TargetDudeId = $target->Id;
                $game->updateCardObjectInDb($outfit);
                $game->world->addCardToWorld($outfit);

                $action->clearTargetDude($game);

                $outfit = $game->getCardObjectFromDb($outfit->Id);
                Assert::instanceOf(_24009::class, $outfit, 'outfit');
                Assert::same(0, $outfit->TargetDudeId, 'cleared');
            },

            '__wakeup restores Actions when empty' => function () {
                $outfit = new _24009();
                $outfit->Id = 99;
                $ref = new \ReflectionProperty($outfit, 'Actions');
                $ref->setValue($outfit, []);
                $outfit->__wakeup();
                Assert::same(1, count($outfit->getActions()), 'restored');
                Assert::instanceOf(Action_24009::class, $outfit->getActions()[0], 'type');
            },

            'EventNightfallRefresh clears Action Used' => function () {
                $game = $this->game();
                $outfit = $this->putOutfit($game, 1);
                $action = $this->actionOf($outfit);
                $action->Used = true;
                $game->updateCardObjectInDb($outfit);
                $game->world->addCardToWorld($outfit);

                $game->eventRows = [];
                $game->notify->messages = [];
                $game->world->queueEvent(EventFactory::createNightfallRefreshEvent(1));
                $game->world->runEvents(true);

                $outfit = $game->getCardObjectFromDb($outfit->Id);
                Assert::instanceOf(_24009::class, $outfit, 'outfit');
                Assert::false($this->actionOf($outfit)->Used, 'refreshed');

                $usedNotifs = array_values(array_filter(
                    $game->notify->messages,
                    static fn($m) => ($m['type'] ?? '') === 'actionUsed'
                ));
                Assert::true($usedNotifs !== [], 'actionUsed notify on refresh');
                Assert::true(($usedNotifs[0]['args']['used'] ?? true) === false, 'used cleared');
            },

            'getArgs boot state exposes target and booter influence' => function () {
                $game = $this->game();
                $outfit = $this->putOutfit($game, 1);
                $booter = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE, '24073');
                $target = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24070');
                $action = $this->actionOf($outfit);

                $outfit->TargetDudeId = $target->Id;
                $game->updateCardObjectInDb($outfit);
                $game->world->addCardToWorld($outfit);

                $args = $action->getArgsFromAction(
                    $game,
                    States::HIGH_NOON_24009_BOOT,
                    'highNoon24009Boot'
                );
                Assert::same($target->Id, (int) $args['targetDudeId'], 'target');
                Assert::same(1, (int) $args['targetInfluence'], 'target inf');
                Assert::true(in_array($booter->Id, $args['booterIds'], true), 'booter listed');
                Assert::same(
                    3,
                    (int) ($args['booterInfluence'][(string) $booter->Id] ?? -1),
                    'booter inf'
                );
            },

            'Zero-influence dudes are not eligible booters' => function () {
                $game = $this->game();
                $outfit = $this->putOutfit($game, 1);
                $booter = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE, '24073'); // inf 3
                $zero = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE, '24078'); // inf 0
                $target = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24070');
                $action = $this->actionOf($outfit);

                $eligible = $action->getEligibleBooters($game, 1);
                $eligibleIds = array_map(static fn($dude) => $dude->Id, $eligible);
                Assert::true(in_array($booter->Id, $eligibleIds, true), 'positive inf');
                Assert::false(in_array($zero->Id, $eligibleIds, true), 'zero inf excluded');

                $outfit->TargetDudeId = $target->Id;
                $game->updateCardObjectInDb($outfit);
                $game->world->addCardToWorld($outfit);

                $args = $action->getArgsFromAction(
                    $game,
                    States::HIGH_NOON_24009_BOOT,
                    'highNoon24009Boot'
                );
                Assert::false(in_array($zero->Id, $args['booterIds'], true), 'not highlighted');
            },
        ];
    }
}
