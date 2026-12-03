import * as yup from 'yup';

export function initReservationPopup(i18n, flat) {
  
  let currentStep = 1;
  let maxReachedStep = 1;
  let isCheckoutOpening = false;
  
  const form = document.getElementById('reservation-form');
  const steps = document.querySelectorAll('.reservation-step');
  const stepBtns = document.querySelectorAll('.reservation-steps-nav .step-btn');
  const pdfFrame = document.getElementById('generated-pdf');
  const payBtn = document.querySelector('[data-payload-btn]');
  const reservationCheckbox = document.querySelector('.reservation-checkbox');
  const schema = yup.object().shape({
    name: yup.string().required('Required'),
    phone: yup.string().required('Required'),
    email: yup.string().email('Invalid email').required('Required'),
    address: yup.string().required('Required'),
  });

  const extractCheckoutToken = (payloadResponse) => (
    payloadResponse?.token
    || payloadResponse?.key
    || payloadResponse?.checkout_token
    || payloadResponse?.intent_token
    || payloadResponse?.data?.token
    || null
  );

  const loadPayloadSdk = () => {
    if (window.Payload) return Promise.resolve(window.Payload);

    if (!window.__payloadSdkPromise) {
      window.__payloadSdkPromise = new Promise((resolve, reject) => {
        const existingScript = document.querySelector('script[src="https://payload.co/Payload.js"]');

        if (existingScript) {
          existingScript.addEventListener('load', () => resolve(window.Payload), { once: true });
          existingScript.addEventListener('error', () => reject(new Error('Failed to load Payload.js')), { once: true });
          return;
        }

        const script = document.createElement('script');
        script.src = 'https://payload.co/Payload.js';
        script.async = true;
        script.onload = () => resolve(window.Payload);
        script.onerror = () => reject(new Error('Failed to load Payload.js'));
        document.head.appendChild(script);
      });
    }

    return window.__payloadSdkPromise;
  };

  const fetchCheckoutToken = async () => {
    const bodyParams = new URLSearchParams();
    bodyParams.append('action', 'popup_callback');
    // bodyParams.append('amount', flat.price ? flat.price * 0.01 : 1);

    const response = await fetch('/api/v1/docusign-popup-callback', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/x-www-form-urlencoded'
      },
      body: bodyParams.toString()
    });

    if (!response.ok) {
      throw new Error('Network error');
    }

    const data = await response.json();
    const token = extractCheckoutToken(data);

    if (!token) {
      throw new Error('popup_callback must return checkout token');
    }

    return token;
  };

  const syncPayButtonState = () => {
    if (!payBtn) return;
    payBtn.disabled = !reservationCheckbox?.checked || isCheckoutOpening;
  };

  const releasePayButton = () => {
    isCheckoutOpening = false;
    syncPayButtonState();
  };

  if (payBtn) {
    payBtn.addEventListener('click', async () => {
      if (isCheckoutOpening || !reservationCheckbox?.checked) {
        return;
      }

      isCheckoutOpening = true;
      syncPayButtonState();

      try {
        const Payload = await loadPayloadSdk();
        const token = await fetchCheckoutToken();

        Payload(token);
        new Payload.Checkout()
          .on('success', (event) => {
            console.log('Payment successful!', event.transaction_id);
            updateStep(4);
            releasePayButton();
          })
          .on('declined', (event) => {
            console.error('Payment declined:', event.transaction_id);
            alert(`Payment declined: ${event.transaction_id}`);
            releasePayButton();
          })
          .on('closed', () => {
            releasePayButton();
          })
          .on('error', (event) => {
            console.error('Payment failed:', event);
            alert('Payment failed. Please try again.');
            releasePayButton();
          });
      } catch (err) {
        console.error('Failed to start Payload checkout:', err);
        alert('Помилка при спробі оплати');
        releasePayButton();
      }
    });
  }

  if (reservationCheckbox) {
    reservationCheckbox.addEventListener('change', syncPayButtonState);
  }

  syncPayButtonState();

  function updateStep(step) {
    currentStep = step;
    if (step > maxReachedStep) {
        maxReachedStep = step;
    }

    steps.forEach(s => s.classList.remove('active'));
    document.querySelector(`[data-step="${step}"]`).classList.add('active');
    
    // Update navigation buttons
    stepBtns.forEach(btn => {
        const btnStep = parseInt(btn.getAttribute('data-nav-step'));
        // Remove all state classes
        btn.classList.remove('step-btn--active', 'step-btn--done', 'step-btn--locked');

        if (btnStep === currentStep) {
            btn.classList.add('step-btn--active');
            btn.disabled = false;
        } else if (btnStep < currentStep || (btnStep <= maxReachedStep && btnStep < currentStep)) {
            btn.classList.add('step-btn--done');
            btn.disabled = false;
        } else if (btnStep <= maxReachedStep) {
            btn.classList.add('step-btn--done');
            btn.disabled = false;
        } else {
            btn.classList.add('step-btn--locked');
            btn.disabled = true;
        }
    });

    // Make inputs readonly if we return to step 1 but maxReachedStep > 1
    if (currentStep === 1 && maxReachedStep > 1) {
        form.querySelectorAll('input').forEach(input => input.disabled = true);
        const submitBtn = form.querySelector('button[type="submit"]');
        submitBtn.type = 'button'; // Prevent form submission
        submitBtn.innerText = i18n.t('Next step');
        submitBtn.onclick = () => updateStep(2);
    }
  }

  // Handle clicking on navigation buttons
  stepBtns.forEach(btn => {
      btn.addEventListener('click', (e) => {
          const targetStep = parseInt(e.currentTarget.getAttribute('data-nav-step'));
          if (targetStep <= maxReachedStep && targetStep !== currentStep) {
              updateStep(targetStep);
          }
      });
  });

  form.addEventListener('submit', async e => {
  e.preventDefault();

  const formData = {
    name: form.name.value,
    phone: form.phone.value,
    email: form.email.value,
    address: form.address.value,
  };

  // Знаходимо або створюємо елемент прелоадера
  const preloader = document.getElementById('form-preloader-docusign');
  const submitBtn = form.querySelector('button[type="submit"]');

  try {
    // ✅ Валідація
    await schema.validate(formData, { abortEarly: false });
    document.querySelectorAll('.error').forEach(el => el.innerText = '');

    // 🚀 ЗАПУСК ПРЕЛОАДЕРА
    preloader.classList.add('active');
    submitBtn.disabled = true; // Блокуємо кнопку

    // ✅ Запит в WordPress AJAX (DocuSign)
    const response = await fetch("/api/v1/docusign-start", {
      method: "POST",
      headers: {
        "Content-Type": "application/x-www-form-urlencoded"
      },
      body: new URLSearchParams({
        action: "docusign_start",
        name: formData.name,

        deposit_amount: flat.price * 0.01, // 1% від ціни
        effective_date: new Date().toISOString().split('T')[0], // Сьогоднішня дата у форматі YYYY-MM-DD
        holder_name: formData.name,
        lot_number: flat.number,
        is_entity: false,
        
        email: formData.email,
        phone: formData.phone,
        holder_address: formData.address,
        id: flat.id,
        flyby_img: `${window.location.origin}/s3d/images/flyby/masterplan/1.jpg`,
        flyby_width: "1920",
        flyby_height: "1080",
        flyby_points: "1109.7999979655,614.06667073568,1110.7999979655,669.06667073568,1220.1333312988,677.40000406901,1220.1333312988,658.06667073568,1194.7999979655,655.06667073568,1194.7999979655,627.40000406901,1215.1333312988,624.40000406901"
      })
    });
    
    const data = await response.json();
    
    if (data.url) {
      pdfFrame.src = data.url;
      updateStep(2);
    } else {
      console.error("DocuSign error:", data);
      alert("Error generating document");
    }

  } catch (err) {
    // ❌ Вивід помилок валідації
    if (err.inner) {
      err.inner.forEach(error => {
        const input = form.querySelector(`[name="${error.path}"]`);
        if (input?.nextElementSibling) {
          input.nextElementSibling.innerText = error.message;
        }
      });
    } else {
      console.error(err);
    }
  } finally {
    // 🏁 ВИМКНЕННЯ ПРЕЛОАДЕРА (спрацює і при успіху, і при помилці)
    preloader.classList.remove('active');
    submitBtn.disabled = false;
  }
});

window.addEventListener('message', (event) => {
    // Перевірка безпеки (не обов'язково, але бажано)
    if (event.origin !== window.location.origin) return;

    if (event.data.type === 'DOCUSIGN_COMPLETED') {
        console.log('Статус підпису:', event.data.status);
        
        if (event.data.status === 'signing_complete') {
            // Переводимо клієнта на наступний крок
            updateStep(3);
        } else {
            alert("Підпис не було завершено.");
        }
    }
});
  document.querySelector('[data-action="sign"]')
    ?.addEventListener('click', () => {
      updateStep(3);
    });

  // Warning Overlay actions
  document.querySelector('[data-warning-action="stay"]').addEventListener('click', (e) => {
      e.target.closest('.reservation-close-warning').classList.add("hidden");
  });
  document.querySelector('[data-warning-action="exit"]').addEventListener('click', (e) => {
      e.target.closest('.s3d2-popup-overlay').remove();
  });

  function handleClose(popup) {
      if (maxReachedStep < 4) {
          const warning = popup.querySelector('.reservation-close-warning');
          if (warning) {
              warning.classList.remove("hidden");
          } else {
              popup.remove();
          }
      } else {
          popup.remove();
      }
  }

  return handleClose;
}
