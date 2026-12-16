# Your Astro website

This is an ordinary Bun workspace with static website source in `apps/web`. Local development needs no Studio, Docker, cloud account or credentials.

## Start and change it

Install Bun **1.4.5**, Node.js **24.20.0** and PHP **8.3** with PDO SQLite and mbstring, then run from the repository root:

```sh
bun install --frozen-lockfile
mkdir -p .vbsmo-runtime
export FORMS_DSN="sqlite:$PWD/.vbsmo-runtime/forms.sqlite"
php apps/web/public/api.php migrate
php -S 127.0.0.1:8081 -t apps/web/public &
VBSMO_PHP_PORT=8081 bun run dev
```

Open <http://localhost:4321>. Ctrl+C stops the website, which listens on loopback.
Stop the background PHP process when you finish.

Edit `apps/web/src/pages/index.astro` to change the page and `apps/web/public/api.config.php` to declare forms and fields.

## Check and build

```sh
bun run lint
bun run typecheck
bun run test
bun run build
```

Use `bun run lint:fix` to format source. The website uses TypeScript **6.0.3** for Astro's checker.
`apps/web/dist` contains the static website. Build outputs are ignored by Git.

Build without cloud credentials. Building does not publish or change infrastructure.

Publishing to shared hosting serves the built site from the web root and stores form submissions in the hosting's MySQL database.

## Deploy

`infra/` belongs to the platform: it writes the deployment files there when the application is
linked. Leave it unchanged.
