@props(['item'])

<article
    class="flex min-w-0 flex-col rounded-lg border border-slate-200 bg-white p-4 transition-colors hover:border-brand-400 dark:border-slate-700 dark:bg-slate-800 dark:hover:border-brand-600">
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <p class="break-words text-sm font-semibold text-brand-800 dark:text-brand-200">
                {{ $item['assessment']->subject->nama_mapel ?? '-' }}
            </p>
            <p class="mt-1 break-words text-xs text-slate-500 dark:text-slate-400">
                {{ $item['assessment']->assessmentType->nama ?? 'Penilaian' }}
            </p>
        </div>
        <time class="shrink-0 text-right text-xs text-slate-500 dark:text-slate-400">
            {{ $item['assessment']->tanggal->format('d M Y') }}
        </time>
    </div>
    <h5 class="mt-4 break-words font-semibold leading-snug text-slate-900 dark:text-white">
        {{ $item['assessment']->keterangan }}
    </h5>
    <div class="mt-4 flex items-center justify-between gap-3 rounded-md bg-brand-50 px-3 py-2.5 dark:bg-brand-900/30">
        <span class="text-sm text-slate-700 dark:text-slate-200">Hasil</span>
        <span class="break-words text-right font-bold text-brand-900 dark:text-brand-100">
            {{ $item['result'] }}
        </span>
    </div>
</article>
