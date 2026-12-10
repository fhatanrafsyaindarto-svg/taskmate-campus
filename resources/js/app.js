import './bootstrap';

// Komponen JavaScript Bootstrap (modal, dropdown, collapse, alert, dll.)
import * as bootstrap from 'bootstrap';

window.bootstrap = bootstrap;

/**
 * Tombol hapus dengan konfirmasi.
 * <button data-confirm-delete data-action="/tasks/1" data-message="...">
 */
document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-confirm-delete]');
    if (!button) return;

    event.preventDefault();
    const modal = document.getElementById('confirmDeleteModal');
    modal.querySelector('form').action = button.dataset.action;
    modal.querySelector('[data-message]').textContent = button.dataset.message || '';
    bootstrap.Modal.getOrCreateInstance(modal).show();
});

/**
 * Chip "pilihan cepat" mata kuliah di form tugas.
 * <button data-pick-course="ID" data-target="course_id">
 */
function highlightCourseChips(select) {
    document.querySelectorAll(`[data-target="${select.id}"]`).forEach((chip) => {
        const active = chip.dataset.pickCourse === select.value;
        chip.classList.toggle('btn-primary', active);
        chip.classList.toggle('btn-outline-primary', !active);
    });
}

document.addEventListener('click', (event) => {
    const chip = event.target.closest('[data-pick-course]');
    if (!chip) return;

    const select = document.getElementById(chip.dataset.target);
    select.value = chip.dataset.pickCourse;
    highlightCourseChips(select);
});

document.addEventListener('change', (event) => {
    if (event.target.matches('select[data-course-select]')) {
        highlightCourseChips(event.target);
    }
});

document.querySelectorAll('select[data-course-select]').forEach(highlightCourseChips);

/**
 * Form yang tersimpan otomatis setiap kali ada perubahan (kartu Pengaturan Aplikasi).
 * <form data-autosubmit>
 */
document.addEventListener('change', (event) => {
    const form = event.target.closest('form[data-autosubmit]');
    if (form) form.requestSubmit();
});

/**
 * Tombol "Bagikan progres".
 * HP: membuka menu bagikan bawaan (WhatsApp, dll). Laptop: teks disalin ke clipboard.
 * <button data-share-text="...">
 */
document.addEventListener('click', async (event) => {
    const button = event.target.closest('[data-share-text]');
    if (!button) return;

    const text = button.dataset.shareText;

    if (navigator.share) {
        try {
            await navigator.share({ title: 'TaskMate Campus', text });
        } catch (error) {
            // Pengguna menutup menu bagikan, tidak perlu melakukan apa-apa.
        }
        return;
    }

    try {
        await navigator.clipboard.writeText(text);
        showMiniToast('Teks progres disalin. Tempel di WhatsApp atau media sosial.');
    } catch (error) {
        window.prompt('Salin teks berikut:', text);
    }
});

/** Toast kecil sementara di bagian bawah layar. */
function showMiniToast(message) {
    const wrapper = document.createElement('div');
    wrapper.className = 'toast-container position-fixed start-50 translate-middle-x p-3';
    wrapper.style.bottom = '4.5rem';
    wrapper.style.zIndex = '1090';
    wrapper.innerHTML = `
        <div class="toast align-items-center text-bg-dark border-0" role="status" aria-live="polite">
            <div class="d-flex">
                <div class="toast-body"><i class="bi bi-clipboard-check me-1"></i></div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Tutup"></button>
            </div>
        </div>`;
    wrapper.querySelector('.toast-body').append(message); // append = teks aman, bukan HTML
    document.body.append(wrapper);

    const toastEl = wrapper.querySelector('.toast');
    toastEl.addEventListener('hidden.bs.toast', () => wrapper.remove());
    bootstrap.Toast.getOrCreateInstance(toastEl, { delay: 3000 }).show();
}

/**
 * Pop-up (toast) yang langsung tampil saat halaman dibuka, mis. pengingat setelah login.
 */
document.querySelectorAll('.toast[data-autoshow]').forEach((el) => {
    bootstrap.Toast.getOrCreateInstance(el).show();
});
