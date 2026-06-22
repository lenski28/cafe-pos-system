const cart = new Map();

function cartTotals() {
    const subtotal = [...cart.values()].reduce((sum, item) => sum + item.price * item.qty, 0);
    const discountSelect = document.getElementById('discountType');
    const selected = discountSelect.selectedOptions[0];
    const type = discountSelect.value;
    let discount = 0;
    const manual = Number(document.getElementById('discountValue').value || 0);
    if (selected?.dataset.rate) discount = subtotal * Number(selected.dataset.rate) / 100;
    if (type === 'Custom % Discount') discount = subtotal * manual / 100;
    if (type === 'Fixed Amount Discount') discount = manual;
    discount = Math.min(discount, subtotal);
    const total = subtotal - discount;
    const method = document.getElementById('paymentMethod').value;
    const paid = method === 'Split'
        ? Number(document.getElementById('splitCash').value || 0) + Number(document.getElementById('splitDigital').value || 0)
        : Number(document.getElementById('amountPaid').value || 0);
    const change = Math.max(0, paid - total);
    return {subtotal, discount, total, paid, change};
}

function renderCart() {
    const rows = document.getElementById('cartRows');
    if (cart.size === 0) {
        rows.innerHTML = '<tr><td colspan="4" class="text-muted">Cart is empty.</td></tr>';
    } else {
        rows.innerHTML = [...cart.values()].map(item => `
            <tr>
                <td><div class="fw-semibold">${item.name}</div><div class="small text-muted">${peso(item.price)}</div></td>
                <td><input class="form-control form-control-sm qty-control" type="number" min="1" max="${item.stock}" value="${item.qty}" data-qty="${item.id}"></td>
                <td class="text-end">${peso(item.price * item.qty)}</td>
                <td><button class="btn btn-sm btn-outline-danger" data-remove="${item.id}"><i class="bi bi-x"></i></button></td>
            </tr>
        `).join('');
    }
    const totals = cartTotals();
    document.getElementById('subtotalText').textContent = peso(totals.subtotal);
    document.getElementById('discountText').textContent = peso(totals.discount);
    document.getElementById('totalText').textContent = peso(totals.total);
    document.getElementById('changeText').textContent = peso(totals.change);
}

document.getElementById('productGrid')?.addEventListener('click', event => {
    const card = event.target.closest('.product-card');
    if (!card || card.classList.contains('unavailable')) return;
    const item = JSON.parse(card.dataset.item);
    const existing = cart.get(item.id) || {...item, qty: 0};
    if (existing.qty >= item.stock) return toast('Not enough stock.', 'warning');
    existing.qty++;
    cart.set(item.id, existing);
    renderCart();
});

document.getElementById('cartRows')?.addEventListener('input', event => {
    if (!event.target.dataset.qty) return;
    const id = Number(event.target.dataset.qty);
    const item = cart.get(id);
    item.qty = Math.max(1, Math.min(Number(event.target.value), item.stock));
    cart.set(id, item);
    renderCart();
});

document.getElementById('cartRows')?.addEventListener('click', event => {
    const btn = event.target.closest('[data-remove]');
    if (!btn) return;
    cart.delete(Number(btn.dataset.remove));
    renderCart();
});

['discountType', 'discountValue', 'amountPaid', 'splitCash', 'splitDigital'].forEach(id => document.getElementById(id)?.addEventListener('input', renderCart));

document.getElementById('paymentMethod')?.addEventListener('change', event => {
    const ref = document.getElementById('paymentReference');
    const split = event.target.value === 'Split';
    ref.classList.toggle('d-none', event.target.value === 'Cash' || split);
    document.getElementById('splitPanel').classList.toggle('d-none', !split);
    document.getElementById('amountPaid').classList.toggle('d-none', split);
    document.getElementById('amountPaid').placeholder = event.target.value === 'Cash' ? 'Amount paid' : 'Amount received';
    renderCart();
});

document.querySelectorAll('.category-filter').forEach(btn => btn.addEventListener('click', () => {
    document.querySelectorAll('.category-filter').forEach(b => b.classList.replace('btn-dark', 'btn-outline-dark'));
    btn.classList.replace('btn-outline-dark', 'btn-dark');
    filterProducts();
}));

document.getElementById('productSearch')?.addEventListener('input', filterProducts);

function filterProducts() {
    const active = document.querySelector('.category-filter.btn-dark')?.dataset.category || '';
    const q = document.getElementById('productSearch').value.toLowerCase();
    document.querySelectorAll('.product-wrap').forEach(wrap => {
        const okCategory = !active || wrap.dataset.category === active;
        const okSearch = !q || wrap.dataset.name.includes(q);
        wrap.classList.toggle('d-none', !(okCategory && okSearch));
    });
}

document.getElementById('checkoutBtn')?.addEventListener('click', async () => {
    const totals = cartTotals();
    const method = document.getElementById('paymentMethod').value;
    const reference = document.getElementById('paymentReference').value.trim();
    const splitReference = document.getElementById('splitReference').value.trim();
    if (cart.size === 0) return toast('Add at least one item.', 'warning');
    if (method !== 'Cash' && method !== 'Split' && !reference) return toast('Reference number is required.', 'warning');
    if (method === 'Split' && !splitReference) return toast('Split payment reference is required.', 'warning');
    if (totals.paid < totals.total) return toast('Payment is insufficient.', 'warning');

    const payload = new FormData();
    payload.append('items', JSON.stringify([...cart.values()]));
    payload.append('discount_type', document.getElementById('discountType').value);
    payload.append('discount_value', document.getElementById('discountValue').value || '0');
    payload.append('discount_amount', totals.discount.toFixed(2));
    payload.append('subtotal', totals.subtotal.toFixed(2));
    payload.append('total_amount', totals.total.toFixed(2));
    payload.append('payment_method', method);
    payload.append('payment_reference', reference);
    payload.append('amount_paid', totals.paid.toFixed(2));
    payload.append('change_amount', totals.change.toFixed(2));
    payload.append('split_cash', document.getElementById('splitCash').value || '0');
    payload.append('split_digital', document.getElementById('splitDigital').value || '0');
    payload.append('split_method', document.getElementById('splitMethod').value);
    payload.append('split_reference', splitReference);

    try {
        const data = await postForm('api/sales.php', payload);
        document.getElementById('receiptArea').innerHTML = data.receipt_html;
        cart.clear();
        renderCart();
        toast('Sale completed.');
        setTimeout(() => window.print(), 350);
    } catch (error) {
        toast(error.message, 'danger');
    }
});

renderCart();
