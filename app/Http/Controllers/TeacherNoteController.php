<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Assessment;
use App\Models\AssessmentCriteriaScore;
use App\Models\AssessmentNote;
use App\Models\AssessmentScore;
use App\Models\Classroom;
use App\Models\SubjectFinalGrade;
use App\Models\TeacherNote;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\ImageManager;

class TeacherNoteController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        $schoolId = $user->school_id;

        $activeYear = AcademicYear::where('school_id', $schoolId)->where('is_active', true)->first();

        $myClassrooms = collect();
        $students = collect();
        $riwayatCatatan = collect();
        $selectedClassroom = null;

        if ($activeYear) {
            if ($user->hasRole('guru')) {
                $employeeId = $user->employee->id ?? 0;
                $myClassrooms = Classroom::where('school_id', $schoolId)
                    ->where('academic_year_id', $activeYear->id)
                    ->where('homeroom_teacher_id', $employeeId)
                    ->get();
            } else {
                $myClassrooms = Classroom::where('school_id', $schoolId)
                    ->where('academic_year_id', $activeYear->id)
                    ->get();
            }

            if ($request->filled('classroom_id')) {
                $selectedClassroom = Classroom::with(['students' => function ($q) {
                    $q->orderBy('nama_lengkap', 'asc');
                }])->find($request->classroom_id);

                if ($selectedClassroom) {
                    $students = $selectedClassroom->students;

                    // Ambil riwayat kejadian terbaru di kelas ini
                    $riwayatCatatan = TeacherNote::with('student')
                        ->where('classroom_id', $selectedClassroom->id)
                        ->where('academic_year_id', $activeYear->id)
                        ->latest()
                        ->limit(10) // Ambil 5 data terbaru saja
                        ->get();
                }
            }
        }

        return view('teacher_notes.index', compact('activeYear', 'myClassrooms', 'students', 'riwayatCatatan', 'selectedClassroom'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'classroom_id' => 'required|exists:classrooms,id',
            'jenis_catatan' => 'required|string',
            'tanggal' => 'required|date',
            'catatan' => 'required|string',
            'student_ids' => 'required|array|min:1',
            // Update: Validasi foto sebagai array
            'foto' => 'nullable|array',
            'foto.*' => 'image|mimes:jpeg,png,jpg,webp|max:10240',
        ], [
            'student_ids.required' => 'Pilih minimal satu siswa yang terlibat.',
            'foto.*.max' => 'Ukuran setiap foto tidak boleh lebih dari 2MB.',
            'foto.*.image' => 'File harus berupa gambar.',
            'foto.*.mimes' => 'Format foto harus jpeg, png, jpg, atau webp.', ]);

        $schoolId = auth()->user()->school_id;
        $employeeId = auth()->user()->employee->id ?? 0;
        $activeYear = AcademicYear::where('school_id', $schoolId)->where('is_active', true)->first();

        if (! $activeYear) {
            return back()->with('error', 'Tahun ajaran aktif tidak ditemukan.');
        }

        // 1. PROSES UPLOAD BANYAK FOTO
        $fotoPaths = [];
        if ($request->hasFile('foto')) {
            // 1. Inisialisasi ImageManager (v4)
            $manager = ImageManager::usingDriver(Driver::class);

            // Pastikan folder tujuan tersedia
            if (! Storage::disk('public')->exists('jurnal_foto')) {
                Storage::disk('public')->makeDirectory('jurnal_foto');
            }

            foreach ($request->file('foto') as $file) {
                // 2. Buat nama unik dengan ekstensi .webp
                // Ekstensi ini yang memberitahu Intervention v4 untuk mengonversi ke WebP
                $fileName = Str::random(40).'.webp';
                $destinationPath = storage_path('app/public/jurnal_foto/'.$fileName);

                // 3. Baca, Perkecil (opsional), dan Simpan
                $manager->decode($file)
                    ->scaleDown(width: 1000) // Batasi lebar max 1000px agar ringan
                    ->save($destinationPath, quality: 80); // Simpan sebagai WebP kualitas 80%

                // 4. Masukkan ke array path
                $fotoPaths[] = 'jurnal_foto/'.$fileName;
            }
        }

        // 2. SIMPAN KE DATABASE
        foreach ($request->student_ids as $studentId) {
            TeacherNote::create([
                'school_id' => $schoolId,
                'academic_year_id' => $activeYear->id,
                'classroom_id' => $request->classroom_id,
                'student_id' => $studentId,
                'tanggal' => $request->tanggal,
                'employee_id' => $employeeId,
                'jenis_catatan' => $request->jenis_catatan,
                'catatan' => $request->catatan,
                'is_for_report' => $request->has('is_for_report') ? 1 : 0,
                'foto' => $fotoPaths, // Simpan array path (pastikan model sudah di-cast ke array)
            ]);
        }

        return back()->with('success', 'Jurnal kejadian berhasil disimpan.');
    }

    // 4. MENGEDIT CATATAN
    public function update(Request $request, $id)
    {
        $request->validate([
            'tanggal' => 'required|date',
            'jenis_catatan' => 'required|string',
            'catatan' => 'required|string',
            'foto' => 'nullable|array',
            'foto.*' => 'image|mimes:jpeg,png,jpg,webp|max:10240', // Sama seperti pengaturan limit 10MB
        ], [
            'foto.*.max' => 'Ukuran setiap foto dari HP maksimal 10MB.',
            'foto.*.image' => 'File harus berupa gambar.',
            'foto.*.mimes' => 'Format foto harus jpeg, png, jpg, atau webp.',
        ]);

        $note = TeacherNote::findOrFail($id);
        $isForReport = $request->has('is_for_report') ? 1 : 0;

        // 1. PROSES FOTO LAMA & FOTO BARU
        $fotoPaths = $note->foto ?? []; // Ambil foto lama (jika ada)
        if (! is_array($fotoPaths)) {
            $fotoPaths = [];
        }

        if ($request->hasFile('foto')) {
            $manager = ImageManager::usingDriver(Driver::class);

            if (! Storage::disk('public')->exists('jurnal_foto')) {
                Storage::disk('public')->makeDirectory('jurnal_foto');
            }

            foreach ($request->file('foto') as $file) {
                $fileName = Str::random(40).'.webp';
                $destinationPath = storage_path('app/public/jurnal_foto/'.$fileName);

                $manager->decode($file)
                    ->scaleDown(width: 1000)
                    ->save($destinationPath, quality: 80);

                // Tambahkan path foto baru ke dalam array foto lama
                $fotoPaths[] = 'jurnal_foto/'.$fileName;
            }
        }

        // 2. PROSES UPDATE DATA
        // Jika guru mencentang "Terapkan ke seluruh siswa di kejadian ini"
        if ($request->has('update_all')) {

            // Gunakan get() lalu foreach() agar cast array/JSON pada kolom foto berfungsi dengan benar di Laravel
            $relatedNotes = TeacherNote::where('classroom_id', $note->classroom_id)
                ->where('catatan', $note->getOriginal('catatan'))
                ->where('created_at', $note->created_at)
                ->get();

            foreach ($relatedNotes as $relatedNote) {
                $relatedNote->update([
                    'jenis_catatan' => $request->jenis_catatan,
                    'catatan' => $request->catatan,
                    'is_for_report' => $isForReport,
                    'foto' => $fotoPaths,
                ]);
            }
            $pesan = 'Catatan beserta foto baru berhasil diperbarui untuk semua siswa yang terlibat.';
        } else {
            // Hanya update untuk 1 siswa spesifik
            $note->update([
                'tanggal' => $request->tanggal,
                'jenis_catatan' => $request->jenis_catatan,
                'catatan' => $request->catatan,
                'is_for_report' => $isForReport,
                'foto' => $fotoPaths,
            ]);
            $pesan = 'Catatan beserta foto baru untuk siswa tersebut berhasil diperbarui.';
        }

        return back()->with('success', $pesan);
    }

    // 3. MENGHAPUS CATATAN (INDIVIDU ATAU KELOMPOK)
    public function destroy(Request $request, $id)
    {
        $note = TeacherNote::findOrFail($id);

        if ($request->query('mode') === 'kejadian') {
            // Ambil semua foto dari catatan ini
            // Karena kita simpan array yang sama untuk kelompok, ambil satu contoh saja
            if ($note->foto && is_array($note->foto)) {
                foreach ($note->foto as $path) {
                    Storage::disk('public')->delete($path);
                }
            }

            TeacherNote::where('classroom_id', $note->classroom_id)
                ->where('catatan', $note->catatan)
                ->where('created_at', $note->created_at)
                ->delete();

            $pesan = 'Seluruh riwayat kejadian beserta semua fotonya berhasil dihapus.';
        } else {
            // Jika hapus individu, data foto di storage jangan dihapus karena
            // merujuk ke file yang sama dengan siswa lain dalam kelompok tersebut
            $note->delete();
            $pesan = 'Catatan kejadian untuk siswa tersebut berhasil dihapus.';
        }

        return back()->with('success', $pesan);
    }

    // Method baru untuk menampilkan Rekapitulasi Per Siswa
    public function report(Request $request)
    {
        $user = auth()->user();
        abort_if(! $user->hasAnyRole(['superadmin', 'operator', 'guru', 'kepsek']), 403, 'Akses ditolak.');

        $schoolId = $user->school_id ?? ($user->employee?->school_id ?? null);
        $activeYear = AcademicYear::where('school_id', $schoolId)->where('is_active', true)->first();

        $myClassrooms = collect();
        $students = collect();
        $studentReports = [];
        $selectedClassroom = null;

        if ($activeYear && $schoolId) {
            $classroomQuery = Classroom::where('school_id', $schoolId)
                ->where('academic_year_id', $activeYear->id);

            if ($user->hasRole('guru')) {
                $employeeId = $user->employee?->id ?? 0;
                $classroomQuery->where(function ($query) use ($employeeId) {
                    $query->where('homeroom_teacher_id', $employeeId)
                        ->orWhereHas('subjectTeachers', fn ($teacherQuery) => $teacherQuery->where('employee_id', $employeeId));
                });
            }

            $myClassrooms = $classroomQuery
                ->orderBy('tingkat')
                ->orderBy('nama_kelas')
                ->get();

            if ($request->filled('classroom_id')) {
                $selectedClassroom = $myClassrooms->firstWhere('id', (int) $request->input('classroom_id'));
            }

            if ($selectedClassroom) {
                $students = $selectedClassroom->students()
                    ->orderBy('nama_lengkap')
                    ->get();

                if ($students->isNotEmpty()) {
                    $studentIds = $students->modelKeys();
                    $assessments = Assessment::with(['subject', 'criteria', 'assessmentType'])
                        ->where('school_id', $schoolId)
                        ->where('academic_year_id', $activeYear->id)
                        ->where('classroom_id', $selectedClassroom->id)
                        ->get();

                    $testAssessments = $assessments->where('format', '!=', 'non-tes');
                    $observationAssessments = $assessments->where('format', 'non-tes');

                    $testScores = AssessmentScore::whereIn('assessment_id', $testAssessments->modelKeys())
                        ->whereIn('student_id', $studentIds)
                        ->get()
                        ->keyBy(fn ($score) => $score->assessment_id.':'.$score->student_id);

                    $observationScores = AssessmentCriteriaScore::whereIn('assessment_id', $observationAssessments->modelKeys())
                        ->whereIn('student_id', $studentIds)
                        ->get()
                        ->groupBy('assessment_id')
                        ->map(fn ($scores) => $scores->groupBy('student_id'));

                    $observationNotes = AssessmentNote::whereIn('assessment_id', $observationAssessments->modelKeys())
                        ->whereIn('student_id', $studentIds)
                        ->get()
                        ->keyBy(fn ($note) => $note->assessment_id.':'.$note->student_id);

                    $savedGrades = SubjectFinalGrade::with('subject')
                        ->where('school_id', $schoolId)
                        ->where('academic_year_id', $activeYear->id)
                        ->where('classroom_id', $selectedClassroom->id)
                        ->whereIn('student_id', $studentIds)
                        ->get()
                        ->groupBy('student_id');

                    $teacherNotes = TeacherNote::with('teacher')
                        ->where('school_id', $schoolId)
                        ->where('classroom_id', $selectedClassroom->id)
                        ->where('academic_year_id', $activeYear->id)
                        ->whereIn('student_id', $studentIds)
                        ->orderByDesc('tanggal')
                        ->orderByDesc('id')
                        ->get()
                        ->groupBy('student_id');

                    foreach ($students as $student) {
                        $gradeTotals = [];
                        $studentObservations = [];
                        $studentExams = [];

                        foreach ($assessments as $assessment) {
                            if (! $assessment->subject) {
                                continue;
                            }

                            $subjectId = $assessment->subject_id;
                            $subjectName = $assessment->subject->nama_mapel;

                            if ($assessment->format === 'non-tes') {
                                $scores = $observationScores
                                    ->get($assessment->id, collect())
                                    ->get($student->id, collect())
                                    ->keyBy('assessment_criterion_id');

                                $criterionResults = $assessment->criteria->map(function ($criterion) use ($scores) {
                                    $score = $scores->get($criterion->id);

                                    return [
                                        'descriptor' => $criterion->descriptor,
                                        'score' => $score?->score,
                                    ];
                                });
                                $completedScores = $criterionResults->whereNotNull('score');

                                if ($completedScores->isEmpty()) {
                                    continue;
                                }

                                $average = (float) $completedScores->avg('score');
                                $scale = (int) ($assessment->scale ?: 4);
                                $percentage = ($average / $scale) * 100;
                                $predicate = match (true) {
                                    $percentage >= 85 => 'Sangat Baik',
                                    $percentage >= 70 => 'Baik',
                                    $percentage >= 55 => 'Cukup',
                                    default => 'Perlu Bimbingan',
                                };
                                $note = $observationNotes->get($assessment->id.':'.$student->id);

                                $studentObservations[] = [
                                    'subject' => $subjectName,
                                    'activity' => $assessment->keterangan,
                                    'date' => $assessment->tanggal,
                                    'average' => $average,
                                    'scale' => $scale,
                                    'predicate' => $predicate,
                                    'note' => $note?->catatan,
                                    'criteria' => $criterionResults->values(),
                                ];

                                $gradeScore = ($average / $scale) * 100;
                            } else {
                                $score = $testScores->get($assessment->id.':'.$student->id);

                                $studentExams[] = [
                                    'subject' => $subjectName,
                                    'type' => $assessment->assessmentType?->nama ?? 'Ujian',
                                    'activity' => $assessment->keterangan,
                                    'date' => $assessment->tanggal,
                                    'score' => $score?->score,
                                    'status' => $score
                                        ? 'Selesai'
                                        : ($assessment->tanggal->isAfter(today()) ? 'Belum mulai' : 'Masih dikerjakan'),
                                ];

                                if (! $score) {
                                    continue;
                                }

                                $gradeScore = (float) $score->score;
                            }

                            $gradeTotals[$subjectId] ??= [
                                'subject' => $subjectName,
                                'total' => 0,
                                'count' => 0,
                            ];
                            $gradeTotals[$subjectId]['total'] += $gradeScore;
                            $gradeTotals[$subjectId]['count']++;
                        }

                        $studentGrades = collect();
                        foreach ($gradeTotals as $subjectId => $totals) {
                            $savedGrade = $savedGrades->get($student->id, collect())
                                ->firstWhere('subject_id', $subjectId);

                            $studentGrades->push([
                                'subject_id' => $subjectId,
                                'subject' => $totals['subject'],
                                'score' => (float) ($savedGrade
                                    ? $savedGrade->nilai_asli
                                    : $totals['total'] / $totals['count']),
                            ]);
                        }

                        foreach ($savedGrades->get($student->id, collect()) as $savedGrade) {
                            if ($studentGrades->contains('subject_id', $savedGrade->subject_id)) {
                                continue;
                            }

                            $studentGrades->push([
                                'subject_id' => $savedGrade->subject_id,
                                'subject' => $savedGrade->subject?->nama_mapel ?? 'Mata Pelajaran',
                                'score' => (float) $savedGrade->nilai_asli,
                            ]);
                        }

                        $studentGrades = $studentGrades->sortBy('subject')->values();
                        $studentNotes = $teacherNotes->get($student->id, collect());
                        $studentObservations = collect($studentObservations)
                            ->sortByDesc('date')
                            ->values();

                        $studentReports[$student->id] = [
                            'grades' => $studentGrades,
                            'average' => $studentGrades->isNotEmpty() ? $studentGrades->avg('score') : null,
                            'notes' => $studentNotes,
                            'exam_results' => collect($studentExams)->sortBy('date')->values(),
                            'observations' => $studentObservations,
                        ];
                    }
                }
            }
        }

        return view('teacher_notes.report', compact(
            'activeYear', 'myClassrooms', 'students', 'selectedClassroom', 'studentReports'
        ));
    }
}
