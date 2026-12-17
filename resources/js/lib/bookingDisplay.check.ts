// Runnable regression check for bookingDisplay (no test framework in this repo — plain asserts).
// Run: node --experimental-strip-types resources/js/lib/bookingDisplay.check.ts
import assert from "node:assert/strict"
import { getGuestName, getBookerType, getBookerName, getSeatInfo } from "./bookingDisplay.ts"

// getGuestName: booking.name wins when present.
assert.equal(getGuestName({ name: "Alice" }), "Alice")

// getGuestName: falls back to booking.user_name when no name.
assert.equal(getGuestName({ name: null, user_name: "Bob" }), "Bob")

// getGuestName: falls back to '[Unknown]' when neither is present.
assert.equal(getGuestName({}), "[Unknown]")

// getBookerType: a user booking is 'User', regardless of type.
assert.equal(getBookerType({ user_name: "Bob", type: "admin" }), "User")

// getBookerType: no user + type 'admin' is 'Admin'.
assert.equal(getBookerType({ user_name: null, type: "admin" }), "Admin")

// getBookerType: no user + other type returns the raw type.
assert.equal(getBookerType({ user_name: null, type: "online" }), "online")

// getBookerName: booking.user_name wins when present.
assert.equal(getBookerName({ user_name: "Bob", created_by_name: "Staff" }), "Bob")

// getBookerName: falls back to created_by_name when no user.
assert.equal(getBookerName({ user_name: null, created_by_name: "Staff" }), "Staff")

// getBookerName: null when neither is present.
assert.equal(getBookerName({ user_name: null }), null)

// getSeatInfo: 'N/A' when no seat label.
assert.equal(getSeatInfo({ seat_label: null }), "N/A")

// getSeatInfo: shows the server-built seat label.
assert.equal(getSeatInfo({ seat_label: "Block 1 - Row A - Seat 12" }), "Block 1 - Row A - Seat 12")

console.log("bookingDisplay: all checks passed")
