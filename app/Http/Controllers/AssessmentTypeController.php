<?php

namespace App\Http\Controllers;

use App\Models\AssessmentType;
use App\Models\School;
use App\Models\User;
use Illuminate\Http\Request;

class AssessmentTypeController extends Controller
{
    private const MANAGER_ROLES = ['superadmin', 'operator', 'kepsek'];

    public function index(Request $request)
    {
        $user = $this->authorizeManager($request->user());
        $selectedSchoolId = null;
        $schools = collect();

        if ($user->hasRole('superadmin')) {
            $validated = $request->validate([
                'school_id' => 'nullable|integer|exists:schools,id',
            ]);
            $selectedSchoolId = isset($validated['school_id']) ? (int) $validated['school_id'] : null;
            $schools = School::query()->orderBy('nama_sekolah')->get(['id', 'nama_sekolah']);
        } else {
            $selectedSchoolId = $this->schoolIdFor($user);
        }

        $assessmentTypes = $selectedSchoolId
            ? AssessmentType::query()
                ->where('school_id', $selectedSchoolId)
                ->withCount('assessments')
                ->orderBy('nama')
                ->get()
            : collect();

        return view('assessment_types.index', compact('assessmentTypes', 'schools', 'selectedSchoolId'));
    }

    public function store(Request $request)
    {
        $user = $this->authorizeManager($request->user());
        $validated = $request->validate([
            'school_id' => $user->hasRole('superadmin') ? 'required|integer|exists:schools,id' : 'nullable',
            'nama' => 'required|string|max:255',
            'singkatan' => 'required|string|max:255',
            'bobot' => 'required|integer|min:1',
        ]);
        $schoolId = $user->hasRole('superadmin')
            ? (int) $validated['school_id']
            : $this->schoolIdFor($user);

        AssessmentType::create([
            'school_id' => $schoolId,
            'nama' => $validated['nama'],
            'singkatan' => $validated['singkatan'],
            'bobot' => $validated['bobot'],
        ]);

        return redirect()
            ->route('assessment-types.index', $this->routeParameters($user, $schoolId))
            ->with('success', 'Jenis penilaian berhasil ditambahkan.');
    }

    public function update(Request $request, AssessmentType $assessmentType)
    {
        $user = $this->authorizeManager($request->user());
        $this->authorizeSchool($user, $assessmentType);

        $validated = $request->validate([
            'nama' => 'required|string|max:255',
            'singkatan' => 'required|string|max:255',
            'bobot' => 'required|integer|min:1',
        ]);

        $assessmentType->update($validated);

        return redirect()
            ->route('assessment-types.index', $this->routeParameters($user, (int) $assessmentType->school_id))
            ->with('success', 'Jenis penilaian berhasil diperbarui.');
    }

    public function destroy(Request $request, AssessmentType $assessmentType)
    {
        $user = $this->authorizeManager($request->user());
        $this->authorizeSchool($user, $assessmentType);

        if ($assessmentType->assessments()->exists()) {
            return back()->with('error', 'Jenis penilaian tidak dapat dihapus karena sudah digunakan.');
        }

        $schoolId = (int) $assessmentType->school_id;
        $assessmentType->delete();

        return redirect()
            ->route('assessment-types.index', $this->routeParameters($user, $schoolId))
            ->with('success', 'Jenis penilaian berhasil dihapus.');
    }

    private function authorizeManager(User $user): User
    {
        abort_unless($user->hasAnyRole(self::MANAGER_ROLES), 403, 'Akses ditolak.');

        return $user;
    }

    private function authorizeSchool(User $user, AssessmentType $assessmentType): void
    {
        if (! $user->hasRole('superadmin') && (int) $assessmentType->school_id !== $this->schoolIdFor($user)) {
            abort(404);
        }
    }

    private function schoolIdFor(User $user): int
    {
        abort_unless($user->school_id, 403, 'Akun ini belum terhubung ke sekolah.');

        return (int) $user->school_id;
    }

    private function routeParameters(User $user, int $schoolId): array
    {
        return $user->hasRole('superadmin') ? ['school_id' => $schoolId] : [];
    }
}
