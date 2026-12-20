@extends('backend.layouts.master')

@section('pageTitle') @lang('backend.mail_sms_templates') @endsection

@section('extraStyle')
    <style>
        .tpl-summary-box .small-box {
            border-radius: 6px;
            margin-bottom: 18px;
        }
        .tpl-sidebar-list {
            margin: 0;
            padding: 0;
            list-style: none;
        }
        .tpl-sidebar-list li > a {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px 14px;
            border-bottom: 1px solid #f1f5f9;
            color: #334155;
            transition: background 0.15s ease, border-left-color 0.15s ease;
            border-left: 3px solid transparent;
        }
        .tpl-sidebar-list li > a:hover {
            background: #f8fafc;
            color: #0f172a;
        }
        .tpl-sidebar-list li.active > a {
            background: #eff6ff;
            border-left-color: #3c8dbc;
            color: #1e3a8a;
            font-weight: 600;
        }
        .tpl-item-title {
            display: block;
            font-size: 13.5px;
            line-height: 1.3;
        }
        .tpl-item-meta {
            display: block;
            font-size: 11px;
            color: #64748b;
            margin-top: 3px;
            font-weight: normal;
        }
        .tpl-var-chip {
            display: inline-block;
            background: #eef2ff;
            color: #1e40af;
            border: 1px solid #c7d2fe;
            border-radius: 4px;
            padding: 3px 8px;
            margin: 2px 4px 2px 0;
            font-size: 12px;
            font-family: monospace;
            cursor: pointer;
        }
        .tpl-var-chip:hover {
            background: #dbeafe;
            border-color: #93c5fd;
        }
        .tpl-preview-card {
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            border-left: 4px solid #00a65a;
            border-radius: 4px;
            padding: 12px 14px;
            margin-top: 8px;
        }
        .tpl-preview-card.is-disabled {
            border-left-color: #dd4b39;
            background: #fef2f2;
        }
        .tpl-preview-phone {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 10px 12px;
            margin-top: 6px;
            font-size: 13px;
            line-height: 1.5;
            color: #0f172a;
        }
    </style>
@endsection

@section('pageContent')
    @php
        $totalCount = $templates->count();
        $activeCount = $templates->where('is_active', true)->count();
        $bilingualCount = $templates->whereIn('preferred_language', ['am', 'both'])->count();
        $activeTemplateId = (int) session('active_template_id', optional($templates->first())->id);
        if (!$templates->contains('id', $activeTemplateId)) {
            $activeTemplateId = (int) optional($templates->first())->id;
        }
        $langLabels = ['en' => 'EN', 'am' => 'አማ', 'both' => 'EN + አማ'];
    @endphp

    <section class="content-header">
        <h1>
            @lang('backend.mail_sms_templates')
            <small>Bilingual English &amp; Amharic Alert Studio</small>
        </h1>
        <ol class="breadcrumb">
            <li><a href="{{ URL::route('user.dashboard') }}"><i class="fa fa-dashboard"></i> @lang('backend.dashboard')</a></li>
            <li class="active">@lang('backend.mail_sms_templates')</li>
        </ol>
    </section>

    <section class="content">
        {{-- Dashboard Summary Cards --}}
        <div class="row tpl-summary-box">
            <div class="col-lg-3 col-xs-6">
                <div class="small-box bg-aqua">
                    <div class="inner">
                        <h3>{{ $totalCount }}</h3>
                        <p>Total Templates</p>
                    </div>
                    <div class="icon"><i class="fa fa-envelope-o"></i></div>
                    <span class="small-box-footer">School Alert Workflows</span>
                </div>
            </div>
            <div class="col-lg-3 col-xs-6">
                <div class="small-box bg-green">
                    <div class="inner">
                        <h3>{{ $activeCount }}</h3>
                        <p>Active Templates</p>
                    </div>
                    <div class="icon"><i class="fa fa-check-circle"></i></div>
                    <span class="small-box-footer">{{ $totalCount - $activeCount }} Paused</span>
                </div>
            </div>
            <div class="col-lg-3 col-xs-6">
                <div class="small-box bg-purple">
                    <div class="inner">
                        <h3>{{ $bilingualCount }}</h3>
                        <p>Amharic / Bilingual</p>
                    </div>
                    <div class="icon"><i class="fa fa-language"></i></div>
                    <span class="small-box-footer">English &amp; አማርኛ Ready</span>
                </div>
            </div>
            <div class="col-lg-3 col-xs-6">
                <div class="small-box {{ !empty($smsConfigured) ? 'bg-teal' : 'bg-yellow' }}">
                    <div class="inner">
                        <h3 style="font-size: 22px; margin: 8px 0;">{{ !empty($smsConfigured) ? 'LIVE SMS' : 'SETUP' }}</h3>
                        <p>{{ $smsProviderLabel ?? 'SMS Gateway' }}</p>
                    </div>
                    <div class="icon"><i class="fa fa-commenting-o"></i></div>
                    <a href="{{ URL::route('settings.sms_gateway') }}" class="small-box-footer">
                        Configure SMS Gateway <i class="fa fa-arrow-circle-right"></i>
                    </a>
                </div>
            </div>
        </div>

        {{-- Master-Detail Template Studio --}}
        <div class="row">
            {{-- Left Template Directory --}}
            <div class="col-md-4">
                <div class="box box-primary">
                    <div class="box-header with-border">
                        <h3 class="box-title"><i class="fa fa-list"></i> Alert Categories</h3>
                    </div>
                    <div class="box-body no-padding">
                        <ul class="nav nav-stacked tpl-sidebar-list" role="tablist">
                            @foreach($templates as $template)
                                <li class="{{ (int) $template->id === $activeTemplateId ? 'active' : '' }}">
                                    <a href="#tpl-pane-{{ $template->id }}" data-toggle="tab" class="tpl-nav-link" data-tpl-id="{{ $template->id }}">
                                        <div>
                                            <span class="tpl-item-title">{{ $template->name }}</span>
                                            <span class="tpl-item-meta">
                                                <code>{{ $template->template_key }}</code>
                                                &middot; {{ $template->channel }}
                                                &middot; {{ $langLabels[$template->preferred_language] ?? 'EN' }}
                                            </span>
                                        </div>
                                        @if($template->is_active)
                                            <span class="label label-success">Active</span>
                                        @else
                                            <span class="label label-default">Paused</span>
                                        @endif
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                    <div class="box-footer text-muted" style="font-size: 12px;">
                        <i class="fa fa-info-circle"></i> Click any category on the left to edit wording, language, and live preview.
                    </div>
                </div>
            </div>

            {{-- Right Active Editor --}}
            <div class="col-md-8">
                <div class="tab-content">
                    @foreach($templates as $template)
                        @php
                            $preview = $service->render($template->template_key, $sampleVariables);
                            $vars = array_values(array_filter(array_map('trim', explode(',', (string) $template->available_variables))));
                        @endphp
                        <div class="tab-pane {{ (int) $template->id === $activeTemplateId ? 'active' : '' }}" id="tpl-pane-{{ $template->id }}">
                            <div class="box box-info">
                                <div class="box-header with-border">
                                    <h3 class="box-title">
                                        <i class="fa fa-pencil-square-o"></i> {{ $template->name }}
                                        <small class="label label-primary" style="margin-left: 6px;">{{ $template->template_key }}</small>
                                    </h3>
                                    <div class="box-tools pull-right">
                                        <form method="post" action="{{ URL::route('settings.templates_reset', $template->id) }}" style="display:inline-block;">
                                            @csrf
                                            <button type="submit" class="btn btn-default btn-xs" title="Restore Ethiopian default wording">
                                                <i class="fa fa-undo"></i> Restore Default
                                            </button>
                                        </form>
                                    </div>
                                </div>

                                <form novalidate class="validate-form tpl-editor-form" method="post" action="{{ URL::route('settings.templates_update', $template->id) }}" data-tpl-id="{{ $template->id }}">
                                    @csrf
                                    <div class="box-body">
                                        <div class="row">
                                            <div class="col-md-4">
                                                <div class="form-group">
                                                    <label>Delivery Channel</label>
                                                    <select name="channel" class="form-control">
                                                        @foreach(['SMS' => 'SMS', 'EMAIL' => 'Email', 'BOTH' => 'SMS & Email'] as $cKey => $cLabel)
                                                            <option value="{{ $cKey }}" @if($template->channel === $cKey) selected @endif>{{ $cLabel }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="col-md-5">
                                                <div class="form-group">
                                                    <label>Outgoing Language</label>
                                                    <select name="preferred_language" class="form-control tpl-lang-select">
                                                        <option value="en" @if($template->preferred_language === 'en') selected @endif>English Only</option>
                                                        <option value="am" @if($template->preferred_language === 'am') selected @endif>Amharic Only (አማርኛ)</option>
                                                        <option value="both" @if($template->preferred_language === 'both') selected @endif>Bilingual (English + አማርኛ)</option>
                                                    </select>
                                                </div>
                                            </div>
                                            <div class="col-md-3" style="padding-top: 26px;">
                                                <label style="cursor: pointer;">
                                                    <input type="checkbox" name="is_active" value="1" class="tpl-active-toggle" @if($template->is_active) checked @endif>
                                                    <span>Template Active</span>
                                                </label>
                                            </div>
                                        </div>

                                        <div class="form-group">
                                            <label>Email Subject</label>
                                            <input type="text" name="email_subject" class="form-control" value="{{ $template->email_subject }}" maxlength="200" placeholder="Email subject line">
                                        </div>

                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label>Message Body (English) <span class="text-danger">*</span></label>
                                                    <textarea name="body_en" rows="4" class="form-control tpl-body-en tpl-focus-target" required maxlength="1000">{{ $template->body_en }}</textarea>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label>Message Body (Amharic / አማርኛ)</label>
                                                    <textarea name="body_am" rows="4" class="form-control tpl-body-am tpl-focus-target" maxlength="1000">{{ $template->body_am }}</textarea>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="form-group">
                                            <label>Available Variables <small class="text-muted">(click any variable to insert into the focused message box)</small></label>
                                            <div>
                                                @foreach($vars as $varToken)
                                                    <span class="tpl-var-chip" data-token="{{ $varToken }}">{{ $varToken }}</span>
                                                @endforeach
                                            </div>
                                        </div>

                                        <div class="tpl-preview-card {{ $preview === null ? 'is-disabled' : '' }}">
                                            <strong><i class="fa fa-mobile"></i> Live Sample Preview:</strong>
                                            <div class="tpl-preview-phone">
                                                @if($preview === null)
                                                    <span class="text-danger">Paused — this automated SMS alert is currently disabled.</span>
                                                @else
                                                    {{ $preview }}
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                    <div class="box-footer">
                                        <span class="text-muted" style="line-height: 30px; font-size: 12px;">
                                            Last updated: {{ optional($template->updated_at)->format('d/m/Y h:i A') ?: 'Default' }}
                                        </span>
                                        <button type="submit" class="btn btn-primary pull-right">
                                            <i class="fa fa-save"></i> Save Changes
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>
@endsection

@section('extraScript')
    <script type="text/javascript">
        $(document).ready(function () {
            var sampleVariables = @json($sampleVariables);
            var activeTextarea = null;

            $('.tpl-focus-target').on('focus', function () {
                activeTextarea = this;
            });

            $('.tpl-var-chip').on('click', function () {
                var token = $(this).data('token');
                var $pane = $(this).closest('.tab-pane');
                var target = activeTextarea && $.contains($pane[0], activeTextarea)
                    ? activeTextarea
                    : $pane.find('.tpl-body-en')[0];
                if (!target) {
                    return;
                }
                var start = target.selectionStart || target.value.length;
                var end = target.selectionEnd || target.value.length;
                var val = target.value;
                target.value = val.slice(0, start) + token + val.slice(end);
                target.focus();
                if (target.setSelectionRange) {
                    var pos = start + token.length;
                    target.setSelectionRange(pos, pos);
                }
                $(target).trigger('input');
            });

            function interpolateSample(text) {
                var out = text || '';
                Object.keys(sampleVariables).forEach(function (k) {
                    var token = '{' + k + '}';
                    out = out.split(token).join(sampleVariables[k]);
                });
                return out;
            }

            function refreshPreview($form) {
                var active = $form.find('.tpl-active-toggle').is(':checked');
                var lang = $form.find('.tpl-lang-select').val();
                var bodyEn = $.trim($form.find('.tpl-body-en').val());
                var bodyAm = $.trim($form.find('.tpl-body-am').val());
                var $card = $form.find('.tpl-preview-card');
                var $phone = $form.find('.tpl-preview-phone');

                if (!active) {
                    $card.addClass('is-disabled');
                    $phone.html('<span class="text-danger">Paused — this automated SMS alert is currently disabled.</span>');
                    return;
                }

                $card.removeClass('is-disabled');
                var raw = bodyEn;
                if (lang === 'both' && bodyAm !== '') {
                    raw = bodyEn + ' / ' + bodyAm;
                } else if (lang === 'am' && bodyAm !== '') {
                    raw = bodyAm;
                }
                $phone.text(interpolateSample(raw));
            }

            $('.tpl-editor-form').on('input change', '.tpl-body-en, .tpl-body-am, .tpl-lang-select, .tpl-active-toggle', function () {
                refreshPreview($(this).closest('.tpl-editor-form'));
            });
        });
    </script>
@endsection
