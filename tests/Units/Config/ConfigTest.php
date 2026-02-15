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

namespace Valvoid\Reflex\Tests\Units\Config;

use Exception;
use Valvoid\Box\Box;
use Valvoid\Reflex\Bus\Bus;
use Valvoid\Reflex\Config\Config;
use Valvoid\Reflex\Config\Interpreter;
use Valvoid\Reflex\Config\Normalizer;
use Valvoid\Reflex\Coverage\Coverage;
use Valvoid\Reflex\Coverage\Events\Cover;
use Valvoid\Reflex\Doubles\Faker;
use Valvoid\Reflex\Runners\Runner;
use Valvoid\Reflex\Runners\Test\Runner as DefaultRunner;
use Valvoid\Reflex\Test\Wrapper;
use Valvoid\Reflex\Validations\Validation;
use Valvoid\Reflex\Wrappers\Dir;
use Valvoid\Reflex\Wrappers\File;

class ConfigTest extends Wrapper
{
    private Config $config;

    public function __construct(Box $box)
    {
        parent::__construct($box, new Cover(Config::class));
    }

    public function testConfigFile(): void
    {
        $box = $this->createMock(Box::class);
        $interpreter = $this->createMock(Interpreter::class);
        $normalizer = $this->createMock(Normalizer::class);
        $dir = $this->createMock(Dir::class);
        $file = $this->createMock(File::class);

        // own relative root dir
        $dir->fake("getDirname")
            ->return("#0");

        // has extensions.php in state
        $file->fake("is")
            ->expect(file: "#0/state/extensions.php")
            ->return(true);

        $file->fake("require")
            // load extensions and
            ->expect(file: "#0/state/extensions.php")
            ->return(["/config" => ["#1"]])
            // mapped config file
            ->expect(file: "#1")
            ->return(["#2"]);

        // not dir - mapped extension as file
        $dir->fake("is")
            ->expect(dir: "#1")
            ->return(false);

        $box->fake("get")
            ->expect(class: Interpreter::class)
            ->return($interpreter)
            ->expect(class: Normalizer::class)
            ->return($normalizer);

        $interpreter->fake("validateSchema")
            ->expect(file: "#1", content: ["#2"]);

        $normalizer->fake("overlay")
            ->expect(config: [], layer: ["#2"])
            ->set(config: ["####" => []]);

        $this->config = new Config($box, $dir, $file);
    }

    public function testSetUpRunner(): void
    {
        $box = $this->resetMock(Box::class);
        $box->fake("map")
            ->expect(class: DefaultRunner::class,
                abstraction: Runner::class);

        $box->fake("inject")
            ->expect(class: DefaultRunner::class,
                arguments: ["config" => []]);

        $box->fake("recycle")
            ->expect(classes: [Faker::class,
                Coverage::class,
                Validation::class,
                Bus::class]);

        $this->config->setUpRunner("####");
    }

    public function testUnknowWrapperException(): void
    {
        $this->expectException(Exception::class);
        $this->config->setUpRunner("##");
    }

    public function testConfigDirectory(): void
    {
        $box = $this->createMock(Box::class);
        $interpreter = $this->createMock(Interpreter::class);
        $normalizer = $this->createMock(Normalizer::class);
        $dir = $this->createMock(Dir::class);
        $file = $this->createMock(File::class);

        // own relative root dir
        $dir->fake("getDirname")
            ->return("#0");

        // has extensions.php in state
        $file->fake("is")
            ->expect(file: "#0/state/extensions.php")
            ->return(true) // inherit true
            ->expect(file: "#1/#2") // files inside dir
            ->expect(file: "#1/#3");

        $file->fake("require")
            // load extensions and
            ->expect(file: "#0/state/extensions.php")
            ->return(["/config" => ["#1"]])
            // mapped config file
            ->expect(file: "#1/#2")
            ->return(["#22"])
            ->expect(file: "#1/#3")
            ->return(["#33"]);

        // mapped extension is a dir
        $dir->fake("is")
            ->expect(dir: "#1")
            ->return(true);

        // config files inside mapped dir
        // ascending order
        $dir->fake("getFilenames")
            ->expect(dir: "#1")
            ->return(["#2", "#3"]);

        $box->fake("get")
            ->expect(class: Interpreter::class)
            ->return($interpreter)
            ->expect(class: Normalizer::class)
            ->return($normalizer)
            ->expect(class: Interpreter::class)
            ->return($interpreter)
            ->expect(class: Normalizer::class)
            ->return($normalizer);

        $interpreter->fake("validateSchema")
            ->expect(file: "#1/#2", content: ["#22"])
            ->expect(file: "#1/#3", content: ["#33"]);

        $normalizer->fake("overlay")
            ->expect(config: [], layer: ["#22"])
            ->set(config: ["####" => []]) // inherit
            ->expect(config: ["####" => []], layer: ["#33"]);

        new Config($box, $dir, $file);
    }

    public function testRuntimeConfigLayer(): void
    {
        $box = $this->createMock(Box::class);
        $interpreter = $this->createMock(Interpreter::class);
        $normalizer = $this->createMock(Normalizer::class);
        $dir = $this->recycleMock(Dir::class);
        $file = $this->recycleMock(File::class);

        $box->fake("get")
            ->expect(class: Interpreter::class)
            ->return($interpreter)
            ->expect(class: Normalizer::class)
            ->return($normalizer)
            ->expect(class: Interpreter::class)
            ->return($interpreter)
            ->expect(class: Normalizer::class)
            ->return($normalizer)
            ->expect(class: Interpreter::class)
            ->return($interpreter)
            ->expect(class: Normalizer::class)
            ->return($normalizer);

        $interpreter->fake("validateSchema")
            ->expect(file: "#1/#2", content: ["#22"])
            ->expect(file: "#1/#3", content: ["#33"])
            ->expect(file: "runtime", content: ["#r"]);

        $normalizer->fake("overlay")
            ->expect(config: [], layer: ["#22"])
            ->set(config: ["####" => []]) // inherit
            ->expect(config: ["####" => []], layer: ["#33"])
            ->expect(config: ["####" => []], layer: ["#r"]);

        new Config($box, $dir, $file, ["#r"]);
    }
}