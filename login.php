
<?php 
include 'inc/header.php';
include 'helpers/helper.php';
include 'inc/auth.php';
require_once 'helpers/security.php';

?>

              <div class="card-body px-5 py-5" style="background-color:darkgray;">
                <h3 class="card-title text-left mb-3">Login</h3>

                <?php include 'inc/errors.php' ?>
                
                <form action="handle/handleLogin.php" method="POST">
                  <?= csrfField() ?>
                  <div class="form-group">
                    <label>email *</label>
                    <input name="email" type="email" autocomplete="email" required class="form-control p_input" value="<?= oldValue('email') ?>">
                  </div>
                  <div class="form-group">
                    <label>Password *</label>
                    <input name="password" type="password" autocomplete="current-password" required class="form-control p_input" >
                  </div>
                  <div class="text-center">
                    <button name="login" type="submit" class="btn btn-primary btn-block enter-btn">Login</button>
                  </div>
                  <p class="sign-up">Don't have an Account?<a href="signup.php"> Sign Up</a></p>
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