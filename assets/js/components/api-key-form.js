import { components, element, html, i18n } from '@satispress/utils'
import UserSearch from '@satispress/components/user-search'

const { Button, TextControl } = components
const { forwardRef, useState } = element
const { __ } = i18n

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
        <${UserSearch} capability=${capability} userId=${userId} onChange=${onSelectUser} />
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
