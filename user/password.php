<?php
include '../base.php';

// ----------------------------------------------------------------------------

// Authenticated users
auth();

if (is_post()) {
    $password     = req('password');
    $new_password = req('new_password');
    $confirm      = req('confirm');

    // Validate: password
    if ($password == '') {
        $_err['password'] = 'Required';
    } else if (strlen($password) < 6 || strlen($password) > 20) {
        $_err['password'] = 'Between 6-20 characters';
    } else {
        $stm = $_db->prepare('SELECT password_hash FROM "user" WHERE user_id = ?');
        $stm->execute([$_user->user_id]);
        $u = $stm->fetch();
        $hash = $u ? $u->password_hash : null;
        $valid = false;
        if (is_string($hash) && $hash !== '') {
            $isHashed = $hash[0] === '$';
            if ($isHashed) {
                $valid = password_verify($password, $hash);
            } else {
                $valid = ($hash === $password);
            }
        }
        if (!$valid) {
            $_err['password'] = 'Not matched';
        }
    }

    // Validate: new_password
    if ($new_password == '') {
        $_err['new_password'] = 'Required';
    } else {
        $pwd_errors = [];
        if (strlen($new_password) < 8) {
            $pwd_errors[] = 'At least 8 characters';
        }
        if (strlen($new_password) > 50) {
            $pwd_errors[] = 'Maximum 50 characters';
        }
        if (!preg_match('/[a-z]/', $new_password)) {
            $pwd_errors[] = 'At least 1 lowercase letter (a-z)';
        }
        if (!preg_match('/[A-Z]/', $new_password)) {
            $pwd_errors[] = 'At least 1 uppercase letter (A-Z)';
        }
        if (!preg_match('/\d/', $new_password)) {
            $pwd_errors[] = 'At least 1 number (0-9)';
        }
        if (!preg_match('/[@$!%*?&#^]/', $new_password)) {
            $pwd_errors[] = 'At least 1 special character (@$!%*?&#^)';
        }
        
        if (!empty($pwd_errors)) {
            $_err['new_password'] = 'Password requirements not met: ' . implode(', ', $pwd_errors);
        }
    }

    // Validate: confirm
    if ($confirm == '') {
        $_err['confirm'] = 'Required';
    } else if ($confirm != $new_password) {
        $_err['confirm'] = 'Passwords do not match';
    }

    // If no error, proceed to update password
    if (!$_err) {
        $newHash = password_hash($new_password, PASSWORD_DEFAULT);
        $stm = $_db->prepare('UPDATE "user" SET password_hash = ? WHERE user_id = ?');
        $stm->execute([$newHash, $_user->user_id]);
        
        temp('info', 'Password updated successfully');
        redirect('/');
        exit;
    }
}

// ----------------------------------------------------------------------------

$_title = 'User | Password';
include '../head.php';
?>

<style>
    .pwd-container {
        max-width: 550px;
        margin: 40px auto;
        padding: 0 20px;
    }

    .pwd-form {
        background: linear-gradient(135deg, rgba(26, 31, 46, 0.7), rgba(15, 20, 25, 0.7));
        padding: 40px;
        border-radius: 16px;
        border: 1px solid rgba(212, 175, 55, 0.15);
        box-shadow: 0 12px 40px rgba(0, 0, 0, 0.3);
    }

    .pwd-form h2 {
        color: var(--primary);
        font-size: 28px;
        margin-bottom: 30px;
        text-align: center;
        font-weight: 800;
    }

    .pwd-form label {
        display: block;
        font-weight: 700;
        font-size: 12px;
        margin-bottom: 8px;
        margin-top: 20px;
        color: var(--primary);
        text-transform: uppercase;
        letter-spacing: 0.6px;
    }

    .pwd-form input[type="password"] {
        width: 100%;
        padding: 12px 14px;
        background: rgba(15, 20, 25, 0.8);
        border: 1px solid rgba(212, 175, 55, 0.3);
        border-radius: 8px;
        color: var(--text-primary);
        font-size: 14px;
        transition: all 0.3s ease;
    }

    .pwd-form input[type="password"]:focus {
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

    .pwd-form section {
        margin-top: 30px;
        display: flex;
        gap: 15px;
    }

    .pwd-form button {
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

    .pwd-form button[type="submit"] {
        background: linear-gradient(135deg, var(--primary), var(--primary-dark));
        color: var(--bg-dark);
        box-shadow: 0 8px 24px rgba(212, 175, 55, 0.2);
    }

    .pwd-form button[type="submit"]:hover {
        transform: translateY(-2px);
        box-shadow: 0 12px 36px rgba(212, 175, 55, 0.35);
    }

    .pwd-form button[type="reset"] {
        background: rgba(212, 175, 55, 0.1);
        color: var(--primary);
        border: 1px solid rgba(212, 175, 55, 0.3);
    }

    .pwd-form button[type="reset"]:hover {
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

<div class="pwd-container">
    <form method="post" class="pwd-form">
        <h2>Change Password</h2>

        <label for="password">Current Password</label>
        <?= html_password('password', 'maxlength="50" id="pwd_input"') ?>
        <?= err('password') ?>

        <label for="new_password">New Password</label>
        <?= html_password('new_password', 'maxlength="50" id="new_pwd_input"') ?>
        <?= err('new_password') ?>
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

        <label for="confirm">Confirm New Password</label>
        <?= html_password('confirm', 'maxlength="50" id="confirm_pwd_input"') ?>
        <?= err('confirm') ?>

        <section>
            <button type="submit">Update Password</button>
            <button type="reset">Clear</button>
        </section>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const newPwdInput = document.getElementById('new_pwd_input');
    
    function updateReqs() {
        if (!newPwdInput) return;
        const pwd = newPwdInput.value;
        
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
    
    if (newPwdInput) {
        newPwdInput.addEventListener('input', updateReqs);
        newPwdInput.addEventListener('keydown', updateReqs);
        newPwdInput.addEventListener('keyup', updateReqs);
        newPwdInput.addEventListener('change', updateReqs);
        newPwdInput.addEventListener('paste', function() {
            setTimeout(updateReqs, 10);
        });
        newPwdInput.addEventListener('drop', function() {
            setTimeout(updateReqs, 10);
        });
    }
});
</script>
