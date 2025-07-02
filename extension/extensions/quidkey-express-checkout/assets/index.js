document.addEventListener('DOMContentLoaded', function () {
    const form = document.querySelector('form[action*="/cart/add"]');
    if (!form) return;

    const btn = document.createElement('button');
    btn.textContent = 'Buy with Quidkey';
    btn.className = 'quidkey-button';
    btn.style = 'margin-top: 15px; padding: 10px; background: #1a1a1a; color: white;';

    btn.onclick = function (e) {
        e.preventDefault();
        // здесь редирект на платёжную страницу или Storefront API
        alert('Express Checkout triggered!');
    };

    form.parentNode.insertBefore(btn, form.nextSibling);
});