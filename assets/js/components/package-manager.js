import { a11y, components, data, element, getErrorMessage, html, i18n } from '@satispress/utils'
import { STORE_KEY } from '@satispress/data/packages'

const { CheckboxControl, Modal, Notice, SearchControl, Spinner, TabPanel } = components
const { useDispatch, useSelect } = data
const { Fragment, useEffect, useState } = element
const { __, _n, sprintf } = i18n

const TABS = {
  plugins: {
    searchLabel: __('Search plugins', 'satispress'),
    title: __('Plugins', 'satispress')
  },
  themes: {
    searchLabel: __('Search themes', 'satispress'),
    title: __('Themes', 'satispress')
  }
}

const isSame = (a, b) => a.slug === b.slug && a.type === b.type

/**
 * Whether an item has every word that's searched for in its slug, name or author.
 */
const matches = ({ author, name, slug }, words) => {
  const text = `${slug} ${name} ${author}`.toLowerCase()

  return words.every((word) => text.includes(word))
}

/**
 * A checkbox that adds a plugin or theme to the repository, or removes it.
 */
function PackageCheckbox ({ isChecked, item, onError }) {
  // Whether it's going to be checked, while saving.
  const [nextChecked, setNextChecked] = useState(null)
  const isSaving = nextChecked !== null
  const { addPackage, removePackage } = useDispatch(STORE_KEY)

  const onChange = async () => {
    // It stays enabled while saving, because disabling it would lose the focus.
    if (isSaving) {
      return
    }

    setNextChecked(!isChecked)
    onError(null)

    try {
      await (isChecked ? removePackage(item) : addPackage(item))
      a11y.speak(
        sprintf(
          isChecked
            /* translators: %s: plugin or theme name */
            ? __('Removed %s.', 'satispress')
            /* translators: %s: plugin or theme name */
            : __('Added %s.', 'satispress'),
          item.name
        )
      )
    } catch (error) {
      onError(error)
    }

    setNextChecked(null)
  }

  return html`
    <li>
      <${CheckboxControl}
        label=${item.name}
        checked=${nextChecked ?? isChecked}
        onChange=${onChange}
        aria-disabled=${isSaving}
        __nextHasNoMarginBottom
      />
      ${isSaving && html`<${Spinner} />`}
    </li>
  `
}

/**
 * The installed plugins or themes that match the search.
 */
function PackageList ({ items, onError, packages, searchTerm }) {
  const words = searchTerm.toLowerCase().split(/\s+/).filter(Boolean)
  const matchingItems = items.filter((item) => matches(item, words))
  const count = matchingItems.length

  useEffect(() => {
    if (searchTerm.trim() !== '') {
      /* translators: %d: number of plugins or themes */
      a11y.speak(sprintf(_n('%d result.', '%d results.', count, 'satispress'), count))
    }
  }, [count, searchTerm])

  if (count === 0) {
    return html`<p>${__('No results.', 'satispress')}</p>`
  }

  return html`
    <ul>
      ${matchingItems.map((item) => html`
        <${PackageCheckbox}
          key=${item.slug}
          item=${item}
          isChecked=${packages.some((managedPackage) => isSame(managedPackage, item))}
          onError=${onError}
        />
      `)}
    </ul>
  `
}

/**
 * Dialog to choose which installed plugins and themes are in the repository.
 */
function PackageManager ({ onClose, packages }) {
  const [error, setError] = useState(null)
  const [searchTerm, setSearchTerm] = useState('')

  const { items, loadingError } = useSelect((select) => {
    const { getPlugins, getResolutionError, getThemes } = select(STORE_KEY)

    return {
      items: { plugins: getPlugins(), themes: getThemes() },
      loadingError: getResolutionError('getPlugins', []) || getResolutionError('getThemes', [])
    }
  }, [])

  const shownError = error || loadingError

  return html`
    <${Modal}
      title=${__('Manage packages', 'satispress')}
      size="medium"
      className="satispress-package-manager"
      onRequestClose=${onClose}
    >
      ${shownError && html`
        <${Notice} status="error" isDismissible=${false}>${getErrorMessage(shownError)}</${Notice}>
      `}
      <${TabPanel}
        tabs=${Object.entries(TABS).map(([name, { title }]) => ({ name, title }))}
        onSelect=${() => setSearchTerm('')}
      >
        ${({ name }) => html`
          <${Fragment}>
            <${SearchControl}
              label=${TABS[name].searchLabel}
              placeholder=${TABS[name].searchLabel}
              value=${searchTerm}
              onChange=${setSearchTerm}
              __nextHasNoMarginBottom
            />
            ${items[name] && html`
              <${PackageList}
                items=${items[name]}
                packages=${packages}
                searchTerm=${searchTerm}
                onError=${setError}
              />
            `}
            ${!items[name] && !loadingError && html`<${Spinner} />`}
          </${Fragment}>
        `}
      </${TabPanel}>
    </${Modal}>
  `
}

export default PackageManager
