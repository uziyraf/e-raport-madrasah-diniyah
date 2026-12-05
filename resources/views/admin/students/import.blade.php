<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-bold text-teal-950">Import Data Santri</h2>
    </x-slot>

    <div class="space-y-5">
        @if (session('error'))
            <div class="rounded-sm bg-red-200 px-4 py-3 text-sm font-medium text-red-950">
                {{ session('error') }}
            </div>
        @endif

        <div class="rounded-lg bg-white p-6 shadow-[0px_1px_2px_0px_rgba(0,0,0,0.05)] outline outline-1 outline-offset-[-1px] outline-stone-300">
            <div class="flex items-start justify-between gap-4">
                <div class="space-y-2">
                    <h3 class="text-lg font-semibold text-teal-950">Upload CSV dari Google Sheets</h3>
                    <ol class="list-inside list-decimal text-sm text-neutral-600">
                        <li>Download template di samping, lalu buka di Google Sheets.</li>
                        <li>Isi data santri sesuai kolom yang tersedia (NIS dan Nama wajib).</li>
                        <li>Di Google Sheets pilih <span class="font-medium">File &rarr; Download &rarr; CSV</span>.</li>
                        <li>Upload file CSV tersebut di bawah ini, lalu preview sebelum menyimpan.</li>
                    </ol>
                </div>
                <a href="{{ route('admin.students.import-template') }}"
                   class="inline-flex shrink-0 items-center justify-center rounded-sm bg-slate-50 px-4 py-3 text-sm font-medium text-slate-600 outline outline-1 outline-neutral-500 transition hover:bg-slate-100">
                    Download Template CSV
                </a>
            </div>

            @if ($errors->import->any())
                <div class="mt-4 rounded-sm bg-red-200 px-4 py-3 text-sm font-medium text-red-950">
                    <ul class="list-inside list-disc">
                        @foreach ($errors->import->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('admin.students.import-preview') }}" enctype="multipart/form-data" class="mt-6 space-y-4">
                @csrf
                <div>
                    <label for="import_file" class="mb-2 block text-sm font-medium text-neutral-700">File CSV</label>
                    <input type="file" name="import_file" id="import_file" accept=".csv,.txt"
                           class="w-full rounded-sm border border-stone-300 bg-white px-4 py-3 text-sm text-zinc-900 outline-none transition focus:border-teal-950 focus:ring-2 focus:ring-teal-950/10 file:mr-4 file:rounded-sm file:border-0 file:bg-teal-950 file:px-4 file:py-2 file:text-sm file:font-medium file:text-white">
                    <p class="mt-1 text-xs text-neutral-500">Format CSV, pemisah koma atau titik koma, maksimal 2MB.</p>
                </div>
                <div class="flex items-center gap-3">
                    <button type="submit"
                            class="inline-flex items-center justify-center rounded-sm bg-teal-950 px-4 py-3 text-sm font-medium text-white transition hover:bg-emerald-900">
                        Preview Import
                    </button>
                    <a href="{{ route('admin.students.index') }}"
                       class="inline-flex items-center justify-center rounded-sm bg-slate-50 px-4 py-3 text-sm font-medium text-slate-600 outline outline-1 outline-neutral-500 transition hover:bg-slate-100">
                        Batal
                    </a>
                </div>
            </form>
        </div>

        @if ($items !== null)
            @php
                $validCount = $items->where('validation_status', 'valid')->count();
                $warningCount = $items->where('validation_status', 'warning')->count();
                $errorCount = $items->where('validation_status', 'error')->count();
                $importableCount = $items->filter(fn ($item) => $item->can_import)->count();
                $genderLabel = fn ($gender) => match ($gender) {
                    'male' => 'Laki-laki',
                    'female' => 'Perempuan',
                    default => '-',
                };
                $statusLabel = fn ($status) => match ($status) {
                    'active' => 'Aktif',
                    'inactive' => 'Nonaktif',
                    default => '-',
                };
                $birthDateLabel = fn ($date) => $date ? \Illuminate\Support\Carbon::parse($date)->format('d/m/Y') : '-';
            @endphp

            <div class="rounded-lg bg-white p-6 shadow-[0px_1px_2px_0px_rgba(0,0,0,0.05)] outline outline-1 outline-offset-[-1px] outline-stone-300">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-stone-300 pb-4">
                    <h3 class="text-lg font-semibold text-teal-950">Hasil Preview</h3>
                    <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
                        <span class="inline-flex rounded-full bg-emerald-200 px-3 py-1 text-green-950">{{ $validCount }} valid</span>
                        <span class="inline-flex rounded-full bg-yellow-200 px-3 py-1 text-yellow-950">{{ $warningCount }} warning</span>
                        <span class="inline-flex rounded-full bg-red-200 px-3 py-1 text-red-950">{{ $errorCount }} error</span>
                    </div>
                </div>

                <div class="mt-4 overflow-x-auto">
                    <table class="min-w-max divide-y divide-stone-300">
                        <thead>
                            <tr>
                                <th class="border-b border-stone-300 bg-white px-4 py-3 text-left text-sm font-medium text-neutral-700">Baris</th>
                                <th class="border-b border-stone-300 bg-white px-4 py-3 text-left text-sm font-medium text-neutral-700">NIS</th>
                                <th class="border-b border-stone-300 bg-white px-4 py-3 text-left text-sm font-medium text-neutral-700">Nama</th>
                                <th class="border-b border-stone-300 bg-white px-4 py-3 text-left text-sm font-medium text-neutral-700">Nama Arab</th>
                                <th class="border-b border-stone-300 bg-white px-4 py-3 text-left text-sm font-medium text-neutral-700">Jenis Kelamin</th>
                                <th class="border-b border-stone-300 bg-white px-4 py-3 text-left text-sm font-medium text-neutral-700">Tempat Lahir</th>
                                <th class="border-b border-stone-300 bg-white px-4 py-3 text-left text-sm font-medium text-neutral-700">Tanggal Lahir</th>
                                <th class="border-b border-stone-300 bg-white px-4 py-3 text-left text-sm font-medium text-neutral-700">Alamat</th>
                                <th class="border-b border-stone-300 bg-white px-4 py-3 text-left text-sm font-medium text-neutral-700">Nama Ayah</th>
                                <th class="border-b border-stone-300 bg-white px-4 py-3 text-left text-sm font-medium text-neutral-700">Nama Ibu</th>
                                <th class="border-b border-stone-300 bg-white px-4 py-3 text-left text-sm font-medium text-neutral-700">Nama Wali</th>
                                <th class="border-b border-stone-300 bg-white px-4 py-3 text-left text-sm font-medium text-neutral-700">No HP Wali</th>
                                <th class="border-b border-stone-300 bg-white px-4 py-3 text-left text-sm font-medium text-neutral-700">Status Santri</th>
                                <th class="border-b border-stone-300 bg-white px-4 py-3 text-left text-sm font-medium text-neutral-700">Validasi</th>
                                <th class="border-b border-stone-300 bg-white px-4 py-3 text-left text-sm font-medium text-neutral-700">Keterangan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-300">
                            @forelse ($items as $item)
                                @php $data = $item->data; @endphp
                                <tr class="align-top">
                                    <td class="whitespace-nowrap px-4 py-3 text-sm text-zinc-900">{{ $item->line }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-sm text-zinc-900">{{ $data['nis'] !== '' ? $data['nis'] : '-' }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-sm text-zinc-900">{{ $data['name'] !== '' ? $data['name'] : '-' }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-sm text-zinc-900">{{ $data['arabic_name'] ?? '-' }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-sm text-zinc-900">{{ $genderLabel($data['gender']) }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-sm text-zinc-900">{{ $data['birth_place'] ?? '-' }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-sm text-zinc-900">{{ $birthDateLabel($data['birth_date']) }}</td>
                                    <td class="min-w-[16rem] whitespace-normal px-4 py-3 text-sm text-zinc-900">{{ $data['address'] ?? '-' }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-sm text-zinc-900">{{ $data['father_name'] ?? '-' }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-sm text-zinc-900">{{ $data['mother_name'] ?? '-' }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-sm text-zinc-900">{{ $data['guardian_name'] ?? '-' }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-sm text-zinc-900">{{ $data['guardian_phone'] ?? '-' }}</td>
                                    <td class="whitespace-nowrap px-4 py-3 text-sm text-zinc-900">{{ $statusLabel($data['status']) }}</td>
                                    <td class="px-4 py-3">
                                        @if ($item->validation_status === 'valid')
                                            <span class="inline-flex rounded-full bg-emerald-200 px-3 py-1 text-xs font-semibold text-green-950">Valid</span>
                                        @elseif ($item->validation_status === 'warning')
                                            <span class="inline-flex rounded-full bg-yellow-200 px-3 py-1 text-xs font-semibold text-yellow-950">Warning</span>
                                        @else
                                            <span class="inline-flex rounded-full bg-red-200 px-3 py-1 text-xs font-semibold text-red-950">Error</span>
                                        @endif
                                    </td>
                                    <td class="min-w-[12rem] whitespace-normal px-4 py-3 text-sm text-zinc-900">{{ $item->message }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="15" class="px-4 py-8 text-center text-sm text-neutral-500">Tidak ada baris data yang terbaca.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <form method="POST" action="{{ route('admin.students.import-store') }}" class="mt-6 flex items-center justify-between gap-3 border-t border-stone-300 pt-4">
                    @csrf
                    <p class="text-sm text-neutral-600">
                        {{ $importableCount }} baris siap disimpan. Baris warning/error akan dilewati.
                    </p>
                    <div class="flex items-center gap-3">
                        <a href="{{ route('admin.students.import') }}"
                           class="inline-flex items-center justify-center rounded-sm bg-slate-50 px-4 py-3 text-sm font-medium text-slate-600 outline outline-1 outline-neutral-500 transition hover:bg-slate-100">
                            Upload Ulang
                        </a>
                        <button type="submit" @disabled($importableCount === 0)
                                class="inline-flex items-center justify-center rounded-sm bg-teal-950 px-4 py-3 text-sm font-medium text-white transition hover:bg-emerald-900 disabled:cursor-not-allowed disabled:opacity-50">
                            Simpan {{ $importableCount }} Santri
                        </button>
                    </div>
                </form>
            </div>
        @endif
    </div>
</x-app-layout>
