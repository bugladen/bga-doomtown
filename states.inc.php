<?php

namespace Bga\Games\doomtown;

/**
 *------
 * BGA framework: Gregory Isabelli & Emmanuel Colin & BoardGameArena
 * doomtown implementation : © BugLaden
 *
 * This code has been produced on the BGA studio platform for use on http://boardgamearena.com.
 * See http://en.boardgamearena.com/#!doc/Studio for more information.
 * -----
 *
 * states.inc.php
 *
 * doomtown game states description
 *
 */

/*
   Game state machine is a tool used to facilitate game developpement by doing common stuff that can be set up
   in a very easy way from this configuration file.

   Please check the BGA Studio presentation about game state to understand this, and associated documentation.

   Summary:

   States types:
   _ activeplayer: in this type of state, we expect some action from the active player.
   _ multipleactiveplayer: in this type of state, we expect some action from multiple players (the active players)
   _ game: this is an intermediary state where we don't expect any actions from players. Your game logic must decide what is the next game state.
   _ manager: special type for initial and final state

   Arguments of game states:
   _ name: the name of the GameState, in order you can recognize it on your own code.
   _ description: the description of the current game state is always displayed in the action status bar on
                  the top of the game. Most of the time this is useless for game state with "game" type.
   _ descriptionmyturn: the description of the current game state when it's your turn.
   _ type: defines the type of game states (activeplayer / multipleactiveplayer / game / manager)
   _ action: name of the method to call when this game state become the current game state. Usually, the
             action method is prefixed by "st" (ex: "stMyGameStateName").
   _ possibleactions: array that specify possible player actions on this step. It allows you to use "checkAction"
                      method on both client side (Javacript: this.checkAction) and server side (PHP: $this->checkAction).
   _ transitions: the transitions are the possible paths to go from a game state to another. You must name
                  transitions in order to use transition names in "nextState" PHP method, and use IDs to
                  specify the next game state for each transition.
   _ args: name of the method to call to retrieve arguments for this gamestate. Arguments are sent to the
           client side to be used on "onEnteringState" or to set arguments in the gamestate description.
   _ updateGameProgression: when specified, the game progression is updated (=> call to your getGameProgression
                            method).
*/

//    !! It is not a good idea to modify this file when a game is running !!

/**
 * 7s5s-style reaction suite for an event-drain hub.
 * Shared state names (`playerReaction`, etc.) so zombie / client switch once.
 *
 * @return array<int, array<string, mixed>>
 */
$doomtownReactionSuite = static function (
    int $eventsState,
    int $reactionsState,
    int $payState,
    int $chooseNextState
): array {
    return [
        $reactionsState => [
            'name' => 'playerReaction',
            'description' => clienttranslate('${actplayer} is choosing React options.'),
            'descriptionmyturn' => '',
            'type' => 'activeplayer',
            'args' => 'argsForStatePrivate',
            'possibleactions' => [
                'actReactionForState',
            ],
            'transitions' => [
                'done' => $eventsState,
            ],
        ],
        $payState => [
            'name' => 'playerPayForReaction',
            'description' => clienttranslate('${actplayer} is paying for a React.'),
            'descriptionmyturn' => '',
            'type' => 'activeplayer',
            'args' => 'argsForStatePrivate',
            'possibleactions' => [
                'actBack',
                'actPayForReaction',
            ],
            'transitions' => [
                'back' => $reactionsState,
                'paid' => $eventsState,
            ],
        ],
        $chooseNextState => [
            'name' => 'chooseNextReaction',
            'description' => clienttranslate(
                'There are multiple Reacts triggering. ${actplayer} (Dealer) is choosing the order to release them.'
            ),
            'descriptionmyturn' => clienttranslate(
                '${you} must choose which React is released to its owner next:'
            ),
            'type' => 'activeplayer',
            'args' => 'argsChooseNextReaction',
            'possibleactions' => ['actChooseNextReaction'],
            'transitions' => [
                '' => $eventsState,
            ],
        ],
    ];
};

$machinestates = [

    // The initial state. Please do not modify.
    States::GAME_SETUP => [
        "name" => "gameSetup",
        "description" => "",
        "type" => "manager",
        "action" => "stGameSetup",
        "transitions" => ["" => States::DECK_ASSIGNMENT],
    ],

    // Resolve Player Decks table option: manual picker or random unique assignment.
    States::DECK_ASSIGNMENT => [
        "name" => "deckAssignment",
        "description" => clienttranslate('Assigning starter decks...'),
        "type" => "game",
        "action" => "stDeckAssignment",
        "updateGameProgression" => false,
        "transitions" => [
            "pickDecks" => States::DECK_PICKER,
            "buildTable" => States::BUILD_TABLE,
        ],
    ],

    // First playable state: each player picks a starter deck (duplicates allowed).
    States::DECK_PICKER => [
        "name" => "deckPicker",
        "description" => clienttranslate('Other players must choose a starter deck'),
        "descriptionmyturn" => clienttranslate('${you} must choose a starter deck'),
        "type" => "multipleactiveplayer",
        "action" => "stDeckPicker",
        "args" => "argDeckPicker",
        "possibleactions" => [
            "actPickDeck",
        ],
        "transitions" => [
            "deckPicked" => States::BUILD_TABLE,
        ],
    ],

    // Materialize outfits + draw decks from player.deck_source.
    States::BUILD_TABLE => [
        "name" => "buildTable",
        "description" => clienttranslate('Building the town...'),
        "type" => "game",
        "action" => "stBuildDecks",
        "updateGameProgression" => true,
        "transitions" => [
            "" => States::SETUP_TABLE,
        ],
    ],

    // Queue EventTableSetup for "during setup" card reactions.
    States::SETUP_TABLE => [
        "name" => "setupTable",
        "description" => clienttranslate('Setting up the table...'),
        "type" => "game",
        "action" => "stSetupTable",
        "transitions" => [
            "" => States::SETUP_TABLE_EVENTS,
        ],
    ],

    // Drain World event queue from table setup (Grifters, etc. later).
    States::SETUP_TABLE_EVENTS => [
        "name" => "setupTableEvents",
        "description" => clienttranslate('Resolving setup events...'),
        "type" => "game",
        "action" => "stRunEvents",
        "transitions" => [
            "chooseNext" => States::SETUP_TABLE_CHOOSE_NEXT_ABILITY,
            "reaction" => States::SETUP_TABLE_REACTIONS,
            "pay" => States::SETUP_TABLE_PAY_FOR_REACTION,
            "endOfEvents" => States::TOSS_COIN,
            "endOfGame" => States::END_GAME,
        ],
    ],

    // DT2e setup step 2: random Dealer for the first Gamblin' phase.
    States::TOSS_COIN => [
        "name" => "tossCoin",
        "description" => clienttranslate('Tossing a coin for the Dealer...'),
        "type" => "game",
        "action" => "stTossCoin",
        "updateGameProgression" => true,
        "transitions" => [
            "" => States::CHOOSE_STARTING_DUDES,
        ],
    ],

    // DT2e setup step 4: each player picks starting gang from their chosen deck.
    States::CHOOSE_STARTING_DUDES => [
        "name" => "chooseStartingDudes",
        "description" => clienttranslate('Other players must choose starting dudes'),
        "descriptionmyturn" => clienttranslate('${you} must choose starting dudes (0 Ghost Rock selected)'),
        "type" => "multipleactiveplayer",
        "action" => "stChooseStartingDudes",
        "args" => "argChooseStartingDudes",
        "possibleactions" => [
            "actChooseStartingDudes",
        ],
        "transitions" => [
            "startingDudesChosen" => States::AFTER_STARTING_DUDES,
        ],
    ],

    // Route to Core deed side placement when anyone hired a Core deed.
    States::AFTER_STARTING_DUDES => [
        "name" => "afterStartingDudes",
        "description" => '',
        "type" => "game",
        "action" => "stAfterStartingDudes",
        "transitions" => [
            "needSide" => States::CHOOSE_CORE_DEED_SIDE,
            "done" => States::DRAW_PLAY_HANDS,
        ],
    ],

    // Play the selected Core deed left or right of the outfit.
    States::CHOOSE_CORE_DEED_SIDE => [
        "name" => "chooseCoreDeedSide",
        "description" => clienttranslate('Other players must place their Core deed'),
        "descriptionmyturn" => clienttranslate('${you} must choose whether to play your Core deed left or right of your Outfit'),
        "type" => "multipleactiveplayer",
        "action" => "stChooseCoreDeedSide",
        "args" => "argChooseCoreDeedSide",
        "possibleactions" => [
            "actChooseCoreDeedSide",
        ],
        "transitions" => [
            "coreDeedPlaced" => States::AFTER_STARTING_DUDES,
        ],
    ],

    // DT2e setup step 5: shuffle each deck and draw a five-card play hand.
    States::DRAW_PLAY_HANDS => [
        "name" => "drawPlayHands",
        "description" => clienttranslate('Drawing play hands...'),
        "type" => "game",
        "action" => "stDrawPlayHands",
        "updateGameProgression" => true,
        "transitions" => [
            // Placeholder until Grifter React after play hands lands.
            "" => States::NEW_DAY,
        ],
    ],

    // Start of Day: increment Day, Phase Gamblin', queue EventNewDay.
    States::NEW_DAY => [
        "name" => "newDay",
        "description" => clienttranslate('A new day dawns...'),
        "type" => "game",
        "action" => "stNewDay",
        "updateGameProgression" => true,
        "transitions" => [
            "" => States::NEW_DAY_EVENTS,
        ],
    ],

    // Drain World event queue from new day (per-day card resets, etc.).
    States::NEW_DAY_EVENTS => [
        "name" => "newDayEvents",
        "description" => clienttranslate('Resolving new day events...'),
        "type" => "game",
        "action" => "stRunEvents",
        "transitions" => [
            "chooseNext" => States::NEW_DAY_CHOOSE_NEXT_ABILITY,
            "reaction" => States::NEW_DAY_REACTIONS,
            "pay" => States::NEW_DAY_PAY_FOR_REACTION,
            "endOfEvents" => States::GAMBLIN_PHASE_BEGIN,
            "endOfGame" => States::END_GAME,
        ],
    ],

    // Start of Gamblin': queue EventGamblinPhaseBegin before ante / Lowball.
    States::GAMBLIN_PHASE_BEGIN => [
        "name" => "gamblinPhaseBegin",
        "description" => clienttranslate("Beginning Gamblin'..."),
        "type" => "game",
        "action" => "stGamblinPhaseBegin",
        "updateGameProgression" => true,
        "transitions" => [
            "" => States::GAMBLIN_PHASE_BEGIN_EVENTS,
        ],
    ],

    // Drain World event queue from Gamblin' phase begin.
    States::GAMBLIN_PHASE_BEGIN_EVENTS => [
        "name" => "gamblinPhaseBeginEvents",
        "description" => clienttranslate("Resolving Gamblin' events..."),
        "type" => "game",
        "action" => "stRunEvents",
        "transitions" => [
            "chooseNext" => States::GAMBLIN_PHASE_BEGIN_CHOOSE_NEXT_ABILITY,
            "reaction" => States::GAMBLIN_PHASE_BEGIN_REACTIONS,
            "pay" => States::GAMBLIN_PHASE_BEGIN_PAY_FOR_REACTION,
            "endOfEvents" => States::GAMBLIN,
            "endOfGame" => States::END_GAME,
        ],
    ],

    // DT2e Gamblin': ante 1 Ghost Rock each, draw Lowball hands, confirm ready.
    States::GAMBLIN => [
        "name" => "gamblin",
        "description" => clienttranslate('Other players must confirm their Lowball hands'),
        "descriptionmyturn" => clienttranslate('${you} must confirm your Lowball hand'),
        "type" => "multipleactiveplayer",
        "action" => "stGamblin",
        "args" => "argGamblin",
        "possibleactions" => [
            "actConfirmGamblin",
        ],
        "transitions" => [
            "gamblinDone" => States::GAMBLIN_RESOLUTION,
        ],
    ],

    // Reveal Lowball hands, resolve ties via Tied Hand Ranks, set Dealer.
    States::GAMBLIN_RESOLUTION => [
        "name" => "gamblinResolution",
        "description" => clienttranslate('Resolving Lowball...'),
        "type" => "game",
        "action" => "stGamblinResolution",
        "updateGameProgression" => true,
        "transitions" => [
            "" => States::GAMBLIN_RESOLUTION_EVENTS,
        ],
    ],

    // Drain World event queue from Lowball resolution (card Reacts).
    States::GAMBLIN_RESOLUTION_EVENTS => [
        "name" => "gamblinResolutionEvents",
        "description" => clienttranslate('Resolving Lowball reactions...'),
        "type" => "game",
        "action" => "stRunEvents",
        "transitions" => [
            "chooseNext" => States::GAMBLIN_RESOLUTION_CHOOSE_NEXT_ABILITY,
            "reaction" => States::GAMBLIN_RESOLUTION_REACTIONS,
            "pay" => States::GAMBLIN_RESOLUTION_PAY_FOR_REACTION,
            "endOfEvents" => States::CHEATIN_REVEAL_TRAITS_CHECK,
            "endOfGame" => States::END_GAME,
        ],
    ],

    // Optional cheatin'-reveal traits (Philip _24066) before Cheatin' Resolutions / shootout Resolution.
    States::CHEATIN_REVEAL_TRAITS_CHECK => [
        "name" => "cheatinRevealTraitsCheck",
        "description" => clienttranslate('Checking for cheatin\' hand traits...'),
        "type" => "game",
        "action" => "stCheatinRevealTraitsCheck",
        "transitions" => [
            "play" => States::CHEATIN_REVEAL_24066,
            "gamblin" => States::GAMBLIN_CHEATIN_RESOLUTION_CHECK,
            "shootout" => States::SHOOTOUT_RESOLUTION_CHECK,
        ],
    ],

    // Check whether any player revealed a cheatin' hand in Gamblin' before Production.
    States::GAMBLIN_CHEATIN_RESOLUTION_CHECK => [
        "name" => "gamblinCheatinResolutionCheck",
        "description" => clienttranslate('Checking for Cheatin\' Resolutions...'),
        "type" => "game",
        "action" => "stGamblinCheatinResolutionCheck",
        "transitions" => [
            "play" => States::GAMBLIN_CHEATIN_RESOLUTION_NEXT,
            "done" => States::GAMBLIN_PHASE_END,
        ],
    ],

    // Gamblin' Cheatin' Resolution window (dealer order: play a Cheatin' Resolution or pass).
    States::GAMBLIN_CHEATIN_RESOLUTION => [
        "name" => "gamblinCheatinResolution",
        "description" => clienttranslate('${actplayer} may play a Cheatin\' Resolution or pass'),
        "descriptionmyturn" => clienttranslate('${you} may play a Cheatin\' Resolution or pass'),
        "type" => "activeplayer",
        "args" => "argGamblinCheatinResolution",
        "possibleactions" => [
            "actGamblinCheatinResolutionPass",
            "actGamblinCheatinResolutionChosen",
        ],
        "transitions" => [
            "next" => States::GAMBLIN_CHEATIN_RESOLUTION_NEXT,
            "done" => States::GAMBLIN_PHASE_END,
            "24224" => States::CHEATIN_RESOLUTION_24224,
            "24165" => States::CHEATIN_RESOLUTION_24165,
            "24240" => States::CHEATIN_RESOLUTION_24240,
        ],
    ],

    // Auto-skip players with no available Gamblin' Cheatin' Resolution plays.
    States::GAMBLIN_CHEATIN_RESOLUTION_NEXT => [
        "name" => "gamblinCheatinResolutionNext",
        "description" => clienttranslate('Checking for Cheatin\' Resolutions...'),
        "type" => "game",
        "action" => "stGamblinCheatinResolutionNext",
        "transitions" => [
            "play" => States::GAMBLIN_CHEATIN_RESOLUTION,
            "done" => States::GAMBLIN_PHASE_END,
        ],
    ],

    // End of Gamblin': queue EventGamblinPhaseEnd before Production.
    States::GAMBLIN_PHASE_END => [
        "name" => "gamblinPhaseEnd",
        "description" => clienttranslate("Ending Gamblin'..."),
        "type" => "game",
        "action" => "stGamblinPhaseEnd",
        "updateGameProgression" => true,
        "transitions" => [
            "" => States::GAMBLIN_PHASE_END_EVENTS,
        ],
    ],

    // Drain World event queue from Gamblin' phase end.
    States::GAMBLIN_PHASE_END_EVENTS => [
        "name" => "gamblinPhaseEndEvents",
        "description" => clienttranslate("Resolving Gamblin' end events..."),
        "type" => "game",
        "action" => "stRunEvents",
        "transitions" => [
            "chooseNext" => States::GAMBLIN_PHASE_END_CHOOSE_NEXT_ABILITY,
            "reaction" => States::GAMBLIN_PHASE_END_REACTIONS,
            "pay" => States::GAMBLIN_PHASE_END_PAY_FOR_REACTION,
            "endOfEvents" => States::PRODUCTION_PHASE_BEGIN,
            "endOfGame" => States::END_GAME,
        ],
    ],

    // Start of Production: queue EventProductionPhaseBegin before collecting Ghost Rock.
    States::PRODUCTION_PHASE_BEGIN => [
        "name" => "productionPhaseBegin",
        "description" => clienttranslate('Beginning Production...'),
        "type" => "game",
        "action" => "stProductionPhaseBegin",
        "updateGameProgression" => true,
        "transitions" => [
            "" => States::PRODUCTION_PHASE_BEGIN_EVENTS,
        ],
    ],

    // Drain World event queue from Production phase begin.
    States::PRODUCTION_PHASE_BEGIN_EVENTS => [
        "name" => "productionPhaseBeginEvents",
        "description" => clienttranslate('Resolving Production events...'),
        "type" => "game",
        "action" => "stRunEvents",
        "transitions" => [
            "chooseNext" => States::PRODUCTION_PHASE_BEGIN_CHOOSE_NEXT_ABILITY,
            "reaction" => States::PRODUCTION_PHASE_BEGIN_REACTIONS,
            "pay" => States::PRODUCTION_PHASE_BEGIN_PAY_FOR_REACTION,
            "endOfEvents" => States::PRODUCTION_PHASE,
            "endOfGame" => States::END_GAME,
        ],
    ],

    // DT2e Production: collect Ghost Rock from outfits (deeds / other producers later).
    States::PRODUCTION_PHASE => [
        "name" => "productionPhase",
        "description" => clienttranslate('Collecting production...'),
        "type" => "game",
        "action" => "stProductionPhase",
        "updateGameProgression" => true,
        "transitions" => [
            "" => States::PRODUCTION_PHASE_END,
        ],
    ],

    // End of Production: queue EventProductionPhaseEnd before Upkeep.
    States::PRODUCTION_PHASE_END => [
        "name" => "productionPhaseEnd",
        "description" => clienttranslate('Ending Production...'),
        "type" => "game",
        "action" => "stProductionPhaseEnd",
        "updateGameProgression" => true,
        "transitions" => [
            "" => States::PRODUCTION_PHASE_END_EVENTS,
        ],
    ],

    // Drain World event queue from Production phase end.
    States::PRODUCTION_PHASE_END_EVENTS => [
        "name" => "productionPhaseEndEvents",
        "description" => clienttranslate('Resolving Production end events...'),
        "type" => "game",
        "action" => "stRunEvents",
        "transitions" => [
            "chooseNext" => States::PRODUCTION_PHASE_END_CHOOSE_NEXT_ABILITY,
            "reaction" => States::PRODUCTION_PHASE_END_REACTIONS,
            "pay" => States::PRODUCTION_PHASE_END_PAY_FOR_REACTION,
            "endOfEvents" => States::UPKEEP_PHASE_BEGIN,
            "endOfGame" => States::END_GAME,
        ],
    ],

    // Start of Upkeep: queue EventUpkeepPhaseBegin before paying Dude upkeep.
    States::UPKEEP_PHASE_BEGIN => [
        "name" => "upkeepPhaseBegin",
        "description" => clienttranslate('Beginning Upkeep...'),
        "type" => "game",
        "action" => "stUpkeepPhaseBegin",
        "updateGameProgression" => true,
        "transitions" => [
            "" => States::UPKEEP_PHASE_BEGIN_EVENTS,
        ],
    ],

    // Drain World event queue from Upkeep phase begin.
    States::UPKEEP_PHASE_BEGIN_EVENTS => [
        "name" => "upkeepPhaseBeginEvents",
        "description" => clienttranslate('Resolving Upkeep events...'),
        "type" => "game",
        "action" => "stRunEvents",
        "transitions" => [
            "chooseNext" => States::UPKEEP_PHASE_BEGIN_CHOOSE_NEXT_ABILITY,
            "reaction" => States::UPKEEP_PHASE_BEGIN_REACTIONS,
            "pay" => States::UPKEEP_PHASE_BEGIN_PAY_FOR_REACTION,
            "endOfEvents" => States::UPKEEP_REPAY_BANK,
            "endOfGame" => States::END_GAME,
        ],
    ],

    // DT2e: repay borrowed ante to the bank before discard / Dude upkeep.
    States::UPKEEP_REPAY_BANK => [
        "name" => "upkeepRepayBank",
        "description" => clienttranslate('Repaying the bank...'),
        "type" => "game",
        "action" => "stUpkeepRepayBank",
        "updateGameProgression" => true,
        "transitions" => [
            "" => States::UPKEEP_CHECK,
        ],
    ],

    // DT2e: before paying, discard unpaid Dudes when Stash cannot cover upkeep.
    States::UPKEEP_CHECK => [
        "name" => "upkeepCheck",
        "description" => clienttranslate('Checking upkeep...'),
        "type" => "game",
        "action" => "stUpkeepCheck",
        "updateGameProgression" => true,
        "transitions" => [
            "discard" => States::UPKEEP_DISCARD_DUDES,
            "pay" => States::UPKEEP_PHASE,
        ],
    ],

    States::UPKEEP_DISCARD_DUDES => [
        "name" => "upkeepDiscardDudes",
        "description" => clienttranslate('${actplayer} must discard Dudes to afford upkeep'),
        "descriptionmyturn" => clienttranslate('${you} must discard Dudes until you can afford upkeep'),
        "type" => "activeplayer",
        "args" => "argUpkeepDiscardDudes",
        "possibleactions" => [
            "actConfirmUpkeepDiscard",
        ],
        "transitions" => [
            "discardEvents" => States::UPKEEP_DISCARD_DUDES_EVENTS,
        ],
    ],

    States::UPKEEP_DISCARD_DUDES_EVENTS => [
        "name" => "upkeepDiscardDudesEvents",
        "description" => clienttranslate('Resolving upkeep discards...'),
        "type" => "game",
        "action" => "stRunEvents",
        "transitions" => [
            "chooseNext" => States::UPKEEP_DISCARD_DUDES_CHOOSE_NEXT_ABILITY,
            "reaction" => States::UPKEEP_DISCARD_DUDES_REACTIONS,
            "pay" => States::UPKEEP_DISCARD_DUDES_PAY_FOR_REACTION,
            "endOfEvents" => States::UPKEEP_CHECK,
            "endOfGame" => States::END_GAME,
        ],
    ],

    // DT2e Upkeep: pay ModifiedUpkeep for each in-play Dude.
    States::UPKEEP_PHASE => [
        "name" => "upkeepPhase",
        "description" => clienttranslate('Paying upkeep...'),
        "type" => "game",
        "action" => "stUpkeepPhase",
        "updateGameProgression" => true,
        "transitions" => [
            "" => States::UPKEEP_PHASE_END,
        ],
    ],

    // End of Upkeep: queue EventUpkeepPhaseEnd before High Noon.
    States::UPKEEP_PHASE_END => [
        "name" => "upkeepPhaseEnd",
        "description" => clienttranslate('Ending Upkeep...'),
        "type" => "game",
        "action" => "stUpkeepPhaseEnd",
        "updateGameProgression" => true,
        "transitions" => [
            "" => States::UPKEEP_PHASE_END_EVENTS,
        ],
    ],

    // Drain World event queue from Upkeep phase end.
    States::UPKEEP_PHASE_END_EVENTS => [
        "name" => "upkeepPhaseEndEvents",
        "description" => clienttranslate('Resolving Upkeep end events...'),
        "type" => "game",
        "action" => "stRunEvents",
        "transitions" => [
            "chooseNext" => States::UPKEEP_PHASE_END_CHOOSE_NEXT_ABILITY,
            "reaction" => States::UPKEEP_PHASE_END_REACTIONS,
            "pay" => States::UPKEEP_PHASE_END_PAY_FOR_REACTION,
            "endOfEvents" => States::HIGH_NOON_BEGIN,
            "endOfGame" => States::END_GAME,
        ],
    ],

    // Start of High Noon: set Phase, Dealer active, queue EventHighNoonBegin.
    States::HIGH_NOON_BEGIN => [
        "name" => "highNoonBegin",
        "description" => clienttranslate('Beginning High Noon...'),
        "type" => "game",
        "action" => "stHighNoonBegin",
        "updateGameProgression" => true,
        "transitions" => [
            "" => States::HIGH_NOON_BEGIN_EVENTS,
        ],
    ],

    // Drain World event queue from High Noon begin.
    States::HIGH_NOON_BEGIN_EVENTS => [
        "name" => "highNoonBeginEvents",
        "description" => clienttranslate('Resolving High Noon events...'),
        "type" => "game",
        "action" => "stRunEvents",
        "transitions" => [
            "chooseNext" => States::HIGH_NOON_BEGIN_CHOOSE_NEXT_ABILITY,
            "reaction" => States::HIGH_NOON_BEGIN_REACTIONS,
            "pay" => States::HIGH_NOON_BEGIN_PAY_FOR_REACTION,
            "endOfEvents" => States::HIGH_NOON,
            "endOfGame" => States::END_GAME,
        ],
    ],

    // DT2e High Noon: Dealer acts first; Noon plays until sequential pass.
    States::HIGH_NOON => [
        "name" => "highNoon",
        "description" => clienttranslate('${actplayer} must take a High Noon action'),
        "descriptionmyturn" => clienttranslate('${you} must take a High Noon action'),
        "type" => "activeplayer",
        "args" => "argHighNoon",
        "possibleactions" => [
            "actPlayDeed",
            "actBuyGoods",
            "actLearnSpell",
            "actInventGadget",
            "actRecruitDude",
            "actMoveDude",
            "actTradeGoods",
            "actCallOutDude",
            "actActin",
            "actHighNoonPass",
        ],
        "transitions" => [
            "buildDeed" => States::HIGH_NOON_BUILD_DEED,
            "buyGoods" => States::HIGH_NOON_BUY_GOODS_SELECT_GOODS,
            "learnSpell" => States::HIGH_NOON_LEARN_SPELL_SELECT_SPELL,
            "inventGadget" => States::HIGH_NOON_INVENT_GADGET_SELECT_GADGET,
            "recruitDude" => States::HIGH_NOON_RECRUIT_DUDE,
            "moveDude" => States::HIGH_NOON_MOVE_SELECT_DUDE,
            "tradeGoods" => States::HIGH_NOON_TRADE_SELECT_LOCATION,
            "callOut" => States::HIGH_NOON_CALL_OUT_SELECT_LEADER,
            "actin" => States::HIGH_NOON_ACTIN_CHOOSE_ACTION,
            "24009" => States::HIGH_NOON_24009,
            "24012" => States::HIGH_NOON_24012,
            "24078" => States::HIGH_NOON_24078,
            "24079" => States::HIGH_NOON_24079,
            "24081" => States::HIGH_NOON_24081,
            "24105" => States::HIGH_NOON_24105,
            "24112" => States::HIGH_NOON_24112,
            "24113" => States::HIGH_NOON_24113,
            "24111" => States::HIGH_NOON_24111,
            "24114" => States::HIGH_NOON_24114,
            "24116" => States::HIGH_NOON_24116,
            "24123" => States::HIGH_NOON_24123,
            "24121" => States::HIGH_NOON_24121,
            "24141" => States::HIGH_NOON_24141,
            "24125" => States::HIGH_NOON_24125,
            "24117" => States::HIGH_NOON_24117,
            "24015" => States::HIGH_NOON_24015,
            "24077" => States::HIGH_NOON_24077,
            "24155" => States::HIGH_NOON_24155,
            "24216" => States::HIGH_NOON_24216,
            "24223_1" => States::HIGH_NOON_24223_1,
            "24223_2" => States::HIGH_NOON_24223_2,
            "24226" => States::HIGH_NOON_24226,
            "24235" => States::HIGH_NOON_24235,
            "24238" => States::HIGH_NOON_24238,
            "next" => States::HIGH_NOON,
            "done" => States::HIGH_NOON_END,
        ],
    ],

    // High Noon Actin': pick which printed Noon Action to resolve (4.7 in-play + 4.8 hand).
    States::HIGH_NOON_ACTIN_CHOOSE_ACTION => [
        "name" => "highNoonActinChooseAction",
        "description" => clienttranslate('${actplayer} must choose a Noon Action'),
        "descriptionmyturn" => clienttranslate('${you} must choose a Noon Action'),
        "type" => "activeplayer",
        "args" => "argHighNoonActinChooseAction",
        "possibleactions" => [
            "actHighNoonActinChosen",
            "actBack",
        ],
        "transitions" => [
            "24009" => States::HIGH_NOON_24009,
            "24012" => States::HIGH_NOON_24012,
            "24078" => States::HIGH_NOON_24078,
            "24079" => States::HIGH_NOON_24079,
            "24081" => States::HIGH_NOON_24081,
            "24105" => States::HIGH_NOON_24105,
            "24112" => States::HIGH_NOON_24112,
            "24113" => States::HIGH_NOON_24113,
            "24111" => States::HIGH_NOON_24111,
            "24114" => States::HIGH_NOON_24114,
            "24116" => States::HIGH_NOON_24116,
            "24123" => States::HIGH_NOON_24123,
            "24121" => States::HIGH_NOON_24121,
            "24141" => States::HIGH_NOON_24141,
            "24125" => States::HIGH_NOON_24125,
            "24117" => States::HIGH_NOON_24117,
            "24015" => States::HIGH_NOON_24015,
            "24077" => States::HIGH_NOON_24077,
            "24155" => States::HIGH_NOON_24155,
            "24216" => States::HIGH_NOON_24216,
            "24223_1" => States::HIGH_NOON_24223_1,
            "24223_2" => States::HIGH_NOON_24223_2,
            "24226" => States::HIGH_NOON_24226,
            "24235" => States::HIGH_NOON_24235,
            "24238" => States::HIGH_NOON_24238,
            // In-play Dude Job (Jessica Patchett): startInPlayJob runs from this seat, so it
            // needs the tie-break state plus the same exits beginJobAfterMarkEffects uses.
            "24090" => States::HIGH_NOON_24090,
            "24073" => States::HIGH_NOON_24073,
            "formLeaderPosse" => States::JOB_FORM_LEADER_POSSE,
            "formMarkPosse" => States::JOB_FORM_MARK_POSSE,
            "checkOpposition" => States::JOB_CHECK_OPPOSITION,
            "chooseLeader" => States::HIGH_NOON_IN_HAND_ACTION_CHOOSE_LEADER,
            // No-leader hand Actions pay+trigger while still on this seat.
            "endOfEvents" => States::HIGH_NOON,
            "back" => States::HIGH_NOON,
        ],
    ],

    // Hand Action: choose Job / ability leader (pay+trigger folds into Confirm).
    States::HIGH_NOON_IN_HAND_ACTION_CHOOSE_LEADER => [
        "name" => "highNoonInHandActionChooseLeader",
        "description" => clienttranslate('${actplayer} is choosing options for a Noon Action'),
        "descriptionmyturn" => clienttranslate('${you} must choose a Dude to lead'),
        "type" => "activeplayer",
        "args" => "argHighNoonInHandActionChooseLeader",
        "possibleactions" => [
            "actSelectInHandActionLeader",
            "actBack",
        ],
        "transitions" => [
            "24216" => States::HIGH_NOON_24216,
            "24235" => States::HIGH_NOON_24235,
            "endOfEvents" => States::HIGH_NOON,
            "back" => States::HIGH_NOON_ACTIN_CHOOSE_ACTION,
        ],
    ],

    // Job: leader forms posse (4-step join rules).
    States::JOB_FORM_LEADER_POSSE => [
        "name" => "jobFormLeaderPosse",
        "description" => clienttranslate('${actplayer} ${job_form_prompt}'),
        "descriptionmyturn" => clienttranslate('${you} ${job_form_prompt}'),
        "type" => "activeplayer",
        "args" => "argJobFormLeaderPosse",
        "possibleactions" => [
            "actJoinJobPosse",
            "actLeaveJobPosse",
            "actDoneFormingJobPosse",
        ],
        "transitions" => [
            "continue" => States::JOB_FORM_LEADER_POSSE,
            "formMarkPosse" => States::JOB_FORM_MARK_POSSE,
            "checkOpposition" => States::JOB_CHECK_OPPOSITION,
            "next" => States::HIGH_NOON,
        ],
    ],

    // Job: mark controller may oppose.
    States::JOB_FORM_MARK_POSSE => [
        "name" => "jobFormMarkPosse",
        "description" => clienttranslate('${actplayer} may oppose the job'),
        "descriptionmyturn" => clienttranslate('${you} may oppose the job'),
        "type" => "activeplayer",
        "args" => "argJobFormMarkPosse",
        "possibleactions" => [
            "actJoinJobPosse",
            "actLeaveJobPosse",
            "actDoneFormingJobPosse",
        ],
        "transitions" => [
            "continue" => States::JOB_FORM_MARK_POSSE,
            "checkOpposition" => States::JOB_CHECK_OPPOSITION,
        ],
    ],

    States::JOB_CHECK_OPPOSITION => [
        "name" => "jobCheckOpposition",
        "description" => '',
        "descriptionmyturn" => '',
        "type" => "game",
        "action" => "stJobCheckOpposition",
        "transitions" => [
            "resolve" => States::JOB_RESOLVE,
            "shootoutPlays" => States::SHOOTOUT_PLAYS_CHECK,
            "end" => States::SHOOTOUT_END,
        ],
    ],

    States::JOB_RESOLVE => [
        "name" => "jobResolve",
        "description" => '',
        "descriptionmyturn" => '',
        "type" => "game",
        "action" => "stJobResolve",
        "transitions" => [
            "aceAttachments" => States::HIGH_NOON_24216_ACE,
            "next" => States::HIGH_NOON,
            "done" => States::HIGH_NOON_END,
        ],
    ],

    // DT2e 4.9: choose an unbooted Dude to issue a callout.
    States::HIGH_NOON_CALL_OUT_SELECT_LEADER => [
        "name" => "highNoonCallOutSelectLeader",
        "description" => clienttranslate('${actplayer} is choosing options for a Noon Action'),
        "descriptionmyturn" => clienttranslate('${you} must choose a Dude to call out with'),
        "type" => "activeplayer",
        "args" => "argHighNoonCallOutSelectLeader",
        "possibleactions" => [
            "actSelectCallOutLeader",
            "actBack",
        ],
        "transitions" => [
            "selectMark" => States::HIGH_NOON_CALL_OUT_SELECT_MARK,
            "back" => States::HIGH_NOON,
        ],
    ],

    // DT2e 4.9: choose an opposing Dude at the same location (not at their home).
    States::HIGH_NOON_CALL_OUT_SELECT_MARK => [
        "name" => "highNoonCallOutSelectMark",
        "description" => clienttranslate('${actplayer} is choosing options for a Noon Action'),
        "descriptionmyturn" => clienttranslate('${you} must choose a Dude to call out'),
        "type" => "activeplayer",
        "args" => "argHighNoonCallOutSelectMark",
        "possibleactions" => [
            "actSelectCallOutMark",
            "actBack",
        ],
        "transitions" => [
            "respond" => States::HIGH_NOON_CALL_OUT_RESPOND,
            "accept" => States::SHOOTOUT_BEGIN,
            "back" => States::HIGH_NOON_CALL_OUT_SELECT_LEADER,
            "next" => States::HIGH_NOON,
            "done" => States::HIGH_NOON_END,
        ],
    ],

    // DT2e 4.9: mark accepts or refuses (booted marks cannot refuse).
    States::HIGH_NOON_CALL_OUT_RESPOND => [
        "name" => "highNoonCallOutRespond",
        "description" => clienttranslate('${actplayer} must accept or refuse the callout'),
        "descriptionmyturn" => clienttranslate('${you} must accept or refuse the callout'),
        "type" => "activeplayer",
        "args" => "argHighNoonCallOutRespond",
        "possibleactions" => [
            "actAcceptCallOut",
            "actRefuseCallOut",
        ],
        "transitions" => [
            "accept" => States::SHOOTOUT_BEGIN,
            "next" => States::HIGH_NOON,
            "done" => States::HIGH_NOON_END,
        ],
    ],

    // Shootout begin: seed leader/mark into posses and open the panel.
    States::SHOOTOUT_BEGIN => [
        "name" => "shootoutBegin",
        "description" => clienttranslate('A shootout begins...'),
        "type" => "game",
        "action" => "stShootoutBegin",
        "updateGameProgression" => true,
        "transitions" => [
            "" => States::SHOOTOUT_FORM_LEADER_POSSE,
            "shootoutFormLeader" => States::SHOOTOUT_FORM_LEADER_POSSE,
            "end" => States::SHOOTOUT_END,
        ],
    ],

    // Form the leader's posse (leader already joined).
    States::SHOOTOUT_FORM_LEADER_POSSE => [
        "name" => "shootoutFormLeaderPosse",
        "description" => clienttranslate('${actplayer} must form their posse'),
        "descriptionmyturn" => clienttranslate('${you} must form your posse by adding Dudes'),
        "type" => "activeplayer",
        "args" => "argShootoutFormPosse",
        "possibleactions" => [
            "actJoinPosse",
            "actLeavePosse",
            "actDoneFormingPosse",
        ],
        "transitions" => [
            "join" => States::SHOOTOUT_FORM_LEADER_POSSE,
            "markPosse" => States::SHOOTOUT_FORM_MARK_POSSE,
            "end" => States::SHOOTOUT_END,
        ],
    ],

    // Form the mark's posse (mark already joined).
    States::SHOOTOUT_FORM_MARK_POSSE => [
        "name" => "shootoutFormMarkPosse",
        "description" => clienttranslate('${actplayer} must form their posse'),
        "descriptionmyturn" => clienttranslate('${you} must form your posse by adding Dudes'),
        "type" => "activeplayer",
        "args" => "argShootoutFormPosse",
        "possibleactions" => [
            "actJoinPosse",
            "actLeavePosse",
            "actDoneFormingPosse",
        ],
        "transitions" => [
            "join" => States::SHOOTOUT_FORM_MARK_POSSE,
            "plays" => States::SHOOTOUT_PLAYS_CHECK,
            "end" => States::SHOOTOUT_END,
        ],
    ],

    // Auto-skip players with no available Shootout plays.
    States::SHOOTOUT_PLAYS_CHECK => [
        "name" => "shootoutPlaysCheck",
        "description" => clienttranslate('Checking for Shootout plays...'),
        "type" => "game",
        "action" => "stShootoutPlaysCheck",
        "transitions" => [
            "play" => States::SHOOTOUT_PLAYS,
            "done" => States::SHOOTOUT_CHOOSE_SHOOTER,
            "end" => States::SHOOTOUT_END,
        ],
    ],

    // Shootout plays (pass / play in-play Shootout Actions).
    States::SHOOTOUT_PLAYS => [
        "name" => "shootoutPlays",
        "description" => clienttranslate('${actplayer} must make a Shootout play or pass'),
        "descriptionmyturn" => clienttranslate('${you} must make a Shootout play or pass'),
        "type" => "activeplayer",
        "args" => "argShootoutPlays",
        "possibleactions" => [
            "actShootoutPass",
            "actShootoutPlayChosen",
        ],
        "transitions" => [
            "next" => States::SHOOTOUT_PLAYS_CHECK,
            "done" => States::SHOOTOUT_CHOOSE_SHOOTER,
            "end" => States::SHOOTOUT_END,
            "24181" => States::SHOOTOUT_24181,
            "24094" => States::SHOOTOUT_24094,
            "24071" => States::SHOOTOUT_24071,
            "24076" => States::SHOOTOUT_24076,
            "24118" => States::SHOOTOUT_24118,
            "24145" => States::SHOOTOUT_24145,
            "24153" => States::SHOOTOUT_24153,
            "24163" => States::SHOOTOUT_24163,
            "24149" => States::SHOOTOUT_24149,
            "24151" => States::SHOOTOUT_24151,
            "24160" => States::SHOOTOUT_24160,
            "24236" => States::SHOOTOUT_24236,
            "24228" => States::SHOOTOUT_24228,
            "24231" => States::SHOOTOUT_24231,
            "24221" => States::SHOOTOUT_24221,
            "24220" => States::SHOOTOUT_24220,
        ],
    ],

    // Choose shooters (Dealer's side first among leader/mark).
    States::SHOOTOUT_CHOOSE_SHOOTER => [
        "name" => "shootoutChooseShooter",
        "description" => clienttranslate('${actplayer} must choose a shooter'),
        "descriptionmyturn" => clienttranslate('${you} must choose a shooter'),
        "type" => "activeplayer",
        "args" => "argShootoutChooseShooter",
        "possibleactions" => [
            "actChooseShooter",
        ],
        "transitions" => [
            "next" => States::SHOOTOUT_CHOOSE_SHOOTER,
            "draw" => States::SHOOTOUT_DRAW,
            "end" => States::SHOOTOUT_END,
        ],
    ],

    // Draw 5 + stud into GamblingHand (same location as Lowball).
    States::SHOOTOUT_DRAW => [
        "name" => "shootoutDraw",
        "description" => clienttranslate('Drawing shootout hands...'),
        "type" => "game",
        "action" => "stShootoutDraw",
        "updateGameProgression" => true,
        "transitions" => [
            "" => States::SHOOTOUT_PREPARE_HAND,
        ],
    ],

    // Use draw bonus and lock in a five-card draw hand.
    States::SHOOTOUT_PREPARE_HAND => [
        "name" => "shootoutPrepareHand",
        "description" => clienttranslate('Players are preparing their shootout hands'),
        "descriptionmyturn" => clienttranslate('${you} must prepare your shootout hand (Choose 5 cards)'),
        "type" => "multipleactiveplayer",
        "action" => "stShootoutPrepareHand",
        "args" => "argShootoutPrepareHand",
        "possibleactions" => [
            "actUseDrawBonus",
            "actConfirmShootoutHand",
        ],
        "transitions" => [
            "handsReady" => States::SHOOTOUT_REVEAL,
        ],
    ],

    // Reveal draw hands (highest wins).
    States::SHOOTOUT_REVEAL => [
        "name" => "shootoutReveal",
        "description" => clienttranslate('Revealing shootout hands...'),
        "type" => "game",
        "action" => "stShootoutReveal",
        "updateGameProgression" => true,
        "transitions" => [
            "" => States::SHOOTOUT_RESOLUTION_CHECK,
            "traits" => States::CHEATIN_REVEAL_TRAITS_CHECK,
        ],
    ],

    // Auto-skip players with no available Resolution plays.
    States::SHOOTOUT_RESOLUTION_CHECK => [
        "name" => "shootoutResolutionCheck",
        "description" => clienttranslate('Checking for Resolution plays...'),
        "type" => "game",
        "action" => "stShootoutResolutionCheck",
        "transitions" => [
            "play" => States::SHOOTOUT_RESOLUTION,
            "done" => States::SHOOTOUT_COMPARE,
            "end" => States::SHOOTOUT_END,
        ],
    ],

    // Resolution abilities (pass / play in-play Resolutions).
    States::SHOOTOUT_RESOLUTION => [
        "name" => "shootoutResolution",
        "description" => clienttranslate('${actplayer} must play a Resolution or pass'),
        "descriptionmyturn" => clienttranslate('${you} must play a Resolution or pass'),
        "type" => "activeplayer",
        "args" => "argShootoutResolution",
        "possibleactions" => [
            "actShootoutResolutionPass",
            "actShootoutResolutionChosen",
        ],
        "transitions" => [
            "next" => States::SHOOTOUT_RESOLUTION_CHECK,
            "done" => States::SHOOTOUT_COMPARE,
            "end" => States::SHOOTOUT_END,
            "24085" => States::SHOOTOUT_RESOLUTION_24085,
            "24162_cheatin" => States::SHOOTOUT_RESOLUTION_24162_CHEATIN,
            "24162" => States::SHOOTOUT_RESOLUTION_24162,
            "24165" => States::CHEATIN_RESOLUTION_24165,
            "24224" => States::CHEATIN_RESOLUTION_24224,
            "24240" => States::CHEATIN_RESOLUTION_24240,
            "24257" => States::SHOOTOUT_RESOLUTION_24257,
        ],
    ],

    // Compare ranks, set casualties, discard draw hands.
    States::SHOOTOUT_COMPARE => [
        "name" => "shootoutCompare",
        "description" => clienttranslate('Comparing shootout hands...'),
        "type" => "game",
        "action" => "stShootoutCompare",
        "updateGameProgression" => true,
        "transitions" => [
            "casualties" => States::SHOOTOUT_CASUALTIES,
            "flee" => States::SHOOTOUT_FLEE_OR_FIGHT,
        ],
    ],

    // Take casualties (discard / ace dudes and Sidekicks).
    States::SHOOTOUT_CASUALTIES => [
        "name" => "shootoutCasualties",
        "description" => clienttranslate('${actplayer} must suffer casualties'),
        "descriptionmyturn" => clienttranslate('${you} must suffer casualties (${casualties_remaining} remaining)'),
        "type" => "activeplayer",
        "args" => "argShootoutCasualties",
        "possibleactions" => [
            "actShootoutCasualtyDiscard",
            "actShootoutCasualtyAce",
            "actShootoutCasualtySendHome",
        ],
        "transitions" => [
            "next" => States::SHOOTOUT_CASUALTIES,
            "flee" => States::SHOOTOUT_FLEE_OR_FIGHT,
            "end" => States::SHOOTOUT_END,
        ],
    ],

    // Flee home booted or stand and fight another round.
    States::SHOOTOUT_FLEE_OR_FIGHT => [
        "name" => "shootoutFleeOrFight",
        "description" => clienttranslate('${actplayer} must flee or stand and fight'),
        "descriptionmyturn" => clienttranslate('${you} must choose which Dudes flee (or stand and fight)'),
        "type" => "activeplayer",
        "args" => "argShootoutFleeOrFight",
        "possibleactions" => [
            "actShootoutFleeOrFight",
        ],
        "transitions" => [
            "next" => States::SHOOTOUT_FLEE_OR_FIGHT,
            "round" => States::SHOOTOUT_PLAYS_CHECK,
            "end" => States::SHOOTOUT_END,
        ],
    ],

    // Dissolve posses and resume High Noon after the caller's play.
    States::SHOOTOUT_END => [
        "name" => "shootoutEnd",
        "description" => clienttranslate('Ending the shootout...'),
        "type" => "game",
        "action" => "stShootoutEnd",
        "updateGameProgression" => true,
        "transitions" => [
            "next" => States::HIGH_NOON,
            "done" => States::HIGH_NOON_END,
            "jobResolve" => States::JOB_RESOLVE,
        ],
    ],

    // DT2e 4.1: choose an affordable Dude from the play hand to recruit at home.
    States::HIGH_NOON_RECRUIT_DUDE => [
        "name" => "highNoonRecruitDude",
        "description" => clienttranslate('${actplayer} is choosing options for a Noon Action'),
        "descriptionmyturn" => clienttranslate('${you} must choose a Dude to recruit'),
        "type" => "activeplayer",
        "args" => "argHighNoonRecruitDude",
        "possibleactions" => [
            "actSelectRecruitDude",
            "actBack",
        ],
        "transitions" => [
            "next" => States::HIGH_NOON,
            "back" => States::HIGH_NOON,
            "done" => States::HIGH_NOON_END,
        ],
    ],

    // DT2e 4.5: choose a buildable deed from the play hand.
    States::HIGH_NOON_BUILD_DEED => [
        "name" => "highNoonBuildDeed",
        "description" => clienttranslate('${actplayer} is choosing options for a Noon Action'),
        "descriptionmyturn" => clienttranslate('${you} must choose a deed to play'),
        "type" => "activeplayer",
        "args" => "argHighNoonBuildDeed",
        "possibleactions" => [
            "actBuildDeed",
            "actBack",
        ],
        "transitions" => [
            "next" => States::HIGH_NOON,
            "back" => States::HIGH_NOON,
            "done" => States::HIGH_NOON_END,
        ],
    ],

    // DT2e 4.6: choose an unbooted Dude to move.
    States::HIGH_NOON_MOVE_SELECT_DUDE => [
        "name" => "highNoonMoveSelectDude",
        "description" => clienttranslate('${actplayer} is choosing options for a Noon Action'),
        "descriptionmyturn" => clienttranslate('${you} must choose a Dude to move'),
        "type" => "activeplayer",
        "args" => "argHighNoonMoveSelectDude",
        "possibleactions" => [
            "actSelectMoveDude",
            "actBack",
        ],
        "transitions" => [
            "destination" => States::HIGH_NOON_MOVE_SELECT_DESTINATION,
            "back" => States::HIGH_NOON,
        ],
    ],

    // DT2e 4.6: choose destination (deed / home / Town Square).
    States::HIGH_NOON_MOVE_SELECT_DESTINATION => [
        "name" => "highNoonMoveSelectDestination",
        "description" => clienttranslate('${actplayer} is choosing options for a Noon Action'),
        "descriptionmyturn" => clienttranslate('${you} must choose where to move'),
        "type" => "activeplayer",
        "args" => "argHighNoonMoveSelectDestination",
        "possibleactions" => [
            "actSelectMoveDestination",
            "actBack",
        ],
        "transitions" => [
            "next" => States::HIGH_NOON,
            "back" => States::HIGH_NOON_MOVE_SELECT_DUDE,
            "done" => States::HIGH_NOON_END,
        ],
    ],

    // DT2e 4.2: choose an affordable goods from the play hand.
    States::HIGH_NOON_BUY_GOODS_SELECT_GOODS => [
        "name" => "highNoonBuyGoodsSelectGoods",
        "description" => clienttranslate('${actplayer} is choosing options for a Noon Action'),
        "descriptionmyturn" => clienttranslate('${you} must choose a goods to buy'),
        "type" => "activeplayer",
        "args" => "argHighNoonBuyGoodsSelectGoods",
        "possibleactions" => [
            "actSelectBuyGoods",
            "actBack",
        ],
        "transitions" => [
            "selectDude" => States::HIGH_NOON_BUY_GOODS_SELECT_DUDE,
            "back" => States::HIGH_NOON,
        ],
    ],

    // DT2e 4.2: choose an unbooted Dude at a controlled location to attach the goods.
    States::HIGH_NOON_BUY_GOODS_SELECT_DUDE => [
        "name" => "highNoonBuyGoodsSelectDude",
        "description" => clienttranslate('${actplayer} is choosing options for a Noon Action'),
        "descriptionmyturn" => clienttranslate('${you} must choose a Dude to attach the goods to'),
        "type" => "activeplayer",
        "args" => "argHighNoonBuyGoodsSelectDude",
        "possibleactions" => [
            "actAttachBuyGoods",
            "actBack",
        ],
        "transitions" => [
            "next" => States::HIGH_NOON,
            "back" => States::HIGH_NOON_BUY_GOODS_SELECT_GOODS,
            "done" => States::HIGH_NOON_END,
        ],
    ],

    // DT2e 4.4: choose an affordable spell from the play hand.
    States::HIGH_NOON_LEARN_SPELL_SELECT_SPELL => [
        "name" => "highNoonLearnSpellSelectSpell",
        "description" => clienttranslate('${actplayer} is choosing options for a Noon Action'),
        "descriptionmyturn" => clienttranslate('${you} must choose a spell to learn'),
        "type" => "activeplayer",
        "args" => "argHighNoonLearnSpellSelectSpell",
        "possibleactions" => [
            "actSelectLearnSpell",
            "actBack",
        ],
        "transitions" => [
            "selectDude" => States::HIGH_NOON_LEARN_SPELL_SELECT_DUDE,
            "back" => States::HIGH_NOON,
        ],
    ],

    // DT2e 4.4: choose an unbooted matching spellcaster at a controlled location.
    States::HIGH_NOON_LEARN_SPELL_SELECT_DUDE => [
        "name" => "highNoonLearnSpellSelectDude",
        "description" => clienttranslate('${actplayer} is choosing options for a Noon Action'),
        "descriptionmyturn" => clienttranslate('${you} must choose a Dude to learn the spell'),
        "type" => "activeplayer",
        "args" => "argHighNoonLearnSpellSelectDude",
        "possibleactions" => [
            "actAttachLearnSpell",
            "actBack",
        ],
        "transitions" => [
            "next" => States::HIGH_NOON,
            "back" => States::HIGH_NOON_LEARN_SPELL_SELECT_SPELL,
            "done" => States::HIGH_NOON_END,
        ],
    ],

    // DT2e p. 29: choose an affordable Gadget from the play hand to invent.
    States::HIGH_NOON_INVENT_GADGET_SELECT_GADGET => [
        "name" => "highNoonInventGadgetSelectGadget",
        "description" => clienttranslate('${actplayer} is choosing options for a Noon Action'),
        "descriptionmyturn" => clienttranslate('${you} must choose a Gadget to invent'),
        "type" => "activeplayer",
        "args" => "argHighNoonInventGadgetSelectGadget",
        "possibleactions" => [
            "actSelectInventGadget",
            "actBack",
        ],
        "transitions" => [
            "selectInventor" => States::HIGH_NOON_INVENT_GADGET_SELECT_INVENTOR,
            "back" => States::HIGH_NOON,
        ],
    ],

    // DT2e p. 29: choose an unbooted Mad Scientist at a controlled location to boot and invent.
    States::HIGH_NOON_INVENT_GADGET_SELECT_INVENTOR => [
        "name" => "highNoonInventGadgetSelectInventor",
        "description" => clienttranslate('${actplayer} is choosing options for a Noon Action'),
        "descriptionmyturn" => clienttranslate('${you} must choose an unbooted Mad Scientist at a controlled location'),
        "type" => "activeplayer",
        "args" => "argHighNoonInventGadgetSelectInventor",
        "possibleactions" => [
            "actConfirmInventGadget",
            "actBack",
        ],
        "transitions" => [
            "joker" => States::HIGH_NOON_INVENT_GADGET_JOKER,
            "placeDeed" => States::HIGH_NOON_INVENT_GADGET_PLACE_DEED,
            "next" => States::HIGH_NOON,
            "back" => States::HIGH_NOON_INVENT_GADGET_SELECT_GADGET,
            "done" => States::HIGH_NOON_END,
        ],
    ],

    // DT2e p. 29: choose Joker pull value (1–13) during Gadget invention.
    States::HIGH_NOON_INVENT_GADGET_JOKER => [
        "name" => "highNoonInventGadgetJoker",
        "description" => clienttranslate('${actplayer} must choose a value for the Joker pull'),
        "descriptionmyturn" => clienttranslate('${you} must choose the Joker\'s pull value (1–13)'),
        "type" => "activeplayer",
        "args" => "argHighNoonInventGadgetJoker",
        "possibleactions" => [
            "actChooseInventGadgetJokerValue",
        ],
        "transitions" => [
            "placeDeed" => States::HIGH_NOON_INVENT_GADGET_PLACE_DEED,
            "next" => States::HIGH_NOON,
            "done" => States::HIGH_NOON_END,
        ],
    ],

    // DT2e p. 29: place a newly invented in-town Gadget Deed on left or right end of street.
    States::HIGH_NOON_INVENT_GADGET_PLACE_DEED => [
        "name" => "highNoonInventGadgetPlaceDeed",
        "description" => clienttranslate('${actplayer} must choose where to place the invented Gadget Deed'),
        "descriptionmyturn" => clienttranslate('${you} must choose which end of your street to place the Gadget Deed'),
        "type" => "activeplayer",
        "args" => "argHighNoonInventGadgetPlaceDeed",
        "possibleactions" => [
            "actPlaceInventedDeed",
        ],
        "transitions" => [
            "next" => States::HIGH_NOON,
            "done" => States::HIGH_NOON_END,
        ],
    ],

    // DT2e 4.3: choose a controlled location; all your Dudes there may trade.
    States::HIGH_NOON_TRADE_SELECT_LOCATION => [
        "name" => "highNoonTradeSelectLocation",
        "description" => clienttranslate('${actplayer} is choosing options for a Noon Action'),
        "descriptionmyturn" => clienttranslate('${you} must choose a location to trade goods'),
        "type" => "activeplayer",
        "args" => "argHighNoonTradeSelectLocation",
        "possibleactions" => [
            "actSelectTradeLocation",
            "actBack",
        ],
        "transitions" => [
            "moveGoods" => States::HIGH_NOON_TRADE_MOVE_GOODS,
            "back" => States::HIGH_NOON,
        ],
    ],

    // DT2e 4.3: move any number of goods among Dudes at the locked controlled location.
    States::HIGH_NOON_TRADE_MOVE_GOODS => [
        "name" => "highNoonTradeMoveGoods",
        "description" => clienttranslate('${actplayer} is choosing options for a Noon Action'),
        "descriptionmyturn" => clienttranslate('${you} must select a Good and a Dude, then Confirm to activate the trade.  Click Done when all trades are complete.'),
        "type" => "activeplayer",
        "args" => "argHighNoonTradeMoveGoods",
        "possibleactions" => [
            "actTradeMoveGoods",
            "actDoneTradeGoods",
            "actBack",
        ],
        "transitions" => [
            "continue" => States::HIGH_NOON_TRADE_MOVE_GOODS,
            "next" => States::HIGH_NOON,
            "back" => States::HIGH_NOON_TRADE_SELECT_LOCATION,
            "done" => States::HIGH_NOON_END,
        ],
    ],

    // End of High Noon: queue EventHighNoonEnd before Sundown.
    States::HIGH_NOON_END => [
        "name" => "highNoonEnd",
        "description" => clienttranslate('Ending High Noon...'),
        "type" => "game",
        "action" => "stHighNoonEnd",
        "updateGameProgression" => true,
        "transitions" => [
            "" => States::HIGH_NOON_END_EVENTS,
        ],
    ],

    // Drain World event queue from High Noon end.
    States::HIGH_NOON_END_EVENTS => [
        "name" => "highNoonEndEvents",
        "description" => clienttranslate('Resolving High Noon end events...'),
        "type" => "game",
        "action" => "stRunEvents",
        "transitions" => [
            "chooseNext" => States::HIGH_NOON_END_CHOOSE_NEXT_ABILITY,
            "reaction" => States::HIGH_NOON_END_REACTIONS,
            "pay" => States::HIGH_NOON_END_PAY_FOR_REACTION,
            "endOfEvents" => States::SUNDOWN_BEGIN,
            "endOfGame" => States::END_GAME,
        ],
    ],

    // Start of Sundown: set Phase, queue EventSundownBegin ("during sundown").
    States::SUNDOWN_BEGIN => [
        "name" => "sundownBegin",
        "description" => clienttranslate('Beginning Sundown...'),
        "type" => "game",
        "action" => "stSundownBegin",
        "updateGameProgression" => true,
        "transitions" => [
            "" => States::SUNDOWN_BEGIN_EVENTS,
        ],
    ],

    // Drain World event queue from Sundown begin.
    States::SUNDOWN_BEGIN_EVENTS => [
        "name" => "sundownBeginEvents",
        "description" => clienttranslate('Resolving Sundown begin events...'),
        "type" => "game",
        "action" => "stRunEvents",
        "transitions" => [
            "chooseNext" => States::SUNDOWN_BEGIN_CHOOSE_NEXT_ABILITY,
            "reaction" => States::SUNDOWN_BEGIN_REACTIONS,
            "pay" => States::SUNDOWN_BEGIN_PAY_FOR_REACTION,
            "endOfEvents" => States::SUNDOWN,
            "endOfGame" => States::END_GAME,
        ],
    ],

    // DT2e §5: check control vs influence; win → END_GAME, else → SUNDOWN_END.
    States::SUNDOWN => [
        "name" => "sundown",
        "description" => clienttranslate('Checking for victory...'),
        "type" => "game",
        "action" => "stSundown",
        "updateGameProgression" => true,
        "transitions" => [
            "endOfGame" => States::END_GAME,
            "continue" => States::SUNDOWN_END,
        ],
    ],

    // Sundown ends: queue EventSundownEnd ("after sundown").
    States::SUNDOWN_END => [
        "name" => "sundownEnd",
        "description" => clienttranslate('Ending Sundown...'),
        "type" => "game",
        "action" => "stSundownEnd",
        "updateGameProgression" => true,
        "transitions" => [
            "" => States::SUNDOWN_END_EVENTS,
        ],
    ],

    // Drain World event queue from Sundown end → Nightfall.
    States::SUNDOWN_END_EVENTS => [
        "name" => "sundownEndEvents",
        "description" => clienttranslate('Resolving Sundown end events...'),
        "type" => "game",
        "action" => "stRunEvents",
        "transitions" => [
            "chooseNext" => States::SUNDOWN_END_CHOOSE_NEXT_ABILITY,
            "reaction" => States::SUNDOWN_END_REACTIONS,
            "pay" => States::SUNDOWN_END_PAY_FOR_REACTION,
            "endOfEvents" => States::NIGHTFALL_BEGIN,
            "endOfGame" => States::END_GAME,
        ],
    ],

    // Start of Nightfall: set Phase, queue EventNightfallBegin (DT2e §6).
    States::NIGHTFALL_BEGIN => [
        "name" => "nightfallBegin",
        "description" => clienttranslate('Beginning Nightfall...'),
        "type" => "game",
        "action" => "stNightfallBegin",
        "updateGameProgression" => true,
        "transitions" => [
            "" => States::NIGHTFALL_BEGIN_EVENTS,
        ],
    ],

    States::NIGHTFALL_BEGIN_EVENTS => [
        "name" => "nightfallBeginEvents",
        "description" => clienttranslate('Resolving Nightfall begin events...'),
        "type" => "game",
        "action" => "stRunEvents",
        "transitions" => [
            "chooseNext" => States::NIGHTFALL_BEGIN_CHOOSE_NEXT_ABILITY,
            "reaction" => States::NIGHTFALL_BEGIN_REACTIONS,
            "pay" => States::NIGHTFALL_BEGIN_PAY_FOR_REACTION,
            "24012" => States::NIGHTFALL_BEGIN_24012,
            "endOfEvents" => States::NIGHTFALL_PLAYER,
            "endOfGame" => States::END_GAME,
        ],
    ],

    // Dealer-order player loop for Nightfall steps.
    States::NIGHTFALL_PLAYER => [
        "name" => "nightfallPlayer",
        "description" => clienttranslate('Nightfall...'),
        "type" => "game",
        "action" => "stNightfallPlayer",
        "updateGameProgression" => true,
        "transitions" => [
            "discard" => States::NIGHTFALL_DISCARD,
            "refill" => States::NIGHTFALL_REFILL,
            "done" => States::NIGHTFALL_END,
        ],
    ],

    States::NIGHTFALL_DISCARD => [
        "name" => "nightfallDiscard",
        "description" => clienttranslate('${actplayer} may discard a card at Nightfall'),
        "descriptionmyturn" => clienttranslate('${you} may discard up to ${allowance} card(s) from your play hand'),
        "type" => "activeplayer",
        "args" => "argNightfallDiscard",
        "possibleactions" => [
            "actNightfallDiscard",
        ],
        "transitions" => [
            "discardEvents" => States::NIGHTFALL_DISCARD_EVENTS,
        ],
    ],

    States::NIGHTFALL_DISCARD_EVENTS => [
        "name" => "nightfallDiscardEvents",
        "description" => clienttranslate('Resolving Nightfall discards...'),
        "type" => "game",
        "action" => "stRunEvents",
        "transitions" => [
            "chooseNext" => States::NIGHTFALL_DISCARD_CHOOSE_NEXT_ABILITY,
            "reaction" => States::NIGHTFALL_DISCARD_REACTIONS,
            "pay" => States::NIGHTFALL_DISCARD_PAY_FOR_REACTION,
            "endOfEvents" => States::NIGHTFALL_REFILL,
            "endOfGame" => States::END_GAME,
        ],
    ],

    States::NIGHTFALL_REFILL => [
        "name" => "nightfallRefill",
        "description" => clienttranslate('Refilling play hands...'),
        "type" => "game",
        "action" => "stNightfallRefill",
        "updateGameProgression" => true,
        "transitions" => [
            "discardDown" => States::NIGHTFALL_DISCARD_DOWN,
            "refillEvents" => States::NIGHTFALL_REFILL_EVENTS,
        ],
    ],

    States::NIGHTFALL_DISCARD_DOWN => [
        "name" => "nightfallDiscardDown",
        "description" => clienttranslate('${actplayer} must discard down to hand size'),
        "descriptionmyturn" => clienttranslate('${you} must discard ${mustDiscard} card(s) to reach your hand size'),
        "type" => "activeplayer",
        "args" => "argNightfallDiscardDown",
        "possibleactions" => [
            "actNightfallDiscardDown",
        ],
        "transitions" => [
            "discardEvents" => States::NIGHTFALL_DISCARD_DOWN_EVENTS,
        ],
    ],

    States::NIGHTFALL_DISCARD_DOWN_EVENTS => [
        "name" => "nightfallDiscardDownEvents",
        "description" => clienttranslate('Resolving Nightfall discard down...'),
        "type" => "game",
        "action" => "stRunEvents",
        "transitions" => [
            "chooseNext" => States::NIGHTFALL_DISCARD_DOWN_CHOOSE_NEXT_ABILITY,
            "reaction" => States::NIGHTFALL_DISCARD_DOWN_REACTIONS,
            "pay" => States::NIGHTFALL_DISCARD_DOWN_PAY_FOR_REACTION,
            "endOfEvents" => States::NIGHTFALL_REFILL,
            "endOfGame" => States::END_GAME,
        ],
    ],

    States::NIGHTFALL_REFILL_EVENTS => [
        "name" => "nightfallRefillEvents",
        "description" => clienttranslate('Resolving Nightfall hand refill events...'),
        "type" => "game",
        "action" => "stRunEvents",
        "transitions" => [
            "chooseNext" => States::NIGHTFALL_REFILL_CHOOSE_NEXT_ABILITY,
            "reaction" => States::NIGHTFALL_REFILL_REACTIONS,
            "pay" => States::NIGHTFALL_REFILL_PAY_FOR_REACTION,
            "endOfEvents" => States::NIGHTFALL_UNBOOT,
            "endOfGame" => States::END_GAME,
        ],
    ],

    States::NIGHTFALL_UNBOOT => [
        "name" => "nightfallUnboot",
        "description" => clienttranslate('Unbooting cards...'),
        "type" => "game",
        "action" => "stNightfallUnboot",
        "updateGameProgression" => true,
        "transitions" => [
            "" => States::NIGHTFALL_UNBOOT_EVENTS,
        ],
    ],

    States::NIGHTFALL_UNBOOT_EVENTS => [
        "name" => "nightfallUnbootEvents",
        "description" => clienttranslate('Resolving Nightfall unboot events...'),
        "type" => "game",
        "action" => "stRunEvents",
        "transitions" => [
            "chooseNext" => States::NIGHTFALL_UNBOOT_CHOOSE_NEXT_ABILITY,
            "reaction" => States::NIGHTFALL_UNBOOT_REACTIONS,
            "pay" => States::NIGHTFALL_UNBOOT_PAY_FOR_REACTION,
            "endOfEvents" => States::NIGHTFALL_REFRESH,
            "endOfGame" => States::END_GAME,
        ],
    ],

    States::NIGHTFALL_REFRESH => [
        "name" => "nightfallRefresh",
        "description" => clienttranslate('Refreshing abilities...'),
        "type" => "game",
        "action" => "stNightfallRefresh",
        "updateGameProgression" => true,
        "transitions" => [
            "" => States::NIGHTFALL_REFRESH_EVENTS,
        ],
    ],

    States::NIGHTFALL_REFRESH_EVENTS => [
        "name" => "nightfallRefreshEvents",
        "description" => clienttranslate('Resolving Nightfall refresh events...'),
        "type" => "game",
        "action" => "stRunEvents",
        "transitions" => [
            "chooseNext" => States::NIGHTFALL_REFRESH_CHOOSE_NEXT_ABILITY,
            "reaction" => States::NIGHTFALL_REFRESH_REACTIONS,
            "pay" => States::NIGHTFALL_REFRESH_PAY_FOR_REACTION,
            "endOfEvents" => States::NIGHTFALL_PLAYER,
            "endOfGame" => States::END_GAME,
        ],
    ],

    States::NIGHTFALL_END => [
        "name" => "nightfallEnd",
        "description" => clienttranslate('Ending Nightfall...'),
        "type" => "game",
        "action" => "stNightfallEnd",
        "updateGameProgression" => true,
        "transitions" => [
            "" => States::NIGHTFALL_END_EVENTS,
        ],
    ],

    States::NIGHTFALL_END_EVENTS => [
        "name" => "nightfallEndEvents",
        "description" => clienttranslate('Resolving Nightfall end events...'),
        "type" => "game",
        "action" => "stRunEvents",
        "transitions" => [
            "chooseNext" => States::NIGHTFALL_END_CHOOSE_NEXT_ABILITY,
            "reaction" => States::NIGHTFALL_END_REACTIONS,
            "pay" => States::NIGHTFALL_END_PAY_FOR_REACTION,
            "endOfEvents" => States::NEW_DAY,
            "endOfGame" => States::END_GAME,
        ],
    ],

    // Mid-play React drain (bounty / join / Resolution). See PLAY_REACT_EVENTS.
    States::PLAY_REACT_EVENTS => [
        "name" => "playReactEvents",
        "description" => clienttranslate('Resolving React events...'),
        "type" => "game",
        "action" => "stRunEvents",
        "transitions" => [
            "chooseNext" => States::PLAY_REACT_CHOOSE_NEXT_ABILITY,
            "reaction" => States::PLAY_REACT_REACTIONS,
            "pay" => States::PLAY_REACT_PAY_FOR_REACTION,
            "endOfEvents" => States::PLAY_REACT_RESUME,
            "endOfGame" => States::END_GAME,
        ],
    ],

    States::PLAY_REACT_RESUME => [
        "name" => "playReactResume",
        "description" => clienttranslate('Resuming play...'),
        "type" => "game",
        "action" => "stReactPlayResume",
        "transitions" => [
            "highNoon" => States::HIGH_NOON,
            "shootoutFormLeader" => States::SHOOTOUT_FORM_LEADER_POSSE,
            "shootoutFormMark" => States::SHOOTOUT_FORM_MARK_POSSE,
            "jobFormLeader" => States::JOB_FORM_LEADER_POSSE,
            "jobFormMark" => States::JOB_FORM_MARK_POSSE,
            "shootoutPlaysCheck" => States::SHOOTOUT_PLAYS_CHECK,
            "shootoutResolutionCheck" => States::SHOOTOUT_RESOLUTION_CHECK,
            "shootoutEnd" => States::SHOOTOUT_END,
        ],
    ],

    // Resume after Ramiro (_24093) pay-or-discard. Jump-in from join / begin / plays.
    States::JOIN_POSSE_24093_RESUME => [
        "name" => "joinPosse24093Resume",
        "description" => clienttranslate('Resuming play...'),
        "type" => "game",
        "action" => "st24093Resume",
        "transitions" => [
            "highNoon" => States::HIGH_NOON,
            "next" => States::HIGH_NOON,
            "shootoutFormLeader" => States::SHOOTOUT_FORM_LEADER_POSSE,
            "shootoutFormMark" => States::SHOOTOUT_FORM_MARK_POSSE,
            "jobFormLeader" => States::JOB_FORM_LEADER_POSSE,
            "jobFormMark" => States::JOB_FORM_MARK_POSSE,
            "formLeaderPosse" => States::JOB_FORM_LEADER_POSSE,
            "formMarkPosse" => States::JOB_FORM_MARK_POSSE,
            "checkOpposition" => States::JOB_CHECK_OPPOSITION,
            "shootoutPlaysCheck" => States::SHOOTOUT_PLAYS_CHECK,
            "shootoutEnd" => States::SHOOTOUT_END,
        ],
    ],

    States::END_GAME => [
        "name" => "gameEnd",
        "description" => clienttranslate("End of game"),
        "type" => "manager",
        "action" => "stGameEnd",
        "args" => "argGameEnd",
    ],

];

// Attach REACTIONS / PAY / CHOOSE_NEXT suites to every stRunEvents hub (7s5s pattern).
$machinestates += $doomtownReactionSuite(
    States::SETUP_TABLE_EVENTS,
    States::SETUP_TABLE_REACTIONS,
    States::SETUP_TABLE_PAY_FOR_REACTION,
    States::SETUP_TABLE_CHOOSE_NEXT_ABILITY
);
$machinestates += $doomtownReactionSuite(
    States::NEW_DAY_EVENTS,
    States::NEW_DAY_REACTIONS,
    States::NEW_DAY_PAY_FOR_REACTION,
    States::NEW_DAY_CHOOSE_NEXT_ABILITY
);
$machinestates += $doomtownReactionSuite(
    States::GAMBLIN_PHASE_BEGIN_EVENTS,
    States::GAMBLIN_PHASE_BEGIN_REACTIONS,
    States::GAMBLIN_PHASE_BEGIN_PAY_FOR_REACTION,
    States::GAMBLIN_PHASE_BEGIN_CHOOSE_NEXT_ABILITY
);
$machinestates += $doomtownReactionSuite(
    States::GAMBLIN_RESOLUTION_EVENTS,
    States::GAMBLIN_RESOLUTION_REACTIONS,
    States::GAMBLIN_RESOLUTION_PAY_FOR_REACTION,
    States::GAMBLIN_RESOLUTION_CHOOSE_NEXT_ABILITY
);
$machinestates += $doomtownReactionSuite(
    States::GAMBLIN_PHASE_END_EVENTS,
    States::GAMBLIN_PHASE_END_REACTIONS,
    States::GAMBLIN_PHASE_END_PAY_FOR_REACTION,
    States::GAMBLIN_PHASE_END_CHOOSE_NEXT_ABILITY
);
$machinestates += $doomtownReactionSuite(
    States::PRODUCTION_PHASE_BEGIN_EVENTS,
    States::PRODUCTION_PHASE_BEGIN_REACTIONS,
    States::PRODUCTION_PHASE_BEGIN_PAY_FOR_REACTION,
    States::PRODUCTION_PHASE_BEGIN_CHOOSE_NEXT_ABILITY
);
$machinestates += $doomtownReactionSuite(
    States::PRODUCTION_PHASE_END_EVENTS,
    States::PRODUCTION_PHASE_END_REACTIONS,
    States::PRODUCTION_PHASE_END_PAY_FOR_REACTION,
    States::PRODUCTION_PHASE_END_CHOOSE_NEXT_ABILITY
);
$machinestates += $doomtownReactionSuite(
    States::UPKEEP_PHASE_BEGIN_EVENTS,
    States::UPKEEP_PHASE_BEGIN_REACTIONS,
    States::UPKEEP_PHASE_BEGIN_PAY_FOR_REACTION,
    States::UPKEEP_PHASE_BEGIN_CHOOSE_NEXT_ABILITY
);
$machinestates += $doomtownReactionSuite(
    States::UPKEEP_DISCARD_DUDES_EVENTS,
    States::UPKEEP_DISCARD_DUDES_REACTIONS,
    States::UPKEEP_DISCARD_DUDES_PAY_FOR_REACTION,
    States::UPKEEP_DISCARD_DUDES_CHOOSE_NEXT_ABILITY
);
$machinestates += $doomtownReactionSuite(
    States::UPKEEP_PHASE_END_EVENTS,
    States::UPKEEP_PHASE_END_REACTIONS,
    States::UPKEEP_PHASE_END_PAY_FOR_REACTION,
    States::UPKEEP_PHASE_END_CHOOSE_NEXT_ABILITY
);
$machinestates += $doomtownReactionSuite(
    States::HIGH_NOON_BEGIN_EVENTS,
    States::HIGH_NOON_BEGIN_REACTIONS,
    States::HIGH_NOON_BEGIN_PAY_FOR_REACTION,
    States::HIGH_NOON_BEGIN_CHOOSE_NEXT_ABILITY
);
$machinestates += $doomtownReactionSuite(
    States::HIGH_NOON_END_EVENTS,
    States::HIGH_NOON_END_REACTIONS,
    States::HIGH_NOON_END_PAY_FOR_REACTION,
    States::HIGH_NOON_END_CHOOSE_NEXT_ABILITY
);
$machinestates += $doomtownReactionSuite(
    States::SUNDOWN_BEGIN_EVENTS,
    States::SUNDOWN_BEGIN_REACTIONS,
    States::SUNDOWN_BEGIN_PAY_FOR_REACTION,
    States::SUNDOWN_BEGIN_CHOOSE_NEXT_ABILITY
);
$machinestates += $doomtownReactionSuite(
    States::SUNDOWN_END_EVENTS,
    States::SUNDOWN_END_REACTIONS,
    States::SUNDOWN_END_PAY_FOR_REACTION,
    States::SUNDOWN_END_CHOOSE_NEXT_ABILITY
);
$machinestates += $doomtownReactionSuite(
    States::NIGHTFALL_BEGIN_EVENTS,
    States::NIGHTFALL_BEGIN_REACTIONS,
    States::NIGHTFALL_BEGIN_PAY_FOR_REACTION,
    States::NIGHTFALL_BEGIN_CHOOSE_NEXT_ABILITY
);
$machinestates += $doomtownReactionSuite(
    States::NIGHTFALL_DISCARD_EVENTS,
    States::NIGHTFALL_DISCARD_REACTIONS,
    States::NIGHTFALL_DISCARD_PAY_FOR_REACTION,
    States::NIGHTFALL_DISCARD_CHOOSE_NEXT_ABILITY
);
$machinestates += $doomtownReactionSuite(
    States::NIGHTFALL_REFILL_EVENTS,
    States::NIGHTFALL_REFILL_REACTIONS,
    States::NIGHTFALL_REFILL_PAY_FOR_REACTION,
    States::NIGHTFALL_REFILL_CHOOSE_NEXT_ABILITY
);
$machinestates += $doomtownReactionSuite(
    States::NIGHTFALL_DISCARD_DOWN_EVENTS,
    States::NIGHTFALL_DISCARD_DOWN_REACTIONS,
    States::NIGHTFALL_DISCARD_DOWN_PAY_FOR_REACTION,
    States::NIGHTFALL_DISCARD_DOWN_CHOOSE_NEXT_ABILITY
);
$machinestates += $doomtownReactionSuite(
    States::NIGHTFALL_UNBOOT_EVENTS,
    States::NIGHTFALL_UNBOOT_REACTIONS,
    States::NIGHTFALL_UNBOOT_PAY_FOR_REACTION,
    States::NIGHTFALL_UNBOOT_CHOOSE_NEXT_ABILITY
);
$machinestates += $doomtownReactionSuite(
    States::NIGHTFALL_REFRESH_EVENTS,
    States::NIGHTFALL_REFRESH_REACTIONS,
    States::NIGHTFALL_REFRESH_PAY_FOR_REACTION,
    States::NIGHTFALL_REFRESH_CHOOSE_NEXT_ABILITY
);
$machinestates += $doomtownReactionSuite(
    States::NIGHTFALL_END_EVENTS,
    States::NIGHTFALL_END_REACTIONS,
    States::NIGHTFALL_END_PAY_FOR_REACTION,
    States::NIGHTFALL_END_CHOOSE_NEXT_ABILITY
);
$machinestates += $doomtownReactionSuite(
    States::PLAY_REACT_EVENTS,
    States::PLAY_REACT_REACTIONS,
    States::PLAY_REACT_PAY_FOR_REACTION,
    States::PLAY_REACT_CHOOSE_NEXT_ABILITY
);
