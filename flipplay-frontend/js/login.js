const flash = sessionStorage.getItem('flash');
if (flash) {
    showAlert(flash, flash.startsWith('403') ? 'error' : 'info');
    sessionStorage.removeItem('flash');
}

const form = $('#form');
handleSubmit(form, 'Masuk...', async () => {
    const result = await apiFetch('/auth/login', {
        method: 'POST',
        auth: false,
        body: JSON.stringify(Object.fromEntries(new FormData(form))),
    });
    session.save(result); // response auth tidak dibungkus { data }
    location.href = 'index.html';
});