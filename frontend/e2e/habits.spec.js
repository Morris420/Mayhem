// Habits and body tracking, end to end: make a habit, check it in, see it on the dashboard;
// log weigh-ins and see the chart.
import { expect, test } from '@playwright/test'

test('create a habit, tap it done, count a counted one', async ({ page }) => {
  await page.goto('/habits')
  await page.getByTestId('habit-new').click()
  await page.getByRole('button', { name: 'Drink water' }).click() // suggestion fills the form
  await page.getByTestId('habit-save').click()
  const water = page.locator('[data-testid^="habit-"]', { hasText: 'Drink water' }).first()
  await expect(water).toBeVisible()
  await water.getByTestId('habit-plus').click()
  await water.getByTestId('habit-plus').click()
  await expect(water).toContainText('2 / 8 glasses')

  await page.getByTestId('habit-new').click()
  await page.getByTestId('habit-name').fill('Read 20 min')
  await page.getByTestId('habit-save').click()
  const read = page.locator('article', { hasText: 'Read 20 min' })
  await read.getByTestId('habit-tap').click()
  await expect(read.getByTestId('habit-tap')).toHaveAttribute('aria-pressed', 'true')
  await expect(read).toContainText('1 day')
  await expect(page.getByText(/1\s+of 2 done today/)).toBeVisible()
  await page.screenshot({ path: 'e2e/screenshots/habits.png', fullPage: true })

  // Open the card: heatmap and the last-7-days strip are there.
  await read.locator('[aria-expanded]').click()
  await expect(read.getByRole('img', { name: /Last 26 weeks/ })).toBeVisible()

  await page.goto('/dashboard')
  const card = page.getByTestId('dashboard-habits')
  await expect(card).toContainText('Read 20 min')
  await expect(card).toContainText('2 / 8')
})

test('log weight and see the trend', async ({ page }) => {
  await page.goto('/gym?tab=body')
  const dateInput = page.locator('input[type="date"]')
  const day = (n) => {
    const d = new Date()
    d.setDate(d.getDate() - n)
    return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`
  }
  for (const [n, w] of [
    [6, 82.4],
    [3, 81.9],
    [0, 81.2],
  ]) {
    await dateInput.fill(day(n))
    await page.getByTestId('body-weight').fill(String(w))
    await page.getByTestId('body-save').click()
    await expect(page.getByRole('region', { name: 'Entries' })).toContainText(`${w} kg`)
  }
  await expect(page.getByRole('img', { name: /Weight over/ })).toBeVisible()
  await page.getByRole('button', { name: 'Set a goal' }).click()
  await page.getByRole('spinbutton', { name: 'Goal weight' }).fill('78')
  await page.getByRole('button', { name: 'Set', exact: true }).click()
  await expect(page.getByText(/kg to go/)).toBeVisible()
  await page.screenshot({ path: 'e2e/screenshots/body.png', fullPage: true })
})
