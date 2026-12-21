import assert from 'node:assert/strict';
import test from 'node:test';
import { lastMessageId, onlyNew, threadToOpen, withCurrent } from '../../resources/js/chat.js';

test('lastMessageId keeps the highest id seen', () => {
    assert.equal(lastMessageId([], 7), 7);
    assert.equal(lastMessageId([{ id: 3 }, { id: 12 }, { id: 9 }], 5), 12);
    assert.equal(lastMessageId([{ id: 2 }], 10), 10);
});

test('onlyNew drops messages already on screen', () => {
    assert.deepEqual(onlyNew([{ id: 1 }, { id: 2 }, { id: 3 }], new Set([1, 3])), [{ id: 2 }]);
});

const store = { toko: 0, name: 'Zutomarket', unread: 0 };
const owner = { toko: 7, name: 'Baim Store', unread: 2 };

test('withCurrent adds the chat on screen until the server knows it', () => {
    assert.deepEqual(withCurrent(undefined, store, store), [store]);
    assert.deepEqual(withCurrent([store], owner, store), [store, { ...owner, unread: 0 }]);
    assert.deepEqual(withCurrent([store, owner], owner, store), [store, owner]);
});

test('threadToOpen goes to the chat with a new reply', () => {
    assert.equal(threadToOpen([store, owner], store), owner);
    assert.equal(threadToOpen([{ ...store, unread: 1 }, owner], store), store);
    assert.equal(threadToOpen([store, { ...owner, unread: 0 }], store), store);
});
