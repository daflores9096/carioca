<script setup>
import { computed, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth'

defineEmits(['logout'])
const auth = useAuthStore()
const route = useRoute()
const router = useRouter()
const sidebarOpen = ref(false)

const allLinks = [
  { to: '/', label: 'Inicio', icon: 'bi-house', admin: false },
  { to: '/items', label: 'Artículos', icon: 'bi-box-seam', admin: false },
  { to: '/ventas', label: 'Ventas', icon: 'bi-cart-check', admin: false },
  { to: '/compras', label: 'Compras', icon: 'bi-truck', admin: true },
  { to: '/clientes', label: 'Clientes', icon: 'bi-people', admin: false },
  { to: '/proveedores', label: 'Proveedores', icon: 'bi-building', admin: true },
  { to: '/inventarios', label: 'Inventario', icon: 'bi-clipboard-check', admin: true },
  { to: '/reportes', label: 'Reportes', icon: 'bi-graph-up', admin: true },
  { to: '/admin', label: 'Admin', icon: 'bi-shield-lock', admin: true },
  { to: '/cuenta', label: 'Cuenta', icon: 'bi-person-circle', admin: false },
]

const links = computed(() => allLinks.filter((l) => l.to !== '/cuenta' && (!l.admin || auth.isAdmin)))

const tabLinks = computed(() =>
  auth.isAdmin
    ? [
        { to: '/', label: 'Inicio', icon: 'bi-house' },
        { to: '/items', label: 'Artículos', icon: 'bi-box-seam' },
        { to: '/compras', label: 'Compras', icon: 'bi-truck' },
        { to: '/ventas', label: 'Ventas', icon: 'bi-cart-check' },
      ]
    : [
        { to: '/', label: 'Inicio', icon: 'bi-house' },
        { to: '/items', label: 'Artículos', icon: 'bi-box-seam' },
        { to: '/ventas', label: 'Ventas', icon: 'bi-cart-check' },
        { to: '/clientes', label: 'Clientes', icon: 'bi-people' },
      ]
)

function isActive(to) {
  return route.path === to || (to !== '/' && route.path.startsWith(to))
}

const pageTitle = computed(() => {
  const match = allLinks
    .filter((l) => l.to !== '/')
    .sort((a, b) => b.to.length - a.to.length)
    .find((l) => route.path === l.to || route.path.startsWith(`${l.to}/`))
  if (match) return match.label
  if (route.path === '/') return 'Inicio'
  return 'CARIOCA'
})

function go(to) {
  sidebarOpen.value = false
  router.push(to)
}

watch(
  () => route.fullPath,
  () => {
    sidebarOpen.value = false
  }
)
</script>

<template>
  <div class="app-shell" :class="{ 'app-shell--sidebar-open': sidebarOpen }">
    <div
      class="app-sidebar-backdrop d-print-none"
      aria-hidden="true"
      @click="sidebarOpen = false"
    ></div>

    <aside class="app-sidebar d-print-none" aria-label="Menú principal">
      <div class="app-sidebar__brand">
        <a href="#" class="app-sidebar__logo" @click.prevent="go('/')">CARIOCA</a>
        <a href="#" class="app-sidebar__user" @click.prevent="go('/cuenta')">
          <i class="bi bi-person-circle" aria-hidden="true"></i>
          <span>{{ auth.user?.usuario_nombre || 'Cuenta' }}</span>
        </a>
      </div>

      <nav class="app-sidebar__nav">
        <a
          v-for="l in links"
          :key="l.to"
          href="#"
          class="app-sidebar__link"
          :class="{ 'is-active': isActive(l.to) }"
          @click.prevent="go(l.to)"
        >
          <i :class="['bi', l.icon]" aria-hidden="true"></i>
          <span>{{ l.label }}</span>
        </a>
      </nav>
    </aside>

    <div class="app-main">
      <header class="app-topbar d-print-none">
        <h1 class="app-topbar__title">{{ pageTitle }}</h1>
        <button class="btn btn-sm btn-outline-light app-topbar__logout" type="button" @click="$emit('logout')">
          Cerrar sesión
        </button>
      </header>

      <main class="app-content">
        <slot />
      </main>
    </div>

    <nav class="app-tabbar d-print-none d-lg-none" aria-label="Navegación móvil">
      <button
        v-for="tab in tabLinks"
        :key="tab.to"
        type="button"
        class="app-tabbar__item"
        :class="{ 'is-active': isActive(tab.to) && !sidebarOpen }"
        @click="go(tab.to)"
      >
        <i :class="['bi', tab.icon]" aria-hidden="true"></i>
        <span>{{ tab.label }}</span>
      </button>
      <button
        type="button"
        class="app-tabbar__item"
        :class="{ 'is-active': sidebarOpen }"
        aria-label="Menú"
        @click="sidebarOpen = !sidebarOpen"
      >
        <i class="bi bi-list" aria-hidden="true"></i>
        <span>Menú</span>
      </button>
    </nav>
  </div>
</template>
