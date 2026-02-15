<?php
/*
 * Reflex – PHP Testing Framework
 * Copyright © Valvoid
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 *
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

namespace Valvoid\Reflex\Runners\Test;

use Exception;
use ReflectionException;
use Valvoid\Box\Box;
use Valvoid\Reflex\Coverage\Coverage;
use Valvoid\Reflex\Runners\Runner as RunnerInterface;
use Valvoid\Reflex\Test\Interactor;
use Valvoid\Reflex\Wrappers\Dir;

/**
 * Default test runner.
 */
class Runner implements RunnerInterface
{
    /** @var array Executed tests. */
    private array $classes = [];

    /** @var int Passed tests. */
    private int $passed = 0;

    /** @var int Failed tests. */
    private int $failed = 0;

    /** @var Coverage Code coverage. */
    private Coverage $coverage;

    /**
     * Constructs the runner.
     *
     * @param Box $box Dependency injection container.
     * @param Interpreter $interpreter
     * @param Normalizer $normalizer
     * @param Dir $dir
     * @param array $config
     * @throws Exception
     */
    public function __construct(
        private readonly Box $box,
        private readonly Interpreter $interpreter,
        Normalizer $normalizer,
        private readonly Dir $dir,
        private array $config)
    {
        $this->interpreter->validate($this->config);
        $normalizer->normalize($this->config);

        // coverage is optional
        if ($this->config["code"])
            $this->coverage = $this->box->get(Coverage::class,
                ignore: $this->config["ignore"],
                code: $this->config["code"]);
    }

    /**
     * Executes the runner.
     *
     * @return bool Indicator for success or failure.
     * @throws ReflectionException
     * @throws Exception
     */
    public function execute(): bool
    {
        foreach ($this->config["tests"] as $test)
            if ($this->dir->is($test))
                $this->loop($test);

            else $this->executeTest($test);

        echo "\ntests: " . ($this->passed + $this->failed) .
            " (passed: " . $this->passed . ", failed: " .
            $this->failed . ")";

        // coverage is optional
        if (isset($this->coverage))
            echo "\ncoverage: " .
                number_format($this->coverage->getTotal(),

                    // show trailing 0
                    2) . "%";

        return $this->failed == 0;
    }

    /**
     * @param string $dir
     * @throws ReflectionException
     * @throws Exception
     */
    private function loop(string $dir): void
    {
        $filenames = $this->dir->getFilenames($dir,

            // config has own order
            SCANDIR_SORT_NONE);

        if ($filenames === false)
            throw new Exception(
                "Cant scan tests dir '$dir'."
            );

        foreach ($filenames as $filename)
            if ($filename != "." && $filename != "..") {
                $file = "$dir/$filename";

                if ($this->dir->is($file))
                    $this->loop($file);

                // reserved suffix
                // ignore untestable files
                elseif (str_ends_with($file, "Test.php"))
                    $this->executeTest($file);
            }
    }

    /**
     * Executes test.
     *
     * @param string $file
     * @throws Exception
     */
    private function executeTest(string $file): void
    {
        $class = $this->interpreter->getLoadable($file);

        // already done
        // config has custom list and
        // due to maybe contain intersections
        if (in_array($class, $this->classes))
            return;

        $this->classes[] = $class;
        $interactor = $this->box->get(Interactor::class,
            test: $class);

        $this->passed += $interactor->getPassedNumber();
        $this->failed += $interactor->getFailedNumber();
    }
}