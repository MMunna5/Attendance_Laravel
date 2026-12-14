<?php

namespace Tests\\Feature;

use App\\Jobs\\SendTeacherAbsenceSms;
use App\\Models\\Teacher;
use App\\Models\\User;
use Illuminate\\Foundation\\Testing\\RefreshDatabase;
use Illuminate\\Support\\Facades\\Queue;
use Tests\\TestCase;

class TeacherAttendanceEditingTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_edit_teacher_attendance_and_only_new_absence_is_queued(): void
    {
        Queue::fake();

        $admin = User::create([
            'name' => 'Attendance Admin',
            'username' => 'attendance-admin',
            'email' => 'attendance-admin@example.test',
            'password' => 'password123',
            'is_admin' => true,
        ]);

        $teacher = Teacher::create([
            'name' => 'Test Teacher',
            'mobile' => '01800000000',
            'assigned_classes' => '8',
            'employment_type' => Teacher::EMPLOYMENT_FULL,
        ]);

        $this->actingAs($admin)
            ->post(route('teacher-attendance.store'), [
                'section' => 'full',
                "att_{$teacher->id}" => 'absent',
            ])
            ->assertRedirect(route('teacher-attendance.show'));

        $this->assertDatabaseHas('teacher_attendances', [
            'teacher_id' => $teacher->id,
            'date' => now('Asia/Dhaka')->toDateString(),
            'is_present' => false,
        ]);
        $this->assertDatabaseCount('teacher_absence_sms', 1);
        Queue::assertPushed(SendTeacherAbsenceSms::class, 1);

        // Changing Absent -> Present updates the record but never sends SMS.
        $this->post(route('teacher-attendance.store'), [
            'section' => 'full',
            "att_{$teacher->id}" => 'present',
        ])->assertRedirect(route('teacher-attendance.show'));

        $this->assertDatabaseHas('teacher_attendances', [
            'teacher_id' => $teacher->id,
            'date' => now('Asia/Dhaka')->toDateString(),
            'is_present' => true,
        ]);

        // Returning to Absent on the same day must not duplicate the daily alert.
        $this->post(route('teacher-attendance.store'), [
            'section' => 'full',
            "att_{$teacher->id}" => 'absent',
        ])->assertRedirect(route('teacher-attendance.show'));

        $this->assertDatabaseCount('teacher_absence_sms', 1);
        Queue::assertPushed(SendTeacherAbsenceSms::class, 1);
    }

    public function test_non_admin_cannot_edit_teacher_attendance(): void
    {
        $user = User::create([
            'name' => 'Regular User',
            'username' => 'regular-user',
            'email' => 'regular-user@example.test',
            'password' => 'password123',
            'is_admin' => false,
        ]);

        $this->actingAs($user)
            ->post(route('teacher-attendance.store'), ['section' => 'full'])
            ->assertForbidden();
    }
}
