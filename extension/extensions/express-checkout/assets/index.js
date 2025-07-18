document.addEventListener('DOMContentLoaded', () => {
    function addQuidkeyButton(targetForm, getItems) {
        if (!targetForm) return;

        if (!window.quidkeyAuthorized) {
            const notice = document.createElement('p');
            notice.textContent = 'Pay with your bank at checkout';
            targetForm.insertAdjacentElement('afterend', notice);
        } else {
            const button = document.createElement('button');
            button.textContent = 'Pay with your bank';
            button.className = 'shopify-accelerated-checkout-cart';
            button.style = 'margin-top: 10px; padding: 15px; width: 100%; color: #fff; background-color: #007bff; border-radius: 100px; cursor: pointer; font-size: 16px; border: 0';

            button.onclick = async (e) => {
                e.preventDefault();

                const { line_items, total_amount } = await getItems();

                const response = await fetch(`/apps/quidkey-express`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        customer: window.quidkeyCustomer,
                        line_items,
                        total_amount
                    })
                });

                const data = await response.json();
                if (data.redirectUrl) {
                    window.location.href = data.redirectUrl;
                } else {
                    alert('Error starting Express Checkout');
                }
            };

            targetForm.insertAdjacentElement('afterend', button);
        }
    }

    const productForms = document.querySelectorAll('form[action*="/cart/add"]');
    const productForm = productForms.length ? productForms[productForms.length - 1] : null;
    if (productForm) {
        addQuidkeyButton(productForm, async () => {
            const quantityInput = document.querySelector('input[name*="quantity"]');
            const formData = new FormData(productForm);
            const variantId = formData.get('id');
            const quantity = quantityInput ? parseInt(quantityInput.value, 10) : 1;
            const price = getPrice();
            return {
                line_items: [{ variant_id: variantId, quantity, price }],
                total_amount: price
            };
        });
    }

    if (window.location.pathname.includes('/cart')) {
        let cartForm = document.querySelector('button[form="cart"]');
        if (cartForm) {
            cartForm = cartForm.parentElement;
            addQuidkeyButton(cartForm, async () => {
                const cart = await fetch('/cart.js').then(res => res.json());
                const line_items = cart.items.map(item => ({
                    variant_id: item.variant_id.toString(),
                    quantity: item.quantity,
                    price: item.price / 100
                }));
                return { line_items };
            });
        }
    }

    function getPrice() {
        const scripts = document.querySelectorAll('script[type="application/ld+json"]');
        for (const script of scripts) {
            try {
                const data = JSON.parse(script.textContent);
                if (data['@type'] === 'Product' && data.offers?.price) {
                    return parseFloat(data.offers.price);
                }
            } catch (e) {}
        }
        return null;
    }
});
