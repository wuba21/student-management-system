<div class="report-header">
    <table class="report-header-table">
        <tr>
            @if($showLogo && strlen($logo))
                <td class="report-header-logo" width="22%">
                    <img src="{{asset('storage/logo/'.$logo)}}" alt="Logo">
                </td>
                <td class="report-header-center" width="56%">
            @else
                <td class="report-header-spacer" width="22%"></td>
                <td class="report-header-center" width="56%">
            @endif
                    <h3 class="institute-name">{{$instituteName}}</h3>
                    <h5 class="institute-address">{{$instituteAddress}}</h5>
                    <h4 class="report-title">{{$reportTitle}}</h4>
                    <h5 class="report-subtitle">{!! $reportSubTitle !!}</h5>
                </td>
            <td class="report-header-meta" width="22%">
                @if($showDate)
                    <div class="print-date">Print Date:<br>{{ \App\Http\Helpers\CalendarHelper::formatDual(now()) }}</div>
                @endif
            </td>
        </tr>
    </table>
</div>
