<?php
include_once("session.php");

date_default_timezone_set('Asia/Manila');

$error = $_SESSION['register_error'] ?? '';
$old = $_SESSION['register_old'] ?? [];
unset($_SESSION['register_error'], $_SESSION['register_old']);

// Value typed before the last error (passwords and the photo are never kept)
function old($key, $old) {
    return htmlspecialchars((string)($old[$key] ?? ''), ENT_QUOTES, 'UTF-8');
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="style.css">

<title>Registration Form</title>

</head>
<body class="registration-page">
<main class="registration-shell">
    <header>
        <h1>Create Account</h1>
        <p>Fill in your information below. Fields marked * are required.</p>
    </header>

    <?php if ($error !== ''): ?>
        <p class="error"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></p>
    <?php endif; ?>

    <div class="card">
        <form action="register_logic.php" method="post" enctype="multipart/form-data">
            <?= csrf_field(); ?>
            <div class="grid-2">
                <div class="field">
                    <label for="fname">First name *</label>
                    <input type="text" placeholder="Firstname" id="fname" name="fname" maxlength="50" value="<?php echo old('fname', $old); ?>" required>
                </div>
                <div class="field">
                    <label for="mname">Middle name</label>
                    <input type="text" placeholder="Middlename" id="mname" name="mname" maxlength="50" value="<?php echo old('mname', $old); ?>">
                </div>
                <div class="field">
                    <label for="lname">Last name *</label>
                    <input type="text" placeholder="Lastname" id="lname" name="lname" maxlength="50" value="<?php echo old('lname', $old); ?>" required>
                </div>
                <div class="field">
                    <label for="email">Email *</label>
                    <input type="email" placeholder="Email" id="email" name="email" maxlength="100" value="<?php echo old('email', $old); ?>" required>
                </div>
                <div class="field">
                    <label for="uname">Username *</label>
                    <input type="text" placeholder="Username" id="uname" name="uname" maxlength="30" pattern="[A-Za-z0-9_.]{4,30}"
                           title="4 to 30 characters: letters, numbers, underscore or period" value="<?php echo old('uname', $old); ?>" required>
                    <span class="muted">4 to 30 characters: letters, numbers, _ or .</span>
                </div>
                <div class="field">
                    <label for="birthday">Birthday *</label>
                    <input type="date" id="birthday" name="birthday" max="<?php echo date('Y-m-d'); ?>" value="<?php echo old('birthday', $old); ?>" required>
                </div>
                <div class="field span-2">
                    <label for="address">Address *</label>
                    <input type="text" placeholder="Address" id="address" name="address" maxlength="100" value="<?php echo old('address', $old); ?>" required>
                </div>
                <div class="field">
                    <label for="sex">Sex *</label>
                    <select name="sex" id="sex" required>
                        <option value="" disabled <?php echo (($old['sex'] ?? '') === '') ? 'selected' : ''; ?>>Select sex</option>
                        <option value="male" <?php echo (($old['sex'] ?? '') === 'male') ? 'selected' : ''; ?>>Male</option>
                        <option value="female" <?php echo (($old['sex'] ?? '') === 'female') ? 'selected' : ''; ?>>Female</option>
                    </select>
                </div>
                <div class="field">
                    <label for="contactnum">Contact number *</label>
                    <input type="text" inputmode="tel" placeholder="+63 or 09" id="contactnum" name="contactnum" maxlength="13" pattern="\+?[0-9]{10,13}"
                           title="10 to 13 digits" value="<?php echo old('contactnum', $old); ?>" required>
                </div>
                <div class="field">
                    <label for="pword">Password *</label>
                    <input type="password" placeholder="Password" id="pword" name="pword" minlength="8" required>
                    <span class="muted">At least 8 characters.</span>
                </div>
                <div class="field">
                    <label for="cpword">Confirm password *</label>
                    <input type="password" placeholder="Confirm password" id="cpword" name="cpword" minlength="8" required>
                </div>
                <div class="field span-2">
                    <label for="pictureko">Photo (optional)</label>
                    <input type="file" id="pictureko" name="pictureko" accept="image/jpeg,image/png,image/gif">
                    <span class="muted">
                        JPG, PNG or GIF, smaller than 1 MB. You can add or change it later in Edit Profile.
                        <?php if ($error !== ''): ?>If you chose a photo, please choose it again.<?php endif; ?>
                    </span>
                </div>
            </div>

            <div class="button-row">
                <input type="submit" value="Sign Up" name="sign_up">
                <a class="btn btn-outline" href="login.php">Cancel</a>
            </div>
        </form>
    </div>
</main>
</body>
</html>
