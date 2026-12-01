<?php

use App\Exports\StudentsExport;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Employee;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use Maatwebsite\Excel\Facades\Excel;
use Spatie\Permission\Models\Role;

function createTeacherStudentManagementContext(): array
{
    $school = School::create(['nama_sekolah' => 'Sekolah Guru']);
    $user = User::factory()->create(['school_id' => $school->id]);
    $user->assignRole(Role::firstOrCreate(['name' => 'guru', 'guard_name' => 'web']));
    $employee = Employee::create([
        'school_id' => $school->id,
        'user_id' => $user->id,
        'kategori_pegawai' => 'guru',
        'nama_lengkap' => 'Guru Kelas',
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

    return compact('user', 'classroom', 'otherClassroom');
}

test('teachers can view and download the roster for a selected homeroom class', function () {
    $context = createTeacherStudentManagementContext();
    $student = Student::create([
        'school_id' => $context['classroom']->school_id,
        'nama_lengkap' => 'Ayu Kelas Lima',
        'jenis_kelamin' => 'P',
        'nisn' => '12345',
    ]);
    $otherStudent = Student::create([
        'school_id' => $context['otherClassroom']->school_id,
        'nama_lengkap' => 'Budi Kelas Enam',
        'jenis_kelamin' => 'L',
        'nisn' => '67890',
    ]);
    $context['classroom']->students()->attach($student);
    $context['otherClassroom']->students()->attach($otherStudent);

    $page = $this->actingAs($context['user'])
        ->get(route('teacher-students.index'))
        ->assertOk();

    $page->assertSee(route('teacher-students.index'), false)
        ->assertSee('Kelas 5 A')
        ->assertDontSee('Kelas 6 B')
        ->assertDontSee('Ayu Kelas Lima');
    expect(substr_count($page->getContent(), route('announcements.index')))->toBe(1);

    $selectedClassPage = $this->actingAs($context['user'])
        ->get(route('teacher-students.index', ['classroom_id' => $context['classroom']->hashid]))
        ->assertOk();

    $selectedClassPage->assertSee('Ayu Kelas Lima')
        ->assertDontSee('Budi Kelas Enam')
        ->assertSee(route('classrooms.export_excel', $context['classroom']), false)
        ->assertSee(route('classrooms.export_google_contacts', $context['classroom']), false)
        ->assertSee(route('classrooms.download_photos', $context['classroom']), false);
    expect(substr_count($selectedClassPage->getContent(), '<svg aria-hidden="true" class="h-4 w-4 shrink-0"'))->toBe(4);

    Excel::fake();

    $this->actingAs($context['user'])
        ->get(route('classrooms.export_excel', $context['classroom']))
        ->assertOk();

    Excel::assertDownloaded('Data_Siswa_Kelas_5_A.xlsx', function (StudentsExport $export) use ($student) {
        expect($export->collection()->modelKeys())->toBe([$student->id]);

        return true;
    });
});

test('teachers cannot select or download another homeroom teacher class', function () {
    $context = createTeacherStudentManagementContext();
    $studentUser = User::factory()->create(['school_id' => $context['classroom']->school_id]);
    $studentUser->assignRole(Role::firstOrCreate(['name' => 'siswa', 'guard_name' => 'web']));

    $this->actingAs($context['user'])
        ->get(route('teacher-students.index', ['classroom_id' => $context['otherClassroom']->hashid]))
        ->assertNotFound();

    $this->actingAs($studentUser)
        ->get(route('teacher-students.index'))
        ->assertForbidden();

    $this->actingAs($context['user'])
        ->get(route('classrooms.export_excel', $context['otherClassroom']))
        ->assertForbidden();
});
