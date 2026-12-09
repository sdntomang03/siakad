<?php

use App\Models\AcademicYear;
use App\Models\Assessment;
use App\Models\AssessmentCriteriaScore;
use App\Models\AssessmentCriterion;
use App\Models\AssessmentNote;
use App\Models\AssessmentScore;
use App\Models\AssessmentType;
use App\Models\Classroom;
use App\Models\ClassroomSubject;
use App\Models\Employee;
use App\Models\School;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SubjectFinalGrade;
use App\Models\TeacherNote;
use App\Models\User;
use Spatie\Permission\Models\Role;

function createTeacherSemesterReportContext(): array
{
    $school = School::create(['nama_sekolah' => 'Sekolah Laporan']);
    $teacher = User::factory()->create(['school_id' => $school->id]);
    $teacher->assignRole(Role::firstOrCreate(['name' => 'guru', 'guard_name' => 'web']));

    $employee = Employee::create([
        'school_id' => $school->id,
        'user_id' => $teacher->id,
        'kategori_pegawai' => 'guru',
        'nama_lengkap' => 'Guru Pengampu',
        'jenis_kelamin' => 'P',
    ]);

    $homeroomTeacher = Employee::create([
        'school_id' => $school->id,
        'kategori_pegawai' => 'guru',
        'nama_lengkap' => 'Wali Kelas',
        'jenis_kelamin' => 'L',
    ]);

    $activeYear = AcademicYear::create([
        'school_id' => $school->id,
        'tahun_ajaran' => '2026/2027',
        'semester' => 'Ganjil',
        'is_active' => true,
    ]);
    $previousYear = AcademicYear::create([
        'school_id' => $school->id,
        'tahun_ajaran' => '2025/2026',
        'semester' => 'Genap',
        'is_active' => false,
    ]);

    $classroom = Classroom::create([
        'school_id' => $school->id,
        'academic_year_id' => $activeYear->id,
        'homeroom_teacher_id' => $homeroomTeacher->id,
        'tingkat' => '5',
        'nama_kelas' => 'A',
        'kapasitas' => 30,
    ]);
    $otherClassroom = Classroom::create([
        'school_id' => $school->id,
        'academic_year_id' => $activeYear->id,
        'homeroom_teacher_id' => $homeroomTeacher->id,
        'tingkat' => '6',
        'nama_kelas' => 'B',
        'kapasitas' => 30,
    ]);
    $subject = Subject::create([
        'school_id' => $school->id,
        'tingkat' => 5,
        'nama_mapel' => 'Matematika',
        'kkm' => 75,
        'pengampu' => 'guru_kelas',
    ]);
    ClassroomSubject::create([
        'classroom_id' => $classroom->id,
        'subject_id' => $subject->id,
        'employee_id' => $employee->id,
    ]);
    $student = Student::create([
        'school_id' => $school->id,
        'nama_lengkap' => 'Ayu Siswa',
        'jenis_kelamin' => 'P',
    ]);
    $classroom->students()->attach($student->id);

    $assessmentType = AssessmentType::create([
        'school_id' => $school->id,
        'nama' => 'Sumatif Harian',
        'singkatan' => 'SH',
    ]);

    return compact(
        'school', 'teacher', 'employee', 'activeYear', 'previousYear',
        'classroom', 'otherClassroom', 'subject', 'student', 'assessmentType'
    );
}

test('a teacher sees a semester report with averages, every teacher note, and observation results', function () {
    $context = createTeacherSemesterReportContext();

    $testAssessment = Assessment::create([
        'school_id' => $context['school']->id,
        'academic_year_id' => $context['activeYear']->id,
        'classroom_id' => $context['classroom']->id,
        'subject_id' => $context['subject']->id,
        'employee_id' => $context['employee']->id,
        'assessment_type_id' => $context['assessmentType']->id,
        'keterangan' => 'Penilaian bab pertama',
        'tanggal' => now()->subDay()->toDateString(),
        'format' => 'tes',
    ]);
    AssessmentScore::create([
        'assessment_id' => $testAssessment->id,
        'student_id' => $context['student']->id,
        'score' => 80,
    ]);
    Assessment::create([
        'school_id' => $context['school']->id,
        'academic_year_id' => $context['activeYear']->id,
        'classroom_id' => $context['classroom']->id,
        'subject_id' => $context['subject']->id,
        'employee_id' => $context['employee']->id,
        'assessment_type_id' => $context['assessmentType']->id,
        'keterangan' => 'Penilaian terjadwal',
        'tanggal' => now()->addDay()->toDateString(),
        'format' => 'tes',
    ]);
    Assessment::create([
        'school_id' => $context['school']->id,
        'academic_year_id' => $context['activeYear']->id,
        'classroom_id' => $context['classroom']->id,
        'subject_id' => $context['subject']->id,
        'employee_id' => $context['employee']->id,
        'assessment_type_id' => $context['assessmentType']->id,
        'keterangan' => 'Penilaian belum lengkap',
        'tanggal' => now()->subDay()->toDateString(),
        'format' => 'tes',
    ]);

    $observation = Assessment::create([
        'school_id' => $context['school']->id,
        'academic_year_id' => $context['activeYear']->id,
        'classroom_id' => $context['classroom']->id,
        'subject_id' => $context['subject']->id,
        'employee_id' => $context['employee']->id,
        'assessment_type_id' => $context['assessmentType']->id,
        'keterangan' => 'Kerja kelompok',
        'tanggal' => '2026-10-10',
        'format' => 'non-tes',
        'scale' => 4,
    ]);
    $criterion = AssessmentCriterion::create([
        'assessment_id' => $observation->id,
        'descriptor' => 'Bekerja sama dengan teman',
    ]);
    AssessmentCriteriaScore::create([
        'assessment_id' => $observation->id,
        'assessment_criterion_id' => $criterion->id,
        'student_id' => $context['student']->id,
        'score' => 3,
    ]);
    AssessmentNote::create([
        'assessment_id' => $observation->id,
        'student_id' => $context['student']->id,
        'catatan' => 'Mendengarkan pendapat anggota kelompok.',
    ]);

    TeacherNote::create([
        'school_id' => $context['school']->id,
        'academic_year_id' => $context['activeYear']->id,
        'classroom_id' => $context['classroom']->id,
        'student_id' => $context['student']->id,
        'employee_id' => $context['employee']->id,
        'tanggal' => '2026-09-15',
        'jenis_catatan' => 'Perkembangan',
        'catatan' => 'Catatan kelas yang tidak ditandai untuk rapor.',
        'is_for_report' => false,
    ]);
    TeacherNote::create([
        'school_id' => $context['school']->id,
        'academic_year_id' => $context['previousYear']->id,
        'classroom_id' => $context['classroom']->id,
        'student_id' => $context['student']->id,
        'employee_id' => $context['employee']->id,
        'tanggal' => '2026-06-15',
        'jenis_catatan' => 'Riwayat',
        'catatan' => 'Catatan semester sebelumnya.',
    ]);

    $this->actingAs($context['teacher'])
        ->get(route('teacher-notes.report', ['classroom_id' => $context['classroom']->id]))
        ->assertOk()
        ->assertSee('Laporan Akhir Semester')
        ->assertSee('Ayu Siswa')
        ->assertSee('Matematika')
        ->assertSee('77,50')
        ->assertSee('REKAPITULASI HASIL UJIAN')
        ->assertSee('Belum mulai')
        ->assertSee('Selesai')
        ->assertSee('Masih dikerjakan')
        ->assertSee('Catatan kelas yang tidak ditandai untuk rapor.')
        ->assertSee('Kerja kelompok')
        ->assertSee('Bekerja sama dengan teman')
        ->assertSee('Mendengarkan pendapat anggota kelompok.')
        ->assertDontSee('Catatan semester sebelumnya.');
});

test('the report displays saved original grades instead of adjusted final grades', function () {
    $context = createTeacherSemesterReportContext();

    SubjectFinalGrade::create([
        'school_id' => $context['school']->id,
        'academic_year_id' => $context['activeYear']->id,
        'classroom_id' => $context['classroom']->id,
        'student_id' => $context['student']->id,
        'subject_id' => $context['subject']->id,
        'nilai_asli' => 72.5,
        'nilai_akhir' => 95,
    ]);

    $this->actingAs($context['teacher'])
        ->get(route('teacher-notes.report', ['classroom_id' => $context['classroom']->id]))
        ->assertOk()
        ->assertSee('72,50')
        ->assertDontSee('95,00');
});

test('a teacher can only open reports for classes they teach', function () {
    $context = createTeacherSemesterReportContext();

    $this->actingAs($context['teacher'])
        ->get(route('teacher-notes.report', ['classroom_id' => $context['otherClassroom']->id]))
        ->assertOk()
        ->assertSee('Pilih kelas terlebih dahulu')
        ->assertDontSee('Kelas 6 B');

    $this->actingAs($context['teacher'])
        ->get(route('teacher-notes.report'))
        ->assertOk()
        ->assertSee('Kelas 5 A')
        ->assertDontSee('Kelas 6 B');

    $unassignedUser = User::factory()->create(['school_id' => $context['school']->id]);

    $this->actingAs($unassignedUser)
        ->get(route('teacher-notes.report'))
        ->assertForbidden();
});
