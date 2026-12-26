<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\SchoolProfile;
use App\Models\User;
use App\Services\SchoolProfileService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class SchoolProfileController extends Controller
{
    public function edit(): Response
    {
        $profile = SchoolProfile::query()->firstOrCreate(['id' => 1], ['name' => 'SD Muhammadiyah Harapan']);
        Gate::authorize('update', $profile);

        $users = User::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name', 'role', 'position'])
            ->map(fn (User $u): array => [
                'id' => $u->id,
                'name' => $u->name,
                'role' => $u->role->value,
                'position' => $u->position,
            ])
            ->values();

        return Inertia::render('settings/Profile', [
            'profile' => $profile->only(['id', 'name', 'address', 'logo_path', 'treasurer_name', 'principal_name']),
            'users' => $users,
        ]);
    }

    public function update(Request $request, SchoolProfileService $service): RedirectResponse
    {
        $profile = SchoolProfile::query()->firstOrCreate(['id' => 1], ['name' => 'SD Muhammadiyah Harapan']);
        Gate::authorize('update', $profile);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'address' => ['nullable', 'string', 'max:500'],
            'treasurer_name' => ['nullable', 'string', 'max:150'],
            'principal_name' => ['nullable', 'string', 'max:150'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $service->update($profile, $validated, $request->user(), $request->ip());

        return back()->with('success', 'Profil sekolah berhasil diperbarui.');
    }
}
