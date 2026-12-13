# Arquitetura

## Ferramentas

- Laravel
- SQLite (com opção de trocar para MySQL e PostgreSQL)
- Github + Github Actions
- Docker (para os bancos de dados e mailpit)
- Mailpit
- pint
- phpdoc
- `vp check --fix`
- `composer ci:check`
- PHPUnit

## Padrões

- MVC
- DDD simplificado
- Sem design patterns relevantes

## Decisões tomadas ao longo do projeto

- Cancelar um agendamento é irreversível. Se o admin cancelar sem querer, deve-se criar outro agendamento. Isso evita alguns conflitos.
- Usar enums para os status e roles: enums são poderosos em php.
- Utilizar BookingLock como um mutex.
- Serviços não são deletados, apenas desativados (soft delete). Isso evita uma tonelada de problemas.
