/**
 * Kompres foto di sisi browser HP/PC sebelum di-upload agar:
 * - Tetap jernih & tajam (maks 1400px, JPEG 82%) untuk baca tulisan kecil di resi
 * - Ukuran file hemat (~150-250 KB) sehingga penyimpanan jangka panjang sangat ringan
 */
export function compressImage(fileOrBlob, maxDimension = 1400, quality = 0.82) {
  return new Promise((resolve, reject) => {
    const reader = new FileReader();
    reader.onerror = () => reject(new Error('Gagal membaca file gambar.'));
    reader.onload = (e) => {
      const img = new Image();
      img.onerror = () => reject(new Error('File bukan gambar yang valid.'));
      img.onload = () => {
        let { width, height } = img;
        if (width > maxDimension || height > maxDimension) {
          if (width >= height) {
            height = Math.round((height * maxDimension) / width);
            width = maxDimension;
          } else {
            width = Math.round((width * maxDimension) / height);
            height = maxDimension;
          }
        }

        const canvas = document.createElement('canvas');
        canvas.width = width;
        canvas.height = height;
        const ctx = canvas.getContext('2d');
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, width, height);
        ctx.drawImage(img, 0, 0, width, height);

        canvas.toBlob(
          (blob) => {
            if (!blob) {
              reject(new Error('Gagal mengompres gambar.'));
              return;
            }
            const file = new File([blob], `photo-${Date.now()}.jpg`, {
              type: 'image/jpeg',
              lastModified: Date.now(),
            });
            resolve({
              file,
              previewUrl: URL.createObjectURL(blob),
              sizeKb: Math.max(1, Math.round(blob.size / 1024)),
            });
          },
          'image/jpeg',
          quality
        );
      };
      img.src = e.target.result;
    };
    reader.readAsDataURL(fileOrBlob);
  });
}

/**
 * Deteksi otomatis Ekspedisi & Marketplace berdasarkan pola awalan nomor resi Indonesia
 */
export function detectCourierFromResi(resi) {
  const r = (resi || '').trim().toUpperCase();
  if (!r) return {};

  if (r.startsWith('SPXID') || r.startsWith('ID') && r.length >= 14 && /^ID\d+[A-Z]$/.test(r)) {
    return { ekspedisi: 'SPX', marketplace: 'Shopee' };
  }
  if (r.startsWith('JP') || r.startsWith('JX') || r.startsWith('JT')) {
    return { ekspedisi: 'J&T' };
  }
  if (r.startsWith('CM') || r.startsWith('TLJR') || r.startsWith('TKP')) {
    return { ekspedisi: 'JNE' };
  }
  if (r.startsWith('IDE')) {
    return { ekspedisi: 'ID Express' };
  }
  if (r.startsWith('NJV') || r.startsWith('NVID')) {
    return { ekspedisi: 'Ninja' };
  }
  if (r.startsWith('1000') && r.length >= 12) {
    return { ekspedisi: 'AnterAja' };
  }
  if (r.startsWith('00') && r.length === 12) {
    return { ekspedisi: 'SiCepat' };
  }

  return {};
}

/**
 * Mainkan bunyi beep singkat saat barcode berhasil terbaca
 */
export function playScanBeep() {
  try {
    const AudioCtx = window.AudioContext || window.webkitAudioContext;
    if (!AudioCtx) return;
    const ctx = new AudioCtx();
    const osc = ctx.createOscillator();
    const gain = ctx.createGain();
    osc.type = 'sine';
    osc.frequency.setValueAtTime(1200, ctx.currentTime);
    gain.gain.setValueAtTime(0.18, ctx.currentTime);
    gain.gain.exponentialRampToValueAtTime(0.001, ctx.currentTime + 0.14);
    osc.connect(gain);
    gain.connect(ctx.destination);
    osc.start();
    osc.stop(ctx.currentTime + 0.15);
    if (navigator.vibrate) {
      navigator.vibrate(70);
    }
  } catch (e) {
    // Ignore audio errors
  }
}
