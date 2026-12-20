<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <title>Staff &amp; Teacher Identity Cards</title>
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
            background: #0f4c81;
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
        .btn-secondary { background: #475569; }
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
            border: 1.5px solid #143652;
            border-radius: 8px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            box-shadow: 0 1px 4px rgba(15, 23, 42, 0.08);
        }
        .card-header {
            background: #143652;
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
        .card-header .school-title { line-height: 1.2; flex: 1; }
        .card-header .school-title strong {
            font-size: 11.5px;
            letter-spacing: 0.3px;
            display: block;
            text-transform: uppercase;
        }
        .card-header .school-title small { font-size: 9.5px; color: #dbeafe; display: block; }
        .card-badge {
            background: #0d9488;
            color: #ffffff;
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
        .staff-photo {
            width: 74px;
            height: 88px;
            object-fit: cover;
            border: 1.5px solid #94a3b8;
            border-radius: 4px;
            background: #f8fafc;
        }
        .staff-details {
            flex: 1;
            font-size: 10.5px;
            line-height: 1.38;
        }
        .staff-details .name {
            font-size: 12px;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 3px;
            border-bottom: 1px solid #e2e8f0;
            padding-bottom: 2px;
        }
        .staff-details p { margin: 1.5px 0; }
        .staff-details .lbl { color: #475569; font-weight: 600; }
        .barcode-wrap {
            padding: 2px 10px 6px 10px;
            text-align: center;
        }
        .barcode-wrap svg { max-width: 100%; height: 24px; }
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
            body { margin: 6mm; background: #ffffff; }
        }
    </style>
</head>
<body>
    @php
        $schoolName = $appSettings['institute_settings']['name'] ?? config('app.name');
        $schoolAddress = $appSettings['institute_settings']['address'] ?? '';
        $schoolPhone = $appSettings['institute_settings']['phone_no'] ?? '';
        $dualIssueDate = \App\Http\Helpers\CalendarHelper::formatDual(now());
    @endphp

    <div class="actions">
        <div>
            <strong>Staff Identity Cards:</strong> {{ $employees->count() }} card(s) ready (CR80 Front @if($showBack) &amp; Back @endif with Code-128 Barcode)
        </div>
        <div>
            @if($showBack)
                <a class="btn btn-secondary" href="{{ request()->fullUrlWithQuery(['side' => 'front']) }}">Front Only</a>
            @else
                <a class="btn btn-secondary" href="{{ request()->fullUrlWithQuery(['side' => 'both']) }}">Show Front &amp; Back</a>
            @endif
            <button type="button" class="btn" onclick="window.print()">Print Cards / Save PDF</button>
        </div>
    </div>

    <div class="cards-list">
        @forelse($employees as $emp)
            @php
                $staffCode = $emp->id_card ?: 'STAFF-'.str_pad((string)$emp->id, 4, '0', STR_PAD_LEFT);
                $barcodeSvg = $barcodes[$emp->id] ?? '';
                $photoSrc = $emp->photo ? asset('storage/employee/'.$emp->photo) : asset('images/avatar.jpg');
            @endphp
            <div class="card-pair">
                {{-- FRONT --}}
                <div class="id-card">
                    <div>
                        <div class="card-header">
                            <img class="school-logo" src="{{ AppHelper::instituteAsset('logo_small', 'images/logo-xs.png', $appSettings) }}" alt="Logo">
                            <div class="school-title">
                                <strong>{{ $schoolName }}</strong>
                                @if($schoolAddress)<small>{{ $schoolAddress }}</small>@endif
                            </div>
                        </div>
                        <div class="card-badge">Staff Identity Card</div>
                        <div class="card-body">
                            <img class="staff-photo" src="{{ $photoSrc }}" alt="{{ $emp->name }}">
                            <div class="staff-details">
                                <div class="name">{{ $emp->name }}</div>
                                <p><span class="lbl">ID No:</span> {{ $staffCode }}</p>
                                <p><span class="lbl">Position:</span> {{ optional($emp->role)->name ?: $emp->designation ?: 'Staff' }}</p>
                                @if($emp->qualification)
                                    <p><span class="lbl">Qualif.:</span> {{ $emp->qualification }}</p>
                                @endif
                                <p><span class="lbl">Shift:</span> {{ $emp->shift }} @if($emp->gender)| {{ $emp->gender }}@endif</p>
                                @if($emp->phone_no)
                                    <p><span class="lbl">Phone:</span> {{ $emp->phone_no }}</p>
                                @endif
                            </div>
                        </div>
                    </div>
                    <div>
                        @if($barcodeSvg)
                            <div class="barcode-wrap">
                                {!! $barcodeSvg !!}
                                <div class="barcode-code">{{ $staffCode }}</div>
                            </div>
                        @endif
                        <div class="card-footer-strip">
                            <span>Issued: {{ $dualIssueDate }}</span>
                            <span>Authorized Personnel</span>
                        </div>
                    </div>
                </div>

                {{-- BACK --}}
                @if($showBack)
                    <div class="id-card">
                        <div class="card-header">
                            <div class="school-title">
                                <strong>{{ $schoolName }}</strong>
                                <small>Staff Credentials &amp; Emergency Info</small>
                            </div>
                        </div>
                        <div class="back-body">
                            <p><strong>Staff Name:</strong> {{ $emp->name }}</p>
                            <p><strong>Email:</strong> {{ $emp->email ?: '—' }}</p>
                            <p><strong>Address:</strong> {{ $emp->address ?: '—' }}</p>
                            <p><strong>Joining Date:</strong> {{ $emp->joining_date ?: '—' }}</p>
                            <p style="margin-top:6px; font-size:9.3px; color:#475569;">
                                This card remains the property of {{ $schoolName }}. If found, please return it to the school administration office
                                @if($schoolPhone) or call {{ $schoolPhone }} @endif.
                            </p>
                            <div class="signature-row">
                                <div class="sig-box">Cardholder Signature</div>
                                <div class="sig-box">Principal / HR Seal</div>
                            </div>
                        </div>
                        <div class="card-footer-strip">
                            <span>Staff Code: {{ $staffCode }}</span>
                            <span>Official School ID</span>
                        </div>
                    </div>
                @endif
            </div>
        @empty
            <p style="text-align:center; color:#64748b;">No staff records matched your filter.</p>
        @endforelse
    </div>
</body>
</html>
