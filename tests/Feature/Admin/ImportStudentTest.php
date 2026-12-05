<?php

namespace Tests\Feature\Admin;

use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImportStudentTest extends TestCase
{
    use RefreshDatabase;

    private const HEADER = "NIS;Nama;Nama Arab;Jenis Kelamin;Tempat Lahir;Tanggal Lahir;Alamat;Nama Ayah;Nama Ibu;Nama Wali;No HP Wali;Status\n";

    public function test_import_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('admin.students.import'))
            ->assertOk()
            ->assertSee('Import Data Santri');
    }

    public function test_template_can_be_downloaded(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('admin.students.import-template'));

        $response->assertOk();
        $response->assertHeader('content-disposition', 'attachment; filename=template-import-santri.csv');
    }

    public function test_valid_rows_can_be_previewed_and_saved(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();

        $csv = self::HEADER
            . "001;Ahmad Zainuddin;;L;Kediri;12/05/2012;Jl. A;Abdullah;Siti Aminah;Abdullah;081234567890;Aktif\n"
            . "002;Siti Aisyah;;P;Malang;03/08/2013;Jl. B;Hasan;Fatimah;Hasan;081298765432;Aktif\n";

        $this->actingAs($user)
            ->post(route('admin.students.import-preview'), [
                'import_file' => UploadedFile::fake()->createWithContent('students.csv', $csv),
            ])
            ->assertOk()
            ->assertSee('Ahmad Zainuddin')
            ->assertSee('Kediri')
            ->assertSee('12/05/2012')
            ->assertSee('Laki-laki')
            ->assertSee('Abdullah')
            ->assertSee('Siti Aminah')
            ->assertSee('081234567890')
            ->assertSee('2 baris siap disimpan');

        $this->actingAs($user)
            ->post(route('admin.students.import-store'))
            ->assertRedirect(route('admin.students.index'));

        $this->assertDatabaseCount('students', 2);

        $student = Student::where('nis', '001')->firstOrFail();
        $this->assertSame('Ahmad Zainuddin', $student->name);
        $this->assertSame('male', $student->gender);
        $this->assertSame('2012-05-12', $student->birth_date->format('Y-m-d'));
        $this->assertSame('active', $student->status);
    }

    public function test_duplicate_and_invalid_rows_are_skipped(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();

        Student::create([
            'nis' => '001',
            'name' => 'Santri Lama',
            'status' => 'active',
        ]);

        $csv = self::HEADER
            . "001;Santri Baru;;L;;;;;;;\n"
            . ";Tanpa NIS;;L;;;;;;;\n"
            . "003;Santri Valid;;P;;;;;;;\n"
            . "003;Santri Duplikat;;L;;;;;;;\n";

        $this->actingAs($user)
            ->post(route('admin.students.import-preview'), [
                'import_file' => UploadedFile::fake()->createWithContent('students.csv', $csv),
            ])
            ->assertOk()
            ->assertSee('NIS sudah terdaftar')
            ->assertSee('NIS duplikat di dalam file')
            ->assertSee('1 baris siap disimpan');

        $this->actingAs($user)
            ->post(route('admin.students.import-store'))
            ->assertRedirect(route('admin.students.index'))
            ->assertSessionHas('warning_details');

        $this->assertDatabaseCount('students', 2);
        $this->assertSame('Santri Lama', Student::where('nis', '001')->firstOrFail()->name);
        $this->assertDatabaseHas('students', ['nis' => '003', 'name' => 'Santri Valid']);
        $this->assertDatabaseMissing('students', ['nis' => '003', 'name' => 'Santri Duplikat']);
    }
}
