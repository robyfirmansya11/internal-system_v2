<section id="dashboard-overview" class="dashboard-overview" aria-label="{{ __('Ringkasan operasional') }}">
    <div class="section-heading"><div><h2>{{ __('Ringkasan operasional') }}</h2><p>{{ __('Diperbarui') }}: {{ now()->format('d M Y, H:i') }}</p></div><button type="button" class="button secondary overview-refresh" data-refresh-overview>{{ __('Perbarui') }}</button></div>
    @if($dashboard['attendance'])
        <h2>{{ __('Rekap absensi hari ini') }}</h2>
        <div class="stats overview-stats">
            @foreach(['presentToday' => 'Present Today', 'lateToday' => 'Late Arrivals', 'pendingCheckIn' => 'Pending Check-In', 'checkedInToday' => 'Checked In Today'] as $key => $label)
                <article class="card stat"><p>{{ __($label) }}</p><strong data-attendance="{{ $key }}">{{ number_format($dashboard['attendance'][$key]) }}</strong><small>{{ __('Total karyawan') }}: {{ number_format($dashboard['attendance']['totalEmployees']) }}</small></article>
            @endforeach
        </div>
        <div class="overview-grid">
            <section class="card overview-card"><h2>{{ __('Karyawan belum check-in') }} <span class="badge">{{ $dashboard['absentUsers']->count() }}</span></h2><p>{{ today()->translatedFormat('l, d F Y') }}</p>
                <div class="overview-list">
                    @forelse($dashboard['absentUsers'] as $employee)
                        <div class="overview-person"><span class="avatar">{{ mb_substr($employee->name, 0, 1) }}</span><div><strong>{{ $employee->name }}</strong><small>{{ $employee->departments->first()?->nama_department ?? $employee->jabatan ?? '-' }}</small></div></div>
                    @empty
                        <p>{{ __('Semua karyawan sudah check-in.') }}</p>
                    @endforelse
                </div>
            </section>
            <section class="card overview-card"><h2>{{ __('Attendance — Last 14 Days') }}</h2>
                @php($chart = $dashboard['attendanceChart'])
                @php($maximum = max(1, ...collect($chart['datasets'])->flatMap(fn ($set) => $set['data'])->all()))
                <div class="attendance-bars" role="img" aria-label="{{ __('Attendance — Last 14 Days') }}">
                    @foreach($chart['labels'] as $index => $day)
                        <div class="attendance-day"><div class="attendance-series">
                            @foreach($chart['datasets'] as $series)
                                <span style="height:{{ $series['data'][$index] / $maximum * 100 }}%;background:{{ $series['borderColor'] }}" title="{{ $day }} · {{ __($series['label']) }}: {{ $series['data'][$index] }}"></span>
                            @endforeach
                        </div><small>{{ $day }}</small></div>
                    @endforeach
                </div>
                <div class="chart-legend">@foreach($chart['datasets'] as $series)<span><i style="background:{{ $series['borderColor'] }}"></i>{{ __($series['label']) }}</span>@endforeach</div>
                <details class="chart-data"><summary>{{ __('Lihat data grafik') }}</summary><div class="table-scroll"><table><thead><tr><th>{{ __('Date') }}</th>@foreach($chart['datasets'] as $series)<th>{{ __($series['label']) }}</th>@endforeach</tr></thead><tbody>@foreach($chart['labels'] as $index => $day)<tr><td>{{ $day }}</td>@foreach($chart['datasets'] as $series)<td>{{ $series['data'][$index] }}</td>@endforeach</tr>@endforeach</tbody></table></div></details>
            </section>
        </div>
    @endif
    <section class="card overview-card"><h2>{{ __('Quick Actions') }}</h2><div class="overview-actions">@foreach($dashboard['quickActions'] as $action)<a class="module" href="{{ $action['url'] }}">@svg($action['icon'], 'icon')<strong>{{ __($action['label']) }}</strong></a>@endforeach</div></section>
    <section class="card overview-card"><h2>{{ __($dashboard['personalApprovals'] ? 'My pending requests' : 'Ringkasan persetujuan') }}</h2><div class="overview-actions">@foreach($dashboard['approvalCounts'] as $module)<a class="overview-count" href="{{ $module['url'] }}"><span>{{ __($module['label']) }}</span><strong>{{ number_format($module['count']) }}</strong><small>{{ __($dashboard['personalApprovals'] ? 'Waiting for approval' : 'Waiting your approval') }}</small></a>@endforeach</div></section>
    <div class="overview-grid">
        <section class="card overview-card"><h2>{{ __($dashboard['personalApprovals'] ? 'My pending requests' : 'Pending Approvals') }}</h2><div class="overview-list">
            @forelse($dashboard['pendingApprovals'] as $item)
                <a class="overview-entry" href="{{ $item['url'] }}"><strong>{{ $item['title'] }}</strong><span>{{ $item['requester'] }} · {{ __($item['label']) }}</span><small>{{ $item['created_at']?->format('d M Y, H:i') }}</small></a>
            @empty<p class="overview-empty">{{ __('Tidak ada persetujuan tertunda.') }}</p>@endforelse
        </div></section>
        <section class="card overview-card"><h2>{{ __('Status Distribution — This Month') }}</h2><p>{{ now()->translatedFormat('F Y') }}</p>
            @php($total = array_sum($dashboard['distribution']))
            @foreach($dashboard['distribution'] as $status => $count)
                <div class="distribution-label"><span>{{ __($status) }}</span><strong>{{ number_format($count) }}</strong></div><div class="distribution-track"><span style="width:{{ $total ? $count / $total * 100 : 0 }}%;background:{{ ['Pending Approval'=>'#f59e0b','Approved'=>'#22c55e','Rejected'=>'#ef4444'][$status] }}"></span></div>
            @endforeach
        </section>
    </div>
    <section class="card overview-card"><h2>{{ __('Recent Activity') }}</h2><div class="overview-list">
        @forelse($dashboard['activity'] as $item)
            <a class="overview-entry" href="{{ $item['url'] }}"><strong>{{ $item['title'] }}</strong><span>{{ $item['requester'] }} · {{ __($item['label']) }} · {{ __($item['status']) }}</span><small>{{ $item['updated_at']?->format('d M Y, H:i') }}</small></a>
        @empty<p class="overview-empty">{{ __('Belum ada aktivitas.') }}</p>@endforelse
    </div></section>
</section>
