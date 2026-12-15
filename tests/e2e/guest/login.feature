# Unauthenticated smoke checks - fresh browser context, no login.
Feature: Guest access

  Scenario: Login page renders for guests
    When I open "/auth/login"
    Then I see the heading "Seat Reservation"
    And I see the "Sign In" button
    And the version footer is accessible

  Scenario: Protected routes redirect unauthenticated visitors to login
    When I open "/dashboard"
    Then I am redirected to the login page

  Scenario: Admin routes redirect unauthenticated visitors to login
    When I open "/admin"
    Then I am redirected to the login page
