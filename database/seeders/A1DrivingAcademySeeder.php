<?php

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\School;
use App\Models\SchoolSetting;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class A1DrivingAcademySeeder extends Seeder
{
    private const SCHOOL_NAME = 'A1 Driving Academy';
    private const SCHOOL_SLUG = 'a1-driving-academy';
    private const ADMIN_EMAIL = 'a1.mainadmin@gmail.com';

    public function run(): void
    {
        DB::transaction(function (): void {
            $school = School::firstOrCreate(
                ['slug' => self::SCHOOL_SLUG],
                [
                    'name' => self::SCHOOL_NAME,
                    'status' => 'active',
                    'timezone' => 'Asia/Manila',
                    'branding' => [
                        'logo' => null,
                        'colors' => [
                            'primary' => '#f01823',
                            'secondary' => '#ee464d',
                            'accent' => '#f67061',
                        ],
                    ],
                    'instructor_removal_notice_days' => 7,
                ]
            );

            if ($school->name !== self::SCHOOL_NAME) {
                throw new RuntimeException('The A1 Driving Academy slug is already assigned to another school.');
            }

            SchoolSetting::firstOrCreate(
                ['school_id' => $school->id],
                [
                    'booking_cutoff_hours' => 0,
                    'alert_threshold_pending' => 999,
                    'invitation_expiry_days' => 7,
                    'branch_secretary_limit_per_branch' => 3,
                    'require_instructor_license' => true,
                    'license_instructions' => [
                        [
                            'title' => 'Completing Theoretical Driving Course (TDC)',
                            'milestone' => 'tdc',
                            'description' => 'Completing A Theoretical Driving Course to Get your Certificate of Completion',
                        ],
                        [
                            'title' => 'Apply for Student Permit',
                            'milestone' => 'permit',
                            'description' => 'Visit any LTO branch with your TDC Certificate and Medical Certificate to secure your Student Permit.',
                        ],
                        [
                            'title' => 'Completing Practical Driving Course (PDC)',
                            'milestone' => 'pdc',
                            'description' => 'Once you have your permit, enroll in PDC to start hands-on driving with our professional instructors.',
                        ],
                        [
                            'title' => "LTO Driver's License Application",
                            'milestone' => 'license',
                            'description' => 'After finishing PDC and holding your permit for at least 31 days, you can apply for your Non-Professional License.',
                        ],
                    ],
                    'primary_color' => '#f01823',
                    'secondary_color' => '#ee464d',
                    'accent_color' => '#f67061',
                    'background_type' => 'color',
                    'background_color' => '#4f4b57',
                    'background_opacity' => 13,
                    'sidebar_bg_color' => '#ffffff',
                    'sidebar_text_color' => '#333333',
                    'sidebar_hover_color' => '#dddada',
                    'use_gradient_header' => false,
                    'header_text_color' => '#fcf2f2',
                    'login_header_layout' => 'horizontal',
                    'login_logo_image' => 'logos/a1-driving-academy/tF2BSzhRUFAx4SCgtoGdVGTV6MfwblaMmBmVUmFw.png',
                    'login_logo_position' => 'left',
                    'login_logo_size' => 40,
                    'login_school_name_text' => self::SCHOOL_NAME,
                    'login_show_school_name' => true,
                    'login_school_name_position' => 'left',
                    'login_school_name_size' => 24,
                    'login_welcome_text' => 'Welcome!',
                    'login_show_welcome_text' => false,
                    'login_welcome_position' => 'right',
                    'login_welcome_size' => 16,
                    'login_header_bg_type' => 'solid',
                    'login_header_bg_color' => '#c5313c',
                    'login_header_height' => 60,
                    'login_header_text_color' => '#ffffff',
                    'login_header_shadow' => true,
                    'register_welcome_text' => 'Student Registration',
                    'login_page_bg_type' => 'color',
                    'login_page_bg_color' => '#393444',
                    'login_page_bg_opacity' => 20,
                    'calendar_day_border' => '#dee2e6',
                    'calendar_day_hover' => '#fe8418',
                    'calendar_today_color' => '#8eeca5',
                    'button_primary_bg' => '#c5313c',
                    'button_primary_text' => '#ffffff',
                    'button_secondary_bg' => '#7a828a',
                    'button_secondary_text' => '#ffffff',
                    'button_success_bg' => '#28a745',
                    'button_success_text' => '#ffffff',
                    'button_danger_bg' => '#fe182f',
                    'button_danger_text' => '#ffffff',
                    'border_radius' => 8,
                    'button_border_radius' => 8,
                    'button_style' => 'solid',
                    'modal_header_bg' => '#e23039',
                    'modal_header_text' => '#ffffff',
                    'modal_border_color' => '#667eea',
                    'card_border_color' => '#e5e7eb',
                    'card_header_bg' => '#f9fafb',
                    'page_header_border' => '#667eea',
                    'badge_pending_bg' => '#fbbf24',
                    'badge_pending_text' => '#78350f',
                    'badge_approved_bg' => '#10b981',
                    'badge_approved_text' => '#065f46',
                    'badge_cancelled_bg' => '#ef4444',
                    'badge_cancelled_text' => '#7f1d1d',
                    'badge_pending_bold' => true,
                    'badge_approved_bold' => true,
                    'badge_cancelled_bold' => true,
                    'instructor_selection_mode' => 'auto_assign',
                    'enable_booking_queue' => true,
                    'booking_queue_days' => 3,
                    'advance_booking_days' => 0,
                    'enable_branches' => true,
                    'contact_email' => 'a1drivingacademy@gmail.com',
                    'max_file_size_mb' => 5,
                    'enforce_ph_contact' => true,
                    'min_tdc_duration_minutes' => 60,
                    'min_pdc_duration_minutes' => 60,
                    'enable_pii_masking' => true,
                    'admin_header_bg' => '#797979',
                    'admin_header_text' => '#ffffff',
                    'instructor_header_bg' => '#ed864e',
                    'instructor_header_text' => '#ffffff',
                    'student_header_bg' => '#de2336',
                    'student_header_text' => '#ffffff',
                ]
            );

            $existingAdmins = Admin::where('email', self::ADMIN_EMAIL)->get();
            $admin = $existingAdmins->first(
                fn (Admin $candidate): bool => (int) $candidate->school_id === (int) $school->id
            );

            if ($admin) {
                if ($admin->role !== Admin::ROLE_SCHOOL_ADMIN) {
                    throw new RuntimeException('The A1 main admin email is already assigned a different admin role.');
                }

                $this->command->info('A1 Driving Academy already exists; its school admin was left unchanged.');
                return;
            }

            if ($existingAdmins->isNotEmpty()) {
                throw new RuntimeException('The A1 main admin email is already assigned to another school.');
            }

            $password = env('A1_MAIN_ADMIN_PASSWORD');
            if (!is_string($password) || strlen($password) < 12) {
                throw new RuntimeException(
                    'Set A1_MAIN_ADMIN_PASSWORD to a password of at least 12 characters in your local .env before seeding.'
                );
            }

            Admin::create([
                'school_id' => $school->id,
                'name' => 'A1 Main Admin',
                'email' => self::ADMIN_EMAIL,
                'password' => $password,
                'role' => Admin::ROLE_SCHOOL_ADMIN,
                'is_active' => true,
                'must_reset_password' => true,
            ]);

            $this->command->info('A1 Driving Academy, its settings, and main admin were created.');
        });
    }
}
