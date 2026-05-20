<?php
declare(strict_types=1);
require_once __DIR__ . '/config/app.php';
require_role(['admin', 'teacher']);
$pageTitle = 'Sections';
$user = current_user();

if (is_post()) {
    $action = $_POST['action'] ?? '';

    if ($action === 'save_section' && $user['role'] === 'admin') {
        $id = (int) ($_POST['id'] ?? 0);
        $section_name = trim($_POST['section_name'] ?? '');
        $grade_level = (int) ($_POST['grade_level'] ?? 0);
        $adviser_id = (int) ($_POST['adviser_id'] ?? 0);

        if ($section_name === '' || $grade_level < 7 || $grade_level > 10 || $adviser_id <= 0) {
            set_flash('error', 'Please complete the section details.');
            redirect('sections.php');
        }

        try {
            if ($id > 0) {
                $stmt = $pdo->prepare('UPDATE sections SET section_name = :section_name, grade_level = :grade_level, adviser_id = :adviser_id WHERE id = :id');
                $stmt->execute(compact('section_name', 'grade_level', 'adviser_id', 'id'));
                set_flash('success', 'Section updated successfully.');
            } else {
                $stmt = $pdo->prepare('INSERT INTO sections (section_name, grade_level, adviser_id) VALUES (:section_name, :grade_level, :adviser_id)');
                $stmt->execute(compact('section_name', 'grade_level', 'adviser_id'));
                set_flash('success', 'Section added successfully.');
            }
        } catch (PDOException $e) {
            set_flash('error', 'Unable to save section.');
        }
        redirect('sections.php');
    }

    if ($action === 'delete_section' && $user['role'] === 'admin') {
        $id = (int) ($_POST['id'] ?? 0);
        $stmt = $pdo->prepare('DELETE FROM sections WHERE id = :id');
        $stmt->execute(['id' => $id]);
        set_flash('success', 'Section deleted successfully.');
        redirect('sections.php');
    }
}

$teachers = $pdo->query("SELECT id, full_name FROM users WHERE role = 'teacher' ORDER BY full_name")->fetchAll();

if ($user['role'] === 'admin') {
    $sections = $pdo->query("
        SELECT s.*, u.full_name AS adviser_name,
               (SELECT COUNT(*) FROM learners l WHERE l.section_id = s.id) AS learner_count
        FROM sections s
        LEFT JOIN users u ON u.id = s.adviser_id
        ORDER BY s.grade_level, s.section_name
    ")->fetchAll();
} else {
    $stmt = $pdo->prepare("
        SELECT s.*, u.full_name AS adviser_name,
               (SELECT COUNT(*) FROM learners l WHERE l.section_id = s.id) AS learner_count
        FROM sections s
        LEFT JOIN users u ON u.id = s.adviser_id
        WHERE s.adviser_id = :adviser_id
        ORDER BY s.grade_level, s.section_name
    ");
    $stmt->execute(['adviser_id' => $user['id']]);
    $sections = $stmt->fetchAll();
}

$editSection = null;
if (isset($_GET['edit']) && $user['role'] === 'admin') {
    $editId = (int) $_GET['edit'];
    foreach ($sections as $sec) {
        if ((int)$sec['id'] === $editId) {
            $editSection = $sec;
            break;
        }
    }
}

include __DIR__ . '/includes/header.php';
?>
<?php if ($user['role'] === 'admin'): ?>
<section class="panel">
    <div class="panel-head"><h3><?= $editSection ? 'Edit Section' : 'Add Section' ?></h3></div>
    <form method="POST" class="grid-form two-col">
        <input type="hidden" name="action" value="save_section">
        <input type="hidden" name="id" value="<?= e($editSection['id'] ?? '0') ?>">
        <div class="form-group">
            <label>Section Name</label>
            <input type="text" name="section_name" required value="<?= e($editSection['section_name'] ?? '') ?>">
        </div>
        <div class="form-group">
            <label>Grade Level</label>
            <select name="grade_level" required>
                <option value="">Select grade</option>
                <?php for ($g = 7; $g <= 10; $g++): ?>
                    <option value="<?= $g ?>" <?= (string)($editSection['grade_level'] ?? '') === (string)$g ? 'selected' : '' ?>>Grade <?= $g ?></option>
                <?php endfor; ?>
            </select>
        </div>
        <div class="form-group span-2">
            <label>Teacher Adviser</label>
            <select name="adviser_id" required>
                <option value="">Select adviser</option>
                <?php foreach ($teachers as $teacher): ?>
                    <option value="<?= (int)$teacher['id'] ?>" <?= (string)($editSection['adviser_id'] ?? '') === (string)$teacher['id'] ? 'selected' : '' ?>><?= e($teacher['full_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group span-2">
            <button class="btn btn-primary" type="submit"><?= $editSection ? 'Update Section' : 'Save Section' ?></button>
        </div>
    </form>
</section>
<?php endif; ?>

<section class="panel">
    <div class="panel-head"><h3><?= $user['role'] === 'admin' ? 'Section Master List' : 'My Assigned Sections' ?></h3></div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Grade</th>
                    <th>Section</th>
                    <th>Adviser</th>
                    <th>Learners</th>
                    <?php if ($user['role'] === 'admin'): ?><th>Action</th><?php endif; ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($sections as $sec): ?>
                    <tr>
                        <td><?= e((string)$sec['grade_level']) ?></td>
                        <td><?= e($sec['section_name']) ?></td>
                        <td><?= e($sec['adviser_name'] ?? '—') ?></td>
                        <td><?= e((string)$sec['learner_count']) ?></td>
                        <?php if ($user['role'] === 'admin'): ?>
                            <td class="actions">
                                <a href="<?= e(base_url('sections.php?edit=' . $sec['id'])) ?>" class="btn btn-sm btn-light">Edit</a>
                                <form method="POST" onsubmit="return confirm('Delete this section?');">
                                    <input type="hidden" name="action" value="delete_section">
                                    <input type="hidden" name="id" value="<?= (int)$sec['id'] ?>">
                                    <button class="btn btn-sm btn-danger" type="submit">Delete</button>
                                </form>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$sections): ?>
                    <tr><td colspan="<?= $user['role'] === 'admin' ? '5' : '4' ?>" class="empty-state">No sections found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
