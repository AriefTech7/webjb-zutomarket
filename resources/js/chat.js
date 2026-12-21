// Live chat: the buyer's floating widget and the admin's conversation page share this code. Each [data-chat] box polls
// its endpoint with ?after=<last id> and appends new messages; message text is always set with textContent.

/** Highest message id seen so far, so the next poll only asks for newer ones. */
export function lastMessageId(messages, current = 0) {
    return messages.reduce((max, message) => Math.max(max, Number(message.id) || 0), current);
}

/** Drops messages already on screen (a reply can arrive both from send() and from the next poll). */
export function onlyNew(messages, shownIds) {
    return messages.filter((message) => !shownIds.has(message.id));
}

/** The buyer's chats as tabs: the ones the server knows plus the one on screen when it has no messages yet. */
export function withCurrent(threads, current, store) {
    const list = threads?.length ? threads : [store];
    return list.some((thread) => thread.toko === current.toko) ? list : [...list, { ...current, unread: 0 }];
}

/** Which chat the round button opens: the one shown last, unless only another one has a new reply. */
export function threadToOpen(threads, current) {
    if (threads.some((thread) => thread.toko === current.toko && thread.unread > 0)) return current;
    return threads.find((thread) => thread.unread > 0) ?? current;
}

function csrfToken() {
    return document.querySelector('meta[name="csrf-token"]')?.content ?? '';
}

/** toko(): whose chat this is (0 = the store); only the buyer widget switches between chats. */
function createChat(box, { isOpen, onData, toko = () => 0 }) {
    const list = box.querySelector('[data-chat-list]');
    const form = box.querySelector('[data-chat-form]');
    const input = form.elements.body;
    const status = box.querySelector('[data-chat-status]');
    const empty = box.querySelector('[data-chat-empty]');
    const shown = new Set([...list.querySelectorAll('[data-message-id]')].map((item) => Number(item.dataset.messageId)));
    let after = lastMessageId([...shown].map((id) => ({ id })));
    let busy = false;
    let sending = false;
    // Goes up when the box switches to another chat, so a late answer for the previous one is ignored.
    let run = 0;

    const clear = () => {
        list.replaceChildren();
        shown.clear();
        after = 0;
        if (empty) empty.hidden = false;
    };

    const append = (messages) => {
        const fresh = onlyNew(messages, shown);
        if (!fresh.length) return;
        const nearBottom = list.scrollHeight - list.scrollTop - list.clientHeight < 80;
        fresh.forEach((message) => {
            shown.add(message.id);
            const item = document.createElement('li');
            item.className = `chat-msg ${message.mine ? 'is-mine' : ''}`;
            item.dataset.messageId = message.id;
            const bubble = document.createElement('p');
            bubble.className = 'chat-bubble';
            bubble.textContent = message.body;
            const time = document.createElement('span');
            time.className = 'chat-time';
            time.textContent = message.time;
            item.append(bubble, time);
            list.append(item);
        });
        after = lastMessageId(fresh, after);
        if (empty) empty.hidden = true;
        if (nearBottom || fresh.some((message) => message.mine)) list.scrollTop = list.scrollHeight;
    };

    const poll = async () => {
        if (busy) return;
        busy = true;
        const started = run;
        try {
            const url = new URL(box.dataset.chatEndpoint, window.location.href);
            url.searchParams.set('after', String(after));
            if (toko()) url.searchParams.set('toko', String(toko()));
            if (isOpen()) url.searchParams.set('seen', '1');
            const response = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin', cache: 'no-store' });
            if (!response.ok) return;
            const data = await response.json();
            if (started !== run) return;
            // The admin deleted this chat: start again from an empty conversation.
            if (data.cleared) clear();
            append(data.messages ?? []);
            onData?.(data);
        } catch {
            // Offline for a moment: the next poll tries again.
        } finally {
            if (started === run) busy = false;
        }
    };
    /** Poll now, also when an older request is still on its way. */
    const refresh = () => {
        run += 1;
        busy = false;
        return poll();
    };

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const body = input.value.trim();
        if (!body || sending) return;
        sending = true;
        const button = form.querySelector('button[type="submit"]');
        button.disabled = true;
        status.textContent = '';
        try {
            const response = await fetch(box.dataset.chatSend, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrfToken() },
                body: JSON.stringify(toko() ? { body, toko: toko() } : { body }),
            });
            const data = await response.json().catch(() => ({}));
            if (!response.ok) {
                status.textContent = data.errors?.body?.[0] ?? (response.status === 429 ? 'Terlalu cepat, tunggu sebentar.' : 'Pesan belum terkirim. Coba lagi.');
                return;
            }
            input.value = '';
            append([data.message]);
        } catch {
            status.textContent = 'Pesan belum terkirim. Periksa koneksi lalu coba lagi.';
        } finally {
            sending = false;
            button.disabled = false;
            input.focus();
        }
    });
    // Enter sends, Shift+Enter makes a new line.
    input.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) {
            event.preventDefault();
            form.requestSubmit();
        }
    });

    list.scrollTop = list.scrollHeight;
    return {
        poll,
        refresh,
        isSending: () => sending,
        /** Empty the box for another chat; the caller changes toko() first. */
        restart: () => {
            clear();
            status.textContent = '';
            return refresh();
        },
    };
}

function every(ms, task) {
    let timer;
    const tick = async () => {
        if (document.visibilityState === 'visible') await task();
        timer = setTimeout(tick, typeof ms === 'function' ? ms() : ms);
    };
    timer = setTimeout(tick, typeof ms === 'function' ? ms() : ms);
    document.addEventListener('visibilitychange', () => { if (document.visibilityState === 'visible') task(); });
    return () => clearTimeout(timer);
}

export function initialiseChat() {
    // Storefront widget. Guests get the panel with a sign-in button only (no [data-chat] box, nothing to poll).
    const widget = document.querySelector('[data-chat-widget]');
    if (widget) {
        const panel = widget.querySelector('[data-chat-panel]');
        const badge = widget.querySelector('[data-chat-badge]');
        const box = widget.querySelector('[data-chat]');
        const expand = widget.querySelector('[data-chat-expand]');
        const isOpen = () => !panel.hidden;
        const showUnread = (count) => {
            badge.textContent = count > 9 ? '9+' : String(count);
            badge.hidden = count === 0;
        };
        const store = { toko: 0, name: widget.dataset.chatStoreName, unread: 0 };
        const tabs = widget.querySelector('[data-chat-tabs]');
        const drafts = new Map();
        let current = store;
        let threads = [store];
        let drawnTabs = '';

        const showHeader = () => {
            const isStore = current.toko === 0;
            widget.querySelector('[data-chat-title]').textContent = isStore ? 'Live Chat' : current.name;
            widget.querySelectorAll('[data-chat-store-only]').forEach((item) => { item.hidden = !isStore; });
            widget.querySelectorAll('[data-chat-owner-status]').forEach((item) => {
                item.hidden = isStore || (item.dataset.chatOwnerStatus === 'online') !== Boolean(current.online);
            });
        };
        const showTabs = () => {
            if (!tabs) return;
            const list = withCurrent(threads, current, store);
            const drawing = JSON.stringify([current.toko, list]);
            if (drawing === drawnTabs) return;
            drawnTabs = drawing;
            const hadFocus = tabs.contains(document.activeElement);
            tabs.hidden = list.length < 2;
            tabs.replaceChildren(...list.map((thread) => {
                const tab = document.createElement('button');
                tab.type = 'button';
                tab.className = 'chat-tab';
                tab.setAttribute('aria-pressed', String(thread.toko === current.toko));
                const name = document.createElement('span');
                name.textContent = thread.name;
                tab.append(name);
                if (thread.unread > 0 && thread.toko !== current.toko) {
                    const count = document.createElement('span');
                    count.className = 'chat-tab-count';
                    count.textContent = thread.unread > 9 ? '9+' : String(thread.unread);
                    tab.append(count);
                }
                tab.addEventListener('click', () => select(thread));
                return tab;
            }));
            const active = tabs.querySelector('[aria-pressed="true"]');
            if (hadFocus) active?.focus();
            active?.scrollIntoView({ block: 'nearest', inline: 'nearest' });
        };
        const chat = box ? createChat(box, {
            isOpen,
            toko: () => current.toko,
            onData: (data) => {
                threads = data.threads ?? [{ ...store, unread: Number(data.unread) || 0 }];
                current = threads.find((thread) => thread.toko === current.toko) ?? current;
                showUnread(Number(data.unread) || 0);
                showHeader();
                showTabs();
            },
        }) : null;
        /** Show another chat in the panel. Each chat keeps the text that was typed for it. */
        const select = (thread) => {
            if (chat?.isSending()) return;
            const changed = thread.toko !== current.toko;
            const input = box?.querySelector('textarea');
            if (changed && input) {
                drafts.set(current.toko, input.value);
                input.value = drafts.get(thread.toko) ?? '';
            }
            current = thread;
            showHeader();
            showTabs();
            if (changed) chat?.restart();
        };
        const toggle = () => {
            panel.hidden = !panel.hidden;
            widget.querySelector('[data-chat-launcher]').setAttribute('aria-expanded', String(isOpen()));
            if (!isOpen()) return;
            showUnread(0);
            if (chat) {
                chat.refresh();
                box.querySelector('textarea').focus();
                const list = box.querySelector('[data-chat-list]');
                list.scrollTop = list.scrollHeight;
            } else {
                panel.querySelector('a[href]')?.focus();
            }
        };
        widget.querySelectorAll('[data-chat-toggle]').forEach((button) => button.addEventListener('click', () => {
            if (!isOpen()) select(threadToOpen(threads, current));
            toggle();
        }));
        // "Hubungi Owner" on a store page: the chat with that owner.
        document.addEventListener('click', (event) => {
            const button = event.target.closest('[data-chat-owner]');
            if (!button) return;
            const { chatOwner, chatOwnerName, chatOwnerOnline } = button.dataset;
            select(Number(chatOwner) ? { toko: Number(chatOwner), name: chatOwnerName, online: chatOwnerOnline === '1', unread: 0 } : store);
            if (!isOpen()) toggle();
        });
        // "Tanya Stok" on an account page: open the chat with the question already typed (unless the buyer typed something).
        document.addEventListener('click', (event) => {
            const ask = event.target.closest('[data-chat-ask]');
            if (!ask) return;
            select(store);
            if (!isOpen()) toggle();
            const textarea = box?.querySelector('textarea');
            if (textarea && !textarea.value.trim()) {
                textarea.value = ask.dataset.chatAsk;
                textarea.focus();
                textarea.setSelectionRange(textarea.value.length, textarea.value.length);
            }
        });
        expand?.addEventListener('click', () => {
            const expanded = panel.classList.toggle('is-expanded');
            expand.setAttribute('aria-pressed', String(expanded));
            expand.setAttribute('aria-label', expanded ? 'Perkecil chat' : 'Perbesar chat');
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && isOpen()) toggle();
        });
        if (chat) {
            chat.poll();
            every(() => (isOpen() ? 4000 : 30000), chat.poll);
        }
    }

    // Admin conversation page: always open.
    const adminBox = document.querySelector('[data-chat-admin] [data-chat]');
    if (adminBox) {
        const chat = createChat(adminBox, { isOpen: () => true });
        every(4000, chat.poll);
    }

    // Admin menu badge: conversations waiting for a reply.
    // The admin menu is rendered twice (sidebar and phone menu), so every copy of the badge is updated.
    const counters = [...document.querySelectorAll('[data-chat-unread-endpoint]')];
    if (counters.length) {
        every(30000, async () => {
            try {
                const response = await fetch(counters[0].dataset.chatUnreadEndpoint, { headers: { Accept: 'application/json' }, credentials: 'same-origin', cache: 'no-store' });
                if (!response.ok) return;
                const { count } = await response.json();
                counters.forEach((counter) => {
                    counter.textContent = String(count);
                    counter.hidden = !count;
                });
            } catch {
                // Try again on the next tick.
            }
        });
    }
}
