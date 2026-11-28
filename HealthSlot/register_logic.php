<?php
include_once("session.php");
require_csrf_post();
include_once("connection.php");

if(isset($_POST['sign_up'])){
	$firstname = $_POST['fname'];
	$mname = $_POST['mname'];
	$lastname = $_POST['lname'];
	$email = $_POST['email'];
	$uname = $_POST['uname'];
    $age = $_POST['age'];
	$birthday = $_POST['birthday'];
    $address = $_POST['address'];
	$sex = $_POST['sex'];
	$contactnum = $_POST['contactnum'];

	$pword = $_POST['pword'];
	$cpword = $_POST['cpword'];
	if(empty($pword) || empty($cpword)){
		$_SESSION['register_error'] = 'Error: Both password fields are required!';
		header('Location: register.php');
		exit();
	}
	elseif ($pword !== $cpword) {
		$_SESSION['register_error'] = 'Error: Passwords do not match! Please try again.';
		header('Location: register.php');
		exit();
	}

	$check_query = $conn->prepare("SELECT uname, email FROM resident_tbl WHERE uname = :uname OR email = :email LIMIT 1");
	$check_query->execute([
		':uname' => $uname,
		':email' => $email
	]);
	$existing_record = $check_query->fetch(PDO::FETCH_ASSOC);

	if ($existing_record) {
		if (strcasecmp($existing_record['uname'], $uname) === 0) {
			$_SESSION['register_error'] = 'Error: Username is already registered!';
		} elseif (strcasecmp($existing_record['email'], $email) === 0) {
			$_SESSION['register_error'] = 'Error: Email address is already registered!';
		}
		header('Location: register.php');
		exit(); 
	}

	$hashed_pword = password_hash($pword, PASSWORD_DEFAULT);
	
    $upload = $_FILES['pictureko'] ?? null;
    if (!is_array($upload)
        || ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
        || !is_string($upload['name'] ?? null)
        || !is_string($upload['tmp_name'] ?? null)
        || !is_int($upload['size'] ?? null)) {
        $_SESSION['register_error'] = 'Please choose a valid profile photo.';
        header('Location: register.php');
        exit();
    }

    $imgFile = $upload['name'] ?? '';
    $tempName = $upload['tmp_name'] ?? '';
    $imgSize = (int)($upload['size'] ?? 0);
    $imgExt = strtolower(pathinfo($imgFile, PATHINFO_EXTENSION));
    $validTypes = [
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'gif' => 'image/gif'
    ];
    $imageInfo = is_uploaded_file($tempName) ? @getimagesize($tempName) : false;

    if (!isset($validTypes[$imgExt]) || $imageInfo === false || ($imageInfo['mime'] ?? '') !== $validTypes[$imgExt]) {
        $_SESSION['register_error'] = 'Sorry, only valid jpg, png and gif images are allowed.';
        header('Location: register.php');
        exit();
    }
    if ($imgSize <= 0 || $imgSize >= 1000000) {
        $_SESSION['register_error'] = 'Sorry, file is too large';
        header('Location: register.php');
        exit();
    }

    $directory = __DIR__ . DIRECTORY_SEPARATOR . 'pictures' . DIRECTORY_SEPARATOR;
    do {
        $newname = bin2hex(random_bytes(16)) . '.' . $imgExt;
        $target = $directory . $newname;
    } while (file_exists($target));

    if (!move_uploaded_file($tempName, $target)) {
        $_SESSION['register_error'] = 'The photo could not be saved. Please try again.';
        header('Location: register.php');
        exit();
    }

    try {
        $query = $conn->prepare("INSERT INTO resident_tbl (fname,mname,lname,email,uname,age,birthday,address,sex,contactnum,password,photo)
            VALUES (:pname,:pmname,:plname,:pemail,:puname,:paage,:pbirthday,:paddress,:psex,:pcontactnum,:ppword,:pic)");
        $query->execute([
            ':pname' => $firstname,
            ':pmname' => $mname,
            ':plname' => $lastname,
            ':pemail' => $email,
            ':puname' => $uname,
            ':paage' => $age,
            ':pbirthday' => $birthday,
            ':paddress' => $address,
            ':psex' => $sex,
            ':pcontactnum' => $contactnum,
            ':ppword' => $hashed_pword,
            ':pic' => $newname
        ]);
    } catch (PDOException $e) {
        if (is_file($target)) {
            unlink($target);
        }
        error_log('HealthSlot resident registration failed: ' . $e->getMessage());
        $_SESSION['register_error'] = 'Could not create the account. Please try again.';
        header('Location: register.php');
        exit();
    }

    header('Location: login.php');
    exit();
}
?>
