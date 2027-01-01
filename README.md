<picture><source media="(prefers-color-scheme: dark)" srcset="docs/images/hero-dark.svg"><img src="docs/images/hero-light.svg" width="100%" alt="Annotate. A Python function that should calculate an average. The student found the wrong range, missed that the sum starts at 1, and marked a correct place. Mark 0.38 out of 1.00."></picture>

<p align="center">
<a href="https://github.com/Fliega/moodle-qtype_annotate/releases"><img src="docs/images/button-download.svg" width="124" alt="Download"></a>
<a href="docs/reference.md#grading-methods"><img src="docs/images/button-marking.svg" width="164" alt="Grading methods"></a>
<a href="docs/import-export.md"><img src="docs/images/button-import.svg" width="138" alt="Import flaws"></a>
</p>

A multiple choice question would have shown where to look. With Annotate, students of Moodle 4.5 to 5.3 search for themselves: they
highlight each flaw in the text, name its kind, and can propose a correction.

**Where the 0.38 comes from:** two bugs count one point each. One was found: 1 point. The wrong highlight costs 0.25. That leaves
0.75 of 2. The deduction is yours to set, also to nothing.

### Write it inline, or mark it with the mouse

```text
The tenant [[may::Risk::1::Must or may? Say which.]] pay the rent
[[soon::Ambiguity::2::Name a date.]].
```

Text, kind of flaw, weight, feedback. A weight of 0 makes a decoy. A list of flaws can also come from a CSV or JSON file.

### Then see what the class overlooked

<img src="docs/screenshots/report.png" width="600" alt="Report of a quiz: DELETE FROM logs was missed in 71 percent of the answers, the words was written in none">

A second tab shades the places that were marked by mistake. Neither names a student.

<details>
<summary><b>Code is one use</b>; others are grammar, contracts, arguments</summary>

<br>

Highlights snap to words, whole lines or characters. Besides free highlighting, students can switch given parts on and off, use a
brush, or find, tag and fix. If either of two places is right, group them as alternatives. `{first | second}` gives each attempt one
of two texts.

</details>

<details>
<summary><b>Against highlighting everything</b>: a minimum overlap, and five ways to grade</summary>

<br>

Proportional, as above, is the default. All or nothing, at least K flaws, an F1 value over all words, and grading by the teacher with a
suggested mark are the others.

</details>

<details>
<summary><b>Keyboard, screen reader, phone, app</b>: checked with version 1.0.0, not again since</summary>

<br>

All of it works with the keyboard. Tags differ by line pattern as well as colour. Version 1.0.0 was checked with VoiceOver, NVDA, real
phones and in the Moodle app, where students can answer offline too. This was not repeated for later versions.

</details>

<details>
<summary><b>Limits</b>: no answers without JavaScript, texts up to 20,000 characters by default</summary>

<br>

Very long texts slow down the page: at 20,000 characters, one highlight over the whole text takes about a quarter of a second to
draw. The report covers one quiz at a time, and questions are edited in the browser only.

</details>

**Install:** upload the [ZIP](https://github.com/Fliega/moodle-qtype_annotate/releases), or copy it to `question/type/annotate` (from Moodle 5.1 `public/question/type/annotate`).

## Quality

<details>
<summary>178 unit tests, and two quizzes with 300 students. Later versions than 1.0.0 were not tried in Safari, the app or with screen readers.</summary>

<br>

| What | How much (version 1.0.2; the rows marked * were measured with 1.0.1) |
|---|---|
| Unit tests | 178 tests with 655 checks, Moodle 4.5 and 5.3, each on PostgreSQL and MariaDB |
| Browser tests | 18 scenarios with 330 steps in Chrome on Moodle 4.5 and 5.3, with accessibility checks |
| JavaScript | 39 tests of the scripts of the page with Node, among them slow, silent and refusing servers |
| Trial * | 300 students, 12 questions of all grading methods, two quizzes with about 300 attempts each, with regrading, backup and restore |
| Update from 1.0.0 * | 298 attempts per quiz compared before and after, only damaged answers changed; 50,000 damaged answers repaired in 50 seconds |
| Outages * | server slow, silent or refusing, and session ended, while a question was edited |
| Security * | called as teacher, tutor of one group, teacher without a group, student and visitor; broken, invented and very large answers |

Also not tested: more than 300 students at the same moment. The [test
plan](https://github.com/Fliega/moodle-qtype_annotate/blob/main/docs/TEST_PLAN.md) has all cases and measured times.

</details>

---

[Reference](docs/reference.md) | [Changes](CHANGELOG.md) | [Help](SUPPORT.md) | [Security](SECURITY.md) | [Contribute](CONTRIBUTING.md) | GPL v3 or later, by [Fliega](http://fliega.com), no warranty
