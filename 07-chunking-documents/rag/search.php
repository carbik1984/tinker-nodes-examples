<?php
require __DIR__ . '/lib.php';

// Find the 3 chunks closest in meaning to the question
$question = $argv[1] ?? 'How long does shipping take?';
$search = $db->prepare('SELECT source, heading, content, embedding <=> ?::vector AS distance FROM chunks ORDER BY distance LIMIT 3');
$search->execute([embed($question)]);

echo "\nQuestion: $question\n";
foreach ($search as $row) {
    printf("\n%.3f  %s - %s\n%s\n", $row['distance'], $row['source'], $row['heading'], $row['content']);
}