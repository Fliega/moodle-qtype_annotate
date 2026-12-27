@qtype @qtype_annotate
Feature: Find flaws in a text by highlighting them
  In order to assess how carefully students read
  As a teacher
  I need to write annotate questions that students can answer by mouse and keyboard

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
      | questioncategory | qtype    | name          | template |
      | Test questions   | annotate | Query review  | sql      |
      | Test questions   | annotate | Passive voice | reading  |
      | Test questions   | annotate | Contract      | contract |
      | Test questions   | annotate | Log file      | lines    |

  @javascript
  Scenario: Highlight, tag, undo and submit with the mouse
    When I am on the "Query review" "core_question > preview" page logged in as teacher
    Then I should see "Flaws to find: 2"
    And I highlight from "$" to "user_id" in the annotate text
    And I click on "Security" "button" in the ".qtann-popover" "css_element"
    And "2" words should be highlighted in the annotate text
    And I should see "Highlights: 1"
    And I highlight from "DELETE" to "logs" in the annotate text
    And I click on "Logic" "button" in the ".qtann-popover" "css_element"
    And "5" words should be highlighted in the annotate text
    And I press "Undo"
    And "2" words should be highlighted in the annotate text
    And I press "Redo"
    And I press "Submit and finish"
    And the state of "Highlight every flaw." question is shown as "Correct"
    And I should see "Use a placeholder."
    And I should see "Flaws found: 2 of 2. Wrong highlights: 0."
    And I press "Side by side"
    And I should see "Model answer"

  @javascript
  Scenario: Highlight with the keyboard only
    When I am on the "Query review" "core_question > preview" page logged in as teacher
    And I focus the annotate text
    And I press the down key
    And I press the shift + right key
    And I press the shift + right key
    And I type "2"
    Then I should see "Highlights: 1"
    And "3" words should be highlighted in the annotate text
    And I press "Submit and finish"
    And the state of "Highlight every flaw." question is shown as "Partially correct"
    And I should see "Missed"

  @javascript
  Scenario: Highlight without tags
    When I am on the "Passive voice" "core_question > preview" page logged in as teacher
    And I highlight from "was" to "written" in the annotate text
    And I click on the word "Ada" in the annotate text
    Then I should see "Highlights: 2"
    And I press "Submit and finish"
    And I should see "Flaws found: 1 of 2. Wrong highlights: 1."

  @javascript
  Scenario: Toggle whole lines
    When I am on the "Log file" "core_question > preview" page logged in as teacher
    And I click on the word "10:02 stop" in the annotate text
    And "1" words should be highlighted in the annotate text
    And I click on the word "10:02 stop" in the annotate text
    And I should see "Highlights: 0"
    And I click on the word "10:01 disk full" in the annotate text
    And I press "Submit and finish"
    Then the state of "Highlight every flaw." question is shown as "Correct"

  @javascript
  Scenario: Propose a correction and wait for the teacher
    When I am on the "Contract" "core_question > preview" page logged in as teacher
    And I click on the word "soon" in the annotate text
    And I click on "Ambiguity" "button" in the ".qtann-popover" "css_element"
    And I set the field with xpath "//div[@data-region='popover']//input" to "by 1 May"
    And I click on "Done" "button" in the ".qtann-popover" "css_element"
    And I press "Submit and finish"
    Then the state of "Highlight every flaw." question is shown as "Complete"

  @javascript
  Scenario: Write a question by parsing markup and marking a second flaw
    When I am on the "Quiz 1" "mod_quiz > question bank" page logged in as teacher
    And I press "Create a new question ..."
    And I set the field "Annotate" to "1"
    And I click on "Add" "button" in the "Choose a question type to add" "dialogue"
    And I set the following fields to these values:
      | Question name | Grammar                    |
      | Question text | Find the mistakes.         |
      | Source text   | She [[go::Verb::2]] to scool. |
    Then I should see "The source text contains quick-tag markup."
    And I press "Parse markup"
    And I should see "Flaws: 1, decoys: 0"
    And the field "Source text" matches value "She go to scool."
    And I click on the word "scool" in the annotate text
    And I should see "Flaws: 2, decoys: 0"
    And I press "Save changes"
    And I should see "Grammar"
    And I am on the "Grammar" "core_question > edit" page
    And I should see "Flaws: 2, decoys: 0"
    And "2" words should be highlighted in the annotate text

  @javascript
  Scenario: The form stays open when the session has ended
    Given I am on the "Query review" "core_question > edit" page logged in as "teacher"
    And I set the field "Question name" to "Two flaws"
    When the session behind the annotate form ends
    And I choose the annotate file "flaws.csv"
    Then I should see "The session has been logged out or has expired."
    And the field "Question name" matches value "Two flaws"

  @javascript
  Scenario: Import flaws from a file after a preview
    When I am on the "Query review" "core_question > edit" page logged in as teacher
    And I should see "Flaws: 2, decoys: 1"
    And I choose the annotate file "flaws.csv"
    Then I should see "Ready to add: 2 of 5."
    And I should see "Found 2 times." in the "FROM" "table_row"
    And I should see "Not found" in the "missing" "table_row"
    And I should see "Already marked" in the "$user_id" "table_row"
    And I should see "Overlaps another marked range." in the "logs" "table_row"
    And I should see "Flaws: 2, decoys: 1"
    And I press "Cancel"
    And I should not see "Ready to add"
    And I choose the annotate file "latin1.csv"
    And I should see "The file is not saved as UTF-8 text."
    And I choose the annotate file "flaws.csv"
    And I press "Add to the question"
    And I should see "Flaws: 4, decoys: 1"
    And I should not see "Ready to add"
    And I set the field "Question name" to "Imported"
    And I press "id_submitbutton"
    And I am on the "Imported" "core_question > edit" page
    And I should see "Flaws: 4, decoys: 1"

  Scenario: Saving without a source text is refused
    When I am on the "Query review" "core_question > edit" page logged in as teacher
    And I set the field "Source text" to ""
    And I press "id_submitbutton"
    Then I should see "Enter the text or code that students will work on."
