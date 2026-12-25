<?php

use Illuminate\Database\Seeder;
use App\Role;
use App\Http\Helpers\AppHelper;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

class PermissionTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $commonPermissionList = [
            [
                "slug" => "change_password",
                "name" => "Change Password",
                "group" => "Common"
            ],
            [
                "slug" => "user.dashboard",
                "name" => "Dashboard",
                "group" => "Common"
            ],
            [
                "slug" => "lockscreen",
                "name" => "Lock Screen",
                "group" => "Common"
            ],
            [
                "slug" => "logout",
                "name" => "Logout",
                "group" => "Common"
            ],
            [
                "slug" => "profile",
                "name" => "Profile",
                "group" => "Common"
            ],
            [
                "slug" => "user.notification_unread",
                "name" => "Notification View",
                "group" => "Common"
            ],
            [
                "slug" => "user.notification_read",
                "name" => "Notification View",
                "group" => "Common"
            ],
            [
                "slug" => "user.notification_all",
                "name" => "Notification View",
                "group" => "Common"
            ],
        ];

        $exclusiveAdministratorPermissionList = [
            [   "slug" => "user.role_index",
                "name" => "User Role View",
                "group" => "Administration Exclusive"
            ],
            [   "slug" => "user.role_destroy",
                "name" => "User Role Delete",
                "group" => "Administration Exclusive"
            ],
            [   "slug" => "user.role_create",
                "name" => "User Role Create",
                "group" => "Administration Exclusive"
            ],
            [   "slug" => "user.role_store",
                "name" => "User Role Create",
                "group" => "Administration Exclusive"
            ],
            [   "slug" => "user.role_update",
                "name" => "User Role Edit",
                "group" => "Administration Exclusive"
            ],
            [
                "slug" => "administrator.user_index",
                "name" => "System Admin View",
                "group" => "Administration Exclusive"
            ],
            [
                "slug" => "administrator.user_create",
                "name" => "System Admin Create",
                "group" => "Administration Exclusive"
            ],
            [
                "slug" => "administrator.user_status",
                "name" => "System Admin Edit",
                "group" => "Administration Exclusive"
            ],
            [
                "slug" => "administrator.user_store",
                "name" => "System Admin Create",
                "group" => "Administration Exclusive"
            ],
            [
                "slug" => "administrator.user_update",
                "name" => "System Admin Edit",
                "group" => "Administration Exclusive"
            ],
            [
                "slug" => "administrator.user_destroy",
                "name" => "System Admin Delete",
                "group" => "Administration Exclusive"
            ],
            [
                "slug" => "administrator.user_edit",
                "name" => "System Admin Edit",
                "group" => "Administration Exclusive"
            ],
            [   "slug" => "administrator.user_password_reset",
                "name" => "User Password Edit",
                "group" => "Administration Exclusive"
            ],

        ];

        $administratorPermissionList = [

            [
                "slug" => "app_log",
                "name" => "Application Log View",
                "group" => "Administration"
            ],
            [   "slug" => "user.store",
                "name" => "User Create",
                "group" => "Administration"
            ],
            [   "slug" => "user.index",
                "name" => "User View",
                "group" => "Administration"
            ],
            [   "slug" => "user.create",
                "name" => "User Create",
                "group" => "Administration"
            ],
            [   "slug" => "user.status",
                "name" => "User Edit",
                "group" => "Administration"
            ],
            [   "slug" => "user.show",
                "name" => "User View",
                "group" => "Administration"
            ],
            [   "slug" => "user.update",
                "name" => "User Edit",
                "group" => "Administration"
            ],
            [   "slug" => "user.destroy",
                "name" => "User Delete",
                "group" => "Administration"
            ],
            [   "slug" => "user.edit",
                "name" => "User Edit",
                "group" => "Administration"
            ],
            [   "slug" => "user.permission",
                "name" => "User Edit",
                "group" => "Administration"
            ],
            [
                "slug" => "administrator.academic_year_destroy",
                "name" => "Academic Year Delete",
                "group" => "Administration"
            ],
            [
                "slug" => "administrator.academic_year",
                "name" => "Academic Year View",
                "group" => "Administration"
            ],
            [
                "slug" => "administrator.academic_year_store",
                "name" => "Academic Year Create",
                "group" => "Administration"
            ],
            [
                "slug" => "administrator.academic_year_create",
                "name" => "Academic Year Create",
                "group" => "Administration"
            ],
            [
                "slug" => "administrator.academic_year_edit",
                "name" => "Academic Year Edit",
                "group" => "Administration"
            ],
            [
                "slug" => "administrator.academic_year_status",
                "name" => "Academic Year Edit",
                "group" => "Administration"
            ],
            [
                "slug" => "administrator.academic_year_update",
                "name" => "Academic Year Edit",
                "group" => "Administration"
            ],
            [ "slug" => "settings.institute",
                "name" => "Institute Settings Edit",
                "group" => "Administration"
            ],
            [ "slug" => "settings.report",
                "name" => "Report Settings Edit",
                "group" => "Administration"
            ],
            [ "slug" => "settings.sms_gateway",
                "name" => "SMS Gateway Settings",
                "group" => "Administration"
            ],
            [ "slug" => "settings.sms_gateway_test",
                "name" => "SMS Gateway Test",
                "group" => "Administration"
            ],
            [ "slug" => "settings.payment_gateways",
                "name" => "Online Payment Gateways",
                "group" => "Administration"
            ]
        ];

        $academicPermissionList = [
            [
                "slug" => "admissions.review_index",
                "name" => "Admission Application Review",
                "group" => "Academic"
            ],
            [
                "slug" => "admissions.review_decision",
                "name" => "Admission Application Review",
                "group" => "Academic"
            ],
            [
                "slug" => "admissions.review_document",
                "name" => "Admission Document View",
                "group" => "Academic"
            ],
            [
                "slug" => "academic.class_destroy",
                "name" => "Class Delete",
                "group" => "Academic"
            ],
            [
                "slug" => "academic.class",
                "name" => "Class View",
                "group" => "Academic"
            ],
            [
                "slug" => "academic.class_store",
                "name" => "Class Create",
                "group" => "Academic"
            ],
            [
                "slug" => "academic.class_create",
                "name" => "Class Create",
                "group" => "Academic"
            ],
            [
                "slug" => "academic.class_edit",
                "name" => "Class Edit",
                "group" => "Academic"
            ],
            [
                "slug" => "academic.class_status",
                "name" => "Class Edit",
                "group" => "Academic"
            ],
            [
                "slug" => "academic.class_update",
                "name" => "Class Edit",
                "group" => "Academic"
            ],
            [
                "slug" => "academic.section_destroy",
                "name" => "Section Delete",
                "group" => "Academic"
            ],
            [
                "slug" => "academic.section",
                "name" => "Section View",
                "group" => "Academic"
            ],
            [
                "slug" => "academic.section_store",
                "name" => "Section Create",
                "group" => "Academic"
            ],
            [
                "slug" => "academic.section_create",
                "name" => "Section Create",
                "group" => "Academic"
            ],
            [
                "slug" => "academic.section_edit",
                "name" => "Section Edit",
                "group" => "Academic"
            ],
            [
                "slug" => "academic.section_status",
                "name" => "Section Edit",
                "group" => "Academic"
            ],
            [
                "slug" => "academic.section_update",
                "name" => "Section Edit",
                "group" => "Academic"
            ],
            //subject
            [
                "slug" => "academic.subject_destroy",
                "name" => "Subject Delete",
                "group" => "Academic"
            ],
            [
                "slug" => "academic.subject",
                "name" => "Subject View",
                "group" => "Academic"
            ],
            [
                "slug" => "academic.subject_store",
                "name" => "Subject Create",
                "group" => "Academic"
            ],
            [
                "slug" => "academic.subject_create",
                "name" => "Subject Create",
                "group" => "Academic"
            ],
            [
                "slug" => "academic.subject_edit",
                "name" => "Subject Edit",
                "group" => "Academic"
            ],
            [
                "slug" => "academic.subject_status",
                "name" => "Subject Edit",
                "group" => "Academic"
            ],
            [
                "slug" => "academic.subject_update",
                "name" => "Subject Edit",
                "group" => "Academic"
            ],
            //subject end
            [   "slug" => "student.store",
                "name" => "Student Create",
                "group" => "Academic"
            ],
            [   "slug" => "student.index",
                "name" => "Student View",
                "group" => "Academic"
            ],
            [   "slug" => "student.list_by_filter",
                "name" => "Student View",
                "group" => "Academic"
            ],
            [   "slug" => "student.create",
                "name" => "Student Create",
                "group" => "Academic"
            ],
            [   "slug" => "student.status",
                "name" => "Student Edit",
                "group" => "Academic"
            ],
            [   "slug" => "student.destroy",
                "name" => "Student Delete",
                "group" => "Academic"
            ],
            [   "slug" => "student.update",
                "name" => "Student Edit",
                "group" => "Academic"
            ],
            [   "slug" => "student.show",
                "name" => "Student View",
                "group" => "Academic"
            ],
            [   "slug" => "student.edit",
                "name" => "Student Edit",
                "group" => "Academic"
            ],
            [   "slug" => "teacher.index",
                "name" => "Teacher View",
                "group" => "Academic"
            ],
            [   "slug" => "teacher.store",
                "name" => "Teacher Create",
                "group" => "Academic"
            ],
            [   "slug" => "teacher.create",
                "name" => "Teacher Create",
                "group" => "Academic"
            ],
            [   "slug" => "teacher.status",
                "name" => "Teacher Edit",
                "group" => "Academic"
            ],
            [   "slug" => "teacher.destroy",
                "name" => "Teacher Delete",
                "group" => "Academic"
            ],
            [   "slug" => "teacher.update",
                "name" => "Teacher Edit",
                "group" => "Academic"
            ],
            [   "slug" => "teacher.show",
                "name" => "Teacher View",
                "group" => "Academic"
            ],
            [   "slug" => "teacher.edit",
                "name" => "Teacher Edit",
                "group" => "Academic"
            ],
            // student attendance
            [   "slug" => "student_attendance.index",
                "name" => "Student Attendance View",
                "group" => "Academic"
            ],
            [   "slug" => "student_attendance.store",
                "name" => "Student Attendance Create",
                "group" => "Academic"
            ],
            [   "slug" => "student_attendance.create",
                "name" => "Student Attendance Create",
                "group" => "Academic"
            ],
            [   "slug" => "student_attendance.status",
                "name" => "Student Attendance Edit",
                "group" => "Academic"
            ],
            [   "slug" => "student_attendance.edit",
                "name" => "Student Attendance Bulk Edit",
                "group" => "Academic"
            ],
            [   "slug" => "student_attendance.update",
                "name" => "Student Attendance Bulk Update",
                "group" => "Academic"
            ],
            //student attendance end
        ];

        $websitePermissionList = [
            [
                "slug" => "class_profile.index",
                "name" => "Class Profile View",
                "group" => "Website"
            ],
            [
                "slug" => "class_profile.store",
                "name" => "Class Profile Create",
                "group" => "Website"
            ],
            [
                "slug" => "class_profile.create",
                "name" => "Class Profile Create",
                "group" => "Website"
            ],
            [
                "slug" => "class_profile.show",
                "name" => "Class Profile View",
                "group" => "Website"
            ],
            [
                "slug" => "class_profile.update",
                "name" => "Class Profile Edit",
                "group" => "Website"
            ],
            [
                "slug" => "class_profile.destroy",
                "name" => "Class Profile Delete",
                "group" => "Website"
            ],
            [
                "slug" => "class_profile.edit",
                "name" => "Class Profile Edit",
                "group" => "Website"
            ],
            [   "slug" => "event.index",
                "name" => "Event View",
                "group" => "Website"
            ],
            [   "slug" => "event.store",
                "name" => "Event Create",
                "group" => "Website"
            ],
            [   "slug" => "event.create",
                "name" => "Event Create",
                "group" => "Website"
            ],
            [   "slug" => "event.destroy",
                "name" => "Event Delete",
                "group" => "Website"
            ],
            [   "slug" => "event.show",
                "name" => "Event View",
                "group" => "Website"
            ],
            [   "slug" => "event.update",
                "name" => "Event Edit",
                "group" => "Website"
            ],
            [   "slug" => "event.edit",
                "name" => "Event Edit",
                "group" => "Website"
            ],
            [   "slug" => "teacher_profile.index",
                "name" => "Teacher Profile View",
                "group" => "Website"
            ],
            [   "slug" => "teacher_profile.store",
                "name" => "Teacher Profile Create",
                "group" => "Website"
            ],
            [   "slug" => "teacher_profile.create",
                "name" => "Teacher Profile Create",
                "group" => "Website"
            ],
            [   "slug" => "teacher_profile.update",
                "name" => "Teacher Profile Edit",
                "group" => "Website"
            ],
            [   "slug" => "teacher_profile.show",
                "name" => "Teacher Profile View",
                "group" => "Website"
            ],
            [   "slug" => "teacher_profile.destroy",
                "name" => "Teacher Profile Delete",
                "group" => "Website"
            ],
            [   "slug" => "teacher_profile.edit",
                "name" => "Teacher Profile Edit",
                "group" => "Website"
            ],
            [   "slug" => "site.about_content",
                "name" => "Site About Content Edit",
                "group" => "Website"
            ],
            [   "slug" => "site.about_content",
                "name" => "Site About Content Edit",
                "group" => "Website"
            ],
            [   "slug" => "site.about_content_image",
                "name" => "Site About Content Edit",
                "group" => "Website"
            ],
            [   "slug" => "site.about_content_image",
                "name" => "Site About Content Edit",
                "group" => "Website"
            ],
            [   "slug" => "site.about_content_image_delete",
                "name" => "Site About Content Delete",
                "group" => "Website"
            ],
            [   "slug" => "site.analytics",
                "name" => "Site Analytics Setting Edit",
                "group" => "Website"
            ],
            [   "slug" => "site.analytics",
                "name" => "Site Analytics Setting Edit",
                "group" => "Website"
            ],
            [   "slug" => "site.contact_us",
                "name" => "Site Contact Us Edit",
                "group" => "Website"
            ],
            [   "slug" => "site.contact_us",
                "name" => "Site Contact Us Edit",
                "group" => "Website"
            ],
            [   "slug" => "site.dashboard",
                "name" => "Site Dashboard View",
                "group" => "Website"
            ],
            [   "slug" => "site.faq_delete",
                "name" => "Site FAQ Delete",
                "group" => "Website"
            ],
            [   "slug" => "site.faq",
                "name" => "Site FAQ Create",
                "group" => "Website"
            ],
            [   "slug" => "site.faq",
                "name" => "Site FAQ Create",
                "group" => "Website"
            ],
            [   "slug" => "site.gallery",
                "name" => "Site Gallery View",
                "group" => "Website"
            ],
            [   "slug" => "site.gallery_image",
                "name" => "Site Gallery Create",
                "group" => "Website"
            ],
            [   "slug" => "site.gallery_image",
                "name" => "Site Gallery Create",
                "group" => "Website"
            ],
            [   "slug" => "site.gallery_image_delete",
                "name" => "Site Gallery Delete",
                "group" => "Website"
            ],
            [   "slug" => "site.service",
                "name" => "Site Service Edit",
                "group" => "Website"
            ],
            [   "slug" => "site.service",
                "name" => "Site Service Edit",
                "group" => "Website"
            ],
            [   "slug" => "site.settings",
                "name" => "Site Settings Edit",
                "group" => "Website"
            ],
            [   "slug" => "site.settings",
                "name" => "Site Settings Edit",
                "group" => "Website"
            ],
            [   "slug" => "site.statistic",
                "name" => "Site Statistic Edit",
                "group" => "Website"
            ],
            [   "slug" => "site.statistic",
                "name" => "Site Statistic Edit",
                "group" => "Website"
            ],
            [   "slug" => "site.subscribe",
                "name" => "Site Subscriber View",
                "group" => "Website"
            ],
            [   "slug" => "site.testimonial",
                "name" => "Site Testimonial View",
                "group" => "Website"
            ],
            [   "slug" => "site.testimonial_delete",
                "name" => "Site Testimonial Delete",
                "group" => "Website"
            ],
            [   "slug" => "site.testimonial_create",
                "name" => "Site Testimonial Create",
                "group" => "Website"
            ],
            [   "slug" => "site.testimonial_create",
                "name" => "Site Testimonial Create",
                "group" => "Website"
            ],
            [   "slug" => "site.timeline",
                "name" => "Site Timeline Create",
                "group" => "Website"
            ],
            [   "slug" => "site.timeline",
                "name" => "Site Timeline Create",
                "group" => "Website"
            ],
            [   "slug" => "site.timeline_delete",
                "name" => "Site Timeline Delete",
                "group" => "Website"
            ],
            [   "slug" => "slider.index",
                "name" => "Slider View",
                "group" => "Website"
            ],
            [   "slug" => "slider.store",
                "name" => "Slider Create",
                "group" => "Website"
            ],
            [   "slug" => "slider.create",
                "name" => "Slider Create",
                "group" => "Website"
            ],
            [   "slug" => "slider.destroy",
                "name" => "Slider Delete",
                "group" => "Website"
            ],
            [   "slug" => "slider.update",
                "name" => "Slider Edit",
                "group" => "Website"
            ],
            [   "slug" => "slider.show",
                "name" => "Slider View",
                "group" => "Website"
            ],
            [   "slug" => "slider.edit",
                "name" => "Slider Edit",
                "group" => "Website"
            ]
        ];

        $hrmPermissionList = [
            // Employee
            [   "slug" => "hrm.employee.index",
                "name" => "Employee View",
                "group" => "HRM"
            ],
            [   "slug" => "hrm.employee.store",
                "name" => "Employee Create",
                "group" => "HRM"
            ],
            [   "slug" => "hrm.employee.create",
                "name" => "Employee Create",
                "group" => "HRM"
            ],
            [   "slug" => "hrm.employee.status",
                "name" => "Employee Edit",
                "group" => "HRM"
            ],
            [   "slug" => "hrm.employee.destroy",
                "name" => "Employee Delete",
                "group" => "HRM"
            ],
            [   "slug" => "hrm.employee.update",
                "name" => "Employee Edit",
                "group" => "HRM"
            ],
            [   "slug" => "hrm.employee.show",
                "name" => "Employee View",
                "group" => "HRM"
            ],
            [   "slug" => "hrm.employee.edit",
                "name" => "Employee Edit",
                "group" => "HRM"
            ],
            // Employee
            // Leave
            [   "slug" => "hrm.leave.index",
                "name" => "Leave View",
                "group" => "HRM"
            ],
            [   "slug" => "hrm.leave.store",
                "name" => "Leave Create",
                "group" => "HRM"
            ],
            [   "slug" => "hrm.leave.create",
                "name" => "Leave Create",
                "group" => "HRM"
            ],
            [   "slug" => "hrm.leave.destroy",
                "name" => "Leave Delete",
                "group" => "HRM"
            ],
            [   "slug" => "hrm.leave.update",
                "name" => "Leave Edit",
                "group" => "HRM"
            ],
            [   "slug" => "hrm.leave.show",
                "name" => "Leave View",
                "group" => "HRM"
            ],
            [   "slug" => "hrm.leave.edit",
                "name" => "Leave Edit",
                "group" => "HRM"
            ],
            // Leave
            // Work Outside
            [   "slug" => "hrm.work_outside.index",
                "name" => "Work Outside View",
                "group" => "HRM"
            ],
            [   "slug" => "hrm.work_outside.create",
                "name" => "Work Outside Create",
                "group" => "HRM"
            ],
            [   "slug" => "hrm.work_outside.store",
                "name" => "Work Outside Create",
                "group" => "HRM"
            ],
            [   "slug" => "hrm.work_outside.status",
                "name" => "Work Outside Approve",
                "group" => "HRM"
            ],
            [   "slug" => "hrm.work_outside.destroy",
                "name" => "Work Outside Delete",
                "group" => "HRM"
            ],
            // Work Outside
            // Policy
            [   "slug" => "hrm.policy",
                "name" => "Policy View",
                "group" => "HRM"
            ],
            [   "slug" => "hrm.policy",
                "name" => "Policy Create",
                "group" => "HRM"
            ],
            // Policy
            // employee attendance
            [   "slug" => "employee_attendance.index",
                "name" => "Employee Attendance View",
                "group" => "HRM"
            ],
            [   "slug" => "employee_attendance.store",
                "name" => "Employee Attendance Create",
                "group" => "HRM"
            ],
            [   "slug" => "employee_attendance.create",
                "name" => "Employee Attendance Create",
                "group" => "HRM"
            ],
            [   "slug" => "employee_attendance.status",
                "name" => "Employee Attendance Edit",
                "group" => "HRM"
            ],
            //employee attendance end
        ];

        $examPermissionList = [
            // Exam
            [   "slug" => "exam.index",
                "name" => "Exam View",
                "group" => "Exam"
            ],
            [   "slug" => "exam.create",
                "name" => "Exam Create",
                "group" => "Exam"
            ],
            [   "slug" => "exam.store",
                "name" => "Exam Create",
                "group" => "Exam"
            ],
            [   "slug" => "exam.edit",
                "name" => "Exam Edit",
                "group" => "Exam"
            ],
            [   "slug" => "exam.update",
                "name" => "Exam Edit",
                "group" => "Exam"
            ],
            [   "slug" => "exam.status",
                "name" => "Exam Edit",
                "group" => "Exam"
            ],
            [   "slug" => "exam.destroy",
                "name" => "Exam Delete",
                "group" => "Exam"
            ],
            // Exam End
            // Grade
            [   "slug" => "exam.grade.index",
                "name" => "Grade View",
                "group" => "Exam"
            ],
            [   "slug" => "exam.grade.create",
                "name" => "Grade Create",
                "group" => "Exam"
            ],
            [   "slug" => "exam.grade.store",
                "name" => "Grade Create",
                "group" => "Exam"
            ],
            [   "slug" => "exam.grade.edit",
                "name" => "Grade Edit",
                "group" => "Exam"
            ],
            [   "slug" => "exam.grade.update",
                "name" => "Grade Edit",
                "group" => "Exam"
            ],
            [   "slug" => "exam.grade.destroy",
                "name" => "Grade Delete",
                "group" => "Exam"
            ],
            // Grade End
            // Exam rule
            [   "slug" => "exam.rule.index",
                "name" => "Exam Rule View",
                "group" => "Exam"
            ],
            [   "slug" => "exam.rule.create",
                "name" => "Exam Rule Create",
                "group" => "Exam"
            ],
            [   "slug" => "exam.rule.store",
                "name" => "Exam Rule Create",
                "group" => "Exam"
            ],
            [   "slug" => "exam.rule.edit",
                "name" => "Exam Rule Edit",
                "group" => "Exam"
            ],
            [   "slug" => "exam.rule.update",
                "name" => "Exam Rule Edit",
                "group" => "Exam"
            ],
            [   "slug" => "exam.rule.destroy",
                "name" => "Exam Rule Delete",
                "group" => "Exam"
            ],
            // Exam rule End
            // Exam Marks
            [   "slug" => "marks.index",
                "name" => "Marks View",
                "group" => "Exam"
            ],
            [   "slug" => "marks.create",
                "name" => "Marks Create",
                "group" => "Exam"
            ],
            [   "slug" => "marks.store",
                "name" => "Marks Create",
                "group" => "Exam"
            ],
            [   "slug" => "marks.edit",
                "name" => "Marks Edit",
                "group" => "Exam"
            ],
            [   "slug" => "marks.update",
                "name" => "Marks Edit",
                "group" => "Exam"
            ],
            // Exam Marks End
            // Exam Result
            [   "slug" => "result.index",
                "name" => "Result View",
                "group" => "Exam"
            ],
            [   "slug" => "result.roster",
                "name" => "Master Mark Roster View",
                "group" => "Exam"
            ],
            [   "slug" => "result.report_cards",
                "name" => "Bulk Report Cards Print",
                "group" => "Exam"
            ],
            [   "slug" => "result.create",
                "name" => "Result Create",
                "group" => "Exam"
            ],
            [   "slug" => "result.delete",
                "name" => "Result Delete",
                "group" => "Exam"
            ],
            // Exam Result End
            // Promotion
            [   "slug" => "promotion.create",
                "name" => "Promotion Create",
                "group" => "Exam"
            ],
            [   "slug" => "promotion.store",
                "name" => "Promotion Create",
                "group" => "Exam"
            ],
            // Promotion End
        ];


        $reportsPermissionList = [
            // Report
            [
                "slug" => "report.student_monthly_attendance",
                "name" => "Student Monthly Attendance View",
                "group" => "Report"
            ],
            [
                "slug" => "report.student_list",
                "name" => "Student List View",
                "group" => "Report"
            ],
            [
                "slug" => "report.employee_list",
                "name" => "Employee List View",
                "group" => "Report"
            ],
            [
                "slug" => "report.employee_monthly_attendance",
                "name" => "Employee Monthly Attendance View",
                "group" => "Report"
            ],
            // Report
        ];

        $operationsPermissionList = [
            // Fees & Accounting
            ["slug" => "fees.categories", "name" => "Fee Categories View", "group" => "Fees & Accounting"],
            ["slug" => "fees.categories_store", "name" => "Fee Categories Create", "group" => "Fees & Accounting"],
            ["slug" => "fees.categories_destroy", "name" => "Fee Categories Delete", "group" => "Fees & Accounting"],
            ["slug" => "fees.structures", "name" => "Fee Structures View", "group" => "Fees & Accounting"],
            ["slug" => "fees.structures_store", "name" => "Fee Structures Create", "group" => "Fees & Accounting"],
            ["slug" => "fees.structures_destroy", "name" => "Fee Structures Delete", "group" => "Fees & Accounting"],
            ["slug" => "fees.invoices", "name" => "Student Fee Invoices View", "group" => "Fees & Accounting"],
            ["slug" => "fees.invoices_bulk", "name" => "Bulk Fee Invoice Generate", "group" => "Fees & Accounting"],
            ["slug" => "fees.invoices_store", "name" => "Student Fee Invoice Create", "group" => "Fees & Accounting"],
            ["slug" => "fees.invoice_show", "name" => "Student Fee Invoice Detail", "group" => "Fees & Accounting"],
            ["slug" => "fees.payment_collect", "name" => "Fee Payment Collect", "group" => "Fees & Accounting"],
            ["slug" => "fees.receipt", "name" => "Fee Receipt Print", "group" => "Fees & Accounting"],
            ["slug" => "fees.reports", "name" => "Fee Reports View", "group" => "Fees & Accounting"],
            ["slug" => "fees.send_reminders", "name" => "Fee Due Reminders Send", "group" => "Fees & Accounting"],

            // Timetable
            ["slug" => "timetable.index", "name" => "Class Timetable Manage", "group" => "Timetable"],
            ["slug" => "timetable.store", "name" => "Class Timetable Create", "group" => "Timetable"],
            ["slug" => "timetable.destroy", "name" => "Class Timetable Delete", "group" => "Timetable"],
            ["slug" => "timetable.print", "name" => "Class Timetable Print", "group" => "Timetable"],
            ["slug" => "timetable.my", "name" => "My Timetable View", "group" => "Timetable"],

            // Library
            ["slug" => "library.books", "name" => "Library Books View", "group" => "Library"],
            ["slug" => "library.books_store", "name" => "Library Books Create", "group" => "Library"],
            ["slug" => "library.books_destroy", "name" => "Library Books Delete", "group" => "Library"],
            ["slug" => "library.issues", "name" => "Library Issues View", "group" => "Library"],
            ["slug" => "library.issue_store", "name" => "Library Book Issue", "group" => "Library"],
            ["slug" => "library.return_book", "name" => "Library Book Return", "group" => "Library"],

            // Payroll
            ["slug" => "payroll.structures", "name" => "Salary Structures View", "group" => "Payroll"],
            ["slug" => "payroll.structures_store", "name" => "Salary Structures Save", "group" => "Payroll"],
            ["slug" => "payroll.runs", "name" => "Payroll Runs View", "group" => "Payroll"],
            ["slug" => "payroll.runs_store", "name" => "Payroll Run Generate", "group" => "Payroll"],
            ["slug" => "payroll.run_show", "name" => "Payroll Run Detail", "group" => "Payroll"],
            ["slug" => "payroll.run_approve", "name" => "Payroll Run Approve", "group" => "Payroll"],
            ["slug" => "payroll.payslip", "name" => "Employee Payslip Print", "group" => "Payroll"],

            // Assignments & LMS
            ["slug" => "assignments.index", "name" => "Assignments View", "group" => "Assignments & LMS"],
            ["slug" => "assignments.store", "name" => "Assignments Create", "group" => "Assignments & LMS"],
            ["slug" => "assignments.show", "name" => "Assignment Detail", "group" => "Assignments & LMS"],
            ["slug" => "assignments.submit", "name" => "Assignment Submit", "group" => "Assignments & LMS"],
            ["slug" => "assignments.grade", "name" => "Assignment Grade", "group" => "Assignments & LMS"],
            ["slug" => "assignments.download", "name" => "Assignment File Download", "group" => "Assignments & LMS"],
            ["slug" => "assignments.destroy", "name" => "Assignment Delete", "group" => "Assignments & LMS"],

            // Announcements & Parent Portal
            ["slug" => "announcements.feed", "name" => "Announcements Feed View", "group" => "Common"],
            ["slug" => "settings.academic_calendar", "name" => "Academic Calendar View", "group" => "Common"],
            ["slug" => "settings.academic_calendar_store", "name" => "Academic Calendar Create", "group" => "Settings"],
            ["slug" => "settings.academic_calendar_seed", "name" => "Academic Calendar Seed Ethiopian Holidays", "group" => "Settings"],
            ["slug" => "settings.academic_calendar_destroy", "name" => "Academic Calendar Delete", "group" => "Settings"],
            ["slug" => "settings.templates", "name" => "Notification Templates View", "group" => "Settings"],
            ["slug" => "settings.templates_update", "name" => "Notification Templates Edit", "group" => "Settings"],
            ["slug" => "settings.templates_reset", "name" => "Notification Templates Reset", "group" => "Settings"],
            ["slug" => "announcements.index", "name" => "Announcements Manage", "group" => "Parent Portal & Notices"],
            ["slug" => "announcements.store", "name" => "Announcement Publish", "group" => "Parent Portal & Notices"],
            ["slug" => "announcements.destroy", "name" => "Announcement Delete", "group" => "Parent Portal & Notices"],
            ["slug" => "parents.links", "name" => "Parent-Student Links View", "group" => "Parent Portal & Notices"],
            ["slug" => "parents.links_store", "name" => "Parent-Student Link Create", "group" => "Parent Portal & Notices"],
            ["slug" => "parents.links_destroy", "name" => "Parent-Student Link Delete", "group" => "Parent Portal & Notices"],
            ["slug" => "parents.my_children", "name" => "Parent Portal View", "group" => "Parent Portal & Notices"],

            // Official Documents
            ["slug" => "documents.id_cards", "name" => "Student ID Cards View", "group" => "Official Documents"],
            ["slug" => "documents.id_cards_print", "name" => "Student ID Cards Print", "group" => "Official Documents"],
            ["slug" => "documents.employee_id_cards", "name" => "Staff ID Cards View", "group" => "Official Documents"],
            ["slug" => "documents.employee_id_cards_print", "name" => "Staff ID Cards Print", "group" => "Official Documents"],
            ["slug" => "documents.transcript", "name" => "Official Transcript View", "group" => "Official Documents"],
            ["slug" => "documents.clearances", "name" => "Transfer Clearances View", "group" => "Official Documents"],
            ["slug" => "documents.clearance_issue", "name" => "Transfer Clearance Issue", "group" => "Official Documents"],
            ["slug" => "documents.clearance_print", "name" => "Transfer Clearance Print", "group" => "Official Documents"],
            ["slug" => "admissions.continue", "name" => "Student Continuation Portal", "group" => "Admissions"],
            ["slug" => "admissions.continue_store", "name" => "Student Continuation Submit", "group" => "Admissions"],
            ["slug" => "admissions.toggle", "name" => "Open or Close Online Admissions", "group" => "Admissions"],
        ];

        // Merge duplicate slugs in the source list before inserting system permissions.
        $permissionList = array_merge($commonPermissionList, $exclusiveAdministratorPermissionList,
            $administratorPermissionList, $academicPermissionList, $websitePermissionList, $hrmPermissionList,
            $examPermissionList, $reportsPermissionList, $operationsPermissionList);

        $permissions = [];
        foreach ($permissionList as $permission) {
            if (!isset($permissions[$permission['slug']])) {
                $permissions[$permission['slug']] = $permission;
            }
        }

        $superAdminOnlyPermissionSlugs = array_merge(
            array_column($exclusiveAdministratorPermissionList, 'slug'),
            [
                'app_log',
                'user.permission',
                'settings.institute',
                'settings.report',
                'settings.sms_gateway',
                'settings.sms_gateway_test',
                'settings.payment_gateways',
                'site.settings',
                'site.analytics',
            ]
        );

        DB::transaction(function () use ($permissions, $superAdminOnlyPermissionSlugs) {
            foreach ($permissions as $permission) {
                if (!DB::table('permissions')->where('slug', $permission['slug'])->exists()) {
                    DB::table('permissions')->insert(array_merge($permission, [
                        'created_at' => now(),
                    ]));
                }
            }

            $permissionRecords = DB::table('permissions')
                ->whereIn('slug', array_keys($permissions))
                ->orderBy('id')
                ->get(['id', 'slug', 'group'])
                ->groupBy('slug');

            $commonPermissionIds = [];
            foreach ($permissionRecords as $slug => $records) {
                $permission = $records->first();

                if ($permission->group === 'Common') {
                    $commonPermissionIds[] = $permission->id;
                }
            }

            $admin = Role::find(AppHelper::USER_ADMIN);
            if (!$admin) {
                throw new RuntimeException('Cannot initialize permissions: the Admin system role is missing.');
            }

            $adminPermissionIds = [];
            $restrictedPermissionIds = [];
            foreach ($permissionRecords as $slug => $records) {
                $permission = $records->first();
                if (in_array($slug, $superAdminOnlyPermissionSlugs, true)) {
                    $restrictedPermissionIds[] = $permission->id;
                } else {
                    $adminPermissionIds[] = $permission->id;
                }
            }

            if ($restrictedPermissionIds) {
                DB::table('roles_permissions')
                    ->where('role_id', $admin->id)
                    ->whereIn('permission_id', $restrictedPermissionIds)
                    ->whereNull('deleted_at')
                    ->update([
                        'deleted_at' => now(),
                        'deleted_by' => 0,
                        'updated_at' => now(),
                        'updated_by' => 0,
                    ]);

                foreach ($restrictedPermissionIds as $permissionId) {
                    Cache::forget('permission_role'.$permissionId);
                }
            }

            $systemRoleIds = [
                AppHelper::USER_TEACHER,
                AppHelper::USER_STUDENT,
                AppHelper::USER_PARENTS,
                AppHelper::USER_ACCOUNTANT,
                AppHelper::USER_LIBRARIAN,
                AppHelper::USER_RECEPTIONIST,
            ];
            $roles = Role::whereIn('id', $systemRoleIds)->get()->keyBy('id');
            if ($roles->count() !== count($systemRoleIds)) {
                throw new RuntimeException('Cannot initialize permissions: one or more system roles are missing.');
            }

            $this->attachMissingPermissions($admin->id, $adminPermissionIds);
            foreach ($systemRoleIds as $roleId) {
                $this->attachMissingPermissions($roleId, $commonPermissionIds);
            }

            $roleSpecificSlugs = [
                AppHelper::USER_TEACHER => [
                    'timetable.my',
                    'student_attendance.edit',
                    'student_attendance.update',
                    'assignments.index',
                    'assignments.store',
                    'assignments.show',
                    'assignments.grade',
                    'assignments.download',
                    'assignments.destroy',
                    'marks.edit',
                    'marks.update',
                    'result.roster',
                    'result.report_cards',
                    'announcements.index',
                    'announcements.store',
                ],
                AppHelper::USER_STUDENT => [
                    'admissions.continue',
                    'admissions.continue_store',
                    'timetable.my',
                    'assignments.index',
                    'assignments.show',
                    'assignments.submit',
                    'assignments.download',
                ],
                AppHelper::USER_PARENTS => [
                    'parents.my_children',
                ],
                AppHelper::USER_ACCOUNTANT => [
                    'fees.categories',
                    'fees.categories_store',
                    'fees.categories_destroy',
                    'fees.structures',
                    'fees.structures_store',
                    'fees.structures_destroy',
                    'fees.invoices',
                    'fees.invoices_bulk',
                    'fees.invoices_store',
                    'fees.invoice_show',
                    'fees.payment_collect',
                    'fees.receipt',
                    'fees.reports',
                    'fees.send_reminders',
                    'payroll.structures',
                    'payroll.structures_store',
                    'payroll.runs',
                    'payroll.runs_store',
                    'payroll.run_show',
                    'payroll.run_approve',
                    'payroll.payslip',
                ],
                AppHelper::USER_LIBRARIAN => [
                    'library.books',
                    'library.books_store',
                    'library.books_destroy',
                    'library.issues',
                    'library.issue_store',
                    'library.return_book',
                ],
                AppHelper::USER_RECEPTIONIST => [
                    'student.index',
                    'student.show',
                    'student.list_by_filter',
                    'teacher.index',
                    'teacher.show',
                    'timetable.index',
                    'timetable.print',
                    'report.student_list',
                ],
            ];

            foreach ($roleSpecificSlugs as $roleId => $slugs) {
                $ids = [];
                foreach ($slugs as $slug) {
                    if (isset($permissionRecords[$slug])) {
                        $ids[] = $permissionRecords[$slug]->first()->id;
                    }
                }
                if ($ids) {
                    $this->attachMissingPermissions($roleId, $ids);
                }
            }

            // Ensure Teacher role does not retain admin-only Exam, Grade, or Website management permissions
            $teacherRevokedIds = [];
            foreach ([
                'exam.create',
                'exam.store',
                'exam.edit',
                'exam.update',
                'exam.status',
                'exam.grade.create',
                'exam.grade.store',
                'exam.grade.edit',
                'exam.grade.update',
                'teacher_profile.index',
                'teacher_profile.show',
                'teacher_profile.create',
                'teacher_profile.store',
                'teacher_profile.edit',
                'teacher_profile.update',
                'site.gallery_image',
            ] as $slug) {
                if (isset($permissionRecords[$slug])) {
                    foreach ($permissionRecords[$slug] as $permRec) {
                        $teacherRevokedIds[] = $permRec->id;
                    }
                }
            }
            if ($teacherRevokedIds) {
                DB::table('roles_permissions')
                    ->where('role_id', AppHelper::USER_TEACHER)
                    ->whereIn('permission_id', $teacherRevokedIds)
                    ->whereNull('deleted_at')
                    ->update([
                        'deleted_at' => now(),
                        'deleted_by' => 0,
                        'updated_at' => now(),
                        'updated_by' => 0,
                    ]);
                foreach ($teacherRevokedIds as $permissionId) {
                    Cache::forget('permission_role'.$permissionId);
                }
            }

            // Ensure Student role never retains staff-only attendance/marks management permissions
            $studentRevokedIds = [];
            foreach ([
                'student_attendance.index',
                'student_attendance.edit',
                'student_attendance.update',
                'marks.index',
            ] as $slug) {
                if (isset($permissionRecords[$slug])) {
                    $studentRevokedIds[] = $permissionRecords[$slug]->first()->id;
                }
            }
            if ($studentRevokedIds) {
                DB::table('roles_permissions')
                    ->where('role_id', AppHelper::USER_STUDENT)
                    ->whereIn('permission_id', $studentRevokedIds)
                    ->whereNull('deleted_at')
                    ->update([
                        'deleted_at' => now(),
                        'deleted_by' => 0,
                        'updated_at' => now(),
                        'updated_by' => 0,
                    ]);
                foreach ($studentRevokedIds as $permissionId) {
                    Cache::forget('permission_role'.$permissionId);
                }
            }

            // Ensure Receptionist role does not retain academic structure management permissions
            $receptionistRevokedIds = [];
            foreach ([
                'academic.class',
                'academic.section',
                'academic.subject',
            ] as $slug) {
                if (isset($permissionRecords[$slug])) {
                    foreach ($permissionRecords[$slug] as $permRec) {
                        $receptionistRevokedIds[] = $permRec->id;
                    }
                }
            }
            if ($receptionistRevokedIds) {
                DB::table('roles_permissions')
                    ->where('role_id', AppHelper::USER_RECEPTIONIST)
                    ->whereIn('permission_id', $receptionistRevokedIds)
                    ->whereNull('deleted_at')
                    ->update([
                        'deleted_at' => now(),
                        'deleted_by' => 0,
                        'updated_at' => now(),
                        'updated_by' => 0,
                    ]);
                foreach ($receptionistRevokedIds as $permissionId) {
                    Cache::forget('permission_role'.$permissionId);
                }
            }

            $registrar = Role::whereRaw('LOWER(name) = ?', ['registrar'])->first();
            if (!$registrar) {
                throw new RuntimeException('Cannot initialize permissions: the Registrar role is missing.');
            }

            $registrarPermissionIds = $commonPermissionIds;
            foreach ([
                'admissions.review_index',
                'admissions.toggle',
                'admissions.review_decision',
                'admissions.review_document',
                'student.index',
                'student.show',
                'student.list_by_filter',
                'student.create',
                'student.store',
                'parents.links',
                'parents.links_store',
                'parents.links_destroy',
                'documents.id_cards',
                'documents.id_cards_print',
                'documents.employee_id_cards',
                'documents.employee_id_cards_print',
                'documents.transcript',
                'result.roster',
                'result.report_cards',
                'documents.clearances',
                'documents.clearance_issue',
                'documents.clearance_print',
            ] as $slug) {
                if (isset($permissionRecords[$slug])) {
                    $registrarPermissionIds[] = $permissionRecords[$slug]->first()->id;
                }
            }
            $this->attachMissingPermissions($registrar->id, array_unique($registrarPermissionIds));
        });

        Cache::forget('app_permissions');
    }

    private function attachMissingPermissions($roleId, array $permissionIds)
    {
        foreach ($permissionIds as $permissionId) {
            $exists = DB::table('roles_permissions')
                ->where('role_id', $roleId)
                ->where('permission_id', $permissionId)
                ->exists();

            if (!$exists) {
                DB::table('roles_permissions')->insert([
                    'role_id' => $roleId,
                    'permission_id' => $permissionId,
                    'created_at' => now(),
                    'updated_at' => now(),
                    'created_by' => 0,
                    'updated_by' => 0,
                ]);
                Cache::forget('permission_role'.$permissionId);
            }
        }
    }
}
