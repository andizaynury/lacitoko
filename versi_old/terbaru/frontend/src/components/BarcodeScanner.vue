<script setup lang="ts">
import { onBeforeUnmount, onMounted, ref } from 'vue'
import { BrowserMultiFormatReader } from '@zxing/browser'
import { BarcodeFormat, DecodeHintType } from '@zxing/library'

const emit = defineEmits<{ scan: [code: string]; close: [] }>()

const videoEl = ref<HTMLVideoElement | null>(null)
const error = ref<string | null>(null)
const starting = ref(true)
const lastCode = ref<string | null>(null)
const lastAt = ref(0)
const COOLDOWN_MS = 1500

let reader: BrowserMultiFormatReader | null = null
let controls: { stop: () => void } | null = null

onMounted(async () => {
  // 1. Periksa secure context & dukungan browser
  if (!window.isSecureContext) {
    error.value = 'Kamera memerlukan HTTPS. Buka aplikasi via https:// atau http://localhost.'
    starting.value = false
    return
  }
  if (!navigator.mediaDevices?.getUserMedia) {
    error.value = 'Browser ini tidak mendukung akses kamera. Gunakan Chrome/Safari/Firefox versi terbaru.'
    starting.value = false
    return
  }
  if (!videoEl.value) {
    error.value = 'Elemen video belum siap. Coba tutup dan buka kembali.'
    starting.value = false
    return
  }

  try {
    // 2. Konfigurasi format yang didukung
    const hints = new Map<number, unknown>()
    hints.set(DecodeHintType.POSSIBLE_FORMATS, [
      BarcodeFormat.EAN_13,
      BarcodeFormat.EAN_8,
      BarcodeFormat.UPC_A,
      BarcodeFormat.UPC_E,
      BarcodeFormat.CODE_128,
      BarcodeFormat.CODE_39,
      BarcodeFormat.QR_CODE,
    ])
    reader = new BrowserMultiFormatReader(hints)

    // 3. Minta izin + stream kamera belakang bila tersedia
    controls = await reader.decodeFromConstraints(
      { video: { facingMode: { ideal: 'environment' } } },
      videoEl.value,
      (result, _err) => {
        if (!result) return
        const code = result.getText().trim()
        if (!code) return
        const now = Date.now()
        // 4. Cegah satu barcode terbaca berulang dalam waktu singkat
        if (code === lastCode.value && now - lastAt.value < COOLDOWN_MS) return
        lastCode.value = code
        lastAt.value = now
        emit('scan', code)
      }
    )
  } catch (e) {
    const msg = e instanceof Error ? e.message : String(e)
    if (/NotAllowed|Permission|denied/i.test(msg)) {
      error.value = 'Izin kamera ditolak. Aktifkan izin kamera untuk situs ini di pengaturan browser, lalu coba lagi.'
    } else if (/NotFound|DevicesNotFound|no.*camera/i.test(msg)) {
      error.value = 'Kamera tidak ditemukan pada perangkat ini.'
    } else if (/NotReadable|TrackStart/i.test(msg)) {
      error.value = 'Kamera sedang dipakai aplikasi lain. Tutup aplikasi tersebut lalu coba lagi.'
    } else {
      error.value = msg
    }
  } finally {
    starting.value = false
  }
})

function stopStream(): void {
  try { controls?.stop() } catch { /* ignore */ }
  controls = null
  reader = null
}

onBeforeUnmount(stopStream)

function close(): void {
  stopStream()
  emit('close')
}
</script>

<template>
  <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 p-4" role="dialog" aria-modal="true" aria-label="Scan barcode">
    <div class="card w-full max-w-md space-y-3">
      <div class="flex items-center justify-between">
        <h2 class="text-lg font-semibold">Scan Barcode</h2>
        <button type="button" class="text-slate-500" aria-label="Tutup" @click="close">✕</button>
      </div>

      <div v-if="error" class="rounded-lg bg-red-50 p-3 text-sm text-red-700">{{ error }}</div>

      <div class="relative aspect-video w-full overflow-hidden rounded-lg bg-black">
        <video ref="videoEl" class="h-full w-full object-cover" playsinline muted />
        <div v-if="starting && !error" class="absolute inset-0 flex items-center justify-center text-sm text-white">
          Memulai kamera…
        </div>
      </div>

      <p class="text-xs text-slate-500">
        Arahkan kamera ke barcode produk. Sistem membaca otomatis.
        Format didukung: EAN-13, EAN-8, UPC-A, UPC-E, Code 128, Code 39, QR Code.
      </p>
      <p class="text-xs text-slate-400">
        Alternatif manual: tutup modal ini lalu ketik kode barcode pada kolom pencarian.
      </p>
    </div>
  </div>
</template>