Feature: Pass on an anime
  In order to see each anime of a season only once
  As the owner
  I want the hub to remember what I am not interested in

  Rules:
    - Passing on an anime changes nothing on the owner's list.
    - One passed on can be brought back.

  Background:
    Given it is "2026-12-25"
    And these anime are in the season "winter 2027"
      | id  | title        | format | starts in   | members | list |
      | 101 | Harbor Stars | tv     | winter 2027 | 500     |      |

  Scenario: Not interested
    When the owner passes on the anime 101
    And the owner opens the next season
    Then the anime passed on are "Harbor Stars"

  Scenario: Brought back
    Given the owner passed on the anime 101
    When the owner brings back the anime 101
    And the owner opens the next season
    Then the anime to decide are "Harbor Stars"
    And none is passed on

  Scenario: Not a number of an anime
    When the owner passes on the anime "x"
    Then it is refused as no anime
