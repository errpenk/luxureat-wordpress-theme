(() => {
  const lang = document.documentElement.lang?.startsWith("zh") ? "zh" : "en";
  const form = document.querySelector("[data-contact-form]");
  if (!form) return;

  const text = lang === "zh" ? {
    required: "请填写所有必填信息。",
    nameFirst: "请先填写姓名，再检查下方标出的必填项。",
    network: "网络连接中断，暂时无法确认是否发送成功。请保留填写内容，检查网络后再试。",
    invalidEmail: "请输入有效的电子邮箱。",
    contactRequired: "请填写电子邮箱或电话/微信其中一种。",
    sending: "正在发送…",
    send: "发送信息",
    success: "信息已发送，我们会尽快与您联系。",
    failed: "暂时无法发送，请稍后再试。",
    opening: "正在打开您的邮件应用…",
    labels: ["Nome", "Azienda", "Prodotto / Settore", "Telefono / WeChat", "E-mail", "Messaggio"],
    notProvided: "Non fornito",
  } : {
    required: "Please complete all required fields.",
    nameFirst: "Enter your name first, then check the other highlighted fields.",
    network: "The connection dropped. We couldn’t confirm whether your message went through. Keep your details here and check your connection before trying again.",
    invalidEmail: "Please enter a valid email address.",
    contactRequired: "Please provide either an email address or a phone / WeChat contact.",
    sending: "Sending…",
    send: "Send Message",
    success: "Your message has been sent. We will be in touch soon.",
    failed: "Your message could not be sent. Please try again later.",
    opening: "Opening your email app…",
    labels: ["Nome", "Azienda", "Prodotto / Settore", "Telefono / WeChat", "E-mail", "Messaggio"],
    notProvided: "Non fornito",
  };
  const feedback = form.querySelector("[data-contact-feedback]");
  const submit = form.querySelector('[type="submit"]');
  const submitLabel = submit.textContent;
  const field = (name) => form.elements.namedItem(name);
  const isQuoteForm = form.classList.contains("lux-quote-form");
  const formId = isQuoteForm ? "b2b_quote" : "contact";
  const prefix = isQuoteForm ? "quote" : "contact";
  const track = (eventName, params = {}) => {
    try {
      window.luxTrack?.(eventName, {form_id: formId, inquiry_form: formId, page_language: lang, ...params});
    } catch { /* A blocked analytics tag must never affect the form. */ }
  };
  const sourceContext = () => {
    try { return window.luxInquiryContext?.() || {}; }
    catch { return {}; }
  };
  let started = false;
  const start = (event) => {
    if (started || !event.isTrusted || !event.target.name || event.target.name === "website") return;
    started = true;
    track(prefix + "_start", sourceContext());
  };
  form.addEventListener("input", start);
  form.addEventListener("change", start);
  if (field("product_industry")) {
    const product = new URLSearchParams(location.hash.slice(1)).get("product") || (isQuoteForm ? new URLSearchParams(location.search).get("product") : "");
    if (product) field("product_industry").value = product.slice(0, 120);
    if (product) document.getElementById(isQuoteForm ? "inquiry" : "brand-consultation")?.scrollIntoView();
  }

  const shake = (node) => {
    if (!node) return;
    node.classList.remove("is-shaking");
    void node.offsetWidth;
    node.classList.add("is-shaking");
  };
  const setFeedback = (message, success = false) => {
    feedback.textContent = message;
    feedback.classList.toggle("is-success", success);
    if (!success && message) shake(feedback);
  };
  const clearError = (name) => {
    const control = field(name);
    const error = form.querySelector(`[data-contact-error="${name}"]`);
    control?.closest(".relative")?.classList.remove("is-invalid");
    if (error) error.hidden = true;
  };
  const showError = (name) => {
    const control = field(name);
    const error = form.querySelector(`[data-contact-error="${name}"]`);
    control?.closest(".relative")?.classList.add("is-invalid");
    if (error) {
      error.hidden = false;
      shake(error);
    }
  };
  const validate = () => {
    let firstInvalid = null;
    const requiredFields = isQuoteForm
      ? ["name", "product_industry", "inquiry_type"]
      : ["name", "inquiry_type", "message"];
    requiredFields.forEach((name) => {
      clearError(name);
      const control = field(name);
      if (!String(control?.value || "").trim()) {
        showError(name);
        firstInvalid ||= control;
      }
    });
    const email = field("email");
    const phone = field("phone");
    clearError("email");
    clearError("phone");
    if (!String(email?.value || "").trim() && !String(phone?.value || "").trim()) {
      showError("email");
      showError("phone");
      firstInvalid ||= phone || email;
    }
    if (email.value && !email.validity.valid) {
      showError("email");
      firstInvalid ||= email;
    }
    if (firstInvalid) {
      const missingContact = !String(email?.value || "").trim() && !String(phone?.value || "").trim();
      setFeedback(firstInvalid === field("name") ? text.nameFirst : missingContact ? text.contactRequired : email === firstInvalid ? text.invalidEmail : text.required);
      firstInvalid.focus();
      return false;
    }
    setFeedback("");
    return true;
  };

  form.querySelectorAll("input, select, textarea").forEach((control) => {
    const clear = () => {
      clearError(control.name);
      if (["email", "phone"].includes(control.name)) {
        clearError("email");
        clearError("phone");
      }
      if (feedback.textContent) setFeedback("");
    };
    control.addEventListener("input", clear);
    control.addEventListener("change", clear);
  });

  // An edited product field must not inherit the original product's SKU.
  const prefilledProduct = field("product_industry")?.value;
  const initialContext = isQuoteForm && prefilledProduct ? window.luxQuoteContext?.() : null;
  form.addEventListener("submit", async (event) => {
    event.preventDefault();
    if (submit.disabled) return;
    const attribution = sourceContext();
    const context = {...attribution, ...(initialContext && field("product_industry")?.value === prefilledProduct ? initialContext : {})};
    const failure = (reason) => track(prefix + "_submit_failure", {...context, failure_reason: reason});
    if (!validate()) { failure("validation"); return; }

    const data = new FormData(form);
    const inquiryLabels = {
      "产品与采购咨询": "Richieste su prodotti e acquisti",
      "经销及渠道合作": "Distribuzione e partnership commerciali",
      "酒店餐饮与专业供应": "Fornitura per hotel, ristorazione e professionisti",
      "自有品牌与私人定制": "Private label e personalizzazione su misura",
      "企业礼赠与项目合作": "Regali aziendali e collaborazioni di progetto",
      "品牌、媒体合作": "Collaborazioni con brand e media",
      "其他": "Altro",
      "Product & Purchasing Enquiries": "Richieste su prodotti e acquisti",
      "Distribution & Channel Partnerships": "Distribuzione e partnership commerciali",
      "Hospitality, Catering & Professional Supply": "Fornitura per hotel, ristorazione e professionisti",
      "Private Label & Bespoke Customisation": "Private label e personalizzazione su misura",
      "Corporate Gifting & Project Partnerships": "Regali aziendali e collaborazioni di progetto",
      "Brand & Media Partnerships": "Collaborazioni con brand e media",
      "Other": "Altro",
    };
    if (isQuoteForm) Object.assign(inquiryLabels, {
      "海外品牌进入中国": "Ingresso di un marchio nel mercato cinese",
      "从中国采购与出口": "Approvvigionamento in Cina per esportazione",
      "Bringing a brand to China": "Ingresso di un marchio nel mercato cinese",
      "Sourcing from China for export": "Approvvigionamento in Cina per esportazione",
    });
    const subject = `${data.get("name")} + ${inquiryLabels[data.get("inquiry_type")]}`;
    const quoteDetails = isQuoteForm ? [
      `Quantità stimata：${data.get("estimated_quantity")}`,
      `Mercato di consegna：${data.get("delivery_market")}`,
      `Data di consegna desiderata：${data.get("target_date") || text.notProvided}`,
    ] : [];
    const body = [
      `${text.labels[0]}：${data.get("name")}`,
      `${text.labels[1]}：${data.get("company") || text.notProvided}`,
      `${text.labels[2]}：${data.get("product_industry") || text.notProvided}`,
      `${text.labels[3]}：${data.get("phone") || text.notProvided}`,
      `${text.labels[4]}：${data.get("email") || text.notProvided}`,
      ...quoteDetails,
      "",
      `${text.labels[5]}：`,
      data.get("message"),
    ].join("\n");
    const config = window.LuxureatContact;

    if (!config?.ajaxUrl || !config?.nonce) {
      failure("email_fallback");
      const recipient = document.querySelector('[data-brand-field="email"]')?.closest('a[href^="mailto:"]')?.href || document.querySelector('a[href^="mailto:"]')?.href;
      if (!recipient) { setFeedback(text.failed); return; }
      setFeedback(text.opening, true);
      window.location.href = `${recipient.split("?")[0]}?subject=${encodeURIComponent(subject)}&body=${encodeURIComponent(body)}`;
      return;
    }

    data.set("action", "luxureat_contact");
    data.set("nonce", config.nonce);
    data.set("lang", lang);
    if (attribution.inquiry_source) {
      for (const key of ["inquiry_source", "inquiry_product", "cta_location", "product_sku", "product_format"]) {
        if (context[key]) data.set(key, context[key]);
      }
    }
    submit.disabled = true;
    submit.textContent = text.sending;
    track(prefix + "_submit", context);
    let result, reason = "network";
    try {
      const response = await fetch(config.ajaxUrl, {
        method: "POST",
        credentials: "same-origin",
        body: data,
      });
      reason = response.ok ? "invalid_response" : response.status === 429 ? "rate_limited" : "http_error";
      result = await response.json();
      if (!response.ok || result?.success !== true) {
        if (response.ok && result?.success === false) reason = "rejected";
        throw new Error(result?.data?.message || text.failed);
      }
    } catch (error) {
      failure(reason);
      setFeedback(reason === "network" ? text.network : error?.message || text.failed);
      return;
    } finally {
      submit.disabled = false;
      submit.textContent = submitLabel;
    }
    track("generate_lead", context);
    started = false;
    form.reset();
    setFeedback(result.data?.message || text.success, true);
  });
})();
