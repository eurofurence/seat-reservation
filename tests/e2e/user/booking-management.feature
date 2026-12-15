Feature: Managing my reservation

  Scenario: User edits their booking name, then cancels the reservation
    Given a regular user has booked seat "Block A - Row 1 - 2" on "E2E Test Event" as "Management Guest"
    When I open "/bookings"
    And I open the booking for "Management Guest"
    And I rename my booking to "Management Guest Renamed"
    Then I am on my bookings list
    And I see "Booking updated!"
    And I see "Management Guest Renamed"
    When I open the booking for "Management Guest Renamed"
    And I will accept the next browser prompt
    And I cancel the reservation
    Then I am on my bookings list
    And I see "Booking cancelled!"
    And I do not see "Management Guest Renamed"
