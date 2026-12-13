<?php

use App\Models\AcademicYear;
use App\Models\Assessment;
use App\Models\AssessmentCriteriaScore;
use App\Models\AssessmentCriterion;
use App\Models\AssessmentScore;
use App\Models\AssessmentType;
use App\Models\Classroom;
use App\Models\Employee;
use App\Models\School;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use App\Exports\AssessmentDetailExport;
use App\Exports\AssessmentTypeRecapExport;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Excel as ExcelWriter;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Spatie\Permission\Models\Role;

function createAssessmentMetadataContext(): array
{
    $school = School::create(['nama_sekolah' => 'Sekolah Penilaian']);
    $user = User::factory()->create(['school_id' => $school->id]);
    $user->assignRole(Role::firstOrCreate(['name' => 'guru', 'guard_name' => 'web']));
    $employee = Employee::create([
        'school_id' => $school->id,
        'user_id' => $user->id,
        'kategori_pegawai' => 'guru',
        'nama_lengkap' => 'Guru Penilaian',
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
        'nama_kelas' => 'A',
        'kapasitas' => 30,
    ]);
    $subjects = collect(['Matematika', 'Bahasa Indonesia'])->map(fn ($name) => Subject::create([
        'school_id' => $school->id,
        'tingkat' => 5,
        'nama_mapel' => $name,
        'kkm' => 75,
        'pengampu' => 'guru_kelas',
    ]));
    $types = collect([
        ['nama' => 'Sumatif Harian', 'singkatan' => 'SH'],
        ['nama' => 'Sumatif Akhir', 'singkatan' => 'SA'],
    ])->map(fn ($type) => AssessmentType::create([
        'school_id' => $school->id,
        ...$type,
    ]));
    $assessment = Assessment::create([
        'school_id' => $school->id,
        'academic_year_id' => $year->id,
        'classroom_id' => $classroom->id,
        'subject_id' => $subjects[0]->id,
        'employee_id' => $employee->id,
        'assessment_type_id' => $types[0]->id,
        'keterangan' => 'Bab 1',
        'tanggal' => '2026-10-10',
    ]);
    $student = Student::create([
        'school_id' => $school->id,
        'nama_lengkap' => 'Ayu',
        'jenis_kelamin' => 'P',
    ]);
    $classroom->students()->attach($student->id);
    AssessmentScore::create([
        'assessment_id' => $assessment->id,
        'student_id' => $student->id,
        'score' => 82.5,
    ]);

    return compact('school', 'user', 'employee', 'year', 'classroom', 'subjects', 'types', 'assessment', 'student');
}

test('teachers can update assessment details and existing scores follow the new subject and type in recap', function () {
    $context = createAssessmentMetadataContext();

    $this->actingAs($context['user'])
        ->get(route('assessments.index'))
        ->assertOk()
        ->assertSee(route('assessments.edit', $context['assessment']))
        ->assertSee(route('assessments.toggle-student-visibility', $context['assessment']))
        ->assertSee('role="switch"', false)
        ->assertSee('aria-checked="false"', false)
        ->assertSee('Disembunyikan')
        ->assertSee('aria-label="Edit detail penilaian"', false)
        ->assertSee('aria-label="Edit nilai"', false)
        ->assertSee('aria-label="Hapus"', false)
        ->assertSee('aria-hidden="true"', false)
        ->assertDontSee('Edit Detail')
        ->assertDontSee('Edit Nilai')
        ->assertDontSee('Hapus</button>', false);

    $this->actingAs($context['user'])
        ->get(route('assessments.input', $context['assessment']))
        ->assertOk()
        ->assertSee('step="1"', false)
        ->assertSee('value="82.5"', false)
        ->assertSee('formnovalidate', false);

    $this->actingAs($context['user'])
        ->get(route('assessments.edit', $context['assessment']))
        ->assertOk()
        ->assertSee('Edit Detail Penilaian')
        ->assertSee('1 nilai siswa tersimpan')
        ->assertSee('Bahasa Indonesia')
        ->assertSee('Sumatif Akhir');

    $this->actingAs($context['user'])
        ->put(route('assessments.update', $context['assessment']), [
            'subject_id' => $context['subjects'][1]->id,
            'assessment_type_id' => $context['types'][1]->id,
            'keterangan' => 'Bab 2',
        ])
        ->assertRedirect(route('assessments.index'))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('assessments', [
        'id' => $context['assessment']->id,
        'subject_id' => $context['subjects'][1]->id,
        'assessment_type_id' => $context['types'][1]->id,
        'keterangan' => 'Bab 2',
    ]);
    $this->assertDatabaseHas('assessment_scores', [
        'assessment_id' => $context['assessment']->id,
        'student_id' => $context['student']->id,
        'score' => 82.5,
    ]);

    $this->actingAs($context['user'])
        ->get(route('assessments.recapByType', [
            'classroom_id' => $context['classroom']->id,
            'subject_id' => $context['subjects'][1]->id,
        ]))
        ->assertOk()
        ->assertSee('Bahasa Indonesia')
        ->assertSee('SA')
        ->assertSee('82.5');
});

test('teachers can filter and export assessment recap by assessment type', function () {
    $context = createAssessmentMetadataContext();
    $assessment = Assessment::create([
        'school_id' => $context['school']->id,
        'academic_year_id' => $context['year']->id,
        'classroom_id' => $context['classroom']->id,
        'subject_id' => $context['subjects'][0]->id,
        'employee_id' => $context['employee']->id,
        'assessment_type_id' => $context['types'][1]->id,
        'keterangan' => 'Sumatif akhir bab 1',
        'tanggal' => '2026-10-11',
    ]);
    AssessmentScore::create([
        'assessment_id' => $assessment->id,
        'student_id' => $context['student']->id,
        'score' => 94,
    ]);
    $otherSubjectAssessment = Assessment::create([
        'school_id' => $context['school']->id,
        'academic_year_id' => $context['year']->id,
        'classroom_id' => $context['classroom']->id,
        'subject_id' => $context['subjects'][1]->id,
        'employee_id' => $context['employee']->id,
        'assessment_type_id' => $context['types'][1]->id,
        'keterangan' => 'Sumatif akhir Bahasa',
        'tanggal' => '2026-10-12',
    ]);
    AssessmentScore::create([
        'assessment_id' => $otherSubjectAssessment->id,
        'student_id' => $context['student']->id,
        'score' => 86,
    ]);

    $filters = [
        'classroom_id' => $context['classroom']->id,
        'subject_id' => 'all',
        'assessment_type_id' => $context['types'][1]->id,
    ];

    $this->actingAs($context['user'])
        ->get(route('assessments.recapByType'))
        ->assertOk()
        ->assertSee('Jenis Penilaian')
        ->assertSee('Semua Jenis Penilaian');

    $singleTypeResponse = $this->actingAs($context['user'])
        ->get(route('assessments.recapByType', $filters))
        ->assertOk()
        ->assertSee('SA')
        ->assertSee('94')
        ->assertSee('86')
        ->assertSee('Semua Jenis Penilaian')
        ->assertSee('Unduh Rekap Excel')
        ->assertSee('Unduh Gradebook Excel')
        ->assertDontSee('SH');

    expect(preg_match_all('/<th[^>]*>\s*Rata-Rata\s*<\/th>/', $singleTypeResponse->getContent()))->toBe(0);

    $allTypesResponse = $this->actingAs($context['user'])
        ->get(route('assessments.recapByType', [
            'classroom_id' => $context['classroom']->id,
            'subject_id' => 'all',
        ]))
        ->assertOk()
        ->assertSee('88.3')
        ->assertSee('86');

    expect(preg_match_all('/<th[^>]*>\s*Rata-Rata\s*<\/th>/', $allTypesResponse->getContent()))->toBe(1);

    Excel::fake();

    $this->actingAs($context['user'])
        ->get(route('assessments.recapByType', $filters + ['export' => 'excel']))
        ->assertOk();

    Excel::assertDownloaded('rekap_jenis_kelas_'.$context['classroom']->id.'.xlsx', function ($export) {
        $sheets = $export->sheets();
        $summaryRows = $sheets[0]->array();
        $detailRowsBySubject = [];
        foreach (array_slice($sheets, 1) as $sheet) {
            $detailRowsBySubject[$sheet->title()] = $sheet->array();
        }
        $mathematicsRows = $detailRowsBySubject['Matematika'] ?? [];
        $languageRows = $detailRowsBySubject['Bahasa Indonesia'] ?? [];

        return count($sheets) === 3
            && isset($detailRowsBySubject['Matematika'], $detailRowsBySubject['Bahasa Indonesia'])
            && in_array('Matematika', $summaryRows[0], true)
            && in_array('Bahasa Indonesia', $summaryRows[0], true)
            && in_array('Sumatif Akhir', $mathematicsRows[0], true)
            && in_array('Sumatif Akhir', $languageRows[0], true)
            && in_array(94, $summaryRows[1])
            && in_array(86, $summaryRows[1])
            && in_array(94, $mathematicsRows[1])
            && in_array(86, $languageRows[1])
            && ! in_array('Sumatif Harian', $mathematicsRows[0], true);
    });
});

test('teachers can export gradebook detail with the selected subject and assessment type filters', function () {
    $context = createAssessmentMetadataContext();
    $assessment = Assessment::create([
        'school_id' => $context['school']->id,
        'academic_year_id' => $context['year']->id,
        'classroom_id' => $context['classroom']->id,
        'subject_id' => $context['subjects'][0]->id,
        'employee_id' => $context['employee']->id,
        'assessment_type_id' => $context['types'][1]->id,
        'keterangan' => 'Sumatif akhir bab 1',
        'tanggal' => '2026-10-11',
    ]);
    AssessmentScore::create([
        'assessment_id' => $assessment->id,
        'student_id' => $context['student']->id,
        'score' => 94,
    ]);

    $this->actingAs($context['user'])
        ->get(route('assessments.recap', [
            'classroom_id' => $context['classroom']->id,
            'subject_id' => 'all',
            'assessment_type_id' => $context['types'][1]->id,
        ]))
        ->assertOk()
        ->assertSee('Unduh Excel');

    Excel::fake();

    $this->actingAs($context['user'])
        ->get(route('assessments.recap', [
            'classroom_id' => $context['classroom']->id,
            'subject_id' => 'all',
            'assessment_type_id' => $context['types'][1]->id,
            'export' => 'excel',
        ]))
        ->assertOk();

    Excel::assertDownloaded('gradebook_kelas_'.$context['classroom']->id.'.xlsx', function ($export) {
        $rows = $export->array();

        return in_array('Matematika - SA (11/10/2026)', $rows[0], true)
            && in_array(94, $rows[1])
            && ! in_array('SH (10/10/2026)', $rows[0], true);
    });
});

test('assessment recap exports produce valid xlsx workbooks', function () {
    $detailExport = new AssessmentDetailExport(collect(), collect(), [], true);
    $recapExport = new AssessmentTypeRecapExport(collect(), collect(), [], [], []);

    expect(substr(Excel::raw($detailExport, ExcelWriter::XLSX), 0, 2))->toBe('PK')
        ->and(substr(Excel::raw($recapExport, ExcelWriter::XLSX), 0, 2))->toBe('PK');
});

test('all-subject recap workbook averages only subjects with multiple assessment types', function () {
    $student = new Student;
    $student->id = 17;
    $student->nama_lengkap = 'Ayu';

    $secondStudent = new Student;
    $secondStudent->id = 18;
    $secondStudent->nama_lengkap = 'Budi';

    $mathematics = new Subject;
    $mathematics->id = 4;
    $mathematics->nama_mapel = 'Matematika';

    $language = new Subject;
    $language->id = 8;
    $language->nama_mapel = 'Bahasa Indonesia';

    $dailyType = new AssessmentType;
    $dailyType->id = 2;
    $dailyType->nama = 'Harian';
    $dailyType->bobot = 2;

    $finalType = new AssessmentType;
    $finalType->id = 3;
    $finalType->nama = 'Sumatif';
    $finalType->bobot = 1;

    $export = new AssessmentTypeRecapExport(
        collect([$student, $secondStudent]),
        collect([$mathematics, $language]),
        [
            $mathematics->id => [$dailyType->id => $dailyType, $finalType->id => $finalType],
            $language->id => [$finalType->id => $finalType],
        ],
        [
            $student->id => [
                $mathematics->id => [$dailyType->id => 80, $finalType->id => 92],
                $language->id => [$finalType->id => 86],
            ],
            $secondStudent->id => [
                $mathematics->id => [$dailyType->id => 70, $finalType->id => 80],
                $language->id => [$finalType->id => 80],
            ],
        ],
        [
            $student->id => [
                $mathematics->id => 84,
                $language->id => 86,
            ],
            $secondStudent->id => [
                $mathematics->id => 75,
                $language->id => 80,
            ],
        ],
        true
    );
    $temporaryFile = tempnam(sys_get_temp_dir(), 'assessment-recap-');
    file_put_contents($temporaryFile, Excel::raw($export, ExcelWriter::XLSX));

    try {
        $workbook = IOFactory::createReader('Xlsx')->load($temporaryFile);
        $summarySheet = $workbook->getSheet(0);
        $mathematicsSheet = $workbook->getSheet(1);
        $languageSheet = $workbook->getSheet(2);

        expect($workbook->getSheetNames())
            ->toBe(['Rekap Nilai', 'Matematika', 'Bahasa Indonesia'])
            ->and($summarySheet->getCell('D2')->getValue())
            ->toBe(84)
            ->and($summarySheet->getCell('F2')->getValue())
            ->toBe(170.0)
            ->and($summarySheet->getCell('G2')->getValue())
            ->toBe(85.0)
            ->and($summarySheet->getCell('B2')->getValue())
            ->toBe(1)
            ->and($summarySheet->getCell('C3')->getValue())
            ->toBe('Budi')
            ->and($summarySheet->getCell('B3')->getValue())
            ->toBe(2)
            ->and($summarySheet->getCell('F3')->getValue())
            ->toBe(155.0)
            ->and($summarySheet->getCell('G3')->getValue())
            ->toBe(77.5)
            ->and($mathematicsSheet->getCell('E2')->getValue())
            ->toBe('=IFERROR((C2*2+D2*1)/SUM(IF(ISNUMBER(C2),2,0),IF(ISNUMBER(D2),1,0)),"")')
            ->and($languageSheet->getCell('C1')->getValue())
            ->toBe('Sumatif')
            ->and($languageSheet->getCell('C2')->getValue())
            ->toBe(86);

        $workbook->disconnectWorksheets();
    } finally {
        unlink($temporaryFile);
    }
});

test('teachers can filter assessment history by subject and assessment type together', function () {
    $context = createAssessmentMetadataContext();
    $matchingAssessment = Assessment::create([
        'school_id' => $context['school']->id,
        'academic_year_id' => $context['year']->id,
        'classroom_id' => $context['classroom']->id,
        'subject_id' => $context['subjects'][0]->id,
        'employee_id' => $context['employee']->id,
        'assessment_type_id' => $context['types'][1]->id,
        'keterangan' => 'Nilai Matematika akhir',
        'tanggal' => '2026-10-11',
    ]);
    Assessment::create([
        'school_id' => $context['school']->id,
        'academic_year_id' => $context['year']->id,
        'classroom_id' => $context['classroom']->id,
        'subject_id' => $context['subjects'][1]->id,
        'employee_id' => $context['employee']->id,
        'assessment_type_id' => $context['types'][1]->id,
        'keterangan' => 'Nilai Bahasa akhir',
        'tanggal' => '2026-10-12',
    ]);

    $this->actingAs($context['user'])
        ->get(route('assessments.index', [
            'subject_id' => $context['subjects'][0]->id,
            'assessment_type_id' => $context['types'][1]->id,
        ]))
        ->assertOk()
        ->assertSee('Nilai Matematika akhir')
        ->assertDontSee('Bab 1')
        ->assertDontSee('Nilai Bahasa akhir')
        ->assertSee('name="subject_id"', false)
        ->assertSee('name="assessment_type_id"', false)
        ->assertSee('Hapus Filter');

    $this->actingAs($context['user'])
        ->get(route('assessments.index', [
            'subject_id' => $context['subjects'][1]->id,
            'assessment_type_id' => $context['types'][0]->id,
        ]))
        ->assertOk()
        ->assertSee('Tidak ada penilaian yang sesuai dengan filter.')
        ->assertSee(route('assessments.index'));

    $this->assertDatabaseHas('assessments', ['id' => $matchingAssessment->id]);
});

test('teachers can publish assessments for students and students only see published results on their dashboard', function () {
    $context = createAssessmentMetadataContext();
    $studentUser = User::factory()->create(['school_id' => $context['school']->id]);
    $studentUser->assignRole(Role::firstOrCreate(['name' => 'siswa', 'guard_name' => 'web']));
    $student = Student::create([
        'school_id' => $context['school']->id,
        'user_id' => $studentUser->id,
        'nama_lengkap' => 'Ayu',
        'jenis_kelamin' => 'P',
    ]);
    $context['classroom']->students()->attach($student->id);
    AssessmentScore::create([
        'assessment_id' => $context['assessment']->id,
        'student_id' => $student->id,
        'score' => 82.5,
    ]);
    $observation = Assessment::create([
        'school_id' => $context['school']->id,
        'academic_year_id' => $context['year']->id,
        'classroom_id' => $context['classroom']->id,
        'subject_id' => $context['subjects'][0]->id,
        'employee_id' => $context['employee']->id,
        'assessment_type_id' => $context['types'][0]->id,
        'format' => 'non-tes',
        'scale' => 4,
        'keterangan' => 'Observasi sikap',
        'tanggal' => '2026-10-11',
    ]);
    $criterion = AssessmentCriterion::create([
        'assessment_id' => $observation->id,
        'descriptor' => 'Bekerja sama',
    ]);
    AssessmentCriteriaScore::create([
        'assessment_id' => $observation->id,
        'assessment_criterion_id' => $criterion->id,
        'student_id' => $student->id,
        'score' => 3.2,
    ]);

    $this->assertDatabaseHas('assessments', [
        'id' => $context['assessment']->id,
        'is_visible_to_students' => false,
    ]);

    $this->actingAs($studentUser)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee('Bab 1');

    $this->actingAs($context['user'])
        ->patch(route('assessments.toggle-student-visibility', $context['assessment']))
        ->assertRedirect(route('assessments.index'))
        ->assertSessionHas('success', 'Penilaian kini dapat dilihat peserta didik.');

    $this->assertDatabaseHas('assessments', [
        'id' => $context['assessment']->id,
        'is_visible_to_students' => true,
    ]);

    $this->actingAs($studentUser)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Bab 1')
        ->assertSee('82.5')
        ->assertSee('<table', false)
        ->assertSee('Mata Pelajaran')
        ->assertSee('Tanggal')
        ->assertSee('Hasil');

    $this->actingAs($context['user'])
        ->patchJson(route('assessments.toggle-student-visibility', $observation))
        ->assertOk()
        ->assertJson([
            'status' => 'success',
            'message' => 'Penilaian kini dapat dilihat peserta didik.',
            'is_visible_to_students' => true,
        ]);

    $this->actingAs($studentUser)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Observasi sikap')
        ->assertSee('Baik');

    $this->actingAs($context['user'])
        ->patch(route('assessments.toggle-student-visibility', $context['assessment']))
        ->assertSessionHas('success', 'Penilaian disembunyikan dari peserta didik.');

    $this->actingAs($studentUser)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee('Bab 1');
});

test('student dashboard shows three latest shared assessments and full history has its own menu page', function () {
    $context = createAssessmentMetadataContext();
    $studentUser = User::factory()->create(['school_id' => $context['school']->id]);
    $studentUser->assignRole(Role::firstOrCreate(['name' => 'siswa', 'guard_name' => 'web']));
    $student = Student::create([
        'school_id' => $context['school']->id,
        'user_id' => $studentUser->id,
        'nama_lengkap' => 'Ayu',
        'jenis_kelamin' => 'P',
    ]);
    $context['classroom']->students()->attach($student->id);

    foreach (range(1, 4) as $number) {
        $assessment = Assessment::create([
            'school_id' => $context['school']->id,
            'academic_year_id' => $context['year']->id,
            'classroom_id' => $context['classroom']->id,
            'subject_id' => $context['subjects'][0]->id,
            'employee_id' => $context['employee']->id,
            'assessment_type_id' => $context['types'][0]->id,
            'keterangan' => 'Penilaian Tambahan '.$number,
            'tanggal' => '2026-10-'.(10 + $number),
            'is_visible_to_students' => true,
        ]);
        AssessmentScore::create([
            'assessment_id' => $assessment->id,
            'student_id' => $student->id,
            'score' => 60 + $number,
        ]);
    }

    $this->actingAs($studentUser)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee(route('student-assessments.index'))
        ->assertSee('Penilaian Saya')
        ->assertSee('Penilaian Tambahan 2')
        ->assertSee('Penilaian Tambahan 3')
        ->assertSee('Penilaian Tambahan 4')
        ->assertDontSee('Penilaian Tambahan 1')
        ->assertDontSee('KBM & Kesiswaan', false);

    $this->actingAs($studentUser)
        ->get(route('student-assessments.index'))
        ->assertOk()
        ->assertSee('Penilaian Saya')
        ->assertSee('Penilaian Tambahan 1')
        ->assertSee('Penilaian Tambahan 2')
        ->assertSee('Penilaian Tambahan 3')
        ->assertSee('Penilaian Tambahan 4');

    $this->actingAs($context['user'])
        ->get(route('student-assessments.index'))
        ->assertForbidden();
});

test('teachers cannot update another teacher assessment or use unassigned subjects and other school types', function () {
    $context = createAssessmentMetadataContext();
    $otherUser = User::factory()->create(['school_id' => $context['school']->id]);
    $otherUser->assignRole(Role::firstOrCreate(['name' => 'guru', 'guard_name' => 'web']));
    Employee::create([
        'school_id' => $context['school']->id,
        'user_id' => $otherUser->id,
        'kategori_pegawai' => 'guru',
        'nama_lengkap' => 'Guru Lain',
        'jenis_kelamin' => 'P',
    ]);
    $otherSchool = School::create(['nama_sekolah' => 'Sekolah Lain']);
    $otherSchoolType = AssessmentType::create([
        'school_id' => $otherSchool->id,
        'nama' => 'Sumatif Sekolah Lain',
        'singkatan' => 'SL',
    ]);
    $unassignedSubject = Subject::create([
        'school_id' => $context['school']->id,
        'tingkat' => 4,
        'nama_mapel' => 'IPA Tingkat 4',
        'kkm' => 75,
        'pengampu' => 'guru_kelas',
    ]);

    $this->actingAs($otherUser)
        ->get(route('assessments.edit', $context['assessment']))
        ->assertForbidden();

    $this->actingAs($otherUser)
        ->patch(route('assessments.toggle-student-visibility', $context['assessment']))
        ->assertForbidden();

    $this->actingAs($context['user'])
        ->put(route('assessments.update', $context['assessment']), [
            'subject_id' => $unassignedSubject->id,
            'assessment_type_id' => $otherSchoolType->id,
            'keterangan' => 'Perubahan tidak valid',
        ])
        ->assertSessionHasErrors(['subject_id', 'assessment_type_id']);

    $this->assertDatabaseHas('assessments', [
        'id' => $context['assessment']->id,
        'subject_id' => $context['subjects'][0]->id,
        'assessment_type_id' => $context['types'][0]->id,
        'keterangan' => 'Bab 1',
    ]);
});
