<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import api from '../api'
import AppIcon from './AppIcon.vue'
import SpecularButton from './SpecularButton.vue'

const props = defineProps({
  booking: { type: Object, required: true },
})
const emit = defineEmits(['tutup', 'tersimpan'])

const STATUS = { belum_bayar: 'Belum Bayar', dp: 'DP', lunas: 'Lunas' }
const METODE = { tunai: 'Tunai', transfer: 'Transfer', qris: 'QRIS' }

// Hanya untuk petunjuk di form. Aturan sebenarnya tetap dicek backend (Booking::PERSEN_DP_MINIMAL).
const PERSEN_DP_MINIMAL = 30

const riwayat = ref([])
const ringkasan = ref(null)
const memuat = ref(true)
const gagalMuat = ref(false)
const menyimpan = ref(false)
const errors = ref({})
const form = reactive({ jumlah: null, metode: 'transfer', catatan: '' })

const rupiah = (angka) =>
  new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(angka || 0)

const sudahLunas = computed(() => ringkasan.value?.sisa_tagihan === 0)
const pembayaranPertama = computed(() => ringkasan.value?.total_dibayar === 0)
const minimalDp = computed(() => Math.ceil((props.booking.total_harga * PERSEN_DP_MINIMAL) / 100))
const persenTerbayar = computed(() => {
  if (!ringkasan.value?.total_harga) return 0
  return Math.min(100, (ringkasan.value.total_dibayar / ringkasan.value.total_harga) * 100)
})

async function muat() {
  memuat.value = true
  gagalMuat.value = false

  try {
    const { data } = await api.get(`/bookings/${props.booking.id}/pembayaran`)
    riwayat.value = data.data
    ringkasan.value = data.ringkasan
  } catch {
    gagalMuat.value = true
  } finally {
    memuat.value = false
  }
}

async function simpan() {
  menyimpan.value = true
  errors.value = {}

  try {
    const { data } = await api.post(`/bookings/${props.booking.id}/pembayaran`, {
      jumlah: form.jumlah,
      metode: form.metode,
      catatan: form.catatan || null,
    })

    riwayat.value.push(data.data)
    ringkasan.value = data.ringkasan
    Object.assign(form, { jumlah: null, catatan: '' })
    emit('tersimpan', data.ringkasan)
  } catch (error) {
    if (error.response?.status === 422) {
      errors.value = error.response.data.errors ?? {}
    } else {
      errors.value = { jumlah: ['Gagal mencatat pembayaran. Coba lagi.'] }
    }
  } finally {
    menyimpan.value = false
  }
}

onMounted(muat)
</script>

<template>
  <div class="modal-backdrop" @click.self="emit('tutup')">
    <section class="bayar-modal pop-card" role="dialog" aria-modal="true" aria-labelledby="judul-bayar">
      <div class="bayar-head">
        <div>
          <h2 id="judul-bayar">Pembayaran</h2>
          <p class="muted">{{ booking.nama_penyewa }} · Lapangan {{ booking.nomor_lapangan }}</p>
        </div>
        <button type="button" class="icon-btn" aria-label="Tutup pembayaran" @click="emit('tutup')">
          <AppIcon name="x" />
        </button>
      </div>

      <p v-if="memuat" class="muted">Memuat riwayat pembayaran...</p>
      <p v-else-if="gagalMuat" class="error">Gagal memuat riwayat pembayaran.</p>

      <template v-else>
        <div class="ringkasan">
          <div>
            <span>Total harga</span>
            <strong>{{ rupiah(ringkasan.total_harga) }}</strong>
          </div>
          <div>
            <span>Sudah dibayar</span>
            <strong>{{ rupiah(ringkasan.total_dibayar) }}</strong>
          </div>
          <div>
            <span>Sisa tagihan</span>
            <strong class="sisa">{{ rupiah(ringkasan.sisa_tagihan) }}</strong>
          </div>
        </div>

        <div class="progres" role="progressbar" :aria-valuenow="Math.round(persenTerbayar)" aria-valuemin="0" aria-valuemax="100">
          <span :style="{ width: `${persenTerbayar}%` }" />
        </div>
        <p class="status-baris">
          Status:
          <span class="status" :class="`status-${ringkasan.status_pembayaran}`">{{ STATUS[ringkasan.status_pembayaran] }}</span>
        </p>

        <div class="riwayat">
          <h3>Riwayat</h3>
          <p v-if="riwayat.length === 0" class="muted">Belum ada pembayaran.</p>
          <ol v-else>
            <li v-for="item in riwayat" :key="item.id">
              <div>
                <strong>{{ rupiah(item.jumlah) }}</strong>
                <span class="muted">{{ METODE[item.metode] }} · {{ item.dibayar_pada }}</span>
                <span v-if="item.catatan" class="catatan">{{ item.catatan }}</span>
              </div>
            </li>
          </ol>
        </div>

        <p v-if="sudahLunas" class="lunas"><AppIcon name="calendar-check" /> Booking ini sudah lunas.</p>

        <form v-else class="bayar-form" @submit.prevent="simpan">
          <label class="field">
            <span class="field-label">Jumlah</span>
            <span class="input" :class="{ invalid: errors.jumlah }">
              <span class="prefix">Rp</span>
              <!-- Tanpa step: dengan min="1" step="1000", browser hanya menerima 1, 1001, 2001, dan seterusnya. -->
              <input v-model.number="form.jumlah" type="number" min="1" aria-label="Jumlah pembayaran" />
            </span>
            <small v-if="errors.jumlah" class="error">{{ errors.jumlah[0] }}</small>
            <small v-else-if="pembayaranPertama" class="petunjuk">
              Pembayaran pertama minimal {{ rupiah(minimalDp) }} ({{ PERSEN_DP_MINIMAL }}% dari total harga).
            </small>
          </label>

          <div class="cepat">
            <button v-if="pembayaranPertama" type="button" class="chip" @click="form.jumlah = minimalDp">
              DP minimal {{ rupiah(minimalDp) }}
            </button>
            <button type="button" class="chip" @click="form.jumlah = ringkasan.sisa_tagihan">
              Bayar sisa {{ rupiah(ringkasan.sisa_tagihan) }}
            </button>
          </div>

          <div class="field">
            <span class="field-label">Metode</span>
            <div class="metode" role="group" aria-label="Metode pembayaran">
              <button
                v-for="(label, value) in METODE"
                :key="value"
                type="button"
                class="chip"
                :class="{ aktif: form.metode === value }"
                :aria-pressed="form.metode === value"
                @click="form.metode = value"
              >
                {{ label }}
              </button>
            </div>
            <small v-if="errors.metode" class="error">{{ errors.metode[0] }}</small>
          </div>

          <label class="field">
            <span class="field-label">Catatan <span class="muted">(opsional)</span></span>
            <span class="input">
              <input v-model="form.catatan" type="text" maxlength="255" placeholder="Contoh: DP lewat transfer BCA" />
            </span>
          </label>

          <SpecularButton type="submit" class="btn btn-primary btn-block" :disabled="menyimpan">
            <AppIcon name="wallet" />
            <span>{{ menyimpan ? 'Menyimpan...' : 'Catat Pembayaran' }}</span>
          </SpecularButton>
        </form>
      </template>
    </section>
  </div>
</template>

<style scoped>
.bayar-modal {
  display: flex;
  flex-direction: column;
  gap: 1rem;
  width: min(520px, 100%);
  max-height: calc(100vh - 2rem);
  padding: 1.5rem 1.75rem 1.75rem;
  border-radius: var(--radius-xl);
  background: var(--surface);
  box-shadow: var(--shadow);
  overflow-y: auto;
  scrollbar-width: thin;
}

.bayar-head {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 1rem;
}

.bayar-head h2 {
  font-size: 1.35rem;
  letter-spacing: -0.02em;
}

.muted {
  color: var(--muted);
}

.ringkasan {
  display: grid;
  grid-template-columns: repeat(3, minmax(0, 1fr));
  gap: 0.5rem;
}

.ringkasan div {
  display: grid;
  gap: 0.2rem;
  padding: 0.75rem 0.9rem;
  border-radius: var(--radius-md);
  background: var(--card);
}

.ringkasan span {
  color: var(--muted);
  font-size: 0.8rem;
  font-weight: 600;
}

.ringkasan strong {
  font-size: 1rem;
}

.ringkasan .sisa {
  color: var(--primary-strong);
}

.progres {
  height: 0.5rem;
  border-radius: 999px;
  background: var(--card);
  overflow: hidden;
}

.progres span {
  display: block;
  height: 100%;
  border-radius: inherit;
  background: var(--primary);
  transition: width 0.4s cubic-bezier(0.22, 1, 0.36, 1);
}

.status-baris {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  margin-top: -0.4rem;
  color: var(--muted);
  font-size: 0.88rem;
}

.riwayat h3 {
  font-size: 0.95rem;
  margin-bottom: 0.4rem;
}

.riwayat ol {
  list-style: none;
  margin: 0;
  padding: 0;
  display: grid;
  gap: 0.4rem;
}

.riwayat li div {
  display: grid;
  gap: 0.1rem;
  padding: 0.6rem 0.9rem;
  border-radius: var(--radius-md);
  background: var(--card);
}

.riwayat li .muted,
.catatan {
  font-size: 0.82rem;
}

.lunas {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0.8rem 1rem;
  border-radius: var(--radius-md);
  background: var(--primary-soft);
  color: var(--primary-strong);
  font-weight: 700;
}

.bayar-form {
  display: flex;
  flex-direction: column;
  gap: 0.9rem;
}

.petunjuk {
  color: var(--muted);
  font-size: 0.8rem;
}

.cepat,
.metode {
  display: flex;
  flex-wrap: wrap;
  gap: 0.5rem;
}

.chip {
  padding: 0.45rem 0.9rem;
  border-radius: 999px;
  border: 1.5px solid var(--ink-2);
  background: transparent;
  font-weight: 700;
  font-size: 0.85rem;
  cursor: pointer;
  transition:
    border-color 0.15s,
    background 0.15s,
    color 0.15s,
    transform 0.2s cubic-bezier(0.34, 1.56, 0.64, 1);
}

.chip:hover {
  border-color: var(--primary);
  transform: translateY(-1px);
}

.chip:active {
  transform: scale(0.95);
}

.chip.aktif {
  border-color: var(--primary);
  background: var(--primary);
  color: var(--white);
}

@media (max-width: 640px) {
  .bayar-modal {
    padding: 1.25rem;
  }

  .ringkasan {
    grid-template-columns: 1fr;
  }
}
</style>
