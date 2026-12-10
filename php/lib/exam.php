<?php
/**
 * Exam skills — the constants, state rules and small helpers behind the
 * question bank and the timed test.
 *
 * Loaded by store.php, because the migration needs the vocabulary, so this
 * file depends on nothing but the clock helpers in store.php and h(). The
 * tools live in mcp_exam.php and the pages in dashboard_exam.php.
 *
 * Vocabulary:
 *   question — one exam-style question with its mark scheme, written by the
 *              parent's project and tagged by subject and topic refs.
 *   test     — one Wednesday sitting: a set of vetted questions in subject
 *              sections, one duration, one timer.
 *   sitting  — the test between Start and the deadline.
 *   homework — the same row in its other mode: a set of vetted questions she
 *              reads on the page from the day it is set and answers there, in
 *              answer boxes that save as she types, in as many sit-downs as
 *              she likes before the due date. No timer and no Start; pressing
 *              Hand in closes it, and it is marked from what she typed.
 *   on paper — a homework set with `typed` off: the page is only the sheet,
 *              the work is by hand, and the marker reads photographs of it.
 */
declare(strict_types=1);

if (!defined('TRACKER')) {
    exit;
}

/** The subject the Wednesday block belongs to. Questions are never for it. */
const EXAM_SUBJECT = 'exam-skills';

/** A question's life: written, checked, put in a test, sat, marked; or dropped. */
const EXAM_QUESTION_STATUSES = ['draft', 'vetted', 'scheduled', 'answered', 'marked', 'retired'];

/** A test's life. `open` is the sitting; `closed` is awaiting marking. */
const EXAM_TEST_STATUSES = ['ready', 'open', 'closed', 'marked'];

/** Who ended the sitting. The timer needs nobody. */
const EXAM_CLOSED_BY = ['timer', 'student', 'parent'];

/**
 * The two shapes a test row takes. A `sitting` is the timed paper: hidden
 * until Start, typed, closed by the clock. `homework` is the sheet: shown
 * from the day it is set, answered on the page (or, with `typed` off, on
 * paper and handed in as photographs), closed by her pressing Hand in. A
 * homework never passes through `open`: `ready` is "set" and `closed` is
 * "handed in".
 */
const EXAM_MODES = ['sitting', 'homework'];

/** A homework's duration is a guide ("about 25 minutes"), not a timer. */
const HOMEWORK_MIN_MINUTES = 5;
const HOMEWORK_MAX_MINUTES = 180;

/** Seconds after the deadline in which an in-flight save is still taken. */
const EXAM_GRACE_SECONDS = 10;

const EXAM_QUESTION_MAX  = 4000;
const EXAM_ANSWER_MAX    = 20000;
const EXAM_FEEDBACK_MAX  = 600;
const EXAM_MIN_MINUTES   = 10;
const EXAM_MAX_MINUTES   = 120;

/** Subjects whose questions get a "working" box beside the answer. */
const EXAM_WORKING_SUBJECTS = ['maths', 'computer-science'];

/** The `status` CHECK, built from the list so the two can never disagree. */
function exam_check_sql(string $col, array $values): string
{
    return "CHECK ($col IN (" . implode(',', array_map(
        static fn(string $v): string => "'" . $v . "'", $values
    )) . '))';
}

/** A stored UTC 'Y-m-d H:i:s' as seconds since the epoch. */
function exam_epoch(?string $utc): ?int
{
    if ($utc === null || $utc === '') {
        return null;
    }
    try {
        return (new DateTimeImmutable($utc, new DateTimeZone('UTC')))->getTimestamp();
    } catch (Throwable) {
        return null;
    }
}

/** Seconds since the epoch, on the tracker's clock (honours TRACKER_NOW). */
function exam_now(): int
{
    return tt_now()->getTimestamp();
}

/** A UTC stamp `$seconds` after another. */
function exam_add_seconds(string $utc, int $seconds): string
{
    return (new DateTimeImmutable($utc, new DateTimeZone('UTC')))
        ->modify(($seconds >= 0 ? '+' : '') . $seconds . ' seconds')
        ->format('Y-m-d H:i:s');
}

/** Has the deadline (plus a grace) gone by? A test with no deadline has not started. */
function exam_deadline_passed(array $test, int $grace = 0): bool
{
    $deadline = exam_epoch($test['deadline_at'] ?? null);
    if ($deadline === null) {
        return false;
    }
    return exam_now() > $deadline + $grace;
}

/**
 * How long the sitting actually ran, in minutes. A test the timer closed
 * ran its full duration; one she submitted early ran less; one still open
 * past its deadline is treated as having run the full duration.
 */
function exam_sat_minutes(array $test): ?int
{
    $start = exam_epoch($test['started_at'] ?? null);
    if ($start === null) {
        return null;
    }
    $end = exam_epoch($test['closed_at'] ?? null) ?? exam_epoch($test['deadline_at'] ?? null);
    if ($end === null) {
        return null;
    }
    return max(1, (int) round(($end - $start) / 60));
}

/**
 * The local date the sitting happened on — the date every record of it
 * carries. A homework's date is the day it was handed in; until then, the
 * day it is due.
 */
function exam_sat_date(array $test): string
{
    if (exam_is_homework($test)) {
        if (!empty($test['closed_at'])) {
            return tt_local((string) $test['closed_at'])[0];
        }
        return (string) ($test['due_on'] ?? $test['scheduled_for']);
    }
    if (!empty($test['started_at'])) {
        return tt_local((string) $test['started_at'])[0];
    }
    return (string) $test['scheduled_for'];
}

function exam_is_homework(array $test): bool
{
    return ($test['mode'] ?? 'sitting') === 'homework';
}

/**
 * Are her answers typed into the page? A sitting's always are. A homework's
 * are unless it was set on paper, which is the `typed` column off.
 */
function exam_is_typed(array $test): bool
{
    return !exam_is_homework($test) || !empty($test['typed']);
}

/**
 * Is a homework out yet? A sheet is hers from the day it is set
 * (`scheduled_for`). Before that it is the parent's: a unit's sheet is
 * written ahead of the lessons it checks, and a weekday sheet is written on
 * Friday to show on Monday, and neither should be in front of her early.
 */
function exam_homework_released(array $test): bool
{
    return (string) ($test['scheduled_for'] ?? '') <= tt_today();
}

/** A homework done by hand, whose answers exist only on her pages. */
function exam_on_paper(array $test): bool
{
    return !exam_is_typed($test);
}

/** The status in the words of the mode: a homework is set and handed in, never open. */
function exam_status_word(array $test): string
{
    $s = (string) ($test['status'] ?? '');
    if (exam_is_homework($test)) {
        return ['ready' => 'set', 'closed' => 'handed in', 'marked' => 'marked'][$s] ?? $s;
    }
    return ['ready' => 'waiting', 'open' => 'in progress', 'closed' => 'handed in', 'marked' => 'marked'][$s] ?? $s;
}

/**
 * Whether a question went unanswered. Where the answers are typed (a
 * sitting, a homework) a blank is derived: an empty answer box, or a marker
 * declaring a non-attempt ("skip", "idk"). On paper there is no box, so
 * only the marker's declaration counts, and a question not yet marked is
 * not blank.
 */
function exam_answer_blank(?array $answer, bool $onPaper = false): bool
{
    if ($onPaper) {
        return $answer !== null && !empty($answer['not_attempted']);
    }
    return $answer === null || exam_is_blank($answer['answer'] ?? null) || !empty($answer['not_attempted']);
}

/** A blank is nothing written, or only whitespace. Working alone is not an answer. */
function exam_is_blank(?string $answer): bool
{
    return $answer === null || trim($answer) === '';
}

function exam_sit_token(): string
{
    return bin2hex(random_bytes(16));
}

/**
 * The question labels of a test: 1..n continuous across the sections in
 * order, the way a paper numbers its questions. Labels are what the nav
 * strip shows and what the attempt records as the question number.
 *
 * @param  array<int,array{subject:string,question_ids:array<int,int>,minutes_guide?:?int}> $sections
 * @return array<int,array{section:string,question_id:int,position:int,label:string,minutes_guide:?int}>
 */
function exam_labels(array $sections): array
{
    $out = [];
    $n   = 0;
    foreach ($sections as $s) {
        foreach ($s['question_ids'] as $qid) {
            $n++;
            $out[] = [
                'section'       => (string) $s['subject'],
                'question_id'   => (int) $qid,
                'position'      => $n,
                'label'         => (string) $n,
                'minutes_guide' => isset($s['minutes_guide']) ? (int) $s['minutes_guide'] : null,
            ];
        }
    }
    return $out;
}

/**
 * The test as the student may see it. Everything the marker holds — the
 * scheme, the model answer, the marker's note, where the question came
 * from — is removed, and the score too until the test is marked. Every
 * render that is not the parent's goes through here, so a template cannot
 * leak by forgetting.
 */
function exam_student_view(array $test): array
{
    $marked = ($test['status'] ?? '') === 'marked';
    foreach ($test['sections'] ?? [] as &$section) {
        foreach ($section['questions'] as &$q) {
            unset($q['mark_scheme_md'], $q['model_answer_md'], $q['source_note'], $q['note']);
            if (isset($q['answer'])) {
                unset($q['answer']['marker_note']);
                if (!$marked) {
                    unset($q['answer']['score'], $q['answer']['student_feedback']);
                }
            }
        }
        unset($q);
    }
    unset($section);
    return $test;
}

/**
 * Why a student write (an answer, a submit) must be refused, or null when
 * it may go ahead. The rules: the test must be open, the token must be the
 * one issued at Start, and the deadline plus grace must not have passed.
 * The token is in the page, not a cookie, so a stranger with the link
 * cannot write into a sitting they did not start.
 */
function exam_guard_write(array $test, ?string $token, int $grace = EXAM_GRACE_SECONDS): ?string
{
    if (($test['status'] ?? '') !== 'open') {
        return 'the test is ' . ($test['status'] ?? 'unknown') . ', not open';
    }
    $issued = (string) ($test['sit_token'] ?? '');
    if ($issued === '' || $token === null || !hash_equals($issued, $token)) {
        return 'the token does not match this sitting';
    }
    if (exam_deadline_passed($test, $grace)) {
        return 'time is up';
    }
    return null;
}

/**
 * Why a write into a homework's answer boxes must be refused, or null when
 * it may go ahead. A homework has no Start and so no token: the sheet is
 * open to whoever has the link from the day it is set, which is the trust
 * its Hand in button already runs on. What closes the boxes is the hand-in.
 */
function exam_guard_homework_write(array $test): ?string
{
    if (!exam_is_homework($test)) {
        return 'this is a timed test, not a homework';
    }
    if (exam_on_paper($test)) {
        return 'this homework is done on paper';
    }
    if (!exam_homework_released($test)) {
        return 'this homework is not out until ' . ($test['scheduled_for'] ?? 'later');
    }
    if (($test['status'] ?? '') !== 'ready') {
        return 'the homework is ' . exam_status_word($test) . ', and can no longer be changed';
    }
    return null;
}

/**
 * The parts of a question, where its text sets them out: lines that begin
 * "(a)", "(b)" … or the paper's "0 1 . 1", "0 1 . 2" …, bold or not. Gives
 * the stem (the text before the first part, which may be empty) and one
 * entry per part: its label, its own text, the marks its "[n marks]" gives
 * and whether it asks for working. A question with fewer than two such
 * lines has no parts, and the whole text is the stem.
 *
 * The homework page uses this to put an answer box under each part, so
 * she answers where the question is and never has to label a part herself.
 *
 * @return array{stem:string,parts:array<int,array{label:string,md:string,marks:?int,working:bool}>}
 */
function exam_question_parts(?string $md): array
{
    $text  = str_replace(["\r\n", "\r"], "\n", (string) $md);
    $lines = explode("\n", $text);
    $at    = [];
    $fence = false;
    foreach ($lines as $i => $line) {
        if (preg_match('/^\s*```/', $line)) {
            $fence = !$fence;
            continue;
        }
        if ($fence) {
            continue;
        }
        if (preg_match('/^\s*(?:\*\*)?\s*(?:\(([a-h])\)|0\s?(\d)\s?\.\s?(\d))\s*(?:\*\*)?(?=\s|$)/u', $line, $m)) {
            $label = ($m[1] ?? '') !== '' ? '(' . $m[1] . ')' : '0' . $m[2] . '.' . $m[3];
            // A label met twice is prose referring back to a part, not a new part.
            if (!in_array($label, $at, true)) {
                $at[$i] = $label;
            }
        }
    }
    if (count($at) < 2) {
        return ['stem' => $text, 'parts' => []];
    }
    $starts = array_keys($at);
    $parts  = [];
    foreach ($starts as $n => $from) {
        $to    = $starts[$n + 1] ?? count($lines);
        $chunk = trim(implode("\n", array_slice($lines, $from, $to - $from)));
        $marks = null;
        if (preg_match_all('/\[(\d+) marks?\]/', $chunk, $mm)) {
            $marks = (int) end($mm[1]);
        }
        $parts[] = [
            'label'   => $at[$from],
            'md'      => $chunk,
            'marks'   => $marks,
            'working' => exam_asks_for_working($chunk),
        ];
    }
    return ['stem' => trim(implode("\n", array_slice($lines, 0, $starts[0]))), 'parts' => $parts];
}

/**
 * A paper's answer lines ("Answer ______", "x = ______", "Output ______")
 * taken out of a question's text. On the typed sheet the box under the
 * question is the answer line, and a second one printed above it only
 * makes her wonder which to use.
 */
function exam_strip_answer_lines(?string $md): string
{
    $lines = explode("\n", str_replace(["\r\n", "\r"], "\n", (string) $md));
    $keep  = [];
    foreach ($lines as $line) {
        if (preg_match('/^\s*(?:[A-Za-z][A-Za-z ]{0,14}|[a-z]\s*=)?\s*_{3,}\s*$/', $line)) {
            continue;
        }
        $keep[] = $line;
    }
    return trim(implode("\n", $keep));
}

/** Does this text ask her to show how she got there? */
function exam_asks_for_working(?string $md): bool
{
    return (bool) preg_match('/show (?:your|all|the) working|show how|show that|trace table/i', (string) $md);
}

/**
 * A multi-part answer as it is stored: each part that has something in it
 * as its label on a line of its own, then what she typed, with a blank line
 * between parts. A part she left empty is simply absent, so a question with
 * nothing typed anywhere stores an empty answer and counts as a blank.
 * This takes it apart again for the page. Text with no label before it (a
 * sheet she began in the one-box layout) goes to the first part, so nothing
 * she typed is ever dropped.
 *
 * @param  array<int,string> $labels
 * @return array<string,string> label => text
 */
function exam_split_part_answer(?string $answer, array $labels): array
{
    $out  = array_fill_keys($labels, '');
    $cur  = null;
    $lead = [];
    foreach (explode("\n", str_replace(["\r\n", "\r"], "\n", (string) $answer)) as $line) {
        $t = trim($line);
        if (in_array($t, $labels, true)) {
            $cur = $t;
            continue;
        }
        if ($cur === null) {
            $lead[] = $line;
        } else {
            $out[$cur] .= ($out[$cur] === '' ? '' : "\n") . $line;
        }
    }
    foreach ($out as $k => $v) {
        $out[$k] = trim($v, "\n");
    }
    $leadText = trim(implode("\n", $lead), "\n");
    if (trim($leadText) !== '' && $labels) {
        $first = $labels[0];
        $out[$first] = $leadText . ($out[$first] === '' ? '' : "\n" . $out[$first]);
    }
    return $out;
}

/** Rows for an answer box: enough for the marks it carries, never a slot. */
function exam_box_rows(?int $marks, bool $working = false): int
{
    $rows = $marks === null ? 3 : max(2, min(12, $marks <= 1 ? 2 : $marks + 1));
    return $working ? max(4, $rows) : $rows;
}

/**
 * Restricted Markdown for question text, mark schemes and feedback.
 *
 * Escaped first, then a handful of forms are recognised on the escaped
 * text: fenced code, paragraphs, `-` and `1.` lists, **bold**, *italic*,
 * `code`, ^superscript and hard line breaks. No raw HTML survives, which
 * is the point: the text comes from a model writing into the record.
 */
function exam_md(?string $md): string
{
    $text = str_replace(["\r\n", "\r"], "\n", (string) $md);
    $text = h($text);
    $out  = '';
    $lines = explode("\n", $text);
    $i = 0;
    $n = count($lines);
    while ($i < $n) {
        $line = $lines[$i];
        if (trim($line) === '') {
            $i++;
            continue;
        }
        // Fenced code, kept verbatim.
        if (preg_match('/^\s*```/', $line)) {
            $i++;
            $code = [];
            while ($i < $n && !preg_match('/^\s*```/', $lines[$i])) {
                $code[] = $lines[$i];
                $i++;
            }
            $i++;
            $out .= '<pre class="ex-code"><code>' . implode("\n", $code) . '</code></pre>';
            continue;
        }
        // A list: consecutive lines starting with "- " or "1. ".
        if (preg_match('/^\s*(-|\d+\.)\s+/', $line, $m)) {
            $ordered = $m[1] !== '-';
            $tag     = $ordered ? 'ol' : 'ul';
            $out    .= "<$tag>";
            while ($i < $n && preg_match('/^\s*(-|\d+\.)\s+(.*)$/', $lines[$i], $mm)) {
                $out .= '<li>' . exam_md_inline($mm[2]) . '</li>';
                $i++;
            }
            $out .= "</$tag>";
            continue;
        }
        // A paragraph: up to the next blank line, with hard breaks kept.
        $para = [];
        while ($i < $n && trim($lines[$i]) !== '' && !preg_match('/^\s*(```|-\s|\d+\.\s)/', $lines[$i])) {
            $para[] = exam_md_inline($lines[$i]);
            $i++;
        }
        $out .= '<p>' . implode('<br>', $para) . '</p>';
    }
    return $out;
}

/** The inline forms, on already-escaped text. */
function exam_md_inline(string $s): string
{
    $s = preg_replace('/`([^`]+)`/', '<code>$1</code>', $s) ?? $s;
    $s = preg_replace('/\*\*(.+?)\*\*/', '<b>$1</b>', $s) ?? $s;
    $s = preg_replace('/(?<![\w*])\*(?!\s)(.+?)(?<!\s)\*(?![\w*])/', '<i>$1</i>', $s) ?? $s;
    // x^2, x^(n+1), 10^-3: a caret then a token or a bracketed group.
    $s = preg_replace('/\^\(([^()]+)\)/', '<sup>$1</sup>', $s) ?? $s;
    $s = preg_replace('/\^(-?[\w.]+)/', '<sup>$1</sup>', $s) ?? $s;
    return $s;
}

/** Marks as a word, for replies and pages. */
function exam_marks_word(int|float $n): string
{
    $n = (float) $n;
    $s = $n == (int) $n ? (string) (int) $n : (string) $n;
    return $s . ' mark' . ($n == 1 ? '' : 's');
}

/** "45 min" or "1 h 15 min". */
function exam_minutes_word(int $m): string
{
    if ($m < 60) {
        return $m . ' min';
    }
    $h = intdiv($m, 60);
    $r = $m % 60;
    return $h . ' h' . ($r ? ' ' . $r . ' min' : '');
}

/**
 * Section totals of a hydrated test: marks available, scored, blanks, guide
 * minutes. The section says whether its test was done on paper, so a paper
 * sheet's blanks are the marker's non-attempts and a typed one's are the
 * empty boxes.
 */
function exam_section_totals(array $section): array
{
    $max = 0.0;
    $score = 0.0;
    $blanks = 0;
    $scored = true;
    foreach ($section['questions'] as $q) {
        $max += (float) $q['marks'];
        $ans  = $q['answer'] ?? null;
        if ($ans === null || !isset($ans['score'])) {
            $scored = false;
        } else {
            $score += (float) $ans['score'];
        }
        if (exam_answer_blank($ans, !empty($section['on_paper']))) {
            $blanks++;
        }
    }
    return [
        'max'       => $max,
        'score'     => $scored ? $score : null,
        'blanks'    => $blanks,
        'questions' => count($section['questions']),
        'minutes'   => $section['minutes_guide'] ?? null,
    ];
}
