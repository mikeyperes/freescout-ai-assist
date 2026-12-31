# freescout-ai-assist

AI Assist drafts replies, applies templates and corrects grammar in the FreeScout editor. Optional Master Inbox columns show priority and a one-line summary. The editor leaves sending to staff. Opening an inbox never requests analysis.

## Identity

- FreeScout module in `Modules/HexawebAIAssist`
- Alias `hexawebaiassist`, provider `Modules\HexawebAIAssist\Providers\AIAssistServiceProvider`
- FreeScout 1.8.241 or later, Hexa Core 1.1.2 or later. Master Inbox is optional. Use 1.11.0 or later for the page-loaded action, columns, badges and row actions. The two legacy provider modules are required only while they own the credentials. HexaCoreApi (the "Mobile app & API" module) 1.66 or later is needed for the Grammar button.

## Required packages and tools

- PHP 8.2 with JSON, mbstring and OpenSSL. Use the host's Composer loader, FreeScout models, Eventy, Blade and jQuery. No separate Composer or Node installation.
- Hexa Core supplies authorization, settings, encrypted credentials, the AI service, transport, event logs and color properties.
- Tests use PDO SQLite, Guzzle MockHandler and the installed Master Inbox and HexaCoreApi classes. The browser suite also uses Google Chrome and Themes.

## Features

- **Reply editor** — `Panel/Editor.php` renders below existing replies and on new conversations. Pick a provider and model, then Compose, Templates or Instructions. Review commentary and import the proposed reply by appending or replacing. The editor preserves the signature.
- **Compose** — `Compose/Draft.php` combines instructions, draft, optional ticket context and response rules. `Compose/Context.php` uses at most ten published customer or staff messages, up to 2,000 characters each. `Compose/Format.php` parses plain text and tagged results.
- **Templates** — `Templates/Manager.php` protects built-ins and allows administrators to add shared or administrator-only templates. `Templates/Catalog.php` enforces the same scope for preview and use. All names remain selectable. The first 25 prompts load with the editor and other prompts load on selection.
- **Grammar** — a button in the editor's own bar, for replies, notes, forwards, new conversations and a saved note being changed, on any page that shows that editor. It corrects the selected text, or the whole text when nothing is selected, in one of the styles the phone app offers. The changes are marked above the text and nothing is replaced before "Use this". "Undo" puts the earlier text back exactly. Only changed words are replaced, so bold, links, lists, pictures and recordings stay, and the signature is never sent.
  - `Grammar/Correction.php` runs HexaCoreApi's own `grammar_fix.show` and `grammar_fix.fix` calls as the signed-in person. Styles, instructions, longest text, AI service, model and house rules belong to those calls and are not repeated here: a style added there appears here.
  - `Public/js/grammar/` holds one job per file: `text.js` reads and writes the words in the editor, `changes.js` compares two texts, `review.js` draws the box, `button.js` adds the button through Summernote's plugin list and FreeScout's `fs_conv_editor_toolbar`.
  - Without HexaCoreApi, or without an AI key, the button stays and its menu says why and whom to ask.
- **Usage** — `Logs/History.php` records exchanges, tokens, estimated cost and elapsed time. Administrators can filter, expand and copy the latest 200 entries, or review up to 50 entries beside a conversation. `Settings/Balances.php` retains manual Claude credit and cached GPT credit with an explicit refresh.
- **Providers** — `Drivers/Dispatcher.php` implements the single Core model contract. Add one PHP class in `Drivers/Providers/` implementing `Drivers/Provider.php` with unique ID, label, HTTPS endpoint, default model, model map, authentication headers, payload, response extraction, error mapping with `failure()`, local `balance()` and explicit `refresh()` implementations. Optional constants supply the symbol, icon, description, billing links, credit controls, token rates and legacy settings URL. Each new driver uses Core credentials and integrated settings by default, even alongside older drivers. The catalog discovers it and contributes its key, model fields and switch to Core. The integrated editor lists enabled, configured drivers.
- **Failed requests** — Staff see a fixed hint for exhausted credit, rejected credentials, rate limits, unreachable services and timeouts. Other failures show a generic message. Administrators can read the HTTP status, provider type, optional code and message in the existing `ai_request_logs.error_message` field. The driver interprets its own error envelope. Type and code are limited to 80 characters each and the message to 400 characters after redaction. No upstream error body or exception is returned to staff. Older log entries remain unchanged.
- **Ticket analysis** — `Insights/Analyze.php` sends subject and bounded published messages in one request for both values. Priority ranges from 1 (low) to 4 (urgent). Summaries have at most 240 characters. `Insights/Columns.php` provides text and named badges on visible rows and primes an inbox page in batches of 250.

## How it is used

### Install

1. Install the contents of the release tag under `Modules/HexawebAIAssist`. Keep the existing folder and alias on upgrades. Install and enable Hexa Core first.
2. Link `public/modules/hexawebaiassist` to the module's `Public` directory.
3. On a fresh desk activate the alias through FreeScout, run `php artisan ai-assist:install` from the desk root and clear the FreeScout cache. New installations have no enabled Core switches. For a 1.0.0 desk with existing template and log tables, keep all active modules enabled and use `php artisan ai-assist:install --insights-only`. This creates only the two analysis tables. A normal page read never installs tables.

### Pages and calls

Staff routes require a signed-in active user. All POST requests require CSRF protection. Conversation actions check Core access before reading messages. View As blocks changes and model requests. Administration also requires the actual administrator.

| Path under `/hexaweb/ai` | Method | Purpose |
| --- | --- | --- |
| `/compose`, `/template` | POST | One model request per submission |
| `/grammar` | GET | The styles on offer, or why there are none, zero model requests |
| `/grammar` | POST | `text` and `style`: one correction, one model request, at most 20 a minute per person |
| `/preview-prompt` | POST | Local preview, zero model requests |
| `/templates/{id}` | GET | One visible template, zero model requests |
| `/templates`, `/logs`, `/settings` | GET | Administration, 50 templates per page |
| `/templates/save`, `/templates/delete`, `/logs/clear`, `/settings` | POST | Administrator changes |
| `/test`, `/balance` | POST | Integrated provider check (one model request) or GPT billing refresh (one HTTPS GET with Core retry policy) |
| `/analyze/{id}` | POST | Scoped Master Inbox action, one request when a reservation succeeds |

### Credential transition for existing installations

Installation alone leaves the existing providers, their enabled flags, encrypted keys and settings screens intact. The transition is a separate operator action.

1. Back up the module and relevant settings with the approved backup procedure. Confirm both original providers are working. Stop on any difference or failure.
2. Run `php artisan ai-assist:keys activate`. The console locks the original options, invokes `Core::importKey` without overwriting vault entries, compares both decrypted values in memory, persists inherited switches and changes the key source in one transaction. Original rows remain in place. A mismatch rolls back. Output contains counts only.
3. Run `php artisan ai-assist:keys verify` in a new process. Check the reply panel, both provider choices, preferences, history and phone fallback. `Drivers/PhoneKeys.php` supplies encrypted, request-local option aliases on the phone grammar routes. The website's Grammar button borrows them the same way (`PhoneKeys::lend`). Verification calls the installed `HostAiKeys::for` reader for both services and compares values with `hash_equals`. No key appears in a form, command argument or output.
4. Keep AI Assist enabled. After every module activation or deactivation, including rollback, run `php artisan freescout:clear-cache` before checking both its stored flag and loaded provider in a fresh process. Deactivate `hexawebclaudeassist`, verify the panel, deactivate `hexawebgptassist`, then verify again. Leave `aigrammar` disabled. Preserve the original repositories. If validation fails, retain the old keys and restore the original switches and settings before proceeding.
5. Retirement is separate and requires explicit approval even after cutover. Only after those checks and separate approval run `php artisan ai-assist:keys retire`. Both originals must be inactive. The command locks and verifies the old values again, removes only the two former credential rows, rechecks both phone aliases before commit, and rolls back on failure. Repeat `verify` in a fresh process. Remove the task backup after verification or rollback.

## Settings

Use `/app-settings/hexacore?module=hexawebaiassist`. Core stores the module switch and parts under `hexacore_settings_hexawebaiassist`. An existing desk without a saved Core record inherits its active editor features in memory while the original providers are enabled. Saved switches take precedence.

- `panel`, `compose`, `templates`, `polish`, `logs`, `balances`, `model` and each provider ID control their respective parts. A fresh desk starts with these off.
- `polish` ("Grammar button") shows or hides the Grammar button. It works with `panel` off, and needs `model` on. **Its AI model is the phone app's, not the panel's:** Claude Haiku 5.5 (`claude-haiku-5-5`) unless changed under Manage → Mobile app & API, where the service, the model, an own key and optional house rules are set for both the app and the website. Without an own key there, the key saved for this module is used.
- Integrated provider keys belong to the corresponding Core key fields.
- `<provider>_model` overrides the existing provider default. `<provider>_models` accepts a comma-separated list. Blanks retain the provider defaults. `rates` optionally maps model IDs to numeric [input, output] prices in USD per million tokens in JSON. Bundled rates are estimates. Unknown models without a configured price report zero.
- `rank` and `summary` independently expose stored results. Both start off. The separate `background` switch also starts off. `analysis_provider` and `analysis_model` default to the selected provider and its default model.
- `daily_limit` is a shared ceiling for ticket analysis across all staff and scheduled runs. Zero or blank blocks new analysis. The count resets at midnight UTC. Editor and provider setup calls are separate.
- The optional five-minute scheduled command `php artisan ai-assist:analyze --batch=10` accepts 1–100 tickets. It uses the active administrator who enabled background processing, selects new or changed published tickets and checks each ticket again. Disabled or unavailable owners cannot run it.
- `/hexaweb/ai/settings` owns `ai_assist.default_provider` and `ai_assist.format_instructions`. The original provider pages remain at `/hexaweb/claude-assist/settings` and `/hexaweb/gpt-assist/settings` during transition. Integrated mode keeps the existing `<provider>_assist.model`, `.max_tokens` (default 1024), `.system_prompt` (blank by default), manual balance/date and billing cache. Provider-specific defaults are in each driver. There are no mailbox-specific overrides.

## Stored data

- `ai_assist_templates` and `ai_request_logs` keep their existing schemas. Logs can contain correspondence and provider responses. Administer access and retention accordingly. Credentials are separate from payloads. Core activity events carry no prompts or answers.
- `activity_logs`, log name `ai_assist`: one `Grammar correction` row for each correction with the person, `style`, `characters` and `result` (`changed`, `nothing to fix` or `failed`), never the text. It shows in the Activity Log. Corrections are not in `ai_request_logs`, because the app's call reports no tokens or cost.
- `ai_ticket_insights` stores one current record per ticket, a content fingerprint, source version, reservation status and results. `ai_analysis_days` stores a counter per UTC day. A transaction locks the daily row, checks the current source and reserves one attempt before sending. No database lock spans the HTTPS call. A competing or unchanged request costs zero. A failed or interrupted attempt consumes its slot and is not retried for the same content. A late response cannot replace a different revision.
- `hexawebaiassist_background_owner` identifies the administrator for optional scheduling. `hexawebaiassist_vault` selects integrated storage on upgraded desks. Core stores the provider ciphertexts. The phone API continues reading `claude_assist.api_key_encrypted` and `gpt_assist.api_key_encrypted` through its original interface.

## Extension points

`Providers/AIAssistServiceProvider.php` attaches `reply_form.after`, `new_conversation_form.after`, `conversation.after_threads`, `menu.manage.append` and `javascript`. `Providers/InboxHooks.php` attaches `masterinbox.columns`, `masterinbox.page_loaded`, `masterinbox.row_actions` and optional `schedule`. The page action supplies the authorized tickets and viewing context. Priority and summary share a single read of stored results per page, including refresh and View As. A standalone row looks up its result once, including a missing result. With both columns off, no page listener is registered. Master Inbox owns escaping, visibility and badge markup. The panel retains the 280px sidebar clearance and resets at 1100px. Core's named properties follow Standard, Rail, Letter, Board and Signal.

## What it calls

`Core::ask('hexawebaiassist', $prompt, $provider.'/'.$model)` resolves the configured driver through `AiModel`. Callers authorize the operation first. A bare model uses the preferred provider. `Core::network()` sends the provider-specific message to Anthropic or OpenAI over HTTPS. The POST is never retried. Reading a conversation, opening the inbox, previewing prompts and opening the Grammar menu make no model calls. A correction goes through HexaCoreApi's engine and its own HTTPS client.

### Failure details

AI Assist reads refusals only from the failure returned by Hexa Core 1.1.2. `transportReason()` distinguishes timeouts from unreachable endpoints. For HTTP refusals, `contentType()` selects JSON, including structured JSON media types and responses without a declared type. Core masks reflected request data and bounds `body()` to 65,536 bytes. Malformed or truncated JSON falls back to HTTP status. The selected provider maps the error fields. `Drivers/ProviderError.php` independently removes credentials and authorization headers before limiting the diagnostic. The raw refusal never enters the log or the staff response. No additional request is made.

## Code layout

- `Http/` owns route declarations and thin controllers. `Panel/`, `Resources/views/` and `Public/js/` prepare and render controls.
- `Compose/`, `Templates/`, `Grammar/`, `Logs/`, `Settings/` and `Drivers/` own their corresponding operations.
- `Insights/`, `Console/` and `Database/Migrations/` own analysis, console work and installation.

## Tests

Run from the FreeScout root on a test desk using PHP 8.2. Leave out the PDO extension flag if already loaded.

```sh
AI_BROWSER=1 /opt/alt/php82/usr/bin/php -d extension=pdo_sqlite -d display_errors=1 -d log_errors=0 -d error_reporting=22527 -r 'require "vendor/autoload.php"; (new Modules\HexawebAIAssist\Tests\Desk())->run();'
```

The suite boots an isolated SQLite memory database, ephemeral encryption, array sessions, synthetic users and tickets, and a mock-only transport. It never boots the live environment, delivers mail, alerts staff or contacts an AI model. Each check says **real FreeScout** for actual framework, policy, controller, hook or phone-reader behavior on fixtures, or **simulated** for inputs, offline network responses and browser scenarios. Chrome uses local markup and styles, blocks external connections and tests both color modes at 1440px and 900px. `Tests/Providers/Example.php` is a single additional driver. The isolated test desk scans that fixture directory with the same discovery method used for the production drivers. `Tests/ProviderTest.php` exercises its editor controls, preferences, credit, templates, access rules, request, cost and history. `Tests/FailureTest.php` verifies both providers’ diagnostics, redaction, bounded output, disabled logging and recovery. Offline Chrome checks that an error appears without replacing the draft. `Tests/GrammarTest.php` sends the same text through a signed-in phone and through the button on one memory engine and compares request and answer for every style. `Tests/GrammarPageTest.php` uses the button in FreeScout's own editor at 1440, 1024 and 500 pixels, in every look, by day and at night. The reservation checks interleave two workers in SQLite. They do not measure parallel MySQL load. The inbox tests count queries across both GET routes as an administrator and in View As, verify that disabled columns cost no listener queries and check that no analysis is reserved or requested. See [individual results](Tests/RESULTS.md).
