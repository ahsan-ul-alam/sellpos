<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class SettingController extends Controller
{
    public function edit(): Response
    {
        return Inertia::render('Settings/Edit', [
            'values' => Setting::store(),
            'users' => User::orderBy('name')->get(['id', 'name', 'email', 'created_at']),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        /** @var array<string, string|null> $data */
        $data = $request->validate([
            'store_name' => ['required', 'string', 'max:100'],
            'store_address' => ['nullable', 'string', 'max:255'],
            'store_phone' => ['nullable', 'string', 'max:50'],
            'currency' => ['required', 'string', 'max:5'],
            'tax_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'receipt_footer' => ['nullable', 'string', 'max:255'],
        ]);

        Setting::put($data);

        return back()->with('success', 'Store settings saved.');
    }

    public function theme(Request $request): RedirectResponse
    {
        $data = $request->validate(['theme' => ['required', Rule::in(Setting::THEMES)]]);

        Setting::put(['theme' => $data['theme']]);

        return back()->with('success', 'Theme changed.');
    }

    public function logo(Request $request): RedirectResponse
    {
        $request->validate(['logo' => ['required', 'image', 'max:2048']]);

        $path = $request->file('logo')?->store('branding', 'public');

        if (! is_string($path)) {
            return back()->with('error', 'Could not save the logo. Please try again.');
        }

        $this->deleteLogo();
        Setting::put(['store_logo' => $path]);

        return back()->with('success', 'Logo saved.');
    }

    public function destroyLogo(): RedirectResponse
    {
        $this->deleteLogo();
        Setting::put(['store_logo' => '']);

        return back()->with('success', 'Logo removed.');
    }

    private function deleteLogo(): void
    {
        $path = Setting::get('store_logo');

        if ($path !== '') {
            Storage::disk('public')->delete($path);
        }
    }

    public function password(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $request->user()?->update(['password' => $data['password']]);

        return back()->with('success', 'Password changed.');
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => ['required', Password::defaults()],
        ]);

        User::create($data);

        return back()->with('success', 'Staff account created.');
    }

    public function destroyUser(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        $user->delete();

        return back()->with('success', 'Staff account removed.');
    }
}
