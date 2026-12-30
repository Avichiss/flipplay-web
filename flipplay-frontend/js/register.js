const form = $('#form');
handleSubmit(form, 'Mendaftar...', async () => {
    await apiFetch('/auth/register', {
        method: 'POST',
        auth: false,
        body: JSON.stringify(Object.fromEntries(new FormData(form))),
    });
    // Register tidak mengembalikan token, jadi lanjut ke login
    sessionStorage.setItem('flash', 'Registrasi berhasil. Silakan login.');
    location.href = 'login.html';
});
