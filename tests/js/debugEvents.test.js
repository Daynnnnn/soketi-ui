import assert from 'node:assert/strict';
import test from 'node:test';
import { prependEvents } from '../../resources/js/utils/debugEvents.js';

test('batches are newest first without reversing existing events or mutating the batch', () => {
    const batch = Object.freeze([3, 4]);
    assert.deepEqual(prependEvents([2, 1], batch), [4, 3, 2, 1]);
});

test('only the latest 50 events survive single deliveries and oversized batches', () => {
    const events = Array.from({ length: 53 }, (_, index) => index + 1);
    const latest = events.slice(3).reverse();
    assert.deepEqual(events.reduce((previous, event) => prependEvents(previous, [event]), []), latest);
    assert.deepEqual(prependEvents([0], events), latest);
});
