Feature: Delete a deck
  In order to be rid of a deck I don't want to go through
  As the owner
  I want to delete it

  Rules:
    - What was decided with the deck stays decided.

  Background:
    Given there are these anime
      | id  | title         | list |
      | 101 | Harbor Stars  |      |
      | 102 | Crystal Bloom |      |
    And the deck "Top 2" of the anime "101, 102"

  Scenario: Deleted half way
    Given the owner passes on the anime 101
    When the owner deletes the deck "Top 2"
    Then there are no open decks
    When a deck "Again" is made with the anime "101, 102"
    Then the deck asks about "Crystal Bloom"

  Scenario: No such deck
    When the owner deletes a deck that does not exist
    Then there is no such deck
