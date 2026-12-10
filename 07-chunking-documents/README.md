# RAG from Scratch #2 – Chunking Documents by Headings (pgvector + Ollama)

Video: _link after publishing_ (Wed 30 Dec 2026, 17:00 CET) · Previous: [#1 – pgvector + embeddings](../06-rag-pgvector-embeddings/)

Four documents of an example pet shop, **Hilltop Pets**, cut at every `## ` heading into 16 chunks,
each chunk saved with its own vector. Then one line of code moves the right answer from number 3 to number 1.

## Files

```
07-chunking-documents/
├── n8n/
│   ├── compose.yaml      ← n8n + postgres (pgvector) + ollama + php (same as #1)
│   ├── .env.example      ← copy to .env, change the password
│   └── php/Dockerfile    ← official PHP + the Postgres driver
└── rag/
    ├── docs/             ← returns.md, shipping.md, sizes.md, food.md
    ├── lib.php           ← database connection + embed() – used by both scripts
    ├── ingest.php        ← cut the documents at headings, save every chunk with its vector
    └── search.php        ← the 3 chunks closest to a question
```

## Steps

You need the setup from [#1](../06-rag-pgvector-embeddings/) (Docker Desktop, postgres, ollama with `nomic-embed-text`, php).
**Run all commands in the folder with `compose.yaml`** (`n8n`).

1. Create the table:
   ```
   docker compose exec postgres psql -U rag -c "CREATE TABLE chunks (id serial PRIMARY KEY, source text NOT NULL, heading text NOT NULL, content text NOT NULL, embedding vector(768));"
   ```
   | Column | What is in it |
   |---|---|
   | `source` | file name, e.g. `sizes.md` |
   | `heading` | the `## ` heading, e.g. `Collar sizes` |
   | `content` | the text (after the fix: title + heading + text) |
   | `embedding` | the vector, 768 numbers (`nomic-embed-text`) |
2. Load the documents:
   ```
   docker compose exec php php ingest.php
   ```
   → `Chunks in the database: 16`
3. Ask:
   ```
   docker compose exec php php search.php "My dog has a 40 cm neck. Which collar should I buy?"
   docker compose exec php php search.php "Nobody was home when the courier came"
   ```

## The one-line fix

In `ingest.php`:
```php
$content = $text;                          // before
$content = "$title - $heading\n$text";     // after
```
The word "collar" is only in the heading `## Collar sizes`, so without the heading the vector doesn't know it.
**After every change run `ingest.php` again** – the database still has the old vectors.

Result from the video (smaller number = closer):
```
before:  0.340  sizes.md - Between two sizes      ← wrong part first
         0.362  sizes.md - Collar sizes           ← number 3
after:   0.260  sizes.md - Collar sizes           ← number 1
```
The files here already contain the fix. To see the "before" result, change the line back to `$content = $text;`.

Recorded with pgvector 0.8.7 (Postgres 18), Ollama 0.40.19, nomic-embed-text, PHP 8.5.

## Common problems

| Problem | Fix |
|---|---|
| `no configuration file provided` | You are not in the folder with `compose.yaml`. |
| `relation "chunks" does not exist` | Run step 1 (CREATE TABLE) first. |
| Changed `ingest.php`, but the result is the same | Run `ingest.php` again – the vectors are made only when you load the documents. |
| `expected 768 dimensions` | A different embedding model gives a different length. Use `nomic-embed-text` for documents and questions. |

Next episode: the AI reads these chunks, writes the answer and shows the source.
