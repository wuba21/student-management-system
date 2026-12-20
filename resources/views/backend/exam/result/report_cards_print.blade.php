<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <title>Student Report Cards | {{ $appSettings['institute_settings']['short_name'] ?? config('app.name') }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: Arial, Helvetica, sans-serif;
            margin: 0;
            padding: 18px;
            color: #111;
            background: #f4f6f9;
        }
        .toolbar {
            max-width: 820px;
            margin: 0 auto 16px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #fff;
            border: 1px solid #d2d6de;
            padding: 10px 14px;
            border-radius: 4px;
        }
        .btn {
            display: inline-block;
            padding: 7px 14px;
            border-radius: 3px;
            text-decoration: none;
            font-size: 13px;
            cursor: pointer;
            border: 1px solid transparent;
        }
        .btn-primary { background: #1f4e78; color: #fff; }
        .btn-default { background: #f4f4f4; color: #333; border-color: #ccc; }
        .report-card {
            max-width: 820px;
            margin: 0 auto 22px;
            background: #fff;
            border: 2px solid #1f4e78;
            padding: 22px 26px;
            page-break-after: always;
        }
        .report-card:last-child { page-break-after: auto; }
        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid #1f4e78;
            padding-bottom: 10px;
            margin-bottom: 12px;
        }
        .school-title { margin: 0; font-size: 20px; color: #163a59; text-transform: uppercase; }
        .school-sub { margin: 2px 0 0; font-size: 12px; color: #444; }
        .meta-grid {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
            font-size: 13px;
        }
        .meta-grid td { padding: 5px 8px; border: 1px solid #d0d7de; }
        .marks-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
            font-size: 13px;
        }
        .marks-table th, .marks-table td {
            border: 1px solid #333;
            padding: 6px 8px;
        }
        .marks-table th { background: #eaf0f6; text-align: left; color: #163a59; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .summary-row {
            display: flex;
            justify-content: space-between;
            gap: 10px;
            margin-bottom: 22px;
        }
        .summary-box {
            flex: 1;
            border: 1px solid #1f4e78;
            padding: 8px 10px;
            text-align: center;
            background: #f9fbfd;
        }
        .summary-box .label { font-size: 11px; color: #555; text-transform: uppercase; }
        .summary-box .value { font-size: 16px; font-weight: 700; color: #163a59; margin-top: 2px; }
        .signatures {
            display: flex;
            justify-content: space-between;
            margin-top: 28px;
            font-size: 12px;
        }
        .sig-block { width: 30%; text-align: center; border-top: 1px solid #333; padding-top: 5px; }
        .status-pass { color: #155724; font-weight: bold; }
        .status-fail { color: #721c24; font-weight: bold; }
        @media print {
            body { background: #fff; padding: 0; }
            .toolbar { display: none !important; }
            .report-card { margin: 0 auto 12px; }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <div>
            <strong>Bulk Student Report Cards</strong> &mdash;
            {{ optional($classInfo)->name }}
            @if($sectionInfo) (Section {{ $sectionInfo->name }}) @endif
            | {{ optional($examInfo)->name }}
            | {{ $roster['summary']['student_count'] }} Card(s)
        </div>
        <div>
            <button type="button" class="btn btn-primary" onclick="window.print()">Print All Report Cards</button>
            <a href="{{ route('result.roster', request()->query()) }}" class="btn btn-default">Back to Master Roster</a>
        </div>
    </div>

    @forelse($roster['rows'] as $row)
        <div class="report-card">
            <div class="card-header">
                <div style="display:flex; align-items:center; gap:12px;">
                    <img src="{{ AppHelper::instituteAsset('logo_small', 'images/logo-xs.png', $appSettings) }}" alt="Logo" style="height:52px;">
                    <div>
                        <h2 class="school-title">{{ $appSettings['institute_settings']['name'] ?? config('app.name') }}</h2>
                        <p class="school-sub">{{ $appSettings['institute_settings']['address'] ?? '' }}</p>
                        <p class="school-sub"><strong>OFFICIAL ACADEMIC REPORT CARD</strong></p>
                    </div>
                </div>
                <div style="text-align:right; font-size:12px;">
                    <div><strong>Academic Year:</strong> {{ optional($academicYear)->title }}</div>
                    <div><strong>Exam:</strong> {{ optional($examInfo)->name }}</div>
                    <div><strong>Date:</strong> {{ \App\Http\Helpers\CalendarHelper::formatDual(now()) }}</div>
                </div>
            </div>

            <table class="meta-grid">
                <tr>
                    <td><strong>Student Name:</strong> {{ $row['student_name'] }}</td>
                    <td><strong>Regi No:</strong> {{ $row['regi_no'] }}</td>
                    <td><strong>Grade / Section:</strong> {{ optional($classInfo)->name }} - {{ $row['section_name'] }}</td>
                    <td><strong>Roll No:</strong> {{ $row['roll_no'] }}</td>
                </tr>
            </table>

            <table class="marks-table">
                <thead>
                    <tr>
                        <th width="8%">#</th>
                        <th>Subject</th>
                        <th class="text-right" width="16%">Total Mark</th>
                        <th class="text-center" width="14%">Grade</th>
                        <th class="text-right" width="14%">Point</th>
                        <th class="text-center" width="16%">Attendance</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($roster['subjects'] as $subject)
                        @php $entry = $row['subjects'][$subject->id] ?? null; @endphp
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td>{{ $subject->name }}</td>
                            <td class="text-right">{{ $entry && $entry['has_mark'] ? number_format($entry['marks'], 2) : '-' }}</td>
                            <td class="text-center">{{ $entry && $entry['has_mark'] ? $entry['grade'] : '-' }}</td>
                            <td class="text-right">{{ $entry && $entry['has_mark'] ? number_format($entry['point'], 2) : '-' }}</td>
                            <td class="text-center">{{ $entry && $entry['has_mark'] ? ($entry['present'] ? 'Present' : 'Absent') : '-' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="summary-row">
                <div class="summary-box">
                    <div class="label">Total Marks</div>
                    <div class="value">{{ number_format($row['total_marks'], 2) }}</div>
                </div>
                <div class="summary-box">
                    <div class="label">Average</div>
                    <div class="value">{{ number_format($row['average'], 2) }}%</div>
                </div>
                <div class="summary-box">
                    <div class="label">Rank in Class</div>
                    <div class="value">{{ $row['ordinal_rank'] }} / {{ $roster['summary']['student_count'] }}</div>
                </div>
                <div class="summary-box">
                    <div class="label">GPA / Grade</div>
                    <div class="value">{{ number_format($row['point'], 2) }} ({{ $row['grade'] }})</div>
                </div>
                <div class="summary-box">
                    <div class="label">Result</div>
                    <div class="value {{ $row['is_pass'] ? 'status-pass' : 'status-fail' }}">
                        {{ $row['is_pass'] ? 'PASS / PROMOTED' : 'NEEDS REVIEW' }}
                    </div>
                </div>
            </div>

            <div class="signatures">
                <div class="sig-block">Homeroom Teacher Signature</div>
                <div class="sig-block">School Seal</div>
                <div class="sig-block">Principal / Director Signature</div>
            </div>
        </div>
    @empty
        <div class="report-card" style="text-align:center;">
            No student records matched the selected filter.
        </div>
    @endforelse
</body>
</html>
