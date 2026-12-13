<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Dt2;

use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Deed;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\dt2\_24094;
use Bga\Games\doomtown\cards\dt2\actions\Action_24094;

/**
 * Rattler Young 'Un (_24094) — bullets for deed control + Shootout become Stud.
 */
class _24094_Test extends TestCase
{
    public function name(): string
    {
        return '_24094 Rattler Young \'Un';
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

    private function shootoutGame(): FrameworkActionsGame
    {
        $game = $this->game();
        $game->globals->set(Game::SHOOTOUT_ACTIVE, 1);
        $game->globals->set(Game::SHOOTOUT_LEADER_PLAYER_ID, 1);
        $game->globals->set(Game::SHOOTOUT_MARK_PLAYER_ID, 2);
        $game->globals->set(Game::SHOOTOUT_PASS_COUNT, 0);
        $game->globals->set(Game::SHOOTOUT_STUD_UNTIL_END, '[]');
        $game->globals->set(Game::SHOOTOUT_ALL_DRAW_ROUND, 0);

        return $game;
    }

    private function putRattler(
        FrameworkActionsGame $game,
        int $playerId,
        string $location
    ): _24094 {
        $dude = $game->createCardInLocation('24094', $location, $playerId, $playerId);
        Assert::instanceOf(_24094::class, $dude, 'rattler');
        $dude->Booted = false;
        $game->updateCardObjectInDb($dude);
        $game->world->addCardToWorld($dude);

        return $dude;
    }

    private function putDude(
        FrameworkActionsGame $game,
        int $playerId,
        string $location,
        string $code
    ): Dude {
        $dude = $game->createCardInLocation($code, $location, $playerId, $playerId);
        Assert::true($dude instanceof Dude, 'dude seeded');
        $dude->Booted = false;
        $game->updateCardObjectInDb($dude);
        $game->world->addCardToWorld($dude);

        return $dude;
    }

    private function putDeed(
        FrameworkActionsGame $game,
        int $playerId,
        string $side = 'left',
        string $code = '24114'
    ): Deed {
        $location = $side === 'right'
            ? $game->getPlayerStreetRightName($playerId)
            : $game->getPlayerStreetLeftName($playerId);
        $deed = $game->createCardInLocation($code, $location, $playerId, $playerId);
        Assert::instanceOf(Deed::class, $deed, 'deed');
        $order = (int) $game->cards->countCardsInLocation($location);
        $game->moveCard($deed->Id, $location, max(1, $order), $deed);

        return $deed;
    }

    private function actionOf(_24094 $dude): Action_24094
    {
        foreach ($dude->getActions() as $action) {
            if ($action instanceof Action_24094) {
                return $action;
            }
        }
        Assert::true(false, 'Action_24094 missing');
        throw new \RuntimeException('unreachable');
    }

    private function setupShootout(
        FrameworkActionsGame $game,
        Dude $leaderDude,
        Dude $markDude,
        ?Dude $extraMark = null
    ): void {
        $markIds = [$markDude->Id];
        if ($extraMark !== null) {
            $markIds[] = $extraMark->Id;
        }
        $game->globals->set(Game::SHOOTOUT_LEADER_POSSE, json_encode([$leaderDude->Id]));
        $game->globals->set(Game::SHOOTOUT_MARK_POSSE, json_encode($markIds));
        $game->globals->set(Game::SHOOTOUT_LEADER_PLAYER_ID, (int) $leaderDude->ControllerId);
        $game->globals->set(Game::SHOOTOUT_MARK_PLAYER_ID, (int) $markDude->ControllerId);
    }

    public function tests(): array
    {
        return [
            'contributesBulletsToDeedControl is true' => function () {
                $game = $this->game();
                $rattler = $this->putRattler($game, 1, Game::LOCATION_TOWN_SQUARE);
                Assert::true($rattler->contributesBulletsToDeedControl(), 'override');
                $allie = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE, '24078');
                Assert::false($allie->contributesBulletsToDeedControl(), 'base dude');
            },

            'Property array exposes contributesBulletsToDeedControl for client reminder' => function () {
                $game = $this->game();
                $rattler = $this->putRattler($game, 1, Game::LOCATION_TOWN_SQUARE);
                $props = $rattler->getPropertyArray($game);
                Assert::true(
                    !empty($props['contributesBulletsToDeedControl']),
                    'Rattler flag for influence-as-bullets UI'
                );
                $allie = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE, '24078');
                $allieProps = $allie->getPropertyArray($game);
                Assert::true(
                    array_key_exists('contributesBulletsToDeedControl', $allieProps),
                    'base dude ships the key'
                );
                Assert::false(
                    !empty($allieProps['contributesBulletsToDeedControl']),
                    'base dude flag false'
                );
            },

            'Moving onto a deed notifies dudeBulletsForControlChanged (active)' => function () {
                $game = $this->game();
                $deed = $this->putDeed($game, 1);
                $seat = $game->getDeedLocationName($deed->Id);
                $rattler = $this->putRattler($game, 1, Game::LOCATION_TOWN_SQUARE);
                $game->notify->messages = [];

                $game->moveCard($rattler->Id, $seat, $deed->Id, $rattler);

                $notifs = $game->notifsOfType('dudeBulletsForControlChanged');
                Assert::count(1, $notifs, 'activate notif');
                $args = $notifs[0]['args'] ?? [];
                Assert::true(!empty($args['active']), 'active true');
                Assert::same($seat, $args['to_location'] ?? '', 'to deed');
                Assert::same(
                    $rattler->Id,
                    (int) ($args['card_id'] ?? 0),
                    'card id'
                );
                Assert::true(
                    !empty($args['dude']['contributesBulletsToDeedControl']),
                    'dude props for client'
                );
                Assert::same($seat, $args['dude']['location'] ?? '', 'dude location');
            },

            'Leaving a deed notifies dudeBulletsForControlChanged (inactive)' => function () {
                $game = $this->game();
                $deed = $this->putDeed($game, 1);
                $seat = $game->getDeedLocationName($deed->Id);
                $rattler = $this->putRattler($game, 1, $seat);
                $game->notify->messages = [];

                $game->moveCard($rattler->Id, Game::LOCATION_TOWN_SQUARE, 0, $rattler);

                $notifs = $game->notifsOfType('dudeBulletsForControlChanged');
                Assert::count(1, $notifs, 'deactivate notif');
                $args = $notifs[0]['args'] ?? [];
                Assert::false(!empty($args['active']), 'active false');
                Assert::same(Game::LOCATION_TOWN_SQUARE, $args['to_location'] ?? '', 'to TS');
            },

            'Deed-to-deed move does not re-notify bullets-for-control' => function () {
                $game = $this->game();
                $deedA = $this->putDeed($game, 1, 'left');
                $deedB = $this->putDeed($game, 1, 'right');
                $seatA = $game->getDeedLocationName($deedA->Id);
                $seatB = $game->getDeedLocationName($deedB->Id);
                $rattler = $this->putRattler($game, 1, $seatA);
                $game->notify->messages = [];

                $game->moveCard($rattler->Id, $seatB, $deedB->Id, $rattler);

                Assert::count(
                    0,
                    $game->notifsOfType('dudeBulletsForControlChanged'),
                    'still active — no edge'
                );
            },

            'Other dudes moving onto a deed do not notify bullets-for-control' => function () {
                $game = $this->game();
                $deed = $this->putDeed($game, 1);
                $seat = $game->getDeedLocationName($deed->Id);
                $allie = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE, '24078');
                $game->notify->messages = [];

                $game->moveCard($allie->Id, $seat, $deed->Id, $allie);

                Assert::count(
                    0,
                    $game->notifsOfType('dudeBulletsForControlChanged'),
                    'Allie has no override'
                );
            },

            'At a deed Rattler contests with bullets (Inf 0 / Bullets 2)' => function () {
                $game = $this->game();
                $deed = $this->putDeed($game, 2);
                $seat = $game->getDeedLocationName($deed->Id);
                // Bob owns deed. Alice Rattler: Inf 0 / Bullets 2 → should control via bullets.
                $this->putRattler($game, 1, $seat);

                Assert::same(1, $game->resolveDeedControllerId($deed), 'Alice via bullets');
                $totals = $game->getControlContestTotalsAtDeed($deed->Id);
                Assert::same(2, $totals[1] ?? 0, 'Alice total 2 bullets');
            },

            'Without Rattler ability Inf 0 would leave control with owner' => function () {
                $game = $this->game();
                $deed = $this->putDeed($game, 2);
                $seat = $game->getDeedLocationName($deed->Id);
                // Jacqueline: Draw 2 / Inf 0 — same stats, no bullet-control override.
                $this->putDude($game, 1, $seat, '24103');

                Assert::same(2, $game->resolveDeedControllerId($deed), 'owner keeps');
                $totals = $game->getControlContestTotalsAtDeed($deed->Id, false);
                Assert::same(0, $totals[1] ?? 0, 'influence 0');
            },

            'Other dudes at same non-Rowdy deed still use influence' => function () {
                $game = $this->game();
                $deed = $this->putDeed($game, 1);
                $seat = $game->getDeedLocationName($deed->Id);
                // Alice Rattler (2 bullets) + Bob Ike (Inf 2 / Bullets 0).
                // Mixed: Alice contributes 2 bullets, Bob 2 influence → tie → owner (Alice).
                $this->putRattler($game, 1, $seat);
                $this->putDude($game, 2, $seat, '24079');

                $totals = $game->getControlContestTotalsAtDeed($deed->Id);
                Assert::same(2, $totals[1] ?? 0, 'Rattler bullets');
                Assert::same(2, $totals[2] ?? 0, 'Ike influence');
                Assert::same(1, $game->resolveDeedControllerId($deed), 'tie → owner');
            },

            'Rowdy deed still uses bullets for everyone' => function () {
                $game = $this->game();
                $deed = $this->putDeed($game, 2, 'left', '24115');
                Assert::true($game->isDeedRowdy($deed), 'printed Rowdy');
                $seat = $game->getDeedLocationName($deed->Id);
                // Alice Rattler 2 bullets; Bob Allie 2 bullets.
                $this->putRattler($game, 1, $seat);
                $this->putDude($game, 2, $seat, '24078');

                $totals = $game->getControlContestTotalsAtDeed($deed->Id);
                Assert::same(2, $totals[1] ?? 0, 'Rattler');
                Assert::same(2, $totals[2] ?? 0, 'Allie bullets on Rowdy');
            },

            'Shootout Action excluded from Noon Actin' => function () {
                $game = $this->shootoutGame();
                $rattler = $this->putRattler($game, 1, Game::LOCATION_TOWN_SQUARE);
                $mark = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24078');
                $this->setupShootout($game, $rattler, $mark);

                Assert::true(
                    $this->actionOf($rattler)->isAvailableToPlayer(1, $game),
                    'available Shootout'
                );
                Assert::same([], $game->getAvailableNoonActionsForPlayer(1), 'not Noon');
                Assert::same(1, count($game->getAvailableShootoutActionsForPlayer(1)), 'one');
            },

            'Unavailable when not in posse' => function () {
                $game = $this->shootoutGame();
                $rattler = $this->putRattler($game, 1, Game::LOCATION_TOWN_SQUARE);
                $mark = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24078');
                $this->setupShootout($game, $rattler, $mark);
                $game->globals->set(Game::SHOOTOUT_LEADER_POSSE, '[]');

                Assert::false(
                    $this->actionOf($rattler)->isAvailableToPlayer(1, $game),
                    'not in posse'
                );
            },

            'Unavailable when opposing posse has more than one dude' => function () {
                $game = $this->shootoutGame();
                $rattler = $this->putRattler($game, 1, Game::LOCATION_TOWN_SQUARE);
                $mark = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24078');
                $extra = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24079');
                $this->setupShootout($game, $rattler, $mark, $extra);

                Assert::false(
                    $this->actionOf($rattler)->isAvailableToPlayer(1, $game),
                    'two opposing'
                );
            },

            'Unavailable when opposing posse is empty' => function () {
                $game = $this->shootoutGame();
                $rattler = $this->putRattler($game, 1, Game::LOCATION_TOWN_SQUARE);
                $game->globals->set(Game::SHOOTOUT_LEADER_POSSE, json_encode([$rattler->Id]));
                $game->globals->set(Game::SHOOTOUT_MARK_POSSE, '[]');
                $game->globals->set(Game::SHOOTOUT_LEADER_PLAYER_ID, 1);
                $game->globals->set(Game::SHOOTOUT_MARK_PLAYER_ID, 2);

                Assert::false(
                    $this->actionOf($rattler)->isAvailableToPlayer(1, $game),
                    'empty opposing'
                );
            },

            'SHOOTOUT_24094 state id is unique' => function () {
                Assert::same(4024094, States::SHOOTOUT_24094, 'target id');
                Assert::true(
                    States::SHOOTOUT_24094 !== States::SHOOTOUT_PLAYS,
                    'not hub'
                );
                Assert::true(
                    States::SHOOTOUT_24094 !== States::SHOOTOUT_24086,
                    'not Dave'
                );
                Assert::true(
                    States::SHOOTOUT_24094 !== States::HIGH_NOON_24090,
                    'not Jessica'
                );
            },

            'actShootoutPlayChosen enters shootout24094' => function () {
                $game = $this->shootoutGame();
                $rattler = $this->putRattler($game, 1, Game::LOCATION_TOWN_SQUARE);
                $mark = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24078');
                $this->setupShootout($game, $rattler, $mark);
                $action = $this->actionOf($rattler);

                $game->actShootoutPlayChosen($action->Id);

                Assert::same(['24094'], $game->gamestate->transitions, 'transition');
                Assert::same($action->Id, (string) $game->globals->get(Game::CHOSEN_ACTION, ''), 'chosen');
            },

            'argShootoutPlays lists Rattler Action' => function () {
                $game = $this->shootoutGame();
                $rattler = $this->putRattler($game, 1, Game::LOCATION_TOWN_SQUARE);
                $mark = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24078');
                $this->setupShootout($game, $rattler, $mark);

                $args = $game->argShootoutPlays();
                Assert::same(1, count($args['actions'] ?? []), 'one action');
                Assert::same($rattler->Id, (int) $args['actions'][0]['sourceId'], 'source');
            },

            'Resolve becomes Stud until shootout end + Used' => function () {
                $game = $this->shootoutGame();
                $rattler = $this->putRattler($game, 1, Game::LOCATION_TOWN_SQUARE);
                $mark = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24078');
                $this->setupShootout($game, $rattler, $mark);
                $action = $this->actionOf($rattler);

                Assert::same('Draw', $game->getEffectiveBulletType($rattler), 'printed Draw');

                $action->resolveConfirm($game);

                Assert::true($game->isDudeStudUntilShootoutEnd($rattler->Id), 'flagged');
                $fresh = $game->getCardObjectFromDb($rattler->Id);
                Assert::instanceOf(_24094::class, $fresh, 'fresh');
                Assert::same('Stud', $game->getEffectiveBulletType($fresh), 'effective Stud');
                $usedAction = $this->actionOf($fresh);
                Assert::true($usedAction->Used, 'Used');

                $props = $fresh->getActionsArray($game);
                $avail = null;
                foreach ($props as $row) {
                    if (($row['id'] ?? '') === $usedAction->Id) {
                        $avail = $row['available'] ?? null;
                    }
                }
                Assert::same(false, $avail, 'hover available false');

                $usedNotifs = array_values(array_filter(
                    $game->notify->messages,
                    static fn($m) => ($m['type'] ?? '') === 'actionUsed'
                ));
                Assert::true($usedNotifs !== [], 'actionUsed notif');

                // Survives round clear (unlike Dave all-Draw).
                $game->globals->set(Game::SHOOTOUT_ALL_DRAW_ROUND, 0);
                Assert::true($game->isDudeStudUntilShootoutEnd($rattler->Id), 'still after round');

                $game->clearShootoutState();
                Assert::false($game->isDudeStudUntilShootoutEnd($rattler->Id), 'cleared');
                $after = $game->getCardObjectFromDb($rattler->Id);
                Assert::instanceOf(_24094::class, $after, 'after clear');
                Assert::same('Draw', $game->getEffectiveBulletType($after), 'back to Draw');
            },

            'Nightfall refreshes Used' => function () {
                $game = $this->shootoutGame();
                $rattler = $this->putRattler($game, 1, Game::LOCATION_TOWN_SQUARE);
                $mark = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24078');
                $this->setupShootout($game, $rattler, $mark);
                $this->actionOf($rattler)->resolveConfirm($game);

                $fresh = $game->getCardObjectFromDb($rattler->Id);
                Assert::instanceOf(_24094::class, $fresh, 'fresh');
                Assert::true($this->actionOf($fresh)->Used, 'used');

                $game->globals->set(Game::SHOOTOUT_ACTIVE, 0);
                $game->world->buildWorld();
                $game->world->queueEvent(
                    \Bga\Games\doomtown\EventFactory::createNightfallRefreshEvent(1)
                );
                $game->world->runEvents(true);

                $refreshed = $game->getCardObjectFromDb($rattler->Id);
                Assert::instanceOf(_24094::class, $refreshed, 'refreshed');
                Assert::false($this->actionOf($refreshed)->Used, 'Used cleared');
            },

            'Abomination keyword present' => function () {
                $game = $this->game();
                $rattler = $this->putRattler($game, 1, Game::LOCATION_TOWN_SQUARE);
                Assert::true($rattler->hasKeyword('Abomination'), 'keyword');
            },
        ];
    }
}
