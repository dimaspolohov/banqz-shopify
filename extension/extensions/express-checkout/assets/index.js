document.addEventListener('DOMContentLoaded', () => {
    const forms = document.querySelectorAll('form[action*="/cart/add"]');
    const form = forms.length ? forms[forms.length - 1] : null;

    if (!window.quidkeyAuthorized) {
        const notice = document.createElement('p');
        notice.textContent = 'Pay with your bank at checkout';
        form?.insertAdjacentElement('afterend', notice);
    }else{
        const button = document.createElement('button');
        button.textContent = 'Pay with your bank';
        button.className = 'shopify-accelerated-checkout-cart';
        button.style = 'margin-top: 10px; padding: 10px; background: #111; color: white;';



        button.onclick = async (e) => {
            e.preventDefault();

            if (!window.quidkeyAuthorized) {
                window.location.href = '/checkout';
                return;
            }

            if (!form) {
                alert('Product form not found');
                return;
            }

            const quantityInput = document.querySelector('input[name*="quantity"]');

            const formData = new FormData(form);
            const variantId = formData.get('id');
            const quantity = quantityInput ? parseInt(quantityInput.value, 10) : 1;
            const price = getPrice();

            const response = await fetch(`/apps/quidkey-express`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    customer: window.quidkeyCustomer,
                    line_items: [
                        {
                            variant_id: variantId,
                            quantity: parseInt(quantity),
                            price: parseFloat(price)
                        }
                    ]
                })
            });

            const data = await response.json();

            if (data.redirectUrl) {
                window.location.href = data.redirectUrl;
            } else {
                alert('Error starting Express Checkout');
            }
        };

        form?.insertAdjacentElement('afterend', button);
    }

    function getPrice(){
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
