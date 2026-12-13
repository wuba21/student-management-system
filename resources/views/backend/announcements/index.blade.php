@extends('backend.layouts.master')

@section('pageTitle') School Announcements &amp; Circulars @endsection

@section('pageContent')
<section class="content-header">
    <h1>School Announcements <small>Notice Board &amp; SMS Broadcast</small></h1>
</section>
<section class="content">
    <div class="row">
        <div class="col-md-5">
            <div class="box box-info">
                <div class="box-header with-border"><h3 class="box-title">Publish Announcement</h3></div>
                <form novalidate class="validate-form" action="{{ route('announcements.store') }}" method="POST">
                    @csrf
                    <div class="box-body">
                        <div class="form-group">
                            <label>Title <span class="text-danger">*</span></label>
                            <input type="text" name="title" class="form-control" required maxlength="200">
                            <span class="text-danger">{{ $errors->first('title') }}</span>
                        </div>
                        <div class="form-group">
                            <label>Target Audience <span class="text-danger">*</span></label>
                            {!! Form::select('audience', $audiences, 'ALL', ['id' => 'ann_audience', 'class' => 'form-control', 'required' => true]) !!}
                            <span class="text-danger">{{ $errors->first('audience') }}</span>
                        </div>
                        <div class="form-group" id="ann_class_wrap" style="display:none;">
                            <label>Select Grade <span class="text-danger">*</span></label>
                            {!! Form::select('class_id', ['' => 'Select grade'] + $classes->toArray(), null, ['id' => 'ann_class_id', 'class' => 'form-control']) !!}
                            <span class="text-danger">{{ $errors->first('class_id') }}</span>
                        </div>
                        <div class="form-group">
                            <label>Message <span class="text-danger">*</span></label>
                            <textarea name="body" class="form-control" rows="5" required maxlength="4000"></textarea>
                            <span class="text-danger">{{ $errors->first('body') }}</span>
                        </div>
                        <div class="form-group">
                            <label>Expires On (Optional)</label>
                            <input type="date" name="expires_at" class="form-control">
                        </div>
                        <div class="checkbox">
                            <label><input type="checkbox" class="dont-style" name="send_sms" value="1"> Also broadcast via Twilio SMS (if gateway enabled)</label>
                        </div>
                    </div>
                    <div class="box-footer">
                        <button type="submit" class="btn btn-info pull-right"><i class="fa fa-bullhorn"></i> Publish Notice</button>
                    </div>
                </form>
            </div>
        </div>
        <div class="col-md-7">
            <div class="box box-primary">
                <div class="box-header with-border"><h3 class="box-title">Published Notices</h3></div>
                <div class="box-body table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Audience</th>
                                <th>Published</th>
                                <th>SMS</th>
                                <th width="60">Delete</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($announcements as $ann)
                                <tr>
                                    <td><strong>{{ $ann->title }}</strong><br><small>{{ \Illuminate\Support\Str::limit($ann->body, 110) }}</small></td>
                                    <td><span class="label label-info">{{ $ann->audience }}</span> {{ $ann->classInfo ? '('.$ann->classInfo->name.')' : '' }}</td>
                                    <td>{{ $ann->published_at ? $ann->published_at->format('Y-m-d') : '-' }}</td>
                                    <td>{{ $ann->sms_sent_count }}</td>
                                    <td>
                                        <form action="{{ route('announcements.destroy', $ann->id) }}" method="POST" onsubmit="return confirm('Delete announcement?');">
                                            @csrf
                                            <button type="submit" class="btn btn-danger btn-xs"><i class="fa fa-trash"></i></button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted">No announcements published yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                    <div class="text-right">{{ $announcements->links() }}</div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

@section('extraScript')
<script type="text/javascript">
    $(document).ready(function () {
        Generic.initCommonPageJS();
        $('#ann_audience').on('change', function () {
            var isClass = this.value === 'CLASS';
            $('#ann_class_wrap').toggle(isClass);
            $('#ann_class_id').prop('required', isClass);
            if (!isClass) {
                $('#ann_class_id').val('');
            }
        });
    });
</script>
@endsection
