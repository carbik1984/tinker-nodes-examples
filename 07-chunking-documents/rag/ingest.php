<?php
require __DIR__ . '/lib.php';

// Start clean, so we can run the script again after every change
$db->exec('TRUNCATE chunks RESTART IDENTITY');
$insert = $db->prepare('INSERT INTO chunks (source, heading, content, embedding) VALUES (?, ?, ?, ?::vector)');

foreach (glob(__DIR__ . '/docs/*.md') as $file) {
    $source = basename($file);

    // Cut the document at every "## " heading
    $parts = preg_split('/^## /m', file_get_contents($file));
    $title = trim(array_shift($parts), "# \r\n");

    foreach ($parts as $part) {
        // First line = heading, the rest = text
        [$heading, $text] = array_map('trim', explode("\n", $part, 2));

        // The fix from the video: add the document title and the heading to the text.
        // Before it was only $text - and "collar" (only in the heading) was missing from the vector.
        $content = "$title - $heading\n$text";

        $insert->execute([$source, $heading, $content, embed($content)]);
        echo "Saved: $source - $heading\n";
    }
}

echo "\nChunks in the database: " . $db->query('SELECT count(*) FROM chunks')->fetchColumn() . "\n";