<script setup>
import { onMounted, ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import { api, qs } from '../../api/client'
import { useAuthLayout } from '../../composables/useAuthLayout'
import AppShell from '../../components/AppShell.vue'
import PageHeader from '../../components/PageHeader.vue'
import DataToolbar from '../../components/DataToolbar.vue'
import PaginationBar from '../../components/PaginationBar.vue'
import ListPanel from '../../components/ListPanel.vue'
import { sortIconClass, sortThClass } from '../../utils/sortUi'

const { auth, logout } = useAuthLayout()
const router = useRouter()

const q = ref('')
const page = ref(1)
const perPage = 25
const total = ref(0)
const rows = ref([])
const loading = ref(false)
const error = ref('')
const sort = ref('fecha_fac')
const dir = ref('desc')
let requestId = 0

async function load() {
  const id = ++requestId
  loading.value = true
  error.value = ''
  try {
    const data = await api.get(`/api/ventas${qs({ q: q.value, page: page.value, per_page: perPage, sort: sort.value, dir: dir.value })}`)
    if (id !== requestId) return
    rows.value = data.data || []
    total.value = data.total || 0
  } catch (e) {
    if (id !== requestId) return
    error.value = e.message
  } finally {
    if (id === requestId) loading.value = false
  }
}

function toggleSort(col) {
  if (sort.value === col) dir.value = dir.value === 'asc' ? 'desc' : 'asc'
  else {
    sort.value = col
    dir.value = col === 'fecha_fac' ? 'desc' : 'asc'
  }
  page.value = 1
  load()
}

async function anular(row) {
  if (!confirm(`¿Anular venta N° ${row.cod_fac}? Se devolverá el stock.`)) return
  try {
    await api.delete(`/api/ventas/${row.cod_fac}`)
    await load()
  } catch (e) {
    alert(e.message)
  }
}

watch(page, load)
onMounted(load)
</script>

<template>
  <AppShell @logout="logout">
    <PageHeader title="Ventas" subtitle="Salidas de mercadería">
      <template #actions>
        <button class="btn btn-carioca" type="button" @click="router.push('/ventas/nuevo')">Nueva venta</button>
      </template>
    </PageHeader>

    <DataToolbar v-model="q" placeholder="N° venta, cliente o usuario…" @search="page = 1; load()" />
    <div v-if="error" class="alert alert-danger">{{ error }}</div>

    <ListPanel :loading="loading" :empty="rows.length === 0" :col-span="auth.isAdmin ? 6 : 5">
      <template #head>
        <tr>
          <th :class="sortThClass(sort, 'cod_fac')" role="button" @click="toggleSort('cod_fac')">
            <span class="sort-th-inner">N° <i :class="sortIconClass(sort, dir, 'cod_fac')" aria-hidden="true"></i></span>
          </th>
          <th :class="sortThClass(sort, 'fecha_fac')" role="button" @click="toggleSort('fecha_fac')">
            <span class="sort-th-inner">Fecha <i :class="sortIconClass(sort, dir, 'fecha_fac')" aria-hidden="true"></i></span>
          </th>
          <th :class="sortThClass(sort, 'nom_cli')" role="button" @click="toggleSort('nom_cli')">
            <span class="sort-th-inner">Cliente <i :class="sortIconClass(sort, dir, 'nom_cli')" aria-hidden="true"></i></span>
          </th>
          <th v-if="auth.isAdmin" :class="sortThClass(sort, 'usuario_nombre')" role="button" @click="toggleSort('usuario_nombre')">
            <span class="sort-th-inner">Usuario <i :class="sortIconClass(sort, dir, 'usuario_nombre')" aria-hidden="true"></i></span>
          </th>
          <th :class="sortThClass(sort, 'total_fac', 'end')" role="button" @click="toggleSort('total_fac')">
            <span class="sort-th-inner">Total <i :class="sortIconClass(sort, dir, 'total_fac')" aria-hidden="true"></i></span>
          </th>
          <th></th>
        </tr>
      </template>
      <tr v-for="row in rows" :key="row.cod_fac">
        <td>{{ row.cod_fac }}</td>
        <td>{{ row.fecha_fac }}</td>
        <td>{{ row.nom_cli }}</td>
        <td v-if="auth.isAdmin">{{ row.usuario_nombre || '—' }}</td>
        <td class="text-end">{{ Number(row.total_fac).toFixed(2) }}</td>
        <td class="text-end text-nowrap">
          <button class="btn btn-sm btn-outline-dark me-1" type="button" title="Ver" aria-label="Ver" @click="router.push(`/ventas/${row.cod_fac}`)">
            <i class="bi bi-eye" aria-hidden="true"></i>
          </button>
          <button v-if="auth.isAdmin" class="btn btn-sm btn-outline-primary me-1" type="button" title="Editar" aria-label="Editar" @click="router.push(`/ventas/${row.cod_fac}/editar`)">
            <i class="bi bi-pencil" aria-hidden="true"></i>
          </button>
          <button v-if="auth.isAdmin" class="btn btn-sm btn-outline-danger" type="button" title="Anular" aria-label="Anular" @click="anular(row)">
            <i class="bi bi-trash" aria-hidden="true"></i>
          </button>
        </td>
      </tr>
    </ListPanel>
    <PaginationBar v-model:page="page" :per-page="perPage" :total="total" />
  </AppShell>
</template>
