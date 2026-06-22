function peso(value) {
    return 'PHP ' + Number(value || 0).toLocaleString('en-PH', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    });
}

async function postForm(url, formData) {
    const response = await fetch(url, {
        method: 'POST',
        body: formData,
        headers: {'X-Requested-With': 'XMLHttpRequest'}
    });
    const data = await response.json();
    if (!response.ok || !data.ok) {
        throw new Error(data.message || 'Request failed');
    }
    return data;
}

function toast(message, type = 'success') {
    const wrap = document.getElementById('toastWrap') || document.body.appendChild(Object.assign(document.createElement('div'), {
        id: 'toastWrap',
        className: 'toast-container position-fixed top-0 end-0 p-3 no-print'
    }));
    const el = document.createElement('div');
    el.className = `toast align-items-center text-bg-${type} border-0`;
    el.innerHTML = `<div class="d-flex"><div class="toast-body">${message}</div><button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast"></button></div>`;
    wrap.appendChild(el);
    const instance = new bootstrap.Toast(el, {delay: 2400});
    instance.show();
    el.addEventListener('hidden.bs.toast', () => el.remove());
}
