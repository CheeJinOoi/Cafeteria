<?php
include '../base.php';
auth('admin');

if (is_post()) {
    $staff_id   = req('staff_id');
    $email      = req('email');
    $password   = req('password');
    $confirm    = req('confirm');
    $name       = req('name');
    $phone = req('phone', '');
    $department = req('department', '');

    // Validate: email
    if (!$email) {
        $_err['email'] = 'Required';
    } else if (strlen($email) > 100) {
        $_err['email'] = 'Maximum 100 characters';
    } else if (!is_email($email)) {
        $_err['email'] = 'Invalid email';
    } else if (!is_unique($email, 'User', 'email')) {
        $_err['email'] = 'Duplicated';
    }

    // Validate: password
    if (!$password) {
        $_err['password'] = 'Required';
    } else if (strlen($password) < 5 || strlen($password) > 20) {
        $_err['password'] = 'Between 6–20 characters';
    }

    // Validate: confirm
    if (!$confirm) {
        $_err['confirm'] = 'Required';  
    } else if ($confirm !== $password) {
        $_err['confirm'] = 'Not matched';
    }

    // Validate: name
    if (!$name) {
        $_err['name'] = 'Required';
    } else if (strlen($name) > 100) {
        $_err['name'] = 'Maximum 100 characters';
    }
    
    if (!$phone) {
        $_err['phone'] = 'Required';
    } else if (strlen($phone) > 20) {
        $_err['phone'] = 'Maximum 20 characters';
    }


    // DB operation
    if (!$_err) {
    // Hash the password
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    // Insert into User table
    $stm = $_db->prepare('
        INSERT INTO "user" (name, email, phone, password_hash, role, verified)
        VALUES (?, ?, ?, ?, ?, 1)
    ');
    $user_id = null;
    try {
        $stm->execute([$name, $email, $phone, $passwordHash, 'staff']);
        $user_id = $_db->lastInsertId();
    } catch (Exception $e) {
        $_err['email'] = 'Failed to add staff. Please try again.';
    }

    if ($user_id && !$_err) {
        // Insert into Staff table
        $stm = $_db->prepare('
            INSERT INTO "staff" (user_id, staff_id, department)
            VALUES (?, ?, ?)
        ');
        $stm->execute([$user_id, $staff_id, $department]);

        temp('info', 'Staff added successfully');
        redirect('stafflist.php');
    }
}

}

$_title = 'Add Staff';
include '../head.php';
?>

<style>
    .staff-form-container {
        max-width: 500px;
        margin: 40px auto;
    }

    .form {
        max-width: 100%;
    }

    .form h2 {
        color: var(--primary);
        font-size: 28px;
        margin-bottom: 10px;
        text-align: center;
    }

    .form .subtitle {
        color: var(--text-secondary);
        font-size: 14px;
        text-align: center;
        margin-bottom: 30px;
    }

    .form-section {
        margin-bottom: 28px;
    }

    .form-section label {
        display: block;
        font-weight: 700;
        font-size: 13px;
        margin-bottom: 10px;
        color: var(--text-secondary);
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .form section {
        margin-top: 28px;
        text-align: center;
    }

    .form section button {
        width: 100%;
        padding: 16px 24px;
        background: linear-gradient(135deg, var(--primary), var(--primary-dark));
        color: var(--bg-dark);
        font-size: 16px;
        font-weight: 700;
        border: none;
        border-radius: 10px;
        cursor: pointer;
        transition: all 0.35s cubic-bezier(0.4, 0, 0.2, 1);
        text-transform: uppercase;
        letter-spacing: 0.8px;
        box-shadow: 0 8px 24px rgba(212, 175, 55, 0.2);
    }

    .form section button:hover {
        transform: translateY(-4px);
        box-shadow: 0 12px 36px rgba(212, 175, 55, 0.35);
    }

    .form section p {
        color: var(--text-secondary);
        font-size: 14px;
        margin-top: 16px;
    }

    .form section a {
        color: var(--primary);
        font-weight: 600;
        text-decoration: none;
        transition: all 0.3s ease;
    }

    .form section a:hover {
        color: var(--accent);
        text-decoration: underline;
    }

    .err {
        color: #ff6b6b;
        font-size: 12px;
        margin-top: -16px;
        margin-bottom: 12px;
        display: block;
        font-weight: 600;
    }
</style>

<div class="staff-form-container">
    <form method="post" class="form" enctype="multipart/form-data">
        <h2>Add Staff</h2>
        <p class="subtitle">Register a new staff account for the system</p>
        
        <div class="form-section">
            <label for="email">Email Address</label>
            <?= html_text('email', 'maxlength="100" placeholder="staff@example.com"') ?>
            <?= err('email') ?>
        </div>

        <div class="form-section">
            <label for="password">Password</label>
            <?= html_password('password', 'maxlength="20" placeholder="Min 6 characters"') ?>
            <?= err('password') ?>
        </div>

        <div class="form-section">
            <label for="confirm">Confirm Password</label>
            <?= html_password('confirm', 'maxlength="20" placeholder="Re-enter password"') ?>
            <?= err('confirm') ?>
        </div>

        <div class="form-section">
            <label for="name">Full Name</label>
            <?= html_text('name', 'maxlength="100" placeholder="Staff Name"') ?>
            <?= err('name') ?>
        </div>

        <div class="form-section">
        <label for="staff_id">Staff ID</label>
        <?= html_text('staff_id', 'maxlength="20" placeholder="e.g., STAFF001"') ?>
        <?= err('staff_id') ?>
        </div>

        <div class="form-section">
            <label for="phone">Phone Number</label>
            <?= html_text('phone', 'maxlength="20" placeholder="e.g., +60123456789"') ?>
            <?= err('phone') ?>
        </div>


        <div class="form-section">
            <label for="department">Department</label>
            <?= html_text('department', 'maxlength="100" placeholder="e.g., Campus Store"') ?>
            <?= err('department') ?>
        </div>

        <section>
            <button type="submit">Add Staff</button>
            <p><a href="stafflist.php">← Back to Staff List</a></p>
        </section>
    </form>
</div>
