# "<unique>" is replaced by a per-run suffix, so every scenario works on its own
# room.
Feature: Admin room management

  Scenario: Creating a room shows it in the list with 0 blocks and seats
    When I create the room "E2E CRUD Room Create <unique>"
    Then the room "E2E CRUD Room Create <unique>" is listed with 0 blocks and 0 seats

  Scenario: Editing a room updates its name in the list
    Given I create the room "E2E CRUD Room Edit-Before <unique>"
    When I open the edit page of room "E2E CRUD Room Edit-Before <unique>"
    And I rename the room to "E2E CRUD Room Edit-After <unique>"
    Then I am on the rooms list
    And the table lists "E2E CRUD Room Edit-After <unique>"

  Scenario: Deleting a room removes it from the list
    Given I create the room "E2E CRUD Room Delete <unique>"
    When I delete the room "E2E CRUD Room Delete <unique>"
    Then the table does not list "E2E CRUD Room Delete <unique>"
