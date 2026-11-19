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
        "transitions" => ["" => States::DECK_PICKER],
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
            "endOfEvents" => States::GAMBLIN_PHASE_END,
            "endOfGame" => States::END_GAME,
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
            "actRecruitDude",
            "actMoveDude",
            "actTradeGoods",
            "actHighNoonPass",
        ],
        "transitions" => [
            "buildDeed" => States::HIGH_NOON_BUILD_DEED,
            "buyGoods" => States::HIGH_NOON_BUY_GOODS_SELECT_GOODS,
            "recruitDude" => States::HIGH_NOON_RECRUIT_DUDE,
            "moveDude" => States::HIGH_NOON_MOVE_SELECT_DUDE,
            "tradeGoods" => States::HIGH_NOON_TRADE_SELECT_FIRST_DUDE,
            "next" => States::HIGH_NOON,
            "done" => States::HIGH_NOON_END,
        ],
    ],

    // DT2e 4.1: choose an affordable Dude from the play hand to recruit at home.
    States::HIGH_NOON_RECRUIT_DUDE => [
        "name" => "highNoonRecruitDude",
        "description" => clienttranslate('${actplayer} must choose a Dude to recruit'),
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
        "description" => clienttranslate('${actplayer} must choose a deed to play'),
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
        "description" => clienttranslate('${actplayer} must choose a Dude to move'),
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
        "description" => clienttranslate('${actplayer} must choose where to move'),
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
        "description" => clienttranslate('${actplayer} must choose a goods to buy'),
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
        "description" => clienttranslate('${actplayer} must choose a Dude to attach the goods to'),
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

    // DT2e 4.3: choose the first Dude for Trade Goods (same controlled location).
    States::HIGH_NOON_TRADE_SELECT_FIRST_DUDE => [
        "name" => "highNoonTradeSelectFirstDude",
        "description" => clienttranslate('${actplayer} must choose the first Dude to trade goods'),
        "descriptionmyturn" => clienttranslate('${you} must choose the first Dude to trade goods'),
        "type" => "activeplayer",
        "args" => "argHighNoonTradeSelectFirstDude",
        "possibleactions" => [
            "actSelectTradeFirstDude",
            "actBack",
        ],
        "transitions" => [
            "selectSecond" => States::HIGH_NOON_TRADE_SELECT_SECOND_DUDE,
            "back" => States::HIGH_NOON,
        ],
    ],

    // DT2e 4.3: choose the second Dude at the same controlled location.
    States::HIGH_NOON_TRADE_SELECT_SECOND_DUDE => [
        "name" => "highNoonTradeSelectSecondDude",
        "description" => clienttranslate('${actplayer} must choose the second Dude to trade goods'),
        "descriptionmyturn" => clienttranslate('${you} must choose the second Dude to trade goods'),
        "type" => "activeplayer",
        "args" => "argHighNoonTradeSelectSecondDude",
        "possibleactions" => [
            "actSelectTradeSecondDude",
            "actBack",
        ],
        "transitions" => [
            "moveGoods" => States::HIGH_NOON_TRADE_MOVE_GOODS,
            "back" => States::HIGH_NOON_TRADE_SELECT_FIRST_DUDE,
        ],
    ],

    // DT2e 4.3: move any number of goods between the two Dudes, then Done.
    States::HIGH_NOON_TRADE_MOVE_GOODS => [
        "name" => "highNoonTradeMoveGoods",
        "description" => clienttranslate('${actplayer} must trade goods between their Dudes'),
        "descriptionmyturn" => clienttranslate('${you} must move goods between your Dudes, then confirm'),
        "type" => "activeplayer",
        "args" => "argHighNoonTradeMoveGoods",
        "possibleactions" => [
            "actTradeMoveGoods",
            "actConfirmTradeGoods",
            "actBack",
        ],
        "transitions" => [
            "continue" => States::HIGH_NOON_TRADE_MOVE_GOODS,
            "next" => States::HIGH_NOON,
            "back" => States::HIGH_NOON_TRADE_SELECT_SECOND_DUDE,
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

    // Drain World event queue from Sundown end → NEW_DAY (Nightfall not wired yet).
    States::SUNDOWN_END_EVENTS => [
        "name" => "sundownEndEvents",
        "description" => clienttranslate('Resolving Sundown end events...'),
        "type" => "game",
        "action" => "stRunEvents",
        "transitions" => [
            "chooseNext" => States::SUNDOWN_END_CHOOSE_NEXT_ABILITY,
            "reaction" => States::SUNDOWN_END_REACTIONS,
            "pay" => States::SUNDOWN_END_PAY_FOR_REACTION,
            "endOfEvents" => States::NEW_DAY,
            "endOfGame" => States::END_GAME,
        ],
    ],

    // Final state. Please do not modify (and do not overload action/args methods).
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
