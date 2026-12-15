# Happy path against the seeded "E2E Test Event". The only user scenario that
# completes a real booking there (Row 1 - 1): the per-user cap is 2 seats and
# every user scenario shares the e2e-user account, so keep it that way.
Feature: Booking a seat

  Scenario: User browses events, picks a seat and completes a booking
    When I open the "E2E Test Event" event from the events list
    Then I am on the seat picker
    When I select seat "Block A - Row 1 - 1"
    Then the selection counter shows 1
    When I continue to the booking details
    And I enter "Playwright Tester" as the name for the seat
    And I confirm the booking
    Then the booking is confirmed with a 3-character pickup code
    When I reopen the seat picker of the booked event
    Then seat "Block A - Row 1 - 1" is unavailable
    When I open "/bookings"
    Then I see "E2E Test Event"
    And I see "Playwright Tester"
    And I see the pickup code
