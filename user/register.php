<?php
include '../base.php';

// ----------------------------------------------------------------------------

if (is_post()) {
    $email    = req('email');
    $password = req('password');
    $confirm  = req('confirm');
    $name     = req('name');
    $phone    = req('phone', '');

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
    } else {
        $pwd_errors = [];
        if (strlen($password) < 8) {
            $pwd_errors[] = 'At least 8 characters';
        }
        if (strlen($password) > 50) {
            $pwd_errors[] = 'Maximum 50 characters';
        }
        if (!preg_match('/[a-z]/', $password)) {
            $pwd_errors[] = 'At least 1 lowercase letter (a-z)';
        }
        if (!preg_match('/[A-Z]/', $password)) {
            $pwd_errors[] = 'At least 1 uppercase letter (A-Z)';
        }
        if (!preg_match('/\d/', $password)) {
            $pwd_errors[] = 'At least 1 number (0-9)';
        }
        if (!preg_match('/[@$!%*?&#^]/', $password)) {
            $pwd_errors[] = 'At least 1 special character (@$!%*?&#^)';
        }
        
        if (!empty($pwd_errors)) {
            $_err['password'] = 'Password requirements not met: ' . implode(', ', $pwd_errors);
        }
    }
    
    // Validate: confirm
    if (!$confirm) {
        $_err['confirm'] = 'Required';
    } else if ($confirm != $password) {
        $_err['confirm'] = 'Passwords do not match';
    }

    // Validate: name
    if (!$name) {
        $_err['name'] = 'Required';
    } else if (strlen($name) > 100) {
        $_err['name'] = 'Maximum 100 characters';
    }

    // Validate: phone
    if ($phone) {
    if (!preg_match('/^\d+$/', $phone)) {
        $_err['phone'] = 'Phone number must contain digits only';
    } elseif (strlen($phone) > 20) {
        $_err['phone'] = 'Maximum 20 digits allowed';
    }
}


    // DB operation
    if (!$_err) {
        // (1) Insert into User table
        $stm = $_db->prepare('
            INSERT INTO "user" (name, email, phone, password_hash, role)
            VALUES (?, ?, ?, ?, ?)
        ');
        $user_id = null;
        try {
            $stm->execute([$name, $email, $phone, $password, 'student']);
            $user_id = $_db->lastInsertId();
        } catch (Exception $e) {
            $_err['email'] = 'Registration failed. Please try again.';
        }
    
        if ($user_id && !$_err) {
            // (2) Insert into Student table
            $stm = $_db->prepare('
                INSERT INTO "student" (user_id, student_id, faculty)
                VALUES (?, ?, ?)
            ');
            $autoStudentId = 'S' . str_pad((string)$user_id, 4, '0', STR_PAD_LEFT);
            $stm->execute([$user_id, $autoStudentId, null]);
        
            // (5) Send verification email (optional - can be implemented later)
            $libBase = __DIR__ . '/../lib';
            if (file_exists($libBase . '/PHPMailer.php') && file_exists($libBase . '/SMTP.php')) {
                try {
                    $mail = get_mail();
                    $mail->addAddress($email, $name);
                    $mail->isHTML(true);
                    $mail->Subject = 'Registration Confirmation';
                    $mail->Body = "
                        <p>Hi $name,</p>
                        <p>Thank you for registering at TAR UMT Cafeteria! Your account has been created successfully.</p>
                        <p>You can now log in with your email and password.</p>
                    ";
                    $mail->send();
                } catch (Exception $e) {
                    // ignore mail errors to avoid blocking registration
                }
            }
        
            temp('info', 'Registration successful. You can now log in.');
            redirect('login.php');
        }
    }
}

// ----------------------------------------------------------------------------

$_title = 'Register Student';
include '../head.php';
?>

<style>
    .register-container {
        max-width: 550px;
        margin: 40px auto;
        padding: 0 20px;
    }

    .form {
        max-width: 100%;
        background: linear-gradient(135deg, rgba(26, 31, 46, 0.7), rgba(15, 20, 25, 0.7));
        padding: 40px;
        border-radius: 16px;
        border: 1px solid rgba(212, 175, 55, 0.15);
        box-shadow: 0 12px 40px rgba(0, 0, 0, 0.3);
    }

    .form h2 {
        color: var(--primary);
        font-size: 32px;
        margin-bottom: 8px;
        text-align: center;
        font-weight: 800;
    }

    .form .subtitle {
        color: var(--text-secondary);
        font-size: 14px;
        text-align: center;
        margin-bottom: 35px;
        line-height: 1.5;
    }

    .form-section {
        margin-bottom: 24px;
    }

    .form-section label {
        display: block;
        font-weight: 700;
        font-size: 12px;
        margin-bottom: 8px;
        color: var(--primary);
        text-transform: uppercase;
        letter-spacing: 0.6px;
    }

    .pwd-req {
        font-size: 12px;
        color: var(--text-secondary);
        margin-top: 8px;
        background: rgba(212, 175, 55, 0.05);
        padding: 12px;
        border-radius: 6px;
        border-left: 3px solid rgba(212, 175, 55, 0.3);
    }

    .pwd-req strong {
        color: var(--primary);
    }

    .pwd-req-item {
        display: flex;
        align-items: center;
        gap: 8px;
        margin-top: 6px;
        transition: color 0.3s ease;
    }

    .pwd-req-item.met {
        color: #4caf50;
    }

    .pwd-req-item.unmet {
        color: #ff6b6b;
    }

    .pwd-req-icon {
        font-weight: bold;
        font-size: 14px;
    }



    .gender-options {
        display: flex;
        gap: 30px;
        margin-bottom: 22px;
    }

    .gender-options label {
        display: flex;
        align-items: center;
        gap: 10px;
        font-weight: 500;
        font-size: 14px;
        text-transform: none;
        letter-spacing: normal;
        cursor: pointer;
        margin-bottom: 0;
    }

    .gender-options input[type="radio"] {
        width: 18px;
        height: 18px;
        cursor: pointer;
        accent-color: var(--primary);
    }

    .upload {
        display: flex;
        align-items: center;
        justify-content: center;
        width: 120px;
        height: 120px;
        background: linear-gradient(135deg, rgba(212, 175, 55, 0.1), rgba(167, 139, 250, 0.1));
        border: 2px dashed rgba(212, 175, 55, 0.3);
        border-radius: 12px;
        cursor: pointer;
        overflow: hidden;
        transition: all 0.3s ease;
        margin: 0 auto;
    }

    .upload:hover {
        background: linear-gradient(135deg, rgba(212, 175, 55, 0.15), rgba(167, 139, 250, 0.15));
        border-color: rgba(212, 175, 55, 0.5);
    }

    .upload img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        border-radius: 10px;
    }

    .upload input {
        display: none;
    }

    .upload-label {
        text-align: center;
        color: var(--text-secondary);
        font-size: 12px;
        margin-top: 10px;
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

<div class="register-container">
    <form method="post" class="form" enctype="multipart/form-data">
        <h2>Create Account</h2>
        <p class="subtitle">Join TAR UMT Cafeteria today and start ordering!</p>
        <div class="form-section">
            <label for="email">Email Address</label>
            <?= html_text('email', 'maxlength="100" placeholder="you@example.com"') ?>
            <?= err('email') ?>
        </div>

        <div class="form-section">
            <label for="password">Password</label>
            <?= html_password('password', 'maxlength="100" placeholder="Aa1@2345..." id="pwd_input"') ?>
            <?= err('password') ?>
            <div class="pwd-req">
                <strong>Requirements:</strong>
                <div class="pwd-req-item unmet" id="req_length">
                    <span class="pwd-req-icon">✗</span>
                    <span>At least 8 characters</span>
                </div>
                <div class="pwd-req-item unmet" id="req_upper">
                    <span class="pwd-req-icon">✗</span>
                    <span>1 uppercase letter (A-Z)</span>
                </div>
                <div class="pwd-req-item unmet" id="req_lower">
                    <span class="pwd-req-icon">✗</span>
                    <span>1 lowercase letter (a-z)</span>
                </div>
                <div class="pwd-req-item unmet" id="req_number">
                    <span class="pwd-req-icon">✗</span>
                    <span>1 number (0-9)</span>
                </div>
                <div class="pwd-req-item unmet" id="req_special">
                    <span class="pwd-req-icon">✗</span>
                    <span>1 special character (@$!%*?&#^)</span>
                </div>
            </div>
        </div>

        <div class="form-section">
            <label for="confirm">Confirm Password</label>
            <?= html_password('confirm', 'maxlength="100" placeholder="Re-enter password" id="confirm_pwd_input"') ?>
            <?= err('confirm') ?>
        </div>

        <div class="form-section">
            <label for="name">Full Name</label>
            <?= html_text('name', 'maxlength="100" placeholder="John Doe"') ?>
            <?= err('name') ?>
        </div>

        <div class="form-section">
            <label for="phone">Phone Number</label>
            <?= html_text('phone', 'maxlength="20" placeholder="e.g., +601234567890"') ?>
            <?= err('phone') ?>
        </div>

        <section>
            <button type="submit">Create Account</button>
            <p>Already have an account? <a href="/user/login.php" class="login-link">Login here</a></p>
        </section>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const pwdInput = document.getElementById('pwd_input');
    
    function updateReqs() {
        if (!pwdInput) return;
        const pwd = pwdInput.value;
        
        const checks = {
            'req_length': pwd.length >= 8,
            'req_upper': /[A-Z]/.test(pwd),
            'req_lower': /[a-z]/.test(pwd),
            'req_number': /\d/.test(pwd),
            'req_special': /[@$!%*?&#^]/.test(pwd)
        };
        
        Object.entries(checks).forEach(([id, isMet]) => {
            const el = document.getElementById(id);
            if (!el) return;
            
            el.className = 'pwd-req-item ' + (isMet ? 'met' : 'unmet');
            const icon = el.querySelector('.pwd-req-icon');
            if (icon) icon.textContent = isMet ? '✓' : '✗';
        });
    }
    
    if (pwdInput) {
        pwdInput.addEventListener('input', updateReqs);
        pwdInput.addEventListener('keydown', updateReqs);
        pwdInput.addEventListener('keyup', updateReqs);
        pwdInput.addEventListener('change', updateReqs);
        pwdInput.addEventListener('paste', function() {
            setTimeout(updateReqs, 10);
        });
        pwdInput.addEventListener('drop', function() {
            setTimeout(updateReqs, 10);
        });
    }
});
</script>
