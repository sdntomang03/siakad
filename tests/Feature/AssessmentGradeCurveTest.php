<?php

use App\Exports\FinalGradeRecapExport;
use App\Models\AcademicYear;
use App\Models\Assessment;
use App\Models\AssessmentScore;
use App\Models\AssessmentType;
use App\Models\Classroom;
use App\Models\Employee;
use App\Models\School;
use App\Models\Student;
use App\Models\Subject;
use App\Models\SubjectFinalGrade;
use App\Models\User;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Excel as ExcelWriter;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Spatie\Permission\Models\Role;

function createAssessmentGradeCurveContext(): array
{
    $school = School::create(['nama_sekolah' => 'Sekolah Katrol']);
    $user = User::factory()->create(['school_id' => $school->id]);
    $user->assignRole(Role::firstOrCreate(['name' => 'guru', 'guard_name' => 'web']));
    $employee = Employee::create([
        'school_id' => $school->id,
        'user_id' => $user->id,
        'kategori_pegawai' => 'guru',
        'nama_lengkap' => 'Guru Katrol',
        'jenis_kelamin' => 'P',
    ]);
    $year = AcademicYear::create([
        'school_id' => $school->id,
        'tahun_ajaran' => '2026/2027',
        'semester' => 'Ganjil',
        'is_active' => true,
    ]);
    $classroom = Classroom::create([
        'school_id' => $school->id,
        'academic_year_id' => $year->id,
        'homeroom_teacher_id' => $employee->id,
        'tingkat' => '5',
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
    $types = collect([
        ['nama' => 'Sumatif Harian', 'singkatan' => 'SH', 'bobot' => 2],
        ['nama' => 'Sumatif Akhir', 'singkatan' => 'SA', 'bobot' => 1],
    ])->map(fn ($type) => AssessmentType::create([
        'school_id' => $school->id,
        ...$type,
    ]));
    $students = collect(['Ayu', 'Bima', 'Citra'])->map(fn ($name) => Student::create([
        'school_id' => $school->id,
        'nama_lengkap' => $name,
        'jenis_kelamin' => 'P',
    ]));
    $classroom->students()->attach($students->pluck('id'));

    foreach ($types as $type) {
        $assessment = Assessment::create([
            'school_id' => $school->id,
            'academic_year_id' => $year->id,
            'classroom_id' => $classroom->id,
            'subject_id' => $subject->id,
            'employee_id' => $employee->id,
            'assessment_type_id' => $type->id,
            'keterangan' => $type->nama,
            'tanggal' => '2026-10-10',
        ]);

        $scores = $type->singkatan === 'SH'
            ? [60, 95, 50]
            : [80, 90, 50];

        foreach ($students as $index => $student) {
            AssessmentScore::create([
                'assessment_id' => $assessment->id,
                'student_id' => $student->id,
                'score' => $scores[$index],
            ]);
        }
    }

    return compact('school', 'user', 'employee', 'year', 'classroom', 'subject', 'types', 'students');
}

test('teachers can automatically map weighted report grades into the selected report range', function () {
    $context = createAssessmentGradeCurveContext();
    $filters = [
        'classroom_id' => $context['classroom']->id,
        'subject_id' => $context['subject']->id,
    ];

    $this->actingAs($context['user'])
        ->get(route('assessments.gradeCurve'))
        ->assertOk()
        ->assertSee('Pilih kelas dan mata pelajaran');

    $this->actingAs($context['user'])
        ->get(route('assessments.recapByType', $filters))
        ->assertOk()
        ->assertSee('Rata-Rata Berdasarkan Jenis')
        ->assertDontSee('Batas bawah nilai asli')
        ->assertSee(route('assessments.gradeCurve', $filters));

    $this->actingAs($context['user'])
        ->get(route('assessments.gradeCurve', $filters))
        ->assertOk()
        ->assertSee('Katrol Nilai Rapor')
        ->assertSee('Batas bawah nilai rapor')
        ->assertSee('Batas atas nilai rapor')
        ->assertSee('Rentang nilai asli otomatis')
        ->assertDontSee('name="nilai_batas_bawah"', false)
        ->assertDontSee('name="nilai_batas_atas"', false)
        ->assertDontSee('Gradebook Detail');

    $this->actingAs($context['user'])
        ->post(route('assessments.gradeCurve.apply'), $filters + [
            'target_bawah' => 75,
            'target_atas' => 100,
        ])
        ->assertRedirect(route('assessments.gradeCurve', $filters))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('grade_curve_rules', [
        'school_id' => $context['school']->id,
        'academic_year_id' => $context['year']->id,
        'classroom_id' => $context['classroom']->id,
        'subject_id' => $context['subject']->id,
        'nilai_batas_bawah' => 50,
        'nilai_batas_atas' => 93.3,
        'target_bawah' => 75,
        'target_atas' => 100,
    ]);

    $gradeBelowUpperBound = SubjectFinalGrade::where('student_id', $context['students'][0]->id)->firstOrFail();
    $gradeAboveUpperBound = SubjectFinalGrade::where('student_id', $context['students'][1]->id)->firstOrFail();
    $gradeBelowLowerBound = SubjectFinalGrade::where('student_id', $context['students'][2]->id)->firstOrFail();

    expect((float) $gradeBelowUpperBound->nilai_asli)->toBe(66.7)
        ->and((float) $gradeBelowUpperBound->nilai_akhir)->toBe(85.0)
        ->and((float) $gradeAboveUpperBound->nilai_akhir)->toBe(100.0)
        ->and((float) $gradeBelowLowerBound->nilai_akhir)->toBe(75.0);

    $this->actingAs($context['user'])
        ->get(route('catatan_akhir.edit', [
            'student_id' => $context['students'][0]->id,
            'classroom_id' => $context['classroom']->id,
        ]))
        ->assertOk()
        ->assertSee('Matematika: 85');

    $grades = SubjectFinalGrade::with('student')->get();
    $workbook = Excel::raw(new FinalGradeRecapExport($grades), ExcelWriter::XLSX);
    expect(substr($workbook, 0, 2))->toBe('PK');

    Excel::fake();

    $this->actingAs($context['user'])
        ->get(route('assessments.gradeCurve', $filters + ['export' => 'final_grades']))
        ->assertOk();

    Excel::assertDownloaded('nilai_rapor_kelas_'.$context['classroom']->id.'.xlsx', function ($export) use ($context) {
        $sheet = $export->sheets()[0];
        $rows = $sheet->array();

        return $rows[0] === ['No', 'Nama Siswa', 'Sumatif Akhir', 'Sumatif Harian', 'Nilai Asli Berbobot', 'Nilai Akhir Rapor', 'Predikat']
            && $rows[1][2] === 80.0
            && $rows[1][3] === 60.0
            && $rows[1][4] === 66.7
            && $rows[1][5] === 85;
    });
});

test('equal source scores map to the midpoint of the report range', function () {
    $context = createAssessmentGradeCurveContext();
    $assessmentIds = Assessment::where('classroom_id', $context['classroom']->id)->pluck('id');
    AssessmentScore::whereIn('assessment_id', $assessmentIds)->update(['score' => 80]);

    $filters = [
        'classroom_id' => $context['classroom']->id,
        'subject_id' => $context['subject']->id,
    ];

    $this->actingAs($context['user'])
        ->post(route('assessments.gradeCurve.apply'), $filters + [
            'target_bawah' => 70,
            'target_atas' => 90,
        ])
        ->assertRedirect(route('assessments.gradeCurve', $filters))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('grade_curve_rules', [
        'subject_id' => $context['subject']->id,
        'nilai_batas_bawah' => 80,
        'nilai_batas_atas' => 80,
        'target_bawah' => 70,
        'target_atas' => 90,
    ]);

    $finalScores = SubjectFinalGrade::where('subject_id', $context['subject']->id)
        ->pluck('nilai_akhir')
        ->map(fn ($score) => (float) $score)
        ->unique()
        ->values();

    expect($finalScores->all())->toBe([80.0]);
});

test('teachers can process all assigned subjects and export a class recap with subject sheets', function () {
    $context = createAssessmentGradeCurveContext();
    $secondSubject = Subject::create([
        'school_id' => $context['school']->id,
        'tingkat' => 5,
        'nama_mapel' => 'Bahasa Indonesia',
        'kkm' => 70,
        'pengampu' => 'guru_kelas',
    ]);

    foreach ($context['types'] as $type) {
        $assessment = Assessment::create([
            'school_id' => $context['school']->id,
            'academic_year_id' => $context['year']->id,
            'classroom_id' => $context['classroom']->id,
            'subject_id' => $secondSubject->id,
            'employee_id' => $context['employee']->id,
            'assessment_type_id' => $type->id,
            'keterangan' => $type->nama.' Bahasa Indonesia',
            'tanggal' => '2026-10-10',
        ]);
        $scores = $type->singkatan === 'SH' ? [40, 80, 60] : [70, 90, 100];

        foreach ($context['students'] as $index => $student) {
            AssessmentScore::create([
                'assessment_id' => $assessment->id,
                'student_id' => $student->id,
                'score' => $scores[$index],
            ]);
        }
    }

    $filters = [
        'classroom_id' => $context['classroom']->id,
        'subject_id' => 'all',
    ];

    $this->actingAs($context['user'])
        ->get(route('assessments.gradeCurve', $filters))
        ->assertOk()
        ->assertSee('Semua mata pelajaran')
        ->assertSee('Bahasa Indonesia')
        ->assertSee('setiap mata pelajaran');

    $this->actingAs($context['user'])
        ->post(route('assessments.gradeCurve.apply'), $filters + [
            'target_bawah' => 75,
            'target_atas' => 100,
        ])
        ->assertRedirect(route('assessments.gradeCurve', $filters))
        ->assertSessionHas('success');

    $this->assertDatabaseCount('grade_curve_rules', 2);
    $this->assertDatabaseCount('subject_final_grades', 6);
    $this->assertDatabaseHas('grade_curve_rules', [
        'subject_id' => $context['subject']->id,
        'nilai_batas_bawah' => 50,
        'nilai_batas_atas' => 93.3,
    ]);
    $this->assertDatabaseHas('grade_curve_rules', [
        'subject_id' => $secondSubject->id,
        'nilai_batas_bawah' => 50,
        'nilai_batas_atas' => 83.3,
    ]);

    $grade = SubjectFinalGrade::where('student_id', $context['students'][0]->id)
        ->where('subject_id', $secondSubject->id)
        ->firstOrFail();
    expect((float) $grade->nilai_asli)->toBe(50.0)
        ->and((float) $grade->nilai_akhir)->toBe(75.0);

    $typeIds = $context['types']->keyBy('singkatan');
    $usedTypesPerSubject = [
        $context['subject']->id => $context['types']->keyBy('id')->all(),
        $secondSubject->id => $context['types']->keyBy('id')->all(),
    ];
    $averageScores = [
        $context['students'][0]->id => [
            $context['subject']->id => [$typeIds['SH']->id => 60, $typeIds['SA']->id => 80],
            $secondSubject->id => [$typeIds['SH']->id => 40, $typeIds['SA']->id => 70],
        ],
        $context['students'][1]->id => [
            $context['subject']->id => [$typeIds['SH']->id => 95, $typeIds['SA']->id => 90],
            $secondSubject->id => [$typeIds['SH']->id => 80, $typeIds['SA']->id => 90],
        ],
        $context['students'][2]->id => [
            $context['subject']->id => [$typeIds['SH']->id => 50, $typeIds['SA']->id => 50],
            $secondSubject->id => [$typeIds['SH']->id => 60, $typeIds['SA']->id => 100],
        ],
    ];

    $grades = SubjectFinalGrade::with(['student', 'subject'])->orderBy('subject_id')->orderBy('student_id')->get();
    $temporaryFile = tempnam(sys_get_temp_dir(), 'grade-curve-export-');
    file_put_contents($temporaryFile, Excel::raw(
        new FinalGradeRecapExport($grades, true, $usedTypesPerSubject, $averageScores),
        ExcelWriter::XLSX
    ));
    $workbook = null;

    try {
        $workbook = IOFactory::createReader('Xlsx')->load($temporaryFile);
        $summarySheet = $workbook->getSheetByName('Rekap Semua Mapel');
        $mathSheet = $workbook->getSheetByName('Matematika');
        $languageSheet = $workbook->getSheetByName('Bahasa Indonesia');

        expect($workbook->getSheetNames())->toBe(['Rekap Semua Mapel', 'Matematika', 'Bahasa Indonesia'])
            ->and($summarySheet->getCell('A1')->getValue())->toBe('No')
            ->and($summarySheet->getCell('B1')->getValue())->toBe('Peringkat')
            ->and($summarySheet->getCell('C1')->getValue())->toBe('Nama Siswa')
            ->and($summarySheet->getCell('D1')->getValue())->toBe('Matematika')
            ->and($summarySheet->getCell('E1')->getValue())->toBe('Bahasa Indonesia')
            ->and($summarySheet->getCell('F1')->getValue())->toBe('Rata-rata')
            ->and($summarySheet->getCell('B2')->getValue())->toBe(1)
            ->and($summarySheet->getCell('C2')->getValue())->toBe('Bima')
            ->and($summarySheet->getCell('D2')->getValue())->toBe(100)
            ->and($summarySheet->getCell('E2')->getValue())->toBe(100)
            ->and($summarySheet->getCell('F2')->getValue())->toBe(100)
            ->and($summarySheet->getCell('B3')->getValue())->toBe(2)
            ->and($summarySheet->getCell('C3')->getValue())->toBe('Citra')
            ->and($summarySheet->getCell('F3')->getValue())->toBe(84)
            ->and($summarySheet->getCell('B4')->getValue())->toBe(3)
            ->and($summarySheet->getCell('C4')->getValue())->toBe('Ayu')
            ->and($summarySheet->getCell('D4')->getValue())->toBe(85)
            ->and($summarySheet->getCell('E4')->getValue())->toBe(75)
            ->and($summarySheet->getCell('F4')->getValue())->toBe(80)
            ->and($summarySheet->getFreezePane())->toBe('D2')
            ->and($summarySheet->getAutoFilter()->getRange())->toBe('A1:F4')
            ->and($summarySheet->getStyle('A1:F1')->getFill()->getStartColor()->getRGB())->toBe('173C32')
            ->and($summarySheet->getStyle('D2')->getNumberFormat()->getFormatCode())->toBe('0')
            ->and($mathSheet->getCell('C1')->getValue())->toBe('Sumatif Akhir')
            ->and($mathSheet->getCell('D1')->getValue())->toBe('Sumatif Harian')
            ->and($mathSheet->getCell('E1')->getValue())->toBe('Nilai Asli Berbobot')
            ->and($mathSheet->getCell('F1')->getValue())->toBe('Nilai Akhir Rapor')
            ->and($mathSheet->getCell('C2')->getValue())->toBe(80)
            ->and($mathSheet->getCell('D2')->getValue())->toBe(60)
            ->and($mathSheet->getCell('E2')->getValue())->toBe(66.7)
            ->and($mathSheet->getCell('F2')->getValue())->toBe(85)
            ->and($mathSheet->getStyle('F2')->getNumberFormat()->getFormatCode())->toBe('0')
            ->and($languageSheet->getCell('C2')->getValue())->toBe(70)
            ->and($languageSheet->getCell('D2')->getValue())->toBe(40)
            ->and($languageSheet->getCell('E2')->getValue())->toBe(50.0)
            ->and($languageSheet->getCell('F2')->getValue())->toBe(75);
    } finally {
        $workbook?->disconnectWorksheets();
        unlink($temporaryFile);
    }

    Excel::fake();

    $this->actingAs($context['user'])
        ->get(route('assessments.gradeCurve', $filters + ['export' => 'final_grades']))
        ->assertOk();

    Excel::assertDownloaded('nilai_rapor_semua_mapel_kelas_'.$context['classroom']->id.'.xlsx', function ($export) {
        $sheets = $export->sheets();

        return count($sheets) === 3
            && $sheets[0]->title() === 'Rekap Semua Mapel'
            && $sheets[0]->array()[0] === ['No', 'Peringkat', 'Nama Siswa', 'Matematika', 'Bahasa Indonesia', 'Rata-rata']
            && $sheets[0]->array()[1][1] === 1
            && $sheets[0]->array()[1][2] === 'Bima'
            && $sheets[1]->title() === 'Matematika'
            && $sheets[1]->array()[0][2] === 'Sumatif Akhir'
            && $sheets[2]->title() === 'Bahasa Indonesia'
            && $sheets[2]->array()[0][2] === 'Sumatif Akhir';
    });
});

test('grade curve rejects reversed bounds and non-teacher class access', function () {
    $context = createAssessmentGradeCurveContext();
    $filters = [
        'classroom_id' => $context['classroom']->id,
        'subject_id' => $context['subject']->id,
    ];

    $this->actingAs($context['user'])
        ->from(route('assessments.gradeCurve', $filters))
        ->post(route('assessments.gradeCurve.apply'), $filters + [
            'target_bawah' => 80,
            'target_atas' => 70,
        ])
        ->assertRedirect(route('assessments.gradeCurve', $filters))
        ->assertSessionHasErrors('target_atas');

    $otherUser = User::factory()->create(['school_id' => $context['school']->id]);
    $otherUser->assignRole(Role::firstOrCreate(['name' => 'guru', 'guard_name' => 'web']));

    $this->actingAs($otherUser)
        ->get(route('assessments.gradeCurve', $filters))
        ->assertForbidden();

    $this->actingAs($otherUser)
        ->post(route('assessments.gradeCurve.apply'), $filters + [
            'target_bawah' => 75,
            'target_atas' => 100,
        ])
        ->assertForbidden();

    $this->assertDatabaseCount('grade_curve_rules', 0);
    $this->assertDatabaseCount('subject_final_grades', 0);
});
