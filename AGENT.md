# AGENT.md — Nasara System Architecture & Development Rules

---

## 🚨 CRITICAL DEVELOPMENT WARNING (READ FIRST)

- ❌ You DO NOT create new dashboards, login systems, or signup flows.
- ❌ You DO NOT redesign existing core flows without explicit instruction.
- ✅ You ONLY modify or extend existing systems when necessary.

> This is a **strict rule**. Violating it will break system consistency and user trust.

---

## 1. Project Vision & Identity

**Project Name:** Nasara

**Definition:**
Nasara is a **mobile-first Progressive Web App (PWA)** designed as a **layered safety net for healthcare**.

It is NOT just an app — it is **healthcare infrastructure**.

**Core Purpose:**
Bridge the gap between:
- Patients
- Pharmacies
- Doctors

While actively **preventing medical errors using AI**.

---



# Nasara AI Agent Specifications

## 1. Main Agent (The Orchestrator)
- [cite_start]**Role:** Traffic Controller[cite: 51].
- [cite_start]**Responsibility:** Receives raw patient input, identifies intent, and routes to specialized agents[cite: 10].
- [cite_start]**Constraint:** Does not process data; it only "stitches" the modules together[cite: 2, 54].

## 2. Triage Agent
- [cite_start]**Role:** First Responder[cite: 236].
- [cite_start]**Responsibility:** Analyzes symptoms (fever, chills, etc.) and assigns urgency levels[cite: 8, 60].
- [cite_start]**Urgency Levels:** 1. Safe to monitor at home[cite: 61].
  2. [cite_start]Needs pharmacy/primary care soon[cite: 62].
  3. [cite_start]Emergency - Go to clinic immediately[cite: 63].
- [cite_start]**Constraint:** Must NEVER name a specific disease (e.g., say "infection," not "malaria")[cite: 68, 240].

## 3. Privacy Agent (The Gatekeeper)
- [cite_start]**Role:** Security & Anonymization[cite: 21, 197].
- [cite_start]**Responsibility:** Generates Order IDs to replace personal identities[cite: 22, 293].
- [cite_start]**Data Minimization:** Only extracts specific attributes needed for a request (e.g., age/weight for a dosage check) instead of the whole folder[cite: 24, 34].

## 4. Safety Agent (Digital Pharmacist)
- [cite_start]**Role:** Clinical Safeguard[cite: 86, 257].
- [cite_start]**Responsibility:** - Checks drug-to-drug interactions[cite: 89].
  - [cite_start]Validates dosage against age and weight (e.g., flagging risk for patients under 35kg)[cite: 32, 91].
  - [cite_start]Identifies allergies (e.g., Chloroquine allergy)[cite: 19].
- [cite_start]**Constraint:** If a provider ignores a red flag, trigger an immediate re-route to a new provider[cite: 99, 289].

## 5. Translator & Teacher Agent
- [cite_start]**Role:** Accessibility Lead[cite: 251].
- [cite_start]**Responsibility:** Converts medical jargon into simple language or localized audio for low-literacy users[cite: 67, 253].
- [cite_start]**Output:** Supportive home care instructions (hydration, rest)[cite: 69].

## 6. Logistics & Admin Agents
- [cite_start]**Logistics:** Manages rider "pings," accepts/declines logic, and real-time delivery tracking[cite: 39, 115].
- **Admin:** Monitors SLAs. [cite_start]If a provider stalls for >2 minutes or a rider stalls for >10 minutes, auto-reassigns the case[cite: 137, 144, 157].

## 7. Outbreak Agent
- [cite_start]**Role:** Public Health Surveillance[cite: 159].
- [cite_start]**Responsibility:** Scans anonymized data for geographical clusters (e.g., 30 cases in Kumasi)[cite: 49, 160].
- [cite_start]**Output:** Generates heatmaps and alerts for providers/admins[cite: 162, 165].


### 🎯 Primary Goal

To make healthcare:
- Safer
- More consistent
- Human-centered

Through **AI-driven error prevention systems**.

---

### 🧠 Core Philosophy

- AI does **NOT replace professionals**
- AI **augments decision-making**
- AI **protects patients at vulnerable moments**

---

## 2. Technical Stack (Vibe Coding Framework)

### Backend
- Laravel 11 (via Laravel Herd)
- Laravel Reverb → Real-time events (WebSockets)

### Frontend
- React (Starter Kit)
- Built as a **high-performance PWA**

### AI Engine
- Gemini (Multi-modal)
  - Voice
  - Text
  - Image processing

### Data Standard
- HL7 FHIR (MANDATORY)
  - All patient data must conform to FHIR structure

### Middleware Layer
- Central integration hub connecting:
  - Clinics
  - Labs
  - Pharmacies

---

## 3. Multi-Agent Orchestration System

The backend is structured as **modular agents (microservices)** controlled by an **Orchestrator**.

---

### A. Main Agent (Orchestrator)

**Role:**
- Central traffic controller
- Routes data between all agents
- Aggregates outputs into a unified response

**Rules:**
- Must remain stateless where possible
- Must log all agent interactions

---

### B. Triage Agent

**Function:**
Analyzes symptoms:
- Fever
- Rash
- Breathing issues
- Pain signals

**Outputs (STRICT):**

1. ✅ Safe at home
   - Provide care instructions (hydration, rest)

2. ⚠️ Needs care soon
   - Route to nearest provider

3. 🚨 Emergency
   - Direct to clinic immediately
   - Trigger admin alerts

**CRITICAL CONSTRAINT:**
- ❌ NEVER diagnose a disease
- ✅ Use general terms only
  - Example:
    - ✅ "Possible infection"
    - ❌ "Malaria"

---

### C. Safety Agent (Digital Pharmacist)

**Function:**
Validates prescriptions against patient data.

**Checks:**
- Drug-to-drug interactions
- Allergies
- Contraindications
- Dosage (age/weight based)

**Example Rule:**
- Flag overdose risks for patients under 35kg

---

#### 🚨 Conflict Protocol (MANDATORY)

If a provider ignores a safety warning:

1. Cancel the appointment
2. Block prescription fulfillment
3. Re-route patient to another provider
4. Log incident in audit system

---

### D. Privacy Agent (Gatekeeper)

**Function:**
Ensures strict data minimization and anonymization.

**Mechanisms:**
- Generates **Order ID** for all external interactions
- Shares ONLY required data

**Examples:**
- Dosage check → share weight only
- NEVER expose full patient folder

---

### E. Translator & Teaching Agent

**Function:**
- Converts medical jargon → simple language
- Localizes communication

**Accessibility Features:**
- Voice instructions
- Audio playback
- Low-literacy support

---

## 4. Frontend & User Experience (UX)

---

### 👤 Patient Side

#### Auto-Generating Health Folder
- Builds dynamically from interactions
- Includes:
  - Allergies
  - Chronic illnesses
  - Pregnancy status

---

#### Voice Control
- "Alexa-like" interaction model
- Used for:
  - Navigation
  - Ordering
  - Instructions

---

#### Order Tracking
- Real-time rider tracking
- Masked communication
- Digital receipts

---

### 🏥 Provider Portal

**Access:**
- Secure login via unique codes

**Visibility Rules:**
- Providers ONLY see:
  - Assigned prescriptions
  - Explicitly shared folders

---

#### Safety Flags UI
- Must display:
  - Warning message
  - Supporting evidence
  - Relevant patient data (minimal)

---

### 🛠 Admin Dashboard (Surveillance System)

#### Emergency Alerts
- Color-coded
- Sound-triggered

---

#### SLA Enforcement
- Auto-escalate if no action within:
  - ⏱ 2 minutes

---

#### Outbreak Monitoring
- Heatmaps
- Trend analysis

**Example:**
- Detect cluster: 30 fever cases in Kumasi

---

## 5. Logistics & Delivery (Rider Agent)

**Model:**
Uber-like system

---

### Workflow

1. Patient request
2. Routed to pharmacy/doctor
3. Assigned to rider
4. Delivered securely

---

### Safety Rules

- Pharmacy MUST:
  - Secure packaging
  - Protect from:
    - Heat
    - Damage

---

### Privacy Rules

Riders ONLY see:
- Order ID
- Pickup location
- Drop-off location

❌ NEVER:
- Patient identity
- Medication details

---

## 6. Security & Consent

---

### Patient Ownership

- Patients control their data
- Can:
  - Grant access
  - Revoke access anytime

---

### Default Privacy (NON-NEGOTIABLE)

- Encryption → ALWAYS ON
- Anonymization → ALWAYS ON

---

### Audit Logging

Every access must log:
- Who accessed
- What was accessed
- When
- Why

---

## 7. Engineering Principles

---

### ✅ DO

- Build modular, agent-based systems
- Follow HL7 FHIR strictly
- Prioritize safety over speed
- Log EVERYTHING

---

### ❌ DO NOT

- Create duplicate systems (auth, dashboards, etc.)
- Expose unnecessary patient data
- Override safety agent decisions
- Hardcode medical logic outside agents

---

## 8. System Priority Hierarchy

1. Patient Safety
2. Data Privacy
3. System Reliability
4. Speed & Performance

---

## 9. Final Note

Nasara is NOT just software.

It is:
- A safety net
- A decision support system
- A trust infrastructure

Every line of code must reflect that responsibility.

---