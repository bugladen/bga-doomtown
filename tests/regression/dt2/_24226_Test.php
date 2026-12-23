<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Dt2;

use Bga\GameFramework\UserException;
use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States\dt2\State_highNoon24226;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\dt2\_24145;
use Bga\Games\doomtown\cards\dt2\_24181;
use Bga\Games\doomtown\cards\dt2\_24226;
use Bga\Games\doomtown\cards\dt2\actions\Action_24145;
use Bga\Games\doomtown\cards\dt2\actions\Action_24181;
use Bga\Games\doomtown\cards\dt2\actions\Action_24226;

/**
 * Regression suite for Hiding in the Shadows (_24226):
 * - Noon: Target one of your dudes. Other players cannot target or affect that dude with Shootout abilities.
 */
final class _24226_Test extends TestCase
{
    public function name(): string
    {
        return 'Hiding in the Shadows (_24226)';
    }

    public function tests(): array
    {
        return [
            'availability requires at least one own in-play dude' => fn () => $this->testAvailabilityRequiresOwnInPlayDude(),
            'play from hand protects own dude and rejects opponent dude' => fn () => $this->testPlayFromHandProtectsOwnDudeAndRejectsOpponent(),
            'blocks opposing Shootout abilities (Soul Blast & La Quema) until Nightfall' => fn () => $this->testBlocksOpposingShootoutAbilitiesUntilNightfall(),
            'helper: own controller always allowed, opponent blocked only when protected' => fn () => $this->testHelperAllowsOwnControllerAndBlocksOpponentOnlyWhenProtected(),
        ];
    }

    private function seedTwoPlayerGame(): FrameworkActionsGame
    {
        $game = new FrameworkActionsGame();
        $game->seedPlayers([
            1 => ['player_name' => 'Alice', 'player_color' => 'aa0000'],
            2 => ['player_name' => 'Bob', 'player_color' => '0000aa'],
        ]);
        $game->activePlayerId = 1;
        $game->currentPlayerId = 1;
        $game->players[1]['player_stash'] = 5;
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
        $game->gamestate->transitions = [];
        $game->notify->messages = [];
        $game->eventRows = [];

        return $game;
    }

    private function seedHandCard(FrameworkActionsGame $game, int $ownerId): _24226
    {
        $hand = $game->getPlayerHandName($ownerId);
        $card = $game->createCardInLocation('24226', $hand, $ownerId, $ownerId);
        Assert::instanceOf(_24226::class, $card, 'hiding in the shadows');

        return $card;
    }

    private function seedDude(FrameworkActionsGame $game, int $controllerId, string $code = '24078'): Dude
    {
        $dude = $game->createCardInLocation($code, Game::LOCATION_TOWN_SQUARE, $controllerId, $controllerId);
        Assert::instanceOf(Dude::class, $dude, 'dude');
        $game->updateCardObjectInDb($dude);
        $game->world->addCardToWorld($dude);

        return $dude;
    }

    private function testAvailabilityRequiresOwnInPlayDude(): void
    {
        $game = $this->seedTwoPlayerGame();
        $card = $this->seedHandCard($game, 1);
        $action = $card->getActions()[0];
        Assert::instanceOf(Action_24226::class, $action, 'action');

        // Only opponent has a dude in play -> unavailable
        $this->seedDude($game, 2);
        Assert::false($action->isAvailableToPlayer(1, $game), 'unavailable when only opponent has a dude');

        // Now player 1 has a dude in play -> available
        $this->seedDude($game, 1);
        Assert::true($action->isAvailableToPlayer(1, $game), 'available when player 1 controls an in-play dude');
    }

    private function testPlayFromHandProtectsOwnDudeAndRejectsOpponent(): void
    {
        $game = $this->seedTwoPlayerGame();
        $card = $this->seedHandCard($game, 1);
        $ownDude = $this->seedDude($game, 1);
        $oppDude = $this->seedDude($game, 2);
        $action = $card->getActions()[0];

        $game->actHighNoonActinChosen($action->Id);

        // Discarded on announce, transitioned to 24226
        $reloadedCard = $game->getCardObjectFromDb($card->Id);
        Assert::same($game->getPlayerDiscardName(1), $reloadedCard->Location, 'discarded on announce');
        Assert::true(in_array('24226', $game->gamestate->transitions, true), 'transitioned to 24226');

        $state = new State_highNoon24226($game);
        $args = $state->getArgs();
        Assert::same([$ownDude->Id], $args['actinDudeIds'], 'only own dudes are eligible targets');

        // Reject opponent dude
        Assert::throws(
            static fn () => $state->actSelectActinDude($oppDude->Id),
            'That Dude is not a valid target',
            'cannot target opponent dude'
        );

        // Select own dude -> condition stamped + notif emitted
        $game->notify->messages = [];
        $state->actSelectActinDude($ownDude->Id);

        $reloadedOwn = $game->getCardObjectFromDb($ownDude->Id);
        Assert::instanceOf(Dude::class, $reloadedOwn, 'own dude');
        Assert::true(
            $reloadedOwn->hasCondition(Game::HIDING_IN_THE_SHADOWS_CONDITION),
            'own dude has Hiding in the Shadows condition'
        );

        $startedNotifs = array_values(array_filter(
            $game->notify->messages,
            static fn (array $m): bool => $m['type'] === 'condition24226Started'
        ));
        Assert::same(1, count($startedNotifs), 'condition24226Started emitted');
        Assert::same($ownDude->Id, (int) $startedNotifs[0]['args']['cardId'], 'notif targets own dude');
        Assert::same($card->getInjectCode(), $startedNotifs[0]['args']['card_inject_code'], 'card inject code included');
        Assert::same($reloadedOwn->getInjectCode(), $startedNotifs[0]['args']['dude_inject_code'], 'dude inject code included');
    }

    private function testHelperAllowsOwnControllerAndBlocksOpponentOnlyWhenProtected(): void
    {
        $game = $this->seedTwoPlayerGame();
        $card = $this->seedHandCard($game, 1);
        $protected = $this->seedDude($game, 1);
        $unprotected = $this->seedDude($game, 1);
        Action_24226::placeCondition24226($game, $protected, $card);

        Assert::true(
            $game->canOpposingShootoutAbilityAffectDude($protected, 1),
            'the protected dude\'s own controller can still use Shootout abilities on it'
        );
        Assert::false(
            $game->canOpposingShootoutAbilityAffectDude($protected, 2),
            'opponent is blocked from the protected dude'
        );
        Assert::true(
            $game->canOpposingShootoutAbilityAffectDude($unprotected, 2),
            'opponent can still affect an unprotected dude'
        );
    }

    private function testBlocksOpposingShootoutAbilitiesUntilNightfall(): void
    {
        $game = $this->seedTwoPlayerGame();
        $card = $this->seedHandCard($game, 1);
        $protectedDude = $this->seedDude($game, 1);
        $unprotectedDude = $this->seedDude($game, 1);
        $oppDude = $this->seedDude($game, 2, '24086'); // Dave (Huckster)

        // Stamp Hiding in the Shadows on protectedDude
        Action_24226::placeCondition24226($game, $protectedDude, $card);

        // Set up shootout: Player 1 (leader) has protectedDude + unprotectedDude; Player 2 (mark) has oppDude
        $game->globals->set(Game::SHOOTOUT_ACTIVE, 1);
        $game->globals->set(Game::SHOOTOUT_LOCATION, Game::LOCATION_TOWN_SQUARE);
        $game->globals->set(Game::SHOOTOUT_LEADER_PLAYER_ID, 1);
        $game->globals->set(Game::SHOOTOUT_MARK_PLAYER_ID, 2);
        $game->globals->set(Game::SHOOTOUT_LEADER_POSSE, json_encode([$protectedDude->Id, $unprotectedDude->Id]));
        $game->globals->set(Game::SHOOTOUT_MARK_POSSE, json_encode([$oppDude->Id]));

        // Soul Blast (_24181) attached to Player 2's dude
        $attachLoc = $game->getDudeAttachmentLocationName($oppDude->Id);
        $soulBlast = $game->createCardInLocation('24181', $attachLoc, 2, 2);
        Assert::instanceOf(_24181::class, $soulBlast, 'soul blast');
        $soulBlastAction = $soulBlast->getActions()[0];
        Assert::instanceOf(Action_24181::class, $soulBlastAction, 'soul blast action');

        // La Quema (_24145) attached to Player 2's dude
        $laQuema = $game->createCardInLocation('24145', $attachLoc, 2, 2);
        Assert::instanceOf(_24145::class, $laQuema, 'la quema');
        $laQuemaAction = $laQuema->getActions()[0];
        Assert::instanceOf(Action_24145::class, $laQuemaAction, 'la quema action');

        // Protected dude is excluded from opposing Shootout targets, unprotected dude remains targetable
        Assert::same([$unprotectedDude->Id], $soulBlastAction->getOpposingTargetIds($game, 2), 'Soul Blast skips protected dude');
        Assert::same([$unprotectedDude->Id], $laQuemaAction->getOpposingTargetDudeIds($game, 2), 'La Quema skips protected dude');

        // Trigger Nightfall refresh for Player 1 -> condition clears
        $game->notify->messages = [];
        $game->world->queueEvent(EventFactory::createNightfallRefreshEvent(1));
        $game->world->runEvents(true);

        $reloadedProtected = $game->getCardObjectFromDb($protectedDude->Id);
        Assert::instanceOf(Dude::class, $reloadedProtected, 'reloaded protected dude');
        Assert::false(
            $reloadedProtected->hasCondition(Game::HIDING_IN_THE_SHADOWS_CONDITION),
            'condition cleared at Nightfall'
        );

        $endedNotifs = array_values(array_filter(
            $game->notify->messages,
            static fn (array $m): bool => $m['type'] === 'condition24226Ended'
        ));
        Assert::same(1, count($endedNotifs), 'condition24226Ended emitted');
        Assert::same($protectedDude->Id, (int) $endedNotifs[0]['args']['cardId'], 'ended notif targets protected dude');

        // Both dudes are now targetable again
        Assert::same(
            [$protectedDude->Id, $unprotectedDude->Id],
            $soulBlastAction->getOpposingTargetIds($game, 2),
            'Soul Blast can target again after Nightfall'
        );
        Assert::same(
            [$protectedDude->Id, $unprotectedDude->Id],
            $laQuemaAction->getOpposingTargetDudeIds($game, 2),
            'La Quema can target again after Nightfall'
        );
    }
}
