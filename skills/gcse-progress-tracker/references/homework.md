# Homework — set it, hand it in, mark it, log it

Companion to `block-kinds.md` and `timetable.md`. Homework is the Wednesday paper's bank and
marking without its sitting: the questions come from the bank and are met once; the marks land
as a `check` attempt per subject; the record is the tracker. What differs is the shape of the
work — on paper, by hand, over a weekend, handed in as photographs — and that is exactly the
part a timed test cannot hold. So a homework is a test row in `mode: "homework"`, and it never
passes through `open`.

Setting runs **in the parent's project only**. Doing the sheet is hers, in her **Homework
project**: `homework-session` opens every conversation there on the sheet that is out, stays with
her while she works on paper, and logs the sit-down. **Marking happens there too, at hand-in**
(parent decision, 10 Dec 2026): she uploads a photo of every page in that chat, presses Handed
in, and `homework-session` marks the sheet from the photographs in the same conversation, by
"Marking from the photographs" below. The parent does not mark, and the photographs do not go
through him. The parent's side keeps two jobs: a daily scheduled task ("Mark Paige's homework")
adjudicates every sheet marked that day and marks any sheet whose photographs reached the parent
by email instead; and this project can mark a sheet from photographs pasted into its chat.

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
- At most one sheet per subject per due date (the service refuses a second). Keep it short:
  about 25 minutes, 10–15 marks, four to six questions, scaffold withdrawn across them.

## Setting it — five calls

1. **Bank the questions.** `tracker_exam_add_questions(questions: [...])`, one per item, in the
   subject's paper style, each with its mark scheme and model answer, `topic_refs` taken from
   `tracker_get_state` (the first ref is the one the mark lands on), a stable `client_key`
   (`maths-A9-hw-20261011-1`) and the tag `hw:<due_on>`. Write to the
   `exam-question-generator` checklist (`references/question-checklist.md` there): no diagrams,
   restricted Markdown, marks that match the scheme. Do not reuse anything vetted and waiting
   in the bank for the Wednesday paper unless the parent says so — a question is met once, and
   the build counts on what is vetted.
2. **Vet them.** `tracker_exam_update_question(id, action: "vet", note)` for each.
3. **Set the sheet.** `tracker_exam_schedule_test(mode: "homework", name, scheduled_for: <today>,
   due_on, duration_minutes: <the guide>, instructions, sections: [{ subject, question_ids,
   minutes_guide }], note)`. No `block_key`. The **instructions are read by her on the sheet**,
   so unlike a paper they may say why: one plain sentence on what the week showed, then the
   rules (on paper, by hand; no calculator or notes; about N minutes with a visible timer; every
   line of working; the safe first line if one looks hard), then "when you are done, open your
   Homework project, upload a photo of every page there and press Handed in: it is marked
   straight away". Name it for the topic: `Straight lines: weekend homework`.
4. **Read it back.** `tracker_exam_get_test(id, include_bank: true)` — the sheet as she will see
   it, with the schemes.
5. **Tell the parent** the link (`/exam/<id>`), the due date, the marks, and one line per
   question on what it is for. Then write the loose end: `tracker_update_topic(subject, ref,
   evidence: "homework #<id> set <date>, due <date>: <what it is for>", watch: "<what the sheet
   must show>; do not re-set its items")` — so a later session knows the items are out.

Nothing is pasted into a chat she can read; the sheet is on the page.

## Handing in

She photographs every page, uploads the photographs in her Homework project and presses
**Handed in** on the sheet. `homework-session` checks the pages (readable, every question
accounted for) before she presses it, records the hand-in itself with
`tracker_exam_update_test(id, action: "hand_in")` if the press did not register, and marks the
sheet in that conversation. A sheet handed in with no photographs uploaded stays `READY FOR
MARKING`: her next Homework conversation opens by asking for them. Photographs that reach the
parent instead (emailed, or pasted into the tracker chat) are marked on the parent's side by the
same steps.

`tracker_today` lists every sheet out (and on a Saturday that is most of what it says);
`tracker_exam_list_tests(mode: "homework")` shows set, handed in and marked, with `OVERDUE` and
`READY FOR MARKING`.

**The sit-down is a session of its own.** When she does the sheet with her Homework project
open, `homework-session` logs one session for the subject: the day, the minutes by the clock,
how many questions she says are written, any method it taught on a different example, and
whether it was handed in. No `block_key`, no status move, and nothing about whether an answer is
right. A sit-down that stops before hand-in is logged with `unfinished` naming the sheet, so it
leads that subject's review queue until a later sit-down or the marking session resolves it.

## Marking from the photographs

The same five steps wherever the marking runs: in her Homework project at hand-in
(`homework-session`), in the daily scheduled task, or in the parent's chat. In her project the
schemes and model answers are for marking only and are never shown to her; what she is told is
the marks and the `student_feedback` lines.

1. `tracker_exam_get_test(id)` on a handed-in sheet returns every question with its scheme
   beside it. The parent's side may pass `include_bank: true` for a sheet still `set` whose
   photographs have arrived; her project never does, and hands the sheet in first.
2. Read her pages. Mark each question against its scheme in the subject marker's convention
   (`gcse-maths-marker` for M/A/B marks and follow-through; the English and CS markers for
   theirs). The marks are for the lines, as the sheet told her: credit method marks that are
   written, and say in the note which line was missing when one was.
3. `tracker_exam_mark_test(id, handed_in_on: <the day she did it, if the sheet is still set>,
   marks: [{ question_id, score, answer: "<what she wrote, transcribed>", note: "<why the marks
   went that way, loss=none|knowledge|technique|not_attempted>", student_feedback: "<topic and
   method hint; never the answer>", not_attempted: true|false }], note: "<the sheet as a whole:
   minutes by her timer if she said, pages, anything to carry>")`. Every question in one call;
   `not_attempted` wherever nothing was tried; `answer` short and faithful, the way the attempt
   page should show it.
4. The reply names one attempt per subject (`homework #<id>`, dated the hand-in day). Then
   **one `tracker_log_session` per subject** with a `review`: one `updates[]` entry per first
   ref with evidence `homework #<id> Q<label>: <score>/<max>, loss=… — <what happened>` and its
   `retrieval_outcome`; **no `block_key`, no `duration_minutes`** (the attempt is the record;
   the hours are hers at the weekend); no status move except a `notstarted` ref she answered on,
   under the parent rule. **No `exam-skills` session**: a homework is not a timed sitting. If
   `tracker_review_queue(subject)` shows an UNFINISHED item naming this sheet (left by a
   `homework-session` sit-down that stopped before hand-in), pass `resolves: [<that session's
   id>]` on this call: the marked sheet is what closes it. Never guess at handwriting to give or
   to deny a mark: a question that cannot be read is photographed again before the sheet is
   marked, and a sheet is never part-marked. Where a sit-down logged a method
   taught on a different example for a question, say so in that question's marker `note`, so
   the Friday adjudication can see that the question had help beside it.
5. Read back `tracker_exam_get_test(id)` and `tracker_history(subject, weeks: 1)`. In her
   project, tell her the marks and the feedback lines; on the parent's side, tell the parent the
   marks and what the sheet showed against the brief it was set for. Her marks and the feedback
   lines are on the sheet either way.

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
