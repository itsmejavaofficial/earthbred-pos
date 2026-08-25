<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Earthbred Coffee Studio - Login</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&family=Montserrat:wght@400;600;700;800&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset('css/style.css') ?>?v=1.0.0">
    <link rel="stylesheet" href="<?= asset('css/pos-modal.css') ?>?v=1.0.0">
    <link rel="stylesheet" href="<?= asset('css/ios26-theme.css') ?>?v=1.0.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <meta name="csrf-token" content="<?= csrf_token() ?>">
</head>
<body>
    <div class="login-container">
        <!-- Animated Floating Visual Card (Left) -->
        <div class="login-visual-wrapper">
            <div class="login-visual-card">
                <div class="card-bg"></div>
                <div class="card-overlay"></div>
                <div class="visual-glass-badge">
                    <i class="fa-solid fa-mug-hot"></i> Earthbred Coffee Studio
                </div>
                <div class="visual-caption">
                    <p>Brewing excellence</p>
                    <span>behind every perfect cup.</span>
                </div>
            </div>
        </div>
        
        <!-- Floating Form Card (Right) -->
        <div class="login-form-section">
            <div class="form-wrapper">
                
                <div class="logo-container">
                    <h1 class="logo-main">earthbred</h1>
                    <p class="logo-sub">Coffee Studio</p>
                </div>
                
                <div class="heading-container">
                    <h2 class="main-heading">Brewing<br>excellence<br>behind every cup.</h2>
                    <img src="<?= asset('images/cup.png') ?>" alt="Coffee Cup" class="coffee-cup-image">
                </div>

                <form class="login-form">
                    <div class="input-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" placeholder="enter your email..." required>
                    </div>

                    <div class="input-group">
                        <label for="password">Password</label>
                        <div class="password-input-wrapper">
                            <input type="password" id="password" name="password" placeholder="enter your password..." required>
                            <i class="fa-regular fa-eye password-toggle"></i>
                        </div>
                        <a href="#" class="forgot-password">Forgot password?</a>
                    </div>

                    <button type="submit" class="login-btn">Log In</button>
                </form>

            </div>
        </div>
    </div>
    <script src="<?= asset('js/pos-modal.js') ?>?v=1.0.0"></script>
    <script src="<?= asset('js/script.js') ?>?v=1.0.0"></script>
</body>
</html>
