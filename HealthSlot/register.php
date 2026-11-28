<?php
include_once("session.php");
$error = $_SESSION['register_error'] ?? '';
unset($_SESSION['register_error']);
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
        <p>Fill in your information below.</p>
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
                    <input type="text" placeholder="Firstname" id="fname" name="fname" required>
                </div>
                <div class="field">
                    <label for="mname">Middle name</label>
                    <input type="text" placeholder="Middlename" id="mname" name="mname">
                </div>
                <div class="field">
                    <label for="lname">Last name *</label>
                    <input type="text" placeholder="Lastname" id="lname" name="lname" required>
                </div>
                <div class="field">
                    <label for="email">Email *</label>
                    <input type="email" placeholder="Email" id="email" name="email" required>
                </div>
                <div class="field">
                    <label for="uname">Username *</label>
                    <input type="text" placeholder="Username" id="uname" name="uname" required>
                </div>
                <div class="field">
                    <label for="age">Age *</label>
                    <input type="number" placeholder="Age" id="age" name="age" required>
                </div>
                <div class="field">
                    <label for="birthday">Birthday *</label>
                    <input type="date" placeholder="Birthday" id="birthday" name="birthday" required>
                </div>
                <div class="field">
                    <label for="address">Address *</label>
                    <input type="text" placeholder="Address" id="address" name="address" required>
                </div>
                <div class="field">
                    <label for="sex">Sex *</label>
                    <select name="sex" id="sex" required>
                    <option value="" disabled selected>Select sex</option>
                    <option value="male">Male</option>
                    <option value="female">Female</option>
                    </select>
                </div>
                <div class="field">
                    <label for="contactnum">Contact number *</label>
                    <input type="number" placeholder="Contact Number" id="contactnum" name="contactnum" required>
                </div>
                <div class="field">
                    <label for="pword">Password *</label>
                    <input type="password" placeholder="Password" id="pword" name="pword" required >
                </div>
                <div class="field">
                    <label for="cpword">Confirm password *</label>
                    <input type="password" placeholder="Password" id="cpword" name="cpword" required >
                </div>
                <div class="field span-2">
                    <label for="pictureko">Photo *</label>
                    <input type="file" id="pictureko" name="pictureko" accept="image/*" required>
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