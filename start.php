<?php
/**
 * Multi-step quiz wizard.
 *
 *   start.php                                 → mode pick (random / speciality / subject)
 *   start.php?mode=speciality                 → grid of specialities with counts
 *   start.php?mode=speciality&spec=PATHOLOGY  → configure (optional subject + paper + count)
 *   start.php?mode=subject                    → grid of subjects with counts
 *   start.php?mode=subject&subj=ANA           → configure (optional speciality + paper + count)
 *   start.php?mode=random                     → configure (paper + count)
 *
 * The final POST creates the attempt and redirects to quiz.php.
 */

require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/labels.php';
$user = require_login();

$counts = [10, 25, 50, 100];
$papers = [1, 2];

// ---- pre-load reference data --------------------------------------------------------------------
$specRows = db_all('SELECT speciality, COUNT(*) AS c FROM questions GROUP BY speciality ORDER BY speciality');
$specs    = array_column($specRows, 'speciality');
$specCount = [];
foreach ($specRows as $r) $specCount[$r['speciality']] = (int)$r['c'];

$subjRows = db_all('SELECT subject, COUNT(*) AS c FROM questions
                    WHERE subject IS NOT NULL AND subject <> "" AND subject <> "NEW"
                    GROUP BY subject ORDER BY c DESC');
$subjects   = array_column($subjRows, 'subject');
$subjCount  = [];
foreach ($subjRows as $r) $subjCount[$r['subject']] = (int)$r['c'];

// (speciality, subject) → count
$matrixRows = db_all('SELECT speciality, subject, COUNT(*) AS c FROM questions
                      WHERE subject IS NOT NULL AND subject <> ""
                      GROUP BY speciality, subject');
$matrix = [];               // matrix[spec][subj] = count
$bySubjSpec = [];           // bySubjSpec[subj][spec] = count
foreach ($matrixRows as $r) {
    $matrix[$r['speciality']][$r['subject']] = (int)$r['c'];
    $bySubjSpec[$r['subject']][$r['speciality']] = (int)$r['c'];
}

$totalCount = (int)(db_one('SELECT COUNT(*) AS c FROM questions')['c'] ?? 0);

// ---- POST: build the attempt and redirect to quiz.php --------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $mode    = (string)($_POST['mode']    ?? 'random');
    $spec    = trim((string)($_POST['speciality'] ?? ''));
    $subject = strtoupper(trim((string)($_POST['subject'] ?? '')));
    $paperNo = (int)($_POST['paper_no'] ?? 0);
    $count   = (int)($_POST['count']   ?? 25);
    $err     = '';

    if (!in_array($count, $counts, true))                                $err = 'Pick a question count.';
    elseif ($spec    !== '' && !in_array($spec, $specs, true))           $err = 'Pick a valid speciality.';
    elseif ($subject !== '' && !in_array($subject, $subjects, true))     $err = 'Pick a valid subject.';
    elseif ($paperNo !== 0  && !in_array($paperNo, $papers, true))       $err = 'Pick a valid paper.';

    if (!$err) {
        $where = '1=1'; $params = [];
        if ($spec    !== '') { $where .= ' AND speciality = ?'; $params[] = $spec; }
        if ($subject !== '') { $where .= ' AND subject = ?';    $params[] = $subject; }
        if ($paperNo !== 0)  { $where .= ' AND paper_no = ?';   $params[] = $paperNo; }

        $available = (int)(db_one("SELECT COUNT(*) AS c FROM questions WHERE $where", $params)['c'] ?? 0);

        if ($available < 1) {
            $err = 'No questions match this combination. Try widening the filter.';
        } else {
            $rows = db_all("SELECT id FROM questions WHERE $where ORDER BY RAND() LIMIT $count", $params);
            $ids = array_map(static fn($r) => (int)$r['id'], $rows);

            $modeStored = ($spec === '' && $subject === '' && $paperNo === 0) ? 'random' : 'filtered';

            db_run(
                'INSERT INTO attempts (user_id, mode, speciality, subject, paper_no, total_questions, status)
                 VALUES (?,?,?,?,?,?, "in_progress")',
                [
                    (int)$user['id'], $modeStored,
                    $spec    !== '' ? $spec    : null,
                    $subject !== '' ? $subject : null,
                    $paperNo !== 0  ? $paperNo : null,
                    count($ids),
                ]
            );
            $attemptId = (int)db()->lastInsertId();

            $stmt = db()->prepare('INSERT INTO attempt_answers (attempt_id, question_id, position) VALUES (?,?,?)');
            $pos = 1;
            foreach ($ids as $qid) $stmt->execute([$attemptId, $qid, $pos++]);

            redirect('quiz.php?aid=' . $attemptId);
        }
    }
    $_SESSION['flash_error'] = $err;
    redirect('start.php' . ($_SERVER['QUERY_STRING'] ? '?' . $_SERVER['QUERY_STRING'] : ''));
}

// ---- GET: figure out which step we're on ---------------------------------------------------------
$mode = (string)($_GET['mode'] ?? '');
$spec = (string)($_GET['spec'] ?? '');
$subj = strtoupper((string)($_GET['subj'] ?? ''));

$validModes = ['random', 'speciality', 'subject'];
if ($mode !== '' && !in_array($mode, $validModes, true)) redirect('start.php');
if ($mode === 'speciality' && $spec !== '' && !in_array($spec, $specs, true)) redirect('start.php?mode=speciality');
if ($mode === 'subject'    && $subj !== '' && !in_array($subj, $subjects, true)) redirect('start.php?mode=subject');

$step = 1;
if ($mode === 'random') $step = 3;
elseif ($mode === 'speciality') $step = $spec === '' ? 2 : 3;
elseif ($mode === 'subject')    $step = $subj === '' ? 2 : 3;

$pageTitle = 'Start a quiz';
$activeNav = 'practice';
require __DIR__ . '/includes/header.php';
?>

<?php /* ============================================================================ STEP 1 — pick mode */ ?>
<?php if ($step === 1): ?>

    <div style="max-width:760px;">
        <span class="pill pill--accent">Step 1 of 3</span>
        <h1 class="mt-2 mb-0">How would you like to practise?</h1>
        <p class="muted mt-2 mb-4" style="max-width:60ch;">
            <?= number_format($totalCount) ?> questions in the bank. Pick the angle that matches today's session.
        </p>
    </div>

    <div class="mode-pick">
        <a href="?mode=random" class="pick-tile">
            <div class="pick-tile__icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 7h4l3 4-3 4H3"/><path d="M21 7h-4l-3 4 3 4h4"/><path d="M3 17l4-10"/><path d="M21 17l-4-10"/></svg>
            </div>
            <div class="pick-tile__title">Random mix</div>
            <div class="pick-tile__hint">Drawn from every speciality and paper. Quick warm-up.</div>
        </a>

        <a href="?mode=speciality" class="pick-tile">
            <div class="pick-tile__icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2v4M12 18v4M2 12h4M18 12h4M5 5l3 3M16 16l3 3M5 19l3-3M16 8l3-3"/><circle cx="12" cy="12" r="3"/></svg>
            </div>
            <div class="pick-tile__title">By speciality</div>
            <div class="pick-tile__hint"><?= count($specs) ?> specialities. Drill one subject end-to-end.</div>
        </a>

        <a href="?mode=subject" class="pick-tile">
            <div class="pick-tile__icon">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 6h16M4 12h16M4 18h10"/></svg>
            </div>
            <div class="pick-tile__title">By subject</div>
            <div class="pick-tile__hint"><?= count($subjects) ?> subjects. Cross-speciality focus on Anatomy, Pathology…</div>
        </a>
    </div>

<?php /* ============================================================================ STEP 2 — pick entity */ ?>
<?php elseif ($step === 2 && $mode === 'speciality'): ?>

    <div class="crumbs">
        <a href="start.php">Practice</a><span class="sep">›</span>
        <span>By speciality</span>
    </div>
    <span class="pill pill--accent">Step 2 of 3</span>
    <h1 class="mt-2 mb-0">Pick a speciality.</h1>
    <p class="muted mt-2 mb-4">Each tile shows the number of available questions across both papers.</p>

    <div class="picker-grid picker-grid--3">
        <?php foreach ($specs as $s):
            $sCount = $specCount[$s] ?? 0;
            $subjs  = isset($matrix[$s]) ? array_keys($matrix[$s]) : [];
            usort($subjs, fn($a, $b) => ($matrix[$s][$b] ?? 0) - ($matrix[$s][$a] ?? 0));
        ?>
            <a href="?mode=speciality&amp;spec=<?= urlencode($s) ?>" class="pick-tile">
                <div class="pick-tile__head">
                    <span class="pick-tile__title"><?= e(mb_convert_case(mb_strtolower($s), MB_CASE_TITLE)) ?></span>
                </div>
                <div class="pick-tile__count"><?= number_format($sCount) ?><small>questions</small></div>
                <?php if ($subjs): ?>
                    <div class="pick-tile__hint">
                        <?php $i=0; foreach ($subjs as $sj): if ($i++ >= 4) { echo ' …'; break; } ?>
                            <?= e($sj) ?><?php if ($i < min(4, count($subjs))): ?> <span class="dot"></span><?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    </div>

<?php elseif ($step === 2 && $mode === 'subject'): ?>

    <div class="crumbs">
        <a href="start.php">Practice</a><span class="sep">›</span>
        <span>By subject</span>
    </div>
    <span class="pill pill--accent">Step 2 of 3</span>
    <h1 class="mt-2 mb-0">Pick a subject.</h1>
    <p class="muted mt-2 mb-4">Subjects span every speciality — useful when you want to drill one topic across the board.</p>

    <div class="picker-grid picker-grid--3">
        <?php foreach ($subjects as $s):
            $sCount = $subjCount[$s] ?? 0;
            $specsHere = isset($bySubjSpec[$s]) ? count($bySubjSpec[$s]) : 0;
        ?>
            <a href="?mode=subject&amp;subj=<?= urlencode($s) ?>" class="pick-tile">
                <div class="pick-tile__head">
                    <span class="pick-tile__title"><?= e(subject_label($s)) ?></span>
                    <span class="pick-tile__code"><?= e($s) ?></span>
                </div>
                <div class="pick-tile__count"><?= number_format($sCount) ?><small>questions</small></div>
                <div class="pick-tile__hint"><?= $specsHere ?> specialities</div>
            </a>
        <?php endforeach; ?>
    </div>

<?php /* ============================================================================ STEP 3 — configure */ ?>
<?php elseif ($step === 3): ?>

    <?php
        // Decide which axis is "fixed" and which is "narrow further"
        $primaryLabel = '';
        $primaryHint  = '';
        $available    = $totalCount;

        if ($mode === 'speciality') {
            $primaryLabel = mb_convert_case(mb_strtolower($spec), MB_CASE_TITLE);
            $primaryHint  = number_format($specCount[$spec] ?? 0) . ' questions in this speciality';
            $available    = $specCount[$spec] ?? 0;
        } elseif ($mode === 'subject') {
            $primaryLabel = subject_label($subj) . ' (' . $subj . ')';
            $primaryHint  = number_format($subjCount[$subj] ?? 0) . ' questions in this subject';
            $available    = $subjCount[$subj] ?? 0;
        } else {
            $primaryLabel = 'Random mix';
            $primaryHint  = number_format($totalCount) . ' questions across the whole bank';
        }
    ?>

    <div class="crumbs">
        <a href="start.php">Practice</a><span class="sep">›</span>
        <?php if ($mode === 'speciality'): ?>
            <a href="?mode=speciality">Speciality</a><span class="sep">›</span>
        <?php elseif ($mode === 'subject'): ?>
            <a href="?mode=subject">Subject</a><span class="sep">›</span>
        <?php endif; ?>
        <span><?= e($primaryLabel) ?></span>
    </div>

    <span class="pill pill--accent">Step 3 of 3</span>
    <h1 class="mt-2 mb-0"><?= e($primaryLabel) ?></h1>
    <p class="muted mt-2 mb-4"><?= e($primaryHint) ?>. Tighten the filter below or jump straight in.</p>

    <form method="post" data-once class="card stack-lg" style="padding:28px;">
        <?= csrf_field() ?>
        <input type="hidden" name="mode" value="<?= e($mode) ?>">
        <input type="hidden" name="speciality" value="<?= $mode === 'speciality' ? e($spec) : '' ?>" id="speciality-input">
        <input type="hidden" name="subject"    value="<?= $mode === 'subject' ? e($subj) : '' ?>" id="subject-input">
        <input type="hidden" name="paper_no"   value="0">
        <input type="hidden" name="count"      value="25">

        <?php /* Cross-axis chips: pick subject within the chosen speciality, OR speciality within the chosen subject */ ?>
        <?php if ($mode === 'speciality' && !empty($matrix[$spec])):
            $subjOptions = $matrix[$spec];
            arsort($subjOptions);
        ?>
            <section>
                <div class="uppercase tiny muted mb-3">Narrow to a subject (optional)</div>
                <div class="chips" data-chips data-target="subject">
                    <button type="button" class="chip is-on" data-value="">All subjects</button>
                    <?php foreach ($subjOptions as $sj => $cnt): if ($sj === 'NEW') continue; ?>
                        <button type="button" class="chip" data-value="<?= e($sj) ?>"
                                title="<?= number_format($cnt) ?> questions">
                            <?= e(subject_label($sj)) ?> <span class="muted" style="font-weight:500;">(<?= number_format($cnt) ?>)</span>
                        </button>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php elseif ($mode === 'subject' && !empty($bySubjSpec[$subj])):
            $specOptions = $bySubjSpec[$subj];
            arsort($specOptions);
        ?>
            <section>
                <div class="uppercase tiny muted mb-3">Narrow to a speciality (optional)</div>
                <div class="chips" data-chips data-target="speciality">
                    <button type="button" class="chip is-on" data-value="">All specialities</button>
                    <?php foreach ($specOptions as $sp => $cnt): ?>
                        <button type="button" class="chip" data-value="<?= e($sp) ?>"
                                title="<?= number_format($cnt) ?> questions">
                            <?= e(mb_convert_case(mb_strtolower($sp), MB_CASE_TITLE)) ?>
                            <span class="muted" style="font-weight:500;">(<?= number_format($cnt) ?>)</span>
                        </button>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>

        <section>
            <div class="uppercase tiny muted mb-3">Paper</div>
            <div class="chips" data-chips data-target="paper_no">
                <button type="button" class="chip is-on" data-value="0">Any paper</button>
                <?php foreach ($papers as $p): ?>
                    <button type="button" class="chip" data-value="<?= $p ?>">Paper <?= $p ?></button>
                <?php endforeach; ?>
            </div>
        </section>

        <section>
            <div class="uppercase tiny muted mb-3">Number of questions</div>
            <div class="chips" data-chips data-target="count">
                <?php foreach ($counts as $c): ?>
                    <button type="button" class="chip <?= $c===25?'is-on':'' ?>" data-value="<?= $c ?>"
                            <?= $c > $available ? 'disabled style="opacity:.4;cursor:not-allowed;"' : '' ?>>
                        <?= $c ?>
                    </button>
                <?php endforeach; ?>
            </div>
            <div class="field__hint"><?= number_format($available) ?> questions available with the current filter.</div>
        </section>

        <div class="row" style="justify-content:space-between;align-items:center;gap:10px;">
            <a href="<?= $mode === 'random' ? 'start.php' : '?mode=' . e($mode) ?>" class="btn btn--ghost">← Back</a>
            <button type="submit" class="btn btn--primary btn--lg">Begin quiz →</button>
        </div>
    </form>

<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>
