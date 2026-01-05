(function () {
    console.log("AI Sales Chat Widget Loaded (WP Plugin Mode)");

    // 1. Get Config from WP Localize Script
    if (typeof wpaic_vars === 'undefined') {
        console.error("WPAIC Error: wpaic_vars is missing. Check enqueue scripts.");
        return;
    }

    const { ajax_url, nonce, brand_color, product_id } = wpaic_vars;

    // 2. Create UI Components
    const widgetContainer = document.createElement('div');
    widgetContainer.className = 'ai-sales-widget';
    // Use Brand Color if defined
    const headerColor = brand_color || 'rgba(255,255,255,0.8)';

    widgetContainer.innerHTML = `
        <div class="ai-widget-header" style="background:${headerColor}; color:#fff;">
            <span>${wpaic_vars.chat_title}</span>
            <span style="cursor:pointer; font-size:24px;" id="ai-close-btn">&times;</span>
        </div>
        <div class="ai-widget-body" id="ai-chat-body">
            <div class="message-bubble message-ai">${wpaic_vars.welcome_message}</div>
        </div>
        <div class="ai-widget-footer">
            <input type="text" class="ai-widget-input" id="ai-user-input" placeholder="Type a message...">
            <button class="ai-widget-btn" id="ai-send-btn" style="background:${brand_color}">➤</button>
        </div>
        <div style="text-align:center; font-size:10px; color:#aaa; padding-bottom:5px;">
            ${wpaic_vars.footer_text}
        </div>
    `;
    document.body.appendChild(widgetContainer);

    // Trigger Button
    const triggerBtn = document.createElement('div');
    triggerBtn.className = 'ai-trigger-btn';
    triggerBtn.innerHTML = '💬';
    if (brand_color) triggerBtn.style.background = brand_color;

    // --- UI FUNCTIONS ---
    function openWidget() {
        widgetContainer.classList.add('open');
        triggerBtn.style.display = 'none';
        setTimeout(() => document.getElementById('ai-user-input').focus(), 100);
    }

    function closeWidget() {
        widgetContainer.classList.remove('open');
        setTimeout(() => triggerBtn.style.display = 'flex', 300);
    }

    triggerBtn.onclick = openWidget;
    document.body.appendChild(triggerBtn);

    // Close Event
    document.getElementById('ai-close-btn').onclick = closeWidget;

    // Send Message Logic
    document.getElementById('ai-send-btn').onclick = sendMessage;
    document.getElementById('ai-user-input').onkeypress = (e) => {
        if (e.key === 'Enter') sendMessage();
    };

    function scrapeContext() {
        // More robust price detection
        let price = document.querySelector('.product-summary__info--price-gross')?.innerText ||
            document.querySelector('.product-summary__info.product-summary__info--price-gross')?.innerText ||
            document.querySelector('.price')?.innerText ||
            document.getElementById('price')?.innerText ||
            document.querySelector('[itemprop="price"]')?.innerText ||
            document.querySelector('.product-price')?.innerText ||
            '';

        let sizes = '';
        let colors = '';

        // 1. Scan Option Groups
        const optionGroups = document.querySelectorAll('.form__option-group, .product-variants-item, .product-options__group');

        optionGroups.forEach(group => {
            const groupLabel = group.querySelector('label, .form__label, .product-options__label')?.innerText.toLowerCase() || '';
            const options = Array.from(group.querySelectorAll('input[type="radio"] + label, .form__option-label, select option, .variant-option'));

            const values = options
                .filter(opt => {
                    if (opt.tagName === 'OPTION') return opt.value && !opt.disabled && opt.innerText.trim() !== '';
                    return true;
                })
                .map(opt => opt.innerText.trim())
                .filter(text => text !== '')
                .join(', ');

            if (values) {
                if (groupLabel.includes('marim') || groupLabel.includes('mărim') || groupLabel.includes('size')) {
                    sizes = values;
                } else if (groupLabel.includes('culoa') || groupLabel.includes('color')) {
                    colors = values;
                }
            }
        });

        // 2. Scan Selects
        const allSelects = document.querySelectorAll('select');
        allSelects.forEach(select => {
            if (select.options.length > 0) {
                const labelOption = select.options[0];
                const labelText = labelOption.innerText.toLowerCase();

                if (select.offsetParent === null && !select.classList.contains('form__select')) return;

                const availableOptions = Array.from(select.options)
                    .slice(1)
                    .filter(opt => opt.value && !opt.disabled && opt.innerText.trim() !== '')
                    .map(opt => opt.innerText.trim())
                    .join(', ');

                if (availableOptions) {
                    if (labelText.includes('mărim') || labelText.includes('marim') || labelText.includes('size')) {
                        sizes = availableOptions;
                    } else if (labelText.includes('culoa') || labelText.includes('color')) {
                        colors = availableOptions;
                    }
                }
            }
        });

        // 3. Fallback: Meta description
        if (!sizes) {
            const metaDesc = document.querySelector('meta[name="description"]')?.content ||
                document.querySelector('meta[property="og:description"]')?.content || '';

            const match = metaDesc.match(/Mărimi disponibile\s*[:]\s*([^"]+)/i);
            if (match && match[1]) {
                sizes = match[1].split(',').map(s => s.trim()).join(', ');
            }
        }

        return {
            title: document.title,
            h1: document.querySelector('h1')?.innerText || '',
            price: price.trim(),
            sizes: sizes.trim(),
            colors: colors.trim(),
            description: document.querySelector('meta[name="description"]')?.content || document.querySelector('.description')?.innerText || ''
        };
    }

    function showTyping() {
        const chatBody = document.getElementById('ai-chat-body');
        const typingId = 'typing-' + Date.now();
        const typingBubble = document.createElement('div');
        typingBubble.className = 'message-bubble message-ai typing';
        typingBubble.id = typingId;
        typingBubble.innerHTML = '<span></span><span></span><span></span>';
        chatBody.appendChild(typingBubble);
        chatBody.scrollTop = chatBody.scrollHeight;
        return typingId;
    }

    function removeTyping(id) {
        const el = document.getElementById(id);
        if (el) el.remove();
    }

    function sendMessage() {
        const input = document.getElementById('ai-user-input');
        const text = input.value;
        if (!text) return;

        const chatBody = document.getElementById('ai-chat-body');
        const userMsg = document.createElement('div');
        userMsg.className = 'message-bubble message-user';
        userMsg.innerText = text;
        chatBody.appendChild(userMsg);

        input.value = '';
        chatBody.scrollTop = chatBody.scrollHeight;

        const context = scrapeContext();
        const typingId = showTyping();

        // --- WP AJAX CALL ---
        const formData = new FormData();
        formData.append('action', 'wpaic_process');
        formData.append('nonce', nonce);
        formData.append('message', text);
        formData.append('product_id', product_id);

        // Append context as array
        for (const [key, value] of Object.entries(context)) {
            formData.append(`context[${key}]`, value);
        }

        fetch(ajax_url, {
            method: 'POST',
            body: formData
        })
            .then(res => res.json())
            .then(response => {
                removeTyping(typingId);

                if (response.success === false) {
                    throw new Error(response.data.message || 'Unknown Error');
                }

                const aiReply = response.data.reply || "Could not connect to AI.";

                let formattedReply = aiReply
                    .replace(/\*\*(.*?)\*\*/g, '<b>$1</b>')
                    .replace(/\[(.*?)\]\((.*?)\)/g, '<a href="$2" target="_blank">$1</a>');

                // Store raw text in data attribute for reliable copying
                // Escape quotes in the attribute
                const safeCopyText = aiReply.replace(/"/g, '&quot;');

                // --- PRO FEATURE: ADD TO CART BUTTON ---
                let addToCartHtml = '';
                if (wpaic_vars.add_to_cart_enabled === '1' && wpaic_vars.product_id) {
                    const btnColor = wpaic_vars.brand_color || '#27ae60';
                    addToCartHtml = `
                        <div style="margin-top:10px;">
                            <button class="wpaic-add-cart-btn" data-product-id="${wpaic_vars.product_id}" onclick="window.wpaicAddToCart(this)" style="background:${btnColor}; color:white; border:none; padding:5px 10px; border-radius:4px; cursor:pointer; font-size:12px;">
                                Add to Cart
                            </button>
                        </div>
                     `;
                }

                const aiMsg = document.createElement('div');
                aiMsg.className = 'message-bubble message-ai';
                aiMsg.innerHTML = formattedReply + `
                    <button class="wpaic-copy-btn" title="Copy text" data-copy-text="${safeCopyText}">
                        <svg viewBox="0 0 24 24" width="12" height="12" stroke="currentColor" stroke-width="2" fill="none" stroke-linecap="round" stroke-linejoin="round" style="pointer-events:none;"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path></svg> Copy
                    </button>
                ` + addToCartHtml;

                chatBody.appendChild(aiMsg);

                chatBody.scrollTop = chatBody.scrollHeight;
            })
            .catch(err => {
                console.error("Sales AI Error:", err);
                removeTyping(typingId);
                const errorMsg = document.createElement('div');
                errorMsg.className = 'message-bubble message-ai';
                errorMsg.style.color = '#e74c3c';
                errorMsg.innerHTML = `⚠ <b>Error.</b><br><small>${err.message}</small>`;
                chatBody.appendChild(errorMsg);
                chatBody.scrollTop = chatBody.scrollHeight;
            });
    }

    // --- EXIT INTENT TRIGGERS ---
    // (Păstrăm logica de trigger, dar adaptată dacă e necesar)
    let hasTriggeredExit = false;
    function triggerExitIntent(customMessage = null) {
        if (hasTriggeredExit) return;
        hasTriggeredExit = true;
        if (!widgetContainer.classList.contains('open')) {
            openWidget();
            const chatBody = document.getElementById('ai-chat-body');
            const typingId = showTyping();
            setTimeout(() => {
                removeTyping(typingId);
                const aiMsg = document.createElement('div');
                aiMsg.className = 'message-bubble message-ai';
                if (customMessage) {
                    aiMsg.innerHTML = customMessage;
                } else {
                    const productName = document.querySelector('h1')?.innerText || 'acest produs';
                    aiMsg.innerHTML = `Hey! 👋 Do you have questions about <b>${productName}</b>? I'm here to help!`;
                }
                chatBody.appendChild(aiMsg);
                chatBody.scrollTop = chatBody.scrollHeight;
            }, 800);
        }
    }



    // --- COPY EVENT TRIGGER (Sales Logic) ---
    // Detects when user copies text (e.g. product name) and triggers the assistant
    document.addEventListener('copy', () => {
        // Check if feature is enabled in Admin
        if (wpaic_vars.copy_trigger_enabled !== '1') return;

        // Prevent trigger if widget is already open
        if (widgetContainer.classList.contains('open')) return;

        const h1 = document.querySelector('h1');
        const productName = h1 ? h1.innerText : 'this product';

        console.log("User copied text. Triggering AI Assistant (Pro Enabled).");

        // Get custom text from settings or fallback
        let message = wpaic_vars.copy_trigger_text || "I noticed you copied the text. Are you comparing <b>{product_name}</b>? Let's chat about the best deal right here!";

        // Replace placeholder
        message = message.replace('{product_name}', productName);

        triggerExitIntent(message);
    });

    // --- COPY FUNCTIONALITY (EVENT DELEGATION) ---
    // Listen on the chat body for clicks on .wpaic-copy-btn
    const chatBodyContainer = document.getElementById('ai-chat-body');
    if (chatBodyContainer) {
        chatBodyContainer.addEventListener('click', (e) => {
            const btn = e.target.closest('.wpaic-copy-btn');
            if (!btn) return;

            const textToCopy = btn.getAttribute('data-copy-text');
            if (!textToCopy) return;

            console.log("Attempting to copy:", textToCopy.substring(0, 20) + "...");

            // Success Helper
            const showSuccess = () => {
                const originalHTML = btn.innerHTML;
                btn.innerHTML = 'Copied!';
                btn.style.color = '#27ae60';
                setTimeout(() => {
                    btn.innerHTML = originalHTML;
                    btn.style.color = '#999';
                }, 1500);
            };

            // Fallback Helper
            const fallbackCopy = (text) => {
                try {
                    const textArea = document.createElement("textarea");
                    textArea.value = text;
                    textArea.style.position = "fixed";
                    textArea.style.left = "0";
                    textArea.style.top = "0";
                    textArea.style.opacity = "0";
                    textArea.style.zIndex = "2147483647";
                    document.body.appendChild(textArea);
                    textArea.focus();
                    textArea.select();
                    const successful = document.execCommand('copy');
                    document.body.removeChild(textArea);
                    if (successful) {
                        console.log("Fallback copy successful");
                        showSuccess();
                    } else {
                        console.error('Fallback copy command failed');
                        alert("Copy failed. Please select text manually.");
                    }
                } catch (err) {
                    console.error('Fallback copy error', err);
                }
            };

            // Try Clipboard API first, then Fallback
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(textToCopy)
                    .then(() => {
                        console.log("Clipboard API success");
                        showSuccess();
                    })
                    .catch((err) => {
                        console.warn("Clipboard API failed, trying fallback...", err);
                        fallbackCopy(textToCopy);
                    });
            } else {
                console.log("Clipboard API unavailable, using fallback");
                fallbackCopy(textToCopy);
            }
        });
    }

    // --- PRO FEATURE: CUSTOM AVATAR ---
    if (wpaic_vars.bot_avatar_url) {
        // defined in settings
        const headerIcon = widgetContainer.querySelector('.ai-widget-header span:first-child');
        if (headerIcon) {
            // Check if we should replace text or add img. The template has <span>Title</span>.
            // Let's prepend the image.
            const img = document.createElement('img');
            img.src = wpaic_vars.bot_avatar_url;
            img.style.width = '30px';
            img.style.height = '30px';
            img.style.borderRadius = '50%';
            img.style.marginRight = '10px';
            img.style.verticalAlign = 'middle';
            headerIcon.prepend(img);
        }
    }

    // --- PRO FEATURE: EXIT INTENT TRIGGER ---
    if (wpaic_vars.exit_intent_enabled === '1') {
        document.addEventListener('mouseleave', (e) => {
            if (e.clientY < 0 && window.innerWidth > 768) {
                console.log("Exit Intent Triggered");
                triggerExitIntent();
            }
        });
    }

    // --- PRO FEATURE: TIME TRIGGER (30s) ---
    if (wpaic_vars.time_trigger_enabled === '1') {
        setTimeout(() => {
            console.log("Time on Page Triggered");
            triggerExitIntent();
        }, 30000);
    }

    // --- PRO FEATURE: ADD TO CART ---
    // Helper to add 'Add to Cart' button
    window.wpaicAddToCart = function (btn) {
        const productId = btn.getAttribute('data-product-id');
        if (!productId) return;

        btn.innerHTML = 'Adding...';
        btn.disabled = true;

        const data = new FormData();
        data.append('product_id', productId);
        data.append('quantity', 1);

        fetch(wpaic_vars.wc_ajax_url + 'add_to_cart', {
            method: 'POST',
            body: data
        })
            .then(response => {
                btn.innerHTML = 'Added! ✓';
                // Create a view cart button or redirect?
                setTimeout(() => {
                    window.location.href = wpaic_vars.site_url + '/cart/'; // Assuming standard WP structure, can use wc_get_cart_url in PHP if needed.
                }, 1000);
            })
            .catch(err => {
                console.error(err);
                btn.innerHTML = 'Error';
            });
    };

    // Note: We need to inject the button in sendMessage response


})();
