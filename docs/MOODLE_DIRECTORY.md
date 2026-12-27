# Listing for the Moodle plugins directory

## Name

Annotate: error highlighting question type for text and code

## Short summary

Question type for Moodle 4.5 to 5.3: students highlight errors in a text or in source code, tag them and suggest corrections. For proofreading, code review, contract and source analysis, with automatic marking and partial credit.

## Description

A multiple choice question about a faulty paragraph or program has already done half of the work: it points to the place. Proofreading, reviewing code and checking a contract begin one step earlier, with reading a whole text and noticing that something is wrong.

In an Annotate question, students get that whole text. They select the words or lines they object to, and the marks depend on what they found and what they overlooked.

### Where it fits

- Languages: grammar, spelling and style mistakes in a paragraph
- Programming: bugs or insecure lines in a listing
- Law and business: risky clauses in a contract
- History, media and philosophy: weak arguments or unsupported claims in an article

### Five ways to set the task

Students can highlight and tag, highlight only, switch marked parts on and off, paint with a brush, or find an error, tag it and correct it. Highlights snap to words, lines or characters. Tags have your own names, colours and line patterns.

### Writing a question

1. Paste the text into the question form.
2. Select each flaw, give it a tag and a weight, and add feedback if you like. You can also type flaws in a short inline notation or import them from a CSV or JSON file.
3. Add decoys, which are correct places that look suspicious.
4. Choose a grading method and preview the question.

If either of two places is a right answer, put them in an alternative group. Random variants change words of the text from attempt to attempt.

### How answers are marked

Four grading methods work without a teacher:

- Proportional: credit for each flaw by weight, overlap and tag
- All or nothing
- Find at least K flaws: full marks once a set number has been found
- Overall accuracy: compares all highlighted words with all marked words

The fifth method calculates a suggested mark and leaves the decision to the teacher. In three of the methods you decide whether wrong highlights cost marks. A minimum overlap stops students from earning credit by selecting the entire text.

### What the class missed

Under Reports > Annotate report, teachers see for one quiz which flaws were missed most often and which correct places were highlighted by mistake, with a heat map of the text. Both lists can be downloaded as CSV files, and neither contains student names. The link appears once a quiz has finished answers, which can take up to five minutes.

### On phones

Students can answer and review these questions in the Moodle app, including quizzes taken offline. Mobile services must be enabled on the site. Editing questions and reading the report need a browser.

### Permissions

Writing questions follows the normal question bank permissions. One additional capability, `qtype/annotate:managetagsets`, allows saving and deleting tag presets for a course; editing teachers and managers have it by default. The report is open to everyone who may view quiz reports, and teachers in separate groups see only their own groups.

### Data protection

Answers are stored by Moodle as part of the quiz attempt and are covered by its own export and deletion functions. The plugin itself remembers only the last settings a question author used, and exports them through the Privacy API. Nothing is sent to other servers.

### Installation and limits

- Install the plugin under Site administration > Plugins > Install plugins. Default grading method, maximum text length and maximum number of highlights can be set under Plugins > Question types > Annotate.
- It needs no other plugin and was tested with PostgreSQL and MariaDB.
- Students need JavaScript to answer.
- A text can have 20,000 characters unless the administrator changes the limit. Very long texts make the page slower.
- The report covers quizzes only, one at a time.

## Tags

question type, error correction, proofreading, code review, text highlighting, text annotation, language learning, quiz

## Links

- Source code: https://github.com/Fliega/moodle-qtype_annotate
- Documentation: https://github.com/Fliega/moodle-qtype_annotate#readme
- Issue tracker: https://github.com/Fliega/moodle-qtype_annotate/issues
