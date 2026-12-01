<?php
// Sólo para php -S 127.0.0.1:11500 retrofix/tests/ollama_mock.php.
if (PHP_SAPI !== 'cli-server') { http_response_code(404); exit; }
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($path === '/api/chat' && (getenv('MOCK_ERROR') || isset($_GET['error']))) { http_response_code(500); exit; }
if ($path === '/api/chat' && (getenv('MOCK_DELAY') || isset($_GET['lento']))) sleep((int)(getenv('MOCK_DELAY') ?: 4));
header('Content-Type: application/json');
if ($path === '/api/tags') {
    echo json_encode(['models'=>[['name'=>getenv('RETROFIX_IA_MODELO') ?: 'qwen2.5:3b']]]);
} elseif ($path === '/api/chat') {
    $request = json_decode(file_get_contents('php://input'), true);
    $last = end($request['messages'])['content'] ?? '';
    $facts = explode("HECHOS:\n",$last,2)[1] ?? '';
    $first = explode("\n", $facts)[0];
    $reply = getenv('MOCK_HALLUCINATION') ? 'El precio es $999999.99.' : 'Mock local: '.$first;
    echo json_encode(['message'=>['content'=>$reply]],JSON_UNESCAPED_UNICODE);
} else { http_response_code(404); }
