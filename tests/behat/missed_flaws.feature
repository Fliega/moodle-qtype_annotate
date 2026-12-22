@qtype @qtype_annotate
Feature: See which flaws a class missed and what it highlighted by mistake
  In order to know what to teach again
  As a teacher
  I need a report of the flaws students missed and the places they marked wrongly in a quiz

  Background:
    Given the following "users" exist:
      | username | firstname |
      | teacher  | Tea       |
      | tutor    | Tutor     |
      | student1 | Ann       |
      | student2 | Bob       |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "course enrolments" exist:
      | user     | course | role           |
      | teacher  | C1     | editingteacher |
      | tutor    | C1     | teacher        |
      | student1 | C1     | student        |
      | student2 | C1     | student        |
    And the following "groups" exist:
      | name    | course | idnumber |
      | Group A | C1     | GA       |
    And the following "group members" exist:
      | user     | group |
      | student1 | GA    |
    And the following "activities" exist:
      | activity | name   | course | idnumber | groupmode |
      | quiz     | Quiz 1 | C1     | quiz1    | 1         |
    And the following "question categories" exist:
      | contextlevel    | reference | name           |
      | Activity module | quiz1     | Test questions |
    And the following "questions" exist:
      | questioncategory | qtype    | name         | template |
      | Test questions   | annotate | Query review | sql      |
    And quiz "Quiz 1" contains the following questions:
      | question     | page |
      | Query review | 1    |
    And user "student1" has attempted "Quiz 1" with responses:
      | slot | response                                    |
      | 1    | [{"s":7,"e":8,"t":1},{"s":10,"e":12,"t":2}] |
    And user "student2" has attempted "Quiz 1" with responses:
      | slot | response                                    |
      | 1    | [{"s":7,"e":8,"t":1},{"s":14,"e":14,"t":2}] |

  Scenario: A teacher sees the flaws in order and filters by group
    When I am on the "C1" "Course" page logged in as "teacher"
    And I navigate to "Reports" in current page administration
    And I click on "Annotate report" "link"
    Then I should see "Answers analysed: 2."
    And "DELETE FROM logs" "table_row" should appear before "$user_id" "table_row"
    And I should see "50%" in the "DELETE FROM logs" "table_row"
    And I should see "(1 of 2)" in the "DELETE FROM logs" "table_row"
    And I should see "Query review" in the "$user_id" "table_row"
    And I set the field "Separate groups" to "Group A"
    And I click on "Go" "button" in the ".groupselector" "css_element"
    And I should see "Answers analysed: 1."
    And I should see "(0 of 1)" in the "DELETE FROM logs" "table_row"

  Scenario: A tutor outside every group sees no results of separate groups
    When I am on the "C1" "Course" page logged in as "tutor"
    And I navigate to "Reports" in current page administration
    And I click on "Annotate report" "link"
    Then I should not see "DELETE FROM logs"

  Scenario: A teacher sees the decoys students fell for and can download them
    When I am on the "C1" "Course" page logged in as "teacher"
    And I navigate to "Reports" in current page administration
    And I click on "Annotate report" "link"
    And I click on "Wrong highlights" "link"
    Then I should see "Decoys that were highlighted"
    And I should see "50%" in the "COMMIT" "table_row"
    And I should see "Logic" in the "COMMIT" "table_row"
    And I should see "Where students highlighted by mistake"
    And "Download CSV" "button" should exist
    And I should not see "Bob"

  @javascript @accessibility
  Scenario: Both views of the report meet accessibility standards
    When I am on the "C1" "Course" page logged in as "teacher"
    And I navigate to "Reports" in current page administration
    And I click on "Annotate report" "link"
    Then the "#region-main" "css_element" should meet accessibility standards with "wcag143, wcag22aa" extra tests
    And I click on "Wrong highlights" "link"
    And the "#region-main" "css_element" should meet accessibility standards with "wcag143, wcag22aa" extra tests
