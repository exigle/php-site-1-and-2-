<?php

require_once __DIR__ . '/includes/init.php';

$validator = new Validator();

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

$name = '';
$email = '';
$gender = '';
$selected = [];
$agree = false;
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = post_text('name');
    $email = post_text('email');
    $password = post_text('password', false);
    $confirm = post_text('confirm', false);
    $gender = post_text('gender');
    $selected = post_list('interests');
    $agree = isset($_POST['agree']);

    $validator->required('name', $name, 'نام را وارد کنید.');
    $validator->length('name', $name, 3, 50,
        'نام باید بین ۳ تا ۵۰ نویسه باشد.');

    $validator->email('email', $email, 'ایمیل واردشده معتبر نیست.');

    $validator->length('password', $password, 8, 1000,
        'رمز عبور باید دست‌کم ۸ نویسه باشد.');
    $validator->check('password', preg_match('/[A-Za-z]/', $password) === 1,
        'رمز عبور باید حداقل یک حرف انگلیسی داشته باشد.');
    $validator->check('password', preg_match('/[0-9]/', $password) === 1,
        'رمز عبور باید حداقل یک عدد داشته باشد.');

    $validator->check('confirm', $password === $confirm,
        'تکرار رمز عبور با رمز عبور یکی نیست.');

    $validator->inList('gender', $gender, array_keys($genders),
        'جنسیت را انتخاب کنید.');

    $validator->check('interests', count($selected) > 0,
        'دست‌کم یک علاقه‌مندی را انتخاب کنید.');
    $validator->check('interests',
        count(array_diff($selected, array_keys($interestsList))) === 0,
        'گزینه انتخاب‌شده مجاز نیست.');

    $validator->check('agree', $agree, 'باید قوانین را بپذیرید.');

    if (!$validator->hasErrors()) {
        $success = true;
    }
}

$pageTitle = 'ثبت‌نام';
require __DIR__ . '/includes/header.php';
?>
<h1>ثبت‌نام</h1>

<?php if ($success): ?>
    <div class="success">
        <p>ثبت‌نام با موفقیت انجام شد. خلاصه اطلاعات:</p>
        <p>نام: <?php echo e($name); ?></p>
        <p>ایمیل: <?php echo e($email); ?></p>
        <p>جنسیت: <?php echo e($genders[$gender]); ?></p>
        <p>علاقه‌مندی‌ها:
            <?php
            $labels = [];
            foreach ($selected as $key) {
                $labels[] = $interestsList[$key];
            }
            echo e(implode('، ', $labels));
            ?>
        </p>
    </div>
<?php else: ?>
    <form method="post" novalidate>
        <div class="field">
            <label for="name">نام</label>
            <input type="text" id="name" name="name"
                   value="<?php echo e($name); ?>">
            <?php show_error($validator->error('name')); ?>
        </div>

        <div class="field">
            <label for="email">ایمیل</label>
            <input type="email" id="email" name="email"
                   value="<?php echo e($email); ?>">
            <?php show_error($validator->error('email')); ?>
        </div>

        <div class="field">
            <label for="password">رمز عبور</label>
            <input type="password" id="password" name="password">
            <?php show_error($validator->error('password')); ?>
        </div>

        <div class="field">
            <label for="confirm">تکرار رمز عبور</label>
            <input type="password" id="confirm" name="confirm">
            <?php show_error($validator->error('confirm')); ?>
        </div>

        <div class="field options">
            <label>جنسیت</label>
            <?php foreach ($genders as $key => $label): ?>


<label>
                    <input type="radio" name="gender" value="<?php echo e($key); ?>"
                        <?php if ($gender === $key) { echo 'checked'; } ?>>
                    <?php echo e($label); ?>
                </label>
            <?php endforeach; ?>
            <?php show_error($validator->error('gender')); ?>
        </div>

        <div class="field options">
            <label>علاقه‌مندی‌ها</label>
            <?php foreach ($interestsList as $key => $label): ?>
                <label>
                    <input type="checkbox" name="interests[]" value="<?php echo e($key); ?>"
                        <?php if (in_array($key, $selected, true)) { echo 'checked'; } ?>>
                    <?php echo e($label); ?>
                </label>
            <?php endforeach; ?>
            <?php show_error($validator->error('interests')); ?>
        </div>

        <div class="field">
            <label>
                <input type="checkbox" name="agree" value="yes"
                    <?php if ($agree) { echo 'checked'; } ?>>
                قوانین را می‌پذیرم
            </label>
            <?php show_error($validator->error('agree')); ?>
        </div>

        <button type="submit">ثبت‌نام</button>
    </form>
<?php endif; ?>

<?php require __DIR__ . '/includes/footer.php'; ?>

