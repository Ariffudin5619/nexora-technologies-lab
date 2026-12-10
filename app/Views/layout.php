<?php
function capture(callable $view): string {
    ob_start();
    try { $view(); return ob_get_contents(); }
    finally { ob_end_clean(); }
}
function layout(string $title, string $body, array $nav = []): void {
    $user = null;
    if (http_response_code() !== 500) {
        $user = actor();
    }
    $message = $_SESSION['message'] ?? '';
    unset($_SESSION['message']);
    ?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?=e($title)?> · Nexora Technologies</title>
<link rel="icon" href="/assets/images/mark.svg"><link rel="stylesheet" href="/assets/vendor/bootstrap.min.css"><link rel="stylesheet" href="/assets/css/site.css">
<script defer src="/assets/vendor/chart.umd.js"></script><script defer src="/assets/js/site.js"></script></head>
<body>
<header class="masthead"><div class="container mast-inner">
<a class="brand" href="/"><img src="/assets/images/mark.svg" alt="" width="35" height="35"><span>NEXORA<small>TECHNOLOGIES</small></span></a>
<button class="nav-toggle btn btn-outline-primary" type="button" aria-expanded="false" aria-controls="main-nav">Menu</button>
<nav id="main-nav" aria-label="Main"><a href="/about">Company</a><a href="/services">Services</a><a href="/products">Products</a><a href="/news">Insights</a><a href="/contact">Contact</a></nav>
<?php if ($user): ?><details class="account"><summary><?=e($user['name'])?></summary><div><a href="<?=area($user)?>">Dashboard</a><a href="/profile">Account settings</a><form method="post" action="/logout"><?=csrf()?><button class="btn btn-sm btn-outline-primary">Sign out</button></form></div></details>
<?php else: ?><a class="btn btn-primary" href="/login">Client portal <span aria-hidden="true">↗</span></a><?php endif; ?>
</div></header>
<?php if ($nav): ?><div class="container workspace"><aside><p class="eyebrow">Workspace</p><?php foreach ($nav as $label => $url): ?><a href="<?=e($url)?>" <?=($_SERVER['REQUEST_URI'] === $url) ? 'aria-current="page"' : ''?>><?=e($label)?></a><?php endforeach; ?></aside><main><div class="crumb"><a href="/">Home</a> / <?=e($title)?></div><h1 class="page-title"><?=e($title)?></h1>
<?php else: ?><main><?php endif; ?>
<?php if ($message): ?><div class="<?= $nav ? '' : 'container' ?> flash" role="status"><?=e($message)?></div><?php endif; ?>
<?=$body?>
</main><?php if ($nav): ?></div><?php endif; ?>
<footer><div class="container footer-grid"><div><a class="brand" href="/"><img src="/assets/images/mark.svg" alt="" width="30" height="30"><span>NEXORA<small>TECHNOLOGIES</small></span></a><p>Technology operations for Malaysian businesses.</p><small>© <?=date('Y')?> Nexora Technologies Sdn. Bhd.</small></div><div><strong>Company</strong><a href="/about">About us</a><a href="/careers">Careers</a><a href="/contact">Contact</a></div><div><strong>Resources</strong><a href="/faq">Support FAQ</a><a href="/privacy">Privacy policy</a><a href="/terms">Terms of use</a></div><div><strong>Account access</strong><a href="/login">Client portal</a><a href="/employee/login">Employee login</a><a href="/admin/login">Administrator login</a></div></div></footer>
</body></html>
<?php }
function heading(string $label, string $title, string $description): string {
    return '<section class="subhero"><div class="container"><p class="eyebrow">' . e($label) . '</p><h1>' . e($title) . '</h1><p>' . e($description) . '</p></div></section>';
}
function field(string $label, string $name, string $type = 'text', mixed $value = '', bool $required = true): string {
    $name = e($name);
    $req = $required ? ' required' : '';
    $value = e($value);
    $control = match ($type) {
        'textarea' => "<textarea class=\"form-control\" name=\"$name\" rows=\"4\" maxlength=\"10000\"$req>$value</textarea>",
        'file' => "<input class=\"form-control\" name=\"$name\" type=\"file\" accept=\".txt,.pdf\"$req>",
        default => "<input class=\"form-control\" name=\"$name\" type=\"" . e($type) . "\" value=\"$value\" maxlength=\"255\"$req>"
    };
    return '<label class="field">' . e($label) . $control . '</label>';
}
function selectField(string $label, string $name, array $options, mixed $value = ''): string {
    $html = '<label class="field">' . e($label) . '<select class="form-select" name="' . e($name) . '">';
    foreach ($options as $key => $text) {
        $html .= '<option value="' . e($key) . '"' . ((string) $value === (string) $key ? ' selected' : '') . '>' . e($text) . '</option>';
    }
    return $html . '</select></label>';
}
function form(string $action, string $fields, string $button, bool $files = false, string $confirm = ''): string {
    return '<form class="form-stack" action="' . e($action) . '" method="post"' .
        ($files ? ' enctype="multipart/form-data"' : '') . ($confirm ? ' data-confirm="' . e($confirm) . '"' : '') .
        '>' . csrf() . $fields . '<button class="btn btn-primary">' . e($button) . '</button></form>';
}
function table(array $records, array $columns, ?callable $link = null): string {
    if (!$records) { return '<div class="panel"><p class="mb-0">No records found.</p></div>'; }
    $html = '<div class="table-scroll"><table class="table"><thead><tr>';
    foreach ($columns as $label) { $html .= '<th scope="col">' . e($label) . '</th>'; }
    if ($link) { $html .= '<th scope="col">Details</th>'; }
    $html .= '</tr></thead><tbody>';
    foreach ($records as $record) {
        $html .= '<tr>';
        foreach ($columns as $key => $label) {
            $value = $record[$key] ?? '';
            $html .= '<td>' . ($key === 'status' || $key === 'payment_status' ? '<span class="status">' . e($value) . '</span>' : e($value)) . '</td>';
        }
        if ($link) { $html .= '<td><a href="' . e($link($record)) . '">Open</a></td>'; }
        $html .= '</tr>';
    }
    return $html . '</tbody></table></div>';
}
function pageNumber(): int { return max(1, min(100000, (int) ($_GET['page'] ?? 1))); }
function pagination(int $count, int $size): string {
    $page = pageNumber();
    $pages = max(1, (int) ceil($count / $size));
    if ($pages <= 1 && $page === 1) { return ''; }
    $url = static fn(int $n) => '?' . http_build_query(array_merge($_GET, ['page' => $n]));
    return '<nav class="pager" aria-label="Pagination">' .
        ($page > 1 ? '<a href="' . e($url(max(1,min($page - 1,$pages)))) . '">Previous</a>' : '') .
        '<span>Page ' . $page . ' of ' . $pages . '</span>' .
        ($page < $pages ? '<a href="' . e($url($page + 1)) . '">Next</a>' : '') . '</nav>';
}
function searchTerm(): string { return substr(is_string($_GET['q'] ?? null) ? trim($_GET['q']) : '', 0, 100); }
function searchForm(string $placeholder, string $extra = ''): string {
    return '<form class="filters" method="get"><label>Search<input class="form-control" name="q" value="' . e(searchTerm()) . '" placeholder="' . e($placeholder) . '"></label>' . $extra . '<button class="btn btn-primary">Apply</button></form>';
}
function options(string $table, string $label): array {
    return array_column(rows("SELECT id,$label FROM $table ORDER BY $label"), $label, 'id');
}
function stats(array $data): string {
    return '<div class="metrics">' . implode('', array_map(static fn($label, $value) => '<div class="panel metric"><span>' . e($label) . '</span><strong>' . e($value) . '</strong></div>', array_keys($data), $data)) . '</div>';
}
function chart(string $title, array $data): string {
    return '<section class="panel"><h2>' . e($title) . '</h2><div class="chart"><canvas aria-label="' . e($title) . '" role="img" data-chart="' . e(json_encode($data, JSON_INVALID_UTF8_SUBSTITUTE)) . '"></canvas></div><details><summary>View chart data</summary>' .
        table(array_map(static fn($label,$value)=>['label'=>$label,'value'=>$value],array_keys($data),$data),['label'=>'Label','value'=>'Value']) . '</details></section>';
}

