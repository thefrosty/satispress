import { components, data, element, getErrorMessage, getModuleData, html, i18n } from '@satispress/utils'
import Package from '@satispress/components/package'
import PackageManager from '@satispress/components/package-manager'
import { STORE_KEY } from '@satispress/data/packages'

const { Button, Notice, Placeholder, Spinner } = components
const { useSelect } = data
const { createRoot, Fragment, useState } = element
const { __ } = i18n

const { canManagePackages } = getModuleData('@satispress/repository')

function Repository ({ packages, onManage }) {
  if (packages.length === 0) {
    return html`
      <${Placeholder}
        label=${__('No packages yet', 'satispress')}
        instructions=${__('Choose the plugins and themes that you want to install with Composer.', 'satispress')}
      >
        ${canManagePackages && html`
          <${Button} variant="primary" onClick=${onManage} __next40pxDefaultSize>
            ${__('Add packages', 'satispress')}
          </${Button}>
        `}
      </${Placeholder}>
    `
  }

  return html`
    <${Fragment}>
      ${canManagePackages && html`
        <${Button} variant="primary" onClick=${onManage} __next40pxDefaultSize>
          ${__('Manage packages', 'satispress')}
        </${Button}>
      `}
      ${packages.map((item) => html`<${Package} key=${`${item.type}/${item.slug}`} ...${item} />`)}
    </${Fragment}>
  `
}

function App () {
  const [isManaging, setIsManaging] = useState(false)

  const { packages, loadingError } = useSelect((select) => ({
    packages: select(STORE_KEY).getPackages(),
    loadingError: select(STORE_KEY).getResolutionError('getPackages', [])
  }), [])

  if (loadingError) {
    return html`<${Notice} status="error" isDismissible=${false}>${getErrorMessage(loadingError)}</${Notice}>`
  }

  if (!packages) {
    return html`<${Spinner} />`
  }

  return html`
    <${Fragment}>
      <${Repository} packages=${packages} onManage=${() => setIsManaging(true)} />
      ${isManaging && html`<${PackageManager} packages=${packages} onClose=${() => setIsManaging(false)} />`}
    </${Fragment}>
  `
}

const container = document.getElementById('satispress-repository-packages')

if (container) {
  createRoot(container).render(html`<${App} />`)
}
