
document.addEventListener('DOMContentLoaded', function () {
    const bookingForm = document.querySelector('.fieldflow-booking-form');

    if (!bookingForm) {
        return;
    }

    const cards = document.querySelectorAll('.ff-selectable-service');
    const serviceSelect = document.getElementById('ff-booking-service');
    const steps = Array.from(
        bookingForm.querySelectorAll('[data-booking-step]')
    );
    const indicators = bookingForm.querySelectorAll('[data-step-indicator]');

    let currentStep = 1;

    if (!steps.length || !serviceSelect) {
        return;
    }

    // -----------------------------------
    // Service card selection
    // -----------------------------------

    function updateSelectedCard(selectedCard) {
        cards.forEach(function (card) {
            const isSelected = card === selectedCard;

            card.classList.toggle('is-selected', isSelected);
            card.setAttribute('aria-pressed', isSelected ? 'true' : 'false');

            let check = card.querySelector('.ff-service-check');

            if (isSelected && !check) {
                check = document.createElement('span');
                check.className = 'ff-service-check';
                check.setAttribute('aria-hidden', 'true');
                check.textContent = '✓';
                card.appendChild(check);
            } else if (!isSelected && check) {
                check.remove();
            }
        });
    }

    function selectService(card) {
        const serviceId = card.dataset.serviceId;

        if (!serviceId) {
            return;
        }

        serviceSelect.value = serviceId;
        serviceSelect.dispatchEvent(
            new Event('change', { bubbles: true })
        );

        updateSelectedCard(card);

        bookingForm.scrollIntoView({
            behavior: 'smooth',
            block: 'start'
        });
    }

    cards.forEach(function (card) {
        card.addEventListener('click', function () {
            selectService(card);
        });

        card.addEventListener('keydown', function (event) {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                selectService(card);
            }
        });
    });

    serviceSelect.addEventListener('change', function () {
        const selectedCard = Array.from(cards).find(function (card) {
            return card.dataset.serviceId === serviceSelect.value;
        });

        if (selectedCard) {
            updateSelectedCard(selectedCard);
        } else {
            cards.forEach(function (card) {
                card.classList.remove('is-selected');
                card.setAttribute('aria-pressed', 'false');

                const check = card.querySelector('.ff-service-check');

                if (check) {
                    check.remove();
                }
            });
        }

        updateOrderSummary();
    });

        // -----------------------------------
    // Order summary
    // -----------------------------------

    function updateOrderSummary() {
        const currencyCode = document.querySelector(
                                '.ff-booking-summary'
                            )?.dataset.currencyCode || 'PKR';


        const selectedCard = Array.from(cards).find(function (card) {
            return card.dataset.serviceId === serviceSelect.value;
        });

        const serviceElement = document.querySelector(
            '[data-summary-service]'
        );

        const durationElement = document.querySelector(
            '[data-summary-duration]'
        );

        const priceElement = document.querySelector(
            '[data-summary-price]'
        );

        const totalElement = document.querySelector(
            '[data-summary-total]'
        );

        let serviceName = 'Select a service';
        let durationText = '—';
        let price = 0;

        if (selectedCard) {
            serviceName = selectedCard.dataset.serviceName || 'Selected service';

            const duration = Number(
                selectedCard.dataset.serviceDuration || 0
            );

            price = Number(
                selectedCard.dataset.servicePrice || 0
            );

            durationText = duration > 0
                ? duration + ' minutes'
                : 'Not specified';
        }

        if (serviceElement) {
            serviceElement.textContent = serviceName;
        }

        if (durationElement) {
            durationElement.textContent = durationText;
        }

        if (priceElement) {
            priceElement.textContent = currencyCode + ' ' + price.toFixed(2);
        }

        if (totalElement) {
            totalElement.textContent = currencyCode + ' ' + price.toFixed(2);
        }
    }

    // -----------------------------------
    // Step navigation
    // -----------------------------------

    function showStep(stepNumber) {
        currentStep = stepNumber;

        steps.forEach(function (step) {
            const isActive =
                Number(step.dataset.bookingStep) === currentStep;

            step.style.display = isActive ? '' : 'none';
            step.classList.toggle('is-active', isActive);
        });

        indicators.forEach(function (indicator) {
            const number = Number(indicator.dataset.stepIndicator);

            indicator.classList.toggle(
                'is-active',
                number === currentStep
            );

            indicator.classList.toggle(
                'is-completed',
                number < currentStep
            );
        });

        if (currentStep === 4) {
            updateReview();
        }

        bookingForm.scrollIntoView({
            behavior: 'smooth',
            block: 'start'
        });
    }

    function validateCurrentStep() {
        const currentStepElement = steps.find(function (step) {
            return Number(step.dataset.bookingStep) === currentStep;
        });

        if (!currentStepElement) {
            return false;
        }

        const fields = currentStepElement.querySelectorAll(
            'input:not([type="hidden"]), select, textarea'
        );

        for (const field of fields) {
            if (!field.checkValidity()) {
                field.reportValidity();
                return false;
            }
        }

        return true;
    }

    bookingForm.querySelectorAll('.ff-booking-next').forEach(
        function (button) {
            button.addEventListener('click', function () {
                if (!validateCurrentStep()) {
                    return;
                }

                if (currentStep < 4) {
                    showStep(currentStep + 1);
                }
            });
        }
    );

    bookingForm.querySelectorAll('.ff-booking-back').forEach(
        function (button) {
            button.addEventListener('click', function () {
                if (currentStep > 1) {
                    showStep(currentStep - 1);
                }
            });
        }
    );

    // -----------------------------------
    // Review summary
    // -----------------------------------

    function setReview(selector, value) {
        const element = bookingForm.querySelector(selector);

        if (element) {
            element.textContent = value || 'Not provided';
        }
    }

    function updateReview() {

        const currencyCode = document.querySelector(
                                '.ff-booking-summary'
                            )?.dataset.currencyCode || 'PKR';


        const selectedOption =
            serviceSelect.options[serviceSelect.selectedIndex];

        const selectedCard = Array.from(cards).find(function (card) {
            return card.dataset.serviceId === serviceSelect.value;
        });

        let serviceName = selectedOption
            ? selectedOption.textContent.trim()
            : 'Not selected';

        let serviceDetails = serviceName;

        if (selectedCard) {
            const price = Number(selectedCard.dataset.servicePrice || 0);
            const duration = Number(
                selectedCard.dataset.serviceDuration || 0
            );

            serviceDetails += ' — ' + currencyCode + ' ' + price.toFixed(2);

            if (duration > 0) {
                serviceDetails += ' · ' + duration + ' minutes';
            }
        }

        setReview('[data-review-service]', serviceDetails);

        const customerId = bookingForm.querySelector(
            'input[name="customer_id"]'
        );

        let customerDetails = '';

        if (customerId) {
            const addressSelect = bookingForm.querySelector(
                'select[name="customer_address_id"]'
            );

            const address = addressSelect && addressSelect.selectedOptions.length
                ? addressSelect.selectedOptions[0].textContent.trim()
                : 'No address selected';

            customerDetails = 'Saved customer account · ' + address;
        } else {
            const firstName = bookingForm.querySelector(
                '[name="first_name"]'
            )?.value.trim() || '';

            const lastName = bookingForm.querySelector(
                '[name="last_name"]'
            )?.value.trim() || '';

            const email = bookingForm.querySelector(
                '[name="email"]'
            )?.value.trim() || '';

            const phone = bookingForm.querySelector(
                '[name="phone"]'
            )?.value.trim() || '';

            const address = bookingForm.querySelector(
                '[name="address_line_1"]'
            )?.value.trim() || '';

            const city = bookingForm.querySelector(
                '[name="city"]'
            )?.value.trim() || '';

            customerDetails = [
                [firstName, lastName].filter(Boolean).join(' '),
                email,
                phone,
                [address, city].filter(Boolean).join(', ')
            ].filter(Boolean).join(' · ');
        }

        setReview('[data-review-customer]', customerDetails);

        const date = bookingForm.querySelector(
            '[name="requested_date"]'
        )?.value || '';

        const time = bookingForm.querySelector(
            '[name="requested_time"]'
        )?.value || '';

        const notes = bookingForm.querySelector(
            '[name="customer_notes"]'
        )?.value.trim() || '';

        setReview(
            '[data-review-schedule]',
            [
                date ? 'Date: ' + date : '',
                time ? 'Time: ' + time : 'Time: Not specified',
                notes ? 'Notes: ' + notes : ''
            ].filter(Boolean).join(' · ')
        );
    }

    // Initialize
    // -----------------------------------

    updateOrderSummary();
    showStep(1);
});
