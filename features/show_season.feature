Feature: Show a season
  In order to choose what to watch before a season begins
  As the owner
  I want to go through the anime that start in it

  Rules:
    - The next season is the one after today's: winter begins in January, spring in April, summer in July, fall in October.
    - An anime that is on the owner's list is left out, whatever its status.
    - One the owner passed on is told apart, so that it can be brought back.
    - One that goes on from an earlier season is left out, and so are music videos, advertisements and trailers.
    - The most popular ones come first.

  Background:
    Given it is "2026-12-25"
    And these anime are in the season "winter 2027"
      | id  | title         | format | starts in   | members | list          |
      | 101 | Harbor Stars  | tv     | winter 2027 | 500     |               |
      | 102 | Crystal Bloom | movie  | winter 2027 | 900     |               |
      | 103 | Paper Moon    | tv     | winter 2027 | 800     | plan_to_watch |
      | 104 | Iron Garden   | tv     | winter 2027 | 700     | dropped       |
      | 105 | Long Voyage   | tv     | spring 2026 | 600     |               |
      | 106 | Sea Song      | music  | winter 2027 | 400     |               |
      | 107 | Night Tram    | ona    |             | 300     |               |
    And these anime are in the season "fall 2026"
      | id  | title        | format | starts in | members | list |
      | 201 | Autumn Kites | tv     | fall 2026 | 100     |      |

  Scenario: The next season
    When the owner opens the next season
    Then the season is "winter 2027"
    And the anime to decide are "Crystal Bloom, Harbor Stars, Night Tram"
    And none is passed on

  Scenario: This season
    When the owner opens this season
    Then the season is "fall 2026"
    And the anime to decide are "Autumn Kites"

  Scenario: What was passed on, the last one first
    Given the owner passed on the anime 101
    And the owner passed on the anime 102
    When the owner opens the next season
    Then the anime to decide are "Night Tram"
    And the anime passed on are "Crystal Bloom, Harbor Stars"

  Scenario: One passed on that was put on the list since
    Given the owner passed on the anime 103
    When the owner opens the next season
    Then none is passed on

  Scenario: The account is not connected
    Given the owner's account is not connected
    When the owner opens the next season
    Then the owner has to connect the account

  Scenario: The list does not answer
    Given the list does not answer
    When the owner opens the next season
    Then the owner has to try again later
