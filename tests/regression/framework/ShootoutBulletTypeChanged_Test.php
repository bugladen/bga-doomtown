<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Framework;

use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\world\events\EventCardBulletTypeChanged;

/**
 * Shootout-only Stud / Draw overrides raise EventCardBulletTypeChanged
 * with shootoutOnly true, and only when effective type actually flips.
 */
class ShootoutBulletTypeChanged_Test extends TestCase
{
    public function name(): string
    {
        return 'Shootout bullet type events';
    }

    public function tests(): array
    {
        return [
            'Stud-until-end Draw dude raises shootoutOnly Draw to Stud' => fn() => $this->testMarkStudRaisesEvent(),
            'Stud-until-end already Stud dude raises no type event' => fn() => $this->testMarkAlreadyStudNoEvent(),
            'unmark restores Draw and raises Stud to Draw' => fn() => $this->testUnmarkRaisesEvent(),
            'clear at shootout end restores printed type' => fn() => $this->testClearShootoutStateRaisesRestore(),
            'all-Draw round flips Stud dudes and restores next round' => fn() => $this->testAllDrawRoundEvents(),
            'marking Stud during all-Draw does not raise a type event' => fn() => $this->testMarkDuringAllDrawNoEvent(),
            'Draw-until-end Stud dude raises shootoutOnly Stud to Draw' => fn() => $this->testMarkDrawRaisesEvent(),
            'later Stud-until-end beats Draw-until-end' => fn() => $this->testLaterStudBeatsDraw(),
            'Draw-until-end clear at shootout end restores printed type' => fn() => $this->testClearDrawUntilShootoutEndRestores(),
        ];
    }

    private function game(): FrameworkActionsGame
    {
        $game = new FrameworkActionsGame();
        $game->seedPlayers([
            1 => ['player_name' => 'Alice', 'player_color' => 'aa0000'],
            2 => ['player_name' => 'Bob', 'player_color' => '0000aa'],
        ]);
        $game->globals->set(Game::DEALER, 1);
        $game->globals->set(Game::PHASE, Game::PHASE_HIGH_NOON);
        $game->globals->set(Game::SHOOTOUT_ACTIVE, 1);
        $game->globals->set(Game::SHOOTOUT_ALL_DRAW_ROUND, 0);
        $game->globals->set(Game::SHOOTOUT_STUD_UNTIL_END, '[]');
        $game->globals->set(Game::SHOOTOUT_DRAW_UNTIL_END, '[]');
        $game->globals->set(Game::SHOOTOUT_LEADER_POSSE, '[]');
        $game->globals->set(Game::SHOOTOUT_MARK_POSSE, '[]');
        $game->eventHistory = [];
        $game->eventRows = [];

        return $game;
    }

    private function putDude(FrameworkActionsGame $game, string $code, int $playerId): Dude
    {
        $dude = $game->createCardInLocation($code, Game::LOCATION_TOWN_SQUARE, $playerId, $playerId);
        Assert::instanceOf(Dude::class, $dude, 'dude');
        $game->world->addCardToWorld($dude);

        return $dude;
    }

    /**
     * @return list<EventCardBulletTypeChanged>
     */
    private function typeEvents(FrameworkActionsGame $game): array
    {
        $events = [];
        foreach ($game->eventHistory as $serialized) {
            $event = @unserialize($serialized);
            if ($event instanceof EventCardBulletTypeChanged) {
                $events[] = $event;
            }
        }

        return $events;
    }

    public function testMarkStudRaisesEvent(): void
    {
        $game = $this->game();
        $dude = $this->putDude($game, '24078', 1);
        Assert::same('Draw', $game->getEffectiveBulletType($dude), 'printed Draw');

        $game->markDudeStudUntilShootoutEnd($dude->Id, $dude->Id);

        $events = $this->typeEvents($game);
        Assert::count(1, $events, 'one type event');
        Assert::same($dude->Id, $events[0]->cardId, 'card');
        Assert::same('Draw', $events[0]->previousBulletType, 'previous');
        Assert::same('Stud', $events[0]->bulletType, 'new');
        Assert::true($events[0]->shootoutOnly, 'shootout only');
        Assert::same($dude->Id, $events[0]->sourceId, 'source');
        Assert::same('Draw', $game->getDudeAttachmentBulletType($dude), 'attachment type stays Draw');
        Assert::same('Stud', $dude->getPropertyArray($game)['shooter'], 'board seat shows current Stud');
        $typeNotifs = $game->notifsOfType('dudeBulletTypeChanged');
        Assert::count(1, $typeNotifs, 'board type notify');
        Assert::same([], $game->eventRows, 'drained for handleEvent');
    }

    public function testMarkAlreadyStudNoEvent(): void
    {
        $game = $this->game();
        $dude = $this->putDude($game, '24077', 1);
        Assert::same('Stud', $game->getEffectiveBulletType($dude), 'printed Stud');

        $game->markDudeStudUntilShootoutEnd($dude->Id, $dude->Id);

        Assert::same([], $this->typeEvents($game), 'no type event when already Stud');
        Assert::true($game->isDudeStudUntilShootoutEnd($dude->Id), 'flag still set');
    }

    public function testUnmarkRaisesEvent(): void
    {
        $game = $this->game();
        $dude = $this->putDude($game, '24078', 1);
        $game->markDudeStudUntilShootoutEnd($dude->Id, $dude->Id);
        $game->eventHistory = [];

        $game->unmarkDudeStudUntilShootoutEnd($dude->Id, $dude->Id);

        $events = $this->typeEvents($game);
        Assert::count(1, $events, 'restore event');
        Assert::same('Stud', $events[0]->previousBulletType, 'previous');
        Assert::same('Draw', $events[0]->bulletType, 'new');
        Assert::true($events[0]->shootoutOnly, 'shootout only');
    }

    public function testClearShootoutStateRaisesRestore(): void
    {
        $game = $this->game();
        $dude = $this->putDude($game, '24078', 1);
        $game->markDudeStudUntilShootoutEnd($dude->Id, $dude->Id);
        $game->eventHistory = [];

        $game->clearShootoutState();

        $events = $this->typeEvents($game);
        Assert::count(1, $events, 'shootout end restore');
        Assert::same('Stud', $events[0]->previousBulletType, 'previous');
        Assert::same('Draw', $events[0]->bulletType, 'printed Draw');
        Assert::true($events[0]->shootoutOnly, 'shootout only');
        Assert::false($game->isDudeStudUntilShootoutEnd($dude->Id), 'flag cleared');
    }

    public function testAllDrawRoundEvents(): void
    {
        $game = $this->game();
        $stud = $this->putDude($game, '24077', 1);
        $draw = $this->putDude($game, '24078', 2);
        $game->globals->set(Game::SHOOTOUT_LEADER_POSSE, json_encode([$stud->Id]));
        $game->globals->set(Game::SHOOTOUT_MARK_POSSE, json_encode([$draw->Id]));
        Assert::same('Stud', $game->getEffectiveBulletType($stud), 'Bass Stud');
        Assert::same('Draw', $game->getEffectiveBulletType($draw), 'Allie Draw');

        $game->setShootoutAllDrawRound(true, $stud->Id);
        Assert::same('Draw', $stud->getPropertyArray($game)['shooter'], 'board follows all-Draw');

        $events = $this->typeEvents($game);
        Assert::count(1, $events, 'only the Stud dude flips');
        Assert::same($stud->Id, $events[0]->cardId, 'stud dude');
        Assert::same('Stud', $events[0]->previousBulletType, 'previous');
        Assert::same('Draw', $events[0]->bulletType, 'all-draw');
        Assert::true($events[0]->shootoutOnly, 'shootout only');
        Assert::same('Stud', $game->getDudeAttachmentBulletType($stud), 'attachment type stays Stud');

        $game->eventHistory = [];
        $game->setShootoutAllDrawRound(false);

        $restore = $this->typeEvents($game);
        Assert::count(1, $restore, 'Stud dude restores');
        Assert::same($stud->Id, $restore[0]->cardId, 'stud dude restore');
        Assert::same('Draw', $restore[0]->previousBulletType, 'was Draw');
        Assert::same('Stud', $restore[0]->bulletType, 'back to Stud');
        Assert::true($restore[0]->shootoutOnly, 'shootout only');
        Assert::same('Stud', $stud->getPropertyArray($game)['shooter'], 'board restores Stud');
    }

    public function testMarkDuringAllDrawNoEvent(): void
    {
        $game = $this->game();
        $dude = $this->putDude($game, '24078', 1);
        $game->globals->set(Game::SHOOTOUT_LEADER_POSSE, json_encode([$dude->Id]));
        $game->setShootoutAllDrawRound(true, $dude->Id);
        $game->eventHistory = [];

        $game->markDudeStudUntilShootoutEnd($dude->Id, $dude->Id);

        Assert::same('Draw', $game->getEffectiveBulletType($dude), 'all-Draw still wins');
        Assert::same([], $this->typeEvents($game), 'effective type did not change');
        Assert::true($game->isDudeStudUntilShootoutEnd($dude->Id), 'flag set for after the round');
    }

    public function testMarkDrawRaisesEvent(): void
    {
        $game = $this->game();
        $dude = $this->putDude($game, '24077', 1);
        Assert::same('Stud', $game->getEffectiveBulletType($dude), 'printed Stud');

        $game->markDudeDrawUntilShootoutEnd($dude->Id, $dude->Id);

        $events = $this->typeEvents($game);
        Assert::count(1, $events, 'one type event');
        Assert::same($dude->Id, $events[0]->cardId, 'card');
        Assert::same('Stud', $events[0]->previousBulletType, 'previous');
        Assert::same('Draw', $events[0]->bulletType, 'new');
        Assert::true($events[0]->shootoutOnly, 'shootout only');
        Assert::same('Stud', $game->getDudeAttachmentBulletType($dude), 'attachment type stays Stud');
        Assert::same('Draw', $dude->getPropertyArray($game)['shooter'], 'board seat shows current Draw');
    }

    public function testLaterStudBeatsDraw(): void
    {
        $game = $this->game();
        $dude = $this->putDude($game, '24077', 1);
        $game->markDudeDrawUntilShootoutEnd($dude->Id, $dude->Id);
        $game->eventHistory = [];

        $game->markDudeStudUntilShootoutEnd($dude->Id, $dude->Id);

        Assert::false($game->isDudeDrawUntilShootoutEnd($dude->Id), 'Draw flag dropped');
        Assert::true($game->isDudeStudUntilShootoutEnd($dude->Id), 'Stud flag set');
        Assert::same('Stud', $game->getEffectiveBulletType($dude), 'later Stud wins');
        $events = $this->typeEvents($game);
        Assert::count(1, $events, 'Draw to Stud event');
        Assert::same('Draw', $events[0]->previousBulletType, 'previous');
        Assert::same('Stud', $events[0]->bulletType, 'new');
    }

    public function testClearDrawUntilShootoutEndRestores(): void
    {
        $game = $this->game();
        $dude = $this->putDude($game, '24077', 1);
        $game->markDudeDrawUntilShootoutEnd($dude->Id, $dude->Id);
        $game->eventHistory = [];

        $game->clearShootoutState();

        $events = $this->typeEvents($game);
        Assert::count(1, $events, 'shootout end restore');
        Assert::same('Draw', $events[0]->previousBulletType, 'previous');
        Assert::same('Stud', $events[0]->bulletType, 'printed Stud');
        Assert::false($game->isDudeDrawUntilShootoutEnd($dude->Id), 'flag cleared');
    }
}
