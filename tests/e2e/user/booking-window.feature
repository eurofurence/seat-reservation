# "E2E Not Open/Sold Out/Ended/Closed Reservation Event" fixtures. Browsing and
# redirects only, no booking is completed.
Feature: Booking window

  Scenario: Footer remains accessible below the mobile seat-selection bar
    Given I use a mobile viewport
    When I open the "E2E Not Open Event" event from the events list
    Then I am on the seat picker
    And the version footer is accessible

  Scenario: Footer remains accessible below the mobile bookings action bar
    Given I use a mobile viewport
    When I open "/bookings"
    Then I am on my bookings list
    And the version footer is accessible

  Scenario: Before the booking window opens the layout is browsable with a banner, booked seats are hidden and continuing is blocked
    When I open the "E2E Not Open Event" event from the events list
    Then I am on the seat picker
    And I see "Booking is not open yet"
    And I see "Booking Opens:"
    # The seeded filler booking on this seat must stay hidden until booking opens.
    And seat "Block A - Row 1 - 1" is available
    When I select seat "Block A - Row 1 - 1"
    Then the selection counter shows 1
    And continuing to the booking details is disabled

  # The server-side guard is covered by PHPUnit (BookingControllerTest).
  Scenario: Before the booking window opens proceeding past seat selection is blocked client-side
    When I open the "E2E Not Open Event" event from the events list
    Then I am on the seat picker
    When I select seat "Block A - Row 2 - 1"
    Then continuing to the booking details is disabled

  Scenario: A sold-out event redirects away from the seat picker
    When I open the "E2E Sold Out Event" event from the events list
    Then I am redirected to the events list
    And I see "This event is sold out."

  Scenario: An event that has already started redirects away from the seat picker
    When I open the seat picker of the "E2E Ended Event" event directly
    Then I am redirected to the events list
    And I see "This event has already taken place."

  Scenario: An event past its reservation deadline redirects away from the seat picker
    When I open the seat picker of the "E2E Closed Reservation Event" event directly
    Then I am redirected to the events list
    And I see "The reservation period for this event has ended."
