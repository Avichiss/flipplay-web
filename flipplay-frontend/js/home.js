const filter = $('#filter');

function borrowButton(media) {
    if (!session.token || session.role !== 'user') return null;
    return el('button', {
        type: 'button',
        textContent: 'Koleksi',
        onclick: async (event) => {
            hideAlert();
            try {
                await withLoading(event.target, 'Menambahkan ke koleksi...', () => apiFetch(`/users/${session.userId}/collection`, {
                    method: 'POST',
                    body: JSON.stringify({ media_id: media.id }),
                }));
                showAlert(`"${media.title}" masuk ke koleksimu.`, 'success');
            } catch (error) {
                showAlert(error.message);
            }
        },
    });
}

function load(page = 1) {
    const query = new URLSearchParams(new FormData(filter));
    return loadList({
        endpoint: `/media?${query}`,
        page,
        card: (media) => mediaCard(media, borrowButton(media)),
        emptyText: 'Tidak ada konten.',
        reload: load,
    });
}

filter.addEventListener('submit', (event) => {
    event.preventDefault();
    hideAlert();
    load();
});

load();
