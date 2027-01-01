<x-layouts.app :title="'Tambah Jadwal | ' . config('app.name', 'Amber')" heading="Tambah Jadwal Satpam">
    <div class="mx-auto max-w-3xl">
        <section
            class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <h3 class="text-xl font-semibold">Form Jadwal Satpam</h3>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Atur jam sesuai urutan: checkin, standby 1, patroli 1,
                standby 2, patroli 2, standby 3, lalu checkout untuk satpam.</p>

            @if ($errors->any())
                <div
                    class="mt-4 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700 dark:border-rose-900/60 dark:bg-rose-950/30 dark:text-rose-300">
                    {{ $errors->first() }}
                </div>
            @endif

            @if ($satpams->isEmpty())
                <div class="mt-6 rounded-2xl bg-slate-50 px-4 py-4 text-sm dark:bg-slate-800/60">
                    <p>Tidak ada satpam yang belum punya jadwal. Untuk mengubah jam, tekan Edit di daftar jadwal.</p>
                    <a href="{{ route('schedules.index') }}"
                        class="mt-3 inline-flex font-semibold text-emerald-700 hover:underline dark:text-emerald-300">
                        Kembali ke daftar jadwal
                    </a>
                </div>
            @else
                <form method="POST" action="{{ route('schedules.store') }}" class="mt-6 space-y-5" data-progress-form
                    data-progress-message="Menyimpan jadwal satpam...">
                    @csrf

                    <div>
                        <label for="user_id" class="mb-2 block text-sm font-medium">Satpam</label>
                        <select id="user_id" name="user_id" required
                            class="block w-full rounded-2xl border-slate-300 px-4 py-3 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                            <option value="">Pilih satpam</option>
                            @foreach ($satpams as $satpam)
                                <option value="{{ $satpam->id }}" @selected((string) old('user_id') === (string) $satpam->id)>
                                    {{ $satpam->name }} ({{ $satpam->email }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        @foreach (\App\Models\Schedule::TIME_LABELS as $column => $label)
                            <div>
                                <label for="{{ $column }}" class="mb-2 block text-sm font-medium">Jam {{ $label }}</label>
                                <input id="{{ $column }}" name="{{ $column }}" type="time" value="{{ old($column) }}" required
                                    class="block w-full rounded-2xl border-slate-300 px-4 py-3 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                                @error($column)
                                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                                @enderror
                            </div>
                        @endforeach
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-2">
                        <a href="{{ route('schedules.index') }}"
                            class="rounded-2xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">
                            Batal
                        </a>
                        <button type="submit" data-loading-text="Menyimpan..."
                            class="rounded-2xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-700">
                            Simpan Jadwal
                        </button>
                    </div>
                </form>
            @endif
        </section>
    </div>
</x-layouts.app>
