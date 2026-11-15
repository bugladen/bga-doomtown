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

class _24241 extends Action
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24241';
        $this->Title = clienttranslate('Rabbit\'s Sweeping Snare');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 241;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Shootout Tao Technique:</b> Mark an opposing dude. That dude becomes a draw. If your posse has fewer dudes than the opposing posse, boot up to two cards attached to that dude.');
        $this->Flavor = clienttranslate('"So slow and clumsy! I could beat all of you single-handed." - Xui Yin Chen');
        $this->Keywords = [
            clienttranslate('Technique'),
            clienttranslate('Tao of the Jade Rabbit'),
        ];
        $this->Illustrator = 'Riccardo Rullo';
        $this->Image = '24241.jpg';
        $this->Suit = clienttranslate('Clubs');
        $this->Rank = 9;
        $this->Value = 'Clubs9';
        $this->Cost = 0;

        $this->resetCard();
    }
}
