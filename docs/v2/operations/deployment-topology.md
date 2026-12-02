# Pesantren.online deployment topology

Production has one canonical Docker project: **`pesantren-platform`**. It serves the platform landing page, `/platform` console, master modules, and tenant registry. The root Laravel application is built from the repository-root Dockerfile.

The retired project names `pesantren-v2-live` and `pesantren-v2-stage` are not valid deployment targets and must not be recreated.

## Routing contract

| Surface | URL |
| --- | --- |
| Platform website | `https://pesantren.online` |
| Platform console | `https://pesantren.online/platform` |
| Tenant workspace | `https://[tenant].pesantren.online` |
| Tenant custom domain | e.g. `https://pesantren.asy-syifaa.com` |
| Tenant public default | e.g. `https://asy-syifaa.com` |

Each tenant receives an isolated database/application space. The platform master database controls tenant identity, domains, health, support, and lifecycle; it is not a shared tenant data store.

## Release guardrail

1. Build and test the root application.
2. Confirm only `pesantren-platform` is the intended Hostinger project.
3. Publish the root application through the configured production deployment path.
4. Verify the platform URL and `/platform` login without touching tenant databases.
5. Record the release commit and rollback image before announcing live availability.

Landing work in `apps/platform-v2` is reference material only. Production landing work must be in the root paths documented above.
