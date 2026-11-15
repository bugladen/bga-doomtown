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
 * Official / curated starter deck lists. Outfit is separate from the draw deck
 * (dudes, deeds, goods, spells, actions, jokers).
 */

declare(strict_types=1);

namespace Bga\Games\doomtown;

class StarterDecks
{
    public static string $decksJson = <<<JSON
    {
        "decks": [
            {
                "id": "SDSloaneGang",
                "name": "Outlaws Weird West Edition Official Starter Deck",
                "set": "Weird West Edition",
                "gang": "Outlaws",
                "outfit": "24012",
                "deck": [
                    { "id": "24095", "count": 1 },
                    { "id": "24078", "count": 1 },
                    { "id": "24085", "count": 2 },
                    { "id": "24086", "count": 1 },
                    { "id": "24079", "count": 1 },
                    { "id": "24103", "count": 1 },
                    { "id": "24090", "count": 1 },
                    { "id": "24081", "count": 1 },
                    { "id": "24082", "count": 1 },
                    { "id": "24083", "count": 2 },
                    { "id": "24094", "count": 1 },
                    { "id": "24042", "count": 1 },
                    { "id": "24113", "count": 2 },
                    { "id": "24122", "count": 1 },
                    { "id": "24116", "count": 2 },
                    { "id": "24114", "count": 1 },
                    { "id": "24115", "count": 1 },
                    { "id": "24123", "count": 2 },
                    { "id": "24117", "count": 1 },
                    { "id": "24118", "count": 1 },
                    { "id": "24124", "count": 1 },
                    { "id": "24105", "count": 1 },
                    { "id": "24153", "count": 1 },
                    { "id": "24145", "count": 1 },
                    { "id": "24162", "count": 2 },
                    { "id": "24155", "count": 1 },
                    { "id": "24156", "count": 2 },
                    { "id": "24163", "count": 2 },
                    { "id": "24154", "count": 2 },
                    { "id": "24223", "count": 2 },
                    { "id": "24224", "count": 2 },
                    { "id": "24226", "count": 2 },
                    { "id": "24235", "count": 2 },
                    { "id": "24216", "count": 2 },
                    { "id": "24236", "count": 2 },
                    { "id": "24228", "count": 2 },
                    { "id": "24258", "count": 1 },
                    { "id": "24259", "count": 1 }
                ]
            },
            {
                "id": "SDLawDogs",
                "name": "Law Dogs Weird West Edition Official Starter Deck",
                "set": "Weird West Edition",
                "gang": "Law Dogs",
                "outfit": "24009",
                "deck": [
                    { "id": "24071", "count": 1 },
                    { "id": "24015", "count": 1 },
                    { "id": "24077", "count": 1 },
                    { "id": "24045", "count": 1 },
                    { "id": "24098", "count": 2 },
                    { "id": "24070", "count": 2 },
                    { "id": "24076", "count": 1 },
                    { "id": "24073", "count": 2 },
                    { "id": "24081", "count": 1 },
                    { "id": "24066", "count": 1 },
                    { "id": "24093", "count": 1 },
                    { "id": "24092", "count": 1 },
                    { "id": "24067", "count": 1 },
                    { "id": "24125", "count": 1 },
                    { "id": "24115", "count": 1 },
                    { "id": "24110", "count": 1 },
                    { "id": "24119", "count": 1 },
                    { "id": "24120", "count": 1 },
                    { "id": "24121", "count": 1 },
                    { "id": "24127", "count": 1 },
                    { "id": "24141", "count": 1 },
                    { "id": "24118", "count": 1 },
                    { "id": "24126", "count": 2 },
                    { "id": "24111", "count": 1 },
                    { "id": "24112", "count": 2 },
                    { "id": "24149", "count": 2 },
                    { "id": "24179", "count": 2 },
                    { "id": "24165", "count": 2 },
                    { "id": "24151", "count": 2 },
                    { "id": "24160", "count": 2 },
                    { "id": "24238", "count": 2 },
                    { "id": "24231", "count": 2 },
                    { "id": "24257", "count": 2 },
                    { "id": "24221", "count": 2 },
                    { "id": "24220", "count": 2 },
                    { "id": "24240", "count": 2 },
                    { "id": "24258", "count": 1 },
                    { "id": "24259", "count": 1 }
                ]
            }
        ]
    }
    JSON;
}
