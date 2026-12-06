<!DOCTYPE html>
<html lang="en">
 <head>
  <meta charset="utf-8"/>
  <meta content="width=device-width, initial-scale=1" name="viewport"/>
  <title>
   Welcome back | PowerWatch
  </title>
  <link href="../assets/css/style.css" rel="stylesheet"/>
 </head>
 <body>
  <div class="auth-page">
   <section class="auth-visual">
    <a class="brand" href="login.php">
     <img alt="" src="../assets/images/logo/powerwatch-mark.svg"/>
     <span>
      PowerWatch
      <small>
       BY EWIA
      </small>
     </span>
    </a>
    <div class="auth-message">
     <h1>
      See your energy more clearly.
     </h1>
     <p>
      Track electricity use, understand your biggest energy consumers, and make informed household decisions.
     </p>
    </div>
    <div class="auth-foot">
     ENERGY CLARITY STARTS HERE · EWIA
    </div>
   </section>
   <section class="auth-form-side">
    <div class="auth-form">
     <h2>
      Welcome back
     </h2>
     <p>
      Welcome back. Sign in to continue to your dashboard.
     </p>
     <form id="loginForm">
      <div class="field">
       <label>
        Email address
       </label>
       <input placeholder="you@example.com" required="" type="email"/>
      </div>
      <div class="field">
       <label>
        Password
       </label>
       <input minlength="6" placeholder="Enter your password" required="" type="password"/>
      </div>
      <div style="display:flex;justify-content:flex-end;margin:2px 0 8px">
       <a class="text-link" href="#" onclick="showToast('Please contact your household administrator to reset your password.');return false">
        Forgot password?
       </a>
      </div>
      <button class="btn" type="submit">
       Sign in →
      </button>
     </form>
     <div class="auth-switch">
      New to PowerWatch?
      <a href="signup.php">
       Create an account
      </a>
     </div>
     
    </div>
   </section>
  </div>
  <div class="toast" id="toast">
  </div>
  <script src="../assets/js/main.js">
  </script>
 </body>
</html>
