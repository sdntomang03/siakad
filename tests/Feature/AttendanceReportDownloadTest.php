<?php

use App\Exports\AttendanceReportExport;
use App\Models\AcademicYear;
use App\Models\Attendance;
use App\Models\Classroom;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use Maatwebsite\Excel\Facades\Excel;
use Spatie\Permission\Models\Role;

function createAttendanceReportContext(): array
{
    $school = School::create(['nama_sekolah' => 'Sekolah Laporan']);
    $operator = User::factory()->create(['school_id' => $school->id]);
    $operator->assignRole(Role::firstOrCreate(['name' => 'operator', 'guard_name' => 'web']));

    $academicYear = AcademicYear::create([
        'school_id' => $school->id,
        'tahun_ajaran' => '2026/2027',
        'semester' => 'Ganjil',
        'is_active' => true,
    ]);

    $classroom = Classroom::create([
        'school_id' => $school->id,
        'academic_year_id' => $academicYear->id,
        'tingkat' => '5',
        'nama_kelas' => 'A',
        'kapasitas' => 30,
    ]);
    $student = Student::create([
        'school_id' => $school->id,
        'nama_lengkap' => 'Siswa Laporan',
        'jenis_kelamin' => 'P',
        'nisn' => '0012345678',
    ]);
    $classroom->students()->attach($student);

    $otherClassroom = Classroom::create([
        'school_id' => $school->id,
        'academic_year_id' => $academicYear->id,
        'tingkat' => '6',
        'nama_kelas' => 'B',
        'kapasitas' => 30,
    ]);
    $otherStudent = Student::create([
        'school_id' => $school->id,
        'nama_lengkap' => 'Siswa Kelas Lain',
        'jenis_kelamin' => 'L',
    ]);
    $otherClassroom->students()->attach($otherStudent);

    Attendance::create([
        'classroom_id' => $classroom->id,
        'student_id' => $student->id,
        'tanggal' => '2026-09-01',
        'status' => 'sakit',
        'academic_year_id' => $academicYear->id,
    ]);
    Attendance::create([
        'classroom_id' => $otherClassroom->id,
        'student_id' => $otherStudent->id,
        'tanggal' => '2026-09-01',
        'status' => 'alfa',
        'academic_year_id' => $academicYear->id,
    ]);

    return compact('school', 'operator', 'academicYear', 'classroom', 'student', 'otherClassroom', 'otherStudent');
}

test('attendance semester report offers pdf and excel downloads', function () {
    $context = createAttendanceReportContext();

    $this->actingAs($context['operator'])
        ->get(route('attendances.index'))
        ->assertOk()
        ->assertSee(route('attendances.report.pdf'), false)
        ->assertSee(route('attendances.report.excel'), false)
        ->assertSee('Unduh PDF')
        ->assertSee('Unduh Excel');
});

test('attendance semester report can be downloaded as a pdf', function () {
    $context = createAttendanceReportContext();

    $response = $this->actingAs($context['operator'])
        ->get(route('attendances.report.pdf'));

    $response->assertOk();
    expect($response->headers->get('content-type'))->toContain('application/pdf')
        ->and(substr($response->getContent(), 0, 4))->toBe('%PDF');
});

test('attendance semester report can be downloaded as excel with the selected class data', function () {
    $context = createAttendanceReportContext();
    Excel::fake();

    $this->actingAs($context['operator'])
        ->get(route('attendances.report.excel', ['classroom_id' => $context['classroom']->id]))
        ->assertOk();

    Excel::assertDownloaded(
        'Rekap_Absensi_Semester_'.$context['academicYear']->id.'.xlsx',
        function (AttendanceReportExport $export) {
            expect($export->headings())->toBe(['Kelas', 'No', 'Nama Siswa', 'NISN', 'Sakit', 'Izin', 'Alfa'])
                ->and($export->array())->toBe([[
                    '5 - A',
                    1,
                    'Siswa Laporan',
                    '0012345678',
                    1,
                    0,
                    0,
                ]]);

            return true;
        }
    );
});
