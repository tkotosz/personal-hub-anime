Feature: Plan an anime
  In order to remember what I want to watch
  As the owner
  I want to put an anime on my list from the hub

  Rules:
    - An anime that is not on the list is added as planned.
    - One that is on the list already keeps the status it has, whatever it is.
    - Nothing is changed when the list can't be asked first.

  Scenario: An anime that is not on the list
    Given the anime 101 is not on the owner's list
    When the owner plans the anime 101
    Then it was added
    And the anime 101 is on the list as "plan_to_watch"

  Scenario Outline: An anime that is on the list keeps its status
    Given the anime 101 is on the owner's list as "<status>"
    When the owner plans the anime 101
    Then it was there already
    And the anime 101 is on the list as "<status>"

    Examples:
      | status        |
      | watching      |
      | completed     |
      | on_hold       |
      | dropped       |
      | plan_to_watch |

  Scenario: An anime that does not exist
    When the owner plans the anime 999
    Then there is no such anime

  Scenario: The account is not connected
    Given the anime 101 is not on the owner's list
    And the owner's account is not connected
    When the owner plans the anime 101
    Then the owner has to connect the account

  Scenario: The list does not answer
    Given the anime 101 is not on the owner's list
    And the list does not answer
    When the owner plans the anime 101
    Then the owner has to try again later
