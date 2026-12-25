<!-- Master page  -->
@extends('backend.layouts.master')

<!-- Page title -->
@section('pageTitle') Dashboard @endsection
<!-- End block -->
@section('extraStyle')
    <style>
        .notification li {
            font-size: 16px;
        }
        .notification li.info span.badge {
            background: #00c0ef;
        }
        .notification li.warning span.badge {
            background: #f39c12;
        }
        .notification li.success span.badge {
            background: #00a65a;
        }
        .notification li.error span.badge {
            background: #dd4b39;
        }
        .total_bal {
            margin-top: 5px;
            margin-right: 5%;
        }
    </style>
@endsection
<!-- BEGIN PAGE CONTENT-->
@section('pageContent')
    <!-- Main content -->
    <section class="content">
        @if($userRoleId == AppHelper::USER_ADMIN)
            <div class="row">
                <div class="col-lg-3 col-xs-6">
                    <div class="small-box ">
                        <a class="small-box-footer bg-orange-dark" href="{{URL::route('student.index')}}">
                            <div class="icon bg-orange-dark" style="padding: 9.5px 18px 8px 18px;">
                                <i class="fa icon-student"></i>
                            </div>
                            <div class="inner ">
                                <h3 class="text-white">{{$students}} </h3>
                                <p class="text-white">
                                    @lang('backend.student') </p>
                            </div>
                        </a>
                    </div>
                </div>

                <div class="col-lg-3 col-xs-6">
                    <div class="small-box ">
                        <a class="small-box-footer bg-pink-light" href="{{URL::route('teacher.index')}}">
                            <div class="icon bg-pink-light" style="padding: 9.5px 18px 8px 18px;">
                                <i class="fa icon-teacher"></i>
                            </div>
                            <div class="inner ">
                                <h3 class="text-white">
                                    {{$teachers}} </h3>
                                <p class="text-white">
                                    @lang('backend.teachers') </p>
                            </div>
                        </a>
                    </div>
                </div>
                <div class="col-lg-3 col-xs-6">
                    <div class="small-box ">
                        <a class="small-box-footer bg-purple-light" href="{{URL::route('hrm.employee.index')}}">
                            <div class="icon bg-purple-light" style="padding: 9.5px 18px 8px 18px;">
                                <i class="fa icon-member"></i>
                            </div>
                            <div class="inner ">
                                <h3 class="text-white">
                                    {{$employee}} </h3>
                                <p class="text-white">
                                    @lang('backend.employee') </p>
                            </div>
                        </a>
                    </div>
                </div>

                <div class="col-lg-3 col-xs-6">
                    <div class="small-box ">
                        <a class="small-box-footer bg-teal-light" href="{{URL::route('academic.subject')}}">
                            <div class="icon bg-teal-light" style="padding: 9.5px 18px 8px 18px;">
                                <i class="fa icon-subject"></i>
                            </div>
                            <div class="inner ">
                                <h3 class="text-white">
                                    {{$subjects}} </h3>
                                <p class="text-white">
                                    @lang('backend.subject') </p>
                            </div>
                        </a>
                    </div>
                </div>
            </div>
        @endif

        @if($userRoleId == AppHelper::USER_ADMIN && !empty($adminInsights['setupChecklist']))
            @php $sc = $adminInsights['setupChecklist']; @endphp
            <div class="callout callout-info" style="background-color:#eef6ff !important; border-color:#3c8dbc; color:#1e293b !important;">
                <h4 style="margin-top:0; color:#1e3a8a;"><i class="fa fa-check-square-o"></i> Initial School Setup Checklist (Real Data Entry)</h4>
                <p style="margin-bottom:8px;">Complete these core steps in order before registering students, attendance, fees, or marks:</p>
                <div style="display:flex; flex-wrap:wrap; gap:8px;">
                    <a href="{{ URL::route('administrator.academic_year') }}" class="btn btn-xs {{ $sc['hasActiveYear'] ? 'btn-success' : 'btn-warning' }}">
                        <i class="fa {{ $sc['hasActiveYear'] ? 'fa-check' : 'fa-arrow-right' }}"></i> 1. Active Academic Year
                    </a>
                    <a href="{{ URL::route('academic.class') }}" class="btn btn-xs {{ $sc['hasClasses'] ? 'btn-success' : 'btn-default' }}">
                        <i class="fa {{ $sc['hasClasses'] ? 'fa-check' : 'fa-arrow-right' }}"></i> 2. Classes / Grades
                    </a>
                    <a href="{{ URL::route('academic.section') }}" class="btn btn-xs {{ $sc['hasSections'] ? 'btn-success' : 'btn-default' }}">
                        <i class="fa {{ $sc['hasSections'] ? 'fa-check' : 'fa-arrow-right' }}"></i> 3. Sections
                    </a>
                    <a href="{{ URL::route('academic.subject') }}" class="btn btn-xs {{ $sc['hasSubjects'] ? 'btn-success' : 'btn-default' }}">
                        <i class="fa {{ $sc['hasSubjects'] ? 'fa-check' : 'fa-arrow-right' }}"></i> 4. Subjects
                    </a>
                </div>
            </div>
        @endif
        @if(!in_array((int) $userRoleId, [AppHelper::USER_STUDENT, AppHelper::USER_PARENTS], true) && (optional(auth()->user())->is_super_admin || optional(auth()->user())->can('student_attendance.index')))
        <div class="row">
            <div class="col-md-12">
                <div class="box box-info">
                    <div class="box-header with-border x_title">
                        <h3>@lang('backend.today_attendance')</h3>
                        <div class="box-tools pull-right">
                            <button type="button" class="btn btn-box-tool" data-widget="collapse"><i class="fa fa-minus"></i>
                            </button>
                            <button type="button" class="btn btn-box-tool" data-widget="remove"><i class="fa fa-times"></i></button>
                        </div>
                    </div>
                    <div class="box-body" style="max-height: 342px;">
                        <canvas id="attendanceChart" style="width: 821px; height: 150px;"></canvas>
                    </div>
                    <!-- /.box-body -->
                </div>
                <!-- /.box -->
            </div>
        </div>
        @endif
        @if((int) $userRoleId === AppHelper::USER_LIBRARIAN)
            @php
                $librarySummary = $adminInsights['library'] ?? ['booksCount' => 0, 'activeIssuesCount' => 0, 'overdueIssuesCount' => 0];
            @endphp
            <div class="row">
                <div class="col-md-4 col-sm-6">
                    <div class="small-box bg-aqua">
                        <div class="inner">
                            <h3>{{ $librarySummary['booksCount'] ?? 0 }}</h3>
                            <p>Total Books in Catalog</p>
                        </div>
                        <div class="icon"><i class="fa fa-book"></i></div>
                        <a href="{{ URL::route('library.books') }}" class="small-box-footer">Books Catalog <i class="fa fa-arrow-circle-right"></i></a>
                    </div>
                </div>
                <div class="col-md-4 col-sm-6">
                    <div class="small-box bg-green">
                        <div class="inner">
                            <h3>{{ $librarySummary['activeIssuesCount'] ?? 0 }}</h3>
                            <p>Currently Issued Books</p>
                        </div>
                        <div class="icon"><i class="fa fa-exchange"></i></div>
                        <a href="{{ URL::route('library.issues') }}" class="small-box-footer">Issue &amp; Return <i class="fa fa-arrow-circle-right"></i></a>
                    </div>
                </div>
                <div class="col-md-4 col-sm-12">
                    <div class="small-box {{ ($librarySummary['overdueIssuesCount'] ?? 0) > 0 ? 'bg-red' : 'bg-teal' }}">
                        <div class="inner">
                            <h3>{{ $librarySummary['overdueIssuesCount'] ?? 0 }}</h3>
                            <p>Overdue Returns</p>
                        </div>
                        <div class="icon"><i class="fa fa-clock-o"></i></div>
                        <a href="{{ URL::route('library.issues') }}" class="small-box-footer">Review Overdue <i class="fa fa-arrow-circle-right"></i></a>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-md-12">
                    <div class="box box-primary">
                        <div class="box-header with-border"><h3 class="box-title">Quick Links</h3></div>
                        <div class="box-body">
                            <a href="{{ URL::route('library.books') }}" class="btn btn-primary btn-sm" style="margin-bottom:4px;"><i class="fa fa-book"></i> Books Catalog</a>
                            <a href="{{ URL::route('library.issues') }}" class="btn btn-success btn-sm" style="margin-bottom:4px;"><i class="fa fa-exchange"></i> Issue &amp; Return</a>
                            <a href="{{ URL::route('announcements.feed') }}" class="btn btn-default btn-sm" style="margin-bottom:4px;"><i class="fa fa-bullhorn"></i> Notice Board</a>
                            <a href="{{ URL::route('settings.academic_calendar') }}" class="btn btn-default btn-sm" style="margin-bottom:4px;"><i class="fa fa-calendar-o"></i> Academic Calendar</a>
                        </div>
                    </div>
                </div>
            </div>
        @endif
        @if((int) $userRoleId === AppHelper::USER_RECEPTIONIST)
            @php
                $receptionistSummary = $adminInsights['receptionist'] ?? ['studentsCount' => 0, 'teachersCount' => 0, 'upcomingEventsCount' => 0];
            @endphp
            <div class="row">
                <div class="col-md-4 col-sm-6">
                    <div class="small-box bg-aqua">
                        <div class="inner">
                            <h3>{{ $receptionistSummary['studentsCount'] ?? 0 }}</h3>
                            <p>Active Students</p>
                        </div>
                        <div class="icon"><i class="fa icon-student"></i></div>
                        <a href="{{ URL::route('student.index') }}" class="small-box-footer">Student Directory <i class="fa fa-arrow-circle-right"></i></a>
                    </div>
                </div>
                <div class="col-md-4 col-sm-6">
                    <div class="small-box bg-green">
                        <div class="inner">
                            <h3>{{ $receptionistSummary['teachersCount'] ?? 0 }}</h3>
                            <p>Active Teachers</p>
                        </div>
                        <div class="icon"><i class="fa icon-teacher"></i></div>
                        <a href="{{ URL::route('teacher.index') }}" class="small-box-footer">Teacher Directory <i class="fa fa-arrow-circle-right"></i></a>
                    </div>
                </div>
                <div class="col-md-4 col-sm-12">
                    <div class="small-box bg-teal">
                        <div class="inner">
                            <h3>{{ $receptionistSummary['upcomingEventsCount'] ?? 0 }}</h3>
                            <p>Upcoming Events</p>
                        </div>
                        <div class="icon"><i class="fa fa-calendar-o"></i></div>
                        <a href="{{ URL::route('settings.academic_calendar') }}" class="small-box-footer">Academic Calendar <i class="fa fa-arrow-circle-right"></i></a>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-md-12">
                    <div class="box box-primary">
                        <div class="box-header with-border"><h3 class="box-title">Quick Links</h3></div>
                        <div class="box-body">
                            @can('student.index')
                                <a href="{{ URL::route('student.index') }}" class="btn btn-primary btn-sm" style="margin-bottom:4px;"><i class="fa icon-student"></i> Students</a>
                            @endcan
                            @can('teacher.index')
                                <a href="{{ URL::route('teacher.index') }}" class="btn btn-success btn-sm" style="margin-bottom:4px;"><i class="fa icon-teacher"></i> Teachers</a>
                            @endcan
                            @can('timetable.index')
                                <a href="{{ URL::route('timetable.index') }}" class="btn btn-info btn-sm" style="margin-bottom:4px;"><i class="fa fa-clock-o"></i> Class Timetable</a>
                            @endcan
                            @can('report.student_list')
                                <a href="{{ URL::route('report.student_list') }}" class="btn btn-default btn-sm" style="margin-bottom:4px;"><i class="fa fa-list-alt"></i> Student List Report</a>
                            @endcan
                            <a href="{{ URL::route('announcements.feed') }}" class="btn btn-default btn-sm" style="margin-bottom:4px;"><i class="fa fa-bullhorn"></i> Notice Board</a>
                            <a href="{{ URL::route('settings.academic_calendar') }}" class="btn btn-default btn-sm" style="margin-bottom:4px;"><i class="fa fa-calendar-o"></i> Academic Calendar</a>
                        </div>
                    </div>
                </div>
            </div>
        @endif
        @if((int) $userRoleId === AppHelper::USER_REGISTRAR)
            @php
                $registrarSummary = $adminInsights['registrar'] ?? ['pendingAdmissions' => 0, 'studentsCount' => 0, 'clearancesCount' => 0, 'upcomingEventsCount' => 0];
            @endphp
            <div class="row">
                <div class="col-md-3 col-sm-6">
                    <div class="small-box {{ ($registrarSummary['pendingAdmissions'] ?? 0) > 0 ? 'bg-yellow' : 'bg-aqua' }}">
                        <div class="inner">
                            <h3>{{ $registrarSummary['pendingAdmissions'] ?? 0 }}</h3>
                            <p>Pending Admissions</p>
                        </div>
                        <div class="icon"><i class="fa fa-check-square-o"></i></div>
                        <a href="{{ URL::route('admissions.review_index') }}" class="small-box-footer">Review Applications <i class="fa fa-arrow-circle-right"></i></a>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="small-box bg-green">
                        <div class="inner">
                            <h3>{{ $registrarSummary['studentsCount'] ?? 0 }}</h3>
                            <p>Active Students</p>
                        </div>
                        <div class="icon"><i class="fa icon-student"></i></div>
                        <a href="{{ URL::route('student.index') }}" class="small-box-footer">Student Records <i class="fa fa-arrow-circle-right"></i></a>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="small-box bg-purple">
                        <div class="inner">
                            <h3>{{ $registrarSummary['clearancesCount'] ?? 0 }}</h3>
                            <p>Issued Clearances</p>
                        </div>
                        <div class="icon"><i class="fa fa-certificate"></i></div>
                        <a href="{{ URL::route('documents.clearances') }}" class="small-box-footer">Clearance Certificates <i class="fa fa-arrow-circle-right"></i></a>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="small-box bg-teal">
                        <div class="inner">
                            <h3>{{ $registrarSummary['upcomingEventsCount'] ?? 0 }}</h3>
                            <p>Upcoming Events</p>
                        </div>
                        <div class="icon"><i class="fa fa-calendar-o"></i></div>
                        <a href="{{ URL::route('settings.academic_calendar') }}" class="small-box-footer">Academic Calendar <i class="fa fa-arrow-circle-right"></i></a>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-md-12">
                    <div class="box box-primary">
                        <div class="box-header with-border"><h3 class="box-title">Quick Links</h3></div>
                        <div class="box-body">
                            @can('admissions.review_index')
                                <a href="{{ URL::route('admissions.review_index') }}" class="btn btn-warning btn-sm" style="margin-bottom:4px;"><i class="fa fa-check-square-o"></i> Admission Applications</a>
                            @endcan
                            @can('student.index')
                                <a href="{{ URL::route('student.index') }}" class="btn btn-primary btn-sm" style="margin-bottom:4px;"><i class="fa icon-student"></i> Students</a>
                            @endcan
                            @can('documents.id_cards')
                                <a href="{{ URL::route('documents.id_cards') }}" class="btn btn-info btn-sm" style="margin-bottom:4px;"><i class="fa fa-address-card"></i> Student ID Cards</a>
                            @endcan
                            @can('documents.employee_id_cards')
                                <a href="{{ URL::route('documents.employee_id_cards') }}" class="btn btn-info btn-sm" style="margin-bottom:4px;"><i class="fa fa-id-badge"></i> Staff ID Cards</a>
                            @endcan
                            @can('documents.transcript')
                                <a href="{{ URL::route('documents.transcript') }}" class="btn btn-success btn-sm" style="margin-bottom:4px;"><i class="fa fa-graduation-cap"></i> Official Transcripts</a>
                            @endcan
                            @can('documents.clearances')
                                <a href="{{ URL::route('documents.clearances') }}" class="btn btn-default btn-sm" style="margin-bottom:4px;"><i class="fa fa-certificate"></i> Clearance Certificates</a>
                            @endcan
                            @can('result.roster')
                                <a href="{{ URL::route('result.roster') }}" class="btn btn-default btn-sm" style="margin-bottom:4px;"><i class="fa fa-th"></i> Master Roster</a>
                            @endcan
                            @can('parents.links')
                                <a href="{{ URL::route('parents.links') }}" class="btn btn-default btn-sm" style="margin-bottom:4px;"><i class="fa fa-link"></i> Parent-Student Links</a>
                            @endcan
                            <a href="{{ URL::route('announcements.feed') }}" class="btn btn-default btn-sm" style="margin-bottom:4px;"><i class="fa fa-bullhorn"></i> Notice Board</a>
                            <a href="{{ URL::route('settings.academic_calendar') }}" class="btn btn-default btn-sm" style="margin-bottom:4px;"><i class="fa fa-calendar-o"></i> Academic Calendar</a>
                        </div>
                    </div>
                </div>
            </div>
        @endif
        @if((int) $userRoleId === AppHelper::USER_ACCOUNTANT)
            @php
                $accountantSummary = $adminInsights['accountant'] ?? ['feeCollected' => 0, 'feeOutstanding' => 0, 'unpaidInvoicesCount' => 0, 'draftPayrollRunsCount' => 0];
            @endphp
            <div class="row">
                <div class="col-md-3 col-sm-6">
                    <div class="small-box bg-green">
                        <div class="inner">
                            <h3>ETB {{ number_format((float) ($accountantSummary['feeCollected'] ?? 0), 2) }}</h3>
                            <p>Fees Collected</p>
                        </div>
                        <div class="icon"><i class="fa fa-money"></i></div>
                        <a href="{{ URL::route('fees.reports') }}" class="small-box-footer">Fee Reports <i class="fa fa-arrow-circle-right"></i></a>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="small-box {{ ($accountantSummary['feeOutstanding'] ?? 0) > 0 ? 'bg-yellow' : 'bg-teal' }}">
                        <div class="inner">
                            <h3>ETB {{ number_format((float) ($accountantSummary['feeOutstanding'] ?? 0), 2) }}</h3>
                            <p>Outstanding Balance</p>
                        </div>
                        <div class="icon"><i class="fa fa-balance-scale"></i></div>
                        <a href="{{ URL::route('fees.invoices') }}" class="small-box-footer">View Invoices <i class="fa fa-arrow-circle-right"></i></a>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="small-box bg-aqua">
                        <div class="inner">
                            <h3>{{ $accountantSummary['unpaidInvoicesCount'] ?? 0 }}</h3>
                            <p>Unpaid / Partial Invoices</p>
                        </div>
                        <div class="icon"><i class="fa fa-file-text-o"></i></div>
                        <a href="{{ URL::route('fees.invoices') }}" class="small-box-footer">Collect Fees <i class="fa fa-arrow-circle-right"></i></a>
                    </div>
                </div>
                <div class="col-md-3 col-sm-6">
                    <div class="small-box bg-purple">
                        <div class="inner">
                            <h3>{{ $accountantSummary['draftPayrollRunsCount'] ?? 0 }}</h3>
                            <p>Draft Payroll Runs</p>
                        </div>
                        <div class="icon"><i class="fa fa-credit-card"></i></div>
                        <a href="{{ URL::route('payroll.runs') }}" class="small-box-footer">Payroll Runs <i class="fa fa-arrow-circle-right"></i></a>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-md-12">
                    <div class="box box-primary">
                        <div class="box-header with-border"><h3 class="box-title">Quick Links</h3></div>
                        <div class="box-body">
                            @can('fees.invoices')
                                <a href="{{ URL::route('fees.invoices') }}" class="btn btn-primary btn-sm" style="margin-bottom:4px;"><i class="fa fa-file-text-o"></i> Fee Invoices</a>
                            @endcan
                            @can('fees.structures')
                                <a href="{{ URL::route('fees.structures') }}" class="btn btn-info btn-sm" style="margin-bottom:4px;"><i class="fa fa-sliders"></i> Fee Structures</a>
                            @endcan
                            @can('fees.categories')
                                <a href="{{ URL::route('fees.categories') }}" class="btn btn-default btn-sm" style="margin-bottom:4px;"><i class="fa fa-tags"></i> Fee Categories</a>
                            @endcan
                            @can('fees.reports')
                                <a href="{{ URL::route('fees.reports') }}" class="btn btn-success btn-sm" style="margin-bottom:4px;"><i class="fa fa-bar-chart"></i> Fee Reports</a>
                            @endcan
                            @can('payroll.runs')
                                <a href="{{ URL::route('payroll.runs') }}" class="btn btn-warning btn-sm" style="margin-bottom:4px;"><i class="fa fa-credit-card"></i> Payroll Runs</a>
                            @endcan
                            @can('payroll.structures')
                                <a href="{{ URL::route('payroll.structures') }}" class="btn btn-default btn-sm" style="margin-bottom:4px;"><i class="fa fa-list"></i> Salary Structures</a>
                            @endcan
                            <a href="{{ URL::route('announcements.feed') }}" class="btn btn-default btn-sm" style="margin-bottom:4px;"><i class="fa fa-bullhorn"></i> Notice Board</a>
                            <a href="{{ URL::route('settings.academic_calendar') }}" class="btn btn-default btn-sm" style="margin-bottom:4px;"><i class="fa fa-calendar-o"></i> Academic Calendar</a>
                        </div>
                    </div>
                </div>
            </div>
        @endif
        @if((int) $userRoleId === AppHelper::USER_TEACHER)
            <div class="row">
                <div class="col-md-12">
                    <div class="box box-primary">
                        <div class="box-header with-border"><h3 class="box-title">Quick Links</h3></div>
                        <div class="box-body">
                            @can('timetable.my')
                                <a href="{{ URL::route('timetable.my') }}" class="btn btn-info btn-sm" style="margin-bottom:4px;"><i class="fa fa-clock-o"></i> My Timetable</a>
                            @endcan
                            @can('student_attendance.index')
                                <a href="{{ URL::route('student_attendance.index') }}" class="btn btn-primary btn-sm" style="margin-bottom:4px;"><i class="fa fa-check-square-o"></i> Student Attendance</a>
                            @endcan
                            @can('assignments.index')
                                <a href="{{ URL::route('assignments.index') }}" class="btn btn-success btn-sm" style="margin-bottom:4px;"><i class="fa fa-tasks"></i> Assignments</a>
                            @endcan
                            @can('marks.index')
                                <a href="{{ URL::route('marks.index') }}" class="btn btn-warning btn-sm" style="margin-bottom:4px;"><i class="fa fa-pencil-square-o"></i> Marks Entry</a>
                            @endcan
                            @can('result.roster')
                                <a href="{{ URL::route('result.roster') }}" class="btn btn-default btn-sm" style="margin-bottom:4px;"><i class="fa fa-th"></i> Master Roster</a>
                            @endcan
                            <a href="{{ URL::route('announcements.feed') }}" class="btn btn-default btn-sm" style="margin-bottom:4px;"><i class="fa fa-bullhorn"></i> Notice Board</a>
                            <a href="{{ URL::route('settings.academic_calendar') }}" class="btn btn-default btn-sm" style="margin-bottom:4px;"><i class="fa fa-calendar-o"></i> Academic Calendar</a>
                        </div>
                    </div>
                </div>
            </div>
        @endif
        @if(!in_array((int) $userRoleId, [AppHelper::USER_ADMIN, AppHelper::USER_TEACHER, AppHelper::USER_STUDENT, AppHelper::USER_PARENTS, AppHelper::USER_ACCOUNTANT, AppHelper::USER_LIBRARIAN, AppHelper::USER_RECEPTIONIST, AppHelper::USER_REGISTRAR], true) && !(optional(auth()->user())->is_super_admin || optional(auth()->user())->can('student_attendance.index')))
            <div class="row">
                <div class="col-md-12">
                    <div class="box box-primary">
                        <div class="box-header with-border"><h3 class="box-title">Quick Links</h3></div>
                        <div class="box-body">
                            <a href="{{ URL::route('announcements.feed') }}" class="btn btn-default btn-sm" style="margin-bottom:4px;"><i class="fa fa-bullhorn"></i> Notice Board</a>
                            <a href="{{ URL::route('settings.academic_calendar') }}" class="btn btn-default btn-sm" style="margin-bottom:4px;"><i class="fa fa-calendar-o"></i> Academic Calendar</a>
                        </div>
                    </div>
                </div>
            </div>
        @endif
        @if($userRoleId == AppHelper::USER_STUDENT)
            @php
                $portalSummary = $portalSummary ?? ['registration' => null, 'assignmentCount' => 0, 'unpaidBalance' => 0, 'announcements' => collect()];
            @endphp
            <div class="row">
                <div class="col-md-4 col-sm-6">
                    <div class="small-box bg-aqua">
                        <div class="inner">
                            <h4>{{ optional(optional($portalSummary['registration'])->class)->name ?? 'Not Enrolled' }}</h4>
                            <p>{{ optional(optional($portalSummary['registration'])->section)->name ? 'Section ' . optional(optional($portalSummary['registration'])->section)->name : 'Student Profile' }}</p>
                        </div>
                        <div class="icon"><i class="fa fa-user"></i></div>
                        <a href="{{ URL::route('public.student_profile') }}" class="small-box-footer">My Profile <i class="fa fa-arrow-circle-right"></i></a>
                    </div>
                </div>
                <div class="col-md-4 col-sm-6">
                    <div class="small-box bg-green">
                        <div class="inner">
                            <h3>{{ $portalSummary['assignmentCount'] ?? 0 }}</h3>
                            <p>Active Homework / Assignments</p>
                        </div>
                        <div class="icon"><i class="fa fa-book"></i></div>
                        <a href="{{ URL::route('assignments.index') }}" class="small-box-footer">Open Homework <i class="fa fa-arrow-circle-right"></i></a>
                    </div>
                </div>
                <div class="col-md-4 col-sm-12">
                    <div class="small-box {{ ($portalSummary['unpaidBalance'] ?? 0) > 0 ? 'bg-yellow' : 'bg-teal' }}">
                        <div class="inner">
                            <h3>ETB {{ number_format((float) ($portalSummary['unpaidBalance'] ?? 0), 2) }}</h3>
                            <p>Outstanding Fee Balance</p>
                        </div>
                        <div class="icon"><i class="fa fa-calendar"></i></div>
                        <a href="{{ URL::route('timetable.my') }}" class="small-box-footer">My Timetable <i class="fa fa-arrow-circle-right"></i></a>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-md-6">
                    <div class="box box-primary">
                        <div class="box-header with-border"><h3 class="box-title">Quick Links</h3></div>
                        <div class="box-body">
                            <a href="{{ URL::route('public.student_profile') }}" class="btn btn-default btn-sm" style="margin-bottom:4px;"><i class="fa fa-id-card-o"></i> My Profile &amp; Print</a>
                            <a href="{{ URL::route('timetable.my') }}" class="btn btn-info btn-sm" style="margin-bottom:4px;"><i class="fa fa-calendar"></i> Class Timetable</a>
                            <a href="{{ URL::route('assignments.index') }}" class="btn btn-success btn-sm" style="margin-bottom:4px;"><i class="fa fa-tasks"></i> Assignments</a>
                            <a href="{{ URL::route('report.marksheet_pub') }}" class="btn btn-primary btn-sm" style="margin-bottom:4px;"><i class="fa fa-graduation-cap"></i> Exam Results</a>
                            <a href="{{ URL::route('admissions.continue') }}" class="btn btn-warning btn-sm" style="margin-bottom:4px;"><i class="fa fa-level-up"></i> Apply Next Grade</a>
                            <a href="{{ URL::route('settings.academic_calendar') }}" class="btn btn-default btn-sm" style="margin-bottom:4px;"><i class="fa fa-calendar-o"></i> Academic Calendar</a>
                            <a href="{{ URL::route('announcements.feed') }}" class="btn btn-default btn-sm" style="margin-bottom:4px;"><i class="fa fa-bullhorn"></i> Notice Board</a>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="box box-info">
                        <div class="box-header with-border"><h3 class="box-title">Recent Announcements</h3></div>
                        <div class="box-body">
                            @forelse(($portalSummary['announcements'] ?? collect()) as $ann)
                                <p><strong>{{ $ann->title }}</strong> <small class="text-muted">{{ optional($ann->published_at)->format('Y-m-d') }}</small><br>{{ \Illuminate\Support\Str::limit($ann->body, 110) }}</p>
                            @empty
                                <p class="text-muted">No announcements posted.</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        @endif
        @if($userRoleId == AppHelper::USER_PARENTS)
            @php
                $portalSummary = $portalSummary ?? ['children' => collect(), 'unpaidBalance' => 0, 'announcements' => collect()];
            @endphp
            <div class="row">
                <div class="col-md-6">
                    <div class="small-box bg-aqua">
                        <div class="inner">
                            <h3>{{ ($portalSummary['children'] ?? collect())->count() }}</h3>
                            <p>Linked Student(s)</p>
                        </div>
                        <div class="icon"><i class="fa fa-child"></i></div>
                        <a href="{{ URL::route('parents.my_children') }}" class="small-box-footer">Open Parent Portal <i class="fa fa-arrow-circle-right"></i></a>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="small-box {{ ($portalSummary['unpaidBalance'] ?? 0) > 0 ? 'bg-yellow' : 'bg-green' }}">
                        <div class="inner">
                            <h3>ETB {{ number_format((float) ($portalSummary['unpaidBalance'] ?? 0), 2) }}</h3>
                            <p>Total Fee Balance Across Children</p>
                        </div>
                        <div class="icon"><i class="fa fa-money"></i></div>
                        <a href="{{ URL::route('parents.my_children') }}" class="small-box-footer">View Invoices &amp; Results <i class="fa fa-arrow-circle-right"></i></a>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-md-12">
                    <div class="box box-info">
                        <div class="box-header with-border"><h3 class="box-title">Recent School Announcements</h3></div>
                        <div class="box-body">
                            @forelse(($portalSummary['announcements'] ?? collect()) as $ann)
                                <p><strong>{{ $ann->title }}</strong> <small class="text-muted">{{ optional($ann->published_at)->format('Y-m-d') }}</small><br>{{ \Illuminate\Support\Str::limit($ann->body, 140) }}</p>
                            @empty
                                <p class="text-muted">No parent announcements posted.</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        @endif

    </section>
    <!-- /.content -->
@endsection
<!-- END PAGE CONTENT-->

<!-- BEGIN PAGE JS-->
@section('extraScript')
    <script src="{{asset(mix('js/dashboard.js'))}}"></script>
    <script type="text/javascript">
        @if(!in_array((int) $userRoleId, [AppHelper::USER_STUDENT, AppHelper::USER_PARENTS], true) && (optional(auth()->user())->is_super_admin || optional(auth()->user())->can('student_attendance.index')))
            window.attendanceLabel = {!! json_encode(array_keys($attendanceChartPresentData)) !!};
            window.presentData = {!! json_encode(array_values($attendanceChartPresentData)) !!};
            window.absentData = {!! json_encode(array_values($attendanceChartAbsentData)) !!};
        @endif

        $(document).ready(function () {
            Dashboard.init();

        });

    </script>
@endsection
<!-- END PAGE JS-->
