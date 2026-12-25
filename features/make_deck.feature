Feature: Make a deck of a list of anime
  In order to choose what to watch from a video or an article
  As the owner
  I want its anime as a deck

  Rules:
    - An anime that is on the owner's list is left out, whatever its status, and so is one the owner passed on.
    - What was left out is told.
    - A list with nothing left to decide makes no deck.
    - A deck has a name, 1 to 50 anime, and maybe the web address of what it is from.

  Background:
    Given there are these anime
      | id  | title         | list      |
      | 101 | Harbor Stars  |           |
      | 102 | Crystal Bloom |           |
      | 103 | Paper Moon    | completed |
      | 104 | Iron Garden   |           |
    And the owner passed on the anime 104

  Scenario: A list from a video
    When a deck "Top 5 of winter" is made from "https://videos.example/top-5" with the anime "102, 103, 101, 104, 999"
    Then the deck asks about "Crystal Bloom, Harbor Stars"
    And "Paper Moon" was left out as on the list
    And "Iron Garden" was left out as passed on
    And the number "999" was not found
    And the open decks are "Top 5 of winter"

  Scenario: Named twice in a list
    When a deck "Twice" is made with the anime "101, 0101, 101"
    Then the deck asks about "Harbor Stars"

  Scenario: Nothing left to decide
    When a deck "Seen it all" is made with the anime "103, 104"
    Then no deck was made
    And "Paper Moon" was left out as on the list
    And there are no open decks

  Scenario Outline: What can't be a deck
    When a deck "<name>" is made from "<source>" with the anime "<anime>"
    Then the deck is refused for its "<field>"
    And there are no open decks

    Examples:
      | name  | source                   | anime  | field  |
      |       | https://videos.example/1 | 101    | name   |
      | Top 5 | javascript:alert(1)      | 101    | source |
      | Top 5 | https://                 | 101    | source |
      | Top 5 | https://videos.example/1 |        | malIds |
      | Top 5 | https://videos.example/1 | 101, x | malIds |

  Scenario: More than a deck holds
    When a deck of 51 anime is made
    Then the deck is refused for its "malIds"

  Scenario: The list does not answer
    Given the list does not answer
    When a deck "Top 5" is made with the anime "101"
    Then the owner has to try again later
    And there are no open decks
