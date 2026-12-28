{{-- logs conversation presentation. --}}
@include('hexawebaiassist::theme')
<div id="hbt-conv-logs" class="hc-ui" style="margin:16px 0;border:1px solid {{ $hasError ? 'var(--hc-tone-highlight)' : 'var(--hc-border)' }};border-radius:6px;background:var(--hc-surface);overflow:hidden;">
  <div id="hbt-conv-logs-header"
       style="display:flex;align-items:center;justify-content:space-between;padding:10px 14px;cursor:pointer;background:{{ $hasError ? 'var(--hc-surface-alt)' : 'var(--hc-surface-alt)' }};border-radius:6px;"
       role="button" tabindex="0">
    <span style="font-size:12px;font-weight:700;color:{{ $hasError ? 'var(--hc-tone-highlight)' : 'var(--hc-accent)' }};text-transform:uppercase;letter-spacing:.6px;">
      {{ $hasError ? '⚠ ' : '' }}AI Requests
      <span style="font-weight:400;color:var(--hc-muted);margin-left:6px;">{{ count($logs) }} request{{ count($logs) === 1 ? '' : 's' }}</span>
      @if($totalCost > 0)
      <span style="font-weight:400;color:var(--hc-muted);font-size:11px;margin-left:10px;text-transform:none;letter-spacing:0;">
        Session cost: <span style="color:var(--hc-text);font-weight:600;">${{ number_format($totalCost, 5) }}</span>
      </span>
      @endif
    </span>
    <div style="display:flex;align-items:center;gap:10px;" data-hbt-links>
      @if($balances)
        @include('hexawebaiassist::logs.balances')
      @endif
      <a href="{{ $logsUrl }}" target="_blank" style="font-size:11px;color:var(--hc-muted);">
        View All <i class="glyphicon glyphicon-new-window" style="font-size:10px;"></i>
      </a>
      <i id="hbt-conv-logs-chevron" class="glyphicon glyphicon-chevron-up" style="color:var(--hc-muted);font-size:11px;transition:transform .2s;"></i>
    </div>
  </div>

  <div id="hbt-conv-logs-body" style="border-top:1px solid var(--hc-border);">
    <div style="overflow-x:auto;">
    <table style="width:100%;border-collapse:collapse;font-size:12px;">
      <thead>
        <tr style="background:var(--hc-surface);border-bottom:1px solid var(--hc-border);">
          <th style="padding:6px 8px;font-weight:600;color:var(--hc-muted);text-align:left;white-space:nowrap;">Time</th>
          <th style="padding:6px 8px;font-weight:600;color:var(--hc-muted);text-align:left;white-space:nowrap;">User</th>
          <th style="padding:6px 8px;font-weight:600;color:var(--hc-muted);text-align:left;">Provider</th>
          <th style="padding:6px 8px;font-weight:600;color:var(--hc-muted);text-align:left;">Action</th>
          <th style="padding:6px 8px;font-weight:600;color:var(--hc-muted);text-align:left;white-space:nowrap;">Model</th>
          <th style="padding:6px 8px;font-weight:600;color:var(--hc-muted);text-align:left;">Status</th>
          <th style="padding:6px 8px;font-weight:600;color:var(--hc-muted);text-align:left;white-space:nowrap;">Duration</th>
          <th style="padding:6px 8px;font-weight:600;color:var(--hc-muted);text-align:left;">Cost</th>
          <th style="padding:6px 8px;font-weight:600;color:var(--hc-muted);text-align:center;">Details</th>
        </tr>
      </thead>
      <tbody>
        @foreach($logs as $log)

        <tr style="background:{{ $log->isError ? 'var(--hc-accent-soft)' : 'var(--hc-surface)' }};border-bottom:1px solid var(--hc-border);">
          <td style="padding:7px 10px;white-space:nowrap;{{ $log->isError ? 'color:var(--hc-accent);font-weight:600;' : 'color:var(--hc-text);' }}">{{ $log->time }}</td>
          <td style="padding:7px 10px;color:var(--hc-text);max-width:120px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="{{ $log->user_email ?? '' }}">{{ $log->user_email ?? '—' }}</td>
          <td style="padding:7px 10px;">
            @if($log->provider === 'claude')
              <span style="background:var(--hc-accent);color:var(--hc-on-accent);font-size:10px;padding:2px 6px;border-radius:3px;font-weight:700;">Claude</span>
            @elseif($log->provider === 'gpt')
              <span style="background:var(--hc-accent);color:var(--hc-on-accent);font-size:10px;padding:2px 6px;border-radius:3px;font-weight:700;">GPT</span>
            @else {{ $log->provider }} @endif
          </td>
          <td style="padding:7px 10px;color:var(--hc-text);">{{ $log->action ?? '—' }}</td>
          <td style="padding:7px 10px;color:var(--hc-muted);font-size:11px;">{{ $log->model ?? '—' }}</td>
          <td style="padding:7px 10px;">
            @if($log->isError)
              <span style="background:var(--hc-tone-highlight);color:var(--hc-on-accent);font-size:10px;padding:2px 6px;border-radius:3px;font-weight:700;">error</span>
            @else
              <span style="background:var(--hc-accent);color:var(--hc-on-accent);font-size:10px;padding:2px 6px;border-radius:3px;font-weight:700;">ok</span>
            @endif
          </td>
          <td style="padding:7px 10px;color:{{ ($log->duration_ms ?? 0) > 10000 ? 'var(--hc-tone-highlight)' : 'var(--hc-muted)' }};white-space:nowrap;">{{ $log->duration_ms ? number_format($log->duration_ms) . 'ms' : '—' }}</td>
          <td style="padding:7px 10px;font-family:monospace;">
            {{ $log->cost_usd > 0 ? '$'.number_format($log->cost_usd,5) : '—' }}
            <br><small>{{ $log->input_tokens }}↑ {{ $log->output_tokens }}↓</small>
          </td>
          <td style="padding:7px 10px;text-align:center;white-space:nowrap;">
            <button class="btn btn-xs btn-default"
              data-hbt-detail="{{ $log->id }}"
              title="Expand">
              <i class="glyphicon glyphicon-expand"></i>
            </button>
            <button class="btn btn-xs btn-default" title="Copy to clipboard"
              data-hbt-copy="{{ $log->id }}">
              <i class="glyphicon glyphicon-copy"></i>
            </button>
            <textarea id="hbt-clog-clip-{{ $log->id }}" style="position:absolute;left:-9999px;">{{ $log->clipText }}</textarea>
          </td>
        </tr>
        @if($log->isError && $log->error_message)
        <tr style="background:var(--hc-surface-alt);border-bottom:1px solid var(--hc-border);">
          <td colspan="9" style="padding:4px 10px 6px 28px;color:var(--hc-accent);font-size:12px;">
            <i class="glyphicon glyphicon-exclamation-sign" style="margin-right:4px;"></i>
            <strong>Error:</strong> {{ $log->error_message }}
          </td>
        </tr>
        @endif
        <tr id="hbt-clog-det-{{ $log->id }}" style="display:none;">
          <td colspan="9" style="padding:0;background:var(--hc-surface);">
            <div style="padding:12px 14px;border-top:2px solid {{ $log->isError ? 'var(--hc-tone-highlight)' : 'var(--hc-accent)' }};">
              <div style="font-size:11px;color:var(--hc-muted);margin-bottom:8px;">
                <strong>IP:</strong> {{ $log->client_ip ?? '—' }} &nbsp;·&nbsp;
                <strong>API:</strong> <code style="font-size:11px;">{{ $log->api_url ?? '—' }}</code> &nbsp;·&nbsp;
                <strong>Page:</strong> <span style="word-break:break-all;">{{ $log->page_url ?? '—' }}</span>
              </div>
              <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                <div>
                  <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:var(--hc-muted);margin-bottom:4px;">Request Payload</div>
                  <pre style="background:var(--hc-surface-alt);color:var(--hc-muted);padding:10px;border-radius:4px;font-size:11px;max-height:250px;overflow:auto;margin:0;white-space:pre-wrap;word-break:break-all;">{{ $log->request_json ?: '(empty)' }}</pre>
                </div>
                <div>
                  <div style="font-size:10px;font-weight:700;text-transform:uppercase;letter-spacing:.5px;color:{{ $log->isError ? 'var(--hc-tone-highlight)' : 'var(--hc-muted)' }};margin-bottom:4px;">Response JSON {{ $log->isError ? '⚠ ERROR' : '' }}</div>
                  <pre style="background:var(--hc-surface-alt);color:{{ $log->isError ? 'var(--hc-tone-highlight)' : 'var(--hc-border)' }};padding:10px;border-radius:4px;font-size:11px;max-height:250px;overflow:auto;margin:0;white-space:pre-wrap;word-break:break-all;">{{ $log->responseFormatted }}</pre>
                </div>
              </div>
            </div>
          </td>
        </tr>
        @endforeach
      </tbody>
    </table>
    </div>
  </div>
</div>
