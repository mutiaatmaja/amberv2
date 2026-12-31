<x-layouts.app :title="'Ubah Jadwal | ' . config('app.name', 'Amber')" heading="Ubah Jadwal Satpam">
    <div class="mx-auto max-w-3xl">
        <section
            class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <h3 class="text-xl font-semibold">Form Ubah Jadwal Satpam</h3>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Perbarui jam sesuai urutan: checkin,
                standby 1, patroli 1, standby 2, patroli 2, standby 3, lalu checkout.</p>

            @if ($errors->any())
                <div
                    class="mt-4 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700 dark:border-rose-900/60 dark:bg-rose-950/30 dark:text-rose-300">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('schedules.update', $schedule) }}" class="mt-6 space-y-5"
                data-progress-form data-progress-message="Memperbarui jadwal satpam...">
                @csrf
                @method('PUT')

                <div>
                    <label for="user_id" class="mb-2 block text-sm font-medium">Satpam</label>
                    <select id="user_id" name="user_id" required
                        class="block w-full rounded-2xl border-slate-300 px-4 py-3 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                        @foreach ($satpams as $satpam)
                            <option value="{{ $satpam->id }}" @selected((string) old('user_id', $schedule->user_id) === (string) $satpam->id)>
                                {{ $satpam->name }} ({{ $satpam->email }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    @foreach (\App\Models\Schedule::TIME_LABELS as $column => $label)
                        <div>
                            <label for="{{ $column }}" class="mb-2 block text-sm font-medium">Jam {{ $label }}</label>
                            <input id="{{ $column }}" name="{{ $column }}" type="time" value="{{ old($column, $schedule->{$column} ? $schedule->formattedTime($column) : '') }}" required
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
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </section>
    </div>
</x-layouts.app>
