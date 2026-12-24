// @ts-check
const { expect, expectAccessible, openTab, test } = require('./admin')

const PACKAGES_PATH = '/satispress/packages.json'
const PASSWORD = 'satispress'
const TOKEN = /^[A-Za-z0-9]{32}$/

/**
 * Create an API key with a name that no other test uses.
 * @param {import('@playwright/test').Page} page
 */
const createApiKey = async (page) => {
  const name = `Test ${Date.now()}`

  await page.getByRole('textbox', { exact: true, name: 'Name' }).fill(name)
  await page.keyboard.press('Enter')
  const field = page.getByRole('textbox', { name: `API key for "${name}"` })
  await expect(field).toBeFocused()

  return { name, token: await field.inputValue() }
}

/**
 * Revoke an API key.
 * @param {import('@playwright/test').Page} page
 * @param {string} name
 */
const revokeApiKey = async (page, name) => {
  await page.getByRole('button', { name: `Revoke "${name}"` }).click()
  const dialog = page.getByRole('dialog', { name: 'Revoke the API key' })
  await expectAccessible(page, '[role=dialog]')
  await dialog.getByRole('button', { name: 'Revoke' }).click()
  await expect(page.getByRole('button', { name: `Revoke "${name}"` })).toHaveCount(0)
}

test('an API key is shown once, and works until it is revoked', async ({ page, playwright, baseURL }) => {
  await openTab(page, 'Access')
  const { name, token } = await createApiKey(page)
  expect(token).toMatch(TOKEN)
  await expectAccessible(page, '.satispress-access')

  // Without the administrator's cookies.
  const composer = await playwright.request.newContext({
    baseURL,
    httpCredentials: { password: PASSWORD, send: 'always', username: token }
  })
  expect((await composer.get(PACKAGES_PATH)).status()).toBe(200)

  await page.reload()
  await expect(page.getByRole('rowheader', { name })).toBeVisible()
  expect(await page.content()).not.toContain(token)

  await revokeApiKey(page, name)
  await expect(page.getByRole('textbox', { exact: true, name: 'Name' })).toBeFocused()
  expect((await composer.get(PACKAGES_PATH)).status()).toBe(401)
})

test('API keys can be managed on the profile screen @desktop-only', async ({ page }) => {
  await page.goto('/wp-admin/profile.php')
  await expectAccessible(page, '.satispress-access')

  // The section is inside the profile form, and the Enter key must not submit that.
  const { name } = await createApiKey(page)
  await expect(page).toHaveURL(/profile\.php$/)
  await revokeApiKey(page, name)
})
