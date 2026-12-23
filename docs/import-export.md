# Import and export of flaws

The marking panel of the editing form reads and writes files with one flaw per row. After a file is chosen, a preview
shows for each row whether it is ready, ambiguous, not found, already marked or not valid. Nothing changes until the
import is confirmed, and flaws that are already marked stay as they are.

![Preview of an import](screenshots/import.png)

## Columns

| Column | Meaning |
| --- | --- |
| `text` | The marked text, exactly as in the source. The only required column |
| `line` | Line on which the text starts |
| `occurrence` | Which one, if the text occurs more than once: on that line, or in the whole text without a line |
| `tag` | Tag name. New tags are created. Empty accepts any tag |
| `type` | `flaw` or `decoy` |
| `weight` | Weight, 1 if empty. Without a type, 0 makes a decoy |
| `group` | Number shared by flaws that are alternatives |
| `correction` | Expected correction |
| `regex` | `1` if the correction is a regular expression |
| `feedback` | Feedback for students |

## File rules

- CSV files need a first row with these names and may use commas, semicolons or tabs.
- JSON files hold a list of objects with the same names.
- Files must be saved as UTF-8, with up to 500 rows and 512 KB.
- In exported CSV files, a cell that a spreadsheet could run as a formula starts with an apostrophe, which the import
  removes again.
