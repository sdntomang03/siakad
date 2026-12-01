<?php

namespace App\Http\Controllers;

use App\Models\Classroom;
use Illuminate\Http\Request;

class TeacherStudentController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $employeeId = $user->employee?->id;

        $classrooms = Classroom::query()
            ->with('academicYear')
            ->where('school_id', $user->school_id)
            ->where('homeroom_teacher_id', $employeeId ?? 0)
            ->whereHas('academicYear', fn ($query) => $query->where('is_active', true))
            ->orderBy('tingkat')
            ->orderBy('nama_kelas')
            ->get();

        $classroomId = $request->query('classroom_id');
        $selectedClassroom = $classrooms->first(
            fn (Classroom $classroom) => $classroom->hashid === $classroomId
        );

        abort_if($classroomId && ! $selectedClassroom, 404);

        $students = $selectedClassroom
            ? $selectedClassroom->students()
                ->with('address')
                ->orderBy('nama_lengkap')
                ->get()
            : collect();

        return view('teacher-students.index', compact('classrooms', 'selectedClassroom', 'students'));
    }
}
