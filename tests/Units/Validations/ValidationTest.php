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

namespace Valvoid\Reflex\Tests\Units\Validations;

use Exception;
use Throwable;
use Valvoid\Box\Box;
use Valvoid\Reflex\Coverage\Events\Cover;
use Valvoid\Reflex\Test\Wrapper;
use Valvoid\Reflex\Validations\Exception as ValidationException;
use Valvoid\Reflex\Validations\Schema\Schema;
use Valvoid\Reflex\Validations\Validation;

class ValidationTest extends Wrapper
{
    public function __construct(Box $box)
    {
        parent::__construct($box, new Cover(Validation::class));
    }

    public function testValidate(): void
    {
        $schema = $this->createStub(Schema::class);
        $box = $this->createMock(Box::class);
        $validation = new Validation($box);

        $box->fake("get")
            ->return($schema);

        $validation->validate("#");
    }

    public function testExpectException(): void
    {
        $box = $this->createStub(Box::class);
        $validation = new Validation($box);

        $validation->expectException(Exception::class);

        if (!$validation->isExpectedException(new Exception))
            throw new Exception(
                "Exception not set."
            );
    }

    public function testFail(): void
    {
        $box = $this->createStub(Box::class);
        $validation = new Validation($box);

        try {
            $validation->fail("--");

        } catch (Throwable $e) {
            if ($e::class !== ValidationException::class ||
                $e->getMessage() !== "--")
                throw new Exception(
                    "Exception is not same."
                );
        }
    }
}