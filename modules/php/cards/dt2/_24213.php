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

use Bga\Games\doomtown\cards\Action;

class _24213 extends Action
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24213';
        $this->Title = clienttranslate('Polite Inquiries');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 213;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Noon:</b> Boot your dude at a location other than home. Draw cards up to your dude\'s bullet rating (maximum 4), then discard the same number of cards. Draw a card.');
        $this->Flavor = clienttranslate('"I\'d hate to hear that you came by any misfortune." - Al Swearengen');
        $this->Keywords = [];
        $this->Illustrator = 'Mike Kimble';
        $this->Image = '24213.jpg';
        $this->Suit = clienttranslate('Clubs');
        $this->Rank = 1;
        $this->Value = 'Clubs1';
        $this->Cost = 0;

        $this->resetCard();
    }
}
