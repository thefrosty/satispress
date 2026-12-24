import { components, element, html, i18n } from '@satispress/utils'
import CopyField from '@satispress/components/copy-field'

const { Button } = components
const { useEffect, useRef } = element
const { __, sprintf } = i18n

/**
 * Shows a key that was just created. SatisPress only stores its hash, so it can't be shown again.
 */
function NewApiKey ({ apiKey, onClose }) {
  const fieldRef = useRef()

  useEffect(() => fieldRef.current?.focus(), [])

  return html`
    <div className="satispress-new-api-key" role="group" aria-label=${__('New API key', 'satispress')}>
      <${CopyField}
        ref=${fieldRef}
        label=${
          /* translators: %s: API key name */
          sprintf(__('API key for "%s"', 'satispress'), apiKey.name)
        }
        help=${__('Copy it now. For your security, you can’t see it again.', 'satispress')}
        copyLabel=${__('Copy the API key', 'satispress')}
        value=${apiKey.token}
      />
      <${Button} variant="tertiary" onClick=${onClose}>${__('Done', 'satispress')}</${Button}>
    </div>
  `
}

export default NewApiKey
