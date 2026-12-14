import assert from 'node:assert/strict';
import { test } from 'node:test';
import { containedImage, productGallery } from '../../resources/js/product-gallery.js';

test('contain preserves proportions and limits zoom to source resolution and 2x', () => {
    assert.deepEqual(containedImage(400, 400, 500, 1000), { width: 200, height: 400, maxZoom: 2 });
    assert.deepEqual(containedImage(400, 400, 600, 300), { width: 400, height: 200, maxZoom: 1.5 });
    assert.deepEqual(containedImage(400, 400, 200, 200), { width: 400, height: 400, maxZoom: 1 });
});

test('hover follows the cursor only over the contained photo with a fine mouse pointer', (t) => {
    globalThis.window = { matchMedia: () => ({ matches: true }) };
    t.after(() => { delete globalThis.window; });
    const gallery = productGallery(1);
    gallery.$refs = { trigger: {
        querySelectorAll: () => [{ naturalWidth: 500, naturalHeight: 1000 }],
        getBoundingClientRect: () => ({ left: 20, top: 30, width: 400, height: 400 }),
    } };

    gallery.preview({ pointerType: 'mouse', clientX: 90, clientY: 120 });
    assert.equal(gallery.hover, null);
    gallery.preview({ pointerType: 'mouse', clientX: 190, clientY: 120 });
    assert.deepEqual(gallery.hover, { transform: 'scale(2)', transformOrigin: '170px 90px' });
    gallery.preview({ pointerType: 'touch', clientX: 190, clientY: 120 });
    assert.equal(gallery.hover, null);
    window.matchMedia = () => ({ matches: false });
    gallery.preview({ pointerType: 'mouse', clientX: 190, clientY: 120 });
    assert.equal(gallery.hover, null);
});

test('pinch and drag are bounded, and changing photo resets the transform', () => {
    const gallery = productGallery(2);
    gallery.frame = { width: 300, height: 400, viewportWidth: 300, viewportHeight: 400, maxZoom: 2 };
    gallery.$refs = {
        viewer: { getBoundingClientRect: () => ({ left: 0, top: 0, width: 300, height: 400 }) },
        trigger: { querySelectorAll: () => [{ src: '/first', alt: 'First' }, { src: '/second', alt: 'Second' }] },
    };
    gallery.$nextTick = () => {};
    const point = (id, x, y) => ({ button: 0, pointerId: id, pointerType: 'touch', clientX: x, clientY: y });
    gallery.pointerDown(point(1, 100, 200));
    gallery.pointerDown(point(2, 200, 200));
    gallery.pointerMove(point(1, 0, 200));
    assert.equal(gallery.scale, 2);
    gallery.pointerEnd(point(2, 200, 200));
    gallery.pointerMove(point(1, 600, 700));
    assert.equal(gallery.x, 150);
    assert.equal(gallery.y, 200);
    gallery.next(1);
    assert.deepEqual([gallery.selected, gallery.scale, gallery.x, gallery.y, gallery.source], [1, 1, 0, 0, '/second']);
});
