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

namespace Valvoid\Reflex\Tests\Units\Test;

use Exception;
use ReflectionClass;
use ReflectionMethod;
use Valvoid\Box\Box;
use Valvoid\Reflex\Bus\Bus;
use Valvoid\Reflex\Coverage\Events\Cover;
use Valvoid\Reflex\Coverage\Events\Trigger;
use Valvoid\Reflex\Test\Interactor;
use Valvoid\Reflex\Test\Wrapper;
use Valvoid\Reflex\Validations\Validation;
use Valvoid\Reflex\Validations\Exception as ValidationException;

class InteractorTest extends Wrapper
{
    public function __construct(Box $box)
    {
        // due to recursive usage
        // coverage intersects at "invoke" and
        // "finalize" for this class
        parent::__construct($box, new Cover(Interactor::class));
    }

    public function testLoop(): void
    {
        $box = $this->createMock(Box::class);
        $validation = $this->createStub(Validation::class);
        $bus = $this->createStub(Bus::class);
        $test = $this->createMock(Wrapper::class);
        $reflection = $this->createMock(ReflectionClass::class);
        $method = $this->createMock(ReflectionMethod::class);

        $method->fake("getName")
            ->return("#0") // ignore since no test prefix
            ->return("test#1") // test prefix
            ->repeat(1)
            ->fake("invoke")
            ->expect(object: $test)
            ->repeat(1);

        $box->fake("get")
            ->expect(class: "###")
            ->return($test)
            ->expect(class: ReflectionClass::class,
                arguments: ["objectOrClass" => "###"])
            ->return($reflection);

        $test->fake("init")
            ->return(null)
            ->fake("prepare")
            ->return(null)
            ->repeat(1)
            ->fake("finalize")
            ->return(null)
            ->repeat(1)
            ->fake("drop")
            ->return(null);

        $reflection->fake("getMethods")
            ->return([$method, $method, $method]);

        $interactor = new Interactor($validation, $box, $bus, "###");

        $this->validate($interactor->getPassedNumber())
            ->as(2);

        $this->validate($interactor->getFailedNumber())
            ->as(0);
    }

    public function testExpectedException(): void
    {
        $box = $this->recycleMock(Box::class);
        $validation = $this->createMock(Validation::class);
        $bus = $this->createMock(Bus::class);
        $test = $this->recycleMock(Wrapper::class);
        $reflection = $this->resetMock(ReflectionClass::class);
        $method = $this->createMock(ReflectionMethod::class);
        $exception = $this->createStub(Exception::class);

        $method->fake("getName")
            ->return("test#1") // test prefix
            ->repeat(1)
            ->fake("invoke")
            ->expect(object: $test)
            ->hook(function ($object, $args) use ($test, $exception) {
                $this->validate($object)
                    ->as($test);

                throw $exception;
            });

        // once since other exception
        $test->fake("finalize")
            ->return(null);

        $validation->fake("isExpectedException")
            ->expect(exception: $exception)
            ->return(true);

        $bus->fake("broadcast")
            ->expect(event: Trigger::STOP);

        $reflection->fake("getMethods")
            ->return([$method, $method]);

        $interactor = new Interactor($validation, $box, $bus, "###");

        $this->validate($interactor->getPassedNumber())
            ->as(2);

        $this->validate($interactor->getFailedNumber())
            ->as(0);
    }

    public function testException(): void
    {
        $box = $this->recycleMock(Box::class);
        $validation = $this->createMock(Validation::class);
        $bus = $this->createMock(Bus::class);
        $test = $this->recycleMock(Wrapper::class);
        $reflection = $this->resetMock(ReflectionClass::class);
        $method = $this->createMock(ReflectionMethod::class);
        $exception = new Exception("+++");
        $vException = new ValidationException("++", 342);

        $method->fake("getName")
            ->return("test#1") // test prefix
            ->repeat(3)
            ->fake("invoke")
            ->hook(function ($object, $args) use ($test, &$exception) {
                $this->validate($object)
                    ->as($test);

                throw $exception;
            })
            ->hook(function ($object, $args) use ($test, &$vException) {
                $this->validate($object)
                    ->as($test);

                throw $vException;
            });

        $test->fake("finalize"); // reset
        $validation->fake("isExpectedException")
            ->expect(exception: $exception)
            ->return(false)
            ->expect(exception: $vException)
            ->return(false);

        $bus->fake("broadcast")
            ->expect(event: Trigger::STOP)
            ->repeat(1);

        $reflection->fake("getMethods")
            ->return([$method, $method])
            ->fake("getFileName")
            ->return("#file");

        ob_start();
        $interactor = new Interactor($validation, $box, $bus, "###");
        $output = ob_get_clean();

        $this->validate($output)
            ->as("\n#file" .
                "\n\033[1;4;31mtest#1\033[0m: +++" .
                "\n\033[1;4;31mtest#1\033[0m 342: ++\n");

        $this->validate($interactor->getPassedNumber())
            ->as(0);

        $this->validate($interactor->getFailedNumber())
            ->as(2);
    }
}