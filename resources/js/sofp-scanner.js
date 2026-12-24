import { BrowserQRCodeReader } from '@zxing/browser';
import QRCode from 'qrcode';

// Keep the library objects outside Alpine's reactive proxy.
window.sofpScanner = function (messages = {}) {
    const t = (key) => messages[key] ?? key;
    let controls = null;
    let generation = 0;
    return {
        running: false,
        starting: false,
        busy: false,
        message: t('Select Start to enable your camera.'),
        async start() {
            if (this.running || this.starting || this.busy) return;
            if (!navigator.mediaDevices?.getUserMedia) {
                this.message = t('Camera unavailable. Use localhost/HTTPS or manual check-in.');
                return;
            }
            const request = ++generation;
            this.starting = true;
            this.message = t('Requesting camera access…');
            try {
                const reader = new BrowserQRCodeReader();
                const current = await reader.decodeFromConstraints(
                    { audio: false, video: { facingMode: { ideal: 'environment' } } },
                    this.$refs.video,
                    async (result, _error, scanControls) => {
                        if (!result || request !== generation || this.busy) return;
                        this.busy = true;
                        scanControls.stop();
                        controls = null;
                        ++generation;
                        this.running = false;
                        this.starting = false;
                        this.message = t('Validating ticket…');
                        try {
                            await this.$wire.redeem(result.getText(), 'camera');
                            this.message = t('Scan submitted. Check the result below; start again for the next attendee.');
                        } catch {
                            this.message = t('Validation failed to complete. Check the result or retry manually.');
                        } finally {
                            this.busy = false;
                        }
                    }
                );
                if (request !== generation) {
                    current.stop();
                    return;
                }
                controls = current;
                this.running = true;
                this.message = t('Point the camera at the ticket QR code.');
            } catch {
                if (request === generation) {
                    this.message = t('Could not open the camera. Check permissions or use manual check-in.');
                }
            } finally {
                if (request === generation) this.starting = false;
            }
        },
        stop() {
            ++generation;
            controls?.stop();
            controls = null;
            const video = this.$refs.video;
            if (video?.srcObject) {
                video.srcObject.getTracks().forEach(track => track.stop());
                video.srcObject = null;
            }
            this.running = false;
            this.starting = false;
            if (!this.busy) this.message = t('Camera stopped.');
        },
        destroy() { this.stop(); }
    };
};

window.sofpRenderQr = async function (canvas, payload) {
    await QRCode.toCanvas(canvas, payload, {
        width: 256, margin: 4, errorCorrectionLevel: 'M',
        color: { dark: '#111111', light: '#ffffff' }
    });
};
