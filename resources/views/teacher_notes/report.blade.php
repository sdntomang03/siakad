<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h2 class="text-xl font-semibold text-slate-950 dark:text-slate-100">
                    Laporan Akhir Semester
                </h2>
                @if($activeYear)
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                        Semester {{ $activeYear->semester }} {{ $activeYear->tahun_ajaran }}
                    </p>
                @endif
            </div>
        </div>
    </x-slot>

    <div class="py-6 sm:py-8">
        <div class="mx-auto max-w-5xl space-y-5 px-4 sm:px-6 lg:px-8">
            @if(session('error'))
                <p class="rounded-md border border-red-300 bg-red-50 p-4 text-sm text-red-800 dark:border-red-800 dark:bg-red-950/30 dark:text-red-200"
                    role="alert">{{ session('error') }}</p>
            @endif

            @if(!$activeYear)
                <div class="rounded-lg border border-amber-300 bg-amber-50 p-5 text-amber-950 dark:border-amber-800 dark:bg-amber-950/30 dark:text-amber-100"
                    role="alert">
                    Semester aktif belum tersedia. Hubungi administrator sekolah.
                </div>
            @else
                <section
                    class="rounded-lg border border-slate-200 bg-white p-5 dark:border-slate-700 dark:bg-slate-800 sm:p-6"
                    aria-labelledby="pilih-kelas-heading">
                    <h3 id="pilih-kelas-heading" class="text-base font-semibold text-slate-950 dark:text-white">
                        Pilih kelas yang diampu
                    </h3>
                    <form action="{{ route('teacher-notes.report') }}" method="GET" class="mt-4"
                        x-data="{ submitting: false }" @submit="submitting = true">
                        <label for="classroom_id"
                            class="mb-1.5 block text-sm font-medium text-slate-800 dark:text-slate-200">
                            Kelas
                        </label>
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-start">
                            <select id="classroom_id" name="classroom_id" required
                                class="min-h-11 w-full rounded-md border-slate-300 bg-white text-sm text-slate-900 hover:border-slate-400 focus:border-brand-600 focus:ring-brand-600 dark:border-slate-600 dark:bg-slate-900 dark:text-white sm:max-w-md">
                                <option value="">Pilih kelas</option>
                                @foreach($myClassrooms as $classroom)
                                    <option value="{{ $classroom->id }}"
                                        {{ (string) request('classroom_id') === (string) $classroom->id ? 'selected' : '' }}>
                                        Kelas {{ $classroom->tingkat }} {{ $classroom->nama_kelas }}
                                    </option>
                                @endforeach
                            </select>
                            <button type="submit"
                                class="inline-flex min-h-11 items-center justify-center rounded-md bg-brand-700 px-5 py-2 text-sm font-semibold text-white transition-colors hover:bg-brand-800 active:bg-brand-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-700">
                                Tampilkan siswa
                            </button>
                        </div>
                        <p x-show="submitting" style="display: none;" class="mt-3 text-sm text-slate-600 dark:text-slate-300"
                            role="status" aria-live="polite">
                            Memuat daftar siswa...
                        </p>
                    </form>

                    @if($myClassrooms->isEmpty())
                        <p class="mt-4 text-sm text-slate-600 dark:text-slate-300">
                            Belum ada kelas yang diampu pada semester aktif.
                        </p>
                    @endif
                </section>

                @if($selectedClassroom)
                    <section aria-labelledby="student-list-heading">
                        <div class="mb-3 flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
                            <div>
                                <h3 id="student-list-heading" class="text-lg font-semibold text-slate-950 dark:text-white">
                                    Kelas {{ $selectedClassroom->tingkat }} {{ $selectedClassroom->nama_kelas }}
                                </h3>
                                <p class="text-sm text-slate-600 dark:text-slate-300">
                                    Pilih nama siswa untuk membuka laporan lengkap.
                                </p>
                            </div>
                            <p class="text-sm text-slate-600 dark:text-slate-300">
                                {{ $students->count() }} siswa
                            </p>
                        </div>

                        @if($students->isEmpty())
                            <div class="rounded-lg border border-slate-200 bg-white px-5 py-10 text-center dark:border-slate-700 dark:bg-slate-800">
                                <h4 class="font-semibold text-slate-900 dark:text-white">Belum ada siswa di kelas ini</h4>
                                <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                                    Tambahkan siswa ke kelas untuk melihat laporan.
                                </p>
                            </div>
                        @else
                            <ul class="divide-y divide-slate-200 overflow-hidden rounded-lg border border-slate-200 bg-white dark:divide-slate-700 dark:border-slate-700 dark:bg-slate-800">
                                @foreach($students as $student)
                                    @php($report = $studentReports[$student->id])
                                    <li x-data>
                                        <button type="button" @click="$refs.reportDialog.showModal()"
                                            aria-haspopup="dialog"
                                            aria-label="Buka laporan akhir semester {{ $student->nama_lengkap }}"
                                            class="flex min-h-16 w-full items-center justify-between gap-4 px-4 py-3 text-left transition-colors hover:bg-brand-50 active:bg-brand-100 focus-visible:z-10 focus-visible:outline focus-visible:outline-2 focus-visible:outline-inset focus-visible:outline-brand-700 dark:hover:bg-slate-700 dark:active:bg-slate-700 sm:px-5">
                                            <span class="min-w-0">
                                                <span class="block truncate font-semibold text-slate-900 dark:text-white">
                                                    {{ $student->nama_lengkap }}
                                                </span>
                                                <span class="mt-0.5 block text-sm text-slate-600 dark:text-slate-300">
                                                    {{ $student->nisn ?: 'NISN belum diisi' }}
                                                </span>
                                            </span>
                                            <span class="shrink-0 text-sm font-medium text-brand-800 dark:text-brand-200">
                                                Lihat laporan
                                            </span>
                                        </button>

                                        <dialog x-ref="reportDialog"
                                            aria-labelledby="student-report-title-{{ $student->id }}"
                                            class="fixed inset-0 m-auto max-h-[90vh] w-[calc(100%-2rem)] max-w-3xl overflow-hidden rounded-lg border border-slate-200 bg-white p-0 text-slate-900 shadow-xl backdrop:bg-slate-950/60 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-100"
                                            @cancel.prevent="$el.close()" @keydown.escape.prevent="$el.close()"
                                            @click.self="$el.close()">
                                            <div class="flex max-h-[90vh] flex-col">
                                                <header class="flex items-start justify-between gap-4 border-b border-slate-200 bg-slate-50 px-5 py-4 dark:border-slate-700 dark:bg-slate-900/50 sm:px-6">
                                                    <div class="min-w-0">
                                                        <h3 id="student-report-title-{{ $student->id }}"
                                                            class="text-lg font-semibold text-slate-950 dark:text-white">
                                                            {{ $student->nama_lengkap }}
                                                        </h3>
                                                        <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                                                            Kelas {{ $selectedClassroom->tingkat }} {{ $selectedClassroom->nama_kelas }}
                                                            <span aria-hidden="true">&middot;</span>
                                                            {{ $activeYear->semester }} {{ $activeYear->tahun_ajaran }}
                                                        </p>
                                                    </div>
                                                    <button type="button" @click="$refs.reportDialog.close()"
                                                        class="inline-flex min-h-11 shrink-0 items-center justify-center rounded-md border border-slate-300 px-3 text-sm font-medium text-slate-700 transition-colors hover:bg-white active:bg-slate-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-700 dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-700 dark:active:bg-slate-700">
                                                        Tutup
                                                    </button>
                                                </header>

                                                <div class="space-y-7 overflow-y-auto p-5 sm:p-6">
                                                    <section aria-labelledby="grades-heading-{{ $student->id }}">
                                                        <div class="flex flex-wrap items-end justify-between gap-3 border-b border-slate-200 pb-3 dark:border-slate-700">
                                                            <div>
                                                                <h4 id="grades-heading-{{ $student->id }}"
                                                                    class="font-semibold text-slate-950 dark:text-white">
                                                                    Nilai rata-rata asli
                                                                </h4>
                                                                <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                                                                    Rata-rata nilai asli per mata pelajaran pada semester aktif.
                                                                </p>
                                                            </div>
                                                            <div class="text-right">
                                                                <span class="block text-xs text-slate-600 dark:text-slate-300">
                                                                    Rata-rata keseluruhan
                                                                </span>
                                                                <span class="text-xl font-semibold text-brand-800 dark:text-brand-200">
                                                                    {{ $report['average'] === null ? '-' : number_format($report['average'], 2, ',', '.') }}
                                                                </span>
                                                            </div>
                                                        </div>

                                                        @if($report['grades']->isNotEmpty())
                                                            <dl class="mt-3 divide-y divide-slate-200 dark:divide-slate-700">
                                                                @foreach($report['grades'] as $grade)
                                                                    <div class="flex items-center justify-between gap-4 py-3">
                                                                        <dt class="text-sm text-slate-700 dark:text-slate-200">
                                                                            {{ $grade['subject'] }}
                                                                        </dt>
                                                                        <dd class="shrink-0 font-semibold tabular-nums text-slate-950 dark:text-white">
                                                                            {{ number_format($grade['score'], 2, ',', '.') }}
                                                                        </dd>
                                                                    </div>
                                                                @endforeach
                                                            </dl>
                                                        @else
                                                            <p class="mt-4 text-sm text-slate-600 dark:text-slate-300">
                                                                Belum ada nilai pada semester ini.
                                                            </p>
                                                        @endif
                                                    </section>

                                                    <section aria-labelledby="exam-results-heading-{{ $student->id }}">
                                                        <div class="border-b border-slate-200 pb-3 dark:border-slate-700">
                                                            <h4 id="exam-results-heading-{{ $student->id }}"
                                                                class="font-semibold text-slate-950 dark:text-white">
                                                                REKAPITULASI HASIL UJIAN
                                                            </h4>
                                                            <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                                                                Status dihitung dari tanggal ujian dan ketersediaan nilai.
                                                            </p>
                                                        </div>

                                                        @if($report['exam_results']->isNotEmpty())
                                                            <ul class="mt-3 divide-y divide-slate-200 dark:divide-slate-700">
                                                                @foreach($report['exam_results'] as $exam)
                                                                    <li class="flex flex-col gap-3 py-4 sm:flex-row sm:items-center sm:justify-between">
                                                                        <div class="min-w-0">
                                                                            <h5 class="font-medium text-slate-900 dark:text-white">
                                                                                {{ $exam['activity'] }}
                                                                            </h5>
                                                                            <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                                                                                {{ $exam['subject'] }}
                                                                                <span aria-hidden="true">&middot;</span>
                                                                                {{ $exam['type'] }}
                                                                                <span aria-hidden="true">&middot;</span>
                                                                                {{ \Carbon\Carbon::parse($exam['date'])->format('d/m/Y') }}
                                                                            </p>
                                                                        </div>
                                                                        <div class="flex shrink-0 items-center justify-between gap-3 sm:justify-end">
                                                                            <span class="text-sm font-semibold tabular-nums text-slate-900 dark:text-white">
                                                                                {{ $exam['score'] === null ? 'Belum ada nilai' : number_format($exam['score'], 2, ',', '.') }}
                                                                            </span>
                                                                            <span
                                                                                class="inline-flex min-h-8 items-center rounded-md px-2.5 py-1 text-xs font-medium {{ $exam['status'] === 'Selesai' ? 'bg-brand-100 text-brand-900 dark:bg-brand-900/50 dark:text-brand-100' : ($exam['status'] === 'Masih dikerjakan' ? 'bg-amber-100 text-amber-900 dark:bg-amber-900/40 dark:text-amber-100' : 'bg-slate-100 text-slate-800 dark:bg-slate-700 dark:text-slate-100') }}">
                                                                                {{ $exam['status'] }}
                                                                            </span>
                                                                        </div>
                                                                    </li>
                                                                @endforeach
                                                            </ul>
                                                        @else
                                                            <p class="mt-4 text-sm text-slate-600 dark:text-slate-300">
                                                                Belum ada ujian pada semester ini.
                                                            </p>
                                                        @endif
                                                    </section>

                                                    <section aria-labelledby="teacher-notes-heading-{{ $student->id }}">
                                                        <div class="border-b border-slate-200 pb-3 dark:border-slate-700">
                                                            <h4 id="teacher-notes-heading-{{ $student->id }}"
                                                                class="font-semibold text-slate-950 dark:text-white">
                                                                Catatan guru
                                                            </h4>
                                                            <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                                                                Seluruh catatan guru untuk semester aktif.
                                                            </p>
                                                        </div>

                                                        @if($report['notes']->isNotEmpty())
                                                            <ul class="mt-3 space-y-3">
                                                                @foreach($report['notes'] as $note)
                                                                    <li class="rounded-md border border-slate-200 p-4 dark:border-slate-700">
                                                                        <div class="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
                                                                            <p class="font-medium text-slate-900 dark:text-white">
                                                                                {{ $note->jenis_catatan }}
                                                                            </p>
                                                                            <p class="text-sm text-slate-600 dark:text-slate-300">
                                                                                {{ $note->tanggal ? \Carbon\Carbon::parse($note->tanggal)->format('d/m/Y') : 'Tanggal tidak tersedia' }}
                                                                            </p>
                                                                        </div>
                                                                        <p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-700 dark:text-slate-200">
                                                                            {{ $note->catatan }}
                                                                        </p>
                                                                        @if($note->teacher?->nama_lengkap)
                                                                            <p class="mt-2 text-xs text-slate-600 dark:text-slate-300">
                                                                                {{ $note->teacher->nama_lengkap }}
                                                                            </p>
                                                                        @endif
                                                                    </li>
                                                                @endforeach
                                                            </ul>
                                                        @else
                                                            <p class="mt-4 text-sm text-slate-600 dark:text-slate-300">
                                                                Belum ada catatan guru pada semester ini.
                                                            </p>
                                                        @endif
                                                    </section>

                                                    <section aria-labelledby="observations-heading-{{ $student->id }}">
                                                        <div class="border-b border-slate-200 pb-3 dark:border-slate-700">
                                                            <h4 id="observations-heading-{{ $student->id }}"
                                                                class="font-semibold text-slate-950 dark:text-white">
                                                                Hasil observasi
                                                            </h4>
                                                            <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                                                                Nilai kriteria, rata-rata, predikat, dan catatan observasi.
                                                            </p>
                                                        </div>

                                                        @if($report['observations']->isNotEmpty())
                                                            <ul class="mt-3 space-y-4">
                                                                @foreach($report['observations'] as $observation)
                                                                    <li class="rounded-md border border-slate-200 p-4 dark:border-slate-700">
                                                                        <div class="flex flex-col justify-between gap-2 sm:flex-row sm:items-start">
                                                                            <div>
                                                                                <h5 class="font-medium text-slate-900 dark:text-white">
                                                                                    {{ $observation['activity'] }}
                                                                                </h5>
                                                                                <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                                                                                    {{ $observation['subject'] }}
                                                                                    <span aria-hidden="true">&middot;</span>
                                                                                    {{ \Carbon\Carbon::parse($observation['date'])->format('d/m/Y') }}
                                                                                </p>
                                                                            </div>
                                                                            <p class="shrink-0 text-sm font-medium text-brand-800 dark:text-brand-200">
                                                                                Rata-rata {{ number_format($observation['average'], 2, ',', '.') }}/{{ $observation['scale'] }}
                                                                                <span aria-hidden="true">&middot;</span>
                                                                                {{ $observation['predicate'] }}
                                                                            </p>
                                                                        </div>

                                                                        @if($observation['criteria']->isNotEmpty())
                                                                            <dl class="mt-3 divide-y divide-slate-200 dark:divide-slate-700">
                                                                                @foreach($observation['criteria'] as $criterion)
                                                                                    <div class="flex items-start justify-between gap-4 py-2 text-sm">
                                                                                        <dt class="text-slate-700 dark:text-slate-200">
                                                                                            {{ $criterion['descriptor'] }}
                                                                                        </dt>
                                                                                        <dd class="shrink-0 font-medium tabular-nums text-slate-900 dark:text-white">
                                                                                            {{ $criterion['score'] ?? '-' }}
                                                                                        </dd>
                                                                                    </div>
                                                                                @endforeach
                                                                            </dl>
                                                                        @endif

                                                                        @if($observation['note'])
                                                                            <p class="mt-3 whitespace-pre-line text-sm leading-6 text-slate-700 dark:text-slate-200">
                                                                                {{ $observation['note'] }}
                                                                            </p>
                                                                        @endif
                                                                    </li>
                                                                @endforeach
                                                            </ul>
                                                        @else
                                                            <p class="mt-4 text-sm text-slate-600 dark:text-slate-300">
                                                                Belum ada hasil observasi pada semester ini.
                                                            </p>
                                                        @endif
                                                    </section>
                                                </div>
                                            </div>
                                        </dialog>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </section>
                @elseif($myClassrooms->isNotEmpty())
                    <div class="rounded-lg border border-slate-200 bg-white px-5 py-10 text-center dark:border-slate-700 dark:bg-slate-800">
                        <h3 class="font-semibold text-slate-900 dark:text-white">Pilih kelas terlebih dahulu</h3>
                        <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                            Daftar siswa dan laporan akan ditampilkan setelah kelas dipilih.
                        </p>
                    </div>
                @endif
            @endif
        </div>
    </div>
</x-app-layout>
