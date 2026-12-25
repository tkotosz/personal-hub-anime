Feature: Go through a deck
  In order to decide about each anime of a deck once
  As the owner
  I want to see what is left of it

  Rules:
    - The anime come in the order of the list the deck was made from.
    - One planned or passed on is no longer asked about, wherever that was decided.
    - One brought back is asked about again.
    - A deck with nothing left to decide is no longer listed, but it can still be opened.

  Background:
    Given there are these anime
      | id  | title         | list |
      | 101 | Harbor Stars  |      |
      | 102 | Crystal Bloom |      |
      | 103 | Paper Moon    |      |
    And the deck "Top 3" of the anime "103, 101, 102"

  Scenario: A new deck
    When the owner opens the deck "Top 3"
    Then the deck's anime to decide are "Paper Moon, Harbor Stars, Crystal Bloom"
    And the deck's anime passed on are ""

  Scenario: Some of it is decided
    Given the anime 103 is not on the owner's list
    When the owner plans the anime 103
    And the owner passes on the anime 102
    And the owner opens the deck "Top 3"
    Then the deck's anime to decide are "Harbor Stars"
    And the deck's anime passed on are "Crystal Bloom"
    And the deck "Top 3" has 1 left

  Scenario: Put on the list elsewhere
    Given there are these anime
      | id  | title      | list     |
      | 103 | Paper Moon | watching |
    When the owner opens the deck "Top 3"
    Then the deck's anime to decide are "Harbor Stars, Crystal Bloom"

  Scenario: All of it is decided, and one is brought back
    When the owner passes on the anime 101
    And the owner passes on the anime 102
    And the owner passes on the anime 103
    Then there are no open decks
    When the owner opens the deck "Top 3"
    Then the deck's anime passed on are "Paper Moon, Crystal Bloom, Harbor Stars"
    When the owner brings back the anime 102
    Then the open decks are "Top 3"

  Scenario: The newest deck comes first
    Given the deck "Another" of the anime "102"
    Then the open decks are "Another, Top 3"

  Scenario: The list does not answer
    Given the list does not answer
    When the owner opens the deck "Top 3"
    Then the owner has to try again later

  Scenario: No such deck
    When the owner opens a deck that does not exist
    Then there is no such deck
