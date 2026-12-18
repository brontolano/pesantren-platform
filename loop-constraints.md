# Loop Engineering Constraints

> Reconstructed on 2026-12-19 from the owner-provided `AGENTS.md` instructions after the referenced originals were not found in repository history or configured skill directories. Replace this reconstruction if the canonical Loop Engineering files are recovered.

## Task-start gate

- For a new code task, read this file, `STATE.md`, `.codex/skills/loop-constraints/SKILL.md`, and `.codex/skills/loop-triage/SKILL.md` before implementation.
- Stop implementation when `STATE.md` contains the exact pause marker `loop-pause-all`.
- Run one L1 read-only triage at the beginning of a new code task. A follow-up in the same task does not require another preflight.
- Report the important L1 findings briefly, then continue with the authorized task.

## Evidence and safety

- L1 may use only local repository evidence: Git status/diff/history, tracked documentation, source code, and relevant tests. Do not inspect `.env`, production databases, authentication logs, or secrets.
- Keep the task scoped to the user-approved requirement. Trace the requirement to the relevant route, authorization, data model, module boundary, UI, and existing tests before editing.
- Preserve existing user changes. Check `git status` before edits and use a clean feature worktree when the main checkout is dirty.
- Tenant identity and authorization must be checked server-side for every relevant request. Do not rely on hidden UI controls.
- Do not start Docker, a local server, a full build, or a heavy test suite unless the user requests verification. Prefer the smallest authorized verification and state what remains unverified.
- L1 must not write `STATE.md`, a run log, or source files. Do not create a scheduled watcher or automation.
