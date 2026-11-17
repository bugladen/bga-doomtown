<?php

declare(strict_types=1);

namespace Bga\Games\doomtown\Tests\Regression\Framework;

use Bga\Games\doomtown\States;
use Bga\Games\doomtown\Tests\Harness\Assert;
use Bga\Games\doomtown\Tests\Harness\FrameworkActionsGame;
use Bga\Games\doomtown\Tests\Harness\StatesTraitGame;
use Bga\Games\doomtown\Tests\Harness\TestCase;

class States_Integrity_Test extends TestCase
{
    public function name(): string
    {
        return 'states.inc.php integrity';
    }

    /** @return array<int, array<string, mixed>> */
    private function loadMachineStates(): array
    {
        $machinestates = [];
        require dirname(__DIR__, 3) . '/states.inc.php';
        return $machinestates;
    }

    public function tests(): array
    {
        return [
            'every transition target and named handler resolves' => function () {
                $machinestates = $this->loadMachineStates();

                Assert::true(isset($machinestates[States::GAME_SETUP]), 'setup');
                Assert::true(isset($machinestates[States::END_GAME]), 'end');

                $stateIds = array_keys($machinestates);
                $statesGame = new StatesTraitGame();
                $actionsGame = new FrameworkActionsGame();

                foreach ($machinestates as $id => $state) {
                    Assert::true(isset($state['name'], $state['type']), "state {$id} shape");

                    foreach ($state['transitions'] ?? [] as $transition => $target) {
                        Assert::true(
                            in_array($target, $stateIds, true),
                            "state {$id} transition '{$transition}' -> {$target}"
                        );
                    }

                    if (isset($state['action'])) {
                        $action = $state['action'];
                        if (in_array($action, ['stGameSetup', 'stGameEnd'], true)) {
                            continue;
                        }
                        Assert::true(
                            method_exists($statesGame, $action),
                            "action {$action} exists"
                        );
                    }

                    if (isset($state['args'])) {
                        $args = $state['args'];
                        if ($args === 'argGameEnd') {
                            continue;
                        }
                        Assert::true(
                            method_exists($actionsGame, $args),
                            "args {$args} exists"
                        );
                    }

                    foreach ($state['possibleactions'] ?? [] as $possible) {
                        Assert::true(
                            method_exists($actionsGame, $possible),
                            "possibleaction {$possible} exists"
                        );
                    }
                }
            },

            'every stRunEvents hub has a reaction suite' => function () {
                $machinestates = $this->loadMachineStates();
                $required = ['chooseNext', 'reaction', 'pay', 'endOfEvents', 'endOfGame'];

                foreach ($machinestates as $id => $state) {
                    if (($state['action'] ?? null) !== 'stRunEvents') {
                        continue;
                    }

                    $transitions = $state['transitions'] ?? [];
                    foreach ($required as $key) {
                        Assert::true(
                            array_key_exists($key, $transitions),
                            "events state {$id} missing '{$key}'"
                        );
                    }

                    $reactionsId = $transitions['reaction'];
                    $payId = $transitions['pay'];
                    $chooseId = $transitions['chooseNext'];

                    Assert::same(
                        'playerReaction',
                        $machinestates[$reactionsId]['name'] ?? null,
                        "reaction suite for {$id}"
                    );
                    Assert::same(
                        'playerPayForReaction',
                        $machinestates[$payId]['name'] ?? null,
                        "pay suite for {$id}"
                    );
                    Assert::same(
                        'chooseNextReaction',
                        $machinestates[$chooseId]['name'] ?? null,
                        "chooseNext suite for {$id}"
                    );
                    Assert::same(
                        $id,
                        $machinestates[$reactionsId]['transitions']['done'] ?? null,
                        "reaction returns to {$id}"
                    );
                    Assert::same(
                        $id,
                        $machinestates[$payId]['transitions']['paid'] ?? null,
                        "pay returns to {$id}"
                    );
                    Assert::same(
                        $id,
                        $machinestates[$chooseId]['transitions'][''] ?? null,
                        "chooseNext returns to {$id}"
                    );
                }
            },
        ];
    }
}
