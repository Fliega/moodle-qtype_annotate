# Changelog

## 1.0.3 (2027-01-01)

- Every template and stylesheet names its copyright holder and licence, as Moodle asks for. Nothing changes in use.

## 1.0.2 (2027-01-01)

- A highlight is no longer lost when the mouse button is let go beside or below the text.
- A correction that is still being typed is kept by *Undo* and *Redo*.
- "Overall accuracy" forgives punctuation at the end of a highlight, as the other ways of marking do. Marks of finished attempts change only when a teacher regrades them.
- Two flaws at exactly the same place are refused on saving unless they are alternatives: nobody could find both.
- Questions whose text holds control characters, for example the colour codes of a log, can be imported again after an export.
- Editing form: double clicks save and delete once, Enter in the name of a preset saves the preset, marks stay in place while words are deleted or pasted, and text typed while the markup is read is kept.
- The response history shows an emptied answer as such.
- The Moodle app loads the changed styles of the question again.

## 1.0.1

- In a quiz with several tries, "Clear incorrect responses" removed all highlights for the next try, also the right
  ones. Now only wrong highlights are cleared. The update repairs answers that were stored damaged; attempts that were
  already graded get their marks back when they are regraded.
- The editing form stays open when the session has ended. Until now *Parse markup*, the import and the tag presets sent
  the author to the login page, and everything typed was lost. Requests to a server that does not answer end after a
  minute.
- Attempts are no longer regraded with a version whose tags changed places, because highlights would have taken on the
  tag that is now in that place. Renaming a tag is still possible.
- On Moodle 4.5, table captions for screen readers were visible in the reports and in the import preview, and the menus
  of the editing form had no style of their own. They look the same as on Moodle 5.3 now.
- A preset or a tag called "a<b" could not be saved as a preset; the error "Invalid parameter value detected" appeared.
  In the question, such a tag was cut at the "<". Both keep their full name now. Names that were cut before have to be
  typed again.
- Every change to flaws or tags in the editing form wrote an error to the browser console.

## 1.0.0

First stable release, checked on real iOS and Android phones, with VoiceOver and NVDA, and in the Moodle app,
including offline attempts that sync and are then finished in the browser.

- The keyboard help toggle under a question is now at least 24 pixels tall, so it is easier to tap.

## 1.0.0-rc1

Release candidate for 1.0.0. The stable release follows once it has been checked on real phones and with screen readers.

- Long texts are much quicker to work with. On a 20,000 character text that snaps to characters, adding, tagging,
  undoing and filtering now take under 35 ms each, even with 200 highlights, instead of up to a third of a second.
- The review page and the heat maps of the report are about eight times smaller for long texts.
- Grey buttons inside a question now meet the 4.5:1 contrast minimum on Moodle's tinted question background.
- Upgrading from 0.1.0 and later keeps every answer and mark.

## 0.5.0

- Students can answer and review in the Moodle app, also in offline attempts. Tap the first and the last word, choose
  a tag, propose a correction, undo and redo, as in the browser. The answer format does not change.

## 0.4.0

- The course report is now called **Annotate report** and has a second tab, **Wrong highlights**: the decoys students
  fell for and the places without a flaw they marked, with the tags they chose and a heat map of each text.
- Both tabs can be downloaded as CSV for the chosen quiz and group.

## 0.3.0

- Import flaws from a CSV or JSON file in the editing form. A preview shows where each one belongs before anything changes.
- Export the flaws of a question as CSV or JSON.

## 0.2.0

- New course report, **Missed flaws**: the flaws of a quiz, most often missed first, for everybody or one group.

## 0.1.0

First beta release.

- Highlight flaws in a text or code by mouse, touch or keyboard, with optional tags and corrections.
- Five interactions and three snapping modes: words, lines and characters.
- Five grading methods with partial credit, deductions for wrong highlights, decoys and alternative groups.
- Visual flaw marking in the editing form, inline quick-tag markup, quick setups and tag presets.
- Random variants of the source text.
- Review in the text or side by side with the model answer.
- Backup, restore, Moodle XML import and export, and privacy support.
