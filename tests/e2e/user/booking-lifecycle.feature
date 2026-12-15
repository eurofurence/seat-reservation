Feature: Booking and rebooking seats

  Scenario: Two guests booked together share a pickup code
    When I open the "E2E Two Seat Event" event from the events list
    And I select seat "Block A - Row 1 - 1"
    And I select seat "Block A - Row 1 - 2"
    Then the selection counter shows 2
    When I continue to the booking details
    And I enter "First Guest" as the name for seat "Block A - Row 1 - 1"
    And I enter "Second Guest" as the name for seat "Block A - Row 1 - 2"
    And I confirm the booking
    Then the booking is confirmed with a 3-character pickup code
    When I open "/bookings"
    Then the booking for "First Guest" shows the pickup code
    And the booking for "Second Guest" shows the pickup code

  Scenario: A cancelled seat can be booked again
    When I open the "E2E Rebooking Event" event from the events list
    And I select seat "Block A - Row 1 - 1"
    And I continue to the booking details
    And I enter "Original Guest" as the name for the seat
    And I confirm the booking
    Then the booking is confirmed with a 3-character pickup code
    When I open "/bookings"
    And I open the booking for "Original Guest"
    And I will accept the next browser prompt
    And I cancel the reservation
    Then I see "Booking cancelled!"
    When I open the "E2E Rebooking Event" event from the events list
    Then seat "Block A - Row 1 - 1" is available
    When I select seat "Block A - Row 1 - 1"
    And I continue to the booking details
    And I enter "New Guest" as the name for the seat
    And I confirm the booking
    Then the booking is confirmed with a 3-character pickup code
    When I open "/bookings"
    Then the booking for "New Guest" shows the pickup code
    And I do not see "Original Guest"
