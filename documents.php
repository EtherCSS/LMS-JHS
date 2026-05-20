<?php
declare(strict_types=1);
require_once __DIR__ . '/config/app.php';
require_role(['admin', 'teacher']);
$pageTitle = 'Documents';
$user = current_user();
ensure_upload_dirs();

$learnerId = (int) ($_GET['learner_id'] ?? 0);

if (is_post()) {
    $action = $_POST['action'] ?? '';

    if ($action === 'upload_document') {
        $learner_id = (int) ($_POST['learner_id'] ?? 0);
        $document_type = strtoupper(trim($_POST['document_type'] ?? ''));

        if (!in_array($document_type, ['SF9', 'SF10', 'BIRTH'], true)) {
            set_flash('error', 'Invalid document type.');
            redirect('documents.php');
        }

        $stmt = $pdo->prepare('SELECT * FROM learners WHERE id = :id' . ($user['role'] === 'teacher' ? ' AND adviser_id = :adviser_id' : ''));
        $params = ['id' => $learner_id];
        if ($user['role'] === 'teacher') {
            $params['adviser_id'] = $user['id'];
        }
        $stmt->execute($params);
        $learner = $stmt->fetch();

        if (!$learner) {
            set_flash('error', 'Learner not found or not allowed.');
            redirect('documents.php');
        }

        [$valid, $message] = validate_pdf_upload($_FILES['pdf_file'] ?? []);
        if (!$valid) {
            set_flash('error', $message);
            redirect('documents.php?learner_id=' . $learner_id);
        }

        $folder = get_upload_folder($document_type);
        $filename = get_upload_filename($learner['lrn'], $document_type);
        $relativePath = 'uploads/' . $folder . '/' . $filename;
        $absolutePath = __DIR__ . '/' . $relativePath;

        if (!move_uploaded_file($_FILES['pdf_file']['tmp_name'], $absolutePath)) {
            set_flash('error', 'Failed to upload PDF file.');
            redirect('documents.php?learner_id=' . $learner_id);
        }

        $stmt = $pdo->prepare('SELECT id FROM documents WHERE learner_id = :learner_id AND document_type = :document_type LIMIT 1');
        $stmt->execute(['learner_id' => $learner_id, 'document_type' => $document_type]);
        $existing = $stmt->fetch();

        if ($existing) {
            $stmt = $pdo->prepare("
                UPDATE documents
                SET file_name = :file_name,
                    file_path = :file_path,
                    uploaded_by = :uploaded_by,
                    uploaded_at = NOW()
                WHERE id = :id
            ");
            $stmt->execute([
                'file_name' => $filename,
                'file_path' => $relativePath,
                'uploaded_by' => $user['id'],
                'id' => $existing['id'],
            ]);
            set_flash('success', $document_type . ' replaced successfully.');
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO documents (learner_id, document_type, file_name, file_path, uploaded_by, uploaded_at)
                VALUES (:learner_id, :document_type, :file_name, :file_path, :uploaded_by, NOW())
            ");
            $stmt->execute([
                'learner_id' => $learner_id,
                'document_type' => $document_type,
                'file_name' => $filename,
                'file_path' => $relativePath,
                'uploaded_by' => $user['id'],
            ]);
            set_flash('success', $document_type . ' uploaded successfully.');
        }

        redirect('documents.php?learner_id=' . $learner_id);
    }
}

$learnerScopeSql = $user['role'] === 'teacher' ? ' WHERE l.adviser_id = :adviser_id ' : '';
$learnerStmt = $pdo->prepare("
    SELECT l.id, l.lrn, l.full_name, l.grade_level, s.section_name
    FROM learners l
    LEFT JOIN sections s ON s.id = l.section_id
    $learnerScopeSql
    ORDER BY l.grade_level, s.section_name, l.full_name
");
if ($user['role'] === 'teacher') {
    $learnerStmt->execute(['adviser_id' => $user['id']]);
} else {
    $learnerStmt->execute();
}
$learners = $learnerStmt->fetchAll();

$documents = [];
if ($learnerId > 0) {
    $stmt = $pdo->prepare("
        SELECT d.*, l.full_name, l.lrn, u.full_name AS uploader_name
        FROM documents d
        INNER JOIN learners l ON l.id = d.learner_id
        LEFT JOIN users u ON u.id = d.uploaded_by
        WHERE d.learner_id = :learner_id" . ($user['role'] === 'teacher' ? " AND l.adviser_id = :adviser_id" : "") . "
        ORDER BY d.document_type
    ");
    $params = ['learner_id' => $learnerId];
    if ($user['role'] === 'teacher') {
        $params['adviser_id'] = $user['id'];
    }
    $stmt->execute($params);
    $documents = $stmt->fetchAll();
}

$allDocumentsStmt = $pdo->prepare("
    SELECT d.*, l.full_name, l.lrn, s.section_name, u.full_name AS uploader_name
    FROM documents d
    INNER JOIN learners l ON l.id = d.learner_id
    LEFT JOIN sections s ON s.id = l.section_id
    LEFT JOIN users u ON u.id = d.uploaded_by
    " . ($user['role'] === 'teacher' ? "WHERE l.adviser_id = :adviser_id" : "") . "
    ORDER BY d.uploaded_at DESC
    LIMIT 50
");
if ($user['role'] === 'teacher') {
    $allDocumentsStmt->execute(['adviser_id' => $user['id']]);
} else {
    $allDocumentsStmt->execute();
}
$allDocuments = $allDocumentsStmt->fetchAll();

include __DIR__ . '/includes/header.php';
?>
<section class="panel">
    <div class="panel-head"><h3>Upload Learner Documents</h3></div>
    <form method="POST" enctype="multipart/form-data" class="grid-form two-col">
        <input type="hidden" name="action" value="upload_document">
        <div class="form-group">
            <label>Learner</label>
            <select name="learner_id" required>
                <option value="">Select learner</option>
                <?php foreach ($learners as $learner): ?>
                    <option value="<?= (int)$learner['id'] ?>" <?= $learnerId === (int)$learner['id'] ? 'selected' : '' ?>>
                        <?= e($learner['lrn'] . ' - ' . $learner['full_name'] . ' (' . $learner['section_name'] . ')') ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Document Type</label>
            <select name="document_type" required>
                <option value="">Select document type</option>
                <option value="SF9">SF9</option>
                <option value="SF10">SF10</option>
                <option value="BIRTH">Live Birth Certificate</option>
            </select>
        </div>
        <div class="form-group span-2">
            <label>PDF File</label>
            <input type="file" name="pdf_file" accept="application/pdf" required>
        </div>
        <div class="form-group span-2">
            <button class="btn btn-primary" type="submit">Upload / Replace PDF</button>
        </div>
    </form>
</section>

<?php if ($learnerId > 0): ?>
<section class="panel">
    <div class="panel-head"><h3>Selected Learner Documents</h3></div>
    <div class="doc-grid">
        <?php foreach (['SF9', 'SF10', 'BIRTH'] as $docType): ?>
            <?php
                $found = null;
                foreach ($documents as $doc) {
                    if ($doc['document_type'] === $docType) {
                        $found = $doc;
                        break;
                    }
                }
            ?>
            <div class="doc-card">
                <h4><?= $docType === 'BIRTH' ? 'Live Birth' : $docType ?></h4>
                <?php if ($found): ?>
                    <p><strong>File:</strong> <?= e($found['file_name']) ?></p>
                    <p><strong>Uploaded:</strong> <?= e($found['uploaded_at']) ?></p>
                    <p><strong>By:</strong> <?= e($found['uploader_name'] ?? 'System') ?></p>
                    <div class="doc-actions">
                        <a class="btn btn-light btn-sm" target="_blank" href="<?= e(base_url($found['file_path'])) ?>">Preview</a>
                        <a class="btn btn-secondary btn-sm" download href="<?= e(base_url($found['file_path'])) ?>">Download</a>
                    </div>
                <?php else: ?>
                    <p class="muted">No file uploaded yet.</p>
                    <?= status_badge(false) ?>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<section class="panel">
    <div class="panel-head"><h3>Recent Uploaded Documents</h3></div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Learner</th>
                    <th>LRN</th>
                    <th>Section</th>
                    <th>Type</th>
                    <th>File</th>
                    <th>Uploaded By</th>
                    <th>Date</th>
                    <th>Open</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($allDocuments as $doc): ?>
                    <tr>
                        <td><?= e($doc['full_name']) ?></td>
                        <td><?= e($doc['lrn']) ?></td>
                        <td><?= e($doc['section_name'] ?? '—') ?></td>
                        <td><?= e($doc['document_type']) ?></td>
                        <td><?= e($doc['file_name']) ?></td>
                        <td><?= e($doc['uploader_name'] ?? 'System') ?></td>
                        <td><?= e($doc['uploaded_at']) ?></td>
                        <td><a class="btn btn-sm btn-light" target="_blank" href="<?= e(base_url($doc['file_path'])) ?>">Preview</a></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$allDocuments): ?>
                    <tr><td colspan="8" class="empty-state">No uploaded documents yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
