<?php
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/labels.php';
$user = require_login();

$attemptId = (int)($_GET['aid'] ?? 0);
$attempt   = $attemptId ? db_one(
    'SELECT * FROM attempts WHERE id = ? AND user_id = ?',
    [$attemptId, (int)$user['id']]
) : null;

if (!$attempt) {
    $_SESSION['flash_error'] = 'Quiz not found.';
    redirect('start.php');
}
if ($attempt['status'] === 'completed') {
    redirect('result.php?id=' . $attemptId);
}

/* ------------------------------------------------------------------ POST: act on the current answer row */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string)($_POST['action'] ?? '');
    $aaId   = (int)($_POST['aa_id'] ?? 0);

    // Only mutate the row if it belongs to this attempt AND has not already been answered.
    $target = $aaId ? db_one(
        'SELECT aa.id, aa.skipped, q.answer
         FROM attempt_answers aa JOIN questions q ON q.id = aa.question_id
         WHERE aa.id = ? AND aa.attempt_id = ? AND aa.selected IS NULL',
        [$aaId, $attemptId]
    ) : null;

    if ($target) {
        if ($action === 'skip') {
            // 0 → 1 (will be re-asked in pass 2); 1 → 2 (final)
            $newSkipped = ((int)$target['skipped'] === 0) ? 1 : 2;
            db_run('UPDATE attempt_answers SET skipped = ? WHERE id = ?', [$newSkipped, $aaId]);
        } elseif ($action === 'answer') {
            $selected = strtoupper(trim((string)($_POST['selected'] ?? '')));
            if (in_array($selected, ['A','B','C','D','E'], true)) {
                $correct = ($selected === $target['answer']) ? 1 : 0;
                db_run(
                    'UPDATE attempt_answers SET selected = ?, is_correct = ? WHERE id = ?',
                    [$selected, $correct, $aaId]
                );
            }
            // If no valid selection came through, do nothing — they stay on this question.
        }
    }

    redirect('quiz.php?aid=' . $attemptId);
}

/* ------------------------------------------------------------------ GET: pick the current question */

// Pass 1: first never-visited (skipped = 0, no answer)
$row = db_one(
    'SELECT aa.id AS aa_id, aa.position,
            q.speciality, q.subject, q.paper_no, q.question,
            q.opt_1, q.opt_2, q.opt_3, q.opt_4, q.opt_5
     FROM attempt_answers aa
     JOIN questions q ON q.id = aa.question_id
     WHERE aa.attempt_id = ? AND aa.selected IS NULL AND aa.skipped = 0
     ORDER BY aa.position ASC LIMIT 1',
    [$attemptId]
);
$phase = 1;

if (!$row) {
    // Pass 2: first item from the skipped pile that still has no answer
    $row = db_one(
        'SELECT aa.id AS aa_id, aa.position,
                q.speciality, q.subject, q.paper_no, q.question,
                q.opt_1, q.opt_2, q.opt_3, q.opt_4, q.opt_5
         FROM attempt_answers aa
         JOIN questions q ON q.id = aa.question_id
         WHERE aa.attempt_id = ? AND aa.selected IS NULL AND aa.skipped = 1
         ORDER BY aa.position ASC LIMIT 1',
        [$attemptId]
    );
    $phase = 2;
}

if (!$row) {
    redirect('submit.php?aid=' . $attemptId);
}

$total       = (int)$attempt['total_questions'];
$answered    = (int)(db_one(
    'SELECT COUNT(*) AS c FROM attempt_answers WHERE attempt_id = ? AND selected IS NOT NULL',
    [$attemptId]
)['c'] ?? 0);
$pendingSkip = (int)(db_one(
    'SELECT COUNT(*) AS c FROM attempt_answers WHERE attempt_id = ? AND selected IS NULL AND skipped = 1',
    [$attemptId]
)['c'] ?? 0);

$pct  = $total > 0 ? round(($answered / $total) * 100) : 0;
$opts = [
    'A' => $row['opt_1'], 'B' => $row['opt_2'], 'C' => $row['opt_3'],
    'D' => $row['opt_4'], 'E' => $row['opt_5'],
];

$pageTitle = 'Question ' . (int)$row['position'] . ' of ' . $total;
$activeNav = 'practice';
require __DIR__ . '/includes/header.php';
?>
<div class="qrun">
    <div class="qrun__bar">
        <div class="qrun__progress" aria-label="Progress">
            <span style="width: <?= $pct ?>%;"></span>
        </div>
        <div class="qrun__count">
            <strong><?= $answered ?></strong>
            <span class="muted">/ <?= $total ?> answered</span>
        </div>
    </div>

    <?php if ($phase === 2): ?>
        <div class="alert alert--info mb-3" style="text-align:center;">
            <strong>Reviewing skipped questions</strong> · <?= $pendingSkip ?> remaining
        </div>
    <?php endif; ?>

    <form method="post" data-quiz-form id="quiz-form">
        <?= csrf_field() ?>
        <input type="hidden" name="aa_id" value="<?= (int)$row['aa_id'] ?>">

        <div class="qcard">
            <header class="qcard__meta">
                <span class="qcard__crumb qcard__crumb--lead"><?= e(mb_convert_case(mb_strtolower($row['speciality']), MB_CASE_TITLE)) ?></span>
                <?php if (!empty($row['subject'])): ?>
                    <span class="qcard__sep">·</span>
                    <span class="qcard__crumb"><?= e(subject_label($row['subject'])) ?></span>
                <?php endif; ?>
                <span class="qcard__sep">·</span>
                <span class="qcard__crumb">Paper <?= (int)$row['paper_no'] ?></span>
                <?php if ($phase === 2): ?>
                    <span class="qcard__flag">Skipped earlier</span>
                <?php endif; ?>
            </header>
            <div class="qcard__rule"></div>

            <div class="qcard__q"><span class="qcard__qnum"><?= (int)$row['position'] ?></span><?= nl2br(e(trim($row['question']))) ?></div>

            <ul class="options">
                <?php foreach ($opts as $letter => $text):
                    if ($text === null || trim((string)$text) === '') continue;
                ?>
                    <li class="opt">
                        <input type="radio" name="selected" value="<?= $letter ?>">
                        <span class="opt__letter"><?= $letter ?></span>
                        <span class="opt__text"><?= nl2br(e(trim((string)$text))) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>

            <p id="answer-hint" class="muted tiny mt-3 mb-0" style="display:none;color:var(--bad);">
                Pick an option first, or use <?= $phase === 1 ? 'Skip' : 'Leave unattempted' ?>.
            </p>
        </div>

        <div class="qrun__nav">
            <button type="submit" name="action" value="skip" class="btn btn--ghost">
                <?= $phase === 1 ? 'Skip for now' : 'Leave unattempted' ?>
            </button>
            <button type="submit" name="action" value="answer" class="btn btn--primary" id="answer-btn">
                Submit answer →
            </button>
        </div>

        <p class="muted center mt-4 tiny">
            <?php if ($phase === 1): ?>
                Once you submit an answer, it cannot be changed. Use <strong>Skip</strong> to set this aside and come back at the end.
            <?php else: ?>
                This is the second pass. Answers cannot be changed after submitting.
            <?php endif; ?>
        </p>
    </form>
</div>

<script>
(function(){
    const form  = document.getElementById('quiz-form');
    const btn   = document.getElementById('answer-btn');
    const hint  = document.getElementById('answer-hint');

    form.addEventListener('submit', e => {
        const submitter = e.submitter;
        if (!submitter || submitter.value !== 'answer') return;       // skip is always allowed
        const picked = form.querySelector('input[name="selected"]:checked');
        if (!picked) {
            e.preventDefault();
            hint.style.display = '';
            btn.classList.add('shake');
            setTimeout(() => btn.classList.remove('shake'), 320);
        }
    });
})();
</script>

<style>
.shake { animation: shake .32s cubic-bezier(.36,.07,.19,.97); }
@keyframes shake {
    10%, 90% { transform: translate3d(-1px, 0, 0); }
    20%, 80% { transform: translate3d(2px, 0, 0); }
    30%, 50%, 70% { transform: translate3d(-4px, 0, 0); }
    40%, 60% { transform: translate3d(4px, 0, 0); }
}
</style>
<?php require __DIR__ . '/includes/footer.php'; ?>
