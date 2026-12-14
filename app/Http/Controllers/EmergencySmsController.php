<?php

namespace App\Http\Controllers;

use App\Models\Student;
use App\Models\Teacher;
use App\Models\EmergencySmsLog;
use App\Services\SmsService;
use App\Support\ClassChoices;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class EmergencySmsController extends Controller
{
    public function index(Request $request)
    {
        $classes = ClassChoices::all();
        $students = Student::withoutGlobalScopes()
            ->orderBy('class_name')
            ->orderBy('section')
            ->orderBy('roll_no')
            ->get(['id', 'name', 'class_name', 'section', 'roll_no', 'parent_mobile']);

        if ($request->isMethod('post')) {
            $validated = $request->validate([
                'target_type' => ['required', Rule::in(['all', 'class', 'student', 'teachers', 'all_with_teachers'])],
                'class_name' => ['nullable', 'string', Rule::in($classes)],
                'student_ids' => ['required_if:target_type,student', 'array'],
                'student_ids.*' => ['integer', 'distinct', 'exists:students,id'],
                'message' => ['required', 'string', 'max:1000'],
            ]);

            $targetType = $validated['target_type'];
            $messageText = trim($validated['message']);

            if ($messageText === '') {
                return back()->withErrors(['message' => 'Please write a notice before sending.'])->withInput();
            }

            $studentRecipients = collect();
            $teacherRecipients = collect();

            if ($targetType === 'class') {
                $className = (string) ($validated['class_name'] ?? '');
                if ($className === '' || !in_array($className, $classes, true)) {
                    return back()->withErrors(['class_name' => 'Please choose a valid class.'])->withInput();
                }
                $studentRecipients = Student::withoutGlobalScopes()->where('class_name', $className)->get();
            } elseif ($targetType === 'student') {
                $ids = array_values(array_unique(array_map('intval', $validated['student_ids'] ?? [])));
                if (!$ids) {
                    return back()->withErrors(['student_ids' => 'Please select at least one student.'])->withInput();
                }
                $studentRecipients = Student::withoutGlobalScopes()->whereIn('id', $ids)->get();
                if ($studentRecipients->isEmpty()) {
                    return back()->withErrors(['student_ids' => 'No valid students were selected.'])->withInput();
                }
            } elseif ($targetType === 'teachers') {
                $teacherRecipients = Teacher::orderBy('id')->get();
            } elseif ($targetType === 'all_with_teachers') {
                $studentRecipients = Student::withoutGlobalScopes()->get();
                $teacherRecipients = Teacher::orderBy('id')->get();
            } else {
                $studentRecipients = Student::withoutGlobalScopes()->get();
            }

            // Parents receive student notices; teachers receive notices on their own mobile.
            $recipients = $studentRecipients
                ->map(fn ($student) => [
                    'mobile' => $student->parent_mobile,
                    'kind' => 'student',
                    'id' => $student->id,
                ])
                ->concat($teacherRecipients->map(fn ($teacher) => [
                    'mobile' => $teacher->mobile,
                    'kind' => 'teacher',
                    'id' => $teacher->id,
                ]));

            $sent = 0;
            $failed = 0;
            $missingPhone = 0;
            $billedSegments = 0;
            $fullMessage = SmsService::appendSchoolName($messageText, false);
            $segmentsPerMessage = SmsService::segmentCount($fullMessage);

            foreach ($recipients as $recipient) {
                $mobile = trim((string) ($recipient['mobile'] ?? ''));
                if ($mobile === '') {
                    $missingPhone++;
                    continue;
                }

                $billingLog = null;
                try {
                    // Record billable units before sending so a delivered SMS cannot go unlogged.
                    $billingLog = EmergencySmsLog::create([
                        'sms_segments' => $segmentsPerMessage,
                        'sent_at' => now(),
                    ]);
                    [$success, $detail] = SmsService::send($mobile, $fullMessage);
                    if ($success) {
                        $sent++;
                        $billedSegments += $segmentsPerMessage;
                    } else {
                        $billingLog->delete();
                        $failed++;
                        Log::warning('Bulk SMS failed for recipient.', [
                            'recipient_type' => $recipient['kind'],
                            'recipient_id' => $recipient['id'],
                            'detail' => $detail,
                        ]);
                    }
                } catch (\\Throwable $exception) {
                    if ($billingLog) {
                        $billingLog->delete();
                    }
                    $failed++;
                    Log::error('Bulk SMS exception or billing-log failure.', [
                        'recipient_type' => $recipient['kind'],
                        'recipient_id' => $recipient['id'],
                        'error' => $exception->getMessage(),
                    ]);
                }
            }

            $summary = "Bulk SMS finished: {$sent} sent, {$failed} failed, {$missingPhone} skipped (no mobile number), {$recipients->count()} recipient(s) targeted.";
            return redirect()->route('emergency-sms.index')
                ->with('sms_summary', $summary)
                ->with('sms_billable_segments', $billedSegments);
        }

        $studentsData = $students->map(fn ($student) => [
            'id' => (string) $student->id,
            'name' => (string) $student->name,
            'className' => (string) $student->class_name,
            'section' => (string) ($student->section ?? ''),
            'roll' => (string) $student->roll_no,
        ])->values()->all();

        return view('sms.emergency', compact('classes', 'studentsData'));
    }
}
