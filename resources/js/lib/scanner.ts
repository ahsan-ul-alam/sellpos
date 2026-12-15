import { onBeforeUnmount, onMounted } from 'vue';

/** Longest pause between two scanner keystrokes, in ms. People type far slower. */
const MAX_GAP = 40;
/** Shortest code we treat as a scan. */
const MIN_LENGTH = 4;

/**
 * Listen for a USB/Bluetooth barcode scanner anywhere on the page.
 *
 * Scanners act like a keyboard that types the code very fast and then presses
 * Enter. A fast burst ending in Enter is taken as a scan wherever the cursor
 * is: the typed characters are taken back out of the focused box and the code
 * is handed to `onScan` instead.
 */
export function useBarcodeScanner(onScan: (code: string) => void) {
    let buffer = '';
    let first = 0;
    let last = 0;
    let target: HTMLInputElement | HTMLTextAreaElement | null = null;
    let snapshot: string | null = null;

    function reset() {
        buffer = '';
        target = null;
        snapshot = null;
    }

    function onKeyDown(event: KeyboardEvent) {
        if (event.ctrlKey || event.altKey || event.metaKey) {
            return;
        }

        const now = performance.now();

        if (event.key === 'Enter') {
            const gaps = buffer.length - 1;
            const isScan =
                buffer.length >= MIN_LENGTH &&
                now - last <= MAX_GAP * 3 &&
                (last - first) / Math.max(gaps, 1) <= MAX_GAP;

            if (isScan) {
                event.preventDefault();
                event.stopPropagation();

                // Undo the characters the scanner typed into the focused box.
                if (target && snapshot !== null && target.value !== snapshot) {
                    target.value = snapshot;
                    target.dispatchEvent(new Event('input', { bubbles: true }));
                }

                onScan(buffer.trim());
            }

            reset();

            return;
        }

        if (event.key.length !== 1) {
            return; // Shift, Tab, arrows…
        }

        if (!buffer || now - last > MAX_GAP * 3) {
            // A new burst starts: remember the focused box as it was before it.
            const el = document.activeElement;
            target =
                el instanceof HTMLInputElement ||
                el instanceof HTMLTextAreaElement
                    ? el
                    : null;
            snapshot = target ? target.value : null;
            buffer = '';
            first = now;
        }

        buffer += event.key;
        last = now;
    }

    // Capture phase, so a scan's Enter never reaches the page's own handlers.
    onMounted(() => window.addEventListener('keydown', onKeyDown, true));
    onBeforeUnmount(() =>
        window.removeEventListener('keydown', onKeyDown, true),
    );
}

let audio: AudioContext | null = null;

/** Short till beep: high for a good scan, low buzz for a problem. */
export function beep(ok: boolean) {
    try {
        audio ??= new AudioContext();
        const osc = audio.createOscillator();
        const gain = audio.createGain();

        osc.type = ok ? 'sine' : 'square';
        osc.frequency.value = ok ? 1200 : 220;
        gain.gain.value = 0.08;
        osc.connect(gain).connect(audio.destination);
        osc.start();
        osc.stop(audio.currentTime + (ok ? 0.08 : 0.25));
    } catch {
        // Sound is a nicety; ignore browsers that block it.
    }
}

/** Find a product by its exact SKU/barcode, ignoring case and spaces. */
export function findByCode<T extends { sku: string | null }>(
    products: T[],
    code: string,
): T | undefined {
    const wanted = code.trim().toLowerCase();

    return products.find((p) => (p.sku ?? '').trim().toLowerCase() === wanted);
}
