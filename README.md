# Cabeleleila Leila

## Como testar

Instalar PHP e composer:

- **macOS**: `/bin/bash -c "$(curl -fsSL https://php.new/install/mac/8.5)"`
- **Windows (executar como administrador)**: `Set-ExecutionPolicy Bypass -Scope Process -Force; [System.Net.ServicePointManager]::SecurityProtocol = [System.Net.ServicePointManager]::SecurityProtocol -bor 3072; iex ((New-Object System.Net.WebClient).DownloadString('https://php.new/install/windows/8.5'))`
- **Linux**: `/bin/bash -c "$(curl -fsSL https://php.new/install/linux/8.5)"`

Executar os comandos:

```
cd .docker
docker compose up -d
cd ..
cp .env.example .env
npm install && npm build
composer run dev
```

## Comandos úteis

- `php artisan make:admin leila@cabeleleila.com --name="Leila"` - Cria o usuário admin. A senha aparece no console e deve ser alterada no primeiro acesso.

## Observações

- O Laravel cria alguns arquivos de IA automaticamente, como `AGENTS.md`. Eles foram removidos. No `.gitignore` ainda constam alguns desses arquivos.
- Uma opção com Laravel é utilizar o [Laravel Sail](https://laravel.com/php/docs/sail). Ele provê um ambiente com PHP, MySQL e Redis (para gerenciamento de cache) utilizando containers Docker. Optei por não utilizá-lo para simplificar a avaliação.
- Optei por utilizar o SQLite localizado na mesma pasta do projeto para simplificar. Em produção, dificilmente isso seria recomendado. Outras opções incluem subir um container docker com MySQL ou PostgreSQL, ou gerenciar instalações deles diretamente na máquina, sem utilizar virtualização (mais recomendado utilizar docker).
- Optei por utilizar um starter kit do Laravel para simplificar o desenvolvimento. Ele já cuida de questões como SSR e autenticação pelo Fortify, além de proporcionar integração com frameworks frontend diversos como Vue, React e Svelte.
- O framework frontend escolhido foi o React.
- No painel de segurança existe a opção de two factor authentication e passkey. O starter kit do Laravel cria automaticamente. Essas funcionalidades não foram testadas, e talvez não funcionem num ambiente de desenvolvimento.
