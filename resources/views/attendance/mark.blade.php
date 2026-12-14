@extends('layouts.app')
@section('title', 'Take Attendance - Attendance Register')
@section('header_title', "Today's Attendance")
@section('header_meta')
<div class="text-sm text-green-100 mt-1">{{ \Carbon\Carbon::parse($today)->format('l, d F Y') }}</div>

<style>
/* Clearer, more readable student attendance rows */
.student-attendance-row{
    display:flex!important;flex-wrap:nowrap!important;align-items:center!important;
    padding:12px!important;gap:10px!important;
    border-color:#dce5de!important;border-radius:14px!important;
    box-shadow:0 2px 7px rgba(27,55,42,.06)!important;
    transition:border-color .18s ease,box-shadow .18s ease,transform .18s ease;
}
.student-attendance-row:hover{border-color:#a9c0af!important;box-shadow:0 5px 13px rgba(27,55,42,.10)!important;transform:translateY(-1px)}
.student-attendance-row>div:first-child{width:36px!important;height:36px!important;min-width:36px;font-size:13px!important;font-weight:700!important}
.student-attendance-row>div:nth-child(2){flex:1 1 auto!important;min-width:0!important}
.student-attendance-row .student-name-line{display:flex;flex-wrap:wrap;align-items:baseline;column-gap:8px;row-gap:2px}
.student-attendance-row .student-name{font-size:14px!important;line-height:1.35!important;font-weight:700!important}
.student-attendance-row .student-mobile{font-size:11px!important;line-height:1.3!important}
.student-attendance-row .attendance-week-history{margin-top:3px;min-width:0}
.student-attendance-row .attendance-week-days{display:flex;flex-wrap:nowrap;align-items:center;gap:4px;overflow:hidden}
.student-attendance-row .attendance-day{display:inline-flex;align-items:center;gap:3px;padding:2px 5px;border-radius:6px;font-size:10px;line-height:1.2;font-weight:700;white-space:nowrap}
.student-attendance-row .attendance-day-date{color:#64756a}
.student-attendance-row .attendance-day-present{background:#dcfce7;color:#166534}
.student-attendance-row .attendance-day-absent{background:#fee2e2;color:#991b1b}
.student-attendance-row .attendance-day-none{background:#f1f5f9;color:#64748b}
.student-attendance-row>div:nth-child(3){width:auto!important;flex:0 0 auto!important;display:flex!important;flex-wrap:nowrap!important;gap:5px!important}
.student-attendance-row>div:nth-child(3) span{font-size:11px!important;padding:7px 9px!important;border-radius:8px!important}
.student-attendance-row .present-option,.student-attendance-row .absent-option{font-size:11px!important;padding:7px 9px!important;border-radius:8px!important}
@media(max-width:639px){
    .student-attendance-row{padding:9px!important;gap:7px!important}
    .student-attendance-row>div:first-child{width:32px!important;height:32px!important;min-width:32px}
    .student-attendance-row .student-name{font-size:13px!important}
    .student-attendance-row .attendance-day{padding:2px 4px;font-size:9px}
    .student-attendance-row>div:nth-child(3){gap:4px!important}
    .student-attendance-row .present-option,.student-attendance-row .absent-option{padding:6px 7px!important;font-size:10px!important}
}
@media(prefers-reduced-motion:reduce){.student-attendance-row{transition:none}.student-attendance-row:hover{transform:none}}
</style>

@endsection

@section('content')

<style>
/* Take Attendance: clear, consistent class-status cards */
.class-status-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:12px; }
.class-status-card {
  position:relative; display:flex; flex-direction:column; justify-content:center;
  min-height:88px; padding:14px 15px; border:1px solid var(--class-border,#dbe5df)!important;
  border-left:4px solid var(--class-accent,#43866a)!important; border-radius:14px!important;
  background:var(--class-bg,#eff8f2)!important; color:#183b2b!important;
  text-decoration:none!important; box-shadow:0 2px 7px rgba(20,55,38,.06);
  transition:transform .18s ease,box-shadow .18s ease,border-color .18s ease,background .18s ease;
}
.class-status-card:nth-child(5n+1){--class-bg:#edf7f1;--class-border:#cce6d5;--class-accent:#278052}
.class-status-card:nth-child(5n+2){--class-bg:#eef4ff;--class-border:#d1def8;--class-accent:#4776c5}
.class-status-card:nth-child(5n+3){--class-bg:#fff7e9;--class-border:#f1dfb9;--class-accent:#c58a27}
.class-status-card:nth-child(5n+4){--class-bg:#f5f0ff;--class-border:#e0d4f6;--class-accent:#8661bf}
.class-status-card:nth-child(5n){--class-bg:#fff0f0;--class-border:#f2d2d2;--class-accent:#c65c5c}
.class-status-card:hover { transform:translateY(-3px); box-shadow:0 8px 18px rgba(24,59,43,.13); border-color:var(--class-accent)!important; }
.class-status-card:focus-visible { outline:3px solid rgba(39,128,82,.25); outline-offset:2px; }
.class-status-card.is-current { background:#e1f3e8!important; border:2px solid #278052!important; border-left:5px solid #17633d!important; box-shadow:0 3px 12px rgba(39,128,82,.14); }
.class-status-card .class-status-title { font-size:14px; line-height:1.35; font-weight:800; color:#183b2b; }
.class-status-card .class-status-meta { margin-top:7px; font-size:12px; line-height:1.35; font-weight:700; }
.class-status-card .class-status-meta.is-complete { color:#187347; }
.class-status-card .class-status-meta.is-pending { color:#98620b; }
@media(min-width:640px){.class-status-grid{grid-template-columns:repeat(3,minmax(0,1fr));}}
@media(min-width:1024px){.class-status-grid{grid-template-columns:repeat(5,minmax(0,1fr));}}
@media(max-width:420px){.class-status-grid{gap:9px}.class-status-card{min-height:78px;padding:11px 10px;border-radius:12px!important}.class-status-card .class-status-title{font-size:13px}.class-status-card .class-status-meta{font-size:11px}}
@media(prefers-reduced-motion:reduce){.class-status-card{transition:none}.class-status-card:hover{transform:none}}
</style>


@if(!empty($error))
<div class="bg-red-50 border border-red-200 text-absent rounded-xl p-4 mb-5 text-sm">{{ $error }}</div>
@else

<div class="bg-white border border-gray-200 rounded-xl p-4 mb-5 shadow-sm flex flex-wrap items-center justify-between gap-3">
    <div>
        <div class="text-xs font-semibold text-ink-soft uppercase tracking-wide">Today</div>
        <div class="text-lg font-bold text-forest-deep">{{ \Carbon\Carbon::parse($today)->format('l') }}</div>
        <div class="text-sm text-ink-soft">
            {{ \Carbon\Carbon::parse($today)->format('d F Y') }}@if($currentClass) · Class {{ $currentClass }}@endif
        </div>
    </div>
    @if(collect($studentRows)->contains('is_marked', true) || $isAdminUser)
    <div class="flex gap-3">
        <div class="bg-green-50 text-present font-bold px-4 py-2 rounded-xl text-center">
            <div class="text-xl">{{ collect($studentRows)->where('is_marked', true)->where('is_present', true)->count() }}</div>
            <div class="text-xs font-semibold">Present</div>
        </div>
        <div class="bg-red-50 text-absent font-bold px-4 py-2 rounded-xl text-center">
            <div class="text-xl">{{ collect($studentRows)->where('is_marked', true)->where('is_present', false)->count() }}</div>
            <div class="text-xs font-semibold">Absent</div>
        </div>
        <div class="bg-gray-50 text-ink-soft font-bold px-4 py-2 rounded-xl text-center">
            <div class="text-xl">{{ count($studentRows) }}</div>
            <div class="text-xs font-semibold">Total</div>
        </div>
    </div>
    @endif
</div>

@if(session('saved'))
<div class="bg-green-50 border border-green-200 text-forest rounded-xl p-4 mb-5 text-sm">
    Attendance saved successfully.
    @if(session('sms_queued_count'))· {{ session('sms_queued_count') }} absence SMS queued for background delivery.@endif
</div>
@endif

@if($alreadyMarked && !$isAdminUser && !session('saved'))
<div class="bg-amber-50 border border-amber-200 text-amber-800 rounded-xl p-4 mb-5 text-sm">
    Attendance for this class has already been taken today. It can only be taken once per day.
</div>
@endif

@if(session('sms_warning'))
<div class="bg-red-50 border border-red-200 text-absent rounded-xl p-4 mb-5 text-sm">{{ session('sms_warning') }}</div>
@endif

@if($showClassSelector)
<form method="get" class="bg-white border border-gray-200 rounded-xl p-4 mb-5 shadow-sm flex flex-wrap gap-3 items-end">
    <div class="flex-1 min-w-[160px]">
        <label class="block text-xs font-semibold text-ink-soft mb-1.5">Select Class</label>
        <select name="class" onchange="this.form.submit()" class="w-full border border-gray-300 rounded-lg px-3 py-2.5 text-sm focus:outline-none focus:border-forest">
            <option value="">-- Choose a class --</option>
            @foreach($allClasses as $c)
            <option value="{{ $c['name'] }}" @if($c['is_selected']) selected @endif>Class {{ $c['name'] }}</option>
            @endforeach
        </select>
    </div>
</form>
@endif

@if(!empty($classStatuses))
<div class="bg-white border border-gray-200 rounded-xl p-4 mb-5 shadow-sm">
    <div class="text-xs font-semibold text-ink-soft uppercase tracking-wide mb-3">Today's class status</div>
    <div class="class-status-grid">
        @foreach($classStatuses as $status)
        <a href="?class={{ $status['name'] }}" class="class-status-card {{ $status['name'] == $currentClass ? 'is-current' : '' }}">
            <div class="class-status-title">Class {{ $status['name'] }}</div>
            @if($status['is_complete'])
            <div class="class-status-meta is-complete">Complete · {{ $status['student_count'] }}</div>
            @else
            <div class="class-status-meta is-pending">Pending: {{ $status['attendance_count'] }}/{{ $status['student_count'] }}</div>
            @endif
        </a>
        @endforeach
    </div>
</div>
@endif

@if(count($studentRows))
<form method="post" action="{{ route('attendance.store') }}" id="attForm" onsubmit="return confirmSave();">
    @csrf
    @if($showClassSelector && $currentClass)
    <input type="hidden" name="class" value="{{ $currentClass }}">
    @endif

    <div class="space-y-2 mb-6">
        @foreach($studentRows as $item)
        <div class="student-attendance-row bg-white border border-gray-200 rounded-xl p-3 flex flex-nowrap items-center gap-3 shadow-sm">
            <div class="w-9 h-9 rounded-full border-2 border-gold flex items-center justify-center text-xs font-bold text-gold flex-shrink-0 bg-gold/5">
                {{ $item['student']->roll_no }}
            </div>
            <div class="flex-1 min-w-0">
                <div class="student-name-line">
                    <div class="student-name text-forest-deep break-words">{{ $item['student']->name }}</div>
                    @if($item['student']->parent_mobile)
                    <div class="student-mobile text-ink-soft">{{ $item['student']->parent_mobile }}</div>
                    @else
                    <div class="student-mobile text-absent">No phone</div>
                    @endif
                </div>
                <div class="attendance-week-history" aria-label="Last five active attendance days">
                    <div class="attendance-week-days">
                        @foreach(($item['history'] ?? []) as $day)
                        <div class="attendance-day attendance-day-{{ $day['status'] }}" title="{{ \Carbon\Carbon::parse($day['date'])->format('l, d M Y') }}: {{ $day['status'] === 'present' ? 'Present' : ($day['status'] === 'absent' ? 'Absent' : 'Not recorded') }}">
                            <span class="attendance-day-date">{{ \Carbon\Carbon::parse($day['date'])->format('d') }}</span>
                            <span>{{ $day['status'] === 'present' ? 'P' : ($day['status'] === 'absent' ? 'A' : '—') }}</span>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
            <div class="w-auto flex flex-nowrap gap-1.5 flex-shrink-0 justify-end">
                @if($alreadyMarked && !$isAdminUser)
                    @if($item['is_present'])
                    <span class="px-3 py-1.5 rounded-lg text-[11px] font-bold bg-present text-white">Present</span>
                    @else
                    <span class="px-3 py-1.5 rounded-lg text-[11px] font-bold bg-absent text-white">Absent</span>
                    @endif
                @else
                    <label class="cursor-pointer">
                        <input type="radio" name="att_{{ $item['student']->id }}" value="present" class="peer sr-only" @if($item['present_checked']) checked @endif>
                        <span class="present-option block text-center whitespace-nowrap px-2.5 py-2 rounded-lg text-[11px] font-bold bg-white border border-gray-200 text-ink-soft peer-checked:bg-present peer-checked:text-white peer-checked:border-present transition">Present</span>
                    </label>
                    <label class="cursor-pointer">
                        <input type="radio" name="att_{{ $item['student']->id }}" value="absent" class="peer sr-only" @if($item['absent_checked']) checked @endif>
                        <span class="absent-option block text-center whitespace-nowrap px-2.5 py-2 rounded-lg text-[11px] font-bold bg-white border border-gray-200 text-ink-soft peer-checked:bg-absent peer-checked:text-white peer-checked:border-absent transition">Absent</span>
                    </label>
                @endif
            </div>
        </div>
        @endforeach
    </div>

    @if(!$alreadyMarked || $isAdminUser)
    <div class="sticky bottom-4">
        <button type="submit" class="w-full bg-forest text-white font-bold py-3.5 rounded-xl shadow-lg hover:bg-forest-deep transition text-base">
            Save Attendance & Send SMS
        </button>
    </div>
    @endif
</form>

<script>
    function syncAttendanceButtons(input) {
        const row = input.closest('.student-attendance-row');
        if (!row) return;
        const presentInput = row.querySelector('input[value="present"]');
        const presentButton = row.querySelector('.present-option');
        const absentButton = row.querySelector('.absent-option');
        if (!presentButton || !absentButton) return;
        presentButton.className = 'present-option block text-center whitespace-nowrap px-2.5 py-2 rounded-lg text-[11px] font-bold transition border';
        absentButton.className = 'absent-option block text-center whitespace-nowrap px-2.5 py-2 rounded-lg text-[11px] font-bold transition border';
        if (presentInput && presentInput.checked) {
            presentButton.classList.add('bg-present', 'text-white', 'border-present');
            absentButton.classList.add('bg-white', 'text-ink-soft', 'border-gray-200');
        } else {
            presentButton.classList.add('bg-white', 'text-ink-soft', 'border-gray-200');
            absentButton.classList.add('bg-absent', 'text-white', 'border-absent');
        }
    }
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.student-attendance-row input[type="radio"]').forEach(function (input) {
            input.addEventListener('change', function () { syncAttendanceButtons(input); });
            if (input.checked) syncAttendanceButtons(input);
        });
    });
    function confirmSave() { return confirm("Save attendance and send SMS?"); }
</script>

@elseif($showClassSelector && !$currentClass)
<div class="text-center text-ink-soft py-16 bg-white border border-gray-200 rounded-2xl">
    Please select a class above to take attendance.
</div>
@else
<div class="text-center text-ink-soft py-16 bg-white border border-gray-200 rounded-2xl">
    No students found in this class yet.
</div>
@endif

@endif
@endsection
