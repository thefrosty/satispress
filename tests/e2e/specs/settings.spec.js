// @ts-check
const { expect, expectAccessible, openTab, SETTINGS_PATH, test } = require('./admin')

const SCREEN = '.satispress-screen'

for (const name of ['Repository', 'Access', 'Composer', 'Settings']) {
  test(`the ${name} tab is accessible and fits the screen`, async ({ page }) => {
    await openTab(page, name)
    await expect(page.getByRole('tabpanel')).toHaveCount(1)
    await expect(page.locator(`${SCREEN} .components-spinner`)).toHaveCount(0)

    if (name === 'Repository') {
      await page.getByRole('button', { name: /^Version / }).first().click()
      await expect(page.getByLabel('Download URL', { exact: true })).toBeVisible()
    }

    await expectAccessible(page, SCREEN)
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth)).toBe(true)
  })
}

test('tabs work with the keyboard and the back button', async ({ page }) => {
  await page.goto(SETTINGS_PATH)
  await page.getByRole('tab', { name: 'Repository' }).focus()

  for (const [key, name] of [['ArrowRight', 'Access'], ['End', 'Settings'], ['ArrowRight', 'Repository']]) {
    await page.keyboard.press(key)
    await expect(page.getByRole('tab', { name })).toBeFocused()
    await expect(page.getByRole('tab', { name })).toHaveAttribute('aria-selected', 'true')
  }

  await page.goBack()
  await expect(page.getByRole('tab', { name: 'Settings' })).toHaveAttribute('aria-selected', 'true')
})

test('the repository link opens in a new tab, and says so', async ({ page }) => {
  await openTab(page, 'Composer')

  const link = page.getByRole('link', { name: /\/satispress\/packages\.json \(opens in a new tab\)$/ })
  await expect(link).toHaveAttribute('target', '_blank')
})

test('packages can be added and removed @desktop-only', async ({ page }) => {
  await openTab(page, 'Repository')
  const manage = page.getByRole('button', { name: 'Manage packages' })
  const dialog = page.getByRole('dialog', { name: 'Manage packages' })
  const checkbox = dialog.getByRole('checkbox', { exact: true, name: 'SatisPress' })
  // Screen readers can't reach what's behind the dialog.
  const heading = page.getByRole('heading', { includeHidden: true, name: 'satispress/satispress' })

  await manage.click()
  await expect(checkbox).toBeVisible()
  await expectAccessible(page, '[role=dialog]')

  await dialog.getByRole('searchbox').fill('satis')
  await expect(dialog.getByRole('checkbox')).toHaveCount(1)
  await checkbox.check()
  await expect(heading).toBeAttached()
  await expect(checkbox).toBeEnabled()
  await checkbox.uncheck()
  await expect(heading).not.toBeAttached()

  await page.keyboard.press('Escape')
  await expect(dialog).not.toBeVisible()
  await expect(manage).toBeFocused()
})

test('an error is shown when a package cannot be added @desktop-only', async ({ page }) => {
  await openTab(page, 'Repository')
  await page.route(/\/satispress\/v1\/packages/, (route) => route.fulfill({ json: { message: 'It is broken.' }, status: 500 }))
  await page.getByRole('button', { name: 'Manage packages' }).click()

  const checkbox = page.getByRole('dialog').getByRole('checkbox', { exact: true, name: 'SatisPress' })
  await checkbox.click()

  await expect(page.getByRole('dialog').getByText('It is broken.')).toBeVisible()
  await expect(checkbox).not.toBeChecked()
})

test('saving the settings returns to the Settings tab @desktop-only', async ({ page }) => {
  await openTab(page, 'Settings')
  await page.getByRole('textbox', { name: 'Vendor' }).fill('')
  await page.getByRole('button', { name: 'Save Changes' }).click()

  await expect(page.getByText('Settings saved.')).toBeVisible()
  await expect(page.getByRole('tab', { name: 'Settings' })).toHaveAttribute('aria-selected', 'true')
})
