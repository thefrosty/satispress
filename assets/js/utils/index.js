import htm from '@satispress/htm'

export const { a11y, apiFetch, components, compose, data, element, i18n } = wp

export const html = htm.bind(element.createElement)

const { __ } = i18n

/**
 * Get the message to show for a failed REST API request.
 */
export const getErrorMessage = (error) => error?.message || __('Something went wrong. Try again.', 'satispress')

/**
 * Get the data that PHP passes to a script module.
 */
export const getModuleData = (id) => JSON.parse(document.getElementById(`wp-script-module-data-${id}`)?.textContent || '{}')
