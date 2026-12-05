# Demo Service Contract

Demo is Elonn's demonstration-presentation Service.

It accepts authenticated canonical Calls from Conductor and returns the guided-walkthrough
demonstration one beat at a time: a single `demo.presentation` Object carrying that beat's own
presentation primitives, plus `back`/`next` Actions that move to the adjacent beat. Demo owns
demonstration content, progression, and per-Runtime script selection only; executing a beat --
spatial placement, animation, narration -- is entirely the Runtime's own native responsibility,
exercised through the same generic Action-rendering/dispatch path every other Service's Actions
already use. A beat only reacts to the kind of thing the member actually did; it never
hardcodes which Object, search result, or Service response that was.

## Contract

- Service id: `demo.elonn`
- Domain: `demonstration`
- Revision: `3`
- Published: `2026-12-05T00:00:00Z`
- Canonical JSON: `https://demo.elonn.com/demo.json`
- Service Publication: `https://demo.elonn.com/demo-publication.json`

## Invocation

- Service: `demo.elonn`
- Endpoint: `POST /demo/call`
- Operations: `demo.present`, `demo.advance`, `demo.back`
- Request structure: `Call`
- Response structure: `Dataset`
- Authentication: Elonn service authentication
- Authorized callers: `conductor.elonn`

`demo.present` takes no arguments and is Model-selectable: a member may ask "show me the Elonn
demo" or "introduce me to Elonn" and Conductor resolves it directly, through the same semantic
selection every other Model-selectable operation uses. The Service Dashboard remains an optional
discovery/navigation surface, never a prerequisite for invocation.

`demo.advance` and `demo.back` are not Model-selectable -- they are reached only by pressing a
beat's own `next`/`back` Action. Each takes one argument, `object_id` (`source: context`,
`context_key: object_id`, the same canonical context key `social.elonn.local`'s
`social.event.rsvp` already uses), resolved by Conductor from the Action's own
`operation_invocation.object_id`.

## Per-Runtime script selection

Every Call Conductor sends to a Service already carries the originating Runtime's declared
capabilities, forwarded from `context.runtime.capabilities`. All three operations read it, every
time, to pick a script (`SequenceRepository::scriptForRuntime()`): the spatial-capable script
when `spatial_ui` is declared true, the flat-screen script otherwise. `demo.advance`/`demo.back`
then locate the given beat by id within that script's own fixed order and return the adjacent
one -- a pure function of (`object_id`, capabilities). Demo keeps no record of which beat any
member was on.

## Representation

Every operation returns the same shape -- one beat:

- One `demo.presentation` Object (the four canonical text fields). `content` carries whichever
  of that beat's own primitives are populated -- `target{kind,ref}` (asset-only),
  `frame{type,relative_to}`, `position{unit,x,y,z}`, `animation{effect,duration_ms,easing}`,
  `narration{text,language}`, `suggested_prompt{text}` (nudge copy for Entry, never a literal
  instruction the Runtime submits). Placed on `carry`.
- `actions.local` on that Object: exactly two Actions, `back` and `next`
  (`dev.elonn canonical/action.md`), each with `operation_invocation` targeting
  `demo.back`/`demo.advance` and this beat's own id as `object_id`. Disabled with a reason at
  either end of a script -- there is no beat after the last or before the first.

A beat never carries any other `operation_invocation`, and never auto-advances on any signal of
its own (a timer, narration finishing, or a platform event): the member reads or hears a beat's
own narration and suggested_prompt, performs the action themselves on the real platform, then
presses that beat's own `next`/`back` Action themselves.

## Errors

| Code | Class | Meaning |
| --- | --- | --- |
| `demo.service_auth_failed` | `auth` | Authenticated Conductor service request is required. |
| `call.id_required` | `contract` | `Call.id` is required. |
| `call.content_required` | `contract` | `Call.content` is required. |
| `call.context_required` | `contract` | `Call.context` is required. |
| `demo.unsupported_operation` | `unsupported` | Demo supports operations `demo.present`, `demo.advance`, and `demo.back`. |
| `demo.beat_not_found` | `processing` | The referenced beat is not part of the current demonstration. |
