# The core admin pages render for the e2e-admin session.
Feature: Admin smoke checks

  Scenario: Admin dashboard loads
    When I open "/admin"
    Then I see the heading "Dashboard"
    And the version footer is accessible

  Scenario: Events index lists the seeded E2E event
    When I open "/admin/events"
    Then the table lists "E2E Test Event"

  Scenario: Rooms index lists the seeded E2E room and opens its floor plan editor
    When I open "/admin/rooms"
    Then I see "E2E Test Room"
    When I open the floor plan of room "E2E Test Room"
    Then I am on the room layout editor
