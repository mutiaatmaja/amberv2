<x-layouts.app :title="'Dashboard | ' . config('app.name', 'Amber')" :heading="$isSatpam ? 'Dashboard Satpam' : ($isCleaning ? 'Dashboard Kebersihan' : 'Dashboard Utama')">
    <div class="flex flex-col gap-4 sm:gap-6" @if ($isSatpam || $isCleaning) x-data="{ recapTab: 'daily' }" @endif>
        {{-- Di HP petugas melihat proses absen lebih dulu; kartu akun dipindah ke bawah. --}}
        <section
            class="{{ $isSatpam || $isCleaning ? 'contents xl:grid' : 'grid' }} gap-6 xl:grid-cols-[1.15fr_0.85fr]">
            <div class="overflow-hidden rounded-4xl bg-emerald-700 p-5 text-white shadow-panel sm:p-8">
                <p class="text-sm font-semibold uppercase tracking-[0.3em] text-emerald-100">Dashboard</p>
                <h3 class="mt-3 break-words text-2xl font-semibold leading-tight sm:mt-4 sm:text-4xl">
                    Selamat datang, {{ $user->name }}.
                </h3>
                <p
                    class="mt-4 max-w-2xl text-sm leading-7 text-slate-100/90 sm:text-base {{ $isSatpam || $isCleaning ? 'hidden sm:block' : '' }}">
                    @if ($isSatpam)
                        Pantau proses absen hari ini, lihat rekap harian dan bulanan, dan kelola password di Akun Saya.
                    @elseif ($isCleaning)
                        Pantau proses absen hari ini, lihat rekap harian dan bulanan, dan kelola password di Akun Saya.
                    @else
                        Autentikasi berhasil.
                    @endif
                </p>

                <div class="mt-4 flex flex-wrap gap-3 sm:mt-8">
                    @foreach ($user->roles as $role)
                        <span
                            class="rounded-full border border-white/15 bg-white/10 px-4 py-2 text-xs font-semibold uppercase tracking-[0.25em] text-white/90">
                            {{ $role->display_name ?? $role->name }}
                        </span>
                    @endforeach
                </div>

                @if ($isSatpam || $isCleaning)
                    <div class="mt-5 grid grid-cols-2 gap-3 text-center text-sm font-semibold sm:mt-8 sm:flex sm:flex-wrap">
                        <a href="{{ $isSatpam ? route('scan-qr') : route('cleaning-scan-qr') }}"
                            class="col-span-2 rounded-full bg-white px-4 py-3 text-base text-emerald-700 sm:text-sm transition hover:bg-emerald-50">
                            Scan QR
                        </a>
                        <a href="#proses-hari-ini"
                            class="flex items-center justify-center rounded-full border border-white/20 bg-white/10 px-4 py-3 transition hover:bg-white/20">
                            Proses Absen Hari Ini
                        </a>
                        <a href="#rekap-absensi"
                            class="flex items-center justify-center rounded-full border border-white/20 bg-white/10 px-4 py-3 transition hover:bg-white/20">
                            Rekap Absensi
                        </a>
                        <a href="{{ route('account.edit') }}"
                            class="col-span-2 flex items-center justify-center rounded-full border border-white/20 bg-white/10 px-4 py-3 transition hover:bg-white/20">
                            Akun Saya
                        </a>
                    </div>
                @endif
            </div>

            <div
                class="{{ $isSatpam || $isCleaning ? 'order-4 xl:order-none' : '' }} rounded-4xl border border-slate-200 bg-white p-5 sm:p-6 shadow-panel dark:border-slate-800 dark:bg-slate-900">
                <p class="text-sm font-semibold uppercase tracking-[0.3em] text-emerald-700 dark:text-emerald-300">
                    Akun Aktif
                </p>
                <dl class="mt-6 space-y-5">
                    <div>
                        <dt class="text-xs uppercase tracking-[0.25em] text-slate-400">Nama</dt>
                        <dd class="mt-2 text-lg font-semibold">{{ $user->name }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs uppercase tracking-[0.25em] text-slate-400">Email</dt>
                        <dd class="mt-2 break-all text-sm text-slate-600 dark:text-slate-300">{{ $user->email }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs uppercase tracking-[0.25em] text-slate-400">Jumlah Role</dt>
                        <dd class="mt-2 text-sm text-slate-600 dark:text-slate-300">{{ $user->roles->count() }}</dd>
                    </div>
                    @if ($isSatpam || $isCleaning)
                        <div>
                            <dt class="text-xs uppercase tracking-[0.25em] text-slate-400">Jadwal Hari Ini</dt>
                            <dd class="mt-2 text-sm text-slate-600 dark:text-slate-300">
                                Checkin {{ $schedule?->checkin_time ?? '-' }} - Checkout
                                {{ $schedule?->checkout_time ?? '-' }}
                            </dd>
                        </div>
                    @endif
                </dl>
            </div>
        </section>

        <section
            class="{{ $isSatpam || $isCleaning ? 'order-2 grid-cols-2 xl:order-none' : '' }} grid gap-3 sm:gap-4 md:grid-cols-2 xl:grid-cols-4">
            @foreach ($summaryCards as $card)
                <article
                    class="rounded-[1.75rem] border border-slate-200 bg-white p-4 shadow-sm transition hover:-translate-y-0.5 sm:p-5 hover:shadow-panel dark:border-slate-800 dark:bg-slate-900">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-400 sm:tracking-[0.25em]">{{ $card['label'] }}</p>
                    <p class="mt-2 text-2xl font-semibold text-slate-900 sm:mt-4 dark:text-white">{{ $card['value'] }}</p>
                    <p
                        class="mt-3 text-sm leading-6 text-slate-500 dark:text-slate-400 {{ $isSatpam || $isCleaning ? 'hidden sm:block' : '' }}">{{ $card['description'] }}</p>
                </article>
            @endforeach
        </section>

        @if ($isSatpam || $isCleaning)
            <section id="proses-hari-ini"
                class="order-1 scroll-mt-24 rounded-4xl border border-slate-200 bg-white p-4 sm:p-6 xl:order-none shadow-panel dark:border-slate-800 dark:bg-slate-900">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p
                            class="text-sm font-semibold uppercase tracking-[0.3em] text-emerald-700 dark:text-emerald-300">
                            Proses Absen Hari Ini
                        </p>
                        <h4 class="mt-2 text-xl font-semibold sm:text-2xl">Status titik absensi yang harus dijalankan</h4>
                    </div>
                    <p class="text-sm text-slate-500 dark:text-slate-400">{{ now()->translatedFormat('l, d F Y') }}</p>
                </div>

                @isset($patrolProgress)
                    <div class="mt-4 flex flex-wrap gap-2">
                        @foreach ($patrolProgress as $patrol => $progress)
                            <span
                                class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700 dark:bg-slate-800 dark:text-slate-200">{{ $patrol }}: {{ $progress }}</span>
                        @endforeach
                    </div>
                @endisset

                <div class="mt-6 overflow-x-auto rounded-3xl border border-slate-200 dark:border-slate-800">
                    <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800">
                        <thead class="bg-slate-50 dark:bg-slate-950/40">
                            <tr>
                                <th
                                    class="px-3 py-3 text-left text-xs font-semibold uppercase tracking-wide sm:px-4 sm:tracking-[0.2em] text-slate-500">
                                    Titik</th>
                                <th
                                    class="hidden px-3 py-3 text-left sm:table-cell text-xs font-semibold uppercase tracking-wide sm:px-4 sm:tracking-[0.2em] text-slate-500">
                                    Jadwal</th>
                                <th
                                    class="px-3 py-3 text-left text-xs font-semibold uppercase tracking-wide sm:px-4 sm:tracking-[0.2em] text-slate-500">
                                    Jam Scan</th>
                                <th
                                    class="px-3 py-3 text-left text-xs font-semibold uppercase tracking-wide sm:px-4 sm:tracking-[0.2em] text-slate-500">
                                    Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 bg-white dark:divide-slate-800 dark:bg-slate-900">
                            @foreach ($todayProcessRows as $row)
                                <tr>
                                    <td class="px-3 py-3 sm:px-4 sm:py-4 text-sm font-semibold text-slate-900 dark:text-white">
                                        {{ $row['label'] }}
                                        <span class="mt-0.5 block text-xs font-normal text-slate-500 dark:text-slate-400 sm:hidden">Jadwal {{ $row['schedule_time'] ?? '-' }}</span></td>
                                    <td class="hidden px-3 py-3 sm:px-4 sm:py-4 text-sm text-slate-600 sm:table-cell dark:text-slate-300">
                                        {{ $row['schedule_time'] ?? '-' }}</td>
                                    <td class="px-3 py-3 sm:px-4 sm:py-4 text-sm text-slate-600 dark:text-slate-300">
                                        {{ $row['scanned_at'] ? $row['scanned_at']->format('H:i') : 'Belum' }}</td>
                                    <td class="px-3 py-3 sm:px-4 sm:py-4">
                                        <span
                                            class="inline-flex rounded-full px-3 py-1 text-xs font-semibold {{ $row['status']['class'] }}">{{ $row['status']['label'] }}</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            <section id="rekap-absensi"
                class="order-3 scroll-mt-24 rounded-4xl border border-slate-200 bg-white p-4 sm:p-6 xl:order-none shadow-panel dark:border-slate-800 dark:bg-slate-900">
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p
                            class="text-sm font-semibold uppercase tracking-[0.3em] text-emerald-700 dark:text-emerald-300">
                            Rekap Absensi
                        </p>
                        <h4 class="mt-2 text-xl font-semibold sm:text-2xl">Rekap harian dan bulanan</h4>
                    </div>
                    <div
                        class="inline-flex rounded-full border border-slate-200 bg-slate-100 p-1 text-sm font-semibold dark:border-slate-800 dark:bg-slate-950/60">
                        <button type="button" class="rounded-full px-4 py-2.5 transition"
                            :class="recapTab === 'daily' ?
                                'bg-white text-emerald-700 shadow-sm dark:bg-slate-900 dark:text-emerald-300' :
                                'text-slate-500 dark:text-slate-400'"
                            @click="recapTab = 'daily'">
                            Rekap Harian
                        </button>
                        <button type="button" class="rounded-full px-4 py-2.5 transition"
                            :class="recapTab === 'monthly' ?
                                'bg-white text-emerald-700 shadow-sm dark:bg-slate-900 dark:text-emerald-300' :
                                'text-slate-500 dark:text-slate-400'"
                            @click="recapTab = 'monthly'">
                            Rekap Bulanan
                        </button>
                    </div>
                </div>

                <div class="mt-6" x-show="recapTab === 'daily'" x-cloak>
                    <div class="overflow-x-auto rounded-3xl border border-slate-200 dark:border-slate-800">
                        <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800">
                            <thead class="bg-slate-50 dark:bg-slate-950/40">
                                <tr>
                                    <th
                                        class="px-3 py-3 text-left text-xs font-semibold uppercase tracking-wide sm:px-4 sm:tracking-[0.2em] text-slate-500">
                                        Tanggal</th>
                                    <th
                                        class="hidden px-3 py-3 text-left sm:table-cell text-xs font-semibold uppercase tracking-wide sm:px-4 sm:tracking-[0.2em] text-slate-500">
                                        Total</th>
                                    <th
                                        class="px-3 py-3 text-left text-xs font-semibold uppercase tracking-wide sm:px-4 sm:tracking-[0.2em] text-slate-500">
                                        Tepat Waktu</th>
                                    <th
                                        class="px-3 py-3 text-left text-xs font-semibold uppercase tracking-wide sm:px-4 sm:tracking-[0.2em] text-slate-500">
                                        Terlambat</th>
                                    <th
                                        class="hidden px-3 py-3 text-left sm:table-cell text-xs font-semibold uppercase tracking-wide sm:px-4 sm:tracking-[0.2em] text-slate-500">
                                        Scan Terakhir</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200 bg-white dark:divide-slate-800 dark:bg-slate-900">
                                @foreach ($dailyRecapRows as $row)
                                    <tr>
                                        <td class="px-3 py-3 sm:px-4 sm:py-4 text-sm font-semibold text-slate-900 dark:text-white">
                                            {{ $row['date']->translatedFormat('d M Y') }}
                                        <span class="mt-0.5 block text-xs font-normal text-slate-500 dark:text-slate-400 sm:hidden">{{ $row['last_scan_at'] ? $row['total'].' kali, terakhir '.$row['last_scan_at']->format('H:i') : 'Tidak ada scan' }}</span></td>
                                        <td class="hidden px-3 py-3 sm:px-4 sm:py-4 text-sm text-slate-600 sm:table-cell dark:text-slate-300">
                                            {{ $row['total'] }} kali</td>
                                        <td class="px-3 py-3 sm:px-4 sm:py-4 text-sm text-slate-600 dark:text-slate-300">
                                            {{ $row['on_time'] }} kali</td>
                                        <td class="px-3 py-3 sm:px-4 sm:py-4 text-sm text-slate-600 dark:text-slate-300">
                                            {{ $row['late'] }} kali</td>
                                        <td class="hidden px-3 py-3 sm:px-4 sm:py-4 text-sm text-slate-600 sm:table-cell dark:text-slate-300">
                                            {{ $row['last_scan_at']?->format('H:i') ?? '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="mt-6" x-show="recapTab === 'monthly'" x-cloak>
                    <div class="overflow-x-auto rounded-3xl border border-slate-200 dark:border-slate-800">
                        <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-800">
                            <thead class="bg-slate-50 dark:bg-slate-950/40">
                                <tr>
                                    <th
                                        class="px-3 py-3 text-left text-xs font-semibold uppercase tracking-wide sm:px-4 sm:tracking-[0.2em] text-slate-500">
                                        Bulan</th>
                                    <th
                                        class="hidden px-3 py-3 text-left sm:table-cell text-xs font-semibold uppercase tracking-wide sm:px-4 sm:tracking-[0.2em] text-slate-500">
                                        Total</th>
                                    <th
                                        class="px-3 py-3 text-left text-xs font-semibold uppercase tracking-wide sm:px-4 sm:tracking-[0.2em] text-slate-500">
                                        Tepat Waktu</th>
                                    <th
                                        class="px-3 py-3 text-left text-xs font-semibold uppercase tracking-wide sm:px-4 sm:tracking-[0.2em] text-slate-500">
                                        Terlambat</th>
                                    <th
                                        class="hidden px-3 py-3 text-left sm:table-cell text-xs font-semibold uppercase tracking-wide sm:px-4 sm:tracking-[0.2em] text-slate-500">
                                        Hari Aktif</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200 bg-white dark:divide-slate-800 dark:bg-slate-900">
                                @foreach ($monthlyRecapRows as $row)
                                    <tr>
                                        <td class="px-3 py-3 sm:px-4 sm:py-4 text-sm font-semibold text-slate-900 dark:text-white">
                                            {{ $row['month']->translatedFormat('F Y') }}
                                        <span class="mt-0.5 block text-xs font-normal text-slate-500 dark:text-slate-400 sm:hidden">{{ $row['total'] }} kali, {{ $row['active_days'] }} hari aktif</span></td>
                                        <td class="hidden px-3 py-3 sm:px-4 sm:py-4 text-sm text-slate-600 sm:table-cell dark:text-slate-300">
                                            {{ $row['total'] }} kali</td>
                                        <td class="px-3 py-3 sm:px-4 sm:py-4 text-sm text-slate-600 dark:text-slate-300">
                                            {{ $row['on_time'] }} kali</td>
                                        <td class="px-3 py-3 sm:px-4 sm:py-4 text-sm text-slate-600 dark:text-slate-300">
                                            {{ $row['late'] }} kali</td>
                                        <td class="hidden px-3 py-3 sm:px-4 sm:py-4 text-sm text-slate-600 sm:table-cell dark:text-slate-300">
                                            {{ $row['active_days'] }} hari</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        @else
            <section
                class="rounded-4xl border border-dashed border-slate-300 bg-slate-50 p-6 dark:border-slate-700 dark:bg-slate-900/60">
                <p class="text-sm font-semibold uppercase tracking-[0.3em] text-emerald-700 dark:text-emerald-300">
                    Langkah
                    Berikutnya</p>
                <div class="mt-4 grid gap-4 md:grid-cols-3">
                    <div class="rounded-2xl bg-white p-5 dark:bg-slate-950">
                        <h4 class="text-base font-semibold">Panel Admin</h4>
                        <p class="mt-2 text-sm leading-6 text-slate-500 dark:text-slate-400">Kalo ada mao buat menu
                            baru.</p>
                    </div>
                    <div class="rounded-2xl bg-white p-5 dark:bg-slate-950">
                        <h4 class="text-base font-semibold">Manajemen Role</h4>
                        <p class="mt-2 text-sm leading-6 text-slate-500 dark:text-slate-400">Perab Aktif</p>
                    </div>
                    <div class="rounded-2xl bg-white p-5 dark:bg-slate-950">
                        <h4 class="text-base font-semibold">PWA & Scanner</h4>
                        <p class="mt-2 text-sm leading-6 text-slate-500 dark:text-slate-400">area yang akan ditambah
                        </p>
                    </div>
                </div>
            </section>
        @endif
    </div>
</x-layouts.app>
