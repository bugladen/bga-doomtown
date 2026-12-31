<?php

/**
 * Test stand-in for Game. Loaded instead of modules/php/Game.php.
 * WHY: Real Game extends BGA Table; constants + in-memory DB + MemoryDeck cover trait paths.
 */

namespace Bga\Games\doomtown;

use Bga\Games\doomtown\Tests\Harness\FakeGamestate;
use Bga\Games\doomtown\Tests\Harness\FakeGlobals;
use Bga\Games\doomtown\Tests\Harness\FakeNotify;
use Bga\Games\doomtown\Tests\Harness\MemoryDeck;
use Bga\Games\doomtown\cards\Card;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\Outfit;
use Bga\Games\doomtown\world\World;

class Game
{
    final const OPTIONS_PLAYER_DECKS = 101;
    final const OPTIONS_PLAYER_DECKS_MANUAL = 0;
    final const OPTIONS_PLAYER_DECKS_RANDOM_CORE = 1;

    final const LOCATION_TOWN_SQUARE = 'Town Square';
    final const LOCATION_HAND = 'hand';
    final const SLOANE_GANG_CONDITION = 'The Sloane Gang (Town Square at Nightfall)';
    final const ROWDY_CONDITION = 'Rowdy';
    final const STUD_UNTIL_END_CONDITION = 'Stud until the end of the shootout';
    final const CHARLIES_PLACE_PLUS_BULLETS_CONDITION = "Charlie's Place (+2 bullets until Nightfall)";
    final const CHARLIES_PLACE_MINUS_BULLETS_CONDITION = "Charlie's Place (-2 bullets until Nightfall)";
    final const HIDING_IN_THE_SHADOWS_CONDITION = 'Hiding in the Shadows (cannot be targeted or affected by opposing Shootout abilities)';
    final const PINNED_DOWN_CONDITION = 'Pinned Down (must be selected as first casualty; -3 bullets if chosen as shooter)';
    final const ORPHANAGE_CONDITION = 'The Orphanage (-1 control, +2 production until after the next Production phase)';
    final const DEALER = 'dealer';
    final const DAY = 'day';
    final const PHASE = 'phase';
    final const PHASE_SELECTING_STARTING_GANG = 'Selecting Starting Gang';
    final const PHASE_GAMBLIN = "Gamblin'";
    final const PHASE_PRODUCTION = 'Production';
    final const PHASE_UPKEEP = 'Upkeep';
    final const PHASE_HIGH_NOON = 'High Noon';
    final const PHASE_SUNDOWN = 'Sundown';
    final const PHASE_NIGHTFALL = 'Nightfall';
    final const ANTE = 'ante';
    final const PENDING_CORE_DEEDS = 'pending_core_deeds';
    final const STARTING_GANGS_REVEALED = 'starting_gangs_revealed';
    final const UPKEEP_CHECK_PLAYER = 'upkeep_check_player';
    final const NIGHTFALL_PLAYER = 'nightfall_player';
    final const PASS_COUNT = 'passCount';
    final const CHOSEN_ACTION = 'chosenAction';
    final const MOVE_DUDE_CARD_ID = 'move_dude_card_id';
    final const BUY_GOODS_CARD_ID = 'buy_goods_card_id';
    final const LEARN_SPELL_CARD_ID = 'learn_spell_card_id';
    final const INVENT_GADGET_CARD_ID = 'invent_gadget_card_id';
    final const INVENT_GADGET_INVENTOR_ID = 'invent_gadget_inventor_id';
    final const TRADE_DUDE_A_ID = 'trade_dude_a_id';
    final const TRADE_LOCATION = 'trade_location';
    final const TRADE_MOVES_THIS_PLAY = 'trade_moves_this_play';
    final const TRADED_GOODS_THIS_TURN = 'traded_goods_this_turn';
    final const CALL_OUT_LEADER_ID = 'call_out_leader_id';
    final const CALL_OUT_MARK_ID = 'call_out_mark_id';
    final const CALL_OUT_MOVE_LEADER_SOURCE_ID = 'call_out_move_leader_source_id';
    final const JOB_ACTIVE = 'job_active';
    final const JOB_SUCCESS = 'job_success';
    final const JOB_ACTION_ID = 'job_action_id';
    final const JOB_CARD_ID = 'job_card_id';
    final const JOB_LEADER_ID = 'job_leader_id';
    final const JOB_LEADER_PLAYER_ID = 'job_leader_player_id';
    final const JOB_MARK_ID = 'job_mark_id';
    final const JOB_MARK_PLAYER_ID = 'job_mark_player_id';
    final const JOB_MARK_LOCATION = 'job_mark_location';
    final const JOB_FORM_STEP = 'job_form_step';
    final const JOB_FORMING_SIDE = 'job_forming_side';
    final const JOB_LEADER_POSSE = 'job_leader_posse';
    final const JOB_MARK_POSSE = 'job_mark_posse';
    final const JOB_JOIN_BOOTED = 'job_join_booted';
    final const SHOOTOUT_ACTIVE = 'shootout_active';
    final const SHOOTOUT_LOCATION = 'shootout_location';
    final const SHOOTOUT_LEADER_PLAYER_ID = 'shootout_leader_player_id';
    final const SHOOTOUT_MARK_PLAYER_ID = 'shootout_mark_player_id';
    final const SHOOTOUT_LEADER_DUDE_ID = 'shootout_leader_dude_id';
    final const SHOOTOUT_MARK_DUDE_ID = 'shootout_mark_dude_id';
    final const SHOOTOUT_CALLER_PLAYER_ID = 'shootout_caller_player_id';
    final const SHOOTOUT_PASS_COUNT = 'shootout_pass_count';
    final const SHOOTOUT_ABILITY_TARGET_ID = 'shootout_ability_target_id';
    final const PULL_CARD_ID = 'pull_card_id';
    final const TRANSITION_SOURCE_ID = 'transitionSourceId';
    final const TRANSITION_INTERNAL_ID = 'transitionInternalId';
    final const TRANSITION_CONTEXT_ID = 'transitionContextId';
    final const REACT_RESUME = 'reactResume';
    final const REACT_RESUME_HIGH_NOON_AFTER_PLAY = 'highNoonAfterPlay';
    final const REACT_RESUME_SHOOTOUT_BEGIN = 'shootoutBegin';
    final const REACT_RESUME_JOB_SHOOTOUT_BEGIN = 'jobShootoutBegin';
    final const REACT_RESUME_SHOOTOUT_FORM_POSSE = 'shootoutFormPosse';
    final const REACT_RESUME_JOB_FORM_POSSE = 'jobFormPosse';
    final const REACT_RESUME_SHOOTOUT_PLAYS_AFTER_PLAY = 'shootoutPlaysAfterPlay';
    final const REACT_RESUME_SHOOTOUT_RESOLUTION_AFTER_PLAY = 'shootoutResolutionAfterPlay';
    final const REACT_RESUME_SHOOTOUT_ENDED = 'reactResumeShootoutEnded';
    final const SHOOTOUT_HEX_CAST_REACT_DUDE_ID = 'shootout_hex_cast_react_dude_id';
    final const SHOOTOUT_HEX_CAST_REACT_HEX_ID = 'shootout_hex_cast_react_hex_id';
    final const SHOOTOUT_ALL_DRAW_ROUND = 'shootout_all_draw_round';
    final const SHOOTOUT_STUD_UNTIL_END = 'shootout_stud_until_end';
    final const SHOOTOUT_DRAW_UNTIL_END = 'shootout_draw_until_end';
    final const SHOOTOUT_PINNED_DOWN_DUDES = 'shootout_pinned_down_dudes';
    final const SHOOTOUT_REPEAT_SPENT = 'shootout_repeat_spent';
    final const SHOOTOUT_LEADER_POSSE = 'shootout_leader_posse';
    final const SHOOTOUT_MARK_POSSE = 'shootout_mark_posse';
    final const SHOOTOUT_JOIN_BOOTED_IDS = 'shootout_join_booted_ids';
    final const SHOOTOUT_FORMING_SIDE = 'shootout_forming_side';
    final const SHOOTOUT_LEADER_SHOOTER_ID = 'shootout_leader_shooter_id';
    final const SHOOTOUT_MARK_SHOOTER_ID = 'shootout_mark_shooter_id';
    final const SHOOTOUT_CHOOSING_SHOOTER_SIDE = 'shootout_choosing_shooter_side';
    final const SHOOTOUT_LEADER_STUD_BONUS = 'shootout_leader_stud_bonus';
    final const SHOOTOUT_LEADER_DRAW_BONUS = 'shootout_leader_draw_bonus';
    final const SHOOTOUT_MARK_STUD_BONUS = 'shootout_mark_stud_bonus';
    final const SHOOTOUT_MARK_DRAW_BONUS = 'shootout_mark_draw_bonus';
    final const SHOOTOUT_DRAW_BONUS_USED = 'shootout_draw_bonus_used';
    final const SHOOTOUT_ROUND_WINNER_ID = 'shootout_round_winner_id';
    final const SHOOTOUT_ROUND_LOSER_ID = 'shootout_round_loser_id';
    final const SHOOTOUT_CASUALTIES_REMAINING = 'shootout_casualties_remaining';
    final const SHOOTOUT_LEADER_CASUALTIES = 'shootout_leader_casualties';
    final const SHOOTOUT_MARK_CASUALTIES = 'shootout_mark_casualties';
    final const SHOOTOUT_ACTIVE_SIDE = 'shootout_active_side';
    final const SHOOTOUT_RESOLUTION_PASS_COUNT = 'shootout_resolution_pass_count';
    final const SHOOTOUT_CHEATIN_RESOLUTION_USED_AGAINST = 'shootout_cheatin_resolution_used_against';
    final const GAMBLIN_CHEATIN_PLAYERS = 'gamblin_cheatin_players';
    final const GAMBLIN_HAND_LEGAL = 'gamblin_hand_legal';
    final const GAMBLIN_LOWBALL_PENDING = 'gamblin_lowball_pending';
    final const DRAW_HANDS_CONSIDERED_LEGAL = 'draw_hands_considered_legal';
    final const GAMBLIN_TRAIT_DEALER = 'gamblin_trait_dealer';
    final const CHEATIN_REVEAL_TRAIT_QUEUE = 'cheatin_reveal_trait_queue';
    final const CHEATIN_REVEAL_TRAIT_CONTEXT = 'cheatin_reveal_trait_context';
    final const JOIN_POSSE_PAY_24093 = 'join_posse_pay_24093';
    final const JOIN_POSSE_24093_RESUME = 'join_posse_24093_resume';
    final const RESUME_24093_SHOOTOUT_BEGIN_AFTER_LEADER = 'shootoutBeginAfterLeader';
    final const RESUME_24093_SHOOTOUT_BEGIN_AFTER_MARK = 'shootoutBeginAfterMark';
    final const RESUME_24093_SHOOTOUT_FORM_POSSE = 'shootoutFormPosse';
    final const RESUME_24093_JOB_BEGIN = 'jobBegin';
    final const RESUME_24093_JOB_FORM_POSSE = 'jobFormPosse';
    final const RESUME_24093_SHOOTOUT_PLAYS = 'shootoutPlays';
    final const GAMBLIN_CHEATIN_RESOLUTION_PASS_COUNT = 'gamblin_cheatin_resolution_pass_count';
    final const CHEATIN_RESOLUTION_CONTEXT = 'cheatin_resolution_context';
    final const POINT_BLANK_CONTEXT = 'point_blank_context';
    final const SHOOTOUT_HAND_RANK_DELTAS = 'shootout_hand_rank_deltas';
    final const SHOOTOUT_HAND_RANK_MODIFIED = 'shootout_hand_rank_modified';
    final const SHOOTOUT_DRAW_HANDS_EXCHANGED = 'shootout_draw_hands_exchanged';
    final const SHOOTOUT_FLEE_DONE = 'shootout_flee_done';
    final const DEBUG_FORCE_CHEATIN_HANDS = 'debug_force_cheatin_hands';
    final const DEBUG_FORCE_LEGAL_HANDS = 'debug_force_legal_hands';

    public FakeGlobals $globals;
    public FakeNotify $notify;
    public FakeGamestate $gamestate;
    public World $world;
    public object $cards;
    /** @var object{playerScore: object, tableOptions: object} Minimal BGA counters + table options. */
    public object $bga;

    /** @var array<string, array{id: string, name: string}> */
    public array $outfits = [];

    /** @var array<int, array<string, mixed>> player_id => row */
    public array $players = [];

    /** @var array<int, array{card_id:int,card_type:string,card_type_arg:int,card_location:string,card_location_arg:int,card_serialized:?string}> */
    public array $cardRows = [];

    /** @var array<int, array{event_id:int,event_priority:int,event_serialized:string}> */
    public array $eventRows = [];

    /**
     * Every event INSERT, including those later drained by runEvents.
     * Tests that need a drained EventCardBulletTypeChanged read this list.
     *
     * @var list<string>
     */
    public array $eventHistory = [];

    private int $nextCardId = 1000;
    private int $nextEventId = 1;
    private int $lastInsertId = 0;

    /** @var list<string> */
    public array $dbQueries = [];

    /** @var list<string> */
    public array $dbUpgrades = [];

    public int $currentPlayerId = 1;
    public int $activePlayerId = 1;
    public bool $checkActionOk = true;

    /** @var list<string> */
    public array $deckShuffles = [];

    /** @var list<int> player ids passed to giveExtraTime (BGA clock banking) */
    public array $extraTimeGiven = [];

    public function __construct()
    {
        $this->globals = new FakeGlobals();
        $this->notify = new FakeNotify();
        $this->gamestate = new FakeGamestate();
        $this->cards = new MemoryDeck($this);
        $this->bga = $this->makeFakeBga();
        $this->globals->set(self::DAY, 0);
        $this->globals->set(self::PHASE, self::PHASE_SELECTING_STARTING_GANG);
        $this->globals->set(self::ANTE, 0);
        $this->globals->set(self::UPKEEP_CHECK_PLAYER, 0);
        $this->globals->set(self::PASS_COUNT, 0);
        $this->globals->set(self::MOVE_DUDE_CARD_ID, 0);
        $this->globals->set(self::BUY_GOODS_CARD_ID, 0);
        $this->globals->set(self::LEARN_SPELL_CARD_ID, 0);
        $this->globals->set(self::INVENT_GADGET_CARD_ID, 0);
        $this->globals->set(self::INVENT_GADGET_INVENTOR_ID, 0);
        $this->globals->set(self::TRADE_DUDE_A_ID, 0);
        $this->globals->set(self::TRADE_LOCATION, '');
        $this->globals->set(self::TRADE_MOVES_THIS_PLAY, 0);
        $this->globals->set(self::TRADED_GOODS_THIS_TURN, '[]');
        $this->globals->set(self::CALL_OUT_LEADER_ID, 0);
        $this->globals->set(self::CALL_OUT_MARK_ID, 0);
        $this->globals->set(self::SHOOTOUT_ACTIVE, 0);
        $this->globals->set(self::SHOOTOUT_STUD_UNTIL_END, '[]');
        $this->globals->set(self::SHOOTOUT_DRAW_UNTIL_END, '[]');
        $this->globals->set(self::SHOOTOUT_LOCATION, '');
        $this->globals->set(self::SHOOTOUT_LEADER_PLAYER_ID, 0);
        $this->globals->set(self::SHOOTOUT_MARK_PLAYER_ID, 0);
        $this->globals->set(self::SHOOTOUT_LEADER_DUDE_ID, 0);
        $this->globals->set(self::SHOOTOUT_MARK_DUDE_ID, 0);
        $this->globals->set(self::SHOOTOUT_CALLER_PLAYER_ID, 0);
        $this->globals->set(self::SHOOTOUT_PASS_COUNT, 0);
        $this->globals->set(self::SHOOTOUT_ABILITY_TARGET_ID, 0);
        $this->globals->set(self::PULL_CARD_ID, 0);
        $this->globals->set(self::SHOOTOUT_LEADER_POSSE, '[]');
        $this->globals->set(self::SHOOTOUT_MARK_POSSE, '[]');
        $this->globals->set(self::SHOOTOUT_JOIN_BOOTED_IDS, '[]');
        $this->globals->set(self::SHOOTOUT_FORMING_SIDE, '');
        $this->globals->set(self::SHOOTOUT_LEADER_SHOOTER_ID, 0);
        $this->globals->set(self::SHOOTOUT_MARK_SHOOTER_ID, 0);
        $this->globals->set(self::SHOOTOUT_CHOOSING_SHOOTER_SIDE, '');
        $this->globals->set(self::SHOOTOUT_LEADER_STUD_BONUS, 0);
        $this->globals->set(self::SHOOTOUT_LEADER_DRAW_BONUS, 0);
        $this->globals->set(self::SHOOTOUT_MARK_STUD_BONUS, 0);
        $this->globals->set(self::SHOOTOUT_MARK_DRAW_BONUS, 0);
        $this->globals->set(self::SHOOTOUT_DRAW_BONUS_USED, '[]');
        $this->globals->set(self::SHOOTOUT_ROUND_WINNER_ID, 0);
        $this->globals->set(self::SHOOTOUT_ROUND_LOSER_ID, 0);
        $this->globals->set(self::SHOOTOUT_CASUALTIES_REMAINING, 0);
        $this->globals->set(self::SHOOTOUT_LEADER_CASUALTIES, 0);
        $this->globals->set(self::SHOOTOUT_MARK_CASUALTIES, 0);
        $this->globals->set(self::SHOOTOUT_ACTIVE_SIDE, '');
        $this->globals->set(self::SHOOTOUT_RESOLUTION_PASS_COUNT, 0);
        $this->globals->set(self::SHOOTOUT_HAND_RANK_DELTAS, '{}');
        $this->globals->set(self::SHOOTOUT_HAND_RANK_MODIFIED, '[]');
        $this->globals->set(self::SHOOTOUT_DRAW_HANDS_EXCHANGED, 0);
        $this->globals->set(self::SHOOTOUT_FLEE_DONE, '[]');
        $this->globals->set(self::DEBUG_FORCE_CHEATIN_HANDS, '[]');
        $this->globals->set(self::DEBUG_FORCE_LEGAL_HANDS, '[]');
        $this->globals->set(self::GAMBLIN_HAND_LEGAL, '[]');
        $this->globals->set(self::GAMBLIN_LOWBALL_PENDING, 0);
        $this->globals->set(self::DRAW_HANDS_CONSIDERED_LEGAL, '[]');
        $this->globals->set(self::GAMBLIN_TRAIT_DEALER, 0);
        $this->globals->set(self::CHEATIN_REVEAL_TRAIT_QUEUE, '[]');
        $this->globals->set(self::CHEATIN_REVEAL_TRAIT_CONTEXT, '');
        $this->globals->set(self::JOIN_POSSE_PAY_24093, '');
        $this->globals->set(self::JOIN_POSSE_24093_RESUME, '');
        $this->globals->set(self::POINT_BLANK_CONTEXT, '');
        $this->seedPlayers([
            1 => ['player_name' => 'Player One', 'player_color' => 'ff0000'],
            2 => ['player_name' => 'Player Two', 'player_color' => '0000ff'],
        ]);
        $this->world = new World($this);
        $this->gamestate->game = $this;
    }

    /**
     * @param array<int, array{player_name?:string,player_color?:string}> $players
     */
    public function seedPlayers(array $players): void
    {
        $this->players = [];
        $no = 1;
        foreach ($players as $id => $info) {
            $id = (int) $id;
            $this->players[$id] = [
                'player_id' => $id,
                'player_name' => $info['player_name'] ?? ('Player ' . $id),
                'player_color' => $info['player_color'] ?? sprintf('%06x', $id),
                'player_score' => 0,
                'player_no' => $no++,
                'player_outfit' => null,
                'deck_source' => null,
                'outfit_card_id' => null,
                'player_stash' => 0,
                'player_bank_debt' => 0,
            ];
        }
    }

    public function setPlayerDeckSource(int $playerId, object|string|null $deck): void
    {
        $json = $deck === null ? null : (is_string($deck) ? $deck : json_encode($deck));
        $this->players[$playerId]['deck_source'] = $json;
        if (is_object($deck) && isset($deck->outfit)) {
            $this->players[$playerId]['player_outfit'] = (string) $deck->outfit;
        }
    }

    public function notifyAllPlayers(string $type, string $message, array $args = []): void
    {
        $this->notify->all($type, $message, $args);
    }

    public function notifyPlayer(int $playerId, string $type, string $message, array $args = []): void
    {
        $this->notify->player($playerId, $type, $message, $args);
    }

    public function getPlayerNameById(int $playerId): string
    {
        return (string) ($this->players[$playerId]['player_name'] ?? ('Player ' . $playerId));
    }

    public function getCurrentPlayerId(): int
    {
        return $this->currentPlayerId;
    }

    public function getCurrentPlayerName(): string
    {
        return $this->getPlayerNameById($this->currentPlayerId);
    }

    public function getActivePlayerId(): int
    {
        return $this->activePlayerId;
    }

    public function getActivePlayerName(): string
    {
        return $this->getPlayerNameById($this->activePlayerId);
    }

    public function activeNextPlayer(): void
    {
        $this->activePlayerId = $this->getPlayerAfter($this->activePlayerId);
        $this->currentPlayerId = $this->activePlayerId;
        $this->gamestate->changeActivePlayer($this->activePlayerId);
    }

    /**
     * Mirror of Table::giveExtraTime — records calls for regression asserts.
     */
    public function giveExtraTime(int|string $playerId, ?int $specificTime = null): void
    {
        unset($specificTime);
        $this->extraTimeGiven[] = (int) $playerId;
    }

    public function checkAction(string $actionName): bool
    {
        unset($actionName);
        if (!$this->checkActionOk) {
            throw new \BgaUserException('This move is not possible now');
        }
        return true;
    }

    public function loadPlayersBasicInfos(): array
    {
        $out = [];
        foreach ($this->players as $id => $row) {
            $out[$id] = [
                'player_id' => $id,
                'player_name' => $row['player_name'],
                'player_color' => $row['player_color'],
                'player_score' => $row['player_score'],
                'player_no' => $row['player_no'],
            ];
        }
        return $out;
    }

    /**
     * Next player by ascending player_no (wraps). Mirrors BGA Table::getPlayerAfter.
     */
    public function getPlayerAfter(int $playerId): int
    {
        $ordered = array_keys($this->players);
        usort(
            $ordered,
            fn(int $a, int $b): int => ((int) $this->players[$a]['player_no'])
                <=> ((int) $this->players[$b]['player_no'])
        );
        $count = count($ordered);
        if ($count === 0) {
            return 0;
        }
        $index = array_search($playerId, $ordered, true);
        if ($index === false) {
            return (int) $ordered[0];
        }

        return (int) $ordered[($index + 1) % $count];
    }

    public function DbGetLastId(): int
    {
        return $this->lastInsertId;
    }

    public static function DbQuery(string $sql): void
    {
        // Static calls from traits still need the instance — FrameworkActionsTrait uses self::DbQuery.
        // Suites always have one live FakeGame; resolve via the last constructed instance store.
        $game = MemoryDeck::currentGame();
        $game->instanceDbQuery($sql);
    }

    public function instanceDbQuery(string $sql): void
    {
        $this->dbQueries[] = $sql;

        if (preg_match('/^\s*INSERT\s+INTO\s+card\b/i', $sql)) {
            if (!preg_match(
                "/VALUES\s*\(\s*'([^']*)'\s*,\s*(-?\d+)\s*,\s*'([^']*)'\s*,\s*(-?\d+)\s*\)/i",
                $sql,
                $m
            )) {
                throw new \RuntimeException('FakeGame: unparsed card INSERT: ' . $sql);
            }
            $id = ++$this->nextCardId;
            $this->lastInsertId = $id;
            $this->cardRows[$id] = [
                'card_id' => $id,
                'card_type' => stripslashes($m[1]),
                'card_type_arg' => (int) $m[2],
                'card_location' => stripslashes($m[3]),
                'card_location_arg' => (int) $m[4],
                'card_serialized' => null,
            ];
            $this->cards->moveCard($id, stripslashes($m[3]), (int) $m[4]);
            return;
        }

        if (preg_match(
            "/^\s*UPDATE\s+card\s+SET\s+card_serialized\s*=\s*'((?:\\\\'|[^'])*)'\s+WHERE\s+card_id\s*=\s*(\d+)/i",
            $sql,
            $m
        )) {
            $id = (int) $m[2];
            $serialized = stripslashes($m[1]);
            if (!isset($this->cardRows[$id])) {
                $this->cardRows[$id] = [
                    'card_id' => $id,
                    'card_type' => '',
                    'card_type_arg' => 0,
                    'card_location' => '',
                    'card_location_arg' => 0,
                    'card_serialized' => $serialized,
                ];
            } else {
                $this->cardRows[$id]['card_serialized'] = $serialized;
            }
            return;
        }

        if (preg_match('/^\s*INSERT\s+INTO\s+events\b/i', $sql)) {
            if (!preg_match(
                "/VALUES\s*\(\s*(-?\d+)\s*,\s*'((?:\\\\'|[^'])*)'\s*\)/i",
                $sql,
                $m
            )) {
                throw new \RuntimeException('FakeGame: unparsed events INSERT: ' . $sql);
            }
            $id = $this->nextEventId++;
            $this->lastInsertId = $id;
            $serialized = stripslashes($m[2]);
            $this->eventRows[$id] = [
                'event_id' => $id,
                'event_priority' => (int) $m[1],
                'event_serialized' => $serialized,
            ];
            $this->eventHistory[] = $serialized;
            return;
        }

        if (preg_match('/^\s*DELETE\s+FROM\s+events\s+WHERE\s+event_id\s*=\s*(\d+)/i', $sql, $m)) {
            unset($this->eventRows[(int) $m[1]]);
            return;
        }

        if (preg_match('/^\s*UPDATE\s+player\s+SET\s+/i', $sql)) {
            if (!preg_match('/WHERE\s+player_id\s*=\s*(\d+)/i', $sql, $wm)) {
                throw new \RuntimeException('FakeGame: player UPDATE missing WHERE: ' . $sql);
            }
            $playerId = (int) $wm[1];
            if (!isset($this->players[$playerId])) {
                return;
            }
            $this->applyPlayerUpdate($playerId, $sql);
            return;
        }
    }

    private function applyPlayerUpdate(int $playerId, string $sql): void
    {
        if (preg_match("/deck_source\s*=\s*'((?:\\\\'|[^'])*)'/i", $sql, $m)) {
            $this->players[$playerId]['deck_source'] = stripslashes($m[1]);
        }
        if (preg_match("/player_outfit\s*=\s*'((?:\\\\'|[^'])*)'/i", $sql, $m)) {
            $this->players[$playerId]['player_outfit'] = stripslashes($m[1]);
        }
        if (preg_match('/outfit_card_id\s*=\s*(\d+)/i', $sql, $m)) {
            $this->players[$playerId]['outfit_card_id'] = (int) $m[1];
        }
        if (preg_match('/player_stash\s*=\s*(-?\d+)/i', $sql, $m)) {
            $this->players[$playerId]['player_stash'] = (int) $m[1];
        }
        if (preg_match('/player_bank_debt\s*=\s*(-?\d+)/i', $sql, $m)) {
            $this->players[$playerId]['player_bank_debt'] = (int) $m[1];
        }
        if (preg_match('/player_score\s*=\s*(-?\d+)/i', $sql, $m)) {
            $this->players[$playerId]['player_score'] = (int) $m[1];
        }
    }

    public function getUniqueValueFromDB(string $sql): mixed
    {
        if (preg_match(
            '/SELECT\s+COUNT\(\*\)\s+FROM\s+player\s+WHERE\s+deck_source\s+IS\s+NOT\s+NULL/i',
            $sql
        )) {
            $n = 0;
            foreach ($this->players as $row) {
                if ($row['deck_source'] !== null && $row['deck_source'] !== '') {
                    $n++;
                }
            }
            return $n;
        }

        if (preg_match(
            '/SELECT\s+deck_source\s+FROM\s+player\s+WHERE\s+player_id\s*=\s*(\d+)/i',
            $sql,
            $m
        )) {
            return $this->players[(int) $m[1]]['deck_source'] ?? null;
        }

        if (preg_match(
            '/SELECT\s+player_stash\s+FROM\s+player\s+WHERE\s+player_id\s*=\s*(\d+)/i',
            $sql,
            $m
        )) {
            $id = (int) $m[1];
            return (int) ($this->players[$id]['player_stash'] ?? 0);
        }

        if (preg_match(
            '/SELECT\s+player_bank_debt\s+FROM\s+player\s+WHERE\s+player_id\s*=\s*(\d+)/i',
            $sql,
            $m
        )) {
            $id = (int) $m[1];
            return (int) ($this->players[$id]['player_bank_debt'] ?? 0);
        }

        if (preg_match(
            '/SELECT\s+outfit_card_id\s+FROM\s+player\s+WHERE\s+player_id\s*=\s*(\d+)/i',
            $sql,
            $m
        )) {
            $id = (int) $m[1];
            return (int) ($this->players[$id]['outfit_card_id'] ?? 0);
        }

        if (preg_match('/SELECT\s+MIN\(event_priority\)\s+FROM\s+events/i', $sql)) {
            if ($this->eventRows === []) {
                return null;
            }
            return min(array_column($this->eventRows, 'event_priority'));
        }

        return null;
    }

    public function getObjectFromDB(string $sql): ?array
    {
        if (preg_match(
            '/SELECT\s+card_serialized\s+FROM\s+card\s+WHERE\s+card_id\s*=\s*(\d+)/i',
            $sql,
            $m
        )) {
            $id = (int) $m[1];
            if (!isset($this->cardRows[$id]) || $this->cardRows[$id]['card_serialized'] === null) {
                return null;
            }
            return ['card_serialized' => $this->cardRows[$id]['card_serialized']];
        }

        if (preg_match(
            '/SELECT\s+deck_source\s+FROM\s+player\s+WHERE\s+player_id\s*=\s*(\d+)/i',
            $sql,
            $m
        )) {
            $id = (int) $m[1];
            return ['deck_source' => $this->players[$id]['deck_source'] ?? null];
        }

        if (preg_match(
            '/SELECT\s+deck_source,\s*outfit_card_id\s+FROM\s+player\s+WHERE\s+player_id\s*=\s*(\d+)/i',
            $sql,
            $m
        )) {
            $id = (int) $m[1];
            $row = $this->players[$id] ?? null;
            if ($row === null) {
                return null;
            }
            return [
                'deck_source' => $row['deck_source'],
                'outfit_card_id' => $row['outfit_card_id'],
            ];
        }

        if (preg_match(
            '/SELECT\s+player_stash,\s*player_bank_debt\s+FROM\s+player\s+WHERE\s+player_id\s*=\s*(\d+)/i',
            $sql,
            $m
        )) {
            $id = (int) $m[1];
            $row = $this->players[$id] ?? null;
            if ($row === null) {
                return null;
            }
            return [
                'player_stash' => (int) ($row['player_stash'] ?? 0),
                'player_bank_debt' => (int) ($row['player_bank_debt'] ?? 0),
            ];
        }

        // WHY: JobTrait::getPlayerStash uses getObjectFromDB (array row), not getUniqueValueFromDB.
        if (preg_match(
            '/SELECT\s+player_stash\s+FROM\s+player\s+WHERE\s+player_id\s*=\s*(\d+)/i',
            $sql,
            $m
        )) {
            $id = (int) $m[1];
            $row = $this->players[$id] ?? null;
            if ($row === null) {
                return null;
            }

            return ['player_stash' => (int) ($row['player_stash'] ?? 0)];
        }

        if (preg_match('/SELECT\s+event_id\s+AS\s+id,\s*event_serialized\s+AS\s+json\s+FROM\s+events/i', $sql)) {
            $runImmediately = str_contains($sql, 'runImmediately');
            $rows = array_values($this->eventRows);
            usort(
                $rows,
                static fn(array $a, array $b): int =>
                    [$a['event_priority'], $a['event_id']] <=> [$b['event_priority'], $b['event_id']]
            );
            foreach ($rows as $row) {
                if ($runImmediately && !str_contains($row['event_serialized'], 'runImmediately";b:1')) {
                    continue;
                }
                return ['id' => $row['event_id'], 'json' => $row['event_serialized']];
            }
            return null;
        }

        return null;
    }

    // WHY: real Game.php calls getCollectionFromDb; BGA Table also exposes getCollectionFromDB.
    // On Windows PHP method names are case-insensitive, so only one implementation is allowed.
    public function getCollectionFromDb(string $sql): array
    {
        if (preg_match(
            '/SELECT\s+player_id,\s*deck_source\s+FROM\s+player\s+WHERE\s+deck_source\s+IS\s+NOT\s+NULL/i',
            $sql
        )) {
            $out = [];
            foreach ($this->players as $id => $row) {
                if ($row['deck_source'] !== null && $row['deck_source'] !== '') {
                    $out[$id] = [
                        'player_id' => $id,
                        'deck_source' => $row['deck_source'],
                    ];
                }
            }
            return $out;
        }

        if (preg_match('/SELECT\s+event_serialized\s+AS\s+json\s+FROM\s+events/i', $sql)) {
            $rows = array_values($this->eventRows);
            usort(
                $rows,
                static fn(array $a, array $b): int =>
                    [$a['event_priority'], $a['event_id']] <=> [$b['event_priority'], $b['event_id']]
            );
            $out = [];
            foreach ($rows as $row) {
                if (str_contains($sql, 'EventTransition')
                    && !str_contains($row['event_serialized'], 'EventTransition')
                ) {
                    continue;
                }
                $out[] = ['json' => $row['event_serialized']];
            }
            return $out;
        }

        if (preg_match('/SELECT\s+player_id\s+id,\s*player_id,/i', $sql)) {
            $out = [];
            foreach ($this->players as $id => $row) {
                $out[$id] = [
                    'id' => $id,
                    'player_id' => $id,
                    'score' => $row['player_score'],
                    'no' => $row['player_no'],
                    'color' => $row['player_color'],
                    'name' => $row['player_name'],
                    'outfit' => $row['player_outfit'],
                    'deck_source' => $row['deck_source'],
                    'outfit_card_id' => $row['outfit_card_id'],
                    'stash' => $row['player_stash'],
                    'bank_debt' => $row['player_bank_debt'] ?? 0,
                ];
            }
            return $out;
        }

        return [];
    }

    public function applyDbUpgradeToAllDB(string $sql): void
    {
        $this->dbUpgrades[] = $sql;
    }

    // --- Methods mirrored from real Game.php (FakeGame replaces that file) ---

    public function getGameProgression()
    {
        $players = $this->loadPlayersBasicInfos();
        $total = count($players);
        if ($total === 0) {
            return 0;
        }

        $chosen = (int) $this->getUniqueValueFromDB(
            "SELECT COUNT(*) FROM player WHERE deck_source IS NOT NULL AND deck_source <> ''"
        );

        return (int) floor(($chosen / $total) * 100);
    }

    public function upgradeTableDb($from_version)
    {
        // Unreleased: schema lives in dbmodel.sql only.
    }

    public function getAllDatas(): array
    {
        $result = [];
        $currentPlayerId = (int) $this->getCurrentPlayerId();

        $result['players'] = $this->getCollectionFromDb(
            "SELECT player_id id, player_id, player_score score, player_no no, " .
            "player_color color, player_name name, player_outfit outfit, deck_source, " .
            "outfit_card_id, player_stash stash, " .
            "player_bank_debt bank_debt FROM player"
        );

        $choosingStartingDudes = $this->isChoosingStartingDudes();

        foreach ($result['players'] as $playerId => $player) {
            $playerId = (int) $playerId;
            $deckId = null;
            $gang = null;
            if (!empty($player['deck_source'])) {
                $deck = json_decode($player['deck_source']);
                if ($deck !== null) {
                    $deckId = $deck->id ?? null;
                    $gang = $deck->gang ?? null;
                }
            }
            $result['players'][$playerId]['deck_id'] = $deckId;
            $result['players'][$playerId]['gang'] = $gang;
            $stash = (int) ($player['stash'] ?? 0);
            if ($choosingStartingDudes && !empty($player['outfit_card_id'])) {
                $outfitCard = $this->getCardObjectFromDb((int) $player['outfit_card_id']);
                if ($outfitCard instanceof Outfit) {
                    $stash = (int) ($outfitCard->Wealth ?? $stash);
                }
            }
            $result['players'][$playerId]['stash'] = $stash;
            $result['players'][$playerId]['bank_debt'] = (int) ($player['bank_debt'] ?? 0);
            $result['players'][$playerId]['influence'] = $choosingStartingDudes
                ? 0
                : $this->getTotalInfluenceForPlayer($playerId);
            $result['players'][$playerId]['control'] = $choosingStartingDudes
                ? 0
                : $this->getTotalControlForPlayer($playerId);
            $result['players'][$playerId]['deckCount'] = (int) $this->cards->countCardsInLocation(
                $this->getPlayerDeckName($playerId)
            );
            $result['players'][$playerId]['discard'] = $this->getCardPropertiesInPlayerDiscard($playerId);
            $result['players'][$playerId]['bootHill'] = $this->getCardPropertiesInPlayerBootHill($playerId);
            unset($result['players'][$playerId]['deck_source']);
        }

        $result['outfits'] = $this->outfits;
        $result['starterDecks'] = array_map(
            static fn($deck) => [
                'id' => $deck->id,
                'name' => $deck->name,
                'gang' => $deck->gang,
                'outfit' => $deck->outfit,
            ],
            $this->getVisibleStarterDeckCatalog()
        );
        $result['homeCards'] = $this->getCardPropertiesAtHomes();
        $result['streetCards'] = $this->getCardPropertiesOnStreets();
        $result['outOfTownCards'] = $this->getCardPropertiesOutOfTown();
        $result['townSquareCards'] = $this->getCardPropertiesAtTownSquare();
        $result['deedOccupants'] = $this->getCardPropertiesAtDeeds();
        $result['hand'] = $choosingStartingDudes
            ? $this->getStartingChoiceHandForPlayer($currentPlayerId)
            : $this->getCardPropertiesInPlayerHand($currentPlayerId);
        $result['gamblingHand'] = $this->getCardPropertiesInGamblingHand($currentPlayerId);
        $result['dealer'] = (int) $this->globals->get(self::DEALER, 0);
        $result['day'] = (int) $this->globals->get(self::DAY, 0);
        $result['phase'] = (string) $this->globals->get(self::PHASE, self::PHASE_SELECTING_STARTING_GANG);
        $result['ante'] = (int) $this->globals->get(self::ANTE, 0);
        // Mirrors Game::getAllDatas: Job role icons survive reconnect.
        $result['jobLeaderId'] = (int) $this->globals->get(self::JOB_LEADER_ID, 0);
        $result['jobMarkId'] = (int) $this->globals->get(self::JOB_MARK_ID, 0);
        $result['current_player_id'] = $currentPlayerId;

        return $result;
    }

    /**
     * @return list<object>
     */
    public function getStarterDeckCatalog(): array
    {
        $catalog = json_decode(StarterDecks::$decksJson);
        if ($catalog === null || !isset($catalog->decks) || !is_array($catalog->decks)) {
            return [];
        }

        return array_values($catalog->decks);
    }

    /**
     * @return list<object>
     */
    public function getVisibleStarterDeckCatalog(): array
    {
        return array_values(array_filter(
            $this->getStarterDeckCatalog(),
            static fn($deck) => empty($deck->hidden)
        ));
    }

    /**
     * @return list<object>
     */
    public function getRandomAssignableStarterDeckCatalog(): array
    {
        $unique = [];
        $seenIds = [];
        foreach ($this->getVisibleStarterDeckCatalog() as $deck) {
            $id = (string) ($deck->id ?? '');
            if ($id === '' || isset($seenIds[$id])) {
                continue;
            }
            $seenIds[$id] = true;
            $unique[] = $deck;
        }

        return $unique;
    }

    public function findStarterDeckById(string $deckId): ?object
    {
        foreach ($this->getStarterDeckCatalog() as $deck) {
            if (($deck->id ?? null) === $deckId) {
                return $deck;
            }
        }

        return null;
    }

    public function isChoosingStartingDudes(): bool
    {
        return (int) $this->gamestate->getCurrentMainStateId() === States::CHOOSE_STARTING_DUDES;
    }

    public function getStartingChoiceHandForPlayer(int $playerId): array
    {
        $cards = [];
        $home = $this->getPlayerHomeName($playerId);
        foreach ($this->cards->getCardsInLocation($home) as $row) {
            $card = $this->getCardObjectFromDb((int) $row['id']);
            if ($card instanceof Dude) {
                $cards[] = $card->getPropertyArray($this);
            }
        }

        return array_merge($cards, $this->getCardPropertiesInPlayerHand($playerId));
    }

    public function getCardPropertiesAtHomes(): array
    {
        $hideUnrevealedDudes = $this->isChoosingStartingDudes();
        $cards = [];
        $players = $this->loadPlayersBasicInfos();
        foreach (array_keys($players) as $playerId) {
            $location = $this->getPlayerHomeName((int) $playerId);
            foreach ($this->cards->getCardsInLocation($location) as $row) {
                $card = $this->getCardObjectFromDb((int) $row['id']);
                if ($hideUnrevealedDudes && $card instanceof Dude) {
                    continue;
                }
                $cards[] = $card->getPropertyArray($this);
            }
        }

        return $cards;
    }

    public function getCardPropertiesOnStreets(): array
    {
        $cards = [];
        $players = $this->loadPlayersBasicInfos();
        foreach (array_keys($players) as $playerId) {
            $playerId = (int) $playerId;
            foreach (
                [
                    $this->getPlayerStreetLeftName($playerId),
                    $this->getPlayerStreetRightName($playerId),
                ] as $location
            ) {
                foreach ($this->cards->getCardsInLocation($location) as $row) {
                    $card = $this->getCardObjectFromDb((int) $row['id']);
                    $props = $card->getPropertyArray($this);
                    $props['streetSide'] = str_starts_with($location, 'StreetLeft-') ? 'left' : 'right';
                    $cards[] = $props;
                }
            }
        }

        return $cards;
    }

    public function getCardPropertiesOutOfTown(): array
    {
        $cards = [];
        $players = $this->loadPlayersBasicInfos();
        foreach (array_keys($players) as $playerId) {
            $playerId = (int) $playerId;
            $location = $this->getPlayerOutOfTownName($playerId);
            foreach ($this->cards->getCardsInLocation($location) as $row) {
                $card = $this->getCardObjectFromDb((int) $row['id']);
                $props = $card->getPropertyArray($this);
                $props['streetSide'] = 'outOfTown';
                $cards[] = $props;
            }
        }

        return $cards;
    }

    public function getCardPropertiesAtTownSquare(): array
    {
        $cards = [];
        foreach ($this->cards->getCardsInLocation(self::LOCATION_TOWN_SQUARE) as $row) {
            $card = $this->getCardObjectFromDb((int) $row['id']);
            $cards[] = $card->getPropertyArray($this);
        }

        return $cards;
    }

    public function getCardPropertiesAtDeeds(): array
    {
        $cards = [];
        $players = $this->loadPlayersBasicInfos();
        foreach (array_keys($players) as $playerId) {
            $playerId = (int) $playerId;
            foreach (
                [
                    $this->getPlayerStreetLeftName($playerId),
                    $this->getPlayerStreetRightName($playerId),
                    $this->getPlayerOutOfTownName($playerId),
                ] as $streetLocation
            ) {
                foreach ($this->cards->getCardsInLocation($streetLocation) as $row) {
                    $deedId = (int) $row['id'];
                    $deedSeat = $this->getDeedLocationName($deedId);
                    foreach ($this->cards->getCardsInLocation($deedSeat) as $occupantRow) {
                        $card = $this->getCardObjectFromDb((int) $occupantRow['id']);
                        $props = $card->getPropertyArray($this);
                        $props['deedId'] = $deedId;
                        $cards[] = $props;
                    }
                }
            }
        }

        return $cards;
    }

    public function getCardPropertiesInPlayerHand(int $playerId): array
    {
        if ($playerId <= 0) {
            return [];
        }

        // Mirrors Game: hand cards carry `effectiveCost` when a cost reduction applies.
        $cards = [];
        foreach ($this->cards->getCardsInLocation($this->getPlayerHandName($playerId)) as $row) {
            $card = $this->getCardObjectFromDb((int) ($row['id'] ?? $row['card_id'] ?? 0));
            $cards[] = $card->getHandPropertyArray($this, $playerId);
        }

        return $cards;
    }

    public function notifyHandCostsChangedForPlayer(int $playerId): void
    {
        if ($playerId <= 0) {
            return;
        }

        $costs = [];
        foreach ($this->getCardPropertiesInPlayerHand($playerId) as $props) {
            $costs[] = [
                'id' => (int) $props['id'],
                'effectiveCost' => $props['effectiveCost'] ?? null,
            ];
        }
        if ($costs === []) {
            return;
        }

        $this->notifyPlayer($playerId, 'handCostsChanged', '', ['costs' => $costs]);
    }

    public function notifyAllPlayersHandCostsChanged(): void
    {
        foreach (array_keys($this->loadPlayersBasicInfos()) as $playerId) {
            $this->notifyHandCostsChangedForPlayer((int) $playerId);
        }
    }

    public function getCardPropertiesInGamblingHand(int $playerId): array
    {
        return $this->getCardPropertiesInNamedLocation($this->getPlayerGamblingHandName($playerId), $playerId);
    }

    public function getCardPropertiesInPlayerDiscard(int $playerId): array
    {
        return $this->getCardPropertiesInNamedLocation($this->getPlayerDiscardName($playerId), $playerId);
    }

    public function getCardPropertiesInPlayerBootHill(int $playerId): array
    {
        return $this->getCardPropertiesInNamedLocation($this->getPlayerBootHillName($playerId), $playerId);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function getCardPropertiesInNamedLocation(string $location, int $playerId): array
    {
        if ($playerId <= 0) {
            return [];
        }

        $cards = [];
        foreach ($this->cards->getCardsInLocation($location) as $row) {
            $card = $this->getCardObjectFromDb((int) ($row['id'] ?? $row['card_id'] ?? 0));
            $cards[] = $card->getPropertyArray($this);
        }

        return $cards;
    }

    /**
     * @return array<int, int>
     */
    public function getPendingCoreDeeds(): array
    {
        $raw = $this->globals->get(self::PENDING_CORE_DEEDS, '{}');
        if (!is_string($raw) || $raw === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return [];
        }

        $out = [];
        foreach ($decoded as $playerId => $cardId) {
            $cardId = (int) $cardId;
            if ($cardId > 0) {
                $out[(int) $playerId] = $cardId;
            }
        }

        return $out;
    }

    public function setPendingCoreDeed(int $playerId, int $cardId): void
    {
        $pending = $this->getPendingCoreDeeds();
        if ($cardId > 0) {
            $pending[$playerId] = $cardId;
        } else {
            unset($pending[$playerId]);
        }
        $this->globals->set(self::PENDING_CORE_DEEDS, json_encode($pending));
    }

    // Deck naming stubs — DeckTraitHost overrides with real DeckTrait.
    public function getDeedLocationName(int $deedId): string
    {
        return 'Deed-' . $deedId;
    }

    public function getPlayerHomeName(int $playerId): string
    {
        return 'Home-' . $playerId;
    }

    public function getPlayerDeckName(int $playerId): string
    {
        return 'Deck-' . $playerId;
    }

    public function getPlayerDiscardName(int $playerId): string
    {
        return 'Discard-' . $playerId;
    }

    public function getPlayerBootHillName(int $playerId): string
    {
        return 'BootHill-' . $playerId;
    }

    public function getPlayerHandName(int $playerId): string
    {
        return 'Hand-' . $playerId;
    }

    public function getPlayerGamblingHandName(int $playerId): string
    {
        return 'GamblingHand-' . $playerId;
    }

    public function getPlayerStreetLeftName(int $playerId): string
    {
        return 'StreetLeft-' . $playerId;
    }

    public function getPlayerStreetRightName(int $playerId): string
    {
        return 'StreetRight-' . $playerId;
    }

    public function getPlayerOutOfTownName(int $playerId): string
    {
        return 'OutOfTown-' . $playerId;
    }

    public function getCardClassName(string $cardCode): string
    {
        $set = match (substr($cardCode, 0, 2)) {
            '24' => 'dt2',
            default => 'dt2',
        };

        return "\\Bga\\Games\\doomtown\\cards\\{$set}\\_{$cardCode}";
    }

    public function instantiateCard(string $cardCode, ?int $id = null): Card
    {
        $className = $this->getCardClassName($cardCode);
        /** @var Card $card */
        $card = new $className();
        if ($id !== null) {
            $card->Id = $id;
        }

        return $card;
    }

    public function getCardObjectFromDb(int $cardId): Card
    {
        $data = $this->getObjectFromDB("SELECT card_serialized FROM card WHERE card_id = {$cardId}");
        if ($data === null) {
            throw new \Bga\GameFramework\SystemException("Card {$cardId} could not be unserialized");
        }
        $card = unserialize($data['card_serialized']);
        if (!$card instanceof Card) {
            throw new \Bga\GameFramework\SystemException("Card {$cardId} could not be unserialized");
        }

        $dirty = false;
        $row = $this->cards->getCard($cardId);
        if (is_array($row) && isset($row['location']) && (string) $row['location'] !== '') {
            $deckLocation = (string) $row['location'];
            if ($card->Location !== $deckLocation) {
                $card->Location = $deckLocation;
                $dirty = true;
            }
        }

        if ($card instanceof \Bga\Games\doomtown\cards\IHasActions && $card->Id > 0) {
            foreach ($card->getActions() as $action) {
                if (
                    $action instanceof \Bga\Games\doomtown\cards\actions\CardAction
                    && $action->OwnerId <= 0
                ) {
                    $card->updateActionOwnerIds($card->Id);
                    $dirty = true;
                    break;
                }
            }
        }

        if ($dirty) {
            $this->updateCardObjectInDb($card);
        }

        return $card;
    }

    public function updateCardObjectInDb(Card $card): void
    {
        $serialized = addslashes(serialize($card));
        $this->instanceDbQuery(
            "UPDATE card SET card_serialized = '{$serialized}' WHERE card_id = {$card->Id}"
        );
    }

    public function addCardCondition(Card $card, string $condition): bool
    {
        if ($card->hasCondition($condition)) {
            return false;
        }
        $card->addCondition($condition);
        $this->updateCardObjectInDb($card);
        $this->world->addCardToWorld($card);
        $this->notifyAllPlayers('cardConditionAdded', '', [
            'cardId' => $card->Id,
            'condition' => $condition,
            'conditions' => array_values($card->Conditions),
        ]);
        return true;
    }

    public function removeCardCondition(Card $card, string $condition): bool
    {
        if (!$card->hasCondition($condition)) {
            return false;
        }
        $card->removeCondition($condition);
        $this->updateCardObjectInDb($card);
        $this->world->addCardToWorld($card);
        $this->notifyAllPlayers('cardConditionRemoved', '', [
            'cardId' => $card->Id,
            'condition' => $condition,
            'conditions' => array_values($card->Conditions),
        ]);
        return true;
    }

    /** @return list<array{channel:string,type:string,message:string,args:array}> */
    public function notifsOfType(string $type): array
    {
        return array_values(array_filter(
            $this->notify->messages,
            fn(array $m) => $m['type'] === $type
        ));
    }

    /**
     * Minimal `$this->bga->playerScore` / `tableOptions` stubs.
     * tableOptions defaults to Player Chosen so existing setup tests keep the picker path.
     */
    private function makeFakeBga(): object
    {
        $host = $this;

        return new class($host) {
            public object $playerScore;
            public object $tableOptions;

            public function __construct(Game $host)
            {
                $this->tableOptions = new class {
                    /** @var array<int, int|null> */
                    public array $values = [
                        Game::OPTIONS_PLAYER_DECKS => Game::OPTIONS_PLAYER_DECKS_MANUAL,
                    ];

                    public function get(int $optionId): ?int
                    {
                        return $this->values[$optionId] ?? null;
                    }

                    public function set(int $optionId, ?int $value): void
                    {
                        $this->values[$optionId] = $value;
                    }
                };

                $this->playerScore = new class($host) {
                    public function __construct(private Game $host)
                    {
                    }

                    public function get(int $playerId): int
                    {
                        return (int) ($this->host->players[$playerId]['player_score'] ?? 0);
                    }

                    public function set(int $playerId, int $score): void
                    {
                        if (!isset($this->host->players[$playerId])) {
                            return;
                        }
                        $this->host->players[$playerId]['player_score'] = $score;
                    }
                };
            }
        };
    }
}
