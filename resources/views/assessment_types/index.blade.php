<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold text-slate-950 dark:text-slate-100">
            Jenis Penilaian
        </h2>
    </x-slot>

    <div class="mx-auto max-w-screen-2xl space-y-5 px-4 py-6 sm:px-6 sm:py-8 lg:px-8">
        <p class="max-w-3xl text-sm leading-6 text-slate-700 dark:text-slate-300">
            Atur nama, singkatan, dan bobot yang dipakai dalam perhitungan rekap nilai.
        </p>

        @if (session('success'))
            <div role="status" class="rounded-md border border-brand-600 bg-brand-50 px-4 py-3 text-sm text-brand-900 dark:border-brand-500 dark:bg-brand-900/30 dark:text-brand-100">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div role="alert" class="rounded-md border border-amber-700 bg-amber-50 px-4 py-3 text-sm text-amber-950 dark:border-amber-500 dark:bg-amber-950/40 dark:text-amber-100">
                {{ session('error') }}
            </div>
        @endif

        @if ($errors->any())
            <div role="alert" class="rounded-md border border-rose-700 bg-rose-50 px-4 py-3 text-sm text-rose-900 dark:border-rose-500 dark:bg-rose-950/40 dark:text-rose-100">
                <p class="font-semibold">Perubahan belum dapat disimpan.</p>
                <ul class="mt-1 list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @role('superadmin')
            <section class="rounded-lg border border-slate-200 bg-white p-4 dark:border-slate-700 dark:bg-slate-800 sm:p-5">
                <form action="{{ route('assessment-types.index') }}" method="GET">
                    <label for="school_id" class="mb-2 block text-sm font-medium text-slate-800 dark:text-slate-100">
                        Pilih sekolah
                    </label>
                    <select id="school_id" name="school_id" onchange="this.form.submit()"
                        class="min-h-11 w-full rounded-md border-slate-500 text-sm focus:border-brand-600 focus:ring-brand-600 dark:border-slate-500 dark:bg-slate-900 dark:text-white md:max-w-xl">
                        <option value="">Pilih sekolah untuk mengelola jenis penilaian</option>
                        @foreach ($schools as $school)
                            <option value="{{ $school->id }}" @selected($selectedSchoolId === $school->id)>
                                {{ $school->nama_sekolah }}
                            </option>
                        @endforeach
                    </select>
                </form>
            </section>
        @endrole

        @if ($selectedSchoolId)
            <section aria-labelledby="create-assessment-type-title" class="rounded-lg border border-slate-200 bg-white p-4 dark:border-slate-700 dark:bg-slate-800 sm:p-5">
                <div class="mb-4">
                    <h3 id="create-assessment-type-title" class="text-base font-semibold text-slate-900 dark:text-white">
                        Tambah jenis penilaian
                    </h3>
                </div>

                <form action="{{ route('assessment-types.store') }}" method="POST"
                    class="grid grid-cols-1 items-end gap-4 sm:grid-cols-2 xl:grid-cols-4"
                    x-data="{ submitting: false }" x-on:submit="submitting = true">
                    @csrf
                    @role('superadmin')
                        <input type="hidden" name="school_id" value="{{ $selectedSchoolId }}">
                    @endrole

                    <div>
                        <label for="nama" class="mb-1.5 block text-sm font-medium text-slate-800 dark:text-slate-100">
                            Nama jenis penilaian
                        </label>
                        <input id="nama" name="nama" type="text" value="{{ old('nama') }}" maxlength="255" required
                            class="min-h-11 w-full rounded-md border-slate-500 text-sm focus:border-brand-600 focus:ring-brand-600 dark:border-slate-500 dark:bg-slate-900 dark:text-white">
                    </div>

                    <div>
                        <label for="singkatan" class="mb-1.5 block text-sm font-medium text-slate-800 dark:text-slate-100">
                            Singkatan
                        </label>
                        <input id="singkatan" name="singkatan" type="text" value="{{ old('singkatan') }}" maxlength="255" required
                            class="min-h-11 w-full rounded-md border-slate-500 text-sm focus:border-brand-600 focus:ring-brand-600 dark:border-slate-500 dark:bg-slate-900 dark:text-white">
                    </div>

                    <div>
                        <label for="bobot" class="mb-1.5 block text-sm font-medium text-slate-800 dark:text-slate-100">
                            Bobot
                        </label>
                        <input id="bobot" name="bobot" type="number" value="{{ old('bobot', 1) }}" min="1" step="1" required
                            class="min-h-11 w-full rounded-md border-slate-500 text-sm focus:border-brand-600 focus:ring-brand-600 dark:border-slate-500 dark:bg-slate-900 dark:text-white">
                    </div>

                    <button type="submit" x-bind:disabled="submitting"
                        class="inline-flex min-h-11 items-center justify-center rounded-md bg-brand-700 px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-brand-800 active:bg-brand-900 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-700 disabled:cursor-not-allowed disabled:opacity-70">
                        <span x-text="submitting ? 'Menyimpan...' : 'Tambah jenis'">Tambah jenis</span>
                    </button>
                </form>
            </section>

            <section aria-labelledby="assessment-types-list-title" class="space-y-3">
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <h3 id="assessment-types-list-title" class="text-base font-semibold text-slate-900 dark:text-white">
                        Daftar jenis penilaian
                    </h3>
                    <p class="text-sm text-slate-700 dark:text-slate-300">
                        Bobot harus berupa bilangan bulat positif.
                    </p>
                </div>

                @forelse ($assessmentTypes as $assessmentType)
                    <article class="rounded-lg border border-slate-200 bg-white p-4 dark:border-slate-700 dark:bg-slate-800 sm:p-5">
                        <form action="{{ route('assessment-types.update', $assessmentType) }}" method="POST"
                            class="grid grid-cols-1 items-end gap-4 sm:grid-cols-2 xl:grid-cols-4"
                            x-data="{ submitting: false }" x-on:submit="submitting = true">
                            @csrf
                            @method('PATCH')

                            <div>
                                <label for="nama-{{ $assessmentType->id }}" class="mb-1.5 block text-sm font-medium text-slate-800 dark:text-slate-100">
                                    Nama jenis penilaian
                                </label>
                                <input id="nama-{{ $assessmentType->id }}" name="nama" type="text" value="{{ $assessmentType->nama }}" maxlength="255" required
                                    class="min-h-11 w-full rounded-md border-slate-500 text-sm focus:border-brand-600 focus:ring-brand-600 dark:border-slate-500 dark:bg-slate-900 dark:text-white">
                            </div>

                            <div>
                                <label for="singkatan-{{ $assessmentType->id }}" class="mb-1.5 block text-sm font-medium text-slate-800 dark:text-slate-100">
                                    Singkatan
                                </label>
                                <input id="singkatan-{{ $assessmentType->id }}" name="singkatan" type="text" value="{{ $assessmentType->singkatan }}" maxlength="255" required
                                    class="min-h-11 w-full rounded-md border-slate-500 text-sm focus:border-brand-600 focus:ring-brand-600 dark:border-slate-500 dark:bg-slate-900 dark:text-white">
                            </div>

                            <div>
                                <label for="bobot-{{ $assessmentType->id }}" class="mb-1.5 block text-sm font-medium text-slate-800 dark:text-slate-100">
                                    Bobot
                                </label>
                                <input id="bobot-{{ $assessmentType->id }}" name="bobot" type="number" value="{{ $assessmentType->bobot }}" min="1" step="1" required
                                    class="min-h-11 w-full rounded-md border-slate-500 text-sm focus:border-brand-600 focus:ring-brand-600 dark:border-slate-500 dark:bg-slate-900 dark:text-white">
                            </div>

                            <button type="submit" x-bind:disabled="submitting"
                                class="inline-flex min-h-11 items-center justify-center rounded-md border border-brand-700 px-4 py-2 text-sm font-semibold text-brand-900 transition-colors hover:bg-brand-50 active:bg-brand-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-700 dark:border-brand-400 dark:text-brand-100 dark:hover:bg-brand-900/40 dark:active:bg-brand-900/70 disabled:cursor-not-allowed disabled:opacity-70">
                                <span x-text="submitting ? 'Menyimpan...' : 'Simpan perubahan'">Simpan perubahan</span>
                            </button>
                        </form>

                        <div class="mt-3 flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 pt-3 dark:border-slate-700">
                            <p class="text-sm text-slate-700 dark:text-slate-300">
                                @if ($assessmentType->assessments_count > 0)
                                    Digunakan pada {{ $assessmentType->assessments_count }} penilaian. Jenis ini tidak dapat dihapus.
                                @else
                                    Belum digunakan pada penilaian.
                                @endif
                            </p>

                            @if ($assessmentType->assessments_count === 0)
                                <form action="{{ route('assessment-types.destroy', $assessmentType) }}" method="POST"
                                    x-data="{ deleting: false }"
                                    x-on:submit="if (confirm('Hapus jenis penilaian ini?')) { deleting = true } else { $event.preventDefault() }">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" x-bind:disabled="deleting"
                                        class="inline-flex min-h-11 items-center justify-center rounded-md border border-rose-700 px-4 py-2 text-sm font-semibold text-rose-900 transition-colors hover:bg-rose-50 active:bg-rose-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-700 dark:border-rose-500 dark:text-rose-100 dark:hover:bg-rose-950/40 dark:active:bg-rose-950/70 disabled:cursor-not-allowed disabled:opacity-70">
                                        <span x-text="deleting ? 'Menghapus...' : 'Hapus'">Hapus</span>
                                    </button>
                                </form>
                            @endif
                        </div>
                    </article>
                @empty
                    <div class="rounded-lg border border-slate-200 bg-white px-5 py-10 text-center dark:border-slate-700 dark:bg-slate-800">
                        <h4 class="text-base font-semibold text-slate-900 dark:text-white">Belum ada jenis penilaian</h4>
                        <p class="mt-1 text-sm text-slate-700 dark:text-slate-300">
                            Tambahkan jenis penilaian menggunakan formulir di atas.
                        </p>
                    </div>
                @endforelse
            </section>
        @else
            <section class="rounded-lg border border-slate-200 bg-white px-5 py-10 text-center dark:border-slate-700 dark:bg-slate-800">
                <h3 class="text-base font-semibold text-slate-900 dark:text-white">Pilih sekolah</h3>
                <p class="mt-1 text-sm text-slate-700 dark:text-slate-300">
                    Pilih sekolah di atas untuk melihat dan mengatur jenis penilaiannya.
                </p>
            </section>
        @endif
    </div>
</x-app-layout>
