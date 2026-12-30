<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Dt2;

use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\PokerHand;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\dt2\_24085;
use Bga\Games\doomtown\cards\dt2\actions\Action_24085;

/**
 * Baker Andrews (_24085) Resolution — bounty for +1 hand rank on a cheatin' hand.
 */
class _24085_Test extends TestCase
{
    public function name(): string
    {
        return '_24085 Baker Andrews';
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
        $game->globals->set(Game::SHOOTOUT_ACTIVE, 1);
        $game->globals->set(Game::SHOOTOUT_LEADER_PLAYER_ID, 1);
        $game->globals->set(Game::SHOOTOUT_MARK_PLAYER_ID, 2);
        // WHY: empty-posse end is real; a shootout fixture needs both sides occupied.
        $markDude = $game->createCardInLocation('24071', $game->getPlayerBootHillName(2), 2, 2);
        $game->globals->set(Game::SHOOTOUT_MARK_POSSE, json_encode([$markDude->Id]));
        $game->globals->set(Game::SHOOTOUT_RESOLUTION_PASS_COUNT, 0);
        $game->globals->set(Game::SHOOTOUT_HAND_RANK_DELTAS, '{}');
        $game->globals->set(Game::SHOOTOUT_HAND_RANK_MODIFIED, '[]');
        $game->activePlayerId = 1;
        $game->currentPlayerId = 1;
        $game->gamestate->transitions = [];
        $game->notify->messages = [];
        $game->players[1]['player_stash'] = 5;
        $game->players[2]['player_stash'] = 5;

        return $game;
    }

    private function putBaker(
        FrameworkActionsGame $game,
        int $playerId,
        string $location
    ): _24085 {
        $dude = $game->createCardInLocation('24085', $location, $playerId, $playerId);
        Assert::instanceOf(_24085::class, $dude, 'baker');
        $dude->Booted = false;
        $dude->Bounty = 0;
        $game->updateCardObjectInDb($dude);
        $game->world->addCardToWorld($dude);

        return $dude;
    }

    private function actionOf(_24085 $dude): Action_24085
    {
        foreach ($dude->getActions() as $action) {
            if ($action instanceof Action_24085) {
                return $action;
            }
        }
        Assert::true(false, 'Action_24085 missing');
        throw new \RuntimeException('unreachable');
    }

    /**
     * @param list<array{0:string,1:int}> $faces
     */
    private function seedGamblingHand(
        FrameworkActionsGame $game,
        int $playerId,
        array $faces
    ): void {
        $loc = $game->getPlayerGamblingHandName($playerId);
        $i = 1;
        foreach ($faces as [$suit, $rank]) {
            $card = $game->createCardInLocation('24095', $loc, $playerId, $playerId);
            $card->Suit = $suit;
            $card->Rank = $rank;
            $game->updateCardObjectInDb($card);
            $game->moveCard($card->Id, $loc, $i++, $card);
        }
    }

    /** Cheatin' four of a kind: duplicate 6♣. */
    private function seedCheatinHand(FrameworkActionsGame $game, int $playerId): void
    {
        $this->seedGamblingHand($game, $playerId, [
            ['Clubs', 6], ['Clubs', 6], ['Hearts', 6], ['Diams', 6], ['Hearts', 12],
        ]);
    }

    private function seedLegalPair(FrameworkActionsGame $game, int $playerId): void
    {
        $this->seedGamblingHand($game, $playerId, [
            ['Clubs', 6], ['Spades', 6], ['Hearts', 2], ['Diams', 3], ['Clubs', 4],
        ]);
    }

    public function tests(): array
    {
        return [
            'Resolution Action excluded from Noon Actin' => function () {
                $game = $this->game();
                $baker = $this->putBaker($game, 1, Game::LOCATION_TOWN_SQUARE);
                $game->globals->set(Game::SHOOTOUT_LEADER_POSSE, json_encode([$baker->Id]));
                $this->seedCheatinHand($game, 1);

                Assert::true(
                    $this->actionOf($baker)->isAvailableToPlayer(1, $game),
                    'available as Resolution'
                );
                Assert::same([], $game->getAvailableNoonActionsForPlayer(1), 'not Noon');
                Assert::same(1, count($game->getAvailableResolutionActionsForPlayer(1)), 'one Resolution');
            },

            'Unavailable when not in posse' => function () {
                $game = $this->game();
                $baker = $this->putBaker($game, 1, Game::LOCATION_TOWN_SQUARE);
                $game->globals->set(Game::SHOOTOUT_LEADER_POSSE, '[]');
                $this->seedCheatinHand($game, 1);

                Assert::false(
                    $this->actionOf($baker)->isAvailableToPlayer(1, $game),
                    'not in posse'
                );
            },

            'Unavailable when hand is not cheatin\'' => function () {
                $game = $this->game();
                $baker = $this->putBaker($game, 1, Game::LOCATION_TOWN_SQUARE);
                $game->globals->set(Game::SHOOTOUT_LEADER_POSSE, json_encode([$baker->Id]));
                $this->seedLegalPair($game, 1);

                Assert::false(
                    $this->actionOf($baker)->isAvailableToPlayer(1, $game),
                    'legal hand'
                );
            },

            'SHOOTOUT_RESOLUTION_24085 state id is unique' => function () {
                Assert::same(4024085, States::SHOOTOUT_RESOLUTION_24085, 'target id');
                Assert::true(
                    States::SHOOTOUT_RESOLUTION_24085 !== States::HIGH_NOON_24078,
                    'not Allie'
                );
                Assert::true(
                    States::SHOOTOUT_RESOLUTION_24085 !== States::SHOOTOUT_RESOLUTION,
                    'not hub'
                );
            },

            'actShootoutResolutionChosen enters shootoutResolution24085' => function () {
                $game = $this->game();
                $baker = $this->putBaker($game, 1, Game::LOCATION_TOWN_SQUARE);
                $game->globals->set(Game::SHOOTOUT_LEADER_POSSE, json_encode([$baker->Id]));
                $this->seedCheatinHand($game, 1);
                $action = $this->actionOf($baker);

                $game->actShootoutResolutionChosen($action->Id);

                Assert::same(['24085'], $game->gamestate->transitions, 'transition');
                Assert::same($action->Id, (string) $game->globals->get(Game::CHOSEN_ACTION, ''), 'chosen');
            },

            'argShootoutResolution lists Baker Action' => function () {
                $game = $this->game();
                $baker = $this->putBaker($game, 1, Game::LOCATION_TOWN_SQUARE);
                $game->globals->set(Game::SHOOTOUT_LEADER_POSSE, json_encode([$baker->Id]));
                $this->seedCheatinHand($game, 1);

                $args = $game->argShootoutResolution();
                Assert::same(1, count($args['actions'] ?? []), 'one action');
                Assert::same($baker->Id, (int) $args['actions'][0]['sourceId'], 'source');
            },

            'resolve adds bounty and raises hand rank' => function () {
                $game = $this->game();
                $baker = $this->putBaker($game, 1, Game::LOCATION_TOWN_SQUARE);
                $game->globals->set(Game::SHOOTOUT_LEADER_POSSE, json_encode([$baker->Id]));
                $this->seedCheatinHand($game, 1);
                $before = $game->evaluateGamblingHand(1);
                Assert::true($before !== null && $before->isCheatin(), 'cheatin\' setup');
                $baseRank = $before->handRank;

                $this->actionOf($baker)->resolveResolution($game);

                $baker = $game->getCardObjectFromDb($baker->Id);
                Assert::instanceOf(_24085::class, $baker, 'baker');
                Assert::same(1, $baker->Bounty, 'bounty');
                Assert::true($this->actionOf($baker)->Used, 'used');
                Assert::same(1, $game->getShootoutHandRankDelta(1), 'delta');
                Assert::true($game->isShootoutHandRankModified(1), 'modified flag');
                Assert::same(
                    min(11, $baseRank + 1),
                    $game->evaluateGamblingHandWithMods(1)?->handRank,
                    'raised rank'
                );
                Assert::same(['next'], $game->gamestate->transitions, 'advance resolution');
                Assert::same(
                    0,
                    (int) $game->globals->get(Game::SHOOTOUT_RESOLUTION_PASS_COUNT, -1),
                    'pass streak cleared'
                );

                $bountyNotifs = $game->notifsOfType('dudeBountyChanged');
                Assert::count(1, $bountyNotifs, 'bounty notify');
                $rankNotifs = $game->notifsOfType('shootoutHandRankChanged');
                Assert::count(1, $rankNotifs, 'rank notify');
                Assert::same($baseRank, $rankNotifs[0]['args']['oldHandRank'], 'old rank in notify');
                Assert::same(min(11, $baseRank + 1), $rankNotifs[0]['args']['handRank'], 'new rank in notify');
                Assert::true(
                    str_contains($rankNotifs[0]['message'], '${old_hand_rank} → ${hand_rank}'),
                    'rank change log shows old → new hand rank'
                );
            },

            'compare uses raised modified rank for casualties' => function () {
                $game = $this->game();
                $baker = $this->putBaker($game, 1, Game::LOCATION_TOWN_SQUARE);
                $game->globals->set(Game::SHOOTOUT_LEADER_POSSE, json_encode([$baker->Id]));
                // Leader: cheatin' quads (8). Mark: flush (6). Raise leader to 9.
                $this->seedCheatinHand($game, 1);
                $this->seedGamblingHand($game, 2, [
                    ['Spades', 1], ['Spades', 5], ['Spades', 7], ['Spades', 8], ['Spades', 10],
                ]);
                $game->raiseShootoutHandRank(1, 1);

                $game->gamestate->transitions = [];
                $game->notify->messages = [];
                $game->stShootoutCompare();

                Assert::same(1, (int) $game->globals->get(Game::SHOOTOUT_ROUND_WINNER_ID, 0), 'leader wins');
                Assert::same(2, (int) $game->globals->get(Game::SHOOTOUT_ROUND_LOSER_ID, 0), 'mark loses');
                // Raised quads (9) vs flush (6) → mark takes 3.
                Assert::same(0, (int) $game->globals->get(Game::SHOOTOUT_LEADER_CASUALTIES, 0), 'leader 0');
                Assert::same(3, (int) $game->globals->get(Game::SHOOTOUT_MARK_CASUALTIES, 0), 'mark 3');
            },

            'Reject resolve when hand is not cheatin\'' => function () {
                $game = $this->game();
                $baker = $this->putBaker($game, 1, Game::LOCATION_TOWN_SQUARE);
                $game->globals->set(Game::SHOOTOUT_LEADER_POSSE, json_encode([$baker->Id]));
                $this->seedLegalPair($game, 1);
                $thrown = false;
                try {
                    $this->actionOf($baker)->resolveResolution($game);
                } catch (\Throwable $e) {
                    $thrown = true;
                }
                Assert::true($thrown, 'rejected');
                $baker = $game->getCardObjectFromDb($baker->Id);
                Assert::same(0, $baker->Bounty, 'no bounty');
            },

            'getPropertyArray exposes actions for hover' => function () {
                $game = $this->game();
                $baker = $this->putBaker($game, 1, Game::LOCATION_TOWN_SQUARE);
                $props = $baker->getPropertyArray($game);
                Assert::true(isset($props['actions']), 'actions key');
                Assert::same(1, (int) ($props['numberofActions'] ?? 0), 'count');
            },

            'rankLabelFor matches instance rankLabel' => function () {
                Assert::same(
                    PokerHand::rankLabelFor(PokerHand::RANK_FOUR_OF_A_KIND),
                    PokerHand::fromFaces([
                        ['suit' => 'Clubs', 'rank' => 6],
                        ['suit' => 'Spades', 'rank' => 6],
                        ['suit' => 'Hearts', 'rank' => 6],
                        ['suit' => 'Diams', 'rank' => 6],
                        ['suit' => 'Hearts', 'rank' => 12],
                    ])->rankLabel(),
                    'label'
                );
            },
        ];
    }
}
