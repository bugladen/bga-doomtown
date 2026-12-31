<?php
/**
 *------
 * BGA framework: Gregory Isabelli & Emmanuel Colin & BoardGameArena
 * doomtown implementation : © BugLaden
 *
 * This code has been produced on the BGA studio platform for use on http://boardgamearena.com.
 * See http://en.boardgamearena.com/#!doc/Studio for more information.
 * -----
 *
 * EventFactory.php
 *
 * Typed constructors for World events. Prefer these over raw World::createEvent
 * so callers set fields in one place.
 *
 */
declare(strict_types=1);

namespace Bga\Games\doomtown;

use Bga\Games\doomtown\world\Events;
use Bga\Games\doomtown\world\events\Event;
use Bga\Games\doomtown\world\events\EventActionTriggered;
use Bga\Games\doomtown\world\events\EventActionUsed;
use Bga\Games\doomtown\world\events\EventCardBooted;
use Bga\Games\doomtown\world\events\EventCardDiscardedFromPlay;
use Bga\Games\doomtown\world\events\EventCardEnteredPlay;
use Bga\Games\doomtown\world\events\EventCardUnbooted;
use Bga\Games\doomtown\world\events\EventDudeAced;
use Bga\Games\doomtown\world\events\EventDudeBecameWanted;
use Bga\Games\doomtown\world\events\EventDudeBountyChanged;
use Bga\Games\doomtown\world\events\EventDudeKeywordChanged;
use Bga\Games\doomtown\world\events\EventCardBulletsChanged;
use Bga\Games\doomtown\world\events\EventCardBulletTypeChanged;
use Bga\Games\doomtown\world\events\EventCardControlChanged;
use Bga\Games\doomtown\world\events\EventCardProductionChanged;
use Bga\Games\doomtown\world\events\EventCardInfluenceChanged;
use Bga\Games\doomtown\world\events\EventCardInfluenceReducing;
use Bga\Games\doomtown\world\events\EventCardValueChanged;
use Bga\Games\doomtown\world\events\EventDudeDiscarded;
use Bga\Games\doomtown\world\events\EventDudeNoLongerWanted;
use Bga\Games\doomtown\world\events\EventDudeJoinedPosse;
use Bga\Games\doomtown\world\events\EventHexCastResolved;
use Bga\Games\doomtown\world\events\EventJobAnnounced;
use Bga\Games\doomtown\world\events\EventJobSucceeded;
use Bga\Games\doomtown\world\events\EventShootoutEnded;
use Bga\Games\doomtown\world\events\EventShootoutHandRankChanged;
use Bga\Games\doomtown\world\events\EventDrawHandCardsReplaced;
use Bga\Games\doomtown\world\events\EventDrawHandsExchanged;
use Bga\Games\doomtown\world\events\EventShootoutStarted;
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

class EventFactory
{
    private static function createEvent(string $eventName): Event
    {
        $className = "\\Bga\\Games\\doomtown\\world\\events\\{$eventName}";
        /** @var Event $event */
        $event = new $className();
        return $event;
    }

    public static function createChangeActivePlayerEvent(int $playerId): EventChangeActivePlayer
    {
        $event = self::createEvent(Events::ChangeActivePlayer);
        if ($event instanceof EventChangeActivePlayer) {
            $event->playerId = $playerId;
        }

        return $event;
    }

    public static function createTransitionEvent(
        int $playerId,
        int $sourceId,
        string $transitionName,
        string $internalId = ''
    ): EventTransition {
        $transition = self::createEvent(Events::Transition);
        if ($transition instanceof EventTransition) {
            $transition->playerId = $playerId;
            $transition->sourceId = $sourceId;
            $transition->transition = $transitionName;
            $transition->internalId = $internalId;
        }

        return $transition;
    }

    /**
     * @param int $contextId Optional per-trigger payload (e.g. the dude whose bounty increased).
     */
    public static function createReactionTransitionEvent(
        int $playerId,
        int $sourceId,
        string $internalId,
        int $contextId = 0
    ): EventTransition {
        $transition = self::createEvent(Events::Transition);
        if ($transition instanceof EventTransition) {
            $transition->playerId = $playerId;
            $transition->sourceId = $sourceId;
            $transition->internalId = $internalId;
            $transition->contextId = $contextId;
            $transition->transition = 'reaction';
            $transition->priority = Event::REACTION_PRIORITY;
        }

        return $transition;
    }

    public static function createTableSetupEvent(): EventTableSetup
    {
        $event = self::createEvent(Events::TableSetup);
        if ($event instanceof EventTableSetup) {
        }

        return $event;
    }

    public static function createNewDayEvent(int $dayNumber): EventNewDay
    {
        $event = self::createEvent(Events::NewDay);
        if ($event instanceof EventNewDay) {
            $event->dayNumber = $dayNumber;
        }

        return $event;
    }

    public static function createGamblinPhaseBeginEvent(): EventGamblinPhaseBegin
    {
        $event = self::createEvent(Events::GamblinPhaseBegin);
        if ($event instanceof EventGamblinPhaseBegin) {
        }

        return $event;
    }

    /**
     * @param array<int, int> $handRanks playerId => DT2e hand rank (1–11)
     */
    public static function createGamblinResolutionEvent(int $dealerId, array $handRanks = []): EventGamblinResolution
    {
        $event = self::createEvent(Events::GamblinResolution);
        if ($event instanceof EventGamblinResolution) {
            $event->dealerId = $dealerId;
            $event->handRanks = $handRanks;
        }

        return $event;
    }

    public static function createCheatinHandEvent(int $playerId, int $handRank = 0): EventCheatinHand
    {
        $event = self::createEvent(Events::CheatinHand);
        if ($event instanceof EventCheatinHand) {
            $event->playerId = $playerId;
            $event->handRank = $handRank;
        }

        return $event;
    }

    public static function createGamblinPhaseEndEvent(): EventGamblinPhaseEnd
    {
        $event = self::createEvent(Events::GamblinPhaseEnd);
        if ($event instanceof EventGamblinPhaseEnd) {
        }

        return $event;
    }

    public static function createProductionPhaseBeginEvent(): EventProductionPhaseBegin
    {
        $event = self::createEvent(Events::ProductionPhaseBegin);
        if ($event instanceof EventProductionPhaseBegin) {
        }

        return $event;
    }

    public static function createProductionPhaseEndEvent(): EventProductionPhaseEnd
    {
        $event = self::createEvent(Events::ProductionPhaseEnd);
        if ($event instanceof EventProductionPhaseEnd) {
        }

        return $event;
    }

    public static function createUpkeepPhaseBeginEvent(): EventUpkeepPhaseBegin
    {
        $event = self::createEvent(Events::UpkeepPhaseBegin);
        if ($event instanceof EventUpkeepPhaseBegin) {
        }

        return $event;
    }

    public static function createUpkeepPhaseEndEvent(): EventUpkeepPhaseEnd
    {
        $event = self::createEvent(Events::UpkeepPhaseEnd);
        if ($event instanceof EventUpkeepPhaseEnd) {
        }

        return $event;
    }

    public static function createHighNoonBeginEvent(): EventHighNoonBegin
    {
        $event = self::createEvent(Events::HighNoonBegin);
        if ($event instanceof EventHighNoonBegin) {
        }

        return $event;
    }

    public static function createHighNoonEndEvent(): EventHighNoonEnd
    {
        $event = self::createEvent(Events::HighNoonEnd);
        if ($event instanceof EventHighNoonEnd) {
        }

        return $event;
    }

    public static function createSundownBeginEvent(): EventSundownBegin
    {
        $event = self::createEvent(Events::SundownBegin);
        if ($event instanceof EventSundownBegin) {
        }

        return $event;
    }

    public static function createSundownEndEvent(): EventSundownEnd
    {
        $event = self::createEvent(Events::SundownEnd);
        if ($event instanceof EventSundownEnd) {
        }

        return $event;
    }

    public static function createNightfallBeginEvent(): EventNightfallBegin
    {
        $event = self::createEvent(Events::NightfallBegin);
        if ($event instanceof EventNightfallBegin) {
        }

        return $event;
    }

    public static function createNightfallEndEvent(): EventNightfallEnd
    {
        $event = self::createEvent(Events::NightfallEnd);
        if ($event instanceof EventNightfallEnd) {
        }

        return $event;
    }

    public static function createNightfallHandRefilledEvent(int $playerId): EventNightfallHandRefilled
    {
        $event = self::createEvent(Events::NightfallHandRefilled);
        if ($event instanceof EventNightfallHandRefilled) {
            $event->playerId = $playerId;
        }

        return $event;
    }

    public static function createNightfallRefreshEvent(int $playerId): EventNightfallRefresh
    {
        $event = self::createEvent(Events::NightfallRefresh);
        if ($event instanceof EventNightfallRefresh) {
            $event->playerId = $playerId;
        }

        return $event;
    }

    public static function createCardDiscardedFromPlayEvent(
        int $ownerId,
        int $cardId,
        string $fromLocation,
        int $sourceId = 0,
        bool $asEffect = false
    ): EventCardDiscardedFromPlay {
        $event = self::createEvent(Events::CardDiscardedFromPlay);
        if ($event instanceof EventCardDiscardedFromPlay) {
            $event->ownerId = $ownerId;
            $event->cardId = $cardId;
            $event->fromLocation = $fromLocation;
            $event->sourceId = $sourceId;
            $event->asEffect = $asEffect;
        }

        return $event;
    }

    public static function createDudeDiscardedEvent(
        int $ownerId,
        int $dudeId,
        string $fromLocation,
        int $sourceId = 0,
        bool $asEffect = false
    ): EventDudeDiscarded {
        $event = self::createEvent(Events::DudeDiscarded);
        if ($event instanceof EventDudeDiscarded) {
            $event->ownerId = $ownerId;
            $event->dudeId = $dudeId;
            $event->fromLocation = $fromLocation;
            $event->sourceId = $sourceId;
            $event->asEffect = $asEffect;
        }

        return $event;
    }

    public static function createDudeAcedEvent(
        int $ownerId,
        int $dudeId,
        string $fromLocation,
        int $sourceId = 0,
        bool $asEffect = false
    ): EventDudeAced {
        $event = self::createEvent(Events::DudeAced);
        if ($event instanceof EventDudeAced) {
            $event->ownerId = $ownerId;
            $event->dudeId = $dudeId;
            $event->fromLocation = $fromLocation;
            $event->sourceId = $sourceId;
            $event->asEffect = $asEffect;
        }

        return $event;
    }

    public static function createDudeBecameWantedEvent(
        int $dudeId,
        int $controllerId,
        int $bounty,
        int $sourceId = 0
    ): EventDudeBecameWanted {
        $event = self::createEvent(Events::DudeBecameWanted);
        if ($event instanceof EventDudeBecameWanted) {
            $event->dudeId = $dudeId;
            $event->controllerId = $controllerId;
            $event->bounty = $bounty;
            $event->sourceId = $sourceId;
        }

        return $event;
    }

    public static function createDudeNoLongerWantedEvent(
        int $dudeId,
        int $controllerId,
        int $bounty,
        int $sourceId = 0
    ): EventDudeNoLongerWanted {
        $event = self::createEvent(Events::DudeNoLongerWanted);
        if ($event instanceof EventDudeNoLongerWanted) {
            $event->dudeId = $dudeId;
            $event->controllerId = $controllerId;
            $event->bounty = $bounty;
            $event->sourceId = $sourceId;
        }

        return $event;
    }

    public static function createDudeBountyChangedEvent(
        int $dudeId,
        int $controllerId,
        int $previousBounty,
        int $bounty,
        int $sourceId = 0
    ): EventDudeBountyChanged {
        $event = self::createEvent(Events::DudeBountyChanged);
        if ($event instanceof EventDudeBountyChanged) {
            $event->dudeId = $dudeId;
            $event->controllerId = $controllerId;
            $event->previousBounty = $previousBounty;
            $event->bounty = $bounty;
            $event->sourceId = $sourceId;
        }

        return $event;
    }

    public static function createDudeKeywordChangedEvent(
        int $dudeId,
        int $controllerId,
        string $keyword,
        ?int $previousRating,
        ?int $rating,
        int $sourceId = 0
    ): EventDudeKeywordChanged {
        $event = self::createEvent(Events::DudeKeywordChanged);
        if ($event instanceof EventDudeKeywordChanged) {
            $event->dudeId = $dudeId;
            $event->controllerId = $controllerId;
            $event->keyword = $keyword;
            $event->previousRating = $previousRating;
            $event->rating = $rating;
            $event->sourceId = $sourceId;
        }

        return $event;
    }

    public static function createCardControlChangedEvent(
        int $cardId,
        int $controllerId,
        int $previousControl,
        int $control,
        int $sourceId = 0
    ): EventCardControlChanged {
        $event = self::createEvent(Events::CardControlChanged);
        if ($event instanceof EventCardControlChanged) {
            $event->cardId = $cardId;
            $event->controllerId = $controllerId;
            $event->previousControl = $previousControl;
            $event->control = $control;
            $event->sourceId = $sourceId;
        }

        return $event;
    }

    public static function createCardProductionChangedEvent(
        int $cardId,
        int $controllerId,
        int $previousProduction,
        int $production,
        int $sourceId = 0
    ): EventCardProductionChanged {
        $event = self::createEvent(Events::CardProductionChanged);
        if ($event instanceof EventCardProductionChanged) {
            $event->cardId = $cardId;
            $event->controllerId = $controllerId;
            $event->previousProduction = $previousProduction;
            $event->production = $production;
            $event->sourceId = $sourceId;
        }

        return $event;
    }

    public static function createCardInfluenceChangedEvent(
        int $cardId,
        int $controllerId,
        int $previousInfluence,
        int $influence,
        int $sourceId = 0
    ): EventCardInfluenceChanged {
        $event = self::createEvent(Events::CardInfluenceChanged);
        if ($event instanceof EventCardInfluenceChanged) {
            $event->cardId = $cardId;
            $event->controllerId = $controllerId;
            $event->previousInfluence = $previousInfluence;
            $event->influence = $influence;
            $event->sourceId = $sourceId;
        }

        return $event;
    }

    public static function createCardInfluenceReducingEvent(
        int $cardId,
        int $controllerId,
        int $playerId,
        int $sourceId,
        int $amount
    ): EventCardInfluenceReducing {
        $event = self::createEvent(Events::CardInfluenceReducing);
        if ($event instanceof EventCardInfluenceReducing) {
            $event->cardId = $cardId;
            $event->controllerId = $controllerId;
            $event->playerId = $playerId;
            $event->sourceId = $sourceId;
            $event->amount = $amount;
        }

        return $event;
    }

    public static function createCardBulletsChangedEvent(
        int $cardId,
        int $controllerId,
        int $previousBullets,
        int $bullets,
        int $sourceId = 0
    ): EventCardBulletsChanged {
        $event = self::createEvent(Events::CardBulletsChanged);
        if ($event instanceof EventCardBulletsChanged) {
            $event->cardId = $cardId;
            $event->controllerId = $controllerId;
            $event->previousBullets = $previousBullets;
            $event->bullets = $bullets;
            $event->sourceId = $sourceId;
        }

        return $event;
    }

    public static function createCardBulletTypeChangedEvent(
        int $cardId,
        int $controllerId,
        string $previousBulletType,
        string $bulletType,
        int $sourceId = 0,
        bool $shootoutOnly = false
    ): EventCardBulletTypeChanged {
        $event = self::createEvent(Events::CardBulletTypeChanged);
        if ($event instanceof EventCardBulletTypeChanged) {
            $event->cardId = $cardId;
            $event->controllerId = $controllerId;
            $event->previousBulletType = $previousBulletType;
            $event->bulletType = $bulletType;
            $event->sourceId = $sourceId;
            $event->shootoutOnly = $shootoutOnly;
        }

        return $event;
    }

    public static function createCardValueChangedEvent(
        int $cardId,
        int $controllerId,
        int $previousValue,
        int $value,
        int $sourceId = 0
    ): EventCardValueChanged {
        $event = self::createEvent(Events::CardValueChanged);
        if ($event instanceof EventCardValueChanged) {
            $event->cardId = $cardId;
            $event->controllerId = $controllerId;
            $event->previousValue = $previousValue;
            $event->value = $value;
            $event->sourceId = $sourceId;
        }

        return $event;
    }

    public static function createDudeJoinedPosseEvent(
        int $dudeId,
        int $playerId,
        string $side,
        string $context = 'shootout'
    ): EventDudeJoinedPosse {
        $event = self::createEvent(Events::DudeJoinedPosse);
        if ($event instanceof EventDudeJoinedPosse) {
            $event->dudeId = $dudeId;
            $event->playerId = $playerId;
            $event->side = $side;
            $event->context = $context;
        }

        return $event;
    }

    public static function createHexCastResolvedEvent(
        int $playerId,
        int $dudeId,
        int $hexId,
        bool $success,
        int $margin = 0
    ): EventHexCastResolved {
        $event = self::createEvent(Events::HexCastResolved);
        if ($event instanceof EventHexCastResolved) {
            $event->playerId = $playerId;
            $event->dudeId = $dudeId;
            $event->hexId = $hexId;
            $event->success = $success;
            $event->margin = $margin;
        }

        return $event;
    }

    public static function createCardBootedEvent(
        int $playerId,
        int $cardId,
        int $sourceId = 0,
        string $abilityId = ''
    ): EventCardBooted {
        $event = self::createEvent(Events::CardBooted);
        if ($event instanceof EventCardBooted) {
            $event->playerId = $playerId;
            $event->cardId = $cardId;
            $event->sourceId = $sourceId;
            $event->abilityId = $abilityId;
        }

        return $event;
    }

    public static function createCardUnbootedEvent(
        int $playerId,
        int $cardId,
        int $sourceId = 0,
        string $abilityId = ''
    ): EventCardUnbooted {
        $event = self::createEvent(Events::CardUnbooted);
        if ($event instanceof EventCardUnbooted) {
            $event->playerId = $playerId;
            $event->cardId = $cardId;
            $event->sourceId = $sourceId;
            $event->abilityId = $abilityId;
        }

        return $event;
    }

    public static function createActionUsedEvent(
        int $playerId,
        int $ownerId,
        string $actionId,
        bool $used
    ): EventActionUsed {
        $event = self::createEvent(Events::ActionUsed);
        if ($event instanceof EventActionUsed) {
            $event->playerId = $playerId;
            $event->ownerId = $ownerId;
            $event->actionId = $actionId;
            $event->used = $used;
        }

        return $event;
    }

    public static function createActionTriggeredEvent(
        int $playerId,
        int $leaderId,
        int $cardId,
        string $actionId
    ): EventActionTriggered {
        $event = self::createEvent(Events::ActionTriggered);
        if ($event instanceof EventActionTriggered) {
            $event->playerId = $playerId;
            $event->leaderId = $leaderId;
            $event->cardId = $cardId;
            $event->actionId = $actionId;
        }

        return $event;
    }

    public static function createJobAnnouncedEvent(
        int $playerId,
        int $leaderId,
        int $cardId,
        string $actionId
    ): EventJobAnnounced {
        $event = self::createEvent(Events::JobAnnounced);
        if ($event instanceof EventJobAnnounced) {
            $event->playerId = $playerId;
            $event->leaderId = $leaderId;
            $event->cardId = $cardId;
            $event->actionId = $actionId;
        }

        return $event;
    }

    public static function createJobSucceededEvent(
        int $playerId,
        int $leaderId,
        int $markId,
        int $cardId,
        string $actionId
    ): EventJobSucceeded {
        $event = self::createEvent(Events::JobSucceeded);
        if ($event instanceof EventJobSucceeded) {
            $event->playerId = $playerId;
            $event->leaderId = $leaderId;
            $event->markId = $markId;
            $event->cardId = $cardId;
            $event->actionId = $actionId;
        }

        return $event;
    }

    public static function createShootoutStartedEvent(
        string $location = '',
        int $leaderPlayerId = 0,
        int $markPlayerId = 0,
        bool $isJob = false
    ): EventShootoutStarted {
        $event = self::createEvent(Events::ShootoutStarted);
        if ($event instanceof EventShootoutStarted) {
            $event->location = $location;
            $event->leaderPlayerId = $leaderPlayerId;
            $event->markPlayerId = $markPlayerId;
            $event->isJob = $isJob;
        }

        return $event;
    }

    public static function createShootoutEndedEvent(
        string $location = '',
        int $leaderPlayerId = 0,
        int $markPlayerId = 0,
        bool $isJob = false,
        bool $leaderWon = false
    ): EventShootoutEnded {
        $event = self::createEvent(Events::ShootoutEnded);
        if ($event instanceof EventShootoutEnded) {
            $event->location = $location;
            $event->leaderPlayerId = $leaderPlayerId;
            $event->markPlayerId = $markPlayerId;
            $event->isJob = $isJob;
            $event->leaderWon = $leaderWon;
        }

        return $event;
    }

    public static function createShootoutHandRankChangedEvent(
        int $playerId,
        int $oldRank,
        int $newRank,
        int $delta,
        int $sourceCardId = 0
    ): EventShootoutHandRankChanged {
        $event = self::createEvent(Events::ShootoutHandRankChanged);
        if ($event instanceof EventShootoutHandRankChanged) {
            $event->playerId = $playerId;
            $event->oldRank = $oldRank;
            $event->newRank = $newRank;
            $event->delta = $delta;
            $event->sourceCardId = $sourceCardId;
        }

        return $event;
    }

    public static function createDrawHandsExchangedEvent(
        int $playerId,
        int $otherPlayerId,
        int $sourceCardId = 0,
        bool $lowball = false
    ): EventDrawHandsExchanged {
        $event = self::createEvent(Events::DrawHandsExchanged);
        if ($event instanceof EventDrawHandsExchanged) {
            $event->playerId = $playerId;
            $event->otherPlayerId = $otherPlayerId;
            $event->sourceCardId = $sourceCardId;
            $event->lowball = $lowball;
        }

        return $event;
    }

    /**
     * @param list<int> $discardedCardIds
     * @param list<int> $drawnCardIds
     */
    public static function createDrawHandCardsReplacedEvent(
        int $playerId,
        int $sourceCardId = 0,
        bool $lowball = false,
        array $discardedCardIds = [],
        array $drawnCardIds = []
    ): EventDrawHandCardsReplaced {
        $event = self::createEvent(Events::DrawHandCardsReplaced);
        if ($event instanceof EventDrawHandCardsReplaced) {
            $event->playerId = $playerId;
            $event->sourceCardId = $sourceCardId;
            $event->lowball = $lowball;
            $event->discardedCardIds = array_values(array_map('intval', $discardedCardIds));
            $event->drawnCardIds = array_values(array_map('intval', $drawnCardIds));
        }

        return $event;
    }

    public static function createCardEnteredPlayEvent(
        int $playerId,
        int $cardId,
        string $location = '',
        string $reason = ''
    ): EventCardEnteredPlay {
        $event = self::createEvent(Events::CardEnteredPlay);
        if ($event instanceof EventCardEnteredPlay) {
            $event->playerId = $playerId;
            $event->cardId = $cardId;
            $event->location = $location;
            $event->reason = $reason;
        }

        return $event;
    }
}
