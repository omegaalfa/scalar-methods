<?php

declare(strict_types=1);

namespace Omegaalfa\ScalarMethods\Tests;

use DivisionByZeroError;
use InvalidArgumentException;
use Closure;
use RangeException;
use RoundingMode;
use ValueError;
use Omegaalfa\ScalarMethods\Arr;
use Omegaalfa\ScalarMethods\Bools;
use Omegaalfa\ScalarMethods\Floats;
use Omegaalfa\ScalarMethods\Ints;
use Omegaalfa\ScalarMethods\Num;
use Omegaalfa\ScalarMethods\Str;
use PHPUnit\Framework\TestCase;

final class ScalarMethodsTest extends TestCase
{
    public function testStringCompositionAndPredicates(): void
    {
        self::assertSame('hello-world.html', Str::append('.html')(Str::replace(' ', '-')(Str::toLower(Str::trim(' Hello World ')))));
        self::assertSame(3, Str::length('abc'));
        self::assertTrue(Str::contains('b')('abc'));
        self::assertTrue(Str::startsWith('a')('abc'));
        self::assertTrue(Str::endsWith('c')('abc'));
        self::assertSame('bcd', Str::substring(1, 3)('abcde'));
        self::assertSame(['a', 'b'], Str::split(',')('a,b'));
        self::assertSame('xabc', Str::prepend('x')('abc'));
        self::assertSame('ABC..', Str::pad(5, '.')(Str::toUpper('abc')));
        self::assertSame('abc', Str::trim('xxabcxx', 'x'));
        self::assertSame('cdef', Str::substring(2)('abcdef'));
        self::assertSame(['a', 'b,c'], Str::split(',', 2)('a,b,c'));
        self::assertSame('abcdef', Str::replace(['.', '/', '…'], '')('a.b/c…d.e.f'));
        self::assertFalse(Str::contains('z')('abc'));
        self::assertFalse(Str::startsWith('z')('abc'));
        self::assertFalse(Str::endsWith('z')('abc'));
    }

    public function testPhaseOneStringOperationsAreByteOrientedAndComposable(): void
    {
        self::assertTrue(Str::isEmpty(''));
        self::assertFalse(Str::isEmpty(' '));
        self::assertSame('ababab', Str::repeat(3)('ab'));
        self::assertSame('', Str::repeat(0)('ab'));
        self::assertSame('value', Str::removePrefix('prefix-')('value'));
        self::assertSame('value', Str::removeSuffix('-suffix')('value'));
        self::assertSame('value', Str::removePrefix('')('value'));
        self::assertSame('value', Str::removeSuffix('')('value'));
        self::assertSame('value', Str::removePrefix('prefix-')('prefix-value'));
        self::assertSame('value', Str::removeSuffix('-suffix')('value-suffix'));
        self::assertSame("\xC3", Str::removeSuffix("\xA9")("\xC3\xA9"));
        self::assertSame('abab', 'ab' |> Str::repeat(2));
    }

    public function testRepeatRejectsNegativeConfiguration(): void
    {
        $this->expectException(ValueError::class);
        Str::repeat(-1);
    }

    public function testNativePipeCompositionAcrossFamilies(): void
    {
        $result = '  10  '
            |> Str::trim(...)
            |> Str::toLower(...)
            |> (static fn (string $value): int => (int) $value)
            |> Ints::multiply(2);

        self::assertSame(20, $result);
    }

    public function testPartialFunctionApplicationComposesOnPhp86AndNewer(): void
    {
        if (PHP_VERSION_ID < 80600) {
            self::markTestSkipped('PFA requires PHP 8.6 or newer.');
        }

        /** @var Closure(string): string $replaceSpaces */
        $replaceSpaces = eval(<<<'PHP'
            return str_replace(' ', '-', ?);
        PHP);

        self::assertSame('hello-world', $replaceSpaces('hello world'));
        self::assertSame('hello-world', 'hello world' |> $replaceSpaces(...));

        /** @var Closure(float): int $toInt */
        $toInt = eval(<<<'PHP'
            return \Omegaalfa\ScalarMethods\Floats::toInt(?);
        PHP);

        self::assertSame(3, $toInt(3.9));
        self::assertSame(3, 3.9 |> $toInt(...));
    }

    public function testUnicodeUsesMultibyteWhenAvailable(): void
    {
        if (extension_loaded('mbstring')) {
            if (PHP_VERSION_ID >= 80600) {
                self::assertSame(4, Str::unicodeLength("O\x6C\xC3\xA1!"));
                self::assertSame('61c3a7c3a36f', bin2hex(Str::toLowerUnicode("A\xC3\x87\xC3\x83O")));
                self::assertSame('41c387c3834f', bin2hex(Str::toUpperUnicode("a\xC3\xA7\xC3\xA3o")));
            } else {
                $script = <<<'PHP'
require 'vendor/autoload.php';
if (!extension_loaded('mbstring')) { exit(2); }
if (\Omegaalfa\ScalarMethods\Str::unicodeLength("O\x6C\xC3\xA1!") !== 4) { exit(1); }
if (bin2hex(\Omegaalfa\ScalarMethods\Str::toLowerUnicode("A\xC3\x87\xC3\x83O")) !== '61c3a7c3a36f') { exit(1); }
if (bin2hex(\Omegaalfa\ScalarMethods\Str::toUpperUnicode("a\xC3\xA7\xC3\xA3o")) !== '41c387c3834f') { exit(1); }
PHP;
                exec(escapeshellarg(PHP_BINARY) . ' -d xdebug.mode=off -r ' . escapeshellarg($script), $output, $status);
                self::assertSame(0, $status, implode(PHP_EOL, $output));
            }
        } else {
            $this->expectException(\LogicException::class);
            Str::unicodeLength("O\x6C\xC3\xA1!");
        }
        self::assertSame(5, Str::length("O\x6C\xC3\xA1!"));
    }

    public function testUnicodeMethodsFailExplicitlyWithoutMbstring(): void
    {
        $script = <<<'PHP'
require 'vendor/autoload.php';
if (extension_loaded('mbstring')) { exit(2); }
try { \Omegaalfa\ScalarMethods\Str::unicodeLength('Olá!'); } catch (\LogicException) { exit(0); }
exit(1);
PHP;
        $phpBinary = getenv('SCALAR_METHODS_NO_MBSTRING_PHP') ?: PHP_BINARY;
        exec(escapeshellarg($phpBinary) . ' -n -r ' . escapeshellarg($script), $output, $status);

        self::assertSame(0, $status, implode(PHP_EOL, $output));
    }

    public function testUnicodeMethodsRejectInvalidUtf8(): void
    {
        if (!extension_loaded('mbstring')) {
            self::markTestSkipped('Invalid UTF-8 validation requires ext-mbstring.');
        }

        foreach ([
            static fn (): string => Str::toLowerUnicode("\xFF"),
            static fn (): string => Str::toUpperUnicode("\xC3("),
            static fn (): string => (string) Str::unicodeLength("\xED\xA0\x80"),
        ] as $operation) {
            try {
                $operation();
                self::fail('Invalid UTF-8 was accepted.');
            } catch (InvalidArgumentException) {
                self::assertTrue(true);
            }
        }
    }

    public function testIntegerOperationsPreserveNativeOverflowAndArithmetic(): void
    {
        self::assertSame(5, Ints::abs(-5));
        self::assertSame(6, Ints::add(1)(5));
        self::assertSame(4, Ints::subtract(1)(5));
        self::assertSame(10, Ints::multiply(2)(5));
        self::assertSame(2.5, Ints::divide(2)(5));
        self::assertSame(1, Ints::modulo(2)(5));
        self::assertTrue(Ints::isOdd(5));
        self::assertTrue(Ints::isEven(4));
        self::assertFalse(Ints::isEven(3));
        self::assertFalse(Ints::isOdd(4));
        self::assertSame(3, Ints::clamp(3, 7)(1));
        self::assertSame(5.0, Ints::toFloat(5));
        self::assertIsFloat(Ints::increment(PHP_INT_MAX));
        self::assertSame((float) PHP_INT_MAX + 1, Ints::increment(PHP_INT_MAX));
        self::assertSame(PHP_INT_MAX, Ints::increment(PHP_INT_MAX - 1));
        self::assertSame(-5, Ints::negate(5));
        self::assertSame(4, Ints::decrement(5));
        self::assertIsFloat(Ints::abs(PHP_INT_MIN));
        self::assertSame((float) PHP_INT_MAX + 1, Ints::abs(PHP_INT_MIN));
        self::assertSame((float) PHP_INT_MIN - 1, Ints::decrement(PHP_INT_MIN));
        self::assertSame(PHP_INT_MIN, Ints::decrement(PHP_INT_MIN + 1));
        self::assertSame((float) PHP_INT_MAX + 1, Ints::negate(PHP_INT_MIN));
        self::assertSame(7, Ints::clamp(3, 7)(9));
        self::assertSame(5, Ints::clamp(5, 5)(5));
    }

    public function testNumericInvalidRangesAndDivisionAreRejected(): void
    {
        $this->expectException(DivisionByZeroError::class);
        Ints::divide(0);
    }

    public function testModuloByZeroIsRejected(): void
    {
        $this->expectException(DivisionByZeroError::class);
        Ints::modulo(0);
    }

    public function testEmptyStringSeparatorIsRejected(): void
    {
        $this->expectException(ValueError::class);
        Str::split('');
    }

    public function testInvalidClampRangeIsRejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Floats::clamp(2.0, 1.0);
    }

    public function testFloatClampRejectsNaNBoundsAndPreservesNaNValues(): void
    {
        foreach ([[NAN, 1.0], [1.0, NAN]] as [$min, $max]) {
            try {
                Floats::clamp($min, $max);
                self::fail('NaN clamp bounds were accepted.');
            } catch (InvalidArgumentException) {
                self::assertTrue(true);
            }
        }
    }

    public function testFloatClampPreservesNaNAndSupportsInfiniteBounds(): void
    {
        $result = Floats::clamp(1.0, 2.0)(NAN);

        self::assertTrue(is_nan($result));
        self::assertSame(INF, Floats::clamp(-INF, INF)(INF));
        self::assertSame(-INF, Floats::clamp(-INF, INF)(-INF));
    }

    public function testFloatDivisionByZeroIsRejected(): void
    {
        $this->expectException(DivisionByZeroError::class);
        Floats::divide(0.0);
    }

    public function testFloatBooleanAndGenericNumericOperations(): void
    {
        self::assertSame(2.5, Floats::add(1.0)(1.5));
        self::assertSame(0.5, Floats::subtract(1.0)(1.5));
        self::assertSame(3.0, Floats::multiply(2.0)(1.5));
        self::assertSame(0.75, Floats::divide(2.0)(1.5));
        self::assertTrue(Floats::isFinite(1.0));
        self::assertTrue(Floats::isNaN(NAN));
        self::assertSame(1, Floats::toInt(1.9));
        self::assertSame(2.5, Floats::abs(-2.5));
        self::assertSame(-2.5, Floats::negate(2.5));
        self::assertSame(1.0, Floats::clamp(1.0, 2.0)(0.0));
        self::assertSame(2.0, Floats::clamp(1.0, 2.0)(3.0));
        self::assertSame(1.0, Floats::clamp(1.0, 1.0)(1.0));
        self::assertFalse(Floats::isFinite(INF));
        self::assertSame(INF, Floats::abs(-INF));
        self::assertTrue(Floats::isNaN(Floats::add(INF)(-INF)));
        self::assertEqualsWithDelta(0.3, Floats::add(0.2)(0.1), PHP_FLOAT_EPSILON);
        self::assertTrue(Bools::not(false));
        self::assertTrue(Bools::andWith(true)(true));
        self::assertFalse(Bools::andWith(true)(false));
        self::assertFalse(Bools::andWith(false)(true));
        self::assertTrue(Bools::orWith(true)(false));
        self::assertFalse(Bools::orWith(false)(false));
        self::assertSame('true', Bools::toString(true));
        self::assertSame(1, Bools::toInt(true));
        self::assertTrue(Num::isInt(1));
        self::assertTrue(Num::isFloat(1.0));
        self::assertSame('1', Num::toString(1));
        self::assertSame(2, Num::abs(-2));
        self::assertSame(2, Num::minimum(2)(3));
        self::assertSame(3, Num::maximum(3)(2));
        self::assertSame(1.5, Num::minimum(1.5)(2));
        self::assertSame(2.5, Num::maximum(2.5)(2));
    }

    public function testFloatToIntTruncatesRepresentableValuesWithoutWarnings(): void
    {
        $warning = null;
        set_error_handler(static function (int $severity, string $message) use (&$warning): bool {
            $warning = [$severity, $message];

            return true;
        });

        self::assertSame(-1, Floats::toInt(-1.9));
        self::assertSame(1, Floats::toInt(1.9));
        self::assertSame(PHP_INT_MIN, Floats::toInt((float) PHP_INT_MIN));

        restore_error_handler();
        self::assertNull($warning);
    }

    public function testFloatToIntRejectsNonRepresentableValues(): void
    {
        foreach ([(float) PHP_INT_MAX, PHP_FLOAT_MAX, INF, -INF, NAN] as $value) {
            try {
                Floats::toInt($value);
                self::fail('Non-representable float was accepted.');
            } catch (RangeException) {
                self::assertTrue(true);
            }
        }

        if (sprintf('%.0f', (float) PHP_INT_MAX) === (string) PHP_INT_MAX) {
            self::assertSame(PHP_INT_MAX, Floats::toInt((float) PHP_INT_MAX));
        }
    }

    public function testFloatToIntAcceptsThePlatformMaximumWhenExactlyRepresentable(): void
    {
        if (sprintf('%.0f', (float) PHP_INT_MAX) !== (string) PHP_INT_MAX) {
            self::markTestSkipped('PHP_INT_MAX is not exactly representable as a float on this platform.');
        }

        self::assertSame(PHP_INT_MAX, Floats::toInt((float) PHP_INT_MAX));
    }

    public function testNumPropagatesNaNAndNormalizesSignedZero(): void
    {
        self::assertTrue(is_nan(Num::minimum(NAN)(1.0)));
        self::assertTrue(is_nan(Num::minimum(1.0)(NAN)));
        self::assertTrue(is_nan(Num::maximum(NAN)(1.0)));
        self::assertTrue(is_nan(Num::maximum(1.0)(NAN)));

        $minimum = Num::minimum(0.0)(-0.0);
        $maximum = Num::maximum(-0.0)(0.0);
        self::assertSame(-INF, fdiv(1.0, $minimum));
        self::assertSame(INF, fdiv(1.0, $maximum));

        self::assertSame(INF, fdiv(1.0, Num::minimum(1)(0)));
        self::assertSame(-INF, fdiv(1.0, Num::maximum(-0.0)(-1)));
        self::assertSame(-INF, fdiv(1.0, Num::minimum(0.0)(0.0)));
        self::assertSame(INF, fdiv(1.0, Num::maximum(-0.0)(-0.0)));
    }

    public function testNumConfiguredComparisonsPropagateNaNFromTheReceiver(): void
    {
        $minimum = Num::minimum(1.0);
        $maximum = Num::maximum(1.0);

        self::assertTrue(is_nan($minimum(NAN)));
        self::assertTrue(is_nan($maximum(NAN)));
    }

    public function testNumPreservesNativeTypesForNonZeroTies(): void
    {
        $minimumInt = Num::minimum(2)(2.0);
        $maximumFloat = Num::maximum(2.0)(2);

        self::assertSame(min(2, 2.0), $minimumInt);
        self::assertSame(max(2.0, 2), $maximumFloat);
    }

    public function testIntsDocumentsNativeNumericPromotionInComposition(): void
    {
        self::assertSame(1.5, Ints::add(0.5)(1));
        self::assertSame(1.5, Ints::multiply(0.5)(3));
        self::assertTrue(is_nan(Ints::add(NAN)(1)));
        self::assertSame(2.5, 5 |> Ints::divide(2));
    }

    public function testConfiguredOperationsReturnClosures(): void
    {
        self::assertInstanceOf(Closure::class, Str::replace('a', 'b'));
        self::assertInstanceOf(Closure::class, Str::contains('a'));
        self::assertInstanceOf(Closure::class, Arr::contains('a'));
        self::assertInstanceOf(Closure::class, Ints::add(1));
        self::assertInstanceOf(Closure::class, Floats::add(1.0));
        self::assertInstanceOf(Closure::class, Bools::andWith(true));
        self::assertInstanceOf(Closure::class, Num::minimum(1));
    }

    public function testArrayOperationsAreStrictAndEmptySafe(): void
    {
        $value = ['a' => 1, 'b' => 2];
        self::assertSame(2, Arr::count($value));
        self::assertFalse(Arr::isEmpty($value));
        self::assertSame(1, Arr::first($value));
        self::assertSame(2, Arr::last($value));
        self::assertTrue(Arr::contains(2)($value));
        self::assertFalse(Arr::contains('2')($value));
        self::assertFalse(Arr::isList($value));
        self::assertTrue(Arr::isList([]));
        self::assertTrue(Arr::hasKey('a')($value));
        self::assertFalse(Arr::hasKey('missing')($value));
        self::assertTrue(Arr::hasKey('nullable')(['nullable' => null]));
        self::assertSame('1|2', Arr::join('|')([1, 2]));
        self::assertSame('12', Arr::join()([1, 2]));
        self::assertSame('|1', Arr::join('|')([null, 1]));
        $warning = null;
        set_error_handler(static function (int $severity, string $message) use (&$warning): bool {
            $warning = [$severity, $message];

            return true;
        });
        self::assertSame('Array', Arr::join()([[1]]));
        restore_error_handler();
        self::assertSame(E_WARNING, $warning[0]);
        self::assertSame('Array to string conversion', $warning[1]);
        $resource = fopen('php://memory', 'rb');
        self::assertIsResource($resource);
        self::assertStringStartsWith('Resource id #', Arr::join()([$resource]));
        fclose($resource);
        self::assertSame('stringable', Arr::join()([new class () implements \Stringable {
            public function __toString(): string
            {
                return 'stringable';
            }
        }]));
        self::assertSame([1, 2], Arr::values($value));
        self::assertSame(['a', 'b'], Arr::keys($value));
        self::assertSame([0, 'a' => 1, 'b' => 2], Arr::prepend(0)($value));
        self::assertSame(['a' => 1, 'b' => 2, 3], Arr::append(3)($value));
        self::assertSame(['a' => 1], Arr::slice(0, 1)($value));
        self::assertSame(['b' => 2, 'a' => 1], Arr::reverse()($value));
        self::assertSame(['b' => 2, 'a' => 1], Arr::reverse(true)($value));
        self::assertSame([20], Arr::slice(1, 1)([10, 20]));
        self::assertSame([1 => 20], Arr::slice(1, 1, true)([10, 20]));
        self::assertSame([1 => 20, 0 => 10], Arr::reverse(true)([10, 20]));
        self::assertSame([20, 10], Arr::reverse()([10, 20]));
        self::assertTrue(Arr::isEmpty([]));
        self::assertNull(Arr::first([]));
        self::assertNull(Arr::last([]));
    }

    public function testArraySearchPredicatesPreserveValuesKeysAndNulls(): void
    {
        $value = ['first' => null, 3 => 10, 8 => 20];

        self::assertNull(Arr::find(static fn (mixed $item): bool => $item === null)($value));
        self::assertSame(20, Arr::find(static fn (mixed $item): bool => is_int($item) && $item > 10)($value));
        self::assertSame('first', Arr::findKey(static fn (mixed $item): bool => $item === null)($value));
        self::assertSame(8, Arr::findKey(static fn (mixed $item): bool => is_int($item) && $item > 10)($value));
        self::assertNull(Arr::find(static fn (mixed $item): bool => false)([]));
        self::assertNull(Arr::findKey(static fn (mixed $item): bool => false)([]));
    }

    public function testArrayAnyAndAllShortCircuitAndHandleEmptyArrays(): void
    {
        $visited = [];
        $any = Arr::any(static function (int $item) use (&$visited): bool {
            $visited[] = $item;

            return $item === 2;
        });

        self::assertTrue($any([4 => 1, 9 => 2, 12 => 3]));
        self::assertSame([1, 2], $visited);

        $visited = [];
        $all = Arr::all(static function (int $item) use (&$visited): bool {
            $visited[] = $item;

            return $item < 3;
        });

        self::assertFalse($all([4 => 1, 9 => 3, 12 => 2]));
        self::assertSame([1, 3], $visited);
        self::assertFalse(Arr::any(static fn (mixed $item): bool => true)([]));
        self::assertTrue(Arr::all(static fn (mixed $item): bool => false)([]));
    }

    public function testArraySearchPredicatesRequireStrictBooleanCallbacks(): void
    {
        foreach ([Arr::find(...), Arr::findKey(...), Arr::any(...), Arr::all(...)] as $factory) {
            try {
                $factory(static fn (mixed $item): int => 1)([1]);
                self::fail('A non-boolean predicate result was accepted.');
            } catch (\TypeError) {
                self::assertTrue(true);
            }

            try {
                $factory(static fn (int $item): bool => true)(['1']);
                self::fail('A scalar callback coercion was accepted.');
            } catch (\TypeError) {
                self::assertTrue(true);
            }
        }
    }

    public function testArraySearchPredicatesRejectInvalidCallablesAndPropagateExceptions(): void
    {
        foreach ([Arr::find(...), Arr::findKey(...), Arr::any(...), Arr::all(...)] as $factory) {
            try {
                $factory('not_a_real_callable');
                self::fail('An invalid predicate callable was accepted.');
            } catch (\TypeError) {
                self::assertTrue(true);
            }
        }

        $this->expectException(\RuntimeException::class);
        Arr::find(static function (mixed $item): bool {
            throw new \RuntimeException('predicate failed');
        })(['value']);
    }

    public function testArraySearchPredicatesComposeWithPipeAndPfaWhenAvailable(): void
    {
        self::assertSame(3, [1, 2, 3] |> Arr::find(static fn (int $item): bool => $item > 2));
        self::assertSame('a', ['a' => 1, 'b' => 2] |> Arr::findKey(static fn (int $item): bool => $item > 0));
        self::assertTrue([1, 2] |> Arr::all(static fn (int $item): bool => $item > 0));

        if (PHP_VERSION_ID < 80600) {
            self::markTestSkipped('PFA requires PHP 8.6 or newer.');
        }

        /** @var Closure(callable): Closure(array): mixed $factory */
        $factory = eval(<<<'PHP'
            return \Omegaalfa\ScalarMethods\Arr::find(?);
        PHP);

        self::assertSame(2, [1, 2, 3] |> $factory(static fn (int $item): bool => $item === 2));
    }

    public function testJoinPreservesNativeExceptionForNonStringableObjects(): void
    {
        $this->expectException(\Error::class);
        Arr::join()([new \stdClass()]);
    }

    public function testArrayMapPreservesAllKeysAndPassesOnlyValues(): void
    {
        $argumentCounts = [];
        $map = Arr::map(static function (mixed $value) use (&$argumentCounts): mixed {
            $argumentCounts[] = func_num_args();

            return is_string($value) ? strtoupper($value) : $value;
        });

        self::assertSame(['first' => 'A', 3 => 'B', 7 => null], $map(['first' => 'a', 3 => 'b', 7 => null]));
        self::assertSame([1, 1, 1], $argumentCounts);
        self::assertSame([], Arr::map(static fn (mixed $value): mixed => $value)([]));
    }

    public function testArrayMapPreservesStrictCallbackArgumentValidation(): void
    {
        $this->expectException(\TypeError::class);
        Arr::map(static fn (int $value): int => $value + 1)(['1']);
    }

    public function testArrayFilterPreservesAssociativeAndSparseKeys(): void
    {
        $predicateArguments = [];
        $filter = Arr::filter(static function (mixed $value) use (&$predicateArguments): bool {
            $predicateArguments[] = func_num_args();

            return $value !== null && $value !== '';
        });

        self::assertSame(['first' => 'a', 7 => 'b'], $filter(['first' => 'a', 3 => null, 7 => 'b', 9 => '']));
        self::assertSame([1, 1, 1, 1], $predicateArguments);
        self::assertSame([], Arr::filter(static fn (mixed $value): bool => true)([]));
    }

    public function testArrayFilterRejectsNonBooleanPredicateResults(): void
    {
        $this->expectException(\TypeError::class);
        Arr::filter(static fn (mixed $value): int => 1)(['value']);
    }

    public function testArrayFilterPreservesStrictCallbackArgumentValidation(): void
    {
        $this->expectException(\TypeError::class);
        Arr::filter(static fn (int $value): bool => $value > 0)(['1']);
    }

    public function testArrayReduceUsesRequiredInitialAccumulatorAndHandlesEmptyArrays(): void
    {
        $arguments = [];
        $reduce = Arr::reduce(static function (int $carry, int $value) use (&$arguments): int {
            $arguments[] = func_num_args();

            return $carry + $value;
        }, 10);

        self::assertSame(16, $reduce([2, 4]));
        self::assertSame([2, 2], $arguments);
        self::assertSame(10, $reduce([]));
    }

    public function testArrayReducePreservesStrictCallbackArgumentValidation(): void
    {
        $this->expectException(\TypeError::class);
        Arr::reduce(static fn (int $carry, int $value): int => $carry + $value, 0)(['1']);
    }

    public function testArrayGetDistinguishesMissingKeysFromNullValues(): void
    {
        $value = ['nullable' => null, 5 => 'found'];

        self::assertNull(Arr::get('nullable', 'fallback')($value));
        self::assertSame('fallback', Arr::get('missing', 'fallback')($value));
        self::assertSame('found', Arr::get(5, 'fallback')($value));
        self::assertSame('fallback', Arr::get(9, 'fallback')([]));
    }

    public function testArrayOperationsComposeWithPipeAndExternalCallables(): void
    {
        $result = ['  alpha ', '', ' beta ']
            |> Arr::map(Str::trim(...))
            |> Arr::filter(static fn (string $value): bool => $value !== '')
            |> Arr::reduce(static fn (string $carry, string $value): string => $carry . $value, '');

        self::assertSame('alphabeta', $result);
        self::assertSame('fallback', ['id' => null] |> Arr::get('missing', 'fallback'));
    }

    public function testArrayCallbacksRejectInvalidCallablesAndPropagateExceptions(): void
    {
        try {
            Arr::map('not_a_real_callable');
            self::fail('Invalid map callable was accepted.');
        } catch (\TypeError) {
            self::assertTrue(true);
        }

        try {
            Arr::filter(null);
            self::fail('Invalid filter callable was accepted.');
        } catch (\TypeError) {
            self::assertTrue(true);
        }

        try {
            Arr::filter(static function (mixed $value): bool {
                throw new \RuntimeException('predicate failed');
            })(['value']);
            self::fail('Filter exception was swallowed.');
        } catch (\RuntimeException $exception) {
            self::assertSame('predicate failed', $exception->getMessage());
        }

        try {
            Arr::reduce(static function (mixed $carry, mixed $value): mixed {
                throw new \RuntimeException('reducer failed');
            }, 0)(['value']);
            self::fail('Reducer exception was swallowed.');
        } catch (\RuntimeException $exception) {
            self::assertSame('reducer failed', $exception->getMessage());
        }

        try {
            Arr::map(static function (mixed $value): mixed {
                throw new \RuntimeException('mapper failed');
            })(['value']);
            self::fail('Mapper exception was swallowed.');
        } catch (\RuntimeException $exception) {
            self::assertSame('mapper failed', $exception->getMessage());
        }
    }

    public function testReduceRequiresAnInitialAccumulator(): void
    {
        $this->expectException(\ArgumentCountError::class);
        /** @var Closure $reduce */
        $reduce = Arr::reduce(static fn (mixed $carry, mixed $value): mixed => $carry, ...[]);
        $reduce([]);
    }

    public function testArrayPartialFunctionApplicationWorksOnPhp86AndNewer(): void
    {
        if (PHP_VERSION_ID < 80600) {
            self::markTestSkipped('PFA requires PHP 8.6 or newer.');
        }

        /** @var Closure(array<int, string>): list<string> $mapUpper */
        $mapUpper = eval(<<<'PHP'
            return array_map(static fn (string $value): string => strtoupper($value), ?);
        PHP);

        self::assertSame(['A', 'B'], $mapUpper(['a', 'b']));
        self::assertSame(['A', 'B'], ['a', 'b'] |> $mapUpper(...));
    }

    public function testPhaseOneNumericAndBooleanOperations(): void
    {
        self::assertTrue(Ints::isZero(0));
        self::assertFalse(Ints::isZero(1));
        self::assertTrue(Floats::isInfinite(INF));
        self::assertTrue(Floats::isInfinite(-INF));
        self::assertFalse(Floats::isInfinite(NAN));
        self::assertSame(1.23, Floats::round(2)(1.234));
        self::assertSame(2.0, Floats::round(0, RoundingMode::HalfEven)(2.5));
        self::assertSame(2.0, Floats::round()(1.6));
        self::assertTrue(is_nan(Floats::round()(NAN)));
        self::assertSame(INF, Floats::round()(INF));
        self::assertSame(-INF, Floats::round()(-INF));
        self::assertTrue(Bools::xorWith(true)(false));
        self::assertFalse(Bools::xorWith(true)(true));
        self::assertFalse(Bools::xorWith(false)(false));
        self::assertTrue(Bools::xorWith(false)(true));
        self::assertSame(2.0, 1.5 |> Floats::round(0));
    }
}
