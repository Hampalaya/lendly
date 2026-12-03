// Coordinates are in source-image pixels. The same canvas supplies both the
// circular preview and the square file displayed by avatars elsewhere.
export default function profilePhoto() {
    let source = null;
    const pointers = new Map();

    function gesture() {
        const [first, second] = pointers.values();
        if (!second) return { x: first.x, y: first.y, distance: 0 };
        return {
            x: (first.x + second.x) / 2,
            y: (first.y + second.y) / 2,
            distance: Math.hypot(first.x - second.x, first.y - second.y),
        };
    }

    return {
        pending: '',
        zoom: 1,
        centerX: 0,
        centerY: 0,
        ready: false,
        saving: false,
        error: '',

        discardSelection() {
            if (this.pending) URL.revokeObjectURL(this.pending);
            this.pending = '';
        },
        destroy() {
            this.discardSelection();
        },
        selectFile(input) {
            const file = input.files[0];
            input.value = '';
            if (!file) return;
            this.error = '';
            if (!file.type.startsWith('image/') || file.size > 2 * 1024 * 1024) {
                this.error = 'Choose an image up to 2 MB.';
                return;
            }
            this.discardSelection();
            this.pending = URL.createObjectURL(file);
            this.openEditor();
        },
        async openEditor() {
            const url = this.pending || this.$refs.photoButton.dataset.savedSrc;
            if (!url) {
                this.$refs.file.click();
                return;
            }
            this.error = '';
            this.ready = false;
            this.zoom = 1;
            const image = new Image();
            source = image;
            image.src = url;
            this.$refs.canvas.getContext('2d').clearRect(0, 0, this.$refs.canvas.width, this.$refs.canvas.height);
            this.$refs.editor.showModal();
            try {
                await image.decode();
                if (source !== image) return;
                this.ready = true;
                this.resetCrop();
            } catch {
                if (source === image) this.error = 'This image could not be opened. Choose another photo.';
            }
        },
        get cropSize() {
            return source ? Math.min(source.naturalWidth, source.naturalHeight) / this.zoom : 0;
        },
        resetCrop() {
            this.zoom = 1;
            this.centerX = source.naturalWidth / 2;
            this.centerY = source.naturalHeight / 2;
            this.draw();
        },
        setZoom(value, from, to = from) {
            if (!this.ready || this.saving) return;
            const oldSize = this.cropSize;
            this.zoom = Math.min(3, Math.max(1, value));
            if (from) {
                // Keep the same image point under the cursor or pinch midpoint.
                const box = this.$refs.canvas.getBoundingClientRect();
                const x = box.left + box.width / 2;
                const y = box.top + box.height / 2;
                this.centerX += ((from.x - x) * oldSize - (to.x - x) * this.cropSize) / box.width;
                this.centerY += ((from.y - y) * oldSize - (to.y - y) * this.cropSize) / box.height;
            }
            this.draw();
        },
        wheelZoom(event) {
            const unit = event.deltaMode === 1 ? 16 : event.deltaMode === 2 ? this.$refs.canvas.clientHeight : 1;
            this.setZoom(this.zoom * Math.exp(-event.deltaY * unit * 0.002), { x: event.clientX, y: event.clientY });
        },
        draw() {
            if (!this.ready) return;
            const size = this.cropSize;
            const half = size / 2;
            this.centerX = Math.max(half, Math.min(source.naturalWidth - half, this.centerX));
            this.centerY = Math.max(half, Math.min(source.naturalHeight - half, this.centerY));
            const canvas = this.$refs.canvas;
            const context = canvas.getContext('2d');
            context.clearRect(0, 0, canvas.width, canvas.height);
            context.drawImage(source, this.centerX - half, this.centerY - half, size, size, 0, 0, canvas.width, canvas.height);
        },
        startDrag(event) {
            if (!this.ready || this.saving || event.button !== 0 || pointers.size >= 2) return;
            event.currentTarget.setPointerCapture(event.pointerId);
            pointers.set(event.pointerId, { x: event.clientX, y: event.clientY });
        },
        moveDrag(event) {
            if (!pointers.has(event.pointerId) || this.saving) return;
            const before = gesture();
            pointers.set(event.pointerId, { x: event.clientX, y: event.clientY });
            const after = gesture();
            const scale = before.distance > 0 ? after.distance / before.distance : 1;
            this.setZoom(this.zoom * scale, before, after);
        },
        endDrag(event) {
            pointers.delete(event.pointerId);
        },
        moveWithKeys(event) {
            const offsets = { ArrowLeft: [1, 0], ArrowRight: [-1, 0], ArrowUp: [0, 1], ArrowDown: [0, -1] };
            const offset = offsets[event.key];
            if (!offset || !this.ready || this.saving) return;
            event.preventDefault();
            this.centerX += offset[0] * this.cropSize / 32;
            this.centerY += offset[1] * this.cropSize / 32;
            this.draw();
        },
        closeEditor() {
            source = null;
            pointers.clear();
            this.ready = false;
            this.error = '';
            this.discardSelection();
        },
        async save() {
            if (!this.ready || this.saving) return;
            this.saving = true;
            this.error = '';
            try {
                const blob = await new Promise(resolve => this.$refs.canvas.toBlob(resolve, 'image/png'));
                if (!blob) throw new Error();
                const file = new File([blob], 'profile.png', { type: 'image/png' });
                await new Promise((resolve, reject) => this.$wire.upload('avatar', file, resolve, reject, undefined, reject));
                if (!await this.$wire.updateAvatar()) throw new Error();
                this.$refs.editor.close();
            } catch {
                this.error = 'Your photo could not be saved. Try again.';
            } finally {
                this.saving = false;
            }
        },
    };
}
