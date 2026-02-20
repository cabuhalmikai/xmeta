<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
session_start();
require_once "db_connect.php";

if (isset($_POST['register'])) {
    $name     = trim($_POST['register_name']);
    $email    = trim($_POST['register_email']);
    $phone    = trim($_POST['register_phone']);
    $password = $_POST['register_password'];
    $confirm  = $_POST['register_confirm'];

    if ($password !== $confirm) {
        echo "<script>
            alert('⚠️ Passwords do not match!');
            document.addEventListener('DOMContentLoaded',()=>{showRegisterModal();});
        </script>";
    } else {
        $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $stmt->store_result();

        if ($stmt->num_rows > 0) {
            echo "<script>
                alert('⚠️ Email already registered!');
                document.addEventListener('DOMContentLoaded',()=>{showRegisterModal();});
            </script>";
        } else {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (name, email, phone, password) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $name, $email, $phone, $hashed);

            if ($stmt->execute()) {
                echo "<script>
                    alert('✅ Registered successfully! Please login.');
                    document.addEventListener('DOMContentLoaded',()=>{showLoginModal();});
                </script>";
            } else {
                echo "<script>
                    alert('⚠️ Registration failed!');
                    document.addEventListener('DOMContentLoaded',()=>{showRegisterModal();});
                </script>";
            }
        }
        $stmt->close();
    }
}

if (isset($_POST['login'])) {
    $email    = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT id, name, password FROM users WHERE email = ? LIMIT 1");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    $error = false;

    if ($result->num_rows === 0) {
        $error = true; 
    } else {
        $user = $result->fetch_assoc();
        if (!password_verify($password, $user['password'])) {
            $error = true; 
        }
    }

    if ($error) {
        echo "<script>
            alert('⚠️ Email or password is incorrect!');
            document.addEventListener('DOMContentLoaded',()=>{showLoginModal();});
        </script>";
    } else {
        $_SESSION['user_id']   = $user['id'];
        $_SESSION['user_name'] = $user['name'];

        $update = $conn->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
        $update->bind_param("i", $user['id']);
        $update->execute();

        echo "<script>
            window.location.href='dashboard.php';
        </script>";
    }
}


if (isset($_POST['send_reset_code'])) {
    $email = trim($_POST['reset_email']);

    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $stmt->store_result();

    if ($stmt->num_rows === 0) {
        echo "<script>
            alert('⚠️ Email not found!');
            document.addEventListener('DOMContentLoaded', () => {
                showLoginModal();
                showForgotModal(1);
            });
        </script>";
    } else {
        $_SESSION['reset_email'] = $email;
        $_SESSION['reset_code']  = rand(100000, 999999);

        echo "<script>
            alert('✅ Reset code: {$_SESSION['reset_code']}');
            document.addEventListener('DOMContentLoaded',()=>{showForgotModal(2);});
        </script>";
    }
    $stmt->close();
}

if (isset($_POST['reset_password'])) {
    if ($_POST['reset_code'] != $_SESSION['reset_code']) {
        echo "<script>
            alert('❌ Invalid reset code!');
            document.addEventListener('DOMContentLoaded',()=>{showForgotModal(2);});
        </script>";
    } elseif ($_POST['new_password'] !== $_POST['confirm_password']) {
        echo "<script>
            alert('⚠️ Passwords do not match!');
            document.addEventListener('DOMContentLoaded',()=>{showForgotModal(2);});
        </script>";
    } else {
        $hashed = password_hash($_POST['new_password'], PASSWORD_DEFAULT);
        $stmt = $conn->prepare("UPDATE users SET password = ? WHERE email = ?");
        $stmt->bind_param("ss", $hashed, $_SESSION['reset_email']);
        $stmt->execute();

        unset($_SESSION['reset_email'], $_SESSION['reset_code']);

        echo "<script>
            alert('✅ Password reset successful!');
            document.addEventListener('DOMContentLoaded',()=>{showLoginModal();});
        </script>";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>X-Meta</title>
<link rel="stylesheet" href="frontpage.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>

<header class="top-row">
  <div class="top-header">
    <img src="xmeta-.png" alt="Logo">
    <img src="logo.png" class="logo">
  </div>
  <nav>
    <a href="#" id="login-btn">Login</a>
  </nav>
</header>

<section class="hero">
  <div class="hero-text">
    <h1>Welcome to X-Meta</h1>
  </div>
</section>

<div id="auth-modal" class="modal">
  <div class="modal-content">
    <form id="login-form" method="POST">
      <span class="close">&times;</span>
      <h2>Login</h2>
      <input name="email" type="email" placeholder="Email" required autocomplete="off"/>
      <input name="password" type="password" placeholder="Password" required />
        <div class="forgot-container">
          <a href="#" id="forgot-link">Forgot Password?</a>
        </div>
      <button type="submit" name="login" id="user-login-btn">LOG IN</button>
      <p class="switch">Don’t have an account? <a href="#" id="show-register">Register here</a></p>
    </form>

    <form id="register-form" method="POST" style="display:none;">
      <span class="back">&larr;</span>
      <span class="close">&times;</span>
      <h2>Register</h2>
      <input name="register_name" type="text" placeholder="Name" required autocomplete="off"
        pattern="^[A-Za-z\s]+$" title="Name must contain letters only"
        oninput="this.value = this.value.replace(/[^A-Za-z\s]/g, '')">
      <input name="register_email" type="email" placeholder="Email" required autocomplete="off"/>
      <input name="register_phone" type="tel" placeholder="Phone Number (09xxxxxxxxx)" required autocomplete="off"
        pattern="^09\d{9}$" maxlength="11"
        oninput="this.value=this.value.replace(/[^0-9]/g,'').slice(0,11);"
        title="Enter a valid 11-digit phone number starting with 09">
      <div class="password-wrapper">
        <input id="register_password" name="register_password" type="password" placeholder="Password" required
          pattern="^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).{8,}$"
          title="Must contain at least 8 characters, including uppercase, lowercase, number, and special character">
        <i class="fa fa-eye toggle-pass" onclick="togglePassword('register_password', this)"></i>
      </div>
      <div class="password-wrapper">
        <input id="register_confirm" name="register_confirm" type="password" placeholder="Confirm Password" required/>
        <i class="fa fa-eye toggle-pass" onclick="togglePassword('register_confirm', this)"></i>
      </div>
      <button type="submit" name="register">REGISTER</button>
      <div class="terms-container">
        <label>
          By registering, you are agree to our <a href="#" id="terms-link">Terms & Conditions</a>
        </label>
      </div>
      <p class="switch">Already have an account? <a href="#" id="show-login">Login here</a></p>
    </form>
  </div>
</div>

<div id="forgot-modal" class="modal">
  <div class="modal-content">
    <span class="close">&times;</span>
    <h2>Forgot Password</h2>
    <form id="forgot-step1" method="POST">
      <input type="email" name="reset_email" placeholder="Enter your registered Email" required autocomplete="off"/>
      <button type="submit" name="send_reset_code" class="btn-primary">Send Code</button>
    </form>
    <form id="forgot-step2" method="POST" style="display:none; margin-top:10px;">
      <input type="text" name="reset_code" placeholder="Enter 6-digit code" maxlength="6" required autocomplete="off"/>
      <input type="password" name="new_password" placeholder="New Password" required
        pattern="^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).{8,}$"
        title="Must contain at least 8 characters, including uppercase, lowercase, number, and special character"/>
      <input type="password" name="confirm_password" placeholder="Confirm New Password" required/>
      <small id="password-hint" style="display:block; margin-bottom:10px; color:white; text-align:center;">
        Password must include uppercase, lowercase, number, special character, and be at least 8 characters long.
      </small>
      <button type="submit" name="reset_password" class="btn-success">Reset Password</button>
    </form>
  </div>
</div>

<div id="terms-modal" class="modal">
  <div class="modal-content">
    <span class="close">&times;</span>
    <h2>Terms & Conditions</h2>
    <div class="terms-text" style="max-height: 400px; overflow-y: auto;">
      <p>
        Lorem ipsum dolor sit amet, consectetur adipiscing elit. Vivamus suscipit...
      </p>
    </div>
  </div>
</div>

<script>
  document.addEventListener("DOMContentLoaded", () => {
  const loginBtn     = document.getElementById("login-btn");
  const authModal    = document.getElementById("auth-modal");
  const forgotModal  = document.getElementById("forgot-modal");

  const loginForm    = document.getElementById("login-form");
  const registerForm = document.getElementById("register-form");

  const showRegister = document.getElementById("show-register");
  const showLogin    = document.getElementById("show-login");
  const backBtn      = registerForm.querySelector(".back");

  const forgotLink   = document.getElementById("forgot-link");

  const forgotStep1  = document.getElementById("forgot-step1");
  const forgotStep2  = document.getElementById("forgot-step2");

  const closeBtns    = document.querySelectorAll(".modal .close");

  loginBtn.addEventListener("click", e => {
    e.preventDefault();
    authModal.style.display = "flex";
    loginForm.style.display = "block";
    registerForm.style.display = "none";
  });

  showRegister.addEventListener("click", e => {
    e.preventDefault();
    loginForm.style.display = "none";
    registerForm.style.display = "block";
  });

  showLogin.addEventListener("click", e => {
    e.preventDefault();
    registerForm.style.display = "none";
    loginForm.style.display = "block";
  });

  backBtn.addEventListener("click", () => {
    registerForm.style.display = "none";
    loginForm.style.display = "block";
  });

  forgotLink.addEventListener("click", e => {
    e.preventDefault();
    forgotModal.style.display = "flex"; 
    forgotStep1.style.display = "block";
    forgotStep2.style.display = "none";
  });

  forgotStep1.addEventListener("submit", () => {
    setTimeout(() => {
      forgotStep1.style.display = "none";
      forgotStep2.style.display = "block";
    }, 300);
  });

  closeBtns.forEach(btn => {
    btn.addEventListener("click", () => {
      const modal = btn.closest(".modal");
      modal.style.display = "none";

      if (modal === forgotModal) {
        forgotStep1.style.display = "block";
        forgotStep2.style.display = "none";
      }
    });
  });

  window.addEventListener("click", e => {
    if (e.target === forgotModal) {
      forgotModal.style.display = "flex";
    }
    if (e.target === authModal) {
      authModal.style.display = "flex";
    }  
    if (e.target === termsModal) {
    termsModal.style.display = "flex";
    }
  });
});

const termsLink = document.getElementById("terms-link");
const termsModal = document.getElementById("terms-modal");

termsLink.addEventListener("click", e => {
  e.preventDefault();
  termsModal.style.display = "flex";
});

function togglePassword(id, icon) {
  const input = document.getElementById(id);
  if (input.type === "password") {
    input.type = "text";
    icon.classList.replace("fa-eye", "fa-eye-slash");
  } else {
    input.type = "password";
    icon.classList.replace("fa-eye-slash", "fa-eye");
  }
}

function showLoginModal() {
  const authModal = document.getElementById('auth-modal');
  authModal.style.display = 'flex';
  document.getElementById('login-form').style.display = 'block';
  document.getElementById('register-form').style.display = 'none';
}

function showRegisterModal() {
  const authModal = document.getElementById('auth-modal');
  authModal.style.display = 'flex';
  document.getElementById('login-form').style.display = 'none';
  document.getElementById('register-form').style.display = 'block';
}

function showForgotModal(step = 1) {
  const forgotModal = document.getElementById('forgot-modal');
  forgotModal.style.display = 'flex';
  document.getElementById('forgot-step1').style.display = step === 1 ? 'block' : 'none';
  document.getElementById('forgot-step2').style.display = step === 2 ? 'block' : 'none';
}

document.addEventListener("DOMContentLoaded", () => {

  const registerEmail     = document.querySelector('input[name="register_email"]');
  const registerPassword  = document.getElementById('register_password');
  const registerConfirm   = document.getElementById('register_confirm');
  const registerBtn       = document.querySelector('button[name="register"]');

function validateRegisterForm() {
  const emailPattern = /^[^\s@]+@([^\s@.]+\.)+[^\s@.]{2,}$/;
  const passwordPattern = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).{8,}$/;

  const emailValue = registerEmail.value.trim();

  let tldValid = true;
  if (emailValue.includes(".")) {
    const parts = emailValue.split(".");
    const last = parts[parts.length - 1];
    const secondLast = parts[parts.length - 2];
    if (last === secondLast) tldValid = false;
  }

  const emailValid = emailPattern.test(emailValue) && tldValid;
  const passwordValid = passwordPattern.test(registerPassword.value);
  const confirmValid = registerPassword.value === registerConfirm.value;

  if (emailValid && passwordValid && confirmValid) {
    registerBtn.disabled = false;
    registerBtn.style.opacity = 1;
    registerBtn.style.cursor = "pointer";
  } else {
    registerBtn.disabled = true;
    registerBtn.style.opacity = 0.5;
    registerBtn.style.cursor = "not-allowed";
  }
}

  registerEmail.addEventListener('input', validateRegisterForm);
  registerPassword.addEventListener('input', validateRegisterForm);
  registerConfirm.addEventListener('input', validateRegisterForm);

  const newPassword      = document.querySelector('input[name="new_password"]');
  const confirmPassword  = document.querySelector('input[name="confirm_password"]');
  const resetBtn         = document.querySelector('button[name="reset_password"]');

  function validateForgotForm() {
    const passwordPattern = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[\W_]).{8,}$/;

    const passwordValid = passwordPattern.test(newPassword.value);
    const confirmValid = newPassword.value === confirmPassword.value;

    if (passwordValid && confirmValid) {
      resetBtn.disabled = false;
      resetBtn.style.opacity = 1;
      resetBtn.style.cursor = "pointer";
    } else {
      resetBtn.disabled = true;
      resetBtn.style.opacity = 0.5;
      resetBtn.style.cursor = "not-allowed";
    }
  }

  newPassword.addEventListener('input', validateForgotForm);
  confirmPassword.addEventListener('input', validateForgotForm);

  registerBtn.disabled = true;
  registerBtn.style.opacity = 0.5;
  registerBtn.style.cursor = "not-allowed";

  resetBtn.disabled = true;
  resetBtn.style.opacity = 0.5;
  resetBtn.style.cursor = "not-allowed";

});
</script>
</body>
</html>
