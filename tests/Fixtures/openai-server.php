<?php

// Kleiner Betriebsort für StreamingTest: sendet zwanzig Teile im Abstand von 50 ms.
if (str_ends_with((string) $_SERVER['REQUEST_URI'], '/models')) {
    header('Content-Type: application/json');
    echo '{"data": []}';

    return;
}
if (str_ends_with((string) $_SERVER['REQUEST_URI'], '/audio/transcriptions')) {
    header('Content-Type: application/json');
    echo json_encode(['text' => implode(' ', [$_POST['model'] ?? '-', $_FILES['file']['name'] ?? '-', $_FILES['file']['size'] ?? 0])]);

    return;
}
header('Content-Type: text/event-stream');
if (str_contains((string) file_get_contents('php://input'), 'langsam')) {
    sleep(5);   // Modell rechnet, noch keine Zeile gesendet
}
for ($i = 0; $i < 20; $i++) {
    echo 'data: '.json_encode(['choices' => [['delta' => ['content' => "Wört{$i} "]]]], JSON_UNESCAPED_UNICODE)."\n\n";
    flush();
    usleep(50_000);
}
echo "data: {\"choices\": [], \"usage\": {\"prompt_tokens\": 5, \"completion_tokens\": 20}}\n\ndata: [DONE]\n\n";
