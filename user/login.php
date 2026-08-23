<?php
include '../base.php';
ini_set('display_errors', 0);
ini_set('log_errors', 1);
error_reporting(E_ALL);

// ----------------------------------------------------------------------------

// Check for remember me cookie
if (isset($_COOKIE['remember_token'])) {
    $token = $_COOKIE['remember_token'];

    // Validate the token in the database
    $stm = $_db->prepare('SELECT * FROM "user" WHERE remember_token = ? AND verified = 1');
    $stm->execute([$token]);
    $u = $stm->fetch();

    if ($u) {
        if ($u->blocked) {
            // Notify the user that their account is blocked
            temp('error', 'Your account has been blocked. Please contact support.');
        } else {
            // Log the user in automatically
            login($u);
            temp('info', 'Welcome back! You have been logged in automatically.');
            redirect('/'); // Redirect to the homepage or dashboard
        }
    } else {
        // Invalid or expired token, clear the cookie
        setcookie('remember_token', '', time() - 3600, "/");
    }
}

// ----------------------------------------------------------------------------

if (is_post()) {
    $email = req('email');
    $password = req('password');
    $remember = req('remember') === '1'; // Checkbox sends "1" when checked

    // Validate: email
    if ($email == '') {
        $_err['email'] = 'Required';
    } elseif (!is_email($email)) {
        $_err['email'] = 'Invalid email format';
    }

    // Validate: password
    if ($password == '') {
        $_err['password'] = 'Required';
    }

    if (!$_err) {
        $stm = $_db->prepare('SELECT * FROM "user" WHERE email = ?');
        $stm->execute([$email]);
        $u = $stm->fetch();

        if (!$u) {
            $_err['email'] = 'Account not found.';
        } else if ($u->blocked) {
            $_err['email'] = 'Your account has been blocked. Please contact support.';
        } else if (!$u->verified) {
            $_err['email'] = 'Please verify your email before logging in.';
        } else {
            $match = false;
            $hash = $u->password_hash;
            $isHashed = is_string($hash) && strlen($hash) > 0 && $hash[0] === '$';
            if ($isHashed) {
                if (password_verify($password, $hash)) {
                    $match = true;
                    if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
                        $newHash = password_hash($password, PASSWORD_DEFAULT);
                        $stm2 = $_db->prepare('UPDATE "user" SET password_hash = ? WHERE user_id = ?');
                        $stm2->execute([$newHash, $u->user_id]);
                    }
                }
            } else {
                if ($hash === $password) {
                    $match = true;
                    $newHash = password_hash($password, PASSWORD_DEFAULT);
                    $stm2 = $_db->prepare('UPDATE "user" SET password_hash = ? WHERE user_id = ?');
                    $stm2->execute([$newHash, $u->user_id]);
                }
            }

            if ($match) {
                temp('info', 'Login successfully.');
                login($u);

                if ($remember) {
                    $token = bin2hex(random_bytes(32));
                    setcookie('remember_token', $token, time() + (30 * 24 * 60 * 60), '/');

                    $stm = $_db->prepare('UPDATE "user" SET remember_token = ? WHERE user_id = ?');
                    $stm->execute([$token, $u->user_id]);
                }

                redirect('/');
            } else {
                $_err['password'] = 'Email and password do not match.';
            }
        }
    }
}

// ----------------------------------------------------------------------------

$_title = 'Login';
$content = '<h2>Login Page</h2><p>Please enter your credentials to log in.</p>';
include '../head.php';
?>

<style>
    .form-container {
        min-height: calc(100vh - 200px);
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 20px;
    }

    .form {
        animation: slideInUp 0.7s ease-out !important;
        background: linear-gradient(135deg, rgba(26, 31, 46, 0.7), rgba(15, 20, 25, 0.7));
        padding: 50px;
        border-radius: 16px;
        border: 1px solid rgba(212, 175, 55, 0.15);
        box-shadow: 0 12px 40px rgba(0, 0, 0, 0.3);
        max-width: 450px;
        width: 100%;
    }

    .form label {
        display: block;
        font-weight: 700;
        font-size: 12px;
        margin-bottom: 6px;
        margin-top: 18px;
        color: var(--primary);
        text-transform: uppercase;
        letter-spacing: 0.6px;
    }

    .form label:first-of-type {
        margin-top: 0;
    }

    .form input[type="text"],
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

    .form input[type="text"]:focus,
    .form input[type="password"]:focus {
        outline: none;
        border-color: var(--primary);
        box-shadow: 0 0 0 3px rgba(212, 175, 55, 0.1);
        background: rgba(15, 20, 25, 0.9);
    }

    .remember-me {
        margin-bottom: 24px;
        margin-top: 12px;
    }

    .remember-me label {
        display: flex;
        align-items: center;
        gap: 10px;
        color: var(--text-secondary);
        font-size: 14px;
        font-weight: 500;
        cursor: pointer;
        transition: color 0.3s ease;
        text-transform: none;
        letter-spacing: normal;
        margin-bottom: 0;
        margin-top: 0;
    }

    .remember-me label:hover {
        color: var(--primary);
    }

    .remember-me input[type="checkbox"] {
        accent-color: var(--primary);
        cursor: pointer;
    }

    form section {
        margin-top: 28px;
    }

    form section button {
        width: 100%;
        padding: 16px;
        background: linear-gradient(135deg, var(--primary), var(--primary-dark));
        color: var(--bg-dark);
        font-size: 16px;
        font-weight: 700;
        border: none;
        border-radius: 10px;
        cursor: pointer;
        transition: all 0.35s cubic-bezier(0.4, 0, 0.2, 1);
        text-transform: uppercase;
        letter-spacing: 0.5px;
        box-shadow: 0 8px 24px rgba(212, 175, 55, 0.2);
    }

    form section button:hover {
        transform: translateY(-3px);
        box-shadow: 0 12px 36px rgba(212, 175, 55, 0.4);
    }

    form section p {
        text-align: center;
        color: var(--text-secondary);
        font-size: 14px;
        margin-top: 16px;
        line-height: 1.6;
    }

    form section a {
        color: var(--primary);
        font-weight: 600;
        transition: all 0.3s ease;
    }

    form section a:hover {
        color: var(--accent);
        text-decoration: underline;
    }
</style>

<div class="form-container">
<form method="post" class="form">
    <h2 style="text-align: center; color: var(--primary); font-size: 28px; margin-bottom: 30px; font-weight: 800;">Welcome Back</h2>
    
    <label for="email">Email Address</label>
    <?= html_text('email', 'maxlength="100" placeholder="you@example.com" value="' . htmlspecialchars($email ?? '') . '"') ?>
    <?= err('email') ?>

    <label for="password">Password</label>
    <?= html_password('password', 'maxlength="100" placeholder="••••••••" autofocus') ?>
    <?= err('password') ?>

    <div class="remember-me">
        <label>
            <input type="checkbox" name="remember" value="1"> Remember me for 30 days
        </label>
    </div>

    <section>
        <button type="submit">Sign In</button>
        <p>New member? <a href="/user/register.php" class="register-link">Create an account</a></p>
        <p>Forgot your password? <a href="/user/reset_password.php" class="reset-link">Reset it now</a></p>
    </section>
</form>
</div>
<?php
include '../foot.php';
?>
