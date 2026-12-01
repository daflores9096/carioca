import { computed, ref, watch } from 'vue'

/**
 * Infinite list: loads `pageSize` rows at a time and appends on sentinel intersection.
 *
 * @param {(args: { page: number, perPage: number, q: string, sort: string, dir: string }) => Promise<{ data?: unknown[], total?: number }>} fetcher
 * @param {{ pageSize?: number, defaultSort: string }} options
 */
export function useInfiniteList(fetcher, { pageSize = 200, defaultSort }) {
  const q = ref('')
  const sort = ref(defaultSort)
  const dir = ref('asc')
  const page = ref(0)
  const total = ref(0)
  const rows = ref([])
  const loading = ref(false)
  const loadingMore = ref(false)
  const error = ref('')
  const sentinel = ref(null)
  let requestId = 0

  const hasMore = computed(() => rows.value.length < total.value)
  const statusText = computed(() => {
    if (total.value === 0 && !loading.value) return ''
    if (rows.value.length === 0) return ''
    return `Mostrando ${rows.value.length} de ${total.value}`
  })

  async function fetchPage(nextPage, { append }) {
    const id = ++requestId
    if (append) loadingMore.value = true
    else loading.value = true
    error.value = ''

    try {
      const data = await fetcher({
        page: nextPage,
        perPage: pageSize,
        q: q.value,
        sort: sort.value,
        dir: dir.value,
      })
      if (id !== requestId) return

      const batch = data.data || []
      total.value = Number(data.total) || 0
      page.value = nextPage
      rows.value = append ? rows.value.concat(batch) : batch
    } catch (e) {
      if (id !== requestId) return
      error.value = e.message || 'Error al cargar'
      if (!append) {
        rows.value = []
        total.value = 0
        page.value = 0
      }
    } finally {
      if (id === requestId) {
        loading.value = false
        loadingMore.value = false
      }
    }
  }

  function resetAndLoad() {
    page.value = 0
    rows.value = []
    total.value = 0
    return fetchPage(1, { append: false })
  }

  function toggleSort(col) {
    if (sort.value === col) dir.value = dir.value === 'asc' ? 'desc' : 'asc'
    else {
      sort.value = col
      dir.value = 'asc'
    }
    resetAndLoad()
  }

  function loadMore() {
    if (loading.value || loadingMore.value || !hasMore.value) return
    fetchPage(page.value + 1, { append: true })
  }

  watch(sentinel, (el, _prev, onCleanup) => {
    if (!el || typeof IntersectionObserver === 'undefined') return
    const obs = new IntersectionObserver(
      (entries) => {
        if (entries.some((e) => e.isIntersecting)) loadMore()
      },
      { root: null, rootMargin: '160px 0px', threshold: 0 }
    )
    obs.observe(el)
    onCleanup(() => obs.disconnect())
  })

  return {
    q,
    sort,
    dir,
    rows,
    total,
    loading,
    loadingMore,
    error,
    hasMore,
    statusText,
    sentinel,
    resetAndLoad,
    toggleSort,
    loadMore,
  }
}
