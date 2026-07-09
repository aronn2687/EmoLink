# EmoLink — Systematic System Flow & Implementation Guide

## 0. Tech Stack (locked)
- **Frontend:** HTML + CSS + vanilla JavaScript
- **Web layer:** PHP 8+ (sessions, auth, business logic, rendering) via XAMPP/Laragon (Apache)
- **AI service:** Python 3.10+ with FastAPI + `google-generativeai` SDK
- **Database:** MySQL (shared by PHP and Python)
- **AI provider:** Google AI Studio (Gemini API)
- **PHP <-> Python:** synchronous HTTP (PHP cURL -> FastAPI JSON endpoint)

## 1. Folder Structure
```
emolink/
├── public/                 # PHP web root (Apache points here)
│   ├── index.php           # landing / redirect
│   ├── register.php
│   ├── login.php
│   ├── logout.php
│   ├── dashboard.php       # Family Pulse
│   ├── checkin.php         # Mood + Journal entry
│   ├── open_door.php
│   ├── topics.php          # AI conversation topics
│   ├── family.php          # create / join GroupTree
│   └── assets/ (css, js)
├── app/                    # PHP logic (not web-accessible)
│   ├── config.php          # DB creds, AI_SERVICE_URL
│   ├── db.php              # PDO connection
│   ├── auth.php            # require_login(), current_user()
│   └── helpers.php         # ai_client(), sanitize(), etc.
├── ai_service/             # Python FastAPI
│   ├── main.py             # FastAPI app + /generate-topics endpoint
│   ├── gemini_client.py    # Gemini call wrapper
│   ├── context_builder.py  # per-family prompt builder
│   ├── db.py               # MySQL read/write
│   ├── requirements.txt
│   └── .env                # GEMINI_API_KEY, DB creds
└── sql/
    └── schema.sql          # all CREATE TABLE statements
```

## 2. Database Schema (MySQL) — schema.sql
```sql
CREATE DATABASE IF NOT EXISTS emolink CHARACTER SET utf8mb4;
USE emolink;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE families (            -- the GroupTree
  id INT AUTO_INCREMENT PRIMARY KEY,
  family_name VARCHAR(120) NOT NULL,
  invite_code VARCHAR(12) NOT NULL UNIQUE,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE family_members (
  id INT AUTO_INCREMENT PRIMARY KEY,
  family_id INT NOT NULL,
  user_id INT NOT NULL,
  role ENUM('parent','teen') NOT NULL,
  visibility ENUM('shared','private') DEFAULT 'shared',
  joined_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_family_user (family_id, user_id),
  FOREIGN KEY (family_id) REFERENCES families(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id)   REFERENCES users(id)    ON DELETE CASCADE
);

CREATE TABLE moods (
  id INT AUTO_INCREMENT PRIMARY KEY,
  family_id INT NOT NULL,
  user_id INT NOT NULL,
  mood ENUM('happy','okay','sad','angry','anxious') NOT NULL,
  color VARCHAR(20),
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (family_id) REFERENCES families(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id)   REFERENCES users(id)    ON DELETE CASCADE
);

CREATE TABLE journal_entries (
  id INT AUTO_INCREMENT PRIMARY KEY,
  family_id INT NOT NULL,
  user_id INT NOT NULL,
  entry_text TEXT NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (family_id) REFERENCES families(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id)   REFERENCES users(id)    ON DELETE CASCADE
);

CREATE TABLE ai_context (          -- per-family memory summary
  family_id INT PRIMARY KEY,
  summary TEXT,                    -- rolling summary of recent trends
  shared_interests TEXT,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (family_id) REFERENCES families(id) ON DELETE CASCADE
);

CREATE TABLE ai_topics (
  id INT AUTO_INCREMENT PRIMARY KEY,
  family_id INT NOT NULL,
  topic_text TEXT NOT NULL,
  based_on VARCHAR(255),           -- short note: what mood/journal triggered it
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (family_id) REFERENCES families(id) ON DELETE CASCADE
);

CREATE TABLE open_door_signals (
  id INT AUTO_INCREMENT PRIMARY KEY,
  family_id INT NOT NULL,
  user_id INT NOT NULL,
  status ENUM('open','closed') DEFAULT 'open',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (family_id) REFERENCES families(id) ON DELETE CASCADE,
  FOREIGN KEY (user_id)   REFERENCES users(id)    ON DELETE CASCADE
);

CREATE TABLE tree_progress (
  family_id INT PRIMARY KEY,
  points INT DEFAULT 0,
  level INT DEFAULT 1,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (family_id) REFERENCES families(id) ON DELETE CASCADE
);
```

## 3. Contract between PHP and Python (the one interface that matters)
**PHP calls:**  `POST {AI_SERVICE_URL}/generate-topics`
**Request JSON:** `{ "family_id": 3 }`
**Python does:** loads that family's recent moods + journals + ai_context -> builds prompt -> Gemini -> parses topics -> inserts into `ai_topics` -> updates `ai_context.summary`.
**Response JSON:** `{ "status": "ok", "topics": ["...", "...", "..."] }`

PHP then reads `ai_topics` for that family and renders them. This single endpoint is the entire integration surface — keep it that simple.

## 4. Systematic Build Order (do NOT jump ahead)
- **Week 1 / Phase 1:** config.php, db.php, schema.sql, register/login/logout, family create+join, roles. Stop when two accounts can share one family.
- **Week 2 / Phase 2:** checkin.php (mood + journal), dashboard.php (Family Pulse with privacy filter), open_door.php.
- **Week 3 / Phase 3:** the whole ai_service/ folder + topics.php calling it. This is the graded core.
- **Week 4 / Phase 4:** tree_progress logic + points on each action, UI polish, testing.
