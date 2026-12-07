<?php

namespace App\Http\Controllers;

use App\Exports\AssessmentDetailExport;
use App\Exports\FinalGradeRecapExport;
use App\Exports\AssessmentTypeRecapExport;
use App\Models\AcademicYear;
use App\Models\Assessment;
use App\Models\AssessmentScore;
use App\Models\AssessmentType;
use App\Models\Classroom;
use App\Models\ClassroomSubject;
use App\Models\GradeCurveRule;
use App\Models\Student;
use App\Models\SubjectFinalGrade;
use App\Models\Subject;
use App\Services\FinalGradeService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;

class AssessmentController extends Controller
{
    // TAHAP 1: FORM MEMBUAT WADAH PENILAIAN
    public function create()
    {
        $employeeId = auth()->user()->employee->id ?? 0;
        $schoolId = auth()->user()->school_id;

        // PERBAIKAN: Ambil ID Tahun Ajaran secara dinamis (Otomatis melacak yang aktif)
        $activeYear = AcademicYear::where('school_id', $schoolId)
            ->where('is_active', true)
            ->first();

        // Jika tidak ada tahun ajaran aktif, kembalikan error
        if (! $activeYear) {
            return back()->with('error', 'Tidak ada Tahun Ajaran Aktif untuk sekolah Anda. Harap hubungi Admin.');
        }

        $activeYearId = $activeYear->id;

        $classesData = [];

        // 1. Ambil Kelas di mana dia adalah WALI KELAS
        $waliKelas = Classroom::where('homeroom_teacher_id', $employeeId)
            ->where('academic_year_id', $activeYearId)
            ->get();

        foreach ($waliKelas as $kelas) {
            // Jika wali kelas, ambil semua mapel khusus wali kelas di tingkat tersebut
            $subjects = Subject::where('school_id', $schoolId)
                ->where('tingkat', $kelas->tingkat)
                ->where('pengampu', 'guru_kelas')
                ->get();

            $classesData[$kelas->id] = [
                'nama_kelas' => $kelas->tingkat.' - '.$kelas->nama_kelas,
                'subjects' => $subjects->map(fn ($s) => ['id' => $s->id, 'nama' => $s->nama_mapel])->toArray(),
            ];
        }

        // 2. Ambil Kelas di mana dia adalah GURU MAPEL (Cth: Agama / PJOK)
        $mapelKhusus = ClassroomSubject::where('employee_id', $employeeId)
            ->with(['classroom', 'subject'])
            ->whereHas('classroom', function ($q) use ($activeYearId) {
                $q->where('academic_year_id', $activeYearId);
            })
            ->get();

        foreach ($mapelKhusus as $mk) {
            $kelasId = $mk->classroom->id;

            // Jika kelasnya belum ada di array (berarti dia bukan wali kelas di kelas ini), buat wadahnya
            if (! isset($classesData[$kelasId])) {
                $classesData[$kelasId] = [
                    'nama_kelas' => $mk->classroom->tingkat.' - '.$mk->classroom->nama_kelas,
                    'subjects' => [],
                ];
            }
            // Masukkan mapel khusus ini ke kelas tersebut
            $classesData[$kelasId]['subjects'][] = [
                'id' => $mk->subject->id,
                'nama' => $mk->subject->nama_mapel,
            ];
        }
        $assessmentTypes = AssessmentType::where('school_id', $schoolId)->get();

        return view('assessments.create', compact('classesData', 'assessmentTypes'));
    }

    // MENYIMPAN WADAH PENILAIAN & LEMPAR KE TAHAP 2
    public function store(Request $request)
    {
        $request->validate([
            'classroom_id' => 'required|exists:classrooms,id',
            'subject_id' => 'required|exists:subjects,id',
            'assessment_type_id' => 'required|exists:assessment_types,id',
            'keterangan' => 'required|string|max:255',
            'tanggal' => 'required|date',
        ]);

        $schoolId = auth()->user()->school_id;

        // PERBAIKAN: Ambil ID Tahun Ajaran aktif saat menyimpan
        $activeYear = AcademicYear::where('school_id', $schoolId)
            ->where('is_active', true)
            ->first();

        if (! $activeYear) {
            return back()->with('error', 'Gagal menyimpan: Tahun ajaran aktif belum ditentukan.');
        }

        $assessment = Assessment::create([
            'school_id' => $schoolId,
            'academic_year_id' => $activeYear->id,
            'classroom_id' => $request->classroom_id,
            'subject_id' => $request->subject_id,
            'employee_id' => auth()->user()->employee->id ?? 0,
            'assessment_type_id' => $request->assessment_type_id,
            'keterangan' => $request->keterangan,
            'tanggal' => $request->tanggal,
        ]);

        // Lempar ke halaman input nilai
        return redirect()->route('assessments.input', $assessment->id);
    }

    public function edit(Assessment $assessment)
    {
        $user = auth()->user();
        if (! $user->hasRole('superadmin') && $assessment->employee_id !== ($user->employee->id ?? 0)) {
            abort(403, 'Akses ditolak: Anda tidak memiliki akses ke penilaian ini.');
        }

        $assessment->load(['classroom', 'subject', 'assessmentType'])->loadCount('scores');
        $subjects = $this->availableSubjectsFor($assessment);
        $assessmentTypes = AssessmentType::where('school_id', $assessment->school_id)->orderBy('nama')->get();

        return view('assessments.edit', compact('assessment', 'subjects', 'assessmentTypes'));
    }

    public function update(Request $request, Assessment $assessment)
    {
        $user = auth()->user();
        if (! $user->hasRole('superadmin') && $assessment->employee_id !== ($user->employee->id ?? 0)) {
            abort(403, 'Akses ditolak.');
        }

        $allowedSubjectIds = $this->availableSubjectsFor($assessment)->pluck('id')->all();

        $validated = $request->validate([
            'subject_id' => ['required', Rule::in($allowedSubjectIds)],
            'assessment_type_id' => [
                'required',
                Rule::exists('assessment_types', 'id')->where('school_id', $assessment->school_id),
            ],
            'keterangan' => 'required|string|max:255',
        ]);

        $assessment->update($validated);

        return redirect()->route('assessments.index')
            ->with('success', 'Detail penilaian diperbarui. Nilai siswa tetap tersimpan dan rekap mengikuti data terbaru.');
    }

    public function toggleStudentVisibility(Request $request, Assessment $assessment)
    {
        $user = auth()->user();
        if (! $user->hasRole('superadmin') && $assessment->employee_id !== ($user->employee->id ?? 0)) {
            abort(403, 'Akses ditolak.');
        }

        $assessment->update([
            'is_visible_to_students' => ! $assessment->is_visible_to_students,
        ]);

        $message = $assessment->is_visible_to_students
            ? 'Penilaian kini dapat dilihat peserta didik.'
            : 'Penilaian disembunyikan dari peserta didik.';

        if ($request->expectsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => $message,
                'is_visible_to_students' => $assessment->is_visible_to_students,
            ]);
        }

        return redirect()->route('assessments.index')->with('success', $message);
    }

    private function availableSubjectsFor(Assessment $assessment)
    {
        $employeeId = auth()->user()->employee->id ?? 0;
        $classroom = $assessment->classroom;
        $subjects = collect();

        if ((int) $classroom->homeroom_teacher_id === (int) $employeeId) {
            $subjects = Subject::where('school_id', $assessment->school_id)
                ->where('tingkat', $classroom->tingkat)
                ->where('pengampu', 'guru_kelas')
                ->get();
        }

        $assignedSubjects = ClassroomSubject::where('employee_id', $employeeId)
            ->where('classroom_id', $classroom->id)
            ->whereHas('subject', fn ($query) => $query->where('school_id', $assessment->school_id))
            ->with('subject')
            ->get()
            ->pluck('subject')
            ->filter();

        $currentSubject = Subject::where('school_id', $assessment->school_id)
            ->whereKey($assessment->subject_id)
            ->first();

        return $subjects->merge($assignedSubjects)
            ->when($currentSubject, fn ($available) => $available->push($currentSubject))
            ->unique('id')
            ->sortBy('nama_mapel')
            ->values();
    }

    // TAHAP 2: MENAMPILKAN HALAMAN INPUT NILAI MARATON
    public function input(Assessment $assessment)
    {
        // Pastikan hanya pembuat penilaian atau superadmin yang bisa akses
        $user = auth()->user();
        if (! $user->hasRole('superadmin') && $assessment->employee_id !== ($user->employee->id ?? 0)) {
            abort(403, 'Akses ditolak: Anda tidak memiliki akses ke penilaian ini.');
        }

        // Load data relasi untuk ditampilkan di header
        $assessment->load(['classroom', 'subject', 'assessmentType']);

        // Ambil daftar siswa yang ada di kelas tersebut (diurutkan abjad)
        $students = Student::whereHas('classrooms', function ($query) use ($assessment) {
            $query->where('classrooms.id', $assessment->classroom_id);
        })->orderBy('nama_lengkap', 'asc')->get();

        // Ambil nilai yang sudah ada (jika guru sedang mengedit nilai)
        $existingScores = AssessmentScore::where('assessment_id', $assessment->id)
            ->pluck('score', 'student_id')
            ->toArray();

        return view('assessments.input', compact('assessment', 'students', 'existingScores'));
    }

    // MENYIMPAN SELURUH NILAI SISWA KE DATABASE
    public function updateScores(Request $request, Assessment $assessment)
    {
        $user = auth()->user();
        if (! $user->hasRole('superadmin') && $assessment->employee_id !== ($user->employee->id ?? 0)) {
            abort(403, 'Akses ditolak.');
        }

        // Validasi: pastikan data scores dikirim dalam bentuk array (student_id => score)
        $request->validate([
            'scores' => 'required|array',
            'scores.*' => 'nullable|numeric|min:0|max:100', // Nilai kosong diizinkan, maksimal 100
        ]);

        foreach ($request->scores as $studentId => $score) {
            // Jika guru mengisi nilai (tidak kosong)
            if ($score !== null) {
                AssessmentScore::updateOrCreate(
                    [
                        'assessment_id' => $assessment->id,
                        'student_id' => $studentId,
                    ],
                    [
                        'score' => $score,
                    ]
                );
            } else {
                // Jika guru mengosongkan kotak input, hapus nilainya dari database
                AssessmentScore::where('assessment_id', $assessment->id)
                    ->where('student_id', $studentId)
                    ->delete();
            }
        }

        // Redirect kembali ke halaman index dengan pesan sukses
        return redirect()->route('assessments.index')->with('success', 'Nilai berhasil disimpan!');
    }

    // MENAMPILKAN RIWAYAT PENILAIAN
    public function index(Request $request)
    {
        $user = auth()->user();

        // Mulai kueri ambil data penilaian beserta relasi tabelnya
        $query = Assessment::with(['classroom', 'subject', 'assessmentType'])
            ->withCount('scores'); // Ini akan otomatis menghitung berapa siswa yang sudah dinilai

        // Jika yang login bukan superadmin, tampilkan HANYA penilaian miliknya sendiri
        if (! $user->hasRole('superadmin')) {
            $query->where('employee_id', $user->employee->id ?? 0);
        }

        $subjectIds = (clone $query)->distinct()->pluck('subject_id');
        $assessmentTypeIds = (clone $query)->distinct()->pluck('assessment_type_id');
        $subjects = Subject::whereIn('id', $subjectIds)->orderBy('nama_mapel')->get();
        $assessmentTypes = AssessmentType::whereIn('id', $assessmentTypeIds)->orderBy('nama')->get();

        if ($request->filled('subject_id')) {
            $query->where('subject_id', $request->input('subject_id'));
        }

        if ($request->filled('assessment_type_id')) {
            $query->where('assessment_type_id', $request->input('assessment_type_id'));
        }

        // Tampilkan 10 data terbaru per halaman
        $assessments = $query->orderBy('created_at', 'desc')->paginate(10)->withQueryString();

        return view('assessments.index', compact('assessments', 'subjects', 'assessmentTypes'));
    }

    // MENGHAPUS WADAH PENILAIAN
    public function destroy(Assessment $assessment)
    {
        $user = auth()->user();
        // Cek keamanan ganda
        if (! $user->hasRole('superadmin') && $assessment->employee_id !== ($user->employee->id ?? 0)) {
            abort(403, 'Akses ditolak.');
        }

        // Karena di tabel migration kita pakai cascadeOnDelete(),
        // menghapus assessment otomatis menghapus semua score siswanya juga!
        $assessment->delete();

        return redirect()->route('assessments.index')->with('success', 'Riwayat penilaian beserta nilainya berhasil dihapus secara permanen.');
    }

    // MENAMPILKAN MATRIKS REKAP NILAI
    public function recap(Request $request)
    {
        $employeeId = auth()->user()->employee->id ?? 0;
        $schoolId = auth()->user()->school_id;
        $request->validate([
            'classroom_id' => ['nullable', 'integer', Rule::exists('classrooms', 'id')->where('school_id', $schoolId)],
            'subject_id' => $request->input('subject_id') === 'all'
                ? ['nullable', Rule::in(['all'])]
                : ['nullable', 'integer', Rule::exists('subjects', 'id')->where('school_id', $schoolId)],
            'assessment_type_id' => ['nullable', 'integer', Rule::exists('assessment_types', 'id')->where('school_id', $schoolId)],
            'filter_nilai' => ['nullable', Rule::in(['belum', 'nol', 'belum_nol'])],
            'export' => ['nullable', Rule::in(['excel'])],
        ]);

        // Ambil ID Tahun Ajaran secara dinamis
        $activeYear = AcademicYear::where('school_id', $schoolId)
            ->where('is_active', true)
            ->first();

        $activeYearId = $activeYear ? $activeYear->id : 0;

        // 1. SIAPKAN DATA UNTUK DROPDOWN
        $classesData = [];

        $waliKelas = Classroom::where('homeroom_teacher_id', $employeeId)
            ->where('academic_year_id', $activeYearId)
            ->get();

        foreach ($waliKelas as $kelas) {
            $subjects = Subject::where('school_id', $schoolId)->where('tingkat', $kelas->tingkat)->where('pengampu', 'guru_kelas')->get();
            $classesData[$kelas->id] = [
                'nama_kelas' => $kelas->tingkat.' - '.$kelas->nama_kelas,
                'subjects' => $subjects->map(fn ($s) => ['id' => $s->id, 'nama' => $s->nama_mapel])->toArray(),
            ];
        }

        $mapelKhusus = ClassroomSubject::where('employee_id', $employeeId)
            ->with(['classroom', 'subject'])
            ->whereHas('classroom', fn ($q) => $q->where('academic_year_id', $activeYearId))
            ->get();

        foreach ($mapelKhusus as $mk) {
            $kelasId = $mk->classroom->id;
            if (! isset($classesData[$kelasId])) {
                $classesData[$kelasId] = ['nama_kelas' => $mk->classroom->tingkat.' - '.$mk->classroom->nama_kelas, 'subjects' => []];
            }
            $classesData[$kelasId]['subjects'][] = ['id' => $mk->subject->id, 'nama' => $mk->subject->nama_mapel];
        }

        // 2. AMBIL DATA NILAI
        $students = collect();
        $assessments = collect();
        $matrixScores = [];
        $assessmentTypes = AssessmentType::where('school_id', $schoolId)->orderBy('nama')->get();

        if ($request->filled('classroom_id')) {
            $classroomId = $request->classroom_id;

            // Kueri dasar untuk mengambil penilaian
            $queryUjian = Assessment::where('classroom_id', $classroomId)
                ->with(['subject', 'assessmentType'])
                ->where(function ($query) {
                    // Kecualikan format non-tes (Izinkan 'tes' atau data lama yang formatnya null)
                    $query->where('format', '!=', 'non-tes')
                        ->orWhereNull('format');
                });

            // Jika pilih mapel spesifik
            if ($request->filled('subject_id') && $request->subject_id !== 'all') {
                $queryUjian->where('subject_id', $request->subject_id);
            }

            // Jika pilih jenis penilaian (Ulangan Harian, UTS, dll)
            if ($request->filled('assessment_type_id')) {
                $queryUjian->where('assessment_type_id', $request->assessment_type_id);
            }

            // Urutkan berdasarkan Mapel lalu Tanggal
            $assessments = $queryUjian->orderBy('subject_id', 'asc')->orderBy('tanggal', 'asc')->get();

            // Ambil siswa
            $students = Student::whereHas('classrooms', function ($q) use ($classroomId) {
                $q->where('classrooms.id', $classroomId);
            })->orderBy('nama_lengkap', 'asc')->get();

            // Ambil skor
            if ($assessments->count() > 0) {
                $rawScores = AssessmentScore::whereIn('assessment_id', $assessments->pluck('id'))->get();
                foreach ($rawScores as $score) {
                    $matrixScores[$score->student_id][$score->assessment_id] = $score->score;
                }
            }

            // Filter siswa yang belum ulangan (kosong) dan/atau bernilai 0
            $filterNilai = $request->input('filter_nilai');
            if (in_array($filterNilai, ['belum', 'nol', 'belum_nol'], true) && $assessments->count() > 0) {
                $students = $students->filter(function ($siswa) use ($assessments, $matrixScores, $filterNilai) {
                    foreach ($assessments as $ujian) {
                        $nilai = $matrixScores[$siswa->id][$ujian->id] ?? null;
                        $belum = $nilai === null;
                        $nol = $nilai !== null && (float) $nilai == 0;
                        if (($filterNilai === 'belum' && $belum) || ($filterNilai === 'nol' && $nol) || ($filterNilai === 'belum_nol' && ($belum || $nol))) {
                            return true;
                        }
                    }

                    return false;
                })->values();
            }
        }

        if ($request->input('export') === 'excel' && $request->filled(['classroom_id', 'subject_id'])) {
            return Excel::download(
                new AssessmentDetailExport($students, $assessments, $matrixScores, $request->input('subject_id') === 'all'),
                'gradebook_kelas_'.$request->input('classroom_id').'.xlsx'
            );
        }

        return view('assessments.recap', compact('classesData', 'students', 'assessments', 'matrixScores', 'assessmentTypes'));
    }

    // MENAMPILKAN MATRIKS RATA-RATA PER JENIS PENILAIAN
    public function recapByType(Request $request, FinalGradeService $finalGradeService)
    {
        $employeeId = auth()->user()->employee->id ?? 0;
        $schoolId = auth()->user()->school_id;
        $isGradeCurveSubmission = $request->isMethod('post');
        $isGradeCurvePage = $request->routeIs('assessments.gradeCurve', 'assessments.gradeCurve.apply');
        $request->validate([
            'classroom_id' => [
                $isGradeCurveSubmission ? 'required' : 'nullable',
                'integer',
                Rule::exists('classrooms', 'id')->where('school_id', $schoolId),
            ],
            'subject_id' => $isGradeCurveSubmission
                ? ($request->input('subject_id') === 'all'
                    ? ['required', Rule::in(['all'])]
                    : ['required', 'integer', Rule::exists('subjects', 'id')->where('school_id', $schoolId)])
                : ($request->input('subject_id') === 'all'
                    ? ['nullable', Rule::in(['all'])]
                    : ['nullable', 'integer', Rule::exists('subjects', 'id')->where('school_id', $schoolId)]),
            'assessment_type_id' => ['nullable', 'integer', Rule::exists('assessment_types', 'id')->where('school_id', $schoolId)],
            'export' => ['nullable', Rule::in(['excel', 'final_grades'])],
        ]);

        if ($isGradeCurveSubmission) {
            $request->validate([
                'nilai_batas_bawah' => ['required', 'numeric', 'min:0', 'max:100'],
                'nilai_batas_atas' => ['required', 'numeric', 'gt:nilai_batas_bawah', 'max:100'],
                'target_bawah' => ['required', 'numeric', 'min:0', 'max:100'],
                'target_atas' => ['required', 'numeric', 'gt:target_bawah', 'max:100'],
            ], [
                'nilai_batas_bawah.required' => 'Batas bawah nilai asli wajib diisi.',
                'nilai_batas_bawah.numeric' => 'Batas bawah nilai asli harus berupa angka.',
                'nilai_batas_bawah.min' => 'Batas bawah nilai asli tidak boleh kurang dari 0.',
                'nilai_batas_bawah.max' => 'Batas bawah nilai asli tidak boleh lebih dari 100.',
                'nilai_batas_atas.required' => 'Batas atas nilai asli wajib diisi.',
                'nilai_batas_atas.numeric' => 'Batas atas nilai asli harus berupa angka.',
                'nilai_batas_atas.gt' => 'Batas atas nilai asli harus lebih besar dari batas bawah.',
                'nilai_batas_atas.max' => 'Batas atas nilai asli tidak boleh lebih dari 100.',
                'target_bawah.required' => 'Nilai rapor terendah wajib diisi.',
                'target_bawah.numeric' => 'Nilai rapor terendah harus berupa angka.',
                'target_bawah.min' => 'Nilai rapor terendah tidak boleh kurang dari 0.',
                'target_bawah.max' => 'Nilai rapor terendah tidak boleh lebih dari 100.',
                'target_atas.required' => 'Nilai rapor tertinggi wajib diisi.',
                'target_atas.numeric' => 'Nilai rapor tertinggi harus berupa angka.',
                'target_atas.gt' => 'Nilai rapor tertinggi harus lebih besar dari nilai rapor terendah.',
                'target_atas.max' => 'Nilai rapor tertinggi tidak boleh lebih dari 100.',
            ]);

            if ($request->filled('assessment_type_id')) {
                throw ValidationException::withMessages([
                    'assessment_type_id' => 'Katrol nilai harus menghitung semua jenis penilaian.',
                ]);
            }
        }

        $activeYear = AcademicYear::where('school_id', $schoolId)
            ->where('is_active', true)
            ->first();

        $activeYearId = $activeYear ? $activeYear->id : 0;

        // 1. SIAPKAN DATA UNTUK DROPDOWN
        $classesData = [];

        $waliKelas = Classroom::where('homeroom_teacher_id', $employeeId)
            ->where('academic_year_id', $activeYearId)
            ->get();

        foreach ($waliKelas as $kelas) {
            $subjects = Subject::where('school_id', $schoolId)->where('tingkat', $kelas->tingkat)->where('pengampu', 'guru_kelas')->get();
            $classesData[$kelas->id] = [
                'nama_kelas' => $kelas->tingkat.' - '.$kelas->nama_kelas,
                'subjects' => $subjects->map(fn ($s) => ['id' => $s->id, 'nama' => $s->nama_mapel])->toArray(),
            ];
        }

        $mapelKhusus = ClassroomSubject::where('employee_id', $employeeId)
            ->with(['classroom', 'subject'])
            ->whereHas('classroom', fn ($q) => $q->where('academic_year_id', $activeYearId))
            ->get();

        foreach ($mapelKhusus as $mk) {
            $kelasId = $mk->classroom->id;
            if (! isset($classesData[$kelasId])) {
                $classesData[$kelasId] = ['nama_kelas' => $mk->classroom->tingkat.' - '.$mk->classroom->nama_kelas, 'subjects' => []];
            }
            $classesData[$kelasId]['subjects'][] = ['id' => $mk->subject->id, 'nama' => $mk->subject->nama_mapel];
        }

        $allowedSubjectIds = collect();
        if (($isGradeCurveSubmission || $isGradeCurvePage) && $request->filled('classroom_id')) {
            abort_unless(array_key_exists((string) $request->classroom_id, $classesData), 403);
            $allowedSubjectIds = collect($classesData[$request->classroom_id]['subjects'] ?? [])
                ->pluck('id')
                ->map(fn ($id) => (int) $id);

            if ($request->filled('subject_id') && $request->subject_id !== 'all') {
                abort_unless($allowedSubjectIds->contains((int) $request->subject_id), 403);
            }
        }

        // 2. AMBIL DATA DAN HITUNG RATA-RATA & RANKING
        $students = collect();
        $subjects = collect();
        $assessmentTypes = AssessmentType::where('school_id', $schoolId)->orderBy('nama')->get();
        $averageScores = [];
        $subjectAverages = [];
        $usedTypesPerSubject = [];
        $studentAverages = []; // Array Rata-Rata Keseluruhan Siswa
        $studentRanks = [];    // Array Ranking Siswa

        if ($request->filled('classroom_id')) {
            $classroomId = $request->classroom_id;

            $students = Student::whereHas('classrooms', function ($q) use ($classroomId) {
                $q->where('classrooms.id', $classroomId);
            })->orderBy('nama_lengkap', 'asc')->get();

            // Kueri Penilaian - Filter berdasarkan Mapel jika di-request
            $queryAss = Assessment::where('classroom_id', $classroomId)
                ->with(['subject', 'assessmentType'])
                ->where(function ($query) {
                    $query->where('format', '!=', 'non-tes')
                        ->orWhereNull('format');
                });

            // Membatasi kueri jika dropdown Mapel tidak diset "Semua Mata Pelajaran"
            if ($request->filled('subject_id') && $request->subject_id !== 'all') {
                $queryAss->where('subject_id', $request->subject_id);
            }

            if ($isGradeCurvePage) {
                $queryAss->whereIn('subject_id', $allowedSubjectIds);
            }

            if ($request->filled('assessment_type_id')) {
                $queryAss->where('assessment_type_id', $request->assessment_type_id);
            }

            $assessments = $queryAss->get();
            $subjects = $assessments->pluck('subject')->unique('id')->sortBy('nama_mapel');

            if ($assessments->count() > 0) {
                $rawScores = AssessmentScore::whereIn('assessment_id', $assessments->pluck('id'))->get();
                $assessmentMap = $assessments->keyBy('id');

                $temp = [];

                foreach ($rawScores as $score) {
                    $ass = $assessmentMap[$score->assessment_id];
                    $subjId = $ass->subject_id;
                    $typeId = $ass->assessment_type_id;
                    $stuId = $score->student_id;

                    if ($ass->assessmentType) {
                        $usedTypesPerSubject[$subjId][$typeId] = $ass->assessmentType;
                    }

                    if (! isset($temp[$stuId][$subjId][$typeId])) {
                        $temp[$stuId][$subjId][$typeId] = ['total' => 0, 'count' => 0];
                    }
                    $temp[$stuId][$subjId][$typeId]['total'] += $score->score;
                    $temp[$stuId][$subjId][$typeId]['count'] += 1;
                }

                // Kalkulasi Rata-rata Jenis & Keseluruhan per Siswa
                // Kalkulasi Rata-rata Jenis & Keseluruhan per Siswa
                foreach ($students as $student) {
                    $stuId = $student->id;

                    // Siapkan variabel penampung untuk perhitungan bobot
                    $totalWeightedScore = 0;
                    $totalBobot = 0;
                    $subjectWeightedScores = [];
                    $subjectWeights = [];

                    if (isset($temp[$stuId])) {
                        foreach ($temp[$stuId] as $subjId => $typeData) {
                            foreach ($typeData as $typeId => $data) {
                                // 1. Hitung rata-rata murni per jenis penilaian (Misal: Rata-rata UH)
                                $avg = round($data['total'] / $data['count'], 1);
                                $averageScores[$stuId][$subjId][$typeId] = $avg;

                                // 2. Ambil nilai bobot dari assessmentType yang bersangkutan (default 1 jika kosong)
                                $bobot = $usedTypesPerSubject[$subjId][$typeId]->bobot ?? 1;

                                // 3. Kalikan rata-rata jenis penilaian tersebut dengan bobotnya
                                $totalWeightedScore += ($avg * $bobot);

                                // 4. Kumpulkan total bobot yang digunakan
                                $totalBobot += $bobot;
                                $subjectWeightedScores[$subjId] = ($subjectWeightedScores[$subjId] ?? 0) + ($avg * $bobot);
                                $subjectWeights[$subjId] = ($subjectWeights[$subjId] ?? 0) + $bobot;
                            }
                        }
                    }

                    foreach ($subjectWeightedScores as $subjId => $weightedScore) {
                        $subjectAverages[$stuId][$subjId] = $subjectWeights[$subjId] > 0
                            ? round($weightedScore / $subjectWeights[$subjId], 1)
                            : null;
                    }

                    // Rata-rata keseluruhan = Total Nilai Berbobot dibagi Total Bobot
                    $studentAverages[$stuId] = $totalBobot > 0 ? round($totalWeightedScore / $totalBobot, 1) : 0;
                }

                // Urutkan collection $students dari rata-rata tertinggi ke terendah
                $students = $students->sortByDesc(function ($student) use ($studentAverages) {
                    return $studentAverages[$student->id];
                })->values(); // reindex

                // Menentukan Ranking (dengan sistem peringkat padat untuk nilai seri)
                $currentRank = 1;
                $previousAvg = null;
                $actualPosition = 1;

                foreach ($students as $student) {
                    $avg = $studentAverages[$student->id];

                    if ($previousAvg !== null && $avg < $previousAvg) {
                        $currentRank = $actualPosition;
                    }

                    // Beri strip '-' jika nilainya 0 (kosong/belum ada nilai)
                    $studentRanks[$student->id] = $avg > 0 ? $currentRank : '-';

                    $previousAvg = $avg;
                    $actualPosition++;
                }
            }
        }

        if ($isGradeCurveSubmission) {
            if ($request->subject_id === 'all') {
                $rawScoresBySubject = [];
                foreach ($allowedSubjectIds as $subjectId) {
                    $rawScores = [];
                    foreach ($students as $student) {
                        $rawScore = $subjectAverages[$student->id][$subjectId] ?? null;
                        if ($rawScore !== null) {
                            $rawScores[$student->id] = $rawScore;
                        }
                    }

                    if ($rawScores !== []) {
                        $rawScoresBySubject[$subjectId] = $rawScores;
                    }
                }

                if ($rawScoresBySubject === []) {
                    throw ValidationException::withMessages([
                        'nilai_batas_bawah' => 'Belum ada nilai penilaian yang dapat dikatrol untuk mata pelajaran di kelas ini.',
                    ]);
                }

                $finalGradeService->applyAssessmentTypeGradeCurves(
                    (int) $schoolId,
                    (int) $activeYearId,
                    (int) $request->classroom_id,
                    $rawScoresBySubject,
                    (float) $request->nilai_batas_bawah,
                    (float) $request->nilai_batas_atas,
                    (float) $request->target_bawah,
                    (float) $request->target_atas
                );
            } else {
                $rawScores = [];
                foreach ($students as $student) {
                    $rawScore = $subjectAverages[$student->id][$request->subject_id] ?? null;
                    if ($rawScore !== null) {
                        $rawScores[$student->id] = $rawScore;
                    }
                }

                if ($rawScores === []) {
                    throw ValidationException::withMessages([
                        'nilai_batas_bawah' => 'Belum ada nilai dari jenis penilaian yang dapat dikatrol untuk mata pelajaran ini.',
                    ]);
                }

                $finalGradeService->applyAssessmentTypeGradeCurve(
                    (int) $schoolId,
                    (int) $activeYearId,
                    (int) $request->classroom_id,
                    (int) $request->subject_id,
                    $rawScores,
                    (float) $request->nilai_batas_bawah,
                    (float) $request->nilai_batas_atas,
                    (float) $request->target_bawah,
                    (float) $request->target_atas
                );
            }

            return redirect()->route($isGradeCurvePage ? 'assessments.gradeCurve' : 'assessments.recapByType', [
                'classroom_id' => $request->classroom_id,
                'subject_id' => $request->subject_id,
            ])->with('success', 'Nilai akhir rapor berhasil dihitung dan disimpan.');
        }

        $selectedSubject = null;
        $gradeCurveRule = null;
        $finalGrades = collect();
        $selectedSubjectRawScores = collect();
        $subjectScoreRanges = collect();
        $isAllSubjects = $request->input('subject_id') === 'all';

        if ($request->filled('classroom_id') && $request->filled('subject_id') && $request->subject_id !== 'all') {
            $selectedSubject = Subject::where('school_id', $schoolId)->find($request->subject_id);
            $gradeCurveRule = GradeCurveRule::where('school_id', $schoolId)
                ->where('academic_year_id', $activeYearId)
                ->where('classroom_id', $request->classroom_id)
                ->where('subject_id', $request->subject_id)
                ->first();
            $finalGrades = SubjectFinalGrade::with(['student:id,nama_lengkap', 'subject:id,nama_mapel'])
                ->where('school_id', $schoolId)
                ->where('academic_year_id', $activeYearId)
                ->where('classroom_id', $request->classroom_id)
                ->where('subject_id', $request->subject_id)
                ->orderBy('student_id')
                ->get();
            $selectedSubjectRawScores = collect($students)
                ->map(fn ($student) => $subjectAverages[$student->id][$request->subject_id] ?? null)
                ->filter(fn ($score) => $score !== null)
                ->values();
        }

        if ($isGradeCurvePage && $request->filled('classroom_id') && $isAllSubjects) {
            $subjectScoreRanges = $subjects
                ->whereIn('id', $allowedSubjectIds)
                ->map(function ($subject) use ($students, $subjectAverages) {
                    $scores = $students
                        ->map(fn ($student) => $subjectAverages[$student->id][$subject->id] ?? null)
                        ->filter(fn ($score) => $score !== null)
                        ->values();

                    return [
                        'subject' => $subject,
                        'scores' => $scores,
                        'min' => $scores->min(),
                        'max' => $scores->max(),
                    ];
                })
                ->filter(fn ($range) => $range['scores']->isNotEmpty())
                ->values();

            $finalGrades = SubjectFinalGrade::with(['student:id,nama_lengkap', 'subject:id,nama_mapel'])
                ->where('school_id', $schoolId)
                ->where('academic_year_id', $activeYearId)
                ->where('classroom_id', $request->classroom_id)
                ->whereIn('subject_id', $allowedSubjectIds)
                ->orderBy('subject_id')
                ->orderBy('student_id')
                ->get();
        }

        if ($request->input('export') === 'final_grades') {
            abort_if($finalGrades->isEmpty(), 404);

            return Excel::download(
                new FinalGradeRecapExport($finalGrades, $isAllSubjects, $usedTypesPerSubject, $averageScores),
                'nilai_rapor_'.($isAllSubjects ? 'semua_mapel_' : '').'kelas_'.$request->input('classroom_id').'.xlsx'
            );
        }

        if ($request->input('export') === 'excel' && $request->filled(['classroom_id', 'subject_id'])) {
            return Excel::download(
                new AssessmentTypeRecapExport(
                    $students,
                    $subjects,
                    $usedTypesPerSubject,
                    $averageScores,
                    $studentAverages,
                    $studentRanks,
                    $request->input('subject_id') === 'all'
                ),
                'rekap_jenis_kelas_'.$request->input('classroom_id').'.xlsx'
            );
        }

        $viewData = compact(
            'classesData',
            'students',
            'subjects',
            'assessmentTypes',
            'usedTypesPerSubject',
            'averageScores',
            'subjectAverages',
            'studentAverages',
            'studentRanks',
            'activeYear',
            'selectedSubject',
            'gradeCurveRule',
            'finalGrades',
            'selectedSubjectRawScores',
            'subjectScoreRanges',
            'isAllSubjects'
        );

        if ($isGradeCurvePage) {
            return view('assessments.grade_curve', $viewData);
        }

        return view('assessments.recap_types', $viewData);
    }
}
