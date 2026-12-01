<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold text-slate-950 dark:text-slate-100">Manajemen Siswa</h2>
    </x-slot>

    <div class="px-4 py-6 sm:px-6 sm:py-8 lg:px-8">
        <div class="mx-auto max-w-screen-2xl space-y-6">
            <section class="rounded-lg border border-slate-200 bg-white p-5 dark:border-slate-700 dark:bg-slate-800 sm:p-6">
                <form action="{{ route('teacher-students.index') }}" method="GET">
                    <label for="classroom_id" class="mb-2 block text-sm font-semibold text-slate-800 dark:text-slate-100">
                        Pilih kelas
                    </label>
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
                        <div class="w-full sm:max-w-md">
                            <select id="classroom_id" name="classroom_id" required
                                class="min-h-11 w-full rounded-md border-slate-300 text-sm focus:border-brand-700 focus:ring-brand-700 dark:border-slate-600 dark:bg-slate-700 dark:text-white">
                                <option value="">Pilih kelas untuk melihat daftar siswa</option>
                                @foreach($classrooms as $classroom)
                                <option value="{{ $classroom->hashid }}" @selected($selectedClassroom?->id === $classroom->id)>
                                    Kelas {{ $classroom->tingkat }} {{ $classroom->nama_kelas }}
                                    ({{ $classroom->academicYear->tahun_ajaran }})
                                </option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit"
                            class="inline-flex min-h-11 items-center justify-center rounded-md bg-brand-700 px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-brand-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700">
                            Tampilkan Siswa
                        </button>
                    </div>
                    @if($classrooms->isEmpty())
                    <p class="mt-3 text-sm text-slate-600 dark:text-slate-300">
                        Belum ada kelas aktif yang ditetapkan untuk Anda sebagai wali kelas.
                    </p>
                    @endif
                </form>
            </section>

            @if($selectedClassroom)
            <section class="overflow-hidden rounded-lg border border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-800">
                <div class="flex flex-col gap-4 border-b border-slate-200 p-5 dark:border-slate-700 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                    <div>
                        <h3 class="text-lg font-semibold text-slate-900 dark:text-white">
                            Kelas {{ $selectedClassroom->tingkat }} {{ $selectedClassroom->nama_kelas }}
                        </h3>
                        <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                            {{ $selectedClassroom->academicYear->tahun_ajaran }} · {{ $students->count() }} siswa
                        </p>
                    </div>
                    <div class="flex flex-col gap-2 sm:flex-row sm:flex-wrap">
                        <a href="{{ route('classrooms.export_excel', $selectedClassroom) }}"
                            class="inline-flex min-h-11 items-center justify-center rounded-md bg-brand-700 px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-brand-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700">
                            Download Excel
                        </a>
                        <a href="{{ route('classrooms.export_google_contacts', $selectedClassroom) }}"
                            class="inline-flex min-h-11 items-center justify-center rounded-md border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700 dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-700">
                            Ekspor Kontak CSV
                        </a>
                        <a href="{{ route('classrooms.download_photos', $selectedClassroom) }}"
                            class="inline-flex min-h-11 items-center justify-center rounded-md border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700 dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-700">
                            Download Foto
                        </a>
                        <a href="{{ route('extracurriculars.export', ['classroom_id' => $selectedClassroom->hashid]) }}"
                            class="inline-flex min-h-11 items-center justify-center rounded-md border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700 dark:border-slate-600 dark:text-slate-200 dark:hover:bg-slate-700">
                            Download Rekap Ekstrakurikuler
                        </a>
                    </div>
                </div>

                @if($students->isNotEmpty())
                <div class="overflow-x-auto focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700"
                    role="region" aria-label="Daftar siswa kelas terpilih" tabindex="0">
                    <table class="min-w-[48rem] w-full text-left text-sm">
                        <caption class="sr-only">
                            Daftar siswa kelas {{ $selectedClassroom->tingkat }} {{ $selectedClassroom->nama_kelas }}
                        </caption>
                        <thead class="bg-slate-50 text-xs font-semibold text-slate-600 dark:bg-slate-700 dark:text-slate-200">
                            <tr>
                                <th scope="col" class="px-5 py-3">No.</th>
                                <th scope="col" class="px-5 py-3">NISN / NIPD</th>
                                <th scope="col" class="px-5 py-3">Nama Siswa</th>
                                <th scope="col" class="px-5 py-3">Status Data</th>
                                <th scope="col" class="px-5 py-3">L/P</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 dark:divide-slate-700">
                            @foreach($students as $index => $student)
                            <tr class="transition-colors hover:bg-slate-50 dark:hover:bg-slate-700">
                                <td class="whitespace-nowrap px-5 py-4 font-medium text-slate-600 dark:text-slate-300">
                                    {{ $index + 1 }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-700 dark:text-slate-200">
                                    <span class="block">{{ $student->nisn ?? '-' }}</span>
                                    <span class="mt-1 block text-xs text-slate-600 dark:text-slate-300">{{ $student->nipd ?? '-' }}</span>
                                </td>
                                <td class="px-5 py-4 font-semibold text-slate-900 dark:text-white">
                                    <a href="{{ route('students.show', $student) }}" target="_blank"
                                        class="rounded-sm hover:text-brand-700 hover:underline focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-700 dark:hover:text-brand-200">
                                        {{ $student->nama_lengkap }}
                                    </a>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    @if(!empty($student->nik) || $student->address)
                                    <span class="font-medium text-emerald-800 dark:text-emerald-200">Data lengkap</span>
                                    @else
                                    <span class="font-medium text-rose-800 dark:text-rose-200">Belum lengkap</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-slate-700 dark:text-slate-200">
                                    {{ $student->jenis_kelamin }}
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @else
                <p class="px-5 py-8 text-center text-sm text-slate-600 dark:text-slate-300">
                    Belum ada siswa yang terdaftar di kelas ini.
                </p>
                @endif
            </section>
            @elseif($classrooms->isNotEmpty())
            <p class="rounded-lg border border-slate-200 bg-white px-5 py-8 text-center text-sm text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300">
                Pilih kelas untuk melihat daftar siswa dan mengunduh datanya.
            </p>
            @endif
        </div>
    </div>
</x-app-layout>
