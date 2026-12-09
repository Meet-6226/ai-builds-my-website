# Decisions

## Key choices

- **Human approval before generation.** Web results are candidate sources. The owner selects the matching branch, reviews extracted facts with quotes, and chooses or supplies the final values. Missing values stay blank. Suggestions are checked against readable source text. Image and scanned PDF transcriptions require an extra source check by the owner. The app records an evidence pointer for an accepted suggestion and owner confirmation for manually supplied values.
- **AI composes with approved facts.** Gemini or local Ollama selects from fixed headlines, themes, section order and approved fields. The server supplies the displayed factual copy and discards out-of-range choices. A manually edited section requires confirmation. Regenerating a section never overwrites edits in other sections.
- **Private draft and published snapshot.** MySQL stores source records, uploaded files, confirmations, the draft, and the last published snapshot. The public route reads the snapshot. Website ownership protects the editor and preview, and a revision check prevents an older form from overwriting a newer draft.
- **Blocked sources get a recovery path.** Login-gated social URLs are kept as references and the owner can paste public details. Public link fetches are size-limited, bounded by timeouts and restricted to globally reachable IPv4 addresses. Each redirect is checked again. Photos are resized and re-encoded to remove metadata before they can be published.
- **Server-rendered Laravel.** Blade, CSS and a little browser JavaScript keep local setup small. The AI services and web search use Laravel's HTTP client. A browser-side API key is never needed.

## What I cut

- One page and three visual themes. No custom domains, arbitrary layouts, storefront, payments, team permissions or custom HTML.
- No browser automation for login-only socials or JavaScript-only pages. Google Places works with a Place ID and an enabled API key. Other Maps links may require pasted details.
- Source actions run synchronously for this submission. Files are capped at 3 MB each and kept in MySQL. Plain text PDFs use the first 12 pages when Poppler is present. Scanned PDFs use Gemini when enabled. The optional local model reads text only.

## Next

- Queue imports with progress and per-source retries, move file bytes to private object storage, and add deletion and retention controls.
- Add structured hours by day, per-item prices, multiple branches and per-image alt text.
- Add verified domain ownership, publication history and rollback, and automated checks for broken public links.
- Add browsing and AI provider usage quotas for a shared deployment, with vendor retention controls for externally sourced data.
