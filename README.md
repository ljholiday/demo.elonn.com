# Demo

`demo.elonn.local` is Elonn's demonstration-presentation service.

Demo receives canonical Calls from Conductor and returns the one fixed guided-walkthrough
demonstration as a canonical Service Dataset: a `demo.presentation` Object plus a
`presentation.sequence` Resource carrying an ordered list of presentation-primitive beats.
Demo owns demonstration content, assets, and capability requirements only. It does not
execute a beat, animate anything, speak narration, observe a gesture, or own any
Runtime-specific rendering -- that is entirely the calling Runtime's native responsibility.
Demo also never manufactures search results, hardcodes a member-specific Object id, or
substitutes for another Service's functionality, and it never advances the sequence itself: the
member reads or hears a beat's own narration, performs the real platform action themselves (a
search, opening a Finding, entering Full Space), and moves to the next beat themselves -- the
real Findings, panels and conversations a beat's narration points at always come from the
member's own ordinary request, resolved by Conductor like any other Call.

Full architectural record: `agents.elonn.com` memory record
`decision.androidxr_guided_walkthrough_20261204` (supersedes
`decision.androidxr_presentation_sequence_architecture_20261203`, id 914).

## Layout

```text
.env
.env.example
config/
public/
scripts/
src/
templates/
tests/
vendor/
```

No `migrations/`: v1's one sequence is static fixture content (`src/Sequence/GuidedWalkthrough.php`), not database-backed. `src/Environment/` is the separate demo-environment provisioning/reset module (fictional demo population, applied through other Services' own real operations) -- distinct from the sequence content above, never hardcoding anything the sequence itself reacts to.

## Routes

- `GET /`
- `GET /health`
- `GET /ready`
- `GET /administrative-interface`
- `GET /metrics`
- `GET /descriptor`
- `GET /demo-publication.json`
- `GET /demo.json`
- `GET /demo.md`
- `POST /demo/call`

## Configuration

Use `.env` for deployment state and keep it uncommitted. The committed example file is
[`./.env.example`](./.env.example).

## Call Flow

`POST /demo/call` accepts a canonical `Call` and returns a canonical `Dataset`. It is an
internal service boundary and requires an authenticated `conductor.elonn` caller -- no
other Service or Runtime calls Demo directly, by design (decision #914): the Runtime's
existing `onDispatch`/World Call path is the only invocation route, the same as any other
Service.

The Demo operation is `demo.present`. It takes no arguments and is `model_selectable:
true`, so a member may ask "show me the Elonn demo" or "introduce me to Elonn" and
Conductor resolves it directly, through ordinary semantic selection -- the Service
Dashboard is an optional discovery/navigation surface, never a prerequisite.

Demo reads the calling Runtime's declared capabilities from `context.runtime.capabilities`
(forwarded end-to-end by Conductor's own `ServicePlanner`) and compares them against the
sequence's own `content.required_capabilities`. A Runtime missing a required capability
receives `demo.capability_unavailable` and no presentation content, never a partial or
degraded sequence.

## Representation

- `demo.presentation` Object: the four canonical text fields; `content.sequence_resource`
  names the Resource below; one `carry` Placement.
- `presentation.sequence` Resource (`canonical/resource.md` -- no canonical-text-field
  requirement): `content.required_capabilities` (`list<string>`) and `content.steps`, an
  ordered list where each step ("beat") is an independent bag of optional presentation
  primitives -- `target` (asset-only), `frame`, `position`, `animation`, `narration`,
  `suggested_prompt`. A beat never carries `operation_invocation` and never advances the
  sequence on its own: the member performs each beat's real platform action themselves, then
  moves to the next beat themselves via the Runtime's own forward/back navigation. This follows
  `canonical/drawing-operation.md`'s `drawing.marks` Resource precedent directly.

The Resource type and primitive vocabulary are designed to be Runtime-owned, not
Demo-specific: a second demonstration, from any Service, reuses the same vocabulary with
no Runtime code change. Per `canonical/README.md`'s promotion rule, the vocabulary is not
yet promoted to a shared `canonical/*.md` document while Demo remains its only producer.

## Boundaries

- Runtimes submit member interaction only to World.
- World submits canonical Calls requiring platform execution to Conductor.
- Conductor selects Services, including Demo, and submits canonical Calls to it.
- Demo returns demonstration content and capability requirements only.
- The Runtime owns all native presentation: spatial placement, animation, highlight,
  narration, and gesture observation.

## Notes

- The narration/suggested-prompt copy in `GuidedWalkthrough.php` is draft content, reviewed
  and editable before a live run -- not locked down.
- Before a live run, the demo environment (`src/Environment/`) must be provisioned: a
  dedicated demo member plus a fabricated, interconnected population of supporting members,
  communities, events, documents and conversations, created through the real operations of
  the Services that own them (never direct database writes, never this Service's own code).
- No Web or Unity driver exists yet. A sequence's `required_capabilities` keeps it from
  being offered to a Runtime that cannot present it; nothing here special-cases androidxr.
