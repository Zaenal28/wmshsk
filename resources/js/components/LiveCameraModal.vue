<template>
  <div v-if="open" class="fixed inset-0 z-50 bg-slate-950/90 flex items-center justify-center p-3 sm:p-4">
    <div class="bg-slate-900 rounded-2xl shadow-2xl w-full max-w-lg overflow-hidden flex flex-col border border-slate-700">
      <!-- Header -->
      <div class="px-4 py-3 flex items-center justify-between border-b border-slate-800 text-white">
        <div>
          <h3 class="text-sm font-extrabold">{{ title || 'Live Kamera HD' }}</h3>
          <p class="text-[11px] text-slate-400">
            {{ activeFacingMode === 'user' ? 'Kamera depan (Selfie nuansa gudang)' : 'Kamera belakang resolusi tinggi' }}
          </p>
        </div>
        <div class="flex items-center gap-1.5">
          <button
            @click="switchFacingMode"
            type="button"
            title="Ganti Kamera Depan / Belakang"
            class="px-2.5 h-8 rounded-lg bg-white/10 hover:bg-white/20 text-white text-[11px] font-bold flex items-center gap-1"
          >
            <span>🔄</span>
            <span>{{ activeFacingMode === 'user' ? 'Belakang' : 'Depan' }}</span>
          </button>
          <button
            @click="closeModal"
            type="button"
            class="w-8 h-8 rounded-lg bg-white/10 hover:bg-white/20 text-white flex items-center justify-center font-bold"
          >
            ✕
          </button>
        </div>
      </div>

      <!-- Video Preview -->
      <div class="relative bg-black aspect-[4/3] w-full flex items-center justify-center overflow-hidden">
        <video
          ref="videoEl"
          autoplay
          playsinline
          muted
          class="w-full h-full object-cover"
        ></video>

        <div v-if="errorMsg" class="absolute inset-0 bg-slate-900/95 p-5 flex flex-col items-center justify-center text-center text-xs text-rose-300 gap-2">
          <div class="text-2xl">📷</div>
          <div class="font-bold text-white">Kamera Live tidak tersedia</div>
          <div>{{ errorMsg }}</div>
          <div class="text-[11px] text-slate-400 mt-1">
            Gunakan tombol <b>"Kamera HP (HD + Flash)"</b> yang langsung membuka kamera asli HP Anda.
          </div>
        </div>
      </div>

      <!-- Controls -->
      <div class="p-4 bg-slate-900 flex items-center justify-between gap-3">
        <button
          v-if="torchSupported"
          @click="toggleTorch"
          type="button"
          class="px-3.5 py-2.5 rounded-xl text-xs font-bold transition flex items-center gap-1.5"
          :class="torchOn
            ? 'bg-amber-400 text-slate-950'
            : 'bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700'"
        >
          <span>🔦</span>
          <span>{{ torchOn ? 'Senter ON' : 'Senter OFF' }}</span>
        </button>
        <div v-else class="text-[11px] text-slate-400">
          {{ errorMsg ? '' : 'Flash senter otomatis didukung di Android Chrome' }}
        </div>

        <button
          v-if="!errorMsg"
          @click="capturePhoto"
          :disabled="capturing"
          type="button"
          class="px-5 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-500 active:bg-blue-700 text-white text-xs font-extrabold shadow-lg flex items-center gap-2 disabled:opacity-60"
        >
          <span>📸</span>
          <span>{{ capturing ? 'Memproses...' : 'Jepret Foto' }}</span>
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, watch, onBeforeUnmount, nextTick } from 'vue';
import { compressImage } from '../utils/imageHelper';

const props = defineProps({
  open: { type: Boolean, default: false },
  title: { type: String, default: 'Ambil Foto' },
  facingMode: { type: String, default: 'environment' },
});

const emit = defineEmits(['close', 'captured']);

const videoEl = ref(null);
const errorMsg = ref('');
const torchSupported = ref(false);
const torchOn = ref(false);
const capturing = ref(false);
const activeFacingMode = ref(props.facingMode || 'environment');

let mediaStream = null;
let videoTrack = null;

const stopCamera = () => {
  torchSupported.value = false;
  torchOn.value = false;
  if (mediaStream) {
    mediaStream.getTracks().forEach((t) => t.stop());
    mediaStream = null;
    videoTrack = null;
  }
};

const startCamera = async () => {
  stopCamera();
  errorMsg.value = '';
  await nextTick();

  if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
    errorMsg.value = 'Browser memblokir kamera live (pastikan halaman dibuka melalui HTTPS).';
    return;
  }

  try {
    mediaStream = await navigator.mediaDevices.getUserMedia({
      video: {
        facingMode: { ideal: activeFacingMode.value },
        width: { ideal: 1920 },
        height: { ideal: 1080 },
      },
      audio: false,
    });

    if (videoEl.value) {
      videoEl.value.srcObject = mediaStream;
    }

    videoTrack = mediaStream.getVideoTracks()[0];
    if (videoTrack && typeof videoTrack.getCapabilities === 'function') {
      const caps = videoTrack.getCapabilities();
      if (caps && caps.torch) {
        torchSupported.value = true;
      }
    }
  } catch (err) {
    errorMsg.value = err?.message || 'Izin kamera ditolak atau perangkat tidak memiliki kamera yang dipilih.';
  }
};

const switchFacingMode = async () => {
  activeFacingMode.value = activeFacingMode.value === 'user' ? 'environment' : 'user';
  await startCamera();
};

const toggleTorch = async () => {
  if (!videoTrack || !torchSupported.value) return;
  try {
    const nextState = !torchOn.value;
    await videoTrack.applyConstraints({
      advanced: [{ torch: nextState }],
    });
    torchOn.value = nextState;
  } catch (e) {
    // Ignore if device rejects torch constraint
  }
};

const capturePhoto = async () => {
  if (!videoEl.value || !videoEl.value.videoWidth) return;
  capturing.value = true;
  try {
    const canvas = document.createElement('canvas');
    canvas.width = videoEl.value.videoWidth;
    canvas.height = videoEl.value.videoHeight;
    const ctx = canvas.getContext('2d');
    ctx.drawImage(videoEl.value, 0, 0, canvas.width, canvas.height);

    const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.92));
    const compressed = await compressImage(blob, 1400, 0.82);
    stopCamera();
    emit('captured', compressed);
  } catch (e) {
    errorMsg.value = 'Gagal menangkap foto dari kamera.';
  } finally {
    capturing.value = false;
  }
};

const closeModal = () => {
  stopCamera();
  emit('close');
};

watch(
  () => props.open,
  (val) => {
    if (val) {
      activeFacingMode.value = props.facingMode || 'environment';
      startCamera();
    } else {
      stopCamera();
    }
  }
);

onBeforeUnmount(() => {
  stopCamera();
});
</script>
