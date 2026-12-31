<?php
/**
 *------
 * BGA framework: Gregory Isabelli & Emmanuel Colin & BoardGameArena
 * doomtown implementation : © BugLaden
 *
 * This code has been produced on the BGA studio platform for use on http://boardgamearena.com.
 * See http://en.boardgamearena.com/#!doc/Studio for more information.
 * -----
 *
 * Game.php
 *
 * This is the main file for your game logic.
 *
 * In this PHP file, you are going to defines the rules of the game.
 */
declare(strict_types=1);

namespace Bga\Games\doomtown;

use Bga\GameFramework\Components\Deck;
use Bga\Games\doomtown\cards\Deed;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\Outfit;
use Bga\GameFramework\Table;
use Bga\Games\doomtown\world\World;

class Game extends Table
{
    use DeckTrait;
    use LocationTrait;
    use ShootoutTrait;
    use JobTrait;
    use NightfallTrait;
    use StatesTrait;
    use FrameworkActionsTrait;
    use ArgumentsTrait;
    use ZombieTrait;
    use DebugTrait;

    // Game options (must match gameoptions.json)
    final const OPTIONS_PLAYER_DECKS = 101;
    final const OPTIONS_PLAYER_DECKS_MANUAL = 0;
    final const OPTIONS_PLAYER_DECKS_RANDOM_CORE = 1;
    // WHY: option 101 value 1 startcondition maxplayers must equal the unique
    // visible starter count. Raise it in gameoptions.json when more starters unhide.

    // Card locations (Deck component + Card->Location)
    final const LOCATION_TOWN_SQUARE = 'Town Square';
    final const LOCATION_HAND = 'hand';

    // Conditions (7s5s pattern — hover stamps on cards, not Condition Action cards)
    // WHY: Surfaces The Sloane Gang Noon boot on the Dude until Nightfall resolves.
    final const SLOANE_GANG_CONDITION = 'The Sloane Gang (Town Square at Nightfall)';
    // WHY: Same word as the printed Rowdy keyword — control uses bullets; Ike clears after Production.
    final const ROWDY_CONDITION = 'Rowdy';
    // WHY: Jacqueline (_24103) can become a stud during Job posse formation, before any
    // Shootout panel exists — the hover Condition is the only visible cue until then.
    final const STUD_UNTIL_END_CONDITION = 'Stud until the end of the shootout';
    // WHY: Surfaces Charlie's Place (_24116) ±2 bullets on the Dude's hover until Nightfall.
    final const CHARLIES_PLACE_PLUS_BULLETS_CONDITION = "Charlie's Place (+2 bullets until Nightfall)";
    final const CHARLIES_PLACE_MINUS_BULLETS_CONDITION = "Charlie's Place (-2 bullets until Nightfall)";
    // WHY: Surfaces Hiding in the Shadows (_24226) Shootout immunity on the Dude's hover until Nightfall.
    final const HIDING_IN_THE_SHADOWS_CONDITION = 'Hiding in the Shadows (cannot be targeted or affected by opposing Shootout abilities)';
    final const PINNED_DOWN_CONDITION = 'Pinned Down (must be selected as first casualty; -3 bullets if chosen as shooter)';
    // WHY: Surfaces The Orphanage (_24111) −1 CP / +2 production on affected deeds until after next Production.
    final const ORPHANAGE_CONDITION = 'The Orphanage (-1 control, +2 production until after the next Production phase)';

    // Globals
    final const DEALER = 'dealer';
    /** @var string Current day number (starts at 0 during setup). */
    final const DAY = 'day';
    /** @var string Current phase name shown on the Town Square. */
    final const PHASE = 'phase';
    final const PHASE_SELECTING_STARTING_GANG = 'Selecting Starting Gang';
    final const PHASE_GAMBLIN = "Gamblin'";
    final const PHASE_PRODUCTION = 'Production';
    final const PHASE_UPKEEP = 'Upkeep';
    final const PHASE_HIGH_NOON = 'High Noon';
    final const PHASE_SUNDOWN = 'Sundown';
    final const PHASE_NIGHTFALL = 'Nightfall';
    /** @var string Ghost Rock currently in the Gamblin' pot (Town Square ante). */
    final const ANTE = 'ante';
    /** @var string JSON map playerId => pending core deed card id */
    final const PENDING_CORE_DEEDS = 'pending_core_deeds';
    /** @var string 1 after public starting-gang reveals have been sent */
    final const STARTING_GANGS_REVEALED = 'starting_gangs_revealed';
    /**
     * Player id to resume from during UPKEEP_CHECK (0 = start at Dealer).
     * Stays set while that player is in UPKEEP_DISCARD_DUDES so the pass re-checks them.
     */
    final const UPKEEP_CHECK_PLAYER = 'upkeep_check_player';
    /**
     * Player id currently resolving Nightfall steps (0 = start at Dealer next).
     * Set while that player is in discard / refill / unboot / refresh.
     */
    final const NIGHTFALL_PLAYER = 'nightfall_player';
    /**
     * Consecutive High Noon passes. Resets when anyone takes a Noon play.
     * When it reaches the player count, High Noon ends.
     */
    final const PASS_COUNT = 'passCount';
    /**
     * Action id chosen during HIGH_NOON_ACTIN_CHOOSE_ACTION ('' = none).
     */
    final const CHOSEN_ACTION = 'chosenAction';
    /**
     * Dude card id chosen during HIGH_NOON_MOVE_SELECT_DUDE (0 = none).
     */
    final const MOVE_DUDE_CARD_ID = 'move_dude_card_id';
    /**
     * Goods card id chosen during HIGH_NOON_BUY_GOODS_SELECT_GOODS (0 = none).
     */
    final const BUY_GOODS_CARD_ID = 'buy_goods_card_id';
    /**
     * Spell card id chosen during HIGH_NOON_LEARN_SPELL_SELECT_SPELL (0 = none).
     */
    final const LEARN_SPELL_CARD_ID = 'learn_spell_card_id';
    /**
     * Gadget card id chosen during HIGH_NOON_INVENT_GADGET_SELECT_GADGET (0 = none).
     */
    final const INVENT_GADGET_CARD_ID = 'invent_gadget_card_id';
    /**
     * Mad Scientist Dude id chosen during HIGH_NOON_INVENT_GADGET_SELECT_INVENTOR (0 = none).
     */
    final const INVENT_GADGET_INVENTOR_ID = 'invent_gadget_inventor_id';
    /**
     * Anchor Dude id that picked the Trade Goods location (0 = none).
     */
    final const TRADE_DUDE_A_ID = 'trade_dude_a_id';
    /**
     * Play location locked for the current Trade Goods Noon play ('' = none).
     * All of the actor's Dudes here may exchange goods (DT2e 4.3).
     */
    final const TRADE_LOCATION = 'trade_location';
    /**
     * How many goods have been moved during the current Trade Goods Noon play.
     * Done requires ≥1; Cancel only before the first move.
     */
    final const TRADE_MOVES_THIS_PLAY = 'trade_moves_this_play';
    /**
     * JSON list of goods ids already moved by Trade Goods Noon plays this turn
     * (DT2e 4.3: a goods cannot be traded more than once in a turn).
     */
    final const TRADED_GOODS_THIS_TURN = 'traded_goods_this_turn';
    /** Dude id chosen as Call Out leader (0 = none). */
    final const CALL_OUT_LEADER_ID = 'call_out_leader_id';
    /** Dude id chosen as Call Out mark (0 = none). */
    final const CALL_OUT_MARK_ID = 'call_out_mark_id';
    /**
     * Card-effect callout (Bass Reeves _24077): Dude id whose effect boots and moves the leader to
     * an adjacent mark's location if the callout is accepted (0 = none). Consumed at SHOOTOUT_BEGIN.
     */
    final const CALL_OUT_MOVE_LEADER_SOURCE_ID = 'call_out_move_leader_source_id';
    /** 1 while a Job is in progress (may nest a shootout). */
    final const JOB_ACTIVE = 'job_active';
    /** 1 if the current Job succeeded. */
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
    /** JSON list of leader-posse Dude ids that booted to join (unboot if they leave the posse). */
    final const JOB_JOIN_BOOTED = 'job_join_booted';
    /** 1 while a shootout is in progress (panel + posse globals live). */
    final const SHOOTOUT_ACTIVE = 'shootout_active';
    /** Play location key where the shootout is taking place. */
    final const SHOOTOUT_LOCATION = 'shootout_location';
    final const SHOOTOUT_LEADER_PLAYER_ID = 'shootout_leader_player_id';
    final const SHOOTOUT_MARK_PLAYER_ID = 'shootout_mark_player_id';
    final const SHOOTOUT_LEADER_DUDE_ID = 'shootout_leader_dude_id';
    final const SHOOTOUT_MARK_DUDE_ID = 'shootout_mark_dude_id';
    /** Player who issued the Noon callout — resumes High Noon after the shootout. */
    final const SHOOTOUT_CALLER_PLAYER_ID = 'shootout_caller_player_id';
    /** Consecutive Shootout-play passes (same idea as High Noon PASS_COUNT). */
    final const SHOOTOUT_PASS_COUNT = 'shootout_pass_count';
    /**
     * Target Dude id for the active Shootout card Action (e.g. Soul Blast).
     * 0 = none.
     */
    final const SHOOTOUT_ABILITY_TARGET_ID = 'shootout_ability_target_id';
    /**
     * Card id currently revealed as a pull awaiting finishPull (0 = none).
     */
    final const PULL_CARD_ID = 'pull_card_id';
    /**
     * Dude id offered a post-Hex-cast React (e.g. Dave _24086). 0 = none.
     */
    /** 7s5s TRANSITION_SOURCE_ID — card that owns the React currently offered. */
    final const TRANSITION_SOURCE_ID = 'transitionSourceId';
    /** 7s5s TRANSITION_INTERNAL_ID — React ability id currently offered. */
    final const TRANSITION_INTERNAL_ID = 'transitionInternalId';
    /** 7s5s TRANSITION_CONTEXT_ID — per-trigger card id (Gazette: the dude whose bounty rose). */
    final const TRANSITION_CONTEXT_ID = 'transitionContextId';
    /** Where PLAY_REACT_EVENTS resumes after the React window closes. */
    final const REACT_RESUME = 'reactResume';
    final const REACT_RESUME_HIGH_NOON_AFTER_PLAY = 'highNoonAfterPlay';
    final const REACT_RESUME_SHOOTOUT_BEGIN = 'shootoutBegin';
    final const REACT_RESUME_JOB_SHOOTOUT_BEGIN = 'jobShootoutBegin';
    final const REACT_RESUME_SHOOTOUT_FORM_POSSE = 'shootoutFormPosse';
    final const REACT_RESUME_JOB_FORM_POSSE = 'jobFormPosse';
    final const REACT_RESUME_SHOOTOUT_PLAYS_AFTER_PLAY = 'shootoutPlaysAfterPlay';
    final const REACT_RESUME_SHOOTOUT_RESOLUTION_AFTER_PLAY = 'shootoutResolutionAfterPlay';
    /** 1 when a Shootout play ended the fight by ability before a React window. */
    final const REACT_RESUME_SHOOTOUT_ENDED = 'reactResumeShootoutEnded';

    final const SHOOTOUT_HEX_CAST_REACT_DUDE_ID = 'shootout_hex_cast_react_dude_id';
    /**
     * Hex id pending discard for the post-cast React. 0 = none.
     */
    final const SHOOTOUT_HEX_CAST_REACT_HEX_ID = 'shootout_hex_cast_react_hex_id';
    /**
     * 1 = all dudes in the shootout count as Draw for this round (Dave React).
     */
    final const SHOOTOUT_ALL_DRAW_ROUND = 'shootout_all_draw_round';
    /**
     * JSON list of Dude ids that count as Stud until the end of this shootout
     * (e.g. Jacqueline _24103). Survives rounds; cleared in clearShootoutState.
     */
    final const SHOOTOUT_STUD_UNTIL_END = 'shootout_stud_until_end';
    /**
     * JSON list of Dude ids that count as Draw until the end of this shootout
     * (e.g. Sun in Yer Eyes _24221). Survives rounds; cleared in clearShootoutState.
     * Last-applied vs STUD_UNTIL_END: marking one drops the other.
     */
    final const SHOOTOUT_DRAW_UNTIL_END = 'shootout_draw_until_end';
    final const SHOOTOUT_PINNED_DOWN_DUDES = 'shootout_pinned_down_dudes';
    /** JSON list of CardAction ids spent this shootout (Repeat, once per shootout). Cleared at shootout end. */
    final const SHOOTOUT_REPEAT_SPENT = 'shootout_repeat_spent';
    /** JSON list of Dude ids in the leader's posse. */
    final const SHOOTOUT_LEADER_POSSE = 'shootout_leader_posse';
    /** JSON list of Dude ids in the mark's posse. */
    final const SHOOTOUT_MARK_POSSE = 'shootout_mark_posse';
    /** JSON list of Dude ids who booted specifically to join the current shootout posse (refunded on leave). */
    final const SHOOTOUT_JOIN_BOOTED_IDS = 'shootout_join_booted_ids';
    /** Which posse is being formed: leader|mark|''. */
    final const SHOOTOUT_FORMING_SIDE = 'shootout_forming_side';
    /** Dude id chosen as the leader's shooter this round. */
    final const SHOOTOUT_LEADER_SHOOTER_ID = 'shootout_leader_shooter_id';
    /** Dude id chosen as the mark's shooter this round. */
    final const SHOOTOUT_MARK_SHOOTER_ID = 'shootout_mark_shooter_id';
    /** Which side is choosing a shooter: leader|mark|''. */
    final const SHOOTOUT_CHOOSING_SHOOTER_SIDE = 'shootout_choosing_shooter_side';
    /** Stud bonus for the leader's posse this round. */
    final const SHOOTOUT_LEADER_STUD_BONUS = 'shootout_leader_stud_bonus';
    /** Draw bonus for the leader's posse this round. */
    final const SHOOTOUT_LEADER_DRAW_BONUS = 'shootout_leader_draw_bonus';
    /** Stud bonus for the mark's posse this round. */
    final const SHOOTOUT_MARK_STUD_BONUS = 'shootout_mark_stud_bonus';
    /** Draw bonus for the mark's posse this round. */
    final const SHOOTOUT_MARK_DRAW_BONUS = 'shootout_mark_draw_bonus';
    /** JSON list of player ids who already used their draw bonus this round. */
    final const SHOOTOUT_DRAW_BONUS_USED = 'shootout_draw_bonus_used';
    /** Player id who won this round (0 if identical hands / no winner). */
    final const SHOOTOUT_ROUND_WINNER_ID = 'shootout_round_winner_id';
    /** Player id who lost this round (0 if identical hands / no loser). */
    final const SHOOTOUT_ROUND_LOSER_ID = 'shootout_round_loser_id';
    /** Remaining casualties the active casualty side must still cover. */
    final const SHOOTOUT_CASUALTIES_REMAINING = 'shootout_casualties_remaining';
    /** Casualties the leader still owes this round. */
    final const SHOOTOUT_LEADER_CASUALTIES = 'shootout_leader_casualties';
    /** Casualties the mark still owes this round. */
    final const SHOOTOUT_MARK_CASUALTIES = 'shootout_mark_casualties';
    /** Which side is resolving casualties or flee: leader|mark|''. */
    final const SHOOTOUT_ACTIVE_SIDE = 'shootout_active_side';
    /** Consecutive Resolution passes this round. */
    final const SHOOTOUT_RESOLUTION_PASS_COUNT = 'shootout_resolution_pass_count';
    final const SHOOTOUT_CHEATIN_RESOLUTION_USED_AGAINST = 'shootout_cheatin_resolution_used_against';
    /** JSON list of player ids who revealed a cheatin' hand during Gamblin' Lowball. */
    final const GAMBLIN_CHEATIN_PLAYERS = 'gamblin_cheatin_players';
    /**
     * JSON list of player ids whose Lowball hand is legal.
     * WHY snapshot: kept after Lowball hands are discarded for legality checks.
     */
    final const GAMBLIN_HAND_LEGAL = 'gamblin_hand_legal';
    /** 1 while Lowball hands are held for Cheatin' Resolutions before the winner is chosen. */
    final const GAMBLIN_LOWBALL_PENDING = 'gamblin_lowball_pending';
    /** JSON list of player ids whose current draw hand is considered legal by a card effect. */
    final const DRAW_HANDS_CONSIDERED_LEGAL = 'draw_hands_considered_legal';
    /** Dealer id before Lowball set the new Dealer — Gamblin' trait order starts here. */
    final const GAMBLIN_TRAIT_DEALER = 'gamblin_trait_dealer';
    /** JSON list of pending optional cheatin'-reveal trait offers. */
    final const CHEATIN_REVEAL_TRAIT_QUEUE = 'cheatin_reveal_trait_queue';
    /** 'gamblin' | 'shootout' — where the trait window must resume. */
    final const CHEATIN_REVEAL_TRAIT_CONTEXT = 'cheatin_reveal_trait_context';
    /**
     * JSON {dudeId, playerId} pending Ramiro (_24093) pay-or-discard after a posse join.
     * Empty string = none.
     */
    final const JOIN_POSSE_PAY_24093 = 'join_posse_pay_24093';
    /** Where play resumes after the Ramiro (_24093) choice window. */
    final const JOIN_POSSE_24093_RESUME = 'join_posse_24093_resume';
    final const RESUME_24093_SHOOTOUT_BEGIN_AFTER_LEADER = 'shootoutBeginAfterLeader';
    final const RESUME_24093_SHOOTOUT_BEGIN_AFTER_MARK = 'shootoutBeginAfterMark';
    final const RESUME_24093_SHOOTOUT_FORM_POSSE = 'shootoutFormPosse';
    final const RESUME_24093_JOB_BEGIN = 'jobBegin';
    final const RESUME_24093_JOB_FORM_POSSE = 'jobFormPosse';
    final const RESUME_24093_SHOOTOUT_PLAYS = 'shootoutPlays';
    /** Consecutive passes during Gamblin' Cheatin' Resolution window. */
    final const GAMBLIN_CHEATIN_RESOLUTION_PASS_COUNT = 'gamblin_cheatin_resolution_pass_count';
    /** JSON context for an in-progress Cheatin' Resolution card target selection. */
    final const CHEATIN_RESOLUTION_CONTEXT = 'cheatin_resolution_context';
    /** JSON context for an in-progress Point Blank (_24257) ace choice. */
    final const POINT_BLANK_CONTEXT = 'point_blank_context';
    /**
     * JSON map playerId => hand-rank delta applied this shootout round
     * (Resolution abilities). Cleared each reveal / shootout end.
     */
    final const SHOOTOUT_HAND_RANK_DELTAS = 'shootout_hand_rank_deltas';
    /** JSON list of player ids whose hand rank was modified this round. */
    final const SHOOTOUT_HAND_RANK_MODIFIED = 'shootout_hand_rank_modified';
    /**
     * 1 after a shootout draw-hand exchange this round (Quickdraw Handgun _24165).
     * WHY: Tommy (_24067) raises only on reveal. A later swap must not grant it.
     */
    final const SHOOTOUT_DRAW_HANDS_EXCHANGED = 'shootout_draw_hands_exchanged';
    /** JSON list of sides that already chose flee/fight this window (leader|mark). */
    final const SHOOTOUT_FLEE_DONE = 'shootout_flee_done';
    /**
     * Studio debug: JSON list of player ids whose next GamblingHand evaluates as
     * cheatin' even without duplicate suit+value. Sticky until cleared — not
     * consumed by availability checks (those re-evaluate often).
     */
    final const DEBUG_FORCE_CHEATIN_HANDS = 'debug_force_cheatin_hands';
    /**
     * Studio debug: JSON list of player ids whose next GamblingHand evaluates as
     * legal even with duplicate suit+value. Sticky until cleared — not consumed
     * by availability checks (those re-evaluate often). Opposite of
     * DEBUG_FORCE_CHEATIN_HANDS; setting one clears the other for that player.
     */
    final const DEBUG_FORCE_LEGAL_HANDS = 'debug_force_legal_hands';

    public World $world;

    /** BGA Deck component over the `card` table. */
    public Deck $cards;

    /**
     * @var array<string, array{id: string, name: string}>
     */
    public array $outfits = [];

    public function __construct()
    {
        parent::__construct();

        $this->initGameStateLabels([]);
        $this->cards = $this->deckFactory->createDeck('card');
        $this->world = new World($this);
        // Flatten each player's _private state args onto args for that client
        // (hand, stash, pending deed) so JS can read args.hand.
        $this->notify->alwaysMergePrivate();
    }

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

    protected function getAllDatas()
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
            // WHY 0 while choosingStartingDudes: hired dudes are already moved to
            // Home-{playerId} in DB, so computing live totals would leak picks on refresh.
            $result['players'][$playerId]['influence'] = $choosingStartingDudes
                ? 0
                : $this->getTotalInfluenceForPlayer($playerId);
            $result['players'][$playerId]['control'] = $choosingStartingDudes
                ? 0
                : $this->getTotalControlForPlayer($playerId);
            $result['players'][$playerId]['deckCount'] = (int) $this->cards->countCardsInLocation(
                $this->getPlayerDeckName($playerId)
            );
            // Public discard face-up for pile click UI (7s5s pattern).
            $result['players'][$playerId]['discard'] = $this->getCardPropertiesInPlayerDiscard($playerId);
            // Public Boot Hill (aced cards) for tombstone click UI.
            $result['players'][$playerId]['bootHill'] = $this->getCardPropertiesInPlayerBootHill($playerId);
            // Full deck lists are large; clients only need pick metadata until buildDecks.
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
        $result['dudeAttachments'] = $this->getCardPropertiesAttachedToDudes();
        $result['hand'] = $choosingStartingDudes
            ? $this->getStartingChoiceHandForPlayer($currentPlayerId)
            : $this->getCardPropertiesInPlayerHand($currentPlayerId);
        $result['gamblingHand'] = $this->getCardPropertiesInGamblingHand($currentPlayerId);
        $result['dealer'] = (int) $this->globals->get(self::DEALER, 0);
        $result['day'] = (int) $this->globals->get(self::DAY, 0);
        $result['phase'] = (string) $this->globals->get(self::PHASE, self::PHASE_SELECTING_STARTING_GANG);
        $result['ante'] = (int) $this->globals->get(self::ANTE, 0);
        $result['shootout'] = $this->getShootoutClientState();
        // Reconnect: leader icon survives refresh while a Job is in flight.
        $result['jobLeaderId'] = (int) $this->globals->get(self::JOB_LEADER_ID, 0);
        $result['jobMarkId'] = (int) $this->globals->get(self::JOB_MARK_ID, 0);
        $result['current_player_id'] = $currentPlayerId;

        return $result;
    }

    protected function setupNewGame($players, $options = [])
    {
        $gameinfos = $this->getGameinfos();
        $default_colors = $gameinfos['player_colors'];

        $query_values = [];
        foreach ($players as $player_id => $player) {
            $query_values[] = vsprintf("('%s', '%s', '%s', '%s', '%s')", [
                $player_id,
                array_shift($default_colors),
                $player["player_canal"],
                addslashes($player["player_name"]),
                addslashes($player["player_avatar"]),
            ]);
        }

        static::DbQuery(
            sprintf(
                "INSERT INTO player (player_id, player_color, player_canal, player_name, player_avatar) VALUES %s",
                implode(",", $query_values)
            )
        );

        $this->reattributeColorsBasedOnPreferences($players, $gameinfos["player_colors"]);
        $this->reloadPlayersBasicInfos();

        $this->globals->set(self::DAY, 0);
        $this->globals->set(self::PHASE, self::PHASE_SELECTING_STARTING_GANG);
        $this->globals->set(self::ANTE, 0);
        $this->globals->set(self::UPKEEP_CHECK_PLAYER, 0);
        $this->globals->set(self::NIGHTFALL_PLAYER, 0);
        $this->globals->set(self::PASS_COUNT, 0);
        $this->globals->set(self::CHOSEN_ACTION, '');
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
        $this->globals->set(self::JOB_ACTIVE, 0);
        $this->globals->set(self::JOB_SUCCESS, 0);
        $this->globals->set(self::JOB_ACTION_ID, '');
        $this->globals->set(self::JOB_CARD_ID, 0);
        $this->globals->set(self::JOB_LEADER_ID, 0);
        $this->globals->set(self::JOB_LEADER_PLAYER_ID, 0);
        $this->globals->set(self::JOB_MARK_ID, 0);
        $this->globals->set(self::JOB_MARK_PLAYER_ID, 0);
        $this->globals->set(self::JOB_MARK_LOCATION, '');
        $this->globals->set(self::JOB_FORM_STEP, 0);
        $this->globals->set(self::JOB_FORMING_SIDE, '');
        $this->globals->set(self::JOB_LEADER_POSSE, '[]');
        $this->globals->set(self::JOB_MARK_POSSE, '[]');
        $this->globals->set(self::JOB_JOIN_BOOTED, '[]');
        $this->globals->set(self::SHOOTOUT_ACTIVE, 0);
        $this->globals->set(self::SHOOTOUT_LOCATION, '');
        $this->globals->set(self::SHOOTOUT_LEADER_PLAYER_ID, 0);
        $this->globals->set(self::SHOOTOUT_MARK_PLAYER_ID, 0);
        $this->globals->set(self::SHOOTOUT_LEADER_DUDE_ID, 0);
        $this->globals->set(self::SHOOTOUT_MARK_DUDE_ID, 0);
        $this->globals->set(self::SHOOTOUT_CALLER_PLAYER_ID, 0);
        $this->globals->set(self::SHOOTOUT_PASS_COUNT, 0);
        $this->globals->set(self::SHOOTOUT_ABILITY_TARGET_ID, 0);
        $this->globals->set(self::PULL_CARD_ID, 0);
        $this->globals->set(self::TRANSITION_SOURCE_ID, 0);
        $this->globals->set(self::TRANSITION_INTERNAL_ID, '');
        $this->globals->set(self::TRANSITION_CONTEXT_ID, 0);
        $this->globals->set(self::REACT_RESUME, '');
        $this->globals->set(self::REACT_RESUME_SHOOTOUT_ENDED, 0);
        $this->globals->set(self::SHOOTOUT_HEX_CAST_REACT_DUDE_ID, 0);
        $this->globals->set(self::SHOOTOUT_HEX_CAST_REACT_HEX_ID, 0);
        $this->globals->set(self::SHOOTOUT_ALL_DRAW_ROUND, 0);
        $this->globals->set(self::SHOOTOUT_STUD_UNTIL_END, '[]');
        $this->globals->set(self::SHOOTOUT_DRAW_UNTIL_END, '[]');
        $this->globals->set(self::SHOOTOUT_PINNED_DOWN_DUDES, '[]');
        $this->globals->set(self::SHOOTOUT_REPEAT_SPENT, '[]');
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
        $this->globals->set(self::SHOOTOUT_CHEATIN_RESOLUTION_USED_AGAINST, '[]');
        $this->globals->set(self::GAMBLIN_CHEATIN_PLAYERS, '[]');
        $this->globals->set(self::GAMBLIN_HAND_LEGAL, '[]');
        $this->globals->set(self::GAMBLIN_LOWBALL_PENDING, 0);
        $this->globals->set(self::DRAW_HANDS_CONSIDERED_LEGAL, '[]');
        $this->globals->set(self::GAMBLIN_TRAIT_DEALER, 0);
        $this->globals->set(self::CHEATIN_REVEAL_TRAIT_QUEUE, '[]');
        $this->globals->set(self::CHEATIN_REVEAL_TRAIT_CONTEXT, '');
        $this->globals->set(self::JOIN_POSSE_PAY_24093, '');
        $this->globals->set(self::JOIN_POSSE_24093_RESUME, '');
        $this->globals->set(self::GAMBLIN_CHEATIN_RESOLUTION_PASS_COUNT, 0);
        $this->globals->set(self::CHEATIN_RESOLUTION_CONTEXT, '');
        $this->globals->set(self::POINT_BLANK_CONTEXT, '');
        $this->globals->set(self::SHOOTOUT_HAND_RANK_DELTAS, '{}');
        $this->globals->set(self::SHOOTOUT_HAND_RANK_MODIFIED, '[]');
        $this->globals->set(self::SHOOTOUT_DRAW_HANDS_EXCHANGED, 0);
        $this->globals->set(self::SHOOTOUT_FLEE_DONE, '[]');
        $this->globals->set(self::DEBUG_FORCE_CHEATIN_HANDS, '[]');
        $this->globals->set(self::DEBUG_FORCE_LEGAL_HANDS, '[]');

        $this->activeNextPlayer();
    }

    /**
     * @param array{ type: string, name: string } $state
     */
    protected function zombieTurn(array $state, int $active_player): void
    {
        $this->doZombieTurn($state, $active_player);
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
     * Starter decks currently shown in the deck picker (excludes `hidden: true` entries).
     *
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
     * Visible starters eligible for random unique assignment.
     * One entry per deck id so the same starter cannot be dealt twice.
     *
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

    /**
     * True while players are simultaneously choosing starting gangs before
     * public reveal (States::CHOOSE_STARTING_DUDES).
     */
    public function isChoosingStartingDudes(): bool
    {
        return (int) $this->gamestate->getCurrentMainStateId() === States::CHOOSE_STARTING_DUDES;
    }

    /**
     * Private starting-gang hand for one player during CHOOSE_STARTING_DUDES.
     * Includes any dudes already hired to Home-{playerId} while waiting on
     * other players, plus cards still in Hand-{playerId} (unconfirmed pool or
     * pending Core deed), so a page refresh keeps the player's chosen gang
     * visible in their hand without revealing it on the Outfit.
     *
     * @return list<array<string, mixed>>
     */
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

    /**
     * Cards currently at each player's home (outfit, later starting posse).
     * While CHOOSE_STARTING_DUDES is active, unrevealed hired dudes are omitted
     * so refreshing the page does not leak selections onto the Outfit.
     *
     * @return list<array<string, mixed>>
     */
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

    /**
     * Deeds on player streets (left/right of the outfit).
     *
     * @return list<array<string, mixed>>
     */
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
                $rows = array_values($this->cards->getCardsInLocation($location));
                // WHY: Sort innermost (order 1) to outermost so setupStreetCards
                // reproduces live play order (left prepends outward, right appends).
                usort(
                    $rows,
                    static fn(array $a, array $b): int => ((int) ($a['location_arg'] ?? 0)) <=> ((int) ($b['location_arg'] ?? 0))
                );
                foreach ($rows as $row) {
                    $card = $this->getCardObjectFromDb((int) $row['id']);
                    if (!$card instanceof Deed) {
                        continue;
                    }
                    $props = $card->getPropertyArray($this);
                    $props['streetSide'] = str_starts_with($location, 'StreetLeft-') ? 'left' : 'right';
                    $cards[] = $props;
                }
            }
        }

        return $cards;
    }

    /**
     * Out-of-Town deeds (not adjacent to the street).
     *
     * @return list<array<string, mixed>>
     */
    public function getCardPropertiesOutOfTown(): array
    {
        $cards = [];
        $players = $this->loadPlayersBasicInfos();
        foreach (array_keys($players) as $playerId) {
            $playerId = (int) $playerId;
            $location = $this->getPlayerOutOfTownName($playerId);
            foreach ($this->cards->getCardsInLocation($location) as $row) {
                $card = $this->getCardObjectFromDb((int) $row['id']);
                if (!$card instanceof Deed) {
                    continue;
                }
                $props = $card->getPropertyArray($this);
                $props['streetSide'] = 'outOfTown';
                $cards[] = $props;
            }
        }

        return $cards;
    }

    /**
     * Dudes (and any future occupants) at the Town Square.
     *
     * @return list<array<string, mixed>>
     */
    public function getCardPropertiesAtTownSquare(): array
    {
        $cards = [];
        foreach ($this->cards->getCardsInLocation(self::LOCATION_TOWN_SQUARE) as $row) {
            $card = $this->getCardObjectFromDb((int) $row['id']);
            $cards[] = $card->getPropertyArray($this);
        }

        return $cards;
    }

    /**
     * Dudes seated at deed locations (Deed-{id}).
     *
     * @return list<array<string, mixed>>
     */
    public function getCardPropertiesAtDeeds(): array
    {
        $cards = [];
        foreach ($this->getAllInPlayDeeds() as $deed) {
            $location = $this->getDeedLocationName($deed->Id);
            foreach ($this->cards->getCardsInLocation($location) as $row) {
                $card = $this->getCardObjectFromDb((int) $row['id']);
                $props = $card->getPropertyArray($this);
                $props['deedId'] = $deed->Id;
                $cards[] = $props;
            }
        }

        return $cards;
    }

    /**
     * Goods / spells attached to in-play Dudes (location Dude-{id}).
     *
     * @return list<array<string, mixed>>
     */
    public function getCardPropertiesAttachedToDudes(): array
    {
        $cards = [];
        foreach ($this->getAllInPlayDudes() as $dude) {
            $location = $this->getDudeAttachmentLocationName($dude->Id);
            foreach ($this->cards->getCardsInLocation($location) as $row) {
                $card = $this->getCardObjectFromDb((int) $row['id']);
                $props = $card->getPropertyArray($this);
                $props['attachedToDudeId'] = $dude->Id;
                $cards[] = $props;
            }
        }

        return $cards;
    }

    /**
     * Private hand for one player (starting-choice pool, later play hand).
     *
     * @return list<array<string, mixed>>
     */
    public function getCardPropertiesInPlayerHand(int $playerId): array
    {
        if ($playerId <= 0) {
            return [];
        }

        // WHY: not getCardPropertiesInLocation — hand cards also carry `effectiveCost`
        // (cost-reduction overlay on the hand art).
        $cards = [];
        foreach ($this->cards->getCardsInLocation($this->getPlayerHandName($playerId)) as $row) {
            $cardId = (int) ($row['id'] ?? $row['card_id'] ?? 0);
            if ($cardId <= 0) {
                continue;
            }
            $cards[] = $this->getCardObjectFromDb($cardId)->getHandPropertyArray($this, $playerId);
        }

        return $cards;
    }

    /**
     * Send private `handCostsChanged` to one player so hand cost overlays stay current
     * when dynamic cost modifiers (e.g. Jessica _24090, Sherman Mortgage _24124) change.
     */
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

    /**
     * Refresh private hand cost overlays for every player at the table.
     */
    public function notifyAllPlayersHandCostsChanged(): void
    {
        foreach (array_keys($this->loadPlayersBasicInfos()) as $playerId) {
            $this->notifyHandCostsChangedForPlayer((int) $playerId);
        }
    }

    /**
     * Private Gamblin' / shootout draw hand (separate from the play hand).
     *
     * @return list<array<string, mixed>>
     */
    public function getCardPropertiesInGamblingHand(int $playerId): array
    {
        return $this->getCardPropertiesInLocation($this->getPlayerGamblingHandName($playerId), $playerId);
    }

    /**
     * Cards in Discard-{playerId} (public; used for discard-pile click UI).
     *
     * @return list<array<string, mixed>>
     */
    public function getCardPropertiesInPlayerDiscard(int $playerId): array
    {
        return $this->getCardPropertiesInLocation($this->getPlayerDiscardName($playerId), $playerId);
    }

    /**
     * Cards in BootHill-{playerId} (public; used for tombstone click UI).
     *
     * @return list<array<string, mixed>>
     */
    public function getCardPropertiesInPlayerBootHill(int $playerId): array
    {
        return $this->getCardPropertiesInLocation($this->getPlayerBootHillName($playerId), $playerId);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function getCardPropertiesInLocation(string $location, int $playerId): array
    {
        if ($playerId <= 0) {
            return [];
        }

        $cards = [];
        foreach ($this->cards->getCardsInLocation($location) as $row) {
            // Deck rows use `id`; raw SQL dumps may use `card_id`.
            $cardId = (int) ($row['id'] ?? $row['card_id'] ?? 0);
            if ($cardId <= 0) {
                continue;
            }
            $cards[] = $this->getCardObjectFromDb($cardId)->getPropertyArray($this);
        }

        return $cards;
    }

    /**
     * @return array<int, int> playerId => pending core deed card id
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
}
