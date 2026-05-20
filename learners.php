<?php
declare(strict_types=1);
require_once __DIR__ . '/config/app.php';
require_login();

$user = current_user();
$pageTitle = 'Learners';

if ($user['role'] === 'teacher') {
    require_role(['teacher', 'admin']);
} else {
    require_role(['admin', 'teacher']);
}

$search = trim($_GET['search'] ?? '');
$grade = trim($_GET['grade'] ?? '');
$section = trim($_GET['section'] ?? '');
$adviser = trim($_GET['adviser'] ?? '');

if (is_post()) {
    $action = $_POST['action'] ?? '';

    if ($action === 'save_learner') {
        $id = (int) ($_POST['id'] ?? 0);
        $lrn = trim($_POST['lrn'] ?? '');
        $full_name = trim($_POST['full_name'] ?? '');
        $gender = trim($_POST['gender'] ?? '');
        $birthdate = trim($_POST['birthdate'] ?? '');
        $grade_level = (int) ($_POST['grade_level'] ?? 0);
        $section_id = (int) ($_POST['section_id'] ?? 0);
        $adviser_id = (int) ($_POST['adviser_id'] ?? 0);
        $school_year = trim($_POST['school_year'] ?? '');
        $address = trim($_POST['address'] ?? '');
        $parent_guardian = trim($_POST['parent_guardian'] ?? '');
        $contact_number = trim($_POST['contact_number'] ?? '');

        if ($user['role'] === 'teacher') {
            $adviser_id = (int) $user['id'];
            $stmt = $pdo->prepare('SELECT id FROM sections WHERE id = :id AND adviser_id = :adviser_id LIMIT 1');
            $stmt->execute(['id' => $section_id, 'adviser_id' => $user['id']]);
            if (!$stmt->fetch()) {
                set_flash('error', 'You can only assign learners to your own section.');
                redirect('learners.php');
            }
        }

        if ($lrn === '' || $full_name === '' || $grade_level < 7 || $grade_level > 10 || $section_id <= 0 || $adviser_id <= 0) {
            set_flash('error', 'Please fill in the required learner fields.');
            redirect('learners.php');
        }

        try {
            if ($id > 0) {
                $stmt = $pdo->prepare("
                    UPDATE learners
                    SET lrn = :lrn,
                        full_name = :full_name,
                        gender = :gender,
                        birthdate = :birthdate,
                        grade_level = :grade_level,
                        section_id = :section_id,
                        adviser_id = :adviser_id,
                        school_year = :school_year,
                        address = :address,
                        parent_guardian = :parent_guardian,
                        contact_number = :contact_number
                    WHERE id = :id
                ");
                $stmt->execute(compact('lrn', 'full_name', 'gender', 'birthdate', 'grade_level', 'section_id', 'adviser_id', 'school_year', 'address', 'parent_guardian', 'contact_number', 'id'));
                set_flash('success', 'Learner record updated successfully.');
            } else {
                $stmt = $pdo->prepare("
                    INSERT INTO learners (lrn, full_name, gender, birthdate, grade_level, section_id, adviser_id, school_year, address, parent_guardian, contact_number)
                    VALUES (:lrn, :full_name, :gender, :birthdate, :grade_level, :section_id, :adviser_id, :school_year, :address, :parent_guardian, :contact_number)
                ");
                $stmt->execute(compact('lrn', 'full_name', 'gender', 'birthdate', 'grade_level', 'section_id', 'adviser_id', 'school_year', 'address', 'parent_guardian', 'contact_number'));
                set_flash('success', 'Learner added successfully.');
            }
        } catch (PDOException $e) {
            set_flash('error', 'Unable to save learner. LRN may already exist.');
        }

        redirect('learners.php');
    }

    if ($action === 'delete_learner') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            if ($user['role'] === 'teacher') {
                $stmt = $pdo->prepare('DELETE FROM learners WHERE id = :id AND adviser_id = :adviser_id');
                $stmt->execute(['id' => $id, 'adviser_id' => $user['id']]);
            } else {
                $stmt = $pdo->prepare('DELETE FROM learners WHERE id = :id');
                $stmt->execute(['id' => $id]);
            }
            set_flash('success', 'Learner deleted successfully.');
        }
        redirect('learners.php');
    }
}

$sectionsQuery = $user['role'] === 'teacher'
    ? $pdo->prepare('SELECT * FROM sections WHERE adviser_id = :adviser_id ORDER BY grade_level, section_name')
    : $pdo->prepare('SELECT * FROM sections ORDER BY grade_level, section_name');
if ($user['role'] === 'teacher') {
    $sectionsQuery->execute(['adviser_id' => $user['id']]);
} else {
    $sectionsQuery->execute();
}
$sections = $sectionsQuery->fetchAll();

$teachers = $pdo->query("SELECT id, full_name FROM users WHERE role = 'teacher' ORDER BY full_name")->fetchAll();

$params = [];
$where = [];

if ($user['role'] === 'teacher') {
    $where[] = 'l.adviser_id = :scope_adviser_id';
    $params['scope_adviser_id'] = $user['id'];
}
if ($search !== '') {
    $where[] = '(l.full_name LIKE :search OR l.lrn LIKE :search OR s.section_name LIKE :search)';
    $params['search'] = '%' . $search . '%';
}
if ($grade !== '') {
    $where[] = 'l.grade_level = :grade';
    $params['grade'] = $grade;
}
if ($section !== '') {
    $where[] = 'l.section_id = :section';
    $params['section'] = $section;
}
if ($adviser !== '' && $user['role'] === 'admin') {
    $where[] = 'l.adviser_id = :adviser';
    $params['adviser'] = $adviser;
}

$sql = "
    SELECT l.*, s.section_name, u.full_name AS adviser_name,
           MAX(CASE WHEN d.document_type = 'SF9' THEN 1 ELSE 0 END) AS has_sf9,
           MAX(CASE WHEN d.document_type = 'SF10' THEN 1 ELSE 0 END) AS has_sf10,
           MAX(CASE WHEN d.document_type = 'BIRTH' THEN 1 ELSE 0 END) AS has_birth
    FROM learners l
    LEFT JOIN sections s ON s.id = l.section_id
    LEFT JOIN users u ON u.id = l.adviser_id
    LEFT JOIN documents d ON d.learner_id = l.id
";
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' GROUP BY l.id ORDER BY l.grade_level, s.section_name, l.full_name';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$learners = $stmt->fetchAll();

$editLearner = null;
if (isset($_GET['edit'])) {
    $editId = (int) $_GET['edit'];
    foreach ($learners as $item) {
        if ((int) $item['id'] === $editId) {
            $editLearner = $item;
            break;
        }
    }
}

include __DIR__ . '/includes/header.php';
?>
<section class="panel">
    <div class="panel-head">
        <h3><?= $editLearner ? 'Edit Learner' : 'Add Learner' ?></h3>
    </div>

    <form method="POST" class="grid-form">
        <input type="hidden" name="action" value="save_learner">
        <input type="hidden" name="id" value="<?= e($editLearner['id'] ?? '0') ?>">

        <div class="form-group">
            <label>LRN</label>
            <input type="text" name="lrn" maxlength="12" required value="<?= e($editLearner['lrn'] ?? '') ?>">
        </div>
        <div class="form-group">
            <label>Full Name</label>
            <input type="text" name="full_name" required value="<?= e($editLearner['full_name'] ?? '') ?>">
        </div>
        <div class="form-group">
            <label>Gender</label>
            <select name="gender" required>
                <option value="">Select gender</option>
                <?php foreach (['Male', 'Female'] as $g): ?>
                    <option value="<?= e($g) ?>" <?= ($editLearner['gender'] ?? '') === $g ? 'selected' : '' ?>><?= e($g) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Birthdate</label>
            <input type="date" name="birthdate" value="<?= e($editLearner['birthdate'] ?? '') ?>">
        </div>
        <div class="form-group">
            <label>Grade Level</label>
            <select name="grade_level" required>
                <option value="">Select grade</option>
                <?php for ($g = 7; $g <= 10; $g++): ?>
                    <option value="<?= $g ?>" <?= (string) ($editLearner['grade_level'] ?? '') === (string) $g ? 'selected' : '' ?>>Grade <?= $g ?></option>
                <?php endfor; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Section</label>
            <select name="section_id" required>
                <option value="">Select section</option>
                <?php foreach ($sections as $sec): ?>
                    <option value="<?= (int) $sec['id'] ?>" <?= (string) ($editLearner['section_id'] ?? '') === (string) $sec['id'] ? 'selected' : '' ?>>
                        <?= e('Grade ' . $sec['grade_level'] . ' - ' . $sec['section_name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label>Adviser</label>
            <?php if ($user['role'] === 'admin'): ?>
                <select name="adviser_id" required>
                    <option value="">Select adviser</option>
                    <?php foreach ($teachers as $teacher): ?>
                        <option value="<?= (int) $teacher['id'] ?>" <?= (string) ($editLearner['adviser_id'] ?? '') === (string) $teacher['id'] ? 'selected' : '' ?>>
                            <?= e($teacher['full_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            <?php else: ?>
                <input type="text" value="<?= e($user['full_name']) ?>" readonly>
                <input type="hidden" name="adviser_id" value="<?= (int) $user['id'] ?>">
            <?php endif; ?>
        </div>
        <div class="form-group">
            <label>School Year</label>
            <input type="text" name="school_year" placeholder="2025-2026" value="<?= e($editLearner['school_year'] ?? '') ?>">
        </div>
        <div class="form-group span-2">
            <label>Address</label>
            <input type="text" name="address" value="<?= e($editLearner['address'] ?? '') ?>">
        </div>
        <div class="form-group">
            <label>Parent / Guardian</label>
            <input type="text" name="parent_guardian" value="<?= e($editLearner['parent_guardian'] ?? '') ?>">
        </div>
        <div class="form-group">
            <label>Contact Number</label>
            <input type="text" name="contact_number" value="<?= e($editLearner['contact_number'] ?? '') ?>">
        </div>
        <div class="form-group span-2">
            <button class="btn btn-primary" type="submit"><?= $editLearner ? 'Update Learner' : 'Save Learner' ?></button>
        </div>
    </form>
</section>

<section class="panel">
    <div class="panel-head">
        <h3>Learner List</h3>
    </div>
    <form method="GET" class="filter-bar">
        <input type="text" name="search" placeholder="Search by learner, LRN, or section" value="<?= e($search) ?>">
        <select name="grade">
            <option value="">All Grades</option>
            <?php for ($g = 7; $g <= 10; $g++): ?>
                <option value="<?= $g ?>" <?= $grade === (string) $g ? 'selected' : '' ?>>Grade <?= $g ?></option>
            <?php endfor; ?>
        </select>
        <select name="section">
            <option value="">All Sections</option>
            <?php foreach ($sections as $sec): ?>
                <option value="<?= (int) $sec['id'] ?>" <?= $section === (string) $sec['id'] ? 'selected' : '' ?>><?= e($sec['section_name']) ?></option>
            <?php endforeach; ?>
        </select>
        <?php if ($user['role'] === 'admin'): ?>
            <select name="adviser">
                <option value="">All Advisers</option>
                <?php foreach ($teachers as $teacher): ?>
                    <option value="<?= (int) $teacher['id'] ?>" <?= $adviser === (string) $teacher['id'] ? 'selected' : '' ?>><?= e($teacher['full_name']) ?></option>
                <?php endforeach; ?>
            </select>
        <?php endif; ?>
        <button class="btn btn-light" type="submit">Filter</button>
    </form>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>LRN</th>
                    <th>Name</th>
                    <th>Grade</th>
                    <th>Section</th>
                    <th>Adviser</th>
                    <th>School Year</th>
                    <th>Documents</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($learners as $learner): ?>
                    <?php $complete = (int)$learner['has_sf9'] === 1 && (int)$learner['has_sf10'] === 1 && (int)$learner['has_birth'] === 1; ?>
                    <tr>
                        <td><?= e($learner['lrn']) ?></td>
                        <td><?= e($learner['full_name']) ?></td>
                        <td><?= e((string) $learner['grade_level']) ?></td>
                        <td><?= e($learner['section_name'] ?? '—') ?></td>
                        <td><?= e($learner['adviser_name'] ?? '—') ?></td>
                        <td><?= e($learner['school_year']) ?></td>
                        <td>
                            <div class="doc-mini-status">
                                <span class="<?= (int)$learner['has_sf9'] ? 'ok' : 'no' ?>">SF9</span>
                                <span class="<?= (int)$learner['has_sf10'] ? 'ok' : 'no' ?>">SF10</span>
                                <span class="<?= (int)$learner['has_birth'] ? 'ok' : 'no' ?>">Birth</span>
                            </div>
                        </td>
                        <td><?= status_badge($complete) ?></td>
                        <td class="actions">
                            <a class="btn btn-sm btn-light" href="<?= e(base_url('learners.php?edit=' . $learner['id'])) ?>">Edit</a>
                            <a class="btn btn-sm btn-secondary" href="<?= e(base_url('documents.php?learner_id=' . $learner['id'])) ?>">Docs</a>
                            <form method="POST" onsubmit="return confirm('Delete this learner?');">
                                <input type="hidden" name="action" value="delete_learner">
                                <input type="hidden" name="id" value="<?= (int) $learner['id'] ?>">
                                <button class="btn btn-sm btn-danger" type="submit">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$learners): ?>
                    <tr><td colspan="9" class="empty-state">No learner records found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
