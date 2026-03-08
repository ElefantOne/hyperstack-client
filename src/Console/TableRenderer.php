<?php

declare(strict_types=1);

namespace HyperstackClient\Console;

final class TableRenderer
{
    /**
     * @param list<string> $headers
     * @param list<list<string>> $rows
     */
    public static function render(array $headers, array $rows): string
    {
        $widths = [];

        foreach ($headers as $index => $header) {
            $widths[$index] = strlen($header);
        }

        foreach ($rows as $row) {
            foreach ($row as $index => $cell) {
                $widths[$index] = max($widths[$index] ?? 0, strlen($cell));
            }
        }

        $lines = [
            self::renderRow($headers, $widths),
            self::renderSeparator($widths),
        ];

        foreach ($rows as $row) {
            $lines[] = self::renderRow($row, $widths);
        }

        return implode(PHP_EOL, $lines);
    }

    /**
     * @param list<string> $row
     * @param array<int, int> $widths
     */
    private static function renderRow(array $row, array $widths): string
    {
        $cells = [];

        foreach ($row as $index => $cell) {
            $cells[] = str_pad($cell, $widths[$index] ?? strlen($cell));
        }

        return implode('  ', $cells);
    }

    /**
     * @param array<int, int> $widths
     */
    private static function renderSeparator(array $widths): string
    {
        $parts = [];

        foreach ($widths as $width) {
            $parts[] = str_repeat('-', $width);
        }

        return implode('  ', $parts);
    }
}
