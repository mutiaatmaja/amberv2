<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateAccountEmailRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function edit(Request $request): View
    {
        return view('account.edit', [
            'user' => $request->user(),
        ]);
    }

    public function updateEmail(UpdateAccountEmailRequest $request): RedirectResponse
    {
        $request->user()->update([
            'email' => $request->validated('email'),
        ]);

        return redirect()
            ->route('account.edit')
            ->with('toast', [
                'type' => 'success',
                'message' => 'Email berhasil diperbarui. Gunakan email baru saat login berikutnya.',
            ]);
    }
}
