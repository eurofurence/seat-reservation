# Bulk Booking Import — Usage Guide

This feature lets an admin bulk-book many seats for many guests at once via a CSV upload,
instead of clicking seats one-by-one in the manual booking form. It supports both **exact
seat picks** and **"just give me N seats, anywhere"** auto-assignment, with a review screen
before anything is actually booked. Confirmed imports create ordinary admin bookings, but do
**not** mark them picked up automatically. Mark pickup separately from the event's booking
management screen when appropriate.

## Where to find it

Admin panel → **Events → (pick an event) → Import Bookings** button (next to "Export
Bookings" and "Print Seat Cards" on the event show page).

## Before you start

You need admin access and an event assigned to a room with bookable seats.

## Collecting submissions via Nextcloud Forms

For public sign-up (letting people request seats themselves instead of an admin typing
each one in), a Nextcloud Forms form's raw CSV export can be uploaded directly with no
editing, as long as its questions are titled to match the columns above:

1. Create a form with 3 questions: **Guest Name** (short answer, required), **Number of
   Seats** (dropdown with numeric options, e.g. 1–20, required), **Comment** (long text,
   optional). Don't add Block/Row/Seat questions — public guests generally don't know the
   room's seat map, so every submission auto-assigns.
2. The CSV headers are matched case-insensitively after trimming surrounding whitespace.
   `Guest Name` is mandatory. `Comment` and `Number of Seats` (or `Quantity`/`Seats`) are
   optional; an unrecognized header is ignored, so a misnamed seat-count question silently
   defaults to one seat. Double-check by test-uploading one real submission (see below).
   Any other question (a Telegram handle, etc.) is fine to include and is ignored.
3. **Using one shared form for several events?** Add a 4th question, **Event** (dropdown
   listing the events by name, required) — matching ignores case, repeated whitespace, and
   punctuation/symbols. Upload the export via **Import Bookings (All Events)** on
   the events index page instead of a single event's dialog — see "Global import" below.
4. When ready, export the form's responses to CSV (Results tab) and upload that file
   directly via **Import Bookings** — no reformatting needed.
5. To confirm the column names actually matched: submit one test entry (with a seat
   count > 1 and some comment text), export, and upload it. If the review screen shows
   that guest with the right seat count and comment, everything lined up correctly.

## CSV format

Only one column is actually mandatory: `Guest Name` (case-insensitive, with surrounding
whitespace trimmed). A UTF-8 BOM at the start of the header is supported. Everything else
is optional and can be omitted from the header entirely — useful if you're collecting
submissions via a form (e.g. Nextcloud Forms) that never asks people to pick an exact seat:

```text
Guest Name,Comment,Block,Row,Seat,Number of Seats
```

| Column | Required | Notes |
|---|---|---|
| `Guest Name` | **yes** | Shown as the booking's guest name, exactly like a manual booking. The only column that must be present — if it's missing (or misspelled), the whole file is rejected. |
| `Comment` | no | Optional note stored on the booking. If the column is missing, every booking's comment is just blank. |
| `Block` | see below | For an exact seat, match the block in the event's room (case-insensitive; surrounding whitespace is trimmed). Auto-assignment preferences also accept a block name contained in the actual name if there is no exact block-name match. |
| `Row` | see below | For an exact seat or row preference, match a row in the selected/preferred block (case-insensitive; surrounding whitespace is trimmed). |
| `Seat` | see below | For an exact seat, match the seat label in that row (case-insensitive; surrounding whitespace is trimmed). |
| `Number of Seats` | no | Auto-assign rows only (ignored for an exact seat pick) — request several seats for one guest without repeating rows. Aliases `Quantity` and `Seats` are also recognized. The first present header in that order wins even when blank: a blank value defaults to 1, while an explicit value must be a positive whole number. For example, a blank `Number of Seats` takes precedence over `Quantity`, even if `Quantity` is `0` or `4`; use only one quantity header. There is no separate quantity cap, but a group cannot request more seats than are free in the room. |
| `Timestamp` | no | Submission date/time. Used to serve competing auto-assign guests **oldest first** (see "First-come-first-served priority" below). Aliases `Submitted At`, `Submission Time`, `Date`, and `Created At` are also recognized. Only the first present timestamp header is read, even when blank; use one timestamp header. Formats accepted by PHP `strtotime` work; blank/unparseable values drop to the end of priority order. Avoid ambiguous slash-separated dates such as `02/03/2024`, which PHP reads as US month/day. |
| `User Display Name` | no | Shown on the guest's card on the review screen only (e.g. who actually submitted the form) — never stored or exported. |

Any other columns in the file (a Telegram handle question, Nextcloud's own submission-ID
column, etc.) are simply ignored — they don't need to be removed before uploading. Nextcloud
Forms' `Timestamp` column, on the other hand, **is** picked up and used for FCFS priority
(see "First-come-first-served priority" below).

### `Guest Name` vs `Name`

There is **no `Name` column on import** — the parser only looks for `Guest Name`. A column
headed plainly `Name` is treated as an unknown column and ignored, so a file whose only name
column is `Name` will be rejected for missing `Guest Name`. Always use the exact header
`Guest Name`.

The `Guest Name` value is stored on the booking's `name` field — the same field an admin
manual booking fills in. Imported bookings have **no linked user account** (`type: admin`, no
user, no booking code), so in the **CSV export** they show `N/A` under the `Name` column (which
reflects the linked user's account name) while your imported value appears under the export's
separate `Guest Name` column. In short: `Name` (export) = user-account name; `Guest Name`
(import and export) = the free-text name you supplied.

Each data row must use a supported shape:

1. **Exact seat** — `Block`, `Row`, and `Seat` are all filled in. That specific seat is
   booked for that guest. If the seat doesn't exist in the room (typo/mismatch), or is already
   booked, or is referenced twice in the file, that guest is **not** rejected outright —
   they land on the review screen with zero seats and a red `0/1 seats` badge, so you can just
   click them and pick a real seat on the map (same mechanic as an auto-assign guest). They
   must be assigned a seat or skipped before confirming.
2. **Auto-assign, preferred row** — `Block` and `Row` are filled in, `Seat` is blank. The
   system tries to seat the guest inside that exact row first; if the row can't fit them, it
   tries elsewhere in the same block. It does not automatically spill into other blocks.
   Use this for guests who requested a specific row (e.g. "Row 3") but not a specific seat
   within it.
3. **Auto-assign, preferred block** — only `Block` is filled in (`Row`/`Seat` blank). The
   system auto-assigns seats for this guest from within that block only. If that preference
   cannot be met, the guest is left unresolved for review rather than silently moved to
   another block.
4. **Auto-assign, no preference** — `Block`, `Row`, and `Seat` are all left **blank**. The
   system will pick a seat for this guest automatically. To request more than one seat for
   the same guest, either repeat the row as many times as seats needed — e.g. 3 blank rows
   for "Jane Smith" = 3 auto-assigned seats for Jane — or put the count directly in
   `Number of Seats` on a single row. If the room has a block named (or containing) "center",
   it is preferred before other blocks — see below.

**Row-only** means that row in the default "center" block (or a block whose name contains
"center"). The importer tries that row first, then other rows in the same center block if
the requested row is full; the guest is unresolved only if no suitable seats are available
within that block. Other partial combinations (only `Seat`, `Row`+`Seat` without `Block`, or
`Block`+`Seat` without `Row`) are ignored and treated as no-preference auto-assignment.

You can mix these shapes freely in the same file — exact seats are reserved first, then
auto-assign groups (row-, block-, or no-preference) are filled in around them in priority
order (see "First-come-first-served priority" below). Repeated auto-assign rows with the same
guest name and comment combine quantities and use the first row's preference; exact-seat rows
appear separately in the preview.

### How auto-assignment picks seats

Assignment uses stage-aware seat order and tries a whole row first. If no row fits, a group
may span rows within one block, but never blocks; booked/reserved seats break a contiguous
run. Initial search preferences are: `Block` + `Row` → that row, then the block; `Row` only
→ that row, then other rows in the default center block; `Block` only → that block; all blank → room-wide,
with a center-named block preferred. Explicit preferences do not initially spill to another
block. An unresolved guest can be placed manually or with **Auto-place seats**, which searches
elsewhere in the room; row fallback within the preferred block is shown on the preview.

### First-come-first-served priority

If your CSV includes a submission-timestamp column, competing auto-assign groups are served
in **oldest-first order** (true first-come-first-served): the earliest sign-up gets first
pick of their preferred row/block, and later sign-ups are placed after them.

Any one of these header names is recognized (case-insensitive): `Timestamp`, `Submitted At`,
`Submission Time`, `Date`, `Created At`. The first present header in this order is used,
even when it is blank; use only one timestamp header. Common date formats are understood (ISO 8601,
`Y-m-d H:i:s`, etc. — anything `strtotime` accepts). Slash-separated dates can be ambiguous:
PHP parses them in US `m/d/Y` order. Nextcloud Forms' default `Timestamp` column is picked up
automatically.

Groups without a valid timestamp (blank, unparseable, or column absent) go after every
timestamped group, in the order of each group's first CSV row. Ties on timestamp also break
by that first-row order.

### Download a template

The dialog has a "Download CSV Template" link that gives you a correctly-headered CSV with
an exact-seat row, two row-preferred guests competing for the same row, a block-preferred
group, and a no-preference group. Its `Timestamp` values demonstrate oldest-first priority.

## Step-by-step usage

1. Click **Import Bookings** on the event page.
2. (Optional) Click **Download CSV Template** to get a starting point.
3. Fill in your CSV. Use one exact-seat row per seat, or one auto-assign row with
   `Number of Seats` / `Quantity` / `Seats` for a multi-seat group; repeating the same
   auto-assign guest name and comment also requests additional seats.
4. Choose the file and click **Upload & Preview**.
5. You land on the **Import Preview** page — nothing is booked yet. Each auto-assign group
   appears as one entry; exact-seat rows appear separately. On re-import, all CSV rows for
   an already-booked guest are combined into one existing-booking entry before exact-seat
   rows are processed; those rows do not appear separately or automatically replace the
   guest's existing seats. The list shows how many seats each entry got and which ones
   (each labelled e.g. `A 1 3`, multiple seats separated by ` | `). A guest's name and
   comment are editable here, so last-minute fixes don't require re-uploading the CSV.
6. Click a guest in the list to make them "active" — the seat map on the right highlights
   their proposed seats. Click seats on the map to add/remove seats for that guest. The map
   uses color to show status: **green** = available, **blue** = selected for this guest
   (click to remove) or reserved by another non-skipped guest (not clickable), **red** = an
   existing booking not matched to this import. Hovering while short of the requested count
   previews (light blue) what a click would fill.
   - **If the guest is short of their requested count** (e.g. they were originally auto-
     assigned 9 seats and you deselected 3, or they started unresolved), clicking just **one**
     available seat auto-fills the rest of the shortfall for you — it fills forward from the
     seat you clicked in physical room order, skipping booked/reserved seats, until they're
     back up to their full requested count. Deselect everything and click once to re-fill all
     of them the same way; if only one seat is missing, that one click alone fills it.
7. Each guest's badge shows their status: a plain count (e.g. `2 seats`) when it matches what
   the CSV asked for, a red `1/2 seats` badge (with a "Needs N more seats picked" hint) if
   they're under their requested count, or an amber/outline `3/2 seats` badge if you've added
   more than requested (allowed, just flagged for visibility). A guest with a mismatched CSV
   seat reference starts at `0/1 seats` and the page automatically opens on the first one of
   these so it's hard to miss. Use **Skip** to exclude any entry; its seats are released,
   it is not booked or renamed, and it does not block confirm.
8. When everything looks right, click **Confirm Import** — disabled while any non-skipped
   guest is below their requested count. The server enforces the same minimum. Booking more
   than requested is allowed. New imports create admin bookings with no linked user or booking
   code, and they remain **not picked up** until an admin marks them picked up separately.

### If someone else books a seat while you're reviewing

On Confirm, seats are re-checked (and locked) against the database. If a seat proposed for a
guest got booked by someone else in the meantime, **only that guest** is automatically
reassigned to a different free seat, and you're sent back to the same preview page with a
warning banner — everyone else's assignment is left untouched. Review the update and click
Confirm Import again.

### What counts as a hard failure (whole import rejected, no preview)

- A row is missing `Guest Name` entirely - there's no guest to show on the review screen to
  fix it for.
- An explicit `Number of Seats`/alias value that is not a positive whole number (including
  zero or a negative number). A blank value defaults to 1. Exact-seat rows ignore this
  quantity field because each row requests one specific seat.
- **Not enough free seats in the room for an auto-assign group**: if fewer seats are free
  than the group's requested quantity, the **entire import is rejected up front** — no
  preview, no partial booking. If enough seats are free but no suitable contiguous run exists
  (or an explicit preference cannot be met), the guest is instead left unresolved on the
  preview so you can choose seats manually, use **Auto-place seats**, or skip them.
- **The event's ticket cap (`max_tickets`) is intentionally NOT enforced.** Admins can always
  import past the event's advertised ticket limit, same as the existing manual booking form —
  only real seat availability matters.

A mismatched/already-booked/duplicated **exact** seat reference is NOT a hard failure — see
above, it becomes a "Needs seat" guest you resolve on the review screen instead.

For a one-event upload, an optional `Event` column includes blank or matching rows and skips
other events with a notice; no matching rows is an error. Use **Import Bookings (All Events)**
to process multiple events.

### Re-importing a CSV

Re-uploading a CSV (e.g. a growing form export) is safe: all rows whose `Guest Name` already
has a booking on this event are combined into one existing-booking entry before exact-seat
rows are processed. They do not appear as separate preview rows, and their exact-seat
requests do not automatically replace existing seat selections. The entry shows an
**"Already booked"** badge instead of a seat count. If this upload now asks for a different
number of seats for that guest, add or remove seats on the map to match before confirming —
removed seats are freed and added ones are booked. Editing an already-booked guest's
name/comment here updates their existing booking(s); if you change their name, a *future*
re-import using the old name will no longer recognize them. Skipping an already-booked guest
leaves their existing booking(s) untouched.

## Limits

- File must be `.csv` or `.txt`, max 2 MB.
- Max 2000 non-empty data rows per file (fully blank lines are ignored).

## Ready-made test files

Example CSVs are included in this directory for
trying this out locally. The basic and invalid examples below assume a
room with a block `A` containing rows `A`/`B`/`C` (seats `1`–`5`) — create one, or edit the
`Block`/`Row`/`Seat` values to match an existing room's seat map (visible on the event page,
or in an "Export Bookings" CSV, which uses the same column names):

- **[booking-import-example.csv](booking-import-example.csv)**:
  - Alice Anderson → exact seats A-A-1 and A-A-2
  - Bob Baker → exact seat A-B-5
  - Carol Carter → 2 auto-assigned seats
  - Dave Davis → 3 auto-assigned seats together in one row
- **[booking-import-example-invalid.csv](booking-import-example-invalid.csv)** — demonstrates
  one hard failure and one exact-seat reference that needs review:
  - a blank `Guest Name` — missing guest names reject the whole import because there's no
    guest to fix on the review screen. Remove this row before testing the next one.
  - "Frank Ghost" references a seat label that doesn't exist ("Seat 99") — after removing
    the blank-name row, this reaches the preview as a `0/1 seats` guest needing a manual pick.
- **[booking-import-example-patreons.csv](booking-import-example-patreons.csv)** — a single
  auto-assign group requesting 20 seats via `Number of Seats`. Use a room with enough suitable
  contiguous seats within one block, or edit the requested count to fit the room.

## Global import (all events at once)

If you're collecting bookings for **multiple events through one shared form** (e.g. a
single Nextcloud Forms sign-up that isn't per-event), use **Events → Import Bookings (All
Events)** on the events index page instead of a single event's Import Bookings button.

The CSV format is the same as above with one extra mandatory column, `Event`, identifying
which event each row belongs to:

```text
Event,Guest Name,Comment,Block,Row,Seat,Number of Seats
```

Matching against an event's name is **soft**: case doesn't matter, extra/repeated
whitespace is collapsed, and punctuation/symbols (`:`, `-`, `()`, etc.) are treated as
separators. So
`Opening Ceremony: Hall 3`, `opening ceremony hall 3`, and `Opening Ceremony (Hall 3)` all
match the same event. The normalized words and their order must match.

If any row's `Event` value doesn't match a real event's name this way, the **entire file
is rejected upfront** — same as a missing `Guest Name` — naming the bad value and row so
you can fix the CSV and re-upload; nothing is processed until every event name resolves.
The file is also rejected if two different events become indistinguishable once matched
this softly (e.g. two events named `Opening Ceremony (Hall 3)` and
`Opening Ceremony - Hall 3`) — rename one of them so the CSV can tell them apart.

Rows are grouped by `Event` (in the order each event first appears in the file) and
processed **one event at a time**, reusing the exact same review screen as a single-event
import:

1. Upload the file. You land on the first event's Import Preview page, exactly as if
   you'd uploaded just that event's rows directly.
2. Review and click **Confirm Import** as normal.
3. Instead of returning to that event's page, you're automatically taken to the **next**
   event's Import Preview — a message confirms what was just staged and which event is
   next (e.g. "Staged 4 booking(s) for 2 guest(s). Continuing with 'Winter Ball' (2 of 3)").
4. Repeat until every event in the file has been reviewed. **Nothing is booked until the
   final event is confirmed** — each Confirm only *stages* that event's bookings; the last
   Confirm writes every event's bookings in one all-or-nothing transaction and redirects
   to the Events overview with a summary of the whole run.

Leaving before the final confirmation prompts for navigation, but does not discard the staged
run or write its bookings. If you return to the current preview before the staged state
expires, you can continue and confirm it. A later proposal failure or deleted event cancels
the run with a warning. If a staged seat is taken, its guest is reassigned; if that is
impossible, the transaction rolls back. Fix the issue and upload the full CSV again.

## Troubleshooting

| Symptom | Cause |
|---|---|
| CSV is rejected for a missing `Guest Name` | The header is absent/misspelled, or a data row has a blank guest name. |
| Quantity is ignored or rejected | Use `Number of Seats`, `Quantity`, or `Seats`; leave it blank for 1, otherwise enter a positive whole number. |
| "Not enough available seats for ..." | Fewer seats are free than requested. If the total is sufficient but no contiguous group or preferred area fits, adjust seats on the preview instead. |
| Guest starts with `0/N seats` or shows an unresolved preference | An exact seat did not match or was unavailable, or auto-assignment could not satisfy the preference. Pick seats manually or use **Auto-place seats**; unresolved entries can also be skipped. |
| Confirm says a guest needs more seats | Meet the requested count or mark the guest **Skip**. |
| Guest is already booked | Their name matches an existing booking for this event; review or reconcile it under "Re-importing a CSV". |
| Timestamped guest is served last | The value could not be parsed, so use an unambiguous date such as `2025-06-15 09:30:00` or ISO 8601. |
| "No pending import found" | The pending import state expired or was never created; upload the CSV again. |
| Global import reports no event or indistinguishable events | Correct the `Event` value or rename events whose normalized names collide, then upload again. |
