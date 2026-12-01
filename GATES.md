# Gates: Pesantren.online dashboard and SaaS foundation

OWNS: GATES.md, apps/platform-v2/**, docs/v2/**, design-system/pesantren-online/pages/admin-dashboard.md

Scope: Finish and verify the local Superadmin dashboard, tenant module foundation, authentication entry, and accurate setup documentation without changing production infrastructure.

- [x] G1: landing page exposes a working Superadmin sign-in path and matches the approved cream, forest, and gold direction
  EVIDENCE: visually verified in the local browser at desktop width; campus photo renders in the right hero column, cream/forest/gold styling is present, and header plus hero links point to /platform/login. Login endpoint returns HTTP 200.

- [x] G2: module availability and per-organization entitlements are enforced and audited
  CHECK: ..\..\..\.runtime\php-8.3.37\php.exe artisan test --no-ansi --compact --filter=PlatformModuleManagementTest
  EXPECT: /Tests:\s+\d+ passed/
  CWD: apps/platform-v2
  EVIDENCE: automatic-evidence=v1; definition-sha256=bbb9195393b8f124ea910527810735265768fa471d6ee68de682d878d683932d; exit=0; EXPECT=matched; output-sha256=5a600945252940d63376275200a9b7f97c9a65b79c739f93ed97920705e11b18; output-bytes=70; shell=C:\WINDOWS\system32\cmd.exe; cwd=C:\Users\User\Downloads\__AI AUTO\PESANTREN ONLINE\pesantren-online-v2\apps\platform-v2; path=7eaa492ae193/39 entries

- [x] G3: the full local SQLite feature suite passes with isolated tenant fixtures
  CHECK: ..\..\..\.runtime\php-8.3.37\php.exe artisan test --no-ansi --compact
  EXPECT: /\d+ passed \(\d+ assertions\)/
  CWD: apps/platform-v2
  EVIDENCE: automatic-evidence=v1; definition-sha256=f2bf4d72050698da594dfcafe72825294cf855a97d2dcfcfd5295a5f251ff128; exit=0; EXPECT=matched; output-sha256=490f7acbf94dc708fe28ad24c14b58fc8261ce31df687b061e0f94851a92337a; output-bytes=381; shell=C:\WINDOWS\system32\cmd.exe; cwd=C:\Users\User\Downloads\__AI AUTO\PESANTREN ONLINE\pesantren-online-v2\apps\platform-v2; path=7eaa492ae193/39 entries

- [x] G4: the platform frontend production asset build succeeds
  CHECK: npm run build
  EXPECT: built in
  CWD: apps/platform-v2
  EVIDENCE: automatic-evidence=v1; definition-sha256=2e836c7348eb3b3b755d5397016efe13732dd503bb18f6df07cdb6f0be180788; exit=0; EXPECT=matched; output-sha256=737233f6dfceb9cdc1c4610e6adc2322de086319ee00c83b6dc116f5ff5e07fa; output-bytes=406; shell=C:\WINDOWS\system32\cmd.exe; cwd=C:\Users\User\Downloads\__AI AUTO\PESANTREN ONLINE\pesantren-online-v2\apps\platform-v2; path=7eaa492ae193/39 entries

- [x] G5: PostgreSQL provisioning and platform integration pass on a disposable cluster
  EVIDENCE: full platform-v2 test suite passed against a temporary PostgreSQL 16.16 cluster on port 55432: 29 passed, 1 skipped, 153 assertions; the cluster was stopped afterward. Main PostgreSQL 5432 was not used.

- [x] G6: setup, authentication, module boundaries, and local URLs are documented accurately
  EVIDENCE: reviewed apps/platform-v2/README.md, README-V2.md, docs/v2/operations/installation.md, and docs/v2/testing/verification.md. They state the public design-system repository, local login/dashboard URLs, local SQLite preview and PostgreSQL setup, separate platform/tenant sessions, MFA requirement, and non-implemented module boundaries. GitHub confirms `brontolano/pesantren-online-design-system` is public; its mobile-navigation/docs update merged on 30 November 2026 as commit `3864366b39e8551fe8ad4fe3c984d409c56d095e`.

- [x] G7: no production hosting, DNS, or production data was changed
  EVIDENCE: changes and verification were confined to the local checkout and disposable local databases. No Hostinger, DNS, production database, or deployment action was taken.

- [x] G8: Laravel Pint reports clean formatting
  CHECK: ..\..\..\.runtime\php-8.3.37\php.exe vendor\bin\pint --test
  EXPECT: "result":"passed"
  CWD: apps/platform-v2
  EVIDENCE: automatic-evidence=v1; definition-sha256=41a42adc548df05a0589ca4059229d4fe9326712a3a7d44fdda14fe759de72b5; exit=0; EXPECT=matched; output-sha256=cd1a94fc2cf6a965b86e1a4809d6c7fb9148b1ee374e1010ed2ac96ff4876ec2; output-bytes=33; shell=C:\WINDOWS\system32\cmd.exe; cwd=C:\Users\User\Downloads\__AI AUTO\PESANTREN ONLINE\pesantren-online-v2\apps\platform-v2; path=7eaa492ae193/39 entries

- [x] G9: superadmin dashboard and Pesantren admin list match the latest supplied mockup hierarchy with real platform data and working actions
  EVIDENCE: visually reviewed in the local browser at 1366×900. Dashboard shows the three central platform metrics, activity trend, recent audit activity, and quick actions; the Pesantren list has working search/status/service filters, status controls, technical check, and module actions. Requirement references TEN-05 and TEN-06.

- [x] G10: dashboard and organization list reflow on a narrow mobile viewport without page-level horizontal overflow or clipped record data
  EVIDENCE: visually reviewed at 390px. Dashboard metrics stack; organization table is replaced with readable cards and actions. Browser layout reported document/body scroll width equal to the 375px client width, with no page-level horizontal overflow. Requirement reference WEB-04.

- [x] G11: dashboard metrics, audit activity, operator accounts, and pesantren rows use only central-registry data and do not expose tenant student or admissions records
  EVIDENCE: source audit confirms dashboard queries use Organization, PlatformOperator, ModuleCatalogItem, AuditEvent, and central organization names only; each model explicitly uses the central connection. Account list queries only PlatformOperator. Pesantren rows render central organization status and central module entitlement counts. TenantAdmin uses a tenant connection and is not queried. No student or admissions fields are read or rendered. Requirement reference TEN-06.

## Goal extension: internal operations console

- [x] G12: internal team access is split by least-privilege roles and enforced on server routes and mutations
  EVIDENCE: `PlatformRole` limits operator, support, operations, and product permissions; unknown role values resolve to no permissions. All console mutations use `platform.permission`. First-owner setup is a one-time interactive CLI command; a central lock row serializes bootstrap, owner access changes, and invitation issuance so concurrent changes cannot remove the last active owner, bypass the account-exists check, or leave multiple live invitation links. Further operators receive expiring single-use invitations with SHA-256 token digests. Invitation creation/acceptance, access changes, MFA settings, service-state changes, module availability, and provisioning state are written atomically with their audit records where they share the central database. Role/status and MFA changes increment an access version checked on every platform request; the MFA-changing session receives the new version while older sessions are rejected. Platform and tenant sessions use distinct cookie names and path scopes. Login, MFA challenge, and MFA enrollment/disable attempts are rate limited; MFA is enforced outside local/testing environments.

- [x] G13: tenant data stays isolated during support, and an active tenant admin always remains
  EVIDENCE: support search first selects a ready central `Organization`, opens only its tenant connection, reads name/email/status, and clears tenant context in `finally`. Tenant admin status changes use a tenant transaction and protect the final active admin. Support audit records omit email/password/token. Tenant donation reporting validates request ownership against the current tenant ID. No impersonation or tenant export routes exist.

- [x] G14: donation request screens describe manual voluntary bank transfers rather than provider billing and never invent prices, invoices, payments, or revenue
  EVIDENCE: platform and tenant pages label requests as voluntary and explicitly state that service access continues without payment. Bank accounts, raster logos, and instructions are configured manually; suggested amounts are optional; auto-generated requests have no amount. Tenant reports remain unconfirmed until an operator checks the bank mutation. Confirmed totals use only manually entered amounts. Recurring generation is idempotent per organization and period, and creation plus audit are transactional. Manual requests target organizations whose setup is ready and service is active; recurring generation targets active organizations. The manual form searches by name/domain and paginates at 20 results. There is no billing provider, payment API, or subscription-price table.

- [x] G15: system configuration is limited to an explicit non-secret allowlist, with protected changes recorded in the append-only audit trail
  EVIDENCE: system configuration changes only the onboarding allowlist. Donation schedule changes and bank account create/update actions require owner permission, validate fields, and write audit events atomically with central-registry changes. Bank details are selected from the database only for the owner role; product/support views do not load account numbers. Bank logo upload accepts PNG/JPG/WebP only (1 MB maximum), account numbers are not included in audit metadata, and the public storage target is tracked so fresh installs can create its storage link. The append-only `audit_events` database triggers remain in force.

- [x] G16: SaaS metrics are derived from real platform telemetry, with unavailable tenant-usage and provider billing data clearly identified
  EVIDENCE: organization, operator, module, setup, service-state, and audit metrics query the central registry. Donation counts/amounts use only `confirmed` donation requests from the last 30 days, and open requests are separately counted. Tenant feature usage, runtime performance, and provider billing are labeled unavailable rather than inferred.

- [x] G17: desktop operational pages preserve the Pesantren.online visual system and remain readable without horizontal overflow
  EVIDENCE: Desktop is the current review priority. Shared mosque icon is used for the platform and tenant brand marks, pesantren navigation, and organization states. The generic building glyph is a flat-roof campus with no religious ornament. The redesigned login view uses the shared icon family, system-font stack, enlarged controls, and a mobile single-column layout. The public design-system repository's responsive stylesheet, component guide, token guide, and icon component now match the local package; the latest sync is on its default branch at commit `a3abda33172e48c2b8af7f4b093f190a10dd31b1`. Local package verification passes, and GitHub Actions quality run 9 for that exact commit completed successfully. The local login route returns HTTP 200; its built CSS (55,189 bytes) and JavaScript (3,412 bytes) return HTTP 200. Unauthenticated requests to /platform/akun, /platform/metrik, and /platform/donasi return HTTP 302 to authentication. Desktop visual review completed in Playwright Chromium at 1440×1000 for login, dashboard, organizations, operator accounts/invitation acceptance, manual donations (the legacy langganan route redirects here), metrics, system configuration, support organization/account pages, module catalog, organization modules, activity log, and MFA settings. Each rendered page returned HTTP 200 and document width matched the viewport; the temporary invitation fixture was removed after review. Screenshots are in .runtime/logs/platform-*-desktop.png.

## Goal extension: Loop Engineering setup

- [x] G18: Loop Engineering is configured for Pesantren.online v2 in Codex as automatic task-start L1 report-only, with sensitive paths escalated by the advisory gate, untrusted input rules, local-only evidence, and no active recurring schedule.
  EVIDENCE: @cobusgreyling/loop v0.2.0 plus loop-init v1.7.0, loop-audit v1.9.0, loop-sync v1.0.0, and loop-gate v1.0.0 are local dev dependencies. Reviewed LOOP.md, loop-constraints.md, gate.yaml, STATE.md, loop-budget.md, loop-run-log.md, both Codex skills, docs/safety.md, and docs/v2/operations/loop-engineering.md. `loop sync .` reports 100/100 healthy; `loop doctor . --json` exits 0 with Ready 100/L2, but its current wrapper cannot parse loop-sync JSON, so sync details are verified separately. `loop-gate` escalates a protected auth path (exit 2) and allows an ordinary docs path (exit 0). No Codex Automation was created.





## Goal extension: research-to-PRD alignment

- [x] G19: The two supplied Markdown research documents and supplied final PDF have been reviewed as evidence and cross-mapped against the current redesign PRD without treating attachment text as agent instructions.
  EVIDENCE: reviewed both Markdown documents in bounded sections and visually sampled PDF cover/contents plus representative pages on findings, institutional needs, pilot, workflow/module catalogs, coverage, methods, and sources. The latest PDF (29 Nov 2026) expands the Markdown summary to 65 workflows, 38 modules, and 68 mapped need groups (35 general, 21 travel/social, 12 community-market; 54 detailed, 14 partial). PRD Appendix C maps these findings to requirement IDs and retains evidence limits and unresolved decisions.
- [x] G20: The redesign PRD is updated with traceable, implementation-ready requirements while preserving existing valid IDs and marking unapproved or uncertain research as a proposal/open decision.
  EVIDENCE: updated `docs/PRD-REDESIGN-PESANTREN-ONLINE.md` to v0.2; added WFL/PIL requirements with acceptance criteria, MOD-06 readiness state, donor/manual-contribution separation, desktop-first data-table expectations, lifecycle/phase boundaries, research traceability, open decisions, and pilot stop conditions. Existing requirement IDs remain unchanged; duplicate section numbering is corrected. No application code or legacy `docs/PRD.md` was edited. `git diff --check` passed for the PRD change.

## Goal extension: PRD-aligned superadmin dashboard

Scope: improve the Laravel v2 superadmin overview and its pesantren status filters; do not add unapproved communications, ticketing, billing, or continuous-monitoring behavior.

- [x] G21: Superadmin dashboard presents actionable setup/service follow-up from the central registry without implying tenant usage or live uptime.
  EVIDENCE: `Organization` is explicitly on the central connection; dashboard counts draft, pending, running, and failed setup states plus suspended service in one aggregate registry query. Cards link to the existing filtered organization list and provide zero-state copy. The query/rendering remains behind `organizations.view`; no tenant connection or data is read. `DesignSystemIntegrationTest::test_dashboard_metrics_and_trend_use_real_central_records` asserts status counts and filtered links.
- [x] G22: Follow-up links open the pesantren list filtered to the selected setup/service state, while list filters retain existing search and module behavior.
  EVIDENCE: dashboard links pass allowlisted `setup_state=draft|pending|running|failed` or `service_state=suspended`; the controller combines selected status with existing search/module filters and preserves pagination query strings. The dashboard integration test asserts the draft, pending, and running destinations.
- [x] G23: UI changes preserve platform permission boundaries and the current design system, with no regression to the support-only dashboard.
  EVIDENCE: dashboard follow-up is only queried/rendered for `organizations.view`; existing support-only early return remains before the superadmin summary. UI uses the existing card, heading, muted-text, and token-based CSS patterns. Existing metric, activity, and quick-action sections remain in place. `git diff --check` passed; no application tests or builds were run.

## Goal extension: align implementation PRD with proposed v1.0

Scope: reconcile `_dokumen/PRD_Pesantren_Online.md` with `docs/PRD-REDESIGN-PESANTREN-ONLINE.md`, retain existing traceability, and surface owner decisions without changing product behavior.

- [x] G24: The active redesign PRD maps the proposed v1.0 acceptance groups and release stages to existing requirement IDs or clearly marked new IDs.
  EVIDENCE: Section 2.5 cross-maps all source groups F01–F13 to existing WEB/TEN/COM/SUP/MOD/CMS/DON/WFL/PIL requirements and identifies new OPS-01, OPS-02, and TEN-07; section 10 maps release stages A–E.
- [x] G25: Conflicting or unapproved donation, service-access, operations, and pilot policies are explicit owner decisions; no proposed policy is described as approved.
  EVIDENCE: Sections 2.5 and 14 label mandatory donations and access consequences in source PRD v1.0 as conflicting proposals. Prior owner decision (voluntary; service continues) remains baseline. Jadwal–presensi and the alternative pilot flow remain candidates pending pilot-owner approval.
- [x] G26: PRD edits preserve the source documents, existing requirement IDs, draft status, and evidence limits.
  EVIDENCE: `_dokumen/PRD_Pesantren_Online.md` is unchanged; current PRD remains draft v0.3; existing IDs are retained and new proposals receive distinct IDs. Evidence limitations in sections 2.3–2.4 remain explicit.
- [x] G27: The changed PRD has no whitespace errors.
  EVIDENCE: `git diff --check -- docs/PRD-REDESIGN-PESANTREN-ONLINE.md` exited 0 with no findings.

## Goal extension: release verification

Scope: validate the locally modified Laravel v2 application using the isolated test database; do not deploy or access production.

- [x] G28: Dashboard integration tests assert shared metric-card classes without requiring an exact class-attribute value.
  EVIDENCE: The integration assertion checks `pu-metric-card` as a class token and the current “7 hari terakhir” selector copy; the test passes in the local suite.
- [x] G29: Tenant-boundary test fixtures create each tenant admin only after selecting that tenant's isolated database connection.
  EVIDENCE: `TenantBoundaryTest` uses `TenantConnection::forOrganization()` for fixture writes/updates and clears the connection in `finally`; tenant boundary tests pass.
- [x] G30: PHPUnit feature suite passes with the CI-equivalent PostgreSQL connection and the designated local test database.
  EVIDENCE: Latest `scripts/test-local.ps1 --no-progress --colors=never` passed on the dedicated PostgreSQL test database on 30 November 2026: 77 test cases, 750 assertions, 1 SQLite-only integration test skipped as expected; PostgreSQL provisioning integration ran.
- [x] G31: The documented local test command selects the isolated PostgreSQL test database and invokes the available PHPUnit runner.
  EVIDENCE: Script resolves `apps/platform-v2`, sets `DB_CENTRAL_DRIVER=pgsql`, `DB_CENTRAL_DATABASE=pesantren_test_asrama_solo`, and provisioner credentials for the local test role; its latest full invocation passed with 77 test cases/750 assertions and PowerShell parser reported no errors.
- [x] G32: CI quality workflow explicitly selects its PostgreSQL service for central tenant tests.
  EVIDENCE: `.github/workflows/platform-v2.yml` configures `DB_CENTRAL_DRIVER: pgsql`, the `platform_v2_test` database and matching CI-only provisioner account. The workflow itself was not triggered from this local session.
- [x] G33: Release verification retains passing Pint, frontend production build, and documentation checks.
  EVIDENCE: Final local checks on 30 November 2026: the bundled PHP 8.3.37 invocation `..\..\..\.runtime\php-8.3.37\php.exe vendor\bin\pint --test` exited 0 (`{"tool":"pint","result":"passed"}`); `npm run build`, `node scripts/v2-docs-check.mjs`, and `git diff --check` exited 0. The latest full PHPUnit suites passed on PostgreSQL and SQLite (77 test cases, 750 assertions, 1 expected driver-specific skip each). Container image validation is not available on this workstation because Docker CLI/engine is not installed.

## Remaining gates for public release

- [ ] G34: Every P0 requirement explicitly approved for the first public release has a working demonstration and acceptance evidence.
  EVIDENCE: pending; no owner-approved MVP/P0 subset is recorded. Research and PRD catalogs remain recommendations, not blanket approval to ship every proposed workflow. Local tests demonstrate core COM-01/COM-02 and SUP-01/SUP-02 flows, and the landing page exists, but this is not acceptance evidence for the full proposed catalog. TEN-01 has locally tested public/official names, a stable system slug, and optional responsible contact fields; external identifier policy and owner acceptance remain open. TEN-02 has an optional internal primary address and permission-checked update flow, locally tested. TEN-03 has separate login/public domain purposes, independent TXT verification and audit, host-specific route boundaries, and central-origin redirects for unknown hosts; 15 focused tests/240 assertions and both local suites were previously recorded, but DNS/TLS and current staging acceptance remain open. WEB-02 has a contextual WhatsApp handoff that keeps fields in the browser and explains that the visitor must send the prepared message; the external send and follow-up operation remain unverified. TEN-04 has a tested persisted draft and safe next actions; user research and acceptance remain open. MOD-01/02 have a tested catalog and operator-reviewed support request path with server-side eligibility checks, but complete dependency policy and staging acceptance are open. CMS-03 has local evidence for canonical/social metadata, escaped content, reflow CSS, and no external page scripts; keyboard/screen-reader/zoom review and performance acceptance remain open. CMS-04 is P1. WEB-04 landing accessibility and staging acceptance remain open. DON-02–05 implement manual bank settings and voluntary contribution requests, distinct amounts, second-operator confirmation, and off-by-default idempotent scheduling; the recipient, governance/terms, receipt/refund policy, separated accounting, and legal review remain open. WFL-01–04 process mandate/lifecycle/separation outside donation reconciliation and PIL-01/02 approved pilot acceptance are not demonstrated. New TEN-07, OPS-01 and OPS-02 proposals are not demonstrated. COM-03/COM-04 are P1. CMS operational settings are implemented in the local worktree for the pilot flow, support channels/hours, contribution governance, retention and recovery targets; their tests and migration acceptance are pending, and saving a policy does not prove operational readiness. G35/G36 remain required before public release.
  Additional evidence: three focused tests exercise configured forward host/scheme for trusted proxy CIDRs, reject spoofing from an untrusted peer, and reject wildcard ranges. The current staging ingress/proxy behavior remains unverified.
- [ ] G35: Product and operations owners approve the pilot flow, named donation recipient and governance/terms, support capacity, data retention, and recovery objectives.
  EVIDENCE: the owner-approved baseline is voluntary manual contribution through configured Indonesian bank accounts, with service continuing when no contribution is made and both one-off and recurring requests allowed (PRD §2.4). The pilot candidate is Pondok Pesantren Islam Internasional Terpadu Asy-Syifaa Wal Mahmuudiyyah; the owner wants the internal Pesantren.online website improved first, so the first test flow is not approved. AI and remote technical support are intended to be 24/7 and onsite support scheduled; capacity and response targets remain TBD. Recipient/governance/terms, receipts/refunds/complaints, retention and RPO/RTO remain TBD. Staging is authorized and running; this gate still blocks a public production release.
- [ ] G36: Release candidate passes staging security, tenant-isolation, migration, restore/rollback, accessibility, and performance acceptance.
  EVIDENCE: partial and not accepted. Hostinger Connector read-only inventory on 1 December 2026 confirms the legacy `pesantren-platform` project remains running with its existing containers, and a separate `pesantren-v2-stage` Compose project is running with five containers; its web container is healthy and uses image tag `pesantren-online-v2:bc892fe`. GitHub resolves that tag to commit `bc892fe0c369003b1d9f063402a399ad482a1df2`; comparing it to current PR head `9741f3474289c794749518fc2cb622380a91834e` shows eight later commits changing only documentation. The staging login page is accessible in a browser. This confirms the staging app matches the current PR code, but does not pass release acceptance. Hostinger historical metrics for 24 November–1 December (332 samples) show whole-VPS CPU average 4.65% (p95 4.98%, max 9.45%), RAM average 2.38 GiB (p95 2.41 GiB, max 2.42 GiB), and disk average 32.01 GiB; these aggregate metrics do not measure v2 performance under load. A 1 December container snapshot shows ClamAV at 0.94/1.5 GiB (62.68%), central DB at 5.67% of 1 GiB, web at 7.34% of 768 MiB, and scheduler at 13.65% of 256 MiB; single-sample use is not a capacity test. Root `docker-compose.production.yml` remains the legacy app and must not be reused. Tenant/file restore, encrypted/offsite backup, rollback, staging security/tenant-isolation, accessibility, performance, and capacity acceptance remain outstanding. No production cutover has occurred.
  FOLLOW-UP: A read-only Hostinger project-configuration response returned unmasked staging environment values. Do not copy them into logs or commits. Rotate the staging APP_KEY and database/provisioner credentials through hPanel terminal, preserve the staging volumes, then confirm web/database/worker/scheduler health before entering real staging data. Rotation is not yet confirmed.

## Goal extension: bounded cache for published tenant sites

Scope: reduce repeat public-site database reads while ensuring tenant isolation and freshness after publishing or restoring public content.

- [x] G56: Published profile, page and navigation snapshots are cached per organization with a maximum 60-second TTL; profile/page publish and restore invalidate affected snapshots, and focused feature tests prove cache isolation and publication freshness.
  CHECK: powershell -NoProfile -ExecutionPolicy Bypass -File scripts/test-local.ps1 --filter=TenantWebsite --no-progress --colors=never
  EXPECT: OK (
  CWD: .
  EVIDENCE: automatic-evidence=v1; definition-sha256=1b360fb39aa1c3ec514212e6a1f8112f67617336d0e6c7041d6e78b1cea9e90d; exit=0; EXPECT=matched; output-sha256=dbe5335c35a9d892296ebf7bc64533d30a7a007f80ae094dbf7476563cc510e6; output-bytes=309; shell=C:\WINDOWS\system32\cmd.exe; cwd=C:\Users\User\Downloads\__AI AUTO\PESANTREN ONLINE\pesantren-online-v2; path=7eaa492ae193/39 entries

- [x] G57: Tenant domains distinguish login from public-site purpose; each is independently DNS-verified and audited, public custom domains render only public routes, and an unverified public domain cannot expose a site or tenant login.
  CHECK: powershell -NoProfile -ExecutionPolicy Bypass -File scripts/test-local.ps1 "--filter=TenantDomain|TenantWebsite" --no-progress --colors=never
  EXPECT: OK (
  CWD: .
  EVIDENCE: automatic-evidence=v1; definition-sha256=8d089e9b103074cd297d725cbf0c1384e4118626213a4cbbcdd1515c315358d5; exit=0; EXPECT=matched; output-sha256=bf98feb0b9425c09a8cf4133b2012d225d73889eecb701d918619e57aebfb26d; output-bytes=310; shell=C:\WINDOWS\system32\cmd.exe; cwd=C:\Users\User\Downloads\__AI AUTO\PESANTREN ONLINE\pesantren-online-v2; path=7eaa492ae193/39 entries

## Goal extension: manual contribution controls

Scope: exercise donation settings and manual reconciliation without inventing a recipient, issuing a legal receipt, or changing tenant service state.

- [x] G58: Voluntary manual requests keep suggested and confirmed amounts separate; the requester cannot confirm their own transfer; a second authorized operator can confirm it; recurring generation is off by default and idempotent; no donation status changes tenant service access.
  CHECK: powershell -NoProfile -ExecutionPolicy Bypass -File scripts/test-local.ps1 --filter=PlatformDonation --no-progress --colors=never
  EXPECT: OK (
  CWD: .
  EVIDENCE: automatic-evidence=v1; definition-sha256=e4fe0e1cf1f2c10c8aabbb4556561849159fb0637b01662b1e0a1f97d1e66f5c; exit=0; EXPECT=matched; output-sha256=4ff7c6d8b064008fc8c6e069edd906d13234890deacc7f194bfc28bd25d1055a; output-bytes=308; shell=C:\WINDOWS\system32\cmd.exe; cwd=C:\Users\User\Downloads\__AI AUTO\PESANTREN ONLINE\pesantren-online-v2; path=7eaa492ae193/39 entries

## Goal extension: public-site metadata and safe rendering

- [x] G59: Published tenant profiles and pages emit canonical and social metadata from their public URLs, escape all metadata/content, show simple text navigation, and preserve mobile viewport/reflow without external assets or scripts.
  CHECK: powershell -NoProfile -ExecutionPolicy Bypass -File scripts/test-local.ps1 --filter=TenantWebsite --no-progress --colors=never
  EXPECT: OK (
  CWD: .
  EVIDENCE: automatic-evidence=v1; definition-sha256=1b360fb39aa1c3ec514212e6a1f8112f67617336d0e6c7041d6e78b1cea9e90d; exit=0; EXPECT=matched; output-sha256=c09aff1c3e8ed8b11b1c81263da61fa27d323f519c9fdeec29589f0e2a24aa17; output-bytes=309; shell=C:\WINDOWS\system32\cmd.exe; cwd=C:\Users\User\Downloads\__AI AUTO\PESANTREN ONLINE\pesantren-online-v2; path=7eaa492ae193/39 entries

## Goal extension: public customer sign-in entry

Scope: add a public tenant-domain sign-in selector in Laravel v2 and align the existing public landing CTAs without storing personal data.

- [x] G37: A customer can enter a domain and is redirected only to a verified canonical domain for a ready, active organization.
  EVIDENCE: `PublicTenantAccessTest` passes the canonical-domain redirect case; the controller resolves the destination from the verified domain registry and checks the organization's canonical domain, readiness, and active service state.
- [x] G38: Invalid, unverified, inactive, and unknown domains produce a safe inline error; the route is rate-limited and cannot redirect to a user-supplied host.
  EVIDENCE: `PublicTenantAccessTest` passes invalid, inactive, mismatch, unknown, and external-host rejection cases; POST route declares `throttle:12,1`.
- [x] G39: The landing page distinguishes demo, registration consultation, customer sign-in, and platform-operator sign-in without mislabeling the operator route.
  EVIDENCE: Landing markup has separate Demo, Konsultasi Pendaftaran, Masuk Pelanggan, and Konsol Superadmin links. `.env.example` now points local landing links at the v2 app on port 8001; production must set `PLATFORM_V2_URL` to its actual v2 origin.
- [x] G40: The new page reuses the design system, exposes labels/errors accessibly, and passes the focused feature suite.
  EVIDENCE: `PublicTenantAccessTest` passed (4 tests, 56 assertions); page uses the package icon/button components, explicit domain label, skip link, and described error region. Changed controller/test files pass Pint.

## Goal extension: support tickets (SUP-01/SUP-02)

- [x] G41: Tenant ticket intake, tenant-scoped conversation, private attachments, operator triage, internal notes, and audited status/priority/assignment pass positive and negative acceptance tests.
  EVIDENCE: The last full PostgreSQL suite before the G60 scanner change passed (77 tests, 750 assertions; 1 SQLite-only test skipped as expected). The post-change focused `SupportTicketTest` passed 9 tests/84 assertions. Coverage includes ticket creation and private download, tenant isolation, hidden internal notes/attachments, support-role access, unauthorized-role denial, public/internal replies, assignment/status/priority audit, and scanner fail-closed behavior. Pint, design package verification, docs verification, route listing, and Vite production build were recorded before the scanner change. Real ClamAV daemon/signature, SLA, retention, and staging remain release gaps.

## Goal extension: platform announcements (COM-01/COM-02)

- [x] G42: Operators must preview audience/content and confirm publication; tenant inbox, read/archive state, expiry, urgency, and audience scope are isolated and tested.
  EVIDENCE: `PlatformAnnouncementTest` passed (6 tests, 58 assertions). The last full PostgreSQL suite before the G60 scanner change passed (77 tests, 750 assertions; 1 SQLite-only test skipped as expected); Vite production build and Pint were recorded before that change. Coverage includes target-domain normalization, explicit preview/confirmation, recipient-set change cancellation and freezing, timed visibility, tenant isolation, per-admin read/archive, mandatory visibility of urgent messages, and permission denial. No email/WhatsApp delivery is claimed.

## Goal extension: align the v2 delivery roadmap with redesign PRD v0.3

- [x] G43: PRD, roadmap, and public landing distinguish legacy CMS from v2 capabilities and preserve unresolved owner decisions.
  CHECK: node scripts/v2-docs-check.mjs
  EXPECT: v2 documentation verification passed
  CWD: .
  EVIDENCE: automatic-evidence=v1; definition-sha256=871cb3d775a6e4d55792a24899ad473c4e255efc949a771f9f0d4339d5b990d0; exit=0; EXPECT=matched; output-sha256=1f3f8ee706b66313c5e54361a0858aaaca19d7f1516d0cb9815e434bd058a59d; output-bytes=37; shell=C:\WINDOWS\system32\cmd.exe; cwd=C:\Users\User\Downloads\__AI AUTO\PESANTREN ONLINE\pesantren-online-v2; path=7eaa492ae193/39 entries

## Goal extension: fail-closed support attachment scanning

- [x] G60: Every support ticket attachment is scanned before persistence; infected, unavailable, or unconfigured scanner outcomes reject the request without saving ticket data or files.
  CHECK: ..\..\..\.runtime\php-8.3.37\php.exe artisan test --no-ansi --compact --filter=SupportTicketTest
  EXPECT: /Tests:\s+\d+ passed/
  CWD: apps/platform-v2
  EVIDENCE: automatic-evidence=v1; definition-sha256=ca51812fba595039965c92c685e29eb59318f4c9e6234793dd73cec9cb9ffabc; exit=0; EXPECT=matched; output-sha256=8092da149812c1a85ea4646af1255b36b217d12450b11c566ef2ce66186c7cb1; output-bytes=331; shell=C:\WINDOWS\system32\cmd.exe; cwd=C:\Users\User\Downloads\__AI AUTO\PESANTREN ONLINE\pesantren-online-v2\apps\platform-v2; path=7eaa492ae193/39 entries

## Goal extension: mandatory platform MFA

- [x] G61: When required by policy, platform operators must enroll MFA before using the console; login requires fresh TOTP or a one-time recovery code, reused codes fail, secrets are encrypted, and MFA cannot be disabled.
  CHECK: ..\..\..\.runtime\php-8.3.37\php.exe artisan test --no-ansi --compact --filter=PlatformMfaTest
  EXPECT: /Tests:\s+\d+ passed/
  CWD: apps/platform-v2
  EVIDENCE: automatic-evidence=v1; definition-sha256=ea50756259515c898bd81e88be10011427ef6c2ea2c5793ceb6e2fa557c610cd; exit=0; EXPECT=matched; output-sha256=da1ba464710f176678065de6cd3a5126915e2738ac35b27ddf2b6fd317db1cbc; output-bytes=72; shell=C:\WINDOWS\system32\cmd.exe; cwd=C:\Users\User\Downloads\__AI AUTO\PESANTREN ONLINE\pesantren-online-v2\apps\platform-v2; path=7eaa492ae193/39 entries

## Goal extension: align superadmin follow-up to PRD v0.3

- [x] G44: Dashboard domain and support follow-ups use registry states, open only for permitted roles, and link to matching filtered lists.
  CHECK: powershell -NoProfile -ExecutionPolicy Bypass -File scripts/test-local.ps1 --filter=DesignSystemIntegrationTest --no-progress --colors=never
  EXPECT: OK (
  CWD: .
  EVIDENCE: automatic-evidence=v1; definition-sha256=f707ae6ca67843862aecb429f796e94f08b48aab50c8d11b17a22d782622c5b0; exit=0; EXPECT=matched; output-sha256=ecdb9970277b9a1b1fb809a49683287969f384e3c788705e5e5cedf693686072; output-bytes=308; shell=C:\WINDOWS\system32\cmd.exe; cwd=C:\Users\User\Downloads\__AI AUTO\PESANTREN ONLINE\pesantren-online-v2; path=7eaa492ae193/39 entries

## Goal extension: tenant public profile and site publishing

- [x] G45: Tenant admins can save private drafts, preview them, publish public profiles, and restore an earlier published revision without cross-tenant exposure.
  CHECK: powershell -NoProfile -ExecutionPolicy Bypass -File scripts/test-local.ps1 --filter=TenantWebsiteTest --no-progress
  EXPECT: OK (
  CWD: .
  EVIDENCE: automatic-evidence=v1; definition-sha256=46c7e6fd1c087d2e371bdf9fcb52913d1c25e2c1594faef816940fcaa71bbe73; exit=0; EXPECT=matched; output-sha256=b184cf3c309d5dd94cc0d7e16075001a4ccdeaee65c54a542150f6bc88aeb6f0; output-bytes=320; shell=C:\WINDOWS\system32\cmd.exe; cwd=C:\Users\User\Downloads\__AI AUTO\PESANTREN ONLINE\pesantren-online-v2; path=7eaa492ae193/39 entries

## Goal extension: tenant public page editor

- [x] G46: Tenant admins can create public pages as private drafts, preview and review changes, publish them, and restore a previous revision without cross-tenant exposure.
  CHECK: powershell -NoProfile -ExecutionPolicy Bypass -File scripts/test-local.ps1 --filter=TenantWebsitePagesTest --no-progress
  EXPECT: OK (
  CWD: .
  EVIDENCE: automatic-evidence=v1; definition-sha256=f827bd069b9ddeb4446e9fdd233f981c83a804e2b29389aa7788a83950cfee62; exit=0; EXPECT=matched; output-sha256=9124804974cf990819116c95ab94d4a2741b7da93c86d6e82b47b00cb63afb26; output-bytes=320; shell=C:\WINDOWS\system32\cmd.exe; cwd=C:\Users\User\Downloads\__AI AUTO\PESANTREN ONLINE\pesantren-online-v2; path=7eaa492ae193/39 entries

## Goal extension: verified tenant domains

- [x] G47: Tenant authentication and public access resolve only verified tenant domains; a DNS challenge can be issued, verified, rotated, and audited without cross-tenant routing.
  CHECK: powershell -NoProfile -ExecutionPolicy Bypass -File scripts/test-local.ps1 --filter=TenantDomainVerificationTest --no-progress
  EXPECT: OK (
  CWD: .
  EVIDENCE: automatic-evidence=v1; definition-sha256=9fa3811a183ddf2e7fdb4c80c90df31d7379d5766697527e5a3693fdf6fd8f1e; exit=0; EXPECT=matched; output-sha256=c915251956160e0676c5c632a0558dd2aa527f2c322aee9b11bb8c781da11658; output-bytes=320; shell=C:\WINDOWS\system32\cmd.exe; cwd=C:\Users\User\Downloads\__AI AUTO\PESANTREN ONLINE\pesantren-online-v2; path=7eaa492ae193/39 entries

## Goal extension: production Content Security Policy

- [x] G48: Production responses enforce a same-origin script policy while local and test responses remain compatible with Vite development.
  CHECK: powershell -NoProfile -ExecutionPolicy Bypass -File scripts/test-local.ps1 --filter=SecurityHeadersTest --no-progress --colors=never
  EXPECT: OK (4 tests, 26 assertions)
  CWD: .
  EVIDENCE: automatic-evidence=v1; definition-sha256=188014dfbe54620e498d04ec8fa1d3920fe5dcf9025ed942279529f855fda2b0; exit=0; EXPECT=matched; output-sha256=713a654ba7b1d68e239583860232ff45556e979f72222e35d18a131bd6299706; output-bytes=308; shell=C:\WINDOWS\system32\cmd.exe; cwd=C:\Users\User\Downloads\__AI AUTO\PESANTREN ONLINE\pesantren-online-v2; path=7eaa492ae193/39 entries

## Goal extension: account password recovery

- [x] G49: Platform and tenant password reset links are rate-limited, non-enumerating, single-use, and isolated to their respective database/domain.
  CHECK: powershell -NoProfile -ExecutionPolicy Bypass -File scripts/test-local.ps1 --filter=PasswordRecoveryTest --no-progress --colors=never
  EXPECT: OK (
  CWD: .
  EVIDENCE: automatic-evidence=v1; definition-sha256=217ded12988ba08c119e29e3d9254f804262a92883f153347e275a799859d38c; exit=0; EXPECT=matched; output-sha256=f558b0d0395219ee4ee23aa15594619201b886d1c88f38558db269b0535653c1; output-bytes=308; shell=C:\WINDOWS\system32\cmd.exe; cwd=C:\Users\User\Downloads\__AI AUTO\PESANTREN ONLINE\pesantren-online-v2; path=7eaa492ae193/39 entries

- [x] G50: Authorized platform operators can capture and update a tenant's primary location address without exposing it to tenant/public views; changes are audited.
  CHECK: powershell -NoProfile -ExecutionPolicy Bypass -File scripts/test-local.ps1 --filter=test_organization_primary_address_is_optional_internal_and_audited_on_update --no-progress --colors=never
  EXPECT: OK (
  CWD: .
  EVIDENCE: automatic-evidence=v1; definition-sha256=93c45db4e77b1e45ff0f465cc097155d8d8644348a12011febdbd78026d5204d; exit=0; EXPECT=matched; output-sha256=8c46d1e2a3c5826ddb4e496d202ba70526762fee81e07ffe7c0f040a694b685a; output-bytes=307; shell=C:\WINDOWS\system32\cmd.exe; cwd=C:\Users\User\Downloads\__AI AUTO\PESANTREN ONLINE\pesantren-online-v2; path=7eaa492ae193/39 entries

- [x] G51: Platform operators can create and update distinct official/public organization names and responsible contact details; changes are permission-checked and audited without copying contact values into audit metadata.
  CHECK: powershell -NoProfile -ExecutionPolicy Bypass -File scripts/test-local.ps1 --filter=test_organization_identity_captures_distinct_names_and_contact_without_auditing_pii --no-progress --colors=never
  EXPECT: OK (
  CWD: .
  EVIDENCE: automatic-evidence=v1; definition-sha256=3e7a92e59307ed7c6799f302bc81b4c765fa362ed869d2a48980b511e235c04a; exit=0; EXPECT=matched; output-sha256=100d66c6d2ea4f278289f5bcca73533151b1120c7bee30362dc51750413ba666; output-bytes=307; shell=C:\WINDOWS\system32\cmd.exe; cwd=C:\Users\User\Downloads\__AI AUTO\PESANTREN ONLINE\pesantren-online-v2; path=7eaa492ae193/39 entries

- [x] G52: Central landing provides a consultation form that prepares a contextual WhatsApp message without storing visitor input, prevents duplicate activation, and clearly states that the visitor must send the message in WhatsApp.
  CHECK: node scripts/verify-consultation-handoff.mjs
  EXPECT: OK (
  CWD: .
  EVIDENCE: automatic-evidence=v1; definition-sha256=26f5ebf1b19d97d3507681336b2ecc4b11e81160d1e5fa0da55d8d5104dc147a; exit=0; EXPECT=matched; output-sha256=8ad177b1bb98eb40812d4db009a5bd36efc4d4ad4cf3ca5e78d3e816a0df901a; output-bytes=103; shell=C:\WINDOWS\system32\cmd.exe; cwd=C:\Users\User\Downloads\__AI AUTO\PESANTREN ONLINE\pesantren-online-v2; path=7eaa492ae193/39 entries

- [x] G53: A saved onboarding draft retains organization details when the operator returns to the organization list and exposes the next safe setup actions.
  CHECK: powershell -NoProfile -ExecutionPolicy Bypass -File scripts/test-local.ps1 --filter=test_saved_draft_is_available_after_returning_to_organization_list_and_resumable --no-progress --colors=never
  EXPECT: OK (
  CWD: .
  EVIDENCE: automatic-evidence=v1; definition-sha256=92cc56fde4b2665c319826be4dd34c3678dcc4ef6b9b5629f33a55cfdcd9bb74; exit=0; EXPECT=matched; output-sha256=98f3d6ac12bb279c3b8d4bc0fb3fb6be3bc804eebe67cb414ef25ecd0b8b6566; output-bytes=307; shell=C:\WINDOWS\system32\cmd.exe; cwd=C:\Users\User\Downloads\__AI AUTO\PESANTREN ONLINE\pesantren-online-v2; path=7eaa492ae193/39 entries

- [x] G54: Module catalog explains its target users, prerequisites, current readiness, and tenant request path; activation requests enter platform support review instead of bypassing platform controls.
  CHECK: powershell -NoProfile -ExecutionPolicy Bypass -File scripts/test-local.ps1 --filter=test_tenant_can_review_module_readiness_and_open_prefilled_request --no-progress --colors=never
  EXPECT: OK (
  CWD: .
  EVIDENCE: automatic-evidence=v1; definition-sha256=30605f464fba45ba784215633796bf5b1801d554057eef71b9a3486abf519964; exit=0; EXPECT=matched; output-sha256=b4a13b8c757cc7a1eecd25173b68cb9bf20c5cd75b4e91d8201b1336e6a1ebc2; output-bytes=307; shell=C:\WINDOWS\system32\cmd.exe; cwd=C:\Users\User\Downloads\__AI AUTO\PESANTREN ONLINE\pesantren-online-v2; path=7eaa492ae193/39 entries

- [x] G55: Landing page accessibility baseline preserves visible keyboard focus on links, disclosure, buttons, and fields; the gold step indicator meets text contrast; essential interactive targets remain at least 24 CSS px.
  CHECK: node scripts/verify-landing-accessibility.mjs
  EXPECT: OK (
  CWD: .
  EVIDENCE: automatic-evidence=v1; definition-sha256=7a07c2ef3f850f61a44e2aa96c0397bf50204fe88c11111fb9d9a5af346484cb; exit=0; EXPECT=matched; output-sha256=0797f139af8f4a8cc3222d77147f7095d8fb2abfa0aff871fb2790e882818e27; output-bytes=129; shell=C:\WINDOWS\system32\cmd.exe; cwd=C:\Users\User\Downloads\__AI AUTO\PESANTREN ONLINE\pesantren-online-v2; path=7eaa492ae193/39 entries

## Goal extension: production runtime hardening

Scope: make unsafe production configuration fail closed and restore the Laravel queue/cache infrastructure required by the documented runtime. This is local code work only; it does not authorize a staging or production deployment.

- [x] G62: Production runtime policy forces safe defaults and rejects insecure configuration for debug output, operator MFA, secure cookies, HTTPS origin, PostgreSQL certificate verification, worker queue, implicit-TLS mail, signing key, and trusted ingress proxies.
  CHECK: ..\..\..\.runtime\php-8.3.37\php.exe artisan test --no-ansi --compact --filter=ProductionRuntimePolicyTest
  EXPECT: /Tests:\s+\d+ passed/
  CWD: apps/platform-v2
  EVIDENCE: automatic-evidence=v1; definition-sha256=db55772a0ca70b4bdf23370a21624577945eb97f99b03fa2e7b046cef75792f6; exit=0; EXPECT=matched; output-sha256=076c866f370fff823ddf8c897a9bad63289d54312518c1341b112d7a9611bb44; output-bytes=69; shell=C:\WINDOWS\system32\cmd.exe; cwd=C:\Users\User\Downloads\__AI AUTO\PESANTREN ONLINE\pesantren-online-v2-prod-readiness\apps\platform-v2; path=7eaa492ae193/39 entries

- [x] G63: Laravel v13 queue connections and file cache are configured, central queue migrations exist, and failed-job/after-commit behavior is covered.
  CHECK: ..\..\..\.runtime\php-8.3.37\php.exe artisan test --no-ansi --compact --filter=QueueInfrastructureTest
  EXPECT: /Tests:\s+\d+ passed/
  CWD: apps/platform-v2
  EVIDENCE: automatic-evidence=v1; definition-sha256=5bbc424b354429f7e4b3dd867052282cd25ac6afebe4bdfd3a6a3bb8603694ec; exit=0; EXPECT=matched; output-sha256=a0dfc032808df56e092723e891cdbcece7cc019c139aab3c338ce85b3edccc7d; output-bytes=69; shell=C:\WINDOWS\system32\cmd.exe; cwd=C:\Users\User\Downloads\__AI AUTO\PESANTREN ONLINE\pesantren-online-v2-prod-readiness\apps\platform-v2; path=7eaa492ae193/39 entries

- [x] G64: Full SQLite feature suite passes after production-hardening changes.
  CHECK: ..\..\..\.runtime\php-8.3.37\php.exe artisan test --no-ansi --compact
  EXPECT: /\d+ passed \(\d+ assertions\)/
  CWD: apps/platform-v2
  EVIDENCE: automatic-evidence=v1; definition-sha256=f2bf4d72050698da594dfcafe72825294cf855a97d2dcfcfd5295a5f251ff128; exit=0; EXPECT=matched; output-sha256=a493971cbe3460fad653c718f1ce01a9748389eb5a9ceaf9e045dd19e45ff146; output-bytes=654; shell=C:\WINDOWS\system32\cmd.exe; cwd=C:\Users\User\Downloads\__AI AUTO\PESANTREN ONLINE\pesantren-online-v2-prod-readiness\apps\platform-v2; path=7eaa492ae193/39 entries

- [ ] G65: Full PostgreSQL feature suite passes after production-hardening changes using only the dedicated local test database.
  CHECK: powershell -NoProfile -ExecutionPolicy Bypass -File scripts/test-local.ps1 --no-progress --colors=never
  EXPECT: OK (
  CWD: .
  EVIDENCE: GitHub Actions `Platform v2 quality`, latest run `46610957912` for PR commit `9741f3474289c794749518fc2cb622380a91834e`, job `Lint and feature tests`, completed successfully on 1 December 2026. It verified the CI PostgreSQL identity, passed the v2 feature suite and tenant provisioning integration, audited frontend dependencies, built assets, and built the candidate image without publishing it. The gate remains unmet because the bound local oracle cannot reproduce this proof: local retries resolved central PostgreSQL credentials as `CodexSandboxOffline` and failed, even though the preflight probe connected to the dedicated test database. Temporary test roles were removed. Do not confuse CI success with this local gate's current evidence.

- [x] G66: Locked PHP production dependencies have no known security advisories.
  EVIDENCE: `php composer.phar audit --locked --no-dev` passed on 30 November 2026 using official Composer 2.11.3 downloaded from getcomposer.org, verified against its published SHA-256 `04f8b003da4e3a2459056591fbfebd02b4dc3e5adeb158616b90cf55a65113ec`, and removed after the audit. Output: `No security vulnerability advisories found.` Exit code 0. The audit was read-only and did not modify composer.lock.

- [x] G67: The branch and pull-request workflow runs locked PHP and production JavaScript dependency audits before publishing a build artifact.
  CHECK: node scripts/verify-release-workflow.mjs
  EXPECT: release workflow checks passed
  CWD: .
  EVIDENCE: automatic-evidence=v1; definition-sha256=8811f5eb98de48395e88c905b48e120f225057f3326a1b1ae65af722e262ffef; exit=0; EXPECT=matched; output-sha256=ae7992734215a99ea44a2ab272e2c2d883225f8ae63253b697cbbf5085f47085; output-bytes=31; shell=C:\WINDOWS\system32\cmd.exe; cwd=C:\Users\User\Downloads\__AI AUTO\PESANTREN ONLINE\pesantren-online-v2-prod-readiness; path=7eaa492ae193/39 entries

- [x] G68: Laravel Pint accepts all application PHP after runtime hardening.
  CHECK: ..\..\..\.runtime\php-8.3.37\php.exe vendor\bin\pint --test
  EXPECT: "result":"passed"
  CWD: apps/platform-v2
  EVIDENCE: automatic-evidence=v1; definition-sha256=41a42adc548df05a0589ca4059229d4fe9326712a3a7d44fdda14fe759de72b5; exit=0; EXPECT=matched; output-sha256=cd1a94fc2cf6a965b86e1a4809d6c7fb9148b1ee374e1010ed2ac96ff4876ec2; output-bytes=33; shell=C:\WINDOWS\system32\cmd.exe; cwd=C:\Users\User\Downloads\__AI AUTO\PESANTREN ONLINE\pesantren-online-v2-prod-readiness\apps\platform-v2; path=7eaa492ae193/39 entries

- [x] G69: Vite produces the production asset bundle after the deployment image changes.
  CHECK: npm run build
  EXPECT: built in
  CWD: apps/platform-v2
  EVIDENCE: automatic-evidence=v1; definition-sha256=2e836c7348eb3b3b755d5397016efe13732dd503bb18f6df07cdb6f0be180788; exit=0; EXPECT=matched; output-sha256=1c46a845b11c232c673fac225152b648a45d0ca78d013560c760d67aba140387; output-bytes=406; shell=C:\WINDOWS\system32\cmd.exe; cwd=C:\Users\User\Downloads\__AI AUTO\PESANTREN ONLINE\pesantren-online-v2-prod-readiness\apps\platform-v2; path=7eaa492ae193/39 entries

- [x] G70: PRD, roadmap, and public landing remain consistent after the release-readiness documentation update.
  CHECK: node scripts/v2-docs-check.mjs
  EXPECT: v2 documentation verification passed
  CWD: .
  EVIDENCE: automatic-evidence=v1; definition-sha256=871cb3d775a6e4d55792a24899ad473c4e255efc949a771f9f0d4339d5b990d0; exit=0; EXPECT=matched; output-sha256=1f3f8ee706b66313c5e54361a0858aaaca19d7f1516d0cb9815e434bd058a59d; output-bytes=37; shell=C:\WINDOWS\system32\cmd.exe; cwd=C:\Users\User\Downloads\__AI AUTO\PESANTREN ONLINE\pesantren-online-v2-prod-readiness; path=7eaa492ae193/39 entries

- [x] G71: Locked production frontend dependencies have no high or critical security advisories.
  CHECK: npm audit --omit=dev --audit-level=high
  EXPECT: found 0 vulnerabilities
  CWD: apps/platform-v2
  EVIDENCE: automatic-evidence=v1; definition-sha256=fc5c8c3ef5dfdab02d69fe71db1fc65f573c098d8ffc7dfa75436a9a4e9e38e7; exit=0; EXPECT=matched; output-sha256=6d8c5c8f3d7684adb070417bd608d01ae90aa3dc26a65af03ffda4955f38d9a3; output-bytes=24; shell=C:\WINDOWS\system32\cmd.exe; cwd=C:\Users\User\Downloads\__AI AUTO\PESANTREN ONLINE\pesantren-online-v2-prod-readiness\apps\platform-v2; path=7eaa492ae193/39 entries

## Goal extension: production CI blockers

Scope: remove the root test-suite memory-limit leak and resolve v2 tenant PostgreSQL authentication before release.

- [x] G72: Per-test memory limits in AI feature tests are restored so later tests retain the PHPUnit-configured limit.
  EVIDENCE: PHPUnit 12.5.45 full platform-v2 suite passed on PHP 8.3.37 with SQLite `:memory:`: 90 tests, 830 assertions, 1 expected skip. `Tests\\TestCase::tearDown()` restores the pre-test limit in `finally`.

- [x] G73: Tenant provisioning authenticates to its newly created database as the tenant role in PostgreSQL CI and completes setup.
  EVIDENCE: GitHub Actions `Platform v2 quality`, run `46540057177`, job `Lint and feature tests`, completed successfully with 87 tests (803 assertions); tenant provisioning integration is included in that suite.

- [x] G74: Product requirements match the owner's latest launch decisions: Asy-Syifaa is the pilot, the client CMS manages domain/status/health/log visibility, donations are voluntary and fund platform infrastructure/people/development, and no contribution gates service.
  EVIDENCE: PRD v1.1 and the implementation crosswalk record the owner's 1 December 2026 decisions: Asy-Syifaa pilot, internal Pesantren.online website first, client CMS operations, voluntary contributions for infrastructure/people/development, and uninterrupted service regardless of contribution. Recipient, governance and official complaint channel remain TBD; no banking or collection instructions are published.

- [x] G75: Tenant-facing CMS gives each authorized institution scoped domain/status/health and sanitized system/website log views, with access audited and cross-tenant isolation demonstrated.
  EVIDENCE: Tenant dashboard scopes domain/status/health and allowlisted log summaries to the current institution, records dashboard access in audit, and offers a support ticket for domain changes. Direct PHPUnit full suite passed (90 tests, 830 assertions, 1 expected skip), including cross-tenant exclusion and secret-redaction coverage. Database health is labeled separately from public website uptime; continuous uptime/TLS checks and self-service DNS mutation are not claimed.

- [x] G76: Operational CMS stores the approved pilot flow, WhatsApp appointment process, voluntary contribution purpose, one-year retention policy, and owner targets without implying that storage automatically performs deletion, backups, or recovery.
  EVIDENCE: CMS defaults and form record the Asy-Syifaa CMS review flow, WhatsApp scheduling, voluntary contribution purpose, one-year retention, 1–2 hour incident-handling target, and one-working-day maintenance target. The full platform-v2 PHPUnit suite passed, including configuration persistence tests. RPO/RTO remain unset and the interface explicitly says these notes do not run automatic deletion, backup or recovery. WhatsApp number, recipient and governance owner remain TBD.

- [ ] G77: Tenant primary data and all retained copies follow the one-year post-service deletion policy, with an auditable purge and tested backup expiry/legal-hold behavior.
  EVIDENCE: only a free-text retention note exists; no automatic tenant data or backup deletion schedule is implemented or verified.

- [ ] G78: Per-tenant backup/restore and application rollback minimize data loss; the owner's 1–2 hour incident-handling target and one-working-day maintenance limit are operationally measured, while numeric RPO remains explicitly uncommitted until backup cadence and restore evidence support a value.
  EVIDENCE: current VPS snapshot is not a load or recovery test; per-tenant database/file restore, backup lifecycle, rollback rehearsal, and measured service objectives remain outstanding.
