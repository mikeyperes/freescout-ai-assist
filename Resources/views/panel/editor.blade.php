{{-- panel editor presentation. --}}
@include('hexawebaiassist::theme')
<style>
.hbt-panel-inner{display:flex;flex-direction:column;}
.hbt-input-section,.hbt-output-section{min-width:0;}
/* Layout A: two-column */
#hbt-ai-wrap.hbt-layout-a .hbt-layout-panel .hbt-panel-inner{flex-direction:row;align-items:stretch;}
#hbt-ai-wrap.hbt-layout-a .hbt-layout-panel .hbt-input-section{width:50%;border-right:1px solid var(--hc-border);}
#hbt-ai-wrap.hbt-layout-a .hbt-layout-panel .hbt-output-section{width:50%;}
/* Layout B: result pinned to top */
#hbt-ai-wrap.hbt-layout-b .hbt-layout-panel .hbt-output-section{order:-1;border-bottom:2px solid var(--hc-border);}
/* Summary: reserve the native customer column below the editor.
   Issue: reply_form.after can render outside the main column and overlap the sidebar.
   Solution: match the native breakpoint without relocating the hidden reply form.
   Test: PanelTest and the signed-in conversation render. */
#conv-layout #hbt-ai-wrap { padding-right:280px; }
@media(max-width:1100px){#conv-layout #hbt-ai-wrap { padding-right:0; }}
#hbt-ai-wrap, #hbt-quick-polish-modal .modal-content {color:var(--hc-text);background:var(--hc-surface)}
#hbt-ai-wrap :is(input,textarea,select), #hbt-quick-polish-modal textarea {
    color:var(--hc-text);background-color:var(--hc-surface);border-color:var(--hc-border)
}
#hbt-ai-wrap .hbt-provider-btn {border:none;padding:3px 10px;font-size:11px;font-weight:600;cursor:pointer;background:var(--hc-surface-alt);color:var(--hc-link)}
#hbt-ai-wrap .hbt-provider-btn[aria-pressed="true"] {background:var(--hc-accent);color:var(--hc-on-accent)}
#hbt-ai-wrap .hbt-provider-btn + .hbt-provider-btn {border-left:1px solid var(--hc-border)}
#hbt-ai-wrap select[data-model-for] {font-size:11px;border:1px solid var(--hc-border);border-radius:4px;padding:2px 4px}
#hbt-ai-wrap .btn-primary, #hbt-ai-wrap .btn-success, #hbt-quick-polish-modal .btn-primary {background:var(--hc-accent);border-color:var(--hc-accent);color:var(--hc-on-accent)}
</style>
<div id="hbt-ai-wrap" class="hc-ui" style="margin-top:20px;border-top:2px solid var(--hc-border);overflow:hidden;clear:both;">

  <!-- AI Assistant header -->
  <div style="display:flex;align-items:center;justify-content:space-between;padding:8px 0 6px;flex-wrap:wrap;gap:6px;">
    <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
      <span style="font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--hc-accent);">
        &#9889; AI Assistant
      </span>
      <!-- Provider toggle -->
      <div style="display:flex;border:1px solid var(--hc-border);border-radius:4px;overflow:hidden;">
        @foreach($providers as $key => $label)
          <button type="button" class="hbt-provider-btn" data-provider="{{ $key }}" aria-pressed="{{ $key === $defaultProvider ? 'true' : 'false' }}">
            {{ $key === 'claude' ? '⚡' : '■' }} {{ $label }}
          </button>
        @endforeach
      </div>
      @foreach($models as $key => $options)
        <select class="hbt-model-{{ $key }}" data-model-for="{{ $key }}" aria-label="{{ $providers[$key] }} model" style="{{ $key !== $defaultProvider ? 'display:none' : '' }}">
          @foreach($options as $value => $label)
            <option value="{{ $value }}" {{ $defaults[$key] === $value ? 'selected' : '' }}>{{ $label }}</option>
          @endforeach
        </select>
      @endforeach
    </div>
    <!-- Settings links -->
    <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
      @foreach($providers as $key => $label)
        <a href="{{ $links[$key] }}" target="_blank" style="font-size:11px;color:var(--hc-link)">{{ $label }} <i class="glyphicon glyphicon-new-window"></i></a>
      @endforeach
      <a href="{{ url('/hexaweb/ai/templates') }}" target="_blank" style="font-size:11px;color:var(--hc-muted);text-decoration:none;white-space:nowrap;">
        Templates <i class="glyphicon glyphicon-new-window" style="font-size:10px;"></i>
      </a>
      <a href="{{ url('/hexaweb/ai/settings') }}" target="_blank" style="font-size:11px;color:var(--hc-muted);text-decoration:none;white-space:nowrap;">
        Format Rules <i class="glyphicon glyphicon-new-window" style="font-size:10px;"></i>
      </a>
      <!-- Layout toggle -->
      <div style="display:flex;border:1px solid var(--hc-border);border-radius:4px;overflow:hidden;margin-left:6px;" title="Switch layout">
        <button type="button" class="hbt-layout-btn" data-layout="" style="border:none;padding:2px 7px;font-size:11px;cursor:pointer;background:var(--hc-surface-alt);color:var(--hc-text);" title="Classic">≡</button>
        <button type="button" class="hbt-layout-btn" data-layout="a" style="border:none;border-left:1px solid var(--hc-border);padding:2px 7px;font-size:11px;cursor:pointer;background:var(--hc-surface-alt);color:var(--hc-text);" title="Two-column">&#8868;</button>
        <button type="button" class="hbt-layout-btn" data-layout="b" style="border:none;border-left:1px solid var(--hc-border);padding:2px 7px;font-size:11px;cursor:pointer;background:var(--hc-surface-alt);color:var(--hc-text);" title="Result first">&#8679;</button>
      </div>
    </div>
  </div>

  @if(!$formatConfigured)
  <!-- Warning: no format rules configured -->
  <div style="margin-bottom:8px;padding:6px 12px;background:var(--hc-border);border:1px solid var(--hc-border);border-radius:4px;font-size:12px;color:var(--hc-accent);display:flex;align-items:center;gap:8px;">
    <i class="glyphicon glyphicon-warning-sign" style="color:var(--hc-accent);flex-shrink:0;"></i>
    <span><strong>Format rules not configured</strong> — AI responses will be plain text with no split commentary/email.
    <a href="{{ url('/hexaweb/ai/settings') }}" target="_blank" style="color:var(--hc-accent);margin-left:4px;">Configure structured output &#8599;</a></span>
  </div>
  @endif
  <!-- Action tabs -->
  <div style="display:flex;gap:2px;margin-bottom:-1px;">
    @if(isset($tabs['compose']))
    <button type="button" class="hbt-action-tab" data-action="compose"
      style="border:1px solid var(--hc-border);border-bottom:none;border-radius:4px 4px 0 0;padding:5px 14px;font-size:12px;font-weight:600;cursor:pointer;background:var(--hc-surface);color:var(--hc-text);">
      <i class="glyphicon glyphicon-pencil" style="margin-right:4px;font-size:11px;"></i>Compose
    </button>
    @endif
    @if(isset($tabs['templates']))
    <button type="button" class="hbt-action-tab" data-action="templates"
      style="border:1px solid var(--hc-border);border-bottom:none;border-radius:4px 4px 0 0;padding:5px 14px;font-size:12px;font-weight:600;cursor:pointer;background:var(--hc-surface-alt);color:var(--hc-muted);">
      <i class="glyphicon glyphicon-list-alt" style="margin-right:4px;font-size:11px;"></i>Templates
    </button>
    @endif
    @if(isset($tabs['polish']))
    <button type="button" class="hbt-action-tab" data-action="polish"
      style="border:1px solid var(--hc-border);border-bottom:none;border-radius:4px 4px 0 0;padding:5px 14px;font-size:12px;font-weight:600;cursor:pointer;background:var(--hc-surface-alt);color:var(--hc-muted);">
      <i class="glyphicon glyphicon-star" style="margin-right:4px;font-size:11px;"></i>Polish
    </button>
    @endif
    @if(isset($tabs['instructions']))
    <button type="button" class="hbt-action-tab" data-action="instructions"
      style="border:1px solid var(--hc-border);border-bottom:none;border-radius:4px 4px 0 0;padding:5px 14px;font-size:12px;font-weight:600;cursor:pointer;background:var(--hc-surface-alt);color:var(--hc-muted);">
      <i class="glyphicon glyphicon-info-sign" style="margin-right:4px;font-size:11px;"></i>Instructions
    </button>
    @endif
  </div>
  @foreach($tabs as $tab => $enabled)
    @include('hexawebaiassist::panel.'.$tab)
  @endforeach
</div>
<script type="text/x-hbt-data" id="hbt-ai-config">{!! $config !!}</script>
@if(isset($tabs['polish']))
  @include('hexawebaiassist::panel.quick')
@endif
