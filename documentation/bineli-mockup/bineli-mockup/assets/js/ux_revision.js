(() => {
  "use strict";

  const $ = (selector, root = document) => root.querySelector(selector);
  const $$ = (selector, root = document) => Array.from(root.querySelectorAll(selector));
  const params = new URLSearchParams(location.search);
  const cities = ["tbilisi", "kutaisi", "batumi"];
  const packages = ["registration", "ceremony", "wedding-day"];
  const cityNames = { tbilisi: "Тбилиси", kutaisi: "Кутаиси", batumi: "Батуми" };
  const packageNames = { registration: "Регистрация и документы", ceremony: "Регистрация и церемония", "wedding-day": "Свадебный день" };
  const session = {
    get(key, fallback = "") { try { return sessionStorage.getItem(key) || fallback; } catch { return fallback; } },
    set(key, value) { try { sessionStorage.setItem(key, value); } catch { /* file:// storage may be unavailable */ } },
    remove(key) { try { sessionStorage.removeItem(key); } catch { /* file:// storage may be unavailable */ } }
  };
  const emit = (event, data = {}) => {
    const detail = { event, ...data };
    document.dispatchEvent(new CustomEvent("bineli:event", { detail }));
    if (Array.isArray(window.dataLayer)) window.dataLayer.push(detail);
  };
  const attributionKey = "bineli-attribution";
  const leadIntentKey = "bineli-lead-intent";
  const campaignKeys = ["utm_source", "utm_medium", "utm_campaign", "utm_content", "utm_term"];
  const clickIdKeys = ["gclid", "gbraid", "wbraid", "fbclid", "yclid", "msclkid", "ttclid"];
  const safeUrlKeys = [...campaignKeys, ...clickIdKeys, "mode", "city", "package", "source", "topic"];
  const leadFieldNames = [
    "source_page", "source_url", "source_article", "source_topic", "landing_page", "landing_url",
    "landing_referrer", "referrer_page", "previous_page", "form_page", "form_url", "form_id",
    "cta_id", "cta_label", "topic", "selected_topics", "visited_pages", "touchpoints", "session_id", "session_started_at",
    "form_opened_at", "elapsed_seconds", ...campaignKeys, ...campaignKeys.map(key => `last_${key}`),
    ...clickIdKeys, ...clickIdKeys.map(key => `last_${key}`)
  ];
  function readSessionJson(key, fallback = {}) {
    try { return JSON.parse(session.get(key, JSON.stringify(fallback))); } catch { return fallback; }
  }
  function trackedUrl(raw = location.href) {
    try {
      const url = new URL(raw, location.href);
      const safeParams = new URLSearchParams();
      safeUrlKeys.forEach(key => {
        const value = url.searchParams.get(key);
        if (value && value.length <= 200) safeParams.set(key, value);
      });
      const query = safeParams.toString();
      const hash = /^#[\w-]{1,80}$/.test(url.hash) ? url.hash : "";
      const origin = url.origin === "null" ? "" : url.origin;
      return `${origin}${url.pathname}${query ? `?${query}` : ""}${hash}`;
    } catch { return location.pathname || "/"; }
  }
  function trackedReferrer(raw) {
    if (!raw) return "";
    try {
      const url = new URL(raw);
      return `${url.origin === "null" ? "" : url.origin}${url.pathname}`;
    } catch { return ""; }
  }
  function currentCampaign(search = location.search) {
    const query = new URLSearchParams(search);
    return Object.fromEntries([...campaignKeys, ...clickIdKeys].map(key => [key, query.get(key) || ""]).filter(([, value]) => value));
  }
  function createSessionId() {
    try { return crypto.randomUUID(); } catch { return `s-${Date.now().toString(36)}-${Math.random().toString(36).slice(2, 10)}`; }
  }
  const attribution = (() => {
    const now = new Date().toISOString();
    const state = readSessionJson(attributionKey);
    const page = location.pathname || "/";
    const pageUrl = trackedUrl();
    const referrer = trackedReferrer(document.referrer);
    const tags = currentCampaign();
    state.session_id ||= createSessionId();
    state.session_started_at ||= now;
    state.landing_page ||= page;
    state.landing_url ||= pageUrl;
    state.landing_referrer ||= referrer;
    state.visited_pages ||= [];
    const lastVisit = state.visited_pages[state.visited_pages.length - 1];
    if (!lastVisit || lastVisit.page !== page || lastVisit.url !== pageUrl || lastVisit.referrer !== referrer) {
      state.visited_pages.push({ page, url: pageUrl, referrer, at: now });
      state.visited_pages = state.visited_pages.slice(-40);
    }
    state.touchpoints ||= [];
    if (!state.previous_page && state.current_page && state.current_page !== page) state.previous_page = state.current_page;
    else if (state.current_page && state.current_page !== page) state.previous_page = state.current_page;
    state.current_page = page;
    state.current_url = pageUrl;
    state.referrer_page = referrer || state.previous_page || "";
    if (Object.keys(tags).length) {
      if (!Object.keys(state.first_touch || {}).length) state.first_touch = tags;
      state.last_touch = tags;
    }
    state.first_touch ||= {};
    state.last_touch ||= {};
    session.set(attributionKey, JSON.stringify(state));
    return state;
  })();
  let activeLeadIntent = readSessionJson(leadIntentKey, null);
  if (activeLeadIntent && (Date.now() - activeLeadIntent.created_at >= 2 * 60 * 60 * 1000 || (activeLeadIntent.target_page && activeLeadIntent.target_page !== location.pathname))) {
    activeLeadIntent = null;
    session.remove(leadIntentKey);
  }
  function controlLabel(control) {
    return (control?.getAttribute("aria-label") || control?.getAttribute("title") || control?.innerText || control?.value || "").trim().replace(/\s+/g, " ").slice(0, 180);
  }
  function articleSlugFromPath(path) {
    const match = path.match(/\/blog\/([^/]+)\.html$/i);
    return match ? match[1] : "";
  }
  function recordTouchpoint(point) {
    const entry = {
      type: point.type || "interaction",
      page: location.pathname || "/",
      url: trackedUrl(),
      at: new Date().toISOString(),
      timestamp: Date.now(),
      ...point
    };
    const list = attribution.touchpoints || (attribution.touchpoints = []);
    const previous = list[list.length - 1];
    if (previous && previous.type === entry.type && previous.form_id === entry.form_id && previous.channel === entry.channel
      && previous.cta_id === entry.cta_id && previous.page === entry.page && entry.timestamp - previous.timestamp < 1000) return;
    list.push(entry);
    attribution.touchpoints = list.slice(-50);
    session.set(attributionKey, JSON.stringify(attribution));
  }
  function captureLeadIntent(control, formId, extra = {}) {
    const page = location.pathname || "/";
    let targetPage = page;
    let targetUrl = null;
    if (control?.tagName === "A") {
      try {
        targetUrl = new URL(control.getAttribute("href"), location.href);
        targetPage = targetUrl.pathname || page;
      } catch { /* keep current page */ }
    }
    const querySource = params.get("source") || "";
    const queryTopic = params.get("topic") || "";
    const targetSource = targetUrl?.searchParams.get("source") || "";
    const targetTopic = targetUrl?.searchParams.get("topic") || "";
    const intent = {
      form_id: formId,
      target_page: targetPage,
      source_page: extra.source_page || page,
      source_url: extra.source_url || trackedUrl(),
      source_article: extra.source_article || targetSource || querySource || articleSlugFromPath(page),
      source_topic: extra.source_topic || targetTopic || queryTopic || control?.dataset?.topic || "",
      topic: extra.topic || control?.dataset?.topic || targetTopic || queryTopic || "",
      cta_id: control?.dataset?.instanceId || control?.dataset?.homeRequestTrigger || control?.id || "",
      cta_label: controlLabel(control),
      form_opened_at: new Date().toISOString(),
      created_at: Date.now()
    };
    activeLeadIntent = intent;
    session.set(leadIntentKey, JSON.stringify(intent));
    recordTouchpoint({ type: "form_cta_click", form_id: formId, source_page: intent.source_page, source_article: intent.source_article, source_topic: intent.source_topic, cta_id: intent.cta_id, cta_label: intent.cta_label });
    return intent;
  }
  function selectedArticleTopics(form) {
    const section = form.closest("[data-article-consultation]");
    return section ? $$('[data-article-topic]:checked', section).map(input => ({
      id: input.value,
      title: input.closest("[data-article-topic-card]")?.querySelector("a")?.firstChild?.textContent.trim() || input.value
    })) : [];
  }
  function ensureLeadFields(form) {
    leadFieldNames.forEach(name => {
      if (form.elements.namedItem(name)) return;
      const input = document.createElement("input");
      input.type = "hidden";
      input.name = name;
      form.append(input);
    });
  }
  function leadMetadata(form, formId = form.dataset.formId || "F04") {
    const intent = activeLeadIntent?.form_id === formId && Date.now() - activeLeadIntent.created_at < 2 * 60 * 60 * 1000 ? activeLeadIntent : null;
    let articleContext = null;
    if (formId === "F02") {
      try {
        const contextNode = $('[data-f02-article-context]');
        articleContext = JSON.parse(contextNode?.textContent || "{}")[params.get("source")] || null;
      } catch { articleContext = null; }
    }
    const existingSource = form.elements.namedItem("source_page")?.value || "";
    const sourcePage = intent?.source_page || existingSource || articleContext?.page || attribution.current_page;
    const sourcePath = existingSource || articleContext?.page || "";
    const absoluteSourcePath = sourcePath && !sourcePath.startsWith("/") ? `/${sourcePath}` : sourcePath;
    const sourceUrl = intent?.source_url || (sourcePath && sourcePath !== attribution.current_page
      ? trackedUrl(`${location.origin === "null" ? "" : location.origin}${absoluteSourcePath}`)
      : attribution.current_url);
    const sourceArticle = form.elements.namedItem("source_article")?.value || intent?.source_article || (formId === "F02" ? params.get("source") || "" : articleSlugFromPath(sourcePage));
    const sourceTopic = form.elements.namedItem("source_topic")?.value || intent?.source_topic || (formId === "F02" ? params.get("topic") || "" : "");
    const ownTopic = form.elements.namedItem("topic")?.value || "";
    const articles = selectedArticleTopics(form);
    const topic = articles.length ? articles.map(item => item.title).join("; ")
      : sourceTopic || intent?.topic || ownTopic || (formId === "F01" ? "personal-plan" : formId === "F02" ? "document-check" : formId === "F03" ? "estimate" : formId === "F05" ? "short-request" : "general-question");
    const openedAt = intent?.form_opened_at || attribution.session_started_at;
    const values = {
      source_page: sourcePage,
      source_url: sourceUrl,
      source_article: sourceArticle,
      source_topic: sourceTopic || ownTopic,
      landing_page: attribution.landing_page,
      landing_url: attribution.landing_url,
      landing_referrer: attribution.landing_referrer,
      referrer_page: attribution.referrer_page,
      previous_page: attribution.previous_page || "",
      form_page: attribution.current_page,
      form_url: attribution.current_url,
      form_id: formId,
      cta_id: intent?.cta_id || "",
      cta_label: intent?.cta_label || "",
      topic,
      selected_topics: articles.length ? JSON.stringify(articles) : "",
      visited_pages: JSON.stringify(attribution.visited_pages || []),
      touchpoints: JSON.stringify(attribution.touchpoints || []),
      session_id: attribution.session_id,
      session_started_at: attribution.session_started_at,
      form_opened_at: openedAt,
      elapsed_seconds: String(Math.max(0, Math.round((Date.now() - Date.parse(attribution.session_started_at)) / 1000))),
      ...Object.fromEntries(campaignKeys.map(key => [key, attribution.first_touch?.[key] || ""])),
      ...Object.fromEntries(campaignKeys.map(key => [`last_${key}`, attribution.last_touch?.[key] || ""])),
      ...Object.fromEntries(clickIdKeys.map(key => [key, attribution.first_touch?.[key] || ""])),
      ...Object.fromEntries(clickIdKeys.map(key => [`last_${key}`, attribution.last_touch?.[key] || ""]))
    };
    ensureLeadFields(form);
    Object.entries(values).forEach(([name, value]) => {
      const field = form.elements.namedItem(name);
      if (field) field.value = value || "";
    });
    return values;
  }
  function emitFormOpen(formId, form = null) {
    const target = form || $$('form[data-form-id]').find(candidate => candidate.dataset.formId === formId && !candidate.closest("dialog"));
    recordTouchpoint({ type: "form_open", form_id: formId, source_page: activeLeadIntent?.source_page || location.pathname, cta_id: activeLeadIntent?.cta_id || "" });
    const metadata = target ? leadMetadata(target, formId) : {};
    emit("form_open", { form: formId, attribution: metadata });
  }
  function emitValidatedLead(form, formId) {
    const metadata = leadMetadata(form, formId);
    emit("lead_form_validated", { form: formId, demo_mode: true, attribution: metadata });
    return metadata;
  }
  function formTargetFromLink(link) {
    const raw = link?.getAttribute("href") || "";
    if (!raw || /^(?:mailto:|tel:|javascript:)/i.test(raw)) return "";
    let url;
    try { url = new URL(raw, location.href); } catch { return ""; }
    if (url.origin !== location.origin) return "";
    const pathname = url.pathname.toLowerCase();
    if (pathname.endsWith("/documents.html") || pathname.endsWith("documents.html")) {
      const mode = url.searchParams.get("mode") || link.dataset.modeLink || "";
      if (mode === "check") return "F02";
      if (mode === "estimate" || link.hasAttribute("data-request")) return "F03";
      return "F01";
    }
    if (url.hash === "#home-request") return "F05";
    if (url.hash === "#additional-services") return "F06";
    if (url.hash === "#contact-form") return "F04";
    return "";
  }
  function contactChannelFor(link) {
    const href = link?.getAttribute("href") || "";
    if (/^tel:/i.test(href)) return "phone";
    if (/^mailto:/i.test(href)) return "email";
    if (/whatsapp/i.test(href)) return "whatsapp";
    if (/t\.me\//i.test(href)) return "telegram";
    if (/viber/i.test(href)) return "viber";
    return "";
  }
  document.addEventListener("click", event => {
    const control = event.target.closest("a,button");
    if (!control || control.matches("[data-control-ignore]")) return;
    const formId = control.hasAttribute("data-open-f04") ? "F04"
      : control.hasAttribute("data-home-request-trigger") ? "F05"
      : control.hasAttribute("data-article-consult-open") ? "F06"
      : formTargetFromLink(control);
    if (formId) captureLeadIntent(control, formId, { topic: control.dataset.topic || params.get("topic") || "" });
    const channel = contactChannelFor(control);
    if (channel) {
      recordTouchpoint({ type: "contact_channel_click", channel, cta_id: control.dataset.instanceId || control.id || "", cta_label: controlLabel(control), source_page: location.pathname || "/" });
      const data = {
        channel,
        destination: control.getAttribute("href") || "",
        source_page: location.pathname || "/",
        source_url: trackedUrl(),
        source_article: params.get("source") || articleSlugFromPath(location.pathname || ""),
        source_topic: params.get("topic") || "",
        landing_page: attribution.landing_page,
        landing_referrer: attribution.landing_referrer,
        referrer_page: attribution.referrer_page,
        previous_page: attribution.previous_page || "",
        visited_pages: JSON.stringify(attribution.visited_pages || []),
        touchpoints: JSON.stringify(attribution.touchpoints || []),
        cta_id: control.dataset.instanceId || control.id || "",
        cta_label: controlLabel(control),
        session_id: attribution.session_id,
        ...Object.fromEntries(campaignKeys.map(key => [key, attribution.first_touch?.[key] || ""])),
        ...Object.fromEntries(campaignKeys.map(key => [`last_${key}`, attribution.last_touch?.[key] || ""])),
        ...Object.fromEntries(clickIdKeys.map(key => [key, attribution.first_touch?.[key] || ""])),
        ...Object.fromEntries(clickIdKeys.map(key => [`last_${key}`, attribution.last_touch?.[key] || ""]))
      };
      emit("contact_channel_click", data);
    }
  }, true);
  $$('form[data-form-id]').forEach(ensureLeadFields);
  const stored = (() => { try { return JSON.parse(sessionStorage.getItem("bineli-selection") || "{}"); } catch { return {}; } })();
  const selection = {
    city: cities.includes(stored.city) ? stored.city : "",
    package: packages.includes(stored.package) ? stored.package : ""
  };
  ["city", "package"].forEach(key => {
    if (!params.has(key)) return;
    const allowed = key === "city" ? cities : packages;
    const value = params.get(key);
    selection[key] = allowed.includes(value) ? value : "";
  });
  function saveSelection() {
    try {
      if (selection.city || selection.package) sessionStorage.setItem("bineli-selection", JSON.stringify(selection));
      else sessionStorage.removeItem("bineli-selection");
    } catch { /* no personal data is stored */ }
  }

  function setReviewMode(mode) {
    const value = mode === "visitor" ? "visitor" : "agreement";
    document.body.dataset.reviewMode = value;
    session.set("bineli-review-mode", value);
    $$('[data-review-toggle]').forEach(button => {
      button.setAttribute("aria-pressed", String(value === "agreement"));
      button.textContent = value === "agreement" ? "Режим согласования: включён" : "Режим согласования: выключен";
    });
    $$('[data-set-review-mode="visitor"]').forEach(button => {
      button.textContent = value === "agreement" ? "Показать вид посетителя" : "Вернуться в режим согласования";
    });
  }
  setReviewMode(session.get("bineli-review-mode", "agreement"));
  $$('[data-review-toggle]').forEach(button => button.addEventListener("click", () => {
    setReviewMode(document.body.dataset.reviewMode === "agreement" ? "visitor" : "agreement");
  }));
  $$('[data-set-review-mode]').forEach(button => button.addEventListener("click", () => setReviewMode(button.dataset.setReviewMode)));

  const navButton = $('[data-menu]');
  const nav = $("#main-nav");
  if (navButton && nav) {
    const closeMenu = () => { nav.classList.remove("open"); navButton.setAttribute("aria-expanded", "false"); };
    navButton.addEventListener("click", () => {
      const open = navButton.getAttribute("aria-expanded") !== "true";
      navButton.setAttribute("aria-expanded", String(open));
      nav.classList.toggle("open", open);
      if (open) $("a,button,summary", nav)?.focus();
    });
    document.addEventListener("keydown", event => {
      if (event.key === "Escape" && navButton.getAttribute("aria-expanded") === "true") { closeMenu(); navButton.focus(); }
    });
    nav.addEventListener("click", event => { if (event.target.closest("a")) closeMenu(); });
  }

  function setCity(id, moveFocus = false, persist = true) {
    if (!cities.includes(id)) return;
    $$('[data-city]').forEach(button => {
      const selected = button.dataset.city === id;
      button.setAttribute("aria-selected", String(selected));
      button.tabIndex = selected ? 0 : -1;
      const panel = $("#city-panel-" + button.dataset.city);
      if (panel) panel.hidden = !selected;
      if (selected && moveFocus) button.focus();
    });
    selection.city = id;
    if (persist) { saveSelection(); emit("city_select", { city: id }); }
  }
  $$('[data-city]').forEach(button => {
    button.addEventListener("click", () => setCity(button.dataset.city));
    button.addEventListener("keydown", event => {
      const all = $$('[data-city]');
      let index = all.indexOf(button);
      if (event.key === "Home") index = 0;
      else if (event.key === "End") index = all.length - 1;
      else if (event.key === "ArrowRight") index = (index + 1) % all.length;
      else if (event.key === "ArrowLeft") index = (index + all.length - 1) % all.length;
      else return;
      event.preventDefault(); setCity(all[index].dataset.city, true);
    });
  });
  if ($('[data-city]')) {
    const queryCity = cities.includes(params.get("city")) ? params.get("city") : "";
    const current = queryCity || selection.city || $('[data-city][aria-selected="true"]')?.dataset.city || "tbilisi";
    setCity(current, false, false);
  }

  let f03 = null;

  const modeFromHash = () => location.hash === "#check-form" ? "check" : location.hash === "#estimate-form" ? "estimate" : "";
  function activateFormMode() {
    const validModes = ["plan", "check", "estimate"];
    let mode = params.get("mode");
    if (!validModes.includes(mode)) mode = modeFromHash() || "plan";
    $$('[data-form-mode]').forEach(panel => { panel.hidden = panel.dataset.formMode !== mode; });
    $$('[data-mode-link]').forEach(link => {
      const active = link.dataset.modeLink === mode;
      link.setAttribute("aria-selected", String(active));
      if (link.getAttribute("role") === "tab") link.tabIndex = active ? 0 : -1;
    });
    if (mode === "plan") emitFormOpen("F01");
    if (mode === "check") emitFormOpen("F02");
    if (mode === "estimate") emitFormOpen("F03");
    if (["#plan-form", "#check-form", "#estimate-form"].includes(location.hash)) {
      requestAnimationFrame(() => $(location.hash)?.scrollIntoView({ block: "start" }));
    }
  }
  activateFormMode();

  f03 = $('[data-form-id="F03"]');
  function updateEstimateSelection() {
    if (!f03) return;
    const citySelect = $('select[name="city"]', f03);
    const packageSelect = $('select[name="package"]', f03);
    if (citySelect) citySelect.value = selection.city;
    if (packageSelect) packageSelect.value = selection.package;
    const summary = $('[data-selection-summary]', f03.closest("[data-form-mode]"));
    if (summary) {
      const choices = [];
      if (selection.city) choices.push(`Город: ${cityNames[selection.city]}`);
      if (selection.package) choices.push(`Пакет: ${packageNames[selection.package]}`);
      const text = summary.querySelector("span") || summary;
      text.textContent = choices.length ? `Выбор с предыдущей страницы: ${choices.join(" · ")}. Его можно изменить ниже.` : "Город и пакет ещё не выбраны. Можно указать их на шаге 1 или оставить пустыми.";
    }
    const estimateSummary = $('[data-estimate-summary]', f03);
    if (estimateSummary) estimateSummary.textContent = `Город: ${selection.city ? cityNames[selection.city] : "пока не выбран"}; пакет: ${selection.package ? packageNames[selection.package] : "пока не выбран"}. Эти значения можно изменить.`;
  }
  updateEstimateSelection();
  if (f03) {
    f03.addEventListener("change", event => {
      const name = event.target.name;
      if (name === "city" && cities.includes(event.target.value)) selection.city = event.target.value;
      if (name === "city" && !event.target.value) selection.city = "";
      if (name === "package" && packages.includes(event.target.value)) selection.package = event.target.value;
      if (name === "package" && !event.target.value) selection.package = "";
      if (name === "city" || name === "package") { saveSelection(); updateEstimateSelection(); }
    });
    $('[data-selection-reset]', f03.closest("[data-form-mode]"))?.addEventListener("click", () => {
      selection.city = ""; selection.package = ""; saveSelection(); updateEstimateSelection();
      $('[data-selection-reset]', f03.closest("[data-form-mode]")).focus();
    });
  }

  function currentFormValues(form) {
    const labels = {
      citizenship1: "Гражданство партнёра 1", residence1: "Проживание партнёра 1", citizenship2: "Гражданство партнёра 2", residence2: "Проживание партнёра 2",
      marriage1: "Предыдущий брак партнёра 1", marriage2: "Предыдущий брак партнёра 2", marriageEnd1: "Завершение брака партнёра 1", marriageEnd2: "Завершение брака партнёра 2",
      period: "Период", city: "Город", package: "Пакет", format: "Формат", guests: "Количество гостей"
    };
    const data = new FormData(form);
    return Array.from(data.entries()).filter(([key, value]) => {
      if (!value || key === "topic") return false;
      const control = form.elements.namedItem(key);
      return !control?.closest?.("[hidden]");
    }).map(([key, value]) => {
      const control = form.elements.namedItem(key);
      let display = value;
      if (control instanceof HTMLSelectElement) display = control.selectedOptions[0]?.textContent || value;
      const extended = { channel: "Канал ответа", contact: "Контакт для ответа", name: "Имя", comment: "Комментарий" };
      return [labels[key] || extended[key] || key, display];
    });
  }

  function refreshConditionalFields(form) {
    const marriage1 = $('select[name="marriage1"]', form)?.value;
    const marriage2 = $('select[name="marriage2"]', form)?.value;
    $('[data-marriage-end="1"]', form)?.toggleAttribute("hidden", marriage1 !== "yes");
    $('[data-marriage-end="2"]', form)?.toggleAttribute("hidden", marriage2 !== "yes");
    $('[data-marriage-help]', form)?.toggleAttribute("hidden", marriage1 !== "unknown" && marriage2 !== "unknown");
    $('[data-help-for]', form)?.toggleAttribute("hidden", !["citizenship1", "citizenship2", "residence1", "residence2"].some(name => form.elements.namedItem(name)?.value === "help"));
  }

  function configureContact(form) {
    const channel = $('select[name="channel"]', form);
    const contact = $('input[name="contact"]', form);
    if (!channel || !contact) return;
    const update = () => {
      contact.setCustomValidity("");
      if (channel.value === "email") { contact.type = "email"; contact.inputMode = "email"; contact.placeholder = "name@example.com"; }
      else if (["phone", "whatsapp"].includes(channel.value)) { contact.type = "tel"; contact.inputMode = "tel"; contact.placeholder = "+49 …"; }
      else { contact.type = "text"; contact.inputMode = "text"; contact.placeholder = "@username или номер"; }
    };
    channel.addEventListener("change", update);
    contact.addEventListener("input", () => contact.setCustomValidity(""));
    update();
  }

  function validateContact(form) {
    const channel = $('select[name="channel"]', form);
    const contact = $('input[name="contact"]', form);
    if (!channel || !contact || !contact.value.trim()) return true;
    const value = contact.value.trim();
    let valid = true;
    if (channel.value === "email") valid = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value);
    else if (["phone", "whatsapp", "viber"].includes(channel.value)) valid = /^\+?[0-9][0-9\s().-]{6,}$/.test(value);
    else if (channel.value === "telegram") valid = /^@?[A-Za-z0-9_]{5,32}$/.test(value) || /^\+?[0-9][0-9\s().-]{6,}$/.test(value);
    contact.setCustomValidity(valid ? "" : "Проверьте формат контакта для выбранного канала.");
    return contact.checkValidity();
  }

  const wizardInstances = new WeakMap();
  function initWizard(form) {
    const steps = $$('[data-step]', form);
    if (!steps.length) return;
    let current = 0;
    const formId = form.dataset.formId;
    const panel = form.closest("[data-form-mode]");
    const next = $('[data-step-next]', form);
    const back = $('[data-step-back]', form);
    const submit = $('[data-form-submit]', form);
    const error = $('[data-form-error]', form);
    configureContact(form);
    function updateSummary() {
      if (formId === "F01") {
        const list = $('[data-summary-list]', form);
        if (list) {
          list.replaceChildren();
          currentFormValues(form).forEach(([key, value]) => {
            const row = document.createElement("div"); const dt = document.createElement("dt"); const dd = document.createElement("dd");
            dt.textContent = key; dd.textContent = value; row.append(dt, dd); list.append(row);
          });
        }
      } else if (formId === "F03") updateEstimateSelection();
    }
    function showStep(index, focus = true) {
      current = Math.max(0, Math.min(index, steps.length - 1));
      steps.forEach((step, i) => { step.hidden = i !== current; });
      if (back) back.hidden = current === 0;
      if (next) next.hidden = current === steps.length - 1;
      if (submit) submit.hidden = current !== steps.length - 1;
      const progress = panel ? $$('[data-progress-step]', panel) : [];
      progress.forEach((item, i) => {
        item.classList.toggle("is-current", i === current);
        item.classList.toggle("is-complete", i < current);
        item.setAttribute("aria-current", i === current ? "step" : "false");
      });
      const status = panel ? $('[data-step-status]', panel) : null;
      if (status) status.textContent = `Шаг ${current + 1} из ${steps.length}`;
      if (error) error.textContent = "";
      refreshConditionalFields(form);
      updateSummary();
      wizardInstances.set(form, { showStep, getCurrent: () => current });
      if (focus) { const legend = $("legend", steps[current]); legend?.focus({ preventScroll: true }); }
    }
    function validateStep() {
      const required = $$('input,select,textarea', steps[current]).filter(control => control.required && !control.closest("[hidden]"));
      const invalid = required.find(control => !control.checkValidity());
      if (invalid) { error.textContent = invalid.validationMessage || "Проверьте обязательное поле."; invalid.reportValidity(); invalid.focus(); return false; }
      if (current === steps.length - 1 && !validateContact(form)) { error.textContent = "Укажите контакт в формате выбранного канала."; $('input[name="contact"]', form)?.reportValidity(); return false; }
      return true;
    }
    next?.addEventListener("click", () => {
      if (!validateStep()) return;
      if (current === 0) emit("form_start", { form: formId });
      showStep(current + 1);
    });
    back?.addEventListener("click", () => showStep(current - 1));
    $$('[data-edit-step]', form).forEach(button => button.addEventListener("click", () => showStep(Number(button.dataset.editStep))));
    form.addEventListener("change", () => { refreshConditionalFields(form); updateSummary(); });
    form.addEventListener("input", updateSummary);
    form.addEventListener("submit", event => {
      event.preventDefault();
      if (!validateStep()) return;
      showDemoResult(form, formId);
    });
    showStep(0, false);
  }

  function showDemoResult(form, formId) {
    if (form.dataset.completed === "true") return;
    form.dataset.completed = "true";
    const result = $('[data-form-result]', form);
    if (result) { result.hidden = false; result.scrollIntoView({ behavior: "smooth", block: "center" }); }
    const submit = $('[data-form-submit]', form);
    if (submit) { submit.disabled = true; submit.textContent = "Демонстрационный результат показан"; }
    emitValidatedLead(form, formId);
    emit("form_demo_complete", { form: formId });
  }

  function initFinalQuestion() {
    const form = $("#final-question-form");
    if (!form) return;
    const { question, channel, contact } = form.elements;
    const submit = $('button[type="submit"]', form);
    const result = $(".final-question-result", form);
    const contactOptions = {
      whatsapp: ["tel", "Номер WhatsApp с кодом страны"],
      telegram: ["text", "@username или номер Telegram"],
      viber: ["tel", "Номер Viber с кодом страны"],
      phone: ["tel", "Номер телефона с кодом страны"],
      email: ["email", "name@example.com"]
    };
    const reportError = (control, message = "") => {
      const notice = $(".final-question-error", control.closest(".final-question-field"));
      notice.textContent = message;
      notice.hidden = !message;
      control.setAttribute("aria-invalid", String(Boolean(message)));
    };
    const updateContact = () => {
      const [type, placeholder] = contactOptions[channel.value] || ["text", "Сначала выберите способ связи"];
      contact.type = type;
      contact.inputMode = type;
      contact.placeholder = placeholder;
      contact.setCustomValidity("");
    };
    [question, channel, contact].forEach(control => {
      control.addEventListener("input", () => {
        control.setCustomValidity("");
        reportError(control);
      });
    });
    channel.addEventListener("change", () => {
      updateContact();
      reportError(channel);
      reportError(contact);
    });
    form.addEventListener("input", () => { result.hidden = true; });
    form.addEventListener("submit", event => {
      event.preventDefault();
      result.hidden = true;
      const errors = [
        [question, question.value.trim() ? "" : "Опишите ваш вопрос или ситуацию."],
        [channel, channel.value ? "" : "Выберите удобный способ связи."],
        [contact, !contact.value.trim() ? "Укажите контакт для ответа."
          : !validateContact(form) ? "Проверьте формат контакта для выбранного канала." : ""]
      ];
      errors.forEach(([control, message]) => reportError(control, message));
      const firstError = errors.find(([, message]) => message);
      if (firstError) {
        firstError[0].focus();
        return;
      }
      emitValidatedLead(form, form.dataset.formId);
      result.hidden = false;
    });
    updateContact();
    submit.disabled = false;
  }

  function initArticleConsultation() {
    const section = $(`[data-article-consultation]`);
    if (!section) return;
    const checkboxes = $$(`[data-article-topic]`, section);
    const topicSelect = $(`[data-article-topic-select]`, section);
    const openButton = $(`[data-article-consult-open]`, section);
    const panel = $(`[data-article-consult-panel]`, section);
    const heading = $(`#article-consult-form-title`, section);
    const closeButton = $(`[data-article-consult-close]`, section);
    const form = $(`[data-article-consult-form]`, section);
    const selectedPanel = $(`[data-article-consult-selected]`, section);
    const emptySelection = $(`[data-article-consult-empty]`, section);
    const selectedChips = $$(`[data-selected-topic]`, section);
    if (!checkboxes.length || !topicSelect || !selectedPanel || !openButton || !panel || !form) return;
    const error = $(`[data-form-error]`, form);

    const topicOptions = Array.from(topicSelect.options).slice(1);
    const topicIds = new Set(checkboxes.map(input => input.value));
    const selectionKey = "bineli-f06-topic-ids";
    const selected = new Set(checkboxes.filter(input => input.checked).map(input => input.value));
    const updateSelection = () => {
      checkboxes.forEach(input => {
        input.checked = selected.has(input.value);
        const card = input.closest(`[data-article-topic-card]`);
        if (card) card.dataset.selected = String(input.checked);
      });
      selectedChips.forEach(chip => { chip.hidden = !selected.has(chip.dataset.selectedTopic); });
      if (emptySelection) emptySelection.hidden = selected.size > 0;
      topicSelect.value = ``;
      topicOptions.forEach(option => {
        if (selected.has(option.value)) option.remove();
        else topicSelect.append(option);
      });
    };
    const restoreSelection = () => {
      try {
        const saved = JSON.parse(session.get(selectionKey, "null"));
        if (Array.isArray(saved)) {
          selected.clear();
          saved.filter(id => topicIds.has(id)).forEach(id => selected.add(id));
        }
      } catch { /* Ignore invalid saved selections. */ }
      updateSelection();
    };
    const saveSelection = () => {
      session.set(selectionKey, JSON.stringify(Array.from(selected)));
      if (error) error.textContent = ``;
      updateSelection();
    };
    checkboxes.forEach(input => input.addEventListener(`change`, () => {
      if (input.checked) selected.add(input.value);
      else selected.delete(input.value);
      saveSelection();
    }));
    topicSelect.addEventListener(`change`, () => {
      if (!topicIds.has(topicSelect.value)) return;
      selected.add(topicSelect.value);
      saveSelection();
    });
    selectedPanel.addEventListener(`click`, event => {
      const remove = event.target.closest(`[data-article-topic-remove]`);
      if (!remove) return;
      selected.delete(remove.dataset.articleTopicRemove);
      saveSelection();
      topicSelect.focus();
    });
    openButton.addEventListener(`click`, () => {
      captureLeadIntent(openButton, `F06`, { topic: `consultation-by-articles` });
      panel.hidden = false;
      openButton.setAttribute(`aria-expanded`, `true`);
      recordTouchpoint({ type: `form_open`, form_id: `F06`, cta_id: openButton.dataset.instanceId || "" });
      emit(`form_open`, { form: `F06`, source: `article-topics`, attribution: leadMetadata(form, `F06`) });
      requestAnimationFrame(() => {
        panel.scrollIntoView({ behavior: `smooth`, block: `start` });
        heading?.focus({ preventScroll: true });
      });
    });
    const closePanel = () => {
      panel.hidden = true;
      openButton.setAttribute(`aria-expanded`, `false`);
      openButton.focus();
    };
    closeButton?.addEventListener(`click`, closePanel);
    document.addEventListener(`keydown`, event => {
      if (event.key === `Escape` && !panel.hidden && section.contains(event.target)) closePanel();
    });
    configureContact(form);
    form.addEventListener(`input`, () => { if (error) error.textContent = ``; });
    form.addEventListener(`submit`, event => {
      event.preventDefault();
      const required = $$(`input,select,textarea`, form).filter(control => control.required);
      const invalid = required.find(control => !control.checkValidity());
      if (invalid) {
        if (error) error.textContent = invalid.validationMessage || `Проверьте обязательное поле.`;
        invalid.reportValidity();
        invalid.focus();
        return;
      }
      if (!validateContact(form)) {
        if (error) error.textContent = `Укажите контакт в формате выбранного канала.`;
        $(`input[name="contact"]`, form)?.reportValidity();
        return;
      }
      showDemoResult(form, `F06`);
    });
    window.addEventListener("pageshow", restoreSelection);
    restoreSelection();
  }

  function initF02ArticleContext() {
    const section = $(`#check-form`);
    const form = $(`#f02-form`, section || document);
    const contextNode = $(`[data-f02-article-context]`, section || document);
    if (!form || !contextNode) return;
    let contexts = {};
    try { contexts = JSON.parse(contextNode.textContent || `{}`); } catch { return; }
    const source = params.get(`source`);
    const topic = params.get(`topic`);
    const context = contexts[source];
    if (!context || context.topic !== topic) return;

    const contextBox = $(`[data-f02-source-context]`, section);
    const topicLabel = $(`[data-f02-source-topic]`, section);
    const sourceTitle = $(`[data-f02-source-title]`, section);
    const question = $(`textarea[name="question"]`, form);
    const sourcePage = form.elements.namedItem(`source_page`);
    const sourceArticle = form.elements.namedItem(`source_article`);
    const sourceTopic = form.elements.namedItem(`source_topic`);
    if (topicLabel) topicLabel.textContent = context.topic_label;
    if (sourceTitle) sourceTitle.textContent = context.title;
    if (question) question.value = context.question;
    if (sourcePage) sourcePage.value = context.page;
    if (sourceArticle) sourceArticle.value = source;
    if (sourceTopic) sourceTopic.value = topic;
    if (contextBox) contextBox.hidden = false;
  }

  function initHomeRequest(form) {
    const channel = $('select[name="channel"]', form);
    const contact = $('input[name="contact"]', form);
    const contactLabel = $('[data-home-contact-label]', form);
    const contactHint = $('[data-home-contact-hint]', form);
    const error = $('[data-home-request-error]', form);
    const result = $('[data-home-request-result]', form);
    const submit = $('button[type="submit"]', form);
    if (!channel || !contact) return;

    const copy = {
      whatsapp: { type: "tel", inputMode: "tel", label: "Номер WhatsApp", placeholder: "+код страны …", hint: "Укажите номер, по которому удобно ответить в WhatsApp." },
      telegram: { type: "text", inputMode: "text", label: "Имя пользователя или номер Telegram", placeholder: "@username", hint: "Укажите имя пользователя или номер для Telegram." },
      phone: { type: "tel", inputMode: "tel", label: "Номер телефона", placeholder: "+код страны …", hint: "Укажите номер телефона с кодом страны." },
      email: { type: "email", inputMode: "email", label: "Адрес электронной почты", placeholder: "name@example.com", hint: "Укажите адрес, на который удобно получить ответ." }
    };
    function clearError() {
      if (error) error.textContent = "";
      [channel, contact].forEach(field => field.setAttribute("aria-invalid", "false"));
      contact.setCustomValidity("");
    }
    function updateContactField() {
      const option = copy[channel.value];
      clearError();
      if (!option) {
        contact.disabled = true;
        contact.type = "text"; contact.inputMode = "text";
        contact.placeholder = "Сначала выберите канал связи";
        if (contactLabel) contactLabel.firstChild.textContent = "Контакт для ответа ";
        if (contactHint) contactHint.textContent = "Выберите канал связи, чтобы увидеть формат контакта.";
        contact.setAttribute("aria-label", "Контакт для ответа");
        return;
      }
      contact.disabled = false;
      contact.type = option.type; contact.inputMode = option.inputMode;
      contact.placeholder = option.placeholder;
      if (contactLabel) contactLabel.firstChild.textContent = option.label + " ";
      if (contactHint) contactHint.textContent = option.hint;
      contact.setAttribute("aria-label", option.label);
    }
    function showError(message, field) {
      clearError();
      if (error) error.textContent = message;
      field?.setAttribute("aria-invalid", "true");
      field?.focus();
    }
    channel.addEventListener("change", updateContactField);
    channel.addEventListener("input", clearError);
    contact.addEventListener("input", clearError);
    form.addEventListener("submit", event => {
      event.preventDefault();
      if (form.dataset.completed === "true") return;
      if (!channel.value) { showError("Выберите удобный канал связи.", channel); return; }
      const value = contact.value.trim();
      if (!value) { showError("Укажите контакт для ответа.", contact); return; }
      let valid = true;
      if (channel.value === "email") valid = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value);
      else if (["phone", "whatsapp"].includes(channel.value)) valid = /^\+?[0-9][0-9\s().-]{6,}$/.test(value);
      else if (channel.value === "telegram") valid = /^@?[A-Za-z0-9_]{5,32}$/.test(value) || /^\+?[0-9][0-9\s().-]{6,}$/.test(value);
      if (!valid) { showError("Проверьте формат контакта для выбранного канала.", contact); return; }
      form.dataset.completed = "true";
      emitValidatedLead(form, "F05");
      if (result) result.hidden = false;
      if (submit) { submit.disabled = true; submit.setAttribute("aria-disabled", "true"); }
    });
    updateContactField();
  }

  function initIntakeForm(form) {
    const dataNode = $('[data-intake-i18n]', form);
    const translations = dataNode ? JSON.parse(dataNode.textContent) : {};
    const screens = new Map($$('[data-intake-screen]', form).map(screen => [screen.dataset.intakeScreen, screen]));
    const state = {};
    const back = $('[data-intake-back]', form);
    const application = $('#f01-application');
    const progress = $('.intake-progress', form);
    const requestedLanguage = params.get("lang");
    const language = ["ru", "he", "en"].includes(requestedLanguage) ? requestedLanguage : "ru";
    let current = "marriage1";

    function copy(path) {
      return path.split(".").reduce((value, part) => value?.[part], translations[language]) || "";
    }
    function route() {
      return [1, 2].flatMap(number => [
        `marriage${number}`,
        ...(state[`marriage${number}`] === "yes" ? [`marriageEnd${number}`] : []),
        `stay${number}`
      ]);
    }
    function applyLanguage() {
      const panel = form.closest("#plan-form");
      panel.lang = language;
      panel.dir = language === "he" ? "rtl" : "ltr";
      $$('[data-language-current]').forEach(node => { node.textContent = language.toUpperCase(); });
      $$('[data-intake-copy]', panel).forEach(node => { node.textContent = copy(node.dataset.intakeCopy); });
      $$('[data-intake-question]', form).forEach(node => { node.textContent = copy(`questions.${node.dataset.intakeQuestion}`); });
      $$('[data-intake-person]', form).forEach(node => { node.textContent = copy(`people.${node.dataset.intakePerson}`); });
      $$('[data-intake-choice]', form).forEach(button => { button.setAttribute("aria-label", copy(button.dataset.intakeCopy)); });
      if (progress) progress.setAttribute("aria-label", copy("ui.progressLabel"));
    }
    function refreshChoices() {
      $$('[data-intake-choice]', form).forEach(button => {
        button.setAttribute("aria-pressed", String(state[button.dataset.intakeChoice] === button.value));
      });
    }
    function showScreen(key, focus = true) {
      if (!screens.has(key)) return;
      current = key;
      const flow = route();
      screens.forEach((screen, id) => { screen.hidden = id !== key; });
      const index = Math.max(0, flow.indexOf(key));
      const questions = flow.length;
      if (back) back.hidden = index === 0;
      if (progress) {
        const value = index + 1;
        progress.setAttribute("aria-valuemax", String(Math.max(1, questions)));
        progress.setAttribute("aria-valuenow", String(Math.max(1, value)));
        const fill = $('[data-intake-progress-fill]', form);
        if (fill) fill.style.width = `${(value / questions) * 100}%`;
      }
      const progressText = $('[data-intake-progress-text]', form);
      if (progressText) progressText.textContent = copy("ui.progress").replace("{current}", String(index + 1)).replace("{total}", String(questions));
      refreshChoices();
      if (focus) $("[data-intake-question],h3", screens.get(key))?.focus({ preventScroll: true });
      
    }
    $$('[data-intake-choice]', form).forEach(button => button.addEventListener("click", () => {
      const fieldName = button.dataset.intakeChoice;
      if (fieldName !== current) return;
      state[fieldName] = button.value;
      if (/^marriage[12]$/.test(fieldName) && button.value === "no") {
        delete state[`marriageEnd${fieldName.at(-1)}`];
      }
      const flow = route();
      const following = flow[flow.indexOf(current) + 1];
      if (following) {
        showScreen(following);
        return;
      }
      if (!application) return;
      form.hidden = true;
      application.hidden = false;
      application.scrollIntoView({ block: "start" });
      $("h3", application)?.focus({ preventScroll: true });
    }));
    back?.addEventListener("click", () => {
      const flow = route();
      showScreen(flow[Math.max(0, flow.indexOf(current) - 1)]);
    });
    applyLanguage();
    showScreen("marriage1", false);
  }

  $$('[data-intake-form]').forEach(initIntakeForm);
  $$('[data-home-request]').forEach(initHomeRequest);
  const homeRequestPanel = $("#home-request");
  const homeRequestTriggers = $$('[data-home-request-trigger]');
  const homeRequestTitle = $("#home-request-title");
  const homeRequestFirstField = $("#home-request-name");
  let lastHomeRequestTrigger = null;
  homeRequestTriggers.forEach(trigger => trigger.addEventListener("click", () => {
    if (!homeRequestPanel) return;
    lastHomeRequestTrigger = trigger;
    if (!homeRequestPanel.hidden) {
      homeRequestPanel.scrollIntoView({ behavior: "smooth", block: "center" });
      homeRequestFirstField?.focus({ preventScroll: true });
      return;
    }
    captureLeadIntent(trigger, "F05", { topic: trigger.dataset.homeRequestTrigger || "short-request" });
    homeRequestPanel.hidden = false;
    homeRequestTriggers.forEach(item => item.setAttribute("aria-expanded", "true"));
    recordTouchpoint({ type: "form_open", form_id: "F05", cta_id: trigger.dataset.instanceId || trigger.dataset.homeRequestTrigger || "" });
    emit("lead_magnet_open", { form: "F05", source: trigger.dataset.homeRequestTrigger, attribution: leadMetadata($('[data-form-id="F05"]'), "F05") });
    homeRequestPanel.scrollIntoView({ behavior: "smooth", block: "center" });
    homeRequestTitle?.focus({ preventScroll: true });
  }));
  if (location.hash === "#home-request" && homeRequestPanel) {
    if (activeLeadIntent?.form_id !== "F05") captureLeadIntent(null, "F05", { topic: "short-request" });
    homeRequestPanel.hidden = false;
    homeRequestTriggers.forEach(item => item.setAttribute("aria-expanded", "true"));
    recordTouchpoint({ type: "form_open", form_id: "F05", cta_id: activeLeadIntent?.cta_id || "direct-link" });
    emit("lead_magnet_open", { form: "F05", source: "direct-link", attribution: leadMetadata($('[data-form-id="F05"]'), "F05") });
    requestAnimationFrame(() => homeRequestPanel.scrollIntoView({ behavior: "smooth", block: "center" }));
  }
  const closeHomeRequest = () => {
    if (!homeRequestPanel) return;
    homeRequestPanel.hidden = true;
    homeRequestTriggers.forEach(item => item.setAttribute("aria-expanded", "false"));
    (lastHomeRequestTrigger || homeRequestTriggers[0])?.focus();
  };
  $$('[data-home-request-close]').forEach(button => button.addEventListener("click", closeHomeRequest));
  const weddingContactsToggle = $('[data-wedding-contacts-toggle]');
  const weddingContacts = $("#wedding-planning-contacts");
  if (weddingContactsToggle && weddingContacts) {
    weddingContactsToggle.addEventListener("click", () => {
      const opening = weddingContacts.hidden;
      weddingContacts.hidden = !opening;
      weddingContactsToggle.setAttribute("aria-expanded", String(opening));
    });
  }
  document.addEventListener("keydown", event => {
    if (event.key === "Escape" && homeRequestPanel && !homeRequestPanel.hidden) closeHomeRequest();
  });
  initF02ArticleContext();
  $$('form[data-form-id="F04"]').filter(form => !form.closest("dialog")).forEach(form => emitFormOpen("F04", form));
  $$('[data-wizard]').forEach(initWizard);
  $$('[data-single-form]').forEach(form => {
    configureContact(form);
    form.addEventListener("submit", event => {
      event.preventDefault();
      const error = $('[data-form-error]', form);
      const required = $$('input,select,textarea', form).filter(control => control.required && !control.closest("[hidden]"));
      const invalid = required.find(control => !control.checkValidity());
      if (invalid) { error.textContent = invalid.validationMessage || "Проверьте обязательное поле."; invalid.reportValidity(); invalid.focus(); return; }
      if (!validateContact(form)) { error.textContent = "Укажите контакт в формате выбранного канала."; $('input[name="contact"]', form)?.reportValidity(); return; }
      const formId = form.dataset.formId || "F04";
      if (formId === "F04" && form.closest("dialog")) {
        const dialog = form.closest("dialog");
        const topic = $('[name="topic"]', form)?.value || "Общий вопрос";
        $('[data-dialog-topic]', dialog)?.replaceChildren(document.createTextNode(`Тема: ${topic}`));
      }
      showDemoResult(form, formId);
    });
  });
  initFinalQuestion();
  initArticleConsultation();
  $$('[data-marriage1], [data-marriage2]').forEach(control => control.addEventListener("change", () => refreshConditionalFields(control.form)));
  $$('[data-form-id="F01"] [name^="marriage"], [data-form-id="F01"] [name^="citizenship"], [data-form-id="F01"] [name^="residence"]').forEach(control => control.addEventListener("change", () => refreshConditionalFields(control.form)));

  const widget = $(".contact-widget");
  const widgetToggle = $('[data-contact-toggle]');
  const widgetMenu = $("#contact-widget-menu");
  function closeWidget(returnFocus = false) {
    if (!widgetMenu || !widgetToggle) return;
    widgetMenu.hidden = true; widgetToggle.setAttribute("aria-expanded", "false");
    if (returnFocus) widgetToggle.focus();
  }
  widgetToggle?.addEventListener("click", () => {
    const open = widgetToggle.getAttribute("aria-expanded") !== "true";
    widgetToggle.setAttribute("aria-expanded", String(open));
    widgetMenu.hidden = !open;
    if (open) $("a,button", widgetMenu)?.focus();
  });
  document.addEventListener("click", event => { if (widget && !widget.contains(event.target)) closeWidget(); });
  document.addEventListener("keydown", event => {
    if (event.key === "Escape" && widgetToggle?.getAttribute("aria-expanded") === "true") { closeWidget(true); }
  });

  const contactDialog = $("#contact-dialog");
  let dialogOpener = null;
  function openF04(opener, topic = "Общий вопрос") {
    if (!contactDialog) return;
    dialogOpener = opener;
    const form = $('[data-form-id="F04"]', contactDialog);
    captureLeadIntent(opener, "F04", { topic, source_topic: params.get("topic") || topic });
    const topicField = $('[name="topic"]', form);
    if (topicField) topicField.value = topic;
    const topicLabel = $('[data-dialog-topic]', contactDialog);
    if (topicLabel) topicLabel.textContent = `Тема: ${topic}`;
    contactDialog.showModal();
    setTimeout(() => $('textarea,select,input', contactDialog)?.focus(), 0);
    emit("form_open", { form: "F04", topic, attribution: leadMetadata(form, "F04") });
  }
  $$('[data-open-f04]').forEach(control => control.addEventListener("click", event => {
    if (!contactDialog) return;
    if (control.matches("a")) event.preventDefault();
    closeWidget(); openF04(control, control.dataset.topic || "Общий вопрос");
  }));
  $$('[data-dialog-close]').forEach(button => button.addEventListener("click", () => contactDialog?.close()));
  contactDialog?.addEventListener("close", () => { dialogOpener?.focus?.(); dialogOpener = null; });
  contactDialog?.addEventListener("cancel", event => { event.preventDefault(); contactDialog.close(); });
  contactDialog?.addEventListener("click", event => { if (event.target === contactDialog) contactDialog.close(); });

  const blogCards = $$('[data-card]');
  const blogSearch = $('[data-search]');
  const blogFilter = $('[data-filter]');
  const blogEmpty = $(".empty-state");
  const blogCount = $('[data-count]');
  function filterBlog() {
    if (!blogCards.length) return;
    const query = (blogSearch?.value || "").trim().toLocaleLowerCase("ru");
    const category = blogFilter?.value || "";
    let count = 0;
    blogCards.forEach(card => {
      const matches = (!query || (card.dataset.search + " " + card.textContent).toLocaleLowerCase("ru").includes(query)) && (!category || card.dataset.category === category);
      card.hidden = !matches; if (matches) count++;
    });
    if (blogEmpty) blogEmpty.hidden = count !== 0;
    if (blogCount) blogCount.textContent = count ? `Показаны материалы: ${count}` : "Материалы не найдены";
  }
  blogSearch?.addEventListener("input", filterBlog); blogFilter?.addEventListener("change", filterBlog); filterBlog();
  $('[data-reset]')?.addEventListener("click", () => { if (blogSearch) blogSearch.value = ""; if (blogFilter) blogFilter.value = ""; filterBlog(); blogSearch?.focus(); });

  const featuredCarousel = $('[data-blog-carousel]');
  if (featuredCarousel) {
    const viewport = $('[data-blog-carousel-viewport]', featuredCarousel);
    const slides = $$('[data-blog-slide]', featuredCarousel);
    const previous = $('[data-blog-carousel-prev]', featuredCarousel);
    const next = $('[data-blog-carousel-next]', featuredCarousel);
    const status = $('[data-blog-carousel-status]', featuredCarousel);
    const pagination = $('[data-blog-carousel-dots]', featuredCarousel);
    let pageStarts = [];
    const stepSize = () => {
      const first = slides[0];
      if (!first) return viewport.clientWidth;
      const track = first.parentElement;
      const gap = Number.parseFloat(getComputedStyle(track).gap) || 0;
      return first.getBoundingClientRect().width + gap;
    };
    const renderPagination = () => {
      if (!pagination) return;
      const perPage = Math.max(1, Math.round((viewport.clientWidth + (Number.parseFloat(getComputedStyle(slides[0]?.parentElement).gap) || 0)) / stepSize()));
      pageStarts = [];
      const lastStart = Math.max(0, slides.length - perPage);
      for (let index = 0; index <= lastStart; index += perPage) pageStarts.push(index);
      if (!pageStarts.length) pageStarts.push(0);
      if (pageStarts.length && pageStarts[pageStarts.length - 1] < lastStart) pageStarts.push(lastStart);
      pagination.innerHTML = pageStarts.map((start, page) => `<button type="button" data-blog-page="${page}" aria-label="Показать статьи ${start + 1}–${Math.min(start + perPage, slides.length)}"${page === 0 ? ' aria-current="page"' : ""}><span class="sr-only">Страница ${page + 1}</span></button>`).join("");
    };
    const updateCarousel = () => {
      const maxScroll = Math.max(0, viewport.scrollWidth - viewport.clientWidth);
      previous.disabled = viewport.scrollLeft <= 2;
      next.disabled = viewport.scrollLeft >= maxScroll - 2;
      const viewportRect = viewport.getBoundingClientRect();
      const visible = slides.map((slide, index) => ({
        index,
        rect: slide.getBoundingClientRect()
      })).filter(item => item.rect.right > viewportRect.left + 2 && item.rect.left < viewportRect.right - 2);
      if (visible.length) {
        const first = visible[0].index + 1;
        const last = visible[visible.length - 1].index + 1;
        status.textContent = `${first}${last > first ? `–${last}` : ""} из ${slides.length} статей`;
      }
      if (pagination && pageStarts.length) {
        const currentSlide = viewport.scrollLeft / stepSize();
        const activePage = pageStarts.reduce((best, start, index) => Math.abs(start - currentSlide) < Math.abs(pageStarts[best] - currentSlide) ? index : best, 0);
        $$('[data-blog-page]', pagination).forEach((button, index) => {
          if (index === activePage) button.setAttribute("aria-current", "page");
          else button.removeAttribute("aria-current");
        });
      }
    };
    pagination?.addEventListener("click", event => {
      const button = event.target.closest("[data-blog-page]");
      if (!button) return;
      const start = pageStarts[Number(button.dataset.blogPage)];
      if (Number.isInteger(start)) viewport.scrollTo({ left: start * stepSize(), behavior: "smooth" });
    });
    previous.addEventListener("click", () => viewport.scrollBy({ left: -stepSize(), behavior: "smooth" }));
    next.addEventListener("click", () => viewport.scrollBy({ left: stepSize(), behavior: "smooth" }));
    viewport.addEventListener("scroll", () => window.requestAnimationFrame(updateCarousel), { passive: true });
    window.addEventListener("resize", () => { renderPagination(); updateCarousel(); });
    renderPagination();
    updateCarousel();
  }

  $('[data-print]')?.addEventListener("click", () => window.print());

  const viewport = window.visualViewport;
  function fitContactWidget() {
    if (!widget || !viewport || window.innerWidth > 680) return;
    widget.hidden = viewport.height < window.innerHeight - 150;
  }
  viewport?.addEventListener("resize", fitContactWidget); window.addEventListener("resize", fitContactWidget); fitContactWidget();
})();
