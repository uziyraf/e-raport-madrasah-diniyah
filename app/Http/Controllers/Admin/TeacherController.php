<?php

namespace App\Http\Controllers\Admin;

use App\Actions\ImportTeacherAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ImportTeacherRequest;
use App\Http\Requests\Admin\StoreTeacherRequest;
use App\Http\Requests\Admin\UpdateTeacherRequest;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

class TeacherController extends Controller
{
    public function index()
    {
        $teachers = Teacher::with('user')->orderBy('name')->paginate(10);
        return view('admin.teachers.index', compact('teachers'));
    }

    public function importForm()
    {
        return view('admin.teachers.import', ['items' => null]);
    }

    public function importTemplate(ImportTeacherAction $action)
    {
        $headers = ImportTeacherAction::HEADERS;
        $examples = $action->templateExampleRows();

        return response()->streamDownload(function () use ($headers, $examples) {
            $handle = fopen('php://output', 'w');
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, $headers, ';');
            foreach ($examples as $row) {
                fputcsv($handle, $row, ';');
            }
            fclose($handle);
        }, 'template-import-guru.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function importPreview(ImportTeacherRequest $request, ImportTeacherAction $action)
    {
        $path = $request->file('import_file')->store('teacher-imports', 'local');

        $previous = session('teacher_import_path');
        if ($previous && $previous !== $path) {
            Storage::disk('local')->delete($previous);
        }

        session(['teacher_import_path' => $path]);

        $items = $action->parsePath(Storage::disk('local')->path($path));

        return view('admin.teachers.import', compact('items'));
    }

    public function importStore(Request $request, ImportTeacherAction $action)
    {
        $path = session('teacher_import_path');

        if (!$path || !Storage::disk('local')->exists($path)) {
            return redirect()->route('admin.teachers.import')
                ->with('error', 'Sesi import tidak ditemukan. Silakan upload ulang.');
        }

        $items = $action->parsePath(Storage::disk('local')->path($path));
        $result = $action->execute($items);

        Storage::disk('local')->delete($path);
        session()->forget('teacher_import_path');

        $message = "Import selesai: {$result['inserted']} guru ditambahkan.";
        if ($result['skipped'] > 0) {
            $message .= " {$result['skipped']} baris dilewati.";
        }

        $redirect = redirect()->route('admin.teachers.index')->with('success', $message);

        if (!empty($result['warnings'])) {
            $redirect->with('warning_details', $result['warnings']);
        }

        return $redirect;
    }

    public function create()
    {
        $roles = Role::whereIn('name', ['kepala_sekolah', 'wali_kelas', 'guru_fan'])->pluck('name', 'id');
        return view('admin.teachers.create', compact('roles'));
    }

    public function store(StoreTeacherRequest $request)
    {
        $data = $request->validated();
        $userData = $data['account'] ?? null;
        unset($data['account']);

        if ($userData && ($userData['create_account'] ?? false)) {
            $user = User::create([
                'name' => $data['name'],
                'username' => $userData['username'],
                'email' => $data['email'],
                'password' => Hash::make($userData['password']),
                'status' => 'active',
            ]);
            $user->assignRole($userData['role']);
            $data['user_id'] = $user->id;
        }

        if ($request->hasFile('signature')) {
            $data['signature_path'] = $request->file('signature')->store('teacher-signatures', 'public');
        }

        Teacher::create($data);

        return redirect()->route('admin.teachers.index')->with('success', 'Guru berhasil ditambahkan.');
    }

    public function show(Teacher $teacher)
    {
        $teacher->loadMissing(['user', 'homeroomAssignments.schoolClass.level', 'teachingAssignments.subject', 'teachingAssignments.schoolClass.level']);

        $currentHomeroom = $teacher->homeroomAssignments()
            ->whereHas('academicYear', fn($q) => $q->where('is_active', true))
            ->whereHas('semester', fn($q) => $q->where('is_active', true))
            ->with('schoolClass.level', 'academicYear', 'semester')
            ->first();

        $currentTeaching = $teacher->teachingAssignments()
            ->whereHas('academicYear', fn($q) => $q->where('is_active', true))
            ->whereHas('semester', fn($q) => $q->where('is_active', true))
            ->with('subject', 'schoolClass.level')
            ->get();

        return view('admin.teachers.show', compact('teacher', 'currentHomeroom', 'currentTeaching'));
    }

    public function edit(Teacher $teacher)
    {
        $teacher->loadMissing('user');
        $roles = Role::whereIn('name', ['kepala_sekolah', 'wali_kelas', 'guru_fan'])->pluck('name', 'id');
        return view('admin.teachers.edit', compact('teacher', 'roles'));
    }

    public function update(UpdateTeacherRequest $request, Teacher $teacher)
    {
        $data = $request->validated();
        $userData = $data['account'] ?? null;
        unset($data['account']);

        if ($userData && ($userData['create_account'] ?? false)) {
            if ($teacher->user_id) {
                $user = $teacher->user;
                $userUpdateData = [
                    'name' => $data['name'],
                    'username' => $userData['username'],
                    'email' => $data['email'],
                ];
                if (!empty($userData['password'])) {
                    $userUpdateData['password'] = Hash::make($userData['password']);
                }
                $user->update($userUpdateData);
                $user->syncRoles([$userData['role']]);
            } else {
                $user = User::create([
                    'name' => $data['name'],
                    'username' => $userData['username'],
                    'email' => $data['email'],
                    'password' => Hash::make($userData['password']),
                    'status' => 'active',
                ]);
                $user->assignRole($userData['role']);
                $data['user_id'] = $user->id;
            }
        }

        if ($request->hasFile('signature')) {
            if ($teacher->signature_path) {
                Storage::disk('public')->delete($teacher->signature_path);
            }
            $data['signature_path'] = $request->file('signature')->store('teacher-signatures', 'public');
        }

        $teacher->update($data);

        return redirect()->route('admin.teachers.index')->with('success', 'Guru berhasil diperbarui.');
    }

    public function destroy(Teacher $teacher)
    {
        $teacher->update(['status' => 'inactive']);
        return redirect()->route('admin.teachers.index')->with('success', 'Guru berhasil dinonaktifkan.');
    }
}
