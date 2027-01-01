# Test plan

Tester: ______  Date: ______  Version: ______  Moodle: ______  Database: ______  Browser: ______

## Setup

- Moodle 4.5 to 5.3 with PHP 8.1 or later, PostgreSQL or MariaDB, on a site that is only for testing
- The plugin in `question/type/annotate` (from Moodle 5.1 on `public/question/type/annotate`) and installed under *Site
  administration > Notifications*
- *Site administration > Development > Debugging* on DEVELOPER, and `composer install` in the folder of Moodle. The
  script below needs both.
- Chrome or Firefox, and a phone or the phone view of the browser with 390 pixels width

From the folder of Moodle (below `public` from Moodle 5.1 on):

```bash
php question/type/annotate/tests/real/seed.php --students=300 --password=choose-one
```

The script takes about half a minute. It prints the addresses of the quizzes and the names of the people. Delete the
course afterwards to remove everything except the people.

## Test data

| Data | Content |
|---|---|
| Course | "Trial A & B: p<0.05 (annotate)", six separate groups, among them `Lab "B" & <i>co</i>` |
| Students | 300, names such as `<b>Ann</b>`, D'Arcy, 李 and Мария; every fiftieth is in no group |
| `...teacher` | teacher, sees all groups |
| `...tutor` | non-editing teacher, only in `Lab "B" & <i>co</i>` |
| `...nogroup` | non-editing teacher without a group |
| Quiz "Annotate: all kinds" | 12 questions, deferred feedback, one finished attempt per student |
| Quiz "Annotate: several tries" | the same questions, "Interactive with multiple tries" |
| Answers | for each question about 40 % right, 30 % partly right, 20 % wrong, 10 % empty |

| Question | Setting |
|---|---|
| 1 to 5 | SQL text with two tags: proportional, all or nothing, find one flaw, overall accuracy, brush by character |
| 6 | no tags, rising deduction for wrong highlights |
| 7, 8 | contract with corrections: graded by the teacher; graded at once |
| 9, 10 | prepared lines; random variants |
| 11, 12 | essay with `p<0.05`, umlauts, Chinese and Cyrillic; log file with 150 lines |

## Automatic tests

| What | Command | Passed when |
|---|---|---|
| Unit tests | `vendor/bin/phpunit --testsuite qtype_annotate_testsuite` | no failures, no deprecations |
| One test | `vendor/bin/phpunit --filter test_clear_wrong` | no failures |
| Browser tests | `php admin/tool/behat/cli/run.php --tags=@qtype_annotate` | all scenarios pass |
| JavaScript tests | `node --test 'tests/js/*.test.mjs'` in the folder of the plugin, Node 22.15 or newer | no failure |
| Style | `moodle-plugin-ci phpcs --max-warnings 0 question/type/annotate` | no output |
| JavaScript and styles | `npx grunt amd stylelint` in the plugin | no changes in `amd/build` |

Cases marked (automatic) are also covered by a unit or browser test. Try them by hand after changes to the page.

## Short round

- [ ] TP-01 Preview question 1 as `...teacher`. Drag across `FROM users`, choose "Security". The highlight and its row
  in the list below the text appear. (automatic)
- [ ] TP-02 *Undo*, *Redo* and *Reset highlights* do what they say. (automatic)
- [ ] TP-03 With the keyboard: arrow keys, Shift with an arrow key, Enter, then 1. The range is tagged with the first
  tag. (automatic)
- [ ] TP-04 Submit. Found and missed flaws are marked with text, not only with colour.
- [ ] TP-05 Question 9 "Prepared lines": a click switches a whole line on and off. (automatic)
- [ ] TP-06 Edit question 1. The form shows "Flaws: 2, decoys: 1". Mark one more word, save, open again: "Flaws: 3".
  (automatic)
- [ ] TP-07 Enter `She [[go::Verb::2]] to school.` as source text and press *Parse markup*. One flaw with weight 2.
  (automatic)
- [ ] TP-08 *Reports > Annotate report* lists the flaws, most often missed first. *Download CSV* opens in a spreadsheet.
  (automatic)
- [ ] TP-09 Export the category as Moodle XML and import it into another quiz. Flaws, tags and weights are the same.
- [ ] TP-10 With 390 pixels width, tap the first and the last word of a range and choose a tag.
- [ ] TP-11 Look at the browser console on the attempt, the review, the form and the report. No errors of the plugin.
- [ ] TP-70 On Moodle 4.5, open both views of the report and the form with 390 and with 1366 pixels width. There is no
  grey caption "Flaws, most often missed first" above the table, and the menus for type and tag are as wide as the
  fields below them.

## Answering, as a student

- [ ] TP-20 Question 1: find both flaws with the right tag. 1.00 of 1.00.
- [ ] TP-21 Question 1: right place, wrong tag. Only the share for the place is credited.
- [ ] TP-22 Question 2 "all or nothing": one flaw found, one missed. 0.
- [ ] TP-23 Question 3 "find one flaw": one flaw is enough for full marks.
- [ ] TP-24 Question 4 "overall accuracy": highlight the whole text with the tag "Security". 0.35.
- [ ] TP-25 Question 5 "brush by character": choose a tag first, then paint. Single characters can be marked.
  (automatic)
- [ ] TP-26 Question 6 "No tags": both flaws and one wrong highlight give full marks, with three wrong ones 0.63.
- [ ] TP-27 Question 8 "Corrections": enter `by 1 May` as expected correction of "soon" on the form. The answer `by 1
  May` earns the full share, `tomorrow` only the credit for a wrong correction. (automatic)
- [ ] TP-28 Question 10 "Random variants": two attempts show different flaws, and each is graded by its own text.
  (automatic)
- [ ] TP-29 Question 11 "Essay": `p<0.05`, `Müller & Söhne`, `数据` and `<b>warm</b>` appear as they were typed.
- [ ] TP-30 Question 12 "Long log" with 150 lines: highlighting stays quick, the numbers of the lines fit.
- [ ] TP-12 Question 1: start a highlight in the last line and let go of the mouse below the question. The highlight is
  there. (automatic)
- [ ] TP-36 Question 8 "Corrections": type a correction, press *Undo*, then *Redo* without leaving the field. The typed text
  is back. (automatic)
- [ ] TP-37 Two Annotate questions on one page: highlight in both, go to the next page and back. Each question has its own
  highlights. (automatic)
- [ ] TP-31 Highlight a range that overlaps an earlier one. The earlier one is cut back, no word is marked twice.
- [ ] TP-32 Try to add more highlights than the setting *Highlights per response* allows. A note appears and nothing is
  lost.
- [ ] TP-33 Leave the page and return, then reload. All highlights are there.
- [ ] TP-34 Quiz "several tries", question 1: one flaw right, one wrong place, *Check*, *Try again* with "Clear
  incorrect responses". The right highlight stays, the wrong one is gone. (automatic)
- [ ] TP-35 The same with an empty answer, and with only wrong highlights: the next try starts empty.

## Review and grading

- [ ] TP-40 Switch off "Right answer" in the quiz. Missed flaws are not shown, also not in the page source. (automatic)
- [ ] TP-41 Switch off "Whether correct" and "Specific feedback". Highlights appear without a verdict. (automatic)
- [ ] TP-42 During an attempt the page source contains no flaws, decoys or corrections. (automatic)
- [ ] TP-43 *Manual grading*, question 7: a suggested mark is shown. Enter 0.7 and the comment "p<0.05 is wrong". The
  attempt has the mark and the comment. (automatic)
- [ ] TP-44 As `...tutor`, *Manual grading* offers only answers of the own group.
- [ ] TP-45 Remove every highlight, go to the next page and back, hand in. The history shows "Saved:" without a placeholder.
  (automatic)

## Authoring, as a teacher

- [ ] TP-50 *Import* the file `tests/fixtures/flaws.csv` into question 1. The preview says which rows fit, appear twice
  or are not found. Nothing changes before *Add to the question*. (automatic)
- [ ] TP-51 *Export* the flaws as CSV and JSON, delete them and import the file. All are back.
- [ ] TP-52 Save the tags as a preset for the course, use it in another question, delete it.
- [ ] TP-71 Name a tag "p<0.05", save the tags as preset "a<b & c" and choose this preset in another question. Both
  names are complete there, in the preview and in the review. A name typed as `<b>x</b>` becomes "x". (automatic for the
  names)
- [ ] TP-53 Insert a line above the text after marking. The marks stay on their words. Replace the whole text: the marks
  disappear and the note below asks for a new flaw.
- [ ] TP-54 Log out in a second tab and choose a file for the import, then press *Parse markup*. The form stays, a
  message says that the session has ended, and all texts are still there. (automatic)
- [ ] TP-55 Stop the web server and press *Parse markup*. A message appears after a minute at the latest; the form can
  be used again.
- [ ] TP-56 Save without a source text. The form names the field. (automatic)
- [ ] TP-57 Open the question as `...tutor`. The editing form is refused.
- [ ] TP-58 Form: mark the same words twice as flaws and save. A message names the problem; with the same "Alternative group"
  it can be saved. (automatic)
- [ ] TP-59 Form: double-click *Save preset* and *Delete preset*. One preset is made and one is deleted. (automatic)
- [ ] TP-72 Put a log line with terminal colours into the source text, export the question as XML and import it. Same text,
  same flaws. (automatic)

## Report, regrading and copies

- [ ] TP-60 The report as `...teacher`: numbers of all participants, then of one group. The percentages of a flaw add up
  to 100.
- [ ] TP-61 As `...tutor`: only the own group; another group in the address is ignored. As `...nogroup`: no numbers,
  also not in the download. (automatic)
- [ ] TP-62 As a student or without a login: the report is refused.
- [ ] TP-63 The second tab lists decoys and places marked by mistake, with a heat map. (automatic)
- [ ] TP-64 Rename a tag and regrade all attempts. It works, and the highlights carry the new name. (automatic)
- [ ] TP-65 Let two tags change places and regrade. It is refused with an explanation, all marks stay. (automatic)
- [ ] TP-66 Change the source text and regrade. It is refused. (automatic)
- [ ] TP-67 Duplicate the quiz. The copy has 12 questions and no attempts.
- [ ] TP-68 Back up the course with users and restore it. Attempts, marks and highlights are the same. (automatic)
- [ ] TP-69 Reset the course with "Remove all quiz attempts". The report says that there are no answers.

## Real test

300 students, 12 questions, 298 or more finished attempts per quiz, among them a text of 150 lines.

1. Run the script. Open the report, the quiz reports and the manual grading as teacher, tutor and the teacher without a
   group.
2. Answer both quizzes yourself, once with the mouse, once with the keyboard only, once on a phone.
3. Answer a quiz that also contains other question types on the same page. The keys 1 to 9 act only on the focused
   question.
4. Regrade everything without a change. No mark may differ.
5. Install the previous release, make attempts, then update. Marks and texts of finished attempts are the same as
   before, except for answers that were stored damaged.
6. Edit and save every question without a change and compare the XML export before and after.

| Measured with version 1.0.1 | Result | Limit |
|---|---|---|
| Review of 12 questions | 0.3 s, 77 database reads | 1.5 s |
| Editing form | 0.4 s, 177 database reads | 2 s |
| Annotate report, 298 students | 0.3 s, 59 database reads | 3 s |
| Annotate report, one group of 49 | 0.2 s, 59 database reads | 3 s |
| Wrong highlights, 298 students | 0.2 s, 59 database reads | 3 s |
| Statistics, calculated anew from 298 attempts | 0.4 s | 10 s |
| 298 attempts with 12 answers each, submitted and graded | 17 s | 60 s |
| Backup and two restores with 298 attempts | under 50 s | 3 minutes |
| Update of 50,000 damaged answers from 1.0.0 | 50 s | 3 minutes |

Moodle 5.3, PHP 8.4, PostgreSQL, December 2026, one computer for server, database and browser.

## Tracing a problem

- Answers are in the table `question_attempt_step_data`, name `answer`: `s` and `e` are the first and last word, `t` is
  the number of the tag, `f` the correction. Flaws are in `qtype_annotate_spans`, tags in `qtype_annotate_tags`.
- A highlight is at the wrong word: compare the source text of both versions of the question. A regrade needs the same
  text.
- The report is empty: it counts only the last finished attempt of students, and the link appears after up to five
  minutes.
- The console message "not a valid selector" on attempts comes from `theme/boost/aria.js` of Moodle and has no effect.
- A report needs the version of the plugin, Moodle and the browser, the question as Moodle XML, the answer as text
  (*Response history* in the review), and the messages of the browser console.
