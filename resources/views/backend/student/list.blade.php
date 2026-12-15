<!-- Master page  -->
@extends('backend.layouts.master')

<!-- Page title -->
@section('pageTitle') Student @endsection
<!-- End block -->

<!-- Page body extra class -->
@section('bodyCssClass') @endsection
<!-- End block -->

<!-- BEGIN PAGE CONTENT-->
@section('pageContent')
    <!-- Section header -->
    <section class="content-header">
        <h1>
            Student
            <small>List</small>
        </h1>
        <ol class="breadcrumb">
            <li><a href="{{URL::route('user.dashboard')}}"><i class="fa fa-dashboard"></i> Dashboard</a></li>
            <li class="active">Student</li>
        </ol>
    </section>
    <!-- ./Section header -->
    <!-- Main content -->
    <section class="content">
        <div class="row">
            <div class="col-md-12">
                <div class="box box-info">
                    <div class="box-header">
                        @if(AppHelper::getInstituteCategory() == 'college')
                        <div class="col-md-3">
                        <div class="form-group has-feedback">
                                {!! Form::select('academic_year', $academic_years, $acYear , ['placeholder' => 'Pick a year...','class' => 'form-control select2', 'required' => 'true']) !!}
                            </div>
                        </div>
                        @endif
                        <div class="col-md-3">
                        <div class="form-group has-feedback">
                                {!! Form::select('class_id', $classes, $iclass , ['placeholder' => 'Pick a class...','class' => 'form-control select2', 'required' => 'true']) !!}
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group has-feedback">
                                {!! Form::select('section_id', $sections, $section_id , ['placeholder' => 'Pick a section...','class' => 'form-control select2', 'id' => 'student_list_filter', 'required' => 'true']) !!}
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-group has-feedback">
                                {!! Form::select('status', ['1' => "Active", '0' => 'Deactivate'], $status , ['class' => 'form-control select2 student_list_filter', 'required' => 'true']) !!}
                            </div>
                        </div>
                        <div class="box-tools pull-right">
                            @can('student.index')
                                <a class="btn btn-default btn-sm" href="{{ route('student.export.csv', request()->query()) }}"><i class="fa fa-file-excel-o"></i> CSV</a>
                                <a class="btn btn-default btn-sm" href="{{ route('student.export.print', request()->query()) }}"><i class="fa fa-file-pdf-o"></i> Print / PDF</a>
                            @endcan
                            @can('student.create')
                                <a class="btn btn-info btn-sm" href="{{ URL::route('student.create') }}"><i class="fa fa-plus-circle"></i> Add New</a>
                            @endcan
                        </div>
                    </div>
                    <!-- /.box-header -->
                    <div class="box-body">
                        <div class="table-responsive">
                        <table id="listDataTableWithSearch" class="table table-bordered table-striped list_view_table display responsive no-wrap" width="100%">
                            <thead>
                            <tr>
                                <th width="5%">#</th>
                                <th class="notexport" width="7%">Photo</th>
                                <th width="8%">Regi. No.</th>
                                <th width="8%">Roll No.</th>
                                <th width="8%">ID Card</th>
                                <th width="19%">Name</th>
                                <th width="10%">Phone No</th>
                                <th width="10%">Email</th>
                                <th width="10%">Status</th>
                                <th class="notexport" width="15%">Action</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($students as $info)
                                <tr>
                                    <td>
                                        {{$loop->iteration}}
                                    </td>
                                    <td>
                                        <img class="img-responsive center" style="height: 35px; width: 35px;" src="@if($info->student->photo ){{ asset('storage/student')}}/{{ $info->student->photo }} @else {{ asset('images/avatar.jpg')}} @endif" alt="">
                                    </td>
                                    <td>{{ $info->regi_no }}</td>
                                    <td>{{ $info->roll_no }}</td>
                                    <td>{{ $info->card_no }}</td>
                                    <td>
                                        {{ $info->student->name }}
                                        @if($info->class || $info->section)
                                            <br><small class="text-muted">{{ optional($info->class)->name }}{{ $info->section ? ' - ' . $info->section->name : '' }}</small>
                                        @endif
                                    </td>
                                    <td>{{ $info->student->phone_no }}</td>
                                    <td>{{ $info->student->email }}</td>
                                    <td>
                                        @can('student.status')
                                            <input class="statusChange" type="checkbox" data-pk="{{$info->id}}" @if($info->status) checked @endif data-toggle="toggle" data-on="<i class='fa fa-check-circle'></i>" data-off="<i class='fa fa-ban'></i>" data-onstyle="success" data-offstyle="danger">
                                        @else
                                            <span class="label label-{{ $info->status ? 'success' : 'default' }}">{{ $info->status ? 'Active' : 'Inactive' }}</span>
                                        @endcan
                                    </td>
                                    <td>
                                        @can('student.show')
                                            <div class="btn-group">
                                                <a title="Details" href="{{URL::route('student.show',$info->id)}}" class="btn btn-primary btn-sm"><i class="fa fa-eye"></i></a>
                                            </div>
                                        @endcan
                                        @if($info->is_promoted == '0')
                                            @can('student.edit')
                                                <div class="btn-group">
                                                    <a title="Edit" href="{{URL::route('student.edit',$info->id)}}" class="btn btn-info btn-sm"><i class="fa fa-edit"></i></a>
                                                </div>
                                            @endcan
                                            @can('student.destroy')
                                                <div class="btn-group">
                                                    <form class="myAction" method="POST" action="{{URL::route('student.destroy', $info->id)}}">
                                                        @csrf
                                                        <input name="_method" type="hidden" value="DELETE">
                                                        <button type="submit" class="btn btn-danger btn-sm" title="Delete">
                                                            <i class="fa fa-fw fa-trash"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            @endcan
                                        @endif
                                    </td>
                                </tr>
                            @endforeach

                            </tbody>
                            <tfoot>
                            <tr>
                                <th width="5%">#</th>
                                <th class="notexport" width="7%">Photo</th>
                                <th width="8%">Regi. No.</th>
                                <th width="8%">Roll No.</th>
                                <th width="8%">ID Card</th>
                                <th width="19%">Name</th>
                                <th width="10%">Phone No</th>
                                <th width="10%">Email</th>
                                <th width="10%">Status</th>
                                <th class="notexport" width="15%">Action</th>
                            </tr>
                            </tfoot>
                        </table>
                    </div>
                    </div>
                    <!-- /.box-body -->
                </div>
            </div>
        </div>

    </section>
    <!-- /.content -->
@endsection
<!-- END PAGE CONTENT-->

<!-- BEGIN PAGE JS-->
@section('extraScript')
    <script type="text/javascript">
        $(document).ready(function () {
            window.postUrl = '{{URL::Route("student.status", 0)}}';
            window.section_list_url = '{{URL::Route("academic.section")}}';
           Academic.studentInit();
        });
    </script>
@endsection
<!-- END PAGE JS-->
