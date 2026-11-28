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
 * Shared identity / Used flag for Actions and Reacts (7s5s CardAbilityTrait pattern).
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards;

use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\cards\actions\CardAction;
use Bga\Games\doomtown\cards\reacts\CardReact;

trait CardAbilityTrait
{
    public string $Id = '';
    public string $ClassId = '';
    public int $OwnerId = 0;
    public string $Name = '';
    public bool $Used = false;

    public function initializeAbility(): void
    {
        $classname = static::class;
        $pos = strrpos($classname, '\\');
        $short = $pos === false ? $classname : substr($classname, $pos + 1);

        $this->Id = $short;
        $this->ClassId = $short;
        $this->Name = '';
        $this->Used = false;
    }

    public function getId(): string
    {
        return $this->Id;
    }

    public function setId(string $id): void
    {
        $this->Id = $id;
        $this->ClassId = $id;
    }

    public function setOwnerId(int $id): void
    {
        $this->OwnerId = $id;
        $this->Id = "{$id}_{$this->ClassId}";
    }

    public function isAvailable(): bool
    {
        return !$this->Used;
    }

    public function getOwningCard(Game $game): ?Card
    {
        if ($this->OwnerId <= 0) {
            return null;
        }

        // Prefer DB so Noon/Nightfall availability sees the latest serialized card
        // even when World RAM was built earlier in the request.
        try {
            return $game->getCardObjectFromDb($this->OwnerId);
        } catch (\Throwable) {
            return $game->world->getCardById($this->OwnerId);
        }
    }

    /**
     * @return array{id: string, sourceId: int, name: string, shortName: string, available: bool}
     */
    public function getPropertyArray(Game $game): array
    {
        $owner = $this->getOwningCard($game);
        $shortName = $this->Name !== '' ? $this->Name : $this->ClassId;
        $ownerTitle = $owner !== null ? $owner->Title : '';
        // WHY: Hex/spell Actions often reuse the card Title as Name ("Soul Blast").
        // Prefixing would yield "Soul Blast: Soul Blast" on shootout/Noon hubs.
        $name = $ownerTitle !== '' && $ownerTitle !== $shortName
            ? ($ownerTitle . ': ' . $shortName)
            : ($shortName !== '' ? $shortName : $ownerTitle);

        return [
            'id' => $this->Id,
            'sourceId' => $owner !== null ? $owner->Id : 0,
            'name' => $name,
            'shortName' => $shortName,
            'available' => $this->isAvailable(),
        ];
    }

    public function setUsed(Game $game, bool $used): void
    {
        $this->Used = $used;

        if ($this->OwnerId <= 0) {
            return;
        }

        $owner = $game->world->getCardById($this->OwnerId);
        if ($owner === null) {
            return;
        }

        $owner->IsUpdated = true;
        $game->updateCardObjectInDb($owner);

        // WHY: Queue EventActionUsed so clients can strike used abilities in hover
        // without reloading cardProperties from the full gamedatas blob.
        // Reacts reuse the same notif shape (ability id + available) until a
        // dedicated EventReactUsed is needed for client branching.
        if ($this instanceof CardAction || $this instanceof CardReact) {
            $game->world->queueEvent(
                EventFactory::createActionUsedEvent(
                    (int) $owner->ControllerId,
                    $owner->Id,
                    $this->Id,
                    $used
                )
            );
        }
    }
}
