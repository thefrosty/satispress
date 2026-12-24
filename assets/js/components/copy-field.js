import { a11y, components, compose, element, html, i18n } from '@satispress/utils'

const { Button, TextControl } = components
const { useCopyToClipboard } = compose
const { forwardRef } = element
const { __ } = i18n

const selectText = (event) => event.target.select()

/**
 * Read-only text with a button that copies it.
 */
const CopyField = forwardRef(({ copyLabel, help, label, value }, ref) => {
  const copyRef = useCopyToClipboard(value, () => a11y.speak(__('Copied.', 'satispress'), 'assertive'))

  return html`
    <div className="satispress-copy-field">
      <${TextControl}
        ref=${ref}
        label=${label}
        help=${help}
        value=${value}
        onChange=${() => {}}
        onFocus=${selectText}
        readOnly
        __nextHasNoMarginBottom
        __next40pxDefaultSize
      />
      <${Button} ref=${copyRef} variant="secondary" aria-label=${copyLabel} __next40pxDefaultSize>
        ${__('Copy', 'satispress')}
      </${Button}>
    </div>
  `
})

export default CopyField
