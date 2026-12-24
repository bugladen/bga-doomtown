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
 * Base Joker card class — shared by all Joker printings (e.g. _24258, _24259).
 *
 * Printed text:
 *   "This card can only be used for draw hands and pulls.
 *    You choose its suit and value. Ace the joker after use."
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards;

use Bga\Games\doomtown\Game;

abstract class Joker extends Card
{
    public const MIN_VALUE = 1;
    public const MAX_VALUE = 13;

    /** @var list<string> */
    public const SUITS = ['Spades', 'Hearts', 'Diams', 'Clubs'];

    public function __construct()
    {
        parent::__construct();

        $this->Type = clienttranslate('Joker');
        $this->TypeCode = 'joker';
        $this->Gang = clienttranslate('Neutral');
        $this->GangCode = 'neutral';
        $this->GangLetter = '-';
        $this->Text = clienttranslate(
            '<p>This card can only be used for draw hands and pulls.</p>'
            . '<p>You choose its suit and value. Ace the joker after use.</p>'
        );
        $this->Flavor = '';
        $this->Keywords = [];
        $this->Suit = null;
        $this->Rank = null;
        $this->Value = '';
        $this->Cost = null;
    }

    /**
     * DT2e: "This card can only be used for draw hands and pulls."
     * Jokers can never enter play.
     */
    public function isInPlay(): bool
    {
        return false;
    }

    public static function isValidValue(int $value): bool
    {
        return $value >= self::MIN_VALUE && $value <= self::MAX_VALUE;
    }

    public static function isValidSuit(string $suit): bool
    {
        return in_array($suit, self::SUITS, true);
    }

    /**
     * DT2e: "Ace the joker after use." — after resolving a pull.
     */
    public function aceAfterPull(Game $game, int $playerId): void
    {
        $this->aceAfterUse(
            $game,
            $playerId,
            clienttranslate('${player_name} aces ${card_inject_code} after the pull'),
            true
        );
    }

    /**
     * DT2e: "Ace the joker after use." — after resolving a revealed draw hand
     * (Lowball or Shootout). Unrevealed discards (draw bonus / keeping 5 / Nightfall
     * play hand) do NOT call this and go to the discard pile normally.
     */
    public function aceAfterDrawHand(Game $game, int $playerId): void
    {
        $this->aceAfterUse(
            $game,
            $playerId,
            clienttranslate('${player_name} aces ${card_inject_code} after the draw hand'),
            false
        );
    }

    protected function aceAfterUse(
        Game $game,
        int $playerId,
        string $message,
        bool $notifyDeckCount
    ): void {
        $players = $game->loadPlayersBasicInfos();
        $playerName = $players[$playerId]['player_name'] ?? $game->getPlayerNameById($playerId);
        $ownerId = $this->OwnerId > 0 ? $this->OwnerId : $playerId;
        $bootHill = $game->getPlayerBootHillName($ownerId);

        $game->moveCard($this->Id, $bootHill, $ownerId, $this);
        $game->notifyAllPlayers(
            'cardAced',
            $message,
            [
                'player_id' => $playerId,
                'player_name' => $playerName,
                'owner_id' => $ownerId,
                'card_id' => $this->Id,
                'card_inject_code' => $this->getInjectCode(),
                'card' => $this->getPropertyArray($game),
                'bootHill' => $game->getCardPropertiesInPlayerBootHill($ownerId),
            ]
        );

        if ($notifyDeckCount) {
            $game->notifyPlayerDeckCount($playerId);
        }
    }
}
