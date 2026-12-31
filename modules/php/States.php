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
 * Named numeric IDs for entries in states.inc.php.
 *
 * Main flow states use multiples of 10. Event hubs are main×10; reaction
 * suites are events+1 / +2 / +3 (7s5s-style room for card-specific states).
 */

declare(strict_types=1);

namespace Bga\Games\doomtown;

class States
{
    const GAME_SETUP = 1;
    /** Setup: manual picker vs random unique assignment (gameoptions 101). */
    const DECK_ASSIGNMENT = 2;
    const DECK_PICKER = 10;

    const BUILD_TABLE = 20;
    const SETUP_TABLE = 30;
    const SETUP_TABLE_EVENTS = 300;
    const SETUP_TABLE_REACTIONS = 301;
    const SETUP_TABLE_PAY_FOR_REACTION = 302;
    const SETUP_TABLE_CHOOSE_NEXT_ABILITY = 303;

    const TOSS_COIN = 40;
    const CHOOSE_STARTING_DUDES = 50;
    const AFTER_STARTING_DUDES = 60;
    const CHOOSE_CORE_DEED_SIDE = 70;
    /** DT2e setup step 5: shuffle decks and draw five-card play hands. */
    const DRAW_PLAY_HANDS = 80;

    /** Start of a day: set Day / Phase for Gamblin'. */
    const NEW_DAY = 90;
    /** Drain World event queue from NEW_DAY (per-day card resets, etc.). */
    const NEW_DAY_EVENTS = 900;
    const NEW_DAY_REACTIONS = 901;
    const NEW_DAY_PAY_FOR_REACTION = 902;
    const NEW_DAY_CHOOSE_NEXT_ABILITY = 903;

    /** Gamblin' phase begin: queue EventGamblinPhaseBegin. */
    const GAMBLIN_PHASE_BEGIN = 100;
    /** Drain World event queue from Gamblin' phase begin. */
    const GAMBLIN_PHASE_BEGIN_EVENTS = 1000;
    const GAMBLIN_PHASE_BEGIN_REACTIONS = 1001;
    const GAMBLIN_PHASE_BEGIN_PAY_FOR_REACTION = 1002;
    const GAMBLIN_PHASE_BEGIN_CHOOSE_NEXT_ABILITY = 1003;

    /** Gamblin' / Lowball: ante, draw hands, then players confirm. */
    const GAMBLIN = 110;
    /** Reveal Lowball hands, compare Tied Hand Ranks, set Dealer. */
    const GAMBLIN_RESOLUTION = 120;
    /** Drain World event queue after Lowball resolution (card Reacts). */
    const GAMBLIN_RESOLUTION_EVENTS = 1200;
    const GAMBLIN_RESOLUTION_REACTIONS = 1201;
    const GAMBLIN_RESOLUTION_PAY_FOR_REACTION = 1202;
    const GAMBLIN_RESOLUTION_CHOOSE_NEXT_ABILITY = 1203;

    /** Check whether any player revealed a cheatin' hand in Gamblin'. */
    const GAMBLIN_CHEATIN_RESOLUTION_CHECK = 125;
    /** Gamblin' Cheatin' Resolution window (dealer order). */
    const GAMBLIN_CHEATIN_RESOLUTION = 126;
    /** Advance to the next player with a Gamblin' Cheatin' Resolution play or finish. */
    const GAMBLIN_CHEATIN_RESOLUTION_NEXT = 127;
    /**
     * After cheatin'-reveal events: open optional trait windows (Philip _24066)
     * or resume Gamblin' Cheatin' Resolutions / shootout Resolution.
     */
    const CHEATIN_REVEAL_TRAITS_CHECK = 128;

    /** Gamblin' phase end: queue EventGamblinPhaseEnd. */
    const GAMBLIN_PHASE_END = 130;
    /** Drain World event queue from Gamblin' phase end. */
    const GAMBLIN_PHASE_END_EVENTS = 1300;
    const GAMBLIN_PHASE_END_REACTIONS = 1301;
    const GAMBLIN_PHASE_END_PAY_FOR_REACTION = 1302;
    const GAMBLIN_PHASE_END_CHOOSE_NEXT_ABILITY = 1303;

    /** Production phase begin: queue EventProductionPhaseBegin. */
    const PRODUCTION_PHASE_BEGIN = 140;
    /** Drain World event queue from Production phase begin. */
    const PRODUCTION_PHASE_BEGIN_EVENTS = 1400;
    const PRODUCTION_PHASE_BEGIN_REACTIONS = 1401;
    const PRODUCTION_PHASE_BEGIN_PAY_FOR_REACTION = 1402;
    const PRODUCTION_PHASE_BEGIN_CHOOSE_NEXT_ABILITY = 1403;

    /** Production: collect Ghost Rock from controlled deeds / outfits. */
    const PRODUCTION_PHASE = 150;

    /** Production phase end: queue EventProductionPhaseEnd. */
    const PRODUCTION_PHASE_END = 160;
    /** Drain World event queue from Production phase end. */
    const PRODUCTION_PHASE_END_EVENTS = 1600;
    const PRODUCTION_PHASE_END_REACTIONS = 1601;
    const PRODUCTION_PHASE_END_PAY_FOR_REACTION = 1602;
    const PRODUCTION_PHASE_END_CHOOSE_NEXT_ABILITY = 1603;

    /** Upkeep phase begin: queue EventUpkeepPhaseBegin. */
    const UPKEEP_PHASE_BEGIN = 170;
    /** Drain World event queue from Upkeep phase begin. */
    const UPKEEP_PHASE_BEGIN_EVENTS = 1700;
    const UPKEEP_PHASE_BEGIN_REACTIONS = 1701;
    const UPKEEP_PHASE_BEGIN_PAY_FOR_REACTION = 1702;
    const UPKEEP_PHASE_BEGIN_CHOOSE_NEXT_ABILITY = 1703;

    /**
     * Upkeep: repay bank debt from Gamblin' ante borrow (Dealer order) before
     * affordability / discard.
     */
    const UPKEEP_REPAY_BANK = 171;

    /**
     * Upkeep affordability pass (Dealer order). Transitions to discard UI when
     * a player's Dude upkeep exceeds Stash.
     */
    const UPKEEP_CHECK = 172;

    /** Active player chooses which unpaid Dudes to discard. */
    const UPKEEP_DISCARD_DUDES = 174;
    /** Drain discard-from-play events after upkeep discard confirm. */
    const UPKEEP_DISCARD_DUDES_EVENTS = 1740;
    const UPKEEP_DISCARD_DUDES_REACTIONS = 1741;
    const UPKEEP_DISCARD_DUDES_PAY_FOR_REACTION = 1742;
    const UPKEEP_DISCARD_DUDES_CHOOSE_NEXT_ABILITY = 1743;

    /** Upkeep: pay ModifiedUpkeep for each in-play Dude. */
    const UPKEEP_PHASE = 180;

    /** Upkeep phase end: queue EventUpkeepPhaseEnd. */
    const UPKEEP_PHASE_END = 190;
    /** Drain World event queue from Upkeep phase end. */
    const UPKEEP_PHASE_END_EVENTS = 1900;
    const UPKEEP_PHASE_END_REACTIONS = 1901;
    const UPKEEP_PHASE_END_PAY_FOR_REACTION = 1902;
    const UPKEEP_PHASE_END_CHOOSE_NEXT_ABILITY = 1903;

    /** High Noon begin: set Phase, queue EventHighNoonBegin, Dealer becomes active. */
    const HIGH_NOON_BEGIN = 200;
    /** Drain World event queue from High Noon begin. */
    const HIGH_NOON_BEGIN_EVENTS = 2000;
    const HIGH_NOON_BEGIN_REACTIONS = 2001;
    const HIGH_NOON_BEGIN_PAY_FOR_REACTION = 2002;
    const HIGH_NOON_BEGIN_CHOOSE_NEXT_ABILITY = 2003;

    /** High Noon: active player takes Noon actions (Dealer first). */
    const HIGH_NOON = 210;
    /** High Noon: choose a deed from hand to build (DT2e 4.5). */
    const HIGH_NOON_BUILD_DEED = 211;
    /** High Noon: choose an unbooted Dude to move (DT2e 4.6). */
    const HIGH_NOON_MOVE_SELECT_DUDE = 212;
    /** High Noon: choose destination for the selected Dude (DT2e 4.6). */
    const HIGH_NOON_MOVE_SELECT_DESTINATION = 213;

    /** High Noon: choose a goods from hand to buy (DT2e 4.2). */
    const HIGH_NOON_BUY_GOODS_SELECT_GOODS = 215;
    /** High Noon: choose an unbooted Dude at a controlled location to attach goods (DT2e 4.2). */
    const HIGH_NOON_BUY_GOODS_SELECT_DUDE = 216;
    /** High Noon: choose a Dude from hand to recruit at home (DT2e 4.1). */
    const HIGH_NOON_RECRUIT_DUDE = 217;
    /** High Noon: choose a controlled location for Trade Goods (DT2e 4.3). */
    const HIGH_NOON_TRADE_SELECT_LOCATION = 218;
    /**
     * Reserved — formerly select-second Dude for Trade Goods.
     * WHY: keep 219 unused so it is not silently reused (states.inc collisions).
     */
    const HIGH_NOON_TRADE_SELECT_SECOND_DUDE_UNUSED = 219;
    /** High Noon: move any number of goods among Dudes at the locked location (DT2e 4.3). */
    const HIGH_NOON_TRADE_MOVE_GOODS = 221;
    /** High Noon: choose an unbooted Dude to issue a callout (DT2e 4.9). */
    const HIGH_NOON_CALL_OUT_SELECT_LEADER = 222;
    /** High Noon: choose an opposing Dude to call out (DT2e 4.9). */
    const HIGH_NOON_CALL_OUT_SELECT_MARK = 223;
    /** High Noon: mark accepts or refuses the callout (DT2e 4.9). */
    const HIGH_NOON_CALL_OUT_RESPOND = 224;
    /**
     * High Noon Actin': choose which in-play Noon Action to use (7s choose-action).
     * WHY: Must not reuse 220 — that is SUNDOWN_BEGIN; a collision dropped this state
     * from machinestates (later array key wins) so Actin' never showed the action list.
     */
    const HIGH_NOON_ACTIN_CHOOSE_ACTION = 225;
    /** High Noon: choose a spell from hand to learn (DT2e 4.4). */
    const HIGH_NOON_LEARN_SPELL_SELECT_SPELL = 226;
    /** High Noon: choose an eligible spellcaster Dude to attach the spell (DT2e 4.4). */
    const HIGH_NOON_LEARN_SPELL_SELECT_DUDE = 227;
    /** High Noon: choose a Gadget from hand to invent (DT2e p. 29). */
    const HIGH_NOON_INVENT_GADGET_SELECT_GADGET = 231;
    /** High Noon: choose an unbooted Mad Scientist at a controlled location to invent the Gadget. */
    const HIGH_NOON_INVENT_GADGET_SELECT_INVENTOR = 232;
    /** High Noon: choose Joker pull value (1–13) during Gadget invention. */
    const HIGH_NOON_INVENT_GADGET_JOKER = 233;
    /** High Noon: choose left or right street end for a newly invented in-town Gadget Deed. */
    const HIGH_NOON_INVENT_GADGET_PLACE_DEED = 234;
    /** High Noon hand Action: choose a Dude to lead (Jobs / RequiresLeaderSelected). */
    const HIGH_NOON_IN_HAND_ACTION_CHOOSE_LEADER = 229;
    /** Job: leader forms posse (job join rules). */
    const JOB_FORM_LEADER_POSSE = 242;
    /** Job: mark controller forms opposing posse (optional). */
    const JOB_FORM_MARK_POSSE = 243;
    /** Job: game — unopposed success or enter shootout. */
    const JOB_CHECK_OPPOSITION = 244;
    /** Job: send leader posse home; run success effects / fail. */
    const JOB_RESOLVE = 245;

    /**
     * Law Dogs (_24009) Noon Boot — choose a Dude to put a bounty on.
     * Defined by GameState class State_highNoon24009 (not a states.inc.php body).
     */
    const HIGH_NOON_24009 = 4024009;

    /**
     * Law Dogs (_24009) Noon Boot — choose which of your Dudes to boot.
     * WHY: Step-2 id uses 5+code so it cannot collide with 4+code target pick.
     */
    const HIGH_NOON_24009_BOOT = 5024009;

    /**
     * The Sloane Gang (_24012) Noon Boot — choose a Dude in Town Square.
     * Defined by GameState class State_highNoon24012 (not a states.inc.php body).
     */
    const HIGH_NOON_24012 = 4024012;

    /**
     * Allie Hensman (_24078) Noon Boot — confirm permanent control point.
     * Defined by GameState class State_highNoon24078 (not a states.inc.php body).
     */
    const HIGH_NOON_24078 = 4024078;
    /**
     * Ike Clanton (_24079) Noon Boot — choose a deed to make Rowdy.
     * Defined by GameState class State_highNoon24079 (not a states.inc.php body).
     */
    const HIGH_NOON_24079 = 4024079;

    /**
     * Lawrence Blackwood (_24081) Noon Boot — confirm temporary control point at a foreign deed.
     * Defined by GameState class State_highNoon24081 (not a states.inc.php body).
     */
    const HIGH_NOON_24081 = 4024081;

    /**
     * Yan Li's Tailoring (_24112) Controller Noon Boot — choose a Dude to get +1 influence.
     * Defined by GameState class State_highNoon24112 (not a states.inc.php body).
     */
    const HIGH_NOON_24112 = 4024112;

    /**
     * B & B Attorneys (_24113) Controller Noon Boot — choose a Wanted Dude.
     * Defined by GameState class State_highNoon24113 (not a states.inc.php body).
     */
    const HIGH_NOON_24113 = 4024113;

    /**
     * B & B Attorneys (_24113) Controller Noon Boot — give or remove 1 bounty.
     * WHY: Step-2 id uses 5+code so it cannot collide with 4+code target pick.
     */
    const HIGH_NOON_24113_MODE = 5024113;

    /**
     * Clanton Ranch (_24114) Controller Noon Boot — gain 1 Ghost Rock when not Dealer.
     * Defined by GameState class State_highNoon24114 (not a states.inc.php body).
     */
    const HIGH_NOON_24114 = 4024114;

    /**
     * The Orphanage (_24111) Controller Noon Boot — confirm shifting control and production.
     * Defined by GameState class State_highNoon24111 (not a states.inc.php body).
     */
    const HIGH_NOON_24111 = 4024111;

    /**
     * The Mayor's Office (_24105) Controller Noon Boot — choose a nearby Dude.
     * Defined by GameState class State_highNoon24105 (not a states.inc.php body).
     */
    const HIGH_NOON_24105 = 4024105;

    /**
     * The Mayor's Office (_24105) Controller Noon Boot — give +1 or -1 influence.
     */
    const HIGH_NOON_24105_MODE = 5024105;

    /**
     * Charlie's Place (_24116) Controller Noon Boot — choose a Dude at this location.
     * Defined by GameState class State_highNoon24116 (not a states.inc.php body).
     */
    const HIGH_NOON_24116 = 4024116;

    /**
     * Charlie's Place (_24116) Controller Noon Boot — give +2 or -2 bullets.
     */
    const HIGH_NOON_24116_MODE = 5024116;

    /**
     * Hunter Protections (_24123) Controller Noon Boot — choose your dude without a control point here.
     * Defined by GameState class State_highNoon24123 (not a states.inc.php body).
     */
    const HIGH_NOON_24123 = 4024123;

    /**
     * Nickel Night Inn (_24121) Controller Noon Boot — choose a nearby Dude of value 3 or less to boot.
     * Defined by GameState class State_highNoon24121 (not a states.inc.php body).
     */
    const HIGH_NOON_24121 = 4024121;

    /**
     * Railroad Station (_24141) Controller Noon Boot — choose your dude here and a destination.
     * Defined by GameState class State_highNoon24141 (not a states.inc.php body).
     */
    const HIGH_NOON_24141 = 4024141;

    /**
     * Circle M Ranch (_24125) Controller Noon Boot — draw a card when play hand has 3 or fewer cards.
     * Defined by GameState class State_highNoon24125 (not a states.inc.php body).
     */
    const HIGH_NOON_24125 = 4024125;

    /**
     * Long Strides Ranch (_24117) Controller Noon Boot — step 1: choose a Horse from hand.
     * Defined by GameState class State_highNoon24117 (not a states.inc.php body).
     */
    const HIGH_NOON_24117 = 4024117;

    /**
     * Long Strides Ranch (_24117) Controller Noon Boot — step 2: choose your dude to attach to.
     * Defined by GameState class State_highNoon24117Dude (not a states.inc.php body).
     */
    const HIGH_NOON_24117_DUDE = 5024117;

    /**
     * Long Strides Ranch (_24117) Controller Noon Boot — step 3 (Gadget Horse only):
     * choose an unbooted Mad Scientist to boot and invent the Gadget.
     * Defined by GameState class State_highNoon24117Inventor (not a states.inc.php body).
     */
    const HIGH_NOON_24117_INVENTOR = 6024117;

    /**
     * Long Strides Ranch (_24117) Controller Noon Boot — step 4 (Joker pull during Gadget invention):
     * choose Joker pull value (1–13).
     * Defined by GameState class State_highNoon24117Joker (not a states.inc.php body).
     */
    const HIGH_NOON_24117_JOKER = 7024117;

    /**
     * Mugging (_24216) Noon Job — choose opposing Dude mark.
     * Defined by GameState class State_highNoon24216.
     */
    const HIGH_NOON_24216 = 4024216;
    /**
     * Mugging (_24216) — boot up to two cards attached to the mark.
     */
    const HIGH_NOON_24216_BOOT = 5024216;
    /**
     * Mugging (_24216) — optional ace up to two booted attachments after success.
     */
    const HIGH_NOON_24216_ACE = 6024216;

    /**
     * Belligerence (_24223) Noon — choose a wanted Dude for +1 bullets and +1 influence until Noon next turn.
     * Defined by GameState class State_highNoon24223_1.
     */
    const HIGH_NOON_24223_1 = 4024223;
    /**
     * Belligerence (_24223) Noon, Pay 1 GR — choose a booted Dude to give 1 bounty and unboot.
     * Defined by GameState class State_highNoon24223_2.
     */
    const HIGH_NOON_24223_2 = 5024223;
    /**
     * Hiding in the Shadows (_24226) Noon — choose one of your Dudes to protect from opposing Shootout abilities.
     * Defined by GameState class State_highNoon24226.
     */
    const HIGH_NOON_24226 = 4024226;
    /**
     * Kidnappin' (_24235) Noon Job, Boot — choose opposing Dude mark.
     * Defined by GameState class State_highNoon24235.
     */
    const HIGH_NOON_24235 = 4024235;
    /**
     * Bounty Hunter (_24238) Noon — choose an opposing wanted Dude; a Gunslinger token calls them out.
     * Defined by GameState class State_highNoon24238.
     */
    const HIGH_NOON_24238 = 4024238;

    /**
     * Jessica Patchett (_24090) Noon Job — tie-break pick among the highest-bullets opposing
     * Dudes. Defined by GameState class State_highNoon24090 (a single candidate is marked
     * automatically and never enters this state).
     */
    const HIGH_NOON_24090 = 4024090;

    /**
     * Judge Harry Somerset (_24073) Noon Job — pick a wanted Dude to mark when several
     * are legal. Defined by GameState class State_highNoon24073 (a single candidate is
     * marked automatically and never enters this state).
     */
    const HIGH_NOON_24073 = 4024073;

    /** Shootout begin: seed posses with leader + mark. */
    const SHOOTOUT_BEGIN = 250;
    /** Shootout: leader forms their posse. */
    const SHOOTOUT_FORM_LEADER_POSSE = 251;
    /** Shootout: mark forms their posse. */
    const SHOOTOUT_FORM_MARK_POSSE = 252;
    /** Shootout: alternate Shootout plays until sequential pass. */
    const SHOOTOUT_PLAYS = 253;
    /**
     * Soul Blast (_24181) Shootout Hex — choose opposing Dude target.
     * Defined by GameState class State_shootout24181.
     */
    const SHOOTOUT_24181 = 4024181;
    /**
     * Soul Blast (_24181) — choose Joker pull value (1–13).
     * Defined by GameState class State_shootout24181Joker.
     */
    const SHOOTOUT_24181_JOKER = 5024181;
    /**
     * Dave "Slim" Gorman (_24086) React — discard Hex → all Draw this round.
     * Defined by GameState class State_shootout24086.
     */
    const SHOOTOUT_24086 = 4024086;
    /**
     * Ramiro Mendoza (_24093) — pay 1 ghost rock or discard him after joining a posse.
     * Defined by GameState class State_24093.
     */
    const JOIN_POSSE_24093 = 4024093;
    /**
     * Resume after the Ramiro (_24093) pay-or-discard window.
     */
    const JOIN_POSSE_24093_RESUME = 5024093;
    /**
     * Rattler Young 'Un (_24094) Shootout — confirm become a stud (opposing posse size 1).
     * Defined by GameState class State_shootout24094.
     */
    const SHOOTOUT_24094 = 4024094;
    /**
     * "Thunder Boy" Nabbe (_24071) Shootout Repeat — confirm bullets + stud (wanted dude in opposing posse).
     * Defined by GameState class State_shootout24071.
     */
    const SHOOTOUT_24071 = 4024071;
    /**
     * Hattie DeLorre (_24076) Shootout — give one opposing wanted dude -3 bullets.
     * Defined by GameState class State_shootout24076.
     */
    const SHOOTOUT_24076 = 4024076;
    /**
     * Shane & Graves Security (_24118) Controller Shootout, Boot — 2-stud Gunslinger token joins posse at nearby deed.
     * Defined by GameState class State_shootout24118.
     */
    const SHOOTOUT_24118 = 4024118;
    /**
     * La Quema (_24145) Shootout, Boot — join posse & optionally boot opposing dude.
     * Defined by GameState class State_shootout24145.
     */
    const SHOOTOUT_24145 = 4024145;
    /**
     * Faithful Hound (_24153) Shootout, Boot — choose opposing Goods target.
     * Defined by GameState class State_shootout24153.
     */
    const SHOOTOUT_24153 = 4024153;
    /**
     * Faithful Hound (_24153) — choose Joker pull value (1–13).
     * Defined by GameState class State_shootout24153Joker.
     */
    const SHOOTOUT_24153_JOKER = 5024153;
    /**
     * Faithful Hound (_24153) — after successful pull, boot opposing Goods or discard Faithful Hound to discard it instead.
     * Defined by GameState class State_shootout24153Choice.
     */
    const SHOOTOUT_24153_CHOICE = 6024153;
    /**
     * Asakichi Cooke (_24015) Noon — discard a card to move one of your other dudes from this location (without booting).
     * Defined by GameState class State_highNoon24015.
     */
    const HIGH_NOON_24015 = 4024015;
    /**
     * Bass Reeves (_24077) Noon — call out or boot a nearby wanted dude.
     * Defined by GameState class State_highNoon24077.
     */
    const HIGH_NOON_24077 = 4024077;
    /**
     * Philip Swinford (_24066) — optional discard from play hand after an opponent
     * reveals a cheatin' hand. Defined by GameState class State_24066.
     */
    const CHEATIN_REVEAL_24066 = 4024066;
    /**
     * Mustang (_24155) Noon, Boot — choose a destination to move this dude (without booting).
     * Defined by GameState class State_highNoon24155.
     */
    const HIGH_NOON_24155 = 4024155;
    /**
     * Pinto (_24163) Shootout, Boot — host dude joins your posse (without booting, even if booted).
     * Defined by GameState class State_shootout24163.
     */
    const SHOOTOUT_24163 = 4024163;
    /**
     * Bowie Knife (_24149) — attach from hand as a Shootout play.
     * Defined by GameState class State_shootout24149.
     */
    const SHOOTOUT_24149 = 4024149;
    /**
     * Shotgun (_24151) Shootout, Boot — ace an opposing dude with value lower than this dude's bullet rating.
     * Defined by GameState class State_shootout24151.
     */
    const SHOOTOUT_24151 = 4024151;

    /**
     * Winchester Model 1873 (_24160) Shootout, Boot — boot this dude for +1 bullets and Stud.
     * Defined by GameState class State_shootout24160.
     */
    const SHOOTOUT_24160 = 4024160;

    const SHOOTOUT_24236 = 4024236;
    const SHOOTOUT_24228 = 4024228;
    /**
     * Faster on the Draw (_24231) Shootout — choose your dude and an opposing dude.
     * Defined by GameState class State_shootout24231.
     */
    const SHOOTOUT_24231 = 4024231;
    /**
     * Sun in Yer Eyes (_24221) Shootout — choose a dude in the shootout and an effect.
     * Defined by GameState class State_shootout24221.
     */
    const SHOOTOUT_24221 = 4024221;
    /**
     * The Stakes Just Rose (_24220) Shootout — choose one of your dudes to join the posse.
     * Defined by GameState class State_shootout24220.
     */
    const SHOOTOUT_24220 = 4024220;
    /** Shootout: leader/mark choose a shooter (Dealer first). */
    const SHOOTOUT_CHOOSE_SHOOTER = 254;
    /** Shootout: draw 5 + stud bonus into the Lowball gambling hand. */
    const SHOOTOUT_DRAW = 255;
    /** Shootout end: dissolve posses and resume High Noon. */
    const SHOOTOUT_END = 256;
    /** Shootout: use draw bonus and lock in a five-card hand. */
    const SHOOTOUT_PREPARE_HAND = 257;
    /** Shootout: reveal draw hands. */
    const SHOOTOUT_REVEAL = 258;
    /** Shootout: Resolution abilities (pass / play in-play Resolutions). */
    const SHOOTOUT_RESOLUTION = 259;
    /**
     * Baker Andrews (_24085) Resolution — confirm bounty for +1 hand rank.
     * Defined by GameState class State_shootoutResolution24085.
     */
    const SHOOTOUT_RESOLUTION_24085 = 4024085;

    /**
     * LeMat Revolver (_24162) Cheatin' Resolution — boot to raise hand rank by host's bullet rating.
     * Defined by GameState class State_shootoutResolution24162Cheatin.
     */
    const SHOOTOUT_RESOLUTION_24162_CHEATIN = 4024162;

    /**
     * LeMat Revolver (_24162) Resolution — boot (stud shooter + 3 pairs w/ top discard) to raise hand rank.
     * Defined by GameState class State_shootoutResolution24162.
     */
    const SHOOTOUT_RESOLUTION_24162 = 5024162;

    /**
     * Coachwhip! (_24224) Cheatin' Resolution — choose a dude to boot (Gamblin') or ace (Shootout).
     */
    const CHEATIN_RESOLUTION_24224 = 4024224;

    /**
     * Point Blank (_24257) Resolution — choose a non-token stud dude in this posse to boot.
     * Defined by GameState class State_shootoutResolution24257.
     */
    const SHOOTOUT_RESOLUTION_24257 = 4024257;

    /**
     * Point Blank (_24257) Resolution — opponent aces a posse dude with lower bullets.
     * Defined by GameState class State_shootoutResolution24257Ace.
     */
    const SHOOTOUT_RESOLUTION_24257_ACE = 5024257;

    /**
     * Quickdraw Handgun (_24165) Cheatin' Resolution — boot to exchange draw hands (Shootout or Gamblin').
     * Defined by GameState class State_cheatinResolution24165.
     */
    const CHEATIN_RESOLUTION_24165 = 4024165;

    /**
     * This'll Hurt in the Mornin' (_24240) Cheatin' Resolution — discard 1–2 cards
     * from the opponent's cheatin' hand and replace them.
     */
    const CHEATIN_RESOLUTION_24240 = 4024240;

    /**
     * This'll Hurt in the Mornin' (_24240) — opponent pays 1 Ghost Rock or aces
     * each discarded card when the caster's hand was legal.
     */
    const CHEATIN_RESOLUTION_24240_PAY = 5024240;
    /** Shootout: compare ranks and set casualties. */
    const SHOOTOUT_COMPARE = 260;
    /** Shootout: suffer casualties (discard / ace). */
    const SHOOTOUT_CASUALTIES = 261;
    /** Shootout: flee home booted or stand and fight. */
    const SHOOTOUT_FLEE_OR_FIGHT = 262;
    /** Shootout: auto-skip players with no Shootout plays before SHOOTOUT_PLAYS. */
    const SHOOTOUT_PLAYS_CHECK = 263;
    /** Shootout: auto-skip players with no Resolution plays before SHOOTOUT_RESOLUTION. */
    const SHOOTOUT_RESOLUTION_CHECK = 264;

    /** High Noon end: queue EventHighNoonEnd after sequential passes. */
    const HIGH_NOON_END = 214;
    /** Drain World event queue from High Noon end. */
    const HIGH_NOON_END_EVENTS = 2140;
    const HIGH_NOON_END_REACTIONS = 2141;
    const HIGH_NOON_END_PAY_FOR_REACTION = 2142;
    const HIGH_NOON_END_CHOOSE_NEXT_ABILITY = 2143;

    /**
     * Sundown begin: set Phase, queue EventSundownBegin ("during sundown" traits).
     * Reached after High Noon end events drain.
     */
    const SUNDOWN_BEGIN = 220;
    /** Drain World event queue from Sundown begin. */
    const SUNDOWN_BEGIN_EVENTS = 2200;
    const SUNDOWN_BEGIN_REACTIONS = 2201;
    const SUNDOWN_BEGIN_PAY_FOR_REACTION = 2202;
    const SUNDOWN_BEGIN_CHOOSE_NEXT_ABILITY = 2203;

    /** Sundown victory check (DT2e §5). Win → END_GAME; else → SUNDOWN_END. */
    const SUNDOWN = 230;

    /**
     * Sundown end: queue EventSundownEnd ("after sundown"), then Nightfall.
     */
    const SUNDOWN_END = 240;
    /** Drain World event queue from Sundown end. */
    const SUNDOWN_END_EVENTS = 2400;
    const SUNDOWN_END_REACTIONS = 2401;
    const SUNDOWN_END_PAY_FOR_REACTION = 2402;
    const SUNDOWN_END_CHOOSE_NEXT_ABILITY = 2403;

    /**
     * Nightfall begin: set Phase, queue EventNightfallBegin (DT2e §6).
     * Reached after Sundown end events drain.
     */
    const NIGHTFALL_BEGIN = 270;
    /** Drain World event queue from Nightfall begin. */
    const NIGHTFALL_BEGIN_EVENTS = 2700;
    const NIGHTFALL_BEGIN_REACTIONS = 2701;
    const NIGHTFALL_BEGIN_PAY_FOR_REACTION = 2702;
    const NIGHTFALL_BEGIN_CHOOSE_NEXT_ABILITY = 2703;

    /**
     * The Sloane Gang (_24012) Nightfall reward choice (GR vs permanent CP).
     * Defined by GameState class State_nightfallBegin24012.
     */
    const NIGHTFALL_BEGIN_24012 = 27024012;

    /**
     * Nightfall: Dealer-order player loop. Opens discard / refill for each player.
     */
    const NIGHTFALL_PLAYER = 271;

    /** Active player may discard up to their Nightfall allowance from the play hand. */
    const NIGHTFALL_DISCARD = 272;
    /** Drain events after optional Nightfall hand discard. */
    const NIGHTFALL_DISCARD_EVENTS = 2720;
    const NIGHTFALL_DISCARD_REACTIONS = 2721;
    const NIGHTFALL_DISCARD_PAY_FOR_REACTION = 2722;
    const NIGHTFALL_DISCARD_CHOOSE_NEXT_ABILITY = 2723;

    /**
     * Nightfall: draw up to max hand size, or open discard-down when over.
     * Queues EventNightfallHandRefilled when the hand is at max size.
     */
    const NIGHTFALL_REFILL = 273;
    /** Drain World event queue after hand refill. */
    const NIGHTFALL_REFILL_EVENTS = 2730;
    const NIGHTFALL_REFILL_REACTIONS = 2731;
    const NIGHTFALL_REFILL_PAY_FOR_REACTION = 2732;
    const NIGHTFALL_REFILL_CHOOSE_NEXT_ABILITY = 2733;

    /** Active player must discard down to maximum hand size. */
    const NIGHTFALL_DISCARD_DOWN = 274;
    /** Drain events after mandatory Nightfall discard-down. */
    const NIGHTFALL_DISCARD_DOWN_EVENTS = 2740;
    const NIGHTFALL_DISCARD_DOWN_REACTIONS = 2741;
    const NIGHTFALL_DISCARD_DOWN_PAY_FOR_REACTION = 2742;
    const NIGHTFALL_DISCARD_DOWN_CHOOSE_NEXT_ABILITY = 2743;

    /** Nightfall: unboot all of the active player's cards in play. */
    const NIGHTFALL_UNBOOT = 275;
    /** Drain unboot events. */
    const NIGHTFALL_UNBOOT_EVENTS = 2750;
    const NIGHTFALL_UNBOOT_REACTIONS = 2751;
    const NIGHTFALL_UNBOOT_PAY_FOR_REACTION = 2752;
    const NIGHTFALL_UNBOOT_CHOOSE_NEXT_ABILITY = 2753;

    /**
     * Nightfall: end until-end-of-turn effects and refresh abilities
     * (EventNightfallRefresh), then next player or Nightfall end.
     */
    const NIGHTFALL_REFRESH = 276;
    /** Drain refresh / end-of-turn events. */
    const NIGHTFALL_REFRESH_EVENTS = 2760;
    const NIGHTFALL_REFRESH_REACTIONS = 2761;
    const NIGHTFALL_REFRESH_PAY_FOR_REACTION = 2762;
    const NIGHTFALL_REFRESH_CHOOSE_NEXT_ABILITY = 2763;

    /** Nightfall end: queue EventNightfallEnd, then NEW_DAY. */
    const NIGHTFALL_END = 280;
    /** Drain World event queue from Nightfall end. */
    const NIGHTFALL_END_EVENTS = 2800;
    const NIGHTFALL_END_REACTIONS = 2801;
    const NIGHTFALL_END_PAY_FOR_REACTION = 2802;
    const NIGHTFALL_END_CHOOSE_NEXT_ABILITY = 2803;

    const END_GAME = 99;

    /**
     * Mid-play React hub (7s playerReaction). WHY not a phase EVENTS state:
     * High Noon / shootout / job plays drain with skipTransitions and never
     * enter HIGH_NOON_BEGIN_EVENTS. After those plays, pending reaction
     * transitions jump here.
     */
    const PLAY_REACT_EVENTS = 2280;
    const PLAY_REACT_REACTIONS = 2281;
    const PLAY_REACT_PAY_FOR_REACTION = 2282;
    const PLAY_REACT_CHOOSE_NEXT_ABILITY = 2283;
    /** After PLAY_REACT_EVENTS drains, resume the interrupted play window. */
    const PLAY_REACT_RESUME = 2284;
}
