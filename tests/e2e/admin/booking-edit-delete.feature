# Rows 1 - 4 and 2 - 3 of "E2E Test Event" are only click-selected, never
# booked, by the user features, so they are free for real bookings here.
Feature: Admin booking edit and delete

  Background:
    When I open the admin page of the "E2E Test Event" event

  Scenario: Admin edits a booking name and the change is reflected in the table
    When I manually book seat "Block A - Row 1 - 4" for "Edit Delete Test"
    Then I see "Successfully booked 1 seat for Edit Delete Test"
    When I rename the booking of "Edit Delete Test" to "Edit Delete Test Renamed"
    Then I see "Booking updated successfully"
    And the booking of "Edit Delete Test Renamed" is listed

  Scenario: Admin deletes a booking and it disappears from the table
    When I manually book seat "Block A - Row 2 - 3" for "Delete Only Test"
    Then I see "Successfully booked 1 seat for Delete Only Test"
    When I delete the booking of "Delete Only Test"
    Then I see "Booking deleted successfully"
    And the booking of "Delete Only Test" is not listed
