/* Physical health condition guides — AR/EN, 3-week meal plans */
const PH_DAYS_AR = ['السبت','الأحد','الإثنين','الثلاثاء','الأربعاء','الخميس','الجمعة'];
const PH_DAYS_EN = ['Saturday','Sunday','Monday','Tuesday','Wednesday','Thursday','Friday'];

function phWeek(arMeals, enMeals) {
    return {
        ar: PH_DAYS_AR.map((day, i) => ({ day, meal: arMeals[i] })),
        en: PH_DAYS_EN.map((day, i) => ({ day, meal: enMeals[i] }))
    };
}

function phGuide(icon, gradient, ar, en, weeks) {
    if (weeks) {
        ar.weeks = [weeks.w1.ar, weeks.w2.ar, weeks.w3.ar];
        en.weeks = [weeks.w1.en, weeks.w2.en, weeks.w3.en];
    }
    return { icon, gradient, ar, en };
}

const PHYSICAL_GUIDES = {
    obesity: phGuide('🏋️', 'linear-gradient(135deg, #f59e0b, #ef4444)', {
        title: 'السمنة وإدارة الوزن',
        desc: 'برنامج شامل: سبب، غذاء 3 أسابيع، ممنوعات، تمارين، ومتابعة يومية.',
        action: 'فتح البرنامج الكامل',
        cause: 'تراكم الدهون نتيجة عدم توازن السعرات، قلة الحركة، النوم السيئ، والعوامل الوراثية والهرمونية. BMI فوق 30 يُصنّف سمنة.',
        forbidden: ['المشروبات الغازية والعصائر المحلاة','الوجبات السريعة والمقلية','الحلويات والمعجنات الدسمة','الأطعمة المصنعة عالية الصوديوم','الزبدة والسمن بكميات كبيرة','الوجبات الخفيفة (شيبس، بسكويت)'],
        workout: ['كارديو 45 دقيقة 3–4 أيام (مشي سريع، دراجة، سباحة)','مقاومة يومين: قرفصاء، lunges، push-ups، plank','إطالات 10 دقائق بعد كل تمرين','استشفاء نشط يوم الجمعة (مشي خفيف)'],
        trackCols: ['التاريخ','الوزن (كغ)','السعرات','تمرين ✓','ملاحظات']
    }, {
        title: 'Obesity & Weight Management',
        desc: 'Full program: cause, 3-week diet, forbidden foods, workouts, daily tracking.',
        action: 'Open full program',
        cause: 'Fat accumulation from caloric surplus, low activity, poor sleep, and genetic/hormonal factors. BMI over 30 is classified as obesity.',
        forbidden: ['Sodas and sweetened juices','Fast food and deep-fried items','Pastries and sugary desserts','High-sodium processed foods','Large amounts of butter/ghee','Chips and packaged snacks'],
        workout: ['45 min cardio 3–4 days (brisk walk, cycling, swimming)','2 days resistance: squats, lunges, push-ups, plank','10 min stretching after each session','Active recovery Friday (light walk)'],
        trackCols: ['Date','Weight','Calories','Exercise ✓','Notes']
    }, {
        w1: phWeek(
            ['<strong>فطور:</strong> شوفان + شيا + توت<br><strong>غداء:</strong> دجاج مشوي + سلطة<br><strong>عشاء:</strong> سلمون + بروكلي بخار','<strong>فطور:</strong> بيض مسلوق + توست قمح<br><strong>غداء:</strong> كينوا + خضار مشوية<br><strong>عشاء:</strong> ديك رومي + هليون','<strong>فطور:</strong> زبادي يوناني + جوز<br><strong>غداء:</strong> أرز بني + لحم قليل دهن<br><strong>عشاء:</strong> تونة + فاصوليا','<strong>فطور:</strong> سموذي أفوكادو + سبانخ<br><strong>غداء:</strong> لفافة دجاج + حمص<br><strong>عشاء:</strong> قد مخبوز + كوسة','<strong>فطور:</strong> شوفان + حليب لوز<br><strong>غداء:</strong> شوربة عدس + سلطة<br><strong>عشاء:</strong> دجاج + بطاطا حلوة','<strong>فطور:</strong> بيض + سبانخ + فطر<br><strong>غداء:</strong> سلطة كينوا + فيتا<br><strong>عشاء:</strong> برجر قليل دهن بدون خبز','<strong>فطور:</strong> زبادي + بذور كتان<br><strong>غداء:</strong> سلمون + طحينة<br><strong>عشاء:</strong> أرز قرنبيط + جمبري'],
            ['<strong>Breakfast:</strong> Oats + chia + berries<br><strong>Lunch:</strong> Grilled chicken salad<br><strong>Dinner:</strong> Salmon + steamed broccoli','<strong>Breakfast:</strong> Boiled eggs + whole toast<br><strong>Lunch:</strong> Quinoa + roasted veg<br><strong>Dinner:</strong> Turkey + asparagus','<strong>Breakfast:</strong> Greek yogurt + walnuts<br><strong>Lunch:</strong> Brown rice + lean beef<br><strong>Dinner:</strong> Tuna + green beans','<strong>Breakfast:</strong> Avocado protein smoothie<br><strong>Lunch:</strong> Chicken wrap + hummus<br><strong>Dinner:</strong> Baked cod + zucchini','<strong>Breakfast:</strong> Oats + almond milk<br><strong>Lunch:</strong> Lentil soup + salad<br><strong>Dinner:</strong> Chicken + sweet potato','<strong>Breakfast:</strong> Eggs + spinach + mushrooms<br><strong>Lunch:</strong> Quinoa chickpea salad<br><strong>Dinner:</strong> Lean burger no bun','<strong>Breakfast:</strong> Yogurt + flax<br><strong>Lunch:</strong> Salmon tahini salad<br><strong>Dinner:</strong> Cauliflower rice + shrimp']
        ),
        w2: phWeek(
            ['<strong>فطور:</strong> توست أفوكادو + بيض<br><strong>غداء:</strong> سلطة تونة<br><strong>عشاء:</strong> دجاج مشوي + خضار','<strong>فطور:</strong> شوفان + تفاح<br><strong>غداء:</strong> شوربة خضار + صدر ديك<br><strong>عشاء:</strong> سمك مشوي + سلطة','<strong>فطور:</strong> زبادي + عسل قليل<br><strong>غداء:</strong> أرز + دجاج + فلفل<br><strong>عشاء:</strong> عجة خضار','<strong>فطور:</strong> سموذي بروتين<br><strong>غداء:</strong> سلطة عدس<br><strong>عشاء:</strong> لحم مشوي + قرنبيط','<strong>فطور:</strong> بيض + خبز حبوب<br><strong>غداء:</strong> ساندويتش ديك رومي قمح<br><strong>عشاء:</strong> سلمون + هليون','<strong>فطور:</strong> شوفان + موز<br><strong>غداء:</strong> كينوا + خضار<br><strong>عشاء:</strong> دجاج + بروكلي','<strong>فطور:</strong> فواكه + جوز<br><strong>غداء:</strong> سلطة متوسطية<br><strong>عشاء:</strong> حساء خضار + بروتين'],
            ['<strong>Breakfast:</strong> Avocado toast + eggs<br><strong>Lunch:</strong> Tuna salad<br><strong>Dinner:</strong> Grilled chicken + veg','<strong>Breakfast:</strong> Oats + apple<br><strong>Lunch:</strong> Veg soup + turkey<br><strong>Dinner:</strong> Grilled fish + salad','<strong>Breakfast:</strong> Yogurt + light honey<br><strong>Lunch:</strong> Rice + chicken + pepper<br><strong>Dinner:</strong> Veg omelet','<strong>Breakfast:</strong> Protein smoothie<br><strong>Lunch:</strong> Lentil salad<br><strong>Dinner:</strong> Lean steak + cauliflower','<strong>Breakfast:</strong> Eggs + whole grain<br><strong>Lunch:</strong> Turkey whole-wheat sandwich<br><strong>Dinner:</strong> Salmon + asparagus','<strong>Breakfast:</strong> Oats + banana<br><strong>Lunch:</strong> Quinoa bowl<br><strong>Dinner:</strong> Chicken + broccoli','<strong>Breakfast:</strong> Fruit + nuts<br><strong>Lunch:</strong> Mediterranean salad<br><strong>Dinner:</strong> Veg soup + protein']
        ),
        w3: phWeek(
            ['<strong>فطور:</strong> شوفان بروتين<br><strong>غداء:</strong> دجاج + أرز بني<br><strong>عشاء:</strong> سمك + خضار','<strong>فطور:</strong> بيض + سبانخ<br><strong>غداء:</strong> سلطة حمص<br><strong>عشاء:</strong> ديك رومي مشوي','<strong>فطور:</strong> زبادي + توت<br><strong>غداء:</strong> لفافة سمك<br><strong>عشاء:</strong> ستيك قليل دهن','<strong>فطور:</strong> سموذي أخضر<br><strong>غداء:</strong> شوربة عدس<br><strong>عشاء:</strong> دجاج + كوسة','<strong>فطور:</strong> توست + جبن قليل<br><strong>غداء:</strong> كينوا + خضار<br><strong>عشاء:</strong> سلمون مخبوز','<strong>فطور:</strong> بيض مسلوق<br><strong>غداء:</strong> سلطة دجاج<br><strong>عشاء:</strong> خضار مشوية + بروتين','<strong>فطور:</strong> فواكه طازجة<br><strong>غداء:</strong> وجبة خفيفة متوازنة<br><strong>عشاء:</strong> حساء + سلطة (يوم استرخاء)'],
            ['<strong>Breakfast:</strong> Protein oats<br><strong>Lunch:</strong> Chicken + brown rice<br><strong>Dinner:</strong> Fish + vegetables','<strong>Breakfast:</strong> Eggs + spinach<br><strong>Lunch:</strong> Chickpea salad<br><strong>Dinner:</strong> Grilled turkey','<strong>Breakfast:</strong> Yogurt + berries<br><strong>Lunch:</strong> Fish wrap<br><strong>Dinner:</strong> Lean steak','<strong>Breakfast:</strong> Green smoothie<br><strong>Lunch:</strong> Lentil soup<br><strong>Dinner:</strong> Chicken + zucchini','<strong>Breakfast:</strong> Toast + low-fat cheese<br><strong>Lunch:</strong> Quinoa + veg<br><strong>Dinner:</strong> Baked salmon','<strong>Breakfast:</strong> Boiled eggs<br><strong>Lunch:</strong> Chicken salad<br><strong>Dinner:</strong> Roasted veg + protein','<strong>Breakfast:</strong> Fresh fruit<br><strong>Lunch:</strong> Balanced light meal<br><strong>Dinner:</strong> Soup + salad (recovery day)']
        )
    }),

    diabetes: phGuide('💉', 'linear-gradient(135deg, #0096c7, #2ec4b6)', {
        title: 'السكري والتحكم بالجلوكوز',
        desc: 'استقرار السكر: سبب، 3 أسابيع، ممنوعات، تمارين، ومتابعة القراءات.',
        action: 'فتح البرنامج الكامل',
        cause: 'ارتفاع الجلوكوز بسبب مقاومة الإنسولين أو نقصه. العوامل: وراثة، سمنة، قلة النشاط، وتغذية عالية بالسكريات البسيطة.',
        forbidden: ['السكريات البيضاء والعصائر','الخبز الأبيض والأرز الأبيض بكميات كبيرة','الحلويات والآيس كريم','المشروبات المحلاة','الوجبات السريعة','الفواكه المجفرة بكميات كبيرة'],
        workout: ['150 دقيقة أسبوعياً نشاط متوسط (مشي سريع)','مقاومة 2–3 مرات لتحسين حساسية الإنسولين','لا تتمرن إذا السكر >250 أو <70','إحماء 5 دقائق وتهدئة 5 دقائق'],
        trackCols: ['التاريخ','صائم','بعد الأكل','دواء ✓','ملاحظات']
    }, {
        title: 'Diabetes & Glycemic Control',
        desc: 'Stabilize glucose: cause, 3 weeks, forbidden, exercise, readings log.',
        action: 'Open full program',
        cause: 'High blood glucose from insulin resistance or deficiency. Risk factors: genetics, obesity, inactivity, refined carbs.',
        forbidden: ['White sugar and sweet juices','Large portions white bread/rice','Candy and ice cream','Sweetened beverages','Fast food','Large amounts dried fruit'],
        workout: ['150 min/week moderate activity (brisk walk)','Resistance 2–3x for insulin sensitivity','Avoid exercise if glucose >250 or <70','5 min warm-up and cool-down'],
        trackCols: ['Date','Fasting','Post-meal','Meds ✓','Notes']
    }, {
        w1: phWeek(
            ['<strong>فطور:</strong> بيض + أفوكادو<br><strong>غداء:</strong> سلمون + كينوا<br><strong>عشاء:</strong> دجاج + فاصوليا','<strong>فطور:</strong> نخالة + لوز<br><strong>غداء:</strong> ديك رومي + خس<br><strong>عشاء:</strong> جمبري + بروكلي','<strong>فطور:</strong> شيا + جوز هند<br><strong>غداء:</strong> عدس + سلطة<br><strong>عشاء:</strong> قد + أرز قرنبيط','<strong>فطور:</strong> أومليت خضار<br><strong>غداء:</strong> دجاج + سلطة<br><strong>عشاء:</strong> ديك رومي + كوسة','<strong>فطور:</strong> بروتين شيك<br><strong>غداء:</strong> سلمون + ورقيات<br><strong>عشاء:</strong> لحم + هليون','<strong>فطور:</strong> زبادي + بذور<br><strong>غداء:</strong> تونة + بيتا قمح<br><strong>عشاء:</strong> دجاج + كرنب','<strong>فطور:</strong> توفو + سبانخ<br><strong>غداء:</strong> عدس + خضار<br><strong>عشاء:</strong> سمك + براعم'],
            ['<strong>Breakfast:</strong> Eggs + avocado<br><strong>Lunch:</strong> Salmon + quinoa<br><strong>Dinner:</strong> Chicken + beans','<strong>Breakfast:</strong> Bran + almonds<br><strong>Lunch:</strong> Turkey lettuce wrap<br><strong>Dinner:</strong> Shrimp + broccoli','<strong>Breakfast:</strong> Chia + coconut<br><strong>Lunch:</strong> Lentils + salad<br><strong>Dinner:</strong> Cod + cauliflower rice','<strong>Breakfast:</strong> Veg omelet<br><strong>Lunch:</strong> Chicken + greens<br><strong>Dinner:</strong> Turkey + squash','<strong>Breakfast:</strong> Protein shake<br><strong>Lunch:</strong> Salmon salad<br><strong>Dinner:</strong> Steak + asparagus','<strong>Breakfast:</strong> Yogurt + seeds<br><strong>Lunch:</strong> Tuna pita<br><strong>Dinner:</strong> Chicken slaw','<strong>Breakfast:</strong> Tofu + spinach<br><strong>Lunch:</strong> Lentil veg<br><strong>Dinner:</strong> Fish + sprouts']
        ),
        w2: phWeek(
            ['<strong>فطور:</strong> شوفان قليل سكر<br><strong>غداء:</strong> دجاج + خضار<br><strong>عشاء:</strong> سمك مشوي','<strong>فطور:</strong> بيض + خضار<br><strong>غداء:</strong> شوربة عدس<br><strong>عشاء:</strong> ديك رومي','<strong>فطور:</strong> زبادي<br><strong>غداء:</strong> سلطة تونة<br><strong>عشاء:</strong> لحم قليل دهن','<strong>فطور:</strong> سموذي<br><strong>غداء:</strong> كينوا + خضار<br><strong>عشاء:</strong> دجاج + بروكلي','<strong>فطور:</strong> جبن قليل + خبز حبوب<br><strong>غداء:</strong> سمك + سلطة<br><strong>عشاء:</strong> حساء خضار','<strong>فطور:</strong> بيض مسلوق<br><strong>غداء:</strong> دجاج مشوي<br><strong>عشاء:</strong> تونة + خضار','<strong>فطور:</strong> فواكه قليلة السكر<br><strong>غداء:</strong> وجبة متوازنة<br><strong>عشاء:</strong> خفيف'],
            ['<strong>Breakfast:</strong> Low-sugar oats<br><strong>Lunch:</strong> Chicken + veg<br><strong>Dinner:</strong> Grilled fish','<strong>Breakfast:</strong> Eggs + veg<br><strong>Lunch:</strong> Lentil soup<br><strong>Dinner:</strong> Turkey','<strong>Breakfast:</strong> Yogurt<br><strong>Lunch:</strong> Tuna salad<br><strong>Dinner:</strong> Lean meat','<strong>Breakfast:</strong> Smoothie<br><strong>Lunch:</strong> Quinoa veg<br><strong>Dinner:</strong> Chicken broccoli','<strong>Breakfast:</strong> Cheese + whole grain<br><strong>Lunch:</strong> Fish salad<br><strong>Dinner:</strong> Veg soup','<strong>Breakfast:</strong> Boiled eggs<br><strong>Lunch:</strong> Grilled chicken<br><strong>Dinner:</strong> Tuna veg','<strong>Breakfast:</strong> Low-sugar fruit<br><strong>Lunch:</strong> Balanced meal<br><strong>Dinner:</strong> Light']
        ),
        w3: phWeek(
            ['<strong>فطور:</strong> بروتين + دهون صحية<br><strong>غداء:</strong> ألياف + بروتين<br><strong>عشاء:</strong> خفيف','<strong>فطور:</strong> شوفان + قرفة<br><strong>غداء:</strong> دجاج + أرز بني قليل<br><strong>عشاء:</strong> سمك','<strong>فطور:</strong> بيض<br><strong>غداء:</strong> سلطة كبيرة<br><strong>عشاء:</strong> ديك رومي','<strong>فطور:</strong> زبادي + بذور<br><strong>غداء:</strong> عدس<br><strong>عشاء:</strong> خضار + بروتين','<strong>فطور:</strong> توست حبوب<br><strong>غداء:</strong> سمك<br><strong>عشاء:</strong> دجاج','<strong>فطور:</strong> سموذي أخضر<br><strong>غداء:</strong> كينوا<br><strong>عشاء:</strong> سلطة','<strong>فطور:</strong> فواكح + مكسرات<br><strong>غداء:</strong> وجبة خفيفة<br><strong>عشاء:</strong> حساء'],
            ['<strong>Breakfast:</strong> Protein + healthy fats<br><strong>Lunch:</strong> Fiber + protein<br><strong>Dinner:</strong> Light','<strong>Breakfast:</strong> Oats + cinnamon<br><strong>Lunch:</strong> Chicken + little brown rice<br><strong>Dinner:</strong> Fish','<strong>Breakfast:</strong> Eggs<br><strong>Lunch:</strong> Large salad<br><strong>Dinner:</strong> Turkey','<strong>Breakfast:</strong> Yogurt seeds<br><strong>Lunch:</strong> Lentils<br><strong>Dinner:</strong> Veg protein','<strong>Breakfast:</strong> Whole toast<br><strong>Lunch:</strong> Fish<br><strong>Dinner:</strong> Chicken','<strong>Breakfast:</strong> Green smoothie<br><strong>Lunch:</strong> Quinoa<br><strong>Dinner:</strong> Salad','<strong>Breakfast:</strong> Fruit nuts<br><strong>Lunch:</strong> Light meal<br><strong>Dinner:</strong> Soup']
        )
    }),

    hypertension: phGuide('❤️', 'linear-gradient(135deg, #3b82f6, #0077b6)', {
        title: 'ضغط الدم وحمية DASH',
        desc: 'خفض الضغط طبيعياً: سبب، DASH 3 أسابيع، ممنوعات، تمارين، متابعة.',
        action: 'فتح البرنامج الكامل',
        cause: 'ضغط مرتفع بسبب الصوديوم الزائد، السمنة، التوتر، قلة الحركة، التدخين، والعوامل الوراثية.',
        forbidden: ['الملح الزائد والمخللات','المعلبات عالية الصوديوم','اللحوم المصنعة (نقانق، بيكون)','الجبن المالح','المشروبات الطاقة','الكحول بكميات كبيرة'],
        workout: ['30–40 دقيقة مشي/جري معظم الأيام','تجنب رفع أوزان ثقيلة مع حبس النفس','يوجا أو تنفس 15 دقيقة يومياً','إطالات بعد التمرين'],
        trackCols: ['التاريخ','انقباض','انبساط','ملح ✗','ملاحظات']
    }, {
        title: 'Hypertension & DASH Diet',
        desc: 'Lower BP naturally: cause, 3-week DASH, forbidden, exercise, tracking.',
        action: 'Open full program',
        cause: 'High BP from excess sodium, obesity, stress, inactivity, smoking, and genetics.',
        forbidden: ['Excess salt and pickles','High-sodium canned foods','Processed meats','Salty cheese','Energy drinks','Heavy alcohol'],
        workout: ['30–40 min walk/jog most days','Avoid heavy straining lifts','15 min yoga or breathing daily','Stretch after exercise'],
        trackCols: ['Date','Systolic','Diastolic','Low salt ✓','Notes']
    }, {
        w1: phWeek(
            ['<strong>فطور:</strong> شوفان + موز غير مملح<br><strong>غداء:</strong> ديك رومي قمح<br><strong>عشاء:</strong> سلمون + بطاطا حلوة','<strong>فطور:</strong> زبادي + توت<br><strong>غداء:</strong> كينوا + دجاج<br><strong>عشاء:</strong> لحم خفيف + سبانخ','<strong>فطور:</strong> بيض + أفوكادو<br><strong>غداء:</strong> عدس + خضار<br><strong>عشاء:</strong> دجاج + أرز بني','<strong>فطور:</strong> سموذي قليل ملح<br><strong>غداء:</strong> تونة + خس<br><strong>عشاء:</strong> قد + كوسة','<strong>فطور:</strong> شوفان + فراولة<br><strong>غداء:</strong> سلطة + دجاج<br><strong>عشاء:</strong> ستيك + فاصوليا','<strong>فطور:</strong> بياض بيض<br><strong>غداء:</strong> ديك + جوز<br><strong>عشاء:</strong> دجاج + بروكسل','<strong>فطور:</strong> زبادي + شمام<br><strong>غداء:</strong> حمص + خضار<br><strong>عشاء:</strong> هلبوت + هليون'],
            ['<strong>Breakfast:</strong> Oats + banana unsalted<br><strong>Lunch:</strong> Turkey whole wheat<br><strong>Dinner:</strong> Salmon + sweet potato','<strong>Breakfast:</strong> Yogurt + berries<br><strong>Lunch:</strong> Quinoa chicken<br><strong>Dinner:</strong> Lean pork + spinach','<strong>Breakfast:</strong> Eggs avocado<br><strong>Lunch:</strong> Lentils veg<br><strong>Dinner:</strong> Chicken brown rice','<strong>Breakfast:</strong> Low-salt smoothie<br><strong>Lunch:</strong> Tuna lettuce<br><strong>Dinner:</strong> Cod zucchini','<strong>Breakfast:</strong> Oats strawberries<br><strong>Lunch:</strong> Salad chicken<br><strong>Dinner:</strong> Steak beans','<strong>Breakfast:</strong> Egg whites<br><strong>Lunch:</strong> Turkey walnuts<br><strong>Dinner:</strong> Chicken Brussels','<strong>Breakfast:</strong> Yogurt melon<br><strong>Lunch:</strong> Hummus veg<br><strong>Dinner:</strong> Halibut asparagus']
        ),
        w2: phWeek(
            ['<strong>فطور:</strong> شوفان + لوز<br><strong>غداء:</strong> سلطة كبيرة<br><strong>عشاء:</strong> سمك','<strong>فطور:</strong> بيض<br><strong>غداء:</strong> دجاج + خضار<br><strong>عشاء:</strong> ديك رومي','<strong>فطور:</strong> زبادي<br><strong>غداء:</strong> عدس<br><strong>عشاء:</strong> لحم قليل','<strong>فطور:</strong> فواكه<br><strong>غداء:</strong> ساندويتش قمح<br><strong>عشاء:</strong> سلمون','<strong>فطور:</strong> توست حبوب<br><strong>غداء:</strong> كينوا<br><strong>عشاء:</strong> دجاج','<strong>فطور:</strong> سموذي<br><strong>غداء:</strong> تونة<br><strong>عشاء:</strong> خضار مشوية','<strong>فطور:</strong> شوفان<br><strong>غداء:</strong> DASH خفيف<br><strong>عشاء:</strong> حساء'],
            ['<strong>Breakfast:</strong> Oats almonds<br><strong>Lunch:</strong> Large salad<br><strong>Dinner:</strong> Fish','<strong>Breakfast:</strong> Eggs<br><strong>Lunch:</strong> Chicken veg<br><strong>Dinner:</strong> Turkey','<strong>Breakfast:</strong> Yogurt<br><strong>Lunch:</strong> Lentils<br><strong>Dinner:</strong> Lean meat','<strong>Breakfast:</strong> Fruit<br><strong>Lunch:</strong> Wheat sandwich<br><strong>Dinner:</strong> Salmon','<strong>Breakfast:</strong> Whole toast<br><strong>Lunch:</strong> Quinoa<br><strong>Dinner:</strong> Chicken','<strong>Breakfast:</strong> Smoothie<br><strong>Lunch:</strong> Tuna<br><strong>Dinner:</strong> Roasted veg','<strong>Breakfast:</strong> Oats<br><strong>Lunch:</strong> Light DASH<br><strong>Dinner:</strong> Soup']
        ),
        w3: phWeek(
            ['<strong>فطور:</strong> DASH فطور<br><strong>غداء:</strong> بروتين + ألياف<br><strong>عشاء:</strong> خفيف','<strong>فطور:</strong> زبادي + بذور<br><strong>غداء:</strong> دجاج<br><strong>عشاء:</strong> سمك','<strong>فطور:</strong> بيض<br><strong>غداء:</strong> عدس<br><strong>عشاء:</strong> خضار','<strong>فطور:</strong> شوفان<br><strong>غداء:</strong> سلطة<br><strong>عشاء:</strong> ديك','<strong>فطور:</strong> فواكه<br><strong>غداء:</strong> كينوا<br><strong>عشاء:</strong> لحم خفيف','<strong>فطور:</strong> توست<br><strong>غداء:</strong> تونة<br><strong>عشاء:</strong> دجاج','<strong>فطور:</strong> استرخاء<br><strong>غداء:</strong> خفيف<br><strong>عشاء:</strong> حساء'],
            ['<strong>Breakfast:</strong> DASH breakfast<br><strong>Lunch:</strong> Protein fiber<br><strong>Dinner:</strong> Light','<strong>Breakfast:</strong> Yogurt seeds<br><strong>Lunch:</strong> Chicken<br><strong>Dinner:</strong> Fish','<strong>Breakfast:</strong> Eggs<br><strong>Lunch:</strong> Lentils<br><strong>Dinner:</strong> Vegetables','<strong>Breakfast:</strong> Oats<br><strong>Lunch:</strong> Salad<br><strong>Dinner:</strong> Turkey','<strong>Breakfast:</strong> Fruit<br><strong>Lunch:</strong> Quinoa<br><strong>Dinner:</strong> Lean meat','<strong>Breakfast:</strong> Toast<br><strong>Lunch:</strong> Tuna<br><strong>Dinner:</strong> Chicken','<strong>Breakfast:</strong> Relax<br><strong>Lunch:</strong> Light<br><strong>Dinner:</strong> Soup']
        )
    }),

    cholesterol: phGuide('🫀', 'linear-gradient(135deg, #8b5cf6, #6366f1)', {
        title: 'ارتفاع الكوليسترول',
        desc: 'خفض LDL ورفع HDL: سبب، 3 أسابيع، ممنوعات، تمارين، متابعة.',
        action: 'فتح البرنامج الكامل',
        cause: 'ارتفاع الدهون في الدم بسبة دهون مشبعة، قلة الألياف، سمنة، قلة الحركة، والعوامل الوراثية.',
        forbidden: ['اللحوم الدهنية والجلد','الأجبان الكاملة الدسم','الزبدة والقشدة','المقليات والوجبات السريعة','الكبد والنقانق','الحلويات بالدهون المتحولة'],
        workout: ['مشي سريع 40 دقيقة يومياً','سباحة أو دراجة 3 مرات أسبوعياً','تمارين مقاومة خفيفة مرتين','تجنب الخمول الطويل'],
        trackCols: ['التاريخ','LDL','HDL','دهون ✓','ملاحظات']
    }, {
        title: 'High Cholesterol',
        desc: 'Lower LDL, raise HDL: cause, 3 weeks, forbidden, exercise, tracking.',
        action: 'Open full program',
        cause: 'Elevated blood lipids from saturated fats, low fiber, obesity, inactivity, and genetics.',
        forbidden: ['Fatty meats and skin','Full-fat cheese','Butter and cream','Fried and fast food','Liver and sausages','Trans-fat pastries'],
        workout: ['40 min brisk walk daily','Swim or cycle 3x weekly','Light resistance 2x','Avoid prolonged sitting'],
        trackCols: ['Date','LDL','HDL','Healthy fats ✓','Notes']
    }, {
        w1: phWeek(
            ['<strong>فطور:</strong> شوفان + شوفان الشوفان<br><strong>غداء:</strong> سلمون<br><strong>عشاء:</strong> دجاج + خضار','<strong>فطور:</strong> بيض (قليل)<br><strong>غداء:</strong> عدس<br><strong>عشاء:</strong> سمك','<strong>فطور:</strong> زبادي قليل<br><strong>غداء:</strong> ديك رومي<br><strong>عشاء:</strong> خضار مشوية','<strong>فطور:</strong> توست حبوب<br><strong>غداء:</strong> تونة<br><strong>عشاء:</strong> لحم قليل','<strong>فطور:</strong> فواكه + جوز<br><strong>غداء:</strong> سلطة كبيرة<br><strong>عشاء:</strong> دجاج','<strong>فطور:</strong> شوفان<br><strong>غداء:</strong> فاصوليا<br><strong>عشاء:</strong> سمك','<strong>فطور:</strong> سموذي<br><strong>غداء:</strong> كينوا<br><strong>عشاء:</strong> خفيف'],
            ['<strong>Breakfast:</strong> Oats + barley<br><strong>Lunch:</strong> Salmon<br><strong>Dinner:</strong> Chicken veg','<strong>Breakfast:</strong> Eggs (moderate)<br><strong>Lunch:</strong> Lentils<br><strong>Dinner:</strong> Fish','<strong>Breakfast:</strong> Low yogurt<br><strong>Lunch:</strong> Turkey<br><strong>Dinner:</strong> Roasted veg','<strong>Breakfast:</strong> Whole toast<br><strong>Lunch:</strong> Tuna<br><strong>Dinner:</strong> Lean meat','<strong>Breakfast:</strong> Fruit nuts<br><strong>Lunch:</strong> Big salad<br><strong>Dinner:</strong> Chicken','<strong>Breakfast:</strong> Oats<br><strong>Lunch:</strong> Beans<br><strong>Dinner:</strong> Fish','<strong>Breakfast:</strong> Smoothie<br><strong>Lunch:</strong> Quinoa<br><strong>Dinner:</strong> Light']
        ),
        w2: phWeek(
            ['<strong>فطور:</strong> ألياف عالية<br><strong>غداء:</strong> أوميغا 3<br><strong>عشاء:</strong> نباتي','<strong>فطور:</strong> بيض<br><strong>غداء:</strong> دجاج<br><strong>عشاء:</strong> سمك','<strong>فطور:</strong> زبادي<br><strong>غداء:</strong> عدس<br><strong>عشاء:</strong> خضار','<strong>فطور:</strong> شوفان<br><strong>غداء:</strong> سلطة<br><strong>عشاء:</strong> ديك','<strong>فطور:</strong> مكسرات<br><strong>غداء:</strong> سمك<br><strong>عشاء:</strong> دجاج','<strong>فطور:</strong> فواكه<br><strong>غداء:</strong> حمص<br><strong>عشاء:</strong> خفيف','<strong>فطور:</strong> توست<br><strong>غداء:</strong> كينوا<br><strong>عشاء:</strong> حساء'],
            ['<strong>Breakfast:</strong> High fiber<br><strong>Lunch:</strong> Omega-3<br><strong>Dinner:</strong> Plant-based','<strong>Breakfast:</strong> Eggs<br><strong>Lunch:</strong> Chicken<br><strong>Dinner:</strong> Fish','<strong>Breakfast:</strong> Yogurt<br><strong>Lunch:</strong> Lentils<br><strong>Dinner:</strong> Vegetables','<strong>Breakfast:</strong> Oats<br><strong>Lunch:</strong> Salad<br><strong>Dinner:</strong> Turkey','<strong>Breakfast:</strong> Nuts<br><strong>Lunch:</strong> Fish<br><strong>Dinner:</strong> Chicken','<strong>Breakfast:</strong> Fruit<br><strong>Lunch:</strong> Hummus<br><strong>Dinner:</strong> Light','<strong>Breakfast:</strong> Toast<br><strong>Lunch:</strong> Quinoa<br><strong>Dinner:</strong> Soup']
        ),
        w3: phWeek(
            ['<strong>فطور:</strong> شوفان<br><strong>غداء:</strong> سلمون<br><strong>عشاء:</strong> خضار','<strong>فطور:</strong> بيض<br><strong>غداء:</strong> دجاج<br><strong>عشاء:</strong> سمك','<strong>فطور:</strong> زبادي<br><strong>غداء:</strong> عدس<br><strong>عشاء:</strong> خفيف','<strong>فطور:</strong> فواكه<br><strong>غداء:</strong> سلطة<br><strong>عشاء:</strong> ديك','<strong>فطور:</strong> مكسرات<br><strong>غداء:</strong> تونة<br><strong>عشاء:</strong> دجاج','<strong>فطور:</strong> شوفان<br><strong>غداء:</strong> خضار<br><strong>عشاء:</strong> حساء','<strong>فطور:</strong> استرخاء<br><strong>غداء:</strong> خفيف<br><strong>عشاء:</strong> سلطة'],
            ['<strong>Breakfast:</strong> Oats<br><strong>Lunch:</strong> Salmon<br><strong>Dinner:</strong> Veg','<strong>Breakfast:</strong> Eggs<br><strong>Lunch:</strong> Chicken<br><strong>Dinner:</strong> Fish','<strong>Breakfast:</strong> Yogurt<br><strong>Lunch:</strong> Lentils<br><strong>Dinner:</strong> Light','<strong>Breakfast:</strong> Fruit<br><strong>Lunch:</strong> Salad<br><strong>Dinner:</strong> Turkey','<strong>Breakfast:</strong> Nuts<br><strong>Lunch:</strong> Tuna<br><strong>Dinner:</strong> Chicken','<strong>Breakfast:</strong> Oats<br><strong>Lunch:</strong> Vegetables<br><strong>Dinner:</strong> Soup','<strong>Breakfast:</strong> Relax<br><strong>Lunch:</strong> Light<br><strong>Dinner:</strong> Salad']
        )
    }),

    anemia: phGuide('🥩', 'linear-gradient(135deg, #ec4899, #f43f5e)', {
        title: 'فقر الدم (أنيميا)',
        desc: 'رفع الحديد والطاقة: سبب، 3 أسابيع، ممنوعات، تمارين، متابعة.',
        action: 'فتح البرنامج الكامل',
        cause: 'نقص الحديد أو B12 أو حمض الفوليك يقلل الهيموجلوبين. أسباب: نزيف، حمل، غذاء ناقص، أمراض مزمنة.',
        forbidden: ['الشاي/قهوة مع الوجبات (تمنع امتصاص الحديد)','الحليب بكميات كبيرة مع الحديد','الأطعمة المعالجة فقط دون بروتين','الصودا والمشروبات السكرية','الوجبات السريعة الفقيرة','تجاوز الجرعات دون طبيب'],
        workout: ['مشي خفيف 20–30 دقيقة يومياً','يوجا أو تمارين تنفس','تجنب إجهاد شديد حتى يتحسن الهيموجلوبين','زيادة النشاط تدريجياً'],
        trackCols: ['التاريخ','طاقة 1-10','حديد ✓','دواء ✓','ملاحظات']
    }, {
        title: 'Anemia',
        desc: 'Boost iron and energy: cause, 3 weeks, forbidden, gentle exercise, tracking.',
        action: 'Open full program',
        cause: 'Low iron, B12, or folate reduces hemoglobin. Causes: bleeding, pregnancy, poor diet, chronic disease.',
        forbidden: ['Tea/coffee with meals (blocks iron)','Large milk with iron meals','Processed-only diet','Sugary sodas','Nutrient-poor fast food','Supplements without doctor'],
        workout: ['Light walk 20–30 min daily','Yoga or breathing','Avoid intense strain until Hb improves','Increase activity gradually'],
        trackCols: ['Date','Energy 1-10','Iron foods ✓','Meds ✓','Notes']
    }, {
        w1: phWeek(
            ['<strong>فطور:</strong> بيض + برتقال (فيتامين C)<br><strong>غداء:</strong> لحم أحمر قليل + سلطة<br><strong>عشاء:</strong> عدس + خضار','<strong>فطور:</strong> شوفان + بذور اليقطين<br><strong>غداء:</strong> كبد (إن وُجد) أو دجاج<br><strong>عشاء:</strong> سبانخ + سمك','<strong>فطور:</strong> زبادي + فراولة<br><strong>غداء:</strong> فاصوليا سوداء<br><strong>عشاء:</strong> ديك رومي','<strong>فطور:</strong> عصير برتقال طبيعي + توست<br><strong>غداء:</strong> لحم + أرز<br><strong>عشاء:</strong> تونة + خضار','<strong>فطور:</strong> بيض + طماطم<br><strong>غداء:</strong> شوربة عدس<br><strong>عشاء:</strong> دجاج + بروكلي','<strong>فطور:</strong> مكسرات + فواكه<br><strong>غداء:</strong> لحم مشوي<br><strong>عشاء:</strong> خضار ورقية','<strong>فطور:</strong> شوفان + حديد<br><strong>غداء:</strong> بقوليات<br><strong>عشاء:</strong> سمك'],
            ['<strong>Breakfast:</strong> Eggs + orange (vit C)<br><strong>Lunch:</strong> Lean red meat + salad<br><strong>Dinner:</strong> Lentils + veg','<strong>Breakfast:</strong> Oats + pumpkin seeds<br><strong>Lunch:</strong> Liver or chicken<br><strong>Dinner:</strong> Spinach + fish','<strong>Breakfast:</strong> Yogurt + strawberry<br><strong>Lunch:</strong> Black beans<br><strong>Dinner:</strong> Turkey','<strong>Breakfast:</strong> Natural OJ + toast<br><strong>Lunch:</strong> Meat + rice<br><strong>Dinner:</strong> Tuna veg','<strong>Breakfast:</strong> Eggs tomato<br><strong>Lunch:</strong> Lentil soup<br><strong>Dinner:</strong> Chicken broccoli','<strong>Breakfast:</strong> Nuts fruit<br><strong>Lunch:</strong> Grilled meat<br><strong>Dinner:</strong> Leafy greens','<strong>Breakfast:</strong> Iron oats<br><strong>Lunch:</strong> Legumes<br><strong>Dinner:</strong> Fish']
        ),
        w2: phWeek(
            ['<strong>فطور:</strong> بيض + فيتامين C<br><strong>غداء:</strong> لحم<br><strong>عشاء:</strong> عدس','<strong>فطور:</strong> شوفان<br><strong>غداء:</strong> دجاج<br><strong>عشاء:</strong> سبانخ','<strong>فطور:</strong> زبادي<br><strong>غداء:</strong> فاصوليا<br><strong>عشاء:</strong> سمك','<strong>فطور:</strong> فواكه<br><strong>غداء:</strong> لحم<br><strong>عشاء:</strong> خضار','<strong>فطور:</strong> بيض<br><strong>غداء:</strong> عدس<br><strong>عشاء:</strong> دجاج','<strong>فطور:</strong> مكسرات<br><strong>غداء:</strong> بقوليات<br><strong>عشاء:</strong> خفيف','<strong>فطور:</strong> شوفان<br><strong>غداء:</strong> متوازن<br><strong>عشاء:</strong> حساء'],
            ['<strong>Breakfast:</strong> Eggs + vit C<br><strong>Lunch:</strong> Meat<br><strong>Dinner:</strong> Lentils','<strong>Breakfast:</strong> Oats<br><strong>Lunch:</strong> Chicken<br><strong>Dinner:</strong> Spinach','<strong>Breakfast:</strong> Yogurt<br><strong>Lunch:</strong> Beans<br><strong>Dinner:</strong> Fish','<strong>Breakfast:</strong> Fruit<br><strong>Lunch:</strong> Meat<br><strong>Dinner:</strong> Vegetables','<strong>Breakfast:</strong> Eggs<br><strong>Lunch:</strong> Lentils<br><strong>Dinner:</strong> Chicken','<strong>Breakfast:</strong> Nuts<br><strong>Lunch:</strong> Legumes<br><strong>Dinner:</strong> Light','<strong>Breakfast:</strong> Oats<br><strong>Lunch:</strong> Balanced<br><strong>Dinner:</strong> Soup']
        ),
        w3: phWeek(
            ['<strong>فطور:</strong> حديد<br><strong>غداء:</strong> بروتين<br><strong>عشاء:</strong> خضار','<strong>فطور:</strong> بيض<br><strong>غداء:</strong> لحم<br><strong>عشاء:</strong> عدس','<strong>فطور:</strong> شوفان<br><strong>غداء:</strong> دجاج<br><strong>عشاء:</strong> سمك','<strong>فطور:</strong> فواكه<br><strong>غداء:</strong> بقوليات<br><strong>عشاء:</strong> خفيف','<strong>فطور:</strong> زبادي<br><strong>غداء:</strong> سلطة<br><strong>عشاء:</strong> ديك','<strong>فطور:</strong> مكسرات<br><strong>غداء:</strong> لحم<br><strong>عشاء:</strong> سبانخ','<strong>فطور:</strong> استرخاء<br><strong>غداء:</strong> خفيف<br><strong>عشاء:</strong> حساء'],
            ['<strong>Breakfast:</strong> Iron foods<br><strong>Lunch:</strong> Protein<br><strong>Dinner:</strong> Vegetables','<strong>Breakfast:</strong> Eggs<br><strong>Lunch:</strong> Meat<br><strong>Dinner:</strong> Lentils','<strong>Breakfast:</strong> Oats<br><strong>Lunch:</strong> Chicken<br><strong>Dinner:</strong> Fish','<strong>Breakfast:</strong> Fruit<br><strong>Lunch:</strong> Legumes<br><strong>Dinner:</strong> Light','<strong>Breakfast:</strong> Yogurt<br><strong>Lunch:</strong> Salad<br><strong>Dinner:</strong> Turkey','<strong>Breakfast:</strong> Nuts<br><strong>Lunch:</strong> Meat<br><strong>Dinner:</strong> Spinach','<strong>Breakfast:</strong> Relax<br><strong>Lunch:</strong> Light<br><strong>Dinner:</strong> Soup']
        )
    }),

    reflux: phGuide('🤢', 'linear-gradient(135deg, #f97316, #ea580c)', {
        title: 'حرقة المعدة وارتجاع المريء',
        desc: 'تهدئة المعدة: سبب، 3 أسابيع، ممنوعات، تمارين، متابعة الأعراض.',
        action: 'فتح البرنامج الكامل',
        cause: 'ارتجاع حمض المعدة للمريء بسبب ضعف العضلة العاصرة، وجبات كبيرة، سمنة، توتر، وأطعمة محفزة.',
        forbidden: ['القهوة والشاي بكثرة','الشوكولاتة','الأطعمة الحارة والحمضية','الطماطم والكيتشب','القليات والبصل النيء','الكحول والتدخين','الوجبات قبل النوم مباشرة'],
        workout: ['مشي بعد الأكل 15 دقيقة','تجنب القرفصاء والانحناء بعد الأكل','تمارين خفيفة صباحاً','تجنب ضغط البطن المفرط'],
        trackCols: ['التاريخ','حرقة 1-10','وجبة محفزة','دواء ✓','ملاحظات']
    }, {
        title: 'GERD & Heartburn',
        desc: 'Soothe stomach: cause, 3 weeks, triggers, safe exercise, symptom log.',
        action: 'Open full program',
        cause: 'Stomach acid reflux from weak LES, large meals, obesity, stress, and trigger foods.',
        forbidden: ['Excess coffee/tea','Chocolate','Spicy and acidic foods','Tomatoes and ketchup','Citrus raw onion','Alcohol smoking','Meals right before bed'],
        workout: ['15 min walk after meals','Avoid squats/bending after eating','Light morning exercise','Avoid excessive abdominal pressure'],
        trackCols: ['Date','Burn 1-10','Trigger food','Meds ✓','Notes']
    }, {
        w1: phWeek(
            ['<strong>فطور:</strong> شوفان لطيف<br><strong>غداء:</strong> دجاج + أرز أبيض قليل<br><strong>عشاء:</strong> موز + زبادي','<strong>فطور:</strong> توست أبيض + جبن قليل<br><strong>غداء:</strong> سمك مشوي<br><strong>عشاء:</strong> بطاطا مسلوقة','<strong>فطور:</strong> بيض مسلوق<br><strong>غداء:</strong> ديك رومي + خضار مطهو<br><strong>عشاء:</strong> حساء جزر','<strong>فطور:</strong> موز + عسل قليل<br><strong>غداء:</strong> أرز + دجاج<br><strong>عشاء:</strong> خبز + جبنة قليلة','<strong>فطور:</strong> شوفان<br><strong>غداء:</strong> سمك<br><strong>عشاء:</strong> زبادي','<strong>فطور:</strong> توست<br><strong>غداء:</strong> دجاج + بطاطا<br><strong>عشاء:</strong> موز','<strong>فطور:</strong> بيض<br><strong>غداء:</strong> أرز + سمك<br><strong>عشاء:</strong> خفيف مبكر'],
            ['<strong>Breakfast:</strong> Mild oats<br><strong>Lunch:</strong> Chicken little white rice<br><strong>Dinner:</strong> Banana yogurt','<strong>Breakfast:</strong> White toast low cheese<br><strong>Lunch:</strong> Grilled fish<br><strong>Dinner:</strong> Boiled potato','<strong>Breakfast:</strong> Boiled eggs<br><strong>Lunch:</strong> Turkey cooked veg<br><strong>Dinner:</strong> Carrot soup','<strong>Breakfast:</strong> Banana little honey<br><strong>Lunch:</strong> Rice chicken<br><strong>Dinner:</strong> Bread low cheese','<strong>Breakfast:</strong> Oats<br><strong>Lunch:</strong> Fish<br><strong>Dinner:</strong> Yogurt','<strong>Breakfast:</strong> Toast<br><strong>Lunch:</strong> Chicken potato<br><strong>Dinner:</strong> Banana','<strong>Breakfast:</strong> Eggs<br><strong>Lunch:</strong> Rice fish<br><strong>Dinner:</strong> Early light']
        ),
        w2: phWeek(
            ['<strong>فطور:</strong> لطيف<br><strong>غداء:</strong> دجاج<br><strong>عشاء:</strong> خفيف','<strong>فطور:</strong> شوفان<br><strong>غداء:</strong> سمك<br><strong>عشاء:</strong> زبادي','<strong>فطور:</strong> بيض<br><strong>غداء:</strong> أرز<br><strong>عشاء:</strong> حساء','<strong>فطور:</strong> موز<br><strong>غداء:</strong> ديك<br><strong>عشاء:</strong> بطاطا','<strong>فطور:</strong> توست<br><strong>غداء:</strong> دجاج<br><strong>عشاء:</strong> خفيف','<strong>فطور:</strong> شوفان<br><strong>غداء:</strong> سمك<br><strong>عشاء:</strong> زبادي','<strong>فطور:</strong> استرخاء<br><strong>غداء:</strong> خفيف<br><strong>عشاء:</strong> مبكر'],
            ['<strong>Breakfast:</strong> Mild<br><strong>Lunch:</strong> Chicken<br><strong>Dinner:</strong> Light','<strong>Breakfast:</strong> Oats<br><strong>Lunch:</strong> Fish<br><strong>Dinner:</strong> Yogurt','<strong>Breakfast:</strong> Eggs<br><strong>Lunch:</strong> Rice<br><strong>Dinner:</strong> Soup','<strong>Breakfast:</strong> Banana<br><strong>Lunch:</strong> Turkey<br><strong>Dinner:</strong> Potato','<strong>Breakfast:</strong> Toast<br><strong>Lunch:</strong> Chicken<br><strong>Dinner:</strong> Light','<strong>Breakfast:</strong> Oats<br><strong>Lunch:</strong> Fish<br><strong>Dinner:</strong> Yogurt','<strong>Breakfast:</strong> Relax<br><strong>Lunch:</strong> Light<br><strong>Dinner:</strong> Early']
        ),
        w3: phWeek(
            ['<strong>فطور:</strong> شوفان<br><strong>غداء:</strong> دجاج<br><strong>عشاء:</strong> موز','<strong>فطور:</strong> بيض<br><strong>غداء:</strong> سمك<br><strong>عشاء:</strong> خفيف','<strong>فطور:</strong> توست<br><strong>غداء:</strong> أرز<br><strong>عشاء:</strong> زبادي','<strong>فطور:</strong> موز<br><strong>غداء:</strong> ديك<br><strong>عشاء:</strong> حساء','<strong>فطور:</strong> شوفان<br><strong>غداء:</strong> دجاج<br><strong>عشاء:</strong> مبكر','<strong>فطور:</strong> بيض<br><strong>غداء:</strong> سمك<br><strong>عشاء:</strong> خفيف','<strong>فطور:</strong> استرخاء<br><strong>غداء:</strong> خفيف<br><strong>عشاء:</strong> مبكر جداً'],
            ['<strong>Breakfast:</strong> Oats<br><strong>Lunch:</strong> Chicken<br><strong>Dinner:</strong> Banana','<strong>Breakfast:</strong> Eggs<br><strong>Lunch:</strong> Fish<br><strong>Dinner:</strong> Light','<strong>Breakfast:</strong> Toast<br><strong>Lunch:</strong> Rice<br><strong>Dinner:</strong> Yogurt','<strong>Breakfast:</strong> Banana<br><strong>Lunch:</strong> Turkey<br><strong>Dinner:</strong> Soup','<strong>Breakfast:</strong> Oats<br><strong>Lunch:</strong> Chicken<br><strong>Dinner:</strong> Early','<strong>Breakfast:</strong> Eggs<br><strong>Lunch:</strong> Fish<br><strong>Dinner:</strong> Light','<strong>Breakfast:</strong> Relax<br><strong>Lunch:</strong> Light<br><strong>Dinner:</strong> Very early']
        )
    }),

    osteoporosis: phGuide('🦴', 'linear-gradient(135deg, #14b8a6, #0d9488)', {
        title: 'هشاشة العظام',
        desc: 'تقوية العظام: سبب، 3 أسابيع غنية بالكالسيوم، ممنوعات، تمارين، متابعة.',
        action: 'فتح البرنامج الكامل',
        cause: 'ضعف كثافة العظام بسبب نقص الكالسيوم/فيتامين D، هرمونات، قلة الحركة، التدخين، وأدوية معينة.',
        forbidden: ['الصودا بكميات كبيرة','الكحول الزائد','التدخين','الملح الزائد (يفقد الكالسيوم)','الكافيين المفرط','وجبات فقيرة بالكالسيوم'],
        workout: ['مشي تحمل وزن 30 دقيقة','تمارين مقاومة خفيفة بوزن','توازن ووقاية من السقوط','تجنب انحناء حاد للظهر'],
        trackCols: ['التاريخ','كالسيوم ✓','فيتامين D','تمارين ✓','ملاحظات']
    }, {
        title: 'Osteoporosis',
        desc: 'Bone strength: cause, 3 calcium-rich weeks, avoid, exercise, tracking.',
        action: 'Open full program',
        cause: 'Low bone density from calcium/vitamin D deficiency, hormones, inactivity, smoking, some medications.',
        forbidden: ['Large soda intake','Excess alcohol','Smoking','Excess salt','Excess caffeine','Calcium-poor meals'],
        workout: ['30 min weight-bearing walk','Light resistance training','Balance fall-prevention','Avoid sharp spinal flexion'],
        trackCols: ['Date','Calcium ✓','Vitamin D','Exercise ✓','Notes']
    }, {
        w1: phWeek(
            ['<strong>فطور:</strong> حليب قليل + شوفان<br><strong>غداء:</strong> سلمون + خضار<br><strong>عشاء:</strong> زبادي + لوز','<strong>فطور:</strong> جبن قليل + توست<br><strong>غداء:</strong> بروكلي + دجاج<br><strong>عشاء:</strong> سمك','<strong>فطور:</strong> زبادي + بذور<br><strong>غداء:</strong> توفو + خضار<br><strong>عشاء:</strong> حليب + موز','<strong>فطور:</strong> عصير مدعم<br><strong>غداء:</strong> عدس + سلطة<br><strong>عشاء:</strong> ديك رومي','<strong>فطور:</strong> شوفان + حليب<br><strong>غداء:</strong> سردين<br><strong>عشاء:</strong> خضار ورقية','<strong>فطور:</strong> بيض<br><strong>غداء:</strong> ألبان قليلة<br><strong>عشاء:</strong> سلمون','<strong>فطور:</strong> زبادي<br><strong>غداء:</strong> دجاج<br><strong>عشاء:</strong> لوز'],
            ['<strong>Breakfast:</strong> Low milk oats<br><strong>Lunch:</strong> Salmon veg<br><strong>Dinner:</strong> Yogurt almonds','<strong>Breakfast:</strong> Low cheese toast<br><strong>Lunch:</strong> Broccoli chicken<br><strong>Dinner:</strong> Fish','<strong>Breakfast:</strong> Yogurt seeds<br><strong>Lunch:</strong> Tofu veg<br><strong>Dinner:</strong> Milk banana','<strong>Breakfast:</strong> Fortified juice<br><strong>Lunch:</strong> Lentils salad<br><strong>Dinner:</strong> Turkey','<strong>Breakfast:</strong> Oats milk<br><strong>Lunch:</strong> Sardines<br><strong>Dinner:</strong> Leafy greens','<strong>Breakfast:</strong> Eggs<br><strong>Lunch:</strong> Low dairy<br><strong>Dinner:</strong> Salmon','<strong>Breakfast:</strong> Yogurt<br><strong>Lunch:</strong> Chicken<br><strong>Dinner:</strong> Almonds']
        ),
        w2: phWeek(
            ['<strong>فطور:</strong> كالسيوم<br><strong>غداء:</strong> سمك<br><strong>عشاء:</strong> زبادي','<strong>فطور:</strong> حليب<br><strong>غداء:</strong> دجاج<br><strong>عشاء:</strong> خضار','<strong>فطور:</strong> شوفان<br><strong>غداء:</strong> عدس<br><strong>عشاء:</strong> لوز','<strong>فطور:</strong> بيض<br><strong>غداء:</strong> سلمون<br><strong>عشاء:</strong> حليب','<strong>فطور:</strong> زبادي<br><strong>غداء:</strong> تونة<br><strong>عشاء:</strong> خضار','<strong>فطور:</strong> جبن قليل<br><strong>غداء:</strong> ديك<br><strong>عشاء:</strong> سمك','<strong>فطور:</strong> استرخاء<br><strong>غداء:</strong> خفيف<br><strong>عشاء:</strong> زبادي'],
            ['<strong>Breakfast:</strong> Calcium<br><strong>Lunch:</strong> Fish<br><strong>Dinner:</strong> Yogurt','<strong>Breakfast:</strong> Milk<br><strong>Lunch:</strong> Chicken<br><strong>Dinner:</strong> Vegetables','<strong>Breakfast:</strong> Oats<br><strong>Lunch:</strong> Lentils<br><strong>Dinner:</strong> Almonds','<strong>Breakfast:</strong> Eggs<br><strong>Lunch:</strong> Salmon<br><strong>Dinner:</strong> Milk','<strong>Breakfast:</strong> Yogurt<br><strong>Lunch:</strong> Tuna<br><strong>Dinner:</strong> Vegetables','<strong>Breakfast:</strong> Low cheese<br><strong>Lunch:</strong> Turkey<br><strong>Dinner:</strong> Fish','<strong>Breakfast:</strong> Relax<br><strong>Lunch:</strong> Light<br><strong>Dinner:</strong> Yogurt']
        ),
        w3: phWeek(
            ['<strong>فطور:</strong> حليب + شوفان<br><strong>غداء:</strong> سمك<br><strong>عشاء:</strong> زبادي','<strong>فطور:</strong> بيض<br><strong>غداء:</strong> دجاج<br><strong>عشاء:</strong> خضار','<strong>فطور:</strong> زبادي<br><strong>غداء:</strong> عدس<br><strong>عشاء:</strong> لوز','<strong>فطور:</strong> شوفان<br><strong>غداء:</strong> سلمون<br><strong>عشاء:</strong> حليب','<strong>فطور:</strong> جبن<br><strong>غداء:</strong> تونة<br><strong>عشاء:</strong> خضار','<strong>فطور:</strong> فواكه<br><strong>غداء:</strong> ديك<br><strong>عشاء:</strong> سمك','<strong>فطور:</strong> استرخاء<br><strong>غداء:</strong> خفيف<br><strong>عشاء:</strong> زبادي'],
            ['<strong>Breakfast:</strong> Milk oats<br><strong>Lunch:</strong> Fish<br><strong>Dinner:</strong> Yogurt','<strong>Breakfast:</strong> Eggs<br><strong>Lunch:</strong> Chicken<br><strong>Dinner:</strong> Vegetables','<strong>Breakfast:</strong> Yogurt<br><strong>Lunch:</strong> Lentils<br><strong>Dinner:</strong> Almonds','<strong>Breakfast:</strong> Oats<br><strong>Lunch:</strong> Salmon<br><strong>Dinner:</strong> Milk','<strong>Breakfast:</strong> Cheese<br><strong>Lunch:</strong> Tuna<br><strong>Dinner:</strong> Vegetables','<strong>Breakfast:</strong> Fruit<br><strong>Lunch:</strong> Turkey<br><strong>Dinner:</strong> Fish','<strong>Breakfast:</strong> Relax<br><strong>Lunch:</strong> Light<br><strong>Dinner:</strong> Yogurt']
        )
    }),

    thyroid: phGuide('🦋', 'linear-gradient(135deg, #a855f7, #7c3aed)', {
        title: 'اضطرابات الغدة الدرقية',
        desc: 'توازن هرموني عبر يود سليم، بروتين، ونوم منتظم.',
        action: 'فتح البرنامج الكامل',
        cause: 'خلل في هرمونات T3/T4 بسبب نقص أو زيادة النشاط. العوامل: يود، توتر، مناعة ذاتية، حمل، وأدوية.',
        forbidden: ['الصويا بكميات كبيرة (لفرط/قصور نشاط)','مكملات يود دون طبيب','الوجبات المتقطعة الشديدة','الكافيين المفرط','الأطعمة المصنعة فقط','تجاهل أدوية الغدة'],
        workout: ['مشي 30 دقيقة يومياً','يوجا أو تمارين تنفس 15 دقيقة','تجنب الإجهاد الشديد','نوم 7–8 ساعات'],
        trackCols: ['التاريخ','طاقة 1-10','دواء ✓','نوم (س)','ملاحظات']
    }, {
        title: 'Thyroid Disorders',
        desc: 'Hormonal balance with iodine-aware diet and rest.',
        action: 'Open full program',
        cause: 'T3/T4 imbalance from hypo/hyperthyroidism. Factors: iodine, stress, autoimmunity, pregnancy, medications.',
        forbidden: ['Large soy intake (if treated)','Iodine supplements without doctor','Extreme fasting','Excess caffeine','Processed-only diet','Skipping thyroid meds'],
        workout: ['30 min daily walk','15 min yoga or breathing','Avoid extreme strain','7–8 hours sleep'],
        trackCols: ['Date','Energy 1-10','Meds ✓','Sleep (h)','Notes']
    }, {
        w1: phWeek(
            ['<strong>فطور:</strong> بيض + خبز حبوب<br><strong>غداء:</strong> سمك + خضار<br><strong>عشاء:</strong> دجاج + أرز بني','<strong>فطور:</strong> شوفان + جوز<br><strong>غداء:</strong> ديك رومي + سلطة<br><strong>عشاء:</strong> زبادي + توت','<strong>فطور:</strong> زبادي + بذور<br><strong>غداء:</strong> عدس + خضار<br><strong>عشاء:</strong> سلمون','<strong>فطور:</strong> أومليت خضار<br><strong>غداء:</strong> لحم قليل + بروكلي<br><strong>عشاء:</strong> حساء خضار','<strong>فطور:</strong> توست حبوب + جبن قليل<br><strong>غداء:</strong> تونة + خس<br><strong>عشاء:</strong> دجاج مشوي','<strong>فطور:</strong> شوفان + حليب<br><strong>غداء:</strong> كينوا + خضار<br><strong>عشاء:</strong> سمك','<strong>فطور:</strong> فواكه + مكسرات<br><strong>غداء:</strong> وجبة متوازنة<br><strong>عشاء:</strong> خفيف'],
            ['<strong>Breakfast:</strong> Eggs whole grain<br><strong>Lunch:</strong> Fish vegetables<br><strong>Dinner:</strong> Chicken brown rice','<strong>Breakfast:</strong> Oats walnuts<br><strong>Lunch:</strong> Turkey salad<br><strong>Dinner:</strong> Yogurt berries','<strong>Breakfast:</strong> Yogurt seeds<br><strong>Lunch:</strong> Lentils veg<br><strong>Dinner:</strong> Salmon','<strong>Breakfast:</strong> Veg omelet<br><strong>Lunch:</strong> Lean meat broccoli<br><strong>Dinner:</strong> Vegetable soup','<strong>Breakfast:</strong> Whole toast low cheese<br><strong>Lunch:</strong> Tuna lettuce<br><strong>Dinner:</strong> Grilled chicken','<strong>Breakfast:</strong> Oats milk<br><strong>Lunch:</strong> Quinoa veg<br><strong>Dinner:</strong> Fish','<strong>Breakfast:</strong> Fruit nuts<br><strong>Lunch:</strong> Balanced meal<br><strong>Dinner:</strong> Light']
        ),
        w2: phWeek(
            ['<strong>فطور:</strong> بروتين ثابت<br><strong>غداء:</strong> سمك<br><strong>عشاء:</strong> خضار','<strong>فطور:</strong> شوفان<br><strong>غداء:</strong> دجاج<br><strong>عشاء:</strong> زبادي','<strong>فطور:</strong> بيض<br><strong>غداء:</strong> عدس<br><strong>عشاء:</strong> ديك','<strong>فطور:</strong> زبادي<br><strong>غداء:</strong> سلطة<br><strong>عشاء:</strong> سمك','<strong>فطور:</strong> توست<br><strong>غداء:</strong> لحم خفيف<br><strong>عشاء:</strong> خضار','<strong>فطور:</strong> شوفان<br><strong>غداء:</strong> تونة<br><strong>عشاء:</strong> دجاج','<strong>فطور:</strong> استرخاء<br><strong>غداء:</strong> خفيف<br><strong>عشاء:</strong> حساء'],
            ['<strong>Breakfast:</strong> Steady protein<br><strong>Lunch:</strong> Fish<br><strong>Dinner:</strong> Vegetables','<strong>Breakfast:</strong> Oats<br><strong>Lunch:</strong> Chicken<br><strong>Dinner:</strong> Yogurt','<strong>Breakfast:</strong> Eggs<br><strong>Lunch:</strong> Lentils<br><strong>Dinner:</strong> Turkey','<strong>Breakfast:</strong> Yogurt<br><strong>Lunch:</strong> Salad<br><strong>Dinner:</strong> Fish','<strong>Breakfast:</strong> Toast<br><strong>Lunch:</strong> Lean meat<br><strong>Dinner:</strong> Vegetables','<strong>Breakfast:</strong> Oats<br><strong>Lunch:</strong> Tuna<br><strong>Dinner:</strong> Chicken','<strong>Breakfast:</strong> Relax<br><strong>Lunch:</strong> Light<br><strong>Dinner:</strong> Soup']
        ),
        w3: phWeek(
            ['<strong>فطور:</strong> متوازن<br><strong>غداء:</strong> بروتين<br><strong>عشاء:</strong> خفيف','<strong>فطور:</strong> شوفان<br><strong>غداء:</strong> سمك<br><strong>عشاء:</strong> زبادي','<strong>فطور:</strong> بيض<br><strong>غداء:</strong> دجاج<br><strong>عشاء:</strong> خضار','<strong>فطور:</strong> زبادي<br><strong>غداء:</strong> عدس<br><strong>عشاء:</strong> ديك','<strong>فطور:</strong> فواكه<br><strong>غداء:</strong> سلطة<br><strong>عشاء:</strong> سمك','<strong>فطور:</strong> توست<br><strong>غداء:</strong> كينوا<br><strong>عشاء:</strong> خفيف','<strong>فطور:</strong> استرخاء<br><strong>غداء:</strong> خفيف<br><strong>عشاء:</strong> مبكر'],
            ['<strong>Breakfast:</strong> Balanced<br><strong>Lunch:</strong> Protein<br><strong>Dinner:</strong> Light','<strong>Breakfast:</strong> Oats<br><strong>Lunch:</strong> Fish<br><strong>Dinner:</strong> Yogurt','<strong>Breakfast:</strong> Eggs<br><strong>Lunch:</strong> Chicken<br><strong>Dinner:</strong> Vegetables','<strong>Breakfast:</strong> Yogurt<br><strong>Lunch:</strong> Lentils<br><strong>Dinner:</strong> Turkey','<strong>Breakfast:</strong> Fruit<br><strong>Lunch:</strong> Salad<br><strong>Dinner:</strong> Fish','<strong>Breakfast:</strong> Toast<br><strong>Lunch:</strong> Quinoa<br><strong>Dinner:</strong> Light','<strong>Breakfast:</strong> Relax<br><strong>Lunch:</strong> Light<br><strong>Dinner:</strong> Early']
        )
    }),

    migraine: phGuide('🤕', 'linear-gradient(135deg, #6366f1, #4f46e5)', {
        title: 'الصداع النصفي والشقيقة',
        desc: 'تقليل النوبات عبر غذاء منتظم وتجنب المحفزات.',
        action: 'فتح البرنامج الكامل',
        cause: 'نوبات صداع بسبب توسع الأوعية والتهاب عصبي. محفزات: قلة نوم، جوع، توتر، أجبان معتقة، شوكولاتة، وضوضاء.',
        forbidden: ['الأجبان المعتقة والنقانق','الشوكولاتة والكافيين الزائد','النبيذ الأحمر','الوجبات المتأخرة ليلاً','الصيام الطويل','الأطعمة الغنية بالنترات'],
        workout: ['مشي خفيف 25 دقيقة','يوجا وإطالات رقبة','تجنب تمارين عالية الشدة أثناء النوبة','نوم منتظم'],
        trackCols: ['التاريخ','شدة 1-10','محفز','دواء ✓','ملاحظات']
    }, {
        title: 'Migraine & Headaches',
        desc: 'Fewer attacks with regular meals and trigger control.',
        action: 'Open full program',
        cause: 'Headache attacks from vascular and nerve inflammation. Triggers: poor sleep, hunger, stress, aged cheese, chocolate, noise.',
        forbidden: ['Aged cheese and processed meats','Chocolate and excess caffeine','Red wine','Late heavy dinners','Long fasting','Nitrate-rich foods'],
        workout: ['Light walk 25 min','Yoga and neck stretches','Avoid intense exercise during attack','Regular sleep schedule'],
        trackCols: ['Date','Severity 1-10','Trigger','Meds ✓','Notes']
    }, {
        w1: phWeek(
            ['<strong>فطور:</strong> شوفان + موز<br><strong>غداء:</strong> دجاج + أرز<br><strong>عشاء:</strong> سمك + خضار','<strong>فطور:</strong> بيض + توست<br><strong>غداء:</strong> ديك رومي<br><strong>عشاء:</strong> زبادي','<strong>فطور:</strong> زبادي + توت<br><strong>غداء:</strong> سلطة كبيرة<br><strong>عشاء:</strong> دجاج خفيف','<strong>فطور:</strong> شوفان<br><strong>غداء:</strong> تونة<br><strong>عشاء:</strong> خضار مطهو','<strong>فطور:</strong> بيض<br><strong>غداء:</strong> عدس<br><strong>عشاء:</strong> سمك','<strong>فطور:</strong> فواكه<br><strong>غداء:</strong> دجاج<br><strong>عشاء:</strong> حساء','<strong>فطور:</strong> توست حبوب<br><strong>غداء:</strong> وجبة منتظمة<br><strong>عشاء:</strong> خفيف مبكر'],
            ['<strong>Breakfast:</strong> Oats banana<br><strong>Lunch:</strong> Chicken rice<br><strong>Dinner:</strong> Fish veg','<strong>Breakfast:</strong> Eggs toast<br><strong>Lunch:</strong> Turkey<br><strong>Dinner:</strong> Yogurt','<strong>Breakfast:</strong> Yogurt berries<br><strong>Lunch:</strong> Large salad<br><strong>Dinner:</strong> Light chicken','<strong>Breakfast:</strong> Oats<br><strong>Lunch:</strong> Tuna<br><strong>Dinner:</strong> Cooked veg','<strong>Breakfast:</strong> Eggs<br><strong>Lunch:</strong> Lentils<br><strong>Dinner:</strong> Fish','<strong>Breakfast:</strong> Fruit<br><strong>Lunch:</strong> Chicken<br><strong>Dinner:</strong> Soup','<strong>Breakfast:</strong> Whole toast<br><strong>Lunch:</strong> Regular meal<br><strong>Dinner:</strong> Early light']
        ),
        w2: phWeek(
            ['<strong>فطور:</strong> منتظم<br><strong>غداء:</strong> بروتين<br><strong>عشاء:</strong> خفيف','<strong>فطور:</strong> شوفان<br><strong>غداء:</strong> سمك<br><strong>عشاء:</strong> زبادي','<strong>فطور:</strong> بيض<br><strong>غداء:</strong> دجاج<br><strong>عشاء:</strong> خضار','<strong>فطور:</strong> زبادي<br><strong>غداء:</strong> سلطة<br><strong>عشاء:</strong> ديك','<strong>فطور:</strong> فواكه<br><strong>غداء:</strong> عدس<br><strong>عشاء:</strong> خفيف','<strong>فطور:</strong> توست<br><strong>غداء:</strong> تونة<br><strong>عشاء:</strong> سمك','<strong>فطور:</strong> استرخاء<br><strong>غداء:</strong> خفيف<br><strong>عشاء:</strong> مبكر'],
            ['<strong>Breakfast:</strong> Regular<br><strong>Lunch:</strong> Protein<br><strong>Dinner:</strong> Light','<strong>Breakfast:</strong> Oats<br><strong>Lunch:</strong> Fish<br><strong>Dinner:</strong> Yogurt','<strong>Breakfast:</strong> Eggs<br><strong>Lunch:</strong> Chicken<br><strong>Dinner:</strong> Vegetables','<strong>Breakfast:</strong> Yogurt<br><strong>Lunch:</strong> Salad<br><strong>Dinner:</strong> Turkey','<strong>Breakfast:</strong> Fruit<br><strong>Lunch:</strong> Lentils<br><strong>Dinner:</strong> Light','<strong>Breakfast:</strong> Toast<br><strong>Lunch:</strong> Tuna<br><strong>Dinner:</strong> Fish','<strong>Breakfast:</strong> Relax<br><strong>Lunch:</strong> Light<br><strong>Dinner:</strong> Early']
        ),
        w3: phWeek(
            ['<strong>فطور:</strong> شوفان<br><strong>غداء:</strong> دجاج<br><strong>عشاء:</strong> خفيف','<strong>فطور:</strong> بيض<br><strong>غداء:</strong> سمك<br><strong>عشاء:</strong> زبادي','<strong>فطور:</strong> زبادي<br><strong>غداء:</strong> سلطة<br><strong>عشاء:</strong> ديك','<strong>فطور:</strong> فواكه<br><strong>غداء:</strong> عدس<br><strong>عشاء:</strong> خضار','<strong>فطور:</strong> توست<br><strong>غداء:</strong> تونة<br><strong>عشاء:</strong> سمك','<strong>فطور:</strong> شوفان<br><strong>غداء:</strong> وجبة خفيفة<br><strong>عشاء:</strong> مبكر','<strong>فطور:</strong> استرخاء<br><strong>غداء:</strong> خفيف<br><strong>عشاء:</strong> حساء'],
            ['<strong>Breakfast:</strong> Oats<br><strong>Lunch:</strong> Chicken<br><strong>Dinner:</strong> Light','<strong>Breakfast:</strong> Eggs<br><strong>Lunch:</strong> Fish<br><strong>Dinner:</strong> Yogurt','<strong>Breakfast:</strong> Yogurt<br><strong>Lunch:</strong> Salad<br><strong>Dinner:</strong> Turkey','<strong>Breakfast:</strong> Fruit<br><strong>Lunch:</strong> Lentils<br><strong>Dinner:</strong> Vegetables','<strong>Breakfast:</strong> Toast<br><strong>Lunch:</strong> Tuna<br><strong>Dinner:</strong> Fish','<strong>Breakfast:</strong> Oats<br><strong>Lunch:</strong> Light meal<br><strong>Dinner:</strong> Early','<strong>Breakfast:</strong> Relax<br><strong>Lunch:</strong> Light<br><strong>Dinner:</strong> Soup']
        )
    }),

    arthritis: phGuide('🦵', 'linear-gradient(135deg, #0ea5e9, #0284c7)', {
        title: 'التهاب المفاصل',
        desc: 'تخفيف الألم بالأطعمة المضادة للالتهاب وحركة لطيفة.',
        action: 'فتح البرنامج الكامل',
        cause: 'التهاب المفاصل يسبب تيبس وألم. العوامل: عمر، سمنة، إصابات، ومناعة ذاتية.',
        forbidden: ['السكريات المكررة والمشروبات الغازية','اللحوم المصنعة والنقانق','الزيوت المهدرجة','القليات الزائدة لبعض الحالات','الكحول','الوجبات الدسمة ليلاً'],
        workout: ['سباحة أو مشي مائي 30 دقيقة','إطالات يومية 10 دقائق','تقوية عضلات حول المفصل','تجنب قفز مفاجئ'],
        trackCols: ['التاريخ','ألم 1-10','تمرين ✓','دواء ✓','ملاحظات']
    }, {
        title: 'Arthritis & Joint Pain',
        desc: 'Ease pain with anti-inflammatory foods and gentle movement.',
        action: 'Open full program',
        cause: 'Joint inflammation causes stiffness and pain. Factors: age, obesity, injuries, autoimmunity.',
        forbidden: ['Refined sugar and sodas','Processed meats','Trans fats','Excess nightshades if sensitive','Alcohol','Heavy late meals'],
        workout: ['Swim or water walk 30 min','Daily 10 min stretching','Strengthen muscles around joint','Avoid sudden jumping'],
        trackCols: ['Date','Pain 1-10','Exercise ✓','Meds ✓','Notes']
    }, {
        w1: phWeek(
            ['<strong>فطور:</strong> شوفان + توت<br><strong>غداء:</strong> سلمون + خضار<br><strong>عشاء:</strong> دجاج + بروكلي','<strong>فطور:</strong> زبادي + جوز<br><strong>غداء:</strong> تونة + سلطة<br><strong>عشاء:</strong> حساء عدس','<strong>فطور:</strong> بيض + سبانخ<br><strong>غداء:</strong> ديك رومي<br><strong>عشاء:</strong> سمك','<strong>فطور:</strong> سموذي أخضر<br><strong>غداء:</strong> كينوا + خضار<br><strong>عشاء:</strong> دجاج','<strong>فطور:</strong> شوفان<br><strong>غداء:</strong> سلطة زيت زيتون<br><strong>عشاء:</strong> سمك','<strong>فطور:</strong> فواكح + زنجبيل شاي<br><strong>غداء:</strong> دجاج مشوي<br><strong>عشاء:</strong> خضار','<strong>فطور:</strong> زبادي<br><strong>غداء:</strong> سلمون<br><strong>عشاء:</strong> خفيف'],
            ['<strong>Breakfast:</strong> Oats berries<br><strong>Lunch:</strong> Salmon veg<br><strong>Dinner:</strong> Chicken broccoli','<strong>Breakfast:</strong> Yogurt walnuts<br><strong>Lunch:</strong> Tuna salad<br><strong>Dinner:</strong> Lentil soup','<strong>Breakfast:</strong> Eggs spinach<br><strong>Lunch:</strong> Turkey<br><strong>Dinner:</strong> Fish','<strong>Breakfast:</strong> Green smoothie<br><strong>Lunch:</strong> Quinoa veg<br><strong>Dinner:</strong> Chicken','<strong>Breakfast:</strong> Oats<br><strong>Lunch:</strong> Olive oil salad<br><strong>Dinner:</strong> Fish','<strong>Breakfast:</strong> Fruit ginger tea<br><strong>Lunch:</strong> Grilled chicken<br><strong>Dinner:</strong> Vegetables','<strong>Breakfast:</strong> Yogurt<br><strong>Lunch:</strong> Salmon<br><strong>Dinner:</strong> Light']
        ),
        w2: phWeek(
            ['<strong>فطور:</strong> مضاد التهاب<br><strong>غداء:</strong> أوميغا 3<br><strong>عشاء:</strong> خضار','<strong>فطور:</strong> شوفان<br><strong>غداء:</strong> سمك<br><strong>عشاء:</strong> عدس','<strong>فطور:</strong> بيض<br><strong>غداء:</strong> دجاج<br><strong>عشاء:</strong> زبادي','<strong>فطور:</strong> زبادي<br><strong>غداء:</strong> سلطة<br><strong>عشاء:</strong> ديك','<strong>فطور:</strong> فواكه<br><strong>غداء:</strong> تونة<br><strong>عشاء:</strong> خفيف','<strong>فطور:</strong> شوفان<br><strong>غداء:</strong> كينوا<br><strong>عشاء:</strong> سمك','<strong>فطور:</strong> استرخاء<br><strong>غداء:</strong> خفيف<br><strong>عشاء:</strong> حساء'],
            ['<strong>Breakfast:</strong> Anti-inflammatory<br><strong>Lunch:</strong> Omega-3<br><strong>Dinner:</strong> Vegetables','<strong>Breakfast:</strong> Oats<br><strong>Lunch:</strong> Fish<br><strong>Dinner:</strong> Lentils','<strong>Breakfast:</strong> Eggs<br><strong>Lunch:</strong> Chicken<br><strong>Dinner:</strong> Yogurt','<strong>Breakfast:</strong> Yogurt<br><strong>Lunch:</strong> Salad<br><strong>Dinner:</strong> Turkey','<strong>Breakfast:</strong> Fruit<br><strong>Lunch:</strong> Tuna<br><strong>Dinner:</strong> Light','<strong>Breakfast:</strong> Oats<br><strong>Lunch:</strong> Quinoa<br><strong>Dinner:</strong> Fish','<strong>Breakfast:</strong> Relax<br><strong>Lunch:</strong> Light<br><strong>Dinner:</strong> Soup']
        ),
        w3: phWeek(
            ['<strong>فطور:</strong> شوفان<br><strong>غداء:</strong> سلمون<br><strong>عشاء:</strong> خضار','<strong>فطور:</strong> بيض<br><strong>غداء:</strong> دجاج<br><strong>عشاء:</strong> زبادي','<strong>فطور:</strong> زبادي<br><strong>غداء:</strong> عدس<br><strong>عشاء:</strong> سمك','<strong>فطور:</strong> فواكه<br><strong>غداء:</strong> سلطة<br><strong>عشاء:</strong> ديك','<strong>فطور:</strong> توست حبوب<br><strong>غداء:</strong> تونة<br><strong>عشاء:</strong> خفيف','<strong>فطور:</strong> شوفان<br><strong>غداء:</strong> دجاج<br><strong>عشاء:</strong> حساء','<strong>فطور:</strong> استرخاء<br><strong>غداء:</strong> خفيف<br><strong>عشاء:</strong> سلطة'],
            ['<strong>Breakfast:</strong> Oats<br><strong>Lunch:</strong> Salmon<br><strong>Dinner:</strong> Vegetables','<strong>Breakfast:</strong> Eggs<br><strong>Lunch:</strong> Chicken<br><strong>Dinner:</strong> Yogurt','<strong>Breakfast:</strong> Yogurt<br><strong>Lunch:</strong> Lentils<br><strong>Dinner:</strong> Fish','<strong>Breakfast:</strong> Fruit<br><strong>Lunch:</strong> Salad<br><strong>Dinner:</strong> Turkey','<strong>Breakfast:</strong> Whole toast<br><strong>Lunch:</strong> Tuna<br><strong>Dinner:</strong> Light','<strong>Breakfast:</strong> Oats<br><strong>Lunch:</strong> Chicken<br><strong>Dinner:</strong> Soup','<strong>Breakfast:</strong> Relax<br><strong>Lunch:</strong> Light<br><strong>Dinner:</strong> Salad']
        )
    }),

    asthma: phGuide('🫁', 'linear-gradient(135deg, #22d3ee, #0891b2)', {
        title: 'الربو وصحة الرئة',
        desc: 'تنفس أفضل عبر غذاء مضاد للالتهاب وتجنب المحفزات.',
        action: 'فتح البرنامج الكامل',
        cause: 'التهاب مجرى الهواء يسبب ضيق تنفس. محفزات: غبار، دخان، حساسية طعام، برد، ومجهود شديد.',
        forbidden: ['التدخين والدخان الثانوي','المشروبات الغازية','الأطعمة المسببة للحساسية (حليب/مكسرات إن وُجدت)','الوجبات الدسمة قبل النوم','الكافيين الزائد','الهواء البارد أثناء جفاف الحلق'],
        workout: ['مشي معتدل 25–30 دقيقة','تمارين تنفس بطيء','إحماء قبل أي نشاط','تجنب الرياضة في طقس قاسٍ'],
        trackCols: ['التاريخ','تنفس 1-10','محفز','بخاخ ✓','ملاحظات']
    }, {
        title: 'Asthma & Lung Health',
        desc: 'Better breathing with anti-inflammatory nutrition.',
        action: 'Open full program',
        cause: 'Airway inflammation causes wheezing. Triggers: dust, smoke, food allergies, cold air, intense effort.',
        forbidden: ['Smoking and secondhand smoke','Sodas','Known food allergens','Heavy meals before bed','Excess caffeine','Cold dry air without warm-up'],
        workout: ['Moderate walk 25–30 min','Slow breathing drills','Warm up before activity','Avoid sport in harsh weather'],
        trackCols: ['Date','Breathing 1-10','Trigger','Inhaler ✓','Notes']
    }, {
        w1: phWeek(
            ['<strong>فطور:</strong> شوفان + تفاح<br><strong>غداء:</strong> دجاج + خضار<br><strong>عشاء:</strong> سمك','<strong>فطور:</strong> زبادي + عسل قليل<br><strong>غداء:</strong> شوربة خضار<br><strong>عشاء:</strong> ديك رومي','<strong>فطور:</strong> بيض + توست<br><strong>غداء:</strong> سلطة كبيرة<br><strong>عشاء:</strong> دجاج','<strong>فطور:</strong> سموذي<br><strong>غداء:</strong> عدس<br><strong>عشاء:</strong> سمك','<strong>فطور:</strong> شوفان<br><strong>غداء:</strong> تونة<br><strong>عشاء:</strong> خضار','<strong>فطور:</strong> فواكه<br><strong>غداء:</strong> دجاج<br><strong>عشاء:</strong> حساء','<strong>فطور:</strong> زبادي<br><strong>غداء:</strong> كينوا<br><strong>عشاء:</strong> خفيف'],
            ['<strong>Breakfast:</strong> Oats apple<br><strong>Lunch:</strong> Chicken veg<br><strong>Dinner:</strong> Fish','<strong>Breakfast:</strong> Yogurt little honey<br><strong>Lunch:</strong> Veg soup<br><strong>Dinner:</strong> Turkey','<strong>Breakfast:</strong> Eggs toast<br><strong>Lunch:</strong> Large salad<br><strong>Dinner:</strong> Chicken','<strong>Breakfast:</strong> Smoothie<br><strong>Lunch:</strong> Lentils<br><strong>Dinner:</strong> Fish','<strong>Breakfast:</strong> Oats<br><strong>Lunch:</strong> Tuna<br><strong>Dinner:</strong> Vegetables','<strong>Breakfast:</strong> Fruit<br><strong>Lunch:</strong> Chicken<br><strong>Dinner:</strong> Soup','<strong>Breakfast:</strong> Yogurt<br><strong>Lunch:</strong> Quinoa<br><strong>Dinner:</strong> Light']
        ),
        w2: phWeek(
            ['<strong>فطور:</strong> لطيف<br><strong>غداء:</strong> بروتين<br><strong>عشاء:</strong> خضار','<strong>فطور:</strong> شوفان<br><strong>غداء:</strong> سمك<br><strong>عشاء:</strong> حساء','<strong>فطور:</strong> بيض<br><strong>غداء:</strong> دجاج<br><strong>عشاء:</strong> زبادي','<strong>فطور:</strong> زبادي<br><strong>غداء:</strong> سلطة<br><strong>عشاء:</strong> ديك','<strong>فطور:</strong> فواكه<br><strong>غداء:</strong> عدس<br><strong>عشاء:</strong> خفيف','<strong>فطور:</strong> توست<br><strong>غداء:</strong> تونة<br><strong>عشاء:</strong> سمك','<strong>فطور:</strong> استرخاء<br><strong>غداء:</strong> خفيف<br><strong>عشاء:</strong> حساء'],
            ['<strong>Breakfast:</strong> Mild<br><strong>Lunch:</strong> Protein<br><strong>Dinner:</strong> Vegetables','<strong>Breakfast:</strong> Oats<br><strong>Lunch:</strong> Fish<br><strong>Dinner:</strong> Soup','<strong>Breakfast:</strong> Eggs<br><strong>Lunch:</strong> Chicken<br><strong>Dinner:</strong> Yogurt','<strong>Breakfast:</strong> Yogurt<br><strong>Lunch:</strong> Salad<br><strong>Dinner:</strong> Turkey','<strong>Breakfast:</strong> Fruit<br><strong>Lunch:</strong> Lentils<br><strong>Dinner:</strong> Light','<strong>Breakfast:</strong> Toast<br><strong>Lunch:</strong> Tuna<br><strong>Dinner:</strong> Fish','<strong>Breakfast:</strong> Relax<br><strong>Lunch:</strong> Light<br><strong>Dinner:</strong> Soup']
        ),
        w3: phWeek(
            ['<strong>فطور:</strong> شوفان<br><strong>غداء:</strong> دجاج<br><strong>عشاء:</strong> سمك','<strong>فطور:</strong> بيض<br><strong>غداء:</strong> سلطة<br><strong>عشاء:</strong> خفيف','<strong>فطور:</strong> زبادي<br><strong>غداء:</strong> عدس<br><strong>عشاء:</strong> ديك','<strong>فطور:</strong> فواكه<br><strong>غداء:</strong> تونة<br><strong>عشاء:</strong> خضار','<strong>فطور:</strong> توست<br><strong>غداء:</strong> سمك<br><strong>عشاء:</strong> حساء','<strong>فطور:</strong> شوفان<br><strong>غداء:</strong> دجاج<br><strong>عشاء:</strong> خفيف','<strong>فطور:</strong> استرخاء<br><strong>غداء:</strong> خفيف<br><strong>عشاء:</strong> مبكر'],
            ['<strong>Breakfast:</strong> Oats<br><strong>Lunch:</strong> Chicken<br><strong>Dinner:</strong> Fish','<strong>Breakfast:</strong> Eggs<br><strong>Lunch:</strong> Salad<br><strong>Dinner:</strong> Light','<strong>Breakfast:</strong> Yogurt<br><strong>Lunch:</strong> Lentils<br><strong>Dinner:</strong> Turkey','<strong>Breakfast:</strong> Fruit<br><strong>Lunch:</strong> Tuna<br><strong>Dinner:</strong> Vegetables','<strong>Breakfast:</strong> Toast<br><strong>Lunch:</strong> Fish<br><strong>Dinner:</strong> Soup','<strong>Breakfast:</strong> Oats<br><strong>Lunch:</strong> Chicken<br><strong>Dinner:</strong> Light','<strong>Breakfast:</strong> Relax<br><strong>Lunch:</strong> Light<br><strong>Dinner:</strong> Early']
        )
    }),

    fatty_liver: phGuide('🍃', 'linear-gradient(135deg, #84cc16, #65a30d)', {
        title: 'الكبد الدهني',
        desc: 'تحسين وظائف الكبد بتقليل السكريات والدهون المكررة.',
        action: 'فتح البرنامج الكامل',
        cause: 'تراكم دهون في الكبد بسبب سمنة، مقاومة إنسولين، سكريات مكررة، وقلة الحركة.',
        forbidden: ['المشروبات السكرية والعصائر','الحلويات والخبز الأبيض بكميات كبيرة','الوجبات السريعة','الكحول تماماً','الوجبات الدسمة ليلاً','الوجبات الخفيفة المقلية'],
        workout: ['مشي 40 دقيقة يومياً','تمارين مقاومة خفيفة مرتين','تقليل الجلوس الطويل','زيادة النشاط تدريجياً'],
        trackCols: ['التاريخ','وزن','سكر ✗','تمرين ✓','ملاحظات']
    }, {
        title: 'Fatty Liver (NAFLD)',
        desc: 'Support liver function with low sugar and healthy fats.',
        action: 'Open full program',
        cause: 'Fat buildup in liver from obesity, insulin resistance, refined sugar, and inactivity.',
        forbidden: ['Sugary drinks and juices','Pastries and large white bread','Fast food','Alcohol completely','Heavy late dinners','Fried snacks'],
        workout: ['40 min walk daily','Light resistance 2x','Reduce long sitting','Increase activity gradually'],
        trackCols: ['Date','Weight','Low sugar ✓','Exercise ✓','Notes']
    }, {
        w1: phWeek(
            ['<strong>فطور:</strong> بيض + خضار<br><strong>غداء:</strong> دجاج + سلطة<br><strong>عشاء:</strong> سمك','<strong>فطور:</strong> شوفان قليل سكر<br><strong>غداء:</strong> عدس + خضار<br><strong>عشاء:</strong> ديك رومي','<strong>فطور:</strong> زبادي + بذور<br><strong>غداء:</strong> تونة + خس<br><strong>عشاء:</strong> خضار مشوية','<strong>فطور:</strong> أومليت<br><strong>غداء:</strong> كينوا + دجاج<br><strong>عشاء:</strong> سلمون','<strong>فطور:</strong> شوفان<br><strong>غداء:</strong> سلطة كبيرة<br><strong>عشاء:</strong> دجاج','<strong>فطور:</strong> بيض<br><strong>غداء:</strong> فاصوليا<br><strong>عشاء:</strong> سمك','<strong>فطور:</strong> فواكه + مكسرات<br><strong>غداء:</strong> وجبة خفيفة<br><strong>عشاء:</strong> حساء'],
            ['<strong>Breakfast:</strong> Eggs vegetables<br><strong>Lunch:</strong> Chicken salad<br><strong>Dinner:</strong> Fish','<strong>Breakfast:</strong> Low-sugar oats<br><strong>Lunch:</strong> Lentils veg<br><strong>Dinner:</strong> Turkey','<strong>Breakfast:</strong> Yogurt seeds<br><strong>Lunch:</strong> Tuna lettuce<br><strong>Dinner:</strong> Roasted veg','<strong>Breakfast:</strong> Omelet<br><strong>Lunch:</strong> Quinoa chicken<br><strong>Dinner:</strong> Salmon','<strong>Breakfast:</strong> Oats<br><strong>Lunch:</strong> Large salad<br><strong>Dinner:</strong> Chicken','<strong>Breakfast:</strong> Eggs<br><strong>Lunch:</strong> Beans<br><strong>Dinner:</strong> Fish','<strong>Breakfast:</strong> Fruit nuts<br><strong>Lunch:</strong> Light meal<br><strong>Dinner:</strong> Soup']
        ),
        w2: phWeek(
            ['<strong>فطور:</strong> بروتين<br><strong>غداء:</strong> خضار<br><strong>عشاء:</strong> سمك','<strong>فطور:</strong> شوفان<br><strong>غداء:</strong> دجاج<br><strong>عشاء:</strong> خفيف','<strong>فطور:</strong> بيض<br><strong>غداء:</strong> عدس<br><strong>عشاء:</strong> زبادي','<strong>فطور:</strong> زبادي<br><strong>غداء:</strong> سلطة<br><strong>عشاء:</strong> ديك','<strong>فطور:</strong> فواكه<br><strong>غداء:</strong> تونة<br><strong>عشاء:</strong> خضار','<strong>فطور:</strong> توست حبوب<br><strong>غداء:</strong> سمك<br><strong>عشاء:</strong> دجاج','<strong>فطور:</strong> استرخاء<br><strong>غداء:</strong> خفيف<br><strong>عشاء:</strong> حساء'],
            ['<strong>Breakfast:</strong> Protein<br><strong>Lunch:</strong> Vegetables<br><strong>Dinner:</strong> Fish','<strong>Breakfast:</strong> Oats<br><strong>Lunch:</strong> Chicken<br><strong>Dinner:</strong> Light','<strong>Breakfast:</strong> Eggs<br><strong>Lunch:</strong> Lentils<br><strong>Dinner:</strong> Yogurt','<strong>Breakfast:</strong> Yogurt<br><strong>Lunch:</strong> Salad<br><strong>Dinner:</strong> Turkey','<strong>Breakfast:</strong> Fruit<br><strong>Lunch:</strong> Tuna<br><strong>Dinner:</strong> Vegetables','<strong>Breakfast:</strong> Whole toast<br><strong>Lunch:</strong> Fish<br><strong>Dinner:</strong> Chicken','<strong>Breakfast:</strong> Relax<br><strong>Lunch:</strong> Light<br><strong>Dinner:</strong> Soup']
        ),
        w3: phWeek(
            ['<strong>فطور:</strong> شوفان<br><strong>غداء:</strong> دجاج<br><strong>عشاء:</strong> سمك','<strong>فطور:</strong> بيض<br><strong>غداء:</strong> عدس<br><strong>عشاء:</strong> خفيف','<strong>فطور:</strong> زبادي<br><strong>غداء:</strong> سلطة<br><strong>عشاء:</strong> ديك','<strong>فطور:</strong> فواكه<br><strong>غداء:</strong> تونة<br><strong>عشاء:</strong> خضار','<strong>فطور:</strong> توست<br><strong>غداء:</strong> سمك<br><strong>عشاء:</strong> دجاج','<strong>فطور:</strong> شوفان<br><strong>غداء:</strong> خضار<br><strong>عشاء:</strong> حساء','<strong>فطور:</strong> استرخاء<br><strong>غداء:</strong> خفيف<br><strong>عشاء:</strong> مبكر'],
            ['<strong>Breakfast:</strong> Oats<br><strong>Lunch:</strong> Chicken<br><strong>Dinner:</strong> Fish','<strong>Breakfast:</strong> Eggs<br><strong>Lunch:</strong> Lentils<br><strong>Dinner:</strong> Light','<strong>Breakfast:</strong> Yogurt<br><strong>Lunch:</strong> Salad<br><strong>Dinner:</strong> Turkey','<strong>Breakfast:</strong> Fruit<br><strong>Lunch:</strong> Tuna<br><strong>Dinner:</strong> Vegetables','<strong>Breakfast:</strong> Toast<br><strong>Lunch:</strong> Fish<br><strong>Dinner:</strong> Chicken','<strong>Breakfast:</strong> Oats<br><strong>Lunch:</strong> Vegetables<br><strong>Dinner:</strong> Soup','<strong>Breakfast:</strong> Relax<br><strong>Lunch:</strong> Light<br><strong>Dinner:</strong> Early']
        )
    })
};

if (typeof window !== 'undefined') {
    window.PHYSICAL_GUIDES = PHYSICAL_GUIDES;
}
