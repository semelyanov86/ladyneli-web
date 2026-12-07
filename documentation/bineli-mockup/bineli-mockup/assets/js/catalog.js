(() => {
  const formatPrice = new Intl.NumberFormat("ru-RU", { style: "currency", currency: "EUR", maximumFractionDigits: 0 });

  for (const form of document.querySelectorAll("[data-catalog-estimate]")) {
    const layout = form.closest(".catalog-estimate-layout");
    const total = layout.querySelector("[data-catalog-total]");
    const pending = layout.querySelector("[data-catalog-unknown]");
    const result = form.querySelector("[data-catalog-result]");
    const express = form.querySelector('[name="addon"][value="express"]');
    const expressLabel = express.closest("label").querySelector("[data-addon-price]");
    const { package: packages, arrival, wedding, departure, channel, contact } = form.elements;
    const contactHints = {
      whatsapp: ["tel", "+49 …"],
      telegram: ["text", "@username или номер"],
      viber: ["tel", "+49 …"],
      phone: ["tel", "+49 …"],
      email: ["email", "name@example.com"]
    };

    const recalculate = () => {
      const option = packages.selectedOptions[0];
      const dates = [arrival.value, wedding.value, departure.value];
      const entered = dates.filter(Boolean);
      const invalidDates = entered.some((date, index) => index > 0 && date < entered[index - 1]);
      const dateControl = departure.value ? departure : wedding;
      for (const input of [arrival, wedding, departure]) input.setCustomValidity("");
      if (invalidDates) dateControl.setCustomValidity("Проверьте порядок дат прилёта, регистрации и вылета.");

      const day = wedding.value ? new Date(wedding.value + "T00:00:00Z").getUTCDay() : null;
      const weekend = day === 0 || day === 6;
      const rate = Number((weekend && option.dataset.weekend) || option.dataset.weekday);
      express.dataset.price = option.value === "standard" ? form.dataset.standardExpress : "";
      expressLabel.textContent = express.dataset.price ? formatPrice.format(Number(express.dataset.price)) : "По запросу";
      const extras = [...form.querySelectorAll('[name="addon"]:checked')];
      const price = extras.reduce((sum, addon) => sum + Number(addon.dataset.price), rate);
      const unknown = extras.filter(addon => !addon.dataset.price).length;
      const startingAt = day === null && option.dataset.weekend;
      total.value = `${startingAt ? "от " : ""}${formatPrice.format(price)}`;
      const notes = [];
      if (startingAt) notes.push("Укажите дату регистрации, чтобы учесть тариф выходного дня.");
      if (unknown) notes.push(`Позиции для отдельного расчёта: ${unknown}.`);
      pending.textContent = notes.join(" ");
      return total.value;
    };

    const updateChannel = () => {
      const [type, placeholder] = contactHints[channel.value] || ["text", "Сначала выберите канал"];
      contact.type = type;
      contact.inputMode = type;
      contact.placeholder = placeholder;
      contact.setCustomValidity("");
    };
    const validateContact = () => {
      const value = contact.value.trim();
      const phone = /^\+?[0-9][0-9\s().-]{6,}$/;
      let valid = Boolean(value);
      if (["whatsapp", "phone", "viber"].includes(channel.value)) valid = phone.test(value);
      if (channel.value === "telegram") valid = /^@?[a-z0-9_]{5,32}$/i.test(value) || phone.test(value);
      contact.setCustomValidity(valid ? "" : "Укажите контакт в формате выбранного канала.");
    };

    document.querySelectorAll("[data-catalog-pick]").forEach(link => {
      link.addEventListener("click", () => {
        packages.value = link.dataset.catalogPick;
        result.hidden = true;
        recalculate();
      });
    });
    channel.addEventListener("change", updateChannel);
    form.addEventListener("input", () => {
      contact.setCustomValidity("");
      result.hidden = true;
      recalculate();
    });
    form.addEventListener("submit", event => {
      event.preventDefault();
      const price = recalculate();
      validateContact();
      if (!form.reportValidity()) return;
      result.textContent = `${form.dataset.cityName} · ${packages.selectedOptions[0].textContent}: ${price}. Демонстрационный расчёт. Запрос не отправлен.`;
      result.hidden = false;
    });
    updateChannel();
    recalculate();
    form.querySelector('button[type="submit"]').disabled = false;
  }
})();
