<?php

declare(strict_types=1);

namespace App;

final class ServiceDescriptor
{
    /** @return array<string, mixed> */
    public static function payload(): array
    {
        return [
            'service' => 'demo',
            'description' => 'Presents a demonstration sequence to a compatible Runtime -- content and capability requirements only; native presentation is the Runtime\'s own responsibility.',
            'supports' => ['demonstration walkthrough', 'investor pitch presentation'],
            'returns' => ['objects' => ['demo.presentation'], 'resources' => ['presentation.sequence']],
            'cost' => 'none',
            'side_effects' => [],
            'operations' => [
                'demo.present' => [
                    'description' => 'Present a demonstration sequence to a compatible Runtime. Resolves directly from a member request such as "show me the Elonn demo" -- no Dashboard required.',
                    'supports' => ['show me the Elonn demo', 'introduce me to Elonn', 'show me how to move windows'],
                    'returns' => ['objects' => ['demo.presentation'], 'resources' => ['presentation.sequence']],
                    'cost' => 'none',
                    'side_effects' => [],
                    'required' => [],
                    'input_schema' => [
                        'type' => 'object',
                        'properties' => [],
                        'required' => [],
                        'additionalProperties' => false,
                    ],
                ],
            ],
        ];
    }
}
