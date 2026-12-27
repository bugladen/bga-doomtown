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
 * Holds React composites on a card (7s5s ReactionTrait pattern; Doomtown = React).
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards;

use Bga\Games\doomtown\cards\reacts\CardReact;
use Bga\Games\doomtown\cards\reacts\React;
use Bga\Games\doomtown\Game;

trait ReactTrait
{
    /** @var list<React> */
    protected array $Reacts = [];

    /**
     * @return list<React>
     */
    public function getReacts(): array
    {
        return $this->Reacts;
    }

    public function addReactProperties(Game $game, array &$properties): void
    {
        $properties['numberofReacts'] = count($this->Reacts);
        $properties['reacts'] = $this->getReactsArray($game);
    }

    public function anyReactsAvailable(): bool
    {
        foreach ($this->Reacts as $react) {
            if ($react instanceof CardReact && $react->isAvailable()) {
                return true;
            }
        }

        return false;
    }

    public function getReactById(string $id): ?React
    {
        foreach ($this->Reacts as $react) {
            if ($react instanceof CardReact && $react->Id === $id) {
                return $react;
            }
        }

        return null;
    }

    /**
     * @return list<string>
     */
    public function getReactNames(bool $includeAvailable = false): array
    {
        $names = [];
        foreach ($this->Reacts as $react) {
            if (!$react instanceof CardReact) {
                continue;
            }
            if ($includeAvailable || $react->isAvailable()) {
                $names[] = $react->Name;
            }
        }

        return $names;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getReactsArray(Game $game, bool $mustBeAvailable = false): array
    {
        $array = [];
        foreach ($this->Reacts as $react) {
            if (!$react instanceof CardReact) {
                continue;
            }
            if ($mustBeAvailable && !$react->isAvailable()) {
                continue;
            }
            $array[] = $react->getPropertyArray($game);
        }

        return $array;
    }

    public function updateReactOwnerIds(int $id): void
    {
        foreach ($this->Reacts as $react) {
            if ($react instanceof CardReact) {
                $react->setOwnerId($id);
            }
        }
    }

    public function reactFromCard(Game $game, int $state, string $internalId, string $reactId): void
    {
        $react = $this->getReactById($internalId);
        if ($react instanceof CardReact) {
            $react->performReact($game, $state, $internalId, $reactId);
        }
    }

    /**
     * @param array<string, mixed> $args
     */
    public function updateArgsFromReact(
        Game $game,
        array &$args,
        int $state,
        string $stateName,
        string $internalId
    ): void {
        $react = $this->getReactById($internalId);
        if (!$react instanceof CardReact) {
            return;
        }
        $args['buttons'] = $react->getReactButtonProperties($game);
        $args['descriptionmyturn'] = $react->getReactDescription($game);
        $args += $react->getArgsFromReact($game, $state, $stateName);
    }

    public function addReact(CardReact $react, Game $game, bool $notify = true): void
    {
        $this->Reacts[] = $react;
        $this->IsUpdated = true;

        if ($notify) {
            $game->notifyAllPlayers(
                'reactAdded',
                clienttranslate('${card_inject_code} has gained React: ${react_name}.'),
                [
                    'i18n' => ['react_name'],
                    'card_inject_code' => $this->getInjectCode(),
                    'cardId' => $this->Id,
                    'react' => $react->getPropertyArray($game),
                    'react_name' => $react->Name,
                ]
            );
        }
    }

    public function removeReact(CardReact $react, Game $game, bool $notify = true): void
    {
        $this->Reacts = array_values(
            array_filter($this->Reacts, static fn($r) => !($r instanceof CardReact) || $r->Id !== $react->Id)
        );
        $this->IsUpdated = true;

        if ($notify) {
            $game->notifyAllPlayers(
                'reactRemoved',
                clienttranslate('${card_inject_code} has lost React: ${react_name}.'),
                [
                    'i18n' => ['react_name'],
                    'card_inject_code' => $this->getInjectCode(),
                    'cardId' => $this->Id,
                    'reactId' => $react->Id,
                    'react_name' => $react->Name,
                ]
            );
        }
    }
}
