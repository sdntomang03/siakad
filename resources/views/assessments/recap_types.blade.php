<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold text-slate-950 dark:text-slate-100">
            Rata-Rata Jenis Penilaian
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

        <!-- KOTAK PENCARIAN (Sama persis dengan halaman recap agar seragam) -->
        <div x-data="{
                classesData: {{ json_encode($classesData) }},
                selectedClassId: '{{ request('classroom_id') }}',
                selectedSubjectId: '{{ request('subject_id') }}',
                availableSubjects: [],
                init() {
                    const savedClass = this.selectedClassId;
                    const savedSubject = this.selectedSubjectId;
                    this.updateSubjects();
                    this.selectedClassId = '';
                    this.selectedSubjectId = '';
                    this.$nextTick(() => { this.selectedClassId = savedClass; this.selectedSubjectId = savedSubject; });
                },
                updateSubjects() {
                    this.availableSubjects = this.selectedClassId && this.classesData[this.selectedClassId]
                        ? this.classesData[this.selectedClassId].subjects
                        : [];
                    if(this.$event && this.selectedSubjectId !== 'all') {
                        this.selectedSubjectId = '';
                    }
                }
            }"
            class="rounded-lg border border-slate-200 bg-white p-5 dark:border-slate-700 dark:bg-slate-800 sm:p-6">

            <form method="GET" class="grid grid-cols-1 items-end gap-4 sm:grid-cols-2 lg:grid-cols-5">
                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-200">Pilih Kelas</label>
                    <select name="classroom_id" required x-model="selectedClassId" @change="updateSubjects()"
                        class="w-full rounded-md border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600 dark:border-slate-600 dark:bg-slate-900 dark:text-white">
                        <option value="">-- Pilih Kelas --</option>
                        <template x-for="(data, classId) in classesData" :key="classId">
                            <option :value="classId" x-text="data.nama_kelas"></option>
                        </template>
                    </select>
                </div>

                <div x-show="selectedClassId" style="display: none;">
                    <label class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-200">Mata Pelajaran</label>
                    <select name="subject_id" required x-model="selectedSubjectId"
                        class="w-full rounded-md border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600 dark:border-slate-600 dark:bg-slate-900 dark:text-white">
                        <option value="">-- Pilih Mapel --</option>
                        <option value="all" class="font-bold text-brand-600">Semua Mata Pelajaran</option>
                        <template x-for="subject in availableSubjects" :key="subject.id">
                            <option :value="subject.id" x-text="subject.nama"></option>
                        </template>
                    </select>
                </div>

                <div>
                    <label class="mb-2 block text-sm font-medium text-slate-700 dark:text-slate-200">Jenis Penilaian</label>
                    <select name="assessment_type_id"
                        class="w-full rounded-md border-slate-300 text-sm focus:border-brand-600 focus:ring-brand-600 dark:border-slate-600 dark:bg-slate-900 dark:text-white">
                        <option value="">Semua Jenis Penilaian</option>
                        @foreach($assessmentTypes as $type)
                        <option value="{{ $type->id }}" {{ request('assessment_type_id') == $type->id ? 'selected' : '' }}>
                            {{ $type->nama }}
                        </option>
                        @endforeach
                    </select>
                </div>

                <div x-show="selectedSubjectId" style="display: none;"
                    class="sm:col-span-2 lg:col-span-5 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
                    <button type="submit" formaction="{{ route('assessments.recap') }}"
                        class="inline-flex min-h-11 items-center justify-center rounded-md border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-800 transition hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700 dark:border-slate-600 dark:bg-slate-800 dark:text-slate-100 dark:hover:bg-slate-700">
                        Gradebook Detail
                    </button>
                    <button type="submit" formaction="{{ route('assessments.recapByType') }}"
                        class="inline-flex min-h-11 items-center justify-center rounded-md bg-brand-700 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-brand-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700">
                        Rata-Rata per Jenis
                    </button>
                    <button type="submit" name="export" value="excel" formaction="{{ route('assessments.recapByType') }}"
                        class="inline-flex min-h-11 items-center justify-center rounded-md border border-brand-700 bg-white px-5 py-2.5 text-sm font-semibold text-brand-800 transition hover:bg-brand-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700 dark:bg-slate-800 dark:text-brand-300 dark:hover:bg-slate-700">
                        Unduh Rekap Excel
                    </button>
                    <button type="submit" name="export" value="excel" formaction="{{ route('assessments.recap') }}"
                        class="inline-flex min-h-11 items-center justify-center rounded-md border border-brand-700 bg-white px-5 py-2.5 text-sm font-semibold text-brand-800 transition hover:bg-brand-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700 dark:bg-slate-800 dark:text-brand-300 dark:hover:bg-slate-700">
                        Unduh Gradebook Excel
                    </button>
                    <a href="{{ route('assessments.gradeCurve', array_filter([
                            'classroom_id' => request('classroom_id'),
                            'subject_id' => request('subject_id') !== 'all' ? request('subject_id') : null,
                        ])) }}"
                        class="inline-flex min-h-11 items-center justify-center rounded-md border border-brand-700 bg-brand-50 px-5 py-2.5 text-sm font-semibold text-brand-900 transition hover:bg-brand-100 active:bg-brand-200 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-700 dark:border-brand-500 dark:bg-brand-900/30 dark:text-brand-100 dark:hover:bg-brand-900/60">
                        Katrol Nilai Rapor
                    </a>
                </div>
            </form>
        </div>

        <!-- AREA MATRIKS -->
        @if(request('classroom_id') && request('subject_id'))
        <div
            class="bg-white dark:bg-slate-800 rounded-lg shadow-sm border border-slate-200 dark:border-slate-700 overflow-hidden flex flex-col">
            <div
                class="p-4 border-b border-slate-100 dark:border-slate-700 bg-slate-50 dark:bg-slate-900/50 flex flex-col gap-3 sm:flex-row sm:justify-between sm:items-center">
                <div>
                    <h3 class="text-base font-black text-slate-800 dark:text-white">Rata-Rata Berdasarkan Jenis
                        Penilaian</h3>
                    <p class="text-xs font-bold text-slate-500 mt-1">Total: {{ $students->count() }} Siswa</p>
                </div>
            </div>

            @if($subjects->count() > 0)
            @php $showSubjectAverages = request('subject_id') === 'all'; @endphp
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left text-slate-500 dark:text-slate-400">
                    <thead
                        class="text-xs text-slate-700 uppercase bg-slate-100/80 dark:bg-slate-900/80 dark:text-slate-300">

                        <!-- Baris 1: Pengelompokkan Mata Pelajaran -->
                        <tr>
                            <th rowspan="2"
                                class="px-4 py-2 w-10 text-center sticky left-0 bg-slate-200 dark:bg-slate-800 z-20 border-r border-slate-300 dark:border-slate-600">
                                No</th>
                            <th rowspan="2"
                                class="px-4 py-2 w-64 sticky left-10 bg-slate-200 dark:bg-slate-800 z-20 border-r border-slate-300 dark:border-slate-600">
                                Nama Siswa</th>

                            @foreach($subjects as $subject)
                            @php $usedTypes = $usedTypesPerSubject[$subject->id] ?? []; @endphp

                            @if((request('subject_id') === 'all' || request('subject_id') == $subject->id) &&
                            count($usedTypes) > 0)
                            <th colspan="{{ count($usedTypes) + ($showSubjectAverages && count($usedTypes) > 1 ? 1 : 0) }}"
                                class="px-4 py-3 text-center border-b border-r border-slate-300 dark:border-slate-600 bg-emerald-100 text-emerald-800 dark:bg-emerald-900/50 dark:text-emerald-300 font-bold">
                                {{ $subject->nama_mapel }}
                            </th>
                            @endif
                            @endforeach

                            <!-- Kolom Judul Rata-Rata dan Ranking -->
                            <th rowspan="2"
                                class="px-4 py-2 w-24 text-center border-b border-l border-slate-300 dark:border-slate-600 bg-brand-100 text-brand-800 dark:bg-brand-900/50 dark:text-brand-300 font-bold">
                                Rata-Rata<br>Total</th>
                            <th rowspan="2"
                                class="px-4 py-2 w-20 text-center border-b border-l border-slate-300 dark:border-slate-600 bg-amber-100 text-amber-800 dark:bg-amber-900/50 dark:text-amber-300 font-bold">
                                Rank</th>
                        </tr>

                        <!-- Baris 2: Nama-Nama Jenis Penilaian -->
                        <tr>
                            @foreach($subjects as $subject)
                            @php $usedTypes = $usedTypesPerSubject[$subject->id] ?? []; @endphp

                            @if((request('subject_id') === 'all' || request('subject_id') == $subject->id) &&
                            count($usedTypes) > 0)
                            @foreach($usedTypes as $type)
                            <th class="px-3 py-3 text-center border-b border-r border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 min-w-[80px]"
                                title="{{ $type->nama }}">
                                {{ $type->singkatan }}
                            </th>
                            @endforeach
                            @if($showSubjectAverages && count($usedTypes) > 1)
                            <th class="min-w-[100px] border-b border-r border-slate-300 bg-brand-50 px-3 py-3 text-center font-bold text-brand-800 dark:border-slate-600 dark:bg-brand-900/30 dark:text-brand-200">
                                Rata-Rata
                            </th>
                            @endif
                            @endif
                            @endforeach
                        </tr>
                    </thead>

                    <tbody>
                        @foreach($students as $index => $siswa)
                        <tr
                            class="border-b border-slate-100 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-700/50">
                            <!-- Kolom Ranking No. yang diperbarui karena siswa sudah terurut dari Controller -->
                            <td
                                class="px-4 py-3 font-bold text-center sticky left-0 bg-white dark:bg-slate-800 group-hover:bg-slate-50 dark:group-hover:bg-slate-700/50 border-r border-slate-100 dark:border-slate-700">
                                {{ $index + 1 }}
                            </td>
                            <td
                                class="px-4 py-3 sticky left-10 bg-white dark:bg-slate-800 group-hover:bg-slate-50 dark:group-hover:bg-slate-700/50 border-r border-slate-200 dark:border-slate-700">
                                <span class="block font-bold text-slate-800 dark:text-slate-200 truncate max-w-[200px]"
                                    title="{{ $siswa->nama_lengkap }}">{{ $siswa->nama_lengkap }}</span>
                            </td>

                            @foreach($subjects as $subject)
                            @php $usedTypes = $usedTypesPerSubject[$subject->id] ?? []; @endphp

                            @if((request('subject_id') === 'all' || request('subject_id') == $subject->id) &&
                            count($usedTypes) > 0)
                            @foreach($usedTypes as $type)
                            @php
                            $avg = $averageScores[$siswa->id][$subject->id][$type->id] ?? null;
                            @endphp
                            <td
                                class="px-3 py-3 text-center border-r border-slate-100 dark:border-slate-700 font-semibold {{ $avg !== null && $avg < 75 ? 'text-rose-500' : 'text-slate-700 dark:text-slate-300' }}">
                                {{ $avg ?? '-' }}
                            </td>
                            @endforeach
                            @if($showSubjectAverages && count($usedTypes) > 1)
                            @php $subjectAverage = $subjectAverages[$siswa->id][$subject->id] ?? null; @endphp
                            <td class="border-r border-slate-200 bg-brand-50/60 px-3 py-3 text-center font-bold text-brand-800 dark:border-slate-700 dark:bg-brand-900/20 dark:text-brand-200">
                                {{ $subjectAverage ?? '-' }}
                            </td>
                            @endif
                            @endif
                            @endforeach

                            <!-- Output Rata-Rata Keseluruhan dan Rank -->
                            @php
                            $overallAvg = $studentAverages[$siswa->id] ?? 0;
                            $rank = $studentRanks[$siswa->id] ?? '-';
                            @endphp
                            <td
                                class="px-4 py-3 text-center border-l border-slate-100 dark:border-slate-700 font-black bg-brand-50/50 dark:bg-brand-900/10 {{ $overallAvg > 0 && $overallAvg < 75 ? 'text-rose-600' : 'text-brand-600 dark:text-brand-400' }}">
                                {{ $overallAvg > 0 ? $overallAvg : '-' }}
                            </td>
                            <td
                                class="px-4 py-3 text-center border-l border-slate-100 dark:border-slate-700 font-black bg-amber-50/50 dark:bg-amber-900/10 text-amber-600 dark:text-amber-400">
                                {{ $rank }}
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @else
            <div class="p-16 text-center">
                <p class="text-slate-500 font-bold mb-2">Belum ada data penilaian di mata pelajaran terpilih.</p>
            </div>
            @endif
        </div>
        @endif

    </div>
</x-app-layout>