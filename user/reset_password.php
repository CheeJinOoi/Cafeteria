<?php
include '../base.php';

// ----------------------------------------------------------------------------

if (is_post()) {
    $email = req('email');

    // Validate: email
    if ($email == '') {
        $_err['email'] = 'Required';
    } else if (!is_email($email)) {
        $_err['email'] = 'Invalid email';
    } else if (!is_exists($email, 'User', 'email')) { // Fixed table name
        $_err['email'] = 'Not exists';
    }

    // If no errors, process password reset
    if (empty($_err)) {
        // Fetch user by email
        $stm = $_db->prepare('SELECT * FROM "user" WHERE email = ?'); // Fixed table name
        $stm->execute([$email]);
        $u = $stm->fetch(); // $u is an object

        if ($u) {
            // Generate token
            $id = sha1(uniqid() . rand());

            // Delete old token
            $stm = $_db->prepare('DELETE FROM "token" WHERE user_id = ?');
            $stm->execute([$u->user_id]);

            // Insert new token
            $stm = $_db->prepare('INSERT INTO "token" (id, expire, user_id) VALUES (?, ADDTIME(NOW(), "00:30"), ?)');
            $stm->execute([$id, $u->user_id]);

            // Generate token URL
            $url = base("/token.php?id=$id");

            // Send email
            $m = get_mail();
            $m->addAddress($email, $u->name); // Use -> to access object properties

            if ($u->photo) {
                $m->addEmbeddedImage("../photos/{$u->photo}", 'photo');
                $photo_html = "<img src='cid:photo' style='width: 100px; height: 100px; border-radius: 50%; border: 2px solid #ddd'>";
            } else {
                $photo_html = "";
            }

            $m->isHTML(true);
            $m->Subject = 'Reset Password Request';
            $m->Body = "
                <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto;'>
                    $photo_html
                    <h2 style='color: #333;'>Password Reset Request</h2>
                    <p>Dear {$u->name},</p>
                    <p>We received a request to reset your password. Click the button below to create a new password:</p>
                    <p style='text-align: center; margin: 30px 0;'>
                        <a href='$url' 
                           style='background-color: #007bff; 
                                  color: white; 
                                  padding: 12px 24px; 
                                  text-decoration: none; 
                                  border-radius: 4px;
                                  display: inline-block;'>
                            Reset Password
                        </a>
                    </p>
                    <p>If you didn't request this, please ignore this email. The link will expire in 30 minutes.</p>
                    <p>Best regards,<br>Admin Team</p>
                </div>
            ";

            if ($m->send()) {
                temp('info', 'Password reset instructions have been sent to your email');
                redirect('/user/login.php');
            } else {
                $_err['email'] = 'Failed to send email. Please try again later.';
            }
        } else {
            $_err['email'] = 'User not found.';
        }
    }
}

// ----------------------------------------------------------------------------

$_title = 'Reset Password';
include '../head.php';
?>

<p class="description">Enter your email address and we'll send you instructions to reset your password.</p>

<form method="post" class="form">
    
    <label for="email">Email Address</label>
    <?= html_text('email', 'maxlength="100" placeholder="Enter your registered email"') ?>
    <?= err('email') ?>

    <section>
        <button type="submit">Send Reset Link</button>
        <a href="/user/login.php" class="back-link">Back to Login</a>
    </section>
</form>

<p class="note">Note: If you don't receive the email, please check your spam folder.</p>

<?php
include '../foot.php';
?>
