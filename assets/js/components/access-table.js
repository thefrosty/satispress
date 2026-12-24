import { components, element, html, i18n } from '@satispress/utils'

const { Button, __experimentalConfirmDialog: ConfirmDialog, VisuallyHidden } = components
const { Fragment, useState } = element
const { __, sprintf } = i18n

function AccessTableRow ({ apiKey, onReplace, onRevoke }) {
  return html`
    <tr>
      <th scope="row">${apiKey.name}</th>
      <td className="column-user">${apiKey.user_login}</td>
      <td className="column-key">
        <code>
          <span aria-hidden="true">…</span>
          <${VisuallyHidden}>${__('Ends in', 'satispress')}${' '}</${VisuallyHidden}>
          ${apiKey.last_four}
        </code>
      </td>
      <td>${apiKey.last_used || __('Never', 'satispress')}</td>
      <td>${apiKey.created}</td>
      <td className="column-actions">
        <${Button}
          variant="tertiary"
          aria-label=${
            /* translators: %s: API key name */
            sprintf(__('Replace "%s"', 'satispress'), apiKey.name)
          }
          onClick=${() => onReplace(apiKey)}
        >
          ${__('Replace', 'satispress')}
        </${Button}>
        <${Button}
          variant="tertiary"
          isDestructive
          aria-label=${
            /* translators: %s: API key name */
            sprintf(__('Revoke "%s"', 'satispress'), apiKey.name)
          }
          onClick=${() => onRevoke(apiKey)}
        >
          ${__('Revoke', 'satispress')}
        </${Button}>
      </td>
    </tr>
  `
}

function AccessTable ({ apiKeys, onReplace, onRevoke }) {
  const [replacing, setReplacing] = useState(null)
  const [revoking, setRevoking] = useState(null)

  if (!apiKeys.length) {
    return html`<p>${__('There are no API keys for this user yet.', 'satispress')}</p>`
  }

  return html`
    <${Fragment}>
      <div className="satispress-table-scroll">
        <table className="satispress-api-key-table widefat striped">
          <caption className="screen-reader-text">${__('API keys', 'satispress')}</caption>
          <thead>
            <tr>
              <th scope="col">${__('Name', 'satispress')}</th>
              <th scope="col" className="column-user">${__('User', 'satispress')}</th>
              <th scope="col">${__('API key', 'satispress')}</th>
              <th scope="col">${__('Last used', 'satispress')}</th>
              <th scope="col">${__('Created', 'satispress')}</th>
              <th scope="col"><span className="screen-reader-text">${__('Actions', 'satispress')}</span></th>
            </tr>
          </thead>
          <tbody>
            ${apiKeys.map((apiKey) => html`
              <${AccessTableRow}
                key=${apiKey.id}
                apiKey=${apiKey}
                onReplace=${setReplacing}
                onRevoke=${setRevoking}
              />
            `)}
          </tbody>
        </table>
      </div>
      <${ConfirmDialog}
        isOpen=${replacing !== null}
        contentLabel=${__('Replace the API key', 'satispress')}
        confirmButtonText=${__('Replace', 'satispress')}
        onCancel=${() => setReplacing(null)}
        onConfirm=${() => {
          onReplace(replacing)
          setReplacing(null)
        }}
      >
        ${
          /* translators: %s: API key name */
          sprintf(__('Replace "%s" with a new API key? Anything that uses the current one loses access until you change it.', 'satispress'), replacing?.name)
        }
      </${ConfirmDialog}>
      <${ConfirmDialog}
        isOpen=${revoking !== null}
        contentLabel=${__('Revoke the API key', 'satispress')}
        confirmButtonText=${__('Revoke', 'satispress')}
        onCancel=${() => setRevoking(null)}
        onConfirm=${() => {
          onRevoke(revoking)
          setRevoking(null)
        }}
      >
        ${
          /* translators: %s: API key name */
          sprintf(__('Revoke "%s"? Anything that uses this API key loses access right away.', 'satispress'), revoking?.name)
        }
      </${ConfirmDialog}>
    </${Fragment}>
  `
}

export default AccessTable
