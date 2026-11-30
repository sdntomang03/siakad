<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Assessment;
use App\Models\AssessmentCriteriaScore;
use App\Models\Classroom;
use App\Models\School;
use App\Models\User;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $roleName = str_replace('_', ' ', $user->roles->first()->name ?? 'Pengguna');

        // 1. Ambil Tahun Ajaran Aktif
        // Sesuaikan query ini jika nama kolom penanda aktif di tabel Anda berbeda
        // (misal menggunakan 'is_active' => 1, atau 'status' => 'aktif')
        // Menggunakan 'is_active' = true sesuai dengan struktur migration Anda
        // Saya juga menambahkan pencarian berdasarkan school_id agar sesuai dengan sekolah user yang login
        $activeYear = AcademicYear::where('is_active', true)
            ->where('school_id', $user->school_id)
            ->first() ?? AcademicYear::where('school_id', $user->school_id)->latest()->first();
        $activeYearId = $activeYear->id ?? 0;

        $data = [
            'user' => $user,
            'roleName' => $roleName,
            'activeYear' => $activeYear,
            'canExportExtracurricularReport' => $user->hasAnyRole(['guru', 'operator']) && $user->school_id,
        ];

        // 2. Filter data berdasarkan Role pengguna
        if ($user->hasRole('superadmin')) {
            $data['totalSchools'] = School::count();
            $data['totalUsers'] = User::count();
        } elseif ($user->hasRole('guru')) {
            $employeeId = $user->employee->id ?? 0;

            // Cari kelas WALI KELAS yang sesuai dengan sekolah dan tahun ajaran aktif
            $data['myClass'] = Classroom::where('school_id', $user->school_id)
                ->where('academic_year_id', $activeYearId)
                ->where('homeroom_teacher_id', $employeeId)
                ->first();

            // OPSIONAL: Jika Anda ingin mengambil data guru mengajar mapel di kelas mana saja
            // $data['taughtClasses'] = \App\Models\ClassroomSubject::with('classroom')
            //    ->where('employee_id', $employeeId)
            //    ->whereHas('classroom', function($q) use ($user, $activeYearId) {
            //        $q->where('school_id', $user->school_id)->where('academic_year_id', $activeYearId);
            //    })->get();
        } elseif ($user->hasRole('siswa')) {
            $studentId = $user->student->id ?? 0;

            // Cari KELAS SISWA SAAT INI berdasarkan sekolah dan tahun ajaran aktif
            $data['myClassroom'] = Classroom::where('school_id', $user->school_id)
                ->where('academic_year_id', $activeYearId)
                ->whereHas('students', function ($query) use ($studentId) {
                    $query->where('students.id', $studentId); // Menggunakan relasi Many-to-Many
                })->first();

            $data['visibleAssessments'] = collect();

            if ($data['myClassroom'] && $studentId) {
                $visibleAssessments = Assessment::where('school_id', $user->school_id)
                    ->where('academic_year_id', $activeYearId)
                    ->where('classroom_id', $data['myClassroom']->id)
                    ->where('is_visible_to_students', true)
                    ->with([
                        'subject:id,nama_mapel',
                        'assessmentType:id,nama',
                        'scores' => fn ($query) => $query->where('student_id', $studentId),
                    ])
                    ->orderByDesc('tanggal')
                    ->get();

                $nonTestAssessmentIds = $visibleAssessments
                    ->where('format', 'non-tes')
                    ->pluck('id');
                $nonTestScores = AssessmentCriteriaScore::where('student_id', $studentId)
                    ->whereIn('assessment_id', $nonTestAssessmentIds)
                    ->get()
                    ->groupBy('assessment_id');

                $data['visibleAssessments'] = $visibleAssessments->map(function ($assessment) use ($nonTestScores) {
                    if ($assessment->format === 'non-tes') {
                        $scores = $nonTestScores->get($assessment->id, collect());
                        $average = $scores->isNotEmpty()
                            ? $scores->avg('score') / max($assessment->scale ?? 4, 1) * 100
                            : null;

                        $result = match (true) {
                            $average === null => 'Belum dinilai',
                            $average >= 85 => 'Sangat Baik',
                            $average >= 70 => 'Baik',
                            $average >= 55 => 'Cukup',
                            default => 'Perlu Bimbingan',
                        };
                    } else {
                        $result = $assessment->scores->first()->score ?? 'Belum dinilai';
                    }

                    return [
                        'assessment' => $assessment,
                        'result' => $result,
                    ];
                });
            }
        }

        return view('dashboard', $data);
    }
}
