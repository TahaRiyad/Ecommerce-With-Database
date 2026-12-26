<?php 

include 'inc/header.php';
include 'helpers/helper.php'; 
include 'inc/auth.php';
require_once 'helpers/security.php';
?>


<div class="card-body px-5 py-5" style="background-color:darkgray;">
  <h3 class="card-title text-left mb-3">Register</h3>

  <?php include 'inc/errors.php' ?>

  <form action="handle/handleRegister.php" method="POST">
    <?= csrfField() ?>
    <div class="form-group">
      <label>Username</label>
      <input name="username" type="text" class="form-control p_input" value="<?= oldValue('username') ?>" required>
    </div>
    <div class="form-group">
      <label>Email</label>
      <input name="email" type="email" class="form-control p_input" value="<?= oldValue('email') ?>" required>
    </div>
    <div class="form-group">
      <label>Password</label>
      <input name="password" type="password" autocomplete="new-password" minlength="8" required class="form-control p_input">
    </div>
    <div class="form-group">
      <label>Phone</label>
      <input name="phone" type="text" class="form-control p_input" value="<?= oldValue('phone') ?>" required>
    </div>
    <div class="form-group">
      <label>Address</label>
      <input name="address" type="text" class="form-control p_input" value="<?= oldValue('address') ?>" required>
    </div>

    <div class="form-group d-flex align-items-center justify-content-between">
      <div class="form-check">

        <div class="text-center">
          <button type="submit" name="register" class="btn btn-primary btn-block enter-btn">Signup</button>
        </div>
        <p class="sign-up text-center">Already have an Account?<a href="login.php"> Login</a></p>
        <p class="terms">By creating an account you are accepting our<a href="shop.php"> Terms & Conditions</a></p>
  </form>
</div>
</div>
</div>
<!-- content-wrapper ends -->
</div>
<!-- row ends -->
</div>
<!-- page-body-wrapper ends -->
</div>


<?php include 'inc/footer.php' ?>

