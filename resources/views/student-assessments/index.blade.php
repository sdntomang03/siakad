<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-xl font-semibold text-slate-950 dark:text-slate-100">Penilaian Saya</h2>
                <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">Rekap penilaian yang telah dibagikan oleh guru.</p>
            </div>
            <a href="{{ route('dashboard') }}"
                class="inline-flex min-h-11 items-center justify-center rounded-md border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700 dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-700">
                Kembali ke Dashboard
            </a>
        </div>
    </x-slot>

    <div class="px-4 py-6 sm:px-6 sm:py-8 lg:px-8">
        <div class="mx-auto max-w-screen-xl space-y-5">
            @if($classroom)
            <p class="text-sm text-slate-600 dark:text-slate-300">
                Kelas {{ $classroom->tingkat }} - {{ $classroom->nama_kelas }}
                @if($activeYear)
                <span aria-hidden="true">·</span> Tahun ajaran {{ $activeYear->tahun_ajaran }}
                @endif
            </p>
            @endif

            @if($assessments->isNotEmpty())
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
                @foreach($assessments as $item)
                <x-student-assessment-card :item="$item" />
                @endforeach
            </div>

            @if($assessments->hasPages())
            <div class="border-t border-slate-200 pt-4 dark:border-slate-700">
                {{ $assessments->links() }}
            </div>
            @endif
            @else
            <div class="rounded-lg border border-slate-200 bg-white px-5 py-8 text-slate-700 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                @if($classroom)
                Belum ada penilaian yang dibagikan untuk kelas Anda.
                @else
                Kelas aktif belum tersedia. Hubungi guru atau sekolah Anda jika informasi ini tidak sesuai.
                @endif
            </div>
            @endif
        </div>
    </div>
</x-app-layout>
