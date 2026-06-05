<?php
// physical_health.php — Premium 3D Health Condition Cards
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

// Health conditions data with full programs
$healthConditions = [
    'obesity' => [
        'icon' => '🏋️',
        'gradient' => 'linear-gradient(135deg, #f59e0b, #ef4444)',
        'color' => '#f59e0b',
        'ar' => [
            'title' => 'السمنة وإدارة الوزن',
            'subtitle' => 'برنامج متكامل لإنقاص الوزن',
            'cause' => [
                'main' => 'السمنة تنتج من اختلال توازن الطاقة حيث تكون السعرات الداخلة أكثر من المصروفة.',
                'factors' => ['عوامل وراثية', 'نمط حياة خامل', 'نوم غير منتظم', 'توتر مزمن', 'أنظمة غذائية غنية بالسكر والدهون المصنّعة', 'قلة النشاط البدني']
            ],
            'diet' => [
                'week1' => [
                    ['day' => 'السبت', 'breakfast' => 'شوفان مع موز وقرفة + بيضة مسلوقة', 'lunch' => 'صدر دجاج مشوي + سلطة خضراء + أرز بني', 'dinner' => 'سمك مشوي + خضار سوتيه', 'snack' => 'تفاحة + 10 حبات لوز'],
                    ['day' => 'الأحد', 'breakfast' => 'زبادي يوناني + توت + عسل', 'lunch' => 'شوربة عدس + سلطة + خبز كامل', 'dinner' => 'دجاج مشوي + بروكلي', 'snack' => 'خيار + جزر'],
                    ['day' => 'الإثنين', 'breakfast' => 'بيضتان + خبز كامل + أفوكادو', 'lunch' => 'سلمون مشوي + كينوا + سلطة', 'dinner' => 'صدر ديك رومي + خضار', 'snack' => 'برتقالة'],
                    ['day' => 'الثلاثاء', 'breakfast' => 'سموذي بروتين مع سبانخ وموز', 'lunch' => 'لحم مشوي قليل الدهن + سلطة', 'dinner' => 'شوربة خضار + دجاج', 'snack' => 'جوز عين الجمل'],
                    ['day' => 'الأربعاء', 'breakfast' => 'شوفان + تفاح مبشور + قرفة', 'lunch' => 'سمك مشوي + أرز بني + سلطة', 'dinner' => 'عجة بالخضار', 'snack' => 'زبادي قليل الدسم'],
                    ['day' => 'الخميس', 'breakfast' => 'توست كامل + جبنة قريش + طماطم', 'lunch' => 'دجاج + بطاطا حلوة + بروكلي', 'dinner' => 'سلطة تونة', 'snack' => 'فراولة'],
                    ['day' => 'الجمعة', 'breakfast' => 'بيض مخفوق + فلفل + بصل', 'lunch' => 'ستيك لحم قليل الدهن + سلطة', 'dinner' => 'سمك + خضار مشوية', 'snack' => 'كمثرى']
                ],
                'week2' => [
                    ['day' => 'السبت', 'breakfast' => 'زبادي + شوفان + عسل', 'lunch' => 'دجاج ترياكي + أرز بني', 'dinner' => 'سلطة كبيرة مع بيض', 'snack' => 'لوز'],
                    ['day' => 'الأحد', 'breakfast' => 'سموذي أخضر', 'lunch' => 'سمك مشوي + كينوا', 'dinner' => 'شوربة دجاج', 'snack' => 'تفاحة'],
                    ['day' => 'الإثنين', 'breakfast' => 'توست + أفوكادو + بيض', 'lunch' => 'لحم مفروم + سلطة', 'dinner' => 'خضار مشوية', 'snack' => 'جزر'],
                    ['day' => 'الثلاثاء', 'breakfast' => 'شوفان بالحليب', 'lunch' => 'سلمون + بروكلي', 'dinner' => 'صدر دجاج + سلطة', 'snack' => 'برتقالة'],
                    ['day' => 'الأربعاء', 'breakfast' => 'بيض + خضار', 'lunch' => 'ديك رومي + أرز', 'dinner' => 'شوربة عدس', 'snack' => 'مكسرات مشكلة'],
                    ['day' => 'الخميس', 'breakfast' => 'زبادي يوناني + فواكه', 'lunch' => 'سمك + بطاطا حلوة', 'dinner' => 'سلطة دجاج', 'snack' => 'خيار'],
                    ['day' => 'الجمعة', 'breakfast' => 'عجة بالجبن قليل الدسم', 'lunch' => 'لحم مشوي + سلطة كبيرة', 'dinner' => 'خضار سوتيه', 'snack' => 'فراولة']
                ],
                'week3' => [
                    ['day' => 'السبت', 'breakfast' => 'شوفان مع موز', 'lunch' => 'دجاج مشوي + كينوا', 'dinner' => 'سمك + سلطة', 'snack' => 'تفاحة'],
                    ['day' => 'الأحد', 'breakfast' => 'بيض + توست كامل', 'lunch' => 'سلمون + أرز بني', 'dinner' => 'شوربة خضار', 'snack' => 'لوز'],
                    ['day' => 'الإثنين', 'breakfast' => 'سموذي بروتين', 'lunch' => 'لحم + سلطة', 'dinner' => 'دجاج + بروكلي', 'snack' => 'جوز'],
                    ['day' => 'الثلاثاء', 'breakfast' => 'زبادي + شوفان', 'lunch' => 'سمك + خضار', 'dinner' => 'بيض + سلطة', 'snack' => 'برتقالة'],
                    ['day' => 'الأربعاء', 'breakfast' => 'توست + جبنة + طماطم', 'lunch' => 'دجاج + بطاطا حلوة', 'dinner' => 'تونة + سلطة', 'snack' => 'خيار'],
                    ['day' => 'الخميس', 'breakfast' => 'عجة بالخضار', 'lunch' => 'ستيك + سلطة', 'dinner' => 'سمك مشوي', 'snack' => 'فراولة'],
                    ['day' => 'الجمعة', 'breakfast' => 'شوفان + تفاح', 'lunch' => 'سلمون + كينوا', 'dinner' => 'دجاج + خضار', 'snack' => 'مكسرات']
                ]
            ],
            'forbidden' => ['المشروبات الغازية والسكرية', 'الحلويات والمعجنات', 'الأطعمة المقلية بالزيت', 'الوجبات السريعة', 'العصائر المحلاة صناعياً', 'الخبز الأبيض المكرر', 'رقائق البطاطس والسناكس', 'الأيس كريم والحلويات المثلجة'],
            'exercises' => [
                ['name' => 'مشي سريع', 'duration' => '30-45 دقيقة يومياً', 'benefit' => 'حرق السعرات وتنشيط الدورة الدموية'],
                ['name' => 'تمارين قوة', 'duration' => '3 مرات أسبوعياً', 'benefit' => 'بناء العضلات وزيادة معدل الحرق'],
                ['name' => 'تمارين البطن والكور', 'duration' => '10-15 دقيقة', 'benefit' => 'شد عضلات البطن'],
                ['name' => 'سباحة أو دراجة', 'duration' => '20-30 دقيقة', 'benefit' => 'كارديو منخفض التأثير'],
                ['name' => 'تمدد وإطالة', 'duration' => 'بعد كل تمرين', 'benefit' => 'مرونة ومنع الإصابات']
            ],
            'tracking' => ['التاريخ', 'الوزن (كغ)', 'السعرات', 'الخطوات', 'شرب الماء', 'ملاحظات']
        ],
        'en' => [
            'title' => 'Obesity & Weight Management',
            'subtitle' => 'Complete weight loss program',
            'cause' => [
                'main' => 'Obesity results from an energy imbalance where calories consumed exceed calories burned.',
                'factors' => ['Genetic factors', 'Sedentary lifestyle', 'Irregular sleep', 'Chronic stress', 'Diets high in sugar and processed fats', 'Lack of physical activity']
            ],
            'diet' => [
                'week1' => [
                    ['day' => 'Saturday', 'breakfast' => 'Oatmeal with banana and cinnamon + boiled egg', 'lunch' => 'Grilled chicken breast + green salad + brown rice', 'dinner' => 'Grilled fish + sautéed vegetables', 'snack' => 'Apple + 10 almonds'],
                    ['day' => 'Sunday', 'breakfast' => 'Greek yogurt + berries + honey', 'lunch' => 'Lentil soup + salad + whole grain bread', 'dinner' => 'Grilled chicken + broccoli', 'snack' => 'Cucumber + carrots'],
                    ['day' => 'Monday', 'breakfast' => '2 eggs + whole grain bread + avocado', 'lunch' => 'Grilled salmon + quinoa + salad', 'dinner' => 'Turkey breast + vegetables', 'snack' => 'Orange'],
                    ['day' => 'Tuesday', 'breakfast' => 'Protein smoothie with spinach and banana', 'lunch' => 'Lean grilled meat + salad', 'dinner' => 'Vegetable soup + chicken', 'snack' => 'Walnuts'],
                    ['day' => 'Wednesday', 'breakfast' => 'Oatmeal + grated apple + cinnamon', 'lunch' => 'Grilled fish + brown rice + salad', 'dinner' => 'Vegetable omelet', 'snack' => 'Low-fat yogurt'],
                    ['day' => 'Thursday', 'breakfast' => 'Whole grain toast + cottage cheese + tomato', 'lunch' => 'Chicken + sweet potato + broccoli', 'dinner' => 'Tuna salad', 'snack' => 'Strawberries'],
                    ['day' => 'Friday', 'breakfast' => 'Scrambled eggs + bell pepper + onion', 'lunch' => 'Lean steak + salad', 'dinner' => 'Fish + grilled vegetables', 'snack' => 'Pear']
                ],
                'week2' => [
                    ['day' => 'Saturday', 'breakfast' => 'Yogurt + oats + honey', 'lunch' => 'Teriyaki chicken + brown rice', 'dinner' => 'Large salad with eggs', 'snack' => 'Almonds'],
                    ['day' => 'Sunday', 'breakfast' => 'Green smoothie', 'lunch' => 'Grilled fish + quinoa', 'dinner' => 'Chicken soup', 'snack' => 'Apple'],
                    ['day' => 'Monday', 'breakfast' => 'Toast + avocado + egg', 'lunch' => 'Ground meat + salad', 'dinner' => 'Grilled vegetables', 'snack' => 'Carrots'],
                    ['day' => 'Tuesday', 'breakfast' => 'Oatmeal with milk', 'lunch' => 'Salmon + broccoli', 'dinner' => 'Chicken breast + salad', 'snack' => 'Orange'],
                    ['day' => 'Wednesday', 'breakfast' => 'Eggs + vegetables', 'lunch' => 'Turkey + rice', 'dinner' => 'Lentil soup', 'snack' => 'Mixed nuts'],
                    ['day' => 'Thursday', 'breakfast' => 'Greek yogurt + fruits', 'lunch' => 'Fish + sweet potato', 'dinner' => 'Chicken salad', 'snack' => 'Cucumber'],
                    ['day' => 'Friday', 'breakfast' => 'Low-fat cheese omelet', 'lunch' => 'Grilled meat + large salad', 'dinner' => 'Sautéed vegetables', 'snack' => 'Strawberries']
                ],
                'week3' => [
                    ['day' => 'Saturday', 'breakfast' => 'Oatmeal with banana', 'lunch' => 'Grilled chicken + quinoa', 'dinner' => 'Fish + salad', 'snack' => 'Apple'],
                    ['day' => 'Sunday', 'breakfast' => 'Eggs + whole grain toast', 'lunch' => 'Salmon + brown rice', 'dinner' => 'Vegetable soup', 'snack' => 'Almonds'],
                    ['day' => 'Monday', 'breakfast' => 'Protein smoothie', 'lunch' => 'Meat + salad', 'dinner' => 'Chicken + broccoli', 'snack' => 'Walnuts'],
                    ['day' => 'Tuesday', 'breakfast' => 'Yogurt + oats', 'lunch' => 'Fish + vegetables', 'dinner' => 'Eggs + salad', 'snack' => 'Orange'],
                    ['day' => 'Wednesday', 'breakfast' => 'Toast + cheese + tomato', 'lunch' => 'Chicken + sweet potato', 'dinner' => 'Tuna + salad', 'snack' => 'Cucumber'],
                    ['day' => 'Thursday', 'breakfast' => 'Vegetable omelet', 'lunch' => 'Steak + salad', 'dinner' => 'Grilled fish', 'snack' => 'Strawberries'],
                    ['day' => 'Friday', 'breakfast' => 'Oatmeal + apple', 'lunch' => 'Salmon + quinoa', 'dinner' => 'Chicken + vegetables', 'snack' => 'Mixed nuts']
                ]
            ],
            'forbidden' => ['Sodas and sugary drinks', 'Pastries and sweets', 'Deep fried foods', 'Fast food', 'Artificially sweetened juices', 'Refined white bread', 'Chips and processed snacks', 'Ice cream and frozen desserts'],
            'exercises' => [
                ['name' => 'Brisk walking', 'duration' => '30-45 min daily', 'benefit' => 'Burn calories and boost circulation'],
                ['name' => 'Strength training', 'duration' => '3 times weekly', 'benefit' => 'Build muscle and increase metabolism'],
                ['name' => 'Core exercises', 'duration' => '10-15 min', 'benefit' => 'Strengthen abdominal muscles'],
                ['name' => 'Swimming or cycling', 'duration' => '20-30 min', 'benefit' => 'Low-impact cardio'],
                ['name' => 'Stretching', 'duration' => 'After each workout', 'benefit' => 'Flexibility and injury prevention']
            ],
            'tracking' => ['Date', 'Weight (kg)', 'Calories', 'Steps', 'Water intake', 'Notes']
        ]
    ],
    'diabetes' => [
        'icon' => '💉',
        'gradient' => 'linear-gradient(135deg, #0096c7, #2ec4b6)',
        'color' => '#0096c7',
        'ar' => [
            'title' => 'السكري والتحكم بالجلوكوز',
            'subtitle' => 'برنامج شامل لضبط مستوى السكر',
            'cause' => [
                'main' => 'السكري ينتج من مقاومة الإنسولين أو نقص إنتاجه من البنكرياس.',
                'factors' => ['السمنة وزيادة الوزن', 'قلة النشاط البدني', 'التاريخ العائلي', 'الإفراط في السكريات', 'التوتر المزمن', 'ارتفاع ضغط الدم']
            ],
            'diet' => [
                'week1' => [
                    ['day' => 'السبت', 'breakfast' => 'بيضتان + خبز شوفان + خضار', 'lunch' => 'صدر دجاج + كينوا + بروكلي', 'dinner' => 'سمك مشوي + سلطة', 'snack' => 'لوز + جبنة قريش'],
                    ['day' => 'الأحد', 'breakfast' => 'شوفان + قرفة + مكسرات', 'lunch' => 'لحم مشوي + سلطة كبيرة', 'dinner' => 'شوربة عدس + خبز كامل', 'snack' => 'زبادي غير محلى'],
                    ['day' => 'الإثنين', 'breakfast' => 'توست كامل + أفوكادو + بيض', 'lunch' => 'سلمون + خضار مشوية', 'dinner' => 'دجاج + سلطة', 'snack' => 'خيار + جزر'],
                    ['day' => 'الثلاثاء', 'breakfast' => 'زبادي يوناني + بذور شيا', 'lunch' => 'ديك رومي + بطاطا حلوة', 'dinner' => 'سمك + بروكلي', 'snack' => 'تفاحة صغيرة'],
                    ['day' => 'الأربعاء', 'breakfast' => 'عجة بالخضار', 'lunch' => 'دجاج + أرز بني قليل', 'dinner' => 'سلطة تونة', 'snack' => 'فول سوداني'],
                    ['day' => 'الخميس', 'breakfast' => 'شوفان + لوز + قرفة', 'lunch' => 'سمك + كينوا + سلطة', 'dinner' => 'لحم مشوي + خضار', 'snack' => 'جبنة قليلة الدسم'],
                    ['day' => 'الجمعة', 'breakfast' => 'بيض + سبانخ + فطر', 'lunch' => 'صدر دجاج + خضار', 'dinner' => 'شوربة خضار', 'snack' => 'كمثرى صغيرة']
                ],
                'week2' => [
                    ['day' => 'السبت', 'breakfast' => 'زبادي + شوفان', 'lunch' => 'سلمون + سلطة', 'dinner' => 'دجاج + بروكلي', 'snack' => 'لوز'],
                    ['day' => 'الأحد', 'breakfast' => 'بيض + خبز كامل', 'lunch' => 'لحم + خضار', 'dinner' => 'سمك مشوي', 'snack' => 'خيار'],
                    ['day' => 'الإثنين', 'breakfast' => 'شوفان + قرفة', 'lunch' => 'دجاج + كينوا', 'dinner' => 'سلطة كبيرة', 'snack' => 'جوز'],
                    ['day' => 'الثلاثاء', 'breakfast' => 'توست + جبنة', 'lunch' => 'سمك + أرز بني', 'dinner' => 'شوربة عدس', 'snack' => 'زبادي'],
                    ['day' => 'الأربعاء', 'breakfast' => 'عجة + خضار', 'lunch' => 'ستيك + سلطة', 'dinner' => 'دجاج + خضار', 'snack' => 'تفاحة'],
                    ['day' => 'الخميس', 'breakfast' => 'زبادي + مكسرات', 'lunch' => 'سلمون + بروكلي', 'dinner' => 'لحم + سلطة', 'snack' => 'جزر'],
                    ['day' => 'الجمعة', 'breakfast' => 'بيض مسلوق', 'lunch' => 'دجاج + بطاطا حلوة', 'dinner' => 'سمك + خضار', 'snack' => 'فول سوداني']
                ],
                'week3' => [
                    ['day' => 'السبت', 'breakfast' => 'شوفان + لوز', 'lunch' => 'سمك + كينوا', 'dinner' => 'سلطة دجاج', 'snack' => 'زبادي'],
                    ['day' => 'الأحد', 'breakfast' => 'بيض + سبانخ', 'lunch' => 'لحم + سلطة', 'dinner' => 'شوربة خضار', 'snack' => 'مكسرات'],
                    ['day' => 'الإثنين', 'breakfast' => 'توست + أفوكادو', 'lunch' => 'دجاج + خضار', 'dinner' => 'سمك مشوي', 'snack' => 'خيار'],
                    ['day' => 'الثلاثاء', 'breakfast' => 'زبادي + بذور شيا', 'lunch' => 'سلمون + أرز بني', 'dinner' => 'لحم + بروكلي', 'snack' => 'تفاحة'],
                    ['day' => 'الأربعاء', 'breakfast' => 'عجة بالفطر', 'lunch' => 'ديك رومي + سلطة', 'dinner' => 'سمك + سلطة', 'snack' => 'جوز'],
                    ['day' => 'الخميس', 'breakfast' => 'شوفان + قرفة', 'lunch' => 'دجاج + كينوا', 'dinner' => 'شوربة عدس', 'snack' => 'جبنة'],
                    ['day' => 'الجمعة', 'breakfast' => 'بيض + خبز كامل', 'lunch' => 'سمك + خضار', 'dinner' => 'سلطة كبيرة', 'snack' => 'لوز']
                ]
            ],
            'forbidden' => ['السكر الأبيض والحلويات', 'العصائر والمشروبات السكرية', 'الأرز الأبيض بكميات كبيرة', 'الخبز الأبيض', 'الفواكه المجففة المحلاة', 'الوجبات السريعة', 'المعجنات والكيك', 'المشروبات الغازية'],
            'exercises' => [
                ['name' => 'مشي بعد الوجبات', 'duration' => '10-15 دقيقة', 'benefit' => 'يساعد على خفض السكر بعد الأكل'],
                ['name' => 'تمارين مقاومة', 'duration' => '3 مرات أسبوعياً', 'benefit' => 'تحسين حساسية الإنسولين'],
                ['name' => 'يوغا وإطالة', 'duration' => '20 دقيقة', 'benefit' => 'تقليل التوتر'],
                ['name' => 'سباحة أو دراجة', 'duration' => '30 دقيقة', 'benefit' => 'كارديو آمن'],
                ['name' => 'تمارين تنفس', 'duration' => 'يومياً', 'benefit' => 'إدارة التوتر']
            ],
            'tracking' => ['التاريخ', 'السكر صائم', 'السكر بعد الأكل', 'الدواء', 'النشاط', 'ملاحظات']
        ],
        'en' => [
            'title' => 'Diabetes & Glycemic Control',
            'subtitle' => 'Comprehensive blood sugar management',
            'cause' => [
                'main' => 'Diabetes results from insulin resistance or insufficient insulin production by the pancreas.',
                'factors' => ['Obesity and overweight', 'Physical inactivity', 'Family history', 'Excess sugar consumption', 'Chronic stress', 'High blood pressure']
            ],
            'diet' => [
                'week1' => [
                    ['day' => 'Saturday', 'breakfast' => '2 eggs + oat bread + vegetables', 'lunch' => 'Chicken breast + quinoa + broccoli', 'dinner' => 'Grilled fish + salad', 'snack' => 'Almonds + cottage cheese'],
                    ['day' => 'Sunday', 'breakfast' => 'Oatmeal + cinnamon + nuts', 'lunch' => 'Grilled meat + large salad', 'dinner' => 'Lentil soup + whole bread', 'snack' => 'Unsweetened yogurt'],
                    ['day' => 'Monday', 'breakfast' => 'Whole toast + avocado + egg', 'lunch' => 'Salmon + grilled vegetables', 'dinner' => 'Chicken + salad', 'snack' => 'Cucumber + carrots'],
                    ['day' => 'Tuesday', 'breakfast' => 'Greek yogurt + chia seeds', 'lunch' => 'Turkey + sweet potato', 'dinner' => 'Fish + broccoli', 'snack' => 'Small apple'],
                    ['day' => 'Wednesday', 'breakfast' => 'Vegetable omelet', 'lunch' => 'Chicken + small brown rice', 'dinner' => 'Tuna salad', 'snack' => 'Peanuts'],
                    ['day' => 'Thursday', 'breakfast' => 'Oatmeal + almonds + cinnamon', 'lunch' => 'Fish + quinoa + salad', 'dinner' => 'Grilled meat + vegetables', 'snack' => 'Low-fat cheese'],
                    ['day' => 'Friday', 'breakfast' => 'Eggs + spinach + mushroom', 'lunch' => 'Chicken breast + vegetables', 'dinner' => 'Vegetable soup', 'snack' => 'Small pear']
                ],
                'week2' => [
                    ['day' => 'Saturday', 'breakfast' => 'Yogurt + oats', 'lunch' => 'Salmon + salad', 'dinner' => 'Chicken + broccoli', 'snack' => 'Almonds'],
                    ['day' => 'Sunday', 'breakfast' => 'Eggs + whole bread', 'lunch' => 'Meat + vegetables', 'dinner' => 'Grilled fish', 'snack' => 'Cucumber'],
                    ['day' => 'Monday', 'breakfast' => 'Oatmeal + cinnamon', 'lunch' => 'Chicken + quinoa', 'dinner' => 'Large salad', 'snack' => 'Walnuts'],
                    ['day' => 'Tuesday', 'breakfast' => 'Toast + cheese', 'lunch' => 'Fish + brown rice', 'dinner' => 'Lentil soup', 'snack' => 'Yogurt'],
                    ['day' => 'Wednesday', 'breakfast' => 'Omelet + vegetables', 'lunch' => 'Steak + salad', 'dinner' => 'Chicken + vegetables', 'snack' => 'Apple'],
                    ['day' => 'Thursday', 'breakfast' => 'Yogurt + nuts', 'lunch' => 'Salmon + broccoli', 'dinner' => 'Meat + salad', 'snack' => 'Carrots'],
                    ['day' => 'Friday', 'breakfast' => 'Boiled eggs', 'lunch' => 'Chicken + sweet potato', 'dinner' => 'Fish + vegetables', 'snack' => 'Peanuts']
                ],
                'week3' => [
                    ['day' => 'Saturday', 'breakfast' => 'Oatmeal + almonds', 'lunch' => 'Fish + quinoa', 'dinner' => 'Chicken salad', 'snack' => 'Yogurt'],
                    ['day' => 'Sunday', 'breakfast' => 'Eggs + spinach', 'lunch' => 'Meat + salad', 'dinner' => 'Vegetable soup', 'snack' => 'Nuts'],
                    ['day' => 'Monday', 'breakfast' => 'Toast + avocado', 'lunch' => 'Chicken + vegetables', 'dinner' => 'Grilled fish', 'snack' => 'Cucumber'],
                    ['day' => 'Tuesday', 'breakfast' => 'Yogurt + chia seeds', 'lunch' => 'Salmon + brown rice', 'dinner' => 'Meat + broccoli', 'snack' => 'Apple'],
                    ['day' => 'Wednesday', 'breakfast' => 'Mushroom omelet', 'lunch' => 'Turkey + salad', 'dinner' => 'Fish + salad', 'snack' => 'Walnuts'],
                    ['day' => 'Thursday', 'breakfast' => 'Oatmeal + cinnamon', 'lunch' => 'Chicken + quinoa', 'dinner' => 'Lentil soup', 'snack' => 'Cheese'],
                    ['day' => 'Friday', 'breakfast' => 'Eggs + whole bread', 'lunch' => 'Fish + vegetables', 'dinner' => 'Large salad', 'snack' => 'Almonds']
                ]
            ],
            'forbidden' => ['White sugar and sweets', 'Sugary juices and drinks', 'Large portions of white rice', 'White bread', 'Sweetened dried fruits', 'Fast food', 'Pastries and cakes', 'Sodas'],
            'exercises' => [
                ['name' => 'Post-meal walking', 'duration' => '10-15 min', 'benefit' => 'Helps lower post-meal blood sugar'],
                ['name' => 'Resistance training', 'duration' => '3 times weekly', 'benefit' => 'Improve insulin sensitivity'],
                ['name' => 'Yoga and stretching', 'duration' => '20 min', 'benefit' => 'Reduce stress'],
                ['name' => 'Swimming or cycling', 'duration' => '30 min', 'benefit' => 'Safe cardio'],
                ['name' => 'Breathing exercises', 'duration' => 'Daily', 'benefit' => 'Stress management']
            ],
            'tracking' => ['Date', 'Fasting glucose', 'Post-meal glucose', 'Medication', 'Activity', 'Notes']
        ]
    ],
    'hypertension' => [
        'icon' => '❤️',
        'gradient' => 'linear-gradient(135deg, #3b82f6, #0077b6)',
        'color' => '#3b82f6',
        'ar' => [
            'title' => 'ضغط الدم وحمية DASH',
            'subtitle' => 'خفض الضغط طبيعياً',
            'cause' => [
                'main' => 'ارتفاع ضغط الدم يحدث عندما يضخ القلب الدم بقوة أكبر من اللازم.',
                'factors' => ['الملح الزائد', 'التوتر والقلق', 'السمنة', 'قلة الحركة', 'التدخين', 'الكحول', 'نقص البوتاسيوم']
            ],
            'diet' => [
                'week1' => [
                    ['day' => 'السبت', 'breakfast' => 'شوفان + توت + حليب قليل الدسم', 'lunch' => 'سمك مشوي + خضار + أرز بني', 'dinner' => 'سلطة كبيرة + دجاج', 'snack' => 'موزة + لوز نيء'],
                    ['day' => 'الأحد', 'breakfast' => 'زبادي + فواكه + شوفان', 'lunch' => 'صدر دجاج + سلطة DASH + بطاطا حلوة', 'dinner' => 'شوربة خضار', 'snack' => 'خيار + جزر'],
                    ['day' => 'الإثنين', 'breakfast' => 'توست كامل + أفوكادو', 'lunch' => 'سلمون + كينوا + بروكلي', 'dinner' => 'لحم مشوي قليل + سلطة', 'snack' => 'برتقالة'],
                    ['day' => 'الثلاثاء', 'breakfast' => 'بيض + سبانخ', 'lunch' => 'دجاج + خضار مشوية', 'dinner' => 'سمك + سلطة', 'snack' => 'تفاحة'],
                    ['day' => 'الأربعاء', 'breakfast' => 'سموذي توت وموز', 'lunch' => 'سمك + أرز بني', 'dinner' => 'سلطة دجاج', 'snack' => 'مكسرات نيئة'],
                    ['day' => 'الخميس', 'breakfast' => 'شوفان + موز + قرفة', 'lunch' => 'ستيك قليل الدهن + سلطة', 'dinner' => 'خضار مشوية', 'snack' => 'زبادي'],
                    ['day' => 'الجمعة', 'breakfast' => 'توست + جبنة قليلة الملح', 'lunch' => 'دجاج + بطاطا حلوة', 'dinner' => 'سمك + بروكلي', 'snack' => 'كمثرى']
                ],
                'week2' => [
                    ['day' => 'السبت', 'breakfast' => 'زبادي + شوفان', 'lunch' => 'سلمون + سلطة', 'dinner' => 'دجاج + خضار', 'snack' => 'موزة'],
                    ['day' => 'الأحد', 'breakfast' => 'بيض + خبز كامل', 'lunch' => 'سمك + كينوا', 'dinner' => 'شوربة عدس', 'snack' => 'لوز'],
                    ['day' => 'الإثنين', 'breakfast' => 'شوفان + توت', 'lunch' => 'دجاج + أرز بني', 'dinner' => 'سلطة كبيرة', 'snack' => 'برتقالة'],
                    ['day' => 'الثلاثاء', 'breakfast' => 'سموذي أخضر', 'lunch' => 'لحم + سلطة', 'dinner' => 'سمك مشوي', 'snack' => 'خيار'],
                    ['day' => 'الأربعاء', 'breakfast' => 'توست + أفوكادو', 'lunch' => 'سلمون + خضار', 'dinner' => 'دجاج + بروكلي', 'snack' => 'تفاحة'],
                    ['day' => 'الخميس', 'breakfast' => 'زبادي + فواكه', 'lunch' => 'سمك + بطاطا حلوة', 'dinner' => 'سلطة دجاج', 'snack' => 'جوز'],
                    ['day' => 'الجمعة', 'breakfast' => 'بيض + سبانخ', 'lunch' => 'دجاج + كينوا', 'dinner' => 'خضار مشوية', 'snack' => 'فراولة']
                ],
                'week3' => [
                    ['day' => 'السبت', 'breakfast' => 'شوفان + موز', 'lunch' => 'سمك + سلطة', 'dinner' => 'دجاج + خضار', 'snack' => 'لوز'],
                    ['day' => 'الأحد', 'breakfast' => 'زبادي + شوفان', 'lunch' => 'سلمون + أرز بني', 'dinner' => 'شوربة خضار', 'snack' => 'برتقالة'],
                    ['day' => 'الإثنين', 'breakfast' => 'توست + بيض', 'lunch' => 'دجاج + بطاطا حلوة', 'dinner' => 'سمك + سلطة', 'snack' => 'موزة'],
                    ['day' => 'الثلاثاء', 'breakfast' => 'سموذي توت', 'lunch' => 'لحم + خضار', 'dinner' => 'سلطة كبيرة', 'snack' => 'تفاحة'],
                    ['day' => 'الأربعاء', 'breakfast' => 'شوفان + قرفة', 'lunch' => 'سمك + كينوا', 'dinner' => 'دجاج + بروكلي', 'snack' => 'جوز'],
                    ['day' => 'الخميس', 'breakfast' => 'بيض + أفوكادو', 'lunch' => 'سلمون + سلطة', 'dinner' => 'خضار مشوية', 'snack' => 'خيار'],
                    ['day' => 'الجمعة', 'breakfast' => 'زبادي + فواكه', 'lunch' => 'دجاج + أرز بني', 'dinner' => 'سمك مشوي', 'snack' => 'كمثرى']
                ]
            ],
            'forbidden' => ['الملح الزائد والمخللات', 'الأطعمة المعلبة والمصنعة', 'اللحوم المدخنة والمملحة', 'الوجبات السريعة', 'الجبن المالح', 'الكحول والتدخين', 'المشروبات الغازية', 'الصلصات الجاهزة'],
            'exercises' => [
                ['name' => 'مشي يومي', 'duration' => '30 دقيقة', 'benefit' => 'خفض الضغط طبيعياً'],
                ['name' => 'سباحة', 'duration' => '2-3 مرات أسبوعياً', 'benefit' => 'كارديو منخفض التأثير'],
                ['name' => 'يوغا وتأمل', 'duration' => '15 دقيقة', 'benefit' => 'تقليل التوتر'],
                ['name' => 'تمارين تنفس عميق', 'duration' => 'يومياً', 'benefit' => 'الاسترخاء'],
                ['name' => 'إطالة لطيفة', 'duration' => '10 دقائق', 'benefit' => 'مرونة']
            ],
            'tracking' => ['التاريخ', 'الضغط الانقباضي', 'الضغط الانبساطي', 'النبض', 'الدواء', 'ملاحظات']
        ],
        'en' => [
            'title' => 'Hypertension & DASH Diet',
            'subtitle' => 'Lower blood pressure naturally',
            'cause' => [
                'main' => 'High blood pressure occurs when the heart pumps blood with more force than necessary.',
                'factors' => ['Excess salt', 'Stress and anxiety', 'Obesity', 'Inactivity', 'Smoking', 'Alcohol', 'Potassium deficiency']
            ],
            'diet' => [
                'week1' => [
                    ['day' => 'Saturday', 'breakfast' => 'Oatmeal + berries + low-fat milk', 'lunch' => 'Grilled fish + vegetables + brown rice', 'dinner' => 'Large salad + chicken', 'snack' => 'Banana + raw almonds'],
                    ['day' => 'Sunday', 'breakfast' => 'Yogurt + fruits + oats', 'lunch' => 'Chicken breast + DASH salad + sweet potato', 'dinner' => 'Vegetable soup', 'snack' => 'Cucumber + carrots'],
                    ['day' => 'Monday', 'breakfast' => 'Whole toast + avocado', 'lunch' => 'Salmon + quinoa + broccoli', 'dinner' => 'Lean grilled meat + salad', 'snack' => 'Orange'],
                    ['day' => 'Tuesday', 'breakfast' => 'Eggs + spinach', 'lunch' => 'Chicken + grilled vegetables', 'dinner' => 'Fish + salad', 'snack' => 'Apple'],
                    ['day' => 'Wednesday', 'breakfast' => 'Berry banana smoothie', 'lunch' => 'Fish + brown rice', 'dinner' => 'Chicken salad', 'snack' => 'Raw nuts'],
                    ['day' => 'Thursday', 'breakfast' => 'Oatmeal + banana + cinnamon', 'lunch' => 'Lean steak + salad', 'dinner' => 'Grilled vegetables', 'snack' => 'Yogurt'],
                    ['day' => 'Friday', 'breakfast' => 'Toast + low-salt cheese', 'lunch' => 'Chicken + sweet potato', 'dinner' => 'Fish + broccoli', 'snack' => 'Pear']
                ],
                'week2' => [
                    ['day' => 'Saturday', 'breakfast' => 'Yogurt + oats', 'lunch' => 'Salmon + salad', 'dinner' => 'Chicken + vegetables', 'snack' => 'Banana'],
                    ['day' => 'Sunday', 'breakfast' => 'Eggs + whole bread', 'lunch' => 'Fish + quinoa', 'dinner' => 'Lentil soup', 'snack' => 'Almonds'],
                    ['day' => 'Monday', 'breakfast' => 'Oatmeal + berries', 'lunch' => 'Chicken + brown rice', 'dinner' => 'Large salad', 'snack' => 'Orange'],
                    ['day' => 'Tuesday', 'breakfast' => 'Green smoothie', 'lunch' => 'Meat + salad', 'dinner' => 'Grilled fish', 'snack' => 'Cucumber'],
                    ['day' => 'Wednesday', 'breakfast' => 'Toast + avocado', 'lunch' => 'Salmon + vegetables', 'dinner' => 'Chicken + broccoli', 'snack' => 'Apple'],
                    ['day' => 'Thursday', 'breakfast' => 'Yogurt + fruits', 'lunch' => 'Fish + sweet potato', 'dinner' => 'Chicken salad', 'snack' => 'Walnuts'],
                    ['day' => 'Friday', 'breakfast' => 'Eggs + spinach', 'lunch' => 'Chicken + quinoa', 'dinner' => 'Grilled vegetables', 'snack' => 'Strawberries']
                ],
                'week3' => [
                    ['day' => 'Saturday', 'breakfast' => 'Oatmeal + banana', 'lunch' => 'Fish + salad', 'dinner' => 'Chicken + vegetables', 'snack' => 'Almonds'],
                    ['day' => 'Sunday', 'breakfast' => 'Yogurt + oats', 'lunch' => 'Salmon + brown rice', 'dinner' => 'Vegetable soup', 'snack' => 'Orange'],
                    ['day' => 'Monday', 'breakfast' => 'Toast + eggs', 'lunch' => 'Chicken + sweet potato', 'dinner' => 'Fish + salad', 'snack' => 'Banana'],
                    ['day' => 'Tuesday', 'breakfast' => 'Berry smoothie', 'lunch' => 'Meat + vegetables', 'dinner' => 'Large salad', 'snack' => 'Apple'],
                    ['day' => 'Wednesday', 'breakfast' => 'Oatmeal + cinnamon', 'lunch' => 'Fish + quinoa', 'dinner' => 'Chicken + broccoli', 'snack' => 'Walnuts'],
                    ['day' => 'Thursday', 'breakfast' => 'Eggs + avocado', 'lunch' => 'Salmon + salad', 'dinner' => 'Grilled vegetables', 'snack' => 'Cucumber'],
                    ['day' => 'Friday', 'breakfast' => 'Yogurt + fruits', 'lunch' => 'Chicken + brown rice', 'dinner' => 'Grilled fish', 'snack' => 'Pear']
                ]
            ],
            'forbidden' => ['Excess salt and pickles', 'Canned and processed foods', 'Smoked and salted meats', 'Fast food', 'Salty cheeses', 'Alcohol and smoking', 'Sodas', 'Ready-made sauces'],
            'exercises' => [
                ['name' => 'Daily walking', 'duration' => '30 min', 'benefit' => 'Naturally lower blood pressure'],
                ['name' => 'Swimming', 'duration' => '2-3 times weekly', 'benefit' => 'Low-impact cardio'],
                ['name' => 'Yoga and meditation', 'duration' => '15 min', 'benefit' => 'Reduce stress'],
                ['name' => 'Deep breathing exercises', 'duration' => 'Daily', 'benefit' => 'Relaxation'],
                ['name' => 'Gentle stretching', 'duration' => '10 min', 'benefit' => 'Flexibility']
            ],
            'tracking' => ['Date', 'Systolic', 'Diastolic', 'Pulse', 'Medication', 'Notes']
        ]
    ],
    'cholesterol' => [
        'icon' => '🫀',
        'gradient' => 'linear-gradient(135deg, #8b5cf6, #6366f1)',
        'color' => '#8b5cf6',
        'ar' => [
            'title' => 'ارتفاع الكوليسترول',
            'subtitle' => 'خفض LDL ورفع HDL',
            'cause' => [
                'main' => 'يرتفع الكوليسترول بسبب تراكم الدهون الضارة في الدم.',
                'factors' => ['الدهون المشبعة والمتحولة', 'الوزن الزائد', 'قلة الحركة', 'التدخين', 'العامل الوراثي', 'بعض الأدوية']
            ],
            'diet' => [
                'week1' => [
                    ['day' => 'السبت', 'breakfast' => 'شوفان + بذور كتان + توت', 'lunch' => 'سلمون مشوي + كينوا + خضار', 'dinner' => 'سلطة كبيرة + دجاج', 'snack' => 'جوز عين الجمل'],
                    ['day' => 'الأحد', 'breakfast' => 'زبادي + شوفان + موز', 'lunch' => 'عدس + سلطة + خبز كامل', 'dinner' => 'سمك مشوي + بروكلي', 'snack' => 'تفاحة'],
                    ['day' => 'الإثنين', 'breakfast' => 'توست كامل + أفوكادو', 'lunch' => 'دجاج + خضار مشوية', 'dinner' => 'شوربة عدس', 'snack' => 'لوز'],
                    ['day' => 'الثلاثاء', 'breakfast' => 'شوفان + قرفة + تفاح', 'lunch' => 'سمك + أرز بني + سلطة', 'dinner' => 'صدر دجاج + خضار', 'snack' => 'جوز'],
                    ['day' => 'الأربعاء', 'breakfast' => 'سموذي توت + شوفان', 'lunch' => 'سلمون + كينوا', 'dinner' => 'سلطة تونة', 'snack' => 'برتقالة'],
                    ['day' => 'الخميس', 'breakfast' => 'خبز كامل + زبدة لوز', 'lunch' => 'لحم قليل الدهن + سلطة', 'dinner' => 'سمك + خضار', 'snack' => 'فراولة'],
                    ['day' => 'الجمعة', 'breakfast' => 'زبادي + بذور شيا', 'lunch' => 'دجاج + بطاطا حلوة', 'dinner' => 'خضار مشوية', 'snack' => 'كمثرى']
                ],
                'week2' => [
                    ['day' => 'السبت', 'breakfast' => 'شوفان + توت', 'lunch' => 'سمك + سلطة', 'dinner' => 'دجاج + بروكلي', 'snack' => 'جوز'],
                    ['day' => 'الأحد', 'breakfast' => 'توست + أفوكادو', 'lunch' => 'سلمون + كينوا', 'dinner' => 'شوربة عدس', 'snack' => 'تفاحة'],
                    ['day' => 'الإثنين', 'breakfast' => 'زبادي + شوفان', 'lunch' => 'دجاج + خضار', 'dinner' => 'سمك مشوي', 'snack' => 'لوز'],
                    ['day' => 'الثلاثاء', 'breakfast' => 'سموذي أخضر', 'lunch' => 'لحم + سلطة', 'dinner' => 'سلطة كبيرة', 'snack' => 'برتقالة'],
                    ['day' => 'الأربعاء', 'breakfast' => 'شوفان + بذور كتان', 'lunch' => 'سمك + أرز بني', 'dinner' => 'دجاج + خضار', 'snack' => 'جوز'],
                    ['day' => 'الخميس', 'breakfast' => 'توست + زبدة لوز', 'lunch' => 'سلمون + سلطة', 'dinner' => 'خضار مشوية', 'snack' => 'فراولة'],
                    ['day' => 'الجمعة', 'breakfast' => 'زبادي + فواكه', 'lunch' => 'دجاج + بطاطا حلوة', 'dinner' => 'سمك + بروكلي', 'snack' => 'كمثرى']
                ],
                'week3' => [
                    ['day' => 'السبت', 'breakfast' => 'شوفان + موز', 'lunch' => 'سلمون + كينوا', 'dinner' => 'سلطة دجاج', 'snack' => 'لوز'],
                    ['day' => 'الأحد', 'breakfast' => 'توست + أفوكادو', 'lunch' => 'سمك + سلطة', 'dinner' => 'شوربة خضار', 'snack' => 'جوز'],
                    ['day' => 'الإثنين', 'breakfast' => 'زبادي + بذور شيا', 'lunch' => 'دجاج + خضار', 'dinner' => 'سمك مشوي', 'snack' => 'تفاحة'],
                    ['day' => 'الثلاثاء', 'breakfast' => 'شوفان + توت', 'lunch' => 'لحم + سلطة كبيرة', 'dinner' => 'عدس + خبز كامل', 'snack' => 'برتقالة'],
                    ['day' => 'الأربعاء', 'breakfast' => 'سموذي توت', 'lunch' => 'سلمون + بروكلي', 'dinner' => 'دجاج + سلطة', 'snack' => 'فراولة'],
                    ['day' => 'الخميس', 'breakfast' => 'خبز كامل + زبدة لوز', 'lunch' => 'سمك + أرز بني', 'dinner' => 'خضار مشوية', 'snack' => 'جوز'],
                    ['day' => 'الجمعة', 'breakfast' => 'زبادي + شوفان', 'lunch' => 'دجاج + كينوا', 'dinner' => 'سمك + سلطة', 'snack' => 'كمثرى']
                ]
            ],
            'forbidden' => ['الدهون المتحولة والمارجرين', 'القلي العميق', 'اللحوم الدهنية', 'الزبدة الحيوانية بكثرة', 'المعجنات الصناعية', 'صفار البيض بإفراط', 'الوجبات السريعة', 'الجبن كامل الدسم'],
            'exercises' => [
                ['name' => 'مشي يومي', 'duration' => '40 دقيقة', 'benefit' => 'رفع الكوليسترول الجيد'],
                ['name' => 'كارديو', 'duration' => '3 مرات أسبوعياً', 'benefit' => 'تحسين صحة القلب'],
                ['name' => 'تمارين مقاومة خفيفة', 'duration' => '20 دقيقة', 'benefit' => 'بناء العضلات'],
                ['name' => 'سباحة أو دراجة', 'duration' => '30 دقيقة', 'benefit' => 'كارديو فعال'],
                ['name' => 'إطالة وتمدد', 'duration' => '10 دقائق', 'benefit' => 'مرونة']
            ],
            'tracking' => ['التاريخ', 'LDL', 'HDL', 'الدهون الثلاثية', 'الكوليسترول الكلي', 'ملاحظات']
        ],
        'en' => [
            'title' => 'High Cholesterol',
            'subtitle' => 'Lower LDL and raise HDL',
            'cause' => [
                'main' => 'Cholesterol rises due to the accumulation of harmful fats in the blood.',
                'factors' => ['Saturated and trans fats', 'Excess weight', 'Inactivity', 'Smoking', 'Genetics', 'Some medications']
            ],
            'diet' => [
                'week1' => [
                    ['day' => 'Saturday', 'breakfast' => 'Oatmeal + flaxseed + berries', 'lunch' => 'Grilled salmon + quinoa + vegetables', 'dinner' => 'Large salad + chicken', 'snack' => 'Walnuts'],
                    ['day' => 'Sunday', 'breakfast' => 'Yogurt + oats + banana', 'lunch' => 'Lentils + salad + whole bread', 'dinner' => 'Grilled fish + broccoli', 'snack' => 'Apple'],
                    ['day' => 'Monday', 'breakfast' => 'Whole toast + avocado', 'lunch' => 'Chicken + grilled vegetables', 'dinner' => 'Lentil soup', 'snack' => 'Almonds'],
                    ['day' => 'Tuesday', 'breakfast' => 'Oatmeal + cinnamon + apple', 'lunch' => 'Fish + brown rice + salad', 'dinner' => 'Chicken breast + vegetables', 'snack' => 'Walnuts'],
                    ['day' => 'Wednesday', 'breakfast' => 'Berry smoothie + oats', 'lunch' => 'Salmon + quinoa', 'dinner' => 'Tuna salad', 'snack' => 'Orange'],
                    ['day' => 'Thursday', 'breakfast' => 'Whole bread + almond butter', 'lunch' => 'Lean meat + salad', 'dinner' => 'Fish + vegetables', 'snack' => 'Strawberries'],
                    ['day' => 'Friday', 'breakfast' => 'Yogurt + chia seeds', 'lunch' => 'Chicken + sweet potato', 'dinner' => 'Grilled vegetables', 'snack' => 'Pear']
                ],
                'week2' => [
                    ['day' => 'Saturday', 'breakfast' => 'Oatmeal + berries', 'lunch' => 'Fish + salad', 'dinner' => 'Chicken + broccoli', 'snack' => 'Walnuts'],
                    ['day' => 'Sunday', 'breakfast' => 'Toast + avocado', 'lunch' => 'Salmon + quinoa', 'dinner' => 'Lentil soup', 'snack' => 'Apple'],
                    ['day' => 'Monday', 'breakfast' => 'Yogurt + oats', 'lunch' => 'Chicken + vegetables', 'dinner' => 'Grilled fish', 'snack' => 'Almonds'],
                    ['day' => 'Tuesday', 'breakfast' => 'Green smoothie', 'lunch' => 'Meat + salad', 'dinner' => 'Large salad', 'snack' => 'Orange'],
                    ['day' => 'Wednesday', 'breakfast' => 'Oatmeal + flaxseed', 'lunch' => 'Fish + brown rice', 'dinner' => 'Chicken + vegetables', 'snack' => 'Walnuts'],
                    ['day' => 'Thursday', 'breakfast' => 'Toast + almond butter', 'lunch' => 'Salmon + salad', 'dinner' => 'Grilled vegetables', 'snack' => 'Strawberries'],
                    ['day' => 'Friday', 'breakfast' => 'Yogurt + fruits', 'lunch' => 'Chicken + sweet potato', 'dinner' => 'Fish + broccoli', 'snack' => 'Pear']
                ],
                'week3' => [
                    ['day' => 'Saturday', 'breakfast' => 'Oatmeal + banana', 'lunch' => 'Salmon + quinoa', 'dinner' => 'Chicken salad', 'snack' => 'Almonds'],
                    ['day' => 'Sunday', 'breakfast' => 'Toast + avocado', 'lunch' => 'Fish + salad', 'dinner' => 'Vegetable soup', 'snack' => 'Walnuts'],
                    ['day' => 'Monday', 'breakfast' => 'Yogurt + chia seeds', 'lunch' => 'Chicken + vegetables', 'dinner' => 'Grilled fish', 'snack' => 'Apple'],
                    ['day' => 'Tuesday', 'breakfast' => 'Oatmeal + berries', 'lunch' => 'Meat + large salad', 'dinner' => 'Lentils + whole bread', 'snack' => 'Orange'],
                    ['day' => 'Wednesday', 'breakfast' => 'Berry smoothie', 'lunch' => 'Salmon + broccoli', 'dinner' => 'Chicken + salad', 'snack' => 'Strawberries'],
                    ['day' => 'Thursday', 'breakfast' => 'Whole bread + almond butter', 'lunch' => 'Fish + brown rice', 'dinner' => 'Grilled vegetables', 'snack' => 'Walnuts'],
                    ['day' => 'Friday', 'breakfast' => 'Yogurt + oats', 'lunch' => 'Chicken + quinoa', 'dinner' => 'Fish + salad', 'snack' => 'Pear']
                ]
            ],
            'forbidden' => ['Trans fats and margarine', 'Deep frying', 'Fatty meats', 'Excess butter', 'Industrial pastries', 'Excess egg yolks', 'Fast food', 'Full-fat cheese'],
            'exercises' => [
                ['name' => 'Daily walking', 'duration' => '40 min', 'benefit' => 'Raise good cholesterol'],
                ['name' => 'Cardio', 'duration' => '3 times weekly', 'benefit' => 'Improve heart health'],
                ['name' => 'Light resistance training', 'duration' => '20 min', 'benefit' => 'Build muscle'],
                ['name' => 'Swimming or cycling', 'duration' => '30 min', 'benefit' => 'Effective cardio'],
                ['name' => 'Stretching', 'duration' => '10 min', 'benefit' => 'Flexibility']
            ],
            'tracking' => ['Date', 'LDL', 'HDL', 'Triglycerides', 'Total Cholesterol', 'Notes']
        ]
    ],
    'anemia' => [
        'icon' => '🥩',
        'gradient' => 'linear-gradient(135deg, #ec4899, #f43f5e)',
        'color' => '#ec4899',
        'ar' => [
            'title' => 'فقر الدم (أنيميا)',
            'subtitle' => 'رفع مستوى الحديد والطاقة',
            'cause' => [
                'main' => 'فقر الدم يحدث بسبب نقص خلايا الدم الحمراء أو الهيموجلوبين.',
                'factors' => ['نقص الحديد', 'نقص فيتامين B12', 'نقص حمض الفوليك', 'ضعف الامتصاص', 'فقد الدم المزمن', 'بعض الأمراض المزمنة']
            ],
            'diet' => [
                'week1' => [
                    ['day' => 'السبت', 'breakfast' => 'بيض + سبانخ + خبز كامل', 'lunch' => 'كبدة مع بصل + سلطة + ليمون', 'dinner' => 'لحم أحمر + عدس', 'snack' => 'تمر + لوز'],
                    ['day' => 'الأحد', 'breakfast' => 'شوفان + تمر + عسل', 'lunch' => 'لحم مشوي + سبانخ + رمان', 'dinner' => 'سمك + سلطة', 'snack' => 'عصير برتقال طازج'],
                    ['day' => 'الإثنين', 'breakfast' => 'توست + زبدة فول سوداني', 'lunch' => 'فاصوليا حمراء + أرز + سلطة', 'dinner' => 'دجاج + بروكلي', 'snack' => 'تين مجفف'],
                    ['day' => 'الثلاثاء', 'breakfast' => 'بيض + فلفل + طماطم', 'lunch' => 'كبدة + سلطة ورقية', 'dinner' => 'عدس + خبز كامل', 'snack' => 'برتقالة'],
                    ['day' => 'الأربعاء', 'breakfast' => 'زبادي + تمر + شوفان', 'lunch' => 'لحم أحمر + خضار', 'dinner' => 'سمك + سبانخ', 'snack' => 'لوز + تمر'],
                    ['day' => 'الخميس', 'breakfast' => 'عجة بالسبانخ', 'lunch' => 'فول + سلطة + ليمون', 'dinner' => 'دجاج + سلطة ورقية', 'snack' => 'عصير رمان'],
                    ['day' => 'الجمعة', 'breakfast' => 'شوفان + عسل + مكسرات', 'lunch' => 'كبدة + أرز + سلطة', 'dinner' => 'لحم + عدس', 'snack' => 'تفاحة + لوز']
                ],
                'week2' => [
                    ['day' => 'السبت', 'breakfast' => 'بيض + سبانخ', 'lunch' => 'لحم + سلطة', 'dinner' => 'عدس + خبز', 'snack' => 'تمر'],
                    ['day' => 'الأحد', 'breakfast' => 'شوفان + تمر', 'lunch' => 'كبدة + خضار', 'dinner' => 'سمك + سلطة', 'snack' => 'برتقالة'],
                    ['day' => 'الإثنين', 'breakfast' => 'توست + بيض', 'lunch' => 'فاصوليا + أرز', 'dinner' => 'دجاج + بروكلي', 'snack' => 'لوز'],
                    ['day' => 'الثلاثاء', 'breakfast' => 'زبادي + شوفان', 'lunch' => 'لحم أحمر + سبانخ', 'dinner' => 'سلطة كبيرة', 'snack' => 'تين'],
                    ['day' => 'الأربعاء', 'breakfast' => 'عجة + خضار', 'lunch' => 'كبدة + سلطة', 'dinner' => 'عدس + خبز', 'snack' => 'عصير برتقال'],
                    ['day' => 'الخميس', 'breakfast' => 'شوفان + عسل', 'lunch' => 'لحم + خضار', 'dinner' => 'سمك + سلطة', 'snack' => 'تمر + لوز'],
                    ['day' => 'الجمعة', 'breakfast' => 'بيض + سبانخ', 'lunch' => 'فول + سلطة', 'dinner' => 'دجاج + بروكلي', 'snack' => 'رمان']
                ],
                'week3' => [
                    ['day' => 'السبت', 'breakfast' => 'شوفان + تمر', 'lunch' => 'كبدة + سلطة', 'dinner' => 'لحم + عدس', 'snack' => 'لوز'],
                    ['day' => 'الأحد', 'breakfast' => 'بيض + خبز كامل', 'lunch' => 'لحم أحمر + خضار', 'dinner' => 'سمك + سبانخ', 'snack' => 'برتقالة'],
                    ['day' => 'الإثنين', 'breakfast' => 'توست + زبدة فول سوداني', 'lunch' => 'فاصوليا + سلطة', 'dinner' => 'دجاج + سلطة', 'snack' => 'تين'],
                    ['day' => 'الثلاثاء', 'breakfast' => 'زبادي + شوفان', 'lunch' => 'كبدة + أرز', 'dinner' => 'عدس + خبز', 'snack' => 'تمر'],
                    ['day' => 'الأربعاء', 'breakfast' => 'عجة بالسبانخ', 'lunch' => 'لحم + سلطة ورقية', 'dinner' => 'سمك مشوي', 'snack' => 'عصير رمان'],
                    ['day' => 'الخميس', 'breakfast' => 'شوفان + عسل', 'lunch' => 'فول + سلطة', 'dinner' => 'دجاج + بروكلي', 'snack' => 'لوز + تمر'],
                    ['day' => 'الجمعة', 'breakfast' => 'بيض + سبانخ', 'lunch' => 'كبدة + خضار', 'dinner' => 'لحم + سلطة', 'snack' => 'تفاحة']
                ]
            ],
            'forbidden' => ['الشاي والقهوة مع الوجبات', 'منتجات الألبان مع مصادر الحديد', 'الأطعمة الغنية بالكالسيوم وقت الحديد', 'الإفراط في النخالة', 'المشروبات الغازية', 'الأطعمة المصنعة'],
            'exercises' => [
                ['name' => 'مشي خفيف', 'duration' => '20 دقيقة', 'benefit' => 'تنشيط الدورة الدموية'],
                ['name' => 'يوغا لطيفة', 'duration' => '15 دقيقة', 'benefit' => 'استرخاء'],
                ['name' => 'تمارين تنفس', 'duration' => 'يومياً', 'benefit' => 'تحسين الأكسجة'],
                ['name' => 'تجنب الإجهاد الشديد', 'duration' => '-', 'benefit' => 'الحفاظ على الطاقة'],
                ['name' => 'نوم كافٍ', 'duration' => '8 ساعات', 'benefit' => 'تجديد الخلايا']
            ],
            'tracking' => ['التاريخ', 'الهيموجلوبين', 'الحديد', 'الطاقة 1-10', 'الأعراض', 'ملاحظات']
        ],
        'en' => [
            'title' => 'Anemia',
            'subtitle' => 'Boost iron and energy levels',
            'cause' => [
                'main' => 'Anemia occurs due to a deficiency of red blood cells or hemoglobin.',
                'factors' => ['Iron deficiency', 'Vitamin B12 deficiency', 'Folate deficiency', 'Poor absorption', 'Chronic blood loss', 'Some chronic diseases']
            ],
            'diet' => [
                'week1' => [
                    ['day' => 'Saturday', 'breakfast' => 'Eggs + spinach + whole bread', 'lunch' => 'Liver with onions + salad + lemon', 'dinner' => 'Red meat + lentils', 'snack' => 'Dates + almonds'],
                    ['day' => 'Sunday', 'breakfast' => 'Oatmeal + dates + honey', 'lunch' => 'Grilled meat + spinach + pomegranate', 'dinner' => 'Fish + salad', 'snack' => 'Fresh orange juice'],
                    ['day' => 'Monday', 'breakfast' => 'Toast + peanut butter', 'lunch' => 'Red beans + rice + salad', 'dinner' => 'Chicken + broccoli', 'snack' => 'Dried figs'],
                    ['day' => 'Tuesday', 'breakfast' => 'Eggs + bell pepper + tomato', 'lunch' => 'Liver + leafy salad', 'dinner' => 'Lentils + whole bread', 'snack' => 'Orange'],
                    ['day' => 'Wednesday', 'breakfast' => 'Yogurt + dates + oats', 'lunch' => 'Red meat + vegetables', 'dinner' => 'Fish + spinach', 'snack' => 'Almonds + dates'],
                    ['day' => 'Thursday', 'breakfast' => 'Spinach omelet', 'lunch' => 'Beans + salad + lemon', 'dinner' => 'Chicken + leafy salad', 'snack' => 'Pomegranate juice'],
                    ['day' => 'Friday', 'breakfast' => 'Oatmeal + honey + nuts', 'lunch' => 'Liver + rice + salad', 'dinner' => 'Meat + lentils', 'snack' => 'Apple + almonds']
                ],
                'week2' => [
                    ['day' => 'Saturday', 'breakfast' => 'Eggs + spinach', 'lunch' => 'Meat + salad', 'dinner' => 'Lentils + bread', 'snack' => 'Dates'],
                    ['day' => 'Sunday', 'breakfast' => 'Oatmeal + dates', 'lunch' => 'Liver + vegetables', 'dinner' => 'Fish + salad', 'snack' => 'Orange'],
                    ['day' => 'Monday', 'breakfast' => 'Toast + eggs', 'lunch' => 'Beans + rice', 'dinner' => 'Chicken + broccoli', 'snack' => 'Almonds'],
                    ['day' => 'Tuesday', 'breakfast' => 'Yogurt + oats', 'lunch' => 'Red meat + spinach', 'dinner' => 'Large salad', 'snack' => 'Figs'],
                    ['day' => 'Wednesday', 'breakfast' => 'Omelet + vegetables', 'lunch' => 'Liver + salad', 'dinner' => 'Lentils + bread', 'snack' => 'Orange juice'],
                    ['day' => 'Thursday', 'breakfast' => 'Oatmeal + honey', 'lunch' => 'Meat + vegetables', 'dinner' => 'Fish + salad', 'snack' => 'Dates + almonds'],
                    ['day' => 'Friday', 'breakfast' => 'Eggs + spinach', 'lunch' => 'Beans + salad', 'dinner' => 'Chicken + broccoli', 'snack' => 'Pomegranate']
                ],
                'week3' => [
                    ['day' => 'Saturday', 'breakfast' => 'Oatmeal + dates', 'lunch' => 'Liver + salad', 'dinner' => 'Meat + lentils', 'snack' => 'Almonds'],
                    ['day' => 'Sunday', 'breakfast' => 'Eggs + whole bread', 'lunch' => 'Red meat + vegetables', 'dinner' => 'Fish + spinach', 'snack' => 'Orange'],
                    ['day' => 'Monday', 'breakfast' => 'Toast + peanut butter', 'lunch' => 'Beans + salad', 'dinner' => 'Chicken + salad', 'snack' => 'Figs'],
                    ['day' => 'Tuesday', 'breakfast' => 'Yogurt + oats', 'lunch' => 'Liver + rice', 'dinner' => 'Lentils + bread', 'snack' => 'Dates'],
                    ['day' => 'Wednesday', 'breakfast' => 'Spinach omelet', 'lunch' => 'Meat + leafy salad', 'dinner' => 'Grilled fish', 'snack' => 'Pomegranate juice'],
                    ['day' => 'Thursday', 'breakfast' => 'Oatmeal + honey', 'lunch' => 'Beans + salad', 'dinner' => 'Chicken + broccoli', 'snack' => 'Almonds + dates'],
                    ['day' => 'Friday', 'breakfast' => 'Eggs + spinach', 'lunch' => 'Liver + vegetables', 'dinner' => 'Meat + salad', 'snack' => 'Apple']
                ]
            ],
            'forbidden' => ['Tea and coffee with meals', 'Dairy with iron sources', 'High-calcium foods at iron meals', 'Excess bran', 'Sodas', 'Processed foods'],
            'exercises' => [
                ['name' => 'Light walking', 'duration' => '20 min', 'benefit' => 'Boost circulation'],
                ['name' => 'Gentle yoga', 'duration' => '15 min', 'benefit' => 'Relaxation'],
                ['name' => 'Breathing exercises', 'duration' => 'Daily', 'benefit' => 'Improve oxygenation'],
                ['name' => 'Avoid heavy exertion', 'duration' => '-', 'benefit' => 'Preserve energy'],
                ['name' => 'Adequate sleep', 'duration' => '8 hours', 'benefit' => 'Cell regeneration']
            ],
            'tracking' => ['Date', 'Hemoglobin', 'Iron', 'Energy 1-10', 'Symptoms', 'Notes']
        ]
    ],
    'reflux' => [
        'icon' => '🤢',
        'gradient' => 'linear-gradient(135deg, #f97316, #ea580c)',
        'color' => '#f97316',
        'ar' => [
            'title' => 'حرقة المعدة وارتجاع المريء',
            'subtitle' => 'تهدئة المعدة وتجنب المحفزات',
            'cause' => [
                'main' => 'ارتجاع المريء يحدث عند ارتخاء الصمام السفلي للمريء.',
                'factors' => ['السمنة', 'الوجبات الكبيرة', 'النوم بعد الأكل', 'التدخين', 'القهوة والحمضيات', 'الأطعمة الحارة', 'الحمل']
            ],
            'diet' => [
                'week1' => [
                    ['day' => 'السبت', 'breakfast' => 'شوفان + موز + حليب لوز', 'lunch' => 'صدر دجاج مشوي + أرز + خضار مسلوقة', 'dinner' => 'سمك مشوي + بطاطا', 'snack' => 'كمثرى + خبز محمص'],
                    ['day' => 'الأحد', 'breakfast' => 'توست + جبنة خفيفة', 'lunch' => 'سمك + كوسا + أرز', 'dinner' => 'شوربة خضار', 'snack' => 'تفاحة'],
                    ['day' => 'الإثنين', 'breakfast' => 'زبادي قليل الدسم + شوفان', 'lunch' => 'دجاج + بطاطا حلوة + سلطة خفيفة', 'dinner' => 'عجة بالكوسا', 'snack' => 'موزة'],
                    ['day' => 'الثلاثاء', 'breakfast' => 'شوفان + تفاح مطبوخ', 'lunch' => 'سمك + أرز + جزر', 'dinner' => 'صدر دجاج + خضار', 'snack' => 'خبز كامل + جبنة'],
                    ['day' => 'الأربعاء', 'breakfast' => 'توست + أفوكادو', 'lunch' => 'لحم مشوي قليل الدهن + خضار', 'dinner' => 'شوربة عدس خفيفة', 'snack' => 'كمثرى'],
                    ['day' => 'الخميس', 'breakfast' => 'زبادي + موز', 'lunch' => 'دجاج + كوسا + أرز', 'dinner' => 'سمك مشوي', 'snack' => 'بسكويت شوفان'],
                    ['day' => 'الجمعة', 'breakfast' => 'شوفان + حليب لوز', 'lunch' => 'سمك + بطاطا + سلطة خفيفة', 'dinner' => 'خضار مسلوقة', 'snack' => 'تفاحة']
                ],
                'week2' => [
                    ['day' => 'السبت', 'breakfast' => 'توست + جبنة', 'lunch' => 'دجاج + أرز', 'dinner' => 'سمك + خضار', 'snack' => 'موزة'],
                    ['day' => 'الأحد', 'breakfast' => 'شوفان + موز', 'lunch' => 'سمك + بطاطا', 'dinner' => 'شوربة خضار', 'snack' => 'كمثرى'],
                    ['day' => 'الإثنين', 'breakfast' => 'زبادي + شوفان', 'lunch' => 'لحم + كوسا', 'dinner' => 'دجاج + سلطة', 'snack' => 'تفاحة'],
                    ['day' => 'الثلاثاء', 'breakfast' => 'توست + أفوكادو', 'lunch' => 'دجاج + خضار مسلوقة', 'dinner' => 'سمك مشوي', 'snack' => 'خبز محمص'],
                    ['day' => 'الأربعاء', 'breakfast' => 'شوفان + تفاح', 'lunch' => 'سمك + أرز', 'dinner' => 'عجة + خضار', 'snack' => 'موزة'],
                    ['day' => 'الخميس', 'breakfast' => 'زبادي + موز', 'lunch' => 'لحم + بطاطا', 'dinner' => 'شوربة عدس', 'snack' => 'كمثرى'],
                    ['day' => 'الجمعة', 'breakfast' => 'توست + جبنة', 'lunch' => 'دجاج + كوسا', 'dinner' => 'سمك + سلطة', 'snack' => 'تفاحة']
                ],
                'week3' => [
                    ['day' => 'السبت', 'breakfast' => 'شوفان + حليب لوز', 'lunch' => 'سمك + خضار', 'dinner' => 'دجاج + أرز', 'snack' => 'موزة'],
                    ['day' => 'الأحد', 'breakfast' => 'توست + أفوكادو', 'lunch' => 'دجاج + بطاطا حلوة', 'dinner' => 'شوربة خضار', 'snack' => 'تفاحة'],
                    ['day' => 'الإثنين', 'breakfast' => 'زبادي + شوفان', 'lunch' => 'لحم + كوسا', 'dinner' => 'سمك مشوي', 'snack' => 'كمثرى'],
                    ['day' => 'الثلاثاء', 'breakfast' => 'شوفان + موز', 'lunch' => 'سمك + أرز', 'dinner' => 'دجاج + سلطة', 'snack' => 'خبز كامل'],
                    ['day' => 'الأربعاء', 'breakfast' => 'توست + جبنة', 'lunch' => 'دجاج + خضار', 'dinner' => 'عجة + كوسا', 'snack' => 'موزة'],
                    ['day' => 'الخميس', 'breakfast' => 'زبادي + موز', 'lunch' => 'سمك + بطاطا', 'dinner' => 'شوربة عدس', 'snack' => 'تفاحة'],
                    ['day' => 'الجمعة', 'breakfast' => 'شوفان + تفاح', 'lunch' => 'لحم + سلطة', 'dinner' => 'دجاج + خضار', 'snack' => 'كمثرى']
                ]
            ],
            'forbidden' => ['القهوة والشاي القوي', 'الحمضيات والطماطم', 'الشوكولاتة والنعناع', 'الأطعمة الحارة والمقلية', 'المشروبات الغازية', 'النوم خلال 3 ساعات من الأكل', 'الوجبات الكبيرة', 'البصل والثوم النيء'],
            'exercises' => [
                ['name' => 'مشي خفيف بعد الأكل', 'duration' => '15 دقيقة', 'benefit' => 'تحسين الهضم'],
                ['name' => 'يوغا (تجنب الانحناء)', 'duration' => '20 دقيقة', 'benefit' => 'استرخاء'],
                ['name' => 'تمارين تنفس', 'duration' => 'يومياً', 'benefit' => 'تهدئة المعدة'],
                ['name' => 'تمارين كور خفيفة', 'duration' => '10 دقائق', 'benefit' => 'تقوية البطن'],
                ['name' => 'تجنب التمارين بعد الوجبة', 'duration' => '-', 'benefit' => 'منع الارتجاع']
            ],
            'tracking' => ['التاريخ', 'نوبات الحرقة', 'المحفز', 'شدة 1-10', 'الدواء', 'ملاحظات']
        ],
        'en' => [
            'title' => 'GERD & Heartburn',
            'subtitle' => 'Soothe stomach and avoid triggers',
            'cause' => [
                'main' => 'GERD occurs when the lower esophageal sphincter relaxes inappropriately.',
                'factors' => ['Obesity', 'Large meals', 'Lying down after eating', 'Smoking', 'Coffee and citrus', 'Spicy foods', 'Pregnancy']
            ],
            'diet' => [
                'week1' => [
                    ['day' => 'Saturday', 'breakfast' => 'Oatmeal + banana + almond milk', 'lunch' => 'Grilled chicken breast + rice + boiled vegetables', 'dinner' => 'Grilled fish + potato', 'snack' => 'Pear + toast'],
                    ['day' => 'Sunday', 'breakfast' => 'Toast + mild cheese', 'lunch' => 'Fish + zucchini + rice', 'dinner' => 'Vegetable soup', 'snack' => 'Apple'],
                    ['day' => 'Monday', 'breakfast' => 'Low-fat yogurt + oats', 'lunch' => 'Chicken + sweet potato + light salad', 'dinner' => 'Zucchini omelet', 'snack' => 'Banana'],
                    ['day' => 'Tuesday', 'breakfast' => 'Oatmeal + baked apple', 'lunch' => 'Fish + rice + carrots', 'dinner' => 'Chicken breast + vegetables', 'snack' => 'Whole bread + cheese'],
                    ['day' => 'Wednesday', 'breakfast' => 'Toast + avocado', 'lunch' => 'Lean grilled meat + vegetables', 'dinner' => 'Light lentil soup', 'snack' => 'Pear'],
                    ['day' => 'Thursday', 'breakfast' => 'Yogurt + banana', 'lunch' => 'Chicken + zucchini + rice', 'dinner' => 'Grilled fish', 'snack' => 'Oat biscuits'],
                    ['day' => 'Friday', 'breakfast' => 'Oatmeal + almond milk', 'lunch' => 'Fish + potato + light salad', 'dinner' => 'Boiled vegetables', 'snack' => 'Apple']
                ],
                'week2' => [
                    ['day' => 'Saturday', 'breakfast' => 'Toast + cheese', 'lunch' => 'Chicken + rice', 'dinner' => 'Fish + vegetables', 'snack' => 'Banana'],
                    ['day' => 'Sunday', 'breakfast' => 'Oatmeal + banana', 'lunch' => 'Fish + potato', 'dinner' => 'Vegetable soup', 'snack' => 'Pear'],
                    ['day' => 'Monday', 'breakfast' => 'Yogurt + oats', 'lunch' => 'Meat + zucchini', 'dinner' => 'Chicken + salad', 'snack' => 'Apple'],
                    ['day' => 'Tuesday', 'breakfast' => 'Toast + avocado', 'lunch' => 'Chicken + boiled vegetables', 'dinner' => 'Grilled fish', 'snack' => 'Toast'],
                    ['day' => 'Wednesday', 'breakfast' => 'Oatmeal + apple', 'lunch' => 'Fish + rice', 'dinner' => 'Omelet + vegetables', 'snack' => 'Banana'],
                    ['day' => 'Thursday', 'breakfast' => 'Yogurt + banana', 'lunch' => 'Meat + potato', 'dinner' => 'Lentil soup', 'snack' => 'Pear'],
                    ['day' => 'Friday', 'breakfast' => 'Toast + cheese', 'lunch' => 'Chicken + zucchini', 'dinner' => 'Fish + salad', 'snack' => 'Apple']
                ],
                'week3' => [
                    ['day' => 'Saturday', 'breakfast' => 'Oatmeal + almond milk', 'lunch' => 'Fish + vegetables', 'dinner' => 'Chicken + rice', 'snack' => 'Banana'],
                    ['day' => 'Sunday', 'breakfast' => 'Toast + avocado', 'lunch' => 'Chicken + sweet potato', 'dinner' => 'Vegetable soup', 'snack' => 'Apple'],
                    ['day' => 'Monday', 'breakfast' => 'Yogurt + oats', 'lunch' => 'Meat + zucchini', 'dinner' => 'Grilled fish', 'snack' => 'Pear'],
                    ['day' => 'Tuesday', 'breakfast' => 'Oatmeal + banana', 'lunch' => 'Fish + rice', 'dinner' => 'Chicken + salad', 'snack' => 'Whole bread'],
                    ['day' => 'Wednesday', 'breakfast' => 'Toast + cheese', 'lunch' => 'Chicken + vegetables', 'dinner' => 'Omelet + zucchini', 'snack' => 'Banana'],
                    ['day' => 'Thursday', 'breakfast' => 'Yogurt + banana', 'lunch' => 'Fish + potato', 'dinner' => 'Lentil soup', 'snack' => 'Apple'],
                    ['day' => 'Friday', 'breakfast' => 'Oatmeal + apple', 'lunch' => 'Meat + salad', 'dinner' => 'Chicken + vegetables', 'snack' => 'Pear']
                ]
            ],
            'forbidden' => ['Coffee and strong tea', 'Citrus and tomatoes', 'Chocolate and mint', 'Spicy and fried foods', 'Sodas', 'Sleeping within 3 hrs of eating', 'Large meals', 'Raw onion and garlic'],
            'exercises' => [
                ['name' => 'Light post-meal walk', 'duration' => '15 min', 'benefit' => 'Improve digestion'],
                ['name' => 'Yoga (avoid bending)', 'duration' => '20 min', 'benefit' => 'Relaxation'],
                ['name' => 'Breathing exercises', 'duration' => 'Daily', 'benefit' => 'Calm stomach'],
                ['name' => 'Light core work', 'duration' => '10 min', 'benefit' => 'Strengthen abdomen'],
                ['name' => 'Avoid exercise after meals', 'duration' => '-', 'benefit' => 'Prevent reflux']
            ],
            'tracking' => ['Date', 'Heartburn episodes', 'Trigger', 'Severity 1-10', 'Medication', 'Notes']
        ]
    ]
];

// JSON encode for JavaScript
$healthConditionsJson = json_encode($healthConditions, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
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
<style>
/* ==================== Variables ==================== */
:root {
    --card-radius: 24px;
    --glass-bg: rgba(255, 255, 255, 0.85);
    --glass-border: rgba(255, 255, 255, 0.6);
    --shadow-3d: 0 25px 50px -12px rgba(0, 0, 0, 0.15);
}

/* ==================== Page Layout ==================== */
.page-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 32px;
    flex-wrap: wrap;
    gap: 16px;
}

.page-header-left {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.lang-switch {
    display: flex;
    background: var(--surface2);
    border-radius: 16px;
    padding: 4px;
    border: 1.5px solid var(--border);
}

.lang-btn {
    border: none;
    background: transparent;
    padding: 8px 20px;
    border-radius: 12px;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    color: var(--text-muted);
    transition: all 0.3s ease;
    font-family: 'DM Sans', sans-serif;
}

.lang-btn.active {
    background: white;
    color: var(--primary);
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
}

/* ==================== Cards Grid ==================== */
.cards-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(380px, 1fr));
    gap: 28px;
    perspective: 2000px;
}

@media (max-width: 480px) {
    .cards-grid {
        grid-template-columns: 1fr;
    }
}

/* ==================== 3D Health Card ==================== */
.health-card {
    position: relative;
    background: var(--glass-bg);
    backdrop-filter: blur(20px);
    -webkit-backdrop-filter: blur(20px);
    border: 1px solid var(--glass-border);
    border-radius: var(--card-radius);
    padding: 0;
    cursor: pointer;
    transform-style: preserve-3d;
    transition: transform 0.6s cubic-bezier(0.23, 1, 0.32, 1), box-shadow 0.4s ease;
    box-shadow: 
        0 4px 6px rgba(0, 0, 0, 0.04),
        0 10px 20px rgba(0, 0, 0, 0.06),
        0 1px 0 rgba(255, 255, 255, 0.8) inset;
    overflow: hidden;
}

.health-card:hover {
    transform: translateY(-8px) rotateX(2deg);
    box-shadow: 
        0 20px 40px rgba(0, 0, 0, 0.12),
        0 30px 60px rgba(0, 0, 0, 0.08),
        0 1px 0 rgba(255, 255, 255, 0.9) inset;
}

/* Card Gradient Header */
.card-header {
    position: relative;
    padding: 28px 28px 80px;
    background: var(--card-gradient);
    overflow: hidden;
}

.card-header::before {
    content: '';
    position: absolute;
    top: -50%;
    right: -50%;
    width: 100%;
    height: 100%;
    background: radial-gradient(circle, rgba(255,255,255,0.3) 0%, transparent 60%);
    pointer-events: none;
}

.card-header::after {
    content: '';
    position: absolute;
    bottom: -2px;
    left: 0;
    right: 0;
    height: 80px;
    background: linear-gradient(to top, var(--glass-bg) 0%, transparent 100%);
}

.card-icon-wrapper {
    position: relative;
    z-index: 2;
    width: 72px;
    height: 72px;
    background: rgba(255, 255, 255, 0.95);
    border-radius: 20px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 36px;
    box-shadow: 
        0 8px 24px rgba(0, 0, 0, 0.15),
        0 2px 0 rgba(255, 255, 255, 0.8) inset;
    transform: translateZ(40px);
    transition: transform 0.4s ease;
}

.health-card:hover .card-icon-wrapper {
    transform: translateZ(60px) scale(1.05);
}

.card-title {
    position: relative;
    z-index: 2;
    font-family: 'Space Grotesk', sans-serif;
    font-size: 22px;
    font-weight: 700;
    color: white;
    margin-top: 16px;
    text-shadow: 0 2px 4px rgba(0, 0, 0, 0.2);
}

.card-subtitle {
    position: relative;
    z-index: 2;
    font-size: 13px;
    color: rgba(255, 255, 255, 0.9);
    margin-top: 6px;
}

/* Card Body */
.card-body {
    padding: 24px 28px 28px;
    position: relative;
}

.card-description {
    font-size: 14px;
    color: var(--text-muted);
    line-height: 1.7;
    margin-bottom: 20px;
}

/* Feature Tags */
.card-tags {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 24px;
}

.card-tag {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 8px 14px;
    background: var(--surface2);
    border: 1px solid var(--border);
    border-radius: 12px;
    font-size: 12px;
    font-weight: 600;
    color: var(--text);
    transition: all 0.3s ease;
}

.card-tag i {
    font-size: 11px;
    color: var(--primary);
}

.health-card:hover .card-tag {
    background: white;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.06);
}

/* Card Action Button */
.card-action {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    padding: 14px 24px;
    background: var(--card-gradient);
    color: white;
    border-radius: 14px;
    font-size: 14px;
    font-weight: 700;
    text-decoration: none;
    transition: all 0.3s ease;
    box-shadow: 0 4px 16px rgba(0, 0, 0, 0.15);
}

.card-action:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.2);
}

.card-action i {
    transition: transform 0.3s ease;
}

.health-card:hover .card-action i {
    transform: translateX(4px);
}

html[dir="rtl"] .health-card:hover .card-action i {
    transform: translateX(-4px) scaleX(-1);
}

html[dir="rtl"] .card-action i {
    transform: scaleX(-1);
}

/* Shine Effect */
.card-shine {
    position: absolute;
    top: 0;
    left: -100%;
    width: 100%;
    height: 100%;
    background: linear-gradient(
        120deg,
        transparent 30%,
        rgba(255, 255, 255, 0.4) 50%,
        transparent 70%
    );
    transition: left 0.8s ease;
    pointer-events: none;
}

.health-card:hover .card-shine {
    left: 100%;
}

/* ==================== Modal Styles ==================== */
.modal-overlay {
    position: fixed;
    inset: 0;
    background: rgba(26, 39, 68, 0.5);
    backdrop-filter: blur(8px);
    -webkit-backdrop-filter: blur(8px);
    z-index: 10000;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 20px;
    opacity: 0;
    transition: opacity 0.3s ease;
}

.modal-overlay.show {
    display: flex;
    opacity: 1;
}

.modal-container {
    background: white;
    border-radius: 24px;
    width: 100%;
    max-width: 1000px;
    max-height: 90vh;
    display: flex;
    flex-direction: column;
    box-shadow: 0 25px 80px rgba(0, 0, 0, 0.25);
    animation: modalSlideIn 0.4s cubic-bezier(0.34, 1.56, 0.64, 1);
    overflow: hidden;
}

@keyframes modalSlideIn {
    from {
        transform: translateY(30px) scale(0.95);
        opacity: 0;
    }
    to {
        transform: translateY(0) scale(1);
        opacity: 1;
    }
}

/* Modal Header */
.modal-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 24px 28px;
    border-bottom: 1px solid var(--border);
    background: var(--surface2);
}

.modal-header-left {
    display: flex;
    align-items: center;
    gap: 16px;
}

.modal-icon {
    width: 56px;
    height: 56px;
    border-radius: 16px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 28px;
    color: white;
}

.modal-title-area h2 {
    font-family: 'Space Grotesk', sans-serif;
    font-size: 20px;
    font-weight: 700;
    color: var(--text);
    margin: 0;
}

.modal-title-area p {
    font-size: 13px;
    color: var(--text-muted);
    margin: 4px 0 0;
}

.modal-close {
    width: 40px;
    height: 40px;
    border: none;
    background: white;
    border-radius: 12px;
    font-size: 18px;
    color: var(--text-muted);
    cursor: pointer;
    transition: all 0.2s ease;
    display: flex;
    align-items: center;
    justify-content: center;
}

.modal-close:hover {
    background: #fee2e2;
    color: #ef4444;
}

/* Modal Tabs */
.modal-tabs {
    display: flex;
    gap: 4px;
    padding: 16px 28px;
    background: white;
    border-bottom: 1px solid var(--border);
    overflow-x: auto;
}

.modal-tabs::-webkit-scrollbar {
    height: 4px;
}

.modal-tabs::-webkit-scrollbar-thumb {
    background: var(--border);
    border-radius: 4px;
}

.tab-btn {
    padding: 12px 20px;
    border: none;
    background: transparent;
    font-size: 13px;
    font-weight: 700;
    color: var(--text-muted);
    cursor: pointer;
    border-radius: 12px;
    white-space: nowrap;
    transition: all 0.3s ease;
    font-family: 'DM Sans', sans-serif;
}

.tab-btn:hover {
    background: var(--surface2);
    color: var(--text);
}

.tab-btn.active {
    background: var(--primary);
    color: white;
}

/* Modal Body */
.modal-body {
    flex: 1;
    overflow-y: auto;
    padding: 28px;
}

/* Tab Panes */
.tab-pane {
    display: none;
}

.tab-pane.active {
    display: block;
    animation: fadeIn 0.3s ease;
}

@keyframes fadeIn {
    from { opacity: 0; transform: translateY(10px); }
    to { opacity: 1; transform: translateY(0); }
}

/* Cause Section */
.cause-section {
    background: linear-gradient(135deg, rgba(0, 180, 216, 0.08), rgba(46, 196, 182, 0.05));
    border: 1px solid rgba(0, 180, 216, 0.2);
    border-radius: 20px;
    padding: 24px;
}

.cause-main {
    font-size: 16px;
    line-height: 1.8;
    color: var(--text);
    margin-bottom: 20px;
}

.cause-factors {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
    gap: 12px;
}

.cause-factor {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 12px 16px;
    background: white;
    border-radius: 12px;
    font-size: 13px;
    color: var(--text);
    border: 1px solid var(--border);
}

.cause-factor i {
    color: var(--primary);
    font-size: 14px;
}

/* Diet Week Tables */
.week-selector {
    display: flex;
    gap: 8px;
    margin-bottom: 20px;
}

.week-btn {
    padding: 10px 20px;
    border: 2px solid var(--border);
    background: white;
    border-radius: 12px;
    font-size: 13px;
    font-weight: 700;
    color: var(--text-muted);
    cursor: pointer;
    transition: all 0.3s ease;
    font-family: 'DM Sans', sans-serif;
}

.week-btn.active {
    border-color: var(--primary);
    background: var(--primary);
    color: white;
}

.diet-table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
    border-radius: 16px;
    overflow: hidden;
    border: 1px solid var(--border);
}

.diet-table th {
    background: var(--surface2);
    padding: 16px;
    font-size: 12px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    color: var(--text-muted);
    text-align: left;
    border-bottom: 2px solid var(--border);
}

html[dir="rtl"] .diet-table th {
    text-align: right;
}

.diet-table td {
    padding: 16px;
    font-size: 14px;
    color: var(--text);
    border-bottom: 1px solid var(--border);
    vertical-align: top;
    line-height: 1.6;
}

.diet-table tr:last-child td {
    border-bottom: none;
}

.diet-table tr:hover td {
    background: rgba(0, 180, 216, 0.03);
}

.day-cell {
    font-weight: 700;
    color: var(--primary);
    width: 100px;
}

.meal-label {
    font-weight: 600;
    color: var(--primary);
    font-size: 12px;
    text-transform: uppercase;
    margin-bottom: 4px;
}

/* Forbidden Items */
.forbidden-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
    gap: 12px;
}

.forbidden-item {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    padding: 16px;
    background: linear-gradient(135deg, rgba(239, 68, 68, 0.06), rgba(239, 68, 68, 0.02));
    border: 1px solid rgba(239, 68, 68, 0.15);
    border-radius: 14px;
    font-size: 14px;
    line-height: 1.6;
    color: var(--text);
}

.forbidden-item i {
    color: #ef4444;
    font-size: 16px;
    margin-top: 2px;
    flex-shrink: 0;
}

/* Exercise List */
.exercise-list {
    display: flex;
    flex-direction: column;
    gap: 14px;
}

.exercise-item {
    display: flex;
    align-items: flex-start;
    gap: 16px;
    padding: 20px;
    background: var(--surface2);
    border: 1px solid var(--border);
    border-radius: 16px;
    transition: all 0.3s ease;
}

.exercise-item:hover {
    background: white;
    box-shadow: 0 4px 16px rgba(0, 0, 0, 0.06);
}

.exercise-icon {
    width: 48px;
    height: 48px;
    background: linear-gradient(135deg, var(--primary-light), var(--secondary));
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 20px;
    flex-shrink: 0;
}

.exercise-content {
    flex: 1;
}

.exercise-name {
    font-weight: 700;
    color: var(--text);
    font-size: 15px;
    margin-bottom: 4px;
}

.exercise-duration {
    font-size: 13px;
    color: var(--primary);
    font-weight: 600;
    margin-bottom: 6px;
}

.exercise-benefit {
    font-size: 13px;
    color: var(--text-muted);
    line-height: 1.5;
}

/* Tracking Table */
.tracking-section {
    background: white;
    border: 1px solid var(--border);
    border-radius: 16px;
    overflow: hidden;
}

.tracking-table {
    width: 100%;
    border-collapse: collapse;
}

.tracking-table th {
    background: var(--surface2);
    padding: 14px 12px;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    color: var(--text-muted);
    border-bottom: 2px solid var(--border);
    text-align: left;
}

html[dir="rtl"] .tracking-table th {
    text-align: right;
}

.tracking-table td {
    padding: 8px 10px;
    border-bottom: 1px solid var(--border);
}

.tracking-table input {
    width: 100%;
    padding: 10px 12px;
    border: 1.5px solid var(--border);
    border-radius: 10px;
    font-size: 13px;
    font-family: 'DM Sans', sans-serif;
    transition: all 0.2s ease;
}

.tracking-table input:focus {
    outline: none;
    border-color: var(--primary);
    box-shadow: 0 0 0 3px rgba(0, 180, 216, 0.1);
}

.tracking-actions {
    display: flex;
    gap: 12px;
    padding: 20px;
    background: var(--surface2);
    border-top: 1px solid var(--border);
}

.track-btn {
    padding: 12px 24px;
    border: none;
    border-radius: 12px;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    font-family: 'DM Sans', sans-serif;
    transition: all 0.2s ease;
}

.track-btn-primary {
    background: linear-gradient(135deg, var(--primary-light), var(--secondary));
    color: white;
}

.track-btn-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(0, 180, 216, 0.3);
}

.track-btn-ghost {
    background: white;
    color: var(--text-muted);
    border: 1px solid var(--border);
}

.track-btn-ghost:hover {
    background: var(--surface2);
}

/* Toast Notification */
.toast {
    position: fixed;
    bottom: 28px;
    right: 28px;
    padding: 16px 24px;
    background: var(--primary);
    color: white;
    border-radius: 14px;
    font-size: 14px;
    font-weight: 600;
    z-index: 20000;
    opacity: 0;
    transform: translateY(20px);
    transition: all 0.3s ease;
    pointer-events: none;
    box-shadow: 0 8px 24px rgba(0, 180, 216, 0.3);
}

.toast.show {
    opacity: 1;
    transform: translateY(0);
}

/* Responsive */
@media (max-width: 768px) {
    .modal-container {
        max-height: 95vh;
        border-radius: 20px 20px 0 0;
        margin-top: auto;
    }
    
    .modal-tabs {
        padding: 12px 20px;
    }
    
    .tab-btn {
        padding: 10px 16px;
        font-size: 12px;
    }
    
    .modal-body {
        padding: 20px;
    }
    
    .cause-factors,
    .forbidden-grid {
        grid-template-columns: 1fr;
    }
    
    .diet-table {
        font-size: 13px;
    }
    
    .diet-table th,
    .diet-table td {
        padding: 12px;
    }
}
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
                <input type="text" placeholder="Physical Health Programs" readonly style="cursor:default">
            </div>
            <div class="topnav-right">
                <a href="ai_assistant.php" class="icon-btn" data-link title="Ask AI"><i class="fa-solid fa-robot"></i></a>
            </div>
        </header>

        <div class="page-content">
            <div class="page-header">
                <div class="page-header-left">
                    <div class="page-title" id="pageTitle">البرامج الصحية</div>
                    <div class="page-subtitle" id="pageSubtitle">برامج شاملة لكل حالة صحية - سبب، غذاء 3 أسابيع، ممنوعات، تمارين، ومتابعة</div>
                </div>
                <div class="lang-switch">
                    <button type="button" class="lang-btn active" id="btnAr" onclick="setLang('ar')">عربي</button>
                    <button type="button" class="lang-btn" id="btnEn" onclick="setLang('en')">EN</button>
                </div>
            </div>

            <div class="cards-grid" id="cardsGrid"></div>
        </div>
    </div>
</div>

<!-- Modal -->
<div id="modalOverlay" class="modal-overlay" onclick="closeModal(event)">
    <div class="modal-container" onclick="event.stopPropagation()">
        <div class="modal-header">
            <div class="modal-header-left">
                <div class="modal-icon" id="modalIcon"></div>
                <div class="modal-title-area">
                    <h2 id="modalTitle"></h2>
                    <p id="modalSubtitle"></p>
                </div>
            </div>
            <button type="button" class="modal-close" onclick="closeModal(event)">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
        <div class="modal-tabs" id="modalTabs"></div>
        <div class="modal-body" id="modalBody"></div>
    </div>
</div>

<script>
// Health conditions data
const healthConditions = <?= $healthConditionsJson ?>;
let currentLang = 'ar';
let currentCondition = null;
let currentWeek = 1;

// UI Labels
const UI = {
    ar: {
        pageTitle: 'البرامج الصحية',
        pageSubtitle: 'برامج شاملة لكل حالة صحية - سبب، غذاء 3 أسابيع، ممنوعات، تمارين، ومتابعة',
        tags: { cause: 'السبب', diet: 'الغذاء', forbidden: 'ممنوعات', exercise: 'تمارين', tracking: 'متابعة' },
        tabs: { cause: 'السبب', diet: 'جدول الغذاء', forbidden: 'أطعمة ممنوعة', exercise: 'التمارين', tracking: 'جدول المتابعة' },
        action: 'فتح البرنامج الكامل',
        causeTitle: 'الأسباب وعوامل الخطر',
        weeks: ['الأسبوع الأول', 'الأسبوع الثاني', 'الأسبوع الثالث'],
        dietCols: { day: 'اليوم', breakfast: 'الفطور', lunch: 'الغداء', dinner: 'العشاء', snack: 'وجبة خفيفة' },
        forbiddenTitle: 'أطعمة يجب تجنبها',
        exerciseTitle: 'التمارين المقترحة',
        trackingTitle: 'جدول المتابعة اليومية',
        trackingHint: 'سجّل قياساتك يومياً - تُحفظ محلياً في متصفحك',
        addRow: '+ إضافة صف',
        saveTracking: 'حفظ البيانات',
        saved: 'تم الحفظ بنجاح'
    },
    en: {
        pageTitle: 'Health Programs',
        pageSubtitle: 'Comprehensive programs for each condition - cause, 3-week diet, forbidden foods, exercises, tracking',
        tags: { cause: 'Cause', diet: 'Diet', forbidden: 'Forbidden', exercise: 'Exercise', tracking: 'Tracking' },
        tabs: { cause: 'Cause', diet: 'Diet Plan', forbidden: 'Forbidden Foods', exercise: 'Exercises', tracking: 'Tracking Table' },
        action: 'Open Full Program',
        causeTitle: 'Causes & Risk Factors',
        weeks: ['Week 1', 'Week 2', 'Week 3'],
        dietCols: { day: 'Day', breakfast: 'Breakfast', lunch: 'Lunch', dinner: 'Dinner', snack: 'Snack' },
        forbiddenTitle: 'Foods to Avoid',
        exerciseTitle: 'Recommended Exercises',
        trackingTitle: 'Daily Tracking Table',
        trackingHint: 'Log your measurements daily - saved locally in your browser',
        addRow: '+ Add Row',
        saveTracking: 'Save Data',
        saved: 'Saved successfully'
    }
};

// Initialize
function init() {
    renderCards();
    updatePageText();
}

// Set language
function setLang(lang) {
    currentLang = lang;
    document.getElementById('btnAr').classList.toggle('active', lang === 'ar');
    document.getElementById('btnEn').classList.toggle('active', lang === 'en');
    document.documentElement.setAttribute('dir', lang === 'ar' ? 'rtl' : 'ltr');
    updatePageText();
    renderCards();
    
    if (currentCondition) {
        renderModal(currentCondition);
    }
}

// Update page text
function updatePageText() {
    const L = UI[currentLang];
    document.getElementById('pageTitle').textContent = L.pageTitle;
    document.getElementById('pageSubtitle').textContent = L.pageSubtitle;
}

// Render cards
function renderCards() {
    const grid = document.getElementById('cardsGrid');
    const L = UI[currentLang];
    
    grid.innerHTML = Object.keys(healthConditions).map(key => {
        const cond = healthConditions[key];
        const data = cond[currentLang];
        
        return `
            <div class="health-card" style="--card-gradient: ${cond.gradient}" onclick="openModal('${key}')">
                <div class="card-shine"></div>
                <div class="card-header">
                    <div class="card-icon-wrapper">${cond.icon}</div>
                    <div class="card-title">${data.title}</div>
                    <div class="card-subtitle">${data.subtitle}</div>
                </div>
                <div class="card-body">
                    <div class="card-description">${data.cause.main.substring(0, 100)}...</div>
                    <div class="card-tags">
                        <span class="card-tag"><i class="fa-solid fa-circle-info"></i> ${L.tags.cause}</span>
                        <span class="card-tag"><i class="fa-solid fa-utensils"></i> ${L.tags.diet}</span>
                        <span class="card-tag"><i class="fa-solid fa-ban"></i> ${L.tags.forbidden}</span>
                        <span class="card-tag"><i class="fa-solid fa-dumbbell"></i> ${L.tags.exercise}</span>
                        <span class="card-tag"><i class="fa-solid fa-chart-line"></i> ${L.tags.tracking}</span>
                    </div>
                    <div class="card-action">
                        <span>${L.action}</span>
                        <i class="fa-solid fa-arrow-right"></i>
                    </div>
                </div>
            </div>
        `;
    }).join('');
}

// Open modal
function openModal(key) {
    currentCondition = key;
    currentWeek = 1;
    renderModal(key);
    
    const overlay = document.getElementById('modalOverlay');
    overlay.style.display = 'flex';
    requestAnimationFrame(() => overlay.classList.add('show'));
}

// Close modal
function closeModal(e) {
    if (e && e.target !== document.getElementById('modalOverlay') && !e.target.closest('.modal-close')) return;
    
    const overlay = document.getElementById('modalOverlay');
    overlay.classList.remove('show');
    setTimeout(() => {
        overlay.style.display = 'none';
        currentCondition = null;
    }, 300);
}

// Render modal content
function renderModal(key) {
    const cond = healthConditions[key];
    const data = cond[currentLang];
    const L = UI[currentLang];
    
    // Header
    document.getElementById('modalIcon').innerHTML = cond.icon;
    document.getElementById('modalIcon').style.background = cond.gradient;
    document.getElementById('modalTitle').textContent = data.title;
    document.getElementById('modalSubtitle').textContent = data.subtitle;
    
    // Tabs
    const tabs = document.getElementById('modalTabs');
    const tabKeys = ['cause', 'diet', 'forbidden', 'exercise', 'tracking'];
    tabs.innerHTML = tabKeys.map((t, i) => 
        `<button class="tab-btn ${i === 0 ? 'active' : ''}" onclick="setTab('${t}')">${L.tabs[t]}</button>`
    ).join('');
    
    // Body
    renderTabContent('cause', key);
}

// Set active tab
function setTab(tabName) {
    document.querySelectorAll('.tab-btn').forEach((btn, i) => {
        btn.classList.toggle('active', btn.textContent === UI[currentLang].tabs[tabName]);
    });
    renderTabContent(tabName, currentCondition);
}

// Render tab content
function renderTabContent(tabName, key) {
    const cond = healthConditions[key];
    const data = cond[currentLang];
    const L = UI[currentLang];
    const body = document.getElementById('modalBody');
    
    switch(tabName) {
        case 'cause':
            body.innerHTML = `
                <div class="cause-section">
                    <p class="cause-main">${data.cause.main}</p>
                    <div class="cause-factors">
                        ${data.cause.factors.map(f => `
                            <div class="cause-factor">
                                <i class="fa-solid fa-triangle-exclamation"></i>
                                <span>${f}</span>
                            </div>
                        `).join('')}
                    </div>
                </div>
            `;
            break;
            
        case 'diet':
            const weekData = data.diet[`week${currentWeek}`];
            body.innerHTML = `
                <div class="week-selector">
                    ${[1, 2, 3].map(w => `
                        <button class="week-btn ${currentWeek === w ? 'active' : ''}" onclick="setWeek(${w})">${L.weeks[w-1]}</button>
                    `).join('')}
                </div>
                <table class="diet-table">
                    <thead>
                        <tr>
                            <th>${L.dietCols.day}</th>
                            <th>${L.dietCols.breakfast}</th>
                            <th>${L.dietCols.lunch}</th>
                            <th>${L.dietCols.dinner}</th>
                            <th>${L.dietCols.snack}</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${weekData.map(d => `
                            <tr>
                                <td class="day-cell">${d.day}</td>
                                <td>${d.breakfast}</td>
                                <td>${d.lunch}</td>
                                <td>${d.dinner}</td>
                                <td>${d.snack}</td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            `;
            break;
            
        case 'forbidden':
            body.innerHTML = `
                <div class="forbidden-grid">
                    ${data.forbidden.map(f => `
                        <div class="forbidden-item">
                            <i class="fa-solid fa-ban"></i>
                            <span>${f}</span>
                        </div>
                    `).join('')}
                </div>
            `;
            break;
            
        case 'exercise':
            body.innerHTML = `
                <div class="exercise-list">
                    ${data.exercises.map(e => `
                        <div class="exercise-item">
                            <div class="exercise-icon">
                                <i class="fa-solid fa-dumbbell"></i>
                            </div>
                            <div class="exercise-content">
                                <div class="exercise-name">${e.name}</div>
                                <div class="exercise-duration">${e.duration}</div>
                                <div class="exercise-benefit">${e.benefit}</div>
                            </div>
                        </div>
                    `).join('')}
                </div>
            `;
            break;
            
        case 'tracking':
            const trackData = loadTrackingData(key);
            const rows = Math.max(trackData.length, 7);
            
            body.innerHTML = `
                <p style="font-size: 13px; color: var(--text-muted); margin-bottom: 16px;">${L.trackingHint}</p>
                <div class="tracking-section">
                    <table class="tracking-table">
                        <thead>
                            <tr>
                                ${data.tracking.map(col => `<th>${col}</th>`).join('')}
                            </tr>
                        </thead>
                        <tbody id="trackingBody">
                            ${Array.from({length: rows}, (_, i) => `
                                <tr>
                                    ${data.tracking.map((_, j) => `
                                        <td><input type="text" value="${trackData[i] ? trackData[i][j] || '' : ''}" data-row="${i}" data-col="${j}"></td>
                                    `).join('')}
                                </tr>
                            `).join('')}
                        </tbody>
                    </table>
                    <div class="tracking-actions">
                        <button class="track-btn track-btn-primary" onclick="addTrackingRow()">
                            <i class="fa-solid fa-plus" style="margin-right: 6px;"></i>${L.addRow}
                        </button>
                        <button class="track-btn track-btn-ghost" onclick="saveTracking()">
                            <i class="fa-solid fa-cloud-arrow-up" style="margin-right: 6px;"></i>${L.saveTracking}
                        </button>
                    </div>
                </div>
            `;
            break;
    }
}

// Set week
function setWeek(week) {
    currentWeek = week;
    setTab('diet');
}

// Load tracking data
function loadTrackingData(key) {
    try {
        return JSON.parse(localStorage.getItem(`dawakum_health_${key}`) || '[]');
    } catch(e) {
        return [];
    }
}

// Add tracking row
function addTrackingRow() {
    const tbody = document.getElementById('trackingBody');
    const data = healthConditions[currentCondition][currentLang];
    const rowIndex = tbody.children.length;
    
    const tr = document.createElement('tr');
    tr.innerHTML = data.tracking.map((_, j) => `
        <td><input type="text" value="" data-row="${rowIndex}" data-col="${j}"></td>
    `).join('');
    tbody.appendChild(tr);
}

// Save tracking
function saveTracking() {
    const rows = [];
    document.querySelectorAll('#trackingBody tr').forEach((tr, i) => {
        const row = [];
        let hasValue = false;
        tr.querySelectorAll('input').forEach(input => {
            row.push(input.value);
            if (input.value.trim()) hasValue = true;
        });
        if (hasValue) rows.push(row);
    });
    
    localStorage.setItem(`dawakum_health_${currentCondition}`, JSON.stringify(rows));
    showToast(UI[currentLang].saved);
}

// Show toast
function showToast(msg) {
    const toast = document.getElementById('toast');
    toast.textContent = msg;
    toast.classList.add('show');
    setTimeout(() => toast.classList.remove('show'), 3000);
}

// Initialize on load
document.addEventListener('DOMContentLoaded', init);

// Close modal on Escape
document.addEventListener('keydown', e => {
    if (e.key === 'Escape' && currentCondition) closeModal({target: document.getElementById('modalOverlay')});
});
</script>
</body>
</html>
