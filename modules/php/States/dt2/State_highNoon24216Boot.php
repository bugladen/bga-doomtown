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
 * Mugging — boot up to two cards attached to the mark.
 */

declare(strict_types=1);

namespace Bga\Games\doomtown\States\dt2;

use Bga\GameFramework\StateType;
use Bga\GameFramework\States\GameState;
use Bga\GameFramework\States\PossibleAction;
use Bga\GameFramework\UserException;
use Bga\Games\doomtown\Game;
use Bga\Games\doomtown\States;
use Bga\Games\doomtown\cards\dt2\actions\Action_24216;

class State_highNoon24216Boot extends GameState
{
    public function __construct(
        protected Game $game,
    ) {
        parent::__construct(
            $game,
            id: States::HIGH_NOON_24216_BOOT,
            type: StateType::ACTIVE_PLAYER,
            name: 'highNoon24216Boot',
            description: clienttranslate('${actplayer} may boot up to two cards attached to the mark'),
            descriptionMyTurn: clienttranslate('Mugging') . clienttranslate(': ${you} may boot up to two cards attached to the mark'),
            transitions: [
                // WHY: beginJobAfterMarkEffects may skip empty leader windows and
                // jump straight to mark oppose / check opposition.
                'formLeaderPosse' => States::JOB_FORM_LEADER_POSSE,
                'formMarkPosse' => States::JOB_FORM_MARK_POSSE,
                'checkOpposition' => States::JOB_CHECK_OPPOSITION,
            ],
            updateGameProgression: false,
            initialPrivate: null,
        );
    }

    public function getArgs(): array
    {
        $action = $this->findAction();
        if ($action === null) {
            return ['markId' => 0, 'attachmentIds' => [], 'maxAttachments' => 2];
        }

        return $action->getArgsFromAction(
            $this->game,
            States::HIGH_NOON_24216_BOOT,
            'highNoon24216Boot'
        );
    }

    #[PossibleAction]
    public function actConfirm24216Boot(string $card_ids): void
    {
        $action = $this->findAction();
        if ($action === null) {
            throw new UserException(clienttranslate('That Action is not available'));
        }
        $ids = $this->parseIds($card_ids);
        $action->resolveBootAttachments($this->game, $ids);
    }

    public function zombie(int $playerId): void
    {
        $action = $this->findAction();
        if ($action === null) {
            $this->game->beginJobAfterMarkEffects();
            return;
        }
        $action->resolveBootAttachments($this->game, []);
    }

    private function findAction(): ?Action_24216
    {
        $action = $this->game->getActiveJobAction();

        return $action instanceof Action_24216 ? $action : null;
    }

    /**
     * @return list<int>
     */
    private function parseIds(string $raw): array
    {
        $raw = trim($raw);
        if ($raw === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            return array_values(array_map('intval', $decoded));
        }

        return array_values(array_filter(array_map('intval', preg_split('/\s*,\s*/', $raw) ?: [])));
    }
}
