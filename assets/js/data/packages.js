import { apiFetch, data } from '@satispress/utils'

const { createReduxStore, register } = data

const ROUTE = '/satispress/v1'

// The details that the package manager shows.
const FIELDS = 'slug,name,type,author'

export const STORE_KEY = 'satispress/packages'

const isSame = (a, b) => a.slug === b.slug && a.type === b.type

const sortByName = (items) => [...items].sort((a, b) => a.name.localeCompare(b.name))

// SatisPress saves the list of packages as a whole, so only change it once at a time.
let lastChange = Promise.resolve()

const afterLastChange = (change) => {
  const result = lastChange.then(change)
  lastChange = result.catch(() => {})
  return result
}

const store = createReduxStore(STORE_KEY, {
  reducer (state = {}, action) {
    switch (action.type) {
      case 'ADD_PACKAGE':
        return {
          ...state,
          packages: sortByName([
            ...state.packages.filter((item) => !isSame(item, action.item)),
            action.item
          ])
        }

      case 'REMOVE_PACKAGE':
        return {
          ...state,
          packages: state.packages.filter((item) => !isSame(item, action.item))
        }

      case 'SET_ITEMS':
        return {
          ...state,
          [action.group]: sortByName(action.items)
        }
    }

    return state
  },

  actions: {
    addPackage: ({ slug, type }) => async ({ dispatch }) => {
      const item = await afterLastChange(() => apiFetch({
        path: `${ROUTE}/packages`,
        method: 'POST',
        data: { slug, type }
      }))

      dispatch({ type: 'ADD_PACKAGE', item })
    },

    removePackage: ({ slug, type }) => async ({ dispatch }) => {
      await afterLastChange(() => apiFetch({
        path: `${ROUTE}/packages/${encodeURIComponent(slug)}?type=${type}`,
        method: 'DELETE'
      }))

      dispatch({ type: 'REMOVE_PACKAGE', item: { slug, type } })
    },

    setItems: (group, items) => ({ type: 'SET_ITEMS', group, items })
  },

  // These are undefined until they've loaded.
  selectors: {
    getPackages: (state) => state.packages,
    getPlugins: (state) => state.plugins,
    getThemes: (state) => state.themes
  },

  resolvers: {
    getPackages: () => async ({ dispatch }) => {
      dispatch.setItems('packages', await apiFetch({ path: `${ROUTE}/packages` }))
    },

    getPlugins: () => async ({ dispatch }) => {
      dispatch.setItems('plugins', await apiFetch({ path: `${ROUTE}/plugins?_fields=${FIELDS}` }))
    },

    getThemes: () => async ({ dispatch }) => {
      dispatch.setItems('themes', await apiFetch({ path: `${ROUTE}/themes?_fields=${FIELDS}` }))
    }
  }
})

register(store)
