import './bootstrap';

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();


const initializeSignaturePads = () => {
    document.querySelectorAll('canvas[data-input-target]').forEach((canvas) => {
        if (canvas.dataset.signatureReady === 'true') {
            return;
        }

        canvas.dataset.signatureReady = 'true';

        const context = canvas.getContext('2d');
        const hiddenInput = document.getElementById(canvas.dataset.inputTarget);
        const state = { drawing: false, lastPoint: null, context };

        const resetCanvas = (preserve = false) => {
            context.setTransform(1, 0, 0, 1, 0, 0);
            context.clearRect(0, 0, canvas.width, canvas.height);
            context.fillStyle = '#ffffff';
            context.fillRect(0, 0, canvas.width, canvas.height);
            context.strokeStyle = '#111827';
            context.lineWidth = 2.5;
            context.lineCap = 'round';
            context.lineJoin = 'round';
            if (!preserve) {
                canvas.dataset.hasSignature = 'false';
                if (hiddenInput) {
                    hiddenInput.value = '';
                }
            }
        };

        const syncData = () => {
            if (!hiddenInput) {
                return;
            }

            hiddenInput.value = canvas.dataset.hasSignature === 'true'
                ? canvas.toDataURL('image/png')
                : '';
        };

        const getPoint = (event) => {
            const rect = canvas.getBoundingClientRect();
            const source = event.touches?.[0] || event.changedTouches?.[0] || event;
            const scaleX = rect.width ? canvas.width / rect.width : 1;
            const scaleY = rect.height ? canvas.height / rect.height : 1;

            return {
                x: (source.clientX - rect.left) * scaleX,
                y: (source.clientY - rect.top) * scaleY,
            };
        };

        const start = (event) => {
            const point = getPoint(event);
            state.drawing = true;
            state.lastPoint = point;
            context.beginPath();
            context.arc(point.x, point.y, 1.2, 0, Math.PI * 2);
            context.fillStyle = '#111827';
            context.fill();
            context.beginPath();
            context.moveTo(point.x, point.y);
            canvas.dataset.hasSignature = 'true';
            syncData();
            if (event.cancelable) {
                event.preventDefault();
            }
        };

        const move = (event) => {
            if (!state.drawing || !state.lastPoint) {
                return;
            }

            const point = getPoint(event);
            context.beginPath();
            context.moveTo(state.lastPoint.x, state.lastPoint.y);
            context.lineTo(point.x, point.y);
            context.stroke();
            state.lastPoint = point;
            canvas.dataset.hasSignature = 'true';
            syncData();
            if (event.cancelable) {
                event.preventDefault();
            }
        };

        const end = (event) => {
            state.drawing = false;
            state.lastPoint = null;
            syncData();
            if (event && event.cancelable) {
                event.preventDefault();
            }
        };

        resetCanvas();

        if (hiddenInput?.value) {
            const image = new Image();
            image.onload = () => {
                resetCanvas(true);
                context.drawImage(image, 0, 0, canvas.width, canvas.height);
                canvas.dataset.hasSignature = 'true';
            };
            image.src = hiddenInput.value;
        }

        canvas.addEventListener('pointerdown', start);
        canvas.addEventListener('pointermove', move);
        window.addEventListener('pointerup', end);
        canvas.addEventListener('pointerleave', end);
        canvas.addEventListener('pointercancel', end);

        canvas.addEventListener('touchstart', start, { passive: false });
        canvas.addEventListener('touchmove', move, { passive: false });
        window.addEventListener('touchend', end, { passive: false });
        canvas.addEventListener('touchcancel', end, { passive: false });

        const clearButton = document.querySelector(`[data-clear-signature="${canvas.id}"]`);
        clearButton?.addEventListener('click', () => resetCanvas());
    });
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializeSignaturePads);
} else {
    initializeSignaturePads();
}

