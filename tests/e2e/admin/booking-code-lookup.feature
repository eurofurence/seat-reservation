# Cross-role pickup flow: user books online and gets a code, admin looks it up
# and marks it picked up. The user books Row 1 - 3 in a separate session; by
# now the user features have run and left e2e-user without bookings.
Feature: Booking code lookup

  Scenario: Admin looks up a user booking by its code and marks it picked up
    Given a regular user has booked seat "Block A - Row 1 - 3" on "E2E Test Event" as "Pickup Lookup Guest"
    When I open "/admin"
    And I look up the user's pickup code
    Then I am on the event page filtered by the pickup code
    And the booking of "Pickup Lookup Guest" is listed
    And the booking of "Pickup Lookup Guest" is not picked up
    When I mark the booking of "Pickup Lookup Guest" as picked up
    Then the booking of "Pickup Lookup Guest" is picked up

  Scenario: Looking up a non-existent booking code shows an inline error
    When I open "/admin"
    And I look up the booking code "ZZZ"
    Then I see "No booking found with this code."
    And I am on the admin dashboard
