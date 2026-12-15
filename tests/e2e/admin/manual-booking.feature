# The admin panel's manual booking deliberately bypasses the booking-window and
# date guards. Rows 2 - 1 and 2 - 2 of "E2E Test Event" are only booked here
# (admin bookings do not count against the user's 2-seat cap).
Feature: Admin manual booking and ticket pickup

  Scenario: Manual booking still works on an event that has already started, and its success toast shows the guest name
    When I open the admin page of the "E2E Ended Event" event
    And I manually book seat "Block A - Row 1 - 2" for "Playwright Admin Guest"
    Then I see "Successfully booked 1 seat for Playwright Admin Guest"

  Scenario: Manual booking still works past the reservation deadline
    When I open the admin page of the "E2E Closed Reservation Event" event
    And I manually book seat "Block A - Row 1 - 2" for "Playwright Admin Guest 2"
    Then I see "Successfully booked 1 seat for Playwright Admin Guest 2"

  Scenario: Canceling the revert confirmation leaves a picked-up ticket picked up
    When I open the admin page of the "E2E Test Event" event
    And I manually book seat "Block A - Row 2 - 1" for "Pickup Cancel Test"
    Then I see "Successfully booked 1 seat for Pickup Cancel Test"
    When I mark the booking of "Pickup Cancel Test" as picked up
    Then the booking of "Pickup Cancel Test" is picked up
    When I will dismiss the next browser prompt
    And I click the pickup checkbox of "Pickup Cancel Test"
    Then the booking of "Pickup Cancel Test" is picked up

  Scenario: Confirming the revert marks a picked-up ticket as unpicked
    When I open the admin page of the "E2E Test Event" event
    And I manually book seat "Block A - Row 2 - 2" for "Pickup Confirm Test"
    Then I see "Successfully booked 1 seat for Pickup Confirm Test"
    When I mark the booking of "Pickup Confirm Test" as picked up
    Then the booking of "Pickup Confirm Test" is picked up
    When I will accept the next browser prompt
    And I click the pickup checkbox of "Pickup Confirm Test"
    Then the booking of "Pickup Confirm Test" is not picked up
