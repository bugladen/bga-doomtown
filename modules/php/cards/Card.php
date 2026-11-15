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
 * Printed card data shared by every Doomtown card type (dude, deed, goods, spell,
 * action, outfit, joker). Property names mirror townsquare / dtdb pack JSON.
 * Concrete cards set values in their constructors.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards;

use Bga\Games\doomtown\world\events\Event;

abstract class Card
{
    // --- Runtime instance ---
    public int $Id = 0;
    public string $Location = '';
    public int $ControllerId = 0;
    public bool $IsUpdated = false;

    // --- Identity ---
    public string $Code = '';
    public string $Title = '';
    public string $Type = '';
    public string $TypeCode = '';

    // --- Gang ---
    public string $Gang = '';
    public string $GangCode = '';
    public string $GangLetter = '';

    // --- Pack / set ---
    public string $Pack = '';
    public string $PackCode = '';
    public int $CycleNumber = 0;
    public int $Number = 0;
    public int $Quantity = 0;

    // --- Printed text / art ---
    public string $Text = '';
    public string $Flavor = '';
    /** @var list<string> */
    public array $Keywords = [];
    public string $Illustrator = '';
    public string $ImageSrc = '';

    // --- Poker face (null / empty on outfits and jokers) ---
    public ?string $Suit = null;
    public ?int $Rank = null;
    public string $Value = '';

    // --- Cost (null on outfits and jokers) ---
    public ?int $Cost = null;

    public function __construct()
    {
    }

    /** Veto illegal events by throwing; default allows everything. */
    public function eventCheck(Event $event): void
    {
    }

    /** React to a draining event; default is a no-op. */
    public function handleEvent(Event $event): void
    {
    }
}
