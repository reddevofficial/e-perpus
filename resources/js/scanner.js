import { Html5Qrcode, Html5QrcodeSupportedFormats } from 'html5-qrcode';

const app = document.getElementById('scanner-app');

if (app && app.dataset.paired === '1') {
    initScanner(app);
}

function initScanner(app) {
    const scanUrl = app.dataset.scanUrl;
    const resetSeconds = Number(app.dataset.resetSeconds || 6);
    const duplicateWindowMs = Number(app.dataset.duplicateMs || 10000);
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';

    const els = {
        reader: document.getElementById('qr-reader'),
        placeholder: document.getElementById('camera-placeholder'),
        cameraDot: document.getElementById('camera-dot'),
        cameraState: document.getElementById('camera-state'),
        stateCard: document.getElementById('state-card'),
        stateIcon: document.getElementById('state-icon'),
        stateTitle: document.getElementById('state-title'),
        stateMessage: document.getElementById('state-message'),
        result: document.getElementById('scan-result'),
        resultName: document.getElementById('result-name'),
        resultNumber: document.getElementById('result-number'),
        resultClass: document.getElementById('result-class'),
        resultRequest: document.getElementById('result-request'),
        resetLabel: document.getElementById('reset-label'),
        resetCountdown: document.getElementById('reset-countdown'),
        resetProgress: document.getElementById('reset-progress'),
        start: document.getElementById('start-camera'),
        stop: document.getElementById('stop-camera'),
        manualToggle: document.getElementById('manual-toggle'),
        manualForm: document.getElementById('manual-form'),
        manualInput: document.getElementById('manual-uuid'),
        fullscreen: document.getElementById('fullscreen-button'),
        flash: document.getElementById('scan-flash'),
    };

    const scanner = new Html5Qrcode(els.reader.id, {
        verbose: false,
        formatsToSupport: [Html5QrcodeSupportedFormats.QR_CODE],
    });

    const state = {
        scanning: false,
        busy: false,
        wanted: false,
        lastText: null,
        lastTextAt: 0,
        resetTimer: null,
        ticker: null,
        fatal: false,
    };

    const UUID_PATTERN = /[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}/i;

    const cameraConfig = {
        fps: 10,
        qrbox: (width, height) => {
            const edge = Math.floor(Math.min(width, height) * 0.7);

            return { width: Math.max(160, Math.min(320, edge)), height: Math.max(160, Math.min(320, edge)) };
        },
        disableFlip: false,
    };

    // ---------------------------------------------------------------------
    // UI state
    // ---------------------------------------------------------------------

    const palettes = {
        ready: {
            card: 'border-white/10 bg-white/[0.04]',
            icon: 'bg-emerald-500/15 text-emerald-300',
            flash: 'bg-emerald-400/30',
        },
        loading: {
            card: 'border-sky-400/30 bg-sky-500/[0.06]',
            icon: 'bg-sky-500/15 text-sky-300',
            flash: 'bg-sky-400/20',
        },
        success: {
            card: 'border-emerald-400/40 bg-emerald-500/[0.07]',
            icon: 'bg-emerald-500/20 text-emerald-300',
            flash: 'bg-emerald-400/40',
        },
        warning: {
            card: 'border-amber-400/40 bg-amber-500/[0.07]',
            icon: 'bg-amber-500/20 text-amber-300',
            flash: 'bg-amber-400/40',
        },
        error: {
            card: 'border-rose-400/40 bg-rose-500/[0.07]',
            icon: 'bg-rose-500/20 text-rose-300',
            flash: 'bg-rose-500/40',
        },
    };

    function setState(kind, title, message) {
        const palette = palettes[kind] ?? palettes.ready;

        els.stateCard.className = `rounded-3xl border p-5 transition-colors sm:p-6 ${palette.card}`;
        els.stateIcon.className = `grid size-14 shrink-0 place-items-center rounded-2xl transition-colors ${palette.icon}`;
        els.stateTitle.textContent = title;
        els.stateMessage.textContent = message;
        els.scanResultVisible = kind === 'success' || kind === 'warning';
        els.result.classList.toggle('hidden', !els.scanResultVisible);

        if (kind !== 'success' && kind !== 'warning') {
            clearResult();
        }

        flash(palette.flash);
    }

    function flash(colorClass) {
        if (!els.flash) return;

        els.flash.className = `pointer-events-none absolute inset-0 z-30 opacity-0 transition-opacity duration-200 ${colorClass}`;
        els.flash.style.opacity = '0.7';

        window.setTimeout(() => {
            els.flash.style.opacity = '0';
        }, 180);
    }

    function showResult(request) {
        if (!request) return;

        els.resultName.textContent = request.student?.name ?? '—';
        els.resultNumber.textContent = request.student?.number ?? '—';
        els.resultClass.textContent = request.student?.class ?? '—';
        els.resultRequest.textContent = request.number ?? '—';
        els.result.classList.remove('hidden');
    }

    function clearResult() {
        els.resultName.textContent = '—';
        els.resultNumber.textContent = '—';
        els.resultClass.textContent = '—';
        els.resultRequest.textContent = '—';
        els.result.classList.add('hidden');
    }

    function setCameraBadge(label, tone = 'slate') {
        const colors = {
            slate: 'bg-slate-500',
            green: 'bg-emerald-400 shadow-[0_0_8px] shadow-emerald-400',
            amber: 'bg-amber-400',
            red: 'bg-rose-400',
            sky: 'bg-sky-400',
        };

        els.cameraDot.className = `size-2 rounded-full ${colors[tone] ?? colors.slate}`;
        els.cameraState.textContent = label;
    }

    function setButtons() {
        els.start.disabled = state.scanning || state.busy;
        els.stop.disabled = !state.scanning || state.busy;
    }

    // ---------------------------------------------------------------------
    // Camera lifecycle
    // ---------------------------------------------------------------------

    async function startCamera() {
        if (state.scanning || state.busy) return;

        clearTimers();
        state.wanted = true;
        state.fatal = false;
        setCameraBadge('Starting camera…', 'amber');

        try {
            await scanner.start(
                { facingMode: 'environment' },
                cameraConfig,
                onDecoded,
                () => {},
            );
        } catch (primaryError) {
            try {
                const cameras = await Html5Qrcode.getCameras();

                if (!cameras.length) throw primaryError;

                const rear = cameras.find((camera) => /back|rear|environment/i.test(camera.label)) ?? cameras[cameras.length - 1];

                await scanner.start(rear.id, cameraConfig, onDecoded, () => {});
            } catch (fallbackError) {
                handleCameraError(primaryError.name === 'NotAllowedError' ? primaryError : fallbackError);

                return;
            }
        }

        state.scanning = true;
        els.placeholder?.classList.add('hidden');
        setCameraBadge('Scanning for QR code', 'green');
        setButtons();
        setState('ready', 'Ready to scan', 'Ask the student to hold their ID card QR code inside the frame.');
    }

    async function stopCamera(showReady = true) {
        state.wanted = false;
        clearTimers();

        if (state.scanning) {
            try {
                await scanner.stop();
                scanner.clear();
            } catch (error) {
                console.warn('Camera stop failed', error);
            }
        }

        state.scanning = false;
        els.placeholder?.classList.remove('hidden');
        setCameraBadge('Camera off', 'slate');
        setButtons();

        if (showReady) {
            setState('ready', 'Scanner paused', 'Tap "Start camera" when the next student arrives.');
        }
    }

    function handleCameraError(error) {
        state.scanning = false;
        state.wanted = false;
        setButtons();
        setCameraBadge('Camera unavailable', 'red');
        els.placeholder?.classList.remove('hidden');

        const name = error?.name ?? '';
        const message = String(error?.message ?? error ?? '');

        if (!window.isSecureContext) {
            setState('error', 'HTTPS is required', 'Tablet cameras only work over HTTPS. Open this page using the secure library address.');
        } else if (name === 'NotAllowedError' || /permission|denied/i.test(message)) {
            setState('error', 'Camera permission denied', 'Allow camera access for this site in the tablet browser settings, then tap "Start camera".');
        } else if (name === 'NotFoundError' || name === 'DevicesNotFoundError') {
            setState('error', 'No camera found', 'Connect the tablet camera or use a device with a rear camera.');
        } else if (name === 'NotReadableError') {
            setState('error', 'Camera is busy', 'Close other apps using the camera, then tap "Start camera".');
        } else {
            setState('error', 'Camera could not start', 'Check camera permission and try again, or ask library staff for help.');
        }
    }

    // ---------------------------------------------------------------------
    // Scan handling
    // ---------------------------------------------------------------------

    function onDecoded(decodedText) {
        if (state.busy) return;

        const match = String(decodedText).match(UUID_PATTERN);

        if (!match) {
            noteInvalidQr();

            return;
        }

        const uuid = match[0].toLowerCase();
        const now = Date.now();

        if (state.lastText === uuid && now - state.lastTextAt < duplicateWindowMs) {
            return;
        }

        state.lastText = uuid;
        state.lastTextAt = now;

        submitScan(uuid);
    }

    function noteInvalidQr() {
        setState('warning', 'Not a student card', 'The QR code does not contain a valid student UUID. Please use the school ID card.');
        setCameraBadge('Waiting for a valid card', 'amber');
        playTone(220, 0.12);
    }

    async function submitScan(uuid) {
        if (state.busy) return;

        state.busy = true;
        setButtons();
        await pauseForRequest();

        setState('loading', 'Verifying student…', 'Checking the card against the school attendance database.');

        try {
            const response = await fetch(scanUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
                body: JSON.stringify({ uuid }),
            });

            const data = await response.json().catch(() => ({}));

            if (response.status === 419) {
                state.fatal = true;
                setState('error', 'Tablet not paired', 'This scanner session expired. Reload the page and pair the tablet again.');

                return;
            }

            if (response.status === 429) {
                setState('warning', 'Too many scans', 'Please wait a moment before scanning the next card.');

                return;
            }

            if (response.ok && data.status === 'success') {
                handleSuccess(data);
            } else {
                handleFailure(data, response.status);
            }
        } catch (error) {
            console.error(error);
            setState('error', 'Connection problem', 'The scan could not reach the library server. Check the Wi-Fi connection and try again.');
            playTone(220, 0.18);
        } finally {
            state.busy = false;
            setButtons();

            if (!state.fatal) {
                scheduleReset();
            }
        }
    }

    function handleSuccess(data) {
        showResult(data.request);
        setState('success', 'Request created', 'Please proceed to the library desk. Staff will prepare the books.');
        setCameraBadge('Card accepted', 'green');
        playSuccessTone();
        vibrate([30, 40, 30]);
    }

    function handleFailure(data, statusCode) {
        showResult(data.request ?? null);

        switch (data.status) {
            case 'duplicate':
                setState('warning', 'Request already pending', data.message ?? 'This student already has a pending request at the desk.');
                setCameraBadge('Duplicate scan', 'amber');
                playTone(330, 0.12);
                break;
            case 'invalid':
                setState('error', 'Card not recognized', data.message ?? 'Student card not recognized. Please see the library staff.');
                setCameraBadge('Invalid card', 'red');
                playTone(220, 0.18);
                break;
            case 'inactive':
                setState('error', 'Student not active', data.message ?? 'This student cannot borrow books.');
                setCameraBadge('Inactive student', 'red');
                playTone(220, 0.18);
                break;
            case 'blocked':
                setState('warning', 'Borrowing blocked', data.message ?? 'Library rules prevent this borrowing.');
                setCameraBadge('Borrowing blocked', 'amber');
                playTone(330, 0.14);
                break;
            case 'unavailable':
                setState('error', 'Verification unavailable', data.message ?? 'The attendance database is offline. Please ask staff for help.');
                setCameraBadge('Database offline', 'red');
                playTone(220, 0.2);
                break;
            default:
                setState('error', 'Scan failed', data.message ?? `The scan could not be processed (${statusCode}).`);
                setCameraBadge('Scan failed', 'red');
                playTone(220, 0.2);
        }

        vibrate([120]);
    }

    async function pauseForRequest() {
        if (!state.scanning) return;

        try {
            await scanner.stop();
            scanner.clear();
        } catch (error) {
            console.warn('Could not pause camera', error);
        }

        state.scanning = false;
        setCameraBadge('Checking card…', 'sky');
    }

    // ---------------------------------------------------------------------
    // Auto reset
    // ---------------------------------------------------------------------

    function scheduleReset() {
        clearTimers();

        let remaining = resetSeconds;
        els.resetLabel.textContent = 'Scanner resets automatically';
        els.resetCountdown.textContent = `${remaining}s`;
        els.resetProgress.style.width = '0%';

        window.requestAnimationFrame(() => {
            els.resetProgress.style.width = '100%';
        });

        state.ticker = window.setInterval(() => {
            remaining -= 1;
            els.resetCountdown.textContent = remaining > 0 ? `${remaining}s` : '';

            if (remaining <= 0) {
                window.clearInterval(state.ticker);
                state.ticker = null;
            }
        }, 1000);

        state.resetTimer = window.setTimeout(() => {
            els.resetProgress.style.width = '0%';
            els.resetCountdown.textContent = '';
            clearResult();
            setState('ready', 'Ready to scan', 'Ask the next student to hold their ID card QR code inside the frame.');

            if (state.wanted && !state.fatal) {
                startCamera();
            }
        }, resetSeconds * 1000);
    }

    function clearTimers() {
        if (state.resetTimer) window.clearTimeout(state.resetTimer);
        if (state.ticker) window.clearInterval(state.ticker);

        state.resetTimer = null;
        state.ticker = null;
        els.resetProgress.style.width = '0%';
        els.resetCountdown.textContent = '';
    }

    // ---------------------------------------------------------------------
    // Feedback
    // ---------------------------------------------------------------------

    let audioContext = null;

    function playTone(frequency, duration) {
        try {
            audioContext ??= new (window.AudioContext || window.webkitAudioContext)();
            const oscillator = audioContext.createOscillator();
            const gain = audioContext.createGain();

            oscillator.type = 'sine';
            oscillator.frequency.value = frequency;
            gain.gain.setValueAtTime(0.0001, audioContext.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.15, audioContext.currentTime + 0.01);
            gain.gain.exponentialRampToValueAtTime(0.0001, audioContext.currentTime + duration);

            oscillator.connect(gain);
            gain.connect(audioContext.destination);
            oscillator.start();
            oscillator.stop(audioContext.currentTime + duration);
        } catch (error) {
            // Sound is a progressive enhancement; ignore failures.
        }
    }

    function playSuccessTone() {
        playTone(660, 0.1);
        window.setTimeout(() => playTone(880, 0.14), 110);
    }

    function vibrate(pattern) {
        if (navigator.vibrate) navigator.vibrate(pattern);
    }

    // ---------------------------------------------------------------------
    // Controls
    // ---------------------------------------------------------------------

    els.start?.addEventListener('click', () => startCamera());
    els.stop?.addEventListener('click', () => stopCamera());

    els.manualToggle?.addEventListener('click', () => {
        els.manualForm.classList.toggle('hidden');

        if (!els.manualForm.classList.contains('hidden')) {
            els.manualInput.focus();
        }
    });

    els.manualForm?.addEventListener('submit', (event) => {
        event.preventDefault();

        const match = els.manualInput.value.match(UUID_PATTERN);

        if (!match) {
            setState('warning', 'Invalid UUID', 'Paste the full student UUID printed on the card, for example 9f1b7a10-1111-4a1b-8c1a-000000000101.');

            return;
        }

        els.manualInput.value = '';
        submitScan(match[0].toLowerCase());
    });

    els.fullscreen?.addEventListener('click', async () => {
        try {
            if (document.fullscreenElement) {
                await document.exitFullscreen();
            } else {
                await document.documentElement.requestFullscreen();
            }
        } catch (error) {
            console.warn('Fullscreen unavailable', error);
        }
    });

    document.addEventListener('visibilitychange', () => {
        if (document.hidden && state.scanning) {
            pauseForRequest();
            setCameraBadge('Paused', 'slate');
        } else if (!document.hidden && state.wanted && !state.scanning && !state.busy && !state.fatal) {
            startCamera();
        }
    });

    window.addEventListener('beforeunload', () => {
        if (state.scanning) scanner.stop().catch(() => {});
    });

    setButtons();
    startCamera();
}
