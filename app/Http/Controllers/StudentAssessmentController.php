<?php

namespace App\Http\Controllers;

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Services\StudentAssessmentService;
use Illuminate\Contracts\View\View;

class StudentAssessmentController extends Controller
{
    public function index(StudentAssessmentService $studentAssessmentService): View
    {
        $user = auth()->user();
        $student = $user->student;
        abort_unless($student && (int) $student->school_id === (int) $user->school_id, 403);

        $activeYear = AcademicYear::where('school_id', $user->school_id)
            ->where('is_active', true)
            ->first() ?? AcademicYear::where('school_id', $user->school_id)->latest()->first();
        $academicYearId = $activeYear->id ?? 0;

        $classroom = Classroom::where('school_id', $user->school_id)
            ->where('academic_year_id', $academicYearId)
            ->whereHas('students', fn ($query) => $query->where('students.id', $student->id))
            ->first();

        $assessments = $studentAssessmentService
            ->queryFor($student, $classroom, $academicYearId)
            ->paginate(12)
            ->withQueryString();
        $assessments->setCollection(
            $studentAssessmentService->withResults($assessments->getCollection(), $student)
        );

        return view('student-assessments.index', compact('activeYear', 'assessments', 'classroom'));
    }
}
