<?php
include 'base.php';

$_title = 'TAR UMT Cafeteria - Cloud-Based Food Ordering System';
include 'head.php';
?>

<style>
    .hero-section {
        background: linear-gradient(135deg, rgba(212, 175, 55, 0.15), rgba(167, 139, 250, 0.15));
        border: 2px solid rgba(212, 175, 55, 0.2);
        border-radius: 20px;
        padding: 80px 40px;
        margin: 40px auto;
        max-width: 1000px;
        text-align: center;
        animation: slideInUp 0.8s ease-out;
        box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
        position: relative;
        overflow: hidden;
    }

    .hero-section::before {
        content: '';
        position: absolute;
        top: -50%;
        right: -50%;
        width: 100%;
        height: 100%;
        background: radial-gradient(circle, rgba(212, 175, 55, 0.1) 0%, transparent 70%);
        pointer-events: none;
    }

    .hero-section h2 {
        font-size: 44px;
        font-weight: 900;
        margin-bottom: 20px;
        background: linear-gradient(135deg, var(--primary), var(--accent));
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
        position: relative;
        z-index: 1;
    }

    .hero-section .subtitle {
        font-size: 16px;
        color: var(--text-secondary);
        margin-bottom: 40px;
        line-height: 1.8;
        position: relative;
        z-index: 1;
        max-width: 700px;
        margin-left: auto;
        margin-right: auto;
    }

    .features-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 24px;
        margin: 50px auto;
        max-width: 1000px;
        position: relative;
        z-index: 1;
    }

    .feature-card {
        background: linear-gradient(135deg, rgba(212, 175, 55, 0.08), rgba(167, 139, 250, 0.08));
        padding: 30px 24px;
        border-radius: 14px;
        border: 1px solid rgba(212, 175, 55, 0.2);
        transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        position: relative;
        overflow: hidden;
    }

    .feature-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 3px;
        background: linear-gradient(90deg, var(--primary), transparent);
        opacity: 0;
        transition: opacity 0.3s ease;
    }

    .feature-card:hover {
        border-color: rgba(212, 175, 55, 0.4);
        box-shadow: 0 12px 36px rgba(212, 175, 55, 0.2);
        transform: translateY(-6px);
        background: linear-gradient(135deg, rgba(212, 175, 55, 0.12), rgba(167, 139, 250, 0.12));
    }

    .feature-card:hover::before {
        opacity: 1;
    }

    .feature-card .icon {
        font-size: 42px;
        margin-bottom: 16px;
        display: inline-block;
        transition: transform 0.3s ease;
    }

    .feature-card:hover .icon {
        transform: scale(1.15) rotate(5deg);
    }

    .feature-card h3 {
        color: var(--primary);
        margin-bottom: 12px;
        font-size: 17px;
        font-weight: 700;
    }

    .feature-card p {
        color: var(--text-secondary);
        font-size: 14px;
        line-height: 1.7;
    }

    .cta-buttons {
        display: flex;
        gap: 20px;
        justify-content: center;
        margin-top: 40px;
        position: relative;
        z-index: 1;
    }

    .cta-btn {
        padding: 16px 40px;
        border-radius: 12px;
        font-size: 14px;
        font-weight: 700;
        text-decoration: none;
        transition: all 0.35s cubic-bezier(0.4, 0, 0.2, 1);
        text-transform: uppercase;
        letter-spacing: 0.6px;
        border: 2px solid transparent;
        position: relative;
        overflow: hidden;
    }

    .cta-btn::before {
        content: '';
        position: absolute;
        top: 0;
        left: -100%;
        width: 100%;
        height: 100%;
        background: rgba(255, 255, 255, 0.1);
        transition: left 0.3s ease;
        z-index: -1;
    }

    .cta-btn:hover::before {
        left: 100%;
    }

    .cta-btn.primary {
        background: linear-gradient(135deg, var(--primary), var(--primary-dark));
        color: var(--bg-dark);
        box-shadow: 0 8px 24px rgba(212, 175, 55, 0.25);
    }

    .cta-btn.primary:hover {
        transform: translateY(-4px);
        box-shadow: 0 14px 40px rgba(212, 175, 55, 0.4);
    }

    .cta-btn.secondary {
        background: linear-gradient(135deg, var(--accent), #9333ea);
        color: white;
        box-shadow: 0 8px 24px rgba(167, 139, 250, 0.25);
    }

    .cta-btn.secondary:hover {
        transform: translateY(-4px);
        box-shadow: 0 14px 40px rgba(167, 139, 250, 0.4);
    }

    .info-section {
        background: linear-gradient(135deg, rgba(212, 175, 55, 0.08), rgba(167, 139, 250, 0.08));
        padding: 50px;
        border-radius: 16px;
        border: 2px solid rgba(212, 175, 55, 0.2);
        margin: 50px auto;
        max-width: 1000px;
        box-shadow: 0 12px 40px rgba(0, 0, 0, 0.2);
    }

    .info-section h3 {
        color: var(--primary);
        margin-bottom: 24px;
        font-size: 24px;
        font-weight: 800;
    }

    .info-section p {
        color: var(--text-secondary);
        line-height: 1.8;
        margin-bottom: 16px;
        font-size: 15px;
    }

    .info-section ul {
        list-style: none;
        margin-top: 20px;
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 12px;
    }

    .info-section li {
        color: var(--text-secondary);
        padding: 12px 0;
        padding-left: 28px;
        position: relative;
        font-size: 14px;
        line-height: 1.6;
    }

    .info-section li:before {
        content: "✓";
        position: absolute;
        left: 0;
        color: var(--primary);
        font-weight: 700;
        font-size: 16px;
    }

    .cafeteria-image-section {
        max-width: 1200px;
        margin: 40px auto;
        padding: 0 20px;
        animation: slideInDown 0.8s ease-out;
    }

    .cafeteria-image-section img {
        width: 100%;
        height: auto;
        max-height: 500px;
        object-fit: cover;
        border-radius: 20px;
        box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
        border: 2px solid rgba(212, 175, 55, 0.2);
        transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    }

    .cafeteria-image-section img:hover {
        transform: scale(1.02);
        box-shadow: 0 30px 80px rgba(212, 175, 55, 0.3);
    }

    @keyframes slideInDown {
        from {
            opacity: 0;
            transform: translateY(-30px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    @media (max-width: 768px) {
        .hero-section {
            padding: 40px 20px;
        }

        .hero-section h2 {
            font-size: 28px;
        }

        .features-grid {
            grid-template-columns: 1fr;
        }

        .cta-buttons {
            flex-direction: column;
        }

        .cta-btn {
            width: 100%;
        }

        .cafeteria-image-section img {
            max-height: 300px;
        }
    }
</style>

<?php if (!$_user): ?>
<div class="cafeteria-image-section">
    <img src="/photo/Cafeteria.jpg" alt="TAR UMT Cafeteria - Modern Campus Dining">
</div>
<div class="hero-section">
    <h2>🍽️ Welcome to TAR UMT Cafeteria</h2>
    <p class="subtitle">
        Modern cloud-based platform for TAR UMT students 
        Order meals and snacks conveniently, skip the queues, and enjoy on-campus eats from 9AM to 5PM.
    </p>

    <div class="features-grid">
        <div class="feature-card">
            <div class="icon">⚡</div>
            <h3>Fast & Convenient</h3>
            <p>Place orders in seconds and skip long cafeteria queues during peak hours</p>
        </div>
        <div class="feature-card">
            <div class="icon">☁️</div>
            <h3>Cloud-Powered</h3>
            <p>AWS-hosted infrastructure ensuring reliability and availability Monday to Friday, 9AM to 5PM</p>
        </div>
        <div class="feature-card">
            <div class="icon">🔒</div>
            <h3>Secure & Safe</h3>
            <p>Enterprise-grade security protecting your personal information and sensitive data</p>
        </div>
    </div>

    <div class="cta-buttons">
        <a href="/user/login.php" class="cta-btn primary">Sign In</a>
        <a href="/user/register.php" class="cta-btn secondary">Create Account</a>
    </div>
</div>

<div class="info-section">
    <h3>Why Choose TAR UMT Cafeteria?</h3>
    <p>
        Our cloud-based ordering system is built on AWS to provide optimal performance, scalability, and security.
    </p>
    <ul>
        <li>Enjoy meals prepared by a skilled chef who knows how to create delicious dishes.</li>
        <li>We offer multiple convenient payment options and free delivery to suit your needs.</li>
        <li>Personalized recommendations based on your preferences</li>
        <li>No more waiting in long queues during lunch breaks</li>
        <li>Fresh, high-quality ingredients in every cup and scoop</li>
        <li>Clean and comfortable environment with well-kept seating and a pleasant atmosphere.</li>
    </ul>
</div>

<?php else: ?>
<div class="hero-section">
    <h2>Welcome back, <?= $_user->name ?>! 👋</h2>
    <p class="subtitle">
        Ready to order your favorite meals? Browse our menu and enjoy convenient campus dining.
    </p>
    <div class="cta-buttons">
        <a href="/product/list.php" class="cta-btn primary">Browse Menu</a>
        <?php if ($_user->role === 'student'): ?>
            <a href="/order/cart.php" class="cta-btn secondary">View Cart</a>
        <?php else: ?>
            <a href="/order/orderhistory.php" class="cta-btn secondary">View Orders</a>
        <?php endif ?>
    </div>
</div>
<?php endif ?>

<?php
include 'foot.php';
?>
