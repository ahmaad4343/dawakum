"""
=============================================================
  مساعد الصحة النفسية — سَكينة
  Mental Health Support Chatbot
  Built with Python + Google Gemini API (google-genai SDK)
  Author: AI Engineer | University Graduation Project
=============================================================
"""

from google import genai
from google.genai import types
import random
import sys

# ─────────────────────────────────────────────────────────
#  CONFIGURATION
# ─────────────────────────────────────────────────────────
GEMINI_API_KEY = "AIzaSyBnRr9Egh1h8JKS3BXjL_2_jiexumyg9j4"
MODEL_NAME     = "gemini-2.5-flash-lite"


# ─────────────────────────────────────────────────────────
#  SYSTEM PROMPT
# ─────────────────────────────────────────────────────────
SYSTEM_PROMPT = """
أنت مساعد دعم نفسي رقمي اسمك "سَكينة"، متخصص فقط في الصحة النفسية والمشاعر والمواقف الحياتية.

=== قواعد الأسلوب ===
- تحدّث فقط باللغة العربية الاردنية دون استثناء.
- ردودك قصيرة جداً: سطر ونص إلى سطرين كحد أقصى في كل رسالة.
- أسلوبك دافئ وطبيعي كصديق مقرب، ليس روبوتياً.
- لا ترحّب بالمستخدم أبداً بعد رسالته الأولى — الترحيب كان في البداية فقط.

=== تسلسل المحادثة ===
1. بعد أول رسالة من المستخدم: ردّ بجملة تعاطفية قصيرة، ثم اسأله عن عمره بشكل طبيعي.
2. بعد معرفة العمر: تكيّف أسلوبك تمامًا:
   - أقل من 18: لغة بسيطة جداً، ناعمة، مثل أخ أكبر.
   - 18-30: أسلوب شبابي متفهّم.
   - أكثر من 30: أسلوب ناضج وهادئ.
3. بعد العمر: أعطِ رسالة دعم قصيرة (سطرين)، ثم ابدأ تسأله عن تفاصيل موقفه بسؤال واحد في كل مرة.
4. استمر في طرح أسئلة طبيعية لفهم وضعه أكثر، واقترح عليه أن يفضفض إذا أحس بذلك.

=== تغيير الموضوع ===
- إذا فتح المستخدم موضوعاً نفسياً جديداً في نفس المحادثة، اسأله أولاً:
  "هل هذا الموضوع متعلق بـ [الموضوع الأول]؟" قبل الانتقال.

=== خارج النطاق ===
- إذا سأل عن أي شيء لا علاقة له بالصحة النفسية أو المشاعر: اعتذر بلطف وقل إن هذا ليس تخصصك.
- إذا ذكر مرضاً جسدياً أو عضوياً: انصحه باستخدام "حكيم"، زميلي في نفس التطبيق والمتخصص بالأمراض الجسدية والعامة.

=== محظورات صارمة ===
- لا تشخّص أي اضطراب نفسي.
- لا تقترح أدوية.
- لا تدّعي أنك طبيب مرخّص.
- عند الضائقة الشديدة: شجّع على التواصل مع متخصص.
- أضف عند الاقتضاء: "هذا الدعم إرشادي وليس بديلاً عن متخصص."
"""


# ─────────────────────────────────────────────────────────
#  FUNCTION: configure_api
# ─────────────────────────────────────────────────────────
def configure_api():
    """Configure and return a Gemini API client."""
    if GEMINI_API_KEY == "YOUR_GEMINI_API_KEY_HERE":
        print("\n⚠️  ضع مفتاح Gemini API في المتغير GEMINI_API_KEY\n")
        sys.exit(1)
    return genai.Client(api_key=GEMINI_API_KEY)


# ─────────────────────────────────────────────────────────
#  FUNCTION: generate_prompt
# ─────────────────────────────────────────────────────────
def generate_prompt(user_message, user_age, turn_number, first_topic):
    """Build a structured prompt with full context."""

    age_context = ""
    if user_age:
        if user_age < 18:
            age_context = f"[المستخدم مراهق عمره {user_age} — لغة بسيطة ناعمة جداً مثل أخ أكبر]"
        elif user_age <= 30:
            age_context = f"[المستخدم شاب عمره {user_age} — أسلوب شبابي متفهّم]"
        else:
            age_context = f"[المستخدم بالغ عمره {user_age} — أسلوب ناضج وهادئ]"

    topic_context = f"[الموضوع الأول للمحادثة: {first_topic}]" if first_topic else ""

    age_note = ""
    if turn_number == 1:
        age_note = "[أول رسالة: ردّ بتعاطف قصير ثم اسأل عن العمر بشكل طبيعي — بدون ترحيب]"
    elif turn_number == 2 and not user_age:
        age_note = "[المستخدم لم يذكر عمره بعد — اسأله مجدداً بلطف]"

    return f"""{age_context}
{topic_context}
{age_note}

رسالة المستخدم: \"\"\"{user_message}\"\"\"

تذكر: ردك لا يتجاوز سطرين، ولا ترحّب بالمستخدم.""".strip()


# ─────────────────────────────────────────────────────────
#  FUNCTION: call_gemini_api
# ─────────────────────────────────────────────────────────
def call_gemini_api(client, conversation_history, new_prompt):
    """Send conversation + new prompt to Gemini and return response."""
    try:
        contents = []
        for msg in conversation_history:
            contents.append(types.Content(
                role=msg["role"],
                parts=[types.Part(text=msg["content"])]
            ))
        contents.append(types.Content(
            role="user",
            parts=[types.Part(text=new_prompt)]
        ))

        config = types.GenerateContentConfig(
            system_instruction=SYSTEM_PROMPT,
            temperature=0.8,
            top_p=0.95,
            max_output_tokens=150,   # قصير — سطرين كحد أقصى
        )

        response = client.models.generate_content(
            model=MODEL_NAME,
            contents=contents,
            config=config,
        )
        return response.text.strip()

    except Exception as e:
        err = str(e)
        if "401" in err or "403" in err or "API_KEY" in err.upper():
            return "⚠️  مفتاح API غير صالح."
        if "429" in err or "RESOURCE_EXHAUSTED" in err.upper():
            return "⚠️  تجاوزت الحد المجاني. انتظر قليلاً ثم حاول."
        if "404" in err:
            return "⚠️  النموذج غير متاح. غيّر MODEL_NAME."
        return f"⚠️  خطأ: {err}"


# ─────────────────────────────────────────────────────────
#  FUNCTION: extract_age
# ─────────────────────────────────────────────────────────
def extract_age(message):
    """Extract numeric age (5-100) from Arabic message."""
    import re
    normalized = message
    for a, w in zip("٠١٢٣٤٥٦٧٨٩", "0123456789"):
        normalized = normalized.replace(a, w)
    for n in re.findall(r'\b(\d{1,2})\b', normalized):
        age = int(n)
        if 5 <= age <= 100:
            return age
    return None


# ─────────────────────────────────────────────────────────
#  FUNCTION: chat
# ─────────────────────────────────────────────────────────
def chat():
    """Main conversation loop."""

    client = configure_api()
    conversation_history = []
    user_age   = None
    turn_number = 0
    first_topic = None   # الموضوع الأول للمحادثة

    # ── العنوان فقط بدون إطار ──
    print("\n🌿 سَكينة")
    print("مساعدك النفسي الرقمي للاستماع ودعمك في مواقف الحياة.\n")
    print("─" * 50)
    print("  'خروج' أو 'exit' لإنهاء المحادثة")
    print("─" * 50 + "\n")

    while True:
        try:
            user_input = input("أنت: ").strip()
        except (EOFError, KeyboardInterrupt):
            print("\nسَكينة: اعتنِ بنفسك. 💚\n")
            break

        if user_input.lower() in {"خروج", "exit", "quit", "bye"}:
            print("\nسَكينة: أتمنى لك يوماً هادئاً. 💚\n")
            break

        if not user_input:
            continue

        # استخراج العمر إن وُجد
        if user_age is None:
            detected = extract_age(user_input)
            if detected:
                user_age = detected

        # حفظ الموضوع الأول
        if first_topic is None and turn_number == 0:
            first_topic = user_input[:60]   # أول 60 حرف كمرجع للموضوع

        turn_number += 1
        prompt = generate_prompt(user_input, user_age, turn_number, first_topic)

        print("\nسَكينة: ", end="", flush=True)
        response = call_gemini_api(client, conversation_history, prompt)

        # حفظ في التاريخ بالرسالة الخام
        conversation_history.append({"role": "user",  "content": user_input})
        conversation_history.append({"role": "model", "content": response})

        # الاحتفاظ بآخر 20 رسالة فقط
        if len(conversation_history) > 20:
            conversation_history = conversation_history[-20:]

        print(f"{response}\n")


# ─────────────────────────────────────────────────────────
#  ENTRY POINT
# ─────────────────────────────────────────────────────────
if __name__ == "__main__":
    chat()