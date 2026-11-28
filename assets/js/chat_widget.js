/* TICO Chat Widget
   ---------------------------------------------------------
   Two modes, selected by `window.CHAT_MODE` (set before this
   script loads):
     - 'human' (default) → posts to api/chat_api.php (used by product.php)
     - 'ai'              → posts JSON to api/shop_assist.php (used by services.php)
   ---------------------------------------------------------- */

const CHAT_MODE = (typeof window !== 'undefined' && window.CHAT_MODE) || 'human';

function openChatWidget() {
    document.getElementById('chatWidget').classList.add('active');
    document.body.classList.add('chat-widget-open');
    setTimeout(() => {
        const body = document.getElementById('chatBody');
        body.scrollTop = body.scrollHeight;
    }, 100);

    if (CHAT_MODE === 'ai') {
        // Drop in a friendly greeting on first open
        const view = document.getElementById('chatMessagesView');
        if (view && !view.dataset.greeted) {
            appendMessage('supplier', "Hi! I'm TICO's AI assistant. Ask me about shipping, refunds, warranty, or any product — I'm here 24/7.");
            view.dataset.greeted = '1';
        }
    } else {
        pollMessages();
    }
}

function closeChatWidget() {
    document.getElementById('chatWidget').classList.remove('active');
    document.body.classList.remove('chat-widget-open');
}

document.getElementById('chatInputMsg')?.addEventListener('input', function() {
    const btn = document.querySelector('.btn-chat-send');
    if (this.value.trim().length > 0) {
        btn.classList.add('active');
    } else {
        btn.classList.remove('active');
    }
});

function sendQuickMessage(msg) {
    document.getElementById('chatInputMsg').value = msg;
    document.querySelector('.btn-chat-send').classList.add('active');
    document.getElementById('chatForm').dispatchEvent(new Event('submit'));
}

let pollInterval = null;

function clearChatAttachPreview() {
    const prev = document.getElementById('chatAttachPreview');
    const name = document.getElementById('chatAttachName');
    if (prev) prev.hidden = true;
    if (name) name.textContent = '';
}

function handleSendChat(e) {
    e.preventDefault();
    const input = document.getElementById('chatInputMsg');
    const msg = input.value.trim();
    const fileInput = document.getElementById('chatFile');
    const file = (fileInput && fileInput.files.length) ? fileInput.files[0] : null;
    if (!msg && !file) return;

    const btn = document.querySelector('.btn-chat-send');
    input.value = '';
    btn.classList.remove('active');

    if (CHAT_MODE === 'ai') {
        // AI mode is text-only
        appendMessage('buyer', msg);
        const typingId = 'typing-' + Date.now();
        appendMessage('supplier', '<span class="ai-typing"><span></span><span></span><span></span></span>', typingId);

        fetch('api/shop_assist.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ message: msg })
        })
        .then(r => r.json())
        .then(res => {
            const el = document.getElementById(typingId);
            if (el) el.remove();
            appendMessage('supplier', res.reply || 'Sorry, I had trouble answering that. Try again?');
        })
        .catch(err => {
            const el = document.getElementById(typingId);
            if (el) el.remove();
            appendMessage('supplier', 'Network error — please try again.');
            console.error(err);
        });
        return;
    }

    // Human chat mode (chat_api.php) — supports image/file attachments
    const productId = document.getElementById('chatProductId').value;
    const formData = new FormData();
    formData.append('action', 'send');
    formData.append('message', msg);
    formData.append('product_id', productId);
    if (file) formData.append('attachment', file);

    if (fileInput) fileInput.value = '';
    clearChatAttachPreview();

    fetch('api/chat_api.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(res => {
            if (!res.success) alert(res.error || 'Could not send your message.');
            else pollMessages();
        })
        .catch(console.error);
}

// Attachment picker (human chat). These elements only exist on product.php.
(function initChatAttach() {
    const fileInput  = document.getElementById('chatFile');
    const attachBtn  = document.getElementById('chatAttachBtn');
    const clearBtn   = document.getElementById('chatAttachClear');
    const prev       = document.getElementById('chatAttachPreview');
    const name       = document.getElementById('chatAttachName');
    const sendBtn    = document.querySelector('.btn-chat-send');
    if (!fileInput || !attachBtn) return;

    attachBtn.addEventListener('click', () => fileInput.click());
    fileInput.addEventListener('change', () => {
        if (fileInput.files.length) {
            name.textContent = fileInput.files[0].name;
            prev.hidden = false;
            if (sendBtn) sendBtn.classList.add('active');
        } else {
            clearChatAttachPreview();
        }
    });
    if (clearBtn) clearBtn.addEventListener('click', () => {
        fileInput.value = '';
        clearChatAttachPreview();
        const hasText = (document.getElementById('chatInputMsg').value || '').trim().length > 0;
        if (!hasText && sendBtn) sendBtn.classList.remove('active');
    });
})();

function pollMessages() {
    if (CHAT_MODE === 'ai') return;
    if (!document.getElementById('chatWidget').classList.contains('active')) return;

    const productId = document.getElementById('chatProductId')?.value || '';
    fetch(`api/chat_api.php?action=get&product_id=${productId}&_t=${Date.now()}`)
    .then(r => r.json())
    .then(res => {
        if (res.success && res.messages) {
            renderMessages(res.messages);
        }
    })
    .finally(() => {
        clearTimeout(pollInterval);
        pollInterval = setTimeout(pollMessages, 3000);
    });
}

function renderChatAttachment(m) {
    if (!m.attachment_path) return '';
    const url = m.attachment_path;            // product.php sits at project root
    const name = (m.attachment_name || 'attachment').replace(/[<>&"]/g, '');
    if (m.attachment_type === 'image') {
        return `<a href="${url}" target="_blank" rel="noopener"><img src="${url}" alt="${name}" style="max-width:200px;max-height:200px;border-radius:10px;display:block;margin-top:6px;cursor:pointer;"></a>`;
    }
    return `<a href="${url}" target="_blank" rel="noopener" download style="display:inline-flex;align-items:center;gap:6px;margin-top:6px;padding:7px 11px;background:rgba(0,0,0,0.06);border-radius:8px;color:inherit;text-decoration:none;font-size:13px;font-weight:600;"><i class="fa-solid fa-paperclip"></i> ${name}</a>`;
}

function renderMessages(messages) {
    const view = document.getElementById('chatMessagesView');
    let html = '';
    messages.forEach(m => {
        const cls = m.sender_type === 'buyer' ? 'msg-buyer' : 'msg-supplier';
        html += `
            <div class="msg-row ${cls}">
                <div class="msg-bubble">
                    ${m.message || ''}${renderChatAttachment(m)}
                    <div class="msg-time">${new Date(m.created_at).toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'})}</div>
                </div>
            </div>
        `;
    });
    const body = document.getElementById('chatBody');
    const isScrolledToBottom = body.scrollHeight - body.clientHeight <= body.scrollTop + 50;

    view.innerHTML = html;

    if (isScrolledToBottom) {
        body.scrollTop = body.scrollHeight;
    }
}

function appendMessage(sender, text, id) {
    const view = document.getElementById('chatMessagesView');
    const cls = sender === 'buyer' ? 'msg-buyer' : 'msg-supplier';
    const time = new Date().toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});
    const idAttr = id ? ` id="${id}"` : '';
    view.insertAdjacentHTML('beforeend', `
        <div class="msg-row ${cls}"${idAttr}>
            <div class="msg-bubble">
                ${text}
                <div class="msg-time">${time}</div>
            </div>
        </div>
    `);
    const body = document.getElementById('chatBody');
    body.scrollTop = body.scrollHeight;
}
