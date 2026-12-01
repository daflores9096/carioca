<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { api, qs } from '../../api/client'
import { useAuthLayout } from '../../composables/useAuthLayout'
import AppShell from '../../components/AppShell.vue'
import PageHeader from '../../components/PageHeader.vue'
import ListPanel from '../../components/ListPanel.vue'
import { sortIconClass, sortThClass } from '../../utils/sortUi'
import { useInfiniteList } from '../../composables/useInfiniteList'

const { logout } = useAuthLayout()
const route = useRoute()
const router = useRouter()

const cod = computed(() => Number(route.params.cod))
const tab = computed(() => (route.name === 'clientes-movimientos' ? 'movimientos' : 'datos'))

const cliente = ref(null)
const loadingCliente = ref(false)
const error = ref('')
const totalVentas = ref(0)

const {
  sort,
  dir,
  rows,
  loading,
  loadingMore,
  error: movError,
  hasMore,
  statusText,
  sentinel,
  resetAndLoad,
  toggleSort,
} = useInfiniteList(
  async ({ page, perPage, sort, dir }) => {
    const data = await api.get(
      `/api/clientes/${cod.value}/movimientos${qs({ page, per_page: perPage, sort, dir })}`
    )
    if (data.cliente) cliente.value = data.cliente
    totalVentas.value = Number(data.total_ventas) || 0
    return data
  },
  { pageSize: 200, defaultSort: 'fecha_fac' }
)

dir.value = 'desc'

function editPath() {
  return `/clientes/${cod.value}`
}

function goTab(name) {
  if (name === 'movimientos') {
    router.push({ name: 'clientes-movimientos', params: { cod: cod.value } })
  } else {
    router.push({ name: 'clientes-ver', params: { cod: cod.value } })
  }
}

async function loadCliente() {
  loadingCliente.value = true
  error.value = ''
  try {
    const data = await api.get(`/api/clientes/${cod.value}`)
    cliente.value = data.cliente
  } catch (e) {
    error.value = e.message
  } finally {
    loadingCliente.value = false
  }
}

async function load() {
  error.value = ''
  if (tab.value === 'movimientos') {
    await resetAndLoad()
  } else {
    await loadCliente()
  }
}

function money(n) {
  return Number(n || 0).toFixed(2)
}

function openVenta(row) {
  if (row.nota_path) router.push(row.nota_path)
}

function printPage() {
  router.push({ name: 'clientes-movimientos-print', params: { cod: String(cod.value) } })
}

watch(
  () => [route.name, route.params.cod],
  () => {
    load()
  }
)
onMounted(load)
</script>

<template>
  <AppShell @logout="logout">
    <PageHeader
      :title="cliente ? `[${cliente.cod_cli}] ${cliente.nom_cli}` : 'Cliente'"
      subtitle="Ficha y movimientos"
    >
      <template #actions>
        <button class="btn btn-outline-secondary" type="button" @click="router.push('/clientes')">
          Volver a lista
        </button>
        <button class="btn btn-outline-primary" type="button" @click="router.push(editPath())">Editar</button>
        <button
          v-if="tab === 'movimientos'"
          class="btn btn-outline-secondary d-print-none"
          type="button"
          @click="printPage"
        >
          Imprimir
        </button>
      </template>
    </PageHeader>

    <ul class="nav nav-tabs mb-3 d-print-none">
      <li class="nav-item">
        <button class="nav-link" :class="{ active: tab === 'datos' }" type="button" @click="goTab('datos')">
          Datos cliente
        </button>
      </li>
      <li class="nav-item">
        <button
          class="nav-link"
          :class="{ active: tab === 'movimientos' }"
          type="button"
          @click="goTab('movimientos')"
        >
          Movimiento cliente
        </button>
      </li>
    </ul>

    <div v-if="error || movError" class="alert alert-danger">{{ error || movError }}</div>
    <div v-if="(loadingCliente || loading) && !cliente" class="text-secondary">Cargando…</div>

    <template v-else-if="cliente && tab === 'datos'">
      <div class="card border-0 shadow-sm">
        <div class="card-body row g-3">
          <div class="col-md-2">
            <span class="text-secondary small">Código</span>
            <div>{{ cliente.cod_cli }}</div>
          </div>
          <div class="col-md-10">
            <span class="text-secondary small">Nombre</span>
            <div>{{ cliente.nom_cli }}</div>
          </div>
          <div class="col-md-6">
            <span class="text-secondary small">Contacto secundario</span>
            <div>{{ cliente.contacto_sec || '—' }}</div>
          </div>
          <div class="col-md-6">
            <span class="text-secondary small">Ciudad</span>
            <div>{{ cliente.ciudad_cli || '—' }}</div>
          </div>
          <div class="col-md-6">
            <span class="text-secondary small">Dirección</span>
            <div>{{ cliente.dire_cli || '—' }}</div>
          </div>
          <div class="col-md-6">
            <span class="text-secondary small">Dirección sec.</span>
            <div>{{ cliente.dire_sec || '—' }}</div>
          </div>
          <div class="col-md-3">
            <span class="text-secondary small">Teléfono</span>
            <div>{{ cliente.tel_cli || '—' }}</div>
          </div>
          <div class="col-md-3">
            <span class="text-secondary small">Teléfono sec.</span>
            <div>{{ cliente.tel_sec || '—' }}</div>
          </div>
          <div class="col-md-6">
            <span class="text-secondary small">Email</span>
            <div>{{ cliente.email_cli || '—' }}</div>
          </div>
          <div class="col-12">
            <span class="text-secondary small">Descripción / notas</span>
            <div>{{ cliente.desc_cli || '—' }}</div>
          </div>
        </div>
      </div>
    </template>

    <template v-else-if="cliente && tab === 'movimientos'">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="text-carioca fw-semibold fs-5">
          [{{ cliente.cod_cli }}] {{ cliente.nom_cli }}
        </div>
        <div class="fw-semibold">
          Total ventas realizadas:
          <span class="ms-1">$ US {{ money(totalVentas) }}</span>
        </div>
      </div>

      <ListPanel :loading="loading" :empty="rows.length === 0" :col-span="4">
        <template #head>
          <tr>
            <th :class="sortThClass(sort, 'cod_fac')" role="button" @click="toggleSort('cod_fac')">
              <span class="sort-th-inner">Nº venta <i :class="sortIconClass(sort, dir, 'cod_fac')" aria-hidden="true"></i></span>
            </th>
            <th :class="sortThClass(sort, 'fecha_fac')" role="button" @click="toggleSort('fecha_fac')">
              <span class="sort-th-inner">Fecha <i :class="sortIconClass(sort, dir, 'fecha_fac')" aria-hidden="true"></i></span>
            </th>
            <th :class="sortThClass(sort, 'total_fac', 'end')" role="button" @click="toggleSort('total_fac')">
              <span class="sort-th-inner">Monto <i :class="sortIconClass(sort, dir, 'total_fac')" aria-hidden="true"></i></span>
            </th>
            <th class="d-print-none"></th>
          </tr>
        </template>
        <tr v-for="row in rows" :key="row.cod_fac">
          <td>{{ row.cod_fac }}</td>
          <td>{{ row.fecha_fac }}</td>
          <td class="text-end">{{ money(row.total_fac) }}</td>
          <td class="text-end d-print-none">
            <button
              class="btn btn-sm btn-outline-secondary"
              type="button"
              title="Ver venta"
              @click="openVenta(row)"
            >
              <i class="bi bi-file-text" aria-hidden="true"></i>
            </button>
          </td>
        </tr>
      </ListPanel>

      <div ref="sentinel" class="py-1 d-print-none" aria-hidden="true"></div>
      <div v-if="loadingMore" class="text-center text-secondary small py-2 d-print-none">Cargando más…</div>
      <div v-else-if="rows.length > 0 && !hasMore" class="text-center text-secondary small py-2 d-print-none">
        No hay más resultados
      </div>
      <div v-if="statusText" class="small text-secondary mt-2 d-print-none">{{ statusText }}</div>
    </template>
  </AppShell>
</template>
