@extends('backend.layouts.master')

@section('pageTitle') @lang('backend.mail_sms_templates') @endsection

@section('pageContent')
    <section class="content-header">
        <h1>
            @lang('backend.mail_sms_templates')
            <small>Bilingual English &amp; Amharic Alert Templates</small>
        </h1>
        <ol class="breadcrumb">
            <li><a href="{{ URL::route('user.dashboard') }}"><i class="fa fa-dashboard"></i> @lang('backend.dashboard')</a></li>
            <li class="active">@lang('backend.mail_sms_templates')</li>
        </ol>
    </section>

    <section class="content">
        <div class="callout callout-info">
            <h4>How Notification Templates Work</h4>
            <p>Choose English, Amharic, or Both languages for automated SMS &amp; system alerts (Absence, ETB Fee Receipt, Announcements). Variables inside curly braces such as <code>{student_name}</code> and <code>{amount}</code> are replaced automatically when alerts are dispatched.</p>
        </div>

        @foreach($templates as $template)
            @php
                $preview = $service->render($template->template_key, $sampleVariables);
            @endphp
            <div class="box box-primary">
                <div class="box-header with-border">
                    <h3 class="box-title">
                        <strong>{{ $template->name }}</strong>
                        <small class="label label-default" style="margin-left:8px;">{{ $template->template_key }}</small>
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
                <form novalidate class="validate-form" method="post" action="{{ URL::route('settings.templates_update', $template->id) }}">
                    @csrf
                    <div class="box-body">
                        <div class="row">
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Channel</label>
                                    <select name="channel" class="form-control">
                                        @foreach(['SMS' => 'SMS', 'EMAIL' => 'Email', 'BOTH' => 'SMS & Email'] as $cKey => $cLabel)
                                            <option value="{{ $cKey }}" @if($template->channel === $cKey) selected @endif>{{ $cLabel }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label>Outgoing Language</label>
                                    <select name="preferred_language" class="form-control">
                                        <option value="en" @if($template->preferred_language === 'en') selected @endif>English Only</option>
                                        <option value="am" @if($template->preferred_language === 'am') selected @endif>Amharic Only (አማርኛ)</option>
                                        <option value="both" @if($template->preferred_language === 'both') selected @endif>Bilingual (English + አማርኛ)</option>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Email Subject</label>
                                    <input type="text" name="email_subject" class="form-control" value="{{ $template->email_subject }}" maxlength="200">
                                </div>
                            </div>
                            <div class="col-md-2" style="padding-top: 28px;">
                                <label>
                                    <input type="checkbox" name="is_active" value="1" @if($template->is_active) checked @endif> Active
                                </label>
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Message Body (English) <span class="text-danger">*</span></label>
                                    <textarea name="body_en" rows="3" class="form-control" required maxlength="1000">{{ $template->body_en }}</textarea>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label>Message Body (Amharic / አማርኛ)</label>
                                    <textarea name="body_am" rows="3" class="form-control" maxlength="1000">{{ $template->body_am }}</textarea>
                                </div>
                            </div>
                        </div>

                        <p class="help-block">
                            <strong>Placeholders:</strong> <code>{{ $template->available_variables }}</code>
                        </p>
                        <div class="well well-sm" style="margin-bottom:0;">
                            <strong>Live Sample Preview:</strong>
                            @if($preview === null)
                                <span class="text-danger">Disabled (this notification will not be sent via SMS).</span>
                            @else
                                <span>{{ $preview }}</span>
                            @endif
                        </div>
                    </div>
                    <div class="box-footer">
                        <button type="submit" class="btn btn-info pull-right"><i class="fa fa-save"></i> Save Template</button>
                    </div>
                </form>
            </div>
        @endforeach
    </section>
@endsection
