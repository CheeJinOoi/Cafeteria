<?php
include '../base.php';
$_user = $_SESSION['users'] ?? null;

auth();

if (is_get()) {
    $stm = $_db->prepare('SELECT * FROM "user" WHERE user_id = ?');
    $stm->execute([$_user->user_id]);
    $u = $stm->fetch();

    if (!$u) {
        echo "User not found in the database.";
        exit;
    }

    extract((array)$u);
    
    if ($_user->role === 'staff') {
        $staffStm = $_db->prepare('SELECT * FROM "staff" WHERE user_id = ?');
        $staffStm->execute([$_user->user_id]);
        $staff = $staffStm->fetch();
        if ($staff) {
            $staff_id = $staff->staff_id;
            $department = $staff->department;
        }
    } elseif ($_user->role === 'student') {
        $studentStm = $_db->prepare('SELECT * FROM "student" WHERE user_id = ?');
        $studentStm->execute([$_user->user_id]);
        $student = $studentStm->fetch();
        if ($student) {
            $student_id = $student->student_id;
            $faculty = $student->faculty;
        }
    }
}

if (is_post()) {
    $email = req('email');
    $name  = req('name');
    $phone = req('phone');
    
    $errors = [];

    if ($email == '') {
        $errors['email'] = 'Required';
    } else if (strlen($email) > 100) {
        $errors['email'] = 'Maximum 100 characters';
    } else if (!is_email($email)) {
        $errors['email'] = 'Invalid email';
    } else {
        $stm = $_db->prepare('SELECT COUNT(*) FROM "user" WHERE email = ? AND user_id != ?');
        $stm->execute([$email, $_user->user_id]);
        if ($stm->fetchColumn() > 0) {
            $errors['email'] = 'Duplicated';
        }
    }

    if ($name == '') {
        $errors['name'] = 'Required';
    } else if (strlen($name) > 100) {
        $errors['name'] = 'Maximum 100 characters';
    }

    // Validate: phone (optional, digits only)
    if ($phone) {
        if (!preg_match('/^\d+$/', $phone)) {
            $errors['phone'] = 'Phone number must contain digits only';
        } elseif (strlen($phone) > 20) {
            $errors['phone'] = 'Maximum 20 digits allowed';
        }
    }

    if (!empty($errors)) {
        $_err = $errors;
    } else {
        $stm = $_db->prepare('UPDATE "user" SET email = ?, name = ?, phone = ? WHERE user_id = ?');
        $stm->execute([$email, $name, $phone, $_user->user_id]);

        $_user->email = $email;
        $_user->name = $name;
        $_user->phone = $phone;

        if ($_user->role === 'staff') {
            $staff_id = req('staff_id');
            $department = req('department');
            $staffStm = $_db->prepare('UPDATE "staff" SET staff_id = ?, department = ? WHERE user_id = ?');
            $staffStm->execute([$staff_id, $department, $_user->user_id]);
        }

        temp('info', 'Record updated');
        redirect('/');
    }
}

// ----------------------------------------------------------------------------

$_title = 'User | Profile';
include '../head.php';
?>

<form method="post" class="form">
    <label for="name">Name</label>
    <?= html_text('name', 'maxlength="100"') ?>
    <?= err('name') ?>

    <label for="email">Email</label>
    <?= html_text('email', 'maxlength="100"') ?>
    <?= err('email') ?>

    <label for="phone">Phone</label>
    <?= html_text('phone', 'maxlength="20"') ?>
    <?= err('phone') ?>

    <?php if ($_user->role === 'staff'): ?>

        <label for="department">Department</label>
        <?= html_text('department', 'maxlength="100"') ?>
        <?= err('department') ?>
    <?php endif ?>

    <section>
        <button type="submit">Submit</button>
    </section>
</form>
