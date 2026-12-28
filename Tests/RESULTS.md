# AI Assist 2.0.4 verification

2026-12-28, PHP 8.2, Core 1.1.2 and Master Inbox 1.11.0. Real FreeScout checks ran on synthetic records. Chrome used local styles and mock responses. No live provider request or ticket write.

```text
PASS [simulated] isolation memory database, no mail, queue or notifications
PASS [real FreeScout] installation two active legacy drivers and no saved Core switches
PASS [real FreeScout] panel reply hook and four tabs
PASS [real FreeScout] panel new conversation hook
PASS [simulated] panel sidebar and reset
PASS [simulated] panel provider and model choices
PASS [simulated] panel each tab off
PASS [simulated] panel master panel off
PASS [real FreeScout] panel View As hides editor
PASS [real FreeScout] panel outside mailbox
PASS [simulated] panel no panel relocation or literal colors
PASS [simulated] panel no raw source colors in views or scripts
PASS [simulated] browser 1440 no JavaScript errors
PASS [simulated] browser 1440 standard-light
PASS [simulated] browser 1440 standard-dark
PASS [simulated] browser 1440 rail-light
PASS [simulated] browser 1440 rail-dark
PASS [simulated] browser 1440 letter-light
PASS [simulated] browser 1440 letter-dark
PASS [simulated] browser 1440 board-light
PASS [simulated] browser 1440 board-dark
PASS [simulated] browser 1440 signal-light
PASS [simulated] browser 1440 signal-dark
PASS [simulated] browser 1440 staff failure hint and untouched draft
PASS [simulated] browser 1440 controls and three offline POST requests
PASS [simulated] browser 900 no JavaScript errors
PASS [simulated] browser 900 standard-light
PASS [simulated] browser 900 standard-dark
PASS [simulated] browser 900 rail-light
PASS [simulated] browser 900 rail-dark
PASS [simulated] browser 900 letter-light
PASS [simulated] browser 900 letter-dark
PASS [simulated] browser 900 board-light
PASS [simulated] browser 900 board-dark
PASS [simulated] browser 900 signal-light
PASS [simulated] browser 900 signal-dark
PASS [simulated] browser 900 staff failure hint and untouched draft
PASS [simulated] browser 900 controls and three offline POST requests
PASS [simulated] context only ten published messages
PASS [simulated] compose claude answer and usage
PASS [simulated] compose claude request shape
PASS [simulated] compose gpt answer and usage
PASS [simulated] compose gpt request shape
PASS [simulated] compose invalid input
PASS [simulated] compose unknown model
PASS [simulated] compose disabled
PASS [real FreeScout] compose outside mailbox
PASS [real FreeScout] compose read-only
PASS [simulated] template claude answer and usage
PASS [simulated] template claude request shape
PASS [simulated] template gpt answer and usage
PASS [simulated] template gpt request shape
PASS [simulated] template invalid input
PASS [simulated] template unknown model
PASS [simulated] template disabled
PASS [real FreeScout] template outside mailbox
PASS [real FreeScout] template read-only
PASS [simulated] polish claude answer and usage
PASS [simulated] polish claude request shape
PASS [simulated] polish gpt answer and usage
PASS [simulated] polish gpt request shape
PASS [simulated] polish invalid input
PASS [simulated] polish unknown model
PASS [simulated] polish disabled
PASS [real FreeScout] polish outside mailbox
PASS [real FreeScout] polish read-only
PASS [simulated] context invalid context
PASS [simulated] context malformed ticket
PASS [simulated] logs all six calls captured
PASS [simulated] preview no model request
PASS [simulated] providers provider off
PASS [simulated] providers unknown provider
PASS [simulated] providers failure sanitized without retry
PASS [simulated] logs disabled history
PASS [real FreeScout] access inactive staff
PASS [simulated] errors claude 400 invalid_request_error
PASS [simulated] errors claude 401 authentication_error
PASS [simulated] errors claude 429 rate_limit_error
PASS [simulated] errors claude 529 overloaded_error
PASS [simulated] errors claude 504 gateway_error
PASS [simulated] errors claude 400 invalid_request_error
PASS [simulated] errors claude Connection refused
PASS [simulated] errors claude cURL error 28: Operation timed out
PASS [simulated] errors claude malformed body
PASS [simulated] errors claude redacted before logging
PASS [simulated] errors claude bounded UTF-8 reason
PASS [simulated] errors claude Application/JSON; charset=UTF-8
PASS [simulated] errors claude application/problem+json
PASS [simulated] errors claude non-JSON media type
PASS [simulated] errors claude truncated JSON
PASS [simulated] errors claude second credential filter
PASS [simulated] errors gpt 429 insufficient_quota
PASS [simulated] errors gpt 401 invalid_request_error
PASS [simulated] errors gpt 429 requests
PASS [simulated] errors gpt 503 server_error
PASS [simulated] errors gpt 504 gateway_error
PASS [simulated] errors gpt 400 invalid_request_error
PASS [simulated] errors gpt Connection refused
PASS [simulated] errors gpt cURL error 28: Operation timed out
PASS [simulated] errors gpt malformed body
PASS [simulated] errors gpt redacted before logging
PASS [simulated] errors gpt bounded UTF-8 reason
PASS [simulated] errors gpt Application/JSON; charset=UTF-8
PASS [simulated] errors gpt application/problem+json
PASS [simulated] errors gpt non-JSON media type
PASS [simulated] errors gpt truncated JSON
PASS [simulated] errors gpt second credential filter
PASS [real FreeScout] errors admin sees safe details for both drivers
PASS [simulated] errors logging disabled still gives a hint
PASS [simulated] errors next response has no stale diagnostic
PASS [real FreeScout] access user cannot clear history
PASS [real FreeScout] settings non-admin
PASS [real FreeScout] templates non-admin
PASS [real FreeScout] logs non-admin
PASS [simulated] settings bad provider
PASS [simulated] templates invalid draft
PASS [simulated] templates built-in protected
PASS [simulated] logs invalid filter
PASS [simulated] templates admin ID hidden
PASS [real FreeScout] templates private preview denied
PASS [real FreeScout] templates custom removal
PASS [real FreeScout] settings format persisted
PASS [simulated] settings invalid limit
PASS [simulated] settings invalid models
PASS [simulated] settings invalid pricing
PASS [simulated] settings custom pricing
PASS [simulated] templates bounded prompt preload
PASS [real FreeScout] templates remaining previews on demand
PASS [real FreeScout] settings management page
PASS [real FreeScout] templates management page
PASS [simulated] templates bounded catalog
PASS [real FreeScout] logs management page
PASS [simulated] logs newest 200 only
PASS [real FreeScout] logs ticket history and costs
PASS [simulated] templates administration off
PASS [simulated] logs administration off
PASS [real FreeScout] third discovered and disabled
PASS [real FreeScout] third no key hides choice
PASS [real FreeScout] third three buttons, model and instructions
PASS [real FreeScout] third settings, credit and existing provider links
PASS [real FreeScout] third templates list the new provider
PASS [simulated] third unsupported balance refresh
PASS [simulated] third unknown model
PASS [real FreeScout] third settings restricted
PASS [simulated] third compose, endpoint, usage and price
PASS [real FreeScout] third log filter and entry
PASS [real FreeScout] third conversation badge and balance
PASS [simulated] third disabled compose
PASS [simulated] insights default off
PASS [simulated] insights zero ceiling
PASS [real FreeScout] insights outside mailbox
PASS [real FreeScout] insights View As
PASS [simulated] insights invalid rank
PASS [simulated] insights invalid summary
PASS [real FreeScout] inbox two registered columns
PASS [real FreeScout] inbox read-only action
PASS [real FreeScout] inbox one POST for both fields
PASS [real FreeScout] inbox registered columns receive the page
PASS [simulated] inbox inbox opening never sends
PASS [real FreeScout] inbox row action points to guarded URL
PASS [real FreeScout] inbox read-only action hidden
PASS [simulated] insights no second call
PASS [simulated] insights one-line summary and rank
PASS [simulated] insights 1000 rendered rows, zero queries or calls
PASS [simulated] insights stale hidden
PASS [simulated] insights failed attempt charged once
PASS [simulated] insights daily ceiling
PASS [simulated] insights overlapping reservation rejected
PASS [simulated] insights stale reservation denied
PASS [simulated] insights late response discarded
PASS [simulated] insights summary only
PASS [simulated] insights rank only
PASS [real FreeScout] inbox switched off route
PASS [simulated] background off
PASS [simulated] background missing owner refused
PASS [simulated] background unbounded batch refused
PASS [simulated] background one scheduled request
PASS [real FreeScout] inbox disabled page listener executes zero SQL
PASS [simulated] inbox standalone columns share a single lookup
PASS [simulated] inbox standalone missing result is cached
PASS [real FreeScout] inbox list 50 priorities and summaries in one read
PASS [real FreeScout] inbox refresh 50 priorities and summaries in one read
PASS [real FreeScout] inbox View As 50 priorities and summaries in one read
PASS [real FreeScout] inbox View As refresh 50 priorities and summaries in one read
PASS [real FreeScout] inbox page reads never request or reserve analysis
PASS [simulated] balances legacy refresh denied
PASS [simulated] migration different key refused
PASS [real FreeScout] migration no partial import
PASS [real FreeScout] migration two keys verified
PASS [real FreeScout] migration repeat safe
PASS [simulated] migration premature deletion refused
PASS [real FreeScout] settings integrated controls
PASS [real FreeScout] settings integrated saves
PASS [simulated] balances GPT refresh
PASS [simulated] balances cached amount
PASS [simulated] balances restricted billing API keeps cache
PASS [simulated] balances disabled
PASS [real FreeScout] migration retirement verified
PASS [real FreeScout] phone claude fallback unchanged
PASS [simulated] providers claude integrated
PASS [real FreeScout] phone gpt fallback unchanged
PASS [simulated] providers gpt integrated
PASS [simulated] installation no legacy fallback on a fresh desk
PASS [simulated] installation off blocks editor
PASS [simulated] installation off blocks settings change
{"isolation":1,"installation":4,"panel":10,"browser":26,"context":3,"compose":9,"template":9,"polish":9,"logs":8,"preview":1,"providers":5,"access":2,"errors":35,"settings":10,"templates":11,"third":12,"insights":17,"inbox":16,"background":4,"balances":5,"migration":6,"phone":2}
{"simulated":149,"real FreeScout":56}
TOTAL 205 passed
```
