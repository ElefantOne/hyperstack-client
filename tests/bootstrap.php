<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/autoload.php';

function test_assert_same(mixed $expected, mixed $actual, string $message = ''): void
{
    if ($expected !== $actual) {
        $suffix = $message === '' ? '' : ' ' . $message;

        throw new RuntimeException(
            sprintf(
                'Failed asserting that %s matches expected %s.%s',
                var_export($actual, true),
                var_export($expected, true),
                $suffix,
            ),
        );
    }
}

function test_assert_true(bool $actual, string $message = ''): void
{
    test_assert_same(true, $actual, $message);
}

function test_assert_false(bool $actual, string $message = ''): void
{
    test_assert_same(false, $actual, $message);
}

function test_assert_null(mixed $actual, string $message = ''): void
{
    test_assert_same(null, $actual, $message);
}

function test_assert_contains(string $needle, string $haystack, string $message = ''): void
{
    if (!str_contains($haystack, $needle)) {
        $suffix = $message === '' ? '' : ' ' . $message;

        throw new RuntimeException(
            sprintf('Failed asserting that %s contains %s.%s', var_export($haystack, true), var_export($needle, true), $suffix),
        );
    }
}

/**
 * @template T of Throwable
 * @param class-string<T> $expectedClass
 * @return T
 */
function test_assert_throws(string $expectedClass, callable $callback, string $expectedMessage = ''): Throwable
{
    try {
        $callback();
    } catch (Throwable $throwable) {
        if (!$throwable instanceof $expectedClass) {
            throw new RuntimeException(
                sprintf(
                    'Failed asserting that %s is an instance of %s.',
                    $throwable::class,
                    $expectedClass,
                ),
                previous: $throwable,
            );
        }

        if ($expectedMessage !== '') {
            test_assert_contains($expectedMessage, $throwable->getMessage());
        }

        return $throwable;
    }

    throw new RuntimeException(sprintf('Failed asserting that %s was thrown.', $expectedClass));
}
