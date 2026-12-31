<?php

$categories = [
    'campus'  => 'اخبار دانشگاه',
    'science' => 'علمی',
    'events'  => 'رویدادها',
    'sports'  => 'ورزشی',
];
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


$page = 'home';
if (isset($_GET['page']) && is_string($_GET['page'])
    && in_array($_GET['page'], ['home', 'add', 'register'], true)) {
    $page = $_GET['page'];
}


$file = __DIR__ . '/data/news.json';
if (!is_dir(__DIR__ . '/data')) {
    mkdir(__DIR__ . '/data');
}
if (!file_exists($file)) {
    file_put_contents($file, '[]');
}
$all = json_decode(file_get_contents($file), true);
if (!is_array($all)) {
    $all = [];
}


$errors = [];

$title = '';
$category = '';
$body = '';
$email = '';
$source = '';
$important = false;

$name = '';
$regEmail = '';
$password = '';
$confirm = '';
$gender = '';
$selected = [];
$agree = false;
$success = false;

$q = '';
$cat = '';
$shown = [];
$count = 0;
$saved = isset($_GET['saved']);


if ($page === 'add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = isset($_POST['title']) && is_string($_POST['title']) ? trim($_POST['title']) : '';
    $category = isset($_POST['category']) && is_string($_POST['category']) ? $_POST['category'] : '';
    $body = isset($_POST['body']) && is_string($_POST['body']) ? trim($_POST['body']) : '';
    $email = isset($_POST['author_email']) && is_string($_POST['author_email']) ? trim($_POST['author_email']) : '';
    $source = isset($_POST['source']) && is_string($_POST['source']) ? trim($_POST['source']) : '';
    $important = isset($_POST['important']);

  
    if ($title === '') {
        $errors['title'] = 'عنوان خبر را وارد کنید.';
    } elseif (mb_strlen($title) < 5) {
        $errors['title'] = 'عنوان باید دست‌کم ۵ نویسه باشد.';
    } elseif (mb_strlen($title) > 100) {
        $errors['title'] = 'عنوان نباید بیشتر از ۱۰۰ نویسه باشد.';
    } else {
      
        foreach ($all as $item) {
            if (mb_strtolower(trim($item['title'] ?? '')) === mb_strtolower($title)) {
                $errors['title'] = 'خبری با این عنوان قبلاً ثبت شده است.';
                break;
            }
        }
    }

    
    if (!array_key_exists($category, $categories)) {
        $errors['category'] = 'یک دسته‌بندی را انتخاب کنید.';
    }

   
    if (mb_strlen($body) < 20) {
        $errors['body'] = 'متن خبر باید دست‌کم ۲۰ نویسه باشد.';
    }

  
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['author_email'] = 'ایمیل واردشده معتبر نیست.';
    }

   
    if ($source !== '') {
        if (!filter_var($source, FILTER_VALIDATE_URL)) {
            $errors['source'] = 'آدرس اینترنتی واردشده معتبر نیست.';
        } elseif (!str_starts_with($source, 'http://') && !str_starts_with($source, 'https://')) {
            $errors['source'] = 'آدرس باید با http:// یا https:// شروع شود.';
        } elseif (mb_strlen($source) > 200) {
            $errors['source'] = 'آدرس نباید بیشتر از ۲۰۰ نویسه باشد.';
        }
    }



    if (count($errors) === 0) {
        $all[] = [
            'title'      => $title,
            'category'   => $category,
            'body'       => $body,
            'email'      => $email,
            'source'     => $source,
            'important'  => $important,
            'created_at' => date('Y-m-d H:i'),
        ];
        $json = json_encode($all, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        file_put_contents($file, $json);
        header('Location: site1.php?saved=1');
        exit;
    }
}


if ($page === 'register' && $_SERVER['REQUEST_METHOD'] === 'POST') {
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


if ($page === 'home') {
    $all = array_reverse($all); 

    if (isset($_GET['q']) && is_string($_GET['q'])) {
        $q = trim($_GET['q']);
    }
 
    if (isset($_GET['cat']) && is_string($_GET['cat']) && array_key_exists($_GET['cat'], $categories)) {
        $cat = $_GET['cat'];
    }

    foreach ($all as $item) {
        if ($cat !== '' && ($item['category'] ?? '') !== $cat) {
            continue;
        }
        if ($q !== '' && mb_stripos($item['title'] ?? '', $q) === false) {
            continue;
        }
        $shown[] = $item;
    }
    $count = count($shown); 
}


if ($page === 'add') {
    $pageTitle = 'ثبت خبر';




} elseif ($page === 'register') {
    $pageTitle = 'ثبت‌نام';
} else {
    $pageTitle = 'اخبار دانشکده';
}
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?php echo $pageTitle; ?></title>
<style>
body { font-family: Tahoma, sans-serif; background: #f4f6f8; margin: 0; color: #222; }
nav { background: #184c78; padding: 12px 20px; }
nav a { color: #fff; margin-left: 20px; text-decoration: none; }
.container { max-width: 720px; margin: 0 auto; padding: 20px; }
h1 { color: #184c78; }
.field { margin-bottom: 16px; }
label { display: block; font-weight: bold; margin-bottom: 4px; }
input[type=text], input[type=email], input[type=password], select, textarea {
    width: 100%; padding: 8px; border: 1px solid #bbb; border-radius: 4px;
    box-sizing: border-box; font-family: inherit;
}
.options label { display: inline-block; font-weight: normal; margin-left: 16px; }
button { background: #184c78; color: #fff; border: 0; padding: 9px 22px;
    border-radius: 4px; cursor: pointer; font-family: inherit; }
.error { color: #b00020; font-size: 0.9em; display: block; margin-top: 4px; }
.success { background: #e8f5e9; border: 1px solid #b7dfb9; border-radius: 4px;
    padding: 10px 18px; margin-bottom: 18px; }
.card { background: #fff; border: 1px solid #ddd; border-radius: 6px;
    padding: 12px 18px; margin-bottom: 14px; }
.card h3 { margin: 0 0 6px; color: #184c78; }
.card small { color: #666; }
.search { display: flex; gap: 8px; margin-bottom: 18px; }
.search input { flex: 1; }
.cats { margin-bottom: 16px; }
.cats a { display: inline-block; padding: 5px 14px; margin-left: 6px; margin-bottom: 6px;
    background: #fff; border: 1px solid #184c78; border-radius: 16px;
    color: #184c78; text-decoration: none; }
.cats a.active { background: #184c78; color: #fff; }
.count { color: #184c78; font-weight: bold; }
</style>
</head>
<body>
<nav>
    <a href="site1.php">صفحه اصلی</a>
    <a href="site1.php?page=add">ثبت خبر</a>
    <a href="site1.php?page=register">ثبت‌نام</a>
</nav>
<div class="container">

<?php if ($page === 'home'): ?>

<h1>اخبار دانشکده</h1>

    <?php if ($saved): ?>
        <div class="success">خبر با موفقیت ثبت شد.</div>
    <?php endif; ?>

    <div class="cats">
        <a href="site1.php" <?php if ($cat === '') { echo 'class="active"'; } ?>>همه</a>
        <?php foreach ($categories as $key => $label): ?>
            <a href="site1.php?cat=<?php echo $key; ?>"
               <?php if ($cat === $key) { echo 'class="active"'; } ?>><?php echo $label; ?></a>
        <?php endforeach; ?>
    </div>

    <form method="get" action="site1.php" class="search">
        <?php if ($cat !== ''): ?>
            <input type="hidden" name="cat" value="<?php echo htmlspecialchars($cat); ?>">
        <?php endif; ?>
        <input type="text" name="q" placeholder="جستجو در عنوان خبرها"
               value="<?php echo htmlspecialchars($q); ?>">
        <button type="submit">جستجو</button>
    </form>

    <?php if ($count > 0): ?>
        <p class="count"><?php echo $count; ?> خبر پیدا شد.</p>
    <?php endif; ?>

    <?php foreach ($shown as $item): ?>
        <article class="card">
            <h3><?php echo htmlspecialchars($item['title']); ?></h3>
            <small>
                <?php echo $categories[$item['category']] ?? 'نامشخص'; ?>
                | <?php echo $item['created_at']; ?>
                <?php if ($item['important']): ?> | ⭐ مهم<?php endif; ?>
            </small>
            <p><?php echo nl2br(htmlspecialchars($item['body'])); ?></p>
            <?php
            $src = $item['source'] ?? '';
            if ($src !== '' && (str_starts_with($src, 'http://') || str_starts_with($src, 'https://'))):
            ?>
                <small>
                    <a href="<?php echo htmlspecialchars($src); ?>" target="_blank" rel="noopener">منبع خبر</a>
                </small>
            <?php endif; ?>
        </article>
    <?php endforeach; ?>




<?php if ($count === 0): ?>
        <p>خبری پیدا نشد.</p>
    <?php endif; ?>

<?php elseif ($page === 'add'): ?>

<h1>ثبت خبر جدید</h1>
    <form method="post" novalidate>
        <div class="field">
            <label for="title">عنوان خبر</label>
            <input type="text" id="title" name="title"
                   value="<?php echo htmlspecialchars($title); ?>">
            <?php if (isset($errors['title'])): ?>
                <span class="error"><?php echo $errors['title']; ?></span>
            <?php endif; ?>
        </div>

        <div class="field">
            <label for="category">دسته‌بندی</label>
            <select id="category" name="category">
                <option value="">— انتخاب کنید —</option>
                <?php foreach ($categories as $key => $label): ?>
                    <option value="<?php echo $key; ?>"
                        <?php if ($category === $key) { echo 'selected'; } ?>>
                        <?php echo $label; ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php if (isset($errors['category'])): ?>
                <span class="error"><?php echo $errors['category']; ?></span>
            <?php endif; ?>
        </div>

        <div class="field">
            <label for="body">متن خبر</label>
            <textarea id="body" name="body"
                      rows="6"><?php echo htmlspecialchars($body); ?></textarea>
            <?php if (isset($errors['body'])): ?>
                <span class="error"><?php echo $errors['body']; ?></span>
            <?php endif; ?>
        </div>

        <div class="field">
            <label for="author_email">ایمیل نویسنده</label>
            <input type="email" id="author_email" name="author_email"
                   value="<?php echo htmlspecialchars($email); ?>">
            <?php if (isset($errors['author_email'])): ?>
                <span class="error"><?php echo $errors['author_email']; ?></span>
            <?php endif; ?>
        </div>

        <div class="field">
            <label for="source">منبع خبر (آدرس اینترنتی) — اختیاری</label>
            <input type="text" id="source" name="source" dir="ltr"
                   placeholder="https://example.com/news"
                   value="<?php echo htmlspecialchars($source); ?>">
            <?php if (isset($errors['source'])): ?>
                <span class="error"><?php echo $errors['source']; ?></span>
            <?php endif; ?>
        </div>

        <div class="field">
            <label>
                <input type="checkbox" name="important" value="1"
                    <?php if ($important) { echo 'checked'; } ?>>
                این خبر مهم است
            </label>
        </div>

        <button type="submit">ثبت خبر</button>
    </form>

<?php else: ?>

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

<?php endif; ?>

</div>
</body>
</html>