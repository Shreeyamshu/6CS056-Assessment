const form = document.getElementById('photo-form');

if (form) {
    const input = form.querySelector('#avatar');
    const start = form.querySelector('[data-camera]');
    const cancel = form.querySelector('[data-cancel]');
    const capture = form.querySelector('[data-capture]');
    const video = form.querySelector('video');
    const preview = form.querySelector('[data-preview]');
    const status = form.querySelector('[role=status]');
    const save = form.querySelector('[type=submit]');
    let previewUrl;
    let requestId = 0;

    function stopCamera() {
        requestId++;
        video.srcObject?.getTracks().forEach(track => track.stop());
        video.srcObject = null;
        video.hidden = capture.hidden = cancel.hidden = true;
        start.disabled = input.disabled = false;
        save.disabled = !input.files.length;
        preview.hidden = !previewUrl;
    }

    function showPhoto() {
        URL.revokeObjectURL(previewUrl);
        const file = input.files[0];
        previewUrl = null;
        preview.hidden = true;
        save.disabled = true;
        status.textContent = '';
        if (!file) return;
        if (file.size > 2 * 1024 * 1024 || !['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) {
            status.textContent = 'Choose a JPEG, PNG or WebP photo up to 2 MB.';
            input.value = '';
            return;
        }
        previewUrl = URL.createObjectURL(file);
        preview.src = previewUrl;
        preview.hidden = false;
        save.disabled = false;
        status.textContent = 'Preview ready. Select Save photo to update your profile.';
    }

    input.addEventListener('change', showPhoto);
    start.hidden = !navigator.mediaDevices?.getUserMedia || !window.DataTransfer;
    save.disabled = !input.files.length;
    start.addEventListener('click', async () => {
        const id = ++requestId;
        start.disabled = input.disabled = save.disabled = true;
        preview.hidden = true;
        cancel.hidden = false;
        cancel.focus();
        status.textContent = 'Waiting for camera access…';
        try {
            const stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'user' }, audio: false });
            if (id !== requestId) {
                stream.getTracks().forEach(track => track.stop());
                return;
            }
            video.srcObject = stream;
            video.hidden = false;
            await video.play();
            if (id !== requestId) return;
            capture.hidden = false;
            capture.focus();
            status.textContent = 'Position your face in the frame.';
        } catch {
            if (id !== requestId) return;
            stopCamera();
            status.textContent = 'Camera unavailable. Allow camera access or choose a photo from your device.';
            input.focus();
        }
    });

    cancel.addEventListener('click', () => {
        stopCamera();
        status.textContent = 'Camera closed.';
        start.focus();
    });

    capture.addEventListener('click', () => {
        const canvas = document.createElement('canvas');
        const side = Math.min(video.videoWidth, video.videoHeight);
        canvas.width = canvas.height = Math.min(side, 800);
        canvas.getContext('2d').drawImage(video, (video.videoWidth - side) / 2,
            (video.videoHeight - side) / 2, side, side, 0, 0, canvas.width, canvas.height);
        stopCamera();
        const id = requestId;
        canvas.toBlob(blob => {
            if (id !== requestId) return;
            if (!blob) {
                status.textContent = 'Unable to capture a photo. Try again or upload one.';
                return;
            }
            const transfer = new DataTransfer();
            transfer.items.add(new File([blob], 'camera.jpg', { type: 'image/jpeg' }));
            input.files = transfer.files;
            showPhoto();
            save.focus();
        }, 'image/jpeg', 0.9);
    });

    function closeOnLeave() {
        if (!cancel.hidden) {
            stopCamera();
            status.textContent = 'Camera closed.';
        }
    }

    window.addEventListener('pagehide', closeOnLeave);
    window.addEventListener('session-ended', closeOnLeave);
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) closeOnLeave();
    });
}
