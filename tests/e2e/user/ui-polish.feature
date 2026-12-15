# Regressions: persistent red error toasts, centered narrow seat blocks.
Feature: UI polish

  Scenario: An error toast stays visible and uses the red error style
    When I open the "E2E Sold Out Event" event from the events list
    Then I am redirected to the events list
    And the "This event is sold out." toast uses the red error style
    # Success toasts auto-dismiss after 5 seconds, error toasts must not.
    And the "This event is sold out." toast is still visible after 6 seconds

  Scenario: Narrower seat blocks are centered within their layout column
    When I open the "E2E Test Event" event from the events list
    Then I am on the seat picker
    And the first seat block is centered in its layout column
