{{-- admin logs presentation. --}}
@extends('layouts.app')

@section('title', 'AI Request Logs')

@section('content')
@include('hexawebaiassist::theme')
<div class="hc-ui container-fluid" style="padding:20px;">

    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;flex-wrap:wrap;gap:10px;">
        <h2 style="margin:0;font-size:22px;color:var(--hc-text);">
            <i class="glyphicon glyphicon-list-alt" style="margin-right:8px;color:var(--hc-accent);"></i>
            AI Request Logs
            <small style="font-size:13px;color:var(--hc-muted);margin-left:8px;">Last 200 requests</small>
        </h2>
        <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
            <button id="hbt-copy-last-error" data-last-error="{{ $lastErrorId }}" class="btn btn-warning btn-sm" style="display:none;">
                <i class="glyphicon glyphicon-copy"></i> Copy Last Error
            </button>
            <a href="{{ url('/hexaweb/ai/templates') }}" class="btn btn-default btn-sm">
                <i class="glyphicon glyphicon-list-alt"></i> Templates
            </a>
            <form method="POST" action="{{ url('/hexaweb/ai/logs/clear') }}" style="display:inline;"
                  onsubmit="return confirm('Clear all AI request logs? This cannot be undone.');">
                {{ csrf_field() }}
                <button type="submit" class="btn btn-danger btn-sm">
                    <i class="glyphicon glyphicon-trash"></i> Clear Logs
                </button>
            </form>
        </div>
    </div>

    @if(session('flash_success_floating'))
        <div class="alert alert-success">{{ session('flash_success_floating') }}</div>
    @endif

    {{-- Filters --}}
    <form method="GET" action="{{ url('/hexaweb/ai/logs') }}" style="margin-bottom:16px;display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
        <select name="provider" class="form-control input-sm" style="width:auto;">
            <option value="">All Providers</option>
            @foreach($providers as $key => $label)
              <option value="{{ $key }}" {{ request('provider') === $key ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
        </select>
        <select name="status" class="form-control input-sm" style="width:auto;">
            <option value="">All Statuses</option>
            <option value="success" {{ request('status') === 'success' ? 'selected' : '' }}>Success</option>
            <option value="error"   {{ request('status') === 'error'   ? 'selected' : '' }}>Error</option>
        </select>
        <select name="action" class="form-control input-sm" style="width:auto;">
            <option value="">All Actions</option>
            <option value="compose"  {{ request('action') === 'compose'  ? 'selected' : '' }}>Compose</option>
            <option value="template" {{ request('action') === 'template' ? 'selected' : '' }}>Template</option>
            <option value="polish"   {{ request('action') === 'polish'   ? 'selected' : '' }}>Polish</option>
        </select>
        <button type="submit" class="btn btn-default btn-sm">Filter</button>
        <a href="{{ url('/hexaweb/ai/logs') }}" class="btn btn-default btn-sm">Reset</a>
        <span style="font-size:12px;color:var(--hc-muted);margin-left:4px;">{{ count($logs) }} records</span>
    </form>

    @if($logs->isEmpty())
        <div class="alert alert-info">No log entries found.</div>
    @else
        <div style="overflow-x:auto;">
        <table class="table table-condensed table-bordered" style="font-size:12px;background:var(--hc-surface);">
            <thead style="background:var(--hc-surface-alt);">
                <tr>
                    <th style="width:40px;">#</th>
                    <th style="width:160px;">Time</th>
                    <th style="width:90px;">User</th>
                    <th style="width:70px;">Provider</th>
                    <th style="width:60px;">Action</th>
                    <th>Model</th>
                    <th style="width:55px;">Status</th>
                    <th style="width:60px;">Duration</th>
                    <th style="width:80px;">IP</th>
                    <th>Page URL</th>
                    <th style="width:80px;text-align:center;">Details</th>
                </tr>
            </thead>
            <tbody>
                @foreach($logs as $log)
                <tr style="{{ $log->isError ? 'background:var(--hc-surface-alt);' : '' }}" data-log-id="{{ $log->id }}">
                    <td style="color:var(--hc-muted);">{{ $log->id }}</td>
                    <td style="white-space:nowrap;{{ $log->isError ? 'color:var(--hc-accent);font-weight:600;' : '' }}">{{ $log->time }}</td>
                    <td style="max-width:120px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="{{ $log->user_email }}">
                        {{ $log->user_email ?: '—' }}
                    </td>
                    <td>
                        <span class="label" style="background:var(--hc-accent);color:var(--hc-on-accent)">{{ $providers[$log->provider] ?? $log->provider }}</span>
                    </td>
                    <td>{{ $log->action }}</td>
                    <td style="font-size:11px;color:var(--hc-text);">{{ $log->model }}</td>
                    <td>
                        @if($log->isError)
                            <span class="label label-danger">error</span>
                        @else
                            <span class="label label-success">ok</span>
                        @endif
                    </td>
                    <td style="{{ ($log->duration_ms ?? 0) > 10000 ? 'color:var(--hc-tone-highlight);font-weight:600;' : '' }}">
                        {{ $log->duration_ms ? number_format($log->duration_ms) . 'ms' : '—' }}
                    </td>
                    <td style="font-family:monospace;font-size:11px;">{{ $log->client_ip ?: '—' }}</td>
                    <td style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                        @if($log->conversationUrl)
                            <a href="{{ $log->conversationUrl }}" target="_blank" style="font-size:11px;">#{{ $log->conversation_id }}</a>
                            &nbsp;
                        @endif
                        <span title="{{ $log->page_url }}" style="font-size:11px;color:var(--hc-muted);">{{ $log->page }}</span>
                    </td>
                    <td style="text-align:center;white-space:nowrap;">
                        <button class="btn btn-xs btn-default hbt-log-expand" data-id="{{ $log->id }}" title="Expand">
                            <i class="glyphicon glyphicon-expand"></i>
                        </button>
                        <button class="btn btn-xs btn-default hbt-log-copy" data-id="{{ $log->id }}" title="Copy to clipboard">
                            <i class="glyphicon glyphicon-copy"></i>
                        </button>
                    </td>
                </tr>
                {{-- Error message row (always visible for errors) --}}
                @if($log->isError && $log->error_message)
                <tr style="background:var(--hc-surface-alt);">
                    <td colspan="11" style="padding:4px 12px 6px 50px;color:var(--hc-accent);font-size:12px;">
                        <i class="glyphicon glyphicon-exclamation-sign" style="margin-right:4px;"></i>
                        <strong>Error:</strong> {{ $log->error_message }}
                    </td>
                </tr>
                @endif
                {{-- Expanded detail row (hidden by default) --}}
                <tr id="hbt-detail-{{ $log->id }}" style="display:none;">
                    <td colspan="11" style="padding:0;background:var(--hc-surface);">
                        <div style="padding:14px;border-top:2px solid {{ $log->isError ? 'var(--hc-tone-highlight)' : 'var(--hc-accent)' }};">

                            <div style="display:flex;gap:16px;flex-wrap:wrap;margin-bottom:12px;font-size:12px;">
                                <div><strong>API Endpoint:</strong> <code>{{ $log->api_url }}</code></div>
                                <div><strong>IP:</strong> {{ $log->client_ip }}</div>
                                <div><strong>User:</strong> {{ $log->user_email }} (ID: {{ $log->user_id }})</div>
                                <div><strong>Tokens</strong> {{ $log->input_tokens }} in · {{ $log->output_tokens }} out</div>
                                <div><strong>Estimated cost</strong> ${{ number_format((float) $log->cost_usd, 6) }}</div>
                                <div><strong>Duration:</strong> {{ $log->duration_ms }}ms</div>
                                @if($log->conversationUrl)
                                <div><strong>Conversation:</strong> <a href="{{ $log->conversationUrl }}" target="_blank">#{{ $log->conversation_id }}</a></div>
                                @endif
                                <div style="word-break:break-all;"><strong>Page:</strong> {{ $log->page_url }}</div>
                            </div>

                            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                                <div>
                                    <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--hc-muted);margin-bottom:4px;">Request Payload</div>
                                    <pre style="background:var(--hc-surface-alt);color:var(--hc-muted);padding:10px;border-radius:4px;font-size:11px;max-height:300px;overflow:auto;margin:0;white-space:pre-wrap;word-break:break-all;">{{ $log->request_json ?: '(empty)' }}</pre>
                                </div>
                                <div>
                                    <div style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:{{ $log->isError ? 'var(--hc-tone-highlight)' : 'var(--hc-muted)' }};margin-bottom:4px;">
                                        Response JSON {{ $log->isError ? '⚠ ERROR' : '' }}
                                    </div>
                                    <pre style="background:var(--hc-surface-alt);color:{{ $log->isError ? 'var(--hc-tone-highlight)' : 'var(--hc-border)' }};padding:10px;border-radius:4px;font-size:11px;max-height:300px;overflow:auto;margin:0;white-space:pre-wrap;word-break:break-all;">{{ $log->responseFormatted }}</pre>
                                </div>
                            </div>

                        </div>
                    </td>
                </tr>

                {{-- Hidden clipboard data --}}
                <tr id="hbt-clip-{{ $log->id }}" style="display:none;">
                    <td colspan="11">
                        <textarea class="hbt-clip-data" style="position:absolute;left:-9999px;">{{ $log->clipText }}</textarea>
                    </td>
                </tr>

                @endforeach
            </tbody>
        </table>
        </div>
    @endif

</div>
@endsection
