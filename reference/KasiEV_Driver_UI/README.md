# KasiEV Driver UI handoff

Source snapshot `14c3eacb234465431cd536f778991426c5ff98c2`. Includes the current theme, HTML prototype entry points, CSS, JavaScript, fonts and images.

## Laravel integration

1. Copy the `resources/views/kasiev-driver` directory and `public/kasiev-driver` directory into the matching locations in an existing Laravel project.
2. Copy `routes/kasiev-driver.php` and add `require __DIR__.'/kasiev-driver.php';` in `routes/web.php`.
3. Open `/kasiev/driver`. Each screen has a dedicated route and a separate Blade view in `resources/views/kasiev-driver/pages`. The shared partial supplies the app mount and the existing JavaScript renders its interactive content. The pages are migration entry points and share the same shell. Record editors, detail tabs and dialogs remain JavaScript components.
4. Install Driver and Agent on the same origin when testing the browser demo's shared sample payment state. Each ZIP can also be used independently.

## HTML preview

Serve this package's `public` directory with a static HTTP server. Open `/kasiev-driver/index.html` or an individual `screen-*.html` file for a direct screen entry. The original standalone flows remain available and use their prototype navigation. The mobile packages have independent app entry points.

## Replace demo services

Browser demo credentials, seed data, role checks, browser storage, telemetry, and payment outcomes are for prototype use. Wire actual authentication, authorization, transactions, upload handling and vendor integrations in Laravel before exposing real data. See the separate solution design for endpoint and validation contracts. No Composer installation, database settings, production credentials or migrations are bundled.
