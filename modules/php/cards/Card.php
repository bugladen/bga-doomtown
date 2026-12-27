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
 * Printed card data shared by every Doomtown card type (dude, deed, goods, spell,
 * action, outfit, joker). Property names mirror townsquare / dtdb pack JSON.
 * Concrete cards set values in their constructors.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards;

use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\world\events\Event;

abstract class Card
{
    // --- Runtime instance ---
    public int $Id = 0;
    public string $Location = '';
    public int $OwnerId = 0;
    public int $ControllerId = 0;
    public bool $IsUpdated = false;
    /** Exhausted (sideways). Same persistence pattern as 7s5s Engaged. */
    public bool $Booted = false;
    /**
     * Named effect stamps shown on card hover (7s5s Conditions pattern).
     * Not Doomtown "Condition" Action cards — those are a separate card type.
     *
     * @var list<string>
     */
    public array $Conditions = [];

    // --- Identity ---
    public string $Code = '';
    public string $Title = '';
    public string $Type = '';
    public string $TypeCode = '';

    // --- Gang ---
    public string $Gang = '';
    public string $GangCode = '';
    public string $GangLetter = '';

    // --- Pack / set ---
    public string $Pack = '';
    public string $PackCode = '';
    public int $CycleNumber = 0;
    public int $Number = 0;
    public int $Quantity = 0;

    // --- Printed text / art ---
    public string $Text = '';
    public string $Flavor = '';
    /** @var list<string> */
    public array $Keywords = [];
    /**
     * Keywords granted in play (card effects), kept apart from printed Keywords.
     * WHY separate: resetCard on leave-play must drop grants without rewriting the
     * printed list, and a reshuffled card must not keep a granted Huckster / Deputy.
     *
     * @var list<string>
     */
    public array $GrantedKeywords = [];
    public string $Illustrator = '';
    public string $Image = '';

    // --- Poker face (null / empty on outfits and jokers) ---
    public ?string $Suit = null;
    /**
     * Printed poker value (A=1 … K=13). Rulebook "value" — not the composite `$Value` string.
     */
    public ?int $Rank = null;
    /** Composite face id (e.g. Diams7); legacy / identity, not the live value stat. */
    public string $Value = '';
    /**
     * Current value while the card is in play (printed Rank ± modifiers).
     * WHY durable like ModifiedBullets: effects change value without erasing Rank;
     * resetCard restores printed. Kung Fu / location bonuses fold in via refresh readers.
     */
    public int $ModifiedValue = 0;

    // --- Cost (null on outfits and jokers) ---
    public ?int $Cost = null;

    public function __construct()
    {
    }

    /**
     * Whether this card is currently in play on the board (not in Deck, Hand,
     * GamblingHand, Discard, or BootHill).
     *
     * WHY: Printed abilities on Dudes, Deeds, Goods, Spells, and Outfits are
     * only usable while in play (DT2e). Action cards in hand use HandAction instead.
     */
    public function isInPlay(): bool
    {
        if ($this->Location === '' || $this->Location === Game::LOCATION_HAND) {
            return false;
        }

        return $this->Location === Game::LOCATION_TOWN_SQUARE
            || str_starts_with($this->Location, 'Home-')
            || str_starts_with($this->Location, 'Deed-')
            || str_starts_with($this->Location, 'StreetLeft-')
            || str_starts_with($this->Location, 'StreetRight-')
            || str_starts_with($this->Location, 'OutOfTown-')
            || str_starts_with($this->Location, 'Dude-');
    }

    /**
     * Extra optional Nightfall play-hand discards this card grants $playerId.
     * Folded into NightfallTrait::getNightfallDiscardAllowance (DT2e §6 base is 1).
     *
     * WHY on Card (not Deed): DT2 prints this Nightfall-discard shape on deeds
     * (Killer Bunnies Casino), outfits (108 Gracious Gifts), and dudes (Alexander).
     */
    public function getNightfallDiscardAllowanceBonus(Game $game, int $playerId): int
    {
        unset($game, $playerId);

        return 0;
    }

    /**
     * Ghost Rock $playerId pays to put this card into play from hand right now.
     * WHY: printed Cost is not always what is paid ("reduce this card's cost by …").
     * Cards with such text override this; every pay / affordability site must call it
     * instead of reading $Cost so the rule lives in one place.
     */
    public function getEffectiveCost(Game $game, int $playerId): int
    {
        return (int) ($this->Cost ?? 0);
    }

    /**
     * Property array for the owner's private play hand.
     *
     * WHY: the hand art only shows the printed Cost. When a "reduce this card's cost"
     * effect applies, ship `effectiveCost` (only when it differs from the printed Cost)
     * so the client can overlay the real price. Absent key ⇒ no overlay, so a cost that
     * returns to printed clears the badge on the next hand sync.
     *
     * @return array<string, mixed>
     */
    public function getHandPropertyArray(Game $game, int $playerId): array
    {
        $properties = $this->getPropertyArray($game);
        if ($this->Cost !== null) {
            $effective = $this->getEffectiveCost($game, $playerId);
            if ($effective !== (int) $this->Cost) {
                $properties['effectiveCost'] = $effective;
            }
        }

        return $properties;
    }

    /**
     * Printed keywords plus any granted in play. Hover and skill checks both read this.
     *
     * @return list<string>
     */
    public function getAllKeywordLabels(): array
    {
        return array_values(array_merge($this->Keywords, $this->GrantedKeywords));
    }

    /**
     * Base name of a keyword label ("Huckster 2" → "Huckster", "Out of Town" unchanged).
     */
    public static function keywordBaseName(string $label): string
    {
        $label = trim($label);
        if (preg_match('/^(.*\S)\s+-?\d+$/', $label, $m) === 1) {
            return $m[1];
        }

        return $label;
    }

    /**
     * Match a keyword by exact label or typed form ("Gadget 6" matches "Gadget").
     * Printed and granted labels both count.
     */
    public function hasKeyword(string $keyword): bool
    {
        foreach ($this->getAllKeywordLabels() as $label) {
            if ($label === $keyword || str_starts_with($label, $keyword . ' ')) {
                return true;
            }
        }

        return false;
    }

    /**
     * Numeric rating on a typed keyword ("Kung Fu 1" → 1, "Gadget 6" → 6).
     * Bare keyword with no number → 0. Missing keyword → null.
     * When printed and granted copies both exist, the higher rating wins
     * (DT2e: the same keyword gained more than once still counts once).
     */
    public function getKeywordRating(string $keyword): ?int
    {
        $found = false;
        $best = 0;
        foreach ($this->getAllKeywordLabels() as $label) {
            $rating = $this->ratingOnKeywordLabel($label, $keyword);
            if ($rating === null) {
                continue;
            }
            if (!$found || $rating > $best) {
                $best = $rating;
                $found = true;
            }
        }

        return $found ? $best : null;
    }

    /**
     * Rating this label contributes for $keyword, or null when the label is a different keyword.
     */
    private function ratingOnKeywordLabel(string $label, string $keyword): ?int
    {
        if ($label === $keyword) {
            return 0;
        }
        $prefix = $keyword . ' ';
        if (!str_starts_with($label, $prefix)) {
            return null;
        }
        $rest = substr($label, strlen($prefix));
        if ($rest !== '' && preg_match('/^-?\d+$/', $rest) === 1) {
            return (int) $rest;
        }

        return 0;
    }

    /**
     * DT2e: Dudes and Deeds are Unique by default; other types are not unless
     * they print Unique. Non-Unique overrides the Dude/Deed default.
     */
    public function isUnique(): bool
    {
        if ($this->hasKeyword('Non-Unique')) {
            return false;
        }
        if ($this->TypeCode === 'dude' || $this->TypeCode === 'deed') {
            return true;
        }

        return $this->hasKeyword('Unique');
    }

    /**
     * Bracket token for BGA game-log badges (7s5s getInjectCode pattern).
     * Client logInject turns `[id:type:Title(image)]` into a hoverable badge.
     */
    public function getInjectCode(): string
    {
        $type = $this->TypeCode !== '' ? $this->TypeCode : 'card';

        return sprintf('[%d:%s:%s(%s)]', $this->Id, $type, $this->Title, $this->Image);
    }

    /** Reset runtime modifiers back to printed values; clear boot. */
    public function resetCard(): void
    {
        $this->Booted = false;
        // WHY clear grants: leaving play must not keep a granted keyword on the card.
        $this->GrantedKeywords = [];
        // WHY Rank (not $Value string): gameplay value is the numeric poker rank.
        $this->ModifiedValue = $this->Rank ?? 0;
    }

    /** Veto illegal events by throwing; default allows everything. */
    public function eventCheck(Event $event): void
    {
        // WHY: 7s Card::eventCheck — printed Actions/Reacts are composites; World
        // only drains events onto cards, so the card must forward veto checks.
        if ($this instanceof IHasActions) {
            foreach ($this->getActions() as $action) {
                $action->eventCheck($event);
            }
        }
        if ($this instanceof IHasReacts) {
            foreach ($this->getReacts() as $react) {
                $react->eventCheck($event);
            }
        }
    }

    /**
     * React to a draining event.
     * WHY: Forward to printed Actions and Reacts (7s Card::handleEvent). Without
     * this, CardAction / CardReact::handleEvent never sees EventNightfallRefresh
     * and Used sticks until the next game — only cards that manually re-forwarded worked.
     */
    public function handleEvent(Event $event): void
    {
        if ($this instanceof IHasActions) {
            foreach ($this->getActions() as $action) {
                $action->handleEvent($event);
            }
        }
        if ($this instanceof IHasReacts) {
            foreach ($this->getReacts() as $react) {
                $react->handleEvent($event);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function argsFromCard(Game $game, int $state, string $stateName, string $internalId): array
    {
        $args = [];
        if ($stateName === 'playerReaction' && $this instanceof IHasReacts) {
            $this->updateArgsFromReact($game, $args, $state, $stateName, $internalId);
        }

        return $args;
    }

    public function reactFromCard(Game $game, int $state, string $internalId, string $reactId): void
    {
        // WHY empty default: IHasReacts cards override this via ReactTrait.
        // Calling $this->reactFromCard here would recurse.
    }

    public function addCondition(string $condition): void
    {
        if ($this->hasCondition($condition)) {
            return;
        }
        $this->Conditions[] = $condition;
        $this->IsUpdated = true;
    }

    public function hasCondition(string $condition): bool
    {
        return in_array($condition, $this->Conditions, true);
    }

    public function removeCondition(string $condition): void
    {
        $before = count($this->Conditions);
        $this->Conditions = array_values(array_filter(
            $this->Conditions,
            static fn($c) => $c !== $condition
        ));
        if (count($this->Conditions) !== $before) {
            $this->IsUpdated = true;
        }
    }

    /**
     * Client-facing card payload (setup notifs, getAllDatas, tooltips).
     *
     * @return array<string, mixed>
     */
    public function getPropertyArray(Game $game): array
    {
        return [
            'id' => $this->Id,
            'code' => $this->Code,
            'title' => $this->Title,
            'type' => $this->TypeCode,
            'gang' => $this->Gang,
            'gangCode' => $this->GangCode,
            'location' => $this->Location,
            'ownerId' => $this->OwnerId,
            'controllerId' => $this->ControllerId,
            'booted' => $this->Booted,
            'image' => $this->Image,
            'text' => $this->Text,
            // WHY: Tippy hover shows printed flavor when non-empty (all card types).
            'flavor' => $this->Flavor,
            // WHY merge grants: hover must show a Huckster / Deputy granted in play.
            'keywords' => $this->getAllKeywordLabels(),
            // WHY: Tippy hover credits; proper name — not wrapped for i18n on the client.
            'illustrator' => $this->Illustrator,
            'suit' => $this->Suit,
            'rank' => $this->Rank,
            'modifiedValue' => $this->ModifiedValue,
            'cost' => $this->Cost,
            'conditions' => array_values($this->Conditions),
        ];
    }
}
