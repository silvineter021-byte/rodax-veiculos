# Publicar o código do RODAX

## GitHub e hospedagem são etapas diferentes

O GitHub armazena o código, mas não executa PHP nem fornece o banco MySQL do RODAX. O projeto precisa de uma hospedagem com PHP 8.2+, MySQL/MariaDB, PDO MySQL, cURL, GD, fileinfo, OpenSSL e mbstring. Configure o document root da hospedagem para a pasta `public/`.

## Preparar a configuração do servidor

1. Crie o banco MySQL com `utf8mb4` e InnoDB e um usuário dedicado com permissões somente para o banco do RODAX.
2. Copie `.env.example` para `.env` na raiz privada do projeto. Preencha `APP_URL`, `APP_KEY`, `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` e, se disponível, `FIPE_API_TOKEN`. Nunca envie `.env` ao GitHub.
3. Gere `APP_KEY` com `php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"` e configure a mesma chave no `.env` do servidor.
4. Antes de cada migration, faça backup do banco. Aplique em ordem somente os arquivos `database/migrations/NNN_*.sql`; não execute `*_rollback.sql` nem seeds de teste em produção.
5. Dê ao usuário do PHP permissão de escrita em `storage/` e `public/uploads/`. Preserve os arquivos `.htaccess` de `public/` e `public/uploads/` quando usar Apache.
6. Ative HTTPS, confirme persistência de `public/uploads/` e valide a conexão ao banco e as rotas `/`, `/veiculos` e `/fipe` após o deploy.

## Enviar o repositório ao GitHub

O projeto local já está versionado em um commit com 225 arquivos e tem o remoto `origin` configurado para `https://github.com/silvineter021-byte/Rodax-Tcc.git`. Para enviar o commit depois de confirmar que esse é o repositório e a visibilidade desejados, execute na raiz:

```powershell
git push -u origin main
```

Se usar outro repositório, ajuste o remoto antes do push: `git remote set-url origin https://github.com/SEU-USUARIO/SEU-REPOSITORIO.git`.

O `.gitignore` exclui `.env`, backups, sessões, logs e imagens de uploads; migrations, código, views, documentação e testes permanecem incluídos. Revise `git status` antes do commit para confirmar que nenhum segredo ou dado local foi selecionado.

## Otimizações de entrega

O Apache comprime HTML, CSS, JavaScript e SVG quando `mod_deflate` está habilitado. `mod_expires` aplica cache curto a CSS/JavaScript e cache maior às imagens e SVG. Ambos os blocos são opcionais e não afetam servidores que não carregam esses módulos.
