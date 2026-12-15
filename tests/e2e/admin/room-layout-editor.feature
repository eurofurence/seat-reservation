# Each scenario uses its own booking-free room, so saving never hits the "this
# deletes every booking in the room" confirmation, and deletes it at the end.
Feature: Room floor plan editor

  Scenario: Adding a seating block places it, and saving the layout persists it
    Given I create the room "E2E Layout Room Add <unique>"
    When I open the floor plan of room "E2E Layout Room Add <unique>"
    Then I am on the room layout editor
    When I add the seating block "New Seating Block"
    Then I see "New Seating Block"
    When I save the entire layout
    Then I see "Room layout updated successfully!"
    When I reload the page
    Then I see "New Seating Block"
    When I open "/admin/rooms"
    And I delete the room "E2E Layout Room Add <unique>"
    Then the table does not list "E2E Layout Room Add <unique>"

  Scenario: Deleting a seating block removes it immediately, without needing a layout save
    Given I create the room "E2E Layout Room Delete <unique>"
    When I open the floor plan of room "E2E Layout Room Delete <unique>"
    Then I am on the room layout editor
    When I add the seating block "Block To Delete"
    And I save the entire layout
    Then I see "Room layout updated successfully!"
    When I will accept the next browser prompt
    And I delete the seating block
    Then I see "Block deleted successfully!"
    And I do not see "Block To Delete"
    When I open "/admin/rooms"
    And I delete the room "E2E Layout Room Delete <unique>"
    Then the table does not list "E2E Layout Room Delete <unique>"
