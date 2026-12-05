# Demo Service Contract

Demo is Elonn's demonstration-presentation Service.

It accepts authenticated canonical Calls from Conductor. `demo.present` returns the one fixed guided-walkthrough demonstration as a canonical Service Dataset: a `demo.presentation` Object plus a `presentation.sequence` Resource carrying the ordered beats. Demo owns demonstration content and capability requirements only; executing a beat -- spatial placement, animation, narration, gesture observation -- is entirely the Runtime's own native responsibility, never Demo's. A beat only reacts to the kind of thing the member actually did; it never hardcodes which Object, search result, or Service response that was.

## Contract

- Service id: `demo.elonn`
- Domain: `demonstration`
- Revision: `2`
- Published: `2026-12-04T00:00:00Z`
- Canonical JSON: `https://demo.elonn.com/demo.json`
- Service Publication: `https://demo.elonn.com/demo-publication.json`

## Invocation

- Service: `demo.elonn`
- Endpoint: `POST /demo/call`
- Operations: `demo.present`
- Request structure: `Call`
- Response structure: `Dataset`
- Authentication: Elonn service authentication
- Authorized callers: `conductor.elonn`

`demo.present` takes no arguments and is Model-selectable: a member may ask "show me the Elonn demo" or "introduce me to Elonn" and Conductor resolves it directly, through the same semantic selection every other Model-selectable operation uses. The Service Dashboard remains an optional discovery/navigation surface, never a prerequisite for invocation.

## Capability gating

Every Call Conductor sends to a Service already carries the originating Runtime's declared capabilities, forwarded from `context.runtime.capabilities`. `demo.present` compares the sequence's own `required_capabilities` (currently `["spatial_ui"]`) against the Call's `context.runtime.capabilities` and returns `demo.capability_unavailable` when a required capability is not declared true, rather than silently sending spatial content to a Runtime that cannot present it. This is ordinary Service-side logic.

## Representation

`demo.present` returns:

- One `demo.presentation` Object (the four canonical text fields; `content.sequence_resource` names the Resource below), placed on `carry`.
- One `presentation.sequence` Resource (`canonical/resource.md` -- no canonical-text-field requirement; content shape owned by `type`). Its `content.steps` is an ordered list of beats, each an independent bag of optional presentation primitives -- `target{kind,ref}` (asset-only), `frame{type,relative_to}`, `position{unit,x,y,z}`, `animation{effect,duration_ms,easing}`, `narration{text,language}`, `suggested_prompt{text}` (nudge copy for Entry, never a literal instruction the Runtime submits). A beat never carries `operation_invocation` and never auto-advances the sequence on any signal of its own: the member reads or hears a beat's own narration and suggested_prompt, performs the action themselves on the real platform, then advances to the next beat themselves via the Runtime's own forward/back navigation.

The Resource type and vocabulary are designed to be Runtime-owned, not Demo-specific -- a second demonstration, from any Service, reuses the same vocabulary with no Runtime code change. Per `canonical/README.md`'s promotion rule, it is not yet promoted to a shared `canonical/*.md` document while Demo remains its only producer.

## Errors

| Code | Class | Meaning |
| --- | --- | --- |
| `demo.service_auth_failed` | `auth` | Authenticated Conductor service request is required. |
| `call.id_required` | `contract` | `Call.id` is required. |
| `call.content_required` | `contract` | `Call.content` is required. |
| `call.context_required` | `contract` | `Call.context` is required. |
| `demo.unsupported_operation` | `unsupported` | Demo supports operation `demo.present`. |
| `demo.capability_unavailable` | `unsupported` | This demonstration requires Runtime capabilities not declared on this Call. |
