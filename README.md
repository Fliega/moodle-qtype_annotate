# Annotate question type for Moodle

A question type in which students find flaws in a text by highlighting them, for example bugs in code, grammar mistakes,
risky clauses in a contract or weak arguments in an article.

[![CI](https://github.com/Fliega/moodle-qtype_annotate/actions/workflows/ci.yml/badge.svg?branch=main)](https://github.com/Fliega/moodle-qtype_annotate/actions/workflows/ci.yml)
[![Release](https://img.shields.io/github/v/release/Fliega/moodle-qtype_annotate?include_prereleases&label=release)](https://github.com/Fliega/moodle-qtype_annotate/releases)
![Moodle 4.5 to 5.3](https://img.shields.io/badge/Moodle-4.5%20to%205.3-f98012)
[![License: GPL v3 or later](https://img.shields.io/badge/license-GPL--3.0--or--later-blue)](LICENSE)

[Features](#features) · [Compatibility](#compatibility) · [Quality](#quality) · [Installation](#installation) ·
[Import and export of flaws](docs/import-export.md) · [Changelog](CHANGELOG.md) · [Support](SUPPORT.md)

![A student tags a highlighted flaw](docs/screenshots/student.png)

## Overview

Annotate asks students to work on the text itself. They highlight each flaw, can tag it with a category and can propose
a correction. Moodle grades the answer on the server with partial credit, and the review shows what was right, wrong
and missed.

Teachers mark the flaws directly in the editing form, write them inline or import them from a file. For each quiz, a
report shows which flaws a class missed most often and what it highlighted by mistake.

## Features

### Answering and review

- Highlight by dragging, by tapping the first and last word, or with the keyboard alone
- Highlights that snap to words, whole lines or characters
- Undo, redo, resizing and a plain list of all highlights below the text
- Review that marks and explains each highlight in the text, or shows it side by side with the model answer
- Answering and review in the Moodle app, see [Moodle app](#moodle-app)

### Authoring

- Visual marking of flaws in the pasted text, with quick setups for common tasks
- Inline notation `[[text::Tag::Weight::Feedback]]`. A weight of 0 makes a decoy.
- Import and export of flaws as CSV or JSON
- Five interactions: highlight and tag, highlight only, toggle pre-defined parts, brush, and find, tag and fix
- Own tags with colours and line patterns, and tag presets to reuse in a course
- Alternative groups for cases in which either of two places is a right answer
- Random variants: `{first | second}` becomes one of its alternatives in each attempt

### Reporting

- Report of missed flaws and wrong highlights per quiz, with CSV downloads

## Screenshots

**Review of an attempt**

![Review of an attempt with the result of each highlight](docs/screenshots/review.png)

![Review of an attempt in the dark theme](docs/screenshots/review-dark.png)

**Marking flaws in the editing form**

![Marking flaws in the editing form](docs/screenshots/author.png)

**Preview of an import**

![Preview of an import with the status of each row](docs/screenshots/import.png)

**Report: missed flaws and wrong highlights**

![The flaws a class missed most often](docs/screenshots/report.png)

![Places a class highlighted by mistake, with a heat map of the text](docs/screenshots/report-wrong.png)

**Moodle app**

![Tagging a flaw on a phone](docs/screenshots/app.png)

## Compatibility

| | |
| --- | --- |
| Component | `qtype_annotate` |
| Install path | `question/type/annotate` |
| Moodle | 4.5 LTS to 5.3 LTS |
| PHP | 8.1 or later, as required by the Moodle release |
| Databases | PostgreSQL and MariaDB (tested) |
| Release | 1.0.1 (stable) |
| Dependencies | None |

## Quality

| What | How much, version 1.0.1 |
| --- | --- |
| Unit tests | 155 tests with 577 checks, on Moodle 4.5 (PostgreSQL) and 5.3 (PostgreSQL, MariaDB) |
| Browser tests | 16 scenarios with 295 steps in Chrome on Moodle 5.3, among them keyboard use and accessibility checks |
| Trial with realistic data | 300 students, 12 questions of all grading methods, two quizzes with about 300 attempts each: marks, reports, regrading, backup and two restores, copy, course reset and deletion of personal data. 26,000 answers of four question types regraded together, only marks of damaged answers changed |
| Update | Update from 1.0.0 with 298 attempts per quiz: marks and texts compared before and after, only damaged answers changed; 50,000 damaged answers repaired in 50 seconds |
| Outages | Slow, hanging and refusing server and an ended session while the editing form is open: no request sent twice, nothing typed is lost |
| Security | Pages, reports and web services called as teacher, tutor of one group, teacher without a group, student and visitor; broken, invented and very large answers sent to the site |

Not tested in this version: Safari, the Moodle app, screen readers, and more than 300 students at the same moment. The
figures do not replace a trial on your own site. The [test
plan](https://github.com/Fliega/moodle-qtype_annotate/blob/main/docs/TEST_PLAN.md) describes all cases, the test data
and the measured times.

## Installation

1. Download the ZIP file from the [releases page](https://github.com/Fliega/moodle-qtype_annotate/releases) and upload it
   under *Site administration > Plugins > Install plugins*. Alternatively, copy the plugin to `question/type/annotate`
   (`public/question/type/annotate` in Moodle 5.1 and later).
2. Open *Site administration > Notifications*, or run `php admin/cli/upgrade.php`, and complete the installation.

## Configuration

*Site administration > Plugins > Question types > Annotate*

| Setting | Default | Purpose |
| --- | --- | --- |
| Interaction | Highlight and tag | Interaction of new questions |
| Highlights snap to | Words and symbols | Snapping of new questions |
| Grading method | Proportional | Grading method of new questions |
| Text length | 20000 | Longest source text in characters |
| Highlights per response | 200 | Highest number of highlights in one answer |

The first three settings apply until an author has saved a question. After that, the form remembers the last choice of
the author.

## Grading methods

| Method | Mark |
| --- | --- |
| Proportional (recommended) | Credit per flaw by weight, overlap and tag |
| All or nothing | Full marks only if every flaw is found exactly (at least 90% overlap), with the right tag and, where asked for, the right correction, and nothing else is highlighted |
| Find at least K flaws | Full marks from K flaws on, a share below that |
| Overall accuracy (F1) | Compares all highlighted words with all marked words |
| Teacher grades, with a suggestion | Waits for manual grading and shows a suggested mark, calculated as for *Proportional* |

With *Proportional*, *Find at least K flaws* and the suggested mark, wrong highlights can cost a fixed deduction, a
rising one with the first free, or nothing. A minimum overlap prevents students from earning credit by highlighting
everything. All grading happens on the server.

## Import and export of flaws

The editing form reads and writes CSV and JSON files with one flaw per row, up to 500 rows and 512 KB. A preview shows
for each row whether it is ready, ambiguous, not found, already marked or not valid. Nothing changes until the import is
confirmed, and flaws that are already marked stay as they are. The columns and file rules are described in
[docs/import-export.md](docs/import-export.md).

## Report

The report is available in a course under *Reports > Annotate report*. The link appears once a quiz has finished answers
to Annotate questions, which can take up to five minutes. The report covers one quiz at a time, and one group if the
quiz uses groups.

- **Missed flaws** lists every flaw, most often missed first, with the share of answers that missed it, got it partly
  right or found it.
- **Wrong highlights** lists decoys that were highlighted and places without a flaw that were marked, with the tags
  chosen. A heat map of each text shades what was marked by mistake. Every shaded part also shows the number of answers,
  so the information does not depend on colour.
- Only the last finished attempt of each student counts. Teacher previews and blank answers do not.
- A flaw or place inside a random variant counts only for students who saw that variant.
- If a question was changed between attempts, each version is listed separately.
- *Download CSV* saves the current tab for the chosen quiz and group. Neither the page nor the download names any student.

## Moodle app

Students can answer and review in the official Moodle app, online and in offline quiz attempts. They tap the first and
the last word, choose a tag, write a correction, and undo or redo. The app stores the same answer as the browser, so an
attempt started in one can be finished in the other. Grading stays on the server. The site needs mobile services
enabled; no other setup is required.

## Capabilities

| Capability | Default roles | Purpose |
| --- | --- | --- |
| `qtype/annotate:managetagsets` | Editing teacher, manager | Save and delete tag presets |

The report and its download need `mod/quiz:viewreports` for the quiz. Teachers in separate groups without access to all
groups see their own groups only.

## Web services

All functions are used by the editing form through AJAX.

| Function | Purpose | Required capability |
| --- | --- | --- |
| `qtype_annotate_parse_markup` | Turns inline notation into text and marked flaws | A question editing capability |
| `qtype_annotate_check_import` | Matches an import file with the source text, without storing anything | A question editing capability |
| `qtype_annotate_export_flaws` | Writes marked flaws to a CSV or JSON file | A question editing capability |
| `qtype_annotate_save_tagset` | Saves a tag preset | `qtype/annotate:managetagsets` |
| `qtype_annotate_delete_tagset` | Deletes a tag preset | `qtype/annotate:managetagsets` |

A question editing capability is one of `moodle/question:add`, `moodle/question:editmine` and `moodle/question:editall`.

## Security and privacy

- The plugin makes no calls to external services.
- Answers are stored by the Moodle question engine. The plugin itself stores only the last choices of each author for new
  questions, as user preferences that the privacy tools of Moodle can export.
- In CSV downloads, cells that a spreadsheet could run as a formula start with an apostrophe.

## Backup and restore

Questions are included in course and question bank backups, and in Moodle XML import and export.

## Accessibility

All functions work with the keyboard, and changes are announced to screen readers. Tags differ by line pattern as well as
colour, and review states carry a symbol and a word. Light and dark themes are supported. Automated checks (axe, WCAG 2.2
AA with colour contrast) run on answering, review, the editing form and both report views. Release 1.0.0 was also checked
with VoiceOver and NVDA.

## Known limitations

- Editing questions, the report and keyboard shortcuts are available in the browser only, not in the app.
- Answering needs JavaScript.
- The report covers quizzes only, one at a time. The page lists up to 50 wrong places and 10 heat maps; the download
  contains every place.
- Syntax colours are a light reading aid, not a full parser. They never affect grading.
- Very long texts slow down the page, above all when highlights snap to characters. At 20,000 characters, a single
  highlight over the whole text takes about a quarter of a second to draw in a desktop browser. Other steps were measured
  at under 35 ms.

## Support and contributing

- Questions, bug reports and feature requests: [SUPPORT.md](SUPPORT.md)
- Security problems: [SECURITY.md](SECURITY.md)
- Development and pull requests: [CONTRIBUTING.md](CONTRIBUTING.md)
- Version history: [CHANGELOG.md](CHANGELOG.md)

## License

Copyright 2026 [Fliega](https://github.com/Fliega). Licensed under the [GNU General Public License v3 or later](LICENSE).
Provided without warranty; use at your own risk.
