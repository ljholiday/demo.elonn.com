<?php

declare(strict_types=1);

namespace App\Sequence;

/**
 * The spatial-capable investor-pitch script, served to a Runtime whose declared capabilities
 * include `spatial_ui` (SequenceRepository). Same beat shape and the same rule as
 * GuidedWalkthrough -- see its own class doc: a bag of independent, optional primitives, never a
 * cue-type enum keyed to this one script, and no beat ever advances itself.
 *
 * All narrative content below -- the problem, the market, the metrics, the raise -- is draft
 * placeholder content for a separate pitch-deck project, not Elonn's actual investor materials.
 * It is meant to be rewritten.
 */
final class InvestorPitch
{
    public static function id(): string
    {
        return 'demo.presentation:investor_pitch';
    }

    public static function title(): string
    {
        return 'Investor Pitch';
    }

    /** @return list<array<string, mixed>> */
    public static function steps(): array
    {
        return [
            [
                'id' => 'beat.pitch_open',
                'target' => ['kind' => 'asset', 'ref' => 'demo.asset.elonn_logo'],
                'frame' => ['type' => 'member_relative'],
                'position' => ['unit' => 'meters', 'x' => 0.0, 'y' => 0.0, 'z' => 2.0],
                'animation' => ['effect' => 'fade_in', 'duration_ms' => 1200, 'easing' => 'ease_out'],



                'narration' => [
                    'text' => <<<'NARRATION'
Welcome to Elonn.

Every major transformation in personal computing has created extraordinary opportunities. The personal computer brought computing into our homes. The internet connected us to the world. The smartphone put that world in our pockets.

Now, two remarkable technologies are converging. Artificial intelligence is changing how we interact with computers, and spatial computing is changing where and how we experience them.

Together, they present an opportunity to fundamentally rethink personal computing.

But what happens if we simply bring yesterday's applications into tomorrow's computing environment? We inherit the same fragmentation, the same limitations, and the same competition for our attention.

We believe there is a better way.

Imagine a world where you no longer navigate applications. Where information, people, places and digital Services come together in a personal computing environment built around you. An environment that is yours, regardless of the device you choose to use.

That is what we are building.

Our ambition is to make Elonn the front page of the spatial computing world.

And rather than simply tell you about that future, we'd like to invite you inside it.
NARRATION,
                    'language' => 'en-US',
                ],


            ],
            [
                'id' => 'beat.pitch_problem',
                'narration' => [
                    'text' => 'Today, a person\'s digital life is scattered across dozens of '
                        . 'disconnected apps that don\'t know about each other, don\'t share a '
                        . 'model of the person using them, and compete for attention instead of '
                        . 'cooperating.',
                    'language' => 'en-US',
                ],
            ],
            [
                'id' => 'beat.pitch_solution',
                'narration' => [
                    'text' => 'Elonn gives every Service -- search, maps, messaging, calendars, '
                        . 'anything -- one shared canonical data model and one Runtime to render '
                        . 'through. A member gets a single coherent world; a Service gets instant '
                        . 'distribution across every Elonn Runtime, with none of the UI work.',
                    'language' => 'en-US',
                ],
            ],
            [
                'id' => 'beat.pitch_demo_search',
                'narration' => [
                    'text' => 'Let me show you, not just tell you. Ask Elonn to find coffee shops '
                        . 'in Seattle.',
                    'language' => 'en-US',
                ],
                'suggested_prompt' => ['text' => 'Find coffee shops in Seattle.'],
            ],
            [
                'id' => 'beat.pitch_demo_open',
                'narration' => [
                    'text' => 'Open one of the results. Notice it\'s a real, native Object you can '
                        . 'keep beside everything else you\'re doing -- not a link out to another '
                        . 'app.',
                    'language' => 'en-US',
                ],
            ],
            [
                'id' => 'beat.pitch_market',
                'narration' => [
                    'text' => 'We size the opportunity in three layers: a total addressable market '
                        . 'of roughly 180 billion dollars across consumer search, assistants, and '
                        . 'spatial computing; a serviceable market of about 22 billion dollars in '
                        . 'AI-native personal assistants; and an initial beachhead of 900 million '
                        . 'dollars in early XR and spatial-first households. These figures are '
                        . 'illustrative placeholders for the real pitch deck, not audited figures.',
                    'language' => 'en-US',
                ],
            ],
            [
                'id' => 'beat.pitch_traction',
                'narration' => [
                    'text' => 'In our placeholder traction slide: 4,200 waitlist signups, a 140-'
                        . 'person closed pilot with a 61 percent week-four retention rate, and '
                        . 'three Service integration partners already building on the platform. '
                        . 'Replace every one of these numbers before this leaves the room.',
                    'language' => 'en-US',
                ],
            ],
            [
                'id' => 'beat.pitch_business_model',
                'narration' => [
                    'text' => 'Our placeholder model: a free member tier, a paid member tier at '
                        . '9 dollars a month for advanced capability, and a usage-based platform '
                        . 'fee charged to Services for distribution and Conductor-mediated '
                        . 'invocation -- the more a Service is actually used inside a member\'s '
                        . 'world, the more it pays.',
                    'language' => 'en-US',
                ],
            ],
            [
                'id' => 'beat.pitch_team',
                'narration' => [
                    'text' => 'Placeholder team slide: a founder with a decade in platform '
                        . 'architecture and developer tools, an early engineering lead with '
                        . 'spatial-computing experience, and an advisor network spanning search, '
                        . 'AI, and consumer hardware. Replace with your own team\'s real '
                        . 'background.',
                    'language' => 'en-US',
                ],
            ],
            [
                'id' => 'beat.pitch_roadmap',
                'narration' => [
                    'text' => 'Placeholder roadmap: broaden the Service ecosystem over the next '
                        . 'two quarters, ship the Android XR Runtime to general availability, and '
                        . 'open the Conductor Service Registry to third-party Service developers.',
                    'language' => 'en-US',
                ],
            ],
            [
                'id' => 'beat.pitch_ask',
                'narration' => [
                    'text' => 'Placeholder ask: we are raising a 3.5 million dollar seed round to '
                        . 'fund 18 months of runway, grow the core platform team, and bring the '
                        . 'first ten Service partners fully onto Conductor.',
                    'language' => 'en-US',
                ],
            ],
            [
                'id' => 'beat.pitch_close',
                'narration' => [
                    'text' => 'This is Elonn: one world, built from every Service a person '
                        . 'chooses, rendered faithfully on whatever device they\'re holding or '
                        . 'wearing. Thank you for your time -- let\'s talk.',
                    'language' => 'en-US',
                ],
            ],
        ];
    }
}
