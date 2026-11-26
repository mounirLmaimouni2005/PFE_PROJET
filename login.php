<?php
require_once 'config.php';
require_once 'classes/users.php';




/*
// 1. Initial Security: If the user is already logged in, redirect them out of the login page
if (isset($_SESSION['user_id'])) {
    if (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin') {
        header("Location:admin/admin-dashboard.php");
    } elseif (isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'owner') {
        header("Location: owner_profile.php");
    } else {
        header("Location: index.php");
    }
    exit();
}
*/


$errors = [];


// 2. Rate limiting protection (cleaning and monitoring login attempts in the last 60 seconds)
if (!isset($_SESSION['login_attempt'])) {
    $_SESSION['login_attempt'] = [];
}
$_SESSION['login_attempt'] = array_filter(
    $_SESSION['login_attempt'],
    fn($t) => $t > time() - 60
);



// If more than 5 attempts per minute, block the request
if (count($_SESSION['login_attempt']) >= 5) {
    die("Too many login attempts. Please wait 60 seconds.");
}

  //Handle form submission (POST request)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {

   // CSRF protection
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
        die("CSRF Token Invalid");
    }

    // Record the current attempt time in storage
    $_SESSION['login_attempt'][] = time();

    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

     // Initial input validation
    if (empty($email)) {
        $errors[] = "Email is required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format.";
    }

    if (empty($password)) {
        $errors[] = "Password is required.";
    }

     // 4. If inputs are clean, proceed to database validation
    if (empty($errors)) {
        
        $userObj = new users($pdo);
        $userData = $userObj->login($email, $password);

        if ($userData) {
          // Login successful! Regenerate session ID to protect against session hijacking          
        session_regenerate_id(true);

           // Store basic user data in session
            $_SESSION['user_id'] = $userData['id_user'];
            $_SESSION['user_name'] = $userData['name'];
            $_SESSION['user_role'] = $userData['role'];

          // Clear failed login attempts since the user successfully logged in
            unset($_SESSION['login_attempt']);

            

               // Inside login.php (after a successful login):
                if (isset($_SESSION['redirect_url']) && !empty($_SESSION['redirect_url'])) {
                    $destination = $_SESSION['redirect_url'];
                    
                    unset($_SESSION['redirect_url']); // Remove the variable from the session so it does not remain set
                     header("Location: " . $destination);
                    exit();
                } else {
                    if ($_SESSION['user_role'] === 'admin') {
                          header("Location: admin/admin-dashboard.php");
                    } elseif ($_SESSION['user_role'] === 'owner') {
                          header("Location: owner/myPropertiy.php");
                     } else {
                           header("Location: index.php");
                    }
                    exit();
                }
                
        } else {
             // Generic message to protect accounts from enumeration attacks
             $errors[] = "Invalid email or password.";
        }
    }
}

// Generate a new CSRF token if it does not exist in the session
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — Rentora</title>
    <!-- Google Fonts matching the homepage design system -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&family=Playfair+Display:ital,wght@0,500;0,600;1,400&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/main.css">
    <style>
        html, body {
            width: 100%;
            max-width: 100vw;
            overflow-x: hidden;
            margin: 0;
            padding: 0;
            background-color: #faf8f5;
        }

        .loginBody {
            display: flex;
            flex-direction: column;
            min-height: 100vh;
            width: 100%;
            max-width: 100vw;
            overflow-x: hidden;
            background-color: #faf8f5;
            font-family: 'Plus Jakarta Sans', 'Inter', sans-serif;
        }

        /* Solid White Polished Header for Login Page */
        .loginBody .main-header {
            background-color: #ffffff !important;
            border-bottom: 1px solid #e2e8f0;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
            min-height: 80px;
            padding: 0 5%;
        }

        .loginBody .main-header .logo-text {
            color: #0f172a !important;
        }

        .loginBody .main-header .nav-link {
            color: #475569 !important;
        }

        .loginBody .main-header .nav-link:hover,
        .loginBody .main-header .nav-link.active {
            color: #059669 !important;
        }

        .loginBody .main-header .mobile-menu-btn {
            color: #0f172a !important;
            background: #f1f5f9 !important;
            border: 1px solid #e2e8f0 !important;
        }

        /* Centered Page Container */
        .login-main-section {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            width: 100%;
            max-width: 100vw;
            padding: 40px 20px;
            box-sizing: border-box;
            overflow-x: hidden;
        }

        /* Responsive Login Card Wrapper */
        .loginBody .register-wrapper {
            display: flex;
            flex-direction: row;
            width: 100%;
            max-width: 920px;
            margin: 0 auto;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 24px;
            overflow: hidden;
            box-shadow: 0 20px 45px -10px rgba(15, 23, 42, 0.08);
            box-sizing: border-box;
            min-height: 480px;
        }

        /* Image Side */
        .loginBody .loginImage {
            width: 50%;
            flex-shrink: 0;
            background: linear-gradient(135deg, #059669, #047857);
            position: relative;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .loginBody .login-image {
            width: 100%;
            height: 100%;
            min-height: 480px;
            object-fit: cover;
            display: block;
        }

        /* Form Side */
        .loginBody .register-container {
            width: 50%;
            padding: 45px 40px;
            background: #ffffff;
            display: flex;
            flex-direction: column;
            justify-content: center;
            box-sizing: border-box;
        }

        .loginBody .register-container h2 {
            font-size: 26px;
            font-weight: 700;
            color: #0f172a;
            font-family: 'Playfair Display', Georgia, serif;
            text-align: left;
            margin-bottom: 24px;
            background: none;
            -webkit-background-clip: unset;
            background-clip: unset;
        }

        .loginBody .register-container input {
            width: 100%;
            padding: 14px 16px;
            border: 1.5px solid #e2e8f0;
            border-radius: 12px;
            font-size: 15px;
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #f8fafc;
            outline: none;
            margin-bottom: 16px;
            box-sizing: border-box;
            transition: all 0.2s ease;
        }

        .loginBody .register-container input:focus {
            border-color: #059669;
            background-color: #ffffff;
            box-shadow: 0 0 0 3px rgba(5, 150, 105, 0.12);
        }

        .loginBody .btnLogin {
            width: 100%;
            padding: 14px;
            background: #059669;
            color: #ffffff;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            font-family: 'Plus Jakarta Sans', sans-serif;
            cursor: pointer;
            box-shadow: 0 4px 14px rgba(5, 150, 105, 0.25);
            transition: all 0.2s ease;
            margin-top: 8px;
        }

        .loginBody .btnLogin:hover {
            background: #047857;
            transform: translateY(-1px);
            box-shadow: 0 6px 18px rgba(5, 150, 105, 0.35);
        }

        .loginBody .register-container p {
            margin-top: 20px;
            text-align: center;
            font-size: 14px;
            color: #64748b;
        }

        .loginBody .register-container p a {
            color: #059669;
            font-weight: 600;
            text-decoration: none;
        }

        .loginBody .register-container p a:hover {
            text-decoration: underline;
        }

        /* Responsive Breakpoints for Tablet & Mobile */
        @media (max-width: 860px) {
            .login-main-section {
                padding: 30px 16px;
            }

            .loginBody .register-wrapper {
                flex-direction: column;
                max-width: 440px;
                min-height: auto;
                border-radius: 20px;
            }

            .loginBody .loginImage {
                width: 100%;
                height: 180px;
            }

            .loginBody .login-image {
                min-height: 180px;
                height: 180px;
            }

            .loginBody .register-container {
                width: 100%;
                padding: 32px 24px;
            }

            .loginBody .register-container h2 {
                font-size: 22px;
                text-align: center;
                margin-bottom: 20px;
            }
        }

        @media (max-width: 480px) {
            .login-main-section {
                padding: 20px 12px;
            }

            .loginBody .register-wrapper {
                width: 100%;
                border-radius: 16px;
            }

            .loginBody .register-container {
                padding: 24px 18px;
            }
        }
    </style>
</head>
<body class="loginBody">
    <?php include "includes/header.php"; ?>

    <main class="login-main-section">
        <div class="register-wrapper">
            <div class="loginImage">
                <img src="assets/images/contactImage.png" alt="Rentora Login" class="login-image">
            </div>

            <div class="register-container">
                <h2>Login to Your Account</h2>

                <?php if (!empty($errors)) : ?>
                    <div style="background: #fef2f2; border-left: 3px solid #ef4444; padding: 12px; border-radius: 10px; margin-bottom: 20px; color: #dc2626; font-size: 14px;">
                        <?php foreach ($errors as $error) : ?>
                            <p style="margin: 2px 0; color: #dc2626;"><?= htmlspecialchars($error) ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" autocomplete="off">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>">

                    <div class="email">
                        <input type="email" name="email" value="<?= isset($email) ? htmlspecialchars($email) : '' ?>" required placeholder="Enter your email...">
                    </div>

                    <div class="password">
                        <input type="password" name="password" required placeholder="Enter your password...">
                    </div>

                    <button type="submit" name="login" class="btnLogin">Log In</button>
                </form>

                <p>Don't have an account? <a href="register.php">Sign up here</a></p>
            </div>
        </div>
    </main>

    <?php include "includes/footer.php"; ?>
</body>
</html>