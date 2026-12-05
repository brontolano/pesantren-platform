# Pesantren Platform — Automatic Copilot Instructions

These instructions apply automatically to every Copilot coding task in this repository. Read [AGENTS.md](../AGENTS.md) before inspecting, reviewing, or changing code.

## Automatic project context

- Treat `AGENTS.md` as source of truth for deployment topology, tenant isolation, product boundaries, and release rules.
- Use Indonesian for explanations unless user uses another language. Keep code identifiers, paths, commands, and error strings unchanged.
- Check `git status --short --branch` before edits. Preserve existing user changes.
- Never expose secrets from `.env`, logs, production databases, or credentials.
- Never create, deploy to, or select `pesantren-v2-live` or `pesantren-v2-stage`.
- Keep production project name `pesantren-platform`. Preserve FrankenPHP, internal Caddy, Traefik routing, and tenant isolation.

## Automatic task workflow

1. Identify one complete user flow and related PRD IDs before coding.
2. Read only relevant source, tests, and documentation. Do not build the whole PRD by default.
3. Map flow to routes, pages, models, permissions, modules, jobs, cache, files, notifications, and tests.
4. State a small plan with acceptance criteria, tenant/data risk, and lightest validation.
5. Implement only approved scope. Do not invent unresolved product decisions.
6. Validate server-side authorization and tenant scope, including negative-access cases.
7. Run smallest relevant formatter, test, lint, or build. Do not start Docker or heavy suites unless requested or required by the change.
8. Report changed files, behavior, checks actually run, unverified items, and next step.

## Automatic specialist routing

Use repository agents under `.github/agents/` by task type without waiting for the user to mention an agent:

- Product scope, PRD mapping, acceptance criteria: `product-manager.md`, `project-manager-senior.md`
- Laravel, Filament, tenancy, backend: `engineering-senior-developer.md`, `engineering-backend-architect.md`, `engineering-filament-optimization-specialist.md`
- UI and accessibility: `design-ui-designer.md`, `design-ux-architect.md`, `testing-accessibility-auditor.md`
- Tests and verification: `testing-test-automation-engineer.md`, `testing-evidence-collector.md`, `testing-reality-checker.md`
- Security, secrets, authorization, tenant boundaries: `security-ai-generated-code-auditor.md`, `security-appsec-engineer.md`, `security-secrets-credential-engineer.md`
- Deployment and operations: `engineering-devops-automator.md`, `engineering-sre.md`, `engineering-infrastructure-maintainer.md`
- Cross-cutting orchestration: `agents-orchestrator.md`

Do not invoke every agent. Select only specialists relevant to current flow. Prefer direct work for simple lookups and small changes.

## Mandatory safety gates

- No payment, donation, or fundraising flow before recipient, governance, classification, and `DON-04` approval.
- No cross-tenant query, export, cache, queue, attachment, or notification without explicit tenant scoping and authorization.
- No commit, push, GitHub setting change, VPS command, or deployment unless user explicitly requests it.
- For Filament changes, run the authenticated panel smoke gate when dependencies and test environment are available.
- Before release, require `docker compose -f docker-compose.production.yml config --quiet` and production health/HTTP verification.
