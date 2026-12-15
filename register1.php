<?php


$genders = [
    'female' => 'زن',
    'male'   => 'مرد',
];
$interestsList = [
    'programming' => 'برنامه‌نویسی',
    'design'      => 'طراحی',
    'network'     => 'شبکه',
    'ai'          => 'هوش مصنوعی',
];

$errors = [];
$name = '';
$regEmail = '';
$password = '';
$confirm = '';
$gender = '';
$selected = [];
$agree = false;
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = isset($_POST['name']) && is_string($_POST['name']) ? trim($_POST['name']) : '';
    $regEmail = isset($_POST['email']) && is_string($_POST['email']) ? trim($_POST['email']) : '';
    $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';
    $confirm = isset($_POST['confirm']) && is_string($_POST['confirm']) ? $_POST['confirm'] : '';
    $gender = isset($_POST['gender']) && is_string($_POST['gender']) ? $_POST['gender'] : '';
    $selected = $_POST['interests'] ?? [];
    if (!is_array($selected)) {
        $selected = [];
    }
    $agree = isset($_POST['agree']);

    
    if ($name === '') {
        $errors['name'] = 'نام را وارد کنید.';
    } elseif (mb_strlen($name) < 3 || mb_strlen($name) > 50) {
        $errors['name'] = 'نام باید بین ۳ تا ۵۰ نویسه باشد.';
    }

    
    if (!filter_var($regEmail, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'ایمیل واردشده معتبر نیست.';
    }

    
    if (mb_strlen($password) < 8) {
        $errors['password'] = 'رمز عبور باید دست‌کم ۸ نویسه باشد.';
    } elseif (!preg_match('/[A-Za-z]/', $password)) {
        $errors['password'] = 'رمز عبور باید حداقل یک حرف انگلیسی داشته باشد.';
    } elseif (!preg_match('/[0-9]/', $password)) {
        $errors['password'] = 'رمز عبور باید حداقل یک عدد داشته باشد.';
    }

    
    if ($password !== $confirm) {
        $errors['confirm'] = 'تکرار رمز عبور با رمز عبور یکی نیست.';
    }

    
    if (!array_key_exists($gender, $genders)) {
        $errors['gender'] = 'جنسیت را انتخاب کنید.';
    }

    
    $bad = false;
    foreach ($selected as $item) {
        if (!is_string($item) || !array_key_exists($item, $interestsList)) {
            $bad = true;
        }
    }
    if (count($selected) === 0) {
        $errors['interests'] = 'دست‌کم یک علاقه‌مندی را انتخاب کنید.';
    } elseif ($bad) {
        $errors['interests'] = 'گزینه انتخاب‌شده مجاز نیست.';
    }

   
    if (!$agree) {
        $errors['agree'] = 'باید قوانین را بپذیرید.';
    }

    if (count($errors) === 0) {
        $success = true;
    }
}
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>ثبت‌نام</title>
<link rel="stylesheet" href="style.css">
</head>
<body>
<nav>
    <a href="index.php">صفحه اصلی</a>
    <a href="add_news.php">ثبت خبر</a>
    <a href="register.php">ثبت‌نام</a>
</nav>
<div class="container">

<h1>ثبت‌نام</h1>

<?php if ($success): ?>
    <div class="success">
        <p>ثبت‌نام با موفقیت انجام شد. خلاصه اطلاعات:</p>
        <p>نام: <?php echo htmlspecialchars($name); ?></p>
        <p>ایمیل: <?php echo htmlspecialchars($regEmail); ?></p>
        <p>جنسیت: <?php echo htmlspecialchars($genders[$gender]); ?></p>
        <p>علاقه‌مندی‌ها:
            <?php
            $labels = [];
            foreach ($selected as $key) {
                $labels[] = $interestsList[$key];
            }
            echo htmlspecialchars(implode('، ', $labels));
            ?>
        </p>
    </div>
<?php else: ?>
    <form method="post" novalidate>
        <div class="field">
            <label for="name">نام</label>


<input type="text" id="name" name="name"
                   value="<?php echo htmlspecialchars($name); ?>">
            <?php if (isset($errors['name'])): ?>
                <span class="error"><?php echo $errors['name']; ?></span>
            <?php endif; ?>
        </div>

        <div class="field">
            <label for="email">ایمیل</label>
            <input type="email" id="email" name="email"
                   value="<?php echo htmlspecialchars($regEmail); ?>">
            <?php if (isset($errors['email'])): ?>
                <span class="error"><?php echo $errors['email']; ?></span>
            <?php endif; ?>
        </div>

        <div class="field">
            <label for="password">رمز عبور</label>
            <input type="password" id="password" name="password">
            <?php if (isset($errors['password'])): ?>
                <span class="error"><?php echo $errors['password']; ?></span>
            <?php endif; ?>
        </div>

        <div class="field">
            <label for="confirm">تکرار رمز عبور</label>
            <input type="password" id="confirm" name="confirm">
            <?php if (isset($errors['confirm'])): ?>
                <span class="error"><?php echo $errors['confirm']; ?></span>
            <?php endif; ?>
        </div>

        <div class="field options">
            <label>جنسیت</label>
            <?php foreach ($genders as $key => $label): ?>
                <label>
                    <input type="radio" name="gender" value="<?php echo $key; ?>"
                        <?php if ($gender === $key) { echo 'checked'; } ?>>
                    <?php echo $label; ?>
                </label>
            <?php endforeach; ?>
            <?php if (isset($errors['gender'])): ?>
                <span class="error"><?php echo $errors['gender']; ?></span>
            <?php endif; ?>
        </div>

        <div class="field options">
            <label>علاقه‌مندی‌ها</label>
            <?php foreach ($interestsList as $key => $label): ?>
                <label>
                    <input type="checkbox" name="interests[]" value="<?php echo $key; ?>"
                        <?php if (in_array($key, $selected)) { echo 'checked'; } ?>>
                    <?php echo $label; ?>
                </label>
            <?php endforeach; ?>
            <?php if (isset($errors['interests'])): ?>
                <span class="error"><?php echo $errors['interests']; ?></span>
            <?php endif; ?>
        </div>

        <div class="field">
            <label>
                <input type="checkbox" name="agree" value="yes"
                    <?php if ($agree) { echo 'checked'; } ?>>
                قوانین را می‌پذیرم
            </label>
            <?php if (isset($errors['agree'])): ?>
                <span class="error"><?php echo $errors['agree']; ?></span>
            <?php endif; ?>
        </div>

        <button type="submit">ثبت‌نام</button>
    </form>
<?php endif; ?>

</div>
</body>
</html>