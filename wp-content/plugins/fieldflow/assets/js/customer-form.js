document.addEventListener('DOMContentLoaded', () => {
    const customerType = document.querySelector('#customer_type');
    const companyNameRow = document.querySelector('#company_name')?.closest('tr');
    const companyNameInput = document.querySelector('#company_name');

    if (!customerType || !companyNameRow || !companyNameInput) {
        return;
    }

    const toggleCompanyField = () => {
        const isBusiness = customerType.value === 'business';

        companyNameRow.hidden = !isBusiness;
        companyNameInput.required = isBusiness;

        if (!isBusiness) {
            companyNameInput.value = '';
        }
    };

    customerType.addEventListener('change', toggleCompanyField);

    toggleCompanyField();
});
