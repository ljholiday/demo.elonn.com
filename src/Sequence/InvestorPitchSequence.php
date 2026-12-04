<?php

declare(strict_types=1);

namespace App\Sequence;

/**
 * The one fixed demonstration content, as of decision.androidxr_presentation_sequence_architecture_20261203
 * (agents.elonn.com #914): Demo owns the Resource instance, not the vocabulary. Every step is a
 * bag of independent, optional presentation primitives (frame/position/animation/interaction/
 * progression/narration) -- never a cue-type enum keyed to this one script.
 *
 * Object ids below are REPLACE_WITH_REAL_* placeholders: this sequence presents three real
 * Objects from the investor account's own World data. Fill in real object/service/operation
 * identifiers before the live run (verification step 5 in the approved plan) -- a step's
 * operation_invocation here does not open anything real until that's done.
 */
final class InvestorPitchSequence
{
    public static function id(): string
    {
        return 'demo.presentation:investor_pitch';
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
                'id' => 'step.logo_intro',
                'target' => ['kind' => 'asset', 'ref' => 'demo.asset.elonn_logo'],
                'frame' => ['type' => 'member_relative'],
                'position' => ['unit' => 'meters', 'x' => 0.0, 'y' => 0.0, 'z' => 2.0],
                'animation' => ['effect' => 'fade_in', 'duration_ms' => 1200, 'easing' => 'ease_out'],
                'progression' => ['type' => 'elapsed_time', 'duration_ms' => 1200],
            ],
            [
                'id' => 'step.narrate_intro',
                'narration' => ['text' => 'Welcome. This is Elonn.', 'language' => 'en-US'],
                'progression' => ['type' => 'completion_event', 'event' => 'narration'],
            ],
            [
                // Reveal of the Runtime's own Entry/input bar is local presentation chrome, not
                // canonical content -- it has no target/operation_invocation here; the Runtime
                // un-hides it as part of handling this step's animation, keyed only to this
                // step's id, the same way any other Runtime-local UI reaction would be.
                'id' => 'step.logo_move_reveal_entry',
                'target' => ['kind' => 'asset', 'ref' => 'demo.asset.elonn_logo'],
                'frame' => ['type' => 'member_relative'],
                'position' => ['unit' => 'meters', 'x' => -0.3, 'y' => 0.5, 'z' => 2.0],
                'animation' => ['effect' => 'move', 'duration_ms' => 900, 'easing' => 'ease_in_out'],
                'progression' => ['type' => 'elapsed_time', 'duration_ms' => 900],
            ],
            [
                'id' => 'step.present_panel_1',
                'target' => ['kind' => 'object_id', 'ref' => 'REPLACE_WITH_REAL_OBJECT_ID_1'],
                'frame' => ['type' => 'member_relative'],
                'position' => ['unit' => 'meters', 'x' => -0.8, 'y' => 0.0, 'z' => 1.5],
                'animation' => ['effect' => 'fade_in', 'duration_ms' => 500, 'easing' => 'ease_out'],
                'operation_invocation' => [
                    'service' => 'REPLACE_WITH_REAL_SERVICE_ID',
                    'operation' => 'REPLACE_WITH_REAL_OPERATION',
                    'object_id' => 'REPLACE_WITH_REAL_OBJECT_ID_1',
                    'payload' => [],
                ],
                'progression' => ['type' => 'elapsed_time', 'duration_ms' => 500],
            ],
            [
                'id' => 'step.present_panel_2',
                'target' => ['kind' => 'object_id', 'ref' => 'REPLACE_WITH_REAL_OBJECT_ID_2'],
                'frame' => ['type' => 'member_relative'],
                'position' => ['unit' => 'meters', 'x' => 0.0, 'y' => 0.0, 'z' => 1.5],
                'animation' => ['effect' => 'fade_in', 'duration_ms' => 500, 'easing' => 'ease_out'],
                'operation_invocation' => [
                    'service' => 'REPLACE_WITH_REAL_SERVICE_ID',
                    'operation' => 'REPLACE_WITH_REAL_OPERATION',
                    'object_id' => 'REPLACE_WITH_REAL_OBJECT_ID_2',
                    'payload' => [],
                ],
                'progression' => ['type' => 'elapsed_time', 'duration_ms' => 500],
            ],
            [
                'id' => 'step.present_panel_3',
                'target' => ['kind' => 'object_id', 'ref' => 'REPLACE_WITH_REAL_OBJECT_ID_3'],
                'frame' => ['type' => 'member_relative'],
                'position' => ['unit' => 'meters', 'x' => 0.8, 'y' => 0.0, 'z' => 1.5],
                'animation' => ['effect' => 'fade_in', 'duration_ms' => 500, 'easing' => 'ease_out'],
                'operation_invocation' => [
                    'service' => 'REPLACE_WITH_REAL_SERVICE_ID',
                    'operation' => 'REPLACE_WITH_REAL_OPERATION',
                    'object_id' => 'REPLACE_WITH_REAL_OBJECT_ID_3',
                    'payload' => [],
                ],
                'progression' => ['type' => 'elapsed_time', 'duration_ms' => 500],
            ],
            [
                'id' => 'step.highlight_panel_2_narrate',
                'target' => ['kind' => 'object_id', 'ref' => 'REPLACE_WITH_REAL_OBJECT_ID_2'],
                'animation' => ['effect' => 'outline_pulse', 'duration_ms' => 0, 'easing' => 'linear'],
                'narration' => ['text' => 'Notice this panel. Try dragging it.', 'language' => 'en-US'],
                'progression' => ['type' => 'completion_event', 'event' => 'narration'],
            ],
            [
                'id' => 'step.wait_for_drag',
                'target' => ['kind' => 'object_id', 'ref' => 'REPLACE_WITH_REAL_OBJECT_ID_2'],
                'interaction' => [
                    'target' => ['kind' => 'object_id', 'ref' => 'REPLACE_WITH_REAL_OBJECT_ID_2'],
                    'type' => 'drag_or_resize',
                ],
                'progression' => ['type' => 'member_interaction', 'interaction_ref' => 'self'],
            ],
            [
                'id' => 'step.close',
                'animation' => ['effect' => 'fade_out', 'duration_ms' => 600, 'easing' => 'ease_in'],
                'narration' => ['text' => "That's the walkthrough. Explore freely from here.", 'language' => 'en-US'],
                'progression' => ['type' => 'completion_event', 'event' => 'narration'],
            ],
        ];
    }
}
