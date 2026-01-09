<?php
// Session + cookie based authentication helpers for the dashboard
if (session_status() === PHP_SESSION_NONE) {
  session_start();
}

// 5-minute inactivity timeout; extend with remember-me cookie (7 days)
const SESSION_TIMEOUT = 300; // seconds
const REMEMBER_COOKIE = 'dm_remember';
const REMEMBER_TTL = 604800; // 7 days

// Run an update safely when optional columns may be missing (e.g., remember_token)
function safe_exec_optional(PDO $pdo, string $sql, array $params = []): bool {
  try {
    $stmt = $pdo->prepare($sql);
    return $stmt->execute($params);
  } catch (PDOException $e) {
    // Ignore unknown column errors to keep auth functional without remember_* columns
    if (strpos($e->getMessage(), 'Unknown column') !== false) {
      return false;
    }
    throw $e;
  }
}

function set_flash($type, $msg) {
  $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

function consume_flash() {
  if (!isset($_SESSION['flash'])) return null;
  $f = $_SESSION['flash'];
  unset($_SESSION['flash']);
  return $f;
}

function current_user() {
  return $_SESSION['user'] ?? null;
}

function is_logged_in() {
  return isset($_SESSION['user']);
}

function current_role() {
  $u = current_user();
  if (!$u) return null;
  return $u['role'] ?? null;
}

function has_role($role) {
  $r = current_role();
  if (!$r) return false;
  return strcasecmp($r, $role) === 0;
}

function has_any_role(array $roles) {
  $r = current_role();
  if (!$r) return false;
  foreach ($roles as $role) {
    if (strcasecmp($r, $role) === 0) return true;
  }
  return false;
}

function refresh_session_activity() {
  $_SESSION['last_activity'] = time();
}

function logout_user(PDO $pdo = null) {
  // Clear remember-me token in DB if we have context
  if ($pdo && is_logged_in()) {
    $uid = $_SESSION['user']['user_id'] ?? null;
    if ($uid) {
      safe_exec_optional($pdo, "UPDATE users SET remember_token=NULL, remember_expires_at=NULL WHERE user_id=?", [$uid]);
    }
  }

  if (!empty($_COOKIE[REMEMBER_COOKIE])) {
    setcookie(REMEMBER_COOKIE, '', time() - 3600, '/', '', false, true);
  }

  $_SESSION = [];
  if (session_status() === PHP_SESSION_ACTIVE) {
    session_destroy();
  }
}

function login_user(PDO $pdo, array $user, bool $remember = false) {
  session_regenerate_id(true); // prevent session fixation
  $_SESSION['user'] = [
    'user_id' => (int)$user['user_id'],
    'username' => $user['username'],
    'role' => $user['user_type'] ?? 'User',
    'status' => $user['status'] ?? 'Active',
    'dentist_id' => $user['dentist_id'] ?? null, // optional mapping for doctors
    'profile_picture' => $user['profile_picture'] ?? null,
  ];
  refresh_session_activity();

  if ($remember) {
    $raw = bin2hex(random_bytes(32));
    $hashed = hash('sha256', $raw);
    $exp = date('Y-m-d H:i:s', time() + REMEMBER_TTL);
    safe_exec_optional($pdo, "UPDATE users SET remember_token=?, remember_expires_at=? WHERE user_id=?", [$hashed, $exp, $user['user_id']]);
    setcookie(REMEMBER_COOKIE, $user['user_id'] . '|' . $raw, time() + REMEMBER_TTL, '/', '', false, true);
  } else {
    safe_exec_optional($pdo, "UPDATE users SET remember_token=NULL, remember_expires_at=NULL WHERE user_id=?", [$user['user_id']]);
    if (!empty($_COOKIE[REMEMBER_COOKIE])) {
      setcookie(REMEMBER_COOKIE, '', time() - 3600, '/', '', false, true);
    }
  }
}

function ensure_session_active(PDO $pdo) {
  // If logged in, enforce idle timeout
  if (is_logged_in()) {
    $last = $_SESSION['last_activity'] ?? null;
    if ($last && (time() - $last) > SESSION_TIMEOUT) {
      logout_user($pdo);
      set_flash('warning', 'Session expired due to inactivity. Please sign in again.');
      return false;
    }
    refresh_session_activity();
    return true;
  }

  // Try remember-me cookie
  if (!empty($_COOKIE[REMEMBER_COOKIE])) {
    $parts = explode('|', $_COOKIE[REMEMBER_COOKIE], 2);
    if (count($parts) === 2) {
      [$uid, $token] = $parts;
      $uid = (int)$uid;
      if ($uid && $token !== '') {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE user_id=? AND status='Active' LIMIT 1");
        $stmt->execute([$uid]);
        $user = $stmt->fetch();
        if ($user && $user['remember_token'] && $user['remember_expires_at'] && strtotime($user['remember_expires_at']) > time()) {
          $expected = $user['remember_token'];
          if (hash_equals($expected, hash('sha256', $token))) {
            login_user($pdo, $user, true);
            return true;
          }
        }
      }
    }
    // Invalid token - clear cookie
    setcookie(REMEMBER_COOKIE, '', time() - 3600, '/', '', false, true);
  }

  return false;
}

function require_login(PDO $pdo) {
  if (!ensure_session_active($pdo)) {
    set_flash('warning', 'Please sign in to continue.');
    header('Location: index.php?page=login');
    exit;
  }
}

// Enforce role-based access; call after require_login
function require_roles(PDO $pdo, array $roles) {
  require_login($pdo);
  if (!has_any_role($roles)) {
    http_response_code(403);
    header('Location: index.php?page=unauthorized');
    exit;
  }
}

// Map roles to default landing pages
function role_homepage(string $role): string {
  switch (strtolower($role)) {
    case 'admin': return 'dashboard';
    case 'doctor': return 'appointments';
    case 'receptionist': return 'appointments';
    default: return 'home';
  }
}
