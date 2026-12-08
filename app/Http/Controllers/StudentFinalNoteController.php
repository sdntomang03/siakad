<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Assessment;
use App\Models\AssessmentCriteriaScore;
use App\Models\AssessmentNote;
use App\Models\AssessmentScore;
use App\Models\Attendance;
use App\Models\Classroom;
use App\Models\JurnalPiket;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentFinalNote;
use App\Models\SubjectFinalGrade;
use App\Models\TeacherNote;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StudentFinalNoteController extends Controller
{
    public function generateClass(Request $request, $classroomId)
    {
        [$classroom, $activeYear, $schoolId] = $this->authorizedClassroom($request, $classroomId);

        $students = $classroom->students()->orderBy('nama_lengkap')->get();
        $studentIds = $students->modelKeys();

        $testAssessments = Assessment::where('academic_year_id', $activeYear->id)
            ->where('classroom_id', $classroom->id)
            ->where(function ($query) {
                $query->where('format', '!=', 'non-tes')->orWhereNull('format');
            })
            ->with('subject')
            ->get();

        $allTestScores = AssessmentScore::whereIn('assessment_id', $testAssessments->pluck('id'))
            ->whereIn('student_id', $studentIds)
            ->get();
        $testAssessmentsById = $testAssessments->keyBy('id');
        $averagesByStudent = [];
        $gradeTotalsByStudent = [];

        foreach ($allTestScores as $score) {
            $assessment = $testAssessmentsById->get($score->assessment_id);
            if (! $assessment || ! $assessment->subject) {
                continue;
            }

            $studentId = $score->student_id;
            $subjectId = $assessment->subject_id;
            $gradeTotalsByStudent[$studentId][$subjectId] ??= [
                'subject' => $assessment->subject->nama_mapel,
                'total' => 0,
                'count' => 0,
            ];
            $gradeTotalsByStudent[$studentId][$subjectId]['total'] += $score->score;
            $gradeTotalsByStudent[$studentId][$subjectId]['count']++;
        }

        foreach ($students as $student) {
            $scores = $allTestScores->where('student_id', $student->id);
            $averagesByStudent[$student->id] = $scores->isNotEmpty() ? $scores->avg('score') : 0;
        }

        $sortedAverages = $averagesByStudent;
        arsort($sortedAverages);
        $studentRanks = [];
        $rank = 1;
        $previousAverage = null;
        $position = 1;

        foreach ($sortedAverages as $studentId => $average) {
            if ($previousAverage !== null && $average < $previousAverage) {
                $rank = $position;
            }
            if ($average > 0) {
                $studentRanks[$studentId] = $rank.' dari '.$students->count();
            }
            $previousAverage = $average;
            $position++;
        }

        $savedGrades = SubjectFinalGrade::where('school_id', $schoolId)
            ->where('academic_year_id', $activeYear->id)
            ->where('classroom_id', $classroom->id)
            ->whereIn('student_id', $studentIds)
            ->get()
            ->keyBy(fn ($grade) => $grade->student_id.':'.$grade->subject_id);
        $gradesByStudent = [];

        foreach ($gradeTotalsByStudent as $studentId => $subjects) {
            foreach ($subjects as $subjectId => $totals) {
                $savedGrade = $savedGrades->get($studentId.':'.$subjectId);
                $gradesByStudent[$studentId][] = [
                    'subject' => $totals['subject'],
                    'nilai_akhir' => (int) round($savedGrade
                        ? $savedGrade->nilai_akhir
                        : $totals['total'] / $totals['count']),
                ];
            }
        }

        $nonTesAssessments = Assessment::where('academic_year_id', $activeYear->id)
            ->where('classroom_id', $classroom->id)
            ->where('format', 'non-tes')
            ->with('subject', 'criteria')
            ->get();
        $criterionIds = $nonTesAssessments->pluck('criteria')->flatten()->pluck('id');
        $nonTestScoresByStudent = AssessmentCriteriaScore::whereIn('student_id', $studentIds)
            ->whereIn('assessment_criterion_id', $criterionIds)
            ->get()
            ->groupBy('student_id');
        $nonTestNotesByStudent = AssessmentNote::whereIn('student_id', $studentIds)
            ->whereIn('assessment_id', $nonTesAssessments->pluck('id'))
            ->get()
            ->groupBy('student_id');
        $observationsByStudent = [];

        foreach ($students as $student) {
            $studentScores = $nonTestScoresByStudent->get($student->id, collect());
            $studentNotes = $nonTestNotesByStudent->get($student->id, collect());

            foreach ($nonTesAssessments as $assessment) {
                $scores = $studentScores->whereIn('assessment_criterion_id', $assessment->criteria->pluck('id'));
                if ($scores->isEmpty()) {
                    continue;
                }

                $percentage = ($scores->avg('score') / ($assessment->scale ?? 4)) * 100;
                $predicate = match (true) {
                    $percentage >= 85 => 'Sangat Baik',
                    $percentage >= 70 => 'Baik',
                    $percentage >= 55 => 'Cukup',
                    default => 'Perlu Bimbingan',
                };
                $note = $studentNotes->firstWhere('assessment_id', $assessment->id);

                $observationsByStudent[$student->id][] = [
                    'subject' => $assessment->subject->nama_mapel ?? 'Mata Pelajaran',
                    'activity' => $assessment->keterangan,
                    'predicate' => $predicate,
                    'note' => $note?->catatan,
                ];
            }
        }

        $attendanceByStudent = Attendance::where('classroom_id', $classroom->id)
            ->where('academic_year_id', $activeYear->id)
            ->whereIn('student_id', $studentIds)
            ->get()
            ->groupBy('student_id');

        $teacherNotesByStudent = TeacherNote::where('classroom_id', $classroom->id)
            ->where('academic_year_id', $activeYear->id)
            ->where('is_for_report', true)
            ->whereIn('student_id', $studentIds)
            ->orderByDesc('tanggal')
            ->get()
            ->groupBy('student_id');

        $piketByStudent = JurnalPiket::where('classroom_id', $classroom->id)
            ->where('academic_year_id', $activeYear->id)
            ->whereIn('student_id', $studentIds)
            ->get()
            ->groupBy('student_id');

        $savedNotes = StudentFinalNote::where('classroom_id', $classroom->id)
            ->where('academic_year_id', $activeYear->id)
            ->whereIn('student_id', $studentIds)
            ->get()
            ->keyBy('student_id');

        $studentsData = $students->map(function ($student) use (
            $attendanceByStudent,
            $teacherNotesByStudent,
            $piketByStudent,
            $savedNotes,
            $gradesByStudent,
            $studentRanks,
            $observationsByStudent
        ) {
            $attendance = $attendanceByStudent->get($student->id, collect());
            $teacherNotes = $teacherNotesByStudent->get($student->id, collect())->take(5);
            $piket = $piketByStudent->get($student->id, collect());

            return [
                'id' => $student->id,
                'name' => $student->nama_lengkap ?? $student->nama,
                'peringkat_kelas' => $studentRanks[$student->id] ?? null,
                'nilai_tes' => $gradesByStudent[$student->id] ?? [],
                'observasi' => $observationsByStudent[$student->id] ?? [],
                'attendance' => [
                    'sakit' => $attendance->where('status', 'sakit')->count(),
                    'izin' => $attendance->where('status', 'izin')->count(),
                    'alfa' => $attendance->where('status', 'alfa')->count(),
                ],
                'teacher_notes' => $teacherNotes->map(fn ($note) => [
                    'type' => $note->jenis_catatan,
                    'note' => $note->catatan,
                ])->values(),
                'piket' => [
                    'terlaksana' => $piket->where('status', 'terlaksana')->count(),
                    'tidak_terlaksana' => $piket->where('status', 'tidak_terlaksana')->count(),
                    'notes' => $piket->where('status', 'tidak_terlaksana')
                        ->pluck('catatan')
                        ->filter()
                        ->values(),
                ],
                'catatan_akhir' => $savedNotes->get($student->id)?->catatan_akhir ?? '',
            ];
        });

        return view('catatan_akhir.generate', compact(
            'classroom', 'activeYear', 'studentsData', 'schoolId'
        ));
    }

    public function saveClassGeneratedNotes(Request $request, $classroomId)
    {
        $validated = $request->validate([
            'notes' => 'required|array|min:1',
            'notes.*' => 'required|string|max:2000',
        ]);

        [$classroom, $activeYear, $schoolId] = $this->authorizedClassroom($request, $classroomId);
        $studentIds = $classroom->students()->pluck('students.id')->map(fn ($id) => (int) $id)->all();
        $submittedKeys = array_keys($validated['notes']);
        $hasInvalidKey = collect($submittedKeys)->contains(fn ($id) => ! ctype_digit((string) $id));
        $submittedIds = array_map('intval', $submittedKeys);

        if (
            $hasInvalidKey
            || count(array_unique($submittedIds)) !== count($submittedIds)
            || array_diff($studentIds, $submittedIds)
            || array_diff($submittedIds, $studentIds)
        ) {
            return back()->withErrors([
                'notes' => 'Daftar catatan tidak sesuai dengan siswa pada kelas ini. Muat ulang halaman dan coba lagi.',
            ])->withInput();
        }

        $attendanceByStudent = Attendance::where('classroom_id', $classroom->id)
            ->where('academic_year_id', $activeYear->id)
            ->whereIn('student_id', $studentIds)
            ->get()
            ->groupBy('student_id');

        $piketByStudent = JurnalPiket::where('classroom_id', $classroom->id)
            ->where('academic_year_id', $activeYear->id)
            ->whereIn('student_id', $studentIds)
            ->get()
            ->groupBy('student_id');

        DB::transaction(function () use ($validated, $studentIds, $attendanceByStudent, $piketByStudent, $classroom, $activeYear) {
            foreach ($studentIds as $studentId) {
                $attendance = $attendanceByStudent->get($studentId, collect());
                $piket = $piketByStudent->get($studentId, collect());

                StudentFinalNote::updateOrCreate(
                    [
                        'student_id' => $studentId,
                        'classroom_id' => $classroom->id,
                        'academic_year_id' => $activeYear->id,
                    ],
                    [
                        'employee_id' => auth()->user()->employee->id ?? null,
                        'sakit' => $attendance->where('status', 'sakit')->count(),
                        'izin' => $attendance->where('status', 'izin')->count(),
                        'alpha' => $attendance->where('status', 'alfa')->count(),
                        'piket_terlaksana' => $piket->where('status', 'terlaksana')->count(),
                        'piket_tidak_terlaksana' => $piket->where('status', 'tidak_terlaksana')->count(),
                        'catatan_akhir' => trim($validated['notes'][$studentId]),
                    ]
                );
            }
        });

        return redirect()->route('catatan_akhir.index', [
            'classroom_id' => $classroom->id,
            'school_id' => $schoolId,
        ])->with('success', 'Catatan akhir kelas berhasil disimpan.');
    }

    /**
     * Menampilkan daftar siswa dalam satu kelas untuk diisi catatan akhirnya
     */
    public function index(Request $request)
    {
        $user = auth()->user();
        abort_if(! $user->hasAnyRole(['superadmin', 'operator', 'guru', 'kepsek']), 403, 'Akses ditolak.');

        $selectedSchoolId = $user->hasRole('superadmin') ? $request->query('school_id') : $user->school_id;
        $schools = $user->hasRole('superadmin') ? School::orderBy('nama_sekolah')->get() : collect();

        $activeYear = null;
        $allClassrooms = collect();
        $students = collect();
        $selectedClassroom = null;

        if ($selectedSchoolId) {
            $activeYear = AcademicYear::where('school_id', $selectedSchoolId)
                ->where('is_active', true)
                ->first();

            if ($activeYear) {
                $classroomQuery = Classroom::where('school_id', $selectedSchoolId)
                    ->where('academic_year_id', $activeYear->id);

                if ($user->hasRole('guru')) {
                    $employeeId = $user->employee->id ?? 0;
                    $classroomQuery->where('homeroom_teacher_id', $employeeId);
                }

                $allClassrooms = $classroomQuery->get();

                if ($request->classroom_id) {
                    $selectedClassroom = Classroom::with(['students' => function ($q) {
                        $q->orderBy('nama_lengkap', 'asc');
                    }])->find($request->classroom_id);

                    if ($selectedClassroom && $allClassrooms->contains('id', $selectedClassroom->id)) {
                        $students = $selectedClassroom->students;
                    }
                }
            }
        }

        return view('catatan_akhir.index', compact(
            'schools', 'selectedSchoolId', 'activeYear', 'allClassrooms', 'selectedClassroom', 'students'
        ));
    }

    /**
     * Menampilkan form pengisian catatan akhir per siswa dengan data REAL
     */
    public function edit($student_id, $classroom_id)
    {
        $user = auth()->user();
        $schoolId = $user->school_id ?? ($user->employee->school_id ?? 0);

        // 1. Ambil Tahun Ajaran Aktif secara Dinamis
        $activeYear = AcademicYear::where('school_id', $schoolId)
            ->where('is_active', true)
            ->first();

        if (! $activeYear) {
            return back()->with('error', 'Tahun ajaran aktif belum diatur oleh Admin!');
        }

        $active_academic_year_id = $activeYear->id;

        $student = Student::findOrFail($student_id);
        $classroom = Classroom::findOrFail($classroom_id);

        // 2. Tarik Rekap Catatan Guru (Hanya filter Siswa & Tahun Ajaran)
        $teacherNotes = TeacherNote::where('student_id', $student_id)
            ->where('academic_year_id', $active_academic_year_id)
            ->orderBy('tanggal', 'desc')
            ->get();

        // 3. Tarik Rekap Jurnal Piket
        $jurnalPiket = JurnalPiket::where('student_id', $student_id)
            ->where('academic_year_id', $active_academic_year_id)
            ->get();

        $piketTerlaksana = $jurnalPiket->where('status', 'terlaksana')->count();
        $piketTidak = $jurnalPiket->where('status', 'tidak_terlaksana')->count();
        $catatanPiket = $jurnalPiket->where('status', 'tidak_terlaksana')
            ->whereNotNull('catatan')
            ->where('catatan', '!=', '');

        // 4. Tarik Rekap Absensi
        $absensi = Attendance::where('student_id', $student_id)
            ->where('academic_year_id', $active_academic_year_id)
            ->get();

        $sakit = $absensi->where('status', 'sakit')->count();
        $izin = $absensi->where('status', 'izin')->count();
        $alpha = $absensi->where('status', 'alfa')->count();

        // 5. Tarik Rekap Nilai TES (Rata-rata per Mapel)
        $tesAssessments = Assessment::where('academic_year_id', $active_academic_year_id)
            ->where('classroom_id', $classroom_id)
            ->where(function ($q) {
                $q->where('format', '!=', 'non-tes')->orWhereNull('format');
            })->with('subject')->get();

        // --- MENGHITUNG PERINGKAT KELAS ---
        $allStudentsInClass = Student::whereHas('classrooms', function ($q) use ($classroom_id) {
            $q->where('classrooms.id', $classroom_id);
        })->get();
        $totalStudents = $allStudentsInClass->count();

        $allTestScores = AssessmentScore::whereIn('assessment_id', $tesAssessments->pluck('id'))->get();
        $studentAverages = [];

        foreach ($allStudentsInClass as $s) {
            $scores = $allTestScores->where('student_id', $s->id);
            $studentAverages[$s->id] = $scores->count() > 0 ? $scores->avg('score') : 0;
        }

        arsort($studentAverages); // Urutkan dari rata-rata tertinggi

        $rank = 1;
        $studentRank = '-';
        $prevAvg = null;
        $actualPosition = 1;

        foreach ($studentAverages as $id => $avg) {
            if ($prevAvg !== null && $avg < $prevAvg) {
                $rank = $actualPosition;
            }
            if ($id == $student_id) {
                $studentRank = $avg > 0 ? $rank : '-';
                break;
            }
            $prevAvg = $avg;
            $actualPosition++;
        }
        // --- SELESAI HITUNG PERINGKAT ---

        // Olah data nilai khusus siswa ini untuk ditampilkan
        $testScores = $allTestScores->where('student_id', $student_id);
        $rekapNilaiTesMap = [];
        foreach ($testScores as $score) {
            $ass = $tesAssessments->where('id', $score->assessment_id)->first();
            if ($ass && $ass->subject) {
                $subjectId = $ass->subject_id;
                if (! isset($rekapNilaiTesMap[$subjectId])) {
                    $rekapNilaiTesMap[$subjectId] = [
                        'nama_mapel' => $ass->subject->nama_mapel,
                        'total' => 0,
                        'count' => 0,
                    ];
                }
                $rekapNilaiTesMap[$subjectId]['total'] += $score->score;
                $rekapNilaiTesMap[$subjectId]['count']++;
            }
        }

        $savedFinalGrades = SubjectFinalGrade::where('school_id', $schoolId)
            ->where('academic_year_id', $active_academic_year_id)
            ->where('classroom_id', $classroom_id)
            ->where('student_id', $student_id)
            ->whereIn('subject_id', array_keys($rekapNilaiTesMap))
            ->get()
            ->keyBy('subject_id');

        $rekapNilai = collect();
        foreach ($rekapNilaiTesMap as $subjectId => $data) {
            $savedGrade = $savedFinalGrades->get($subjectId);
            $rekapNilai->push((object) [
                'nama_mapel' => $data['nama_mapel'],
                'nilai_akhir' => $savedGrade
                    ? (int) round($savedGrade->nilai_akhir)
                    : (int) round($data['total'] / $data['count']),
            ]);
        }

        // 6. Tarik Rekap Penilaian NON-TES / OBSERVASI (Predikat & Catatan)
        $nonTesAssessments = Assessment::where('academic_year_id', $active_academic_year_id)
            ->where('classroom_id', $classroom_id)
            ->where('format', 'non-tes')
            ->with('subject', 'criteria')->get();

        $nonTestScores = AssessmentCriteriaScore::where('student_id', $student_id)
            ->whereIn('assessment_criterion_id', $nonTesAssessments->pluck('criteria')->flatten()->pluck('id'))
            ->get();

        $nonTestNotes = AssessmentNote::where('student_id', $student_id)
            ->whereIn('assessment_id', $nonTesAssessments->pluck('id'))
            ->get();

        $rekapObservasi = collect();
        foreach ($nonTesAssessments as $ass) {
            $mapel = $ass->subject->nama_mapel ?? 'Mata Pelajaran';
            $keterangan = $ass->keterangan;
            $note = $nonTestNotes->where('assessment_id', $ass->id)->first();

            $criteriaIds = $ass->criteria->pluck('id');
            $scores = $nonTestScores->whereIn('assessment_criterion_id', $criteriaIds);

            if ($scores->count() > 0) {
                $avg = $scores->sum('score') / $scores->count();
                $scale = $ass->scale ?? 4;
                $persentase = ($avg / $scale) * 100;

                $predikat = 'Perlu Bimbingan';
                if ($persentase >= 85) {
                    $predikat = 'Sangat Baik';
                } elseif ($persentase >= 70) {
                    $predikat = 'Baik';
                } elseif ($persentase >= 55) {
                    $predikat = 'Cukup';
                }

                $rekapObservasi->push((object) [
                    'nama_mapel' => $mapel,
                    'kegiatan' => $keterangan,
                    'predikat' => $predikat,
                    'catatan' => $note ? $note->catatan : '-',
                ]);
            }
        }

        // 7. Cek Riwayat Final Note Sebelumnya
        $finalNote = StudentFinalNote::where('student_id', $student_id)
            ->where('classroom_id', $classroom_id)
            ->where('academic_year_id', $active_academic_year_id)
            ->first();

        return view('catatan_akhir.edit', compact(
            'student', 'classroom', 'teacherNotes',
            'piketTerlaksana', 'piketTidak', 'catatanPiket',
            'sakit', 'izin', 'alpha', 'finalNote', 'active_academic_year_id',
            'rekapNilai', 'rekapObservasi', 'studentRank', 'totalStudents'
        ));
    }

    /**
     * Memproses penyimpanan catatan akhir
     */
    public function update(Request $request, $student_id, $classroom_id)
    {
        $request->validate([
            'academic_year_id' => 'required',
            'catatan_akhir' => 'required|string',
            'sakit' => 'required|integer|min:0',
            'izin' => 'required|integer|min:0',
            'alpha' => 'required|integer|min:0',
        ]);

        $employee_id = auth()->user()->employee->id ?? null;

        StudentFinalNote::updateOrCreate(
            [
                'student_id' => $student_id,
                'classroom_id' => $classroom_id,
                'academic_year_id' => $request->academic_year_id,
            ],
            [
                'employee_id' => $employee_id,
                'sakit' => $request->sakit,
                'izin' => $request->izin,
                'alpha' => $request->alpha,
                'piket_terlaksana' => $request->piket_terlaksana,
                'piket_tidak_terlaksana' => $request->piket_tidak_terlaksana,
                'ringkasan_catatan_guru' => $request->ringkasan_catatan_guru,
                'catatan_akhir' => $request->catatan_akhir,
            ]
        );

        return back()->with('success', 'Catatan Akhir Siswa berhasil disimpan!');
    }

    private function authorizedClassroom(Request $request, $classroomId): array
    {
        $user = $request->user();
        abort_if(! $user->hasAnyRole(['superadmin', 'operator', 'guru', 'kepsek']), 403, 'Akses ditolak.');

        $schoolId = $user->hasRole('superadmin')
            ? $request->query('school_id')
            : ($user->school_id ?? ($user->employee->school_id ?? null));

        abort_if(! $schoolId, 404);

        $activeYear = AcademicYear::where('school_id', $schoolId)
            ->where('is_active', true)
            ->first();

        abort_if(! $activeYear, 404);

        $classroomQuery = Classroom::where('school_id', $schoolId)
            ->where('academic_year_id', $activeYear->id);

        if ($user->hasRole('guru')) {
            $classroomQuery->where('homeroom_teacher_id', $user->employee->id ?? 0);
        }

        $classroom = $classroomQuery->with('students')->findOrFail($classroomId);

        return [$classroom, $activeYear, $schoolId];
    }
}
