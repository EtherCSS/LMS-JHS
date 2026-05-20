<?php
declare(strict_types=1);
require_once __DIR__ . '/config/app.php';
require_role(['admin']);
$pageTitle = 'Reports';

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $stmt = $pdo->query("
        SELECT l.lrn, l.full_name, l.grade_level, s.section_name, u.full_name AS adviser_name, l.school_year,
               MAX(CASE WHEN d.document_type = 'SF9' THEN 1 ELSE 0 END) AS has_sf9,
               MAX(CASE WHEN d.document_type = 'SF10' THEN 1 ELSE 0 END) AS has_sf10,
               MAX(CASE WHEN d.document_type = 'BIRTH' THEN 1 ELSE 0 END) AS has_birth
        FROM learners l
        LEFT JOIN sections s ON s.id = l.section_id
        LEFT JOIN users u ON u.id = l.adviser_id
        LEFT JOIN documents d ON d.learner_id = l.id
        GROUP BY l.id
        ORDER BY l.grade_level, s.section_name, l.full_name
    ");
    $rows = $stmt->fetchAll();

    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="learner_report.csv"');

    $out = fopen('php://output', 'w');
    fputcsv($out, ['LRN', 'Full Name', 'Grade', 'Section', 'Adviser', 'School Year', 'SF9', 'SF10', 'Birth', 'Complete']);
    foreach ($rows as $row) {
        $complete = ((int)$row['has_sf9'] && (int)$row['has_sf10'] && (int)$row['has_birth']) ? 'Yes' : 'No';
        fputcsv($out, [
            $row['lrn'], $row['full_name'], $row['grade_level'], $row['section_name'], $row['adviser_name'], $row['school_year'],
            $row['has_sf9'] ? 'Yes' : 'No',
            $row['has_sf10'] ? 'Yes' : 'No',
            $row['has_birth'] ? 'Yes' : 'No',
            $complete
        ]);
    }
    fclose($out);
    exit;
}

$summary = [
    'complete' => (int) $pdo->query("
        SELECT COUNT(*)
        FROM (
            SELECT l.id,
                MAX(CASE WHEN d.document_type = 'SF9' THEN 1 ELSE 0 END) AS sf9,
                MAX(CASE WHEN d.document_type = 'SF10' THEN 1 ELSE 0 END) AS sf10,
                MAX(CASE WHEN d.document_type = 'BIRTH' THEN 1 ELSE 0 END) AS birth_doc
            FROM learners l
            LEFT JOIN documents d ON d.learner_id = l.id
            GROUP BY l.id
        ) t
        WHERE sf9 = 1 AND sf10 = 1 AND birth_doc = 1
    ")->fetchColumn(),
    'incomplete' => (int) $pdo->query("
        SELECT COUNT(*)
        FROM (
            SELECT l.id,
                MAX(CASE WHEN d.document_type = 'SF9' THEN 1 ELSE 0 END) AS sf9,
                MAX(CASE WHEN d.document_type = 'SF10' THEN 1 ELSE 0 END) AS sf10,
                MAX(CASE WHEN d.document_type = 'BIRTH' THEN 1 ELSE 0 END) AS birth_doc
            FROM learners l
            LEFT JOIN documents d ON d.learner_id = l.id
            GROUP BY l.id
        ) t
        WHERE sf9 = 0 OR sf10 = 0 OR birth_doc = 0
    ")->fetchColumn()
];

$gradeRows = $pdo->query('SELECT grade_level, COUNT(*) AS total FROM learners GROUP BY grade_level ORDER BY grade_level')->fetchAll();

include __DIR__ . '/includes/header.php';
?>
<section class="card-grid two">
    <div class="stat-card green">
        <span>Complete Records</span>
        <h3><?= $summary['complete'] ?></h3>
        <p>Learners with complete PDF documents</p>
    </div>
    <div class="stat-card orange">
        <span>Incomplete Records</span>
        <h3><?= $summary['incomplete'] ?></h3>
        <p>Learners still missing at least one document</p>
    </div>
</section>

<section class="split-grid">
    <div class="panel">
        <div class="panel-head">
            <h3>Grade Enrollment Chart</h3>
            <a class="btn btn-primary" href="<?= e(base_url('reports.php?export=csv')) ?>">Export CSV</a>
        </div>
        <canvas id="reportChart" height="220"></canvas>
    </div>
    <div class="panel">
        <div class="panel-head"><h3>Quick Notes</h3></div>
        <ul class="bullet-list">
            <li>Use the CSV export for school summary and manual consolidation.</li>
            <li>Document completeness can be monitored in Learners and Documents pages.</li>
            <li>The system is ready for extension to PDF report generation later.</li>
        </ul>
    </div>
</section>
<script>
window.reportChartLabels = <?= json_encode(array_map(fn($row) => 'Grade ' . $row['grade_level'], $gradeRows)) ?>;
window.reportChartData = <?= json_encode(array_map(fn($row) => (int) $row['total'], $gradeRows)) ?>;
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
