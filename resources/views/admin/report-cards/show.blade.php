<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between">
            <h2 class="text-xl font-bold text-teal-950">Preview Raport Arab</h2>
            <div class="flex items-center gap-2 print:hidden">
                <a href="{{ route('admin.report-cards.download', array_merge(['student' => $reportData['student']], request()->only('academic_year_id', 'semester_id', 'school_class_id'))) }}"
                   class="inline-flex items-center gap-1 rounded-sm bg-emerald-700 px-4 py-2 text-sm font-medium text-white transition hover:bg-emerald-800">
                    Download PDF
                </a>
                <button onclick="window.print()"
                        class="inline-flex items-center gap-1 rounded-sm bg-teal-700 px-4 py-2 text-sm font-medium text-white transition hover:bg-teal-800">
                    Cetak / Print
                </button>
            </div>
        </div>
    </x-slot>

    <div class="print:bg-white">
        @include('report-cards.partials.arabic-template', ['reportData' => $reportData])
    </div>

    <div class="mt-4 print:hidden">
        <a href="{{ route('admin.report-cards.index', request()->except('student')) }}"
           class="inline-flex items-center gap-1 rounded-sm bg-slate-50 px-4 py-2 text-sm font-medium text-slate-600 outline outline-1 outline-neutral-500 transition hover:bg-slate-100">
            &larr; Kembali
        </a>
    </div>

    @push('styles')
        <style>
            @media print {
                body {
                    background: #fff !important;
                    margin: 0;
                    padding: 0;
                }
                aside, nav, header, .print\:hidden {
                    display: none !important;
                }
                main {
                    margin-left: 0 !important;
                    padding-top: 0 !important;
                }
                main > div {
                    padding: 0 !important;
                }
            }
        </style>
    @endpush
</x-app-layout>
