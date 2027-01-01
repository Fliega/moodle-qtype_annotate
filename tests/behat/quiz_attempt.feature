@qtype @qtype_annotate
Feature: Answer several annotate questions on one page of a quiz
  In order to lose nothing in an exam
  As a student
  I need my highlights to stay when I move through the quiz and come back

  Background:
    Given the following "users" exist:
      | username | firstname | lastname |
      | student  | Mara      | O'Neil   |
    And the following "courses" exist:
      | fullname | shortname |
      | A & B    | C1        |
    And the following "course enrolments" exist:
      | user    | course | role    |
      | student | C1     | student |
    And the following "activities" exist:
      | activity | name   | course | idnumber | preferredbehaviour |
      | quiz     | Review | C1     | quiz1    | deferredfeedback   |
    And the following "question categories" exist:
      | contextlevel    | reference | name           |
      | Activity module | quiz1     | Test questions |
    And the following "questions" exist:
      | questioncategory | qtype     | name          | template |
      | Test questions   | annotate  | Query review  | sql      |
      | Test questions   | annotate  | Passive voice | reading  |
      | Test questions   | truefalse | Last one      |          |
    And quiz "Review" contains the following questions:
      | question      | page |
      | Query review  | 1    |
      | Passive voice | 1    |
      | Last one      | 2    |

  @javascript
  Scenario: Highlights in two questions are kept while moving through the quiz
    Given I am on the "Review" "quiz activity" page logged in as student
    And I press "Attempt quiz"
    When I highlight from "$" to "user_id" in the annotate text
    And I click on "Security" "button" in the ".qtann-popover" "css_element"
    And I highlight from "was" to "written" in the annotate text
    And I drag from "Ada" beyond the annotate text
    Then "5" words should be highlighted in the annotate text
    And I press "Next page"
    And I press "Previous page"
    And "5" words should be highlighted in the annotate text

  @javascript
  Scenario: An answer that was taken back stays empty
    Given I am on the "Review" "quiz activity" page logged in as student
    And I press "Attempt quiz"
    And I click on the word "COMMIT" in the annotate text
    And I click on "Logic" "button" in the ".qtann-popover" "css_element"
    And I press "Next page"
    And I press "Previous page"
    When "1" words should be highlighted in the annotate text
    And I click on "Remove" "button" in the ".que.annotate" "css_element"
    And I press "Next page"
    And I press "Previous page"
    Then "0" words should be highlighted in the annotate text
