@extends('layouts.app')

@section('title', 'AI Settings')

@section('content')
<div class="container" style="max-width:860px;padding:20px;">

    {{-- Shared tab nav --}}
    <ul class="nav nav-tabs" style="margin-bottom:24px;border-bottom:2px solid #d0bfee;">
        <li class="active">
            <a href="{{ url('/hexaweb/ai/settings') }}" style="color:#8e59c3;font-weight:700;">
                <i class="glyphicon glyphicon-flash" style="margin-right:5px;"></i> AI Settings
            </a>
        </li>
        <li>
            <a href="{{ url('/hexaweb/claude-assist/settings') }}" style="color:#9b59b6;">
                <i class="glyphicon glyphicon-flash" style="margin-right:5px;"></i> Claude
            </a>
        </li>
        <li>
            <a href="{{ url('/hexaweb/gpt-assist/settings') }}" style="color:#74aa9c;">
                <i class="glyphicon glyphicon-comment" style="margin-right:5px;"></i> GPT
            </a>
        </li>
        <li style="margin-left:auto;">
            <a href="{{ url('/hexaweb/ai/templates') }}" style="color:#888;">
                <i class="glyphicon glyphicon-list-alt" style="margin-right:5px;"></i> Templates
            </a>
        </li>
        <li>
            <a href="{{ url('/hexaweb/ai/logs') }}" style="color:#888;">
                <i class="glyphicon glyphicon-list" style="margin-right:5px;"></i> Logs
            </a>
        </li>
    </ul>

    @if(session('flash_success_floating'))
        <div class="alert alert-success">{{ session('flash_success_floating') }}</div>
    @endif

    <form method="POST" action="{{ url('/hexaweb/ai/settings') }}">
        {{ csrf_field() }}

        {{-- Default Provider --}}
        <div class="panel panel-default">
            <div class="panel-heading">
                <strong><i class="glyphicon glyphicon-cog" style="margin-right:6px;"></i> Default AI Provider</strong>
            </div>
            <div class="panel-body">
                <p style="font-size:13px;color:#555;margin-bottom:14px;">
                    Which AI provider is used by default in the reply panel and the quick <strong>Polish</strong> button next to Send Reply.
                    Can be overridden per-request in the reply panel.
                </p>
                <div style="display:flex;gap:20px;">
                    <label style="display:flex;align-items:center;gap:8px;cursor:pointer;font-weight:400;font-size:14px;">
                        <input type="radio" name="default_provider" value="claude" {{ $default_provider === 'claude' ? 'checked' : '' }}>
                        <span style="display:inline-flex;align-items:center;gap:6px;">
                            <span style="background:#8e59c3;color:#fff;font-size:11px;font-weight:700;padding:2px 8px;border-radius:3px;">Claude</span>
                            @if(!$claude_key_set)<span style="font-size:12px;color:#e74c3c;">(no key set)</span>@endif
                        </span>
                    </label>
                    <label style="display:flex;align-items:center;gap:8px;cursor:pointer;font-weight:400;font-size:14px;">
                        <input type="radio" name="default_provider" value="gpt" {{ $default_provider === 'gpt' ? 'checked' : '' }}>
                        <span style="display:inline-flex;align-items:center;gap:6px;">
                            <span style="background:#10a37f;color:#fff;font-size:11px;font-weight:700;padding:2px 8px;border-radius:3px;">GPT</span>
                            @if(!$gpt_key_set)<span style="font-size:12px;color:#e74c3c;">(no key set)</span>@endif
                        </span>
                    </label>
                </div>
            </div>
        </div>

        {{-- Response Format Instructions --}}
        <div class="panel panel-default">
            <div class="panel-heading">
                <strong><i class="glyphicon glyphicon-align-left" style="margin-right:6px;"></i> Response Format Instructions</strong>
            </div>
            <div class="panel-body">

                <p style="font-size:13px;color:#555;margin-bottom:14px;">
                    Appended to <strong>every prompt</strong> sent to Claude or GPT. Use this to tell the AI to separate its
                    commentary from the actual email body using XML tags, so each part shows in its own box.
                </p>

                @if(!$format_instructions)
                <div class="alert alert-warning" style="font-size:13px;padding:10px 14px;margin-bottom:14px;">
                    <strong>Currently empty — structured output is OFF.</strong><br>
                    AI responses will be plain text and dropped directly into the email textarea as-is.
                    Click <strong>Load recommended format</strong> below to enable structured output, then save.
                </div>
                @endif

                <div class="alert alert-info" style="font-size:13px;padding:10px 14px;margin-bottom:14px;">
                    <strong>How it works:</strong> The XML format tells Claude/GPT to wrap thinking in
                    <code>&lt;commentary&gt;</code> and the email in <code>&lt;email&gt;</code> tags.
                    The reply panel shows them in two separate boxes.
                    <br><br>
                    <button type="button" class="btn btn-xs btn-primary" id="hbt-load-default">
                        <i class="glyphicon glyphicon-download-alt"></i> Load recommended format
                    </button>
                </div>

                <div class="form-group" style="margin-bottom:0;">
                    <textarea name="format_instructions" id="hbt-format-instructions" class="form-control"
                              rows="10" style="font-family:monospace;font-size:13px;resize:vertical;"
                              placeholder="Leave blank to use plain text responses with no XML parsing.">{{ $format_instructions }}</textarea>
                    <span class="help-block" style="font-size:12px;">
                        Leave blank to disable structured output — the AI response goes straight into the email textarea as plain text.
                    </span>
                </div>

            </div>
            <div class="panel-footer" style="display:flex;gap:8px;align-items:center;">
                <button type="submit" class="btn btn-primary">
                    <i class="glyphicon glyphicon-floppy-disk"></i> Save Settings
                </button>
                @if($format_instructions)
                <button type="button" class="btn btn-default" id="hbt-clear-instructions">
                    <i class="glyphicon glyphicon-remove"></i> Clear (use plain text)
                </button>
                @endif
            </div>
        </div>

    </form>

</div>

<script>
var _hbtDefaultFormat = 'Respond using the following XML format — do not deviate:\n\n<response>\n  <commentary>Your notes, observations, or explanation about your response. Can be empty.</commentary>\n  <email>The email body text only. No subject line. No sign-off unless it is already in the instructions.</email>\n</response>\n\nReturn only the XML block. No text before or after it.';

document.getElementById('hbt-load-default').addEventListener('click', function() {
    document.getElementById('hbt-format-instructions').value = _hbtDefaultFormat;
});

var clearBtn = document.getElementById('hbt-clear-instructions');
if (clearBtn) {
    clearBtn.addEventListener('click', function() {
        document.getElementById('hbt-format-instructions').value = '';
    });
}
</script>
@endsection
