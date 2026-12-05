<?php

declare(strict_types=1);

namespace App\Sequence;

/**
 * The one fixed demonstration content (decision.androidxr_guided_walkthrough_20261204, Demo owns
 * the Resource instance, not the vocabulary). Every beat is a bag of independent, optional
 * primitives (narration/suggested_prompt/target) -- never a cue-type enum keyed to this one
 * script.
 *
 * A beat never names a pre-known Object id, never carries an operation_invocation, and never
 * advances the sequence on its own: no beat auto-advances via a timer, narration finishing, or
 * any platform event. The member reads or hears a beat's own narration and suggested_prompt,
 * performs the real platform action themselves (a search, opening a Finding, entering Full
 * Space, sending an RSVP), and moves to the next beat themselves via the Runtime's own
 * forward/back navigation -- every real panel, Finding, conversation and calendar entry the
 * member sees comes from their own ordinary request, resolved by Conductor like any other Call;
 * Demo only guides and narrates, never reacting to or waiting on any of it.
 *
 * Narration/suggested_prompt text below is draft content, not final copy -- reviewable and
 * editable before a live run, not something to treat as locked down.
 */
final class GuidedWalkthrough
{
    public static function id(): string
    {
        return 'demo.presentation:guided_walkthrough';
    }

    /** @return list<string> */
    public static function requiredCapabilities(): array
    {
        return ['spatial_ui'];
    }

    /** @return list<array<string, mixed>> */
    public static function steps(): array
    {
        return [
            [
                'id' => 'beat.welcome_narrate',
                'target' => ['kind' => 'asset', 'ref' => 'demo.asset.elonn_logo'],
                'frame' => ['type' => 'member_relative'],
                'position' => ['unit' => 'meters', 'x' => 0.0, 'y' => 0.0, 'z' => 2.0],
                'animation' => ['effect' => 'fade_in', 'duration_ms' => 1200, 'easing' => 'ease_out'],
                'narration' => [
                    'text' => "Welcome to Elonn. Your world, your people, your possibilities. "
                        . "Let's start simple -- try asking me to find coffee shops in Seattle.",
                    'language' => 'en-US',
                ],
            ],
            [
                // Reveal of the Runtime's own Entry/input bar is local presentation chrome, not
                // canonical content -- the Runtime un-hides it as part of handling this beat's
                // animation, keyed only to this beat's id.
                'id' => 'beat.welcome_reveal_entry',
                'target' => ['kind' => 'asset', 'ref' => 'demo.asset.elonn_logo'],
                'frame' => ['type' => 'member_relative'],
                'position' => ['unit' => 'meters', 'x' => -0.3, 'y' => 0.5, 'z' => 2.0],
                'animation' => ['effect' => 'move', 'duration_ms' => 900, 'easing' => 'ease_in_out'],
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
                // Follow (Entry remaining accessible while other windows stay put) is
                // demonstrated here where it genuinely applies, in Home Space -- native Runtime
                // window chrome the member discovers, not something this beat causes or detects.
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
                'id' => 'beat.geo_invite_full_space',
                'narration' => [
                    'text' => "Want to see where these actually are? Open your surroundings "
                        . "and explore the world around you.",
                    'language' => 'en-US',
                ],
            ],
            [
                'id' => 'beat.geo_explore_markers',
                'narration' => [
                    'text' => 'Look around. Select a marker to learn more about a place.',
                    'language' => 'en-US',
                ],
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
