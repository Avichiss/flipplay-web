// Sesi (token + data user) disimpan di localStorage
const session = {
    get token() { return localStorage.getItem('token'); },
    get role() { return localStorage.getItem('userRole'); },
    get userId() { return localStorage.getItem('userId'); },
    get name() { return localStorage.getItem('userName'); },
    save({ token, user }) {
        localStorage.setItem('token', token);
        localStorage.setItem('userRole', user.role);
        localStorage.setItem('userId', user.id);
        localStorage.setItem('userName', user.name);
    },
    clear() {
        ['token', 'userRole', 'userId', 'userName'].forEach((key) => localStorage.removeItem(key));
    },
};

// Pindah ke halaman login sambil membawa pesan yang ditampilkan di sana
function goToLogin(message) {
    sessionStorage.setItem('flash', message);
    location.replace('login.html');
}

function handleExpiredSession() {
    session.clear();
    goToLogin('Sesi kamu sudah berakhir. Silakan login lagi.');
}

// Semua request ke backend lewat sini.
// auth: false dipakai untuk register & login (401 di sana berarti password salah, bukan sesi habis)
async function apiFetch(endpoint, { auth = true, headers = {}, ...options } = {}) {
    const finalHeaders = { Accept: 'application/json', ...headers };
    if (auth && session.token) finalHeaders.Authorization = `Bearer ${session.token}`;
    // Untuk FormData, Content-Type diisi otomatis oleh browser (lengkap dengan boundary)
    if (options.body && !(options.body instanceof FormData)) finalHeaders['Content-Type'] = 'application/json';

    let response;
    try {
        response = await fetch(API_BASE_URL + endpoint, { ...options, headers: finalHeaders });
    } catch {
        throw new Error('Tidak bisa terhubung ke server. Pastikan "php artisan serve" sudah jalan.');
    }

    const data = await response.json().catch(() => ({}));

    if (response.status === 401 && auth) handleExpiredSession();

    if (!response.ok) {
        let message = data.message || `Request gagal (${response.status})`;
        if (response.status === 403) message = data.message || 'Anda tidak memiliki hak akses';
        if (response.status === 413) message = 'Ukuran file terlalu besar untuk server';
        const error = new Error(message);
        error.status = response.status;
        error.errors = data.errors || {};
        throw error;
    }

    return data;
}
