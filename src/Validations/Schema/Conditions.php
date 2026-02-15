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

namespace Valvoid\Reflex\Validations\Schema;

/**
 *
 */
interface Conditions
{
    /**
     * Validates value as explicit passed value. The result
     * is wrapped into logical OR group that can be extended
     * by logical AND NOT validations.
     *
     * @param mixed $value Passed value.
     * @return Conditions Validations.
     */
    public function as(mixed $value): Conditions;

    /**
     * Validates value as string. The result is wrapped into
     * logical OR group that can be extended by logical AND
     * string validations.
     *
     * @return Conditions Validations.
     */
    public function asString(): Conditions;

    /**
     * Validates value as integer. The result is wrapped into
     * logical OR group that can be extended by logical AND
     * integer validations.
     *
     * @return Conditions Validations.
     */
    public function asInt(): Conditions;

    /**
     * Validates value as float. The result is wrapped into
     * logical OR group that can be extended by logical AND
     * float validations.
     *
     * @return Conditions Validations.
     */
    public function asFloat(): Conditions;

    /**
     * Validates value as array. The result is wrapped into
     * logical OR group that can be extended by logical AND
     * array validations.
     *
     * @return Conditions Validations.
     */
    public function asArray(): Conditions;

    /**
     * Validates value as object. The result is wrapped into
     * logical OR group that can be extended by logical AND
     * object validations.
     *
     * @return Conditions Validations.
     */
    public function asObject(): Conditions;

    /**
     * Validates value as boolean. The result is wrapped into
     * logical OR group that can be extended by logical AND
     * boolean validations.
     *
     * @return Conditions Validations.
     */
    public function asBool(): Conditions;

    /**
     * Validates value as null. The result is wrapped into
     * logical OR.
     *
     * @return Conditions Validations.
     */
    public function asNull(): Conditions;

    /**
     * Validates value as not explicit passed value. The result
     * is logical AND that extends previous validations if any
     * otherwise its standalone.
     *
     * @param mixed $value Passed value.
     * @return Conditions Validations.
     */
    public function asNot(mixed $value): Conditions;

    /**
     * Validates value as number less than passed value. The result
     * is logical AND that extends previous validations if any
     * otherwise its standalone.
     *
     * @param mixed $value Passed value.
     * @return Conditions Validations.
     */
    public function asNumberLessThan(float $value): Conditions;

    /**
     * Validates value as number greater than passed value. The
     * result is logical AND that extends previous validations if any
     * otherwise its standalone.
     *
     * @param mixed $value Passed value.
     * @return Conditions Validations.
     */
    public function asNumberGreaterThan(float $value): Conditions;
}