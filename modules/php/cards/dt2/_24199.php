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

use Bga\Games\doomtown\cards\Spell;

class _24199 extends Spell
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24199';
        $this->Title = clienttranslate('Soothe');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 199;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Noon Miracle 8, Boot:</b> Boot this dude to unboot another dude at a nearby location.');
        $this->Flavor = clienttranslate('"The Lord they God is with thee whithersoever thou goest." -Joshua 1:9');
        $this->Keywords = [
            clienttranslate('Miracle'),
        ];
        $this->Illustrator = 'Char Reed';
        $this->Image = '24199.jpg';
        $this->Suit = clienttranslate('Hearts');
        $this->Rank = 12;
        $this->Value = 'Hearts12';
        $this->Cost = 0;

        $this->resetCard();
    }
}
