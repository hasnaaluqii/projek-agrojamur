(function () {
    'use strict';

    const MAKS_BYTE = 2 * 1024 * 1024;
    const JENIS = ['image/jpeg', 'image/png', 'image/webp'];

    document.addEventListener('change', function (e) {
        const input = e.target;
        if (!input.matches || !input.matches('[data-foto-input]')) { return; }

        const file = input.files && input.files[0];
        if (!file) { return; }

        let pesan = null;
        if (JENIS.indexOf(file.type) === -1) { pesan = 'Foto harus berformat JPG, JPEG, PNG, atau WEBP.'; }
        else if (file.size > MAKS_BYTE) { pesan = 'Ukuran foto maksimal 2 MB.'; }

        if (pesan) {
            input.value = '';
            if (window.AGRO && window.AGRO.toast) { window.AGRO.toast('error', pesan); } else { window.alert(pesan); }
            return;
        }

        const form = input.closest('form[data-foto-form]');
        const label = form && form.querySelector('[data-foto-label] span');
        if (label) { label.textContent = 'Mengunggah...'; }
        if (form) { form.submit(); }
    });
})();