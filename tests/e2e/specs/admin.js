// @ts-check
const { AxeBuilder } = require('@axe-core/playwright')
const { expect, test: base } = require('@thefrosty/wp-utilities-dev/e2e')

const USERNAME = process.env.WP_USERNAME || 'admin'
const PASSWORD = process.env.WP_PASSWORD || 'password'

const WCAG_TAGS = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa']

const SETTINGS_PATH = '/wp-admin/options-general.php?page=satispress'

/**
 * `test` that's logged in as an administrator.
 */
const test = base.extend({
  page: async ({ page }, use) => {
    // Dialogs don't fade in then, so axe doesn't measure the contrast of half-transparent text.
    await page.emulateMedia({ reducedMotion: 'reduce' })
    await page.goto('/wp-login.php')
    await page.getByLabel('Username or Email Address').fill(USERNAME)
    await page.getByLabel('Password', { exact: true }).fill(PASSWORD)
    await page.getByRole('button', { name: 'Log In' }).click()
    await page.waitForURL(/wp-admin/)
    await use(page)
  }
})

/**
 * Open a tab of the settings screen.
 * @param {import('@playwright/test').Page} page
 * @param {string} name
 */
const openTab = async (page, name) => {
  await page.goto(SETTINGS_PATH)
  const tab = page.getByRole('tab', { exact: true, name })
  await tab.click()
  await expect(tab).toHaveAttribute('aria-selected', 'true')
}

/**
 * Check a part of the page against WCAG 2.2 A and AA.
 * @param {import('@playwright/test').Page} page
 * @param {string} selector
 */
const expectAccessible = async (page, selector) => {
  const { violations } = await new AxeBuilder({ page }).include(selector).withTags(WCAG_TAGS).analyze()
  const summary = violations.map(({ help, id, nodes }) => ({ help, id, targets: nodes.map(({ target }) => target.join(' ')) }))

  expect(summary).toEqual([])
}

module.exports = { expect, expectAccessible, openTab, SETTINGS_PATH, test }
