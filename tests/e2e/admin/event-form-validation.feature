# starts_at / reservation_ends_at / booking_starts_at ordering rules, and that
# the server's errors render inline in the form (regression).
Feature: Admin event form date validation

  Background:
    Given I open "/admin/events"
    When I start creating an event

  Scenario: Create event rejects a reservation deadline after the event start and renders the error inline
    When I name the event "E2E CRUD Validation deadline after start <unique>"
    And I choose the room "E2E Test Room"
    And I set "Event Start Date & Time" to 10:00 in 3 days
    And I set "Reservation Deadline" to 10:00 in 10 days
    And I submit the new event
    Then the "Create New Event" dialog stays open
    And the "Create New Event" dialog shows "reservation deadline must be before the event start date"
    And the table does not list "E2E CRUD Validation deadline after start <unique>"

  Scenario: Create event rejects a booking start after the reservation deadline and renders the error inline
    When I name the event "E2E CRUD Validation booking start after deadline <unique>"
    And I choose the room "E2E Test Room"
    And I set "Event Start Date & Time" to 10:00 in 10 days
    And I set "Reservation Deadline" to 10:00 in 3 days
    And I set "Booking Start Date & Time" to 10:00 in 5 days
    And I submit the new event
    Then the "Create New Event" dialog stays open
    And the "Create New Event" dialog shows "booking start date must be before the reservation deadline"
    And the table does not list "E2E CRUD Validation booking start after deadline <unique>"

  Scenario: Create event rejects a booking start after the event start and renders the error inline
    When I name the event "E2E CRUD Validation booking start after start <unique>"
    And I choose the room "E2E Test Room"
    And I set "Event Start Date & Time" to 10:00 in 3 days
    And I set "Booking Start Date & Time" to 10:00 in 5 days
    And I submit the new event
    Then the "Create New Event" dialog stays open
    And the "Create New Event" dialog shows "booking start date must be before the event start date"
    And the table does not list "E2E CRUD Validation booking start after start <unique>"
