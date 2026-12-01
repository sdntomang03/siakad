<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold leading-tight text-slate-950 dark:text-slate-100">
            {{ __('Dashboard') }}
        </h2>
    </x-slot>

    <div class="px-4 py-6 sm:px-6 sm:py-8 lg:px-8">
        <div class="mx-auto max-w-screen-2xl space-y-6">

            <div
                class="flex flex-col items-start justify-between gap-4 rounded-lg bg-brand-900 p-6 text-white sm:flex-row sm:items-center md:p-8">
                <div>
                    <h3 class="mb-1 text-2xl font-semibold md:text-3xl">Selamat datang, {{ $user->name }}</h3>
                    <p class="text-brand-100">
                        Anda saat ini login sebagai <span
                            class="ml-1 rounded bg-white/10 px-2 py-1 text-xs font-semibold uppercase tracking-wide">{{
                            $roleName }}</span>
                        @if($user->school_id)
                        di <span class="font-bold">{{ $user->school->nama_sekolah ?? 'Sekolah Anda' }}</span>
                        @endif
                    </p>
                    @if($activeYear)
                    <p class="mt-2 text-sm font-medium text-brand-100">
                        Tahun Ajaran Aktif: {{ $activeYear->tahun_ajaran }} (Semester {{ $activeYear->semester }})
                    </p>
                    @endif
                </div>
                <div class="hidden rounded-md bg-white/10 p-3 md:block">
                    <svg class="w-12 h-12 text-white/80" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                            d="M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z"></path>
                    </svg>
                </div>
            </div>

            @if($canExportExtracurricularReport ?? false)
            <div class="flex flex-col gap-3 rounded-lg border border-slate-200 bg-white p-5 dark:border-slate-700 dark:bg-slate-800 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h3 class="font-semibold text-slate-900 dark:text-white">Rekap ekstrakurikuler</h3>
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                        Unduh daftar ekskul yang diikuti siswa di sekolah Anda dalam format Excel.
                    </p>
                </div>
                <a href="{{ route('extracurriculars.export') }}"
                    class="inline-flex min-h-11 items-center justify-center gap-2 rounded-md bg-brand-700 px-4 py-2 text-sm font-semibold text-white transition hover:bg-brand-800 active:bg-brand-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-700">
                    <span>Unduh rekap Excel</span>
                </a>
            </div>
            @endif

            @if($user->hasRole('superadmin'))
            {{-- TAMPILAN KHUSUS SUPERADMIN --}}
            <div class="grid grid-cols-1 gap-5 md:grid-cols-3">
                <div
                    class="rounded-lg border border-slate-200 bg-white p-6 dark:border-slate-700 dark:bg-slate-800">
                    <div class="mb-4 flex h-11 w-11 items-center justify-center rounded-md bg-brand-50 text-brand-800 dark:bg-brand-900 dark:text-brand-200">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4">
                            </path>
                        </svg>
                    </div>
                    <h4 class="text-slate-500 dark:text-slate-400 text-sm font-bold uppercase tracking-wider">Total
                        Sekolah</h4>
                    <p class="text-3xl font-black text-slate-800 dark:text-white mt-1">{{ $totalSchools ?? 0 }}</p>
                </div>
                <div
                    class="bg-white dark:bg-slate-800 p-6 rounded-lg shadow-sm border border-slate-200 dark:border-slate-700">
                    <div
                        class="w-12 h-12 bg-emerald-100 text-emerald-600 rounded-md flex items-center justify-center mb-4">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z">
                            </path>
                        </svg>
                    </div>
                    <h4 class="text-slate-500 dark:text-slate-400 text-sm font-bold uppercase tracking-wider">Total
                        Pengguna</h4>
                    <p class="text-3xl font-black text-slate-800 dark:text-white mt-1">{{ $totalUsers ?? 0 }}</p>
                </div>
                <a href="{{ route('superadmin.users.index') }}"
                    class="group flex flex-col items-center justify-center rounded-lg bg-brand-800 p-6 text-white transition-colors hover:bg-brand-900 dark:bg-brand-700 dark:hover:bg-brand-800">
                    <svg class="w-8 h-8 mb-2 group-hover:scale-110 transition-transform" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4">
                        </path>
                    </svg>
                    <span class="font-bold">Pengaturan Sistem Pusat</span>
                </a>
            </div>

            @elseif($user->hasRole('operator'))
            {{-- TAMPILAN KHUSUS OPERATOR TU --}}
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                <!-- Konten Operator sama seperti sebelumnya -->
            </div>

            @elseif($user->hasRole('kepsek'))
            {{-- TAMPILAN KHUSUS KEPALA SEKOLAH --}}
            <div
                class="bg-white dark:bg-slate-800 rounded-lg p-8 text-center shadow-sm border border-slate-200 dark:border-slate-700">
                <!-- Konten Kepsek sama seperti sebelumnya -->
            </div>

            @elseif($user->hasRole('guru'))
            {{-- TAMPILAN KHUSUS GURU --}}
            <div class="grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-3">
                <div
                    class="rounded-lg border border-slate-200 bg-white p-6 dark:border-slate-700 dark:bg-slate-800">
                    <h4 class="text-slate-800 dark:text-white font-bold mb-4">Kelas Wali (Tahun Aktif)</h4>

                    @if(isset($myClass) && $myClass)
                    <div
                        class="flex items-center justify-between rounded-md border border-brand-200 bg-brand-50 p-4 dark:border-brand-800 dark:bg-brand-900">
                        <div>
                            <span class="text-xs font-semibold uppercase text-brand-800 dark:text-brand-200">Wali
                                Kelas</span>
                            <p class="font-black text-xl text-slate-800 dark:text-slate-200">{{ $myClass->tingkat }} -
                                {{ $myClass->nama_kelas }}</p>
                        </div>
                        <a href="{{ route('classrooms.show', $myClass->hashid) }}"
                            class="flex min-h-11 min-w-11 items-center justify-center rounded-md bg-brand-700 text-white hover:bg-brand-800">
                            &rarr;
                        </a>
                    </div>
                    @else
                    <p class="text-sm text-slate-500">Anda tidak ditugaskan sebagai wali kelas di tahun ajaran ini.</p>
                    @endif
                </div>

                <div class="col-span-1 md:col-span-1 lg:col-span-2 grid grid-cols-2 gap-4">
                    <a href="{{ route('assessments.index') }}"
                        class="flex flex-col items-center justify-center rounded-lg border border-slate-200 bg-white p-6 text-center transition-colors hover:border-brand-500 dark:border-slate-700 dark:bg-slate-800">
                        <svg class="w-8 h-8 text-emerald-500 mb-2" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z">
                            </path>
                        </svg>
                        <span class="font-bold text-slate-700 dark:text-slate-200">Input Nilai Siswa</span>
                    </a>

                    @if(isset($myClass) && $myClass)
                    <a href="{{ route('attendances.show', $myClass->hashid) }}"
                        class="group flex flex-col items-center justify-center rounded-lg border border-slate-200 bg-white p-6 text-center transition-colors hover:border-brand-500 dark:border-slate-700 dark:bg-slate-800">
                        <svg class="mb-2 h-8 w-8 text-brand-700 dark:text-brand-300" fill="none"
                            stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01">
                            </path>
                        </svg>
                        <span class="font-bold text-slate-700 dark:text-slate-200">Input Absensi Harian</span>
                    </a>
                    @else
                    <div
                        class="flex cursor-not-allowed flex-col items-center justify-center rounded-lg border border-slate-200 bg-slate-50 p-6 text-center opacity-70 dark:border-slate-700 dark:bg-slate-800/50">
                        <svg class="w-8 h-8 text-slate-400 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01">
                            </path>
                        </svg>
                        <span class="font-bold text-slate-500">Input Absensi Harian</span>
                        <span class="text-[10px] text-slate-400 mt-1">(Khusus Wali Kelas)</span>
                    </div>
                    @endif
                </div>
            </div>

            @elseif($user->hasRole('siswa'))
            {{-- TAMPILAN KHUSUS SISWA --}}
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div
                    class="rounded-lg border border-slate-200 bg-white p-6 dark:border-slate-700 dark:bg-slate-800 md:col-span-2">
                    <div class="flex items-start justify-between">
                        <div>
                            <h4
                                class="text-slate-500 dark:text-slate-400 text-xs font-bold uppercase tracking-wider mb-1">
                                Informasi Akademik</h4>
                            <h3 class="text-2xl font-black text-slate-800 dark:text-white">{{
                                $user->student->nama_lengkap ?? $user->name }}</h3>
                            <p class="text-sm text-slate-600 dark:text-slate-400 mt-1">NISN: <span class="font-bold">{{
                                    $user->student->nisn ?? 'Belum diisi' }}</span></p>
                        </div>

                        <div
                            class="px-4 py-2 bg-emerald-50 dark:bg-emerald-900/20 border border-emerald-200 dark:border-emerald-800 rounded-md text-center">
                            <span class="block text-[10px] font-bold text-emerald-600 uppercase">Kelas Saat Ini</span>
                            <span class="block text-xl font-black text-emerald-700 dark:text-emerald-400">{{
                                $myClassroom->nama_kelas ?? 'Belum Ada' }}</span>
                        </div>
                    </div>

                    <div
                        class="mt-8 pt-6 border-t border-slate-200 dark:border-slate-700 flex flex-col sm:flex-row gap-3 sm:gap-4">
                        @if($user->student)
                        <a href="{{ route('students.edit', $user->id) }}"
                            class="inline-flex min-h-11 items-center justify-center gap-2 rounded-md bg-brand-700 px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-brand-800">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z">
                                </path>
                            </svg>
                            Update Profil
                        </a>
                        <a href="{{ route('assignments.index') }}"
                            class="inline-flex min-h-11 items-center justify-center gap-2 rounded-md bg-brand-700 px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-brand-800">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a3 3 0 006 0M9 5a3 3 0 016 0M9 12h6M9 16h4">
                                </path>
                            </svg>
                            Tugas Saya
                        </a>
                        @else
                        <span
                            class="inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-slate-100 dark:bg-slate-700 text-slate-400 dark:text-slate-500 rounded-md text-sm font-bold cursor-not-allowed"
                            title="Data siswa belum tersedia, hubungi admin.">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z">
                                </path>
                            </svg>
                            Update Profil
                        </span>
                        @endif
                    </div>
                </div>
            </div>
            <section
                class="mt-6 overflow-hidden rounded-lg border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                <div class="flex flex-col gap-2 border-b border-slate-200 px-5 py-4 dark:border-slate-700 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                    <div>
                        <h4 class="text-lg font-bold text-slate-800 dark:text-white">Penilaian yang dibagikan</h4>
                        <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">Nilai terbaru yang dibagikan oleh guru.</p>
                    </div>
                    <div class="flex items-center justify-between gap-3 sm:justify-end">
                        <span class="text-sm font-medium text-slate-600 dark:text-slate-300">
                            {{ $visibleAssessments->count() }} penilaian terbaru
                        </span>
                        @if($user->student)
                        <a href="{{ route('student-assessments.index') }}"
                            class="inline-flex min-h-11 items-center gap-2 rounded-md px-3 py-2 text-sm font-semibold text-brand-800 transition-colors hover:bg-brand-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700 dark:text-brand-200 dark:hover:bg-slate-700">
                            Lihat semua
                            <svg aria-hidden="true" class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14m-7-7 7 7-7 7"></path>
                            </svg>
                        </a>
                        @endif
                    </div>
                </div>
                @if($visibleAssessments->isNotEmpty())
                <div class="overflow-x-auto focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700"
                    role="region" aria-label="Tabel penilaian terbaru" tabindex="0">
                    <table class="min-w-[36rem] w-full text-left text-sm">
                        <caption class="sr-only">Penilaian terbaru yang dibagikan oleh guru</caption>
                        <thead class="bg-slate-50 text-xs font-semibold text-slate-600 dark:bg-slate-700/60 dark:text-slate-200">
                            <tr>
                                <th scope="col" class="px-5 py-3">Mata Pelajaran</th>
                                <th scope="col" class="px-5 py-3">Penilaian</th>
                                <th scope="col" class="whitespace-nowrap px-5 py-3">Tanggal</th>
                                <th scope="col" class="px-5 py-3">Hasil</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 dark:divide-slate-700">
                            @foreach($visibleAssessments as $item)
                            <tr class="transition-colors hover:bg-slate-50 dark:hover:bg-slate-700">
                                <td class="px-5 py-4 font-medium text-slate-900 dark:text-white">
                                    {{ $item['assessment']->subject->nama_mapel ?? '-' }}
                                </td>
                                <td class="px-5 py-4">
                                    <div class="font-semibold text-slate-900 dark:text-white">
                                        {{ $item['assessment']->keterangan }}
                                    </div>
                                    <div class="mt-1 text-xs text-slate-600 dark:text-slate-300">
                                        {{ $item['assessment']->assessmentType->nama ?? 'Penilaian' }}
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-600 dark:text-slate-300">
                                    {{ $item['assessment']->tanggal->format('d M Y') }}
                                </td>
                                <td class="px-5 py-4 font-bold text-brand-800 dark:text-brand-200">
                                    {{ $item['result'] }}
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @else
                <p class="px-5 py-6 text-sm text-slate-600 dark:text-slate-300">Belum ada penilaian yang dibagikan untuk kelas Anda.</p>
                @endif
            </section>
            @endif

        </div>
    </div>
</x-app-layout>