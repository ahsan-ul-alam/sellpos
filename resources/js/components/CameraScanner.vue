<script setup lang="ts">
import { BrowserMultiFormatReader } from '@zxing/browser';
import type { IScannerControls } from '@zxing/browser';
import { nextTick, onBeforeUnmount, ref, watch } from 'vue';
import Modal from '@/components/Modal.vue';

const props = withDefaults(
    defineProps<{
        show: boolean;
        title?: string;
        /** Keep scanning after a hit (till mode) instead of closing. */
        continuous?: boolean;
    }>(),
    { title: 'Scan barcode', continuous: false },
);
const emit = defineEmits<{ close: []; detected: [code: string] }>();

/** Remembers the chosen camera (e.g. a virtual camera) between scans. */
const STORAGE_KEY = 'sellpos.camera';

const video = ref<HTMLVideoElement | null>(null);
const error = ref('');
const lastCode = ref('');
const cameras = ref<{ id: string; label: string }[]>([]);
const cameraId = ref(localStorage.getItem(STORAGE_KEY) ?? '');
let controls: IScannerControls | null = null;
let lastAt = 0;
/** Bumped on every start/stop, so a slow start that was overtaken is dropped. */
let run = 0;

async function listCameras() {
    try {
        const devices = await navigator.mediaDevices.enumerateDevices();
        cameras.value = devices
            .filter((d) => d.kind === 'videoinput')
            .map((d, i) => ({
                id: d.deviceId,
                label: d.label || `Camera ${i + 1}`,
            }));
    } catch {
        cameras.value = [];
    }
}

function errorText(name: string) {
    switch (name) {
        case 'NotAllowedError':
            return 'Camera permission was refused. Allow camera access in the browser and try again.';
        case 'NotFoundError':
            return 'No camera was found on this device.';
        case 'NotReadableError':
        case 'AbortError':
            return 'Windows would not give this camera to the browser: another app or browser tab is using it (Camera app, Teams, Zoom, OBS using the webcam as a source, another SellPOS tab). Close that, or choose a different camera from the list, then press Try again.';
        default:
            return 'The camera could not be started. Try another camera from the list.';
    }
}

async function start() {
    stop();
    const mine = ++run;
    error.value = '';
    lastCode.value = '';

    if (!window.isSecureContext || !navigator.mediaDevices?.getUserMedia) {
        error.value =
            'The camera only works on https:// or http://localhost. Open the app that way, or use a USB scanner.';

        return;
    }

    await nextTick();

    if (!video.value || mine !== run) {
        return;
    }

    const wanted = cameraId.value;

    try {
        const reader = new BrowserMultiFormatReader();
        const started = await reader.decodeFromConstraints(
            {
                video: wanted
                    ? { deviceId: { exact: wanted } }
                    : { facingMode: { ideal: 'environment' } },
            },
            video.value,
            (result) => {
                if (!result) {
                    return;
                }

                const code = result.getText();
                const now = Date.now();

                // The camera sees the same code many times a second; count it once.
                if (code === lastCode.value && now - lastAt < 2000) {
                    return;
                }

                lastCode.value = code;
                lastAt = now;
                emit('detected', code);

                if (!props.continuous) {
                    close();
                }
            },
        );

        if (mine !== run) {
            started.stop(); // Closed or switched while the camera was opening.

            return;
        }

        controls = started;

        // Show which camera is live, so the list matches what is on screen.
        const stream = video.value?.srcObject;
        const live =
            stream instanceof MediaStream
                ? stream.getVideoTracks()[0]?.getSettings().deviceId
                : undefined;

        if (live && !wanted) {
            cameraId.value = live;
        }
    } catch (e) {
        if (mine !== run) {
            return;
        }

        const name = e instanceof Error ? e.name : '';

        // The saved camera is gone (e.g. virtual camera uninstalled): use the default.
        if (
            wanted &&
            (name === 'OverconstrainedError' || name === 'NotFoundError')
        ) {
            cameraId.value = '';
            localStorage.removeItem(STORAGE_KEY);
            await listCameras();
            void start();

            return;
        }

        await listCameras();
        const which = cameras.value.find((c) => c.id === wanted)?.label;
        const detail = e instanceof Error && e.message ? e.message : name;
        error.value =
            (which ? `${which}: ` : '') +
            errorText(name) +
            (detail ? ` (${detail})` : '');
    }

    // Labels are only readable once permission is granted, so list after starting.
    await listCameras();
}

function stop() {
    run++;
    controls?.stop();
    controls = null;
}

function pickCamera(id: string) {
    cameraId.value = id;
    localStorage.setItem(STORAGE_KEY, id);
    void start();
}

function close() {
    stop();
    emit('close');
}

watch(
    () => props.show,
    (open) => (open ? void start() : stop()),
    { immediate: true },
);

onBeforeUnmount(stop);
</script>

<template>
    <Modal :show="show" :title="title" @close="close">
        <div class="space-y-3">
            <div v-if="cameras.length > 1">
                <label
                    for="scanner-camera"
                    class="mb-1 block text-sm font-medium"
                >
                    Camera
                </label>
                <select
                    id="scanner-camera"
                    class="input"
                    :value="cameraId"
                    @change="
                        pickCamera(($event.target as HTMLSelectElement).value)
                    "
                >
                    <option v-if="!cameraId" value="" disabled>
                        Choose a camera…
                    </option>
                    <option
                        v-for="cam in cameras"
                        :key="cam.id"
                        :value="cam.id"
                    >
                        {{ cam.label }}
                    </option>
                </select>
            </div>
            <div
                class="relative aspect-[4/3] overflow-hidden rounded-lg bg-slate-900"
            >
                <video
                    ref="video"
                    class="size-full object-cover"
                    muted
                    playsinline
                />
                <div
                    v-if="!error"
                    class="pointer-events-none absolute inset-x-8 top-1/2 h-0.5 -translate-y-1/2 bg-red-500/80 shadow-[0_0_8px_rgba(244,63,94,0.8)]"
                />
            </div>
            <p v-if="error" class="text-sm text-red-600">{{ error }}</p>
            <p v-else class="text-sm text-slate-500">
                Hold the barcode inside the frame, about 10–20 cm away.
                <template v-if="continuous">
                    Keep scanning items; close when done.
                </template>
            </p>
            <p v-if="lastCode" class="text-sm">
                Last scanned:
                <span class="font-mono font-medium">{{ lastCode }}</span>
            </p>
            <div class="flex justify-end gap-2">
                <button v-if="error" type="button" class="btn" @click="start()">
                    Try again
                </button>
                <button type="button" class="btn" @click="close">
                    {{ continuous ? 'Done' : 'Cancel' }}
                </button>
            </div>
        </div>
    </Modal>
</template>
