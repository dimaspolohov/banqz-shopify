document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('form[action*="/cart/add"]');
    if (!form) return;

    const button = document.createElement('button');
    button.textContent = 'Buy with Quidkey';
    button.className = 'quidkey-button';
    button.style = 'margin-top: 10px; padding: 10px; background: #111; color: white;';

    button.onclick = (e) => {
        e.preventDefault();
        alert('Express Checkout triggered!');
    };

    form.insertAdjacentElement('afterend', button);
});