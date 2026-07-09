# EmoLink 🌉

**EmoLink** is an AI-powered platform designed to bridge the emotional gap between parents and teenagers. It replaces traditional, intrusive parental control apps with a safe, privacy-focused, and gamified environment where families can share their emotional state and generate AI-guided conversation topics to spark meaningful connections at the dinner table.

---

## 🛠️ System Architecture

EmoLink is built using a modern, decoupled architecture:
*   **Frontend & Core Web App:** A robust **PHP 8+** web application handling user authentication, session management, routing, and primary MySQL database interactions. It features a premium, mobile-first responsive UI built with vanilla CSS.
*   **AI Microservice Backend:** A high-performance **Python (FastAPI)** microservice that securely queries the database and interfaces with the **Google Gemini 2.5 Flash LLM** to generate empathetic, personalized conversation topics.
*   **Database:** A shared **MySQL** database (`emolink`) that seamlessly synchronizes data between the PHP frontend and Python backend.

---

## ✨ Core Features & How They Work

### 1. The Family Unit ("GroupTrees")
Users create or join a family using a secure 5-character alphanumeric Invite Code. 
*   **Single-Family Focus:** To maintain a dedicated safe space, an account is strictly restricted to a single family. Once a user joins a family, the options to create or join others are disabled.

### 2. The 5-Second Check-in
Instead of long, tedious surveys, users perform a daily 5-second check-in. They select a "Mood Orb" (Happy, Okay, Sad, Angry, Anxious) and can optionally write a brief journal entry.
*   **Safety Escalation:** If a user logs a "Sad" or "Anxious" mood, the UI instantly (via JavaScript) reveals a discreet "Crisis Resource" link, providing them with immediate access to a trusted adult or an international mental health helpline.

### 3. Granular Privacy & Anonymization
Privacy is the core pillar of EmoLink. Users have total control over what their family sees.
*   **Shared Mode:** Moods and journal entries are visible to the entire family in the "Family Pulse" dashboard.
*   **Private Mode:** 
    *   **In the UI:** The user's mood and journal entries are instantly hidden (`NULL`) from the dashboard feed. Other family members only see "(Hidden)". The user's account card and "Open Door" status remain visible so they aren't entirely isolated.
    *   **In the AI Backend (Anonymization):** The AI backend *must* read all journals to understand the holistic emotional state of the family. However, if a user's data is marked as `private`, the Python backend mathematically strips their real name and overwrites it with *"An Anonymous Family Member"* before sending the prompt to Gemini. This guarantees the AI can generate empathetic topics without ever leaking *who* wrote a private journal entry.

### 4. The "Open Door" Signal
Sometimes teenagers want to talk but don't know how to start. 
*   Users can click the **"I'm available to talk"** button on their dashboard. 
*   This triggers a background AJAX request that instantly turns a colored dot next to their name in the Family Pulse from Grey to Sage Green. It acts as a silent, non-confrontational signal to parents that the teen is open to a conversation.

### 5. Gamification (The Growth Tree)
To encourage daily usage, the platform is gamified.
*   Every check-in awards the family **10 points**.
*   Generating AI Topics awards **5 points**.
*   The dashboard features a **Growth Tree** progress bar. Every 50 points, the family levels up, and their visual tree icon physically grows (🌱 ➔ 🌿 ➔ 🪴 ➔ 🌳 ➔ 🌲).

### 6. AI-Generated Conversation Topics
When a family wants to talk (e.g., at dinner), they click "Get AI Topics".
*   The PHP frontend sends a synchronous request to the Python FastAPI backend.
*   The backend retrieves the last 10 moods and 7 journals for that specific family, respecting privacy anonymization rules.
*   It feeds this data into a meticulously crafted prompt instructing Google Gemini to generate exactly 3 warm, gentle, and specific conversation starters based on those emotional trends, along with a rolling paragraph summary of the family's recent emotional state.
*   The UI uses an asynchronous `fetch()` loader to display a "Thinking..." spinner while the AI processes, falling back to a standard form POST if JavaScript fails, ensuring the demo always works.

---

## 🚀 Getting Started

If you are setting up this project for development or a demo, please refer to the detailed instructions in **`Setup.md`**.

*Built for the AI Youth Competition 2026*
