<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Dt2;

use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\dt2\_24078;
use Bga\Games\doomtown\cards\dt2\actions\Action_24078;

/**
 * Allie Hensman (_24078) Noon Boot — permanent control point in Town Square.
 */
class _24078_Test extends TestCase
{
    public function name(): string
    {
        return '_24078 Allie Hensman';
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

    private function putAllie(
        FrameworkActionsGame $game,
        int $playerId,
        string $location
    ): _24078 {
        $dude = $game->createCardInLocation('24078', $location, $playerId, $playerId);
        Assert::instanceOf(_24078::class, $dude, 'allie');
        $dude->Booted = false;
        $dude->Control = 0;
        $dude->BonusControl = 0;
        $dude->ModifiedControl = 0;
        $game->updateCardObjectInDb($dude);
        $game->world->addCardToWorld($dude);

        return $dude;
    }

    private function actionOf(_24078 $dude): Action_24078
    {
        foreach ($dude->getActions() as $action) {
            if ($action instanceof Action_24078) {
                return $action;
            }
        }
        Assert::true(false, 'Action_24078 missing');
        throw new \RuntimeException('unreachable');
    }

    public function tests(): array
    {
        return [
            'Action unavailable when Allie booted' => function () {
                $game = $this->game();
                $allie = $this->putAllie($game, 1, Game::LOCATION_TOWN_SQUARE);
                $allie->Booted = true;
                $game->updateCardObjectInDb($allie);

                Assert::false(
                    $this->actionOf($game->getCardObjectFromDb($allie->Id))->isAvailableToPlayer(1, $game),
                    'booted'
                );
                Assert::same([], $game->getAvailableNoonActionsForPlayer(1), 'no actin');
            },

            'Action unavailable when Allie not in Town Square' => function () {
                $game = $this->game();
                $allie = $this->putAllie($game, 1, $game->getPlayerHomeName(1));

                Assert::false(
                    $this->actionOf($allie)->isAvailableToPlayer(1, $game),
                    'at home'
                );
                Assert::same([], $game->getAvailableNoonActionsForPlayer(1), 'no actin');
            },

            'Action available when unbooted in Town Square' => function () {
                $game = $this->game();
                $allie = $this->putAllie($game, 1, Game::LOCATION_TOWN_SQUARE);

                Assert::true(
                    $this->actionOf($allie)->isAvailableToPlayer(1, $game),
                    'available'
                );
                $found = $game->getAvailableNoonActionsForPlayer(1);
                Assert::same(1, count($found), 'one action');
                Assert::instanceOf(Action_24078::class, $found[0]['action'], 'type');
                Assert::same($allie->Id, $found[0]['card']->Id, 'source dude');
            },

            'actActin enters actin choose-action list when legal' => function () {
                $game = $this->game();
                $this->putAllie($game, 1, Game::LOCATION_TOWN_SQUARE);

                $game->actActin();

                Assert::same(['actin'], $game->gamestate->transitions, 'transition');
            },

            'argHighNoonActinChooseAction lists Allie Action' => function () {
                $game = $this->game();
                $allie = $this->putAllie($game, 1, Game::LOCATION_TOWN_SQUARE);

                $args = $game->argHighNoonActinChooseAction();
                $actions = $args['_private']['active']['actions'] ?? null;
                Assert::true(is_array($actions), 'private actions');
                Assert::same(1, count($actions), 'one action');
                Assert::same($allie->Id, (int) $actions[0]['sourceId'], 'source');
                Assert::true($actions[0]['available'] === true, 'available');
            },

            'HIGH_NOON_24078 state id is unique' => function () {
                Assert::same(4024078, States::HIGH_NOON_24078, 'target id');
                Assert::true(
                    States::HIGH_NOON_24078 !== States::HIGH_NOON_24012,
                    'not sloane'
                );
                Assert::true(
                    States::HIGH_NOON_24078 !== States::HIGH_NOON_24009,
                    'not law dogs'
                );
            },

            'actHighNoonActinChosen enters highNoon24078' => function () {
                $game = $this->game();
                $allie = $this->putAllie($game, 1, Game::LOCATION_TOWN_SQUARE);
                $action = $this->actionOf($allie);

                $game->actHighNoonActinChosen($action->Id);

                Assert::same(['24078'], $game->gamestate->transitions, 'transition');
                Assert::same($action->Id, (string) $game->globals->get(Game::CHOSEN_ACTION, ''), 'chosen');
            },

            'Noon resolve boots Allie and grants stackable BonusControl' => function () {
                $game = $this->game();
                $allie = $this->putAllie($game, 1, Game::LOCATION_TOWN_SQUARE);
                $printed = $allie->Control;
                $action = $this->actionOf($allie);

                $action->resolveNoonBoot($game);

                $allie = $game->getCardObjectFromDb($allie->Id);
                Assert::instanceOf(_24078::class, $allie, 'allie');
                Assert::true($allie->Booted, 'booted');
                Assert::same($printed, $allie->Control, 'printed control unchanged');
                Assert::same(1, $allie->BonusControl, 'bonus');
                Assert::same(1, $allie->ModifiedControl, 'modified');
                Assert::true($this->actionOf($allie)->Used, 'used');
                Assert::same(['next'], $game->gamestate->transitions, 'advance noon');

                $cpNotifs = array_values(array_filter(
                    $game->notify->messages,
                    static fn($m) => ($m['type'] ?? '') === 'dudeControlChanged'
                ));
                Assert::true($cpNotifs !== [], 'dudeControlChanged notify');
                $args = $cpNotifs[0]['args'] ?? [];
                Assert::same($allie->Id, (int) ($args['card_id'] ?? 0), 'card_id');
                Assert::same(
                    1,
                    (int) ($args['dude']['bonusControl'] ?? -1),
                    'dude bonusControl in notify'
                );
                Assert::same(
                    1,
                    (int) ($args['control'] ?? -1),
                    'panel control'
                );

                $usedNotifs = array_values(array_filter(
                    $game->notify->messages,
                    static fn($m) => ($m['type'] ?? '') === 'actionUsed'
                ));
                Assert::true($usedNotifs !== [], 'actionUsed notify');
            },

            'Permanent CP stacks on second use after refresh' => function () {
                $game = $this->game();
                $allie = $this->putAllie($game, 1, Game::LOCATION_TOWN_SQUARE);
                $allie->BonusControl = 1;
                $game->refreshDudeAttachmentBonuses($allie);
                $allie->Booted = false;
                $action = $this->actionOf($allie);
                $action->Used = false;
                $game->updateCardObjectInDb($allie);
                $game->world->addCardToWorld($allie);

                $this->actionOf($game->getCardObjectFromDb($allie->Id))->resolveNoonBoot($game);

                $allie = $game->getCardObjectFromDb($allie->Id);
                Assert::same(2, $allie->BonusControl, 'stacked');
                Assert::same(2, $allie->ModifiedControl, 'modified stacked');
            },

            'Reject resolve when not in Town Square' => function () {
                $game = $this->game();
                $allie = $this->putAllie($game, 1, $game->getPlayerHomeName(1));
                $action = $this->actionOf($allie);
                // Force Used false / unbooted so only location fails.
                $thrown = false;
                try {
                    $action->resolveNoonBoot($game);
                } catch (\Throwable $e) {
                    $thrown = true;
                }
                Assert::true($thrown, 'rejected');
                $allie = $game->getCardObjectFromDb($allie->Id);
                Assert::same(0, $allie->BonusControl, 'no cp');
                Assert::false($allie->Booted, 'not booted');
            },

            '__wakeup restores Actions on empty serialized dude' => function () {
                $allie = new _24078();
                $allie->Id = 42;
                $ref = new \ReflectionProperty($allie, 'Actions');
                $ref->setValue($allie, []);
                $allie->__wakeup();
                Assert::same(1, count($allie->getActions()), 'restored');
                Assert::instanceOf(Action_24078::class, $allie->getActions()[0], 'type');
                Assert::same('42_Action_24078', $allie->getActions()[0]->Id, 'owner id wired');
            },

            'Attachment rebuild preserves BonusControl' => function () {
                $game = $this->game();
                $allie = $this->putAllie($game, 1, Game::LOCATION_TOWN_SQUARE);
                $allie->BonusControl = 1;
                $game->refreshDudeAttachmentBonuses($allie);
                Assert::same(1, $allie->ModifiedControl, 'before');

                $game->refreshDudeAttachmentBonuses($allie);
                Assert::same(1, $allie->BonusControl, 'bonus kept');
                Assert::same(1, $allie->ModifiedControl, 'modified kept');
            },

            'getPropertyArray exposes actions for hover' => function () {
                $game = $this->game();
                $allie = $this->putAllie($game, 1, Game::LOCATION_TOWN_SQUARE);
                $props = $allie->getPropertyArray($game);
                Assert::true(isset($props['actions']), 'actions key');
                Assert::same(1, (int) ($props['numberofActions'] ?? 0), 'count');
            },
        ];
    }
}
