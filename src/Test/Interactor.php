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

namespace Valvoid\Reflex\Test;

use Exception;
use ReflectionClass;
use Throwable;
use Valvoid\Box\Box;
use Valvoid\Reflex\Bus\Bus;
use Valvoid\Reflex\Coverage\Events\Trigger;
use Valvoid\Reflex\Validations\Exception as ValidationException;
use Valvoid\Reflex\Validations\Validation;

/**
 * Test interactor.
 */
class Interactor
{
    /** @var Wrapper Test wrapper. */
    private Wrapper $test;

    /** @var int Number of passed tests. */
    private int $passed = 0;

    /** @var int Number of failed tests. */
    private int $failed = 0;

    /**
     * Constructs the interactor.
     *
     * @param Box $box Dependency injection container.
     * @param class-string<Wrapper> $test Class.
     * @throws Exception
     */
    public function __construct(
        Validation $validation,
        Box $box,
        Bus $bus,
        string $test)
    {
        $output = "";
        $this->test = $box->get($test);
        $reflection = $box->get(ReflectionClass::class,
            objectOrClass: $test);

        $this->test->init();

        foreach ($reflection->getMethods() as $method)
            try {

                // only test prefix
                // order as defined in class
                if (!str_starts_with($method->getName(), "test"))
                    continue;

                $this->test->prepare();
                $method->invoke($this->test);
                $this->test->finalize();

                $this->passed++;

            // catch errors and
            // expectations
            } catch (Throwable $exception) {
                $bus->broadcast(Trigger::STOP);

                // expectation
                if ($validation->isExpectedException($exception)) {
                    $this->passed++;

                    continue;
                }

                $output .= ($exception instanceof ValidationException) ?
                    "\n\033[1;4;31m" . $method->getName() . "\033[0m " .
                    $exception->getLine() . ": " .
                    $exception->getMessage() :

                    // without line
                    "\n\033[1;4;31m" . $method->getName() . "\033[0m: " .
                    $exception->getMessage();

                $this->failed++;
            }

        $this->test->drop();

        if ($output)
            echo "\n" . $reflection->getFileName() . "$output\n";
    }

    /**
     * Returns number of passed tests.
     *
     * @return int Number.
     */
    public function getPassedNumber(): int
    {
        return $this->passed;
    }

    /**
     * Returns number of failed tests.
     *
     * @return int Number.
     */
    public function getFailedNumber(): int
    {
        return $this->failed;
    }
}