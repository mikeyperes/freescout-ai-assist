# AI Assist 2.1.0 verification

2026-12-31, PHP 8.2, Core 1.2.1, Master Inbox 2.0.0, Themes 2.3.0 and HexaCoreApi 1.66.1. Real FreeScout checks ran on synthetic records. Chrome used local styles and mock responses. No live provider request or ticket write.

```text
PASS [simulated] isolation memory database, no mail, queue or notifications
PASS [real FreeScout] installation two active legacy drivers and no saved Core switches
PASS [real FreeScout] panel reply hook and three tabs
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
PASS [simulated] browser 1440 controls and two offline POST requests 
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
PASS [simulated] browser 900 controls and two offline POST requests 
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
PASS [simulated] context invalid context
PASS [simulated] context malformed ticket
PASS [simulated] logs all four calls captured
PASS [simulated] preview no model request
PASS [simulated] providers provider off
PASS [simulated] providers unknown provider
PASS [simulated] providers failure sanitized without retry
PASS [simulated] logs disabled history
PASS [real FreeScout] access inactive staff
PASS [simulated] grammar says why without the app module
PASS [simulated] grammar says why without a key
PASS [simulated] grammar one list of styles
PASS [simulated] grammar fix same request and answer
PASS [simulated] grammar clearer same request and answer
PASS [simulated] grammar shorter same request and answer
PASS [simulated] grammar friendlier same request and answer
PASS [simulated] grammar formal same request and answer
PASS [simulated] grammar nothing to fix
PASS [simulated] grammar longest text
PASS [simulated] grammar one character more
PASS [simulated] grammar empty text
PASS [simulated] grammar a list for a text
PASS [simulated] grammar an unknown style
PASS [simulated] grammar refusals ask no AI service
PASS [simulated] grammar service answers 401
PASS [simulated] grammar service answers 429
PASS [simulated] grammar service answers 599
PASS [simulated] grammar key only in the request
PASS [real FreeScout] grammar one line each without the text
PASS [simulated] grammar stays without the reply panel
PASS [simulated] grammar polish switch hides it
PASS [simulated] grammar polish switch refuses it
PASS [simulated] grammar model switch hides it
PASS [simulated] grammar model switch refuses it
PASS [real FreeScout] grammar View As hides it
PASS [real FreeScout] grammar View As refuses it
PASS [simulated] grammar limited per minute
PASS [simulated] grammar polish address is gone
PASS [simulated] grammar page 1440 one word, bold kept: words sent
PASS [simulated] grammar page 1440 one word, bold kept: shown before anything changes
PASS [simulated] grammar page 1440 one word, bold kept: result
PASS [simulated] grammar page 1440 one word, bold kept: undo
PASS [simulated] grammar page 1440 link and picture kept: words sent
PASS [simulated] grammar page 1440 link and picture kept: shown before anything changes
PASS [simulated] grammar page 1440 link and picture kept: result
PASS [simulated] grammar page 1440 link and picture kept: undo
PASS [simulated] grammar page 1440 paragraphs and empty lines: words sent
PASS [simulated] grammar page 1440 paragraphs and empty lines: shown before anything changes
PASS [simulated] grammar page 1440 paragraphs and empty lines: result
PASS [simulated] grammar page 1440 paragraphs and empty lines: undo
PASS [simulated] grammar page 1440 line breaks: words sent
PASS [simulated] grammar page 1440 line breaks: shown before anything changes
PASS [simulated] grammar page 1440 line breaks: result
PASS [simulated] grammar page 1440 line breaks: undo
PASS [simulated] grammar page 1440 list rows: words sent
PASS [simulated] grammar page 1440 list rows: shown before anything changes
PASS [simulated] grammar page 1440 list rows: result
PASS [simulated] grammar page 1440 list rows: undo
PASS [simulated] grammar page 1440 words added at both ends: words sent
PASS [simulated] grammar page 1440 words added at both ends: shown before anything changes
PASS [simulated] grammar page 1440 words added at both ends: result
PASS [simulated] grammar page 1440 words added at both ends: undo
PASS [simulated] grammar page 1440 a word taken out: words sent
PASS [simulated] grammar page 1440 a word taken out: shown before anything changes
PASS [simulated] grammar page 1440 a word taken out: result
PASS [simulated] grammar page 1440 a word taken out: undo
PASS [simulated] grammar page 1440 a paragraph taken out: words sent
PASS [simulated] grammar page 1440 a paragraph taken out: shown before anything changes
PASS [simulated] grammar page 1440 a paragraph taken out: result
PASS [simulated] grammar page 1440 a paragraph taken out: undo
PASS [simulated] grammar page 1440 two paragraphs joined: words sent
PASS [simulated] grammar page 1440 two paragraphs joined: shown before anything changes
PASS [simulated] grammar page 1440 two paragraphs joined: result
PASS [simulated] grammar page 1440 two paragraphs joined: undo
PASS [simulated] grammar page 1440 one paragraph split: words sent
PASS [simulated] grammar page 1440 one paragraph split: shown before anything changes
PASS [simulated] grammar page 1440 one paragraph split: result
PASS [simulated] grammar page 1440 one paragraph split: undo
PASS [simulated] grammar page 1440 signature and recording left alone: words sent
PASS [simulated] grammar page 1440 signature and recording left alone: shown before anything changes
PASS [simulated] grammar page 1440 signature and recording left alone: result
PASS [simulated] grammar page 1440 signature and recording left alone: undo
PASS [simulated] grammar page 1440 special characters stay words: words sent
PASS [simulated] grammar page 1440 special characters stay words: shown before anything changes
PASS [simulated] grammar page 1440 special characters stay words: result
PASS [simulated] grammar page 1440 special characters stay words: undo
PASS [simulated] grammar page 1440 accents and emoji: words sent
PASS [simulated] grammar page 1440 accents and emoji: shown before anything changes
PASS [simulated] grammar page 1440 accents and emoji: result
PASS [simulated] grammar page 1440 accents and emoji: undo
PASS [simulated] grammar page 1440 selection: only that part is sent
PASS [simulated] grammar page 1440 selection: only that part changes
PASS [simulated] grammar page 1440 the editor's own undo
PASS [simulated] grammar page 1440 nothing to fix
PASS [simulated] grammar page 1440 the service's own sentence
PASS [simulated] grammar page 1440 too many requests
PASS [simulated] grammar page 1440 no words, no request
PASS [simulated] grammar page 1440 typing while waiting is kept
PASS [simulated] grammar page 1440 a cleared editor closes the box
PASS [simulated] grammar page 1440 cancel
PASS [simulated] grammar page 1440 keep mine
PASS [simulated] grammar page 1440 a longest text
PASS [simulated] grammar page 1440 the editor for a saved note
PASS [simulated] grammar page 1440 once in the list
PASS [simulated] grammar page 1440 standard light
PASS [simulated] grammar page 1440 standard night dark
PASS [simulated] grammar page 1440 rail light
PASS [simulated] grammar page 1440 rail dark
PASS [simulated] grammar page 1440 letter light
PASS [simulated] grammar page 1440 letter dark
PASS [simulated] grammar page 1440 board light
PASS [simulated] grammar page 1440 board dark
PASS [simulated] grammar page 1440 signal light
PASS [simulated] grammar page 1440 signal dark
PASS [simulated] grammar page 1024 one word, bold kept: words sent
PASS [simulated] grammar page 1024 one word, bold kept: shown before anything changes
PASS [simulated] grammar page 1024 one word, bold kept: result
PASS [simulated] grammar page 1024 one word, bold kept: undo
PASS [simulated] grammar page 1024 link and picture kept: words sent
PASS [simulated] grammar page 1024 link and picture kept: shown before anything changes
PASS [simulated] grammar page 1024 link and picture kept: result
PASS [simulated] grammar page 1024 link and picture kept: undo
PASS [simulated] grammar page 1024 paragraphs and empty lines: words sent
PASS [simulated] grammar page 1024 paragraphs and empty lines: shown before anything changes
PASS [simulated] grammar page 1024 paragraphs and empty lines: result
PASS [simulated] grammar page 1024 paragraphs and empty lines: undo
PASS [simulated] grammar page 1024 line breaks: words sent
PASS [simulated] grammar page 1024 line breaks: shown before anything changes
PASS [simulated] grammar page 1024 line breaks: result
PASS [simulated] grammar page 1024 line breaks: undo
PASS [simulated] grammar page 1024 list rows: words sent
PASS [simulated] grammar page 1024 list rows: shown before anything changes
PASS [simulated] grammar page 1024 list rows: result
PASS [simulated] grammar page 1024 list rows: undo
PASS [simulated] grammar page 1024 words added at both ends: words sent
PASS [simulated] grammar page 1024 words added at both ends: shown before anything changes
PASS [simulated] grammar page 1024 words added at both ends: result
PASS [simulated] grammar page 1024 words added at both ends: undo
PASS [simulated] grammar page 1024 a word taken out: words sent
PASS [simulated] grammar page 1024 a word taken out: shown before anything changes
PASS [simulated] grammar page 1024 a word taken out: result
PASS [simulated] grammar page 1024 a word taken out: undo
PASS [simulated] grammar page 1024 a paragraph taken out: words sent
PASS [simulated] grammar page 1024 a paragraph taken out: shown before anything changes
PASS [simulated] grammar page 1024 a paragraph taken out: result
PASS [simulated] grammar page 1024 a paragraph taken out: undo
PASS [simulated] grammar page 1024 two paragraphs joined: words sent
PASS [simulated] grammar page 1024 two paragraphs joined: shown before anything changes
PASS [simulated] grammar page 1024 two paragraphs joined: result
PASS [simulated] grammar page 1024 two paragraphs joined: undo
PASS [simulated] grammar page 1024 one paragraph split: words sent
PASS [simulated] grammar page 1024 one paragraph split: shown before anything changes
PASS [simulated] grammar page 1024 one paragraph split: result
PASS [simulated] grammar page 1024 one paragraph split: undo
PASS [simulated] grammar page 1024 signature and recording left alone: words sent
PASS [simulated] grammar page 1024 signature and recording left alone: shown before anything changes
PASS [simulated] grammar page 1024 signature and recording left alone: result
PASS [simulated] grammar page 1024 signature and recording left alone: undo
PASS [simulated] grammar page 1024 special characters stay words: words sent
PASS [simulated] grammar page 1024 special characters stay words: shown before anything changes
PASS [simulated] grammar page 1024 special characters stay words: result
PASS [simulated] grammar page 1024 special characters stay words: undo
PASS [simulated] grammar page 1024 accents and emoji: words sent
PASS [simulated] grammar page 1024 accents and emoji: shown before anything changes
PASS [simulated] grammar page 1024 accents and emoji: result
PASS [simulated] grammar page 1024 accents and emoji: undo
PASS [simulated] grammar page 1024 selection: only that part is sent
PASS [simulated] grammar page 1024 selection: only that part changes
PASS [simulated] grammar page 1024 the editor's own undo
PASS [simulated] grammar page 1024 nothing to fix
PASS [simulated] grammar page 1024 the service's own sentence
PASS [simulated] grammar page 1024 too many requests
PASS [simulated] grammar page 1024 no words, no request
PASS [simulated] grammar page 1024 typing while waiting is kept
PASS [simulated] grammar page 1024 a cleared editor closes the box
PASS [simulated] grammar page 1024 cancel
PASS [simulated] grammar page 1024 keep mine
PASS [simulated] grammar page 1024 a longest text
PASS [simulated] grammar page 1024 the editor for a saved note
PASS [simulated] grammar page 1024 once in the list
PASS [simulated] grammar page 1024 standard light
PASS [simulated] grammar page 1024 standard night dark
PASS [simulated] grammar page 1024 rail light
PASS [simulated] grammar page 1024 rail dark
PASS [simulated] grammar page 1024 letter light
PASS [simulated] grammar page 1024 letter dark
PASS [simulated] grammar page 1024 board light
PASS [simulated] grammar page 1024 board dark
PASS [simulated] grammar page 1024 signal light
PASS [simulated] grammar page 1024 signal dark
PASS [simulated] grammar page 500 one word, bold kept: words sent
PASS [simulated] grammar page 500 one word, bold kept: shown before anything changes
PASS [simulated] grammar page 500 one word, bold kept: result
PASS [simulated] grammar page 500 one word, bold kept: undo
PASS [simulated] grammar page 500 link and picture kept: words sent
PASS [simulated] grammar page 500 link and picture kept: shown before anything changes
PASS [simulated] grammar page 500 link and picture kept: result
PASS [simulated] grammar page 500 link and picture kept: undo
PASS [simulated] grammar page 500 paragraphs and empty lines: words sent
PASS [simulated] grammar page 500 paragraphs and empty lines: shown before anything changes
PASS [simulated] grammar page 500 paragraphs and empty lines: result
PASS [simulated] grammar page 500 paragraphs and empty lines: undo
PASS [simulated] grammar page 500 line breaks: words sent
PASS [simulated] grammar page 500 line breaks: shown before anything changes
PASS [simulated] grammar page 500 line breaks: result
PASS [simulated] grammar page 500 line breaks: undo
PASS [simulated] grammar page 500 list rows: words sent
PASS [simulated] grammar page 500 list rows: shown before anything changes
PASS [simulated] grammar page 500 list rows: result
PASS [simulated] grammar page 500 list rows: undo
PASS [simulated] grammar page 500 words added at both ends: words sent
PASS [simulated] grammar page 500 words added at both ends: shown before anything changes
PASS [simulated] grammar page 500 words added at both ends: result
PASS [simulated] grammar page 500 words added at both ends: undo
PASS [simulated] grammar page 500 a word taken out: words sent
PASS [simulated] grammar page 500 a word taken out: shown before anything changes
PASS [simulated] grammar page 500 a word taken out: result
PASS [simulated] grammar page 500 a word taken out: undo
PASS [simulated] grammar page 500 a paragraph taken out: words sent
PASS [simulated] grammar page 500 a paragraph taken out: shown before anything changes
PASS [simulated] grammar page 500 a paragraph taken out: result
PASS [simulated] grammar page 500 a paragraph taken out: undo
PASS [simulated] grammar page 500 two paragraphs joined: words sent
PASS [simulated] grammar page 500 two paragraphs joined: shown before anything changes
PASS [simulated] grammar page 500 two paragraphs joined: result
PASS [simulated] grammar page 500 two paragraphs joined: undo
PASS [simulated] grammar page 500 one paragraph split: words sent
PASS [simulated] grammar page 500 one paragraph split: shown before anything changes
PASS [simulated] grammar page 500 one paragraph split: result
PASS [simulated] grammar page 500 one paragraph split: undo
PASS [simulated] grammar page 500 signature and recording left alone: words sent
PASS [simulated] grammar page 500 signature and recording left alone: shown before anything changes
PASS [simulated] grammar page 500 signature and recording left alone: result
PASS [simulated] grammar page 500 signature and recording left alone: undo
PASS [simulated] grammar page 500 special characters stay words: words sent
PASS [simulated] grammar page 500 special characters stay words: shown before anything changes
PASS [simulated] grammar page 500 special characters stay words: result
PASS [simulated] grammar page 500 special characters stay words: undo
PASS [simulated] grammar page 500 accents and emoji: words sent
PASS [simulated] grammar page 500 accents and emoji: shown before anything changes
PASS [simulated] grammar page 500 accents and emoji: result
PASS [simulated] grammar page 500 accents and emoji: undo
PASS [simulated] grammar page 500 selection: only that part is sent
PASS [simulated] grammar page 500 selection: only that part changes
PASS [simulated] grammar page 500 the editor's own undo
PASS [simulated] grammar page 500 nothing to fix
PASS [simulated] grammar page 500 the service's own sentence
PASS [simulated] grammar page 500 too many requests
PASS [simulated] grammar page 500 no words, no request
PASS [simulated] grammar page 500 typing while waiting is kept
PASS [simulated] grammar page 500 a cleared editor closes the box
PASS [simulated] grammar page 500 cancel
PASS [simulated] grammar page 500 keep mine
PASS [simulated] grammar page 500 a longest text
PASS [simulated] grammar page 500 the editor for a saved note
PASS [simulated] grammar page 500 once in the list
PASS [simulated] grammar page 500 standard light
PASS [simulated] grammar page 500 standard night dark
PASS [simulated] grammar page 500 rail light
PASS [simulated] grammar page 500 rail dark
PASS [simulated] grammar page 500 letter light
PASS [simulated] grammar page 500 letter dark
PASS [simulated] grammar page 500 board light
PASS [simulated] grammar page 500 board dark
PASS [simulated] grammar page 500 signal light
PASS [simulated] grammar page 500 signal dark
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
PASS [simulated] grammar keeps its key once Core holds it
PASS [real FreeScout] phone claude fallback unchanged
PASS [simulated] providers claude integrated
PASS [real FreeScout] phone gpt fallback unchanged
PASS [simulated] providers gpt integrated
PASS [simulated] installation no legacy fallback on a fresh desk
PASS [simulated] installation off blocks editor
PASS [simulated] installation off blocks settings change
{"isolation":1,"installation":4,"panel":10,"browser":26,"context":3,"compose":9,"template":9,"logs":8,"preview":1,"providers":5,"access":2,"grammar":30,"grammar page":228,"errors":35,"settings":10,"templates":11,"third":12,"insights":17,"inbox":16,"background":4,"balances":5,"migration":6,"phone":2}
{"simulated":397,"real FreeScout":57}
TOTAL 454 passed
```
