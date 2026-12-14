<!-- Master page  -->
@extends('backend.layouts.master')

<!-- Page title -->
@section('pageTitle') User @endsection
<!-- End block -->

<!-- Page body extra class -->
@section('bodyCssClass') @endsection
<!-- End block -->

<!-- BEGIN PAGE CONTENT-->
@section('pageContent')
    <!-- Section header -->
    <section class="content-header">
        <h1>
            User
            <small>{{ !empty($roleLabel) ? $roleLabel : 'List' }}</small>
        </h1>
        <ol class="breadcrumb">
            <li><a href="{{URL::route('user.dashboard')}}"><i class="fa fa-dashboard"></i> Dashboard</a></li>
            <li class="active">User</li>
        </ol>
    </section>
    <!-- ./Section header -->
    <!-- Main content -->
    <section class="content">
        <div class="row">
            <div class="col-md-12">
                <div class="box box-info">
                    <div class="box-header">
                        @php($activeRole = $selectedRole ?? '')
                        @php($filterParams = $activeRole !== '' ? ['role' => $activeRole] : [])
                        @php($createParams = (ctype_digit((string) $activeRole) && (int) $activeRole > AppHelper::USER_ADMIN) ? ['role' => $activeRole] : [])
                        <div class="btn-group btn-group-sm" role="group" aria-label="Filter users by role">
                            <a class="btn {{ $activeRole === '' ? 'btn-primary' : 'btn-default' }}" href="{{ route('user.index') }}">@lang('backend.all_users')</a>
                            <a class="btn {{ $activeRole === (string) AppHelper::USER_TEACHER ? 'btn-primary' : 'btn-default' }}" href="{{ route('user.index', ['role' => AppHelper::USER_TEACHER]) }}">@lang('backend.teachers')</a>
                            <a class="btn {{ $activeRole === (string) AppHelper::USER_STUDENT ? 'btn-primary' : 'btn-default' }}" href="{{ route('user.index', ['role' => AppHelper::USER_STUDENT]) }}">@lang('backend.students')</a>
                            <a class="btn {{ $activeRole === (string) AppHelper::USER_PARENTS ? 'btn-primary' : 'btn-default' }}" href="{{ route('user.index', ['role' => AppHelper::USER_PARENTS]) }}">@lang('backend.parents_users')</a>
                            <a class="btn {{ $activeRole === 'staff' ? 'btn-primary' : 'btn-default' }}" href="{{ route('user.index', ['role' => 'staff']) }}">@lang('backend.other_staff')</a>
                        </div>
                        <div class="box-tools pull-right">
                            @can('user.index')
                                <a class="btn btn-default btn-sm" href="{{ route('user.export.csv', $filterParams) }}"><i class="fa fa-file-excel-o"></i> CSV</a>
                                <a class="btn btn-default btn-sm" href="{{ route('user.export.print', $filterParams) }}"><i class="fa fa-file-pdf-o"></i> Print / PDF</a>
                            @endcan
                            <a class="btn btn-info btn-sm" href="{{ URL::route('user.create', $createParams) }}"><i class="fa fa-plus-circle"></i> Add New</a>
                        </div>
                    </div>
                    <!-- /.box-header -->
                    <div class="box-body margin-top-20">
                        <div class="table-responsive">
                        <table id="listDataTable" class="table table-bordered table-striped list_view_table display responsive no-wrap" width="100%">
                            <thead>
                            <tr>
                                <th width="5%">#</th>
                                <th width="20%">Name</th>
                                <th width="8%">Username</th>
                                <th width="25%">Email</th>
                                <th width="12%">Phone No.</th>
                                <th width="5%">Role</th>
                                <th width="10%">Status</th>
                                <th class="notexport" width="15%">Action</th>
                            </tr>
                            </thead>
                            <tbody>
                            @foreach($users as $user)
                                <tr>
                                    <td>
                                        {{$loop->iteration}}
                                    </td>
                                    <td>{{ $user->name }}</td>
                                    <td>{{ $user->username }}</td>
                                    <td>{{ $user->email }}</td>
                                    <td>{{ $user->phone_no }}</td>
                                    <td>{{ $user->role }}</td>
                                    <td>
                                        <!-- todo: have problem in mobile device -->
                                        <input class="statusChange" type="checkbox" data-pk="{{$user->id}}" @if($user->status) checked @endif data-toggle="toggle" data-on="<i class='fa fa-check-circle'></i>" data-off="<i class='fa fa-ban'></i>" data-onstyle="success" data-offstyle="danger">
                                    </td>
                                    <td>
                                        {{--<div class="btn-group">--}}
                                            {{--<a title="Details"  href="{{URL::route('user.show',$user->id)}}"  class="btn btn-primary btn-sm"><i class="fa fa-eye"></i>--}}
                                            {{--</a>--}}
                                        {{--</div>--}}
                                        <div class="btn-group">
                                            <a title="Edit" href="{{URL::route('user.edit',$user->id)}}" class="btn btn-info btn-sm"><i class="fa fa-edit"></i></a>
                                            </a>
                                        </div>
                                        <!-- todo: have problem in mobile device -->
                                        @if(auth()->user()->is_super_admin)
                                        <div class="btn-group">
                                            <a title="Edit Permission" href="{{URL::route('user.permission',$user->id)}}" class="btn btn-info btn-sm"><i class="fa fa-user-times"></i></a>
                                            </a>
                                        </div>
                                        @endif
                                        <div class="btn-group">
                                            <form  class="myAction" method="POST" action="{{URL::route('user.destroy', $user->id)}}">
                                                @csrf
                                                <input name="_method" type="hidden" value="DELETE">
                                                <button type="submit" class="btn btn-danger btn-sm" title="Delete">
                                                    <i class="fa fa-fw fa-trash"></i>
                                                </button>
                                            </form>
                                        </div>

                                    </td>
                                </tr>
                            @endforeach

                            </tbody>
                            <tfoot>
                            <tr>
                                <th width="5%">#</th>
                                <th width="20%">Name</th>
                                <th width="8%">Username</th>
                                <th width="25%">Email</th>
                                <th width="12%">Phone No.</th>
                                <th width="5%">Role</th>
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
            window.postUrl = '{{URL::Route("user.status", 0)}}';
            window.changeExportColumnIndex = 6;
            Generic.initCommonPageJS();
            Generic.initDeleteDialog();
        });
    </script>
@endsection
<!-- END PAGE JS-->
