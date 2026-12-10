<?php

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\Branch;
use App\Models\Course;
use App\Models\CoursePackage;
use App\Models\Instructor;
use App\Models\School;
use App\Models\Student;
use App\Models\Vehicle;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class A1DemoDataSeeder extends Seeder
{
    private const SCHOOL_SLUG = 'a1-driving-academy';
    private const DEMO_EMAIL_DOMAIN = 'a1-driving-academy.test';

    public function run(): void
    {
        DB::transaction(function (): void {
            $school = School::where('slug', self::SCHOOL_SLUG)->firstOrFail();
            $demoPassword = env('DEMO_SEED_PASSWORD');
            if (!is_string($demoPassword) || strlen($demoPassword) < 12) {
                throw new RuntimeException(
                    'Set DEMO_SEED_PASSWORD to a password of at least 12 characters in your local .env before seeding.'
                );
            }
            $password = Hash::make($demoPassword);

            $branches = [];
            foreach ([
                [
                    'slug' => 'main-demo-branch',
                    'name' => 'Main Demo Branch',
                    'email' => 'main@' . self::DEMO_EMAIL_DOMAIN,
                ],
                [
                    'slug' => 'north-demo-branch',
                    'name' => 'North Demo Branch',
                    'email' => 'north@' . self::DEMO_EMAIL_DOMAIN,
                ],
            ] as $index => $data) {
                $branch = Branch::firstOrCreate(
                    ['school_id' => $school->id, 'slug' => $data['slug']],
                    [
                        'name' => $data['name'],
                        'email' => $data['email'],
                        'address' => 'Synthetic test location ' . ($index + 1),
                        'is_active' => true,
                        'sort_order' => $index + 1,
                    ]
                );

                if ($branch->name !== $data['name']) {
                    throw new RuntimeException("The A1 demo branch slug {$data['slug']} is already in use.");
                }

                $branches[$data['slug']] = $branch;
            }

            $tdc = Course::firstOrCreate(
                ['school_id' => $school->id, 'title' => 'Theoretical Driving Course (TDC)'],
                [
                    'description' => 'Sample 15-hour theoretical driving course for test accounts.',
                    'course_type' => 'theoretical',
                    'license_type' => 'non_professional',
                    'hours_required' => 15,
                    'duration_hours' => 15,
                    'price' => 2000,
                    'max_students' => 20,
                    'type' => 'Theoretical',
                    'vehicle_type' => 'Car',
                    'status' => 'active',
                    'sort_order' => 1,
                    'features' => ['Traffic rules', 'Road signs', 'Defensive driving'],
                ]
            );

            $pdc = Course::firstOrCreate(
                ['school_id' => $school->id, 'title' => 'Practical Driving Course (PDC)'],
                [
                    'description' => 'Sample 10-hour practical driving course for test accounts.',
                    'course_type' => 'practical',
                    'license_type' => 'non_professional',
                    'hours_required' => 10,
                    'duration_hours' => 10,
                    'price' => 5000,
                    'max_students' => 20,
                    'type' => 'Practical',
                    'vehicle_type' => 'Car',
                    'status' => 'active',
                    'sort_order' => 2,
                    'features' => ['Vehicle operation', 'Parking', 'Safe road driving'],
                ]
            );

            $combo = Course::firstOrCreate(
                ['school_id' => $school->id, 'title' => 'TDC + PDC Combo Course'],
                [
                    'description' => 'Sample combined theoretical and practical driving course.',
                    'course_type' => 'combo',
                    'license_type' => 'non_professional',
                    'hours_required' => 25,
                    'duration_hours' => 25,
                    'price' => 6800,
                    'max_students' => 20,
                    'type' => 'Combo',
                    'vehicle_type' => 'Car',
                    'status' => 'active',
                    'sort_order' => 3,
                    'features' => ['15-hour theory', '10-hour practical training'],
                    'combo_course_ids' => [$tdc->id, $pdc->id],
                ]
            );

            foreach ([
                [$tdc, 'TDC Demo 15-Hour', 15, 0, 2000, 1],
                [$pdc, 'PDC Demo 10-Hour', 0, 10, 5000, 2],
                [$combo, 'Combo Demo 25-Hour', 15, 10, 6800, 3],
            ] as [$course, $name, $tdcHours, $pdcHours, $price, $sortOrder]) {
                CoursePackage::firstOrCreate(
                    ['course_id' => $course->id, 'name' => $name],
                    [
                        'transmission_type' => 'automatic',
                        'vehicle_type' => 'Car',
                        'price' => $price,
                        'training_hours' => $tdcHours + $pdcHours,
                        'tdc_hours' => $tdcHours,
                        'pdc_hours' => $pdcHours,
                        'description' => 'Synthetic A1 demo package.',
                        'is_popular' => $sortOrder === 3,
                        'sort_order' => $sortOrder,
                    ]
                );
            }

            $sedanCategory = $school->vehicleCategories()->where('name', 'Sedan')->first();
            if (!$sedanCategory) {
                throw new RuntimeException('The A1 school is missing its default Sedan vehicle category.');
            }

            foreach ([
                [
                    'license_plate' => 'A1DEMO001',
                    'model' => 'A1 Demo Sedan 1',
                    'transmission' => 'automatic',
                    'branch' => 'main-demo-branch',
                ],
                [
                    'license_plate' => 'A1DEMO002',
                    'model' => 'A1 Demo Sedan 2',
                    'transmission' => 'manual',
                    'branch' => 'north-demo-branch',
                ],
            ] as $data) {
                $vehicle = Vehicle::firstOrCreate(
                    ['license_plate' => $data['license_plate']],
                    [
                        'school_id' => $school->id,
                        'branch_id' => $branches[$data['branch']]->id,
                        'category_id' => $sedanCategory->id,
                        'model' => $data['model'],
                        'transmission' => $data['transmission'],
                        'status' => 'active',
                        'notes' => 'Synthetic demo vehicle.',
                    ]
                );

                if ((int) $vehicle->school_id !== (int) $school->id) {
                    throw new RuntimeException("The demo vehicle plate {$data['license_plate']} is already assigned elsewhere.");
                }
            }

            foreach ([
                ['name' => 'A1 Demo Admin 1', 'email' => 'admin1@' . self::DEMO_EMAIL_DOMAIN],
                ['name' => 'A1 Demo Admin 2', 'email' => 'admin2@' . self::DEMO_EMAIL_DOMAIN],
            ] as $data) {
                $admin = Admin::firstOrCreate(
                    ['email' => $data['email']],
                    [
                        'school_id' => $school->id,
                        'name' => $data['name'],
                        'password' => $password,
                        'role' => Admin::ROLE_SCHOOL_ADMIN,
                        'is_active' => true,
                    ]
                );

                if ((int) $admin->school_id !== (int) $school->id) {
                    throw new RuntimeException("The demo admin email {$data['email']} is already assigned elsewhere.");
                }
            }

            foreach ([
                [
                    'name' => 'A1 Demo Branch Manager 1',
                    'email' => 'manager1@' . self::DEMO_EMAIL_DOMAIN,
                    'branch' => 'main-demo-branch',
                ],
                [
                    'name' => 'A1 Demo Branch Manager 2',
                    'email' => 'manager2@' . self::DEMO_EMAIL_DOMAIN,
                    'branch' => 'north-demo-branch',
                ],
            ] as $data) {
                $manager = Admin::firstOrCreate(
                    ['email' => $data['email']],
                    [
                        'school_id' => $school->id,
                        'branch_id' => $branches[$data['branch']]->id,
                        'name' => $data['name'],
                        'password' => $password,
                        'role' => Admin::ROLE_BRANCH_SECRETARY,
                        'is_active' => true,
                    ]
                );

                if (
                    (int) $manager->school_id !== (int) $school->id
                    || (int) $manager->branch_id !== (int) $branches[$data['branch']]->id
                    || $manager->role !== Admin::ROLE_BRANCH_SECRETARY
                ) {
                    throw new RuntimeException("The demo branch manager email {$data['email']} is already assigned elsewhere.");
                }
            }

            foreach ([
                [
                    'name' => 'A1 Demo Instructor 1',
                    'email' => 'instructor1@' . self::DEMO_EMAIL_DOMAIN,
                    'branch' => 'main-demo-branch',
                    'license' => 'A1-DEMO-LIC-001',
                    'courses' => [$tdc->id, $combo->id],
                ],
                [
                    'name' => 'A1 Demo Instructor 2',
                    'email' => 'instructor2@' . self::DEMO_EMAIL_DOMAIN,
                    'branch' => 'north-demo-branch',
                    'license' => 'A1-DEMO-LIC-002',
                    'courses' => [$pdc->id, $combo->id],
                ],
            ] as $data) {
                Instructor::firstOrCreate(
                    ['school_id' => $school->id, 'email' => $data['email']],
                    [
                        'branch_id' => $branches[$data['branch']]->id,
                        'name' => $data['name'],
                        'password' => $password,
                        'contact' => null,
                        'status' => 'active',
                        'availability' => 'available',
                        'license_number' => $data['license'],
                        'license_status' => 'verified',
                        'restriction_codes' => ['A', 'B'],
                        'course_specializations' => $data['courses'],
                        'bio' => 'Synthetic A1 demo instructor.',
                    ]
                );
            }

            foreach ([
                ['name' => 'A1 Demo Student 1', 'email' => 'student1@' . self::DEMO_EMAIL_DOMAIN],
                ['name' => 'A1 Demo Student 2', 'email' => 'student2@' . self::DEMO_EMAIL_DOMAIN],
                ['name' => 'A1 Demo Student 3', 'email' => 'student3@' . self::DEMO_EMAIL_DOMAIN],
            ] as $index => $data) {
                $student = Student::firstOrCreate(
                    ['school_id' => $school->id, 'email' => $data['email']],
                    [
                        'branch_id' => array_values($branches)[$index % count($branches)]->id,
                        'name' => $data['name'],
                        'password' => $password,
                        'status' => 'active',
                        'experience_level' => 'new_driver',
                        'role' => 'student',
                        'enrollment_date' => now()->toDateString(),
                    ]
                );

                if ($student->role !== 'student') {
                    throw new RuntimeException("The demo student email {$data['email']} is already assigned another role.");
                }

                if (!$student->email_verified_at) {
                    $student->email_verified_at = now();
                    $student->save();
                }
            }

            foreach ([
                ['name' => 'A1 Demo Guest 1', 'email' => 'guest1@' . self::DEMO_EMAIL_DOMAIN],
                ['name' => 'A1 Demo Guest 2', 'email' => 'guest2@' . self::DEMO_EMAIL_DOMAIN],
                ['name' => 'A1 Demo Guest 3', 'email' => 'guest3@' . self::DEMO_EMAIL_DOMAIN],
            ] as $index => $data) {
                $guest = Student::firstOrCreate(
                    ['school_id' => $school->id, 'email' => $data['email']],
                    [
                        'branch_id' => array_values($branches)[$index % count($branches)]->id,
                        'name' => $data['name'],
                        'password' => $password,
                        'status' => 'active',
                        'experience_level' => 'new_driver',
                        'role' => 'guest',
                    ]
                );

                if ($guest->role !== 'guest') {
                    throw new RuntimeException("The demo guest email {$data['email']} is already assigned another role.");
                }

                if (!$guest->email_verified_at) {
                    $guest->email_verified_at = now();
                    $guest->save();
                }
            }

            $this->command->info(
                'A1 demo data ensured: 2 branches, 2 instructors, 2 vehicles, 3 courses, '
                . '3 students, 3 guests, 2 branch managers, and 2 additional admins.'
            );
        });
    }
}
