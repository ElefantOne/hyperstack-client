<?php

declare(strict_types=1);

use HyperstackClient\Console\TableRenderer;

return [
    'TableRenderer aligns columns using the widest value in each column' => static function (): void {
        $rendered = TableRenderer::render(
            ['ID', 'Name'],
            [
                ['1', 'Short'],
                ['22', 'Longer'],
            ],
        );

        $expected = implode(PHP_EOL, [
            'ID  Name  ',
            '--  ------',
            '1   Short ',
            '22  Longer',
        ]);

        test_assert_same($expected, $rendered);
    },
    'TableRenderer still renders headers when there are no rows' => static function (): void {
        $rendered = TableRenderer::render(['Pod', 'Status'], []);

        $expected = implode(PHP_EOL, [
            'Pod  Status',
            '---  ------',
        ]);

        test_assert_same($expected, $rendered);
    },
];
