<?php
include '../base.php';

$_err = [];

// ----------------------------------------------------------------------------

// Validate token
$id = req('id');
if (!$id) {
    temp('error', 'Invalid or missing token.');
    redirect('/user/reset_password.php');
}

// Fetch token and user information
$stm = $_db->prepare('
    SELECT t.*, u.name, u.user_id 
    FROM "token" t 
    JOIN "user" u ON u.user_id = t.user_id 
    WHERE t.id = ? AND t.expire > NOW()
');
$stm->execute([$id]);
$t = $stm->fetch();

if (!$t) {
    temp('error', 'The token is invalid or has expired. Please request a new password reset.');
    redirect('/user/reset_password.php');
}

// Handle form submission
if (is_post()) {
    $password = req('password'); // new password
    $confirm  = req('confirm');

    // Validate: password
    if ($password === '') {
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
    if ($confirm === '') {
        $_err['confirm'] = 'Required';
    } elseif ($confirm !== $password) {
        $_err['confirm'] = 'Passwords do not match';
    }

    // If no errors, update password
    if (empty($_err)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $_db->prepare('UPDATE "user" SET password_hash = ? WHERE user_id = ?')
            ->execute([$hash, $t->user_id]);

        // Delete token
        $_db->prepare('DELETE FROM "token" WHERE id = ?')->execute([$id]);

        temp('info', 'Password updated successfully. Please login.');
        redirect('/user/login.php');
        exit;
    }
}

// ----------------------------------------------------------------------------
$_title = 'Reset Password';
include '../head.php';
?>

<style>
.container {
    max-width: 550px;
    margin: 40px auto;
    padding: 0 20px;
}

.form {
    background: linear-gradient(135deg, rgba(26, 31, 46, 0.7), rgba(15, 20, 25, 0.7));
    padding: 40px;
    border-radius: 16px;
    border: 1px solid rgba(212, 175, 55, 0.15);
    box-shadow: 0 12px 40px rgba(0, 0, 0, 0.3);
}

.form h2 {
    color: var(--primary);
    font-size: 28px;
    margin-bottom: 30px;
    text-align: center;
    font-weight: 800;
}

.form label {
    display: block;
    font-weight: 700;
    font-size: 12px;
    margin-bottom: 8px;
    margin-top: 20px;
    color: var(--primary);
    text-transform: uppercase;
    letter-spacing: 0.6px;
}

.form input[type="password"] {
    width: 100%;
    padding: 12px 14px;
    background: rgba(15, 20, 25, 0.8);
    border: 1px solid rgba(212, 175, 55, 0.3);
    border-radius: 8px;
    color: var(--text-primary);
    font-size: 14px;
    transition: all 0.3s ease;
}

.form input[type="password"]:focus {
    outline: none;
    border-color: var(--primary);
    box-shadow: 0 0 0 3px rgba(212, 175, 55, 0.1);
    background: rgba(15, 20, 25, 0.9);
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

.pwd-req strong { color: var(--primary); }

.pwd-req-item {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-top: 6px;
    transition: color 0.3s ease;
}

.pwd-req-item.met { color: #4caf50; }
.pwd-req-item.unmet { color: #ff6b6b; }

.pwd-req-icon { font-weight: bold; font-size: 14px; }

.form section {
    margin-top: 30px;
    display: flex;
    gap: 15px;
}

.form button {
    flex: 1;
    padding: 14px 24px;
    border: none;
    border-radius: 8px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.3s ease;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    font-size: 13px;
}

.form button[type="submit"] {
    background: linear-gradient(135deg, var(--primary), var(--primary-dark));
    color: var(--bg-dark);
    box-shadow: 0 8px 24px rgba(212, 175, 55, 0.2);
}

.form button[type="submit"]:hover {
    transform: translateY(-2px);
    box-shadow: 0 12px 36px rgba(212, 175, 55, 0.35);
}

.form button[type="reset"] {
    background: rgba(212, 175, 55, 0.1);
    color: var(--primary);
    border: 1px solid rgba(212, 175, 55, 0.3);
}

.form button[type="reset"]:hover {
    background: rgba(212, 175, 55, 0.15);
    border-color: var(--primary);
}

.err {
    color: #ff6b6b;
    font-size: 12px;
    margin-top: 4px;
    display: block;
    font-weight: 600;
}
</style>

<div class="container">
    <form method="post" class="form">
        <h2>Reset Password</h2>

        <label for="password">New Password</label>
        <?= html_password('password', 'maxlength="50" id="pwd_input" placeholder="Enter new password" required') ?>
        <?= err('password') ?>

        <div class="pwd-req">
            <strong>Requirements:</strong>
            <div class="pwd-req-item unmet" id="req_length"><span class="pwd-req-icon">✗</span> At least 8 characters</div>
            <div class="pwd-req-item unmet" id="req_upper"><span class="pwd-req-icon">✗</span> 1 uppercase letter (A-Z)</div>
            <div class="pwd-req-item unmet" id="req_lower"><span class="pwd-req-icon">✗</span> 1 lowercase letter (a-z)</div>
            <div class="pwd-req-item unmet" id="req_number"><span class="pwd-req-icon">✗</span> 1 number (0-9)</div>
            <div class="pwd-req-item unmet" id="req_special"><span class="pwd-req-icon">✗</span> 1 special character (@$!%*?&#^)</div>
        </div>

        <label for="confirm">Confirm Password</label>
        <?= html_password('confirm', 'maxlength="50" id="confirm_pwd_input" placeholder="Confirm new password" required') ?>
        <?= err('confirm') ?>

        <section>
            <button type="submit">Update Password</button>
            <button type="reset">Clear</button>
        </section>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const pwdInput = document.getElementById('pwd_input');

    function updateReqs() {
        const pwd = pwdInput.value;
        const checks = {
            'req_length': pwd.length >= 8,
            'req_upper': /[A-Z]/.test(pwd),
            'req_lower': /[a-z]/.test(pwd),
            'req_number': /\d/.test(pwd),
            'req_special': /[@$!%*?&#^]/.test(pwd)
        };
        Object.entries(checks).forEach(([id, met]) => {
            const el = document.getElementById(id);
            if (!el) return;
            el.className = 'pwd-req-item ' + (met ? 'met' : 'unmet');
            const icon = el.querySelector('.pwd-req-icon');
            if (icon) icon.textContent = met ? '✓' : '✗';
        });
    }

    if (pwdInput) {
        ['input', 'keydown', 'keyup', 'change', 'paste', 'drop'].forEach(evt => {
            pwdInput.addEventListener(evt, () => setTimeout(updateReqs, 10));
        });
    }
});
</script>

<?php include '../foot.php'; ?>
