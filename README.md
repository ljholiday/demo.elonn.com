# Demo

`demo.elonn.local` is Elonn's demonstration-presentation service.

Demo receives canonical Calls from Conductor and returns the guided-walkthrough
demonstration one beat at a time, as a canonical Service Dataset: a single `demo.presentation`
Object carrying that beat's own presentation primitives, plus `back`/`next` Actions that move to
the adjacent beat. Demo owns demonstration content and progression only -- one canonical script
per demonstration, served identically to every calling Runtime. It does not execute a beat,
animate anything, observe a gesture, or own any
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

No `migrations/`: both scripts are static fixture content (`src/Sequence/
GuidedWalkthrough.php`/`InvestorPitch.php`, each the one canonical script served to every
Runtime), not database-backed. `src/Environment/` is the separate
demo-environment provisioning/reset module
(fictional demo population, applied through other Services' own real operations) -- distinct
from the sequence content above, never hardcoding anything a beat itself reacts to.

## Routes

- `GET /`
- `GET /health`
- `GET /ready`
- `GET /administrative-interface`
- `GET /metrics`
- `GET /descriptor`
- `POST /demo/call`
- `GET /demo/narration/ledger` -- `admin.elonn`-authenticated; current beat-to-Resource map.
- `POST /demo/narration/publish` -- `admin.elonn`-authenticated; records one beat's published
  Resource (`## Narration audio`, below).
- `GET /demo/environment`
- `POST /demo/environment/sync`

Demo has no `{service}-publication.json`/`.json`/`.md` routes yet and is not onboarded
through Conductor's standard Service Publication flow (`conductor.elonn.local` README,
"Current Pipeline") -- its Registry registration is currently written directly into
Conductor's registry store rather than submitted from a Publication URL Demo serves itself.

## Configuration

Use `.env` for deployment state and keep it uncommitted. The committed example file is
[`./.env.example`](./.env.example).

## Call Flow

`POST /demo/call` accepts a canonical `Call` and returns a canonical `Dataset`. It is an
internal service boundary and requires an authenticated `conductor.elonn` caller -- no
other Service or Runtime calls Demo directly, by design: the Runtime's
existing `onDispatch`/World Call path is the only invocation route, the same as any other
Service.

Demo exposes four operations. `demo.present` and `demo.present_investor_pitch` each take no
arguments and are `model_selectable: true`, so a member may ask "show me the Elonn demo" or
"introduce me to Elonn" (`demo.present`) or ask for the investor pitch specifically
(`demo.present_investor_pitch`) and Conductor resolves either directly, through ordinary
semantic selection -- the Service Dashboard is an optional discovery/navigation surface,
never a prerequisite. `demo.advance` and `demo.back` are not Model-selectable; each takes one
`object_id` argument
(`source: context`, the standard canonical context key), resolved by Conductor from
whichever beat's `next`/`back` Action the member actually pressed.

`demo.present` and `demo.present_investor_pitch` each serve that family's one canonical script
(`SequenceRepository::scriptForFamily()`) -- `GuidedWalkthrough` or `InvestorPitch` -- to every
calling Runtime; script selection does not vary by the calling Runtime's declared capabilities.
`demo.advance`/`demo.back` recover which script a given beat belongs to from the beat's own
`object_id` (`SequenceRepository::scriptForObjectId()`) and locate the beat by id within that
script's own fixed order, returning the adjacent one. This is a pure function of `object_id`
alone -- Demo keeps no record of which beat any member was on.

Demo still reads the calling Runtime's declared capabilities from `context.runtime.capabilities`
(forwarded end-to-end by Conductor's own `ServicePlanner`) for one unrelated purpose: deciding
whether to serve published narration audio instead of text narration for a beat
(`native_audio_playback`, see `## Narration audio` below) -- never to pick which script to
serve.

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

Generating audio and publishing it are two separate steps. Kokoro (the speech model, via the
standalone narration-studio CLI) only ever runs on the one local machine that has it
installed -- never something a target environment does for itself. Publishing is pure
authenticated HTTP and needs no code deploy or filesystem access to wherever it's published
to.

### Generate and publish

```bash
php scripts/publish-narration-audio.php                   # publish to this installation's own Demo/Storage
php scripts/publish-narration-audio.php --target=production  # publish to demo.elonn.com/storage.elonn.com
```

Run this after changing narration text in `GuidedWalkthrough.php` or `InvestorPitch.php`. Each
run:

1. Shells out to narration-studio (config `narration.narrate_bin`) to (re)synthesize every
   beat's narration text into a WAV under `storage/narration-audio/` (config
   `narration.audio_dir`) -- narration-studio's own incremental logic skips a segment whose
   text/voice/language hasn't changed.
2. Fetches the publish target's own current ledger (`GET /demo/narration/ledger`) to see
   which beats it already has current.
3. For each beat whose generated audio differs, uploads the bytes to the target's own
   Storage (`StorageClient::create()`) and tells the target's own Demo to associate the beat
   with the new Resource (`POST /demo/narration/publish`) -- the target records that itself,
   from inside its own process. A beat already current there is left alone.

`--target=local` (the default) publishes to this installation's own Demo/Storage, using this
installation's own configured tokens (`ELONN_ADMIN_DEMO_TOKEN`, `ELONN_DEMO_STORAGE_TOKEN`
in `.env`) -- nothing extra to set up.

`--target=production` publishes to the real `demo.elonn.com`/`storage.elonn.com`, using two
extra tokens read from this installation's own `.env` (set once, never committed):

```
NARRATION_PUBLISH_DEMO_TOKEN_PRODUCTION=<demo.elonn.com's own ELONN_ADMIN_DEMO_TOKEN>
NARRATION_PUBLISH_STORAGE_TOKEN_PRODUCTION=<demo.elonn.com's own ELONN_DEMO_STORAGE_TOKEN>
```

To publish somewhere neither name covers, set `NARRATION_PUBLISH_DEMO_URL`,
`NARRATION_PUBLISH_DEMO_TOKEN`, `NARRATION_PUBLISH_STORAGE_RESOURCE_URL`,
`NARRATION_PUBLISH_STORAGE_TOKEN` directly -- these always override `--target`'s own
defaults.

### Review before publishing

Generated WAVs land under `storage/narration-audio/<beat-id>.wav` before anything is
uploaded -- listen there to review a change before running with `--target=production`.
That directory and the local ledger (`storage/narration-audio-ledger.json`) are derived,
machine-local working state, never committed (`.gitignore`); the ledger an environment
actually serves from is the one at its own `/demo/narration/ledger`, changed only through
that environment's own HTTP boundary (`DemoController::narrationLedger()`/
`publishNarration()`) -- never a file another environment reads or writes directly.

### How a beat gets its audio

`DemoController::beatDataset()` includes a beat's published audio, as a `media`/
`behavior.autoplay` body node, by fetching the bytes live from that environment's own
Storage (`StorageClient::content()`, `storage.elonn.local`/`.com`, config
`storage_service`) -- only when both the beat has been published and the calling Runtime
declares `native_audio_playback: true` in `context.runtime.capabilities`, and only then
omits `content.narration`, so a Runtime's own speech synthesis is never also triggered for
the same text. A beat not yet published, a Runtime that has not declared the capability, or
a Storage fetch that fails, all fall back to exactly today's `content.narration`-only
behavior; nothing is ever a dead reference to unpublished or unplayable audio.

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

- The narration/suggested-prompt copy in `GuidedWalkthrough.php`/`InvestorPitch.php` is draft
  content, reviewed and editable before a live run -- not locked down.
- Before a live run, the demo environment (`src/Environment/`) must be provisioned: a
  dedicated demo member plus a fabricated, interconnected population of supporting members,
  communities, events, documents and conversations, created through the real operations of
  the Services that own them (never direct database writes, never this Service's own code).
- `GuidedWalkthrough.php` includes the two Full Space/marker beats and spatial placement fields
  on its welcome beats; a flat-screen Runtime simply never reads `target`/`frame`/`position`/
  `animation`, and its member hears the same Full Space/marker narration without any
  corresponding native surroundings to open -- a content gap, not a technical one, left to be
  addressed when that narration is next edited.
