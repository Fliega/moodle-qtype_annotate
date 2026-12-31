# Listing for the Moodle Marketplace

## Name

Annotate: error highlighting question type for text and code

## Short summary

Quiz question type for Moodle 4.5 to 5.3: students highlight errors in a text or in source code, name the kind of error and suggest a correction. For proofreading, code review and contract analysis, with automatic partial marks.

## Description

`Question type [question/type/annotate]`

Students get a text or a piece of code in the quiz and mark what is wrong. Annotate is a Moodle question type for proofreading, code review and contracts. It needs no other plugin.

**Highlights**

- **Mark and name**: highlight a passage and say what kind of error it is
- **Suggest a correction**: if you ask for it
- **Partial marks**: for each error found, with a small deduction for wrong marks
- **Five ways to mark**: from "find them all" to "suggest a mark, I decide"
- **Quick to write**: paste a text and select the errors, or import a list
- **Decoys**: places that look suspicious and are fine
- **Class report**: which errors most people missed, without names
- **Phone and keyboard**: works by tapping, with the keyboard alone, and in the Moodle app

*Limits: Needs JavaScript. Texts are limited to 20,000 characters unless you change it. The current version is not yet tried in Safari.*

## Pictures

The first picture is the header drawing of the README as a still PNG. The others are screenshots of a running Moodle, in this order:

1. Annotate. A Python function that should calculate an average. The student found the wrong range, missed that the sum starts at 1, and marked a correct place. Mark 0.38 out of 1.00.
2. A quiz question: find the flaws in three lines of code. The learner has marked a place and chooses between Security and Logic.
3. The same question after submitting: right and wrong marks are shown in the text, with an explanation for each.
4. The report for teachers: which flaws were missed most. 10 of 14 learners did not notice the DELETE without a condition.
5. The editing form: the teacher marks two words in a contract clause as Ambiguity and Risk and sets weight and feedback.

## Tags

question type, error correction, proofreading, code review, text highlighting, text annotation, language learning, quiz

## Links

- Source code: https://github.com/Fliega/moodle-qtype_annotate
- Documentation: https://github.com/Fliega/moodle-qtype_annotate#readme
- Issue tracker: https://github.com/Fliega/moodle-qtype_annotate/issues
