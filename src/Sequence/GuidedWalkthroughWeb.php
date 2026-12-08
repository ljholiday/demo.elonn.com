<?php

declare(strict_types=1);

namespace App\Sequence;

/**
 * The flat-screen demonstration content, served to a Runtime whose declared capabilities do not
 * include `spatial_ui` (SequenceRepository::scriptForRuntime()). Same beat shape and the same
 * rule as GuidedWalkthrough -- see its own class doc.
 *
 * Drops target/frame/position/animation from the welcome beats: nothing here places content in
 * 3D space. Drops the Full Space/marker beats entirely: a flat Runtime has no surroundings to
 * open and no markers to select -- its "nearby" is an ordinary list of results, already
 * demonstrated by discover_first/discover_second, so this script goes straight from geo_prompt
 * to geo_return.
 *
 * Narration/suggested_prompt text below is draft content, not final copy -- reviewable and
 * editable before a live run, not something to treat as locked down.
 */
final class GuidedWalkthroughWeb
{
    public static function id(): string
    {
        return 'demo.presentation:guided_walkthrough_web';
    }

    public static function title(): string
    {
        return 'Guided Walkthrough';
    }

    /** @return list<array<string, mixed>> */
    public static function steps(): array
    {
        return [
            [
                'id' => 'beat.welcome_narrate',
                'narration' => [
                    'text' => "Welcome to Elonn. Your world, your people, your possibilities. "
                        . "Let's start simple -- try asking me to find coffee shops in Seattle.",
                    'language' => 'en-US',
                ],
            ],
            [
                'id' => 'beat.welcome_reveal_entry',
                'narration' => [
                    'text' => "That's your Entry box -- use it any time to ask me something.",
                    'language' => 'en-US',
                ],
            ],
            [
                'id' => 'beat.discover_first',
                'narration' => [
                    'text' => 'Go ahead and search for coffee shops in Seattle -- then open one of '
                        . 'the results to see more.',
                    'language' => 'en-US',
                ],
                'suggested_prompt' => ['text' => 'Find coffee shops in Seattle.'],
            ],
            [
                'id' => 'beat.discover_second',
                'narration' => [
                    'text' => 'Open anything that interests you. You can keep it nearby while '
                        . 'you continue exploring. Try opening one more.',
                    'language' => 'en-US',
                ],
            ],
            [
                'id' => 'beat.arrange_panels',
                'narration' => [
                    'text' => 'Arrange your world however you like. Move things out of the way, '
                        . 'bring them closer, or make more room for what you\'re doing.',
                    'language' => 'en-US',
                ],
            ],
            [
                'id' => 'beat.follow_note',
                'narration' => [
                    'text' => 'Notice Entry stays within reach while you keep working -- '
                        . 'move it out of the way without losing it.',
                    'language' => 'en-US',
                ],
            ],
            [
                'id' => 'beat.geo_prompt',
                'narration' => [
                    'text' => "Let's see what's nearby -- try asking what's around you, then open "
                        . "one of the results to see where it is.",
                    'language' => 'en-US',
                ],
                'suggested_prompt' => ['text' => "What's nearby?"],
            ],
            [
                'id' => 'beat.geo_return',
                'narration' => [
                    'text' => "Now that you've found somewhere to go, let's see who might want "
                        . "to join you.",
                    'language' => 'en-US',
                ],
            ],
            [
                'id' => 'beat.connect_prompt',
                'narration' => [
                    'text' => "Ask what's happening in Seattle this weekend, then open one of the "
                        . "events to see who's already planning to go.",
                    'language' => 'en-US',
                ],
                'suggested_prompt' => ['text' => "What's happening in Seattle this weekend?"],
            ],
            [
                'id' => 'beat.connect_narrate',
                'narration' => [
                    'text' => "Elonn isn't just about finding things. It's about finding people, "
                        . "sharing experiences and discovering what you can do together. If this "
                        . "looks like something you'd enjoy, RSVP to let them know you're in.",
                    'language' => 'en-US',
                ],
            ],
            [
                'id' => 'beat.organize_narrate',
                'narration' => [
                    'text' => 'This is your world. Keep exploring.',
                    'language' => 'en-US',
                ],
            ],
        ];
    }
}
