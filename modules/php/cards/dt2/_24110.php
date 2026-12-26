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
use Bga\Games\doomtown\cards\Dude;

/**
 * Hustings — continuous −1 influence on other players' unbooted dudes at home.
 *
 * WHY no Actin': printed text is a trait, not a Noon ability. Fold via
 * Deed::getInfluenceBonusForDude so every refreshDudeAttachmentBonuses rebuild
 * sees the current Booted / Location / ControllerId predicates.
 *
 * WHY the deed may be booted: traits apply while the card is in play. The printed
 * "while unbooted" keys off the Dude, not Hustings.
 */
class _24110 extends Deed
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24110';
        $this->Title = clienttranslate('Hustings');
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 110;
        $this->Quantity = 2;
        $this->Text = clienttranslate('All dudes not controlled by this deed\'s controller have -1 influence while unbooted at home.');
        $this->Flavor = clienttranslate('"Remember boys: vote early, and vote often." -E.B. Farnum');
        $this->Keywords = [
            clienttranslate('Public'),
            clienttranslate('Government'),
        ];
        $this->Illustrator = 'David Hovey';
        $this->Image = '24110.jpg';
        $this->Suit = clienttranslate('Diams');
        $this->Rank = 3;
        $this->Value = 'Diams3';
        $this->Cost = 4;
        $this->Control = 1;
        $this->Production = 2;

        $this->resetCard();
    }

    /**
     * All dudes not controlled by this deed's controller have -1 influence
     * while unbooted at home.
     *
     * "at home" is any Home-* seat, including an opponent's home — the printed
     * text does not say "their home". Controller is ControllerId, not OwnerId.
     */
    public function getInfluenceBonusForDude(Game $game, Dude $dude): int
    {
        if (!$this->isInPlay() || !$dude->isInPlay()) {
            return 0;
        }
        if ((int) $dude->ControllerId === (int) $this->ControllerId) {
            return 0;
        }
        if ($dude->Booted) {
            return 0;
        }
        if (!is_callable([$game, 'isHomeLocation']) || !$game->isHomeLocation($dude->Location)) {
            return 0;
        }

        return -1;
    }
}
