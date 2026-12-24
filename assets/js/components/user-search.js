import { a11y, components, compose, data, element, html, i18n } from '@satispress/utils'

const { TextControl } = components
const { useDebounce, useInstanceId } = compose
const { useSelect } = data
const { useEffect, useRef, useState } = element
const { __, _n, sprintf } = i18n

const FIELDS = {
  _fields: 'id,name,username,email',
  context: 'edit'
}

const MAXIMUM_USERS = 20
const SEARCH_DELAY = 300

const getLabel = ({ name, username }) => name === username ? name : `${name} (${username})`

/**
 * Get the message about the search results, for screen readers and below the results.
 */
const getStatus = (total) => {
  if (total >= MAXIMUM_USERS) {
    /* translators: %d: number of users */
    return sprintf(__('Only the first %d users are listed. Search to find others.', 'satispress'), total)
  }

  /* translators: %d: number of users */
  return total ? sprintf(_n('%d user found.', '%d users found.', total, 'satispress'), total) : __('No users found.', 'satispress')
}

/**
 * Field that finds and selects a user who can have API keys.
 *
 * It's a combobox: https://www.w3.org/WAI/ARIA/apg/patterns/combobox/. The one in WordPress' packages doesn't have the
 * ARIA attributes that screen readers need for its list.
 */
function UserSearch ({ capability, onChange, userId }) {
  const id = useInstanceId(UserSearch, 'satispress-user-search')
  const fieldRef = useRef()
  const [isOpen, setIsOpen] = useState(false)
  const [activeIndex, setActiveIndex] = useState(0)
  // What's in the field, and what the results are for.
  const [text, setText] = useState('')
  const [search, setSearch] = useState('')
  const setSearchLater = useDebounce(setSearch, SEARCH_DELAY)

  const { found, selected } = useSelect((select) => ({
    found: isOpen
      ? select('core').getUsers({ ...FIELDS, capabilities: capability, per_page: MAXIMUM_USERS, ...(search && { search }) })
      : null,
    selected: select('core').getUser(userId, FIELDS)
  }), [capability, isOpen, search, userId])

  // Without this, pressing the Enter key right after typing selects someone from the previous results.
  const users = found && search === text.trim() ? found : null
  const active = users?.[activeIndex]
  const status = users ? getStatus(users.length) : __('Searching…', 'satispress')
  const getOptionId = (user) => `${id}-${user.id}`

  useEffect(() => {
    if (users) {
      a11y.speak(getStatus(users.length))
    }
  }, [users])

  // Typing replaces the selected user's name.
  useEffect(() => {
    if (!isOpen && fieldRef.current === document.activeElement) {
      fieldRef.current.select()
    }
  }, [isOpen, selected])

  useEffect(() => {
    if (active) {
      document.getElementById(getOptionId(active))?.scrollIntoView({ block: 'nearest' })
    }
  }, [active])

  const open = () => {
    if (!isOpen) {
      setActiveIndex(0)
      setText('')
      setSearch('')
      setIsOpen(true)
    }
  }

  const close = () => {
    setSearchLater.cancel()
    setIsOpen(false)
  }

  const onSelect = (user) => {
    close()
    onChange(user.id)
  }

  const onSearch = (value) => {
    setActiveIndex(0)
    setText(value)
    setSearchLater(value.trim())
    setIsOpen(true)
  }

  const onKeyDown = (event) => {
    const step = { ArrowDown: 1, ArrowUp: -1 }[event.key]

    if (step) {
      event.preventDefault()

      if (users?.length) {
        setActiveIndex((activeIndex + step + users.length) % users.length)
      } else {
        open()
      }
    } else if (event.key === 'Enter' && isOpen) {
      event.preventDefault()

      if (active) {
        onSelect(active)
      }
    } else if (event.key === 'Escape' && isOpen) {
      event.stopPropagation()
      close()
    }
  }

  return html`
    <div className="satispress-user-search">
      <${TextControl}
        ref=${fieldRef}
        label=${__('User', 'satispress')}
        help=${__('Search by name, username or email address.', 'satispress')}
        value=${isOpen ? text : (selected ? getLabel(selected) : '')}
        onChange=${onSearch}
        onClick=${open}
        onFocus=${(event) => event.target.select()}
        onBlur=${close}
        onKeyDown=${onKeyDown}
        role="combobox"
        aria-autocomplete="list"
        aria-controls=${`${id}-list`}
        aria-expanded=${Boolean(users?.length)}
        aria-activedescendant=${active && getOptionId(active)}
        autoComplete="off"
        data-1p-ignore
        __nextHasNoMarginBottom
        __next40pxDefaultSize
      />
      ${isOpen && html`
        <div className="satispress-user-search__results" onMouseDown=${(event) => event.preventDefault()}>
          ${users?.length > 0 && html`
            <ul id=${`${id}-list`} role="listbox" aria-label=${__('Users', 'satispress')}>
              ${users.map((user) => html`
                <li
                  key=${user.id}
                  id=${getOptionId(user)}
                  role="option"
                  aria-selected=${user === active}
                  onClick=${() => onSelect(user)}
                >
                  ${getLabel(user)}
                  <span>${user.email}</span>
                </li>
              `)}
            </ul>
          `}
          <p>${status}</p>
        </div>
      `}
    </div>
  `
}

export default UserSearch
