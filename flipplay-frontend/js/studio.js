const form = $('#form');
let editingId = null;
let currentPage = 1;

function resetForm() {
    editingId = null;
    form.reset();
    showFieldErrors(form);
    $('#form-title').textContent = 'Tambah Konten';
    $('[type=submit]', form).textContent = 'Simpan';
    $('#cancel').classList.add('hidden');
}

function startEdit(media) {
    resetForm();
    editingId = media.id;
    for (const name of ['title', 'type', 'genre', 'release_year', 'description']) {
        form.elements[name].value = media[name] ?? '';
    }
    $('#form-title').textContent = `Edit: ${media.title}`;
    $('[type=submit]', form).textContent = 'Simpan Perubahan';
    $('#cancel').classList.remove('hidden');
    form.scrollIntoView({ behavior: 'smooth' });
}

async function save() {
    const body = new FormData(form);
    // Input file yang kosong tetap ikut terkirim, jadi buang dulu
    if (!form.elements.thumbnail.files.length) body.delete('thumbnail');

    // PHP tidak membaca multipart pada PATCH, jadi kirim POST + method spoofing
    if (editingId) body.append('_method', 'PATCH');

    await apiFetch(editingId ? `/creator/media/${editingId}` : '/creator/media', { method: 'POST', body });

    const message = editingId ? 'Konten berhasil diubah.' : 'Konten berhasil ditambahkan.';
    const page = editingId ? currentPage : 1;
    // Tunggu label tombol dipulihkan withLoading sebelum form direset
    setTimeout(resetForm);
    showAlert(message, 'success');
    load(page);
}

function thumbnailButton(media) {
    const input = el('input', { type: 'file', accept: 'image/jpeg,image/png,image/webp', className: 'hidden' });
    const button = el('button', { type: 'button', className: 'secondary', textContent: 'Ganti Cover', onclick: () => input.click() });

    input.addEventListener('change', async () => {
        const body = new FormData();
        body.append('thumbnail', input.files[0]);
        hideAlert();
        try {
            await withLoading(button, 'Mengunggah...', () =>
                apiFetch(`/creator/media/${media.id}/thumbnail`, { method: 'POST', body }));
            showAlert('Cover berhasil diganti.', 'success');
            load(currentPage);
        } catch (error) {
            showAlert(error.errors?.thumbnail?.join(' ') ?? error.message);
            input.value = '';
        }
    });

    return el('span', {}, button, input);
}

function deleteButton(media) {
    return el('button', {
        type: 'button',
        className: 'danger',
        textContent: 'Hapus',
        onclick: async (event) => {
            if (!confirm(`Hapus "${media.title}"? Tindakan ini tidak bisa dibatalkan.`)) return;
            hideAlert();
            try {
                await withLoading(event.target, 'Menghapus...', () =>
                    apiFetch(`/creator/media/${media.id}`, { method: 'DELETE' }));
                if (editingId === media.id) resetForm();
                showAlert('Konten berhasil dihapus.', 'success');
                load(currentPage);
            } catch (error) {
                showAlert(error.message);
                if (error.status === 404) load(currentPage);
            }
        },
    });
}

function load(page = 1) {
    currentPage = page;
    return loadList({
        endpoint: '/media',
        page,
        card: (media) => mediaCard(media,
            el('button', { type: 'button', textContent: 'Edit', onclick: () => startEdit(media) }),
            thumbnailButton(media),
            deleteButton(media)),
        emptyText: 'Belum ada konten.',
        reload: load,
    });
}

handleSubmit(form, 'Menyimpan...', save);
$('#cancel').addEventListener('click', resetForm);

requireRole('creator').then((allowed) => {
    if (!allowed) return;
    $('#content').classList.remove('hidden');
    load();
});
