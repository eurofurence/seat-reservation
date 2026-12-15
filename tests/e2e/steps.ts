import { expect, type Browser, type Page } from '@playwright/test'
import { test as base, createBdd } from 'playwright-bdd'
import { readFile } from 'node:fs/promises'

// Step definitions for the Gherkin scenarios in tests/e2e/{guest,user,admin}.
// playwright-bdd turns each .feature into a Playwright test (see
// playwright.config.ts); `page` is the guest/user/admin session of the project
// the feature belongs to.

// Per-scenario scratch data shared between steps.
export const test = base.extend<{ ctx: { code?: string; dialogMessage?: string; csv?: string } }>({
  ctx: async ({}, use) => use({}),
})

const { Given, When, Then } = createBdd(test)

const adminFile = 'tests/e2e/.auth/admin.json'
const userFile = 'tests/e2e/.auth/user.json'

// "<unique>" in a feature file becomes a per-run suffix, so admin CRUD
// scenarios never collide with rows left behind by earlier runs.
const suffix = `${Date.now()}-${Math.random().toString(36).slice(2, 7)}`
const u = (name: string) => name.replace('<unique>', suffix)

const seatButton = (page: Page, seat: string) => page.locator(`button[title="${seat}"]`)
const continueButton = (page: Page) => page.getByRole('button', { name: 'Continue to Details' }).first()
const bookingRow = (page: Page, name: string) => page.getByRole('row', { name })
const pickupCheckbox = (page: Page, name: string) => bookingRow(page, name).locator('input[type="checkbox"]')
const importGuest = (page: Page, submitter: string) => page.locator('[role="button"]').filter({ hasText: `Entered by: ${submitter}` })

async function openEventFromList(page: Page, event: string) {
  await page.goto('/events')
  await page.getByRole('link', { name: event }).click()
}

async function continueToDetails(page: Page) {
  await continueButton(page).click()
  await expect(page.locator('#name-0')).toBeVisible()
}

async function readPickupCode(page: Page) {
  await expect(page).toHaveURL(/\/bookings\/confirmed\//)
  const code = (await page.locator('.font-mono').first().innerText()).trim()
  expect(code).toMatch(/^[A-Z0-9]{3}$/)
  return code
}

async function openAdminEvent(page: Page, event: string) {
  await page.goto('/admin/events')
  await page.getByRole('row', { name: event }).getByRole('button', { name: 'View' }).click()
  await page.waitForURL(/\/admin\/events\/\d+/)
}

async function manualBook(page: Page, seat: string, guest: string) {
  await seatButton(page, seat).click()
  await expect.poll(() => new URL(page.url()).searchParams.has('selected_seats')).toBe(true)
  await page.locator('#guestName').fill(guest)
  await page.getByRole('button', { name: /Book 1 Seat/ }).click()
  await expect.poll(() => new URL(page.url()).searchParams.has('selected_seats')).toBe(false)
}

async function withSession(browser: Browser, storageState: string, run: (page: Page) => Promise<void>) {
  const context = await browser.newContext({ storageState })
  await run(await context.newPage())
  await context.close()
}

// ---- Navigation and generic assertions ----

Given('I use a mobile viewport', async ({ page }) => {
  await page.setViewportSize({ width: 390, height: 844 })
})

When('I open {string}', async ({ page }, path: string) => {
  await page.goto(path)
})

When('I reload the page', async ({ page }) => {
  await page.reload()
})

When('I will {word} the next browser prompt', async ({ page, ctx }, action: 'accept' | 'dismiss') => {
  page.once('dialog', async (dialog) => {
    ctx.dialogMessage = dialog.message()
    await dialog[action]()
  })
})

Then('the browser prompt said {string}', async ({ ctx }, text: string) => {
  await expect.poll(() => ctx.dialogMessage ?? '').toContain(text)
})

Then('I see {string}', async ({ page }, text: string) => {
  await expect(page.getByText(text)).toBeVisible()
})

Then('I do not see {string}', async ({ page }, text: string) => {
  await expect(page.getByText(text)).toBeHidden()
})

// The same message renders inline and in the summary alert.
Then('I see the validation error {string}', async ({ page }, text: string) => {
  await expect(page.getByText(text).first()).toBeVisible()
})

Then('I see the heading {string}', async ({ page }, name: string) => {
  await expect(page.getByRole('heading', { name })).toBeVisible()
})

Then('the version footer is accessible', async ({ page }) => {
  const footer = page.getByRole('contentinfo')
  await expect(footer).toContainText(/Version \S+/)
  const link = footer.getByRole('link', { name: 'GitHub' })
  await expect(link).toHaveAttribute('href', 'https://github.com/eurofurence/seat-reservation')
  await link.scrollIntoViewIfNeeded()
  await expect(link).toBeInViewport()
  await expect(link).toBeVisible()
  await link.click({ trial: true })
})

Then('I see the {string} button', async ({ page }, name: string) => {
  await expect(page.getByRole('button', { name })).toBeVisible()
})

// ---- Narrow screens ----

Given('the screen is {int}px wide', async ({ page }, width: number) => {
  await page.setViewportSize({ width, height: 800 })
})

Then('the page fits the screen', async ({ page }) => {
  const { scrollWidth, innerWidth } = await page.evaluate(() => ({
    scrollWidth: document.documentElement.scrollWidth,
    innerWidth: window.innerWidth,
  }))
  expect(scrollWidth, `page is ${scrollWidth}px wide on a ${innerWidth}px screen`).toBeLessThanOrEqual(innerWidth)
  await expect(page.getByRole('button', { name: /Switch to (dark|light) mode/ })).toBeInViewport({ ratio: 1 })
})

Then('the {string} link is fully visible', async ({ page }, name: string) => {
  await expect(page.getByRole('link', { name })).toBeInViewport({ ratio: 1 })
})

Then("the selection bar's counter and button do not overlap", async ({ page }) => {
  const button = page.getByRole('button', { name: 'Continue to Details' }).last()
  await expect(button).toBeInViewport({ ratio: 1 })
  const a = (await page.getByText(/seat\(s\) selected/).locator('visible=true').boundingBox())!
  const b = (await button.boundingBox())!
  const overlaps = a.x < b.x + b.width && b.x < a.x + a.width && a.y < b.y + b.height && b.y < a.y + a.height
  expect(overlaps, 'selection bar counter overlaps its button').toBe(false)
})

Then('the table lists {string}', async ({ page }, text: string) => {
  await expect(page.getByRole('table').getByText(u(text))).toBeVisible()
})

Then('the table does not list {string}', async ({ page }, text: string) => {
  await expect(page.getByRole('table').getByText(u(text))).toHaveCount(0)
})

Then('the {string} dialog is closed', async ({ page }, name: string) => {
  await expect(page.getByRole('dialog', { name })).toBeHidden()
})

Then('the {string} dialog stays open', async ({ page }, name: string) => {
  await expect(page.getByRole('dialog', { name })).toBeVisible()
})

Then('the {string} dialog shows {string}', async ({ page }, name: string, text: string) => {
  await expect(page.getByRole('dialog', { name }).getByText(text)).toBeVisible()
})

const pages: Record<string, RegExp> = {
  'I am redirected to the login page': /\/auth\/login/,
  'I am on the seat picker': /\/bookings\/create/,
  'I am back on the seat picker without a query string': /\/events\/\d+\/bookings\/create$/,
  'I am redirected to the events list': /\/events$/,
  'I am on my bookings list': /\/bookings$/,
  'I am on the admin dashboard': /\/admin$/,
  'I am on the rooms list': /\/admin\/rooms$/,
  'I am on the room layout editor': /\/rooms\/\d+\/layout/,
}
for (const [phrase, url] of Object.entries(pages)) {
  Then(phrase, async ({ page }) => {
    await expect(page).toHaveURL(url)
  })
}

// ---- Customer-facing booking flow ----

When('I open the {string} event from the events list', async ({ page }, event: string) => {
  await openEventFromList(page, event)
})

// Ended/closed events never show up on /events, so their id is looked up in
// the admin panel (separate admin session) and the picker is opened by URL.
When('I open the seat picker of the {string} event directly', async ({ page, browser }, event: string) => {
  let id = ''
  await withSession(browser, adminFile, async (adminPage) => {
    await openAdminEvent(adminPage, event)
    id = adminPage.url().match(/\/admin\/events\/(\d+)/)![1]
  })
  await page.goto(`/events/${id}/bookings/create`)
})

// The Manage Reservation page of a booking, found through the admin event page
// (separate admin session) and opened by URL.
When('I open the booking of {string} on the {string} event', async ({ page, browser }, guest: string, event: string) => {
  let path = ''
  await withSession(browser, adminFile, async (adminPage) => {
    await openAdminEvent(adminPage, event)
    const eventId = adminPage.url().match(/\/admin\/events\/(\d+)/)![1]
    const rowId = await adminPage.locator('[id^="booking-"]').filter({ hasText: guest }).first().getAttribute('id')
    path = `/events/${eventId}/bookings/${rowId!.replace('booking-', '')}`
  })
  await page.goto(path)
})

When('I (de)select seat {string}', async ({ page }, seat: string) => {
  await seatButton(page, seat).click()
})

// visible=true: the mobile selection bar has a hidden "N / M seat(s) selected" too.
Then('the selection counter shows {int}', async ({ page }, count: number) => {
  await expect(page.getByText(new RegExp(`^${count} / `)).locator('visible=true')).toBeVisible()
})

Then('seat {string} is available', async ({ page }, seat: string) => {
  await expect(seatButton(page, seat)).toBeEnabled()
})

Then('seat {string} is unavailable', async ({ page }, seat: string) => {
  await expect(seatButton(page, seat)).toBeDisabled()
})

When('I continue to the booking details', async ({ page }) => {
  await continueToDetails(page)
})

Then('continuing to the booking details is disabled', async ({ page }) => {
  await expect(continueButton(page)).toBeDisabled()
})

When('I enter {string} as the name for the seat', async ({ page }, name: string) => {
  await page.locator('#name-0').fill(name)
})

When('I enter {string} as the name for seat {string}', async ({ page }, name: string, seat: string) => {
  await page.locator('[data-slot="card"]').filter({ hasText: `Seat: ${seat}` }).getByLabel('Name').fill(name)
})

When('I enter a {int}-character name for the seat', async ({ page }, length: number) => {
  await page.locator('#name-0').fill('X'.repeat(length))
})

Then('the name field for the seat is shown', async ({ page }) => {
  await expect(page.locator('#name-0')).toBeVisible()
})

When('I confirm the booking', async ({ page }) => {
  await page.getByRole('button', { name: 'Confirm Booking' }).click()
})

Then('the booking is confirmed with a 3-character pickup code', async ({ page, ctx }) => {
  ctx.code = await readPickupCode(page)
})

When('I reopen the seat picker of the booked event', async ({ page }) => {
  await page.goto(page.url().replace(/\/bookings\/confirmed\/.*/, '/bookings/create'))
})

Then('I see the pickup code', async ({ page, ctx }) => {
  await expect(page.getByText(ctx.code!)).toBeVisible()
})

Then('the booking for {string} shows the pickup code', async ({ page, ctx }, name: string) => {
  await expect(page.getByRole('link').filter({ hasText: name }).getByText(ctx.code!, { exact: true })).toBeVisible()
})

When('I open the booking for {string}', async ({ page }, name: string) => {
  await page.getByText(name).click()
  await expect(page).toHaveURL(/\/bookings\/\d+/)
})

When('I rename my booking to {string}', async ({ page }, name: string) => {
  await page.locator('#name').fill(name)
  await page.getByRole('button', { name: 'Save Changes' }).click()
})

When('I cancel the reservation', async ({ page }) => {
  await page.getByRole('button', { name: 'Cancel Reservation' }).click()
})

When('I upload the {string} CSV for import', async ({ page }, fixture: string) => {
  await page.getByRole('button', { name: 'Import Bookings', exact: true }).click()
  await page.getByRole('dialog', { name: 'Import Bookings' }).locator('input[type="file"]')
    .setInputFiles(`tests/e2e/fixtures/${fixture}.csv`)
  await page.getByRole('button', { name: 'Upload & Preview' }).click()
})

When('I upload a CSV without a guest name column', async ({ page }) => {
  await page.getByRole('button', { name: 'Import Bookings', exact: true }).click()
  await page.getByRole('dialog', { name: 'Import Bookings' }).locator('input[type="file"]').setInputFiles({
    name: 'invalid.csv',
    mimeType: 'text/csv',
    buffer: Buffer.from('Name,Comment\nInvalid Guest,Test\n'),
  })
  await page.getByRole('button', { name: 'Upload & Preview' }).click()
})

Then('the missing guest name CSV error is shown', async ({ page }) => {
  await expect(page.getByText('CSV header must contain a "Guest Name" column.')).toBeVisible()
})

When('I confirm the import', async ({ page }) => {
  await page.getByRole('button', { name: /Confirm Import/ }).click()
})

Then('confirming the import is disabled', async ({ page }) => {
  await expect(page.getByRole('button', { name: /Confirm Import/ })).toBeDisabled()
})

Then('confirming the import is enabled', async ({ page }) => {
  await expect(page.getByRole('button', { name: /Confirm Import/ })).toBeEnabled()
})

Then('import guest {string} needs a seat', async ({ page }, name: string) => {
  await expect(importGuest(page, name).getByText('0/1 seats')).toBeVisible()
})

When('I select import guest {string}', async ({ page }, name: string) => {
  await importGuest(page, name).getByText(`Entered by: ${name}`).click()
})

When('I rename import guest {string} to {string}', async ({ page }, name: string, newName: string) => {
  await importGuest(page, name).getByPlaceholder('Guest name').fill(newName)
})

When('I assign seat {string} to the selected import guest', async ({ page }, seat: string) => {
  await seatButton(page, seat).click()
})

When('I auto-place seats for the selected import guest', async ({ page }) => {
  await page.getByRole('button', { name: 'Auto-place seats' }).click()
})

Then('import guest {string} has one assigned seat', async ({ page }, name: string) => {
  await expect(importGuest(page, name).getByText('1 seat', { exact: true })).toBeVisible()
})

Then('import guest {string} has {int} of {int} requested seats', async ({ page }, name: string, assigned: number, requested: number) => {
  await expect(importGuest(page, name).getByText(`${assigned}/${requested} seats`)).toBeVisible()
})

When('I skip import guest {string}', async ({ page }, name: string) => {
  await importGuest(page, name).getByRole('button', { name: 'Skip', exact: true }).click()
})

Then('the import preview marks {string} as already booked', async ({ page }, name: string) => {
  await expect(page.locator('[role="button"]').filter({ hasText: name }).getByText('Already booked', { exact: true })).toBeVisible()
})

Then('the import preview lists only {string}, {string}, and {string}', async ({ page }, first: string, second: string, third: string) => {
  await expect.poll(() => page.getByPlaceholder('Guest name').evaluateAll(
    inputs => inputs.map(input => (input as HTMLInputElement).value).sort(),
  )).toEqual([first, second, third].sort())
})

Then('import guest {string} has comment {string}', async ({ page }, submitter: string, comment: string) => {
  await expect(importGuest(page, submitter).getByPlaceholder('Comment (optional)')).toHaveValue(comment)
})

Then('import guest {string} is assigned seat {string}', async ({ page }, name: string, seat: string) => {
  const guest = page.locator('[role="button"]').filter({ hasText: seat })
  await expect(guest.getByPlaceholder('Guest name')).toHaveValue(name)
})

Then('only {string} is booked on {string} before the import is confirmed', async ({ browser }, winner: string, event: string) => {
  await withSession(browser, adminFile, async (adminPage) => {
    await openAdminEvent(adminPage, event)
    await expect(bookingRow(adminPage, winner)).toHaveCount(1)
    await expect(bookingRow(adminPage, winner).locator('..').locator('tr')).toHaveCount(1)
    await expect(bookingRow(adminPage, 'Race Guest')).toHaveCount(0)
    await expect(bookingRow(adminPage, 'Unchanged Guest')).toHaveCount(0)
  })
})

Then('the booking table lists {int} seats for {string}', async ({ page }, count: number, name: string) => {
  await expect(bookingRow(page, name)).toHaveCount(count)
})

Then('the booking for {string} includes seat {string}', async ({ page }, name: string, seat: string) => {
  await expect(bookingRow(page, name).filter({ hasText: seat })).toHaveCount(1)
})

When('I export bookings', async ({ page, ctx }) => {
  const [download] = await Promise.all([
    page.waitForEvent('download'),
    page.getByRole('button', { name: 'Export Bookings', exact: true }).click(),
  ])
  ctx.csv = await readFile(await download.path(), 'utf8')
})

Then('the downloaded CSV contains {string}', async ({ ctx }, text: string) => {
  expect(ctx.csv).toContain(text)
})

Then('the downloaded CSV does not contain {string}', async ({ ctx }, text: string) => {
  expect(ctx.csv).not.toContain(text)
})

When(
  'meanwhile an admin manually books seat {string} on {string} for {string}',
  async ({ browser }, seat: string, event: string, guest: string) => {
    await withSession(browser, adminFile, async (adminPage) => {
      await openAdminEvent(adminPage, event)
      await manualBook(adminPage, seat, guest)
      await expect(adminPage.getByText(`Successfully booked 1 seat for ${guest}`)).toBeVisible()
    })
  },
)

Given(
  'a regular user has booked seat {string} on {string} as {string}',
  async ({ browser, ctx }, seat: string, event: string, name: string) => {
    await withSession(browser, userFile, async (userPage) => {
      await openEventFromList(userPage, event)
      await expect(userPage).toHaveURL(/\/bookings\/create/)
      await seatButton(userPage, seat).click()
      await continueToDetails(userPage)
      await userPage.locator('#name-0').fill(name)
      await userPage.getByRole('button', { name: 'Confirm Booking' }).click()
      ctx.code = await readPickupCode(userPage)
    })
  },
)

// Description text sits two levels below the toast root: root > .grid.gap-1 > description.
const toast = (page: Page, text: string) => page.getByText(text).locator('../..')

Then('the {string} toast uses the red error style', async ({ page }, text: string) => {
  await expect(toast(page, text)).toBeVisible()
  await expect(toast(page, text)).toHaveClass(/bg-red-100/)
})

Then('the {string} toast is still visible after {int} seconds', async ({ page }, text: string, seconds: number) => {
  await page.waitForTimeout(seconds * 1000)
  await expect(toast(page, text)).toBeVisible()
})

Then('the first seat block is centered in its layout column', async ({ page }) => {
  const blockCell = page.locator('.block-cell').first()
  await expect(blockCell).toBeVisible()
  await expect(blockCell).toHaveCSS('justify-content', 'center')
})

// ---- Admin: bookings on the event page ----

When('I open the admin page of the {string} event', async ({ page }, event: string) => {
  await openAdminEvent(page, event)
})

When('I manually book seat {string} for {string}', async ({ page }, seat: string, guest: string) => {
  await manualBook(page, seat, guest)
})

When('I book seat {string} for {string} and rename it to {string} while cleanup is delayed', async ({ page }, seat: string, guest: string, newName: string) => {
  await seatButton(page, seat).click()
  await expect.poll(() => new URL(page.url()).searchParams.has('selected_seats')).toBe(true)
  await page.locator('#guestName').fill(guest)

  let releaseCleanup!: () => void
  let cleanupStarted!: () => void
  const cleanupBlocked = new Promise<void>(resolve => { releaseCleanup = resolve })
  const cleanupRequested = new Promise<void>(resolve => { cleanupStarted = resolve })
  await page.route('**/admin/events/*', async route => {
    const request = route.request()
    if (request.method() === 'GET' && request.headers()['x-inertia'] && !request.redirectedFrom()) {
      cleanupStarted()
      await cleanupBlocked
    }
    await route.continue()
  })

  try {
    await page.getByRole('button', { name: /Book 1 Seat/ }).click()
    await expect(page.getByText(`Successfully booked 1 seat for ${guest}`)).toBeVisible()
    await cleanupRequested
    await bookingRow(page, guest).getByRole('button').first().click()
    const dialog = page.getByRole('dialog', { name: 'Edit Booking' })
    await expect(dialog).toBeVisible()
    await page.evaluate(() => {
      document.addEventListener('inertia:finish', event => {
        if ((event as CustomEvent).detail.visit.method === 'get') {
          document.documentElement.dataset.cleanupFinished = 'true'
        }
      })
    })
    releaseCleanup()
    await expect(page.locator('html')).toHaveAttribute('data-cleanup-finished', 'true')
    await expect(dialog).toBeVisible()
    await dialog.getByLabel('Name').fill(newName)
    await dialog.getByRole('button', { name: 'Save Changes' }).click()
  } finally {
    releaseCleanup()
  }
})

When('I mark the booking of {string} as picked up', async ({ page }, name: string) => {
  await pickupCheckbox(page, name).check()
})

When('I click the pickup checkbox of {string}', async ({ page }, name: string) => {
  await pickupCheckbox(page, name).click()
})

Then('the booking of {string} is picked up', async ({ page }, name: string) => {
  await expect(pickupCheckbox(page, name)).toBeChecked()
})

Then('the booking of {string} is not picked up', async ({ page }, name: string) => {
  await expect(pickupCheckbox(page, name)).not.toBeChecked()
})

Then('the booking of {string} is listed', async ({ page }, name: string) => {
  await expect(bookingRow(page, name)).toBeVisible()
})

Then('the booking of {string} is not listed', async ({ page }, name: string) => {
  await expect(bookingRow(page, name)).toBeHidden()
})

When('I delete the booking of {string}', async ({ page }, name: string) => {
  await bookingRow(page, name).getByRole('button').last().click()
  await page.getByRole('dialog', { name: 'Delete Booking' }).getByRole('button', { name: 'Delete Booking' }).click()
})

async function lookUpCode(page: Page, code: string) {
  await page.locator('#booking_code').fill(code)
  await page.getByRole('button', { name: 'Lookup' }).click()
}

When('I look up the booking code {string}', async ({ page }, code: string) => {
  await lookUpCode(page, code)
})

When("I look up the user's pickup code", async ({ page, ctx }) => {
  await lookUpCode(page, ctx.code!)
})

Then('I am on the event page filtered by the pickup code', async ({ page, ctx }) => {
  await expect(page).toHaveURL(new RegExp(`/admin/events/\\d+\\?bookingcode=${ctx.code}`))
})

// ---- Admin: events ----

const createEventDialog = (page: Page) => page.getByRole('dialog', { name: 'Create New Event' })

async function startCreatingEvent(page: Page) {
  await page.getByRole('button', { name: 'Create Event' }).click()
}

async function nameEvent(page: Page, name: string) {
  await createEventDialog(page).getByPlaceholder('Enter event name').fill(u(name))
}

async function chooseRoom(page: Page, room: string) {
  await createEventDialog(page).getByRole('combobox').click()
  await page.getByRole('option', { name: room }).click()
}

async function submitNewEvent(page: Page) {
  await createEventDialog(page).getByRole('button', { name: 'Create Event' }).click()
}

When('I start creating an event', async ({ page }) => startCreatingEvent(page))
When('I name the event {string}', async ({ page }, name: string) => nameEvent(page, name))
When('I choose the room {string}', async ({ page }, room: string) => chooseRoom(page, room))
When('I submit the new event', async ({ page }) => submitNewEvent(page))

Given('I have created the event {string} in room {string}', async ({ page }, name: string, room: string) => {
  await startCreatingEvent(page)
  await nameEvent(page, name)
  await chooseRoom(page, room)
  await submitNewEvent(page)
  await expect(createEventDialog(page)).toBeHidden()
})

// Picks the day in the calendar popover (paging forward to the target month),
// then types the time into the segmented time field of the labelled picker.
When('I set {string} to 10:00 in {int} days', async ({ page }, label: string, days: number) => {
  const target = new Date()
  target.setDate(target.getDate() + days)
  const dayLabel = target.toLocaleDateString('en-US', { weekday: 'long', month: 'long', day: 'numeric', year: 'numeric' })
  const monthYear = target.toLocaleDateString('en-US', { month: 'long', year: 'numeric' })

  const group = createEventDialog(page).getByText(label, { exact: true }).locator('..')
  await group.getByRole('button').first().click()
  const popover = page.getByRole('dialog', { name: 'Pick a date' })
  const heading = popover.locator('[data-slot="calendar-heading"]')
  while (!(await heading.getByText(monthYear, { exact: true }).isVisible())) {
    await popover.getByRole('button', { name: 'Next page' }).click()
  }
  await popover.getByRole('button', { name: dayLabel }).click()

  await group.locator('[data-reka-time-field-segment="hour"]').click()
  await page.keyboard.type('1000')
})

When('I rename the event {string} to {string}', async ({ page }, name: string, newName: string) => {
  await page.getByRole('row', { name: u(name) }).getByRole('button', { name: 'Edit' }).click()
  const dialog = page.getByRole('dialog', { name: 'Edit Event' })
  await dialog.getByPlaceholder('Enter event name').fill(u(newName))
  await dialog.getByRole('button', { name: 'Update Event' }).click()
})

// The delete button is icon-only: third in the row after "Edit" and "View".
When('I delete the event {string}', async ({ page }, name: string) => {
  await page.getByRole('row', { name: u(name) }).getByRole('button').nth(2).click()
})

// ---- Admin: rooms and floor plan ----

// The create-room modal is a plain overlay without a dialog role.
When('I create the room {string}', async ({ page }, name: string) => {
  await page.goto('/admin/rooms')
  await page.getByRole('button', { name: 'Create Room' }).click()
  const modal = page.locator('div.fixed').filter({ has: page.getByRole('heading', { name: 'Create New Room' }) })
  await modal.getByPlaceholder('Enter room name').fill(u(name))
  await modal.getByRole('button', { name: 'Create Room' }).click()
})

Then(
  'the room {string} is listed with {int} blocks and {int} seats',
  async ({ page }, name: string, blocks: number, seats: number) => {
    const row = page.getByRole('row', { name: u(name) })
    await expect(row).toBeVisible()
    await expect(row.getByRole('cell').nth(1)).toHaveText(String(blocks))
    await expect(row.getByRole('cell').nth(2)).toHaveText(String(seats))
  },
)

When('I open the edit page of room {string}', async ({ page }, name: string) => {
  await page.getByRole('row', { name: u(name) }).getByRole('link').nth(1).click()
  await expect(page).toHaveURL(/\/rooms\/\d+\/edit/)
})

When('I rename the room to {string}', async ({ page }, name: string) => {
  await page.getByPlaceholder('Enter room name').fill(u(name))
  await page.getByRole('button', { name: 'Save Changes' }).click()
})

When('I delete the room {string}', async ({ page }, name: string) => {
  await page.getByRole('row', { name: u(name) }).getByRole('button').last().click()
  await page.getByRole('dialog', { name: 'Delete Room' }).getByRole('button', { name: 'Delete Room' }).click()
})

When('I open the floor plan of room {string}', async ({ page }, name: string) => {
  await page.getByRole('row', { name: u(name) }).getByRole('link', { name: 'Floor Plan' }).click()
})

When('I add the seating block {string}', async ({ page }, name: string) => {
  await page.getByRole('button', { name: '+ Add Block' }).click()
  await page.getByPlaceholder('Enter block name...').fill(name)
  await page.getByRole('button', { name: 'Create Block' }).click()
})

When('I save the entire layout', async ({ page }) => {
  await page.getByRole('button', { name: 'Save Entire Layout' }).click()
})

When('I delete the seating block', async ({ page }) => {
  await page.getByTitle('Delete block').click()
})
