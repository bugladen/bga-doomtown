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
 * World-side handlers for events after (or before) cards see them.
 * Pattern mirrors 7s5s EventHub: switch on event type, mutate board, notify.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\world;

use Bga\Games\doomtown\cards\dt2\actions\Action_24079;
use Bga\Games\doomtown\cards\dt2\actions\Action_24111;
use Bga\Games\doomtown\world\events\Event;
use Bga\Games\doomtown\world\events\EventActionUsed;
use Bga\Games\doomtown\world\events\EventCardBooted;
use Bga\Games\doomtown\world\events\EventCardDiscardedFromPlay;
use Bga\Games\doomtown\world\events\EventCardUnbooted;
use Bga\Games\doomtown\EventFactory;
use Bga\Games\doomtown\PokerHand;
use Bga\Games\doomtown\cards\Deed;
use Bga\Games\doomtown\cards\Dude;
use Bga\Games\doomtown\world\events\EventDudeAced;
use Bga\Games\doomtown\world\events\EventDudeBecameWanted;
use Bga\Games\doomtown\world\events\EventDudeBountyChanged;
use Bga\Games\doomtown\world\events\EventDudeKeywordChanged;
use Bga\Games\doomtown\world\events\EventCardControlChanged;
use Bga\Games\doomtown\world\events\EventCardProductionChanged;
use Bga\Games\doomtown\world\events\EventCardInfluenceChanged;
use Bga\Games\doomtown\world\events\EventCardBulletsChanged;
use Bga\Games\doomtown\world\events\EventCardBulletTypeChanged;
use Bga\Games\doomtown\world\events\EventCardValueChanged;
use Bga\Games\doomtown\world\events\EventDudeDiscarded;
use Bga\Games\doomtown\world\events\EventDudeNoLongerWanted;
use Bga\Games\doomtown\world\events\EventNightfallRefresh;
use Bga\Games\doomtown\world\events\EventHighNoonBegin;
use Bga\Games\doomtown\world\events\EventProductionPhaseEnd;
use Bga\Games\doomtown\world\events\EventShootoutHandRankChanged;
use Bga\Games\doomtown\world\events\EventDrawHandCardsReplaced;
use Bga\Games\doomtown\world\events\EventDrawHandsExchanged;
use Bga\Games\doomtown\world\events\EventShootoutStarted;
use Bga\Games\doomtown\cards\Goods;

trait EventHub
{
    public function handleEvent(Event $event): void
    {
        if ($event->canceled) {
            return;
        }

        switch (true) {
            case $event instanceof EventCardDiscardedFromPlay:
                $this->handleCardDiscardedFromPlay($event);
                break;

            case $event instanceof EventDudeDiscarded:
                $this->handleDudeDiscarded($event);
                break;

            case $event instanceof EventDudeAced:
                $this->handleDudeAced($event);
                break;

            case $event instanceof EventDudeBecameWanted:
                $this->handleDudeWantedChanged($event->dudeId, $event->controllerId, true, $event->bounty);
                break;

            case $event instanceof EventDudeNoLongerWanted:
                $this->handleDudeWantedChanged($event->dudeId, $event->controllerId, false, $event->bounty);
                break;

            case $event instanceof EventDudeBountyChanged:
                // Card reacts only today (Miranda refreshes at mutate time). Hub reserved
                // for future amount-keyed UI sync that is not a Wanted status edge.
                break;

            case $event instanceof EventDudeKeywordChanged:
                // Card reacts only today (Bobo _24045 refreshes his Huckster bullet bonus
                // in handleEvent). Hub reserved for a future keyword-hover sync.
                break;

            case $event instanceof EventCardControlChanged:
                // Card reacts only today (Miranda refreshes at mutate time via
                // commitCardControlChange). Hub reserved for future CP-keyed UI sync.
                break;

            case $event instanceof EventCardProductionChanged:
                // Card reacts only today. Hub reserved for future production-keyed UI sync.
                // Callers still send deedProductionChanged for the board badge pulse.
                break;

            case $event instanceof EventCardInfluenceChanged:
                // WHY hub owns dudeInfluenceChanged: board badge + panel Influence
                // must refresh on every ModifiedInfluence delta (Hustings, goods,
                // Miranda, TurnInfluence). Callers keep their own log line as a
                // message notify.
                $this->handleCardInfluenceChanged($event);
                break;

            case $event instanceof EventCardBulletsChanged:
                // WHY hub owns dudeBulletsChanged: board badge + hover must refresh on
                // every ModifiedBullets delta (Bobo Huckster bonus, goods, continuous
                // abilities). Callers keep their own log line as a message notify.
                $this->handleCardBulletsChanged($event);
                break;

            case $event instanceof EventCardBulletTypeChanged:
                // WHY hub owns dudeBulletTypeChanged: board badge + hover must show
                // the current Stud/Draw, including shootout-only overrides.
                $this->handleCardBulletTypeChanged($event);
                break;

            case $event instanceof EventCardValueChanged:
                // WHY hub owns cardValueChanged: hover Current Value must refresh on
                // every ModifiedValue delta (Cattle Market move, future ±value). Caller
                // already persisted + queued; refreshDudeLocationValue drains so UI
                // does not wait on the next phase hub.
                $this->handleCardValueChanged($event);
                break;

            case $event instanceof EventCardBooted:
                $this->handleCardBooted($event);
                break;

            case $event instanceof EventCardUnbooted:
                $this->handleCardUnbooted($event);
                break;

            case $event instanceof EventActionUsed:
                $this->handleActionUsed($event);
                break;

            case $event instanceof EventShootoutHandRankChanged:
                $this->handleShootoutHandRankChanged($event);
                break;

            case $event instanceof EventDrawHandsExchanged:
                $this->handleDrawHandsExchanged($event);
                break;

            case $event instanceof EventDrawHandCardsReplaced:
                $this->handleDrawHandCardsReplaced($event);
                break;

            case $event instanceof EventShootoutStarted:
                // WHY: Call-out / job begin already sweep, but a later shootout-start
                // path must still re-fold Bowie Knife against the opposing posse.
                $this->game->refreshConditionalGoodsAttachmentBonuses();
                break;

            case $event instanceof EventHighNoonBegin:
                // WHY: Effects lasting "until Noon next turn" (e.g. Belligerence _24223)
                // expire at the start of High Noon on the next turn — sweep here so expiry
                // never depends on the source Action card still being in play.
                $this->game->endNextNoonBonusesForAllPlayers();
                break;

            case $event instanceof EventProductionPhaseEnd:
                // WHY: Ike (_24079) Rowdy lasts until after next Production — sweep here so
                // expiry does not depend on Ike still being in play.
                Action_24079::clearExpiredRowdyConditions($this->game);
                // WHY: The Orphanage (_24111) −1 CP / +2 production lasts until after next
                // Production — same sweep, source deed may have left play.
                Action_24111::clearExpiredOrphanageEffects($this->game);
                break;

            case $event instanceof EventNightfallRefresh:
                // WHY: Nightfall ends "until the end of the turn" effects (DT2e §6). Temporary
                // control (Lawrence _24081), temporary influence (Yan Li's Tailoring _24112),
                // and temporary bullets (Charlie's Place _24116) are sweep-cleared here so
                // expiry never depends on the source card still being in play.
                $this->game->endTurnControlForPlayer((int) $event->playerId);
                $this->game->endTurnInfluenceForPlayer((int) $event->playerId);
                $this->game->endTurnBulletsForPlayer((int) $event->playerId);
                \Bga\Games\doomtown\cards\dt2\actions\Action_24226::clearConditions24226ForPlayer(
                    $this->game,
                    (int) $event->playerId
                );
                break;

            default:
                break;
        }
    }

    private function handleCardDiscardedFromPlay(EventCardDiscardedFromPlay $event): void
    {
        $card = $this->getCardById($event->cardId);
        if ($card === null) {
            return;
        }

        $ownerId = $event->ownerId > 0 ? $event->ownerId : ($card->OwnerId ?: $card->ControllerId);
        $discardPile = $this->game->getPlayerDiscardName($ownerId);
        $fromLocation = $event->fromLocation !== '' ? $event->fromLocation : $card->Location;
        // WHY capture before reset: TypeCode stays, but instanceof after reset is still Deed;
        // keep the flag explicit so Ranch-leave refresh is intentional.
        $wasDeed = $card instanceof Deed;
        $wasGoods = $card instanceof \Bga\Games\doomtown\cards\Goods;

        $lostWanted = $this->captureWantedBeforeLeavingPlay($card);

        $this->game->moveCard($event->cardId, $discardPile, $ownerId, $card);
        $card->resetCard();
        $card->Location = $discardPile;
        $card->IsUpdated = true;

        $players = $this->game->loadPlayersBasicInfos();
        $playerName = $players[$ownerId]['player_name'] ?? '';

        $this->queueNoLongerWanted($event, $lostWanted);

        $notifyArgs = [
            'player_id' => $ownerId,
            'player_name' => $playerName,
            'card_id' => $event->cardId,
            'card_inject_code' => $card->getInjectCode(),
            'from_location' => $fromLocation,
            'card' => $card->getPropertyArray($this->game),
            'discard' => $this->game->getCardPropertiesInPlayerDiscard($ownerId),
        ];

        // WHY refresh here: attach/trade already rebuild host Modified*, but a generic
        // goods/spell discard did not. Continuous While traits (Erik _24070) and goods
        // Stud/influence must drop when the attachment leaves. Skip if the host already
        // left play (dude discard/ace discards attachments after the dude is gone).
        $hostDudeId = $this->game->parseDudeIdFromAttachmentLocation($fromLocation);
        if ($hostDudeId !== null) {
            $host = $this->game->getCardObjectFromDb($hostDudeId);
            if ($host instanceof Dude && $host->isInPlay()) {
                $this->game->refreshDudeAttachmentBonuses($host, $event->cardId);
                $this->addCardToWorld($host);
                $controllerId = (int) $host->ControllerId;
                $notifyArgs['dude'] = $host->getPropertyArray($this->game);
                $notifyArgs['dude_id'] = $host->Id;
                $notifyArgs['controller_id'] = $controllerId;
                $notifyArgs['influence'] = $this->game->getTotalInfluenceForPlayer($controllerId);
                $notifyArgs['control'] = $this->game->getTotalControlForPlayer($controllerId);
            }
        }

        $this->game->notifyAllPlayers(
            'cardDiscardedFromPlay',
            clienttranslate('${player_name} discards ${card_inject_code} from play'),
            $notifyArgs
        );

        // WHY after leave-play: Cattle Market (_24122) loses +1 CP when the last other
        // Ranch leaves; refresh remaining street deeds only (discarded card already reset).
        if ($wasDeed) {
            $this->game->refreshAllDeedAbilityControl($event->cardId);
            $this->game->notifyAllPlayersHandCostsChanged();
            // WHY: Hustings (_24110) −1 influence ends when the deed leaves play.
            $this->game->refreshAllInPlayDudeAttachmentBonuses($event->cardId);
        }
        // WHY: Long Strides Ranch (_24117) loses +2 production when a controlled Horse leaves.
        if ($wasGoods) {
            $this->game->refreshAllDeedAbilityProduction($event->cardId);
            // WHY: discarding an opposing unbooted gun can restore Bowie Knife.
            $this->game->refreshConditionalGoodsAttachmentBonuses($event->cardId);
        }
    }

    private function handleDudeDiscarded(EventDudeDiscarded $event): void
    {
        $card = $this->getCardById($event->dudeId);
        if ($card === null) {
            return;
        }

        $ownerId = $event->ownerId > 0 ? $event->ownerId : ($card->OwnerId ?: $card->ControllerId);
        $controllerId = (int) $card->ControllerId;
        if ($controllerId <= 0) {
            $controllerId = $ownerId;
        }
        $isToken = $card->hasKeyword('Token');
        $discardPile = $isToken ? 'removed' : $this->game->getPlayerDiscardName($ownerId);
        $fromLocation = $event->fromLocation !== '' ? $event->fromLocation : $card->Location;

        $lostWanted = $this->captureWantedBeforeLeavingPlay($card);
        $this->game->moveCard($event->dudeId, $discardPile, $isToken ? 0 : $ownerId, $card);
        $card->resetCard();
        $card->Location = $discardPile;
        $card->IsUpdated = true;

        // WHY: Deed control first so panel Control matches final controllers, then
        // include the controller's Influence/Control so the client panel updates.
        $this->game->refreshDeedControlAfterMove($fromLocation, $discardPile);
        $influence = $this->game->getTotalInfluenceForPlayer($controllerId);
        $control = $this->game->getTotalControlForPlayer($controllerId);

        $players = $this->game->loadPlayersBasicInfos();
        $playerName = $players[$ownerId]['player_name'] ?? '';

        $this->queueNoLongerWanted($event, $lostWanted);

        $this->game->notifyAllPlayers(
            'cardDiscardedFromPlay',
            clienttranslate('${player_name} discards ${card_inject_code} from play'),
            [
                'player_id' => $ownerId,
                'player_name' => $playerName,
                'controller_id' => $controllerId,
                'card_id' => $event->dudeId,
                'card_inject_code' => $card->getInjectCode(),
                'from_location' => $fromLocation,
                'card' => $card->getPropertyArray($this->game),
                'discard' => $this->game->getCardPropertiesInPlayerDiscard($ownerId),
                'influence' => $influence,
                'control' => $control,
            ]
        );

        // WHY: a discarded dude's guns leave with them and can restore Bowie Knife.
        $this->game->refreshConditionalGoodsAttachmentBonuses($event->dudeId);
    }

    private function handleDudeAced(EventDudeAced $event): void
    {
        $card = $this->getCardById($event->dudeId);
        if ($card === null) {
            return;
        }

        $ownerId = $event->ownerId > 0 ? $event->ownerId : ($card->OwnerId ?: $card->ControllerId);
        $controllerId = (int) $card->ControllerId;
        if ($controllerId <= 0) {
            $controllerId = $ownerId;
        }
        $isToken = $card->hasKeyword('Token');
        $bootHill = $isToken ? 'removed' : $this->game->getPlayerBootHillName($ownerId);
        $fromLocation = $event->fromLocation !== '' ? $event->fromLocation : $card->Location;

        $lostWanted = $this->captureWantedBeforeLeavingPlay($card);
        $this->game->moveCard($event->dudeId, $bootHill, $isToken ? 0 : $ownerId, $card);
        $card->resetCard();
        $card->Location = $bootHill;
        $card->IsUpdated = true;

        // WHY: Deed control first so panel Control matches final controllers, then
        // include the controller's Influence/Control so the client panel updates.
        $this->game->refreshDeedControlAfterMove($fromLocation, $bootHill);
        $influence = $this->game->getTotalInfluenceForPlayer($controllerId);
        $control = $this->game->getTotalControlForPlayer($controllerId);

        $players = $this->game->loadPlayersBasicInfos();
        $playerName = $players[$ownerId]['player_name'] ?? '';

        $this->queueNoLongerWanted($event, $lostWanted);

        $this->game->notifyAllPlayers(
            'cardAced',
            clienttranslate('${player_name} aces ${card_inject_code}'),
            [
                'player_id' => $ownerId,
                'player_name' => $playerName,
                'controller_id' => $controllerId,
                'card_id' => $event->dudeId,
                'card_inject_code' => $card->getInjectCode(),
                'from_location' => $fromLocation,
                'card' => $card->getPropertyArray($this->game),
                'bootHill' => $this->game->getCardPropertiesInPlayerBootHill($ownerId),
                'influence' => $influence,
                'control' => $control,
            ]
        );

        // WHY: an aced dude's guns leave with them and can restore Bowie Knife.
        $this->game->refreshConditionalGoodsAttachmentBonuses($event->dudeId);
    }

    /**
     * Bounty a Dude is about to lose by leaving play (resetCard zeroes it), or null.
     *
     * WHY before resetCard: the hub handlers reset the card in place, so the bounty is
     * gone by the time they could ask "was this dude wanted?".
     *
     * @return array{dudeId: int, controllerId: int, bounty: int}|null
     */
    private function captureWantedBeforeLeavingPlay(object $card): ?array
    {
        if (!$card instanceof Dude || (int) $card->Bounty <= 0) {
            return null;
        }

        return [
            'dudeId' => (int) $card->Id,
            'controllerId' => (int) ($card->ControllerId ?: $card->OwnerId),
            'bounty' => (int) $card->Bounty,
        ];
    }

    /**
     * @param array{dudeId: int, controllerId: int, bounty: int}|null $lostWanted
     */
    private function queueNoLongerWanted(Event $source, ?array $lostWanted): void
    {
        if ($lostWanted === null) {
            return;
        }

        $sourceId = (int) ($source->sourceId ?? 0);
        // WHY queued (not run inline): the dude must be fully moved and persisted before
        // cards / the hand-cost recount see the new wanted count.
        // BountyChanged first: amount fact, then Wanted status edge (same order as setBountyOnDude).
        $this->queueEvent(EventFactory::createDudeBountyChangedEvent(
            $lostWanted['dudeId'],
            $lostWanted['controllerId'],
            $lostWanted['bounty'],
            0,
            $sourceId
        ));
        $this->queueEvent(EventFactory::createDudeNoLongerWantedEvent(
            $lostWanted['dudeId'],
            $lostWanted['controllerId'],
            $lostWanted['bounty'],
            $sourceId
        ));
    }

    /**
     * Shared hub for Became / NoLonger wanted.
     *
     * Two notifs, both UI-only (empty log — the cause already logs itself):
     * - dudeWantedChanged (public): the status edge, for any client-side wanted display.
     * - handCostsChanged (private, per player): hand costs can depend on wanted dudes you
     *   control (Jessica _24090) OR opposing wanted dudes (Bass Reeves _24077), so every
     *   player gets their own private hand cost refresh.
     */
    private function handleDudeWantedChanged(int $dudeId, int $controllerId, bool $wanted, int $bounty): void
    {
        $this->game->notifyAllPlayers(
            'dudeWantedChanged',
            '',
            [
                'player_id' => $controllerId,
                'card_id' => $dudeId,
                'controller_id' => $controllerId,
                'wanted' => $wanted,
                'bounty' => $wanted ? $bounty : 0,
            ]
        );

        // WHY all players (not just $controllerId): cards like Bass Reeves (_24077) discount
        // based on opposing wanted dudes, so opponents' hands also need their private sync.
        $this->game->notifyAllPlayersHandCostsChanged();
    }

    /**
     * Repaint the Dude influence badge and the controller's panel Influence total.
     * WHY empty log: callers / Hustings edge messages already narrate *why*.
     */
    private function handleCardInfluenceChanged(EventCardInfluenceChanged $event): void
    {
        $card = $this->getCardById($event->cardId);
        if ($card === null) {
            $card = $this->game->getCardObjectFromDb($event->cardId);
        }
        if (!$card instanceof Dude) {
            return;
        }

        $controllerId = (int) $card->ControllerId;
        $this->game->notifyAllPlayers(
            'dudeInfluenceChanged',
            '',
            [
                'player_id' => $controllerId,
                'player_name' => $this->game->getPlayerNameById($controllerId),
                'dude_inject_code' => $card->getInjectCode(),
                'card_id' => $card->Id,
                'previous_influence' => $event->previousInfluence,
                'influence_value' => $event->influence,
                'dude' => $card->getPropertyArray($this->game),
                'control' => $this->game->getTotalControlForPlayer($controllerId),
                'influence' => $this->game->getTotalInfluenceForPlayer($controllerId),
            ]
        );
    }

    /**
     * Sync the Dude bullets badge and log the ModifiedBullets delta.
     */
    private function handleCardBulletsChanged(EventCardBulletsChanged $event): void
    {
        $card = $this->getCardById($event->cardId);
        if ($card === null) {
            $card = $this->game->getCardObjectFromDb($event->cardId);
        }
        if (!$card instanceof Dude) {
            return;
        }

        $controllerId = (int) $card->ControllerId;
        $this->game->notifyAllPlayers(
            'dudeBulletsChanged',
            clienttranslate('${dude_inject_code} bullets: ${bullets}'),
            [
                'player_id' => $controllerId,
                'player_name' => $this->game->getPlayerNameById($controllerId),
                'dude_inject_code' => $card->getInjectCode(),
                'card_id' => $card->Id,
                'previous_bullets' => $event->previousBullets,
                'bullets' => $event->bullets,
                'dude' => $card->getPropertyArray($this->game),
            ]
        );
    }

    /**
     * Sync the Dude board Stud/Draw badge and hover after a type edge.
     */
    private function handleCardBulletTypeChanged(EventCardBulletTypeChanged $event): void
    {
        $card = $this->getCardById($event->cardId);
        if ($card === null) {
            $card = $this->game->getCardObjectFromDb($event->cardId);
        }
        if (!$card instanceof Dude) {
            return;
        }

        $controllerId = (int) $card->ControllerId;
        $this->game->notifyAllPlayers(
            'dudeBulletTypeChanged',
            '',
            [
                'player_id' => $controllerId,
                'player_name' => $this->game->getPlayerNameById($controllerId),
                'dude_inject_code' => $card->getInjectCode(),
                'card_id' => $card->Id,
                'previous_bullet_type' => $event->previousBulletType,
                'bullet_type' => $event->bulletType,
                'shootout_only' => $event->shootoutOnly,
                'dude' => $card->getPropertyArray($this->game),
            ]
        );
    }

    private function handleCardValueChanged(EventCardValueChanged $event): void
    {
        $card = $this->getCardById($event->cardId);
        if ($card === null) {
            // Fall back to DB if World RAM missed the instance.
            $card = $this->game->getCardObjectFromDb($event->cardId);
        }
        if ($card === null) {
            return;
        }

        $args = [
            'card_id' => $card->Id,
            'card_inject_code' => $card->getInjectCode(),
            'controller_id' => (int) $card->ControllerId,
            'previous_value' => $event->previousValue,
            'value' => $event->value,
            'card' => $card->getPropertyArray($this->game),
        ];

        $delta = $event->value - $event->previousValue;
        $source = null;
        if ($event->sourceId > 0) {
            $source = $this->getCardById($event->sourceId)
                ?? $this->game->getCardObjectFromDb($event->sourceId);
        }

        if ($source !== null && $delta > 0) {
            $message = $source instanceof Deed
                ? clienttranslate('${card_inject_code} gets +${delta} value at ${source_inject_code}')
                : clienttranslate('${card_inject_code} gets +${delta} value from ${source_inject_code}');
            $args['delta'] = $delta;
            $args['source_id'] = $source->Id;
            $args['source_inject_code'] = $source->getInjectCode();
            $args['source'] = $source->getPropertyArray($this->game);
        } elseif ($source !== null && $delta < 0) {
            $message = clienttranslate('${card_inject_code} no longer gets +${delta} value from ${source_inject_code}');
            $args['delta'] = abs($delta);
            $args['source_id'] = $source->Id;
            $args['source_inject_code'] = $source->getInjectCode();
            $args['source'] = $source->getPropertyArray($this->game);
        } elseif ($source !== null) {
            $message = clienttranslate('${card_inject_code}\'s value changes from ${previous_value} to ${value} (${source_inject_code})');
            $args['source_id'] = $source->Id;
            $args['source_inject_code'] = $source->getInjectCode();
            $args['source'] = $source->getPropertyArray($this->game);
        } else {
            $message = clienttranslate('${card_inject_code}\'s value changes from ${previous_value} to ${value}');
        }

        $this->game->notifyAllPlayers('cardValueChanged', $message, $args);
    }

    private function handleCardBooted(EventCardBooted $event): void
    {
        $card = $this->getCardById($event->cardId);
        if ($card === null) {
            return;
        }

        $card->Booted = true;
        $card->IsUpdated = true;

        $this->game->notifyAllPlayers(
            'cardBooted',
            clienttranslate('${player_name} boots ${card_inject_code}'),
            [
                'player_id' => $event->playerId,
                'player_name' => $this->game->getPlayerNameById($event->playerId),
                'card_id' => $card->Id,
                'card_inject_code' => $card->getInjectCode(),
            ]
        );

        if ($card instanceof Deed) {
            // WHY: Persist Booted before getAllInPlayDeeds() recomputes effectiveCost.
            $this->game->updateCardObjectInDb($card);
            $this->game->notifyAllPlayersHandCostsChanged();
        } elseif ($card instanceof Dude) {
            // WHY persist + refresh: Hustings (_24110) lifts when a Dude boots at home.
            $this->game->persistDudeBooted($card, true, $event->cardId);
        } elseif ($card instanceof Goods) {
            // WHY persist first: getGoodsAttachedToDude reads DB, and Bowie Knife
            // shutoff keys off an unbooted opposing Weapon.
            $this->game->updateCardObjectInDb($card);
            $this->game->refreshConditionalGoodsAttachmentBonuses($card->Id);
        }
    }

    private function handleCardUnbooted(EventCardUnbooted $event): void
    {
        $card = $this->getCardById($event->cardId);
        if ($card === null) {
            return;
        }

        $card->Booted = false;
        $card->IsUpdated = true;

        $this->game->notifyAllPlayers(
            'cardUnbooted',
            clienttranslate('${player_name} unboots ${card_inject_code}'),
            [
                'player_id' => $event->playerId,
                'player_name' => $this->game->getPlayerNameById($event->playerId),
                'card_id' => $card->Id,
                'card_inject_code' => $card->getInjectCode(),
            ]
        );

        if ($card instanceof Deed) {
            // WHY: Persist Booted before getAllInPlayDeeds() recomputes effectiveCost.
            $this->game->updateCardObjectInDb($card);
            $this->game->notifyAllPlayersHandCostsChanged();
        } elseif ($card instanceof Dude) {
            // WHY persist + refresh: Hustings (_24110) applies when a Dude unboots at home
            // (Nightfall unboot is the common edge).
            $this->game->persistDudeBooted($card, false, $event->cardId);
        } elseif ($card instanceof Goods) {
            $this->game->updateCardObjectInDb($card);
            $this->game->refreshConditionalGoodsAttachmentBonuses($card->Id);
        }
    }

    private function handleActionUsed(EventActionUsed $event): void
    {
        // WHY: Empty log — UI-only sync for hover strikethrough (7s5s actionUsed).
        $this->game->notifyAllPlayers(
            'actionUsed',
            '',
            [
                'playerId' => $event->playerId,
                'ownerId' => $event->ownerId,
                'actionId' => $event->actionId,
                'used' => $event->used,
            ]
        );
    }

    private function handleShootoutHandRankChanged(EventShootoutHandRankChanged $event): void
    {
        $sourceCard = $event->sourceCardId > 0 ? $this->getCardById($event->sourceCardId) : null;
        $absDelta = abs($event->delta);
        $isRaise = $event->delta >= 0;

        $args = [
            'i18n' => ['old_hand_rank', 'hand_rank'],
            'player_id' => $event->playerId,
            'player_name' => $this->game->getPlayerNameById($event->playerId),
            'old_hand_rank' => PokerHand::rankLabelFor($event->oldRank),
            'oldHandRank' => $event->oldRank,
            'hand_rank' => PokerHand::rankLabelFor($event->newRank),
            'handRank' => $event->newRank,
            'delta' => $event->delta,
            'abs_delta' => $absDelta,
        ];

        if ($sourceCard !== null) {
            $args['card_inject_code'] = $sourceCard->getInjectCode();
            $message = $isRaise
                ? clienttranslate('${player_name} raises their hand rank by ${delta} with ${card_inject_code} (${old_hand_rank} → ${hand_rank})')
                : clienttranslate('${player_name}\'s hand rank is lowered by ${abs_delta} by ${card_inject_code} (${old_hand_rank} → ${hand_rank})');
        } else {
            $message = $isRaise
                ? clienttranslate('${player_name} raises their hand rank by ${delta} (${old_hand_rank} → ${hand_rank})')
                : clienttranslate('${player_name}\'s hand rank is lowered by ${abs_delta} (${old_hand_rank} → ${hand_rank})');
        }

        $this->game->notifyAllPlayers('shootoutHandRankChanged', $message, $args);
    }

    private function handleDrawHandsExchanged(EventDrawHandsExchanged $event): void
    {
        $sourceCard = $event->sourceCardId > 0 ? $this->getCardById($event->sourceCardId) : null;
        $hands = [];
        foreach ([$event->playerId, $event->otherPlayerId] as $playerId) {
            $hand = $event->lowball
                ? $this->game->evaluateGamblingHand($playerId, true)
                : $this->game->evaluateGamblingHandWithMods($playerId);
            $hands[$playerId] = [
                'player_id' => $playerId,
                'cards' => $hand?->formatCards() ?? '',
                'hand_rank' => $hand?->rankLabel() ?? '',
                'handRank' => $hand?->handRank ?? 0,
                'cheatin' => $hand?->isCheatin() ?? false,
                'hand' => $this->game->getCardPropertiesInGamblingHand($playerId),
            ];
        }

        $args = [
            'player_id' => $event->playerId,
            'player_name' => $this->game->getPlayerNameById($event->playerId),
            'other_player_id' => $event->otherPlayerId,
            'player_name2' => $this->game->getPlayerNameById($event->otherPlayerId),
            'lowball' => $event->lowball,
            'hands' => array_values($hands),
        ];
        if ($sourceCard !== null) {
            $args['card_inject_code'] = $sourceCard->getInjectCode();
            $message = clienttranslate('${player_name} exchanges draw hands with ${player_name2} using ${card_inject_code}');
        } else {
            $message = clienttranslate('${player_name} exchanges draw hands with ${player_name2}');
        }
        $this->game->notifyAllPlayers('drawHandsExchanged', $message, $args);

        foreach ($hands as $playerId => $entry) {
            $this->game->notifyAllPlayers(
                'message',
                $entry['cheatin']
                    ? clienttranslate('${player_name}\'s new draw hand is ${cards} (${hand_rank}) — Cheatin\'!')
                    : clienttranslate('${player_name}\'s new draw hand is ${cards} (${hand_rank}) — legal'),
                [
                    'i18n' => ['hand_rank'],
                    'player_id' => $playerId,
                    'player_name' => $this->game->getPlayerNameById($playerId),
                    'cards' => $entry['cards'],
                    'hand_rank' => $entry['hand_rank'],
                ]
            );
        }
    }

    private function handleDrawHandCardsReplaced(EventDrawHandCardsReplaced $event): void
    {
        $playerId = $event->playerId;
        $hand = $event->lowball
            ? $this->game->evaluateGamblingHand($playerId, true)
            : $this->game->evaluateGamblingHandWithMods($playerId);
        $handProps = $this->game->getCardPropertiesInGamblingHand($playerId);
        $cheatin = $hand?->isCheatin() ?? false;
        $sourceCard = $event->sourceCardId > 0 ? $this->getCardById($event->sourceCardId) : null;

        $this->game->notifyPlayer(
            $playerId,
            'gamblingHand',
            '',
            [
                'hand' => $handProps,
            ]
        );
        $deckOwners = [];
        foreach ($event->drawnCardIds as $drawnId) {
            $drawn = $this->getCardById((int) $drawnId);
            $ownerId = $drawn !== null && $drawn->OwnerId > 0 ? (int) $drawn->OwnerId : $playerId;
            $deckOwners[$ownerId] = true;
        }
        if ($deckOwners === []) {
            $deckOwners[$playerId] = true;
        }
        foreach (array_keys($deckOwners) as $ownerId) {
            $this->game->notifyPlayerDeckCount((int) $ownerId);
        }

        // WHY here: cardsDiscarded is log-only, so this notify refreshes the piles.
        // Keyed by owner because an exchanged draw hand holds another player's cards.
        $discardOwners = $deckOwners;
        foreach ($event->discardedCardIds as $discardedId) {
            $discarded = $this->getCardById((int) $discardedId);
            $ownerId = $discarded !== null && $discarded->OwnerId > 0 ? (int) $discarded->OwnerId : $playerId;
            $discardOwners[$ownerId] = true;
        }
        $discards = [];
        foreach (array_keys($discardOwners) as $ownerId) {
            $discards[(int) $ownerId] = $this->game->getCardPropertiesInPlayerDiscard((int) $ownerId);
        }

        $args = [
            'discards' => $discards,
            'i18n' => ['hand_rank'],
            'player_id' => $playerId,
            'player_name' => $this->game->getPlayerNameById($playerId),
            'lowball' => $event->lowball,
            'cards' => $hand?->formatCards() ?? '',
            'hand_rank' => $hand?->rankLabel() ?? '',
            'handRank' => $hand?->handRank ?? 0,
            'cheatin' => $cheatin,
            'hand' => $handProps,
            'discardedCardIds' => $event->discardedCardIds,
            'drawnCardIds' => $event->drawnCardIds,
        ];
        if ($sourceCard !== null) {
            $args['card_inject_code'] = $sourceCard->getInjectCode();
        }

        $this->game->notifyAllPlayers(
            'drawHandCardsReplaced',
            $cheatin
                ? clienttranslate('${player_name}\'s new draw hand is ${cards} (${hand_rank}) — Cheatin\'!')
                : clienttranslate('${player_name}\'s new draw hand is ${cards} (${hand_rank}) — legal'),
            $args
        );
    }
}
