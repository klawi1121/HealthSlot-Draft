<?php
include_once("session.php");
require_csrf_post();
include_once("connection.php");

date_default_timezone_set('Asia/Manila');

if (!isset($_POST['sign_up'])) {
    header('Location: register.php');
    exit();
}

// Reads a text field safely: a missing field or a tampered one (such as fname[]) becomes ''
function post($key) {
    $value = $_POST[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

// Goes back to the form with the message. The typed values are kept,
// but passwords and the photo are not.
function fail($message) {
    $old = [];
    foreach (['fname', 'mname', 'lname', 'email', 'uname', 'birthday', 'address', 'sex', 'contactnum'] as $key) {
        $old[$key] = post($key);
    }
    $_SESSION['register_error'] = $message;
    $_SESSION['register_old'] = $old;
    header('Location: register.php');
    exit();
}

$fname = post('fname');
$mname = post('mname');
$lname = post('lname');
$email = post('email');
$uname = post('uname');
$birthday = post('birthday');
$address = post('address');
$sex = post('sex');
$contactnum = post('contactnum');

// Passwords are not trimmed, spaces can be part of a password
$pword = is_string($_POST['pword'] ?? null) ? $_POST['pword'] : '';
$cpword = is_string($_POST['cpword'] ?? null) ? $_POST['cpword'] : '';

// ---------- Required fields ----------
if ($fname === '' || $lname === '' || $email === '' || $uname === '' || $birthday === '' ||
    $address === '' || $sex === '' || $contactnum === '' || $pword === '' || $cpword === '') {
    fail('Please fill in all required fields.');
}

// ---------- Names ----------
$namePattern = '/^\p{L}[\p{L} .\'-]*$/u';
if (!preg_match($namePattern, $fname) || !preg_match($namePattern, $lname) ||
    ($mname !== '' && !preg_match($namePattern, $mname))) {
    fail('Names can only contain letters, spaces, periods, hyphens and apostrophes.');
}
if (mb_strlen($fname) > 50 || mb_strlen($mname) > 50 || mb_strlen($lname) > 50) {
    fail('A name is too long (maximum 50 characters).');
}

// ---------- Email and username ----------
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fail('Please enter a valid email address.');
}
if (mb_strlen($email) > 100) {
    fail('The email address is too long (maximum 100 characters).');
}
if (!preg_match('/^[A-Za-z0-9_.]{4,30}$/', $uname)) {
    fail('Username must be 4 to 30 characters: letters, numbers, underscore, or period.');
}
// "admin" belongs to the first administrator
if (strcasecmp($uname, 'admin') === 0) {
    fail('That username is reserved.');
}

// ---------- Birthday (age is worked out from it, so the two can never disagree) ----------
$bd = DateTime::createFromFormat('!Y-m-d', $birthday);
if (!$bd || $bd->format('Y-m-d') !== $birthday) {
    fail('Please enter a valid birthday.');
}
$today = new DateTime('today');
if ($bd > $today) {
    fail('Your birthday cannot be in the future.');
}
$age = $bd->diff($today)->y;
if ($age > 120) {
    fail('Please enter a valid birthday.');
}

// ---------- Sex, address and contact number ----------
if (!in_array($sex, ['male', 'female'], true)) {
    fail('Invalid selection for sex.');
}
if (mb_strlen($address) > 100) {
    fail('The address is too long (maximum 100 characters).');
}
if (!preg_match('/^\+?[0-9]{10,13}$/', $contactnum)) {
    fail('Contact number must be 10 to 13 digits.');
}

// ---------- Password ----------
if (strlen($pword) < 8) {
    fail('Password must be at least 8 characters.');
}
if ($pword !== $cpword) {
    fail('Passwords do not match. Please try again.');
}

// ---------- Username and email must be unused by residents, staff AND admins ----------
$check = $conn->prepare("SELECT uname, email FROM resident_tbl WHERE uname = :u1 OR email = :e1
                         UNION ALL
                         SELECT uname, email FROM staff_tbl WHERE uname = :u2 OR email = :e2");
$check->execute([':u1' => $uname, ':e1' => $email, ':u2' => $uname, ':e2' => $email]);
$taken = $check->fetchAll(PDO::FETCH_ASSOC);

foreach ($taken as $row) {
    if (strcasecmp($row['uname'], $uname) === 0) {
        fail('That username is already registered.');
    }
}
if (count($taken) > 0) {
    fail('That email address is already registered.');
}

// ---------- Photo (optional) ----------
$newname = '';
$target = '';
$upload = $_FILES['pictureko'] ?? null;
$hasPhoto = is_array($upload) && ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;

if ($hasPhoto) {
    if (in_array($upload['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
        fail('The photo is too large (maximum 1 MB).');
    }
    if ($upload['error'] !== UPLOAD_ERR_OK
        || !is_string($upload['name'] ?? null)
        || !is_string($upload['tmp_name'] ?? null)
        || !is_int($upload['size'] ?? null)) {
        fail('The photo could not be uploaded. Please try again.');
    }

    $imgFile = $upload['name'];
    $tempName = $upload['tmp_name'];
    $imgSize = $upload['size'];
    $imgExt = strtolower(pathinfo($imgFile, PATHINFO_EXTENSION));
    $validTypes = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'gif' => 'image/gif'
    ];
    $imageInfo = is_uploaded_file($tempName) ? @getimagesize($tempName) : false;

    if (!isset($validTypes[$imgExt]) || $imageInfo === false || ($imageInfo['mime'] ?? '') !== $validTypes[$imgExt]) {
        fail('Only valid JPG, PNG and GIF photos are allowed.');
    }
    if ($imgSize <= 0 || $imgSize >= 1000000) {
        fail('The photo is too large (maximum 1 MB).');
    }

    $directory = __DIR__ . DIRECTORY_SEPARATOR . 'pictures' . DIRECTORY_SEPARATOR;
    do {
        $newname = bin2hex(random_bytes(16)) . '.' . $imgExt;
        $target = $directory . $newname;
    } while (file_exists($target));

    if (!move_uploaded_file($tempName, $target)) {
        fail('The photo could not be saved. Please try again.');
    }
}

// ---------- Save ----------
try {
    $query = $conn->prepare("INSERT INTO resident_tbl (fname, mname, lname, email, uname, age, birthday, address, sex, contactnum, password, photo)
        VALUES (:fname, :mname, :lname, :email, :uname, :age, :birthday, :address, :sex, :contactnum, :password, :photo)");
    $query->execute([
        ':fname' => $fname,
        ':mname' => $mname,
        ':lname' => $lname,
        ':email' => $email,
        ':uname' => $uname,
        ':age' => $age,
        ':birthday' => $birthday,
        ':address' => $address,
        ':sex' => $sex,
        ':contactnum' => $contactnum,
        ':password' => password_hash($pword, PASSWORD_DEFAULT),
        ':photo' => $newname
    ]);
} catch (PDOException $e) {
    if ($target !== '' && is_file($target)) {
        unlink($target);
    }
    // 1062 = duplicate entry (someone registered the same username or email a moment ago)
    if ((int)($e->errorInfo[1] ?? 0) === 1062) {
        fail('That username or email is already registered.');
    }
    error_log('HealthSlot resident registration failed: ' . $e->getMessage());
    fail('Could not create the account. Please try again.');
}

unset($_SESSION['register_error'], $_SESSION['register_old']);
header('Location: login.php?registered=1');
exit();
