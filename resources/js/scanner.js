import { Html5Qrcode } from 'html5-qrcode';

const root = document.querySelector('[data-scanner]');
const status = root.querySelector('[data-status]');
const start = root.querySelector('[data-start]');
const stop = root.querySelector('[data-stop]');
const form = root.querySelector('[data-manual]');
const reader = new Html5Qrcode('qr-reader');

start.addEventListener('click', async () => {
    start.disabled = true;
    status.textContent = 'meminta izin...';
    let done = false;
    try {
        await reader.start({ facingMode: 'environment' }, { fps: 10, qrbox: 220 }, async (text) => {
            if (done) return;
            done = true;
            await reader.stop();
            form.elements.code.value = text.trim();
            form.submit();
        });
        status.textContent = 'aktif';
        stop.disabled = false;
    } catch (error) {
        status.textContent = 'tidak tersedia. Izinkan kamera atau pakai input manual.';
        start.disabled = false;
    }
});

stop.addEventListener('click', async () => {
    await reader.stop();
    status.textContent = 'mati';
    stop.disabled = true;
    start.disabled = false;
});
