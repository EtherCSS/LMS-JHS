<?php
declare(strict_types=1);
require_once __DIR__ . '/config/app.php';
require_role(['admin']);
$pageTitle = 'Teachers';

if (is_post()) {
    $action = $_POST['action'] ?? '';

    if ($action === 'save_teacher') {
        $id = (int) ($_POST['id'] ?? 0);
        $full_name = trim($_POST['full_name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($full_name === '' || $email === '') {
            set_flash('error', 'Please complete the teacher details.');
            redirect('teachers.php');
        }

        try {
            if ($id > 0) {
                if ($password !== '') {
                    $hashed = password_hash($password, PASSWORD_BCRYPT);
                    $stmt = $pdo->prepare('UPDATE users SET full_name = :full_name, email = :email, password = :password WHERE id = :id AND role = "teacher"');
                    $stmt->execute(['full_name' => $full_name, 'email' => $email, 'password' => $hashed, 'id' => $id]);
                } else {
                    $stmt = $pdo->prepare('UPDATE users SET full_name = :full_name, email = :email WHERE id = :id AND role = "teacher"');
                    $stmt->execute(['full_name' => $full_name, 'email' => $email, 'id' => $id]);
                }
                set_flash('success', 'Teacher adviser updated successfully.');
            } else {
                $hashed = password_hash($password !== '' ? $password : 'password', PASSWORD_BCRYPT);
                $stmt = $pdo->prepare("INSERT INTO users (full_name, email, password, role) VALUES (:full_name, :email, :password, 'teacher')");
                $stmt->execute(['full_name' => $full_name, 'email' => $email, 'password' => $hashed]);
                set_flash('success', 'Teacher adviser added successfully.');
            }
        } catch (PDOException $e) {
            set_flash('error', 'Unable to save teacher account. Email may already exist.');
        }
        redirect('teachers.php');
    }

    if ($action === 'delete_teacher') {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare('DELETE FROM users WHERE id = :id AND role = "teacher"');
            $stmt->execute(['id' => $id]);
            set_flash('success', 'Teacher adviser removed successfully.');
        }
        redirect('teachers.php');
    }
}

$teachers = $pdo->query("
    SELECT u.*,
           (SELECT COUNT(*) FROM sections s WHERE s.adviser_id = u.id) AS total_sections,
           (SELECT COUNT(*) FROM learners l WHERE l.adviser_id = u.id) AS total_learners
    FROM users u
    WHERE u.role = 'teacher'
    ORDER BY u.full_name
")->fetchAll();

$editTeacher = null;
if (isset($_GET['edit'])) {
    $editId = (int) $_GET['edit'];
    foreach ($teachers as $teacher) {
        if ((int) $teacher['id'] === $editId) {
            $editTeacher = $teacher;
            break;
        }
    }
}

include __DIR__ . '/includes/header.php';
?>
<section class="panel">
    <div class="panel-head"><h3><?= $editTeacher ? 'Edit Teacher Adviser' : 'Add Teacher Adviser' ?></h3></div>
    <form method="POST" class="grid-form two-col">
        <input type="hidden" name="action" value="save_teacher">
        <input type="hidden" name="id" value="<?= e($editTeacher['id'] ?? '0') ?>">
        <div class="form-group">
            <label>Full Name</label>
            <input type="text" name="full_name" required value="<?= e($editTeacher['full_name'] ?? '') ?>">
        </div>
        <div class="form-group">
            <label>Email</label>
            <input type="email" name="email" required value="<?= e($editTeacher['email'] ?? '') ?>">
        </div>
        <div class="form-group span-2">
            <label>Password <?= $editTeacher ? '(leave blank to keep current password)' : '' ?></label>
            <input type="text" name="password" <?= $editTeacher ? '' : 'required' ?> placeholder="<?= $editTeacher ? 'Optional new password' : 'Set initial password' ?>">
        </div>
        <div class="form-group span-2">
            <button class="btn btn-primary" type="submit"><?= $editTeacher ? 'Update Teacher' : 'Save Teacher' ?></button>
        </div>
    </form>
</section>

<section class="panel">
    <div class="panel-head"><h3>Teacher Adviser Accounts</h3></div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Full Name</th>
                    <th>Email</th>
                    <th>Sections</th>
                    <th>Learners</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($teachers as $teacher): ?>
                    <tr>
                        <td><?= e($teacher['full_name']) ?></td>
                        <td><?= e($teacher['email']) ?></td>
                        <td><?= e((string)$teacher['total_sections']) ?></td>
                        <td><?= e((string)$teacher['total_learners']) ?></td>
                        <td class="actions">
                            <a href="<?= e(base_url('teachers.php?edit=' . $teacher['id'])) ?>" class="btn btn-sm btn-light">Edit</a>
                            <form method="POST" onsubmit="return confirm('Delete this teacher adviser?');">
                                <input type="hidden" name="action" value="delete_teacher">
                                <input type="hidden" name="id" value="<?= (int) $teacher['id'] ?>">
                                <button class="btn btn-sm btn-danger" type="submit">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$teachers): ?>
                    <tr><td colspan="5" class="empty-state">No teacher advisers found.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
