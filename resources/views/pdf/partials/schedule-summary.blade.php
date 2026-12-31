<div class="section-title">Jadwal Scan</div>
@if ($schedule)
    <table class="report schedule">
        <thead>
            <tr>
                <th></th>
                @foreach ($scheduleSummary as $session)
                    <th>{{ $session['label'] }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            <tr>
                <td><strong>Jadwal</strong></td>
                @foreach ($scheduleSummary as $session)
                    <td>{{ $session['schedule_time'] }}</td>
                @endforeach
            </tr>
            <tr>
                <td><strong>Batas tepat waktu</strong></td>
                @foreach ($scheduleSummary as $session)
                    <td>{{ $session['on_time_limit'] }}</td>
                @endforeach
            </tr>
        </tbody>
    </table>
@else
    <p>Jadwal petugas ini belum diatur.</p>
@endif

<p class="legend">
    <strong>Keterangan warna:</strong>
    <span class="time-cell status-on-time">Tepat waktu</span>
    <span class="time-cell status-late">Terlambat</span>
    <span class="time-cell status-expired">Checkout otomatis</span>
    <span class="time-cell status-missed">Tidak absen</span>
    &nbsp; Toleransi terlambat: {{ $toleranceMinutes }} menit.
</p>
