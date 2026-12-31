# Listing for the Moodle Marketplace

## Name

Annotate: error highlighting question type for text and code

## Short summary

Quiz question type for Moodle 4.5 to 5.3: students highlight errors in a text or in source code, name the kind of error and suggest a correction. For proofreading, code review and contract analysis, with automatic partial marks.

## Description

Read this sentence as a lawyer would: "The tenant may pay the rent soon."

Two words should bother you. In a multiple choice question, somebody would already have underlined them. In an Annotate question, nobody has. Students get the whole text in the quiz, highlight what is wrong and say what kind of problem it is. Moodle marks it.

Teachers use it for grammar and style, for bugs in a program, for weak arguments in an article, and for contracts like this one.

**Counting the marks**

You gave "may" one point, because it should be "must", and "soon" two points, because no date is named. That is three in all.

A student finds "soon" and tags it correctly: 2 points. They overlook "may". They also highlight "tenant", where nothing is wrong, and that costs 0.25. The result is 1.75 of 3, or 58 percent.

The deduction is there so that nobody wins by painting the whole text yellow. You can raise it, make the first mistake free, or switch it off. There is also a minimum overlap, so a highlight over three paragraphs does not count as having found one word.

This is the usual way of grading. You can also demand every flaw, be content with a certain number of finds, compare all highlighted words with yours, or let Moodle suggest a mark and decide yourself.

**Putting the flaws in**

Paste the text into the question form and select each flaw with the mouse. Or type them straight into the text:

[[soon::Ambiguity::2::Name a date.]]

That is the word, the kind of flaw, its points and the feedback. With zero points it becomes a decoy: a place that looks suspicious and is fine. If you have a long list, import it from a CSV or JSON file.

Sometimes two places are equally right. Group them as alternatives, and one is enough.

**What did the class overlook?**

After the quiz, open Reports > Annotate report in the course. It lists the flaws that most people missed, and it shades the places in the text that were marked by mistake. There are no names in it. This is often the best start for the next lesson.

**On a phone and without a mouse**

You can tap the first and the last word, or do everything with the keyboard. The question also works in the Moodle app, even offline. I checked the app, real phones and two screen readers with version 1.0.0, and have not repeated this for 1.0.1. Safari was not tried with 1.0.1 either.

**Long texts and other limits**

Students need JavaScript. A text can have 20,000 characters by default, and very long ones make the page slower. The report looks at one quiz at a time. Questions are written in the browser, not in the app.

**Installing**

Annotate works alone; there is no second plugin to look for. The defaults for new questions and the longest text are under Site administration > Plugins > Question types > Annotate. Editing teachers and managers may save sets of tags for others. If you do not want that, take away the permission qtype/annotate:managetagsets.

**Data**

The highlights of a student are their quiz answer, and Moodle treats them like any other answer when somebody asks for a copy or for deletion. For authors, the plugin remembers the settings of the last question. It does not talk to any other server.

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
