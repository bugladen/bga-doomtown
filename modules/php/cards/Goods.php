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
 * Goods card type — optional bullet / influence / shooter bonuses while attached.
 * Concrete goods set printed values in their constructors.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards;

use Bga\Games\doomtown\Game;

abstract class Goods extends Card
{
    public ?int $Bullets = null;
    public ?int $Influence = null;
    public ?int $Control = null;

    /**
     * Empty when no bullet bonus; otherwise:
     * - Stud — silver goods bullet; makes the dude a stud
     * - Draw — rare; forces draw type
     * - Bonus — brass goods bullet; adds bullets of the dude's existing type
     */
    public string $Shooter = '';

    public function __construct()
    {
        parent::__construct();

        $this->Type = clienttranslate('Goods');
        $this->TypeCode = 'goods';
    }

    /**
     * DT2e 4.3: whether this goods may be moved by the Trade Goods Noon play.
     * Card effects that trade via ability text are separate.
     */
    public function canBeTraded(): bool
    {
        return true;
    }

    public function getPropertyArray(Game $game): array
    {
        $properties = parent::getPropertyArray($game);
        // WHY: Re-read printed combat stats from the class so card-data fixes
        // (e.g. Pearl-Handled Stud +0) show on refresh without re-creating rows.
        $printed = $this->printedCombatStats();
        $properties['bullets'] = $printed['bullets'];
        $properties['influence'] = $printed['influence'];
        $properties['control'] = $printed['control'];
        $properties['shooter'] = $printed['shooter'];

        return $properties;
    }

    /**
     * Passive value bonus granted to the host Dude while attached (e.g. La Quema _24145 +3).
     * Folded into Dude::ModifiedValue via LocationTrait::refreshDudeAttachmentBonuses.
     */
    public function getHostValueBonus(): int
    {
        return 0;
    }

    /**
     * Conditional value bonus granted to the host Dude for the purpose of opposing
     * card effects only (e.g. Tusk _24154 +5). Does not alter ModifiedValue directly;
     * queried by Dude::getValueForCardEffect($game, $effectControllerId).
     */
    public function getHostValueBonusForOpposingEffects(): int
    {
        return 0;
    }

    /**
     * Bullet bonus folded onto the host while attached. Default is the printed value.
     * Override when a trait can shut the bonus off (Bowie Knife _24149).
     */
    public function getEffectiveBullets(?Game $game = null): ?int
    {
        unset($game);

        return $this->Bullets;
    }

    /**
     * Stud/Draw/Bonus grant folded onto the host while attached. Default is printed.
     * Override when a trait can shut the grant off (Bowie Knife _24149).
     */
    public function getEffectiveShooter(?Game $game = null): string
    {
        unset($game);

        return $this->Shooter;
    }

    /**
     * True when attach bonuses depend on board/shootout state and must be re-folded
     * after posse, boot, or leave-play changes.
     */
    public function hasConditionalAttachmentStats(): bool
    {
        return false;
    }

    /**
     * @return array{bullets: ?int, influence: ?int, control: ?int, shooter: string}
     */
    private function printedCombatStats(): array
    {
        try {
            $class = static::class;
            /** @var Goods $fresh */
            $fresh = new $class();

            return [
                'bullets' => $fresh->Bullets,
                'influence' => $fresh->Influence,
                'control' => $fresh->Control,
                'shooter' => $fresh->Shooter,
            ];
        } catch (\Throwable) {
            return [
                'bullets' => $this->Bullets,
                'influence' => $this->Influence,
                'control' => $this->Control,
                'shooter' => $this->Shooter,
            ];
        }
    }
}
