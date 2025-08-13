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
            let predictedBank = null;
            const skeleton = document.createElement('div');
            skeleton.style = 'margin-top: 10px; width: 100%; height: 57px; background: #eee; border-radius: 4px; animation: pulse 1.5s infinite; display: block;';
            skeleton.className = 'quidkey-skeleton';
            targetForm.insertAdjacentElement('afterend', skeleton);

            const style = document.createElement('style');
            style.textContent = `
                @keyframes pulse {
                    0% { opacity: 1; }
                    50% { opacity: 0.5; }
                    100% { opacity: 1; }
                }
                
                @keyframes spin {
                    100% { transform: rotate(360deg); }
                }
            `;
            document.head.appendChild(style);

            (async () => {
                try {
                    const response = await fetch(`/apps/quidkey-express`, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({
                            customer: window.quidkeyCustomer,
                        })
                    });

                    predictedBank = await response.json();

                    skeleton.remove();

                    const button = document.createElement('button');
                    button.className = 'shopify-accelerated-checkout-cart';
                    button.style = 'margin-top: 10px; padding: 14px; width: 100%; color: #fff; background-color: #000000; cursor: pointer; font-size: 14px; border: 0';

                    if(predictedBank.displayName){
                        button.innerHTML = `
                            <div style="display:flex;align-items:center;justify-content: center;gap: 7px;">
                                <span>Pay with ${predictedBank.displayName}</span>
                                <img src="${predictedBank.logoUrl}" style="height:24px;">
                            </div>
                        `;
                    }else {
                        button.innerHTML = `
                            <div style="display:flex;align-items:center;justify-content: center;gap: 7px;">
                                <span>Express Checkout</span>
                            </div>
                        `;
                    }

                    targetForm.insertAdjacentElement('afterend', button);

                    button.onclick = async (e) => {
                        e.preventDefault();

                        // Запоминаем исходное содержимое
                        const originalHTML = button.innerHTML;
                        button.disabled = true;
                        button.innerHTML = `
                            <div style="display:flex;align-items:center;justify-content:center;gap:7px;">
                                <svg style="animation:spin 1s linear infinite;" xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="white" viewBox="0 0 24 24">
                                    <circle cx="12" cy="12" r="10" stroke="white" stroke-width="4" fill="none" opacity="0.25"/>
                                    <path d="M22 12a10 10 0 0 1-10 10" stroke="white" stroke-width="4" fill="none"/>
                                </svg>
                                <span>Processing...</span>
                            </div>
                        `;

                        try {
                            const { line_items } = await getCartItems();
                            const response = await fetch(`/apps/quidkey-express`, {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/json' },
                                body: JSON.stringify({
                                    predictedBank: predictedBank.id,
                                    customer: window.quidkeyCustomer,
                                    line_items
                                })
                            });

                            let expressCheckoutData = await response.json();

                            if (expressCheckoutData?.redirectUrl) {
                                window.location.href = expressCheckoutData.redirectUrl;
                            } else {
                                alert('Error starting Express Checkout');
                                button.disabled = false;
                                button.innerHTML = originalHTML;
                            }
                        } catch (error) {
                            console.error(error);
                            button.disabled = false;
                            button.innerHTML = originalHTML;
                        }
                    };
                } catch (e) {
                    console.error('Failed to prefetch express checkout data', e);
                }
            })();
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

    async function getCartItems() {
        if (window.location.pathname.includes('/cart')) {
            const cart = await fetch('/cart.js').then(res => res.json());
            return {
                line_items: cart.items.map(item => ({
                    variant_id: item.variant_id.toString(),
                    quantity: item.quantity,
                    price: item.price / 100
                }))
            };
        } else {
            const quantityInput = document.querySelector('input[name*="quantity"]');
            const formData = new FormData(productForm);
            const variantId = formData.get('id');
            const quantity = quantityInput ? parseInt(quantityInput.value, 10) : 1;
            const price = getPrice();
            return {
                line_items: [{ variant_id: variantId, quantity, price }]
            };
        }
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
