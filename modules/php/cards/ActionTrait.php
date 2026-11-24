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
 * Holds Action composites on a card (7s5s ActionTrait pattern).
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards;

use Bga\Games\doomtown\cards\actions\Action;
use Bga\Games\doomtown\cards\actions\CardAction;
use Bga\Games\doomtown\Game;

trait ActionTrait
{
    /** @var list<Action> */
    protected array $Actions = [];

    /**
     * @return list<Action>
     */
    public function getActions(): array
    {
        return $this->Actions;
    }

    public function addActionProperties(Game $game, array &$properties): void
    {
        $properties['numberofActions'] = count($this->Actions);
        $properties['actions'] = $this->getActionsArray($game);
    }

    public function anyActionsAvailable(): bool
    {
        foreach ($this->Actions as $action) {
            if ($action instanceof CardAction && $action->isAvailable()) {
                return true;
            }
        }

        return false;
    }

    public function getActionById(string $id): ?Action
    {
        foreach ($this->Actions as $action) {
            if ($action instanceof CardAction && $action->Id === $id) {
                return $action;
            }
        }

        return null;
    }

    /**
     * @return list<string>
     */
    public function getActionNames(bool $includeAvailable = false): array
    {
        $names = [];
        foreach ($this->Actions as $action) {
            if (!$action instanceof CardAction) {
                continue;
            }
            if ($includeAvailable || $action->isAvailable()) {
                $names[] = $action->Name;
            }
        }

        return $names;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getActionsArray(Game $game, bool $mustBeAvailable = false): array
    {
        $array = [];
        foreach ($this->Actions as $action) {
            if (!$action instanceof CardAction) {
                continue;
            }
            if ($mustBeAvailable && !$action->isAvailable()) {
                continue;
            }
            $array[] = $action->getPropertyArray($game);
        }

        return $array;
    }

    public function updateActionOwnerIds(int $id): void
    {
        foreach ($this->Actions as $action) {
            if ($action instanceof CardAction) {
                $action->setOwnerId($id);
            }
        }
    }

    public function addAction(CardAction $action, Game $game, bool $notify = true): void
    {
        $this->Actions[] = $action;
        $this->IsUpdated = true;

        if ($notify) {
            $game->notifyAllPlayers(
                'actionAdded',
                clienttranslate('${card_inject_code} has gained Action: ${action_name}.'),
                [
                    'i18n' => ['action_name'],
                    'card_inject_code' => $this->getInjectCode(),
                    'cardId' => $this->Id,
                    'action' => $action->getPropertyArray($game),
                    'action_name' => $action->Name,
                ]
            );
        }
    }

    public function removeAction(CardAction $action, Game $game, bool $notify = true): void
    {
        $this->Actions = array_values(
            array_filter($this->Actions, static fn($a) => !($a instanceof CardAction) || $a->Id !== $action->Id)
        );
        $this->IsUpdated = true;

        if ($notify) {
            $game->notifyAllPlayers(
                'actionRemoved',
                clienttranslate('${card_inject_code} has lost Action: ${action_name}.'),
                [
                    'i18n' => ['action_name'],
                    'card_inject_code' => $this->getInjectCode(),
                    'cardId' => $this->Id,
                    'actionId' => $action->Id,
                    'action_name' => $action->Name,
                ]
            );
        }
    }
}
