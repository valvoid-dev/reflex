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

namespace Valvoid\Reflex\Doubles;

use Exception;
use ReflectionClass;
use ReflectionException;
use Valvoid\Box\Box;
use Valvoid\Reflex\Doubles\Mock\Double as MockDouble;
use Valvoid\Reflex\Doubles\Stub\Double as StubDouble;

/**
 * Logic to double objects used in testable code.
 */
class Faker
{
    /** @var array Initialised test doubles. */
    private array $doubles = [];

    /** @var string Current builder property name. */
    private string $builder;

    /**
     * Constructs the faker.
     *
     * @param Box $box Dependency injection container.
     */
    public function __construct(private readonly Box $box) {}

    /**
     * Set up clean objects
     */
    public function prepareTest(): void
    {
        // reset and create
        // do not validate
        foreach ($this->doubles as &$double) {
            $double["builder"]->recycle();

            // reset selection
            if ($double["double"] instanceof MockDouble)
                $double["valid"] = true;
        }
    }

    /**
     * Runs lazy part of a test.
     *
     * @throws Exception
     */
    public function finalizeTest(): void
    {
        foreach ($this->doubles as $double)
            if ($double["double"] instanceof MockDouble)

                // only selected
                if ($double["valid"] === false)
                    $double["builder"]->validate();
    }

    /**
     * Creates stub double.
     *
     * @template T
     * @param class-string<T> $class
     * @return StubDouble&T Instance of the requested class.
     * @throws ReflectionException
     * @throws Exception
     */
    public function createStub(string $class): object
    {
        $stub = str_replace('\\', '_', $class) .
            "Stub";

        if (!class_exists($stub, false))
            $this->evaluateCode($class, $stub, "Stub");

        $double = new $stub;
        $reflection = new ReflectionClass($double);
        $this->doubles[$stub] = [
            "double" => $double,
            "builder" => $reflection->getProperty(
                $this->getBuilderName($reflection))
                ->getValue($double),
        ];

        return $double;
    }

    /**
     * Recycles existing stub.
     *
     * @template T
     * @param class-string<T> $class
     * @return StubDouble&T Instance of the requested class.
     */
    public function recycleStub(string $class): object
    {
        $stub = str_replace('\\', '_', $class) .
            "Stub";

        // reset progress
        $this->doubles[$stub]["builder"]
            ->recycle();

        return $this->doubles[$stub]["double"];
    }

    /**
     * Resets existing stub.
     *
     * @template T
     * @param class-string<T> $class
     * @return StubDouble&T Instance of the requested class.
     */
    public function resetStub(string $class): object
    {
        $stub = str_replace('\\', '_', $class) .
            "Stub";

        // reset progress
        $this->doubles[$stub]["builder"]
            ->reset();

        return $this->doubles[$stub]["double"];
    }

    /**
     * Creates mock double.
     *
     * @template T
     * @param class-string<T> $class
     * @return MockDouble&T Instance of the requested class.
     * @throws ReflectionException
     * @throws Exception
     */
    public function createMock(string $class): object
    {
        $mock = str_replace('\\', '_', $class) .
            "Mock";

        if (!class_exists($mock, false))
            $this->evaluateCode($class, $mock, "Mock");

        $double = new $mock;
        $reflection = new ReflectionClass($double);
        $this->doubles[$mock] = [
            "double" => $double,
            "valid" => false, // in use for current test
            "builder" => $reflection->getProperty(
                $this->getBuilderName($reflection))
                ->getValue($double),
        ];

        return $double;
    }

    /**
     * Recycles existing mock.
     *
     * @template T
     * @param class-string<T> $class
     * @return MockDouble&T Instance of the requested class.
     */
    public function recycleMock(string $class): object
    {
        $mock = str_replace('\\', '_', $class) .
            "Mock";

        // reset progress
        $this->doubles[$mock]["builder"]
            ->recycle();

        $this->doubles[$mock]["valid"] = false;

        return $this->doubles[$mock]["double"];
    }

    /**
     * Resets existing mock.
     *
     * @template T
     * @param class-string<T> $class
     * @return MockDouble&T Instance of the requested class.
     */
    public function resetMock(string $class): object
    {
        $mock = str_replace('\\', '_', $class) .
            "Mock";

        // reset progress
        $this->doubles[$mock]["builder"]
            ->reset();

        $this->doubles[$mock]["valid"] = false;

        return $this->doubles[$mock]["double"];
    }

    /**
     * @param ReflectionClass $reflection
     * @return string
     */
    private function getBuilderName(ReflectionClass $reflection): string
    {
        $builder = "builder";

        while (!$reflection->hasProperty($builder))
            $builder .= "_";

        return $builder;
    }

    /**
     * @param string $class
     * @param string $double
     * @param string $type
     * @throws ReflectionException
     * @throws Exception
     */
    private function evaluateCode(string $class, string $double,
        string $type): void
    {
        $this->builder = "builder";
        $reflection = $this->box->get(ReflectionClass::class,
            objectOrClass: $class);

        // prevent naming conflict
        while ($reflection->hasProperty($this->builder))
            $this->builder .= "_";

        if ($reflection->isEnum())
            throw new Exception(
                "Cant double passed enum '$class'. " .
                "Enums cant be extended."
            );

        $namespace = "Valvoid\Reflex\Doubles\\$type";
        $code = "use $namespace\Builder;".
            "use $namespace\Double;";

        if ($reflection->isReadOnly())
            $code .= "readonly ";

        $code .= "class $double ";

        // implements
        if ($reflection->isInterface())
            $code .= "implements Double, $class" .
                "{";

        // use
        elseif ($reflection->isTrait())
            $code .= "implements Double" .
                "{use $class;";

        // extends
        else $code .= "extends $class implements Double" .
            "{";

        $code .= "private Builder \$$this->builder;" .
            "function __construct(mixed ...\$args){" .
            "\$this->$this->builder = new Builder;}" .
            "function fake(...\$args):Builder{" .
            "return \$this->{$this->builder}->fake(...\$args);}" .
            $this->getMethods($class);

        eval($code);
    }

    /**
     * @param string $class
     * @return string
     * @throws ReflectionException
     */
    private function getMethods(string $class): string
    {
        $methods = "";
        $reflection = $this->box->get(ReflectionClass::class,
            objectOrClass: $class);

        foreach ($reflection->getMethods() as $method) {
            if ($method->isConstructor() ||
                $method->isFinal())
                continue;

            if ($method->isStatic())
                $methods .= "static ";

            if (!$method->hasReturnType())
                $methods .= "#[\ReturnTypeWillChange] ";

            $methods .= "function " . $method->getName() . "(";
            $params =
            $arguments = [];

            // trigger type __toString
            // do not handle each type individually
            foreach ($method->getParameters() as $i => $param) {
                $params[$i] = "mixed "; // take everything

                if ($param->isPassedByReference())
                    $params[$i] .= "&";

                if ($param->isVariadic())
                    $params[$i] .= "...";

                $name = $param->getName();
                $arguments[$i] = "$name: $$name";
                $params[$i] .= "$$name";

                if ($param->isDefaultValueAvailable()) {
                    if ($param->isDefaultValueConstant())
                        $params[$i] .= " = " .
                            $param->getDefaultValueConstantName();

                    else {
                        $value = $param->getDefaultValue();

                        if (is_object($value))
                            $params[$i] .= " = new " . $value::class;

                        elseif (is_string($value)) {
                            if ($value === '"' || $value === '\\')
                                $value = "\\$value";

                            $params[$i] .= " = \"$value\"";

                        } elseif (is_null($value))
                            $params[$i] .= " = null";

                        elseif (is_bool($value))
                            $params[$i] .= " = " . ($value ?
                                    'true' :
                                    'false');

                        elseif (is_array($value))
                            $params[$i] .= " = []";

                        else $params[$i] .= " = $value";
                    }

                // actually default value
                } elseif (!$param->isVariadic() &&
                    $param->isOptional())
                    $params[$i] .= " = null";
            }

            $methods .= implode(", ", $params) . ")";

            // trigger type __toString
            // do not handle each type individually
            if ($method->hasReturnType()) {
                $returnType = $method->getReturnType();
                $methods .= ": $returnType {";

                if ($returnType != "void")
                    $methods .= "return ";

            } else $methods .= "{return ";

            $arguments = $arguments ?
                ", " . implode(", ", $arguments) :
                "";

            $methods .= "\$this->" . $this->builder .
                "->execute(__FUNCTION__$arguments);}";
        }

        return "$methods}";
    }
}