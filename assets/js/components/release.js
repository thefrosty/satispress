import { components, html, i18n } from '@satispress/utils'
import CopyField from '@satispress/components/copy-field'

const { Button } = components
const { __, sprintf } = i18n

/**
 * The ways to install a release.
 */
function Release ({ composerName, url, version }) {
  return html`
    <div className="satispress-release">
      <${CopyField}
        label=${__('Command', 'satispress')}
        copyLabel=${__('Copy the command', 'satispress')}
        value=${`composer require ${composerName}:${version}`}
      />
      <${CopyField}
        label=${
          /* translators: %s: composer.json */
          sprintf(__('Line in %s', 'satispress'), 'composer.json')
        }
        copyLabel=${
          /* translators: %s: composer.json */
          sprintf(__('Copy the line for %s', 'satispress'), 'composer.json')
        }
        value=${`"${composerName}": "${version}"`}
      />
      <${CopyField}
        label=${__('Download URL', 'satispress')}
        copyLabel=${__('Copy the download URL', 'satispress')}
        value=${url}
      />
      <${Button} variant="secondary" href=${url} __next40pxDefaultSize>
        ${
          /* translators: %s: version number */
          sprintf(__('Download %s', 'satispress'), version)
        }
      </${Button}>
    </div>
  `
}

export default Release
