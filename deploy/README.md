# Deployment Preparation

The repository includes a Docker stack for a VPS or Docker-compatible hosting
environment. It contains the application, Nginx, PostgreSQL, Redis, queue
worker, and scheduler.

## Before deployment

1. Replace `APP_URL=https://example.com` with the final HTTPS domain.
2. Generate a unique `APP_KEY`:
   `php artisan key:generate --show`
3. Set production database credentials.
4. Set `MIDTRANS_SERVER_KEY`, `MIDTRANS_CLIENT_KEY`, and
   `MIDTRANS_IS_PRODUCTION=true`.
5. Set `FONNTE_TOKEN`.
6. Set `JAVATEKNO_DEMO_MODE=false`.
7. Set a unique `SUPER_ADMIN_PASSWORD`.
8. Configure HTTPS and DNS before enabling the Midtrans notification URL.

## Midtrans

Create Snap transactions on the server and configure the notification URL
provided by your hosting environment, for example:

`https://<domain>/webhooks/payment`

The notification is verified using the Midtrans server key and SHA512 signature.

## Fonnte

Set `FONNTE_TOKEN` in the production environment. OTP and ticket notifications
are queued and retried by Laravel Queue.

## Container commands

`docker compose up -d --build`

Run migrations after the first deployment:

`docker compose exec app php artisan migrate --force`

Open the health endpoint:

`https://<domain>/up`

Docker itself is not installed in this local Windows environment, so the stack
must be executed on the target Docker host.
