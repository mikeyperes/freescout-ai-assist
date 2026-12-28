{{-- admin templates_manager presentation. --}}
@extends('layouts.app')

@section('title', 'AI Templates')

@section('content')
@include('hexawebaiassist::theme')
<div class="hc-ui container" style="max-width:1000px;padding:20px;">

    <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;">
        <h2 style="margin:0;font-size:22px;color:var(--hc-text);">
            <i class="glyphicon glyphicon-list-alt" style="margin-right:8px;color:var(--hc-muted);"></i>
            AI Templates
            <small style="font-size:13px;color:var(--hc-muted);margin-left:8px;">Used by {{ implode(' & ', array_column($providers, 'label')) }}</small>
        </h2>
        <div style="display:flex;gap:8px;">
            @foreach($providers as $provider)
              @if($provider['external'])
                <a href="{{ $provider['url'] }}" class="btn btn-default btn-sm">
                  <i class="glyphicon glyphicon-{{ $provider['icon'] }}"></i> {{ $provider['label'] }} Settings
                </a>
              @endif
            @endforeach
            @if($integratedUrl)
              <a href="{{ $integratedUrl }}">Provider settings</a>
            @endif
        </div>
    </div>

    @if(session('flash_success_floating'))
        <div class="alert alert-success">{{ session('flash_success_floating') }}</div>
    @endif
    @if(session('flash_error_floating'))
        <div class="alert alert-danger">{{ session('flash_error_floating') }}</div>
    @endif

    <div class="panel panel-default">
        <div class="panel-heading"><strong>All Templates</strong>
            <small style="color:var(--hc-muted);margin-left:8px;">Built-in templates are locked. Add your own below.</small>
        </div>
        <div class="panel-body" style="padding:0;">
            @if($templates->isEmpty())
                <div style="padding:20px;color:var(--hc-muted);text-align:center;">No templates found.</div>
            @else
            <table class="table table-hover" style="margin:0;font-size:13px;">
                <thead>
                    <tr style="background:var(--hc-surface-alt);">
                        <th style="width:200px;">Name</th>
                        <th>Description</th>
                        <th style="width:80px;text-align:center;">Type</th>
                        <th style="width:100px;text-align:center;">Scope</th>
                        <th style="width:130px;text-align:center;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($templates as $tpl)
                    <tr style="{{ $tpl->is_builtin ? 'background:var(--hc-surface);color:var(--hc-muted);' : '' }}" id="tpl-row-{{ $tpl->id }}">
                        <td>
                            @if($tpl->is_builtin)
                                <i class="glyphicon glyphicon-lock" style="color:var(--hc-muted);margin-right:4px;"></i>
                            @endif
                            {{ $tpl->name }}
                        </td>
                        <td style="color:var(--hc-muted);font-size:12px;">{{ $tpl->description ?: '—' }}</td>
                        <td style="text-align:center;">
                            @if($tpl->is_builtin)
                                <span class="label label-default">Built-in</span>
                            @else
                                <span class="label label-info">Custom</span>
                            @endif
                        </td>
                        <td style="text-align:center;">
                            @if(isset($tpl->scope) && $tpl->scope === 'admin')
                                <span class="label label-warning" title="Only visible to admins">Admin only</span>
                            @else
                                <span class="label label-success" title="Visible to all users">All users</span>
                            @endif
                        </td>
                        <td style="text-align:center;">
                            @if(!$tpl->is_builtin)
                                <button type="button" class="btn btn-xs btn-default hbt-edit-btn" data-id="{{ $tpl->id }}">
                                    <i class="glyphicon glyphicon-pencil"></i> Edit
                                </button>
                                <form method="POST" action="{{ route('hexaweb.ai.templates.delete') }}" style="display:inline;"
                                      onsubmit="return confirm('Delete this template?');">
                                    {{ csrf_field() }}
                                    <input type="hidden" name="id" value="{{ $tpl->id }}">
                                    <button type="submit" class="btn btn-xs btn-danger">
                                        <i class="glyphicon glyphicon-trash"></i>
                                    </button>
                                </form>
                            @else
                                <span style="color:var(--hc-muted);font-size:12px;">—</span>
                            @endif
                        </td>
                    </tr>
                    @if(!$tpl->is_builtin)
                    <tr id="tpl-edit-{{ $tpl->id }}" style="display:none;background:var(--hc-surface-alt);">
                        <td colspan="5" style="padding:16px;">
                            <div id="tpl-success-{{ $tpl->id }}" style="display:none;margin-bottom:10px;" class="alert alert-success">Saved successfully.</div>
                            <form class="hbt-edit-form" data-id="{{ $tpl->id }}" method="POST" action="{{ route('hexaweb.ai.templates.save') }}">
                                {{ csrf_field() }}
                                <input type="hidden" name="id" value="{{ $tpl->id }}">
                                <div class="form-group" style="margin-bottom:8px;">
                                    <label style="font-size:12px;font-weight:600;">Name</label>
                                    <input type="text" name="name" class="form-control input-sm" value="{{ e($tpl->name) }}" required>
                                </div>
                                <div class="form-group" style="margin-bottom:8px;">
                                    <label style="font-size:12px;font-weight:600;">Description</label>
                                    <input type="text" name="description" class="form-control input-sm" value="{{ e($tpl->description) }}">
                                </div>
                                <div class="form-group" style="margin-bottom:8px;">
                                    <label style="font-size:12px;font-weight:600;">Prompt</label>
                                    <textarea name="prompt" class="form-control input-sm" style="min-height:280px;resize:vertical;" required>{{ e($tpl->prompt) }}</textarea>
                                </div>
                                <div class="form-group" style="margin-bottom:8px;">
                                    <label style="font-size:12px;font-weight:600;">AI Instructions <span style="font-weight:400;color:var(--hc-muted);">(optional)</span></label>
                                    <textarea name="instructions" class="form-control input-sm" style="min-height:100px;resize:vertical;" placeholder="Baseline instructions for this template (e.g. tone, language, constraints). Lower precedence than instructions entered in the reply panel.">{{ e($tpl->instructions ?? '') }}</textarea>
                                </div>
                                <div class="form-group" style="margin-bottom:8px;">
                                    <label style="font-size:12px;font-weight:600;">Subject Template <span style="font-weight:400;color:var(--hc-muted);">(optional)</span></label>
                                    <input type="text" name="subject_template" class="form-control input-sm" value="{{ e($tpl->subject_template ?? '') }}" placeholder="e.g. Hosting Proposal for {company_name} — {service_type}">
                                    <span class="help-block" style="font-size:11px;">Use {shortcodes} — the selected provider will resolve them from conversation context and populate the email subject automatically.</span>
                                </div>
                                <div class="form-group" style="margin-bottom:8px;">
                                    <label style="font-size:12px;font-weight:600;">Scope</label>
                                    <select name="scope" class="form-control input-sm" style="max-width:220px;">
                                        <option value="all" {{ (!isset($tpl->scope) || $tpl->scope === 'all') ? 'selected' : '' }}>All users</option>
                                        <option value="admin" {{ (isset($tpl->scope) && $tpl->scope === 'admin') ? 'selected' : '' }}>Admin only</option>
                                    </select>
                                    <span class="help-block" style="font-size:11px;">Admin only = hidden from regular users in the reply panel.</span>
                                </div>
                                <button type="submit" class="btn btn-primary btn-sm">Save</button>
                                <button type="button" class="btn btn-default btn-sm hbt-cancel-btn" data-id="{{ $tpl->id }}">Cancel</button>
                                <button type="button" class="btn btn-success btn-sm hbt-create-new-btn" style="margin-left:8px;">
                                    <i class="glyphicon glyphicon-plus"></i> Create New
                                </button>
                            </form>
                        </td>
                    </tr>
                    @endif
                    @endforeach
                </tbody>
            </table>
            @endif
        </div>
    </div>

    <div class="panel panel-default" id="hbt-add-new-panel">
        <div class="panel-heading"><strong>Add New Template</strong></div>
        <div class="panel-body">
            <form method="POST" action="{{ route('hexaweb.ai.templates.save') }}">
                {{ csrf_field() }}
                <div class="form-group">
                    <label style="font-size:13px;font-weight:600;">Name <span style="color:var(--hc-tone-highlight);">*</span></label>
                    <input type="text" name="name" class="form-control" placeholder="e.g. Billing Inquiry Response" required>
                </div>
                <div class="form-group">
                    <label style="font-size:13px;font-weight:600;">Description</label>
                    <input type="text" name="description" class="form-control" placeholder="Short description (optional)">
                </div>
                <div class="form-group">
                    <label style="font-size:13px;font-weight:600;">Prompt <span style="color:var(--hc-tone-highlight);">*</span></label>
                    <textarea name="prompt" class="form-control" style="min-height:340px;resize:vertical;"
                              placeholder="Write your prompt instructions. Conversation context will be prepended automatically if enabled." required></textarea>
                    <span class="help-block" style="font-size:12px;">Works with {{ implode(' and ', array_column($providers, 'label')) }}.</span>
                </div>
                <div class="form-group">
                    <label style="font-size:13px;font-weight:600;">AI Instructions <span style="font-weight:400;color:var(--hc-muted);">(optional)</span></label>
                    <textarea name="instructions" class="form-control" style="min-height:120px;resize:vertical;"
                              placeholder="Baseline instructions for this template (e.g. tone, language, constraints). Lower precedence than instructions entered in the reply panel."></textarea>
                    <span class="help-block" style="font-size:12px;">These are included automatically when the template is used. Instructions typed in the reply panel take priority.</span>
                </div>
                <div class="form-group">
                    <label style="font-size:13px;font-weight:600;">Subject Template <span style="font-weight:400;color:var(--hc-muted);">(optional)</span></label>
                    <input type="text" name="subject_template" class="form-control" placeholder="e.g. Hosting Proposal for {company_name} — {service_type}">
                    <span class="help-block" style="font-size:12px;">Use {shortcodes} — the selected provider will resolve them from conversation context and populate the email subject automatically when the template is applied.</span>
                    <div style="margin-top:6px;padding:8px 12px;background:var(--hc-surface-alt);border:1px solid var(--hc-border);border-radius:4px;font-size:12px;">
                        <strong style="color:var(--hc-accent);">Available shortcodes</strong>
                        <span style="color:var(--hc-muted);margin-left:6px;">(The selected provider infers these from context)</span>
                        <div style="margin-top:6px;display:flex;flex-wrap:wrap;gap:6px;">
                            @foreach(['{email_to}' => 'Recipient email address', '{customer_name}' => 'Customer full name', '{company_name}' => 'Customer company', '{service_type}' => 'Product or service discussed', '{ticket_number}' => 'Conversation / ticket number'] as $code => $hint)
                                <span style="background:var(--hc-surface);border:1px solid var(--hc-border);border-radius:3px;padding:2px 7px;color:var(--hc-accent);font-family:monospace;cursor:default;" title="{{ $hint }}">{{ $code }}</span>
                            @endforeach
                        </div>
                    </div>
                </div>
                <div class="form-group">
                    <label style="font-size:13px;font-weight:600;">Scope</label>
                    <select name="scope" class="form-control" style="max-width:260px;">
                        <option value="admin" selected>Admin only — hidden from regular users</option>
                        <option value="all">All users — visible to everyone in the reply panel</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary">
                    <i class="glyphicon glyphicon-plus"></i> Create Template
                </button>
            </form>
        </div>
    </div>

    {{ $templates->links() }}
</div>
@endsection
