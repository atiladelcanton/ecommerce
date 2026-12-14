const clamp = (value, min, max) => Math.max(min, Math.min(max, value));

export function containedImage(width, height, naturalWidth, naturalHeight) {
    const ratio = Math.min(width / naturalWidth, height / naturalHeight);
    return { width: naturalWidth * ratio, height: naturalHeight * ratio, maxZoom: clamp(1 / ratio, 1, 2) };
}

export function productGallery(count) {
    const pointers = new Map();
    let observer, opener, moved = false;

    return {
        selected: 0, hover: null, source: null, caption: '', failed: false,
        scale: 1, x: 0, y: 0, frame: null,

        init() {
            if (!count) return;
            this.$nextTick(() => {
                if (!this.$refs.viewer?.isConnected) return;
                observer = new ResizeObserver(() => this.measure());
                observer.observe(this.$refs.viewer);
            });
        },

        destroy() { observer?.disconnect(); },

        select(index) {
            this.selected = index;
            this.hover = null;
        },

        preview(event) {
            if (event.pointerType !== 'mouse' || !window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
                this.hover = null;
                return;
            }
            const image = this.$refs.trigger.querySelectorAll('[data-gallery-photo]')[this.selected];
            if (!image?.naturalWidth) return;
            const rect = this.$refs.trigger.getBoundingClientRect();
            const photo = containedImage(rect.width, rect.height, image.naturalWidth, image.naturalHeight);
            const x = event.clientX - rect.left, y = event.clientY - rect.top;
            const left = (rect.width - photo.width) / 2, top = (rect.height - photo.height) / 2;

            this.hover = photo.maxZoom > 1 && x >= left && x <= left + photo.width && y >= top && y <= top + photo.height
                ? { transform: `scale(${photo.maxZoom})`, transformOrigin: `${x}px ${y}px` }
                : null;
        },

        open(event) {
            if (this.$refs.dialog.open) return;
            opener = event.currentTarget;
            this.hover = null;
            this.loadPhoto();
            this.$refs.dialog.showModal();
        },

        closed() {
            pointers.clear();
            moved = false;
            this.source = null;
            opener?.focus({ preventScroll: true });
            opener = null;
        },

        next(step) {
            if (count < 2) return;
            this.select((this.selected + step + count) % count);
            this.loadPhoto();
        },

        loadPhoto() {
            const photo = this.$refs.trigger.querySelectorAll('[data-gallery-photo]')[this.selected];
            this.frame = null;
            this.source = photo.currentSrc || photo.src;
            this.caption = photo.alt;
            this.failed = false;
            this.scale = 1;
            this.x = this.y = 0;
            pointers.clear();
            this.$nextTick(() => this.measure());
        },

        measure() {
            if (!this.$refs.dialog.open || this.failed) return;
            const image = this.$refs.expanded;
            const { clientWidth: width, clientHeight: height } = this.$refs.viewer;
            if (!image.complete || !image.naturalWidth || !width || !height) return;
            this.frame = { ...containedImage(width, height, image.naturalWidth, image.naturalHeight), viewportWidth: width, viewportHeight: height };
            this.zoom(this.scale);
        },

        get maxZoom() { return this.frame?.maxZoom ?? 1; },

        get imageStyle() {
            if (!this.frame) return {};
            return { width: `${this.frame.width}px`, height: `${this.frame.height}px`, transform: `translate(${this.x}px, ${this.y}px) scale(${this.scale})` };
        },

        zoom(value, atX = 0, atY = 0, deltaX = 0, deltaY = 0) {
            if (!this.frame) return;
            const scale = clamp(value, 1, this.maxZoom);
            const ratio = scale / this.scale;
            const maxX = Math.max(0, (this.frame.width * scale - this.frame.viewportWidth) / 2);
            const maxY = Math.max(0, (this.frame.height * scale - this.frame.viewportHeight) / 2);
            this.x = clamp((this.x - atX) * ratio + atX + deltaX, -maxX, maxX);
            this.y = clamp((this.y - atY) * ratio + atY + deltaY, -maxY, maxY);
            this.scale = scale;
        },

        pointerDown(event) {
            if (event.button !== 0 || pointers.size >= 2) return;
            if (!pointers.size) moved = false;
            pointers.set(event.pointerId, { x: event.clientX, y: event.clientY });
            // Touch and pen already have implicit pointer capture.
            if (event.pointerType === 'mouse') event.target.setPointerCapture(event.pointerId);
            if (pointers.size === 2) moved = true;
        },

        pointerMove(event) {
            const previous = pointers.get(event.pointerId);
            if (!previous || !this.frame) return;
            const point = { x: event.clientX, y: event.clientY };
            const deltaX = point.x - previous.x, deltaY = point.y - previous.y;
            if (deltaX || deltaY) moved = true;
            if (pointers.size === 2) {
                const other = [...pointers.entries()].find(([id]) => id !== event.pointerId)[1];
                const distance = Math.hypot(previous.x - other.x, previous.y - other.y);
                const rect = this.$refs.viewer.getBoundingClientRect();
                if (distance > 0) {
                    this.zoom(this.scale * Math.hypot(point.x - other.x, point.y - other.y) / distance,
                        (previous.x + other.x) / 2 - rect.left - rect.width / 2,
                        (previous.y + other.y) / 2 - rect.top - rect.height / 2, deltaX / 2, deltaY / 2);
                }
            } else if (this.scale > 1) {
                this.zoom(this.scale, 0, 0, deltaX, deltaY);
            }
            pointers.set(event.pointerId, point);
        },

        pointerEnd(event) { pointers.delete(event.pointerId); },

        tapControl(event) {
            const button = event.target.closest('button');
            const touch = event.changedTouches[0];
            if (!button || !touch || event.touches.length || event.changedTouches.length !== 1) return;
            const rect = button.getBoundingClientRect();
            if (touch.clientX < rect.left || touch.clientX > rect.right || touch.clientY < rect.top || touch.clientY > rect.bottom) return;
            // Browsers can suppress the synthesized click on the first tap after a gesture.
            event.preventDefault();
            button.click();
        },

        outside() {
            if (!moved) this.$refs.dialog.close();
            moved = false;
        },

        key(event) {
            const offsets = { ArrowLeft: [-1, 0], ArrowRight: [1, 0], ArrowUp: [0, -1], ArrowDown: [0, 1] };
            const offset = offsets[event.key];
            if (!offset || event.altKey || event.ctrlKey || event.metaKey) return;
            if (event.shiftKey && this.scale > 1) {
                event.preventDefault();
                this.zoom(this.scale, 0, 0, -offset[0] * 48, -offset[1] * 48);
            } else if (!event.shiftKey && count > 1 && offset[0]) {
                event.preventDefault();
                this.next(offset[0]);
            }
        },
    };
}
