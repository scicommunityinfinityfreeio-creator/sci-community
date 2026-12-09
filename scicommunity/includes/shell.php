<?php
// Shared top bar and menu for every PHP page, so the whole app has one look (Week 5 clean-up).
// Phones: menu at the bottom of the screen. Laptops: the same menu under the top bar.
// Usage, right after <body>:  shell_top('events');   and before </body>:  shell_bottom('events');
// Pass $menu = false on sign-in pages to show only the top bar.

function shell_base(): string
{
    static $base = null;
    if ($base === null) {
        $root   = str_replace('\\', '/', realpath(__DIR__ . '/..'));
        $script = str_replace('\\', '/', realpath($_SERVER['SCRIPT_FILENAME'] ?? ''));
        $name   = $_SERVER['SCRIPT_NAME'] ?? '/';
        $base   = ($script !== '' && str_starts_with($script, $root))
            ? substr($name, 0, strlen($name) - strlen(substr($script, strlen($root))))
            : rtrim(dirname($name), '/');
        $base = rtrim($base, '/');
    }
    return $base;
}

function shell_menu(): array
{
    return [
        'home'    => ['Home', '🏠', 'pages/home.php'],
        'feed'    => ['Feed', '💬', 'pages/feed.php'],   // Week 6: real feed (Madan)
        'events'  => ['Events', '📅', 'pages/events.php'],
        'circles' => ['Circles', '👥', 'pages/circles.php'],   // Week 7: real page
        'profile' => ['Profile', '👤', 'pages/profile.php'],   // Week 7: real page
    ];
}

function shell_top(string $active = '', bool $menu = true): void
{
    $b    = htmlspecialchars(shell_base());
    $name = $_SESSION['name'] ?? null;
    $home = $name ? 'pages/home.php' : 'pages/welcome.php';
    echo '<link href="' . $b . '/pages/css/shell.css" rel="stylesheet">';
    echo '<header class="sc-top"><a class="sc-logo" href="' . $b . '/' . $home . '">SCI <span>Community</span></a>';
    if ($name) {
        $initials = '';
        foreach (array_slice(preg_split('/\s+/', trim($name)), 0, 2) as $part) {
            $initials .= mb_strtoupper(mb_substr($part, 0, 1));
        }
        echo '<a class="sc-avatar" href="' . $b . '/pages/profile.php" title="My profile">' . htmlspecialchars($initials) . '</a>';
    } elseif ($menu) {
        echo '<a class="sc-signin" href="' . $b . '/auth/login.php">Sign in</a>';
    }
    echo '</header>';
    if ($menu && $name) {
        echo '<nav class="sc-tabs" aria-label="Main">';
        foreach (shell_menu() as $key => [$label, $icon, $href]) {
            $on = $key === $active ? ' class="on" aria-current="page"' : '';
            echo '<a' . $on . ' href="' . $b . '/' . $href . '"><span aria-hidden="true">' . $icon . '</span>' . $label . '</a>';
        }
        echo '</nav>';
    }
}

function shell_bottom(): void
{
    echo '<footer class="sc-foot">SCI Community · ICT907 Capstone prototype</footer>';
}
