<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Student Identity Cards</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: Arial, Helvetica, sans-serif;
            margin: 18px;
            background: #f5f7fa;
            color: #1e293b;
        }
        .actions {
            background: #ffffff;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 12px 16px;
            margin-bottom: 18px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
        }
        .btn {
            background: #1d4ed8;
            color: #ffffff;
            border: none;
            border-radius: 4px;
            padding: 8px 14px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }
        .btn-secondary {
            background: #475569;
        }
        .cards-list {
            display: flex;
            flex-direction: column;
            gap: 14px;
        }
        .card-pair {
            display: flex;
            flex-wrap: wrap;
            gap: 14px;
            page-break-inside: avoid;
            break-inside: avoid;
        }
        .id-card {
            width: 340px;
            min-height: 214px;
            background: #ffffff;
            border: 1.5px solid #1e3a5f;
            border-radius: 8px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            box-shadow: 0 1px 4px rgba(15, 23, 42, 0.08);
        }
        .card-header {
            background: #1e3a5f;
            color: #ffffff;
            padding: 7px 10px;
            display: flex;
            align-items: center;
            gap: 8px;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .card-header img.school-logo {
            width: 32px;
            height: 32px;
            object-fit: contain;
            background: #ffffff;
            border-radius: 4px;
            padding: 2px;
        }
        .card-header .school-title {
            line-height: 1.2;
            flex: 1;
        }
        .card-header .school-title strong {
            font-size: 11.5px;
            letter-spacing: 0.3px;
            display: block;
            text-transform: uppercase;
        }
        .card-header .school-title small {
            font-size: 9.5px;
            color: #dbeafe;
            display: block;
        }
        .card-badge {
            background: #f59e0b;
            color: #0f172a;
            font-size: 9px;
            font-weight: 700;
            text-transform: uppercase;
            text-align: center;
            padding: 2px 6px;
            letter-spacing: 0.6px;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .card-body {
            padding: 9px 10px 6px 10px;
            display: flex;
            gap: 10px;
            align-items: flex-start;
        }
        .student-photo {
            width: 74px;
            height: 88px;
            object-fit: cover;
            border: 1.5px solid #94a3b8;
            border-radius: 4px;
            background: #f8fafc;
        }
        .student-details {
            flex: 1;
            font-size: 10.5px;
            line-height: 1.38;
        }
        .student-details .name {
            font-size: 12px;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 3px;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 2px;
        }
        .student-details p {
            margin: 1.5px 0;
        }
        .student-details .lbl {
            color: #475569;
            font-weight: 600;
        }
        .barcode-wrap {
            padding: 2px 10px 6px 10px;
            text-align: center;
        }
        .barcode-wrap svg {
            max-width: 100%;
            height: 24px;
        }
        .barcode-code {
            font-size: 9px;
            letter-spacing: 1px;
            color: #334155;
            font-family: monospace;
        }
        .card-footer-strip {
            background: #f1f5f9;
            border-top: 1px solid #cbd5e1;
            padding: 4px 10px;
            font-size: 9px;
            color: #334155;
            display: flex;
            justify-content: space-between;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }
        .back-body {
            padding: 10px 12px;
            font-size: 10.2px;
            line-height: 1.45;
            flex: 1;
        }
        .back-body p { margin: 3px 0; }
        .signature-row {
            margin-top: 14px;
            display: flex;
            justify-content: space-between;
            font-size: 9.5px;
            color: #475569;
        }
        .sig-box {
            border-top: 1px solid #64748b;
            padding-top: 2px;
            width: 44%;
            text-align: center;
        }
        @media print {
            .actions { display: none !important; }
            body { margin: 6mm; background: #ffffff !important; }
            .id-card { box-shadow: none !important; }
        }
    </style>
</head>
<body>
    @php
        $settings = $appSettings ?? \App\Http\Helpers\AppHelper::getAppSettings(null, true);
        $institute = $settings['institute_settings'] ?? [];
        $schoolName = $institute['name'] ?? config('app.name', 'TINISHU METTI HIGH SCHOOL');
        $schoolAddress = $institute['address'] ?? '';
        $schoolPhone = $institute['phone_no'] ?? '';
        $schoolLogo = \App\Http\Helpers\AppHelper::instituteAsset('logo_small', 'images/logo-xs.png', $settings);
        $issueDateDual = \App\Http\Helpers\CalendarHelper::formatDual(now());
    @endphp

    <div class="actions">
        <div>
            <strong>{{ $schoolName }}</strong> &mdash; Showing {{ $registrations->count() }} Student ID Card(s)
        </div>
        <div>
            @if(!empty($showBack))
                <a class="btn btn-secondary" href="{{ request()->fullUrlWithQuery(['side' => 'front']) }}">Front Only</a>
            @else
                <a class="btn btn-secondary" href="{{ request()->fullUrlWithQuery(['side' => 'both']) }}">Show Front &amp; Back</a>
            @endif
            <button type="button" class="btn" onclick="window.print()">Print / Save PDF</button>
        </div>
    </div>

    @if($registrations->isEmpty())
        <p style="background:#fff;padding:16px;border:1px solid #cbd5e1;border-radius:6px;">
            No active student registrations matched your selection. Please return and select an Academic Year and Grade.
        </p>
    @else
        <div class="cards-list">
            @foreach($registrations as $reg)
                @php
                    $st = $reg->student;
                    $cardIdentifier = optional($st)->student_code ?: $reg->regi_no;
                    $emergencyPhone = optional($st)->guardian_phone_no
                        ?: optional($st)->father_phone_no
                        ?: optional($st)->mother_phone_no
                        ?: optional($st)->phone_no;
                @endphp
                <div class="card-pair">
                    {{-- FRONT SIDE --}}
                    <div class="id-card">
                        <div>
                            <div class="card-header">
                                <img class="school-logo" src="{{ $schoolLogo }}" alt="Logo">
                                <div class="school-title">
                                    <strong>{{ $schoolName }}</strong>
                                    @if($schoolAddress)
                                        <small>{{ $schoolAddress }}</small>
                                    @endif
                                </div>
                            </div>
                            <div class="card-badge">Student Identity Card</div>
                            <div class="card-body">
                                <img class="student-photo"
                                     src="@if(optional($st)->photo){{ asset('storage/student/' . $st->photo) }}@else{{ asset('images/avatar.jpg') }}@endif"
                                     alt="Student Photo">
                                <div class="student-details">
                                    <div class="name">{{ optional($st)->name }}</div>
                                    @if(optional($st)->student_code)
                                        <p><span class="lbl">Student ID:</span> <strong>{{ $st->student_code }}</strong></p>
                                    @endif
                                    <p><span class="lbl">Regi No:</span> {{ $reg->regi_no }} | <span class="lbl">Roll:</span> {{ $reg->roll_no }}</p>
                                    <p><span class="lbl">Grade:</span> {{ optional($reg->class)->name }} ({{ optional($reg->section)->name }})</p>
                                    @if($reg->shift)
                                        <p><span class="lbl">Shift:</span> {{ $reg->shift }}</p>
                                    @endif
                                    <p><span class="lbl">Year:</span> {{ optional($reg->acYear)->title }}</p>
                                </div>
                            </div>
                        </div>
                        <div>
                            @if(!empty($barcodes[$reg->id]))
                                <div class="barcode-wrap">
                                    {!! $barcodes[$reg->id] !!}
                                    <div class="barcode-code">{{ $cardIdentifier }}</div>
                                </div>
                            @endif
                            <div class="card-footer-strip">
                                <span>Issued: {{ $issueDateDual }}</span>
                                <span>Valid: {{ optional($reg->acYear)->title }}</span>
                            </div>
                        </div>
                    </div>

                    @if(!empty($showBack))
                        {{-- BACK SIDE --}}
                        <div class="id-card">
                            <div>
                                <div class="card-header">
                                    <img class="school-logo" src="{{ $schoolLogo }}" alt="Logo">
                                    <div class="school-title">
                                        <strong>{{ $schoolName }}</strong>
                                        <small>Student Card Terms &amp; Emergency Info</small>
                                    </div>
                                </div>
                                <div class="back-body">
                                    <p><strong>Parent / Guardian Emergency Contact:</strong><br>{{ $emergencyPhone ?: 'Not provided' }}</p>
                                    <p><strong>Blood Group:</strong> {{ optional($st)->blood_group ?: '—' }} &nbsp;|&nbsp; <strong>DOB:</strong> {{ optional($st)->dob ?: '—' }}</p>
                                    <p><strong>School Address:</strong> {{ $schoolAddress ?: '—' }} @if($schoolPhone) ({{ $schoolPhone }}) @endif</p>
                                    <p style="margin-top:6px;font-size:9.3px;color:#475569;">
                                        This identity card is the property of {{ $schoolName }} and must be carried on campus.
                                        If found, please return it to the School Registrar or nearest administration office.
                                    </p>
                                </div>
                            </div>
                            <div style="padding: 0 12px 8px 12px;">
                                <div class="signature-row">
                                    <div class="sig-box">Student Signature</div>
                                    <div class="sig-box">Principal / Registrar</div>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    @endif
</body>
</html>
