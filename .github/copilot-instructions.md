# Pesantren Platform Agent Routing

## Automatic agent selection

Use repository custom agents from `.github/agents/` by task:

- End-to-end planning, multi-agent coordination, or workflow sequencing: `agents-orchestrator.md`.
- Laravel, Filament, Livewire, Vue/Inertia, Modules, tenancy, migrations, or UI implementation: `engineering-senior-developer.md`.
- Pull request review, regression analysis, maintainability, performance, or test gaps: `engineering-code-reviewer.md`.
- Authentication, authorization, tenant isolation, secrets, uploads, exports, data exposure, dependency risk, or threat modeling: `security-appsec-engineer.md`.

Use smallest matching agent set. Use `engineering-code-reviewer.md` after implementation changes. Use `security-appsec-engineer.md` for security-sensitive changes. Do not invoke every agent by default.

## Repository constraints

- Read `AGENTS.md` before code changes.
- Keep tenant isolation enforced server-side across routes, queries, exports, attachments, queues, cache, and notifications.
- Keep production project `pesantren-platform`; never create, deploy, or select retired `pesantren-v2-live` or `pesantren-v2-stage`.
- Preserve FrankenPHP with internal Caddy runtime and Traefik edge routing.
- Do not expose secrets, production data, authentication logs, or student data.
- Follow dependency versions from `composer.json`, `composer.lock`, `package.json`, and `package-lock.json`.
- Run smallest relevant validation. Do not start Docker or heavy suites unless requested.
- Report changed files, behavior, checks run, unverified items, and next steps in Indonesian.
