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

test('a lost API key can be replaced', async ({ page, playwright, baseURL }) => {
  const getStatus = async (username) => {
    const composer = await playwright.request.newContext({ baseURL, httpCredentials: { password: PASSWORD, send: 'always', username } })
    return (await composer.get(PACKAGES_PATH)).status()
  }

  await openTab(page, 'Access')
  const { name, token } = await createApiKey(page)
  await page.getByRole('button', { name: 'Done' }).click()
  await expect(page.getByRole('textbox', { exact: true, name: 'Name' })).toBeFocused()

  await page.getByRole('button', { name: `Replace "${name}"` }).click()
  await expectAccessible(page, '[role=dialog]')
  await page.getByRole('dialog', { name: 'Replace the API key' }).getByRole('button', { name: 'Replace' }).click()

  const field = page.getByRole('textbox', { name: `API key for "${name}"` })
  await expect(field).toBeFocused()
  const replacement = await field.inputValue()
  expect(replacement).toMatch(TOKEN)
  await expect(page.getByRole('rowheader', { name })).toHaveCount(1)
  expect(await getStatus(replacement)).toBe(200)
  expect(await getStatus(token)).toBe(401)

  await revokeApiKey(page, name)
})

test('a user can be found and selected with the keyboard', async ({ page }) => {
  await openTab(page, 'Access')
  const username = `editor${Date.now()}`
  const label = `Zoë Tester (${username})`
  const userId = await page.evaluate(async (username) => {
    const { id } = await window.wp.apiFetch({
      data: { email: `${username}@example.com`, name: 'Zoë Tester', password: username, roles: ['administrator'], username },
      method: 'POST',
      path: '/wp/v2/users'
    })
    return id
  }, username)

  const field = page.getByRole('combobox', { name: 'User' })
  await expect(field).toHaveValue('admin')
  await field.focus()
  await page.keyboard.press('ArrowDown')
  await expect(page.getByRole('option', { name: /^admin/ })).toHaveAttribute('aria-selected', 'true')
  await expectAccessible(page, '.satispress-access')

  // The Enter key only selects someone once the results are there.
  await page.keyboard.type(`${username}@example.com`)
  await page.keyboard.press('Enter')
  await expect(page.getByRole('option')).toHaveCount(1)
  await page.keyboard.press('Enter')
  await expect(field).toHaveValue(label)
  await expect(page.getByText('There are no API keys for this user yet.')).toBeVisible()

  await page.keyboard.type('nobody has this name')
  await expect(page.getByText('No users found.', { exact: true }).last()).toBeVisible()
  await expectAccessible(page, '.satispress-access')
  await page.keyboard.press('Escape')
  await expect(field).toHaveValue(label)

  await page.evaluate((id) => window.wp.apiFetch({
    method: 'DELETE',
    path: `/wp/v2/users/${id}?force=true&reassign=false`
  }), userId)
})

test('API keys can be managed on the profile screen @desktop-only', async ({ page }) => {
  await page.goto('/wp-admin/profile.php')
  await expectAccessible(page, '.satispress-access')

  // The section is inside the profile form, and the Enter key must not submit that.
  const { name } = await createApiKey(page)
  await expect(page).toHaveURL(/profile\.php$/)
  await revokeApiKey(page, name)
})
