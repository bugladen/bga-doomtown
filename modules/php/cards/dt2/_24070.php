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
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\Goods;

/**
 * Erik Samson — continuous While traits on attached goods.
 *
 * WHY no handleEvent: attach / trade / discard already rebuild Modified* through
 * refreshDudeAttachmentBonuses. Folding the Mystical +1 into getAbilityInfluenceBonus
 * and the Melee Weapon Stud into getAbilityShooterOverride matches Miranda / revolver
 * without a flag that the next rebuild would wipe.
 */
class _24070 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24070';
        $this->Title = clienttranslate('Erik Samson');
        $this->Gang = clienttranslate('Law Dogs');
        $this->GangCode = 'lawdogs';
        $this->GangLetter = 'l';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 70;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<p>While Erik has a Mystical goods, he gets +1 influence.</p>
<p>While Erik has a Melee Weapon, he is a stud.</p>');
        $this->Flavor = clienttranslate('"I survived Ivor\'s horrors in Gomorra. God spared me to keep up the good fight."');
        $this->Keywords = [
            clienttranslate('Blessed 0'),
        ];
        $this->Illustrator = 'Brent Chumley';
        $this->Image = '24070.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 6;
        $this->Value = 'Spades6';
        $this->Cost = 3;
        $this->Bullets = 2;
        $this->Influence = 1;
        $this->Upkeep = 1;
        $this->Shooter = clienttranslate('Draw');

        $this->resetCard();
    }

    /**
     * While Erik has a Mystical goods, he gets +1 influence.
     * Spells on the same Dude-{id} stack are not goods and do not count.
     */
    public function getAbilityInfluenceBonus(Game $game): int
    {
        return $this->hasAttachedGoodsMatching($game, 'Mystical') ? 1 : 0;
    }

    /**
     * While Erik has a Melee Weapon, he is a stud.
     * Requires both keywords — a non-Melee Weapon (Shotgun) does not qualify.
     */
    public function getAbilityShooterOverride(Game $game): ?string
    {
        if (!$this->isInPlay() || !is_callable([$game, 'getGoodsAttachedToDude'])) {
            return null;
        }

        foreach ($game->getGoodsAttachedToDude($this->Id) as $goods) {
            if ($goods instanceof Goods && $goods->hasKeyword('Melee') && $goods->hasKeyword('Weapon')) {
                return 'Stud';
            }
        }

        return null;
    }

    public function notifyAbilityStatBonusChanged(
        Game $game,
        int $oldInfluenceBonus,
        int $newInfluenceBonus,
        int $oldBulletBonus,
        int $newBulletBonus
    ): void {
        if ($newInfluenceBonus === $oldInfluenceBonus) {
            return;
        }

        $game->notifyAllPlayers(
            'message',
            $newInfluenceBonus > $oldInfluenceBonus
                ? clienttranslate('${card_inject_code} gets +1 influence')
                : clienttranslate('${card_inject_code} no longer gets +1 influence'),
            [
                'card_inject_code' => $this->getInjectCode(),
            ]
        );
    }

    private function hasAttachedGoodsMatching(Game $game, string $keyword): bool
    {
        if (!$this->isInPlay() || !is_callable([$game, 'getGoodsAttachedToDude'])) {
            return false;
        }

        foreach ($game->getGoodsAttachedToDude($this->Id) as $goods) {
            if ($goods instanceof Goods && $goods->hasKeyword($keyword)) {
                return true;
            }
        }

        return false;
    }
}
