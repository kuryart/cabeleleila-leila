# Cabeleleila Leila

## Setup

Instalar PHP e composer:

- **macOS**: `/bin/bash -c "$(curl -fsSL https://php.new/install/mac/8.5)"`
- **Windows (executar como administrador)**: `Set-ExecutionPolicy Bypass -Scope Process -Force; [System.Net.ServicePointManager]::SecurityProtocol = [System.Net.ServicePointManager]::SecurityProtocol -bor 3072; iex ((New-Object System.Net.WebClient).DownloadString('https://php.new/install/windows/8.5'))`
- **Linux**: `/bin/bash -c "$(curl -fsSL https://php.new/install/linux/8.5)"`

Executar os comandos:

```bash
# 1. Instalar dependências e compilar
composer install
npm install
npm build

# 2. Configurar ambiente
cp .env.example .env
php artisan key:generate

# 3. Banco de dados
touch database/database.sqlite
php artisan migrate --seed

# 4. Docker
cd .docker
docker compose up -d

# 5. Rodar o projeto
cd ..
composer run dev
```

Em outro terminal, executar:

```bash
# 6. Worker
php artisan queue:work
```

### Explicação dos comandos

> O comando `docker compose up -d` executa um container com o Mailpit para testar o envio de e-mails, um container com PostgreSQL e outro com MySQL (o projeto utiliza SQLite para facilitar, mas em produção recomenda-se o uso de um desses dois. O Laravel torna fácil alternar de um para o outro alterando-se apenas algumas configurações).

---

> O comando `php artisan queue:work` executa o worker do Laravel para o envio de e-mails assíncronos. Sem isso, o disparo de alguns e-mails não funciona.

---

> `cp .env.example .env` copia o arquivo .env de exemplo com variáveis de ambiente.

---

> `npm install` instala as dependências do node e `npm build` faz build dos arquivos referentes a typescript (frontend).

---

> `composer install` instala as dependências do composer (PHP) e `composer run dev` executa o servidor via composer com os arquivos referentes ao backend em PHP.

---

> `php artisan key:generate` gera a chave de aplicativo para o Laravel.

---

> `touch database/database.sqlite` cria o arquivo de banco de dados.

---

> `php artisan migrate --seed` sobe as migrations e gera dados para teste com um seeder.

---

## Comandos úteis

- `php artisan make:admin novo-admin@email.com --name="Nome do Admin"` - Cria o usuário admin. A senha aparece no console e deve ser alterada no primeiro acesso. Este comando não é necessário pois o seeder já cria o admin, mas em produção ele seria necessário.

## Testes

```bash
php artisan test
```

## Documentação

Documentação disponível [aqui](./docs/documentacao.md).

## Observações

- O Laravel cria alguns arquivos de IA automaticamente, como `AGENTS.md`. Eles foram removidos. No `.gitignore` ainda constam alguns desses arquivos.
- Uma opção com Laravel é utilizar o [Laravel Sail](https://laravel.com/php/docs/sail). Ele provê um ambiente com PHP, MySQL e Redis (para gerenciamento de cache) utilizando containers Docker. Optei por não utilizá-lo para simplificar a avaliação.
- Optei por utilizar o SQLite localizado na mesma pasta do projeto para simplificar. Em produção, dificilmente isso seria recomendado. Outras opções incluem subir um container docker com MySQL ou PostgreSQL, ou gerenciar instalações deles diretamente na máquina, sem utilizar virtualização (mais recomendado utilizar docker). Nesta avaliação, incluí um container MySQL e outro PostgreSQL apenas para demonstração.
- Optei por abrir portas do dispositivo ao utilizar o docker para simplificar. O mais correto para produção é utilizar um proxy reverso como Caddy, Nginx Proxy Manager ou Traefik, fechar as portas do dispositivo (com exceção da 443 e 80) e manter os containers se comunicando através de uma rede bridge.
- Optei por utilizar um starter kit do Laravel para simplificar o desenvolvimento. Ele já cuida de questões como SSR e autenticação pelo Fortify, além de proporcionar integração com frameworks frontend diversos como Vue, React e Svelte.
- O framework frontend escolhido foi o React.
- No painel de segurança existe a opção de two factor authentication e passkey. O starter kit do Laravel cria automaticamente. Essas funcionalidades não foram testadas, e talvez não funcionem num ambiente de desenvolvimento.
- O Laravel é um framework monolítico, mas é possível utilizá-lo apenas como backend, separando o frontend em outro endereço. Isso gera problemas com o CSRF token por causa da política de CORS do Laravel para evitar ataques XSS, demandando trabalho para resolver. Para simplificar, a arquitetura escolhida foi a monolítica.
- O padrão de arquitetura escolhido é o MVC, pois é a arquitetura utilizada pelo Laravel.
- Em produção precisaríamos de uma forma de manter o worker do Laravel rodando para enviar e-mails. As opções incluem Supervisor, serviços do systemd, um cron job verificando se o worker está rodando, etc.
- O código foi formatado automaticamente usando o `pint` (PHP) e o `npx vp check --fix`.
- O código passa no CI check do Github Actions. ✅
- Muitas escolhas podem ser tomadas para uma aplicação em produção. Nginx, RabbitMQ, Redis, Load Balancers, etc. Para a aplicação em questão, tudo isso seria overkill. Uma hospedagem simples num VPSda hostinger ou hostgator já resolveriam, mas também seria possível utilizar a Digital Ocean, por exemplo. AWS e Azure também seria overkill.
- Seria possível criar um test coverage utilizando PCOV e XDebug, conforme descrito neste [site](https://laravel-news.com/generate-code-coverage-in-laravel-with-pcov), porém isso exigiria a instalação do PCOV e do XDebug, dificultando o processo. Por isso, não foi criado test coverage.
- Foram adotados testes de integração (feature), porém não testes unitários.
