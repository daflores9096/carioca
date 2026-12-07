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

const { logout } = useAuthLayout()
const router = useRouter()

const q = ref('')
const page = ref(1)
const perPage = 25
const total = ref(0)
const rows = ref([])
const loading = ref(false)
const error = ref('')
const sort = ref('id_inv')
const dir = ref('desc')
let requestId = 0

async function load() {
  const id = ++requestId
  loading.value = true
  error.value = ''
  try {
    const data = await api.get(`/api/inventarios${qs({ q: q.value, page: page.value, per_page: perPage, sort: sort.value, dir: dir.value })}`)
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
    dir.value = 'desc'
  }
  page.value = 1
  load()
}

async function anular(row) {
  const msg = row.is_aplicado
    ? `¿Anular inventario #${row.id_inv}? Se restaurará el stock al snapshot del sistema.`
    : `¿Eliminar inventario pendiente #${row.id_inv}?`
  if (!confirm(msg)) return
  try {
    await api.delete(`/api/inventarios/${row.id_inv}`)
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
    <PageHeader title="Inventario físico" subtitle="Conteos y aplicación de existencias">
      <template #actions>
        <button class="btn btn-carioca" type="button" @click="router.push('/inventarios/nuevo')">Nuevo inventario</button>
      </template>
    </PageHeader>

    <DataToolbar v-model="q" placeholder="N°, descripción o estado…" @search="page = 1; load()" />
    <div v-if="error" class="alert alert-danger">{{ error }}</div>

    <ListPanel :loading="loading" :empty="rows.length === 0" :col-span="6">
      <template #head>
        <tr>
          <th :class="sortThClass(sort, 'id_inv')" role="button" @click="toggleSort('id_inv')">
            <span class="sort-th-inner">N° <i :class="sortIconClass(sort, dir, 'id_inv')" aria-hidden="true"></i></span>
          </th>
          <th :class="sortThClass(sort, 'fecha_lev')" role="button" @click="toggleSort('fecha_lev')">
            <span class="sort-th-inner">Fecha lev. <i :class="sortIconClass(sort, dir, 'fecha_lev')" aria-hidden="true"></i></span>
          </th>
          <th :class="sortThClass(sort, 'descripcion')" role="button" @click="toggleSort('descripcion')">
            <span class="sort-th-inner">Descripción <i :class="sortIconClass(sort, dir, 'descripcion')" aria-hidden="true"></i></span>
          </th>
          <th :class="sortThClass(sort, 'estado')" role="button" @click="toggleSort('estado')">
            <span class="sort-th-inner">Estado <i :class="sortIconClass(sort, dir, 'estado')" aria-hidden="true"></i></span>
          </th>
          <th :class="sortThClass(sort, 'fecha_ap')" role="button" @click="toggleSort('fecha_ap')">
            <span class="sort-th-inner">Fecha apl. <i :class="sortIconClass(sort, dir, 'fecha_ap')" aria-hidden="true"></i></span>
          </th>
          <th></th>
        </tr>
      </template>
      <tr v-for="row in rows" :key="row.id_inv">
        <td>{{ row.id_inv }}</td>
        <td>{{ row.fecha_lev }}</td>
        <td>{{ row.descripcion || '—' }}</td>
        <td>
          <span class="badge" :class="row.is_pendiente ? 'text-bg-warning' : 'text-bg-success'">{{ row.estado }}</span>
        </td>
        <td>{{ row.fecha_ap || '—' }}</td>
        <td class="text-end text-nowrap">
          <button class="btn btn-sm btn-outline-dark me-1" type="button" title="Ver" aria-label="Ver" @click="router.push(`/inventarios/${row.id_inv}`)">
            <i class="bi bi-eye" aria-hidden="true"></i>
          </button>
          <button
            v-if="row.is_pendiente"
            class="btn btn-sm btn-outline-primary me-1"
            type="button"
            title="Editar"
            aria-label="Editar"
            @click="router.push(`/inventarios/${row.id_inv}/editar`)"
          >
            <i class="bi bi-pencil" aria-hidden="true"></i>
          </button>
          <button class="btn btn-sm btn-outline-danger" type="button" title="Anular" aria-label="Anular" @click="anular(row)">
            <i class="bi bi-trash" aria-hidden="true"></i>
          </button>
        </td>
      </tr>
    </ListPanel>
    <PaginationBar v-model:page="page" :per-page="perPage" :total="total" />
  </AppShell>
</template>
