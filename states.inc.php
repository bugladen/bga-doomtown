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
            "" => States::GAMBLIN_EVENTS,
        ],
    ],

    // Drain World event queue from Gamblin' phase begin.
    States::GAMBLIN_EVENTS => [
        "name" => "gamblinEvents",
        "description" => clienttranslate("Resolving Gamblin' events..."),
        "type" => "game",
        "action" => "stRunEvents",
        "transitions" => [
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
            // Placeholder until Upkeep lands.
            "endOfEvents" => States::END_GAME,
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
