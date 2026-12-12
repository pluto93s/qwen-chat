# Local Qwen Chat (Laravel + WSL2 + Windows Ollama)

A lightweight, self-contained dark-mode chat frontend built with Laravel Blade and SQLite. It streams replies live from a local Ollama model running on Windows GPU hardware with no Node/npm build step and no external CDN assets.

## Features

- Live token streaming over `fetch()` (`ReadableStream`) in both Chrome and Firefox
- One-click **Stop** button (`AbortController`) that aborts the PHP cURL stream immediately
- Persistent SQLite conversation sidebar with reload and delete support (including upload cleanup)
- Image and text/code file attachments with inline thumbnails, live previews, and latest-turn image encoding
- Offline syntax highlighting for fenced code blocks (HTML/markup, JS, PHP, Python) with copy buttons, bold/italic formatting, and animated thinking dots
- Dynamic header model dropdown loaded from Ollama (`GET /api/tags`)
- System prompt presets (*Default*, *Concise coder*, *Lithuanian helper*, *Strict reviewer*)
- One-click GPU/RAM unload (`keep_alive: 0`)

## Requirements

- Windows 10/11 with [Ollama](https://ollama.com) installed
- WSL2 (Ubuntu) with PHP 8.2+, `php-curl`, `php-sqlite3`, and Composer

## 1. Prepare Ollama on Windows

Pull a model suited to your VRAM (for 6 GB GPUs, `qwen3.5:4b` fits comfortably and supports vision input):

    ollama pull qwen3.5:4b

Expose Ollama to WSL2 in Administrator PowerShell and restart Ollama:

    setx OLLAMA_HOST "0.0.0.0:11434"
    New-NetFirewallRule -DisplayName "WSL2 to Ollama" -Direction Inbound -LocalPort 11434 -Protocol TCP -RemoteAddress 172.16.0.0/12 -Profile Any -Action Allow

Optional: raise Ollama's default context length if working with large attachments:

    setx OLLAMA_CONTEXT_LENGTH "8192"

## 2. Clone & Set Up the App in WSL2

First-time install:

    git clone https://github.com
    cd qwen-chat/backend
    composer install
    cp .env.example .env
    php artisan key:generate
    touch database/database.sqlite
    php artisan migrate

To update an existing copy later:

    cd qwen-chat
    git pull
    cd backend
    composer install
    php artisan migrate

Find your Windows host IP inside WSL2:

    WIN_IP=$(ip route show | grep -i default | awk '{ print $3 }')
    curl --max-time 3 "http://${WIN_IP}:11434"

Update these values in `.env`:

    DB_CONNECTION=sqlite
    OLLAMA_URL=http://<WINDOWS_HOST_IP>:11434
    OLLAMA_MODEL=qwen3.5:4b

## 3. Run

    php artisan serve

Open `http://localhost:8000` in your browser. Click **Unload GPU/RAM** in the header when finished to release VRAM immediately.

## Troubleshooting

- **Connection refused or timed out after reboot:** WSL2 can change its host IP on restart. Re-run `ip route show | grep -i default | awk '{ print $3 }'`, update `OLLAMA_URL` in `.env`, and run `php artisan config:clear`.
- **Windows Firewall still blocking port 11434:** If Windows generated a conflicting block rule when Ollama first launched on a Public network profile, remove that rule in Administrator PowerShell before re-adding the allow rule.

## License

MIT