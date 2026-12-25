<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Dt2;

use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\dt2\_24071;
use Bga\Games\doomtown\cards\dt2\actions\Action_24071;

/**
 * "Thunder Boy" Nabbe (_24071) — Shootout Repeat: wanted dude in opposing posse → bullets equal
 * to influence + stud until end of shootout, once per shootout (Repeat mechanic).
 */
class _24071_Test extends TestCase
{
    public function name(): string
    {
        return '_24071 "Thunder Boy" Nabbe';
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
        $game->globals->set(Game::SHOOTOUT_REPEAT_SPENT, '[]');

        return $game;
    }

    private function putNabbe(FrameworkActionsGame $game, int $playerId, string $location): _24071
    {
        $dude = $game->createCardInLocation('24071', $location, $playerId, $playerId);
        Assert::instanceOf(_24071::class, $dude, 'nabbe');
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

    private function actionOf(_24071 $dude): Action_24071
    {
        foreach ($dude->getActions() as $action) {
            if ($action instanceof Action_24071) {
                return $action;
            }
        }
        Assert::true(false, 'Action_24071 missing');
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

    /** Nabbe in own posse vs one wanted opposing dude (the happy-path setup). */
    private function wantedSetup(): array
    {
        $game = $this->shootoutGame();
        $nabbe = $this->putNabbe($game, 1, Game::LOCATION_TOWN_SQUARE);
        $mark = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24078');
        $game->setBountyOnDude($mark, 1);
        $this->setupShootout($game, $nabbe, $mark);

        return [$game, $nabbe];
    }

    public function tests(): array
    {
        return [
            'Action is a Shootout Repeat, once per shootout (not once per turn)' => function () {
                $game = $this->game();
                $nabbe = $this->putNabbe($game, 1, Game::LOCATION_TOWN_SQUARE);
                $action = $this->actionOf($nabbe);

                Assert::true($action->isShootoutAction(), 'shootout play');
                Assert::true($action->isRepeat(), 'Repeat');
                Assert::true($action->isOncePerShootout(), 'once per shootout');
            },

            'Available with a wanted dude in the opposing posse' => function () {
                [$game, $nabbe] = $this->wantedSetup();
                Assert::true($this->actionOf($nabbe)->isAvailableToPlayer(1, $game), 'available');
            },

            'Unavailable when no opposing dude is wanted' => function () {
                $game = $this->shootoutGame();
                $nabbe = $this->putNabbe($game, 1, Game::LOCATION_TOWN_SQUARE);
                $mark = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24078');
                $this->setupShootout($game, $nabbe, $mark);

                Assert::false($this->actionOf($nabbe)->isAvailableToPlayer(1, $game), 'no wanted');
            },

            'Wanted dude in own posse does not count' => function () {
                $game = $this->shootoutGame();
                $nabbe = $this->putNabbe($game, 1, Game::LOCATION_TOWN_SQUARE);
                $ownWanted = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE, '24078');
                $game->setBountyOnDude($ownWanted, 1);
                $mark = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24079');
                $this->setupShootout($game, $nabbe, $mark);
                $game->globals->set(Game::SHOOTOUT_LEADER_POSSE, json_encode([$nabbe->Id, $ownWanted->Id]));

                Assert::false($this->actionOf($nabbe)->isAvailableToPlayer(1, $game), 'own wanted ignored');
            },

            'Unavailable when Nabbe is not in the posse' => function () {
                [$game, $nabbe] = $this->wantedSetup();
                $game->globals->set(Game::SHOOTOUT_LEADER_POSSE, '[]');

                Assert::false($this->actionOf($nabbe)->isAvailableToPlayer(1, $game), 'not in posse');
            },

            'Resolve: bullets equal to influence, becomes stud, Used for hover' => function () {
                [$game, $nabbe] = $this->wantedSetup();
                $action = $this->actionOf($nabbe);

                Assert::same('Draw', $game->getEffectiveBulletType($nabbe), 'printed Draw');
                $before = (int) $nabbe->ModifiedBullets;

                $action->resolveConfirm($game);

                $fresh = $game->getCardObjectFromDb($nabbe->Id);
                Assert::instanceOf(_24071::class, $fresh, 'fresh');
                Assert::same(1, $fresh->ShootoutBullets, 'bullet bonus = influence (1)');
                Assert::same($before + 1, (int) $fresh->ModifiedBullets, 'ModifiedBullets +1');
                Assert::true($game->isDudeStudUntilShootoutEnd($nabbe->Id), 'stud flag');
                Assert::same('Stud', $game->getEffectiveBulletType($fresh), 'effective Stud');

                $freshAction = $this->actionOf($fresh);
                Assert::true($freshAction->Used, 'Used set for hover');

                $bulletNotifs = array_values(array_filter(
                    $game->notify->messages,
                    static fn(array $m): bool => ($m['type'] ?? '') === 'dudeBulletsChanged'
                ));
                Assert::count(1, $bulletNotifs, 'dudeBulletsChanged emitted');
                // Hub notify carries the new ModifiedBullets total, not the +influence delta.
                Assert::same(
                    $fresh->ModifiedBullets,
                    (int) ($bulletNotifs[0]['args']['bullets'] ?? 0),
                    'notif bullets total'
                );
                Assert::same(
                    $fresh->ModifiedBullets,
                    (int) ($bulletNotifs[0]['args']['dude']['modifiedBullets'] ?? -1),
                    'notif dude props carry new bullets'
                );
            },

            'Second use in the same shootout is blocked' => function () {
                [$game, $nabbe] = $this->wantedSetup();
                $this->actionOf($nabbe)->resolveConfirm($game);

                $fresh = $game->getCardObjectFromDb($nabbe->Id);
                Assert::false($this->actionOf($fresh)->isAvailableToPlayer(1, $game), 'once per shootout');
                Assert::true($game->isShootoutRepeatSpent($nabbe->Id . '_Action_24071'), 'spend recorded');
            },

            'Repeat ignores the turn Used flag (used earlier in the turn, new shootout)' => function () {
                [$game, $nabbe] = $this->wantedSetup();
                $action = $this->actionOf($nabbe);
                // Simulate an earlier use this turn that is not a shootout spend.
                $action->Used = true;

                Assert::true($action->isAvailableToPlayer(1, $game), 'Repeat not blocked by Used');
            },

            'Shootout end resets the spend and the hover strikethrough' => function () {
                [$game, $nabbe] = $this->wantedSetup();
                $this->actionOf($nabbe)->resolveConfirm($game);

                $game->notify->messages = [];
                $game->clearShootoutState();

                Assert::false(
                    $game->isShootoutRepeatSpent($nabbe->Id . '_Action_24071'),
                    'spend cleared'
                );
                $after = $game->getCardObjectFromDb($nabbe->Id);
                Assert::false($this->actionOf($after)->Used, 'Used reset');

                $usedNotifs = array_values(array_filter(
                    $game->notify->messages,
                    static fn(array $m): bool => ($m['type'] ?? '') === 'actionUsed'
                ));
                Assert::count(1, $usedNotifs, 'actionUsed(false) emitted');
                Assert::false((bool) ($usedNotifs[0]['args']['used'] ?? true), 'used false');
            },

            'Stud and bullet bonus end at shootout end' => function () {
                [$game, $nabbe] = $this->wantedSetup();
                $this->actionOf($nabbe)->resolveConfirm($game);

                $game->clearShootoutState();

                $after = $game->getCardObjectFromDb($nabbe->Id);
                Assert::same(0, $after->ShootoutBullets, 'bullet bonus cleared');
                Assert::false($game->isDudeStudUntilShootoutEnd($nabbe->Id), 'stud cleared');
                Assert::same('Draw', $game->getEffectiveBulletType($after), 'back to Draw');
            },

            'Available again in the next shootout after the spend clears' => function () {
                [$game, $nabbe] = $this->wantedSetup();
                $markId = (int) json_decode((string) $game->globals->get(Game::SHOOTOUT_MARK_POSSE, '[]'), true)[0];
                $this->actionOf($nabbe)->resolveConfirm($game);
                $game->clearShootoutState();

                // Next shootout with the same wanted opposing dude.
                $game->globals->set(Game::SHOOTOUT_ACTIVE, 1);
                $game->globals->set(Game::SHOOTOUT_LEADER_PLAYER_ID, 1);
                $game->globals->set(Game::SHOOTOUT_MARK_PLAYER_ID, 2);
                $game->globals->set(Game::SHOOTOUT_LEADER_POSSE, json_encode([$nabbe->Id]));
                $game->globals->set(Game::SHOOTOUT_MARK_POSSE, json_encode([$markId]));
                $nabbe2 = $game->getCardObjectFromDb($nabbe->Id);

                Assert::true($this->actionOf($nabbe2)->isAvailableToPlayer(1, $game), 'next shootout');
            },

            'Unlimited Repeat (not once per shootout) never records a spend' => function () {
                [$game, $nabbe] = $this->wantedSetup();
                $unlimited = new class extends Action_24071 {
                    public function isOncePerShootout(): bool
                    {
                        return false;
                    }
                };

                $unlimited->markResolvedAbilityUsed($game);

                Assert::same('[]', (string) $game->globals->get(Game::SHOOTOUT_REPEAT_SPENT, '[]'), 'no spend list');
                Assert::false($unlimited->Used, 'stays available (no hover strike)');
            },

            'actShootoutPlayChosen enters shootout24071' => function () {
                [$game, $nabbe] = $this->wantedSetup();
                $action = $this->actionOf($nabbe);

                $game->actShootoutPlayChosen($action->Id);

                Assert::same(['24071'], $game->gamestate->transitions, 'transition');
                Assert::same($action->Id, (string) $game->globals->get(Game::CHOSEN_ACTION, ''), 'chosen');
            },

            'argShootoutPlays lists Nabbe Action' => function () {
                [$game, $nabbe] = $this->wantedSetup();

                $args = $game->argShootoutPlays();
                Assert::same(1, count($args['actions'] ?? []), 'one action');
                Assert::same($nabbe->Id, (int) $args['actions'][0]['sourceId'], 'source');
            },

            'SHOOTOUT_24071 state id is unique' => function () {
                Assert::same(4024071, States::SHOOTOUT_24071, 'target id');
                Assert::true(States::SHOOTOUT_24071 !== States::SHOOTOUT_PLAYS, 'not hub');
                Assert::true(States::SHOOTOUT_24071 !== States::SHOOTOUT_24094, 'not Rattler');
                Assert::true(States::SHOOTOUT_24071 !== States::SHOOTOUT_24086, 'not Dave');
            },
        ];
    }
}
