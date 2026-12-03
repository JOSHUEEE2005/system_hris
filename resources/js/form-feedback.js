const normalizeFieldName = (name) => name
    .replace(/\[(.*?)\]/g, '.$1')
    .replace(/\[\]$/, '');

const scopeStorageKey = 'hris-form-validation-scope';
const forms = Array.from(document.forms);
forms.forEach((form, index) => {
    const scope = form.id || `form-${index + 1}`;
    form.dataset.validationScope = scope;

    if (form.method.toLowerCase() !== 'get' && !form.querySelector('[name="_validation_scope"]')) {
        const scopeInput = document.createElement('input');
        scopeInput.type = 'hidden';
        scopeInput.name = '_validation_scope';
        scopeInput.value = scope;
        form.append(scopeInput);
    }

    form.addEventListener('submit', () => {
        sessionStorage.setItem(scopeStorageKey, scope);
    });
});

let messageId = 0;

const getMessageTarget = (field) => {
    if (field.type === 'checkbox' || field.type === 'radio') {
        return field.closest('label') || field;
    }

    return field;
};

const getFieldGroup = (field) => {
    if (field.type !== 'radio' || !field.form) return [field];

    return Array.from(field.form.elements)
        .filter((candidate) => candidate instanceof HTMLInputElement
            && candidate.type === 'radio'
            && candidate.name === field.name);
};

const showFieldError = (field, message, source) => {
    if (!(field instanceof HTMLElement) || field.type === 'hidden') return;

    const fieldGroup = getFieldGroup(field);
    field = fieldGroup[0] || field;
    fieldGroup.forEach((groupField) => {
        groupField.classList.add('form-validation-invalid');
        groupField.setAttribute('aria-invalid', 'true');
        groupField.dataset.validationErrorSource = source;
    });

    const leavePaper = field.closest('.leave-paper');
    const messageTarget = leavePaper
        ? field.form.querySelector('.leave-request-options')
        : getMessageTarget(field);
    const currentMessage = field.dataset.validationMessageId
        ? document.getElementById(field.dataset.validationMessageId)
        : null;
    const errorMessage = currentMessage || document.createElement('p');

    if (!currentMessage) {
        messageId += 1;
        errorMessage.id = `form-validation-message-${messageId}`;
        errorMessage.className = 'form-validation-message';
        errorMessage.setAttribute('role', 'alert');
        messageTarget.insertAdjacentElement('afterend', errorMessage);
        field.dataset.validationMessageId = errorMessage.id;

        const describedBy = new Set((field.getAttribute('aria-describedby') || '').split(/\s+/).filter(Boolean));
        describedBy.add(errorMessage.id);
        field.setAttribute('aria-describedby', Array.from(describedBy).join(' '));
    }

    errorMessage.textContent = leavePaper
        ? `${field.getAttribute('aria-label') || field.name}: ${message}`
        : message;

    fieldGroup.forEach((groupField) => {
        const optionLabel = groupField.closest('.leave-paper-option');
        if (optionLabel) optionLabel.classList.add('form-validation-invalid');
    });
};

const clearFieldError = (field) => {
    const fieldGroup = getFieldGroup(field);
    field = fieldGroup[0] || field;
    const message = field.dataset.validationMessageId
        ? document.getElementById(field.dataset.validationMessageId)
        : null;
    message?.remove();

    if (field.dataset.validationMessageId) {
        const describedBy = (field.getAttribute('aria-describedby') || '')
            .split(/\s+/)
            .filter((id) => id && id !== field.dataset.validationMessageId);
        if (describedBy.length) {
            field.setAttribute('aria-describedby', describedBy.join(' '));
        } else {
            field.removeAttribute('aria-describedby');
        }
    }

    delete field.dataset.validationMessageId;
    fieldGroup.forEach((groupField) => {
        delete groupField.dataset.validationErrorSource;
        groupField.classList.remove('form-validation-invalid');
        groupField.removeAttribute('aria-invalid');
        const optionLabel = groupField.closest('.leave-paper-option');
        if (optionLabel) optionLabel.classList.remove('form-validation-invalid');
    });
};

forms.forEach((form) => {
    form.addEventListener('invalid', (event) => {
        const field = event.target;
        if (field instanceof HTMLElement) {
            showFieldError(field, field.validationMessage, 'native');
        }
    }, true);

    const clearOrUpdateError = (event) => {
        const field = event.target;
        if (!(field instanceof HTMLInputElement || field instanceof HTMLSelectElement || field instanceof HTMLTextAreaElement)) return;
        const feedbackField = getFieldGroup(field)[0] || field;
        if (!feedbackField.dataset.validationMessageId) return;

        if (feedbackField.validity.valid) {
            clearFieldError(feedbackField);
        } else if (feedbackField.dataset.validationErrorSource === 'native') {
            showFieldError(feedbackField, feedbackField.validationMessage, 'native');
        } else {
            clearFieldError(feedbackField);
        }
    };

    form.addEventListener('input', clearOrUpdateError);
    form.addEventListener('change', clearOrUpdateError);
});

const validationErrorsElement = document.getElementById('form-validation-errors');
const validationErrors = validationErrorsElement
    ? JSON.parse(validationErrorsElement.textContent || '{}')
    : {};
const hasValidationErrors = Object.keys(validationErrors).length > 0;
const storedScope = sessionStorage.getItem(scopeStorageKey);
const postForms = forms.filter((form) => form.method.toLowerCase() !== 'get');
const validationScope = document.body.dataset.validationScope
    || storedScope
    || (postForms.length === 1 ? postForms[0].dataset.validationScope : '');

if (!hasValidationErrors) sessionStorage.removeItem(scopeStorageKey);
if (hasValidationErrors && validationScope) {
    const form = forms.find((candidate) => candidate.dataset.validationScope === validationScope);

    if (form) {
        const fields = Array.from(form.elements).filter((field) => field.name && field.name !== '_validation_scope');
        const unmappedErrors = [];

        Object.entries(validationErrors).forEach(([name, messages]) => {
            const normalizedName = normalizeFieldName(name);
            const matchingFields = fields.filter((field) => {
                const normalizedFieldName = normalizeFieldName(field.name);
                return normalizedFieldName === normalizedName
                    || normalizedName.startsWith(`${normalizedFieldName}.`);
            });

            if (matchingFields.length) {
                showFieldError(matchingFields[0], messages.join(' '), 'server');
            } else {
                unmappedErrors.push(...messages);
            }
        });

        if (unmappedErrors.length) {
            const summary = document.createElement('div');
            summary.className = 'form-validation-summary';
            summary.setAttribute('role', 'alert');
            summary.textContent = `This submission was not accepted: ${unmappedErrors.join(' ')}`;
            form.prepend(summary);

            const clearSummary = () => summary.remove();
            form.addEventListener('input', clearSummary, { once: true });
            form.addEventListener('change', clearSummary, { once: true });
        }
    }
    sessionStorage.removeItem(scopeStorageKey);
}
