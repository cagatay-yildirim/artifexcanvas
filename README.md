<p align="center">
  <a href="https://artifexcanvas.com/">
    <picture>
      <source media="(prefers-color-scheme: dark)" srcset="https://img.shields.io/badge/ArtifexCanvas-🌈_AI_Generator-8ab4f8?style=for-the-badge&logo=openai&logoColor=white&labelColor=1a1a1a">
      <img src="https://img.shields.io/badge/ArtifexCanvas-🌈_AI_Generator-8ab4f8?style=for-the-badge&logo=openai&logoColor=white&labelColor=1a1a1a" alt="ArtifexCanvas" width="500">
    </picture>
  </a>
</p>

<p align="center">
  <img src="https://img.shields.io/badge/PHP-8.0%2B-777BB4?style=flat-square&logo=php&logoColor=white" alt="PHP">
  <img src="https://img.shields.io/badge/MySQL-8.0%2B-4479A1?style=flat-square&logo=mysql&logoColor=white" alt="MySQL">
  <img src="https://img.shields.io/badge/OpenRouter-API-ff6b6b?style=flat-square&logo=openai&logoColor=white" alt="OpenRouter">
  <img src="https://img.shields.io/badge/ComfyUI-Local-00d4aa?style=flat-square&logo=python&logoColor=white" alt="ComfyUI">
  <img src="https://img.shields.io/badge/license-MIT-green?style=flat-square" alt="License">
</p>

<br>

<p align="center">
  <img src="https://img.shields.io/badge/🖼️_Image-8ab4f8?style=for-the-badge" alt="Image">
  <img src="https://img.shields.io/badge/🎬_Video-fbbf24?style=for-the-badge" alt="Video">
  <img src="https://img.shields.io/badge/🎵_Audio-a78bfa?style=for-the-badge" alt="Audio">
</p>

<br>

<h2 align="center">AI Image · Video · Audio Generator</h2>

<p align="center">
  <strong>One interface. Two engines. Unlimited creativity.</strong><br>
  <a href="https://artifexcanvas.com/">🌐 Live Demo → artifexcanvas.com</a>
</p>

<br>

---

<h3 align="center">
  <a href="#-quick-start">🚀 Quick Start</a> ·
  <a href="#-features">🎯 Features</a> ·
  <a href="#-setup">🔧 Setup</a> ·
  <a href="#-architecture">🏗️ Architecture</a> ·
  <a href="#-project-structure">📂 Structure</a>
</h3>

---

<p align="center">
A full-featured, Google-like web application for generating <strong>images</strong>, <strong>videos</strong>, and <strong>audio</strong> using AI. Supports both <strong>OpenRouter API</strong> (cloud) for on-demand generation and <strong>ComfyUI</strong> (local) for self-hosted inference — all models appear in a single unified dropdown with clear provider badges.
</p>

---

## ✨ Overview

**ArtifexCanvas** bridges the gap between cloud AI services and local inference engines. You get:

- A clean, **Google-like search interface** — type a prompt and generate
- **Three generation modes**: Image, Video, Audio
- **Dual provider architecture**: Route requests to OpenRouter (cloud) or ComfyUI (local) seamlessly
- **Unified model selector** — all models in one dropdown with ☁️ (OpenRouter) / ⚡ (ComfyUI) badges
- **AI prompt enhancement** with configurable backend (OpenRouter or Ollama)
- **Style reference catalogue** — hundreds of painters, directors, and musicians with bilingual (EN/TR) descriptions
- **Reference image upload** for compatible models (image-to-image)
- **User system** with registration, login, generation history, subscription/credits
- **API key support** for programmatic access
- **Admin panel** for monitoring logs, stats, and generated media
- **Bilingual UI** — English and Turkish, switchable in real-time
- **Background art slideshow** — cycles through painter reference images from the catalogue

---

## 🚀 Quick Start

```bash
# 1. Clone the repository
git clone <repo-url> image
cd image

# 2. Create a MySQL database
mysql -u root -p -e "CREATE DATABASE IF NOT EXISTS artifexc_db"

# 3. Import the schema (or let the app auto-create tables)
mysql -u root -p artifexc_db < database.sql

# 4. Edit configuration
#    Open php/config.php and set:
#    - OPENROUTER_API_KEY (get one at https://openrouter.ai/keys)
#    - DB_HOST, DB_NAME, DB_USER, DB_PASS

# 5. Start the PHP development server
php -S localhost:8000

# 6. Open http://localhost:8000 in your browser
```

> **Optional**: Install [ComfyUI](https://github.com/comfyanonymous/ComfyUI) locally for self-hosted model inference. Point `COMFYUI_BASE_URL` in config to your instance.

---

## 🔧 Detailed Setup

### Prerequisites

| Requirement | Version | Notes |
|---|---|---|
| **PHP** | 8.0+ | Extensions: `curl`, `pdo_mysql`, `json`, `mbstring` |
| **MySQL** | 8.0+ | or MariaDB |
| **Composer** | — | Optional (no PHP dependencies required) |
| **ComfyUI** | — | Optional — only for local inference |

### Database Setup

The app uses a MySQL database called `artifexc_db`. Tables are auto-created on first request via `initDatabase()`, or you can import the schema manually:

```bash
mysql -u root -p artifexc_db < database.sql
```

**Tables:**
| Table | Purpose |
|---|---|
| `users` | User accounts, plans, credits, remember tokens |
| `subscriptions` | Subscription records (free/monthly) |
| `generation_logs` | All generation requests with metadata, status, file paths |
| `style_references` | Painter, director, musician catalogues (bilingual) |
| `api_keys` | Programmatic API keys per user |

### Configuration

All settings are in `php/config.php`:

```php
// --- OpenRouter (cloud API) ---
define('OPENROUTER_API_KEY', 'sk-or-v1-...');
define('OPENROUTER_BASE_URL', 'https://openrouter.ai/api/v1');

// --- Prompt Enhancement Backend ---
define('PROMPT_ENHANCE_PROVIDER', 'ollama');  // 'openrouter' or 'ollama'
define('PROMPT_ENHANCE_MODEL', 'gemma4:e4b');

// --- ComfyUI (local inference) ---
define('COMFYUI_BASE_URL', 'http://127.0.0.1:8188');
define('COMFYUI_MODEL_PREFIX', 'comfyui/');

// --- Database ---
define('DB_HOST', 'localhost');
define('DB_NAME', 'artifexc_db');
define('DB_USER', 'artifexc_user');
define('DB_PASS', 'your_password');

// --- Admin ---
define('ADMIN_USERNAME', 'admin');
```

### Session Configuration

PHP sessions are stored in a project-specific `php/sessions/` directory (auto-created) with:
- **30-day** cookie lifetime
- Strict mode enabled (only accepts initialized session IDs)
- Session ID regeneration every 5 minutes (prevents fixation)
- Sessions for logged-in users persist across F5 / page reloads

### Running the Application

**Development:**
```bash
php -S localhost:8000
```

**Production** (Apache / Nginx):
- Point your web root to the `image/` directory
- Ensure PHP has write permissions for `php/sessions/` and `uploads/`

---

## 🎯 Features

### 🖼️ Image Generation
- Generate images via **OpenRouter** (Gemini, Flux, DALL·E, Stable Diffusion 3, etc.) or local **ComfyUI** (SDXL, FLUX, SD1.5, custom checkpoints)
- Adjustable: aspect ratio, resolution (up to 2048×2048), quality, output format, background transparency, compression
- Support for **reference images** (image-to-image for compatible models)
- Multi-image batch generation (up to 10 images in sequence)
- ComfyUI-specific: per-model workflow configs (weight dtype, CLIP/VAE overrides, scheduler, CFG, steps)

### 🎬 Video Generation
- **Async job processing** — submit a video job, poll for status, download when ready
- Models: Google Veo 3.1, Kling v3.0 Pro/Std/O1, MiniMax Hailuo 2.3, ByteDance Seedance 2.0, Alibaba Wan 2.6/2.7, OpenAI Sora 2 Pro, and local ComfyUI (AnimateDiff)
- Supports video duration, resolution, aspect ratio, and style reference context
- Built-in polling endpoint (`video-status.php`) with auto-download on completion
- **Note**: Video generation may take 1-10+ minutes depending on the model

### 🎵 Audio Generation
- Generate music and sounds via OpenRouter's streaming API
- Models: Google Lyria 3 (clip & pro), OpenAI GPT Audio Mini / GPT Audio / GPT-4o Audio Preview
- Supports: genre, mood, instruments, tempo, vocal style, duration
- Audio generated as WAV via SSE streamed base64 chunks
- 30-second clips (Lyria Clip) or full-length songs (Lyria Pro)

### 🤖 AI Prompt Enhancement
- Automatically enriches short prompts into detailed, vivid descriptions
- Configurable backend: **OpenRouter** (cloud) or **Ollama** (local, default)
- Animated enhancement indicator in the UI

### 🎨 Style Reference Catalogue
- Browse curated catalogues of **100+ painters**, **directors**, and **musicians**
- Each entry includes: era, category, detailed description, example images/movies/songs
- **Bilingual** — English and Turkish descriptions for every entry
- Select any reference to apply as generation context (style injection)
- Multiple style references can be selected simultaneously (chips UI)
- Background art slideshow on the homepage using painter reference images

### 👤 User System
- **Registration / Login** with secure password hashing (bcrypt)
- **Remember-me tokens** for persistent sessions
- **Free tier**: 2 image generations, then subscribe or use credits
- **Monthly subscription** with credit-based usage
- Generation **history** with pagination, archive/unarchive, delete
- **API settings** modal to manage personal API keys

### 🔑 API Keys
- Users can generate **64-char hex API keys** for programmatic access
- Key management: create, revoke, list with masked display
- Authenticate via `X-API-Key` header on generation endpoints
- Each key tracks `last_used` timestamp

### 📊 Admin Panel
- Secure login at `/admin/` (configurable credentials)
- **Dashboard**: total generations, completed/failed/pending counts, total cost
- **Log viewer**: filterable, searchable, paginated logs table
- **Modal viewer**: click any log entry to see full prompt, parameters, and generated media
- Filters: date range, type (image/video/audio), status, model, user, prompt text search

### 🌐 Bilingual UI
- Full **English** and **Turkish** translations
- Switchable in real-time via the header dropdown (🇬🇧 / 🇹🇷)
- Extends to: labels, placeholders, catalogue descriptions, modals, error messages

### 📁 Local Storage
- Generated files saved to disk in organized directories:
  - `uploads/images/` — generated images
  - `uploads/videos/` — generated videos
  - `uploads/audio/` — generated audio files
- Log database tracks file paths, URLs, and all generation metadata

---

## 📂 Project Structure

```
image/
├── index.html                     # Main application (Google-like UI)
├── database.sql                   # Full database schema + seed data
├── .htaccess                      # Apache configuration
├── README.md                      # This file
│
├── css/
│   └── style.css                  # Complete application styles (dark theme)
│
├── js/
│   └── app.js                     # Full application logic (3500+ lines)
│
├── php/
│   ├── config.php                 # Central config: DB, session, constants
│   ├── sessions/                  # PHP session files (auto-created)
│   │
│   ├── api/
│   │   ├── comfyui-client.php     # ComfyUI HTTP client & workflow builders
│   │   ├── generate-image.php     # Image generation (OpenRouter + ComfyUI)
│   │   ├── generate-video.php     # Video generation (async OpenRouter + ComfyUI)
│   │   ├── generate-audio.php     # Audio generation (OpenRouter SSE streaming)
│   │   ├── get-models.php         # Unified model listing (merged providers)
│   │   ├── enhance-prompt.php     # AI prompt enhancement (OpenRouter/Ollama)
│   │   ├── style-refs.php         # Style reference CRUD (painters/directors/musicians)
│   │   ├── subscription.php       # Subscription & credit management
│   │   ├── user-auth.php          # User auth, history, archive, API keys
│   │   ├── video-status.php       # Async video job polling & download
│   │   └── api-keys.php           # API key CRUD
│   │
│   └── admin/
│       ├── auth.php               # Admin login session management
│       └── get-logs.php           # Log retrieval & stats endpoint
│
├── admin/
│   └── index.php                  # Admin panel interface
│
├── prompts/                       # System prompt templates (Markdown)
│   ├── image-system-prompt.md
│   ├── video-system-prompt.md
│   └── audio-system-prompt.md
│
└── uploads/                       # Generated media storage
    ├── images/
    ├── videos/
    └── audio/
```

---

## 🏗️ Architecture

### Dual Provider Flow

```
User Prompt
     │
     ▼
  [generate-*.php]
     │
     ├── Is model prefixed "comfyui/"?
     │      ↓ YES → ComfyUI API → save locally → respond
     │
     └── No → OpenRouter API
                 │
                 ├── Image → synchronous → save → respond
                 ├── Video → async submit → return {job_id}
                 │               └── client polls video-status.php
                 └── Audio → SSE stream → decode base64 → save → respond
```

### Authentication Flow
- **Web**: PHP sessions with `session_regenerate_id()` on login, remember tokens for persistence
- **API**: `X-API-Key` header → `api_keys` table lookup → `user_id` resolution
- **Generation always requires authentication** (session or API key)

### Video Async Job Lifecycle
1. User submits video → `generate-video.php` submits to OpenRouter
2. API returns `{job_id}` → stored in `generation_logs.job_id`
3. `generate-video.php` responds immediately with `{async: true, job_id, id}`
4. Frontend polls `video-status.php?action=status&id=X` every 10 seconds
5. On completion: auto-downloads video, saves locally, updates log
6. User can also manually "Check Status" from history

---

## 🧪 Development & Troubleshooting

### Common Issues

| Symptom | Likely Cause | Fix |
|---|---|---|
| Session lost on F5 | `session.save_path` not writable | Check `php/sessions/` exists and is writable |
| OpenRouter 403 | API key expired / out of credits | Add credits at [OpenRouter](https://openrouter.ai/workspaces/default/keys/) |
| ComfyUI model not showing | ComfyUI not running | Start ComfyUI at `http://127.0.0.1:8188` |
| Audio generation fails | API rate limit / SSE parsing | Check OpenRouter key credits, try a different model |
| Video stuck on "pending" | Job still processing or failed | Use admin panel to check job status, try Vero 3.1 Fast for faster results |
| "Free limit reached" | Free tier exceeded (2 images) | Subscribe or add credits |
| Prompt enhancement not working | Ollama not running / wrong model | Ensure Ollama is running on `localhost:11434` or switch to `openrouter` provider |

### Debugging
- PHP errors are logged (not displayed) — check your PHP error log
- Enable `display_errors` in `config.php` for development:
  ```php
  ini_set('display_errors', 1);
  ```
- Each API endpoint returns detailed error messages in JSON
- OpenRouter responses include `error.message` for troubleshooting
- Check `generation_logs.error_message` column for failed generations

---

## 🛡️ Security Notes

- **API keys**: Stored as bcrypt hashes in `users.password_hash`; personal API keys are 64-char hex via `random_bytes(32)`
- **Session fixation**: Prevented with `session.use_strict_mode`, `session_regenerate_id()` on login, and periodic regeneration
- **Admin**: Basic auth with configurable credentials; session-based
- **SQL injection**: All queries use prepared statements with PDO
- **CORS**: Open by default (`Access-Control-Allow-Origin: *`)
- **Uploads**: Generated media is served from `uploads/` — no user-uploaded files are executed
- **HTTPS**: Recommended for production; auto-detected for `BASE_URL` construction

---

## 🧰 Tech Stack

| Layer | Technology |
|---|---|
| **Frontend** | HTML5, CSS3, Vanilla JavaScript |
| **Backend** | PHP 8.0+ (no framework) |
| **Database** | MySQL 8.0+ / MariaDB |
| **Cloud API** | OpenRouter API (image, video, audio) |
| **Local Engine** | ComfyUI (optional, local inference) |
| **Prompt Enhancement** | Ollama (default) or OpenRouter |

---

## 📄 License

This project is open source. Feel free to use, modify, and distribute.

---

*Built with ❤️ for AI creators everywhere.*
define('DB_PASS', '');
```

### 4. Run Locally with PHP Built-in Server

The easiest way to run the app locally without Apache/Nginx:

```bash
# Navigate to the project root (the image/ directory)
cd e:\source\cagatay.yildir.im\image

# Start PHP's built-in development server
php -S localhost:8000
```

Then open **http://localhost:8000** in your browser.

**Notes:**
- The built-in server handles all routes automatically
- Session files are stored in `php/sessions/` (auto-created)
- Upload directories (`uploads/images/`, `uploads/videos/`, `uploads/audio/`) are auto-created
- No `.htaccess` or Apache mod_rewrite needed

### 5. Permissions

Ensure the `uploads/` directories are writable:

```bash
chmod 755 uploads/images uploads/videos uploads/audio
```

On Windows, PHP's built-in server runs with your user account — no extra permissions needed.

### 6. OpenRouter API Key

1. Sign up at [OpenRouter.ai](https://openrouter.ai)
2. Generate an API key from [https://openrouter.ai/keys](https://openrouter.ai/keys)
3. Add it to `php/config.php` as `OPENROUTER_API_KEY`

### 7. ComfyUI Setup (Optional)

If you want to use local models alongside OpenRouter:

1. Install [ComfyUI](https://github.com/comfyanonymous/ComfyUI)
2. Start ComfyUI (default: `http://127.0.0.1:8188`)
3. The app auto-detects ComfyUI and shows available checkpoint models
4. Models appear with a ⚡ ComfyUI badge in the dropdown

## Usage

### Main Interface
1. Open `http://localhost:8000` in your browser
2. Toggle between **Image**, **Video**, and **Audio** modes
3. Enter a descriptive prompt
4. Select a model — models are labeled **☁️ OpenRouter** or **⚡ ComfyUI**
5. Adjust advanced options (aspect ratio, size, duration, genre, etc.)
6. Click **Generate** or **I'm Feeling Lucky**
7. View results with provider badge, download, or regenerate

### User Accounts
- Click **Sign In** to log in or register
- Free users get 2 image generations
- Subscribed users get $5 credits for all generation types
- View your generation history with search and filter

### Admin Panel
1. Go to `http://localhost:8000/admin/`
2. Login with default credentials: `admin` / `EPz-DP&tqavO`
3. View statistics, search logs, filter by type/status
4. Click "View" on any entry to see full details

## API Endpoints

### `GET php/api/get-models.php?type=image|video|audio`
Returns available models from both OpenRouter and ComfyUI (if running).

### `POST php/api/generate-image.php`
Generate an image.
```json
{
  "prompt": "A sunset over mountains",
  "model": "google/gemini-2.5-flash-image",
  "aspect_ratio": "16:9",
  "image_size": "1024x1024",
  "quality": "standard",
  "output_format": "png",
  "style_ref": "Vincent van Gogh"
}
```

### `POST php/api/generate-video.php`
Generate a video.
```json
{
  "prompt": "A dog running on a beach",
  "model": "google/veo-3.1-fast",
  "duration": 5,
  "resolution": "720p",
  "aspect_ratio": "16:9"
}
```

### `POST php/api/generate-audio.php`
Generate audio.
```json
{
  "prompt": "A serene ambient piece with soft piano",
  "model": "google/lyria-3-clip-preview",
  "duration": 30,
  "genre": "ambient",
  "audio_format": "wav"
}
```

### `GET php/api/video-status.php?action=status&id={logId}`
Poll async video job status (works for both OpenRouter and ComfyUI).

## Provider Comparison

| Feature | OpenRouter (☁️) | ComfyUI (⚡) |
|---------|----------------|--------------|
| Setup | API key only | Local install required |
| Models | 30+ cloud models | Your local checkpoints |
| Cost | Pay-per-use | Free (your GPU) |
| Speed | Depends on provider | Local GPU speed |
| Image | GPT-5, Gemini, FLUX.2, Seedream, Riverflow | SDXL, FLUX, SD1.5, SD3 |
| Video | Veo 3.1, Kling, Hailuo, Seedance, Sora 2 | AnimateDiff (custom nodes) |
| Audio | Lyria 3, GPT Audio | Custom audio nodes |
| Async | Video jobs are async | Image sync, video async |

## Security Notes

- Change the default admin password in `php/config.php`
- Use HTTPS in production
- Restrict uploads directory permissions
- Keep your OpenRouter API key secure
- Add rate limiting for production use
