# دليل تشغيل النماذج الموزعة باستخدام FastAPI و ngrok والاتصال من Laravel

لقد قمت بتحديث هيكل المشروع ليتناسب مع استراتيجيتك الجديدة لتوزيع النماذج على أجهزة كمبيوتر منفصلة واستخدام **ngrok** لإنشاء نقاط نهاية عامة يمكن لمشروع Laravel الوصول إليها.

هذا الدليل يقدم لك الهيكل الموحد لكل جهاز، وخطوات الإعداد، ومنطق الاتصال من Laravel.

---

## 1. هيكل المشروع الموحد لكل جهاز (Single-Model Project Structure)

سيتم استخدام هذا الهيكل على كل جهاز من الأجهزة الثلاثة. كل جهاز سيستضيف نموذجًا واحدًا فقط.

```
model_api_single/
├── app/
│   ├── __init__.py
│   └── main.py         # تطبيق FastAPI ونقطة نهاية واحدة
├── model_files/
│   ├── model/          # ملفات النموذج (مثل model.safetensors)
│   └── tokenizer/      # ملفات الـ Tokenizer
├── requirements.txt    # قائمة بالمكتبات المطلوبة
└── run.sh              # سكريبت لتشغيل الخادم
```

### الكود الرئيسي (`app/main.py`)

تم تبسيط الكود ليقوم بتحميل نموذج واحد فقط وتقديمه عبر نقطة نهاية واحدة: `/generate_qa`.

### نقطة النهاية (Endpoint)

نقطة النهاية التي ستستخدمها هي: `POST /generate_qa`

---

## 2. دليل التنفيذ خطوة بخطوة لكل جهاز

يجب تكرار هذه الخطوات على كل جهاز من الأجهزة الثلاثة (PC 1, PC 2, PC 3).

### الخطوة 1: إعداد المشروع على كل جهاز

1.  **فك ضغط المشروع:** قم بفك ضغط ملف `model_api_single.zip` على كل جهاز.
2.  **إضافة ملفات النموذج:**
    *   في الجهاز الأول، ضع ملفات النموذج الأول في مجلد `model_api_single/model_files/`.
    *   في الجهاز الثاني، ضع ملفات النموذج الثاني في مجلد `model_api_single/model_files/`.
    *   في الجهاز الثالث، ضع ملفات النموذج الثالث في مجلد `model_api_single/model_files/`.
3.  **تثبيت المكتبات:** في كل جهاز، قم بتثبيت المتطلبات:
    ```bash
    pip install -r requirements.txt
    ```

### الخطوة 2: تشغيل خادم FastAPI

في كل جهاز، انتقل إلى مجلد المشروع وقم بتشغيل الخادم باستخدام السكريبت:

```bash
./run.sh
# سيتم تشغيل الخادم على http://0.0.0.0:8000
```

### الخطوة 3: إعداد ngrok على كل جهاز

**ngrok** هو الأداة التي ستجعل خادمك المحلي متاحًا عبر الإنترنت.

1.  **تثبيت ngrok:** قم بتثبيت ngrok على كل جهاز.
2.  **تسجيل الدخول:** قم بتسجيل الدخول إلى حسابك في ngrok للحصول على رمز المصادقة (Auth Token) وتفعيله:
    ```bash
    ngrok config add-authtoken <YOUR_AUTH_TOKEN>
    ```
3.  **تشغيل ngrok:** في نافذة طرفية جديدة على كل جهاز، قم بتشغيل ngrok لتوجيه المنفذ 8000:
    ```bash
    ngrok http 8000
    ```

**النتيجة:** سيعرض ngrok عنوان URL عامًا (مثل `https://xxxx-xxxx-xxxx-xxxx.ngrok-free.app`).

| الجهاز | النموذج | عنوان ngrok (مثال) |
| :--- | :--- | :--- |
| **PC 1** | Model 1 | `https://model1-fastapi.ngrok.io` |
| **PC 2** | Model 2 | `https://model2-fastapi.ngrok.io` |
| **PC 3** | Model 3 | `https://model3-fastapi.ngrok.io` |

**ملاحظة هامة:** يجب عليك حفظ عناوين ngrok الثلاثة هذه، حيث ستتغير في كل مرة تقوم فيها بإعادة تشغيل ngrok (ما لم تستخدم اشتراكًا مدفوعًا).

---

## 3. الاتصال من مشروع Laravel (Laravel Integration)

الآن، سيقوم مشروع Laravel الخاص بك بالاتصال بهذه العناوين العامة. أفضل طريقة لإدارة هذه العناوين هي عبر ملف البيئة (`.env`).

### الخطوة 1: تحديث ملف `.env` في Laravel

أضف عناوين ngrok الثلاثة إلى ملف `.env` في مشروع Laravel:

```env
# ملف .env في مشروع Laravel
MODEL_API_URL_1="https://model1-fastapi.ngrok.io"
MODEL_API_URL_2="https://model2-fastapi.ngrok.io"
MODEL_API_URL_3="https://model3-fastapi.ngrok.io"
```

### الخطوة 2: منطق Laravel للاتصال بالنماذج

يمكنك إنشاء خدمة (Service) أو استخدام وحدة تحكم (Controller) لتوجيه الطلب إلى النموذج الصحيح بناءً على منطق عملك (مثل نوع المهمة، أو النموذج الذي يختاره المستخدم).

**مثال على كود PHP في Laravel (باستخدام HTTP Client):**

```php
use Illuminate\Support\Facades\Http;

class ModelService
{
    /**
     * يرسل النص إلى النموذج المحدد ويعيد النتيجة.
     *
     * @param string $model_id (مثال: 'model_1', 'model_2', 'model_3')
     * @param string $context النص المراد معالجته
     * @return array
     */
    public function processTextWithModel(string $model_id, string $context): array
    {
        // 1. تحديد عنوان URL للنموذج المطلوب
        $url_key = "MODEL_API_URL_" . substr($model_id, -1);
        $api_url = env($url_key);

        if (!$api_url) {
            throw new \Exception("API URL for model {$model_id} not configured.");
        }

        // 2. إعداد البيانات للطلب
        $data = ['context' => $context];

        try {
            // 3. إرسال طلب POST إلى نقطة النهاية الموحدة /generate_qa
            $response = Http::timeout(60)->post("{$api_url}/generate_qa", $data);

            // 4. التحقق من نجاح الطلب
            if ($response->successful()) {
                return $response->json();
            }

            // 5. التعامل مع أخطاء الواجهة البرمجية
            return [
                'status' => 'error',
                'message' => "Model {$model_id} failed to process request.",
                'details' => $response->body(),
            ];

        } catch (\Exception $e) {
            // 6. التعامل مع أخطاء الاتصال (مثل ngrok غير شغال)
            return [
                'status' => 'error',
                'message' => "Could not connect to {$model_id} API via ngrok.",
                'exception' => $e->getMessage(),
            ];
        }
    }
}

// مثال للاستخدام في Controller:
/*
$service = new ModelService();
$result = $service->processTextWithModel('model_2', 'النص الذي أرسله المستخدم.');
// يمكنك الآن استخدام $result لعرضه للمستخدم
*/
```

بهذا الهيكل، تكون قد حققت الفصل الكامل بين النماذج، مما يسمح لكل نموذج بالعمل على جهاز مخصص بموارده الخاصة، بينما يقوم Laravel بإدارة التوجيه والاتصال الخارجي عبر ngrok.
