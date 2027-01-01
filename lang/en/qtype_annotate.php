<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

/**
 * English strings.
 *
 * @package    qtype_annotate
 * @copyright  2026 Fliega {@link http://fliega.com}
 * @author     Fliega
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['actions'] = 'Editing actions';
$string['addtag'] = 'Add tag';
$string['alternatives'] = 'Alternative group';
$string['anchored'] = 'Start set. Tap the last word of the range.';
$string['annotate:managetagsets'] = 'Save and delete tag presets';
$string['answeringheader'] = 'How students answer';
$string['anytag'] = 'Any tag';
$string['authorhelp'] = 'Drag across the text to mark a flaw, or tap its first and last word. With the keyboard, use the arrow keys, hold Shift to extend the range and press Enter to mark it.';
$string['authornoscript'] = 'Without JavaScript, mark flaws in the source text like this: [[text::Tag::Weight::Feedback]].';
$string['authortextlabel'] = 'Source text, select ranges to mark them';
$string['builtinpresets'] = 'Built-in presets';
$string['cachedef_reportquizzes'] = 'Quizzes with answers to Annotate questions';
$string['chooseatag'] = 'What is wrong here?';
$string['deletepreset'] = 'Delete preset';
$string['done'] = 'Done';
$string['endearlier'] = 'End one step earlier';
$string['endlater'] = 'End one step later';
$string['error_importempty'] = 'The file contains no flaws.';
$string['error_importencoding'] = 'The file is not saved as UTF-8 text. In a spreadsheet, choose "CSV UTF-8" when saving.';
$string['error_importheader'] = 'The first row must name the columns, and one of them must be "text". Known columns: {$a}.';
$string['error_importjson'] = 'This is not a valid JSON list of flaws.';
$string['error_importrows'] = 'The file has too many rows. The limit is {$a}.';
$string['error_importsize'] = 'The file is too large. The limit is {$a}.';
$string['error_noreply'] = 'The server did not answer. Everything you typed is still here. Try again in a moment.';
$string['error_nosource'] = 'Enter the text or code that students will work on.';
$string['error_notargets'] = 'Mark at least one flaw. Drag across the text below the source, or use quick-tag markup.';
$string['error_overlap'] = 'Marked ranges must not overlap when students toggle pre-defined parts.';
$string['error_regex'] = 'This is not a valid regular expression: {$a}';
$string['error_regrade'] = 'The source text, granularity, number of tags or order of tags has changed, so existing highlights would no longer fit.';
$string['error_sameplace'] = 'Two flaws cover the same place, so nobody could find both. Remove one of them, or enter the same number for both under "Alternative group".';
$string['error_sourcelong'] = 'The text is too long. The limit is {$a} characters.';
$string['error_tagset'] = 'A preset needs a name and at least one tag.';
$string['error_targetk'] = 'Only {$a} flaws are marked. Enter that number or a smaller one.';
$string['error_variants'] = 'There are too many combinations. The limit is {$a}.';
$string['error_varianttargets'] = 'Some combinations of alternatives contain no flaw. Mark a flaw outside the placeholders, or one in every alternative.';
$string['event_reportviewed'] = 'Annotate report viewed';
$string['event_tagsetcreated'] = 'Tag preset created';
$string['event_tagsetdeleted'] = 'Tag preset deleted';
$string['event_tagsetupdated'] = 'Tag preset updated';
$string['expectedfix'] = 'Expected correction';
$string['exportcsv'] = 'Export as CSV';
$string['exportjson'] = 'Export as JSON';
$string['feedback'] = 'Feedback';
$string['fixmultiplier'] = 'Credit with a wrong correction';
$string['fixmultiplier_help'] = 'Share of the credit a student keeps for the right place when the correction does not match the expected one. Flaws without an expected correction are not affected.';
$string['fixregex'] = 'Regular expression';
$string['fppenalty'] = 'Deduction per wrong highlight';
$string['fppenalty_help'] = 'In weight points. If all flaws together weigh 4 and the deduction is 0.5, one wrong highlight costs 12.5% of the mark. Highlighting a decoy counts as wrong too.';
$string['fppenaltymode'] = 'Wrong highlights';
$string['fppenaltymode_help'] = '* **Same deduction each time:** every wrong highlight costs the same.
* **First one free, then rising:** the first costs nothing, the second one deduction, the third two more, and so on.
* **No deduction:** students can highlight freely.';
$string['fppenaltymode_linear'] = 'Same deduction each time';
$string['fppenaltymode_none'] = 'No deduction';
$string['fppenaltymode_progressive'] = 'First one free, then rising';
$string['grading_allornothing'] = 'All or nothing';
$string['grading_f1'] = 'Overall accuracy (F1)';
$string['grading_hybrid'] = 'Teacher grades, with a suggestion';
$string['grading_iou'] = 'Proportional (recommended)';
$string['grading_kofn'] = 'Find at least K flaws';
$string['gradingheader'] = 'Grading';
$string['gradingmethod'] = 'Grading method';
$string['gradingmethod_help'] = '* **Proportional:** each flaw earns credit by its weight, by how well the highlight fits and by the tag.
* **All or nothing:** full marks only if every flaw is found exactly and nothing else is highlighted.
* **Find at least K flaws:** full marks once K flaws are found, a share below that.
* **Overall accuracy (F1):** compares all highlighted words with all marked words. Best for texts with many tags.
* **Teacher grades, with a suggestion:** the question waits for manual grading and shows a suggested mark for places and tags. Set the default mark to 0 for an ungraded reflection.';
$string['granularity_char'] = 'Characters';
$string['granularity_line'] = 'Whole lines';
$string['granularity_token'] = 'Words and symbols';
$string['granularitymode'] = 'Highlights snap to';
$string['granularitymode_help'] = '* **Words and symbols:** no half-highlighted words. Right for most questions.
* **Whole lines:** for logs and logic errors.
* **Characters:** the strictest option, for spelling and regular expressions.';
$string['help_brush'] = 'Pick a tag, then drag across every part of the text it applies to.';
$string['help_findfix'] = 'Drag across a part of the text, choose a tag and write your correction.';
$string['help_freeform'] = 'Drag across a part of the text, then choose a tag. On a touch screen, tap the first and the last word.';
$string['help_notags'] = 'Drag across every part of the text that answers the question. On a touch screen, tap the first and the last word.';
$string['help_presegmented'] = 'Select the marked parts to switch them on. Select again to change the tag or switch them off.';
$string['highlightadded'] = 'Highlighted';
$string['highlightcount'] = 'Highlights: {$a}';
$string['highlightoptions'] = 'Highlight options';
$string['highlightremoved'] = 'Highlight removed';
$string['hintshowspans'] = 'Show which highlights are right';
$string['ignorepunctuation'] = 'Ignore punctuation at the end';
$string['ignorepunctuation_help'] = 'Full stops, commas, closing brackets and quotation marks at the end of a highlight neither help nor hurt, unless the punctuation itself was marked as the flaw.';
$string['import_add'] = 'Add to the question: {$a}';
$string['import_added'] = 'Added from the file: {$a}';
$string['import_ambiguous'] = 'Ambiguous';
$string['import_ambiguous_help'] = 'Found {$a} times. Give the line or the occurrence.';
$string['import_ambiguousline_help'] = 'Found {$a} times on this line. Give the occurrence.';
$string['import_badvalue'] = 'The value "{$a->value}" is not valid for "{$a->field}".';
$string['import_cancel'] = 'Cancel';
$string['import_caption'] = 'Flaws in the file';
$string['import_exists'] = 'Already marked';
$string['import_exists_help'] = 'The marked flaw stays as it is.';
$string['import_file'] = 'Import flaws from a CSV or JSON file';
$string['import_file_hint'] = 'You see a preview first. The easiest way to get the columns right is to export the flaws of a question.';
$string['import_invalid'] = 'Not valid';
$string['import_joinsgroup'] = 'Joins alternative group {$a}, which this question already uses.';
$string['import_matched'] = 'Ready';
$string['import_newtag'] = 'New tag: {$a}';
$string['import_notext'] = 'The text is missing.';
$string['import_notfound'] = 'Not found';
$string['import_notfound_help'] = 'The text does not occur at this place. Check the spelling, the line and the occurrence.';
$string['import_overlap'] = 'Overlaps another marked range. This is not possible when students toggle pre-defined parts.';
$string['import_result'] = 'Result';
$string['import_row'] = 'Row';
$string['import_summary'] = 'Ready to add: {$a->ready} of {$a->total}. Nothing changes until you confirm.';
$string['import_text'] = 'Text';
$string['import_toomanytags'] = 'The tag "{$a->tag}" cannot be added. A question has at most {$a->max} tags.';
$string['interaction_brush'] = 'Brush: pick a tag, then paint';
$string['interaction_findfix'] = 'Find, tag and fix';
$string['interaction_freeform'] = 'Highlight and tag';
$string['interaction_notags'] = 'Highlight only';
$string['interaction_presegmented'] = 'Toggle pre-defined parts';
$string['interactionmode'] = 'Interaction';
$string['interactionmode_help'] = '* **Highlight and tag:** students select any range and then choose a tag.
* **Highlight only:** no tags, for quick reading tasks.
* **Toggle pre-defined parts:** students switch lines, or the ranges you marked, on and off. Add decoys so that not every part is a flaw.
* **Brush:** students pick a tag first and then paint several ranges.
* **Find, tag and fix:** students also write a correction for each highlight.';
$string['keyboardhelp'] = 'Keyboard help';
$string['keyboardhelp_text'] = 'Arrow keys move through the text, Shift with an arrow key selects a range and Enter highlights it. The keys 1 to 9 choose a tag. On a highlight, [ and ] make it longer at the start or end, { and } make it shorter, and Delete removes it. Ctrl+Z undoes the last step. All highlights are also listed below the text.';
$string['limitreached'] = 'You have reached the highest number of highlights.';
$string['markflaws'] = 'Mark flaws';
$string['miniou'] = 'Overlap needed for credit';
$string['miniou_help'] = 'A highlight counts only if it overlaps the flaw at least this much: shared words divided by all words covered by either. This stops students from highlighting the whole text.';
$string['modelanswer'] = 'Model answer';
$string['needsjavascript'] = 'This question needs JavaScript. Please switch it on in your browser.';
$string['newtag'] = 'Tag';
$string['next_marks'] = 'Next: drag across a flaw in the text below to mark it.';
$string['next_markup'] = 'The source text contains quick-tag markup. Choose "Parse markup" to turn it into marked flaws.';
$string['next_ready'] = 'Ready. Flaws: {$a->flaws}, decoys: {$a->decoys}. Preview the question to see it as a student.';
$string['next_source'] = 'Next: paste your text or code into the source text field above.';
$string['nospans'] = 'Nothing marked yet.';
$string['notag'] = 'No tag';
$string['note_expectedfix'] = 'Expected correction: {$a}';
$string['note_expectedtag'] = 'Expected tag: {$a}';
$string['note_overlap'] = 'Overlap with the flaw: {$a}';
$string['note_wrongfix'] = 'The correction does not match.';
$string['note_wrongtag'] = 'The tag is not right.';
$string['parsemarkup'] = 'Parse markup';
$string['parsemarkup_hint'] = 'Turns [[text::Tag::Weight::Feedback]] in the source text into marked flaws. A weight of 0 makes a decoy.';
$string['pattern'] = 'Underline pattern';
$string['pattern_dashed'] = 'Dashed';
$string['pattern_dotted'] = 'Dotted';
$string['pattern_double'] = 'Double';
$string['pattern_solid'] = 'Solid';
$string['pattern_wavy'] = 'Ridged';
$string['pleasehighlight'] = 'Please highlight at least one part of the text.';
$string['pleasetag'] = 'Please choose a tag for every highlight.';
$string['pluginname'] = 'Annotate';
$string['pluginname_help'] = 'Students highlight parts of a text or code, for example bugs, grammar mistakes or risky clauses, and can tag and correct them.';
$string['pluginname_link'] = 'question/type/annotate';
$string['pluginnameadding'] = 'Adding an Annotate question';
$string['pluginnameediting'] = 'Editing an Annotate question';
$string['pluginnamesummary'] = 'Students find flaws in code or text by highlighting them, with optional tags and corrections. Graded automatically with partial credit.';
$string['preset'] = 'Tag preset';
$string['preset_code'] = 'Code review';
$string['preset_language'] = 'Language and grammar';
$string['preset_legal'] = 'Contract review';
$string['preset_media'] = 'Media literacy';
$string['presetname'] = 'Preset name';
$string['privacy:preference:defaultmark'] = 'The default mark for new Annotate questions.';
$string['privacy:preference:gradingmethod'] = 'The grading method for new Annotate questions.';
$string['privacy:preference:granularitymode'] = 'What highlights snap to in new Annotate questions.';
$string['privacy:preference:interactionmode'] = 'The interaction for new Annotate questions.';
$string['privacy:preference:penalty'] = 'The penalty for each incorrect try in new Annotate questions.';
$string['privacy:preference:syntaxlang'] = 'The language for syntax colours in new Annotate questions.';
$string['proposefix'] = 'Your correction';
$string['recipe_code'] = 'Code bug hunt';
$string['recipe_contract'] = 'Contract redline';
$string['recipe_grammar'] = 'Grammar tagging';
$string['recipe_reading'] = 'Reading task';
$string['recipes'] = 'Quick setup';
$string['redo'] = 'Redo';
$string['redone'] = 'Step repeated';
$string['removehighlight'] = 'Remove';
$string['removespan'] = 'Remove';
$string['removetag'] = 'Remove tag';
$string['report'] = 'Annotate report';
$string['report_basis'] = 'Answers analysed: {$a->answers}. Blank answers, not counted: {$a->blank}. Only the last finished attempt of each student counts.';
$string['report_caption'] = 'Flaws, most often missed first';
$string['report_column_answers'] = 'Answers';
$string['report_column_chosen'] = 'Tags chosen';
$string['report_column_kind'] = 'Kind';
$string['report_column_line'] = 'Line';
$string['report_column_marked'] = 'Marked by';
$string['report_column_tags'] = 'Tags';
$string['report_column_text'] = 'Highlighted text';
$string['report_column_variant'] = 'Variant';
$string['report_count'] = '({$a->count} of {$a->total})';
$string['report_decoys'] = 'Decoys that were highlighted';
$string['report_decoys_caption'] = 'Decoys, most often highlighted first';
$string['report_download'] = 'Download CSV';
$string['report_empty'] = 'There are no finished answers to Annotate questions yet.';
$string['report_heatmaps'] = 'Where students highlighted by mistake';
$string['report_heatmaps_help'] = 'Darker shading means more answers marked that text by mistake. The number after each shaded part is the number of answers.';
$string['report_kind_decoy'] = 'Decoy';
$string['report_kind_near'] = 'Next to a flaw, too little overlap';
$string['report_kind_wrong'] = 'No flaw here';
$string['report_line'] = 'Line {$a}';
$string['report_mapanswers'] = '{$a} answers';
$string['report_missed'] = 'Missed flaws';
$string['report_moreplaces'] = '{$a} more places are listed in the download.';
$string['report_nowrong'] = 'Nobody highlighted a decoy or a place without a flaw.';
$string['report_or'] = 'or';
$string['report_places'] = 'Other places highlighted by mistake';
$string['report_places_caption'] = 'Places without a flaw, most often highlighted first';
$string['report_variant'] = 'Variant {$a}';
$string['report_version'] = 'Version {$a}';
$string['report_wrong'] = 'Wrong highlights';
$string['reset'] = 'Reset highlights';
$string['resetdone'] = 'All highlights removed. Undo brings them back.';
$string['response_missed'] = 'Missed';
$string['response_partial'] = 'Partly right';
$string['response_right'] = 'Found';
$string['resultsummary'] = 'Flaws found: {$a->found} of {$a->total}. Wrong highlights: {$a->wrong}.';
$string['save'] = 'Save';
$string['savedpresets'] = 'Saved presets';
$string['savepreset'] = 'Save as preset';
$string['settings_defaults'] = 'Defaults for new questions';
$string['settings_defaults_desc'] = 'Used until an author saves a first question. After that, the form remembers the last choice.';
$string['settings_limits'] = 'Limits';
$string['settings_maxhighlights'] = 'Highlights per response';
$string['settings_maxhighlights_desc'] = 'Highest number of highlights a student can make in one question.';
$string['settings_maxsource'] = 'Text length';
$string['settings_maxsource_desc'] = 'Longest source text in characters. Very long texts slow down the page, above all when highlights snap to characters.';
$string['showtargetcount'] = 'Tell students how many flaws there are';
$string['showtargetcount_help'] = 'Shows the number of flaws above the text. It makes the task easier and reduces guessing.';
$string['sourcecontent'] = 'Source text';
$string['sourcecontent_help'] = 'The text or code that students will work on. Mark flaws by dragging across the text below, or write them inline:

**[[text::Tag::Weight::Feedback]]**

Weight and feedback are optional. A weight of 0 marks a decoy: something that looks wrong but is fine.';
$string['sourceheader'] = 'Text and flaws';
$string['spanadded'] = 'Flaw marked';
$string['spanremoved'] = 'Mark removed';
$string['spantype'] = 'Type';
$string['startearlier'] = 'Start one step earlier';
$string['startlater'] = 'Start one step later';
$string['state_blank'] = 'Empty highlight';
$string['state_decoy'] = 'Decoy: no issue here';
$string['state_missed'] = 'Missed';
$string['state_near'] = 'Close, but too little overlap';
$string['state_partial'] = 'Partly right';
$string['state_right'] = 'Right';
$string['state_spare'] = 'Also acceptable, already counted';
$string['state_wrong'] = 'No issue here';
$string['suggestedmark'] = 'Suggested mark for places and tags: {$a->mark} out of {$a->max}';
$string['syntaxlang'] = 'Syntax colours';
$string['syntaxlang_bash'] = 'Shell';
$string['syntaxlang_clike'] = 'C, C++, C#, Go, Java, JavaScript, Rust';
$string['syntaxlang_css'] = 'CSS';
$string['syntaxlang_help'] = 'Makes code easier to read. It has no effect on grading.';
$string['syntaxlang_markup'] = 'HTML or XML';
$string['syntaxlang_php'] = 'PHP';
$string['syntaxlang_plain'] = 'None (plain text)';
$string['syntaxlang_python'] = 'Python';
$string['syntaxlang_sql'] = 'SQL';
$string['tag'] = 'Tag';
$string['tag_ambiguity'] = 'Ambiguity';
$string['tag_grammar'] = 'Grammar';
$string['tag_inconsistency'] = 'Inconsistency';
$string['tag_loadedwords'] = 'Loaded words';
$string['tag_logic'] = 'Logic';
$string['tag_missingterm'] = 'Missing term';
$string['tag_omission'] = 'Omission';
$string['tag_opinion'] = 'Opinion as fact';
$string['tag_punctuation'] = 'Punctuation';
$string['tag_risk'] = 'Risk';
$string['tag_security'] = 'Security';
$string['tag_spelling'] = 'Spelling';
$string['tag_style'] = 'Style';
$string['tag_syntax'] = 'Syntax';
$string['tag_unsupported'] = 'Unsupported claim';
$string['tag_wordchoice'] = 'Word choice';
$string['tagcolor'] = 'Tag colour';
$string['taglabel'] = 'Tag name';
$string['tagmultiplier'] = 'Credit with a wrong tag';
$string['tagmultiplier_help'] = 'Share of the credit a student gets for the right place with the wrong tag.';
$string['tags'] = 'Tags';
$string['targetk'] = 'Flaws to find (K)';
$string['targetk_help'] = 'Finding this many flaws earns full marks. Fewer earn a share.';
$string['targetstofind'] = 'Flaws to find: {$a}';
$string['textlabel'] = 'Text to annotate';
$string['tolerancetokens'] = 'Boundary tolerance';
$string['tolerancetokens_help'] = 'How many words or characters the start and end of a highlight may be off without losing credit. It has no effect when highlights snap to whole lines.';
$string['transfer'] = 'Import and export';
$string['type_distractor'] = 'Decoy';
$string['type_target'] = 'Flaw';
$string['undo'] = 'Undo';
$string['undone'] = 'Step undone';
$string['unitselected'] = '{$a->text}, {$a->start} to {$a->end} of {$a->total}.';
$string['usepreset'] = 'Use preset';
$string['usevariants'] = 'Random variants';
$string['usevariants_help'] = 'Each {first | second} in the source text becomes one of its alternatives, chosen at random per attempt. A flaw marked inside an alternative exists only when that alternative is shown. A double bar (||) is left alone. Leave this off for code that uses single bars in braces.';
$string['view'] = 'View';
$string['view_compare'] = 'Side by side';
$string['view_overlay'] = 'In the text';
$string['weight'] = 'Weight';
$string['yourfix'] = 'Your correction: {$a}';
$string['yourhighlights'] = 'Your highlights';
