<?php
/**
 *------
 * BGA framework: Gregory Isabelli & Emmanuel Colin & BoardGameArena
 * doomtown implementation : © BugLaden
 *
 * This code has been produced on the BGA studio platform for use on http://boardgamearena.com.
 * See http://en.boardgamearena.com/#!doc/Studio for more information.
 * -----
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards\dt2;

use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\cards\Deed;

class _24120 extends Deed
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24120';
        $this->Title = clienttranslate('Mount Moriah Cemetery');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 120;
        $this->Quantity = 2;
        $this->Text = clienttranslate('Spells played at this location have their cost reduced by 1 <i>(minimum zero)</i>');
        $this->Flavor = clienttranslate('"How can townsfolk be so blind? The land itself is rejecting them. It even refuses to hold their dead." -Sifting Squirrel');
        $this->Keywords = [
            clienttranslate('Private'),
            clienttranslate('Holy Ground'),
        ];
        $this->Illustrator = 'Wayne Miller';
        $this->Image = '24120.jpg';
        $this->Suit = clienttranslate('Diams');
        $this->Rank = 6;
        $this->Value = 'Diams6';
        $this->Cost = 2;
        $this->Control = 1;
        $this->Production = 1;

        $this->resetCard();
    }

    /**
     * "Spells played at this location have their cost reduced by 1 (minimum zero)."
     *
     * Trait while in play — printed text does not say unbooted or controller.
     * Learn a Spell already requires the player to control the location.
     */
    public function getSpellCostReductionAtThisLocation(Game $game): int
    {
        unset($game);
        if (!$this->isInPlay()) {
            return 0;
        }

        return 1;
    }
}
