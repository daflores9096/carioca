<script setup>
import { onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { itemsApi } from '../../api/items'
import { useAuthLayout } from '../../composables/useAuthLayout'
import { useInfiniteList } from '../../composables/useInfiniteList'
import AppShell from '../../components/AppShell.vue'
import PageHeader from '../../components/PageHeader.vue'
import DataToolbar from '../../components/DataToolbar.vue'
import ListPanel from '../../components/ListPanel.vue'
import { sortIconClass, sortThClass } from '../../utils/sortUi'

const { auth, logout } = useAuthLayout()
const router = useRouter()

const {
  q,
  sort,
  dir,
  rows,
  loading,
  loadingMore,
  error,
  hasMore,
  statusText,
  sentinel,
  resetAndLoad,
  toggleSort,
} = useInfiniteList(
  ({ page, perPage, q, sort, dir }) => itemsApi.list({ q, page, per_page: perPage, sort, dir }),
  { pageSize: 200, defaultSort: 'nom_item' }
)

function editPath(cod) {
  return `/items/${encodeURIComponent(cod)}`
}

function viewPath(cod) {
  return `/items/${encodeURIComponent(cod)}/ver`
}

async function remove(row) {
  if (!confirm(`¿Eliminar artículo ${row.cod_item}?`)) return
  try {
    await itemsApi.remove(row.cod_item)
    await resetAndLoad()
  } catch (e) {
    alert(e.message)
  }
}

onMounted(resetAndLoad)
</script>

<template>
  <AppShell @logout="logout">
    <PageHeader title="Artículos" subtitle="Catálogo e existencias">
      <template #actions>
        <button v-if="auth.isAdmin" class="btn btn-carioca" type="button" @click="router.push('/items/nuevo')">
          Nuevo artículo
        </button>
      </template>
    </PageHeader>

    <DataToolbar v-model="q" placeholder="Código, nombre o detalle…" @search="resetAndLoad()" />
    <div v-if="error" class="alert alert-danger">{{ error }}</div>

    <ListPanel :loading="loading" :empty="rows.length === 0" :col-span="6">
      <template #head>
        <tr>
          <th :class="sortThClass(sort, 'cod_item')" role="button" @click="toggleSort('cod_item')">
            <span class="sort-th-inner">Código <i :class="sortIconClass(sort, dir, 'cod_item')" aria-hidden="true"></i></span>
          </th>
          <th :class="sortThClass(sort, 'nom_item')" role="button" @click="toggleSort('nom_item')">
            <span class="sort-th-inner">Nombre <i :class="sortIconClass(sort, dir, 'nom_item')" aria-hidden="true"></i></span>
          </th>
          <th>Unidad</th>
          <th :class="sortThClass(sort, 'precio_item', 'end')" role="button" @click="toggleSort('precio_item')">
            <span class="sort-th-inner">Precio <i :class="sortIconClass(sort, dir, 'precio_item')" aria-hidden="true"></i></span>
          </th>
          <th :class="sortThClass(sort, 'existencia', 'end')" role="button" @click="toggleSort('existencia')">
            <span class="sort-th-inner">Existencia <i :class="sortIconClass(sort, dir, 'existencia')" aria-hidden="true"></i></span>
          </th>
          <th></th>
        </tr>
      </template>
      <tr v-for="row in rows" :key="row.cod_item">
        <td><code>{{ row.cod_item }}</code></td>
        <td>{{ row.nom_item }}</td>
        <td>{{ row.unid_item }}</td>
        <td class="text-end">{{ Number(row.precio_item).toFixed(2) }}</td>
        <td class="text-end" :class="{ 'text-danger fw-semibold': row.existencia <= row.exi_min }">
          {{ Number(row.existencia).toFixed(2) }}
        </td>
        <td class="text-end text-nowrap">
          <button class="btn btn-sm btn-outline-dark me-1" type="button" title="Ver" aria-label="Ver" @click="router.push(viewPath(row.cod_item))">
            <i class="bi bi-eye" aria-hidden="true"></i>
          </button>
          <button class="btn btn-sm btn-outline-primary me-1" type="button" title="Editar" aria-label="Editar" @click="router.push(editPath(row.cod_item))">
            <i class="bi bi-pencil" aria-hidden="true"></i>
          </button>
          <button v-if="auth.isAdmin" class="btn btn-sm btn-outline-danger" type="button" title="Eliminar" aria-label="Eliminar" @click="remove(row)">
            <i class="bi bi-trash" aria-hidden="true"></i>
          </button>
        </td>
      </tr>
    </ListPanel>

    <div ref="sentinel" class="py-1" aria-hidden="true"></div>
    <div v-if="loadingMore" class="text-center text-secondary small py-2">Cargando más…</div>
    <div v-else-if="rows.length > 0 && !hasMore" class="text-center text-secondary small py-2">No hay más resultados</div>
    <div v-if="statusText" class="small text-secondary mt-2">{{ statusText }}</div>
  </AppShell>
</template>
