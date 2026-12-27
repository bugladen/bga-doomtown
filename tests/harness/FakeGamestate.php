<?php

namespace Bga\Games\doomtown\Tests\Harness;

class FakeGamestate
{
    /** @var list<string|null> */
    public array $transitions = [];

    /** @var list<int> */
    public array $activePlayerChanges = [];

    /** @var list<array{playerId:int,transition:string}> */
    public array $nonMultiactive = [];

    public int $allMultiactiveCalls = 0;

    /** @var list<array{players:list<int|string>,nextState:string,bClear:bool}> */
    public array $playersMultiactiveCalls = [];

    /** @var list<int|string> */
    public array $activePlayerList = [];

    /** @var object|null FakeGame host so changeActivePlayer updates activePlayerId. */
    public ?object $game = null;

    public ?int $currentMainStateId = null;

    public function getCurrentMainStateId(): ?int
    {
        return $this->currentMainStateId;
    }

    public function nextState(?string $transition = null): void
    {
        $this->transitions[] = $transition;
    }

    /** @var list<int> */
    public array $jumpedStates = [];

    public function jumpToState(int|string $next_state): void
    {
        $this->jumpedStates[] = (int) $next_state;
        $this->currentMainStateId = (int) $next_state;
    }

    public function changeActivePlayer(int $playerId): void
    {
        $this->activePlayerChanges[] = $playerId;
        if ($this->game !== null) {
            $this->game->activePlayerId = $playerId;
            $this->game->currentPlayerId = $playerId;
        }
    }

    public function setAllPlayersMultiactive(): void
    {
        $this->allMultiactiveCalls++;
    }

    /**
     * @param list<int|string> $players
     */
    public function setPlayersMultiactive(array $players, string $nextState, bool $bClear = false): void
    {
        $this->playersMultiactiveCalls[] = [
            'players' => array_values($players),
            'nextState' => $nextState,
            'bClear' => $bClear,
        ];
        $this->activePlayerList = array_values($players);
    }

    public function getActivePlayerList(): array
    {
        return $this->activePlayerList;
    }

    public function setPlayerNonMultiactive(int $playerId, string $nextState): bool
    {
        $this->nonMultiactive[] = ['playerId' => $playerId, 'transition' => $nextState];
        return true;
    }
}
