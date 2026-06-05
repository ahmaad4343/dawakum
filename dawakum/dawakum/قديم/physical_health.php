<?php
// physical_health.php — Health condition cards + vitals tracker
require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/helpers.php';

$user       = requireLogin();
$activePage = 'physical';
$userId     = (int) $user['id'];
$pdo        = getDB();

$unitsQ = $pdo->prepare('SELECT units_system FROM user_settings WHERE user_id = ?');
$unitsQ->execute([$userId]);
$imperial = ($unitsQ->fetchColumn() === 'imperial');

$weightLabel = $imperial ? 'Weight (lbs)' : 'Weight (kg)';
$heightLabel = $imperial ? 'Height (in)' : 'Height (cm)';

// Last 7 days records
$recordsQ = $pdo->prepare(
    'SELECT * FROM health_records WHERE user_id = ?
     AND record_date >= CURDATE() - INTERVAL 6 DAY ORDER BY record_date ASC'
);
$recordsQ->execute([$userId]);
$records = $recordsQ->fetchAll();

// Today's record
$todayQ = $pdo->prepare('SELECT * FROM health_records WHERE user_id = ? AND record_date = CURDATE()');
$todayQ->execute([$userId]);
$today = $todayQ->fetch();

// 30-day averages
$avgQ = $pdo->prepare(
    'SELECT ROUND(AVG(weight_kg),1) AS avg_weight,
            ROUND(AVG(bmi),1) AS avg_bmi,
            ROUND(AVG(systolic_bp),0) AS avg_sys,
            ROUND(AVG(heart_rate),0) AS avg_hr
     FROM health_records WHERE user_id = ? AND record_date >= CURDATE() - INTERVAL 30 DAY'
);
$avgQ->execute([$userId]);
$avgs = $avgQ->fetch();

function bmiCategory(float $bmi): array {
    if ($bmi < 18.5) return ['Underweight', '#3b82f6'];
    if ($bmi < 25)   return ['Normal',      '#22c55e'];
    if ($bmi < 30)   return ['Overweight',  '#f97316'];
    return              ['Obese',           '#ef4444'];
}

$bmi = $avgs['avg_bmi'] ?? null;
$bmiInfo = $bmi ? bmiCategory((float)$bmi) : ['No Data', '#6b7a99'];

// Chart arrays (7 days)
$chartDays = $chartBP = $chartWeight = $chartHR = [];
$recordMap = array_column($records, null, 'record_date');
for ($i = 6; $i >= 0; $i--) {
    $d = date('Y-m-d', strtotime("-{$i} days"));
    $chartDays[] = date('D', strtotime($d));
    $chartBP[]     = isset($recordMap[$d]) ? (int) $recordMap[$d]['systolic_bp'] : null;
    $wkg           = isset($recordMap[$d]) ? (float) $recordMap[$d]['weight_kg'] : null;
    $chartWeight[] = ($wkg !== null && $wkg > 0)
        ? ($imperial ? round($wkg * 2.20462, 1) : round($wkg, 1))
        : null;
    $chartHR[]     = isset($recordMap[$d]) ? (int) $recordMap[$d]['heart_rate']  : null;
}

$wDisplay = '';
$hDisplay = '';
if ($today) {
    if (!empty($today['weight_kg'])) {
        $wDisplay = $imperial
            ? (string) round((float) $today['weight_kg'] * 2.20462, 1)
            : (string) $today['weight_kg'];
    }
    if (!empty($today['height_cm'])) {
        $hDisplay = $imperial
            ? (string) round((float) $today['height_cm'] / 2.54, 1)
            : (string) $today['height_cm'];
    }
}
$weightChartLabel = $imperial ? 'Weight (lbs)' : 'Weight (kg)';

$phCards = [
    ['key' => 'obesity', 'icon' => '🏋️', 'gradient' => 'linear-gradient(135deg, #f59e0b, #ef4444)',
        'title_ar' => 'السمنة وإدارة الوزن', 'desc_ar' => 'سبب، غذاء 3 أسابيع، ممنوعات، تمارين، ومتابعة يومية.',
        'action_ar' => 'فتح البرنامج الكامل', 'title_en' => 'Obesity & Weight Management',
        'desc_en' => 'Cause, 3-week diet, forbidden foods, workouts, tracking.', 'action_en' => 'Open full program'],
    ['key' => 'diabetes', 'icon' => '💉', 'gradient' => 'linear-gradient(135deg, #0096c7, #2ec4b6)',
        'title_ar' => 'السكري والتحكم بالجلوكوز', 'desc_ar' => 'استقرار السكر مع جداول غذائية وتمارين ومتابعة القراءات.',
        'action_ar' => 'فتح البرنامج الكامل', 'title_en' => 'Diabetes & Glycemic Control',
        'desc_en' => 'Stabilize glucose with diet, exercise, and daily log.', 'action_en' => 'Open full program'],
    ['key' => 'hypertension', 'icon' => '❤️', 'gradient' => 'linear-gradient(135deg, #3b82f6, #0077b6)',
        'title_ar' => 'ضغط الدم وحمية DASH', 'desc_ar' => 'خفض الضغط طبيعياً عبر DASH وتقليل الملح والتوتر.',
        'action_ar' => 'فتح البرنامج الكامل', 'title_en' => 'Hypertension & DASH Diet',
        'desc_en' => 'Lower BP with DASH diet, low sodium, and cardio.', 'action_en' => 'Open full program'],
    ['key' => 'cholesterol', 'icon' => '🫀', 'gradient' => 'linear-gradient(135deg, #8b5cf6, #6366f1)',
        'title_ar' => 'ارتفاع الكوليسترول', 'desc_ar' => 'خفض LDL ورفع HDL عبر ألياف وأوميغا 3 وتمارين.',
        'action_ar' => 'فتح البرنامج الكامل', 'title_en' => 'High Cholesterol',
        'desc_en' => 'Lower LDL with fiber, omega-3, and activity.', 'action_en' => 'Open full program'],
    ['key' => 'anemia', 'icon' => '🥩', 'gradient' => 'linear-gradient(135deg, #ec4899, #f43f5e)',
        'title_ar' => 'فقر الدم (أنيميا)', 'desc_ar' => 'رفع الحديد والطاقة مع غذاء غني وفيتامين C.',
        'action_ar' => 'فتح البرنامج الكامل', 'title_en' => 'Anemia',
        'desc_en' => 'Boost iron and energy with iron-rich meals.', 'action_en' => 'Open full program'],
    ['key' => 'reflux', 'icon' => '🤢', 'gradient' => 'linear-gradient(135deg, #f97316, #ea580c)',
        'title_ar' => 'حرقة المعدة وارتجاع المريء', 'desc_ar' => 'تهدئة المعدة وتجنب المحفزات مع غذاء لطيف.',
        'action_ar' => 'فتح البرنامج الكامل', 'title_en' => 'GERD & Heartburn',
        'desc_en' => 'Soothe reflux with gentle meals and trigger avoidance.', 'action_en' => 'Open full program'],
    ['key' => 'osteoporosis', 'icon' => '🦴', 'gradient' => 'linear-gradient(135deg, #14b8a6, #0d9488)',
        'title_ar' => 'هشاشة العظام', 'desc_ar' => 'تقوية العظام بالكالسيوم وفيتامين D وتمارين تحمل.',
        'action_ar' => 'فتح البرنامج الكامل', 'title_en' => 'Osteoporosis',
        'desc_en' => 'Bone strength with calcium, vitamin D, weight-bearing exercise.', 'action_en' => 'Open full program'],
    ['key' => 'thyroid', 'icon' => '🦋', 'gradient' => 'linear-gradient(135deg, #a855f7, #7c3aed)',
        'title_ar' => 'اضطرابات الغدة الدرقية', 'desc_ar' => 'توازن هرموني عبر يود سليم، بروتين، ونوم منتظم.',
        'action_ar' => 'فتح البرنامج الكامل', 'title_en' => 'Thyroid Disorders',
        'desc_en' => 'Hormonal balance with iodine-aware diet and rest.', 'action_en' => 'Open full program'],
    ['key' => 'migraine', 'icon' => '🤕', 'gradient' => 'linear-gradient(135deg, #6366f1, #4f46e5)',
        'title_ar' => 'الصداع النصفي والشقيقة', 'desc_ar' => 'تقليل النوبات عبر غذاء منتظم وتجنب المحفزات.',
        'action_ar' => 'فتح البرنامج الكامل', 'title_en' => 'Migraine & Headaches',
        'desc_en' => 'Fewer attacks with regular meals and trigger control.', 'action_en' => 'Open full program'],
    ['key' => 'arthritis', 'icon' => '🦵', 'gradient' => 'linear-gradient(135deg, #0ea5e9, #0284c7)',
        'title_ar' => 'التهاب المفاصل', 'desc_ar' => 'تخفيف الألم بالأطعمة المضادة للالتهاب وحركة لطيفة.',
        'action_ar' => 'فتح البرنامج الكامل', 'title_en' => 'Arthritis & Joint Pain',
        'desc_en' => 'Ease pain with anti-inflammatory foods and gentle movement.', 'action_en' => 'Open full program'],
    ['key' => 'asthma', 'icon' => '🫁', 'gradient' => 'linear-gradient(135deg, #22d3ee, #0891b2)',
        'title_ar' => 'الربو وصحة الرئة', 'desc_ar' => 'تنفس أفضل عبر غذاء مضاد للالتهاب وتجنب المحفزات.',
        'action_ar' => 'فتح البرنامج الكامل', 'title_en' => 'Asthma & Lung Health',
        'desc_en' => 'Better breathing with anti-inflammatory nutrition.', 'action_en' => 'Open full program'],
    ['key' => 'fatty_liver', 'icon' => '🍃', 'gradient' => 'linear-gradient(135deg, #84cc16, #65a30d)',
        'title_ar' => 'الكبد الدهني', 'desc_ar' => 'تحسين وظائف الكبد بتقليل السكريات والدهون المكررة.',
        'action_ar' => 'فتح البرنامج الكامل', 'title_en' => 'Fatty Liver (NAFLD)',
        'desc_en' => 'Support liver function with low sugar and healthy fats.', 'action_en' => 'Open full program'],
];

// Program data per condition (cause, 3-week diet, forbidden, workout, tracking cols)
$phDayNamesAr = ['السبت','الأحد','الإثنين','الثلاثاء','الأربعاء','الخميس','الجمعة'];
$phDayNamesEn = ['Sat','Sun','Mon','Tue','Wed','Thu','Fri'];

$phContent = [
    'obesity' => [
        'ar' => [
            'title' => 'السمنة وإدارة الوزن',
            'cause' => 'السمنة تنتج من اختلال توازن الطاقة (سعرات داخلة أكثر من المصروفة)، مع عوامل وراثية، نمط حياة خامل، نوم غير منتظم، توتر مزمن، وأنظمة غذائية غنية بالسكر والدهون المصنّعة.',
            'meals' => ['شوفان مع موز وقرفة + بيضة', 'شوربة عدس + سلطة خضراء + صدر دجاج مشوي', 'زبادي يوناني + مكسرات (حفنة)', 'سمك مشوي + خضار سوتيه + ربع كوب أرز بني', 'تفاحة + ملعقة زبدة لوز'],
            'forbidden' => ['المشروبات الغازية والسكرية', 'الحلويات والمعجنات', 'الأطعمة المقلية', 'الوجبات السريعة', 'العصائر المحلاة', 'الخبز الأبيض المكرر'],
            'workout' => ['مشي سريع 30–45 دقيقة يومياً', 'تمارين قوة 3 مرات أسبوعياً', 'تمارين بطن وكور 10 دقائق', 'سباحة أو دراجة 20 دقيقة', 'تمدد وإطالة بعد كل تمرين'],
            'trackCols' => ['التاريخ','الوزن (كغ)','السعرات','خطوات','ملاحظات'],
        ],
        'en' => [
            'title' => 'Obesity & Weight Management',
            'cause' => 'Obesity results from an energy imbalance (more calories in than out), combined with genetics, sedentary lifestyle, poor sleep, chronic stress, and diets high in sugar and processed fats.',
            'meals' => ['Oats with banana & cinnamon + 1 egg', 'Lentil soup + green salad + grilled chicken breast', 'Greek yogurt + handful of nuts', 'Grilled fish + sautéed veggies + 1/4 cup brown rice', 'Apple + 1 tbsp almond butter'],
            'forbidden' => ['Sodas and sugary drinks', 'Pastries and sweets', 'Fried foods', 'Fast food', 'Sweetened juices', 'Refined white bread'],
            'workout' => ['Brisk walking 30–45 min daily', 'Strength training 3x / week', 'Core / abs 10 min', 'Swim or cycle 20 min', 'Stretching after each session'],
            'trackCols' => ['Date','Weight (kg)','Calories','Steps','Notes'],
        ],
    ],
    'diabetes' => [
        'ar' => [
            'title' => 'السكري والتحكم بالجلوكوز',
            'cause' => 'السكري ينتج من مقاومة الإنسولين (النوع 2) أو نقص إنتاجه (النوع 1)، ويتفاقم بالسمنة، قلة الحركة، الإفراط في السكريات، والتاريخ العائلي.',
            'meals' => ['بيضتان + خبز شوفان + خضار', 'صدر دجاج مشوي + كينوا + بروكلي', 'حفنة لوز + جبنة قريش', 'سمك سلمون + سلطة + بطاطا حلوة صغيرة', 'زبادي غير محلى + بذور شيا'],
            'forbidden' => ['السكر الأبيض والحلويات', 'العصائر والمشروبات السكرية', 'الأرز الأبيض بكميات كبيرة', 'الخبز الأبيض', 'الفواكه المجففة المحلاة', 'الوجبات السريعة'],
            'workout' => ['مشي بعد كل وجبة 10–15 دقيقة', 'تمارين مقاومة 3 مرات أسبوعياً', 'يوغا أو إطالة 20 دقيقة', 'سباحة أو دراجة 30 دقيقة', 'تمارين تنفس وتقليل توتر'],
            'trackCols' => ['التاريخ','السكر صائم','السكر بعد الأكل','الإنسولين/الدواء','ملاحظات'],
        ],
        'en' => [
            'title' => 'Diabetes & Glycemic Control',
            'cause' => 'Diabetes stems from insulin resistance (Type 2) or insufficient production (Type 1), worsened by obesity, inactivity, excess sugars, and family history.',
            'meals' => ['2 eggs + oat bread + veggies', 'Grilled chicken + quinoa + broccoli', 'Almonds + cottage cheese', 'Salmon + salad + small sweet potato', 'Unsweetened yogurt + chia seeds'],
            'forbidden' => ['White sugar & sweets', 'Sugary juices & drinks', 'Large portions of white rice', 'White bread', 'Sweetened dried fruit', 'Fast food'],
            'workout' => ['10–15 min walk after each meal', 'Resistance training 3x / week', 'Yoga or stretching 20 min', 'Swim or cycle 30 min', 'Breathing & stress reduction'],
            'trackCols' => ['Date','Fasting glucose','Post-meal','Insulin/meds','Notes'],
        ],
    ],
    'hypertension' => [
        'ar' => [
            'title' => 'ضغط الدم وحمية DASH',
            'cause' => 'ارتفاع الضغط يرتبط بالملح الزائد، التوتر، السمنة، قلة الحركة، التدخين، الكحول، وقلة البوتاسيوم والمغنيسيوم.',
            'meals' => ['شوفان + توت + حليب قليل الدسم', 'سمك مشوي + خضار + أرز بني', 'موزة + لوز نيء', 'صدر دجاج + سلطة DASH + بطاطا حلوة', 'زبادي + خيار + شبت'],
            'forbidden' => ['الملح الزائد والمخللات', 'الأطعمة المعلبة والمصنعة', 'اللحوم المدخنة', 'الوجبات السريعة', 'الجبن المالح', 'الكحول والتدخين'],
            'workout' => ['مشي يومي 30 دقيقة', 'سباحة 2–3 مرات أسبوعياً', 'يوغا أو تأمل 15 دقيقة', 'تمارين تنفس عميق', 'إطالة لطيفة'],
            'trackCols' => ['التاريخ','الضغط الانقباضي','الضغط الانبساطي','النبض','ملاحظات'],
        ],
        'en' => [
            'title' => 'Hypertension & DASH Diet',
            'cause' => 'High blood pressure is linked to excess salt, stress, obesity, inactivity, smoking, alcohol, and low potassium / magnesium.',
            'meals' => ['Oats + berries + low-fat milk', 'Grilled fish + veggies + brown rice', 'Banana + raw almonds', 'Chicken + DASH salad + sweet potato', 'Yogurt + cucumber + dill'],
            'forbidden' => ['Excess salt & pickles', 'Canned/processed foods', 'Cured meats', 'Fast food', 'Salty cheeses', 'Alcohol & smoking'],
            'workout' => ['Daily 30-min walk', 'Swim 2–3x / week', 'Yoga or meditation 15 min', 'Deep breathing exercises', 'Gentle stretching'],
            'trackCols' => ['Date','Systolic','Diastolic','Pulse','Notes'],
        ],
    ],
    'cholesterol' => [
        'ar' => [
            'title' => 'ارتفاع الكوليسترول',
            'cause' => 'يرتفع الكوليسترول بسبب الدهون المشبعة والمتحولة، الوزن الزائد، قلة الحركة، التدخين، والعامل الوراثي.',
            'meals' => ['شوفان + بذور كتان + توت', 'سلمون مشوي + كينوا + خضار', 'حفنة جوز عين الجمل', 'عدس + سلطة + خبز كامل', 'تفاحة + زبدة لوز'],
            'forbidden' => ['الدهون المتحولة والمارجرين', 'القلي العميق', 'اللحوم الدهنية', 'الزبدة الحيوانية بكثرة', 'المعجنات الصناعية', 'صفار البيض بإفراط'],
            'workout' => ['مشي 40 دقيقة يومياً', 'كارديو 3 مرات أسبوعياً', 'تمارين مقاومة خفيفة', 'سباحة أو دراجة 30 دقيقة', 'إطالة وتمدد'],
            'trackCols' => ['التاريخ','LDL','HDL','الدهون الثلاثية','ملاحظات'],
        ],
        'en' => [
            'title' => 'High Cholesterol',
            'cause' => 'Cholesterol rises with saturated/trans fats, excess weight, inactivity, smoking, and genetics.',
            'meals' => ['Oats + flaxseed + berries', 'Grilled salmon + quinoa + veggies', 'Handful of walnuts', 'Lentils + salad + whole-grain bread', 'Apple + almond butter'],
            'forbidden' => ['Trans fats & margarine', 'Deep frying', 'Fatty meats', 'Excess butter', 'Industrial pastries', 'Excess egg yolks'],
            'workout' => ['Daily 40-min walk', 'Cardio 3x / week', 'Light resistance training', 'Swim or cycle 30 min', 'Stretching'],
            'trackCols' => ['Date','LDL','HDL','Triglycerides','Notes'],
        ],
    ],
    'anemia' => [
        'ar' => [
            'title' => 'فقر الدم (أنيميا)',
            'cause' => 'يحدث بسبب نقص الحديد، فيتامين B12، أو حمض الفوليك، أو ضعف الامتصاص، أو فقد الدم المزمن.',
            'meals' => ['بيض + سبانخ + خبز كامل', 'كبدة مع بصل + سلطة + ليمون', 'تمر + لوز', 'لحم أحمر قليل الدهن + عدس + رمان', 'عصير برتقال طازج + تين'],
            'forbidden' => ['الشاي والقهوة مع الوجبات', 'منتجات الألبان مع الحديد', 'الأطعمة الغنية بالكالسيوم وقت الحديد', 'الإفراط في النخالة', 'المشروبات الغازية'],
            'workout' => ['مشي خفيف 20 دقيقة', 'يوغا لطيفة', 'تمارين تنفس', 'تجنب الإجهاد الشديد', 'راحة كافية ونوم 8 ساعات'],
            'trackCols' => ['التاريخ','الهيموجلوبين','الحديد','الطاقة 1-10','ملاحظات'],
        ],
        'en' => [
            'title' => 'Anemia',
            'cause' => 'Caused by iron, B12, or folate deficiency, poor absorption, or chronic blood loss.',
            'meals' => ['Eggs + spinach + whole bread', 'Liver with onions + salad + lemon', 'Dates + almonds', 'Lean red meat + lentils + pomegranate', 'Fresh orange juice + figs'],
            'forbidden' => ['Tea/coffee with meals', 'Dairy with iron sources', 'High-calcium foods at iron meals', 'Excess bran', 'Sodas'],
            'workout' => ['Light walking 20 min', 'Gentle yoga', 'Breathing exercises', 'Avoid heavy exertion', '8 hrs sleep'],
            'trackCols' => ['Date','Hemoglobin','Iron','Energy 1-10','Notes'],
        ],
    ],
    'reflux' => [
        'ar' => [
            'title' => 'حرقة المعدة وارتجاع المريء',
            'cause' => 'ارتخاء الصمام السفلي للمريء، السمنة، الوجبات الكبيرة، النوم بعد الأكل مباشرة، التدخين، والقهوة والحمضيات.',
            'meals' => ['شوفان + موز + حليب لوز', 'صدر دجاج مشوي + أرز + خضار مسلوقة', 'كمثرى + خبز محمص', 'سمك مشوي + بطاطا + كوسا', 'زبادي قليل الدسم + شوفان'],
            'forbidden' => ['القهوة والشاي القوي', 'الحمضيات والطماطم', 'الشوكولاتة والنعناع', 'الأطعمة الحارة والمقلية', 'المشروبات الغازية', 'النوم خلال 3 ساعات من الأكل'],
            'workout' => ['مشي خفيف بعد الأكل', 'يوغا (تجنب الانحناء)', 'تمارين تنفس', 'تمارين كور خفيفة', 'تجنب التمارين القاسية بعد الوجبة'],
            'trackCols' => ['التاريخ','نوبات الحرقة','المحفزات','الدواء','ملاحظات'],
        ],
        'en' => [
            'title' => 'GERD & Heartburn',
            'cause' => 'Weak lower esophageal sphincter, obesity, large meals, lying down after eating, smoking, coffee, and citrus.',
            'meals' => ['Oats + banana + almond milk', 'Grilled chicken + rice + boiled veggies', 'Pear + toast', 'Grilled fish + potato + zucchini', 'Low-fat yogurt + oats'],
            'forbidden' => ['Coffee & strong tea', 'Citrus & tomatoes', 'Chocolate & mint', 'Spicy & fried foods', 'Sodas', 'Sleeping within 3 hrs of eating'],
            'workout' => ['Light post-meal walk', 'Yoga (avoid bending)', 'Breathing exercises', 'Light core work', 'Avoid heavy exercise after meals'],
            'trackCols' => ['Date','Heartburn episodes','Triggers','Medication','Notes'],
        ],
    ],
    'osteoporosis' => [
        'ar' => [
            'title' => 'هشاشة العظام',
            'cause' => 'نقص الكالسيوم وفيتامين D، انخفاض الإستروجين بعد سن اليأس، قلة الحركة، التدخين، والكورتيزون طويل الأمد.',
            'meals' => ['زبادي + سمسم + موز', 'سردين بالعظم + سلطة + خبز كامل', 'لوز + تين مجفف', 'سمك + بروكلي + بطاطا حلوة', 'حليب قليل الدسم + شوفان'],
            'forbidden' => ['المشروبات الغازية', 'الإفراط في الملح', 'الكافيين الزائد', 'الكحول', 'التدخين', 'الإفراط في البروتين الحيواني'],
            'workout' => ['مشي يومي 30 دقيقة', 'تمارين تحمل وزن', 'تمارين توازن', 'يوغا لطيفة', 'تمارين مقاومة خفيفة'],
            'trackCols' => ['التاريخ','الكالسيوم','فيتامين D','نشاط','ملاحظات'],
        ],
        'en' => [
            'title' => 'Osteoporosis',
            'cause' => 'Low calcium and vitamin D, post-menopausal estrogen drop, inactivity, smoking, and long-term steroid use.',
            'meals' => ['Yogurt + sesame + banana', 'Sardines + salad + whole bread', 'Almonds + dried figs', 'Fish + broccoli + sweet potato', 'Low-fat milk + oats'],
            'forbidden' => ['Sodas', 'Excess salt', 'Excess caffeine', 'Alcohol', 'Smoking', 'Excess animal protein'],
            'workout' => ['Daily 30-min walk', 'Weight-bearing exercise', 'Balance training', 'Gentle yoga', 'Light resistance work'],
            'trackCols' => ['Date','Calcium','Vitamin D','Activity','Notes'],
        ],
    ],
    'thyroid' => [
        'ar' => [
            'title' => 'اضطرابات الغدة الدرقية',
            'cause' => 'نقص أو زيادة هرمونات الغدة بسبب اضطراب مناعي (هاشيموتو/جريفز)، نقص اليود أو السيلينيوم، أو إجهاد مزمن.',
            'meals' => ['بيض + خبز كامل + جوز برازيلي', 'سمك بحري + كينوا + خضار', 'زبادي + توت', 'دجاج + بطاطا + سبانخ', 'تفاحة + لوز'],
            'forbidden' => ['الإفراط في الصويا', 'الكرنب النيء بكميات كبيرة', 'الجلوتين (لمرضى هاشيموتو)', 'الأطعمة المصنعة', 'الكافيين الزائد'],
            'workout' => ['مشي معتدل 30 دقيقة', 'يوغا 20 دقيقة', 'تمارين قوة خفيفة', 'تمارين تنفس', 'نوم منتظم 7-9 ساعات'],
            'trackCols' => ['التاريخ','TSH','T3/T4','الطاقة','ملاحظات'],
        ],
        'en' => [
            'title' => 'Thyroid Disorders',
            'cause' => 'Hormone imbalance from autoimmune issues (Hashimoto/Graves), iodine or selenium deficiency, or chronic stress.',
            'meals' => ['Eggs + whole bread + Brazil nuts', 'Sea fish + quinoa + veggies', 'Yogurt + berries', 'Chicken + potato + spinach', 'Apple + almonds'],
            'forbidden' => ['Excess soy', 'Large raw cruciferous veg', 'Gluten (for Hashimoto)', 'Processed foods', 'Excess caffeine'],
            'workout' => ['Moderate 30-min walk', 'Yoga 20 min', 'Light strength work', 'Breathing exercises', '7–9 hrs sleep'],
            'trackCols' => ['Date','TSH','T3/T4','Energy','Notes'],
        ],
    ],
    'migraine' => [
        'ar' => [
            'title' => 'الصداع النصفي والشقيقة',
            'cause' => 'محفزات متعددة: التوتر، قلة النوم، الجبن المعتق، الشوكولاتة، الكافيين، تغيرات هرمونية، والجفاف.',
            'meals' => ['شوفان + موز + ماء كافٍ', 'صدر دجاج + أرز + سلطة', 'تفاحة + لوز', 'سمك + بطاطا + خضار', 'زبادي + شوفان'],
            'forbidden' => ['الجبن المعتق', 'الشوكولاتة', 'النبيذ الأحمر', 'الأطعمة المعالجة (MSG)', 'الكافيين المفرط', 'تخطي الوجبات'],
            'workout' => ['مشي منتظم 30 دقيقة', 'يوغا واسترخاء', 'تمارين تنفس', 'تجنب التمارين العنيفة وقت النوبة', 'تأمل 10 دقائق'],
            'trackCols' => ['التاريخ','شدة الألم 1-10','المدة','المحفز','الدواء'],
        ],
        'en' => [
            'title' => 'Migraine & Headaches',
            'cause' => 'Multiple triggers: stress, poor sleep, aged cheese, chocolate, caffeine, hormonal changes, and dehydration.',
            'meals' => ['Oats + banana + adequate water', 'Chicken breast + rice + salad', 'Apple + almonds', 'Fish + potato + veggies', 'Yogurt + oats'],
            'forbidden' => ['Aged cheese', 'Chocolate', 'Red wine', 'Processed foods (MSG)', 'Excess caffeine', 'Skipping meals'],
            'workout' => ['Regular 30-min walk', 'Yoga & relaxation', 'Breathing exercises', 'Avoid intense workouts during attack', 'Meditation 10 min'],
            'trackCols' => ['Date','Pain 1-10','Duration','Trigger','Medication'],
        ],
    ],
    'arthritis' => [
        'ar' => [
            'title' => 'التهاب المفاصل',
            'cause' => 'تآكل الغضاريف (عظمي) أو هجوم مناعي (روماتويدي)، يتفاقم بالوزن الزائد، قلة الحركة، والأطعمة المسببة للالتهاب.',
            'meals' => ['شوفان + توت + جوز', 'سلمون + كينوا + بروكلي', 'كركم وزنجبيل بالماء', 'دجاج + خضار سوتيه', 'أناناس + لوز'],
            'forbidden' => ['السكر الأبيض', 'الأطعمة المقلية', 'اللحوم الحمراء المعالجة', 'الكحول', 'الدقيق الأبيض', 'الزيوت المهدرجة'],
            'workout' => ['سباحة 3 مرات أسبوعياً', 'دراجة ثابتة 20 دقيقة', 'تمارين مرونة لطيفة', 'يوغا للمفاصل', 'تجنب التمارين عالية التأثير'],
            'trackCols' => ['التاريخ','شدة الألم 1-10','التيبس الصباحي','نشاط','ملاحظات'],
        ],
        'en' => [
            'title' => 'Arthritis & Joint Pain',
            'cause' => 'Cartilage wear (osteo) or autoimmune attack (rheumatoid), worsened by excess weight, inactivity, and inflammatory foods.',
            'meals' => ['Oats + berries + walnuts', 'Salmon + quinoa + broccoli', 'Turmeric & ginger water', 'Chicken + sautéed veggies', 'Pineapple + almonds'],
            'forbidden' => ['White sugar', 'Fried foods', 'Processed red meat', 'Alcohol', 'White flour', 'Hydrogenated oils'],
            'workout' => ['Swim 3x / week', 'Stationary cycle 20 min', 'Gentle flexibility work', 'Joint-friendly yoga', 'Avoid high-impact exercise'],
            'trackCols' => ['Date','Pain 1-10','Morning stiffness','Activity','Notes'],
        ],
    ],
    'asthma' => [
        'ar' => [
            'title' => 'الربو وصحة الرئة',
            'cause' => 'فرط حساسية الشعب الهوائية لمحفزات: الغبار، الحبوب، التدخين، الرياضة، التوتر، أو عدوى تنفسية.',
            'meals' => ['شوفان + توت + بذور كتان', 'سمك + خضار ورقية + بطاطا حلوة', 'تفاحة + جوز', 'دجاج + كينوا + بروكلي', 'زبادي + عسل قليل'],
            'forbidden' => ['التدخين والتدخين السلبي', 'الكبريتات (نبيذ، فواكه مجففة)', 'الأطعمة شديدة المعالجة', 'الألبان (لبعض الحالات)', 'التعرض لمسببات الحساسية'],
            'workout' => ['مشي معتدل 20–30 دقيقة', 'سباحة (ممتازة للربو)', 'تمارين تنفس بوتيكو', 'يوغا واسترخاء', 'إحماء جيد قبل أي تمرين'],
            'trackCols' => ['التاريخ','نوبات','محفز','بخاخ','ملاحظات'],
        ],
        'en' => [
            'title' => 'Asthma & Lung Health',
            'cause' => 'Airway hyperreactivity to triggers: dust, pollen, smoke, exercise, stress, or respiratory infection.',
            'meals' => ['Oats + berries + flaxseed', 'Fish + leafy greens + sweet potato', 'Apple + walnuts', 'Chicken + quinoa + broccoli', 'Yogurt + a little honey'],
            'forbidden' => ['Smoking & secondhand smoke', 'Sulfites (wine, dried fruit)', 'Highly processed foods', 'Dairy (some cases)', 'Allergen exposure'],
            'workout' => ['Moderate walk 20–30 min', 'Swimming (excellent)', 'Buteyko breathing', 'Yoga & relaxation', 'Good warm-up before any exercise'],
            'trackCols' => ['Date','Attacks','Trigger','Inhaler','Notes'],
        ],
    ],
    'fatty_liver' => [
        'ar' => [
            'title' => 'الكبد الدهني',
            'cause' => 'تراكم الدهون في خلايا الكبد بسبب السمنة، السكر والفركتوز، مقاومة الإنسولين، الكحول، وقلة الحركة.',
            'meals' => ['شوفان + توت + قهوة سوداء', 'سمك + كينوا + خضار', 'مكسرات نيئة (حفنة)', 'دجاج + بطاطا حلوة + سلطة', 'تفاحة + لوز'],
            'forbidden' => ['السكر والفركتوز المضاف', 'الكحول كلياً', 'العصائر والمشروبات الغازية', 'الأطعمة المقلية', 'الدقيق الأبيض', 'اللحوم المصنعة'],
            'workout' => ['مشي يومي 45 دقيقة', 'تمارين مقاومة 3 مرات أسبوعياً', 'كارديو معتدل', 'دراجة 30 دقيقة', 'تجنب الجلوس الطويل'],
            'trackCols' => ['التاريخ','الوزن','ALT','AST','ملاحظات'],
        ],
        'en' => [
            'title' => 'Fatty Liver (NAFLD)',
            'cause' => 'Fat buildup in liver cells from obesity, sugar/fructose, insulin resistance, alcohol, and inactivity.',
            'meals' => ['Oats + berries + black coffee', 'Fish + quinoa + veggies', 'Raw nuts (handful)', 'Chicken + sweet potato + salad', 'Apple + almonds'],
            'forbidden' => ['Added sugar & fructose', 'Alcohol entirely', 'Juices & sodas', 'Fried foods', 'White flour', 'Processed meats'],
            'workout' => ['Daily 45-min walk', 'Resistance training 3x / week', 'Moderate cardio', '30-min cycling', 'Avoid prolonged sitting'],
            'trackCols' => ['Date','Weight','ALT','AST','Notes'],
        ],
    ],
];

// Build full guides structure (3 weeks built by repeating the meal pattern across 7 days)
$phGuides = [];
foreach ($phContent as $key => $byLang) {
    $cardMeta = null;
    foreach ($phCards as $c) { if ($c['key'] === $key) { $cardMeta = $c; break; } }
    $entry = ['icon' => $cardMeta['icon'] ?? '📋'];
    foreach (['ar','en'] as $lng) {
        $d = $byLang[$lng];
        $dayNames = $lng === 'ar' ? $phDayNamesAr : $phDayNamesEn;
        $meals = $d['meals'];
        $weeks = [];
        for ($w = 0; $w < 3; $w++) {
            $days = [];
            for ($i = 0; $i < 7; $i++) {
                $days[] = ['day' => $dayNames[$i], 'meal' => $meals[($w * 2 + $i) % count($meals)]];
            }
            $weeks[] = $days;
        }
        $entry[$lng] = [
            'title'     => $d['title'],
            'cause'     => $d['cause'],
            'weeks'     => $weeks,
            'forbidden' => $d['forbidden'],
            'workout'   => $d['workout'],
            'trackCols' => $d['trackCols'],
        ];
    }
    $phGuides[$key] = $entry;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1.0">
<title>Physical Health — Dawakum</title>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600;700&family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<link rel="stylesheet" href="shared.css">
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<style>
.ph-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:16px;margin-bottom:24px;}
.ph-stat{background:white;border-radius:var(--radius);border:1px solid var(--border);padding:18px;text-align:center;}
.ph-stat-icon{font-size:28px;margin-bottom:6px;}
.ph-stat-val{font-family:'Space Grotesk',sans-serif;font-size:24px;font-weight:700;color:var(--primary);}
.ph-stat-label{font-size:12px;color:var(--text-muted);margin-top:2px;}
.log-card{background:white;border-radius:var(--radius);border:1px solid var(--border);padding:28px;margin-bottom:24px;}
.log-card h3{font-family:'Space Grotesk',sans-serif;font-size:17px;font-weight:700;margin-bottom:4px;}
.log-card .sub{font-size:13px;color:var(--text-muted);margin-bottom:24px;}
.form-grid{display:grid;grid-template-columns:1fr 1fr 1fr;gap:14px;}
.form-group label{display:block;font-size:13px;font-weight:600;color:var(--text);margin-bottom:7px;}
.form-group input{width:100%;padding:11px 14px;border:1.5px solid var(--border);border-radius:10px;outline:none;font-family:'DM Sans',sans-serif;font-size:14px;transition:.2s;}
.form-group input:focus{border-color:var(--primary-light);box-shadow:0 0 0 3px rgba(0,180,216,.1);}
.save-btn{padding:12px 28px;border:none;border-radius:12px;background:linear-gradient(135deg,var(--primary-light),var(--secondary));color:white;font-weight:700;font-size:14px;cursor:pointer;font-family:'DM Sans',sans-serif;transition:.2s;margin-top:16px;}
.save-btn:hover{transform:translateY(-2px);box-shadow:0 6px 20px rgba(0,150,199,.3);}
.save-btn:disabled{opacity:.6;cursor:not-allowed;transform:none;}
.chart-card{background:white;border-radius:var(--radius);border:1px solid var(--border);padding:24px;margin-bottom:24px;}
.chart-card h3{font-family:'Space Grotesk',sans-serif;font-size:16px;font-weight:700;margin-bottom:16px;}
.chart-wrap{height:200px;}
.bmi-bar{height:10px;border-radius:5px;background:linear-gradient(to right,#3b82f6 25%,#22c55e 25% 50%,#f97316 50% 75%,#ef4444 75%);margin:10px 0;position:relative;}
.bmi-marker{position:absolute;width:3px;height:20px;background:#1a2744;border-radius:2px;top:-5px;transition:.4s;}
.bmi-labels{display:flex;justify-content:space-between;font-size:10px;color:var(--text-muted);}
.record-table table{width:100%;border-collapse:collapse;font-size:13px;}
.record-table th{text-align:left;padding:10px 12px;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.8px;color:var(--text-muted);border-bottom:1px solid var(--border);}
.record-table td{padding:10px 12px;border-bottom:1px solid var(--border);}
.record-table tr:last-child td{border:none;}
.toast{position:fixed;bottom:28px;right:28px;padding:12px 20px;background:var(--primary);color:white;border-radius:12px;font-size:13px;font-weight:600;z-index:9999;opacity:0;transform:translateY(10px);transition:.3s;pointer-events:none;}
.toast.show{opacity:1;transform:translateY(0);}
.today-banner{background:linear-gradient(135deg,rgba(0,180,216,.06),rgba(46,196,182,.04));border:1px solid rgba(0,180,216,.15);border-radius:12px;padding:14px 18px;font-size:13px;color:var(--primary);font-weight:600;display:flex;align-items:center;gap:10px;margin-bottom:16px;}

/* Health condition cards — 3D / glass / premium */
.guide-section{margin-bottom:32px;}
.guide-header{display:flex;justify-content:space-between;align-items:center;margin-bottom:22px;flex-wrap:wrap;gap:12px;}
.guide-title{font-family:'Space Grotesk',sans-serif;font-size:1.125rem;font-weight:700;display:flex;align-items:center;gap:10px;}
.guide-lang-switch{display:flex;background:var(--surface2);border:1.5px solid var(--border);border-radius:20px;padding:3px;gap:2px;}
.guide-lang-btn{border:none;background:transparent;padding:6px 14px;border-radius:16px;font-size:12px;font-weight:700;cursor:pointer;color:var(--text-muted);transition:0.2s;}
.guide-lang-btn.active{background:white;color:var(--primary);box-shadow:var(--shadow-sm);}

.guide-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(290px,1fr));gap:26px;perspective:1400px;}

/* base card — kept selectors that JS/markup rely on */
button.guide-card,.guide-card{
    width:100%;
    position:relative;
    display:flex;flex-direction:column;
    min-height:296px;
    padding:30px 26px 24px;
    border:1px solid rgba(255,255,255,0.7);
    border-radius:calc(var(--radius) + 6px);
    background:
        radial-gradient(120% 80% at 0% 0%, rgba(255,255,255,0.95), rgba(255,255,255,0.78) 55%, rgba(255,255,255,0.65) 100%);
    backdrop-filter:blur(14px);
    -webkit-backdrop-filter:blur(14px);
    cursor:pointer;overflow:hidden;
    text-align:start;font-family:inherit;font-size:inherit;color:inherit;
    appearance:none;-webkit-appearance:none;
    transform-style:preserve-3d;
    transform:perspective(1200px) rotateX(0) rotateY(0) translateZ(0);
    transition:transform .45s cubic-bezier(.2,.7,.2,1.2), box-shadow .35s ease, border-color .3s;
    box-shadow:
        0 1px 0 rgba(255,255,255,0.9) inset,
        0 12px 28px -16px rgba(15,32,80,0.18),
        0 4px 10px -6px rgba(15,32,80,0.10);
    z-index:1;
}
button.guide-card:focus-visible{outline:2px solid var(--primary-light);outline-offset:4px;}

/* top accent bar — gradient per card (color preserved via --gradient) */
.guide-card::before{
    content:'';position:absolute;top:0;left:0;right:0;height:6px;
    background:var(--gradient);
    border-top-left-radius:inherit;border-top-right-radius:inherit;
    opacity:.95;
}

/* halo & glow removed per request */
.guide-card-glow{display:none;}

/* shine sweep (kept selector) */
.guide-card-shine{
    position:absolute;top:-50%;left:-50%;width:200%;height:200%;
    background:linear-gradient(105deg,transparent 40%,rgba(255,255,255,0.45) 50%,transparent 60%);
    transform:translateX(-100%) rotate(25deg);
    transition:transform .9s ease;pointer-events:none;z-index:2;
}
.guide-card:hover .guide-card-shine{transform:translateX(100%) rotate(25deg);}

.guide-card-icon,.guide-card-title,.guide-card-desc,.guide-card-tags,.guide-card-action,.guide-card-action i{pointer-events:none;position:relative;z-index:3;}

/* floating 3D icon orb with card gradient */
.guide-card-icon{
    font-size:32px;margin-bottom:16px;
    width:68px;height:68px;border-radius:20px;
    background:var(--gradient);
    color:#fff;
    display:flex;align-items:center;justify-content:center;
    transform:translateZ(40px);
    box-shadow:
        0 10px 22px -8px rgba(15,32,80,0.35),
        inset 0 2px 0 rgba(255,255,255,0.55),
        inset 0 -6px 12px rgba(0,0,0,0.12);
    transition:transform .5s cubic-bezier(.2,.7,.2,1.2);
    text-shadow:0 2px 6px rgba(0,0,0,0.18);
}
.guide-card:hover .guide-card-icon{transform:translateZ(60px) rotate(-6deg) scale(1.06);}

.guide-card-title{font-family:'Space Grotesk',sans-serif;font-size:17px;font-weight:700;margin-bottom:8px;color:var(--text);letter-spacing:-.01em;transform:translateZ(24px);}
.guide-card-desc{font-size:12.5px;color:var(--text-muted);line-height:1.6;flex-grow:1;margin-bottom:16px;transform:translateZ(14px);}

.guide-card-tags{display:flex;flex-wrap:wrap;gap:6px;margin-bottom:16px;transform:translateZ(18px);}
.guide-tag{
    font-size:10px;font-weight:700;padding:5px 11px;border-radius:20px;
    background:rgba(255,255,255,0.7);
    color:var(--primary);
    border:1px solid var(--border);
    backdrop-filter:blur(6px);
    box-shadow:0 2px 6px -3px rgba(15,32,80,0.18);
}

.guide-card-action{
    font-size:12.5px;font-weight:700;color:#fff;
    display:inline-flex;align-items:center;gap:8px;
    margin-top:auto;padding:9px 16px;border-radius:14px;
    background:var(--gradient);
    align-self:flex-start;
    box-shadow:0 8px 18px -8px rgba(15,32,80,0.45), inset 0 1px 0 rgba(255,255,255,0.4);
    transform:translateZ(30px);
    transition:transform .3s ease, box-shadow .3s ease;
}
.guide-card:hover .guide-card-action{transform:translateZ(46px) translateY(-2px);box-shadow:0 14px 26px -10px rgba(15,32,80,0.55), inset 0 1px 0 rgba(255,255,255,0.5);}
.guide-card-action i{transition:transform 0.25s;}
.guide-card:hover .guide-card-action i{transform:translateX(5px);}
html[dir="rtl"] .guide-card-action i{transform:scaleX(-1);}
html[dir="rtl"] .guide-card:hover .guide-card-action i{transform:scaleX(-1) translateX(5px);}

@media (prefers-reduced-motion: reduce){
    button.guide-card,.guide-card{transition:none;transform:none !important;}
    .guide-card-icon,.guide-card-action,.guide-card-title,.guide-card-desc,.guide-card-tags{transform:none !important;}
}

.vitals-section{margin-top:32px;}
.vitals-details{background:white;border-radius:var(--radius);border:1px solid var(--border);overflow:hidden;box-shadow:var(--shadow-sm);}
.vitals-details summary{padding:18px 24px;cursor:pointer;font-family:'Space Grotesk',sans-serif;font-size:15px;font-weight:700;color:var(--text);list-style:none;display:flex;align-items:center;justify-content:space-between;gap:12px;background:var(--surface2);}
.vitals-details summary::-webkit-details-marker{display:none;}
.vitals-details summary::after{content:'▼';font-size:11px;color:var(--primary);transition:transform .25s;}
.vitals-details[open] summary::after{transform:rotate(180deg);}
.vitals-details-inner{padding:0 24px 24px;}
.vitals-section-title{display:none;}

/* Modal Overlay & Container */
.modal-overlay{position:fixed;inset:0;background:rgba(26, 39, 68, 0.4);backdrop-filter:blur(6px);z-index:9999;display:none;align-items:center;justify-content:center;opacity:0;transition:opacity 0.3s ease;padding:16px;pointer-events:none;}
.modal-overlay.show{display:flex;opacity:1;pointer-events:auto;}
.guide-modal{background:white;border-radius:var(--radius);border:1px solid var(--border);width:100%;max-width:920px;max-height:90vh;display:flex;flex-direction:column;box-shadow:var(--shadow-lg);animation:modalIn 0.35s cubic-bezier(0.34, 1.56, 0.64, 1);overflow:hidden;}
@keyframes modalIn{from{transform:translateY(24px) scale(0.96);opacity:0;}to{transform:translateY(0) scale(1);opacity:1;}}
.guide-modal-header{padding:20px 24px;border-bottom:1px solid var(--border);display:flex;align-items:center;justify-content:space-between;background:var(--surface2);position:relative;}
.guide-modal-title-area{display:flex;align-items:center;gap:12px;}
.guide-modal-icon{font-size:24px;width:40px;height:40px;border-radius:10px;background:white;display:flex;align-items:center;justify-content:center;box-shadow:var(--shadow-sm);}
.guide-modal-title{font-family:'Space Grotesk',sans-serif;font-size:17px;font-weight:700;color:var(--text);}
.guide-modal-close{background:none;border:none;font-size:18px;color:var(--text-muted);cursor:pointer;padding:6px;border-radius:8px;transition:0.2s;display:flex;align-items:center;justify-content:center;}
.guide-modal-close:hover{background:rgba(239, 68, 68, 0.08);color:#ef4444;}
.guide-modal-body{padding:24px;overflow-y:auto;flex:1;}

/* Modal Navigation Tabs */
.guide-tabs{display:flex;border-bottom:2px solid var(--border);margin-bottom:20px;gap:4px;overflow-x:auto;flex-wrap:nowrap;padding-bottom:2px;}
.guide-tabs::-webkit-scrollbar{height:4px;}
.guide-tab-btn{border:none;background:transparent;padding:10px 14px;font-size:12px;font-weight:700;cursor:pointer;color:var(--text-muted);position:relative;transition:0.2s;font-family:inherit;white-space:nowrap;flex-shrink:0;}
.guide-tab-btn.active{color:var(--primary);}
.guide-tab-btn.active::after{content:'';position:absolute;bottom:-2px;left:0;width:100%;height:2px;background:var(--primary);border-radius:2px;}
.guide-tab-pane{display:none;}
.guide-tab-pane.active{display:block;}
.cause-box{padding:18px 20px;background:linear-gradient(135deg,rgba(0,180,216,.06),rgba(46,196,182,.04));border:1px solid rgba(0,150,199,.15);border-radius:12px;font-size:14px;line-height:1.7;color:var(--text);}
.cause-box strong{color:var(--primary);display:block;margin-bottom:8px;font-size:13px;}
.forbidden-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:10px;}
.forbidden-item{display:flex;align-items:flex-start;gap:10px;padding:12px 14px;background:rgba(239,68,68,.04);border:1px solid rgba(239,68,68,.12);border-radius:12px;font-size:13px;line-height:1.5;}
.forbidden-item i{color:#ef4444;margin-top:2px;flex-shrink:0;}
.week-badge{display:inline-block;padding:4px 12px;background:var(--surface2);border-radius:20px;font-size:11px;font-weight:700;color:var(--primary);margin-bottom:12px;}
.track-table{width:100%;border-collapse:collapse;font-size:12px;}
.track-table th{background:var(--surface2);padding:10px 8px;font-size:10px;font-weight:700;text-transform:uppercase;color:var(--text-muted);border-bottom:2px solid var(--border);}
.track-table td{padding:8px;border-bottom:1px solid var(--border);}
.track-table input,.track-table select{width:100%;padding:6px 8px;border:1.5px solid var(--border);border-radius:8px;font-size:12px;font-family:inherit;}
.track-actions{display:flex;gap:10px;margin-top:14px;flex-wrap:wrap;}
.track-btn{padding:8px 16px;border:none;border-radius:10px;font-size:12px;font-weight:700;cursor:pointer;font-family:inherit;transition:.2s;}
.track-btn-primary{background:linear-gradient(135deg,var(--primary-light),var(--secondary));color:white;}
.track-btn-ghost{background:var(--surface2);color:var(--text-muted);border:1px solid var(--border);}

/* Weekly Schedule table & lists */
.diet-table-wrap{overflow-x:auto;}
.diet-table{width:100%;border-collapse:collapse;margin-top:8px;}
.diet-table th{background:var(--surface2);font-weight:700;font-size:11px;color:var(--text-muted);text-transform:uppercase;letter-spacing:0.8px;padding:12px 16px;text-align:left;border-bottom:2px solid var(--border);}
html[dir="rtl"] .diet-table th{text-align:right;}
.diet-table td{padding:14px 16px;border-bottom:1px solid var(--border);font-size:13px;line-height:1.6;color:var(--text);vertical-align:top;}
.diet-table tr:hover td{background:rgba(0, 150, 199, 0.015);}
.diet-day-col{font-weight:700;color:var(--primary);width:110px;}
.meal-block{margin-bottom:6px;}
.meal-block strong{font-weight:600;color:var(--primary);}

.workout-list, .advice-list{list-style:none;padding:0;}
.workout-item, .advice-item{display:flex;gap:12px;padding:12px 16px;background:var(--surface2);border-radius:12px;margin-bottom:10px;border:1px solid var(--border);font-size:13px;line-height:1.6;}
.workout-item i, .advice-item i{color:var(--primary);font-size:14px;margin-top:3px;}
</style>
</head>
<body>
<div id="pageTransition"></div>
<div class="toast" id="toast"></div>
<div class="layout">
    <?php include 'sidebar.php'; ?>
    <div class="main">
        <header class="topnav">
            <div class="topnav-search">
                <i class="fa-solid fa-heart-pulse" style="color:var(--primary)"></i>
                <input type="text" placeholder="Physical Health Tracker" readonly style="cursor:default">
            </div>
            <div class="topnav-right">
                <a href="ai_assistant.php" class="icon-btn" data-link title="Ask AI"><i class="fa-solid fa-robot"></i></a>
            </div>
        </header>

        <div class="page-content">
            <div class="page-title" data-i18n="page_physical">❤️ Physical Health</div>
            <div class="page-subtitle" id="pageSubtitle">برامج صحية لكل حالة — سبب، غذاء 3 أسابيع، ممنوعات، تمارين، ومتابعة</div>

            <!-- Health condition cards -->
            <div class="guide-section">
                <div class="guide-header">
                    <div class="guide-title">
                        <span style="font-size: 22px;">🥗</span>
                        <span id="sectionTitle">البرامج الصحية للحالات المرضية</span>
                    </div>
                    <div class="guide-lang-switch">
                        <button type="button" class="guide-lang-btn active" id="btnAr" onclick="setGuideLang('ar')">عربي</button>
                        <button type="button" class="guide-lang-btn" id="btnEn" onclick="setGuideLang('en')">EN</button>
                    </div>
                </div>

                <div class="guide-grid" id="guideGrid">
                    <?php foreach ($phCards as $card): ?>
                    <button type="button" class="guide-card ph-card" style="--gradient:<?= e($card['gradient']) ?>"
                         data-key="<?= e($card['key']) ?>"
                         aria-label="<?= e($card['title_ar']) ?>">
                        <div class="guide-card-glow"></div>
                        <div class="guide-card-shine"></div>
                        <div class="guide-card-icon"><?= $card['icon'] ?></div>
                        <div class="guide-card-title ph-card-title"
                             data-ar="<?= e($card['title_ar']) ?>"
                             data-en="<?= e($card['title_en']) ?>"><?= e($card['title_ar']) ?></div>
                        <div class="guide-card-desc ph-card-desc"
                             data-ar="<?= e($card['desc_ar']) ?>"
                             data-en="<?= e($card['desc_en']) ?>"><?= e($card['desc_ar']) ?></div>
                        <div class="guide-card-tags ph-card-tags">
                            <span class="guide-tag ph-tag" data-ar="3 أسابيع" data-en="3 weeks">3 أسابيع</span>
                            <span class="guide-tag ph-tag" data-ar="ممنوعات" data-en="Forbidden">ممنوعات</span>
                            <span class="guide-tag ph-tag" data-ar="تمارين" data-en="Workouts">تمارين</span>
                            <span class="guide-tag ph-tag" data-ar="متابعة" data-en="Tracking">متابعة</span>
                        </div>
                        <div class="guide-card-action">
                            <span class="ph-card-action"
                                  data-ar="<?= e($card['action_ar']) ?>"
                                  data-en="<?= e($card['action_en']) ?>"><?= e($card['action_ar']) ?></span>
                            <i class="fa-solid fa-arrow-right"></i>
                        </div>
                    </button>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Detail Modal -->
            <div id="guideModalOverlay" class="modal-overlay" onclick="closeGuideModal(event)">
                <div class="guide-modal" onclick="event.stopPropagation()">
                    <div class="guide-modal-header">
                        <div class="guide-modal-title-area">
                            <div class="guide-modal-icon" id="modalIcon">🥗</div>
                            <div class="guide-modal-title" id="modalTitle">Diet Plan</div>
                        </div>
                        <button type="button" class="guide-modal-close" onclick="closeGuideModal(event)">✕</button>
                    </div>
                    <div class="guide-modal-body">
                        <div class="guide-tabs" id="guideTabs"></div>

                        <div id="tabPaneCause" class="guide-tab-pane active">
                            <div class="cause-box" id="causeBox"></div>
                        </div>
                        <div id="tabPaneWeek1" class="guide-tab-pane">
                            <span class="week-badge" id="weekBadge1"></span>
                            <div class="diet-table-wrap"><table class="diet-table"><thead><tr><th id="thDay">اليوم</th><th id="thDiet">الوجبات</th></tr></thead><tbody id="dietWeek1"></tbody></table></div>
                        </div>
                        <div id="tabPaneWeek2" class="guide-tab-pane">
                            <span class="week-badge" id="weekBadge2"></span>
                            <div class="diet-table-wrap"><table class="diet-table"><thead><tr><th class="thDayClone">اليوم</th><th class="thDietClone">الوجبات</th></tr></thead><tbody id="dietWeek2"></tbody></table></div>
                        </div>
                        <div id="tabPaneWeek3" class="guide-tab-pane">
                            <span class="week-badge" id="weekBadge3"></span>
                            <div class="diet-table-wrap"><table class="diet-table"><thead><tr><th class="thDayClone">اليوم</th><th class="thDietClone">الوجبات</th></tr></thead><tbody id="dietWeek3"></tbody></table></div>
                        </div>
                        <div id="tabPaneForbidden" class="guide-tab-pane">
                            <div class="forbidden-grid" id="forbiddenGrid"></div>
                        </div>
                        <div id="tabPaneWorkout" class="guide-tab-pane">
                            <ul class="workout-list" id="workoutList"></ul>
                        </div>
                        <div id="tabPaneTrack" class="guide-tab-pane">
                            <p style="font-size:13px;color:var(--text-muted);margin-bottom:14px" id="trackHint"></p>
                            <div class="diet-table-wrap">
                                <table class="track-table">
                                    <thead><tr id="trackHead"></tr></thead>
                                    <tbody id="trackBody"></tbody>
                                </table>
                            </div>
                            <div class="track-actions">
                                <button type="button" class="track-btn track-btn-primary" id="trackAddRow" onclick="addTrackRow()"></button>
                                <button type="button" class="track-btn track-btn-ghost" id="trackSaveBtn" onclick="saveTrackData()"></button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="vitals-section">
            <details class="vitals-details">
                <summary><span><i class="fa-solid fa-chart-line" style="color:var(--primary);margin-right:8px"></i> <span id="vitalsSectionTitle">تسجيل العلامات الحيوية (اختياري)</span></span></summary>
                <div class="vitals-details-inner">
            <div class="log-card" style="margin-bottom:16px;border:none;box-shadow:none;padding:20px 0 0">
                <h3>📋 Log Today's Vitals</h3>
                <div class="sub"><?= $today ? 'Today\'s record exists — update below to overwrite' : 'Enter your measurements for today, ' . date('F j, Y') ?></div>

                <?php if ($today): ?>
                <div class="today-banner">
                    <i class="fa-solid fa-circle-check"></i>
                    Today: <?= $today['weight_kg'] ? ($imperial ? round((float)$today['weight_kg']*2.20462,1).' lbs' : $today['weight_kg'].' kg') : '—' ?> · BMI <?= $today['bmi'] ?? '—' ?> · BP <?= ($today['systolic_bp'] ? $today['systolic_bp'].'/'.$today['diastolic_bp'].' mmHg' : '—') ?> · HR <?= $today['heart_rate'] ?? '—' ?> bpm
                </div>
                <?php endif; ?>

                <div class="form-grid">
                    <div class="form-group"><label><?= e($weightLabel) ?></label><input type="number" id="weight" step="0.1" placeholder="<?= $imperial ? 'e.g. 165' : 'e.g. 75.5' ?>" value="<?= e($wDisplay) ?>"></div>
                    <div class="form-group"><label><?= e($heightLabel) ?></label><input type="number" id="height" step="0.1" placeholder="<?= $imperial ? 'e.g. 69' : 'e.g. 175' ?>" value="<?= e($hDisplay) ?>"></div>
                    <div class="form-group"><label>Systolic BP (mmHg)</label><input type="number" id="sysbt" placeholder="e.g. 120" value="<?= $today['systolic_bp'] ?? '' ?>"></div>
                    <div class="form-group"><label>Diastolic BP (mmHg)</label><input type="number" id="diabp" placeholder="e.g. 80" value="<?= $today['diastolic_bp'] ?? '' ?>"></div>
                    <div class="form-group"><label>Heart Rate (bpm)</label><input type="number" id="hr" placeholder="e.g. 72" value="<?= $today['heart_rate'] ?? '' ?>"></div>
                    <div class="form-group"><label>Blood Sugar (mg/dL)</label><input type="number" id="sugar" step="0.1" placeholder="e.g. 95" value="<?= $today['blood_sugar'] ?? '' ?>"></div>
                </div>
                <div class="form-group" style="margin-top:4px"><label>Notes</label><input type="text" id="notes" placeholder="Any notes…" value="<?= e($today['notes'] ?? '') ?>"></div>

                <!-- Live BMI calculator -->
                <div id="bmiPreview" style="display:none;margin-top:12px;padding:12px 16px;background:var(--surface2);border-radius:10px;font-size:13px;font-weight:600;color:var(--text)">
                    Calculated BMI: <span id="bmiCalc" style="color:var(--primary)"></span>
                </div>

                <button class="save-btn" id="saveBtn" onclick="saveVitals()">
                    <i class="fa-solid fa-cloud-arrow-up" style="margin-right:8px"></i>
                    <?= $today ? 'Update Record' : 'Save Today\'s Vitals' ?>
                </button>
            </div>

            <!-- Trends chart -->
            <div class="chart-card">
                <h3>📈 7-Day Vitals Trends</h3>
                <div class="chart-wrap"><canvas id="vitalsChart"></canvas></div>
            </div>

            <!-- History table -->
            <?php if (!empty($records)): ?>
            <div class="log-card record-table">
                <h3>📅 Recent Records</h3>
                <table>
                    <thead><tr><th>Date</th><th>Weight</th><th>BMI</th><th>BP</th><th>Heart Rate</th><th>Sugar</th></tr></thead>
                    <tbody>
                    <?php foreach (array_reverse($records) as $r): ?>
                    <tr>
                        <td><?= date('M j', strtotime($r['record_date'])) ?></td>
                        <td><?= $r['weight_kg'] ? ($imperial ? number_format((float)$r['weight_kg']*2.20462,1).' lbs' : $r['weight_kg'].' kg') : '—' ?></td>
                        <td><?= $r['bmi'] ?? '—' ?></td>
                        <td><?= $r['systolic_bp'] ? $r['systolic_bp'].'/'.$r['diastolic_bp'] : '—' ?></td>
                        <td><?= $r['heart_rate'] ? $r['heart_rate'].' bpm' : '—' ?></td>
                        <td><?= $r['blood_sugar'] ? $r['blood_sugar'].' mg/dL' : '—' ?></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
                </div>
            </details>
            </div>

        </div>
    </div>
</div>

<?php $phGuidesJsPath = __DIR__ . '/assets/physical-guides-data.js'; ?>
<script>
<?php if (is_readable($phGuidesJsPath)) { readfile($phGuidesJsPath); } ?>
</script>
<script>
const IMPERIAL = <?= $imperial ? 'true' : 'false' ?>;
// Inline fallback so the modal always has content even if the external guides file is missing
window.PHYSICAL_GUIDES = Object.assign({}, <?= json_encode($phGuides, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>, window.PHYSICAL_GUIDES || {});
const guidesData = window.PHYSICAL_GUIDES;
const GUIDE_KEYS = ['obesity','diabetes','hypertension','cholesterol','anemia','reflux','osteoporosis','thyroid','migraine','arthritis','asthma','fatty_liver'];
let currentGuideLang = 'ar';
let activeGuideKey = 'obesity';

const UI_LABELS = {
    ar: {
        section: 'البرامج الصحية للحالات المرضية',
        subtitle: 'برامج صحية لكل حالة — سبب، غذاء 3 أسابيع، ممنوعات، تمارين، ومتابعة',
        vitals: 'تسجيل العلامات الحيوية (اختياري)',
        tags: ['3 أسابيع','ممنوعات','تمارين','متابعة'],
        tabs: { cause:'السبب', w1:'الأسبوع 1', w2:'الأسبوع 2', w3:'الأسبوع 3', forbidden:'ممنوعات', workout:'تمارين', track:'متابعة' },
        causeLbl: 'أسباب الحالة وعوامل الخطر:',
        week1: 'الأسبوع الأول', week2: 'الأسبوع الثاني', week3: 'الأسبوع الثالث',
        thDay: 'اليوم', thDiet: 'الوجبات',
        trackHint: 'سجّل قياساتك يومياً — تُحفظ محلياً في متصفحك.',
        trackAdd: '+ إضافة صف', trackSave: 'حفظ المتابعة'
    },
    en: {
        section: 'Health Programs by Condition',
        subtitle: 'Programs per condition — cause, 3-week diet, forbidden, exercise, tracking',
        vitals: 'Log Your Vitals (optional)',
        tags: ['3 weeks','Forbidden','Workouts','Tracking'],
        tabs: { cause:'Cause', w1:'Week 1', w2:'Week 2', w3:'Week 3', forbidden:'Forbidden', workout:'Exercise', track:'Tracking' },
        causeLbl: 'Causes & risk factors:',
        week1: 'Week 1', week2: 'Week 2', week3: 'Week 3',
        thDay: 'Day', thDiet: 'Meals',
        trackHint: 'Log daily — saved locally in your browser.',
        trackAdd: '+ Add row', trackSave: 'Save tracking'
    }
};

function renderGuideCards() {
    const lang = currentGuideLang;
    document.querySelectorAll('.ph-card-title').forEach(el => {
        el.textContent = el.dataset[lang] || el.textContent;
    });
    document.querySelectorAll('.ph-card-desc').forEach(el => {
        el.textContent = el.dataset[lang] || el.textContent;
    });
    document.querySelectorAll('.ph-card-action').forEach(el => {
        el.textContent = el.dataset[lang] || el.textContent;
    });
    document.querySelectorAll('.ph-tag').forEach(el => {
        el.textContent = el.dataset[lang] || el.textContent;
    });
}

function buildGuideTabs() {
    const tabsEl = document.getElementById('guideTabs');
    if (!tabsEl) return;
    const L = UI_LABELS[currentGuideLang].tabs;
    const tabs = [
        ['cause', L.cause], ['week1', L.w1], ['week2', L.w2], ['week3', L.w3],
        ['forbidden', L.forbidden], ['workout', L.workout], ['track', L.track]
    ];
    tabsEl.innerHTML = tabs.map(([id, lbl], i) =>
        `<button type="button" class="guide-tab-btn${i===0?' active':''}" data-tab="${id}" onclick="setGuideTab('${id}')">${lbl}</button>`
    ).join('');
}

function fillDietWeek(tbodyId, days) {
    const tb = document.getElementById(tbodyId);
    if (!tb || !Array.isArray(days)) return;
    tb.innerHTML = '';
    days.forEach(d => {
        const tr = document.createElement('tr');
        tr.innerHTML = `<td class="diet-day-col">${d.day}</td><td>${d.meal}</td>`;
        tb.appendChild(tr);
    });
}

function loadTrackData(key) {
    try { return JSON.parse(localStorage.getItem('dawakum_track_' + key) || '[]'); }
    catch(e) { return []; }
}

function renderTrackTable(key) {
    const item = guidesData[key];
    if (!item || !item[currentGuideLang]) return;
    const d = item[currentGuideLang];
    const cols = d.trackCols;
    const head = document.getElementById('trackHead');
    head.innerHTML = cols.map(c => `<th>${c}</th>`).join('');
    const rows = loadTrackData(key);
    const body = document.getElementById('trackBody');
    body.innerHTML = '';
    const n = Math.max(rows.length, 5);
    for (let i = 0; i < n; i++) {
        const row = rows[i] || {};
        const tr = document.createElement('tr');
        tr.innerHTML = cols.map((_, ci) => {
            const val = row[ci] != null ? row[ci] : '';
            if (ci === cols.length - 1) return `<td><input type="text" data-ci="${ci}" value="${val}"></td>`;
            return `<td><input type="text" data-ci="${ci}" value="${val}"></td>`;
        }).join('');
        body.appendChild(tr);
    }
}

function addTrackRow() {
    const d = guidesData[activeGuideKey][currentGuideLang];
    const tr = document.createElement('tr');
    tr.innerHTML = d.trackCols.map((_, ci) => `<td><input type="text" data-ci="${ci}"></td>`).join('');
    document.getElementById('trackBody').appendChild(tr);
}

function saveTrackData() {
    const d = guidesData[activeGuideKey][currentGuideLang];
    const rows = [];
    document.querySelectorAll('#trackBody tr').forEach(tr => {
        const row = [];
        let hasVal = false;
        tr.querySelectorAll('input').forEach(inp => {
            row.push(inp.value);
            if (inp.value.trim()) hasVal = true;
        });
        if (hasVal) rows.push(row);
    });
    localStorage.setItem('dawakum_track_' + activeGuideKey, JSON.stringify(rows));
    showToast(currentGuideLang === 'ar' ? '✅ تم حفظ جدول المتابعة' : '✅ Tracking saved');
}

function setGuideLang(lang) {
    if (!UI_LABELS[lang]) lang = 'ar';
    currentGuideLang = lang;
    const btnAr = document.getElementById('btnAr');
    const btnEn = document.getElementById('btnEn');
    if (btnAr) btnAr.classList.toggle('active', lang === 'ar');
    if (btnEn) btnEn.classList.toggle('active', lang === 'en');
    const L = UI_LABELS[lang];
    const setText = (id, text) => { const el = document.getElementById(id); if (el) el.textContent = text; };
    setText('sectionTitle', L.section);
    setText('pageSubtitle', L.subtitle);
    setText('vitalsSectionTitle', L.vitals);
    setText('thDay', L.thDay);
    document.querySelectorAll('.thDayClone').forEach(el => { el.textContent = L.thDay; });
    document.querySelectorAll('.thDietClone').forEach(el => { el.textContent = L.thDiet; });
    setText('trackHint', L.trackHint);
    setText('trackAddRow', L.trackAdd);
    setText('trackSaveBtn', L.trackSave);
    renderGuideCards();
    buildGuideTabs();
    const overlay = document.getElementById('guideModalOverlay');
    if (overlay && overlay.classList.contains('show')) openGuideModal(activeGuideKey);
}

function openGuideModal(key) {
    if (!key) return;
    activeGuideKey = key;
    const data = window.PHYSICAL_GUIDES || guidesData || {};
    const item = data[key];
    if (!item) {
        showToast(currentGuideLang === 'ar' ? 'تعذّر تحميل بيانات البرنامج' : 'Could not load program data');
        return;
    }
    const d = item[currentGuideLang] || item.ar || item.en;
    if (!d || !Array.isArray(d.weeks)) {
        showToast(currentGuideLang === 'ar' ? 'بيانات البرنامج غير متوفرة' : 'Program data unavailable');
        return;
    }
    try {
        const L = UI_LABELS[currentGuideLang];
        document.getElementById('modalIcon').textContent = item.icon || '📋';
        document.getElementById('modalTitle').textContent = d.title || key;
        document.getElementById('causeBox').innerHTML = `<strong>${L.causeLbl}</strong>${d.cause || ''}`;
        document.getElementById('weekBadge1').textContent = L.week1;
        document.getElementById('weekBadge2').textContent = L.week2;
        document.getElementById('weekBadge3').textContent = L.week3;
        fillDietWeek('dietWeek1', d.weeks[0]);
        fillDietWeek('dietWeek2', d.weeks[1]);
        fillDietWeek('dietWeek3', d.weeks[2]);
        document.getElementById('forbiddenGrid').innerHTML = (d.forbidden || []).map(f =>
            `<div class="forbidden-item"><i class="fa-solid fa-ban"></i><span>${f}</span></div>`
        ).join('');
        document.getElementById('workoutList').innerHTML = (d.workout || []).map(w =>
            `<li class="workout-item"><i class="fa-solid fa-dumbbell"></i><span>${w}</span></li>`
        ).join('');
        renderTrackTable(key);
        const overlay = document.getElementById('guideModalOverlay');
        if (!overlay) return;
        overlay.style.display = 'flex';
        requestAnimationFrame(function () { overlay.classList.add('show'); });
        setGuideTab('cause');
    } catch (err) {
        console.error('openGuideModal', err);
        showToast(currentGuideLang === 'ar' ? 'خطأ في فتح البرنامج' : 'Error opening program');
    }
}

function closeGuideModal(e) {
    if (e && e.target !== document.getElementById('guideModalOverlay') && !e.target.closest('.guide-modal-close')) return;
    const overlay = document.getElementById('guideModalOverlay');
    overlay.classList.remove('show');
    setTimeout(() => overlay.style.display = 'none', 300);
}

function setGuideTab(tabName) {
    const map = { cause:'Cause', week1:'Week1', week2:'Week2', week3:'Week3', forbidden:'Forbidden', workout:'Workout', track:'Track' };
    const suffix = map[tabName] || 'Cause';
    document.querySelectorAll('.guide-tab-btn').forEach(btn => {
        btn.classList.toggle('active', btn.dataset.tab === tabName);
    });
    ['Cause','Week1','Week2','Week3','Forbidden','Workout','Track'].forEach(s => {
        const el = document.getElementById('tabPane' + s);
        if (el) el.classList.toggle('active', s === suffix);
    });
}


function bindGuideCards() {
    const reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    document.querySelectorAll('.ph-card').forEach(function (btn) {
        if (btn.dataset.phBound === '1') return;
        btn.dataset.phBound = '1';
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            e.stopPropagation();
            openGuideModal(this.dataset.key);
        });
        if (reduceMotion) return;
        // 3D tilt on pointer move
        btn.addEventListener('pointermove', function (ev) {
            const r = btn.getBoundingClientRect();
            const x = (ev.clientX - r.left) / r.width;
            const y = (ev.clientY - r.top) / r.height;
            const rx = (0.5 - y) * 10;   // rotateX
            const ry = (x - 0.5) * 12;   // rotateY
            btn.style.transform = `perspective(1200px) rotateX(${rx}deg) rotateY(${ry}deg) translateZ(0)`;
        });
        btn.addEventListener('pointerleave', function () {
            btn.style.transform = 'perspective(1200px) rotateX(0) rotateY(0) translateZ(0)';
        });
    });
}

function getPreferredGuideLang() {
    if (window.DawakumI18n && typeof DawakumI18n.getLang === 'function') {
        const ui = DawakumI18n.getLang();
        if (ui === 'en' || ui === 'ar') return ui;
    }
    try {
        const stored = localStorage.getItem('dawakum_lang');
        if (stored === 'en' || stored === 'ar') return stored;
    } catch (e) {}
    return document.documentElement.getAttribute('lang') === 'en' ? 'en' : 'ar';
}

function initPhysicalHealthPage() {
    bindGuideCards();
    setGuideLang(getPreferredGuideLang());
}

function initVitalsChart() {
    const canvas = document.getElementById('vitalsChart');
    if (!canvas || typeof Chart === 'undefined') return;
    try {
        new Chart(canvas, {
            type: 'line',
            data: {
                labels: <?= json_encode($chartDays) ?>,
                datasets: [
                    { label: <?= json_encode($weightChartLabel) ?>, data: <?= json_encode($chartWeight) ?>,
                      borderColor:'#2ec4b6', backgroundColor:'rgba(46,196,182,.08)', tension:.4, fill:true, spanGaps:true, pointRadius:3, yAxisID:'y1' },
                    { label: 'Systolic BP', data: <?= json_encode($chartBP) ?>,
                      borderColor:'#0096c7', backgroundColor:'rgba(0,150,199,.08)', tension:.4, fill:true, spanGaps:true, pointRadius:4, yAxisID:'y' },
                    { label: 'Heart Rate',  data: <?= json_encode($chartHR) ?>,
                      borderColor:'#ef4444', backgroundColor:'rgba(239,68,68,.05)', tension:.4, fill:true, spanGaps:true, pointRadius:4, borderDash:[4,3], yAxisID:'y' },
                ]
            },
            options: {
                responsive:true, maintainAspectRatio:false,
                plugins:{ legend:{ position:'top', labels:{ font:{family:'DM Sans'} } } },
                scales:{
                    y:{ type:'linear', position:'left', min:40, max:200, grid:{color:'rgba(0,0,0,.04)'}, ticks:{font:{family:'DM Sans'}} },
                    y1:{ type:'linear', position:'right', grid:{drawOnChartArea:false}, ticks:{font:{family:'DM Sans'}} },
                    x:{ grid:{display:false}, ticks:{font:{family:'DM Sans',size:12}} }
                }
            }
        });
    } catch (err) { console.warn('Vitals chart:', err); }
}

function bootPhysicalHealth() {
    initPhysicalHealthPage();
    initVitalsChart();
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', bootPhysicalHealth);
} else {
    bootPhysicalHealth();
}
window.addEventListener('load', function () {
    bindGuideCards();
});
window.addEventListener('dawakum:lang', function (e) {
    if (e.detail && (e.detail.lang === 'ar' || e.detail.lang === 'en')) {
        setGuideLang(e.detail.lang);
    }
});

window.openGuideModal = openGuideModal;
window.closeGuideModal = closeGuideModal;
window.setGuideLang = setGuideLang;
window.setGuideTab = setGuideTab;

function inputWeightToKg(v) {
    if (v === '' || v == null || isNaN(v)) return null;
    var n = parseFloat(v);
    return IMPERIAL ? n * 0.45359237 : n;
}
function inputHeightToCm(v) {
    if (v === '' || v == null || isNaN(v)) return null;
    var n = parseFloat(v);
    return IMPERIAL ? n * 2.54 : n;
}

var weightEl = document.getElementById('weight');
var heightEl = document.getElementById('height');
if (weightEl) weightEl.addEventListener('input', calcBMI);
if (heightEl) heightEl.addEventListener('input', calcBMI);

function calcBMI() {
    const wKg = inputWeightToKg(document.getElementById('weight').value);
    const hCm = inputHeightToCm(document.getElementById('height').value);
    const h = hCm ? hCm / 100 : 0;
    const w = wKg;
    const preview = document.getElementById('bmiPreview');
    if (w && h) {
        const bmi = (w / (h * h)).toFixed(1);
        document.getElementById('bmiCalc').textContent = bmi;
        preview.style.display = 'block';
    } else {
        preview.style.display = 'none';
    }
}

// Save vitals
async function saveVitals() {
    const btn = document.getElementById('saveBtn');
    btn.disabled = true; btn.textContent = 'Saving…';
    try {
        const res  = await fetch('api/health.php?type=physical', {
            method:  'POST',
            headers: { 'Content-Type': 'application/json' },
            body:    JSON.stringify({
                weight_kg:    inputWeightToKg(document.getElementById('weight').value),
                height_cm:    inputHeightToCm(document.getElementById('height').value),
                systolic_bp:  parseInt(document.getElementById('sysbt').value)   || null,
                diastolic_bp: parseInt(document.getElementById('diabp').value)   || null,
                heart_rate:   parseInt(document.getElementById('hr').value)      || null,
                blood_sugar:  parseFloat(document.getElementById('sugar').value) || null,
                notes:        document.getElementById('notes').value,
            })
        });
        const data = await res.json();
        showToast(data.success ? '✅ Vitals saved!' : '❌ ' + (data.message || 'Error.'));
        if (data.success) setTimeout(() => location.reload(), 1200);
    } catch(e) { showToast('❌ Network error.'); }
    finally { btn.disabled = false; btn.textContent = '<?= $today ? 'Update Record' : 'Save Today\'s Vitals' ?>'; }
}

function showToast(msg){const t=document.getElementById('toast');t.textContent=msg;t.classList.add('show');setTimeout(()=>t.classList.remove('show'),3000);}
function goTo(url){if(window.DawakumUI){DawakumUI.goTo(url);}else{document.getElementById('pageTransition').classList.add('active');setTimeout(()=>location.href=url,350);}}
</script>
</body>
</html>
