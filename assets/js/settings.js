import { a11y, i18n } from '@satispress/utils'

const { __ } = i18n

/**
 * Turn the links to the screen's sections into tabs.
 */
const createTabs = (container) => {
  const tabs = [...container.querySelectorAll('.nav-tab')]
  const getPanel = (tab) => document.querySelector(tab.hash)

  const select = (selectedTab) => {
    tabs.forEach((tab) => {
      const isSelected = tab === selectedTab

      tab.classList.toggle('nav-tab-active', isSelected)
      tab.setAttribute('aria-selected', String(isSelected))
      tab.tabIndex = isSelected ? 0 : -1
      getPanel(tab).classList.toggle('is-active', isSelected)
    })
  }

  const selectFromUrl = () => select(tabs.find((tab) => tab.hash === window.location.hash) || tabs[0])

  const open = (tab) => {
    window.history.pushState(null, '', tab.hash)
    select(tab)
    tab.focus()
  }

  container.setAttribute('role', 'tablist')

  tabs.forEach((tab, index) => {
    const panel = getPanel(tab)

    tab.id = `${panel.id}-tab`
    tab.setAttribute('role', 'tab')
    tab.setAttribute('aria-controls', panel.id)
    panel.setAttribute('role', 'tabpanel')
    panel.setAttribute('aria-labelledby', tab.id)

    tab.addEventListener('click', (event) => {
      event.preventDefault()
      open(tab)
    })

    tab.addEventListener('keydown', (event) => {
      const keys = {
        ArrowLeft: index - 1,
        ArrowRight: index + 1,
        End: -1,
        Home: 0
      }

      if (event.key in keys) {
        event.preventDefault()
        open(tabs.at(keys[event.key] % tabs.length))
      }
    })
  })

  window.addEventListener('hashchange', selectFromUrl)
  window.addEventListener('popstate', selectFromUrl)
  selectFromUrl()
}

const copyText = async (text) => {
  // Browsers only have the clipboard API on sites that use HTTPS.
  if (window.navigator.clipboard) {
    return window.navigator.clipboard.writeText(text)
  }

  const field = document.createElement('textarea')
  field.value = text
  document.body.append(field)
  field.select()
  document.execCommand('copy')
  field.remove()
}

/**
 * Show a button that copies the text of another element.
 */
const createCopyButton = (button) => {
  const source = document.getElementById(button.dataset.copy)

  button.hidden = false
  button.addEventListener('click', async () => {
    await copyText(source.value ?? source.textContent)
    button.focus()
    a11y.speak(__('Copied.', 'satispress'), 'assertive')
  })
}

document.querySelectorAll('.satispress-tabs').forEach(createTabs)
document.querySelectorAll('.satispress-copy-button').forEach(createCopyButton)
