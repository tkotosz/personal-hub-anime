Feature: Show what the list says of an anime
  In order to know whether I planned or watched an anime
  As the owner
  I want to see its place on my list

  Rules:
    - The list is asked each time: it may have been changed outside the hub.

  Scenario: An anime on the list
    Given the anime 101 is on the owner's list as "watching"
    When the owner looks up the anime 101
    Then the answer is "watching"

  Scenario: An anime that is not on the list
    Given the anime 101 is not on the owner's list
    When the owner looks up the anime 101
    Then the answer is that it is not on the list
