import * as yup from "yup";
import i18next from "i18next";
import axios from "axios";
import initView from "./formController";
import { langDetect } from "../../helpers/helpers";
import dispatchTrigger from "../../helpers/triggers";

const sendForm = async (data) => {
  const response = await axios.post("/api/v1/send-lead", data);
  return response.data;
};

const lang = langDetect();
(async () => {
  await i18next.init({
    lng: lang,
    debug: window.status === "local",
    resources: {
      uk: {
        translation: {
          name: "Ім'я:*",
          phone: "Телефон:*",
          email: "Email:*",
          namePlaceholder: "Ім'я",
          emailPlaceholder: "Email",
          form_info: "Це не зобов'язує вас до покупки.",
          send: "Надіслати повідомлення",
          sending: "Надсилається",
          title: "Дізнатися більше",
          subtitle:
            "Зв'яжіться з нашою командою, щоб вивчити плани поверхів, оздоблення та персоналізовані варіанти відповідно до вашого бачення.",
          "Your name": "Ваше ім'я",
          "Your phone": "Ваш телефон",
          "Your email": "Ваш email",
          "Your comment": "Ваш коментар",
          "Type your name": "Введіть ваше ім'я",
          "Type your phone": "Введіть ваш телефон",
          "Type your email": "Введіть ваш email",
          "Type your comment": "Введіть ваш коментар",
          "Type your message": "Введіть ваше повідомлення",
          name_too_short: "Ім'я має містити принаймні {{cnt}} символів",
          field_too_short: "Телефон має містити принаймні {{cnt}} символів",
          field_too_long: "Телефон має містити не більше ніж {{cnt}} символів",
          field_only_letter: "Ім'я має містити лише літери",
          field_more_letter: "Ім'я має містити не більше 30 літер",
          invalid_email_format: "Невірний формат. Email має містити @",
          only_number: "Тут лише цифри",
          required: "Це поле обов'язкове",
          sendingSuccessTitle: "Дякуємо за ваш запит!",
          sendingSuccessText: "Очікуйте на відповідь нашого менеджера",
          sendingErrorText: "Очікуйте на відповідь нашого менеджера",
          sendingErrorTitle: "Сталася помилка",
          send_fail: "Повідомлення не надіслано через невідому помилку сервера. Код: [send_fail]",
          invalid_form:
            "Повідомлення не надіслано через невідому помилку сервера. Код: [invalid_form]",
          front_error:
            "Повідомлення не надіслано через невідому помилку сервера. Код: [front_error]",
          invalid_upload_file: "Помилка завантаження файлу. Код: [invalid_upload_file]",
          invalid_recaptcha:
            "Будь ласка, заповніть капчу і спробуйте ще раз. Код: [invalid_recaptcha]",
          connectionFailed: "Помилка з'єднання з сервером",
        },
      },
      en: {
        translation: {
          name: "Name:*",
          phone: "Phone:*",
          email: "Email:*",
          namePlaceholder: "Name",
          emailPlaceholder: "Email",
          form_info: "This does not obligate you to make a purchase.",
          send: "Send message",
          sending: "Sending",
          title: "Inquire Now",
          subtitle:
            "Connect with our team to explore floor plans, finishes, and personalized options tailored to your vision.",
          "Your name": "Your name",
          "Your phone": "Your phone",
          "Your email": "Your email",
          "Your comment": "Your comment",
          "Type your name": "Type your name",
          "Type your phone": "Type your phone",
          "Type your email": "Type your email",
          "Type your comment": "Type your comment",
          "Type your message": "Type your message",
          name_too_short: "Name must be at least {{cnt}} characters",
          field_too_short: "Phone must be at least {{cnt}} characters",
          field_too_long: "Phone must be at most {{cnt}} characters",
          field_only_letter: "Name must contain only letters",
          field_more_letter: "Name must be at most 30 letters",
          invalid_email_format: "Invalid format. Email must contain @",
          only_number: "Only digits here",
          required: "This field is required",
          sendingSuccessTitle: "Thank you for your request!",
          sendingSuccessText: "Wait for the answers of our managers",
          sendingErrorText: "Wait for the answers of our managers",
          sendingErrorTitle: "An error has occurred",
          send_fail: "The message was not sent due to an unknown server error. Code: [send_fail] ",
          invalid_form:
            "The message was not sent for an unknown server error. Code: [invalid_form] ",
          front_error: "The message was not sent for an unknown server error. Code: [front_error] ",
          invalid_upload_file: "Error uploading file. Code: [invalid_upload_file] ",
          invalid_recaptcha: "Please fill in the captcha and try again. Code: [invalid_recaptcha] ",
          connectionFailed: "Server connection error",
        },
      },
      he: {
        translation: {
          name: "שם:*",
          phone: "טלפון:*",
          email: "אימייל:*",
          namePlaceholder: "שם",
          emailPlaceholder: "אימייל",
          form_info: "זה אינו מחייב אותך לבצע רכישה.",
          send: "שלח הודעה",
          sending: "שולח",
          title: "בררו פרטים עכשיו",
          subtitle:
            "צרו קשר עם הצוות שלנו כדי לבחון תוכניות קומה, גימורים ואפשרויות מותאמות אישית לחזון שלכם.",
          "Your name": "השם שלך",
          "Your phone": "הטלפון שלך",
          "Your email": "האימייל שלך",
          "Your comment": "התגובה שלך",
          "Type your name": "הקלד את השם שלך",
          "Type your phone": "הקלד את מספר הטלפון שלך",
          "Type your email": "הקלד את האימייל שלך",
          "Type your comment": "הקלד את התגובה שלך",
          "Type your message": "הקלד את ההודעה שלך",
          name_too_short: "השם חייב להכיל לפחות {{cnt}} תווים",
          field_too_short: "הטלפון חייב להכיל לפחות {{cnt}} תווים",
          field_too_long: "הטלפון חייב להכיל לכל היותר {{cnt}} תווים",
          field_only_letter: "השם חייב להכיל אותיות בלבד",
          field_more_letter: "השם חייב להכיל לכל היותר 30 אותיות",
          invalid_email_format: 'פורמט לא חוקי. כתובת הדוא"ל חייבת להכיל @',
          only_number: "ספרות בלבד",
          required: "שדה זה הוא חובה",
          sendingSuccessTitle: "תודה על פנייתך!",
          sendingSuccessText: "אנא המתן למענה מהמנהלים שלנו",
          sendingErrorText: "אנא המתן למענה מהמנהלים שלנו",
          sendingErrorTitle: "אירעה שגיאה",
          send_fail: "ההודעה לא נשלחה עקב שגיאת שרת לא ידועה. קוד: [send_fail]",
          invalid_form: "ההודעה לא נשלחה עקב שגיאת שרת לא ידועה. קוד: [invalid_form]",
          front_error: "ההודעה לא נשלחה עקב שגיאת שרת לא ידועה. קוד: [front_error]",
          invalid_upload_file: "שגיאה בהעלאת הקובץ. קוד: [invalid_upload_file]",
          invalid_recaptcha: "אנא מלא את הקאפצ'ה ונסה שוב. קוד: [invalid_recaptcha]",
          connectionFailed: "שגיאת חיבור לשרת",
        },
      },
      zh: {
        translation: {
          name: "姓名:*",
          phone: "电话:*",
          email: "邮箱:*",
          namePlaceholder: "姓名",
          emailPlaceholder: "邮箱",
          form_info: "这不代表您有购买义务。",
          send: "发送消息",
          sending: "发送中",
          title: "立即咨询",
          subtitle: "联系我们的团队，了解楼层平面图、装修和专为您的愿景定制的个性化选项。",
          "Your name": "您的姓名",
          "Your phone": "您的电话",
          "Your email": "您的邮箱",
          "Your comment": "您的评论",
          "Type your name": "输入您的姓名",
          "Type your phone": "输入您的电话",
          "Type your email": "输入您的邮箱",
          "Type your comment": "输入您的评论",
          "Type your message": "输入您的消息",
          name_too_short: "姓名至少需要 {{cnt}} 个字符",
          field_too_short: "电话至少需要 {{cnt}} 个字符",
          field_too_long: "电话最多允许 {{cnt}} 个字符",
          field_only_letter: "姓名只能包含字母",
          field_more_letter: "姓名最多 30 个字母",
          invalid_email_format: "格式无效。电子邮件地址必须包含@符号。",
          only_number: "此处只能填写数字",
          required: "此项为必填项",
          sendingSuccessTitle: "感谢您的咨询！",
          sendingSuccessText: "请等待我们经理的回复",
          sendingErrorText: "请等待我们经理的回复",
          sendingErrorTitle: "发生错误",
          send_fail: "由于未知的服务器错误，邮件未发送。代码：[send_fail]",
          invalid_form: "由于未知的服务器错误，邮件未发送。代码：[invalid_form]",
          front_error: "由于未知的服务器错误，邮件未发送。代码：[front_error]",
          invalid_upload_file: "上传文件出错。代码：[invalid_upload_file]",
          invalid_recaptcha: "请填写验证码并重试。代码：[invalid_recaptcha]",
          connectionFailed: "服务器连接失败",
        },
      },
      uz: {
        translation: {
          name: "Ism:*",
          phone: "Telefon:*",
          email: "Email:*",
          namePlaceholder: "Ism",
          emailPlaceholder: "Email",
          form_info: "Bu sizni xarid qilishga majburlamaydi.",
          send: "Xabarni yuborish",
          sending: "Yuborilmoqda",
          title: "Hoziroq so'rang",
          subtitle:
            "Loyihalar, pardozlash ishlari va sizning xohishingizga moslashtirilgan variantlarni o'rganish uchun jamoamiz bilan bog'laning.",
          "Your name": "Sizning ismingiz",
          "Your phone": "Sizning telefoningiz",
          "Your email": "Sizning emailingiz",
          "Your comment": "Sizning fikringiz",
          "Type your name": "Ismingizni kiriting",
          "Type your phone": "Telefon raqamingizni kiriting",
          "Type your email": "Emailingizni kiriting",
          "Type your comment": "Fikringizni kiriting",
          "Type your message": "Xabaringizni yuboring",
          name_too_short: "Ism kamida {{cnt}} ta belgidan iborat bo'lishi kerak",
          field_too_short: "Telefon kamida {{cnt}} ta belgidan iborat bo'lishi kerak",
          field_too_long: "Telefon ko'pi bilan {{cnt}} ta belgidan iborat bo'lishi kerak",
          field_only_letter: "Ism faqat harflardan iborat bo'lishi kerak",
          field_more_letter: "Ism ko'pi bilan 30 ta harfdan iborat bo'lishi kerak",
          invalid_email_format: "Noto'g'ri format. Elektron pochtada @ bo'lishi kerak",
          only_number: "Faqat raqamlar kiriting",
          required: "Ushbu maydonni to'ldirish shart",
          sendingSuccessTitle: "So'rovingiz uchun rahmat!",
          sendingSuccessText: "Menejerlarimiz javobini kuting",
          sendingErrorText: "Menejerlarimiz javobini kuting",
          sendingErrorTitle: "Xatolik yuz berdi",
          send_fail: "Noma'lum server xatosi tufayli xabar yuborilmadi. Kod: [send_fail]",
          invalid_form: "Noma'lum server xatosi tufayli xabar yuborilmadi. Kod: [invalid_form]",
          front_error: "Noma'lum server xatosi tufayli xabar yuborilmadi. Kod: [front_error]",
          invalid_upload_file: "Faylni yuklashda xatolik. Kod: [invalid_upload_file]",
          invalid_recaptcha:
            "Iltimos, kaptchani to'ldiring va qaytadan urunib ko'ring. Kod: [invalid_recaptcha]",
          connectionFailed: "Server bilan aloqa xatosi",
        },
      },
    },
  });
})();

export default class FormMonster {
  constructor(setting) {
    this.elements = setting.elements;
    this.$body = document.querySelector("body");
    this.showSuccessMessage = setting.showSuccessMessage || true;

    this.state = {
      serverError: null,
      error: true,
      form: setting.elements.fields,
      status: "filling",
    };
    this.fieldsKey = Object.keys(this.elements.fields);
    this.onStartSubmit = setting.onStartSubmit || (() => {});
    this.onEndSubmit = setting.onEndSubmit || (() => {});
    this.onEndSubmitResult = setting.onEndSubmitResult || (() => {});
    this.watchedState = initView(this.state, this.elements);

    this.init();
  }

  validate(formData) {
    const formDataObj = this.fieldsKey.reduce((acc, key) => {
      acc[key] = formData.get(key);
      return acc;
    }, {});
    const shapeObject = this.fieldsKey.reduce((acc, key) => {
      acc[key] = this.elements.fields[key].rule;
      return acc;
    }, {});
    const schema = yup.object().shape(shapeObject);
    try {
      schema.validateSync(formDataObj, { abortEarly: false });
      return null;
    } catch (err) {
      return err.inner;
    }
  }

  changeInput() {
    return (e) => {
      e.preventDefault();

      const changedFieldName = e.target.name;
      if (!changedFieldName || !this.elements.fields[changedFieldName]) {
        return null;
      }

      this.watchedState.status = "filling";

      const formData = new FormData(this.elements.$form);
      // const error = this.validate(formData);
      const allErrors = this.validate(formData);

      // Очищаємо помилки для ВСІХ полів
      this.fieldsKey.forEach((key) => {
        this.watchedState.form[key].valid = true;
        this.watchedState.form[key].error = [];
      });

      // Якщо є помилки - шукаємо помилку для поточного поля
      if (allErrors) {
        const currentFieldError = allErrors.find((err) => err.path === changedFieldName);

        if (currentFieldError) {
          this.watchedState.form[changedFieldName].valid = false;
          this.watchedState.form[changedFieldName].error = [currentFieldError.message];
          this.watchedState.status = "renderErrorValidation";
          return null;
        }
      }

      this.watchedState.error = false;
      this.watchedState.status = "renderSuccessValidation";
      return null;

      // this.fieldsKey.map(key => {
      //   const field = this.elements.fields[key];
      //   field.valid = true;
      //   field.error = [];
      //   return null;
      // });

      // if (error) {
      //   error.forEach(({ path, message }) => {
      //     this.watchedState.form[path].valid = false;
      //     this.watchedState.form[path].error.push(message);
      //     return null;
      //   });
      //   this.watchedState.error = true;
      //   this.watchedState.status = 'renderErrorValidation';
      //   return null;
      // }
    };
  }

  submitForm() {
    return async (e) => {
      e.preventDefault();
      // this.changeInput()(e);

      // Валідуємо форму
      const formData = new FormData(this.elements.$form);
      const allErrors = this.validate(formData);

      // Очищаємо всі помилки
      this.fieldsKey.forEach((key) => {
        this.watchedState.form[key].valid = true;
        this.watchedState.form[key].error = [];
      });

      // Якщо є помилки - показуємо їх для всіх полів
      if (allErrors) {
        allErrors.forEach(({ path, message }) => {
          this.watchedState.form[path].valid = false;
          this.watchedState.form[path].error = [message];
        });

        this.watchedState.error = true;
        this.watchedState.status = "renderErrorValidation";
        return null; // НЕ відправляємо
      }

      // Якщо помилок немає - відправляємо
      this.watchedState.error = false;
      this.onStartSubmit();

      if (this.watchedState.error === false) {
        this.onStartSubmit();
        if (window.status === "local") {
          this.onEndSubmit();
          this.watchedState.status = "successSand";
          wait(2000).then(() => {
            this.onEndSubmitResult(1);
          });
          return true;
        }
        try {
          this.watchedState.status = "loading";
          const formData = new FormData(this.elements.$form);
          formData.append("action", "app");
          const { error, code_error } = await sendForm(formData);
          this.onEndSubmit();
          if (error === 0) {
            this.watchedState.status = "successSand";
            dispatchTrigger("successFormSend", {});
            this.onEndSubmitResult(1);
            return true;
          }
          this.watchedState.serverError = code_error;
          this.watchedState.status = "failed";
        } catch (err) {
          this.watchedState.error = err.message;
          this.watchedState.serverError = "front_error";
          this.watchedState.status = "failed";
          this.onEndSubmitResult(0);
        }
      }
      return null;
    };
  }

  listers() {
    this.elements.$form.addEventListener("submit", this.submitForm(this.watchedState));
    this.fieldsKey.map((key) => {
      const { input } = this.elements.fields[key].inputWrapper;
      input.addEventListener("input", this.changeInput(this.watchedState));
      return null;
    });
  }

  init() {
    this.listers();
  }
}

async function wait(time) {
  return new Promise((resolve) => {
    setTimeout(() => {
      resolve();
    }, time);
  });
}
