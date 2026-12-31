@php
    $inputClass = 'block w-full rounded-2xl border-slate-300 px-4 py-3 text-base focus:border-emerald-500 sm:text-sm focus:ring-emerald-500 dark:border-slate-700 dark:bg-slate-950';
    $buttonClass = 'rounded-2xl bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-700';
@endphp

<x-layouts.app :title="'Akun Saya | ' . config('app.name', 'Amber')" heading="Akun Saya">
    <div class="mx-auto max-w-3xl space-y-6">
        <section
            class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <h3 class="text-xl font-semibold">Email</h3>

            @can('updateOwnEmail', App\Models\User::class)
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Email ini dipakai untuk login.</p>

                <form method="POST" action="{{ route('account.email.update') }}" class="mt-6 space-y-5" data-progress-form
                    data-progress-message="Menyimpan email baru...">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="email" class="mb-2 block text-sm font-medium">Email</label>
                        <input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required
                            maxlength="255" autocomplete="username" class="{{ $inputClass }}">
                        @error('email', 'updateEmail')
                            <p class="mt-2 text-sm text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="email_current_password" class="mb-2 block text-sm font-medium">Password Saat Ini</label>
                        <input id="email_current_password" name="current_password" type="password" required
                            autocomplete="current-password" class="{{ $inputClass }}">
                        @error('current_password', 'updateEmail')
                            <p class="mt-2 text-sm text-rose-600 dark:text-rose-400">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex justify-end pt-2">
                        <button type="submit" data-loading-text="Menyimpan..." class="{{ $buttonClass }}">
                            Simpan Email
                        </button>
                    </div>
                </form>
            @else
                <p class="mt-4 text-sm font-medium">{{ $user->email }}</p>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Hubungi admin atau supervisor untuk mengganti
                    email.</p>
            @endcan
        </section>

        <section
            class="rounded-3xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <h3 class="text-xl font-semibold">Ganti Password</h3>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Gunakan password kuat, minimal 8 karakter.</p>

            <form method="POST" action="{{ route('dashboard.password.update') }}" class="mt-6 space-y-5"
                data-progress-form data-progress-message="Menyimpan password baru...">
                @csrf
                @method('PUT')

                <div>
                    <label for="current_password" class="mb-2 block text-sm font-medium">Password Saat Ini</label>
                    <input id="current_password" name="current_password" type="password" required
                        autocomplete="current-password" class="{{ $inputClass }}">
                    @error('current_password')
                        <p class="mt-2 text-sm text-rose-600 dark:text-rose-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="mb-2 block text-sm font-medium">Password Baru</label>
                    <input id="password" name="password" type="password" required minlength="8"
                        autocomplete="new-password" class="{{ $inputClass }}">
                    @error('password')
                        <p class="mt-2 text-sm text-rose-600 dark:text-rose-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password_confirmation" class="mb-2 block text-sm font-medium">Ulangi Password Baru</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required minlength="8"
                        autocomplete="new-password" class="{{ $inputClass }}">
                </div>

                <div class="flex justify-end pt-2">
                    <button type="submit" data-loading-text="Menyimpan..." class="{{ $buttonClass }}">
                        Simpan Password
                    </button>
                </div>
            </form>
        </section>
    </div>
</x-layouts.app>
