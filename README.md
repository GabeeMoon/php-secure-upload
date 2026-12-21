# Upload seguro de arquivos em PHP

Recebimento de arquivo enviado pelo usuário com as checagens que um backend precisa fazer antes de gravar qualquer coisa em disco: erro de upload, tamanho máximo, MIME real do conteúdo via `finfo`, allowlist de tipos, extensão coerente com o conteúdo e nome aleatório gerado no servidor, com armazenamento fora da raiz pública.

Extensão e `$_FILES['type']` são controlados por quem envia o arquivo. Quem valida upload olhando só para o nome aceita um script disfarçado de imagem. Aqui a decisão é pelo conteúdo: o `finfo` lê os bytes e diz o tipo real, e só entra o que estiver na allowlist (JPEG, PNG e PDF).

## Como funciona

1. O arquivo chega como `UploadedFileData` (montado a partir do `$_FILES` ou direto, o que torna a classe testável sem servidor web).
2. `SecureUploader` rejeita erro de upload, arquivo vazio e tamanho acima do limite configurado.
3. O MIME real é lido com `finfo` e conferido contra a allowlist; a extensão do nome original precisa corresponder ao conteúdo.
4. O nome gravado é aleatório (`random_bytes`), com a extensão derivada do MIME real — o nome enviado pelo usuário nunca vira caminho em disco.
5. O destino é um diretório fora da raiz pública, criado com permissão restrita.

Cada rejeição lança `UploadRejectedException` com um motivo legível por máquina (`too_large`, `mime_not_allowed`, `extension_mismatch`, ...), pronto para virar resposta 422 na API.

## Uso

```php
$uploader = new SecureUploader(__DIR__ . '/../storage/uploads', maxBytes: 2 * 1024 * 1024);

try {
    $stored = $uploader->store(UploadedFileData::fromFilesArray($_FILES['arquivo']));
    // $stored->storedName, $stored->mimeType, $stored->size
} catch (UploadRejectedException $e) {
    // responder 422 com $e->getMessage()
}
```

## Rodar

```bash
composer install
vendor/bin/phpunit   # 6 testes
php demo.php         # PNG válido aceito + PHP disfarçado de .png rejeitado
```

Os testes cobrem arquivo válido com nome aleatório, MIME disfarçado, tamanho excedido, extensão incoerente com o conteúdo, erro de upload e unicidade dos nomes gerados.

## Stack

PHP 8.3, `finfo` (ext-fileinfo), PHPUnit 11. Sem framework: a regra de validação fica isolada e pode ser plugada em Symfony, Laravel ou PHP puro.
