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
const tab = computed(() => (route.name === 'proveedores-movimientos' ? 'movimientos' : 'datos'))

const proveedor = ref(null)
const loadingProveedor = ref(false)
const error = ref('')
const totalCompras = ref(0)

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
      `/api/proveedores/${cod.value}/movimientos${qs({ page, per_page: perPage, sort, dir })}`
    )
    if (data.proveedor) proveedor.value = data.proveedor
    totalCompras.value = Number(data.total_compras) || 0
    return data
  },
  { pageSize: 200, defaultSort: 'fecha_fac' }
)

dir.value = 'desc'

function editPath() {
  return `/proveedores/${cod.value}`
}

function goTab(name) {
  if (name === 'movimientos') {
    router.push({ name: 'proveedores-movimientos', params: { cod: cod.value } })
  } else {
    router.push({ name: 'proveedores-ver', params: { cod: cod.value } })
  }
}

async function loadProveedor() {
  loadingProveedor.value = true
  error.value = ''
  try {
    const data = await api.get(`/api/proveedores/${cod.value}`)
    proveedor.value = data.proveedor
  } catch (e) {
    error.value = e.message
  } finally {
    loadingProveedor.value = false
  }
}

async function load() {
  error.value = ''
  if (tab.value === 'movimientos') {
    await resetAndLoad()
  } else {
    await loadProveedor()
  }
}

function money(n) {
  return Number(n || 0).toFixed(2)
}

function openCompra(row) {
  if (row.nota_path) router.push(row.nota_path)
}

function printPage() {
  router.push({ name: 'proveedores-movimientos-print', params: { cod: String(cod.value) } })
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
      :title="proveedor ? `[${proveedor.cod_pro}] ${proveedor.nom_pro}` : 'Proveedor'"
      subtitle="Ficha y movimientos"
    >
      <template #actions>
        <button class="btn btn-outline-secondary" type="button" @click="router.push('/proveedores')">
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
          Datos proveedor
        </button>
      </li>
      <li class="nav-item">
        <button
          class="nav-link"
          :class="{ active: tab === 'movimientos' }"
          type="button"
          @click="goTab('movimientos')"
        >
          Movimiento proveedor
        </button>
      </li>
    </ul>

    <div v-if="error || movError" class="alert alert-danger">{{ error || movError }}</div>
    <div v-if="(loadingProveedor || loading) && !proveedor" class="text-secondary">Cargando…</div>

    <template v-else-if="proveedor && tab === 'datos'">
      <div class="card border-0 shadow-sm">
        <div class="card-body row g-3">
          <div class="col-md-2">
            <span class="text-secondary small">Código</span>
            <div>{{ proveedor.cod_pro }}</div>
          </div>
          <div class="col-md-10">
            <span class="text-secondary small">Nombre</span>
            <div>{{ proveedor.nom_pro }}</div>
          </div>
          <div class="col-md-6">
            <span class="text-secondary small">Contacto secundario</span>
            <div>{{ proveedor.contacto_sec || '—' }}</div>
          </div>
          <div class="col-md-6">
            <span class="text-secondary small">Ciudad</span>
            <div>{{ proveedor.ciudad_pro || '—' }}</div>
          </div>
          <div class="col-md-6">
            <span class="text-secondary small">Dirección</span>
            <div>{{ proveedor.dire_pro || '—' }}</div>
          </div>
          <div class="col-md-3">
            <span class="text-secondary small">Teléfono</span>
            <div>{{ proveedor.tel_pro || '—' }}</div>
          </div>
          <div class="col-md-3">
            <span class="text-secondary small">Teléfono sec.</span>
            <div>{{ proveedor.tel_sec || '—' }}</div>
          </div>
          <div class="col-md-6">
            <span class="text-secondary small">Email</span>
            <div>{{ proveedor.email_pro || '—' }}</div>
          </div>
          <div class="col-12">
            <span class="text-secondary small">Descripción / notas</span>
            <div>{{ proveedor.desc_pro || '—' }}</div>
          </div>
        </div>
      </div>
    </template>

    <template v-else-if="proveedor && tab === 'movimientos'">
      <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div class="text-carioca fw-semibold fs-5">
          [{{ proveedor.cod_pro }}] {{ proveedor.nom_pro }}
        </div>
        <div class="fw-semibold">
          Total compras realizadas:
          <span class="ms-1">$ US {{ money(totalCompras) }}</span>
        </div>
      </div>

      <ListPanel :loading="loading" :empty="rows.length === 0" :col-span="4">
        <template #head>
          <tr>
            <th :class="sortThClass(sort, 'cod_fac')" role="button" @click="toggleSort('cod_fac')">
              <span class="sort-th-inner">Nº compra <i :class="sortIconClass(sort, dir, 'cod_fac')" aria-hidden="true"></i></span>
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
              title="Ver compra"
              @click="openCompra(row)"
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
