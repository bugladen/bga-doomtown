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
 * Validates a Doomtown decklist against DT2e deck-building rules:
 * one outfit, 52 suit/value cards, up to two jokers, max four cards
 * per suit+value, optional legend (does not count toward 52).
 *
 * @see misc/Assets/DT2eRulebook.pdf — Deck Building / Jokers / Legends
 */

declare(strict_types=1);

namespace Bga\Games\doomtown;

use Bga\Games\doomtown\cards\Action;
use Bga\Games\doomtown\cards\Deed;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\Goods;
use Bga\Games\doomtown\cards\Joker;
use Bga\Games\doomtown\cards\Outfit;
use Bga\Games\doomtown\cards\Spell;

class DeckValidator
{
    /** @var array<string, string> English gang name => GangCode */
    private const VALID_GANGS = [
        'Anarchists' => 'anarchists',
        'Entrepreneurs' => 'entrepreneurs',
        'Fearmongers' => 'fearmongers',
        'First Peoples' => '1stpeoples',
        'Law Dogs' => 'lawdogs',
        'Outlaws' => 'outlaws',
    ];

    /**
     * @param list<string> $errors
     */
    public static function validate(Game $game, mixed $deck, array &$errors): bool
    {
        if ($deck === null || !is_object($deck)) {
            $errors[] = clienttranslate('The deck is missing or invalid.');
            return false;
        }

        if (!isset($deck->name) || $deck->name === '') {
            $errors[] = clienttranslate('The deck has no name.');
        }

        if (!isset($deck->gang) || $deck->gang === '') {
            $errors[] = clienttranslate('The deck has no gang.');
            return false;
        }

        if (!isset(self::VALID_GANGS[$deck->gang])) {
            $errors[] = sprintf(clienttranslate('The deck has an invalid gang: %s.'), $deck->gang);
            return false;
        }

        $gangCode = self::VALID_GANGS[$deck->gang];

        self::validateOutfit($game, $deck, $gangCode, $errors);
        self::validateLegend($game, $deck, $errors);
        self::validateDrawDeck($game, $deck, $errors);

        return count($errors) === 0;
    }

    /**
     * @param list<string> $errors
     */
    private static function validateOutfit(Game $game, mixed $deck, string $gangCode, array &$errors): bool
    {
        if (!isset($deck->outfit) || $deck->outfit === '') {
            $errors[] = clienttranslate('The deck has no outfit.');
            return false;
        }

        $outfitId = (string) $deck->outfit;
        $className = $game->getCardClassName($outfitId);
        if (!class_exists($className)) {
            $errors[] = sprintf(clienttranslate('The outfit card %s is not available.'), $outfitId);
            return false;
        }

        $card = $game->instantiateCard($outfitId);
        if (!$card instanceof Outfit) {
            $errors[] = sprintf(clienttranslate('The outfit card %s is not of type Outfit.'), $outfitId);
            return false;
        }

        if ($card->GangCode !== $gangCode) {
            $errors[] = sprintf(
                clienttranslate('The outfit card %s - "%s" does not belong to the %s gang.'),
                $outfitId,
                $card->Title,
                $deck->gang
            );
            return false;
        }

        return true;
    }

    /**
     * Up to one legend; starts in play and does not count toward the 52.
     *
     * @param list<string> $errors
     */
    private static function validateLegend(Game $game, mixed $deck, array &$errors): bool
    {
        if (!isset($deck->legend) || $deck->legend === '' || $deck->legend === null) {
            return true;
        }

        $legendId = (string) $deck->legend;
        $className = $game->getCardClassName($legendId);
        if (!class_exists($className)) {
            $errors[] = sprintf(clienttranslate('The legend card %s is not available.'), $legendId);
            return false;
        }

        $card = $game->instantiateCard($legendId);
        if ($card->TypeCode !== 'legend') {
            $errors[] = sprintf(clienttranslate('The legend card %s is not of type Legend.'), $legendId);
            return false;
        }

        return true;
    }

    /**
     * 52 suit/value cards + up to 2 jokers; max 4 cards per suit+value.
     *
     * @param list<string> $errors
     */
    private static function validateDrawDeck(Game $game, mixed $deck, array &$errors): bool
    {
        if (!isset($deck->deck) || !is_array($deck->deck)) {
            $errors[] = clienttranslate('The deck has no draw deck.');
            return false;
        }

        $uniqueCardIds = [];
        $suitValueCounts = [];
        $drawCount = 0;
        $jokerCount = 0;

        foreach ($deck->deck as $entry) {
            if (!is_object($entry) || !isset($entry->id)) {
                $errors[] = clienttranslate('The draw deck has an invalid line item.');
                continue;
            }

            $cardId = (string) $entry->id;
            $cardCount = isset($entry->count) ? (int) $entry->count : 0;

            if ($cardCount < 1) {
                $errors[] = sprintf(clienttranslate('The draw deck card %s must have a count of at least 1.'), $cardId);
                continue;
            }

            if (in_array($cardId, $uniqueCardIds, true)) {
                $errors[] = sprintf(
                    clienttranslate('There is more than one line item entry for card %s in the draw deck.'),
                    $cardId
                );
            }
            $uniqueCardIds[] = $cardId;

            $className = $game->getCardClassName($cardId);
            if (!class_exists($className)) {
                $errors[] = sprintf(clienttranslate('The draw deck card %s is not available.'), $cardId);
                continue;
            }

            $card = $game->instantiateCard($cardId);

            if ($card instanceof Outfit || $card->TypeCode === 'legend') {
                $errors[] = sprintf(
                    clienttranslate('The draw deck card %s - "%s" cannot be included in the draw deck.'),
                    $cardId,
                    $card->Title
                );
                continue;
            }

            // WHY: Token cards (Gunslinger _24261, Ancestor Spirit _24260) print "Cannot be included in decks".
            // They are only ever created in play by other cards, so reject them here before the
            // suit/value counting — otherwise a custom deck could smuggle a Token in as a normal Dude.
            if ($card->hasKeyword('Token')) {
                $errors[] = sprintf(
                    clienttranslate('The draw deck card %s - "%s" is a Token and cannot be included in the draw deck.'),
                    $cardId,
                    $card->Title
                );
                continue;
            }

            if ($card instanceof Joker) {
                $jokerCount += $cardCount;
                continue;
            }

            if (
                !$card instanceof Dude
                && !$card instanceof Deed
                && !$card instanceof Goods
                && !$card instanceof Spell
                && !$card instanceof Action
            ) {
                $errors[] = sprintf(
                    clienttranslate('The draw deck card %s - "%s" is not a legal draw-deck type.'),
                    $cardId,
                    $card->Title
                );
                continue;
            }

            if ($card->Suit === null || $card->Rank === null || $card->Value === '') {
                $errors[] = sprintf(
                    clienttranslate('The draw deck card %s - "%s" must have a suit and value.'),
                    $cardId,
                    $card->Title
                );
                continue;
            }

            $drawCount += $cardCount;
            $suitValueCounts[$card->Value] = ($suitValueCounts[$card->Value] ?? 0) + $cardCount;
        }

        foreach ($suitValueCounts as $valueKey => $count) {
            if ($count > 4) {
                $errors[] = sprintf(
                    clienttranslate('You cannot have more than four cards with suit and value %s (found %d).'),
                    $valueKey,
                    $count
                );
            }
        }

        if ($jokerCount > 2) {
            $errors[] = sprintf(
                clienttranslate('The deck may include up to two jokers. It contains %d jokers.'),
                $jokerCount
            );
        }

        if ($drawCount !== 52) {
            $errors[] = sprintf(
                clienttranslate('The draw deck must contain exactly 52 cards with a suit and value. It contains %d cards.'),
                $drawCount
            );
        }

        return count($errors) === 0;
    }
}
