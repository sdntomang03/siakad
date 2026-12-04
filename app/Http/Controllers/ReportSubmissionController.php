<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear; // Pastikan model ini di-import
use App\Models\Classroom;
use App\Models\ReportSubmission;
use App\Models\Student;
use Illuminate\Http\Request;

class ReportSubmissionController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    // Fungsi untuk mengubah status massal dari tabel riwayat bawah
    public function bulkUpdateHistory(Request $request)
    {
        $request->validate([
            'submission_ids' => 'required|array',
            'submission_ids.*' => 'integer|exists:report_submissions,id',
            'posisi' => 'required|in:Di Sekolah,Dibawa Siswa',
        ]);

        $user = auth()->user();
        $schoolId = $user->school_id ?? optional($user->employee)->school_id;

        $submissions = ReportSubmission::whereIn('id', $request->submission_ids)
            ->when(! $user->hasRole('superadmin'), function ($query) use ($schoolId) {
                return $query->where('school_id', $schoolId);
            })->get();

        foreach ($submissions as $submission) {
            $submission->posisi = $request->posisi;
            if ($request->posisi === 'Dibawa Siswa') {
                $submission->waktu_dibagikan = now();
            } else {
                $submission->waktu_dikembalikan = now();
            }
            $submission->save();
        }

        return back()->with('success', 'Status rapor terpilih berhasil diperbarui.');
    }

    // Fungsi untuk menghapus massal dari tabel riwayat bawah
    public function bulkDestroyHistory(Request $request)
    {
        $request->validate([
            'submission_ids' => 'required|array',
            'submission_ids.*' => 'integer|exists:report_submissions,id',
        ]);

        $user = auth()->user();
        $schoolId = $user->school_id ?? optional($user->employee)->school_id;

        ReportSubmission::whereIn('id', $request->submission_ids)
            ->when(! $user->hasRole('superadmin'), function ($query) use ($schoolId) {
                return $query->where('school_id', $schoolId);
            })->delete();

        return back()->with('success', 'Riwayat rapor terpilih berhasil dihapus permanen.');
    }

    public function index(Request $request)
    {
        $user = auth()->user();
        $schoolId = $user->school_id ?? optional($user->employee)->school_id;

        // 1. Ambil ID Tahun Ajaran aktif
        $activeYear = AcademicYear::where('school_id', $schoolId)
            ->where('is_active', true)
            ->first();
        $academicYearId = $activeYear ? $activeYear->id : null;

        // 2. Ambil daftar rombel HANYA PADA TAHUN AJARAN AKTIF (Pindahkan ke atas)
        if ($user->hasRole('superadmin')) {
            $myClassrooms = Classroom::with('academicYear')
                ->where('academic_year_id', $academicYearId)
                ->orderBy('tingkat')
                ->orderBy('nama_kelas')
                ->get();
        } else {
            $employeeId = optional($user->employee)->id;
            $myClassrooms = collect();
            if ($schoolId && $employeeId) {
                $myClassrooms = Classroom::with('academicYear')
                    ->where('school_id', $schoolId)
                    ->where('academic_year_id', $academicYearId)
                    ->where('homeroom_teacher_id', $employeeId)
                    ->orderBy('tingkat')->orderBy('nama_kelas')
                    ->get();
            }
        }

        // Ambil array ID kelas yang diampu
        $classIds = $myClassrooms->pluck('id')->all();
        $selectedClassroomId = (int) $request->input('classroom_id');
        if (! $selectedClassroomId || ! in_array($selectedClassroomId, $classIds, true)) {
            $selectedClassroomId = $myClassrooms->first()?->id;
        }
        $selectedClassroom = $myClassrooms->firstWhere('id', $selectedClassroomId);

        // 3. Memuat relasi academicYear ke dalam query list riwayat
        $query = ReportSubmission::with('student', 'classroom', 'academicYear');

        if (! $user->hasRole('superadmin')) {
            if ($schoolId) {
                // Filter riwayat khusus untuk kelas yang diampu guru ini saja
                $query->where('school_id', $schoolId)
                    ->whereIn('classroom_id', $classIds);
            } else {
                $query->whereRaw('1 = 0');
            }
        } else {
            // Filter tambahan untuk superadmin agar riwayat bawah hanya dari tahun ajaran aktif
            $query->where('academic_year_id', $academicYearId);
        }

        if ($selectedClassroomId) {
            $query->where('classroom_id', $selectedClassroomId);
        } else {
            $query->whereRaw('1 = 0');
        }

        $submissions = $query->orderBy('updated_at', 'desc')->paginate(20);
        $submissions->appends($request->only('classroom_id'));

        $studentStatuses = collect();
        if ($selectedClassroomId) {
            $studentStatuses = Student::whereHas('classrooms', fn ($q) => $q->where('classrooms.id', $selectedClassroomId))
                ->distinct()
                ->orderByRaw('LOWER(nama_lengkap) ASC')
                ->paginate(20)
                ->withQueryString();

            $submissionsByStudent = ReportSubmission::where('classroom_id', $selectedClassroomId)
                ->where('academic_year_id', $academicYearId)
                ->whereIn('student_id', $studentStatuses->getCollection()->pluck('id'))
                ->get()
                ->keyBy('student_id');
        } else {
            $submissionsByStudent = collect();
        }

        // 4. Ambil daftar siswa untuk keperluan form di panel atas
        if ($user->hasRole('superadmin')) {
            $students = Student::orderByRaw('LOWER(nama_lengkap) ASC')->get();
        } else {
            $students = $classIds ? Student::whereHas('classrooms', fn ($q) => $q->whereIn('classrooms.id', $classIds))
                ->with('classrooms')
                ->distinct()
                ->orderByRaw('LOWER(nama_lengkap) ASC')
                ->get() : collect();
        }

        return view('report_submissions.index', [
            'submissions' => $submissions,
            'students' => $students,
            'classrooms' => $myClassrooms,
            'selectedClassroom' => $selectedClassroom,
            'studentStatuses' => $studentStatuses,
            'submissionsByStudent' => $submissionsByStudent,
        ]);
    }

    public function bulkUpdate(Request $request)
    {
        $request->validate([
            'student_ids' => 'required|array',
            'student_ids.*' => 'integer|exists:students,id',
            'posisi' => 'required|in:Di Sekolah,Dibawa Siswa',
            'classroom_id' => 'required|integer|exists:classrooms,id',
        ]);

        $user = auth()->user();
        $schoolId = $user->school_id ?? optional($user->employee)->school_id;
        $posisi = $request->input('posisi');

        // Mengambil entitas rombel untuk mendapatkan id tahun ajaran yang melekat
        $classroom = Classroom::find($request->classroom_id);
        $academicYearId = $classroom ? $classroom->academic_year_id : null;

        foreach ($request->student_ids as $studentId) {
            $data = [
                'student_id' => $studentId,
                'school_id' => $schoolId,
                'classroom_id' => $request->classroom_id,
                'academic_year_id' => $academicYearId, // Menyimpan id referensi tahun ajaran
                'posisi' => $posisi,
            ];

            if ($posisi === 'Dibawa Siswa') {
                $data['waktu_dibagikan'] = now();
            } else {
                $data['waktu_dikembalikan'] = now();
            }

            ReportSubmission::updateOrCreate(
                [
                    'student_id' => $studentId,
                    'academic_year_id' => $academicYearId, // Mengunci keunikan berdasarkan ID tahun ajaran
                    'school_id' => $schoolId,
                ],
                $data
            );
        }

        $pesan = $posisi === 'Dibawa Siswa' ? 'Rapor ditandai sedang dibawa siswa.' : 'Rapor ditandai telah kembali di sekolah.';

        return back()->with('success', $pesan);
    }

    public function toggleStatus(ReportSubmission $reportSubmission)
    {
        $this->ensureSchoolAccess($reportSubmission);

        if ($reportSubmission->posisi === 'Di Sekolah') {
            $reportSubmission->posisi = 'Dibawa Siswa';
            $reportSubmission->waktu_dibagikan = now();
        } else {
            $reportSubmission->posisi = 'Di Sekolah';
            $reportSubmission->waktu_dikembalikan = now();
        }

        $reportSubmission->save();

        return back()->with('success', 'Status posisi rapor berhasil diperbarui.');
    }

    public function destroy(ReportSubmission $reportSubmission)
    {
        $this->ensureSchoolAccess($reportSubmission);
        $reportSubmission->delete();

        return back()->with('success', 'Catatan rapor dihapus.');
    }

    private function ensureSchoolAccess(ReportSubmission $reportSubmission)
    {
        $user = auth()->user();
        $schoolId = $user->school_id ?? optional($user->employee)->school_id;
        if (! $user->hasRole('superadmin') && $reportSubmission->school_id !== $schoolId) {
            abort(403);
        }
    }
}
