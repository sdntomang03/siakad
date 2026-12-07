<?php

use App\Models\AssessmentType;
use App\Models\School;
use App\Models\User;
use Spatie\Permission\Models\Role;

function createAssessmentTypeManagementContext(): array
{
    $school = School::create(['nama_sekolah' => 'Sekolah Pengaturan Penilaian']);
    $user = User::factory()->create(['school_id' => $school->id]);
    $user->assignRole(Role::firstOrCreate(['name' => 'operator', 'guard_name' => 'web']));

    return [$user, $school];
}

test('operators can manage assessment types from the page linked in the sidebar', function () {
    [$user, $school] = createAssessmentTypeManagementContext();

    $this->actingAs($user)
        ->get(route('assessment-types.index'))
        ->assertOk()
        ->assertSee(route('assessment-types.index'))
        ->assertSee('Jenis Penilaian')
        ->assertSee('Tambah jenis penilaian')
        ->assertSee('Belum ada jenis penilaian');

    $this->actingAs($user)
        ->post(route('assessment-types.store'), [
            'nama' => 'Sumatif Harian',
            'singkatan' => 'SH',
            'bobot' => 2,
            'school_id' => $school->id,
        ])
        ->assertRedirect(route('assessment-types.index'));

    $type = AssessmentType::where('school_id', $school->id)->firstOrFail();
    expect($type->bobot)->toBe(2);

    $this->actingAs($user)
        ->patch(route('assessment-types.update', $type), [
            'nama' => 'Sumatif Harian',
            'singkatan' => 'SH',
            'bobot' => 4,
        ])
        ->assertRedirect(route('assessment-types.index'));

    expect($type->fresh()->bobot)->toBe(4);

    $this->actingAs($user)
        ->get(route('assessment-types.index'))
        ->assertOk()
        ->assertSee('value="4"', false)
        ->assertSee('Simpan perubahan');

    $this->actingAs($user)
        ->delete(route('assessment-types.destroy', $type))
        ->assertRedirect(route('assessment-types.index'));

    $this->assertDatabaseMissing('assessment_types', ['id' => $type->id]);
});

test('teachers cannot access assessment type management', function () {
    [$user, $school] = createAssessmentTypeManagementContext();
    $teacher = User::factory()->create(['school_id' => $school->id]);
    $teacher->assignRole(Role::firstOrCreate(['name' => 'guru', 'guard_name' => 'web']));

    $this->actingAs($teacher)
        ->get(route('assessment-types.index'))
        ->assertForbidden();

    $this->actingAs($user)
        ->post(route('assessment-types.store'), [
            'nama' => 'Sumatif Harian',
            'singkatan' => 'SH',
            'bobot' => 0,
        ])
        ->assertSessionHasErrors(['bobot']);
});
