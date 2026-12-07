<?php

use App\Models\AcademicYear;
use App\Models\Assessment;
use App\Models\AssessmentType;
use App\Models\Classroom;
use App\Models\Employee;
use App\Models\School;
use App\Models\Subject;
use App\Models\User;
use Spatie\Permission\Models\Role;

function createAssessmentTypeApiContext(): array
{
    $school = School::create(['nama_sekolah' => 'Sekolah Jenis Penilaian']);
    $user = User::factory()->create(['school_id' => $school->id]);
    $user->assignRole(Role::firstOrCreate(['name' => 'operator', 'guard_name' => 'web']));

    return [$user, $school];
}

test('assessment types can be created, listed, updated, shown, and deleted through the API', function () {
    [$user, $school] = createAssessmentTypeApiContext();

    $created = $this->actingAs($user)
        ->postJson(route('api.assessment-types.store'), [
            'nama' => 'Sumatif Harian',
            'singkatan' => 'SH',
            'bobot' => 2,
            'school_id' => $school->id,
        ])
        ->assertCreated()
        ->assertJsonPath('data.nama', 'Sumatif Harian')
        ->assertJsonPath('data.bobot', 2);

    $assessmentTypeId = $created->json('data.id');

    $this->actingAs($user)
        ->getJson(route('api.assessment-types.index'))
        ->assertOk()
        ->assertJsonPath('data.0.id', $assessmentTypeId)
        ->assertJsonPath('data.0.singkatan', 'SH');

    $this->actingAs($user)
        ->patchJson(route('api.assessment-types.patch', $assessmentTypeId), ['bobot' => 3])
        ->assertOk()
        ->assertJsonPath('data.bobot', 3);

    $this->actingAs($user)
        ->getJson(route('api.assessment-types.show', $assessmentTypeId))
        ->assertOk()
        ->assertJsonPath('data.bobot', 3);

    $this->actingAs($user)
        ->deleteJson(route('api.assessment-types.destroy', $assessmentTypeId))
        ->assertOk()
        ->assertJsonPath('status', 'success');

    $this->assertDatabaseMissing('assessment_types', ['id' => $assessmentTypeId]);
});

test('assessment types are school-scoped and inaccessible to non-managers', function () {
    [$user] = createAssessmentTypeApiContext();
    $otherSchool = School::create(['nama_sekolah' => 'Sekolah Lain']);
    $otherType = AssessmentType::create([
        'school_id' => $otherSchool->id,
        'nama' => 'Sumatif',
        'singkatan' => 'S',
        'bobot' => 1,
    ]);

    $this->actingAs($user)
        ->getJson(route('api.assessment-types.show', $otherType))
        ->assertNotFound();

    $teacher = User::factory()->create(['school_id' => $user->school_id]);
    $teacher->assignRole(Role::firstOrCreate(['name' => 'guru', 'guard_name' => 'web']));

    $this->actingAs($teacher)
        ->getJson(route('api.assessment-types.index'))
        ->assertForbidden();
});

test('assessment type bobot must be a positive integer', function () {
    [$user] = createAssessmentTypeApiContext();

    $this->actingAs($user)
        ->postJson(route('api.assessment-types.store'), [
            'nama' => 'Sumatif Harian',
            'singkatan' => 'SH',
            'bobot' => 0,
        ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['bobot']);
});

test('assessment types in use cannot be deleted', function () {
    [$user, $school] = createAssessmentTypeApiContext();
    $type = AssessmentType::create([
        'school_id' => $school->id,
        'nama' => 'Sumatif Harian',
        'singkatan' => 'SH',
        'bobot' => 1,
    ]);
    $year = AcademicYear::create([
        'school_id' => $school->id,
        'tahun_ajaran' => '2026/2027',
        'semester' => 'Ganjil',
        'is_active' => true,
    ]);
    $employee = Employee::create([
        'school_id' => $school->id,
        'user_id' => $user->id,
        'kategori_pegawai' => 'operator',
        'nama_lengkap' => 'Operator',
        'jenis_kelamin' => 'P',
    ]);
    $classroom = Classroom::create([
        'school_id' => $school->id,
        'academic_year_id' => $year->id,
        'tingkat' => '5',
        'nama_kelas' => 'A',
        'kapasitas' => 30,
    ]);
    $subject = Subject::create([
        'school_id' => $school->id,
        'tingkat' => 5,
        'nama_mapel' => 'Matematika',
        'kkm' => 75,
        'pengampu' => 'guru_kelas',
    ]);
    Assessment::create([
        'school_id' => $school->id,
        'academic_year_id' => $year->id,
        'classroom_id' => $classroom->id,
        'subject_id' => $subject->id,
        'employee_id' => $employee->id,
        'assessment_type_id' => $type->id,
        'keterangan' => 'Bab 1',
        'tanggal' => '2026-10-10',
    ]);

    $this->actingAs($user)
        ->deleteJson(route('api.assessment-types.destroy', $type))
        ->assertStatus(409)
        ->assertJsonPath('status', 'error');

    $this->assertDatabaseHas('assessment_types', ['id' => $type->id]);
});
