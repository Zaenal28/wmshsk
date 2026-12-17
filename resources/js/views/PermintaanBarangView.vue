<template>
  <div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4">
      <div>
        <h1 class="text-2xl font-bold text-slate-800">Kelola Permintaan Barang</h1>
        <p class="text-sm text-slate-500">
          Cabang: <span class="font-semibold text-blue-600">{{ currentCabang }}</span> |
          PIC: <span class="font-semibold text-slate-700">{{ currentPic }}</span>
        </p>
      </div>
      <div class="flex flex-wrap items-center gap-2">
        <button
          v-if="!showForm"
          @click="openCreateFormWithChecklist"
          class="inline-flex items-center gap-2 px-4 py-2.5 bg-purple-600 hover:bg-purple-700 text-white font-bold text-sm rounded-xl transition-colors shadow-sm cursor-pointer"
        >
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
          </svg>
          ⚡ Tambah Input Cepat Per Kategori
        </button>
        <button
          v-if="!showForm"
          @click="openCreateForm"
          class="inline-flex items-center gap-2 px-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-semibold text-sm rounded-xl transition-colors shadow-sm cursor-pointer"
        >
          <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
          </svg>
          Buat Surat Permintaan
        </button>
        <button
          v-else
          @click="closeForm"
          class="inline-flex items-center gap-2 px-4 py-2.5 bg-slate-200 hover:bg-slate-300 text-slate-700 font-semibold text-sm rounded-xl transition-colors cursor-pointer"
        >
          ← Kembali ke Daftar Permintaan
        </button>
      </div>
    </div>

    <!-- Alert / Notification -->
    <div
      v-if="message.text"
      :class="[
        'p-4 rounded-xl text-sm flex items-center justify-between shadow-xs',
        message.type === 'success'
          ? 'bg-emerald-50 text-emerald-800 border border-emerald-200'
          : 'bg-rose-50 text-rose-800 border border-rose-200'
      ]"
    >
      <span class="font-medium">{{ message.text }}</span>
      <button @click="message.text = ''" class="text-xs font-bold underline cursor-pointer">Tutup</button>
    </div>

    <!-- Form Input Surat Permintaan Barang (Disamakan dengan /admin/kelola-permintaan/tambah) -->
    <form v-if="showForm" @submit.prevent="savePermintaan" class="space-y-6">
      <!-- BAGIAN 1: INFORMASI HEADER SURAT PERMINTAAN -->
      <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 bg-slate-50 flex items-center justify-between">
          <div>
            <h2 class="text-base font-bold text-slate-800">
              {{ isEditing ? 'Edit Surat Permintaan Barang' : 'Informasi Surat Permintaan Barang' }}
            </h2>
            <p class="text-xs text-slate-500 mt-0.5">
              Lengkapi data surat permintaan barang dari cabang (tidak mengurangi stok gudang).
            </p>
          </div>
          <span class="text-xs font-semibold text-rose-600">* Wajib diisi</span>
        </div>

        <div class="p-6 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Tanggal Permintaan *</label>
            <input
              type="date"
              v-model="formHeader.tanggal_permintaan"
              @change="onTanggalChange"
              required
              class="w-full text-sm rounded-lg border-slate-300 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 border px-3 py-2 outline-none"
            />
          </div>

          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1.5">No Surat *</label>
            <input
              type="text"
              v-model="formHeader.no_surat"
              required
              class="w-full text-sm rounded-lg border-slate-300 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 border px-3 py-2 font-mono font-semibold outline-none"
            />
          </div>

          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1.5">Cabang *</label>
            <select
              v-model="formHeader.cabang"
              required
              class="w-full text-sm rounded-lg border-slate-300 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 border px-3 py-2 font-medium bg-white outline-none"
            >
              <option v-for="c in cabangOptions" :key="c" :value="c">{{ c }}</option>
            </select>
          </div>

          <div>
            <label class="block text-xs font-semibold text-slate-700 mb-1.5">PIC (Penanggung Jawab) *</label>
            <input
              type="text"
              v-model="formHeader.pic"
              required
              class="w-full text-sm rounded-lg border-slate-300 focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 border px-3 py-2 outline-none"
            />
          </div>
        </div>
      </div>

      <!-- BAGIAN 2: FORM INPUT BARANG PERMINTAAN (OPSI A + TOMBOL CEPAT OPSI B, HANYA NAMA BARANG & JUMLAH) -->
      <div class="relative z-20 bg-white rounded-xl shadow-sm border border-slate-200 overflow-visible">
        <div class="px-6 py-4 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
          <div>
            <h3 class="text-base font-bold text-slate-800">
              Form Input Barang Permintaan (Terurut Kategori Stok Gudang Pusat)
            </h3>
            <p class="text-xs text-slate-500 mt-0.5">
              Pilih kategori &amp; nama barang serta masukkan <b>jumlah yang diminta</b> saja (tidak mengurangi stok barang), atau gunakan <b>Input Cepat Per Kategori</b>.
            </p>
          </div>

          <button
            type="button"
            @click="bukaModalChecklist"
            class="inline-flex items-center gap-2 rounded-xl bg-purple-600 hover:bg-purple-700 active:bg-purple-800 px-4 py-2.5 text-xs font-bold text-white shadow-sm transition shrink-0 cursor-pointer"
          >
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
            </svg>
            <span>⚡ Input Cepat Per Kategori</span>
          </button>
        </div>

        <div class="p-6 space-y-6">
          <div v-if="editingItemIndex >= 0" class="rounded-lg bg-amber-50 border border-amber-200 px-3.5 py-2 text-xs font-semibold text-amber-800 flex items-center justify-between">
            <span>Sedang mengedit barang: <strong>{{ formItems[editingItemIndex]?.nama_barang }}</strong></span>
            <button type="button" @click="cancelEditItem" class="underline font-bold cursor-pointer">Batal Edit</button>
          </div>

          <!-- Opsi A: Kategori -> Nama Barang (Searchable) -> Jumlah Barang -->
          <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-end">
            <!-- Kategori Barang (Terurut Baku Stok Gudang Pusat) -->
            <div class="lg:col-span-3">
              <label class="block text-sm font-semibold text-slate-700 mb-1.5">
                Kategori Barang
              </label>
              <select
                v-model="itemInput.kategori"
                class="w-full rounded-lg border border-purple-300 bg-white px-3 py-2 text-sm font-semibold text-slate-900 focus:border-purple-600 focus:ring-2 focus:ring-purple-600/20 outline-none"
              >
                <option value="">-- Semua Kategori --</option>
                <option v-for="(kat, katIdx) in kategoriList" :key="kat" :value="kat">
                  {{ katIdx + 1 }}. {{ kat }}
                </option>
              </select>
            </div>

            <!-- Nama Barang (Dropdown Searchable terfilter Kategori + Bisa Ketik Manual) -->
            <div class="lg:col-span-6 relative" ref="dropdownContainerRef">
              <label class="block text-sm font-semibold text-slate-700 mb-1.5">
                Nama Barang <span class="text-rose-600">*</span>
              </label>
              <div class="relative">
                <input
                  type="text"
                  v-model="itemInput.nama_barang"
                  @focus="dropdownOpen = true"
                  @input="onNamaBarangInput"
                  @keydown.escape="dropdownOpen = false"
                  placeholder="--Pilih atau ketik nama barang--"
                  autocomplete="off"
                  class="w-full rounded-lg border border-slate-300 bg-white pl-3.5 pr-9 py-2 text-sm text-slate-900 focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 outline-none"
                />
                <button
                  type="button"
                  @click="dropdownOpen = !dropdownOpen"
                  class="absolute inset-y-0 right-0 flex items-center pr-3 text-slate-400 hover:text-slate-600 cursor-pointer"
                >
                  <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l4-4 4 4m0 6l-4 4-4-4" />
                  </svg>
                </button>

                <div
                  v-if="dropdownOpen"
                  class="absolute z-50 mt-1 w-full max-h-72 overflow-y-auto rounded-lg bg-white shadow-2xl border border-slate-200 py-1 text-sm"
                >
                  <button
                    v-for="item in filteredKatalogItems"
                    :key="item.key"
                    type="button"
                    @click="selectKatalogItem(item)"
                    class="w-full text-left px-3.5 py-2 hover:bg-blue-50 flex items-center justify-between gap-2 transition-colors border-b border-slate-100 last:border-0 cursor-pointer"
                  >
                    <span class="font-semibold text-slate-900 truncate">{{ item.nama_barang }}</span>
                    <span class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-purple-50 text-purple-700 border border-purple-200 shrink-0">
                      {{ item.kategori }}
                    </span>
                  </button>

                  <div
                    v-if="filteredKatalogItems.length === 0"
                    class="px-3.5 py-2.5 text-xs text-slate-500 text-center"
                  >
                    Gunakan nama yang Anda ketik jika barang tidak ada di daftar.
                  </div>
                </div>
              </div>
            </div>

            <!-- Jumlah Barang -->
            <div class="lg:col-span-3">
              <label class="block text-sm font-semibold text-slate-700 mb-1.5">
                Jumlah <span class="text-rose-600">*</span>
              </label>
              <input
                type="number"
                min="1"
                v-model.number="itemInput.jumlah"
                @keydown.enter.prevent="addOrUpdateItem"
                placeholder="Jumlah..."
                class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-bold text-slate-900 focus:border-blue-600 focus:ring-2 focus:ring-blue-600/20 outline-none"
              />
            </div>
          </div>

          <!-- Tombol Reset & Tambah ke Tabel -->
          <div class="flex items-center justify-end gap-2">
            <button
              type="button"
              @click="resetItemInput"
              class="rounded-lg bg-slate-200 hover:bg-slate-300 px-4 py-2 text-xs font-semibold text-slate-700 transition cursor-pointer"
            >
              Reset
            </button>
            <button
              type="button"
              @click="addOrUpdateItem"
              :class="[
                'rounded-lg px-5 py-2 text-xs font-bold text-white shadow-sm transition cursor-pointer',
                editingItemIndex >= 0 ? 'bg-amber-600 hover:bg-amber-700' : 'bg-blue-600 hover:bg-blue-700'
              ]"
            >
              {{ editingItemIndex >= 0 ? 'Update Item' : '+ Tambah ke Tabel' }}
            </button>
          </div>

          <!-- BAGIAN 3: TABEL BARANG PERMINTAAN (TERURUT & BERKELOMPOK PER KATEGORI STOK GUDANG PUSAT) -->
          <div class="mt-4">
            <div class="flex items-center justify-between mb-2">
              <h4 class="text-sm font-bold text-slate-800">
                Tabel Barang Permintaan ({{ formItems.length }} Item)
              </h4>
              <span class="text-[11px] text-slate-500">
                Otomatis terurut sesuai urutan kategori Stok Gudang Pusat (kategori kosong dilewati)
              </span>
            </div>

            <div class="overflow-x-auto border border-slate-200 rounded-lg">
              <table class="w-full text-left border-collapse text-sm">
                <thead>
                  <tr class="bg-slate-50 border-b border-slate-200 text-xs font-bold uppercase text-slate-700">
                    <th class="py-2.5 px-4 border-r border-slate-200 w-16 text-center">No</th>
                    <th class="py-2.5 px-4 border-r border-slate-200">Nama Barang</th>
                    <th class="py-2.5 px-4 border-r border-slate-200 text-right w-36">Jumlah Barang</th>
                    <th class="py-2.5 px-4 text-center w-36">Aksi</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                  <tr v-if="formItems.length === 0">
                    <td colspan="4" class="py-8 px-4 text-center text-xs text-slate-400 italic">
                      Belum ada barang permintaan yang ditambahkan. Pilih barang di atas atau gunakan tombol <strong>⚡ Input Cepat Per Kategori</strong>.
                    </td>
                  </tr>

                  <template v-for="group in groupedFormItems" :key="group.kategori">
                    <tr class="bg-purple-50/90 border-y border-purple-200">
                      <td colspan="4" class="py-2 px-4 text-xs font-extrabold uppercase tracking-wide text-purple-900">
                        ✦ {{ group.kategori }} ({{ group.items.length }} Barang)
                      </td>
                    </tr>
                    <tr
                      v-for="row in group.items"
                      :key="row._index"
                      :class="editingItemIndex === row._index ? 'bg-amber-50' : 'hover:bg-slate-50'"
                    >
                      <td class="py-2.5 px-4 border-r border-slate-200 text-center font-mono text-xs text-slate-500">
                        {{ row._rowNum }}
                      </td>
                      <td class="py-2.5 px-4 border-r border-slate-200 font-semibold text-slate-800">
                        {{ row.nama_barang }}
                      </td>
                      <td class="py-2.5 px-4 border-r border-slate-200 text-right font-bold text-blue-600 tabular-nums">
                        {{ Number(row.jumlah).toLocaleString('id-ID') }} pcs
                      </td>
                      <td class="py-2.5 px-4 text-center space-x-1.5 whitespace-nowrap">
                        <button
                          type="button"
                          @click="editItemRow(row._index)"
                          class="text-blue-600 hover:text-blue-800 font-semibold text-xs px-2.5 py-1 rounded-md bg-blue-50 hover:bg-blue-100 cursor-pointer"
                        >
                          Edit
                        </button>
                        <button
                          type="button"
                          @click="removeItemRow(row._index)"
                          class="text-rose-600 hover:text-rose-800 font-semibold text-xs px-2.5 py-1 rounded-md bg-rose-50 hover:bg-rose-100 cursor-pointer"
                        >
                          Hapus
                        </button>
                      </td>
                    </tr>
                  </template>
                </tbody>
                <tfoot v-if="formItems.length > 0" class="bg-slate-50 border-t-2 border-slate-200 font-bold text-slate-800">
                  <tr>
                    <td colspan="2" class="py-2.5 px-4 text-right uppercase text-xs">Total Jumlah Barang Diminta:</td>
                    <td class="py-2.5 px-4 text-right text-sm text-blue-700 tabular-nums">
                      {{ totalItemJumlah.toLocaleString('id-ID') }} pcs
                    </td>
                    <td></td>
                  </tr>
                </tfoot>
              </table>
            </div>
          </div>

          <!-- Submit & Actions -->
          <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-200">
            <button
              type="button"
              @click="closeForm"
              class="px-4 py-2.5 border border-slate-300 text-slate-700 font-semibold text-sm rounded-xl hover:bg-slate-50 transition-colors cursor-pointer"
            >
              Batal
            </button>
            <button
              type="submit"
              :disabled="submitting || formItems.length === 0"
              class="px-6 py-2.5 bg-blue-600 hover:bg-blue-700 disabled:opacity-50 text-white font-bold text-sm rounded-xl transition-colors flex items-center gap-2 shadow-sm cursor-pointer"
            >
              <svg v-if="submitting" class="animate-spin w-4 h-4 text-white" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
              </svg>
              {{ isEditing ? 'Simpan Perubahan Permintaan' : 'Simpan Surat Permintaan' }}
            </button>
          </div>
        </div>
      </div>
    </form>

    <!-- MODAL OPSI B: INPUT CEPAT PER KATEGORI (CHECKLIST HANYA NAMA BARANG & JUMLAH) -->
    <div
      v-if="showModalChecklist"
      class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 backdrop-blur-xs p-4"
    >
      <div class="w-full max-w-4xl max-h-[90vh] bg-white rounded-2xl shadow-2xl border border-slate-200 flex flex-col overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-200 bg-purple-50 flex items-center justify-between gap-3">
          <div>
            <h3 class="text-base font-extrabold text-purple-950">
              ⚡ Input Cepat Per Kategori (Stok Gudang Pusat)
            </h3>
            <p class="text-xs text-purple-800 mt-0.5">
              Isi <strong>Jumlah Diminta</strong> pada barang yang dibutuhkan saja (kosongkan yang tidak diminta). Hasil akan otomatis diurutkan per kategori &amp; tidak mengurangi stok.
            </p>
          </div>
          <button
            type="button"
            @click="showModalChecklist = false"
            class="text-slate-500 hover:text-slate-800 font-bold text-lg px-2 cursor-pointer"
          >
            ✕
          </button>
        </div>

        <!-- Filter Bar Modal -->
        <div class="px-6 py-3 border-b border-slate-200 bg-slate-50 grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <select
              v-model="checklistKategori"
              class="w-full rounded-lg border border-purple-300 bg-white px-3 py-2 text-xs font-semibold text-slate-800 outline-none"
            >
              <option value="">-- Tampilkan Semua Kategori ({{ kategoriList.length }} Kategori) --</option>
              <option v-for="(kat, idx) in kategoriList" :key="kat" :value="kat">
                {{ idx + 1 }}. {{ kat }}
              </option>
            </select>
          </div>
          <div>
            <input
              type="text"
              v-model="checklistSearch"
              placeholder="Cari nama barang di daftar checklist..."
              class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 outline-none"
            />
          </div>
        </div>

        <!-- Body Scrollable Checklist -->
        <div class="flex-1 overflow-y-auto p-5 space-y-4">
          <div v-if="checklistGroups.length === 0" class="py-10 text-center text-sm text-slate-400">
            Tidak ada produk yang cocok dengan filter pencarian.
          </div>

          <div
            v-for="grp in checklistGroups"
            :key="grp.kategori"
            class="border border-slate-200 rounded-xl overflow-hidden"
          >
            <div class="bg-purple-50 px-4 py-2 border-b border-purple-200 flex items-center justify-between">
              <span class="text-xs font-extrabold uppercase tracking-wide text-purple-900">
                ✦ {{ grp.kategori }}
              </span>
              <span class="text-[11px] font-semibold text-purple-700">{{ grp.items.length }} Produk</span>
            </div>

            <div class="divide-y divide-slate-100">
              <div
                v-for="prod in grp.items"
                :key="prod.key"
                :class="[
                  'px-4 py-2 flex items-center justify-between gap-4 transition-colors',
                  checklistQty[prod.key] > 0 ? 'bg-blue-50/70' : 'hover:bg-slate-50'
                ]"
              >
                <div class="min-w-0">
                  <div class="text-sm font-semibold text-slate-800 truncate">{{ prod.nama_barang }}</div>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                  <input
                    type="number"
                    min="0"
                    v-model="checklistQty[prod.key]"
                    placeholder="0"
                    class="w-24 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-bold text-right text-blue-700 focus:border-purple-600 focus:ring-2 focus:ring-purple-600/20 outline-none"
                  />
                  <span class="text-xs text-slate-500 w-7">pcs</span>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Footer Modal -->
        <div class="px-6 py-4 border-t border-slate-200 bg-slate-50 flex flex-wrap items-center justify-between gap-3">
          <div class="text-xs font-semibold text-slate-600">
            Barang diisi: <strong class="text-purple-700">{{ checklistFilledCount }} item</strong>
          </div>
          <div class="flex items-center gap-2">
            <button
              type="button"
              @click="showModalChecklist = false"
              class="px-4 py-2 rounded-xl border border-slate-300 bg-white text-xs font-bold text-slate-700 hover:bg-slate-100 cursor-pointer"
            >
              Batal
            </button>
            <button
              type="button"
              @click="terapkanChecklist"
              class="px-5 py-2 rounded-xl bg-purple-600 hover:bg-purple-700 text-xs font-extrabold text-white shadow-sm cursor-pointer"
            >
              Terapkan ke Tabel Permintaan
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Data Table Transaksi Permintaan Barang via DataTables.net -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-4 overflow-hidden">
      <div v-if="loading" class="py-12 text-center text-slate-400">
        <div class="flex items-center justify-center gap-2">
          <svg class="animate-spin w-5 h-5 text-blue-600" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
          </svg>
          <span class="text-xs font-medium">Memuat data surat permintaan...</span>
        </div>
      </div>

      <div v-show="!loading" class="w-full">
        <DataTable
          :data="listData"
          :columns="columns"
          :options="dtOptions"
          class="display stripe hover w-full text-xs"
        >
          <template #col-no="{ rowIndex }">
            <span class="font-mono text-slate-400 font-medium">{{ rowIndex + 1 }}</span>
          </template>

          <template #col-no-surat="{ rowData }">
            <span class="font-semibold text-slate-800 font-mono">{{ rowData.no_surat }}</span>
          </template>

          <template #col-tgl-permintaan="{ rowData }">
            <span class="text-slate-600 whitespace-nowrap">{{ formatDate(rowData.tanggal_permintaan) }}</span>
          </template>

          <template #col-cabang="{ rowData }">
            <span class="inline-block px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-700 border border-slate-200">
              {{ rowData.cabang }}
            </span>
          </template>

          <template #col-jumlah="{ rowData }">
            <span class="inline-block px-2.5 py-0.5 rounded-full text-xs font-bold bg-blue-50 text-blue-700 border border-blue-200">
              {{ rowData.jumlah_barang }} pcs
            </span>
          </template>

          <template #col-pic="{ rowData }">
            <span class="text-slate-700 font-medium">{{ rowData.pic }}</span>
          </template>

          <template #col-aksi="{ rowData }">
            <div class="flex items-center justify-center gap-1.5 whitespace-nowrap">
              <button
                @click="cetakPdf(rowData.id)"
                title="Cetak PDF Surat Permintaan"
                class="inline-flex items-center gap-1 px-2.5 py-1 bg-amber-500 hover:bg-amber-600 text-white rounded text-[11px] font-medium transition-colors cursor-pointer"
              >
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" />
                </svg>
                PDF
              </button>
              <button
                @click="editPermintaan(rowData)"
                title="Edit Permintaan"
                class="px-2.5 py-1 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded text-[11px] font-medium transition-colors cursor-pointer"
              >
                Edit
              </button>
              <button
                @click="hapusPermintaan(rowData)"
                title="Hapus Permintaan"
                class="px-2.5 py-1 bg-rose-50 hover:bg-rose-100 text-rose-600 rounded text-[11px] font-medium transition-colors cursor-pointer"
              >
                Hapus
              </button>
            </div>
          </template>
        </DataTable>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onBeforeUnmount } from 'vue';
import { useAuthStore } from '../stores/auth';
import api from '../services/api';
import { DataTable, defaultDtOptions } from '../services/datatables';

const authStore = useAuthStore();

const listData = ref([]);
const katalogProduk = ref([]);
const kategoriList = ref([]);
const urutanKategori = ref([]);

const loading = ref(false);
const submitting = ref(false);
const showForm = ref(false);
const isEditing = ref(false);
const editingId = ref(null);
const message = ref({ text: '', type: 'success' });

// Dropdown searchable state
const dropdownOpen = ref(false);
const dropdownContainerRef = ref(null);

// Modal Opsi B (Input Cepat Per Kategori)
const showModalChecklist = ref(false);
const checklistKategori = ref('');
const checklistSearch = ref('');
const checklistQty = ref({});

const dtOptions = {
  ...defaultDtOptions,
  searching: true,
  paging: true,
  info: true,
  order: [[0, 'asc']],
};

const columns = [
  { data: null, title: 'No', render: '#col-no', className: 'text-center' },
  { data: 'no_surat', title: 'No Surat', render: '#col-no-surat', className: 'font-mono font-semibold' },
  { data: 'tanggal_permintaan', title: 'Tanggal Permintaan', render: '#col-tgl-permintaan' },
  { data: 'cabang', title: 'Cabang', render: '#col-cabang' },
  { data: 'jumlah_barang', title: 'Jumlah Barang', render: '#col-jumlah', className: 'text-center' },
  { data: 'pic', title: 'PIC', render: '#col-pic' },
  { data: null, title: 'Aksi', render: '#col-aksi', orderable: false, searchable: false, className: 'text-center' },
];

const cabangOptions = computed(() => {
  const email = (authStore.user?.email || '').trim().toLowerCase();
  const userCab = (authStore.user?.cabang || '').trim();

  // Khusus Apotek Cianjur: patenkan ke Apotek Cianjur & Ruang Facial
  if (email === 'apotekcianjur@wms.com' || userCab.toLowerCase() === 'apotek cianjur') {
    return ['Apotek Cianjur', 'Ruang Facial'];
  }

  // Khusus Gudang Bandung: patenkan hanya HSK BANDUNG
  if (email === 'gudangbandung@wms.com' || userCab.toLowerCase() === 'gudang bandung') {
    return ['HSK BANDUNG'];
  }

  // Untuk Gudang Purwakarta dan cabang lainnya: gunakan cabang akun sendiri
  if (userCab) {
    return [userCab];
  }

  return ['Apotek Cianjur', 'Ruang Facial', 'Gudang Purwakarta', 'HSK BANDUNG'];
});

// Header Form
const formHeader = ref({
  tanggal_permintaan: new Date().toISOString().split('T')[0],
  no_surat: '',
  cabang: '',
  pic: '',
});

// Items Form (hanya Nama Barang & Jumlah + Kategori untuk pengurutan otomatis)
const formItems = ref([]);
const editingItemIndex = ref(-1);
const itemInput = ref({
  barang_id: null,
  kategori: '',
  nama_barang: '',
  jumlah: '',
});

const currentCabang = computed(() => authStore.user?.cabang || 'Semua Cabang');
const currentPic = computed(() => authStore.user?.pic || authStore.user?.name || '-');

const totalItemJumlah = computed(() => {
  return formItems.value.reduce((sum, it) => sum + (parseInt(it.jumlah, 10) || 0), 0);
});

function getKategoriRank(kategori) {
  const key = (kategori || 'Lainnya').trim().toLowerCase();
  const idx = urutanKategori.value.indexOf(key);
  return idx >= 0 ? idx : 999;
}

function getSortKeyNama(nama) {
  const clean = (nama || '').trim();
  const stripped = clean.replace(/^hsk\s+secret\s+/i, '').trim();
  return (stripped || clean).toLowerCase();
}

function sortItemsByKategori(items) {
  return [...items].sort((a, b) => {
    const ra = getKategoriRank(a.kategori);
    const rb = getKategoriRank(b.kategori);
    if (ra !== rb) return ra - rb;
    const kc = (a.kategori || '').localeCompare(b.kategori || '', 'id', { sensitivity: 'base' });
    if (kc !== 0) return kc;
    return getSortKeyNama(a.nama_barang).localeCompare(getSortKeyNama(b.nama_barang), 'id', { numeric: true, sensitivity: 'base' });
  });
}

// Daftar produk terfilter di dropdown Opsi A
const filteredKatalogItems = computed(() => {
  let list = katalogProduk.value;
  if (itemInput.value.kategori && itemInput.value.kategori.trim() !== '') {
    const k = itemInput.value.kategori.trim().toLowerCase();
    list = list.filter((i) => (i.kategori || '').toLowerCase() === k);
  }
  const q = (itemInput.value.nama_barang || '').trim().toLowerCase();
  if (!q) return list;
  return list.filter(
    (i) =>
      (i.nama_barang || '').toLowerCase().includes(q) ||
      (i.kategori || '').toLowerCase().includes(q)
  );
});

// Pengelompokan tabel barang permintaan per kategori (otomatis terurut & kategori kosong dilewati)
const groupedFormItems = computed(() => {
  const groupsMap = new Map();
  formItems.value.forEach((it, idx) => {
    const kat = it.kategori || 'Lainnya';
    if (!groupsMap.has(kat)) {
      groupsMap.set(kat, []);
    }
    groupsMap.get(kat).push({ ...it, _index: idx });
  });

  const sortedKeys = Array.from(groupsMap.keys()).sort((a, b) => {
    const ra = getKategoriRank(a);
    const rb = getKategoriRank(b);
    if (ra !== rb) return ra - rb;
    return a.localeCompare(b, 'id', { sensitivity: 'base' });
  });

  let rowNum = 0;
  return sortedKeys.map((kat) => {
    const items = groupsMap.get(kat).map((it) => {
      rowNum += 1;
      return { ...it, _rowNum: rowNum };
    });
    return { kategori: kat, items };
  });
});

// Pengelompokan modal checklist Opsi B
const checklistGroups = computed(() => {
  let list = katalogProduk.value;
  if (checklistKategori.value) {
    list = list.filter((p) => p.kategori === checklistKategori.value);
  }
  const q = checklistSearch.value.trim().toLowerCase();
  if (q) {
    list = list.filter(
      (p) =>
        (p.nama_barang || '').toLowerCase().includes(q) ||
        (p.kategori || '').toLowerCase().includes(q)
    );
  }

  const map = new Map();
  list.forEach((p) => {
    const kat = p.kategori || 'Lainnya';
    if (!map.has(kat)) map.set(kat, []);
    map.get(kat).push(p);
  });

  return Array.from(map.entries()).map(([kategori, items]) => ({ kategori, items }));
});

const checklistFilledCount = computed(() => {
  return Object.values(checklistQty.value).filter((v) => parseInt(v, 10) > 0).length;
});

function handleClickOutside(e) {
  if (dropdownContainerRef.value && !dropdownContainerRef.value.contains(e.target)) {
    dropdownOpen.value = false;
  }
}

onMounted(() => {
  document.addEventListener('click', handleClickOutside);
  fetchListData();
  fetchKatalog();
});

onBeforeUnmount(() => {
  document.removeEventListener('click', handleClickOutside);
});

async function fetchListData() {
  loading.value = true;
  try {
    const res = await api.get('/permintaan-barangs');
    if (res.data.success) {
      listData.value = res.data.data;
    }
  } catch (err) {
    console.error('Gagal memuat permintaan barang:', err);
  } finally {
    loading.value = false;
  }
}

async function fetchKatalog(tanggal = null) {
  try {
    const res = await api.get('/permintaan-barangs/katalog', {
      params: tanggal ? { tanggal } : {},
    });
    if (res.data.success) {
      kategoriList.value = res.data.kategoris || [];
      urutanKategori.value = res.data.urutan_kategori || [];
      katalogProduk.value = res.data.produk || [];
    }
  } catch (err) {
    console.error('Gagal memuat katalog stok gudang pusat:', err);
  }
}

async function generateNextNoSurat(tanggal) {
  try {
    const res = await api.get('/permintaan-barangs/next-no-surat', {
      params: { tanggal: tanggal || formHeader.value.tanggal_permintaan },
    });
    if (res.data.success) {
      formHeader.value.no_surat = res.data.no_surat;
    }
  } catch (err) {
    console.error('Gagal generate no surat:', err);
  }
}

function onTanggalChange() {
  if (!isEditing.value) {
    generateNextNoSurat(formHeader.value.tanggal_permintaan);
  }
  fetchKatalog(formHeader.value.tanggal_permintaan);
}

function onNamaBarangInput() {
  dropdownOpen.value = true;
  itemInput.value.barang_id = null;
}

function selectKatalogItem(item) {
  itemInput.value.barang_id = item.barang_id || null;
  itemInput.value.kategori = item.kategori || 'Lainnya';
  itemInput.value.nama_barang = item.nama_barang;
  if (!itemInput.value.jumlah || parseInt(itemInput.value.jumlah, 10) <= 0) {
    itemInput.value.jumlah = 1;
  }
  dropdownOpen.value = false;
}

async function bukaModalChecklist() {
  if (katalogProduk.value.length === 0) {
    await fetchKatalog(formHeader.value.tanggal_permintaan);
  }
  checklistKategori.value = '';
  checklistSearch.value = '';
  const qtyMap = {};
  const existingByName = new Map();
  formItems.value.forEach((it) => {
    existingByName.set((it.nama_barang || '').trim().toLowerCase(), it.jumlah);
  });

  katalogProduk.value.forEach((p) => {
    const ex = existingByName.get((p.nama_barang || '').trim().toLowerCase());
    qtyMap[p.key] = ex ? String(ex) : '';
  });

  checklistQty.value = qtyMap;
  showModalChecklist.value = true;
}

async function openCreateFormWithChecklist() {
  await openCreateForm();
  await bukaModalChecklist();
}

function terapkanChecklist() {
  const currentMap = new Map();
  formItems.value.forEach((it, idx) => {
    currentMap.set((it.nama_barang || '').trim().toLowerCase(), idx);
  });

  let changed = 0;
  katalogProduk.value.forEach((p) => {
    const qty = parseInt(checklistQty.value[p.key], 10);
    if (!qty || qty <= 0) return;

    const payload = {
      barang_id: p.barang_id || null,
      nama_barang: p.nama_barang,
      kategori: p.kategori || 'Lainnya',
      jumlah: qty,
    };

    const keyName = (p.nama_barang || '').trim().toLowerCase();
    if (currentMap.has(keyName)) {
      formItems.value[currentMap.get(keyName)] = payload;
    } else {
      formItems.value.push(payload);
      currentMap.set(keyName, formItems.value.length - 1);
    }
    changed += 1;
  });

  if (changed === 0) {
    alert('Belum ada jumlah barang yang diisi pada daftar checklist.');
    return;
  }

  formItems.value = sortItemsByKategori(formItems.value);
  showModalChecklist.value = false;
}

async function openCreateForm() {
  isEditing.value = false;
  editingId.value = null;
  const today = new Date().toISOString().split('T')[0];

  const opts = cabangOptions.value;
  let defaultCabang = opts[0] || authStore.user?.cabang || '';
  const userCab = authStore.user?.cabang;
  if (userCab && opts.includes(userCab)) {
    defaultCabang = userCab;
  }

  formHeader.value = {
    tanggal_permintaan: today,
    no_surat: '',
    cabang: defaultCabang,
    pic: currentPic.value,
  };
  formItems.value = [];
  resetItemInput();
  showForm.value = true;

  await Promise.all([generateNextNoSurat(today), fetchKatalog(today)]);
}

function closeForm() {
  showForm.value = false;
  isEditing.value = false;
  editingId.value = null;
  resetItemInput();
}

function resetItemInput() {
  itemInput.value = {
    barang_id: null,
    kategori: '',
    nama_barang: '',
    jumlah: '',
  };
  editingItemIndex.value = -1;
  dropdownOpen.value = false;
}

function addOrUpdateItem() {
  const nama = (itemInput.value.nama_barang || '').trim();
  const qty = parseInt(itemInput.value.jumlah, 10);

  if (!nama) {
    alert('Nama barang wajib dipilih atau diisi.');
    return;
  }
  if (!qty || qty < 1) {
    alert('Jumlah barang harus minimal 1.');
    return;
  }

  let kategori = (itemInput.value.kategori || '').trim();
  let barangId = itemInput.value.barang_id || null;

  if (!kategori || !barangId) {
    const matched = katalogProduk.value.find(
      (p) => (p.nama_barang || '').trim().toLowerCase() === nama.toLowerCase()
    );
    if (matched) {
      if (!kategori) kategori = matched.kategori;
      if (!barangId) barangId = matched.barang_id;
    }
  }
  if (!kategori) kategori = 'Lainnya';

  const payloadItem = {
    barang_id: barangId,
    nama_barang: nama,
    kategori,
    jumlah: qty,
  };

  if (editingItemIndex.value >= 0) {
    formItems.value[editingItemIndex.value] = payloadItem;
  } else {
    formItems.value.push(payloadItem);
  }

  formItems.value = sortItemsByKategori(formItems.value);
  resetItemInput();
}

function editItemRow(index) {
  editingItemIndex.value = index;
  const target = formItems.value[index];
  itemInput.value = {
    barang_id: target.barang_id || null,
    kategori: target.kategori || '',
    nama_barang: target.nama_barang || '',
    jumlah: target.jumlah || 1,
  };
}

function removeItemRow(index) {
  formItems.value.splice(index, 1);
  if (editingItemIndex.value === index) {
    resetItemInput();
  } else if (editingItemIndex.value > index) {
    editingItemIndex.value -= 1;
  }
}

function cancelEditItem() {
  resetItemInput();
}

async function savePermintaan() {
  if (formItems.value.length === 0) {
    alert('Masukkan minimal 1 item barang permintaan!');
    return;
  }

  const opts = cabangOptions.value;
  const finalCabang = formHeader.value.cabang || opts[0];
  if (!finalCabang || !opts.includes(finalCabang)) {
    alert(`Cabang harus dipilih (${opts.join(' atau ')})!`);
    return;
  }

  const sortedItems = sortItemsByKategori(formItems.value);

  const payload = {
    tanggal_permintaan: formHeader.value.tanggal_permintaan,
    no_surat: formHeader.value.no_surat,
    cabang: finalCabang,
    pic: formHeader.value.pic,
    items: sortedItems.map((it) => ({
      barang_id: it.barang_id || null,
      nama_barang: it.nama_barang,
      kategori: it.kategori || 'Lainnya',
      jumlah: parseInt(it.jumlah, 10),
    })),
  };

  submitting.value = true;
  try {
    let res;
    if (isEditing.value) {
      res = await api.put(`/permintaan-barangs/${editingId.value}`, payload);
    } else {
      res = await api.post('/permintaan-barangs', payload);
    }

    if (res.data.success) {
      message.value = {
        type: 'success',
        text: res.data.message || 'Surat permintaan berhasil disimpan!',
      };
      closeForm();
      await fetchListData();
    }
  } catch (err) {
    console.error('Gagal menyimpan permintaan:', err);
    message.value = {
      type: 'error',
      text: err.response?.data?.message || 'Terjadi kesalahan saat menyimpan permintaan.',
    };
  } finally {
    submitting.value = false;
  }
}

function editPermintaan(row) {
  isEditing.value = true;
  editingId.value = row.id;

  const opts = cabangOptions.value;
  const isPreset = opts.includes(row.cabang);
  const tgl = row.tanggal_permintaan ? String(row.tanggal_permintaan).split('T')[0] : new Date().toISOString().split('T')[0];

  formHeader.value = {
    tanggal_permintaan: tgl,
    no_surat: row.no_surat,
    pic: row.pic,
    cabang: isPreset ? row.cabang : (opts[0] || row.cabang),
  };

  const mapped = (row.items || []).map((it) => ({
    barang_id: it.barang_id || null,
    nama_barang: it.nama_barang,
    kategori: it.kategori || it.barang?.kategori || 'Lainnya',
    jumlah: parseInt(it.jumlah, 10) || 1,
  }));

  formItems.value = sortItemsByKategori(mapped);

  resetItemInput();
  showForm.value = true;
  window.scrollTo({ top: 0, behavior: 'smooth' });
}

async function hapusPermintaan(row) {
  if (!confirm(`Hapus surat permintaan "${row.no_surat}"?`)) {
    return;
  }

  try {
    const res = await api.delete(`/permintaan-barangs/${row.id}`);
    if (res.data.success) {
      message.value = {
        type: 'success',
        text: res.data.message || 'Surat permintaan berhasil dihapus.',
      };
      await fetchListData();
    }
  } catch (err) {
    alert(err.response?.data?.message || 'Gagal menghapus permintaan.');
  }
}

function cetakPdf(id) {
  const token = authStore.token;
  window.open(`/print/permintaan-barang/${id}?token=${token}`, '_blank');
}

function formatDate(dateStr) {
  if (!dateStr) return '-';
  const d = new Date(dateStr);
  return d.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
}
</script>
