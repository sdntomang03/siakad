(() => {
    function renderState(button, isVisible) {
        const label = button.querySelector('[data-visibility-label]');
        const track = button.querySelector('[data-visibility-track]');
        const knob = button.querySelector('[data-visibility-knob]');

        button.setAttribute('aria-checked', String(isVisible));
        button.setAttribute(
            'aria-label',
            isVisible
                ? 'Sembunyikan penilaian dari peserta didik'
                : 'Tampilkan penilaian kepada peserta didik',
        );
        button.title = isVisible
            ? 'Sembunyikan dari peserta didik'
            : 'Tampilkan kepada peserta didik';
        label.textContent = isVisible ? 'Ditampilkan' : 'Disembunyikan';
        label.classList.toggle('text-brand-800', isVisible);
        label.classList.toggle('dark:text-brand-200', isVisible);
        label.classList.toggle('text-slate-600', !isVisible);
        label.classList.toggle('dark:text-slate-300', !isVisible);
        track.classList.toggle('bg-brand-700', isVisible);
        track.classList.toggle('bg-slate-400', !isVisible);
        track.classList.toggle('dark:bg-slate-600', !isVisible);
        knob.classList.toggle('translate-x-5', isVisible);
        knob.classList.toggle('translate-x-0', !isVisible);
    }

    document.addEventListener('submit', async (event) => {
        const form = event.target.closest('[data-assessment-visibility-form]');
        if (!form) {
            return;
        }

        event.preventDefault();

        const button = form.querySelector('[data-visibility-switch]');
        const status = form.querySelector('[data-visibility-status]');
        const errorMessage = form.querySelector('[data-visibility-error]');
        const csrfToken = form.querySelector('input[name="_token"]')?.value;
        const wasVisible = button.getAttribute('aria-checked') === 'true';
        const label = button.querySelector('[data-visibility-label]');

        errorMessage.textContent = '';
        errorMessage.classList.add('hidden');
        status.textContent = 'Menyimpan perubahan visibilitas.';
        label.textContent = 'Menyimpan...';
        button.disabled = true;
        button.setAttribute('aria-busy', 'true');

        try {
            if (!csrfToken) {
                throw new Error('Token keamanan tidak ditemukan. Muat ulang halaman lalu coba lagi.');
            }

            const response = await fetch(form.action, {
                method: 'PATCH',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            let payload;

            try {
                payload = await response.json();
            } catch {
                throw new Error('Server mengirim respons yang tidak dapat dibaca.');
            }

            if (!response.ok || payload.status !== 'success') {
                throw new Error(payload.message || 'Visibilitas penilaian gagal diperbarui.');
            }

            if (typeof payload.is_visible_to_students !== 'boolean') {
                throw new Error('Server tidak mengembalikan status visibilitas yang valid.');
            }

            renderState(button, payload.is_visible_to_students);
            status.textContent = payload.message;
        } catch (error) {
            renderState(button, wasVisible);
            status.textContent = 'Perubahan visibilitas gagal.';
            errorMessage.textContent = error instanceof Error
                ? error.message
                : 'Terjadi kesalahan saat memperbarui visibilitas.';
            errorMessage.classList.remove('hidden');
        } finally {
            button.disabled = false;
            button.removeAttribute('aria-busy');
        }
    });
})();
