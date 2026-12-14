<?php

namespace App\Http\Controllers;

use App\Jobs\SendTeacherAbsenceSms;
use App\Models\Teacher;
use App\Models\TeacherAbsenceSms;
use App\Models\TeacherAttendance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TeacherAttendanceController extends Controller
{
    public function show(Request $request)
    {
        $today = now('Asia/Dhaka')->toDateString();
        $teachers = Teacher::orderBy('id')->get();
        $attendanceMap = TeacherAttendance::whereDate('date', $today)->get()->keyBy('teacher_id');

        $teacherRows = $teachers->map(function ($teacher) use ($attendanceMap) {
            $record = $attendanceMap->get($teacher->id);

            return [
                'teacher' => $teacher,
                'is_marked' => $record !== null,
                'is_present' => $record ? (bool) $record->is_present : true,
            ];
        });

        $fullTimeRows = $teacherRows->filter(fn ($row) => $row['teacher']->employment_type === Teacher::EMPLOYMENT_FULL)->values();
        $partTimeRows = $teacherRows->filter(fn ($row) => $row['teacher']->employment_type === Teacher::EMPLOYMENT_PART)->values();

        $fullMarked = $fullTimeRows->where('is_marked', true);
        $partMarked = $partTimeRows->where('is_marked', true);

        return view('teacher-attendance.mark', [
            'today' => $today,
            'fullAlreadyMarked' => $fullMarked->isNotEmpty(),
            'partAlreadyMarked' => $partMarked->isNotEmpty(),
            'fullTimeRows' => $fullTimeRows,
            'partTimeRows' => $partTimeRows,
            'fullPresent' => $fullMarked->where('is_present', true)->count(),
            'fullAbsent' => $fullMarked->where('is_present', false)->count(),
            'partPresent' => $partMarked->where('is_present', true)->count(),
            'partAbsent' => $partMarked->where('is_present', false)->count(),
            'totalTeachers' => $teachers->count(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'section' => ['required', 'in:full,part'],
        ]);

        $today = now('Asia/Dhaka')->toDateString();
        $employmentType = $validated['section'] === 'full'
            ? Teacher::EMPLOYMENT_FULL
            : Teacher::EMPLOYMENT_PART;

        $smsIdsToDispatch = [];

        DB::transaction(function () use ($request, $today, $employmentType, &$smsIdsToDispatch) {
            $teachers = Teacher::where('employment_type', $employmentType)
                ->orderBy('id')
                ->get();

            $existing = TeacherAttendance::whereIn('teacher_id', $teachers->pluck('id'))
                ->whereDate('date', $today)
                ->lockForUpdate()
                ->get()
                ->keyBy('teacher_id');

            foreach ($teachers as $teacher) {
                $status = $request->input("att_{$teacher->id}", 'present');
                if (!in_array($status, ['present', 'absent'], true)) {
                    continue;
                }

                $isPresent = $status === 'present';
                $previous = $existing->get($teacher->id);
                $becameAbsent = false;

                if (!$previous) {
                    TeacherAttendance::create([
                        'teacher_id' => $teacher->id,
                        'date' => $today,
                        'is_present' => $isPresent,
                    ]);
                    $becameAbsent = !$isPresent;
                } elseif ((bool) $previous->is_present !== $isPresent) {
                    $previous->is_present = $isPresent;
                    $previous->save();
                    $becameAbsent = !$isPresent;
                }

                // Notify only for a new absence or Present -> Absent transition.
                // Re-saving an existing absence, or changing Absent -> Present,
                // must not send another SMS.
                if ($becameAbsent) {
                    $existingSms = TeacherAbsenceSms::where('teacher_id', $teacher->id)
                        ->whereDate('date', $today)
                        ->first();

                    if (!$existingSms) {
                        $sms = TeacherAbsenceSms::create([
                            'teacher_id' => $teacher->id,
                            'date' => $today,
                        ]);
                        $smsIdsToDispatch[] = $sms->id;
                    }
                }
            }
        });

        // Dispatch only after attendance and its SMS outbox have committed.
        foreach ($smsIdsToDispatch as $smsId) {
            SendTeacherAbsenceSms::dispatch($smsId)->afterCommit();
        }

        return redirect()->route('teacher-attendance.show')
            ->with('saved', true)
            ->with('saved_type', $validated['section'])
            ->with('sms_queued_count', count($smsIdsToDispatch));
    }
}
