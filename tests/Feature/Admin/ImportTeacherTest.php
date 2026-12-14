<?php

namespace Tests\Feature\Admin;

use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImportTeacherTest extends TestCase
{
    use RefreshDatabase;

    private const HEADER = "Kode Guru;Nama;Nama Arab;Jenis Kelamin;Tempat Lahir;Tanggal Lahir;No HP;Email;Alamat;Status\n";

    public function test_import_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('admin.teachers.import'))
            ->assertOk()
            ->assertSee('Import Data Guru');
    }

    public function test_template_can_be_downloaded(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('admin.teachers.import-template'));

        $response->assertOk();
        $response->assertHeader('content-disposition', 'attachment; filename=template-import-guru.csv');
    }

    public function test_valid_rows_can_be_previewed_and_saved_without_account(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();

        $csv = self::HEADER
            . "G001;Ustadz Ahmad Fauzi;;L;Kediri;10/04/1990;081234567890;ahmad@example.com;Jl. A;Aktif\n"
            . ";Ustadz Tanpa Kode;;P;Malang;21/09/1992;081298765432;siti@example.com;Jl. B;Nonaktif\n";

        $this->actingAs($user)
            ->post(route('admin.teachers.import-preview'), [
                'import_file' => UploadedFile::fake()->createWithContent('teachers.csv', $csv),
            ])
            ->assertOk()
            ->assertSee('Ustadz Ahmad Fauzi')
            ->assertSee('Kediri')
            ->assertSee('10/04/1990')
            ->assertSee('Laki-laki')
            ->assertSee('081234567890')
            ->assertSee('ahmad@example.com')
            ->assertSee('2 baris siap disimpan');

        $this->actingAs($user)
            ->post(route('admin.teachers.import-store'))
            ->assertRedirect(route('admin.teachers.index'));

        $this->assertDatabaseCount('teachers', 2);
        $this->assertDatabaseCount('users', 1);

        $teacher = Teacher::where('teacher_code', 'G001')->firstOrFail();
        $this->assertSame('Ustadz Ahmad Fauzi', $teacher->name);
        $this->assertSame('male', $teacher->gender);
        $this->assertSame('1990-04-10', $teacher->birth_date->format('Y-m-d'));
        $this->assertSame('active', $teacher->status);
        $this->assertNull($teacher->user_id);

        $this->assertDatabaseHas('teachers', ['teacher_code' => null, 'name' => 'Ustadz Tanpa Kode', 'status' => 'inactive']);
    }

    public function test_duplicate_and_invalid_rows_are_skipped(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();

        Teacher::create([
            'teacher_code' => 'G001',
            'name' => 'Guru Lama',
            'status' => 'active',
        ]);

        $csv = self::HEADER
            . "G001;Guru Baru;;L;;;;;;\n"
            . ";;;L;;;;;;\n"
            . "G003;Guru Valid;;P;;;;;;\n"
            . "G003;Guru Duplikat;;L;;;;;;\n";

        $this->actingAs($user)
            ->post(route('admin.teachers.import-preview'), [
                'import_file' => UploadedFile::fake()->createWithContent('teachers.csv', $csv),
            ])
            ->assertOk()
            ->assertSee('Kode guru sudah terdaftar')
            ->assertSee('Kode guru duplikat di dalam file')
            ->assertSee('1 baris siap disimpan');

        $this->actingAs($user)
            ->post(route('admin.teachers.import-store'))
            ->assertRedirect(route('admin.teachers.index'))
            ->assertSessionHas('warning_details');

        $this->assertDatabaseCount('teachers', 2);
        $this->assertDatabaseCount('users', 1);
        $this->assertSame('Guru Lama', Teacher::where('teacher_code', 'G001')->firstOrFail()->name);
        $this->assertDatabaseHas('teachers', ['teacher_code' => 'G003', 'name' => 'Guru Valid']);
        $this->assertDatabaseMissing('teachers', ['teacher_code' => 'G003', 'name' => 'Guru Duplikat']);
    }
}
