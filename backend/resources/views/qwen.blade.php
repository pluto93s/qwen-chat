<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Local Qwen Chat</title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://w3.org' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='8' fill='%2310b981'/%3E%3Ctext x='16' y='22' text-anchor='middle' font-family='system-ui,sans-serif' font-size='18' font-weight='700' fill='%2309090b'%3EQ%3C/text%3E%3C/svg%3E">
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            background: #09090b;
            color: #f4f4f5;
            font-family: system-ui, -apple-system, sans-serif;
            height: 100vh;
            display: flex;
        }

        aside {
            width: 260px;
            border-right: 1px solid #27272a;
            background: #101013;
            display: flex;
            flex-direction: column;
            padding: 1rem;
            gap: 0.75rem;
        }

        .history-list {
            flex: 1;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 0.35rem;
        }

        .history-item {
            display: flex;
            align-items: center;
            gap: 0.35rem;
            border-radius: 8px;
            padding: 0.45rem 0.6rem;
            background: transparent;
            cursor: pointer;
            font-size: 0.85rem;
            color: #d4d4d8;
        }

        .history-item:hover,
        .history-item.active {
            background: #1f1f23;
            color: #fff;
        }

        .history-title {
            flex: 1;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .btn-del {
            background: transparent;
            color: #71717a;
            padding: 0.15rem 0.35rem;
            font-size: 0.8rem;
        }

        .btn-del:hover {
            color: #f87171;
        }

        .shell {
            flex: 1;
            display: flex;
            flex-direction: column;
            min-width: 0;
        }

        header {
            border-bottom: 1px solid #27272a;
            padding: 1rem 1.5rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #121215;
        }

        .title-wrap {
            display: flex;
            align-items: center;
            gap: 10px;
            font-weight: 600;
            font-size: 1rem;
        }

        .dot {
            height: 10px;
            width: 10px;
            border-radius: 50%;
            background: #10b981;
            display: inline-block;
        }

        button {
            cursor: pointer;
            border: none;
            border-radius: 8px;
            padding: 0.45rem 0.85rem;
            font-size: 0.82rem;
            font-weight: 500;
            transition: 0.15s;
        }

        .btn-gray {
            background: #27272a;
            color: #f4f4f5;
        }

        .btn-gray:hover {
            background: #3f3f46;
        }

        .btn-red {
            background: #450a0a;
            color: #fca5a5;
            border: 1px solid #7f1d1d;
        }

        .btn-red:hover {
            background: #7f1d1d;
        }

        .btn-blue {
            background: #2563eb;
            color: #fff;
            padding: 0.7rem 1.25rem;
            font-size: 0.9rem;
        }

        .btn-blue:hover {
            background: #1d4ed8;
        }

        .btn-blue:disabled {
            opacity: 0.4;
            cursor: not-allowed;
        }

        main {
            flex: 1;
            overflow-y: auto;
            padding: 1.5rem;
            max-width: 850px;
            width: 100%;
            margin: 0 auto;
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .empty-msg {
            text-align: center;
            color: #71717a;
            font-size: 0.9rem;
            margin-top: 2.5rem;
        }

        .msg-user {
            align-self: flex-end;
            background: #2563eb;
            color: #fff;
            padding: 0.75rem 1rem;
            border-radius: 14px;
            max-width: 75%;
            white-space: pre-wrap;
            line-height: 1.5;
            font-size: 0.95rem;
        }

        .msg-ai {
            align-self: flex-start;
            background: #18181b;
            border: 1px solid #27272a;
            color: #f4f4f5;
            padding: 0.85rem 1.15rem;
            border-radius: 14px;
            max-width: 85%;
            white-space: pre-wrap;
            line-height: 1.6;
            font-size: 0.95rem;
        }

        footer {
            border-top: 1px solid #27272a;
            padding: 1rem;
            background: #121215;
        }

        .composer {
            max-width: 850px;
            margin: 0 auto;
            display: flex;
            gap: 0.75rem;
        }

        textarea {
            flex: 1;
            background: #18181b;
            border: 1px solid #3f3f46;
            color: #fff;
            border-radius: 10px;
            padding: 0.75rem 1rem;
            font-family: inherit;
            font-size: 0.95rem;
            resize: none;
        }

        textarea:focus {
            outline: none;
            border-color: #3b82f6;
        }

        .msg-ai.rich {
            white-space: normal;
        }

        .msg-ai.rich p {
            margin-bottom: 0.55rem;
            white-space: pre-wrap;
        }

        .msg-ai.rich p:last-child {
            margin-bottom: 0;
        }

        .code-wrap {
            margin: 0.65rem 0;
            border: 1px solid #27272a;
            border-radius: 10px;
            overflow: hidden;
            background: #0d1117;
        }

        .code-head {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 0.35rem 0.75rem;
            background: #161b22;
            border-bottom: 1px solid #27272a;
            font-size: 0.75rem;
            color: #9ca3af;
        }

        .btn-copy {
            background: #27272a;
            color: #e4e4e7;
            padding: 0.2rem 0.55rem;
            border-radius: 6px;
            font-size: 0.72rem;
        }

        .btn-copy:hover {
            background: #3f3f46;
        }

        .code-wrap pre {
            padding: 0.85rem 1rem;
            overflow-x: auto;
            font-family: ui-monospace, SFMono-Regular, Consolas, monospace;
            font-size: 0.85rem;
            line-height: 1.5;
            color: #e6edf3;
            white-space: pre;
        }

        .inline-code {
            background: #27272a;
            color: #7dd3fc;
            padding: 0.1rem 0.35rem;
            border-radius: 5px;
            font-family: ui-monospace, Consolas, monospace;
            font-size: 0.86em;
        }

        .tok-tag {
            color: #7ee787;
        }

        .tok-attr {
            color: #79c0ff;
        }

        .tok-str {
            color: #a5d6ff;
        }

        .tok-kw {
            color: #ff7b72;
        }

        .tok-num {
            color: #f2cc60;
        }

        .tok-com {
            color: #8b949e;
            font-style: italic;
        }

        .composer-wrap {
            max-width: 850px;
            margin: 0 auto;
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .composer {
            width: 100%;
            margin: 0;
        }

        .attach-bar {
            display: flex;
            flex-wrap: wrap;
            gap: 0.4rem;
        }

        .chip {
            background: #27272a;
            color: #e4e4e7;
            font-size: 0.76rem;
            padding: 0.25rem 0.55rem;
            border-radius: 6px;
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
        }

        .chip button {
            background: transparent;
            color: #a1a1aa;
            padding: 0;
            font-size: 0.85rem;
        }

        .btn-attach {
            background: #27272a;
            color: #e4e4e7;
            padding: 0.7rem 0.9rem;
            font-size: 0.9rem;
        }

        .btn-attach:hover {
            background: #3f3f46;
        }

        .msg-imgs {
            display: flex;
            flex-wrap: wrap;
            gap: 0.45rem;
            margin-top: 0.45rem;
        }

        .msg-imgs img {
            max-width: 220px;
            max-height: 160px;
            border-radius: 8px;
            object-fit: cover;
            display: block;
        }

        .thinking {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            color: #a1a1aa;
        }

        .thinking-dots {
            display: inline-flex;
            gap: 4px;
        }

        .thinking-dots i {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: #a1a1aa;
            display: inline-block;
            animation: pulseDot 1.2s infinite ease-in-out;
        }

        .thinking-dots i:nth-child(2) {
            animation-delay: 0.2s;
        }

        .thinking-dots i:nth-child(3) {
            animation-delay: 0.4s;
        }

        @keyframes pulseDot {

            0%,
            80%,
            100% {
                opacity: 0.25;
                transform: translateY(0);
            }

            40% {
                opacity: 1;
                transform: translateY(-3px);
            }
        }

        .controls {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            flex-wrap: wrap;
        }

        .ctrl-select {
            background: #18181b;
            color: #e4e4e7;
            border: 1px solid #3f3f46;
            border-radius: 8px;
            padding: 0.4rem 0.6rem;
            font-size: 0.8rem;
        }

        .btn-stop {
            background: #7f1d1d;
            color: #fecaca;
            padding: 0.7rem 1.15rem;
            font-size: 0.9rem;
        }

        .btn-stop:hover {
            background: #991b1b;
        }
    </style>
</head>

<body>
    <aside>
        <button type="button" onclick="startNewChat()" class="btn-gray">+ New Chat</button>
        <div id="historyList" class="history-list"></div>
    </aside>
    <div class="shell">
        <header>
            <div class="title-wrap">
                <span class="dot"></span>
                <select id="modelSelect" class="ctrl-select" title="Ollama model"></select>
                <select id="presetSelect" class="ctrl-select" title="System prompt preset">
                    <option value="">Default</option>
                    <option value="Answer concisely with clean, copy-pasteable code and brief explanations.">Concise
                        coder</option>
                    <option
                        value="Reply in clear, natural Lithuanian unless code or technical identifiers require English.">
                        Lithuanian helper</option>
                    <option value="Review strictly for bugs, edge cases, and security issues. Skip fluff.">Strict
                        reviewer</option>
                </select>
            </div>
            <button type="button" onclick="unloadGpu()" id="unloadBtn" class="btn-red">Unload GPU/RAM</button>
        </header>
        <main id="chatBox">
            <div class="empty-msg">Running locally via Ollama. Conversations are saved in SQLite.</div>
        </main>
        <footer>
            <div class="composer-wrap">
                <div id="attachBar" class="attach-bar"></div>
                <div class="composer">
                    <input type="file" id="fileInput" multiple hidden
                        accept="image/*,.txt,.md,.php,.js,.ts,.css,.html,.json,.csv,.sql,.py,.xml,.log">
                    <button type="button" id="attachBtn" class="btn-attach" title="Attach image or file">+</button>
                    <textarea id="promptInput" rows="1" placeholder="Message Qwen..."></textarea>
                    <button type="button" id="sendBtn" class="btn-blue">Send</button>
                    <button type="button" id="stopBtn" class="btn-stop" hidden>Stop</button>
                </div>
            </div>
        </footer>
    </div>
    <script>
        const chatBox = document.getElementById('chatBox');
        const historyList = document.getElementById('historyList');
        const promptInput = document.getElementById('promptInput');
        const sendBtn = document.getElementById('sendBtn');
        const attachBtn = document.getElementById('attachBtn');
        const fileInput = document.getElementById('fileInput');
        const attachBar = document.getElementById('attachBar');
        const csrf = document.querySelector('meta[name="csrf-token"]').content;
        const modelSelect = document.getElementById('modelSelect');
        const presetSelect = document.getElementById('presetSelect');
        const stopBtn = document.getElementById('stopBtn');
        let activeController = null;

        // Loads installed Ollama models from /qwen/models into the header dropdown.
        async function loadModels() {
            try {
                const res = await fetch('/qwen/models', {
                    cache: 'no-store'
                });
                const data = await res.json();
                modelSelect.innerHTML = '';
                for (const name of data.models || []) {
                    const opt = document.createElement('option');
                    opt.value = name;
                    opt.textContent = name;
                    if (name === data.default) opt.selected = true;
                    modelSelect.appendChild(opt);
                }
            } catch (e) {}
        }

        stopBtn.addEventListener('click', () => {
            if (activeController) activeController.abort();
        });

        let activeConversationId = null;
        let pendingFiles = [];

        // Escapes HTML characters so user text and code render safely as text.
        function escHtml(s) {
            return String(s)
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;');
        }

        // Draws removable filename chips above the composer for queued attachments.
        function renderAttachBar() {
            attachBar.innerHTML = '';
            pendingFiles.forEach((file, idx) => {
                const chip = document.createElement('span');
                chip.className = 'chip';
                chip.textContent = file.name + ' ';

                const removeBtn = document.createElement('button');
                removeBtn.type = 'button';
                removeBtn.textContent = '×';
                removeBtn.addEventListener('click', () => {
                    pendingFiles.splice(idx, 1);
                    renderAttachBar();
                });

                chip.appendChild(removeBtn);
                attachBar.appendChild(chip);
            });
        }

        // Colors markup (HTML/XML/Blade) and common code tokens offline.
        function highlightCode(raw, lang) {
            const l = (lang || '').toLowerCase();
            const isMarkup = ['html', 'htm', 'xml', 'svg', 'blade', 'vue'].includes(l);

            if (isMarkup) {
                return raw.replace(/<!--[\s\S]*?-->|<\/?[a-zA-Z][\w:-]*(?:\s+[\s\S]*?)?\/?>/g, (m) => {
                    if (m.startsWith('<!--')) return `<span class="tok-com">${escHtml(m)}</span>`;
                    const inner = m.replace(/^(\<\/?)([a-zA-Z][\w:-]*)/, (_, br, tag) =>
                        escHtml(br) + `<span class="tok-tag">${escHtml(tag)}</span>`
                    );
                    return inner.replace(/([a-zA-Z:@-]+)(=)("[^"]*"|'[^']*')/g, (_, a, eq, v) =>
                        `<span class="tok-attr">${escHtml(a)}</span>${eq}<span class="tok-str">${escHtml(v)}</span>`
                    );
                });
            }

            const pattern =
                /(\/\/[^\n]*|#[^\n]*|\/\*[\s\S]*?\*\/|"(?:\\.|[^"\\])*"|'(?:\\.|[^'\\])*'|`(?:\\.|[^`\\])*`|\b(?:function|return|const|let|var|if|else|for|while|class|public|private|protected|use|namespace|new|try|catch|async|await|true|false|null|echo|def|import|from)\b|\b\d+(?:\.\d+)?\b)/g;
        let out = '';
        let last = 0;

        for (const match of raw.matchAll(pattern)) {
            out += escHtml(raw.slice(last, match.index));
            const tok = match[0];
            let cls = 'tok-num';
            if (tok.startsWith('//') || tok.startsWith('#') || tok.startsWith('/*')) cls = 'tok-com';
            else if (tok.startsWith('"') || tok.startsWith("'") || tok.startsWith('`')) cls = 'tok-str';
                else if (/^[a-zA-Z]/.test(tok)) cls = 'tok-kw';
                out += `<span class="${cls}">${escHtml(tok)}</span>`;
                last = match.index + tok.length;
            }
            return out + escHtml(raw.slice(last));
        }

        // Formats inline code, **bold**, and *italic* on already-escaped plain text.
        function formatInline(raw) {
            return escHtml(raw)
                .replace(/`([^`\n]+)`/g, '<code class="inline-code">$1</code>')
            .replace(/\*\*([^*\n]+)\*\*/g, '<strong>$1</strong>')
            .replace(/(^|[^\*])\*([^*\n]+)\*(?!\*)/g, '$1<em>$2</em>');
    }

    // Renders moving thinking dots, formatted text, and syntax-highlighted code blocks.
    function renderMessage(bubble, text) {
        bubble.classList.add('rich');
        if (text === '__THINKING__') {
            bubble.innerHTML =
                '<span class="thinking">Thinking<span class="thinking-dots"><i></i><i></i><i></i></span></span>';
            return;
        }

        const parts = String(text).split(/```([a-zA-Z0-9_-]*)\n?([\s\(\S\)]*?)(?:```|$)/g);
        let html = '';

        for (let i = 0; i < parts.length; i += 3) {
            const plain = parts[i];
            if (plain) {
                html += `<p>${formatInline(plain)}</p>`;
            }
            if (i + 2 < parts.length) {
                const lang = parts[i + 1] || 'code';
                const code = parts[i + 2].replace(/\n$/, '');
                html +=
                    `<div class="code-wrap"><div class="code-head"><span>${escHtml(lang)}</span><button type="button" class="btn-copy">Copy</button></div><pre><code>${highlightCode(code, lang)}</code></pre></div>`;
                }
            }

            bubble.innerHTML = html;
            bubble.querySelectorAll('.btn-copy').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const codeText = btn.closest('.code-wrap').querySelector('code').textContent;
                    navigator.clipboard.writeText(codeText);
                    btn.textContent = 'Copied';
                    setTimeout(() => {
                        btn.textContent = 'Copy';
                    }, 1500);
                });
            });
        }

        // Appends a user or assistant bubble along with any image thumbnails.
        function appendBubble(role, content, imageUrls = []) {
            const bubble = document.createElement('div');
            bubble.className = role === 'user' ? 'msg-user' : 'msg-ai';

            if (role === 'assistant') {
                renderMessage(bubble, content);
            } else if (content) {
                bubble.textContent = content;
            }

            if (imageUrls.length > 0) {
                const wrap = document.createElement('div');
                wrap.className = 'msg-imgs';
                for (const url of imageUrls) {
                    const img = document.createElement('img');
                    img.src = url;
                    img.alt = 'Attached image';
                    wrap.appendChild(img);
                }
                bubble.appendChild(wrap);
            }

            chatBox.appendChild(bubble);
            chatBox.scrollTop = chatBox.scrollHeight;
            return bubble;
        }

        // Fetches saved SQLite conversations and rebuilds the sidebar with delete buttons.
        async function loadConversations() {
            const res = await fetch('/qwen/conversations', {
                cache: 'no-store'
            });
            const items = await res.json();
            historyList.innerHTML = '';

            for (const item of items) {
                const row = document.createElement('div');
                row.className = 'history-item' + (item.id === activeConversationId ? ' active' : '');

                const title = document.createElement('span');
                title.className = 'history-title';
                title.textContent = item.title;
                title.addEventListener('click', () => openConversation(item.id));

                const del = document.createElement('button');
                del.type = 'button';
                del.className = 'btn-del';
                del.textContent = '×';
                del.addEventListener('click', async (e) => {
                    e.stopPropagation();
                    await fetch('/qwen/conversations/' + item.id, {
                        method: 'DELETE',
                        headers: {
                            'X-CSRF-TOKEN': csrf
                        }
                    });
                    if (activeConversationId === item.id) startNewChat();
                    else loadConversations();
                });

                row.appendChild(title);
                row.appendChild(del);
                historyList.appendChild(row);
            }
        }

        // Loads saved messages, image thumbnails, and non-image filenames for a thread.
        async function openConversation(id) {
            const res = await fetch('/qwen/conversations/' + id, {
                cache: 'no-store'
            });
            if (!res.ok) return;
            const data = await res.json();
            activeConversationId = data.id;
            chatBox.innerHTML = '';

            for (const msg of data.messages) {
                const atts = Array.isArray(msg.attachments) ? msg.attachments : [];
                const imgUrls = atts.filter((a) => a.type === 'image' && a.url).map((a) => a.url);
                const fileNames = atts.filter((a) => a.type !== 'image').map((a) => '[' + a.name + ']').join(' ');
                const body = msg.role === 'user' ? [msg.content, fileNames].filter(Boolean).join('\n') :
                    msg.content;
                appendBubble(msg.role, body, imgUrls);
            }
            loadConversations();
        }

        // Resets the active conversation ID and clears queued attachments.
        function startNewChat() {
            activeConversationId = null;
            pendingFiles = [];
            renderAttachBar();
            chatBox.innerHTML = '<div class="empty-msg">New conversation started.</div>';
            loadConversations();
        }

        // Sends prompt text, files, model, and preset via FormData and streams tokens live.
        async function sendMessage() {
            if (sendBtn.disabled) return;
            const text = promptInput.value.trim();
            if (!text && pendingFiles.length === 0) return;

            const filesToSend = pendingFiles.slice();
            const previewUrls = filesToSend
                .filter((f) => f.type.startsWith('image/'))
                .map((f) => URL.createObjectURL(f));
            const nonImageLabels = filesToSend
                .filter((f) => !f.type.startsWith('image/'))
                .map((f) => '[' + f.name + ']')
                .join(' ');
            const displayText = [text, nonImageLabels].filter(Boolean).join('\n');

            promptInput.value = '';
            pendingFiles = [];
            renderAttachBar();
            sendBtn.disabled = true;

            activeController = new AbortController();
            stopBtn.hidden = false;

            const empty = chatBox.querySelector('.empty-msg');
            if (empty) empty.remove();

            appendBubble('user', displayText, previewUrls);
            const aiBubble = appendBubble('assistant', '__THINKING__');
            let fullReply = '';

            try {
                const formData = new FormData();
                if (activeConversationId) formData.append('conversation_id', activeConversationId);
                formData.append('message', text);
                formData.append('model', modelSelect.value);
                formData.append('system', presetSelect.value);
                for (const f of filesToSend) formData.append('files[]', f);

                const response = await fetch('/qwen/stream', {
                    method: 'POST',
                    cache: 'no-store',
                    signal: activeController.signal,
                    headers: {
                        'Accept': 'text/plain',
                        'X-CSRF-TOKEN': csrf
                    },
                    body: formData
                });
                if (!response.ok) throw new Error('HTTP ' + response.status);

                const reader = response.body.getReader();
                const decoder = new TextDecoder();
                let buffer = '';

                while (true) {
                    const {
                        done,
                        value
                    } = await reader.read();
                    if (done) break;
                    buffer += decoder.decode(value, {
                        stream: true
                    });
                    const lines = buffer.split('\n');
                    buffer = lines.pop();

                    for (const line of lines) {
                        if (!line.trim()) continue;
                        const json = JSON.parse(line);
                        if (json.conversation_id) {
                            activeConversationId = json.conversation_id;
                            continue;
                        }
                        if (json.error) throw new Error(json.error);
                        if (json.message && json.message.content) {
                            fullReply += json.message.content;
                            renderMessage(aiBubble, fullReply);
                            chatBox.scrollTop = chatBox.scrollHeight;
                        }
                    }
                }

                if (buffer.trim()) {
                    const json = JSON.parse(buffer);
                    if (json.error) throw new Error(json.error);
                    if (json.message && json.message.content) {
                        fullReply += json.message.content;
                        renderMessage(aiBubble, fullReply);
                    }
                }
                await loadConversations();
            } catch (err) {
                if (err.name === 'AbortError') {
                    if (!fullReply) aiBubble.textContent = '[Stopped]';
                } else {
                    const errBox = document.createElement('div');
                    errBox.style.color = '#f87171';
                    errBox.style.marginTop = '10px';
                    errBox.textContent = '[Error]: ' + err.message;
                    aiBubble.appendChild(errBox);
                }
            } finally {
                activeController = null;
                stopBtn.hidden = true;
                sendBtn.disabled = false;
                promptInput.focus();
            }
        }

        // Unloads the currently selected model from GPU/RAM immediately.
        async function unloadGpu() {
            const btn = document.getElementById('unloadBtn');
            btn.textContent = 'Unloading...';
            await fetch('/qwen/unload', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrf
                },
                body: JSON.stringify({
                    model: modelSelect.value
                })
            });
            btn.textContent = 'GPU/RAM Freed';
            setTimeout(() => {
                btn.textContent = 'Unload GPU/RAM';
            }, 2500);
        }

        attachBtn.addEventListener('click', () => fileInput.click());
        fileInput.addEventListener('change', () => {
            for (const f of fileInput.files) pendingFiles.push(f);
            fileInput.value = '';
            renderAttachBar();
        });
        sendBtn.addEventListener('click', sendMessage);
        promptInput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                sendMessage();
            }
        });

        loadModels();
        loadConversations();
    </script>
</body>
</html>
