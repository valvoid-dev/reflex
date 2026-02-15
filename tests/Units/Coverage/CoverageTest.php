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

namespace Valvoid\Reflex\Tests\Units\Coverage;

use ReflectionClass;
use Valvoid\Box\Box;
use Valvoid\Reflex\Bus\Bus;
use Valvoid\Reflex\Coverage\Coverage;
use Valvoid\Reflex\Coverage\Events\Cover;
use Valvoid\Reflex\Coverage\Events\Ignore;
use Valvoid\Reflex\Coverage\Events\Trigger;
use Valvoid\Reflex\Test\Wrapper;
use Valvoid\Reflex\Wrappers\Debug;
use Valvoid\Reflex\Wrappers\Program;

class CoverageTest extends Wrapper
{
    public function __construct(Box $box)
    {
        // coverage intersects due to recursive usage
        parent::__construct($box, new Cover(Coverage::class));
    }

    public function testGeneralCoverage(): void
    {
        $box = $this->createStub(Box::class);
        $debug = $this->createMock(Debug::class);
        $program = $this->createMock(Program::class);
        $bus = $this->createMock(Bus::class);
        $root = dirname(__DIR__, 3);
        $trigger = null;

        $program->fake("shellExec")
            ->expect(command: "php " .
                "-dauto_prepend_file=$root/src/Coverage/filter.php " .
                "$root/src/Coverage/lines.php " .
                "--code=#1 " .
                "--ignore=#2")
            ->return(json_encode(["#1/file.php" => [2 => -1, 3 => -1]]));

        $bus->fake("addReceiver")
            ->hook(function ($id, $callback, $events) {
                $this->validate($id)
                    ->as(Coverage::class);

                $this->validate($events)
                    ->as([Cover::class]);

            })->hook(function ($id, $callback, $events) {
                $this->validate($id)
                    ->as(Coverage::class);

                $this->validate($events)
                    ->as([Ignore::class]);

            })->hook(function ($id, $callback, $events) use (&$trigger) {
                $this->validate($id)
                    ->as(Coverage::class);

                $this->validate($events)
                    ->as([Trigger::class]);

                $trigger = $callback;
            });

        $debug->fake("codeCoverageStarted")
            ->return(false)
            ->return(true)
            ->fake("startCodeCoverage")
            ->return(null)
            ->fake("getCodeCoverage")
            ->return(["#1/file.php" => [2 => 1]])
            ->fake("stopCodeCoverage")
            ->return(null);

        $coverage = new Coverage($box, $debug, ["#1"], ["#2"], $program, $bus);

        // mock -> hook is lazy validation
        $this->validate($trigger)
            ->asNot(null);

        $trigger(Trigger::START);
        $trigger(Trigger::STOP);

        $this->validate($coverage->getTotal())
            ->as(50.0);
    }

    public function testConfigIgnore(): void
    {
        $box = $this->createStub(Box::class);
        $debug = $this->recycleMock(Debug::class);
        $program = $this->createStub(Program::class);
        $bus = $this->createStub(Bus::class);
        $trigger = null;

        $program->fake("shellExec")
            ->return(json_encode(["#1/file.php" => [
                2 => -1,
                3 => -1,
                4 => -1
            ], "#2/file.php" => [
                2 => -1,
                3 => -1,
            ]]));

        $bus->fake("addReceiver")
            ->hook(function ($id, $callback, $events) {})
            ->hook(function ($id, $callback, $events) {})
            ->hook(function ($id, $callback, $events) use (&$trigger) {
                $trigger = $callback;
            });

        $debug->fake("getCodeCoverage")
            ->return(["#1/file.php" => [2 => 1], "#2/file.php" => [2 => 1],

                // ignore
                "#3/file.php" => [2 => 1]]);

        $coverage = new Coverage($box, $debug, ["#1", "#2"], ["#3"], $program, $bus);

        // mock -> hook is lazy validation
        $this->validate($trigger)
            ->asNot(null);

        $trigger(Trigger::START);
        $trigger(Trigger::STOP);

        $this->validate($coverage->getTotal())
            ->as(40.00);
    }

    public function testExplicitIgnore(): void
    {
        $box = $this->createMock(Box::class);
        $debug = $this->recycleMock(Debug::class);
        $program = $this->createStub(Program::class);
        $bus = $this->createStub(Bus::class);
        $trigger = $ignore = null;
        $reflection = $this->createMock(ReflectionClass::class);

        $box->fake("get")
            ->expect(arguments: ["objectOrClass" => "###"])
            ->return($reflection);

        $reflection->fake("getFileName")
            ->return("#2/file.php");

        $program->fake("shellExec")
            ->return(json_encode(["#1/file.php" => [
                2 => -1,
                3 => -1,
                4 => -1
            ], "#2/file.php" => [
                2 => -1,
                3 => -1,
            ]]));

        $bus->fake("addReceiver")
            ->hook(function ($id, $callback, $events) {})
            ->hook(function ($id, $callback, $events) use (&$ignore) {
                $ignore = $callback;

            })->hook(function ($id, $callback, $events) use (&$trigger) {
                $trigger = $callback;
            });

        $debug->fake("getCodeCoverage")
            ->return(["#1/file.php" => [2 => 1],

                // ignore
                "#2/file.php" => [2 => 1]]);

        $coverage = new Coverage($box, $debug, ["#1", "#2"], [], $program, $bus);

        // mock -> hook is lazy validation
        $this->validate($trigger)
            ->asNot(null);

        $this->validate($ignore)
            ->asNot(null);

        $ignore(new Ignore("###"));
        $trigger(Trigger::START);
        $trigger(Trigger::STOP);

        $this->validate($coverage->getTotal())
            ->as(20.00);
    }

    public function testExplicitCoverage(): void
    {
        $box = $this->createMock(Box::class);
        $debug = $this->recycleMock(Debug::class);
        $program = $this->createStub(Program::class);
        $bus = $this->createStub(Bus::class);
        $trigger = $cover = null;
        $reflection = $this->createMock(ReflectionClass::class);

        $box->fake("get")
            ->expect(arguments: ["objectOrClass" => "###"])
            ->return($reflection);

        $reflection->fake("getFileName")
            ->return("#2/file");

        $program->fake("shellExec")
            ->return(json_encode(["#1/file" => [
                2 => -1,
                3 => -1,
                4 => -1
            ], "#2/file" => [
                2 => -1,
                3 => -1,
            ]]));

        $bus->fake("addReceiver")
            ->hook(function ($id, $callback, $events) use (&$cover) {
                $cover = $callback;

            })->hook(function ($id, $callback, $events) {})
            ->hook(function ($id, $callback, $events) use (&$trigger) {
                $trigger = $callback;
            });

        $debug->fake("getCodeCoverage")
            ->return(["#2/file" => [2 => 1],

                // ignore by explicit cover
                "#1/file" => [2 => 1]]);

        $coverage = new Coverage($box, $debug, ["#1", "#2"], [], $program, $bus);

        // mock -> hook is lazy validation
        $this->validate($trigger)
            ->asNot(null);

        $this->validate($cover)
            ->asNot(null);

        $cover(new Cover("###"));
        $trigger(Trigger::START);
        $trigger(Trigger::STOP);

        $this->validate($coverage->getTotal())
            ->as(20.00);
    }
}