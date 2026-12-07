<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AssessmentType;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AssessmentTypeController extends Controller
{
    private const MANAGER_ROLES = ['superadmin', 'operator', 'kepsek'];

    public function index(Request $request)
    {
        $user = $request->user();
        $this->authorizeManager($user);

        $schoolId = $user->hasRole('superadmin')
            ? $request->validate(['school_id' => 'required|integer|exists:schools,id'])['school_id']
            : $this->schoolIdFor($user);

        $assessmentTypes = AssessmentType::query()
            ->where('school_id', $schoolId)
            ->orderBy('nama')
            ->get(['id', 'school_id', 'nama', 'singkatan', 'bobot', 'created_at', 'updated_at']);

        return response()->json([
            'status' => 'success',
            'data' => $assessmentTypes,
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $this->authorizeManager($user);

        $validated = $request->validate([
            'school_id' => $user->hasRole('superadmin') ? 'required|integer|exists:schools,id' : 'nullable',
            'nama' => 'required|string|max:255',
            'singkatan' => 'required|string|max:255',
            'bobot' => 'sometimes|required|integer|min:1',
        ]);

        $assessmentType = AssessmentType::create([
            'school_id' => $user->hasRole('superadmin') ? $validated['school_id'] : $this->schoolIdFor($user),
            'nama' => $validated['nama'],
            'singkatan' => $validated['singkatan'],
            'bobot' => $validated['bobot'] ?? 1,
        ]);

        return response()->json([
            'status' => 'success',
            'data' => $assessmentType,
        ], 201);
    }

    public function show(Request $request, AssessmentType $assessmentType)
    {
        $user = $request->user();
        $this->authorizeManager($user);
        $this->authorizeSchool($user, $assessmentType);

        return response()->json([
            'status' => 'success',
            'data' => $assessmentType,
        ]);
    }

    public function update(Request $request, AssessmentType $assessmentType)
    {
        $user = $request->user();
        $this->authorizeManager($user);
        $this->authorizeSchool($user, $assessmentType);

        $presenceRules = $request->isMethod('put') ? ['required'] : ['sometimes', 'required'];
        $validated = $request->validate([
            'nama' => array_merge($presenceRules, ['string', 'max:255']),
            'singkatan' => array_merge($presenceRules, ['string', 'max:255']),
            'bobot' => array_merge($presenceRules, ['integer', 'min:1']),
        ]);

        if ($validated === []) {
            throw ValidationException::withMessages([
                'bobot' => 'Isi setidaknya satu kolom untuk diperbarui.',
            ]);
        }

        $assessmentType->update($validated);

        return response()->json([
            'status' => 'success',
            'data' => $assessmentType->fresh(),
        ]);
    }

    public function destroy(Request $request, AssessmentType $assessmentType)
    {
        $user = $request->user();
        $this->authorizeManager($user);
        $this->authorizeSchool($user, $assessmentType);

        if ($assessmentType->assessments()->exists()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Jenis penilaian tidak dapat dihapus karena sudah digunakan.',
            ], 409);
        }

        $assessmentType->delete();

        return response()->json([
            'status' => 'success',
            'message' => 'Jenis penilaian berhasil dihapus.',
        ]);
    }

    private function authorizeManager(User $user): void
    {
        abort_unless($user->hasAnyRole(self::MANAGER_ROLES), 403, 'Akses ditolak.');
    }

    private function authorizeSchool(User $user, AssessmentType $assessmentType): void
    {
        if (! $user->hasRole('superadmin') && (int) $assessmentType->school_id !== (int) $this->schoolIdFor($user)) {
            abort(404);
        }
    }

    private function schoolIdFor(User $user): int
    {
        abort_unless($user->school_id, 403, 'Akun ini belum terhubung ke sekolah.');

        return (int) $user->school_id;
    }
}
