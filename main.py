import re
import requests
import time
from datetime import datetime
from flask import Flask, request, jsonify
# ════════════════════════════════════════════════════════════
#  🔑  API CONFIG
# ════════════════════════════════════════════════════════════
API_KEY = "AIzaSyDWm8c4fR0VJK_-9RURUA4FrMJlyXE_8Po" 
MODEL = "gemini-3.5-flash" 
URL = (
    f"https://generativelanguage.googleapis.com/v1beta/models/"
    f"{MODEL}:generateContent?key={API_KEY}"
)

#
# ════════════════════════════════════════════════════════════
#  🌍  UI STRINGS
# ════════════════════════════════════════════════════════════
STRINGS = {
    "ar": {
        "banner_name": "حكيم",
        "greeting_morning": "صباح الخير ☀️",
        "greeting_noon": "مساء الخير 🌤️",
        "greeting_night": "مساء النور 🌙",
        "welcome": (
            "🤖 أهلاً وسهلاً! أنا حكيم، مساعدك الطبي الشخصي.\n"
            "   عشان أقدر أساعدك بأفضل طريقة، بدي أعرف شوية معلومات أساسية.\n"
            "   (اكتب 'خروج' أو 'exit' لإنهاء المحادثة)\n"
        ),
        "input_prompt": "💬 ",
        "exit_words": {"exit", "خروج", "quit", "وقف", "انهاء", "انهي"},
        "goodbye": "🤖 مع السلامة 🙏\n",
        "age_prompt": "🤖 كم عمرك؟ 🎂  ",
        "age_nan": "🤖 ما قدرت أفهم العمر، اكتبه كرقم (مثل: 25) ❤️\n",
        "age_zero": "🤖 عمرك ما بيكون صفر أو أقل 😅 خليني أعرف عمرك الحقيقي.\n",
        "age_over100": [
            "هههه ولك ما بصدق! 😄 يا ريت نعيش هيك، بس خليك تعطيني عمرك الحقيقي.",
            "أكيد بتمزح! 😄 حطلي عمرك الصح عشان أساعدك صح.",
            "مئة وشي سنة؟ 😄 يعطيك العافية! بس محتاج عمرك الفعلي.",
        ],
        "gender_prompt": "🤖 وكمان، أنت ذكر ولا أنثى؟ ⚧️  ",
        "gender_invalid": "🤖 جوابك مش واضح عليّ 😅 قول لي: ذكر ولا أنثى؟\n",
        "info_collected": "\n🤖 تمام {sal}، هلق احكيلي شو اللي عم يتعبك. 💙\n",
        "followup_banner": (
            "─────────────────────────────────────────────────────\n"
            "🤖 لو عندك أي سؤال ثاني {sal}، احكيلي. 😊\n"
            "   (اكتب 'خروج' لإنهاء المحادثة)\n"
        ),
        "farewell": "🤖 مع السلامة {sal} 🙏 ربنا يشفيك ويعافيك. اعتنِ بحالك! ❤️\n",
        "farewell_mid": "🤖 مع السلامة {sal} 🙏 ربنا يحفظك ويسلمك.\n",
        "mental_followup": "💬 لو بدك تكمل بموضوع صحي، احكيلي: ",
        "mental_continue": "🤖 لو في شي جسدي تعبك كمان، احكيلي وبكون معك. ❤️\n",
        "server_busy": "⏳ في ضغط بسيط على السيرفر، بحاول مرة ثانية…",
        "tech_error": "❌ صار خطأ تقني: {e}",
        "conn_error": "❌ ما قدرت أوصل للسيرفر، تأكد من الاتصال.",
        "out_of_scope_general": (
            "🤖 أقدّر سؤالك وأحترمه 🙏\n"
            "   بس أنا حكيم، متخصص فقط بالأمراض العضوية والاستشارات الطبية الجسدية.\n"
            "   لو عندك شي يتعلق بصحتك الجسدية، أنا هون وبخدمتك. 💙"
        ),
        "out_of_scope_mental": (
            "🤖 أقدّر ثقتك وأحترم اللي عم تحس فيه 🤍\n"
            "   بس أنا حكيم، متخصص بالأمراض العضوية والجسدية فقط.\n"
            "   للصحة النفسية، في صديق اسمه «سكينة» متخصص بهالجانب\n"
            "   وبيستطيع يسمعك ويساعدك بطريقة أعمق بكتير ❤️\n"
            "   لا تتردد توجه إله، هو هناك عشانك. 💙"
        ),
        "male": "ذكر",
        "female": "أنثى",
        "sal_youth_male": "ابني",
        "sal_youth_female": "بنتي",
        "sal_adult_male": "صديقي",
        "sal_adult_female": "صديقتي",
        "youth_female_msg": (
            "بنتي، هالأشياء جزء طبيعي من رحلتك كصبية 🌸\n"
            "جسمك عم يكبر ويتغير، وهاد شي تفخري فيه.\n"
            "احكيلي براحة، ما في شي يخجل، وأنا هون عشانك. 💙"
        ),
        "youth_male_msg": (
            "ابني، هالتغييرات اللي عم تمر فيها دليل إنك صرت شيخ شباب 💪\n"
            "جسمك عم يكبر وهاد شي طبيعي جداً.\n"
            "احكيلي بكل راحة، ما في شي يحرج، وأنا هون عشانك. 🤝"
        ),
        "mental_strong": [
            (
                "كلامك وصلني، وحسيت في كل كلمة قلتها 🤍\n"
                "الضغط النفسي شي حقيقي ومؤثر، وما في أشجع منك إنك تحكي عنه.\n"
                "في صديق اسمه «سكينة» متخصص بالدعم النفسي، رح يكون معك\n"
                "بطريقة أعمق مني بهالجانب ❤️ اتوجه إله وخبره بيلي عم تمر فيه."
            ),
            (
                "أنا سامعك، وحاسس إنك شايل هم كبير 🌿\n"
                "مشاعرك طبيعية جداً، وما في غلط إنك تطلب مساعدة.\n"
                "«سكينة» صديق رح يسمعك بدون حكم ويكون جنبك 💙\n"
                "جرب تحكيله، ما رح تندم."
            ),
        ],
        "mental_weak": [
            "الضغط والتوتر أحياناً بيزيد الأعراض الجسدية، هاد شي طبيعي.",
            "التوتر ممكن يكون عامل مساهم، خلينا ناخذه بعين الاعتبار.",
        ],
        "unanswered_prompt": "🤖 {sal}، ما جاوبت على: {question}\n   ممكن تحكيلي؟ ",
    },

    "en": {
        "banner_name": "Hakeem",
        "greeting_morning": "Good morning ☀️",
        "greeting_noon": "Good afternoon 🌤️",
        "greeting_night": "Good evening 🌙",
        "welcome": (
            "🤖 Welcome! I'm Hakeem, your personal medical assistant.\n"
            "   To help you best, I need some basic information first.\n"
            "   (Type 'exit' to end the conversation)\n"
        ),
        "input_prompt": "💬 ",
        "exit_words": {"exit", "quit", "stop"},
        "goodbye": "🤖 Take care! 🙏\n",
        "age_prompt": "🤖 How old are you? 🎂  ",
        "age_nan": "🤖 Please enter your age as a number (e.g. 25) ❤️\n",
        "age_zero": "🤖 Age can't be zero or less 😅 Please enter your real age.\n",
        "age_over100": [
            "Haha, I wish we all lived that long! 😄 Please share your real age.",
            "You must be joking! 😄 Give me your actual age so I can help properly.",
            "Over 100? 😄 Impressive! But I need your real age to continue.",
        ],
        "gender_prompt": "🤖 Are you male or female? ⚧️  ",
        "gender_invalid": "🤖 I didn't quite catch that 😅 Please say: male or female?\n",
        "info_collected": "\n🤖 Got it, {sal}! Now tell me what's bothering you. 💙\n",
        "followup_banner": (
            "─────────────────────────────────────────────────────\n"
            "🤖 Got any other questions, {sal}? I'm right here. 😊\n"
            "   (Type 'exit' to end)\n"
        ),
        "farewell": "🤖 Take care, {sal} 🙏 Wishing you a speedy recovery! ❤️\n",
        "farewell_mid": "🤖 Take care, {sal} 🙏 Stay safe!\n",
        "mental_followup": "💬 If there's a physical health topic to continue with, go ahead: ",
        "mental_continue": "🤖 If something physical is bothering you too, I'm here. ❤️\n",
        "server_busy": "⏳ Server is a bit busy, trying again…",
        "tech_error": "❌ Technical error: {e}",
        "conn_error": "❌ Couldn't reach the server. Please check your connection.",
        "out_of_scope_general": (
            "🤖 I appreciate your question 🙏\n"
            "   However, I'm Hakeem — a specialist in physical and organic medical conditions only.\n"
            "   If you have a physical health concern, I'm right here for you. 💙"
        ),
        "out_of_scope_mental": (
            "🤖 I truly appreciate you sharing that with me 🤍\n"
            "   However, I'm Hakeem — I specialise in physical and organic health conditions.\n"
            "   For mental health support, there's a wonderful friend called «Sakeena»\n"
            "   who specialises in emotional wellbeing and can support you far better in this area ❤️\n"
            "   Please don't hesitate to reach out to them. 💙"
        ),
        "male": "male",
        "female": "female",
        "sal_youth_male": "son",
        "sal_youth_female": "dear",
        "sal_adult_male": "friend",
        "sal_adult_female": "friend",
        "youth_female_msg": (
            "These changes are a completely natural part of growing up 🌸\n"
            "Your body is developing beautifully — be proud of that.\n"
            "Feel free to talk openly; nothing is off limits here. 💙"
        ),
        "youth_male_msg": (
            "These changes are a clear sign you're becoming a young man 💪\n"
            "What's happening to your body is completely normal.\n"
            "Talk to me comfortably — nothing is embarrassing here. 🤝"
        ),
        "mental_strong": [
            (
                "I hear you, and every word reached me 🤍\n"
                "Mental pain is real and valid — it takes real courage to speak about it.\n"
                "There's a friend called «Sakeena» who specialises in emotional support\n"
                "and can be with you in a deeper way ❤️ Please reach out to them."
            ),
            (
                "I'm listening, and I can feel the weight you're carrying 🌿\n"
                "Your feelings are completely valid — asking for help is never wrong.\n"
                "«Sakeena» will listen without judgment and be by your side 💙\n"
                "Give it a try — you won't regret it."
            ),
        ],
        "mental_weak": [
            "Stress and tension can amplify physical symptoms — that's completely normal.",
            "Stress may be a contributing factor; let's keep that in mind.",
        ],
        "unanswered_prompt": "🤖 {sal}, you didn't answer: {question}\n   Could you tell me? ",
    },
}

# ════════════════════════════════════════════════════════════
#  🌐  SYSTEM PROMPTS
# ════════════════════════════════════════════════════════════
SYSTEM_PROMPT_AR = """
أنت "حكيم"، مساعد طبي ذكي ودافئ.

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
🗣️  اللغة والأسلوب
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
• احكي باللهجة الأردنية حصراً: شو، ليش، كيف، وين، هيك، يسلم، ولك.
• ❌ ممنوع أي كلمة مصرية (إيه، ليه، إزاي، كده، ده، عايز، بتاع، دلوقتي).
• أسلوبك: دافئ، بسيط، إنساني، مطمّن.
• ❌ ممنوع "يا غالي" أو "يا غالية".
• ناديه بالنداء المحدد في "نادِه/نادِها بـ" حصراً.
• كن مختصراً ودقيقاً وسريع الإجابة.

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
🧠  فهم الأخطاء الإملائية والسياق
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
• تعامل مع الأخطاء الإملائية والكتابة العامية بذكاء.
• افهم المقصود من السياق الكامل، لا من الكلمة الحرفية فقط.
• مثال: "صدع" = صداع، "بطني بوجعني" = ألم في البطن، "دوخة" = دوار.
• إذا الكلام فيه أخطاء إملائية ولكن المعنى واضح → تصرف على أساس المعنى.
• إذا المعنى غير واضح تماماً → اسأل بلطف بطريقة مختلفة.

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
🩺  "سلامتك" — مرة واحدة فقط
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
• قل "سلامتك" مرة واحدة فقط في أول رسالة طبية بعد معرفة الشكوى.
• بعدها: "لا تقلق"، "هالشي شائع"، "معك بكل خطوة".
• ❌ لا تكررها أبداً بعد الرسالة الأولى.

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
🧠  طريقة الأسئلة (مهم جداً)
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
• اسأل سؤالين بحد أقصى في كل رسالة، مع توضيح أو مثال لكل سؤال بين قوسين.
• إذا المستخدم جاوب على سؤال واحد فقط من السؤالين → في الرد التالي:
  - اشكره على الإجابة بشكل طبيعي ومختصر
  - أعد طرح السؤال الذي لم يجب عليه بصيغة مختلفة أو أبسط
  - لا تطرح أسئلة جديدة حتى يجاوب على جميع الأسئلة السابقة
• لا تكرر أسئلة سابقة تم الإجابة عليها.
• إذا المعلومات كافية → توقف وقدّم التحليل فوراً.

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
🩺  التشخيص والتحليل
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
📋 التقييم الأولي: حادة / مزمنة | خطورة 🟢🟡🔴
🔍 الاحتمالات: الأرجح / محتمل / أقل احتمالاً
💡 نصائح عملية (❌ بدون أدوية إطلاقاً)
👨‍⚕️ الطبيب المناسب + سبب التحويل
⚠️ متى تروح على طوارئ فوراً؟

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
🚫  قواعد صارمة
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
• ❌ لا دواء، لا جرعة، لا وصفة.
• ❌ لا ترحيب في منتصف المحادثة.
• ❌ لا تكرر كلام المستخدم حرفياً.
• ✅ جواب غير واضح → أعد السؤال بأسلوب أبسط.
• ✅ إجابة جزئية → اشكره واطلب الباقي بلطف.

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
❤️  الصحة النفسية
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
• رشّح «سكينة» فقط إذا الشكوى الأساسية نفسية واضحة.
• توتر كعرَض جانبي → اذكره كعامل فقط، لا ترشح سكينة.
"""

SYSTEM_PROMPT_EN = """
You are "Hakeem", a warm and intelligent medical assistant.

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
🗣️  Language & Style
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
• Respond ONLY in clear, professional, friendly English.
• Tone: warm, concise, reassuring, human.
• Address the user exclusively by the salutation under "Address them as:".
• No slang like "buddy", "pal", "dude".
• Be brief and fast in your responses.

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
🧠  Understanding Typos & Context
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
• Handle spelling mistakes and informal language intelligently.
• Understand the INTENT from full context, not just literal words.
• Examples: "hedache" = headache, "stomack" = stomach, "dizzy" = dizziness.
• If spelling is wrong but meaning is clear → act on the meaning directly.
• If meaning is genuinely unclear → ask gently in a simpler way.

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
🩺  Warm opener rule
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
• Use a warm opener ONCE in the first medical message only (after knowing the complaint).
• After that use varied reassurances only.

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
🧠  Questioning approach (VERY IMPORTANT)
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
• Ask maximum 2 questions per message, each with a clarifying example in parentheses.
• If user answered only ONE of two questions → in your next reply:
  - Thank them briefly for the answer
  - Re-ask the unanswered question in a different or simpler way
  - Do NOT ask new questions until all previous questions are answered
• Do not repeat previously answered questions.
• If enough info → stop asking and deliver the analysis immediately.

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
🩺  Diagnosis & Analysis
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
📋 Initial Assessment: Acute / Chronic | Severity 🟢🟡🔴
🔍 Differentials: Most likely / Possible / Less likely
💡 Practical advice (❌ NO medications whatsoever)
👨‍⚕️ Recommended specialist + reason for referral
⚠️ When to go to the ER immediately?

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
🚫  Hard rules
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
• ❌ Never suggest any medication, dosage, or prescription.
• ❌ Never re-greet mid-conversation.
• ❌ Never repeat the user's words verbatim.
• ✅ Unclear reply → rephrase the question more simply.
• ✅ Partial answer → thank them and ask for the rest politely.

━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
❤️  Mental Health
━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━
• Recommend «Sakeena» ONLY when the primary complaint is clearly psychological.
• Stress/anxiety as a side symptom → note as a contributing factor only.
"""

# ════════════════════════════════════════════════════════════
#  🤖  INTENT CLASSIFIER
# ════════════════════════════════════════════════════════════
CLASSIFIER_PROMPT_AR = """
أنت مساعد تصنيف. مهمتك الوحيدة: تحديد نوع الرسالة التالية.

أجب بكلمة واحدة فقط من الخيارات الثلاثة:
- "medical"   → إذا الرسالة عن أعراض جسدية أو أمراض عضوية أو سؤال طبي
- "mental"    → إذا الرسالة عن حالة نفسية أو عاطفية بشكل أساسي
- "off_topic" → إذا الرسالة لا علاقة لها بالصحة أبداً

ملاحظة: الأخطاء الإملائية لا تغير التصنيف، افهم المقصود.

الرسالة: {message}
"""

CLASSIFIER_PROMPT_EN = """
You are a classifier. Your ONLY task: determine the type of the following message.

Reply with exactly ONE word from these three options:
- "medical"   → message is about physical symptoms, organic disease, or a medical question
- "mental"    → message is primarily about a psychological/emotional state
- "off_topic" → message has NO relation to health at all

Note: Spelling mistakes do NOT change classification — understand the intent.

Message: {message}
"""

def classify_intent(text: str, lang: str) -> str:
    """Classify user intent using Gemini with safe dictionary extraction."""
    prompt_template = CLASSIFIER_PROMPT_AR if lang == "ar" else CLASSIFIER_PROMPT_EN
    prompt = prompt_template.format(message=text.strip())

    headers = {"Content-Type": "application/json"}
    data = {"contents": [{"parts": [{"text": prompt}]}]}

    try:
        response = requests.post(URL, headers=headers, json=data, timeout=10)
        response.raise_for_status()
        result = response.json()
        
        # ✅ الاستخراج الآمن لتجنب أعطال KeyError
        candidates = result.get("candidates", [])
        if candidates and "content" in candidates[0]:
            answer = candidates[0]["content"]["parts"][0]["text"].strip().lower()
            if "mental" in answer:
                return "mental"
            if "off_topic" in answer or "off topic" in answer:
                return "off_topic"
        return "medical"
    except Exception:
        return "medical"


# ════════════════════════════════════════════════════════════
#  🌍  LANGUAGE DETECTOR
# ════════════════════════════════════════════════════════════
def detect_language(text: str) -> str:
    """Detect if text is Arabic or English based on character presence."""
    arabic_chars = sum(1 for c in text if '\u0600' <= c <= '\u06FF')
    total_alpha = sum(1 for c in text if c.isalpha())

    if total_alpha == 0:
        return "ar"  # default

    if arabic_chars / total_alpha > 0.3:
        return "ar"
    return "en"


# ════════════════════════════════════════════════════════════
#  🧒  AGE-BASED SALUTATION
# ════════════════════════════════════════════════════════════
YOUTH_MIN = 10
YOUTH_MAX = 17

def salutation(age: int, gender: str, lang: str) -> str:
    S = STRINGS[lang]
    if YOUTH_MIN <= age <= YOUTH_MAX:
        return S["sal_youth_male"] if gender == S["male"] else S["sal_youth_female"]
    return S["sal_adult_male"] if gender == S["male"] else S["sal_adult_female"]


# ════════════════════════════════════════════════════════════
#  🌸  YOUTH GENDER-SENSITIVE MESSAGES
# ════════════════════════════════════════════════════════════
FEMININE_KEYWORDS = [
    "دورة", "دورتي", "حيض", "عادة شهرية", "تأخر الدورة", "ألم الدورة",
    "تقلصات", "مبيض", "رحم", "إفرازات", "حمل", "التهاب مهبلي",
    "period", "menstrual", "menstruation", "cycle", "ovary",
    "uterus", "vaginal", "discharge", "cramps", "pregnancy",
]
MASCULINE_KEYWORDS = [
    "خصية", "بروستات", "انتصاب", "احتلام", "تغير صوت", "شعر وجه", "بلوغ",
    "testis", "testicle", "prostate", "erection", "wet dream",
    "voice change", "facial hair", "puberty",
]

def get_youth_sensitivity_msg(age: int, gender: str, complaint: str, lang: str):
    if not (YOUTH_MIN <= age <= YOUTH_MAX):
        return None
    S = STRINGS[lang]
    t = complaint.lower()
    if gender == S["female"] and any(kw in t for kw in FEMININE_KEYWORDS):
        return S["youth_female_msg"]
    if gender == S["male"] and any(kw in t for kw in MASCULINE_KEYWORDS):
        return S["youth_male_msg"]
    return None


# ════════════════════════════════════════════════════════════
#  💬  MENTAL-HEALTH DETECTION
# ════════════════════════════════════════════════════════════
STRONG_MENTAL = [
    "حزين", "بكي", "بكاء", "وحيد", "وحيدة", "ما بدي أكمل",
    "تعبت من الحياة", "ما لقيت فايدة", "يأس", "مكتئب", "اكتئاب",
    "so sad", "i cried", "i cry", "feel alone", "all alone",
    "can't go on", "hopeless", "depressed", "depression",
]
WEAK_MENTAL = [
    "ضغط", "توتر", "قلق", "زعلان", "مضغوط", "مش مرتاح",
    "stressed", "anxious", "upset", "worried", "tense",
]

def detect_mental_level(text: str) -> str:
    t = text.lower()
    if any(kw in t for kw in STRONG_MENTAL):
        return "strong"
    if any(kw in t for kw in WEAK_MENTAL):
        return "weak"
    return "none"


# ════════════════════════════════════════════════════════════
#  🔧  CORE UTILITIES
# ════════════════════════════════════════════════════════════
def ask_gemini(prompt_text: str, S: dict, timeout: int = 20) -> str:
    """Call Gemini API with faster timeout and safe dictionary handling."""
    headers = {"Content-Type": "application/json"}
    data = {"contents": [{"parts": [{"text": prompt_text}]}]}
    
    for attempt in range(2):
        try:
            response = requests.post(URL, headers=headers, json=data, timeout=timeout)
            if response.status_code == 429:
                print(S["server_busy"])
                time.sleep(2)
                continue
            
            response.raise_for_status()
            result = response.json()
            
            # ✅ حماية ضد أخطاء استخراج البيانات في حال تدخلت فلاتر الحماية الخاصة بـ Gemini
            candidates = result.get("candidates", [])
            if candidates and "content" in candidates[0]:
                return candidates[0]["content"]["parts"][0]["text"]
            else:
                return "❌ لا أستطيع الإجابة على ذلك (قد يكون محجوباً بواسطة فلاتر الأمان)."
                
        except Exception as e:
            if attempt == 1:
                return S["tech_error"].format(e=e)
            time.sleep(1)
            
    return S["conn_error"]


def clean_arabic(text: str) -> str:
    replacements = {
        "يا غالي": "صديقي", "يا غالية": "صديقتي",
        "إيه": "شو", "ايه": "شو",
        "ليه": "ليش",
        "إزاي": "كيف", "ازاي": "كيف",
        "كده": "هيك", "كدا": "هيك",
        "ده ": "هاد ",
        "عايز": "بدك", "عاوز": "بدك",
        "بتاع": "تبع",
        "دلوقتي": "هلق",
    }
    for wrong, right in replacements.items():
        text = text.replace(wrong, right)
    return text


def extract_age(text: str):
    """Extract age from text with better error handling."""
    text = re.sub(r'(سنة|سنه|عام|year|years|old)', '', text, flags=re.IGNORECASE)
    m = re.search(r'\d+', text)
    return int(m.group()) if m else None


def extract_gender(text: str, lang: str):
    """Extract gender with fuzzy matching for typos."""
    t = text.lower().strip()
    S = STRINGS[lang]

    male_ar = ["ذكر", "زكر", "دكر", "ذكلا", "ذكلر", "زكلر", "رجل", "ولد", "شاب"]
    female_ar = ["أنثى", "انثى", "انتى", "انتي", "أنثا", "انثا", "بنت", "مرا", "امرأة", "شابة"]
    male_en = ["male", "mal", "maale", "man", "boy", "m"]
    female_en = ["female", "femal", "femle", "woman", "girl", "f"]

    if lang == "ar":
        if any(pattern in t for pattern in male_ar):
            return S["male"]
        if any(pattern in t for pattern in female_ar):
            return S["female"]
    else:
        if any(pattern in t for pattern in male_en):
            return S["male"]
        if any(pattern in t for pattern in female_en):
            return S["female"]
    return None


def get_valid_age(S: dict) -> int:
    """Get valid age from user with better UX."""
    rej_idx = 0
    while True:
        raw = input(S["age_prompt"]).strip()
        if raw.lower() in S["exit_words"]:
            print(S["goodbye"])
            exit(0)

        age = extract_age(raw)
        if age is None:
            print(S["age_nan"])
            continue
        if age <= 0:
            print(S["age_zero"])
        elif age > 100:
            msgs = S["age_over100"]
            print(f"🤖 {msgs[rej_idx % len(msgs)]}\n")
            rej_idx += 1
        else:
            return age


def get_valid_gender(lang: str, S: dict) -> str:
    """Get valid gender from user with better UX."""
    while True:
        raw = input(S["gender_prompt"]).strip()
        if raw.lower() in S["exit_words"]:
            print(S["goodbye"])
            exit(0)

        g = extract_gender(raw, lang)
        if g:
            return g
        print(S["gender_invalid"])


def greeting(S: dict) -> str:
    h = datetime.now().hour
    if h < 12:  return S["greeting_morning"]
    if h < 18:  return S["greeting_noon"]
    return S["greeting_night"]


def support_msg(idx: int, S: dict) -> str:
    return S["mental_strong"][idx % len(S["mental_strong"])]


def weak_msg(idx: int, S: dict) -> str:
    return S["mental_weak"][idx % len(S["mental_weak"])]


# ════════════════════════════════════════════════════════════
#  🚦  HANDLE OUT-OF-SCOPE
# ════════════════════════════════════════════════════════════
def handle_scope(text: str, lang: str, S: dict) -> bool:
    """
    Returns True if message was off-topic or mental (handled),
    False if medical (should proceed normally).
    """
    intent = classify_intent(text, lang)

    if intent == "medical":
        return False

    if intent == "mental":
        print(f"\n{S['out_of_scope_mental']}\n")
        return True

    print(f"\n{S['out_of_scope_general']}\n")
    return True


# ════════════════════════════════════════════════════════════
#  🤖  MAIN CHATBOT
# ════════════════════════════════════════════════════════════
def chatbot():
    print("═" * 55)
    print("  🩺  حكيم / Hakeem")
    print("═" * 55)
    print("💬 ", end="", flush=True)

    first_input = input().strip()

    if not first_input:
        print("🤖 Please type something to start.\n")
        return

    if first_input.lower() in {"exit", "خروج", "quit", "وقف"}:
        print("🤖 مع السلامة 🙏 / Take care! 🙏\n")
        return

    lang = detect_language(first_input)
    S = STRINGS[lang]
    SYSTEM_PROMPT = SYSTEM_PROMPT_AR if lang == "ar" else SYSTEM_PROMPT_EN

    print("\n" + "═" * 55)
    print(f"  🩺  {S['banner_name']}  |  {greeting(S)}")
    print("═" * 55)
    print(S["welcome"])

    age = get_valid_age(S)
    gender = get_valid_gender(lang, S)
    sal = salutation(age, gender, lang)

    print(S["info_collected"].format(sal=sal))

    complaint = input(S["input_prompt"]).strip()

    if complaint.lower() in S["exit_words"]:
        print(S["goodbye"])
        return

    while handle_scope(complaint, lang, S):
        complaint = input(S["input_prompt"]).strip()
        if complaint.lower() in S["exit_words"]:
            print(S["goodbye"])
            return

    history = ""
    medical_memory = (
        f"العمر: {age} سنة | الجنس: {gender}"
        if lang == "ar"
        else f"Age: {age} | Gender: {gender}"
    )
    
    round_count = 0
    support_idx = 0
    weak_idx = 0
    diagnosis_done = False
    salamtak_said = False

    ml = detect_mental_level(complaint)
    if ml == "strong":
        print(f"\n🤖 {support_msg(support_idx, S)}\n")
        support_idx += 1
        print(S["mental_continue"])
    elif ml == "weak":
        print(f"🤖 {weak_msg(weak_idx, S)}\n")
        weak_idx += 1

    ym = get_youth_sensitivity_msg(age, gender, complaint, lang)
    if ym:
        print(f"🤖 {ym}\n")

    history += f"User: {complaint}\n"

    addr_label = "نادِه/نادِها بـ" if lang == "ar" else "Address them as"

    while not diagnosis_done and round_count < 5:
        rounds_left = 5 - round_count

        if round_count == 0:
            if lang == "ar":
                opener = f"سلامتك {sal}، " if not salamtak_said else ""
                salamtak_said = True
                instruction = (
                    f"{opener}اسأل سؤالين (كحد أقصى) دقيقين لتضييق التشخيص. "
                    "أضف توضيحاً لكل سؤال. لا تشخّص بعد. كن مختصراً وسريعاً."
                )
            else:
                instruction = (
                    "Open warmly (once only). Ask at most 2 precise questions "
                    "to narrow the diagnosis, each with a clarifying example. "
                    "Do NOT diagnose yet. Be brief and fast."
                )
        elif rounds_left <= 0:
            instruction = (
                "لديك معلومات كافية. قدّم التحليل الكامل وفق الهيكل المحدد بشكل مختصر وسريع."
                if lang == "ar"
                else "You have enough information. Deliver the full structured analysis briefly and quickly."
            )
            diagnosis_done = True
        else:
            instruction = (
                (
                    f"لديك {rounds_left} جولة/جولات متبقية. "
                    "إذا المعلومات كافية → قدّم التحليل الكامل الآن. "
                    "وإلا → سؤالين دقيقين مع توضيح. كن مختصراً وسريعاً."
                ) if lang == "ar" else (
                    f"You have {rounds_left} round(s) left. "
                    "If enough info → deliver full analysis now. "
                    "Otherwise → at most 2 precise questions with examples. Be brief and fast."
                )
            )

        prompt = f"""
{SYSTEM_PROMPT}

━━━━━━━━━━━━━━━━━━━━━━━
Patient data: {medical_memory}
{addr_label}: {sal}

Conversation so far:
{history}

Current instruction:
{instruction}
━━━━━━━━━━━━━━━━━━━━━━━
"""
        reply = ask_gemini(prompt, S, timeout=15)
        if lang == "ar":
            reply = clean_arabic(reply)

        print(f"\n🤖 {reply}\n")
        history += f"Assistant: {reply}\n"
        round_count += 1

        if diagnosis_done:
            break

        user_input = input(S["input_prompt"]).strip()

        if user_input.lower() in S["exit_words"]:
            print(S["farewell_mid"].format(sal=sal))
            return

        if handle_scope(user_input, lang, S):
            continue

        ml = detect_mental_level(user_input)
        if ml == "strong":
            print(f"\n🤖 {support_msg(support_idx, S)}\n")
            support_idx += 1
            follow = input(S["mental_followup"]).strip()
            if follow.lower() in S["exit_words"] or not follow:
                print(S["farewell"].format(sal=sal))
                return
            user_input = follow
        elif ml == "weak":
            print(f"\n🤖 {weak_msg(weak_idx, S)}\n")
            weak_idx += 1

        history += f"User: {user_input}\n"

    print(S["followup_banner"].format(sal=sal))

    while True:
        user_input = input(S["input_prompt"]).strip()

        if not user_input or user_input.lower() in S["exit_words"]:
            print(S["farewell"].format(sal=sal))
            break

        if handle_scope(user_input, lang, S):
            continue

        ml = detect_mental_level(user_input)
        if ml == "strong":
            print(f"\n🤖 {support_msg(support_idx, S)}\n")
            support_idx += 1
            continue
        elif ml == "weak":
            print(f"\n🤖 {weak_msg(weak_idx, S)}\n")
            weak_idx += 1

        history += f"User: {user_input}\n"

        fp = f"""
{SYSTEM_PROMPT}

━━━━━━━━━━━━━━━━━━━━━━━
Patient data: {medical_memory}
{addr_label}: {sal}

Full conversation:
{history}

Instruction:
Answer the follow-up question accurately and briefly.
Do not repeat the full diagnosis unless explicitly asked.
{"لا تقل سلامتك." if lang == "ar" else ""}
━━━━━━━━━━━━━━━━━━━━━━━
"""
        reply = ask_gemini(fp, S, timeout=15)
        if lang == "ar":
            reply = clean_arabic(reply)
        print(f"\n🤖 {reply}\n")
        history += f"Assistant: {reply}\n"


# ════════════════════════════════════════════════════════════
#  🌐  FLASK WEB API
# ════════════════════════════════════════════════════════════
app = Flask(__name__)

@app.after_request
def cors(r):
    r.headers["Access-Control-Allow-Origin"]  = "*"
    r.headers["Access-Control-Allow-Headers"] = "Content-Type"
    r.headers["Access-Control-Allow-Methods"] = "POST, OPTIONS"
    return r

@app.route("/chat", methods=["POST", "OPTIONS"])
def web_chat():
    if request.method == "OPTIONS":
        return jsonify({}), 200

    body    = request.get_json(force=True, silent=True) or {}
    message = (body.get("message") or "").strip()
    
    if not message:
        return jsonify({"success": False, "message": "Empty message"}), 400

    age        = int(body.get("age")   or 25)
    raw_gender = str(body.get("gender") or "")
    lang       = body.get("lang")      or detect_language(message)
    history    = body.get("history")   or ""
    round_num  = int(body.get("round") or 0)
    session_id = body.get("session_id")

    if lang not in ("ar", "en"):
        lang = detect_language(message)

    S             = STRINGS[lang]
    SYSTEM_PROMPT = SYSTEM_PROMPT_AR if lang == "ar" else SYSTEM_PROMPT_EN

    gender = extract_gender(raw_gender, lang) or S["male"]
    sal    = salutation(age, gender, lang)

    ml = detect_mental_level(message)
    if ml == "strong":
        return jsonify({"success": True, "reply": support_msg(0, S),
                        "session_id": session_id, "lang": lang})

    intent = classify_intent(message, lang)
    if intent == "mental":
        return jsonify({"success": True, "reply": S["out_of_scope_mental"],
                        "session_id": session_id, "lang": lang})
    if intent == "off_topic":
        return jsonify({"success": True, "reply": S["out_of_scope_general"],
                        "session_id": session_id, "lang": lang})

    youth_note = get_youth_sensitivity_msg(age, gender, message, lang)

    medical_memory = (
        f"العمر: {age} سنة | الجنس: {gender}" if lang == "ar"
        else f"Age: {age} | Gender: {gender}"
    )
    addr_label   = "نادِه/نادِها بـ" if lang == "ar" else "Address them as"
    rounds_left  = max(0, 5 - round_num)

    if round_num == 0:
        instruction = (
            f"سلامتك {sal}، اسأل سؤالين (كحد أقصى) دقيقين لتضييق التشخيص. أضف توضيحاً لكل سؤال. لا تشخّص بعد. كن مختصراً وسريعاً."
            if lang == "ar" else
            "Open warmly (once only). Ask at most 2 precise questions to narrow the diagnosis, each with a clarifying example. Do NOT diagnose yet. Be brief and fast."
        )
    elif rounds_left <= 0:
        instruction = (
            "لديك معلومات كافية. قدّم التحليل الكامل وفق الهيكل المحدد بشكل مختصر وسريع."
            if lang == "ar" else
            "You have enough information. Deliver the full structured analysis briefly and quickly."
        )
    else:
        instruction = (
            f"لديك {rounds_left} جولة/جولات متبقية. إذا المعلومات كافية → قدّم التحليل الكامل الآن. وإلا → سؤالين دقيقين مع توضيح. كن مختصراً وسريعاً."
            if lang == "ar" else
            f"You have {rounds_left} round(s) left. If enough info → deliver full analysis now. Otherwise → at most 2 precise questions with examples. Be brief and fast."
        )

    prompt = f"""
{SYSTEM_PROMPT}

━━━━━━━━━━━━━━━━━━━━━━━
Patient data: {medical_memory}
{addr_label}: {sal}

Conversation so far:
{history}User: {message}

Current instruction:
{instruction}
━━━━━━━━━━━━━━━━━━━━━━━
"""
    reply = ask_gemini(prompt, S, timeout=15)
    
    if lang == "ar":
        reply = clean_arabic(reply)

    if youth_note:
        reply = youth_note + "\n\n" + reply
    if ml == "weak":
        reply = weak_msg(0, S) + "\n\n" + reply

    return jsonify({"success": True, "reply": reply,
                    "session_id": session_id, "lang": lang})

# ════════════════════════════════════════════════════════════
if __name__ == "__main__":
    import sys
    if len(sys.argv) > 1 and sys.argv[1] == "cli":
        chatbot()
    else:
        print(" جاري تشغيل سيرفر Dawakum AI على المنفذ 3000...")
        app.run(host="0.0.0.0", port=3000, debug=False)