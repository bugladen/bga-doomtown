<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Framework;

use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\PokerHand;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\TestCase;
use Bga\Games\doomtown\world\events\Event;
use Bga\Games\doomtown\world\events\EventChangeActivePlayer;
use Bga\Games\doomtown\world\events\EventCheatinHand;
use Bga\Games\doomtown\world\events\EventGamblinPhaseBegin;
use Bga\Games\doomtown\world\events\EventGamblinPhaseEnd;
use Bga\Games\doomtown\world\events\EventGamblinResolution;
use Bga\Games\doomtown\world\events\EventNewDay;
use Bga\Games\doomtown\world\events\EventProductionPhaseBegin;
use Bga\Games\doomtown\world\events\EventProductionPhaseEnd;
use Bga\Games\doomtown\world\events\EventTableSetup;
use Bga\Games\doomtown\world\events\EventTransition;
use Bga\Games\doomtown\world\events\EventActionUsed;
use Bga\Games\doomtown\world\events\EventCardBooted;
use Bga\Games\doomtown\world\events\EventCardDiscardedFromPlay;
use Bga\Games\doomtown\world\events\EventCardUnbooted;
use Bga\Games\doomtown\world\events\EventDudeAced;
use Bga\Games\doomtown\world\events\EventDudeDiscarded;
use Bga\Games\doomtown\world\events\EventDudeJoinedPosse;
use Bga\Games\doomtown\world\events\EventHighNoonBegin;
use Bga\Games\doomtown\world\events\EventHighNoonEnd;
use Bga\Games\doomtown\world\events\EventNightfallBegin;
use Bga\Games\doomtown\world\events\EventNightfallEnd;
use Bga\Games\doomtown\world\events\EventNightfallHandRefilled;
use Bga\Games\doomtown\world\events\EventNightfallRefresh;
use Bga\Games\doomtown\world\events\EventSundownBegin;
use Bga\Games\doomtown\world\events\EventSundownEnd;
use Bga\Games\doomtown\world\events\EventUpkeepPhaseBegin;
use Bga\Games\doomtown\world\events\EventUpkeepPhaseEnd;

class EventFactory_Test extends TestCase
{
    public function name(): string
    {
        return 'EventFactory';
    }

    public function tests(): array
    {
        return [
            'createChangeActivePlayerEvent' => function () {
                $event = EventFactory::createChangeActivePlayerEvent(7);
                Assert::instanceOf(EventChangeActivePlayer::class, $event, 'type');
                Assert::same(7, $event->playerId, 'player');
            },

            'createTransitionEvent' => function () {
                $event = EventFactory::createTransitionEvent(1, 99, 'go', 'internal');
                Assert::instanceOf(EventTransition::class, $event, 'type');
                Assert::same(1, $event->playerId, 'player');
                Assert::same(99, $event->sourceId, 'source');
                Assert::same('go', $event->transition, 'transition');
                Assert::same('internal', $event->internalId, 'internal');
            },

            'createReactionTransitionEvent sets reaction priority' => function () {
                $event = EventFactory::createReactionTransitionEvent(2, 10, 'react-a');
                Assert::same('reaction', $event->transition, 'transition');
                Assert::same(Event::REACTION_PRIORITY, $event->priority, 'priority');
                Assert::same('react-a', $event->internalId, 'internal');
                Assert::same(0, $event->contextId, 'default context');
            },

            'createReactionTransitionEvent carries per-trigger contextId' => function () {
                $event = EventFactory::createReactionTransitionEvent(2, 10, 'react-a', 82);
                Assert::same(82, $event->contextId, 'dude id');
            },

            'createTableSetupEvent' => function () {
                Assert::instanceOf(
                    EventTableSetup::class,
                    EventFactory::createTableSetupEvent(),
                    'type'
                );
            },

            'createNewDayEvent' => function () {
                $event = EventFactory::createNewDayEvent(3);
                Assert::instanceOf(EventNewDay::class, $event, 'type');
                Assert::same(3, $event->dayNumber, 'day');
            },

            'createGamblinPhaseBeginEvent' => function () {
                Assert::instanceOf(
                    EventGamblinPhaseBegin::class,
                    EventFactory::createGamblinPhaseBeginEvent(),
                    'type'
                );
            },

            'createGamblinResolutionEvent' => function () {
                $event = EventFactory::createGamblinResolutionEvent(4, [4 => 1, 9 => 2]);
                Assert::instanceOf(EventGamblinResolution::class, $event, 'type');
                Assert::same(4, $event->dealerId, 'dealer');
                Assert::same([4 => 1, 9 => 2], $event->handRanks, 'ranks');
            },

            'createCheatinHandEvent' => function () {
                $event = EventFactory::createCheatinHandEvent(9, PokerHand::RANK_FOUR_OF_A_KIND);
                Assert::instanceOf(EventCheatinHand::class, $event, 'type');
                Assert::same(9, $event->playerId, 'player');
                Assert::same(PokerHand::RANK_FOUR_OF_A_KIND, $event->handRank, 'rank');
            },

            'createGamblinPhaseEndEvent' => function () {
                Assert::instanceOf(
                    EventGamblinPhaseEnd::class,
                    EventFactory::createGamblinPhaseEndEvent(),
                    'type'
                );
            },

            'createProductionPhaseBeginEvent' => function () {
                Assert::instanceOf(
                    EventProductionPhaseBegin::class,
                    EventFactory::createProductionPhaseBeginEvent(),
                    'type'
                );
            },

            'createProductionPhaseEndEvent' => function () {
                Assert::instanceOf(
                    EventProductionPhaseEnd::class,
                    EventFactory::createProductionPhaseEndEvent(),
                    'type'
                );
            },

            'createUpkeepPhaseBeginEvent' => function () {
                Assert::instanceOf(
                    EventUpkeepPhaseBegin::class,
                    EventFactory::createUpkeepPhaseBeginEvent(),
                    'type'
                );
            },

            'createUpkeepPhaseEndEvent' => function () {
                Assert::instanceOf(
                    EventUpkeepPhaseEnd::class,
                    EventFactory::createUpkeepPhaseEndEvent(),
                    'type'
                );
            },

            'createHighNoonBeginEvent' => function () {
                Assert::instanceOf(
                    EventHighNoonBegin::class,
                    EventFactory::createHighNoonBeginEvent(),
                    'type'
                );
            },

            'createHighNoonEndEvent' => function () {
                Assert::instanceOf(
                    EventHighNoonEnd::class,
                    EventFactory::createHighNoonEndEvent(),
                    'type'
                );
            },

            'createSundownBeginEvent' => function () {
                Assert::instanceOf(
                    EventSundownBegin::class,
                    EventFactory::createSundownBeginEvent(),
                    'type'
                );
            },

            'createSundownEndEvent' => function () {
                Assert::instanceOf(
                    EventSundownEnd::class,
                    EventFactory::createSundownEndEvent(),
                    'type'
                );
            },

            'createNightfallBeginEvent' => function () {
                Assert::instanceOf(
                    EventNightfallBegin::class,
                    EventFactory::createNightfallBeginEvent(),
                    'type'
                );
            },

            'createNightfallEndEvent' => function () {
                Assert::instanceOf(
                    EventNightfallEnd::class,
                    EventFactory::createNightfallEndEvent(),
                    'type'
                );
            },

            'createNightfallHandRefilledEvent' => function () {
                $event = EventFactory::createNightfallHandRefilledEvent(7);
                Assert::instanceOf(EventNightfallHandRefilled::class, $event, 'type');
                Assert::same(7, $event->playerId, 'player');
            },

            'createNightfallRefreshEvent' => function () {
                $event = EventFactory::createNightfallRefreshEvent(3);
                Assert::instanceOf(EventNightfallRefresh::class, $event, 'type');
                Assert::same(3, $event->playerId, 'player');
            },

            'createCardDiscardedFromPlayEvent' => function () {
                $event = EventFactory::createCardDiscardedFromPlayEvent(7, 42, 'Home-7', 0, false);
                Assert::instanceOf(EventCardDiscardedFromPlay::class, $event, 'type');
                Assert::same(7, $event->ownerId, 'owner');
                Assert::same(42, $event->cardId, 'card');
                Assert::same('Home-7', $event->fromLocation, 'from');
                Assert::true($event->runEventHubAfterCards, 'hub after cards');
            },

            'createDudeDiscardedEvent' => function () {
                $event = EventFactory::createDudeDiscardedEvent(7, 42, 'Home-7', 3, true);
                Assert::instanceOf(EventDudeDiscarded::class, $event, 'type');
                Assert::same(7, $event->ownerId, 'owner');
                Assert::same(42, $event->dudeId, 'dude');
                Assert::same('Home-7', $event->fromLocation, 'from');
                Assert::same(3, $event->sourceId, 'source');
                Assert::true($event->asEffect, 'asEffect');
                Assert::true($event->runEventHubAfterCards, 'hub after cards');
            },

            'createDudeAcedEvent' => function () {
                $event = EventFactory::createDudeAcedEvent(5, 99, 'Town Square', 0, false);
                Assert::instanceOf(EventDudeAced::class, $event, 'type');
                Assert::same(5, $event->ownerId, 'owner');
                Assert::same(99, $event->dudeId, 'dude');
                Assert::same('Town Square', $event->fromLocation, 'from');
                Assert::true($event->runEventHubAfterCards, 'hub after cards');
            },

            'createDudeBecameWantedEvent' => function () {
                $event = EventFactory::createDudeBecameWantedEvent(42, 7, 1, 9);
                Assert::instanceOf(\Bga\Games\doomtown\world\events\EventDudeBecameWanted::class, $event, 'type');
                Assert::same(42, $event->dudeId, 'dude');
                Assert::same(7, $event->controllerId, 'controller');
                Assert::same(1, $event->bounty, 'bounty');
                Assert::same(9, $event->sourceId, 'source');
                Assert::true($event->runEventHubAfterCards, 'hub after cards');
            },

            'createDudeNoLongerWantedEvent' => function () {
                $event = EventFactory::createDudeNoLongerWantedEvent(42, 7, 3);
                Assert::instanceOf(\Bga\Games\doomtown\world\events\EventDudeNoLongerWanted::class, $event, 'type');
                Assert::same(42, $event->dudeId, 'dude');
                Assert::same(7, $event->controllerId, 'controller');
                Assert::same(3, $event->bounty, 'lost bounty');
                Assert::same(0, $event->sourceId, 'default source');
                Assert::true($event->runEventHubAfterCards, 'hub after cards');
            },

            'createDudeKeywordChangedEvent' => function () {
                $event = EventFactory::createDudeKeywordChangedEvent(42, 7, 'Huckster', null, 2, 9);
                Assert::instanceOf(\Bga\Games\doomtown\world\events\EventDudeKeywordChanged::class, $event, 'type');
                Assert::same(42, $event->dudeId, 'dude');
                Assert::same(7, $event->controllerId, 'controller');
                Assert::same('Huckster', $event->keyword, 'keyword');
                Assert::same(null, $event->previousRating, 'was absent');
                Assert::same(2, $event->rating, 'new rating');
                Assert::same(9, $event->sourceId, 'source');
                Assert::true($event->runEventHubAfterCards, 'hub after cards');
            },

            'createDudeBountyChangedEvent' => function () {
                $event = EventFactory::createDudeBountyChangedEvent(42, 7, 1, 3, 9);
                Assert::instanceOf(\Bga\Games\doomtown\world\events\EventDudeBountyChanged::class, $event, 'type');
                Assert::same(42, $event->dudeId, 'dude');
                Assert::same(7, $event->controllerId, 'controller');
                Assert::same(1, $event->previousBounty, 'previous');
                Assert::same(3, $event->bounty, 'new bounty');
                Assert::same(9, $event->sourceId, 'source');
                Assert::true($event->runEventHubAfterCards, 'hub after cards');
            },

            'createCardControlChangedEvent' => function () {
                $event = EventFactory::createCardControlChangedEvent(42, 7, 0, 2, 9);
                Assert::instanceOf(\Bga\Games\doomtown\world\events\EventCardControlChanged::class, $event, 'type');
                Assert::same(42, $event->cardId, 'card');
                Assert::same(7, $event->controllerId, 'controller');
                Assert::same(0, $event->previousControl, 'previous');
                Assert::same(2, $event->control, 'new control');
                Assert::same(9, $event->sourceId, 'source');
                Assert::true($event->runEventHubAfterCards, 'hub after cards');
            },

            'createCardProductionChangedEvent' => function () {
                $event = EventFactory::createCardProductionChangedEvent(42, 7, 1, 3, 9);
                Assert::instanceOf(\Bga\Games\doomtown\world\events\EventCardProductionChanged::class, $event, 'type');
                Assert::same(42, $event->cardId, 'card');
                Assert::same(7, $event->controllerId, 'controller');
                Assert::same(1, $event->previousProduction, 'previous');
                Assert::same(3, $event->production, 'new production');
                Assert::same(9, $event->sourceId, 'source');
                Assert::true($event->runEventHubAfterCards, 'hub after cards');
            },

            'createCardInfluenceChangedEvent' => function () {
                $event = EventFactory::createCardInfluenceChangedEvent(42, 7, 1, 3, 9);
                Assert::instanceOf(\Bga\Games\doomtown\world\events\EventCardInfluenceChanged::class, $event, 'type');
                Assert::same(42, $event->cardId, 'card');
                Assert::same(7, $event->controllerId, 'controller');
                Assert::same(1, $event->previousInfluence, 'previous');
                Assert::same(3, $event->influence, 'new influence');
                Assert::same(9, $event->sourceId, 'source');
                Assert::true($event->runEventHubAfterCards, 'hub after cards');
            },

            'createCardInfluenceReducingEvent' => function () {
                $event = EventFactory::createCardInfluenceReducingEvent(42, 7, 3, 9, 1);
                Assert::instanceOf(\Bga\Games\doomtown\world\events\EventCardInfluenceReducing::class, $event, 'type');
                Assert::same(42, $event->cardId, 'card');
                Assert::same(7, $event->controllerId, 'controller');
                Assert::same(3, $event->playerId, 'ability controller');
                Assert::same(9, $event->sourceId, 'source');
                Assert::same(1, $event->amount, 'amount');
            },

            'createCardBulletsChangedEvent' => function () {
                $event = EventFactory::createCardBulletsChangedEvent(42, 7, 1, 3, 9);
                Assert::instanceOf(\Bga\Games\doomtown\world\events\EventCardBulletsChanged::class, $event, 'type');
                Assert::same(42, $event->cardId, 'card');
                Assert::same(7, $event->controllerId, 'controller');
                Assert::same(1, $event->previousBullets, 'previous');
                Assert::same(3, $event->bullets, 'new bullets');
                Assert::same(9, $event->sourceId, 'source');
                Assert::true($event->runEventHubAfterCards, 'hub after cards');
            },

            'createCardBulletTypeChangedEvent' => function () {
                $event = EventFactory::createCardBulletTypeChangedEvent(42, 7, 'Draw', 'Stud', 9);
                Assert::instanceOf(\Bga\Games\doomtown\world\events\EventCardBulletTypeChanged::class, $event, 'type');
                Assert::same(42, $event->cardId, 'card');
                Assert::same(7, $event->controllerId, 'controller');
                Assert::same('Draw', $event->previousBulletType, 'previous');
                Assert::same('Stud', $event->bulletType, 'new type');
                Assert::same(9, $event->sourceId, 'source');
                Assert::false($event->shootoutOnly, 'permanent default');
                Assert::true($event->runEventHubAfterCards, 'hub after cards');

                $shootout = EventFactory::createCardBulletTypeChangedEvent(42, 7, 'Draw', 'Stud', 9, true);
                Assert::true($shootout->shootoutOnly, 'shootout override');
            },

            'createCardValueChangedEvent' => function () {
                $event = EventFactory::createCardValueChangedEvent(42, 7, 5, 8, 9);
                Assert::instanceOf(\Bga\Games\doomtown\world\events\EventCardValueChanged::class, $event, 'type');
                Assert::same(42, $event->cardId, 'card');
                Assert::same(7, $event->controllerId, 'controller');
                Assert::same(5, $event->previousValue, 'previous');
                Assert::same(8, $event->value, 'new value');
                Assert::same(9, $event->sourceId, 'source');
                Assert::true($event->runEventHubAfterCards, 'hub after cards');
            },

            'createDudeJoinedPosseEvent' => function () {
                $event = EventFactory::createDudeJoinedPosseEvent(42, 7, 'leader', 'shootout');
                Assert::instanceOf(EventDudeJoinedPosse::class, $event, 'type');
                Assert::same(42, $event->dudeId, 'dude');
                Assert::same(7, $event->playerId, 'player');
                Assert::same('leader', $event->side, 'side');
                Assert::same('shootout', $event->context, 'context');
                Assert::false($event->runEventHubAfterCards, 'card-owned effect');
            },

            'createHexCastResolvedEvent' => function () {
                $event = EventFactory::createHexCastResolvedEvent(3, 86, 181, true, 6);
                Assert::instanceOf(\Bga\Games\doomtown\world\events\EventHexCastResolved::class, $event, 'type');
                Assert::same(3, $event->playerId, 'player');
                Assert::same(86, $event->dudeId, 'dude');
                Assert::same(181, $event->hexId, 'hex');
                Assert::true($event->success, 'success');
                Assert::same(6, $event->margin, 'margin');
                Assert::false($event->runEventHubAfterCards, 'card-owned react');
            },

            'createJobAnnouncedEvent' => function () {
                $event = EventFactory::createJobAnnouncedEvent(3, 77, 24216, 'act-1');
                Assert::instanceOf(\Bga\Games\doomtown\world\events\EventJobAnnounced::class, $event, 'type');
                Assert::same(3, $event->playerId, 'player');
                Assert::same(77, $event->leaderId, 'leader');
                Assert::same(24216, $event->cardId, 'card');
                Assert::same('act-1', $event->actionId, 'action');
                Assert::same(3, $event->getPlayerId(), 'getPlayerId');
                Assert::false($event->runEventHubAfterCards, 'card-owned react');
            },

            'createJobSucceededEvent' => function () {
                $event = EventFactory::createJobSucceededEvent(3, 77, 88, 24216, 'act-1');
                Assert::instanceOf(\Bga\Games\doomtown\world\events\EventJobSucceeded::class, $event, 'type');
                Assert::same(3, $event->playerId, 'player');
                Assert::same(77, $event->leaderId, 'leader');
                Assert::same(88, $event->markId, 'mark');
                Assert::same(24216, $event->cardId, 'card');
                Assert::same('act-1', $event->actionId, 'action');
                Assert::same(3, $event->getPlayerId(), 'getPlayerId');
                Assert::false($event->runEventHubAfterCards, 'card-owned react');
            },

            'createShootoutEndedEvent' => function () {
                $event = EventFactory::createShootoutEndedEvent('Town Square', 1, 2, true, true);
                Assert::instanceOf(\Bga\Games\doomtown\world\events\EventShootoutEnded::class, $event, 'type');
                Assert::same('Town Square', $event->location, 'location');
                Assert::same(1, $event->leaderPlayerId, 'leader');
                Assert::same(2, $event->markPlayerId, 'mark');
                Assert::true($event->isJob, 'isJob');
                Assert::true($event->leaderWon, 'leaderWon');
                Assert::false($event->runEventHubAfterCards, 'card-owned react');
            },

            'createDrawHandsExchangedEvent' => function () {
                $event = EventFactory::createDrawHandsExchangedEvent(1, 2, 55, true);
                Assert::instanceOf(\Bga\Games\doomtown\world\events\EventDrawHandsExchanged::class, $event, 'type');
                Assert::same(1, $event->playerId, 'player');
                Assert::same(2, $event->otherPlayerId, 'other player');
                Assert::same(55, $event->sourceCardId, 'sourceCardId');
                Assert::true($event->lowball, 'lowball');
                Assert::true($event->runEventHubAfterCards, 'hub after cards');
            },

            'createDrawHandCardsReplacedEvent' => function () {
                $event = EventFactory::createDrawHandCardsReplacedEvent(2, 55, true, [11, 12], [21, 22]);
                Assert::instanceOf(\Bga\Games\doomtown\world\events\EventDrawHandCardsReplaced::class, $event, 'type');
                Assert::same(2, $event->playerId, 'player');
                Assert::same(55, $event->sourceCardId, 'sourceCardId');
                Assert::true($event->lowball, 'lowball');
                Assert::same([11, 12], $event->discardedCardIds, 'discarded');
                Assert::same([21, 22], $event->drawnCardIds, 'drawn');
                Assert::true($event->runEventHubAfterCards, 'hub after cards');
            },

            'createShootoutHandRankChangedEvent' => function () {
                $event = EventFactory::createShootoutHandRankChangedEvent(1, 2, 4, 2, 55);
                Assert::instanceOf(\Bga\Games\doomtown\world\events\EventShootoutHandRankChanged::class, $event, 'type');
                Assert::same(1, $event->playerId, 'player');
                Assert::same(2, $event->oldRank, 'oldRank');
                Assert::same(4, $event->newRank, 'newRank');
                Assert::same(2, $event->delta, 'delta');
                Assert::same(55, $event->sourceCardId, 'sourceCardId');
                Assert::true($event->runEventHubAfterCards, 'hub after cards');
            },

            'createCardBootedEvent' => function () {
                $event = EventFactory::createCardBootedEvent(3, 88, 9, 'ability');
                Assert::instanceOf(EventCardBooted::class, $event, 'type');
                Assert::same(3, $event->playerId, 'player');
                Assert::same(88, $event->cardId, 'card');
                Assert::same(9, $event->sourceId, 'source');
                Assert::same('ability', $event->abilityId, 'ability');
                Assert::true($event->runEventHubAfterCards, 'hub after cards');
            },

            'createCardUnbootedEvent' => function () {
                $event = EventFactory::createCardUnbootedEvent(2, 55);
                Assert::instanceOf(EventCardUnbooted::class, $event, 'type');
                Assert::same(2, $event->playerId, 'player');
                Assert::same(55, $event->cardId, 'card');
                Assert::true($event->runEventHubAfterCards, 'hub after cards');
            },

            'createActionUsedEvent' => function () {
                $event = EventFactory::createActionUsedEvent(3, 88, '88_Action_24012', true);
                Assert::instanceOf(EventActionUsed::class, $event, 'type');
                Assert::same(3, $event->playerId, 'player');
                Assert::same(88, $event->ownerId, 'owner');
                Assert::same('88_Action_24012', $event->actionId, 'action');
                Assert::true($event->used, 'used');
                Assert::true($event->runEventHubAfterCards, 'hub after cards');
            },
        ];
    }
}
