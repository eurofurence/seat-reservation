# Reuses the "Playwright Tester" booking created by booking-flow.feature, which
# therefore has to run first. It is never picked up (picked-up bookings can no
# longer be changed) and nothing else needs it afterwards.
Feature: Managing my reservation

  Scenario: User edits their booking name, then cancels the reservation
    When I open "/bookings"
    And I open the booking for "Playwright Tester"
    And I rename my booking to "Playwright Tester Renamed"
    Then I am on my bookings list
    And I see "Booking updated!"
    And I see "Playwright Tester Renamed"
    When I open the booking for "Playwright Tester Renamed"
    And I will accept the next browser prompt
    And I cancel the reservation
    Then I am on my bookings list
    And I see "Booking cancelled!"
    And I do not see "Playwright Tester Renamed"
