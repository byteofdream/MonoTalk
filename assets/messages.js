/**
 * MonoTalk - Клиент личных сообщений
 * Отправка, получение без перезагрузки, автоскролл, уведомления.
 */
(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        const shell = document.getElementById('messagesShell');
        if (!shell) return;

        const isRo = document.documentElement.lang === 'ro';
        const base = (document.body.dataset.baseUrl || '').replace(/\/+$/, '');
        const csrf = document.body.dataset.csrfToken || '';

        const listEl = document.getElementById('conversationsList');
        const countEl = document.getElementById('conversationsCount');
        const chatEl = document.getElementById('chatMessages');
        const headerEl = document.getElementById('chatHeader');
        const headerLink = document.getElementById('chatPeerLink');
        const headerAvatar = document.getElementById('chatPeerAvatar');
        const headerName = document.getElementById('chatPeerName');
        const headerVerified = document.getElementById('chatPeerVerified');
        const headerStatus = document.getElementById('chatPeerStatus');
        const composer = document.getElementById('messageComposer');
        const textarea = document.getElementById('messageInput');
        const sendBtn = document.getElementById('messageSendBtn');
        const emptyEl = document.getElementById('chatEmpty');
        const backBtn = document.getElementById('messagesBackBtn');

        if (!chatEl || !composer || !textarea || !sendBtn) return;

        let activeConversationId = Number(shell.dataset.conversationId || 0);
        let peerId = Number(shell.dataset.peerId || 0);
        let selectSequence = 0;
        let pollInFlight = false;

        function notify(message, type) {
            if (typeof window.toast === 'function') {
                window.toast(message, type || 'info');
            }
        }

        function i18n(key, fallback, roFallback) {
            return shell.dataset[key] || (isRo && roFallback ? roFallback : fallback) || '';
        }

        function apiUrl(path) {
            return base + '/' + String(path).replace(/^\/+/, '');
        }

        async function request(path, options) {
            const opts = Object.assign({ credentials: 'same-origin' }, options || {});
            const headers = Object.assign({ 'Accept': 'application/json' }, opts.headers || {});
            opts.headers = headers;
            const res = await fetch(apiUrl(path), opts);
            let data = null;
            try {
                data = await res.json();
            } catch (e) {
                throw new Error(i18n('i18nErrorNetwork', 'Network error', 'Eroare de rețea'));
            }
            if (!res.ok || !data || data.success === false) {
                throw new Error((data && data.error) || i18n('i18nErrorNetwork', 'Network error', 'Eroare de rețea'));
            }
            return data;
        }

        function parseServerDate(value) {
            if (!value) return null;
            const match = /^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}):(\d{2})(?::(\d{2}))?/.exec(String(value));
            if (!match) {
                const fallback = new Date(value);
                return isNaN(fallback.getTime()) ? null : fallback;
            }
            return new Date(
                Number(match[1]),
                Number(match[2]) - 1,
                Number(match[3]),
                Number(match[4]),
                Number(match[5]),
                Number(match[6] || 0)
            );
        }

        function pad2(value) {
            return String(value).padStart(2, '0');
        }

        function formatMessageTime(value, withDate) {
            const d = parseServerDate(value);
            if (!d) return '';
            const now = new Date();
            const hh = pad2(d.getHours());
            const mm = pad2(d.getMinutes());
            if (d.toDateString() === now.toDateString()) {
                return hh + ':' + mm;
            }
            const yesterday = new Date(now);
            yesterday.setDate(now.getDate() - 1);
            if (d.toDateString() === yesterday.toDateString()) {
                return i18n('i18nYesterday', 'Yesterday', 'Ieri') + ' ' + hh + ':' + mm;
            }
            const dd = pad2(d.getDate());
            const mo = pad2(d.getMonth() + 1);
            if (d.getFullYear() === now.getFullYear()) {
                return dd + '.' + mo + ' ' + hh + ':' + mm;
            }
            if (withDate === false) {
                return dd + '.' + mo + '.' + d.getFullYear();
            }
            return dd + '.' + mo + '.' + d.getFullYear() + ' ' + hh + ':' + mm;
        }

        function fillAvatar(container, peer) {
            if (!container) return;
            container.innerHTML = '';
            if (peer && peer.avatar_url) {
                const img = document.createElement('img');
                img.src = peer.avatar_url;
                img.alt = '';
                img.loading = 'lazy';
                container.appendChild(img);
            } else {
                const letter = document.createElement('span');
                letter.className = 'avatar-letter';
                letter.textContent = String((peer && peer.username) || '?').slice(0, 1).toUpperCase();
                container.appendChild(letter);
            }
        }

        function setPeer(peer) {
            if (!peer) return;
            peerId = Number(peer.id || 0);
            const username = String(peer.username || '');
            shell.dataset.peerId = String(peerId);
            shell.dataset.peerUsername = username;

            if (headerLink) {
                headerLink.href = base + '/profile.php?user=' + encodeURIComponent(username);
            }
            fillAvatar(headerAvatar, peer);
            if (headerName) {
                headerName.textContent = 'u/' + username;
            }
            if (headerVerified) {
                headerVerified.hidden = !peer.verified;
            }
            if (headerStatus) {
                headerStatus.textContent = peer.is_online
                    ? i18n('i18nOnline', 'Online', 'Conectat')
                    : i18n('i18nOffline', 'Offline', 'Deconectat');
                headerStatus.classList.toggle('is-online', !!peer.is_online);
            }
            if (headerEl) headerEl.classList.remove('is-hidden');
            composer.classList.remove('is-hidden');
            if (emptyEl) emptyEl.classList.add('is-hidden');
        }

        function showChatPlaceholder() {
            chatEl.innerHTML = '';
            const placeholder = document.createElement('div');
            placeholder.className = 'messages-chat-placeholder';
            const icon = document.createElement('span');
            icon.className = 'messages-chat-placeholder-icon';
            icon.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m22 2-7 20-4-9-9-4 20-7Z"/><path d="M22 2 11 13"/></svg>';
            const title = document.createElement('h3');
            title.textContent = i18n('i18nEmptyConvTitle', 'Start the conversation', 'Începe conversația');
            const text = document.createElement('p');
            text.textContent = i18n('i18nEmptyConvText', 'No messages yet.', 'Încă nu există mesaje.');
            placeholder.appendChild(icon);
            placeholder.appendChild(title);
            placeholder.appendChild(text);
            chatEl.appendChild(placeholder);
        }

        function buildMessageRow(message) {
            const row = document.createElement('div');
            row.className = 'message-row' + (message.is_mine ? ' is-mine' : '');
            row.dataset.messageId = String(message.id);

            const bubble = document.createElement('div');
            bubble.className = 'message-bubble';

            const text = document.createElement('div');
            text.className = 'message-text';
            text.textContent = String(message.content || '');

            const time = document.createElement('div');
            time.className = 'message-time';
            time.textContent = formatMessageTime(message.created_at, true);
            time.title = formatMessageTime(message.created_at, true);

            bubble.appendChild(text);
            bubble.appendChild(time);
            row.appendChild(bubble);
            return row;
        }

        function getLastMessageId() {
            let maxId = 0;
            chatEl.querySelectorAll('[data-message-id]').forEach(function (node) {
                const id = Number(node.dataset.messageId || 0);
                if (id > maxId) maxId = id;
            });
            return maxId;
        }

        function isNearBottom() {
            return (chatEl.scrollHeight - chatEl.scrollTop - chatEl.clientHeight) < 140;
        }

        function scrollToBottom(smooth) {
            chatEl.scrollTo({
                top: chatEl.scrollHeight,
                behavior: smooth ? 'smooth' : 'auto'
            });
        }

        function appendMessages(messages, forceScroll) {
            if (!Array.isArray(messages) || !messages.length) return 0;
            const placeholder = chatEl.querySelector('.messages-chat-placeholder');
            if (placeholder) placeholder.remove();

            const near = isNearBottom();
            let added = 0;
            messages.forEach(function (message) {
                if (chatEl.querySelector('[data-message-id="' + String(message.id) + '"]')) {
                    return;
                }
                chatEl.appendChild(buildMessageRow(message));
                added++;
            });

            if (added > 0 && (forceScroll || near)) {
                scrollToBottom(false);
            }
            return added;
        }

        function updateUnread(total) {
            const count = Math.max(0, Number(total) || 0);
            document.querySelectorAll('[data-message-link]').forEach(function (link) {
                let badge = link.querySelector('[data-message-badge]');
                if (count > 0) {
                    if (!badge) {
                        badge = document.createElement('span');
                        badge.className = 'mt-sidebar-badge';
                        badge.setAttribute('data-message-badge', '');
                        link.appendChild(badge);
                    }
                    badge.textContent = count > 99 ? '99+' : String(count);
                } else if (badge) {
                    badge.remove();
                }
            });
            window.dispatchEvent(new CustomEvent('messages:unread', { detail: count }));
        }

        function updateActiveConversation() {
            if (!listEl) return;
            listEl.querySelectorAll('.conversation-item').forEach(function (item) {
                item.classList.toggle('active', Number(item.dataset.conversationId || 0) === activeConversationId);
            });
        }

        function buildConversationItem(conversation) {
            const peer = conversation.peer || {};
            const item = document.createElement('a');
            item.className = 'conversation-item' + (Number(conversation.id) === activeConversationId ? ' active' : '');
            item.href = 'messages.php?conversation=' + encodeURIComponent(String(conversation.id));
            item.dataset.conversationId = String(conversation.id);

            const avatar = document.createElement('span');
            avatar.className = 'conversation-avatar avatar-circle';
            fillAvatar(avatar, peer);

            const main = document.createElement('span');
            main.className = 'conversation-main';

            const top = document.createElement('span');
            top.className = 'conversation-top';

            const name = document.createElement('span');
            name.className = 'conversation-name';
            name.textContent = 'u/' + String(peer.username || '');
            if (peer.verified) {
                const badge = document.createElement('span');
                badge.className = 'verified-badge';
                badge.textContent = '✔';
                badge.title = isRo ? 'Verificat' : 'Verified';
                name.appendChild(document.createTextNode(' '));
                name.appendChild(badge);
            }

            const time = document.createElement('span');
            time.className = 'conversation-time';
            const last = conversation.last_message;
            time.textContent = formatMessageTime(last ? last.created_at : conversation.updated_at, false);

            top.appendChild(name);
            top.appendChild(time);

            const bottom = document.createElement('span');
            bottom.className = 'conversation-bottom';

            const preview = document.createElement('span');
            preview.className = 'conversation-preview';
            if (last) {
                const prefix = last.is_mine ? (i18n('i18nYou', 'You', 'Tu') + ': ') : '';
                preview.textContent = prefix + String(last.content || '').replace(/\s+/g, ' ');
            } else {
                preview.textContent = i18n('i18nEmptyConvTitle', 'Start the conversation', 'Începe conversația');
            }

            bottom.appendChild(preview);

            const unreadCount = Number(conversation.unread_count || 0);
            if (unreadCount > 0) {
                const unread = document.createElement('span');
                unread.className = 'conversation-unread';
                unread.textContent = unreadCount > 99 ? '99+' : String(unreadCount);
                unread.title = i18n('i18nUnreadCount', '%d unread', '%d necitite').replace('%d', String(unreadCount));
                bottom.appendChild(unread);
            }

            main.appendChild(top);
            main.appendChild(bottom);
            item.appendChild(avatar);
            item.appendChild(main);
            return item;
        }

        function renderConversations(conversations) {
            if (!listEl || !Array.isArray(conversations)) return;
            listEl.innerHTML = '';
            if (countEl) countEl.textContent = String(conversations.length);

            if (!conversations.length) {
                const empty = document.createElement('div');
                empty.className = 'messages-list-empty';

                const icon = document.createElement('span');
                icon.className = 'messages-list-empty-icon';
                icon.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m22 2-7 20-4-9-9-4 20-7Z"/><path d="M22 2 11 13"/></svg>';

                const title = document.createElement('h3');
                title.textContent = i18n('i18nEmptyTitle', 'No conversations yet', 'Încă nu există conversații');

                const text = document.createElement('p');
                text.textContent = i18n('i18nEmptyText', '');

                const link = document.createElement('a');
                link.className = 'btn-secondary messages-find-btn';
                link.href = base + '/search.php?type=users';
                link.textContent = i18n('i18nFindUsers', 'Find users', 'Găsește utilizatori');

                empty.appendChild(icon);
                empty.appendChild(title);
                empty.appendChild(text);
                empty.appendChild(link);
                listEl.appendChild(empty);
                return;
            }

            conversations.forEach(function (conversation) {
                listEl.appendChild(buildConversationItem(conversation));
            });
        }

        async function refreshConversations() {
            try {
                const data = await request('api/get_conversations.php');
                renderConversations(data.conversations || []);
                updateUnread(data.unread_total || 0);
            } catch (e) {
                // Тихо игнорируем временные сбои опроса
            }
        }

        async function selectConversation(conversationId) {
            if (!conversationId) return;
            const seq = ++selectSequence;
            try {
                const data = await request('api/get_messages.php?conversation_id=' + encodeURIComponent(String(conversationId)));
                if (seq !== selectSequence) return;
                activeConversationId = Number(data.conversation_id || conversationId);
                shell.dataset.conversationId = String(activeConversationId);
                setPeer(data.peer);
                chatEl.innerHTML = '';
                if (Array.isArray(data.messages) && data.messages.length) {
                    appendMessages(data.messages, true);
                } else {
                    showChatPlaceholder();
                }
                shell.classList.add('has-active');
                updateActiveConversation();
                updateUnread(data.unread_total || 0);
                if (window.history && window.history.replaceState) {
                    window.history.replaceState({}, '', 'messages.php?conversation=' + activeConversationId);
                }
                scrollToBottom(false);
                refreshConversations();
            } catch (e) {
                notify(e.message || i18n('i18nErrorLoad', 'Failed to load messages', 'Nu s-au putut încărca mesajele'), 'error');
            }
        }

        async function pollMessages() {
            if (!activeConversationId || document.hidden || pollInFlight) return;
            pollInFlight = true;
            const sequence = selectSequence;
            const conversationId = activeConversationId;
            const lastId = getLastMessageId();
            try {
                const data = await request(
                    'api/get_messages.php?conversation_id=' + encodeURIComponent(String(conversationId)) +
                    (lastId ? '&after_id=' + lastId : '')
                );
                if (sequence !== selectSequence || conversationId !== activeConversationId) return;
                if (Array.isArray(data.messages) && data.messages.length) {
                    const hasIncoming = data.messages.some(function (m) {
                        return !m.is_mine && Number(m.id) > lastId;
                    });
                    const added = appendMessages(data.messages, false);
                    if (added > 0) {
                        refreshConversations();
                        if (hasIncoming) {
                            const template = i18n('i18nNewToast', 'New message from u/%s', 'Mesaj nou de la u/%s');
                            const username = (data.peer && data.peer.username) || '';
                            notify(template.replace('%s', username), 'info');
                        }
                    }
                }
                updateUnread(data.unread_total || 0);
            } catch (e) {
                // Тихо игнорируем временные сбои
            } finally {
                pollInFlight = false;
            }
        }

        function autoResize() {
            textarea.style.height = 'auto';
            textarea.style.height = Math.min(textarea.scrollHeight, 140) + 'px';
        }

        async function sendMessage() {
            const content = textarea.value.trim();
            if (!content) {
                notify(i18n('i18nErrorEmpty', 'Enter a message', 'Introdu un mesaj'), 'error');
                return;
            }
            if (!activeConversationId && !peerId) return;

            const payload = { content: content };
            if (activeConversationId) {
                payload.conversation_id = activeConversationId;
            } else {
                payload.recipient_id = peerId;
            }

            const draft = textarea.value;
            sendBtn.disabled = true;
            composer.classList.add('is-sending');
            textarea.value = '';
            autoResize();

            try {
                const data = await request('api/send_message.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': csrf
                    },
                    body: JSON.stringify(payload)
                });

                activeConversationId = Number(data.conversation_id || activeConversationId);
                shell.dataset.conversationId = String(activeConversationId);
                if (data.peer) setPeer(data.peer);
                shell.classList.add('has-active');

                appendMessages([data.message], true);
                updateUnread(data.unread_total || 0);
                if (window.history && window.history.replaceState) {
                    window.history.replaceState({}, '', 'messages.php?conversation=' + activeConversationId);
                }
                refreshConversations();
                textarea.focus();
            } catch (e) {
                textarea.value = draft;
                autoResize();
                notify(e.message || i18n('i18nErrorSend', 'Failed to send the message', 'Nu s-a putut trimite mesajul'), 'error');
            } finally {
                sendBtn.disabled = false;
                composer.classList.remove('is-sending');
            }
        }

        composer.addEventListener('submit', function (event) {
            event.preventDefault();
            sendMessage();
        });

        textarea.addEventListener('input', autoResize);

        textarea.addEventListener('keydown', function (event) {
            if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) {
                event.preventDefault();
                sendMessage();
            }
        });

        if (listEl) {
            listEl.addEventListener('click', function (event) {
                const link = event.target.closest('.conversation-item');
                if (!link || !link.dataset.conversationId) return;
                if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button === 1) {
                    return;
                }
                event.preventDefault();
                selectConversation(Number(link.dataset.conversationId));
            });
        }

        if (backBtn) {
            backBtn.addEventListener('click', function () {
                shell.classList.remove('has-active');
                if (window.history && window.history.replaceState) {
                    window.history.replaceState({}, '', 'messages.php');
                }
            });
        }

        // Начальная прокрутка к последнему сообщению
        if (activeConversationId) {
            window.requestAnimationFrame(function () {
                scrollToBottom(false);
            });
        }
        autoResize();
        refreshConversations();

        let messagePollTimer = null;
        let conversationPollTimer = null;

        async function scheduleMessagePoll() {
            await pollMessages();
            messagePollTimer = window.setTimeout(scheduleMessagePoll, document.hidden ? 5000 : 1800);
        }

        async function scheduleConversationRefresh() {
            if (!document.hidden) await refreshConversations();
            conversationPollTimer = window.setTimeout(scheduleConversationRefresh, document.hidden ? 10000 : 5000);
        }

        messagePollTimer = window.setTimeout(scheduleMessagePoll, 500);
        conversationPollTimer = window.setTimeout(scheduleConversationRefresh, 1200);
        document.addEventListener('visibilitychange', function () {
            if (!document.hidden) {
                window.clearTimeout(messagePollTimer);
                window.clearTimeout(conversationPollTimer);
                pollMessages();
                refreshConversations();
                messagePollTimer = window.setTimeout(scheduleMessagePoll, 1800);
                conversationPollTimer = window.setTimeout(scheduleConversationRefresh, 5000);
            }
        });
    });
})();
