import './bootstrap';
import './form-feedback';

const adminSidebar = document.querySelector('.sa-side');

if (adminSidebar instanceof HTMLElement) {
    const expandedKey = 'sa-nav-expanded';
    const isMobileNavigation = () => window.matchMedia('(max-width: 800px)').matches;
    let navigating = false;

    adminSidebar.addEventListener('pointerleave', () => {
        if (navigating) return;

        sessionStorage.removeItem(expandedKey);
        document.documentElement.classList.remove('sa-nav-expanded');
    });

    adminSidebar.querySelectorAll('a[href]').forEach((link) => {
        link.addEventListener('click', (event) => {
            if (
                isMobileNavigation()
                || link.target === '_blank'
                || link.hasAttribute('download')
                || event.button !== 0
                || event.metaKey
                || event.ctrlKey
                || event.shiftKey
                || event.altKey
            ) {
                return;
            }

            navigating = true;
            sessionStorage.setItem(expandedKey, '1');
        });
    });
}

const themeToggle = document.querySelector('.theme-toggle');

if (themeToggle instanceof HTMLButtonElement) {
    const updateThemeToggle = () => {
        const isDark = document.documentElement.dataset.theme === 'dark';
        const action = isDark ? 'light' : 'dark';

        themeToggle.setAttribute('aria-label', `Switch to ${action} mode`);
        themeToggle.setAttribute('title', `Switch to ${action} mode`);
        themeToggle.setAttribute('aria-pressed', String(isDark));
    };

    updateThemeToggle();

    themeToggle.addEventListener('click', () => {
        const nextTheme = document.documentElement.dataset.theme === 'dark' ? 'light' : 'dark';

        document.documentElement.dataset.theme = nextTheme;
        localStorage.setItem('gpcci-theme', nextTheme);
        updateThemeToggle();
    });
}

const contractModal = document.getElementById('contract-modal');
const contractModalPanel = contractModal?.querySelector('.contract-modal-panel');
const personalContractsModal = document.getElementById('personal-contracts-modal');
const personalContractsTitle = document.getElementById('personal-contracts-title');
const personalContractsDescription = document.getElementById('personal-contracts-description');
const personalContractsList = document.getElementById('personal-contracts-list');
const personalContractsSummary = document.getElementById('personal-contracts-summary');
const personalContractsSearch = document.getElementById('personal-contracts-search');
const contractDetailsModal = document.getElementById('contract-details-modal');
const contractDetailsTitle = document.getElementById('contract-details-title');
const contractDetailsDescription = document.getElementById('contract-details-description');
const contractDetailsRecipientSlot = document.getElementById('contract-details-recipient-slot');
const contractDetailsActionsSlot = document.getElementById('contract-details-actions-slot');
const contractDetailsPreview = contractDetailsModal?.querySelector('[data-contract-details-preview]');
const contractDetailsPreviewUnavailable = contractDetailsModal?.querySelector('[data-contract-details-preview-unavailable]');
const contractDetailsPreviewLink = contractDetailsModal?.querySelector('[data-contract-details-preview-link]');
const contractOpenButton = document.getElementById('open-contract-modal');
const contractForm = document.querySelector('#contract-modal form.contract-form');
const contractDeleteForm = document.getElementById('contract-delete-form');
const contractDeleteButton = document.getElementById('contract-delete-button');
const contractTitleInput = document.getElementById('contract-title');
const contractFileInput = document.getElementById('contract-file');
const contractFileLabel = document.getElementById('contract-file-label');
const contractFileHelp = document.getElementById('contract-file-help');
const contractCurrentFile = document.getElementById('contract-current-file');
const contractCurrentFilename = document.getElementById('contract-current-filename');
const contractSourceInput = document.getElementById('contract-source');
const contractDocumentModeInputs = [...document.querySelectorAll('input[name="contract_document_mode"]')];
const contractUploadPanel = document.getElementById('contract-upload-panel');
const contractEditorPanel = document.getElementById('contract-editor-panel');
const contractEditor = document.getElementById('contract-editor');
const contractContentHtml = document.getElementById('contract-content-html');
const contractEditorBlock = document.getElementById('contract-editor-block');
const contractTableRows = document.getElementById('contract-table-rows');
const contractTableColumns = document.getElementById('contract-table-columns');
const contractPlaceholder = document.getElementById('contract-placeholder');
const contractSubmitButton = document.getElementById('contract-submit-button');
const contractMethodInput = document.getElementById('contract-method');
const contractRecordId = document.getElementById('contract-record-id');
const contractModalTitle = document.getElementById('contract-modal-title');
const contractModalDescription = document.getElementById('contract-modal-description');
const contractEditButtons = [...document.querySelectorAll('[data-contract-edit]')];
const contractModeInputs = [...document.querySelectorAll('input[name="recipient_type"]')];
const contractDepartmentChoice = document.getElementById('contract-department-choice');
const contractIndividualChoice = document.getElementById('contract-individual-choice');
const contractAllChoice = document.getElementById('contract-all-choice');
const contractDepartmentSelect = contractDepartmentChoice?.querySelector('select');
const contractFolderSelect = document.getElementById('contract-folder');
const contractRecipientCheckboxes = [...document.querySelectorAll('input[name="recipient_ids[]"]')];
const contractRecipientSearch = document.getElementById('contract-recipient-search');
const contractRecipientOptions = [...document.querySelectorAll('[data-contract-recipient-option]')];
const contractResponseModeInputs = [...document.querySelectorAll('input[name="response_mode"]')];
const noContractRecipientsMatch = document.getElementById('contract-recipient-search-empty');
const employeeContractButtons = [...document.querySelectorAll('[data-employee-home-contract-open]')];
const employeeContractDialogs = [...document.querySelectorAll('.employee-contract-dialog')];
const employeeContractFilters = [...document.querySelectorAll('[data-employee-contract-filter]')];
const employeeHomeContractRows = [...document.querySelectorAll('.employee-contract-row[data-employee-contract-status]')];
const employeeContractFilterEmpty = document.querySelector('[data-employee-contract-filter-empty]');
let employeeContractDialogTrigger = null;

employeeContractFilters.forEach((button) => {
    button.addEventListener('click', () => {
        const filter = button.dataset.employeeContractFilter;
        let visibleCount = 0;

        employeeContractFilters.forEach((filterButton) => {
            filterButton.setAttribute('aria-pressed', String(filterButton === button));
        });

        employeeHomeContractRows.forEach((row) => {
            const status = row.dataset.employeeContractStatus;
            const matches = filter === 'all'
                || (filter === 'action' && ['action', 'revision'].includes(status))
                || status === filter;

            row.hidden = !matches;
            if (matches) visibleCount++;
        });

        if (employeeContractFilterEmpty instanceof HTMLElement) {
            employeeContractFilterEmpty.hidden = visibleCount > 0;
        }
    });
});

const openEmployeeContractDialog = (dialog, trigger) => {
    if (!(dialog instanceof HTMLDialogElement) || dialog.open) return;

    employeeContractDialogTrigger = trigger;
    dialog.showModal();
    document.body.style.overflow = 'hidden';
    trigger?.setAttribute('aria-expanded', 'true');

    const preview = dialog.querySelector('[data-contract-preview]');
    if (preview instanceof HTMLIFrameElement && !preview.hasAttribute('src') && preview.dataset.src) {
        preview.src = preview.dataset.src;
    }
};

employeeContractButtons.forEach((button) => {
    button.addEventListener('click', () => {
        const dialogId = button.getAttribute('aria-controls');
        const dialog = dialogId ? document.getElementById(dialogId) : null;
        openEmployeeContractDialog(dialog, button);
    });
});

employeeContractDialogs.forEach((dialog) => {
    dialog.querySelectorAll('[data-close-employee-contract]').forEach((button) => {
        button.addEventListener('click', () => dialog.close());
    });
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) dialog.close();
    });
    dialog.addEventListener('close', () => {
        document.body.style.overflow = '';
        employeeContractDialogTrigger?.setAttribute('aria-expanded', 'false');
        employeeContractDialogTrigger?.focus();
        employeeContractDialogTrigger = null;
    });
});

const autoOpenEmployeeContract = document.querySelector('[data-auto-open-employee-contract]');
if (autoOpenEmployeeContract instanceof HTMLElement) {
    const dialog = document.getElementById(`employee-contract-dialog-${autoOpenEmployeeContract.dataset.autoOpenEmployeeContract}`);
    const trigger = employeeContractButtons.find((button) => button.getAttribute('aria-controls') === dialog?.id);
    openEmployeeContractDialog(dialog, trigger || null);
}

const employeeContractDetailsDialog = document.getElementById('employee-contract-details-dialog');
const employeeContractDetailsTitle = document.getElementById('employee-contract-details-title');
const employeeContractDetailsMeta = document.querySelector('[data-employee-contract-modal-meta]');
const employeeContractDetailsStatus = document.querySelector('[data-employee-contract-modal-status]');
const employeeContractActionsSlot = document.querySelector('[data-employee-contract-actions-slot]');
const employeeContractResponseSlot = document.querySelector('[data-employee-contract-response-slot]');
const employeeContractPreview = document.querySelector('[data-employee-contract-preview]');
const employeeContractNoPreview = document.querySelector('[data-employee-contract-no-preview]');
const employeeContractPreviewLink = document.querySelector('[data-employee-contract-open-preview]');
const employeeContractOpenError = document.querySelector('[data-employee-contract-open-error]');
const employeeContractMovedNodes = [];
let employeeContractDetailsTrigger = null;

const moveEmployeeContractDetails = (card, selector, slot) => {
    const element = card.querySelector(selector);
    if (!(element instanceof HTMLElement) || !(slot instanceof HTMLElement) || !element.parentNode) return;

    const placeholder = document.createComment('');
    element.parentNode.insertBefore(placeholder, element);
    slot.append(element);
    employeeContractMovedNodes.push({ element, placeholder });
};

const closeEmployeeContractDetails = () => {
    if (!(employeeContractDetailsDialog instanceof HTMLDialogElement) || !employeeContractDetailsDialog.open) return;

    employeeContractDetailsDialog.close();
};

const openEmployeeContractDetails = (trigger) => {
    if (
        !(employeeContractDetailsDialog instanceof HTMLDialogElement)
        || !(employeeContractActionsSlot instanceof HTMLElement)
        || !(employeeContractResponseSlot instanceof HTMLElement)
        || !(employeeContractPreview instanceof HTMLIFrameElement)
        || !(employeeContractNoPreview instanceof HTMLElement)
        || !(employeeContractPreviewLink instanceof HTMLAnchorElement)
    ) return;

    const card = trigger.closest('[data-employee-contract-card]');
    if (!(card instanceof HTMLElement)) return;

    employeeContractDetailsTrigger = trigger;
    if (employeeContractDetailsTitle instanceof HTMLElement) {
        employeeContractDetailsTitle.textContent = card.querySelector('.employee-contract-open-trigger > span')?.textContent?.trim() || 'Contract';
    }
    if (employeeContractDetailsMeta instanceof HTMLElement) {
        const date = card.querySelector('.contract-card-meta span')?.textContent?.trim() || '';
        const filename = card.querySelector('.contract-filename')?.textContent?.trim() || '';
        employeeContractDetailsMeta.textContent = [filename, date].filter(Boolean).join(' · ');
    }

    if (employeeContractDetailsStatus instanceof HTMLElement) {
        const status = card.querySelector('.contract-status-badge');
        employeeContractDetailsStatus.replaceChildren();
        if (status instanceof HTMLElement) employeeContractDetailsStatus.append(status.cloneNode(true));
    }

    const previewUrl = card.dataset.employeePreviewUrl || '';
    employeeContractPreview.hidden = !previewUrl;
    employeeContractNoPreview.hidden = Boolean(previewUrl);
    employeeContractPreview.removeAttribute('src');
    employeeContractPreviewLink.hidden = !previewUrl;
    if (previewUrl) {
        employeeContractPreview.src = previewUrl;
        employeeContractPreviewLink.href = previewUrl;
    } else {
        employeeContractPreviewLink.removeAttribute('href');
    }

    moveEmployeeContractDetails(card, '[data-contract-card-actions]', employeeContractActionsSlot);
    moveEmployeeContractDetails(card, '.contract-response-panel', employeeContractResponseSlot);
    trigger.setAttribute('aria-expanded', 'true');
    employeeContractDetailsDialog.showModal();
    void recordEmployeeContractOpened(card);
};

const recordEmployeeContractOpened = async (card) => {
    if (!card.dataset.employeeOpenUrl || !card.dataset.employeeCsrfToken) return;

    if (employeeContractOpenError instanceof HTMLElement) employeeContractOpenError.hidden = true;

    try {
        const response = await fetch(card.dataset.employeeOpenUrl, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': card.dataset.employeeCsrfToken,
            },
            credentials: 'same-origin',
        });
        if (!response.ok) throw new Error(`Open tracking failed with HTTP ${response.status}`);

        const result = await response.json();
        const badge = card.querySelector('.contract-status-badge');
        if (badge instanceof HTMLElement) {
            badge.textContent = result.status_label;
            badge.className = `contract-status-badge ${result.status_class}`;
        }
    } catch (error) {
        if (employeeContractOpenError instanceof HTMLElement) {
            employeeContractOpenError.hidden = false;
        } else {
            console.error('Unable to mark the opened contract.', error);
        }
    }
};

document.querySelectorAll('[data-employee-contract-card]').forEach((card) => {
    card.addEventListener('click', (event) => {
        if (event.target instanceof Element && event.target.closest('a, button, input, select, textarea, form, label')) return;
        openEmployeeContractDetails(card);
    });
    card.addEventListener('keydown', (event) => {
        if (event.target !== card || (event.key !== 'Enter' && event.key !== ' ')) return;
        event.preventDefault();
        openEmployeeContractDetails(card);
    });
});

employeeContractDetailsDialog?.querySelectorAll('[data-close-employee-contract-modal]').forEach((button) => {
    button.addEventListener('click', closeEmployeeContractDetails);
});
employeeContractDetailsDialog?.addEventListener('click', (event) => {
    if (event.target === employeeContractDetailsDialog) closeEmployeeContractDetails();
});
employeeContractDetailsDialog?.addEventListener('close', () => {
    employeeContractPreview?.removeAttribute('src');
    employeeContractMovedNodes.forEach(({ element, placeholder }) => {
        placeholder.parentNode?.insertBefore(element, placeholder);
        placeholder.remove();
    });
    employeeContractMovedNodes.length = 0;
    employeeContractDetailsTrigger?.setAttribute('aria-expanded', 'false');
    employeeContractDetailsTrigger?.focus();
    employeeContractDetailsTrigger = null;
});

const autoOpenEmployeeContractDetails = document.querySelector('[data-auto-open-employee-contract-modal]');
if (autoOpenEmployeeContractDetails instanceof HTMLElement) {
    const contractCard = document.getElementById(`contract-${autoOpenEmployeeContractDetails.dataset.autoOpenEmployeeContractModal}`);
    if (contractCard instanceof HTMLElement) openEmployeeContractDetails(contractCard);
}

let contractEditorRange = null;
let personalContractsTrigger = null;
let contractDetailsTrigger = null;
let contractDetailsMovedNodes = [];

const rememberContractEditorRange = () => {
    const selection = window.getSelection();
    if (
        selection?.rangeCount
        && contractEditor instanceof HTMLElement
        && contractEditor.contains(selection.anchorNode)
    ) {
        contractEditorRange = selection.getRangeAt(0).cloneRange();
    }
};

const restoreContractEditorRange = () => {
    if (!(contractEditor instanceof HTMLElement)) return;
    contractEditor.focus();
    if (!contractEditorRange) return;
    const selection = window.getSelection();
    selection?.removeAllRanges();
    selection?.addRange(contractEditorRange);
};

const updateContractDocumentMode = () => {
    const mode = contractDocumentModeInputs.find((input) => input.checked)?.value || 'upload';
    const currentSource = contractForm?.dataset.currentSource || 'new';
    if (contractSourceInput instanceof HTMLInputElement) contractSourceInput.value = mode;
    if (contractUploadPanel instanceof HTMLElement) contractUploadPanel.hidden = mode !== 'upload';
    if (contractEditorPanel instanceof HTMLElement) contractEditorPanel.hidden = mode !== 'editor';
    if (contractFileInput instanceof HTMLInputElement) {
        contractFileInput.disabled = mode !== 'upload';
        contractFileInput.required = mode === 'upload' && currentSource !== 'upload';
    }
    if (contractContentHtml instanceof HTMLTextAreaElement) {
        contractContentHtml.disabled = mode !== 'editor';
    }
    if (contractFileLabel) {
        contractFileLabel.innerHTML = mode === 'upload' && currentSource !== 'upload'
            ? `Contract file <span>*</span>`
            : currentSource === 'upload' ? 'Replace file (optional)' : 'Contract file';
    }
    if (contractSubmitButton instanceof HTMLButtonElement && currentSource === 'new') {
        contractSubmitButton.textContent = mode === 'editor' ? 'Create and send' : 'Upload and send';
        if (contractModalDescription) {
            contractModalDescription.textContent = mode === 'editor'
                ? 'Write a contract, add recipient fields, and choose who should receive it.'
                : 'Upload a file and choose who should receive it.';
        }
    }
};

const syncContractEditor = () => {
    if (contractEditor instanceof HTMLElement && contractContentHtml instanceof HTMLTextAreaElement) {
        contractContentHtml.value = contractEditor.innerHTML;
    }
};

const fitConvertedPdfPages = () => {
    if (!(contractEditor instanceof HTMLElement)) return;

    const editorStyle = window.getComputedStyle(contractEditor);
    const horizontalPadding = Number.parseFloat(editorStyle.paddingLeft) + Number.parseFloat(editorStyle.paddingRight);
    const availableWidth = contractEditor.clientWidth - horizontalPadding;
    if (availableWidth <= 0) return;

    contractEditor.querySelectorAll('.converted-pdf-page').forEach((page) => {
        if (!(page instanceof HTMLElement)) return;
        const pageWidth = Number.parseFloat(page.style.width);
        if (!Number.isFinite(pageWidth) || pageWidth <= 0 || !page.style.width.trim().endsWith('pt')) return;

        page.style.zoom = String(Math.min(1, availableWidth / (pageWidth * 96 / 72)));
    });
};

const updateContractRecipientMode = () => {
    if (!(contractDepartmentChoice instanceof HTMLElement) || !(contractIndividualChoice instanceof HTMLElement)) {
        return;
    }

    const mode = contractModeInputs.find((input) => input.checked)?.value || 'department';
    contractDepartmentChoice.hidden = mode !== 'department';
    contractIndividualChoice.hidden = mode !== 'individual';
    if (contractAllChoice instanceof HTMLElement) contractAllChoice.hidden = mode !== 'all';

    if (contractDepartmentSelect instanceof HTMLSelectElement) {
        contractDepartmentSelect.disabled = mode !== 'department';
    }

    contractIndividualChoice.querySelectorAll('input').forEach((input) => {
        input.disabled = mode !== 'individual';
    });
};

const filterContractRecipients = () => {
    if (!(contractRecipientSearch instanceof HTMLInputElement) || !(noContractRecipientsMatch instanceof HTMLElement)) {
        return;
    }

    const query = contractRecipientSearch.value.trim().toLowerCase();
    let visibleCount = 0;
    contractRecipientOptions.forEach((option) => {
        const matches = option.dataset.search.includes(query);
        option.hidden = !matches;
        if (matches) visibleCount++;
    });
    noContractRecipientsMatch.hidden = visibleCount !== 0;
};

const showContractModal = () => {
    if (!(contractModal instanceof HTMLElement)) return;
    const hasConvertedPdfPages = contractEditor instanceof HTMLElement
        && contractEditor.querySelector('.converted-pdf-page') !== null;
    contractModalPanel?.classList.toggle('contract-modal-panel-wide', hasConvertedPdfPages);
    contractModal.hidden = false;
    document.body.style.overflow = 'hidden';
    window.requestAnimationFrame(fitConvertedPdfPages);
    contractTitleInput?.focus();
};

const closeContractModal = () => {
    if (!(contractModal instanceof HTMLElement)) return;
    contractModal.hidden = true;
    document.body.style.overflow = '';
    contractOpenButton?.focus();
};

const restoreContractDetailsNodes = () => {
    [...contractDetailsMovedNodes].reverse().forEach(({ element, placeholder }) => {
        if (placeholder.parentNode) placeholder.replaceWith(element);
    });
    contractDetailsMovedNodes = [];
};

const closeContractDetails = (restoreFocus = true) => {
    if (!(contractDetailsModal instanceof HTMLElement) || contractDetailsModal.hidden) return;
    if (contractDetailsPreview instanceof HTMLIFrameElement) {
        contractDetailsPreview.removeAttribute('src');
        contractDetailsPreview.hidden = true;
    }
    if (contractDetailsPreviewUnavailable instanceof HTMLElement) contractDetailsPreviewUnavailable.hidden = true;
    if (contractDetailsPreviewLink instanceof HTMLAnchorElement) {
        contractDetailsPreviewLink.removeAttribute('href');
        contractDetailsPreviewLink.hidden = true;
    }
    restoreContractDetailsNodes();
    contractDetailsModal.hidden = true;
    selectedPersonalContractUser = '';
    contractCards.forEach((card) => {
        card.querySelectorAll('[data-recipient-status-user]').forEach((detail) => {
            detail.hidden = false;
        });
    });
    if (!(contractModal instanceof HTMLElement) || contractModal.hidden) {
        document.body.style.overflow = '';
    }
    if (restoreFocus) contractDetailsTrigger?.focus();
    contractDetailsTrigger = null;
};

const closePersonalContracts = (restoreFocus = true) => {
    if (!(personalContractsModal instanceof HTMLElement) || personalContractsModal.hidden) return;
    personalContractsModal.hidden = true;
    if (!(contractModal instanceof HTMLElement) || contractModal.hidden) {
        document.body.style.overflow = '';
    }
    if (restoreFocus) personalContractsTrigger?.focus();
    personalContractsTrigger = null;
};

const createRecipientContractAction = (url, label, className, confirmationMessage) => {
    const token = contractDeleteForm?.querySelector('input[name="_token"]');
    if (!url || !(token instanceof HTMLInputElement)) return null;

    const form = document.createElement('form');
    form.method = 'POST';
    form.action = url;
    const csrfInput = document.createElement('input');
    csrfInput.type = 'hidden';
    csrfInput.name = '_token';
    csrfInput.value = token.value;
    const methodInput = document.createElement('input');
    methodInput.type = 'hidden';
    methodInput.name = '_method';
    methodInput.value = 'DELETE';
    const button = document.createElement('button');
    button.type = 'submit';
    button.className = className;
    button.textContent = label;
    form.append(csrfInput, methodInput, button);
    form.addEventListener('submit', (event) => {
        if (!window.confirm(confirmationMessage)) event.preventDefault();
    });

    return form;
};

const openPersonalContracts = (trigger) => {
    if (
        !(personalContractsModal instanceof HTMLElement)
        || !(personalContractsList instanceof HTMLElement)
    ) return;

    const userId = trigger.dataset.personalFolderFilter || '';
    if (!userId) return;

    const name = trigger.querySelector('.contract-personal-folder-name')?.textContent?.trim() || 'Recipient';
    const matchingCards = contractCards.filter((card) => (
        (card.dataset.recipientUserIds || '').split(',').includes(userId)
    ));

    if (personalContractsTitle instanceof HTMLElement) {
        personalContractsTitle.textContent = `Personnel file · ${name}`;
    }
    if (personalContractsDescription instanceof HTMLElement) {
        const contractCount = matchingCards.length;
        personalContractsDescription.textContent = `${contractCount} ${contractCount === 1 ? 'document' : 'documents'} · A single organized view of contracts and HR files shared with this person.`;
    }
    personalContractsList.replaceChildren();
    personalContractsList.dataset.activeFilter = 'all';
    if (personalContractsSearch instanceof HTMLInputElement) personalContractsSearch.value = '';
    personalContractsModal.querySelectorAll('[data-personal-contract-filter]').forEach((button) => {
        button.setAttribute('aria-pressed', button.dataset.personalContractFilter === 'all' ? 'true' : 'false');
    });

    let attentionCount = 0;
    let reviewCount = 0;
    let completedCount = 0;

    if (matchingCards.length === 0) {
        const emptyMessage = document.createElement('p');
        emptyMessage.className = 'contract-recipient-contract-empty';
        emptyMessage.textContent = 'This personnel file is empty. Documents shared by HR will appear here.';
        personalContractsList.append(emptyMessage);
    }

    matchingCards.forEach((card) => {
        const recipientStatus = [...card.querySelectorAll('[data-recipient-status-user]')]
            .find((detail) => detail.dataset.recipientStatusUser === userId);
        if (!(recipientStatus instanceof HTMLElement)) return;

        const title = card.querySelector('.contract-title-row h3')?.textContent?.trim() || 'Untitled contract';
        const filename = card.querySelector('.contract-filename')?.textContent?.trim() || '';
        const sentDate = card.querySelector('.contract-card-meta span')?.textContent?.trim() || '';
        const responseRequired = card.dataset.contractResponseMode === 'requires_return';
        const recipientStatusLabel = recipientStatus.querySelector('span')?.textContent?.trim() || 'Action needed';
        const row = document.createElement('article');
        row.className = 'contract-recipient-contract-row';
        row.dataset.search = `${title} ${filename}`.toLowerCase();

        const header = document.createElement('div');
        header.className = 'contract-recipient-contract-header';
        const fileIcon = document.createElement('span');
        fileIcon.className = 'contract-recipient-contract-icon';
        fileIcon.setAttribute('aria-hidden', 'true');
        fileIcon.textContent = filename.split('.').pop()?.slice(0, 4).toUpperCase() || 'FILE';
        const heading = document.createElement('div');
        heading.className = 'contract-recipient-contract-heading';
        const contractTitle = document.createElement('h3');
        contractTitle.textContent = title;
        const date = document.createElement('span');
        date.className = 'contract-recipient-contract-date';
        date.textContent = sentDate;
        heading.append(contractTitle, date);
        header.append(fileIcon, heading);

        const mode = document.createElement('p');
        mode.className = `contract-recipient-contract-mode ${responseRequired ? 'response-required' : 'final-copy'}`;
        mode.textContent = responseRequired
            ? 'Return requested'
            : 'Final copy';

        const metadata = document.createElement('div');
        metadata.className = 'contract-recipient-contract-metadata';

        const status = document.createElement('p');
        status.className = 'contract-recipient-contract-status';
        const isAwaitingApproval = responseRequired && recipientStatusLabel === 'Submitted for review';
        const needsRevision = recipientStatusLabel === 'Revision requested';
        const awaitingEmployee = responseRequired && (
            recipientStatusLabel === 'Action needed'
            || recipientStatusLabel === 'Return needed'
            || recipientStatusLabel === 'Not opened yet'
            || recipientStatusLabel.startsWith('Opened')
        );
        const isCompleted = recipientStatusLabel === 'Approved'
            || (!responseRequired && recipientStatusLabel.startsWith('Opened'));
        const filter = isAwaitingApproval || needsRevision
            ? 'review'
            : awaitingEmployee
                ? 'action'
                : 'complete';
        row.dataset.filter = filter;
        if (filter === 'review') reviewCount++;
        else if (filter === 'action') attentionCount++;
        else completedCount++;
        status.textContent = isAwaitingApproval
            ? 'Sent for approval · awaiting HR review'
            : needsRevision
                ? 'Revision requested · see HR feedback'
                : `Status: ${recipientStatusLabel}`;
        status.classList.add(
            isAwaitingApproval || needsRevision
                ? 'hr-review'
                : awaitingEmployee
                    ? 'employee-action'
                    : isCompleted
                        ? 'complete'
                        : 'neutral',
        );
        metadata.append(mode, status);

        const openDetails = document.createElement('button');
        openDetails.type = 'button';
        openDetails.className = 'contract-action-primary contract-recipient-contract-open';
        openDetails.textContent = responseRequired ? 'Review contract' : 'View contract';
        openDetails.addEventListener('click', () => {
            const detailsTrigger = card.querySelector('[data-contract-details-open]');
            closePersonalContracts(false);
            if (detailsTrigger instanceof HTMLElement) {
                openContractDetails(detailsTrigger, trigger, userId);
            }
        });

        const actions = document.createElement('details');
        actions.className = 'contract-recipient-contract-actions';
        const actionsHeading = document.createElement('summary');
        actionsHeading.className = 'contract-recipient-contract-actions-heading';
        actionsHeading.textContent = 'Manage access and retention';
        actions.append(actionsHeading);

        const removeAccessForm = createRecipientContractAction(
            recipientStatus.dataset.recipientRemovalUrl,
            'Remove access for this person',
            'contract-action-secondary',
            `Remove ${name}'s access to "${title}"? They will no longer be able to view or download it.`,
        );
        if (removeAccessForm) actions.append(removeAccessForm);

        const deleteContractForm = createRecipientContractAction(
            card.dataset.contractDeleteUrl,
            'Delete for everyone',
            'contract-delete-button',
            `Permanently delete "${title}" for all recipients? The contract and its stored files will be removed.`,
        );
        if (deleteContractForm) actions.append(deleteContractForm);

        row.append(header, metadata, openDetails, actions);
        personalContractsList.append(row);
    });

    if (personalContractsSummary instanceof HTMLElement) {
        personalContractsSummary.replaceChildren();
        [
            ['Documents', matchingCards.length, 'total'],
            ['Needs attention', attentionCount, 'action'],
            ['With HR', reviewCount, 'review'],
            ['Complete', completedCount, 'complete'],
        ].forEach(([label, count, kind]) => {
            const item = document.createElement('div');
            item.className = `contract-recipient-archive-stat ${kind}`;
            const value = document.createElement('strong');
            value.textContent = String(count);
            const caption = document.createElement('span');
            caption.textContent = label;
            item.append(value, caption);
            personalContractsSummary.append(item);
        });
    }

    personalContractsTrigger = trigger;
    personalContractsModal.hidden = false;
    document.body.style.overflow = 'hidden';
    personalContractsModal.querySelector('[data-close-personal-contracts]')?.focus();
};

const filterPersonalContracts = () => {
    if (
        !(personalContractsList instanceof HTMLElement)
        || !(personalContractsSearch instanceof HTMLInputElement)
    ) return;

    const filter = personalContractsList.dataset.activeFilter || 'all';
    const query = personalContractsSearch.value.trim().toLowerCase();
    let visibleCount = 0;
    personalContractsList.querySelectorAll('.contract-recipient-contract-row').forEach((row) => {
        const matchesFilter = filter === 'all' || row.dataset.filter === filter;
        const matchesQuery = !query || (row.dataset.search || '').includes(query);
        row.hidden = !(matchesFilter && matchesQuery);
        if (!row.hidden) visibleCount++;
    });
    let emptyState = personalContractsList.querySelector('.contract-recipient-contract-filter-empty');
    if (visibleCount === 0 && personalContractsList.querySelector('.contract-recipient-contract-row')) {
        if (!(emptyState instanceof HTMLElement)) {
            emptyState = document.createElement('p');
            emptyState.className = 'contract-recipient-contract-empty contract-recipient-contract-filter-empty';
            personalContractsList.append(emptyState);
        }
        emptyState.textContent = query
            ? 'No documents match your search in this personnel file.'
            : 'No documents match this filter.';
        emptyState.hidden = false;
    } else if (emptyState instanceof HTMLElement) {
        emptyState.hidden = true;
    }
};

personalContractsSearch?.addEventListener('input', filterPersonalContracts);
personalContractsModal?.querySelectorAll('[data-personal-contract-filter]').forEach((button) => {
    button.addEventListener('click', () => {
        if (!(personalContractsList instanceof HTMLElement)) return;
        personalContractsList.dataset.activeFilter = button.dataset.personalContractFilter || 'all';
        personalContractsModal.querySelectorAll('[data-personal-contract-filter]').forEach((filterButton) => {
            filterButton.setAttribute('aria-pressed', filterButton === button ? 'true' : 'false');
        });
        filterPersonalContracts();
    });
});

const openContractDetails = (trigger, focusTrigger = trigger, recipientUserId = '') => {
    if (
        !(contractDetailsModal instanceof HTMLElement)
        || !(contractDetailsRecipientSlot instanceof HTMLElement)
        || !(contractDetailsActionsSlot instanceof HTMLElement)
        || !(contractDetailsPreview instanceof HTMLIFrameElement)
        || !(contractDetailsPreviewUnavailable instanceof HTMLElement)
        || !(contractDetailsPreviewLink instanceof HTMLAnchorElement)
    ) return;

    closeContractDetails(false);
    selectedPersonalContractUser = recipientUserId;
    const card = trigger.closest('[data-contract-card]');
    if (!(card instanceof HTMLElement)) return;
    card.querySelectorAll('[data-recipient-status-user]').forEach((detail) => {
        detail.hidden = Boolean(recipientUserId) && detail.dataset.recipientStatusUser !== recipientUserId;
    });

    const title = card.querySelector('.contract-title-row h3')?.textContent?.trim() || 'Contract';
    const filename = card.querySelector('.contract-filename')?.textContent?.trim() || '';
    const sentDate = card.querySelector('.contract-card-meta span')?.textContent?.trim() || '';
    const previewElement = card.querySelector('.contract-preview iframe, .contract-preview img');
    const previewUrl = previewElement instanceof HTMLIFrameElement || previewElement instanceof HTMLImageElement
        ? previewElement.getAttribute('src') || ''
        : '';
    const recipientDetails = card.querySelector('[data-contract-recipient-status-list]');
    const contractActions = card.querySelector('[data-contract-card-actions]');
    const moveIntoModal = (element, slot) => {
        if (!(element instanceof HTMLElement) || !element.parentNode) return;
        const placeholder = document.createComment('');
        element.parentNode.insertBefore(placeholder, element);
        slot.append(element);
        contractDetailsMovedNodes.push({ element, placeholder });
    };

    if (contractDetailsTitle instanceof HTMLElement) contractDetailsTitle.textContent = title;
    if (contractDetailsDescription instanceof HTMLElement) {
        contractDetailsDescription.textContent = [filename, sentDate].filter(Boolean).join(' · ')
            || 'Review recipient activity and contract options.';
    }

    contractDetailsPreview.hidden = !previewUrl;
    contractDetailsPreviewUnavailable.hidden = Boolean(previewUrl);
    contractDetailsPreviewLink.hidden = !previewUrl;
    if (previewUrl) {
        contractDetailsPreview.src = previewUrl;
        contractDetailsPreview.title = `Preview of ${filename || title}`;
        contractDetailsPreviewLink.href = previewUrl;
    } else {
        contractDetailsPreview.removeAttribute('src');
        contractDetailsPreviewLink.removeAttribute('href');
    }

    moveIntoModal(recipientDetails, contractDetailsRecipientSlot);
    moveIntoModal(contractActions, contractDetailsActionsSlot);
    contractDetailsTrigger = focusTrigger;
    contractDetailsModal.hidden = false;
    document.body.style.overflow = 'hidden';
    contractDetailsModal.querySelector('[data-close-contract-details]')?.focus();
};

const setContractCreateMode = () => {
    if (!(contractForm instanceof HTMLFormElement)) return;

    contractForm.action = contractForm.dataset.storeUrl;
    contractForm.reset();
    contractForm.dataset.currentSource = 'new';
    contractEditorRange = null;
    contractDocumentModeInputs.forEach((input) => { input.checked = input.value === 'upload'; });
    if (contractTitleInput instanceof HTMLInputElement) contractTitleInput.value = '';
    if (contractFileInput instanceof HTMLInputElement) {
        contractFileInput.value = '';
        contractFileInput.required = true;
    }
    if (contractFileLabel) contractFileLabel.innerHTML = 'Contract file <span>*</span>';
    if (contractFileHelp) {
        contractFileHelp.textContent = 'Any file type is accepted, up to 35 MB. PDF and common image files preview here; other types can be downloaded.';
    }
    if (contractCurrentFile instanceof HTMLElement) contractCurrentFile.hidden = true;
    if (contractEditor instanceof HTMLElement) contractEditor.innerHTML = '';
    if (contractContentHtml instanceof HTMLTextAreaElement) contractContentHtml.value = '';
    if (contractMethodInput instanceof HTMLInputElement) contractMethodInput.disabled = true;
    if (contractRecordId instanceof HTMLInputElement) contractRecordId.value = '';
    if (contractDepartmentSelect instanceof HTMLSelectElement) {
        contractDepartmentSelect.value = '';
    }
    if (contractFolderSelect instanceof HTMLSelectElement) {
        contractFolderSelect.value = '';
    }
    contractModeInputs.forEach((input) => { input.checked = input.value === 'department'; });
    contractResponseModeInputs.forEach((input) => { input.checked = input.value === 'as_is'; });
    contractRecipientCheckboxes.forEach((input) => { input.checked = false; });
    if (contractRecipientSearch instanceof HTMLInputElement) contractRecipientSearch.value = '';
    if (contractModalTitle) contractModalTitle.textContent = 'Send a new contract';
    if (contractModalDescription) contractModalDescription.textContent = 'Upload a file and choose who should receive it.';
    if (contractSubmitButton instanceof HTMLButtonElement) contractSubmitButton.textContent = 'Upload and send';
    if (contractDeleteButton instanceof HTMLButtonElement) contractDeleteButton.hidden = true;
    if (contractDeleteForm instanceof HTMLFormElement) contractDeleteForm.action = contractForm.dataset.storeUrl;
    updateContractDocumentMode();
    updateContractRecipientMode();
    filterContractRecipients();
    showContractModal();
};

const setContractEditMode = (button, preserveValues = false) => {
    if (!(contractForm instanceof HTMLFormElement)) return;

    contractForm.action = button.dataset.updateUrl;
    contractForm.dataset.currentSource = button.dataset.sourceType || 'upload';
    if (contractMethodInput instanceof HTMLInputElement) contractMethodInput.disabled = false;
    if (contractRecordId instanceof HTMLInputElement) contractRecordId.value = button.dataset.contractId;
    if (contractDeleteForm instanceof HTMLFormElement) contractDeleteForm.action = button.dataset.deleteUrl;
    if (contractDeleteButton instanceof HTMLButtonElement) contractDeleteButton.hidden = false;

    if (!preserveValues) {
        contractEditorRange = null;
        if (contractTitleInput instanceof HTMLInputElement) contractTitleInput.value = button.dataset.title;
        if (contractDepartmentSelect instanceof HTMLSelectElement) {
            contractDepartmentSelect.value = button.dataset.departmentId;
        }
        if (contractFolderSelect instanceof HTMLSelectElement) {
            contractFolderSelect.value = button.dataset.folderId || '';
        }
        contractModeInputs.forEach((input) => { input.checked = input.value === button.dataset.recipientType; });
        contractResponseModeInputs.forEach((input) => { input.checked = input.value === button.dataset.responseMode; });
        const selectedIds = new Set(button.dataset.recipientIds.split(',').filter(Boolean));
        contractRecipientCheckboxes.forEach((input) => { input.checked = selectedIds.has(input.value); });
        const source = button.dataset.sourceType || 'upload';
        contractDocumentModeInputs.forEach((input) => { input.checked = input.value === source; });
        if (contractEditor instanceof HTMLElement) contractEditor.innerHTML = button.dataset.contentHtml || '';
        if (contractContentHtml instanceof HTMLTextAreaElement) contractContentHtml.value = button.dataset.contentHtml || '';
    }

    if (contractFileInput instanceof HTMLInputElement) {
        contractFileInput.value = '';
    }
    if (contractFileLabel) contractFileLabel.textContent = 'Replace file (optional)';
    if (contractFileHelp) {
        contractFileHelp.textContent = 'Leave this empty to keep the current file. Replacing it resets all recipients to Pending.';
    }
    if (contractCurrentFile instanceof HTMLElement) contractCurrentFile.hidden = false;
    if (contractCurrentFilename) contractCurrentFilename.textContent = button.dataset.filename;
    if (contractRecipientSearch instanceof HTMLInputElement) contractRecipientSearch.value = '';
    if (contractModalTitle) contractModalTitle.textContent = 'Edit contract';
    if (contractModalDescription) contractModalDescription.textContent = 'Update the title, file, or recipients for this contract.';
    if (contractSubmitButton instanceof HTMLButtonElement) contractSubmitButton.textContent = 'Save changes';
    updateContractDocumentMode();
    updateContractRecipientMode();
    filterContractRecipients();
    showContractModal();
};

if (contractDepartmentChoice instanceof HTMLElement && contractIndividualChoice instanceof HTMLElement) {
    updateContractDocumentMode();
    updateContractRecipientMode();
}
if (contractEditor instanceof HTMLElement) {
    if ('ResizeObserver' in window) {
        new ResizeObserver(fitConvertedPdfPages).observe(contractEditor);
    } else {
        window.addEventListener('resize', fitConvertedPdfPages);
    }
}
contractDocumentModeInputs.forEach((input) => input.addEventListener('change', updateContractDocumentMode));

contractOpenButton?.addEventListener('click', setContractCreateMode);
document.querySelectorAll('[data-contract-details-open]').forEach((button) => {
    button.addEventListener('click', () => openContractDetails(button));
});
contractEditButtons.forEach((button) => {
    button.addEventListener('click', () => {
        closeContractDetails(false);
        setContractEditMode(button);
    });
});
contractDetailsModal?.querySelectorAll('[data-close-contract-details]').forEach((button) => {
    button.addEventListener('click', () => closeContractDetails());
});
personalContractsModal?.querySelectorAll('[data-close-personal-contracts]').forEach((button) => {
    button.addEventListener('click', () => closePersonalContracts());
});
contractModal?.querySelectorAll('[data-close-contract-modal]').forEach((button) => {
    button.addEventListener('click', closeContractModal);
});
document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;
    if (personalContractsModal instanceof HTMLElement && !personalContractsModal.hidden) {
        closePersonalContracts();
    } else if (contractDetailsModal instanceof HTMLElement && !contractDetailsModal.hidden) {
        closeContractDetails();
    } else if (contractModal instanceof HTMLElement && !contractModal.hidden) {
        closeContractModal();
    }
});
contractModeInputs.forEach((input) => input.addEventListener('change', updateContractRecipientMode));
contractRecipientSearch?.addEventListener('input', filterContractRecipients);

contractModal?.querySelectorAll('[data-contract-command]').forEach((button) => {
    button.addEventListener('mousedown', (event) => event.preventDefault());
    button.addEventListener('click', () => {
        if (!(contractEditor instanceof HTMLElement)) return;
        contractEditor.focus();
        document.execCommand(button.dataset.contractCommand, false);
        syncContractEditor();
    });
});

contractEditorBlock?.addEventListener('focus', rememberContractEditorRange);
contractEditorBlock?.addEventListener('change', () => {
    if (!(contractEditor instanceof HTMLElement) || !(contractEditorBlock instanceof HTMLSelectElement)) return;
    restoreContractEditorRange();
    document.execCommand('formatBlock', false, `<${contractEditorBlock.value}>`);
    syncContractEditor();
});

contractPlaceholder?.addEventListener('change', () => {
    if (
        !(contractEditor instanceof HTMLElement)
        || !(contractPlaceholder instanceof HTMLSelectElement)
        || !contractPlaceholder.value
    ) return;
    restoreContractEditorRange();
    document.execCommand('insertText', false, contractPlaceholder.value);
    contractPlaceholder.value = '';
    rememberContractEditorRange();
    syncContractEditor();
});
contractEditor?.addEventListener('keyup', rememberContractEditorRange);
contractEditor?.addEventListener('mouseup', rememberContractEditorRange);
contractPlaceholder?.addEventListener('focus', rememberContractEditorRange);
contractTableRows?.addEventListener('focus', rememberContractEditorRange);
contractTableColumns?.addEventListener('focus', rememberContractEditorRange);

contractModal?.querySelectorAll('[data-contract-insert-table], [data-contract-insert-section]').forEach((button) => {
    button.addEventListener('mousedown', (event) => event.preventDefault());
    button.addEventListener('click', () => {
        if (!(contractEditor instanceof HTMLElement)) return;
        restoreContractEditorRange();

        if (button.hasAttribute('data-contract-insert-table')) {
            const readSize = (input) => {
                const parsed = Number.parseInt(input?.value || '', 10);
                return Number.isFinite(parsed) ? Math.min(10, Math.max(1, parsed)) : 3;
            };
            const rows = readSize(contractTableRows);
            const columns = readSize(contractTableColumns);
            const headerCells = Array.from({ length: columns }, (_, index) => `<th>Header ${index + 1}</th>`).join('');
            const bodyRows = Array.from({ length: rows - 1 }, () => (
                `<tr>${'<td><br></td>'.repeat(columns)}</tr>`
            )).join('');
            const table = `<table><thead><tr>${headerCells}</tr></thead><tbody>${bodyRows}</tbody></table><p><br></p>`;
            document.execCommand('insertHTML', false, table);
        } else {
            const sectionName = button.dataset.contractInsertSection;
            if (sectionName !== 'header' && sectionName !== 'footer') return;
            const existing = [...contractEditor.children].find((child) => child.tagName.toLowerCase() === sectionName);
            if (existing) {
                const paragraph = existing.querySelector('p') || existing;
                const range = document.createRange();
                range.selectNodeContents(paragraph);
                range.collapse(false);
                const selection = window.getSelection();
                selection?.removeAllRanges();
                selection?.addRange(range);
            } else {
                const section = document.createElement(sectionName);
                const paragraph = document.createElement('p');
                paragraph.append(document.createElement('br'));
                section.append(paragraph);
                if (sectionName === 'header') {
                    contractEditor.insertBefore(section, contractEditor.firstChild);
                } else {
                    contractEditor.append(section);
                }
                const range = document.createRange();
                range.selectNodeContents(paragraph);
                range.collapse(false);
                const selection = window.getSelection();
                selection?.removeAllRanges();
                selection?.addRange(range);
            }
        }

        rememberContractEditorRange();
        syncContractEditor();
    });
});
contractEditor?.addEventListener('input', syncContractEditor);

if (contractModal instanceof HTMLElement && !contractModal.hidden) {
    const recordId = contractRecordId instanceof HTMLInputElement ? contractRecordId.value : '';
    const editButton = contractEditButtons.find((button) => button.dataset.contractId === recordId);
    if (editButton) {
        setContractEditMode(editButton, true);
    } else {
        updateContractRecipientMode();
        filterContractRecipients();
        document.body.style.overflow = 'hidden';
        contractTitleInput?.focus();
    }
}

contractForm?.addEventListener('submit', (event) => {
    if (!event.currentTarget.checkValidity()) return;
    const source = contractSourceInput instanceof HTMLInputElement ? contractSourceInput.value : 'upload';
    if (source === 'editor') {
        syncContractEditor();
        if (!(contractContentHtml instanceof HTMLTextAreaElement) || !contractContentHtml.value.replace(/<[^>]*>/g, '').trim()) {
            event.preventDefault();
            contractEditor?.focus();
            return;
        }
    }
    if (contractSubmitButton instanceof HTMLButtonElement) {
        contractSubmitButton.disabled = true;
        contractSubmitButton.textContent = 'Saving…';
    }
});

contractDeleteForm?.addEventListener('submit', (event) => {
    const title = contractTitleInput instanceof HTMLInputElement ? contractTitleInput.value : 'this contract';
    if (!window.confirm(`Delete "${title}" and remove its file and recipient access?`)) {
        event.preventDefault();
    }
});

const contractSearch = document.getElementById('contract-search');
const contractCards = [...document.querySelectorAll('[data-contract-card]')];
const noContractCardsMatch = document.getElementById('contract-search-empty');
const contractFolderFilters = [...document.querySelectorAll('[data-contract-folder-filter]')];
const personalContractFolderFilters = [...document.querySelectorAll('[data-personal-folder-filter]')];
const contractGrid = document.getElementById('contract-grid');
const contractShowAllButton = document.querySelector('[data-contract-show-all]');
const contractViewHeading = document.querySelector('[data-contract-view-heading]');
let selectedContractFolder = 'all';
let selectedPersonalContractUser = '';
let showAllContracts = false;

const filterContractCards = () => {
    const query = contractSearch instanceof HTMLInputElement ? contractSearch.value.trim().toLowerCase() : '';
    const hasActiveFilter = Boolean(query || selectedContractFolder !== 'all' || selectedPersonalContractUser);
    const recentLimit = Number(contractGrid?.dataset.contractLimit || 0);
    const currentUserId = contractGrid?.dataset.currentUserId || '';
    const isCompactRecent = recentLimit > 0
        && contractCards.length > recentLimit
        && !showAllContracts
        && !hasActiveFilter;
    let visibleCount = 0;

    contractGrid?.classList.toggle('contract-grid-compact', isCompactRecent);

    contractCards.forEach((card) => {
        const matchesSearch = card.dataset.search.includes(query);
        const matchesFolder = selectedContractFolder === 'all'
            || (selectedContractFolder === 'created-by-me' && card.dataset.contractCreatedBy === currentUserId)
            || (selectedContractFolder === 'unfiled' && !card.dataset.folderId)
            || card.dataset.folderId === selectedContractFolder;
        const recipientUserIds = (card.dataset.recipientUserIds || '').split(',');
        const matchesPersonalFolder = !selectedPersonalContractUser
            || recipientUserIds.includes(selectedPersonalContractUser);
        const isBeyondRecentLimit = recentLimit > 0
            && !showAllContracts
            && !hasActiveFilter
            && Number(card.dataset.contractIndex) >= recentLimit;
        card.hidden = !matchesSearch || !matchesFolder || !matchesPersonalFolder || isBeyondRecentLimit;
        card.querySelectorAll('[data-recipient-status-user]').forEach((detail) => {
            detail.hidden = Boolean(selectedPersonalContractUser)
                && detail.dataset.recipientStatusUser !== selectedPersonalContractUser;
        });
        if (!card.hidden) visibleCount++;
    });

    if (noContractCardsMatch instanceof HTMLElement) {
        noContractCardsMatch.hidden = contractCards.length === 0 || visibleCount !== 0;
    }

    if (contractViewHeading instanceof HTMLElement) {
        contractViewHeading.textContent = selectedContractFolder === 'created-by-me'
            ? 'Contracts created by you'
            : 'Recently sent';
    }

    if (contractShowAllButton instanceof HTMLButtonElement && recentLimit > 0) {
        contractShowAllButton.hidden = contractCards.length <= recentLimit || hasActiveFilter;
        contractShowAllButton.textContent = showAllContracts ? `Show recent ${recentLimit}` : `View all ${contractCards.length} contracts`;
        contractShowAllButton.setAttribute('aria-expanded', String(showAllContracts));
    }
};

contractShowAllButton?.addEventListener('click', () => {
    showAllContracts = !showAllContracts;
    filterContractCards();
});

personalContractFolderFilters.forEach((button) => {
    button.addEventListener('click', () => {
        if (button.hasAttribute('data-personal-contracts-open')) {
            openPersonalContracts(button);
            return;
        }

        selectedPersonalContractUser = button.dataset.personalFolderFilter || '';
        selectedContractFolder = 'all';
        contractFolderFilters.forEach((filter) => {
            filter.setAttribute('aria-pressed', String(filter.dataset.contractFolderFilter === 'all'));
        });
        filterContractCards();
    });
});

contractSearch?.addEventListener('input', filterContractCards);
contractFolderFilters.forEach((button) => {
    button.addEventListener('click', () => {
        selectedContractFolder = button.dataset.contractFolderFilter || 'all';
        selectedPersonalContractUser = '';
        contractFolderFilters.forEach((filter) => {
            filter.setAttribute('aria-pressed', String(filter === button));
        });
        filterContractCards();
    });
});
filterContractCards();

const headerPopoverToggles = [...document.querySelectorAll('[data-header-popover-toggle]')];
const headerPopovers = headerPopoverToggles
    .map((button) => ({
        button,
        panel: document.getElementById(button.getAttribute('aria-controls')),
        container: button.closest('[data-header-popover]'),
    }))
    .filter((popover) => popover.panel instanceof HTMLElement && popover.container instanceof HTMLElement);

const closeHeaderPopovers = (returnFocus = false) => {
    const openPopover = headerPopovers.find(({ panel }) => !panel.hidden);
    headerPopovers.forEach(({ button, panel }) => {
        panel.hidden = true;
        button.setAttribute('aria-expanded', 'false');
    });
    if (returnFocus) openPopover?.button.focus();
};

headerPopovers.forEach(({ button, panel }) => {
    button.addEventListener('click', () => {
        const shouldOpen = panel.hidden;
        closeHeaderPopovers();
        if (shouldOpen) {
            panel.hidden = false;
            button.setAttribute('aria-expanded', 'true');
        }
    });
});

document.addEventListener('click', (event) => {
    if (event.target instanceof Element && !event.target.closest('[data-header-popover]')) {
        closeHeaderPopovers();
    }
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') closeHeaderPopovers(true);
});
