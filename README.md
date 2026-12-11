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
npm install && npm build
composer run dev
```

## Observações

- O Laravel cria alguns arquivos de IA automaticamente, como `AGENTS.md`. Eles foram removidos. No `.gitignore` ainda constam alguns desses arquivos.
