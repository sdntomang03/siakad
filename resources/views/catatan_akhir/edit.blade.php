<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <h2 class="text-xl font-semibold text-slate-950 dark:text-slate-100 leading-tight">
                Penyusunan Catatan Akhir: <span class="text-brand-600 dark:text-brand-400">{{ $student->nama_lengkap
                    ?? $student->nama }}</span>
            </h2>
            <a href="{{ route('catatan_akhir.index', ['classroom_id' => $classroom->id]) }}"
                class="inline-flex items-center px-4 py-2 bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-600 rounded-lg font-bold text-xs text-slate-700 dark:text-slate-300 uppercase tracking-widest shadow-sm hover:bg-slate-50 dark:hover:bg-slate-700 transition">
                &larr; Kembali
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if(session('success'))
            <div
                class="p-4 bg-emerald-50 dark:bg-emerald-900/30 border border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-400 rounded-md font-bold shadow-sm">
                {{ session('success') }}
            </div>
            @endif

            <!-- Kolom API Key AI -->
            <div
                class="bg-brand-50 dark:bg-brand-900/30 p-4 rounded-lg shadow-sm border border-brand-200 dark:border-brand-800/50 flex items-start gap-3">
                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5 text-brand-600 dark:text-brand-400 shrink-0"
                    viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                    stroke-linejoin="round">
                    <path d="m15.5 7.5 2.3 2.3a1 1 0 0 0 1.4 0l2.1-2.1a1 1 0 0 0 0-1.4L19 4l-4 4Z" />
                    <path d="m21 2-9.6 9.6" />
                    <path d="m5.4 16.6-2.1 2.1a1 1 0 0 0 0 1.4l2.2 2.2a1 1 0 0 0 1.4 0l2.1-2.1" />
                    <path d="M12 14v2" />
                    <path d="M14 12h2" />
                </svg>
                <div class="flex-1">
                    <label for="apiKey" class="mb-1 block text-xs font-medium text-brand-900 dark:text-brand-200">
                        DeepSeek API Key (opsional jika diatur di server)
                    </label>
                    <input type="password" id="apiKey" autocomplete="off" spellcheck="false"
                        placeholder="Masukkan DeepSeek API Key"
                        class="w-full bg-transparent border-none text-sm text-brand-900 dark:text-brand-100 placeholder-brand-400 dark:placeholder-brand-600 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-700 p-0">
                    <p class="mt-1 text-xs leading-5 text-brand-800 dark:text-brand-200">
                        Data siswa dan catatan yang digunakan untuk menyusun narasi dikirim ke DeepSeek. Kunci tidak disimpan aplikasi.
                    </p>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

                {{-- KOLOM KIRI: REKAP DATA (Untuk Dibaca AI) --}}
                <div class="lg:col-span-1 space-y-6">

                    {{-- 1. Rekap Absen & Piket --}}
                    <div
                        class="bg-white dark:bg-slate-800 p-5 rounded-lg shadow-sm border border-slate-200 dark:border-slate-700">
                        <h3
                            class="font-black text-slate-800 dark:text-slate-200 mb-4 border-b border-slate-100 dark:border-slate-700 pb-2 uppercase tracking-wider text-sm">
                            Absensi & Piket Harian</h3>

                        <div class="space-y-5">
                            <div>
                                <p class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Kehadiran
                                    Kelas</p>
                                <ul class="text-sm space-y-2">
                                    <li
                                        class="flex justify-between items-center bg-slate-50 dark:bg-slate-900/50 px-3 py-2 rounded-lg border border-slate-100 dark:border-slate-700/50">
                                        <span class="text-slate-600 dark:text-slate-400 font-medium">Sakit</span>
                                        <span class="font-bold text-amber-500" id="valSakit">{{ $sakit }} Hari</span>
                                    </li>
                                    <li
                                        class="flex justify-between items-center bg-slate-50 dark:bg-slate-900/50 px-3 py-2 rounded-lg border border-slate-100 dark:border-slate-700/50">
                                        <span class="text-slate-600 dark:text-slate-400 font-medium">Izin</span>
                                        <span class="font-bold text-blue-500" id="valIzin">{{ $izin }} Hari</span>
                                    </li>
                                    <li
                                        class="flex justify-between items-center bg-slate-50 dark:bg-slate-900/50 px-3 py-2 rounded-lg border border-slate-100 dark:border-slate-700/50">
                                        <span class="text-slate-600 dark:text-slate-400 font-medium">Alpha</span>
                                        <span class="font-bold text-rose-500" id="valAlpha">{{ $alpha }} Hari</span>
                                    </li>
                                </ul>
                            </div>

                            <div>
                                <p class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-2">Tugas
                                    Kebersihan (Piket)</p>
                                <ul class="text-sm space-y-2 mb-2">
                                    <li
                                        class="flex justify-between items-center bg-slate-50 dark:bg-slate-900/50 px-3 py-2 rounded-lg border border-slate-100 dark:border-slate-700/50">
                                        <span class="text-slate-600 dark:text-slate-400 font-medium">Terlaksana</span>
                                        <span class="font-bold text-emerald-500" id="valPiketBagus">{{ $piketTerlaksana
                                            }}x</span>
                                    </li>
                                    <li
                                        class="flex justify-between items-center bg-slate-50 dark:bg-slate-900/50 px-3 py-2 rounded-lg border border-slate-100 dark:border-slate-700/50">
                                        <span class="text-slate-600 dark:text-slate-400 font-medium">Mangkir</span>
                                        <span class="font-bold text-rose-500" id="valPiketBuruk">{{ $piketTidak
                                            }}x</span>
                                    </li>
                                </ul>
                                @if($catatanPiket->count() > 0)
                                <div class="text-[11px] text-slate-500 bg-rose-50 dark:bg-rose-900/20 p-2 rounded border border-rose-100 dark:border-rose-800/50"
                                    id="listPiketDetail">
                                    <strong>Alasan Mangkir:</strong>
                                    <ul class="list-disc list-inside mt-1">
                                        @foreach($catatanPiket as $cp)
                                        <li class="item-piket truncate" title="{{ $cp->catatan }}">{{ $cp->catatan }}
                                        </li>
                                        @endforeach
                                    </ul>
                                </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- 2. Rekap Nilai Ujian/Tes & Peringkat --}}
                    <div
                        class="bg-white dark:bg-slate-800 p-5 rounded-lg shadow-sm border border-slate-200 dark:border-slate-700">
                        <h3
                            class="font-black text-slate-800 dark:text-slate-200 mb-4 border-b border-slate-100 dark:border-slate-700 pb-2 uppercase tracking-wider text-sm">
                            Nilai Tes Akademik</h3>

                        {{-- Indikator Peringkat --}}
                        <div
                            class="mb-4 flex justify-between items-center bg-brand-50 dark:bg-brand-900/30 p-3 rounded-lg border border-brand-100 dark:border-brand-800/50">
                            <span
                                class="text-xs font-bold text-brand-800 dark:text-brand-300 uppercase tracking-wider">Peringkat
                                Kelas</span>
                            <span class="text-sm font-black text-brand-600 dark:text-brand-400" id="valPeringkat"
                                data-rank="{{ $studentRank }}" data-total="{{ $totalStudents }}">
                                {{ $studentRank !== '-' ? $studentRank . ' dari ' . $totalStudents . ' Siswa' : 'Belum
                                Terperingkat' }}
                            </span>
                        </div>

                        @if($rekapNilai->isNotEmpty())
                        <ul class="text-sm space-y-2" id="listNilaiTes">
                            @foreach($rekapNilai as $nilai)
                            <li class="item-nilai flex justify-between items-center bg-slate-50 dark:bg-slate-900/50 px-3 py-2 rounded-lg border border-slate-100 dark:border-slate-700/50"
                                data-text="{{ $nilai->nama_mapel }}: {{ $nilai->nilai_akhir }}">
                                <span class="text-slate-600 dark:text-slate-400 font-medium truncate pr-3">{{
                                    $nilai->nama_mapel }}</span>
                                <span class="font-black text-brand-600 dark:text-brand-400">{{ $nilai->nilai_akhir
                                    }}</span>
                            </li>
                            @endforeach
                        </ul>
                        @else
                        <div
                            class="text-center bg-slate-50 dark:bg-slate-900/50 p-4 rounded-md border border-slate-100 dark:border-slate-700/50">
                            <p class="text-sm text-slate-500 italic">Belum ada nilai ujian format tes.</p>
                        </div>
                        @endif
                    </div>

                    {{-- 3. Rekap Observasi Non-Tes --}}
                    <div
                        class="bg-white dark:bg-slate-800 p-5 rounded-lg shadow-sm border border-slate-200 dark:border-slate-700">
                        <h3
                            class="font-black text-slate-800 dark:text-slate-200 mb-4 border-b border-slate-100 dark:border-slate-700 pb-2 uppercase tracking-wider text-sm">
                            Observasi Praktik / Proyek</h3>
                        @if($rekapObservasi->isNotEmpty())
                        <ul class="text-sm space-y-3" id="listObservasi">
                            @foreach($rekapObservasi as $obs)
                            <li class="item-observasi bg-slate-50 dark:bg-slate-900/50 p-3 rounded-md border border-slate-100 dark:border-slate-700/50"
                                data-text="Mapel {{ $obs->nama_mapel }} kegiatan {{ $obs->kegiatan }} mendapat predikat {{ $obs->predikat }} (Catatan: {{ $obs->catatan }})">
                                <div class="flex justify-between items-center mb-1">
                                    <span class="font-bold text-slate-700 dark:text-slate-300 text-xs">{{
                                        $obs->nama_mapel }}</span>
                                    <span
                                        class="text-[10px] font-bold px-2 py-0.5 rounded uppercase tracking-wider
                                            {{ $obs->predikat == 'Sangat Baik' ? 'bg-emerald-100 text-emerald-700' : ($obs->predikat == 'Baik' ? 'bg-blue-100 text-blue-700' : ($obs->predikat == 'Cukup' ? 'bg-amber-100 text-amber-700' : 'bg-rose-100 text-rose-700')) }}">
                                        {{ $obs->predikat }}
                                    </span>
                                </div>
                                <p class="text-xs text-slate-500 dark:text-slate-400 italic mb-1">{{ $obs->kegiatan }}
                                </p>
                                <p class="text-xs text-slate-600 dark:text-slate-300">"{{ $obs->catatan }}"</p>
                            </li>
                            @endforeach
                        </ul>
                        @else
                        <div
                            class="text-center bg-slate-50 dark:bg-slate-900/50 p-4 rounded-md border border-slate-100 dark:border-slate-700/50">
                            <p class="text-sm text-slate-500 italic">Belum ada penilaian praktik atau proyek.</p>
                        </div>
                        @endif
                    </div>

                    {{-- 4. Rekap Catatan Guru --}}
                    <div
                        class="bg-white dark:bg-slate-800 p-5 rounded-lg shadow-sm border border-slate-200 dark:border-slate-700">
                        <h3
                            class="font-black text-slate-800 dark:text-slate-200 mb-4 border-b border-slate-100 dark:border-slate-700 pb-2 uppercase tracking-wider text-sm">
                            Jurnal Perilaku Guru</h3>
                        @if($teacherNotes->isEmpty())
                        <div class="text-center bg-slate-50 dark:bg-slate-900/50 p-4 rounded-md border border-slate-100 dark:border-slate-700/50"
                            id="listCatatan">
                            <p class="text-sm text-slate-500 italic">Tidak ada catatan perilaku/prestasi.</p>
                        </div>
                        @else
                        <ul class="text-sm space-y-3" id="listCatatan">
                            @foreach($teacherNotes as $note)
                            <li
                                class="bg-slate-50 dark:bg-slate-900/50 p-4 rounded-md border border-slate-100 dark:border-slate-700/50">
                                <div class="flex justify-between items-center mb-2">
                                    <span
                                        class="inline-block px-2 py-1 bg-brand-100 text-brand-700 dark:bg-brand-900/30 dark:text-brand-400 text-[10px] font-bold uppercase rounded tracking-wider type-catatan">{{
                                        $note->jenis_catatan }}</span>
                                </div>
                                <p class="text-slate-600 dark:text-slate-300 leading-relaxed mt-1 isi-catatan">{{
                                    $note->catatan }}</p>
                            </li>
                            @endforeach
                        </ul>
                        @endif
                    </div>
                </div>

                {{-- KOLOM KANAN: FORM WALI KELAS --}}
                <div class="lg:col-span-2">
                    <div
                        class="bg-white dark:bg-slate-800 p-6 sm:p-8 rounded-lg shadow-sm border border-slate-200 dark:border-slate-700 sticky top-6">

                        <div
                            class="mb-8 border-b border-slate-100 dark:border-slate-700 pb-4 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
                            <div>
                                <h3
                                    class="text-xl font-black text-slate-800 dark:text-slate-200 uppercase tracking-tight">
                                    Verifikasi & Kesimpulan Akhir</h3>
                                <p class="text-sm text-slate-500 dark:text-slate-400 mt-1">Isi manual atau gunakan AI
                                    untuk memproses ringkasan data di panel kiri.</p>
                            </div>

                            {{-- Tombol Generate AI --}}
                            <button type="button" onclick="generateCatatanAI()" id="btnGenerateAI"
                                class="inline-flex min-h-11 items-center gap-2 rounded-md bg-brand-700 px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-brand-800">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24"
                                    stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M13 10V3L4 14h7v7l9-11h-7z" />
                                </svg>
                                <span id="textGenerateAI">Generate Draft Pakai AI</span>
                            </button>
                        </div>

                        <form action="{{ route('catatan_akhir.update', [$student->id, $classroom->id]) }}" method="POST"
                            class="space-y-6">
                            @csrf
                            <input type="hidden" name="academic_year_id" value="{{ $active_academic_year_id }}">
                            <input type="hidden" name="piket_terlaksana" value="{{ $piketTerlaksana }}">
                            <input type="hidden" name="piket_tidak_terlaksana" value="{{ $piketTidak }}">

                            {{-- Penyesuaian Angka Kehadiran --}}
                            <div
                                class="bg-slate-50 dark:bg-slate-900/30 p-5 rounded-md border border-slate-100 dark:border-slate-700/50">
                                <h4
                                    class="font-bold text-slate-700 dark:text-slate-300 mb-4 text-sm uppercase tracking-wider">
                                    Validasi Data Kehadiran</h4>
                                <div class="grid grid-cols-3 gap-4">
                                    <div>
                                        <label
                                            class="block text-xs font-bold text-slate-500 dark:text-slate-400 mb-2">Sakit
                                            (Hari)</label>
                                        <input type="number" name="sakit" id="inputSakit"
                                            value="{{ old('sakit', $finalNote->sakit ?? $sakit) }}" min="0"
                                            class="w-full rounded-lg border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-900 dark:text-slate-100 px-4 py-2 focus:ring-brand-500 focus:border-brand-500 transition shadow-sm">
                                    </div>
                                    <div>
                                        <label
                                            class="block text-xs font-bold text-slate-500 dark:text-slate-400 mb-2">Izin
                                            (Hari)</label>
                                        <input type="number" name="izin" id="inputIzin"
                                            value="{{ old('izin', $finalNote->izin ?? $izin) }}" min="0"
                                            class="w-full rounded-lg border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-900 dark:text-slate-100 px-4 py-2 focus:ring-brand-500 focus:border-brand-500 transition shadow-sm">
                                    </div>
                                    <div>
                                        <label
                                            class="block text-xs font-bold text-slate-500 dark:text-slate-400 mb-2">Alpha
                                            (Hari)</label>
                                        <input type="number" name="alpha" id="inputAlpha"
                                            value="{{ old('alpha', $finalNote->alpha ?? $alpha) }}" min="0"
                                            class="w-full rounded-lg border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-900 dark:text-slate-100 px-4 py-2 focus:ring-brand-500 focus:border-brand-500 transition shadow-sm">
                                    </div>
                                </div>
                            </div>

                            {{-- Catatan Final Wali Kelas --}}
                            <div class="relative">
                                <label
                                    class="block text-sm font-bold text-slate-700 dark:text-slate-300 mb-2">Kesimpulan
                                    Akhir & Saran (Tercetak di Raport)</label>
                                <textarea name="catatan_akhir" id="catatanAkhir" rows="12" required
                                    class="w-full rounded-md border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-700 text-slate-900 dark:text-slate-100 p-4 focus:ring-brand-500 focus:border-brand-500 transition shadow-sm leading-relaxed"
                                    placeholder="Cth: Ananda {{ $student->nama_lengkap ?? 'Siswa' }} menunjukkan peningkatan yang luar biasa pada aspek akademik, namun perlu ditingkatkan kembali kedisiplinannya...">{{ old('catatan_akhir', $finalNote->catatan_akhir ?? '') }}</textarea>
                            </div>

                            {{-- Tombol Simpan --}}
                            <div class="pt-4 border-t border-slate-100 dark:border-slate-700">
                                <button type="submit"
                                    class="w-full bg-slate-800 hover:bg-slate-900 dark:bg-brand-600 dark:hover:bg-brand-700 text-white font-bold py-3.5 px-4 rounded-md shadow-md transition flex justify-center items-center gap-2">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M5 13l4 4L19 7"></path>
                                    </svg>
                                    Simpan Catatan ke Database
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

            </div>
        </div>
    </div>

    <!-- Script Generasi AI DeepSeek -->
    <script>
        async function generateCatatanAI() {
            const apiKey = document.getElementById('apiKey').value.trim();

            const btn = document.getElementById('btnGenerateAI');
            const txt = document.getElementById('textGenerateAI');
            const targetTextarea = document.getElementById('catatanAkhir');

            // Simpan state awal tombol
            btn.disabled = true;
            btn.classList.add('opacity-75', 'cursor-not-allowed', 'animate-pulse');
            txt.innerText = "Membaca & Memproses Data...";

            try {
                // 1. Kumpulkan Data Langsung dari Blade (Mencegah input tersangkut)
                const namaSiswa = "{{ $student->nama_lengkap ?? $student->nama }}";
                const sakit = document.getElementById('inputSakit').value || 0;
                const izin = document.getElementById('inputIzin').value || 0;
                const alpha = document.getElementById('inputAlpha').value || 0;

                const piketBagus = {{ $piketTerlaksana }};
                const piketBuruk = {{ $piketTidak }};

                const rankElem = document.getElementById('valPeringkat');
                const rankData = rankElem.getAttribute('data-rank');
                const totalData = rankElem.getAttribute('data-total');
                const stringPeringkat = rankData !== '-' ? `${rankData} dari ${totalData} siswa` : 'Belum ada peringkat';

                // Susun Catatan Piket Detail
                let stringPiketDetail = "";
                const listPiket = document.querySelectorAll('.item-piket');
                if(listPiket.length > 0) {
                    let arr = [];
                    listPiket.forEach(li => arr.push(li.innerText));
                    stringPiketDetail = arr.join('; ');
                }

                // Susun Nilai Ujian Tes
                let stringNilaiTes = "";
                const listNilaiTes = document.querySelectorAll('.item-nilai');
                if(listNilaiTes.length > 0) {
                    let arr = [];
                    listNilaiTes.forEach(li => arr.push(li.getAttribute('data-text')));
                    stringNilaiTes = arr.join(', ');
                } else {
                    stringNilaiTes = "Belum ada riwayat nilai ujian tertulis.";
                }

                // Susun Nilai Observasi Non-Tes
                let stringObservasi = "";
                const listObs = document.querySelectorAll('.item-observasi');
                if(listObs.length > 0) {
                    let arr = [];
                    listObs.forEach(li => arr.push(li.getAttribute('data-text')));
                    stringObservasi = arr.join(' | ');
                } else {
                    stringObservasi = "Belum ada penilaian praktik atau proyek.";
                }

                // Susun Catatan Guru Mapel
                let stringCatatanGuru = "";
                const listCatatan = document.querySelectorAll('#listCatatan li');
                if(listCatatan.length > 0) {
                    let arr = [];
                    listCatatan.forEach(li => {
                        let tipe = li.querySelector('.type-catatan') ? li.querySelector('.type-catatan').innerText : '';
                        let isi = li.querySelector('.isi-catatan') ? li.querySelector('.isi-catatan').innerText : '';
                        if(tipe && isi) arr.push(`(${tipe}) ${isi}`);
                    });
                    stringCatatanGuru = arr.join(' | ');
                } else {
                    stringCatatanGuru = "Tidak ada catatan pelanggaran atau prestasi mencolok.";
                }

                // 2. Siapkan prompt catatan rapor
              const prompt = `
Kamu adalah Wali Kelas yang suportif, bijaksana, dan profesional di sekolah dasar. Kamu memahami psikologi perkembangan anak, menguasasi public speaking, dan mampu menyusun narasi catatan akhir semester yang hangat, sopan, dan rapi. Kamu akan menulis catatan akhir semester untuk seorang siswa berdasarkan data yang diberikan. Gunakan data ini untuk menyusun narasi yang sesuai dengan konteks akademik, kehadiran, kedisiplinan, dan perilaku siswa.

<data_siswa>
Nama: ${namaSiswa}
Kehadiran: Sakit ${sakit} hari, Izin ${izin} hari, Tanpa Keterangan/Alpha ${alpha} hari
Peringkat Kelas: ${stringPeringkat}
Piket: Terlaksana ${piketBagus} kali, Mangkir ${piketBuruk} kali${stringPiketDetail ? `, alasan sering mangkir: ${stringPiketDetail}` : ''}
Rata-rata Nilai Akademik (Tes): ${stringNilaiTes}
Nilai Observasi (Praktik/Proyek): ${stringObservasi}
Riwayat Perilaku/Jurnal Guru: ${stringCatatanGuru || 'Tidak ada catatan khusus'}
</data_siswa>

Tugas:
Tulis satu paragraf narasi catatan akhir semester untuk siswa di atas berdasarkan data yang tersedia. Jangan mengarang informasi, nilai, atau kejadian yang tidak ada di data.

Aturan Penulisan (WAJIB dipatuhi):
1. Hasilkan HANYA satu paragraf, 4-6 kalimat, sekitar 90-120 kata. Jangan membuat catatan pendek satu atau dua kalimat. Periksa panjang tulisan sebelum menjawab. Tanpa list, tanpa markdown (bintang/tebal), tanpa kalimat pembuka atau penutup basa-basi. Langsung teks narasi.
2. Sebut siswa sebagai "Ananda ${namaSiswa}" satu kali di awal paragraf, selanjutnya gunakan kata ganti agar tidak diulang-ulang.
3. Bahas perkembangan akademik secara umum. Jangan menyebut nama mata pelajaran, materi, topik, atau judul kegiatan tertentu, terutama jika informasinya tidak lengkap. Jangan menebak rincian. Jika data akademik cukup, rangkum kecenderungan atau capaian secara umum tanpa menyebut nilai atau peringkat secara rinci.
4. Sampaikan data kehadiran dan kedisiplinan secara kualitatif (misalnya "kehadiran sangat baik" atau "perlu ditingkatkan kedisiplinannya"), bukan menyebut angka mentah, kecuali angkanya memang signifikan untuk ditonjolkan.
5. Jika ada catatan guru atau wali kelas, termasuk catatan pelanggaran dan perilaku, masukkan inti yang relevan secara objektif, santun, dan membina. Jangan menghakimi, memberi label, atau membesar-besarkan kejadian. Jika tidak ada catatan, jangan mengarang kejadian atau pelanggaran.
6. Berikan arahan atau dorongan yang sesuai dengan data. Jika data terbatas, gunakan saran umum yang netral, bukan fakta atau pencapaian yang dibuat-buat. Jangan membuat paragraf lebih pendek hanya karena rincian data terbatas.
7. Gunakan bahasa Indonesia baku yang sopan, hangat, dan rapi. Jangan menggunakan kata sempurna, luar biasa, hebat, atau kata-kata hiperbola.
`;

                const response = await fetch(@json(route('ai.deepseek.completions')), {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    },
                    body: JSON.stringify({
                        api_key: apiKey,
                        messages: [{ role: 'user', content: prompt }],
                        temperature: 0.7,
                        max_tokens: 1024,
                    }),
                });

                const data = await response.json();
                if (!response.ok) {
                    throw new Error(data.message || "Permintaan ke DeepSeek gagal.");
                }

                if (data.finish_reason === 'length') {
                    throw new Error('Jawaban DeepSeek terpotong. Coba generate ulang.');
                }

                const resultText = data.content?.trim();
                if (!resultText) {
                        throw new Error('DeepSeek tidak mengembalikan catatan.');
                }

                targetTextarea.value = resultText;

            } catch (error) {
                console.error(error);
                alert("Gagal memproses AI: " + error.message);
            } finally {
                // Kembalikan state tombol
                btn.disabled = false;
                btn.classList.remove('opacity-75', 'cursor-not-allowed', 'animate-pulse');
                txt.innerText = "Generate Ulang dengan AI";
            }
        }
    </script>
</x-app-layout>