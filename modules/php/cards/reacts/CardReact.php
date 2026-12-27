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
 * Printed React on a card in play (7s5s CardReaction pattern; Doomtown = React).
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards\reacts;

use Bga\Games\doomtown\cards\Card;
use Bga\Games\doomtown\cards\CardAbilityTrait;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\world\events\Event;
use Bga\Games\doomtown\world\events\EventNightfallRefresh;

abstract class CardReact extends React
{
    use CardAbilityTrait;

    public function __construct()
    {
        parent::__construct();
        $this->initializeAbility();
    }

    public function isAvailableToPlayer(int $playerId, Game $game): bool
    {
        if (!parent::isAvailableToPlayer($playerId, $game)) {
            return false;
        }

        $owner = $this->getOwningCard($game);
        if ($owner === null) {
            return false;
        }

        // WHY: Printed Reacts on cards in play (Dudes, Deeds, Goods, Spells, Outfits)
        // are only usable while the card is in play (DT2e).
        if (!$owner->isInPlay()) {
            return false;
        }

        if ((int) $owner->ControllerId !== $playerId) {
            return false;
        }

        return !$this->Used;
    }

    public function handleEvent(Event $event): void
    {
        parent::handleEvent($event);

        // WHY: DT2e §6 Nightfall refreshes abilities so they can be used again —
        // same Used lifecycle as CardAction (once-per-day Reacts).
        if ($event instanceof EventNightfallRefresh) {
            $owner = $this->getOwningCard($event->world->game);
            if ($owner === null || (int) $owner->ControllerId !== (int) $event->playerId) {
                return;
            }
            if ($this->Used) {
                $this->setUsed($event->world->game, false);
            }
        }
    }

    /**
     * Status-bar breadcrumb for playerReaction (7s CardReaction / RiskReaction).
     * In play: "{Title} > React: ". Play hand: "Play Hand > {Title} > React: ".
     * Subclasses append the prompt via parent::getReactDescription($game).
     */
    public function getReactDescription(Game $game): string
    {
        $owner = $this->getOwningCard($game);
        $title = $owner instanceof Card ? $owner->Title : '';

        // WHY Play Hand only for Hand-{pid}: GamblingHand is the shootout / Lowball
        // fan. 7s RiskReaction uses Faction Hand; Doomtown's UI label is Play Hand.
        if ($owner instanceof Card && $this->ownerIsInPlayHand($owner)) {
            return parent::getReactDescription($game) . sprintf(
                clienttranslate('Play Hand > %s > React: '),
                $title
            );
        }

        return parent::getReactDescription($game) . sprintf(
            clienttranslate('%s > React: '),
            $title
        );
    }

    private function ownerIsInPlayHand(Card $owner): bool
    {
        return $owner->Location === Game::LOCATION_HAND
            || str_starts_with($owner->Location, 'Hand-');
    }
}
