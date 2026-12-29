<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Dt2;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States\dt2\State_highNoon24238;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\dt2\_24238;
use Bga\Games\doomtown\cards\dt2\_24261;
use Bga\Games\doomtown\cards\dt2\actions\Action_24238;

/**
 * Regression suite for Bounty Hunter (_24238):
 * Noon: A 2-stud Gunslinger token enters play at a wanted dude's location and calls out that dude, who cannot refuse.
 */
final class _24238_Test extends TestCase
{
    public function name(): string
    {
        return 'Bounty Hunter (_24238)';
    }

    public function tests(): array
    {
        return [
            'printed stats match card art' => fn () => $this->testPrintedStatsMatchCardArt(),
            'availability requires stash and an opposing wanted dude' => fn () => $this->testAvailabilityRequiresStashAndOpposingWantedDude(),
            'Actin lists the hand Action when legal' => fn () => $this->testActinListsHandActionWhenLegal(),
            'play spawns Gunslinger and forces a callout the mark cannot refuse' => fn () => $this->testPlaySpawnsGunslingerAndForcesCallOut(),
            'wanted dude at home is a legal mark and still cannot refuse' => fn () => $this->testWantedDudeAtHomeCannotRefuse(),
            'invalid targets are rejected' => fn () => $this->testInvalidTargetsAreRejected(),
            'shootout begin seeds the token as leader and shootout end removes it' => fn () => $this->testShootoutBeginSeedsTokenAndEndRemovesIt(),
        ];
    }

    private function seedTwoPlayerGame(int $p1Stash = 5): FrameworkActionsGame
    {
        $game = new FrameworkActionsGame();
        $game->seedPlayers([
            1 => ['player_name' => 'Alice', 'player_color' => 'aa0000'],
            2 => ['player_name' => 'Bob', 'player_color' => '0000aa'],
        ]);
        $game->activePlayerId = 1;
        $game->currentPlayerId = 1;
        $game->players[1]['player_stash'] = $p1Stash;
        $game->players[2]['player_stash'] = 5;
        $game->globals->set(Game::DEALER, 1);
        $game->globals->set(Game::PHASE, Game::PHASE_HIGH_NOON);
        $game->globals->set(Game::PASS_COUNT, 0);
        $game->globals->set(Game::CHOSEN_ACTION, '');
        $game->globals->set(Game::JOB_ACTIVE, 0);
        $game->globals->set(Game::JOB_SUCCESS, 0);
        $game->globals->set(Game::JOB_ACTION_ID, '');
        $game->globals->set(Game::JOB_CARD_ID, 0);
        $game->globals->set(Game::JOB_LEADER_ID, 0);
        $game->globals->set(Game::JOB_LEADER_PLAYER_ID, 0);
        $game->globals->set(Game::CALL_OUT_LEADER_ID, 0);
        $game->globals->set(Game::CALL_OUT_MARK_ID, 0);
        $game->globals->set(Game::CALL_OUT_MOVE_LEADER_SOURCE_ID, 0);
        $game->clearShootoutState();
        $game->gamestate->transitions = [];
        $game->notify->messages = [];
        $game->eventRows = [];

        return $game;
    }

    private function seedHandCard(FrameworkActionsGame $game, int $ownerId): _24238
    {
        $hand = $game->getPlayerHandName($ownerId);
        $card = $game->createCardInLocation('24238', $hand, $ownerId, $ownerId);
        Assert::instanceOf(_24238::class, $card, 'bounty hunter');

        return $card;
    }

    private function seedDude(
        FrameworkActionsGame $game,
        int $controllerId,
        string $location = Game::LOCATION_TOWN_SQUARE,
        int $bounty = 0,
        bool $booted = false
    ): Dude {
        $dude = $game->createCardInLocation('24078', $location, $controllerId, $controllerId);
        Assert::instanceOf(Dude::class, $dude, 'dude');
        $dude->Booted = $booted;
        $dude->Bounty = $bounty;
        $game->updateCardObjectInDb($dude);
        $game->world->addCardToWorld($dude);

        return $dude;
    }

    private function testPrintedStatsMatchCardArt(): void
    {
        $card = new _24238();
        Assert::same('24238', $card->Code, 'Code');
        Assert::same('Bounty Hunter', $card->Title, 'Title');
        Assert::same('Clubs8', $card->Value, 'Value');
        Assert::same(8, $card->Rank, 'Rank');
        Assert::same(2, $card->Cost, 'Cost');
        Assert::same('action', $card->TypeCode, 'TypeCode');
        Assert::contains('Gunslinger token', $card->Text, 'printed Noon text');
        Assert::true($card->getActions()[0] instanceof Action_24238, 'hand action');
        Assert::false($card->getActions()[0]->isJob(), 'not a Job');
        Assert::false($card->getActions()[0]->RequiresLeaderSelected, 'no leader');
    }

    private function testAvailabilityRequiresStashAndOpposingWantedDude(): void
    {
        $game = $this->seedTwoPlayerGame(1);
        $card = $this->seedHandCard($game, 1);
        $action = $card->getActions()[0];
        Assert::instanceOf(Action_24238::class, $action, 'action');

        $ownWanted = $this->seedDude($game, 1, Game::LOCATION_TOWN_SQUARE, 1);
        $oppClean = $this->seedDude($game, 2, Game::LOCATION_TOWN_SQUARE, 0);
        Assert::false($action->isAvailableToPlayer(1, $game), 'unavailable with 1 GR and no opposing wanted dude');

        $game->players[1]['player_stash'] = 2;
        Assert::false($action->isAvailableToPlayer(1, $game), 'still unavailable without an opposing wanted dude');

        $oppWanted = $this->seedDude($game, 2, Game::LOCATION_TOWN_SQUARE, 1);
        Assert::true($action->isAvailableToPlayer(1, $game), 'available with 2 GR and an opposing wanted dude');

        $game->players[1]['player_stash'] = 1;
        Assert::false($action->isAvailableToPlayer(1, $game), 'unavailable when stash is below Cost 2');

        unset($ownWanted, $oppClean, $oppWanted);
    }

    private function testActinListsHandActionWhenLegal(): void
    {
        $game = $this->seedTwoPlayerGame();
        $card = $this->seedHandCard($game, 1);
        $this->seedDude($game, 2, Game::LOCATION_TOWN_SQUARE, 1);
        $action = $card->getActions()[0];

        $found = $game->getAvailableNoonActionsForPlayer(1);
        $ids = array_map(static fn ($e) => $e['action']->Id, $found);
        Assert::true(in_array($action->Id, $ids, true), 'Bounty Hunter listed in Actin');
    }

    private function testPlaySpawnsGunslingerAndForcesCallOut(): void
    {
        $game = $this->seedTwoPlayerGame();
        $card = $this->seedHandCard($game, 1);
        $ownWanted = $this->seedDude($game, 1, Game::LOCATION_TOWN_SQUARE, 1);
        $mark = $this->seedDude($game, 2, Game::LOCATION_TOWN_SQUARE, 1, false);
        $action = $card->getActions()[0];

        $game->actHighNoonActinChosen($action->Id);

        $reloadedCard = $game->getCardObjectFromDb($card->Id);
        Assert::same($game->getPlayerDiscardName(1), $reloadedCard->Location, 'discarded on announce');
        Assert::same(3, $game->getPlayerStash(1), 'Cost 2 paid from stash');
        // WHY: Used is set on announce, then cleared when the card is discarded
        // (a discarded Action must not come back from a reshuffle already Used).
        Assert::false($reloadedCard->getActions()[0]->Used, 'Used cleared by discard');
        $usedFlags = array_map(
            static fn (array $n): bool => (bool) ($n['args']['used'] ?? false),
            $game->notifsOfType('actionUsed')
        );
        Assert::same([true, false], $usedFlags, 'actionUsed true then false');
        Assert::true(in_array('24238', $game->gamestate->transitions, true), 'transitioned to 24238');

        $state = new State_highNoon24238($game);
        $args = $state->getArgs();
        Assert::same([$mark->Id], $args['actinDudeIds'], 'only opposing wanted dudes are eligible');

        Assert::throws(
            static fn () => $state->actSelectActinDude($ownWanted->Id),
            'opposing wanted dude',
            'cannot target own wanted dude'
        );

        $game->notify->messages = [];
        $game->gamestate->transitions = [];
        $state->actSelectActinDude($mark->Id);

        $tokenId = (int) $game->globals->get(Game::CALL_OUT_LEADER_ID, 0);
        Assert::true($tokenId > 0, 'token staged as callout leader');
        $token = $game->getCardObjectFromDb($tokenId);
        Assert::instanceOf(_24261::class, $token, 'Gunslinger token');
        Assert::same(Game::LOCATION_TOWN_SQUARE, $token->Location, 'token enters at the mark location');
        Assert::same(1, (int) $token->ControllerId, 'token controlled by the player who played Bounty Hunter');
        Assert::false($token->Booted, 'token enters unbooted');
        Assert::same($mark->Id, (int) $game->globals->get(Game::CALL_OUT_MARK_ID, 0), 'mark staged');
        Assert::same(['callOutAccept'], $game->gamestate->transitions, 'skips refuse and goes to shootout');
        Assert::count(1, $game->notifsOfType('tokenEnteredPlay'), 'tokenEnteredPlay');
        Assert::count(1, $game->notifsOfType('callOutIssued'), 'callOutIssued');

        $cannotRefuse = array_values(array_filter(
            $game->notify->messages,
            static fn (array $m): bool => ($m['type'] ?? '') === 'message'
                && str_contains((string) ($m['message'] ?? ''), 'cannot refuse')
        ));
        Assert::same(1, count($cannotRefuse), 'cannot-refuse log line');
    }

    private function testWantedDudeAtHomeCannotRefuse(): void
    {
        $game = $this->seedTwoPlayerGame();
        $card = $this->seedHandCard($game, 1);
        $home = $game->getPlayerHomeName(2);
        $mark = $this->seedDude($game, 2, $home, 1, false);
        $action = $card->getActions()[0];

        Assert::true($action->isAvailableToPlayer(1, $game), 'card-effect callout may target a wanted dude at home');

        $game->actHighNoonActinChosen($action->Id);
        $state = new State_highNoon24238($game);
        $args = $state->getArgs();
        Assert::same([$mark->Id], $args['actinDudeIds'], 'home wanted dude is eligible');

        $game->gamestate->transitions = [];
        $state->actSelectActinDude($mark->Id);

        $tokenId = (int) $game->globals->get(Game::CALL_OUT_LEADER_ID, 0);
        $token = $game->getCardObjectFromDb($tokenId);
        Assert::instanceOf(_24261::class, $token, 'Gunslinger at home');
        Assert::same($home, $token->Location, 'token enters at the mark home');
        Assert::same(['callOutAccept'], $game->gamestate->transitions, 'home mark still cannot refuse');
    }

    private function testInvalidTargetsAreRejected(): void
    {
        $game = $this->seedTwoPlayerGame();
        $card = $this->seedHandCard($game, 1);
        $unwanted = $this->seedDude($game, 2, Game::LOCATION_TOWN_SQUARE, 0);
        $mark = $this->seedDude($game, 2, Game::LOCATION_TOWN_SQUARE, 1);
        $action = $card->getActions()[0];

        $game->actHighNoonActinChosen($action->Id);
        $state = new State_highNoon24238($game);

        Assert::throws(
            static fn () => $state->actSelectActinDude($unwanted->Id),
            'opposing wanted dude',
            'unwanted opposing dude rejected'
        );
        Assert::same($mark->Id, $state->getArgs()['actinDudeIds'][0], 'wanted dude remains eligible');
    }

    private function testShootoutBeginSeedsTokenAndEndRemovesIt(): void
    {
        $game = $this->seedTwoPlayerGame();
        $card = $this->seedHandCard($game, 1);
        $mark = $this->seedDude($game, 2, Game::LOCATION_TOWN_SQUARE, 1);
        $action = $card->getActions()[0];

        $game->actHighNoonActinChosen($action->Id);
        $state = new State_highNoon24238($game);
        $state->actSelectActinDude($mark->Id);

        $tokenId = (int) $game->globals->get(Game::CALL_OUT_LEADER_ID, 0);
        $game->stShootoutBegin();

        Assert::same(1, (int) $game->globals->get(Game::SHOOTOUT_ACTIVE, 0), 'shootout started');
        Assert::same(Game::LOCATION_TOWN_SQUARE, (string) $game->globals->get(Game::SHOOTOUT_LOCATION, ''), 'shootout at mark location');
        Assert::true(in_array($tokenId, $game->getPosseIds(Game::SHOOTOUT_LEADER_POSSE), true), 'token is the leader posse');
        Assert::true(in_array($mark->Id, $game->getPosseIds(Game::SHOOTOUT_MARK_POSSE), true), 'wanted dude is the mark posse');

        $game->stShootoutEnd();
        Assert::same('removed', $game->getCardObjectFromDb($tokenId)->Location, 'token removed after the shootout');
    }
}
