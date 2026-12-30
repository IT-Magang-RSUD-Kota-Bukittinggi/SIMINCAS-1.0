<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class ProfileController extends Controller
{
    /**
     * Display the user's profile form.
     */
    public function edit(Request $request): View
    {
        $user = $request->user();
        $unitName = null;

        if (isset($user->unit_id) && Schema::hasTable('units')) {
            $nameCol = Schema::hasColumn('units', 'unit_name') ? 'unit_name' : 'name';
            $unitName = DB::table('units')->where('unit_id', $user->unit_id)->value($nameCol);
        }

        return view('profile.edit', [
            'user' => $user,
            'unitName' => $unitName,
        ]);
    }

    /**
     * Update the user's profile information.
     */
    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:25'],
        ]);

        // Otomatis menyesuaikan apakah tabel users memakai kolom full_name atau name
        if (Schema::hasColumn('users', 'full_name')) {
            $user->full_name = $validated['name'];
        } else {
            $user->name = $validated['name'];
        }

        if (Schema::hasColumn('users', 'phone')) {
            $user->phone = $validated['phone'] ?? null;
        }

        $user->save();

        return Redirect::route('profile.edit')->with('success', 'Profil berhasil diperbarui.');
    }

    /**
     * Update the user's password.
     */
        public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::min(6)],
        ], [
            'current_password.current_password' => 'Password saat ini tidak sesuai.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        $user = $request->user();

        $passwordColumn = collect(['password', 'password_hash', 'user_password', 'pass'])
            ->first(fn(string $col) => Schema::hasColumn('users', $col));

        if (! $passwordColumn) {
            return Redirect::route('profile.edit')
                ->withErrors(['password' => 'Kolom password pada tabel users tidak ditemukan.']);
        }

        $hashed = Hash::make($validated['password']);
        $keyName = $user->getKeyName(); // biasanya user_id

        DB::table('users')
            ->where($keyName, $user->getKey())
            ->update([$passwordColumn => $hashed]);

        // Sinkronkan juga di model User jika getAuthPassword() memakainya
        if ($passwordColumn === 'password') {
            $user->forceFill(['password' => $hashed])->syncOriginal();
        }

        return Redirect::route('profile.edit')
            ->with('success', 'Password berhasil diubah.')
            ->with('password_updated_popup', 'Password akun Anda telah berhasil diperbarui.');
    }

    /**
     * Delete the user's account.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }
}
