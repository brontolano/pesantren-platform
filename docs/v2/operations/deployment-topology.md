# Pesantren.online deployment topology

Production has one canonical Docker project: **`pesantren-platform`**. It serves the platform landing page, `/platform` console, master modules, and tenant registry. The root Laravel application is built from the repository-root Dockerfile.

The retired project names `pesantren-v2-live` and `pesantren-v2-stage` are not valid deployment targets and must not be recreated.

## Routing contract

Traefik listens on public ports 80 and 443. Its `platform` router terminates HTTPS for `pesantren.online` and forwards to the Laravel container over HTTP on `pesantren-v2-proxy`. The app publishes port 8080 only on loopback for local checks. Publishing 80 or 443 from the app conflicts with Traefik and prevents the container from starting.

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

## Automatic deployment for the current phase

The VPS already owns the production pull loop: `/etc/cron.d/pesantren-platform-autodeploy` checks `origin/main` approximately every five minutes and invokes `/opt/deploy.sh`. Therefore the normal release action is simply:

1. merge the verified change to `main`;
2. wait for the pull window;
3. verify `pesantren-platform` health and `https://pesantren.online`.

The GitHub `Deploy to VPS` workflow remains a manual fallback only. It is not the canonical path because inbound SSH from hosted runners is restricted. Do not add a second deploy loop or a new Docker project.

Landing work in `apps/platform-v2` is reference material only. Production landing work must be in the root paths documented above.
