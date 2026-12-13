<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Dt2;

use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\dt2\_24042;

/**
 * The Brute (_24042) — ace as a casualty reduces remaining casualties by 2.
 */
class _24042_Test extends TestCase
{
    public function name(): string
    {
        return '_24042 The Brute';
    }

    private function highNoonGame(): FrameworkActionsGame
    {
        $game = new FrameworkActionsGame();
        $game->seedPlayers([
            1 => ['player_name' => 'Alice', 'player_color' => 'aa0000'],
            2 => ['player_name' => 'Bob', 'player_color' => '0000aa'],
        ]);
        $game->globals->set(Game::DEALER, 1);
        $game->globals->set(Game::PHASE, Game::PHASE_HIGH_NOON);
        $game->globals->set(Game::PASS_COUNT, 0);
        $game->clearShootoutState();
        $game->activePlayerId = 1;
        $game->currentPlayerId = 1;
        $game->gamestate->transitions = [];
        $game->notify->messages = [];

        return $game;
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
        $dude->Bounty = 0;
        $game->updateCardObjectInDb($dude);
        $game->world->addCardToWorld($dude);

        return $dude;
    }

    private function beginShootout(FrameworkActionsGame $game): array
    {
        $leader = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE, '24070');
        $mark = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24037');
        $game->globals->set(Game::CALL_OUT_LEADER_ID, $leader->Id);
        $game->globals->set(Game::CALL_OUT_MARK_ID, $mark->Id);
        $game->stShootoutBegin();
        $game->gamestate->transitions = [];
        $game->notify->messages = [];

        return [$leader, $mark];
    }

    /** Mark side owes $count casualties and Bob (player 2) is active. */
    private function startMarkCasualties(FrameworkActionsGame $game, int $count): void
    {
        $game->globals->set(Game::SHOOTOUT_ACTIVE_SIDE, 'mark');
        $game->globals->set(Game::SHOOTOUT_CASUALTIES_REMAINING, $count);
        $game->globals->set(Game::SHOOTOUT_MARK_CASUALTIES, $count);
        $game->globals->set(Game::SHOOTOUT_LEADER_CASUALTIES, 0);
        $game->globals->set(Game::SHOOTOUT_ROUND_LOSER_ID, 2);
        $game->globals->set(Game::SHOOTOUT_ROUND_WINNER_ID, 1);
        $game->activePlayerId = 2;
        $game->currentPlayerId = 2;
        $game->gamestate->transitions = [];
        $game->notify->messages = [];
    }

    public function tests(): array
    {
        return [
            'constructor: Abomination + ace remaining reduction of 2' => function () {
                $brute = new _24042();
                Assert::true($brute->hasKeyword('Abomination'), 'Abomination');
                Assert::same(2, $brute->getCasualtyAceRemainingReduction(), 'bonus');
                Assert::same(0, (new \Bga\Games\doomtown\cards\dt2\_24070())->getCasualtyAceRemainingReduction(), 'plain 0');
            },

            'lone Brute vs 4 casualties: ace clears all and logs reduction' => function () {
                $game = $this->highNoonGame();
                [$leader, $mark] = $this->beginShootout($game);
                unset($leader, $mark);
                $brute = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24042');
                $game->globals->set(Game::SHOOTOUT_MARK_POSSE, json_encode([$brute->Id]));
                $this->startMarkCasualties($game, 4);

                Assert::same(['ace'], $game->argShootoutCasualties()['casualtyModes'][$brute->Id], 'modes');
                Assert::throws(
                    fn () => $game->actShootoutCasualtyDiscard($brute->Id),
                    'as many casualties as you can',
                    'discard would leave 3 uncovered'
                );

                $game->actShootoutCasualtyAce($brute->Id);
                Assert::same([], $game->getPosseIds(Game::SHOOTOUT_MARK_POSSE), 'aced out');
                Assert::same(0, (int) $game->globals->get(Game::SHOOTOUT_CASUALTIES_REMAINING, 0), 'cleared');
                $msgs = $game->notifsOfType('message');
                Assert::true(count($msgs) >= 1, 'ability message');
                Assert::same(2, $msgs[0]['args']['amount'] ?? null, 'reduced by 2');
                Assert::same($brute->getInjectCode(), $msgs[0]['args']['card_inject_code'] ?? null, 'inject');
            },

            'lone Brute vs 3 casualties: ace clears all (bonus eats leftover 1)' => function () {
                $game = $this->highNoonGame();
                [$leader, $mark] = $this->beginShootout($game);
                unset($leader, $mark);
                $brute = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24042');
                $game->globals->set(Game::SHOOTOUT_MARK_POSSE, json_encode([$brute->Id]));
                $this->startMarkCasualties($game, 3);

                Assert::same(['ace'], $game->argShootoutCasualties()['casualtyModes'][$brute->Id], 'must ace');
                $game->actShootoutCasualtyAce($brute->Id);
                Assert::same(0, (int) $game->globals->get(Game::SHOOTOUT_CASUALTIES_REMAINING, 0), 'cleared');
                $msgs = $game->notifsOfType('message');
                Assert::same(1, $msgs[0]['args']['amount'] ?? null, 'reduced leftover 1');
            },

            'lone Brute vs 2 casualties: ace clears; no leftover to reduce' => function () {
                $game = $this->highNoonGame();
                [$leader, $mark] = $this->beginShootout($game);
                unset($leader, $mark);
                $brute = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24042');
                $game->globals->set(Game::SHOOTOUT_MARK_POSSE, json_encode([$brute->Id]));
                $this->startMarkCasualties($game, 2);

                $game->actShootoutCasualtyAce($brute->Id);
                Assert::same(0, (int) $game->globals->get(Game::SHOOTOUT_CASUALTIES_REMAINING, 0), 'cleared');
                Assert::same([], $game->notifsOfType('message'), 'no leftover reduce notify');
            },

            'lone Brute vs 1 casualty: ace is excess; discard only' => function () {
                $game = $this->highNoonGame();
                [$leader, $mark] = $this->beginShootout($game);
                unset($leader, $mark);
                $brute = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24042');
                $game->globals->set(Game::SHOOTOUT_MARK_POSSE, json_encode([$brute->Id]));
                $this->startMarkCasualties($game, 1);

                Assert::same(['discard'], $game->argShootoutCasualties()['casualtyModes'][$brute->Id], 'modes');
                Assert::throws(
                    fn () => $game->actShootoutCasualtyAce($brute->Id),
                    'excess',
                    'base ace still 2'
                );
                $game->actShootoutCasualtyDiscard($brute->Id);
                Assert::same([], $game->getPosseIds(Game::SHOOTOUT_MARK_POSSE), 'discarded');
                Assert::same([], $game->notifsOfType('message'), 'discard does not trigger bonus');
            },

            'acing a non-Brute dude does not reduce remaining by bonus' => function () {
                $game = $this->highNoonGame();
                [$leader, $mark] = $this->beginShootout($game);
                unset($leader);
                // Second dude keeps remaining visible (empty posse would clear shortfall).
                $second = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24017');
                $game->globals->set(Game::SHOOTOUT_MARK_POSSE, json_encode([$mark->Id, $second->Id]));
                $this->startMarkCasualties($game, 4);
                $game->actShootoutCasualtyAce($mark->Id);
                Assert::same(2, (int) $game->globals->get(Game::SHOOTOUT_CASUALTIES_REMAINING, 0), 'no bonus');
                Assert::same([], $game->notifsOfType('message'), 'no Brute message');
            },

            'maxCasualtyCoverage: Brute ace option covers up to 4 (bonus may partial-fill)' => function () {
                $game = $this->highNoonGame();
                $brute = ['id' => 1, 'harrowed' => false, 'sidekicks' => 0, 'aceBonus' => 2];
                $plain = ['id' => 2, 'harrowed' => false, 'sidekicks' => 0];

                Assert::same(4, $game->maxCasualtyCoverage([$brute], 5), 'brute alone');
                Assert::same(3, $game->maxCasualtyCoverage([$brute], 3), 'bonus partial-fills to limit');
                Assert::same(2, $game->maxCasualtyCoverage([$brute], 2), 'exact base+leftover0');
                Assert::same(1, $game->maxCasualtyCoverage([$brute], 1), 'cannot ace for 1');
                Assert::same(5, $game->maxCasualtyCoverage([$brute, $plain], 5), 'brute + discard other');
                Assert::same(2, $game->maxCasualtyCoverage([$plain], 5), 'plain unchanged');
            },
        ];
    }
}
