@extends('layouts.app')
@section('title', 'Teacher History - Attendance Register')
@section('header_title', $teacher->name . "'s Attendance")

@section('header_links')
<a href="{{ route('teacher-attendance-history') }}" class="nav-btn">
    <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
        <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
    </svg>
    Back
</a>
@endsection

@section('content')
<div class="bg-white border border-gray-200 rounded-xl p-4 mb-5 shadow-sm flex items-center justify-between flex-wrap gap-3">
    <div class="font-bold text-forest-deep">{{ $teacher->name }}</div>
    <div class="flex gap-2">
        <a href="?month={{ $prevMonth }}" class="bg-gray-100 text-ink text-xs font-bold px-3 py-2 rounded-lg hover:bg-gray-200">&larr; {{ $prevMonth }}</a>
        <span class="px-3 py-2 text-xs font-bold text-forest-deep">{{ $monthStr }}</span>
        <a href="?month={{ $nextMonth }}" class="bg-gray-100 text-ink text-xs font-bold px-3 py-2 rounded-lg hover:bg-gray-200">{{ $nextMonth }} &rarr;</a>
    </div>
</div>

<div class="grid grid-cols-3 gap-3 mb-6">
    <div class="bg-white border rounded-xl p-3 text-center"><div class="text-xs text-ink-soft">Present</div><div class="text-xl font-bold text-present">{{ $presentCount }}</div></div>
    <div class="bg-white border rounded-xl p-3 text-center"><div class="text-xs text-ink-soft">Absent</div><div class="text-xl font-bold text-absent">{{ $absentCount }}</div></div>
    <div class="bg-white border rounded-xl p-3 text-center"><div class="text-xs text-ink-soft">Marked</div><div class="text-xl font-bold text-forest-deep">{{ $totalMarked }}</div></div>
</div>

<div class="text-sm text-ink-soft mb-4">
    @if($teacher->mobile){{ $teacher->mobile }}@endif
</div>

<div class="font-display text-[11px] tracking-widest uppercase text-ink-soft mb-3">Attendance Dates · Change Status</div>
@if($attendanceRecords->isNotEmpty())
<div class="space-y-2.5">
    @foreach($attendanceRecords as $record)
    <div class="bg-white border border-gray-200 rounded-xl p-3.5 flex flex-wrap items-center justify-between gap-3 shadow-sm">
        <div class="font-semibold text-forest-deep">{{ $record->date->format('d M Y') }}</div>
        <div class="flex items-center gap-2">
            @if($record->is_present)
            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-green-50 text-present">Present</span>
            <form method="post" action="{{ route('history.correct-teacher-attendance', $teacher) }}">
                @csrf
                <input type="hidden" name="date" value="{{ $record->date->format('Y-m-d') }}">
                <input type="hidden" name="month" value="{{ $monthStr }}">
                <input type="hidden" name="status" value="absent">
                <button type="submit" class="bg-red-50 text-absent border border-red-200 text-xs font-bold px-3 py-1.5 rounded-lg hover:bg-red-100 transition">Mark Absent</button>
            </form>
            @else
            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-red-50 text-absent">Absent</span>
            <form method="post" action="{{ route('history.correct-teacher-attendance', $teacher) }}">
                @csrf
                <input type="hidden" name="date" value="{{ $record->date->format('Y-m-d') }}">
                <input type="hidden" name="month" value="{{ $monthStr }}">
                <input type="hidden" name="status" value="present">
                <button type="submit" class="bg-green-50 text-present border border-green-200 text-xs font-bold px-3 py-1.5 rounded-lg hover:bg-green-100 transition">Mark Present</button>
            </form>
            @endif
        </div>
    </div>
    @endforeach
</div>
@else
<div class="text-center text-ink-soft py-12 bg-white border border-gray-200 rounded-2xl">
    No attendance records found for this month.
</div>
@endif
@endsection
