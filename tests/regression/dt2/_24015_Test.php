<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Dt2;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\States\dt2\State_highNoon24015;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\dt2\_24015;
use Bga\Games\doomtown\cards\dt2\actions\Action_24015;

final class _24015_Test extends TestCase
{
    public function name(): string
    {
        return 'dt2/_24015 Asakichi Cooke';
    }

    public function tests(): array
    {
        return [
            'metadata and stats' => fn() => $this->testMetadataAndStats(),
            'availability gates' => fn() => $this->testAvailabilityGates(),
            'happy path discards hand card, moves unbooted dude without booting, marks used' => fn() => $this->testHappyPath(),
            'works while Asakichi is booted and moves already-booted dude preserving booted state' => fn() => $this->testBootedAsakichiMovesBootedDude(),
            'rejections for invalid hand card, dude, destination, and wrong player' => fn() => $this->testRejections(),
            'nightfall refreshes Used flag' => fn() => $this->testNightfallRefreshesUsedFlag(),
            'state wiring and transition' => fn() => $this->testStateWiring(),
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

    private function addAsakichi(FrameworkActionsGame $game, int $ownerId, string $location, bool $booted = false): _24015
    {
        $card = $game->createCardInLocation('24015', $location, $ownerId, $ownerId);
        Assert::true($card instanceof _24015, 'expected _24015');
        $card->ControllerId = $ownerId;
        $card->Booted = $booted;
        $card->IsUpdated = true;
        $game->updateCardObjectInDb($card);
        return $card;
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

    private function testMetadataAndStats(): void
    {
        $card = new _24015();
        Assert::same('24015', $card->Code, 'Code');
        Assert::same('Asakichi Cooke', $card->Title, 'Title');
        Assert::same('anarchists', $card->GangCode, 'GangCode');
        Assert::same('Spades', $card->Suit, 'Suit');
        Assert::same(3, $card->Rank, 'Rank');
        Assert::same('Spades3', $card->Value, 'Value');
        Assert::same(3, $card->Cost, 'Cost');
        Assert::same(0, $card->Bullets, 'Bullets');
        Assert::same(1, $card->Influence, 'Influence');
        Assert::same(0, $card->Upkeep, 'Upkeep');
        Assert::same('Draw', $card->Shooter, 'Shooter');
        Assert::same([], $card->Keywords, 'Keywords');

        $actions = $card->getActions();
        Assert::same(1, count($actions), '1 action');
        Assert::true($actions[0] instanceof Action_24015, 'Action_24015');
    }

    private function testAvailabilityGates(): void
    {
        $game = $this->makeGame();

        // Not available while in hand.
        $inHand = $this->addAsakichi($game, 1, 'Hand-1');
        $action = $inHand->getActions()[0];
        Assert::false($action->isAvailableToPlayer(1, $game), 'must not be available from hand');

        // Move Asakichi into play at Home-1. Still no other dude at Home-1.
        $asakichi = $this->addAsakichi($game, 1, 'Home-1');
        $action = $asakichi->getActions()[0];
        Assert::false($action->isAvailableToPlayer(1, $game), 'unavailable without other dude');

        // Add opponent's dude at Home-1 and own dude at TownSquare — still no eligible dude at Home-1.
        $this->addDude($game, 2, 'Home-1');
        $this->addDude($game, 1, Game::LOCATION_TOWN_SQUARE);
        $game->createCardInLocation('24078', 'Hand-1', 1, 1);
        Assert::false($action->isAvailableToPlayer(1, $game), 'opponent dude or dude elsewhere does not qualify');

        // Add own other dude at Home-1 — now available!
        $this->addDude($game, 1, 'Home-1');
        Assert::true($action->isAvailableToPlayer(1, $game), 'available with hand card + other own dude at same location');

        // Opponent cannot use Alice's Asakichi.
        Assert::false($action->isAvailableToPlayer(2, $game), 'opponent cannot use Asakichi');

        // Remove all hand cards -> unavailable.
        foreach ($game->cards->getCardsInLocation('Hand-1') as $row) {
            $cid = (int) ($row['id'] ?? $row['card_id'] ?? 0);
            $card = $game->getCardObjectFromDb($cid);
            $game->moveCard($cid, 'Discard-1', 1, $card);
        }
        Assert::false($action->isAvailableToPlayer(1, $game), 'unavailable with empty hand');
    }

    private function testHappyPath(): void
    {
        $game = $this->makeGame();
        $asakichi = $this->addAsakichi($game, 1, 'Home-1', false);
        $ally = $this->addDude($game, 1, 'Home-1', false);
        $handCard = $game->createCardInLocation('24078', 'Hand-1', 1, 1);

        $state = new State_highNoon24015($game);
        $args = $state->getArgs();
        Assert::same($asakichi->Id, $args['sourceId'], 'sourceId');
        Assert::same([$ally->Id], $args['actinDudeIds'], 'actinDudeIds');
        Assert::true(count($args['destinations']) > 0, 'destinations non-empty');

        $state->actConfirm24015($handCard->Id, $ally->Id, Game::LOCATION_TOWN_SQUARE);

        // Hand card was discarded.
        $reloadedHandCard = $game->getCardObjectFromDb($handCard->Id);
        Assert::same('Discard-1', $reloadedHandCard->Location, 'hand card discarded');

        // Ally moved to Town Square without booting.
        $reloadedAlly = $game->getCardObjectFromDb($ally->Id);
        Assert::same(Game::LOCATION_TOWN_SQUARE, $reloadedAlly->Location, 'ally moved to Town Square');
        Assert::false($reloadedAlly->Booted, 'ally must not boot');

        // Asakichi did not boot and is now marked Used.
        $reloadedAsakichi = $game->getCardObjectFromDb($asakichi->Id);
        Assert::false($reloadedAsakichi->Booted, 'Asakichi must not boot');
        $reloadedAction = $reloadedAsakichi->getActions()[0];
        Assert::true($reloadedAction->Used, 'Action_24015 must be marked Used');

        $actionsArray = $reloadedAsakichi->getActionsArray($game);
        Assert::false($actionsArray[0]['available'], 'hover must show Used (available: false)');

        // Verify notifications: cardDiscardedFromHand, moveDude, actionUsed.
        $types = array_map(static fn(array $m): string => (string) $m['type'], $game->notify->messages);
        Assert::true(in_array('cardDiscardedFromHand', $types, true), 'expected cardDiscardedFromHand notif');
        Assert::true(in_array('moveDude', $types, true), 'expected moveDude notif');
        Assert::true(in_array('actionUsed', $types, true), 'expected actionUsed notif');
    }

    private function testBootedAsakichiMovesBootedDude(): void
    {
        $game = $this->makeGame();
        $asakichi = $this->addAsakichi($game, 1, 'Home-1', true);
        $bootedAlly = $this->addDude($game, 1, 'Home-1', true);
        $handCard = $game->createCardInLocation('24078', 'Hand-1', 1, 1);

        $action = $asakichi->getActions()[0];
        Assert::true($action->isAvailableToPlayer(1, $game), 'available even when Asakichi and target dude are booted');

        $state = new State_highNoon24015($game);
        $state->actConfirm24015($handCard->Id, $bootedAlly->Id, Game::LOCATION_TOWN_SQUARE);

        $reloadedAlly = $game->getCardObjectFromDb($bootedAlly->Id);
        Assert::same(Game::LOCATION_TOWN_SQUARE, $reloadedAlly->Location, 'booted ally moved');
        Assert::true($reloadedAlly->Booted, 'already-booted dude stays booted');
    }

    private function testRejections(): void
    {
        $game = $this->makeGame();
        $asakichi = $this->addAsakichi($game, 1, 'Home-1', false);
        $ally = $this->addDude($game, 1, 'Home-1', false);
        $otherLocAlly = $this->addDude($game, 1, Game::LOCATION_TOWN_SQUARE, false);
        $oppDude = $this->addDude($game, 2, 'Home-1', false);
        $handCard = $game->createCardInLocation('24078', 'Hand-1', 1, 1);
        $oppHandCard = $game->createCardInLocation('24078', 'Hand-2', 2, 2);

        $state = new State_highNoon24015($game);

        Assert::throws(
            fn() => $state->actConfirm24015($oppHandCard->Id, $ally->Id, Game::LOCATION_TOWN_SQUARE),
            'play hand',
            'reject card not in active player hand'
        );

        Assert::throws(
            fn() => $state->actConfirm24015($handCard->Id, $asakichi->Id, Game::LOCATION_TOWN_SQUARE),
            'other dudes',
            'reject moving Asakichi herself'
        );

        Assert::throws(
            fn() => $state->actConfirm24015($handCard->Id, $otherLocAlly->Id, 'Home-2'),
            'other dudes',
            'reject dude at another location'
        );

        Assert::throws(
            fn() => $state->actConfirm24015($handCard->Id, $oppDude->Id, Game::LOCATION_TOWN_SQUARE),
            'other dudes',
            'reject opponent dude'
        );

        Assert::throws(
            fn() => $state->actConfirm24015($handCard->Id, $ally->Id, 'Home-1'),
            'valid destination',
            'reject same destination'
        );

        $game->currentPlayerId = 2;
        Assert::throws(
            fn() => $state->actConfirm24015($handCard->Id, $ally->Id, Game::LOCATION_TOWN_SQUARE),
            'not your turn',
            'reject wrong player'
        );
    }

    private function testNightfallRefreshesUsedFlag(): void
    {
        $game = $this->makeGame();
        $asakichi = $this->addAsakichi($game, 1, 'Home-1', false);
        $ally = $this->addDude($game, 1, 'Home-1', false);
        $handCard = $game->createCardInLocation('24078', 'Hand-1', 1, 1);

        $state = new State_highNoon24015($game);
        $state->actConfirm24015($handCard->Id, $ally->Id, Game::LOCATION_TOWN_SQUARE);

        $reloaded = $game->getCardObjectFromDb($asakichi->Id);
        Assert::true($reloaded->getActions()[0]->Used, 'Used after resolve');

        $game->world->buildWorld();
        $game->world->queueEvent(EventFactory::createNightfallRefreshEvent(1));
        $game->world->runEvents(true);

        $refreshed = $game->getCardObjectFromDb($asakichi->Id);
        Assert::false($refreshed->getActions()[0]->Used, 'Nightfall must clear Used');
        Assert::true($refreshed->getActionsArray($game)[0]['available'], 'hover must show available after Nightfall');
    }

    private function testStateWiring(): void
    {
        $game = $this->makeGame();
        $asakichi = $this->addAsakichi($game, 1, 'Home-1', false);
        $this->addDude($game, 1, 'Home-1', false);
        $game->createCardInLocation('24078', 'Hand-1', 1, 1);

        $action = $asakichi->getActions()[0];
        $game->transitionToChosenNoonAction($action);
        Assert::same(['24015'], $game->gamestate->transitions, 'transition to 24015');

        $state = new State_highNoon24015($game);
        Assert::same(States::HIGH_NOON_24015, $state->id, 'state id');
        Assert::same('highNoon24015', $state->name, 'state name');
    }
}
