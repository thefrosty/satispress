import { a11y, components, data, element, getErrorMessage, getModuleData, html, i18n } from '@satispress/utils'
import AccessTable from '@satispress/components/access-table'
import ApiKeyForm from '@satispress/components/api-key-form'
import NewApiKey from '@satispress/components/new-api-key'
import { STORE_KEY } from '@satispress/data/access'

const { Notice, Spinner } = components
const { useDispatch, useSelect } = data
const { createRoot, useRef, useState } = element
const { __, sprintf } = i18n

const { canSelectUser, capability, editedUserId } = getModuleData('@satispress/access')

function App () {
  const [userId, setUserId] = useState(editedUserId)
  const [newApiKey, setNewApiKey] = useState(null)
  const [error, setError] = useState('')
  const formRef = useRef()

  const { createApiKey, replaceApiKey, revokeApiKey } = useDispatch(STORE_KEY)
  const { apiKeys, loadingError } = useSelect((select) => ({
    apiKeys: select(STORE_KEY).getApiKeys(userId),
    loadingError: select(STORE_KEY).getResolutionError('getApiKeys', [userId])
  }), [userId])

  const onSelectUser = (id) => {
    setUserId(id)
    setNewApiKey(null)
    setError('')
  }

  const onCreate = async (name) => {
    setError('')
    setNewApiKey(null)

    try {
      setNewApiKey(await createApiKey(name, userId))
      return true
    } catch (createError) {
      setError(getErrorMessage(createError))
      return false
    }
  }

  const onReplace = async (apiKey) => {
    setError('')
    setNewApiKey(null)

    try {
      setNewApiKey(await replaceApiKey(apiKey.id, userId))
    } catch (replaceError) {
      setError(getErrorMessage(replaceError))
    }
  }

  const onRevoke = async (apiKey) => {
    setError('')

    try {
      await revokeApiKey(apiKey.id, userId)

      if (newApiKey?.id === apiKey.id) {
        setNewApiKey(null)
      }

      /* translators: %s: API key name */
      a11y.speak(sprintf(__('Revoked the API key "%s".', 'satispress'), apiKey.name), 'assertive')
      // The button that had the focus is gone.
      formRef.current?.focus()
    } catch (revokeError) {
      setError(getErrorMessage(revokeError))
    }
  }

  const onCloseNewApiKey = () => {
    setNewApiKey(null)
    // The button that had the focus is gone.
    formRef.current?.focus()
  }

  const message = error || (loadingError && getErrorMessage(loadingError))

  return html`
    <div className="satispress-access">
      ${message && html`
        <${Notice} status="error" isDismissible=${false}>${message}</${Notice}>
      `}
      ${newApiKey && html`
        <${NewApiKey} key=${newApiKey.id} apiKey=${newApiKey} onClose=${onCloseNewApiKey} />
      `}
      <${ApiKeyForm}
        ref=${formRef}
        canSelectUser=${canSelectUser}
        capability=${capability}
        userId=${userId}
        onSelectUser=${onSelectUser}
        onSubmit=${onCreate}
      />
      ${apiKeys && html`<${AccessTable} apiKeys=${apiKeys} onReplace=${onReplace} onRevoke=${onRevoke} />`}
      ${!apiKeys && !loadingError && html`<${Spinner} />`}
    </div>
  `
}

const container = document.getElementById('satispress-api-key-manager')

if (container) {
  createRoot(container).render(html`<${App} />`)
}
