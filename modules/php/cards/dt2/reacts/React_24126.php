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
 * The Gomorra Gazette — Controller React, Boot: After an opposing dude's bounty
 * increases, gain ghost rock equal to their influence.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards\dt2\reacts;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\dt2\_24126;
use Bga\Games\doomtown\cards\reacts\CardReact;
use Bga\Games\doomtown\world\events\Event;
use Bga\Games\doomtown\world\events\EventDudeBountyChanged;

class React_24126 extends CardReact
{
    public function __construct()
    {
        parent::__construct();
        $this->Name = clienttranslate('Boot: gain Ghost Rock equal to influence');
    }

    public function isAvailableToPlayer(int $playerId, Game $game): bool
    {
        if (!parent::isAvailableToPlayer($playerId, $game)) {
            return false;
        }

        $owner = $this->getOwningCard($game);

        return $owner instanceof _24126 && !$owner->Booted;
    }

    public function handleEvent(Event $event): void
    {
        parent::handleEvent($event);

        if (!($event instanceof EventDudeBountyChanged)) {
            return;
        }
        if ($event->bounty <= $event->previousBounty) {
            return;
        }
        if ($this->Used) {
            return;
        }

        $game = $event->world->game;
        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24126 || !$owner->isInPlay() || $owner->Booted) {
            return;
        }

        $controllerId = (int) $owner->ControllerId;
        if ($controllerId <= 0) {
            return;
        }

        $dude = $this->dudeById($game, (int) $event->dudeId);
        if (!$dude instanceof Dude) {
            return;
        }
        // WHY ControllerId: "opposing" = dude controlled by an opponent, any location.
        if ((int) $dude->ControllerId === $controllerId) {
            return;
        }

        // WHY contextId = event dudeId: the React window is a later BGA request.
        // Stashing the dude on this composite is lost when getOwningCard reloads
        // the deed from DB and World flush never sees IsUpdated on the RAM copy.
        $event->world->queueEvent(
            EventFactory::createReactionTransitionEvent(
                $controllerId,
                $owner->Id,
                $this->Id,
                $dude->Id
            )
        );
    }

    public function getReactDescription(Game $game): string
    {
        $influence = $this->influenceForPayout($this->triggerDude($game));

        // WHY parent first: 7s CardReaction owns "{Name} > Reaction: "; the subclass
        // only appends the prompt. ${you} is a BGA client token, not PHP.
        return parent::getReactDescription($game) . sprintf(
            clienttranslate('${you} may boot to gain %d Ghost Rock:'),
            $influence
        );
    }

    public function getReactButtonProperties(Game $game): array
    {
        return [
            $this->createButtonProperty($game, clienttranslate('Boot and gain Ghost Rock'), 'use'),
            $this->createButtonProperty($game, clienttranslate('Pass'), 'pass'),
        ];
    }

    public function performReact(Game $game, int $state, string $internalId, string $reactId): void
    {
        $playerId = (int) $game->getActivePlayerId();
        if ((int) $game->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24126 || (int) $owner->ControllerId !== $playerId) {
            throw new UserException(clienttranslate('That React is not available'));
        }

        if ($reactId === 'pass' || $reactId === 'decline') {
            $game->gamestate->nextState('done');
            return;
        }

        if ($reactId !== 'use') {
            throw new UserException(clienttranslate('That React is not available'));
        }
        if ($this->Used || $owner->Booted || !$owner->isInPlay()) {
            throw new UserException(clienttranslate('That React is not available'));
        }

        $dude = $this->triggerDude($game);
        if (!$dude instanceof Dude) {
            throw new UserException(clienttranslate('That React is not available'));
        }
        $influence = $this->influenceForPayout($dude);

        $game->world->queueEvent(
            EventFactory::createCardBootedEvent($playerId, $owner->Id, $owner->Id, $this->Id)
        );
        $game->world->runEvents(true);

        $stash = $game->addGhostRockToStash($playerId, $influence);
        $owner = $game->getCardObjectFromDb($owner->Id);
        $dude = $this->dudeById($game, $dude->Id);
        $game->notifyAllPlayers(
            'stash',
            clienttranslate('${deed_inject_code}: ${player_name} gains ${amount} Ghost Rock (Stash: ${stash})'),
            [
                'player_id' => $playerId,
                'player_name' => $game->getPlayerNameById($playerId),
                'deed_inject_code' => $owner instanceof _24126 ? $owner->getInjectCode() : '',
                'dude_inject_code' => $dude instanceof Dude ? $dude->getInjectCode() : '',
                'card_id' => $owner instanceof _24126 ? $owner->Id : 0,
                'amount' => $influence,
                'stash' => $stash,
            ]
        );

        // WHY reload: EventCardBooted reloads the deed; setUsed on the stale React
        // would write Used onto a discarded instance (Clanton Ranch trap).
        if (!$owner instanceof _24126) {
            throw new UserException(clienttranslate('That React is not available'));
        }
        $game->world->addCardToWorld($owner);
        $react = $owner->getReactById($this->Id);
        if ($react instanceof self) {
            $react->setUsed($game, true);
            $owner->IsUpdated = true;
        } else {
            $this->setUsed($game, true);
        }
        $game->world->runEvents(true);

        $game->gamestate->nextState('done');
    }

    /**
     * Dude whose bounty increase opened this window (EventTransition contextId).
     */
    private function triggerDude(Game $game): ?Dude
    {
        if ((string) $game->globals->get(Game::TRANSITION_INTERNAL_ID, '') !== $this->Id) {
            return null;
        }

        return $this->dudeById(
            $game,
            (int) $game->globals->get(Game::TRANSITION_CONTEXT_ID, 0)
        );
    }

    private function dudeById(Game $game, int $dudeId): ?Dude
    {
        if ($dudeId <= 0) {
            return null;
        }

        $card = $game->world->getCardById($dudeId);
        if ($card instanceof Dude) {
            return $card;
        }

        try {
            $card = $game->getCardObjectFromDb($dudeId);
        } catch (\Throwable) {
            return null;
        }

        return $card instanceof Dude ? $card : null;
    }

    private function influenceForPayout(?Dude $dude): int
    {
        if (!$dude instanceof Dude) {
            return 0;
        }

        return max(0, (int) $dude->ModifiedInfluence);
    }
}
