Feature: Single-event booking CSV

  Scenario: Import a Nextcloud mass order for one event
    When I open the admin page of the "E2E CSV Import Event" event
    And I upload the "nextcloud-mass-order" CSV for import
    Then I see "Nothing is booked until you confirm."
    And the import preview lists only "Import Guest 01", "Import Guest 02", and "Import Guest 03"
    And import guest "Synthetic Submitter 01" has comment "Second sample comment"
    And import guest "Synthetic Submitter 03" has comment "A note with a comma, for testing"
    When I confirm the import
    Then the booking table lists 2 seats for "Import Guest 01"
    And the booking table lists 1 seats for "Import Guest 02"
    And the booking table lists 1 seats for "Import Guest 03"
    And the booking table lists 0 seats for "Other Event Guest"
    When I export bookings
    Then the downloaded CSV contains "Second sample comment"

  Scenario: Export bookings for one event
    When I open the admin page of the "E2E CSV Export Event" event
    And I manually book seat "Block A - Row 1 - 1" for "CSV Export Guest"
    Then I see "Successfully booked 1 seat for CSV Export Guest"
    When I export bookings
    Then the downloaded CSV contains "Room,Event,User ID,Booking Code,Name,Guest Name,Comment,Block,Row,Seat,Picked Up At,Booked At"
    And the downloaded CSV contains "E2E Test Room,E2E CSV Export Event,,,N/A,CSV Export Guest,,Block A,Row 1,1,,"
    And the downloaded CSV does not contain "Filler Booking"

  Scenario: Resolve and skip conflicting guests before confirming
    When I open the admin page of the "E2E CSV Conflict Event" event
    And I manually book seat "Block A - Row 1 - 1" for "Existing CSV Guest"
    Then I see "Successfully booked 1 seat for Existing CSV Guest"
    When I upload the "import-conflicts" CSV for import
    Then confirming the import is disabled
    And import guest "Resolve Guest" needs a seat
    And import guest "Auto Guest" needs a seat
    And import guest "Skip Guest" needs a seat
    When I select import guest "Resolve Guest"
    And I rename import guest "Resolve Guest" to "Edited CSV Guest"
    And I assign seat "Block A - Row 1 - 2" to the selected import guest
    Then import guest "Resolve Guest" has one assigned seat
    When I select import guest "Auto Guest"
    And I auto-place seats for the selected import guest
    Then import guest "Auto Guest" has one assigned seat
    When I skip import guest "Skip Guest"
    And I confirm the import
    Then the booking table lists 1 seats for "Existing CSV Guest"
    And the booking table lists 1 seats for "Edited CSV Guest"
    And the booking table lists 1 seats for "Auto Guest"
    And the booking table lists 0 seats for "Skip Guest"

  Scenario: Re-import an already-booked guest without duplicating their seat
    When I open the admin page of the "E2E CSV Reimport Event" event
    And I upload the "import-rebooked" CSV for import
    And I confirm the import
    Then the booking table lists 1 seats for "Already Booked CSV Guest"
    And the booking table lists 1 seats for "New CSV Guest"
    When I upload the "import-rebooked" CSV for import
    Then the import preview marks "Already Booked CSV Guest" as already booked
    And the import preview marks "New CSV Guest" as already booked
    When I confirm the import
    Then the booking table lists 1 seats for "Already Booked CSV Guest"
    And the booking table lists 1 seats for "New CSV Guest"
    When I upload the "import-rebooked-increased" CSV for import
    Then I see "This CSV now requests 2 seats for them"
    And confirming the import is disabled
    When I assign seat "Block A - Row 1 - 3" to the selected import guest
    And I confirm the import
    Then the booking table lists 2 seats for "Already Booked CSV Guest"
    And the booking for "Already Booked CSV Guest" includes seat "Block A - Row 1 - Seat 1"
    And the booking for "Already Booked CSV Guest" includes seat "Block A - Row 1 - Seat 3"
    And the booking for "New CSV Guest" includes seat "Block A - Row 1 - Seat 2"
    When I upload the "import-rebooked" CSV for import
    Then I see "This CSV now requests 1 seat for them"
    When I assign seat "Block A - Row 1 - 3" to the selected import guest
    And I confirm the import
    Then the booking table lists 1 seats for "Already Booked CSV Guest"
    And the booking for "Already Booked CSV Guest" includes seat "Block A - Row 1 - Seat 1"
    And the booking for "New CSV Guest" includes seat "Block A - Row 1 - Seat 2"

  Scenario: A seat taken during preview is reassigned for review before booking
    When I open the admin page of the "E2E CSV Race Event" event
    And I upload the "import-race" CSV for import
    And meanwhile an admin manually books seat "Block A - Row 1 - 1" on "E2E CSV Race Event" for "Race Winner"
    And I confirm the import
    Then I see "Some seats were just booked by someone else. Reassigned seats for: Race Guest. Please review before confirming again."
    And import guest "Race Guest" is assigned seat "Block A Row 1 2"
    And import guest "Unchanged Guest" is assigned seat "Block A Row 2 1"
    And only "Race Winner" is booked on "E2E CSV Race Event" before the import is confirmed
    When I confirm the import
    Then the booking for "Race Winner" includes seat "Block A - Row 1 - Seat 1"
    And the booking for "Race Guest" includes seat "Block A - Row 1 - Seat 2"
    And the booking for "Unchanged Guest" includes seat "Block A - Row 2 - Seat 1"

  Scenario: An import cannot confirm fewer seats than a guest requested
    When I open the admin page of the "E2E CSV Quota Event" event
    And I upload the "import-quota" CSV for import
    Then confirming the import is disabled
    When I select import guest "Quota Guest"
    And I assign seat "Block A - Row 2 - 5" to the selected import guest
    Then import guest "Quota Guest" has 1 of 2 requested seats
    And confirming the import is disabled
    When I assign seat "Block A - Row 1 - 2" to the selected import guest
    Then confirming the import is enabled
    When I confirm the import
    Then the booking table lists 2 seats for "Quota Guest"
    And the booking for "Quota Guest" includes seat "Block A - Row 2 - Seat 5"
    And the booking for "Quota Guest" includes seat "Block A - Row 1 - Seat 2"

  Scenario: Reject a CSV without the required guest name column
    When I open the admin page of the "E2E CSV Export Event" event
    And I upload a CSV without a guest name column
    Then the missing guest name CSV error is shown
    And the booking table lists 0 seats for "Invalid Guest"
