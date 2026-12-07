<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Compatibility entry point while the existing PHP screens and endpoints are
 * moved into Laravel controllers. Only known project pages can be dispatched.
 */
class LegacyPageController extends Controller
{
    private const PAGES = [
        'index.html', 'login.html', 'quiz.php', 'waiting-room.php', 'logout.php',
        'test_db.php',
        'api/admin-game-state.php', 'api/finish-quiz.php', 'api/game-state.php',
        'api/participant-login.php', 'api/room-monitor.php', 'api/submit-answer.php',
        'admin/code-login.php', 'admin/create_admin.php', 'admin/dashboard.php',
        'admin/login.php', 'admin/logout.php', 'admin/room-live.php',
        'admin/room-results.php', 'admin/start-game.php',
    ];

    public function __invoke(Request $request, string $legacyPath = ''): Response
    {
        $path = trim($legacyPath, '/');
        if ($path === '') {
            $path = 'index.html';
        }

        if (!in_array($path, self::PAGES, true)) {
            abort(404);
        }

        $file = base_path('../' . $path);
        if (!is_file($file)) {
            abort(404);
        }

        // The existing program uses PHP's native session API. Keep its session
        // cookie while Laravel routes and the remaining pages are migrated.
        if (session_status() !== PHP_SESSION_ACTIVE) {
            // Do not reuse PHPSESSID from another local app or Laravel's own
            // cookie. Old cookies can contain an ID format PHP rejects.
            session_name('project1001_session');
            $sessionId = $_COOKIE['project1001_session'] ?? '';
            $maxSessionIdLength = (int) ini_get('session.sid_length');
            if ($sessionId !== '' && (
                strlen($sessionId) > $maxSessionIdLength
                || !preg_match('/^[A-Za-z0-9,-]+$/D', $sessionId)
            )) {
                unset($_COOKIE['project1001_session']);
                setcookie('project1001_session', '', time() - 3600, '/');
                session_id('');
            }
            session_start();
        }

        ob_start();
        include $file;
        $body = ob_get_clean();

        $response = response($body);
        foreach (headers_list() as $header) {
            if (str_contains($header, ':')) {
                [$name, $value] = explode(':', $header, 2);
                $response->headers->set(trim($name), trim($value), false);
            }
        }
        header_remove();

        return $response;
    }
}
