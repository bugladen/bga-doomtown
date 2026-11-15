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

use Bga\Games\doomtown\cards\Goods;

class _24171 extends Goods
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24171';
        $this->Title = clienttranslate('Personal Ornithopter');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 171;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p><b>Shootout Repeat, Pay 1 Ghost Rock:</b> This dude joins your posse <i>(moving if necessary).</i></p>
<p><b>Shootout, Boot:</b> Send this dude home booted.</p>');
        $this->Flavor = clienttranslate('"I can see my house from here!" -Dr. Delphi Wallis');
        $this->Keywords = [
            clienttranslate('Horse'),
            clienttranslate('Gadget 9'),
        ];
        $this->Illustrator = 'Biagio D\'Alessandro';
        $this->Image = '24171.jpg';
        $this->Suit = clienttranslate('Hearts');
        $this->Rank = 10;
        $this->Value = 'Hearts10';
        $this->Cost = 1;
        $this->Bullets = null;
        $this->Influence = null;
        $this->Shooter = '';

        $this->resetCard();
    }
}
