<?php
declare(strict_types=1);
require_once __DIR__ . '/config/app.php';
require_login();

$user = current_user();
$pageTitle = 'Dashboard';

if ($user['role'] === 'admin') {
    $stats = [
        'learners' => (int) $pdo->query('SELECT COUNT(*) FROM learners')->fetchColumn(),
        'teachers' => (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'teacher'")->fetchColumn(),
        'sections' => (int) $pdo->query('SELECT COUNT(*) FROM sections')->fetchColumn(),
        'documents' => (int) $pdo->query('SELECT COUNT(*) FROM documents')->fetchColumn(),
    ];

    $gradeData = $pdo->query('SELECT grade_level, COUNT(*) AS total FROM learners GROUP BY grade_level ORDER BY grade_level')->fetchAll();
    $recentLearners = $pdo->query("
        SELECT l.*, s.section_name, u.full_name AS adviser_name
        FROM learners l
        LEFT JOIN sections s ON s.id = l.section_id
        LEFT JOIN users u ON u.id = l.adviser_id
        ORDER BY l.id DESC
        LIMIT 6
    ")->fetchAll();
} else {
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM learners WHERE adviser_id = :adviser_id');
    $stmt->execute(['adviser_id' => $user['id']]);
    $assignedLearners = (int) $stmt->fetchColumn();

    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM documents d
        INNER JOIN learners l ON l.id = d.learner_id
        WHERE l.adviser_id = :adviser_id
    ");
    $stmt->execute(['adviser_id' => $user['id']]);
    $uploadedDocs = (int) $stmt->fetchColumn();

    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM (
            SELECT l.id,
                   SUM(CASE WHEN d.document_type = 'SF9' THEN 1 ELSE 0 END) AS sf9,
                   SUM(CASE WHEN d.document_type = 'SF10' THEN 1 ELSE 0 END) AS sf10,
                   SUM(CASE WHEN d.document_type = 'BIRTH' THEN 1 ELSE 0 END) AS birth_doc
            FROM learners l
            LEFT JOIN documents d ON d.learner_id = l.id
            WHERE l.adviser_id = :adviser_id
            GROUP BY l.id
        ) x
        WHERE sf9 = 0 OR sf10 = 0 OR birth_doc = 0
    ");
    $stmt->execute(['adviser_id' => $user['id']]);
    $missingCount = (int) $stmt->fetchColumn();

    $stmt = $pdo->prepare("
        SELECT l.*, s.section_name
        FROM learners l
        LEFT JOIN sections s ON s.id = l.section_id
        WHERE l.adviser_id = :adviser_id
        ORDER BY l.id DESC
        LIMIT 8
    ");
    $stmt->execute(['adviser_id' => $user['id']]);
    $recentLearners = $stmt->fetchAll();
}

include __DIR__ . '/includes/header.php';
?>
<?php if ($user['role'] === 'admin'): ?>
    <section class="hero-banner">
        <div>
            <span class="small-label">JUNIOR HIGH LMS</span>
            <h2>Fast learner monitoring. Clean school view.</h2>
            <p>Centralized document and learner record management for Grade 7 to 10.</p>
        </div>
    </section>

    <section class="card-grid four">
        <div class="stat-card blue">
            <span>Total Learners</span>
            <h3><?= $stats['learners'] ?></h3>
            <p>Registered learner profiles</p>
        </div>
        <div class="stat-card cyan">
            <span>Total Teachers</span>
            <h3><?= $stats['teachers'] ?></h3>
            <p>Teacher advisers</p>
        </div>
        <div class="stat-card orange">
            <span>Total Sections</span>
            <h3><?= $stats['sections'] ?></h3>
            <p>Active class sections</p>
        </div>
        <div class="stat-card green">
            <span>Total Documents</span>
            <h3><?= $stats['documents'] ?></h3>
            <p>Uploaded PDF records</p>
        </div>
    </section>

    <section class="split-grid">
        <div class="panel">
            <div class="panel-head">
                <h3>Recent Learners</h3>
                <a href="<?= e(base_url('learners.php')) ?>" class="btn btn-light">Open</a>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                    <tr>
                        <th>LRN</th>
                        <th>Name</th>
                        <th>Grade</th>
                        <th>Section</th>
                        <th>Adviser</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($recentLearners as $learner): ?>
                        <tr>
                            <td><?= e($learner['lrn']) ?></td>
                            <td><?= e($learner['full_name']) ?></td>
                            <td><?= e((string) $learner['grade_level']) ?></td>
                            <td><?= e($learner['section_name'] ?? '—') ?></td>
                            <td><?= e($learner['adviser_name'] ?? '—') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="panel">
            <div class="panel-head"><h3>Grade Distribution</h3></div>
            <canvas id="gradeChart" height="230"></canvas>
        </div>
    </section>
    <script>
        window.dashboardGradeLabels = <?= json_encode(array_map(fn($row) => 'Grade ' . $row['grade_level'], $gradeData)) ?>;
        window.dashboardGradeData = <?= json_encode(array_map(fn($row) => (int) $row['total'], $gradeData)) ?>;
    </script>
<?php else: ?>
    <section class="hero-banner">
        <div>
            <span class="small-label">TEACHER ADVISER</span>
            <h2>Your section records in one place.</h2>
            <p>Manage learner profiles, upload required PDFs, and monitor missing documents.</p>
        </div>
    </section>

    <section class="card-grid three">
        <div class="stat-card blue">
            <span>Assigned Learners</span>
            <h3><?= $assignedLearners ?></h3>
            <p>Within your advisory class</p>
        </div>
        <div class="stat-card green">
            <span>Uploaded Documents</span>
            <h3><?= $uploadedDocs ?></h3>
            <p>PDF records stored</p>
        </div>
        <div class="stat-card orange">
            <span>Missing Tracker</span>
            <h3><?= $missingCount ?></h3>
            <p>Learners with incomplete documents</p>
        </div>
    </section>

    <section class="panel">
        <div class="panel-head">
            <h3>Assigned Learners</h3>
            <a href="<?= e(base_url('learners.php')) ?>" class="btn btn-light">Manage</a>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                <tr>
                    <th>LRN</th>
                    <th>Name</th>
                    <th>Grade</th>
                    <th>Section</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($recentLearners as $learner): ?>
                    <tr>
                        <td><?= e($learner['lrn']) ?></td>
                        <td><?= e($learner['full_name']) ?></td>
                        <td><?= e((string) $learner['grade_level']) ?></td>
                        <td><?= e($learner['section_name'] ?? '—') ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endif; ?>
<?php include __DIR__ . '/includes/footer.php'; ?>
