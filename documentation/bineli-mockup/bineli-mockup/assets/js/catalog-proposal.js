(() => {
  const form = document.querySelector("[data-catalog-proposal]");
  if (!form) return;

  const { package: selectedPackage, arrival, wedding, departure, channel, contact } = form.elements;
  const result = form.querySelector("[data-proposal-result]");
  const dates = [arrival, wedding, departure];

  const updateContact = () => {
    contact.type = channel.value === "email" ? "email"
      : ["phone", "whatsapp", "viber"].includes(channel.value) ? "tel" : "text";
    contact.placeholder = !channel.value ? "Сначала выберите канал"
      : channel.value === "email" ? "name@example.com"
      : channel.value === "telegram" ? "@username" : "+49 ...";
    contact.setCustomValidity("");
  };

  const goToForm = (event, control) => {
    event.preventDefault();
    form.closest("#estimate").scrollIntoView({ block: "start" });
    control.focus({ preventScroll: true });
  };

  for (const link of document.querySelectorAll("[data-catalog-pick]")) {
    link.addEventListener("click", event => {
      selectedPackage.value = link.dataset.catalogPick;
      goToForm(event, selectedPackage);
      result.hidden = true;
    });
  }
  for (const link of document.querySelectorAll("[data-proposal-services]")) {
    link.addEventListener("click", event => goToForm(event, form.querySelector('[name="service"]')));
  }
  channel.addEventListener("change", updateContact);
  form.addEventListener("input", () => {
    result.hidden = true;
    contact.setCustomValidity("");
    for (const field of dates) field.setCustomValidity("");
  });
  form.addEventListener("submit", event => {
    event.preventDefault();
    if (contact.type === "tel" && !/^[+]?[0-9][0-9 .()-]{6,}$/.test(contact.value.trim())) {
      contact.setCustomValidity("Укажите телефон в международном формате.");
      contact.reportValidity();
      return;
    }
    const entered = dates.filter(field => field.value);
    const invalid = entered.find((field, i) => i > 0 && field.value < entered[i - 1].value);
    if (invalid) {
      invalid.setCustomValidity("Проверьте порядок дат поездки.");
      invalid.reportValidity();
      return;
    }
    result.textContent = "Демонстрация: заявка не отправлена.";
    result.hidden = false;
  });
  updateContact();
  form.querySelector('button[type="submit"]').disabled = false;
})();
