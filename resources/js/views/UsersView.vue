<template>
  <div class="space-y-6 w-full">
    <!-- Header Page -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div>
        <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Kelola Akun Pengguna</h1>
        <p class="text-xs text-slate-500 mt-1">Super Admin Dashboard untuk mengelola akun cabang, role, dan hak akses WMS.</p>
      </div>
      <button
        @click="openModalCreate"
        class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-md shadow-blue-500/20 transition cursor-pointer"
      >
        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
        </svg>
        <span>Tambah Akun Baru</span>
      </button>
    </div>

    <!-- Table Users via DataTables.net -->
    <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-4 overflow-hidden">
      <div v-if="loading" class="py-12 text-center text-slate-400">
        <div class="flex items-center justify-center gap-2">
          <svg class="animate-spin w-5 h-5 text-blue-600" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
          </svg>
          <span class="text-xs font-medium">Memuat data pengguna...</span>
        </div>
      </div>

      <div v-show="!loading" class="w-full">
        <DataTable
          :data="users"
          :columns="columns"
          :options="dtOptions"
          class="display stripe hover w-full text-xs"
        >
          <!-- Slot No -->
          <template #col-no="{ rowIndex }">
            <span class="font-mono text-slate-400 font-medium">{{ rowIndex + 1 }}</span>
          </template>

          <!-- Slot Nama -->
          <template #col-name="{ rowData }">
            <span class="font-bold text-slate-900">{{ rowData.name }}</span>
          </template>

          <!-- Slot Email -->
          <template #col-email="{ rowData }">
            <span class="font-mono text-slate-600">{{ rowData.email }}</span>
          </template>

          <!-- Slot Cabang -->
          <template #col-cabang="{ rowData }">
            <span class="font-semibold text-slate-700">{{ rowData.cabang || '-' }}</span>
          </template>

          <!-- Slot Role -->
          <template #col-role="{ rowData }">
            <span :class="getRoleBadge(rowData.role)" class="px-2.5 py-1 rounded-lg text-[10px] font-bold tracking-wide uppercase whitespace-nowrap">
              {{ formatRole(rowData.role) }}
            </span>
          </template>

          <!-- Slot PIC -->
          <template #col-pic="{ rowData }">
            <span class="text-slate-600">{{ rowData.pic || '-' }}</span>
          </template>

          <!-- Slot Aksi -->
          <template #col-aksi="{ rowData }">
            <div class="inline-flex items-center gap-1.5 whitespace-nowrap">
              <button
                @click="openModalDetail(rowData)"
                class="px-2.5 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 font-bold text-[11px] transition cursor-pointer"
                title="Lihat Detail Akun, Email & Password"
              >
                Detail
              </button>
              <button
                @click="openModalEdit(rowData)"
                class="px-2.5 py-1 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 font-bold text-[11px] transition cursor-pointer"
              >
                Edit
              </button>
              <button
                v-if="rowData.email !== 'gudangpusat@wms.com' && rowData.email !== 'superadmin@wms.com'"
                @click="deleteUser(rowData)"
                class="px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-700 font-bold text-[11px] transition cursor-pointer"
              >
                Hapus
              </button>
            </div>
          </template>
        </DataTable>
      </div>
    </div>

    <!-- Modal Detail Akun Pengguna (Khusus Super Admin — Menampilkan Semua Data + Email & Password) -->
    <div v-if="showDetailModal" class="fixed inset-0 z-50 bg-slate-900/50 backdrop-blur-xs flex items-center justify-center p-4">
      <div class="bg-white rounded-2xl shadow-2xl border border-slate-200 w-full max-w-lg overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 bg-slate-50 flex items-center justify-between">
          <div>
            <h3 class="text-sm font-bold text-slate-900">Detail Akun Pengguna</h3>
            <p class="text-[11px] text-slate-500">Informasi lengkap akun, kredensial email &amp; password (khusus Super Admin).</p>
          </div>
          <button @click="closeModalDetail" class="text-slate-400 hover:text-slate-700 font-bold text-base px-1 cursor-pointer">✕</button>
        </div>

        <div v-if="detailLoading" class="p-10 text-center text-slate-400 text-xs">
          Memuat detail akun...
        </div>

        <div v-else-if="detailUser" class="p-6 space-y-4 text-xs">
          <!-- Nama & Status -->
          <div class="flex items-start justify-between gap-3 pb-3 border-b border-slate-100">
            <div>
              <div class="text-[11px] font-semibold text-slate-400 uppercase tracking-wide">Nama Lengkap Akun</div>
              <div class="text-base font-extrabold text-slate-900 mt-0.5">{{ detailUser.name }}</div>
            </div>
            <span
              :class="detailUser.is_active ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200'"
              class="px-2.5 py-1 rounded-full text-[10px] font-bold border uppercase"
            >
              {{ detailUser.is_active ? 'Aktif' : 'Nonaktif' }}
            </span>
          </div>

          <!-- Grid Info Umum -->
          <div class="grid grid-cols-2 gap-3">
            <div class="rounded-xl bg-slate-50 border border-slate-200/70 p-3">
              <div class="text-[10px] font-bold uppercase text-slate-400">Role Hak Akses</div>
              <div class="mt-1">
                <span :class="getRoleBadge(detailUser.role)" class="px-2 py-0.5 rounded-md text-[10px] font-bold uppercase">
                  {{ formatRole(detailUser.role) }}
                </span>
              </div>
            </div>
            <div class="rounded-xl bg-slate-50 border border-slate-200/70 p-3">
              <div class="text-[10px] font-bold uppercase text-slate-400">Cabang</div>
              <div class="mt-1 font-bold text-slate-800">{{ detailUser.cabang || '-' }}</div>
            </div>
            <div class="rounded-xl bg-slate-50 border border-slate-200/70 p-3">
              <div class="text-[10px] font-bold uppercase text-slate-400">Nama PIC</div>
              <div class="mt-1 font-semibold text-slate-800">{{ detailUser.pic || '-' }}</div>
            </div>
            <div class="rounded-xl bg-slate-50 border border-slate-200/70 p-3">
              <div class="text-[10px] font-bold uppercase text-slate-400">ID Pengguna</div>
              <div class="mt-1 font-mono font-bold text-slate-700">#{{ detailUser.id }}</div>
            </div>
          </div>

          <!-- Box Kredensial Login (Gmail / Email & Password) -->
          <div class="rounded-xl border border-blue-200 bg-blue-50/50 p-4 space-y-3">
            <div class="text-[11px] font-extrabold text-blue-900 uppercase tracking-wide">
              Kredensial Login (Email &amp; Password)
            </div>

            <!-- Email / Gmail -->
            <div>
              <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Email / Gmail Login</label>
              <div class="flex items-center gap-2">
                <input
                  type="text"
                  :value="detailUser.email"
                  readonly
                  class="w-full px-3 py-2 rounded-lg border border-blue-200 bg-white font-mono text-xs font-bold text-slate-800 outline-none"
                />
                <button
                  type="button"
                  @click="copyText(detailUser.email, 'email')"
                  class="px-3 py-2 rounded-lg bg-white hover:bg-blue-100 border border-blue-200 text-blue-700 font-bold text-[11px] whitespace-nowrap cursor-pointer"
                >
                  {{ copiedField === 'email' ? 'Tersalin ✓' : 'Salin' }}
                </button>
              </div>
            </div>

            <!-- Password -->
            <div>
              <label class="block text-[10px] font-bold uppercase text-slate-500 mb-1">Password Login</label>
              <div v-if="detailUser.password_plain" class="flex items-center gap-2">
                <input
                  :type="showPassword ? 'text' : 'password'"
                  :value="detailUser.password_plain"
                  readonly
                  class="w-full px-3 py-2 rounded-lg border border-blue-200 bg-white font-mono text-xs font-bold text-slate-900 outline-none"
                />
                <button
                  type="button"
                  @click="showPassword = !showPassword"
                  class="px-3 py-2 rounded-lg bg-white hover:bg-slate-100 border border-slate-300 text-slate-700 font-bold text-[11px] whitespace-nowrap cursor-pointer"
                >
                  {{ showPassword ? 'Sembunyikan' : 'Lihat' }}
                </button>
                <button
                  type="button"
                  @click="copyText(detailUser.password_plain, 'password')"
                  class="px-3 py-2 rounded-lg bg-white hover:bg-blue-100 border border-blue-200 text-blue-700 font-bold text-[11px] whitespace-nowrap cursor-pointer"
                >
                  {{ copiedField === 'password' ? 'Tersalin ✓' : 'Salin' }}
                </button>
              </div>
              <div v-else class="rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-[11px] text-amber-800">
                Password belum tersimpan dalam format terenkripsi (silakan set ulang password lewat tombol <strong>Edit Akun</strong> agar tampil di sini).
              </div>
            </div>
          </div>

          <!-- Timestamp -->
          <div class="grid grid-cols-2 gap-3 text-[11px] text-slate-500 pt-1">
            <div>Dibuat: <strong class="text-slate-700">{{ formatDateTime(detailUser.created_at) }}</strong></div>
            <div>Diperbarui: <strong class="text-slate-700">{{ formatDateTime(detailUser.updated_at) }}</strong></div>
          </div>
        </div>

        <div class="px-6 py-4 border-t border-slate-100 bg-slate-50 flex items-center justify-between gap-2">
          <button
            v-if="detailUser"
            type="button"
            @click="editFromDetail"
            class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold transition cursor-pointer"
          >
            Edit Akun Ini
          </button>
          <button
            type="button"
            @click="closeModalDetail"
            class="px-4 py-2 rounded-xl border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 text-xs font-bold transition cursor-pointer ml-auto"
          >
            Tutup
          </button>
        </div>
      </div>
    </div>

    <!-- Modal Form (Create / Edit) -->
    <div v-if="showModal" class="fixed inset-0 z-50 bg-slate-900/40 backdrop-blur-xs flex items-center justify-center p-4">
      <div class="bg-white rounded-2xl shadow-2xl border border-slate-100 w-full max-w-lg overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
          <h3 class="text-sm font-bold text-slate-900">{{ isEditing ? 'Edit Akun Pengguna' : 'Tambah Akun Pengguna Baru' }}</h3>
          <button @click="showModal = false" class="text-slate-400 hover:text-slate-600 cursor-pointer">✕</button>
        </div>

        <form @submit.prevent="saveUser" class="p-6 space-y-4 text-xs">
          <div>
            <label class="block font-bold text-slate-700 mb-1">Nama Lengkap Akun</label>
            <input v-model="form.name" required type="text" placeholder="contoh: Ruang Dokter Cianjur" class="w-full px-3 py-2 rounded-xl border border-slate-300 outline-none focus:border-blue-600" />
          </div>

          <div>
            <label class="block font-bold text-slate-700 mb-1">Alamat Email / Gmail</label>
            <input v-model="form.email" required type="email" placeholder="contoh: ruangdoktercianjur@wms.com" class="w-full px-3 py-2 rounded-xl border border-slate-300 outline-none focus:border-blue-600" />
          </div>

          <div>
            <label class="block font-bold text-slate-700 mb-1">Kata Sandi {{ isEditing ? '(Biarkan kosong jika tidak ingin diubah)' : '' }}</label>
            <input v-model="form.password" :required="!isEditing" type="text" placeholder="••••••••" class="w-full px-3 py-2 rounded-xl border border-slate-300 outline-none focus:border-blue-600 font-mono" />
          </div>

          <div class="grid grid-cols-2 gap-3">
            <div>
              <label class="block font-bold text-slate-700 mb-1">Role Hak Akses</label>
              <select v-model="form.role" required class="w-full px-3 py-2 rounded-xl border border-slate-300 outline-none focus:border-blue-600 bg-white">
                <option value="superadmin">Super Admin</option>
                <option value="gudang_pusat">Gudang Pusat</option>
                <option value="ruang_dokter">Ruang Dokter</option>
                <option value="gudang_cabang">Gudang Cabang</option>
                <option value="apotek">Apotek</option>
                <option value="marketplace">Marketplace (Packing &amp; Resi)</option>
              </select>
            </div>

            <div>
              <label class="block font-bold text-slate-700 mb-1">Cabang</label>
              <input v-model="form.cabang" required type="text" placeholder="contoh: Ruang Dokter Cianjur" class="w-full px-3 py-2 rounded-xl border border-slate-300 outline-none focus:border-blue-600" />
            </div>
          </div>

          <div>
            <label class="block font-bold text-slate-700 mb-1">Nama PIC (Penanggung Jawab)</label>
            <input v-model="form.pic" type="text" placeholder="contoh: dr. Rahma / Apoteker Ayu" class="w-full px-3 py-2 rounded-xl border border-slate-300 outline-none focus:border-blue-600" />
          </div>

          <div class="flex items-center justify-end gap-2 pt-4 border-t border-slate-100">
            <button @click="showModal = false" type="button" class="px-4 py-2 rounded-xl border border-slate-200 text-slate-600 hover:bg-slate-50 font-semibold transition cursor-pointer">Batal</button>
            <button type="submit" class="px-5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold transition cursor-pointer">Simpan Akun</button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue';
import api from '../services/api';
import { DataTable, defaultDtOptions } from '../services/datatables';

const users = ref([]);
const loading = ref(false);
const showModal = ref(false);
const isEditing = ref(false);
const currentId = ref(null);

// State Modal Detail
const showDetailModal = ref(false);
const detailLoading = ref(false);
const detailUser = ref(null);
const showPassword = ref(false);
const copiedField = ref('');

const dtOptions = {
  ...defaultDtOptions,
  searching: true,
  paging: true,
  info: true,
  order: [[0, 'asc']],
};

const columns = [
  { data: null, title: 'No', render: '#col-no', className: 'text-center' },
  { data: 'name', title: 'Nama User / Akun', render: '#col-name' },
  { data: 'email', title: 'Alamat Email', render: '#col-email', className: 'font-mono' },
  { data: 'cabang', title: 'Cabang', render: '#col-cabang' },
  { data: 'role', title: 'Role Hak Akses', render: '#col-role' },
  { data: 'pic', title: 'PIC', render: '#col-pic' },
  { data: null, title: 'Aksi', render: '#col-aksi', orderable: false, searchable: false, className: 'text-center' },
];

const form = ref({
  name: '',
  email: '',
  password: '',
  role: 'ruang_dokter',
  cabang: '',
  pic: '',
  is_active: true,
});

const fetchUsers = async () => {
  loading.value = true;
  try {
    const res = await api.get('/users');
    users.value = res.data.data;
  } catch (err) {
    console.error(err);
  } finally {
    loading.value = false;
  }
};

const openModalDetail = async (u) => {
  showDetailModal.value = true;
  detailLoading.value = true;
  detailUser.value = null;
  showPassword.value = false;
  copiedField.value = '';

  try {
    const res = await api.get(`/users/${u.id}`);
    detailUser.value = res.data.data;
  } catch (err) {
    alert(err.response?.data?.message || 'Gagal memuat detail akun.');
    showDetailModal.value = false;
  } finally {
    detailLoading.value = false;
  }
};

const closeModalDetail = () => {
  showDetailModal.value = false;
  detailUser.value = null;
  showPassword.value = false;
  copiedField.value = '';
};

const editFromDetail = () => {
  if (!detailUser.value) return;
  const target = { ...detailUser.value };
  closeModalDetail();
  openModalEdit(target);
};

const copyText = async (text, field) => {
  if (!text) return;
  try {
    await navigator.clipboard.writeText(text);
    copiedField.value = field;
    setTimeout(() => {
      if (copiedField.value === field) copiedField.value = '';
    }, 1800);
  } catch (e) {
    alert('Gagal menyalin ke clipboard.');
  }
};

const openModalCreate = () => {
  isEditing.value = false;
  currentId.value = null;
  form.value = {
    name: '',
    email: '',
    password: '',
    role: 'ruang_dokter',
    cabang: '',
    pic: '',
    is_active: true,
  };
  showModal.value = true;
};

const openModalEdit = (u) => {
  isEditing.value = true;
  currentId.value = u.id;
  form.value = {
    name: u.name,
    email: u.email,
    password: '',
    role: u.role,
    cabang: u.cabang,
    pic: u.pic,
    is_active: u.is_active,
  };
  showModal.value = true;
};

const saveUser = async () => {
  try {
    if (isEditing.value) {
      await api.put(`/users/${currentId.value}`, form.value);
    } else {
      await api.post('/users', form.value);
    }
    showModal.value = false;
    fetchUsers();
  } catch (err) {
    alert(err.response?.data?.message || 'Gagal menyimpan user.');
  }
};

const deleteUser = async (u) => {
  if (confirm(`Yakin ingin menghapus akun ${u.name}?`)) {
    try {
      await api.delete(`/users/${u.id}`);
      fetchUsers();
    } catch (err) {
      alert(err.response?.data?.message || 'Gagal menghapus user.');
    }
  }
};

const formatRole = (r) => {
  const map = {
    superadmin: 'Super Admin',
    gudang_pusat: 'Gudang Pusat',
    ruang_dokter: 'Ruang Dokter',
    gudang_cabang: 'Gudang Cabang',
    apotek: 'Apotek',
    marketplace: 'Marketplace',
  };
  return map[r] || r;
};

const getRoleBadge = (r) => {
  switch (r) {
    case 'superadmin':
    case 'gudang_pusat':
      return 'bg-purple-50 text-purple-700 border border-purple-200';
    case 'ruang_dokter':
      return 'bg-blue-50 text-blue-700 border border-blue-200';
    case 'gudang_cabang':
      return 'bg-amber-50 text-amber-700 border border-amber-200';
    case 'apotek':
      return 'bg-emerald-50 text-emerald-700 border border-emerald-200';
    case 'marketplace':
      return 'bg-pink-50 text-pink-700 border border-pink-200';
    default:
      return 'bg-slate-50 text-slate-700';
  }
};

const formatDateTime = (isoStr) => {
  if (!isoStr) return '-';
  const d = new Date(isoStr);
  return d.toLocaleString('id-ID', {
    day: '2-digit',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  });
};

onMounted(() => {
  fetchUsers();
});
</script>
