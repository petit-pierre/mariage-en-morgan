const contactForm = document.querySelector(".contact form");
const emailInput = contactForm.querySelector(".email");
const telephoneInput = contactForm.querySelector(".tel");
const messageInput = contactForm.querySelector(".message");
const statusMessage = contactForm.querySelector(".error");
const submitButton = contactForm.querySelector(".send");
const fields = {
  email: emailInput,
  telephone: telephoneInput,
  message: messageInput,
};
const defaultPlaceholders = new Map(
  Object.values(fields).map((field) => [field, field.placeholder])
);

function clearFieldError(field) {
  field.placeholder = defaultPlaceholders.get(field);
  field.setCustomValidity("");
  field.removeAttribute("aria-invalid");
}

function showFieldError(field, message) {
  field.placeholder = message;
  field.setCustomValidity(message);
  field.setAttribute("aria-invalid", "true");
}

function isValidTelephone(telephone) {
  const normalizedTelephone = telephone.replace(/[\s().-]+/g, "");
  return /^(?:0|\+33|0033)[1-9][0-9]{8}$/.test(normalizedTelephone);
}

Object.values(fields).forEach((field) => {
  field.addEventListener("input", () => {
    if (field === emailInput || field === telephoneInput) {
      clearFieldError(emailInput);
      clearFieldError(telephoneInput);
    } else {
      clearFieldError(field);
    }
    statusMessage.textContent = "";
  });
});

contactForm.addEventListener("submit", async (event) => {
  event.preventDefault();
  statusMessage.textContent = "";
  Object.values(fields).forEach(clearFieldError);

  const email = emailInput.value.trim();
  const telephone = telephoneInput.value.trim();
  const message = messageInput.value.trim();
  emailInput.value = email;
  telephoneInput.value = telephone;

  if (!email && !telephone) {
    const validationMessage =
      "Renseignez une adresse e-mail ou un numéro de téléphone.";
    showFieldError(emailInput, validationMessage);
    showFieldError(telephoneInput, validationMessage);
    emailInput.focus();
    emailInput.reportValidity();
    return;
  }

  if (email && !emailInput.checkValidity()) {
    const validationMessage = "Veuillez saisir une adresse e-mail valide.";
    showFieldError(emailInput, validationMessage);
    emailInput.focus();
    emailInput.reportValidity();
    return;
  }

  if (telephone && !isValidTelephone(telephone)) {
    const validationMessage = "Veuillez saisir un numéro de téléphone valide.";
    showFieldError(telephoneInput, validationMessage);
    telephoneInput.focus();
    telephoneInput.reportValidity();
    return;
  }

  if (Array.from(message).length < 10) {
    const validationMessage =
      "Le message doit contenir au moins 10 caractères.";
    showFieldError(messageInput, validationMessage);
    messageInput.focus();
    messageInput.reportValidity();
    return;
  }

  const originalButtonValue = submitButton.value;
  submitButton.disabled = true;
  submitButton.value = "Envoi en cours…";

  try {
    const response = await fetch("./contact.php", {
      method: "POST",
      headers: {
        Accept: "application/json",
        "Content-Type": "application/json",
      },
      body: JSON.stringify({ email, telephone, message }),
    });

    const result = await response.json();
    if (result && response.ok && result.success === true) {
      statusMessage.textContent =
        result.message || "Votre message a été envoyé avec succès.";
      contactForm.reset();
      return;
    }

    const fieldErrors =
      result &&
      result.field_errors &&
      typeof result.field_errors === "object"
        ? result.field_errors
        : {};
    const unmappedErrors = [];
    let firstInvalidField = null;

    Object.entries(fieldErrors).forEach(([fieldName, errorMessage]) => {
      const field = fields[fieldName];
      if (field && typeof errorMessage === "string") {
        showFieldError(field, errorMessage);
        firstInvalidField = firstInvalidField || field;
      } else if (typeof errorMessage === "string") {
        unmappedErrors.push(errorMessage);
      }
    });

    if (firstInvalidField) {
      firstInvalidField.focus();
      firstInvalidField.reportValidity();
    } else {
      const errors =
        result && Array.isArray(result.erreurs)
          ? result.erreurs.filter((error) => typeof error === "string")
          : [];
      if (result && typeof result.erreur === "string") {
        errors.push(result.erreur);
      }
      statusMessage.textContent =
        unmappedErrors.join(" ") ||
        errors.join(" ") ||
        "Impossible d’envoyer votre message.";
    }
  } catch (error) {
    console.error("Contact request failed:", error);
    statusMessage.textContent =
      "Une erreur est survenue pendant l’envoi. Veuillez réessayer.";
  } finally {
    submitButton.disabled = false;
    submitButton.value = originalButtonValue;
  }
});
