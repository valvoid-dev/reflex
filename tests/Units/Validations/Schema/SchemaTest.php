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

namespace Valvoid\Reflex\Tests\Units\Validations\Schema;

use stdClass;
use Valvoid\Box\Box;
use Valvoid\Reflex\Coverage\Events\Cover;
use Valvoid\Reflex\Test\Wrapper;
use Valvoid\Reflex\Validations\Exception;
use Valvoid\Reflex\Validations\Schema\Schema;

class SchemaTest extends Wrapper
{
    public function __construct(Box $box)
    {
        parent::__construct($box, new Cover(Schema::class));
    }

    public function testAs(): void
    {
        $schema = new Schema("#");

        $schema->as("#");
        $schema->validate();
    }

    public function testAsOrLogic(): void
    {
        $schema = new Schema("#");

        $schema->asObject()
            ->as("#");
        $schema->validate();
    }

    public function testAsException(): void
    {
        $schema = new Schema("#");

        $this->expectException(Exception::class);
        $schema->as("-");
        $schema->validate();
    }

    public function testAsString(): void
    {
        $schema = new Schema("#");

        $schema->asString();
        $schema->validate();
    }

    public function testAsStringOrLogic(): void
    {
        $schema = new Schema("#");

        $schema->asInt()
            ->asString();
        $schema->validate();
    }

    public function testAsStringException(): void
    {
        $schema = new Schema(22);

        $this->expectException(Exception::class);
        $schema->asString();
        $schema->validate();
    }

    public function testInt(): void
    {
        $schema = new Schema(11);

        $schema->asInt();
        $schema->validate();
    }

    public function testIntOrLogic(): void
    {
        $schema = new Schema(11);

        $schema->asBool()
            ->asInt();
        $schema->validate();
    }

    public function testIntException(): void
    {
        $schema = new Schema("11");

        $this->expectException(Exception::class);
        $schema->asInt();
        $schema->validate();
    }

    public function testAsFloat(): void
    {
        $schema = new Schema(11.0);

        $schema->asFloat();
        $schema->validate();
    }

    public function testAsFloatOrLogic(): void
    {
        $schema = new Schema(11.0);

        $schema->asBool()
            ->asFloat();
        $schema->validate();
    }

    public function testAsFloatException(): void
    {
        $schema = new Schema(11);

        $this->expectException(Exception::class);
        $schema->asFloat();
        $schema->validate();
    }

    public function testAsArray(): void
    {
        $schema = new Schema([]);

        $schema->asArray();
        $schema->validate();
    }

    public function testAsArrayOrLogic(): void
    {
        $schema = new Schema([]);

        $schema->asBool()
            ->asArray();
        $schema->validate();
    }

    public function testAsArrayException(): void
    {
        $schema = new Schema(null);

        $this->expectException(Exception::class);
        $schema->asArray();
        $schema->validate();
    }

    public function testAsObject(): void
    {
        $schema = new Schema(new StdClass);

        $schema->asObject();
        $schema->validate();
    }

    public function testAsObjectOrLogic(): void
    {
        $schema = new Schema(new StdClass);

        $schema->asInt()
            ->asObject();
        $schema->validate();
    }

    public function testAsObjectException(): void
    {
        $schema = new Schema(null);

        $this->expectException(Exception::class);
        $schema->asObject();
        $schema->validate();
    }

    public function testAsBool(): void
    {
        $schema = new Schema(true);

        $schema->asBool();
        $schema->validate();
    }

    public function testAsBoolOrLogic(): void
    {
        $schema = new Schema(true);

        $schema->asObject()
            ->asBool();
        $schema->validate();
    }

    public function testAsBoolException(): void
    {
        $schema = new Schema(33);

        $this->expectException(Exception::class);
        $schema->asBool();
        $schema->validate();
    }

    public function testAsNull(): void
    {
        $schema = new Schema(null);

        $schema->asNull();
        $schema->validate();
    }

    public function testAsNullOrLogic(): void
    {
        $schema = new Schema(null);

        $schema->asObject()
            ->asNull();
        $schema->validate();
    }

    public function testAsNullException(): void
    {
        $schema = new Schema(333);

        $this->expectException(Exception::class);
        $schema->asNull();
        $schema->validate();
    }

    public function testAsNot(): void
    {
        $schema = new Schema(null);

        $schema->asNot(2);
        $schema->validate();
    }

    public function testAsNotAndLogic(): void
    {
        $schema = new Schema(null);

        $schema->asNull()
            ->asNot(2);
        $schema->validate();
    }

    public function testAsNotException(): void
    {
        $schema = new Schema(null);

        $this->expectException(Exception::class);
        $schema->asNot(null);
        $schema->validate();
    }

    public function testAsNumberLessThan(): void
    {
        $schema = new Schema(3);

        $schema->asNumberLessThan(6);
        $schema->validate();
    }

    public function testAsNumberLessThanAndLogic(): void
    {
        $schema = new Schema(3);

        $schema->asInt()
            ->asNumberLessThan(6);
        $schema->validate();
    }

    public function testAsNumberLessThanException(): void
    {
        $schema = new Schema(3);

        $this->expectException(Exception::class);
        $schema->asNumberLessThan(2);
        $schema->validate();
    }

    public function testAsNumberGreaterThan(): void
    {
        $schema = new Schema(3);

        $schema->asNumberGreaterThan(1);
        $schema->validate();
    }

    public function testAsNumberGreaterThanAndLogic(): void
    {
        $schema = new Schema(3);

        $schema->asInt()
            ->asNumberGreaterThan(1);
        $schema->validate();
    }

    public function testAsNumberGreaterThanException(): void
    {
        $schema = new Schema(3);

        $this->expectException(Exception::class);
        $schema->asNumberGreaterThan(6);
        $schema->validate();
    }
}