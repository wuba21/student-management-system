
<!-- Left side column. contains the sidebar -->
<aside class="main-sidebar">
    <section class="sidebar">
        <!-- sidebar menu -->
        <ul class="sidebar-menu" data-widget="tree">
            <li>
                <a href="{{ URL::route('user.dashboard') }}">
                    <i class="fa fa-dashboard"></i> <span>@lang('backend.dashboard')</span>
                </a>
            </li>
            @role('Student')
                <li>
                    <a href="{{ URL::route('public.student_profile') }}">
                        <i class="fa icon-academicmain"></i> <span>@lang('backend.academic')</span>
                    </a>
                </li>
                @can('admissions.continue')
                <li>
                    <a href="{{ URL::route('admissions.continue') }}">
                        <i class="fa fa-level-up"></i> <span>@lang('backend.continuation_application')</span>
                    </a>
                </li>
                @endcan
            @endrole
            @canany(['student.index', 'admissions.review_index'])
                <li class="treeview">
                    <a href="#">
                        <i class="fa icon-student"></i>
                        <span>@lang('backend.students')</span>
                        <span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span>
                    </a>
                    <ul class="treeview-menu">
                        @can('student.index')
                            <li>
                                <a href="{{ URL::route('student.index') }}">
                                    <i class="fa icon-student"></i> <span>@lang('backend.students')</span>
                                </a>
                            </li>
                        @endcan
                        @can('admissions.review_index')
                            <li>
                                <a href="{{ URL::route('admissions.review_index') }}">
                                    <i class="fa fa-check-square-o"></i> <span>@lang('backend.admission_applications')</span>
                                </a>
                            </li>
                        @endcan
                    </ul>
                </li>
            @endcanany
            @can('teacher.index')
                <li>
                    <a href="{{ URL::route('teacher.index') }}">
                        <i class="fa icon-teacher"></i> <span>@lang('backend.teachers')</span>
                    </a>
                </li>
            @endcan
            @canany(['student_attendance.index', 'employee_attendance.index'])
            <li class="treeview">
                <a href="#">
                    <i class="fa icon-attendance"></i>
                    <span>@lang('backend.attendance')</span>
                    <span class="pull-right-container">
              <i class="fa fa-angle-left pull-right"></i>
            </span>
                </a>
                <ul class="treeview-menu">
                    @can('student_attendance.index')
                    <li>
                        <a href="{{ URL::route('student_attendance.index') }}">
                            <i class="fa icon-student"></i> <span>@lang('backend.student_attendance')</span>
                        </a>
                    </li>
                    @endcan
                    @can('employee_attendance.index')
                    <li>
                        <a href="{{ URL::route('employee_attendance.index') }}">
                            <i class="fa icon-member"></i> <span>@lang('backend.employee_attendance')</span>
                        </a>
                    </li>
                    @endcan
                </ul>
            </li>
            @endcanany

            @canany(['academic.class', 'academic.section', 'academic.subject'])
            <li class="treeview">
                <a href="#">
                    <i class="fa icon-academicmain"></i>
                    <span>@lang('backend.academic')</span>
                    <span class="pull-right-container">
              <i class="fa fa-angle-left pull-right"></i>
            </span>
                </a>
                <ul class="treeview-menu">
                    @can('academic.class')
                        <li>
                            <a href="{{ URL::route('academic.class') }}">
                                <i class="fa fa-sitemap"></i> <span>@lang('backend.class')</span>
                            </a>
                        </li>
                    @endcan
                    @can('academic.section')
                        <li>
                            <a href="{{ URL::route('academic.section') }}">
                                <i class="fa fa-cubes"></i> <span>@lang('backend.section')</span>
                            </a>
                        </li>
                    @endcan
                    @can('academic.subject')
                        <li>
                            <a href="{{ URL::route('academic.subject') }}">
                                <i class="fa icon-subject"></i> <span>@lang('backend.subject')</span>
                            </a>
                        </li>
                    @endcan
                </ul>
            </li>
            @endcanany

            @canany(['exam.index', 'exam.grade.index', 'exam.rule.index'])
            <li class="treeview">
                <a href="#"> <i class="fa icon-exam"></i>
                    <span>@lang('backend.exam')</span>
                    <span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span>
                </a>
                <ul class="treeview-menu">
                    @can('exam.rule.index')
                        <li>
                            <a href="{{ URL::route('exam.rule.index') }}">
                                <i class="fa fa-cog"></i> <span>@lang('backend.rule')</span>
                            </a>
                        </li>
                    @endcan
                    @can('exam.index')
                        <li>
                            <a href="{{ URL::route('exam.index') }}">
                                <i class="fa icon-exam"></i> <span>@lang('backend.exam')</span>
                            </a>
                        </li>
                    @endcan
                    @can('exam.grade.index')
                        <li>
                            <a href="{{ URL::route('exam.grade.index') }}">
                                <i class="fa fa-bar-chart"></i> <span>@lang('backend.grade')</span>
                            </a>
                        </li>
                    @endcan
                </ul>
            </li>
            @endcanany

            @canany(['marks.index', 'result.index', 'result.roster'])
            <li class="treeview">
                <a href="#"> <i class="fa icon-markmain"></i>
                    <span>@lang('backend.marks_result')</span>
                    <span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span>
                </a>
                <ul class="treeview-menu">
                    @can('marks.index')
                        <li>
                            <a href="{{ URL::route('marks.index') }}">
                                <i class="fa icon-markmain"></i> <span>@lang('backend.marks')</span>
                            </a>
                        </li>
                    @endcan
                    @can('result.index')
                        <li>
                            <a href="{{ URL::route('result.index') }}">
                                <i class="fa icon-markpercentage"></i> <span>@lang('backend.result')</span>
                            </a>
                        </li>
                    @endcan
                    @can('result.roster')
                        <li>
                            <a href="{{ URL::route('result.roster') }}">
                                <i class="fa fa-th"></i> <span>@lang('backend.master_roster')</span>
                            </a>
                        </li>
                    @endcan
                </ul>
            </li>
            @endcanany

            @can(['promotion.create'])
            <li>
                <a href="{{ URL::route('promotion.create') }}"> <i class="fa icon-promotion"></i>
                    <span>@lang('backend.promotion')</span>
                </a>
            </li>
            @endcan

            @if(auth()->user()->is_super_admin || (int) session('user_role_id', 0) === AppHelper::USER_PARENTS)
            @can('parents.my_children')
            <li>
                <a href="{{ URL::route('parents.my_children') }}">
                    <i class="fa fa-child"></i> <span>@lang('backend.parent_portal')</span>
                </a>
            </li>
            @endcan
            @endif

            @canany(['timetable.index', 'timetable.my'])
            <li class="treeview">
                <a href="#">
                    <i class="fa fa-calendar"></i>
                    <span>@lang('backend.timetable')</span>
                    <span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span>
                </a>
                <ul class="treeview-menu">
                    @can('timetable.index')
                        <li><a href="{{ URL::route('timetable.index') }}"><i class="fa fa-table"></i> <span>@lang('backend.manage_timetable')</span></a></li>
                    @endcan
                    @can('timetable.my')
                        <li><a href="{{ URL::route('timetable.my') }}"><i class="fa fa-clock-o"></i> <span>@lang('backend.my_timetable')</span></a></li>
                    @endcan
                </ul>
            </li>
            @endcanany

            @can('assignments.index')
            <li>
                <a href="{{ URL::route('assignments.index') }}">
                    <i class="fa fa-book"></i> <span>@lang('backend.homework_lms')</span>
                </a>
            </li>
            @endcan

            @canany(['fees.categories', 'fees.structures', 'fees.invoices', 'fees.reports'])
            <li class="treeview">
                <a href="#">
                    <i class="fa fa-money"></i>
                    <span>@lang('backend.fees_accounting')</span>
                    <span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span>
                </a>
                <ul class="treeview-menu">
                    @can('fees.invoices')
                        <li><a href="{{ URL::route('fees.invoices') }}"><i class="fa fa-file-text-o"></i> <span>@lang('backend.fee_invoices')</span></a></li>
                    @endcan
                    @can('fees.structures')
                        <li><a href="{{ URL::route('fees.structures') }}"><i class="fa fa-sliders"></i> <span>@lang('backend.fee_structures')</span></a></li>
                    @endcan
                    @can('fees.categories')
                        <li><a href="{{ URL::route('fees.categories') }}"><i class="fa fa-tags"></i> <span>@lang('backend.fee_categories')</span></a></li>
                    @endcan
                    @can('fees.reports')
                        <li><a href="{{ URL::route('fees.reports') }}"><i class="fa fa-bar-chart"></i> <span>@lang('backend.collection_reports')</span></a></li>
                    @endcan
                </ul>
            </li>
            @endcanany

            @canany(['payroll.structures', 'payroll.runs'])
            <li class="treeview">
                <a href="#">
                    <i class="fa fa-credit-card"></i>
                    <span>@lang('backend.staff_payroll')</span>
                    <span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span>
                </a>
                <ul class="treeview-menu">
                    @can('payroll.runs')
                        <li><a href="{{ URL::route('payroll.runs') }}"><i class="fa fa-calculator"></i> <span>@lang('backend.monthly_payroll')</span></a></li>
                    @endcan
                    @can('payroll.structures')
                        <li><a href="{{ URL::route('payroll.structures') }}"><i class="fa fa-money"></i> <span>@lang('backend.salary_structures')</span></a></li>
                    @endcan
                </ul>
            </li>
            @endcanany

            @canany(['library.books', 'library.issues'])
            <li class="treeview">
                <a href="#">
                    <i class="fa fa-university"></i>
                    <span>@lang('backend.library')</span>
                    <span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span>
                </a>
                <ul class="treeview-menu">
                    @can('library.books')
                        <li><a href="{{ URL::route('library.books') }}"><i class="fa fa-book"></i> <span>@lang('backend.books_catalog')</span></a></li>
                    @endcan
                    @can('library.issues')
                        <li><a href="{{ URL::route('library.issues') }}"><i class="fa fa-exchange"></i> <span>@lang('backend.issue_return')</span></a></li>
                    @endcan
                </ul>
            </li>
            @endcanany

            @canany(['documents.id_cards', 'documents.employee_id_cards', 'documents.transcript', 'documents.clearances'])
            <li class="treeview">
                <a href="#">
                    <i class="fa fa-id-card-o"></i>
                    <span>@lang('backend.official_documents')</span>
                    <span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span>
                </a>
                <ul class="treeview-menu">
                    @can('documents.id_cards')
                        <li><a href="{{ URL::route('documents.id_cards') }}"><i class="fa fa-address-card"></i> <span>@lang('backend.student_id_cards')</span></a></li>
                    @endcan
                    @can('documents.employee_id_cards')
                        <li><a href="{{ URL::route('documents.employee_id_cards') }}"><i class="fa fa-id-badge"></i> <span>@lang('backend.staff_id_cards')</span></a></li>
                    @endcan
                    @can('documents.transcript')
                        <li><a href="{{ URL::route('documents.transcript') }}"><i class="fa fa-graduation-cap"></i> <span>@lang('backend.official_transcripts')</span></a></li>
                    @endcan
                    @can('documents.clearances')
                        <li><a href="{{ URL::route('documents.clearances') }}"><i class="fa fa-certificate"></i> <span>@lang('backend.clearance_certificates')</span></a></li>
                    @endcan
                </ul>
            </li>
            @endcanany

            @canany(['announcements.feed', 'announcements.index', 'parents.links'])
            <li class="treeview">
                <a href="#">
                    <i class="fa fa-bullhorn"></i>
                    <span>@lang('backend.notices_parents')</span>
                    <span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span>
                </a>
                <ul class="treeview-menu">
                    @can('announcements.feed')
                        <li><a href="{{ URL::route('announcements.feed') }}"><i class="fa fa-bell-o"></i> <span>@lang('backend.notice_board')</span></a></li>
                    @endcan
                    @can('announcements.index')
                        <li><a href="{{ URL::route('announcements.index') }}"><i class="fa fa-edit"></i> <span>@lang('backend.manage_notices')</span></a></li>
                    @endcan
                    @can('parents.links')
                        <li><a href="{{ URL::route('parents.links') }}"><i class="fa fa-link"></i> <span>@lang('backend.parent_student_links')</span></a></li>
                    @endcan
                </ul>
            </li>
            @endcanany

        @canany(['hrm.employee.index', 'hrm.leave.index', 'hrm.work_outside.index', 'hrm.policy'])
            <li class="treeview">
                <a href="#"><i class="fa fa-users"></i>
                    <span>@lang('backend.hrm')</span><span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span>
                </a>
                <ul class="treeview-menu">
                    @can('hrm.employee.index')
                        <li>
                            <a href="{{ URL::route('hrm.employee.index') }}">
                                <i class="fa icon-member"></i> <span>@lang('backend.employee')</span>
                            </a>
                        </li>
                    @endcan
                    @can('hrm.leave.index')
                        <li>
                            <a href="{{ URL::route('hrm.leave.index') }}">
                                <i class="fa fa-bed"></i> <span>@lang('backend.leave')</span>
                            </a>
                        </li>
                    @endcan
                    @can('hrm.work_outside.index')
                        <li>
                            <a href="{{ URL::route('hrm.work_outside.index') }}">
                                <i class="fa fa-briefcase"></i> <span>@lang('backend.work_outside')</span>
                            </a>
                        </li>
                    @endcan
                    @can('hrm.policy')
                        <li>
                            <a href="{{ URL::route('hrm.policy') }}">
                                <i class="fa fa-cogs"></i> <span>@lang('backend.policy')</span>
                            </a>
                        </li>
                    @endcan
                </ul>
            </li>
            @endcanany

            @can('user.index')
                @php($activeUserRoleFilter = request()->routeIs('user.index') ? (string) request()->query('role', '') : null)
                <li class="treeview {{ request()->routeIs('user.index', 'user.create', 'user.edit', 'user.permission') ? 'active menu-open' : '' }}">
                    <a href="#">
                        <i class="fa fa-users"></i> <span>@lang('backend.users')</span>
                        <span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span>
                    </a>
                    <ul class="treeview-menu">
                        <li class="{{ $activeUserRoleFilter === '' ? 'active' : '' }}">
                            <a href="{{ URL::route('user.index') }}">
                                <i class="fa fa-list"></i> <span>@lang('backend.all_users')</span>
                            </a>
                        </li>
                        <li class="{{ $activeUserRoleFilter === (string) AppHelper::USER_TEACHER ? 'active' : '' }}">
                            <a href="{{ URL::route('user.index', ['role' => AppHelper::USER_TEACHER]) }}">
                                <i class="fa icon-teacher"></i> <span>@lang('backend.teachers')</span>
                            </a>
                        </li>
                        <li class="{{ $activeUserRoleFilter === (string) AppHelper::USER_STUDENT ? 'active' : '' }}">
                            <a href="{{ URL::route('user.index', ['role' => AppHelper::USER_STUDENT]) }}">
                                <i class="fa icon-student"></i> <span>@lang('backend.students')</span>
                            </a>
                        </li>
                        <li class="{{ $activeUserRoleFilter === (string) AppHelper::USER_PARENTS ? 'active' : '' }}">
                            <a href="{{ URL::route('user.index', ['role' => AppHelper::USER_PARENTS]) }}">
                                <i class="fa fa-child"></i> <span>@lang('backend.parents_users')</span>
                            </a>
                        </li>
                        <li class="{{ $activeUserRoleFilter === 'staff' ? 'active' : '' }}">
                            <a href="{{ URL::route('user.index', ['role' => 'staff']) }}">
                                <i class="fa fa-id-badge"></i> <span>@lang('backend.other_staff')</span>
                            </a>
                        </li>
                    </ul>
                </li>
            @endcan

            @if(auth()->user()->is_super_admin || auth()->user()->canany(['report.student_monthly_attendance', 'report.student_list', 'report.employee_monthly_attendance', 'report.employee_list', 'marks.index', 'result.index', 'result.roster']) || (int) session('user_role_id', 0) === AppHelper::USER_STUDENT)
            <li class="treeview">
                <a href="#">
                    <i class="fa fa-file-pdf-o"></i>
                    <span>@lang('backend.reports')</span>
                    <span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span>
                </a>

                <ul class="treeview-menu">
                    @notrole('Student')
                    @canany(['report.student_monthly_attendance', 'report.student_list'])
                    <li class="treeview">
                        <a href="#">
                            <i class="fa icon-studentreport"></i>
                            <span>@lang('backend.student')</span>
                            <span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span>
                        </a>
                        <ul class="treeview-menu">
                            @can('report.student_monthly_attendance')
                                <li>
                                    <a href="{{ URL::route('report.student_monthly_attendance') }}">
                                        <i class="fa icon-attendancereport"></i> <span>@lang('backend.monthly_attendance')</span>
                                    </a>
                                </li>
                            @endcan

                            @can('report.student_list')
                                <li>
                                    <a href="{{route('report.student_list')}}">
                                        <i class="fa icon-student"></i> <span>@lang('backend.student_list')</span>
                                    </a>
                                </li>
                            @endcan
                        </ul>
                    </li>
                    @endcanany
                    @canany(['report.employee_monthly_attendance', 'report.employee_list'])
                    <li class="treeview">
                        <a href="#">
                            <i class="fa fa-users"></i>
                            <span>@lang('backend.hrm')</span>
                            <span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span>
                        </a>
                        <ul class="treeview-menu">
                            @can('report.employee_monthly_attendance')
                                <li>
                                    <a href="{{ URL::route('report.employee_monthly_attendance') }}"><i class="fa icon-attendancereport"></i> <span>@lang('backend.monthly_attendance')</span></a>
                                </li>
                            @endcan

                            @can('report.employee_list')
                                <li>
                                    <a href="{{route('report.employee_list')}}"><i class="fa icon-attendance"></i> <span>@lang('backend.employee_list')</span></a>
                                </li>
                            @endcan

                        </ul>
                    </li>
                    @endcanany

                    @canany(['marks.index', 'result.index', 'result.roster'])
                    <li class="treeview">
                        <a href="#">
                            <i class="fa icon-mark2"></i>
                            <span>@lang('backend.marks_result')</span>
                            <span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span>
                        </a>
                        <ul class="treeview-menu">
                            <li>
                                <a href="{{route('report.marksheet_pub')}}"><i class="fa fa-file-pdf-o"></i><span>@lang('backend.marksheet_public')</span></a>
                            </li>
                        </ul>
                    </li>
                    @endcanany

                @endnotrole
                @role('Student')
                    <li>
                        <a href="{{route('report.marksheet_pub')}}"><i class="fa fa-file-pdf-o"></i><span>@lang('backend.marksheet_public')</span></a>
                    </li>
                @endrole
                </ul>

            </li>
            @endif

            @if(auth()->user()->is_super_admin)
                <li class="treeview">
                    <a href="#">
                        <i class="fa fa-list-alt"></i>
                        <span>@lang('backend.system_log')</span>
                        <span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span>
                    </a>
                    <ul class="treeview-menu">
                        <li><a href="{{ route('system_log.audit') }}"><i class="fa fa-history"></i> @lang('backend.activity_audit_logs')</a></li>
                        <li><a href="{{ route('log-viewer.index') }}"><i class="fa fa-file-text-o"></i> @lang('backend.application_log')</a></li>
                        <li><a href="{{ route('system_log.backups') }}"><i class="fa fa-database"></i> @lang('backend.database_backups')</a></li>
                        <li><a href="{{ route('two_factor.settings') }}"><i class="fa fa-shield"></i> @lang('backend.two_factor_authentication')</a></li>
                    </ul>
                </li>
            @endif

            @if(auth()->user()->is_super_admin || auth()->user()->can('administrator.academic_year') || auth()->user()->can('settings.academic_calendar') || auth()->user()->can('settings.templates'))
                <li class="treeview">
                    <a href="#">
                        <i class="fa fa-cogs"></i>
                        <span>@lang('backend.settings')</span>
                        <span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span>
                    </a>
                    <ul class="treeview-menu">
                        @if(auth()->user()->is_super_admin)
                            <li>
                                <a href="{{ URL::route('settings.institute') }}">
                                    <i class="fa fa-building"></i> <span>@lang('backend.institute_settings')</span>
                                </a>
                            </li>
                        @endif
                        @can('administrator.academic_year')
                            <li>
                                <a href="{{ URL::route('administrator.academic_year') }}">
                                    <i class="fa fa-calendar-plus-o"></i> <span>@lang('backend.academic_year')</span>
                                </a>
                            </li>
                        @endcan
                        @can('settings.academic_calendar')
                            <li>
                                <a href="{{ URL::route('settings.academic_calendar') }}">
                                    <i class="fa fa-calendar-check-o"></i> <span>@lang('backend.academic_calendar')</span>
                                </a>
                            </li>
                        @endcan
                        @can('settings.templates')
                            <li>
                                <a href="{{ URL::route('settings.templates') }}">
                                    <i class="fa fa-envelope-o"></i> <span>@lang('backend.mail_sms_templates')</span>
                                </a>
                            </li>
                        @endcan
                        @if(auth()->user()->is_super_admin)
                            <li>
                                <a href="{{ URL::route('settings.sms_gateway') }}">
                                    <i class="fa fa-commenting-o"></i> <span>@lang('backend.sms_gateways')</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ URL::route('settings.payment_gateways') }}">
                                    <i class="fa fa-credit-card"></i> <span>Online Payments (Chapa/Telebirr)</span>
                                </a>
                            </li>
                        @endif
                        @if(auth()->user()->is_super_admin)
                            <li>
                                <a href="{{ URL::route('settings.report') }}">
                                    <i class="fa fa-file-pdf-o"></i> <span>@lang('backend.report_settings')</span>
                                </a>
                            </li>
                        @endif
                    </ul>
                </li>
            @endif

            <!-- Frontend Website links and settings -->
            @notrole('Student')
            @if(($frontend_website && auth()->user()->canany(['site.dashboard', 'slider.index', 'site.about_content', 'site.service', 'site.statistic', 'site.testimonial', 'site.subscribe', 'class_profile.index', 'teacher_profile.index', 'event.index', 'site.gallery', 'site.contact_us', 'site.faq', 'site.timeline', 'site.settings', 'site.analytics'])) || auth()->user()->is_super_admin)
                <li class="treeview">
                    <a href="#"><i class="fa fa-globe"></i>
                        <span>@lang('backend.site')</span>
                        <span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span>
                    </a>
                    <ul class="treeview-menu">
                        @can('site.dashboard')
                            <li>
                                <a href="{{ URL::route('site.dashboard') }}">
                                    <i class="fa fa-dashboard"></i> <span>@lang('backend.dashboard')</span>
                                </a>
                            </li>
                        @endcan
                        @canany(['site.index', 'site.about_content', 'site.service', 'site.statistic', 'site.testimonial', 'site.subscribe'])
                            <li class="treeview">
                                <a href="#"><i class="fa fa-home"></i>
                                    <span>@lang('backend.home')</span>
                                    <span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span>
                                </a>
                                <ul class="treeview-menu">
                                    @can('slider.index')
                                        <li><a href="{{URL::route('slider.index')}}"><i class="fa fa-picture-o text-aqua"></i> @lang('backend.sliders')</a></li>
                                    @endcan
                                    @can('site.about_content')
                                        <li><a href="{{URL::route('site.about_content')}}"><i class="fa fa-info text-aqua"></i> @lang('backend.about_us')</a></li>
                                    @endcan
                                    @can('site.service')
                                        <li><a href="{{ URL::route('site.service') }}"><i class="fa fa-file-text text-aqua"></i> @lang('backend.services')</a></li>
                                    @endcan
                                    @can('site.statistic')
                                        <li><a href="{{ URL::route('site.statistic') }}"><i class="fa fa-bars"></i> @lang('backend.statistics')</a></li>
                                    @endcan
                                    @can('site.testimonial')
                                        <li><a href="{{ URL::route('site.testimonial') }}"><i class="fa fa-comments"></i> @lang('backend.testimonials')</a></li>
                                    @endcan
                                    @can('site.subscribe')
                                        <li><a href="{{ URL::route('site.subscribe') }}"><i class="fa fa-users"></i> @lang('backend.subscribers')</a></li>
                                    @endcan
                                </ul>
                            </li>
                        @endcanany
                        @can('class_profile.index')
                            <li>
                                <a href="{{ URL::route('class_profile.index') }}">
                                    <i class="fa fa-building"></i>
                                    <span>@lang('backend.class')</span>
                                </a>
                            </li>
                        @endcan
                        @can('teacher_profile.index')
                            <li>
                                <a href="{{ URL::route('teacher_profile.index') }}">
                                    <i class="fa icon-teacher"></i>
                                    <span>@lang('backend.teachers')</span>
                                </a>
                            </li>
                        @endcan
                        @can('event.index')
                            <li>
                                <a href="{{ URL::route('event.index') }}">
                                    <i class="fa fa-bullhorn"></i>
                                    <span>@lang('backend.events')</span>
                                </a>
                            </li>
                        @endcan
                        @can('site.gallery')
                            <li>
                                <a href="{{ URL::route('site.gallery') }}">
                                    <i class="fa fa-camera"></i>
                                    <span>@lang('backend.gallery')</span>
                                </a>
                            </li>
                        @endcan
                        @can('site.contact_us')
                            <li>
                                <a href="{{ URL::route('site.contact_us') }}">
                                    <i class="fa fa-map-marker"></i>
                                    <span>@lang('backend.contact_us')</span>
                                </a>
                            </li>
                        @endcan
                        @can('site.faq')
                            <li>
                                <a href="{{ URL::route('site.faq') }}">
                                    <i class="fa fa-question-circle"></i>
                                    <span>@lang('backend.faq')</span>
                                </a>

                            </li>
                        @endcan
                        @can('site.timeline')
                            <li>
                                <a href="{{ URL::route('site.timeline') }}"><i class="fa fa-clock-o"></i>
                                    <span>@lang('backend.timeline')</span>
                                </a>
                            </li>
                        @endcan
                        @if(auth()->user()->is_super_admin)
                            <li>
                                <a href="{{ URL::route('site.settings') }}"><i class="fa fa-cogs"></i>
                                    <span>@lang('backend.settings')</span>
                                </a>
                            </li>
                        @endif
                        @if(auth()->user()->is_super_admin)
                            <li>
                                <a href="{{ URL::route('site.analytics') }}"><i class="fa fa-line-chart"></i>
                                    <span>@lang('backend.analytics')</span>
                                </a>
                            </li>
                        @endif
                    </ul>
                </li>
            @endif
            @endnotrole

            @if(auth()->user()->is_super_admin)
            <li class="treeview">
                <a href="#"><i class="fa fa-user-secret"></i>
                    <span>@lang('backend.administrator')</span><span class="pull-right-container"><i class="fa fa-angle-left pull-right"></i></span>
                </a>
                <ul class="treeview-menu">
                   @can('user.role_index')
                       <li>
                           <a href="{{URL::route('user.role_index')}}">
                               <i class="fa fa-users"></i> <span>@lang('backend.user_role')</span>
                           </a>
                       </li>
                   @endcan
                    @can('administrator.user_index')
                        <li>
                            <a href="{{URL::route('administrator.user_index')}}">
                                <i class="fa fa-user-md"></i> <span>@lang('backend.system_admin')</span>
                            </a>
                        </li>
                    @endcan
                    @can('administrator.user_password_reset')
                        <li>
                            <a href="{{route('administrator.user_password_reset')}}">
                                <i class="fa fa-eye-slash"></i> <span>@lang('backend.reset_user_password')</span>
                            </a>
                        </li>
                    @endcan

                    {{--<li>--}}
                    {{--<a href="#">--}}
                    {{--<i class="fa fa-download"></i> <span>Backup</span>--}}
                    {{--</a>--}}
                    {{--</li>--}}

                    {{--<li>--}}
                    {{--<a href="#">--}}
                    {{--<i class="fa fa-upload"></i> <span>Restore</span>--}}
                    {{--</a>--}}
                    {{--</li>--}}

                </ul>
            </li>
            @endif
        </ul>
    </section>
    <!-- /.sidebar -->
</aside>
