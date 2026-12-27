<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Dt2;

use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States\dt2\State_highNoon24105;
use Bga\Games\doomtown\States\dt2\State_highNoon24105Mode;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\dt2\_24105;
use Bga\Games\doomtown\cards\dt2\_24110;
use Bga\Games\doomtown\cards\dt2\_24179;
use Bga\Games\doomtown\world\events\EventCardInfluenceReducing;

/**
 * Fancy New Hat (_24179) — Attire +1 influence; other players' abilities
 * cannot reduce the host's influence. Traits and own abilities still can.
 */
class _24179_Test extends TestCase
{
    public function name(): string
    {
        return 'DT2 _24179 Fancy New Hat';
    }

    public function tests(): array
    {
        return [
            'metadata & printed combat stats' => fn() => $this->testMetadataAndPrintedStats(),
            'attach grants +1 influence' => fn() => $this->testAttachGrantsInfluence(),
            'eventCheck vetoes other players ability reduction when attached' => fn() => $this->testEventCheckVetoesOpposingAbility(),
            'eventCheck allows own ability reduction' => fn() => $this->testEventCheckAllowsOwnAbility(),
            'hand copy does not veto' => fn() => $this->testHandCopyDoesNotVeto(),
            'opposing Mayor\'s Office -1 is rejected before boot' => fn() => $this->testOpposingMayorsOfficeMinusRejected(),
            'fresh World still rejects opposing Mayor\'s Office -1' => fn() => $this->testFreshWorldOpposingMayorsOfficeMinusRejected(),
            'own Mayor\'s Office -1 still applies' => fn() => $this->testOwnMayorsOfficeMinusApplies(),
            'opposing Mayor\'s Office +1 still applies' => fn() => $this->testOpposingMayorsOfficePlusApplies(),
            'Hustings trait still reduces influence' => fn() => $this->testHustingsTraitStillApplies(),
            'hat does not restore a pre-existing reduction' => fn() => $this->testNotRetroactive(),
            'Nightfall still expires opposing +1 influence' => fn() => $this->testNightfallExpiresTemporaryPlus(),
            'buildWorld loads the attached hat so a fresh request can veto' => fn() => $this->testBuildWorldLoadsAttachedHat(),
        ];
    }

    private function makeGame(): FrameworkActionsGame
    {
        $game = new FrameworkActionsGame();
        $game->seedPlayers([
            1 => ['player_name' => 'Alice', 'player_color' => 'aa0000'],
            2 => ['player_name' => 'Bob', 'player_color' => '0000aa'],
        ]);
        $game->globals->set(Game::DEALER, 1);
        $game->globals->set(Game::PHASE, Game::PHASE_HIGH_NOON);
        $game->globals->set(Game::PASS_COUNT, 0);
        $game->activePlayerId = 1;
        $game->currentPlayerId = 1;
        $game->gamestate->transitions = [];
        $game->notify->messages = [];
        $game->eventRows = [];
        $game->players[1]['player_stash'] = 5;
        $game->players[2]['player_stash'] = 5;

        $game->createCardInLocation('24012', $game->getPlayerHomeName(1), 1, 1);
        $game->createCardInLocation('24009', $game->getPlayerHomeName(2), 2, 2);

        return $game;
    }

    private function putDude(FrameworkActionsGame $game, int $playerId, string $location, string $code = '24081'): Dude
    {
        $dude = $game->createCardInLocation($code, $location, $playerId, $playerId);
        Assert::instanceOf(Dude::class, $dude, 'dude');
        $dude->Booted = false;
        $game->updateCardObjectInDb($dude);
        $game->world->addCardToWorld($dude);

        return $dude;
    }

    private function attachHat(FrameworkActionsGame $game, Dude $host): _24179
    {
        /** @var _24179 $hat */
        $hat = $game->createCardInLocation(
            '24179',
            $game->getDudeAttachmentLocationName($host->Id),
            (int) $host->ControllerId,
            (int) $host->ControllerId
        );
        $game->refreshDudeAttachmentBonuses($host, $hat->Id);

        return $hat;
    }

    private function putMayorsOffice(FrameworkActionsGame $game, int $playerId): _24105
    {
        $street = $game->getPlayerStreetLeftName($playerId);
        $card = $game->createCardInLocation('24105', $street, $playerId, $playerId);
        Assert::true($card instanceof _24105, 'Mayor\'s Office');
        $game->cards->moveCard($card->Id, $street, 1);
        $card->Location = $street;
        $game->updateCardObjectInDb($card);

        return $card;
    }

    private function resolveMayorsOffice(FrameworkActionsGame $game, Dude $target, string $mode): void
    {
        $state1 = new State_highNoon24105($game);
        $state1->actSelectActinDude($target->Id);
        $state2 = new State_highNoon24105Mode($game);
        if ($mode === 'minus') {
            $state2->actMinusInfluence24105();
        } else {
            $state2->actPlusInfluence24105();
        }
    }

    private function testMetadataAndPrintedStats(): void
    {
        $game = $this->makeGame();
        $hat = new _24179();

        Assert::same('24179', $hat->Code, 'Code');
        Assert::same('Fancy New Hat', $hat->Title, 'Title');
        Assert::same(1, $hat->Cost, 'Cost');
        Assert::same('Hearts', $hat->Suit, 'Suit');
        Assert::same(13, $hat->Rank, 'Rank');
        Assert::same('Hearts13', $hat->Value, 'Value');
        Assert::same(null, $hat->Bullets, 'Bullets');
        Assert::same(1, $hat->Influence, 'Influence');
        Assert::same(null, $hat->Control, 'Control');
        Assert::same('', $hat->Shooter, 'Shooter');
        Assert::true($hat->hasKeyword('Attire'), 'Attire keyword');
        Assert::true($hat->canBeTraded(), 'Can be traded');

        $props = $hat->getPropertyArray($game);
        Assert::same(1, $props['influence'], 'Property array influence');
    }

    private function testAttachGrantsInfluence(): void
    {
        $game = $this->makeGame();
        $dude = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE);
        $printed = (int) $dude->Influence;
        $this->attachHat($game, $dude);

        $fresh = $game->getCardObjectFromDb($dude->Id);
        Assert::same($printed + 1, (int) $fresh->ModifiedInfluence, 'hat +1 influence');
    }

    private function testEventCheckVetoesOpposingAbility(): void
    {
        $game = $this->makeGame();
        $dude = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE);
        $this->attachHat($game, $dude);
        $deed = $this->putMayorsOffice($game, 1);

        Assert::throws(
            function () use ($game, $dude, $deed) {
                $game->eventCheckAbilityInfluenceReduction($dude, $deed->Id, 1);
            },
            'cannot be reduced',
            'opposing ability reduction vetoed'
        );
    }

    private function testEventCheckAllowsOwnAbility(): void
    {
        $game = $this->makeGame();
        $dude = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE);
        $this->attachHat($game, $dude);
        $deed = $this->putMayorsOffice($game, 1);

        $game->eventCheckAbilityInfluenceReduction($dude, $deed->Id, 1);
        $game->addTurnInfluenceToDude($dude, -1, $deed->Id);

        $fresh = $game->getCardObjectFromDb($dude->Id);
        Assert::same(-1, (int) $fresh->TurnInfluence, 'own ability still reduces');
    }

    private function testHandCopyDoesNotVeto(): void
    {
        $game = $this->makeGame();
        $dude = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE);
        $game->createCardInLocation('24179', $game->getPlayerHandName(2), 2, 2);
        $deed = $this->putMayorsOffice($game, 1);

        $game->eventCheckAbilityInfluenceReduction($dude, $deed->Id, 1);
        $game->addTurnInfluenceToDude($dude, -1, $deed->Id);

        $fresh = $game->getCardObjectFromDb($dude->Id);
        Assert::same(-1, (int) $fresh->TurnInfluence, 'hand hat does not protect');
    }

    private function testOpposingMayorsOfficeMinusRejected(): void
    {
        $game = $this->makeGame();
        $deed = $this->putMayorsOffice($game, 1);
        $seat = $game->getDeedLocationName($deed->Id);
        $dude = $this->putDude($game, 2, $seat);
        $this->attachHat($game, $dude);
        $before = (int) $game->getCardObjectFromDb($dude->Id)->ModifiedInfluence;

        Assert::throws(
            function () use ($game, $dude) {
                $this->resolveMayorsOffice($game, $dude, 'minus');
            },
            'cannot be reduced',
            'Mayor\'s Office -1 rejected'
        );

        $reloadedDeed = $game->getCardObjectFromDb($deed->Id);
        Assert::true($reloadedDeed instanceof _24105, 'reloaded deed');
        Assert::false($reloadedDeed->Booted, 'deed stays unbooted');
        Assert::false($reloadedDeed->getActions()[0]->Used, 'ability stays unused');

        $fresh = $game->getCardObjectFromDb($dude->Id);
        Assert::same(0, (int) $fresh->TurnInfluence, 'TurnInfluence unchanged');
        Assert::same($before, (int) $fresh->ModifiedInfluence, 'ModifiedInfluence unchanged');
    }

    private function testFreshWorldOpposingMayorsOfficeMinusRejected(): void
    {
        $game = $this->makeGame();
        $deed = $this->putMayorsOffice($game, 1);
        $seat = $game->getDeedLocationName($deed->Id);
        $dude = $this->putDude($game, 2, $seat);
        $this->attachHat($game, $dude);
        $before = (int) $game->getCardObjectFromDb($dude->Id)->ModifiedInfluence;

        // WHY: BGA rebuilds World on the Mayor's Office click. The earlier minus
        // test kept the hat in RAM from attach, which hid a missing Dude-{id} load.
        $game->world = new \Bga\Games\doomtown\world\World($game);

        Assert::throws(
            function () use ($game, $dude) {
                $this->resolveMayorsOffice($game, $dude, 'minus');
            },
            'cannot be reduced',
            'fresh World Mayor\'s Office -1 rejected'
        );

        $reloadedDeed = $game->getCardObjectFromDb($deed->Id);
        Assert::true($reloadedDeed instanceof _24105, 'reloaded deed');
        Assert::false($reloadedDeed->Booted, 'deed stays unbooted');
        Assert::false($reloadedDeed->getActions()[0]->Used, 'ability stays unused');

        $fresh = $game->getCardObjectFromDb($dude->Id);
        Assert::same(0, (int) $fresh->TurnInfluence, 'TurnInfluence unchanged');
        Assert::same($before, (int) $fresh->ModifiedInfluence, 'ModifiedInfluence unchanged');
    }

    private function testOwnMayorsOfficeMinusApplies(): void
    {
        $game = $this->makeGame();
        $deed = $this->putMayorsOffice($game, 1);
        $seat = $game->getDeedLocationName($deed->Id);
        $dude = $this->putDude($game, 1, $seat);
        $this->attachHat($game, $dude);
        $before = (int) $game->getCardObjectFromDb($dude->Id)->ModifiedInfluence;

        $this->resolveMayorsOffice($game, $dude, 'minus');

        $fresh = $game->getCardObjectFromDb($dude->Id);
        Assert::same(-1, (int) $fresh->TurnInfluence, 'own -1 applied');
        Assert::same($before - 1, (int) $fresh->ModifiedInfluence, 'ModifiedInfluence -1');
        $reloadedDeed = $game->getCardObjectFromDb($deed->Id);
        Assert::true($reloadedDeed instanceof _24105 && $reloadedDeed->Booted, 'own ability still boots');
    }

    private function testOpposingMayorsOfficePlusApplies(): void
    {
        $game = $this->makeGame();
        $deed = $this->putMayorsOffice($game, 1);
        $seat = $game->getDeedLocationName($deed->Id);
        $dude = $this->putDude($game, 2, $seat);
        $this->attachHat($game, $dude);
        $before = (int) $game->getCardObjectFromDb($dude->Id)->ModifiedInfluence;

        $this->resolveMayorsOffice($game, $dude, 'plus');

        $fresh = $game->getCardObjectFromDb($dude->Id);
        Assert::same(1, (int) $fresh->TurnInfluence, 'opposing +1 applied');
        Assert::same($before + 1, (int) $fresh->ModifiedInfluence, 'ModifiedInfluence +1');
    }

    private function testHustingsTraitStillApplies(): void
    {
        $game = $this->makeGame();
        $dude = $this->putDude($game, 2, $game->getPlayerHomeName(2));
        $this->attachHat($game, $dude);
        $withHat = (int) $game->getCardObjectFromDb($dude->Id)->ModifiedInfluence;

        $street = $game->getPlayerStreetLeftName(1);
        $hustings = $game->createCardInLocation('24110', $street, 1, 1);
        Assert::instanceOf(_24110::class, $hustings, 'hustings');
        $game->refreshAllInPlayDudeAttachmentBonuses($hustings->Id);

        $fresh = $game->getCardObjectFromDb($dude->Id);
        Assert::same($withHat - 1, (int) $fresh->ModifiedInfluence, 'Hustings trait still -1');
        Assert::same(-1, (int) $fresh->AppliedDeedInfluenceBonus, 'deed bonus applied');
    }

    private function testNotRetroactive(): void
    {
        $game = $this->makeGame();
        $deed = $this->putMayorsOffice($game, 1);
        $seat = $game->getDeedLocationName($deed->Id);
        $dude = $this->putDude($game, 2, $seat);
        $printed = (int) $dude->Influence;

        $this->resolveMayorsOffice($game, $dude, 'minus');
        $reduced = $game->getCardObjectFromDb($dude->Id);
        Assert::same($printed - 1, (int) $reduced->ModifiedInfluence, 'reduced before hat');

        $this->attachHat($game, $reduced);
        $fresh = $game->getCardObjectFromDb($dude->Id);
        Assert::same(-1, (int) $fresh->TurnInfluence, 'pre-existing -1 remains');
        Assert::same($printed, (int) $fresh->ModifiedInfluence, 'hat +1 does not undo the -1');
    }

    private function testNightfallExpiresTemporaryPlus(): void
    {
        $game = $this->makeGame();
        $deed = $this->putMayorsOffice($game, 1);
        $seat = $game->getDeedLocationName($deed->Id);
        $dude = $this->putDude($game, 2, $seat);
        $this->attachHat($game, $dude);
        $this->resolveMayorsOffice($game, $dude, 'plus');

        $boosted = $game->getCardObjectFromDb($dude->Id);
        Assert::same(1, (int) $boosted->TurnInfluence, 'temporary +1');

        $game->world->queueEvent(EventFactory::createNightfallRefreshEvent(2));
        $game->world->runEvents(true);

        $fresh = $game->getCardObjectFromDb($dude->Id);
        Assert::same(0, (int) $fresh->TurnInfluence, 'Nightfall clears temporary influence');
        Assert::same((int) $fresh->Influence + 1, (int) $fresh->ModifiedInfluence, 'hat +1 remains');
    }

    private function testBuildWorldLoadsAttachedHat(): void
    {
        $game = $this->makeGame();
        $dude = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE);
        $hat = $this->attachHat($game, $dude);
        $deed = $this->putMayorsOffice($game, 1);

        // Fresh RAM set, as on the next BGA request.
        $game->world = new \Bga\Games\doomtown\world\World($game);
        $cards = $game->world->getAllCards();
        Assert::true(isset($cards[$hat->Id]), 'attached hat loaded by buildWorld');
        Assert::instanceOf(EventCardInfluenceReducing::class, EventFactory::createCardInfluenceReducingEvent(
            $dude->Id,
            2,
            1,
            $deed->Id,
            1
        ), 'reducing event type');

        Assert::throws(
            function () use ($game, $dude, $deed) {
                $game->eventCheckAbilityInfluenceReduction($dude, $deed->Id, 1);
            },
            'cannot be reduced',
            'fresh world still vetoes'
        );
    }
}
