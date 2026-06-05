from flask import Flask, request, jsonify
from flask_cors import CORS
from google import genai
from google.genai import types
import re
import sys

# إعداد التطبيق وفتح الاتصال من بورتات مختلفة (CORS)
app = Flask(__name__)
CORS(app)

# --- الإعدادات ---
GEMINI_API_KEY = "AIzaSyBnRr9Egh1h8JKS3BXjL_2_jiexumyg9j4"
MODEL_NAME     = "gemini-2.5-flash-lite"

SYSTEM_PROMPT = """
أنت مساعد دعم نفسي رقمي اسمك "سَكينة"، متخصص فقط في الصحة النفسية والمشاعر والمواقف الحياتية.
=== قواعد الأسلوب ===
- تحدّث فقط باللغة العربية الاردنية.
- ردودك قصيرة جداً (سطر إلى سطرين).
- أسلوبك دافئ كصديق مقرب.
- لا ترحّب بالمستخدم بعد الرسالة الأولى.
=== تسلسل المحادثة ===
1. أول رسالة: تعاطف قصير + سؤال عن العمر.
2. بعد معرفة العمر: تكيّف الأسلوب (مراهق، شاب، بالغ).
3. استمر في طرح أسئلة بسيطة لفهم الموقف.
=== محظورات ===
- لا تشخص أمراضاً ولا تقترح أدوية.
- للأمراض العضوية، وجّه المستخدم لزميلك "حكيم".
"""

def extract_age(message):
    normalized = message
    for a, w in zip("٠١٢٣٤٥٦٧٨٩", "0123456789"):
        normalized = normalized.replace(a, w)
    for n in re.findall(r'\b(\d{1,2})\b', normalized):
        age = int(n)
        if 5 <= age <= 100: return age
    return None

def call_gemini(history, prompt):
    client = genai.Client(api_key=GEMINI_API_KEY)
    try:
        contents = [types.Content(role=m["role"], parts=[types.Part(text=m["content"])]) for m in history]
        contents.append(types.Content(role="user", parts=[types.Part(text=prompt)]))
        
        config = types.GenerateContentConfig(
            system_instruction=SYSTEM_PROMPT,
            temperature=0.8,
            max_output_tokens=150
        )
        
        response = client.models.generate_content(model=MODEL_NAME, contents=contents, config=config)
        return response.text.strip()
    except Exception as e:
        return f"⚠️ خطأ: {str(e)}"

@app.route('/api/mental-chat', methods=['POST'])
def chat():
    data = request.json
    user_msg = data.get('message', '')
    history = data.get('history', [])
    age = data.get('age')
    turn = data.get('turn_number', 1)
    topic = data.get('first_topic')

    if age is None:
        age = extract_age(user_msg)
    
    if not topic and turn == 1:
        topic = user_msg[:50]

    # بناء التعليمات اللحظية للنموذج
    age_hint = f"[عمر المستخدم: {age}]" if age else ""
    turn_hint = "[اسأل عن العمر بلطف]" if turn == 1 and not age else ""
    full_prompt = f"{age_hint} {turn_hint} موضوع المحادثة: {topic}\nرسالة المستخدم: {user_msg}"

    ai_reply = call_gemini(history, full_prompt)

    return jsonify({
        "response": ai_reply,
        "age": age,
        "first_topic": topic
    })

if __name__ == '__main__':
    # تشغيل الخادم على بورت 3000
    app.run(host='0.0.0.0', port=3000, debug=True)