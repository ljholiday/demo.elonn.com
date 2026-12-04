# Demo

`demo.elonn.local` is Elonn's demonstration-presentation service.

Demo receives canonical Calls from Conductor and returns the one fixed investor-pitch
demonstration as a canonical Service Dataset: a `demo.presentation` Object plus a
`presentation.sequence` Resource carrying an ordered list of presentation-primitive steps.
Demo owns demonstration content, assets, and capability requirements only. It does not
execute a step, animate anything, speak narration, observe a gesture, or own any
Runtime-specific rendering -- that is entirely the calling Runtime's native responsibility.

Full architectural record: `agents.elonn.com` memory record
`decision.androidxr_presentation_sequence_architecture_20261203` (id 914).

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

No `migrations/`: v1's one sequence is static fixture content (`src/Sequence/InvestorPitchSequence.php`), not database-backed.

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
  ordered list where each step is an independent bag of optional presentation primitives --
  `target`, `frame`, `position`, `animation`, `interaction`, `progression`, `narration`,
  and, for a step that must cause real state rather than assume it, `operation_invocation`
  (canonical Action's own shape). This follows `canonical/drawing-operation.md`'s
  `drawing.marks` Resource precedent directly.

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

- Before the live investor run, replace every `REPLACE_WITH_REAL_*` placeholder in
  `src/Sequence/InvestorPitchSequence.php` with the real Service/operation/Object ids of
  the three panels the sequence presents.
- No Web or Unity driver exists yet. A sequence's `required_capabilities` keeps it from
  being offered to a Runtime that cannot present it; nothing here special-cases androidxr.
