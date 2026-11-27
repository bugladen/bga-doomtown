<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Framework;

use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Dude;

/**
 * DT2e shootout round: shooters, GamblingHand draw, compare, casualties, flee.
 */
class ShootoutRound_Test extends TestCase
{
    public function name(): string
    {
        return 'Shootout round resolution';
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
        string $code = '24070'
    ): Dude {
        $dude = $game->createCardInLocation($code, $location, $playerId, $playerId);
        Assert::true($dude instanceof Dude, 'dude seeded');
        $dude->Booted = false;
        $dude->Bounty = 0;
        $game->updateCardObjectInDb($dude);

        return $dude;
    }

    /**
     * Seed a short draw deck so GamblingHand draws succeed.
     *
     * @param list<string> $codes
     */
    private function seedDeck(FrameworkActionsGame $game, int $playerId, array $codes): void
    {
        $deck = $game->getPlayerDeckName($playerId);
        $order = 1;
        foreach ($codes as $code) {
            $card = $game->createCardInLocation($code, $deck, $playerId, $playerId);
            $game->moveCard($card->Id, $deck, $order++, $card);
        }
    }

    private function beginShootout(FrameworkActionsGame $game): array
    {
        $leader = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE, '24070'); // Draw 2
        $mark = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24037'); // Stud 2
        $game->globals->set(Game::CALL_OUT_LEADER_ID, $leader->Id);
        $game->globals->set(Game::CALL_OUT_MARK_ID, $mark->Id);
        $game->stShootoutBegin();
        $game->gamestate->transitions = [];
        $game->notify->messages = [];

        return [$leader, $mark];
    }

    public function tests(): array
    {
        return [
            'stud/draw bonuses: shooter full bullets, backups +1 type' => function () {
                $game = $this->highNoonGame();
                $shooter = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE, '24037'); // 2 Stud
                $backupDraw = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE, '24070'); // 2 Draw
                $backupStud = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE, '24017'); // Stud

                $bonuses = $game->calculatePosseBulletBonuses(
                    [$shooter->Id, $backupDraw->Id, $backupStud->Id],
                    $shooter->Id
                );
                Assert::same(3, $bonuses['stud'], '2 stud shooter + 1 backup stud');
                Assert::same(1, $bonuses['draw'], '1 backup draw');
            },

            'sequential Shootout passes enter choose-shooter' => function () {
                $game = $this->highNoonGame();
                [$leader, $mark] = $this->beginShootout($game);
                unset($leader, $mark);
                $game->activePlayerId = 1;
                $game->currentPlayerId = 1;
                $game->globals->set(Game::SHOOTOUT_PASS_COUNT, 0);

                $game->actShootoutPass();
                Assert::same(['next'], $game->gamestate->transitions, 'first pass');
                $game->gamestate->transitions = [];
                $game->activePlayerId = 2;
                $game->currentPlayerId = 2;
                $game->actShootoutPass();
                Assert::same(['done'], $game->gamestate->transitions, 'to choose shooter');
                Assert::same(
                    'leader',
                    (string) $game->globals->get(Game::SHOOTOUT_CHOOSING_SHOOTER_SIDE, ''),
                    'dealer/leader chooses first'
                );
            },

            'choose both shooters then draw into GamblingHand' => function () {
                $game = $this->highNoonGame();
                [$leader, $mark] = $this->beginShootout($game);
                $this->seedDeck($game, 1, ['24095', '24096', '24097', '24070', '24071', '24072', '24073']);
                $this->seedDeck($game, 2, ['24074', '24075', '24076', '24077', '24078', '24079', '24085']);

                $game->beginChooseShooters();
                $game->activePlayerId = 1;
                $game->currentPlayerId = 1;
                $game->gamestate->transitions = [];
                $game->actChooseShooter($leader->Id);
                Assert::same(['next'], $game->gamestate->transitions, 'mark next');
                Assert::same($leader->Id, (int) $game->globals->get(Game::SHOOTOUT_LEADER_SHOOTER_ID, 0), 'leader shooter');

                $game->gamestate->transitions = [];
                $game->activePlayerId = 2;
                $game->currentPlayerId = 2;
                $game->actChooseShooter($mark->Id);
                Assert::same(['draw'], $game->gamestate->transitions, 'to draw');
                Assert::same($mark->Id, (int) $game->globals->get(Game::SHOOTOUT_MARK_SHOOTER_ID, 0), 'mark shooter');

                // Leader is Draw 2 solo → stud 0, draw 2. Mark is Stud 2 solo → stud 2, draw 0.
                Assert::same(0, (int) $game->globals->get(Game::SHOOTOUT_LEADER_STUD_BONUS, 0), 'leader stud');
                Assert::same(2, (int) $game->globals->get(Game::SHOOTOUT_LEADER_DRAW_BONUS, 0), 'leader draw');
                Assert::same(2, (int) $game->globals->get(Game::SHOOTOUT_MARK_STUD_BONUS, 0), 'mark stud');
                Assert::same(0, (int) $game->globals->get(Game::SHOOTOUT_MARK_DRAW_BONUS, 0), 'mark draw');

                $game->gamestate->transitions = [];
                $game->stShootoutDraw();
                Assert::same([''], $game->gamestate->transitions, 'to prepare');
                Assert::same(
                    5,
                    count($game->cards->getCardsInLocation($game->getPlayerGamblingHandName(1))),
                    'leader 5 cards (0 stud)'
                );
                Assert::same(
                    7,
                    count($game->cards->getCardsInLocation($game->getPlayerGamblingHandName(2))),
                    'mark 5+2 stud'
                );
                Assert::count(2, $game->notifsOfType('gamblingHand'), 'private hands');
            },

            'confirm hand keeps five in GamblingHand' => function () {
                $game = $this->highNoonGame();
                [$leader, $mark] = $this->beginShootout($game);
                unset($leader, $mark);
                $this->seedDeck($game, 1, ['24095', '24096', '24097', '24070', '24071']);
                $game->globals->set(Game::SHOOTOUT_LEADER_STUD_BONUS, 0);
                $game->globals->set(Game::SHOOTOUT_LEADER_DRAW_BONUS, 0);
                $game->globals->set(Game::SHOOTOUT_MARK_STUD_BONUS, 0);
                $game->globals->set(Game::SHOOTOUT_MARK_DRAW_BONUS, 0);
                $game->discardGamblingHand(1);
                $game->drawGamblingHand(1, 5);
                $ids = [];
                foreach ($game->cards->getCardsInLocation($game->getPlayerGamblingHandName(1)) as $row) {
                    $ids[] = (int) $row['id'];
                }
                $game->currentPlayerId = 1;
                $game->gamestate->transitions = [];
                $game->actConfirmShootoutHand(implode(',', $ids));
                Assert::same(
                    5,
                    count($game->cards->getCardsInLocation($game->getPlayerGamblingHandName(1))),
                    'still 5'
                );
                Assert::true($game->gamestate->nonMultiactive !== [], 'released multi');
            },

            'draw bonus discards then redraws; private notif carries discarded+drawn' => function () {
                $game = $this->highNoonGame();
                [$leader, $mark] = $this->beginShootout($game);
                unset($leader, $mark);
                // Hand of 5 + 2 more in deck for the redraw.
                $this->seedDeck($game, 1, [
                    '24095', '24096', '24097', '24070', '24071',
                    '24078', '24085',
                ]);
                $game->globals->set(Game::SHOOTOUT_LEADER_STUD_BONUS, 0);
                $game->globals->set(Game::SHOOTOUT_LEADER_DRAW_BONUS, 2);
                $game->globals->set(Game::SHOOTOUT_MARK_STUD_BONUS, 0);
                $game->globals->set(Game::SHOOTOUT_MARK_DRAW_BONUS, 0);
                $game->globals->set(Game::SHOOTOUT_DRAW_BONUS_USED, '[]');
                $game->discardGamblingHand(1);
                $game->drawGamblingHand(1, 5);

                $handIds = [];
                foreach ($game->cards->getCardsInLocation($game->getPlayerGamblingHandName(1)) as $row) {
                    $handIds[] = (int) $row['id'];
                }
                Assert::count(5, $handIds, 'start with 5');
                $discardIds = array_slice($handIds, 0, 2);

                $game->currentPlayerId = 1;
                $game->notify->messages = [];
                $game->actUseDrawBonus(implode(',', $discardIds));

                Assert::same(
                    5,
                    count($game->cards->getCardsInLocation($game->getPlayerGamblingHandName(1))),
                    'still 5 after redraw'
                );
                Assert::same(
                    2,
                    count($game->cards->getCardsInLocation($game->getPlayerDiscardName(1))),
                    '2 in discard'
                );
                $usedRaw = $game->globals->get(Game::SHOOTOUT_DRAW_BONUS_USED, '[]');
                $used = is_string($usedRaw) ? json_decode($usedRaw, true) : [];
                Assert::true(in_array(1, $used ?: [], true), 'marked used');

                $handNotifs = $game->notifsOfType('gamblingHand');
                Assert::count(1, $handNotifs, 'one private hand notif');
                $args = $handNotifs[0]['args'];
                Assert::count(2, $args['discarded'] ?? [], 'discarded props');
                Assert::count(2, $args['drawn'] ?? [], 'drawn props');
                Assert::count(5, $args['hand'] ?? [], 'final hand');
                Assert::true(isset($args['discard']), 'discard pile for chrome');

                $discardedIds = array_map(
                    static fn(array $c): int => (int) $c['id'],
                    $args['discarded']
                );
                sort($discardIds);
                sort($discardedIds);
                Assert::same($discardIds, $discardedIds, 'discarded ids match selection');

                foreach ($discardIds as $id) {
                    Assert::false(
                        in_array($id, array_map(
                            static fn(array $c): int => (int) $c['id'],
                            $args['hand']
                        ), true),
                        "discarded {$id} not still in hand payload"
                    );
                }
            },

            'compare: pair beats high card; loser takes 1 casualty' => function () {
                $game = $this->highNoonGame();
                [$leader, $mark] = $this->beginShootout($game);
                unset($leader, $mark);

                $game->discardGamblingHand(1);
                $game->discardGamblingHand(2);

                // Leader: pair of 6s. Mark: high card (no pair).
                $leaderFaces = [
                    ['Clubs', 6], ['Spades', 6], ['Hearts', 2], ['Diams', 3], ['Clubs', 4],
                ];
                $markFaces = [
                    ['Clubs', 1], ['Spades', 3], ['Hearts', 5], ['Diams', 7], ['Clubs', 9],
                ];
                foreach ([1 => $leaderFaces, 2 => $markFaces] as $playerId => $faces) {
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

                $game->gamestate->transitions = [];
                $game->notify->messages = [];
                $game->stShootoutCompare();

                Assert::same(1, (int) $game->globals->get(Game::SHOOTOUT_ROUND_WINNER_ID, 0), 'leader wins');
                Assert::same(2, (int) $game->globals->get(Game::SHOOTOUT_ROUND_LOSER_ID, 0), 'mark loses');
                Assert::same(0, (int) $game->globals->get(Game::SHOOTOUT_LEADER_CASUALTIES, 0), 'leader 0');
                Assert::same(1, (int) $game->globals->get(Game::SHOOTOUT_MARK_CASUALTIES, 0), 'mark 1 (rank diff)');
                Assert::same(['casualties'], $game->gamestate->transitions, 'to casualties');
                Assert::count(1, $game->notifsOfType('shootoutRoundResult'), 'result');
                Assert::count(1, $game->notifsOfType('gamblingHandsDiscarded'), 'discarded');
            },

            'ace covers 2 casualties and empties posse → flee/end path' => function () {
                $game = $this->highNoonGame();
                [$leader, $mark] = $this->beginShootout($game);
                $game->globals->set(Game::SHOOTOUT_ACTIVE_SIDE, 'mark');
                $game->globals->set(Game::SHOOTOUT_CASUALTIES_REMAINING, 2);
                $game->globals->set(Game::SHOOTOUT_MARK_CASUALTIES, 2);
                $game->globals->set(Game::SHOOTOUT_LEADER_CASUALTIES, 0);
                $game->globals->set(Game::SHOOTOUT_ROUND_LOSER_ID, 2);
                $game->globals->set(Game::SHOOTOUT_ROUND_WINNER_ID, 1);
                $game->activePlayerId = 2;
                $game->currentPlayerId = 2;
                $game->gamestate->transitions = [];

                $game->actShootoutCasualtyAce($mark->Id);

                Assert::same([], $game->getPosseIds(Game::SHOOTOUT_MARK_POSSE), 'mark posse empty');
                Assert::same(
                    $game->getPlayerBootHillName(2),
                    $game->getCardObjectFromDb($mark->Id)->Location,
                    'dude aced to Boot Hill'
                );
                Assert::true(
                    !in_array('endOfEvents', $game->gamestate->transitions, true),
                    'no endOfEvents mid-casualty'
                );
                Assert::true(
                    in_array('flee', $game->gamestate->transitions, true)
                    || in_array('end', $game->gamestate->transitions, true),
                    'flee or end after empty'
                );
                Assert::count(1, $game->notifsOfType('cardAced'), 'aced');
                unset($leader);
            },

            'discard casualty drains events without endOfEvents (GS1)' => function () {
                $game = $this->highNoonGame();
                [$leader, $mark] = $this->beginShootout($game);
                $game->globals->set(Game::SHOOTOUT_ACTIVE_SIDE, 'mark');
                $game->globals->set(Game::SHOOTOUT_CASUALTIES_REMAINING, 1);
                $game->globals->set(Game::SHOOTOUT_MARK_CASUALTIES, 1);
                $game->globals->set(Game::SHOOTOUT_LEADER_CASUALTIES, 0);
                $game->globals->set(Game::SHOOTOUT_ROUND_LOSER_ID, 2);
                $game->globals->set(Game::SHOOTOUT_ROUND_WINNER_ID, 1);
                $game->activePlayerId = 2;
                $game->currentPlayerId = 2;
                $game->gamestate->transitions = [];
                $game->notify->messages = [];

                $game->actShootoutCasualtyDiscard($mark->Id);

                Assert::same([], $game->getPosseIds(Game::SHOOTOUT_MARK_POSSE), 'mark posse empty');
                Assert::same(
                    $game->getPlayerDiscardName(2),
                    $game->getCardObjectFromDb($mark->Id)->Location,
                    'dude discarded'
                );
                Assert::true(
                    !in_array('endOfEvents', $game->gamestate->transitions, true),
                    'no endOfEvents mid-casualty'
                );
                Assert::true(
                    in_array('flee', $game->gamestate->transitions, true)
                    || in_array('end', $game->gamestate->transitions, true),
                    'flee or end after empty'
                );
                Assert::count(1, $game->notifsOfType('cardDiscardedFromPlay'), 'discard notif');
                unset($leader);
            },

            'discard casualty updates influence and control in notify' => function () {
                $game = $this->highNoonGame();
                [$leader, $mark] = $this->beginShootout($game);
                // Stay-home Dude keeps some Influence after the casualty leaves play.
                $home = $this->putDude($game, 2, $game->getPlayerHomeName(2), '24070'); // Inf 1
                // Casualty Dude: Inf 1 (printed) + Control 1 (job CP for the test).
                $mark->Control = 1;
                $mark->ModifiedControl = 1;
                $mark->Influence = 1;
                $mark->ModifiedInfluence = 1;
                $game->updateCardObjectInDb($mark);

                Assert::same(2, $game->getTotalInfluenceForPlayer(2), 'before: home + mark Inf');
                Assert::same(1, $game->getTotalControlForPlayer(2), 'before: mark Control');

                $game->globals->set(Game::SHOOTOUT_ACTIVE_SIDE, 'mark');
                $game->globals->set(Game::SHOOTOUT_CASUALTIES_REMAINING, 1);
                $game->globals->set(Game::SHOOTOUT_MARK_CASUALTIES, 1);
                $game->globals->set(Game::SHOOTOUT_LEADER_CASUALTIES, 0);
                $game->globals->set(Game::SHOOTOUT_ROUND_LOSER_ID, 2);
                $game->globals->set(Game::SHOOTOUT_ROUND_WINNER_ID, 1);
                $game->activePlayerId = 2;
                $game->currentPlayerId = 2;
                $game->gamestate->transitions = [];
                $game->notify->messages = [];

                $game->actShootoutCasualtyDiscard($mark->Id);

                Assert::same(1, $game->getTotalInfluenceForPlayer(2), 'after: home Inf only');
                Assert::same(0, $game->getTotalControlForPlayer(2), 'after: no Control');
                $notifs = $game->notifsOfType('cardDiscardedFromPlay');
                Assert::count(1, $notifs, 'discard notif');
                Assert::same(1, (int) $notifs[0]['args']['influence'], 'notif influence');
                Assert::same(0, (int) $notifs[0]['args']['control'], 'notif control');
                Assert::same(2, (int) $notifs[0]['args']['controller_id'], 'controller');
                unset($leader, $home);
            },

            'ace casualty updates influence and control in notify' => function () {
                $game = $this->highNoonGame();
                [$leader, $mark] = $this->beginShootout($game);
                $home = $this->putDude($game, 2, $game->getPlayerHomeName(2), '24070'); // Inf 1
                $mark->Control = 1;
                $mark->ModifiedControl = 1;
                $mark->Influence = 1;
                $mark->ModifiedInfluence = 1;
                $game->updateCardObjectInDb($mark);

                $game->globals->set(Game::SHOOTOUT_ACTIVE_SIDE, 'mark');
                $game->globals->set(Game::SHOOTOUT_CASUALTIES_REMAINING, 2);
                $game->globals->set(Game::SHOOTOUT_MARK_CASUALTIES, 2);
                $game->globals->set(Game::SHOOTOUT_LEADER_CASUALTIES, 0);
                $game->globals->set(Game::SHOOTOUT_ROUND_LOSER_ID, 2);
                $game->globals->set(Game::SHOOTOUT_ROUND_WINNER_ID, 1);
                $game->activePlayerId = 2;
                $game->currentPlayerId = 2;
                $game->gamestate->transitions = [];
                $game->notify->messages = [];

                $game->actShootoutCasualtyAce($mark->Id);

                Assert::same(1, $game->getTotalInfluenceForPlayer(2), 'after ace: home Inf');
                Assert::same(0, $game->getTotalControlForPlayer(2), 'after ace: no Control');
                $notifs = $game->notifsOfType('cardAced');
                Assert::count(1, $notifs, 'aced notif');
                Assert::same(1, (int) $notifs[0]['args']['influence'], 'notif influence');
                Assert::same(0, (int) $notifs[0]['args']['control'], 'notif control');
                unset($leader, $home);
            },

            'stand and fight chambers another round when both posses remain' => function () {
                $game = $this->highNoonGame();
                [$leader, $mark] = $this->beginShootout($game);
                unset($leader, $mark);
                $game->globals->set(Game::SHOOTOUT_ROUND_LOSER_ID, 2);
                $game->globals->set(Game::SHOOTOUT_ROUND_WINNER_ID, 1);
                $game->globals->set(Game::SHOOTOUT_FLEE_DONE, '[]');
                $game->globals->set(Game::SHOOTOUT_ACTIVE_SIDE, 'mark');
                $game->activePlayerId = 2;
                $game->currentPlayerId = 2;
                $game->gamestate->transitions = [];

                $game->actShootoutFleeOrFight('');
                Assert::same(['next'], $game->gamestate->transitions, 'winner flees next');
                Assert::same('leader', (string) $game->globals->get(Game::SHOOTOUT_ACTIVE_SIDE, ''), 'leader');

                $game->gamestate->transitions = [];
                $game->activePlayerId = 1;
                $game->currentPlayerId = 1;
                $game->actShootoutFleeOrFight('');
                Assert::same(['round'], $game->gamestate->transitions, 'chamber round');
            },
        ];
    }
}
