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

class StudentFinalNoteController extends Controller
{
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
}
