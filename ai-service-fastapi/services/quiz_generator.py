import json
import os
import random
import requests
from dotenv import load_dotenv

load_dotenv(override=True)

try:
    from openai import OpenAI
except ImportError:
    OpenAI = None

GROQ_CHAT_URL = "https://api.groq.com/openai/v1/chat/completions"
OLLAMA_CHAT_URL = os.getenv("OLLAMA_CHAT_URL", "http://127.0.0.1:11434/api/chat")
CHAT_MODEL = os.getenv("CHAT_MODEL", "llama3.2:3b")


def _get_role_instructions(job_title: str) -> str:
    title = (job_title or "").lower()
    if any(k in title for k in ["lab", "assistant", "technician", "equipment", "hardware", "multimedia"]):
        return (
            "SPECIFIC ROLE EMPHASIS (Laboratory / Technical Assistant):\n"
            "- Test adherence to safety standards, equipment calibration, chemical or hardware hazard prevention.\n"
            "- Test meticulous logging, protocol compliance, cleanliness, and reporting anomalies to senior supervisors.\n"
            "- Present realistic lab maintenance and hands-on diagnostic scenarios."
        )
    elif any(k in title for k in ["manager", "lead", "director", "head", "supervisor", "executive"]):
        return (
            "SPECIFIC ROLE EMPHASIS (Management & Team Leadership):\n"
            "- Test strategic delegation, resolving disputes between team members, and de-escalating workplace tension.\n"
            "- Test managing conflicting stakeholder expectations, balancing deadlines against burn-out, and constructive coaching.\n"
            "- Present realistic operational management and personnel leadership dilemmas."
        )
    elif any(k in title for k in ["developer", "engineer", "software", "programmer", "it ", "full stack", "backend", "frontend", "devops", "cloud", "data"]):
        return (
            "SPECIFIC ROLE EMPHASIS (Software Engineering & IT Development):\n"
            "- Test handling critical production bugs, resolving code review disagreements, and technical debt tradeoffs.\n"
            "- Test cross-functional communication with product managers regarding scope vs code quality, and incident post-mortems.\n"
            "- Present realistic software architecture, testing, and agile team decision dilemmas."
        )
    return "SPECIFIC ROLE EMPHASIS: High-fidelity situational judgment, workplace communication, and practical problem-solving tailored to this specific job title."


def _clean_question(raw_question, fallback_category):
    category = str(raw_question.get('category') or fallback_category).strip()
    question_text = str(raw_question.get('question_text') or '').strip()
    correct_answer = str(raw_question.get('correct_answer') or '').strip()

    options = raw_question.get('options') or []
    options = [str(option).strip() for option in options if str(option).strip()]
    options = list(dict.fromkeys(options))

    if not question_text or len(options) != 4 or correct_answer not in options:
        return None

    return {
        "category": category,
        "question_text": question_text,
        "options": options,
        "correct_answer": correct_answer,
    }


def generate_quiz_groq(category: str, count: int = 5, job_title: str = '', required_skills: str = '', timeout: int = 15) -> dict:
    """
    Generates professional multiple-choice questions using Groq Cloud API (LPU Inference).
    Speed: ~0.5 - 1.0s (Blazing fast, 100% Free).
    """
    GROQ_API_KEY = None
    api_key = os.getenv("GROQ_API_KEY", "").strip() or GROQ_API_KEY
    if not api_key:
        return {"error": "GROQ_API_KEY is not configured."}

    model = os.getenv("GROQ_MODEL", "llama-3.3-70b-versatile").strip()
    role_instructions = _get_role_instructions(job_title)
    variation_seed = random.randint(10000, 999999)

    prompt = f"""You are an expert recruiter and assessment creator for RecruitSense.
Generate exactly {count} distinct, high-quality multiple-choice questions for candidate screening.
Assessment Category: {category}
Job Title Context: {job_title or 'General Professional'}
Required Skills Context: {required_skills or 'Workplace soft skills & technical acumen'}
Randomization Token: {variation_seed}

{role_instructions}

Rules:
1. Each question must present a unique practical scenario, situational judgment dilemma, or role-specific decision.
2. Ensure questions vary significantly between different generation sessions for this role.
3. Each question must have EXACTLY 4 distinct options.
4. The "correct_answer" must exactly match one of the 4 options verbatim.
5. Return ONLY valid JSON with this exact schema:

{{
  "questions": [
    {{
      "category": "{category}",
      "question_text": "Question text here?",
      "options": [
        "Option A",
        "Option B",
        "Option C",
        "Option D"
      ],
      "correct_answer": "Option A"
    }}
  ]
}}
"""

    try:
        response = requests.post(
            GROQ_CHAT_URL,
            headers={
                "Authorization": f"Bearer {api_key}",
                "Content-Type": "application/json"
            },
            json={
                "model": model,
                "messages": [
                    {"role": "system", "content": "You are a professional HR assessment engine. You output only valid JSON."},
                    {"role": "user", "content": prompt}
                ],
                "response_format": {"type": "json_object"},
                "temperature": 0.7,
                "max_tokens": 1800
            },
            timeout=timeout
        )

        if response.status_code == 200:
            content = response.json()["choices"][0]["message"]["content"]
            payload = json.loads(content)
            questions_raw = payload.get("questions", [])

            seen = set()
            cleaned_questions = []

            for q in questions_raw:
                cleaned = _clean_question(q, category)
                if cleaned:
                    key = cleaned["question_text"].lower()
                    if key not in seen:
                        seen.add(key)
                        cleaned_questions.append(cleaned)

            if cleaned_questions:
                return {
                    "questions": cleaned_questions[:count],
                    "source": f"groq_cloud ({model})"
                }
        else:
            return {"error": f"Groq API returned status {response.status_code}: {response.text}"}

    except Exception as e:
        return {"error": f"Groq quiz generation failed: {str(e)}"}

    return {"error": "Groq returned no valid quiz questions."}


def generate_quiz_ollama(category: str, count: int = 5, job_title: str = '', required_skills: str = '', timeout: int = 60) -> dict:
    """
    Generates professional multiple-choice questions using local Ollama (Llama 3.2 3B).
    100% Free, Offline, and Zero API Cost.
    """
    role_instructions = _get_role_instructions(job_title)
    variation_seed = random.randint(10000, 999999)

    prompt = f"""You are an expert recruiter and assessment creator for RecruitSense.
Generate exactly {count} distinct multiple-choice questions for candidate screening in category: {category}.
Job Title: {job_title or 'General Role'}
Required Skills: {required_skills or 'General Skills'}
Seed: {variation_seed}

{role_instructions}

Rules:
1. Each question must have EXACTLY 4 options.
2. The correct_answer must exactly match one of the 4 options.
3. Return ONLY valid JSON with this exact structure:

{{
  "questions": [
    {{
      "category": "{category}",
      "question_text": "Question here?",
      "options": [
        "Option 1",
        "Option 2",
        "Option 3",
        "Option 4"
      ],
      "correct_answer": "Option 1"
    }}
  ]
}}
"""

    try:
        response = requests.post(
            OLLAMA_CHAT_URL,
            json={
                "model": CHAT_MODEL,
                "messages": [{"role": "user", "content": prompt}],
                "stream": False,
                "format": "json",
                "options": {"temperature": 0.7}
            },
            timeout=timeout
        )
        if response.status_code == 200:
            content = response.json().get("message", {}).get("content", "")
            payload = json.loads(content)
            questions_raw = payload.get("questions", [])

            seen = set()
            cleaned_questions = []

            for q in questions_raw:
                cleaned = _clean_question(q, category)
                if cleaned:
                    key = cleaned["question_text"].lower()
                    if key not in seen:
                        seen.add(key)
                        cleaned_questions.append(cleaned)

            if cleaned_questions:
                return {
                    "questions": cleaned_questions[:count],
                    "source": "ollama_local"
                }

    except Exception as e:
        return {"error": f"Ollama quiz generation failed: {str(e)}"}

    return {"error": "Ollama returned no valid quiz questions."}


def generate_quiz_openai(category: str, count: int = 5, job_title: str = '', required_skills: str = '') -> dict:
    """
    Generates questions using OpenAI API.
    """
    api_key = os.getenv('OPENAI_API_KEY')
    if not api_key or "sk-proj" not in api_key:
        return {"error": "OPENAI_API_KEY is not configured."}

    model = os.getenv('OPENAI_QUIZ_MODEL', 'gpt-4o-mini')

    prompt = (
        f"Create {count} professional multiple-choice quiz questions for candidate screening.\n"
        f"Category: {category}\n"
        f"Job title context: {job_title or 'General hiring'}\n"
        f"Required skills context: {required_skills or 'General workplace soft skills'}\n\n"
        "Rules:\n"
        "- Each question must test judgment, behavior, or workplace decision-making.\n"
        "- Each question must have exactly 4 answer options.\n"
        "- correct_answer must exactly match one option.\n"
        "- Return JSON object with 'questions' list."
    )

    try:
        res = requests.post(
            "https://api.openai.com/v1/chat/completions",
            headers={"Authorization": f"Bearer {api_key}", "Content-Type": "application/json"},
            json={
                "model": model,
                "messages": [{"role": "user", "content": prompt}],
                "response_format": {"type": "json_object"}
            },
            timeout=20
        )
        if res.status_code == 200:
            payload = json.loads(res.json()["choices"][0]["message"]["content"])
            questions_raw = payload.get('questions', [])
            cleaned_questions = []
            for raw_q in questions_raw:
                c = _clean_question(raw_q, category)
                if c:
                    cleaned_questions.append(c)
            if cleaned_questions:
                return {"questions": cleaned_questions[:count], "source": "openai"}
    except Exception as exc:
        return {"error": str(exc)}

    return {"error": "OpenAI returned no valid questions."}


def _get_smart_fallback_quiz(category: str, count: int = 5, job_title: str = '', **kwargs) -> dict:
    """
    Guaranteed zero-downtime instant fallback bank.
    Ensures the application never returns 500/503 errors under any circumstances.
    """
    bank = {
        "Communication": [
            {
                "category": "Communication",
                "question_text": "When communicating technical blockers to non-technical stakeholders, what is the best approach?",
                "options": [
                    "Translate technical terms into business impact and estimated resolution timelines",
                    "Forward raw error logs directly to management",
                    "Wait until the deadline has passed to explain the blockage",
                    "Avoid mentioning the issue until a complete fix is deployed"
                ],
                "correct_answer": "Translate technical terms into business impact and estimated resolution timelines"
            },
            {
                "category": "Communication",
                "question_text": "How should a professional handle constructive feedback on a pull request or project deliverable?",
                "options": [
                    "Acknowledge the feedback, ask clarifying questions, and implement agreed improvements",
                    "Immediately reject all suggestions to protect personal pride",
                    "Ignore the comments and merge changes anyway",
                    "Escalate the discussion into an argument"
                ],
                "correct_answer": "Acknowledge the feedback, ask clarifying questions, and implement agreed improvements"
            },
            {
                "category": "Communication",
                "question_text": "What is the most effective way to communicate urgent status updates in a remote or hybrid team?",
                "options": [
                    "Post a structured update in the designated team channel with clear action items",
                    "Send individual vague direct messages to multiple colleagues",
                    "Post subtle hints on social media",
                    "Assume everyone already knows without sending any update"
                ],
                "correct_answer": "Post a structured update in the designated team channel with clear action items"
            },
            {
                "category": "Communication",
                "question_text": "When resolving a disagreement during a sprint planning session, what is the best strategy?",
                "options": [
                    "Focus on data, user requirements, and project priorities to find consensus",
                    "Insist on your personal opinion until others yield",
                    "Leave the meeting abruptly without voting",
                    "Agree passively while refusing to work on the assigned tasks"
                ],
                "correct_answer": "Focus on data, user requirements, and project priorities to find consensus"
            },
            {
                "category": "Communication",
                "question_text": "What is the primary purpose of active listening in client requirements meetings?",
                "options": [
                    "To fully understand the client's underlying business needs before proposing solutions",
                    "To prepare your rebuttal while the client is still talking",
                    "To record notes without engaging or asking questions",
                    "To agree to all requests even if they are technically impossible"
                ],
                "correct_answer": "To fully understand the client's underlying business needs before proposing solutions"
            }
        ],
        "Leadership": [
            {
                "category": "Leadership",
                "question_text": "When leading a team through an unexpected deadline crunch, what is the most effective approach?",
                "options": [
                    "Prioritize core deliverables, remove obstacles, and maintain transparent team morale",
                    "Assign all overtime work exclusively to junior members",
                    "Blame external teams for the aggressive timeline",
                    "Cancel all quality assurance steps without notice"
                ],
                "correct_answer": "Prioritize core deliverables, remove obstacles, and maintain transparent team morale"
            },
            {
                "category": "Leadership",
                "question_text": "How should a team lead foster professional growth among team members?",
                "options": [
                    "Delegate challenging tasks, provide regular mentorship, and recognize accomplishments",
                    "Micromanage every commit and line of code",
                    "Prevent team members from learning new technologies",
                    "Only communicate with the highest-performing team member"
                ],
                "correct_answer": "Delegate challenging tasks, provide regular mentorship, and recognize accomplishments"
            },
            {
                "category": "Leadership",
                "question_text": "What is the best way to handle conflicting priorities between two major stakeholders?",
                "options": [
                    "Facilitate an alignment session reviewing ROI, project goals, and available capacity",
                    "Secretly choose one stakeholder and ignore the other",
                    "Halt all work indefinitely until they resolve it themselves",
                    "Promise identical delivery dates to both without adjusting scope"
                ],
                "correct_answer": "Facilitate an alignment session reviewing ROI, project goals, and available capacity"
            }
        ],
        "Problem Solving": [
            {
                "category": "Problem Solving",
                "question_text": "When encountering an intermittent bug in production, what is the first logical step?",
                "options": [
                    "Analyze logs, reproduce the issue in staging, and identify root cause",
                    "Randomly restart servers until the bug disappears",
                    "Blame user error without investigation",
                    "Delete recent database entries"
                ],
                "correct_answer": "Analyze logs, reproduce the issue in staging, and identify root cause"
            },
            {
                "category": "Problem Solving",
                "question_text": "How should an engineer approach optimizing a slow database query?",
                "options": [
                    "Examine the execution plan, evaluate index coverage, and reduce redundant data retrieval",
                    "Increase server hardware specifications without checking the query",
                    "Remove all WHERE clauses from the SQL statement",
                    "Cache the outdated data permanently"
                ],
                "correct_answer": "Examine the execution plan, evaluate index coverage, and reduce redundant data retrieval"
            },
            {
                "category": "Problem Solving",
                "question_text": "When designing a resilient system architecture, what principle ensures high availability?",
                "options": [
                    "Eliminating single points of failure with redundancy and failover mechanisms",
                    "Hosting the entire application on a single physical workstation",
                    "Disabling all error logging to speed up response times",
                    "Hardcoding all configurations in client code"
                ],
                "correct_answer": "Eliminating single points of failure with redundancy and failover mechanisms"
            }
        ]
    }

    role_title = (job_title or "").lower()

    # Specialized Role Banks for 100% role fidelity fallback
    if any(k in role_title for k in ["lab", "assistant", "technician", "equipment", "hardware", "multimedia"]):
        lab_bank = [
            {
                "category": "Lab Safety & Protocols",
                "question_text": "An automated testing apparatus begins producing an abnormal burning smell during operation. What is the correct protocol?",
                "options": [
                    "Immediately emergency-stop/power-down the unit, tag it out-of-service, and alert the laboratory supervisor",
                    "Leave it running until the test cycle finishes to save data",
                    "Pour water over the power supply unit",
                    "Ignore it if no visible flame is present"
                ],
                "correct_answer": "Immediately emergency-stop/power-down the unit, tag it out-of-service, and alert the laboratory supervisor"
            },
            {
                "category": "Laboratory Precision",
                "question_text": "You notice that optical calibration values were not recorded during the morning shift checklist. What should you do?",
                "options": [
                    "Perform a fresh calibration procedure and document the findings before proceeding with new tests",
                    "Guess yesterday's numbers and write them in the logbook",
                    "Proceed with tests without calibrating to avoid falling behind schedule",
                    "Blame the previous technician on the bulletin board"
                ],
                "correct_answer": "Perform a fresh calibration procedure and document the findings before proceeding with new tests"
            },
            {
                "category": "Equipment Maintenance",
                "question_text": "A student or researcher requests to borrow high-precision lab instruments without an authorized requisition form. What is your response?",
                "options": [
                    "Politely explain the inventory control policy and guide them on how to obtain formal approval first",
                    "Hand over the equipment informally to be helpful",
                    "Hide all equipment in a locked closet without explaining",
                    "Demand a cash deposit on the spot"
                ],
                "correct_answer": "Politely explain the inventory control policy and guide them on how to obtain formal approval first"
            },
            {
                "category": "Workplace Safety",
                "question_text": "A minor chemical or solvent spill occurs near an electrical outlet in the testing room. What is the immediate priority?",
                "options": [
                    "Isolate electrical sources, notify individuals in the vicinity, and apply the appropriate spill absorption protocol",
                    "Turn on fans to blow the solvent towards the doorway",
                    "Cover the spill with dry paper towels and walk away",
                    "Wait until end-of-shift cleanup crews arrive"
                ],
                "correct_answer": "Isolate electrical sources, notify individuals in the vicinity, and apply the appropriate spill absorption protocol"
            },
            {
                "category": "Shift Handover",
                "question_text": "How should an ongoing equipment diagnostic run be handed over to the incoming evening technician?",
                "options": [
                    "Provide a documented summary of active runs, known variances, and pending tasks during a verbal walk-through",
                    "Leave immediately at the hour without speaking to anyone",
                    "Write a vague note on a scrap paper and leave it under a keyboard",
                    "Turn off all active runs regardless of experimental consequences"
                ],
                "correct_answer": "Provide a documented summary of active runs, known variances, and pending tasks during a verbal walk-through"
            }
        ]
        random.shuffle(lab_bank)
        return {"questions": lab_bank[:count], "source": "role_curated_bank (lab_assistant)"}

    if any(k in role_title for k in ["manager", "lead", "director", "head", "supervisor", "executive"]):
        manager_bank = [
            {
                "category": "Leadership & Strategy",
                "question_text": "Two senior team members strongly disagree on an architectural approach, stalling sprint progress. How should a manager intervene?",
                "options": [
                    "Facilitate a structured discussion evaluating both proposals against core project deliverables, then make a timely decision",
                    "Tell them to argue it out in private until one gives up",
                    "Cancel the entire feature to eliminate the argument",
                    "Pick the proposal of the employee with higher seniority without technical evaluation"
                ],
                "correct_answer": "Facilitate a structured discussion evaluating both proposals against core project deliverables, then make a timely decision"
            },
            {
                "category": "Stakeholder Management",
                "question_text": "A major corporate client requests three critical scope changes two weeks before go-live. What is the most effective managerial action?",
                "options": [
                    "Assess feasibility and tradeoffs with the team, and present phased rollout options to the client",
                    "Promise all changes will be delivered on the original date without consulting engineering",
                    "Flatly reject the client's email without offering alternatives",
                    "Force the team to work 24-hour shifts without notice"
                ],
                "correct_answer": "Assess feasibility and tradeoffs with the team, and present phased rollout options to the client"
            },
            {
                "category": "People Operations",
                "question_text": "A previously reliable team member has missed deadlines for two consecutive weeks. How should a manager address this?",
                "options": [
                    "Schedule a confidential 1-on-1 check-in to identify underlying blockers and establish a collaborative support plan",
                    "Publicly reprimand the team member in the daily standup",
                    "Reassign all of their work to others without explaining why",
                    "Wait indefinitely for the issue to resolve itself"
                ],
                "correct_answer": "Schedule a confidential 1-on-1 check-in to identify underlying blockers and establish a collaborative support plan"
            },
            {
                "category": "Delegation",
                "question_text": "What is the key principle for delegating high-impact projects to emerging team members?",
                "options": [
                    "Provide clear success criteria, necessary authority, and scheduled check-in milestones without micromanaging",
                    "Inspect their work every 30 minutes to make sure they don't deviate from your personal style",
                    "Assign the task without context and expect perfection immediately",
                    "Retain all critical decision-making yourself so no mistakes can happen"
                ],
                "correct_answer": "Provide clear success criteria, necessary authority, and scheduled check-in milestones without micromanaging"
            }
        ]
        random.shuffle(manager_bank)
        return {"questions": manager_bank[:count], "source": "role_curated_bank (manager)"}

    if any(k in role_title for k in ["developer", "engineer", "software", "programmer", "it ", "full stack", "backend", "frontend", "devops", "cloud"]):
        dev_bank = [
            {
                "category": "Software Engineering",
                "question_text": "A critical bug is discovered in production during high-traffic hours. What is the standard engineering response?",
                "options": [
                    "Roll back to the last known stable deployment immediately, verify recovery, and conduct root-cause investigation in staging",
                    "Push untested hotfixes directly into the production master branch",
                    "Turn off the database server without warning users",
                    "Blame the QA team on public channels"
                ],
                "correct_answer": "Roll back to the last known stable deployment immediately, verify recovery, and conduct root-cause investigation in staging"
            },
            {
                "category": "Code Quality & Reviews",
                "question_text": "How should an engineer handle a code review where a colleague suggests substantial architectural refactoring?",
                "options": [
                    "Objectively evaluate the architectural benefits vs delivery timeline, discuss tradeoffs constructively, and reach consensus",
                    "Close the pull request in anger and refuse to speak to the reviewer",
                    "Merge the code immediately while ignoring all comments",
                    "Escalate to the CTO immediately to overrule the reviewer"
                ],
                "correct_answer": "Objectively evaluate the architectural benefits vs delivery timeline, discuss tradeoffs constructively, and reach consensus"
            },
            {
                "category": "Technical Debt",
                "question_text": "When a tight deadline tempts the team to bypass automated testing and data validation, what should the engineer advocate?",
                "options": [
                    "Maintain essential core testing and validation, document any deferred non-critical debt, and schedule remediation",
                    "Remove all tests permanently to speed up deployment",
                    "Disable authentication checks to make API testing faster",
                    "Ship code without compiling"
                ],
                "correct_answer": "Maintain essential core testing and validation, document any deferred non-critical debt, and schedule remediation"
            },
            {
                "category": "System Design",
                "question_text": "What is the primary rationale for decoupling microservices via asynchronous message queues?",
                "options": [
                    "To achieve fault isolation and buffer intermittent traffic surges without blocking client requests",
                    "To make the codebase twice as large and complex",
                    "To ensure that if one service fails, all other services immediately crash",
                    "To avoid using database transactions completely"
                ],
                "correct_answer": "To achieve fault isolation and buffer intermittent traffic surges without blocking client requests"
            }
        ]
        random.shuffle(dev_bank)
        return {"questions": dev_bank[:count], "source": "role_curated_bank (it_developer)"}

    selected_category = category if category in bank else "Communication"
    questions = list(bank[selected_category])
    random.shuffle(questions)
    return {
        "questions": questions[:count],
        "source": "smart_curated_bank"
    }


def generate_quiz_questions(category: str, count: int = 5, job_title: str = '', required_skills: str = '') -> dict:
    """
    Multi-Tier Ultra-Fast AI Quiz Pipeline:
    1. Tier 1: Groq Cloud LLaMA 3.3 70B (0.5 - 1.0s, 100% Free, High Quality).
    2. Tier 2: Local Ollama LLaMA 3.2 3B (Offline fallback).
    3. Tier 3: OpenAI API (Backup if configured).
    4. Tier 4: Smart Curated Assessment Bank (Guaranteed 0.001s zero-failure).
    """
    # 1. Try Groq Cloud first (Fastest & Free)
    if os.getenv("GROQ_API_KEY", "").strip():
        groq_res = generate_quiz_groq(
            category=category,
            count=count,
            job_title=job_title,
            required_skills=required_skills
        )
        if not groq_res.get("error") and groq_res.get("questions"):
            return groq_res

    # 2. Try Local Ollama as offline backup
    ollama_res = generate_quiz_ollama(
        category=category,
        count=count,
        job_title=job_title,
        required_skills=required_skills,
        timeout=15
    )
    if not ollama_res.get("error") and ollama_res.get("questions"):
        return ollama_res

    # 3. Try OpenAI if configured
    openai_res = generate_quiz_openai(
        category=category,
        count=count,
        job_title=job_title,
        required_skills=required_skills
    )
    if not openai_res.get("error") and openai_res.get("questions"):
        return openai_res

    # 4. Zero-failure Smart Bank fallback
    return _get_smart_fallback_quiz(category=category, count=count, job_title=job_title)
