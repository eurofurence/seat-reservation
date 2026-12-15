# Admins get no special treatment in the customer-facing booking flow (the
# separate manual booking in manual-booking.feature still bypasses the guards).
Feature: Admins follow the customer booking rules

  Scenario: Admin is redirected away from the seat picker for an event that has already started
    When I open the seat picker of the "E2E Ended Event" event directly
    Then I am redirected to the events list
    And I see "This event has already taken place."

  Scenario: Admin is redirected away from the seat picker past the reservation deadline
    When I open the seat picker of the "E2E Closed Reservation Event" event directly
    Then I am redirected to the events list
    And I see "The reservation period for this event has ended."

  Scenario: Admin sees the same "not open yet" banner and hidden booked seats before the booking window opens
    When I open the seat picker of the "E2E Not Open Event" event directly
    Then I am on the seat picker
    And I see "Booking is not open yet"
    And seat "Block A - Row 1 - 1" is available
