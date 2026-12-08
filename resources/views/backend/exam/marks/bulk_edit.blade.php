@extends('backend.layouts.master')

@section('pageTitle') Bulk Marks @endsection

@section('pageContent')
    <section class="content-header">
        <h1>Marks <small>Bulk Update</small></h1>
        <ol class="breadcrumb">
            <li><a href="{{URL::route('user.dashboard')}}"><i class="fa fa-dashboard"></i> Dashboard</a></li>
            <li><a href="{{URL::route('marks.index')}}">Marks</a></li>
            <li class="active">Bulk Update</li>
        </ol>
    </section>
    <section class="content">
        <div class="box box-info">
            <div class="box-body">
                <form method="post" action="{{URL::route('marks.index')}}">
                    @csrf
                    <input type="hidden" name="for_what" value="update_all">
                    <input type="hidden" name="class_id" value="{{$examRule->class_id}}">
                    <input type="hidden" name="section_id" value="{{$marks->first()->section_id}}">
                    <input type="hidden" name="subject_id" value="{{$examRule->subject_id}}">
                    <input type="hidden" name="exam_id" value="{{$examRule->exam_id}}">
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <th>Student</th>
                                    <th>Registration</th>
                                    <th>Roll</th>
                                    <th>Total Marks</th>
                                    <th>Grade</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($marks as $mark)
                                    <tr>
                                        <td>{{$mark->student->info->name}}</td>
                                        <td>{{$mark->student->regi_no}}</td>
                                        <td>{{$mark->student->roll_no}}</td>
                                        <td>{{$mark->total_marks}}</td>
                                        <td>{{$mark->grade}}</td>
                                        <td>{{$mark->present == 0 ? 'Absent' : 'Present'}}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <button type="submit" class="btn btn-info pull-right">Recalculate All Marks</button>
                </form>
            </div>
        </div>
    </section>
@endsection
