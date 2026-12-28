{{-- admin settings presentation. --}}
@extends('layouts.app')

@section('title', 'AI Settings')

@section('content')
@include('hexawebaiassist::theme')
<div class="hc-ui container" style="max-width:860px;padding:20px;">

    {{-- Shared tab nav --}}
    <ul class="nav nav-tabs" style="margin-bottom:24px;border-bottom:2px solid var(--hc-border);">
        <li class="active">
            <a href="{{ url('/hexaweb/ai/settings') }}" style="color:var(--hc-accent);font-weight:700;">
                <i class="glyphicon glyphicon-flash" style="margin-right:5px;"></i> AI Settings
            </a>
        </li>
        @foreach($providers as $provider)
          @if($provider['external'])
            <li>
              <a href="{{ $provider['url'] }}" style="color:var(--hc-accent);">
                <i class="glyphicon glyphicon-{{ $provider['icon'] }}" style="margin-right:5px;"></i> {{ $provider['label'] }}
              </a>
            </li>
          @endif
        @endforeach
        <li><a href="{{ url('/app-settings/hexacore?module=hexawebaiassist') }}">Switches, models and keys</a></li>
        <li style="margin-left:auto;">
            <a href="{{ url('/hexaweb/ai/templates') }}" style="color:var(--hc-muted);">
                <i class="glyphicon glyphicon-list-alt" style="margin-right:5px;"></i> Templates
            </a>
        </li>
        <li>
            <a href="{{ url('/hexaweb/ai/logs') }}" style="color:var(--hc-muted);">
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
                <p style="font-size:13px;color:var(--hc-text);margin-bottom:14px;">
                    Which AI provider is used by default in the reply panel and the quick <strong>Polish</strong> button next to Send Reply.
                    Can be overridden per-request in the reply panel.
                </p>
                <div style="display:flex;gap:20px;">
                    @foreach($providers as $id => $provider)
                    <label>
                        <input type="radio" name="default_provider" value="{{ $id }}" {{ $default_provider === $id ? 'checked' : '' }}>
                        {{ $provider['label'] }}
                        @if(!isset($available[$id])) <small>(unavailable)</small> @endif
                    </label>
                    @endforeach
                </div>
            </div>
        </div>
        @if($integrated)
            @include('hexawebaiassist::admin.providers')
        @endif
        {{-- Response Format Instructions --}}
        <div class="panel panel-default">
            <div class="panel-heading">
                <strong><i class="glyphicon glyphicon-align-left" style="margin-right:6px;"></i> Response Format Instructions</strong>
            </div>
            <div class="panel-body">

                <p style="font-size:13px;color:var(--hc-text);margin-bottom:14px;">
                    Appended to <strong>every prompt</strong> sent to {{ implode(' or ', array_column($providers, 'label')) }}. Use this to tell the AI to separate its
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
                    <strong>How it works:</strong> The XML format tells {{ implode('/', array_column($providers, 'label')) }} to wrap thinking in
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
    @if($integrated)
      @foreach(array_intersect_key($available, $integrated) as $key => $label)
        <form method="post" action="{{ url('/hexaweb/ai/test') }}" style="display:inline-block">
          {{ csrf_field() }}
          <button type="submit" class="btn btn-default" name="provider" value="{{ $key }}">Test {{ $label }} (one request)</button>
        </form>
      @endforeach
      @foreach($balances as $id => $credit)
        @if($credit['refresh'])
          <form method="post" action="{{ url('/hexaweb/ai/balance') }}">
            {{ csrf_field() }}
            <input type="hidden" name="provider" value="{{ $id }}">
            <button type="submit" class="btn btn-default">Refresh {{ $credit['label'] }} balance</button>
            @foreach($credit['links'] as $label => $url)
              <a href="{{ $url }}">{{ $label }}</a>
            @endforeach
          </form>
        @endif
      @endforeach
    @endif
</div>
@endsection
