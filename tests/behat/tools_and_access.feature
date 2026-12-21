@qtype @qtype_annotate
Feature: Use the tag brush and the tag filter, on pages that meet accessibility standards
  In order to annotate dense texts quickly and with any input device
  As a student
  I need a tag brush, a tag filter, and pages that work with assistive technology

  Background:
    Given the following "users" exist:
      | username |
      | teacher  |
    And the following "courses" exist:
      | fullname | shortname |
      | Course 1 | C1        |
    And the following "course enrolments" exist:
      | user    | course | role           |
      | teacher | C1     | editingteacher |
    And the following "activities" exist:
      | activity | name   | course | idnumber |
      | quiz     | Quiz 1 | C1     | quiz1    |
    And the following "question categories" exist:
      | contextlevel    | reference | name           |
      | Activity module | quiz1     | Test questions |
    And the following "questions" exist:
      | questioncategory | qtype    | name         | template |
      | Test questions   | annotate | Query review | sql      |
      | Test questions   | annotate | Contract     | contract |
    And the following "questions" exist:
      | questioncategory | qtype    | name         | template | interactionmode |
      | Test questions   | annotate | Brush review | sql      | brush           |

  @javascript @accessibility
  Scenario: Paint flaws with a tag brush picked by mouse and by hotkey
    When I am on the "Brush review" "core_question > preview" page logged in as teacher
    Then "Security" should be the pressed annotate tag
    And I highlight from "$" to "user_id" in the annotate text
    And ".qtann-popover" "css_element" should not be visible
    And I click on "Logic" "button" in the ".qtann-toolbar" "css_element"
    And "Logic" should be the pressed annotate tag
    And I highlight from "DELETE" to "logs" in the annotate text
    And I should see "Highlights: 2"
    And "5" words should be highlighted in the annotate text
    And I focus the annotate text
    And I type "1"
    And "Security" should be the pressed annotate tag
    And the ".que.annotate" "css_element" should meet accessibility standards with "wcag143, wcag22aa" extra tests
    And I press "Submit and finish"
    And I should see "Flaws found: 2 of 2. Wrong highlights: 0."

  @javascript @accessibility
  Scenario: Fade the highlights of the other tags with the tag filter
    When I am on the "Query review" "core_question > preview" page logged in as teacher
    And I highlight from "$" to "user_id" in the annotate text
    And I click on "Security" "button" in the ".qtann-popover" "css_element"
    And I highlight from "DELETE" to "logs" in the annotate text
    And I click on "Logic" "button" in the ".qtann-popover" "css_element"
    Then no annotate tag should be pressed
    And "0" words should be faded in the annotate text
    And I click on "Security" "button" in the ".qtann-toolbar" "css_element"
    And "Security" should be the pressed annotate tag
    And "3" words should be faded in the annotate text
    And I click on "Logic" "button" in the ".qtann-toolbar" "css_element"
    And "Logic" should be the pressed annotate tag
    And "2" words should be faded in the annotate text
    And I click on "Logic" "button" in the ".qtann-toolbar" "css_element"
    And no annotate tag should be pressed
    And "0" words should be faded in the annotate text
    And "5" words should be highlighted in the annotate text

  @javascript @accessibility
  Scenario: The answer, the review and the editing form meet accessibility standards
    When I am on the "Contract" "core_question > preview" page logged in as teacher
    And I highlight from "soon" to "soon" in the annotate text
    And I click on "Ambiguity" "button" in the ".qtann-popover" "css_element"
    And the ".que.annotate" "css_element" should meet accessibility standards with "wcag143, wcag22aa" extra tests
    And I am on the "Query review" "core_question > preview" page
    And I highlight from "$" to "user_id" in the annotate text
    And I click on "Logic" "button" in the ".qtann-popover" "css_element"
    And I click on the word "COMMIT" in the annotate text
    And I click on "Logic" "button" in the ".qtann-popover" "css_element"
    And I press "Submit and finish"
    And the ".que.annotate" "css_element" should meet accessibility standards with "wcag143, wcag22aa" extra tests
    And I press "Side by side"
    And the ".que.annotate" "css_element" should meet accessibility standards with "wcag143, wcag22aa" extra tests
    And I am on the "Query review" "core_question > edit" page
    And the ".qtann-author" "css_element" should meet accessibility standards with "wcag143, wcag22aa" extra tests
