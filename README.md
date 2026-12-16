# EF Seating Reservation

Make life easier for EF staffers across ticket booking, infodesk, seating, and related workflows. See the [product vision](docs/product-vision.md).

An admin panel and booking system for managing event seating layouts and ticket/seat reservations, built with **Laravel 13**, **Inertia.js 3**, and **Vue 3**.

## About

The application models venues as a hierarchy:

```
Room -> Block (seating section or stage, positioned/rotated) -> Row (aligned) -> Seat
```

Each **Event** belongs to a **Room** and accepts **Bookings**, each for a seat. Online bookings belong to a user and get a 3-character alphanumeric pickup code (used to look up and check in guests); admin manual and imported bookings have no user account or pickup code.

## Features

- Staffers browse events, pick seats, book, and manage their reservations.
- Admins manage rooms, floor plans, events and bookings, check guests in by code,
  export CSVs and print seating cards. [CSV import](docs/booking-import/README.md)
  supports reviewing and adjusting seat assignments before booking.
- Login uses OpenID Connect with group-based access and admin role mapping.

## Booking Behavior and Limits

- Booking requires login. The user flow limits each account, including admins,
  to two seats per event and checks capacity (`max_tickets`, `tickets`, then
  room seats). Seat rows are locked during booking to prevent conflicts.
- Eligible users may browse before `booking_starts_at` but cannot book until
  it passes; booking also closes after `reservation_ends_at` or the event start.
  Admin manual bookings bypass these limits and window checks.
- Each online reservation gets a collision-checked 3-character code shared by
  its seats. Manual and imported bookings have no user account or code. CSV
  imports check seat availability, not `max_tickets`; see the import guide.
- Regular users can only manage their own bookings and cannot edit or cancel
  after the reservation deadline or pickup; admins can manage any booking.

See [CLAUDE.md](CLAUDE.md) for project coding and testing conventions; use `php artisan route:list` for current routes.

## Tech Stack

- **Backend:** Laravel 13, running on Octane + FrankenPHP in production
- **Frontend:** Inertia.js 3, Vue 3 (TypeScript), Tailwind CSS 4, shadcn/vue
- **Database:** MySQL
- **PDF generation:** mPDF
- **Auth:** Laravel Socialite (OpenID Connect)
- **Monitoring:** Sentry
- **Containerization:** Docker (Sail + MySQL + Redis for development; FrankenPHP for production)

## Getting Started

### Local development

Install PHP 8.5.12 or newer with the extensions required by Composer, Composer,
Node.js and npm (CI uses Node 26), and MySQL. Copy and configure `.env` for
your database before running migrations. Before the first migration, load
MySQL's named timezone tables; the event datetime migration requires
`Europe/Berlin`:

```bash
mysql_tzinfo_to_sql /usr/share/zoneinfo | mysql -u root -p mysql

cp .env.example .env
composer install
npm ci
php artisan key:generate
php artisan migrate

php artisan serve      # Laravel dev server
npm run dev            # Vite dev server with HMR
```

For normal login, configure `IDENTITY_OPENID_CONFIGURATION`, `IDENTITY_CLIENT_ID`,
`IDENTITY_CLIENT_SECRET`, and `IDENTITY_CALLBACK_URL` in `.env`, using the
provider's registered `/auth/callback` URL. The identity account must belong to
group `54ZYODX15G2K1M76` to log in. Admin access additionally requires group
`6MZYL5XWEXNORPJK` or `N9OY0K8OJVXR1P7L`. A different identity provider must emit
these group IDs, or the group checks in `AuthController` must be changed. The
example environment does not configure an identity provider.
After signing in as an admin, create a room and event in the admin panel;
migrations do not populate sample data.

> **Warning:** Never expose a local environment publicly. With `APP_ENV=local`,
> `/e2e-login` can sign in as seeded E2E users without OAuth. Use a non-local
> environment for deployed applications.

The FrankenPHP executable is not versioned. For native Octane development, install
FrankenPHP on your `PATH`, or let `php artisan octane:start --server=frankenphp` offer
to download a local binary. The downloaded binary is ignored by Git.

### Docker development

Compose builds Sail from `vendor/laravel/sail`, so a fresh checkout needs PHP
8.5.12+ and Composer on the host once to install Composer dependencies first.
Configure `.env`: set `DB_HOST=mysql`, `REDIS_HOST=redis`, and a non-root
`DB_USERNAME` and `DB_PASSWORD` for the Compose MySQL service. On Linux, set
`WWWUSER` and `WWWGROUP` to your host user and group IDs.

```bash
cp .env.example .env
composer install
# Edit .env as described above before starting the services.
docker compose up -d --build
# Wait for MySQL to be ready before loading its named timezone tables.
docker compose exec -T mysql sh -c 'mysql_tzinfo_to_sql /usr/share/zoneinfo | mysql -u root -p"$MYSQL_ROOT_PASSWORD" mysql'
docker compose exec laravel.test php artisan key:generate
docker compose exec laravel.test php artisan migrate
docker compose exec laravel.test npm ci
docker compose exec laravel.test npm run dev
```

This starts the Sail PHP development server (port 80, Vite HMR on 5173), MySQL,
and Redis. After bootstrap, run `artisan`/`composer`/`npm` commands through
`docker compose exec laravel.test ...`; Node is not needed on the host.
Wait for MySQL to be ready before migrating.

The project bind mount uses `:z` for SELinux compatibility.

### Production image

```bash
docker build --target production -t seat-reservation .
```

The production image supplies FrankenPHP and builds its own Composer dependencies
and frontend assets. `.dockerignore` excludes local dependencies, environment files
other than `.env.example`, runtime data, and development artifacts from the build
context. Supply production credentials and configuration at runtime. Release builds
automatically embed the GitHub release's Git tag as the footer version, regardless of
which published Docker tag is used. Main-branch and local builds display `development`.
For a versioned manual build, pass `--build-arg VITE_APP_VERSION=v1.2.3`.

### Useful commands

```bash
npm run build           # Production frontend build
vendor/bin/pint         # Format PHP code
php artisan route:list  # Inspect registered routes
```

## Testing

```bash
php artisan test                              # Run the full suite
php artisan test --filter="TestClass"         # Run a specific test class
npm run type-check                            # Type-check Vue/TypeScript
```

PHP tests generate an ephemeral application encryption key when `.env.testing`
has no `APP_KEY`. A running app server still needs its own key generated with
`php artisan key:generate` or supplied through its environment.

Prefix PHP test commands with `docker compose exec laravel.test` when using Sail.

### End-to-end tests (Playwright)

Browser-driven tests covering the booking flow and admin panel against a running dev server (Docker). See [tests/e2e/README.md](tests/e2e/README.md) for one-time setup, fixtures, and what's covered.

```bash
docker compose exec laravel.test npm run test:e2e
```

## License

Licensed under the [MIT License](LICENSE).
