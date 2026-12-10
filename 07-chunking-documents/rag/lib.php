<?php
// Connect to Postgres - the password comes from .env through Docker
$db = new PDO('pgsql:host=postgres;dbname=rag', 'rag', getenv('DB_PASSWORD'));
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Turn text into a vector (768 numbers) with Ollama
function embed(string $text): string
{
    $response = file_get_contents('http://ollama:11434/api/embed', false, stream_context_create([
        'http' => [
            'method'  => 'POST',
            'header'  => 'Content-Type: application/json',
            'content' => json_encode(['model' => 'nomic-embed-text', 'input' => $text]),
        ],
    ]));
    $vector = json_decode($response, true)['embeddings'][0];
    return '[' . implode(',', $vector) . ']';
}