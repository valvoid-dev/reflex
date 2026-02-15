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

use Exception;
use Iterator;
use SplFileObject;
use Valvoid\Box\Box;
use Valvoid\Reflex\Coverage\Events\Cover;
use Valvoid\Reflex\Runners\Test\Interpreter;
use Valvoid\Reflex\Test\Wrapper;
use Valvoid\Reflex\Wrappers\Dir;
use Valvoid\Reflex\Wrappers\File;

class InterpreterTest extends Wrapper
{
    public function __construct(Box $box)
    {
        parent::__construct($box, new Cover(Interpreter::class));
    }

    public function testConfigUnknownKeyException(): void
    {
        $box = $this->createStub(Box::class);
        $file = $this->createStub(File::class);
        $dir = $this->createStub(Dir::class);

        $interpreter = new Interpreter($box, $file, $dir);

        $this->expectException(Exception::class);
        $interpreter->validate(["f" => 343]);
    }

    public function testConfigArrayTestsException(): void
    {
        $box = $this->createStub(Box::class);
        $file = $this->createStub(File::class);
        $dir = $this->createStub(Dir::class);

        $file->fake('is')
            ->return(false);

        $dir->fake('is')
            ->return(false);

        $interpreter = new Interpreter($box, $file, $dir);

        $this->expectException(Exception::class);
        $interpreter->validate(["tests" => ["file"]]);
    }

    public function testConfigStringTestsException(): void
    {
        $box = $this->createStub(Box::class);
        $file = $this->createStub(File::class);
        $dir = $this->createStub(Dir::class);

        $file->fake('is')
            ->return(false);

        $dir->fake('is')
            ->return(false);

        $interpreter = new Interpreter($box, $file, $dir);

        $this->expectException(Exception::class);
        $interpreter->validate(["tests" => "file"]);
    }

    public function testConfigUnknownTestsException(): void
    {
        $box = $this->createStub(Box::class);
        $file = $this->createStub(File::class);
        $dir = $this->createStub(Dir::class);

        $interpreter = new Interpreter($box, $file, $dir);

        $this->expectException(Exception::class);
        $interpreter->validate(["tests" => 343]);
    }

    public function testConfigUnknownCodeException(): void
    {
        $box = $this->createStub(Box::class);
        $file = $this->createStub(File::class);
        $dir = $this->createStub(Dir::class);

        $interpreter = new Interpreter($box, $file, $dir);

        $this->expectException(Exception::class);
        $interpreter->validate(["code" => 343]);
    }

    public function testConfigArrayCodeException(): void
    {
        $box = $this->createStub(Box::class);
        $file = $this->createStub(File::class);
        $dir = $this->createStub(Dir::class);

        $file->fake('is')
            ->return(false);

        $dir->fake('is')
            ->return(false);

        $interpreter = new Interpreter($box, $file, $dir);

        $this->expectException(Exception::class);
        $interpreter->validate(["code" => ["file"]]);
    }

    public function testConfigStringCodeException(): void
    {
        $box = $this->createStub(Box::class);
        $file = $this->createStub(File::class);
        $dir = $this->createStub(Dir::class);

        $file->fake('is')
            ->return(false);

        $dir->fake('is')
            ->return(false);

        $interpreter = new Interpreter($box, $file, $dir);

        $this->expectException(Exception::class);
        $interpreter->validate(["code" => "file"]);
    }

    public function testConfigUnknownIgnoreException(): void
    {
        $box = $this->createStub(Box::class);
        $file = $this->createStub(File::class);
        $dir = $this->createStub(Dir::class);

        $interpreter = new Interpreter($box, $file, $dir);

        $this->expectException(Exception::class);
        $interpreter->validate(["ignore" => 343]);
    }

    public function testConfigArrayIgnoreException(): void
    {
        $box = $this->createStub(Box::class);
        $file = $this->createStub(File::class);
        $dir = $this->createStub(Dir::class);

        $file->fake('is')
            ->return(false);

        $dir->fake('is')
            ->return(false);

        $interpreter = new Interpreter($box, $file, $dir);

        $this->expectException(Exception::class);
        $interpreter->validate(["ignore" => ["file"]]);
    }

    public function testConfigStringIgnoreException(): void
    {
        $box = $this->createStub(Box::class);
        $file = $this->createStub(File::class);
        $dir = $this->createStub(Dir::class);

        $file->fake('is')
            ->return(false);

        $dir->fake('is')
            ->return(false);

        $interpreter = new Interpreter($box, $file, $dir);

        $this->expectException(Exception::class);
        $interpreter->validate(["ignore" => "file"]);
    }

    public function testLoadable(): void
    {
        $box = $this->createMock(Box::class);
        $iterator = $this->createMock(Iterator::class);
        $file = $this->createStub(File::class);
        $dir = $this->createStub(Dir::class);

        $box->fake("get")
            ->expect(class: SplFileObject::class,
                arguments: ["filename" => "###"])
            ->return($iterator);

        $iterator->fake("rewind")
            ->return(null); // void

        $iterator->fake("valid")
            ->return(true)
            ->repeat(3);

        $iterator->fake("current")
            ->return("#### ballast")
            ->return("namespace " . __NAMESPACE__)
            ->return("## ballast")
            ->return("class Bla");

        $iterator->fake("next")
            ->return(null) // void
            ->repeat(2);

        $interpreter = new Interpreter($box, $file, $dir);

        $this->validate($interpreter->getLoadable("###"))
            ->as(__NAMESPACE__ . "\\Bla");
    }
}