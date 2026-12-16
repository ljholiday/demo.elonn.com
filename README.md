# Demo

`demo.elonn.local` is Elonn's demonstration-presentation service.

Demo receives canonical Calls from Conductor and returns the guided-walkthrough
demonstration one beat at a time, as a canonical Service Dataset: a single `demo.presentation`
Object carrying that beat's own presentation primitives, plus `back`/`next` Actions that move to
the adjacent beat. Demo owns demonstration content, progression, and per-Runtime script
selection only. It does not execute a beat, animate anything, observe a gesture, or own any
Runtime-specific rendering -- that is entirely the calling Runtime's native responsibility,
exercised through the same generic Action-rendering/dispatch path every other Service's Actions
already use. Narration itself may reach the member either way: as plain text a Runtime's own
speech synthesis reads aloud (every beat, always available), or, where the audio has been
generated and published ahead of time (`## Narration audio`, below) and the Runtime declares
`native_audio_playback`, as prerecorded audio the Runtime plays natively -- never both for the
same beat (`dev.elonn canonical/audio.md`). Demo also never manufactures search results,
hardcodes a member-specific Object id, or substitutes for another Service's functionality, and
a beat never advances itself on any signal of its own: the member reads or hears a beat's own
narration, performs the real platform action themselves (a search, opening a Finding, entering
Full Space), and presses that beat's own `next`/`back` Action themselves -- the real Findings,
panels and conversations a beat's narration points at always come from the member's own
ordinary request, resolved by Conductor like any other Call.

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

No `migrations/`: both scripts are static fixture content (`src/Sequence/GuidedWalkthrough.php`
for a spatial-capable Runtime, `src/Sequence/GuidedWalkthroughWeb.php` for a flat one), not
database-backed. `src/Environment/` is the separate demo-environment provisioning/reset module
(fictional demo population, applied through other Services' own real operations) -- distinct
from the sequence content above, never hardcoding anything a beat itself reacts to.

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
other Service or Runtime calls Demo directly, by design: the Runtime's
existing `onDispatch`/World Call path is the only invocation route, the same as any other
Service.

Demo exposes three operations. `demo.present` takes no arguments and is `model_selectable:
true`, so a member may ask "show me the Elonn demo" or "introduce me to Elonn" and
Conductor resolves it directly, through ordinary semantic selection -- the Service
Dashboard is an optional discovery/navigation surface, never a prerequisite. `demo.advance`
and `demo.back` are not Model-selectable; each takes one `object_id` argument
(`source: context`, the standard canonical context key), resolved by Conductor from
whichever beat's `next`/`back` Action the member actually pressed.

Demo reads the calling Runtime's declared capabilities from `context.runtime.capabilities`
(forwarded end-to-end by Conductor's own `ServicePlanner`) once, on every one of the three
operations, to pick which script applies (`SequenceRepository::scriptForRuntime()`) --
`GuidedWalkthrough` when `spatial_ui` is declared true, `GuidedWalkthroughWeb` otherwise.
`demo.advance`/`demo.back` then locate the given beat by id within that script's own fixed
order and return the adjacent one. This is a pure function of (`object_id`, capabilities) --
Demo keeps no record of which beat any member was on.

## Representation

- `demo.presentation` Object: the four canonical text fields; `content` carries whichever of
  that one beat's own primitives are populated -- `target` (asset-only), `frame`, `position`,
  `animation`, `narration`, `suggested_prompt`; `actions.local` carries exactly two Actions,
  `back` and `next`, each with `operation_invocation` targeting `demo.back`/`demo.advance` and
  this beat's own id as `object_id`. Disabled with a reason at either end of a script -- there
  is no beat after the last or before the first. One `carry` Placement.
- A beat never carries any other `operation_invocation`, and never advances itself on any
  signal of its own: the member performs each beat's real platform action themselves, then
  presses that beat's own `next`/`back` Action themselves -- the same generic Action
  mechanism every other Service already uses (`dev.elonn canonical/action.md`;
  `social.elonn.local`'s `social.event.rsvp` is the precedent this follows).

## Narration audio

`scripts/publish-narration-audio.php` generates narration audio for every beat's own
narration text, across every known script and Runtime variant, using the standalone
narration-studio CLI (`/home/ljholiday/Repositories/narration-studio`, config
`narration.narrate_bin`; no dependency on it the other way -- narration-studio knows nothing
about Demo or Elonn) and publishes each result to Storage (`storage.elonn.local`, config
`storage_service`) as an `audio` Resource (`dev.elonn canonical/audio.md`). Generated audio
and the ledger recording what is currently published (`storage/narration-audio/`,
`storage/narration-audio-ledger.json`) are derived, environment-specific artifacts -- never
committed (`.gitignore`), regenerated by re-running the script after narration text changes.

`DemoController::beatDataset()` includes a beat's published audio, as a `media`/
`behavior.autoplay` body node plus its Resource, only when both the beat has been published
and the calling Runtime declares `native_audio_playback: true` in `context.runtime.
capabilities` -- and only then omits `content.narration`, so a Runtime's own speech synthesis
is never also triggered for the same text. A beat not yet published, or a Runtime that has not
declared the capability, gets exactly today's `content.narration`-only behavior; nothing is
ever a dead reference to unpublished or unplayable audio.

## Boundaries

- Runtimes submit member interaction only to World.
- World submits canonical Calls requiring platform execution to Conductor.
- Conductor selects Services, including Demo, and submits canonical Calls to it.
- Demo returns one beat's content, its `back`/`next` Actions, its published audio Resource
  when it has one the calling Runtime can use, and nothing else.
- The Runtime owns all native presentation: spatial placement, animation, narration (spoken
  or played back), and rendering/dispatching the Actions it's handed -- the same generic
  machinery it already uses for every other Object's Actions and every other audio Resource,
  with no demo-specific Runtime code at all.

## Notes

- The narration/suggested-prompt copy in `GuidedWalkthrough.php`/`GuidedWalkthroughWeb.php` is
  draft content, reviewed and editable before a live run -- not locked down.
- Before a live run, the demo environment (`src/Environment/`) must be provisioned: a
  dedicated demo member plus a fabricated, interconnected population of supporting members,
  communities, events, documents and conversations, created through the real operations of
  the Services that own them (never direct database writes, never this Service's own code).
- `GuidedWalkthroughWeb.php` drops the two Full Space/marker beats entirely and the two
  welcome beats' spatial fields -- a flat Runtime has no surroundings to open, no markers to
  select, and places nothing in 3D space.
