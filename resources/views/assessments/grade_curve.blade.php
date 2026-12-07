<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold text-slate-950 dark:text-slate-100">
            Katrol Nilai Rapor
        </h2>
    </x-slot>

    <div class="mx-auto max-w-7xl space-y-5 px-4 py-6 sm:px-6 sm:py-8 lg:px-8">
        @if(session('success'))
        <div role="status" class="rounded-md border border-brand-600 bg-brand-50 p-4 text-sm font-medium text-brand-900 dark:border-brand-500 dark:bg-brand-900/30 dark:text-brand-100">
            {{ session('success') }}
        </div>
        @endif

        @if($errors->any())
        <div role="alert" class="rounded-md border border-rose-700 bg-rose-50 p-4 text-sm text-rose-900 dark:border-rose-400 dark:bg-rose-950 dark:text-rose-100">
            <ul class="list-disc space-y-1 pl-5">
                @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        <section
            x-data="{
                classesData: @js($classesData),
                selectedClassId: @js((string) request('classroom_id', '')),
                selectedSubjectId: @js(request('subject_id') === 'all' ? '' : (string) request('subject_id', '')),
                availableSubjects: [],
                init() {
                    this.updateSubjects(false);
                },
                updateSubjects(resetSubject = true) {
                    this.availableSubjects = this.classesData[this.selectedClassId]?.subjects ?? [];
                    if (resetSubject) this.selectedSubjectId = '';
                }
            }"
            class="rounded-lg border border-slate-200 bg-white p-5 dark:border-slate-700 dark:bg-slate-800 sm:p-6">
            <div class="mb-5">
                <h3 class="text-lg font-semibold text-slate-900 dark:text-slate-100">Pilih kelas dan mata pelajaran</h3>
                <p class="mt-1 text-sm text-slate-700 dark:text-slate-300">
                    Pengaturan berlaku untuk satu kelas dan mata pelajaran pada tahun ajaran aktif.
                </p>
            </div>

            @if(count($classesData) > 0)
            <form action="{{ route('assessments.gradeCurve') }}" method="GET" class="grid grid-cols-1 items-end gap-4 sm:grid-cols-2 lg:grid-cols-[minmax(12rem,1fr)_minmax(14rem,1fr)_auto]">
                <div>
                    <label for="grade_curve_classroom_id" class="mb-2 block text-sm font-medium text-slate-800 dark:text-slate-200">Kelas</label>
                    <select id="grade_curve_classroom_id" name="classroom_id" required x-model="selectedClassId" @change="updateSubjects()"
                        class="min-h-11 w-full rounded-md border-slate-500 bg-white text-sm text-slate-900 focus:border-brand-600 focus:ring-brand-600 dark:bg-slate-900 dark:text-white">
                        <option value="">Pilih kelas</option>
                        <template x-for="(data, classId) in classesData" :key="classId">
                            <option :value="classId" x-text="data.nama_kelas"></option>
                        </template>
                    </select>
                </div>

                <div x-show="selectedClassId">
                    <label for="grade_curve_subject_id" class="mb-2 block text-sm font-medium text-slate-800 dark:text-slate-200">Mata pelajaran</label>
                    <select id="grade_curve_subject_id" name="subject_id" required x-model="selectedSubjectId" :disabled="!selectedClassId"
                        class="min-h-11 w-full rounded-md border-slate-500 bg-white text-sm text-slate-900 focus:border-brand-600 focus:ring-brand-600 dark:bg-slate-900 dark:text-white">
                        <option value="">Pilih mata pelajaran</option>
                        <template x-for="subject in availableSubjects" :key="subject.id">
                            <option :value="subject.id" x-text="subject.nama"></option>
                        </template>
                    </select>
                </div>

                <button type="submit"
                    class="inline-flex min-h-11 items-center justify-center rounded-md bg-brand-700 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-800 active:bg-brand-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-700">
                    Tampilkan nilai
                </button>
            </form>
            @else
            <p class="rounded-md border border-slate-300 bg-slate-50 p-4 text-sm text-slate-800 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                Belum ada kelas yang dapat dipilih. Pastikan tahun ajaran aktif dan penugasan kelas atau mata pelajaran sudah tersedia.
            </p>
            @endif
        </section>

        @if(request()->filled('classroom_id') && request()->filled('subject_id'))
        <section class="rounded-lg border border-slate-200 bg-white p-5 dark:border-slate-700 dark:bg-slate-800 sm:p-6">
            <div class="mb-5">
                <h3 class="text-lg font-semibold text-slate-900 dark:text-slate-100">
                    Nilai akhir {{ $selectedSubject?->nama_mapel }}
                </h3>
                <p class="mt-1 max-w-3xl text-sm text-slate-700 dark:text-slate-300">
                    Nilai asli memakai rata-rata berbobot semua jenis penilaian. Batas nilai yang ditetapkan menjaga hasil tetap konsisten tanpa mengikuti nilai ekstrem kelas.
                </p>
            </div>

            @if($selectedSubjectRawScores->isEmpty())
            <p class="mb-5 rounded-md border border-amber-700 bg-amber-50 p-4 text-sm text-amber-950 dark:border-amber-400 dark:bg-amber-950 dark:text-amber-100">
                Belum ada nilai penilaian untuk mata pelajaran ini. Simpan nilai penilaian terlebih dahulu sebelum menerapkan katrol.
            </p>
            @else
            <div class="grid gap-6 xl:grid-cols-[minmax(17rem,0.8fr)_minmax(0,1.2fr)]">
                <div class="space-y-5">
                    <div class="rounded-md border border-slate-300 bg-slate-50 p-4 dark:border-slate-500 dark:bg-slate-900">
                        <h4 class="text-sm font-semibold text-slate-900 dark:text-slate-100">Rentang nilai asli saat ini</h4>
                        <dl class="mt-3 grid grid-cols-2 gap-3 text-sm">
                            <div>
                                <dt class="text-slate-700 dark:text-slate-300">Terendah</dt>
                                <dd class="font-semibold tabular-nums text-slate-950 dark:text-white">{{ $selectedSubjectRawScores->min() }}</dd>
                            </div>
                            <div>
                                <dt class="text-slate-700 dark:text-slate-300">Tertinggi</dt>
                                <dd class="font-semibold tabular-nums text-slate-950 dark:text-white">{{ $selectedSubjectRawScores->max() }}</dd>
                            </div>
                        </dl>
                    </div>

                    <form action="{{ route('assessments.gradeCurve.apply') }}" method="POST" class="space-y-4"
                        x-data="{ submitting: false }" x-on:submit="submitting = true">
                        @csrf
                        <input type="hidden" name="classroom_id" value="{{ request('classroom_id') }}">
                        <input type="hidden" name="subject_id" value="{{ request('subject_id') }}">

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div>
                                <label for="nilai_batas_bawah" class="mb-1.5 block text-sm font-medium text-slate-800 dark:text-slate-200">Batas bawah nilai asli</label>
                                <input id="nilai_batas_bawah" name="nilai_batas_bawah" type="number" min="0" max="100" step="0.01"
                                    value="{{ old('nilai_batas_bawah', $gradeCurveRule?->nilai_batas_bawah) }}" placeholder="Contoh: 60" required
                                    class="min-h-11 w-full rounded-md border-slate-500 bg-white text-sm text-slate-900 focus:border-brand-600 focus:ring-brand-600 dark:bg-slate-900 dark:text-white">
                            </div>
                            <div>
                                <label for="nilai_batas_atas" class="mb-1.5 block text-sm font-medium text-slate-800 dark:text-slate-200">Batas atas nilai asli</label>
                                <input id="nilai_batas_atas" name="nilai_batas_atas" type="number" min="0" max="100" step="0.01"
                                    value="{{ old('nilai_batas_atas', $gradeCurveRule?->nilai_batas_atas) }}" placeholder="Contoh: 100" required
                                    class="min-h-11 w-full rounded-md border-slate-500 bg-white text-sm text-slate-900 focus:border-brand-600 focus:ring-brand-600 dark:bg-slate-900 dark:text-white">
                            </div>
                            <div>
                                <label for="target_bawah" class="mb-1.5 block text-sm font-medium text-slate-800 dark:text-slate-200">Nilai rapor terendah</label>
                                <input id="target_bawah" name="target_bawah" type="number" min="0" max="100" step="0.01"
                                    value="{{ old('target_bawah', $gradeCurveRule?->target_bawah ?? $selectedSubject->kkm) }}" required
                                    class="min-h-11 w-full rounded-md border-slate-500 bg-white text-sm text-slate-900 focus:border-brand-600 focus:ring-brand-600 dark:bg-slate-900 dark:text-white">
                            </div>
                            <div>
                                <label for="target_atas" class="mb-1.5 block text-sm font-medium text-slate-800 dark:text-slate-200">Nilai rapor tertinggi</label>
                                <input id="target_atas" name="target_atas" type="number" min="0" max="100" step="0.01"
                                    value="{{ old('target_atas', $gradeCurveRule?->target_atas ?? 100) }}" required
                                    class="min-h-11 w-full rounded-md border-slate-500 bg-white text-sm text-slate-900 focus:border-brand-600 focus:ring-brand-600 dark:bg-slate-900 dark:text-white">
                            </div>
                        </div>

                        <p class="text-sm text-slate-700 dark:text-slate-300">
                            Nilai di luar batas asli dibatasi pada ujung rentang. Nilai di antaranya dipetakan secara linier ke rentang nilai rapor.
                        </p>

                        <button type="submit" x-bind:disabled="submitting"
                            class="inline-flex min-h-11 w-full items-center justify-center rounded-md bg-brand-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-800 active:bg-brand-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-700 disabled:cursor-not-allowed disabled:opacity-60 sm:w-auto">
                            <span x-show="!submitting">Terapkan dan Simpan Nilai Rapor</span>
                            <span x-show="submitting" role="status">Menyimpan nilai rapor...</span>
                        </button>
                    </form>
                </div>

                <div class="min-w-0">
                    <div class="mb-3 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h4 class="font-semibold text-slate-900 dark:text-slate-100">Nilai yang tersimpan</h4>
                            <p class="text-sm text-slate-700 dark:text-slate-300">{{ $finalGrades->count() }} siswa</p>
                        </div>
                        @if($finalGrades->isNotEmpty())
                        <a href="{{ route('assessments.gradeCurve', ['classroom_id' => request('classroom_id'), 'subject_id' => request('subject_id'), 'export' => 'final_grades']) }}"
                            class="inline-flex min-h-11 items-center justify-center rounded-md border border-brand-700 bg-white px-4 py-2.5 text-sm font-semibold text-brand-800 transition hover:bg-brand-50 active:bg-brand-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-700 dark:bg-slate-800 dark:text-brand-200 dark:hover:bg-slate-700 dark:active:bg-slate-600">
                            Unduh nilai rapor Excel
                        </a>
                        @endif
                    </div>

                    @if($finalGrades->isNotEmpty())
                    <div class="overflow-x-auto rounded-md border border-slate-300 dark:border-slate-600">
                        <table class="w-full min-w-[34rem] text-left text-sm">
                            <thead class="bg-slate-100 text-slate-800 dark:bg-slate-900 dark:text-slate-200">
                                <tr>
                                    <th scope="col" class="px-3 py-3 text-center">No.</th>
                                    <th scope="col" class="px-3 py-3">Nama Siswa</th>
                                    <th scope="col" class="px-3 py-3 text-right">Nilai Asli</th>
                                    <th scope="col" class="px-3 py-3 text-right">Nilai Rapor</th>
                                    <th scope="col" class="px-3 py-3 text-center">Predikat</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200 dark:divide-slate-700">
                                @foreach($finalGrades as $index => $grade)
                                <tr class="text-slate-800 dark:text-slate-200">
                                    <td class="px-3 py-3 text-center">{{ $index + 1 }}</td>
                                    <td class="px-3 py-3 font-medium">{{ $grade->student->nama_lengkap ?? 'Siswa' }}</td>
                                    <td class="px-3 py-3 text-right tabular-nums">{{ $grade->nilai_asli }}</td>
                                    <td class="px-3 py-3 text-right font-semibold tabular-nums">{{ $grade->nilai_akhir }}</td>
                                    <td class="px-3 py-3 text-center">{{ $grade->predikat ?? '-' }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @else
                    <p class="rounded-md border border-slate-300 bg-slate-50 p-4 text-sm text-slate-800 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
                        Nilai rapor belum disimpan. Isi kedua batas nilai, lalu terapkan katrol.
                    </p>
                    @endif
                </div>
            </div>
            @endif
        </section>
        @elseif(count($classesData) > 0)
        <p class="rounded-md border border-slate-300 bg-slate-50 p-4 text-sm text-slate-800 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-200">
            Pilih kelas dan mata pelajaran untuk melihat nilai serta mengatur batas katrol.
        </p>
        @endif
    </div>
</x-app-layout>
