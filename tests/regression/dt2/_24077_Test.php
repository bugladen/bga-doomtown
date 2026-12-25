<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Dt2;

use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\cards\actions\CardAction;
use Bga\Games\doomtown\cards\dt2\_24077;
use Bga\Games\doomtown\cards\dt2\actions\Action_24077;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\States\dt2\State_highNoon24077;

/**
 * _24077 Bass Reeves — Law Dogs cost reduction, cheatin' hand rank raise, Noon call out / boot.
 */
class _24077_Test extends TestCase
{
    public function name(): string
    {
        return '_24077 Bass Reeves';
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
        $game->globals->set(Game::PASS_COUNT, 0);
        $game->globals->set(Game::CALL_OUT_LEADER_ID, 0);
        $game->globals->set(Game::CALL_OUT_MARK_ID, 0);
        $game->globals->set(Game::CALL_OUT_MOVE_LEADER_SOURCE_ID, 0);
        $game->clearShootoutState();
        $game->activePlayerId = 1;
        $game->currentPlayerId = 1;
        $game->gamestate->transitions = [];
        $game->notify->messages = [];

        return $game;
    }

    private function putBass(FrameworkActionsGame $game, string $location, bool $booted = false): _24077
    {
        $bass = $game->createCardInLocation('24077', $location, 1, 1);
        Assert::instanceOf(_24077::class, $bass, 'Bass seeded');
        $bass->Booted = $booted;
        $bass->Bounty = 0;
        $game->updateCardObjectInDb($bass);
        $game->world->addCardToWorld($bass);

        return $bass;
    }

    private function putDude(
        FrameworkActionsGame $game,
        int $playerId,
        string $location,
        int $bounty = 0,
        bool $booted = false
    ): Dude {
        $dude = $game->createCardInLocation('24070', $location, $playerId, $playerId);
        Assert::true($dude instanceof Dude, 'dude seeded');
        $dude->Booted = $booted;
        $dude->Bounty = 0;
        $game->updateCardObjectInDb($dude);
        $game->world->addCardToWorld($dude);
        if ($bounty > 0) {
            $game->setBountyOnDude($dude, $bounty);
        }

        return $dude;
    }

    private function actionOf(_24077 $bass): Action_24077
    {
        foreach ($bass->getActions() as $action) {
            if ($action instanceof Action_24077) {
                return $action;
            }
        }
        Assert::true(false, 'Action_24077 missing');
        throw new \RuntimeException('unreachable');
    }

    private function seedOutfit(FrameworkActionsGame $game, int $playerId, string $code): void
    {
        $outfit = $game->createCardInLocation($code, $game->getPlayerHomeName($playerId), $playerId, $playerId);
        $game->players[$playerId]['outfit_card_id'] = $outfit->Id;
    }

    /**
     * @param list<array{0:string,1:int}> $faces
     */
    private function seedGamblingHand(FrameworkActionsGame $game, int $playerId, array $faces): void
    {
        $loc = $game->getPlayerGamblingHandName($playerId);
        $i = 1;
        foreach ($faces as [$suit, $rank]) {
            $card = $game->createCardInLocation('24095', $loc, $playerId, $playerId);
            $card->Suit = $suit;
            $card->Rank = $rank;
            $game->updateCardObjectInDb($card);
            $game->moveCard($card->Id, $loc, $i++, $card);
        }
    }

    /** Two sixes (Clubs + Spades): a legal hand. */
    private function legalFaces(): array
    {
        return [['Clubs', 6], ['Spades', 6], ['Hearts', 2], ['Diams', 3], ['Clubs', 4]];
    }

    /** Duplicate Clubs 6: a cheatin' hand. */
    private function cheatinFaces(): array
    {
        return [['Clubs', 6], ['Clubs', 6], ['Hearts', 6], ['Diams', 6], ['Hearts', 12]];
    }

    /**
     * Shootout with Bass's side as leader (player 1) and the opponent as mark (player 2).
     *
     * @param list<int> $leaderPosse
     * @param list<int> $markPosse
     */
    private function setupShootoutPosses(FrameworkActionsGame $game, array $leaderPosse, array $markPosse): void
    {
        $game->globals->set(Game::SHOOTOUT_ACTIVE, 1);
        $game->globals->set(Game::SHOOTOUT_LEADER_PLAYER_ID, 1);
        $game->globals->set(Game::SHOOTOUT_MARK_PLAYER_ID, 2);
        $game->globals->set(Game::SHOOTOUT_RESOLUTION_PASS_COUNT, 0);
        $game->globals->set(Game::SHOOTOUT_HAND_RANK_DELTAS, '{}');
        $game->globals->set(Game::SHOOTOUT_HAND_RANK_MODIFIED, '[]');
        $game->globals->set(Game::SHOOTOUT_LEADER_POSSE, json_encode(array_values($leaderPosse)));
        $game->globals->set(Game::SHOOTOUT_MARK_POSSE, json_encode(array_values($markPosse)));
    }

    public function tests(): array
    {
        return [
            'metadata: Stud, Deputy, Blessed 1, Noon action' => function () {
                $game = $this->game();
                $bass = $this->putBass($game, 'Home-1');
                Assert::same('Law Dogs', (string) $bass->Gang, 'gang');
                Assert::same('lawdogs', (string) $bass->GangCode, 'gang code');
                Assert::same(9, (int) $bass->Cost, 'printed cost');
                Assert::same(4, (int) $bass->Bullets, 'bullets');
                Assert::same(3, (int) $bass->Influence, 'influence');
                Assert::same(3, (int) $bass->Upkeep, 'upkeep');
                Assert::same('Stud', (string) $bass->Shooter, 'shooter');
                Assert::same(13, (int) $bass->Rank, 'rank');
                Assert::same('Spades', (string) $bass->Suit, 'suit');
                Assert::true(in_array('Deputy', $bass->Keywords, true), 'Deputy keyword');
                Assert::true(in_array('Blessed 1', $bass->Keywords, true), 'Blessed 1 keyword');
                Assert::instanceOf(Action_24077::class, $this->actionOf($bass), 'Noon action present');
                Assert::instanceOf(CardAction::class, $this->actionOf($bass), 'CardAction subclass');
                Assert::same(4024077, States::HIGH_NOON_24077, 'Noon state id');
            },

            'cost: Law Dogs outfit subtracts 1 per opposing wanted dude' => function () {
                $game = $this->game();
                $this->seedOutfit($game, 1, '24009');
                $bass = $game->createCardInLocation('24077', 'Hand-1', 1, 1);
                Assert::instanceOf(_24077::class, $bass, 'Bass in hand');
                $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, 1);
                $this->putDude($game, 2, 'Home-2', 2);

                Assert::same(7, $bass->getEffectiveCost($game, 1), '9 - 2 opposing wanted = 7');
            },

            'cost: opposing wanted edge notifies Law Dogs holder with updated handCostsChanged' => function () {
                $game = $this->game();
                $this->seedOutfit($game, 1, '24009');
                $bass = $game->createCardInLocation('24077', 'Hand-1', 1, 1);
                $opp = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, 0);

                $game->notify->messages = [];
                $game->setBountyOnDude($opp, 1);
                $game->world->runEvents(true);

                $p1Costs = array_values(array_filter(
                    $game->notifsOfType('handCostsChanged'),
                    static fn(array $m): bool => ($m['channel'] ?? '') === 'player:1'
                ));
                Assert::count(1, $p1Costs, 'Bass holder receives private handCostsChanged');
                $byId = [];
                foreach ($p1Costs[0]['args']['costs'] as $entry) {
                    $byId[(int) $entry['id']] = $entry['effectiveCost'];
                }
                Assert::same(8, $byId[$bass->Id], 'Bass cost in notify updated 9 → 8');

                $game->notify->messages = [];
                $game->setBountyOnDude($game->getCardObjectFromDb($opp->Id), 0);
                $game->world->runEvents(true);

                $p1Cleared = array_values(array_filter(
                    $game->notifsOfType('handCostsChanged'),
                    static fn(array $m): bool => ($m['channel'] ?? '') === 'player:1'
                ));
                Assert::count(1, $p1Cleared, 'Bass holder receives handCostsChanged on bounty clear');
                $clearedById = [];
                foreach ($p1Cleared[0]['args']['costs'] as $entry) {
                    $clearedById[(int) $entry['id']] = $entry['effectiveCost'];
                }
                Assert::true($clearedById[$bass->Id] === null, 'Bass cost clears back to printed (null)');
            },

            'cost: own wanted dudes do not reduce cost' => function () {
                $game = $this->game();
                $this->seedOutfit($game, 1, '24009');
                $bass = $game->createCardInLocation('24077', 'Hand-1', 1, 1);
                $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE, 2);

                Assert::same(9, $bass->getEffectiveCost($game, 1), 'own wanted ignored');
            },

            'cost: non-Law-Dogs outfit pays printed cost' => function () {
                $game = $this->game();
                $this->seedOutfit($game, 1, '24012');
                $bass = $game->createCardInLocation('24077', 'Hand-1', 1, 1);
                $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, 2);

                Assert::same(9, $bass->getEffectiveCost($game, 1), 'no Law Dogs discount');
            },

            'cost: floors at zero' => function () {
                $game = $this->game();
                $this->seedOutfit($game, 1, '24009');
                $bass = $game->createCardInLocation('24077', 'Hand-1', 1, 1);
                $bass->Cost = 1;
                $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, 1);
                $this->putDude($game, 2, 'Home-2', 1);

                Assert::same(0, $bass->getEffectiveCost($game, 1), 'floor 0');
            },

            'availability: no nearby wanted dude means unavailable' => function () {
                $game = $this->game();
                $bass = $this->putBass($game, 'Home-1');
                $this->putDude($game, 2, 'Home-2', 1);

                Assert::false($this->actionOf($bass)->isAvailableToPlayer(1, $game), 'distance two is not nearby');
            },

            'availability: booted Bass cannot act' => function () {
                $game = $this->game();
                $bass = $this->putBass($game, 'Home-1', true);
                $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, 1);

                Assert::false($this->actionOf($bass)->isAvailableToPlayer(1, $game), 'booted');
            },

            'availability: adjacent opposing wanted dude enables callout' => function () {
                $game = $this->game();
                $bass = $this->putBass($game, 'Home-1');
                $mark = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, 1);
                $action = $this->actionOf($bass);

                Assert::true($action->isAvailableToPlayer(1, $game), 'available');
                Assert::same([$mark->Id], $action->getCallOutTargetIds($game), 'callout target');
                Assert::same([$mark->Id], $action->getBootTargetIds($game), 'boot target');
            },

            'availability: own wanted dude is not a target for callout or boot' => function () {
                $game = $this->game();
                $bass = $this->putBass($game, 'Home-1');
                $this->putDude($game, 1, 'Home-1', 1);
                $action = $this->actionOf($bass);

                Assert::false($action->isAvailableToPlayer(1, $game), 'unavailable with only friendly wanted dude');
                Assert::same([], $action->getCallOutTargetIds($game), 'no callout on own dude');
                Assert::same([], $action->getBootTargetIds($game), 'no boot on own dude');
            },

            'availability: Bass is never his own target' => function () {
                $game = $this->game();
                $bass = $this->putBass($game, 'Home-1');
                $bass->Bounty = 2;
                $game->updateCardObjectInDb($bass);
                $game->world->addCardToWorld($bass);

                Assert::false($this->actionOf($bass)->isAvailableToPlayer(1, $game), 'self excluded');
            },

            'boot: nearby wanted dude is booted and Bass marks Used' => function () {
                $game = $this->game();
                $bass = $this->putBass($game, 'Home-1');
                $target = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, 1);
                $action = $this->actionOf($bass);

                $action->resolveBoot($game, $target->Id);

                Assert::true($game->getCardObjectFromDb($target->Id)->Booted, 'target booted');
                Assert::same(1, (int) $game->getCardObjectFromDb($target->Id)->Bounty, 'bounty unchanged');
                Assert::false($game->getCardObjectFromDb($bass->Id)->Booted, 'Bass stays unbooted');
                Assert::true($game->getCardObjectFromDb($bass->Id)->getActions()[0]->Used, 'Bass action Used');
                Assert::same(['next'], $game->gamestate->transitions, 'advances High Noon');
            },

            'boot: non-target dude is rejected' => function () {
                $game = $this->game();
                $bass = $this->putBass($game, 'Home-1');
                $own = $this->putDude($game, 1, 'Home-1', 1);
                $far = $this->putDude($game, 2, 'Home-2', 1);
                $action = $this->actionOf($bass);

                Assert::throws(
                    fn () => $action->resolveBoot($game, $own->Id),
                    'nearby unbooted wanted dude',
                    'friendly dude rejected'
                );
                Assert::throws(
                    fn () => $action->resolveBoot($game, $far->Id),
                    'nearby unbooted wanted dude',
                    'distance two rejected'
                );
            },

            'callout: unbooted mark stages globals and hands to respond' => function () {
                $game = $this->game();
                $bass = $this->putBass($game, 'Home-1');
                $mark = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, 1);
                $action = $this->actionOf($bass);

                $action->resolveCallOut($game, $mark->Id);

                Assert::same($bass->Id, (int) $game->globals->get(Game::CALL_OUT_LEADER_ID, 0), 'leader staged');
                Assert::same($mark->Id, (int) $game->globals->get(Game::CALL_OUT_MARK_ID, 0), 'mark staged');
                Assert::same(
                    $bass->Id,
                    (int) $game->globals->get(Game::CALL_OUT_MOVE_LEADER_SOURCE_ID, 0),
                    'adjacent move flag'
                );
                Assert::same(['callOutRespond'], $game->gamestate->transitions, 'to respond');
                Assert::same(2, $game->activePlayerId, 'mark controller responds');
                Assert::count(1, $game->notifsOfType('callOutIssued'), 'callOutIssued notif');
                Assert::true($game->getCardObjectFromDb($bass->Id)->getActions()[0]->Used, 'Bass action Used');
                Assert::false($game->getCardObjectFromDb($bass->Id)->Booted, 'Bass not booted at callout');
            },

            'callout: booted mark skips respond' => function () {
                $game = $this->game();
                $bass = $this->putBass($game, 'Home-1');
                $mark = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, 1, true);

                $this->actionOf($bass)->resolveCallOut($game, $mark->Id);

                Assert::same(['callOutAccept'], $game->gamestate->transitions, 'straight to accept');
            },

            'callout: opponent accept boots Bass and moves him to the adjacent mark location' => function () {
                $game = $this->game();
                $bass = $this->putBass($game, 'Home-1');
                $mark = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, 1);
                $this->actionOf($bass)->resolveCallOut($game, $mark->Id);

                $game->activePlayerId = 2;
                $game->currentPlayerId = 2;
                $game->gamestate->transitions = [];
                $game->actAcceptCallOut();
                Assert::same(['accept'], $game->gamestate->transitions, 'accept to shootout');

                $game->gamestate->transitions = [];
                $game->stShootoutBegin();

                $reloaded = $game->getCardObjectFromDb($bass->Id);
                Assert::true($reloaded->Booted, 'Bass booted by accepted callout');
                Assert::same(Game::LOCATION_TOWN_SQUARE, $reloaded->Location, 'Bass moved to mark location');
                Assert::same(1, (int) $game->globals->get(Game::SHOOTOUT_ACTIVE, 0), 'shootout started');
                Assert::count(1, $game->notifsOfType('cardBooted'), 'Bass boot notif');
                Assert::count(1, $game->notifsOfType('moveDude'), 'Bass move notif');
                Assert::same(0, (int) $game->globals->get(Game::CALL_OUT_MOVE_LEADER_SOURCE_ID, 0), 'flag consumed');
            },

            'callout: same-location accept leaves Bass unbooted and in place' => function () {
                $game = $this->game();
                $bass = $this->putBass($game, 'Home-1');
                $mark = $this->putDude($game, 2, 'Home-1', 1);
                $this->actionOf($bass)->resolveCallOut($game, $mark->Id);

                Assert::same(
                    0,
                    (int) $game->globals->get(Game::CALL_OUT_MOVE_LEADER_SOURCE_ID, 0),
                    'no move flag at same location'
                );

                $game->activePlayerId = 2;
                $game->currentPlayerId = 2;
                $game->actAcceptCallOut();
                $game->stShootoutBegin();

                $reloaded = $game->getCardObjectFromDb($bass->Id);
                Assert::false($reloaded->Booted, 'Bass not booted');
                Assert::same('Home-1', $reloaded->Location, 'Bass stays home');
            },

            'callout: refused callout does not boot or move Bass' => function () {
                $game = $this->game();
                $bass = $this->putBass($game, 'Home-1');
                $mark = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, 1);
                $this->actionOf($bass)->resolveCallOut($game, $mark->Id);

                $game->activePlayerId = 2;
                $game->currentPlayerId = 2;
                $game->gamestate->transitions = [];
                $game->actRefuseCallOut();

                $reloaded = $game->getCardObjectFromDb($bass->Id);
                Assert::false($reloaded->Booted, 'refuse: Bass not booted');
                Assert::same('Home-1', $reloaded->Location, 'refuse: Bass stays home');
                Assert::same(
                    0,
                    (int) $game->globals->get(Game::CALL_OUT_MOVE_LEADER_SOURCE_ID, 0),
                    'refuse: move flag cleared'
                );
            },

            'callout: rejects own dude, distant dude, and non-wanted dude' => function () {
                $game = $this->game();
                $bass = $this->putBass($game, 'Home-1');
                $own = $this->putDude($game, 1, Game::LOCATION_TOWN_SQUARE, 1);
                $far = $this->putDude($game, 2, 'Home-2', 1);
                $quiet = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, 0);
                $action = $this->actionOf($bass);

                Assert::throws(
                    fn () => $action->resolveCallOut($game, $own->Id),
                    'nearby opposing wanted dude',
                    'own dude rejected'
                );
                Assert::throws(
                    fn () => $action->resolveCallOut($game, $far->Id),
                    'nearby opposing wanted dude',
                    'distant dude rejected'
                );
                Assert::throws(
                    fn () => $action->resolveCallOut($game, $quiet->Id),
                    'nearby opposing wanted dude',
                    'non-wanted dude rejected'
                );
            },

            'callout: booted Bass cannot act' => function () {
                $game = $this->game();
                $bass = $this->putBass($game, 'Home-1', true);
                $mark = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, 1);

                Assert::throws(
                    fn () => $this->actionOf($bass)->resolveCallOut($game, $mark->Id),
                    'not available',
                    'booted Bass rejected'
                );
            },

            'state: confirm dispatches callout through the Noon state' => function () {
                $game = $this->game();
                $bass = $this->putBass($game, 'Home-1');
                $mark = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, 1);

                $state = new State_highNoon24077($game);
                $args = $state->getArgs();
                Assert::same($bass->Id, $args['sourceId'], 'sourceId');
                Assert::same([$mark->Id], $args['callOutDudeIds'], 'callOutDudeIds');
                Assert::same([$mark->Id], $args['bootDudeIds'], 'bootDudeIds');
                Assert::same([$mark->Id], $args['actinDudeIds'], 'actinDudeIds');

                $state->actConfirm24077($mark->Id, Action_24077::MODE_CALL_OUT);
                Assert::same(['callOutRespond'], $game->gamestate->transitions, 'callOut routed to respond');
            },

            'state: transitionToChosenNoonAction routes to the 24077 state' => function () {
                $game = $this->game();
                $bass = $this->putBass($game, 'Home-1');
                $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE, 1);

                $game->transitionToChosenNoonAction($this->actionOf($bass));
                Assert::same(['24077'], $game->gamestate->transitions, 'routes to 24077');
            },

            'hand rank: cheatin opponent reveal raises Bass hand rank by 1' => function () {
                $game = $this->game();
                $bass = $this->putBass($game, Game::LOCATION_TOWN_SQUARE);
                $opp = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE);
                $this->setupShootoutPosses($game, [$bass->Id], [$opp->Id]);
                $this->seedGamblingHand($game, 1, $this->legalFaces());
                $this->seedGamblingHand($game, 2, $this->cheatinFaces());

                $game->stShootoutReveal();

                Assert::same(1, $game->getShootoutHandRankDelta(1), 'Bass side delta');
                Assert::same(0, $game->getShootoutHandRankDelta(2), 'opponent delta');
            },

            'hand rank: no raise when Bass side is also cheatin' => function () {
                $game = $this->game();
                $bass = $this->putBass($game, Game::LOCATION_TOWN_SQUARE);
                $opp = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE);
                $this->setupShootoutPosses($game, [$bass->Id], [$opp->Id]);
                $this->seedGamblingHand($game, 1, $this->cheatinFaces());
                $this->seedGamblingHand($game, 2, $this->cheatinFaces());

                $game->stShootoutReveal();

                Assert::same(0, $game->getShootoutHandRankDelta(1), 'no raise when own hand cheatin');
            },

            'hand rank: no raise when opponent reveals a legal hand' => function () {
                $game = $this->game();
                $bass = $this->putBass($game, Game::LOCATION_TOWN_SQUARE);
                $opp = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE);
                $this->setupShootoutPosses($game, [$bass->Id], [$opp->Id]);
                $this->seedGamblingHand($game, 1, $this->legalFaces());
                $this->seedGamblingHand($game, 2, $this->legalFaces());

                $game->stShootoutReveal();

                Assert::same(0, $game->getShootoutHandRankDelta(1), 'legal opponent: no raise');
            },

            'hand rank: no raise when Bass is not in the shootout posse' => function () {
                $game = $this->game();
                $bass = $this->putBass($game, 'Home-1');
                $opp = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE);
                $this->setupShootoutPosses($game, [], [$opp->Id]);
                $this->seedGamblingHand($game, 1, $this->legalFaces());
                $this->seedGamblingHand($game, 2, $this->cheatinFaces());

                $game->stShootoutReveal();

                Assert::same(0, $game->getShootoutHandRankDelta(1), 'Bass not in posse: no raise');
            },

            'hand rank: cheatin own-side reveal does not raise own rank' => function () {
                $game = $this->game();
                $bass = $this->putBass($game, Game::LOCATION_TOWN_SQUARE);
                $opp = $this->putDude($game, 2, Game::LOCATION_TOWN_SQUARE);
                $this->setupShootoutPosses($game, [$bass->Id], [$opp->Id]);
                $this->seedGamblingHand($game, 1, $this->cheatinFaces());
                $this->seedGamblingHand($game, 2, $this->legalFaces());

                $game->stShootoutReveal();

                Assert::same(0, $game->getShootoutHandRankDelta(1), 'own cheatin is not a bonus');
            },
        ];
    }
}
