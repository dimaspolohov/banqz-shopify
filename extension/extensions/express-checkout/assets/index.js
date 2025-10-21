document.addEventListener('DOMContentLoaded', () => {
    // Add styles for popup and animations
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

        .quidkey-popup-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            display: flex;
            justify-content: center;
            align-items: center;
            z-index: 10000;
        }

        .quidkey-popup {
            background: white;
            border-radius: 8px;
            padding: 24px;
            max-width: 400px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.2);
        }

        .quidkey-popup h2 {
            margin: 0 0 16px 0;
            font-size: 18px;
            font-weight: 600;
        }

        .quidkey-form-group {
            margin-bottom: 16px;
        }

        .quidkey-form-group label {
            display: block;
            margin-bottom: 4px;
            font-size: 14px;
            font-weight: 500;
        }

        .quidkey-form-group input,
        .quidkey-form-group select {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 14px;
            box-sizing: border-box;
        }

        .quidkey-form-group input:focus,
        .quidkey-form-group select:focus {
            outline: none;
            border-color: #007cba;
        }

        .quidkey-form-row {
            display: flex;
            gap: 12px;
        }

        .quidkey-form-row .quidkey-form-group {
            flex: 1;
        }

        .quidkey-popup-buttons {
            display: flex;
            gap: 12px;
            margin-top: 24px;
        }

        .quidkey-btn {
            padding: 12px 24px;
            border: none;
            border-radius: 4px;
            font-size: 14px;
            cursor: pointer;
            flex: 1;
        }

        .quidkey-btn-primary {
            background: #000;
            color: white;
        }

        .quidkey-btn-primary:hover {
            background: #333;
        }

        .quidkey-btn-primary:disabled {
            background: #ccc;
            cursor: not-allowed;
        }

        .quidkey-btn-secondary {
            background: #f5f5f5;
            color: #333;
        }

        .quidkey-btn-secondary:hover {
            background: #e5e5e5;
        }

        .quidkey-close-btn {
            position: absolute;
            top: 12px;
            right: 12px;
            background: none;
            border: none;
            font-size: 24px;
            cursor: pointer;
            color: #999;
        }

        .quidkey-close-btn:hover {
            color: #333;
        }

        .quidkey-error-message {
            background: #fee;
            border: 1px solid #fcc;
            color: #c33;
            padding: 12px;
            border-radius: 4px;
            margin-bottom: 16px;
            font-size: 14px;
            display: none;
        }

        .quidkey-error-message.show {
            display: block;
        }
    `;
    document.head.appendChild(style);

    function addQuidkeyButton(targetForm, getItems) {
        if (!targetForm) return;

        const icons = getBankIconsByCountry(window.quidkeyCountry);
        
        // Always show the button
        const button = document.createElement('button');
        button.className = 'shopify-accelerated-checkout-cart';
        button.style = 'margin-top: 10px; padding: 14px; width: 100%; color: #fff; background-color: #000000; cursor: pointer; font-size: 14px; border: 0';
        
        button.innerHTML = `
            <div style="display:flex;align-items:center;justify-content: center;gap: 7px;">
                <span>Pay with your bank</span>
                ${icons.length ? icons.map((src, i) => 
                    `<img src="${src}" style="height:24px;margin-left:${i===0?'4px':'-5px'};">`
                ).join('') : ''}
            </div>
        `;

        targetForm.insertAdjacentElement('afterend', button);

        button.onclick = (e) => {
            e.preventDefault();
            showPaymentPopup(getItems);
        };
    }

    function showPaymentPopup(getItems) {
        const overlay = document.createElement('div');
        overlay.className = 'quidkey-popup-overlay';
        
        overlay.innerHTML = `
            <div class="quidkey-popup" style="position: relative;">
                <button class="quidkey-close-btn">&times;</button>
                <h2>To pay with your bank, please, enter your contact details</h2>
                <div id="quidkey-error-message" class="quidkey-error-message"></div>
                <form id="quidkey-payment-form">
                    <div class="quidkey-form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" required>
                    </div>
                    
                    <div class="quidkey-form-group">
                        <label for="country">Country/region</label>
                        <select id="country" name="country" required>
                            <option value="">Select country</option>
                            <option value="GB">United Kingdom</option>
                            <option value="DE">Germany</option>
                            <option value="FR">France</option>
                            <option value="ES">Spain</option>
                            <option value="IT">Italy</option>
                            <option value="NL">Netherlands</option>
                            <option value="AT">Austria</option>
                            <option value="IE">Ireland</option>
                            <option value="PT">Portugal</option>
                            <option value="FI">Finland</option>
                            <option value="EE">Estonia</option>
                            <option value="LT">Lithuania</option>
                        </select>
                    </div>
                    
                    <div class="quidkey-form-row">
                        <div class="quidkey-form-group">
                            <label for="firstName">First name</label>
                            <input type="text" id="firstName" name="firstName" required>
                        </div>
                        <div class="quidkey-form-group">
                            <label for="lastName">Last name</label>
                            <input type="text" id="lastName" name="lastName" required>
                        </div>
                    </div>
                    
                    <div class="quidkey-form-group">
                        <label for="address">Address</label>
                        <input type="text" id="address" name="address" required>
                    </div>
                    
                    <div class="quidkey-form-group">
                        <label for="apartment">Apartment, suite, etc. (optional)</label>
                        <input type="text" id="apartment" name="apartment">
                    </div>
                    
                    <div class="quidkey-form-row">
                        <div class="quidkey-form-group">
                            <label for="city">City</label>
                            <input type="text" id="city" name="city" required>
                        </div>
                        <div class="quidkey-form-group">
                            <label for="postalCode">Postal code</label>
                            <input type="text" id="postalCode" name="postalCode" required>
                        </div>
                    </div>
                    
                    <div class="quidkey-form-group">
                        <label for="phone">Phone (optional)</label>
                        <input type="tel" id="phone" name="phone">
                    </div>
                    
                    <div class="quidkey-popup-buttons">
                        <button type="button" class="quidkey-btn quidkey-btn-secondary" id="cancel-btn">Cancel</button>
                        <button type="submit" class="quidkey-btn quidkey-btn-primary" id="continue-btn">Continue to payment</button>
                    </div>
                </form>
            </div>
        `;

        document.body.appendChild(overlay);

        // Close popup handlers
        const closeBtn = overlay.querySelector('.quidkey-close-btn');
        const cancelBtn = overlay.querySelector('#cancel-btn');
        
        const closePopup = () => {
            document.body.removeChild(overlay);
        };

        closeBtn.onclick = closePopup;
        cancelBtn.onclick = closePopup;
        
        overlay.onclick = (e) => {
            if (e.target === overlay) {
                closePopup();
            }
        };

        // Error handling functions
        const errorMessage = overlay.querySelector('#quidkey-error-message');
        
        const showError = (message) => {
            errorMessage.textContent = message;
            errorMessage.classList.add('show');
        };
        
        const hideError = () => {
            errorMessage.classList.remove('show');
            errorMessage.textContent = '';
        };

        // Form submission
        const form = overlay.querySelector('#quidkey-payment-form');
        const continueBtn = overlay.querySelector('#continue-btn');
        
        form.onsubmit = async (e) => {
            e.preventDefault();
            
            // Clear any existing errors
            hideError();
            
            const originalHTML = continueBtn.innerHTML;
            continueBtn.disabled = true;
            continueBtn.innerHTML = `
                <div style="display:flex;align-items:center;justify-content:center;gap:7px;">
                    <svg style="animation:spin 1s linear infinite;" xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4" fill="none" opacity="0.25"/>
                        <path d="M22 12a10 10 0 0 1-10 10" stroke="currentColor" stroke-width="4" fill="none"/>
                    </svg>
                    <span>Processing...</span>
                </div>
            `;

            try {
                const formData = new FormData(form);
                const customerData = {
                    email: formData.get('email'),
                    country: formData.get('country'),
                    firstName: formData.get('firstName'),
                    lastName: formData.get('lastName'),
                    address: formData.get('address'),
                    apartment: formData.get('apartment'),
                    city: formData.get('city'),
                    postalCode: formData.get('postalCode'),
                    phone: formData.get('phone')
                };

                const { line_items } = await getItems();
                
                const response = await fetch(`/apps/quidkey-express`, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        customer: customerData,
                        line_items
                    })
                });

                const expressCheckoutData = await response.json();

                if (response.ok && expressCheckoutData?.redirectUrl) {
                    window.location.href = expressCheckoutData.redirectUrl;
                } else {
                    let errorMsg = 'Error starting Express Checkout. Please try again.';
                    
                    if (expressCheckoutData?.error) {
                        errorMsg = expressCheckoutData.error;
                    } else if (response.status === 422 && expressCheckoutData?.details) {
                        // Handle validation errors
                        const firstError = Object.values(expressCheckoutData.details)[0];
                        if (Array.isArray(firstError) && firstError.length > 0) {
                            errorMsg = firstError[0];
                        }
                    }
                    
                    showError(errorMsg);
                    continueBtn.disabled = false;
                    continueBtn.innerHTML = originalHTML;
                }
            } catch (error) {
                console.error(error);
                showError('Network error. Please check your connection and try again.');
                continueBtn.disabled = false;
                continueBtn.innerHTML = originalHTML;
            }
        };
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
