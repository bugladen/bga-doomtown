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

use Bga\Games\doomtown\cards\ActionTrait;
use Bga\Games\doomtown\cards\Deed;
use Bga\Games\doomtown\cards\IHasActions;
use Bga\Games\doomtown\cards\dt2\actions\Action_24114;

class _24114 extends Deed implements IHasActions
{
    use ActionTrait;

    public function __construct()
    {
        parent::__construct();

        $this->Code = '24114';
        $this->Title = clienttranslate('Clanton Ranch');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 114;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Controller Noon, Boot:</b> If you are not the Dealer, gain 1 ghost rock.');
        $this->Flavor = clienttranslate('"Lucy, the Earps, Doc, the Cowboys... All lay slain by the wrath of vengeance, and it all leads back to the devil known as Stone." -Padre Ernesto de Diaz');
        $this->Keywords = [
            clienttranslate('Private'),
            clienttranslate('Ranch'),
            clienttranslate('Out of Town'),
        ];
        $this->Illustrator = 'Ramon Pusasa Jr.';
        $this->Image = '24114.jpg';
        $this->Suit = clienttranslate('Diams');
        $this->Rank = 4;
        $this->Value = 'Diams4';
        $this->Cost = 2;
        $this->Control = 0;
        $this->Production = 1;

        $this->Actions = [
            new Action_24114(),
        ];

        $this->resetCard();
    }
}
