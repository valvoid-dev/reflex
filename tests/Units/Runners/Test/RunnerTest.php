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

namespace Valvoid\Reflex\Tests\Units\Runners\Test;

use Valvoid\Box\Box;
use Valvoid\Reflex\Coverage\Coverage;
use Valvoid\Reflex\Coverage\Events\Cover;
use Valvoid\Reflex\Runners\Test\Interpreter;
use Valvoid\Reflex\Runners\Test\Normalizer;
use Valvoid\Reflex\Runners\Test\Runner;
use Valvoid\Reflex\Test\Interactor;
use Valvoid\Reflex\Test\Wrapper;
use Valvoid\Reflex\Wrappers\Dir;

class RunnerTest extends Wrapper
{
    public function __construct(Box $box)
    {
        parent::__construct($box, new Cover(Runner::class));
    }

    public function testNegativeExecuteResult(): void
    {
        $box = $this->createMock(Box::class);
        $interpreter = $this->createMock(Interpreter::class);
        $normalizer = $this->createMock(Normalizer::class);
        $dir = $this->createMock(Dir::class);
        $interactor = $this->createMock(Interactor::class);
        $config = [
            "tests" => ["#1Test.php"], // suffix indicator
            "code" => [] // no optional coverage
        ];

        $interpreter->fake("validate")
            ->expect(config: ["#"])
            ->fake("getLoadable")
            ->expect(file: "#1Test.php")
            ->return("##");

        $normalizer->fake("normalize")
            ->expect(config: ["#"])
            ->set(config: $config);

        $dir->fake("is")
            ->expect(dir: "#1Test.php")
            ->return(false);

        $box->fake("get")
            ->expect(class: Interactor::class,
                arguments: ["test" => "##"])
            ->return($interactor);

        $interactor->fake("getPassedNumber")
            ->return(3)
            ->fake("getFailedNumber")
            ->return(1);

        $runner = new Runner($box, $interpreter, $normalizer, $dir, ["#"]);

        ob_start();
        $result = $runner->execute();
        $output = ob_get_clean();

        $this->validate($result)
            ->as(false); // 1 failed

        $this->validate($output)
            ->as("\ntests: 4 (passed: 3, failed: 1)");
    }

    public function testPositiveExecuteResult(): void
    {
        $box = $this->recycleMock(Box::class);
        $interpreter = $this->recycleMock(Interpreter::class);
        $normalizer = $this->recycleMock(Normalizer::class);
        $dir = $this->recycleMock(Dir::class);
        $interactor = $this->recycleMock(Interactor::class);

        $interactor->fake("getFailedNumber")
            ->return(0);

        $runner = new Runner($box, $interpreter, $normalizer, $dir, ["#"]);

        ob_start();
        $result = $runner->execute();
        $output = ob_get_clean();

        $this->validate($result)
            ->as(true); // all passed

        $this->validate($output)
            ->as("\ntests: 3 (passed: 3, failed: 0)");
    }

    public function testExecuteWithCoverage(): void
    {
        $box = $this->createMock(Box::class);
        $coverage = $this->createMock(Coverage::class);
        $interpreter = $this->recycleMock(Interpreter::class);
        $normalizer = $this->createMock(Normalizer::class);
        $dir = $this->recycleMock(Dir::class);
        $interactor = $this->recycleMock(Interactor::class);
        $config = [
            "tests" => ["#1Test.php"],
            "code" => ["#2"],
            "ignore" => ["#3"]
        ];

        $normalizer->fake("normalize")
            ->expect(config: ["#"])
            ->set(config: $config);

        $box->fake("get")
            ->expect(class: Coverage::class,
                arguments: ["code" => ["#2"], "ignore" => ["#3"]])
            ->return($coverage)
            ->expect(class: Interactor::class,
                arguments: ["test" => "##"])
            ->return($interactor);

        $coverage->fake("getTotal")
            ->return(10);

        $runner = new Runner($box, $interpreter, $normalizer, $dir, ["#"]);

        ob_start();
        $result = $runner->execute();
        $output = ob_get_clean();

        $this->validate($result)
            ->as(true); // all passed

        $this->validate($output)
            ->as("\ntests: 3 (passed: 3, failed: 0)" .
                "\ncoverage: 10.00%");
    }

    public function testExecuteMultipleTests(): void
    {
        $box = $this->createMock(Box::class);
        $interpreter = $this->recycleMock(Interpreter::class);
        $normalizer = $this->createMock(Normalizer::class);
        $dir = $this->createMock(Dir::class);
        $interactor = $this->recycleMock(Interactor::class);
        $config = [
            "tests" => ["#1dir"],
            "code" => [] // no optional coverage
        ];

        $normalizer->fake("normalize")
            ->expect(config: ["#"])
            ->set(config: $config);

        $dir->fake("is")
            ->expect(dir: "#1dir")
            ->return(true)
            ->expect(dir: "#1dir/#2dir")
            ->return(true)
            ->expect(dir: "#1dir/#2dir/#1Test.php")
            ->return(false)
            ->fake("getFilenames")
            ->expect(dir: "#1dir")
            ->return(["#2dir"])
            ->expect(dir: "#1dir/#2dir")
            ->return(["#1Test.php"]);

        $box->fake("get")
            ->expect(class: Interactor::class,
                arguments: ["test" => "##"])
            ->return($interactor);

        $interpreter->fake("getLoadable")
            ->expect(file: "#1dir/#2dir/#1Test.php")
            ->return("##");

        $interactor->fake("getFailedNumber")
            ->return(3);

        $runner = new Runner($box, $interpreter, $normalizer, $dir, ["#"]);

        ob_start();
        $result = $runner->execute();
        $output = ob_get_clean();

        $this->validate($result)
            ->as(false);

        $this->validate($output)
            ->as("\ntests: 6 (passed: 3, failed: 3)");
    }
}