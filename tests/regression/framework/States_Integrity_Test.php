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

    /**
     * Numeric ids declared on GameState classes under modules/php/States/
     * (card-specific states skip states.inc.php bodies — 7s pattern).
     *
     * @return list<int>
     */
    private function loadGameStateClassIds(): array
    {
        $root = dirname(__DIR__, 3) . '/modules/php/States';
        if (!is_dir($root)) {
            return [];
        }

        $ids = [];
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($root, \FilesystemIterator::SKIP_DOTS)
        );
        foreach ($iterator as $file) {
            if (!$file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }
            $contents = (string) file_get_contents($file->getPathname());
            if (preg_match_all('/\bid:\s*States::([A-Z0-9_]+)/', $contents, $matches) === 0) {
                continue;
            }
            foreach ($matches[1] as $constName) {
                if (defined(States::class . '::' . $constName)) {
                    $ids[] = (int) constant(States::class . '::' . $constName);
                }
            }
        }

        return array_values(array_unique($ids));
    }

    public function tests(): array
    {
        return [
            'States.php constants that appear as machinestate keys are unique' => function () {
                $machinestates = $this->loadMachineStates();
                $ref = new \ReflectionClass(States::class);
                $byValue = [];
                foreach ($ref->getConstants() as $name => $value) {
                    if (!is_int($value)) {
                        continue;
                    }
                    // Only constants that are intended as primary state ids (used as keys).
                    if (!array_key_exists($value, $machinestates)
                        && !in_array($value, $this->loadGameStateClassIds(), true)
                    ) {
                        continue;
                    }
                    $byValue[$value][] = $name;
                }
                foreach ($byValue as $id => $names) {
                    Assert::same(
                        1,
                        count($names),
                        "state id {$id} claimed by: " . implode(', ', $names)
                    );
                }
                Assert::true(
                    States::HIGH_NOON_ACTIN_CHOOSE_ACTION !== States::SUNDOWN_BEGIN,
                    'Actin choose-action must not reuse SUNDOWN_BEGIN'
                );
            },

            'every transition target and named handler resolves' => function () {
                $machinestates = $this->loadMachineStates();

                Assert::true(isset($machinestates[States::GAME_SETUP]), 'setup');
                Assert::true(isset($machinestates[States::END_GAME]), 'end');
                Assert::true(
                    isset($machinestates[States::HIGH_NOON_ACTIN_CHOOSE_ACTION]),
                    'actin choose-action state present'
                );
                Assert::same(
                    'highNoonActinChooseAction',
                    $machinestates[States::HIGH_NOON_ACTIN_CHOOSE_ACTION]['name'] ?? null,
                    'actin choose-action name'
                );

                $stateIds = array_merge(
                    array_keys($machinestates),
                    $this->loadGameStateClassIds()
                );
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
