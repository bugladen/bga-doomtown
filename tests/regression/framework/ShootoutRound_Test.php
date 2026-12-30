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

                // Public log names the discarded cards (discard pile is face-up).
                $logs = $game->notifsOfType('cardsDiscarded');
                Assert::count(1, $logs, 'one public discard log');
                Assert::contains('draw bonus', $logs[0]['message'], 'draw bonus wording');
                Assert::contains('${cards_inject_code}', $logs[0]['message'], 'inject placeholder');
                Assert::same(
                    2,
                    substr_count($logs[0]['args']['cards_inject_code'], '[') ,
                    'two inject tokens'
                );
                Assert::count(2, $logs[0]['args']['cards'], 'hover hydration for both');
                Assert::same(1, $logs[0]['args']['player_id'], 'player');
            },

            'confirm hand logs the cards beyond five that get discarded' => function () {
                $game = $this->highNoonGame();
                [$leader, $mark] = $this->beginShootout($game);
                unset($leader, $mark);
                $game->discardGamblingHand(1);
                $game->drawGamblingHand(1, 0);
                $location = $game->getPlayerGamblingHandName(1);
                $ids = [];
                foreach (['24095', '24096', '24097', '24070', '24071', '24078', '24085'] as $code) {
                    $card = $game->createCardInLocation($code, $location, 1, 1);
                    $ids[] = $card->Id;
                }
                $keep = array_slice($ids, 0, 5);
                $extra = array_slice($ids, 5);
                $game->currentPlayerId = 1;
                $game->notify->messages = [];

                $game->actConfirmShootoutHand(implode(',', $keep));

                Assert::count(2, $game->cards->getCardsInLocation($game->getPlayerDiscardName(1)), 'two discarded');
                $handNotifs = $game->notifsOfType('gamblingHand');
                Assert::count(1, $handNotifs, 'one private hand notif');
                $args = $handNotifs[0]['args'];
                Assert::count(2, $args['discarded'] ?? [], 'unchosen cards sent for discard animation');
                Assert::count(5, $args['hand'] ?? [], 'five kept cards');
                Assert::count(2, $args['discard'] ?? [], 'discard pile payload for chrome');
                Assert::true($args['locked'] ?? false, 'hand marked locked');
                $discardedIds = array_map(static fn(array $c): int => (int) $c['id'], $args['discarded']);
                sort($discardedIds);
                sort($extra);
                Assert::same($extra, $discardedIds, 'discarded payload matches unchosen cards');

                $logs = $game->notifsOfType('cardsDiscarded');
                Assert::count(1, $logs, 'one discard log');
                $loggedIds = array_map(static fn(array $c): int => (int) $c['id'], $logs[0]['args']['cards']);
                sort($loggedIds);
                Assert::same($extra, $loggedIds, 'log lists exactly the discarded cards');
            },

            'confirm hand with exactly five discards nothing and logs nothing' => function () {
                $game = $this->highNoonGame();
                [$leader, $mark] = $this->beginShootout($game);
                unset($leader, $mark);
                $game->discardGamblingHand(1);
                $location = $game->getPlayerGamblingHandName(1);
                $ids = [];
                foreach (['24095', '24096', '24097', '24070', '24071'] as $code) {
                    $ids[] = $game->createCardInLocation($code, $location, 1, 1)->Id;
                }
                $game->currentPlayerId = 1;
                $game->notify->messages = [];

                $game->actConfirmShootoutHand(implode(',', $ids));

                Assert::count(0, $game->notifsOfType('cardsDiscarded'), 'nothing to log');
                $handNotifs = $game->notifsOfType('gamblingHand');
                Assert::count(1, $handNotifs, 'one private hand notif');
                Assert::same([], $handNotifs[0]['args']['discarded'] ?? null, 'empty discarded list');
                Assert::true($handNotifs[0]['args']['locked'] ?? false, 'hand marked locked');
            },

            'discardGamblingHand logs each discarded card; empty hand logs nothing' => function () {
                $game = $this->highNoonGame();
                $location = $game->getPlayerGamblingHandName(1);
                $ids = [];
                foreach (['24095', '24096', '24097'] as $code) {
                    $ids[] = $game->createCardInLocation($code, $location, 1, 1)->Id;
                }
                $game->notify->messages = [];

                $returned = $game->discardGamblingHand(1);

                Assert::count(3, $returned, 'returns discarded cards');
                Assert::same(3, $game->cards->countCardsInLocation($game->getPlayerDiscardName(1)), 'in discard');
                $logs = $game->notifsOfType('cardsDiscarded');
                Assert::count(1, $logs, 'one log line');
                Assert::contains('discards', $logs[0]['message'], 'wording');
                Assert::same(3, substr_count($logs[0]['args']['cards_inject_code'], '['), 'three tokens');
                foreach ($ids as $id) {
                    Assert::contains('[' . $id . ':', $logs[0]['args']['cards_inject_code'], "token for {$id}");
                }

                $game->notify->messages = [];
                Assert::count(0, $game->discardGamblingHand(1), 'second call empty');
                Assert::count(0, $game->notifsOfType('cardsDiscarded'), 'no log when empty');
            },

            'casualty discard also logs and syncs attached goods' => function () {
                $game = $this->highNoonGame();
                [$leader, $mark] = $this->beginShootout($game);
                $goods = $game->createCardInLocation(
                    '24151',
                    $game->getDudeAttachmentLocationName($mark->Id),
                    2,
                    2
                );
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

                Assert::same(
                    $game->getPlayerDiscardName(2),
                    $game->getCardObjectFromDb($goods->Id)->Location,
                    'goods discarded'
                );
                $notifs = $game->notifsOfType('cardDiscardedFromPlay');
                Assert::count(2, $notifs, 'goods + dude');
                $byCard = [];
                foreach ($notifs as $notif) {
                    $byCard[(int) $notif['args']['card_id']] = $notif;
                }
                Assert::true(isset($byCard[$goods->Id]), 'goods notif');
                Assert::true(isset($byCard[$mark->Id]), 'dude notif');
                Assert::contains('discards', $byCard[$goods->Id]['message'], 'goods wording');
                Assert::contains('${card_inject_code}', $byCard[$goods->Id]['message'], 'goods inject');
                Assert::same(
                    $goods->getInjectCode(),
                    $byCard[$goods->Id]['args']['card_inject_code'],
                    'goods inject code'
                );
                Assert::same(2, $byCard[$goods->Id]['args']['player_id'], 'goods owner');
                unset($leader);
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
                $resultNotifs = $game->notifsOfType('shootoutRoundResult');
                Assert::count(1, $resultNotifs, 'result');
                Assert::same(1, $resultNotifs[0]['args']['rank_diff'], 'rank diff in compare notify');
                Assert::true(str_contains($resultNotifs[0]['message'], '${rank_diff}'), 'compare log states rank diff');
                Assert::count(1, $game->notifsOfType('gamblingHandsDiscarded'), 'discarded');
                // Summary line is silent; the per-player lines name the cards.
                Assert::same('', $game->notifsOfType('gamblingHandsDiscarded')[0]['message'], 'summary silent');
                $logs = $game->notifsOfType('cardsDiscarded');
                Assert::count(2, $logs, 'one discard log per player');
                Assert::same(
                    [1, 2],
                    array_map(static fn(array $n): int => (int) $n['args']['player_id'], $logs),
                    'both players'
                );
                Assert::same(5, substr_count($logs[0]['args']['cards_inject_code'], '['), 'five tokens each');
            },

            'stShootoutCompare logs tiebreaker detail when hand ranks are equal' => function () {
                $game = $this->highNoonGame();
                $this->beginShootout($game);

                // Both players have Pair of 6s; leader has K kicker, mark has Q kicker.
                $hands = [
                    1 => [[6, 'Spades'], [6, 'Hearts'], [13, 'Clubs'], [4, 'Diams'], [2, 'Spades']],
                    2 => [[6, 'Clubs'], [6, 'Diams'], [12, 'Hearts'], [4, 'Clubs'], [2, 'Hearts']],
                ];
                foreach ($hands as $pid => $faces) {
                    $loc = $game->getPlayerGamblingHandName($pid);
                    $i = 1;
                    foreach ($faces as [$rank, $suit]) {
                        $card = $game->createCardInLocation('24095', $loc, $pid, $pid);
                        $card->Rank = $rank;
                        $card->Suit = $suit;
                        $game->updateCardObjectInDb($card);
                        $game->moveCard($card->Id, $loc, $i++, $card);
                    }
                }

                $game->gamestate->transitions = [];
                $game->notify->messages = [];
                $game->stShootoutCompare();

                Assert::same(1, (int) $game->globals->get(Game::SHOOTOUT_ROUND_WINNER_ID, 0), 'leader wins tiebreaker');
                $resultNotifs = $game->notifsOfType('shootoutRoundResult');
                Assert::count(1, $resultNotifs, 'result notify');
                Assert::same('kicker', $resultNotifs[0]['args']['tiebreaker_label'], 'kicker label');
                Assert::same('K', $resultNotifs[0]['args']['winner_tb'], 'winner kicker K');
                Assert::same('Q', $resultNotifs[0]['args']['loser_tb'], 'loser kicker Q');
                Assert::true(
                    str_contains($resultNotifs[0]['message'], '${tiebreaker_label} ${winner_tb} beats ${loser_tb}'),
                    'log explains tiebreaker'
                );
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

            // Rulebook "Take Your Lumps": must suffer all you can; no stopping short.
            'casualty: lone Dude vs 2 casualties rejects discard, ace is required' => function () {
                $game = $this->highNoonGame();
                [$leader, $mark] = $this->beginShootout($game);
                $this->startMarkCasualties($game, 2);

                Assert::throws(
                    fn() => $game->actShootoutCasualtyDiscard($mark->Id),
                    'as many casualties as you can',
                    'discard covers only 1 of 2'
                );
                Assert::same([$mark->Id], $game->getPosseIds(Game::SHOOTOUT_MARK_POSSE), 'dude still in posse');
                Assert::same(2, (int) $game->globals->get(Game::SHOOTOUT_CASUALTIES_REMAINING, 0), 'still owed');

                $args = $game->argShootoutCasualties();
                Assert::same(['ace'], $args['casualtyModes'][$mark->Id], 'client only offered ace');

                $game->actShootoutCasualtyAce($mark->Id);
                Assert::same([], $game->getPosseIds(Game::SHOOTOUT_MARK_POSSE), 'aced');
                unset($leader);
            },

            'casualty: 2 Dudes vs 4 casualties — cannot discard then stop (rulebook example)' => function () {
                $game = $this->highNoonGame();
                [$leader, $mark] = $this->beginShootout($game);
                $second = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24017');
                $game->globals->set(Game::SHOOTOUT_MARK_POSSE, json_encode([$mark->Id, $second->Id]));
                $this->startMarkCasualties($game, 4);

                Assert::throws(
                    fn() => $game->actShootoutCasualtyDiscard($mark->Id),
                    'as many casualties as you can',
                    'discard would leave 3 uncovered'
                );
                $game->actShootoutCasualtyAce($mark->Id);
                Assert::same(2, (int) $game->globals->get(Game::SHOOTOUT_CASUALTIES_REMAINING, 0), '2 left');
                Assert::throws(
                    fn() => $game->actShootoutCasualtyDiscard($second->Id),
                    'as many casualties as you can',
                    'second dude must also be aced'
                );
                $game->actShootoutCasualtyAce($second->Id);
                Assert::same([], $game->getPosseIds(Game::SHOOTOUT_MARK_POSSE), 'both aced');
                unset($leader);
            },

            'casualty: 2 Dudes vs 2 casualties allows discarding both' => function () {
                $game = $this->highNoonGame();
                [$leader, $mark] = $this->beginShootout($game);
                $second = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24017');
                $game->globals->set(Game::SHOOTOUT_MARK_POSSE, json_encode([$mark->Id, $second->Id]));
                $this->startMarkCasualties($game, 2);

                $args = $game->argShootoutCasualties();
                Assert::same(['discard', 'ace'], $args['casualtyModes'][$mark->Id], 'both modes legal');

                $game->actShootoutCasualtyDiscard($mark->Id);
                Assert::same(1, (int) $game->globals->get(Game::SHOOTOUT_CASUALTIES_REMAINING, 0), '1 left');
                $game->actShootoutCasualtyDiscard($second->Id);
                Assert::same([], $game->getPosseIds(Game::SHOOTOUT_MARK_POSSE), 'both discarded');
                unset($leader);
            },

            'casualty: lone Harrowed Dude vs 2 casualties discards (acing would be excess)' => function () {
                $game = $this->highNoonGame();
                [$leader, $mark] = $this->beginShootout($game);
                $harrowed = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, '24048');
                Assert::true($harrowed->hasKeyword('Harrowed'), 'fixture is Harrowed');
                $game->globals->set(Game::SHOOTOUT_MARK_POSSE, json_encode([$harrowed->Id]));
                $this->startMarkCasualties($game, 2);

                Assert::throws(
                    fn() => $game->actShootoutCasualtyAce($harrowed->Id),
                    'excess',
                    'ace covers 3'
                );
                Assert::throws(
                    fn() => $game->actShootoutCasualtySendHome($harrowed->Id),
                    'as many casualties as you can',
                    'send home covers only 1 of 2'
                );
                Assert::same(['discard'], $game->argShootoutCasualties()['casualtyModes'][$harrowed->Id], 'modes');

                $game->actShootoutCasualtyDiscard($harrowed->Id);
                Assert::same([], $game->getPosseIds(Game::SHOOTOUT_MARK_POSSE), 'discarded');
                unset($leader, $mark);
            },

            'casualty: Sidekick must go first when Dude discard would strand its coverage' => function () {
                $game = $this->highNoonGame();
                [$leader, $mark] = $this->beginShootout($game);
                $sidekick = $game->createCardInLocation(
                    '24172',
                    $game->getDudeAttachmentLocationName($mark->Id),
                    2,
                    2
                );
                Assert::true($sidekick->hasKeyword('Sidekick'), 'fixture is a Sidekick');
                $this->startMarkCasualties($game, 2);

                // Discarding the Dude first sends its Sidekick to the discard pile too, so only
                // 1 of 2 casualties would be suffered — illegal. Ace (2) is legal.
                Assert::same(['ace'], $game->argShootoutCasualties()['casualtyModes'][$mark->Id], 'dude modes');
                Assert::throws(
                    fn() => $game->actShootoutCasualtyDiscard($mark->Id),
                    'as many casualties as you can',
                    'dude discard strands the sidekick'
                );

                // Sidekick first (1), then the Dude (1) reaches 2.
                $game->actShootoutCasualtyDiscard($sidekick->Id);
                Assert::same(1, (int) $game->globals->get(Game::SHOOTOUT_CASUALTIES_REMAINING, 0), '1 left');
                Assert::same([$mark->Id], $game->getPosseIds(Game::SHOOTOUT_MARK_POSSE), 'dude remains');
                $game->actShootoutCasualtyDiscard($mark->Id);
                Assert::same([], $game->getPosseIds(Game::SHOOTOUT_MARK_POSSE), 'dude discarded');
                unset($leader);
            },

            'maxCasualtyCoverage: bounded subset-sum over dudes and sidekicks' => function () {
                $game = $this->highNoonGame();
                $plain = ['id' => 1, 'harrowed' => false, 'sidekicks' => 0];
                $harrowed = ['id' => 2, 'harrowed' => true, 'sidekicks' => 0];
                $withSidekick = ['id' => 3, 'harrowed' => false, 'sidekicks' => 1];
                $aceBonus = ['id' => 4, 'harrowed' => false, 'sidekicks' => 0, 'aceBonus' => 2];

                Assert::same(0, $game->maxCasualtyCoverage([], 3), 'empty posse');
                Assert::same(0, $game->maxCasualtyCoverage([$plain], 0), 'nothing owed');
                Assert::same(2, $game->maxCasualtyCoverage([$plain], 5), 'plain dude caps at ace');
                Assert::same(1, $game->maxCasualtyCoverage([$plain], 1), 'limit 1');
                Assert::same(3, $game->maxCasualtyCoverage([$harrowed], 5), 'harrowed ace');
                Assert::same(2, $game->maxCasualtyCoverage([$harrowed], 2), 'harrowed limit 2');
                Assert::same(4, $game->maxCasualtyCoverage([$plain, $plain], 4), 'two dudes, 4');
                Assert::same(2, $game->maxCasualtyCoverage([$plain, $plain], 2), 'two dudes, 2');
                Assert::same(2, $game->maxCasualtyCoverage([$withSidekick], 2), 'sidekick + dude still max 2');
                Assert::same(4, $game->maxCasualtyCoverage([$aceBonus], 5), 'aceBonus covers 4');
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

            'stShootoutPlaysCheck skips straight to choose shooters when neither player has plays' => function () {
                $game = $this->highNoonGame();
                [$leader, $mark] = $this->beginShootout($game);
                unset($leader, $mark);
                $game->globals->set(Game::SHOOTOUT_PASS_COUNT, 0);
                $game->activePlayerId = 1;
                $game->gamestate->transitions = [];

                $game->stShootoutPlaysCheck();

                Assert::same(['done'], $game->gamestate->transitions, 'auto-skipped to choose shooters');
                Assert::same(2, (int) $game->globals->get(Game::SHOOTOUT_PASS_COUNT, 0), 'both players auto-passed');
            },

            'stShootoutPlaysCheck ends the shootout when a posse is empty' => function () {
                $game = $this->highNoonGame();
                [$leader, $mark] = $this->beginShootout($game);
                unset($leader);
                $game->globals->set(Game::SHOOTOUT_MARK_POSSE, '[]');
                $game->globals->set(Game::SHOOTOUT_PASS_COUNT, 0);
                $game->activePlayerId = 1;
                $game->gamestate->transitions = [];
                $game->notify->messages = [];

                $game->stShootoutPlaysCheck();

                Assert::same(['end'], $game->gamestate->transitions, 'empty posse ends instead of choose shooters');
                $logged = false;
                foreach ($game->notifsOfType('message') as $notif) {
                    if (str_contains((string) $notif['message'], 'posse is empty')) {
                        $logged = true;
                        break;
                    }
                }
                Assert::true($logged, 'logs why the shootout ended');
                unset($mark);
            },

            'sequential Shootout passes end the shootout when a posse is empty' => function () {
                $game = $this->highNoonGame();
                [$leader, $mark] = $this->beginShootout($game);
                unset($leader, $mark);
                $game->globals->set(Game::SHOOTOUT_LEADER_POSSE, '[]');
                $game->activePlayerId = 1;
                $game->currentPlayerId = 1;
                $game->globals->set(Game::SHOOTOUT_PASS_COUNT, 0);
                $game->gamestate->transitions = [];

                $game->actShootoutPass();
                Assert::same(['next'], $game->gamestate->transitions, 'first pass');
                $game->gamestate->transitions = [];
                $game->activePlayerId = 2;
                $game->currentPlayerId = 2;
                $game->actShootoutPass();
                Assert::same(['end'], $game->gamestate->transitions, 'empty posse ends instead of choose shooters');
            },

            'actChooseShooter ends the shootout when a posse is empty' => function () {
                $game = $this->highNoonGame();
                [$leader, $mark] = $this->beginShootout($game);
                unset($mark);
                $game->beginChooseShooters();
                $game->globals->set(Game::SHOOTOUT_LEADER_POSSE, '[]');
                $game->activePlayerId = 1;
                $game->currentPlayerId = 1;
                $game->gamestate->transitions = [];

                $game->actChooseShooter($leader->Id);

                Assert::same(['end'], $game->gamestate->transitions, 'empty posse ends instead of requiring a shooter');
            },

            'actDoneFormingPosse ends the shootout when a posse is empty' => function () {
                $game = $this->highNoonGame();
                [$leader, $mark] = $this->beginShootout($game);
                unset($leader, $mark);
                $game->globals->set(Game::SHOOTOUT_LEADER_POSSE, '[]');
                $game->globals->set(Game::SHOOTOUT_FORMING_SIDE, 'leader');
                $game->activePlayerId = 1;
                $game->currentPlayerId = 1;
                $game->gamestate->transitions = [];

                $game->actDoneFormingPosse();

                Assert::same(['end'], $game->gamestate->transitions, 'empty posse ends during form');
            },

            'stShootoutResolutionCheck ends the shootout when a posse is empty' => function () {
                $game = $this->highNoonGame();
                [$leader, $mark] = $this->beginShootout($game);
                unset($leader, $mark);
                $game->globals->set(Game::SHOOTOUT_MARK_POSSE, '[]');
                $game->globals->set(Game::SHOOTOUT_RESOLUTION_PASS_COUNT, 0);
                $game->activePlayerId = 1;
                $game->gamestate->transitions = [];

                $game->stShootoutResolutionCheck();

                Assert::same(['end'], $game->gamestate->transitions, 'empty posse ends instead of compare');
            },

            'stShootoutPlaysCheck skips player with no plays and stops on player with an available play' => function () {
                $game = $this->highNoonGame();
                [$leader, $mark] = $this->beginShootout($game);
                unset($leader, $mark);
                // Attach Pinto (_24163, Shootout Boot: Join posse) to an out-of-posse dude of player 2.
                $bystander = $game->createCardInLocation('24042', Game::LOCATION_TOWN_SQUARE, 2, 2);
                $game->createCardInLocation('24163', $game->getDudeAttachmentLocationName($bystander->Id), 2, 2);
                $game->globals->set(Game::SHOOTOUT_PASS_COUNT, 0);
                $game->activePlayerId = 1;
                $game->gamestate->transitions = [];

                $game->stShootoutPlaysCheck();

                Assert::same(['play'], $game->gamestate->transitions, 'enters shootoutPlays for player 2');
                Assert::same(2, $game->activePlayerId, 'advanced active player to player 2');
                Assert::same(1, (int) $game->globals->get(Game::SHOOTOUT_PASS_COUNT, 0), 'player 1 auto-passed');
            },

            'stShootoutResolutionCheck skips straight to compare when neither player has plays' => function () {
                $game = $this->highNoonGame();
                [$leader, $mark] = $this->beginShootout($game);
                unset($leader, $mark);
                $game->globals->set(Game::SHOOTOUT_RESOLUTION_PASS_COUNT, 0);
                $game->activePlayerId = 1;
                $game->gamestate->transitions = [];

                $game->stShootoutResolutionCheck();

                Assert::same(['done'], $game->gamestate->transitions, 'auto-skipped to compare');
                Assert::same(2, (int) $game->globals->get(Game::SHOOTOUT_RESOLUTION_PASS_COUNT, 0), 'both players auto-passed');
            },

            'stShootoutResolutionCheck skips player with no plays and stops on player with an available play' => function () {
                $game = $this->highNoonGame();
                [$leader, $mark] = $this->beginShootout($game);
                unset($leader, $mark);
                // Put _24085 (Resolution: raise cheatin' hand rank) in player 2's posse with a cheatin' hand.
                $dude24085 = $game->createCardInLocation('24085', Game::LOCATION_TOWN_SQUARE, 2, 2);
                $posse = $game->getPosseIds(Game::SHOOTOUT_MARK_POSSE);
                $posse[] = $dude24085->Id;
                $game->globals->set(Game::SHOOTOUT_MARK_POSSE, json_encode($posse));
                $gamblingLoc = 'GamblingHand-2';
                foreach (['24042', '24042', '24085', '24094', '24163'] as $t) {
                    $game->createCardInLocation($t, $gamblingLoc, 2, 2);
                }
                $game->globals->set(Game::SHOOTOUT_RESOLUTION_PASS_COUNT, 0);
                $game->activePlayerId = 1;
                $game->gamestate->transitions = [];

                $game->stShootoutResolutionCheck();

                Assert::same(['play'], $game->gamestate->transitions, 'enters shootoutResolution for player 2');
                Assert::same(2, $game->activePlayerId, 'advanced active player to player 2');
                Assert::same(1, (int) $game->globals->get(Game::SHOOTOUT_RESOLUTION_PASS_COUNT, 0), 'player 1 auto-passed');
            },
        ];
    }
}
