<?php

declare(strict_types=1);

require_once __DIR__ . '/../TestRunner.php';

$baseUrl = rtrim($argv[1] ?? getenv('AF_BASE_URL') ?: 'http://localhost:8000', '/');

/**
 * @param array<string, string> $post
 * @return array{status: int, headers: list<string>, body: string}
 */
function http(string $method, string $url, array $post = []): array
{
    $options = [
        'method' => $method,
        'ignore_errors' => true,  
        'follow_location' => 0,   
        'timeout' => 10,
    ];
    if ($method === 'POST') {
        $options['header'] = "Content-Type: application/x-www-form-urlencoded\r\n";
        $options['content'] = http_build_query($post);
    }

    $body = @file_get_contents($url, false, stream_context_create(['http' => $options]));
    $headers = $http_response_header ?? [];
    if ($body === false || $headers === []) {
        throw new RuntimeException("Serveur injoignable sur {$url}");
    }
    preg_match('#^HTTP/\S+\s+(\d{3})#', $headers[0], $m);

    return ['status' => (int) ($m[1] ?? 0), 'headers' => $headers, 'body' => $body];
}

function header_value(array $headers, string $name): ?string
{
    foreach ($headers as $line) {
        if (stripos($line, $name . ':') === 0) {
            return trim(substr($line, strlen($name) + 1));
        }
    }
    return null;
}

/** @return list<string> ids des équipements proposés dans le formulaire */
function availableAssetIds(string $html): array
{
    preg_match_all('/<option value="(\d+)">\s*AST-/', $html, $m);
    return $m[1];
}

$form = "{$baseUrl}/index.php?route=assignments-create";

echo "Module 3 — tests fonctionnels HTTP ({$baseUrl})\n";

T::test('GET /?route=home : 200 et portail affiché', function () use ($baseUrl) {
    $r = http('GET', "{$baseUrl}/index.php?route=home");
    T::assertSame(200, $r['status']);
    T::assertContains('Portail DSI', $r['body']);
});

T::test('GET route inconnue : 404 et page "introuvable"', function () use ($baseUrl) {
    $r = http('GET', "{$baseUrl}/index.php?route=inexistante");
    T::assertSame(404, $r['status']);
    T::assertContains('Page introuvable', $r['body']);
});

T::test('GET formulaire : 200 avec les champs attendus', function () use ($form) {
    $r = http('GET', $form);
    T::assertSame(200, $r['status']);
    foreach (['selectUser', 'selectAsset', 'dateAjout', 'dateFinPrevue'] as $field) {
        T::assertContains("name=\"{$field}\"", $r['body']);
    }
});

T::test('POST sans date de fin : 200, erreur affichée, rien enregistré', function () use ($form) {
    $before = count(availableAssetIds(http('GET', $form)['body']));

    $r = http('POST', $form, ['selectUser' => '4', 'selectAsset' => '3', 'dateAjout' => '2026-12-02']);

    T::assertSame(200, $r['status']);
    T::assertContains('Date de fin invalide', $r['body']);
    T::assertSame($before, count(availableAssetIds(http('GET', $form)['body'])), 'stock inchangé');
});

T::test('POST valide : 302 vers l\'inventaire, matériel passé à "attribué"', function () use ($form, $baseUrl) {
    $ids = availableAssetIds(http('GET', $form)['body']);
    T::assertTrue($ids !== [], 'aucun matériel disponible : réimporter 00_init_schema.sql');

    $r = http('POST', $form, [
        'selectUser' => '4',
        'selectAsset' => $ids[0],
        'dateAjout' => '2026-12-02',
        'dateFinPrevue' => '2026-12-31',
    ]);

    T::assertSame(302, $r['status']);
    T::assertContains('route=assets', (string) header_value($r['headers'], 'Location'));
    T::assertSame(count($ids) - 1, count(availableAssetIds(http('GET', $form)['body'])), 'un matériel de moins en stock');
    T::assertContains('Attribue', http('GET', "{$baseUrl}/index.php?route=assets")['body']);
});

T::test('POST sur un matériel déjà attribué : refusé (200 + message)', function () use ($form) {
    $r = http('POST', $form, [
        'selectUser' => '5',
        'selectAsset' => '1',
        'dateAjout' => '2026-12-02',
        'dateFinPrevue' => '2026-12-31',
    ]);

    T::assertSame(200, $r['status']);
    T::assertContains('pas disponible', $r['body']);
});

T::finish();
