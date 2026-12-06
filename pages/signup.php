<!DOCTYPE html>
<html lang="en">
 <head>
  <meta charset="utf-8"/>
  <meta content="width=device-width, initial-scale=1" name="viewport"/>
  <title>
   Create your account | PowerWatch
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
      A smarter view of your household energy.
     </h1>
     <p>
      Start with a simple overview of consumption, prepaid spending, and the appliances that use the most electricity.
     </p>
    </div>
    <div class="auth-foot">
     ENERGY CLARITY STARTS HERE · EWIA
    </div>
   </section>
   <section class="auth-form-side">
    <div class="auth-form">
     <h2>
      Create your account
     </h2>
     <p>
      Create your account to start understanding your household energy.
     </p>
     <form data-demo-form="" data-success="Your account details have been submitted successfully.">
      <div class="field">
       <label>
        Full name
       </label>
       <input placeholder="Your full name" required="" type="text"/>
      </div>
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
       <input minlength="8" placeholder="Create a password" required="" type="password"/>
      </div>
      <div class="field">
       <label>
        Confirm password
       </label>
       <input minlength="8" placeholder="Repeat your password" required="" type="password"/>
      </div>
      <button class="btn" type="submit">
       Create account →
      </button>
     </form>
     <div class="auth-switch">
      Already have an account?
      <a href="login.php">
       Sign in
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
