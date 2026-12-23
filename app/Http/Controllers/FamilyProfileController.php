<?php

namespace App\Http\Controllers;

use App\Http\Requests\FamilyProfileRequest;
use App\Models\FamilyProfile;
use Illuminate\Http\RedirectResponse;

class FamilyProfileController extends Controller
{
    public function store(FamilyProfileRequest $request): RedirectResponse
    {
        auth()->user()->familyProfiles()->create($request->validated());

        return redirect()->route('profile.index', ['tab' => 'family'])
            ->with('success', 'Anggota keluarga berhasil ditambahkan.');
    }

    public function update(FamilyProfileRequest $request, FamilyProfile $familyProfile): RedirectResponse
    {
        // Ensure ownership
        if ($familyProfile->user_id !== auth()->id()) {
            abort(403);
        }

        $familyProfile->update($request->validated());

        return redirect()->route('profile.index', ['tab' => 'family'])
            ->with('success', 'Data anggota keluarga berhasil diperbarui.');
    }

    public function destroy(FamilyProfile $familyProfile): RedirectResponse
    {
        // Ensure ownership
        if ($familyProfile->user_id !== auth()->id()) {
            abort(403);
        }

        $familyProfile->delete();

        return redirect()->route('profile.index', ['tab' => 'family'])
            ->with('success', 'Anggota keluarga berhasil dihapus.');
    }
}
