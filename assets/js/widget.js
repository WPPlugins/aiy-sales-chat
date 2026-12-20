(function () {
    'use strict';

    if (typeof wpaic_vars === 'undefined') {
        return;
    }

    const cfg = wpaic_vars;
    const t = cfg.i18n || {};
    const MAX_LEN = 500;

    // ---------- Helpers ----------
    function el(tag, className, text) {
        const node = document.createElement(tag);
        if (className) node.className = className;
        if (text !== undefined) node.textContent = text;
        return node;
    }

    function escapeHtml(str) {
        const d = document.createElement('div');
        d.textContent = str;
        return d.innerHTML;
    }

    function isSafeUrl(url) {
        return /^https?:\/\//i.test(url) || /^mailto:/i.test(url) || /^tel:/i.test(url);
    }

    // Renders a small, safe subset of markdown (bold, links, bullets) with DOM nodes only.
    function renderRich(target, text) {
        const lines = String(text).split(/\n/);
        lines.forEach((line, idx) => {
            const re = /\*\*(.+?)\*\*|\[([^\]]+)\]\(([^)\s]+)\)/g;
            let last = 0;
            let m;
            line = line.replace(/^\s*[*-]\s+/, '• ');
            while ((m = re.exec(line)) !== null) {
                if (m.index > last) target.appendChild(document.createTextNode(line.slice(last, m.index)));
                if (m[1] !== undefined) {
                    target.appendChild(el('b', '', m[1]));
                } else if (isSafeUrl(m[3])) {
                    const a = el('a', '', m[2]);
                    a.href = m[3];
                    a.target = '_blank';
                    a.rel = 'noopener noreferrer';
                    target.appendChild(a);
                } else {
                    target.appendChild(document.createTextNode(m[2]));
                }
                last = re.lastIndex;
            }
            if (last < line.length) target.appendChild(document.createTextNode(line.slice(last)));
            if (idx < lines.length - 1) target.appendChild(document.createElement('br'));
        });
    }

    const SPARK_ICON = '<svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor" aria-hidden="true"><path d="M12 2l1.9 5.6a3 3 0 0 0 1.9 1.9L21.4 11.4 15.8 13.3a3 3 0 0 0-1.9 1.9L12 20.8l-1.9-5.6a3 3 0 0 0-1.9-1.9L2.6 11.4l5.6-1.9a3 3 0 0 0 1.9-1.9L12 2z"/><path d="M19 15l.8 2.2L22 18l-2.2.8L19 21l-.8-2.2L16 18l2.2-.8L19 15z" opacity=".7"/></svg>';
    const CHAT_ICON = '<svg viewBox="0 0 24 24" width="28" height="28" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 11.5a8.4 8.4 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6A8.4 8.4 0 0 1 12.5 3H13a8.5 8.5 0 0 1 8 8v.5z"/><circle cx="9" cy="11.5" r=".6" fill="currentColor"/><circle cx="13" cy="11.5" r=".6" fill="currentColor"/><circle cx="17" cy="11.5" r=".6" fill="currentColor"/></svg>';

    // ---------- Build UI ----------
    const widget = el('div', 'ai-sales-widget');
    widget.setAttribute('role', 'dialog');
    widget.setAttribute('aria-label', cfg.chat_title || '');
    if (cfg.brand_color) widget.style.setProperty('--wpaic-brand', cfg.brand_color);

    const header = el('div', 'ai-widget-header');
    const title = el('div', 'ai-widget-title');
    const avatarWrap = el('div', 'ai-widget-avatar-wrap');
    if (cfg.bot_avatar_url) {
        const img = el('img', 'ai-widget-avatar');
        img.src = cfg.bot_avatar_url;
        img.alt = '';
        avatarWrap.appendChild(img);
    } else {
        const ph = el('div', 'ai-widget-avatar ai-widget-avatar-default');
        ph.innerHTML = SPARK_ICON;
        avatarWrap.appendChild(ph);
    }
    avatarWrap.appendChild(el('span', 'ai-widget-online'));
    title.appendChild(avatarWrap);
    const titleText = el('div', 'ai-widget-title-text');
    titleText.appendChild(el('strong', '', cfg.chat_title || ''));
    titleText.appendChild(el('small', '', t.online || 'Online'));
    title.appendChild(titleText);
    const closeBtn = el('button', 'ai-widget-close', '\u00d7');
    closeBtn.type = 'button';
    closeBtn.setAttribute('aria-label', t.close || 'Close');
    header.appendChild(title);
    header.appendChild(closeBtn);

    const body = el('div', 'ai-widget-body');
    body.setAttribute('aria-live', 'polite');
    body.appendChild(el('div', 'message-bubble message-ai', cfg.welcome_message || ''));

    const footer = el('div', 'ai-widget-footer');
    const input = el('input', 'ai-widget-input');
    input.type = 'text';
    input.maxLength = MAX_LEN;
    input.placeholder = t.placeholder || 'Type a message...';
    input.setAttribute('aria-label', t.placeholder || 'Message');
    const sendBtn = el('button', 'ai-widget-btn');
    sendBtn.type = 'button';
    sendBtn.setAttribute('aria-label', t.send || 'Send');
    sendBtn.innerHTML = '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="22" y1="2" x2="11" y2="13"></line><polygon points="22 2 15 22 11 13 2 9 22 2"></polygon></svg>';
    footer.appendChild(input);
    footer.appendChild(sendBtn);

    const credit = el('div', 'ai-widget-credit');
    credit.innerHTML = cfg.footer_text || ''; // sanitized server-side with wp_kses_post

    widget.appendChild(header);
    widget.appendChild(body);
    widget.appendChild(footer);
    widget.appendChild(credit);
    document.body.appendChild(widget);

    const trigger = el('button', 'ai-trigger-btn');
    trigger.innerHTML = CHAT_ICON;
    trigger.type = 'button';
    trigger.setAttribute('aria-label', cfg.chat_title || 'Chat');
    if (cfg.brand_color) trigger.style.setProperty('--wpaic-brand', cfg.brand_color);
    document.body.appendChild(trigger);

    // ---------- Open / close ----------
    function openWidget() {
        widget.classList.add('open');
        trigger.style.display = 'none';
        setTimeout(() => input.focus(), 100);
    }

    function closeWidget() {
        widget.classList.remove('open');
        trigger.style.display = 'flex';
        trigger.focus();
    }

    trigger.addEventListener('click', openWidget);
    closeBtn.addEventListener('click', closeWidget);
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && widget.classList.contains('open')) closeWidget();
    });

    function scrollDown() {
        body.scrollTop = body.scrollHeight;
    }

    // ---------- Context ----------
    function scrapeContext() {
        const price = document.querySelector('.price')?.innerText ||
            document.querySelector('[itemprop="price"]')?.innerText || '';
        return {
            title: document.title.slice(0, 200),
            h1: (document.querySelector('h1')?.innerText || '').slice(0, 200),
            price: price.trim().slice(0, 100),
            sizes: '',
            colors: '',
            description: (document.querySelector('meta[name="description"]')?.content || '').slice(0, 500)
        };
    }

    // ---------- Typing indicator ----------
    function showTyping() {
        const bubble = el('div', 'message-bubble message-ai typing');
        bubble.setAttribute('aria-hidden', 'true');
        for (let i = 0; i < 3; i++) bubble.appendChild(document.createElement('span'));
        body.appendChild(bubble);
        scrollDown();
        return bubble;
    }

    // ---------- Message actions ----------
    function buildCopyButton(text) {
        const btn = el('button', 'wpaic-copy-btn');
        btn.type = 'button';
        btn.innerHTML = '<svg viewBox="0 0 24 24" width="12" height="12" stroke="currentColor" stroke-width="2" fill="none" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path></svg>';
        const label = el('span', '', t.copy || 'Copy');
        btn.appendChild(label);

        const done = () => {
            label.textContent = t.copied || 'Copied!';
            setTimeout(() => { label.textContent = t.copy || 'Copy'; }, 1500);
        };
        const fallback = () => {
            const ta = document.createElement('textarea');
            ta.value = text;
            ta.style.cssText = 'position:fixed;left:0;top:0;opacity:0;';
            document.body.appendChild(ta);
            ta.focus();
            ta.select();
            let ok = false;
            try { ok = document.execCommand('copy'); } catch (e) { ok = false; }
            document.body.removeChild(ta);
            if (ok) done(); else label.textContent = t.copy_failed || 'Copy failed';
        };

        btn.addEventListener('click', () => {
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(text).then(done).catch(fallback);
            } else {
                fallback();
            }
        });
        return btn;
    }

    function buildAddToCartButton() {
        const btn = el('button', 'wpaic-add-cart-btn', t.add_to_cart || 'Add to Cart');
        btn.type = 'button';
        btn.addEventListener('click', () => addToCart(btn));
        return btn;
    }

    function addToCart(btn) {
        if (!cfg.wc_add_to_cart_url || !cfg.product_id) return;
        btn.textContent = t.adding || 'Adding...';
        btn.disabled = true;

        const data = new FormData();
        data.append('product_id', cfg.product_id);
        data.append('quantity', 1);

        fetch(cfg.wc_add_to_cart_url, { method: 'POST', body: data, credentials: 'same-origin' })
            .then((res) => {
                if (!res.ok) throw new Error('HTTP ' + res.status);
                return res.json();
            })
            .then((json) => {
                if (json && json.error) throw new Error('add_to_cart');
                btn.textContent = (t.added || 'Added!') + ' \u2713';
                if (cfg.cart_url) {
                    setTimeout(() => { window.location.href = cfg.cart_url; }, 1000);
                }
            })
            .catch(() => {
                btn.textContent = t.error || 'Error';
                btn.disabled = false;
            });
    }

    // ---------- Sending ----------
    let sending = false;

    function addError(message) {
        const bubble = el('div', 'message-bubble message-ai message-error', message);
        body.appendChild(bubble);
        scrollDown();
    }

    function sendMessage() {
        if (sending) return;
        const text = input.value.trim().slice(0, MAX_LEN);
        if (!text) return;

        body.appendChild(el('div', 'message-bubble message-user', text));
        input.value = '';
        scrollDown();

        sending = true;
        sendBtn.disabled = true;
        const typing = showTyping();

        const formData = new FormData();
        formData.append('action', 'wpaic_process');
        formData.append('nonce', cfg.nonce);
        formData.append('message', text);
        formData.append('product_id', cfg.product_id || 0);
        Object.entries(scrapeContext()).forEach(([k, v]) => formData.append('context[' + k + ']', v));

        fetch(cfg.ajax_url, { method: 'POST', body: formData, credentials: 'same-origin' })
            .then((res) => res.json())
            .then((response) => {
                typing.remove();
                if (!response || response.success !== true) {
                    throw new Error((response && response.data && response.data.message) || t.unknown_error);
                }

                const reply = String(response.data.reply || '');
                const bubble = el('div', 'message-bubble message-ai');
                renderRich(bubble, reply);

                const actions = el('div', 'wpaic-actions');
                actions.appendChild(buildCopyButton(reply));
                if (cfg.add_to_cart_enabled === '1' && cfg.product_id && cfg.wc_add_to_cart_url) {
                    actions.appendChild(buildAddToCartButton());
                }
                bubble.appendChild(actions);

                body.appendChild(bubble);
                scrollDown();
            })
            .catch((err) => {
                typing.remove();
                addError(err && err.message ? err.message : (t.unknown_error || 'Error'));
            })
            .finally(() => {
                sending = false;
                sendBtn.disabled = false;
                input.focus();
            });
    }

    sendBtn.addEventListener('click', sendMessage);
    input.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) {
            e.preventDefault();
            sendMessage();
        }
    });

    // ---------- Proactive triggers ----------
    let hasTriggered = false;

    function currentProductName() {
        return document.querySelector('h1')?.innerText || t.this_product || 'this product';
    }

    function proactive(htmlMessage) {
        if (hasTriggered || widget.classList.contains('open')) return;
        hasTriggered = true;
        openWidget();
        const typing = showTyping();
        setTimeout(() => {
            typing.remove();
            const bubble = el('div', 'message-bubble message-ai');
            if (htmlMessage) {
                bubble.innerHTML = htmlMessage; // sanitized server-side; product name escaped below
            } else {
                bubble.textContent = (t.proactive || 'Hey! Do you have questions about %s? I\'m here to help!')
                    .replace('%s', currentProductName());
            }
            body.appendChild(bubble);
            scrollDown();
        }, 800);
    }

    if (cfg.copy_trigger_enabled === '1') {
        document.addEventListener('copy', () => {
            if (widget.classList.contains('open')) return;
            const template = cfg.copy_trigger_text || '';
            proactive(template ? template.replace('{product_name}', escapeHtml(currentProductName())) : null);
        });
    }

    if (cfg.exit_intent_enabled === '1') {
        document.addEventListener('mouseleave', (e) => {
            if (e.clientY < 0 && window.innerWidth > 768) proactive(null);
        });
    }

    if (cfg.time_trigger_enabled === '1') {
        setTimeout(() => proactive(null), 30000);
    }
})();
