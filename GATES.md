# Gates: live platform routing and release

OWNS: .github/workflows/**, docs/v2/operations/**

Scope: Keep production deployment on `pesantren-platform`, verify the release path, and confirm the live stack is healthy.

- [ ] G1: Production workflow contains no retired v2 deployment trigger
  CHECK: node scripts/verify-release-workflow.mjs
  EXPECT: release workflow verification passed
  EVIDENCE: `node scripts/verify-release-workflow.mjs` passed on 3 Dec 2026.

- [ ] G2: Active deployment documentation names one production target and archives stale cutover instructions
  CHECK: node scripts/verify-deployment-topology.mjs
  EXPECT: deployment topology checks passed
  EVIDENCE: `node scripts/verify-deployment-topology.mjs` passed on 3 Dec 2026.

- [ ] G3: Live Docker project remains healthy after routing refresh
  EVIDENCE: Hostinger Web Console: `pesantren.online` HTTP 200, `/platform/login` HTTP 200; app, PostgreSQL, and Redis healthy.
