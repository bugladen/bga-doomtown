<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Dt2;

use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\dt2\_24156;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\world\events\EventCardBulletTypeChanged;

class _24156_Test extends TestCase
{
    public function name(): string
    {
        return 'DT2 _24156 Pearl-Handled Revolver';
    }

    public function tests(): array
    {
        return [
            'metadata & printed combat stats' => fn() => $this->testMetadataAndPrintedStats(),
            'draw dude becomes stud in property array and shootout with +0 bullets' => fn() => $this->testDrawDudeBecomesStudWithZeroBulletBonus(),
            'non-stud goods (empty and Bonus) do not turn draw dude into stud' => fn() => $this->testNonStudGoodsDoNotTurnDrawDudeIntoStud(),
            'stud dude stays stud with +0 bullets' => fn() => $this->testStudDudeStaysStudWithZeroBulletBonus(),
            'detach and trade update property array and effective bullet type' => fn() => $this->testDetachAndTradeUpdateEffectiveBulletType(),
            'all-draw round override supersedes shootout type without changing board props' => fn() => $this->testAllDrawRoundOverridesRevolver(),
            'EventCardBulletTypeChanged fires on Draw <-> Stud transitions only' => fn() => $this->testBulletTypeChangedEventFiresOnTransitions(),
        ];
    }

    private function makeGame(): FrameworkActionsGame
    {
        $game = new FrameworkActionsGame();
        $game->seedPlayers([
            1 => ['player_name' => 'Player1', 'player_color' => 'aa0000'],
            2 => ['player_name' => 'Player2', 'player_color' => '0000aa'],
        ]);
        $game->activePlayerId = 1;
        $game->globals->set(Game::DEALER, 1);
        $game->globals->set(Game::PHASE, Game::PHASE_HIGH_NOON);

        return $game;
    }

    private function attachRevolver(FrameworkActionsGame $game, Dude $host): _24156
    {
        /** @var _24156 $revolver */
        $revolver = $game->createCardInLocation('24156', 'Dude-' . $host->Id, $host->ControllerId, $host->ControllerId);
        $game->refreshDudeAttachmentBonuses($host, $revolver->Id);

        return $revolver;
    }

    private function testMetadataAndPrintedStats(): void
    {
        $game = $this->makeGame();
        $revolver = new _24156();

        Assert::same('24156', $revolver->Code, 'Code');
        Assert::same('Pearl-Handled Revolver', $revolver->Title, 'Title');
        Assert::same(1, $revolver->Cost, 'Cost');
        Assert::same('Hearts', $revolver->Suit, 'Suit');
        Assert::same(5, $revolver->Rank, 'Rank');
        Assert::same('Hearts5', $revolver->Value, 'Value');
        Assert::same(0, $revolver->Bullets, 'Bullets');
        Assert::same(null, $revolver->Influence, 'Influence');
        Assert::same(null, $revolver->Control, 'Control');
        Assert::same('Stud', $revolver->Shooter, 'Shooter');
        Assert::true($revolver->hasKeyword('Weapon'), 'Weapon keyword');
        Assert::true($revolver->canBeTraded(), 'Can be traded');

        $props = $revolver->getPropertyArray($game);
        Assert::same(0, $props['bullets'], 'Property array bullets');
        Assert::same('Stud', $props['shooter'], 'Property array shooter');
    }

    private function testDrawDudeBecomesStudWithZeroBulletBonus(): void
    {
        $game = $this->makeGame();
        /** @var Dude $dude */
        $dude = $game->createCardInLocation('24078', Game::LOCATION_TOWN_SQUARE, 1, 1);
        $dude->Shooter = 'Draw';
        $dude->Bullets = 1;
        $dude->ModifiedBullets = 1;
        $game->updateCardObjectInDb($dude);

        Assert::same('Draw', $dude->getPropertyArray($game)['shooter'], 'Board prop starts as Draw');
        Assert::same('Draw', $game->getEffectiveBulletType($dude), 'Shootout type starts as Draw');

        $this->attachRevolver($game, $dude);
        /** @var Dude $fresh */
        $fresh = $game->getCardObjectFromDb($dude->Id);

        Assert::same('Stud', $fresh->getPropertyArray($game)['shooter'], 'Board prop becomes Stud with revolver');
        Assert::same('Stud', $game->getEffectiveBulletType($fresh), 'Shootout type becomes Stud with revolver');
        Assert::same(1, (int) $fresh->ModifiedBullets, 'Bullets unchanged (+0)');
    }

    private function testNonStudGoodsDoNotTurnDrawDudeIntoStud(): void
    {
        $game = $this->makeGame();
        /** @var Dude $dude */
        $dude = $game->createCardInLocation('24078', Game::LOCATION_TOWN_SQUARE, 1, 1);
        $dude->Shooter = 'Draw';
        $dude->Bullets = 1;
        $dude->ModifiedBullets = 1;
        $game->updateCardObjectInDb($dude);

        // Mustang (_24155, Shooter = '') and Shotgun (_24151, Shooter = 'Bonus')
        $mustang = $game->createCardInLocation('24155', 'Dude-' . $dude->Id, 1, 1);
        $shotgun = $game->createCardInLocation('24151', 'Dude-' . $dude->Id, 1, 1);
        $game->refreshDudeAttachmentBonuses($dude, $mustang->Id);
        $game->refreshDudeAttachmentBonuses($dude, $shotgun->Id);

        /** @var Dude $fresh */
        $fresh = $game->getCardObjectFromDb($dude->Id);
        Assert::same('Draw', $fresh->getPropertyArray($game)['shooter'], 'Board prop stays Draw with Horse + Bonus weapon');
        Assert::same('Draw', $game->getEffectiveBulletType($fresh), 'Shootout type stays Draw with Horse + Bonus weapon');
    }

    private function testStudDudeStaysStudWithZeroBulletBonus(): void
    {
        $game = $this->makeGame();
        /** @var Dude $dude */
        $dude = $game->createCardInLocation('24078', Game::LOCATION_TOWN_SQUARE, 1, 1);
        $dude->Shooter = 'Stud';
        $dude->Bullets = 2;
        $dude->ModifiedBullets = 2;
        $game->updateCardObjectInDb($dude);

        $this->attachRevolver($game, $dude);
        /** @var Dude $fresh */
        $fresh = $game->getCardObjectFromDb($dude->Id);

        Assert::same('Stud', $fresh->getPropertyArray($game)['shooter'], 'Board prop remains Stud');
        Assert::same('Stud', $game->getEffectiveBulletType($fresh), 'Shootout type remains Stud');
        Assert::same(2, (int) $fresh->ModifiedBullets, 'Bullets unchanged (+0)');
    }

    private function testDetachAndTradeUpdateEffectiveBulletType(): void
    {
        $game = $this->makeGame();
        /** @var Dude $first */
        $first = $game->createCardInLocation('24078', Game::LOCATION_TOWN_SQUARE, 1, 1);
        $first->Shooter = 'Draw';
        $first->Bullets = 1;
        $first->ModifiedBullets = 1;
        $game->updateCardObjectInDb($first);

        /** @var Dude $second */
        $second = $game->createCardInLocation('24078', Game::LOCATION_TOWN_SQUARE, 1, 1);
        $second->Shooter = 'Draw';
        $second->Bullets = 2;
        $second->ModifiedBullets = 2;
        $game->updateCardObjectInDb($second);

        $revolver = $this->attachRevolver($game, $first);
        Assert::same('Stud', $first->getPropertyArray($game)['shooter'], 'First host board prop becomes Stud');
        Assert::same('Stud', $game->getEffectiveBulletType($first), 'First host becomes Stud');
        Assert::same('Draw', $second->getPropertyArray($game)['shooter'], 'Second dude board prop stays Draw');
        Assert::same('Draw', $game->getEffectiveBulletType($second), 'Second dude stays Draw');

        // Trade to second dude
        $game->moveCard($revolver->Id, 'Dude-' . $second->Id);
        $game->refreshDudeAttachmentBonuses($first, $revolver->Id);
        $game->refreshDudeAttachmentBonuses($second, $revolver->Id);

        Assert::same('Draw', $first->getPropertyArray($game)['shooter'], 'First host board prop reverts to Draw after trade');
        Assert::same('Draw', $game->getEffectiveBulletType($first), 'First host reverts to Draw after trade');
        Assert::same('Stud', $second->getPropertyArray($game)['shooter'], 'Second host board prop becomes Stud after trade');
        Assert::same('Stud', $game->getEffectiveBulletType($second), 'Second host becomes Stud after trade');

        // Discard from play reverts second dude back to Draw
        $game->moveCard($revolver->Id, 'Discard-1');
        $game->refreshDudeAttachmentBonuses($second, $revolver->Id);

        Assert::same('Draw', $second->getPropertyArray($game)['shooter'], 'Second host board prop reverts to Draw after discard');
        Assert::same('Draw', $game->getEffectiveBulletType($second), 'Second host reverts to Draw after discard');
    }

    private function testAllDrawRoundOverridesRevolver(): void
    {
        $game = $this->makeGame();
        /** @var Dude $dude */
        $dude = $game->createCardInLocation('24078', Game::LOCATION_TOWN_SQUARE, 1, 1);
        $dude->Shooter = 'Draw';
        $dude->Bullets = 1;
        $dude->ModifiedBullets = 1;
        $game->updateCardObjectInDb($dude);

        $this->attachRevolver($game, $dude);
        Assert::same('Stud', $dude->getPropertyArray($game)['shooter'], 'Board prop is Stud with revolver');
        Assert::same('Stud', $game->getEffectiveBulletType($dude), 'Host is Stud with revolver');

        $game->globals->set(Game::SHOOTOUT_ACTIVE, 1);
        $game->globals->set(Game::SHOOTOUT_LEADER_POSSE, json_encode([$dude->Id]));
        $game->globals->set(Game::SHOOTOUT_ALL_DRAW_ROUND, 1);
        Assert::same('Draw', $game->getEffectiveBulletType($dude), 'All-draw round overrides revolver in shootout');
        Assert::same('Draw', $dude->getPropertyArray($game)['shooter'], 'Board prop follows current Draw during all-draw round');
    }

    private function drainBulletTypeEvents(FrameworkActionsGame $game): array
    {
        $events = [];
        foreach ($game->eventRows as $row) {
            $event = @unserialize((string) ($row['event_serialized'] ?? ''));
            if ($event instanceof EventCardBulletTypeChanged) {
                $events[] = $event;
            }
        }
        $game->eventRows = [];

        return $events;
    }

    private function testBulletTypeChangedEventFiresOnTransitions(): void
    {
        $game = $this->makeGame();
        /** @var Dude $dude */
        $dude = $game->createCardInLocation('24078', Game::LOCATION_TOWN_SQUARE, 1, 1);
        $dude->Shooter = 'Draw';
        $dude->ModifiedShooter = 'Draw';
        $game->updateCardObjectInDb($dude);

        $revolver = $this->attachRevolver($game, $dude);
        $events = $this->drainBulletTypeEvents($game);
        Assert::same(1, count($events), 'One EventCardBulletTypeChanged queued on Draw -> Stud');
        Assert::same($dude->Id, $events[0]->cardId, 'Event cardId');
        Assert::same('Draw', $events[0]->previousBulletType, 'Event previousBulletType');
        Assert::same('Stud', $events[0]->bulletType, 'Event bulletType');
        Assert::same($revolver->Id, $events[0]->sourceId, 'Event sourceId');

        // Re-refreshing with no change does not queue another event
        $game->refreshDudeAttachmentBonuses($dude, $revolver->Id);
        $events = $this->drainBulletTypeEvents($game);
        Assert::same(0, count($events), 'No event when bullet type is unchanged');

        // Detaching queues Stud -> Draw
        $game->moveCard($revolver->Id, 'Discard-1');
        $game->refreshDudeAttachmentBonuses($dude, $revolver->Id);
        $events = $this->drainBulletTypeEvents($game);
        Assert::same(1, count($events), 'One EventCardBulletTypeChanged queued on Stud -> Draw');
        Assert::same('Stud', $events[0]->previousBulletType, 'Event previousBulletType on detach');
        Assert::same('Draw', $events[0]->bulletType, 'Event bulletType on detach');
    }
}
