<?php

namespace App\Services;

use App\Models\Assessment;
use App\Models\AssessmentCriteriaScore;
use App\Models\Classroom;
use App\Models\Student;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class StudentAssessmentService
{
    public function queryFor(Student $student, ?Classroom $classroom, int $academicYearId): Builder
    {
        return Assessment::where('school_id', $student->school_id)
            ->where('academic_year_id', $academicYearId)
            ->where('classroom_id', $classroom->id ?? 0)
            ->where('is_visible_to_students', true)
            ->with([
                'subject:id,nama_mapel',
                'assessmentType:id,nama',
                'scores' => fn ($query) => $query->where('student_id', $student->id),
            ])
            ->orderByDesc('tanggal')
            ->orderByDesc('id');
    }

    public function withResults(Collection $assessments, Student $student): Collection
    {
        $nonTestAssessmentIds = $assessments
            ->where('format', 'non-tes')
            ->pluck('id');
        $nonTestScores = AssessmentCriteriaScore::where('student_id', $student->id)
            ->whereIn('assessment_id', $nonTestAssessmentIds)
            ->get()
            ->groupBy('assessment_id');

        return $assessments->map(function ($assessment) use ($nonTestScores) {
            if ($assessment->format === 'non-tes') {
                $scores = $nonTestScores->get($assessment->id, collect());
                $average = $scores->isNotEmpty()
                    ? $scores->avg('score') / max($assessment->scale ?? 4, 1) * 100
                    : null;

                $result = match (true) {
                    $average === null => 'Belum dinilai',
                    $average >= 85 => 'Sangat Baik',
                    $average >= 70 => 'Baik',
                    $average >= 55 => 'Cukup',
                    default => 'Perlu Bimbingan',
                };
            } else {
                $result = $assessment->scores->first()->score ?? 'Belum dinilai';
            }

            return [
                'assessment' => $assessment,
                'result' => $result,
            ];
        });
    }
}
