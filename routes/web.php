<?php

use App\Http\Controllers\Admin\AcademicYearController;
use App\Http\Controllers\Admin\AttendanceMonitoringController;
use App\Http\Controllers\Admin\GuardianController;
use App\Http\Controllers\Admin\HomeroomAssignmentController;
use App\Http\Controllers\Admin\JadwalPelajaranController;
use App\Http\Controllers\Admin\JournalMonitoringController;
use App\Http\Controllers\Admin\LevelController;
use App\Http\Controllers\Admin\SchoolClassController;
use App\Http\Controllers\Admin\SemesterController;
use App\Http\Controllers\Admin\StudentController;
use App\Http\Controllers\Admin\StudentEnrollmentController;
use App\Http\Controllers\Admin\StudentPlacementController;
use App\Http\Controllers\Admin\StudentPromotionController;
use App\Http\Controllers\Admin\SubjectController;
use App\Http\Controllers\Admin\TeacherController;
use App\Http\Controllers\Admin\TeachingAssignmentController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Homeroom\AttendanceController;
use App\Http\Controllers\Homeroom\AttitudeController;
use App\Http\Controllers\Homeroom\GradeMonitoringController;
use App\Http\Controllers\Homeroom\ReportCardController;
use App\Http\Controllers\LihatJadwalPelajaranController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Teacher\ExportController;
use App\Http\Controllers\Teacher\GradeController;
use App\Http\Controllers\Teacher\JournalController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/admin/dashboard', function () {
        return redirect()->route('dashboard');
    })->name('admin.dashboard');

    Route::get('/kepala-sekolah/dashboard', function () {
        return redirect()->route('dashboard');
    })->name('principal.dashboard');

    Route::get('/wali-kelas/dashboard', function () {
        return redirect()->route('dashboard');
    })->name('homeroom.dashboard');

    Route::get('/guru-fan/dashboard', function () {
        return redirect()->route('dashboard');
    })->name('teacher.dashboard');

    Route::get('/wali-santri/dashboard', [App\Http\Controllers\Guardian\DashboardController::class, 'index'])
        ->name('guardian.dashboard');

    Route::prefix('guru/nilai')->name('teacher.grades.')->group(function () {
        Route::get('/', [GradeController::class, 'index'])->name('index');
        Route::get('/create', [GradeController::class, 'create'])->name('create');
        Route::post('/', [GradeController::class, 'store'])->name('store');
        Route::get('/{teachingAssignment}/edit', [GradeController::class, 'edit'])->name('edit');
        Route::put('/{teachingAssignment}', [GradeController::class, 'update'])->name('update');
    });

    Route::prefix('wali-kelas/nilai')->name('homeroom.grades.')->group(function () {
        Route::get('/', [GradeMonitoringController::class, 'index'])->name('index');
        Route::get('/{teachingAssignment}', [GradeMonitoringController::class, 'show'])->name('show');
        Route::get('/{teachingAssignment}/edit', [GradeMonitoringController::class, 'edit'])->name('edit');
        Route::put('/{teachingAssignment}', [GradeMonitoringController::class, 'update'])->name('update');
    });

    Route::prefix('wali-kelas/absensi')->name('homeroom.attendances.')->group(function () {
        Route::get('/', [AttendanceController::class, 'index'])->name('index');
        Route::get('/create', [AttendanceController::class, 'create'])->name('create');
        Route::post('/', [AttendanceController::class, 'store'])->name('store');
        Route::get('/student/{student}', [AttendanceController::class, 'studentHistory'])->name('student');
        Route::get('/{attendanceSession}', [AttendanceController::class, 'show'])->name('show');
        Route::get('/{attendanceSession}/edit', [AttendanceController::class, 'edit'])->name('edit');
        Route::put('/{attendanceSession}', [AttendanceController::class, 'update'])->name('update');
        Route::delete('/{attendanceSession}', [AttendanceController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('guru/absensi')->name('teacher.attendances.')->group(function () {
        Route::get('/', [App\Http\Controllers\Teacher\AttendanceController::class, 'index'])->name('index');
        Route::get('/create', [App\Http\Controllers\Teacher\AttendanceController::class, 'create'])->name('create');
        Route::post('/', [App\Http\Controllers\Teacher\AttendanceController::class, 'store'])->name('store');
        Route::get('/student/{student}', [App\Http\Controllers\Teacher\AttendanceController::class, 'studentHistory'])->name('student');
        Route::get('/{attendanceSession}', [App\Http\Controllers\Teacher\AttendanceController::class, 'show'])->name('show');
        Route::get('/{attendanceSession}/edit', [App\Http\Controllers\Teacher\AttendanceController::class, 'edit'])->name('edit');
        Route::put('/{attendanceSession}', [App\Http\Controllers\Teacher\AttendanceController::class, 'update'])->name('update');
        Route::delete('/{attendanceSession}', [App\Http\Controllers\Teacher\AttendanceController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('guru/exports')->name('teacher.exports.')->group(function () {
        Route::get('/', [ExportController::class, 'index'])->name('index');
        Route::get('/attendances', [ExportController::class, 'attendances'])->name('attendances');
        Route::get('/grades', [ExportController::class, 'grades'])->name('grades');
        Route::get('/journals', [ExportController::class, 'journals'])->name('journals');
    });

    Route::prefix('wali-kelas/exports')->name('homeroom.exports.')->group(function () {
        Route::get('/', [App\Http\Controllers\Homeroom\ExportController::class, 'index'])->name('index');
        Route::get('/students', [App\Http\Controllers\Homeroom\ExportController::class, 'students'])->name('students');
        Route::get('/attendances', [App\Http\Controllers\Homeroom\ExportController::class, 'attendances'])->name('attendances');
        Route::get('/grades', [App\Http\Controllers\Homeroom\ExportController::class, 'grades'])->name('grades');
        Route::get('/attitudes', [App\Http\Controllers\Homeroom\ExportController::class, 'attitudes'])->name('attitudes');
        Route::get('/journals', [App\Http\Controllers\Homeroom\ExportController::class, 'journals'])->name('journals');
    });

    Route::prefix('wali-kelas/raport')->name('homeroom.report-cards.')->group(function () {
        Route::get('/', [ReportCardController::class, 'index'])->name('index');
        Route::get('/{student}', [ReportCardController::class, 'show'])->name('show');
        Route::get('/{student}/download', [ReportCardController::class, 'download'])->name('download');
    });

    Route::prefix('wali-kelas/sikap')->name('homeroom.attitudes.')->group(function () {
        Route::get('/', [AttitudeController::class, 'index'])->name('index');
        Route::get('/{student}/edit', [AttitudeController::class, 'edit'])->name('edit');
        Route::put('/{student}', [AttitudeController::class, 'update'])->name('update');
    });

    Route::prefix('guru/jurnal')->name('teacher.journals.')->group(function () {
        Route::get('/', [JournalController::class, 'index'])->name('index');
        Route::post('/', [JournalController::class, 'store'])->name('store');
        Route::get('/{journalType}/santri', [JournalController::class, 'students'])->name('students');
        Route::get('/{journalType}/santri/{student}/create', [JournalController::class, 'create'])->name('create');
        Route::get('/{journalType}/santri/{student}', [JournalController::class, 'studentJournal'])->name('student');
        Route::get('/{teacherJournal}', [JournalController::class, 'show'])->name('show');
        Route::get('/{teacherJournal}/edit', [JournalController::class, 'edit'])->name('edit');
        Route::put('/{teacherJournal}', [JournalController::class, 'update'])->name('update');
        Route::delete('/{teacherJournal}', [JournalController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('wali-kelas/jurnal')->name('homeroom.journals.')->group(function () {
        Route::get('/', [App\Http\Controllers\Homeroom\JournalController::class, 'index'])->name('index');
        Route::post('/', [App\Http\Controllers\Homeroom\JournalController::class, 'store'])->name('store');
        Route::get('/{journalType}/santri', [App\Http\Controllers\Homeroom\JournalController::class, 'students'])->name('students');
        Route::get('/{journalType}/santri/{student}/create', [App\Http\Controllers\Homeroom\JournalController::class, 'create'])->name('create');
        Route::get('/{journalType}/santri/{student}', [App\Http\Controllers\Homeroom\JournalController::class, 'studentJournal'])->name('student');
        Route::get('/{teacherJournal}', [App\Http\Controllers\Homeroom\JournalController::class, 'show'])->name('show');
        Route::get('/{teacherJournal}/edit', [App\Http\Controllers\Homeroom\JournalController::class, 'edit'])->name('edit');
        Route::put('/{teacherJournal}', [App\Http\Controllers\Homeroom\JournalController::class, 'update'])->name('update');
        Route::delete('/{teacherJournal}', [App\Http\Controllers\Homeroom\JournalController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::resource('levels', LevelController::class);
        Route::resource('school-classes', SchoolClassController::class);
        Route::resource('subjects', SubjectController::class);
        Route::resource('academic-years', AcademicYearController::class);
        Route::resource('semesters', SemesterController::class);
        Route::get('teachers/import', [TeacherController::class, 'importForm'])->name('teachers.import');
        Route::get('teachers/import/template', [TeacherController::class, 'importTemplate'])->name('teachers.import-template');
        Route::post('teachers/import/preview', [TeacherController::class, 'importPreview'])->name('teachers.import-preview');
        Route::post('teachers/import', [TeacherController::class, 'importStore'])->name('teachers.import-store');
        Route::resource('teachers', TeacherController::class);
        Route::get('students/import', [StudentController::class, 'importForm'])->name('students.import');
        Route::get('students/import/template', [StudentController::class, 'importTemplate'])->name('students.import-template');
        Route::post('students/import/preview', [StudentController::class, 'importPreview'])->name('students.import-preview');
        Route::post('students/import', [StudentController::class, 'importStore'])->name('students.import-store');
        Route::resource('students', StudentController::class);
        Route::resource('student-enrollments', StudentEnrollmentController::class);
        Route::resource('homeroom-assignments', HomeroomAssignmentController::class);
        Route::resource('teaching-assignments', TeachingAssignmentController::class);
        Route::get('grades', [App\Http\Controllers\Admin\GradeMonitoringController::class, 'index'])->name('grades.index');
        Route::prefix('journals')->name('journals.')->group(function () {
            Route::get('/', [JournalMonitoringController::class, 'index'])->name('index');
            Route::get('/kelas/{schoolClass}', [JournalMonitoringController::class, 'classDetail'])->name('class');
            Route::get('/kelas/{schoolClass}/{journalType}', [JournalMonitoringController::class, 'typeStudents'])->name('type');
            Route::get('/kelas/{schoolClass}/{journalType}/{student}', [JournalMonitoringController::class, 'studentHistory'])->name('student');
            Route::get('/{teacherJournal}', [JournalMonitoringController::class, 'show'])->name('show')->whereNumber('teacherJournal');
        });
        Route::prefix('raport')->name('report-cards.')->group(function () {
            Route::get('/', [App\Http\Controllers\Admin\ReportCardController::class, 'index'])->name('index');
            Route::get('/{student}', [App\Http\Controllers\Admin\ReportCardController::class, 'show'])->name('show');
            Route::get('/{student}/download', [App\Http\Controllers\Admin\ReportCardController::class, 'download'])->name('download');
        });
        Route::prefix('absensi')->name('attendances.')->group(function () {
            Route::get('/', [AttendanceMonitoringController::class, 'index'])->name('index');
            Route::get('/kelas/{schoolClass}', [AttendanceMonitoringController::class, 'classDetail'])->name('class');
            Route::get('/kelas/{schoolClass}/homeroom', [AttendanceMonitoringController::class, 'homeroom'])->name('homeroom');
            Route::get('/kelas/{schoolClass}/teaching/{teachingAssignment}', [AttendanceMonitoringController::class, 'teaching'])->name('teaching');
            Route::get('/kelas/{schoolClass}/student/{student}', [AttendanceMonitoringController::class, 'student'])->name('student');
        });
        Route::resource('guardians', GuardianController::class);
        Route::prefix('exports')->name('exports.')->group(function () {
            Route::get('/', [App\Http\Controllers\Admin\ExportController::class, 'index'])->name('index');
            Route::get('/students', [App\Http\Controllers\Admin\ExportController::class, 'students'])->name('students');
            Route::get('/teachers', [App\Http\Controllers\Admin\ExportController::class, 'teachers'])->name('teachers');
            Route::get('/guardians', [App\Http\Controllers\Admin\ExportController::class, 'guardians'])->name('guardians');
            Route::get('/attendances', [App\Http\Controllers\Admin\ExportController::class, 'attendances'])->name('attendances');
            Route::get('/grades', [App\Http\Controllers\Admin\ExportController::class, 'grades'])->name('grades');
            Route::get('/attitudes', [App\Http\Controllers\Admin\ExportController::class, 'attitudes'])->name('attitudes');
            Route::get('/journals', [App\Http\Controllers\Admin\ExportController::class, 'journals'])->name('journals');
        });

        Route::prefix('promotions')->name('promotions.')->group(function () {
            Route::match(['GET', 'POST'], '/', [StudentPromotionController::class, 'index'])->name('index');
            Route::post('/search', [StudentPromotionController::class, 'search'])->name('search');
            Route::get('/template', [StudentPromotionController::class, 'template'])->name('template');
            Route::post('/preview', [StudentPromotionController::class, 'preview'])->name('preview');
            Route::post('/import-preview', [StudentPromotionController::class, 'importPreview'])->name('import-preview');
            Route::post('/', [StudentPromotionController::class, 'store'])->name('store');
        });

        Route::prefix('penempatan-santri')->name('placements.')->group(function () {
            Route::get('/', [StudentPlacementController::class, 'index'])->name('index');
            Route::post('/add-student', [StudentPlacementController::class, 'addStudent'])->name('add-student');
            Route::post('/remove-student', [StudentPlacementController::class, 'removeStudent'])->name('remove-student');
            Route::post('/clear-students', [StudentPlacementController::class, 'clearStudents'])->name('clear-students');
            Route::post('/store', [StudentPlacementController::class, 'store'])->name('store');
        });

        Route::get('/jadwal-pelajaran/template', [JadwalPelajaranController::class, 'template'])
            ->name('jadwal-pelajaran.template');
        Route::resource('jadwal-pelajaran', JadwalPelajaranController::class)->except(['show']);
    });

    Route::get('/jadwal-pelajaran', [LihatJadwalPelajaranController::class, 'index'])
        ->name('jadwal-pelajaran.index');

    Route::prefix('wali-santri')->name('guardian.')->middleware('role:wali_santri')->group(function () {
        Route::get('/santri', [App\Http\Controllers\Guardian\StudentController::class, 'index'])->name('students.index');
        Route::get('/santri/{student}', [App\Http\Controllers\Guardian\StudentController::class, 'show'])->name('students.show');
        Route::get('/absensi', [App\Http\Controllers\Guardian\AttendanceController::class, 'index'])->name('attendances.index');
    });

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
