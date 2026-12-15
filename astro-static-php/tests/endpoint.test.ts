import { Database } from 'bun:sqlite';
import { afterAll, beforeAll, expect, test } from 'bun:test';
import { copyFile, mkdir, mkdtemp, rm, writeFile } from 'node:fs/promises';
import { tmpdir } from 'node:os';
import path from 'node:path';

const root = await mkdtemp(path.join(tmpdir(), 'astro-forms-'));
const publicDir = path.join(root, 'public');
const endpoint = path.join(publicDir, 'api.php');
const dbPath = path.join(root, 'forms.sqlite');
const env = { ...process.env, FORMS_DSN: `sqlite:${dbPath}` };
const config = `<?php return ['forms' => ['demo' => ['fields' => [
  'name' => ['type' => 'text', 'required' => true, 'max' => 8],
  'email' => ['type' => 'email', 'required' => false, 'max' => 254],
  'choice' => ['type' => 'select', 'required' => false, 'max' => 20, 'options' => ['yes', 'no']],
]]]];`;
const servers: ReturnType<typeof Bun.spawn>[] = [];
let origin: string;
let db: Database;

function cli(...args: string[]) {
  return Bun.spawnSync(['php', endpoint, ...args], { env });
}

async function serve(dsn: string, web = publicDir) {
  const reservation = Bun.serve({ hostname: '127.0.0.1', port: 0, fetch: () => new Response() });
  const address = reservation.url.host;
  await reservation.stop(true);
  const server = Bun.spawn(['php', '-S', address, '-t', web], {
    env: { ...env, FORMS_DSN: dsn },
    stderr: 'pipe',
  });
  servers.push(server);
  const url = `http://${address}`;
  for (let attempt = 0; attempt < 100; attempt++) {
    if (
      await fetch(`${url}/api.config.php`).then(
        (r) => r.status === 200,
        () => false,
      )
    )
      return url;
    if (server.exitCode !== null) break;
    await Bun.sleep(20);
  }
  throw new Error('PHP server failed to start');
}

beforeAll(async () => {
  await mkdir(publicDir);
  await copyFile(path.join(import.meta.dir, '../apps/web/public/api.php'), endpoint);
  await writeFile(path.join(publicDir, 'api.config.php'), config);
  for (let i = 0; i < 2; i++) expect(cli('migrate').exitCode).toBe(0);
  db = new Database(dbPath, { readonly: true });
  origin = await serve(env.FORMS_DSN);
});

afterAll(async () => {
  for (const server of servers) server.kill();
  await Promise.all(servers.map((server) => server.exited));
  db?.close();
  await rm(root, { recursive: true, force: true });
});

async function request(status: number, init: RequestInit, form = 'demo', url = origin) {
  const response = await fetch(`${url}/api.php?form=${form}`, init);
  expect(response.headers.get('content-type')).toBe('application/json');
  expect(response.headers.get('x-content-type-options')).toBe('nosniff');
  expect(response.status).toBe(status);
  const json = await response.json();
  expect(json.ok).toBe(status === 200);
  return json;
}

const post = (values: Record<string, string>) => ({
  method: 'POST',
  body: new URLSearchParams(values),
});

test('accepts only declared forms, POST, supported bodies, size and same origin', async () => {
  const valid = post({ name: 'Visitor' });
  await request(405, {});
  await request(404, valid, 'missing');
  await request(415, { method: 'POST', body: '{}' });
  await request(413, post({ name: 'x'.repeat(65536) }));
  await request(403, { ...valid, headers: { Origin: 'https://elsewhere.test' } });
  const data = new FormData();
  data.set('file', new Blob(['upload']), 'file.txt');
  expect((await request(422, { method: 'POST', body: data })).errors).toEqual({ file: 'file' });
});

test('reports per-field validation codes without inserting a submission', async () => {
  const count = db.query('SELECT COUNT(*) AS count FROM submissions');
  const before = count.get();
  const result = await request(422, post({ extra: 'x', email: 'bad@', choice: 'maybe' }));
  expect(result.errors).toEqual({
    extra: 'unknown',
    name: 'required',
    email: 'email',
    choice: 'option',
  });
  expect((await request(422, post({ name: '123456789' }))).errors).toEqual({ name: 'max' });
  await request(200, post({ website: 'trap' }));
  expect(count.get()).toEqual(before);
});

test('stores both encodings, Unicode emails and literal field data', async () => {
  const values = { name: "O'Brien", email: 'a@пример.рф', choice: 'yes' };
  const multipart = new FormData();
  for (const [key, value] of Object.entries(values)) multipart.set(key, value);
  for (const body of [multipart, new URLSearchParams(values)]) {
    await request(200, { method: 'POST', body, headers: { Origin: origin } });
  }
  const rows = db.query('SELECT * FROM submissions WHERE form = ?').all('demo');
  expect(rows).toHaveLength(2);
  for (const row of rows as { id: string; data: string; created_at: string }[]) {
    expect(row.id).toMatch(/^[a-f0-9]{32}$/);
    expect(JSON.parse(row.data)).toEqual(values);
    expect(Number.isFinite(Date.parse(row.created_at))).toBe(true);
  }
  expect(await (await fetch(`${origin}/api.config.php`)).text()).toBe('');
});

test('missing or broken database returns only a JSON service error', async () => {
  await request(503, post({}), 'demo', await serve(''));
  for (const dsn of ['', 'sqlite:/missing-directory/forms.sqlite']) {
    expect(await request(503, post({ name: 'Visitor' }), 'demo', await serve(dsn))).toEqual({
      ok: false,
    });
  }
});

test('check validates configuration and built form actions recursively', async () => {
  const built = path.join(root, 'dist');
  const nested = path.join(built, 'contact');
  await mkdir(nested, { recursive: true });
  const page = path.join(nested, 'index.html');
  await writeFile(page, '<form method=post action="/api.php?form=demo"></form>');
  expect(cli('check', built).exitCode).toBe(0);
  await writeFile(page, "<form method=post action='/api.php?form=missing'></form>");
  expect(cli('check', built).exitCode).toBe(1);
  await writeFile(page, '');
  await writeFile(path.join(publicDir, 'api.config.php'), config.replace("'text'", "'script'"));
  expect(cli('check', built).exitCode).toBe(1);
});

test('a published site reads app/forms.php beside the web root, and the publish migrates by including the endpoint', async () => {
  const site = path.join(root, 'published');
  const web = path.join(site, 'public_html');
  await mkdir(path.join(site, 'app'), { recursive: true });
  await mkdir(web);
  await copyFile(endpoint, path.join(web, 'api.php'));
  await writeFile(path.join(web, 'api.config.php'), config);
  const published = path.join(root, 'published.sqlite');
  const settings = (dsn: string) =>
    writeFile(
      path.join(site, 'app/forms.php'),
      `<?php return ['dsn' => ${JSON.stringify(dsn)}, 'user' => null, 'password' => null];`,
    );
  const include = () =>
    Bun.spawnSync(
      [
        'php',
        '-r',
        `define('VBSMO_FORMS_MIGRATE', true);
try { require $argv[1]; echo 'migrated'; } catch (Throwable $e) { echo 'threw ' . $e::class; }`,
        path.join(web, 'api.php'),
      ],
      { env: { ...process.env, FORMS_DSN: '' } },
    );

  await settings('sqlite:/missing-directory/forms.sqlite');
  expect(include().stdout.toString()).toBe('threw PDOException');
  await settings(`sqlite:${published}`);
  const migrated = include();
  expect(migrated.stdout.toString()).toBe('migrated');
  expect(migrated.exitCode).toBe(0);

  const url = await serve('', web);
  await request(200, post({ name: 'Visitor' }), 'demo', url);
  const stored = new Database(published, { readonly: true });
  expect(stored.query('SELECT form, data FROM submissions').all()).toEqual([
    { form: 'demo', data: '{"name":"Visitor"}' },
  ]);
  stored.close();
});
