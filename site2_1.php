<?php


function e($text): string
{
    return htmlspecialchars((string) $text);
}

function post_text(string $key, bool $trim = true): string
{
    $value = $_POST[$key] ?? '';
    if (!is_string($value)) {
        return '';
    }
    return $trim ? trim($value) : $value;
}

function post_list(string $key): array
{
    $value = $_POST[$key] ?? [];
    if (!is_array($value)) {
        return [];
    }
    return array_values(array_filter($value, 'is_string'));
}

function get_text(string $key): string
{
    $value = $_GET[$key] ?? '';
    return is_string($value) ? trim($value) : '';
}

function get_categories(): array
{
    return [
        'campus'  => 'اخبار دانشگاه',
        'science' => 'علمی',
        'events'  => 'رویدادها',
        'sports'  => 'ورزشی',
    ];
}

function get_genders(): array
{
    return [
        'female' => 'زن',
        'male'   => 'مرد',
    ];
}

function get_interests(): array
{
    return [
        'programming' => 'برنامه‌نویسی',
        'design'      => 'طراحی',
        'network'     => 'شبکه',
        'ai'          => 'هوش مصنوعی',
    ];
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function show_error(string $message): void
{
    if ($message !== '') {
        echo '<span class="error">' . e($message) . '</span>';
    }
}



class Article
{
    public string $title;
    public string $category;
    public string $body;
    public string $email;
    public string $source;
    public bool $important;
    public string $createdAt;

    public function __construct(
        string $title,
        string $category,
        string $body,
        string $email,
        string $source,
        bool $important,
        string $createdAt = ''
    ) {
        $this->title = $title;
        $this->category = $category;
        $this->body = $body;
        $this->email = $email;
        $this->source = $source;
        $this->important = $important;
        $this->createdAt = $createdAt !== '' ? $createdAt : date('Y-m-d H:i');
    }

    public function categoryLabel(): string
    {
        return get_categories()[$this->category] ?? 'نامشخص';
    }

    
    public function shortBody(int $length = 150): string
    {
        if (mb_strlen($this->body) <= $length) {
            return $this->body;
        }
        return mb_substr($this->body, 0, $length) . '...';
    }

    
    public function hasSafeSource(): bool
    {
        return str_starts_with($this->source, 'http://')
            || str_starts_with($this->source, 'https://');
    }

    public function toArray(): array
    {
        return [
            'title'      => $this->title,
            'category'   => $this->category,
            'body'       => $this->body,
            'email'      => $this->email,
            'source'     => $this->source,
            'important'  => $this->important,
            'created_at' => $this->createdAt,
        ];
    }

    public static function fromArray(array $data): Article
    {
        return new Article(
            (string) ($data['title'] ?? ''),
            (string) ($data['category'] ?? ''),
            (string) ($data['body'] ?? ''),
            (string) ($data['email'] ?? ''),
            (string) ($data['source'] ?? ''),
            (bool) ($data['important'] ?? false),
            (string) ($data['created_at'] ?? '')
        );
    }
}





class Validator
{
    private array $errors = [];

    private function fail(string $field, string $message): void
    {
        if (!isset($this->errors[$field])) {
            $this->errors[$field] = $message;
        }
    }

    public function required(string $field, string $value, string $msg): void
    {
        if ($value === '') {
            $this->fail($field, $msg);
        }
    }

    public function length(
        string $field,
        string $value,
        int $min,
        int $max,
        string $msg
    ): void {
        $len = mb_strlen($value);
        if ($len < $min || $len > $max) {
            $this->fail($field, $msg);
        }
    }

    public function email(string $field, string $value, string $msg): void
    {
        if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
            $this->fail($field, $msg);
        }
    }

    public function url(string $field, string $value, string $msg): void
    {
        $valid = filter_var($value, FILTER_VALIDATE_URL) !== false
            && (str_starts_with($value, 'http://') || str_starts_with($value, 'https://'));
        if (!$valid) {
            $this->fail($field, $msg);
        }
    }

    public function inList(
        string $field,
        string $value,
        array $allowed,
        string $msg
    ): void {
        if (!in_array($value, $allowed, true)) {
            $this->fail($field, $msg);
        }
    }

    public function check(string $field, bool $ok, string $msg): void
    {
        if (!$ok) {
            $this->fail($field, $msg);
        }
    }

    public function hasErrors(): bool
    {
        return count($this->errors) > 0;
    }

    public function error(string $field): string
    {
        return $this->errors[$field] ?? '';
    }
}




class NewsStorage
{
    private string $file;

    public function __construct(string $file)
    {
        $this->file = $file;

        $dir = dirname($file);
        if (!is_dir($dir)) {
            mkdir($dir);
        }
        if (!file_exists($file)) {
            file_put_contents($file, '[]');
        }
    }

    private function readRows(): array
    {
        $rows = json_decode(file_get_contents($this->file), true);
        return is_array($rows) ? $rows : [];
    }

  
    public function all(): array
    {
        $articles = [];
        foreach ($this->readRows() as $row) {
            if (is_array($row)) {
                $articles[] = Article::fromArray($row);
            }
        }
        return array_reverse($articles);
    }

   
    public function count(): int
    {
        return count($this->all());
    }

    public function searchByCategory(string $key): array
    {
        $found = [];
        foreach ($this->all() as $article) {
            if ($article->category === $key) {
                $found[] = $article;
            }
        }
        return $found;
    }

    
    public function search(string $q, string $cat = ''): array
    {
        $base = $cat !== '' ? $this->searchByCategory($cat) : $this->all();
        if ($q === '') {
            return $base;
        }
        $found = [];
        foreach ($base as $article) {
            if (mb_stripos($article->title, $q) !== false) {
                $found[] = $article;
            }
        }
        return $found;
    }

   
    public function titleExists(string $title): bool
    {
        foreach ($this->all() as $article) {
            if (mb_strtolower(trim($article->title)) === mb_strtolower($title)) {
                return true;
            }
        }
        return false;
    }




public function add(Article $article): void
    {
        $rows = $this->readRows();
        $rows[] = $article->toArray();
        $json = json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
        file_put_contents($this->file, $json);
    }
}




$page = 'home';
if (isset($_GET['page']) && is_string($_GET['page'])
    && in_array($_GET['page'], ['home', 'add', 'register'], true)) {
    $page = $_GET['page'];
}

$storage = new NewsStorage(__DIR__ . '/data/news.json');
$validator = new Validator();

$categories = get_categories();
$genders = get_genders();
$interestsList = get_interests();




$title = '';
$category = '';
$body = '';
$email = '';
$source = '';
$important = false;

$name = '';
$regEmail = '';
$gender = '';
$selected = [];
$agree = false;
$success = false;

$q = '';
$cat = '';
$shown = [];
$count = 0;
$total = 0;
$saved = isset($_GET['saved']);




if ($page === 'add' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = post_text('title');
    $category = post_text('category');
    $body = post_text('body');
    $email = post_text('author_email');
    $source = post_text('source');
    $important = isset($_POST['important']);

    $validator->required('title', $title, 'عنوان خبر را وارد کنید.');
    $validator->length('title', $title, 5, 100,
        'عنوان باید بین ۵ تا ۱۰۰ نویسه باشد.');
    $validator->check('title', !$storage->titleExists($title),
        'خبری با این عنوان قبلاً ثبت شده است.');

    $validator->inList('category', $category, array_keys($categories),
        'یک دسته‌بندی را انتخاب کنید.');

    $validator->length('body', $body, 20, 100000,
        'متن خبر باید دست‌کم ۲۰ نویسه باشد.');

    $validator->email('author_email', $email,
        'ایمیل واردشده معتبر نیست.');

    // منبع خبر اختیاری است
    if ($source !== '') {
        $validator->url('source', $source,
            'آدرس اینترنتی معتبر نیست (باید با http:// یا https:// شروع شود).');
        $validator->length('source', $source, 1, 200,
            'آدرس نباید بیشتر از ۲۰۰ نویسه باشد.');
    }

    if (!$validator->hasErrors()) {
        $article = new Article($title, $category, $body, $email, $source, $important);
        $storage->add($article);
        redirect('site2_1.php?saved=1');
    }
}




if ($page === 'register' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = post_text('name');
    $regEmail = post_text('email');
    $password = post_text('password', false);
    $confirm = post_text('confirm', false);
    $gender = post_text('gender');
    $selected = post_list('interests');
    $agree = isset($_POST['agree']);

    $validator->required('name', $name, 'نام را وارد کنید.');
    $validator->length('name', $name, 3, 50,
        'نام باید بین ۳ تا ۵۰ نویسه باشد.');

    $validator->email('email', $regEmail, 'ایمیل واردشده معتبر نیست.');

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




if ($page === 'home') {
    $q = get_text('q');

    $cat = get_text('cat');
    if (!array_key_exists($cat, $categories)) {
        $cat = '';
    }

    $shown = $storage->search($q, $cat);
    $count = count($shown);
    $total = $storage->count();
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
<title><?php echo e($pageTitle); ?></title>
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
    <a href="site2_1.php">صفحه اصلی</a>
    <a href="site2_1.php?page=add">ثبت خبر</a>
    <a href="site2_1.php?page=register">ثبت‌نام</a>
</nav>
<div class="container">

<?php if ($page === 'home'): ?>

<h1>اخبار دانشکده</h1>

    <?php if ($saved): ?>
        <div class="success">خبر با موفقیت ثبت شد.</div>
    <?php endif; ?>

    <p class="count">تعداد کل اخبار: <?php echo e($total); ?></p>

    <div class="cats">
        <a href="site2_1.php" <?php if ($cat === '') { echo 'class="active"'; } ?>>همه</a>
        <?php foreach ($categories as $key => $label): ?>
            <a href="site2_1.php?cat=<?php echo e($key); ?>"
               <?php if ($cat === $key) { echo 'class="active"'; } ?>><?php echo e($label); ?></a>
        <?php endforeach; ?>
    </div>

    <form method="get" action="site2_1.php" class="search">
        <?php if ($cat !== ''): ?>
            <input type="hidden" name="cat" value="<?php echo e($cat); ?>">
        <?php endif; ?>
        <input type="text" name="q" placeholder="جستجو در عنوان خبرها"
               value="<?php echo e($q); ?>">
        <button type="submit">جستجو</button>
    </form>



<?php if ($count > 0): ?>
        <p class="count"><?php echo e($count); ?> خبر پیدا شد.</p>
    <?php endif; ?>

    <?php foreach ($shown as $article): ?>
        <article class="card">
            <h3><?php echo e($article->title); ?></h3>
            <small>
                <?php echo e($article->categoryLabel()); ?>
                | <?php echo e($article->createdAt); ?>
                <?php if ($article->important): ?> | ⭐ مهم<?php endif; ?>
            </small>
            <p><?php echo nl2br(e($article->shortBody(150))); ?></p>
            <?php if ($article->hasSafeSource()): ?>
                <small>
                    <a href="<?php echo e($article->source); ?>" target="_blank" rel="noopener">منبع خبر</a>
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
                   value="<?php echo e($title); ?>">
            <?php show_error($validator->error('title')); ?>
        </div>

        <div class="field">
            <label for="category">دسته‌بندی</label>
            <select id="category" name="category">
                <option value="">— انتخاب کنید —</option>
                <?php foreach ($categories as $key => $label): ?>
                    <option value="<?php echo e($key); ?>"
                        <?php if ($category === $key) { echo 'selected'; } ?>>
                        <?php echo e($label); ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <?php show_error($validator->error('category')); ?>
        </div>

        <div class="field">
            <label for="body">متن خبر</label>
            <textarea id="body" name="body"
                      rows="6"><?php echo e($body); ?></textarea>
            <?php show_error($validator->error('body')); ?>
        </div>

        <div class="field">
            <label for="author_email">ایمیل نویسنده</label>
            <input type="email" id="author_email" name="author_email"
                   value="<?php echo e($email); ?>">
            <?php show_error($validator->error('author_email')); ?>
        </div>

        <div class="field">
            <label for="source">منبع خبر (آدرس اینترنتی) — اختیاری</label>
            <input type="text" id="source" name="source" dir="ltr"
                   placeholder="https://example.com/news"
                   value="<?php echo e($source); ?>">
            <?php show_error($validator->error('source')); ?>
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
            <p>نام: <?php echo e($name); ?></p>
            <p>ایمیل: <?php echo e($regEmail); ?></p>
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
                       value="<?php echo e($regEmail); ?>">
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

<?php endif; ?>

</div>
</body>
</html>