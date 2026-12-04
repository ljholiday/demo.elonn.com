<?php

declare(strict_types=1);

namespace App\Sequence;

/**
 * The one fixed demonstration content, as of decision.androidxr_guided_walkthrough_20261204
 * (supersedes decision.androidxr_presentation_sequence_architecture_20261203, agents.elonn.com
 * #914): Demo owns the Resource instance, not the vocabulary. Every beat is a bag of
 * independent, optional primitives (trigger/narration/suggested_prompt/target) -- never a
 * cue-type enum keyed to this one script.
 *
 * A beat never names a pre-known Object id and never carries an operation_invocation of its
 * own. Demo's job is guidance, narration, presentation and progression only -- it never
 * manufactures search results or substitutes for another Service's functionality. Every real
 * panel, Finding, conversation and calendar entry the member sees comes from the member's own
 * ordinary request, resolved by Conductor like any other Call; a beat only reacts, via
 * `trigger.action`, to the generic *kind* of thing that just happened (a Finding opened, a
 * panel rearranged, Full Space entered) -- never to which specific Object it was.
 *
 * `trigger.action` values the Runtime recognizes: search_submitted, finding_opened,
 * panel_rearranged (drag/resize/collapse on any currently open panel), full_space_entered,
 * full_space_exited, space_marker_selected, conversation_opened, event_rsvped.
 *
 * `trigger.type` is usually elapsed_time | narration_done | member_action, but can also be
 * continue_button: an explicit, member-pressed control (androidxr.elonn.app's
 * PresentationNarrationBanner), used only where the natural interaction a beat would otherwise
 * key off can't be reliably detected on-device -- confirmed live this session that gesture-end
 * detection for panel_rearranged does not reliably fire on the real Aura hardware, across
 * multiple panels and resize attempts. panel_rearranged remains a real, recognized action for
 * any future beat that wants it; beat.arrange_panels below no longer gates on it.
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
                'id' => 'beat.welcome_logo',
                'target' => ['kind' => 'asset', 'ref' => 'demo.asset.elonn_logo'],
                'frame' => ['type' => 'member_relative'],
                'position' => ['unit' => 'meters', 'x' => 0.0, 'y' => 0.0, 'z' => 2.0],
                'animation' => ['effect' => 'fade_in', 'duration_ms' => 1200, 'easing' => 'ease_out'],
                'trigger' => ['type' => 'elapsed_time', 'duration_ms' => 1200],
            ],
            [
                'id' => 'beat.welcome_narrate',
                'narration' => [
                    'text' => "Welcome to Elonn. Your world, your people, your possibilities. "
                        . "Let's start simple -- try asking me to find coffee shops in Seattle.",
                    'language' => 'en-US',
                ],
                'trigger' => ['type' => 'narration_done'],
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
                'trigger' => ['type' => 'elapsed_time', 'duration_ms' => 900],
            ],
            [
                'id' => 'beat.discover_first',
                'narration' => [
                    'text' => 'Go ahead and search for coffee shops in Seattle -- then open one of '
                        . 'the results to see more.',
                    'language' => 'en-US',
                ],
                'suggested_prompt' => ['text' => 'Find coffee shops in Seattle.'],
                'trigger' => ['type' => 'member_action', 'action' => 'finding_opened'],
            ],
            [
                'id' => 'beat.discover_second',
                'narration' => [
                    'text' => 'Open anything that interests you. You can keep it nearby while '
                        . 'you continue exploring. Try opening one more.',
                    'language' => 'en-US',
                ],
                'trigger' => ['type' => 'member_action', 'action' => 'finding_opened'],
            ],
            [
                'id' => 'beat.arrange_panels',
                'narration' => [
                    'text' => 'Arrange your world however you like. Move things out of the way, '
                        . 'bring them closer, or make more room for what you\'re doing. Tap '
                        . 'Continue when you\'re ready.',
                    'language' => 'en-US',
                ],
                'trigger' => ['type' => 'continue_button'],
            ],
            [
                // Follow (Entry remaining accessible while other windows stay put) is
                // demonstrated here where it genuinely applies, in Home Space. No dedicated
                // trigger action exists for "the member used Follow" -- it is native Runtime
                // window chrome the member discovers, not a Demo-dispatched event.
                'id' => 'beat.follow_note',
                'narration' => [
                    'text' => 'Notice Entry stays within reach while you keep working -- '
                        . 'move it out of the way without losing it.',
                    'language' => 'en-US',
                ],
                'trigger' => ['type' => 'narration_done'],
            ],
            [
                'id' => 'beat.geo_prompt',
                'narration' => [
                    'text' => "Let's see what's nearby -- try asking what's around you, then open "
                        . "one of the results to see where it is.",
                    'language' => 'en-US',
                ],
                'suggested_prompt' => ['text' => "What's nearby?"],
                'trigger' => ['type' => 'member_action', 'action' => 'finding_opened'],
            ],
            [
                'id' => 'beat.geo_invite_full_space',
                'narration' => [
                    'text' => "Want to see where these actually are? Open your surroundings "
                        . "and explore the world around you.",
                    'language' => 'en-US',
                ],
                'trigger' => ['type' => 'member_action', 'action' => 'full_space_entered'],
            ],
            [
                'id' => 'beat.geo_explore_markers',
                'narration' => [
                    'text' => 'Look around. Select a marker to learn more about a place.',
                    'language' => 'en-US',
                ],
                'trigger' => ['type' => 'member_action', 'action' => 'space_marker_selected'],
            ],
            [
                'id' => 'beat.geo_return',
                'narration' => [
                    'text' => "Now that you've found somewhere to go, let's see who might want "
                        . "to join you.",
                    'language' => 'en-US',
                ],
                'trigger' => ['type' => 'member_action', 'action' => 'full_space_exited'],
            ],
            [
                'id' => 'beat.connect_prompt',
                'narration' => [
                    'text' => "Ask what's happening in Seattle this weekend, then open one of the "
                        . "events to see who's already planning to go.",
                    'language' => 'en-US',
                ],
                'suggested_prompt' => ['text' => "What's happening in Seattle this weekend?"],
                'trigger' => ['type' => 'member_action', 'action' => 'conversation_opened'],
            ],
            [
                'id' => 'beat.connect_narrate',
                'narration' => [
                    'text' => "Elonn isn't just about finding things. It's about finding people, "
                        . "sharing experiences and discovering what you can do together. If this "
                        . "looks like something you'd enjoy, RSVP to let them know you're in.",
                    'language' => 'en-US',
                ],
                'trigger' => ['type' => 'member_action', 'action' => 'event_rsvped'],
            ],
            [
                'id' => 'beat.organize_narrate',
                'narration' => [
                    'text' => 'This is your world. Keep exploring.',
                    'language' => 'en-US',
                ],
                'trigger' => ['type' => 'narration_done'],
            ],
        ];
    }
}
