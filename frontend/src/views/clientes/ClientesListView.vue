<script setup>
import { onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { api, qs } from '../../api/client'
import { useAuthLayout } from '../../composables/useAuthLayout'
import { useInfiniteList } from '../../composables/useInfiniteList'
import AppShell from '../../components/AppShell.vue'
import PageHeader from '../../components/PageHeader.vue'
import DataToolbar from '../../components/DataToolbar.vue'
import ListPanel from '../../components/ListPanel.vue'
import { sortIconClass, sortThClass } from '../../utils/sortUi'

const { logout } = useAuthLayout()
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
  ({ page, perPage, q, sort, dir }) =>
    api.get(`/api/clientes${qs({ q, page, per_page: perPage, sort, dir })}`),
  { pageSize: 200, defaultSort: 'nom_cli' }
)

async function remove(row) {
  if (!confirm(`¿Eliminar cliente ${row.nom_cli}?`)) return
  try {
    await api.delete(`/api/clientes/${row.cod_cli}`)
    await resetAndLoad()
  } catch (e) {
    alert(e.message)
  }
}

onMounted(resetAndLoad)
</script>

<template>
  <AppShell @logout="logout">
    <PageHeader title="Clientes" subtitle="Contactos de venta">
      <template #actions>
        <button class="btn btn-carioca" type="button" @click="router.push('/clientes/nuevo')">Nuevo cliente</button>
      </template>
    </PageHeader>

    <DataToolbar v-model="q" placeholder="Nombre, ciudad, teléfono…" @search="resetAndLoad()" />
    <div v-if="error" class="alert alert-danger">{{ error }}</div>

    <ListPanel :loading="loading" :empty="rows.length === 0" :col-span="5">
      <template #head>
        <tr>
          <th :class="sortThClass(sort, 'cod_cli')" role="button" @click="toggleSort('cod_cli')">
            <span class="sort-th-inner">Código <i :class="sortIconClass(sort, dir, 'cod_cli')" aria-hidden="true"></i></span>
          </th>
          <th :class="sortThClass(sort, 'nom_cli')" role="button" @click="toggleSort('nom_cli')">
            <span class="sort-th-inner">Nombre <i :class="sortIconClass(sort, dir, 'nom_cli')" aria-hidden="true"></i></span>
          </th>
          <th :class="sortThClass(sort, 'ciudad_cli')" role="button" @click="toggleSort('ciudad_cli')">
            <span class="sort-th-inner">Ciudad <i :class="sortIconClass(sort, dir, 'ciudad_cli')" aria-hidden="true"></i></span>
          </th>
          <th>Teléfono</th>
          <th></th>
        </tr>
      </template>
      <tr v-for="row in rows" :key="row.cod_cli">
        <td>{{ row.cod_cli }}</td>
        <td>{{ row.nom_cli }}</td>
        <td>{{ row.ciudad_cli }}</td>
        <td>{{ row.tel_cli }}</td>
        <td class="text-end text-nowrap">
          <button
            class="btn btn-sm btn-outline-dark me-1"
            type="button"
            title="Ver"
            aria-label="Ver"
            @click="router.push(`/clientes/${row.cod_cli}/movimientos`)"
          >
            <i class="bi bi-eye" aria-hidden="true"></i>
          </button>
          <button class="btn btn-sm btn-outline-primary me-1" type="button" title="Editar" aria-label="Editar" @click="router.push(`/clientes/${row.cod_cli}`)">
            <i class="bi bi-pencil" aria-hidden="true"></i>
          </button>
          <button class="btn btn-sm btn-outline-danger" type="button" title="Eliminar" aria-label="Eliminar" @click="remove(row)">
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
