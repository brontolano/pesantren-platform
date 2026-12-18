---
name: loop-triage
description: Read-only L1 triage before repository code changes.
---

# Loop Triage Skill

> Reconstructed on 2026-12-19 from the owner-provided `AGENTS.md` instructions because the referenced original was not found. Replace this reconstruction if the canonical skill is recovered.

## L1 procedure

1. Confirm the current branch and worktree status without changing files.
2. Read the applicable product requirement and the exact implementation path (route, controller/service, model, authorization, UI, and closest existing tests).
3. Identify the smallest relevant evidence, likely failure modes, tenant/data risks, and one next action.
4. Use only local repository evidence; do not read environment secrets, production databases, authentication logs, or external state during L1.
5. Briefly report findings before implementation.

L1 is read-only. Do not edit source, `STATE.md`, or a run log. Do not run a local server, Docker, a full build, or heavy tests as part of triage.
