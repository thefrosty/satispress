import { components, compose, element, html, i18n } from '@satispress/utils'
import Release from '@satispress/components/release'

const { Button, ExternalLink } = components
const { useInstanceId } = compose
const { Fragment, useState } = element
const { __, sprintf } = i18n

function Detail ({ children, label }) {
  return html`
    <div>
      <dt>${label}</dt>
      <dd>${children}</dd>
    </div>
  `
}

/**
 * Buttons for a package's releases. The selected one shows how to install it.
 */
function Releases ({ composerName, releases }) {
  const [selectedVersion, setSelectedVersion] = useState(null)
  const releaseId = useInstanceId(Releases, 'satispress-release')
  const selectedRelease = releases.find(({ version }) => version === selectedVersion)

  return html`
    <${Fragment}>
      <div className="satispress-package__releases">
        ${releases.map(({ version }) => html`
          <${Button}
            key=${version}
            variant="secondary"
            size="small"
            isPressed=${version === selectedVersion}
            aria-pressed=${undefined}
            aria-expanded=${version === selectedVersion}
            aria-controls=${releaseId}
            aria-label=${
              /* translators: %s: version number */
              sprintf(__('Version %s', 'satispress'), version)
            }
            onClick=${() => setSelectedVersion(version === selectedVersion ? null : version)}
          >
            ${version}
          </${Button}>
        `)}
      </div>
      <div id=${releaseId}>
        ${selectedRelease && html`<${Release} composerName=${composerName} ...${selectedRelease} />`}
      </div>
    </${Fragment}>
  `
}

/**
 * A package's details.
 */
function Package ({ author, author_url: authorUrl, composer, description, homepage, name, releases }) {
  const headingId = useInstanceId(Package, 'satispress-package')

  return html`
    <section className="satispress-package" aria-labelledby=${headingId}>
      <h2 id=${headingId}>${composer.name}</h2>
      ${description && html`<p>${description}</p>`}
      <dl>
        <${Detail} label=${__('Name', 'satispress')}>${name}</${Detail}>
        ${homepage && html`
          <${Detail} label=${__('Homepage', 'satispress')}>
            <${ExternalLink} href=${homepage}>${homepage}</${ExternalLink}>
          </${Detail}>
        `}
        ${author && html`
          <${Detail} label=${__('Author', 'satispress')}>
            ${authorUrl ? html`<${ExternalLink} href=${authorUrl}>${author}</${ExternalLink}>` : author}
          </${Detail}>
        `}
        <${Detail} label=${__('Package type', 'satispress')}><code>${composer.type}</code></${Detail}>
        <${Detail} label=${__('Releases', 'satispress')}>
          ${releases.length > 0
            ? html`<${Releases} composerName=${composer.name} releases=${releases} />`
            : __('There are no releases yet.', 'satispress')}
        </${Detail}>
      </dl>
    </section>
  `
}

export default Package
