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

namespace Valvoid\Reflex\Doubles\Stub;

use Closure;
use Valvoid\Reflex\Doubles\Exceptions\Method;
use Valvoid\Reflex\Doubles\Exceptions\Offset;
use Valvoid\Reflex\Doubles\Stub\Double as StubDouble;

/**
 * Stub builder.
 */
class Builder implements Hook, Result, Reference, Counter
{
    /** @var array Overlaid methods. */
    private array $fakes = [];

    /** @var int Current method. */
    private int $index;

    /** @var array Current method. */
    private array $entries;

    /**
     * @param string $method
     * @return Result|Hook|Reference
     */
    public function fake(string $method): Result|Hook|Reference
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

    public function set(mixed ...$references):
    StubDouble|Result|Hook|Reference|Counter
    {
        $this->addLogicPart("set", $references);

        return $this;
    }

    /**
     * no return just check passed args
     *
     * @param mixed $result
     * @return StubDouble|Result|Hook|Reference|Counter
     */
    public function return(mixed $result):
    StubDouble|Result|Hook|Reference|Counter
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

            if (!isset($block["closure"]) && !isset($block[$name])) {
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

    public function hook(Closure $closure): self
    {
        // hook its own logic group
        $this->index++;
        $this->entries[] = [
            "closure" => $closure,
            "times" => 1
        ];

        return $this;
    }

    public function repeat($times):
    StubDouble|Result|Hook|Reference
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
     * @throws Offset
     * @throws Method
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
        $set = [];

        foreach ($fake["entries"] as $entry) {

            // inherit prev entries or
            // use own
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

            // set reference
            foreach ($set as $key => $value)
                $arguments[$key] = $value;

            return $return;
        }

        throw new Offset(
            "offset call number (max) in '$method' fake."
        );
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