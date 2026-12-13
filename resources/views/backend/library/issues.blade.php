@extends('backend.layouts.master')

@section('pageTitle') Library Book Issue &amp; Return @endsection

@section('pageContent')
<section class="content-header">
    <h1>Book Issues &amp; Returns <small>Circulation &amp; Overdue Fines (ETB)</small></h1>
</section>
<section class="content">
    <div class="row">
        <div class="col-md-4">
            <div class="box box-info">
                <div class="box-header with-border"><h3 class="box-title">Issue a Book</h3></div>
                <form novalidate class="validate-form" action="{{ route('library.issue_store') }}" method="POST">
                    @csrf
                    <div class="box-body">
                        <div class="form-group">
                            <label>Book <span class="text-danger">*</span></label>
                            <select name="book_id" class="form-control select2" required>
                                <option value="">Select book</option>
                                @foreach($books as $book)
                                    <option value="{{ $book->id }}">
                                        {{ $book->title }} (Avail: {{ optional($book->stock)->quantity ?? 0 }})
                                    </option>
                                @endforeach
                            </select>
                            <span class="text-danger">{{ $errors->first('book_id') }}</span>
                        </div>
                        <div class="form-group">
                            <label>Borrower Type <span class="text-danger">*</span></label>
                            <select name="borrower_type" id="borrower_type" class="form-control" required>
                                <option value="STUDENT">Student</option>
                                <option value="EMPLOYEE">Teacher / Staff</option>
                            </select>
                            <span class="text-danger">{{ $errors->first('borrower_type') }}</span>
                        </div>
                        <div class="form-group" id="student_wrap">
                            <label>Student <span class="text-danger">*</span></label>
                            <select name="student_id" id="issue_student_id" class="form-control select2" required>
                                <option value="">Select student</option>
                                @foreach($students as $st)
                                    <option value="{{ $st->id }}">{{ $st->name }} {{ $st->student_code ? '('.$st->student_code.')' : '' }}</option>
                                @endforeach
                            </select>
                            <span class="text-danger">{{ $errors->first('student_id') }}</span>
                        </div>
                        <div class="form-group" id="employee_wrap" style="display:none;">
                            <label>Teacher / Employee <span class="text-danger">*</span></label>
                            <select name="employee_id" id="issue_employee_id" class="form-control select2">
                                <option value="">Select employee</option>
                                @foreach($employees as $emp)
                                    <option value="{{ $emp->id }}">{{ $emp->name }} {{ $emp->id_card ? '('.$emp->id_card.')' : '' }}</option>
                                @endforeach
                            </select>
                            <span class="text-danger">{{ $errors->first('employee_id') }}</span>
                        </div>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Qty <span class="text-danger">*</span></label>
                                    <input type="number" min="1" name="quantity" class="form-control" value="1" required>
                                    <span class="text-danger">{{ $errors->first('quantity') }}</span>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Issue Date <span class="text-danger">*</span></label>
                                    <input type="date" name="issue_date" class="form-control" value="{{ now()->format('Y-m-d') }}" required>
                                    <span class="text-danger">{{ $errors->first('issue_date') }}</span>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label>Due Date <span class="text-danger">*</span></label>
                                    <input type="date" name="due_date" class="form-control" value="{{ now()->addDays(14)->format('Y-m-d') }}" required>
                                    <span class="text-danger">{{ $errors->first('due_date') }}</span>
                                </div>
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Notes</label>
                            <input type="text" name="notes" class="form-control" maxlength="500">
                        </div>
                    </div>
                    <div class="box-footer">
                        <button type="submit" class="btn btn-info pull-right"><i class="fa fa-book"></i> Issue Book</button>
                    </div>
                </form>
            </div>
        </div>
        <div class="col-md-8">
            <div class="box box-primary">
                <div class="box-header with-border">
                    <h3 class="box-title">Circulation Records</h3>
                    <div class="btn-group pull-right">
                        <a href="{{ route('library.issues', ['filter' => 'issued']) }}" class="btn btn-xs {{ $filter === 'issued' ? 'btn-primary' : 'btn-default' }}">Issued</a>
                        <a href="{{ route('library.issues', ['filter' => 'overdue']) }}" class="btn btn-xs {{ $filter === 'overdue' ? 'btn-danger' : 'btn-default' }}">Overdue</a>
                        <a href="{{ route('library.issues', ['filter' => 'returned']) }}" class="btn btn-xs {{ $filter === 'returned' ? 'btn-success' : 'btn-default' }}">Returned</a>
                    </div>
                </div>
                <div class="box-body table-responsive">
                    <table class="table table-bordered table-striped">
                        <thead>
                            <tr>
                                <th>Book</th>
                                <th>Borrower</th>
                                <th>Qty</th>
                                <th>Issued / Due</th>
                                <th>Status</th>
                                <th>Fine (ETB)</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($issues as $issue)
                                <tr>
                                    <td>{{ optional($issue->book)->title }}</td>
                                    <td>
                                        @if($issue->borrower_type === 'STUDENT')
                                            <span class="label label-info">Student</span> {{ optional($issue->student)->name }}
                                        @else
                                            <span class="label label-warning">Staff</span> {{ optional($issue->employee)->name }}
                                        @endif
                                    </td>
                                    <td>{{ $issue->quantity }}</td>
                                    <td>
                                        {{ $issue->issue_date ? $issue->issue_date->format('Y-m-d') : '' }} <br>
                                        <small class="{{ ($issue->status === '0' && $issue->due_date && $issue->due_date->isPast()) ? 'text-danger' : 'text-muted' }}">
                                            Due: {{ $issue->due_date ? $issue->due_date->format('Y-m-d') : '' }}
                                        </small>
                                    </td>
                                    <td>
                                        {!! $issue->status === '1'
                                            ? '<span class="label label-success">Returned ('.optional($issue->return_date)->format('Y-m-d').')</span>'
                                            : '<span class="label label-warning">Issued</span>' !!}
                                    </td>
                                    <td>{{ number_format($issue->fine_amount, 2) }}</td>
                                    <td>
                                        @if($issue->status === '0')
                                            <form action="{{ route('library.return_book', $issue->id) }}" method="POST" onsubmit="return confirm('Mark this book as returned?');">
                                                @csrf
                                                <button type="submit" class="btn btn-success btn-xs"><i class="fa fa-check"></i> Return</button>
                                            </form>
                                        @else
                                            -
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="text-center text-muted">No circulation records matching this filter.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                    <div class="text-right">{{ $issues->appends(request()->query())->links() }}</div>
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
        $('#borrower_type').on('change', function () {
            var isStudent = this.value === 'STUDENT';
            $('#student_wrap').toggle(isStudent);
            $('#employee_wrap').toggle(!isStudent);
            $('#issue_student_id').prop('required', isStudent);
            $('#issue_employee_id').prop('required', !isStudent);
            if (isStudent) {
                $('#issue_employee_id').val('').trigger('change');
            } else {
                $('#issue_student_id').val('').trigger('change');
            }
        });
    });
</script>
@endsection
