<?php

use App\Http\Controllers\Api\AssessmentController;
use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\AssessmentTypeController;
use App\Http\Controllers\Api\BookLoanController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\TeacherNoteController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\KelulusanController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Route Publik (Tanpa Token)
Route::post('/login', [AuthController::class, 'login']);
Route::post('/kelulusan/cek', [KelulusanController::class, 'cekKelulusan']);
// Route Terlindungi (Wajib pakai Token dari Mobile App)
Route::middleware('auth:sanctum')->group(function () {

    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/dashboard', [DashboardController::class, 'index']);
    Route::get('/book-loans/options', [BookLoanController::class, 'options'])->name('api.book-loans.options');
    Route::get('/book-loans', [BookLoanController::class, 'index'])->name('api.book-loans.index');
    Route::post('/book-loans', [BookLoanController::class, 'store'])->name('api.book-loans.store');
    Route::patch('/book-loans/{bookLoan}/return', [BookLoanController::class, 'markReturned'])->name('api.book-loans.return');

    // Contoh endpoint untuk mengambil Profil Siswa di HP
    Route::get('/profil', function (Request $request) {
        $user = $request->user();

        // Memanfaatkan Helper dari model Student yang kita buat sebelumnya
        $kelasAktif = $user->student ? $user->student->kelasAktif() : null;

        return response()->json([
            'status' => 'success',
            'data' => [
                'nama' => $user->name,
                'sekolah' => $user->school->nama_sekolah,
                'role' => $user->getRoleNames()->first(),
                'kelas_saat_ini' => $kelasAktif ? $kelasAktif->nama_kelas : 'Belum ada kelas',
            ],
        ]);
    });
    Route::get('/users', [UserController::class, 'index']);
    // 1. Ambil Data Rekap Absensi (Index)
    Route::get('/attendances', [AttendanceController::class, 'index']);

    // 2. Ambil Form/Daftar Siswa untuk Absen Harian (Show)
    Route::get('/attendances/classroom/{classroom}', [AttendanceController::class, 'show']);

    // 3. Simpan Data Absensi Massal (Store)
    Route::post('/attendances/classroom/{classroom}', [AttendanceController::class, 'store']);

    // 4. Laporan Absensi Per Siswa Khusus (Report)
    Route::get('/attendances/student/{studentId}', [AttendanceController::class, 'studentReport']);

    // Mengambil daftar riwayat ujian
    Route::get('/assessments', [AssessmentController::class, 'index']);

    // Mengambil data untuk dropdown (Kelas & Mapel) saat membuat ujian baru
    Route::get('/assessments/create', [AssessmentController::class, 'create']);

    // Menyimpan wadah ujian baru
    Route::post('/assessments', [AssessmentController::class, 'store']);

    // Menghapus ujian
    Route::delete('/assessments/{assessment}', [AssessmentController::class, 'destroy']);

    // Menampilkan daftar siswa untuk input nilai maraton
    Route::get('/assessments/{assessment}/input', [AssessmentController::class, 'input']);

    // Menyimpan massal nilai siswa
    Route::post('/assessments/{assessment}/scores', [AssessmentController::class, 'updateScores']);

    // Mengambil matriks/rekapitulasi nilai
    Route::get('/assessments/recap', [AssessmentController::class, 'recap']);

    Route::get('/assessment-types', [AssessmentTypeController::class, 'index'])->name('api.assessment-types.index');
    Route::post('/assessment-types', [AssessmentTypeController::class, 'store'])->name('api.assessment-types.store');
    Route::get('/assessment-types/{assessmentType}', [AssessmentTypeController::class, 'show'])->name('api.assessment-types.show');
    Route::put('/assessment-types/{assessmentType}', [AssessmentTypeController::class, 'update'])->name('api.assessment-types.update');
    Route::patch('/assessment-types/{assessmentType}', [AssessmentTypeController::class, 'update'])->name('api.assessment-types.patch');
    Route::delete('/assessment-types/{assessmentType}', [AssessmentTypeController::class, 'destroy'])->name('api.assessment-types.destroy');

    // Mengambil data kelas, daftar siswa, dan riwayat catatan terbaru
    Route::get('/teacher-notes', [TeacherNoteController::class, 'index']);

    // Menyimpan catatan baru (mendukung Multipart/Form-Data untuk Foto)
    Route::post('/teacher-notes', [TeacherNoteController::class, 'store']);

    // Menghapus catatan (Gunakan parameter ?mode=kejadian untuk hapus massal)
    Route::delete('/teacher-notes/{id}', [TeacherNoteController::class, 'destroy']);

    // Mengambil rekapitulasi catatan seluruh siswa di satu kelas
    Route::get('/teacher-notes/report', [TeacherNoteController::class, 'report']);
});
