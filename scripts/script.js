'use strict';

/* 1. Загрузка направлений питания из data/categories.json в карточки и в <select> формы */

const CATEGORIES_URL = 'api/categories.php';

const fetchCategories = async () => {
  const response = await fetch(CATEGORIES_URL);

  if (!response.ok) {
    throw new Error(`Сервер ответил ${response.status} ${response.statusText}`);
  }

  return response.json();
};

const categoriesList = document.querySelector('[data-categories-list]');
const categoriesStatus = document.querySelector('[data-categories-status]');
const categoriesRetry = document.querySelector('[data-categories-retry]');
const categoryTemplate = document.querySelector('#category-card-template');
const orderProgramSelect = document.querySelector('[data-order-program]');
const orderProgramStatus = document.querySelector('[data-order-program-status]');
const orderStatus = document.querySelector('[data-order-status]');

if (categoriesList && categoriesStatus && categoriesRetry && categoryTemplate) {
  const createCategoryCard = (category) => {
    const card = categoryTemplate.content.firstElementChild.cloneNode(true);

    card.querySelector('.category-card__icon').src = category.icon;
    card.querySelector('.category-card__title').textContent = category.title;
    card.querySelector('.category-card__text').textContent = category.text;

    return card;
  };

  const renderProgramOptions = (categories) => {
    if (!orderProgramSelect || !orderProgramStatus) {
      return;
    }

    if (categories.length === 0) {
      orderProgramSelect.replaceChildren(new Option('Программы пока недоступны', ''));
      orderProgramSelect.disabled = true;
      orderProgramSelect.dataset.state = 'empty';
      orderProgramStatus.textContent = 'Список программ пока пуст.';
      return;
    }

    const options = [
      new Option('Выберите программу питания', ''),
      ...categories.map((category) => new Option(category.title, category.id)),
    ];

    orderProgramSelect.replaceChildren(...options);
    orderProgramSelect.disabled = false;
    orderProgramSelect.dataset.state = 'ready';
    orderProgramSelect.removeAttribute('aria-invalid');
    orderProgramStatus.textContent = '';

    const programErrorNode = orderProgramSelect.closest('[data-field]')?.querySelector('[data-error]');
    if (programErrorNode) {
      programErrorNode.textContent = '';
    }

    if (orderStatus && orderStatus.classList.contains('order-form__status--error')) {
      orderStatus.textContent = '';
      orderStatus.classList.remove('order-form__status--error');
    }
  };

  const loadCategories = async () => {
    categoriesList.setAttribute('aria-busy', 'true');
    categoriesStatus.textContent = 'Загружаем направления питания…';
    categoriesRetry.hidden = true;

    if (orderProgramSelect && orderProgramStatus) {
      orderProgramSelect.disabled = true;
      orderProgramSelect.dataset.state = 'loading';
      orderProgramSelect.replaceChildren(new Option('Загружаем программы…', ''));
      orderProgramStatus.textContent = 'Загружаем список программ питания…';
    }

    try {
      const categories = await fetchCategories();

      categoriesList.replaceChildren(...categories.map(createCategoryCard));
      categoriesStatus.textContent = categories.length === 0 ? 'Направления пока не добавлены' : '';
      renderProgramOptions(categories);
    } catch (error) {
      console.error('Не удалось загрузить направления питания:', error);
      categoriesStatus.textContent = 'Не удалось загрузить направления питания. Проверьте соединение и попробуйте ещё раз.';
      categoriesRetry.hidden = false;

      if (orderProgramSelect && orderProgramStatus) {
        orderProgramSelect.replaceChildren(new Option('Не удалось загрузить программы', ''));
        orderProgramSelect.disabled = true;
        orderProgramSelect.dataset.state = 'error';
        orderProgramStatus.textContent = 'Не удалось загрузить программы. Нажмите «Повторить» в блоке «Направления питания».';
      }
    } finally {
      categoriesList.removeAttribute('aria-busy');
    }
  };

  categoriesRetry.addEventListener('click', async () => {
    await loadCategories();

    if (categoriesRetry.hidden) {
      const categoriesTitle = document.querySelector('#categories-title');

      if (categoriesTitle) {
        categoriesTitle.setAttribute('tabindex', '-1');
        categoriesTitle.focus();
      }
    }
  });

  loadCategories();
}

/* 2. Сценарий 1: переключение тарифов калорийности (800–2400 ккал) */

const TARIFFS = {
  express: {
    title: 'Тариф EXPRESS FIT — 800 ккал',
    description: 'Интенсивная программа для быстрого и безопасного снижения веса с акцентом на лёгкие белковые блюда и овощи.',
    prices: ['347 грн', '460 грн', '440 грн/день', '420 грн/день', '395 грн/день', '391 грн'],
  },
  slim: {
    title: 'Тариф SLIM — 1000 ккал',
    description: 'Комфортный рацион для плавного похудения без чувства голода с 4 сбалансированными приёмами пищи в день.',
    prices: ['367 грн', '485 грн', '465 грн/день', '445 грн/день', '420 грн/день', '412 грн'],
  },
  fitness: {
    title: 'Тариф FITNESS — 1300 ккал',
    description: 'Программа здорового питания Fitness. Идеально для снижения веса, повышения энергии и сил при сидячем образе жизни.',
    prices: ['387 грн', '510 грн', '490 грн/день', '470 грн/день', '445 грн/день', '433 грн'],
  },
  balance: {
    title: 'Тариф BALANCE — 1600 ккал',
    description: 'Сбалансированный рацион на каждый день для поддержания оптимального веса и высокой работоспособности.',
    prices: ['417 грн', '545 грн', '525 грн/день', '505 грн/день', '480 грн/день', '463 грн'],
  },
  'balance-plus': {
    title: 'Тариф BALANCE + — 1800 ккал',
    description: 'Полноценное питание для активного образа жизни и регулярных тренировок с оптимальным балансом БЖУ.',
    prices: ['437 грн', '570 грн', '550 грн/день', '530 грн/день', '505 грн/день', '484 грн'],
  },
  strong: {
    title: 'Тариф STRONG — 2000 ккал',
    description: 'Питательный рацион для мужчин и спортсменов, помогающий поддерживать мышечный тонус и восстанавливаться после нагрузок.',
    prices: ['467 грн', '605 грн', '585 грн/день', '565 грн/день', '540 грн/день', '514 грн'],
  },
  maxi: {
    title: 'Тариф MAXI FIT — 2400 ккал',
    description: 'Максимальная калорийность для набора качественной мышечной массы и интенсивных силовых тренировок.',
    prices: ['497 грн', '645 грн', '625 грн/день', '605 грн/день', '580 грн/день', '548 грн'],
  },
};

const tariffButtons = document.querySelectorAll('[data-tariff]');
const tariffTitle = document.querySelector('[data-tariff-title]');
const tariffDescription = document.querySelector('[data-tariff-description]');
const tariffPrices = document.querySelectorAll('[data-tariff-price]');

if (tariffButtons.length > 0 && tariffTitle && tariffDescription && tariffPrices.length > 0) {
  const initialButton = document.querySelector('.programs__calories-btn--active[data-tariff]');
  let selectedTariff = initialButton ? initialButton.dataset.tariff : tariffButtons[0].dataset.tariff;

  const renderTariff = () => {
    const currentTariff = TARIFFS[selectedTariff];

    if (!currentTariff) {
      return;
    }

    tariffButtons.forEach((button) => {
      const isSelected = button.dataset.tariff === selectedTariff;
      button.classList.toggle('programs__calories-btn--active', isSelected);
      button.setAttribute('aria-pressed', String(isSelected));
    });

    tariffTitle.textContent = currentTariff.title;
    tariffDescription.textContent = currentTariff.description;

    tariffPrices.forEach((priceNode, index) => {
      if (currentTariff.prices[index]) {
        priceNode.textContent = currentTariff.prices[index];
      }
    });
  };

  tariffButtons.forEach((button) => {
    button.addEventListener('click', () => {
      selectedTariff = button.dataset.tariff;
      renderTariff();
    });
  });

  renderTariff();
}

/* 3. Сценарий 2: живой поиск по вопросам FAQ */

const faqSearchInput = document.querySelector('[data-faq-search]');
const faqItems = document.querySelectorAll('[data-faq-item]');
const faqStatus = document.querySelector('[data-faq-status]');

if (faqSearchInput && faqItems.length > 0 && faqStatus) {
  const filterFaqItems = () => {
    const query = faqSearchInput.value.trim().toLowerCase();
    let visibleCount = 0;

    faqItems.forEach((item) => {
      const isMatch = item.textContent.toLowerCase().includes(query);
      item.hidden = !isMatch;

      if (isMatch) {
        visibleCount += 1;
      }
    });

    if (query === '') {
      faqStatus.textContent = '';
    } else if (visibleCount === 0) {
      faqStatus.textContent = 'По вашему запросу ничего не найдено';
    } else {
      faqStatus.textContent = `Найдено вопросов: ${visibleCount}`;
    }
  };

  faqSearchInput.addEventListener('input', filterFaqItems);
  filterFaqItems();
}

/* 4. Сценарий 3: отправка формы заказа на сервер (POST) и список последних заявок (GET) */

const ORDERS_URL = 'api/orders.php';

const orderForm = document.querySelector('[data-order-form]');
const orderResult = document.querySelector('[data-order-result]');
const orderJson = document.querySelector('[data-order-json]');
const recentOrdersList = document.querySelector('[data-recent-orders-list]');
const recentOrdersStatus = document.querySelector('[data-recent-orders-status]');
const recentOrderTemplate = document.querySelector('#recent-order-template');

const createRecentOrderItem = (order) => {
  const item = recentOrderTemplate.content.firstElementChild.cloneNode(true);
  const testDayLabel = order.testDay ? ', тест-день' : '';

  item.querySelector('.recent-orders__id').textContent = `Заявка №${order.id}`;
  item.querySelector('.recent-orders__program').textContent = order.programTitle;
  item.querySelector('.recent-orders__details').textContent =
    `старт ${order.startDate}, ${order.days} дн.${testDayLabel}`;

  return item;
};

const loadRecentOrders = async () => {
  if (!recentOrdersList || !recentOrdersStatus || !recentOrderTemplate) {
    return;
  }

  recentOrdersStatus.textContent = 'Загружаем последние заявки…';

  try {
    const response = await fetch(ORDERS_URL);

    if (!response.ok) {
      throw new Error(`Сервер ответил ${response.status}`);
    }

    const orders = await response.json();
    recentOrdersList.replaceChildren(...orders.map(createRecentOrderItem));
    recentOrdersStatus.textContent = orders.length === 0 ? 'Заявок пока нет.' : '';
  } catch (error) {
    console.error('Не удалось загрузить заявки:', error);
    recentOrdersStatus.textContent = 'Не удалось загрузить список последних заявок.';
  }
};

if (recentOrdersList && recentOrdersStatus && recentOrderTemplate) {
  loadRecentOrders();
}

if (orderForm && orderStatus && orderResult && orderJson) {
  const nameField = orderForm.elements.name;
  const phoneField = orderForm.elements.phone;
  const startDateField = orderForm.elements.start_date;
  const submitButton = orderForm.querySelector('[type="submit"]');
  let isSaving = false;

  const getTodayLocalIso = () => {
    const now = new Date();
    const year = now.getFullYear();
    const month = String(now.getMonth() + 1).padStart(2, '0');
    const day = String(now.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
  };

  const checkCustomOrderRules = () => {
    if (nameField) {
      const isBlankName = nameField.value !== '' && nameField.value.trim() === '';
      nameField.setCustomValidity(isBlankName ? 'Имя не может состоять из одних пробелов' : '');
    }

    if (phoneField) {
      const rawPhone = phoneField.value.trim();
      const digitsOnly = rawPhone.replace(/\D/g, '');

      if (phoneField.value !== '' && rawPhone === '') {
        phoneField.setCustomValidity('Номер телефона не может состоять из одних пробелов');
      } else if (
        rawPhone !== '' &&
        !phoneField.validity.patternMismatch &&
        (digitsOnly.length < 10 || digitsOnly.length > 15)
      ) {
        phoneField.setCustomValidity(
          `Номер телефона должен содержать от 10 до 15 цифр (сейчас ${digitsOnly.length})`
        );
      } else {
        phoneField.setCustomValidity('');
      }
    }

    if (startDateField) {
      const isPastDate = startDateField.value !== '' && startDateField.value < getTodayLocalIso();
      startDateField.setCustomValidity(isPastDate ? 'Дата начала доставки не может быть в прошлом' : '');
    }
  };

  const getErrorMessage = (field) => {
    const { validity } = field;

    if (validity.valid) {
      return '';
    }

    if (validity.valueMissing) {
      if (field.name === 'program') {
        return 'Выберите программу питания из списка';
      }
      if (field.name === 'terms_agreed') {
        return 'Подтвердите согласие с условиями сотрудничества';
      }
      return 'Заполните это поле';
    }

    if (validity.tooShort) {
      return `Минимум ${field.minLength} символа, сейчас ${field.value.length}`;
    }

    if (validity.patternMismatch) {
      return 'Допустимы только цифры (10–15), пробелы, скобки, дефисы и знак +';
    }

    if (validity.rangeUnderflow) {
      return `Количество дней должно быть не меньше ${field.min}`;
    }

    if (validity.rangeOverflow) {
      return `Количество дней должно быть не больше ${field.max}`;
    }

    if (validity.stepMismatch || validity.badInput) {
      return 'Укажите целое число дней';
    }

    return field.validationMessage;
  };

  const validateField = (field) => {
    const message = getErrorMessage(field);
    const errorNode = field.closest('[data-field]')?.querySelector('[data-error]');

    if (errorNode) {
      errorNode.textContent = message;
    }

    if (message) {
      field.setAttribute('aria-invalid', 'true');
    } else {
      field.removeAttribute('aria-invalid');
    }

    return message === '';
  };

  const validateForm = () => {
    let firstInvalid = null;

    Array.from(orderForm.elements).forEach((field) => {
      if (!field.willValidate) {
        return;
      }

      if (!validateField(field) && !firstInvalid) {
        firstInvalid = field;
      }
    });

    return firstInvalid;
  };

  const showServerErrors = (errors) => {
    let firstInvalid = null;

    Object.entries(errors).forEach(([fieldName, message]) => {
      const field = orderForm.elements[fieldName];
      if (!field || typeof message !== 'string') {
        return;
      }

      const errorNode = field.closest('[data-field]')?.querySelector('[data-error]');
      if (errorNode) {
        errorNode.textContent = message;
      }

      field.setAttribute('aria-invalid', 'true');
      if (!firstInvalid) {
        firstInvalid = field;
      }
    });

    return firstInvalid;
  };

  const collectOrderData = () => {
    const formData = new FormData(orderForm);

    return {
      name: String(formData.get('name') ?? '').trim(),
      phone: String(formData.get('phone') ?? '').trim(),
      program: String(formData.get('program') ?? ''),
      startDate: String(formData.get('start_date') ?? ''),
      days: Number(formData.get('days')),
      testDay: formData.get('test_day') !== null,
      termsAgreed: formData.get('terms_agreed') !== null,
    };
  };

  const saveOrder = async (orderData) => {
    const response = await fetch(orderForm.getAttribute('action') || ORDERS_URL, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(orderData),
    });

    const data = await response.json().catch(() => null);

    return { status: response.status, data };
  };

  const handleFieldRevalidation = (event) => {
    const field = event.target;
    checkCustomOrderRules();

    if (field.willValidate && field.getAttribute('aria-invalid') === 'true') {
      validateField(field);
    }
  };

  orderForm.addEventListener('input', handleFieldRevalidation);
  orderForm.addEventListener('change', handleFieldRevalidation);

  orderForm.addEventListener('submit', async (event) => {
    event.preventDefault();

    if (isSaving) {
      return;
    }

    checkCustomOrderRules();

    const firstInvalid = validateForm();
    const isProgramUnavailable = Boolean(orderProgramSelect && orderProgramSelect.disabled);

    if (firstInvalid || isProgramUnavailable) {
      orderResult.hidden = true;

      if (isProgramUnavailable) {
        const programErrorNode = orderProgramSelect.closest('[data-field]')?.querySelector('[data-error]');
        let unavailableMessage =
          'Выбор программы недоступен: не удалось загрузить список программ. Нажмите «Повторить» в блоке «Направления питания».';

        if (orderProgramSelect.dataset.state === 'loading') {
          unavailableMessage = 'Список программ ещё загружается, дождитесь окончания загрузки.';
        } else if (orderProgramSelect.dataset.state === 'empty') {
          unavailableMessage = 'Список программ пуст, оформление заказа временно недоступно.';
        }

        if (programErrorNode) {
          programErrorNode.textContent = unavailableMessage;
        }

        orderProgramSelect.setAttribute('aria-invalid', 'true');
        orderStatus.textContent = 'Заявка не отправлена: выбор программы питания сейчас недоступен.';
        orderStatus.classList.add('order-form__status--error');
      } else {
        orderStatus.textContent = '';
        orderStatus.classList.remove('order-form__status--error');
      }

      if (firstInvalid) {
        firstInvalid.focus();
      }

      return;
    }

    isSaving = true;
    submitButton?.setAttribute('aria-disabled', 'true');
    orderStatus.textContent = 'Отправляем заявку на сервер…';
    orderStatus.classList.remove('order-form__status--error');

    try {
      const { status: code, data } = await saveOrder(collectOrderData());

      if (code === 201 && data) {
        orderForm.reset();
        orderJson.textContent = JSON.stringify(data, null, 2);
        orderResult.hidden = false;
        orderStatus.textContent = `Заявка №${data.id} (${data.programTitle}) сохранена!`;
        orderStatus.classList.remove('order-form__status--error');
        loadRecentOrders();
      } else if (code === 422 && data && data.errors) {
        orderResult.hidden = true;
        orderStatus.textContent = data.error || 'Сервер не принял данные: исправьте отмеченные поля.';
        orderStatus.classList.add('order-form__status--error');
        showServerErrors(data.errors)?.focus();
      } else {
        throw new Error(`Сервер ответил ${code}`);
      }
    } catch (error) {
      console.error('Не удалось сохранить заявку:', error);
      orderResult.hidden = true;
      orderStatus.textContent = 'Не удалось отправить заявку. Введённые данные сохранены — попробуйте ещё раз.';
      orderStatus.classList.add('order-form__status--error');
    } finally {
      isSaving = false;
      submitButton?.removeAttribute('aria-disabled');
    }
  });

  orderForm.addEventListener('reset', () => {
    Array.from(orderForm.elements).forEach((field) => {
      if (field.willValidate) {
        field.setCustomValidity('');
        field.removeAttribute('aria-invalid');
      }
    });

    if (orderProgramSelect) {
      orderProgramSelect.removeAttribute('aria-invalid');
    }

    orderForm.querySelectorAll('[data-error]').forEach((errorNode) => {
      errorNode.textContent = '';
    });

    orderStatus.textContent = '';
    orderStatus.classList.remove('order-form__status--error');
    orderResult.hidden = true;
  });
}