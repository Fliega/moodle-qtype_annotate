# Upgrading

## 1.0.0

No manual steps. Only a style change since 1.0.0-rc1.

## 1.0.0-rc1

No manual steps. The database tables do not change since 0.1.0, and attempts made with any earlier release keep their
marks. For developers: `text_view::render()` takes a second argument for the compact read-only form, which has no
selectable units, and `Surface.text()` takes a limit for short quotes of long ranges.

## 0.5.0

No manual steps. The database tables do not change. The app picks up the question type the next time it loads the
site. For developers: the highlighter now lives in `qtype_annotate/highlighter` and is shared with the app, where
`\qtype_annotate\local\app_script` turns it into a plain script. Modules shared this way import only each other and
must not mix a default export with named exports.

## 0.4.0

No manual steps. The database tables do not change. The course report link is renamed from **Missed flaws** to
**Annotate report**. For developers: `missed_flaws::collect()` is gone; read answers with `answer_reader` and pass it
`missed_flaws` or `wrong_highlights` counters.

## 0.3.0

No manual steps. The database tables do not change.

## 0.2.0

No manual steps. The database tables do not change. Teachers who may see quiz reports find the new report under
**Reports** in the course.

## 0.1.0

First release, so there is nothing to upgrade from. It needs Moodle 4.5 LTS or later.
