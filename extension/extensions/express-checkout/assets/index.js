document.addEventListener('DOMContentLoaded', () => {
    function addQuidkeyButton(targetForm, getItems) {
        if (!targetForm) return;

        if (!window.quidkeyAuthorized) {
            const icons = getBankIconsByCountry(window.quidkeyCountry);

            if (icons.length) {
                const notice = document.createElement('div');
                notice.style = `
            text-align: left;
            display: flex;
            font-size: 16px;
            margin-top: 10px;
            justify-content: space-between;
            align-items: center;
        `;

                notice.innerHTML = `
            <span style="display:flex;align-items:center;gap:6px">
                Pay with your bank
                <span style="position:relative;display:flex">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16"
                         viewBox="0 0 24 24" fill="gray" style="cursor:help">
                        <circle cx="12" cy="12" r="10" fill="#ffffff" stroke="gray"/>
                        <text x="12" y="17" text-anchor="middle" font-size="14"
                              font-family="Arial" font-weight="bold" fill="gray">i</text>
                    </svg>
                    <span class="tooltip-text" style="
                        visibility:hidden;
                        opacity:0;
                        transition:opacity .3s;
                        position:absolute;
                        bottom:125%;
                        left:50%;
                        transform:translateX(-50%);
                        background:#000;
                        color:#fff;
                        padding:8px 10px;
                        border-radius:6px;
                        width:220px;
                        font-size:13px;
                        line-height:1.3;
                        text-align:left;
                        box-shadow:0 2px 6px rgba(0,0,0,0.3);
                        pointer-events:none;
                        z-index:1000;
                    ">
                        Fast and secure payment directly through your online bank. No card needed.
                    </span>
                </span>
            </span>
            <span style="display:flex;align-items:center">
                ${icons.map((src, i) =>
                    `<img src="${src}" style="height:24px;margin-left:${i===0?'0':'-5px'};">`
                ).join('')}
            </span>
        `;

                targetForm.insertAdjacentElement('afterend', notice);

                const tooltipWrapper = notice.querySelector('.tooltip-text').parentElement;
                const tooltipText = tooltipWrapper.querySelector('.tooltip-text');

                tooltipWrapper.addEventListener('mouseenter', () => {
                    tooltipText.style.visibility = 'visible';
                    tooltipText.style.opacity = '1';
                });
                tooltipWrapper.addEventListener('mouseleave', () => {
                    tooltipText.style.visibility = 'hidden';
                    tooltipText.style.opacity = '0';
                });
            }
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
                        line_items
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

    function getBankIconsByCountry(countryCode) {
        if (countryCode === 'GB') {
            return [
                window.quidkeyIcons.barclays,
                window.quidkeyIcons.santander,
                window.quidkeyIcons.lloyds
            ];
        }

        // SEPA EUR countries
        const sepaCountries = ['AT','DE','EE','ES','FI','FR','IE','IT','LT','NL','PT'];
        if (sepaCountries.includes(countryCode)) {
            return [
                window.quidkeyIcons.deutsche,
                window.quidkeyIcons.ing,
                window.quidkeyIcons.n26,
                window.quidkeyIcons.santander
            ];
        }

        return [];
    }
});
