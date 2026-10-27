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

namespace Valvoid\Reflex\Doubles\Mock;

use Closure;
use Valvoid\Reflex\Doubles\Mock\Double as MockDouble;
use Valvoid\Reflex\Doubles\Exceptions\Argument;
use Valvoid\Reflex\Doubles\Exceptions\Method;
use Valvoid\Reflex\Doubles\Exceptions\Offset;

/**
 * Mock builder.
 */
class Builder implements Result, Hook, Expectation, Reference, Counter
{
    /** @var array Overlaid methods. */
    private array $fakes = [];

    /** @var int Current method. */
    private int $index;

    /** @var array Current method. */
    private array $entries;

    /**
     * Fakes a method.
     *
     * @param string $method Method name to fake.
     * @return Hook|Reference|Result|Expectation
     */
    public function fake(string $method): Hook|Reference|Result|Expectation
    {
        // create or replace
        $this->fakes[$method] = [
            "index" => -1, // last array index
            "entries" => [], // logic groups
            "calls" => 0 // current call
        ];

        $this->entries = &$this->fakes[$method]["entries"];
        $this->index = &$this->fakes[$method]["index"];

        return $this;
    }

    /**
     *
     * @param ...$arguments
     * @return MockDouble|Result|Expectation|Hook|Reference|Counter
     */
    public function expect(...$arguments):
    MockDouble|Result|Expectation|Hook|Reference|Counter
    {
        $this->addLogicPart("expect", $arguments);

        return $this;
    }

    /**
     * @param mixed ...$references
     * @return MockDouble|Result|Expectation|Hook|Reference|Counter
     */
    public function set(mixed ...$references):
    MockDouble|Result|Expectation|Hook|Reference|Counter
    {
        $this->addLogicPart("set", $references);

        return $this;
    }

    /**
     * no return just check passed args
     *
     * @param mixed $result
     * @return MockDouble|Result|Expectation|Hook|Reference|Counter
     */
    public function return(mixed $result):
    MockDouble|Result|Expectation|Hook|Reference|Counter
    {
        $this->addLogicPart("return", $result);

        return $this;
    }

    /**
     * @param string $name
     * @param mixed $value
     */
    private function addLogicPart(string $name, mixed $value): void
    {
        // current block or
        // new block if already set
        if ($this->index > -1) {
            $block = &$this->entries[$this->index];

            if (!isset($block["closure"]) &&
                !array_key_exists($name, $block)) {
                $block[$name] = $value;

                return;
            }
        }

        $this->index++;
        $this->entries[] = [
            $name => $value,
            "times" => 1
        ];
    }

    /**
     * @param Closure $closure
     * @return MockDouble|Hook|Reference|Result|Expectation|Counter
     */
    public function hook(Closure $closure):
    MockDouble|Hook|Reference|Result|Expectation|Counter
    {
        // hook its own logic group
        $this->index++;
        $this->entries[] = [
            "closure" => $closure,
            "times" => 1
        ];

        return $this;
    }

    /**
     * @param int|null $times
     * @return MockDouble|Result|Expectation|Hook|Reference
     */
    public function repeat(int|null $times):
    MockDouble|Result|Expectation|Hook|Reference
    {
        // add repetition to last entry
        $block = &$this->entries[$this->index];

        // infinite or number
        $times !== null ?
            $block["times"] += $times :
            $block["times"] = null;

        return $this;
    }

    /**
     * @param string $method
     * @param mixed ...$arguments
     * @return mixed
     * @throws Method
     * @throws Offset
     * @throws Argument
     */
    public function execute(string $method, mixed &...$arguments): mixed
    {
        if (!isset($this->fakes[$method]))
            throw new Method(
                "Fake method '$method' does not exist."
            );

        $fake = &$this->fakes[$method];
        $fake["calls"]++; // current call
        $times = 0;
        $return = null;
        $expect =
        $set = [];

        foreach ($fake["entries"] as $entry) {

            // inherit prev entries or
            // use own
            if (isset($entry["expect"]))
                $expect = $entry["expect"];

            if (isset($entry["set"]))
                $set = $entry["set"];

            if (array_key_exists("return", $entry))
                $return = $entry["return"];

            // infinite or number
            if ($entry["times"] !== null) {
                $times += $entry["times"];

                if ($times < $fake["calls"])
                    continue;
            }

            if (isset($entry["closure"]))
                return call_user_func_array($entry["closure"],

                    // pass by reference
                    // cover set logic
                    [...$arguments]);

            // default simple comparison
            foreach ($expect as $key => $value)
                if (!isset($arguments[$key]) || $arguments[$key] != $value)
                    throw new Argument(
                        "invalid expect in '$method'"
                    );

            // set reference
            foreach ($set as $key => $value)
                $arguments[$key] = $value;

            return $return;
        }

        throw new Offset(
            "offset call number " . $fake["calls"]
            . " (max) in '$method' fake."
        );
    }

    /**
     * @throws Offset
     */
    public function validate(): void
    {
        // lazy validation for exact calls
        foreach ($this->fakes as $method => $fake) {
            $times = 0;

            foreach ($fake["entries"] as $entry)
                $times += $entry["times"];

            if ($times != $fake["calls"])
                throw new Offset(
                    "offset call number " .
                    "($times) (" . $fake["calls"] .
                    ") in '$method' fake."
                );
        }
    }

    public function recycle(): void
    {
        foreach ($this->fakes as &$fake)
            $fake["calls"] = 0;
    }

    public function reset(): void
    {
        $this->fakes = [];

        unset($this->entries);
        unset($this->index);
    }
}