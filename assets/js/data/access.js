import { apiFetch, data } from '@satispress/utils'

const { createReduxStore, register } = data

const ROUTE = '/satispress/v1/apikeys'

export const STORE_KEY = 'satispress/access'

const DEFAULT_STATE = {
  // API keys by user ID.
  apiKeys: {}
}

const store = createReduxStore(STORE_KEY, {
  reducer (state = DEFAULT_STATE, action) {
    switch (action.type) {
      case 'SET_API_KEYS':
        return {
          ...state,
          apiKeys: {
            ...state.apiKeys,
            [action.userId]: action.apiKeys
          }
        }
    }

    return state
  },

  actions: {
    setApiKeys: (userId, apiKeys) => ({ type: 'SET_API_KEYS', userId, apiKeys }),

    /**
     * Create an API key. The result has the key itself, which the store doesn't keep.
     */
    createApiKey: (name, userId) => async ({ dispatch, select }) => {
      const { token, ...apiKey } = await apiFetch({
        path: ROUTE,
        method: 'POST',
        data: { name, user: userId }
      })

      dispatch.setApiKeys(userId, [...(select.getApiKeys(userId) || []), apiKey])

      return { ...apiKey, token }
    },

    /**
     * Replace an API key with a new one. The result has the key itself, which the store doesn't keep.
     */
    replaceApiKey: (id, userId) => async ({ dispatch, select }) => {
      const { token, ...apiKey } = await apiFetch({
        path: `${ROUTE}/${id}/replace`,
        method: 'POST',
        data: { user: userId }
      })

      dispatch.setApiKeys(userId, select.getApiKeys(userId).map((current) => current.id === id ? apiKey : current))

      return { ...apiKey, token }
    },

    revokeApiKey: (id, userId) => async ({ dispatch, select }) => {
      await apiFetch({
        path: `${ROUTE}/${id}?user=${userId}`,
        method: 'DELETE'
      })

      dispatch.setApiKeys(userId, select.getApiKeys(userId).filter((apiKey) => apiKey.id !== id))
    }
  },

  selectors: {
    // Undefined until the keys have loaded.
    getApiKeys: (state, userId) => state.apiKeys[userId]
  },

  resolvers: {
    getApiKeys: (userId) => async ({ dispatch }) => {
      if (userId) {
        dispatch.setApiKeys(userId, await apiFetch({ path: `${ROUTE}?user=${userId}` }))
      }
    }
  }
})

register(store)
