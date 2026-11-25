<?php
/**
 *------
 * BGA framework: Gregory Isabelli & Emmanuel Colin & BoardGameArena
 * doomtown implementation : © BugLaden
 *
 * This code has been produced on the BGA studio platform for use on http://boardgamearena.com.
 * See http://en.boardgamearena.com/#!doc/Studio for more information.
 * -----
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\cards\dt2;

use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\cards\ActionTrait;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\cards\IHasActions;
use Bga\Games\doomtown\cards\Outfit;
use Bga\Games\doomtown\cards\dt2\actions\Action_24012;
use Bga\Games\doomtown\world\events\Event;
use Bga\Games\doomtown\world\events\EventCardDiscardedFromPlay;
use Bga\Games\doomtown\world\events\EventDudeAced;
use Bga\Games\doomtown\world\events\EventNightfallBegin;

class _24012 extends Outfit implements IHasActions
{
    use ActionTrait;

    /** Dude id booted by the Noon Action; checked at Nightfall. */
    public int $PendingDudeId = 0;

    public function __construct()
    {
        parent::__construct();

        $this->Code = '24012';
        $this->Title = clienttranslate('The Sloane Gang');
        $this->Gang = clienttranslate('Outlaws');
        $this->GangCode = 'outlaws';
        $this->GangLetter = 'o';
        $this->Pack = clienttranslate('Weird West Edition');
        $this->PackCode = 'DT2';
        $this->CycleNumber = 14;
        $this->Number = 12;
        $this->Quantity = 2;
        $this->Text = clienttranslate('<b>Noon, Boot:</b> Boot your dude in the town square. If that dude is still in the town square at Nightfall, either gain 1 ghost rock per other player, or give that dude 1 permanent control point if they do not already have a control point.');
        $this->Flavor = '';
        $this->Keywords = [];
        $this->Illustrator = 'Robin Wouters';
        $this->Image = '24012.jpg';
        $this->Suit = null;
        $this->Rank = null;
        $this->Value = '';
        $this->Cost = null;
        $this->Production = 3;
        $this->Wealth = 18;

        $this->Actions = [
            new Action_24012(),
        ];

        $this->resetCard();
    }

    /**
     * Older serialized outfits (pre-ActionTrait) wake with no Actions — restore
     * the printed Noon Action so Actin' works without starting a new game.
     */
    public function __wakeup(): void
    {
        $ref = new \ReflectionProperty($this, 'Actions');
        if (!$ref->isInitialized($this) || $this->Actions === []) {
            $this->Actions = [
                new Action_24012(),
            ];
        }
        if ($this->Id > 0) {
            $this->updateActionOwnerIds($this->Id);
        }
    }

    public function handleEvent(Event $event): void
    {
        parent::handleEvent($event);

        foreach ($this->getActions() as $action) {
            $action->handleEvent($event);
        }

        if ($event instanceof EventCardDiscardedFromPlay
            && (int) $event->cardId === $this->PendingDudeId
            && $this->PendingDudeId > 0
        ) {
            $this->clearPendingDude($event->world->game);
            return;
        }

        if ($event instanceof EventDudeAced
            && (int) $event->dudeId === $this->PendingDudeId
            && $this->PendingDudeId > 0
        ) {
            $this->clearPendingDude($event->world->game);
            return;
        }

        if (!($event instanceof EventNightfallBegin) || $this->PendingDudeId <= 0) {
            return;
        }

        $game = $event->world->game;
        $dude = $game->world->getCardById($this->PendingDudeId);
        if (!$dude instanceof Dude
            || (int) $dude->ControllerId !== (int) $this->ControllerId
            || !$game->isTownSquareLocation($dude->Location)
        ) {
            $this->clearPendingDude($game);
            return;
        }

        $action = null;
        foreach ($this->getActions() as $candidate) {
            if ($candidate instanceof Action_24012) {
                $action = $candidate;
                break;
            }
        }
        if ($action === null) {
            $this->clearPendingDude($game);
            return;
        }

        // Already has a control point → only GR is legal; auto-resolve.
        if ($dude->ModifiedControl > 0) {
            $action->resolveGhostRockReward($game);
            return;
        }

        $transition = EventFactory::createTransitionEvent(
            (int) $this->ControllerId,
            $this->Id,
            '24012',
            $action->Id
        );
        $event->world->queueEvent($transition);
    }

    /**
     * Drop PendingDudeId and the hover Condition on that Dude.
     * WHY: Outfit-only PendingDudeId=0 left the Condition stuck on hover.
     */
    private function clearPendingDude(Game $game): void
    {
        $pendingId = (int) $this->PendingDudeId;
        $this->PendingDudeId = 0;
        $this->IsUpdated = true;
        Action_24012::clearSloaneGangConditionByDudeId($game, $pendingId);
    }
}
