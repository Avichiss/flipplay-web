const $ = (selector, root = document) => root.querySelector(selector);

// Membuat elemen. Teks selalu lewat textContent (bukan innerHTML) supaya aman dari XSS
function el(tag, props = {}, ...children) {
    const node = Object.assign(document.createElement(tag), props);
    node.append(...children.filter(Boolean));
    return node;
}

function showAlert(message, type = 'error') {
    const box = $('#alert');
    box.textContent = message;
    box.className = `alert ${type}`;
    box.scrollIntoView({ block: 'nearest' });
}

function hideAlert() {
    $('#alert').className = 'alert hidden';
}

function showFieldErrors(form, errors = {}) {
    form.querySelectorAll('[data-error]').forEach((node) => {
        node.textContent = errors[node.dataset.error]?.join(' ') ?? '';
    });
}

// Menonaktifkan tombol selama request berjalan (mencegah double submit)
async function withLoading(button, label, task) {
    const original = button.textContent;
    button.disabled = true;
    button.textContent = label;
    try {
        return await task();
    } finally {
        button.disabled = false;
        button.textContent = original;
    }
}

// Submit form standar: bersihkan error, loading, lalu tampilkan error per field
function handleSubmit(form, loadingLabel, task) {
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        hideAlert();
        showFieldErrors(form);
        try {
            await withLoading($('[type=submit]', form), loadingLabel, task);
        } catch (error) {
            showFieldErrors(form, error.errors);
            showAlert(error.status === 422 ? 'Periksa lagi isian yang ditandai.' : error.message);
        }
    });
}

function mediaCard(media, ...actions) {
    const cover = media.thumbnail_url
        ? el('a', { href: media.thumbnail_url, target: '_blank', rel: 'noopener' },
            el('img', { src: media.thumbnail_url, alt: `Cover ${media.title}`, className: 'cover' }))
        : el('div', { className: 'cover empty', textContent: 'Belum ada cover' });
    const meta = [media.type, media.genre, media.release_year].filter(Boolean).join(' · ');

    return el('article', { className: 'card' },
        cover,
        el('div', { className: 'card-body' },
            el('h3', { textContent: media.title }),
            el('p', { className: 'muted', textContent: meta }),
            el('p', { textContent: media.description ?? '' }),
            el('div', { className: 'actions' }, ...actions)));
}

// Ambil daftar ber-pagination lalu render, lengkap dengan loading dan pesan error
async function loadList({ endpoint, page, card, emptyText, reload }) {
    const list = $('#list');
    const pager = $('#pager');
    list.replaceChildren(el('p', { className: 'muted', textContent: 'Memuat data...' }));
    pager.replaceChildren();

    try {
        const separator = endpoint.includes('?') ? '&' : '?';
        const { data, meta } = await apiFetch(`${endpoint}${separator}page=${page}`);

        // Misalnya item terakhir di halaman ini baru dihapus
        if (!data.length && page > 1) return reload(page - 1);

        list.replaceChildren(...data.map(card));
        if (!data.length) list.append(el('p', { className: 'muted', textContent: emptyText }));

        if (meta.last_page > 1) {
            const button = (text, target, disabled) =>
                el('button', { type: 'button', className: 'secondary', textContent: text, disabled, onclick: () => reload(target) });
            pager.append(
                button('Sebelumnya', meta.current_page - 1, meta.current_page === 1),
                el('span', { textContent: `Halaman ${meta.current_page} dari ${meta.last_page}` }),
                button('Berikutnya', meta.current_page + 1, meta.current_page === meta.last_page));
        }
    } catch (error) {
        list.replaceChildren();
        showAlert(error.message);
    }
}

// Menu atas menyesuaikan status login dan role
function renderNav() {
    const current = location.pathname.split('/').pop() || 'index.html';
    const link = (href, text, extra = '') =>
        el('a', { href, textContent: text, className: `${extra} ${href === current ? 'active' : ''}`.trim() });
    const links = [link('index.html', 'Beranda')];

    if (session.token) {
        if (session.role === 'user') links.push(link('collection.html', 'Koleksi Saya'));
        if (session.role === 'creator') links.push(link('studio.html', 'Creator Studio'));
        links.push(el('span', { className: 'muted user', textContent: `${session.name} (${session.role})` }));
        links.push(el('button', {
            type: 'button',
            className: 'secondary',
            textContent: 'Logout',
            onclick: (event) => withLoading(event.target, 'Keluar...', logout),
        }));
    } else {
        links.push(link('login.html', 'Login'), link('register.html', 'Register', 'cta'));
    }

    $('#nav').replaceChildren(el('strong', { textContent: 'FlipPlay' }), ...links);
}

async function logout() {
    try {
        // auth default: token dikirim supaya di-invalidasi server
        await apiFetch('/auth/logout', { method: 'POST' });
        sessionStorage.setItem('flash', 'Berhasil logout.');
    } catch (error) {
        if (error.status === 401) return; // sudah ditangani handleExpiredSession
        sessionStorage.setItem('flash', 'Kamu sudah keluar, tapi server tidak bisa dihubungi.');
    }
    session.clear();
    location.replace('login.html');
}

// Halaman 403: sudah login, tapi role-nya tidak boleh membuka halaman ini
function showForbidden(requiredRole, user) {
    const home = {
        user: { href: 'collection.html', text: 'Buka Koleksi Saya' },
        creator: { href: 'studio.html', text: 'Buka Creator Studio' },
    }[user.role];

    document.title = 'Akses ditolak | FlipPlay';
    $('main').replaceChildren(el('section', { className: 'panel forbidden' },
        el('div', { className: 'forbidden-icon', textContent: '🔒', ariaHidden: 'true' }),
        el('p', { className: 'forbidden-code', textContent: '403' }),
        el('h1', { textContent: 'Akses ditolak' }),
        el('p', { textContent: `Halaman ini khusus akun ${requiredRole}.` }),
        el('p', { className: 'muted', textContent: `Kamu sedang login sebagai ${user.name} (${user.role}).` }),
        el('div', { className: 'forbidden-actions' },
            home && el('a', { className: 'button', href: home.href, textContent: home.text }),
            el('a', { className: 'button secondary', href: 'index.html', textContent: 'Ke Beranda' })),
        el('button', {
            type: 'button',
            className: 'link',
            textContent: 'Login dengan akun lain',
            onclick: (event) => withLoading(event.target, 'Keluar...', logout),
        })));
}

// Halaman dengan syarat role. Yang memutuskan boleh atau tidak adalah server
async function requireRole(role) {
    if (!session.token) {
        goToLogin('Silakan login dulu.');
        return false;
    }
    try {
        await apiFetch(`/${role}/access`); // server membalas 403 kalau role salah
        return true;
    } catch (error) {
        if (error.status !== 403) {
            showAlert(error.message);
            return false;
        }
    }
    try {
        const { data } = await apiFetch('/auth/me');
        // Samakan sesi dengan jawaban server supaya menu atas tidak salah
        session.save({ token: session.token, user: data });
        renderNav();
        showForbidden(role, data);
    } catch (error) {
        showAlert(error.message);
    }
    return false;
}

window.addEventListener('DOMContentLoaded', renderNav);
