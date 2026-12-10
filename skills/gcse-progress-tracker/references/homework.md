# Homework — set it, hand it in, mark it, log it

Companion to `block-kinds.md` and `timetable.md`. Homework is the Wednesday paper without its
timer: the questions come from the bank and are met once; she answers them on the sheet's page
at `/exam/<id>`, in an answer box under each question (with a working box in maths and computer
science) that saves as she types; the marks land as a `check` attempt per subject; the record is
the tracker. What differs from a sitting is the shape of the work: no Start and no clock, the
questions visible from the day the sheet is set, as many sit-downs as she likes before the due
date, and her own **Hand in** to close it. So a homework is a test row in `mode: "homework"`,
and it never passes through `open`: `ready` is "set" and `closed` is "handed in".

Parent decisions, 10 Dec 2026: homework is answered in the exam system, not on paper, and it is
marked without delay and not by him. Setting runs **in the parent's project only**. Doing the
sheet is hers: she types into the sheet, and her **Homework project** (`homework-session`) opens
every conversation on the sheet that is out, stays with her while she works, and **marks the
sheet in the same conversation the moment she hands it in**, by "Marking" below. The parent's
side keeps two jobs: a daily scheduled task ("Mark Paige's homework") marks any sheet that was
handed in and not marked, and adjudicates every marked sheet the same day; and this project can
do either by hand.

A sheet can still be set **on paper** (`on_paper: true`) when the parent asks for handwritten
work: no boxes, done by hand, marked from photographs of her pages. Every sheet handed in before
10 Dec 2026 is one of those. "A sheet set on paper" below has the differences.

Every lesson skill names a `set` sheet in its first message (`timetable.md`, "Opening"), and
`exam-practice-session` Mode C points her at it when she asks in the exam project. Neither marks
it, and nothing anywhere checks an answer on a sheet or works one of its questions while it is
out.

## When to set one

- A loose end the week left on a topic she has been taught: the same error twice, a method
  right only with a prompt, a working line she still does not write. Read it off
  `tracker_get_state(subject)` and `tracker_review_queue(subject)` first; the `watch` text is
  the brief.
- Never on a topic untaught, and never to cover a missed block — a miss stays a miss.
- **One subject per sheet, and short** (parent decision, 10 Dec 2026): about 20 to 35 minutes,
  10 to 20 marks, four to six questions, scaffold withdrawn across them. A week's homework is
  several small sheets, never one long one: each is handed in and marked on its own, so she gets
  her marks for maths when the maths is done and is never facing two hours in one piece.
- At most one sheet per subject per due date (the service refuses a second).
- **A sheet is hers from `scheduled_for`.** Before that day she cannot see it, it is on no
  list, and it takes no answers. So a unit's sheet can be set ahead of the lessons it checks,
  and a weekday sheet set on Friday to show on Monday. Never have more out at once than she can
  finish before the next lot shows.

## Setting it — five calls

1. **Bank the questions.** `tracker_exam_add_questions(questions: [...])`, one per item, in the
   subject's paper style, each with its mark scheme and model answer, `topic_refs` taken from
   `tracker_get_state` (the first ref is the one the mark lands on), a stable `client_key`
   (`maths-A9-hw-20261011-1`) and the tag `hw:<due_on>`. Write to the
   `exam-question-generator` checklist (`references/question-checklist.md` there): no diagrams,
   restricted Markdown, marks that match the scheme, and an answer that can be **typed** — a
   table as rows of text, maths as lines of working. Write for the page she will see: start
   each part on its own line with `(a)`, `(b)` … (or the paper's `0 1 . 1`) and end it with its
   `[n marks]`, so the page gives every part its own box; say "You must show your working" only
   where working is wanted, because that is what puts a working box there outside maths; and
   leave out the paper's answer lines (`Answer ______`). Do not reuse anything vetted and waiting
   in the bank for the Wednesday paper unless the parent says so — a question is met once, and
   the build counts on what is vetted.
2. **Vet them.** `tracker_exam_update_question(id, action: "vet", note)` for each.
3. **Set the sheet.** `tracker_exam_schedule_test(mode: "homework", name, scheduled_for: <today>,
   due_on, duration_minutes: <the guide>, instructions, sections: [{ subject, question_ids,
   minutes_guide }], note)`. No `block_key`, and no `on_paper` unless the parent asked for a
   handwritten sheet. The **instructions are read by her on the sheet**, so unlike a paper they
   may say why: one plain sentence on what the week showed, then **only what is particular to
   this sheet** (calculator or not, notes or not, how the sections split). The page already
   tells her to type in the boxes, that answers save, to show working where it is asked for,
   never to leave a box empty and to press Hand in; repeating those puts a wall of text between
   her and the first question. Name it for the topic: `Straight lines: weekend homework`.
4. **Read it back.** `tracker_exam_get_test(id, include_bank: true)` — the sheet as she will see
   it, with the schemes.
5. **Tell the parent** the link (`/exam/<id>`), the due date, the marks, and one line per
   question on what it is for. Then write the loose end: `tracker_update_topic(subject, ref,
   evidence: "homework #<id> set <date>, due <date>: <what it is for>", watch: "<what the sheet
   must show>; do not re-set its items")` — so a later session knows the items are out.

Nothing is pasted into a chat she can read; the sheet is on the page.

## Handing in

She presses **Hand in** at the bottom of the sheet. The page asks her to confirm, saves what is
in the boxes, and closes the sheet: from then the boxes are shut and what she typed is the
record. `homework-session` asks for her say-so first, checks with `tracker_exam_list_tests` that
the sheet shows handed in, and records the hand-in itself with `tracker_exam_update_test(id,
action: "hand_in")` only if she says she pressed it and it did not register. Nobody hands a
sheet in before she says it is finished.

`tracker_today` lists every sheet out (and on a Saturday that is most of what it says);
`tracker_exam_list_tests(mode: "homework")` shows set, handed in and marked, with `OVERDUE` and
`READY FOR MARKING`. While a sheet is set, `tracker_exam_get_test` shows its questions and
neither her answers so far nor (without `include_bank`) its schemes.

**The sit-down is a session of its own.** When she does the sheet with her Homework project
open, `homework-session` logs one session for the subject: the day, the minutes by the clock,
how many questions she says are answered, any method it taught on a different example, and
whether it was handed in. No `block_key`, no status move, and nothing about whether an answer is
right. A sit-down that stops before hand-in is logged with `unfinished` naming the sheet, so it
leads that subject's review queue until a later sit-down or the marking session resolves it.

## Marking

The same five steps wherever the marking runs: in her Homework project at hand-in
(`homework-session`), in the daily scheduled task, or in the parent's chat. In her project the
schemes and model answers are for marking only and are never shown to her; what she is told is
the marks and the `student_feedback` lines.

1. `tracker_exam_get_test(id)` on a handed-in sheet returns every question with what she typed,
   her working, the time the page measured on it, which boxes are blank, and the scheme beside
   it. The page gives a question in parts one box per part, so its answer arrives as each part
   she filled under its label on a line of its own (`(a)`, `01.2`); a part whose label is absent
   was left empty. A sheet still `set` is not marked: `tracker_exam_mark_test` refuses it, because her
   answers may not be finished.
2. Mark each question against its scheme in the subject marker's convention
   (`gcse-maths-marker` for M/A/B marks and follow-through; the English and CS markers for
   theirs). The marks are for the lines, as the sheet told her: credit method marks that are
   typed in the Working box, and say in the note which line was missing when one was. Typed
   maths is read for what it means (`x^2`, `3/4`, `sqrt(2)`); nothing is lost for how it was
   typed.
3. `tracker_exam_mark_test(id, marks: [{ question_id, score, note: "<why the marks went that
   way, loss=none|knowledge|technique|not_attempted>", student_feedback: "<topic and method
   hint; never the answer>", not_attempted: true|false }], note: "<the sheet as a whole:
   sit-downs, anything to carry>")`. Every question in one call. **No `answer` field**: what she
   typed is the record, and the service refuses a transcription over it. An empty box is
   counted as a blank by the service; `not_attempted` is for a typed non-attempt ("skip",
   "idk").
4. The reply names one attempt per subject (`homework #<id>`, dated the hand-in day). Then
   **one `tracker_log_session` per subject** with a `review`: one `updates[]` entry per first
   ref with evidence `homework #<id> Q<label>: <score>/<max>, loss=… — <what happened>` and its
   `retrieval_outcome`; **no `block_key`, no `duration_minutes`** (the attempt is the record;
   the hours are the sit-downs'); no status move except a `notstarted` ref she answered on,
   under the parent rule. **No `exam-skills` session**: a homework is not a timed sitting. If
   `tracker_review_queue(subject)` shows an UNFINISHED item naming this sheet (left by a
   `homework-session` sit-down that stopped before hand-in), pass `resolves: [<that session's
   id>]` on this call: the marked sheet is what closes it. Where a sit-down logged a method
   taught on a different example for a question, say so in that question's marker `note`, so
   the adjudication can see that the question had help beside it.
5. Read back `tracker_exam_get_test(id)` and `tracker_history(subject, weeks: 1)`. In her
   project, tell her the marks and the feedback lines; on the parent's side, tell the parent the
   marks and what the sheet showed against the brief it was set for. Her marks and the feedback
   lines are on the sheet either way.

## A sheet set on paper

`on_paper: true` at step 3 of setting (or `tracker_exam_update_test(id, action: "edit", fields:
{ on_paper: true })` on a set sheet nobody has typed into) gives the older shape: the page shows
the questions with a tick each, she works by hand, presses **Handed in** and uploads a
photograph of every page in her Homework project, where it is marked. The list and the sheet's
head say `on paper`. The marking steps are the same, with three differences:

- The marker reads her pages. Each mark carries `answer`, a short and faithful transcription of
  what she wrote, and `not_attempted` wherever nothing was tried: on paper there is no empty box
  for the service to count.
- Never guess at handwriting to give or to deny a mark: a question that cannot be read is
  photographed again before the sheet is marked, and a sheet is never part-marked.
- The parent's side may mark a paper sheet still `set` once its photographs have arrived:
  `tracker_exam_get_test(id, include_bank: true)`, then `tracker_exam_mark_test(id,
  handed_in_on: <the day she did it>, …)`, which hands it in and marks it in one call.

## Adjudicating

Marking records facts and moves no status (bar a `notstarted` topic she answered on).
Adjudication is the parent's side and does not wait for Friday: the daily scheduled task
adjudicates every homework marked and not yet adjudicated, under "Adjudicating the Wednesday
paper" with the same table: one question is one occasion of unaided evidence on its first ref
(no notes, no calculator was the rule), so it promotes only where one occasion may decide or
where it completes evidence already on the trail, and a knowledge loss on a `secure` topic
demotes. Evidence lines begin `adjudicated homework #<id> Q<label>:`. The `why:` is the sheet's
own instructions and the loose end it was set on; there are no `why:` tags to read. Idempotent
as for a paper, so the Friday `parent-weekly-review` reaching the same sheet finds nothing left
to do, and adjudicates it itself if the task did not run.

The `HOMEWORK` block of `tracker_week_report(week)` lists every sheet due that week with its
status and marks; a sheet `OVERDUE, nothing handed in` is reported as a miss in waiting, not
excused.
