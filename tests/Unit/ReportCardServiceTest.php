<?php

namespace Tests\Unit;

use App\Models\AcademicYear;
use App\Models\Grade;
use App\Models\Level;
use App\Models\SchoolClass;
use App\Models\Semester;
use App\Models\Student;
use App\Models\StudentClassEnrollment;
use App\Models\Subject;
use App\Models\Teacher;
use App\Models\TeacherJournal;
use App\Models\TeachingAssignment;
use App\Models\User;
use App\Services\ReportCardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportCardServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_deduplicates_subject_rows_by_subject_id(): void
    {
        [$student, $enrollment, $subject] = $this->seedBaseData();

        $teacherA = $this->createTeacher('Guru A');
        $teacherB = $this->createTeacher('Guru B');

        $taA = TeachingAssignment::create([
            'teacher_id' => $teacherA->id,
            'subject_id' => $subject->id,
            'school_class_id' => $enrollment->school_class_id,
            'academic_year_id' => $enrollment->academic_year_id,
            'semester_id' => $enrollment->semester_id,
        ]);

        $taB = TeachingAssignment::create([
            'teacher_id' => $teacherB->id,
            'subject_id' => $subject->id,
            'school_class_id' => $enrollment->school_class_id,
            'academic_year_id' => $enrollment->academic_year_id,
            'semester_id' => $enrollment->semester_id,
        ]);

        Grade::create([
            'student_id' => $student->id,
            'teaching_assignment_id' => $taA->id,
            'entered_by' => $teacherA->user_id,
            'score' => 70,
            'status' => 'submitted',
            'submitted_at' => now()->subDay(),
        ]);

        Grade::create([
            'student_id' => $student->id,
            'teaching_assignment_id' => $taB->id,
            'entered_by' => $teacherB->user_id,
            'score' => 90,
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);

        $report = app(ReportCardService::class)->build($student->fresh(), $enrollment->fresh());

        $this->assertCount(1, $report['subjectRows']);
        $this->assertSame('90', $report['subjectRows'][0]['exam_score']);
        $this->assertSame('Guru B', $report['subjectRows'][0]['teacher_name']);
    }

    public function test_daily_score_uses_average_of_submitted_journals(): void
    {
        [$student, $enrollment, $subject] = $this->seedBaseData();

        $teacher = $this->createTeacher('Guru A');

        $assignment = TeachingAssignment::create([
            'teacher_id' => $teacher->id,
            'subject_id' => $subject->id,
            'school_class_id' => $enrollment->school_class_id,
            'academic_year_id' => $enrollment->academic_year_id,
            'semester_id' => $enrollment->semester_id,
        ]);

        foreach ([80, 67] as $score) {
            TeacherJournal::create([
                'journal_date' => '2026-01-01',
                'teacher_id' => $teacher->id,
                'teaching_assignment_id' => $assignment->id,
                'school_class_id' => $enrollment->school_class_id,
                'academic_year_id' => $enrollment->academic_year_id,
                'semester_id' => $enrollment->semester_id,
                'journal_type' => 'nilai_harian',
                'student_id' => $student->id,
                'daily_score' => $score,
                'status' => 'submitted',
                'created_by' => $teacher->user_id,
            ]);
        }

        $report = app(ReportCardService::class)->build($student->fresh(), $enrollment->fresh());

        $this->assertCount(1, $report['subjectRows']);
        $this->assertSame('74', $report['subjectRows'][0]['daily_score']);
        $this->assertSame('73.50', $report['subjectRows'][0]['final_score']);
    }

    public function test_rank_uses_deduplicated_final_scores(): void
    {
        [$studentA, $enrollmentA, $subject] = $this->seedBaseData();
        $studentB = Student::create([
            'nis' => '1002',
            'name' => 'Santri B',
            'status' => 'active',
        ]);

        StudentClassEnrollment::create([
            'student_id' => $studentB->id,
            'school_class_id' => $enrollmentA->school_class_id,
            'academic_year_id' => $enrollmentA->academic_year_id,
            'semester_id' => $enrollmentA->semester_id,
            'enrollment_status' => 'active',
            'is_active' => true,
        ]);

        $teacherA = $this->createTeacher('Guru A');
        $teacherB = $this->createTeacher('Guru B');

        $taA = TeachingAssignment::create([
            'teacher_id' => $teacherA->id,
            'subject_id' => $subject->id,
            'school_class_id' => $enrollmentA->school_class_id,
            'academic_year_id' => $enrollmentA->academic_year_id,
            'semester_id' => $enrollmentA->semester_id,
        ]);

        $taB = TeachingAssignment::create([
            'teacher_id' => $teacherB->id,
            'subject_id' => $subject->id,
            'school_class_id' => $enrollmentA->school_class_id,
            'academic_year_id' => $enrollmentA->academic_year_id,
            'semester_id' => $enrollmentA->semester_id,
        ]);

        Grade::create([
            'student_id' => $studentA->id,
            'teaching_assignment_id' => $taA->id,
            'entered_by' => $teacherA->user_id,
            'score' => 60,
            'status' => 'submitted',
            'submitted_at' => now()->subDay(),
        ]);
        Grade::create([
            'student_id' => $studentA->id,
            'teaching_assignment_id' => $taB->id,
            'entered_by' => $teacherB->user_id,
            'score' => 95,
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);
        Grade::create([
            'student_id' => $studentB->id,
            'teaching_assignment_id' => $taA->id,
            'entered_by' => $teacherA->user_id,
            'score' => 80,
            'status' => 'submitted',
            'submitted_at' => now(),
        ]);

        $report = app(ReportCardService::class)->build($studentA->fresh(), $enrollmentA->fresh());

        $this->assertSame(1, $report['rank']);
        $this->assertSame('95.00', $report['totalScore']);
    }

    private function seedBaseData(): array
    {
        $level = Level::create(['name' => 'Ibtidaiyah', 'sort_order' => 1, 'status' => 'active']);
        $class = SchoolClass::create([
            'level_id' => $level->id,
            'name' => '1A',
            'code' => '1A',
            'sort_order' => 1,
            'status' => 'active',
        ]);
        $year = AcademicYear::create([
            'name' => '2025/2026',
            'start_date' => '2025-07-01',
            'end_date' => '2026-06-30',
            'is_active' => true,
        ]);
        $semester = Semester::create([
            'academic_year_id' => $year->id,
            'name' => 'Ganjil',
            'is_active' => true,
        ]);
        $subject = Subject::create([
            'name' => 'Fiqih',
            'arabic_name' => 'الفقه',
            'code' => 'FQH',
            'sort_order' => 1,
            'status' => 'active',
        ]);
        $student = Student::create([
            'nis' => '1001',
            'name' => 'Santri A',
            'status' => 'active',
        ]);
        $enrollment = StudentClassEnrollment::create([
            'student_id' => $student->id,
            'school_class_id' => $class->id,
            'academic_year_id' => $year->id,
            'semester_id' => $semester->id,
            'enrollment_status' => 'active',
            'is_active' => true,
        ]);

        return [$student, $enrollment, $subject];
    }

    private function createTeacher(string $name): Teacher
    {
        $user = User::factory()->create(['name' => $name, 'email' => str()->slug($name).'@example.com']);

        return Teacher::create([
            'user_id' => $user->id,
            'name' => $name,
            'status' => 'active',
        ]);
    }
}
