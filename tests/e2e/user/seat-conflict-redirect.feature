# Regression: a seat conflict on submit used to loop back onto a URL that still
# referenced the taken seat. Row 1 - 5 is reserved for this scenario.
Feature: Seat taken by someone else during checkout

  Scenario: Submitting a booking after the seat was taken redirects cleanly with an error, not a loop
    When I open the "E2E Test Event" event from the events list
    Then I am on the seat picker
    When I select seat "Block A - Row 1 - 5"
    And I continue to the booking details
    And I enter "Conflict Test" as the name for the seat
    And meanwhile an admin manually books seat "Block A - Row 1 - 5" on "E2E Test Event" for "Conflict Filler"
    And I confirm the booking
    Then I am back on the seat picker without a query string
    And I see "just booked by someone else"
    And seat "Block A - Row 1 - 5" is unavailable
