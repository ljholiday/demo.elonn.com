# Demo Service Contract

Demo is Elonn's demonstration-presentation Service.

It accepts authenticated canonical Calls from Conductor and returns one of its demonstration
scripts one beat at a time: a single `demo.presentation` Object carrying that beat's own
presentation primitives, plus `back`/`next` Actions that move to the adjacent beat. Demo owns
demonstration content and progression only; executing a beat -- spatial placement, animation,
narration -- is entirely the Runtime's own native responsibility, exercised through the same
generic Action-rendering/dispatch path every other Service's Actions already use. A beat only
reacts to the kind of thing the member actually did; it never hardcodes which Object, search
result, or Service response that was.

Demo currently owns two scripts, each one canonical script served identically to every calling
Runtime: the **guided walkthrough** (`demo.present`) and the **investor pitch**
(`demo.present_investor_pitch`). A beat is a bag of independent, optional primitives -- a
Runtime renders whichever of `target`/`frame`/`position`/`animation` it can realize and
disregards the rest; narration and suggested_prompt apply to every Runtime equally. The
investor pitch's narrative content -- market, traction, team, ask -- is draft placeholder
content for a separate pitch-deck project, not Elonn's actual investor materials.

## Contract

- Service id: `demo.elonn`
- Domain: `demonstration`
- Revision: `8`
- Published: `2026-12-19T00:00:00Z`
- Canonical JSON: `https://demo.elonn.com/demo.json`
- Service Publication: `https://demo.elonn.com/demo-publication.json`

## Invocation

- Service: `demo.elonn`
- Endpoint: `POST /demo/call`
- Operations: `demo.present`, `demo.present_investor_pitch`, `demo.advance`, `demo.back`, `demo.resource.authorize`
- Request structure: `Call`
- Response structure: `Dataset`
- Authentication: Elonn service authentication
- Authorized callers: `conductor.elonn`

`demo.present` and `demo.present_investor_pitch` each take no arguments and are Model-selectable:
a member may ask "show me the Elonn demo" / "introduce me to Elonn" for the walkthrough, or
"pitch me on Elonn" / "show me the investor pitch" for the pitch, and Conductor resolves either
directly, through the same semantic selection every other Model-selectable operation uses. The
Service Dashboard remains an optional discovery/navigation surface, never a prerequisite for
invocation.

`demo.advance` and `demo.back` are not Model-selectable -- they are reached only by pressing a
beat's own `next`/`back` Action. Each takes one argument, `object_id` (`source: context`,
`context_key: object_id`, the same canonical context key `social.elonn.local`'s
`social.event.rsvp` already uses), resolved by Conductor from the Action's own
`operation_invocation.object_id`.

## Script selection

`demo.present` and `demo.present_investor_pitch` each serve that family's one canonical script
(`SequenceRepository::scriptForFamily()`) to every calling Runtime -- script selection does not
vary by the calling Runtime's declared capabilities. A beat is a bag of independent, optional
presentation primitives; a Runtime realizes whichever of them it supports and disregards the
rest, the same discipline that already governs every other canonical content primitive
(`dev.elonn canonical/object.md`).

Every beat Object id Demo builds carries its own script's id as a literal prefix
(`{script id}:{beat id}`), so `demo.advance`/`demo.back` recover which script a given beat
belongs to from the `object_id` itself (`SequenceRepository::scriptForObjectId()`) and locate the
beat by id within that script's own fixed order -- a pure function of `object_id` alone. Demo
keeps no record of which beat any member was on.

Demo still reads the calling Runtime's declared capabilities from `context.runtime.capabilities`
for one unrelated purpose: deciding whether to serve published narration audio instead of text
narration for a beat (the Runtime declares `native_audio_playback` and `relationship_resource_delivery`).

## Representation

The presentation operations return one beat:

- One `demo.presentation` Object (the four canonical text fields). `content` carries whichever
  of that beat's own primitives are populated -- `target{kind,resource_or_object_ref}`
  (asset-only; a `kind:asset` target's ref is resolved by Demo itself to a real Resource, the
  same `resource_or_object_ref` convention a media node uses), `frame{type,relative_to}`,
  `position{unit,x,y,z}`, `animation{effect,duration_ms,easing}`, `narration{text,language}`,
  `suggested_prompt{text}` (nudge copy for Entry, never a literal instruction the Runtime
  submits). Placed on `carry`. A resolved asset target is never duplicated into a body
  node -- it is this beat's own declared icon/brand mark, not narrative content, so it stays
  represented only in `content.target`, identically for every Runtime regardless of capability
  (the one established exception to Demo never varying what it serves by capability is
  `native_audio_playback`'s narration-audio substitution, below). Each Runtime realizes a
  resolved asset target its own way -- a flat Runtime as a small fixed icon beside its own
  title, a `spatial_ui` Runtime as a real 3D placement (optionally also realizing
  `frame`/`position`/`animation` in 3D) -- the Runtime's own presentation policy, never
  Demo's to make for it.
- `actions.local` on that Object: exactly two Actions, `back` and `next`
  (`dev.elonn canonical/action.md`), each with `operation_invocation` targeting
  `demo.back`/`demo.advance` and this beat's own id as `object_id`. Disabled with a reason at
  either end of a script -- there is no beat after the last or before the first.
- When this beat's narration audio has been published (`scripts/publish-narration-audio.php`,
  `dev.elonn canonical/audio.md`) and the calling Runtime declares `native_audio_playback` and `relationship_resource_delivery` in
  `context.runtime.capabilities`, `content.narration` is omitted and a `media{kind:"audio",
  resource_or_object_ref,playback:"native"}` body node with `behavior.autoplay` is added
  instead, with a matching `audio` Resource added to the Dataset's `resources` -- never both
  the text-to-speech path and the prerecorded-audio path for the same beat. A beat not yet
  published, or a Runtime that has not declared the capability, gets `content.narration` as
  above. The Object's Resource reference has a delivery Relationship. The Resource carries
  its identity and label.

A beat never carries any other `operation_invocation`, and never auto-advances on any signal of
its own (a timer, narration finishing, or a platform event): the member reads or hears a beat's
own narration and suggested_prompt, performs the action themselves on the real platform, then
presses that beat's own `next`/`back` Action themselves.

## Narration delivery

`demo.resource.authorize` is a read-only operation invoked by Conductor for
protected Resource delivery. Demo checks the exact Object, Resource, and
Relationship against its publication ledger. Its decision names Storage as
custodian when access is allowed. Earlier published revisions remain available
under their original identities when narration is republished.

## Errors

| Code | Class | Meaning |
| --- | --- | --- |
| `demo.service_auth_failed` | `auth` | Authenticated Conductor service request is required. |
| `call.id_required` | `contract` | `Call.id` is required. |
| `call.content_required` | `contract` | `Call.content` is required. |
| `call.context_required` | `contract` | `Call.context` is required. |
| `demo.unsupported_operation` | `unsupported` | Demo supports operations `demo.present`, `demo.present_investor_pitch`, `demo.advance`, and `demo.back`. |
| `demo.beat_not_found` | `processing` | The referenced beat is not part of the current demonstration. |
