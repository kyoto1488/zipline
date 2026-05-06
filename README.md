# Zipline 🛫

> A minimalist, self-hosted URL shortener. One SQLite file, a clean JSON API,
> a one-box web UI, and a CLI. No framework, no migrations to run, no fuss.

![PHP](https://img.shields.io/badge/PHP-8.3+-777BB4?logo=php&logoColor=white)
![SQLite](https://img.shields.io/badge/storage-SQLite-003B57?logo=sqlite&logoColor=white)
![License](https://img.shields.io/badge/license-MIT-green)

## Why

Every link shortener wants your email and a monthly fee. Zipline is a single
front controller you can drop on any PHP host. The database is created and
migrated automatically on first request.

## Quick start

```bash
git clone https://github.com/vibe/zipline.git
cd zipline
composer install
composer serve          # php -S 127.0.0.1:8080 -t public
```

Open <http://127.0.0.1:8080> and shorten away.

## JSON API

### Create a link

```bash
curl -X POST http://127.0.0.1:8080/api/shorten \
     -H 'Content-Type: application/json' \
     -d '{"url": "https://en.wikipedia.org/wiki/Möbius_strip"}'
```

```json
{
  "code": "k7Qmp2",
  "short": "http://127.0.0.1:8080/k7Qmp2",
  "url": "https://en.wikipedia.org/wiki/Möbius_strip"
}
```

Pass an optional `"code"` to choose a custom slug:

```bash
curl -X POST .../api/shorten -d '{"url":"https://example.com","code":"docs"}'
```

### Follow a link

`GET /{code}` → `302` redirect to the target (and `clicks` is incremented).

### List links

`GET /api/links` → most recent links with click counts.

## CLI

```bash
./bin/zipline add https://example.com           # auto code
./bin/zipline add https://example.com promo      # custom code
./bin/zipline list                               # code · clicks · target
```

## Configuration

Set via environment variables:

| Variable       | Default                       | Purpose                         |
|----------------|-------------------------------|---------------------------------|
| `ZIPLINE_DB`   | `./zipline.sqlite`            | Path to the SQLite database     |
| `ZIPLINE_BASE` | derived from `Host` header    | Base URL used in `short` field  |

## Deploy

Point any PHP 8.3 web server at `public/` as the document root. For nginx,
route all unknown paths to `public/index.php`. The SQLite file lives one
directory above `public/` so it is never web-accessible.

## License

MIT.
