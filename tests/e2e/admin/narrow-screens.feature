# Headers and the seat picker's selection bar fit narrow phones: the dark-mode
# toggle once pushed the admin-only "Switch to Admin" button off-screen on
# Manage Reservation at 430px, and the bar's counter ran under its button.
# Only reads seeded data (the sold-out event's "Filler Booking", the not-open
# event's seat picker).
Feature: Narrow screens

  Scenario Outline: Pages fit a <width>px wide phone
    Given the screen is <width>px wide
    When I open the booking of "Filler Booking" on the "E2E Sold Out Event" event
    Then the page fits the screen
    And the "Switch to Admin" link is fully visible
    When I open "/bookings"
    Then the page fits the screen
    When I open "/events"
    Then the page fits the screen
    When I open the seat picker of the "E2E Not Open Event" event directly
    Then the page fits the screen
    And the selection bar's counter and button do not overlap

    Examples:
      | width |
      | 320   |
      | 430   |
