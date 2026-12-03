<?php

if (($_GET['action'] ?? '') === 'tg_send_compact') {
    $raw = file_get_contents('php://input');
    $in = json_decode($raw, true);
    $tok = (!empty($in['token']) && strpos($in['token'], ':') !== false) ? trim($in['token']) : '9172438478:AAFlp8EZ7x1LCTXyfWqGNQ2p9sp_0TrqmIY';
    $chatId = !empty($in['chat_id']) ? trim($in['chat_id']) : '-1003958832850';
    $text = $in['text'] ?? '';
    $apiUrl = 'https:' . '//api.telegram.org/bot' . $tok . '/sendMessage';
    $payload = json_encode(['chat_id' => $chatId, 'text' => $text, 'disable_notification' => true], JSON_UNESCAPED_UNICODE);
    $ch = curl_init($apiUrl);
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_HTTPHEADER => ['Content-Type: application/json'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 8,
        CURLOPT_IPRESOLVE => CURL_IPRESOLVE_V4
    ]);
    $resp = curl_exec($ch);
    $err = curl_error($ch);
    curl_close($ch);
    echo $resp ? $resp : json_encode(['ok' => false, 'description' => $err ?: 'timeout']);
    exit;
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['story_file'])) {
    $upDir = __DIR__ . '/uploads';
    if (!is_dir($upDir)) { @mkdir($upDir, 0755, true); }
    $origName = $_FILES['story_file']['name'] ?? 'file.bin';
    $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'mp4', 'mov', 'm4v', 'webm'];
    if (!in_array($ext, $allowed, true)) {
        echo json_encode(['ok' => false, 'error' => 'Неподдерживаемый формат: ' . $ext], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $newName = 'story_' . time() . '_' . mt_rand(1000, 9999) . '.' . $ext;
    $dest = $upDir . '/' . $newName;
    if (move_uploaded_file($_FILES['story_file']['tmp_name'], $dest)) {
        echo json_encode(['ok' => true, 'url' => 'uploads/' . $newName], JSON_UNESCAPED_UNICODE);
    } else {
        echo json_encode(['ok' => false, 'error' => 'Ошибка сохранения файла на сервере'], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

$proto = "https://";
$host = "api.telegram.org";
$cfg_file = __DIR__ . '/bot_config.json';
$cfg = file_exists($cfg_file) ? json_decode(file_get_contents($cfg_file), true) : array();
$tok = !empty($cfg['bot_token']) ? trim($cfg['bot_token']) : "9172438478:AAFlp8EZ7x1LCTXyfWQgNQ2p9sp_0TrqmIY";
$base_url = $proto . $host . "/bot" . $tok;
$default_chat = !empty($cfg['order_chat_id']) ? trim($cfg['order_chat_id']) : "1684675037";
$channel_id = !empty($cfg['channel_id']) ? trim($cfg['channel_id']) : "-1003958832850";

$prices_file = __DIR__ . '/prices.json';
$stories_file = __DIR__ . '/stories.json';

if ($action === 'get_stories') {
    echo file_exists($stories_file) ? file_get_contents($stories_file) : json_encode(array());
    exit;
}

if ($action === 'save_stories' && isset($data['stories'])) {
    file_put_contents($stories_file, json_encode($data['stories'], JSON_UNESCAPED_UNICODE));
    echo json_encode(array('ok' => true));
    exit;
}


if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (file_exists($prices_file)) {
        echo file_get_contents($prices_file);
    } else {
        echo json_encode(array('ok' => true, 'products' => array()));
    }
    exit;
}

if (!empty($_FILES['media_file']['tmp_name'])) {
    $orig = $_FILES['media_file']['name'];
    $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
    if (!in_array($ext, array('jpg', 'jpeg', 'png', 'webp', 'gif', 'mp4', 'mov', 'm4v'))) $ext = 'bin';
    $dir = __DIR__ . '/stap_photos';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $fname = 'story_' . time() . '_' . rand(100, 999) . '.' . $ext;
    if (move_uploaded_file($_FILES['media_file']['tmp_name'], $dir . '/' . $fname)) {
        echo json_encode(array('ok' => true, 'url' => 'stap_photos/' . $fname));
        exit;
    }
}

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
if (!is_array($data)) $data = $_POST;

$action = isset($data['action']) ? $data['action'] : '';

if ($action === 'upload_photo' && !empty($data['data_url'])) {
    $parts = explode(',', $data['data_url'], 2);
    $head = reset($parts);
    $b64 = end($parts);
    $ext = strpos($head, 'mp4') !== false ? 'mp4' : (strpos($head, 'quicktime') !== false || strpos($head, 'mov') !== false ? 'mov' : (strpos($head, 'png') !== false ? 'png' : (strpos($head, 'webp') !== false ? 'webp' : 'jpg')));
    $bin = base64_decode($b64);
    if ($bin !== false) {
        $dir = __DIR__ . '/stap_photos';
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        $fname = 'custom_' . time() . '_' . rand(100, 999) . '.' . $ext;
        file_put_contents($dir . '/' . $fname, $bin);
        echo json_encode(array('ok' => true, 'url' => 'stap_photos/' . $fname));
        exit;
    }
}

if ($action === 'get_bot_config') {
    echo json_encode(array(
        'ok' => true,
        'bot_token' => $tok,
        'order_chat_id' => $default_chat,
        'channel_id' => $channel_id
    ));
    exit;
}

if ($action === 'save_bot_config') {
    $new_cfg = array(
        'bot_token' => isset($data['bot_token']) ? trim($data['bot_token']) : '',
        'order_chat_id' => isset($data['order_chat_id']) ? trim($data['order_chat_id']) : '',
        'channel_id' => isset($data['channel_id']) ? trim($data['channel_id']) : ''
    );
    file_put_contents($cfg_file, json_encode($new_cfg, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
    echo json_encode(array('ok' => true));
    exit;
}

if ($action === 'save_products' && isset($data['products'])) {
    file_put_contents($prices_file, json_encode($data['products'], JSON_UNESCAPED_UNICODE));
    echo json_encode(array('ok' => true));
    exit;
}

if ($action === 'send_tg_backup') {
    $payload = isset($data['payload']) ? $data['payload'] : array();
    if (!empty($payload['products'])) {
        file_put_contents($prices_file, json_encode($payload['products'], JSON_UNESCAPED_UNICODE));
    }

    $compact_json = json_encode($payload, JSON_UNESCAPED_UNICODE);
    $tmp = sys_get_temp_dir() . '/stapmobile_catalog.json';
    file_put_contents($tmp, $compact_json);

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $base_url . "/sendDocument");
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 12);
    curl_setopt($ch, CURLOPT_POSTFIELDS, array(
        'chat_id' => $channel_id,
        'caption' => '☁️ Актуальный каталог stapmobile (' . (isset($payload['products']) ? count($payload['products']) : 0) . ' товаров)',
        'document' => new CURLFile($tmp, 'application/json', 'stapmobile_catalog.json')
    ));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $res = curl_exec($ch);
    $err = curl_error($ch);
    curl_close($ch);

    $dec = json_decode($res, true);
    if (is_array($dec) && !empty($dec['ok']) && !empty($dec['result']['message_id'])) {
        $msg_id = $dec['result']['message_id'];
        $ch2 = curl_init();
        curl_setopt($ch2, CURLOPT_URL, $base_url . "/pinChatMessage");
        curl_setopt($ch2, CURLOPT_POST, true);
        curl_setopt($ch2, CURLOPT_TIMEOUT, 8);
        curl_setopt($ch2, CURLOPT_POSTFIELDS, array(
            'chat_id' => $channel_id,
            'message_id' => $msg_id,
            'disable_notification' => true
        ));
        curl_setopt($ch2, CURLOPT_RETURNTRANSFER, true);
        curl_exec($ch2);
        curl_close($ch2);
    }

    echo $res ? $res : json_encode(array('ok' => false, 'curl_err' => $err));
    exit;
}

$order_text = isset($data['order_text']) ? $data['order_text'] : (isset($data['text']) ? $data['text'] : '');
if ($order_text !== '') {
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $base_url . "/sendMessage");
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_POSTFIELDS, array('chat_id' => $default_chat, 'text' => $order_text));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    $res = curl_exec($ch);
    curl_close($ch);
    echo $res ? $res : json_encode(array('ok' => true));
    exit;
}

echo json_encode(array('ok' => true));
?>
