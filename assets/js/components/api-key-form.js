import { components, data, element, html, i18n } from '@satispress/utils'

const { Button, SelectControl, TextControl } = components
const { useSelect } = data
const { forwardRef, useState } = element
const { __ } = i18n

const MAXIMUM_USERS = 100

function UserSelect ({ capability, onChange, userId }) {
  const users = useSelect((select) => select('core').getUsers({
    _fields: 'id,name',
    capabilities: capability,
    context: 'view',
    per_page: MAXIMUM_USERS
  }), [capability])

  const options = users
    ? users.map(({ id, name }) => ({ value: id, label: name }))
    : [{ value: userId, label: __('Loading…', 'satispress') }]

  return html`
    <${SelectControl}
      label=${__('User', 'satispress')}
      options=${options}
      value=${userId}
      onChange=${(value) => onChange(Number(value))}
      __nextHasNoMarginBottom
      __next40pxDefaultSize
    />
  `
}

/**
 * Form that creates an API key. Its ref is the name field.
 */
const ApiKeyForm = forwardRef(({ canSelectUser, capability, onSelectUser, onSubmit, userId }, ref) => {
  const [name, setName] = useState('')
  const [isSaving, setIsSaving] = useState(false)

  const onFormSubmit = async (event) => {
    event.preventDefault()
    // The form is inside the profile form on user screens.
    event.stopPropagation()

    if (!name.trim() || isSaving) {
      return
    }

    setIsSaving(true)

    if (await onSubmit(name.trim())) {
      setName('')
    }

    setIsSaving(false)
  }

  // Forms can't be nested, so on user screens this isn't one, and the Enter key needs its own handler.
  const onKeyDown = (event) => {
    if (event.key === 'Enter') {
      onFormSubmit(event)
    }
  }

  return html`
    <div className="satispress-api-key-form" role="group" aria-label=${__('Create an API key', 'satispress')}>
      ${canSelectUser && html`
        <${UserSelect} capability=${capability} userId=${userId} onChange=${onSelectUser} />
      `}
      <${TextControl}
        ref=${ref}
        label=${__('Name', 'satispress')}
        help=${__('Describe what uses it, such as a project or a server.', 'satispress')}
        value=${name}
        onChange=${setName}
        onKeyDown=${onKeyDown}
        autoComplete="off"
        data-1p-ignore
        __nextHasNoMarginBottom
        __next40pxDefaultSize
      />
      <${Button}
        variant="primary"
        accessibleWhenDisabled
        disabled=${!name.trim() || isSaving}
        isBusy=${isSaving}
        onClick=${onFormSubmit}
        __next40pxDefaultSize
      >
        ${__('Create API key', 'satispress')}
      </${Button}>
    </div>
  `
})

export default ApiKeyForm
