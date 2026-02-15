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

use Valvoid\Box\Box;
use Valvoid\Reflex\Bus\Bus;
use Valvoid\Reflex\Coverage\Events\Cover;
use Valvoid\Reflex\Coverage\Events\Trigger;
use Valvoid\Reflex\Doubles\Faker;
use Valvoid\Reflex\Doubles\Mock\Double as MockDouble;
use Valvoid\Reflex\Test\Wrapper;
use Valvoid\Reflex\Validations\Schema\Conditions;
use Valvoid\Reflex\Validations\Validation;

class WrapperTest extends Wrapper
{
    private MockDouble&Box $box;
    private object $createMock;
    private object $recycleMock;
    private object $resetMock;
    private object $createStub;
    private object $recycleStub;
    private object $resetStub;
    private object $conditions;
    private Cover $cover;

    public function __construct(Box $box,
        private readonly Validation $validation)
    {
        $this->cover = new Cover(Wrapper::class);

        // due to recursive usage
        // coverage intersects at "broadcast" for this class
        parent::__construct($box, $this->cover);
    }

    public function prepare(): void
    {
        $faker = $this->createMock(Faker::class);
        $validation = $this->createMock(Validation::class);
        $bus = $this->createMock(Bus::class);
        $this->box = $this->createMock(Box::class);
        $this->conditions = $this->createStub(Conditions::class);
        $this->createMock = new class {};
        $this->recycleMock = new class {};
        $this->resetMock = new class {};
        $this->createStub = new class {};
        $this->recycleStub = new class {};
        $this->resetStub = new class {};

        $faker->fake("createMock")
            ->expect(class: "#1")
            ->return($this->createMock)
            ->fake("recycleMock")
            ->expect(class: "#2")
            ->return($this->recycleMock)
            ->fake("resetMock")
            ->expect(class: "#3")
            ->return($this->resetMock)
            ->fake("createStub")
            ->expect(class: "#4")
            ->return($this->createStub)
            ->fake("recycleStub")
            ->expect(class: "#5")
            ->return($this->recycleStub)
            ->fake("resetStub")
            ->expect(class: "#6")
            ->return($this->resetStub)
            ->fake("prepareTest")
            ->return(null)
            ->fake("finalizeTest")
            ->return(null);

        $validation->fake("fail")
            ->expect(message: "#7")
            ->fake("expectException")
            ->expect(class: "#8")
            ->fake("validate")
            ->expect(value: "#9")
            ->return($this->conditions)
            ->fake("prepareTest")
            ->return(null)
            ->fake("finalizeTest")
            ->return(null);

        $bus->fake("broadcast")
            ->expect(event: $this->cover)
            ->expect(event: Trigger::START)
            ->expect(event: Trigger::STOP);

        $this->box->fake("get")
            ->expect(class: Faker::class)
            ->return($faker)
            ->expect(class: Validation::class)
            ->return($validation)
            ->expect(class: Bus::class)
            ->return($bus);

        parent::prepare();
    }

    public function testAbstraction(): void
    {
        $w = new class($this->box, $this->cover) extends Wrapper {};

        $this->validation->validate($w->createMock("#1"))
            ->as($this->createMock);

        $this->validation->validate($w->recycleMock("#2"))
            ->as($this->recycleMock);

        $this->validation->validate($w->resetMock("#3"))
            ->as($this->resetMock);

        $this->validation->validate($w->createStub("#4"))
            ->as($this->createStub);

        $this->validation->validate($w->recycleStub("#5"))
            ->as($this->recycleStub);

        $this->validation->validate($w->resetStub("#6"))
            ->as($this->resetStub);

        $w->fail("#7");
        $w->expectException("#8");

        $this->validation->validate($w->validate("#9"))
            ->as($this->conditions);

        $w->init();
        $w->prepare();
        $w->finalize();
        $w->drop();
    }
}