## 2.1.0 - 2026-12-31
- Added: The Grammar button works on the selected text or on all of it, in notes, forwards, new conversations and a saved note being changed as well as in replies. It marks the changes before anything is replaced, keeps bold, links, lists and pictures, and has an Undo.
- Added: One activity line for each correction: who, which style, how long and whether anything changed. Never the text.
- Changed: "Polish" became "Grammar" with five styles: Fix grammar, Make it clearer, Make it shorter, Make it friendlier, Make it more formal. The button moved from beside Send Reply into the editor's bar, and the Polish tab's work is done there too. The switch is the same one and keeps its setting.
- Changed: Corrections follow the phone app's rules and its AI model (Claude Haiku 5.5), set under Manage, Mobile app & API. A style added for the app appears on the website by itself.
- Fixed: The module's browser and inbox tests run again with Themes 2.3.0 and Master Inbox 2.0.0.

## 2.0.4 - 2026-12-28
- Added: Full-page query counts for both inbox routes and perspectives, standalone rows and disabled columns.
- Changed: Priority and summary now share the authorized collection supplied by Master Inbox 1.11.0.
- Fixed: Standalone rows can still load a stored result once without a page event.
- Removed: The two view composers that depended on Master Inbox templates.

## 2.0.3 - 2026-12-28
- Added: Tests for response media types, truncated JSON and the local credential filter.
- Changed: Require Hexa Core 1.1.2 and use its failure details for HTTP and transport errors.
- Fixed: Preserve staff hints and redacted administrator diagnostics without observing unrelated HTTP clients.
- Removed: The application-wide client hook and temporary transport middleware.

## 2.0.2 - 2026-12-28
- Added: Bounded provider diagnostics for administrators and plain-language failure hints for staff.
- Changed: Each provider interprets its own error format. Core still owns the single HTTPS attempt.
- Fixed: Insufficient credit and temporary throttling are distinguished even when both return HTTP 429.
- Removed: The generic-only failure path for recognized account and connection problems.

## 2.0.1 - 2026-12-28
- Added: A single-class test driver and twelve checks covering its discovery, controls, credit, permissions, response, costs and logs.
- Changed: Driver classes own their labels, descriptions, rate tables, settings destinations and credit capabilities.
- Fixed: Additional providers can use integrated credentials and controls while existing providers retain their settings.
- Removed: Provider-name branches from shared editor, settings, history and balance code.

## 2.0.0 - 2026-12-28
- Added: Core model service, two provider drivers, optional priority badges and summaries, a shared daily budget and guarded credential migration.
- Changed: The editor, templates, grammar, history, preferences and provider operations now have separate classes. Existing installations retain their active provider modules until a separate transition.
- Fixed: Sidebar clearance follows the native breakpoint, model choices reach the request, and both raw and decoded GPT balance records display correctly.
- Removed: Page-time schema changes, fixed panel colors and scripts that reposition the panel.
