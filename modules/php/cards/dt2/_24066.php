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

use Bga\GameFramework\SystemException;
use Bga\GameFramework\UserException;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\world\events\Event;
use Bga\Games\doomtown\world\events\EventCheatinHand;

class _24066 extends Dude
{
    public function __construct()
    {
        parent::__construct();

        $this->Code = '24066';
        $this->Title = clienttranslate('Philip Swinford');
        $this->Gang = clienttranslate('Law Dogs');
        $this->GangCode = 'lawdogs';
        $this->GangLetter = 'l';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 66;
        $this->Quantity = 2;
        $this->Text = clienttranslate('Whenever an opponent reveals a cheatin\' hand and yours is legal, you may discard a card from your play hand to draw a card.');
        $this->Flavor = clienttranslate('"Gomorra tore him up and sent him to an early grave." -Clint Ramsey');
        $this->Keywords = [
            clienttranslate('Deputy'),
        ];
        $this->Illustrator = 'Larry Wilson';
        $this->Image = '24066.jpg';
        $this->Suit = clienttranslate('Spades');
        $this->Rank = 2;
        $this->Value = 'Spades2';
        $this->Cost = 3;
        $this->Bullets = 1;
        $this->Influence = 1;
        $this->Upkeep = 0;
        $this->Shooter = clienttranslate('Draw');

        $this->resetCard();
    }

    /**
     * Optional trait: opponent revealed a cheatin' hand and yours is legal.
     *
     * WHY EventCheatinHand: Lowball and shootout reveals share this event.
     * WHY enqueue only: "you may" cannot auto-discard inside the drain.
     * WHY no posse gate: the text never requires Philip to be in a shootout.
     */
    public function handleEvent(Event $event): void
    {
        parent::handleEvent($event);

        if (!$event instanceof EventCheatinHand || !$this->isInPlay()) {
            return;
        }

        $game = $event->world->game;
        $playerId = (int) $this->ControllerId;
        if ($playerId <= 0 || (int) $event->playerId === $playerId) {
            return;
        }
        if (!$this->isOwnDrawHandLegal($game, $playerId)) {
            return;
        }
        if ($game->cards->countCardsInLocation($game->getPlayerHandName($playerId)) <= 0) {
            return;
        }

        $game->queueCheatinRevealTraitOffer([
            'dudeId' => $this->Id,
            'playerId' => $playerId,
            'cheaterId' => (int) $event->playerId,
        ]);
    }

    public function resolveConfirm(Game $game, int $discardCardId): void
    {
        $playerId = (int) $game->getActivePlayerId();
        if ((int) $game->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $offer = $game->peekCheatinRevealTraitOffer();
        if ($offer === null
            || (int) $offer['dudeId'] !== $this->Id
            || (int) $offer['playerId'] !== $playerId
            || (int) $this->ControllerId !== $playerId
            || !$this->isInPlay()
        ) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $handIds = [];
        foreach ($game->cards->getCardsInLocation($game->getPlayerHandName($playerId)) as $row) {
            $cardId = (int) ($row['id'] ?? $row['card_id'] ?? 0);
            if ($cardId > 0) {
                $handIds[] = $cardId;
            }
        }
        if (!in_array($discardCardId, $handIds, true)) {
            throw new UserException(clienttranslate('That card is not in your play hand'));
        }

        $discardCard = $game->getCardObjectFromDb($discardCardId);
        $game->moveCard($discardCardId, $game->getPlayerDiscardName($playerId), $playerId, $discardCard);

        $players = $game->loadPlayersBasicInfos();
        $playerName = $players[$playerId]['player_name'] ?? $game->getPlayerNameById($playerId);
        $game->notifyAllPlayers(
            'cardDiscardedFromHand',
            clienttranslate('${player_name} discards ${card_inject_code}'),
            [
                'player_id' => $playerId,
                'player_name' => $playerName,
                'card_id' => $discardCard->Id,
                'card_inject_code' => $discardCard->getInjectCode(),
                'card' => $discardCard->getPropertyArray($game),
                'discard' => $game->getCardPropertiesInPlayerDiscard($playerId),
            ]
        );

        try {
            $drawn = $game->playerDrawCard($playerId);
        } catch (SystemException) {
            throw new UserException(clienttranslate('You cannot draw a card'));
        }

        $game->notifyPlayer(
            $playerId,
            'drawCard',
            clienttranslate('Private: You drew ${card_inject_code} because of ${source_inject_code}.'),
            [
                'card_inject_code' => $drawn->getInjectCode(),
                'source_inject_code' => $this->getInjectCode(),
                'card' => $drawn->getHandPropertyArray($game, $playerId),
            ]
        );
        $game->notifyAllPlayers(
            'message',
            clienttranslate('${player_name} drew a card because of ${card_inject_code}.'),
            [
                'player_id' => $playerId,
                'player_name' => $playerName,
                'card_inject_code' => $this->getInjectCode(),
            ]
        );
        $game->notifyPlayerDeckCount($playerId);

        $game->popCheatinRevealTraitOffer();
        $game->giveExtraTime($playerId);
        $game->gamestate->nextState('next');
    }

    public function resolveDecline(Game $game): void
    {
        $playerId = (int) $game->getActivePlayerId();
        if ((int) $game->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $offer = $game->peekCheatinRevealTraitOffer();
        if ($offer === null
            || (int) $offer['dudeId'] !== $this->Id
            || (int) $offer['playerId'] !== $playerId
        ) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $game->popCheatinRevealTraitOffer();
        $game->giveExtraTime($playerId);
        $game->gamestate->nextState('next');
    }

    /**
     * "Yours is legal" — shootout draw hand still in play, or the Gamblin' snapshot.
     */
    private function isOwnDrawHandLegal(Game $game, int $playerId): bool
    {
        if ((int) $game->globals->get(Game::SHOOTOUT_ACTIVE, 0) === 1) {
            $hand = $game->evaluateGamblingHand($playerId);

            return $hand !== null && !$hand->isCheatin();
        }

        return $game->isGamblinHandLegal($playerId);
    }
}
