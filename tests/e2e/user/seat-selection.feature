# Seat-picker edge cases on "E2E Test Event". Selections and invalid
# submissions only, no booking is completed.
Feature: Seat selection

  Background:
    When I open the "E2E Test Event" event from the events list
    Then I am on the seat picker

  Scenario: Deselecting a selected seat removes it from the selection count
    Then the selection counter shows 0
    When I select seat "Block A - Row 2 - 3"
    Then the selection counter shows 1
    When I deselect seat "Block A - Row 2 - 3"
    Then the selection counter shows 0

  # The per-user cap is 2 seats, so 3 always exceeds it.
  Scenario: Selecting more seats than allowed disables the continue button
    When I select seat "Block A - Row 2 - 4"
    And I select seat "Block A - Row 2 - 5"
    And I select seat "Block A - Row 1 - 3"
    Then continuing to the booking details is disabled

  Scenario: Submitting booking details with a blank name is blocked client-side
    When I select seat "Block A - Row 1 - 4"
    And I continue to the booking details
    And I will accept the next browser prompt
    And I confirm the booking
    Then the browser prompt said "provide names"
    And I am on the seat picker
    And the name field for the seat is shown

  Scenario: Submitting a name longer than 24 characters is rejected server-side
    When I select seat "Block A - Row 2 - 1"
    And I continue to the booking details
    And I enter a 25-character name for the seat
    And I confirm the booking
    Then I see the validation error "24 characters"
    And I am on the seat picker
