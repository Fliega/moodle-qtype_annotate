# Annotate question type for Moodle

[![CI](https://github.com/Fliega/moodle-qtype_annotate/actions/workflows/ci.yml/badge.svg)](https://github.com/Fliega/moodle-qtype_annotate/actions/workflows/ci.yml)
![Moodle 4.5 to 5.3](https://img.shields.io/badge/Moodle-4.5%20to%205.3-orange)
[![License: GPL v3+](https://img.shields.io/badge/License-GPL%20v3%2B-blue)](LICENSE)

Students find the flaws in a text by highlighting them: bugs in code, grammar mistakes, risky clauses in a contract,
weak arguments in an article. They can tag each highlight, and even propose a correction. Moodle grades the answer with
partial credit and shows exactly what was right, wrong and missed.

![A student tags a highlighted flaw](docs/screenshots/student.png)

## What it does

**For students**

- Highlight by dragging, by tapping the first and last word, or with the keyboard alone.
- Highlights snap to words, whole lines or characters, so nobody loses marks for a sloppy drag.
- Undo, redo, resize and a plain list of all highlights below the text.
- A review that marks each highlight in the text and explains it, or shows it side by side with the model answer.

**For teachers**

- Paste a text, drag across its flaws, save. Quick setups fill in sensible settings for common tasks.
- Or write the flaws inline: `[[text::Tag::Weight::Feedback]]`. A weight of 0 makes a decoy.
- Or import the flaws from a CSV or JSON file, and export them to reuse or edit in a spreadsheet.
- Five interactions: highlight and tag, highlight only, toggle pre-defined parts, brush, and find, tag and fix.
- Your own tags with colours and line patterns, and tag presets to reuse in a course.
- Alternative groups, when either of two places is a right answer.
- Random variants: `{first | second}` becomes one of its alternatives in each attempt.
- A report of the flaws a class missed most often in a quiz, and of what it highlighted by mistake, with CSV downloads.

![Review of an attempt](docs/screenshots/review.png)

![Marking flaws in the editing form](docs/screenshots/author.png)

## Grading methods

| Method | Mark |
| --- | --- |
| Proportional (recommended) | Credit per flaw by weight, overlap and tag |
| All or nothing | Full marks only if every flaw is found exactly and nothing else is highlighted |
| Find at least K flaws | Full marks from K flaws on, a share below that |
| Overall accuracy (F1) | Compares all highlighted words with all marked words |
| Teacher grades, with a suggestion | Waits for manual grading and shows a suggested mark |

Wrong highlights can cost a fixed deduction, a rising one with the first free, or nothing. A minimum overlap stops
students from simply highlighting everything. All grading happens on the server.

## Import and export of flaws

The marking panel of the editing form reads and writes files with one flaw per row. Choose a file to see a preview: each
row is ready, ambiguous, not found, already marked or not valid. Nothing changes until you confirm, and flaws that are
already marked stay as they are.

| Column | Meaning |
| --- | --- |
| `text` | The marked text, exactly as in the source. The only column you need |
| `line` | Line on which the text starts |
| `occurrence` | Which one, if the text occurs more than once: on that line, or in the whole text without a line |
| `tag` | Tag name. New tags are created. Empty accepts any tag |
| `type` | `flaw` or `decoy` |
| `weight` | Weight, 1 if empty. Without a type, 0 makes a decoy |
| `group` | Number shared by flaws that are alternatives |
| `correction` | Expected correction |
| `regex` | `1` if the correction is a regular expression |
| `feedback` | Feedback for students |

CSV files need a first row with these names and may use commas, semicolons or tabs. JSON files hold a list of objects
with the same names. Files must be saved as UTF-8, with up to 500 rows and 512 KB. In exported CSV files, a cell that a
spreadsheet could run as a formula starts with an apostrophe, which the import removes again.

![Preview of an import](docs/screenshots/import.png)

## Report: missed flaws and wrong highlights

Open a course and go to **Reports > Annotate report**. The link appears once a quiz has finished answers to Annotate
questions, which can take up to five minutes. Pick a quiz, and a group if the quiz uses groups. The table lists every
flaw, most often missed first, with the share of answers that missed it, got it partly right or found it.

- Only the last finished attempt of each student counts. Teacher previews and blank answers do not.
- A flaw inside a random variant counts only for students who saw that variant.
- If a question was changed between attempts, each version is listed separately.

![The flaws a class missed most often](docs/screenshots/report.png)

The **Wrong highlights** tab shows the other side: decoys students fell for, and places without a flaw that they
marked, most often first, with the tags they chose. A heat map of each text shades what was marked by mistake; every
shaded part also shows the number of answers, so the colour is never needed to read it. Places in a random variant are
counted for that variant only.

![Places a class highlighted by mistake](docs/screenshots/report-wrong.png)

**Download CSV** saves the current tab for the chosen quiz and group. Neither the page nor the download names any
student, and cells that a spreadsheet could run as a formula start with an apostrophe.

## Requirements

- Moodle 4.5 LTS to 5.3
- A PHP version supported by your Moodle release

There are no other dependencies and no calls to outside services, so it also suits locked-down exam rooms.

## Installation

1. Download the zip from the [releases page](https://github.com/Fliega/moodle-qtype_annotate/releases).
2. Go to **Site administration > Plugins > Install plugins** and upload it.
3. Follow the prompts to finish the upgrade.

Or place the files in `question/type/annotate` (`public/question/type/annotate` from Moodle 5.1) and run
`php admin/cli/upgrade.php`.

## Settings

Under **Site administration > Plugins > Question types > Annotate**:

- the default interaction, snapping and grading method for new questions
- the longest source text (20,000 characters by default)
- the most highlights in one answer (200 by default)

## Capabilities and web services

| Capability | Allows | Default roles |
| --- | --- | --- |
| `qtype/annotate:managetagsets` | Saving and deleting tag presets | Editing teacher, manager |

Anyone who may see the reports of a quiz (`mod/quiz:viewreports`) can open the report for it, and download it.

The editing form uses five web services: `qtype_annotate_parse_markup`, `qtype_annotate_check_import`,
`qtype_annotate_export_flaws`, `qtype_annotate_save_tagset` and `qtype_annotate_delete_tagset`.

## Privacy

Answers are stored by Moodle's question engine. The plugin itself stores only each teacher's last choices for new
questions, as user preferences that Moodle's privacy tools can export.

## Accessibility

Everything works with the keyboard, and changes are announced to screen readers. Tags differ by line pattern as well as
colour, and review states carry a symbol and a word. Light and dark themes are supported. Automated checks (axe, WCAG
2.2 AA with colour contrast) run on answering, review, the editing form and both report views.

![Review of an attempt in the dark theme](docs/screenshots/review-dark.png)

## Moodle app

Students can answer and review in the official Moodle app, online and in offline quiz attempts: tap the first and the
last word, choose a tag, write a correction, undo and redo. The app shows the same question as the browser and stores
the same answer, so an attempt started in one can be finished in the other. Grading stays on the server. The site
needs mobile services enabled; nothing else is to be set up.

![Tagging a flaw on a phone](docs/screenshots/app.png)

## Limitations

- In the app, editing questions, the report and keyboard shortcuts are browser only.
- Answering needs JavaScript.
- The report covers quizzes only, one at a time. The page lists up to 50 wrong places and 10 heat maps; the download
  has every place.
- Syntax colours are a light reading aid, not a full parser. They never affect grading.
- Source texts can have up to 20,000 characters (an admin setting). At that size in character mode, every step stays
  under 35 ms in a desktop browser, except a single highlight over the whole text, which takes about a quarter of a
  second to draw.

## Roadmap

1.0.0 covers everything that was planned. Ideas and requests are welcome in the
[issue tracker](https://github.com/Fliega/moodle-qtype_annotate/issues).

## Support

See [SUPPORT.md](SUPPORT.md), and [SECURITY.md](SECURITY.md) for reporting vulnerabilities.

## License

Copyright 2026 [Fliega](https://github.com/Fliega). Released under the [GNU GPL v3 or later](LICENSE).

Use at your own risk.
