function returnButton(media) {
    return el('button', {
        type: 'button',
        className: 'danger',
        textContent: 'Hapus Koleksi',
        onclick: async (event) => {
            if (!confirm(`Hapus "${media.title}" dari koleksi?`)) return;
            hideAlert();
            try {
                await withLoading(event.target, 'Memproses...', () =>
                    apiFetch(`/users/${session.userId}/collection/${media.id}`, { method: 'DELETE' }));
                showAlert(`"${media.title}" sudah dihapus dari koleksi.`, 'success');
                load(currentPage);
            } catch (error) {
                showAlert(error.message);
            }
        },
    });
}

let currentPage = 1;
function load(page = 1) {
    currentPage = page;
    return loadList({
        endpoint: `/users/${session.userId}/collection`,
        page,
        card: (media) => mediaCard(media, returnButton(media)),
        emptyText: 'Koleksimu masih kosong.',
        reload: load,
    });
}

requireRole('user').then((allowed) => {
    if (!allowed) return;
    $('#content').classList.remove('hidden');
    load();
});
