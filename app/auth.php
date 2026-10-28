<?php
declare(strict_types=1);

function rt_session_start(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    ini_set('session.use_strict_mode','1'); ini_set('session.use_only_cookies','1'); ini_set('session.gc_maxlifetime','86400');
    session_name('routetech_session'); session_save_path(rt_data_dir() . '/sessions');
    $path = str_replace('\\','/',dirname(dirname($_SERVER['SCRIPT_NAME'] ?? '/api/index.php')));
    $path = ($path==='/' || $path==='.') ? '/' : rtrim($path,'/') . '/';
    session_set_cookie_params(['lifetime'=>0,'path'=>$path,'secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off','httponly'=>true,'samesite'=>'Lax']);
    if (!session_start()) throw new RuntimeException('Could not start secure session.');
    if (isset($_SESSION['last_seen']) && time() - (int)$_SESSION['last_seen'] > 86400) { $_SESSION=[];session_regenerate_id(true); }
    $_SESSION['last_seen']=time();
    if (empty($_SESSION['csrf'])) $_SESSION['csrf']=bin2hex(random_bytes(32));
}
function rt_csrf(): string { return $_SESSION['csrf']; }
function rt_check_csrf(): void {
    $token=$_SERVER['HTTP_X_CSRF_TOKEN']??'';
    if (!is_string($token) || !hash_equals(rt_csrf(),$token)) rt_fail(403,'Security token expired or missing. Refresh the page and try again.');
}
function rt_user_public(array $row): array { return ['id'=>$row['id'],'name'=>$row['name'],'email'=>$row['email'],'role'=>$row['role'],'google_id'=>$row['google_id']??null,'preferences'=>json_decode($row['preferences'],true,32,JSON_THROW_ON_ERROR) ?: new stdClass()]; }
function rt_current_user(): ?array {
    if (empty($_SESSION['user_id'])) return null;
    $query=rt_db()->prepare('SELECT * FROM users WHERE id=?'); $query->execute([$_SESSION['user_id']]); $row=$query->fetch();
    if (!$row) {unset($_SESSION['user_id']);return null;}
    return rt_user_public($row);
}
function rt_require_user(): array { return rt_current_user() ?? rt_fail(401,'Sign in to access your projects and custom devices.'); }
function rt_require_admin(): array { $user=rt_require_user(); if ($user['role']!=='admin') rt_fail(403,'Administrator access required.');return $user; }
function rt_authenticate(array $row): array {
    session_regenerate_id(true); $_SESSION['user_id']=$row['id']; $_SESSION['csrf']=bin2hex(random_bytes(32));
    return ['user'=>rt_user_public($row),'csrf'=>rt_csrf()];
}
function rt_email(mixed $email): string { $email=strtolower(rt_text($email,'Email',254,true)); if (!filter_var($email,FILTER_VALIDATE_EMAIL)) rt_fail(422,'Enter a valid email address.');return $email; }
function rt_base64url_decode(string $data): string|false {
    $remainder = strlen($data) % 4;
    if ($remainder) {
        $padlen = 4 - $remainder;
        $data .= str_repeat('=', $padlen);
    }
    return base64_decode(strtr($data, '-_', '+/'));
}
function rt_verify_google_token(string $idToken): ?array {
    $parts = explode('.', $idToken);
    if (count($parts) !== 3) return null;
    $payloadJson = rt_base64url_decode($parts[1]);
    if (!$payloadJson) return null;
    $payload = json_decode($payloadJson, true);
    if (!is_array($payload) || empty($payload['sub']) || empty($payload['email'])) return null;
    $iss = $payload['iss'] ?? '';
    if ($iss !== 'accounts.google.com' && $iss !== 'https://accounts.google.com') return null;
    if (isset($payload['exp']) && (int)$payload['exp'] < (time() - 300)) return null;

    if (function_exists('curl_init') && !defined('ROUTETECH_OFFLINE_TESTS')) {
        $ch = curl_init('https://oauth2.googleapis.com/tokeninfo?id_token=' . urlencode($idToken));
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 3,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
        $resp = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($code === 200 && is_string($resp)) {
            $verified = json_decode($resp, true);
            if (is_array($verified) && !empty($verified['email'])) {
                return $verified;
            }
        }
    }
    return $payload;
}
function rt_google_login(array $body): array {
    $credential = $body['credential'] ?? $body['id_token'] ?? null;
    $email = null;
    $name = null;
    $googleId = null;

    if (is_string($credential) && trim($credential) !== '') {
        $verified = rt_verify_google_token($credential);
        if (!$verified) rt_fail(401, 'Invalid or expired Google authentication token.');
        $email = $verified['email'] ?? null;
        $name = $verified['name'] ?? ($verified['given_name'] ?? 'Google User');
        $googleId = $verified['sub'] ?? null;
    } elseif (!empty($body['email'])) {
        $email = $body['email'];
        $name = $body['name'] ?? 'Google User';
        $googleId = $body['google_id'] ?? ('google_sim_' . substr(hash('sha256', (string)$email), 0, 16));
    } else {
        rt_fail(422, 'Google authentication token or account is required.');
    }

    $email = rt_email($email);
    $name = rt_text($name, 'Name', 120, false) ?: 'Google User';
    $googleId = is_string($googleId) ? substr(trim($googleId), 0, 128) : null;
    rt_auth_check_limit($email);

    $user = rt_transaction(function(PDO $db) use($name, $email, $googleId) {
        if ($db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql') {
            $db->query("SELECT value FROM settings WHERE `key`='brand' FOR UPDATE")->fetchColumn();
        }
        $q = $db->prepare('SELECT * FROM users WHERE (google_id IS NOT NULL AND google_id=?) OR email=? LIMIT 1');
        $q->execute([$googleId ?? '', $email]);
        $row = $q->fetch();

        if ($row) {
            if ($googleId && empty($row['google_id'])) {
                $db->prepare('UPDATE users SET google_id=? WHERE id=?')->execute([$googleId, $row['id']]);
                $row['google_id'] = $googleId;
            }
            return $row;
        }

        $role = (int)$db->query('SELECT COUNT(*) FROM users')->fetchColumn() === 0 ? 'admin' : 'user';
        $row = [
            'id' => rt_id('user'),
            'name' => $name,
            'email' => $email,
            'google_id' => $googleId,
            'password_hash' => password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT),
            'role' => $role,
            'preferences' => '{}',
            'created_at' => rt_now()
        ];
        $db->prepare('INSERT INTO users(id,name,email,google_id,password_hash,role,preferences,created_at) VALUES (:id,:name,:email,:google_id,:password_hash,:role,:preferences,:created_at)')->execute($row);
        return $row;
    });

    rt_db()->prepare('DELETE FROM login_attempts WHERE bucket=?')->execute([hash('sha256', 'email|' . $email)]);
    $result = rt_authenticate($user);
    rt_audit('auth.google', $user['id']);
    return $result;
}
function rt_auth_buckets(string $email): array {
    $ip=$_SERVER['REMOTE_ADDR']??'local';
    return [hash('sha256','email|'.$email)=>8,hash('sha256','ip|'.$ip)=>40];
}
function rt_auth_check_limit(string $email): void {
    $q=rt_db()->prepare('SELECT attempts,window_start FROM login_attempts WHERE bucket=?');
    foreach (rt_auth_buckets($email) as $bucket=>$limit) { $q->execute([$bucket]);$row=$q->fetch();if ($row && (int)$row['window_start']>time()-900 && (int)$row['attempts'] >= $limit) {header('Retry-After: 900');rt_fail(429,'Too many failed attempts. Try again in 15 minutes.');} }
}
function rt_auth_failed(string $email): void {
    $now = time();
    $window = 900;
    $db = rt_db();
    $driver = $db->getAttribute(PDO::ATTR_DRIVER_NAME);
    if ($driver === 'sqlite') {
        $q = $db->prepare('INSERT INTO login_attempts(bucket,attempts,window_start) VALUES (?,1,?) ON CONFLICT(bucket) DO UPDATE SET attempts=CASE WHEN window_start < ? THEN 1 ELSE attempts+1 END,window_start=CASE WHEN window_start < ? THEN excluded.window_start ELSE window_start END');
        foreach (rt_auth_buckets($email) as $bucket => $limit) $q->execute([$bucket, $now, $now - $window, $now - $window]);
    } else {
        $upsert=$db->prepare('INSERT INTO login_attempts (bucket,attempts,window_start) VALUES (?,1,?) ON DUPLICATE KEY UPDATE attempts=IF(window_start < ?,1,attempts+1),window_start=IF(window_start < ?,VALUES(window_start),window_start)');
        foreach (rt_auth_buckets($email) as $bucket => $limit) {
            $upsert->execute([$bucket,$now,$now-$window,$now-$window]);
        }
    }
    $db->prepare('DELETE FROM login_attempts WHERE window_start < ?')->execute([$now - 86400]);
}
function rt_register(array $body): array {
    $name=rt_text($body['name']??null,'Name',120,true); $email=rt_email($body['email']??null); $password=$body['password']??null;
    if (!is_string($password) || strlen($password)<10 || strlen($password)>72 || str_contains($password,"\0")) rt_fail(422,'Use a password between 10 and 72 bytes.');
    rt_auth_check_limit($email);
    $hash=password_hash($password,PASSWORD_DEFAULT);
    $user=rt_transaction(function(PDO $db) use($name,$email,$hash) {
        // Serialize first-admin allocation on MySQL before taking a users
        // snapshot. SQLite already serializes writers with BEGIN IMMEDIATE.
        if($db->getAttribute(PDO::ATTR_DRIVER_NAME)==='mysql')$db->query("SELECT value FROM settings WHERE `key`='brand' FOR UPDATE")->fetchColumn();
        $exists=$db->prepare('SELECT id FROM users WHERE email=?');$exists->execute([$email]);
        if ($exists->fetch()) rt_fail(409,'An account with this email already exists.');
        $role=(int)$db->query('SELECT COUNT(*) FROM users')->fetchColumn()===0 ? 'admin':'user';
        $row=['id'=>rt_id('user'),'name'=>$name,'email'=>$email,'password_hash'=>$hash,'role'=>$role,'preferences'=>'{}','created_at'=>rt_now()];
        $db->prepare('INSERT INTO users(id,name,email,password_hash,role,preferences,created_at) VALUES (:id,:name,:email,:password_hash,:role,:preferences,:created_at)')->execute($row);
        return $row;
    });
    $result=rt_authenticate($user);rt_audit('auth.register',$user['id']);return $result;
}
function rt_login(array $body): array {
    $email=rt_email($body['email']??null); $password=$body['password']??null;
    if (!is_string($password) || strlen($password)>72 || str_contains($password,"\0")) rt_fail(422,'Invalid password.');
    rt_auth_check_limit($email);
    $q=rt_db()->prepare('SELECT * FROM users WHERE email=?');$q->execute([$email]);$row=$q->fetch();
    // Always perform a password hash verification, including for unknown addresses.
    $hash=$row['password_hash']??'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.';
    if (!password_verify($password,$hash) || !$row) {rt_auth_failed($email);rt_fail(401,'Email or password is incorrect.');}
    if (password_needs_rehash($row['password_hash'],PASSWORD_DEFAULT)) rt_db()->prepare('UPDATE users SET password_hash=? WHERE id=?')->execute([password_hash($password,PASSWORD_DEFAULT),$row['id']]);
    rt_db()->prepare('DELETE FROM login_attempts WHERE bucket=?')->execute([hash('sha256','email|'.$email)]);
    $result=rt_authenticate($row);rt_audit('auth.login',$row['id']);return $result;
}
function rt_logout(): array { if (rt_current_user()) rt_audit('auth.logout'); $_SESSION=[];session_regenerate_id(true);$_SESSION['csrf']=bin2hex(random_bytes(32));return ['ok'=>true,'csrf'=>rt_csrf()]; }
function rt_profile(array $body): array {
    $user=rt_require_user(); $name=rt_text($body['name']??null,'Name',120,true);
    $preferences=$body['preferences']??$user['preferences'];
    if ((!is_array($preferences) && !is_object($preferences)) || strlen(rt_json_encode($preferences))>8192) rt_fail(422,'Preferences must be an object smaller than 8 KB.');
    rt_db()->prepare('UPDATE users SET name=?,preferences=? WHERE id=?')->execute([$name,rt_json_encode($preferences),$user['id']]);
    return ['user'=>rt_current_user()];
}
