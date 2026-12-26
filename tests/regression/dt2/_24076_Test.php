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
use Bga\Games\doomtown\cards\dt2\_24076;
use Bga\Games\doomtown\cards\dt2\actions\Action_24076;

/**
 * Hattie DeLorre (_24076) — Shootout: give one opposing wanted dude -3 bullets
 * until the end of the shootout.
 */
class _24076_Test extends TestCase
{
    public function name(): string
    {
        return '_24076 Hattie DeLorre';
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

    private function putHattie(FrameworkActionsGame $game, int $playerId, string $location): _24076
    {
        $dude = $game->createCardInLocation('24076', $location, $playerId, $playerId);
        Assert::instanceOf(_24076::class, $dude, 'hattie');
        $dude->Booted = false;
        $game->updateCardObjectInDb($dude);
        $game->world->addCardToWorld($dude);

        return $dude;
    }

    private function putDude(FrameworkActionsGame $game, int $playerId, string $location, string $code): Dude
    {
        $dude = $game->createCardInLocation($code, $location, $playerId, $playerId);
        Assert::true($dude instanceof Dude, 'dude seeded');
        $dude->Booted = false;
        $game->updateCardObjectInDb($dude);
        $game->world->addCardToWorld($dude);

        return $dude;
    }

    private function actionOf(_24076 $dude): Action_24076
    {
        foreach ($dude->getActions() as $action) {
            if ($action instanceof Action_24076) {
                return $action;
            }
        }
        Assert::true(false, 'Action_24076 missing');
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

    /** Hattie vs one wanted opposing dude (Bass, 4 bullets). */
    private function wantedSetup(): array
    {
        $game = $this->shootoutGame();
        $hattie = $this->putHattie($game, 1, Game::LOCATION_TOWN_SQUARE);
        $mark = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24077');
        $game->setBountyOnDude($mark, 1);
        $this->setupShootout($game, $hattie, $mark);

        return [$game, $hattie, $mark];
    }

    public function tests(): array
    {
        return [
            'Printed stats match the card (Q Clubs, Draw 1, Inf 1, Cost 4, Upkeep 0, Deputy)' => function () {
                $game = $this->game();
                $hattie = $this->putHattie($game, 1, Game::LOCATION_TOWN_SQUARE);
                Assert::same('Clubs', $hattie->Suit, 'suit');
                Assert::same(12, $hattie->Rank, 'queen');
                Assert::same('Clubs12', $hattie->Value, 'value token');
                Assert::same(4, $hattie->Cost, 'cost');
                Assert::same(1, $hattie->Bullets, 'bullets');
                Assert::same(1, $hattie->Influence, 'influence');
                Assert::same(0, $hattie->Upkeep, 'upkeep');
                Assert::same('Draw', $hattie->Shooter, 'draw');
                Assert::true($hattie->hasKeyword('Deputy'), 'deputy');
                Assert::true($this->actionOf($hattie)->isShootoutAction(), 'shootout play');
            },

            'Available with a wanted dude in the opposing posse' => function () {
                [$game, $hattie, $mark] = $this->wantedSetup();
                $action = $this->actionOf($hattie);
                Assert::true($action->isAvailableToPlayer(1, $game), 'available');
                Assert::same([$mark->Id], $action->getOpposingTargetIds($game, 1), 'wanted target');
            },

            'Unavailable when no opposing dude is wanted' => function () {
                $game = $this->shootoutGame();
                $hattie = $this->putHattie($game, 1, Game::LOCATION_TOWN_SQUARE);
                $mark = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24077');
                $this->setupShootout($game, $hattie, $mark);

                Assert::false($this->actionOf($hattie)->isAvailableToPlayer(1, $game), 'no wanted');
                Assert::same([], $this->actionOf($hattie)->getOpposingTargetIds($game, 1), 'empty list');
            },

            'Wanted dude in own posse does not count' => function () {
                $game = $this->shootoutGame();
                $hattie = $this->putHattie($game, 1, Game::LOCATION_TOWN_SQUARE);
                $ownWanted = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE, '24078');
                $game->setBountyOnDude($ownWanted, 1);
                $mark = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24079');
                $this->setupShootout($game, $hattie, $mark);
                $game->globals->set(Game::SHOOTOUT_LEADER_POSSE, json_encode([$hattie->Id, $ownWanted->Id]));

                Assert::false($this->actionOf($hattie)->isAvailableToPlayer(1, $game), 'own wanted ignored');
            },

            'Wanted opposing dude outside the shootout is not a target' => function () {
                $game = $this->shootoutGame();
                $hattie = $this->putHattie($game, 1, Game::LOCATION_TOWN_SQUARE);
                $mark = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24079');
                $elsewhere = $this->putDude($game, 2, 'Home-2', '24077');
                $game->setBountyOnDude($elsewhere, 2);
                $this->setupShootout($game, $hattie, $mark);

                Assert::false($this->actionOf($hattie)->isAvailableToPlayer(1, $game), 'wanted off-posse ignored');
                Assert::same([], $this->actionOf($hattie)->getOpposingTargetIds($game, 1), 'not in shootout');
            },

            'Unavailable when Hattie is not in the posse' => function () {
                [$game, $hattie] = $this->wantedSetup();
                $game->globals->set(Game::SHOOTOUT_LEADER_POSSE, '[]');

                Assert::false($this->actionOf($hattie)->isAvailableToPlayer(1, $game), 'not in posse');
            },

            'Booted Hattie can still use the Shootout ability' => function () {
                [$game, $hattie] = $this->wantedSetup();
                $hattie->Booted = true;
                $game->updateCardObjectInDb($hattie);
                $game->world->addCardToWorld($hattie);

                Assert::true($this->actionOf($hattie)->isAvailableToPlayer(1, $game), 'booted still legal');
            },

            'Hiding in the Shadows excludes a protected wanted opposing dude' => function () {
                $game = $this->shootoutGame();
                $hattie = $this->putHattie($game, 1, Game::LOCATION_TOWN_SQUARE);
                $protected = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24077');
                $open = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24078');
                $game->setBountyOnDude($protected, 1);
                $game->setBountyOnDude($open, 1);
                $this->setupShootout($game, $hattie, $protected, $open);

                $protected->addCondition(Game::HIDING_IN_THE_SHADOWS_CONDITION);
                $game->updateCardObjectInDb($protected);
                $game->world->addCardToWorld($protected);

                $action = $this->actionOf($hattie);
                Assert::same([$open->Id], $action->getOpposingTargetIds($game, 1), 'protected excluded');
                Assert::true($action->isAvailableToPlayer(1, $game), 'unprotected still listed');

                $open->addCondition(Game::HIDING_IN_THE_SHADOWS_CONDITION);
                $game->updateCardObjectInDb($open);
                $game->world->addCardToWorld($open);
                Assert::false($action->isAvailableToPlayer(1, $game), 'all wanted protected');
            },

            'Protection clears at Nightfall so the wanted dude is targetable again' => function () {
                [$game, $hattie, $mark] = $this->wantedSetup();
                $mark->addCondition(Game::HIDING_IN_THE_SHADOWS_CONDITION);
                $game->updateCardObjectInDb($mark);
                $game->world->addCardToWorld($mark);
                Assert::false($this->actionOf($hattie)->isAvailableToPlayer(1, $game), 'protected');

                $game->world->queueEvent(EventFactory::createNightfallRefreshEvent(2));
                $game->world->runEvents(true);

                $reloaded = $game->getCardObjectFromDb($mark->Id);
                Assert::instanceOf(Dude::class, $reloaded, 'reloaded');
                Assert::false(
                    $reloaded->hasCondition(Game::HIDING_IN_THE_SHADOWS_CONDITION),
                    'condition cleared at Nightfall'
                );
                Assert::same([$mark->Id], $this->actionOf($hattie)->getOpposingTargetIds($game, 1), 'targetable again');
            },

            'Resolve: -3 bullets, Used, dudeBulletsChanged, play log' => function () {
                [$game, $hattie, $mark] = $this->wantedSetup();
                $before = (int) $mark->ModifiedBullets;
                Assert::same(4, $before, 'Bass printed 4');

                $this->actionOf($hattie)->resolveConfirm($game, $mark->Id);

                $freshTarget = $game->getCardObjectFromDb($mark->Id);
                Assert::instanceOf(Dude::class, $freshTarget, 'fresh target');
                Assert::same(-3, (int) $freshTarget->ShootoutBullets, 'shootout -3');
                Assert::same($before - 3, (int) $freshTarget->ModifiedBullets, 'ModifiedBullets -3');

                $freshHattie = $game->getCardObjectFromDb($hattie->Id);
                Assert::instanceOf(_24076::class, $freshHattie, 'fresh hattie');
                $usedAction = $this->actionOf($freshHattie);
                Assert::true($usedAction->Used, 'Used');

                $props = $freshHattie->getActionsArray($game);
                $avail = null;
                foreach ($props as $row) {
                    if (($row['id'] ?? '') === $usedAction->Id) {
                        $avail = $row['available'] ?? null;
                    }
                }
                Assert::same(false, $avail, 'hover available false');

                $bulletNotifs = array_values(array_filter(
                    $game->notify->messages,
                    static fn(array $m): bool => ($m['type'] ?? '') === 'dudeBulletsChanged'
                ));
                Assert::count(1, $bulletNotifs, 'dudeBulletsChanged once');
                Assert::same(
                    $freshTarget->ModifiedBullets,
                    (int) ($bulletNotifs[0]['args']['dude']['modifiedBullets'] ?? -1),
                    'notif dude props carry new bullets'
                );

                $logs = array_values(array_filter(
                    $game->notify->messages,
                    static fn(array $m): bool => ($m['type'] ?? '') === 'message'
                        && str_contains((string) ($m['message'] ?? ''), 'gets -3 bullets')
                ));
                Assert::true($logs !== [], 'play log');
                Assert::true(
                    str_contains((string) ($logs[0]['args']['card_inject_code'] ?? ''), (string) $hattie->Id),
                    'hattie inject'
                );
                Assert::true(
                    str_contains((string) ($logs[0]['args']['target_inject_code'] ?? ''), (string) $mark->Id),
                    'target inject'
                );

                $usedNotifs = array_values(array_filter(
                    $game->notify->messages,
                    static fn(array $m): bool => ($m['type'] ?? '') === 'actionUsed'
                ));
                Assert::true($usedNotifs !== [], 'actionUsed notif');
                Assert::true((bool) ($usedNotifs[0]['args']['used'] ?? false), 'used true');
            },

            'Bullets clamp at 0 when the target has fewer than 3' => function () {
                $game = $this->shootoutGame();
                $hattie = $this->putHattie($game, 1, Game::LOCATION_TOWN_SQUARE);
                $mark = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24078');
                $game->setBountyOnDude($mark, 1);
                $this->setupShootout($game, $hattie, $mark);
                Assert::same(2, (int) $mark->ModifiedBullets, 'Allie 2 bullets');

                $this->actionOf($hattie)->resolveConfirm($game, $mark->Id);

                $fresh = $game->getCardObjectFromDb($mark->Id);
                Assert::instanceOf(Dude::class, $fresh, 'fresh');
                Assert::same(-3, (int) $fresh->ShootoutBullets, 'raw modifier kept');
                Assert::same(0, (int) $fresh->ModifiedBullets, 'clamped to 0');
            },

            'Shootout end restores the target bullets' => function () {
                [$game, $hattie, $mark] = $this->wantedSetup();
                $before = (int) $mark->ModifiedBullets;
                $this->actionOf($hattie)->resolveConfirm($game, $mark->Id);

                $game->clearShootoutState();

                $after = $game->getCardObjectFromDb($mark->Id);
                Assert::instanceOf(Dude::class, $after, 'after clear');
                Assert::same(0, (int) $after->ShootoutBullets, 'modifier cleared');
                Assert::same($before, (int) $after->ModifiedBullets, 'printed bullets restored');
            },

            'Rejects an unwanted opposing dude, own dude, and a bogus id' => function () {
                $game = $this->shootoutGame();
                $hattie = $this->putHattie($game, 1, Game::LOCATION_TOWN_SQUARE);
                $wanted = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24077');
                $unwanted = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24078');
                $game->setBountyOnDude($wanted, 1);
                $this->setupShootout($game, $hattie, $wanted, $unwanted);
                $action = $this->actionOf($hattie);

                $rejected = 0;
                try {
                    $action->resolveConfirm($game, $unwanted->Id);
                } catch (UserException $e) {
                    $rejected++;
                }
                try {
                    $action->resolveConfirm($game, $hattie->Id);
                } catch (UserException $e) {
                    $rejected++;
                }
                try {
                    $action->resolveConfirm($game, 999999);
                } catch (UserException $e) {
                    $rejected++;
                }
                Assert::same(3, $rejected, 'three rejects');

                $freshWanted = $game->getCardObjectFromDb($wanted->Id);
                Assert::same(0, (int) $freshWanted->ShootoutBullets, 'wanted untouched');
                Assert::false($this->actionOf($game->getCardObjectFromDb($hattie->Id))->Used, 'not used');
            },

            'Rejects a protected wanted dude even if chosen' => function () {
                [$game, $hattie, $mark] = $this->wantedSetup();
                $mark->addCondition(Game::HIDING_IN_THE_SHADOWS_CONDITION);
                $game->updateCardObjectInDb($mark);

                $threw = false;
                try {
                    $this->actionOf($hattie)->resolveConfirm($game, $mark->Id);
                } catch (UserException $e) {
                    $threw = true;
                }
                Assert::true($threw, 'protected reject');
            },

            'Used blocks a second use this turn' => function () {
                [$game, $hattie, $mark] = $this->wantedSetup();
                $this->actionOf($hattie)->resolveConfirm($game, $mark->Id);

                $fresh = $game->getCardObjectFromDb($hattie->Id);
                Assert::false($this->actionOf($fresh)->isAvailableToPlayer(1, $game), 'used');
            },

            'Nightfall refreshes Used' => function () {
                [$game, $hattie, $mark] = $this->wantedSetup();
                $this->actionOf($hattie)->resolveConfirm($game, $mark->Id);

                $game->globals->set(Game::SHOOTOUT_ACTIVE, 0);
                $game->world->buildWorld();
                $game->world->queueEvent(EventFactory::createNightfallRefreshEvent(1));
                $game->world->runEvents(true);

                $refreshed = $game->getCardObjectFromDb($hattie->Id);
                Assert::instanceOf(_24076::class, $refreshed, 'refreshed');
                Assert::false($this->actionOf($refreshed)->Used, 'Used cleared');
            },

            'SHOOTOUT_24076 state id is unique' => function () {
                Assert::same(4024076, States::SHOOTOUT_24076, 'target id');
                Assert::true(States::SHOOTOUT_24076 !== States::SHOOTOUT_PLAYS, 'not hub');
                Assert::true(States::SHOOTOUT_24076 !== States::SHOOTOUT_24071, 'not Nabbe');
                Assert::true(States::SHOOTOUT_24076 !== States::SHOOTOUT_24094, 'not Rattler');
            },

            'actShootoutPlayChosen enters shootout24076' => function () {
                [$game, $hattie] = $this->wantedSetup();
                $action = $this->actionOf($hattie);

                $game->actShootoutPlayChosen($action->Id);

                Assert::same(['24076'], $game->gamestate->transitions, 'transition');
                Assert::same($action->Id, (string) $game->globals->get(Game::CHOSEN_ACTION, ''), 'chosen');
            },

            'argShootoutPlays lists Hattie Action' => function () {
                [$game, $hattie] = $this->wantedSetup();

                $args = $game->argShootoutPlays();
                Assert::same(1, count($args['actions'] ?? []), 'one action');
                Assert::same($hattie->Id, (int) $args['actions'][0]['sourceId'], 'source');
            },
        ];
    }
}
