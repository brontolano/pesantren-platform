# Deployment Topology

## Production

```text
Internet
  ↓ HTTPS
Traefik
  ↓ HTTP internal via external `traefik-net`
FrankenPHP + Caddy internal
  ↓
Laravel application
```

## Responsibilities

| Component | Responsibility |
|---|---|
| Traefik | Public HTTPS, certificates, host routing, reverse proxy |
| FrankenPHP | PHP application server and Laravel process runtime |
| Caddy inside FrankenPHP | Internal HTTP server, static files, `php_server` |
| Laravel | Application routes, middleware, controllers, views, database access |
| Docker Compose | Service lifecycle and internal networks |

## Rules

- Do not add public TLS or public reverse-proxy routes to `Caddyfile`.
- Do not remove `Caddyfile` while `Dockerfile` runs `frankenphp run --config /etc/caddy/Caddyfile`.
- Add public domain routes through Traefik labels and attach target services to the external `traefik-net` network.
- Keep `pesantren-platform` as the only production Compose project.
- Keep retired `pesantren-v2-live` and `pesantren-v2-stage` projects absent.

## Release checks

```powershell
docker compose -f docker-compose.production.yml config --quiet
```

Then verify:

- `https://pesantren.online`
- `https://pesantren.online/platform`
- `https://pesantren.online/up`
- tenant and integration routes changed by release

Expected response: HTTP `200` for healthy routes.
