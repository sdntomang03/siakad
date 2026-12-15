<?php

use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\Classroom;
use App\Models\Employee;
use App\Models\JurnalPiket;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentFinalNote;
use App\Models\User;
use Spatie\Permission\Models\Role;

function createStudentFinalNoteAiContext(): array
{
    $school = School::create(['nama_sekolah' => 'Sekolah Catatan']);
    $teacher = User::factory()->create(['school_id' => $school->id]);
    $teacher->assignRole(Role::firstOrCreate(['name' => 'guru', 'guard_name' => 'web']));

    $employee = Employee::create([
        'school_id' => $school->id,
        'user_id' => $teacher->id,
        'kategori_pegawai' => 'guru',
        'nama_lengkap' => 'Guru Wali',
        'jenis_kelamin' => 'P',
    ]);

    $otherEmployee = Employee::create([
        'school_id' => $school->id,
        'kategori_pegawai' => 'guru',
        'nama_lengkap' => 'Guru Lain',
        'jenis_kelamin' => 'L',
    ]);

    $academicYear = AcademicYear::create([
        'school_id' => $school->id,
        'tahun_ajaran' => '2026/2027',
        'semester' => 'Ganjil',
        'is_active' => true,
    ]);

    $classroom = Classroom::create([
        'school_id' => $school->id,
        'academic_year_id' => $academicYear->id,
        'homeroom_teacher_id' => $employee->id,
        'tingkat' => '5',
        'nama_kelas' => 'A',
        'kapasitas' => 30,
    ]);

    $otherClassroom = Classroom::create([
        'school_id' => $school->id,
        'academic_year_id' => $academicYear->id,
        'homeroom_teacher_id' => $otherEmployee->id,
        'tingkat' => '6',
        'nama_kelas' => 'B',
        'kapasitas' => 30,
    ]);

    $student = Student::create([
        'school_id' => $school->id,
        'nama_lengkap' => 'Ayu Siswa',
        'jenis_kelamin' => 'P',
    ]);

    $classroom->students()->attach($student);

    return compact('teacher', 'academicYear', 'classroom', 'otherClassroom', 'student');
}

test('a homeroom teacher can generate drafts for the selected class', function () {
    $context = createStudentFinalNoteAiContext();

    $this->actingAs($context['teacher'])
        ->get(route('catatan_akhir.index', ['classroom_id' => $context['classroom']->id]))
        ->assertOk()
        ->assertSee('Catatan Akhir Rapor')
        ->assertSee(route('catatan_akhir.generate', $context['classroom']->id), false);

    $this->actingAs($context['teacher'])
        ->get(route('catatan_akhir.generate', $context['classroom']->id))
        ->assertOk()
        ->assertSee('Generate Catatan Rapor dengan AI')
        ->assertSee('Ayu Siswa')
        ->assertSee('sekitar 90-120 kata dalam 4-6 kalimat')
        ->assertSee('Jangan menyebut nama mata pelajaran, materi, topik, atau judul kegiatan tertentu')
        ->assertSee('catatan pelanggaran dan kedisiplinan')
        ->assertSee('Data yang digunakan')
        ->assertSee('id="includeGrades" type="checkbox" checked', false)
        ->assertSee('Catatan guru untuk rapor')
        ->assertSee('Prompt tambahan untuk AI (opsional)')
        ->assertSee('id="additionalPrompt" rows="3" maxlength="2000"', false)
        ->assertSee('Nama siswa, data yang dicentang, dan prompt tambahan akan dikirim ke DeepSeek untuk membuat draf.');
});

test('a homeroom teacher cannot generate drafts for another teacher class', function () {
    $context = createStudentFinalNoteAiContext();

    $this->actingAs($context['teacher'])
        ->get(route('catatan_akhir.generate', $context['otherClassroom']->id))
        ->assertNotFound();
});

test('the individual report note generator uses the DeepSeek proxy', function () {
    $context = createStudentFinalNoteAiContext();

    $this->actingAs($context['teacher'])
        ->get(route('catatan_akhir.edit', [
            'student_id' => $context['student']->id,
            'classroom_id' => $context['classroom']->id,
        ]))
        ->assertOk()
        ->assertSee('DeepSeek API Key')
        ->assertSee('sekitar 90-120 kata')
        ->assertSee('Jangan menyebut nama mata pelajaran, materi, topik, atau judul kegiatan tertentu')
        ->assertSee('catatan pelanggaran dan perilaku')
        ->assertSee('deepseek\/completions', false)
        ->assertDontSee('Gemini');
});

test('the generation page explains when the selected class has no students', function () {
    $context = createStudentFinalNoteAiContext();
    $context['classroom']->students()->detach($context['student']);

    $this->actingAs($context['teacher'])
        ->get(route('catatan_akhir.generate', $context['classroom']->id))
        ->assertOk()
        ->assertSee('Belum ada siswa di kelas ini')
        ->assertSee('Tambahkan siswa ke kelas sebelum membuat catatan rapor.');
});

test('generated notes can be saved for every student with current class attendance data', function () {
    $context = createStudentFinalNoteAiContext();

    Attendance::create([
        'classroom_id' => $context['classroom']->id,
        'student_id' => $context['student']->id,
        'tanggal' => '2026-09-01',
        'status' => 'sakit',
        'academic_year_id' => $context['academicYear']->id,
    ]);
    Attendance::create([
        'classroom_id' => $context['classroom']->id,
        'student_id' => $context['student']->id,
        'tanggal' => '2026-09-02',
        'status' => 'alfa',
        'academic_year_id' => $context['academicYear']->id,
    ]);
    JurnalPiket::create([
        'classroom_id' => $context['classroom']->id,
        'student_id' => $context['student']->id,
        'tanggal' => '2026-09-03',
        'status' => 'terlaksana',
        'academic_year_id' => $context['academicYear']->id,
    ]);

    $this->actingAs($context['teacher'])
        ->post(route('catatan_akhir.generate.save', $context['classroom']->id), [
            'notes' => [$context['student']->id => 'Ananda Ayu menunjukkan sikap belajar yang baik.'],
        ])
        ->assertRedirect(route('catatan_akhir.index', [
            'classroom_id' => $context['classroom']->id,
            'school_id' => $context['classroom']->school_id,
        ]))
        ->assertSessionHas('success', 'Catatan akhir kelas berhasil disimpan.');

    $savedNote = StudentFinalNote::where('student_id', $context['student']->id)->firstOrFail();

    expect($savedNote->catatan_akhir)->toBe('Ananda Ayu menunjukkan sikap belajar yang baik.')
        ->and($savedNote->sakit)->toBe(1)
        ->and($savedNote->alpha)->toBe(1)
        ->and($savedNote->piket_terlaksana)->toBe(1);
});

test('saving class drafts rejects notes for students outside the selected class', function () {
    $context = createStudentFinalNoteAiContext();
    $otherStudent = Student::create([
        'school_id' => $context['classroom']->school_id,
        'nama_lengkap' => 'Siswa Kelas Lain',
        'jenis_kelamin' => 'L',
    ]);
    $context['otherClassroom']->students()->attach($otherStudent);

    $this->actingAs($context['teacher'])
        ->post(route('catatan_akhir.generate.save', $context['classroom']->id), [
            'notes' => [$otherStudent->id => 'Catatan yang tidak boleh tersimpan.'],
        ])
        ->assertSessionHasErrors('notes');

    expect(StudentFinalNote::count())->toBe(0);
});

test('saving class drafts rejects malformed student identifiers', function () {
    $context = createStudentFinalNoteAiContext();
    $malformedId = $context['student']->id.'suffix';

    $this->actingAs($context['teacher'])
        ->post(route('catatan_akhir.generate.save', $context['classroom']->id), [
            'notes' => [$malformedId => 'Catatan dengan id tidak valid.'],
        ])
        ->assertSessionHasErrors('notes');

    expect(StudentFinalNote::count())->toBe(0);
});
