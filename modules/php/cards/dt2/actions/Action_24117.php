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
 * Long Strides Ranch — Controller Noon, Boot: Attach a Horse from your hand
 * to your dude, reducing its cost by 2 (a Gadget still needs to be invented.)
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards\dt2\actions;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\Goods;
use Bga\Games\doomtown\cards\Joker;
use Bga\Games\doomtown\cards\actions\CardAction;
use Bga\Games\doomtown\cards\dt2\_24117;

class Action_24117 extends CardAction
{
    public function __construct()
    {
        parent::__construct();
        $this->Name = clienttranslate('Attach a Horse from hand (-2 cost)');
    }

    public function isAvailableToPlayer(int $playerId, Game $game): bool
    {
        if (!parent::isAvailableToPlayer($playerId, $game)) {
            return false;
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24117 || $owner->Booted) {
            return false;
        }

        return $this->getEligibleHorsesInHand($playerId, $game) !== []
            && $this->getEligibleDudes($playerId, $game) !== [];
    }

    /**
     * Effective Ghost Rock cost after Long Strides Ranch's -2 reduction (min 0).
     */
    public function getEffectiveHorseCost(Goods $horse): int
    {
        return max(0, (int) ($horse->Cost ?? 0) - 2);
    }

    /**
     * Whether $horse in hand can be attached via Long Strides Ranch.
     * DT2e p. 29 (Inventing via Card Effect): Gadget Horses are allowed, provided
     * the player has an unbooted Mad Scientist (at any location) to boot and pull.
     */
    public function canAttachHorse(Goods $horse, int $playerId, int $stash, Game $game): bool
    {
        if (!$horse->hasKeyword('Horse')) {
            return false;
        }
        if ($horse->hasKeyword('Improvement')) {
            return false;
        }
        if ($horse->hasKeyword('Gadget') && $game->getEligibleMadScientistsForPlayer($playerId, false) === []) {
            return false;
        }
        if ($this->getEffectiveHorseCost($horse) > $stash) {
            return false;
        }
        if ($horse->isUnique() && $game->isUniqueTitleAlreadyInPlay($horse->Title, $horse->Id, $playerId)) {
            return false;
        }

        return true;
    }

    /**
     * @return list<Goods>
     */
    public function getEligibleHorsesInHand(int $playerId, Game $game): array
    {
        $stash = (int) $game->getUniqueValueFromDB(
            "SELECT player_stash FROM player WHERE player_id = {$playerId}"
        );
        $handLocation = $game->getPlayerHandName($playerId);
        $eligible = [];
        foreach ($game->cards->getCardsInLocation($handLocation) as $row) {
            $card = $game->getCardObjectFromDb((int) $row['id']);
            if ($card instanceof Goods && $this->canAttachHorse($card, $playerId, $stash, $game)) {
                $eligible[] = $card;
            }
        }

        return $eligible;
    }

    /**
     * Any in-play dude controlled by $playerId (at any location — text says "your dude",
     * not "at a location you control").
     *
     * @return list<Dude>
     */
    public function getEligibleDudes(int $playerId, Game $game): array
    {
        $targets = [];
        foreach ($game->getAllInPlayDudes() as $dude) {
            if ((int) $dude->ControllerId === $playerId) {
                $targets[] = $dude;
            }
        }

        return $targets;
    }

    /**
     * @return array<string, mixed>
     */
    public function getArgsFromAction(Game $game, int $state, string $stateName): array
    {
        $args = parent::getArgsFromAction($game, $state, $stateName);
        $playerId = (int) $game->getActivePlayerId();
        $owner = $this->getOwningCard($game);

        if ($state === States::HIGH_NOON_24117) {
            $horseIds = array_values(array_map(
                static fn(Goods $horse) => $horse->Id,
                $this->getEligibleHorsesInHand($playerId, $game)
            ));
            $private = [];
            foreach (array_keys($game->loadPlayersBasicInfos()) as $pid) {
                $pid = (int) $pid;
                $private[$pid] = [
                    'hand' => $game->getCardPropertiesInPlayerHand($pid),
                    'horseIds' => $pid === $playerId ? $horseIds : [],
                ];
            }
            $args['deedId'] = $this->OwnerId;
            $args['_private'] = $private;
        }

        if ($state === States::HIGH_NOON_24117_DUDE) {
            $args['actinDudeIds'] = array_values(array_map(
                static fn(Dude $dude) => $dude->Id,
                $this->getEligibleDudes($playerId, $game)
            ));
            $args['selectedHorseId'] = $owner instanceof _24117 ? (int) $owner->SelectedHorseId : 0;
            $args['deedId'] = $this->OwnerId;
        }

        if ($state === States::HIGH_NOON_24117_INVENTOR) {
            $args['actinDudeIds'] = array_values(array_map(
                static fn(Dude $dude) => $dude->Id,
                $game->getEligibleMadScientistsForPlayer($playerId, false)
            ));
            $args['selectedHorseId'] = $owner instanceof _24117 ? (int) $owner->SelectedHorseId : 0;
            $args['targetDudeId'] = $owner instanceof _24117 ? (int) $owner->TargetDudeId : 0;
            $args['deedId'] = $this->OwnerId;
        }

        if ($state === States::HIGH_NOON_24117_JOKER) {
            $horseId = $owner instanceof _24117 ? (int) $owner->SelectedHorseId : 0;
            $horse = $horseId > 0 ? $game->getCardObjectFromDb($horseId) : null;
            $args['pullCardId'] = (int) $game->globals->get(Game::PULL_CARD_ID, 0);
            $args['selectedHorseId'] = $horseId;
            $args['targetDudeId'] = $owner instanceof _24117 ? (int) $owner->TargetDudeId : 0;
            $args['inventorDudeId'] = $owner instanceof _24117 ? (int) $owner->InventorDudeId : 0;
            $args['difficulty'] = $horse instanceof Goods ? ($horse->getKeywordRating('Gadget') ?? 0) : 0;
            $args['deedId'] = $this->OwnerId;
        }

        return $args;
    }

    /**
     * Step 1: stash the chosen Horse from hand and advance to pick your dude.
     */
    public function resolveSelectHorse(Game $game, int $cardId): void
    {
        $playerId = (int) $game->getActivePlayerId();
        if ((int) $game->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24117 || (int) $owner->ControllerId !== $playerId) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        if ($owner->Booted || $this->Used) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        if ($cardId <= 0) {
            throw new UserException(clienttranslate('Choose a Horse from your hand'));
        }

        $handLocation = $game->getPlayerHandName($playerId);
        $horse = $game->getCardObjectFromDb($cardId);
        if (!$horse instanceof Goods || $horse->Location !== $handLocation) {
            throw new UserException(clienttranslate('That Horse is not in your hand'));
        }
        if (!$horse->hasKeyword('Horse')) {
            throw new UserException(clienttranslate('You must choose a Horse'));
        }

        $stash = (int) $game->getUniqueValueFromDB(
            "SELECT player_stash FROM player WHERE player_id = {$playerId}"
        );
        if (!$this->canAttachHorse($horse, $playerId, $stash, $game)) {
            if ($horse->hasKeyword('Gadget') && $game->getEligibleMadScientistsForPlayer($playerId, false) === []) {
                throw new UserException(clienttranslate('You need an unbooted Mad Scientist to invent a Gadget'));
            }
            if ($this->getEffectiveHorseCost($horse) > $stash) {
                throw new UserException(clienttranslate('You do not have enough Ghost Rock'));
            }
            if ($horse->isUnique() && $game->isUniqueTitleAlreadyInPlay($horse->Title, $horse->Id, $playerId)) {
                throw new UserException(clienttranslate('That Unique Horse is already in play'));
            }
            throw new UserException(clienttranslate('You cannot attach that Horse'));
        }

        if ($this->getEligibleDudes($playerId, $game) === []) {
            throw new UserException(clienttranslate('You have no Dudes in play'));
        }

        // WHY: Stash only — Boot happens on final resolve so Back does not leave the deed booted.
        $owner->SelectedHorseId = $cardId;
        $owner->TargetDudeId = 0;
        $owner->InventorDudeId = 0;
        $owner->IsUpdated = true;
        $game->updateCardObjectInDb($owner);
        $game->world->addCardToWorld($owner);

        $game->gamestate->nextState('dude');
    }

    /**
     * Step 2: for a non-Gadget Horse, boot the deed, pay reduced cost (-2), and attach immediately.
     * For a Gadget Horse, stash TargetDudeId and advance to step 3 (choose unbooted Mad Scientist).
     */
    public function resolveAttachHorse(Game $game, int $dudeId): void
    {
        $playerId = (int) $game->getActivePlayerId();
        if ((int) $game->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24117 || (int) $owner->ControllerId !== $playerId) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        if ($owner->Booted || $this->Used) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $horseId = (int) $owner->SelectedHorseId;
        if ($horseId <= 0) {
            throw new UserException(clienttranslate('Choose a Horse from your hand'));
        }

        $handLocation = $game->getPlayerHandName($playerId);
        $horse = $game->getCardObjectFromDb($horseId);
        if (!$horse instanceof Goods || $horse->Location !== $handLocation) {
            throw new UserException(clienttranslate('That Horse is not in your hand'));
        }

        $stash = (int) $game->getUniqueValueFromDB(
            "SELECT player_stash FROM player WHERE player_id = {$playerId}"
        );
        if (!$this->canAttachHorse($horse, $playerId, $stash, $game)) {
            if ($horse->hasKeyword('Gadget') && $game->getEligibleMadScientistsForPlayer($playerId, false) === []) {
                throw new UserException(clienttranslate('You need an unbooted Mad Scientist to invent a Gadget'));
            }
            if ($this->getEffectiveHorseCost($horse) > $stash) {
                throw new UserException(clienttranslate('You do not have enough Ghost Rock'));
            }
            throw new UserException(clienttranslate('You cannot attach that Horse'));
        }

        if ($dudeId <= 0) {
            throw new UserException(clienttranslate('Choose one of your Dudes'));
        }

        $eligibleDudeIds = array_map(
            static fn(Dude $d) => $d->Id,
            $this->getEligibleDudes($playerId, $game)
        );
        if (!in_array($dudeId, $eligibleDudeIds, true)) {
            throw new UserException(clienttranslate('You must choose one of your Dudes in play'));
        }

        // Gadget Horse: stash target dude and route to inventor selection before paying/booting.
        if ($horse->hasKeyword('Gadget')) {
            $owner->TargetDudeId = $dudeId;
            $owner->IsUpdated = true;
            $game->updateCardObjectInDb($owner);
            $game->world->addCardToWorld($owner);

            $game->gamestate->nextState('inventor');
            return;
        }

        // Non-Gadget Horse: boot deed, mark Used, pay reduced cost, attach.
        // WHY: Boot cost via EventCardBooted only — EventHub already logs
        // "${player_name} boots ${card_inject_code}".
        $game->world->queueEvent(
            EventFactory::createCardBootedEvent($playerId, $owner->Id, $owner->Id, $this->Id)
        );
        $game->world->runEvents(true);

        $owner = $game->getCardObjectFromDb($owner->Id);
        if (!$owner instanceof _24117) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $owner->SelectedHorseId = 0;
        $owner->TargetDudeId = 0;
        $owner->InventorDudeId = 0;
        $game->world->addCardToWorld($owner);
        $action = $owner->getActionById($this->Id);
        if ($action instanceof self) {
            $action->setUsed($game, true);
        } else {
            $owner->IsUpdated = true;
            $game->updateCardObjectInDb($owner);
        }
        $game->world->runEvents(true);

        $horse = $game->getCardObjectFromDb($horseId);
        $dude = $game->getCardObjectFromDb($dudeId);
        if (!$horse instanceof Goods || !$dude instanceof Dude) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $cost = $this->getEffectiveHorseCost($horse);
        $remaining = $stash - $cost;
        $game->DbQuery(
            "UPDATE player SET player_stash = {$remaining} WHERE player_id = {$playerId}"
        );

        $game->attachGoodsToDude($horse, $dude, $playerId, false);
        $this->notifyAttachedHorse($game, $owner, $horseId, $dudeId, $playerId, $remaining, $cost, false);

        $game->advanceHighNoonAfterPlay();
    }

    /**
     * Step 3 (Gadget Horse only): pick an unbooted Mad Scientist (at any location —
     * DT2e p. 29 Inventing via Card Effect), pay reduced cost, boot deed + Mad Scientist,
     * mark Used, and make the skill pull.
     */
    public function resolveSelectInventor(Game $game, int $inventorId): void
    {
        $playerId = (int) $game->getActivePlayerId();
        if ((int) $game->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }

        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24117 || (int) $owner->ControllerId !== $playerId) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        if ($owner->Booted || $this->Used) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $horseId = (int) $owner->SelectedHorseId;
        $targetDudeId = (int) $owner->TargetDudeId;
        $handLocation = $game->getPlayerHandName($playerId);
        $horse = $horseId > 0 ? $game->getCardObjectFromDb($horseId) : null;
        if (!$horse instanceof Goods || $horse->Location !== $handLocation || !$horse->hasKeyword('Gadget')) {
            throw new UserException(clienttranslate('That Gadget Horse is not in your hand'));
        }

        $eligibleTargetIds = array_map(
            static fn(Dude $d) => $d->Id,
            $this->getEligibleDudes($playerId, $game)
        );
        if (!in_array($targetDudeId, $eligibleTargetIds, true)) {
            throw new UserException(clienttranslate('You must choose one of your Dudes in play'));
        }

        $eligibleInventorIds = array_map(
            static fn(Dude $d) => $d->Id,
            $game->getEligibleMadScientistsForPlayer($playerId, false)
        );
        if (!in_array($inventorId, $eligibleInventorIds, true)) {
            throw new UserException(clienttranslate('Choose an unbooted Mad Scientist to invent this Gadget'));
        }

        $stash = (int) $game->getUniqueValueFromDB(
            "SELECT player_stash FROM player WHERE player_id = {$playerId}"
        );
        $cost = $this->getEffectiveHorseCost($horse);
        if ($cost > $stash) {
            throw new UserException(clienttranslate('You do not have enough Ghost Rock'));
        }

        // DT2e p. 29: Pay Ghost Rock and boot deed + Mad Scientist BEFORE making the skill pull.
        $remaining = $stash - $cost;
        $game->DbQuery(
            "UPDATE player SET player_stash = {$remaining} WHERE player_id = {$playerId}"
        );

        $game->world->queueEvent(
            EventFactory::createCardBootedEvent($playerId, $owner->Id, $owner->Id, $this->Id)
        );
        $game->world->queueEvent(
            EventFactory::createCardBootedEvent($playerId, $inventorId, $owner->Id, $this->Id)
        );
        $game->world->runEvents(true);

        $owner = $game->getCardObjectFromDb($owner->Id);
        if (!$owner instanceof _24117) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $owner->InventorDudeId = $inventorId;
        $game->world->addCardToWorld($owner);
        $action = $owner->getActionById($this->Id);
        if ($action instanceof self) {
            $action->setUsed($game, true);
        } else {
            $owner->IsUpdated = true;
            $game->updateCardObjectInDb($owner);
        }
        $game->world->runEvents(true);

        $inventor = $game->getCardObjectFromDb($inventorId);
        if (!$inventor instanceof Dude) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $difficulty = $horse->getKeywordRating('Gadget') ?? 0;
        $pull = $game->startSkillPull($playerId, $inventor, 'Mad Scientist', $difficulty);
        if ($pull instanceof Joker) {
            $game->gamestate->nextState('joker');
            return;
        }

        $this->finishGadgetInvention($game, (int) ($pull->Rank ?? 0), false);
    }

    /**
     * Step 4 (Joker pull during Gadget invention): apply chosen value 1–13 and finish.
     */
    public function resolveJokerValue(Game $game, int $value): void
    {
        $playerId = (int) $game->getActivePlayerId();
        if ((int) $game->getCurrentPlayerId() !== $playerId) {
            throw new UserException(clienttranslate('It is not your turn'));
        }
        if ($value < 1 || $value > 13) {
            throw new UserException(clienttranslate('Choose a value from 1 to 13'));
        }

        $pullId = (int) $game->globals->get(Game::PULL_CARD_ID, 0);
        $pull = $pullId > 0 ? $game->getCardObjectFromDb($pullId) : null;
        if (!$pull instanceof Joker) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $this->finishGadgetInvention($game, $value, true);
    }

    /**
     * Complete the Mad Scientist skill pull: attach Gadget Horse on success, discard on failure.
     */
    public function finishGadgetInvention(Game $game, int $pullValue, bool $announceJoker): void
    {
        $playerId = (int) $game->getActivePlayerId();
        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24117) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $horseId = (int) $owner->SelectedHorseId;
        $targetDudeId = (int) $owner->TargetDudeId;
        $inventorId = (int) $owner->InventorDudeId;

        $horse = $horseId > 0 ? $game->getCardObjectFromDb($horseId) : null;
        $targetDude = $targetDudeId > 0 ? $game->getCardObjectFromDb($targetDudeId) : null;
        $inventor = $inventorId > 0 ? $game->getCardObjectFromDb($inventorId) : null;
        if (!$horse instanceof Goods || !$targetDude instanceof Dude || !$inventor instanceof Dude) {
            throw new UserException(clienttranslate('That Action is not available'));
        }

        $difficulty = $horse->getKeywordRating('Gadget') ?? 0;
        $result = $game->completeSkillPull(
            $playerId,
            $inventor,
            'Mad Scientist',
            $difficulty,
            $pullValue,
            $announceJoker
        );

        // Clear mid-flow stashes now that the pull has resolved.
        $owner = $game->getCardObjectFromDb($owner->Id);
        if ($owner instanceof _24117) {
            $owner->SelectedHorseId = 0;
            $owner->TargetDudeId = 0;
            $owner->InventorDudeId = 0;
            $owner->IsUpdated = true;
            $game->updateCardObjectInDb($owner);
            $game->world->addCardToWorld($owner);
        }

        $cost = $this->getEffectiveHorseCost($horse);
        $remaining = (int) $game->getUniqueValueFromDB(
            "SELECT player_stash FROM player WHERE player_id = {$playerId}"
        );

        if ($result['success']) {
            $horse = $game->getCardObjectFromDb($horseId);
            $targetDude = $game->getCardObjectFromDb($targetDudeId);
            if ($horse instanceof Goods && $targetDude instanceof Dude) {
                $game->attachGoodsToDude($horse, $targetDude, $playerId, false);
                $this->notifyAttachedHorse(
                    $game,
                    $owner,
                    $horseId,
                    $targetDudeId,
                    $playerId,
                    $remaining,
                    $cost,
                    true
                );
            }
        } else {
            $horse = $game->getCardObjectFromDb($horseId);
            if ($horse instanceof Goods) {
                $game->discardGadgetFromHandOnFailedInvention($horse, $playerId);
            }
            if ($cost > 0) {
                $players = $game->loadPlayersBasicInfos();
                $playerName = $players[$playerId]['player_name'] ?? $game->getActivePlayerName();
                $game->notifyAllPlayers(
                    'stash',
                    '',
                    [
                        'player_id' => $playerId,
                        'player_name' => $playerName,
                        'amount' => -$cost,
                        'stash' => $remaining,
                    ]
                );
            }
        }

        $game->advanceHighNoonAfterPlay();
    }

    private function notifyAttachedHorse(
        Game $game,
        _24117 $owner,
        int $horseId,
        int $dudeId,
        int $playerId,
        int $remaining,
        int $cost,
        bool $invented
    ): void {
        $horse = $game->getCardObjectFromDb($horseId);
        $dude = $game->getCardObjectFromDb($dudeId);
        if (!$horse instanceof Goods || !$dude instanceof Dude) {
            return;
        }

        $props = $horse->getPropertyArray($game);
        $props['attachedToDudeId'] = $dude->Id;
        $props['ownerId'] = $playerId;
        $props['controllerId'] = $playerId;

        $dudeProps = $dude->getPropertyArray($game);
        $dudeProps['ownerId'] = $playerId;
        $dudeProps['controllerId'] = $playerId;

        $players = $game->loadPlayersBasicInfos();
        $playerName = $players[$playerId]['player_name'] ?? $game->getActivePlayerName();

        $log = $invented
            ? clienttranslate('${deed_inject_code}: ${player_name} invents and attaches ${goods_inject_code} to ${dude_inject_code} (pays ${cost} Ghost Rock)')
            : clienttranslate('${deed_inject_code}: ${player_name} attaches ${goods_inject_code} to ${dude_inject_code} (pays ${cost} Ghost Rock)');

        $game->notifyAllPlayers(
            'attachGoods',
            $log,
            [
                'player_id' => $playerId,
                'player_name' => $playerName,
                'deed_inject_code' => $owner->getInjectCode(),
                'goods_inject_code' => $horse->getInjectCode(),
                'dude_inject_code' => $dude->getInjectCode(),
                'goods' => $props,
                'dude' => $dudeProps,
                'dude_id' => $dude->Id,
                'stash' => $remaining,
                'cost' => $cost,
                'influence' => $game->getTotalInfluenceForPlayer($playerId),
                'control' => $game->getTotalControlForPlayer($playerId),
            ]
        );

        $game->raiseCardEnteredPlayEvent($horse, $playerId, $horse->Location, $invented ? 'inventGadget' : 'attachGoods');
    }

    public function clearSelectedHorse(Game $game): void
    {
        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24117) {
            return;
        }
        if ((int) $owner->SelectedHorseId <= 0 && (int) $owner->TargetDudeId <= 0 && (int) $owner->InventorDudeId <= 0) {
            return;
        }
        $owner->SelectedHorseId = 0;
        $owner->TargetDudeId = 0;
        $owner->InventorDudeId = 0;
        $owner->IsUpdated = true;
        $game->updateCardObjectInDb($owner);
        $game->world->addCardToWorld($owner);
    }

    public function clearTargetDude(Game $game): void
    {
        $owner = $this->getOwningCard($game);
        if (!$owner instanceof _24117 || (int) $owner->TargetDudeId <= 0) {
            return;
        }
        $owner->TargetDudeId = 0;
        $owner->InventorDudeId = 0;
        $owner->IsUpdated = true;
        $game->updateCardObjectInDb($owner);
        $game->world->addCardToWorld($owner);
    }
}
