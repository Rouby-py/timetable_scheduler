# BDD Scenarios — REQ-13 (Prevent same-level student clashes)

Feature: Prevent student clashes within a level

  Scenario: Same-level sessions never share a slot
    Given the academic dataset is loaded
    When the admin generates the timetable
    Then no two sessions of the same level share a time slot

  Scenario: Different levels may share a slot
    Given a level 1 session and a level 2 session
    When both are assigned to Sunday 09:00
    Then the assignment is accepted

  Scenario: No conflict-free solution exists
    Given more level 1 sessions than available slots
    When the admin generates the timetable
    Then the response has success false and a clear message
