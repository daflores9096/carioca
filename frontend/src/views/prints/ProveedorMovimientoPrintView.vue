<script setup>
import { onMounted, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { api, qs } from '../../api/client'
import './print.css'

const route = useRoute()
const router = useRouter()
const cod = Number(route.params.cod)

const proveedor = ref(null)
const rows = ref([])
const totalCompras = ref(0)
const loading = ref(true)
const error = ref('')

function money(n) {
  return Number(n || 0).toFixed(2)
}

async function loadAll() {
  loading.value = true
  error.value = ''
  try {
    const all = []
    let page = 1
    let total = Infinity
    let first = true
    while (all.length < total) {
      const data = await api.get(
        `/api/proveedores/${cod}/movimientos${qs({ page, per_page: 200, sort: 'fecha_fac', dir: 'desc' })}`
      )
      if (first) {
        proveedor.value = data.proveedor
        totalCompras.value = Number(data.total_compras) || 0
        total = Number(data.total) || 0
        first = false
      }
      const batch = data.data || []
      if (batch.length === 0) break
      all.push(...batch)
      if (batch.length < 200) break
      page += 1
    }
    rows.value = all
  } catch (e) {
    error.value = e.message
  } finally {
    loading.value = false
  }
}

function doPrint() {
  window.print()
}

onMounted(async () => {
  await loadAll()
  if (!error.value && proveedor.value) {
    window.setTimeout(() => window.print(), 200)
  }
})
</script>

<template>
  <div class="print-page">
    <div class="print-toolbar">
      <button class="btn btn-carioca btn-sm" type="button" :disabled="loading || !!error" @click="doPrint">
        Imprimir
      </button>
      <button
        class="btn btn-outline-secondary btn-sm"
        type="button"
        @click="router.push(`/proveedores/${cod}/movimientos`)"
      >
        Volver
      </button>
    </div>

    <div v-if="error" class="alert alert-danger">{{ error }}</div>
    <div v-else-if="loading" class="text-secondary">Cargando…</div>

    <template v-else-if="proveedor">
      <div class="print-box">
        <h1 class="print-company-title mb-1">[{{ proveedor.cod_pro }}] {{ proveedor.nom_pro }}</h1>
        <p class="mb-2"><strong>Movimiento proveedor</strong></p>
        <p class="mb-3">
          <strong>Total compras realizadas:</strong>
          $ US {{ money(totalCompras) }}
        </p>

        <table class="print-table">
          <thead>
            <tr>
              <th class="text-start">Nº COMPRA</th>
              <th class="text-start">FECHA</th>
              <th class="text-end">MONTO</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="rows.length === 0">
              <td colspan="3" class="text-center">Sin movimientos</td>
            </tr>
            <tr v-for="row in rows" :key="row.cod_fac">
              <td>{{ row.cod_fac }}</td>
              <td>{{ row.fecha_fac }}</td>
              <td class="text-end">{{ money(row.total_fac) }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </template>
  </div>
</template>
