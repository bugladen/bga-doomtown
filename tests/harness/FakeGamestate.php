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

    /** @var list<int|string> */
    public array $activePlayerList = [];

    public function nextState(?string $transition = null): void
    {
        $this->transitions[] = $transition;
    }

    public function changeActivePlayer(int $playerId): void
    {
        $this->activePlayerChanges[] = $playerId;
    }

    public function setAllPlayersMultiactive(): void
    {
        $this->allMultiactiveCalls++;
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
