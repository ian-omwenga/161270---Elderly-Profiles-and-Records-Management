# ElderCare: A Home-Based Elderly Care Profile & VADER Sentiment Monitoring Platform

ElderCare is a web-based health records and clinical observation monitoring platform built for home-based elderly care. The system connects **Family Members**, **Professional Caregivers**, and **System Administrators** in a role-based workflow while integrating **NLTK VADER (Valence Aware Dictionary and Sentiment Reasoner)** sentiment analysis to evaluate unstructured caregiver visit notes, detect negative health or behavioral signals, and trigger timely family alerts.

- **Live Deployed Application (Microsoft Azure):** http://eldercaresystem.southafricanorth.cloudapp.azure.com

---

## Key Features & Role-Based Architecture

### 1. Family Member Portal
- **Elder Care Profile Management:** Create and update comprehensive elder profiles including demographics, mobility status, primary physician contacts, emergency contacts, structured medication schedules, and documented allergies.
- **Health & Vitals Monitoring:** Track longitudinal mood scores, appetite scores, pain levels, and calculated medication adherence rates across recorded care visits.
- **Automated Risk Alerts:** Receive immediate dashboard notifications whenever a caregiver flags an urgent clinical concern or when the VADER sentiment analyzer classifies a visit note as negative (`compound_score <= -0.05`).

### 2. Professional Caregiver Portal
- **Assigned Elder Roster:** View assigned elders along with their active medication regimens, allergy warnings, and clinical care preferences.
- **Structured Care Visit Logging:** Record visit dates, clock-in/clock-out times, completed care procedures, biometric/wellness ratings (mood, appetite, pain), medication compliance, and free-text clinical/cognitive observations.
- **Caregiver Sentiment Insights:** Review all issued care visit notes alongside their computed VADER polarity breakdown (`compound`, `positive`, `neutral`, `negative` scores and polarity classification).

### 3. System Administrator Console
- **Registered & Active Session Directory:** Monitor all registered users across roles (`Family`, `Caregiver`, `Admin`), inspect live session status, view user profile details, and permanently remove accounts when required.
- **Elder Profile Oversight:** Inspect registered elder care records, reassign caregivers, update administrative contact information, or remove obsolete profiles.
- **Privacy-Preserving Sentiment Analytics:** View platform-wide sentiment distribution counts (`Total Notes Flagged`, `Positive`, `Neutral`, `Negative`) and caregiver attribution while redacting raw clinical note text to protect patient privacy.

---

## System Architecture & Repository Structure

The repository consists of two primary components plus the model evaluation suite:

```text
eldercare/
├── app/
│   ├── Http/Controllers/       # Role-based controllers (Family, Caregiver, Admin, Visits, Sentiment)
│   ├── Models/                 # Eloquent models (User, ElderProfile, CareVisit, Medication, Allergy, Alert, SentimentResult)
│   └── Services/
│       └── SentimentAnalysisService.php  # HTTP client for Flask VADER API + local PHP VADER valence scorer
├── config/                     # Application, database, session, and sentiment service configuration
├── database/
│   ├── migrations/             # PostgreSQL relational schema migrations
│   └── seeders/                # ElderCareSeeder with sample users, elders, visits, and sentiment records
├── public/                     # Static assets, stylesheets (css/), and scripts (js/)
├── resources/views/            # Blade templates for Family, Caregiver, Admin, Auth, and Sentiment portals
├── routes/web.php              # Application routing and authentication middleware definitions
├── sentiment-service/          # Python Flask VADER sentiment microservice & evaluation dataset
│   ├── app.py                  # Flask REST endpoint (/health, /analyze) running NLTK VADER
│   ├── caregiver_notes_dataset.csv       # Labeled caregiver visit notes evaluation dataset (120 records)
│   ├── evaluate_vader_capstone.py        # Reproducible evaluation script (ROC-AUC, sensitivity, lexicon impact)
│   └── ElderCare_VADER_Capstone_Analysis.ipynb  # Jupyter Notebook documenting model evaluation results
└── tests/                      # PHPUnit feature and unit test suites
```

---

## VADER Sentiment Analysis & Model Evaluation

Unstructured clinical notes submitted during caregiver visits are evaluated using the **VADER** lexicon and rule-based sentiment analysis engine:

1. **Scoring Pipeline:**
   - When a caregiver submits a visit note, Laravel dispatches the note text to the Flask microservice (`POST /analyze` on port `5001`), which computes `positive_score`, `neutral_score`, `negative_score`, and the normalized `compound_score` ranging from `-1.0` (most extreme negative) to `+1.0` (most extreme positive).
   - If the external Python microservice is offline, `SentimentAnalysisService` seamlessly falls back to a built-in PHP VADER valence lexicon scorer (`scoreWithLocalVaderLexicon`) with negation and degree-modifier handling so polarity scoring remains uninterrupted.
2. **Classification Thresholds:**
   - **Negative (Flagged for Alerting):** `compound_score <= -0.05` or presence of high-priority clinical alert keywords (e.g., falls, medication refusal, severe pain, disorientation).
   - **Neutral:** `-0.05 < compound_score < 0.05`
   - **Positive:** `compound_score >= 0.05`
3. **Capstone Evaluation Summary ([ElderCare_VADER_Capstone_Analysis.ipynb](ElderCare_VADER_Capstone_Analysis.ipynb)):**
   - Evaluated across **120 labeled caregiver notes** (`40 negative`, `40 neutral`, `40 positive`).
   - **Overall 3-Class Accuracy:** `80.00%` (`Macro F1 = 0.7854`).
   - **At-Risk / Negative Detection ROC-AUC:** `0.9562` (`95.62%`).
   - **Negative Class Sensitivity (Recall) at `-0.05` Threshold:** `100.00%` (`0` missed negative clinical alerts).

---

## Prerequisites

To run the project locally, ensure the following are installed:
- **PHP** >= 8.2 (PHP 8.3 recommended) and **Composer**
- **PostgreSQL** >= 14 (or SQLite for quick local testing)
- **Python** >= 3.10 and **pip**
- **Node.js** >= 18 and **npm**

---

## Local Installation & Setup

### 1. Clone the Repository & Install PHP Dependencies
```bash
git clone <your-repository-url>
cd eldercare
composer install
npm install && npm run build
```

### 2. Configure Environment Variables
Copy the example environment file and generate the application encryption key:
```bash
cp .env.example .env
php artisan key:generate
```

Update the database and sentiment microservice settings in `.env`:
```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=eldercare
DB_USERNAME=postgres
DB_PASSWORD=your_database_password

SENTIMENT_API_URL=http://127.0.0.1:5001
SENTIMENT_API_TIMEOUT=5
```

### 3. Run Database Migrations & Seed Demo Data
```bash
php artisan migrate --seed
php artisan storage:link
```

### 4. Start the Python VADER Sentiment Microservice
Open a new terminal in the `sentiment-service` directory:
```bash
cd sentiment-service
python -m venv .venv

# Windows PowerShell
.\.venv\Scripts\Activate.ps1

# Linux / macOS
source .venv/bin/activate

pip install -r requirements.txt
python app.py
```
The Flask VADER service will start at `http://127.0.0.1:5001` (`GET /health`, `POST /analyze`).

### 5. Start the Laravel Application Server
In the project root directory, run:
```bash
php artisan serve
```
Open `http://127.0.0.1:8000` in your browser.

---

## Seeded Demo Accounts

Running `php artisan migrate --seed` populates the database with the following accounts (all using password `password123`):

| Role | Name | Email | Default Password |
| :--- | :--- | :--- | :--- |
| **System Administrator** | Sarah Jenkins (Admin) | `admin@eldercare.co.ke` | `password123` |
| **Professional Caregiver** | Dr. Aris Ouma | `aris.caregiver@eldercare.co.ke` | `password123` |
| **Professional Caregiver** | Michael Ross (Physio) | `michael.caregiver@eldercare.co.ke` | `password123` |
| **Family Member** | Ian Omwenga | `ian.family@eldercare.co.ke` | `password123` |
| **Family Member** | Mary Vance | `mary.family@eldercare.co.ke` | `password123` |

---

## Running Automated Tests

To execute the PHPUnit feature and unit test suites:
```bash
php artisan test
```
