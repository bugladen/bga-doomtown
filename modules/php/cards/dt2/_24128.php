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

use Bga\Games\doomtown\cards\Deed;

class _24128 extends Deed
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24128';
        $this->Title = clienttranslate('Epidemic Laboratory');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 128;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Controller Noon Job, Boot:</b> Mark this deed. Your leader must have at least one skill. If successful, this deed permanently gains +1 control points and +1 production.');
        $this->Flavor = '';
        $this->Keywords = [
            clienttranslate('Public'),
        ];
        $this->Illustrator = 'Teejay Ralph Villahermosa';
        $this->Image = '24128.jpg';
        $this->Suit = clienttranslate('Diams');
        $this->Rank = 9;
        $this->Value = 'Diams9';
        $this->Cost = 2;
        $this->Control = 0;
        $this->Production = 0;

        $this->resetCard();
    }
}
