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
 * Short names for World event classes (passed to World::createEvent / EventFactory).
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\world;

class Events
{
    // Game-flow (required by World::runEvents)
    public const Transition = 'EventTransition';
    public const ChangeActivePlayer = 'EventChangeActivePlayer';

    // Table setup
    public const TableSetup = 'EventTableSetup';

    // Day cycle
    public const NewDay = 'EventNewDay';
    public const GamblinPhaseBegin = 'EventGamblinPhaseBegin';
    public const GamblinResolution = 'EventGamblinResolution';
    public const CheatinHand = 'EventCheatinHand';
    public const GamblinPhaseEnd = 'EventGamblinPhaseEnd';
    public const ProductionPhaseBegin = 'EventProductionPhaseBegin';
    public const ProductionPhaseEnd = 'EventProductionPhaseEnd';
    public const UpkeepPhaseBegin = 'EventUpkeepPhaseBegin';
    public const UpkeepPhaseEnd = 'EventUpkeepPhaseEnd';
    public const HighNoonBegin = 'EventHighNoonBegin';
    public const HighNoonEnd = 'EventHighNoonEnd';
    public const SundownBegin = 'EventSundownBegin';
    public const SundownEnd = 'EventSundownEnd';
    public const NightfallBegin = 'EventNightfallBegin';
    public const NightfallEnd = 'EventNightfallEnd';
    public const NightfallHandRefilled = 'EventNightfallHandRefilled';
    public const NightfallRefresh = 'EventNightfallRefresh';

    // Card movement / state
    public const CardEnteredPlay = 'EventCardEnteredPlay';
    public const CardDiscardedFromPlay = 'EventCardDiscardedFromPlay';
    public const DudeDiscarded = 'EventDudeDiscarded';
    public const DudeAced = 'EventDudeAced';
    public const DudeJoinedPosse = 'EventDudeJoinedPosse';
    public const DudeBecameWanted = 'EventDudeBecameWanted';
    public const DudeNoLongerWanted = 'EventDudeNoLongerWanted';
    public const DudeBountyChanged = 'EventDudeBountyChanged';
    public const DudeKeywordChanged = 'EventDudeKeywordChanged';
    public const CardControlChanged = 'EventCardControlChanged';
    public const CardProductionChanged = 'EventCardProductionChanged';
    public const CardInfluenceChanged = 'EventCardInfluenceChanged';
    public const CardInfluenceReducing = 'EventCardInfluenceReducing';
    public const CardBulletsChanged = 'EventCardBulletsChanged';
    public const CardBulletTypeChanged = 'EventCardBulletTypeChanged';
    public const CardValueChanged = 'EventCardValueChanged';
    public const HexCastResolved = 'EventHexCastResolved';
    public const CardBooted = 'EventCardBooted';
    public const CardUnbooted = 'EventCardUnbooted';
    public const ActionUsed = 'EventActionUsed';
    public const ActionTriggered = 'EventActionTriggered';
    public const JobAnnounced = 'EventJobAnnounced';
    public const JobSucceeded = 'EventJobSucceeded';
    public const ShootoutStarted = 'EventShootoutStarted';
    public const ShootoutEnded = 'EventShootoutEnded';
    public const ShootoutHandRankChanged = 'EventShootoutHandRankChanged';
    public const DrawHandsExchanged = 'EventDrawHandsExchanged';
    public const DrawHandCardsReplaced = 'EventDrawHandCardsReplaced';
}
