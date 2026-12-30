<template>
  <div class="space-y-5 antialiased max-w-6xl mx-auto">
    <!-- Header Banner -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
      <div>
        <div class="flex items-center gap-2">
          <span class="inline-flex items-center justify-center w-9 h-9 rounded-xl bg-blue-50 text-blue-600 text-lg">🛍️</span>
          <div>
            <h1 class="text-base sm:text-lg font-extrabold text-slate-900 tracking-tight">
              Packing &amp; Pengiriman Marketplace (MP)
            </h1>
            <p class="text-[11px] sm:text-xs text-slate-500">
              Pendataan pembeli, checklist barang, scan barcode resi, serta arsip bukti Foto Resi &amp; Foto Barang.
            </p>
          </div>
        </div>
      </div>

      <!-- Tab Switcher -->
      <div class="inline-flex rounded-xl bg-slate-100 p-1 gap-1 self-start sm:self-auto shrink-0">
        <button
          type="button"
          @click="activeTab = 'input'"
          class="px-3.5 py-2 rounded-lg text-xs font-bold transition"
          :class="activeTab === 'input' ? 'bg-white text-blue-700 shadow-xs' : 'text-slate-600 hover:text-slate-900'"
        >
          {{ editingId ? '✏️ Edit Order' : '➕ Input Order Baru' }}
        </button>
        <button
          type="button"
          @click="switchToHistory"
          class="px-3.5 py-2 rounded-lg text-xs font-bold transition flex items-center gap-1.5"
          :class="activeTab === 'riwayat' ? 'bg-white text-blue-700 shadow-xs' : 'text-slate-600 hover:text-slate-900'"
        >
          <span>📋 Riwayat</span>
          <span class="px-1.5 py-0.5 rounded-full text-[10px] font-extrabold bg-blue-100 text-blue-700">
            {{ stats.total_paket }}
          </span>
        </button>
      </div>
    </div>

    <!-- KPI Ringkasan -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
      <div class="bg-white rounded-2xl border border-slate-200 p-3.5 sm:p-4">
        <div class="text-[10px] font-bold uppercase text-slate-400">Paket Hari Ini</div>
        <div class="text-xl font-black text-blue-600 mt-1 tabular-nums">{{ stats.hari_ini_paket }}</div>
      </div>
      <div class="bg-white rounded-2xl border border-slate-200 p-3.5 sm:p-4">
        <div class="text-[10px] font-bold uppercase text-slate-400">Barang Hari Ini</div>
        <div class="text-xl font-black text-emerald-600 mt-1 tabular-nums">{{ stats.hari_ini_pcs }} <span class="text-xs font-semibold text-slate-400">Pcs</span></div>
      </div>
      <div class="bg-white rounded-2xl border border-slate-200 p-3.5 sm:p-4">
        <div class="text-[10px] font-bold uppercase text-slate-400">Total Semua Paket</div>
        <div class="text-xl font-black text-slate-900 mt-1 tabular-nums">{{ stats.total_paket }}</div>
      </div>
      <div class="bg-white rounded-2xl border border-slate-200 p-3.5 sm:p-4">
        <div class="text-[10px] font-bold uppercase text-slate-400">Total Barang Terdata</div>
        <div class="text-xl font-black text-purple-700 mt-1 tabular-nums">{{ stats.total_pcs }} <span class="text-xs font-semibold text-slate-400">Pcs</span></div>
      </div>
    </div>

    <!-- VERIFIKASI HARIAN PACKER & PENGINPUT DATA + FOTO SELFIE NUANSA GUDANG -->
    <div
      ref="verificationCardRef"
      class="rounded-2xl border shadow-xs overflow-hidden transition"
      :class="dailyVerified && !editingVerification
        ? 'bg-emerald-50/70 border-emerald-200'
        : 'bg-amber-50/60 border-amber-300'"
    >
      <!-- Mode Ringkas (Sudah Terverifikasi Hari Ini) -->
      <div
        v-if="dailyVerified && !editingVerification"
        class="p-3.5 sm:p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
      >
        <div class="flex items-center gap-3 min-w-0">
          <img
            v-if="dailyVerification.foto_selfie_url"
            :src="dailyVerification.foto_selfie_url"
            alt="Foto Selfie Gudang"
            @click="lightboxUrl = dailyVerification.foto_selfie_url"
            class="w-14 h-14 rounded-xl object-cover border-2 border-emerald-400 shadow-xs cursor-pointer hover:opacity-85 shrink-0"
            title="Klik untuk perbesar foto selfie gudang"
          />
          <div class="min-w-0">
            <div class="flex flex-wrap items-center gap-2">
              <span class="px-2 py-0.5 rounded-full bg-emerald-600 text-white text-[10px] font-extrabold">
                ✓ Terverifikasi Hari Ini ({{ formatDate(todayDate) }})
              </span>
              <span v-if="dailyVerification.waktu_verifikasi" class="text-[11px] font-semibold text-emerald-800">
                {{ formatTimeWib(dailyVerification.waktu_verifikasi) }}
              </span>
            </div>
            <div class="mt-1 flex flex-wrap items-center gap-x-4 gap-y-0.5 text-xs text-slate-800">
              <span>🧑‍🏭 Packer: <strong class="text-slate-900">{{ dailyVerification.nama_packer }}</strong></span>
              <span>💻 Penginput Data: <strong class="text-slate-900">{{ dailyVerification.nama_penginput }}</strong></span>
            </div>
            <p class="text-[10px] text-emerald-700 mt-0.5">
              Verifikasi berlaku khusus hari ini dan otomatis direset besok untuk petugas berikutnya.
            </p>
          </div>
        </div>

        <button
          type="button"
          @click="startEditVerification"
          class="px-3 py-2 rounded-xl bg-white hover:bg-emerald-50 text-emerald-800 border border-emerald-300 text-xs font-bold shrink-0 self-start sm:self-auto transition cursor-pointer"
        >
          ✏️ Ubah Petugas / Selfie
        </button>
      </div>

      <!-- Mode Form Verifikasi Hari Ini (Otomatis Muncul Setiap Hari Baru) -->
      <div v-else class="p-4 sm:p-5 space-y-3.5">
        <div class="flex flex-wrap items-start justify-between gap-2">
          <div>
            <div class="flex items-center gap-2">
              <span class="text-base">🤳</span>
              <h2 class="text-xs sm:text-sm font-extrabold text-slate-900">
                Verifikasi Petugas Packing Hari Ini ({{ formatDate(todayDate) }})
              </h2>
              <span
                class="px-2 py-0.5 rounded-full text-[10px] font-extrabold"
                :class="dailyVerified ? 'bg-blue-100 text-blue-700' : 'bg-amber-200 text-amber-900'"
              >
                {{ dailyVerified ? 'Mode Ubah' : 'Wajib Diisi Hari Ini' }}
              </span>
            </div>
            <p class="text-[11px] text-slate-600 mt-0.5">
              Isi <b>Nama Packer</b>, <b>Nama Penginput Data</b>, dan ambil <b>Foto Selfie Nuansa Gudang</b> untuk verifikasi petugas hari ini (otomatis berubah/reset besok).
            </p>
          </div>
          <button
            v-if="dailyVerified"
            type="button"
            @click="editingVerification = false"
            class="px-2.5 py-1 rounded-lg bg-white border border-slate-300 text-slate-600 text-[11px] font-bold cursor-pointer"
          >
            Batal
          </button>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-12 gap-3.5 items-start text-xs">
          <!-- Nama Packer & Penginput Data -->
          <div class="md:col-span-7 space-y-3">
            <div>
              <label class="block font-bold text-slate-700 mb-1">
                Nama Packer (Yang Packing Hari Ini) <span class="text-rose-500">*</span>
              </label>
              <input
                v-model="verifForm.nama_packer"
                type="text"
                placeholder="Contoh: Rina / Budi"
                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white focus:border-blue-600 focus:ring-2 focus:ring-blue-100 text-xs sm:text-sm font-semibold outline-none"
              />
            </div>

            <div>
              <label class="block font-bold text-slate-700 mb-1">
                Nama Penginput Data (Yang Input Hari Ini) <span class="text-rose-500">*</span>
              </label>
              <input
                v-model="verifForm.nama_penginput"
                type="text"
                placeholder="Contoh: Sari / Admin MP"
                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white focus:border-blue-600 focus:ring-2 focus:ring-blue-100 text-xs sm:text-sm font-semibold outline-none"
              />
            </div>

            <div class="pt-1">
              <button
                type="button"
                @click="saveDailyVerification"
                :disabled="savingVerification"
                class="w-full sm:w-auto px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 active:bg-emerald-800 text-white font-extrabold text-xs shadow-sm transition flex items-center justify-center gap-2 disabled:opacity-60 cursor-pointer"
              >
                <span v-if="savingVerification" class="w-3.5 h-3.5 border-2 border-white/40 border-t-white rounded-full animate-spin"></span>
                <span>{{ savingVerification ? 'Menyimpan Verifikasi...' : '✓ Simpan Verifikasi Petugas Hari Ini' }}</span>
              </button>
            </div>
          </div>

          <!-- Foto Selfie Nuansa Gudang -->
          <div class="md:col-span-5 rounded-2xl border border-amber-200 bg-white p-3 space-y-2.5">
            <div class="flex items-center justify-between">
              <span class="text-xs font-extrabold text-slate-800">🤳 Foto Selfie Nuansa Gudang <span class="text-rose-500">*</span></span>
              <span v-if="fotoSelfieSizeKb" class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700">
                ✓ {{ fotoSelfieSizeKb }} KB
              </span>
            </div>

            <div v-if="fotoSelfiePreview" class="relative rounded-xl overflow-hidden border border-slate-200 bg-black aspect-[4/3]">
              <img
                :src="fotoSelfiePreview"
                alt="Preview Selfie Gudang"
                class="w-full h-full object-cover cursor-pointer"
                @click="lightboxUrl = fotoSelfiePreview"
              />
              <button
                type="button"
                @click="clearPhoto('selfie')"
                class="absolute top-2 right-2 px-2 py-0.5 rounded-lg bg-rose-600/90 text-white text-[10px] font-bold shadow cursor-pointer"
              >
                Hapus
              </button>
            </div>
            <div v-else class="rounded-xl border-2 border-dashed border-amber-300 bg-amber-50/40 aspect-[4/3] flex flex-col items-center justify-center text-slate-500 text-[11px] gap-1 p-3 text-center">
              <span class="text-2xl">🤳</span>
              <span class="font-bold text-slate-700">Ambil Foto Selfie di Gudang</span>
              <span class="text-[10px] text-slate-400">Pastikan latar belakang gudang terlihat</span>
            </div>

            <div class="grid grid-cols-3 gap-1.5">
              <label class="py-2 px-1.5 rounded-xl bg-amber-500 hover:bg-amber-600 text-white text-[11px] font-bold text-center cursor-pointer transition flex items-center justify-center gap-1">
                <span>🤳 Selfie HP</span>
                <input type="file" accept="image/*" capture="user" class="hidden" @change="(e) => handleNativePhoto(e, 'selfie')" />
              </label>
              <button
                type="button"
                @click="openLiveCamera('selfie')"
                class="py-2 px-1.5 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-[11px] font-bold transition cursor-pointer"
              >
                🎥 Live Selfie
              </button>
              <label class="py-2 px-1.5 rounded-xl bg-white hover:bg-slate-100 text-slate-700 border border-slate-300 text-[11px] font-bold text-center cursor-pointer transition">
                <span>🖼️ Galeri</span>
                <input type="file" accept="image/*" class="hidden" @change="(e) => handleNativePhoto(e, 'selfie')" />
              </label>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Toast / Alert Feedback -->
    <div
      v-if="toast.message"
      class="p-3.5 rounded-xl text-xs font-bold flex items-center justify-between gap-3 border shadow-xs"
      :class="toast.type === 'error'
        ? 'bg-rose-50 border-rose-200 text-rose-700'
        : 'bg-emerald-50 border-emerald-200 text-emerald-700'"
    >
      <span>{{ toast.message }}</span>
      <button @click="toast.message = ''" type="button" class="text-current opacity-60 hover:opacity-100">✕</button>
    </div>

    <!-- ========================================================= -->
    <!-- TAB 1: FORM INPUT PACKING & PENGIRIMAN (3 LANGKAH RINGKAS) -->
    <!-- ========================================================= -->
    <form v-if="activeTab === 'input'" @submit.prevent="submitOrder" class="space-y-4">
      <div v-if="editingId" class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs font-bold flex items-center justify-between">
        <span>Mode Edit Transaksi (Resi: {{ form.no_resi }})</span>
        <button type="button" @click="resetForm" class="px-2.5 py-1 rounded-lg bg-white border border-amber-300 text-amber-800 text-[11px] font-bold">
          Batal Edit
        </button>
      </div>

      <!-- LANGKAH 1: SCAN RESI & INPUT DATA PEMBELI -->
      <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-visible relative z-40">
        <div class="px-4 sm:px-5 py-3.5 bg-slate-50 border-b border-slate-200 rounded-t-2xl">
          <h2 class="text-xs sm:text-sm font-extrabold text-slate-900">
            1. Scan Barcode Resi &amp; Data Pembeli
          </h2>
          <p class="text-[11px] text-slate-500">Klik tombol Scan Barcode agar tidak perlu mengetik nomor resi panjang secara manual.</p>
        </div>

        <div class="p-4 sm:p-5 space-y-4 text-xs">
          <!-- Baris No Resi + Tombol Scan Barcode + Tanggal -->
          <div class="grid grid-cols-1 md:grid-cols-12 gap-3">
            <div class="md:col-span-8">
              <label class="block font-bold text-slate-700 mb-1">No. Resi <span class="text-rose-500">*</span></label>
              <div class="flex gap-2">
                <input
                  v-model="form.no_resi"
                  @blur="checkDuplicateResi"
                  required
                  type="text"
                  placeholder="Scan barcode atau ketik no. resi (contoh: SPXID...)"
                  class="flex-1 px-3.5 py-2.5 rounded-xl border border-slate-300 focus:border-blue-600 focus:ring-2 focus:ring-blue-100 text-xs sm:text-sm font-mono font-bold text-slate-900 outline-none"
                />
                <button
                  type="button"
                  @click="showBarcodeModal = true"
                  class="px-3.5 sm:px-4 py-2.5 rounded-xl bg-indigo-600 hover:bg-indigo-700 active:bg-indigo-800 text-white font-extrabold text-xs shadow-sm flex items-center gap-1.5 shrink-0 transition"
                >
                  <span>📷</span>
                  <span>Scan Barcode</span>
                </button>
              </div>
              <div v-if="duplicateWarning" class="mt-1.5 p-2 rounded-lg bg-amber-50 border border-amber-300 text-amber-800 text-[11px] font-bold">
                ⚠️ {{ duplicateWarning }}
              </div>
            </div>

            <div class="md:col-span-4">
              <label class="block font-bold text-slate-700 mb-1">Tanggal <span class="text-rose-500">*</span></label>
              <input
                v-model="form.tanggal"
                required
                type="date"
                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:border-blue-600 text-xs sm:text-sm font-semibold outline-none"
              />
            </div>
          </div>

          <!-- Marketplace & Ekspedisi (Quick Chips + Input Bebas) -->
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
              <label class="block font-bold text-slate-700 mb-1.5">Marketplace (Platform) <span class="text-rose-500">*</span></label>
              <div class="flex flex-wrap gap-1.5 mb-2">
                <button
                  v-for="mp in marketplacePresets"
                  :key="mp"
                  type="button"
                  @click="form.marketplace = mp"
                  class="px-2.5 py-1 rounded-lg text-[11px] font-bold border transition"
                  :class="form.marketplace === mp
                    ? 'bg-orange-500 text-white border-orange-600 shadow-xs'
                    : 'bg-slate-50 hover:bg-slate-100 text-slate-700 border-slate-200'"
                >
                  {{ mp }}
                </button>
              </div>
              <input
                v-model="form.marketplace"
                required
                type="text"
                placeholder="Atau ketik platform lain..."
                class="w-full px-3.5 py-2 rounded-xl border border-slate-300 focus:border-blue-600 text-xs sm:text-sm font-semibold outline-none"
              />
            </div>

            <div>
              <label class="block font-bold text-slate-700 mb-1.5">Ekspedisi / Kurir <span class="text-rose-500">*</span></label>
              <div class="flex flex-wrap gap-1.5 mb-2">
                <button
                  v-for="ek in ekspedisiPresets"
                  :key="ek"
                  type="button"
                  @click="form.ekspedisi = ek"
                  class="px-2.5 py-1 rounded-lg text-[11px] font-bold border transition"
                  :class="form.ekspedisi === ek
                    ? 'bg-blue-600 text-white border-blue-700 shadow-xs'
                    : 'bg-slate-50 hover:bg-slate-100 text-slate-700 border-slate-200'"
                >
                  {{ ek }}
                </button>
              </div>
              <input
                v-model="form.ekspedisi"
                required
                type="text"
                placeholder="Atau ketik ekspedisi lain..."
                class="w-full px-3.5 py-2 rounded-xl border border-slate-300 focus:border-blue-600 text-xs sm:text-sm font-semibold outline-none"
              />
            </div>
          </div>

          <!-- Nama Penerima & Kota -->
          <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            <div class="relative">
              <label class="block font-bold text-slate-700 mb-1">Nama Penerima <span class="text-rose-500">*</span></label>
              <input
                v-model="form.nama_penerima"
                @focus="onRecipientFocus"
                @input="onRecipientInput"
                @blur="closeRecipientDropdownDelayed"
                required
                type="text"
                autocomplete="off"
                placeholder="Contoh: Siti (otomatis muncul saran dari riwayat)"
                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:border-blue-600 focus:ring-2 focus:ring-blue-100 text-xs sm:text-sm font-semibold outline-none"
              />

              <!-- Dropdown Saran Nama Penerima dari Riwayat Input -->
              <div
                v-if="showRecipientDropdown && recipientOptions.length > 0"
                class="absolute z-50 left-0 right-0 mt-1 max-h-64 overflow-y-auto bg-white rounded-xl border border-slate-200 shadow-2xl divide-y divide-slate-100"
              >
                <button
                  v-for="(rec, rIdx) in recipientOptions"
                  :key="`${rec.nama_penerima}-${rIdx}`"
                  type="button"
                  @mousedown.prevent="selectRecipientOption(rec)"
                  class="w-full text-left px-3.5 py-2.5 hover:bg-blue-50 text-xs flex items-center justify-between gap-2 cursor-pointer"
                >
                  <div class="min-w-0">
                    <div class="font-bold text-slate-900 truncate">{{ rec.nama_penerima }}</div>
                    <div v-if="rec.kota" class="text-[10px] text-slate-500 truncate">{{ rec.kota }}</div>
                  </div>
                  <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 shrink-0">
                    {{ rec.order_count }}x order
                  </span>
                </button>
              </div>
            </div>

            <div class="relative">
              <label class="block font-bold text-slate-700 mb-1">Kota / Kabupaten / Kecamatan <span class="text-rose-500">*</span></label>
              <div class="relative">
                <input
                  v-model="form.kota"
                  @focus="onWilayahFocus"
                  @input="onWilayahInput"
                  @blur="closeWilayahDropdownDelayed"
                  required
                  type="text"
                  autocomplete="off"
                  placeholder="Cari kota / kabupaten / kecamatan (contoh: Cianjur, Cipanas)..."
                  class="w-full px-3.5 py-2.5 pr-9 rounded-xl border border-slate-300 focus:border-blue-600 focus:ring-2 focus:ring-blue-100 text-xs sm:text-sm font-semibold outline-none"
                />
                <span class="absolute inset-y-0 right-3 flex items-center text-slate-400 pointer-events-none text-xs">
                  {{ loadingWilayah ? '⏳' : '🔍' }}
                </span>
              </div>

              <!-- Dropdown Hasil Pencarian Kota & Kecamatan (api-wilayah-indonesia) -->
              <div
                v-if="showWilayahDropdown"
                class="absolute z-50 left-0 right-0 mt-1 max-h-72 overflow-y-auto bg-white rounded-xl border border-slate-200 shadow-2xl divide-y divide-slate-100"
              >
                <div v-if="loadingWilayah" class="px-3.5 py-3 text-center text-xs text-slate-500">
                  Mencari kota &amp; kecamatan...
                </div>
                <template v-else-if="wilayahOptions.length > 0">
                  <button
                    v-for="(w, idx) in wilayahOptions"
                    :key="`${w.type}-${w.label}-${idx}`"
                    type="button"
                    @mousedown.prevent="selectWilayahOption(w)"
                    class="w-full text-left px-3.5 py-2.5 hover:bg-blue-50 text-xs flex items-center justify-between gap-2 cursor-pointer"
                  >
                    <div class="min-w-0">
                      <div class="font-bold text-slate-900 truncate">{{ w.label }}</div>
                    </div>
                    <span
                      class="px-2 py-0.5 rounded-full text-[10px] font-bold shrink-0"
                      :class="w.type === 'kota'
                        ? 'bg-blue-100 text-blue-700'
                        : 'bg-purple-100 text-purple-700'"
                    >
                      {{ w.type === 'kota' ? 'Kota / Kab' : 'Kecamatan' }}
                    </span>
                  </button>
                </template>
                <div v-else class="px-3.5 py-3 text-center text-xs text-slate-400">
                  Tidak ada kota/kecamatan cocok — Anda tetap bisa mengetik manual.
                </div>
              </div>
            </div>
          </div>

          <!-- Alamat & Catatan -->
          <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
            <div>
              <label class="block font-bold text-slate-700 mb-1">Alamat Lengkap <span class="text-slate-400 font-normal">(opsional)</span></label>
              <input
                v-model="form.alamat"
                type="text"
                placeholder="Detail jalan / kecamatan..."
                class="w-full px-3.5 py-2 rounded-xl border border-slate-300 focus:border-blue-600 text-xs sm:text-sm outline-none"
              />
            </div>

            <div>
              <label class="block font-bold text-slate-700 mb-1">Catatan <span class="text-slate-400 font-normal">(opsional)</span></label>
              <input
                v-model="form.catatan"
                type="text"
                placeholder="Misal: Tambah bubble wrap / bonus pouch..."
                class="w-full px-3.5 py-2 rounded-xl border border-slate-300 focus:border-blue-600 text-xs sm:text-sm outline-none"
              />
            </div>
          </div>
        </div>
      </div>

      <!-- LANGKAH 2: SIAPKAN & SESUAIKAN BARANG PESANAN -->
      <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-visible relative z-30">
        <div class="px-4 sm:px-5 py-3.5 bg-slate-50 border-b border-slate-200 rounded-t-2xl flex items-center justify-between">
          <div>
            <h2 class="text-xs sm:text-sm font-extrabold text-slate-900">
              2. Siapkan &amp; Sesuaikan Barang Pesanan
            </h2>
            <p class="text-[11px] text-slate-500">Pilih nama barang dan masukkan jumlah (bisa lebih dari 1 barang dalam 1 paket).</p>
          </div>
          <span class="px-2.5 py-1 rounded-full bg-blue-100 text-blue-700 text-[11px] font-extrabold shrink-0">
            {{ form.items.length }} Jenis • {{ totalFormQty }} Pcs
          </span>
        </div>

        <div class="p-4 sm:p-5 space-y-3">
          <!-- Input Tambah Barang (Searchable + Free Text) -->
          <div class="grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-end">
            <div class="sm:col-span-7 relative">
              <label class="block text-[11px] font-bold text-slate-700 mb-1">Cari / Ketik Nama Barang</label>
              <input
                v-model="productSearch"
                @focus="showProductDropdown = true"
                @input="showProductDropdown = true"
                @blur="closeProductDropdownDelayed"
                type="text"
                placeholder="Ketik nama produk, misal: SS Sunscreen..."
                autocomplete="off"
                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:border-blue-600 focus:ring-2 focus:ring-blue-100 text-xs sm:text-sm text-slate-900 outline-none"
              />
              <!-- Dropdown Hasil Pencarian Master Produk -->
              <div
                v-if="showProductDropdown && filteredProducts.length > 0"
                class="absolute z-50 left-0 right-0 mt-1 max-h-72 overflow-y-auto bg-white rounded-xl border border-slate-200 shadow-2xl divide-y divide-slate-100"
              >
                <button
                  v-for="prod in filteredProducts"
                  :key="prod.id"
                  type="button"
                  @mousedown.prevent="selectProductOption(prod)"
                  class="w-full text-left px-3.5 py-2.5 hover:bg-blue-50 text-xs flex items-center justify-between gap-2"
                >
                  <span class="font-bold text-slate-900">{{ prod.nama_barang }}</span>
                  <span v-if="prod.kategori" class="text-[10px] text-slate-400 shrink-0">{{ prod.kategori }}</span>
                </button>
              </div>
            </div>

            <div class="sm:col-span-2">
              <label class="block text-[11px] font-bold text-slate-700 mb-1">Jumlah</label>
              <input
                v-model.number="inputQty"
                type="number"
                min="1"
                class="w-full px-3 py-2.5 rounded-xl border border-slate-300 focus:border-blue-600 text-xs sm:text-sm text-center font-bold outline-none"
              />
            </div>

            <div class="sm:col-span-3">
              <button
                type="button"
                @click="addItemToList"
                class="w-full py-2.5 px-4 rounded-xl bg-blue-600 hover:bg-blue-700 active:bg-blue-800 text-white text-xs font-extrabold shadow-xs transition"
              >
                + Tambah Barang
              </button>
            </div>
          </div>

          <!-- Daftar Barang Terpilih dengan Checklist Packing -->
          <div v-if="form.items.length > 0" class="divide-y divide-slate-100 border border-slate-200 rounded-xl overflow-hidden">
            <div
              v-for="(item, idx) in form.items"
              :key="idx"
              class="p-3 flex items-center justify-between gap-2.5 transition"
              :class="item.checked ? 'bg-emerald-50/60' : 'bg-white'"
            >
              <label class="flex items-center gap-2.5 flex-1 min-w-0 cursor-pointer">
                <input
                  type="checkbox"
                  v-model="item.checked"
                  class="w-5 h-5 rounded-md text-emerald-600 border-slate-300 focus:ring-emerald-500 shrink-0"
                />
                <div class="min-w-0">
                  <div class="text-xs sm:text-sm font-bold text-slate-900 truncate">{{ item.nama_barang }}</div>
                  <div class="text-[10px]" :class="item.checked ? 'text-emerald-600 font-bold' : 'text-slate-400'">
                    {{ item.checked ? '✓ Sudah dicek & sesuai' : 'Centang jika barang sudah disiapkan' }}
                  </div>
                </div>
              </label>

              <div class="flex items-center gap-1.5 shrink-0">
                <button
                  type="button"
                  @click="item.jumlah = Math.max(1, item.jumlah - 1)"
                  class="w-7 h-7 rounded-lg bg-slate-100 hover:bg-slate-200 font-bold text-slate-700"
                >−</button>
                <input
                  v-model.number="item.jumlah"
                  type="number"
                  min="1"
                  class="w-12 py-1 text-center text-xs font-extrabold rounded-lg border border-slate-300"
                />
                <button
                  type="button"
                  @click="item.jumlah = (item.jumlah || 0) + 1"
                  class="w-7 h-7 rounded-lg bg-slate-100 hover:bg-slate-200 font-bold text-slate-700"
                >+</button>
                <button
                  type="button"
                  @click="removeItem(idx)"
                  class="ml-1 w-7 h-7 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 font-bold text-xs"
                  title="Hapus barang"
                >✕</button>
              </div>
            </div>
          </div>

          <div v-else class="p-5 rounded-xl bg-slate-50 border border-dashed border-slate-300 text-center text-xs text-slate-500">
            Belum ada barang ditambahkan. Cari/ketik nama barang di atas lalu klik <b>+ Tambah Barang</b>.
          </div>
        </div>
      </div>

      <!-- LANGKAH 3: FOTO BUKTI RESI & FOTO BARANG-BARANG (DOKUMENTASI TERAKHIR SEBELUM SIMPAN) -->
      <div class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
        <div class="px-4 sm:px-5 py-3.5 bg-slate-50 border-b border-slate-200">
          <h2 class="text-xs sm:text-sm font-extrabold text-slate-900">
            3. Ambil Bukti Foto Resi &amp; Foto Barang-Barang
          </h2>
          <p class="text-[11px] text-slate-500">
            Gunakan <b>Kamera HP (HD+Flash)</b> untuk hasil paling jernih &amp; flash penuh di Android/iPhone. Foto otomatis dikompres agar ringan.
          </p>
        </div>

        <div class="p-4 sm:p-5 grid grid-cols-1 md:grid-cols-2 gap-4">
          <!-- SLOT 1: FOTO RESI -->
          <div class="rounded-2xl border border-slate-200 p-3.5 space-y-3 bg-slate-50/50">
            <div class="flex items-center justify-between">
              <div class="text-xs font-extrabold text-slate-800">🧾 Foto 1: Foto Resi</div>
              <span v-if="fotoResiSizeKb" class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700">
                ✓ {{ fotoResiSizeKb }} KB
              </span>
            </div>

            <!-- Preview Foto Resi -->
            <div v-if="fotoResiPreview" class="relative rounded-xl overflow-hidden border border-slate-200 bg-black aspect-[4/3]">
              <img :src="fotoResiPreview" alt="Preview Foto Resi" class="w-full h-full object-contain cursor-pointer" @click="lightboxUrl = fotoResiPreview" />
              <button
                type="button"
                @click="clearPhoto('resi')"
                class="absolute top-2 right-2 px-2.5 py-1 rounded-lg bg-rose-600/90 text-white text-[10px] font-bold shadow"
              >
                Hapus
              </button>
            </div>
            <div v-else class="rounded-xl border-2 border-dashed border-slate-300 bg-white aspect-[4/3] flex flex-col items-center justify-center text-slate-400 text-xs gap-1 p-4 text-center">
              <span class="text-2xl">🧾</span>
              <span class="font-semibold text-slate-500">Belum ada Foto Resi</span>
            </div>

            <!-- Tombol Ambil Foto Resi -->
            <div class="grid grid-cols-3 gap-1.5">
              <label class="py-2 px-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-[11px] font-bold text-center cursor-pointer transition flex items-center justify-center gap-1">
                <span>📷 Kamera HP</span>
                <input type="file" accept="image/*" capture="environment" class="hidden" @change="(e) => handleNativePhoto(e, 'resi')" />
              </label>
              <button
                type="button"
                @click="openLiveCamera('resi')"
                class="py-2 px-2 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-[11px] font-bold transition"
              >
                🎥 Live Web
              </button>
              <label class="py-2 px-2 rounded-xl bg-white hover:bg-slate-100 text-slate-700 border border-slate-300 text-[11px] font-bold text-center cursor-pointer transition">
                <span>🖼️ Galeri</span>
                <input type="file" accept="image/*" class="hidden" @change="(e) => handleNativePhoto(e, 'resi')" />
              </label>
            </div>
          </div>

          <!-- SLOT 2: FOTO RESI DAN BARANG-BARANG -->
          <div class="rounded-2xl border border-slate-200 p-3.5 space-y-3 bg-slate-50/50">
            <div class="flex items-center justify-between">
              <div class="text-xs font-extrabold text-slate-800">📦 Foto 2: Foto Resi dan Barang-Barang</div>
              <span v-if="fotoBarangSizeKb" class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700">
                ✓ {{ fotoBarangSizeKb }} KB
              </span>
            </div>

            <!-- Preview Foto Resi dan Barang-Barang -->
            <div v-if="fotoBarangPreview" class="relative rounded-xl overflow-hidden border border-slate-200 bg-black aspect-[4/3]">
              <img :src="fotoBarangPreview" alt="Preview Foto Resi dan Barang-Barang" class="w-full h-full object-contain cursor-pointer" @click="lightboxUrl = fotoBarangPreview" />
              <button
                type="button"
                @click="clearPhoto('barang')"
                class="absolute top-2 right-2 px-2.5 py-1 rounded-lg bg-rose-600/90 text-white text-[10px] font-bold shadow"
              >
                Hapus
              </button>
            </div>
            <div v-else class="rounded-xl border-2 border-dashed border-slate-300 bg-white aspect-[4/3] flex flex-col items-center justify-center text-slate-400 text-xs gap-1 p-4 text-center">
              <span class="text-2xl">📦</span>
              <span class="font-semibold text-slate-500">Belum ada Foto Resi dan Barang-Barang</span>
            </div>

            <!-- Tombol Ambil Foto Barang -->
            <div class="grid grid-cols-3 gap-1.5">
              <label class="py-2 px-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-bold text-center cursor-pointer transition flex items-center justify-center gap-1">
                <span>📷 Kamera HP</span>
                <input type="file" accept="image/*" capture="environment" class="hidden" @change="(e) => handleNativePhoto(e, 'barang')" />
              </label>
              <button
                type="button"
                @click="openLiveCamera('barang')"
                class="py-2 px-2 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-[11px] font-bold transition"
              >
                🎥 Live Web
              </button>
              <label class="py-2 px-2 rounded-xl bg-white hover:bg-slate-100 text-slate-700 border border-slate-300 text-[11px] font-bold text-center cursor-pointer transition">
                <span>🖼️ Galeri</span>
                <input type="file" accept="image/*" class="hidden" @change="(e) => handleNativePhoto(e, 'barang')" />
              </label>
            </div>
          </div>
        </div>

        <!-- Submit Footer -->
        <div class="px-4 sm:px-5 py-4 bg-slate-50 border-t border-slate-200 flex flex-wrap items-center justify-between gap-3">
          <button
            type="button"
            @click="resetForm"
            class="px-4 py-2.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-600 text-xs font-bold transition"
          >
            Reset Form
          </button>

          <button
            type="submit"
            :disabled="submitting"
            class="px-6 py-3 rounded-xl bg-blue-600 hover:bg-blue-700 active:bg-blue-800 text-white text-xs sm:text-sm font-extrabold shadow-md shadow-blue-500/20 transition flex items-center gap-2 disabled:opacity-60"
          >
            <span v-if="submitting" class="w-4 h-4 border-2 border-white/40 border-t-white rounded-full animate-spin"></span>
            <span>{{ submitting ? 'Menyimpan...' : (editingId ? 'Simpan Perubahan Order' : 'Simpan Data Pengiriman') }}</span>
          </button>
        </div>
      </div>
    </form>

    <!-- ========================================================= -->
    <!-- TAB 2: RIWAYAT PENGIRIMAN & ARSIP BUKTI FOTO (PAGINATED)  -->
    <!-- ========================================================= -->
    <div v-else class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden">
      <!-- Filter Bar -->
      <div class="p-4 border-b border-slate-200 space-y-3 bg-slate-50/70">
        <div class="flex flex-col md:flex-row gap-2.5">
          <input
            v-model="filters.search"
            @input="debouncedFetchOrders"
            type="text"
            placeholder="Cari no. resi, nama penerima, kota, atau nama barang..."
            class="flex-1 px-3.5 py-2 rounded-xl border border-slate-300 bg-white text-xs sm:text-sm outline-none focus:border-blue-600"
          />

          <div class="flex flex-wrap gap-2">
            <select
              v-model="filters.marketplace"
              @change="fetchOrders(1)"
              class="px-3 py-2 rounded-xl border border-slate-300 bg-white text-xs font-semibold outline-none"
            >
              <option value="">Semua Marketplace</option>
              <option v-for="mp in marketplacePresets" :key="mp" :value="mp">{{ mp }}</option>
            </select>

            <select
              v-model="filters.ekspedisi"
              @change="fetchOrders(1)"
              class="px-3 py-2 rounded-xl border border-slate-300 bg-white text-xs font-semibold outline-none"
            >
              <option value="">Semua Ekspedisi</option>
              <option v-for="ek in ekspedisiPresets" :key="ek" :value="ek">{{ ek }}</option>
            </select>

            <input
              v-model="filters.tanggal_dari"
              @change="fetchOrders(1)"
              type="date"
              class="px-2.5 py-2 rounded-xl border border-slate-300 bg-white text-xs outline-none"
              title="Dari Tanggal"
            />
            <input
              v-model="filters.tanggal_sampai"
              @change="fetchOrders(1)"
              type="date"
              class="px-2.5 py-2 rounded-xl border border-slate-300 bg-white text-xs outline-none"
              title="Sampai Tanggal"
            />

            <button
              type="button"
              @click="downloadPdfRekap"
              :disabled="downloadingPdf"
              class="px-3.5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold shadow-xs transition flex items-center gap-1.5 disabled:opacity-60 cursor-pointer"
              title="Download PDF Rekap Barang Keluar (default hari ini, atau sesuai filter tanggal)"
            >
              <span v-if="downloadingPdf" class="w-3.5 h-3.5 border-2 border-white/40 border-t-white rounded-full animate-spin"></span>
              <span>📄 {{ (filters.tanggal_dari || filters.tanggal_sampai) ? 'Download PDF Rekap' : 'Download PDF Hari Ini' }}</span>
            </button>

            <button
              type="button"
              @click="downloadExcel"
              class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs transition cursor-pointer"
            >
              📥 Export Excel
            </button>
          </div>
        </div>
      </div>

      <!-- Loading -->
      <div v-if="loadingOrders" class="p-10 text-center text-xs text-slate-500">
        Memuat data pengiriman...
      </div>

      <!-- Empty -->
      <div v-else-if="orders.length === 0" class="p-10 text-center space-y-2">
        <div class="text-3xl">📦</div>
        <div class="text-sm font-bold text-slate-700">Belum ada data pengiriman ditemukan.</div>
        <button type="button" @click="activeTab = 'input'" class="mt-2 px-4 py-2 rounded-xl bg-blue-600 text-white text-xs font-bold">
          + Input Pengiriman Pertama
        </button>
      </div>

      <!-- List Cards (Mobile & Desktop friendly!) -->
      <div v-else class="divide-y divide-slate-200">
        <div v-for="order in orders" :key="order.id" class="p-4 hover:bg-slate-50/70 transition flex flex-col lg:flex-row lg:items-start justify-between gap-4">
          <!-- Kiri: Info Pembeli & Barang -->
          <div class="flex-1 min-w-0 space-y-2">
            <div class="flex flex-wrap items-center gap-2">
              <span class="font-mono text-xs font-extrabold px-2.5 py-1 rounded-lg bg-slate-900 text-white">
                {{ order.no_resi }}
              </span>
              <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-orange-100 text-orange-800 border border-orange-200">
                {{ order.marketplace }}
              </span>
              <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-blue-100 text-blue-800 border border-blue-200">
                {{ order.ekspedisi }}
              </span>
              <span class="text-[11px] font-semibold text-slate-500">
                {{ formatDate(order.tanggal) }}
              </span>
            </div>

            <div class="text-xs sm:text-sm text-slate-800">
              <span class="font-extrabold">{{ order.nama_penerima }}</span>
              <span class="text-slate-400 mx-1">•</span>
              <span class="font-bold text-blue-700">{{ order.kota }}</span>
              <span v-if="order.alamat" class="text-xs text-slate-500 block mt-0.5">{{ order.alamat }}</span>
            </div>

            <!-- Daftar Barang -->
            <div class="flex flex-wrap gap-1.5 pt-0.5">
              <span
                v-for="it in order.items"
                :key="it.id"
                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-100 text-slate-800 text-[11px] font-semibold border border-slate-200"
              >
                <span>{{ it.nama_barang }}</span>
                <span class="font-extrabold text-blue-700">×{{ it.jumlah }}</span>
              </span>
            </div>

            <div v-if="order.catatan" class="text-[11px] text-slate-500 italic">
              Catatan: {{ order.catatan }}
            </div>

            <div v-if="order.nama_packer || order.nama_penginput" class="flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] text-slate-500 pt-0.5">
              <span v-if="order.nama_packer">🧑‍🏭 Packer: <strong class="text-slate-700">{{ order.nama_packer }}</strong></span>
              <span v-if="order.nama_penginput">💻 Input: <strong class="text-slate-700">{{ order.nama_penginput }}</strong></span>
            </div>
          </div>

          <!-- Kanan: Thumbnail Foto (Resi, Barang, Selfie Verifikasi Harian) + Aksi -->
          <div class="flex items-center justify-between lg:justify-end gap-3 shrink-0">
            <div class="flex items-center gap-2">
              <div v-if="order.foto_resi_url" class="text-center">
                <img
                  :src="order.foto_resi_url"
                  alt="Foto Resi"
                  @click="lightboxUrl = order.foto_resi_url"
                  class="w-16 h-16 rounded-xl object-cover border border-slate-300 cursor-pointer hover:opacity-80 shadow-2xs"
                />
                <div class="text-[9px] font-bold text-slate-500 mt-0.5">Foto Resi</div>
              </div>
              <div v-if="order.foto_barang_url" class="text-center">
                <img
                  :src="order.foto_barang_url"
                  alt="Foto Resi dan Barang-Barang"
                  @click="lightboxUrl = order.foto_barang_url"
                  class="w-16 h-16 rounded-xl object-cover border border-slate-300 cursor-pointer hover:opacity-80 shadow-2xs"
                />
                <div class="text-[9px] font-bold text-slate-500 mt-0.5">Resi &amp; Barang</div>
              </div>
            </div>

            <div class="flex flex-col gap-1.5">
              <button
                type="button"
                @click="startEdit(order)"
                class="px-3 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 text-[11px] font-bold transition"
              >
                Edit
              </button>
              <button
                type="button"
                @click="deleteOrder(order)"
                class="px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-[11px] font-bold transition"
              >
                Hapus
              </button>
            </div>
          </div>
        </div>
      </div>

      <!-- Pagination -->
      <div v-if="meta.last_page > 1" class="px-4 py-3 bg-slate-50 border-t border-slate-200 flex items-center justify-between text-xs">
        <span class="text-slate-500 font-semibold">
          Halaman {{ meta.current_page }} dari {{ meta.last_page }} (Total {{ meta.total }} paket)
        </span>
        <div class="flex items-center gap-1.5">
          <button
            type="button"
            :disabled="meta.current_page <= 1"
            @click="fetchOrders(meta.current_page - 1)"
            class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white font-bold disabled:opacity-40"
          >
            ‹ Sebelumnya
          </button>
          <button
            type="button"
            :disabled="meta.current_page >= meta.last_page"
            @click="fetchOrders(meta.current_page + 1)"
            class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white font-bold disabled:opacity-40"
          >
            Berikutnya ›
          </button>
        </div>
      </div>
    </div>

    <!-- Modal Barcode Scanner -->
    <BarcodeScannerModal
      :open="showBarcodeModal"
      @close="showBarcodeModal = false"
      @scanned="onBarcodeScanned"
    />

    <!-- Modal Live Kamera HD + Senter (Belakang untuk Resi/Barang, Depan untuk Selfie Gudang) -->
    <LiveCameraModal
      :open="showLiveCamera"
      :title="liveCameraTitle"
      :facing-mode="liveCameraTarget === 'selfie' ? 'user' : 'environment'"
      @close="showLiveCamera = false"
      @captured="onLivePhotoCaptured"
    />

    <!-- Lightbox Preview Zoom Foto -->
    <div
      v-if="lightboxUrl"
      @click="lightboxUrl = ''"
      class="fixed inset-0 z-50 bg-black/90 flex items-center justify-center p-4 cursor-zoom-out"
    >
      <img :src="lightboxUrl" alt="Zoom Foto" class="max-w-full max-h-[90vh] rounded-xl shadow-2xl object-contain" />
      <button
        type="button"
        @click.stop="lightboxUrl = ''"
        class="absolute top-4 right-4 w-10 h-10 rounded-full bg-white/20 hover:bg-white/30 text-white font-bold text-lg"
      >
        ✕
      </button>
    </div>
  </div>
</template>

<script setup>
import { ref, reactive, computed, onMounted, onBeforeUnmount } from 'vue';
import api from '../services/api';
import BarcodeScannerModal from '../components/BarcodeScannerModal.vue';
import LiveCameraModal from '../components/LiveCameraModal.vue';
import { compressImage, detectCourierFromResi } from '../utils/imageHelper';

const activeTab = ref('input');
const editingId = ref(null);
const submitting = ref(false);
const loadingOrders = ref(false);
const downloadingPdf = ref(false);

const toast = reactive({ message: '', type: 'success' });
const showToast = (message, type = 'success') => {
  toast.message = message;
  toast.type = type;
  setTimeout(() => {
    if (toast.message === message) toast.message = '';
  }, 5000);
};

// Presets cepat
const marketplacePresets = ['Shopee', 'SPX Instant', 'Tokopedia', 'TikTok Shop', 'Lazada', 'Web/WhatsApp'];
const ekspedisiPresets = ['SPX', 'J&T', 'JNE', 'SiCepat', 'AnterAja', 'ID Express', 'Ninja'];

// Pencarian Kota/Kabupaten & Kecamatan (sumber: emsifa/api-wilayah-indonesia)
const wilayahOptions = ref([]);
const showWilayahDropdown = ref(false);
const loadingWilayah = ref(false);
let wilayahTimer = null;

const fetchWilayah = async (keyword = '') => {
  loadingWilayah.value = true;
  try {
    const res = await api.get('/marketplace-orders/wilayah', {
      params: { q: keyword.trim() || undefined, limit: 35 },
    });
    wilayahOptions.value = res.data.data || [];
  } catch (e) {
    wilayahOptions.value = [];
  } finally {
    loadingWilayah.value = false;
  }
};

const onWilayahFocus = () => {
  showWilayahDropdown.value = true;
  fetchWilayah(form.kota || '');
};

const onWilayahInput = () => {
  showWilayahDropdown.value = true;
  clearTimeout(wilayahTimer);
  wilayahTimer = setTimeout(() => {
    fetchWilayah(form.kota || '');
  }, 180);
};

const selectWilayahOption = (item) => {
  form.kota = item.label;
  showWilayahDropdown.value = false;
};

const closeWilayahDropdownDelayed = () => {
  setTimeout(() => {
    showWilayahDropdown.value = false;
  }, 160);
};

// Autocomplete Nama Penerima dari riwayat input sebelumnya
const recipientOptions = ref([]);
const showRecipientDropdown = ref(false);
let recipientTimer = null;

const fetchRecipients = async (keyword = '') => {
  const q = keyword.trim();
  if (!q) {
    recipientOptions.value = [];
    showRecipientDropdown.value = false;
    return;
  }
  try {
    const res = await api.get('/marketplace-orders/recipients', {
      params: { q, limit: 20 },
    });
    recipientOptions.value = res.data.data || [];
    showRecipientDropdown.value = recipientOptions.value.length > 0;
  } catch (e) {
    recipientOptions.value = [];
  }
};

const onRecipientFocus = () => {
  if ((form.nama_penerima || '').trim().length > 0) {
    fetchRecipients(form.nama_penerima);
  }
};

const onRecipientInput = () => {
  const q = (form.nama_penerima || '').trim();
  clearTimeout(recipientTimer);
  if (!q) {
    recipientOptions.value = [];
    showRecipientDropdown.value = false;
    return;
  }
  recipientTimer = setTimeout(() => {
    fetchRecipients(q);
  }, 150);
};

const selectRecipientOption = (rec) => {
  form.nama_penerima = rec.nama_penerima;
  if (!form.kota.trim() && rec.kota) {
    form.kota = rec.kota;
  }
  if (!form.alamat.trim() && rec.alamat) {
    form.alamat = rec.alamat;
  }
  showRecipientDropdown.value = false;
};

const closeRecipientDropdownDelayed = () => {
  setTimeout(() => {
    showRecipientDropdown.value = false;
  }, 160);
};

// Master produk (read-only untuk dropdown nama barang)
const products = ref([]);
const productSearch = ref('');
const selectedProductId = ref(null);
const inputQty = ref(1);
const showProductDropdown = ref(false);

const filteredProducts = computed(() => {
  const q = productSearch.value.trim().toLowerCase();
  if (!q) return products.value.slice(0, 30);
  return products.value.filter((p) => p.nama_barang.toLowerCase().includes(q)).slice(0, 30);
});

const todayStr = () => {
  const now = new Date();
  const y = now.getFullYear();
  const m = String(now.getMonth() + 1).padStart(2, '0');
  const d = String(now.getDate()).padStart(2, '0');
  return `${y}-${m}-${d}`;
};

// State Verifikasi Harian (Packer, Penginput Data, Foto Selfie Nuansa Gudang — reset otomatis besok)
const todayDate = ref(todayStr());
const verificationCardRef = ref(null);
const dailyVerification = reactive({
  id: null,
  tanggal: todayDate.value,
  nama_packer: '',
  nama_penginput: '',
  foto_selfie_url: '',
  waktu_verifikasi: '',
});
const dailyVerified = ref(false);
const editingVerification = ref(false);
const savingVerification = ref(false);
const verifForm = reactive({
  nama_packer: '',
  nama_penginput: '',
});
const fotoSelfieFile = ref(null);
const fotoSelfiePreview = ref('');
const fotoSelfieSizeKb = ref(0);
const verificationsByDate = ref({});

const form = reactive({
  tanggal: todayDate.value,
  nama_penerima: '',
  kota: '',
  alamat: '',
  marketplace: 'Shopee',
  ekspedisi: 'SPX',
  no_resi: '',
  catatan: '',
  items: [],
});

const totalFormQty = computed(() =>
  form.items.reduce((sum, it) => sum + (parseInt(it.jumlah, 10) || 0), 0)
);

// State 2 foto terpisah
const fotoResiFile = ref(null);
const fotoResiPreview = ref('');
const fotoResiSizeKb = ref(0);

const fotoBarangFile = ref(null);
const fotoBarangPreview = ref('');
const fotoBarangSizeKb = ref(0);

// Modals
const showBarcodeModal = ref(false);
const showLiveCamera = ref(false);
const liveCameraTarget = ref('resi');
const liveCameraTitle = computed(() => {
  if (liveCameraTarget.value === 'selfie') return 'Live Kamera — Foto Selfie Nuansa Gudang';
  if (liveCameraTarget.value === 'resi') return 'Live Kamera — Foto Resi';
  return 'Live Kamera — Foto Resi dan Barang-Barang';
});
const lightboxUrl = ref('');
const duplicateWarning = ref('');

// Riwayat & Stats
const orders = ref([]);
const meta = reactive({ current_page: 1, last_page: 1, per_page: 20, total: 0 });
const stats = reactive({ hari_ini_paket: 0, hari_ini_pcs: 0, total_paket: 0, total_pcs: 0 });
const filters = reactive({
  search: '',
  marketplace: '',
  ekspedisi: '',
  tanggal_dari: '',
  tanggal_sampai: '',
});

const loadProducts = async () => {
  try {
    const res = await api.get('/marketplace-orders/products');
    products.value = res.data.data || [];
  } catch (e) {
    // Ignore
  }
};

const selectProductOption = (prod) => {
  selectedProductId.value = prod.id;
  productSearch.value = prod.nama_barang;
  showProductDropdown.value = false;
};

const closeProductDropdownDelayed = () => {
  setTimeout(() => {
    showProductDropdown.value = false;
  }, 150);
};

const addItemToList = () => {
  const name = productSearch.value.trim();
  const qty = parseInt(inputQty.value, 10) || 1;
  if (!name) {
    showToast('Ketik atau pilih nama barang terlebih dahulu.', 'error');
    return;
  }

  // Jika nama produk yang sama sudah ada di list, tambahkan jumlahnya
  const existing = form.items.find((it) => it.nama_barang.toLowerCase() === name.toLowerCase());
  if (existing) {
    existing.jumlah += qty;
  } else {
    const matched = products.value.find((p) => p.nama_barang.toLowerCase() === name.toLowerCase());
    form.items.push({
      barang_id: selectedProductId.value || matched?.id || null,
      nama_barang: matched ? matched.nama_barang : name,
      jumlah: qty,
      checked: true,
    });
  }

  productSearch.value = '';
  selectedProductId.value = null;
  inputQty.value = 1;
  showProductDropdown.value = false;
};

const removeItem = (idx) => {
  form.items.splice(idx, 1);
};

// Foto via Kamera Bawaan HP / Galeri -> Kompres otomatis
const handleNativePhoto = async (event, target) => {
  const file = event.target.files?.[0];
  event.target.value = '';
  if (!file) return;

  try {
    const compressed = await compressImage(file, 1400, 0.82);
    applyCapturedPhoto(target, compressed);
  } catch (err) {
    showToast(err.message || 'Gagal memproses foto.', 'error');
  }
};

const openLiveCamera = (target) => {
  liveCameraTarget.value = target;
  showLiveCamera.value = true;
};

const onLivePhotoCaptured = (compressed) => {
  showLiveCamera.value = false;
  applyCapturedPhoto(liveCameraTarget.value, compressed);
};

const applyCapturedPhoto = (target, compressed) => {
  if (target === 'selfie') {
    fotoSelfieFile.value = compressed.file;
    fotoSelfiePreview.value = compressed.previewUrl;
    fotoSelfieSizeKb.value = compressed.sizeKb;
  } else if (target === 'resi') {
    fotoResiFile.value = compressed.file;
    fotoResiPreview.value = compressed.previewUrl;
    fotoResiSizeKb.value = compressed.sizeKb;
  } else {
    fotoBarangFile.value = compressed.file;
    fotoBarangPreview.value = compressed.previewUrl;
    fotoBarangSizeKb.value = compressed.sizeKb;
  }
};

const clearPhoto = (target) => {
  if (target === 'selfie') {
    fotoSelfieFile.value = null;
    fotoSelfiePreview.value = '';
    fotoSelfieSizeKb.value = 0;
  } else if (target === 'resi') {
    fotoResiFile.value = null;
    fotoResiPreview.value = '';
    fotoResiSizeKb.value = 0;
  } else {
    fotoBarangFile.value = null;
    fotoBarangPreview.value = '';
    fotoBarangSizeKb.value = 0;
  }
};

const loadDailyVerification = async (tanggal = todayDate.value) => {
  try {
    const res = await api.get('/marketplace-orders/daily-verification', {
      params: { tanggal },
    });
    const d = res.data.data;
    if (d && res.data.verified) {
      dailyVerification.id = d.id;
      dailyVerification.tanggal = (d.tanggal || tanggal).slice(0, 10);
      dailyVerification.nama_packer = d.nama_packer || '';
      dailyVerification.nama_penginput = d.nama_penginput || '';
      dailyVerification.foto_selfie_url = d.foto_selfie_url || '';
      dailyVerification.waktu_verifikasi = d.waktu_verifikasi || '';
      dailyVerified.value = true;
      editingVerification.value = false;
    } else {
      dailyVerification.id = null;
      dailyVerification.tanggal = tanggal;
      dailyVerification.nama_packer = '';
      dailyVerification.nama_penginput = '';
      dailyVerification.foto_selfie_url = '';
      dailyVerification.waktu_verifikasi = '';
      dailyVerified.value = false;
      verifForm.nama_packer = '';
      verifForm.nama_penginput = '';
      clearPhoto('selfie');
    }
  } catch (e) {
    // Ignore
  }
};

const startEditVerification = () => {
  verifForm.nama_packer = dailyVerification.nama_packer || '';
  verifForm.nama_penginput = dailyVerification.nama_penginput || '';
  fotoSelfieFile.value = null;
  fotoSelfiePreview.value = dailyVerification.foto_selfie_url || '';
  fotoSelfieSizeKb.value = 0;
  editingVerification.value = true;
};

const saveDailyVerification = async () => {
  if (!verifForm.nama_packer.trim()) {
    showToast('Nama Packer wajib diisi.', 'error');
    return;
  }
  if (!verifForm.nama_penginput.trim()) {
    showToast('Nama Penginput Data wajib diisi.', 'error');
    return;
  }
  if (!fotoSelfieFile.value && !fotoSelfiePreview.value) {
    showToast('Foto selfie nuansa gudang wajib diambil untuk verifikasi hari ini.', 'error');
    return;
  }

  savingVerification.value = true;
  try {
    const fd = new FormData();
    fd.append('tanggal', todayDate.value);
    fd.append('nama_packer', verifForm.nama_packer.trim());
    fd.append('nama_penginput', verifForm.nama_penginput.trim());
    if (fotoSelfieFile.value) {
      fd.append('foto_selfie', fotoSelfieFile.value);
    }

    const res = await api.post('/marketplace-orders/daily-verification', fd, {
      headers: { 'Content-Type': 'multipart/form-data' },
    });

    const d = res.data.data;
    if (d) {
      dailyVerification.id = d.id;
      dailyVerification.tanggal = (d.tanggal || todayDate.value).slice(0, 10);
      dailyVerification.nama_packer = d.nama_packer || '';
      dailyVerification.nama_penginput = d.nama_penginput || '';
      dailyVerification.foto_selfie_url = d.foto_selfie_url || '';
      dailyVerification.waktu_verifikasi = d.waktu_verifikasi || '';
      dailyVerified.value = true;
      editingVerification.value = false;
      verificationsByDate.value = {
        ...verificationsByDate.value,
        [dailyVerification.tanggal]: d,
      };
    }

    showToast(res.data.message || 'Verifikasi petugas packing hari ini berhasil disimpan!', 'success');
  } catch (err) {
    showToast(err.response?.data?.message || 'Gagal menyimpan verifikasi harian.', 'error');
  } finally {
    savingVerification.value = false;
  }
};

const syncDateRollover = async () => {
  const current = todayStr();
  if (current !== todayDate.value) {
    todayDate.value = current;
    if (!editingId.value) {
      form.tanggal = current;
    }
    await loadDailyVerification(current);
  }
};

const getOrderSelfieUrl = (order) => {
  const d = (order.tanggal || '').slice(0, 10);
  return verificationsByDate.value?.[d]?.foto_selfie_url || '';
};

// Barcode Resi Scanned!
const onBarcodeScanned = async (code) => {
  showBarcodeModal.value = false;
  form.no_resi = code;

  // Auto-deteksi ekspedisi & marketplace dari awalan resi
  const detected = detectCourierFromResi(code);
  if (detected.ekspedisi) form.ekspedisi = detected.ekspedisi;
  if (detected.marketplace) form.marketplace = detected.marketplace;

  showToast(`Barcode resi berhasil dibaca: ${code}`, 'success');
  await checkDuplicateResi();
};

const checkDuplicateResi = async () => {
  duplicateWarning.value = '';
  const resi = form.no_resi.trim();
  if (!resi) return;

  try {
    const res = await api.get('/marketplace-orders/check-resi', {
      params: { no_resi: resi, ignore_id: editingId.value || undefined },
    });
    if (res.data.exists && res.data.existing) {
      const ex = res.data.existing;
      duplicateWarning.value = `Resi '${ex.no_resi}' sudah pernah tercatat a.n. ${ex.nama_penerima} (${ex.kota}) pada ${formatDate(ex.tanggal)}!`;
    }
  } catch (e) {
    // Ignore
  }
};

const resetForm = () => {
  editingId.value = null;
  form.tanggal = todayStr();
  form.nama_penerima = '';
  form.kota = '';
  form.alamat = '';
  form.marketplace = 'Shopee';
  form.ekspedisi = 'SPX';
  form.no_resi = '';
  form.catatan = '';
  form.items = [];
  duplicateWarning.value = '';
  clearPhoto('resi');
  clearPhoto('barang');
};

const submitOrder = async () => {
  await syncDateRollover();

  if (!editingId.value && !dailyVerified.value) {
    showToast('Harap lengkapi Verifikasi Petugas Hari Ini (Nama Packer, Nama Penginput Data, & Foto Selfie Gudang) terlebih dahulu!', 'error');
    verificationCardRef.value?.scrollIntoView({ behavior: 'smooth', block: 'center' });
    return;
  }

  if (form.items.length === 0) {
    showToast('Minimal tambahkan 1 barang pesanan terlebih dahulu.', 'error');
    return;
  }

  submitting.value = true;
  try {
    const fd = new FormData();
    fd.append('tanggal', form.tanggal);
    fd.append('nama_penerima', form.nama_penerima.trim());
    fd.append('kota', form.kota.trim());
    fd.append('alamat', form.alamat.trim());
    fd.append('marketplace', form.marketplace.trim());
    fd.append('ekspedisi', form.ekspedisi.trim());
    fd.append('no_resi', form.no_resi.trim());
    fd.append('catatan', form.catatan.trim());
    if (dailyVerification.nama_packer) {
      fd.append('nama_packer', dailyVerification.nama_packer);
    }
    if (dailyVerification.nama_penginput) {
      fd.append('nama_penginput', dailyVerification.nama_penginput);
    }
    fd.append(
      'items',
      JSON.stringify(
        form.items.map((it) => ({
          barang_id: it.barang_id || null,
          nama_barang: it.nama_barang,
          jumlah: parseInt(it.jumlah, 10) || 1,
        }))
      )
    );

    if (fotoResiFile.value) fd.append('foto_resi', fotoResiFile.value);
    if (fotoBarangFile.value) fd.append('foto_barang', fotoBarangFile.value);

    const url = editingId.value ? `/marketplace-orders/${editingId.value}` : '/marketplace-orders';
    const res = await api.post(url, fd, {
      headers: { 'Content-Type': 'multipart/form-data' },
    });

    showToast(res.data.message || 'Data berhasil disimpan!', 'success');
    resetForm();
    await fetchOrders(1);
  } catch (err) {
    const data = err.response?.data;
    if (data?.code === 'DUPLICATE_RESI') {
      duplicateWarning.value = data.message;
      showToast(data.message, 'error');
    } else {
      showToast(data?.message || 'Gagal menyimpan data pengiriman.', 'error');
    }
  } finally {
    submitting.value = false;
  }
};

// Fetch Riwayat Orders
const fetchOrders = async (page = 1) => {
  loadingOrders.value = true;
  try {
    const res = await api.get('/marketplace-orders', {
      params: {
        page,
        per_page: 20,
        search: filters.search || undefined,
        marketplace: filters.marketplace || undefined,
        ekspedisi: filters.ekspedisi || undefined,
        tanggal_dari: filters.tanggal_dari || undefined,
        tanggal_sampai: filters.tanggal_sampai || undefined,
      },
    });
    orders.value = res.data.data || [];
    Object.assign(meta, res.data.meta || {});
    Object.assign(stats, res.data.stats || {});
    if (res.data.verifications_by_date) {
      verificationsByDate.value = {
        ...verificationsByDate.value,
        ...res.data.verifications_by_date,
      };
    }
  } catch (e) {
    showToast('Gagal memuat riwayat pengiriman.', 'error');
  } finally {
    loadingOrders.value = false;
  }
};

let searchTimer = null;
const debouncedFetchOrders = () => {
  clearTimeout(searchTimer);
  searchTimer = setTimeout(() => fetchOrders(1), 300);
};

const switchToHistory = () => {
  activeTab.value = 'riwayat';
  fetchOrders(1);
};

const startEdit = (order) => {
  editingId.value = order.id;
  form.tanggal = (order.tanggal || '').slice(0, 10) || todayStr();
  form.nama_penerima = order.nama_penerima || '';
  form.kota = order.kota || '';
  form.alamat = order.alamat || '';
  form.marketplace = order.marketplace || 'Shopee';
  form.ekspedisi = order.ekspedisi || 'SPX';
  form.no_resi = order.no_resi || '';
  form.catatan = order.catatan || '';
  form.items = (order.items || []).map((it) => ({
    barang_id: it.barang_id,
    nama_barang: it.nama_barang,
    jumlah: it.jumlah,
    checked: true,
  }));
  fotoResiFile.value = null;
  fotoResiPreview.value = order.foto_resi_url || '';
  fotoResiSizeKb.value = 0;
  fotoBarangFile.value = null;
  fotoBarangPreview.value = order.foto_barang_url || '';
  fotoBarangSizeKb.value = 0;
  duplicateWarning.value = '';
  activeTab.value = 'input';
  window.scrollTo({ top: 0, behavior: 'smooth' });
};

const deleteOrder = async (order) => {
  if (!confirm(`Yakin ingin menghapus data pengiriman a.n. ${order.nama_penerima} (Resi: ${order.no_resi})?`)) {
    return;
  }
  try {
    const res = await api.delete(`/marketplace-orders/${order.id}`);
    showToast(res.data.message || 'Data berhasil dihapus.', 'success');
    await fetchOrders(meta.current_page);
  } catch (e) {
    showToast('Gagal menghapus data.', 'error');
  }
};

const downloadPdfRekap = async () => {
  downloadingPdf.value = true;
  try {
    const res = await api.get('/marketplace-orders/export-pdf', {
      params: {
        search: filters.search || undefined,
        marketplace: filters.marketplace || undefined,
        ekspedisi: filters.ekspedisi || undefined,
        tanggal_dari: filters.tanggal_dari || undefined,
        tanggal_sampai: filters.tanggal_sampai || undefined,
      },
      responseType: 'blob',
    });

    const dari = filters.tanggal_dari || todayStr();
    const sampai = filters.tanggal_sampai || dari;
    const filename = dari === sampai
      ? `Rekap-Barang-Keluar-MP-${dari}.pdf`
      : `Rekap-Barang-Keluar-MP-${dari}-sd-${sampai}.pdf`;

    const blob = new Blob([res.data], { type: 'application/pdf' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = filename;
    document.body.appendChild(a);
    a.click();
    a.remove();
    setTimeout(() => URL.revokeObjectURL(url), 2000);
  } catch (e) {
    showToast('Gagal mengunduh PDF rekap barang keluar.', 'error');
  } finally {
    downloadingPdf.value = false;
  }
};

const downloadExcel = async () => {
  try {
    const res = await api.get('/marketplace-orders/export', {
      params: {
        search: filters.search || undefined,
        marketplace: filters.marketplace || undefined,
        ekspedisi: filters.ekspedisi || undefined,
        tanggal_dari: filters.tanggal_dari || undefined,
        tanggal_sampai: filters.tanggal_sampai || undefined,
      },
      responseType: 'blob',
    });
    const url = URL.createObjectURL(new Blob([res.data]));
    const a = document.createElement('a');
    a.href = url;
    a.download = `Data-Marketplace-${todayStr()}.xls`;
    document.body.appendChild(a);
    a.click();
    a.remove();
    URL.revokeObjectURL(url);
  } catch (e) {
    showToast('Gagal mengunduh file Excel.', 'error');
  }
};

const formatDate = (val) => {
  if (!val) return '-';
  const d = new Date(val);
  if (isNaN(d.getTime())) return val;
  return d.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
};

const formatTimeWib = (val) => {
  if (!val) return '';
  const d = new Date(val);
  if (isNaN(d.getTime())) return '';
  return d.toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) + ' WIB';
};

onMounted(() => {
  loadDailyVerification(todayDate.value);
  loadProducts();
  fetchOrders(1);
  window.addEventListener('focus', syncDateRollover);
});

onBeforeUnmount(() => {
  window.removeEventListener('focus', syncDateRollover);
});
</script>
