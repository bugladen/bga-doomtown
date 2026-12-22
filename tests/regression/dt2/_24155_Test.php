<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Dt2;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\States\dt2\State_highNoon24155;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Deed;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\dt2\_24155;
use Bga\Games\doomtown\cards\dt2\actions\Action_24155;

final class _24155_Test extends TestCase
{
    public function name(): string
    {
        return 'dt2/_24155 Mustang';
    }

    public function tests(): array
    {
        return [
            'metadata and keywords' => fn() => $this->testMetadataAndKeywords(),
            'availability gates' => fn() => $this->testAvailabilityGates(),
            'happy path moves unbooted dude without booting and marks used' => fn() => $this->testHappyPathMovesUnbootedDudeWithoutBootingAndMarksUsed(),
            'moves already booted dude and preserves booted state' => fn() => $this->testMovesAlreadyBootedDudeAndPreservesBootedState(),
            'rejections for invalid destination and wrong player' => fn() => $this->testRejectionsForInvalidDestinationAndWrongPlayer(),
            'multi-copy CHOSEN_ACTION resolves exact copy' => fn() => $this->testMultiCopyChosenActionResolvesExactCopy(),
            'nightfall refreshes Used flag' => fn() => $this->testNightfallRefreshesUsedFlag(),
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
        $game->globals->set(Game::CHOSEN_ACTION, '');
        $game->activePlayerId = 1;
        $game->currentPlayerId = 1;
        $game->gamestate->transitions = [];
        $game->notify->messages = [];
        return $game;
    }

    private function addDude(FrameworkActionsGame $game, int $ownerId, string $location, bool $booted = false): Dude
    {
        $dude = $game->createCardInLocation('24078', $location, $ownerId, $ownerId);
        Assert::true($dude instanceof Dude, 'expected Dude');
        $dude->ControllerId = $ownerId;
        $dude->Booted = $booted;
        $dude->IsUpdated = true;
        $game->updateCardObjectInDb($dude);
        return $dude;
    }

    private function addMustang(FrameworkActionsGame $game, int $ownerId, string $location, bool $booted = false): _24155
    {
        $mustang = $game->createCardInLocation('24155', $location, $ownerId, $ownerId);
        Assert::true($mustang instanceof _24155, 'expected Mustang _24155');
        $mustang->ControllerId = $ownerId;
        $mustang->Booted = $booted;
        $mustang->IsUpdated = true;
        $game->updateCardObjectInDb($mustang);
        return $mustang;
    }

    private function addDeed(FrameworkActionsGame $game, int $ownerId): Deed
    {
        $deed = $game->createCardInLocation('24113', 'StreetLeft-' . $ownerId, $ownerId, $ownerId);
        Assert::true($deed instanceof Deed, 'expected Deed');
        $deed->ControllerId = $ownerId;
        $deed->IsUpdated = true;
        $game->updateCardObjectInDb($deed);
        return $deed;
    }

    public function testMetadataAndKeywords(): void
    {
        $card = new _24155();
        Assert::same('24155', $card->Code, 'code');
        Assert::same('Mustang', $card->Title, 'title');
        Assert::same(2, $card->Cost, 'cost');
        Assert::same(5, $card->Rank, 'rank');
        Assert::same('Hearts', $card->Suit, 'suit');
        Assert::same('Hearts5', $card->Value, 'value');
        Assert::same(null, $card->Bullets, 'bullets');
        Assert::same(null, $card->Influence, 'influence');
        Assert::same('', $card->Shooter, 'shooter');
        Assert::true($card->hasKeyword('Horse'), 'Mustang should have Horse keyword');
        Assert::count(1, $card->getActions(), 'Mustang should expose 1 action');
        Assert::true($card->getActions()[0] instanceof Action_24155, 'action class');
    }

    public function testAvailabilityGates(): void
    {
        $game = $this->makeGame();
        $dude = $this->addDude($game, 1, Game::LOCATION_TOWN_SQUARE);

        // In hand: never available.
        $inHand = $this->addMustang($game, 1, Game::LOCATION_HAND . '-1');
        $actionInHand = $inHand->getActions()[0];
        Assert::false($actionInHand->isAvailableToPlayer(1, $game), 'must not be available from hand');

        // Attached to unbooted dude: available to controller, not opponent.
        $attached = $this->addMustang($game, 1, $game->getDudeAttachmentLocationName($dude->Id));
        $action = $attached->getActions()[0];
        Assert::true($action->isAvailableToPlayer(1, $game), 'should be available when attached and unbooted');
        Assert::false($action->isAvailableToPlayer(2, $game), 'must not be available to opponent');

        // Attached to ALREADY BOOTED dude: still available (DT2e p. 21 Example 1).
        $dude->Booted = true;
        $dude->IsUpdated = true;
        $game->updateCardObjectInDb($dude);
        Assert::true($action->isAvailableToPlayer(1, $game), 'should be available even when host dude is booted');

        // Booted Mustang: not available.
        $attached->Booted = true;
        $attached->IsUpdated = true;
        $game->updateCardObjectInDb($attached);
        Assert::false($action->isAvailableToPlayer(1, $game), 'must not be available when Mustang itself is booted');
    }

    public function testHappyPathMovesUnbootedDudeWithoutBootingAndMarksUsed(): void
    {
        $game = $this->makeGame();
        $dude = $this->addDude($game, 1, Game::LOCATION_TOWN_SQUARE, false);
        $mustang = $this->addMustang($game, 1, $game->getDudeAttachmentLocationName($dude->Id));
        $deed = $this->addDeed($game, 1);
        $deedLoc = $game->getDeedLocationName($deed->Id);

        $action = $mustang->getActions()[0];
        $game->globals->set(Game::CHOSEN_ACTION, $action->Id);
        $game->transitionToChosenNoonAction($action);
        Assert::same('24155', end($game->gamestate->transitions), 'transition key');

        $state = new State_highNoon24155($game);
        $args = $state->getArgs();
        Assert::same($dude->Id, $args['dudeId'], 'args dudeId');
        Assert::same($mustang->Id, $args['goodsId'], 'args goodsId');
        Assert::true(count($args['destinations']) > 0, 'should offer valid destinations');
        foreach ($args['destinations'] as $dest) {
            Assert::false($dest['willBoot'], 'Mustang move must never boot the dude');
        }

        $state->actConfirm24155($deedLoc);

        $reloadedDude = $game->getCardObjectFromDb($dude->Id);
        Assert::true($reloadedDude instanceof Dude, 'reloaded dude');
        Assert::same($deedLoc, $reloadedDude->Location, 'dude should move to chosen deed');
        Assert::false($reloadedDude->Booted, 'dude must not boot when moving via Mustang');

        $reloadedMustang = $game->getCardObjectFromDb($mustang->Id);
        Assert::true($reloadedMustang instanceof _24155, 'reloaded mustang');
        Assert::true($reloadedMustang->Booted, 'Mustang must boot as printed cost');
        $reloadedAction = $reloadedMustang->getActions()[0];
        Assert::true($reloadedAction->Used, 'Action_24155 must be marked Used');
        Assert::false($reloadedMustang->getActionsArray($game)[0]['available'], 'hover must show Used');

        $notifs = $game->notify->messages;
        $bootNotifs = array_values(array_filter($notifs, static fn(array $n): bool => $n['type'] === 'cardBooted'));
        $moveNotifs = array_values(array_filter($notifs, static fn(array $n): bool => $n['type'] === 'moveDude'));
        $usedNotifs = array_values(array_filter($notifs, static fn(array $n): bool => $n['type'] === 'actionUsed'));

        Assert::true(count($bootNotifs) >= 1, 'should emit cardBooted for Mustang');
        Assert::same($mustang->Id, $bootNotifs[0]['args']['card_id'], 'booted card_id');
        Assert::count(1, $moveNotifs, 'should emit moveDude');
        Assert::same($dude->Id, $moveNotifs[0]['args']['card_id'], 'moved card_id');
        Assert::same($deedLoc, $moveNotifs[0]['args']['to_location'], 'moved to_location');
        Assert::false($moveNotifs[0]['args']['booted'], 'moved dude booted flag');
        Assert::true(count($usedNotifs) >= 1, 'should emit actionUsed');
        Assert::true((bool) $usedNotifs[0]['args']['used'], 'actionUsed flag');
    }

    public function testMovesAlreadyBootedDudeAndPreservesBootedState(): void
    {
        $game = $this->makeGame();
        $dude = $this->addDude($game, 1, 'Home-1', true);
        $mustang = $this->addMustang($game, 1, $game->getDudeAttachmentLocationName($dude->Id));

        $action = $mustang->getActions()[0];
        $game->globals->set(Game::CHOSEN_ACTION, $action->Id);

        $state = new State_highNoon24155($game);
        $state->actConfirm24155(Game::LOCATION_TOWN_SQUARE);

        $reloadedDude = $game->getCardObjectFromDb($dude->Id);
        Assert::true($reloadedDude instanceof Dude, 'reloaded dude');
        Assert::same(Game::LOCATION_TOWN_SQUARE, $reloadedDude->Location, 'moved to Town Square');
        Assert::true($reloadedDude->Booted, 'already-booted dude remains booted');

        $reloadedMustang = $game->getCardObjectFromDb($mustang->Id);
        Assert::true($reloadedMustang->Booted, 'Mustang boots');
    }

    public function testRejectionsForInvalidDestinationAndWrongPlayer(): void
    {
        $game = $this->makeGame();
        $dude = $this->addDude($game, 1, Game::LOCATION_TOWN_SQUARE);
        $mustang = $this->addMustang($game, 1, $game->getDudeAttachmentLocationName($dude->Id));
        $game->globals->set(Game::CHOSEN_ACTION, $mustang->getActions()[0]->Id);
        $state = new State_highNoon24155($game);

        // Same location rejected.
        Assert::throws(
            static fn() => $state->actConfirm24155(Game::LOCATION_TOWN_SQUARE),
            'Choose a valid destination',
            'same location rejected'
        );

        // Invalid location rejected.
        Assert::throws(
            static fn() => $state->actConfirm24155('NotALocation'),
            'Choose a valid destination',
            'invalid location rejected'
        );

        // Wrong current player rejected.
        $game->currentPlayerId = 2;
        Assert::throws(
            static fn() => $state->actConfirm24155('Home-1'),
            'It is not your turn',
            'wrong player rejected'
        );
    }

    public function testMultiCopyChosenActionResolvesExactCopy(): void
    {
        $game = $this->makeGame();
        $dude1 = $this->addDude($game, 1, 'Home-1');
        $dude2 = $this->addDude($game, 1, 'Home-1');
        $mustang1 = $this->addMustang($game, 1, $game->getDudeAttachmentLocationName($dude1->Id));
        $mustang2 = $this->addMustang($game, 1, $game->getDudeAttachmentLocationName($dude2->Id));

        $action2 = $mustang2->getActions()[0];
        $game->globals->set(Game::CHOSEN_ACTION, $action2->Id);

        $state = new State_highNoon24155($game);
        $args = $state->getArgs();
        Assert::same($dude2->Id, $args['dudeId'], 'CHOSEN_ACTION must select second Mustang host');
        Assert::same($mustang2->Id, $args['goodsId'], 'CHOSEN_ACTION must select second Mustang');

        $state->actConfirm24155(Game::LOCATION_TOWN_SQUARE);

        $reloadedDude1 = $game->getCardObjectFromDb($dude1->Id);
        $reloadedDude2 = $game->getCardObjectFromDb($dude2->Id);
        $reloadedMustang1 = $game->getCardObjectFromDb($mustang1->Id);
        $reloadedMustang2 = $game->getCardObjectFromDb($mustang2->Id);

        Assert::same('Home-1', $reloadedDude1->Location, 'first dude stays put');
        Assert::false($reloadedMustang1->Booted, 'first Mustang stays unbooted');
        Assert::false($reloadedMustang1->getActions()[0]->Used, 'first Mustang stays unused');

        Assert::same(Game::LOCATION_TOWN_SQUARE, $reloadedDude2->Location, 'second dude moves');
        Assert::true($reloadedMustang2->Booted, 'second Mustang boots');
        Assert::true($reloadedMustang2->getActions()[0]->Used, 'second Mustang marked Used');
    }

    public function testNightfallRefreshesUsedFlag(): void
    {
        $game = $this->makeGame();
        $dude = $this->addDude($game, 1, Game::LOCATION_TOWN_SQUARE);
        $mustang = $this->addMustang($game, 1, $game->getDudeAttachmentLocationName($dude->Id));

        $game->globals->set(Game::CHOSEN_ACTION, $mustang->getActions()[0]->Id);
        $state = new State_highNoon24155($game);
        $state->actConfirm24155('Home-1');

        $reloaded = $game->getCardObjectFromDb($mustang->Id);
        Assert::true($reloaded->getActions()[0]->Used, 'Used before Nightfall');

        $game->world->buildWorld();
        $game->world->addCardToWorld($reloaded);
        $game->world->queueEvent(EventFactory::createNightfallRefreshEvent(1));
        $game->world->runEvents(true);

        $refreshed = $game->getCardObjectFromDb($mustang->Id);
        Assert::false($refreshed->getActions()[0]->Used, 'Nightfall must clear Used');
        Assert::true($refreshed->getActionsArray($game)[0]['available'], 'hover must show available after Nightfall');
    }
}
