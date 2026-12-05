<template>
  <div v-if="open" class="fixed inset-0 z-50 bg-slate-950/80 backdrop-blur-xs flex items-center justify-center p-3 sm:p-4">
    <div class="bg-white rounded-2xl shadow-2xl w-full max-w-md overflow-hidden flex flex-col max-h-[92vh]">
      <!-- Header -->
      <div class="px-4 py-3.5 bg-slate-900 text-white flex items-center justify-between">
        <div>
          <h3 class="text-sm font-extrabold flex items-center gap-2">
            <span>📷 Scan Barcode No. Resi</span>
          </h3>
          <p class="text-[11px] text-slate-300 mt-0.5">
            Arahkan kamera ke barcode / QR pada kertas resi
          </p>
        </div>
        <button
          @click="closeModal"
          type="button"
          class="w-8 h-8 rounded-lg bg-white/10 hover:bg-white/20 text-white flex items-center justify-center font-bold transition"
        >
          ✕
        </button>
      </div>

      <!-- Body Scanner -->
      <div class="p-4 space-y-3 overflow-y-auto">
        <!-- Error Alert -->
        <div v-if="errorMsg" class="p-3 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs leading-relaxed">
          <div class="font-bold mb-1">Kamera Live tidak dapat dibuka:</div>
          <div>{{ errorMsg }}</div>
          <div class="mt-1.5 text-[11px] text-rose-600">
            Tips: Di HP pastikan akses memakai <b>HTTPS</b> &amp; izinkan akses kamera, atau gunakan tombol <b>"Baca Barcode dari Foto"</b> di bawah ini.
          </div>
        </div>

        <!-- Viewfinder Area -->
        <div class="relative rounded-xl overflow-hidden bg-black min-h-[240px] flex items-center justify-center">
          <div id="mp-barcode-reader" class="w-full"></div>
          <div v-if="starting && !errorMsg" class="absolute inset-0 flex flex-col items-center justify-center bg-slate-900/80 text-white text-xs gap-2">
            <div class="w-6 h-6 border-2 border-white/30 border-t-white rounded-full animate-spin"></div>
            <span>Menyalakan kamera belakang...</span>
          </div>
        </div>

        <!-- Kontrol Cepat: Senter (Android) & Baca dari Foto (iOS / Gelap) -->
        <div class="flex flex-wrap items-center gap-2">
          <button
            v-if="torchSupported"
            @click="toggleTorch"
            type="button"
            class="flex-1 py-2.5 px-3 rounded-xl text-xs font-bold transition flex items-center justify-center gap-1.5 border"
            :class="torchOn
              ? 'bg-amber-400 text-slate-950 border-amber-500 shadow-sm'
              : 'bg-slate-100 hover:bg-slate-200 text-slate-700 border-slate-200'"
          >
            <span>🔦</span>
            <span>{{ torchOn ? 'Matikan Senter' : 'Nyalakan Senter' }}</span>
          </button>

          <label class="flex-1 py-2.5 px-3 rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 text-xs font-bold transition flex items-center justify-center gap-1.5 cursor-pointer text-center">
            <span>📸</span>
            <span>{{ scanningFile ? 'Membaca Foto...' : 'Baca dari Foto (Flash HP)' }}</span>
            <input
              type="file"
              accept="image/*"
              capture="environment"
              class="hidden"
              :disabled="scanningFile"
              @change="scanFromImageFile"
            />
          </label>
        </div>

        <p class="text-[11px] text-slate-500 text-center leading-relaxed">
          Mendukung barcode resi <b>SPX, J&amp;T, JNE, SiCepat, AnterAja, ID Express, Ninja</b> (Code-128, Code-39, EAN, QR).
        </p>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, watch, onBeforeUnmount, nextTick } from 'vue';
import { Html5Qrcode, Html5QrcodeSupportedFormats } from 'html5-qrcode';
import { playScanBeep } from '../utils/imageHelper';

const props = defineProps({
  open: { type: Boolean, default: false },
});

const emit = defineEmits(['close', 'scanned']);

const starting = ref(false);
const errorMsg = ref('');
const torchSupported = ref(false);
const torchOn = ref(false);
const scanningFile = ref(false);

let html5QrCode = null;
let isRunning = false;

const formatsToSupport = [
  Html5QrcodeSupportedFormats.CODE_128,
  Html5QrcodeSupportedFormats.CODE_39,
  Html5QrcodeSupportedFormats.CODE_93,
  Html5QrcodeSupportedFormats.EAN_13,
  Html5QrcodeSupportedFormats.EAN_8,
  Html5QrcodeSupportedFormats.ITF,
  Html5QrcodeSupportedFormats.UPC_A,
  Html5QrcodeSupportedFormats.UPC_E,
  Html5QrcodeSupportedFormats.QR_CODE,
];

const stopScanner = async () => {
  torchSupported.value = false;
  torchOn.value = false;
  if (html5QrCode) {
    try {
      if (isRunning) {
        await html5QrCode.stop();
        isRunning = false;
      }
      html5QrCode.clear();
    } catch (e) {
      // Ignore cleanup errors
    }
    html5QrCode = null;
  }
};

const startScanner = async () => {
  errorMsg.value = '';
  starting.value = true;
  await nextTick();

  const el = document.getElementById('mp-barcode-reader');
  if (!el) {
    starting.value = false;
    return;
  }

  try {
    html5QrCode = new Html5Qrcode('mp-barcode-reader', {
      formatsToSupport,
      verbose: false,
    });

    await html5QrCode.start(
      { facingMode: 'environment' },
      {
        fps: 12,
        qrbox: (vw, vh) => ({
          width: Math.min(Math.floor(vw * 0.85), 320),
          height: Math.min(Math.floor(vh * 0.45), 150),
        }),
        aspectRatio: 1.333,
      },
      async (decodedText) => {
        const cleaned = (decodedText || '').trim();
        if (!cleaned) return;
        playScanBeep();
        await stopScanner();
        emit('scanned', cleaned);
      },
      () => {
        // Ignore per-frame decode misses
      }
    );

    isRunning = true;

    // Cek dukungan Flashlight / Torch (aktif di Android Chrome/Edge)
    try {
      const caps = html5QrCode.getRunningTrackCameraCapabilities();
      if (caps && caps.torchFeature && caps.torchFeature().isSupported()) {
        torchSupported.value = true;
      }
    } catch (e) {
      torchSupported.value = false;
    }
  } catch (err) {
    errorMsg.value = err?.message || String(err) || 'Izin kamera ditolak atau kamera tidak tersedia.';
  } finally {
    starting.value = false;
  }
};

const toggleTorch = async () => {
  if (!html5QrCode || !isRunning) return;
  try {
    const nextState = !torchOn.value;
    await html5QrCode.applyVideoConstraints({
      advanced: [{ torch: nextState }],
    });
    torchOn.value = nextState;
  } catch (e) {
    // Fallback via torchFeature API
    try {
      const caps = html5QrCode.getRunningTrackCameraCapabilities();
      if (caps?.torchFeature) {
        await caps.torchFeature().apply(!torchOn.value);
        torchOn.value = !torchOn.value;
      }
    } catch (err2) {
      // Ignore
    }
  }
};

const scanFromImageFile = async (event) => {
  const file = event.target.files?.[0];
  event.target.value = '';
  if (!file) return;

  scanningFile.value = true;
  errorMsg.value = '';

  try {
    await stopScanner();
    const tempScanner = new Html5Qrcode('mp-barcode-reader', {
      formatsToSupport,
      verbose: false,
    });
    const decodedText = await tempScanner.scanFile(file, false);
    tempScanner.clear();

    const cleaned = (decodedText || '').trim();
    if (cleaned) {
      playScanBeep();
      emit('scanned', cleaned);
    } else {
      errorMsg.value = 'Barcode tidak terdeteksi di foto tersebut. Coba foto lebih dekat dan fokus ke garis barcode.';
    }
  } catch (err) {
    errorMsg.value = 'Barcode pada foto gagal terbaca. Pastikan garis barcode terlihat jelas, fokus, dan tidak buram.';
  } finally {
    scanningFile.value = false;
  }
};

const closeModal = async () => {
  await stopScanner();
  emit('close');
};

watch(
  () => props.open,
  async (val) => {
    if (val) {
      await startScanner();
    } else {
      await stopScanner();
    }
  }
);

onBeforeUnmount(() => {
  stopScanner();
});
</script>
