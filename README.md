# AI Builds My Website

A Laravel and MySQL studio that turns business links, public listings, documents and photos into an editable, publishable one-page website.

## Run locally

Use PHP 8.2+, Composer 2, and MySQL 8+. PHP needs Laravel's standard extensions plus cURL, PDO MySQL, and GD with WebP support. Poppler's `pdftotext` is optional for local PDF extraction. No Node build is required.

1. Create an empty MySQL database and a user with privileges on it. For example, run the following as a MySQL administrator, replacing the password first.

   ```sql
   CREATE DATABASE website_studio CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE USER 'website_studio'@'127.0.0.1' IDENTIFIED BY 'replace-with-a-local-password';
   GRANT ALL PRIVILEGES ON website_studio.* TO 'website_studio'@'127.0.0.1';
   ```

2. Copy `.env.example` to `.env` and set the MySQL credentials and provider keys there.

   ```sh
   cp .env.example .env
   composer install
   php artisan key:generate
   php artisan migrate
   php artisan serve
   ```

3. Open `http://127.0.0.1:8000`, choose **Create an account**, then create a project.

| Setting | Purpose |
| --- | --- |
| `GEMINI_API_KEY` | Enables Gemini for extracting candidate facts, composing pages and regenerating sections. Gemini also reads scanned PDFs and visible text in photos. [Gemini API](https://ai.google.dev/gemini-api/docs) |
| `GEMINI_MODEL` | Model ID available to your Gemini project. The sample uses `gemini-3.6-flash`. |
| `BRAVE_SEARCH_API_KEY` | Enables **Find web matches** through Brave Search. Search results are kept as unconfirmed candidates. [Brave Search API](https://api-dashboard.search.brave.com/documentation/services/web-search) |
| `GOOGLE_PLACES_API_KEY` | Optional. Enables Google Places Details for Maps URLs with a known Place ID. Use a server-restricted key with the Places API (New) enabled. [Places API](https://developers.google.com/maps/documentation/places/web-service/place-details) |
| `STUDIO_AI_PROVIDER=ollama` | Optional local text-only AI provider. Run Ollama on the same host at port 11434 and install the `OLLAMA_MODEL`, for example `ollama pull llama3.2`. Use Gemini for image or scanned PDF extraction. |

Set PHP's `upload_max_filesize` to at least `3M` and `post_max_size` to at least `12M` to accept three files per request. Allow up to `120` seconds for multi-link imports and AI requests in PHP and your local server or proxy. Set MySQL's `max_allowed_packet` to at least 8 MB. Keep real keys in `.env` or your hosting environment.

## Build a site

1. **Collect sources.** Add any mix of a name, city, website, social link, Google Business link, notes, PDF, CSV, TSV, plain text, JPEG, PNG or WebP. CSVs can be exported from a spreadsheet. Use web search to discover candidate sources and select the correct business and branch.
2. **Confirm facts.** Analyse selected sources to see suggested values beside the quoted evidence. Check image and scanned PDF transcriptions against the original. For conflicting details, choose the accurate value, type a correction or leave the field blank. When Instagram or a dynamic Maps page is inaccessible, paste the relevant public details as a note.
3. **Edit and publish.** Generate a draft. Edit the heading and body of each section, or regenerate one section with AI. Preview and publish. Visitors can open `/s/{slug}` without an account. Your saved drafts and future edits stay private until you publish an update.

A Places API example URL is `https://www.google.com/maps/search/?api=1&query=Business&query_place_id=YOUR_PLACE_ID`. Regular link fetching reads public HTML and follows validated redirects. If AI is unavailable, manual fact review and template generation remain available, with the fallback shown in the studio.

## Deploying the public URLs

On a Laravel-capable host, serve the `public/` directory over HTTPS, set `APP_URL` to the deployed origin, set `APP_ENV=production`, `APP_DEBUG=false` and `SESSION_SECURE_COOKIE=true`, then configure MySQL and run `php artisan migrate --force`. Set `STUDIO_REGISTRATION=false` after creating reviewer accounts if registration should be closed. Set correct trusted proxy and host configuration for your deployment. Localhost links are reachable only on your computer. [Laravel deployment guide](https://laravel.com/docs/12.x/deployment)

## Verification

```sh
composer test
```

The test suite defaults to SQLite in memory and stubs the paid HTTP APIs. The covered workflows include conflicting evidence, fabricated extraction, blocked links, CSV and photo intake, draft authorization, stale edits, regenerating a single section, publishing and taking a site offline. To run against MySQL, export `DB_CONNECTION=mysql` and `DB_DATABASE=website_studio_test` along with the credentials for a separate empty test database. Tests rebuild their configured database tables.

The demo uses public first-party information for [Subko Coffee's Mary Lodge branch](https://www.subko.coffee/pages/locations) and [Bombay Sweet Shop's Byculla store](https://bombaysweetshop.com/pages/byculla-experience-retail-store). Both pages are assignment examples, with no affiliation claimed. The recording uses the local Ollama provider and tests published routes in a separate browser session on localhost.

See [DECISIONS.md](DECISIONS.md) for the implementation choices and scope.
