# "<unique>" is replaced by a per-run suffix, so every scenario works on its own
# event in the seeded "E2E Test Room" instead of the shared fixtures.
Feature: Admin event management

  Background:
    Given I open "/admin/events"

  Scenario: Creating an event with a name and room shows it in the list
    When I start creating an event
    And I name the event "E2E CRUD Create <unique>"
    And I choose the room "E2E Test Room"
    And I submit the new event
    Then the "Create New Event" dialog is closed
    And the table lists "E2E CRUD Create <unique>"

  Scenario: Submitting the create form without a name or room is rejected
    When I start creating an event
    And I submit the new event
    Then the "Create New Event" dialog stays open

  Scenario: Editing an event updates its name in the list
    Given I have created the event "E2E CRUD Edit-Before <unique>" in room "E2E Test Room"
    When I rename the event "E2E CRUD Edit-Before <unique>" to "E2E CRUD Edit-After <unique>"
    Then the "Edit Event" dialog is closed
    And the table lists "E2E CRUD Edit-After <unique>"
    And the table does not list "E2E CRUD Edit-Before <unique>"

  Scenario: Deleting an event removes it from the list
    Given I have created the event "E2E CRUD Delete <unique>" in room "E2E Test Room"
    When I will accept the next browser prompt
    And I delete the event "E2E CRUD Delete <unique>"
    Then the table does not list "E2E CRUD Delete <unique>"
