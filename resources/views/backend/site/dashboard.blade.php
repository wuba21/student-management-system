<!-- Master page  -->
@extends('backend.layouts.master')

<!-- Page title -->
@section('pageTitle') Site Dashboard @endsection
<!-- End block -->

@section('extraStyle')
    <style>
        .analytics-card-title { font-size: 16px; font-weight: 600; color: #1e293b; margin: 0 0 2px; }
        .analytics-card-sub { font-size: 12px; color: #64748b; margin-bottom: 12px; }
        .analytics-legend { display: flex; flex-wrap: wrap; gap: 12px; font-size: 12px; color: #334155; margin-bottom: 10px; }
        .analytics-legend span { display: inline-flex; align-items: center; gap: 6px; }
        .analytics-swatch { width: 14px; height: 10px; border-radius: 2px; display: inline-block; }
        .analytics-svg { width: 100%; height: auto; display: block; }
        .active-users-badge {
            display: inline-block;
            background: #f1f5f9;
            border: 1px solid #cbd5e1;
            border-radius: 4px;
            padding: 4px 10px;
            font-size: 12px;
            color: #334155;
            font-weight: 600;
        }
        .donut-wrap { display: flex; align-items: center; gap: 20px; flex-wrap: wrap; }
    </style>
@endsection

<!-- BEGIN PAGE CONTENT-->
@section('pageContent')
    <section class="content">
        <!-- Info boxes -->
        <div class="row">
            <div class="col-md-3 col-sm-6 col-xs-12">
                <div class="info-box">
                    <span class="info-box-icon bg-aqua"><i class="fa fa-users"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Subscribers</span>
                        <span class="info-box-number">{{ $subscribers }}</span>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6 col-xs-12">
                <div class="info-box">
                    <span class="info-box-icon bg-red"><i class="fa fa-bullhorn"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Events</span>
                        <span class="info-box-number">{{ $events }}</span>
                    </div>
                </div>
            </div>
            <div class="clearfix visible-sm-block"></div>
            <div class="col-md-3 col-sm-6 col-xs-12">
                <div class="info-box">
                    <span class="info-box-icon bg-green"><i class="fa fa-camera"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Photograph</span>
                        <span class="info-box-number">{{ $photos }}</span>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-sm-6 col-xs-12">
                <div class="info-box">
                    <span class="info-box-icon bg-yellow"><i class="fa fa-users"></i></span>
                    <div class="info-box-content">
                        <span class="info-box-text">Visitors</span>
                        <span class="info-box-number">{{ number_format($totalVisitors) }}</span>
                    </div>
                </div>
            </div>
        </div>

        @php
            $weekMax = max(1, max($thisWeekData), max($lastWeekData));
            $yearMax = max(1, max($thisYearData), max($lastYearData));
            $svgW = 520;
            $svgH = 210;
            $padL = 36;
            $padR = 14;
            $padT = 14;
            $padB = 28;
            $plotW = $svgW - $padL - $padR;
            $plotH = $svgH - $padT - $padB;

            $toPoints = function(array $vals, int $maxVal) use ($padL, $padT, $plotW, $plotH) {
                $pts = [];
                $count = count($vals);
                for ($i = 0; $i < $count; $i++) {
                    $x = $padL + ($count > 1 ? ($plotW * $i / ($count - 1)) : $plotW / 2);
                    $y = $padT + $plotH - ($plotH * ($vals[$i] / $maxVal));
                    $pts[] = [round($x, 1), round($y, 1), $vals[$i]];
                }
                return $pts;
            };
            $lastPts = $toPoints($lastWeekData, $weekMax);
            $thisPts = $toPoints($thisWeekData, $weekMax);
            $linePath = function(array $pts) {
                return implode(' ', array_map(fn($p, $i) => ($i === 0 ? 'M' : 'L') . $p[0] . ' ' . $p[1], $pts, array_keys($pts)));
            };
            $areaPath = function(array $pts) use ($padT, $plotH) {
                if (empty($pts)) return '';
                $baseY = $padT + $plotH;
                $first = $pts[0];
                $last = $pts[count($pts) - 1];
                $d = 'M ' . $first[0] . ' ' . $baseY . ' ';
                foreach ($pts as $p) {
                    $d .= 'L ' . $p[0] . ' ' . $p[1] . ' ';
                }
                $d .= 'L ' . $last[0] . ' ' . $baseY . ' Z';
                return $d;
            };

            $browserColors = ['#f43f5e', '#f59e0b', '#eab308', '#14b8a6', '#3b82f6', '#8b5cf6', '#94a3b8', '#0ea5e9'];
            $browserTotal = max(1, (int) $browserStats->sum('total'));
            $circumference = 2 * M_PI * 52;
            $offset = 0;
        @endphp

        <div class="row">
            <div class="col-md-12">
                <div class="box box-success">
                    <div class="box-header with-border">
                        <h3 class="box-title">Website Analytics Report <small class="text-muted">Local Tracking &middot; {{ number_format($totalPageViews) }} total pageviews</small></h3>
                        <div class="box-tools pull-right">
                            <span class="active-users-badge">Active Users: {{ $activeUsers }}</span>
                        </div>
                    </div>
                    <div class="box-body">
                        <div class="row">
                            <!-- This Week vs Last Week -->
                            <div class="col-md-6" style="margin-bottom:24px;">
                                <div class="analytics-card-title">This Week vs Last Week</div>
                                <div class="analytics-card-sub">By pageviews</div>
                                <div class="analytics-legend">
                                    <span><i class="analytics-swatch" style="background:#36a2eb;"></i> Last Week</span>
                                    <span><i class="analytics-swatch" style="background:#2dd4bf;"></i> This Week</span>
                                </div>
                                <svg viewBox="0 0 {{ $svgW }} {{ $svgH }}" class="analytics-svg" aria-label="This Week vs Last Week">
                                    @for($g = 0; $g <= 4; $g++)
                                        @php
                                            $gy = $padT + ($plotH * $g / 4);
                                            $gv = (int) round($weekMax * (1 - $g / 4));
                                        @endphp
                                        <line x1="{{ $padL }}" y1="{{ $gy }}" x2="{{ $svgW - $padR }}" y2="{{ $gy }}" stroke="#e2e8f0" stroke-width="1"/>
                                        <text x="{{ $padL - 6 }}" y="{{ $gy + 4 }}" text-anchor="end" font-size="10" fill="#64748b">{{ $gv }}</text>
                                    @endfor
                                    <path d="{{ $areaPath($lastPts) }}" fill="rgba(54,162,235,0.28)"/>
                                    <path d="{{ $areaPath($thisPts) }}" fill="rgba(45,212,191,0.35)"/>
                                    <path d="{{ $linePath($lastPts) }}" fill="none" stroke="#36a2eb" stroke-width="2.2"/>
                                    <path d="{{ $linePath($thisPts) }}" fill="none" stroke="#14b8a6" stroke-width="2.2"/>
                                    @foreach($lastPts as $idx => $p)
                                        <circle cx="{{ $p[0] }}" cy="{{ $p[1] }}" r="3.2" fill="#36a2eb"><title>Last Week {{ $weekLabels[$idx] }}: {{ $p[2] }}</title></circle>
                                    @endforeach
                                    @foreach($thisPts as $idx => $p)
                                        <circle cx="{{ $p[0] }}" cy="{{ $p[1] }}" r="3.2" fill="#14b8a6"><title>This Week {{ $weekLabels[$idx] }}: {{ $p[2] }}</title></circle>
                                        <text x="{{ $p[0] }}" y="{{ $svgH - 8 }}" text-anchor="middle" font-size="10" fill="#64748b">{{ $weekLabels[$idx] }}</text>
                                    @endforeach
                                </svg>
                            </div>

                            <!-- This Year vs Last Year -->
                            <div class="col-md-6" style="margin-bottom:24px;">
                                <div class="analytics-card-title">This Year vs Last Year</div>
                                <div class="analytics-card-sub">By unique visitors</div>
                                <div class="analytics-legend">
                                    <span><i class="analytics-swatch" style="background:#fb923c;"></i> Last Year</span>
                                    <span><i class="analytics-swatch" style="background:#8b5cf6;"></i> This Year</span>
                                </div>
                                <svg viewBox="0 0 {{ $svgW }} {{ $svgH }}" class="analytics-svg" aria-label="This Year vs Last Year">
                                    @for($g = 0; $g <= 4; $g++)
                                        @php
                                            $gy = $padT + ($plotH * $g / 4);
                                            $gv = (int) round($yearMax * (1 - $g / 4));
                                        @endphp
                                        <line x1="{{ $padL }}" y1="{{ $gy }}" x2="{{ $svgW - $padR }}" y2="{{ $gy }}" stroke="#e2e8f0" stroke-width="1"/>
                                        <text x="{{ $padL - 6 }}" y="{{ $gy + 4 }}" text-anchor="end" font-size="10" fill="#64748b">{{ $gv }}</text>
                                    @endfor
                                    @php $slotW = $plotW / 12; $barW = min(14, ($slotW - 6) / 2); @endphp
                                    @for($m = 0; $m < 12; $m++)
                                        @php
                                            $bx = $padL + ($m * $slotW) + ($slotW - $barW * 2 - 2) / 2;
                                            $hLast = $plotH * ($lastYearData[$m] / $yearMax);
                                            $hThis = $plotH * ($thisYearData[$m] / $yearMax);
                                        @endphp
                                        <rect x="{{ round($bx, 1) }}" y="{{ round($padT + $plotH - $hLast, 1) }}" width="{{ round($barW, 1) }}" height="{{ round($hLast, 1) }}" fill="#fb923c" rx="1">
                                            <title>{{ $monthLabels[$m] }} Last Year: {{ $lastYearData[$m] }}</title>
                                        </rect>
                                        <rect x="{{ round($bx + $barW + 2, 1) }}" y="{{ round($padT + $plotH - $hThis, 1) }}" width="{{ round($barW, 1) }}" height="{{ round($hThis, 1) }}" fill="#8b5cf6" rx="1">
                                            <title>{{ $monthLabels[$m] }} This Year: {{ $thisYearData[$m] }}</title>
                                        </rect>
                                        <text x="{{ round($padL + ($m * $slotW) + $slotW / 2, 1) }}" y="{{ $svgH - 8 }}" text-anchor="middle" font-size="10" fill="#64748b">{{ $monthLabels[$m] }}</text>
                                    @endfor
                                </svg>
                            </div>
                        </div>

                        <div class="row">
                            <!-- Top Browsers -->
                            <div class="col-md-6" style="margin-bottom:12px;">
                                <div class="analytics-card-title">Top Browsers</div>
                                <div class="analytics-card-sub">By pageview</div>
                                @if($browserStats->isNotEmpty())
                                    <div class="donut-wrap">
                                        <svg viewBox="0 0 140 140" width="150" height="150" aria-label="Top Browsers">
                                            @foreach($browserStats as $i => $bs)
                                                @php
                                                    $pct = $bs->total / $browserTotal;
                                                    $dash = $pct * $circumference;
                                                    $color = $browserColors[$i % count($browserColors)];
                                                @endphp
                                                <circle cx="70" cy="70" r="52" fill="none" stroke="{{ $color }}" stroke-width="22"
                                                        stroke-dasharray="{{ round($dash, 2) }} {{ round($circumference, 2) }}"
                                                        stroke-dashoffset="{{ round(-$offset, 2) }}"
                                                        transform="rotate(-90 70 70)">
                                                    <title>{{ $bs->browser }}: {{ $bs->total }}</title>
                                                </circle>
                                                @php $offset += $dash; @endphp
                                            @endforeach
                                            <text x="70" y="67" text-anchor="middle" font-size="16" font-weight="700" fill="#1e293b">{{ number_format($totalPageViews) }}</text>
                                            <text x="70" y="83" text-anchor="middle" font-size="10" fill="#64748b">Views</text>
                                        </svg>
                                        <div style="flex:1; min-width:160px;">
                                            @foreach($browserStats as $i => $bs)
                                                @php $color = $browserColors[$i % count($browserColors)]; @endphp
                                                <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px; font-size:13px;">
                                                    <span><i class="analytics-swatch" style="background:{{ $color }}; margin-right:6px;"></i>{{ $bs->browser }}</span>
                                                    <strong>{{ number_format($bs->total) }}</strong>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @else
                                    <p class="text-muted">No public website visits recorded yet. Visits are tracked automatically when your frontend website is enabled.</p>
                                @endif
                            </div>

                            <!-- Top Pages & Devices -->
                            <div class="col-md-6" style="margin-bottom:12px;">
                                <div class="analytics-card-title">Top Visited Pages</div>
                                <div class="analytics-card-sub">By pageview &middot; Devices breakdown</div>
                                <div class="table-responsive">
                                    <table class="table table-bordered table-striped table-condensed">
                                        <thead>
                                            <tr>
                                                <th>Page Path</th>
                                                <th width="100" class="text-right">Views</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse($topPages as $tp)
                                                <tr>
                                                    <td><code>{{ $tp->path }}</code></td>
                                                    <td class="text-right"><strong>{{ number_format($tp->total) }}</strong></td>
                                                </tr>
                                            @empty
                                                <tr><td colspan="2" class="text-center text-muted">No pageviews recorded yet.</td></tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                                @if($deviceStats->isNotEmpty())
                                    <div style="display:flex; gap:10px; flex-wrap:wrap; margin-top:8px;">
                                        @foreach($deviceStats as $ds)
                                            <span class="label label-info" style="font-size:12px; padding:5px 10px;">
                                                {{ $ds->device_type }}: {{ number_format($ds->total) }}
                                            </span>
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection
<!-- END PAGE CONTENT-->
