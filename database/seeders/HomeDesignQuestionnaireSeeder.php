<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Questionnaire;
use Illuminate\Database\Seeder;

class HomeDesignQuestionnaireSeeder extends Seeder
{
    public function run(): void
    {
        // Version 1 starts as a draft for review. Never overwrite saved versions.
        $questionnaire = Questionnaire::firstOrCreate(
            [
                'slug' => 'home-design',
                'version' => 1,
            ],
            [
                'title_fa' => 'پرسشنامه طراحی داخلی خانه',
                'title_en' => 'Home Interior Design Questionnaire',
                'sections' => $this->sections(),
            ],
        );

        $questionCount = array_sum(array_map(
            static fn (array $section): int => count($section['questions']),
            $questionnaire->sections,
        ));

        $this->command?->info(sprintf(
            'Questionnaire #%d | v%d | %s | %d sections | %d questions | %s',
            $questionnaire->id,
            $questionnaire->version,
            $questionnaire->status,
            count($questionnaire->sections),
            $questionCount,
            $questionnaire->wasRecentlyCreated ? 'Created' : 'Already exists; unchanged',
        ));
    }

    private function sections(): array
    {
        return json_decode(<<<'JSON'
[
  {
    "key": "lifestyle",
    "title": {
      "fa": "شناخت فرد و سبک زندگی",
      "en": "Personal & Lifestyle Profile"
    },
    "questions": [
      {
        "key": "home_meaning",
        "type": "single",
        "label": {
          "fa": "خانه برای شما بیشتر چه مفهومی دارد؟",
          "en": "What does home mean to you most?"
        },
        "required": true,
        "max_choices": 1,
        "options": [
          {
            "value": "rest",
            "label": {
              "fa": "مکانی برای استراحت و آرامش",
              "en": "A place to rest and relax"
            }
          },
          {
            "value": "social",
            "label": {
              "fa": "فضایی برای دورهمی و معاشرت",
              "en": "A space for gatherings and socializing"
            }
          },
          {
            "value": "work",
            "label": {
              "fa": "محیطی برای کار و فعالیت‌های شخصی",
              "en": "A setting for work and personal activities"
            }
          },
          {
            "value": "creativity",
            "label": {
              "fa": "فضایی برای خلاقیت و علایق فردی",
              "en": "A space for creativity and personal interests"
            }
          },
          {
            "value": "solitude",
            "label": {
              "fa": "پناهگاهی برای خلوت و تنهایی",
              "en": "A sanctuary for privacy and solitude"
            }
          },
          {
            "value": "combined",
            "label": {
              "fa": "ترکیبی از موارد بالا",
              "en": "A combination of the above"
            }
          }
        ]
      },
      {
        "key": "household",
        "type": "multiple",
        "label": {
          "fa": "چه کسانی در این خانه زندگی می‌کنند؟",
          "en": "Who lives in this home?"
        },
        "required": true,
        "max_choices": null,
        "options": [
          {
            "value": "alone",
            "label": {
              "fa": "تنها زندگی می‌کنم.",
              "en": "I live alone."
            }
          },
          {
            "value": "spouse",
            "label": {
              "fa": "با همسرم زندگی می‌کنم.",
              "en": "I live with my spouse."
            }
          },
          {
            "value": "spouse_children",
            "label": {
              "fa": "با همسر و فرزند یا فرزندانم زندگی می‌کنم.",
              "en": "I live with my spouse and child or children."
            }
          },
          {
            "value": "family",
            "label": {
              "fa": "با خانواده‌ام زندگی می‌کنم.",
              "en": "I live with my family."
            }
          },
          {
            "value": "roommate",
            "label": {
              "fa": "با هم‌خانه زندگی می‌کنم.",
              "en": "I live with a roommate."
            }
          },
          {
            "value": "other",
            "label": {
              "fa": "سایر موارد",
              "en": "Other"
            }
          }
        ]
      },
      {
        "key": "time_at_home",
        "type": "single",
        "label": {
          "fa": "معمولاً چه میزان از زمان خود را در خانه می‌گذرانید؟",
          "en": "How much time do you usually spend at home?"
        },
        "required": true,
        "max_choices": 1,
        "options": [
          {
            "value": "all_day",
            "label": {
              "fa": "تقریباً تمام روز",
              "en": "Almost the entire day"
            }
          },
          {
            "value": "most_day",
            "label": {
              "fa": "بیشتر روز را",
              "en": "Most of the day"
            }
          },
          {
            "value": "half_day",
            "label": {
              "fa": "حدود نصف روز",
              "en": "About half the day"
            }
          },
          {
            "value": "evenings",
            "label": {
              "fa": "بیشتر شب‌ها و زمان استراحت",
              "en": "Mostly evenings and rest time"
            }
          },
          {
            "value": "limited",
            "label": {
              "fa": "فقط در ساعات محدودی از روز",
              "en": "Only a few hours a day"
            }
          }
        ]
      },
      {
        "key": "daily_activities",
        "type": "multiple",
        "label": {
          "fa": "کدام فعالیت‌ها بخش مهمی از زندگی روزمره شما در خانه هستند؟",
          "en": "Which activities are important parts of your everyday life at home?"
        },
        "required": true,
        "max_choices": null,
        "options": [
          {
            "value": "tv",
            "label": {
              "fa": "تماشای تلویزیون و فیلم",
              "en": "Watching TV and films"
            }
          },
          {
            "value": "reading",
            "label": {
              "fa": "مطالعه و کتاب‌خوانی",
              "en": "Reading"
            }
          },
          {
            "value": "work_study",
            "label": {
              "fa": "کار یا تحصیل",
              "en": "Working or studying"
            }
          },
          {
            "value": "cooking",
            "label": {
              "fa": "آشپزی",
              "en": "Cooking"
            }
          },
          {
            "value": "exercise",
            "label": {
              "fa": "ورزش و فعالیت بدنی",
              "en": "Exercise and physical activity"
            }
          },
          {
            "value": "social",
            "label": {
              "fa": "معاشرت و دورهمی",
              "en": "Socializing and gatherings"
            }
          },
          {
            "value": "games",
            "label": {
              "fa": "بازی و سرگرمی",
              "en": "Games and entertainment"
            }
          },
          {
            "value": "arts",
            "label": {
              "fa": "فعالیت‌های هنری و خلاقانه",
              "en": "Artistic and creative activities"
            }
          },
          {
            "value": "rest",
            "label": {
              "fa": "استراحت و خلوت",
              "en": "Rest and solitude"
            }
          },
          {
            "value": "plants",
            "label": {
              "fa": "نگهداری از گیاهان",
              "en": "Caring for plants"
            }
          },
          {
            "value": "other",
            "label": {
              "fa": "سایر موارد",
              "en": "Other"
            }
          }
        ]
      },
      {
        "key": "hosting_frequency",
        "type": "single",
        "label": {
          "fa": "معمولاً چند وقت یک‌بار در خانه مهمانی یا دورهمی برگزار می‌کنید؟",
          "en": "How often do you host parties or gatherings at home?"
        },
        "required": true,
        "max_choices": 1,
        "options": [
          {
            "value": "weekly",
            "label": {
              "fa": "تقریباً هر هفته",
              "en": "Almost every week"
            }
          },
          {
            "value": "several_monthly",
            "label": {
              "fa": "چند بار در ماه",
              "en": "Several times a month"
            }
          },
          {
            "value": "monthly",
            "label": {
              "fa": "ماهی یک بار",
              "en": "Once a month"
            }
          },
          {
            "value": "rarely",
            "label": {
              "fa": "به‌ندرت",
              "en": "Rarely"
            }
          },
          {
            "value": "never",
            "label": {
              "fa": "تقریباً هیچ‌وقت",
              "en": "Almost never"
            }
          }
        ]
      },
      {
        "key": "privacy_need",
        "type": "single",
        "label": {
          "fa": "چقدر به داشتن فضای خصوصی و خلوت در خانه نیاز دارید؟",
          "en": "How important is privacy and a quiet personal space at home?"
        },
        "required": true,
        "max_choices": 1,
        "options": [
          {
            "value": "very_high",
            "label": {
              "fa": "بسیار زیاد؛ به فضای مستقل برای خودم نیاز دارم.",
              "en": "Very important; I need an independent space of my own."
            }
          },
          {
            "value": "high",
            "label": {
              "fa": "زیاد؛ ترجیح می‌دهم بخشی از خانه فضای شخصی من باشد.",
              "en": "Important; I prefer part of the home to be my personal space."
            }
          },
          {
            "value": "medium",
            "label": {
              "fa": "متوسط؛ گاهی به خلوت نیاز دارم.",
              "en": "Moderately important; I occasionally need privacy."
            }
          },
          {
            "value": "low",
            "label": {
              "fa": "کم؛ بیشتر فضاهای مشترک را ترجیح می‌دهم.",
              "en": "Not very important; I prefer shared spaces."
            }
          }
        ]
      },
      {
        "key": "pets",
        "type": "single",
        "label": {
          "fa": "آیا در خانه حیوان خانگی دارید؟",
          "en": "Do you have a pet at home?"
        },
        "required": true,
        "max_choices": 1,
        "options": [
          {
            "value": "dog",
            "label": {
              "fa": "بله، سگ",
              "en": "Yes, a dog"
            }
          },
          {
            "value": "cat",
            "label": {
              "fa": "بله، گربه",
              "en": "Yes, a cat"
            }
          },
          {
            "value": "other_pet",
            "label": {
              "fa": "بله، حیوان خانگی دیگر",
              "en": "Yes, another pet"
            }
          },
          {
            "value": "planning",
            "label": {
              "fa": "خیر، اما قصد نگهداری دارم.",
              "en": "No, but I plan to have one."
            }
          },
          {
            "value": "none",
            "label": {
              "fa": "خیر",
              "en": "No"
            }
          }
        ]
      },
      {
        "key": "work_from_home",
        "type": "single",
        "label": {
          "fa": "آیا در خانه کار یا فعالیت حرفه‌ای انجام می‌دهید؟",
          "en": "Do you work or carry out professional activities at home?"
        },
        "required": true,
        "max_choices": 1,
        "options": [
          {
            "value": "full_time",
            "label": {
              "fa": "بله، به‌صورت تمام‌وقت",
              "en": "Yes, full-time"
            }
          },
          {
            "value": "part_time",
            "label": {
              "fa": "بله، به‌صورت پاره‌وقت",
              "en": "Yes, part-time"
            }
          },
          {
            "value": "occasionally",
            "label": {
              "fa": "گاهی و در مواقع ضروری",
              "en": "Occasionally, when necessary"
            }
          },
          {
            "value": "no",
            "label": {
              "fa": "خیر",
              "en": "No"
            }
          }
        ]
      }
    ]
  },
  {
    "key": "functional_needs",
    "title": {
      "fa": "نیازهای عملکردی خانه",
      "en": "Functional Needs"
    },
    "questions": [
      {
        "key": "important_spaces",
        "type": "multiple",
        "label": {
          "fa": "کدام فضاها در خانه برای شما اهمیت بیشتری دارند؟",
          "en": "Which spaces in your home are most important to you?"
        },
        "required": true,
        "max_choices": 4,
        "options": [
          {
            "value": "living",
            "label": {
              "fa": "نشیمن و پذیرایی",
              "en": "Living and reception areas"
            }
          },
          {
            "value": "kitchen",
            "label": {
              "fa": "آشپزخانه",
              "en": "Kitchen"
            }
          },
          {
            "value": "dining",
            "label": {
              "fa": "فضای غذاخوری",
              "en": "Dining area"
            }
          },
          {
            "value": "primary_bedroom",
            "label": {
              "fa": "اتاق خواب اصلی",
              "en": "Primary bedroom"
            }
          },
          {
            "value": "child_bedroom",
            "label": {
              "fa": "اتاق خواب فرزند",
              "en": "Child's bedroom"
            }
          },
          {
            "value": "office",
            "label": {
              "fa": "اتاق کار یا مطالعه",
              "en": "Office or study"
            }
          },
          {
            "value": "guest",
            "label": {
              "fa": "اتاق مهمان",
              "en": "Guest room"
            }
          },
          {
            "value": "bathroom",
            "label": {
              "fa": "سرویس بهداشتی و حمام",
              "en": "Toilet and bathroom"
            }
          },
          {
            "value": "gym",
            "label": {
              "fa": "فضای ورزشی",
              "en": "Exercise area"
            }
          },
          {
            "value": "entertainment",
            "label": {
              "fa": "فضای سرگرمی و تفریح",
              "en": "Entertainment and recreation area"
            }
          },
          {
            "value": "outdoor",
            "label": {
              "fa": "تراس، بالکن یا حیاط",
              "en": "Terrace, balcony or courtyard"
            }
          },
          {
            "value": "storage",
            "label": {
              "fa": "فضای نگهداری وسایل و انباری",
              "en": "Storage space and storeroom"
            }
          }
        ]
      },
      {
        "key": "living_expectations",
        "type": "multiple",
        "label": {
          "fa": "مهم‌ترین انتظارات شما از فضای نشیمن چیست؟",
          "en": "What are your most important expectations for the living area?"
        },
        "required": true,
        "max_choices": null,
        "options": [
          {
            "value": "rest",
            "label": {
              "fa": "فضایی راحت برای استراحت روزانه",
              "en": "A comfortable space for daily rest"
            }
          },
          {
            "value": "tv",
            "label": {
              "fa": "تماشای تلویزیون و فیلم",
              "en": "Watching TV and films"
            }
          },
          {
            "value": "family",
            "label": {
              "fa": "دورهمی خانوادگی و معاشرت",
              "en": "Family gatherings and socializing"
            }
          },
          {
            "value": "guests",
            "label": {
              "fa": "پذیرایی از مهمان",
              "en": "Hosting guests"
            }
          },
          {
            "value": "reading",
            "label": {
              "fa": "مطالعه و کتاب‌خوانی",
              "en": "Reading"
            }
          },
          {
            "value": "children",
            "label": {
              "fa": "بازی کودکان",
              "en": "Children's play"
            }
          },
          {
            "value": "hobbies",
            "label": {
              "fa": "انجام فعالیت‌های شخصی و سرگرمی",
              "en": "Personal activities and hobbies"
            }
          },
          {
            "value": "all",
            "label": {
              "fa": "ترکیبی از همه این موارد",
              "en": "A combination of all these activities"
            }
          }
        ]
      },
      {
        "key": "kitchen_features",
        "type": "multiple",
        "label": {
          "fa": "آشپزخانه ایده‌آل شما چه ویژگی‌هایی باید داشته باشد؟",
          "en": "Which features should your ideal kitchen have?"
        },
        "required": true,
        "max_choices": null,
        "options": [
          {
            "value": "daily_cooking",
            "label": {
              "fa": "فضای کافی برای آشپزی روزانه",
              "en": "Enough space for everyday cooking"
            }
          },
          {
            "value": "professional_cooking",
            "label": {
              "fa": "فضای مناسب برای آشپزی حرفه‌ای و مفصل",
              "en": "Space for professional or elaborate cooking"
            }
          },
          {
            "value": "island",
            "label": {
              "fa": "کانتر یا جزیره برای آماده‌سازی غذا",
              "en": "A counter or island for food preparation"
            }
          },
          {
            "value": "pantry",
            "label": {
              "fa": "فضای کافی برای نگهداری مواد غذایی",
              "en": "Ample food storage"
            }
          },
          {
            "value": "cabinets",
            "label": {
              "fa": "کابینت و فضای ذخیره‌سازی زیاد",
              "en": "Plenty of cabinets and storage"
            }
          },
          {
            "value": "dining",
            "label": {
              "fa": "فضای غذاخوری داخل آشپزخانه",
              "en": "An in-kitchen dining area"
            }
          },
          {
            "value": "open",
            "label": {
              "fa": "آشپزخانه باز و متصل به نشیمن",
              "en": "An open kitchen connected to the living area"
            }
          },
          {
            "value": "closed",
            "label": {
              "fa": "آشپزخانه مستقل و جدا از فضای نشیمن",
              "en": "A separate kitchen independent of the living area"
            }
          },
          {
            "value": "equipment",
            "label": {
              "fa": "تجهیزات و لوازم مدرن و کامل",
              "en": "Modern, comprehensive appliances and equipment"
            }
          }
        ]
      },
      {
        "key": "dining_type",
        "type": "single",
        "label": {
          "fa": "چه نوع فضای غذاخوری را ترجیح می‌دهید؟",
          "en": "What type of dining area do you prefer?"
        },
        "required": true,
        "max_choices": 1,
        "options": [
          {
            "value": "formal",
            "label": {
              "fa": "میز غذاخوری رسمی و مستقل",
              "en": "A formal, separate dining table"
            }
          },
          {
            "value": "near_kitchen",
            "label": {
              "fa": "میز غذاخوری روزمره در نزدیکی آشپزخانه",
              "en": "An everyday dining table near the kitchen"
            }
          },
          {
            "value": "counter",
            "label": {
              "fa": "کانتر یا جزیره برای صرف غذا",
              "en": "A counter or island for dining"
            }
          },
          {
            "value": "compact",
            "label": {
              "fa": "میز کوچک و جمع‌وجور",
              "en": "A small, compact table"
            }
          },
          {
            "value": "not_priority",
            "label": {
              "fa": "فضای غذاخوری برای من اولویت ندارد.",
              "en": "A dining area is not a priority for me."
            }
          }
        ]
      },
      {
        "key": "bedroom_features",
        "type": "multiple",
        "label": {
          "fa": "اتاق خواب شما باید چه امکاناتی داشته باشد؟",
          "en": "Which features should your bedroom have?"
        },
        "required": true,
        "max_choices": null,
        "options": [
          {
            "value": "sleep",
            "label": {
              "fa": "فضای خواب و استراحت",
              "en": "Space for sleeping and relaxing"
            }
          },
          {
            "value": "wardrobe",
            "label": {
              "fa": "کمد لباس بزرگ و جادار",
              "en": "A large, spacious wardrobe"
            }
          },
          {
            "value": "closet",
            "label": {
              "fa": "اتاق لباس یا کلوزت",
              "en": "A walk-in closet or dressing room"
            }
          },
          {
            "value": "vanity",
            "label": {
              "fa": "میز آرایش",
              "en": "A dressing table"
            }
          },
          {
            "value": "work",
            "label": {
              "fa": "فضای مطالعه یا کار",
              "en": "A study or work area"
            }
          },
          {
            "value": "tv",
            "label": {
              "fa": "تلویزیون و فضای سرگرمی",
              "en": "TV and entertainment area"
            }
          },
          {
            "value": "seating",
            "label": {
              "fa": "فضای نشیمن کوچک",
              "en": "A small seating area"
            }
          },
          {
            "value": "ensuite",
            "label": {
              "fa": "سرویس بهداشتی و حمام اختصاصی",
              "en": "An en-suite toilet and bathroom"
            }
          },
          {
            "value": "personal_storage",
            "label": {
              "fa": "فضای نگهداری وسایل شخصی",
              "en": "Storage for personal belongings"
            }
          }
        ]
      },
      {
        "key": "storage_needs",
        "type": "multiple",
        "label": {
          "fa": "چه نوع فضاهای ذخیره‌سازی در خانه نیاز دارید؟",
          "en": "What types of storage do you need at home?"
        },
        "required": true,
        "max_choices": null,
        "options": [
          {
            "value": "wardrobe",
            "label": {
              "fa": "کمد لباس بیشتر",
              "en": "More wardrobe space"
            }
          },
          {
            "value": "hidden",
            "label": {
              "fa": "کمد دیواری و فضای ذخیره‌سازی مخفی",
              "en": "Built-in cupboards and concealed storage"
            }
          },
          {
            "value": "storeroom",
            "label": {
              "fa": "انباری مستقل",
              "en": "A separate storeroom"
            }
          },
          {
            "value": "cleaning",
            "label": {
              "fa": "فضای نگهداری وسایل نظافت و شست‌وشو",
              "en": "Storage for cleaning and laundry supplies"
            }
          },
          {
            "value": "entrance",
            "label": {
              "fa": "فضای نگهداری کفش و لباس ورودی",
              "en": "Entryway shoe and coat storage"
            }
          },
          {
            "value": "books",
            "label": {
              "fa": "کتابخانه و قفسه",
              "en": "Bookcases and shelves"
            }
          },
          {
            "value": "display",
            "label": {
              "fa": "ویترین و فضای نمایش اشیای دکوراتیو",
              "en": "Display cabinets and decorative object displays"
            }
          },
          {
            "value": "hobbies",
            "label": {
              "fa": "فضای نگهداری وسایل ورزشی و سرگرمی",
              "en": "Storage for sport and hobby equipment"
            }
          },
          {
            "value": "seasonal",
            "label": {
              "fa": "فضای نگهداری لوازم فصلی",
              "en": "Seasonal storage"
            }
          }
        ]
      },
      {
        "key": "multipurpose_spaces",
        "type": "single",
        "label": {
          "fa": "آیا به فضاهای چندمنظوره در خانه نیاز دارید؟",
          "en": "Do you need multipurpose spaces at home?"
        },
        "required": true,
        "max_choices": 1,
        "options": [
          {
            "value": "prefer",
            "label": {
              "fa": "بله، دوست دارم یک فضا چند کاربرد داشته باشد.",
              "en": "Yes, I like spaces that serve multiple functions."
            }
          },
          {
            "value": "limited_area",
            "label": {
              "fa": "بله، به دلیل محدودیت متراژ به آن نیاز دارم.",
              "en": "Yes, due to limited floor area."
            }
          },
          {
            "value": "separate",
            "label": {
              "fa": "ترجیح می‌دهم هر فضا کاربرد مستقل خودش را داشته باشد.",
              "en": "I prefer each space to have its own separate function."
            }
          },
          {
            "value": "no",
            "label": {
              "fa": "خیر، نیازی به فضای چندمنظوره ندارم.",
              "en": "No, I do not need multipurpose spaces."
            }
          }
        ]
      },
      {
        "key": "personal_work_space",
        "type": "single",
        "label": {
          "fa": "آیا به فضای اختصاصی برای کار یا فعالیت‌های شخصی نیاز دارید؟",
          "en": "Do you need a dedicated space for work or personal activities?"
        },
        "required": true,
        "max_choices": 1,
        "options": [
          {
            "value": "office",
            "label": {
              "fa": "بله، اتاق کار مستقل",
              "en": "Yes, a separate home office"
            }
          },
          {
            "value": "desk",
            "label": {
              "fa": "بله، میز کار در بخشی از خانه",
              "en": "Yes, a desk in part of the home"
            }
          },
          {
            "value": "study",
            "label": {
              "fa": "بله، فضای اختصاصی برای مطالعه",
              "en": "Yes, a dedicated reading or study area"
            }
          },
          {
            "value": "art",
            "label": {
              "fa": "بله، فضای فعالیت هنری یا خلاقانه",
              "en": "Yes, a space for artistic or creative activities"
            }
          },
          {
            "value": "gym",
            "label": {
              "fa": "بله، فضای ورزش در خانه",
              "en": "Yes, a home exercise area"
            }
          },
          {
            "value": "no",
            "label": {
              "fa": "خیر، نیازی ندارم.",
              "en": "No, I do not need one."
            }
          }
        ]
      },
      {
        "key": "functional_problems",
        "type": "multiple",
        "label": {
          "fa": "بزرگ‌ترین مشکل خانه فعلی شما از نظر عملکردی چیست؟",
          "en": "What are the biggest functional problems with your current home?"
        },
        "required": true,
        "max_choices": null,
        "options": [
          {
            "value": "storage",
            "label": {
              "fa": "کمبود فضای ذخیره‌سازی",
              "en": "Insufficient storage"
            }
          },
          {
            "value": "space",
            "label": {
              "fa": "کمبود فضای کافی برای فعالیت‌ها",
              "en": "Insufficient space for activities"
            }
          },
          {
            "value": "furniture",
            "label": {
              "fa": "چیدمان نامناسب مبلمان",
              "en": "Poor furniture arrangement"
            }
          },
          {
            "value": "zoning",
            "label": {
              "fa": "تفکیک نامناسب فضاها",
              "en": "Poor separation of spaces"
            }
          },
          {
            "value": "privacy",
            "label": {
              "fa": "کمبود حریم خصوصی",
              "en": "Lack of privacy"
            }
          },
          {
            "value": "gathering",
            "label": {
              "fa": "نبود فضای مناسب برای دورهمی",
              "en": "Lack of suitable gathering space"
            }
          },
          {
            "value": "daylight",
            "label": {
              "fa": "نور طبیعی ناکافی",
              "en": "Insufficient natural light"
            }
          },
          {
            "value": "circulation",
            "label": {
              "fa": "مسیرهای رفت‌وآمد نامناسب",
              "en": "Poor circulation routes"
            }
          },
          {
            "value": "small_kitchen",
            "label": {
              "fa": "کوچک بودن آشپزخانه",
              "en": "A small kitchen"
            }
          },
          {
            "value": "work",
            "label": {
              "fa": "نداشتن فضای کار یا مطالعه",
              "en": "Lack of work or study space"
            }
          },
          {
            "value": "none",
            "label": {
              "fa": "خانه مشکل عملکردی خاصی ندارد.",
              "en": "The home has no particular functional issues."
            }
          },
          {
            "value": "other",
            "label": {
              "fa": "سایر موارد",
              "en": "Other"
            }
          }
        ]
      },
      {
        "key": "top_improvements",
        "type": "multiple",
        "label": {
          "fa": "اگر قرار باشد فقط سه مورد را در خانه خود بهبود دهید، چه چیزهایی را انتخاب می‌کنید؟",
          "en": "If you could improve only three things in your home, what would you choose?"
        },
        "required": true,
        "max_choices": 3,
        "options": [
          {
            "value": "storage",
            "label": {
              "fa": "افزایش فضای ذخیره‌سازی",
              "en": "Increase storage"
            }
          },
          {
            "value": "space",
            "label": {
              "fa": "بزرگ‌تر و کاربردی‌تر شدن فضاها",
              "en": "Make spaces larger and more functional"
            }
          },
          {
            "value": "furniture",
            "label": {
              "fa": "بهبود چیدمان و مبلمان",
              "en": "Improve furniture and layout"
            }
          },
          {
            "value": "new_spaces",
            "label": {
              "fa": "ایجاد فضاهای جدید",
              "en": "Create new spaces"
            }
          },
          {
            "value": "lighting",
            "label": {
              "fa": "افزایش نور و روشنایی",
              "en": "Increase light and brightness"
            }
          },
          {
            "value": "privacy",
            "label": {
              "fa": "ایجاد حریم خصوصی بیشتر",
              "en": "Increase privacy"
            }
          },
          {
            "value": "connections",
            "label": {
              "fa": "بهبود ارتباط بین فضاها",
              "en": "Improve connections between spaces"
            }
          },
          {
            "value": "comfort",
            "label": {
              "fa": "افزایش راحتی و آسایش",
              "en": "Increase comfort"
            }
          },
          {
            "value": "appearance",
            "label": {
              "fa": "زیباتر شدن ظاهر خانه",
              "en": "Make the home more visually attractive"
            }
          }
        ]
      }
    ]
  },
  {
    "key": "aesthetics",
    "title": {
      "fa": "شناخت سلیقه و هویت بصری",
      "en": "Aesthetic Preferences"
    },
    "questions": [
      {
        "key": "desired_feeling",
        "type": "multiple",
        "label": {
          "fa": "دوست دارید فضای خانه‌تان در نگاه اول چه حسی به شما منتقل کند؟",
          "en": "What feelings would you like your home to evoke at first glance?"
        },
        "required": true,
        "max_choices": 3,
        "options": [
          {
            "value": "relaxing",
            "label": {
              "fa": "آرامش‌بخش و دلنشین",
              "en": "Calming and pleasant"
            }
          },
          {
            "value": "warm",
            "label": {
              "fa": "گرم و صمیمی",
              "en": "Warm and inviting"
            }
          },
          {
            "value": "luxury",
            "label": {
              "fa": "لوکس و باشکوه",
              "en": "Luxurious and grand"
            }
          },
          {
            "value": "simple",
            "label": {
              "fa": "ساده و خلوت",
              "en": "Simple and uncluttered"
            }
          },
          {
            "value": "modern",
            "label": {
              "fa": "مدرن و امروزی",
              "en": "Modern and up-to-date"
            }
          },
          {
            "value": "creative",
            "label": {
              "fa": "هنری و خلاقانه",
              "en": "Artistic and creative"
            }
          },
          {
            "value": "unique",
            "label": {
              "fa": "خاص و متفاوت",
              "en": "Distinctive and unique"
            }
          },
          {
            "value": "natural",
            "label": {
              "fa": "طبیعی و نزدیک به طبیعت",
              "en": "Natural and close to nature"
            }
          },
          {
            "value": "elegant",
            "label": {
              "fa": "شیک و منظم",
              "en": "Elegant and orderly"
            }
          },
          {
            "value": "energetic",
            "label": {
              "fa": "پرانرژی و سرزنده",
              "en": "Energetic and lively"
            }
          },
          {
            "value": "cozy",
            "label": {
              "fa": "دنج و راحت",
              "en": "Cozy and comfortable"
            }
          }
        ]
      },
      {
        "key": "color_palette",
        "type": "single",
        "label": {
          "fa": "کدام ترکیب رنگی را بیشتر می‌پسندید؟",
          "en": "Which color palette do you prefer?"
        },
        "required": true,
        "max_choices": 1,
        "options": [
          {
            "value": "light_neutral",
            "label": {
              "fa": "رنگ‌های روشن و خنثی؛ سفید، کرم، بژ و طوسی روشن",
              "en": "Light neutrals: white, cream, beige and light gray"
            }
          },
          {
            "value": "warm_earth",
            "label": {
              "fa": "رنگ‌های گرم و خاکی؛ قهوه‌ای، آجری، شتری و خاکی",
              "en": "Warm earth tones: brown, brick, camel and earthy shades"
            }
          },
          {
            "value": "cool_soft",
            "label": {
              "fa": "رنگ‌های سرد و ملایم؛ آبی، سبز و طوسی",
              "en": "Soft cool tones: blue, green and gray"
            }
          },
          {
            "value": "dark_deep",
            "label": {
              "fa": "رنگ‌های تیره و عمیق؛ زغالی، سرمه‌ای، زیتونی و قهوه‌ای تیره",
              "en": "Deep dark tones: charcoal, navy, olive and dark brown"
            }
          },
          {
            "value": "vibrant",
            "label": {
              "fa": "رنگ‌های شاد و متنوع؛ ترکیب چند رنگ شاخص",
              "en": "Cheerful, varied colors with several bold accents"
            }
          },
          {
            "value": "neutral_accent",
            "label": {
              "fa": "ترکیب رنگ‌های خنثی با یک یا دو رنگ برجسته",
              "en": "Neutrals with one or two accent colors"
            }
          }
        ]
      },
      {
        "key": "materials",
        "type": "multiple",
        "label": {
          "fa": "کدام نوع متریال و بافت را بیشتر دوست دارید؟",
          "en": "Which materials and textures do you prefer?"
        },
        "required": true,
        "max_choices": null,
        "options": [
          {
            "value": "wood",
            "label": {
              "fa": "چوب طبیعی",
              "en": "Natural wood"
            }
          },
          {
            "value": "stone",
            "label": {
              "fa": "سنگ طبیعی و رگه‌دار",
              "en": "Natural veined stone"
            }
          },
          {
            "value": "concrete",
            "label": {
              "fa": "بتن و سطوح سیمانی",
              "en": "Concrete and cement surfaces"
            }
          },
          {
            "value": "metal",
            "label": {
              "fa": "فلز و استیل",
              "en": "Metal and steel"
            }
          },
          {
            "value": "glass",
            "label": {
              "fa": "شیشه و سطوح شفاف",
              "en": "Glass and transparent surfaces"
            }
          },
          {
            "value": "natural_fabric",
            "label": {
              "fa": "پارچه‌های طبیعی مثل کتان و لینن",
              "en": "Natural fabrics such as cotton and linen"
            }
          },
          {
            "value": "leather",
            "label": {
              "fa": "چرم",
              "en": "Leather"
            }
          },
          {
            "value": "glossy",
            "label": {
              "fa": "سطوح براق و صیقلی",
              "en": "Glossy and polished surfaces"
            }
          },
          {
            "value": "rough",
            "label": {
              "fa": "بافت‌های زبر و خام",
              "en": "Rough and raw textures"
            }
          },
          {
            "value": "handmade",
            "label": {
              "fa": "متریال‌های دست‌ساز و هنری",
              "en": "Handcrafted and artistic materials"
            }
          }
        ]
      },
      {
        "key": "furniture_style",
        "type": "single",
        "label": {
          "fa": "چه نوع مبلمانی را بیشتر می‌پسندید؟",
          "en": "What type of furniture do you prefer?"
        },
        "required": true,
        "max_choices": 1,
        "options": [
          {
            "value": "minimal",
            "label": {
              "fa": "ساده، ظریف و بدون جزئیات اضافه",
              "en": "Simple, refined and without extra ornament"
            }
          },
          {
            "value": "soft",
            "label": {
              "fa": "حجیم، راحت و نرم",
              "en": "Substantial, comfortable and soft"
            }
          },
          {
            "value": "luxury",
            "label": {
              "fa": "رسمی، لوکس و با جزئیات تزئینی",
              "en": "Formal, luxurious and decorative"
            }
          },
          {
            "value": "sculptural",
            "label": {
              "fa": "خاص، متفاوت و مجسمه‌وار",
              "en": "Distinctive, unusual and sculptural"
            }
          },
          {
            "value": "classic",
            "label": {
              "fa": "کلاسیک و ماندگار",
              "en": "Classic and timeless"
            }
          },
          {
            "value": "mixed",
            "label": {
              "fa": "ترکیبی از مدل‌های مختلف",
              "en": "A combination of different styles"
            }
          }
        ]
      },
      {
        "key": "decoration_level",
        "type": "single",
        "label": {
          "fa": "چه میزان تزئینات و جزئیات را در فضای خانه می‌پسندید؟",
          "en": "How much decoration and detail do you prefer in your home?"
        },
        "required": true,
        "max_choices": 1,
        "options": [
          {
            "value": "very_low",
            "label": {
              "fa": "بسیار کم؛ فضای خلوت و مینیمال",
              "en": "Very little; an uncluttered, minimalist space"
            }
          },
          {
            "value": "low",
            "label": {
              "fa": "کم؛ فقط چند عنصر شاخص",
              "en": "Little; only a few statement elements"
            }
          },
          {
            "value": "medium",
            "label": {
              "fa": "متوسط؛ تعادل بین سادگی و تزئینات",
              "en": "Moderate; a balance between simplicity and decoration"
            }
          },
          {
            "value": "high",
            "label": {
              "fa": "زیاد؛ آثار هنری، اکسسوری و جزئیات متنوع",
              "en": "A lot; artwork, accessories and varied details"
            }
          },
          {
            "value": "very_high",
            "label": {
              "fa": "بسیار زیاد؛ فضای پرجزئیات و لایه‌لایه",
              "en": "Very much; a richly detailed, layered space"
            }
          }
        ]
      },
      {
        "key": "preferred_forms",
        "type": "single",
        "label": {
          "fa": "چه نوع فرم‌هایی را بیشتر دوست دارید؟",
          "en": "Which types of forms do you prefer?"
        },
        "required": true,
        "max_choices": 1,
        "options": [
          {
            "value": "geometric",
            "label": {
              "fa": "خطوط صاف و هندسی",
              "en": "Straight, geometric lines"
            }
          },
          {
            "value": "curved",
            "label": {
              "fa": "فرم‌های نرم و منحنی",
              "en": "Soft, curved forms"
            }
          },
          {
            "value": "mixed",
            "label": {
              "fa": "ترکیبی از خطوط صاف و منحنی",
              "en": "A combination of straight and curved lines"
            }
          },
          {
            "value": "asymmetric",
            "label": {
              "fa": "فرم‌های نامتقارن و غیرمعمول",
              "en": "Asymmetric and unusual forms"
            }
          },
          {
            "value": "organic",
            "label": {
              "fa": "فرم‌های ساده و ارگانیک الهام‌گرفته از طبیعت",
              "en": "Simple, organic forms inspired by nature"
            }
          }
        ]
      },
      {
        "key": "lighting_preference",
        "type": "single",
        "label": {
          "fa": "نورپردازی موردعلاقه شما کدام است؟",
          "en": "What lighting do you prefer?"
        },
        "required": true,
        "max_choices": 1,
        "options": [
          {
            "value": "daylight",
            "label": {
              "fa": "نور طبیعی زیاد و فضای روشن",
              "en": "Abundant daylight and bright spaces"
            }
          },
          {
            "value": "warm",
            "label": {
              "fa": "نور گرم و ملایم",
              "en": "Warm, soft lighting"
            }
          },
          {
            "value": "indirect",
            "label": {
              "fa": "نورپردازی غیرمستقیم و مخفی",
              "en": "Indirect and concealed lighting"
            }
          },
          {
            "value": "decorative",
            "label": {
              "fa": "نورهای شاخص و دکوراتیو",
              "en": "Statement and decorative lighting"
            }
          },
          {
            "value": "layered",
            "label": {
              "fa": "ترکیبی از نور عمومی و نورهای موضعی",
              "en": "A combination of ambient and task lighting"
            }
          },
          {
            "value": "dramatic",
            "label": {
              "fa": "فضای نسبتاً کم‌نور و دراماتیک",
              "en": "A relatively dim, dramatic atmosphere"
            }
          }
        ]
      },
      {
        "key": "layout_preference",
        "type": "single",
        "label": {
          "fa": "کدام گزینه به سلیقه شما در چیدمان نزدیک‌تر است؟",
          "en": "Which option best describes your layout preferences?"
        },
        "required": true,
        "max_choices": 1,
        "options": [
          {
            "value": "symmetrical",
            "label": {
              "fa": "تقارن و نظم در چیدمان",
              "en": "Symmetrical and orderly arrangement"
            }
          },
          {
            "value": "informal",
            "label": {
              "fa": "چیدمان آزاد و غیررسمی",
              "en": "Free and informal arrangement"
            }
          },
          {
            "value": "balanced",
            "label": {
              "fa": "چیدمان متعادل با ترکیب عناصر متفاوت",
              "en": "A balanced arrangement of varied elements"
            }
          },
          {
            "value": "unconventional",
            "label": {
              "fa": "چیدمان خاص و غیرمتعارف",
              "en": "A distinctive, unconventional arrangement"
            }
          },
          {
            "value": "minimal",
            "label": {
              "fa": "چیدمان ساده با تعداد محدودی وسیله",
              "en": "A simple arrangement with few items"
            }
          }
        ]
      },
      {
        "key": "art_interest",
        "type": "single",
        "label": {
          "fa": "چقدر به استفاده از آثار هنری و اشیای دکوراتیو علاقه دارید؟",
          "en": "How interested are you in using artwork and decorative objects?"
        },
        "required": true,
        "max_choices": 1,
        "options": [
          {
            "value": "very_high",
            "label": {
              "fa": "خیلی زیاد؛ دوست دارم خانه شخصیت هنری داشته باشد.",
              "en": "Very interested; I want my home to have an artistic identity."
            }
          },
          {
            "value": "high",
            "label": {
              "fa": "زیاد؛ چند اثر هنری شاخص را ترجیح می‌دهم.",
              "en": "Interested; I prefer a few statement artworks."
            }
          },
          {
            "value": "medium",
            "label": {
              "fa": "متوسط؛ به‌اندازه‌ای که فضا شلوغ نشود.",
              "en": "Moderately interested, as long as the space does not become cluttered."
            }
          },
          {
            "value": "low",
            "label": {
              "fa": "کم؛ ترجیح می‌دهم دکوراسیون ساده باشد.",
              "en": "Not very interested; I prefer simple decor."
            }
          },
          {
            "value": "none",
            "label": {
              "fa": "اصلاً برایم اولویت ندارد.",
              "en": "Not a priority at all."
            }
          }
        ]
      },
      {
        "key": "design_styles",
        "type": "multiple",
        "label": {
          "fa": "کدام سبک‌های طراحی داخلی را می‌شناسید و به آن‌ها علاقه دارید؟",
          "en": "Which interior design styles are you familiar with and interested in?"
        },
        "required": false,
        "max_choices": null,
        "options": [
          {
            "value": "minimal",
            "label": {
              "fa": "مینیمال",
              "en": "Minimalist"
            }
          },
          {
            "value": "modern",
            "label": {
              "fa": "مدرن",
              "en": "Modern"
            }
          },
          {
            "value": "contemporary",
            "label": {
              "fa": "معاصر",
              "en": "Contemporary"
            }
          },
          {
            "value": "classic",
            "label": {
              "fa": "کلاسیک",
              "en": "Classic"
            }
          },
          {
            "value": "neoclassic",
            "label": {
              "fa": "نئوکلاسیک",
              "en": "Neoclassical"
            }
          },
          {
            "value": "industrial",
            "label": {
              "fa": "صنعتی (Industrial)",
              "en": "Industrial"
            }
          },
          {
            "value": "scandinavian",
            "label": {
              "fa": "اسکاندیناوی",
              "en": "Scandinavian"
            }
          },
          {
            "value": "japandi",
            "label": {
              "fa": "ژاپندی (Japandi)",
              "en": "Japandi"
            }
          },
          {
            "value": "rustic",
            "label": {
              "fa": "روستیک (Rustic)",
              "en": "Rustic"
            }
          },
          {
            "value": "midcentury",
            "label": {
              "fa": "میانه قرن (Mid-century Modern)",
              "en": "Mid-century Modern"
            }
          },
          {
            "value": "bohemian",
            "label": {
              "fa": "بوهمین (Bohemian)",
              "en": "Bohemian"
            }
          },
          {
            "value": "eclectic",
            "label": {
              "fa": "اکلکتیک (Eclectic)",
              "en": "Eclectic"
            }
          },
          {
            "value": "unfamiliar",
            "label": {
              "fa": "هیچ‌کدام را به‌خوبی نمی‌شناسم.",
              "en": "I am not very familiar with any of these."
            }
          }
        ]
      },
      {
        "key": "design_dislikes",
        "type": "multiple",
        "label": {
          "fa": "چه چیزهایی را در طراحی داخلی نمی‌پسندید؟",
          "en": "What do you dislike in interior design?"
        },
        "required": true,
        "max_choices": null,
        "options": [
          {
            "value": "strong_colors",
            "label": {
              "fa": "رنگ‌های خیلی تند و پرکنتراست",
              "en": "Very vivid, high-contrast colors"
            }
          },
          {
            "value": "dull_neutral",
            "label": {
              "fa": "رنگ‌های خیلی خنثی و بی‌روح",
              "en": "Overly neutral, lifeless colors"
            }
          },
          {
            "value": "clutter",
            "label": {
              "fa": "فضاهای شلوغ و پرجزئیات",
              "en": "Cluttered, overly detailed spaces"
            }
          },
          {
            "value": "empty",
            "label": {
              "fa": "فضاهای بیش از حد ساده و خالی",
              "en": "Overly simple, empty spaces"
            }
          },
          {
            "value": "bulky",
            "label": {
              "fa": "مبلمان بزرگ و حجیم",
              "en": "Large, bulky furniture"
            }
          },
          {
            "value": "small",
            "label": {
              "fa": "مبلمان ظریف و کوچک",
              "en": "Small, delicate furniture"
            }
          },
          {
            "value": "organic",
            "label": {
              "fa": "فرم‌های منحنی و ارگانیک",
              "en": "Curved and organic forms"
            }
          },
          {
            "value": "sharp",
            "label": {
              "fa": "خطوط تیز و هندسی",
              "en": "Sharp, geometric lines"
            }
          },
          {
            "value": "glossy",
            "label": {
              "fa": "متریال‌های براق",
              "en": "Glossy materials"
            }
          },
          {
            "value": "raw",
            "label": {
              "fa": "متریال‌های خام و طبیعی",
              "en": "Raw and natural materials"
            }
          },
          {
            "value": "ornate",
            "label": {
              "fa": "تزئینات و تجمل زیاد",
              "en": "Excessive ornament and luxury"
            }
          },
          {
            "value": "none",
            "label": {
              "fa": "هیچ‌کدام از موارد بالا",
              "en": "None of the above"
            }
          }
        ]
      },
      {
        "key": "design_reference",
        "type": "single",
        "label": {
          "fa": "آیا تصویر یا نمونه‌ای از فضای داخلی دارید که واقعاً دوستش داشته باشید؟",
          "en": "Do you have an image or example of an interior that you really like?"
        },
        "required": true,
        "max_choices": 1,
        "options": [
          {
            "value": "upload",
            "label": {
              "fa": "بله، می‌توانم تصویر آپلود کنم.",
              "en": "Yes, I can upload an image."
            }
          },
          {
            "value": "link",
            "label": {
              "fa": "بله، لینک یا آدرس صفحه‌ای دارم.",
              "en": "Yes, I have a link or page URL."
            }
          },
          {
            "value": "suggested",
            "label": {
              "fa": "خیر، اما دوست دارم از بین تصاویر پیشنهادی انتخاب کنم.",
              "en": "No, but I would like to choose from suggested images."
            }
          },
          {
            "value": "none",
            "label": {
              "fa": "هنوز نمونه مشخصی ندارم.",
              "en": "I do not have a specific example yet."
            }
          }
        ]
      }
    ]
  },
  {
    "key": "property",
    "title": {
      "fa": "شناخت وضعیت فیزیکی خانه",
      "en": "Space & Property Information"
    },
    "questions": [
      {
        "key": "property_type",
        "type": "single",
        "label": {
          "fa": "نوع ملکی که قصد طراحی آن را دارید چیست؟",
          "en": "What type of property are you planning to design?"
        },
        "required": true,
        "max_choices": 1,
        "options": [
          {
            "value": "apartment",
            "label": {
              "fa": "آپارتمان مسکونی",
              "en": "Residential apartment"
            }
          },
          {
            "value": "villa",
            "label": {
              "fa": "خانه مستقل یا ویلایی",
              "en": "Detached house or villa"
            }
          },
          {
            "value": "penthouse",
            "label": {
              "fa": "پنت‌هاوس",
              "en": "Penthouse"
            }
          },
          {
            "value": "studio",
            "label": {
              "fa": "سوئیت یا واحد کوچک",
              "en": "Studio or small unit"
            }
          },
          {
            "value": "duplex",
            "label": {
              "fa": "خانه دوبلکس یا تریپلکس",
              "en": "Duplex or triplex home"
            }
          },
          {
            "value": "other",
            "label": {
              "fa": "سایر موارد",
              "en": "Other"
            }
          }
        ]
      },
      {
        "key": "floor_area",
        "type": "single",
        "label": {
          "fa": "متراژ تقریبی فضای داخلی خانه چقدر است؟",
          "en": "What is the approximate interior floor area of your home?"
        },
        "required": true,
        "max_choices": 1,
        "options": [
          {
            "value": "under_40",
            "label": {
              "fa": "کمتر از ۴۰ مترمربع",
              "en": "Less than 40 m²"
            }
          },
          {
            "value": "40_60",
            "label": {
              "fa": "۴۰ تا ۶۰ مترمربع",
              "en": "40–60 m²"
            }
          },
          {
            "value": "60_80",
            "label": {
              "fa": "۶۰ تا ۸۰ مترمربع",
              "en": "60–80 m²"
            }
          },
          {
            "value": "80_100",
            "label": {
              "fa": "۸۰ تا ۱۰۰ مترمربع",
              "en": "80–100 m²"
            }
          },
          {
            "value": "100_130",
            "label": {
              "fa": "۱۰۰ تا ۱۳۰ مترمربع",
              "en": "100–130 m²"
            }
          },
          {
            "value": "130_160",
            "label": {
              "fa": "۱۳۰ تا ۱۶۰ مترمربع",
              "en": "130–160 m²"
            }
          },
          {
            "value": "160_200",
            "label": {
              "fa": "۱۶۰ تا ۲۰۰ مترمربع",
              "en": "160–200 m²"
            }
          },
          {
            "value": "over_200",
            "label": {
              "fa": "بیشتر از ۲۰۰ مترمربع",
              "en": "More than 200 m²"
            }
          },
          {
            "value": "unknown",
            "label": {
              "fa": "نمی‌دانم",
              "en": "I do not know"
            }
          }
        ]
      },
      {
        "key": "bedroom_count",
        "type": "single",
        "label": {
          "fa": "خانه شما چند اتاق خواب دارد؟",
          "en": "How many bedrooms does your home have?"
        },
        "required": true,
        "max_choices": 1,
        "options": [
          {
            "value": "bedrooms_0",
            "label": {
              "fa": "بدون اتاق خواب",
              "en": "No bedrooms"
            }
          },
          {
            "value": "bedrooms_1",
            "label": {
              "fa": "یک اتاق خواب",
              "en": "One bedroom"
            }
          },
          {
            "value": "bedrooms_2",
            "label": {
              "fa": "دو اتاق خواب",
              "en": "Two bedrooms"
            }
          },
          {
            "value": "bedrooms_3",
            "label": {
              "fa": "سه اتاق خواب",
              "en": "Three bedrooms"
            }
          },
          {
            "value": "bedrooms_4",
            "label": {
              "fa": "چهار اتاق خواب",
              "en": "Four bedrooms"
            }
          },
          {
            "value": "bedrooms_5_plus",
            "label": {
              "fa": "پنج اتاق خواب یا بیشتر",
              "en": "Five or more bedrooms"
            }
          }
        ]
      },
      {
        "key": "property_condition",
        "type": "single",
        "label": {
          "fa": "وضعیت فعلی خانه چگونه است؟",
          "en": "What is the current condition of your home?"
        },
        "required": true,
        "max_choices": 1,
        "options": [
          {
            "value": "new",
            "label": {
              "fa": "خانه نوساز و بدون سکونت است.",
              "en": "It is newly built and unoccupied."
            }
          },
          {
            "value": "old",
            "label": {
              "fa": "خانه قدیمی است و نیاز به بازسازی دارد.",
              "en": "It is old and needs renovation."
            }
          },
          {
            "value": "habitable",
            "label": {
              "fa": "خانه قابل سکونت است اما به تغییرات نیاز دارد.",
              "en": "It is habitable but needs changes."
            }
          },
          {
            "value": "furnished",
            "label": {
              "fa": "خانه مبله و آماده استفاده است.",
              "en": "It is furnished and ready to use."
            }
          },
          {
            "value": "construction",
            "label": {
              "fa": "در حال ساخت یا تکمیل است.",
              "en": "It is under construction or being finished."
            }
          }
        ]
      },
      {
        "key": "ownership",
        "type": "single",
        "label": {
          "fa": "در حال حاضر مالک خانه هستید یا مستأجر؟",
          "en": "Do you currently own or rent your home?"
        },
        "required": true,
        "max_choices": 1,
        "options": [
          {
            "value": "owner",
            "label": {
              "fa": "مالک هستم.",
              "en": "I own it."
            }
          },
          {
            "value": "tenant",
            "label": {
              "fa": "مستأجر هستم.",
              "en": "I rent it."
            }
          },
          {
            "value": "planning",
            "label": {
              "fa": "قصد خرید یا اجاره خانه دارم.",
              "en": "I plan to buy or rent a home."
            }
          },
          {
            "value": "family",
            "label": {
              "fa": "خانه متعلق به خانواده است.",
              "en": "The home belongs to my family."
            }
          }
        ]
      },
      {
        "key": "structural_changes",
        "type": "single",
        "label": {
          "fa": "چه میزان تغییر در ساختار و معماری خانه امکان‌پذیر است؟",
          "en": "How much change to the home's structure and architecture is possible?"
        },
        "required": true,
        "max_choices": 1,
        "options": [
          {
            "value": "major",
            "label": {
              "fa": "امکان تغییرات اساسی مانند جابه‌جایی دیوارها و تأسیسات وجود دارد.",
              "en": "Major changes such as moving walls and building services are possible."
            }
          },
          {
            "value": "limited",
            "label": {
              "fa": "تغییرات محدود معماری امکان‌پذیر است.",
              "en": "Limited architectural changes are possible."
            }
          },
          {
            "value": "decor_only",
            "label": {
              "fa": "فقط تغییرات دکوراسیون و چیدمان امکان‌پذیر است.",
              "en": "Only decor and layout changes are possible."
            }
          },
          {
            "value": "restricted",
            "label": {
              "fa": "به دلیل محدودیت‌های مالکیت یا ساختمان، امکان تغییرات ندارم.",
              "en": "Changes are not possible due to ownership or building restrictions."
            }
          },
          {
            "value": "undecided",
            "label": {
              "fa": "هنوز تصمیم نگرفته‌ام.",
              "en": "I have not decided yet."
            }
          }
        ]
      },
      {
        "key": "natural_light",
        "type": "single",
        "label": {
          "fa": "وضعیت نور طبیعی خانه چگونه است؟",
          "en": "How would you describe the natural light in your home?"
        },
        "required": true,
        "max_choices": 1,
        "options": [
          {
            "value": "very_high",
            "label": {
              "fa": "نور طبیعی بسیار زیاد در بیشتر فضاها",
              "en": "Very abundant natural light in most spaces"
            }
          },
          {
            "value": "good",
            "label": {
              "fa": "نور طبیعی مناسب در بیشتر فضاها",
              "en": "Good natural light in most spaces"
            }
          },
          {
            "value": "limited",
            "label": {
              "fa": "نور طبیعی محدود در بعضی فضاها",
              "en": "Limited natural light in some spaces"
            }
          },
          {
            "value": "dim",
            "label": {
              "fa": "خانه نسبتاً کم‌نور است.",
              "en": "The home is relatively dim."
            }
          },
          {
            "value": "very_low",
            "label": {
              "fa": "نور طبیعی بسیار کمی دارد.",
              "en": "There is very little natural light."
            }
          },
          {
            "value": "unknown",
            "label": {
              "fa": "نمی‌دانم.",
              "en": "I do not know."
            }
          }
        ]
      },
      {
        "key": "daylight_aspects",
        "type": "single",
        "label": {
          "fa": "خانه شما چند جبهه نورگیر دارد؟",
          "en": "From how many sides does your home receive natural light?"
        },
        "required": true,
        "max_choices": 1,
        "options": [
          {
            "value": "side_1",
            "label": {
              "fa": "یک جهت",
              "en": "One side"
            }
          },
          {
            "value": "side_2",
            "label": {
              "fa": "دو جهت",
              "en": "Two sides"
            }
          },
          {
            "value": "side_3",
            "label": {
              "fa": "سه جهت",
              "en": "Three sides"
            }
          },
          {
            "value": "side_4",
            "label": {
              "fa": "چهار جهت",
              "en": "Four sides"
            }
          },
          {
            "value": "unknown",
            "label": {
              "fa": "نمی‌دانم",
              "en": "I do not know"
            }
          }
        ]
      },
      {
        "key": "private_outdoor",
        "type": "single",
        "label": {
          "fa": "آیا فضای باز اختصاصی دارید؟",
          "en": "Do you have a private outdoor space?"
        },
        "required": true,
        "max_choices": 1,
        "options": [
          {
            "value": "balcony",
            "label": {
              "fa": "بالکن",
              "en": "Balcony"
            }
          },
          {
            "value": "terrace",
            "label": {
              "fa": "تراس",
              "en": "Terrace"
            }
          },
          {
            "value": "yard",
            "label": {
              "fa": "حیاط",
              "en": "Courtyard or yard"
            }
          },
          {
            "value": "roof_garden",
            "label": {
              "fa": "روف‌گاردن",
              "en": "Roof garden"
            }
          },
          {
            "value": "garden",
            "label": {
              "fa": "باغ یا محوطه اختصاصی",
              "en": "Garden or private grounds"
            }
          },
          {
            "value": "none",
            "label": {
              "fa": "هیچ‌کدام",
              "en": "None"
            }
          }
        ]
      },
      {
        "key": "building_services",
        "type": "single",
        "label": {
          "fa": "وضعیت فعلی تأسیسات و امکانات خانه چگونه است؟",
          "en": "What is the current condition of the home's services and facilities?"
        },
        "required": true,
        "max_choices": 1,
        "options": [
          {
            "value": "good",
            "label": {
              "fa": "همه تأسیسات سالم و قابل استفاده هستند.",
              "en": "All building services are in working order."
            }
          },
          {
            "value": "partial_repair",
            "label": {
              "fa": "بخشی از تأسیسات نیاز به تعمیر یا تعویض دارند.",
              "en": "Some services need repair or replacement."
            }
          },
          {
            "value": "electrical",
            "label": {
              "fa": "قصد تغییر سیستم روشنایی و برق را دارم.",
              "en": "I plan to change the lighting and electrical systems."
            }
          },
          {
            "value": "hvac",
            "label": {
              "fa": "قصد تغییر سیستم گرمایش و سرمایش را دارم.",
              "en": "I plan to change the heating and cooling systems."
            }
          },
          {
            "value": "full_renovation",
            "label": {
              "fa": "قصد بازسازی کامل تأسیسات را دارم.",
              "en": "I plan to renovate all building services."
            }
          },
          {
            "value": "unknown",
            "label": {
              "fa": "اطلاعی ندارم.",
              "en": "I do not know."
            }
          }
        ]
      },
      {
        "key": "ceiling_height",
        "type": "single",
        "label": {
          "fa": "ارتفاع سقف خانه چقدر است؟",
          "en": "What is the ceiling height of your home?"
        },
        "required": true,
        "max_choices": 1,
        "options": [
          {
            "value": "under_2_6",
            "label": {
              "fa": "کمتر از ۲٫۶ متر",
              "en": "Less than 2.6 m"
            }
          },
          {
            "value": "2_6_2_8",
            "label": {
              "fa": "۲٫۶ تا ۲٫۸ متر",
              "en": "2.6–2.8 m"
            }
          },
          {
            "value": "2_8_3",
            "label": {
              "fa": "۲٫۸ تا ۳ متر",
              "en": "2.8–3 m"
            }
          },
          {
            "value": "over_3",
            "label": {
              "fa": "بیشتر از ۳ متر",
              "en": "More than 3 m"
            }
          },
          {
            "value": "unknown",
            "label": {
              "fa": "نمی‌دانم",
              "en": "I do not know"
            }
          }
        ]
      },
      {
        "key": "floor_level",
        "type": "single",
        "label": {
          "fa": "خانه در چه طبقه‌ای قرار دارد؟",
          "en": "On which floor is your home located?"
        },
        "required": true,
        "max_choices": 1,
        "options": [
          {
            "value": "ground_basement",
            "label": {
              "fa": "زیرزمین یا همکف",
              "en": "Basement or ground floor"
            }
          },
          {
            "value": "middle",
            "label": {
              "fa": "طبقات میانی",
              "en": "Middle floors"
            }
          },
          {
            "value": "top",
            "label": {
              "fa": "طبقه آخر",
              "en": "Top floor"
            }
          },
          {
            "value": "multi",
            "label": {
              "fa": "چندطبقه یا دوبلکس",
              "en": "Multiple floors or duplex"
            }
          },
          {
            "value": "villa",
            "label": {
              "fa": "خانه مستقل یا ویلایی",
              "en": "Detached house or villa"
            }
          }
        ]
      },
      {
        "key": "floor_plan",
        "type": "single",
        "label": {
          "fa": "آیا نقشه معماری خانه را در اختیار دارید؟",
          "en": "Do you have an architectural floor plan of your home?"
        },
        "required": true,
        "max_choices": 1,
        "options": [
          {
            "value": "measured",
            "label": {
              "fa": "بله، نقشه دقیق با اندازه‌گذاری دارم.",
              "en": "Yes, I have an accurate dimensioned plan."
            }
          },
          {
            "value": "unmeasured",
            "label": {
              "fa": "بله، نقشه دارم اما اندازه‌گذاری نشده است.",
              "en": "Yes, I have a plan without dimensions."
            }
          },
          {
            "value": "sketch",
            "label": {
              "fa": "فقط یک پلان ساده یا دستی دارم.",
              "en": "I only have a simple or hand-drawn plan."
            }
          },
          {
            "value": "none",
            "label": {
              "fa": "خیر، نقشه‌ای ندارم.",
              "en": "No, I do not have a plan."
            }
          }
        ]
      },
      {
        "key": "current_photos",
        "type": "single",
        "label": {
          "fa": "آیا امکان ارسال عکس از وضعیت فعلی خانه را دارید؟",
          "en": "Can you provide photographs of the home's current condition?"
        },
        "required": true,
        "max_choices": 1,
        "options": [
          {
            "value": "all",
            "label": {
              "fa": "بله، از تمام فضاها عکس دارم.",
              "en": "Yes, I have photos of all spaces."
            }
          },
          {
            "value": "some",
            "label": {
              "fa": "فقط از بعضی فضاها عکس دارم.",
              "en": "I only have photos of some spaces."
            }
          },
          {
            "value": "unavailable",
            "label": {
              "fa": "خیر، فعلاً امکان عکاسی ندارم.",
              "en": "No, I cannot take photos at the moment."
            }
          },
          {
            "value": "not_built",
            "label": {
              "fa": "خانه هنوز ساخته نشده است.",
              "en": "The home has not been built yet."
            }
          }
        ]
      },
      {
        "key": "design_constraints",
        "type": "multiple",
        "label": {
          "fa": "آیا محدودیت خاصی در طراحی خانه وجود دارد؟",
          "en": "Are there any particular constraints on the design of your home?"
        },
        "required": true,
        "max_choices": null,
        "options": [
          {
            "value": "walls_columns",
            "label": {
              "fa": "دیوارها و ستون‌های غیرقابل‌تغییر",
              "en": "Walls and columns that cannot be changed"
            }
          },
          {
            "value": "windows",
            "label": {
              "fa": "پنجره‌ها و بازشوهای ثابت",
              "en": "Fixed windows and openings"
            }
          },
          {
            "value": "services",
            "label": {
              "fa": "محدودیت در تغییر تأسیسات",
              "en": "Restrictions on changing building services"
            }
          },
          {
            "value": "building",
            "label": {
              "fa": "محدودیت‌های ساختمان یا مدیریت مجتمع",
              "en": "Building or property management restrictions"
            }
          },
          {
            "value": "budget",
            "label": {
              "fa": "محدودیت بودجه برای بازسازی",
              "en": "Renovation budget constraints"
            }
          },
          {
            "value": "keep_furniture",
            "label": {
              "fa": "حفظ بعضی از مبلمان و وسایل موجود",
              "en": "Keeping some existing furniture and belongings"
            }
          },
          {
            "value": "tenure",
            "label": {
              "fa": "محدودیت‌های مربوط به مالک یا مستأجر بودن",
              "en": "Ownership or tenancy restrictions"
            }
          },
          {
            "value": "none",
            "label": {
              "fa": "محدودیت خاصی ندارم.",
              "en": "I have no particular constraints."
            }
          },
          {
            "value": "other",
            "label": {
              "fa": "سایر موارد",
              "en": "Other"
            }
          }
        ]
      }
    ]
  },
  {
    "key": "project_scope",
    "title": {
      "fa": "بودجه، اولویت‌ها و انتظارات پروژه",
      "en": "Project Scope & Expectations"
    },
    "questions": [
      {
        "key": "main_goal",
        "type": "single",
        "label": {
          "fa": "هدف اصلی شما از طراحی یا تغییر خانه چیست؟",
          "en": "What is your main goal in designing or changing your home?"
        },
        "required": true,
        "max_choices": 1,
        "options": [
          {
            "value": "complete_design",
            "label": {
              "fa": "طراحی کامل خانه از ابتدا",
              "en": "Complete home design from scratch"
            }
          },
          {
            "value": "renovation",
            "label": {
              "fa": "بازسازی و نوسازی خانه",
              "en": "Home renovation and refurbishment"
            }
          },
          {
            "value": "decor_layout",
            "label": {
              "fa": "تغییر دکوراسیون و چیدمان",
              "en": "Redecoration and layout changes"
            }
          },
          {
            "value": "functional",
            "label": {
              "fa": "بهبود عملکرد و کاربردی‌تر شدن فضا",
              "en": "Improve functionality and make the space more practical"
            }
          },
          {
            "value": "visual",
            "label": {
              "fa": "ایجاد تغییرات ظاهری بدون بازسازی",
              "en": "Visual changes without renovation"
            }
          },
          {
            "value": "selected_spaces",
            "label": {
              "fa": "طراحی یا تغییر فقط یک یا چند فضای مشخص",
              "en": "Design or change only one or several specific spaces"
            }
          }
        ]
      },
      {
        "key": "change_extent",
        "type": "single",
        "label": {
          "fa": "چه میزان تغییر در خانه مدنظر دارید؟",
          "en": "How extensive are the changes you have in mind?"
        },
        "required": true,
        "max_choices": 1,
        "options": [
          {
            "value": "minor",
            "label": {
              "fa": "تغییرات جزئی؛ با حفظ بیشتر وسایل موجود",
              "en": "Minor changes, retaining most existing items"
            }
          },
          {
            "value": "layout",
            "label": {
              "fa": "تغییر چیدمان و تعویض بخشی از مبلمان",
              "en": "Change the layout and replace some furniture"
            }
          },
          {
            "value": "redecorating",
            "label": {
              "fa": "تغییر دکوراسیون و خرید وسایل جدید",
              "en": "Redecorate and purchase new items"
            }
          },
          {
            "value": "partial",
            "label": {
              "fa": "بازسازی بخشی از خانه",
              "en": "Partial home renovation"
            }
          },
          {
            "value": "complete",
            "label": {
              "fa": "بازسازی کامل و تغییرات اساسی",
              "en": "Complete renovation and major changes"
            }
          }
        ]
      },
      {
        "key": "priority_spaces",
        "type": "multiple",
        "label": {
          "fa": "کدام فضاها در اولویت طراحی یا بازسازی هستند؟",
          "en": "Which spaces are priorities for design or renovation?"
        },
        "required": true,
        "max_choices": null,
        "options": [
          {
            "value": "whole_home",
            "label": {
              "fa": "کل خانه",
              "en": "The whole home"
            }
          },
          {
            "value": "living",
            "label": {
              "fa": "نشیمن و پذیرایی",
              "en": "Living and reception areas"
            }
          },
          {
            "value": "kitchen",
            "label": {
              "fa": "آشپزخانه",
              "en": "Kitchen"
            }
          },
          {
            "value": "primary_bedroom",
            "label": {
              "fa": "اتاق خواب اصلی",
              "en": "Primary bedroom"
            }
          },
          {
            "value": "child_bedroom",
            "label": {
              "fa": "اتاق خواب فرزند",
              "en": "Child's bedroom"
            }
          },
          {
            "value": "office",
            "label": {
              "fa": "اتاق کار",
              "en": "Home office"
            }
          },
          {
            "value": "bathroom",
            "label": {
              "fa": "سرویس بهداشتی و حمام",
              "en": "Toilet and bathroom"
            }
          },
          {
            "value": "entrance",
            "label": {
              "fa": "ورودی و راهرو",
              "en": "Entrance and corridor"
            }
          },
          {
            "value": "outdoor",
            "label": {
              "fa": "تراس یا بالکن",
              "en": "Terrace or balcony"
            }
          },
          {
            "value": "other",
            "label": {
              "fa": "سایر فضاها",
              "en": "Other spaces"
            }
          }
        ]
      },
      {
        "key": "budget_level",
        "type": "single",
        "label": {
          "fa": "برای اجرای پروژه چه بودجه‌ای در نظر گرفته‌اید؟",
          "en": "What budget do you have in mind for implementing the project?"
        },
        "required": true,
        "max_choices": 1,
        "options": [
          {
            "value": "undecided",
            "label": {
              "fa": "هنوز بودجه مشخصی تعیین نکرده‌ام.",
              "en": "I have not set a specific budget yet."
            }
          },
          {
            "value": "limited",
            "label": {
              "fa": "بودجه محدود دارم و به دنبال راهکارهای اقتصادی هستم.",
              "en": "I have a limited budget and am looking for economical solutions."
            }
          },
          {
            "value": "medium",
            "label": {
              "fa": "بودجه متوسط دارم و کیفیت و هزینه برایم به یک اندازه اهمیت دارند.",
              "en": "I have a moderate budget; quality and cost are equally important."
            }
          },
          {
            "value": "quality",
            "label": {
              "fa": "بودجه مناسبی دارم و کیفیت اولویت بیشتری دارد.",
              "en": "I have a reasonable budget and prioritize quality."
            }
          },
          {
            "value": "unlimited",
            "label": {
              "fa": "محدودیت بودجه ندارم و به دنبال بهترین نتیجه هستم.",
              "en": "I have no budget limit and want the best result."
            }
          }
        ]
      },
      {
        "key": "purchasing_approach",
        "type": "single",
        "label": {
          "fa": "در انتخاب مبلمان و متریال، کدام رویکرد را ترجیح می‌دهید؟",
          "en": "Which approach do you prefer when selecting furniture and materials?"
        },
        "required": true,
        "max_choices": 1,
        "options": [
          {
            "value": "economic",
            "label": {
              "fa": "اقتصادی و مقرون‌به‌صرفه",
              "en": "Economical and cost-effective"
            }
          },
          {
            "value": "balanced",
            "label": {
              "fa": "کیفیت مناسب با قیمت منطقی",
              "en": "Good quality at a reasonable price"
            }
          },
          {
            "value": "durable",
            "label": {
              "fa": "کیفیت و دوام بالا",
              "en": "High quality and durability"
            }
          },
          {
            "value": "designer",
            "label": {
              "fa": "محصولات خاص و طراحی‌شده",
              "en": "Distinctive, designer products"
            }
          },
          {
            "value": "mixed",
            "label": {
              "fa": "ترکیبی از گزینه‌های اقتصادی و لوکس",
              "en": "A combination of economical and luxury options"
            }
          }
        ]
      },
      {
        "key": "existing_furniture",
        "type": "single",
        "label": {
          "fa": "چه میزان از وسایل و مبلمان فعلی را می‌خواهید حفظ کنید؟",
          "en": "How much of your current furniture and belongings do you want to keep?"
        },
        "required": true,
        "max_choices": 1,
        "options": [
          {
            "value": "almost_all",
            "label": {
              "fa": "تقریباً همه وسایل را حفظ می‌کنم.",
              "en": "I will keep almost everything."
            }
          },
          {
            "value": "main_items",
            "label": {
              "fa": "فقط وسایل اصلی را نگه می‌دارم.",
              "en": "I will keep only the main items."
            }
          },
          {
            "value": "some",
            "label": {
              "fa": "بعضی وسایل را نگه می‌دارم و بقیه را جایگزین می‌کنم.",
              "en": "I will keep some items and replace the rest."
            }
          },
          {
            "value": "mostly_new",
            "label": {
              "fa": "ترجیح می‌دهم بیشتر وسایل جدید باشند.",
              "en": "I prefer most items to be new."
            }
          },
          {
            "value": "empty",
            "label": {
              "fa": "خانه کاملاً خالی است.",
              "en": "The home is completely empty."
            }
          }
        ]
      },
      {
        "key": "timeline",
        "type": "single",
        "label": {
          "fa": "چه زمانی قصد دارید پروژه را اجرا کنید؟",
          "en": "When do you intend to implement the project?"
        },
        "required": true,
        "max_choices": 1,
        "options": [
          {
            "value": "now",
            "label": {
              "fa": "در حال حاضر",
              "en": "Now"
            }
          },
          {
            "value": "1_3_months",
            "label": {
              "fa": "طی یک تا سه ماه آینده",
              "en": "Within the next 1–3 months"
            }
          },
          {
            "value": "3_6_months",
            "label": {
              "fa": "طی سه تا شش ماه آینده",
              "en": "Within the next 3–6 months"
            }
          },
          {
            "value": "6_12_months",
            "label": {
              "fa": "طی شش تا دوازده ماه آینده",
              "en": "Within the next 6–12 months"
            }
          },
          {
            "value": "planning",
            "label": {
              "fa": "فعلاً در مرحله برنامه‌ریزی و ایده‌پردازی هستم.",
              "en": "I am currently in the planning and ideation stage."
            }
          }
        ]
      },
      {
        "key": "participation",
        "type": "single",
        "label": {
          "fa": "چقدر در فرایند طراحی و انتخاب جزئیات مشارکت می‌کنید؟",
          "en": "How involved would you like to be in the design process and selection of details?"
        },
        "required": true,
        "max_choices": 1,
        "options": [
          {
            "value": "all_details",
            "label": {
              "fa": "دوست دارم تمام جزئیات با نظر خودم انتخاب شوند.",
              "en": "I want all details to be selected with my input."
            }
          },
          {
            "value": "approve",
            "label": {
              "fa": "ترجیح می‌دهم طراح پیشنهاد بدهد و من تأیید کنم.",
              "en": "I prefer the designer to make suggestions for my approval."
            }
          },
          {
            "value": "delegate",
            "label": {
              "fa": "دوست دارم بیشتر تصمیم‌ها را به متخصص بسپارم.",
              "en": "I would like to delegate most decisions to the professional."
            }
          },
          {
            "value": "mixed",
            "label": {
              "fa": "ترکیبی از این موارد، بسته به نوع تصمیم.",
              "en": "A combination of these, depending on the decision."
            }
          }
        ]
      },
      {
        "key": "success_criteria",
        "type": "multiple",
        "label": {
          "fa": "مهم‌ترین معیار شما برای موفقیت طراحی چیست؟",
          "en": "What are your most important criteria for a successful design?"
        },
        "required": true,
        "max_choices": 3,
        "options": [
          {
            "value": "beauty",
            "label": {
              "fa": "زیبایی و جذابیت بصری",
              "en": "Beauty and visual appeal"
            }
          },
          {
            "value": "comfort",
            "label": {
              "fa": "راحتی و آسایش",
              "en": "Comfort and ease"
            }
          },
          {
            "value": "space",
            "label": {
              "fa": "استفاده بهینه از فضا",
              "en": "Efficient use of space"
            }
          },
          {
            "value": "lifestyle",
            "label": {
              "fa": "هماهنگی با سبک زندگی",
              "en": "Alignment with my lifestyle"
            }
          },
          {
            "value": "unique",
            "label": {
              "fa": "خاص و منحصربه‌فرد بودن",
              "en": "Distinctiveness and uniqueness"
            }
          },
          {
            "value": "quality",
            "label": {
              "fa": "کیفیت و دوام",
              "en": "Quality and durability"
            }
          },
          {
            "value": "cost",
            "label": {
              "fa": "کنترل هزینه‌ها",
              "en": "Cost control"
            }
          },
          {
            "value": "property_value",
            "label": {
              "fa": "افزایش ارزش ملک",
              "en": "Increased property value"
            }
          },
          {
            "value": "maintenance",
            "label": {
              "fa": "سهولت نظافت و نگهداری",
              "en": "Ease of cleaning and maintenance"
            }
          }
        ]
      },
      {
        "key": "deliverables",
        "type": "multiple",
        "label": {
          "fa": "در پایان این فرایند، دوست دارید چه چیزی دریافت کنید؟",
          "en": "What would you like to receive at the end of this process?"
        },
        "required": true,
        "max_choices": null,
        "options": [
          {
            "value": "concept",
            "label": {
              "fa": "ایده و کانسپت طراحی",
              "en": "Design ideas and concept"
            }
          },
          {
            "value": "layout",
            "label": {
              "fa": "پیشنهاد چیدمان و جانمایی مبلمان",
              "en": "Furniture layout and placement suggestions"
            }
          },
          {
            "value": "palette",
            "label": {
              "fa": "پالت رنگ و متریال",
              "en": "Color and material palette"
            }
          },
          {
            "value": "visuals_3d",
            "label": {
              "fa": "تصاویر سه‌بعدی از فضای پیشنهادی",
              "en": "3D images of the proposed space"
            }
          },
          {
            "value": "execution_plans",
            "label": {
              "fa": "نقشه‌ها و اندازه‌گذاری‌های اجرایی",
              "en": "Technical plans and execution dimensions"
            }
          },
          {
            "value": "product_list",
            "label": {
              "fa": "لیست مبلمان، تجهیزات و محصولات پیشنهادی",
              "en": "A list of suggested furniture, equipment and products"
            }
          },
          {
            "value": "cost_estimate",
            "label": {
              "fa": "برآورد هزینه اجرا و خرید",
              "en": "Estimated implementation and purchasing costs"
            }
          },
          {
            "value": "diy_guide",
            "label": {
              "fa": "راهنمای مرحله‌به‌مرحله برای اجرای شخصی",
              "en": "A step-by-step guide for self-implementation"
            }
          }
        ]
      }
    ]
  }
]
JSON, true, 512, JSON_THROW_ON_ERROR);
    }
}
