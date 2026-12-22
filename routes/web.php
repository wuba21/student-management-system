<?php

use App\Http\Helpers\AppHelper;
/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

/**
 * Admin panel routes goes below
 */
Route::group(
    ['namespace' => 'Backend', 'middleware' => ['guest']], function () {
    Route::get('/login', 'UserController@login')->name('login');
    Route::post('/login', 'UserController@authenticate')->middleware('login.throttle');
    Route::get('/forgot', 'UserController@forgot')->name('forgot');
    Route::post('/forgot', 'UserController@forgot')
        ->middleware('throttle:5,1');
    Route::get('/two-factor/challenge', 'TwoFactorController@challenge')
        ->name('two_factor.challenge');
    Route::post('/two-factor/challenge', 'TwoFactorController@verifyChallenge')
        ->middleware('throttle:10,1')
        ->name('two_factor.challenge.verify');

}
);

Route::group(['namespace' => 'Backend', 'middleware' => ['auth']], function () {
    Route::get('/email/verify', 'EmailVerificationController@notice')
        ->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', 'EmailVerificationController@verify')
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');
    Route::post('/email/verification-notification', 'EmailVerificationController@resend')
        ->middleware('throttle:6,1')
        ->name('verification.send');
    Route::get('/logout', 'UserController@logout')->name('logout');
});

Route::group(['namespace' => 'Backend', 'middleware' => ['auth', 'verified', 'superadmin', 'twofactor']], function () {
    Route::get('/account/two-factor', 'TwoFactorController@settings')
        ->name('two_factor.settings');
    Route::post('/account/two-factor/confirm', 'TwoFactorController@confirm')
        ->middleware('throttle:10,1')
        ->name('two_factor.confirm');
    Route::post('/account/two-factor/regenerate-setup', 'TwoFactorController@regenerateSetupSecret')
        ->middleware('throttle:5,1')
        ->name('two_factor.regenerate_setup');
    Route::post('/account/two-factor/recovery-codes', 'TwoFactorController@rotateRecoveryCodes')
        ->middleware('throttle:5,1')
        ->name('two_factor.recovery.rotate');
    Route::post('/account/two-factor/disable', 'TwoFactorController@disable')
        ->middleware('throttle:5,1')
        ->name('two_factor.disable');
});

Route::group(['namespace' => 'Backend', 'middleware' => ['auth', 'verified', 'twofactor']], function () {
    Route::get('/student/export/csv', 'OperationalExportController@studentsCsv')
        ->name('student.export.csv');
    Route::get('/student/export/print', 'OperationalExportController@studentsPrint')
        ->name('student.export.print');
    Route::get('/user/export/csv', 'OperationalExportController@usersCsv')
        ->name('user.export.csv');
    Route::get('/user/export/print', 'OperationalExportController@usersPrint')
        ->name('user.export.print');
    Route::post('fees/invoices/{id}/pay-online', 'FeeController@initiateOnlinePayment')
        ->name('fees.pay_online');
    Route::get('fees/online/callback/{txRef}', 'FeeController@onlineCallback')
        ->name('fees.online_callback');
});

Route::post('payments/webhook/{gateway}', 'Backend\FeeController@webhook')
    ->name('fees.webhook');

Route::group(['namespace' => 'Backend'], function () {
    Route::get('/reset/{token}', 'UserController@reset')->name('reset');
    Route::post('/reset/{token}', 'UserController@reset')
        ->middleware('throttle:5,1');
});

Route::get('/public/exam', 'Backend\ExamController@indexPublic')->name('public.exam_list');
Route::any('/online-result', 'Backend\ReportController@marksheetPublic')->name('report.marksheet_pub');
Route::get('/admissions', 'Backend\PublicAdmissionsController@index')->name('admissions.index');
Route::post('/admissions/grade9', 'Backend\PublicAdmissionsController@storeGrade9')
    ->middleware('throttle:10,1')
    ->name('admissions.grade9_store');
Route::post('/admissions/transfer', 'Backend\PublicAdmissionsController@storeTransfer')
    ->middleware('throttle:10,1')
    ->name('admissions.transfer_store');

Route::group(
    ['namespace' => 'Backend', 'middleware' => ['auth', 'verified', 'twofactor', 'permission']], function () {
    Route::get('/lock', 'UserController@lock')->name('lockscreen');
    Route::get('/dashboard', 'UserController@dashboard')->name('user.dashboard');
    Route::get('/admissions/continue', 'PublicAdmissionsController@continueForm')
        ->name('admissions.continue');
    Route::post('/admissions/continue', 'PublicAdmissionsController@storeContinuation')
        ->name('admissions.continue_store');
    Route::get('/admissions/review', 'AdmissionsController@reviewIndex')
        ->name('admissions.review_index');
    Route::post('/admissions/toggle', 'AdmissionsController@toggleOnlineAdmissions')
        ->name('admissions.toggle');
    Route::post('/admissions/review/{id}', 'AdmissionsController@reviewDecision')
        ->name('admissions.review_decision');
    Route::get('/admissions/review/{id}/document', 'AdmissionsController@document')
        ->name('admissions.review_document');

    //user management
    Route::resource('user', 'UserController');
    Route::get('/profile', 'UserController@profile')
        ->name('profile');
    Route::post('/profile', 'UserController@profile');
    Route::get('/change-password', 'UserController@changePassword')
        ->name('change_password');
    Route::post('/change-password', 'UserController@changePassword');
    Route::post('user/status/{id}', 'UserController@changeStatus')
        ->name('user.status');
    Route::any('user/{id}/permission', 'UserController@updatePermission')
        ->name('user.permission')->middleware('superadmin');

    //user notification
    Route::get('/notification/unread', 'NotificationController@getUnReadNotification')
        ->name('user.notification_unread');
    Route::get('/notification/read', 'NotificationController@getReadNotification')
        ->name('user.notification_read');
    Route::get('/notification/all', 'NotificationController@getAllNotification')
        ->name('user.notification_all');

    Route::group(['middleware' => ['superadmin']], function () {
        //system user management
        Route::get('/administrator/user', 'AdministratorController@userIndex')
            ->name('administrator.user_index');
        Route::get('/administrator/user/create', 'AdministratorController@userCreate')
            ->name('administrator.user_create');
        Route::post('/administrator/user/store', 'AdministratorController@userStore')
            ->name('administrator.user_store');
        Route::get('/administrator/user/{id}/edit', 'AdministratorController@userEdit')
            ->name('administrator.user_edit');
        Route::post('/administrator/user/{id}/update', 'AdministratorController@userUpdate')
            ->name('administrator.user_update');
        Route::post('/administrator/user/{id}/delete', 'AdministratorController@userDestroy')
            ->name('administrator.user_destroy');
        Route::post('administrator/user/status/{id}', 'AdministratorController@userChangeStatus')
            ->name('administrator.user_status');
        Route::any('/administrator/user/reset-password', 'AdministratorController@userResetPassword')
            ->name('administrator.user_password_reset');

        //user role management
        Route::get('/role', 'UserController@roles')
            ->name('user.role_index');
        Route::post('/role', 'UserController@roles')
            ->name('user.role_destroy');
        Route::get('/role/create', 'UserController@roleCreate')
            ->name('user.role_create');
        Route::post('/role/store', 'UserController@roleCreate')
            ->name('user.role_store');
        Route::any('/role/update/{id}', 'UserController@roleUpdate')
            ->name('user.role_update');

        //critical system settings
        Route::get('settings/institute', 'SettingsController@institute')
            ->name('settings.institute');
        Route::post('settings/institute', 'SettingsController@institute');
        Route::get('settings/report', 'SettingsController@report')
            ->name('settings.report');
        Route::post('settings/report', 'SettingsController@report');
        Route::get('settings/sms-gateway', 'SettingsController@smsGateway')
            ->name('settings.sms_gateway');
        Route::post('settings/sms-gateway', 'SettingsController@smsGateway');
        Route::post('settings/sms-gateway/test', 'SettingsController@testSmsGateway')
            ->name('settings.sms_gateway_test');
        Route::get('settings/payment-gateways', 'SettingsController@paymentGateways')
            ->name('settings.payment_gateways');
        Route::post('settings/payment-gateways', 'SettingsController@paymentGateways');

        Route::get('/system-log/audit', 'SystemLogController@index')
            ->name('system_log.audit');
        Route::get('/system-log/backups', 'DatabaseBackupController@index')
            ->name('system_log.backups');
        Route::post('/system-log/backups', 'DatabaseBackupController@create')
            ->name('system_log.backups.create');
        Route::get('/system-log/backups/{backup}/download', 'DatabaseBackupController@download')
            ->name('system_log.backups.download');
        Route::post('/system-log/backups/{backup}/delete', 'DatabaseBackupController@destroy')
            ->name('system_log.backups.delete');
        Route::post('/system-log/backups/settings', 'DatabaseBackupController@updateSettings')
            ->name('system_log.backups.settings.update');
    });


    // administrator routes
    // Academic Calendar (Ethiopian MoE Schedule & Holidays)
    Route::get('settings/academic-calendar', 'AcademicCalendarController@index')
        ->name('settings.academic_calendar');
    Route::post('settings/academic-calendar', 'AcademicCalendarController@store')
        ->name('settings.academic_calendar_store');
    Route::post('settings/academic-calendar/seed-ethiopian', 'AcademicCalendarController@seedEthiopian')
        ->name('settings.academic_calendar_seed');
    Route::post('settings/academic-calendar/{id}/delete', 'AcademicCalendarController@destroy')
        ->name('settings.academic_calendar_destroy');

    // Mail / SMS Notification Templates (English & Amharic)
    Route::get('settings/templates', 'NotificationTemplateController@index')
        ->name('settings.templates');
    Route::post('settings/templates/{id}', 'NotificationTemplateController@update')
        ->name('settings.templates_update');
    Route::post('settings/templates/{id}/reset', 'NotificationTemplateController@resetDefault')
        ->name('settings.templates_reset');

    //academic year
    Route::get('administrator/academic_year', 'AdministratorController@academicYearIndex')
        ->name('administrator.academic_year');
    Route::post('administrator/academic_year', 'AdministratorController@academicYearIndex')
        ->name('administrator.academic_year_destroy');
    Route::get('administrator/academic_year/create', 'AdministratorController@academicYearCru')
        ->name('administrator.academic_year_create');
    Route::post('administrator/academic_year/create', 'AdministratorController@academicYearCru')
        ->name('administrator.academic_year_store');
    Route::get('administrator/academic_year/edit/{id}', 'AdministratorController@academicYearCru')
        ->name('administrator.academic_year_edit');
    Route::post('administrator/academic_year/update/{id}', 'AdministratorController@academicYearCru')
        ->name('administrator.academic_year_update');
    Route::post('administrator/academic_year/status/{id}', 'AdministratorController@academicYearChangeStatus')
        ->name('administrator.academic_year_status');


    // academic routes
    // class
    Route::get('academic/class', 'AcademicController@classIndex')
        ->name('academic.class');
    Route::post('academic/class', 'AcademicController@classIndex')
        ->name('academic.class_destroy');
    Route::get('academic/class/create', 'AcademicController@classCru')
        ->name('academic.class_create');
    Route::post('academic/class/create', 'AcademicController@classCru')
        ->name('academic.class_store');
    Route::get('academic/class/edit/{id}', 'AcademicController@classCru')
        ->name('academic.class_edit');
    Route::post('academic/class/update/{id}', 'AcademicController@classCru')
        ->name('academic.class_update');
    Route::post('academic/class/status/{id}', 'AcademicController@classStatus')
        ->name('academic.class_status');

    // section
    Route::get('academic/section', 'AcademicController@sectionIndex')
        ->name('academic.section');
    Route::post('academic/section', 'AcademicController@sectionIndex')
        ->name('academic.section_destroy');
    Route::get('academic/section/create', 'AcademicController@sectionCru')
        ->name('academic.section_create');
    Route::post('academic/section/create', 'AcademicController@sectionCru')
        ->name('academic.section_store');
    Route::get('academic/section/edit/{id}', 'AcademicController@sectionCru')
        ->name('academic.section_edit');
    Route::post('academic/section/update/{id}', 'AcademicController@sectionCru')
        ->name('academic.section_update');
    Route::post('academic/section/status/{id}', 'AcademicController@sectionStatus')
        ->name('academic.section_status');

    // subject
    Route::get('academic/subject', 'AcademicController@subjectIndex')
        ->name('academic.subject');
    Route::post('academic/subject', 'AcademicController@subjectIndex')
        ->name('academic.subject_destroy');
    Route::get('academic/subject/create', 'AcademicController@subjectCru')
        ->name('academic.subject_create');
    Route::post('academic/subject/create', 'AcademicController@subjectCru')
        ->name('academic.subject_store');
    Route::get('academic/subject/edit/{id}', 'AcademicController@subjectCru')
        ->name('academic.subject_edit');
    Route::post('academic/subject/update/{id}', 'AcademicController@subjectCru')
        ->name('academic.subject_update');
    Route::post('academic/subject/status/{id}', 'AcademicController@subjectStatus')
        ->name('academic.subject_status');


    // teacher routes
    Route::resource('teacher', 'TeacherController');
    Route::post('teacher/status/{id}', 'TeacherController@changeStatus')
        ->name('teacher.status');

    // student routes
    Route::resource('student', 'StudentController');
    Route::post('student/status/{id}', 'StudentController@changeStatus')
        ->name('student.status');
    Route::get('student-list-by-filter', 'StudentController@studentListByFitler')
        ->name('student.list_by_filter');

    // student attendance routes
    Route::get('student-attendance', 'StudentAttendanceController@index')->name('student_attendance.index');
    Route::any('student-attendance/create', 'StudentAttendanceController@create')->name('student_attendance.create');
    Route::post('student-attendance/store', 'StudentAttendanceController@store')->name('student_attendance.store');
    Route::get('student-attendance/edit', 'StudentAttendanceController@edit')->name('student_attendance.edit');
    Route::post('student-attendance/update', 'StudentAttendanceController@update')->name('student_attendance.update');
    Route::post('student-attendance/status/{id}', 'StudentAttendanceController@changeStatus')
        ->name('student_attendance.status');

    // HRM
    //Employee
    Route::resource('hrm/employee', 'EmployeeController', ['as' => 'hrm']);
    Route::post('hrm/employee/status/{id}', 'EmployeeController@changeStatus')
        ->name('hrm.employee.status');
    // Leave
    Route::resource('hrm/leave', 'LeaveController', ['as' => 'hrm']);
    // Work Outside (Field Work / Official Off-Campus Duty)
    Route::get('hrm/work-outside', 'WorkOutsideController@index')
        ->name('hrm.work_outside.index');
    Route::get('hrm/work-outside/create', 'WorkOutsideController@create')
        ->name('hrm.work_outside.create');
    Route::post('hrm/work-outside', 'WorkOutsideController@store')
        ->name('hrm.work_outside.store');
    Route::post('hrm/work-outside/{id}/status', 'WorkOutsideController@updateStatus')
        ->name('hrm.work_outside.status');
    Route::post('hrm/work-outside/{id}/delete', 'WorkOutsideController@destroy')
        ->name('hrm.work_outside.destroy');
    // policy
    Route::get('hrm/policy', 'EmployeeController@hrmPolicy')
        ->name('hrm.policy');
    Route::post('hrm/policy', 'EmployeeController@hrmPolicy');

    // employee attendance routes
    Route::get('employee-attendance', 'EmployeeAttendanceController@index')->name('employee_attendance.index');
    Route::get('employee-attendance/create', 'EmployeeAttendanceController@create')->name('employee_attendance.create');
    Route::post('employee-attendance/create', 'EmployeeAttendanceController@store')->name('employee_attendance.store');
    Route::post('employee-attendance/status/{id}', 'EmployeeAttendanceController@changeStatus')
        ->name('employee_attendance.status');


    //exam
    Route::get('exam', 'ExamController@index')
        ->name('exam.index');
    Route::get('exam/create', 'ExamController@create')
        ->name('exam.create');
    Route::post('exam/store', 'ExamController@store')
        ->name('exam.store');
    Route::get('exam/edit/{id}', 'ExamController@edit')
        ->name('exam.edit');
    Route::post('exam/update/{id}', 'ExamController@update')
        ->name('exam.update');
    Route::post('exam/status/{id}', 'ExamController@changeStatus')
        ->name('exam.status');
    Route::post('exam/delete/{id}', 'ExamController@destroy')
        ->name('exam.destroy');
    //grade
    Route::get('exam/grade', 'ExamController@gradeIndex')
        ->name('exam.grade.index');
    Route::post('exam/grade', 'ExamController@gradeIndex')
        ->name('exam.grade.destroy');
    Route::get('exam/grade/create', 'ExamController@gradeCru')
        ->name('exam.grade.create');
    Route::post('exam/grade/create', 'ExamController@gradeCru')
        ->name('exam.grade.store');
    Route::get('exam/grade/edit/{id}', 'ExamController@gradeCru')
        ->name('exam.grade.edit');
    Route::post('exam/grade/update/{id}', 'ExamController@gradeCru')
        ->name('exam.grade.update');
    //exam rules
    Route::get('exam/rule', 'ExamController@ruleIndex')
        ->name('exam.rule.index');
    Route::post('exam/rule', 'ExamController@ruleIndex')
        ->name('exam.rule.destroy');
    Route::get('exam/rule/create', 'ExamController@ruleCreate')
        ->name('exam.rule.create');
    Route::post('exam/rule/create', 'ExamController@ruleCreate')
        ->name('exam.rule.store');
    Route::get('exam/rule/edit/{id}', 'ExamController@ruleEdit')
        ->name('exam.rule.edit');
    Route::post('exam/rule/update/{id}', 'ExamController@ruleEdit')
        ->name('exam.rule.update');

    //Marks
    Route::any('marks', 'MarkController@index')
        ->name('marks.index');
    Route::any('marks/create', 'MarkController@create')
        ->name('marks.create');
    Route::post('marks/store', 'MarkController@store')
        ->name('marks.store');
    Route::get('marks/edit/{id}', 'MarkController@edit')
        ->name('marks.edit');
    Route::post('marks/update/{id}', 'MarkController@update')
        ->name('marks.update');
    //result
    Route::any('result', 'MarkController@resultIndex')
        ->name('result.index');
    Route::any('result/roster', 'MarkController@masterRoster')
        ->name('result.roster');
    Route::get('result/report-cards', 'MarkController@bulkReportCards')
        ->name('result.report_cards');
    Route::any('result/generate', 'MarkController@resultGenerate')
        ->name('result.create');
    Route::any('result/delete', 'MarkController@resultDelete')
        ->name('result.delete');

    // Promotion
    Route::any('promotion', 'MarkController@promotion')
        ->name('promotion.create');
    Route::post('do-promotion', 'MarkController@doPromotion')
        ->name('promotion.store');


    // Reporting
    Route::any('report/student-monthly-attendance', 'ReportController@studentMonthlyAttendance')
        ->name('report.student_monthly_attendance');
    Route::any('report/student-list', 'ReportController@studentList')
        ->name('report.student_list');
    Route::any('report/employee-list', 'ReportController@employeeList')
        ->name('report.employee_list');
    Route::any('report/employee-monthly-attendance', 'ReportController@employeeMonthlyAttendance')
        ->name('report.employee_monthly_attendance');

    // Fees & Accounting (ETB)
    Route::get('fees/categories', 'FeeController@categories')->name('fees.categories');
    Route::post('fees/categories', 'FeeController@storeCategory')->name('fees.categories_store');
    Route::post('fees/categories/{id}/delete', 'FeeController@destroyCategory')->name('fees.categories_destroy');
    Route::get('fees/structures', 'FeeController@structures')->name('fees.structures');
    Route::post('fees/structures', 'FeeController@storeStructure')->name('fees.structures_store');
    Route::post('fees/structures/{id}/delete', 'FeeController@destroyStructure')->name('fees.structures_destroy');
    Route::get('fees/invoices', 'FeeController@invoices')->name('fees.invoices');
    Route::post('fees/invoices/bulk', 'FeeController@generateBulk')->name('fees.invoices_bulk');
    Route::post('fees/invoices', 'FeeController@createInvoice')->name('fees.invoices_store');
    Route::get('fees/invoices/{id}', 'FeeController@showInvoice')->name('fees.invoice_show');
    Route::post('fees/invoices/{id}/pay', 'FeeController@collectPayment')->name('fees.payment_collect');
    Route::get('fees/payments/{id}/receipt', 'FeeController@receipt')->name('fees.receipt');
    Route::get('fees/reports', 'FeeController@reports')->name('fees.reports');
    Route::post('fees/reminders', 'FeeController@sendDueReminders')->name('fees.send_reminders');

    // Class Timetable
    Route::get('timetable', 'TimetableController@index')->name('timetable.index');
    Route::post('timetable', 'TimetableController@store')->name('timetable.store');
    Route::post('timetable/{id}/delete', 'TimetableController@destroy')->name('timetable.destroy');
    Route::get('timetable/print', 'TimetableController@printView')->name('timetable.print');
    Route::get('my-timetable', 'TimetableController@myTimetable')->name('timetable.my');

    // Library Management
    Route::get('library/books', 'LibraryController@index')->name('library.books');
    Route::post('library/books', 'LibraryController@store')->name('library.books_store');
    Route::post('library/books/{id}/delete', 'LibraryController@destroy')->name('library.books_destroy');
    Route::get('library/issues', 'LibraryController@issues')->name('library.issues');
    Route::post('library/issues', 'LibraryController@issueBook')->name('library.issue_store');
    Route::post('library/issues/{id}/return', 'LibraryController@returnBook')->name('library.return_book');

    // Payroll Management (ETB)
    Route::get('payroll/structures', 'PayrollController@structures')->name('payroll.structures');
    Route::post('payroll/structures', 'PayrollController@storeStructure')->name('payroll.structures_store');
    Route::get('payroll/runs', 'PayrollController@runs')->name('payroll.runs');
    Route::post('payroll/runs', 'PayrollController@generateRun')->name('payroll.runs_store');
    Route::get('payroll/runs/{id}', 'PayrollController@showRun')->name('payroll.run_show');
    Route::post('payroll/runs/{id}/approve', 'PayrollController@approveRun')->name('payroll.run_approve');
    Route::get('payroll/payslip/{id}', 'PayrollController@payslip')->name('payroll.payslip');

    // Assignments & Homework
    Route::get('assignments', 'AssignmentController@index')->name('assignments.index');
    Route::post('assignments', 'AssignmentController@store')->name('assignments.store');
    Route::get('assignments/{id}', 'AssignmentController@show')->name('assignments.show');
    Route::post('assignments/{id}/submit', 'AssignmentController@submit')->name('assignments.submit');
    Route::post('assignments/submissions/{id}/grade', 'AssignmentController@gradeSubmission')->name('assignments.grade');
    Route::get('assignments/download/{type}/{id}', 'AssignmentController@download')->name('assignments.download');
    Route::post('assignments/{id}/delete', 'AssignmentController@destroy')->name('assignments.destroy');

    // Announcements & Parent Portal
    Route::get('announcements/feed', 'AnnouncementController@feed')->name('announcements.feed');
    Route::get('announcements', 'AnnouncementController@index')->name('announcements.index');
    Route::post('announcements', 'AnnouncementController@store')->name('announcements.store');
    Route::post('announcements/{id}/delete', 'AnnouncementController@destroy')->name('announcements.destroy');
    Route::get('parents/links', 'ParentPortalController@links')->name('parents.links');
    Route::post('parents/links', 'ParentPortalController@storeLink')->name('parents.links_store');
    Route::post('parents/links/{id}/delete', 'ParentPortalController@destroyLink')->name('parents.links_destroy');
    Route::get('parent-portal', 'ParentPortalController@myChildren')->name('parents.my_children');

    // Official Documents (ID Cards, Transcripts, Clearances)
    Route::get('documents/id-cards', 'DocumentController@idCards')->name('documents.id_cards');
    Route::get('documents/id-cards/print', 'DocumentController@idCardsPrint')->name('documents.id_cards_print');
    Route::get('documents/staff-id-cards', 'DocumentController@employeeIdCards')->name('documents.employee_id_cards');
    Route::get('documents/staff-id-cards/print', 'DocumentController@employeeIdCardsPrint')->name('documents.employee_id_cards_print');
    Route::get('documents/transcript', 'DocumentController@transcript')->name('documents.transcript');
    Route::get('documents/clearances', 'DocumentController@clearances')->name('documents.clearances');
    Route::post('documents/clearances', 'DocumentController@issueClearance')->name('documents.clearance_issue');
    Route::get('documents/clearances/{id}/print', 'DocumentController@printClearance')->name('documents.clearance_print');

});

//non privilege routes
Route::group(['namespace' => 'Backend', 'middleware' => ['auth', 'verified', 'twofactor']], function () {
    Route::get('/st-profile', 'PublicController@studentProfile')
        ->name('public.student_profile');
    Route::get('public/get-student-attendance', 'PublicController@getStudentAttendance')
        ->name('public.get_student_attendance');
    Route::get('public/check-section-empty-seat', 'PublicController@checkSectionHaveEmptySeat')
        ->name('public.section_capacity_check');
    Route::get('public/promotional-year-list', 'PublicController@getAcademicYearsForPromotion')
        ->name('public.get_promotional_year_list');
    Route::get('public/class-subject-count', 'PublicController@getClassSubjectCountNewAlgo')
        ->name('public.class_subject_count');

    Route::get('/public/get-student-result', 'PublicController@getStudentResults')
        ->name('public.get_student_result');
    Route::get('/public/get-student-subject', 'PublicController@getStudentSubject')
        ->name('public.get_student_subject');
    Route::get('/public/get-subject-settings/{classId}', 'PublicController@getClassSubjectSettings')
        ->name('public.get_class_subject_settings');
    Route::get('/public/get-section', 'PublicController@getSections')
        ->name('public.section');
    Route::get('/public/get-subjects', 'PublicController@getSubjects')
        ->name('public.subjects');
});


//web artisan routes

//dev routes
Route::post('/make-link/{code}', function ($code) {
    //check access
    AppHelper::check_dev_route_access($code);

    //remove first
    if (is_link(public_path('storage'))) {
        unlink(public_path('storage'));
    }

    //create symbolic link for public image storage
    App::make('files')->link(storage_path('app/public'), public_path('storage'));
    return 'Done link';
})->middleware(['auth', 'superadmin']);

Route::post('/cache-clear/{code}', function ($code) {
    //check access
    AppHelper::check_dev_route_access($code);

    $exitCode = Artisan::call('cache:clear');
    $exitCode = Artisan::call('config:clear');
    $exitCode = Artisan::call('view:clear');
    $exitCode = Artisan::call('route:clear');
    return 'clear cache';
})->middleware(['auth', 'superadmin']);

//create triggers
Route::post('/create-triggers/{code}', function ($code) {
    //check access
    AppHelper::check_dev_route_access($code);

    AppHelper::createTriggers();
    return 'Triggers created :)';
})->middleware(['auth', 'superadmin']);
