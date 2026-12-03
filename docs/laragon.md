# Open Lendly with Laragon

Lendly can run at **http://lendly.test** using Laragon's Apache and MySQL.
VS Code, `php artisan serve`, and `npm run dev` are not needed for everyday use.

## One-time setup for this computer

Run `powershell -ExecutionPolicy Bypass -File scripts/setup-laragon.ps1` from the
project folder. Accept the Windows administrator prompt. The script registers
the domain in Windows and creates a Laragon virtual host pointing to this
checkout's `public` directory. It leaves the other Laragon sites in place.

Set `APP_URL=http://lendly.test` in `.env`, run `php artisan config:clear`, and
run `npm run build`. Remove `public/hot` if it remains after closing the Vite
development server so Laravel uses the built assets in `public/build`.

## Every time you use Lendly

1. Open Laragon and click **Start All** to start Apache and MySQL.
2. Open **http://lendly.test** in your browser. You can bookmark it.

If Laragon was already running during setup, reload Apache once. Keep Laragon's
services running while using the site. This domain works on this computer.

After changing frontend files, run `npm run build` again. If you temporarily use
`npm run dev`, close it and remove `public/hot` before returning to Laragon-only
use.

Google sign-in needs a provider-supported callback URL; see
[Google sign-in setup](google-sign-in.md) before configuring OAuth for a local
domain.
