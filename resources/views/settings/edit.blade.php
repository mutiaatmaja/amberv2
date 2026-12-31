<x-layouts.app :title="'Pengaturan | ' . config('app.name', 'Amber')" heading="Pengaturan">
    <div class="space-y-6">
        <section
            class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div>
                <h3 class="text-xl font-semibold">Pengaturan Absensi</h3>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                    Atur toleransi scan, auto checkout, kewajiban GPS, dan tampilan peta pada halaman absensi satpam.
                </p>
            </div>
        </section>

        <section
            class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <form method="POST" action="{{ route('settings.update') }}" class="space-y-5" data-progress-form
                data-progress-message="Menyimpan pengaturan...">
                @csrf
                @method('PUT')

                <div class="grid gap-5 md:grid-cols-3">
                    <div>
                        <label for="early_tolerance_minutes" class="text-sm font-semibold">Toleransi Lebih Awal
                            (Menit)</label>
                        <input id="early_tolerance_minutes" name="early_tolerance_minutes" type="number" min="0"
                            max="180"
                            value="{{ old('early_tolerance_minutes', $settings->early_tolerance_minutes) }}"
                            class="mt-2 w-full rounded-2xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                        <p class="mt-1 text-xs text-slate-500">Batas scan lebih awal sebelum jadwal. Di luar ini akan
                            ditolak sebagai terlalu cepat.</p>
                        @error('early_tolerance_minutes')
                            <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="late_tolerance_minutes" class="text-sm font-semibold">Toleransi Keterlambatan
                            (Menit)</label>
                        <input id="late_tolerance_minutes" name="late_tolerance_minutes" type="number" min="0"
                            max="180"
                            value="{{ old('late_tolerance_minutes', $settings->late_tolerance_minutes) }}"
                            class="mt-2 w-full rounded-2xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                        <p class="mt-1 text-xs text-slate-500">Dipakai untuk menghitung status Tepat Waktu / Terlambat.
                        </p>
                        @error('late_tolerance_minutes')
                            <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="auto_checkout_grace_minutes" class="text-sm font-semibold">Grace Auto Checkout
                            (Menit)</label>
                        <input id="auto_checkout_grace_minutes" name="auto_checkout_grace_minutes" type="number"
                            min="0" max="240"
                            value="{{ old('auto_checkout_grace_minutes', $settings->auto_checkout_grace_minutes) }}"
                            class="mt-2 w-full rounded-2xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                        <p class="mt-1 text-xs text-slate-500">Tambahan waktu setelah jadwal checkout sebelum sistem
                            menutup siklus otomatis sebagai expired.</p>
                        @error('auto_checkout_grace_minutes')
                            <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p>
                        @enderror
                    </div>
                </div>

                <div class="grid gap-4 md:grid-cols-2">
                    <label class="flex items-start gap-3 rounded-2xl border border-slate-200 p-4 dark:border-slate-700">
                        <input type="hidden" name="require_gps" value="0">
                        <input type="checkbox" name="require_gps" value="1"
                            {{ old('require_gps', $settings->require_gps) ? 'checked' : '' }}
                            class="mt-1 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                        <span>
                            <span class="block text-sm font-semibold">Wajib GPS</span>
                            <span class="mt-1 block text-xs text-slate-500">Jika aktif, absensi satpam wajib kirim
                                latitude/longitude.</span>
                        </span>
                    </label>

                    <label class="flex items-start gap-3 rounded-2xl border border-slate-200 p-4 dark:border-slate-700">
                        <input type="hidden" name="show_map" value="0">
                        <input type="checkbox" name="show_map" value="1"
                            {{ old('show_map', $settings->show_map) ? 'checked' : '' }}
                            class="mt-1 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                        <span>
                            <span class="block text-sm font-semibold">Tampilkan Peta</span>
                            <span class="mt-1 block text-xs text-slate-500">Jika nonaktif, section peta disembunyikan
                                dari halaman satpam.</span>
                        </span>
                    </label>
                </div>

                <div class="space-y-4 rounded-2xl border border-slate-200 p-4 dark:border-slate-700">
                    <label class="flex items-start gap-3">
                        <input type="hidden" name="limit_gps_radius" value="0">
                        <input type="checkbox" name="limit_gps_radius" value="1"
                            {{ old('limit_gps_radius', $settings->limit_gps_radius) ? 'checked' : '' }}
                            class="mt-1 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                        <span>
                            <span class="block text-sm font-semibold">Batasi Radius GPS</span>
                            <span class="mt-1 block text-xs text-slate-500">Jika aktif, absensi satpam dan kebersihan di
                                luar radius lokasi kerja ditolak. Wajib GPS harus ikut aktif.</span>
                        </span>
                    </label>
                    @error('limit_gps_radius')
                        <p class="text-sm font-medium text-rose-600">{{ $message }}</p>
                    @enderror

                    <div class="grid gap-5 md:grid-cols-3">
                        <div>
                            <label for="work_latitude" class="text-sm font-semibold">Latitude Lokasi Kerja</label>
                            <input id="work_latitude" name="work_latitude" type="number" step="any" min="-90" max="90"
                                value="{{ old('work_latitude', $settings->work_latitude) }}"
                                class="mt-2 w-full rounded-2xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                            @error('work_latitude')
                                <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="work_longitude" class="text-sm font-semibold">Longitude Lokasi Kerja</label>
                            <input id="work_longitude" name="work_longitude" type="number" step="any" min="-180" max="180"
                                value="{{ old('work_longitude', $settings->work_longitude) }}"
                                class="mt-2 w-full rounded-2xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                            @error('work_longitude')
                                <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="gps_radius_meters" class="text-sm font-semibold">Radius (Meter)</label>
                            <input id="gps_radius_meters" name="gps_radius_meters" type="number" min="50" max="5000"
                                value="{{ old('gps_radius_meters', $settings->gps_radius_meters) }}"
                                class="mt-2 w-full rounded-2xl border-slate-300 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                            <p class="mt-1 text-xs text-slate-500">Minimal 50 m. Pastikan semua titik patroli tercakup.</p>
                            @error('gps_radius_meters')
                                <p class="mt-1 text-sm font-medium text-rose-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-3">
                        <button type="button" id="useCurrentLocation"
                            class="rounded-2xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-60 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">
                            Gunakan lokasi saya sekarang
                        </button>
                        <p id="currentLocationStatus" class="text-xs text-slate-500" role="status"></p>
                    </div>
                </div>

                @error('require_gps')
                    <p class="text-sm font-medium text-rose-600">{{ $message }}</p>
                @enderror

                @error('show_map')
                    <p class="text-sm font-medium text-rose-600">{{ $message }}</p>
                @enderror

                <div>
                    <button type="submit"
                        class="inline-flex items-center justify-center rounded-2xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-700"
                        data-loading-text="Menyimpan...">
                        Simpan Pengaturan
                    </button>
                </div>
            </form>
        </section>
    </div>

    <script>
        (function() {
            var button = document.getElementById('useCurrentLocation');
            var status = document.getElementById('currentLocationStatus');

            button.addEventListener('click', function() {
                if (!navigator.geolocation) {
                    status.textContent = 'Perangkat ini tidak mendukung GPS browser.';
                    return;
                }

                button.disabled = true;
                status.textContent = 'Mencari lokasi...';

                navigator.geolocation.getCurrentPosition(function(position) {
                    document.getElementById('work_latitude').value = position.coords.latitude.toFixed(7);
                    document.getElementById('work_longitude').value = position.coords.longitude.toFixed(7);
                    status.textContent = 'Lokasi terisi (akurasi sekitar ' + Math.round(position.coords.accuracy) +
                        ' m). Klik Simpan Pengaturan untuk menyimpan.';
                    button.disabled = false;
                }, function() {
                    status.textContent = 'Lokasi tidak didapat. Izinkan akses lokasi dan pastikan alamat memakai https.';
                    button.disabled = false;
                }, {
                    enableHighAccuracy: true,
                    timeout: 10000,
                    maximumAge: 0
                });
            });
        })();
    </script>
</x-layouts.app>
