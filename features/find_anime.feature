Feature: Find anime by their titles
  In order to make a deck of the anime somebody talks about
  As the owner's assistant
  I want to know which anime are meant by the titles I heard

  Rules:
    - Each title gives what may be meant by it; one that is not found gives nothing, and the others are still found.
    - 1 to 25 titles are searched at once.

  Background:
    Given there are these anime
      | id  | title                 | list    |
      | 101 | Harbor Stars          |         |
      | 102 | Harbor Stars Season 2 | dropped |
      | 103 | Crystal Bloom         |         |

  Scenario: Some titles
    When the titles "Crystal Bloom, Paper Moon, Harbor Stars" are searched
    Then "Crystal Bloom" may be "Crystal Bloom"
    And "Harbor Stars" may be "Harbor Stars, Harbor Stars Season 2"
    And nothing is found for "Paper Moon"

  Scenario Outline: Titles that can't be searched
    When <titles> are searched
    Then the titles are refused

    Examples:
      | titles      |
      | no titles   |
      | 26 titles   |
      | empty words |

  Scenario: The account is not connected
    Given the owner's account is not connected
    When the titles "Crystal Bloom" are searched
    Then the owner has to connect the account

  Scenario: The list does not answer
    Given the list does not answer
    When the titles "Crystal Bloom" are searched
    Then the owner has to try again later
